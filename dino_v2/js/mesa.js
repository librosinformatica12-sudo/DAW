const tradingView = document.getElementById('trading-view');
const listaUsuariosTrade = document.getElementById('lista-usuarios-trade');
const speciesListTrade = document.getElementById('species-list-trade');
const coleccionTradeCount = document.getElementById('coleccion-trade-count');
const usuariosTradeCount = document.getElementById('usuarios-trade-count');
const mesaRemota = document.getElementById('remoto-mesa-trading');
const mesaLocal = document.getElementById('local-mesa-trading');
const estadoTrade = document.getElementById('trade-status');
const btnAbrirIntercambio = document.getElementById('btn-abrir-intercambio');
const feedbackTrade = document.getElementById('trade-feedback');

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
		return JSON.parse(elemento.dataset[atributo] || '') ?? valorPorDefecto;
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
		const id = Number(carta.coleccion_id || carta.id);
		const nombre = escaparHtml(carta.nombre || `Carta #${id}`);
		const imagen = typeof carta.image_url === 'string' && carta.image_url.trim()
			? `<img src="res/${encodeURIComponent(carta.image_url.trim())}" alt="${nombre}">`
			: '<span class="trade-carta-simbolo">◇</span>';
		return `<article class="trade-carta" data-id="${id}">
			${imagen}
			<span class="trade-carta-nombre">${nombre}</span>
			<small>${escaparHtml(carta.especie || 'Especie desconocida')} · #${id}</small>
		</article>`;
	}).join('');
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
	const mensaje = speciesListTrade.querySelector('.empty-species');
	if (mensaje) mensaje.hidden = lista.length > 0;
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
		if (usuariosTradeCount) usuariosTradeCount.textContent = '00';
		return;
	}

	if (usuariosTradeCount) usuariosTradeCount.textContent = String(usuarios.length).padStart(2, '0');
	usuarios.forEach((usuario) => {
		const boton = document.createElement('button');
		boton.className = 'trade-user';
		boton.type = 'button';
		boton.dataset.usuario = String(Number(usuario.id));
		boton.innerHTML = `<span class="trade-user-avatar">${escaparHtml(String(usuario.username || '?').charAt(0).toUpperCase())}</span><span>${escaparHtml(usuario.username || 'Explorador')}</span><span class="species-arrow">›</span>`;
		boton.addEventListener('click', () => seleccionarUsuarioTrade(usuario.id, usuario.username || 'Explorador'));
		listaUsuariosTrade.append(boton);
	});

	seleccionarUsuarioTrade(usuarios[0].id, usuarios[0].username || 'Explorador');
}

renderColeccionTrade(leerDatos(tradingView, 'coleccion', []));
renderUsuariosTrade();
