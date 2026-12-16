/* Seccion de Login y Registro */
const loginTab = document.getElementById('login-tab');
const registerTab = document.getElementById('register-tab');
const loginPanel = document.getElementById('login-panel');
const registerPanel = document.getElementById('register-panel');
const passwordField = document.getElementById('register-password');
const confirmPasswordField = document.getElementById('confirm-password');
const registerForm = registerPanel;

/* Seccion de Pantalla principal (coleccion cartas, visor de carta) */
const btnTrade = document.getElementById('btn_trade');
const dinosaurSearch = document.getElementById('dinosaur-search');
const collectionView = document.getElementById('collection-view');
const speciesList = document.getElementById('species-list');
const emptySpecies = document.getElementById('empty-species');
const collectionCount = document.getElementById('collection-count');
const tradingView = document.getElementById('trading-view');
const listaUsuariosTrade = document.getElementById('lista-usuarios-trade');
const speciesListTrade = document.getElementById('species-list-trade');
const coleccionTradeCount = document.getElementById('coleccion-trade-count');
const mesaRemota = document.getElementById('remoto-mesa-trading');
const mesaLocal = document.getElementById('local-mesa-trading');
const estadoTrade = document.getElementById('trade-status');
const btnAbrirIntercambio = document.getElementById('btn-abrir-intercambio');
const feedbackTrade = document.getElementById('trade-feedback');

function showAuthPanel(panelName) {
    const isLoginActive = panelName === 'login';
    loginTab.classList.toggle('is-active', isLoginActive);
    registerTab.classList.toggle('is-active', !isLoginActive);

    loginPanel.hidden = !isLoginActive;
    registerPanel.hidden = isLoginActive;
}

loginTab.addEventListener('click', () => showAuthPanel('login'));
registerTab.addEventListener('click', () => showAuthPanel('register'));
btnTrade.addEventListener('click', mostrarAreaTrading);
confirmPasswordField.addEventListener('input', validatePasswordMatch);
passwordField.addEventListener('input', validatePasswordMatch);

registerForm.addEventListener('submit', (event) => {
    validatePasswordMatch();
    if (!registerForm.checkValidity()) event.preventDefault();
});
dinosaurSearch.addEventListener('input', () => {
    const searchTerm = dinosaurSearch.value.trim().toLocaleLowerCase('es');
    let visibleCount = 0;

    speciesItems.forEach((item) => {
        const matches = item.textContent.toLocaleLowerCase('es').includes(searchTerm);
        item.hidden = !matches;
        if (matches) visibleCount += 1;
    });

    emptySpecies.hidden = speciesItems.length > 0 && visibleCount > 0;
});


function validatePasswordMatch() {
    const passwordsMatch = passwordField.value === confirmPasswordField.value;
    confirmPasswordField.setCustomValidity(passwordsMatch ? '' : 'Las contraseñas deben coincidir.');
}

let speciesItems = [];

function selectCard(button, card, index, total) {
    speciesItems.forEach((item) => {
        const isSelected = item === button;
        item.classList.toggle('is-selected', isSelected);
    });

    const cardId = card.id;
    const nombre = card.nombre || `Carta #${cardId}`;
    const dinosaurArt = document.getElementById('dinosaur-art');
    dinosaurArt.replaceChildren();
    if (typeof card.image_url === 'string' && card.image_url.trim()) {
        const image = document.createElement('img');
        image.src = `res/${encodeURIComponent(card.image_url.trim())}`;
        image.alt = nombre;
        image.addEventListener('error', () => {
            dinosaurArt.textContent = '◇';
        }, { once: true });
        dinosaurArt.append(image);
    } else {
        dinosaurArt.textContent = '◇';
    }

    document.getElementById('viewer-order').textContent = `DINO FILE · ${cardId}`;
    document.getElementById('viewer-index').textContent = `${String(index + 1).padStart(2, '0')} / ${String(total).padStart(2, '0')}`;
    document.getElementById('viewer-family').textContent = card.especie || 'ESPECIE SIN ESPECIFICAR';
    document.getElementById('viewer-name').textContent = nombre;
    document.getElementById('viewer-period').textContent = card.periodo || '—';
    document.getElementById('stats-species').textContent = card.especie || nombre;
    document.getElementById('stat-height').textContent = card.altura ?? '—';
    document.getElementById('stat-length').textContent = card.largo ?? '—';
    document.getElementById('stat-weight').textContent = card.peso ?? '—';
    document.getElementById('stat-period').textContent = card.periodo || '—';
    document.getElementById('stat-hp').textContent = card.hp ?? '—';
    document.getElementById('stat-vigor').textContent = card.vigor ?? '—';
    document.getElementById('stat-attack').textContent = card.ataque ?? '—';
    document.getElementById('stat-defense').textContent = card.defensa ?? '—';
    document.getElementById('stat-agility').textContent = card.agilidad ?? '—';
    document.getElementById('obtain-feedback').textContent = '';
}

