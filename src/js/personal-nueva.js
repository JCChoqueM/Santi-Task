import { inicializarFormNuevaTarea } from './modules/nueva-tarea-comun.js';

// Nueva tarea del nivel Personal (sin «Para»: la tarea es de quien la crea)
inicializarFormNuevaTarea({
  endpoint: '/api/personal/tarea',
  redirigir: '/personal',
});
