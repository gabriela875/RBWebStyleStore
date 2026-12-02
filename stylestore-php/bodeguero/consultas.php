<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Consultas del Bodeguero: las entradas de mercancia, con filtro por rango de fechas.
require_once __DIR__ . '/../includes/proteger.php';
protegerPagina('Bodeguero');

$tituloPagina = 'Consultas';
$subtituloPagina = 'Entradas de mercancía';
$itemActivo = 'consultas';
$base = defined('URL_BASE') ? URL_BASE : '';
require __DIR__ . '/../includes/encabezado.php';
?>

<div class="card">
    <div class="card-titulo">Entradas de mercancía</div>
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
            <thead><tr><th>#</th><th>Fecha</th><th>Proveedor</th><th>Empleado</th></tr></thead>
            <tbody id="t-entradas"><tr><td colspan="4" class="sin-datos">Cargando...</td></tr></tbody>
        </table>
    </div>
</div>

<script src="<?= $base ?>/libs/jspdf/jspdf.min.js"></script>
<script src="<?= $base ?>/libs/jspdf/jspdf.plugin.autotable.min.js"></script>
<script src="<?= $base ?>/assets/js/pdf.js"></script>
<script>
const API_C = '<?= $base ?>/api/consultas.php';
let ultimas = [];
function escC(t){ const d=document.createElement('div'); d.textContent=t??''; return d.innerHTML; }

async function cargar() {
    const desde = document.getElementById('f-desde').value;
    const hasta = document.getElementById('f-hasta').value;
    if ((desde && !hasta) || (!desde && hasta)) { alertaError('Indica ambas fechas o ninguna'); return; }
    if (desde && hasta && hasta < desde) { alertaError('La fecha fin no puede ser anterior a la de inicio'); return; }

    const r = await enviarAccion(API_C, { accion: 'entradas', desde, hasta });
    const tb = document.getElementById('t-entradas');
    if (!r.ok) { tb.innerHTML = `<tr><td colspan="4" class="sin-datos">${escC(r.mensaje||'Error')}</td></tr>`; return; }
    ultimas = r.datos;
    document.getElementById('btn-pdf').disabled = r.datos.length === 0;
    if (r.datos.length === 0) { tb.innerHTML = '<tr><td colspan="4" class="sin-datos">No hay entradas en ese periodo</td></tr>'; return; }
    tb.innerHTML = r.datos.map(e => `<tr><td>${e.id_Entrada}</td><td>${escC(e.Fecha)}</td><td>${escC(e.Proveedor)}</td><td>${escC(e.Empleado)}</td></tr>`).join('');
}

function descargar() {
    if (ultimas.length === 0) return;
    const columnas = [
        { title: '#', dataKey: 'id_Entrada' }, { title: 'Fecha', dataKey: 'Fecha' },
        { title: 'Proveedor', dataKey: 'Proveedor' }, { title: 'Empleado', dataKey: 'Empleado' }
    ];
    const enc = ['Generado: ' + new Date().toLocaleString('es-CO'), 'Entradas: ' + ultimas.length];
    descargarPDF('StyleStore - Entradas de mercancia', columnas, ultimas, 'entradas.pdf', enc);
}

cargar();
</script>

<?php require __DIR__ . '/../includes/pie.php'; ?>
