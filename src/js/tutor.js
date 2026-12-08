import {
  esc, post, get, toast, barra, barraMini, chipFecha, chipMateria,
  insignia, abrirHistorial, activarCierres,
} from './modules/comun.js';
import { crearPanelFiltros, mostrarCargando } from './modules/panel-tareas.js';

(function () {
  const cont = document.querySelector('#tareas');
  const fTutelado = document.querySelector('#f-tutelado');
  const fEstado = document.querySelector('#f-estado');
  const abiertas = new Set();

  activarCierres();

  function etiquetaTutelado(tu) {
    if (!tu) return '';
    const extra = [tu.alias ? `(${esc(tu.alias)})` : '', tu.curso ? esc(tu.curso) : '']
      .filter(Boolean)
      .join(' · ');
    return `<span class="tutelado-tag" title="Pertenece a ${esc(tu.nombre)}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      <span><strong>${esc(tu.nombre)}</strong>${extra ? ` <small>${extra}</small>` : ''}</span>
    </span>`;
  }

  function pintarParte(p) {
    let acciones = '';
    if (p.estado === 'hecha') {
      acciones = `
        <input type="text" class="com" placeholder="Comentario opcional..." maxlength="500" aria-label="Comentario">
        <div class="parte-btns">
          <button class="btn-sec" data-act="devolver" data-id="${p.id}">Devolver</button>
          <button class="btn-prim" data-act="aprobar" data-id="${p.id}">Aprobar</button>
        </div>`;
    } else if (p.estado === 'pendiente') {
      const espera = p.devuelta
        ? 'Esperando corrección del tutelado'
        : 'El tutelado aún no la entrega';
      acciones = `
        <span class="parte-espera">${espera}</span>
        <div class="parte-btns">
          <button class="btn-link" data-act="aprobar" data-id="${p.id}" title="Dar por aprobada sin esperar a que el tutelado la entregue">Aprobar sin entrega</button>
        </div>`;
    } else if (p.estado === 'aprobada') {
      acciones = `
        <div class="parte-btns">
          <button class="btn-link" data-act="reabrir" data-id="${p.id}">Reabrir</button>
        </div>`;
    }
    const com = p.comentario ? `<p class="comentario">«${esc(p.comentario)}»</p>` : '';
    const listaCls = p.estado === 'aprobada' ? ' parte-lista' : '';
    return `<li class="parte${listaCls}" data-id="${p.id}">
      <div class="parte-fila"><span>${esc(p.titulo)}</span> ${insignia(p.estado, 'tutor', p.devuelta)}</div>
      ${com}<div class="parte-acc">${acciones}</div></li>`;
  }

  function renderTarjeta(t) {
    const pr = t.progreso;
    const porRev = t.partes.filter((p) => p.estado === 'hecha').length;
    const estadoTxt = pr.completa
      ? '<span class="badge-done">Completada</span>'
      : `<span class="prog">${pr.ok}/${pr.total} partes</span>`;
    const rev = porRev ? `<span class="est est-hecha">${porRev} por revisar</span>` : '';
    const venc = t.vencida ? '<span class="venc">Vencida</span>' : '';
    const clsEstado = t.vencida
      ? ' vencida'
      : (pr.completa ? ' estado-completa' : (porRev ? ' estado-revision' : ''));

    return `<details class="tarea-card${clsEstado}" data-url="${esc(t.url)}"${abiertas.has(t.url) ? ' open' : ''}>
      <summary class="cab">
        <div class="cab-titulo">
          <h4>${esc(t.titulo)}</h4>
          <p class="meta">${etiquetaTutelado(t.tutelado)}${chipMateria(t.materia)}${chipFecha(t)}${venc}</p>
        </div>
        <div class="cab-estado">${barraMini(t.partes)}${rev}${estadoTxt}</div>
      </summary>
      <div class="cuerpo">
        ${t.descripcion ? `<p class="desc">${esc(t.descripcion)}</p>` : ''}
        ${barra(t.partes)}
        <ul class="partes">${t.partes.map(pintarParte).join('')}</ul>
        <footer>
          <div class="footer-izq">
            ${pr.completa ? '' : '<button class="btn-prim" data-act="completar">Completar todo</button>'}
            <button class="btn-link" data-act="editar">Editar</button>
            <button class="btn-link" data-act="duplicar">Duplicar</button>
            <button class="btn-link" data-act="historial">Historial</button>
          </div>
          <div class="footer-der">
            <button class="btn-link peligro" data-act="eliminar">Eliminar</button>
          </div>
        </footer>
      </div>
    </details>`;
  }

  const panel = crearPanelFiltros({
    cont,
    fEstado,
    fTutelado,
    estadoInicial: 'porRevisar',
    filtrosEstado: {
      porRevisar: (t) => t.partes.some((p) => p.estado === 'hecha'),
      pendientes: (t) => t.partes.some((p) => p.estado === 'pendiente'),
      devueltas: (t) => t.partes.some((p) => p.devuelta && p.estado === 'pendiente'),
      completas: (t) => t.progreso.completa,
      todas: () => true,
    },
    abiertas,
    mensajeSinTareas: 'Todavía no has creado tareas para tus tutelados.',
    ctaCrearHref: '/crear-tarea',
    renderTarjeta,
  });

  async function cargar() {
    if (!panel.getTareas().length) mostrarCargando(cont);
    const data = await get('/api/tareas');
    panel.setTareas(data.tareas || []);
  }

  // ---- Revisar partes ----
  async function revisar(btn, accion) {
    const li = btn.closest('.parte');
    const comentario = li.querySelector('.com')?.value || '';
    btn.disabled = true;
    const r = await post('/api/parte/revisar', { id: btn.dataset.id, accion, comentario });
    toast(r.ok ? 'Hecho' : r.mensaje, !r.ok);
    if (r.ok) cargar(); else btn.disabled = false;
  }

  // ---- Editar ----
  const dlgEditar = document.querySelector('#dlg-editar');
  const formEditar = document.querySelector('#form-editar');
  const listaPartes = document.querySelector('#editar-partes');

  function filaParte(id = '', titulo = '') {
    return `<div class="np-row">
      <input type="text" class="np-in" data-id="${id}" value="${esc(titulo)}" placeholder="Nombre de la parte" aria-label="Parte">
      <button type="button" class="btn-link peligro" data-act="quitar-parte">Quitar</button></div>`;
  }

  function abrirEditar(url) {
    const t = panel.getTareas().find((x) => x.url === url);
    if (!t) return;
    formEditar.url.value = t.url;
    formEditar.titulo.value = t.titulo;
    if (formEditar.materia_id) {
      formEditar.materia_id.value = t.materia_id ? String(t.materia_id) : '';
    }
    formEditar.descripcion.value = t.descripcion || '';
    formEditar.fecha_limite.value = t.fecha_limite || '';
    listaPartes.innerHTML = t.partes.map((p) => filaParte(p.id, p.titulo)).join('');
    dlgEditar.showModal();
  }

  formEditar.addEventListener('submit', async (e) => {
    e.preventDefault();
    const partes = [...listaPartes.querySelectorAll('.np-in')].map((i) => ({
      id: i.dataset.id ? Number(i.dataset.id) : null,
      titulo: i.value,
    }));
    const fd = new FormData(formEditar);
    fd.set('partes', JSON.stringify(partes));
    const r = await post('/api/tarea/actualizar', fd);
    toast(r.ok ? 'Tarea actualizada' : r.mensaje, !r.ok);
    if (r.ok) { dlgEditar.close(); cargar(); }
  });

  // ---- Duplicar ----
  const dlgDup = document.querySelector('#dlg-duplicar');
  const formDup = document.querySelector('#form-duplicar');
  formDup.addEventListener('submit', async (e) => {
    e.preventDefault();
    const r = await post('/api/tarea/duplicar', new FormData(formDup));
    toast(r.ok ? `Copiada a ${r.copiadas} tutelado(s)` : r.mensaje, !r.ok);
    if (r.ok) { dlgDup.close(); cargar(); }
  });

  // ---- Delegación de eventos ----
  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    const act = b.dataset.act;
    const url = b.closest('.tarea-card')?.dataset.url;

    if (['aprobar', 'devolver', 'reabrir'].includes(act)) return revisar(b, act);
    if (act === 'completar') {
      if (!confirm('¿Marcar como aprobadas todas las partes de esta tarea?')) return;
      b.disabled = true;
      const r = await post('/api/tarea/completar', { url });
      toast(r.ok ? 'Tarea completada' : r.mensaje, !r.ok);
      if (r.ok) cargar(); else b.disabled = false;
      return;
    }
    if (act === 'editar') return abrirEditar(url);
    if (act === 'duplicar') {
      formDup.reset();
      formDup.url.value = url;
      return dlgDup.showModal();
    }
    if (act === 'historial') return abrirHistorial(url);
    if (act === 'eliminar') {
      if (!confirm('¿Eliminar esta tarea con sus partes y su historial?')) return;
      const r = await post('/api/tarea/eliminar', { url });
      toast(r.ok ? 'Tarea eliminada' : r.mensaje, !r.ok);
      if (r.ok) { abiertas.delete(url); cargar(); }
    }
    if (act === 'add-parte-edit') listaPartes.insertAdjacentHTML('beforeend', filaParte());
    if (act === 'quitar-parte') b.closest('.np-row').remove();
  });

  cargar();
})();
