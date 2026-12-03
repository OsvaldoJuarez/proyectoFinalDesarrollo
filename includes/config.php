<?php
/**
 * Configuración general de Wispy's Jerseys.
 * Ajusta las credenciales de la base de datos si tu MySQL no usa los valores de XAMPP.
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'wispys_jerseys');
define('DB_USER', 'root');
define('DB_PASS', '');

define('SITE_NAME', "Wispy's Jerseys");
define('SLOGAN', 'Viste la pasión de tu equipo');
define('COSTO_ENVIO', 149.00);          // tarifa fija de envío (MXN)
define('TALLAS', ['S', 'M', 'L', 'XL']);
define('MAX_POR_PRODUCTO', 10);         // piezas máximas por talla en el carrito
define('STOCK_BAJO', 3);                // umbral de alerta en el panel

// URL base calculada automáticamente (funciona en http://localhost/wispys-jerseys/ y en php -S)
$__root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$__doc  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? $__root));
$__base = (stripos($__root, $__doc) === 0) ? substr($__root, strlen($__doc)) : '';
define('BASE_URL', rtrim($__base, '/') . '/');

date_default_timezone_set('America/Mexico_City');
