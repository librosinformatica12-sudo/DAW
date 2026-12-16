<?php
session_start();

$usuarioActual = $_SESSION['usuario'] ?? null;
if (!is_array($usuarioActual)) {
	header('Location: index.php');
	exit;
}

if (empty($_SESSION['en_trade'])) {
	header('Location: backend.php?accion=entrar-a-trade');
	exit;
}

$listaUsuariosTrade = $_SESSION['lista_usuarios_trade'] ?? [];
$listaUsuariosTrade = is_array($listaUsuariosTrade) ? $listaUsuariosTrade : [];
$cartasTrade = $_SESSION['cartas_trade'] ?? [];
$cartasTrade = is_array($cartasTrade) ? $cartasTrade : [];
$coleccionActual = $_SESSION['coleccion'] ?? [];
$coleccionActual = is_array($coleccionActual) ? $coleccionActual : [];

$opcionesJson = static fn($valor): string => htmlspecialchars(
	json_encode($valor, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?: '[]',
	ENT_QUOTES,
	'UTF-8'
);

$nombreUsuario = htmlspecialchars((string) ($usuarioActual['username'] ?? 'Explorador'), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="theme-color" content="#123b2d">
	<meta name="description" content="Mesa de intercambio de cartas de DinoCards.">
	<title>DinoCards | Mesa de intercambio</title>
	<link rel="stylesheet" href="styles/estilos.css">
	<script src="js/mesa.js" defer></script>
</head>
<body>
	<div class="site-shell">
		<header class="site-header">
			<a class="brand" href="index.php">
				<span class="brand-mark">D</span>
				<span class="brand-name">Dino<span>Cards</span></span>
			</a>
			<p class="header-note"><span class="status-dot"></span>ARCHIVO DE EXPEDICIÓN <span>·</span> MESA 01</p>
		</header>

		<main class="app-main">
			<section class="trading-view" id="trading-view"
					data-usuarios="<?= $opcionesJson($listaUsuariosTrade) ?>"
					data-cartas="<?= $opcionesJson($cartasTrade) ?>"
					data-coleccion="<?= $opcionesJson($coleccionActual) ?>">
				<header class="collection-heading">
					<div>
						<p class="eyebrow"><span class="eyebrow-line"></span>ARCHIVO DE EXPEDICIÓN · 02 / TRADING</p>
						<h1>Mercado de <span>cartas</span></h1>
					</div>
					<div class="explorer-account">
						<form action="backend.php?accion=salir-trade" method="POST">
							<button class="logout-button" type="submit">Volver a mi colección</button>
						</form>
						<p class="explorer-tag"><span class="status-dot"></span><span><?= $nombreUsuario ?></span></p>
					</div>
				</header>

				<div id="collection-trading-view" class="trading-layout">
					<div id="users-trading-view" class="users-trading-view">
						<div class="sidebar-heading">
							<h2>Usuarios listos para negociar</h2>
							<span class="collection-count" id="usuarios-trade-count"><?= str_pad((string) count($listaUsuariosTrade), 2, '0', STR_PAD_LEFT) ?></span>
						</div>
						<div id="lista-usuarios-trade" class="trade-user-list">
							<p class="empty-species">Cargando exploradores...</p>
						</div>
					</div>

					<aside class="collection-sidebar">
						<div class="sidebar-heading">
							<h2>Tu colección</h2>
							<span class="collection-count" id="coleccion-trade-count">00</span>
						</div>
						<nav class="species-list" id="species-list-trade">
							<p class="empty-species">No hay cartas en tu colección.</p>
						</nav>
					</aside>
				</div>

				<div id="central-trading-view">
					<p class="stage-label"><span class="status-dot"></span>MESA DE INTERCAMBIO <span id="trade-status">Selecciona un explorador</span></p>
					<div id="mesa-trading">
						<div id="remoto-mesa-trading" class="trade-mesa">
							<p class="empty-species">Selecciona un explorador para ver sus cartas.</p>
						</div>
						<div class="trade-exchange-mark" aria-hidden="true">⇄</div>
						<div id="local-mesa-trading" class="trade-mesa">
							<p class="empty-species">Tus cartas aparecerán aquí.</p>
						</div>
					</div>
					<div id="control-trading">
						<a id="btn-abrir-intercambio" class="submit-button" href="intercambiar.php">Abrir mesa de intercambio <span class="button-arrow">↗</span></a>
						<p id="trade-feedback" class="obtain-feedback"></p>
					</div>
				</div>

				<div id="chat-trading-view">
					<p class="eyebrow">REGISTRO DE EXPEDICIÓN</p>
					<p class="empty-species">Elige a otro explorador y abre la mesa para proponer un intercambio justo.</p>
				</div>
			</section>
		</main>

		<footer class="site-footer">
			<span>DINOCARDS <span class="footer-divider">/</span> ARCHIVO DE ESPECIES</span>
			<span>EL JURÁSICO NUNCA TERMINÓ</span>
		</footer>
	</div>
</body>
</html>
