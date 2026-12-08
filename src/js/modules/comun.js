// Escapa texto antes de ponerlo en innerHTML (equivale a esc() de SchoolTask)
export function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  }[c]));
}

// POST con token CSRF. datos puede ser un objeto o un FormData.
export async function post(url, datos = {}) {
  const fd = datos instanceof FormData ? datos : new FormData();
  if (!(datos instanceof FormData)) {
    for (const [k, v] of Object.entries(datos)) {
      if (Array.isArray(v)) v.forEach((x) => fd.append(k + '[]', x));
      else fd.append(k, v ?? '');
    }
  }
  fd.set('csrf', window.CSRF);
  const r = await fetch(url, { method: 'POST', body: fd });
  const json = await r.json().catch(() => ({ tipo: 'error', mensaje: 'Respuesta no válida' }));
  return { ok: r.ok && json.tipo !== 'error', ...json };
}

export async function get(url) {
  const r = await fetch(url);
  return r.json();
}

// Aviso temporal abajo en pantalla.
// Es un popover manual: va a la capa superior y se ve incluso con un <dialog> abierto.
export function toast(mensaje, error = false) {
  let t = document.querySelector('#toast');
  if (!t) {
    t = document.createElement('div');
    t.id = 'toast';
    t.setAttribute('role', 'status');
    t.setAttribute('popover', 'manual');
    document.body.appendChild(t);
  }
  const popover = typeof t.showPopover === 'function';
  const cerrar = () => {
    if (popover) { if (t.matches(':popover-open')) t.hidePopover(); }
    else t.hidden = true;
  };

  t.textContent = mensaje;
  t.className = error ? 'toast error' : 'toast';
  clearTimeout(t._h);
  if (popover) {
    if (t.matches(':popover-open')) t.hidePopover();
    t.showPopover();
  } else {
    t.hidden = false;
  }
  t._h = setTimeout(cerrar, 3000);
}

// Fecha "2026-11-05" -> "5 nov"
export function fmtFecha(f) {
  if (!f) return '';
  const d = new Date(f + 'T00:00:00');
  return d.toLocaleDateString('es', { day: 'numeric', month: 'short' }).replace('.', '');
}

// Días calendario desde hoy hasta "YYYY-MM-DD" (negativo si ya pasó, null si no hay fecha)
export function diasHasta(f) {
  if (!f) return null;
  const hoy = new Date();
  hoy.setHours(0, 0, 0, 0);
  const limite = new Date(f + 'T00:00:00');
  if (Number.isNaN(limite.getTime())) return null;
  return Math.round((limite - hoy) / 86400000);
}

// Fecha contextual con urgencia relativa para tarjetas de tarea
export function fmtFechaMeta(f, completa = false, vencida = false) {
  const diffDias = diasHasta(f);
  if (diffDias === null) {
    return { texto: 'Sin fecha', clase: '' };
  }
  const corta = fmtFecha(f);

  if (vencida && !completa) {
    const atraso = Math.abs(diffDias);
    const suf = atraso === 1 ? 'ayer' : `hace ${atraso} d`;
    return { texto: `Venció ${suf} (${corta})`, clase: 'vencida' };
  }
  if (!completa) {
    if (diffDias === 0) return { texto: `Vence hoy (${corta})`, clase: 'proxima' };
    if (diffDias === 1) return { texto: `Vence mañana (${corta})`, clase: 'proxima' };
    if (diffDias > 1 && diffDias <= 3) return { texto: `En ${diffDias} días (${corta})`, clase: 'proxima' };
  }
  return { texto: `Para el ${corta}`, clase: '' };
}

export function chipFecha(t) {
  const { texto, clase } = fmtFechaMeta(t.fecha_limite, t.progreso?.completa, t.vencida);
  return `<span class="fecha-chip${clase ? ' ' + clase : ''}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
    <span>${esc(texto)}</span>
  </span>`;
}

