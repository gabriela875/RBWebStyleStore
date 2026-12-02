<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Esta es la plantilla de conexion: copio este archivo como "conexion.php" y ajusto los valores.
// En XAMPP por defecto el usuario es "root" y la contrasena va vacia.

define('BD_HOST', 'localhost');
define('BD_PUERTO', 3306);     // XAMPP usa 3306 por defecto; cambialo si MySQL corre en otro puerto (ej. 3307)
define('BD_NOMBRE', 'bd_stylestore');
define('BD_USUARIO', 'root');
define('BD_CONTRASENA', ''); // XAMPP: vacia por defecto

// Modo desarrollo: si es true, muestra el enlace de recuperacion en pantalla
// cuando el envio de correo falla. En produccion debe ser false.
define('MODO_DESARROLLO', true);

// Configuracion del correo para PHPMailer (recuperar contrasena).
// Usa una contrasena de aplicacion de Gmail (no tu contrasena normal).
define('CORREO_HOST', 'smtp.gmail.com');
define('CORREO_PUERTO', 587);
define('CORREO_USUARIO', 'tucorreo@gmail.com');
define('CORREO_CONTRASENA', 'contrasena-de-aplicacion');
define('CORREO_REMITENTE', 'tucorreo@gmail.com');
define('CORREO_NOMBRE', 'StyleStore');

// URL base del sitio (para armar el enlace de recuperacion)
define('URL_BASE', 'http://localhost/stylestore-php');

function conectar() {
    $dsn = 'mysql:host=' . BD_HOST . ';port=' . BD_PUERTO . ';dbname=' . BD_NOMBRE . ';charset=utf8mb4';
    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        // Consultas bufferizadas: evita el error "Cannot execute queries while
        // other unbuffered queries are active" cuando una consulta se ejecuta
        // justo despues de otra cuyo resultado no se consumio por completo
        // (pasa dentro de las transacciones de ventas y entradas).
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
    ];
    return new PDO($dsn, BD_USUARIO, BD_CONTRASENA, $opciones);
}
