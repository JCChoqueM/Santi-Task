<?php

namespace Model;

class Tutor extends ActiveRecord
{
    use ConPassword;

    protected static $tabla = 'tutores';
    protected static $columnasDB = [
        'id', 'nombre', 'email', 'password', 'token', 'token_expira', 'confirmado', 'nivel'
    ];

    // Niveles que se pueden elegir hoy. 'docencia' llegará más adelante (el selector la muestra como «Próximamente»)
    public const NIVELES = ['tutoria', 'personal'];

    public $id = null;
    public $nombre = '';
    public $email = null;
    public $token = '';
    // Hora Unix en que caduca el token de recuperar contraseña; NULL en el de confirmar cuenta (no caduca)
    public $token_expira = null;
    public $confirmado = 0;
    // Nivel de la cuenta, elegido al crearla; no cambia después
    public $nivel = 'tutoria';

    public function __construct($args = [])
    {
        $this->id = $args['id'] ?? null;
        $this->nombre = $args['nombre'] ?? '';
        $this->email = $args['email'] ?? null;
        $this->token = $args['token'] ?? '';
        $this->confirmado = $args['confirmado'] ?? 0;
        $this->nivel = $args['nivel'] ?? 'tutoria';
        $this->cargarPasswords($args);
    }

    public function validarLogin()
    {
        if (!$this->email) {
            self::$alertas['error'][] = 'El Email es Obligatorio';
        }
        if (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            self::$alertas['error'][] = 'Email no valido';
        }
        if (!$this->password) {
            self::$alertas['error'][] = 'El Password no puede ir vacio';
        }
        return self::$alertas;
    }

    public function validarNuevaCuenta()
    {
        if (!$this->nombre) {
            self::$alertas['error'][] = 'El Nombre es Obligatorio';
        } elseif (mb_strlen($this->nombre) > 100) {
            self::$alertas['error'][] = 'El nombre es demasiado largo (máximo 100 caracteres)';
        }

        if (!$this->email) {
            self::$alertas['error'][] = 'El Email es Obligatorio';
        } elseif (!filter_var($this->email, FILTER_VALIDATE_EMAIL) || mb_strlen($this->email) > 255) {
            self::$alertas['error'][] = 'Email no valido';
        }

        if ($this->nivel === 'docencia') {
            self::$alertas['error'][] = 'El nivel Docencia estará disponible próximamente';
        } elseif (!in_array($this->nivel, self::NIVELES, true)) {
            self::$alertas['error'][] = 'Elige un nivel: Tutoría o Personal';
        }

        if (!$this->password) {
            self::$alertas['error'][] = 'El Password no puede ir vacio';
        }
        if (strlen($this->password) < 6) {
            self::$alertas['error'][] = 'El Password debe contener al menos 6 caracteres';
        }
        if (strlen($this->password) > 72) {   // bcrypt solo usa los primeros 72 bytes
            self::$alertas['error'][] = 'El Password no puede pasar de 72 caracteres';
        }
        if (!$this->password2) {
            self::$alertas['error'][] = 'El Password2 no puede ir vacio';
        }
        if ($this->password !== $this->password2) {
            self::$alertas['error'][] = 'Los Passwords no son iguales';
        }

        return self::$alertas;
    }

    public function validarEmail()
    {
        if (!$this->email) {
            self::$alertas['error'][] = 'El Email es Obligatorio';
        }
        if (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            self::$alertas['error'][] = 'Email no valido';
        }
        return self::$alertas;
    }

    public function validar_perfil()
    {
        if (!$this->nombre) {
            self::$alertas['error'][] = 'El Nombre es Obligatorio';
        } elseif (mb_strlen($this->nombre) > 100) {
            self::$alertas['error'][] = 'El nombre es demasiado largo (máximo 100 caracteres)';
        }
        if (!$this->email) {
            self::$alertas['error'][] = 'El Email es Obligatorio';
        } elseif (!filter_var($this->email, FILTER_VALIDATE_EMAIL) || mb_strlen($this->email) > 255) {
            self::$alertas['error'][] = 'Email no valido';
        }
        return self::$alertas;
    }

    public function crearToken(): void
    {
        // uniqid() se deriva de la hora y es adivinable; el token de confirmar/reestablecer debe ser aleatorio.
        // tutores.token es VARCHAR(255): caben los 32 caracteres.
        $this->token = bin2hex(random_bytes(16));
    }

    // Token de recuperar contraseña: aleatorio y con caducidad (por defecto 1 hora)
    public function crearTokenRecuperacion(int $segundos = 3600): void
    {
        $this->crearToken();
        $this->token_expira = time() + $segundos;
    }

    // Un token de recuperación siempre lleva caducidad; sin ella es de confirmación y no sirve para reestablecer
    public function esTokenRecuperacion(): bool
    {
        return $this->token_expira !== null && $this->token_expira !== '';
    }

    public function tokenCaducado(): bool
    {
        return $this->esTokenRecuperacion() && (int) $this->token_expira < time();
    }
}
