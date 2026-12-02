<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Consultas del Vendedor: aqui solo veo mis propias ventas, con filtro por rango de fechas.
require_once __DIR__ . '/../includes/proteger.php';
protegerPagina('Vendedor');

$tituloPagina = 'Consultas';
$subtituloPagina = 'Mis ventas';
$itemActivo = 'consultas';
$base = defined('URL_BASE') ? URL_BASE : '';
require __DIR__ . '/../includes/encabezado.php';
?>

<div class="card">
    <div class="card-titulo">Mis ventas</div>
    <div class="form-grid" style="margin-bottom:16px;">
        <div class="form-campo"><label class="form-label">Desde</label><input type="date" id="f-desde" class="form-input"></div>
        <div class="form-campo"><label class="form-label">Hasta</label><input type="date" id="f-hasta" class="form-input"></div>
        <div class="form-campo" style="align-self:end;">
            <div class="btn-grupo" style="margin-top:0;">
                <button type="button" class="btn-primario" onclick="cargar()">Filtrar</button>
                <button type="button" class="btn-secundario" id="btn-pdf" onclick="descargar()" disabled>Descargar PDF</button>
            </div>
        </div>
    </div>
    <div class="tabla-contenedor">
        <table class="tabla">
            <thead><tr><th>#</th><th>Fecha</th><th>Cliente</th><th>Total</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody id="t-ventas"><tr><td colspan="6" class="sin-datos">Cargando...</td></tr></tbody>
        </table>
    </div>
</div>

<script src="<?= $base ?>/libs/jspdf/jspdf.min.js"></script>
<script src="<?= $base ?>/libs/jspdf/jspdf.plugin.autotable.min.js"></script>
<script src="<?= $base ?>/assets/js/pdf.js"></script>
<script>
const BASE_URL = '<?= $base ?>';
const API_C = '<?= $base ?>/api/consultas.php';
let ultimas = [];
function escC(t){ const d=document.createElement('div'); d.textContent=t??''; return d.innerHTML; }
function cop(v){ return '$' + Number(v||0).toLocaleString('es-CO'); }
function badgeC(e){ const c = e==='Completada'?'badge-completada':e==='Anulada'?'badge-anulada':'badge-pendiente'; return `<span class="badge ${c}">${escC(e)}</span>`; }

async function cargar() {
    const desde = document.getElementById('f-desde').value;
    const hasta = document.getElementById('f-hasta').value;
    if ((desde && !hasta) || (!desde && hasta)) { alertaError('Indica ambas fechas o ninguna'); return; }
    if (desde && hasta && hasta < desde) { alertaError('La fecha fin no puede ser anterior a la de inicio'); return; }

    const r = await enviarAccion(API_C, { accion: 'mis_ventas', desde, hasta });
    const tb = document.getElementById('t-ventas');
    if (!r.ok) { tb.innerHTML = `<tr><td colspan="6" class="sin-datos">${escC(r.mensaje||'Error')}</td></tr>`; return; }
    ultimas = r.datos;
    document.getElementById('btn-pdf').disabled = r.datos.length === 0;
    if (r.datos.length === 0) { tb.innerHTML = '<tr><td colspan="6" class="sin-datos">No hay ventas en ese periodo</td></tr>'; return; }
    tb.innerHTML = r.datos.map(v => {
        const acc = v.Estado === 'Completada'
            ? `<a class="btn-tabla" href="${BASE_URL}/recibo.php?id=${v.id_Venta}">Ver recibo</a>` : '';
        return `<tr><td>${v.id_Venta}</td><td>${escC(v.Fecha_hora)}</td><td>${escC(v.Cliente)}</td><td>${cop(v.Total)}</td><td>${badgeC(v.Estado)}</td><td><div class="acciones">${acc}</div></td></tr>`;
    }).join('');
}

function descargar() {
    if (ultimas.length === 0) return;
    const columnas = [
        { title: '#', dataKey: 'id_Venta' }, { title: 'Fecha', dataKey: 'Fecha_hora' },
        { title: 'Cliente', dataKey: 'Cliente' }, { title: 'Total', dataKey: 'Total' },
        { title: 'Estado', dataKey: 'Estado' }
    ];
    const filas = ultimas.map(v => ({ id_Venta: v.id_Venta, Fecha_hora: v.Fecha_hora, Cliente: v.Cliente, Total: cop(v.Total), Estado: v.Estado }));
    const enc = ['Generado: ' + new Date().toLocaleString('es-CO'), 'Ventas: ' + ultimas.length];
    descargarPDF('StyleStore - Mis ventas', columnas, filas, 'mis-ventas.pdf', enc);
}

cargar();
</script>

<?php require __DIR__ . '/../includes/pie.php'; ?>
