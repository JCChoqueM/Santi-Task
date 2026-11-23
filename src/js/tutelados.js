import { post, toast, activarCierres } from './modules/comun.js';

(function () {
  const form = document.querySelector('#form-tutelado');
  const msg = document.querySelector('#msg');
  const creado = document.querySelector('#creado');
  const enviar = form.querySelector('[type="submit"]');
  const dlgRelevo = document.querySelector('#dlg-relevo');
  const formRelevo = document.querySelector('#form-relevo');

  activarCierres();

  // Muestra el resultado y recarga para ver la lista al día
  const listo = (r) => {
    toast(r.mensaje, !r.ok);
    if (r.ok) setTimeout(() => location.reload(), 900);   // deja ver el aviso
  };

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    msg.hidden = true;
    enviar.disabled = true;               // evita crear dos tutelados con un doble clic
    let r;
    try {
      r = await post('/api/tutelado', new FormData(form));
    } finally {
      enviar.disabled = false;
    }
    if (!r.ok) {
      msg.textContent = r.mensaje;
      msg.className = 'alerta error';
      msg.hidden = false;
      return;
    }
    // textContent: nunca innerHTML con datos del servidor
    document.querySelector('#c-alias').textContent = r.alias;
    document.querySelector('#c-pass').textContent = r.password;
    creado.hidden = false;
    form.reset();
    toast('Tutelado creado');
    // La lista se refresca al recargar; el aviso se añade una sola vez
    if (!document.querySelector('#nota-recarga')) {
      document.querySelector('.subtitulo').insertAdjacentHTML('afterend',
        '<p class="nota" id="nota-recarga">Recarga la página para ver al nuevo tutelado en la lista.</p>');
    }
  });

  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    const id = b.closest('[data-id]')?.dataset.id;

    if (b.dataset.act === 'reset') {
      const pw = prompt('Nueva contraseña (mínimo 6 caracteres):');
      if (!pw) return;
      const r = await post('/api/tutelado/password', { id, password: pw });
      toast(r.mensaje, !r.ok);
    }
    if (b.dataset.act === 'vincular') {
      const correo = prompt('Correo del tutor al que quieres invitar:');
      if (!correo) return;
      listo(await post('/api/vinculo', { tutelado_id: id, correo }));
    }

    const tutorId = b.closest('[data-tutor]')?.dataset.tutor;
    const nombre = b.closest('[data-tutor]')?.dataset.nombre;

    if (b.dataset.act === 'desvincular') {
      const yoMismo = b.textContent.trim() === 'Salir';
      if (!confirm(yoMismo ? '¿Salir de este tutelado?' : '¿Quitar a este tutor?')) return;
      listo(await post('/api/vinculo/eliminar', { tutelado_id: id, tutor_id: tutorId }));
    }

    // Pasar la responsabilidad a otro tutor (debe aceptar)
    if (b.dataset.act === 'hacer-responsable') {
      if (!confirm(`¿Proponer a ${nombre} como responsable? Tendrá que aceptar.`)) return;
      listo(await post('/api/vinculo/responsable', { tutelado_id: id, tutor_id: tutorId }));
    }

    // El responsable sale: primero elige quién lo releva
    if (b.dataset.act === 'salir-responsable') {
      const tarjeta = b.closest('[data-id]');
      const select = formRelevo.querySelector('select');
      select.replaceChildren();
      tarjeta.querySelectorAll('.tutores [data-tutor]').forEach((li) => {
        if (li.dataset.tutor === tutorId) return;           // yo no
        select.add(new Option(li.dataset.nombre, li.dataset.tutor));   // Option escapa el texto
      });
      formRelevo.querySelector('[name="tutelado_id"]').value = id;
      document.querySelector('#relevo-alumno').textContent = tarjeta.querySelector('h4').firstChild.textContent.trim();
      dlgRelevo.showModal();
    }

    // Único tutor: puede eliminar al tutelado con todo lo suyo
    if (b.dataset.act === 'eliminar-tutelado') {
      const alumno = b.closest('[data-id]').querySelector('h4').firstChild.textContent.trim();
      if (!confirm(`Eres el único tutor de ${alumno}.\n\nSi lo eliminas se borran también todas sus tareas, partes e historial. No se puede deshacer.\n\n¿Eliminar al tutelado?`)) return;
      listo(await post('/api/tutelado/eliminar', { tutelado_id: id }));
    }

    // Invitaciones: aceptar o rechazar las recibidas, cancelar las enviadas
    if (b.dataset.act === 'responder') {
      const inv = b.closest('[data-inv]').dataset.inv;
      listo(await post('/api/invitacion/responder', { id: inv, aceptar: b.dataset.aceptar }));
    }
    if (b.dataset.act === 'cancelar-invitacion') {
      listo(await post('/api/invitacion/cancelar', { id: b.closest('[data-inv]').dataset.inv }));
    }
  });

  formRelevo.addEventListener('submit', async (e) => {
    e.preventDefault();
    const datos = new FormData(formRelevo);
    datos.set('salir', '1');
    dlgRelevo.close();
    listo(await post('/api/vinculo/responsable', datos));
  });
})();
