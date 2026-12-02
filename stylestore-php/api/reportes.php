<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Endpoint de reportes del Administrador. Cada tipo arma su consulta y devuelve filas + encabezado.
require_once __DIR__ . '/../includes/proteger.php';
require_once __DIR__ . '/../includes/validaciones.php';
require_once __DIR__ . '/../includes/errores.php';
require_once __DIR__ . '/../funciones/reportes.php';

protegerApi('Administrador');

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
$f = $_POST; // los filtros llegan por POST

// Mapa de tipo de reporte -> [funcion, titulo para mostrar]
$reportes = [
    'ventas_periodo'    => ['reporteVentasPorPeriodo', 'Ventas por periodo'],
    'top_productos'     => ['reporteTopProductos',     'Top productos más vendidos'],
    'top_clientes'      => ['reporteTopClientes',      'Top clientes con más compras'],
    'ventas_vendedor'   => ['reporteVentasPorVendedor', 'Ventas por vendedor'],
    'inventario'        => ['reporteInventario',       'Inventario'],
    'entradas'          => ['reporteEntradas',         'Entradas de mercancía'],
    'anulaciones'       => ['reporteAnulaciones',      'Anulaciones de ventas'],
    'ajustes'           => ['reporteAjustes',          'Ajustes de inventario'],
    'empleados'         => ['reporteEmpleados',        'Empleados'],
    'descuentos'        => ['reporteDescuentos',       'Descuentos'],
];

try {
    $pdo = conectar();

    if ($accion === 'generar') {
        $tipo = $_POST['tipo'] ?? '';
        if (!isset($reportes[$tipo])) {
            echo json_encode(['ok' => false, 'mensaje' => 'Tipo de reporte no válido']);
            exit;
        }
        // Valido el rango personalizado en el servidor antes de consultar
        if (($f['periodo'] ?? '') === 'rango') {
            if (!fechaValida($f['desde'] ?? '') || !fechaValida($f['hasta'] ?? '')) {
                echo json_encode(['ok' => false, 'mensaje' => 'Debe indicar un rango de fechas válido']);
                exit;
            }
            if (($f['hasta'] ?? '') < ($f['desde'] ?? '')) {
                echo json_encode(['ok' => false, 'mensaje' => 'La fecha fin no puede ser anterior a la fecha inicio']);
                exit;
            }
        }
        list($fn, $titulo) = $reportes[$tipo];
        $datos = $fn($pdo, $f);
        echo json_encode([
            'ok'     => true,
            'titulo' => $titulo,
            'datos'  => $datos,
            'vacio'  => count($datos) === 0,
        ]);
        exit;
    }

    // Catalogos para armar los filtros de la pantalla
    if ($accion === 'catalogos') {
        echo json_encode([
            'ok' => true,
            'vendedores' => $pdo->query("SELECT e.id_Empleado, CONCAT(e.Nombre,' ',e.Apellido) AS Nombre
                                         FROM empleados e JOIN cargo c ON c.id_Cargo = e.id_Cargo
                                         WHERE c.Tipo IN ('Administrador','Vendedor') ORDER BY e.Nombre")->fetchAll(),
            'empleados'  => $pdo->query("SELECT id_Empleado, CONCAT(Nombre,' ',Apellido) AS Nombre FROM empleados ORDER BY Nombre")->fetchAll(),
            'clientes'   => $pdo->query("SELECT id_Cliente, CONCAT(Nombre,' ',Apellido,' (',Num_Documento,')') AS Nombre FROM clientes ORDER BY Nombre")->fetchAll(),
            'productos'  => $pdo->query("SELECT id_Producto, CONCAT(Nombre,' (',Codigo,')') AS Nombre FROM producto ORDER BY Nombre")->fetchAll(),
            'categorias' => $pdo->query("SELECT id_Categoria, Nombre FROM categoria ORDER BY Nombre")->fetchAll(),
            'tallas'     => $pdo->query("SELECT id_Talla, Nombre FROM talla ORDER BY id_Talla")->fetchAll(),
            'colores'    => $pdo->query("SELECT id_Color, Nombre FROM color ORDER BY Nombre")->fetchAll(),
            'metodos'    => $pdo->query("SELECT id_Metodo_Pago, Nombre FROM metodo_pago ORDER BY id_Metodo_Pago")->fetchAll(),
            'cargos'     => $pdo->query("SELECT id_Cargo, Tipo AS Nombre FROM cargo ORDER BY id_Cargo")->fetchAll(),
            'proveedores'=> $pdo->query("SELECT id_Proveedor, Nombre FROM proveedor ORDER BY Nombre")->fetchAll(),
        ]);
        exit;
    }

    echo json_encode(['ok' => false, 'mensaje' => 'Acción no válida']);

} catch (PDOException $e) {
    echo json_encode(respuestaErrorBD($e, 'reportes/' . $accion));
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()]);
}
