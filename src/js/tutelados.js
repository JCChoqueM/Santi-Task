import { post, toast, activarCierres } from './modules/comun.js';

(function () {
  const form = document.querySelector('#form-tutelado');
  const msg = document.querySelector('#msg');
  const creado = document.querySelector('#creado');
  const enviar = form.querySelector('[type="submit"]');
  const dlgRelevo = document.querySelector('#dlg-relevo');
  const formRelevo = document.querySelector('#form-relevo');
  const dlgReset = document.querySelector('#dlg-reset');
  const formReset = document.querySelector('#form-reset');
  const dlgVincular = document.querySelector('#dlg-vincular');
  const formVincular = document.querySelector('#form-vincular');
  const fTutelados = document.querySelector('#f-tutelados');
  const sinMatch = document.querySelector('#tutelados-sin-match');

  activarCierres();

  // Muestra el resultado y recarga para ver la lista al día
  const listo = (r) => {
    toast(r.mensaje, !r.ok);
    if (r.ok) setTimeout(() => location.reload(), 900);
  };

  if (fTutelados) {
    const cards = [...document.querySelectorAll('.tutelado-card')];
    fTutelados.addEventListener('input', () => {
      const q = fTutelados.value.trim().toLowerCase()
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '');
      let visibles = 0;
      cards.forEach((c) => {
        const txt = (c.dataset.filtro || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const ok = !q || txt.includes(q);
        c.hidden = !ok;
        if (ok) visibles++;
      });
      if (sinMatch) sinMatch.hidden = visibles > 0;
    });
  }

  document.querySelector('#btn-copiar-cred')?.addEventListener('click', async () => {
    const alias = document.querySelector('#c-alias')?.textContent || '';
    const pass = document.querySelector('#c-pass')?.textContent || '';
    try {
      await navigator.clipboard.writeText(`Alias: ${alias}\nContraseña: ${pass}`);
      toast('Datos copiados al portapapeles');
    } catch {
      toast('No se pudo copiar automáticamente', true);
    }
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    msg.hidden = true;
    enviar.disabled = true;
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
    document.querySelector('#c-alias').textContent = r.alias;
    document.querySelector('#c-pass').textContent = r.password;
    creado.hidden = false;
    form.reset();
    toast('Tutelado creado');
    if (!document.querySelector('#nota-recarga')) {
      document.querySelector('.cab-seccion-tutelados')?.insertAdjacentHTML('afterend',
        '<p class="nota" id="nota-recarga">Recarga la página para ver al nuevo tutelado en la lista.</p>');
    }
  });

  document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    const tarjeta = b.closest('[data-id]');
    const id = tarjeta?.dataset.id;
    const nombreAlumno = tarjeta?.querySelector('.tutelado-info h4 span')?.textContent?.trim() || '';

    if (b.dataset.act === 'reset') {
      formReset.reset();
      formReset.id.value = id;
      document.querySelector('#reset-alumno').textContent = nombreAlumno;
      dlgReset.showModal();
      return;
    }
    if (b.dataset.act === 'vincular') {
      formVincular.reset();
      formVincular.tutelado_id.value = id;
      document.querySelector('#vincular-alumno').textContent = nombreAlumno;
      dlgVincular.showModal();
      return;
    }

    const tutorId = b.closest('[data-tutor]')?.dataset.tutor;
    const nombre = b.closest('[data-tutor]')?.dataset.nombre;

    if (b.dataset.act === 'desvincular') {
      const yoMismo = b.textContent.trim() === 'Salir';
      if (!confirm(yoMismo ? '¿Salir de este tutelado?' : '¿Quitar a este tutor?')) return;
      listo(await post('/api/vinculo/eliminar', { tutelado_id: id, tutor_id: tutorId }));
    }

    if (b.dataset.act === 'hacer-responsable') {
      if (!confirm(`¿Proponer a ${nombre} como responsable? Tendrá que aceptar.`)) return;
      listo(await post('/api/vinculo/responsable', { tutelado_id: id, tutor_id: tutorId }));
    }

    if (b.dataset.act === 'salir-responsable') {
      const select = formRelevo.querySelector('select');
      select.replaceChildren();
      tarjeta.querySelectorAll('.tutores [data-tutor]').forEach((li) => {
        if (li.dataset.tutor === tutorId) return;
        select.add(new Option(li.dataset.nombre, li.dataset.tutor));
      });
      formRelevo.querySelector('[name="tutelado_id"]').value = id;
      document.querySelector('#relevo-alumno').textContent = nombreAlumno;
      dlgRelevo.showModal();
    }

    if (b.dataset.act === 'eliminar-tutelado') {
      if (!confirm(`Eres el único tutor de ${nombreAlumno}.\n\nSi lo eliminas se borran también todas sus tareas, partes e historial. No se puede deshacer.\n\n¿Eliminar al tutelado?`)) return;
      listo(await post('/api/tutelado/eliminar', { tutelado_id: id }));
    }

    if (b.dataset.act === 'responder') {
      const inv = b.closest('[data-inv]').dataset.inv;
      listo(await post('/api/invitacion/responder', { id: inv, aceptar: b.dataset.aceptar }));
    }
    if (b.dataset.act === 'cancelar-invitacion') {
      listo(await post('/api/invitacion/cancelar', { id: b.closest('[data-inv]').dataset.inv }));
    }
  });

  formReset.addEventListener('submit', async (e) => {
    e.preventDefault();
    const r = await post('/api/tutelado/password', new FormData(formReset));
    toast(r.mensaje, !r.ok);
    if (r.ok) dlgReset.close();
  });

  formVincular.addEventListener('submit', async (e) => {
    e.preventDefault();
    const r = await post('/api/vinculo', new FormData(formVincular));
    if (r.ok) dlgVincular.close();
    listo(r);
  });

  formRelevo.addEventListener('submit', async (e) => {
    e.preventDefault();
    const datos = new FormData(formRelevo);
    datos.set('salir', '1');
    dlgRelevo.close();
    listo(await post('/api/vinculo/responsable', datos));
  });
})();
