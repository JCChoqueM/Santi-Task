import { esc, post, get, toast, fmtFecha, barra, insignia, abrirHistorial, activarCierres } from './modules/comun.js';

(function () {
  const cont = document.querySelector('#tareas');
  const fTutelado = document.querySelector('#f-tutelado');
  const fEstado = document.querySelector('#f-estado');
  let tareas = [];
  let estado = 'porRevisar';       // al abrir o recargar siempre empieza en «Por revisar»
  const abiertas = new Set();      // tareas desplegadas: se recuerdan en memoria; al recargar la página todas vuelven contraídas

  const FILTROS = {
    todas: () => true,
    porRevisar: (t) => t.partes.some((p) => p.estado === 'hecha'),
    pendientes: (t) => t.partes.some((p) => p.estado === 'pendiente'),
    completas: (t) => t.progreso.completa,
  };

  activarCierres();

  async function cargar() {
    const q = new URLSearchParams();
    if (fTutelado.value) q.set('tutelado', fTutelado.value);
    const data = await get('/api/tareas?' + q);
    tareas = data.tareas || [];
    pintar();
  }

  function pintarParte(p) {
    let acciones = '';
    if (p.estado === 'hecha') {
      acciones = `
        <input type="text" class="com" placeholder="Comentario (opcional)" maxlength="500" aria-label="Comentario">
        <button class="btn-prim" data-act="aprobar" data-id="${p.id}">Aprobar</button>
        <button class="btn-sec" data-act="devolver" data-id="${p.id}">Devolver</button>`;
    } else if (p.estado === 'pendiente') {
      // El tutor puede aprobar aunque el alumno no la haya marcado como hecha
      acciones = `<button class="btn-prim" data-act="aprobar" data-id="${p.id}">Aprobar</button>`;
    } else if (p.estado === 'aprobada') {
      acciones = `<button class="btn-link" data-act="reabrir" data-id="${p.id}">Reabrir</button>`;
    }
    const com = p.comentario ? `<p class="comentario">«${esc(p.comentario)}»</p>` : '';
    return `<li class="parte" data-id="${p.id}">
      <div class="parte-fila"><span>${esc(p.titulo)}</span> ${insignia(p.estado, 'tutor')}</div>
      ${com}<div class="parte-acc">${acciones}</div></li>`;
  }

  function pintarContadores() {
    for (const k of Object.keys(FILTROS)) {
      const n = fEstado.querySelector(`[data-n="${k}"]`);
      if (n) n.textContent = tareas.filter(FILTROS[k]).length;
    }
  }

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

  function pintar() {
    pintarContadores();
    const visibles = tareas.filter(FILTROS[estado]);   // el servidor ya las envía de la más nueva a la más antigua
    if (!visibles.length) {
      cont.innerHTML = '<p class="vacio">No hay tareas para mostrar.</p>';
      return;
    }
    cont.innerHTML = visibles.map((t) => {
      const pr = t.progreso;
      const porRev = t.partes.filter((p) => p.estado === 'hecha').length;
      const estadoTxt = pr.completa
        ? '<span class="badge-done">Completada</span>'
        : `<span class="prog">${pr.ok} de ${pr.total} partes</span>`;
      const rev = porRev ? `<span class="est est-hecha">${porRev} por revisar</span>` : '';
      const venc = t.vencida ? '<span class="venc">Vencida</span>' : '';
      const dueno = etiquetaTutelado(t.tutelado);
      return `<details class="tarea-card${t.vencida ? ' vencida' : ''}" data-url="${esc(t.url)}"${abiertas.has(t.url) ? ' open' : ''}>
        <summary class="cab">
          <div class="cab-titulo"><h4>${esc(t.titulo)}</h4>
          <p class="meta">${dueno}<span>${t.fecha_limite ? 'Para el ' + fmtFecha(t.fecha_limite) : 'Sin fecha'}</span> ${venc}</p></div>
          <div class="cab-estado">${rev}${estadoTxt}</div>
        </summary>
        <div class="cuerpo">
          ${t.descripcion ? `<p class="desc">${esc(t.descripcion)}</p>` : ''}
          ${barra(t.partes)}
          <ul class="partes">${t.partes.map(pintarParte).join('')}</ul>
          <footer>
            ${pr.completa ? '' : '<button class="btn-prim" data-act="completar">Completado</button>'}
            <button class="btn-link" data-act="editar">Editar</button>
            <button class="btn-link" data-act="duplicar">Duplicar</button>
            <button class="btn-link" data-act="historial">Historial</button>
            <button class="btn-link peligro" data-act="eliminar">Eliminar</button>
          </footer>
        </div>
      </details>`;
    }).join('');
  }

  // Recuerda qué tareas están abiertas (el evento toggle no burbujea: se escucha en captura)
  cont.addEventListener('toggle', (e) => {
    const d = e.target;
    if (!d.matches?.('details.tarea-card')) return;
    d.open ? abiertas.add(d.dataset.url) : abiertas.delete(d.dataset.url);
  }, true);

  // ---- Filtro por estado (no se guarda: al recargar vuelve a «Por revisar») ----
  function marcarEstado(nuevo) {
    estado = nuevo;
    fEstado.querySelectorAll('[data-estado]').forEach((x) => {
      const on = x.dataset.estado === estado;
      x.classList.toggle('activo', on);
      x.setAttribute('aria-checked', on);
    });
  }

  fEstado.addEventListener('click', (e) => {
    const b = e.target.closest('[data-estado]');
    if (!b) return;
    marcarEstado(b.dataset.estado);
    pintar();
  });

  marcarEstado(estado);

  // ---- Revisar partes ----
  async function revisar(btn, accion) {
    const li = btn.closest('.parte');
    const comentario = li.querySelector('.com')?.value || '';
    const r = await post('/api/parte/revisar', { id: btn.dataset.id, accion, comentario });
    toast(r.ok ? 'Hecho' : r.mensaje, !r.ok);
    if (r.ok) cargar();
  }

  // ---- Editar ----
  const dlgEditar = document.querySelector('#dlg-editar');
  const formEditar = document.querySelector('#form-editar');
  const listaPartes = document.querySelector('#editar-partes');

  function filaParte(id = '', titulo = '') {
    return `<div class="np-row">
      <input type="text" class="np-in" data-id="${id}" value="${esc(titulo)}" placeholder="Parte" aria-label="Parte">
      <button type="button" class="btn-link" data-act="quitar-parte">Quitar</button></div>`;
  }

  function abrirEditar(url) {
    const t = tareas.find((x) => x.url === url);
    formEditar.url.value = t.url;
    formEditar.titulo.value = t.titulo;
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
      if (r.ok) cargar();
    }
    if (act === 'add-parte-edit') listaPartes.insertAdjacentHTML('beforeend', filaParte());
    if (act === 'quitar-parte') b.closest('.np-row').remove();
  });

  fTutelado.addEventListener('change', cargar);
  cargar();
})();
