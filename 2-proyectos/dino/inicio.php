<?php
/* ============================================================
   inicio.php - FRAGMENTO
   ============================================================ */

require_once __DIR__ . "/src/AccesoDatos.php";
pedir_login();

$usuario_id = (int) $_SESSION["usuario_id"];

$mensaje = ""; $carta_nueva = null; $cartas_prueba = [];
if (isset($_SESSION["sobre_flash"])) {
    $flash = $_SESSION["sobre_flash"];
    unset($_SESSION["sobre_flash"]);
    $mensaje       = $flash["mensaje"] ?? "";
    $carta_nueva   = $flash["carta"]   ?? null;
    $cartas_prueba = $flash["cartas"]  ?? [];
}

$usuario = obtenerUsuarioPorId($usuario_id);
if (!$usuario) { echo "<p>Usuario no encontrado.</p>"; return; }

$espera_dia    = 24 * 60 * 60;
$faltan_dia    = segundosRestantes($usuario["ultima_obtencion"] ?? null, $espera_dia);
$ya_cogida_hoy = ($faltan_dia > 0);

$espera_prueba = 120;
$faltan_prueba = segundosRestantes($usuario["carta_prueba"] ?? null, $espera_prueba);
$prueba_listo  = ($faltan_prueba === 0);

$resumen        = resumenColeccion($usuario_id);
$total_cartas   = $resumen["cartas"];
$total_especies = $resumen["especies"];
$total_catalogo = contarDinosaurios();
$porcentaje     = $total_catalogo > 0 ? round($total_especies / $total_catalogo * 100) : 0;

$nombre = $usuario["username"] ?? "Coleccionista";
$inicial = strtoupper(mb_substr($nombre, 0, 1, "UTF-8"));
if ($inicial === "") $inicial = "?";

$dias_semana = ["Domingo", "Lunes", "Martes", "Miércoles", "Jueves", "Viernes", "Sábado"];
$meses = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];
$diaSemana = $dias_semana[(int) date("w")];
$mesActual = $meses[(int) date("n") - 1];
?>

<!-- AQUÍ EMPIEZA EL HTML DEL FRAGMENTO (sin <html> ni <body>) -->

<div class="panel-inicio">
<header class="panel-hero">
    <p class="avatar-hero" aria-hidden="true"><?= escapar($inicial) ?></p>
    <div class="panel-hero-texto">
        <h2>Hola, <span><?= escapar($nombre) ?></span></h2>
        <p>Abre tu sobre del día y sigue completando tu colección de dinosaurios.</p>
    </div>
    <time class="panel-fecha" datetime="<?= escapar(date("Y-m-d")) ?>">
        <small><?= escapar($diaSemana) ?></small>
        <b><?= escapar(date("j")) ?></b>
        <span><?= escapar($mesActual) ?> <?= escapar(date("Y")) ?></span>
    </time>
</header>

<?php if ($mensaje !== ""): ?>
    <p class="aviso ok"><?= escapar($mensaje) ?></p>
<?php endif; ?>

<div class="sobres-fila">
    <!-- Sobre del día -->
    <div class="tarjeta sobre-card">
        <figure class="sobre-card-figura">
            <img src="img/img-sobres/sobre.png" alt="Sobre del día">
        </figure>
        <div class="sobre-card-texto">
            <h2>Sobre del día</h2>
            <p>Consigue un dinosaurio nuevo gratis. Se puede abrir cada 24 horas.</p>
            <!-- ¡OJO A LA CLASE form-sobre! -->
            <form class="form-sobre form-ajax" action="php/cartaDiaria.php">
                <button type="submit" class="boton" <?= $ya_cogida_hoy ? "disabled" : "" ?>>
                    <?= $ya_cogida_hoy ? "Sobre en espera" : "Abrir sobre del día" ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Sobre de prueba -->
    <div class="tarjeta sobre-card">
        <figure class="sobre-card-figura">
            <img src="img/img-sobres/sobre2.png" alt="Sobre de prueba">
        </figure>
        <div class="sobre-card-texto">
            <h2>Sobre de prueba</h2>
            <p>Consigue 4 cartas de golpe. Debes esperar 2 minutos entre aperturas.</p>
            <!-- ¡OJO A LA CLASE form-sobre! -->
            <form class="form-sobre form-ajax" action="php/abrirSobrePrueba.php">
                <button type="submit" class="boton secundario" <?= $prueba_listo ? "" : "disabled" ?>>
                    <?= $prueba_listo ? "Abrir sobre de prueba" : "En espera" ?>
                </button>
            </form>
        </div>
    </div>
</div>

<?php if ($carta_nueva): ?>
    <div class="tarjeta">
        <h2>Tu carta de hoy</h2>
        <ul class="cartas-grid">
            <li class="carta-mini">
                <span class="retrato">
                    <?php $img_path = !empty($carta_nueva["image_url"]) ? "img/img-cartas/" . $carta_nueva["image_url"] : ""; ?>
                    <?php if ($img_path !== ""): ?>
                        <img src="<?= escapar($img_path) ?>" alt="<?= escapar($carta_nueva["nombre"]) ?>">
                    <?php else: ?>
                        <i class="bx bx-dna"></i>
                    <?php endif; ?>
                </span>
                <h3><?= escapar($carta_nueva["nombre"]) ?></h3>
                <p class="apodo">«<?= escapar($carta_nueva["especie"]) ?>»</p>
            </li>
        </ul>
    </div>
<?php endif; ?>

<?php if (count($cartas_prueba) > 0): ?>
    <div class="tarjeta">
        <h2>Cartas de prueba</h2>
        <ul class="cartas-grid">
            <?php foreach ($cartas_prueba as $d): ?>
                <li class="carta-mini">
                    <h3><?= escapar($d["nombre"]) ?></h3>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="tarjeta">
    <h2>Tu colección</h2>
    <ul class="resumen">
        <li><b><?= $total_cartas ?></b>cartas guardadas</li>
        <li><b><?= $total_especies ?></b>especies distintas</li>
        <li><b><?= $porcentaje ?>%</b>del catálogo (<?= $total_catalogo ?>)</li>
    </ul>
</div>
</div>