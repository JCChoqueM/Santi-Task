<?php

namespace Model;

class Materia extends ActiveRecord
{
    protected static $tabla = 'materias';
    protected static $columnasDB = ['id', 'tutor_id', 'nombre', 'campo', 'nivel_escolar', 'color', 'es_base'];

    public $id = null;
    public $tutor_id = null;
    public $nombre = '';
    public $campo = '';
    public $nivel_escolar = '';
    public $color = '#4f46e5';
    public $es_base = 0;

    // Solo lectura en consultas agregadas
    public $tutelado_id = null;

    private static ?bool $tablaLista = null;
    private static ?bool $columnaLista = null;
    private static ?bool $columnaPersonal = null;

    public const COLORES_SUGERIDOS = [
        '#4f46e5',
        '#2563eb',
        '#0891b2',
        '#0d9488',
        '#16a34a',
        '#65a30d',
        '#ca8a04',
        '#ea580c',
        '#dc2626',
        '#db2777',
        '#9333ea',
        '#334155',
    ];

    public const NIVELES_ESCOLARES = [
        'Primaria y Secundaria',
        'Primaria',
        'Secundaria',
        'Extra / Personal',
    ];

    public const BASE_BOLIVIA = [
        ['Matemática', 'Ciencia, Tecnología y Producción', 'Primaria y Secundaria', '#2563eb'],
        ['Comunicación y Lenguajes', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#dc2626'],
        ['Lengua Originaria', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#b45309'],
        ['Lengua Extranjera (Inglés)', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#0891b2'],
        ['Ciencias Naturales', 'Vida, Tierra y Territorio', 'Primaria', '#16a34a'],
        ['Biología - Geografía', 'Vida, Tierra y Territorio', 'Secundaria', '#059669'],
        ['Física', 'Vida, Tierra y Territorio', 'Secundaria', '#4f46e5'],
        ['Química', 'Vida, Tierra y Territorio', 'Secundaria', '#7c3aed'],
        ['Ciencias Sociales', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#d97706'],
        ['Cosmovisiones, Filosofía y Psicología', 'Cosmos y Pensamiento', 'Secundaria', '#9333ea'],
        ['Valores, Espiritualidad y Religiones', 'Cosmos y Pensamiento', 'Primaria y Secundaria', '#ca8a04'],
        ['Artes Plásticas y Visuales', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#db2777'],
        ['Educación Musical', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#e11d48'],
        ['Educación Física y Deportes', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#ea580c'],
        ['Técnica Tecnológica', 'Ciencia, Tecnología y Producción', 'Primaria y Secundaria', '#0d9488'],
        ['Computación / Informática', 'Ciencia, Tecnología y Producción', 'Primaria y Secundaria', '#334155'],
    ];

    public function __construct($args = [])
    {
        $this->id = $args['id'] ?? null;
        $this->tutor_id = isset($args['tutor_id']) && $args['tutor_id'] !== '' ? (int) $args['tutor_id'] : null;
        $this->nombre = trim((string) ($args['nombre'] ?? ''));
        $this->campo = trim((string) ($args['campo'] ?? 'Materia extra'));
        $this->nivel_escolar = trim((string) ($args['nivel_escolar'] ?? 'Extra / Personal'));
        $this->color = strtolower(trim((string) ($args['color'] ?? '#4f46e5')));
        $this->es_base = !empty($args['es_base']) ? 1 : 0;
    }

    public static function colorValido(string $color): bool
    {
        return (bool) preg_match('/^#[0-9a-f]{6}$/i', $color);
    }

    public function validar(): array
    {
        self::$alertas = [];
        if ($this->nombre === '') {
            self::$alertas['error'][] = 'Escribe el nombre de la materia.';
        } elseif (mb_strlen($this->nombre) > 100) {
            self::$alertas['error'][] = 'El nombre no puede superar los 100 caracteres.';
        }
        if (!self::colorValido($this->color)) {
            self::$alertas['error'][] = 'Elige un color válido en formato hexadecimal (#RRGGBB).';
        }
        if (mb_strlen($this->campo) > 80) {
            self::$alertas['error'][] = 'El campo o área no puede superar los 80 caracteres.';
        }
        if (mb_strlen($this->nivel_escolar) > 60) {
            self::$alertas['error'][] = 'El nivel escolar no puede superar los 60 caracteres.';
        }
        return self::$alertas;
    }

    public static function esquemaListo(): bool
    {
        if (self::$tablaLista !== null) {
            return self::$tablaLista;
        }
        $r1 = self::$db->query("SHOW TABLES LIKE 'materias'");
        $r2 = self::$db->query("SHOW TABLES LIKE 'tutelado_materias'");
        self::$tablaLista = ($r1 && $r1->num_rows > 0) && ($r2 && $r2->num_rows > 0);
        return self::$tablaLista;
    }

    public static function columnaTareaLista(): bool
    {
        if (self::$columnaLista !== null) {
            return self::$columnaLista;
        }
        $r = self::$db->query("SHOW COLUMNS FROM tareas LIKE 'materia_id'");
        self::$columnaLista = $r && $r->num_rows > 0;
        return self::$columnaLista;
    }

    public static function columnaPersonalLista(): bool
    {
        if (self::$columnaPersonal !== null) {
            return self::$columnaPersonal;
        }
        $r = self::$db->query("SHOW COLUMNS FROM personal_tareas LIKE 'materia_id'");
        self::$columnaPersonal = $r && $r->num_rows > 0;
        return self::$columnaPersonal;
    }

    /** Si la tabla no tiene materias oficiales de Bolivia todavía, las inserta una vez. */
    public static function asegurarBase(): void
    {
        if (!self::esquemaListo()) {
            return;
        }
        $res = self::$db->query("SELECT COUNT(*) AS n FROM materias WHERE es_base = 1");
        if ($res && (int) $res->fetch_assoc()['n'] > 0) {
            return;
        }
        foreach (self::BASE_BOLIVIA as [$nombre, $campo, $nivel, $color]) {
            (new self([
                'tutor_id' => null,
                'nombre' => $nombre,
                'campo' => $campo,
                'nivel_escolar' => $nivel,
                'color' => $color,
                'es_base' => 1,
            ]))->guardar();
        }
    }

    /** @return Materia[] Materias oficiales de Bolivia + materias extra creadas por $tutorId */
    public static function disponiblesParaTutor(int $tutorId): array
    {
        if (!self::esquemaListo()) {
            return [];
        }
        self::asegurarBase();
        return self::SQL(
            "SELECT * FROM materias
             WHERE es_base = 1 OR tutor_id = {$tutorId}
             ORDER BY es_base DESC, nombre ASC"
        );
    }

    public static function existeNombreParaTutor(string $nombre, int $tutorId, ?int $excluirId = null): bool
    {
        if (!self::esquemaListo()) {
            return false;
        }
        $esc = self::$db->escape_string(mb_strtolower(trim($nombre)));
        $extra = $excluirId ? " AND id != " . (int) $excluirId : '';
        $r = self::SQL(
            "SELECT id FROM materias
             WHERE (es_base = 1 OR tutor_id = {$tutorId})
               AND LOWER(nombre) = '{$esc}'{$extra}
             LIMIT 1"
        );
        return !empty($r);
    }

    /** @return Materia[] Materias asignadas a un tutelado */
    public static function deTutelado(int $tuteladoId): array
    {
        if (!self::esquemaListo()) {
            return [];
        }
        return self::SQL(
            "SELECT m.*
             FROM materias m
             JOIN tutelado_materias tm ON tm.materia_id = m.id
             WHERE tm.tutelado_id = {$tuteladoId}
             ORDER BY m.es_base DESC, m.nombre ASC"
        );
    }

    /** @return array<int, Materia[]> Mapa tutelado_id => Materia[] */
    public static function mapaDeTutelados(array $tuteladoIds): array
    {
        if (!self::esquemaListo()) {
            return [];
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $tuteladoIds), fn($id) => $id > 0)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', $ids);
        $filas = self::SQL(
            "SELECT m.*, tm.tutelado_id
             FROM materias m
             JOIN tutelado_materias tm ON tm.materia_id = m.id
             WHERE tm.tutelado_id IN ({$in})
             ORDER BY m.es_base DESC, m.nombre ASC"
        );
        $mapa = array_fill_keys($ids, []);
        foreach ($filas as $m) {
            $tid = (int) $m->tutelado_id;
            $mapa[$tid][] = $m;
        }
        return $mapa;
    }

    /** @return array<int, Materia> Mapa materia_id => Materia */
    public static function porIds(array $ids): array
    {
        if (!self::esquemaListo()) {
            return [];
        }
        $limpios = array_values(array_unique(array_filter(array_map('intval', $ids), fn($id) => $id > 0)));
        if (!$limpios) {
            return [];
        }
        $in = implode(',', $limpios);
        $filas = self::SQL("SELECT * FROM materias WHERE id IN ({$in})");
        $mapa = [];
        foreach ($filas as $m) {
            $mapa[(int) $m->id] = $m;
        }
        return $mapa;
    }

    /** Comprueba si el tutor puede asignar o usar esa materia en un tutelado concreto. */
    public static function puedeUsarEnTutelado(int $materiaId, int $tutorId, int $tuteladoId): bool
    {
        if (!self::esquemaListo()) {
            return false;
        }
        $m = self::find($materiaId);
        if (!$m) {
            return false;
        }
        if ((int) $m->es_base === 1 || (int) $m->tutor_id === $tutorId) {
            return true;
        }
        $asignada = self::SQL(
            "SELECT m.id FROM materias m
             JOIN tutelado_materias tm ON tm.materia_id = m.id
             WHERE tm.tutelado_id = {$tuteladoId} AND tm.materia_id = {$materiaId}
             LIMIT 1"
        );
        return !empty($asignada);
    }

    /** Reemplaza la lista de materias de un tutelado conservando solo IDs válidos para el tutor o ya asignados. */
    public static function asignarATutelado(int $tuteladoId, array $materiaIds, int $tutorId): array
    {
        if (!self::esquemaListo()) {
            return [];
        }
        $unicos = [];
        foreach ($materiaIds as $raw) {
            $mid = (int) $raw;
            if ($mid > 0) {
                $unicos[$mid] = true;
            }
        }
        $validos = [];
        foreach (array_keys($unicos) as $mid) {
            if (self::puedeUsarEnTutelado($mid, $tutorId, $tuteladoId)) {
                $validos[] = $mid;
            }
        }

        self::$db->begin_transaction();
        try {
            self::$db->query("DELETE FROM tutelado_materias WHERE tutelado_id = {$tuteladoId}");
            foreach ($validos as $mid) {
                self::$db->query("INSERT IGNORE INTO tutelado_materias (tutelado_id, materia_id) VALUES ({$tuteladoId}, {$mid})");
            }
            self::$db->commit();
        } catch (\Throwable $e) {
            self::$db->rollback();
            throw $e;
        }

        return self::deTutelado($tuteladoId);
    }

    public static function agregarATutelado(int $tuteladoId, int $materiaId, int $tutorId): bool
    {
        if (!self::esquemaListo() || !self::puedeUsarEnTutelado($materiaId, $tutorId, $tuteladoId)) {
            return false;
        }
        self::$db->query("INSERT IGNORE INTO tutelado_materias (tutelado_id, materia_id) VALUES ({$tuteladoId}, {$materiaId})");
        return true;
    }

    public static function quitarDeTutelado(int $tuteladoId, int $materiaId): void
    {
        if (!self::esquemaListo()) {
            return;
        }
        self::$db->query("DELETE FROM tutelado_materias WHERE tutelado_id = {$tuteladoId} AND materia_id = {$materiaId} LIMIT 1");
    }

    /** Conteos de uso (tutelados y tareas vinculadas al tutor) por materia_id. */
    public static function estadisticasParaTutor(int $tutorId): array
    {
        $tuteladosPorMat = [];
        $tareasPorMat = [];
        if (!self::esquemaListo()) {
            return ['tutelados' => $tuteladosPorMat, 'tareas' => $tareasPorMat];
        }
        $r1 = self::$db->query(
            "SELECT tm.materia_id, COUNT(DISTINCT tm.tutelado_id) AS n
             FROM tutelado_materias tm
             JOIN vinculos v ON v.tutelado_id = tm.tutelado_id
             WHERE v.tutor_id = {$tutorId}
             GROUP BY tm.materia_id"
        );
        if ($r1) {
            while ($fila = $r1->fetch_assoc()) {
                $tuteladosPorMat[(int) $fila['materia_id']] = (int) $fila['n'];
            }
            $r1->free();
        }

        if (self::columnaTareaLista()) {
            $r2 = self::$db->query(
                "SELECT t.materia_id, COUNT(*) AS n
                 FROM tareas t
                 JOIN vinculos v ON v.tutelado_id = t.tutelado_id
                 WHERE v.tutor_id = {$tutorId} AND t.materia_id IS NOT NULL
                 GROUP BY t.materia_id"
            );
            if ($r2) {
                while ($fila = $r2->fetch_assoc()) {
                    $tareasPorMat[(int) $fila['materia_id']] = (int) $fila['n'];
                }
                $r2->free();
            }
        }

        return ['tutelados' => $tuteladosPorMat, 'tareas' => $tareasPorMat];
    }

    /** Materias de todas las tareas de un tutelado (incluye las asignadas + usadas en sus tareas). */
    public static function filtroParaTutelado(int $tuteladoId): array
    {
        if (!self::esquemaListo()) {
            return [];
        }
        if (!self::columnaTareaLista()) {
            return self::deTutelado($tuteladoId);
        }
        return self::SQL(
            "SELECT DISTINCT m.*
             FROM materias m
             LEFT JOIN tutelado_materias tm ON tm.materia_id = m.id AND tm.tutelado_id = {$tuteladoId}
             LEFT JOIN tareas t ON t.materia_id = m.id AND t.tutelado_id = {$tuteladoId}
             WHERE tm.tutelado_id IS NOT NULL OR t.id IS NOT NULL
             ORDER BY m.es_base DESC, m.nombre ASC"
        );
    }

    /** Materias disponibles para el filtro del tutor (propias + base + usadas en tareas de sus tutelados). */
    public static function filtroParaTutor(int $tutorId): array
    {
        if (!self::esquemaListo()) {
            return [];
        }
        self::asegurarBase();
        if (!self::columnaTareaLista()) {
            return self::disponiblesParaTutor($tutorId);
        }
        return self::SQL(
            "SELECT DISTINCT m.*
             FROM materias m
             LEFT JOIN tutelado_materias tm ON tm.materia_id = m.id
             LEFT JOIN tareas t ON t.materia_id = m.id
             LEFT JOIN vinculos v ON v.tutor_id = {$tutorId} AND (v.tutelado_id = tm.tutelado_id OR v.tutelado_id = t.tutelado_id)
             WHERE m.es_base = 1 OR m.tutor_id = {$tutorId} OR v.tutor_id IS NOT NULL
             ORDER BY m.es_base DESC, m.nombre ASC"
        );
    }

    /** Comprueba si una cuenta del nivel Personal puede usar la materia (oficial o propia). */
    public static function puedeUsarEnPersonal(int $materiaId, int $personaId): bool
    {
        if (!self::esquemaListo()) {
            return false;
        }
        $m = self::find($materiaId);
        return $m && ((int) $m->es_base === 1 || (int) $m->tutor_id === $personaId);
    }

    /** Conteo de tareas personales por materia_id para una cuenta Personal. */
    public static function estadisticasParaPersonal(int $personaId): array
    {
        $tareasPorMat = [];
        if (!self::esquemaListo() || !self::columnaPersonalLista()) {
            return ['tutelados' => [], 'tareas' => $tareasPorMat];
        }
        $r = self::$db->query(
            "SELECT materia_id, COUNT(*) AS n
             FROM personal_tareas
             WHERE persona_id = {$personaId} AND materia_id IS NOT NULL
             GROUP BY materia_id"
        );
        if ($r) {
            while ($fila = $r->fetch_assoc()) {
                $tareasPorMat[(int) $fila['materia_id']] = (int) $fila['n'];
            }
            $r->free();
        }
        return ['tutelados' => [], 'tareas' => $tareasPorMat];
    }

    /** Materias disponibles para el filtro del nivel Personal. */
    public static function filtroParaPersonal(int $personaId): array
    {
        return self::disponiblesParaTutor($personaId);
    }

    public function aArreglo(): array
    {
        return [
            'id' => (int) $this->id,
            'nombre' => $this->nombre,
            'campo' => $this->campo,
            'nivel_escolar' => $this->nivel_escolar,
            'color' => $this->color,
            'es_base' => (bool) $this->es_base,
        ];
    }
}
