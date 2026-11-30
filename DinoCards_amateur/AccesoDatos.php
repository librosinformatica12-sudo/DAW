<?php

$host = '127.0.0.1';
$port = 3306;
$database = 'dinocards';
$username = 'oscar';
$password = '1234';

mysqli_report(MYSQLI_REPORT_OFF);
$connection = @new mysqli($host, $username, $password, $database, $port);

function falloAccesoDatos(string $detalle): void
{
    error_log($detalle);
    responder('No se pudo completar la operación. Inténtalo de nuevo.', 500);
}

function PA_Registrar(string $nick, string $email, string $contrasena)
{
    global $connection;

    if ($connection->connect_errno) {
        falloAccesoDatos('Error de conexión: ' . $connection->connect_error);
    }

    $sql = 'CALL Registro(?, ?, ?, @resultado)';
    $stmt = $connection->prepare($sql);

    if (!$stmt) {
        falloAccesoDatos('Error al preparar el procedimiento: ' . $connection->error);
    }
    $contrasenaHash = password_hash($contrasena, PASSWORD_DEFAULT);
    $stmt->bind_param('sss', $nick, $email, $contrasenaHash);

    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        falloAccesoDatos('Error al ejecutar el procedimiento: ' . $error);
    }

    while ($stmt->more_results()) {
        $stmt->next_result();
    }

    $stmt->close();

    $resultado = $connection->query('SELECT @resultado AS resultado');

    if (!$resultado) {
        falloAccesoDatos('Error al recuperar el parámetro OUT: ' . $connection->error);
    }

    $fila = $resultado->fetch_assoc();
    $resultado->free();

    return $fila['resultado'];
}

function verificarContrasena(string $contrasena, string $hash): bool
{
    if ($hash === '') {
        return false;
    }

    if (password_verify($contrasena, $hash)) {
        return true;
    }

    return hash_equals($hash, md5($contrasena));
}

function PA_Login(string $email, string $contrasena): array
{
    global $connection;

    if ($connection->connect_errno) {
        falloAccesoDatos('Error de conexión: ' . $connection->connect_error);
    }

    $email = trim($email);
    if ($email === '') {
        return ['resultado' => -1, 'usuario' => null];
    }
    if ($contrasena === '') {
        return ['resultado' => -2, 'usuario' => null];
    }

    $sql = 'SELECT * FROM usuarios WHERE email = ? OR username = ? LIMIT 1';
    $stmt = $connection->prepare($sql);

    if (!$stmt) {
        falloAccesoDatos('Error al preparar la consulta: ' . $connection->error);
    }

    $stmt->bind_param('ss', $email, $email);

    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        falloAccesoDatos('Error al ejecutar la consulta: ' . $error);
    }

    $resultadoUsuario = $stmt->get_result();
    $usuario = $resultadoUsuario ? $resultadoUsuario->fetch_assoc() : null;
    if ($resultadoUsuario) {
        $resultadoUsuario->free();
    }
    $stmt->close();

    if (!is_array($usuario)) {
        return ['resultado' => -3, 'usuario' => null];
    }

    if (!verificarContrasena($contrasena, (string) ($usuario['password_hash'] ?? ''))) {
        return ['resultado' => -3, 'usuario' => null];
    }

    return ['resultado' => 0, 'usuario' => $usuario];
}

/** @return array{resultado: int, coleccion: list<array<string, mixed>>} */
function PA_ObtenerColeccion(int $idUsuario): array
{
    global $connection;

    if ($connection->connect_errno) {
        falloAccesoDatos('Error de conexión: ' . $connection->connect_error);
    }

    $sql = 'CALL ObtenerColeccion(?, @resultado)';
    $stmt = $connection->prepare($sql);

    if (!$stmt) {
        falloAccesoDatos('Error al preparar el procedimiento: ' . $connection->error);
    }

    $stmt->bind_param('i', $idUsuario);

    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        falloAccesoDatos('Error al ejecutar el procedimiento: ' . $error);
    }

    $coleccion = [];
    if ($stmt->field_count > 0) {
        $resultadoColeccion = $stmt->get_result();
        if ($resultadoColeccion) {
            while ($fila = $resultadoColeccion->fetch_assoc()) {
                $fila['id'] = (int) $fila['id'];
                $coleccion[] = $fila;
            }
            $resultadoColeccion->free();
        }
    }

    while ($stmt->more_results()) {
        if (!$stmt->next_result()) {
            break;
        }

        if ($stmt->field_count > 0) {
            $resultadoAdicional = $stmt->get_result();
            if ($resultadoAdicional) {
                $resultadoAdicional->free();
            }
        }
    }

    $stmt->close();

    $resultado = $connection->query('SELECT @resultado AS resultado');

    if (!$resultado) {
        falloAccesoDatos('Error al recuperar el parámetro OUT: ' . $connection->error);
    }

    $fila = $resultado->fetch_assoc();
    $resultado->free();

    return [
        'resultado' => (int) $fila['resultado'],
        'coleccion' => $coleccion,
    ];
}

