<?php
// ============================================================================
// CONFIGURACIÓN DE CONEXIÓN A BASE DE DATOS (XAMPP LOCAL & NUBE RAILWAY)
// ============================================================================

// Obtener variables de entorno (soporta $_ENV, $_SERVER y getenv() en la nube)
$envHost = $_ENV['MYSQLHOST'] ?? $_SERVER['MYSQLHOST'] ?? getenv('MYSQLHOST');
$envUser = $_ENV['MYSQLUSER'] ?? $_SERVER['MYSQLUSER'] ?? getenv('MYSQLUSER');
$envPass = $_ENV['MYSQLPASSWORD'] ?? $_SERVER['MYSQLPASSWORD'] ?? getenv('MYSQLPASSWORD');
$envDb   = $_ENV['MYSQLDATABASE'] ?? $_SERVER['MYSQLDATABASE'] ?? getenv('MYSQLDATABASE');
$envPort = $_ENV['MYSQLPORT'] ?? $_SERVER['MYSQLPORT'] ?? getenv('MYSQLPORT');

// 1. Detectar si estamos en Railway o en Local
if (!empty($envHost)) {
    // ------------------------------------------------------------------------
    // ENTORNO NUBE (RAILWAY.APP)
    // ------------------------------------------------------------------------
    $servidor   = $envHost;
    $usuario    = !empty($envUser) ? $envUser : 'root';
    $clave      = ($envPass !== null && $envPass !== false) ? $envPass : '';
    $base_datos = !empty($envDb) ? $envDb : 'railway';
    $puerto     = !empty($envPort) ? intval($envPort) : 3306;

    // Conexión en Railway especificando el puerto asignado por la nube
    $conn = new mysqli($servidor, $usuario, $clave, $base_datos, $puerto);
} else {
    // ------------------------------------------------------------------------
    // ENTORNO LOCAL (XAMPP EN TU PC)
    // ------------------------------------------------------------------------
    $servidor   = "localhost";
    $usuario    = "root";
    $clave      = "";
    $base_datos = "tienda";

    // En local se usa la configuración nativa de tu XAMPP (usa automáticamente
    // el puerto configurado en tu php.ini, como el puerto 3307)
    $conn = new mysqli($servidor, $usuario, $clave, $base_datos);
}

// 2. Verificar si hubo errores de conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// 3. Configurar la codificación de caracteres en utf8mb4
$conn->set_charset("utf8mb4");
?>
