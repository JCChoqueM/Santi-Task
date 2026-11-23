<?php

namespace Model;

class Tutelado extends ActiveRecord
{
    use ConPassword;

    protected static $tabla = 'tutelados';
    protected static $columnasDB = ['id', 'nombre', 'alias', 'curso', 'password', 'creado_por'];

    public $id = null;
    public $nombre = '';
    public $alias = null;
    public $curso = null;
    // Tutor que lo creó (el "responsable")
    public $creado_por = null;

    public function __construct($args = [])
    {
        $this->id = $args['id'] ?? null;
        $this->nombre = $args['nombre'] ?? '';
        $this->alias = $args['alias'] ?? null;
        $this->curso = $args['curso'] ?? null;
        $this->creado_por = $args['creado_por'] ?? null;
        $this->cargarPasswords($args);
    }

    public function validarTutelado(): array
    {
        if (!trim($this->nombre)) {
            self::$alertas['error'][] = 'Escribe el nombre del tutelado';
        }
        if (mb_strlen(trim($this->nombre)) > 100) {
            self::$alertas['error'][] = 'El nombre es demasiado largo (máximo 100 caracteres)';
        }
        if ($this->curso !== null && mb_strlen($this->curso) > 60) {
            self::$alertas['error'][] = 'El curso es demasiado largo (máximo 60 caracteres)';
        }
        if (strlen($this->password) < 6) {
            self::$alertas['error'][] = 'La contraseña necesita al menos 6 caracteres';
        }
        return self::$alertas;
    }

    // El tutelado solo edita su nombre desde el perfil
    public function validar_perfil(): array
    {
        if (!$this->nombre) {
            self::$alertas['error'][] = 'El Nombre es Obligatorio';
        } elseif (mb_strlen($this->nombre) > 100) {
            self::$alertas['error'][] = 'El nombre es demasiado largo (máximo 100 caracteres)';
        }
        return self::$alertas;
    }

    // Alias único: Nombre + número que no sea predecible
    public static function generarAlias(string $nombre): string
    {
        $primero = explode(' ', trim($nombre))[0] ?? '';
        // Tabla fija: iconv //TRANSLIT depende del idioma del servidor (en php-fpm de DOM Cloud es C
        // y devuelve «?» para las tildes, con lo que «Ángel» daba «Ngel»)
        $ascii = strtr($primero, [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a', 'å' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o', 'ø' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n', 'ç' => 'c', 'ý' => 'y', 'ÿ' => 'y', 'ß' => 'ss', 'æ' => 'ae', 'œ' => 'oe',
            'Á' => 'A', 'À' => 'A', 'Ä' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Å' => 'A',
            'É' => 'E', 'È' => 'E', 'Ë' => 'E', 'Ê' => 'E',
            'Í' => 'I', 'Ì' => 'I', 'Ï' => 'I', 'Î' => 'I',
            'Ó' => 'O', 'Ò' => 'O', 'Ö' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ø' => 'O',
            'Ú' => 'U', 'Ù' => 'U', 'Ü' => 'U', 'Û' => 'U',
            'Ñ' => 'N', 'Ç' => 'C', 'Ý' => 'Y', 'Æ' => 'AE', 'Œ' => 'OE',
        ]);
        $base = substr(ucfirst(strtolower(preg_replace('/[^A-Za-z]/', '', $ascii))), 0, 30); // alias <= 34 de 60
        if ($base === '') {
            throw new \Exception('Escribe un nombre con letras.');
        }

        foreach ([[2, 25], [3, 40], [4, 80]] as [$digitos, $intentos]) {
            for ($i = 0; $i < $intentos; $i++) {
                $n = (string) random_int(10 ** ($digitos - 1), 10 ** $digitos - 1);
                if (self::numeroPrevisible($n)) continue;
                $alias = $base . $n;
                if (!self::where('alias', $alias)) return $alias;
            }
        }
        throw new \Exception('No se pudo generar un alias único. Prueba con otro nombre.');
    }

    private static function numeroPrevisible(string $s): bool
    {
        $malos = ['00', '12', '19', '20', '000', '123', '321', '100', '1234', '4321'];
        if (in_array($s, $malos, true)) return true;
        if (strlen($s) === 4) {
            if (preg_match('/^(19|20)/', $s)) return true;
            $dd = (int) substr($s, 0, 2);
            $mm = (int) substr($s, 2);
            if ($dd >= 1 && $dd <= 31 && $mm >= 1 && $mm <= 12) return true;
        }
        return false;
    }
}
