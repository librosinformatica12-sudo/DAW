<?php
/* ============================================================
   php/cartaDiaria.php
   Endpoint AJAX del sobre del día. Devuelve siempre JSON para
   que el motor SPA pueda detectar éxito, error y espera.
   ============================================================ */

require_once __DIR__ . "/../src/AccesoDatos.php";

header("Content-Type: application/json; charset=utf-8");

function responderSobre(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!esta_logueado()) {
    responderSobre(401, ["ok" => false, "error" => "No autorizado"]);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responderSobre(405, ["ok" => false, "error" => "Método no permitido"]);
}

$usuario_id = (int) $_SESSION["usuario_id"];
$espera_dia = 24 * 60 * 60;

$usuario = obtenerUsuarioPorId($usuario_id);
$faltan  = segundosRestantes($usuario["ultima_obtencion"] ?? null, $espera_dia);

if ($faltan > 0) {
    $respuesta = [
        "ok"      => false,
        "tipo"    => "error",
        "mensaje" => "Ya has abierto tu sobre del día. Vuelve en unas horas.",
        "espera"  => $faltan,
    ];
    $_SESSION["sobre_flash"] = $respuesta;
    responderSobre(200, $respuesta);
}

$azar = dinosaurioAleatorio();

if (!$azar) {
    $respuesta = [
        "ok"      => false,
        "tipo"    => "error",
        "mensaje" => "No hay dinosaurios disponibles.",
        "espera"  => 0,
    ];
    $_SESSION["sobre_flash"] = $respuesta;
    responderSobre(200, $respuesta);
}

anadirCarta($usuario_id, (int) $azar["id"]);
marcarUltimaObtencion($usuario_id);

$respuesta = [
    "ok"      => true,
    "tipo"    => "ok",
    "mensaje" => "¡Has conseguido una carta nueva!",
    "carta"   => $azar,
    "espera"  => $espera_dia,
];
$_SESSION["sobre_flash"] = $respuesta;
responderSobre(200, $respuesta);
