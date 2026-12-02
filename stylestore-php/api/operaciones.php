<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Consulta (solo lectura) de las tablas de operaciones. Solo Administrador.
require_once __DIR__ . '/../includes/proteger.php';
require_once __DIR__ . '/../includes/errores.php';
require_once __DIR__ . '/../funciones/operaciones.php';
require_once __DIR__ . '/../funciones/ventas.php';

protegerApi('Administrador');

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
$clave  = $_POST['operacion'] ?? $_GET['operacion'] ?? '';

try {
    $pdo = conectar();

    switch ($accion) {

        case 'lista':
            $ops = [];
            foreach (operacionesPermitidas() as $k => $et) { $ops[] = ['clave' => $k, 'etiqueta' => $et]; }
            echo json_encode(['ok' => true, 'datos' => $ops]);
            break;

        case 'listar':
            $buscar = trim($_POST['buscar'] ?? $_GET['buscar'] ?? '');
            echo json_encode(['ok' => true, 'datos' => listarOperacion($pdo, $clave, $buscar)]);
            break;

        case 'detalle_venta':
            // Detalle completo de una venta: sus productos y sus pagos
            $idVenta = (int)($_POST['id'] ?? 0);
            echo json_encode([
                'ok' => true,
                'cabecera' => buscarVenta($pdo, $idVenta),
                'detalles' => detallesVenta($pdo, $idVenta),
                'pagos'    => pagosVenta($pdo, $idVenta),
            ]);
            break;

        default:
            echo json_encode(['ok' => false, 'mensaje' => 'Acción no válida']);
    }

} catch (PDOException $e) {
    echo json_encode(respuestaErrorBD($e, 'operaciones/' . $accion));
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}
