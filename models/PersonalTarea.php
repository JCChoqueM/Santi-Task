<?php
namespace Model;

/** Tarea del nivel Personal: pertenece a una cuenta (tutores.id) y no tiene revisor. */
class PersonalTarea extends ActiveRecord
{
    protected static $tabla = 'personal_tareas';
    protected static $columnasDB = ['id', 'url', 'persona_id', 'materia_id', 'titulo', 'descripcion', 'fecha_limite'];

    public $id, $url, $persona_id, $materia_id, $titulo, $descripcion, $fecha_limite;

    public function __construct($args = [])
    {
        $this->id = $args['id'] ?? null;
        $this->url = $args['url'] ?? '';
        $this->persona_id = $args['persona_id'] ?? '';
        $this->materia_id = !empty($args['materia_id']) ? (int) $args['materia_id'] : null;
        $this->titulo = trim($args['titulo'] ?? '');
        $this->descripcion = trim($args['descripcion'] ?? '');
        // La fecha límite es siempre opcional
        $this->fecha_limite = ($args['fecha_limite'] ?? '') ?: null;
    }

    public function atributos()
    {
        $atributos = parent::atributos();
        if (!Materia::columnaPersonalLista()) {
            unset($atributos['materia_id']);
        }
        return $atributos;
    }

    /** @return PersonalParte[] ordenadas */
    public function partes(): array
    {
        $partes = PersonalParte::belongsTo('tarea_id', $this->id);
        usort($partes, fn($a, $b) => $a->orden <=> $b->orden);
        return $partes;
    }

    public function progreso(): array
    {
        $partes = $this->partes();
        $total = count($partes);
        $ok = count(array_filter($partes, fn($p) => $p->estado === 'completada'));
        return ['ok' => $ok, 'total' => $total, 'completa' => $total > 0 && $ok === $total];
    }

    /** Sin fecha límite nunca está vencida. */
    public function vencida(): bool
    {
        return $this->fecha_limite && $this->fecha_limite < date('Y-m-d') && !$this->progreso()['completa'];
    }

    public static function generarUrl(): string
    {
        return bin2hex(random_bytes(16));
    }
}
