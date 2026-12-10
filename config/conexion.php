<?php
// ============================================================================
// CONFIGURACIÓN DE CONEXIÓN AUTOMÁTICA (XAMPP LOCAL & INFINITYFREE)
// ============================================================================

// Detectar si estamos navegando localmente o en el servidor web
$hostActual = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
$esCliWindows = (php_sapi_name() === 'cli' && strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');

// Si el host incluye "localhost" o "127.0.0.1" (o se ejecuta por CLI en XAMPP Windows), estamos en la PC
if ($esCliWindows || strpos($hostActual, 'localhost') !== false || strpos($hostActual, '127.0.0.1') !== false) {
    // ------------------------------------------------------------------------
    // ENTORNO LOCAL (XAMPP)
    // ------------------------------------------------------------------------
    $servidor   = "localhost";
    $usuario    = "root";
    $clave      = "";
    $base_datos = "tienda";
    $puerto     = 3307;

    $conn = new mysqli($servidor, $usuario, $clave, $base_datos, $puerto);
} else {
    // ------------------------------------------------------------------------
    // ENTORNO NUBE (INFINITYFREE)
    // ------------------------------------------------------------------------
    $servidor   = "sql308.infinityfree.com";
    $usuario    = "if0_43374146";
    $clave      = "HlRoIpqmKKW"; // Tu contraseña exacta de MySQL en InfinityFree
    $base_datos = "if0_43374146_tienda";
    $puerto     = 3306;

    $conn = new mysqli($servidor, $usuario, $clave, $base_datos, $puerto);
}

// 2. Verificar si hubo errores de conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// 3. Configurar la codificación de caracteres en utf8mb4
$conn->set_charset("utf8mb4");

// 3.5. Sincronizar zona horaria de Nicaragua (UTC-6 permanente, sin horario de verano)
// Aplica tanto a PHP (date()) como a MySQL (NOW() / CURRENT_TIMESTAMP) en local y hosting
date_default_timezone_set('America/Managua');
@$conn->query("SET time_zone = '-06:00'");

// 4. Tasa de cambio oficial del sistema (Córdobas por $1 USD)
if (!defined('TASA_CAMBIO')) {
    define('TASA_CAMBIO', 36.62);
}

// 5. Helper global: ¿se exige caja abierta a los Administradores? (0 = Opcional, 1 = Obligatoria)
if (!function_exists('obtenerExigirCajaAdmin')) {
    function obtenerExigirCajaAdmin($conn) {
        if (!$conn) return false;
        $res = @$conn->query("SELECT exigir_caja_admin FROM configuracion_web WHERE id = 1 LIMIT 1");
        if ($res && $row = $res->fetch_assoc()) {
            return intval($row['exigir_caja_admin'] ?? 0) === 1;
        }
        return false;
    }
}

// ============================================================================
// CONFIGURACIÓN DE RUTAS DINÁMICAS Y PORTABILIDAD (LOCAL & PRODUCCIÓN)
// ============================================================================

// Ruta física absoluta del proyecto en el servidor de archivos (Linux / Windows)
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', str_replace('\\', '/', dirname(__DIR__)));
}

// Subdirectorio base en la URL web (ej: '/Tienda_perfumenes' en XAMPP o '' en InfinityFree)
if (!defined('BASE_PATH')) {
    $basePath = '';

    if (isset($_SERVER['HTTP_HOST'])) {
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']) : '';
        $root = ROOT_PATH;

        if (!empty($docRoot) && stripos($root, $docRoot) === 0) {
            $sub = substr($root, strlen($docRoot));
            $sub = '/' . trim(str_replace('\\', '/', $sub), '/');
            if ($sub !== '/') {
                $basePath = $sub;
            }
        } elseif (isset($_SERVER['SCRIPT_NAME'])) {
            $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
            $sub = preg_replace('#/(views/(admin|public)(/includes)?|controllers|config)$#i', '', $scriptDir);
            $sub = '/' . trim($sub, '/');
            if ($sub !== '/') {
                $basePath = $sub;
            }
        }
    }

    // Respaldo de compatibilidad en entornos locales con nombre histórico de carpeta
    if (empty($basePath) && isset($_SERVER['REQUEST_URI']) && stripos($_SERVER['REQUEST_URI'], '/Tienda_perfumenes') !== false) {
        $basePath = '/Tienda_perfumenes';
    }

    define('BASE_PATH', $basePath);
}

// URL completa base (protocolo + dominio + subdirectorio)
if (!defined('BASE_URL')) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    $protocol = $isHttps ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    define('BASE_URL', $protocol . $host . BASE_PATH);
}

// ============================================================================
// FUNCIONES AUXILIARES GLOBALES PARA RESOLUCIÓN DE RUTAS
// ============================================================================

if (!function_exists('url')) {
    function url($path = '') {
        $p = '/' . ltrim($path, '/');
        return ($p === '/') ? (BASE_PATH ?: '/') : BASE_PATH . $p;
    }
}

if (!function_exists('asset')) {
    function asset($path) {
        return BASE_PATH . '/' . ltrim($path, '/');
    }
}

if (!function_exists('upload')) {
    function upload($path) {
        return BASE_PATH . '/' . ltrim($path, '/');
    }
}

if (!function_exists('ruta_almacenamiento')) {
    function ruta_almacenamiento($path = '') {
        return ROOT_PATH . ($path ? '/' . ltrim($path, '/') : '');
    }
}

if (!function_exists('resolverUrlImagen')) {
    function resolverUrlImagen($url) {
        if (empty($url)) return '';
        if (preg_match('/^https?:\/\//i', $url) || strpos($url, 'data:') === 0) return $url;
        $limpio = preg_replace('/^(\.\.\/)+/', '', trim($url));
        $limpio = ltrim($limpio, '/');
        if (strpos($limpio, 'Tienda_perfumenes/') === 0) {
            $limpio = substr($limpio, strlen('Tienda_perfumenes/'));
        }
        if (strpos($limpio, 'uploads/') !== 0 && strpos($limpio, 'assets/') !== 0) {
            $limpio = 'uploads/productos/' . $limpio;
        }
        $partes = explode('/', $limpio);
        $partesEncoded = array_map('rawurlencode', $partes);
        return (defined('BASE_PATH') ? BASE_PATH : '') . '/' . implode('/', $partesEncoded);
    }
}
?>