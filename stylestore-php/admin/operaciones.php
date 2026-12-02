<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Consulta (solo lectura) de las tablas de operaciones. Estas no se editan: se generan desde sus flujos.
require_once __DIR__ . '/../includes/proteger.php';
protegerPagina('Administrador');

$tituloPagina = 'Operaciones';
$subtituloPagina = 'Consulta de ventas, pagos, entradas, ajustes e inventario (solo lectura)';
$itemActivo = 'operaciones';
$base = defined('URL_BASE') ? URL_BASE : '';
require __DIR__ . '/../includes/encabezado.php';
?>

<div class="card">
    <div class="card-titulo">Consulta de operaciones</div>
    <p class="pagina-subtitulo">Estas tablas se generan desde sus procesos (ventas, entradas, ajustes) y no se editan desde aquí.</p>
    <div class="form-grid">
        <div class="form-campo">
            <label class="form-label">Tabla</label>
            <select id="o-operacion" class="form-select" onchange="cargar()"></select>
        </div>
        <div class="form-campo">
            <label class="form-label">Buscar</label>
            <input type="text" id="o-buscar" class="form-input" oninput="cargar()" />
        </div>
    </div>
    <div class="tabla-contenedor" style="margin-top:16px;">
        <table class="tabla">
            <thead id="o-thead"></thead>
            <tbody id="o-tbody"><tr><td class="sin-datos">Cargando...</td></tr></tbody>
        </table>
    </div>
</div>

<script>
const API = '<?= $base ?>/api/operaciones.php';

function esc(t){ const d=document.createElement('div'); d.textContent=t??''; return d.innerHTML; }
function op(){ return document.getElementById('o-operacion').value; }

async function init() {
    const r = await enviarAccion(API, { accion: 'lista' });
    if (!r.ok) { alertaError(r.mensaje || 'Error'); return; }
    document.getElementById('o-operacion').innerHTML = r.datos.map(o => `<option value="${o.clave}">${esc(o.etiqueta)}</option>`).join('');
    cargar();
}

async function cargar() {
    const r = await enviarAccion(API, { accion: 'listar', operacion: op(), buscar: document.getElementById('o-buscar').value });
    const thead = document.getElementById('o-thead');
    const tbody = document.getElementById('o-tbody');
    if (!r.ok) { thead.innerHTML=''; tbody.innerHTML = `<tr><td class="sin-datos">${esc(r.mensaje||'Error')}</td></tr>`; return; }
    if (r.datos.length === 0) { thead.innerHTML=''; tbody.innerHTML = '<tr><td class="sin-datos">Sin registros</td></tr>'; return; }

    // Las columnas salen de las claves de la primera fila
    const cols = Object.keys(r.datos[0]);
    const esVenta = op() === 'venta';
    thead.innerHTML = '<tr>' + cols.map(c => `<th>${esc(c)}</th>`).join('') + (esVenta ? '<th>Detalle</th>' : '') + '</tr>';
    tbody.innerHTML = r.datos.map(fila => {
        let tds = cols.map(c => `<td>${esc(fila[c])}</td>`).join('');
        if (esVenta) tds += `<td><button class="btn-tabla" onclick="verDetalle(${fila.id_Venta})">Ver detalle</button></td>`;
        return `<tr>${tds}</tr>`;
    }).join('');
}

async function verDetalle(idVenta) {
    const r = await enviarAccion(API, { accion: 'detalle_venta', id: idVenta });
    if (!r.ok) { alertaError(r.mensaje); return; }
    let html = '<div style="text-align:left;font-size:13px;">';
    html += '<b>Productos</b><br>';
    html += r.detalles.map(d => `${esc(d.Producto)} x${d.Cantidad} ($${Number(d.Precio_unitario).toLocaleString('es-CO')})`).join('<br>') || 'Sin productos';
    html += '<br><br><b>Pagos</b><br>';
    html += r.pagos.map(p => `${esc(p.Metodo)}: $${Number(p.Valor).toLocaleString('es-CO')}`).join('<br>') || 'Sin pagos';
    html += '</div>';
    Swal.fire({ title: 'Venta N° ' + idVenta, html: html, confirmButtonColor: '#C43670' });
}

init();
</script>

<?php require __DIR__ . '/../includes/pie.php'; ?>
