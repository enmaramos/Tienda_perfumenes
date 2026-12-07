<?php
// ============================================================================
// CONTROLADOR DE RESPALDOS COMPRIMIDOS (.SQL.GZ) - PERFUMERÍA GARAGON
// ============================================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/backup_helper.php';

// Validar que el usuario esté autenticado (soporta id_usuario y usuario_id)
$usuarioId = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 0));

if ($usuarioId <= 0) {
    if (isset($_GET['accion']) && $_GET['accion'] === 'descargar') {
        die("Acceso no autorizado. Debe iniciar sesión.");
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['estado' => 'error', 'mensaje' => 'Sesión expirada. Por favor inicie sesión nuevamente.']);
    exit;
}

$nombreUsuario = $_SESSION['nombre_usuario'] ?? ($_SESSION['nombre'] ?? 'Administrador');
$accion = $_REQUEST['accion'] ?? ($_GET['accion'] ?? ($_POST['accion'] ?? ''));

/*
|--------------------------------------------------------------------------
| ACCIÓN 1: DESCARGAR ARCHIVO DE RESPALDO (REGISTRANDO AUDITORÍA)
|--------------------------------------------------------------------------
*/
if ($accion === 'descargar') {
    $archivo = isset($_GET['archivo']) ? basename(trim($_GET['archivo'])) : '';

    if (empty($archivo)) {
        die("Nombre de archivo no válido.");
    }

    // Buscar el archivo en la subcarpeta correspondiente (automaticos o manuales)
    $rutaArchivo = '';
    if (file_exists(BACKUP_AUTO_DIR . DIRECTORY_SEPARATOR . $archivo)) {
        $rutaArchivo = BACKUP_AUTO_DIR . DIRECTORY_SEPARATOR . $archivo;
    } elseif (file_exists(BACKUP_MANUAL_DIR . DIRECTORY_SEPARATOR . $archivo)) {
        $rutaArchivo = BACKUP_MANUAL_DIR . DIRECTORY_SEPARATOR . $archivo;
    }

    if (empty($rutaArchivo) || !file_exists($rutaArchivo)) {
        die("El archivo de respaldo solicitado no existe o ya fue eliminado.");
    }

    $tamanoBytes = filesize($rutaArchivo);
    $tamanoFormateado = formatearTamanoBytes($tamanoBytes);

    // REGISTRAR EVENTO EN AUDITORÍA
    $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    if ($stmtAud) {
        $tablaAfectada = 'respaldos';
        $regId = 0;
        $campoMod = 'Descarga de Respaldo';
        $valAnt = $archivo;
        $valNvo = "Descargado por {$nombreUsuario} ({$tamanoFormateado})";
        $stmtAud->bind_param("sisssi", $tablaAfectada, $regId, $campoMod, $valAnt, $valNvo, $usuarioId);
        $stmtAud->execute();
        $stmtAud->close();
    }

    // Limpiar buffers y forzar descarga
    if (ob_get_level()) {
        ob_end_clean();
    }

    $mime = str_ends_with($archivo, '.gz') ? 'application/gzip' : 'application/octet-stream';
    header('Content-Description: File Transfer');
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $archivo . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Content-Length: ' . $tamanoBytes);
    readfile($rutaArchivo);
    exit;
}

/*
|--------------------------------------------------------------------------
| RESPUESTAS JSON PARA ACCIONES RESTANTES
|--------------------------------------------------------------------------
*/
header('Content-Type: application/json; charset=utf-8');

/*
|--------------------------------------------------------------------------
| ACCIÓN 2: CREAR RESPALDO MANUALMENTE (EN backups/manuales/)
|--------------------------------------------------------------------------
*/
if ($accion === 'crear') {
    $resultado = generarRespaldoGz($conn, 'manual', $usuarioId, $nombreUsuario);

    if ($resultado['ok']) {
        echo json_encode([
            'estado' => 'ok',
            'mensaje' => 'Respaldo manual comprimido generado correctamente.',
            'archivo' => $resultado['archivo'],
            'tamano' => $resultado['tamano'],
            'fecha' => $resultado['fecha']
        ]);
    } else {
        echo json_encode([
            'estado' => 'error',
            'mensaje' => $resultado['mensaje'] ?? 'No se pudo generar la copia de seguridad.'
        ]);
    }
    exit;
}

/*
|--------------------------------------------------------------------------
| ACCIÓN 3: ELIMINAR RESPALDO DE LA CARPETA
|--------------------------------------------------------------------------
*/
if ($accion === 'eliminar') {
    $archivo = isset($_POST['archivo']) ? basename(trim($_POST['archivo'])) : '';

    if (empty($archivo)) {
        echo json_encode(['estado' => 'error', 'mensaje' => 'Nombre de archivo no válido.']);
        exit;
    }

    $rutaArchivo = '';
    if (file_exists(BACKUP_AUTO_DIR . DIRECTORY_SEPARATOR . $archivo)) {
        $rutaArchivo = BACKUP_AUTO_DIR . DIRECTORY_SEPARATOR . $archivo;
    } elseif (file_exists(BACKUP_MANUAL_DIR . DIRECTORY_SEPARATOR . $archivo)) {
        $rutaArchivo = BACKUP_MANUAL_DIR . DIRECTORY_SEPARATOR . $archivo;
    }

    if (empty($rutaArchivo) || !file_exists($rutaArchivo)) {
        echo json_encode(['estado' => 'error', 'mensaje' => 'El archivo no existe en el almacenamiento.']);
        exit;
    }

    $tamanoFormateado = formatearTamanoBytes(filesize($rutaArchivo));

    if (@unlink($rutaArchivo)) {
        // Registrar en auditoría la eliminación
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        if ($stmtAud) {
            $tablaAfectada = 'respaldos';
            $regId = 0;
            $campoMod = 'Eliminación de Respaldo';
            $valAnt = $archivo;
            $valNvo = "Eliminado por {$nombreUsuario} ({$tamanoFormateado})";
            $stmtAud->bind_param("sisssi", $tablaAfectada, $regId, $campoMod, $valAnt, $valNvo, $usuarioId);
            $stmtAud->execute();
            $stmtAud->close();
        }

        echo json_encode([
            'estado' => 'ok',
            'mensaje' => 'Respaldo eliminado correctamente.'
        ]);
    } else {
        echo json_encode([
            'estado' => 'error',
            'mensaje' => 'No se pudo eliminar el archivo del servidor. Verifique los permisos de carpeta.'
        ]);
    }
    exit;
}

/*
|--------------------------------------------------------------------------
| ACCIÓN 4: LISTAR RESPALDOS
|--------------------------------------------------------------------------
*/
if ($accion === 'listar') {
    $fecha = $_GET['fecha'] ?? '';
    $tipo = $_GET['tipo'] ?? '';
    $busqueda = $_GET['busqueda'] ?? '';
    $lista = obtenerTodosLosRespaldos($fecha, $tipo, $busqueda);

    echo json_encode([
        'estado' => 'ok',
        'respaldos' => $lista,
        'total' => count($lista)
    ]);
    exit;
}

echo json_encode(['estado' => 'error', 'mensaje' => 'Acción no reconocida.']);
exit;
