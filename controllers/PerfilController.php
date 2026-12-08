<?php

namespace Controllers;

use Model\Tutelado;
use Model\Tutor;
use MVC\Router;

class PerfilController
{
    /** Lee un campo de $_POST como texto; si llega un arreglo u otro tipo, devuelve ''. */
    private static function texto(string $clave): string
    {
        $v = $_POST[$clave] ?? '';
        return is_string($v) ? $v : '';
    }

    /** Carga la cuenta de la sesión: el rol decide la tabla (tutor y personal: tutores; tutelado: tutelados). */
    private static function cuentaActual(): Tutor|Tutelado
    {
        $cuenta = in_array($_SESSION['rol'], ['tutor', 'personal'], true)
            ? Tutor::find((int) $_SESSION['id'])
            : Tutelado::find((int) $_SESSION['id']);
        if (!$cuenta) {
            // La cuenta ya no existe: se cierra la sesión
            $_SESSION = [];
            header('Location: /');
            exit;
        }
        return $cuenta;
    }

    public static function perfil(Router $router)
    {
        isAuth();
        $alertas = [];
        $usuario = self::cuentaActual();
        $esTutor = $usuario instanceof Tutor;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificarCsrf();
            // El tutelado solo puede cambiar su nombre; el alias no se edita
            $usuario->nombre = trim(self::texto('nombre'));
            if ($esTutor) {
                $usuario->email = trim(self::texto('email'));
            }

            $alertas = $usuario->validar_perfil();

            if (empty($alertas)) {
                $existe = $esTutor ? Tutor::where('email', $usuario->email) : false;
                if ($existe && (int) $existe->id !== (int) $usuario->id) {
                    Tutor::setAlerta('error', 'Email no válido, el email pertenece a otra cuenta');
                } else {
                    $usuario->guardar();
                    $_SESSION['nombre'] = $usuario->nombre;
                    Tutor::setAlerta('exito', 'Guardado Correctamente');
                }
                $alertas = Tutor::getAlertas();
            }
        }

        $router->render('perfil/perfil', [
            'titulo' => 'Perfil',
            'usuario' => $usuario,
            'esTutor' => $esTutor,
            'alertas' => $alertas,
        ]);
    }

    public static function cambiar_password(Router $router)
    {
        isAuth();
        $alertas = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificarCsrf();
            $usuario = self::cuentaActual();
            // Solo estas dos entradas; no se usa sincronizar($_POST) para no aceptar otros campos
            $usuario->password_actual = self::texto('password_actual');
            $usuario->password_nuevo = self::texto('password_nuevo');
            $alertas = $usuario->nuevo_password();

            if (empty($alertas)) {
                if ($usuario->comprobar_password()) {
                    $usuario->password = $usuario->password_nuevo;
                    $usuario->hashPassword();
                    if ($usuario->guardar()) {
                        Tutor::setAlerta('exito', 'Password Actualizado Correctamente');
                    }
                } else {
                    Tutor::setAlerta('error', 'Password Incorrecto');
                }
                $alertas = Tutor::getAlertas();
            }
        }

        $router->render('perfil/cambiar-password', [
            'titulo' => 'Cambiar Password',
            'alertas' => $alertas,
        ]);
    }
}
