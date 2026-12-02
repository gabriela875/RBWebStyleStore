<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Endpoint AJAX de entrada de mercancia que responde en JSON; lo uso Administrador y Bodeguero.
require_once __DIR__ . '/../includes/proteger.php';
require_once __DIR__ . '/../includes/validaciones.php';
require_once __DIR__ . '/../includes/errores.php';
require_once __DIR__ . '/../funciones/mercancia.php';
require_once __DIR__ . '/../funciones/productos.php';
require_once __DIR__ . '/../funciones/proveedores.php';

protegerApi(['Administrador', 'Bodeguero']);

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

try {
    $pdo = conectar();

    switch ($accion) {

        case 'catalogos':
            echo json_encode([
                'ok' => true,
                'proveedores' => listarProveedoresActivos($pdo),
                'productos'   => listarProductos($pdo),
                'tallas'      => tallas($pdo),
                'colores'     => colores($pdo),
            ]);
            break;

        case 'registrar':
            $idProveedor = (int)($_POST['id_Proveedor'] ?? 0);
            $detallesJson = $_POST['detalles'] ?? '[]';
            $detalles = json_decode($detallesJson, true);

            if ($idProveedor <= 0) { echo json_encode(['ok' => false, 'mensaje' => 'Debe seleccionar el proveedor']); break; }
            if (!is_array($detalles) || count($detalles) === 0) {
                echo json_encode(['ok' => false, 'mensaje' => 'Debe agregar al menos un producto a la entrada']); break;
            }

            registrarEntrada($pdo, $idProveedor, empleadoActivoId(), $detalles);
            echo json_encode(['ok' => true, 'mensaje' => 'Entrada registrada correctamente']);
            break;

        default:
            echo json_encode(['ok' => false, 'mensaje' => 'Acción no válida']);
    }

} catch (PDOException $e) {
    echo json_encode(respuestaErrorBD($e, 'mercancia/' . $accion));
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}
