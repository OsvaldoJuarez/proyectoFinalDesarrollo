<?php
/**
 * Arranque común: configuración, sesión, conexión PDO y funciones auxiliares.
 * Todas las páginas incluyen este archivo en su primera línea.
 */
require_once __DIR__ . '/config.php';

session_name('WISPYSSESSID');
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $ex) {
            http_response_code(500);
            exit('<h1>Error de conexión</h1><p>No se pudo conectar con la base de datos. '
                . 'Verifica que MySQL esté encendido y que el script <code>database/wispys_jerseys.sql</code> se haya importado.</p>');
        }
    }
    return $pdo;
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
