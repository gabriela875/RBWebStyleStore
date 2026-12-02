<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Recibo de una venta Completada. Lo puede ver el vendedor dueno de la venta o el Administrador.
require_once __DIR__ . '/includes/proteger.php';
require_once __DIR__ . '/funciones/ventas.php';
protegerPagina(['Administrador', 'Vendedor']);

$base = defined('URL_BASE') ? URL_BASE : '';
$idVenta = (int)($_GET['id'] ?? 0);

$pdo = conectar();
$venta = $idVenta > 0 ? buscarVenta($pdo, $idVenta) : null;

$error = null;
if (!$venta) {
    $error = 'La venta no existe.';
} elseif ($venta['Estado'] !== 'Completada') {
    // Solo entrego recibo de ventas que ya se completaron
    $error = 'Solo se puede ver el recibo de ventas completadas.';
} elseif (empleadoActivoCargo() === 'Vendedor' && (int)$venta['id_Empleado'] !== empleadoActivoId()) {
    // El vendedor no puede ver recibos de ventas de otros
    $error = 'No tiene permiso para ver este recibo.';
}

if (!$error) {
    $detalles = detallesVenta($pdo, $idVenta);
    $pagos    = pagosVenta($pdo, $idVenta);
    $totalPagado = 0;
    $totalCambio = 0;
    foreach ($pagos as $pg) { $totalPagado += (float)$pg['Valor']; $totalCambio += (float)$pg['Cambio']; }
}