function renderCollection(collection) {
    const cards = Array.isArray(collection)
        ? collection.filter((card) => card && Number.isSafeInteger(Number(card.id)) && Number(card.id) > 0)
            .map((card) => ({ ...card, id: Number(card.id) }))
        : [];

    speciesItems.forEach((item) => item.remove());
    speciesItems = [];
    collectionCount.textContent = String(cards.length).padStart(2, '0');
    emptySpecies.textContent = cards.length ? 'No hay cartas que coincidan.' : 'No hay cartas en tu colección.';
    emptySpecies.hidden = cards.length > 0;

    cards.forEach((card, index) => {
        const cardId = card.id;
        const button = document.createElement('button');
        button.className = 'species-item';
        button.type = 'button';
        button.dataset.cardId = String(cardId);

        const icon = document.createElement('span');
        icon.className = 'species-icon';
        icon.textContent = '◇';

        const name = document.createElement('span');
        name.className = 'species-name';
        name.append(card.nombre || `Carta #${cardId}`);

        const identifier = document.createElement('small');
        identifier.textContent = `${card.especie || 'Especie sin especificar'} · #${cardId}`;
        name.append(identifier);

        const arrow = document.createElement('span');
        arrow.className = 'species-arrow';
        arrow.textContent = '›';

        button.append(icon, name, arrow);
        button.addEventListener('click', () => selectCard(button, card, index, cards.length));
        speciesList.insertBefore(button, emptySpecies);
        speciesItems.push(button);
    });

    if (speciesItems.length) selectCard(speciesItems[0], cards[0], 0, speciesItems.length);
    else {
        document.getElementById('dinosaur-art').textContent = '—';
        document.getElementById('viewer-index').textContent = '00 / 00';
        document.getElementById('viewer-order').textContent = 'DINO FILE · —';
        document.getElementById('viewer-family').textContent = 'CARTA DE COLECCIÓN';
        document.getElementById('viewer-name').textContent = 'Sin carta seleccionada';
        document.getElementById('viewer-period').textContent = '—';
        document.getElementById('stats-species').textContent = '—';
        ['stat-height', 'stat-length', 'stat-weight', 'stat-period', 'stat-hp', 'stat-vigor', 'stat-attack', 'stat-defense', 'stat-agility'].forEach((id) => {
            document.getElementById(id).textContent = '—';
        });
    }
}

function escaparHtml(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, (caracter) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[caracter]);
}

function leerDatos(elemento, atributo, valorPorDefecto) {
    if (!elemento) return valorPorDefecto;
    try {
        const datos = JSON.parse(elemento.dataset[atributo] || '');
        return datos ?? valorPorDefecto;
    } catch (error) {
        return valorPorDefecto;
    }
}

