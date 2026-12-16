<?php
if (session_status() === PHP_SESSION_NONE) session_start();

$menu_usuario_id = (int) ($_SESSION["usuario_id"] ?? 0);
$menu_ultima     = null;
if (isset($conexion) && $conexion && $menu_usuario_id > 0) {
    $menu_consulta = $conexion->prepare("SELECT ultima_obtencion FROM usuarios WHERE id = ?");
    if ($menu_consulta) {
        $menu_consulta->bind_param("i", $menu_usuario_id);
        $menu_consulta->execute();
        $menu_fila = $menu_consulta->get_result()->fetch_assoc();
        $menu_consulta->close();
        if ($menu_fila) $menu_ultima = $menu_fila["ultima_obtencion"];
    }
}
$menu_obtenida_hoy = ($menu_ultima !== null && substr($menu_ultima, 0, 10) === date("Y-m-d"));

$menu_enlaces = [
    ["inicio",    "bx-home",       "Inicio"],
    ["coleccion", "bx-collection", "Mi colección"],
    ["dinopedia", "bx-book-open",  "DinoPedia"],
    ["perfil",    "bx-user",       "Mi perfil"],
    ["intercambio", "bx-transfer", "Intercambio"],
];
?>
<header class="topbar">
    <a class="logo" href="?page=inicio" data-page="inicio">
        <span class="logo-mark"><i class="bx bx-id-card"></i></span>
        <span class="logo-texto">
            <strong>DinoCards</strong>
            <small>Club de coleccionistas</small>
        </span>
    </a>

    <nav class="nav">
        <?php foreach ($menu_enlaces as [$page, $icono, $texto]): ?>
            <a href="?page=<?= $page ?>" data-page="<?= $page ?>" class="nav-link">
                <i class="bx <?= $icono ?>"></i><span><?= $texto ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="topbar-fin">
        <a class="carta-badge" href="?page=inicio" data-page="inicio">
            <i class="bx bx-envelope-open"></i>
            <span class="carta-badge-txt"><small>Carta diaria</small></span>
        </a>
        <a class="nav-link salir" href="php/cerrar.php"><i class="bx bx-log-out"></i><span>Salir</span></a>
    </div>
</header>