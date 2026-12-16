<?php
/* ============================================================
   coleccion_v2.php - FRAGMENTO (versión de prueba)
   ------------------------------------------------------------
   Igual que coleccion.php, pero SIN SQL: los datos se piden a
   las funciones de src/ (capa de datos).
   ============================================================ */

require_once __DIR__ . "/src/AccesoDatos.php";
pedir_login();

$usuario_id = (int) $_SESSION["usuario_id"];

// Todos los datos salen de la capa de servicios (src/):
$ids      = obtenerIdsColeccion($usuario_id);
$agrupado = agruparColeccion($ids);
$copias   = $agrupado["conteo"];
$orden    = $agrupado["orden"];
$dinos    = dinosauriosPorIds($orden);

$progreso       = calcularProgreso(count($orden), contarDinosaurios());
$total_catalogo = $progreso["total"];
$total_especies = $progreso["especies"];
$porcentaje     = $progreso["porcentaje"];
?>

<!-- AQUÍ EMPIEZA EL HTML DEL FRAGMENTO (sin <html> ni <body>) -->

<div class="tarjeta panel-oscuro">
    <h1>Mi colección</h1>
    <p>Tienes <b><?= $total_especies ?></b> de <b><?= $total_catalogo ?></b> especies (<?= $porcentaje ?>%).</p>

    <?php if ($total_especies === 0): ?>
        <p class="aviso error">Todavía no tienes ninguna carta. Abre tu sobre del día para empezar.</p>
    <?php else: ?>
        <div class="campo">
            <input type="text" id="buscador" oninput="filtrarColeccion()" placeholder="Escribe un dinosaurio...">
        </div>

        <div class="coleccion-scroll">
            <ul class="cartas-grid">
                <?php foreach ($orden as $id): ?>
                    <?php if (!isset($dinos[$id])) { continue; } $d = $dinos[$id]; $imgPath = !empty($d["image_url"]) ? "img/img-cartas/" . $d["image_url"] : ""; ?>
                    <li class="carta-mini" data-buscar="<?= escapar(strtolower($d["especie"] . " " . $d["nombre"])) ?>">
                        <?php if ($copias[$id] > 1): ?>
                            <span class="badge">x<?= $copias[$id] ?></span>
                        <?php endif; ?>
                        <span class="retrato">
                            <?php if ($imgPath !== ""): ?>
                                <img class="fondo" src="<?= escapar($imgPath) ?>" alt="" aria-hidden="true" loading="lazy" decoding="async" onerror="this.style.display='none'">
                                <img src="<?= escapar($imgPath) ?>" alt="<?= escapar($d["nombre"]) ?>" loading="lazy" decoding="async" onerror="this.style.display='none'">
                            <?php else: ?>
                                <i class="bx bx-dna" aria-hidden="true"></i>
                            <?php endif; ?>
                        </span>
                        <h3><?= escapar($d["nombre"]) ?></h3>
                        <p class="apodo">«<?= escapar($d["especie"]) ?>»</p>
                        <div class="mini-stats">
                            <span><b><?= escapar($d["hp"]) ?></b><small>HP</small></span>
                            <span><b><?= escapar($d["ataque"]) ?></b><small>ATQ</small></span>
                            <span><b><?= escapar($d["defensa"]) ?></b><small>DEF</small></span>
                            <span><b><?= escapar($d["agilidad"]) ?></b><small>AGI</small></span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>
