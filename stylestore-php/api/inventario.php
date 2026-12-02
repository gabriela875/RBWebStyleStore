<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Endpoint AJAX de inventario que responde en JSON.
// La consulta la permito a Administrador y Bodeguero, pero el ajuste manual solo al Administrador.
require_once __DIR__ . '/../includes/proteger.php';
require_once __DIR__ . '/../includes/validaciones.php';
require_once __DIR__ . '/../includes/errores.php';
require_once __DIR__ . '/../funciones/inventario.php';

protegerApi(['Administrador', 'Bodeguero']);

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
$cargo  = empleadoActivoCargo();

try {
    $pdo = conectar();

    switch ($accion) {

        case 'consultar':
            $idProducto = (int)($_POST['id_Producto'] ?? $_GET['id_Producto'] ?? 0);
            if ($idProducto <= 0) { echo json_encode(['ok' => false, 'mensaje' => 'Debe seleccionar un producto']); break; }
            echo json_encode(['ok' => true, 'datos' => listarInventarioPorProducto($pdo, $idProducto)]);
            break;

        case 'ajustar':
            // Aunque entre el Bodeguero, solo dejo que el Administrador registre ajustes
            if ($cargo !== 'Administrador') {
                echo json_encode(['ok' => false, 'mensaje' => 'Solo el Administrador puede registrar ajustes']); break;
            }
            $idInventario = (int)($_POST['id_Inventario'] ?? 0);
            $cantidad     = $_POST['cantidad'] ?? '';
            $motivo       = trim($_POST['motivo'] ?? '');
            $error = primerError([
                ['condicion' => $idInventario > 0,              'mensaje' => 'Debe indicar el ID de inventario'],
                ['condicion' => is_numeric($cantidad) && (int)$cantidad != 0, 'mensaje' => 'La cantidad ajustada debe ser un número distinto de cero'],
                ['condicion' => requerido($motivo),             'mensaje' => 'El motivo es obligatorio'],
            ]);
            if ($error) { echo json_encode(['ok' => false, 'mensaje' => $error]); break; }
            registrarAjuste($pdo, $idInventario, (int)$cantidad, $motivo, empleadoActivoId());
            echo json_encode(['ok' => true, 'mensaje' => 'Ajuste registrado correctamente']);
            break;

        default:
            echo json_encode(['ok' => false, 'mensaje' => 'Acción no válida']);
    }

} catch (PDOException $e) {
    echo json_encode(respuestaErrorBD($e, 'inventario/' . $accion));
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}
