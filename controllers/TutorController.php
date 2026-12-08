<?php

namespace Controllers;

use Model\Invitacion;
use Model\Materia;
use Model\Tutelado;
use Model\Tutor;
use Model\Vinculo;
use MVC\Router;

class TutorController
{
    /** Lee un campo de $_POST como texto; si llega un arreglo u otro tipo, devuelve ''. */
    private static function texto(string $clave): string
    {
        $v = $_POST[$clave] ?? '';
        return is_string($v) ? $v : '';
    }

    // GET /dashboard
    public static function index(Router $router)
    {
        isAuth();
        isTutor();
        $yo = (int) $_SESSION['id'];
        $router->render('tutor/index', [
            'titulo' => 'Tareas',
            'tutelados' => Vinculo::tuteladosDe($yo),
            'materiasFiltro' => Materia::filtroParaTutor($yo),
            'todasMaterias' => Materia::disponiblesParaTutor($yo),
        ]);
    }

    // GET /crear-tarea
    public static function crear_tarea(Router $router)
    {
        isAuth();
        isTutor();
        $yo = (int) $_SESSION['id'];
        $tutelados = Vinculo::tuteladosDe($yo);
        $ids = array_map(fn($al) => (int) $al->id, $tutelados);
        $mapa = Materia::mapaDeTutelados($ids);
        $materiasPorTutelado = [];
        foreach ($mapa as $tid => $listaMat) {
            $materiasPorTutelado[$tid] = array_map(fn($m) => (int) $m->id, $listaMat);
        }

        $router->render('tutor/nueva-tarea', [
            'titulo' => 'Nueva tarea',
            'tutelados' => $tutelados,
            'materias' => Materia::disponiblesParaTutor($yo),
            'materiasPorTutelado' => $materiasPorTutelado,
        ]);
    }

    // GET /tutelados
    public static function tutelados(Router $router)
    {
        isAuth();
        isTutor();
        $yo = (int) $_SESSION['id'];
        $tutelados = Vinculo::tuteladosDe($yo);
        $materiasMapa = Materia::mapaDeTutelados(array_map(fn($al) => (int) $al->id, $tutelados));
        $lista = [];
        foreach ($tutelados as $al) {
            $tutores = Vinculo::tutoresDe((int) $al->id);
            $lista[] = [
                'alumno' => $al,
                'tutores' => $tutores,
                'materias' => $materiasMapa[(int) $al->id] ?? [],
                'soyResponsable' => (int) $al->creado_por === $yo,
                'soyUnico' => count($tutores) === 1,
                'pendientes' => Invitacion::deTutelado((int) $al->id),
            ];
        }
        $router->render('tutor/tutelados', [
            'titulo' => 'Tutelados',
            'lista' => $lista,
            'invitaciones' => Invitacion::recibidas($yo),
            'todasMaterias' => Materia::disponiblesParaTutor($yo),
        ]);
    }

    // POST /api/tutelado
    public static function crear_tutelado()
    {
        isTutor(true);
        verificarCsrf(true);

        $t = new Tutelado([
            'nombre' => trim(self::texto('nombre')),
            'curso' => trim(self::texto('curso')) ?: null,
            'password' => self::texto('password'),
            'creado_por' => $_SESSION['id'],
        ]);
        $plano = $t->password;                       // solo se muestra esta vez

        $alertas = $t->validarTutelado();
        if (!empty($alertas['error'])) {
            responderJson(['tipo' => 'error', 'mensaje' => $alertas['error'][0]], 400);
        }
        try {
            $t->alias = Tutelado::generarAlias($t->nombre);
        } catch (\Exception $e) {
            responderJson(['tipo' => 'error', 'mensaje' => $e->getMessage()], 400);
        }

        $t->hashPassword();
        $r = $t->guardar();
        $nuevoId = (int) $r['id'];
        Vinculo::crearVinculo((int) $_SESSION['id'], $nuevoId);

        $materias = is_array($_POST['materias'] ?? null) ? $_POST['materias'] : [];
        if ($materias) {
            Materia::asignarATutelado($nuevoId, $materias, (int) $_SESSION['id']);
        }

        responderJson([
            'tipo' => 'exito',
            'nombre' => $t->nombre,
            'alias' => $t->alias,
            'password' => $plano,
        ]);
    }

    // POST /api/tutelado/materias
    public static function actualizar_materias_tutelado()
    {
        isTutor(true);
        verificarCsrf(true);

        if (!Materia::esquemaListo()) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Falta ejecutar la migración de materias (bash docker/migrar-materias.sh).'], 503);
        }

        $al = self::alumnoDelTutor((int) self::texto('tutelado_id'));
        $ids = is_array($_POST['materias'] ?? null) ? $_POST['materias'] : [];
        $asignadas = Materia::asignarATutelado((int) $al->id, $ids, (int) $_SESSION['id']);

