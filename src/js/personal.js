import {
  esc, post, get, toast, barra, barraMini, chipFecha, chipMateria,
  insignia, activarCierres,
} from './modules/comun.js';
import { crearPanelFiltros, mostrarCargando } from './modules/panel-tareas.js';

// Panel del nivel Personal: la persona marca sus partes como completadas o pendientes (sin revisor)
(function () {
  const cont = document.querySelector('#tareas');
  const fEstado = document.querySelector('#f-estado');
  const abiertas = new Set();

  activarCierres();

  function parte(p) {
    const hecha = p.estado === 'completada';
    const boton = hecha
      ? `<button class="btn-link" data-act="parte" data-id="${p.id}" data-completada="0">Desmarcar</button>`
      : `<button class="btn-prim" data-act="parte" data-id="${p.id}" data-completada="1">Completar</button>`;
    return `<li class="parte${hecha ? ' parte-lista' : ''}">
      <div class="parte-fila"><span>${esc(p.titulo)}</span> ${insignia(p.estado, 'personal')}</div>
      <div class="parte-acc"><div class="parte-btns">${boton}</div></div></li>`;
  }

  function renderTarjeta(t) {
    const pr = t.progreso;
    const resumen = pr.completa
      ? '<span class="badge-done">Completada</span>'
      : `<span class="prog">${pr.ok}/${pr.total} partes</span>`;
    const clsEstado = t.vencida
      ? ' vencida'
      : (pr.completa ? ' estado-completa' : '');

    return `<details class="tarea-card${clsEstado}" data-url="${esc(t.url)}"${abiertas.has(t.url) ? ' open' : ''}>
      <summary class="cab">
        <div class="cab-titulo">
          <h4>${esc(t.titulo)}</h4>
          <p class="meta">${chipMateria(t.materia)}${chipFecha(t)}${t.vencida ? '<span class="venc">Vencida</span>' : ''}</p>
        </div>
        <div class="cab-estado">${barraMini(t.partes)}${resumen}</div>
      </summary>
      <div class="cuerpo">
        ${t.descripcion ? `<p class="desc">${esc(t.descripcion)}</p>` : ''}
        ${barra(t.partes)}
        <ul class="partes">${t.partes.map(parte).join('')}</ul>
        <footer>
          <div class="footer-izq">
            ${pr.completa ? '' : '<button class="btn-prim" data-act="completar">Completar todo</button>'}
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
    estadoInicial: 'pendientes',
    filtrosEstado: {
      pendientes: (t) => t.partes.some((p) => p.estado === 'pendiente'),
      completas: (t) => t.progreso.completa,
      todas: () => true,
    },
    abiertas,
    mensajeSinTareas: 'Aún no tienes tareas personales.',
    ctaCrearHref: '/personal/nueva',
    renderTarjeta,
  });

  async function cargar() {
    if (!panel.getTareas().length) mostrarCargando(cont);
    const data = await get('/api/personal/tareas');
    panel.setTareas(data.tareas || []);
  }

  cont.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    const act = b.dataset.act;
    const url = b.closest('.tarea-card')?.dataset.url;

    if (act === 'parte') {
      b.disabled = true;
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
