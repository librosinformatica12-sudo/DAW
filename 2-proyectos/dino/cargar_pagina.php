<?php
require_once __DIR__ . "/src/AccesoDatos.php";

// Si no hay sesión, no devolvemos nada
if (!esta_logueado()) {
    http_response_code(401);
    echo "<p>No autorizado.</p>";
    exit;
}

$pagina = $_GET['page'] ?? 'inicio';

// Lista blanca de páginas permitidas
$permitidas = ['inicio', 'coleccion', 'dinopedia', 'perfil', 'intercambio'];

if (in_array($pagina, $permitidas)) {
    require __DIR__ . "/" . $pagina . ".php";
} else {
    http_response_code(404);
    echo "<p>Página no encontrada.</p>";
}
?>