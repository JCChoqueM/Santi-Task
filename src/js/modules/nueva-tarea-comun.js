import { post, toast } from './comun.js';

/** Inicializa el constructor dinámico de partes y el envío de formularios de nueva tarea. */
export function inicializarFormNuevaTarea({ endpoint, redirigir }) {
  const form = document.querySelector('#form-tarea');
  if (!form) return;

  const cont = document.querySelector('#partes');
  const msg = document.querySelector('#msg');
  const btnEnviar = form.querySelector('[type="submit"]');

  function renumerar() {
    cont.querySelectorAll('.np-row').forEach((row, idx) => {
      const num = row.querySelector('.np-num');
      if (num) num.textContent = String(idx + 1);
      const quitar = row.querySelector('[data-quitar]');
      if (quitar) quitar.hidden = cont.children.length <= 1;
    });
  }

  function agregarFila(enfocar = false) {
    const d = document.createElement('div');
    d.className = 'np-row';
    d.innerHTML = `<span class="np-num" aria-hidden="true"></span>
      <input type="text" class="np-in" placeholder="Ej. Leer capítulo y hacer resumen" aria-label="Parte de la tarea">
      <button type="button" class="btn-link peligro" data-quitar>Quitar</button>`;
    cont.appendChild(d);
    renumerar();
    if (enfocar) d.querySelector('.np-in')?.focus();
  }

  agregarFila();

  document.querySelector('#add-parte')?.addEventListener('click', () => agregarFila(true));

  cont.addEventListener('click', (e) => {
    if (e.target.closest('[data-quitar]')) {
      e.target.closest('.np-row')?.remove();
      renumerar();
    }
  });

  // Enter dentro de una parte añade rápidamente la siguiente parte
  cont.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && e.target.classList.contains('np-in')) {
      e.preventDefault();
      if (e.target.value.trim() !== '') {
        agregarFila(true);
      }
    }
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    msg.hidden = true;
    const fd = new FormData(form);
    cont.querySelectorAll('.np-in').forEach((i) => fd.append('partes[]', i.value));

    if (btnEnviar) btnEnviar.disabled = true;
    let r;
    try {
      r = await post(endpoint, fd);
    } finally {
      if (btnEnviar) btnEnviar.disabled = false;
    }

    if (!r.ok) {
      msg.textContent = r.mensaje;
      msg.className = 'alerta error';
      msg.hidden = false;
      return;
    }
    toast('Tarea creada');
    window.location.href = redirigir;
  });
}
