<?php

namespace Controllers;

use Model\Materia;
use Model\PersonalParte;
use Model\PersonalTarea;
use MVC\Router;

/**
 * Nivel Personal: tareas propias, sin tutor ni revisión.
 * Solo trabaja con las tablas personal_*; el dueño se comprueba con personal_tareas.persona_id.
 */
class PersonalController
{
    private const MAX_TITULO = 255;
    private const MAX_DESCRIPCION = 5000;
    private const MAX_PARTES = 50;

    /** Lee un campo como texto; si llega un arreglo u otro tipo, devuelve ''. */
    private static function texto(string $clave, array $fuente): string
    {
        $v = $fuente[$clave] ?? '';
        return is_string($v) ? $v : '';
    }

    private static function partesDeLista(mixed $lista): array
    {
        $salida = [];
        foreach ((is_array($lista) ? $lista : []) as $p) {
            if (!is_string($p)) {
                continue;
            }
            $p = trim($p);
            if ($p !== '') {
                $salida[] = $p;
            }
        }
        return $salida;
    }

    private static function errorDeCampos(string $titulo, string $descripcion, string $fecha, array $partes): ?string
    {
        if ($titulo === '') {
            return 'La tarea necesita un título';
        }
        if (mb_strlen($titulo) > self::MAX_TITULO) {
            return 'El título no puede pasar de ' . self::MAX_TITULO . ' caracteres.';
        }
        if (mb_strlen($descripcion) > self::MAX_DESCRIPCION) {
            return 'La descripción no puede pasar de ' . self::MAX_DESCRIPCION . ' caracteres.';
        }
        if ($fecha !== '') {   // opcional: solo se valida si viene
            $d = \DateTime::createFromFormat('!Y-m-d', $fecha);
            if (!$d || $d->format('Y-m-d') !== $fecha) {
                return 'La fecha límite no es válida.';
            }
        }
        if (!$partes) {
            return 'Añade al menos una parte';
        }
        if (count($partes) > self::MAX_PARTES) {
            return 'Una tarea admite como máximo ' . self::MAX_PARTES . ' partes.';
        }
        foreach ($partes as $p) {
            if (mb_strlen($p) > self::MAX_TITULO) {
                return 'Cada parte puede tener hasta ' . self::MAX_TITULO . ' caracteres.';
            }
        }
        return null;
    }

