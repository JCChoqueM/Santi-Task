<?php
namespace Model;

class Vinculo extends ActiveRecord
{
    protected static $tabla = 'vinculos';
    protected static $columnasDB = ['tutor_id', 'tutelado_id'];

    public $tutor_id, $tutelado_id;

    public function __construct($args = [])
    {
        $this->tutor_id = (int) ($args['tutor_id'] ?? 0);
        $this->tutelado_id = (int) ($args['tutelado_id'] ?? 0);
    }

    public static function existe(int $tutor, int $tutelado): bool
    {
        $r = self::SQL("SELECT * FROM vinculos WHERE tutor_id = {$tutor} AND tutelado_id = {$tutelado} LIMIT 1");
        return !empty($r);
    }

    public static function crearVinculo(int $tutor, int $tutelado): void
    {
        self::$db->query("INSERT IGNORE INTO vinculos (tutor_id, tutelado_id) VALUES ({$tutor}, {$tutelado})");
    }

    public static function quitar(int $tutor, int $tutelado): void
    {
        self::$db->query("DELETE FROM vinculos WHERE tutor_id = {$tutor} AND tutelado_id = {$tutelado} LIMIT 1");
    }

    /** Cambia el tutor responsable del tutelado (tutelados.creado_por). */
    public static function cambiarResponsable(int $tutelado, int $tutor): void
    {
        self::$db->query("UPDATE tutelados SET creado_por = {$tutor} WHERE id = {$tutelado} LIMIT 1");
    }

    /** @return Tutor[] */
    public static function tutoresDe(int $tutelado): array
    {
        return Tutor::SQL("SELECT t.* FROM tutores t JOIN vinculos v ON v.tutor_id = t.id WHERE v.tutelado_id = {$tutelado}");
    }

    /** @return Tutelado[] */
    public static function tuteladosDe(int $tutor): array
    {
        return Tutelado::SQL("SELECT a.* FROM tutelados a JOIN vinculos v ON v.tutelado_id = a.id WHERE v.tutor_id = {$tutor} ORDER BY a.nombre");
    }
}
