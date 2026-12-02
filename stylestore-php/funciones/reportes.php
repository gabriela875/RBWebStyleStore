<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Reportes parametrizables. Cada funcion arma su consulta preparada y devuelve filas listas.
// Las fechas las resuelvo en el servidor y el ordenamiento lo limito a columnas de una lista blanca.

require_once __DIR__ . '/../config/conexion.php';

// Resuelvo el rango de fechas segun el periodo que elija el usuario.
// Devuelvo ['inicio' => 'Y-m-d', 'fin' => 'Y-m-d'] o null si el periodo es "todo".
function resolverRango($periodo, $desde = '', $hasta = '') {
    $hoy = date('Y-m-d');
    switch ($periodo) {
        case 'hoy':
            return ['inicio' => $hoy, 'fin' => $hoy];
        case 'semana':
            // Desde el lunes de esta semana hasta hoy
            $lunes = date('Y-m-d', strtotime('monday this week'));
            return ['inicio' => $lunes, 'fin' => $hoy];
        case 'quincena':
            // Primera quincena (1-15) o segunda (16-fin de mes) segun el dia de hoy
            $dia = (int)date('d');
            if ($dia <= 15) {
                return ['inicio' => date('Y-m-01'), 'fin' => date('Y-m-15')];
            }
            return ['inicio' => date('Y-m-16'), 'fin' => date('Y-m-t')];
        case 'mes':
            return ['inicio' => date('Y-m-01'), 'fin' => date('Y-m-t')];
        case 'rango':
            if (!fechaOk($desde) || !fechaOk($hasta)) {
                throw new Exception('Las fechas del rango no son válidas');
            }
            if ($hasta < $desde) {
                throw new Exception('La fecha fin no puede ser anterior a la fecha inicio');
            }
            return ['inicio' => $desde, 'fin' => $hasta];
        case 'todo':
        default:
            return null;
    }
}

function fechaOk($f) {
    $d = DateTime::createFromFormat('Y-m-d', $f);
    return $d && $d->format('Y-m-d') === $f;
}

// Solo dejo ordenar por columnas que yo autorizo, para no abrir la puerta a inyeccion por ORDER BY.
function ordenPermitido($columna, $permitidas, $porDefecto) {
    return in_array($columna, $permitidas, true) ? $columna : $porDefecto;
}

// Convierto el filtro de fecha en una condicion sobre una columna DATETIME, agregando marcadores.
// Devuelvo la condicion SQL (o '') y agrega los parametros al arreglo por referencia.
function condicionFecha($columna, $rango, &$params, $sufijo) {
    if ($rango === null) {
        return '';
    }
    $params[":ini$sufijo"] = $rango['inicio'] . ' 00:00:00';
    $params[":fin$sufijo"] = $rango['fin'] . ' 23:59:59';
    return " AND $columna BETWEEN :ini$sufijo AND :fin$sufijo";
}