        responderJson([
            'tipo' => 'exito',
            'mensaje' => 'Materias del tutelado actualizadas',
            'materias' => array_map(fn($m) => $m->aArreglo(), $asignadas),
        ]);
    }

    // POST /api/tutelado/materia/quitar
    public static function quitar_materia_tutelado()
    {
        isTutor(true);
        verificarCsrf(true);

        if (!Materia::esquemaListo()) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Falta ejecutar la migración de materias (bash docker/migrar-materias.sh).'], 503);
        }

        $al = self::alumnoDelTutor((int) self::texto('tutelado_id'));
        $materiaId = (int) self::texto('materia_id');
        if ($materiaId <= 0) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Materia no válida.'], 400);
        }
        Materia::quitarDeTutelado((int) $al->id, $materiaId);

        responderJson([
            'tipo' => 'exito',
            'mensaje' => 'Materia quitada del tutelado',
        ]);
    }

    /** Devuelve el tutelado si el tutor logueado está vinculado; si no, responde 403. */
    private static function alumnoDelTutor(int $id): Tutelado
    {
        $al = Tutelado::find($id);
        if (!$al || !Vinculo::existe((int) $_SESSION['id'], $id)) {
            responderJson(['tipo' => 'error', 'mensaje' => 'No tienes permiso sobre este tutelado.'], 403);
        }
        return $al;
    }

    // POST /api/tutelado/password
    public static function reset_password()
    {
        isTutor(true);
        verificarCsrf(true);

        $al = self::alumnoDelTutor((int) self::texto('id'));
        $nueva = self::texto('password');
        if (strlen($nueva) < 6) {
            responderJson(['tipo' => 'error', 'mensaje' => 'La contraseña necesita al menos 6 caracteres.'], 400);
        }
        $al->password = $nueva;
        $al->hashPassword();
        $al->guardar();
        responderJson(['tipo' => 'exito', 'mensaje' => 'Contraseña actualizada']);
    }

    private static function esResponsable(Tutelado $al, int $tutor): bool
    {
        return (int) $al->creado_por === $tutor;
    }

    // POST /api/vinculo
    // Ya no vincula: envía una invitación. El otro tutor queda vinculado cuando la acepta.
    public static function vincular()
    {
        isTutor(true);
        verificarCsrf(true);

        $al = self::alumnoDelTutor((int) self::texto('tutelado_id'));
        $correo = strtolower(trim(self::texto('correo')));
        $otro = Tutor::where('email', $correo);

        if (!$otro || !$otro->confirmado) {
            responderJson(['tipo' => 'error', 'mensaje' => 'No existe un tutor con ese correo.'], 404);
        }
        if (Vinculo::existe((int) $otro->id, (int) $al->id)) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Ese tutor ya está vinculado.'], 400);
        }
        if (Invitacion::existe((int) $al->id, (int) $otro->id, 'vinculo')) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Ese tutor ya tiene una invitación pendiente.'], 400);
        }
        Invitacion::crearInvitacion((int) $al->id, (int) $otro->id, (int) $_SESSION['id'], 'vinculo');
        responderJson([
            'tipo' => 'exito',
            'mensaje' => 'Invitación enviada a ' . $otro->nombre . '. Quedará vinculado cuando la acepte.',
        ]);
    }

    // POST /api/vinculo/eliminar
    // Quita a otro tutor (solo el responsable) o hace que un tutor no responsable salga él mismo.
    // El responsable no sale por aquí: tiene que proponer un relevo (responsable) o eliminar al tutelado (único tutor).
    public static function desvincular()
    {
        isTutor(true);
        verificarCsrf(true);

        $yo = (int) $_SESSION['id'];
        $al = self::alumnoDelTutor((int) self::texto('tutelado_id'));
        $tutorId = (int) self::texto('tutor_id');

        if (!Vinculo::existe($tutorId, (int) $al->id)) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Ese tutor no está vinculado.'], 400);
        }
        // Solo el tutor responsable puede quitar a otros
        if ($tutorId !== $yo && !self::esResponsable($al, $yo)) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Solo el tutor responsable puede quitar a otros tutores.'], 403);
        }
        if ($tutorId === $yo) {
            if (count(Vinculo::tutoresDe((int) $al->id)) <= 1) {
                responderJson(['tipo' => 'error', 'mensaje' => 'Eres el único tutor. Puedes eliminar al tutelado.'], 400);
            }
            if (self::esResponsable($al, $yo)) {
                responderJson(['tipo' => 'error', 'mensaje' => 'Eres el responsable: elige quién te releva antes de salir.'], 400);
            }
        }

        Vinculo::quitar($tutorId, (int) $al->id);
        Invitacion::limpiar((int) $al->id, $tutorId);   // lo que tuviera pendiente deja de valer
        responderJson(['tipo' => 'exito', 'mensaje' => $tutorId === $yo ? 'Saliste del tutelado' : 'Tutor desvinculado']);
    }

    // POST /api/vinculo/responsable
    // El responsable propone a otro tutor vinculado como nuevo responsable. Hasta que acepte no cambia nada.
    // Con salir=1 es un relevo: al aceptar, quien propone deja de tutelar al alumno.
    public static function proponer_responsable()
    {
        isTutor(true);
        verificarCsrf(true);

        $yo = (int) $_SESSION['id'];
        $al = self::alumnoDelTutor((int) self::texto('tutelado_id'));
        $nuevoId = (int) self::texto('tutor_id');
        $salir = self::texto('salir') === '1';

        if (!self::esResponsable($al, $yo)) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Solo el responsable puede proponer a otro.'], 403);
        }
        if ($nuevoId === $yo || !Vinculo::existe($nuevoId, (int) $al->id)) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Elige a otro tutor vinculado a este tutelado.'], 400);
        }
        $nuevo = Tutor::find($nuevoId);

        Invitacion::crearInvitacion((int) $al->id, $nuevoId, $yo, $salir ? 'relevo' : 'responsable');
        responderJson([
            'tipo' => 'exito',
            'mensaje' => 'Se lo pedimos a ' . $nuevo->nombre . '. Seguirás como responsable hasta que acepte.',
        ]);
    }

    // POST /api/invitacion/responder
    public static function responder_invitacion()
    {
        isTutor(true);
        verificarCsrf(true);

        $yo = (int) $_SESSION['id'];
        $inv = Invitacion::find((int) self::texto('id'));
        // Solo el invitado puede responderla
        if (!$inv || (int) $inv->tutor_id !== $yo) {
            responderJson(['tipo' => 'error', 'mensaje' => 'La invitación ya no existe.'], 404);
        }
        $tuteladoId = (int) $inv->tutelado_id;

        if (self::texto('aceptar') !== '1') {
            $inv->eliminar();
            responderJson(['tipo' => 'exito', 'mensaje' => 'Invitación rechazada']);
        }

        if ($inv->tipo === 'vinculo') {
            Vinculo::crearVinculo($yo, $tuteladoId);
            $inv->eliminar();
            responderJson(['tipo' => 'exito', 'mensaje' => 'Ahora eres tutor de este tutelado']);
        }

        // responsable / relevo: sigue valiendo solo si quien invitó aún es el responsable y yo sigo vinculado
        $al = Tutelado::find($tuteladoId);
        if (!$al || !self::esResponsable($al, (int) $inv->invitado_por) || !Vinculo::existe($yo, $tuteladoId)) {
            $inv->eliminar();
            responderJson(['tipo' => 'error', 'mensaje' => 'La invitación ya no es válida.'], 400);
        }

        try {
            Invitacion::iniciar();
            Vinculo::cambiarResponsable($tuteladoId, $yo);
            if ($inv->tipo === 'relevo') {
                Vinculo::quitar((int) $inv->invitado_por, $tuteladoId);
            }
            Invitacion::quitarDeResponsable($tuteladoId);
            Invitacion::confirmar();
        } catch (\Throwable $e) {
            Invitacion::revertir();
            error_log('Relevo de responsable: ' . $e->getMessage());
            responderJson(['tipo' => 'error', 'mensaje' => 'No se pudo completar el cambio.'], 500);
        }
        responderJson(['tipo' => 'exito', 'mensaje' => 'Ahora eres el responsable de este tutelado']);
    }

    // POST /api/invitacion/cancelar
    // Quien la envió, o el responsable del tutelado, puede retirar una invitación pendiente.
    public static function cancelar_invitacion()
    {
        isTutor(true);
        verificarCsrf(true);

        $yo = (int) $_SESSION['id'];
        $inv = Invitacion::find((int) self::texto('id'));
        $al = $inv ? self::alumnoDelTutor((int) $inv->tutelado_id) : null;
        if (!$inv || !$al) {
            responderJson(['tipo' => 'error', 'mensaje' => 'La invitación ya no existe.'], 404);
        }
        if ((int) $inv->invitado_por !== $yo && !self::esResponsable($al, $yo)) {
            responderJson(['tipo' => 'error', 'mensaje' => 'No puedes cancelar esta invitación.'], 403);
        }
        $inv->eliminar();
        responderJson(['tipo' => 'exito', 'mensaje' => 'Invitación cancelada']);
    }

    // POST /api/tutelado/eliminar
    // El único tutor puede eliminar al tutelado. Se borran sus tareas, partes e historial (ON DELETE CASCADE).
    public static function eliminar_tutelado()
    {
        isTutor(true);
        verificarCsrf(true);

        $al = self::alumnoDelTutor((int) self::texto('tutelado_id'));
        if (count(Vinculo::tutoresDe((int) $al->id)) > 1) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Hay más tutores vinculados. Sal del tutelado o pide un relevo.'], 400);
        }
        $al->eliminar();
        responderJson(['tipo' => 'exito', 'mensaje' => 'Tutelado eliminado']);
    }
}
