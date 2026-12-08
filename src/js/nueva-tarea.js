import { esc, aplicarColoresMateria } from './modules/comun.js';
import { inicializarFormNuevaTarea } from './modules/nueva-tarea-comun.js';

inicializarFormNuevaTarea({
  endpoint: '/api/tarea',
  redirigir: '/dashboard',
});

(function () {
  const form = document.querySelector('#form-tarea');
  const selTutelado = document.querySelector('#tutelado_id');
  const selMateria = document.querySelector('#materia_id');
  const chipsCont = document.querySelector('#materia-chips-rapidos');
  const ayuda = document.querySelector('#materia-ayuda');
  if (!form || !selTutelado || !selMateria || !chipsCont) return;

  let materias = [];
  let porTutelado = {};
  try {
    materias = JSON.parse(form.dataset.materias || '[]');
    porTutelado = JSON.parse(form.dataset.porTutelado || '{}');
  } catch {
    materias = [];
    porTutelado = {};
  }

  const porId = new Map(materias.map((m) => [Number(m.id), m]));

  const params = new URLSearchParams(window.location.search);
  const paramTutelado = params.get('tutelado');
  if (paramTutelado && [...selTutelado.options].some((o) => o.value === paramTutelado)) {
    selTutelado.value = paramTutelado;
  }

  function marcarChipActivo() {
    const actual = selMateria.value;
    chipsCont.querySelectorAll('.materia-chip-btn').forEach((btn) => {
      const on = btn.dataset.materiaId === actual;
      btn.classList.toggle('activo', on);
      btn.setAttribute('aria-pressed', String(on));
    });
  }

  function actualizarParaTutelado(mantenerSeleccion = true) {
    const tid = selTutelado.value;
    const prev = mantenerSeleccion ? selMateria.value : '';
    const asignadasIds = (porTutelado[tid] || []).map(Number).filter((id) => porId.has(id));
    const setAsignadas = new Set(asignadasIds);
    const asignadas = asignadasIds.map((id) => porId.get(id));
    const otras = materias.filter((m) => !setAsignadas.has(Number(m.id)));

    // Reconstruir opciones del select agrupando primero las del tutelado
    selMateria.innerHTML = '';
    selMateria.appendChild(new Option('Sin materia (general)', ''));

    if (asignadas.length) {
      const g1 = document.createElement('optgroup');
      g1.label = 'Materias que lleva este tutelado';
      asignadas.forEach((m) => g1.appendChild(new Option(m.nombre, String(m.id))));
      selMateria.appendChild(g1);
    }
    if (otras.length) {
      const g2 = document.createElement('optgroup');
      g2.label = asignadas.length ? 'Otras materias' : 'Todas las materias';
      otras.forEach((m) => g2.appendChild(new Option(m.nombre, String(m.id))));
      selMateria.appendChild(g2);
    }

    if (prev && [...selMateria.options].some((o) => o.value === prev)) {
      selMateria.value = prev;
    }

    if (asignadas.length) {
      chipsCont.hidden = false;
      chipsCont.innerHTML = asignadas.map((m) => `
        <button
          type="button"
          class="materia-chip-btn"
          data-materia-id="${Number(m.id)}"
          data-color="${esc(m.color)}"
          aria-pressed="false"
        >
          <i class="materia-dot" aria-hidden="true"></i>
          <span>${esc(m.nombre)}</span>
        </button>
      `).join('');
      aplicarColoresMateria(chipsCont);
      if (ayuda) {
        ayuda.innerHTML = 'Toca una materia de este tutelado o elige otra de la lista.';
      }
    } else {
      chipsCont.hidden = true;
      chipsCont.innerHTML = '';
      if (ayuda) {
        ayuda.innerHTML = 'Este tutelado aún no tiene materias asignadas. Puedes elegir una abajo o <a href="/tutelados">asignarle sus materias</a>.';
      }
    }

    marcarChipActivo();
  }

  const paramMateria = params.get('materia');
  actualizarParaTutelado(false);
  if (paramMateria && [...selMateria.options].some((o) => o.value === paramMateria)) {
    selMateria.value = paramMateria;
    marcarChipActivo();
  }

  selTutelado.addEventListener('change', () => actualizarParaTutelado(true));
  selMateria.addEventListener('change', marcarChipActivo);

  chipsCont.addEventListener('click', (e) => {
    const btn = e.target.closest('.materia-chip-btn');
    if (!btn) return;
    const id = btn.dataset.materiaId;
    selMateria.value = selMateria.value === id ? '' : id;
    marcarChipActivo();
  });
})();
