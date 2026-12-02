<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Endpoint AJAX de consultas (reportes) que responde en JSON; cada rol ve solo lo que le toca.
require_once __DIR__ . '/../includes/proteger.php';
require_once __DIR__ . '/../includes/validaciones.php';
require_once __DIR__ . '/../includes/errores.php';
require_once __DIR__ . '/../funciones/consultas.php';

protegerApi(['Administrador', 'Vendedor', 'Bodeguero']);

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
$cargo  = empleadoActivoCargo();
$yo     = empleadoActivoId();

// Defino que consulta puede ver cada rol
$permisos = [
    'Administrador' => ['mis_ventas', 'todas_ventas', 'anulaciones', 'vencidas', 'entradas'],
    'Vendedor'      => ['mis_ventas'],
    'Bodeguero'     => ['entradas'],
];
if (!in_array($accion, $permisos[$cargo] ?? [], true)) {
    echo json_encode(['ok' => false, 'mensaje' => 'No tiene permiso para esta consulta']);
    exit;
}

// Reviso el rango de fechas opcional (lo usan las consultas del vendedor y del bodeguero).
$desde = trim($_POST['desde'] ?? '');
$hasta = trim($_POST['hasta'] ?? '');
if ($desde !== '' || $hasta !== '') {
    if (!fechaValida($desde) || !fechaValida($hasta)) {
        echo json_encode(['ok' => false, 'mensaje' => 'Debe indicar un rango de fechas válido']);
        exit;
    }
    if ($hasta < $desde) {
        echo json_encode(['ok' => false, 'mensaje' => 'La fecha fin no puede ser anterior a la fecha inicio']);
        exit;
    }
}

try {
    $pdo = conectar();

    switch ($accion) {
        case 'mis_ventas':
            echo json_encode(['ok' => true, 'datos' => consultarMisVentasRango($pdo, $yo, $desde, $hasta)]);
            break;
        case 'todas_ventas':
            echo json_encode(['ok' => true, 'datos' => listarVentas($pdo)]);
            break;
        case 'anulaciones':
            echo json_encode(['ok' => true, 'datos' => listarAnulaciones($pdo)]);
            break;
        case 'vencidas':
            echo json_encode(['ok' => true, 'datos' => consultarVentasVencidas($pdo)]);
            break;
        case 'entradas':
            echo json_encode(['ok' => true, 'datos' => consultarEntradasRango($pdo, $desde, $hasta)]);
            break;
        default:
            echo json_encode(['ok' => false, 'mensaje' => 'Acción no válida']);
    }

} catch (PDOException $e) {
    echo json_encode(respuestaErrorBD($e, 'consultas/' . $accion));
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}
