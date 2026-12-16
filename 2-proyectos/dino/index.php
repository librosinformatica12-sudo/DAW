<?php
require_once __DIR__ . "/src/AccesoDatos.php";

// --- SI NO ESTÁ LOGUEADO: MOSTRAMOS EL PORTAL DE ENTRADA (LOGIN/REGISTRO) ---
if (!esta_logueado()) {
    $pestana = "login";
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>DinoCards - Portal del Coleccionista</title>
        <link rel="icon" href="img/img-sobres/sobre2.png">
        <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
        <link rel="stylesheet" href="styles/comun.css">
        <link rel="stylesheet" href="styles/paginas.css">
        <script src="script/script.js" defer></script>
    </head>
    <body>
        <header class="topbar">
            <a class="logo" href="index.php">
                <span class="logo-mark"><i class="bx bx-id-card"></i></span>
                <span class="logo-texto"><strong>DinoCards</strong><small>Club de coleccionistas</small></span>
            </a>
            <div class="topbar-der"><span>Portal del Coleccionista</span><i class="bx bx-collection"></i></div>
        </header>

        <main class="pagina">
            <section class="hero">
                <h2 id="hero-title">Bienvenido al <span>Portal del Coleccionista</span></h2>
                <p>Reclama una carta nueva cada día, consulta tu colección y descubre las estadísticas...</p>
            </section>

            <div class="container" id="contenedor-pestanas">
                <button class="btn activa" type="button" onclick="mostrarPestana('login')">Iniciar sesión</button>
                <button class="btn" type="button" onclick="mostrarPestana('registro')">Registrarse</button>

                <!-- LOGIN -->
                <form id="form-login" class="form-ajax" method="POST" action="php/login.php">
                    <h2>Iniciar sesión</h2>
                    <input type="hidden" name="accion" value="login">
                    <div class="campo icono">
                        <i class="bx bx-user"></i>
                        <input type="text" name="usuario" placeholder="Usuario o correo" required>
                    </div>
                    <div class="campo icono">
                        <i class="bx bx-lock-alt"></i>
                        <input type="password" name="contrasena" placeholder="Contraseña" required>
                    </div>
                    <button type="submit" class="enviar">Iniciar sesión</button>
                    <div class="aviso ok" id="aviso-login" style="display: none;"></div>
                </form>

                <!-- REGISTRO -->
                <form id="form-registro" class="form-ajax oculto" method="POST" action="php/registro.php">
                    <h2>Crear cuenta</h2>
                    <input type="hidden" name="accion" value="registro">
                    <div class="campo"><label>Usuario</label><input type="text" name="usuario" required></div>
                    <div class="campo"><label>Correo</label><input type="email" name="email" required></div>
                    <div class="campo"><label>Contraseña</label><input type="password" name="contrasena" required></div>
                    <div class="campo"><label>Repite contraseña</label><input type="password" name="confirma" required></div>
                    <button type="submit" class="enviar">Crear cuenta</button>
                    <div class="aviso ok" id="aviso-registro" style="display: none;"></div>
                </form>
            </div>
        </main>
    </body>
    </html>
    <?php
    exit; // Detenemos la ejecución aquí
}
?>

<!-- --- SI SÍ ESTÁ LOGUEADO: MOSTRAMOS LA SPA --- -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DinoCards - Panel</title>
    <link rel="icon" href="img/img-sobres/sobre2.png">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles/comun.css">
    <link rel="stylesheet" href="styles/paginas.css">
</head>
<body>

    <!-- Menú fijo -->
    <?php require "menu.php"; ?>

    <!-- EL HUECO MÁGICO: Aquí se inyectan los fragmentos -->
    <main id="app">
        <p style="text-align:center; padding: 2rem;">Cargando DinoCards...</p>
    </main>

    <!-- Cargamos el motor SPA -->
    <script src="script/script.js"></script>
    
    <script>
        // Al entrar, cargamos la página indicada en la URL (o el inicio)
        document.addEventListener("DOMContentLoaded", () => {
            const params = new URLSearchParams(window.location.search);
            cargarPagina(params.get("page") || "coleccion", false);
        });
    </script>
</body>
</html>