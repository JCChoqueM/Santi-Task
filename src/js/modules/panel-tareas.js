import { esc, aplicarColoresMateria } from './comun.js';

/** Normaliza texto para búsquedas sin distinguir mayúsculas ni tildes. */
function normalizar(texto) {
  return String(texto ?? '')
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '');
}

/** Construye una cadena normalizada con todos los campos buscables de una tarea. */
function textoBuscable(t) {
  return normalizar([
    t.titulo,
    t.descripcion,
    t.materia?.nombre,
    t.tutelado?.nombre,
    t.tutelado?.alias,
    t.tutelado?.curso,
    ...(t.partes || []).flatMap((p) => [p.titulo, p.comentario]),
  ].filter(Boolean).join(' '));
}

/** Comprueba si todas las palabras del término aparecen en la tarea. */
function coincideBusqueda(textoIndexado, tokens) {
  if (!tokens.length) return true;
  return tokens.every((tok) => textoIndexado.includes(tok));
}

/** Esqueleto de carga mientras se consultan las tareas por primera vez. */
export function mostrarCargando(cont) {
  cont.innerHTML = Array.from({ length: 3 }, () => `
    <div class="tarea-skeleton" aria-hidden="true">
      <div class="sk-linea sk-titulo"></div>
      <div class="sk-linea sk-meta"></div>
    </div>`).join('');
}

/** Estado vacío amigable con botón contextual para limpiar filtros o crear tarea. */
export function htmlVacio({ hayTareas, hayFiltros, mensajeSinTareas, ctaCrearHref }) {
  const titulo = hayTareas
    ? 'No hay coincidencias'
    : 'Todo despejado por aquí';
  const sub = hayTareas
    ? 'Prueba ajustando los filtros o limpiando tu búsqueda.'
    : mensajeSinTareas;

  let accion = '';
  if (hayFiltros) {
    accion = '<button type="button" class="btn-sec" data-act="limpiar-filtros">Limpiar filtros</button>';
  } else if (!hayTareas && ctaCrearHref) {
    accion = `<a href="${esc(ctaCrearHref)}" class="btn-prim">+ Crear primera tarea</a>`;
  }

  return `<div class="estado-vacio">
    <span class="vacio-ico" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
    </span>
    <h4>${esc(titulo)}</h4>
    <p>${esc(sub)}</p>
    ${accion ? `<div class="vacio-acc">${accion}</div>` : ''}
  </div>`;
}

/**
 * Conecta los filtros simples (búsqueda, tutelado, estado, expandir todo)
 * con cualquier panel de tareas (Tutor, Alumno, Personal).
 */
