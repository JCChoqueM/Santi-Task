<?php

namespace Model;

/**
 * Lo que comparten Tutor y Tutelado: contraseña con hash, comprobarla y cambiarla.
 * Los tres campos password_* que no son columnas (password2, password_actual, password_nuevo)
 * viven aquí porque no se guardan en BD: solo sirven para validar formularios.
 */
trait ConPassword
{
    public $password = '';
    public $password2 = '';
    public $password_actual = '';
    public $password_nuevo = '';

    protected function cargarPasswords(array $args): void
    {
        $this->password = $args['password'] ?? '';
        $this->password2 = $args['password2'] ?? '';
        $this->password_actual = $args['password_actual'] ?? '';
        $this->password_nuevo = $args['password_nuevo'] ?? '';
    }

    public function validarPassword()
    {
        if (!$this->password) {
            self::$alertas['error'][] = 'El Password no puede ir vacio';
        }
        if (strlen($this->password) < 6) {
            self::$alertas['error'][] = 'El Password debe contener al menos 6 caracteres';
        }
        return self::$alertas;
    }

    public function nuevo_password(): array
    {
        if (!$this->password_actual) {
            self::$alertas['error'][] = 'El Password Actual no puede ir vacio';
        }
        if (!$this->password_nuevo) {
            self::$alertas['error'][] = 'El Password Nuevo no puede ir vacio';
        }
        if (strlen($this->password_nuevo) < 6) {
            self::$alertas['error'][] = 'El Password debe contener al menos 6 caracteres';
        }
        if (strlen($this->password_nuevo) > 72) {   // bcrypt solo usa los primeros 72 bytes
            self::$alertas['error'][] = 'El Password no puede pasar de 72 caracteres';
        }
        return self::$alertas;
    }

    public function comprobar_password(): bool
    {
        return password_verify($this->password_actual, $this->password);
    }

    public function hashPassword(): void
    {
        $this->password = password_hash($this->password, PASSWORD_BCRYPT);
    }
}
