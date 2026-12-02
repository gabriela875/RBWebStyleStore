<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// CRUD de productos + precio + estados + descuentos.


require_once __DIR__ . '/../config/conexion.php';

// Listo los productos resolviendo los nombres de catalogo (genero, categoria, proveedor) y su estado.
// Admite buscar por codigo/nombre/marca y filtrar por estado del producto.
function listarProductos($pdo, $buscar = '', $estado = '') {
    $sql = "SELECT p.id_Producto, p.Codigo, p.Nombre, p.Marca, p.Precio_base,
                   ep.Nombre AS Estado, g.Nombre AS Genero, c.Nombre AS Categoria,
                   pr.Nombre AS Proveedor, p.id_Genero, p.id_Categoria, p.id_Proveedor
            FROM producto p
            JOIN estado_producto ep ON ep.id_Estado_Prod = p.id_Estado_Prod
            JOIN genero g           ON g.id_Genero = p.id_Genero
            JOIN categoria c        ON c.id_Categoria = p.id_Categoria
            JOIN proveedor pr       ON pr.id_Proveedor = p.id_Proveedor";
    $cond = [];
    $params = [];
    if (trim($buscar) !== '') {
        $cond[] = "(p.Codigo LIKE :b1 OR p.Nombre LIKE :b2 OR p.Marca LIKE :b3)";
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

function buscarProducto($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM producto WHERE id_Producto = :id");
    $stmt->execute([':id' => $id]);
    $fila = $stmt->fetch();
    $stmt->closeCursor();
    return $fila ?: null;
}

// Catalogos para los selectores del formulario
function catalogosProducto($pdo) {
    return [
        'categorias' => $pdo->query("SELECT id_Categoria, Nombre FROM categoria ORDER BY Nombre")->fetchAll(),
        'generos'    => $pdo->query("SELECT id_Genero, Nombre FROM genero ORDER BY Nombre")->fetchAll(),
        // Solo proveedores Activos: un proveedor dado de baja no debe poder asignarse a productos nuevos
        'proveedores'=> $pdo->query("SELECT p.id_Proveedor, p.Nombre FROM proveedor p
                                     JOIN estado_proveedor ep ON ep.id_Estado_Prov = p.id_Estado_Prov
                                     WHERE ep.Nombre = 'Activo' ORDER BY p.Nombre")->fetchAll(),
        'tiposDesc'  => $pdo->query("SELECT id_Tipo_Desc, Nombre FROM tipo_descuento ORDER BY id_Tipo_Desc")->fetchAll(),
    ];
}

function buscarEstadoProductoId($pdo, $nombre) {
    $stmt = $pdo->prepare("SELECT id_Estado_Prod FROM estado_producto WHERE Nombre = :n");
    $stmt->execute([':n' => $nombre]);
    $valor = $stmt->fetchColumn();
    $stmt->closeCursor();
    return (int)$valor;
}

function nombreEstadoProducto($pdo, $idProducto) {
    $stmt = $pdo->prepare("SELECT ep.Nombre FROM producto p
                           JOIN estado_producto ep ON ep.id_Estado_Prod = p.id_Estado_Prod
                           WHERE p.id_Producto = :id");
    $stmt->execute([':id' => $idProducto]);
    $valor = $stmt->fetchColumn();
    $stmt->closeCursor();
    return $valor;
}

// Registro un producto exigiendo codigo unico y precio mayor a cero; lo creo como Disponible.
function registrarProducto($pdo, $datos) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM producto WHERE Codigo = :codigo");
    $stmt->execute([':codigo' => $datos['codigo']]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Ya existe un producto con ese código');
    }
    if ((float)$datos['precio'] <= 0) {
        throw new Exception('El precio debe ser mayor a cero');
    }

    $pdo->prepare("INSERT INTO producto
                     (Codigo, Nombre, Marca, Precio_base, id_Estado_Prod, id_Genero, id_Categoria, id_Proveedor)
                   VALUES (:codigo, :nombre, :marca, :precio,
                     (SELECT id_Estado_Prod FROM estado_producto WHERE Nombre = 'Disponible'),
                     :genero, :categoria, :proveedor)")
        ->execute([
            ':codigo'    => $datos['codigo'],
            ':nombre'    => $datos['nombre'],
            ':marca'     => $datos['marca'],
            ':precio'    => $datos['precio'],
            ':genero'    => $datos['id_Genero'],
            ':categoria' => $datos['id_Categoria'],
            ':proveedor' => $datos['id_Proveedor'],
        ]);
}

// Edito un producto pero a proposito no toco aqui ni el estado ni el precio.
function editarProducto($pdo, $datos) {
    $id = $datos['id_Producto'];
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM producto WHERE Codigo = :codigo AND id_Producto <> :id");
    $stmt->execute([':codigo' => $datos['codigo'], ':id' => $id]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Ya existe otro producto con ese código');
    }

    $pdo->prepare("UPDATE producto SET Codigo = :codigo, Nombre = :nombre, Marca = :marca,
                     id_Genero = :genero, id_Categoria = :categoria, id_Proveedor = :proveedor
                   WHERE id_Producto = :id")
        ->execute([
            ':codigo'    => $datos['codigo'],
            ':nombre'    => $datos['nombre'],
            ':marca'     => $datos['marca'],
            ':genero'    => $datos['id_Genero'],
            ':categoria' => $datos['id_Categoria'],
            ':proveedor' => $datos['id_Proveedor'],
            ':id'        => $id,
        ]);
}

// Actualizo solo el precio base y exijo que sea mayor a cero.
function actualizarPrecioProducto($pdo, $idProducto, $nuevoPrecio) {
    if ((float)$nuevoPrecio <= 0) {
        throw new Exception('El precio debe ser mayor a cero');
    }
    $pdo->prepare("UPDATE producto SET Precio_base = :precio WHERE id_Producto = :id")
        ->execute([':precio' => $nuevoPrecio, ':id' => $idProducto]);
}

// Marco un producto como agotado a mano, aparte del calculo automatico por stock.
function marcarAgotado($pdo, $idProducto) {
    $estado = nombreEstadoProducto($pdo, $idProducto);
    if ($estado === 'Descontinuado') {
        throw new Exception('El producto está descontinuado y no puede modificarse');
    }
    if ($estado === 'Agotado') {
        throw new Exception('El producto ya está marcado como agotado');
    }
    $pdo->prepare("UPDATE producto SET id_Estado_Prod = :e WHERE id_Producto = :id")
        ->execute([':e' => buscarEstadoProductoId($pdo, 'Agotado'), ':id' => $idProducto]);
}

// Descontinuo un producto de forma permanente y, si tiene descuento activo, lo desactivo.
function descontinuarProducto($pdo, $idProducto) {
    $estado = nombreEstadoProducto($pdo, $idProducto);
    if ($estado === 'Descontinuado') {
        throw new Exception('El producto ya está descontinuado');
    }
    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE descuento SET id_Estado_Desc =
                         (SELECT id_Estado_Desc FROM estado_descuento WHERE Nombre = 'Inactivo')
                       WHERE id_Producto = :id AND id_Estado_Desc =
                         (SELECT id_Estado_Desc FROM estado_descuento WHERE Nombre = 'Activo')")
            ->execute([':id' => $idProducto]);
        $pdo->prepare("UPDATE producto SET id_Estado_Prod = :e WHERE id_Producto = :id")
            ->execute([':e' => buscarEstadoProductoId($pdo, 'Descontinuado'), ':id' => $idProducto]);
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Busco el descuento vigente: que este en estado Activo y que hoy caiga dentro de su rango de fechas.
function buscarDescuentoActivo($pdo, $idProducto) {
    $stmt = $pdo->prepare("SELECT d.*, td.Nombre AS TipoDescuento
                           FROM descuento d
                           JOIN tipo_descuento td ON td.id_Tipo_Desc = d.id_Tipo_Desc
                           JOIN estado_descuento ed ON ed.id_Estado_Desc = d.id_Estado_Desc
                           WHERE d.id_Producto = :id AND ed.Nombre = 'Activo'
                             AND d.Fecha_inicio <= CURDATE() AND d.Fecha_fin >= CURDATE()
                           LIMIT 1");
    $stmt->execute([':id' => $idProducto]);
    $fila = $stmt->fetch();
    $stmt->closeCursor();
    return $fila ?: null;
}

// Registro un descuento para un producto validando todas las reglas de negocio.
function registrarDescuento($pdo, $datos) {
    $idProducto = (int)$datos['id_Producto'];
    $producto = buscarProducto($pdo, $idProducto);
    if (!$producto) {
        throw new Exception('Producto no encontrado');
    }
    if (nombreEstadoProducto($pdo, $idProducto) === 'Descontinuado') {
        throw new Exception('No se puede agregar un descuento a un producto descontinuado');
    }
    if (buscarDescuentoActivo($pdo, $idProducto) !== null) {
        throw new Exception('El producto ya tiene un descuento activo');
    }
    if (!fechaValidaStr($datos['fecha_inicio']) || !fechaValidaStr($datos['fecha_fin'])) {
        throw new Exception('Las fechas no son válidas');
    }
    if ($datos['fecha_fin'] < $datos['fecha_inicio']) {
        throw new Exception('La fecha de fin no puede ser anterior a la fecha de inicio');
    }

    // Segun el tipo valido el valor: en Porcentaje debe ser menor a 100 y en Valor Fijo menor al precio base.
    $valor = (float)$datos['valor'];
    $tipoNombre = tipoDescuentoNombre($pdo, (int)$datos['id_Tipo_Desc']);
    if ($tipoNombre === 'Porcentaje') {
        if ($valor >= 100) {
            throw new Exception('El porcentaje de descuento debe ser menor a 100');
        }
    } else {
        if ($valor >= (float)$producto['Precio_base']) {
            throw new Exception('El valor del descuento no puede igualar ni superar el precio base');
        }
    }

    $pdo->prepare("INSERT INTO descuento
                     (id_Tipo_Desc, Valor, Fecha_inicio, Fecha_fin, id_Producto, id_Estado_Desc)
                   VALUES (:tipo, :valor, :ini, :fin, :producto,
                     (SELECT id_Estado_Desc FROM estado_descuento WHERE Nombre = 'Activo'))")
        ->execute([
            ':tipo'     => $datos['id_Tipo_Desc'],
            ':valor'    => $valor,
            ':ini'      => $datos['fecha_inicio'],
            ':fin'      => $datos['fecha_fin'],
            ':producto' => $idProducto,
        ]);
}

// Listo todos los descuentos de un producto (activos e inactivos) para gestionarlos.
function listarDescuentosProducto($pdo, $idProducto) {
    $stmt = $pdo->prepare("SELECT d.id_Descuento, d.id_Tipo_Desc, td.Nombre AS Tipo, d.Valor,
                                  d.Fecha_inicio, d.Fecha_fin, ed.Nombre AS Estado
                           FROM descuento d
                           JOIN tipo_descuento td ON td.id_Tipo_Desc = d.id_Tipo_Desc
                           JOIN estado_descuento ed ON ed.id_Estado_Desc = d.id_Estado_Desc
                           WHERE d.id_Producto = :id
                           ORDER BY d.Fecha_inicio DESC");
    $stmt->execute([':id' => $idProducto]);
    return $stmt->fetchAll();
}

function buscarDescuento($pdo, $idDescuento) {
    $stmt = $pdo->prepare("SELECT * FROM descuento WHERE id_Descuento = :id");
    $stmt->execute([':id' => $idDescuento]);
    $fila = $stmt->fetch();
    $stmt->closeCursor();
    return $fila ?: null;
}

// Edito un descuento. Valido igual que al crear, pero no cuento al propio descuento al revisar si ya hay uno activo.
function editarDescuento($pdo, $datos) {
    $idDescuento = (int)$datos['id_Descuento'];
    $actual = buscarDescuento($pdo, $idDescuento);
    if (!$actual) {
        throw new Exception('El descuento no existe');
    }
    $idProducto = (int)$actual['id_Producto'];
    $producto = buscarProducto($pdo, $idProducto);

    if (!fechaValidaStr($datos['fecha_inicio']) || !fechaValidaStr($datos['fecha_fin'])) {
        throw new Exception('Las fechas no son válidas');
    }
    if ($datos['fecha_fin'] < $datos['fecha_inicio']) {
        throw new Exception('La fecha de fin no puede ser anterior a la fecha de inicio');
    }
    $valor = (float)$datos['valor'];
    $tipoNombre = tipoDescuentoNombre($pdo, (int)$datos['id_Tipo_Desc']);
    if ($tipoNombre === 'Porcentaje') {
        if ($valor >= 100) {
            throw new Exception('El porcentaje de descuento debe ser menor a 100');
        }
    } else {
        if ($valor >= (float)$producto['Precio_base']) {
            throw new Exception('El valor del descuento no puede igualar ni superar el precio base');
        }
    }
    // Si lo dejan Activo, reviso que no haya OTRO activo del mismo producto en el mismo rango
    if (($datos['estado'] ?? '') === 'Activo') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM descuento d
                               JOIN estado_descuento ed ON ed.id_Estado_Desc = d.id_Estado_Desc
                               WHERE d.id_Producto = :prod AND d.id_Descuento <> :id AND ed.Nombre = 'Activo'");
        $stmt->execute([':prod' => $idProducto, ':id' => $idDescuento]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception('El producto ya tiene otro descuento activo');
        }
    }

    $pdo->prepare("UPDATE descuento SET id_Tipo_Desc = :tipo, Valor = :valor,
                     Fecha_inicio = :ini, Fecha_fin = :fin,
                     id_Estado_Desc = (SELECT id_Estado_Desc FROM estado_descuento WHERE Nombre = :estado)
                   WHERE id_Descuento = :id")
        ->execute([
            ':tipo'   => $datos['id_Tipo_Desc'],
            ':valor'  => $valor,
            ':ini'    => $datos['fecha_inicio'],
            ':fin'    => $datos['fecha_fin'],
            ':estado' => ($datos['estado'] ?? 'Activo') === 'Inactivo' ? 'Inactivo' : 'Activo',
            ':id'     => $idDescuento,
        ]);
}

// Baja logica del descuento: lo dejo Inactivo (no lo borro).
function desactivarDescuento($pdo, $idDescuento) {
    $pdo->prepare("UPDATE descuento SET id_Estado_Desc =
                     (SELECT id_Estado_Desc FROM estado_descuento WHERE Nombre = 'Inactivo')
                   WHERE id_Descuento = :id")
        ->execute([':id' => $idDescuento]);
}

function tipoDescuentoNombre($pdo, $idTipo) {
    $stmt = $pdo->prepare("SELECT Nombre FROM tipo_descuento WHERE id_Tipo_Desc = :id");
    $stmt->execute([':id' => $idTipo]);
    return $stmt->fetchColumn();
}

// Valido la fecha en formato AAAA-MM-DD aqui mismo para no depender de includes externos.
function fechaValidaStr($fecha) {
    $d = DateTime::createFromFormat('Y-m-d', $fecha);
    return $d && $d->format('Y-m-d') === $fecha;
}
