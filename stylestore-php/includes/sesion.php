<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Manejo la sesion del empleado que inicio sesion.
// Incluyo este archivo al inicio de cada pagina protegida.

require_once __DIR__ . '/../config/conexion.php';

// Tiempo maximo de inactividad: 30 minutos (en segundos)
define('TIEMPO_INACTIVIDAD', 30 * 60);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Tras un login correcto guardo en la sesion los datos del empleado.
function iniciarSesionEmpleado($empleado) {
    $_SESSION['id_Empleado']  = $empleado['id_Empleado'];
    $_SESSION['usuario']      = $empleado['Usuario'];
    $_SESSION['nombre']       = $empleado['Nombre'];
    $_SESSION['apellido']     = $empleado['Apellido'];
    $_SESSION['cargo']        = $empleado['Cargo'];      // 'Administrador' | 'Vendedor' | 'Bodeguero'
    $_SESSION['ultima_actividad'] = time();
}

function cerrarSesion() {
    $_SESSION = [];
    session_destroy();
}

function hayEmpleadoLogueado() {
    return isset($_SESSION['id_Empleado']);
}

// Si pasaron mas de 30 minutos sin actividad cierro la sesion y devuelvo true.
function verificarInactividad() {
    if (!hayEmpleadoLogueado()) {
        return false;
    }
    if (isset($_SESSION['ultima_actividad'])
        && (time() - $_SESSION['ultima_actividad']) > TIEMPO_INACTIVIDAD) {
        cerrarSesion();
        return true;
    }
    // Como hubo actividad, renuevo la marca de tiempo para que no expire
    $_SESSION['ultima_actividad'] = time();
    return false;
}

function empleadoActivoId()     { return $_SESSION['id_Empleado'] ?? null; }
function empleadoActivoCargo()  { return $_SESSION['cargo'] ?? null; }
function empleadoActivoNombre() {
    return trim(($_SESSION['nombre'] ?? '') . ' ' . ($_SESSION['apellido'] ?? ''));
}
