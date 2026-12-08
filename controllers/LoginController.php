<?php

namespace Controllers;

use Classes\Email;
use Model\IntentoLogin;
use Model\Tutor;
use Model\Tutelado;
use MVC\Router;

class LoginController
{
    /** Lee un campo de $_POST como texto; si llega un arreglo u otro tipo, devuelve ''. */
    private static function texto(string $clave): string
    {
        $v = $_POST[$clave] ?? '';
        return is_string($v) ? $v : '';
    }

    /** El login acepta correo (tutor) o alias (tutelado). */
    private static function validarLoginDual(string $ident, string $password): array
    {
        if ($ident === '') {
            Tutor::setAlerta('error', 'Escribe tu correo o tu alias');
        }
        if (!$password) {
            Tutor::setAlerta('error', 'El Password no puede ir vacio');
        }
        return Tutor::getAlertas();
    }

    public static function login(Router $router)
    {
        $alertas = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificarCsrf();
            // Solo correo/alias y password, y solo como texto
            $ident = trim(self::texto('email'));
            $password = self::texto('password');
            $alertas = self::validarLoginDual($ident, $password);

            if (empty($alertas)) {
                $intento = IntentoLogin::deClave($ident);

                if (mb_strlen($ident) > 255) {
                    // No cabe en intentos_login.clave (VARCHAR 255): no se registra el intento
                    Tutor::setAlerta('error', 'Usuario o contraseña incorrectos');
                } elseif ($intento->segundosRestantes() > 0) {
                    Tutor::setAlerta('error', 'Demasiados intentos. Espera ' . $intento->segundosRestantes() . ' segundos.');
                } else {
                    // Con "@" es tutor (correo, tabla tutores); si no, tutelado (alias, tabla tutelados)
                    $esTutor = str_contains($ident, '@');
                    $encontrado = $esTutor
                        ? Tutor::where('email', $ident)
                        : Tutelado::where('alias', $ident);

                    // Solo los tutores confirman cuenta por correo; los tutelados los crea un tutor ya confirmados
                    $valido = $encontrado
                        && (!$esTutor || $encontrado->confirmado)
                        && password_verify($password, $encontrado->password);

                    if ($valido) {
                        $intento->limpiar();
                        session_regenerate_id(true);
                        // OJO: el id ya no es único entre tutores y tutelados; siempre va junto con el rol
                        $_SESSION['id'] = $encontrado->id;
                        $_SESSION['nombre'] = $encontrado->nombre;
                        // El nivel de la cuenta decide el rol: 'tutoria' -> tutor, 'personal' -> personal
                        // (cada rol usa sus propias tablas y rutas). Sin '@' es un tutelado.
                        $esPersonal = $esTutor && ($encontrado->nivel ?? 'tutoria') === 'personal';
                        $_SESSION['rol'] = $esPersonal ? 'personal' : ($esTutor ? 'tutor' : 'tutelado');
                        $_SESSION['login'] = true;
                        header('Location: ' . ($esPersonal ? '/personal' : ($esTutor ? '/dashboard' : '/mis-tareas')));
                        exit;
                    }
                    $intento->fallar();
                    Tutor::setAlerta('error', 'Usuario o contraseña incorrectos');
                }
            }
        }
        $alertas = Tutor::getAlertas();
        //Render a la vista
        $router->render(
            'auth/login',
            [
                'titulo' => 'Iniciar Sesión',
                'alertas' => $alertas
            ]
        );
    }

    public static function logout()
    {
        $_SESSION = [];
        header('Location: /'); exit;


    }
    /* section  crear [inicio] */
    public static function crear(Router $router)
    {

        $alertas = [];
        $usuario = new Tutor;
        $usuario->nivel = '';   // sin nivel preseleccionado: la persona elige

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificarCsrf();
            // Solo estas entradas, y solo como texto (nada de sincronizar($_POST))
            $usuario->nombre = trim(self::texto('nombre'));
            // Sin valor por defecto: la persona debe elegir; se valida en validarNuevaCuenta()
            $usuario->nivel = trim(self::texto('nivel'));
            $usuario->email = trim(self::texto('email'));
            $usuario->password = self::texto('password');
            $usuario->password2 = self::texto('password2');
            // El cliente no decide estos campos
            $usuario->id = null;
            $usuario->confirmado = 0;
            //debuguear($usuario);
            $alertas = $usuario->validarNuevaCuenta();
            // debuguear($alertas);

            if (empty($alertas)) {
                $existeUsuario = Tutor::where('email', $usuario->email);
                // debuguear($existeUsuario);
                if ($existeUsuario) {
                    Tutor::setAlerta('error', 'El usuario ya esta registrado');
                    $alertas = Tutor::getAlertas();
                } else {
                    //hashear el password
                    $usuario->hashPassword();
                    //eliminar password2
                    unset($usuario->password2);

                    //Generar token
                    $usuario->crearToken();

                    // debuguear($usuario);

                    //Crear un nuevo usuario
                    $resultado = $usuario->guardar();
                    $creado = is_array($resultado) && !empty($resultado['resultado']);

                    if ($creado) {
                        //enviar email
                        $email = new Email($usuario->email, $usuario->nombre, $usuario->token);
                        if ($email->enviarConfirmacion()) {
                            header('Location: /mensaje'); exit;
                        }
                        // Sin correo nadie puede confirmar la cuenta: se borra para poder reintentar
                        $usuario->id = $resultado['id'];
                        $usuario->eliminar();
                        $usuario->id = null;
                        Tutor::setAlerta('error', 'No pudimos enviar el correo de confirmación. Inténtalo de nuevo en unos minutos.');
                    } else {
                        Tutor::setAlerta('error', 'No se pudo crear la cuenta. Inténtalo de nuevo.');
                    }
                    $alertas = Tutor::getAlertas();
                }
            }
        }

        $router->render(
            'auth/crear',
            [
                'titulo' => 'Crea tu cuenta en SchoolTask',
                'usuario' => $usuario,
                'alertas' => $alertas
            ]
        );
    }
    /* !section  fin - crear [fin] */

    //Formulario de olvide mi password
    public static function olvide(Router $router)
    {

        $alertas = [];


        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verificarCsrf();
            $usuario = new Tutor(['email' => trim(self::texto('email'))]);
            $alertas = $usuario->validarEmail();
            if (empty($alertas)) {
                //buscar el usuario
                $usuario = Tutor::where('email', $usuario->email);
                // debuguear($usuario);
                if ($usuario && $usuario->confirmado === "1") {
                    //generar token
                    $usuario->crearTokenRecuperacion();
                    unset($usuario->password2);

                    //actualizar el usuario
                    $usuario->guardar();

                    //enviar el email
                    $email = new Email($usuario->email, $usuario->nombre, $usuario->token);
                    if ($email->enviarInstrucciones()) {
                        Tutor::setAlerta('exito', 'Hemos enviado las instrucciones a tu email');
                    } else {
                        Tutor::setAlerta('error', 'No pudimos enviar el correo. Inténtalo de nuevo en unos minutos.');
                    }
                } else {
                    Tutor::setAlerta('error', 'El usuario no existe o no esta confirmado');
                }
            }
        }
        $alertas = Tutor::getAlertas();
        //muestra la vista
        $router->render(
            'auth/olvide',
            [
                'titulo' => 'Olvide mi password',
                'alertas' => $alertas
            ]
        );
    }
    //Colocar el nuevo password
    public static function reestablecer(Router $router)
    {

        $token = (isset($_GET['token']) && is_string($_GET['token'])) ? s($_GET['token']) : '';
        $mostrar = true;


        if (!$token) {
            header('Location: /');
            exit;
        }
        //Identificar el usuario con este token
        $usuario = Tutor::where('token', $token);

        if (empty($usuario) || !$usuario->esTokenRecuperacion()) {
            // Inexistente, o token de confirmación (sin caducidad): no sirve para reestablecer
            $usuario = null;
            Tutor::setAlerta('error', 'Token no valido');
            $mostrar = false;
        } elseif ($usuario->tokenCaducado()) {
            $usuario = null;
            Tutor::setAlerta('error', 'El enlace ha caducado. Pide uno nuevo.');
            $mostrar = false;
        }
        // Sin usuario (token no válido) no hay nada que guardar
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $usuario) {
            verificarCsrf();

            // Solo se acepta el password nuevo. No se usa sincronizar($_POST): el cliente
            // podría fijar id, rol, email... y escribir sobre otra cuenta.
            $nuevo = $_POST['password'] ?? '';
            $usuario->password = is_string($nuevo) ? $nuevo : '';

            //Validar el password
            $alertas = $usuario->validarPassword();

            if (empty($alertas)) {
                //hashear el nuevo password
                $usuario->hashPassword();

                //Eliminar el token
                $usuario->token = null;
                $usuario->token_expira = null;

                //Guardar el usuario en la BD
                $resultado = $usuario->guardar();
                //Redireccionar
                if ($resultado) {
                    header('Location: /'); exit;
                }

                // debuguear($usuario);

            }

        }

        $alertas = Tutor::getAlertas();
        //muestra la vista
        $router->render(
            'auth/reestablecer',
            [
                'titulo' => 'Reestablecer password',
                'alertas' => $alertas,
                'mostrar' => $mostrar
            ]
        );
    }
    //Muestra el mensaje de confirmación
    public static function mensaje(Router $router)
    {
        $router->render(
            'auth/mensaje',
            [
                'titulo' => 'Cuenta creada exitosamente',
            ]
        );
    }

    public static function confirmar(Router $router)
    {

        $token = (isset($_GET['token']) && is_string($_GET['token'])) ? s($_GET['token']) : '';
        // debuguear($token);
        if (!$token) {
            header('Location: /');
            exit; // importante: detener ejecución tras redirigir
        }

        //Encontrar al usuario con este token
        $usuario = Tutor::where('token', $token);
        // debuguear($usuario);

        // Un token de recuperación (con caducidad) no confirma cuentas ni se gasta aquí
        if (empty($usuario) || $usuario->esTokenRecuperacion()) {
            //No se encontro al usuario
            Tutor::setAlerta('error', 'Token no valido');
        } else {
            //confirmar la cuenta
            $usuario->confirmado = "1";
            $usuario->token = null;
            unset($usuario->password2);

            // debuguear($usuario);
            $usuario->guardar();
            Tutor::setAlerta('exito', 'Cuenta confirmada correctamente');

        }
        $alertas = Tutor::getAlertas();

        $router->render(
            'auth/confirmar',
            [
                'titulo' => 'Confirma tu cuenta SchoolTask',
                'alertas' => $alertas
            ]
        );

    }
}
