/* ============================================================
   MOTOR SPA - DinoCards
   ============================================================ */

let paginaActual = "";
let secuenciaNavegacion = 0;

// ---------- Navegación sin recargar ----------
async function cargarPagina(pagina, empujarHistorial = true) {
    if (paginaActual === pagina) return; // Si ya estamos ahí, no hacemos nada

    const miSecuencia = ++secuenciaNavegacion;
    const contenedor = document.getElementById("app");
    if (!contenedor) return;

    contenedor.innerHTML = '<p style="text-align:center; padding:2rem;">Cargando...</p>';

    try {
        const respuesta = await fetch(`cargar_pagina.php?page=${encodeURIComponent(pagina)}`);
        if (!respuesta.ok) throw new Error("Error al cargar");

        const html = await respuesta.text();
        if (miSecuencia !== secuenciaNavegacion) return; // Descarta respuestas viejas

        contenedor.innerHTML = html;
        paginaActual = pagina;

        if (empujarHistorial) {
            history.pushState({ page: pagina }, "", `?page=${pagina}`);
        }

        asegurarRecursos(pagina);
        engancharFormularios();

        if (pagina === "intercambio") iniciarIntercambio();
    } catch (error) {
        if (miSecuencia !== secuenciaNavegacion) return;
        contenedor.innerHTML = "<p>Error al cargar. Inténtalo de nuevo.</p>";
    }
}

// ---------- Recursos específicos de cada fragmento ----------
function asegurarRecursos(pagina) {
    document.querySelectorAll("link[data-spa-css]").forEach((link) => link.remove());

    let css = null;
    if (pagina === "perfil") css = "styles/perfil.css";
    if (pagina === "intercambio") css = "styles/intercambio.css";

    if (css) {
        const link = document.createElement("link");
        link.rel = "stylesheet";
        link.href = css;
        link.setAttribute("data-spa-css", "1");
        document.head.appendChild(link);
    }
}

// ---------- Clics del menú ----------
document.addEventListener("click", (e) => {
    const enlace = e.target.closest("a[data-page]");
    if (enlace) {
        e.preventDefault(); // Evita que la página se recargue
        cargarPagina(enlace.getAttribute("data-page"));
    }
});

// ---------- Botón "Atrás" del navegador ----------
window.addEventListener("popstate", (e) => {
    const pagina = e.state && e.state.page ? e.state.page : "inicio";
    paginaActual = "";
    cargarPagina(pagina, false);
});

// ---------- Formularios de la página inyectada ----------
function engancharFormularios() {
    // Sobres del día y de prueba (inicio.php)
    document.querySelectorAll(".form-sobre").forEach((form) => {
        if (form.dataset.ajaxHook) return;
        form.dataset.ajaxHook = "1";

        form.addEventListener("submit", async (e) => {
            e.preventDefault();

            const boton = form.querySelector("button");
            const textoOriginal = boton.textContent;
            boton.disabled = true;
            boton.textContent = "Abriendo...";

            try {
                const res = await fetch(form.getAttribute("action"), {
                    method: "POST",
                    body: new FormData(form)
                });
                if (!res.ok) throw new Error("Error al abrir el sobre");

                const datos = await res.json();
                if (typeof datos.ok !== "boolean") throw new Error("Respuesta inesperada");

                paginaActual = ""; // Forzamos recargar el inicio
                await cargarPagina("inicio");
            } catch (err) {
                boton.disabled = false;
                boton.textContent = textoOriginal;
                alert("Hubo un problema al abrir el sobre.");
            }
        });
    });
}