export function chipMateria(m) {
  if (!m || !m.nombre) return '';
  const color = /^#[0-9a-f]{6}$/i.test(m.color || '') ? m.color : '#4f46e5';
  return `<span class="materia-tag" data-color="${esc(color)}" title="Materia: ${esc(m.nombre)}">
    <i class="materia-dot" aria-hidden="true"></i>
    <span>${esc(m.nombre)}</span>
  </span>`;
}

// Aplica la variable CSS --materia-color via CSSOM (cumple CSP estricta sin style="")
export function aplicarColoresMateria(root = document) {
  if (!root || typeof root.querySelectorAll !== 'function') return;
  root.querySelectorAll('[data-color]').forEach((el) => {
    const c = el.dataset.color || '';
    if (/^#[0-9a-f]{6}$/i.test(c)) {
      el.style.setProperty('--materia-color', c);
    }
  });
}

// Hora del servidor "2026-11-05 05:15:12" -> hora local del navegador
export function fmtHora(h) {
  const m = /^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2}):(\d{2})$/.exec(h || '');
  if (!m) return h || '';
  const d = new Date(Date.UTC(+m[1], m[2] - 1, +m[3], +m[4], +m[5], +m[6]));
  if (Number.isNaN(d.getTime())) return h;
  const z = (n) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())} ` +
    `${z(d.getHours())}:${z(d.getMinutes())}:${z(d.getSeconds())}`;
}

// Barra segmentada: una celda por parte
export function barra(partes) {
  return '<div class="seg" aria-hidden="true">' +
    partes.map((p) => `<i class="s-${p.estado}"></i>`).join('') + '</div>';
}

// Mini barra segmentada para la cabecera contraída (hasta 12 segmentos visuales)
export function barraMini(partes) {
  if (!partes?.length) return '';
  return '<div class="seg-mini" aria-hidden="true">' +
    partes.slice(0, 12).map((p) => `<i class="s-${p.estado}"></i>`).join('') + '</div>';
}

export function insignia(estado, rol, devuelta = false) {
  if (estado === 'pendiente' && devuelta) {
    const etiqueta = rol === 'tutor' ? 'Devuelta' : 'Por corregir';
    return `<span class="est est-devuelta">${etiqueta}</span>`;
  }
  const textos = {
    tutor:    { pendiente: 'Pendiente', hecha: 'Por revisar', aprobada: 'Aprobada' },
    tutelado: { pendiente: 'Por hacer', hecha: 'Esperando al tutor', aprobada: 'Aprobada' },
    personal: { pendiente: 'Pendiente', completada: 'Completada' },
  };
  return `<span class="est est-${estado}">${textos[rol][estado]}</span>`;
}

const ACCIONES = { hecha: 'marcó como hecha', aprobar: 'aprobó', devolver: 'devolvió', reabrir: 'reabrió' };

export async function abrirHistorial(url) {
  const dlg = document.querySelector('#dlg-historial');
  const ul = document.querySelector('#lista-historial');
  ul.innerHTML = '<li class="hist-cargando">Cargando movimientos...</li>';
  dlg.showModal();
  const { historial = [] } = await get('/api/historial?url=' + encodeURIComponent(url));
  ul.innerHTML = historial.length
    ? historial.map((h) =>
        `<li>
          <span class="hist-linea"><strong>${esc(h.por)}</strong> ${ACCIONES[h.accion] || esc(h.accion)} «${esc(h.parte)}»</span>
          <small>${esc(fmtHora(h.cuando))}</small>
        </li>`).join('')
    : '<li class="hist-vacio">Sin movimientos todavía.</li>';
}

// Cierra cualquier <dialog> con data-act="cerrar" o clic en el backdrop
export function activarCierres() {
  document.addEventListener('click', (e) => {
    const btnCerrar = e.target.closest('[data-act="cerrar"]');
    if (btnCerrar) {
      btnCerrar.closest('dialog')?.close();
      return;
    }
    if (e.target instanceof HTMLDialogElement && e.target.open) {
      const rect = e.target.getBoundingClientRect();
      const fuera =
        e.clientX < rect.left || e.clientX > rect.right ||
        e.clientY < rect.top || e.clientY > rect.bottom;
      if (fuera) e.target.close();
    }
  });
}
