# Plan: niveles Tutoría y Personal (y Docencia más adelante) en ClaudeTask

Documento para continuar el trabajo en otro chat. Contiene el contexto del proyecto, las decisiones ya tomadas, el diseño de tablas, el orden de trabajo y lo que falta decidir.

Fecha del plan: 2026-12-07.

---

## 1. Contexto del proyecto

ClaudeTask es una aplicación web en PHP 8 (MVC propio con ActiveRecord), MySQL 8, Docker y Vite/SCSS, basada en UpTask. Hoy sirve para que un **tutor** asigne tareas a sus **tutelados**, divididas en partes; el alumno marca cada parte como hecha y el tutor la aprueba o la devuelve con un comentario.

Estado actual del código (relevante para este plan):

- Rutas en `public/index.php`; un controlador por área en `controllers/`; modelos en `models/`; vistas en `views/`.
- Roles en sesión: `$_SESSION['rol']` vale `tutor` o `tutelado`. Los ids de `tutores` y `tutelados` son independientes, por eso **el id de la sesión siempre va con su rol**.
- Tablas actuales: `tutores`, `tutelados`, `vinculos`, `invitaciones`, `tareas`, `partes`, `historial`, `intentos_login`.
- Permisos de tutoría: `Vinculo::existe(tutor, tutelado)`, repetido en `TareaController`, `ParteController` y `TutorController`.
- Estados de una parte (`Parte::transicionar`): pendiente → hecha → aprobada; el tutor puede devolver (hecha → pendiente) y reabrir (aprobada → pendiente).
- Login: el tutor entra con correo y el tutelado con alias (`LoginController`).
- Los scripts de migración existentes (`docker/migrar-invitaciones.sql`, `migrar-separar-usuarios.sql`) son repetibles y hacen respaldo antes; el nuevo debe seguir ese estilo.
- Documentación completa en `docs_santitask.md` (no estaba en el zip revisado) y README.

---

## 2. Objetivo y alcance actual

Que **al crear la cuenta** la persona elija un nivel. El nivel no cambia después (si se equivoca, crea otra cuenta).

| Nivel | Estado | Qué es |
| --- | --- | --- |
| **Tutoría** | Ahora (pulir) | Funciona como hoy, con los ajustes que se definan en la Etapa 1. |
| **Personal** | Ahora | Funciona como un tutelado (tareas divididas en partes, con estados), pero la persona se asigna sus propias tareas y **no necesita aprobación externa**: ella misma las marca como completadas o pendientes. |
| **Docencia** | Más adelante | En el selector aparece **deshabilitado, con el mensaje «Próximamente»**. No se crea ninguna tabla de docencia todavía. El diseño preliminar está en el Anexo. |

---

## 3. Decisiones ya tomadas

1. **Elección del nivel al registrarse**, no después.
2. **Tablas separadas por nivel, sin mezclar.** Para saber de quién o para quién es algo basta mirar en qué tabla está, sin condicionales por nivel dentro de los controladores.
3. **Tutoría conserva sus tablas, controladores y rutas actuales**; solo se pule (Etapa 1).
4. **Nombres explícitos:** `personal_*` para el nivel personal y `docencia_*` para docencia (nada de abreviaturas).
5. **Cada nivel tiene su propio controlador y sus rutas:** `/api/personal/...` (y `/api/docencia/...` en el futuro).
6. **Pocas etapas grandes**, no muchos pasos pequeños (ver sección 6).
7. **No se manejan notas** en ningún nivel.
8. **Personal es como un tutelado sin revisor:** mismas tareas y partes, pero sin tutor ni aprobación de nadie más.
9. **Docencia se aplaza.** El selector la muestra como «Próximamente» y el servidor solo acepta `tutoria` y `personal`.
10. **La fecha límite es siempre opcional** en todos los niveles (columna `fecha_limite` con `NULL`). Una tarea sin fecha nunca se marca como vencida.
11. **Fuera de alcance** (para no complicar): notas, rúbricas, entrega de archivos, recordatorios por correo, tareas recurrentes, cambiar de nivel después de crear la cuenta, nivel institucional.

---

## 4. Diseño de la base de datos (alcance actual)

