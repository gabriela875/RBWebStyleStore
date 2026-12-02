<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Manejo los errores de base de datos de forma uniforme para los endpoints de api/.
// Siempre dejo el detalle real en el log del servidor.
// En modo desarrollo ademas devuelvo el mensaje real en el JSON para poder diagnosticar;
// en produccion solo muestro un mensaje generico para no filtrar informacion.

require_once __DIR__ . '/../config/conexion.php';

// Armo la respuesta JSON para un error de base de datos.
// $e: la excepcion capturada. $contexto: texto corto para el log (ej. 'completar venta').
function respuestaErrorBD($e, $contexto = '') {
    $real = $e->getMessage();
    // Pase lo que pase dejo rastro en el log del servidor
    error_log('[StyleStore] Error BD' . ($contexto ? " ($contexto)" : '') . ': ' . $real);

    $desarrollo = defined('MODO_DESARROLLO') && MODO_DESARROLLO;
    return [
        'ok'      => false,
        'mensaje' => $desarrollo ? ('Error de base de datos: ' . $real) : 'Error de base de datos',
    ];
}
