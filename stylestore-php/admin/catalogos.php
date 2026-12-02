<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Pagina de catalogos del Administrador: elige una tabla de la lista permitida y gestiona sus valores.
require_once __DIR__ . '/../includes/proteger.php';
protegerPagina('Administrador');

$tituloPagina = 'Catálogos';
$subtituloPagina = 'Listas base del sistema (cargos, categorías, estados, etc.)';
$itemActivo = 'catalogos';
$base = defined('URL_BASE') ? URL_BASE : '';
require __DIR__ . '/../includes/encabezado.php';
?>

<div class="card">
    <div class="card-titulo">Catálogo</div>
    <div class="form-campo">
        <label class="form-label">Tabla</label>
        <select id="c-catalogo" class="form-select" onchange="cambiarCatalogo()"></select>
    </div>
</div>

<div class="panel-grid">
    <div class="card">
        <div class="card-titulo" id="form-titulo">Nuevo valor</div>
        <form id="form-cat" novalidate>
            <input type="hidden" id="c-id" value="" />
            <div class="form-campo">
                <label class="form-label">Nombre</label>
                <input type="text" id="c-nombre" class="form-input" />
            </div>
            <div class="btn-grupo">
                <button type="submit" class="btn-primario" id="c-guardar">Agregar</button>
                <button type="button" class="btn-secundario oculto" id="c-cancelar" onclick="cancelar()">Cancelar</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-titulo">Valores</div>
        <div class="form-campo" style="margin-bottom:16px;">
            <label class="form-label">Buscar</label>
            <input type="text" id="c-buscar" class="form-input" oninput="cargar()" />
        </div>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead><tr><th>ID</th><th>Nombre</th><th>Acciones</th></tr></thead>
                <tbody id="tabla-cat"><tr><td colspan="3" class="sin-datos">Cargando...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<script>
const API = '<?= $base ?>/api/catalogos.php';

function esc(t){ const d=document.createElement('div'); d.textContent=t??''; return d.innerHTML; }
function catalogoActual() { return document.getElementById('c-catalogo').value; }

async function initCatalogos() {
    const r = await enviarAccion(API, { accion: 'lista' });
    if (!r.ok) { alertaError(r.mensaje || 'Error'); return; }
    document.getElementById('c-catalogo').innerHTML = r.datos.map(o => `<option value="${o.clave}">${esc(o.etiqueta)}</option>`).join('');
    cargar();
}

function cambiarCatalogo() { cancelar(); cargar(); }

async function cargar() {
    const r = await enviarAccion(API, { accion: 'listar', catalogo: catalogoActual(), buscar: document.getElementById('c-buscar').value });
    const tb = document.getElementById('tabla-cat');
    if (!r.ok) { tb.innerHTML = `<tr><td colspan="3" class="sin-datos">${esc(r.mensaje||'Error')}</td></tr>`; return; }
    if (r.datos.length === 0) { tb.innerHTML = '<tr><td colspan="3" class="sin-datos">Sin valores</td></tr>'; return; }
    tb.innerHTML = r.datos.map(v => `<tr>
        <td>${v.id}</td><td>${esc(v.nombre)}</td>
        <td><div class="acciones"><button class="btn-tabla" onclick="editar(${v.id})">Editar</button></div></td>
    </tr>`).join('');
}

document.getElementById('form-cat').addEventListener('submit', async function (e) {
    e.preventDefault();
    const nombre = document.getElementById('c-nombre').value;
    if (!esRequerido(nombre)) { alertaError('El nombre es obligatorio'); return; }
    const id = document.getElementById('c-id').value;
    const datos = id !== ''
        ? { accion: 'editar', catalogo: catalogoActual(), id, nombre }
        : { accion: 'crear', catalogo: catalogoActual(), nombre };
    const r = await enviarAccion(API, datos);
    if (r.ok) { notificarExito(r.mensaje); cancelar(); cargar(); } else { alertaError(r.mensaje); }
});

async function editar(id) {
    const r = await enviarAccion(API, { accion: 'obtener', catalogo: catalogoActual(), id });
    if (!r.ok) { alertaError(r.mensaje); return; }
    document.getElementById('c-id').value = r.datos.id;
    document.getElementById('c-nombre').value = r.datos.nombre;
    document.getElementById('form-titulo').textContent = 'Editar valor';
    document.getElementById('c-guardar').textContent = 'Guardar cambios';
    document.getElementById('c-cancelar').classList.remove('oculto');
}

function cancelar() {
    document.getElementById('form-cat').reset();
    document.getElementById('c-id').value = '';
    document.getElementById('form-titulo').textContent = 'Nuevo valor';
    document.getElementById('c-guardar').textContent = 'Agregar';
    document.getElementById('c-cancelar').classList.add('oculto');
}

initCatalogos();
</script>

<?php require __DIR__ . '/../includes/pie.php'; ?>