function iniciarIntercambio() {
    const grid = document.getElementById("cartas-grid");
    const panel1 = document.querySelector('[data-cards="1"]');
    const panel2 = document.querySelector('[data-cards="2"]');
    const aceptar1 = document.getElementById("aceptar-usuario1");
    const aceptar2 = document.getElementById("aceptar-usuario2");
    const confirmar = document.getElementById("confirmar-intercambio");
    const estado = document.getElementById("estado-intercambio");
    const seleccionadas = new Set();
    let confirmado = false;

    const escapar = (valor) => String(valor || "").replace(/[&<>'"]/g, (c) => ({
        "&": "&amp;", "<": "&lt;", ">": "&gt;", "'": "&#39;", '"': "&quot;"
    }[c]));

    function actualizarContador(panel, cantidad) {
        const destino = document.querySelector(`[data-count="${panel}"]`);
        if (destino) destino.textContent = `${cantidad} ${cantidad === 1 ? "carta" : "cartas"}`;
    }

    function actualizarContadores() {
        actualizarContador(1, seleccionadas.size);
        actualizarContador(2, panel2 ? panel2.querySelectorAll(".carta-oferta").length : 0);
    }

    function ponerEstado(texto, icono) {
        if (!estado) return;
        const span = estado.querySelector("span");
        if (span) {
            span.textContent = texto;
            const iconoEl = estado.querySelector("i");
            if (iconoEl) iconoEl.className = `bx ${icono}`;
        } else {
            estado.innerHTML = `<i class="bx ${icono}" aria-hidden="true"></i><span>${texto}</span>`;
        }
    }

    function actualizarEstado() {
        const a1 = aceptar1 ? aceptar1.checked : false;
        const a2 = aceptar2 ? aceptar2.checked : false;
        if (confirmar) confirmar.disabled = confirmado || !(a1 && a2);

        if (confirmado) ponerEstado("¡Intercambio realizado!", "bx-check-circle");
        else if (a1 && a2) ponerEstado("¡Los dos han aceptado! Ya podéis confirmar el intercambio.", "bx-check-shield");
        else if (a1) ponerEstado("Has aceptado el intercambio. Esperando al otro usuario.", "bx-time-five");
        else if (a2) ponerEstado("El otro usuario ha aceptado. Revisa tu oferta y acepta.", "bx-error-circle");
        else if (seleccionadas.size) ponerEstado("Oferta en preparación. Esperando aceptación de ambos usuarios.", "bx-info-circle");
        else ponerEstado("Pulsa una carta para añadirla al intercambio.", "bx-info-circle");
    }

    function retirarAceptacion() {
        if (aceptar1 && aceptar1.checked) aceptar1.checked = false;
    }

    function renderizar(datos) {
        if (!panel1) return;
        panel1.querySelector(".panel-vacio")?.remove();
        const div = document.createElement("div");
        div.className = "carta-oferta";
        div.setAttribute("data-card-id", datos.id);
        div.innerHTML = `
            ${datos.imagen ? `<img src="${escapar(datos.imagen)}" alt="${escapar(datos.nombre)}">` : '<div class="oferta-sin-imagen"><i class="bx bx-dna" aria-hidden="true"></i></div>'}
            <strong>${escapar(datos.nombre)}</strong>
            <small>${escapar(datos.especie)}</small>
            <button type="button" class="quitar-carta" data-remove-id="${escapar(datos.id)}" aria-label="Quitar carta"><i class="bx bx-x" aria-hidden="true"></i></button>
        `;
        panel1.appendChild(div);
    }

    function anadir(carta) {
        if (confirmado) return;
        const id = carta.getAttribute("data-id");
        if (!id || seleccionadas.has(id)) return;
        seleccionadas.add(id);
        carta.classList.add("seleccionada");
        renderizar({
            id,
            nombre: carta.getAttribute("data-nombre"),
            especie: carta.getAttribute("data-especie"),
            imagen: carta.getAttribute("data-imagen")
        });
        actualizarContador(1, seleccionadas.size);
        retirarAceptacion();
        actualizarEstado();
    }

    if (grid) {
        grid.addEventListener("click", (e) => {
            const carta = e.target.closest("[data-trade-card]");
            if (carta) anadir(carta);
        });
        grid.addEventListener("keydown", (e) => {
            if (e.key !== "Enter" && e.key !== " ") return;
            const carta = e.target.closest("[data-trade-card]");
            if (!carta) return;
            e.preventDefault();
            anadir(carta);
        });
    }

    if (panel1) {
        panel1.addEventListener("click", (e) => {
            if (confirmado) return;
            const boton = e.target.closest(".quitar-carta");
            if (!boton) return;
            const id = boton.getAttribute("data-remove-id");
            seleccionadas.delete(id);
            boton.closest(".carta-oferta")?.remove();
            document.querySelector(`[data-trade-card][data-id="${id}"]`)?.classList.remove("seleccionada");
            if (!panel1.querySelector(".carta-oferta")) {
                panel1.innerHTML = '<p class="panel-vacio">Tus cartas seleccionadas aparecerán aquí.</p>';
            }
            actualizarContador(1, seleccionadas.size);
            retirarAceptacion();
            actualizarEstado();
        });
    }

    if (aceptar1) aceptar1.addEventListener("change", actualizarEstado);
    if (aceptar2) aceptar2.addEventListener("change", actualizarEstado);

    if (confirmar) {
        confirmar.addEventListener("click", () => {
            if (confirmar.disabled || confirmado) return;
            if (panel1 && panel2) {
                const mias = [...panel1.querySelectorAll(".carta-oferta")];
                const otras = [...panel2.querySelectorAll(".carta-oferta")];
                mias.forEach((carta) => {
                    carta.querySelector(".quitar-carta")?.remove();
                    panel2.appendChild(carta);
                });
                otras.forEach((carta) => panel1.appendChild(carta));
                panel1.querySelector(".panel-vacio")?.remove();
                panel2.querySelector(".panel-vacio")?.remove();
            }
            document.querySelectorAll(".carta-mini.seleccionada").forEach((c) => c.classList.remove("seleccionada"));
            seleccionadas.clear();
            actualizarContadores();
            confirmado = true;
            if (aceptar1) aceptar1.disabled = true;
            if (aceptar2) aceptar2.disabled = true;
            confirmar.innerHTML = '<i class="bx bx-check-circle" aria-hidden="true"></i> Intercambio realizado';
            actualizarEstado();
        });
    }

    const formChat = document.getElementById("formulario-chat");
    const entradaChat = document.getElementById("mensaje-input");
    const mensajesChat = document.getElementById("mensajes-chat");
    const chatVacio = document.getElementById("chat-vacio");

    if (formChat && entradaChat && mensajesChat && !formChat.dataset.ajaxHook) {
        formChat.dataset.ajaxHook = "1";
        formChat.addEventListener("submit", (e) => {
            e.preventDefault();
            const texto = entradaChat.value.trim();
            if (!texto) return;
            chatVacio?.remove();
            const mensaje = document.createElement("div");
            mensaje.className = "mensaje-chat mensaje-propio";
            const hora = new Date().toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" });
            mensaje.innerHTML = `${escapar(texto)}<time>${hora}</time>`;
            mensajesChat.appendChild(mensaje);
            mensajesChat.scrollTop = mensajesChat.scrollHeight;
            entradaChat.value = "";
            entradaChat.focus();
        });
    }

    actualizarContadores();
    actualizarEstado();
}

