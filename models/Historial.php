<?php
namespace Model;

class Historial extends ActiveRecord
{
    protected static $tabla = 'historial';
    // creado_en lo llena MySQL (DEFAULT CURRENT_TIMESTAMP): no va aquí
    protected static $columnasDB = ['id', 'tarea_id', 'parte', 'accion', 'por_tutor_id', 'por_tutelado_id'];

    public $id, $tarea_id, $parte, $accion;
    // Quien hizo la acción: una de las dos, la otra queda en NULL
    public $por_tutor_id, $por_tutelado_id;

    // Solo lectura: crearObjeto() las rellena al consultar, pero no se guardan.
    // nombre_usuario viene del JOIN de TareaController::historial().
    public $creado_en;
    public $nombre_usuario;

    public function __construct($args = [])
    {
        $this->id = $args['id'] ?? null;
        $this->tarea_id = $args['tarea_id'] ?? '';
        $this->parte = $args['parte'] ?? '';
        $this->accion = $args['accion'] ?? '';
        $this->por_tutor_id = $args['por_tutor_id'] ?? null;
        $this->por_tutelado_id = $args['por_tutelado_id'] ?? null;
    }

    /** $rol: 'tutor' o 'tutelado' (el rol de la sesión); $porId: su id en su propia tabla. */
    public static function registrar(int $tarea, string $parte, string $accion, string $rol, int $porId): void
    {
        if (!in_array($rol, ['tutor', 'tutelado'], true)) {
            throw new \InvalidArgumentException('Rol no válido');
        }
        (new self([
            'tarea_id' => $tarea,
            'parte' => $parte,
            'accion' => $accion,
            'por_tutor_id' => $rol === 'tutor' ? $porId : null,
            'por_tutelado_id' => $rol === 'tutelado' ? $porId : null,
        ]))->guardar();
    }
}
