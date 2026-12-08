import { inicializarFormNuevaTarea } from './modules/nueva-tarea-comun.js';

inicializarFormNuevaTarea({
  endpoint: '/api/tarea',
  redirigir: '/dashboard',
});
