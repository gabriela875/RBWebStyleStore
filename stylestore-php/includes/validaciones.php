<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Valido en el SERVIDOR.
// Repito aqui las mismas reglas que tengo en el cliente en assets/js/validaciones.js.

// Acepto solo letras (con tildes y ñ) y espacios; lo uso para nombres y apellidos.
function soloLetras($texto) {
    return preg_match('/^[A-Za-zÁÉÍÓÚáéíóúÑñ ]+$/u', trim($texto)) === 1;
}

// Acepto solo numeros; lo uso para documento y telefono.
function soloNumeros($texto) {
    return preg_match('/^[0-9]+$/', trim($texto)) === 1;
}

function emailValido($correo) {
    return filter_var(trim($correo), FILTER_VALIDATE_EMAIL) !== false;
}

// Reviso que la fecha venga en formato AAAA-MM-DD.
function fechaValida($fecha) {
    $f = trim($fecha);
    $d = DateTime::createFromFormat('Y-m-d', $f);
    return $d && $d->format('Y-m-d') === $f;
}

function requerido($valor) {
    return isset($valor) && trim($valor) !== '';
}

// Exijo una longitud minima, que por defecto dejo en 6 pensando en las contrasenas.
function longitudMinima($texto, $min = 6) {
    return mb_strlen(trim($texto)) >= $min;
}

// Exijo que el numero sea mayor que cero; lo uso para precios y cantidades.
function mayorQueCero($valor) {
    return is_numeric($valor) && (float)$valor > 0;
}

// Recorro una lista de reglas y devuelvo el primer mensaje de error, o null si pasan todas.
// $reglas es un arreglo de ['condicion' => bool, 'mensaje' => string].
function primerError($reglas) {
    foreach ($reglas as $regla) {
        if (!$regla['condicion']) {
            return $regla['mensaje'];
        }
    }
    return null;
}
