/**
 * ============================================================
 * intercambio.js - Lógica de la interfaz de intercambios DinoCards
 * ============================================================
 */

// El filtro del buscador vive en script.js (motor SPA).
// Esta función se llama también desde el motor tras inyectar el fragmento.
window.iniciarIntercambio = function () {
    // --- 1. REFERENCIAS DEL DOM Y ESTADO ---
    const cartasGrid = document.getElementById('cartas-grid');
    const panelUsuario1Cards = document.querySelector('[data-cards="1"]') || document.querySelector('[data-cartas="1"]');
    const panelUsuario2Cards = document.querySelector('[data-cards="2"]') || document.querySelector('[data-cartas="2"]');
    const aceptarUsuario1 = document.getElementById('aceptar-usuario1');
    const aceptarUsuario2 = document.getElementById('aceptar-usuario2');
    const botonConfirmar = document.getElementById('confirmar-intercambio');
    const estadoIntercambio = document.getElementById('estado-intercambio');

    const cartasSeleccionadas = new Set();
    let confirmado = false;

    function actualizarContador(panelNum, cantidad) {
        const contador = document.querySelector(`[data-count="${panelNum}"]`);
        if (contador) {
            contador.textContent = `${cantidad} ${cantidad === 1 ? 'carta' : 'cartas'}`;
        }
    }

    function actualizarContadoresPaneles() {
        if (panelUsuario1Cards) {
            actualizarContador(1, panelUsuario1Cards.querySelectorAll('.carta-oferta').length);
        }
        if (panelUsuario2Cards) {
            actualizarContador(2, panelUsuario2Cards.querySelectorAll('.carta-oferta').length);
        }
    }

    function setEstadoTexto(texto, icono) {
        if (!estadoIntercambio) return;
        const span = estadoIntercambio.querySelector('span');
        if (span) {
            span.textContent = texto;
            const iconEl = estadoIntercambio.querySelector('i');
            if (iconEl && icono) {
                iconEl.className = `bx ${icono}`;
            }
        } else {
            estadoIntercambio.innerHTML = `<i class="bx ${icono}" aria-hidden="true"></i><span>${texto}</span>`;
        }
    }

    function actualizarEstadoIntercambio() {
        const aceptado1 = aceptarUsuario1 ? aceptarUsuario1.checked : false;
        const aceptado2 = aceptarUsuario2 ? aceptarUsuario2.checked : false;
        const ambosAceptan = aceptado1 && aceptado2;
        const total1 = cartasSeleccionadas.size;

        if (botonConfirmar) {
            botonConfirmar.disabled = confirmado || !ambosAceptan;
        }

        if (confirmado) {
            setEstadoTexto('¡Intercambio realizado!', 'bx-check-circle');
            return;
        }

        if (ambosAceptan) {
            setEstadoTexto('¡Los dos han aceptado! Ya podéis confirmar el intercambio.', 'bx-check-shield');
        } else if (aceptado1) {
            setEstadoTexto('Has aceptado el intercambio. Esperando al otro usuario.', 'bx-time-five');
        } else if (aceptado2) {
            setEstadoTexto('El otro usuario ha aceptado. Revisa tu oferta y acepta.', 'bx-error-circle');
        } else if (total1 > 0) {
            setEstadoTexto('Oferta en preparación. Esperando aceptación de ambos usuarios.', 'bx-info-circle');
        } else {
            setEstadoTexto('Selecciona tus cartas para preparar la oferta.', 'bx-info-circle');
        }
    }

    function cancelarAceptacionUsuario1() {
        if (aceptarUsuario1 && aceptarUsuario1.checked) {
            aceptarUsuario1.checked = false;
        }
    }

    function renderizarCartaEnPanel(cardData, panelNum) {
        const container = panelNum === 1 ? panelUsuario1Cards : panelUsuario2Cards;
        if (!container) return;

        const vacio = container.querySelector('.panel-vacio');
        if (vacio) vacio.remove();

        const div = document.createElement('div');
        div.className = 'carta-oferta';
        div.setAttribute('data-card-id', cardData.id);

        const imgHtml = cardData.imagen
            ? `<img src="${escapeHtml(cardData.imagen)}" alt="${escapeHtml(cardData.nombre)}">`
            : `<div class="oferta-sin-imagen"><i class='bx bx-dna' aria-hidden="true"></i></div>`;

        div.innerHTML = `
            ${imgHtml}
            <strong>${escapeHtml(cardData.nombre)}</strong>
            <small>${escapeHtml(cardData.especie)}</small>
            ${panelNum === 1 ? `<button type="button" class="quitar-carta" data-remove-id="${escapeHtml(cardData.id)}" aria-label="Quitar carta"><i class="bx bx-x" aria-hidden="true"></i></button>` : ''}
        `;

        container.appendChild(div);
    }

    // --- 2. AÑADIR Y QUITAR CARTAS (USUARIO 1) ---
    if (cartasGrid) {
        cartasGrid.addEventListener('click', (e) => {
            if (confirmado) return;
            const btn = e.target.closest('[data-trade-card]');
            if (!btn) return;

            const cardId = btn.getAttribute('data-id');
            if (!cardId || cartasSeleccionadas.has(cardId)) return;

            const cardData = {
                id: cardId,
                nombre: btn.getAttribute('data-nombre'),
                especie: btn.getAttribute('data-especie'),
                imagen: btn.getAttribute('data-imagen')
            };

            cartasSeleccionadas.add(cardId);
            renderizarCartaEnPanel(cardData, 1);
            actualizarContador(1, cartasSeleccionadas.size);

            // Si se modifica la oferta tras aceptar, se retira la aceptación del usuario 1
            cancelarAceptacionUsuario1();
            actualizarEstadoIntercambio();
        });
    }

    if (panelUsuario1Cards) {
        panelUsuario1Cards.addEventListener('click', (e) => {
            if (confirmado) return;
            const btnQuitar = e.target.closest('.quitar-carta');
            if (!btnQuitar) return;

            const cardId = btnQuitar.getAttribute('data-remove-id');
            cartasSeleccionadas.delete(cardId);

            const cardElement = btnQuitar.closest('.carta-oferta');
            if (cardElement) cardElement.remove();

            actualizarContador(1, cartasSeleccionadas.size);

            if (cartasSeleccionadas.size === 0) {
                panelUsuario1Cards.innerHTML = `<p class="panel-vacio">Tus cartas seleccionadas aparecerán aquí.</p>`;
            }

            cancelarAceptacionUsuario1();
            actualizarEstadoIntercambio();
        });
    }

    // --- 3. ACEPTACIÓN Y CONFIRMACIÓN DEL INTERCAMBIO ---
    if (aceptarUsuario1) {
        aceptarUsuario1.addEventListener('change', actualizarEstadoIntercambio);
    }
    if (aceptarUsuario2) {
        aceptarUsuario2.addEventListener('change', actualizarEstadoIntercambio);
    }

    if (botonConfirmar) {
        botonConfirmar.addEventListener('click', () => {
            if (botonConfirmar.disabled || confirmado) return;

            if (panelUsuario1Cards && panelUsuario2Cards) {
                const cartas1 = [...panelUsuario1Cards.querySelectorAll('.carta-oferta')];
                const cartas2 = [...panelUsuario2Cards.querySelectorAll('.carta-oferta')];

                // Quitar botones de quitar tras confirmar el intercambio
                cartas1.forEach(carta => {
                    carta.querySelector('.quitar-carta')?.remove();
                    panelUsuario2Cards.appendChild(carta);
                });

                cartas2.forEach(carta => {
                    carta.querySelector('.quitar-carta')?.remove();
                    panelUsuario1Cards.appendChild(carta);
                });

                panelUsuario1Cards.querySelector('.panel-vacio')?.remove();
                panelUsuario2Cards.querySelector('.panel-vacio')?.remove();
            }

            cartasSeleccionadas.clear();
            actualizarContadoresPaneles();

            confirmado = true;
            if (aceptarUsuario1) aceptarUsuario1.disabled = true;
            if (aceptarUsuario2) aceptarUsuario2.disabled = true;

            botonConfirmar.innerHTML = '<i class="bx bx-check-circle" aria-hidden="true"></i> Intercambio realizado';
            actualizarEstadoIntercambio();
        });
    }

    // --- 4. CHAT VISUAL DE DEMOSTRACIÓN ---
    const formularioChat = document.getElementById('formulario-chat');
    const mensajeInput = document.getElementById('mensaje-input');
    const mensajesChat = document.getElementById('mensajes-chat');
    const chatVacio = document.getElementById('chat-vacio');

    if (formularioChat && mensajeInput && mensajesChat) {
        formularioChat.addEventListener('submit', (e) => {
            e.preventDefault();
            const texto = mensajeInput.value.trim();
            if (!texto) return;

            if (chatVacio) {
                chatVacio.remove();
            }

            const msgDiv = document.createElement('div');
            msgDiv.className = 'mensaje-chat mensaje-propio';
            const hora = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

            msgDiv.innerHTML = `
                ${escapeHtml(texto)}
                <time>${hora}</time>
            `;

            mensajesChat.appendChild(msgDiv);
            mensajesChat.scrollTop = mensajesChat.scrollHeight;
            mensajeInput.value = '';
            mensajeInput.focus();
        });
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>'"]/g,
            tag => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[tag] || tag)
        );
    }

    // Estado inicial al cargar el fragmento
    actualizarContadoresPaneles();
    actualizarEstadoIntercambio();
};
