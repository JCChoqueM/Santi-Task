<?php
namespace Model;

/** Parte de una tarea Personal. Solo la propia persona la marca: pendiente <-> completada. */
class PersonalParte extends ActiveRecord
{
    protected static $tabla = 'personal_partes';
    protected static $columnasDB = ['id', 'tarea_id', 'titulo', 'orden', 'estado', 'completada_en'];

    public $id, $tarea_id, $titulo, $orden, $estado, $completada_en;

    public function __construct($args = [])
    {
        $this->id = $args['id'] ?? null;
        $this->tarea_id = $args['tarea_id'] ?? '';
        $this->titulo = trim($args['titulo'] ?? '');
        $this->orden = $args['orden'] ?? 0;
        $this->estado = $args['estado'] ?? 'pendiente';
        $this->completada_en = $args['completada_en'] ?? null;
    }

    /** Marca la parte como completada o la vuelve a pendiente. $completada: true/false. */
    public function marcar(bool $completada): void
    {
        $this->estado = $completada ? 'completada' : 'pendiente';
        // UTC, como el resto de horas que guarda MySQL (ver LIM-19)
        $this->completada_en = $completada ? gmdate('Y-m-d H:i:s') : null;
    }
}
