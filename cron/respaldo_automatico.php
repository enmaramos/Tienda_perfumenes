<?php
// ============================================================================
// SCRIPT DE RESPALDO AUTOMÁTICO DIARIO (1:00 PM) - PERFUMERÍA GARAGON
// ============================================================================

// Establecer zona horaria
date_default_timezone_set('America/Managua');

require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/controllers/backup_helper.php';

echo "[" . date('Y-m-d H:i:s') . "] Iniciando tarea de respaldo automático...\n";

// Verificar si ya se realizó un respaldo automático el día de hoy
$hoy = date('Y-m-d');
$respaldosHoy = obtenerListaRespaldos($hoy);
$yaTieneAutoHoy = false;

foreach ($respaldosHoy as $resp) {
    if ($resp['es_auto']) {
        $yaTieneAutoHoy = true;
        break;
    }
}

// Obtener ID del primer usuario Administrador para asociar la auditoría
$adminId = 1;
$resAdmin = $conn->query("SELECT id FROM usuarios WHERE rol_id = 1 OR rol_id = '1' ORDER BY id ASC LIMIT 1");
if ($resAdmin && $rowAdmin = $resAdmin->fetch_assoc()) {
    $adminId = intval($rowAdmin['id']);
}

$resultado = generarCopiaSeguridadBD($conn, 'auto', $adminId, 'Sistema (Automático 1:00 PM)');

if ($resultado['ok']) {
    echo "[" . date('Y-m-d H:i:s') . "] Éxito: Respaldo automático generado -> {$resultado['archivo']} ({$resultado['tamano']})\n";
} else {
    echo "[" . date('Y-m-d H:i:s') . "] Error al generar respaldo automático: " . ($resultado['mensaje'] ?? 'Desconocido') . "\n";
}
