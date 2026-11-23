import { esc, post, get, toast, fmtFecha, barra, insignia, abrirHistorial, activarCierres } from './modules/comun.js';

(function () {
  const cont = document.querySelector('#tareas');
  const abiertas = new Set();      // tareas desplegadas: se recuerdan en memoria; al recargar la página todas vuelven contraídas
  activarCierres();

  const fEstado = document.querySelector('#f-estado');
  let tareas = [];
  let estado = 'pendientes';       // al abrir o recargar siempre empieza en «Pendientes»

  const FILTROS = {
    pendientes: (t) => t.partes.some((p) => p.estado === 'pendiente'),
    enRevision: (t) => t.partes.some((p) => p.estado === 'hecha'),
    completas: (t) => t.progreso.completa,
    todas: () => true,
  };

  async function cargar() {
    const data = await get('/api/tareas');
    tareas = data.tareas || [];      // el servidor las envía de la más nueva a la más antigua
    pintar();
  }

  function pintar() {
    for (const k of Object.keys(FILTROS)) {
      const n = fEstado.querySelector(`[data-n="${k}"]`);
      if (n) n.textContent = tareas.filter(FILTROS[k]).length;
    }
    const visibles = tareas.filter(FILTROS[estado]);
    if (!visibles.length) {
      cont.innerHTML = `<p class="vacio">${tareas.length ? 'No hay tareas para mostrar.' : 'No tienes tareas por ahora.'}</p>`;
      return;
    }
    cont.innerHTML = visibles.map(tarjeta).join('');
  }

  // ---- Filtro por estado (no se guarda: al recargar vuelve a «Pendientes») ----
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

  function parte(p) {
    const aviso = p.devuelta
      ? `<div class="aviso-devuelta"><strong>Tu tutor pidió correcciones.</strong>
         ${p.comentario ? `<p>«${esc(p.comentario)}»</p>` : ''}</div>`
      : (p.comentario ? `<p class="comentario">«${esc(p.comentario)}»</p>` : '');
    const boton = p.estado === 'pendiente'
      ? `<button class="btn-prim" data-act="hecha" data-id="${p.id}">Ya lo hice</button>`
      : '';
    return `<li class="parte">
      <div class="parte-fila"><span>${esc(p.titulo)}</span> ${insignia(p.estado, 'tutelado')}</div>
      ${aviso}<div class="parte-acc">${boton}</div></li>`;
  }

  function tarjeta(t) {
    const pr = t.progreso;
    const estado = pr.completa
      ? '<span class="badge-done">Completada</span>'
      : `<span class="prog">${pr.ok} de ${pr.total} partes</span>`;
    const porHacer = t.partes.filter((p) => p.estado === 'pendiente').length;
    const devueltas = t.partes.filter((p) => p.devuelta && p.estado === 'pendiente').length;
    const aviso = devueltas
      ? '<span class="est est-hecha">Corregir</span>'
      : (porHacer ? `<span class="est est-pendiente">${porHacer} por hacer</span>` : '');
    return `<details class="tarea-card${t.vencida ? ' vencida' : ''}" data-url="${esc(t.url)}"${abiertas.has(t.url) ? ' open' : ''}>
      <summary class="cab">
        <div class="cab-titulo"><h4>${esc(t.titulo)}</h4>
        <p class="meta">${t.fecha_limite ? 'Para el ' + fmtFecha(t.fecha_limite) : 'Sin fecha'}
        ${t.vencida ? '<span class="venc">Vencida</span>' : ''}</p></div>
        <div class="cab-estado">${aviso}${estado}</div>
      </summary>
      <div class="cuerpo">
        ${t.descripcion ? `<p class="desc">${esc(t.descripcion)}</p>` : ''}
        ${barra(t.partes)}
        <ul class="partes">${t.partes.map(parte).join('')}</ul>
        <footer>
          ${porHacer ? '<button class="btn-prim" data-act="todo-hecho">Marcar todo como hecho</button>' : ''}
          <button class="btn-link" data-act="historial">Historial</button>
        </footer>
      </div>
    </details>`;
  }

  // Recuerda qué tareas están abiertas (el evento toggle no burbujea: se escucha en captura)
  cont.addEventListener('toggle', (e) => {
    const d = e.target;
    if (!d.matches?.('details.tarea-card')) return;
    d.open ? abiertas.add(d.dataset.url) : abiertas.delete(d.dataset.url);
  }, true);

  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    if (b.dataset.act === 'hecha') {
      b.disabled = true;                       // evita el doble clic
      const r = await post('/api/parte/hecha', { id: b.dataset.id });
      toast(r.mensaje, !r.ok);
      if (r.ok) cargar(); else b.disabled = false;
    }
    if (b.dataset.act === 'todo-hecho') {
      const url = b.closest('.tarea-card').dataset.url;
      b.disabled = true;
      const r = await post('/api/tarea/hechas', { url });
      toast(r.mensaje, !r.ok);
      if (r.ok) cargar(); else b.disabled = false;
    }
    if (b.dataset.act === 'historial') abrirHistorial(b.closest('.tarea-card').dataset.url);
  });

  cargar();
})();
