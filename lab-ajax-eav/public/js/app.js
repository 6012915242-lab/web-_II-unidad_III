/**
 * Laboratorio: Filtrado de datos mediante AJAX aplicado a un modelo EAV
 *  - Fetch API + async/await
 *  - Filtros dinámicos por categoría (apiGetFiltros)
 *  - Búsqueda en tiempo real con debounce de 400 ms (apiBuscar)
 *  - Renderizado seguro con textContent (sin innerHTML) para evitar XSS
 */
'use strict';

const API = 'index.php';
const DEBOUNCE_MS = 400;

const $categoria  = document.getElementById('categoria');
const $buscador   = document.getElementById('buscador');
const $filtros    = document.getElementById('filtros');
const $limpiar    = document.getElementById('limpiar');
const $resultados = document.getElementById('resultados');
const $total      = document.getElementById('total');
const $estado     = document.getElementById('estado');
const $peticiones = document.getElementById('peticiones');

let contadorPeticiones = 0;
let ctrlFiltros  = null;   // AbortController de la última petición de filtros
let ctrlBusqueda = null;   // AbortController de la última búsqueda

/* ------------------------------------------------------------------ */
/* Utilidades                                                          */
/* ------------------------------------------------------------------ */

/** Retrasa la ejecución de fn hasta que pasen `espera` ms sin nuevas llamadas. */
function debounce(fn, espera = DEBOUNCE_MS) {
    let temporizador;
    return (...args) => {
        clearTimeout(temporizador);
        temporizador = setTimeout(() => fn(...args), espera);
    };
}

/** GET a la API y devuelve el JSON; lanza Error si la respuesta no es ok. */
async function obtenerJSON(params, signal) {
    const url = `${API}?${params.toString()}`;
    $peticiones.textContent = ++contadorPeticiones;

    const respuesta = await fetch(url, {
        headers: { Accept: 'application/json' },
        signal,
    });

    let datos = null;
    try {
        datos = await respuesta.json();
    } catch {
        throw new Error(`Respuesta no válida del servidor (HTTP ${respuesta.status})`);
    }

    if (!respuesta.ok || !datos.ok) {
        throw new Error(datos?.error || `Error HTTP ${respuesta.status}`);
    }
    return datos;
}

function crear(etiqueta, texto = '', clase = '') {
    const el = document.createElement(etiqueta);
    if (texto !== '') el.textContent = texto;   // textContent: el texto nunca se interpreta como HTML
    if (clase) el.className = clase;
    return el;
}

function mostrarEstado(texto, tipo = '') {
    $estado.textContent = texto;
    $estado.className = `estado-texto ${tipo}`.trim();
}

/* ------------------------------------------------------------------ */
/* PASO 5 — Carga dinámica de filtros por categoría                     */
/* ------------------------------------------------------------------ */

async function cargarFiltros() {
    const categoriaId = $categoria.value;

    ctrlFiltros?.abort();               // Cancela una carga anterior aún en curso
    $filtros.replaceChildren();
    $limpiar.hidden = true;

    if (!categoriaId) {
        $filtros.append(crear('p', 'Selecciona una categoría para cargar sus filtros.', 'vacio'));
        return;
    }

    $filtros.append(crear('p', 'Cargando filtros…', 'vacio'));
    ctrlFiltros = new AbortController();

    try {
        const params = new URLSearchParams({ c: 'productos', a: 'apiGetFiltros', categoria_id: categoriaId });
        const datos = await obtenerJSON(params, ctrlFiltros.signal);
        renderizarFiltros(datos.filtros);
    } catch (error) {
        if (error.name === 'AbortError') return;
        $filtros.replaceChildren(crear('p', `No se pudieron cargar los filtros: ${error.message}`, 'vacio error'));
    }
}

