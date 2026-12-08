import { esc, post, toast, activarCierres, aplicarColoresMateria } from './modules/comun.js';

(function () {
  const form = document.querySelector('#form-materia');
  const msg = document.querySelector('#msg-materia');
  const listaExtras = document.querySelector('#lista-materias-extra');
  const nExtras = document.querySelector('#n-extras');
  const extrasVacio = document.querySelector('#extras-vacio');

  const dlgEditar = document.querySelector('#dlg-editar-materia');
  const formEditar = document.querySelector('#form-editar-materia');

  const fBuscar = document.querySelector('#f-materias');
  const fNivel = document.querySelector('#f-nivel-materia');
  const listaBase = document.querySelector('#lista-materias-base');
  const baseSinMatch = document.querySelector('#base-sin-match');

  activarCierres();
  aplicarColoresMateria(document);

  function normalizar(s) {
    return String(s ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  }

  function conectarSelectorColor(contenedorForm, previewSel, previewTxtSel, nombreInputSel) {
    const colorInput = contenedorForm.querySelector('input[type="color"]');
    const nombreInput = contenedorForm.querySelector(nombreInputSel);
    const preview = contenedorForm.querySelector(previewSel);
    const previewTxt = contenedorForm.querySelector(previewTxtSel);
    const swatches = [...contenedorForm.querySelectorAll('[data-swatch]')];

    function sincronizar(colorHex) {
      const c = /^#[0-9a-f]{6}$/i.test(colorHex || '') ? colorHex.toLowerCase() : '#4f46e5';
      colorInput.value = c;
      if (preview) {
        preview.dataset.color = c;
        preview.style.setProperty('--materia-color', c);
      }
      if (previewTxt && nombreInput) {
        previewTxt.textContent = nombreInput.value.trim() || 'Vista previa';
      }
      swatches.forEach((btn) => {
        const on = btn.dataset.swatch.toLowerCase() === c;
        btn.classList.toggle('activo', on);
        btn.setAttribute('aria-pressed', String(on));
      });
    }

    swatches.forEach((btn) => {
      btn.addEventListener('click', () => sincronizar(btn.dataset.swatch));
    });
    colorInput?.addEventListener('input', () => sincronizar(colorInput.value));
    nombreInput?.addEventListener('input', () => {
      if (previewTxt) previewTxt.textContent = nombreInput.value.trim() || 'Vista previa';
    });

    return sincronizar;
  }

  const syncCrearColor = conectarSelectorColor(form, '#m-preview', '#m-preview-txt', '#m-nombre');
  const syncEditarColor = conectarSelectorColor(formEditar, '#ed-m-preview', '#ed-m-preview-txt', '#ed-m-nombre');

  function actualizarContadorExtras() {
    const count = listaExtras.querySelectorAll('.materia-card').length;
    if (nExtras) nExtras.textContent = String(count);
    if (extrasVacio) extrasVacio.hidden = count > 0;
  }

  const panelMaterias = document.querySelector('#panel-materias');
  const tareasUrl = panelMaterias?.dataset.tareasUrl || '/dashboard';
  const esPersonal = panelMaterias?.dataset.personal === '1';

  function crearTarjetaExtra(m) {
    const article = document.createElement('article');
    article.className = 'tarjeta materia-card';
    article.dataset.materiaId = String(m.id);
    article.dataset.color = m.color;
    const usoHtml = esPersonal
      ? '<span>0 tareas</span>'
      : '<span>0 tutelados</span> <span aria-hidden="true">·</span> <span>0 tareas</span>';
    article.innerHTML = `
      <div class="materia-card-top">
        <span class="materia-tag" data-color="${esc(m.color)}">
          <i class="materia-dot" aria-hidden="true"></i>
          <span class="materia-nombre-txt">${esc(m.nombre)}</span>
        </span>
        <span class="chip">${esc(m.nivel_escolar || 'Extra / Personal')}</span>
      </div>
      <p class="materia-uso">${usoHtml}</p>
      <div class="materia-acciones">
        <a href="${esc(tareasUrl)}?materia=${encodeURIComponent(m.id)}" class="btn-link">Ver tareas</a>
        <button type="button" class="btn-link" data-act="editar-materia">Editar</button>
        <button type="button" class="btn-link peligro" data-act="eliminar-materia">Eliminar</button>
      </div>`;
    aplicarColoresMateria(article);
    return article;
  }

  // ---- Crear materia extra ----
  if (form) {
    const btnEnviar = form.querySelector('[type="submit"]');
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      msg.hidden = true;
      btnEnviar.disabled = true;
      let r;
      try {
        r = await post('/api/materia', new FormData(form));
      } finally {
        btnEnviar.disabled = false;
      }
      if (!r.ok) {
        msg.textContent = r.mensaje;
        msg.className = 'alerta error';
        msg.hidden = false;
        return;
      }
      listaExtras.prepend(crearTarjetaExtra(r.materia));
      actualizarContadorExtras();
      form.reset();
      syncCrearColor('#4f46e5');
      toast('Materia extra añadida');
    });
  }

  // ---- Acciones sobre materias extra ----
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-act]');
    if (!btn) return;
    const act = btn.dataset.act;
    const card = btn.closest('.materia-card');
    const id = card?.dataset.materiaId;
    if (!id) return;

    if (act === 'editar-materia') {
      formEditar.id.value = id;
      formEditar.nombre.value = card.querySelector('.materia-nombre-txt')?.textContent?.trim() || '';
      formEditar.nivel_escolar.value = card.querySelector('.chip')?.textContent?.trim() || 'Extra / Personal';
      syncEditarColor(card.dataset.color || '#4f46e5');
      dlgEditar.showModal();
    }

    if (act === 'eliminar-materia') {
      const nombre = card.querySelector('.materia-nombre-txt')?.textContent?.trim() || 'esta materia';
      if (!confirm(`¿Eliminar «${nombre}»?\n\nLas tareas que ya existan con esta materia no se borran, solo quedan sin materia.`)) return;
      btn.disabled = true;
      const r = await post('/api/materia/eliminar', { id });
      toast(r.mensaje, !r.ok);
      if (r.ok) {
        card.remove();
        actualizarContadorExtras();
      } else {
        btn.disabled = false;
      }
    }
  });

  formEditar?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const r = await post('/api/materia/actualizar', new FormData(formEditar));
    toast(r.mensaje, !r.ok);
    if (!r.ok) return;

    const m = r.materia;
    const card = listaExtras.querySelector(`.materia-card[data-materia-id="${m.id}"]`);
    if (card) {
      card.dataset.color = m.color;
      card.querySelector('.materia-nombre-txt').textContent = m.nombre;
      card.querySelector('.chip').textContent = m.nivel_escolar || 'Extra / Personal';
      const tag = card.querySelector('.materia-tag');
      if (tag) tag.dataset.color = m.color;
      aplicarColoresMateria(card);
    }
    dlgEditar.close();
  });

  // ---- Filtro de materias oficiales de Bolivia ----
  let nivelActivo = 'todas';
  function filtrarBase() {
    if (!listaBase) return;
    const q = normalizar(fBuscar?.value.trim() || '');
    let visibles = 0;
    listaBase.querySelectorAll('.materia-card').forEach((card) => {
      const txt = normalizar(card.dataset.filtro || '');
      const niv = normalizar(card.dataset.nivel || '');
      const okTexto = !q || txt.includes(q);
      const okNivel = nivelActivo === 'todas' || niv.includes(nivelActivo);
      const ok = okTexto && okNivel;
      card.hidden = !ok;
      if (ok) visibles++;
    });
    if (baseSinMatch) baseSinMatch.hidden = visibles > 0;
  }

  fBuscar?.addEventListener('input', filtrarBase);
  fNivel?.addEventListener('click', (e) => {
    const b = e.target.closest('[data-nivel]');
    if (!b) return;
    nivelActivo = b.dataset.nivel;
    fNivel.querySelectorAll('[data-nivel]').forEach((btn) => {
      const on = btn === b;
      btn.classList.toggle('activo', on);
      btn.setAttribute('aria-checked', String(on));
    });
    filtrarBase();
  });
})();
