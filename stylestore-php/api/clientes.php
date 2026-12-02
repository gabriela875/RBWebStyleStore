<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Endpoint AJAX de clientes que responde en JSON; solo lo dejo entrar al Administrador.
require_once __DIR__ . '/../includes/proteger.php';
require_once __DIR__ . '/../includes/validaciones.php';
require_once __DIR__ . '/../includes/errores.php';
require_once __DIR__ . '/../funciones/clientes.php';

protegerApi('Administrador');

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

try {
    $pdo = conectar();

    switch ($accion) {

        case 'listar':
            $buscar = trim($_POST['buscar'] ?? $_GET['buscar'] ?? '');
            echo json_encode(['ok' => true, 'datos' => listarClientes($pdo, $buscar)]);
            break;

        case 'tipos_documento':
            echo json_encode(['ok' => true, 'datos' => listarTiposDocumento($pdo)]);
            break;

        case 'obtener':
            $c = buscarCliente($pdo, (int)($_POST['id'] ?? $_GET['id'] ?? 0));
            echo $c
                ? json_encode(['ok' => true, 'datos' => $c])
                : json_encode(['ok' => false, 'mensaje' => 'Cliente no encontrado']);
            break;

        case 'crear':
            $datos = [
                'id_Tipo_Doc' => (int)($_POST['id_Tipo_Doc'] ?? 0),
                'documento'   => trim($_POST['documento'] ?? ''),
                'nombre'      => trim($_POST['nombre'] ?? ''),
                'apellido'    => trim($_POST['apellido'] ?? ''),
                'correo'      => trim($_POST['correo'] ?? ''),
            ];
            $error = primerError([
                ['condicion' => $datos['id_Tipo_Doc'] > 0,                                        'mensaje' => 'Debe seleccionar el tipo de documento'],
                ['condicion' => requerido($datos['documento']) && soloNumeros($datos['documento']),'mensaje' => 'El documento solo puede contener números'],
                ['condicion' => requerido($datos['nombre']) && soloLetras($datos['nombre']),       'mensaje' => 'El nombre solo puede contener letras'],
                ['condicion' => requerido($datos['apellido']) && soloLetras($datos['apellido']),   'mensaje' => 'El apellido solo puede contener letras'],
                ['condicion' => $datos['correo'] === '' || emailValido($datos['correo']),          'mensaje' => 'El correo no tiene un formato válido'],
            ]);
            if ($error) { echo json_encode(['ok' => false, 'mensaje' => $error]); break; }
            registrarCliente($pdo, $datos);
            echo json_encode(['ok' => true, 'mensaje' => 'Cliente registrado correctamente']);
            break;

        case 'editar':
            $datos = [
                'id_Cliente'  => (int)($_POST['id_Cliente'] ?? 0),
                'id_Tipo_Doc' => (int)($_POST['id_Tipo_Doc'] ?? 0),
                'nombre'      => trim($_POST['nombre'] ?? ''),
                'apellido'    => trim($_POST['apellido'] ?? ''),
                'correo'      => trim($_POST['correo'] ?? ''),
            ];
            $error = primerError([
                ['condicion' => $datos['id_Tipo_Doc'] > 0,                                       'mensaje' => 'Debe seleccionar el tipo de documento'],
                ['condicion' => requerido($datos['nombre']) && soloLetras($datos['nombre']),     'mensaje' => 'El nombre solo puede contener letras'],
                ['condicion' => requerido($datos['apellido']) && soloLetras($datos['apellido']), 'mensaje' => 'El apellido solo puede contener letras'],
                ['condicion' => $datos['correo'] === '' || emailValido($datos['correo']),        'mensaje' => 'El correo no tiene un formato válido'],
            ]);
            if ($error) { echo json_encode(['ok' => false, 'mensaje' => $error]); break; }
            editarCliente($pdo, $datos);
            echo json_encode(['ok' => true, 'mensaje' => 'Cliente actualizado correctamente']);
            break;

        default:
            echo json_encode(['ok' => false, 'mensaje' => 'Acción no válida']);
    }

} catch (PDOException $e) {
    echo json_encode(respuestaErrorBD($e, 'clientes/' . $accion));
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}