Convención: `int unsigned`, `utf8mb4_unicode_ci`, `ENGINE=InnoDB`, claves foráneas con `ON DELETE CASCADE`, como en el esquema actual.

### 4.1 Común (única tabla existente que cambia)

`tutores` (cuenta de tutor o de persona; solo sirve para entrar):

- Agregar `nivel ENUM('tutoria','personal') NOT NULL DEFAULT 'tutoria'`.
- Las cuentas existentes quedan como `tutoria`.
- Cuando llegue Docencia se amplía el `ENUM` con `'docencia'` (un `ALTER` sencillo).

### 4.2 Personal

`personal_tareas`
- `id`, `url` (única), `persona_id` → `tutores.id`, `titulo`, `descripcion`, `fecha_limite` (`DATE NULL`, opcional).

`personal_partes`
- `id`, `tarea_id` → `personal_tareas.id`, `titulo`, `orden`,
  `estado ENUM('pendiente','completada') DEFAULT 'pendiente'`, `completada_en` (datetime, nulo).
- Mismo formato que `partes` de tutoría, pero sin el estado `aprobada` ni comentarios: no hay revisor. La persona puede marcar y desmarcar.

### 4.3 Orden de creación (por dependencias de claves foráneas)

1. `tutores.nivel`
2. `personal_tareas` → `personal_partes`

Todo en un solo script `docker/migrar-niveles.sql` (con `CREATE TABLE IF NOT EXISTS` y `ALTER` protegido para poder repetirse), más su `.sh` con respaldo previo, y la misma estructura copiada en `claudetask.sql` y `esquema.sql` para instalaciones nuevas. Dar al usuario `claudetask_app` permisos de datos sobre las tablas nuevas.

---

## 5. Puntos de cuidado

- **Permisos por nivel:** el controlador de personal comprueba el dueño directamente (`persona_id` de la tarea = id de la sesión), sin reutilizar `Vinculo::existe`.
- **Aislamiento:** nadie ve las tareas personales de otro. Probarlo.
- **Validar el nivel en el servidor:** solo `tutoria` o `personal`; el selector deshabilitado de Docencia no basta.
- **Compatibilidad de servidor:** probar en Docker (MySQL 8) y en DOM Cloud (MariaDB).
- **Textos:** el nivel personal no debe mencionar a tutor ni «tu tutor lo revisará».

---

## 6. Etapas de trabajo

**Estado (2026-12-07):** Etapa 1 resuelta con limpieza mínima (se borró `models/Usuario.php`, código viejo sin uso). Etapas 2 y 3 **implementadas y probadas con una base SQLite simulada**; falta probarlas contra MySQL real y compilar los estilos con Vite. Pendiente de la Etapa 1 opcional: centralizar `Vinculo::existe` (11 usos). Pendiente: actualizar `docs_santitask.md` (cierre).

Tres etapas, cada una completa y probada antes de pasar a la siguiente, y un cierre de documentación.

**Etapa 1: Pulir Tutoría**
- Lista de ajustes **por definir con la persona** al empezar esta etapa (qué se quiere mejorar o corregir en tutelados, vínculos, tareas y revisión).
- Opcional pero recomendado en esta etapa: centralizar los permisos de tutoría en una sola función en lugar de repetir `Vinculo::existe`.
- Prueba: el flujo completo de tutoría (crear tutelado, asignar, marcar, revisar) sigue funcionando.

**Etapa 2: Base y cuentas**
- Script `migrar-niveles.sql` con `tutores.nivel` y las tablas `personal_*` (orden de la sección 4.3).
- Actualizar `claudetask.sql` y `esquema.sql`.
- Registro (`views/auth/crear.php` y `LoginController::crear`) con selector: Tutoría, Personal y Docencia deshabilitada con «Próximamente». Validar el valor en el servidor.
- Login: guardar `nivel` en la sesión.
- Menú (`views/templates/sidebar.php`) según el nivel.
- Prueba: tutoría sigue igual; no se puede registrar con `docencia` ni con un valor inventado.

**Etapa 3: Personal**
- Modelos, `PersonalController`, rutas `/api/personal/...` y vistas.
- Solo la propia persona marca cada parte como completada o pendiente.
- Prueba: nadie ve las tareas de otro.

