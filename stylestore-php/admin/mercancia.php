<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Entrada de mercancia (Administrador).
require_once __DIR__ . '/../includes/proteger.php';
protegerPagina('Administrador');

$tituloPagina = 'Entrada de Mercancía';
$subtituloPagina = 'Registrar productos que ingresan de un proveedor';
$itemActivo = 'mercancia';
$base = defined('URL_BASE') ? URL_BASE : '';
require __DIR__ . '/../includes/encabezado.php';
require __DIR__ . '/../includes/mercancia_vista.php';
require __DIR__ . '/../includes/pie.php';
