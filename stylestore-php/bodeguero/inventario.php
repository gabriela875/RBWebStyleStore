<?php
/*
 * StyleStore - Programacion Web
 * Integrantes:
 *   REYES LUNA GABRIELA - 20241578123
 *   FARFAN MAURICIO ERICK - 20241578110
 *   SUAREZ RINCON PEDRO - 20241578103
 *   BALDERRAMA KAROL DANIELA - 20241578038
 */
// Pagina de inventario del Bodeguero: solo consulto stock, no hago ajustes manuales.
require_once __DIR__ . '/../includes/proteger.php';
protegerPagina('Bodeguero');

$tituloPagina = 'Inventario';
$subtituloPagina = 'Stock por talla y color';
$itemActivo = 'inventario';
$base = defined('URL_BASE') ? URL_BASE : '';
$puedeAjustar = false; // al Bodeguero no le dejo hacer ajustes, eso es solo del Admin
require __DIR__ . '/../includes/encabezado.php';
require __DIR__ . '/../includes/inventario_vista.php';
require __DIR__ . '/../includes/pie.php';
