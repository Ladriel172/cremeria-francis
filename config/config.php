<?php
// ============================================================
// CREMERÍA FRANCIS — Configuración del sistema
// /config/config.php
// ============================================================

// Zona horaria
date_default_timezone_set('America/Mexico_City');

// Entorno (development / production)
define('APP_ENV', 'development');

// Rutas
define('APP_ROOT',  dirname(__DIR__));
define('APP_URL',   'http://localhost/cremeria_francis');

// Base de datos
define('DB_HOST',   'localhost');
define('DB_NAME',   'cremeria_francis');
define('DB_USER',   'root');
define('DB_PASS',   '');
define('DB_CHARSET','utf8mb4');

// Sesión
define('SESSION_NAME', 'cremeria_session');
define('SESSION_LIFETIME', 3600 * 8); // 8 horas

// Uploads
define('UPLOADS_PATH', APP_ROOT . '/uploads/');
define('UPLOADS_URL',  APP_URL  . '/uploads/');
define('IMG_MAX_SIZE', 2 * 1024 * 1024); // 2 MB
define('IMG_ALLOWED',  ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

// Paginación
define('ITEMS_PER_PAGE', 20);

// Versión
define('APP_VERSION', '1.0.0');
define('APP_NAME',    'Cremería Francis');

// Errores (solo mostrar en desarrollo)
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