// ---------- Buscador de colección / DinoPedia ----------
function normalizar(texto) {
    return (texto || "")
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "");
}

function filtrarColeccion() {
    const buscador = document.getElementById("buscador");
    const cartas = document.querySelectorAll(".carta-mini");
    if (!buscador) return;

    const texto = normalizar(buscador.value.trim());
    let visibles = 0;

    cartas.forEach((carta) => {
        const contenido = normalizar(carta.getAttribute("data-buscar"));
        if (contenido.indexOf(texto) !== -1) {
            carta.style.display = "";
            visibles++;
        } else {
            carta.style.display = "none";
        }
    });

    let aviso = document.getElementById("sin-resultados");
    if (visibles === 0) {
        if (!aviso) {
            aviso = document.createElement("p");
            aviso.id = "sin-resultados";
            aviso.className = "aviso error";
            aviso.textContent = "No se ha encontrado ningún dinosaurio con ese nombre.";
            const lista = document.querySelector(".cartas-grid");
            if (lista) lista.insertAdjacentElement("afterend", aviso);
        }
    } else if (aviso) {
        aviso.remove();
    }

    const contenedor = document.querySelector(".coleccion-scroll");
    if (contenedor) contenedor.scrollTop = 0;
}

// ---------- Portal de entrada (login / registro) ----------
function mostrarPestana(nombre) {
    const login = document.getElementById("form-login");
    const registro = document.getElementById("form-registro");
    if (!login || !registro) return;

    if (nombre === "registro") {
        registro.classList.remove("oculto");
        login.classList.add("oculto");
    } else {
        login.classList.remove("oculto");
        registro.classList.add("oculto");
    }
}

function mostrarAviso(id, texto, ok) {
    const aviso = document.getElementById(id);
    if (!aviso) return;

    aviso.textContent = texto || "";
    aviso.className = "aviso " + (ok ? "ok" : "error");
    aviso.style.display = texto ? "block" : "none";
}

function engancharPortal() {
    const login = document.getElementById("form-login");
    if (login && !login.dataset.ajaxHook) {
        login.dataset.ajaxHook = "1";
        login.addEventListener("submit", async (e) => {
            e.preventDefault();
            mostrarAviso("aviso-login", "Iniciando sesión...", true);
            try {
                const res = await fetch("php/login.php", {
                    method: "POST",
                    body: new FormData(login)
                });
                const datos = await res.json();
                if (datos.ok) {
                    mostrarAviso("aviso-login", datos.mensaje, true);
                    setTimeout(() => { window.location.href = "index.php"; }, 700);
                } else {
                    mostrarAviso("aviso-login", datos.mensaje, false);
                }
            } catch (err) {
                mostrarAviso("aviso-login", "No se pudo conectar con el servidor.", false);
            }
        });
    }

    const registro = document.getElementById("form-registro");
    if (registro && !registro.dataset.ajaxHook) {
        registro.dataset.ajaxHook = "1";
        registro.addEventListener("submit", async (e) => {
            e.preventDefault();
            mostrarAviso("aviso-registro", "Procesando registro...", true);
            try {
                const res = await fetch("php/registro.php", {
                    method: "POST",
                    body: new FormData(registro)
                });
                const datos = await res.json();
                if (datos.ok) {
                    registro.reset();
                    mostrarPestana("login");
                    mostrarAviso("aviso-login", datos.mensaje, true);
                } else {
                    mostrarAviso("aviso-registro", datos.mensaje, false);
                }
            } catch (err) {
                mostrarAviso("aviso-registro", "No se pudo completar el registro.", false);
            }
        });
    }
}

document.addEventListener("DOMContentLoaded", engancharPortal);
