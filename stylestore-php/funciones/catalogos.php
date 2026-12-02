<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Gestion de las tablas de catalogo. Trabajo con una lista blanca fija: el nombre real de la tabla
// nunca llega del usuario, solo una clave que yo controlo aqui.

require_once __DIR__ . '/../config/conexion.php';

// Para cada catalogo defino: tabla real, su PK, la columna de nombre, el largo maximo del SQL,
// una etiqueta para mostrar y los valores que el codigo usa por nombre y por eso no se pueden renombrar.
function catalogosPermitidos() {
    return [
        'cargo'            => ['tabla' => 'cargo',            'pk' => 'id_Cargo',       'col' => 'Tipo',   'max' => 50, 'etiqueta' => 'Cargos',               'protegidos' => ['Administrador','Vendedor','Bodeguero']],
        'categoria'        => ['tabla' => 'categoria',        'pk' => 'id_Categoria',   'col' => 'Nombre', 'max' => 50, 'etiqueta' => 'Categorías',           'protegidos' => []],
        'talla'            => ['tabla' => 'talla',            'pk' => 'id_Talla',       'col' => 'Nombre', 'max' => 10, 'etiqueta' => 'Tallas',               'protegidos' => []],
        'color'            => ['tabla' => 'color',            'pk' => 'id_Color',       'col' => 'Nombre', 'max' => 50, 'etiqueta' => 'Colores',              'protegidos' => []],
        'tipo_documento'   => ['tabla' => 'tipo_documento',   'pk' => 'id_Tipo_Doc',    'col' => 'Nombre', 'max' => 30, 'etiqueta' => 'Tipos de documento',   'protegidos' => []],
        'genero'           => ['tabla' => 'genero',           'pk' => 'id_Genero',      'col' => 'Nombre', 'max' => 30, 'etiqueta' => 'Géneros',              'protegidos' => []],
        'tipo_descuento'   => ['tabla' => 'tipo_descuento',   'pk' => 'id_Tipo_Desc',   'col' => 'Nombre', 'max' => 30, 'etiqueta' => 'Tipos de descuento',   'protegidos' => ['Porcentaje','Valor Fijo']],
        'metodo_pago'      => ['tabla' => 'metodo_pago',      'pk' => 'id_Metodo_Pago', 'col' => 'Nombre', 'max' => 50, 'etiqueta' => 'Métodos de pago',      'protegidos' => ['Efectivo','Tarjeta','Transferencia']],
        'estado_producto'  => ['tabla' => 'estado_producto',  'pk' => 'id_Estado_Prod', 'col' => 'Nombre', 'max' => 30, 'etiqueta' => 'Estados de producto',  'protegidos' => ['Disponible','Agotado','Descontinuado']],
        'estado_venta'     => ['tabla' => 'estado_venta',     'pk' => 'id_Estado_Venta','col' => 'Nombre', 'max' => 30, 'etiqueta' => 'Estados de venta',     'protegidos' => ['Pendiente','Completada','Anulada']],
        'estado_empleado'  => ['tabla' => 'estado_empleado',  'pk' => 'id_Estado_Emp',  'col' => 'Nombre', 'max' => 30, 'etiqueta' => 'Estados de empleado',  'protegidos' => ['Activo','Inactivo']],
        'estado_descuento' => ['tabla' => 'estado_descuento', 'pk' => 'id_Estado_Desc', 'col' => 'Nombre', 'max' => 30, 'etiqueta' => 'Estados de descuento', 'protegidos' => ['Activo','Inactivo']],
        'estado_bloqueo'   => ['tabla' => 'estado_bloqueo',   'pk' => 'id_Estado_Bloq', 'col' => 'Nombre', 'max' => 20, 'etiqueta' => 'Estados de bloqueo',   'protegidos' => ['Desbloqueado','Bloqueado']],
        'estado_proveedor' => ['tabla' => 'estado_proveedor', 'pk' => 'id_Estado_Prov', 'col' => 'Nombre', 'max' => 20, 'etiqueta' => 'Estados de proveedor', 'protegidos' => ['Activo','Inactivo']],
    ];
}

// Traduzco la clave que me manda el usuario a la definicion real, o lanzo error si no esta en la lista.
function catalogoDef($clave) {
    $cats = catalogosPermitidos();
    if (!isset($cats[$clave])) {
        throw new Exception('Catálogo no válido');
    }
    return $cats[$clave];
}

// Listo los valores de un catalogo. Admite buscar por su columna de nombre.
function listarCatalogo($pdo, $clave, $buscar = '') {
    $d = catalogoDef($clave);
    // La tabla y las columnas salen de mi lista blanca, nunca del usuario, por eso las interpolo sin riesgo.
    $sql = "SELECT {$d['pk']} AS id, {$d['col']} AS nombre FROM {$d['tabla']}";
    $params = [];
    if (trim($buscar) !== '') {
        $sql .= " WHERE {$d['col']} LIKE :b";
        $params[':b'] = '%' . trim($buscar) . '%';
    }
    $sql .= " ORDER BY {$d['col']}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function obtenerValorCatalogo($pdo, $clave, $id) {
    $d = catalogoDef($clave);
    $stmt = $pdo->prepare("SELECT {$d['pk']} AS id, {$d['col']} AS nombre FROM {$d['tabla']} WHERE {$d['pk']} = :id");
    $stmt->execute([':id' => $id]);
    $fila = $stmt->fetch();
    $stmt->closeCursor();
    return $fila ?: null;
}

// Reviso que el nombre sea obligatorio, no supere el largo del SQL y no exista ya (excluyo un id al editar).
function validarNombreCatalogo($pdo, $d, $nombre, $idExcluir = 0) {
    $nombre = trim($nombre);
    if ($nombre === '') {
        throw new Exception('El nombre es obligatorio');
    }
    if (mb_strlen($nombre) > $d['max']) {
        throw new Exception('El nombre no puede superar ' . $d['max'] . ' caracteres');
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$d['tabla']} WHERE {$d['col']} = :nombre AND {$d['pk']} <> :id");
    $stmt->execute([':nombre' => $nombre, ':id' => $idExcluir]);
    if ($stmt->fetchColumn() > 0) {
        throw new Exception('Ya existe un valor con ese nombre');
    }
}

function crearValorCatalogo($pdo, $clave, $nombre) {
    $d = catalogoDef($clave);
    validarNombreCatalogo($pdo, $d, $nombre, 0);
    $pdo->prepare("INSERT INTO {$d['tabla']} ({$d['col']}) VALUES (:nombre)")
        ->execute([':nombre' => trim($nombre)]);
}

// Al editar no permito renombrar un valor protegido (el codigo lo usa por su nombre exacto).
function editarValorCatalogo($pdo, $clave, $id, $nombre) {
    $d = catalogoDef($clave);
    $actual = obtenerValorCatalogo($pdo, $clave, $id);
    if (!$actual) {
        throw new Exception('El valor no existe');
    }
    if (in_array($actual['nombre'], $d['protegidos'], true) && trim($nombre) !== $actual['nombre']) {
        throw new Exception('Este valor lo usa el sistema y no se puede renombrar; solo puedes agregar valores nuevos');
    }
    validarNombreCatalogo($pdo, $d, $nombre, (int)$id);
    $pdo->prepare("UPDATE {$d['tabla']} SET {$d['col']} = :nombre WHERE {$d['pk']} = :id")
        ->execute([':nombre' => trim($nombre), ':id' => $id]);
}
