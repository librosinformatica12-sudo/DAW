<?php

session_start();
header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/AccesoDatos.php';

function responder(string $mensaje, int $status): void
{
    http_response_code($status);
    $mensajeSeguro = htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="es"><meta charset="UTF-8"><title>DinoCards</title>';
    echo '<body><p>' . $mensajeSeguro . '</p><a href="index.php">Volver</a></body></html>';
    exit;
}

function iniciarSesion(): void
{
    $email = $_POST['email'] ?? '';
    $contrasena = $_POST['password'] ?? '';

    if (!is_string($email) || !is_string($contrasena)) {
        responder('Los datos enviados no son válidos.', 400);
    }

    try {
        $login = PA_Login($email, $contrasena);
        if ($login['resultado'] !== 0 || !is_array($login['usuario'])) {
            responder('Correo o contraseña incorrectos.', 401);
        }

        $usuario = $login['usuario'];
        $idUsuario = filter_var($usuario['id'] ?? null, FILTER_VALIDATE_INT);
        if ($idUsuario === false || $idUsuario < 1) {
            error_log('El procedimiento de login no devolvió un id de usuario válido.');
            responder('No se pudo iniciar sesión. Inténtalo de nuevo.', 500);
        }

        $coleccion = PA_ObtenerColeccion($idUsuario);

        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id' => $idUsuario,
            'username' => $usuario['username'] ?? $usuario['nick'] ?? null,
            'email' => $usuario['email'] ?? trim($email),
            'fechaHoraUltimaObtencionCarta' => $usuario['ultima_obtencion'] ?? null,
            'listos_negociar' => $usuario["listos_negociar"] ?? null,
        ];
        $_SESSION['coleccion'] = $coleccion['coleccion'];

        header('Location: index.php');
        exit;
    } catch (InvalidArgumentException $exception) {
        responder($exception->getMessage(), 422);
    } catch (Throwable $exception) {
        error_log($exception->__toString());
        responder('No se pudo iniciar sesión. Inténtalo de nuevo.', 500);
    }
}

function registrarUsuario(): void
{
    $nick = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $contrasena = $_POST['password'] ?? '';
    $confirmacion = $_POST['confirmPassword'] ?? '';

    if (!is_string($nick) || !is_string($email) || !is_string($contrasena) || !is_string($confirmacion)) {
        responder('Los datos enviados no son válidos.', 400);
    }

    if ($contrasena !== $confirmacion) {
        responder('Las contraseñas no coinciden.', 422);
    }

    try {
        $resultado = PA_Registrar($nick, $email, $contrasena);
        responder('Respuesta del sistema de registro: ' . (string) $resultado, 200);
    } catch (InvalidArgumentException $exception) {
        responder($exception->getMessage(), 422);
    } catch (Throwable $exception) {
        error_log($exception->__toString());
        responder('No se pudo completar el registro. Inténtalo de nuevo.', 500);
    }
}

function cerrarSesion(): void
{
    $_SESSION = [];

    session_destroy();
    header('Location: index.php');
    exit;
}

