<?php

namespace Controllers;

use Model\Materia;
use MVC\Router;

class MateriaController
{
    private static function texto(string $clave): string
    {
        $v = $_POST[$clave] ?? '';
        return is_string($v) ? $v : '';
    }

    private static function exigirAcceso(bool $api = false): void
    {
        if (!isset($_SESSION['login']) || !in_array($_SESSION['rol'] ?? '', ['tutor', 'personal'], true)) {
            if ($api) {
                responderJson(['tipo' => 'error', 'mensaje' => 'Acceso denegado.'], 403);
            }
            header('Location: /');
            exit;
        }
    }

    // GET /materias
    public static function index(Router $router)
    {
        isAuth();
        self::exigirAcceso();

        $yo = (int) $_SESSION['id'];
        $esPersonal = ($_SESSION['rol'] ?? '') === 'personal';
        $esquemaListo = Materia::esquemaListo();
        $todas = $esquemaListo ? Materia::disponiblesParaTutor($yo) : [];
        $base = array_values(array_filter($todas, fn($m) => (int) $m->es_base === 1));
        $extras = array_values(array_filter($todas, fn($m) => (int) $m->es_base === 0));
        $stats = ['tutelados' => [], 'tareas' => []];
        if ($esquemaListo) {
            $stats = $esPersonal ? Materia::estadisticasParaPersonal($yo) : Materia::estadisticasParaTutor($yo);
        }

        $router->render('tutor/materias', [
            'titulo' => 'Materias',
            'esPersonal' => $esPersonal,
            'esquemaListo' => $esquemaListo,
            'materiasBase' => $base,
            'materiasExtra' => $extras,
            'stats' => $stats,
            'coloresSugeridos' => Materia::COLORES_SUGERIDOS,
            'niveles' => Materia::NIVELES_ESCOLARES,
        ]);
    }

    // GET /api/materias
    public static function listar()
    {
        if (!isset($_SESSION['login'])) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Acceso denegado.'], 403);
        }

        $rol = $_SESSION['rol'] ?? '';
        $yo = (int) $_SESSION['id'];
        if (in_array($rol, ['tutor', 'personal'], true)) {
            $lista = Materia::disponiblesParaTutor($yo);
        } elseif ($rol === 'tutelado') {
            $lista = Materia::filtroParaTutelado($yo);
        } else {
            responderJson(['tipo' => 'error', 'mensaje' => 'Acceso denegado.'], 403);
        }

        responderJson([
            'materias' => array_map(fn(Materia $m) => $m->aArreglo(), $lista),
        ]);
    }

    // POST /api/materia
    public static function crear()
    {
        self::exigirAcceso(true);
        verificarCsrf(true);

        if (!Materia::esquemaListo()) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Falta ejecutar la migración de materias (bash docker/migrar-materias.sh).'], 503);
        }

        $yo = (int) $_SESSION['id'];
        $nombre = trim(self::texto('nombre'));
        $color = strtolower(trim(self::texto('color') ?: '#4f46e5'));
        $nivel = trim(self::texto('nivel_escolar') ?: 'Extra / Personal');
        $campo = trim(self::texto('campo') ?: 'Materia extra');

        $m = new Materia([
            'tutor_id' => $yo,
            'nombre' => $nombre,
            'campo' => $campo,
            'nivel_escolar' => $nivel,
            'color' => $color,
            'es_base' => 0,
        ]);

        $alertas = $m->validar();
        if (!empty($alertas['error'])) {
            responderJson(['tipo' => 'error', 'mensaje' => $alertas['error'][0]], 400);
        }
        if (Materia::existeNombreParaTutor($m->nombre, $yo)) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Ya existe una materia con ese nombre.'], 400);
        }

        $r = $m->guardar();
        if (empty($r['resultado'])) {
            responderJson(['tipo' => 'error', 'mensaje' => 'No se pudo guardar la materia.'], 500);
        }
        $m->id = (int) $r['id'];

        responderJson([
            'tipo' => 'exito',
            'mensaje' => 'Materia añadida',
            'materia' => $m->aArreglo(),
        ]);
    }

    // POST /api/materia/actualizar
    public static function actualizar()
    {
        self::exigirAcceso(true);
        verificarCsrf(true);

        if (!Materia::esquemaListo()) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Falta ejecutar la migración de materias (bash docker/migrar-materias.sh).'], 503);
        }

        $yo = (int) $_SESSION['id'];
        $m = Materia::find((int) self::texto('id'));
        if (!$m || (int) $m->es_base === 1 || (int) $m->tutor_id !== $yo) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Solo puedes editar tus materias extra.'], 403);
        }

        $m->nombre = trim(self::texto('nombre'));
        $m->color = strtolower(trim(self::texto('color') ?: $m->color));
        $nivel = trim(self::texto('nivel_escolar'));
        if ($nivel !== '') {
            $m->nivel_escolar = $nivel;
        }
        $campo = trim(self::texto('campo'));
        if ($campo !== '') {
            $m->campo = $campo;
        }

        $alertas = $m->validar();
        if (!empty($alertas['error'])) {
            responderJson(['tipo' => 'error', 'mensaje' => $alertas['error'][0]], 400);
        }
        if (Materia::existeNombreParaTutor($m->nombre, $yo, (int) $m->id)) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Ya existe otra materia con ese nombre.'], 400);
        }

        $m->guardar();
        responderJson([
            'tipo' => 'exito',
            'mensaje' => 'Materia actualizada',
            'materia' => $m->aArreglo(),
        ]);
    }

    // POST /api/materia/eliminar
    public static function eliminar()
    {
        self::exigirAcceso(true);
        verificarCsrf(true);

        if (!Materia::esquemaListo()) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Falta ejecutar la migración de materias (bash docker/migrar-materias.sh).'], 503);
        }

        $yo = (int) $_SESSION['id'];
        $m = Materia::find((int) self::texto('id'));
        if (!$m || (int) $m->es_base === 1 || (int) $m->tutor_id !== $yo) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Solo puedes eliminar tus materias extra.'], 403);
        }

        $m->eliminar();
        responderJson(['tipo' => 'exito', 'mensaje' => 'Materia eliminada']);
    }
}
