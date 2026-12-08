// Escapa texto antes de ponerlo en innerHTML (equivale a esc() de ClaudeTask)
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
    if (t.matches(':popover-open')) t.hidePopover();   // lo reabre por encima de lo último abierto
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

// Hora del servidor "2026-11-05 05:15:12" (MySQL la guarda en UTC en DOM Cloud, LIM-19)
// -> la misma hora en la zona del navegador, mismo formato. Si no se entiende, se deja igual.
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

export function insignia(estado, rol) {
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
  const { historial = [] } = await get('/api/historial?url=' + encodeURIComponent(url));
  ul.innerHTML = historial.length
    ? historial.map((h) =>
        `<li><strong>${esc(h.por)}</strong> ${ACCIONES[h.accion] || esc(h.accion)} «${esc(h.parte)}»
         <small>${esc(fmtHora(h.cuando))}</small></li>`).join('')
    : '<li>Sin movimientos todavía.</li>';
  dlg.showModal();
}

// Cierra cualquier <dialog> con data-act="cerrar"
export function activarCierres() {
  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-act="cerrar"]')) e.target.closest('dialog').close();
  });
}