function cop($v) { return '$' . number_format((float)$v, 0, ',', '.'); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Recibo de venta</title>
    <link rel="stylesheet" href="<?= $base ?>/assets/css/estilos.css" />
    <link rel="stylesheet" href="<?= $base ?>/assets/css/vistas.css" />
    <style>
        body { background: var(--crema-clara); padding: 32px; }
        .recibo { max-width: 720px; margin: 0 auto; }
        .recibo-datos { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 24px; font-size: 13px; margin-bottom: 20px; }
        .recibo-datos b { color: var(--texto-suave); font-weight: 400; }
        .recibo-total { text-align: right; font-size: 16px; margin-top: 16px; }
    </style>
</head>
<body>
<div class="recibo">
<?php if ($error): ?>
    <div class="card"><div class="mensaje-error"><?= htmlspecialchars($error) ?></div>
        <a class="btn-secundario" href="<?= $base ?>/index.php">Volver</a></div>
<?php else: ?>
    <div class="card">
        <div class="bienvenida-banda" style="margin-bottom:24px;">
            <div class="bienvenida-nombre">StyleStore</div>
            <div class="bienvenida-fecha">Recibo de venta N° <?= (int)$venta['id_Venta'] ?></div>
        </div>

        <div class="recibo-datos">
            <div><b>Fecha y hora:</b> <?= htmlspecialchars($venta['Fecha_hora']) ?></div>
            <div><b>Vendedor:</b> <?= htmlspecialchars($venta['Empleado']) ?></div>
            <div><b>Cliente:</b> <?= htmlspecialchars($venta['Cliente']) ?></div>
            <div><b>Documento:</b> <?= htmlspecialchars($venta['ClienteDocumento']) ?></div>
        </div>

        <div class="card-titulo">Productos</div>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr><th>Producto</th><th>Talla</th><th>Color</th><th>Cant.</th>
                        <th>Precio unit.</th><th>Descuento</th><th>Subtotal</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($detalles as $d): ?>
                    <tr>
                        <td><?= htmlspecialchars($d['Producto']) ?></td>
                        <td><?= htmlspecialchars($d['Talla']) ?></td>
                        <td><?= htmlspecialchars($d['Color']) ?></td>
                        <td><?= (int)$d['Cantidad'] ?></td>
                        <td><?= cop($d['Precio_unitario']) ?></td>
                        <td><?= $d['Descuento_aplicado'] !== null ? cop($d['Descuento_aplicado']) : '-' ?></td>
                        <td><?= cop($d['Subtotal']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="recibo-total"><b>Total:</b> <?= cop($venta['Total']) ?></div>

        <hr class="separador" />
        <div class="card-titulo">Pagos</div>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead><tr><th>Método</th><th>Referencia</th><th>Valor</th></tr></thead>
                <tbody>
                    <?php foreach ($pagos as $pg): ?>
                    <tr>
                        <td><?= htmlspecialchars($pg['Metodo']) ?></td>
                        <td><?= htmlspecialchars($pg['Referencia'] ?? '-') ?></td>
                        <td><?= cop($pg['Valor']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="recibo-total">
            <div><b>Pagado:</b> <?= cop($totalPagado) ?></div>
            <div><b>Cambio:</b> <?= cop($totalCambio) ?></div>
        </div>

        <div class="btn-grupo">
            <button type="button" class="btn-primario" onclick="descargarReciboPDF()">Descargar PDF</button>
            <a class="btn-secundario" href="<?= $base ?>/<?= empleadoActivoCargo() === 'Administrador' ? 'admin/ventas.php' : 'vendedor/ventas.php' ?>">Volver a ventas</a>
        </div>
    </div>
<?php endif; ?>
</div>

<?php if (!$error): ?>
<!-- jsPDF 1.2.4 + AutoTable 2.3.2 locales -->
<script src="<?= $base ?>/libs/jspdf/jspdf.min.js"></script>
<script src="<?= $base ?>/libs/jspdf/jspdf.plugin.autotable.min.js"></script>
<script src="<?= $base ?>/assets/js/pdf.js"></script>
<script>
// Los datos los entrega PHP con json_encode para no romper el PDF con comillas
var reciboVenta = <?= json_encode($venta) ?>;
var reciboDetalles = <?= json_encode($detalles) ?>;
var reciboPagos = <?= json_encode($pagos) ?>;
var reciboTotalPagado = <?= json_encode($totalPagado) ?>;
var reciboTotalCambio = <?= json_encode($totalCambio) ?>;

function cop(v) { return '$' + Number(v || 0).toLocaleString('es-CO'); }

function descargarReciboPDF() {
    var columnas = [
        { title: 'Producto', dataKey: 'Producto' },
        { title: 'Talla', dataKey: 'Talla' },
        { title: 'Color', dataKey: 'Color' },
        { title: 'Cant.', dataKey: 'Cantidad' },
        { title: 'Precio', dataKey: 'Precio' },
        { title: 'Descuento', dataKey: 'Descuento' },
        { title: 'Subtotal', dataKey: 'Subtotal' }
    ];
    var filas = reciboDetalles.map(function (d) {
        return {
            Producto: d.Producto, Talla: d.Talla, Color: d.Color, Cantidad: d.Cantidad,
            Precio: cop(d.Precio_unitario),
            Descuento: d.Descuento_aplicado !== null ? cop(d.Descuento_aplicado) : '-',
            Subtotal: cop(d.Subtotal)
        };
    });

    var encabezado = [
        'Recibo N: ' + reciboVenta.id_Venta,
        'Fecha: ' + reciboVenta.Fecha_hora,
        'Cliente: ' + reciboVenta.Cliente + ' (' + reciboVenta.ClienteDocumento + ')',
        'Vendedor: ' + reciboVenta.Empleado
    ];

    var pdf = new jsPDF();
    pdf.setFontSize(14);
    pdf.text(20, 20, 'StyleStore - Recibo de venta');
    pdf.setFontSize(10);
    var y = 28;
    for (var i = 0; i < encabezado.length; i++) { pdf.text(20, y, encabezado[i]); y += 6; }

    pdf.autoTable(columnas, filas, { margin: { top: y + 2 } });

    // Tabla de pagos y totales debajo de la de productos
    var yPagos = pdf.autoTable.previous.finalY + 10;
    pdf.text(20, yPagos, 'Total: ' + cop(reciboVenta.Total));
    var colPagos = [
        { title: 'Metodo', dataKey: 'Metodo' },
        { title: 'Referencia', dataKey: 'Referencia' },
        { title: 'Valor', dataKey: 'Valor' }
    ];
    var filasPagos = reciboPagos.map(function (p) {
        return { Metodo: p.Metodo, Referencia: p.Referencia || '-', Valor: cop(p.Valor) };
    });
    pdf.autoTable(colPagos, filasPagos, { margin: { top: yPagos + 6 } });

    var yFin = pdf.autoTable.previous.finalY + 8;
    pdf.text(20, yFin, 'Pagado: ' + cop(reciboTotalPagado));
    pdf.text(20, yFin + 6, 'Cambio: ' + cop(reciboTotalCambio));

    pdf.save('recibo-venta-' + reciboVenta.id_Venta + '.pdf');
}
</script>
<?php endif; ?>
</body>
</html>
