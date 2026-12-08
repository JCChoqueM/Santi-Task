import { aplicarColoresMateria } from './modules/comun.js';
import { inicializarFormNuevaTarea } from './modules/nueva-tarea-comun.js';

// Nueva tarea del nivel Personal (sin «Para»: la tarea es de quien la crea)
inicializarFormNuevaTarea({
  endpoint: '/api/personal/tarea',
  redirigir: '/personal',
});

(function () {
  const selMateria = document.querySelector('#materia_id');
  const chipsCont = document.querySelector('#materia-chips-rapidos');
  if (!selMateria) return;

  aplicarColoresMateria(document);

  function marcarChipActivo() {
    if (!chipsCont) return;
    const actual = selMateria.value;
    chipsCont.querySelectorAll('.materia-chip-btn').forEach((btn) => {
      const on = btn.dataset.materiaId === actual;
      btn.classList.toggle('activo', on);
      btn.setAttribute('aria-pressed', String(on));
    });
  }

  const paramMateria = new URLSearchParams(window.location.search).get('materia');
  if (paramMateria && [...selMateria.options].some((o) => o.value === paramMateria)) {
    selMateria.value = paramMateria;
  }
  marcarChipActivo();

  selMateria.addEventListener('change', marcarChipActivo);
  chipsCont?.addEventListener('click', (e) => {
    const btn = e.target.closest('.materia-chip-btn');
    if (!btn) return;
    const id = btn.dataset.materiaId;
    selMateria.value = selMateria.value === id ? '' : id;
    marcarChipActivo();
  });
})();
