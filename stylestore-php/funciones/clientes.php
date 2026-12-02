<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Manejo los clientes: el Administrador los consulta y edita, y el alta ocurre dentro de una venta.

require_once __DIR__ . '/../config/conexion.php';

// Listo los clientes resolviendo el nombre de su tipo de documento. Admite buscar por nombre o documento.
function listarClientes($pdo, $buscar = '') {
    $sql = "SELECT c.id_Cliente, c.Num_Documento, c.Nombre, c.Apellido, c.Correo,
                   c.id_Tipo_Doc, td.Nombre AS TipoDocumento
            FROM clientes c
            JOIN tipo_documento td ON td.id_Tipo_Doc = c.id_Tipo_Doc";
    $params = [];
    if (trim($buscar) !== '') {
        $sql .= " WHERE c.Nombre LIKE :b1 OR c.Apellido LIKE :b2 OR c.Num_Documento LIKE :b3";
        $like = '%' . trim($buscar) . '%';
        $params[':b1'] = $like; $params[':b2'] = $like; $params[':b3'] = $like;
    }
    $sql .= " ORDER BY c.Apellido";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function buscarCliente($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM clientes WHERE id_Cliente = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

// Busco un cliente por documento, que es lo que uso al vincularlo a una venta.
function buscarClientePorDocumento($pdo, $documento) {
    $stmt = $pdo->prepare("SELECT * FROM clientes WHERE Num_Documento = :doc");
    $stmt->execute([':doc' => $documento]);
    return $stmt->fetch() ?: null;
}

function listarTiposDocumento($pdo) {
    return $pdo->query("SELECT id_Tipo_Doc, Nombre FROM tipo_documento ORDER BY id_Tipo_Doc")->fetchAll();
}

// Registro un cliente exigiendo documento unico y devuelvo el id del nuevo.
function registrarCliente($pdo, $datos) {
    if (buscarClientePorDocumento($pdo, $datos['documento']) !== null) {
        throw new Exception('Ya existe un cliente con ese documento');
    }
    $pdo->prepare("INSERT INTO clientes (id_Tipo_Doc, Num_Documento, Nombre, Apellido, Correo)
                   VALUES (:tipo, :doc, :nombre, :apellido, :correo)")
        ->execute([
            ':tipo'     => $datos['id_Tipo_Doc'],
            ':doc'      => $datos['documento'],
            ':nombre'   => $datos['nombre'],
            ':apellido' => $datos['apellido'],
            ':correo'   => $datos['correo'] !== '' ? $datos['correo'] : null,
        ]);
    return (int)$pdo->lastInsertId();
}

// Edito un cliente pero no toco su documento porque, segun el manual, no se puede cambiar.
function editarCliente($pdo, $datos) {
    $pdo->prepare("UPDATE clientes SET id_Tipo_Doc = :tipo, Nombre = :nombre,
                     Apellido = :apellido, Correo = :correo
                   WHERE id_Cliente = :id")
        ->execute([
            ':tipo'     => $datos['id_Tipo_Doc'],
            ':nombre'   => $datos['nombre'],
            ':apellido' => $datos['apellido'],
            ':correo'   => $datos['correo'] !== '' ? $datos['correo'] : null,
            ':id'       => $datos['id_Cliente'],
        ]);
}
