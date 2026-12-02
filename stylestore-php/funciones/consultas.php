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
