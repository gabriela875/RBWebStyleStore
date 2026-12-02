<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Protejo paginas y endpoints por autenticacion y rol.
// Lo incluyo despues de sesion.php.

require_once __DIR__ . '/sesion.php';

function urlLogin() {
    return (defined('URL_BASE') ? URL_BASE : '') . '/index.php';
}

// Protejo una PAGINA exigiendo sesion y, si me pasan cargos, que el empleado tenga uno de ellos.
// Si no cumple lo mando al login, y si la sesion expiro por inactividad se lo aviso con un parametro.
function protegerPagina($cargosPermitidos = null) {
    if (verificarInactividad()) {
        header('Location: ' . urlLogin() . '?inactividad=1');
        exit;
    }
    if (!hayEmpleadoLogueado()) {
        header('Location: ' . urlLogin());
        exit;
    }
    if ($cargosPermitidos !== null) {
        $cargos = is_array($cargosPermitidos) ? $cargosPermitidos : [$cargosPermitidos];
        if (!in_array(empleadoActivoCargo(), $cargos, true)) {
            // Si el rol no es el permitido lo mando a su propio dashboard, no al login
            header('Location: ' . dashboardDeCargo(empleadoActivoCargo()));
            exit;
        }
    }
}

// Protejo un ENDPOINT de api/ igual que una pagina, pero cuando falla respondo con JSON en vez de redirigir.
function protegerApi($cargosPermitidos = null) {
    header('Content-Type: application/json; charset=utf-8');
    if (verificarInactividad()) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'mensaje' => 'Sesión expirada por inactividad', 'expirado' => true]);
        exit;
    }
    if (!hayEmpleadoLogueado()) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'mensaje' => 'No ha iniciado sesión', 'expirado' => true]);
        exit;
    }
    if ($cargosPermitidos !== null) {
        $cargos = is_array($cargosPermitidos) ? $cargosPermitidos : [$cargosPermitidos];
        if (!in_array(empleadoActivoCargo(), $cargos, true)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'mensaje' => 'No tiene permiso para esta acción']);
            exit;
        }
    }
}

function dashboardDeCargo($cargo) {
    $base = defined('URL_BASE') ? URL_BASE : '';
    switch ($cargo) {
        case 'Administrador': return $base . '/admin/dashboard.php';
        case 'Vendedor':      return $base . '/vendedor/dashboard.php';
        case 'Bodeguero':     return $base . '/bodeguero/dashboard.php';
        default:              return $base . '/index.php';
    }
}
