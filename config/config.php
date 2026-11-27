<?php
/**
 * Configuración general del proyecto.
 * Ajusta el puerto si tu MySQL de XAMPP usa otro (por defecto 3306).
 */
declare(strict_types=1);

define('DB_HOST', '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '4404');
define('DB_NAME', 'eav_tienda');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'Catálogo EAV · AJAX');