function dibujarCartas(cartas, contenedor, mensajeVacio) {
    if (!contenedor) return;
    if (!Array.isArray(cartas) || cartas.length === 0) {
        contenedor.innerHTML = `<p class="empty-species">${escaparHtml(mensajeVacio)}</p>`;
        return;
    }

    contenedor.innerHTML = cartas.map((carta) => {
        const nombre = escaparHtml(carta.nombre || `Carta #${carta.id}`);
        const imagen = typeof carta.image_url === 'string' && carta.image_url.trim()
            ? `<img src="res/${encodeURIComponent(carta.image_url.trim())}" alt="${nombre}">`
            : '<span class="trade-carta-simbolo">◇</span>';
        return `<article class="trade-carta" data-id="${Number(carta.coleccion_id || carta.id)}">
            ${imagen}
            <span class="trade-carta-nombre">${nombre}</span>
            <small>${escaparHtml(carta.especie || 'Especie desconocida')} · #${Number(carta.coleccion_id || carta.id)}</small>
        </article>`;
    }).join('');
}

function mostrarAreaTrading() {
    window.location.href = 'backend.php?accion=entrar-a-trade';
}

function renderColeccionTrade(cartas) {
    if (!speciesListTrade) return;
    const lista = Array.isArray(cartas) ? cartas : [];
    speciesListTrade.querySelectorAll('.species-item').forEach((item) => item.remove());
    if (coleccionTradeCount) coleccionTradeCount.textContent = String(lista.length).padStart(2, '0');
    lista.forEach((carta) => {
        const boton = document.createElement('button');
        boton.className = 'species-item';
        boton.type = 'button';
        boton.innerHTML = `<span class="species-icon">◇</span><span class="species-name">${escaparHtml(carta.nombre || `Carta #${carta.id}`)}<small>${escaparHtml(carta.especie || 'Especie sin especificar')} · #${Number(carta.id)}</small></span><span class="species-arrow">›</span>`;
        speciesListTrade.insertBefore(boton, speciesListTrade.querySelector('.empty-species'));
    });
    if (lista.length === 0) speciesListTrade.querySelector('.empty-species').hidden = false;
    dibujarCartas(lista, mesaLocal, 'Todavía no tienes cartas para ofrecer.');
}

function seleccionarUsuarioTrade(idUsuario, nombre) {
    const cartasTrade = leerDatos(tradingView, 'cartas', {});
    const cartas = cartasTrade[String(idUsuario)] || cartasTrade[idUsuario] || [];
    dibujarCartas(cartas, mesaRemota, `${nombre} todavía no tiene cartas.`);
    if (estadoTrade) estadoTrade.textContent = `Negociando con ${nombre}`;
    if (btnAbrirIntercambio) btnAbrirIntercambio.href = `intercambiar.php?usuario=${encodeURIComponent(idUsuario)}`;
    if (feedbackTrade) feedbackTrade.textContent = `${cartas.length} carta(s) disponibles de ${nombre}.`;
    document.querySelectorAll('#lista-usuarios-trade .trade-user').forEach((boton) => {
        boton.classList.toggle('is-selected', Number(boton.dataset.usuario) === Number(idUsuario));
    });
}

function renderUsuariosTrade() {
    if (!listaUsuariosTrade) return;
    const usuarios = leerDatos(tradingView, 'usuarios', []);
    listaUsuariosTrade.replaceChildren();

    if (!Array.isArray(usuarios) || usuarios.length === 0) {
        listaUsuariosTrade.innerHTML = '<p class="empty-species">No hay exploradores listos para negociar. Vuelve a entrar más tarde.</p>';
        return;
    }

    usuarios.forEach((usuario) => {
        const boton = document.createElement('button');
        boton.className = 'trade-user';
        boton.type = 'button';
        boton.dataset.usuario = String(Number(usuario.id));
        boton.innerHTML = `<span class="trade-user-avatar">${escaparHtml(String(usuario.username || '?').charAt(0).toUpperCase())}</span><span>${escaparHtml(usuario.username || 'Explorador')}</span><span class="species-arrow">›</span>`;
        boton.addEventListener('click', () => seleccionarUsuarioTrade(usuario.id, usuario.username || 'Explorador'));
        listaUsuariosTrade.append(boton);
    });
}

const coleccionInicial = leerDatos(collectionView, 'collection', []);
renderCollection(coleccionInicial);
renderColeccionTrade(coleccionInicial);
renderUsuariosTrade();