**Cierre**
- Actualizar `docs_santitask.md` (objetivos, roles, API, riesgos, limitaciones, pruebas P-xx nuevas y trazabilidad, subir la versión) y el README (manual del usuario personal, sección de migración). Una sola vez al terminar.

---

## 7. Pendiente por decidir

- **Etapa 1:** la lista concreta de qué se pule en Tutoría.
- Si más adelante se quiere historial en personal (como `historial` de tutoría), se agrega `personal_historial` en la Etapa 3.

---

## 8. Cómo retomar en otro chat

Adjuntar este archivo y el zip del proyecto. Para empezar: «Empieza la Etapa 1 de `PLAN_NIVELES.md`» (primero se define la lista de ajustes de Tutoría). Seguir las decisiones de la sección 3 sin reabrirlas y no dividir el trabajo en más etapas de las indicadas. **No implementar Docencia** hasta que se retome con un plan propio.

---

## Anexo: diseño preliminar de Docencia (fase futura, no implementar ahora)

Se guarda aquí para no perder lo conversado. Hay que revisarlo y detallarlo antes de programar.

**Problema que resuelve:** un docente con muchos alumnos, y un alumno que cursa varias materias con distintos docentes, sin tener 5 cuentas ni que alguien vincule a mano.

**Idea central:** el alumno tiene **una sola cuenta**, independiente de los docentes, y se une a cada materia con un **código de curso**.

**Flujo**
1. El docente crea su curso (materia) y la aplicación genera un **código**.
2. Un alumno sin cuenta solo puede registrarse **escribiendo un código válido**; así nadie crea cuentas sueltas. La cuenta nace con su primera solicitud en ese curso, en estado **pendiente**.
3. El alumno no ve nada del curso hasta que el docente lo **acepte**; el docente ve una lista de solicitudes y acepta o rechaza.
4. Si el docente rechaza y el alumno no tiene otras materias, la cuenta se **borra**. Las solicitudes pendientes **caducan** en unos días y se limpian al abrir la lista del docente o al registrarse otro alumno (sin tareas programadas).
5. Para otras materias, el alumno con cuenta escribe el nuevo código y queda pendiente en ese curso; cada docente acepta por su lado.
6. El docente puede quitar a un alumno de su curso y cambiar el código si se filtra.
7. Contraseña olvidada: la restablece cualquier docente de un curso donde el alumno esté inscrito.

**Tablas previstas** (todas `docencia_*`)
- `docencia_alumnos`: `id`, `nombre`, `alias` (único), `password`. Sin `docente_id`: la cuenta es del alumno.
- `docencia_cursos`: `id`, `docente_id` → `tutores.id`, `nombre`, `gestion`, `codigo` (único).
- `docencia_matriculas`: `id`, `curso_id`, `alumno_id`, `estado ENUM('pendiente','activa')`, `creado_en`; única por `(curso_id, alumno_id)`.
- `docencia_tareas`: `id`, `url`, `curso_id`, `creada_por`, `titulo`, `descripcion`, `fecha_limite` (`DATE NULL`, opcional).
- `docencia_partes`: `id`, `tarea_id`, `titulo`, `orden`.
- `docencia_avance` (una fila por alumno y parte): `id`, `parte_id`, `alumno_id`, `estado ENUM('pendiente','hecha','aprobada')`, `comentario`, `devuelta`, `revisada_por`; única por `(parte_id, alumno_id)`.
- `docencia_historial`: como `historial`, con `por_docente_id` y `por_alumno_id`.

**Orden de creación:** `docencia_cursos` → `docencia_alumnos` → `docencia_matriculas` → `docencia_tareas` → `docencia_partes` → `docencia_avance` → `docencia_historial`.

**Funciones previstas para docentes con muchos alumnos:** vista de avance del curso (alumnos en filas, tareas en columnas) con filtros «por revisar» y «atrasados», y revisión rápida (aprobar todo lo marcado por un alumno o por todo el curso).

**Cuidados:** alias único entre `tutelados` y `docencia_alumnos` (el login por alias busca en ambas); rol de sesión nuevo para el alumno de docencia (el id siempre va con su rol); privacidad de menores en datos y respaldos.

**Preguntas abiertas:** si una tarea va a todo el grupo o también a alumnos escogidos, si hay varios docentes por curso, y cómo se cierra o archiva un curso al terminar el año.
