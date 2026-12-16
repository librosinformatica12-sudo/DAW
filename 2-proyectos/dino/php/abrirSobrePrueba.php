<?php
/* ============================================================
   php/abrirSobrePrueba.php
   Endpoint AJAX del sobre de prueba (4 cartas). Devuelve JSON
   para que el motor SPA pueda detectar éxito, error y espera.
   ============================================================ */

require_once __DIR__ . "/../src/AccesoDatos.php";

header("Content-Type: application/json; charset=utf-8");

function responderSobrePrueba(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!esta_logueado()) {
    responderSobrePrueba(401, ["ok" => false, "error" => "No autorizado"]);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responderSobrePrueba(405, ["ok" => false, "error" => "Método no permitido"]);
}

$usuario_id    = (int) $_SESSION["usuario_id"];
$espera_prueba = 120; // 2 minutos
$cuantas       = 4;

$usuario = obtenerUsuarioPorId($usuario_id);
$faltan  = segundosRestantes($usuario["carta_prueba"] ?? null, $espera_prueba);

if ($faltan > 0) {
    $respuesta = [
        "ok"      => false,
        "tipo"    => "error",
        "mensaje" => "Aún no puedes abrir el sobre de prueba. Espera a que termine el contador.",
        "espera"  => $faltan,
    ];
    $_SESSION["sobre_flash"] = $respuesta;
    responderSobrePrueba(200, $respuesta);
}

$dinos = dinosauriosAleatorios($cuantas);

if (count($dinos) < $cuantas) {
    $respuesta = [
        "ok"      => false,
        "tipo"    => "error",
        "mensaje" => "No hay dinosaurios suficientes en el catálogo.",
        "espera"  => 0,
    ];
    $_SESSION["sobre_flash"] = $respuesta;
    responderSobrePrueba(200, $respuesta);
}

foreach ($dinos as $d) {
    anadirCarta($usuario_id, (int) $d["id"]);
}
marcarCartaPrueba($usuario_id);

$respuesta = [
    "ok"      => true,
    "tipo"    => "ok",
    "mensaje" => "¡Has conseguido " . count($dinos) . " cartas de prueba!",
    "cartas"  => $dinos,
    "espera"  => $espera_prueba,
];
$_SESSION["sobre_flash"] = $respuesta;
responderSobrePrueba(200, $respuesta);