// 1) Ventas por periodo. Filtros: vendedor, cliente, estado, metodo de pago.
function reporteVentasPorPeriodo($pdo, $f) {
    $rango = resolverRango($f['periodo'] ?? 'mes', $f['desde'] ?? '', $f['hasta'] ?? '');
    $params = [];
    $sql = "SELECT v.id_Venta, v.Fecha_hora, v.Total, ev.Nombre AS Estado,
                   CONCAT(c.Nombre,' ',c.Apellido) AS Cliente,
                   CONCAT(e.Nombre,' ',e.Apellido) AS Vendedor
            FROM venta v
            JOIN estado_venta ev ON ev.id_Estado_Venta = v.id_Estado_Venta
            JOIN clientes c      ON c.id_Cliente = v.id_Cliente
            JOIN empleados e     ON e.id_Empleado = v.id_Empleado
            WHERE 1=1";
    $sql .= condicionFecha('v.Fecha_hora', $rango, $params, 'V');
    if (!empty($f['id_Empleado'])) { $sql .= " AND v.id_Empleado = :emp"; $params[':emp'] = (int)$f['id_Empleado']; }
    if (!empty($f['id_Cliente']))  { $sql .= " AND v.id_Cliente = :cli";  $params[':cli'] = (int)$f['id_Cliente']; }
    if (!empty($f['estado']))      { $sql .= " AND ev.Nombre = :estado";  $params[':estado'] = $f['estado']; }
    if (!empty($f['id_Metodo_Pago'])) {
        $sql .= " AND EXISTS (SELECT 1 FROM pago pg WHERE pg.id_Venta = v.id_Venta AND pg.id_Metodo_Pago = :met)";
        $params[':met'] = (int)$f['id_Metodo_Pago'];
    }
    $sql .= " ORDER BY v.Fecha_hora DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// 2) Top N productos mas vendidos (por cantidad y por ingresos).
function reporteTopProductos($pdo, $f) {
    $rango = resolverRango($f['periodo'] ?? 'mes', $f['desde'] ?? '', $f['hasta'] ?? '');
    $n = isset($f['n']) ? max(1, (int)$f['n']) : 10;
    $params = [];
    // Solo cuento ventas completadas
    $sql = "SELECT p.Codigo, p.Nombre AS Producto,
                   SUM(dv.Cantidad) AS Unidades,
                   SUM(dv.Precio_unitario * dv.Cantidad) AS Ingresos
            FROM detalle_venta dv
            JOIN venta v       ON v.id_Venta = dv.id_Venta
            JOIN estado_venta ev ON ev.id_Estado_Venta = v.id_Estado_Venta AND ev.Nombre = 'Completada'
            JOIN inventario i  ON i.id_Inventario = dv.id_Inventario
            JOIN producto p    ON p.id_Producto = i.id_Producto
            WHERE 1=1";
    $sql .= condicionFecha('v.Fecha_hora', $rango, $params, 'V');
    $sql .= " GROUP BY p.id_Producto, p.Codigo, p.Nombre";
    // El orden se elige entre cantidad o ingresos (lista blanca)
    $orden = ($f['orden'] ?? 'unidades') === 'ingresos' ? 'Ingresos' : 'Unidades';
    $sql .= " ORDER BY $orden DESC LIMIT " . $n;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// 3) Top N clientes con mas compras (por total gastado en ventas completadas).
function reporteTopClientes($pdo, $f) {
    $rango = resolverRango($f['periodo'] ?? 'mes', $f['desde'] ?? '', $f['hasta'] ?? '');
    $n = isset($f['n']) ? max(1, (int)$f['n']) : 10;
    $params = [];
    $sql = "SELECT c.Num_Documento, CONCAT(c.Nombre,' ',c.Apellido) AS Cliente,
                   COUNT(v.id_Venta) AS Compras, SUM(v.Total) AS TotalGastado
            FROM venta v
            JOIN estado_venta ev ON ev.id_Estado_Venta = v.id_Estado_Venta AND ev.Nombre = 'Completada'
            JOIN clientes c      ON c.id_Cliente = v.id_Cliente
            WHERE 1=1";
    $sql .= condicionFecha('v.Fecha_hora', $rango, $params, 'V');
    $sql .= " GROUP BY c.id_Cliente, c.Num_Documento, c.Nombre, c.Apellido
              ORDER BY TotalGastado DESC LIMIT " . $n;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// 4) Ventas por vendedor (ranking): cantidad de ventas y total vendido.
function reporteVentasPorVendedor($pdo, $f) {
    $rango = resolverRango($f['periodo'] ?? 'mes', $f['desde'] ?? '', $f['hasta'] ?? '');
    $params = [];
    $sql = "SELECT CONCAT(e.Nombre,' ',e.Apellido) AS Vendedor, e.Usuario,
                   COUNT(v.id_Venta) AS Ventas, SUM(v.Total) AS TotalVendido
            FROM venta v
            JOIN estado_venta ev ON ev.id_Estado_Venta = v.id_Estado_Venta AND ev.Nombre = 'Completada'
            JOIN empleados e     ON e.id_Empleado = v.id_Empleado
            WHERE 1=1";
    $sql .= condicionFecha('v.Fecha_hora', $rango, $params, 'V');
    $sql .= " GROUP BY e.id_Empleado, e.Nombre, e.Apellido, e.Usuario
              ORDER BY TotalVendido DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// 5) Inventario. Filtros: producto, categoria, talla, color; opcion de stock <= umbral.
function reporteInventario($pdo, $f) {
    $params = [];
    $sql = "SELECT i.id_Inventario, p.Codigo, p.Nombre AS Producto, cat.Nombre AS Categoria,
                   t.Nombre AS Talla, co.Nombre AS Color, i.Stock, i.Stock_Reservado,
                   (i.Stock - i.Stock_Reservado) AS Disponible
            FROM inventario i
            JOIN producto p   ON p.id_Producto = i.id_Producto
            JOIN categoria cat ON cat.id_Categoria = p.id_Categoria
            JOIN talla t      ON t.id_Talla = i.id_Talla
            JOIN color co     ON co.id_Color = i.id_Color
            WHERE 1=1";
    if (!empty($f['id_Producto']))  { $sql .= " AND p.id_Producto = :prod"; $params[':prod'] = (int)$f['id_Producto']; }
    if (!empty($f['id_Categoria'])) { $sql .= " AND p.id_Categoria = :cat"; $params[':cat'] = (int)$f['id_Categoria']; }
    if (!empty($f['id_Talla']))     { $sql .= " AND i.id_Talla = :tal";     $params[':tal'] = (int)$f['id_Talla']; }
    if (!empty($f['id_Color']))     { $sql .= " AND i.id_Color = :col";     $params[':col'] = (int)$f['id_Color']; }
    if (isset($f['umbral']) && $f['umbral'] !== '') {
        $sql .= " AND i.Stock <= :umbral"; $params[':umbral'] = (int)$f['umbral'];
    }
    $sql .= " ORDER BY p.Nombre, t.id_Talla, co.Nombre";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// 6) Entradas de mercancia por proveedor y fechas.
function reporteEntradas($pdo, $f) {
    $rango = resolverRango($f['periodo'] ?? 'mes', $f['desde'] ?? '', $f['hasta'] ?? '');
    $params = [];
    $sql = "SELECT em.id_Entrada, em.Fecha, pr.Nombre AS Proveedor,
                   CONCAT(e.Nombre,' ',e.Apellido) AS Empleado,
                   COUNT(de.id_Detalle) AS Lineas,
                   COALESCE(SUM(de.Cantidad),0) AS Unidades,
                   COALESCE(SUM(de.Cantidad * de.Precio_unitario),0) AS Costo
            FROM entrada_mercancia em
            JOIN proveedor pr ON pr.id_Proveedor = em.id_Proveedor
            JOIN empleados e  ON e.id_Empleado = em.id_Empleado
            LEFT JOIN detalle_entrada de ON de.id_Entrada = em.id_Entrada
            WHERE 1=1";
    $sql .= condicionFecha('em.Fecha', $rango, $params, 'E');
    if (!empty($f['id_Proveedor'])) { $sql .= " AND em.id_Proveedor = :prov"; $params[':prov'] = (int)$f['id_Proveedor']; }
    $sql .= " GROUP BY em.id_Entrada, em.Fecha, pr.Nombre, e.Nombre, e.Apellido
              ORDER BY em.Fecha DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// 7) Anulaciones de ventas por fechas, empleado y motivo.
function reporteAnulaciones($pdo, $f) {
    $rango = resolverRango($f['periodo'] ?? 'mes', $f['desde'] ?? '', $f['hasta'] ?? '');
    $params = [];
    $sql = "SELECT av.id_Venta, av.Fecha_hora, av.Motivo,
                   CONCAT(e.Nombre,' ',e.Apellido) AS Empleado
            FROM anulacion_venta av
            JOIN empleados e ON e.id_Empleado = av.id_Empleado
            WHERE 1=1";
    $sql .= condicionFecha('av.Fecha_hora', $rango, $params, 'A');
    if (!empty($f['id_Empleado'])) { $sql .= " AND av.id_Empleado = :emp"; $params[':emp'] = (int)$f['id_Empleado']; }
    if (!empty($f['motivo']))      { $sql .= " AND av.Motivo LIKE :mot";   $params[':mot'] = '%' . trim($f['motivo']) . '%'; }
    $sql .= " ORDER BY av.Fecha_hora DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// 8) Ajustes de inventario por fechas y empleado.
function reporteAjustes($pdo, $f) {
    $rango = resolverRango($f['periodo'] ?? 'mes', $f['desde'] ?? '', $f['hasta'] ?? '');
    $params = [];
    $sql = "SELECT aj.id_Ajuste, aj.Fecha, aj.Cantidad_ajustada, aj.Motivo,
                   p.Nombre AS Producto, t.Nombre AS Talla, co.Nombre AS Color,
                   CONCAT(e.Nombre,' ',e.Apellido) AS Empleado
            FROM ajuste_inventario aj
            JOIN inventario i ON i.id_Inventario = aj.id_Inventario
            JOIN producto p   ON p.id_Producto = i.id_Producto
            JOIN talla t      ON t.id_Talla = i.id_Talla
            JOIN color co     ON co.id_Color = i.id_Color
            JOIN empleados e  ON e.id_Empleado = aj.id_Empleado
            WHERE 1=1";
    $sql .= condicionFecha('aj.Fecha', $rango, $params, 'A');
    if (!empty($f['id_Empleado'])) { $sql .= " AND aj.id_Empleado = :emp"; $params[':emp'] = (int)$f['id_Empleado']; }
    $sql .= " ORDER BY aj.Fecha DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// 9) Empleados. Filtros: cargo, estado, busqueda por nombre o usuario.
function reporteEmpleados($pdo, $f) {
    $params = [];
    $sql = "SELECT e.Num_Documento, CONCAT(e.Nombre,' ',e.Apellido) AS Empleado, e.Usuario,
                   e.Correo, ca.Tipo AS Cargo, ee.Nombre AS Estado, eb.Nombre AS Bloqueo
            FROM empleados e
            JOIN cargo ca           ON ca.id_Cargo = e.id_Cargo
            JOIN estado_empleado ee ON ee.id_Estado_Emp = e.id_Estado_Emp
            JOIN estado_bloqueo eb  ON eb.id_Estado_Bloq = e.id_Estado_Bloq
            WHERE 1=1";
    if (!empty($f['id_Cargo'])) { $sql .= " AND e.id_Cargo = :cargo"; $params[':cargo'] = (int)$f['id_Cargo']; }
    if (!empty($f['estado']))   { $sql .= " AND ee.Nombre = :estado"; $params[':estado'] = $f['estado']; }
    if (!empty($f['buscar'])) {
        $sql .= " AND (e.Nombre LIKE :b1 OR e.Apellido LIKE :b2 OR e.Usuario LIKE :b3)";
        $like = '%' . trim($f['buscar']) . '%';
        $params[':b1'] = $like; $params[':b2'] = $like; $params[':b3'] = $like;
    }
    $sql .= " ORDER BY e.Apellido, e.Nombre";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// 10) Descuentos: vigentes, vencidos o por producto.
function reporteDescuentos($pdo, $f) {
    $params = [];
    $sql = "SELECT p.Codigo, p.Nombre AS Producto, td.Nombre AS Tipo, d.Valor,
                   d.Fecha_inicio, d.Fecha_fin, ed.Nombre AS Estado
            FROM descuento d
            JOIN producto p        ON p.id_Producto = d.id_Producto
            JOIN tipo_descuento td ON td.id_Tipo_Desc = d.id_Tipo_Desc
            JOIN estado_descuento ed ON ed.id_Estado_Desc = d.id_Estado_Desc
            WHERE 1=1";
    $cual = $f['vigencia'] ?? 'todos';
    if ($cual === 'vigentes') {
        // Activo y con hoy dentro del rango
        $sql .= " AND ed.Nombre = 'Activo' AND d.Fecha_inicio <= :hoy1 AND d.Fecha_fin >= :hoy2";
        $params[':hoy1'] = date('Y-m-d'); $params[':hoy2'] = date('Y-m-d');
    } elseif ($cual === 'vencidos') {
        $sql .= " AND d.Fecha_fin < :hoy3";
        $params[':hoy3'] = date('Y-m-d');
    }
    if (!empty($f['id_Producto'])) { $sql .= " AND d.id_Producto = :prod"; $params[':prod'] = (int)$f['id_Producto']; }
    $sql .= " ORDER BY d.Fecha_fin DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
