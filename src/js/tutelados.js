import { esc, post, toast, activarCierres, aplicarColoresMateria } from './modules/comun.js';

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
  const dlgMaterias = document.querySelector('#dlg-materias-tutelado');
  const formMaterias = document.querySelector('#form-materias-tutelado');
  const fModalMaterias = document.querySelector('#f-modal-materias');
  const fTutelados = document.querySelector('#f-tutelados');
  const sinMatch = document.querySelector('#tutelados-sin-match');

  activarCierres();
  aplicarColoresMateria(document);

  function aplicarPreset(contenedor, preset) {
    if (!contenedor) return;
    contenedor.querySelectorAll('.check-materia').forEach((lbl) => {
      const cb = lbl.querySelector('input[type="checkbox"]');
      if (!cb) return;
      const niv = (lbl.dataset.nivel || '').toLowerCase();
      const esBase = lbl.dataset.base === '1';
      if (preset === 'todas') cb.checked = true;
      else if (preset === 'ninguna') cb.checked = false;
      else if (preset === 'primaria') cb.checked = esBase && niv.includes('primaria');
      else if (preset === 'secundaria') cb.checked = esBase && niv.includes('secundaria');
    });
  }

  function renderMateriasEnTarjeta(tarjeta, materias) {
    const lista = tarjeta.querySelector('[data-lista-materias]');
    const nSpan = tarjeta.querySelector('.n-mats');
    const ids = (materias || []).map((m) => Number(m.id));
    tarjeta.dataset.materias = JSON.stringify(ids);
    if (nSpan) nSpan.textContent = String(ids.length);
    if (!lista) return;

    if (!materias || !materias.length) {
      lista.innerHTML = '<span class="nota-sin-materias">Sin materias asignadas todavía.</span>';
      return;
    }
    lista.innerHTML = materias.map((m) => `
      <span class="materia-tag materia-removable" data-materia-id="${Number(m.id)}" data-color="${esc(m.color)}">
        <i class="materia-dot" aria-hidden="true"></i>
        <span>${esc(m.nombre)}</span>
        <button type="button" class="btn-quitar-mat" data-act="quitar-materia-tutelado" aria-label="Quitar ${esc(m.nombre)}" title="Quitar ${esc(m.nombre)}">&times;</button>
      </span>
    `).join('');
    aplicarColoresMateria(lista);
  }

  document.addEventListener('click', (e) => {
    const pCrear = e.target.closest('[data-preset-crear]');
    if (pCrear) {
      aplicarPreset(form, pCrear.dataset.presetCrear);
      return;
    }
    const pModal = e.target.closest('[data-preset-modal]');
    if (pModal) {
      aplicarPreset(formMaterias, pModal.dataset.presetModal);
    }
  });

  if (fModalMaterias && formMaterias) {
    fModalMaterias.addEventListener('input', () => {
      const q = fModalMaterias.value.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
      formMaterias.querySelectorAll('.check-materia').forEach((lbl) => {
        const txt = (lbl.dataset.nombre || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        lbl.hidden = Boolean(q && !txt.includes(q));
      });
    });
  }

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
    if (b.dataset.act === 'gestionar-materias' && dlgMaterias && formMaterias) {
      formMaterias.reset();
      if (fModalMaterias) {
        fModalMaterias.value = '';
        formMaterias.querySelectorAll('.check-materia').forEach((lbl) => { lbl.hidden = false; });
      }
      formMaterias.tutelado_id.value = id;
      document.querySelector('#mat-alumno').textContent = nombreAlumno;
      let actuales = [];
      try {
        actuales = JSON.parse(tarjeta?.dataset.materias || '[]').map(Number);
      } catch {
        actuales = [];
      }
      const setActual = new Set(actuales);
      formMaterias.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
        cb.checked = setActual.has(Number(cb.value));
      });
      dlgMaterias.showModal();
      return;
    }
    if (b.dataset.act === 'quitar-materia-tutelado') {
      const tag = b.closest('[data-materia-id]');
      const materiaId = Number(tag?.dataset.materiaId || 0);
      if (!id || !materiaId) return;
      b.disabled = true;
      const r = await post('/api/tutelado/materia/quitar', { tutelado_id: id, materia_id: materiaId });
      toast(r.mensaje, !r.ok);
      if (r.ok) {
        tag.remove();
        let actuales = [];
        try {
          actuales = JSON.parse(tarjeta.dataset.materias || '[]').map(Number).filter((x) => x !== materiaId);
        } catch {
          actuales = [];
        }
        tarjeta.dataset.materias = JSON.stringify(actuales);
        const nSpan = tarjeta.querySelector('.n-mats');
        if (nSpan) nSpan.textContent = String(actuales.length);
        const lista = tarjeta.querySelector('[data-lista-materias]');
        if (lista && !actuales.length) {
          lista.innerHTML = '<span class="nota-sin-materias">Sin materias asignadas todavía.</span>';
        }
      } else {
        b.disabled = false;
      }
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

  formMaterias?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(formMaterias);
    const tid = fd.get('tutelado_id');
    const r = await post('/api/tutelado/materias', fd);
    toast(r.mensaje, !r.ok);
    if (!r.ok) return;
    const tarjeta = document.querySelector(`.tutelado-card[data-id="${tid}"]`);
    if (tarjeta) {
      renderMateriasEnTarjeta(tarjeta, r.materias || []);
    }
    dlgMaterias.close();
  });
})();
