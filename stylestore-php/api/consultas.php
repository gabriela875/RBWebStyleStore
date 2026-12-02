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

try {
    $pdo = conectar();

    switch ($accion) {
        case 'mis_ventas':
            // Aqui devuelvo solo las ventas del empleado logueado, sea vendedor o admin
            echo json_encode(['ok' => true, 'datos' => listarVentas($pdo, $yo)]);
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
            echo json_encode(['ok' => true, 'datos' => consultarEntradas($pdo)]);
            break;
        default:
            echo json_encode(['ok' => false, 'mensaje' => 'Acción no válida']);
    }

} catch (PDOException $e) {
    echo json_encode(respuestaErrorBD($e, 'consultas/' . $accion));
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}