    /** Carga una tarea por url y exige que sea de la cuenta de la sesión. */
    private static function tareaPropia(string $url): PersonalTarea
    {
        $tarea = PersonalTarea::where('url', $url);
        if (!$tarea || (int) $tarea->persona_id !== (int) $_SESSION['id']) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Esa tarea no es tuya.'], 403);
        }
        return $tarea;
    }

    // GET /personal
    public static function index(Router $router)
    {
        isAuth();
        isPersonal();
        $router->render('personal/index', [
            'titulo' => 'Mis tareas',
            'materiasFiltro' => Materia::filtroParaPersonal((int) $_SESSION['id']),
        ]);
    }

    // GET /personal/nueva
    public static function nueva(Router $router)
    {
        isAuth();
        isPersonal();
        $router->render('personal/nueva', [
            'titulo' => 'Nueva tarea',
            'materias' => Materia::disponiblesParaTutor((int) $_SESSION['id']),
        ]);
    }

    // GET /api/personal/tareas
    public static function tareas()
    {
        isPersonal(true);
        $tareas = PersonalTarea::belongsTo('persona_id', (int) $_SESSION['id']);
        // Las más nuevas primero (el id crece con cada tarea creada)
        usort($tareas, fn($a, $b) => (int) $b->id <=> (int) $a->id);

        $materiasPorId = Materia::porIds(array_map(fn($t) => (int) ($t->materia_id ?? 0), $tareas));

        responderJson(['tareas' => array_map(function (PersonalTarea $t) use ($materiasPorId) {
            $materia = $t->materia_id ? ($materiasPorId[(int) $t->materia_id] ?? null) : null;
            return [
                'url' => $t->url,
                'titulo' => $t->titulo,
                'descripcion' => $t->descripcion,
                'fecha_limite' => $t->fecha_limite,
                'materia_id' => $t->materia_id ? (int) $t->materia_id : null,
                'materia' => $materia ? [
                    'id' => (int) $materia->id,
                    'nombre' => $materia->nombre,
                    'color' => $materia->color,
                ] : null,
                'vencida' => $t->vencida(),
                'progreso' => $t->progreso(),
                'partes' => array_map(fn($p) => [
                    'id' => (int) $p->id,
                    'titulo' => $p->titulo,
                    'estado' => $p->estado,
                ], $t->partes()),
            ];
        }, $tareas)]);
    }

    // POST /api/personal/tarea   titulo, descripcion, fecha_limite (opcional), materia_id (opcional), partes[]
    public static function crear()
    {
        isPersonal(true);
        verificarCsrf(true);

        $titulo = trim(self::texto('titulo', $_POST));
        $descripcion = trim(self::texto('descripcion', $_POST));
        $fecha = trim(self::texto('fecha_limite', $_POST));
        $materiaRaw = trim(self::texto('materia_id', $_POST));
        $materiaId = null;
        if ($materiaRaw !== '') {
            if (!ctype_digit($materiaRaw) || (int) $materiaRaw <= 0) {
                responderJson(['tipo' => 'error', 'mensaje' => 'La materia seleccionada no es válida.'], 400);
            }
            $materiaId = (int) $materiaRaw;
            if (!Materia::puedeUsarEnPersonal($materiaId, (int) $_SESSION['id'])) {
                responderJson(['tipo' => 'error', 'mensaje' => 'No tienes permiso para usar esa materia.'], 403);
            }
        }
        $partes = self::partesDeLista($_POST['partes'] ?? []);

        $error = self::errorDeCampos($titulo, $descripcion, $fecha, $partes);
        if ($error) {
            responderJson(['tipo' => 'error', 'mensaje' => $error], 400);
        }

        $tarea = new PersonalTarea([
            'url' => PersonalTarea::generarUrl(),
            'persona_id' => (int) $_SESSION['id'],
            'materia_id' => $materiaId,
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'fecha_limite' => $fecha,
        ]);
        $r = $tarea->guardar();
        if (empty($r['resultado'])) {
            responderJson(['tipo' => 'error', 'mensaje' => 'No se pudo crear la tarea.'], 500);
        }
        foreach ($partes as $i => $p) {
            (new PersonalParte(['tarea_id' => $r['id'], 'titulo' => $p, 'orden' => $i]))->guardar();
        }
        responderJson(['tipo' => 'exito', 'url' => $tarea->url]);
    }

    // POST /api/personal/parte   id, completada (1|0)
    public static function marcar_parte()
    {
        isPersonal(true);
        verificarCsrf(true);

        $parte = PersonalParte::find((int) self::texto('id', $_POST));
        $tarea = $parte ? PersonalTarea::find((int) $parte->tarea_id) : null;
        if (!$tarea || (int) $tarea->persona_id !== (int) $_SESSION['id']) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Esa tarea no es tuya.'], 403);
        }
        $parte->marcar(self::texto('completada', $_POST) === '1');
        $parte->guardar();
        responderJson(['tipo' => 'exito', 'progreso' => $tarea->progreso()]);
    }

    // POST /api/personal/tarea/completar   url: marca como completadas todas las partes pendientes
    public static function completar_tarea()
    {
        isPersonal(true);
        verificarCsrf(true);

        $tarea = self::tareaPropia(self::texto('url', $_POST));
        $n = 0;
        foreach ($tarea->partes() as $parte) {
            if ($parte->estado === 'completada') {
                continue;
            }
            $parte->marcar(true);
            $parte->guardar();
            $n++;
        }
        if (!$n) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Todas las partes ya están completadas.'], 400);
        }
        responderJson(['tipo' => 'exito', 'completadas' => $n, 'progreso' => $tarea->progreso()]);
    }

    // POST /api/personal/tarea/eliminar   url (borra la tarea con sus partes)
    public static function eliminar()
    {
        isPersonal(true);
        verificarCsrf(true);

        $tarea = self::tareaPropia(self::texto('url', $_POST));
        $tarea->eliminar();
        responderJson(['tipo' => 'exito']);
    }
}
