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
    // ENTORNO NUBE (IFASTNET / CPANEL)
    // ------------------------------------------------------------------------
    $servidor   = "localhost";
    $usuario    = "permeria_EnmaRamos";
    $clave      = "Elaine29*";
    $base_datos = "permeria_tienda";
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

// 6. Helper global: Super Administrador / Soporte Técnico (acceso exclusivo a Respaldos y Optimización de Imágenes)
if (!defined('SUPER_ADMIN_EMAIL')) {
    define('SUPER_ADMIN_EMAIL', 'mcdavo1309@gmail.com');
}

if (!function_exists('esSuperAdmin')) {
    function esSuperAdmin($conn = null) {
        $uid = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 0));
        if ($uid <= 0) {
            return false;
        }

        $emailSesion = strtolower(trim((string)($_SESSION['email'] ?? ($_SESSION['email_usuario'] ?? ''))));
        if ($emailSesion === strtolower(SUPER_ADMIN_EMAIL)) {
            return true;
        }

        // Verificar contra la base de datos por si el correo se actualizó en caliente
        if ($conn && !$conn->connect_error) {
            $stmtSA = @$conn->prepare("SELECT email FROM usuarios WHERE id = ? AND activo = 1 LIMIT 1");
            if ($stmtSA) {
                $stmtSA->bind_param("i", $uid);
                $stmtSA->execute();
                $resSA = $stmtSA->get_result();
                if ($resSA && $rowSA = $resSA->fetch_assoc()) {
                    $emailDb = strtolower(trim((string)($rowSA['email'] ?? '')));
                    $_SESSION['email'] = $rowSA['email'];
                    $stmtSA->close();
                    return $emailDb === strtolower(SUPER_ADMIN_EMAIL);
                }
                $stmtSA->close();
            }
        }

        return false;
    }
}

// 7. Modo Portafolio / Solo Lectura (Usuario id = 5, rol_id = 3 — visible únicamente para id = 4 / Super Admin)
if (!defined('OWNER_ADMIN_ID')) {
    define('OWNER_ADMIN_ID', 4);
}
if (!defined('DEMO_USER_ID')) {
    define('DEMO_USER_ID', 5);
}
if (!defined('DEMO_ROLE_ID')) {
    define('DEMO_ROLE_ID', 3);
}

if (!function_exists('esPropietarioTecnico')) {
    function esPropietarioTecnico($conn = null) {
        $uid = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 0));
        if ($uid === OWNER_ADMIN_ID) {
            return true;
        }
        return esSuperAdmin($conn);
    }
}

if (!function_exists('esUsuarioSoloLectura')) {
    function esUsuarioSoloLectura($conn = null) {
        $uid = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 0));
        if ($uid <= 0) {
            return false;
        }
        $rolId = intval($_SESSION['rol_id'] ?? 0);
        return ($rolId === DEMO_ROLE_ID || $uid === DEMO_USER_ID);
    }
}

// Blindaje global de servidor: el usuario Solo Lectura (id = 5 / rol_id = 3) NO puede crear, editar ni eliminar nada
if (php_sapi_name() !== 'cli') {
    $scriptActualDemo = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (
        strpos($scriptActualDemo, '/controllers/') !== false
        && session_status() === PHP_SESSION_NONE
        && !headers_sent()
    ) {
        @session_start();
    }
}

if (
    php_sapi_name() !== 'cli'
    && session_status() === PHP_SESSION_ACTIVE
    && esUsuarioSoloLectura($conn)
) {
    $scriptActualDemo = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $baseScriptDemo   = strtolower(basename($scriptActualDemo));

    if (
        strpos($scriptActualDemo, '/controllers/') !== false
        && !in_array($baseScriptDemo, ['login_validar.php', 'logout.php'], true)
    ) {
        $metodoDemo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $accionDemo = strtolower(trim((string)($_POST['accion'] ?? ($_GET['accion'] ?? ''))));

        $accionesPostLectura = ['buscar', 'listar', 'obtener', 'consultar', 'verificar_auto'];
        $verbosMutacionGet   = [
            'cambiar_estado', 'eliminar', 'borrar', 'anular', 'guardar', 'editar',
            'crear', 'dar_baja', 'toggle', 'registrar', 'marcar', 'limpiar',
            'optimizar', 'descargar'
        ];

        $bloquearDemo = false;
        if ($metodoDemo !== 'GET' && $metodoDemo !== 'HEAD') {
            if (!in_array($accionDemo, $accionesPostLectura, true)) {
                $bloquearDemo = true;
            }
        } elseif ($accionDemo !== '') {
            foreach ($verbosMutacionGet as $verboMut) {
                if (strpos($accionDemo, $verboMut) !== false) {
                    $bloquearDemo = true;
                    break;
                }
            }
        }

        if ($bloquearDemo) {
            if (ob_get_length()) @ob_clean();
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            $msgDemo = 'Modo Portafolio (Solo Lectura): puedes explorar todo el sistema, pero crear, editar o eliminar datos está deshabilitado.';
            echo json_encode([
                'status'  => 'error',
                'estado'  => 'error',
                'success' => false,
                'demo'    => true,
                'message' => $msgDemo,
                'mensaje' => $msgDemo
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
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