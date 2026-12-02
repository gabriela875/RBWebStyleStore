<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Endpoint de catalogos del Administrador. La clave del catalogo se valida contra la lista blanca.
require_once __DIR__ . '/../includes/proteger.php';
require_once __DIR__ . '/../includes/errores.php';
require_once __DIR__ . '/../funciones/catalogos.php';

protegerApi('Administrador');

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
$clave  = $_POST['catalogo'] ?? $_GET['catalogo'] ?? '';

try {
    $pdo = conectar();

    switch ($accion) {

        case 'lista':
            // Devuelvo las opciones de catalogo disponibles (clave + etiqueta) para el selector
            $ops = [];
            foreach (catalogosPermitidos() as $k => $d) {
                $ops[] = ['clave' => $k, 'etiqueta' => $d['etiqueta']];
            }
            echo json_encode(['ok' => true, 'datos' => $ops]);
            break;

        case 'listar':
            $buscar = trim($_POST['buscar'] ?? $_GET['buscar'] ?? '');
            echo json_encode(['ok' => true, 'datos' => listarCatalogo($pdo, $clave, $buscar)]);
            break;

        case 'obtener':
            $v = obtenerValorCatalogo($pdo, $clave, (int)($_POST['id'] ?? 0));
            echo $v
                ? json_encode(['ok' => true, 'datos' => $v])
                : json_encode(['ok' => false, 'mensaje' => 'Valor no encontrado']);
            break;

        case 'crear':
            crearValorCatalogo($pdo, $clave, $_POST['nombre'] ?? '');
            echo json_encode(['ok' => true, 'mensaje' => 'Valor agregado correctamente']);
            break;

        case 'editar':
            editarValorCatalogo($pdo, $clave, (int)($_POST['id'] ?? 0), $_POST['nombre'] ?? '');
            echo json_encode(['ok' => true, 'mensaje' => 'Valor actualizado correctamente']);
            break;

        default:
            echo json_encode(['ok' => false, 'mensaje' => 'Acción no válida']);
    }

} catch (PDOException $e) {
    echo json_encode(respuestaErrorBD($e, 'catalogos/' . $accion));
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}
