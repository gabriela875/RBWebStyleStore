<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Aqui consulto el stock por producto y hago los ajustes manuales.
// Tambien dejo las funciones de stock que reutilizo desde ventas y entradas de mercancia.

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/productos.php'; // para buscarEstadoProductoId / nombreEstadoProducto

// Listo las combinaciones talla/color del producto y calculo el disponible como stock menos reservado.
function listarInventarioPorProducto($pdo, $idProducto) {
    $sql = "SELECT i.id_Inventario, t.Nombre AS Talla, co.Nombre AS Color,
                   i.Stock, i.Stock_Reservado,
                   (i.Stock - i.Stock_Reservado) AS Disponible
            FROM inventario i
            JOIN talla t  ON t.id_Talla = i.id_Talla
            JOIN color co ON co.id_Color = i.id_Color
            WHERE i.id_Producto = :id
            ORDER BY t.id_Talla, co.id_Color";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $idProducto]);
    return $stmt->fetchAll();
}

function buscarInventarioPorId($pdo, $idInventario) {
    $stmt = $pdo->prepare("SELECT * FROM inventario WHERE id_Inventario = :id");
    $stmt->execute([':id' => $idInventario]);
    $fila = $stmt->fetch();
    $stmt->closeCursor();
    return $fila ?: null;
}

