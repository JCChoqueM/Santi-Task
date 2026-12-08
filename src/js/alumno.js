import {
  esc, post, get, toast, barra, barraMini, chipFecha, chipMateria,
  insignia, abrirHistorial, activarCierres,
} from './modules/comun.js';
import { crearPanelFiltros, mostrarCargando } from './modules/panel-tareas.js';

(function () {
  const cont = document.querySelector('#tareas');
  const fEstado = document.querySelector('#f-estado');
  const abiertas = new Set();

  activarCierres();

  function parte(p) {
    const aviso = p.devuelta
      ? `<div class="aviso-devuelta"><strong>Tu tutor pidió correcciones</strong>
         ${p.comentario ? `<p>«${esc(p.comentario)}»</p>` : ''}</div>`
      : (p.comentario ? `<p class="comentario">«${esc(p.comentario)}»</p>` : '');
    let boton = '';
    if (p.estado === 'pendiente') {
      boton = `<button class="btn-prim" data-act="hecha" data-id="${p.id}">Ya lo hice</button>`;
    } else if (p.estado === 'hecha') {
      boton = `<button class="btn-sec" data-act="cancelar-hecha" data-id="${p.id}">Cancelar entrega</button>`;
    }
    const listaCls = p.estado === 'aprobada' ? ' parte-lista' : '';
    return `<li class="parte${listaCls}">
      <div class="parte-fila"><span>${esc(p.titulo)}</span> ${insignia(p.estado, 'tutelado', p.devuelta)}</div>
      ${aviso}<div class="parte-acc">${boton ? `<div class="parte-btns">${boton}</div>` : ''}</div></li>`;
  }

  function renderTarjeta(t) {
    const pr = t.progreso;
    const estadoBadge = pr.completa
      ? '<span class="badge-done">Completada</span>'
      : `<span class="prog">${pr.ok}/${pr.total} partes</span>`;
    const porHacer = t.partes.filter((p) => p.estado === 'pendiente').length;
    const devueltas = t.partes.filter((p) => p.devuelta && p.estado === 'pendiente').length;
    const enRevision = t.partes.filter((p) => p.estado === 'hecha').length;
    const aviso = devueltas
      ? '<span class="est est-devuelta">Corregir</span>'
      : (porHacer ? `<span class="est est-pendiente">${porHacer} por hacer</span>` : '');
    const clsEstado = t.vencida
      ? ' vencida'
      : (pr.completa ? ' estado-completa' : (devueltas ? ' estado-devuelta' : (enRevision ? ' estado-revision' : '')));

    return `<details class="tarea-card${clsEstado}" data-url="${esc(t.url)}"${abiertas.has(t.url) ? ' open' : ''}>
      <summary class="cab">
        <div class="cab-titulo">
          <h4>${esc(t.titulo)}</h4>
          <p class="meta">${chipMateria(t.materia)}${chipFecha(t)}${t.vencida ? '<span class="venc">Vencida</span>' : ''}</p>
        </div>
        <div class="cab-estado">${barraMini(t.partes)}${aviso}${estadoBadge}</div>
      </summary>
      <div class="cuerpo">
        ${t.descripcion ? `<p class="desc">${esc(t.descripcion)}</p>` : ''}
        ${barra(t.partes)}
        <ul class="partes">${t.partes.map(parte).join('')}</ul>
        <footer>
          <div class="footer-izq">
            ${porHacer ? '<button class="btn-prim" data-act="todo-hecho">Marcar todo como hecho</button>' : ''}
            <button class="btn-link" data-act="historial">Historial</button>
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
      devueltas: (t) => t.partes.some((p) => p.devuelta && p.estado === 'pendiente'),
      enRevision: (t) => t.partes.some((p) => p.estado === 'hecha'),
      completas: (t) => t.progreso.completa,
      todas: () => true,
    },
    abiertas,
    mensajeSinTareas: 'No tienes tareas asignadas por ahora.',
    renderTarjeta,
  });

  async function cargar() {
    if (!panel.getTareas().length) mostrarCargando(cont);
    const data = await get('/api/tareas');
    panel.setTareas(data.tareas || []);
  }

  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    if (b.dataset.act === 'hecha') {
      b.disabled = true;
      const r = await post('/api/parte/hecha', { id: b.dataset.id });
      toast(r.mensaje, !r.ok);
      if (r.ok) cargar(); else b.disabled = false;
    }
    if (b.dataset.act === 'cancelar-hecha') {
      b.disabled = true;
      const r = await post('/api/parte/cancelar', { id: b.dataset.id });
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
    if (b.dataset.act === 'historial') {
      abrirHistorial(b.closest('.tarea-card').dataset.url);
    }
  });

  cargar();
})();
