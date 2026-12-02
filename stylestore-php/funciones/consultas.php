<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Armo las consultas (reportes) por rol reutilizando funciones de ventas y mercancia.

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/ventas.php';     // listarVentas, listarAnulaciones
require_once __DIR__ . '/mercancia.php';   // listarEntradas

// Busco las ventas pendientes con mas de 24 horas, porque segun el manual vencen a las 24h.
function consultarVentasVencidas($pdo) {
    $sql = "SELECT v.id_Venta, v.Fecha_hora, v.Total,
                   CONCAT(c.Nombre,' ',c.Apellido) AS Cliente,
                   CONCAT(e.Nombre,' ',e.Apellido) AS Empleado
            FROM venta v
            JOIN estado_venta ev ON ev.id_Estado_Venta = v.id_Estado_Venta
            JOIN clientes c      ON c.id_Cliente = v.id_Cliente
            JOIN empleados e     ON e.id_Empleado = v.id_Empleado
            WHERE ev.Nombre = 'Pendiente' AND v.Fecha_hora < (NOW() - INTERVAL 24 HOUR)
            ORDER BY v.Fecha_hora";
    return $pdo->query($sql)->fetchAll();
}

// Devuelvo el historial de entradas de mercancia por proveedor.
function consultarEntradas($pdo) {
    return listarEntradas($pdo);
}

// Mis ventas (vendedor) dentro de un rango de fechas opcional.
function consultarMisVentasRango($pdo, $idEmpleado, $desde = '', $hasta = '') {
    $sql = "SELECT v.id_Venta, v.Fecha_hora, v.Total, ev.Nombre AS Estado,
                   CONCAT(c.Nombre,' ',c.Apellido) AS Cliente
            FROM venta v
            JOIN estado_venta ev ON ev.id_Estado_Venta = v.id_Estado_Venta
            JOIN clientes c      ON c.id_Cliente = v.id_Cliente
            WHERE v.id_Empleado = :emp";
    $params = [':emp' => $idEmpleado];
    if ($desde !== '' && $hasta !== '') {
        $sql .= " AND v.Fecha_hora BETWEEN :ini AND :fin";
        $params[':ini'] = $desde . ' 00:00:00';
        $params[':fin'] = $hasta . ' 23:59:59';
    }
    $sql .= " ORDER BY v.Fecha_hora DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Entradas de mercancia dentro de un rango de fechas opcional (bodeguero).
function consultarEntradasRango($pdo, $desde = '', $hasta = '') {
    $sql = "SELECT em.id_Entrada, em.Fecha, pr.Nombre AS Proveedor,
                   CONCAT(e.Nombre,' ',e.Apellido) AS Empleado
            FROM entrada_mercancia em
            JOIN proveedor pr ON pr.id_Proveedor = em.id_Proveedor
            JOIN empleados e  ON e.id_Empleado = em.id_Empleado
            WHERE 1=1";
    $params = [];
    if ($desde !== '' && $hasta !== '') {
        $sql .= " AND em.Fecha BETWEEN :ini AND :fin";
        $params[':ini'] = $desde . ' 00:00:00';
        $params[':fin'] = $hasta . ' 23:59:59';
    }
    $sql .= " ORDER BY em.Fecha DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