function buscarCombinacion($pdo, $idProducto, $idTalla, $idColor) {
    $stmt = $pdo->prepare("SELECT * FROM inventario
                           WHERE id_Producto = :p AND id_Talla = :t AND id_Color = :c");
    $stmt->execute([':p' => $idProducto, ':t' => $idTalla, ':c' => $idColor]);
    $fila = $stmt->fetch();
    $stmt->closeCursor();
    return $fila ?: null;
}

// Catalogos para los selectores de inventario
function tallas($pdo) { return $pdo->query("SELECT id_Talla, Nombre FROM talla ORDER BY id_Talla")->fetchAll(); }
function colores($pdo) { return $pdo->query("SELECT id_Color, Nombre FROM color ORDER BY Nombre")->fetchAll(); }

// --- Reglas de stock (reutilizadas por ventas y entradas) ---

// Reservo stock cuando agrego un producto a una venta pendiente.
function reservarStock($pdo, $idInventario, $cantidad) {
    $inv = buscarInventarioPorId($pdo, $idInventario);
    if (!$inv) {
        throw new Exception('La combinación de inventario no existe');
    }
    $disponible = $inv['Stock'] - $inv['Stock_Reservado'];
    if ($disponible < $cantidad) {
        throw new Exception('No hay stock disponible suficiente para esa combinación');
    }
    $pdo->prepare("UPDATE inventario SET Stock_Reservado = Stock_Reservado + :c WHERE id_Inventario = :id")
        ->execute([':c' => $cantidad, ':id' => $idInventario]);
}

// Libero stock reservado al quitar de una venta o anularla; cuido que el reservado no quede negativo.
function liberarStock($pdo, $idInventario, $cantidad) {
    $inv = buscarInventarioPorId($pdo, $idInventario);
    $nuevo = max(0, $inv['Stock_Reservado'] - $cantidad);
    $pdo->prepare("UPDATE inventario SET Stock_Reservado = :r WHERE id_Inventario = :id")
        ->execute([':r' => $nuevo, ':id' => $idInventario]);
}

// Descuento el stock en firme al completar una venta, bajando el total y el reservado.
// Uso dos marcadores distintos (:c1 y :c2) porque PDO no permite repetir el mismo en una consulta.
function descontarStock($pdo, $idInventario, $cantidad) {
    $inv = buscarInventarioPorId($pdo, $idInventario);
    $pdo->prepare("UPDATE inventario SET Stock = Stock - :c1, Stock_Reservado = Stock_Reservado - :c2
                   WHERE id_Inventario = :id")
        ->execute([':c1' => $cantidad, ':c2' => $cantidad, ':id' => $idInventario]);
    verificarEstadoAgotado($pdo, $inv['id_Producto']);
}

// Repongo stock al total; no lo uso al anular una venta ya completada.
function reponerStock($pdo, $idInventario, $cantidad) {
    $inv = buscarInventarioPorId($pdo, $idInventario);
    $pdo->prepare("UPDATE inventario SET Stock = Stock + :c WHERE id_Inventario = :id")
        ->execute([':c' => $cantidad, ':id' => $idInventario]);
    verificarEstadoAgotado($pdo, $inv['id_Producto']);
}

// Al entrar mercancia sumo stock a la combinacion y, si no existe todavia, la creo.
function sumarOCrearStock($pdo, $idProducto, $idTalla, $idColor, $cantidad) {
    $inv = buscarCombinacion($pdo, $idProducto, $idTalla, $idColor);
    if ($inv) {
        $pdo->prepare("UPDATE inventario SET Stock = Stock + :c WHERE id_Inventario = :id")
            ->execute([':c' => $cantidad, ':id' => $inv['id_Inventario']]);
        $id = $inv['id_Inventario'];
    } else {
        $pdo->prepare("INSERT INTO inventario (Stock, Stock_Reservado, id_Producto, id_Talla, id_Color)
                       VALUES (:stock, 0, :p, :t, :co)")
            ->execute([':stock' => $cantidad, ':p' => $idProducto, ':t' => $idTalla, ':co' => $idColor]);
        $id = (int)$pdo->lastInsertId();
    }
    verificarEstadoAgotado($pdo, $idProducto);
    return $id;
}

// Pongo el producto en Agotado si ninguna combinacion tiene disponible, y en Disponible si alguna si;
// a los Descontinuados no los toco. Lo hago en una sola consulta para no dejar cursores abiertos
// dentro de las transacciones de ventas y entradas.
function verificarEstadoAgotado($pdo, $idProducto) {
    $sql = "UPDATE producto p
            SET p.id_Estado_Prod = (
                SELECT ep.id_Estado_Prod FROM estado_producto ep
                WHERE ep.Nombre = CASE
                    WHEN EXISTS (
                        SELECT 1 FROM inventario i
                        WHERE i.id_Producto = p.id_Producto AND (i.Stock - i.Stock_Reservado) > 0
                    ) THEN 'Disponible' ELSE 'Agotado'
                END
            )
            WHERE p.id_Producto = :id
              AND p.id_Estado_Prod <> (SELECT id_Estado_Prod FROM estado_producto WHERE Nombre = 'Descontinuado')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $idProducto]);
    $stmt->closeCursor();
}

// Registro un ajuste manual de inventario, que solo hace el Administrador;
// no dejo el stock en negativo ni por debajo de lo que ya esta reservado.
function registrarAjuste($pdo, $idInventario, $cantidadAjustada, $motivo, $idEmpleado) {
    $inv = buscarInventarioPorId($pdo, $idInventario);
    if (!$inv) {
        throw new Exception('La combinación de inventario no existe');
    }
    $resultante = $inv['Stock'] + $cantidadAjustada;
    if ($resultante < 0) {
        throw new Exception('El ajuste dejaría el stock en negativo');
    }
    if ($resultante < $inv['Stock_Reservado']) {
        throw new Exception('El ajuste no puede dejar el stock por debajo de las unidades reservadas');
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE inventario SET Stock = :s WHERE id_Inventario = :id")
            ->execute([':s' => $resultante, ':id' => $idInventario]);
        $pdo->prepare("INSERT INTO ajuste_inventario (Motivo, Cantidad_ajustada, Fecha, id_Inventario, id_Empleado)
                       VALUES (:motivo, :cant, NOW(), :inv, :emp)")
            ->execute([':motivo' => $motivo, ':cant' => $cantidadAjustada, ':inv' => $idInventario, ':emp' => $idEmpleado]);
        verificarEstadoAgotado($pdo, $inv['id_Producto']);
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}
