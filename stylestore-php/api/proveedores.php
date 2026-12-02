<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Endpoint AJAX de proveedores que responde en JSON; solo lo dejo entrar al Administrador.
require_once __DIR__ . '/../includes/proteger.php';
require_once __DIR__ . '/../includes/validaciones.php';
require_once __DIR__ . '/../includes/errores.php';
require_once __DIR__ . '/../funciones/proveedores.php';

protegerApi('Administrador');

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

try {
    $pdo = conectar();

    switch ($accion) {

        case 'listar':
            $buscar = trim($_POST['buscar'] ?? $_GET['buscar'] ?? '');
            $estado = trim($_POST['estado'] ?? $_GET['estado'] ?? '');
            echo json_encode(['ok' => true, 'datos' => listarProveedores($pdo, $buscar, $estado)]);
            break;

        case 'obtener':
            $p = buscarProveedor($pdo, (int)($_POST['id'] ?? $_GET['id'] ?? 0));
            echo $p
                ? json_encode(['ok' => true, 'datos' => $p])
                : json_encode(['ok' => false, 'mensaje' => 'Proveedor no encontrado']);
            break;

        case 'crear':
        case 'editar':
            $datos = [
                'nombre'   => trim($_POST['nombre'] ?? ''),
                'telefono' => trim($_POST['telefono'] ?? ''),
                'correo'   => trim($_POST['correo'] ?? ''),
            ];
            $error = primerError([
                ['condicion' => requerido($datos['nombre']),                                      'mensaje' => 'El nombre es obligatorio'],
                ['condicion' => requerido($datos['telefono']) && soloNumeros($datos['telefono']), 'mensaje' => 'El teléfono solo puede contener números'],
                ['condicion' => emailValido($datos['correo']),                                    'mensaje' => 'El correo no tiene un formato válido'],
            ]);
            if ($error) { echo json_encode(['ok' => false, 'mensaje' => $error]); break; }

            if ($accion === 'crear') {
                registrarProveedor($pdo, $datos);
                echo json_encode(['ok' => true, 'mensaje' => 'Proveedor registrado correctamente']);
            } else {
                $datos['id_Proveedor'] = (int)($_POST['id_Proveedor'] ?? 0);
                editarProveedor($pdo, $datos);
                echo json_encode(['ok' => true, 'mensaje' => 'Proveedor actualizado correctamente']);
            }
            break;

        case 'activar':
            activarProveedor($pdo, (int)($_POST['id'] ?? 0));
            echo json_encode(['ok' => true, 'mensaje' => 'Proveedor activado correctamente']);
            break;

        case 'desactivar':
            desactivarProveedor($pdo, (int)($_POST['id'] ?? 0));
            echo json_encode(['ok' => true, 'mensaje' => 'Proveedor desactivado correctamente']);
            break;

        default:
            echo json_encode(['ok' => false, 'mensaje' => 'Acción no válida']);
    }

} catch (PDOException $e) {
    echo json_encode(respuestaErrorBD($e, 'proveedores/' . $accion));
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}