function PA_ObtenerUsuariosParaTrade(int $idUsuario = 0): array
{
    global $connection;

    if ($connection->connect_errno) {
        falloAccesoDatos('Error de conexión: ' . $connection->connect_error);
    }

    $sql = 'CALL SetUserListReadyTrading()';
    $stmt = $connection->prepare($sql);

    if (!$stmt) {
        falloAccesoDatos('Error al preparar el procedimiento: ' . $connection->error);
    }

    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        falloAccesoDatos('Error al ejecutar el procedimiento: ' . $error);
    }

    $usuarios = [];
    if ($stmt->field_count > 0) {
        $resultadoUsuarios = $stmt->get_result();
        if ($resultadoUsuarios) {
            while ($fila = $resultadoUsuarios->fetch_assoc()) {
                $id = (int) $fila['id'];
                if ($id === $idUsuario) {
                    continue;
                }
                $usuarios[] = [
                    'id' => $id,
                    'username' => (string) $fila['username'],
                ];
            }
            $resultadoUsuarios->free();
        }
    }

    while ($stmt->more_results()) {
        if (!$stmt->next_result()) {
            break;
        }
        if ($stmt->field_count > 0) {
            $resultadoAdicional = $stmt->get_result();
            if ($resultadoAdicional) {
                $resultadoAdicional->free();
            }
        }
    }

    $stmt->close();

    return [
        'resultado' => 0,
        'coleccion' => $usuarios,
    ];
}

/** @return list<array<string, mixed>> */
function PA_ObtenerCartasDeUsuario(int $idUsuario): array
{
    global $connection;

    if ($connection->connect_errno) {
        falloAccesoDatos('Error de conexión: ' . $connection->connect_error);
    }

    $sql = 'SELECT c.id, c.id AS coleccion_id, d.nombre, d.especie, d.periodo, d.image_url,
                   d.altura, d.largo, d.peso, d.hp, d.vigor, d.ataque, d.defensa, d.agilidad
            FROM colecciones c
            INNER JOIN dinosaurios d ON d.id = c.dinosaurio_id
            WHERE c.usuario_id = ?
            ORDER BY c.id';
    $stmt = $connection->prepare($sql);

    if (!$stmt) {
        falloAccesoDatos('Error al preparar la consulta: ' . $connection->error);
    }

    $stmt->bind_param('i', $idUsuario);

    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        falloAccesoDatos('Error al ejecutar la consulta: ' . $error);
    }

    $cartas = [];
    $resultado = $stmt->get_result();
    if ($resultado) {
        while ($fila = $resultado->fetch_assoc()) {
            $fila['id'] = (int) $fila['id'];
            $fila['coleccion_id'] = (int) $fila['coleccion_id'];
            $cartas[] = $fila;
        }
        $resultado->free();
    }
    $stmt->close();

    return $cartas;
}

function PA_AñadirNuevaCartaAColeccion(int $idUsuario): int
{
    global $connection;

    if ($connection->connect_errno) {
        falloAccesoDatos('Error de conexión: ' . $connection->connect_error);
    }

    $sql = 'CALL `AñadirNuevaCartaAColeccion`(?, @resultado)';
    $stmt = $connection->prepare($sql);

    if (!$stmt) {
        falloAccesoDatos('Error al preparar el procedimiento: ' . $connection->error);
    }

    $stmt->bind_param('i', $idUsuario);

    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        falloAccesoDatos('Error al ejecutar el procedimiento: ' . $error);
    }

    while ($stmt->more_results()) {
        if (!$stmt->next_result()) {
            break;
        }

        if ($stmt->field_count > 0) {
            $resultadoAdicional = $stmt->get_result();
            if ($resultadoAdicional) {
                $resultadoAdicional->free();
            }
        }
    }

    $stmt->close();

    $resultado = $connection->query('SELECT @resultado AS resultado');
    if (!$resultado) {
        falloAccesoDatos('Error al recuperar el parámetro OUT: ' . $connection->error);
    }

    $fila = $resultado->fetch_assoc();
    $resultado->free();

    return (int) $fila['resultado'];
}

function PA_CambiarListoParaNegociar(int $idUsuario): int
{
    return PA_CambiarEstadoNegociacion('SetListoParaNegociar', $idUsuario);
}

function PA_NoListoParaNegociar(int $idUsuario): int
{
    return PA_CambiarEstadoNegociacion('NOSetListoParaNegociar', $idUsuario);
}

function PA_CambiarEstadoNegociacion(string $procedimiento, int $idUsuario): int
{
    global $connection;

    if ($connection->connect_errno) {
        falloAccesoDatos('Error de conexión: ' . $connection->connect_error);
    }

    $procedimientosPermitidos = ['SetListoParaNegociar', 'NOSetListoParaNegociar'];
    if (!in_array($procedimiento, $procedimientosPermitidos, true)) {
        falloAccesoDatos('Procedimiento de negociación no permitido.');
    }

    $sql = 'CALL `' . $procedimiento . '`(?, @resultado)';
    $stmt = $connection->prepare($sql);

    if (!$stmt) {
        falloAccesoDatos('Error al preparar el procedimiento: ' . $connection->error);
    }

    $stmt->bind_param('i', $idUsuario);

    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        falloAccesoDatos('Error al ejecutar el procedimiento: ' . $error);
    }

    while ($stmt->more_results()) {
        if (!$stmt->next_result()) {
            break;
        }

        if ($stmt->field_count > 0) {
            $resultadoAdicional = $stmt->get_result();
            if ($resultadoAdicional) {
                $resultadoAdicional->free();
            }
        }
    }

    $stmt->close();

    $resultado = $connection->query('SELECT @resultado AS resultado');
    if (!$resultado) {
        falloAccesoDatos('Error al recuperar el parámetro OUT: ' . $connection->error);
    }

    $fila = $resultado->fetch_assoc();
    $resultado->free();

    return (int) $fila['resultado'];
}

