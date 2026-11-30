?<?php
/* ============================================================
   intercambio.php - FRAGMENTO
   ------------------------------------------------------------
   Panel de intercambio: colección propia + panel de oferta + chat.
   ============================================================ */

require_once __DIR__ . "/src/AccesoDatos.php";
pedir_login();

$usuario_id = (int) $_SESSION["usuario_id"];

// 1) Traigo los ids de los dinosaurios que tengo (puede haber repetidos)
$ids = [];
$consulta = $conexion->prepare("SELECT dinosaurio_id FROM colecciones WHERE usuario_id = ?");
$consulta->bind_param("i", $usuario_id);
$consulta->execute();
$resultado = $consulta->get_result();
while ($fila = $resultado->fetch_assoc()) {
    $ids[] = (int) $fila["dinosaurio_id"];
}
$consulta->close();

// 2) Cuento cuantas copias tengo de cada dinosaurio
$copias = [];
$orden  = [];
foreach ($ids as $id) {
    if (!isset($copias[$id])) {
        $copias[$id] = 0;
        $orden[] = $id;
    }
    $copias[$id]++;
}

// 3) Traigo los datos de esos dinosaurios
$dinos = [];
if (count($orden) > 0) {
    $lista = implode(",", $orden); // son numeros, no hay peligro
    $res = $conexion->query("SELECT * FROM dinosaurios WHERE id IN ($lista)");
    while ($d = $res->fetch_assoc()) {
        $dinos[(int) $d["id"]] = $d;
    }
}

// 4) Calculo el progreso
$total_catalogo = (int) $conexion->query("SELECT COUNT(*) AS total FROM dinosaurios")->fetch_assoc()["total"];
$total_especies = count($orden);
$porcentaje     = $total_catalogo > 0 ? round($total_especies / $total_catalogo * 100) : 0;

$usuarioSesion = $_SESSION["usuario"] ?? null;
$nombre = "Coleccionista";
if (is_array($usuarioSesion)) {
    $nombre = (string) ($usuarioSesion["username"] ?? $usuarioSesion["nombre"] ?? $nombre);
} elseif (is_string($usuarioSesion) && $usuarioSesion !== "") {
    $nombre = $usuarioSesion;
}
?>

<!-- AQUÍ EMPIEZA EL HTML DEL FRAGMENTO (sin <html> ni <body>) -->

<div class="panel-inicio">
    <div class="main-container">
        <div class="tarjeta tarjeta-coleccion">
            <h1>Mi colección</h1>
            <p>Tienes <b><?= $total_especies ?></b> de <b><?= $total_catalogo ?></b> especies (<?= $porcentaje ?>%).</p>

            <?php if ($total_especies === 0): ?>
                <p class="aviso error">Todavía no tienes ninguna carta. Abre tu sobre del día para empezar.</p>
            <?php else: ?>
                <div class="campo">
                    <input type="text" id="buscador" oninput="filtrarColeccion()" placeholder="Escribe un dinosaurio...">
                </div>

                <div class="coleccion-scroll">
                    <ul class="cartas-grid" id="cartas-grid">
                        <?php foreach ($orden as $id): ?>
                            <?php if (!isset($dinos[$id])) { continue; } $d = $dinos[$id]; ?>
                            <li class="carta-mini" data-trade-card role="button" tabindex="0"
                                data-buscar="<?= escapar(strtolower($d["especie"] . " " . $d["nombre"])) ?>"
                                data-id="<?= (int) $id ?>"
                                data-nombre="<?= escapar($d["nombre"]) ?>"
                                data-especie="<?= escapar($d["especie"]) ?>"
                                data-imagen="<?= escapar($imgPath) ?>"
                                title="Añadir <?= escapar($d["nombre"]) ?> al intercambio">
                                <?php if ($copias[$id] > 1): ?>
                                    <span class="badge">x<?= $copias[$id] ?></span>
                                <?php endif; ?>
                                <span class="retrato">
                                    <?php $imgPath = !empty($d["image_url"]) ? "img/img-cartas/" . $d["image_url"] : ""; ?>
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

        <div class="tarjeta panel-intercambio">
            <div class="contenedores-usuario">
                <h2>Intercambio</h2>

                <!-- Caja del usuario 1 -->
                <div id="panel-usuario1" class="sub-panel1">
                    <div class="caja-cabecera">
                        <h3><?= escapar($nombre) ?></h3>
                        <span class="contador-cartas" data-count="1">0 cartas</span>
                    </div>
                    <div class="cartas-intercambio" data-cards="1">
                        <p class="panel-vacio">Tus cartas seleccionadas aparecerán aquí.</p>
                    </div>
                    <label class="confirmacion">
                        <input type="checkbox" id="aceptar-usuario1">
                        Aceptar intercambio
                    </label>
                </div>

                <!-- Caja del usuario 2 invitado -->
                <div class="caja-usuario" id="panel-usuario2">
                    <div class="caja-cabecera">
                        <h3>Esperando participante</h3>
                        <span class="contador-cartas" data-count="2">0 cartas</span>
                    </div>
                    <div class="cartas-intercambio" data-cards="2">
                        <p class="panel-vacio">Las cartas del otro usuario aparecerán aquí.</p>
                    </div>
                    <label class="confirmacion">
                        <input type="checkbox" id="aceptar-usuario2">
                        Aceptar intercambio
                    </label>
                </div>

                <div class="estado-intercambio" id="estado-intercambio" role="status" aria-live="polite">
                    <i class="bx bx-info-circle" aria-hidden="true"></i>
                    <span>Selecciona tus cartas para preparar la oferta.</span>
                </div>

                <button type="button" id="confirmar-intercambio" disabled>
                    <i class="bx bx-check-circle">
                        Aceptar y realizar intercambio
                    </i>
                </button>

            </div>
        </div>

        <div class="tarjeta panel-chat">
            <h2>Chat</h2>

            <div class="contenedor-chat">
                <div class="mensajes-chat" id="mensajes-chat">
                    <p class="chat-vacio" id="chat-vacio">Todavía no hay mensajes.</p>
                </div>

                <form class="formulario-chat form-ajax" id="formulario-chat" data-ajax="local">
                    <input
                        type="text"
                        id="mensaje-input"
                        placeholder="Escribe un mensaje..."
                        autocomplete="off"
                        required
                    >
                    <button type="submit">
                        <i class="bx bx-send"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

