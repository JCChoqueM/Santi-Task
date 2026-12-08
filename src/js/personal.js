import { esc, post, get, toast, fmtFecha, barra, insignia, activarCierres } from './modules/comun.js';

// Panel del nivel Personal: la persona marca sus partes como completadas o pendientes (sin revisor)
(function () {
  const cont = document.querySelector('#tareas');
  const abiertas = new Set();      // tareas desplegadas (en memoria; al recargar vuelven contraídas)
  activarCierres();

  const fEstado = document.querySelector('#f-estado');
  let tareas = [];
  let estado = 'pendientes';       // al abrir o recargar siempre empieza en «Pendientes»

  const FILTROS = {
    pendientes: (t) => t.partes.some((p) => p.estado === 'pendiente'),
    completas: (t) => t.progreso.completa,
    todas: () => true,
  };

  async function cargar() {
    const data = await get('/api/personal/tareas');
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
      cont.innerHTML = `<p class="vacio">${tareas.length
        ? 'No hay tareas para mostrar.'
        : 'Aún no tienes tareas. Crea una en «Nueva tarea».'}</p>`;
      return;
    }
    cont.innerHTML = visibles.map(tarjeta).join('');
  }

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
    const hecha = p.estado === 'completada';
    const boton = hecha
      ? `<button class="btn-link" data-act="parte" data-id="${p.id}" data-completada="0">Desmarcar</button>`
      : `<button class="btn-prim" data-act="parte" data-id="${p.id}" data-completada="1">Completar</button>`;
    return `<li class="parte">
      <div class="parte-fila"><span>${esc(p.titulo)}</span> ${insignia(p.estado, 'personal')}</div>
      <div class="parte-acc">${boton}</div></li>`;
  }

  function tarjeta(t) {
    const pr = t.progreso;
    const resumen = pr.completa
      ? '<span class="badge-done">Completada</span>'
      : `<span class="prog">${pr.ok} de ${pr.total} partes</span>`;
    return `<details class="tarea-card${t.vencida ? ' vencida' : ''}" data-url="${esc(t.url)}"${abiertas.has(t.url) ? ' open' : ''}>
      <summary class="cab">
        <div class="cab-titulo"><h4>${esc(t.titulo)}</h4>
        <p class="meta">${t.fecha_limite ? 'Para el ' + fmtFecha(t.fecha_limite) : 'Sin fecha'}
        ${t.vencida ? '<span class="venc">Vencida</span>' : ''}</p></div>
        <div class="cab-estado">${resumen}</div>
      </summary>
      <div class="cuerpo">
        ${t.descripcion ? `<p class="desc">${esc(t.descripcion)}</p>` : ''}
        ${barra(t.partes)}
        <ul class="partes">${t.partes.map(parte).join('')}</ul>
        <footer>
          ${pr.completa ? '' : '<button class="btn-prim" data-act="completar">Completar todo</button>'}
          <button class="btn-link peligro" data-act="eliminar">Eliminar</button>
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

  cont.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    const act = b.dataset.act;
    const url = b.closest('.tarea-card')?.dataset.url;

    if (act === 'parte') {
      b.disabled = true;                       // evita el doble clic
      const r = await post('/api/personal/parte', { id: b.dataset.id, completada: b.dataset.completada });
      if (!r.ok) toast(r.mensaje, true);
      if (r.ok) cargar(); else b.disabled = false;
    }
    if (act === 'completar') {
      b.disabled = true;
      const r = await post('/api/personal/tarea/completar', { url });
      toast(r.ok ? 'Tarea completada' : r.mensaje, !r.ok);
      if (r.ok) cargar(); else b.disabled = false;
    }
    if (act === 'eliminar') {
      if (!confirm('¿Eliminar esta tarea con sus partes?')) return;
      const r = await post('/api/personal/tarea/eliminar', { url });
      toast(r.ok ? 'Tarea eliminada' : r.mensaje, !r.ok);
      if (r.ok) { abiertas.delete(url); cargar(); }
    }
  });

  cargar();
})();
