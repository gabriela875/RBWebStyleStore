<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Manejo las ventas: creacion, detalles con reserva de stock, pagos multiples, completar y anular.
// Uso transacciones al completar y al anular para que no quede nada a medias.

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/inventario.php'; // reservar/liberar/descontar stock
require_once __DIR__ . '/productos.php';   // buscarDescuentoActivo, buscarProducto

// Calculo el precio final aplicando el descuento vigente del producto si lo tiene.
function calcularPrecioFinal($pdo, $idProducto) {
    $producto = buscarProducto($pdo, $idProducto);
    $precioBase = (float)$producto['Precio_base'];
    $desc = buscarDescuentoActivo($pdo, $idProducto);
    if (!$desc) {
        return $precioBase;
    }
    if ($desc['TipoDescuento'] === 'Porcentaje') {
        $precioFinal = $precioBase - ($precioBase * ((float)$desc['Valor'] / 100));
    } else {
        $precioFinal = $precioBase - (float)$desc['Valor'];
    }
    if ($precioFinal <= 0) {
        throw new Exception('El descuento no puede dejar el precio en cero o negativo');
    }
    return $precioFinal;
}

// Creo la venta arrancando en estado Pendiente y devuelvo su id.
function crearVenta($pdo, $idEmpleado, $idCliente) {
    $pdo->prepare("INSERT INTO venta (Fecha_hora, Total, id_Estado_Venta, id_Cliente, id_Empleado)
                   VALUES (NOW(), 0,
                     (SELECT id_Estado_Venta FROM estado_venta WHERE Nombre = 'Pendiente'),
                     :cli, :emp)")
        ->execute([':cli' => $idCliente, ':emp' => $idEmpleado]);
    return (int)$pdo->lastInsertId();
}

function estadoVenta($pdo, $idVenta) {
    $stmt = $pdo->prepare("SELECT ev.Nombre FROM venta v
                           JOIN estado_venta ev ON ev.id_Estado_Venta = v.id_Estado_Venta
                           WHERE v.id_Venta = :id");
    $stmt->execute([':id' => $idVenta]);
    $valor = $stmt->fetchColumn();
    $stmt->closeCursor();
    return $valor;
}

// Agrego una combinacion de inventario a la venta pendiente y le reservo el stock.
function agregarDetalle($pdo, $idVenta, $idInventario, $cantidad) {
    if (estadoVenta($pdo, $idVenta) !== 'Pendiente') {
        throw new Exception('Solo se pueden agregar productos a ventas pendientes');
    }
    $inv = buscarInventarioPorId($pdo, $idInventario);
    if (!$inv) {
        throw new Exception('La combinación de inventario no existe');
    }
    $estadoProd = nombreEstadoProducto($pdo, $inv['id_Producto']);
    if ($estadoProd === 'Descontinuado') {
        throw new Exception('No se puede vender un producto descontinuado');
    }
    if ($estadoProd === 'Agotado') {
        throw new Exception('No se puede vender un producto agotado');
    }
    if ((int)$cantidad <= 0) {
        throw new Exception('La cantidad debe ser mayor a cero');
    }

    $pdo->beginTransaction();
    try {
        // Reservo el stock; aqui adentro valido que haya disponibilidad
        reservarStock($pdo, $idInventario, (int)$cantidad);

        $producto = buscarProducto($pdo, $inv['id_Producto']);
        $precioBase  = (float)$producto['Precio_base'];
        $precioFinal = calcularPrecioFinal($pdo, $inv['id_Producto']);
        $descuentoAplicado = ($precioFinal < $precioBase) ? ($precioBase - $precioFinal) : null;

        $pdo->prepare("INSERT INTO detalle_venta
                         (Cantidad, Precio_unitario, Descuento_aplicado, id_Venta, id_Inventario)
                       VALUES (:cant, :precio, :desc, :venta, :inv)")
            ->execute([
                ':cant'   => (int)$cantidad,
                ':precio' => $precioFinal,
                ':desc'   => $descuentoAplicado,
                ':venta'  => $idVenta,
                ':inv'    => $idInventario,
            ]);

        recalcularTotal($pdo, $idVenta);
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Quito un producto de la venta pendiente y libero el stock que tenia reservado.
function quitarDetalle($pdo, $idVenta, $idDetalle) {
    if (estadoVenta($pdo, $idVenta) !== 'Pendiente') {
        throw new Exception('Solo se pueden quitar productos de ventas pendientes');
    }
    $stmt = $pdo->prepare("SELECT * FROM detalle_venta WHERE id_Detalle_Venta = :d AND id_Venta = :v");
    $stmt->execute([':d' => $idDetalle, ':v' => $idVenta]);
    $detalle = $stmt->fetch();
    if (!$detalle) {
        throw new Exception('Detalle no encontrado');
    }

    $pdo->beginTransaction();
    try {
        liberarStock($pdo, $detalle['id_Inventario'], $detalle['Cantidad']);
        $pdo->prepare("DELETE FROM detalle_venta WHERE id_Detalle_Venta = :d")->execute([':d' => $idDetalle]);
        recalcularTotal($pdo, $idVenta);
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Recalculo el total de la venta sumando precio_unitario * cantidad de cada detalle.
function recalcularTotal($pdo, $idVenta) {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(Precio_unitario * Cantidad), 0) FROM detalle_venta WHERE id_Venta = :v");
    $stmt->execute([':v' => $idVenta]);
    $total = $stmt->fetchColumn();
    $stmt->closeCursor(); // cierro el cursor antes del UPDATE porque uso la misma conexion
    $pdo->prepare("UPDATE venta SET Total = :t WHERE id_Venta = :v")
        ->execute([':t' => $total, ':v' => $idVenta]);
}

function totalVenta($pdo, $idVenta) {
    $stmt = $pdo->prepare("SELECT Total FROM venta WHERE id_Venta = :v");
    $stmt->execute([':v' => $idVenta]);
    $valor = $stmt->fetchColumn();
    $stmt->closeCursor();
    return (float)$valor;
}

function sumaPagos($pdo, $idVenta) {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(Valor), 0) FROM pago WHERE id_Venta = :v");
    $stmt->execute([':v' => $idVenta]);
    $valor = $stmt->fetchColumn();
    $stmt->closeCursor();
    return (float)$valor;
}

// Registro un pago en una venta pendiente; permito que una venta tenga varios pagos.
function registrarPago($pdo, $idVenta, $idMetodo, $valor, $referencia) {
    if (estadoVenta($pdo, $idVenta) !== 'Pendiente') {
        throw new Exception('Solo se pueden registrar pagos en ventas pendientes');
    }
    if ((float)$valor <= 0) {
        throw new Exception('El valor del pago debe ser mayor a cero');
    }

    $stmt = $pdo->prepare("SELECT Nombre FROM metodo_pago WHERE id_Metodo_Pago = :id");
    $stmt->execute([':id' => $idMetodo]);
    $metodo = $stmt->fetchColumn();
    $stmt->closeCursor();
    if (!$metodo) {
        throw new Exception('Método de pago no válido');
    }

    // A tarjeta y transferencia les exijo numero de referencia; al efectivo no.
    if ($metodo !== 'Efectivo' && trim((string)$referencia) === '') {
        throw new Exception('Tarjeta y transferencia requieren número de referencia');
    }

    // Si el pago en efectivo supera el total, calculo el cambio a devolver
    $cambio = null;
    if ($metodo === 'Efectivo') {
        $diferencia = (float)$valor - totalVenta($pdo, $idVenta);
        if ($diferencia > 0) {
            $cambio = $diferencia;
        }
    }

    $pdo->prepare("INSERT INTO pago (Valor, id_Metodo_Pago, Referencia, Cambio, id_Venta)
                   VALUES (:valor, :metodo, :ref, :cambio, :venta)")
        ->execute([
            ':valor'  => $valor,
            ':metodo' => $idMetodo,
            ':ref'    => ($referencia !== '' ? $referencia : null),
            ':cambio' => $cambio,
            ':venta'  => $idVenta,
        ]);
}

// Completo la venta: verifico que los pagos cubran el total y descuento el stock en firme.
function completarVenta($pdo, $idVenta) {
    if (estadoVenta($pdo, $idVenta) !== 'Pendiente') {
        throw new Exception('Solo se pueden completar ventas pendientes');
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM detalle_venta WHERE id_Venta = :v");
    $stmt->execute([':v' => $idVenta]);
    if ($stmt->fetchColumn() == 0) {
        throw new Exception('La venta debe tener al menos un producto');
    }
    if (sumaPagos($pdo, $idVenta) < totalVenta($pdo, $idVenta)) {
        throw new Exception('La suma de los pagos no cubre el total de la venta');
    }

    $pdo->beginTransaction();
    try {
        // Leo todos los detalles y cierro el cursor antes de los UPDATE para no chocar con la misma conexion
        $detalles = $pdo->prepare("SELECT id_Inventario, Cantidad FROM detalle_venta WHERE id_Venta = :v");
        $detalles->execute([':v' => $idVenta]);
        $filas = $detalles->fetchAll();
        $detalles->closeCursor();
        foreach ($filas as $d) {
            descontarStock($pdo, $d['id_Inventario'], (int)$d['Cantidad']);
        }
        $pdo->prepare("UPDATE venta SET id_Estado_Venta =
                         (SELECT id_Estado_Venta FROM estado_venta WHERE Nombre = 'Completada')
                       WHERE id_Venta = :v")->execute([':v' => $idVenta]);
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Anulo una venta pendiente: libero el stock, borro los pagos y dejo registrada la anulacion.
function anularVenta($pdo, $idVenta, $motivo, $idEmpleado) {
    if (estadoVenta($pdo, $idVenta) !== 'Pendiente') {
        throw new Exception('Solo se pueden anular ventas pendientes');
    }
    if (mb_strlen(trim($motivo)) < 5) {
        throw new Exception('El motivo de anulación debe tener al menos 5 caracteres');
    }

    $pdo->beginTransaction();
    try {
        // Leo todos los detalles y cierro el cursor antes de modificar para liberar el stock reservado
        $detalles = $pdo->prepare("SELECT id_Inventario, Cantidad FROM detalle_venta WHERE id_Venta = :v");
        $detalles->execute([':v' => $idVenta]);
        $filas = $detalles->fetchAll();
        $detalles->closeCursor();
        foreach ($filas as $d) {
            liberarStock($pdo, $d['id_Inventario'], (int)$d['Cantidad']);
        }
        // Al anular dejo sin efecto los pagos parciales que se hayan hecho
        $pdo->prepare("DELETE FROM pago WHERE id_Venta = :v")->execute([':v' => $idVenta]);
        $pdo->prepare("INSERT INTO anulacion_venta (Motivo, Fecha_hora, id_Venta, id_Empleado)
                       VALUES (:motivo, NOW(), :venta, :emp)")
            ->execute([':motivo' => trim($motivo), ':venta' => $idVenta, ':emp' => $idEmpleado]);
        $pdo->prepare("UPDATE venta SET id_Estado_Venta =
                         (SELECT id_Estado_Venta FROM estado_venta WHERE Nombre = 'Anulada')
                       WHERE id_Venta = :v")->execute([':v' => $idVenta]);
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// --- Consultas ---

function buscarVenta($pdo, $idVenta) {
    $stmt = $pdo->prepare("SELECT v.*, ev.Nombre AS Estado,
                                  CONCAT(c.Nombre,' ',c.Apellido) AS Cliente,
                                  c.Num_Documento AS ClienteDocumento,
                                  CONCAT(e.Nombre,' ',e.Apellido) AS Empleado
                           FROM venta v
                           JOIN estado_venta ev ON ev.id_Estado_Venta = v.id_Estado_Venta
                           JOIN clientes c      ON c.id_Cliente = v.id_Cliente
                           JOIN empleados e     ON e.id_Empleado = v.id_Empleado
                           WHERE v.id_Venta = :v");
    $stmt->execute([':v' => $idVenta]);
    $fila = $stmt->fetch();
    $stmt->closeCursor();
    return $fila ?: null;
}

function detallesVenta($pdo, $idVenta) {
    $stmt = $pdo->prepare("SELECT dv.id_Detalle_Venta, dv.Cantidad, dv.Precio_unitario, dv.Descuento_aplicado,
                                  (dv.Precio_unitario * dv.Cantidad) AS Subtotal,
                                  p.Nombre AS Producto, t.Nombre AS Talla, co.Nombre AS Color
                           FROM detalle_venta dv
                           JOIN inventario i ON i.id_Inventario = dv.id_Inventario
                           JOIN producto p   ON p.id_Producto = i.id_Producto
                           JOIN talla t      ON t.id_Talla = i.id_Talla
                           JOIN color co     ON co.id_Color = i.id_Color
                           WHERE dv.id_Venta = :v");
    $stmt->execute([':v' => $idVenta]);
    return $stmt->fetchAll();
}

function pagosVenta($pdo, $idVenta) {
    $stmt = $pdo->prepare("SELECT pg.Valor, pg.Referencia, pg.Cambio, mp.Nombre AS Metodo
                           FROM pago pg
                           JOIN metodo_pago mp ON mp.id_Metodo_Pago = pg.id_Metodo_Pago
                           WHERE pg.id_Venta = :v");
    $stmt->execute([':v' => $idVenta]);
    return $stmt->fetchAll();
}

// Listo las ventas: todas, o solo las de un empleado si me pasan su id.
function listarVentas($pdo, $idEmpleado = null) {
    $sql = "SELECT v.id_Venta, v.Fecha_hora, v.Total, ev.Nombre AS Estado,
                   CONCAT(c.Nombre,' ',c.Apellido) AS Cliente,
                   CONCAT(e.Nombre,' ',e.Apellido) AS Empleado
            FROM venta v
            JOIN estado_venta ev ON ev.id_Estado_Venta = v.id_Estado_Venta
            JOIN clientes c      ON c.id_Cliente = v.id_Cliente
            JOIN empleados e     ON e.id_Empleado = v.id_Empleado";
    if ($idEmpleado !== null) {
        $sql .= " WHERE v.id_Empleado = :emp";
    }
    $sql .= " ORDER BY v.Fecha_hora DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($idEmpleado !== null ? [':emp' => $idEmpleado] : []);
    return $stmt->fetchAll();
}

// Listo el registro de anulaciones; esto solo lo consulta el Administrador.
function listarAnulaciones($pdo) {
    $sql = "SELECT av.id_Anulacion, av.Motivo, av.Fecha_hora, av.id_Venta,
                   CONCAT(e.Nombre,' ',e.Apellido) AS Empleado
            FROM anulacion_venta av
            JOIN empleados e ON e.id_Empleado = av.id_Empleado
            ORDER BY av.Fecha_hora DESC";
    return $pdo->query($sql)->fetchAll();
}
