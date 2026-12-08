<?php

namespace Controllers;

use Model\Historial;
use Model\Parte;
use Model\Tarea;
use Model\Vinculo;

class ParteController
{
    /** Lee un campo de $_POST como texto; si llega un arreglo u otro tipo, devuelve ''. */
    private static function texto(string $clave): string
    {
        $v = $_POST[$clave] ?? '';
        return is_string($v) ? $v : '';
    }

    // POST /api/parte/hecha   id  (solo el tutelado dueño de la tarea)
    public static function marcar_hecha()
    {
        isTutelado(true);
        verificarCsrf(true);

        $parte = Parte::find((int) self::texto('id'));
        $tarea = $parte ? Tarea::find((int) $parte->tarea_id) : null;
        if (!$tarea || (int) $tarea->tutelado_id !== (int) $_SESSION['id']) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Esa tarea no es tuya.'], 403);
        }
        if ($parte->estado !== 'pendiente') {
            responderJson(['tipo' => 'error', 'mensaje' => 'Esta parte ya no está pendiente.'], 400);
        }

        $parte->estado = 'hecha';
        $parte->comentario = '';
        $parte->devuelta = 0;
        $parte->guardar();
        Historial::registrar((int) $tarea->id, $parte->titulo, 'hecha', 'tutelado', (int) $_SESSION['id']);
        responderJson(['tipo' => 'exito', 'mensaje' => 'Listo, tu tutor lo revisará']);
    }

    // POST /api/parte/cancelar   id  (tutelado dueño: deshace "Ya lo hice" mientras siga en revisión)
    public static function cancelar_hecha()
    {
        isTutelado(true);
        verificarCsrf(true);

        $parte = Parte::find((int) self::texto('id'));
        $tarea = $parte ? Tarea::find((int) $parte->tarea_id) : null;
        if (!$tarea || (int) $tarea->tutelado_id !== (int) $_SESSION['id']) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Esa tarea no es tuya.'], 403);
        }
        if ($parte->estado !== 'hecha') {
            responderJson(['tipo' => 'error', 'mensaje' => 'Esta parte ya no está esperando revisión.'], 400);
        }

        $parte->estado = 'pendiente';
        $parte->guardar();
        Historial::registrar((int) $tarea->id, $parte->titulo, 'reabrir', 'tutelado', (int) $_SESSION['id']);
        responderJson(['tipo' => 'exito', 'mensaje' => 'Entrega cancelada, vuelve a estar por hacer']);
    }

    // POST /api/parte/revisar   id, accion (aprobar|devolver|reabrir), comentario
    public static function revisar()
    {
        isTutor(true);
        verificarCsrf(true);

        $accion = self::texto('accion');
        $parte = Parte::find((int) self::texto('id'));
        $tarea = $parte ? Tarea::find((int) $parte->tarea_id) : null;
        if (!$tarea || !Vinculo::existe((int) $_SESSION['id'], (int) $tarea->tutelado_id)) {
            responderJson(['tipo' => 'error', 'mensaje' => 'No tienes permiso sobre esta tarea.'], 403);
        }
        try {
            $parte->transicionar($accion, (int) $_SESSION['id'], self::texto('comentario'));
        } catch (\InvalidArgumentException | \DomainException $e) {
            responderJson(['tipo' => 'error', 'mensaje' => $e->getMessage()], 400);
        }
        $parte->guardar();
        Historial::registrar((int) $tarea->id, $parte->titulo, $accion, 'tutor', (int) $_SESSION['id']);
        responderJson(['tipo' => 'exito', 'progreso' => $tarea->progreso()]);
    }

    // POST /api/tarea/hechas   url  (solo el tutelado dueño): marca como hechas todas sus partes pendientes
    public static function marcar_todas_hechas()
    {
        isTutelado(true);
        verificarCsrf(true);

        $tarea = Tarea::where('url', self::texto('url'));
        if (!$tarea || (int) $tarea->tutelado_id !== (int) $_SESSION['id']) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Esa tarea no es tuya.'], 403);
        }

        $n = 0;
        foreach ($tarea->partes() as $parte) {
            if ($parte->estado !== 'pendiente') {
                continue;
            }
            $parte->estado = 'hecha';
            $parte->comentario = '';
            $parte->devuelta = 0;
            $parte->guardar();
            Historial::registrar((int) $tarea->id, $parte->titulo, 'hecha', 'tutelado', (int) $_SESSION['id']);
            $n++;
        }
        if (!$n) {
            responderJson(['tipo' => 'error', 'mensaje' => 'No hay partes pendientes en esta tarea.'], 400);
        }
        responderJson(['tipo' => 'exito', 'mensaje' => 'Listo, tu tutor lo revisará', 'marcadas' => $n]);
    }

    // POST /api/tarea/completar   url  (tutor vinculado): aprueba todas las partes que aún no lo están
    public static function completar_tarea()
    {
        isTutor(true);
        verificarCsrf(true);

        $tarea = Tarea::where('url', self::texto('url'));
        if (!$tarea || !Vinculo::existe((int) $_SESSION['id'], (int) $tarea->tutelado_id)) {
            responderJson(['tipo' => 'error', 'mensaje' => 'No tienes permiso sobre esta tarea.'], 403);
        }

        $n = 0;
        foreach ($tarea->partes() as $parte) {
            if ($parte->estado === 'aprobada') {
                continue;
            }
            $parte->transicionar('aprobar', (int) $_SESSION['id']);
            $parte->guardar();
            Historial::registrar((int) $tarea->id, $parte->titulo, 'aprobar', 'tutor', (int) $_SESSION['id']);
            $n++;
        }
        if (!$n) {
            responderJson(['tipo' => 'error', 'mensaje' => 'Todas las partes ya están aprobadas.'], 400);
        }
        responderJson(['tipo' => 'exito', 'aprobadas' => $n, 'progreso' => $tarea->progreso()]);
    }
}
