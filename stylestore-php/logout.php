<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Cierro la sesion y vuelvo al login.
require_once __DIR__ . '/includes/sesion.php';
cerrarSesion();
header('Location: ' . (defined('URL_BASE') ? URL_BASE : '') . '/index.php');
exit;