/** Genera un <select> por cada atributo recibido en el JSON. */
function renderizarFiltros(filtros) {
    $filtros.replaceChildren();

    if (!filtros.length) {
        $filtros.append(crear('p', 'Esta categoría no tiene atributos registrados.', 'vacio'));
        return;
    }

    for (const filtro of filtros) {
        const id = `filtro-${filtro.id}`;
        const campo = crear('div', '', 'campo filtro');

        const label = crear('label', filtro.nombre);
        label.htmlFor = id;

        const select = document.createElement('select');
        select.id = id;
        select.dataset.atributoId = filtro.id;
        select.add(new Option('Todos', ''));
        for (const valor of filtro.valores) {
            select.add(new Option(valor, valor));   // Option asigna el texto de forma segura
        }

        campo.append(label, select);
        $filtros.append(campo);
    }
    $limpiar.hidden = false;
}

/* ------------------------------------------------------------------ */
/* PASO 5 — Búsqueda y filtrado en tiempo real                          */
/* ------------------------------------------------------------------ */

function construirParametrosBusqueda() {
    const params = new URLSearchParams({ c: 'productos', a: 'apiBuscar' });

    if ($categoria.value) params.set('categoria_id', $categoria.value);

    const texto = $buscador.value.trim();
    if (texto) params.set('q', texto);

    // filtros[<atributo_id>]=<valor>
    $filtros.querySelectorAll('select[data-atributo-id]').forEach((select) => {
        if (select.value) params.set(`filtros[${select.dataset.atributoId}]`, select.value);
    });
    return params;
}

async function buscar() {
    ctrlBusqueda?.abort();              // Evita que una respuesta vieja pise a la nueva
    ctrlBusqueda = new AbortController();
    mostrarEstado('Buscando…', 'cargando');

    try {
        const datos = await obtenerJSON(construirParametrosBusqueda(), ctrlBusqueda.signal);
        renderizarTabla(datos.productos);
        mostrarEstado(`${datos.total} resultado(s)`, 'ok');
    } catch (error) {
        if (error.name === 'AbortError') return;
        renderizarTabla([]);
        mostrarEstado(error.message, 'error');
    }
}

const buscarConDebounce = debounce(buscar, DEBOUNCE_MS);

/** Pinta la tabla usando solo createElement + textContent (seguro ante XSS). */
function renderizarTabla(productos) {
    $resultados.replaceChildren();
    $total.textContent = productos.length;

    if (!productos.length) {
        const fila = crear('tr');
        const celda = crear('td', 'No se encontraron productos con esos criterios.', 'vacio');
        celda.colSpan = 4;
        fila.append(celda);
        $resultados.append(fila);
        return;
    }

    const fragmento = document.createDocumentFragment();
    productos.forEach((producto, i) => {
        const fila = crear('tr');
        fila.append(
            crear('td', String(i + 1)),
            crear('td', producto.nombre, 'nombre'),
            crear('td', producto.categoria),
        );

        const celdaAtributos = crear('td');
        const chips = crear('div', '', 'chips');
        for (const atributo of producto.atributos) {
            const chip = crear('span', '', 'chip');
            chip.append(crear('b', `${atributo.nombre}: `), document.createTextNode(atributo.valor));
            chips.append(chip);
        }
        celdaAtributos.append(chips);
        fila.append(celdaAtributos);

        fragmento.append(fila);
    });
    $resultados.append(fragmento);
}

/* ------------------------------------------------------------------ */
/* Eventos                                                             */
/* ------------------------------------------------------------------ */

$categoria.addEventListener('change', async () => {
    await cargarFiltros();   // Primero se regeneran los filtros de la nueva categoría…
    buscar();                // …y luego se actualiza la tabla
});

// Delegación de eventos: los <select> de filtros se crean dinámicamente
$filtros.addEventListener('change', (e) => {
    if (e.target.matches('select[data-atributo-id]')) buscar();
});

$buscador.addEventListener('input', () => {
    mostrarEstado('Escribiendo…', 'cargando');
    buscarConDebounce();
});

$limpiar.addEventListener('click', () => {
    $filtros.querySelectorAll('select').forEach((s) => { s.value = ''; });
    buscar();
});

// Carga inicial: todos los productos
buscar();