export function crearPanelFiltros({
  cont,
  fEstado,
  fTutelado = null,
  estadoInicial,
  filtrosEstado,
  abiertas,
  mensajeSinTareas,
  ctaCrearHref = '',
  renderTarjeta,
}) {
  const fBuscar = document.querySelector('#f-buscar');
  const fLimpiarBusq = document.querySelector('#f-buscar-limpiar');
  const fMateria = document.querySelector('#f-materia');
  const fEstadoAyuda = document.querySelector('#f-estado-ayuda');
  const fResumen = document.querySelector('#f-resumen');
  const fLimpiar = document.querySelector('#f-limpiar');
  const btnExpandir = document.querySelector('#btn-expandir-todo');

  const params = new URLSearchParams(window.location.search);
  const paramMateria = params.get('materia');
  if (fMateria && paramMateria && [...fMateria.options].some((o) => o.value === paramMateria)) {
    fMateria.value = paramMateria;
    if (filtrosEstado.todas) estadoInicial = 'todas';
  }

  let estado = estadoInicial;
  let busqueda = '';
  let todas = [];
  let visiblesActuales = [];
  let baseActualLength = 0;
  let indiceBusqueda = new WeakMap();

  function marcarEstado(nuevo) {
    estado = filtrosEstado[nuevo] ? nuevo : estadoInicial;
    let descActiva = '';
    fEstado.querySelectorAll('[data-estado]').forEach((btn) => {
      const on = btn.dataset.estado === estado;
      btn.classList.toggle('activo', on);
      btn.setAttribute('aria-checked', String(on));
      if (on) descActiva = btn.dataset.desc || '';
    });
    if (fEstadoAyuda) {
      fEstadoAyuda.textContent = descActiva;
      fEstadoAyuda.hidden = !descActiva;
    }
  }

  function actualizarContadores(base) {
    for (const k of Object.keys(filtrosEstado)) {
      const n = fEstado.querySelector(`[data-n="${k}"]`);
      if (n) n.textContent = base.filter(filtrosEstado[k]).length;
    }
  }

  function actualizarBarraResultados(totalBase, visibles) {
    const hayTutelado = Boolean(fTutelado && fTutelado.value !== '');
    const hayMateria = Boolean(fMateria && fMateria.value !== '');
    const hayFiltros = Boolean(busqueda.trim() || hayTutelado || hayMateria || estado !== estadoInicial);

    if (fResumen) {
      const n = visibles.length;
      if (!todas.length) {
        fResumen.textContent = '0 tareas';
      } else if (n === totalBase && totalBase === todas.length) {
        fResumen.textContent = `${n} ${n === 1 ? 'tarea' : 'tareas'}`;
      } else {
        fResumen.textContent = `Mostrando ${n} de ${todas.length} ${todas.length === 1 ? 'tarea' : 'tareas'}`;
      }
    }

    if (fLimpiar) {
      fLimpiar.hidden = !hayFiltros;
    }

    if (btnExpandir) {
      btnExpandir.hidden = visibles.length === 0;
      const todasAbiertas = visibles.length > 0 && visibles.every((t) => abiertas.has(t.url));
      btnExpandir.dataset.expandido = todasAbiertas ? '1' : '0';
      const lbl = btnExpandir.querySelector('span');
      if (lbl) lbl.textContent = todasAbiertas ? 'Contraer todo' : 'Expandir todo';
    }
  }

  function pintar() {
    const tokens = normalizar(busqueda.trim()).split(/\s+/).filter(Boolean);
    const tuteladoId = fTutelado ? fTutelado.value : '';
    const materiaId = fMateria ? fMateria.value : '';

    const base = todas.filter((t) => {
      if (tuteladoId && String(t.tutelado_id ?? t.tutelado?.id ?? '') !== tuteladoId) return false;
      if (materiaId === 'sin' && t.materia_id) return false;
      if (materiaId && materiaId !== 'sin' && String(t.materia_id ?? '') !== materiaId) return false;
      if (!coincideBusqueda(indiceBusqueda.get(t) ?? textoBuscable(t), tokens)) return false;
      return true;
    });

    actualizarContadores(base);

    const fnEstado = filtrosEstado[estado] || filtrosEstado[estadoInicial];
    const visibles = base.filter(fnEstado);
    visiblesActuales = visibles;
    baseActualLength = base.length;

    const hayFiltros = Boolean(tokens.length || tuteladoId || materiaId || estado !== estadoInicial);
    actualizarBarraResultados(baseActualLength, visibles);

    if (!visibles.length) {
      cont.innerHTML = htmlVacio({
        hayTareas: todas.length > 0,
        hayFiltros,
        mensajeSinTareas,
        ctaCrearHref,
      });
      return;
    }

    cont.innerHTML = visibles.map(renderTarjeta).join('');
    aplicarColoresMateria(cont);
  }

  function limpiarFiltros() {
    busqueda = '';
    if (fBuscar) fBuscar.value = '';
    if (fLimpiarBusq) fLimpiarBusq.hidden = true;
    if (fTutelado) fTutelado.value = '';
    if (fMateria) fMateria.value = '';
    marcarEstado(estadoInicial);
    pintar();
  }

  // ---- Eventos ----
  fEstado.addEventListener('click', (e) => {
    const b = e.target.closest('[data-estado]');
    if (!b) return;
    marcarEstado(b.dataset.estado);
    pintar();
  });

  if (fBuscar) {
    fBuscar.addEventListener('input', () => {
      busqueda = fBuscar.value;
      if (fLimpiarBusq) fLimpiarBusq.hidden = busqueda.length === 0;
      pintar();
    });
    fBuscar.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && busqueda) {
        e.preventDefault();
        busqueda = '';
        fBuscar.value = '';
        if (fLimpiarBusq) fLimpiarBusq.hidden = true;
        pintar();
      }
    });
  }

  if (fLimpiarBusq) {
    fLimpiarBusq.addEventListener('click', () => {
      busqueda = '';
      if (fBuscar) {
        fBuscar.value = '';
        fBuscar.focus();
      }
      fLimpiarBusq.hidden = true;
      pintar();
    });
  }

  if (fTutelado) {
    fTutelado.addEventListener('change', pintar);
  }

  if (fMateria) {
    fMateria.addEventListener('change', pintar);
  }

  if (fLimpiar) {
    fLimpiar.addEventListener('click', limpiarFiltros);
  }

  if (btnExpandir) {
    btnExpandir.addEventListener('click', () => {
      const expandir = btnExpandir.dataset.expandido !== '1';
      visiblesActuales.forEach((t) => {
        if (expandir) abiertas.add(t.url);
        else abiertas.delete(t.url);
      });
      cont.querySelectorAll('details.tarea-card').forEach((d) => {
        d.open = expandir;
      });
      actualizarBarraResultados(baseActualLength, visiblesActuales);
    });
  }

  // Recuerda qué tareas están abiertas (toggle no burbujea: se escucha en captura)
  cont.addEventListener('toggle', (e) => {
    const d = e.target;
    if (!d.matches?.('details.tarea-card')) return;
    if (d.open) abiertas.add(d.dataset.url);
    else abiertas.delete(d.dataset.url);
    actualizarBarraResultados(baseActualLength, visiblesActuales);
  }, true);

  cont.addEventListener('click', (e) => {
    if (e.target.closest('[data-act="limpiar-filtros"]')) {
      limpiarFiltros();
    }
  });

  marcarEstado(estado);

  return {
    setTareas(lista) {
      todas = lista || [];
      indiceBusqueda = new WeakMap();
      for (const t of todas) {
        indiceBusqueda.set(t, textoBuscable(t));
      }
      pintar();
    },
    getTareas() {
      return todas;
    },
    pintar,
    limpiarFiltros,
  };
}
