<?php
// ============================================================================
// SCRIPT DE RESPALDO AUTOMÁTICO DIARIO (11:50 PM) - PERFUMERÍA GARAGON
// Soporta ejecución por CLI (Cron Linux / Task Scheduler) y por URL (Hosting)
// ============================================================================

// 1. Zona Horaria Estricta (Nicaragua / Centroamérica)
date_default_timezone_set('America/Managua');

// 2. Cargar configuración de base de datos y variables de entorno (.env)
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/controllers/backup_helper.php';

// 3. Determinar modo de ejecución (CLI puro vs HTTP Web)
$esCLI = (php_sapi_name() === 'cli' && !isset($_GET['token']) && empty($_SERVER['HTTP_HOST']));
$cronSecret = getenv('CRON_SECRET') ?: 'GaragonSec_7a9f82c418e9b62d';

// Si se ejecuta por navegador o Web Cron, validar el token secreto
if (!$esCLI) {
    header('Content-Type: application/json; charset=utf-8');
    $tokenRecibido = $_GET['token'] ?? ($_SERVER['HTTP_X_CRON_AUTH'] ?? '');

    if (empty($tokenRecibido) || !hash_equals($cronSecret, $tokenRecibido)) {
        http_response_code(403);
        echo json_encode([
            'estado' => 'error',
            'mensaje' => 'Acceso denegado: Token secreto de cron inválido o no proporcionado.'
        ]);
        exit;
    }
}

// 4. Mensaje de inicio
$inicioLog = "[" . date('Y-m-d H:i:s') . "] Iniciando tarea de respaldo automático diario (11:50 PM)...";
if ($esCLI) {
    echo $inicioLog . PHP_EOL;
}

// 5. Obtener ID de usuario Administrador para auditoría
$adminId = 1;
$resAdmin = $conn->query("SELECT id FROM usuarios WHERE rol_id = 1 OR rol_id = '1' ORDER BY id ASC LIMIT 1");
if ($resAdmin && $rowAdmin = $resAdmin->fetch_assoc()) {
    $adminId = intval($rowAdmin['id']);
}

// 6. Generar respaldo completo comprimido (.sql.gz) en backups/automaticos/
$resultado = generarRespaldoGz($conn, 'auto', $adminId, 'Sistema (Automático 11:50 PM)');

// 7. Validación Estricta de Integridad
if (!$resultado['ok'] || !validarIntegridadGz($resultado['ruta'])) {
    $errorMsg = "Fallo crítico en respaldo automático: " . ($resultado['mensaje'] ?? 'Archivo no supera prueba de integridad (>1024B o gzip corrupto)');
    registrarFalloBackup($errorMsg);

    if ($esCLI) {
        echo "[ERROR] {$errorMsg}" . PHP_EOL;
    } else {
        http_response_code(500);
        echo json_encode([
            'estado' => 'error',
            'mensaje' => $errorMsg
        ]);
    }
    exit(1); // Abortar sin borrar ningún respaldo anterior
}

// 8. Lógica de Limpieza Semanal (Solo los lunes y solo respaldos automáticos)
$limpiezaInfo = ejecutarLimpiezaSemanalLunes($resultado['ruta']);

// 9. Respuesta final exitosa
$respuesta = [
    'estado' => 'ok',
    'mensaje' => 'Respaldo automático generado y verificado correctamente.',
    'archivo' => $resultado['archivo'],
    'tamano' => $resultado['tamano'],
    'tamano_bytes' => $resultado['tamano_bytes'],
    'ruta' => $resultado['ruta'],
    'dia_semana' => date('l (N)'),
    'limpieza_semanal' => $limpiezaInfo,
    'timestamp' => date('Y-m-d H:i:s')
];

if ($esCLI) {
    echo "[ÉXITO] Archivo generado: {$resultado['archivo']} ({$resultado['tamano']})" . PHP_EOL;
    echo "[LIMPIEZA] " . ($limpiezaInfo['motivo'] ?? '') . " (Eliminados: " . ($limpiezaInfo['eliminados'] ?? 0) . ")" . PHP_EOL;
} else {
    echo json_encode($respuesta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}
