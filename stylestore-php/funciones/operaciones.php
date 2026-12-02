<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Consulta (solo lectura) de las tablas de operaciones. Estas tablas se generan desde sus flujos
// y una venta completada es inmutable, por eso aqui solo listo y muestro detalle, nunca edito ni borro.

require_once __DIR__ . '/../config/conexion.php';

// Lista blanca de operaciones. Cada una trae su consulta de listado y, si aplica, la de detalle.
// Las consultas son fijas aqui, no se arman con datos del usuario (salvo el filtro de busqueda preparado).
function operacionesPermitidas() {
    return [
        'venta'             => 'Ventas',
        'detalle_venta'     => 'Detalle de ventas',
        'pago'              => 'Pagos',
        'anulacion_venta'   => 'Anulaciones',
        'entrada_mercancia' => 'Entradas de mercancía',
        'detalle_entrada'   => 'Detalle de entradas',
        'ajuste_inventario' => 'Ajustes de inventario',
        'inventario'        => 'Inventario',
    ];
}

function operacionValida($clave) {
    if (!isset(operacionesPermitidas()[$clave])) {
        throw new Exception('Operación no válida');
    }
}

// Devuelvo las filas de la operacion elegida, con un buscador preparado sobre un campo de texto util.
function listarOperacion($pdo, $clave, $buscar = '') {
    operacionValida($clave);
    $like = '%' . trim($buscar) . '%';
    $usarBuscar = trim($buscar) !== '';

    switch ($clave) {
        case 'venta':
            $sql = "SELECT v.id_Venta, v.Fecha_hora, v.Total, ev.Nombre AS Estado,
                           CONCAT(c.Nombre,' ',c.Apellido) AS Cliente,
                           CONCAT(e.Nombre,' ',e.Apellido) AS Empleado
                    FROM venta v
                    JOIN estado_venta ev ON ev.id_Estado_Venta = v.id_Estado_Venta
                    JOIN clientes c      ON c.id_Cliente = v.id_Cliente
                    JOIN empleados e     ON e.id_Empleado = v.id_Empleado";
            if ($usarBuscar) $sql .= " WHERE c.Nombre LIKE :b1 OR c.Apellido LIKE :b2 OR e.Nombre LIKE :b3";
            $sql .= " ORDER BY v.Fecha_hora DESC";
            return consulta($pdo, $sql, $usarBuscar, [':b1'=>$like, ':b2'=>$like, ':b3'=>$like]);

        case 'detalle_venta':
            $sql = "SELECT dv.id_Detalle_Venta, dv.id_Venta, dv.Cantidad, dv.Precio_unitario,
                           dv.Descuento_aplicado, p.Nombre AS Producto
                    FROM detalle_venta dv
                    JOIN inventario i ON i.id_Inventario = dv.id_Inventario
                    JOIN producto p   ON p.id_Producto = i.id_Producto";
            if ($usarBuscar) $sql .= " WHERE p.Nombre LIKE :b1";
            $sql .= " ORDER BY dv.id_Venta DESC";
            return consulta($pdo, $sql, $usarBuscar, [':b1'=>$like]);

        case 'pago':
            $sql = "SELECT pg.id_Pago, pg.id_Venta, mp.Nombre AS Metodo, pg.Valor, pg.Referencia, pg.Cambio
                    FROM pago pg
                    JOIN metodo_pago mp ON mp.id_Metodo_Pago = pg.id_Metodo_Pago";
            if ($usarBuscar) $sql .= " WHERE mp.Nombre LIKE :b1 OR pg.Referencia LIKE :b2";
            $sql .= " ORDER BY pg.id_Pago DESC";
            return consulta($pdo, $sql, $usarBuscar, [':b1'=>$like, ':b2'=>$like]);

        case 'anulacion_venta':
            $sql = "SELECT av.id_Anulacion, av.id_Venta, av.Fecha_hora, av.Motivo,
                           CONCAT(e.Nombre,' ',e.Apellido) AS Empleado
                    FROM anulacion_venta av
                    JOIN empleados e ON e.id_Empleado = av.id_Empleado";
            if ($usarBuscar) $sql .= " WHERE av.Motivo LIKE :b1 OR e.Nombre LIKE :b2";
            $sql .= " ORDER BY av.Fecha_hora DESC";
            return consulta($pdo, $sql, $usarBuscar, [':b1'=>$like, ':b2'=>$like]);

        case 'entrada_mercancia':
            $sql = "SELECT em.id_Entrada, em.Fecha, pr.Nombre AS Proveedor,
                           CONCAT(e.Nombre,' ',e.Apellido) AS Empleado
                    FROM entrada_mercancia em
                    JOIN proveedor pr ON pr.id_Proveedor = em.id_Proveedor
                    JOIN empleados e  ON e.id_Empleado = em.id_Empleado";
            if ($usarBuscar) $sql .= " WHERE pr.Nombre LIKE :b1 OR e.Nombre LIKE :b2";
            $sql .= " ORDER BY em.Fecha DESC";
            return consulta($pdo, $sql, $usarBuscar, [':b1'=>$like, ':b2'=>$like]);

        case 'detalle_entrada':
            $sql = "SELECT de.id_Detalle, de.id_Entrada, de.Cantidad, de.Precio_unitario, p.Nombre AS Producto
                    FROM detalle_entrada de
                    JOIN inventario i ON i.id_Inventario = de.id_Inventario
                    JOIN producto p   ON p.id_Producto = i.id_Producto";
            if ($usarBuscar) $sql .= " WHERE p.Nombre LIKE :b1";
            $sql .= " ORDER BY de.id_Entrada DESC";
            return consulta($pdo, $sql, $usarBuscar, [':b1'=>$like]);

        case 'ajuste_inventario':
            $sql = "SELECT aj.id_Ajuste, aj.Fecha, aj.Cantidad_ajustada, aj.Motivo,
                           p.Nombre AS Producto, CONCAT(e.Nombre,' ',e.Apellido) AS Empleado
                    FROM ajuste_inventario aj
                    JOIN inventario i ON i.id_Inventario = aj.id_Inventario
                    JOIN producto p   ON p.id_Producto = i.id_Producto
                    JOIN empleados e  ON e.id_Empleado = aj.id_Empleado";
            if ($usarBuscar) $sql .= " WHERE p.Nombre LIKE :b1 OR aj.Motivo LIKE :b2";
            $sql .= " ORDER BY aj.Fecha DESC";
            return consulta($pdo, $sql, $usarBuscar, [':b1'=>$like, ':b2'=>$like]);

        case 'inventario':
            $sql = "SELECT i.id_Inventario, p.Codigo, p.Nombre AS Producto, t.Nombre AS Talla,
                           co.Nombre AS Color, i.Stock, i.Stock_Reservado
                    FROM inventario i
                    JOIN producto p ON p.id_Producto = i.id_Producto
                    JOIN talla t    ON t.id_Talla = i.id_Talla
                    JOIN color co   ON co.id_Color = i.id_Color";
            if ($usarBuscar) $sql .= " WHERE p.Nombre LIKE :b1 OR p.Codigo LIKE :b2";
            $sql .= " ORDER BY p.Nombre";
            return consulta($pdo, $sql, $usarBuscar, [':b1'=>$like, ':b2'=>$like]);
    }
    return [];
}

// Ejecuto la consulta; si no hay busqueda no paso parametros (la consulta no tiene marcadores en ese caso).
function consulta($pdo, $sql, $usarBuscar, $params) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($usarBuscar ? $params : []);
    return $stmt->fetchAll();
}