function anadirCarta(): void
{
    $idUsuario = $_SESSION['usuario']['id'];

    $ultimaObtencion = $_SESSION['usuario']['fechaHoraUltimaObtencionCarta'] ?? null;
    $puedeObtenerCarta = $ultimaObtencion === null;
    if (is_string($ultimaObtencion)) {
        if (trim($ultimaObtencion) === '' || str_starts_with($ultimaObtencion, '0000-00-00')) {
            $puedeObtenerCarta = true;
        } else {
            try {
                $proximaObtencion = (new DateTimeImmutable($ultimaObtencion))->modify('+24 hours');
                $puedeObtenerCarta = $proximaObtencion->getTimestamp() <= time();
            } catch (Throwable $exception) {
                error_log($exception->__toString());
            }
        }
    }
    if (!$puedeObtenerCarta) {
        $_SESSION['mensajeColeccion'] = 'Podrás obtener otra carta cuando hayan pasado 24 horas desde la última.';
        header('Location: index.php');
        exit;
    }

    try {
        $resultado = PA_AñadirNuevaCartaAColeccion($idUsuario);

        if ($resultado === 0) {
            $_SESSION['usuario']['fechaHoraUltimaObtencionCarta'] = (new DateTimeImmutable())->format('Y-m-d H:i:s');
            $coleccion = PA_ObtenerColeccion($idUsuario);
            if ($coleccion['resultado'] !== 0) {
                responder('No se pudo actualizar la colección. Inténtalo de nuevo.', 500);
            }

            $_SESSION['coleccion'] = $coleccion['coleccion'];
            $_SESSION['mensajeColeccion'] = 'Carta añadida a tu colección.';
        } else {
            $_SESSION['mensajeColeccion'] = 'No se pudo añadir la carta. Código: ' . $resultado;
        }
    } catch (Throwable $exception) {
        error_log($exception->__toString());
        $_SESSION['mensajeColeccion'] = 'No se pudo añadir la carta. Inténtalo de nuevo.';
    }

    header('Location: index.php');
    exit;
}

function entrarTrade(): void
{
    if (!isset($_SESSION['usuario']['id'])) {
        responder('Debes iniciar sesión para intercambiar cartas.', 401);
    }

    $idUsuario = (int) $_SESSION['usuario']['id'];

    try {
        $cambio = PA_CambiarListoParaNegociar($idUsuario);
        if ($cambio === 0) {
            $_SESSION['usuario']['listos_negociar'] = 1;
        }

        $lista = PA_ObtenerUsuariosParaTrade($idUsuario);
        $_SESSION['lista_usuarios_trade'] = $lista['coleccion'];

        $cartasTrade = [];
        foreach ($lista['coleccion'] as $otroUsuario) {
            $cartasTrade[(int) $otroUsuario['id']] = PA_ObtenerCartasDeUsuario((int) $otroUsuario['id']);
        }
        $_SESSION['cartas_trade'] = $cartasTrade;
        $_SESSION['en_trade'] = true;
    } catch (Throwable $exception) {
        error_log($exception->__toString());
        responder('No se pudo cargar la lista de intercambios. Inténtalo de nuevo.', 500);
    }

    header('Location: mesa.php');
    exit;
}

function salirTrade(): void
{
    if (!isset($_SESSION['usuario']['id'])) {
        responder('Debes iniciar sesión para intercambiar cartas.', 401);
    }

    try {
        PA_NoListoParaNegociar((int) $_SESSION['usuario']['id']);
        $_SESSION['usuario']['listos_negociar'] = 0;
    } catch (Throwable $exception) {
        error_log($exception->__toString());
    }

    unset($_SESSION['lista_usuarios_trade'], $_SESSION['cartas_trade'], $_SESSION['en_trade']);

    header('Location: index.php');
    exit;
}


// permite leer los action q estan en index
$accion = $_GET['accion'];

switch ($accion) {
    case 'login':
        iniciarSesion();
        break;
    case 'registro':
        registrarUsuario();
        break;
    case 'logout':
        cerrarSesion();
        break;
    case 'anadir-carta':
        anadirCarta();
        break;
    case 'entrar-a-trade':
        entrarTrade();
        break;
    case 'salir-trade':
        salirTrade();
        break;
    default:
        responder('Acción no encontrada.', 404);
}

function comprobarSolicitud(){
    $solicitud = PA_ComprobarSolicitud($_SESSION["usuario"]["id"]);
    if($solicitud != null){
        /* contruir el mensaje de vuelta a javascript*/
        $respuesta = [
            "status" => "exito",
            "mensaje" => "servidor PHP: solicitud de negocio ENCONTRADO POR PARTE DEL JUGADOR X",
            "resultado" => 0,
        ];
        echo json_encode($respuesta);
    }
    else {
        $respuesta = [
            "status" => "error",
            "mensaje" => "servidor no encontrado",
            "resultado" => 0,
        ];
        echo json_decode($respuesta);
    }
}