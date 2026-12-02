<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Manejo el CRUD de empleados (los usuarios del sistema); esto solo lo usa el Administrador.


require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/auth.php'; // para desbloquearCuenta()

// Listo los empleados resolviendo su cargo y sus estados. Admite buscar y filtrar por estado.
function listarEmpleados($pdo, $buscar = '', $estado = '') {
    $sql = "SELECT e.id_Empleado, e.Num_Documento, e.Nombre, e.Apellido, e.Correo, e.Usuario,
                   e.Intentos_fallidos, c.Tipo AS Cargo,
                   ee.Nombre AS EstadoEmpleado, eb.Nombre AS EstadoBloqueo
            FROM empleados e
            JOIN cargo c            ON c.id_Cargo = e.id_Cargo
            JOIN estado_empleado ee ON ee.id_Estado_Emp = e.id_Estado_Emp
            JOIN estado_bloqueo eb  ON eb.id_Estado_Bloq = e.id_Estado_Bloq";
    $cond = [];
    $params = [];
    if (trim($buscar) !== '') {
        $cond[] = "(e.Nombre LIKE :b1 OR e.Apellido LIKE :b2 OR e.Usuario LIKE :b3 OR e.Num_Documento LIKE :b4)";
        $like = '%' . trim($buscar) . '%';
        $params[':b1'] = $like; $params[':b2'] = $like; $params[':b3'] = $like; $params[':b4'] = $like;
    }
    if ($estado !== '') {
        $cond[] = "ee.Nombre = :estado";
        $params[':estado'] = $estado;
    }
    if ($cond) {
        $sql .= " WHERE " . implode(' AND ', $cond);
    }
    $sql .= " ORDER BY e.Apellido";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Busco un empleado por id para cargar el formulario de edicion.
function buscarEmpleado($pdo, $id) {
    $stmt = $pdo->prepare("SELECT e.*, c.Tipo AS Cargo FROM empleados e
                           JOIN cargo c ON c.id_Cargo = e.id_Cargo
                           WHERE e.id_Empleado = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

// Lista de cargos para el formulario
function listarCargos($pdo) {
    return $pdo->query("SELECT id_Cargo, Tipo FROM cargo ORDER BY id_Cargo")->fetchAll();
}

// Registro un empleado y lo dejo Activo y Desbloqueado.
function registrarEmpleado($pdo, $datos) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM empleados WHERE Num_Documento = :doc");
    $stmt->execute([':doc' => $datos['documento']]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Ya existe un empleado con ese documento');
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM empleados WHERE Usuario = :usuario");
    $stmt->execute([':usuario' => $datos['usuario']]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('El usuario ya está en uso');
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM empleados WHERE Correo = :correo");
    $stmt->execute([':correo' => $datos['correo']]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Ya existe un empleado con ese correo');
    }

    $sql = "INSERT INTO empleados
                (Num_Documento, Nombre, Apellido, Correo, Usuario, Contrasena,
                 Intentos_fallidos, id_Cargo, id_Estado_Emp, id_Estado_Bloq)
            VALUES
                (:doc, :nombre, :apellido, :correo, :usuario, :hash, 0, :cargo,
                 (SELECT id_Estado_Emp FROM estado_empleado WHERE Nombre = 'Activo'),
                 (SELECT id_Estado_Bloq FROM estado_bloqueo WHERE Nombre = 'Desbloqueado'))";
    $pdo->prepare($sql)->execute([
        ':doc'      => $datos['documento'],
        ':nombre'   => $datos['nombre'],
        ':apellido' => $datos['apellido'],
        ':correo'   => $datos['correo'],
        ':usuario'  => $datos['usuario'],
        ':hash'     => password_hash($datos['contrasena'], PASSWORD_DEFAULT),
        ':cargo'    => $datos['id_Cargo'],
    ]);
}

// Edito los datos de un empleado sin tocar su contrasena.
function editarEmpleado($pdo, $datos) {
    $id = $datos['id_Empleado'];
    // Reviso duplicados contra los OTROS empleados, excluyendo al que estoy editando
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM empleados WHERE Num_Documento = :doc AND id_Empleado <> :id");
    $stmt->execute([':doc' => $datos['documento'], ':id' => $id]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Ya existe otro empleado con ese documento');
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM empleados WHERE Usuario = :usuario AND id_Empleado <> :id");
    $stmt->execute([':usuario' => $datos['usuario'], ':id' => $id]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('El usuario ya está en uso');
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM empleados WHERE Correo = :correo AND id_Empleado <> :id");
    $stmt->execute([':correo' => $datos['correo'], ':id' => $id]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Ya existe otro empleado con ese correo');
    }

    $pdo->prepare("UPDATE empleados SET Num_Documento = :doc, Nombre = :nombre, Apellido = :apellido,
                     Correo = :correo, Usuario = :usuario, id_Cargo = :cargo
                   WHERE id_Empleado = :id")
        ->execute([
            ':doc'      => $datos['documento'],
            ':nombre'   => $datos['nombre'],
            ':apellido' => $datos['apellido'],
            ':correo'   => $datos['correo'],
            ':usuario'  => $datos['usuario'],
            ':cargo'    => $datos['id_Cargo'],
            ':id'       => $id,
        ]);
}

// Cuento las ventas pendientes del empleado para decidir si puedo desactivarlo.
function empleadoTieneVentasPendientes($pdo, $id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM venta v
                           JOIN estado_venta ev ON ev.id_Estado_Venta = v.id_Estado_Venta
                           WHERE v.id_Empleado = :id AND ev.Nombre = 'Pendiente'");
    $stmt->execute([':id' => $id]);
    return $stmt->fetchColumn() > 0;
}

// Desactivo un empleado, pero no lo permito si todavia tiene ventas pendientes.
function desactivarEmpleado($pdo, $id) {
    if (empleadoTieneVentasPendientes($pdo, $id)) {
        throw new Exception('El empleado tiene ventas pendientes. Anúlelas antes de desactivarlo');
    }
    $pdo->prepare("UPDATE empleados SET id_Estado_Emp =
                     (SELECT id_Estado_Emp FROM estado_empleado WHERE Nombre = 'Inactivo')
                   WHERE id_Empleado = :id")
        ->execute([':id' => $id]);
}

function activarEmpleado($pdo, $id) {
    $pdo->prepare("UPDATE empleados SET id_Estado_Emp =
                     (SELECT id_Estado_Emp FROM estado_empleado WHERE Nombre = 'Activo')
                   WHERE id_Empleado = :id")
        ->execute([':id' => $id]);
}


