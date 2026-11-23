<?php
namespace Model;

/**
 * Invitación pendiente que un tutor debe aceptar o rechazar.
 *   vinculo     -> ser tutor de un tutelado
 *   responsable -> pasar a ser su responsable (quien invita sigue como tutor)
 *   relevo      -> igual, y quien invita sale del tutelado cuando se acepta
 * Mientras no se acepta, no existe fila en `vinculos`, así que no da ningún permiso.
 */
class Invitacion extends ActiveRecord
{
    protected static $tabla = 'invitaciones';
    protected static $columnasDB = ['id', 'tutelado_id', 'tutor_id', 'invitado_por', 'tipo'];

    public $id, $tutelado_id, $tutor_id, $invitado_por, $tipo;

    // Solo lectura: las rellenan los JOIN de recibidas() y deTutelado(); no se guardan
    public $creado_en;
    public $tutelado_nombre;
    public $tutelado_alias;
    public $invitador_nombre;
    public $tutor_nombre;
    public $tutor_email;

    public function __construct($args = [])
    {
        $this->id = $args['id'] ?? null;
        $this->tutelado_id = (int) ($args['tutelado_id'] ?? 0);
        $this->tutor_id = (int) ($args['tutor_id'] ?? 0);
        $this->invitado_por = (int) ($args['invitado_por'] ?? 0);
        $this->tipo = $args['tipo'] ?? 'vinculo';
    }

    /** Invitaciones que otros tutores le hicieron a $tutor. @return Invitacion[] */
    public static function recibidas(int $tutor): array
    {
        return self::SQL(
            "SELECT i.*, a.nombre AS tutelado_nombre, a.alias AS tutelado_alias, t.nombre AS invitador_nombre
             FROM invitaciones i
             JOIN tutelados a ON a.id = i.tutelado_id
             JOIN tutores t ON t.id = i.invitado_por
             WHERE i.tutor_id = {$tutor} ORDER BY i.creado_en, i.id"
        );
    }

    public static function contarRecibidas(int $tutor): int
    {
        $r = self::$db->query("SELECT COUNT(*) AS n FROM invitaciones WHERE tutor_id = {$tutor}");
        return $r ? (int) $r->fetch_assoc()['n'] : 0;
    }

    /** Invitaciones aún sin responder de un tutelado (las ve quien lo tutela). @return Invitacion[] */
    public static function deTutelado(int $tutelado): array
    {
        return self::SQL(
            "SELECT i.*, t.nombre AS tutor_nombre, t.email AS tutor_email
             FROM invitaciones i JOIN tutores t ON t.id = i.tutor_id
             WHERE i.tutelado_id = {$tutelado} ORDER BY i.creado_en, i.id"
        );
    }

    public static function existe(int $tutelado, int $tutor, string $tipo): bool
    {
        $tipo = self::$db->escape_string($tipo);
        return !empty(self::SQL("SELECT * FROM invitaciones WHERE tutelado_id = {$tutelado}
                                 AND tutor_id = {$tutor} AND tipo = '{$tipo}' LIMIT 1"));
    }

    /** Crea la invitación. Solo puede haber una de responsable/relevo por tutelado: la nueva reemplaza a la anterior. */
    public static function crearInvitacion(int $tutelado, int $tutor, int $por, string $tipo): void
    {
        if (!in_array($tipo, ['vinculo', 'responsable', 'relevo'], true)) {
            throw new \InvalidArgumentException('Tipo de invitación no válido');
        }
        if ($tipo !== 'vinculo') {
            self::quitarDeResponsable($tutelado);
        }
        self::$db->query("INSERT IGNORE INTO invitaciones (tutelado_id, tutor_id, invitado_por, tipo)
                          VALUES ({$tutelado}, {$tutor}, {$por}, '{$tipo}')");
    }

    public static function quitarDeResponsable(int $tutelado): void
    {
        self::$db->query("DELETE FROM invitaciones WHERE tutelado_id = {$tutelado} AND tipo IN ('responsable','relevo')");
    }

    /** Borra lo pendiente de un tutor en un tutelado (cuando deja de tutelarlo). */
    public static function limpiar(int $tutelado, int $tutor): void
    {
        self::$db->query("DELETE FROM invitaciones WHERE tutelado_id = {$tutelado}
                          AND (tutor_id = {$tutor} OR (invitado_por = {$tutor} AND tipo IN ('responsable','relevo')))");
    }

    // Transacción para los cambios que tocan varias tablas (aceptar un relevo)
    public static function iniciar(): void   { self::$db->begin_transaction(); }
    public static function confirmar(): void { self::$db->commit(); }
    public static function revertir(): void  { self::$db->rollback(); }
}
