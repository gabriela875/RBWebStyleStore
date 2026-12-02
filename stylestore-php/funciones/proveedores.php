<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Manejo el CRUD de proveedores; esto solo lo usa el Administrador.

require_once __DIR__ . '/../config/conexion.php';

// Listo proveedores con su estado. Admite buscar por nombre/correo/telefono y filtrar por estado.
function listarProveedores($pdo, $buscar = '', $estado = '') {
    $sql = "SELECT p.id_Proveedor, p.Nombre, p.Telefono, p.Correo,
                   ep.Nombre AS Estado
            FROM proveedor p
            JOIN estado_proveedor ep ON ep.id_Estado_Prov = p.id_Estado_Prov";
    $cond = [];
    $params = [];
    if (trim($buscar) !== '') {
        $cond[] = "(p.Nombre LIKE :b1 OR p.Correo LIKE :b2 OR p.Telefono LIKE :b3)";
        $like = '%' . trim($buscar) . '%';
        $params[':b1'] = $like; $params[':b2'] = $like; $params[':b3'] = $like;
    }
    if ($estado !== '') {
        $cond[] = "ep.Nombre = :estado";
        $params[':estado'] = $estado;
    }
    if ($cond) {
        $sql .= " WHERE " . implode(' AND ', $cond);
    }
    $sql .= " ORDER BY p.Nombre";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Solo los proveedores Activos; los uso para los selectores de productos y entradas.
function listarProveedoresActivos($pdo) {
    $sql = "SELECT p.id_Proveedor, p.Nombre
            FROM proveedor p
            JOIN estado_proveedor ep ON ep.id_Estado_Prov = p.id_Estado_Prov
            WHERE ep.Nombre = 'Activo'
            ORDER BY p.Nombre";
    return $pdo->query($sql)->fetchAll();
}

function buscarProveedor($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM proveedor WHERE id_Proveedor = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

// Registro un proveedor exigiendo que su nombre y su correo sean unicos. Nace Activo.
function registrarProveedor($pdo, $datos) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM proveedor WHERE Nombre = :nombre");
    $stmt->execute([':nombre' => $datos['nombre']]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Ya existe un proveedor con ese nombre');
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM proveedor WHERE Correo = :correo");
    $stmt->execute([':correo' => $datos['correo']]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Ya existe un proveedor con ese correo');
    }

    $pdo->prepare("INSERT INTO proveedor (Nombre, Telefono, Correo, id_Estado_Prov)
                   VALUES (:nombre, :telefono, :correo,
                     (SELECT id_Estado_Prov FROM estado_proveedor WHERE Nombre = 'Activo'))")
        ->execute([
            ':nombre'   => $datos['nombre'],
            ':telefono' => $datos['telefono'],
            ':correo'   => $datos['correo'],
        ]);
}

// Edito un proveedor validando la unicidad contra los OTROS, sin contar al que estoy editando.
function editarProveedor($pdo, $datos) {
    $id = $datos['id_Proveedor'];
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM proveedor WHERE Nombre = :nombre AND id_Proveedor <> :id");
    $stmt->execute([':nombre' => $datos['nombre'], ':id' => $id]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Ya existe otro proveedor con ese nombre');
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM proveedor WHERE Correo = :correo AND id_Proveedor <> :id");
    $stmt->execute([':correo' => $datos['correo'], ':id' => $id]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Ya existe otro proveedor con ese correo');
    }

    $pdo->prepare("UPDATE proveedor SET Nombre = :nombre, Telefono = :telefono, Correo = :correo
                   WHERE id_Proveedor = :id")
        ->execute([
            ':nombre'   => $datos['nombre'],
            ':telefono' => $datos['telefono'],
            ':correo'   => $datos['correo'],
            ':id'       => $id,
        ]);
}

// Baja logica: dejo el proveedor Inactivo para que no aparezca en los selectores.
function desactivarProveedor($pdo, $id) {
    $pdo->prepare("UPDATE proveedor SET id_Estado_Prov =
                     (SELECT id_Estado_Prov FROM estado_proveedor WHERE Nombre = 'Inactivo')
                   WHERE id_Proveedor = :id")
        ->execute([':id' => $id]);
}

function activarProveedor($pdo, $id) {
    $pdo->prepare("UPDATE proveedor SET id_Estado_Prov =
                     (SELECT id_Estado_Prov FROM estado_proveedor WHERE Nombre = 'Activo')
                   WHERE id_Proveedor = :id")
        ->execute([':id' => $id]);
}
