<?php
// Mostrar erros em desenvolvimento
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Iniciar sessão (necessário para login, permissões, sessões de loja, etc.)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Config banco
define('DB_HOST', 'localhost');
define('DB_NAME', 'dbname');
define('DB_USER', 'dbuser');
define('DB_PASS', 'dbpass');

// Caminhos básicos
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('PUBLIC_PATH', BASE_PATH . '/public');
$host = $_SERVER['HTTP_HOST'] ?? '';
define('BASE_URL', 'https://' . $host);

// Autoload bem simples
spl_autoload_register(function($class) {
    $paths = [
        APP_PATH . '/core/' . $class . '.php',
        APP_PATH . '/controllers/' . $class . '.php',
        APP_PATH . '/models/' . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// ➜ Carregar helpers globais
require_once APP_PATH . '/helpers/auth.php';
require_once APP_PATH . '/helpers/multi_loja.php';
require_once APP_PATH . '/helpers/tenant.php';
