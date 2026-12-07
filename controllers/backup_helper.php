<?php
// ============================================================================
// MOTOR DE RESPALDOS COMPRIMIDOS (.SQL.GZ) - PERFUMERÍA GARAGON
// ============================================================================

// 1. Zona Horaria Estricta (Nicaragua / Centroamérica)
date_default_timezone_set('America/Managua');

// 2. Definición de Rutas Estructuradas
if (!defined('BACKUP_ROOT_DIR')) {
    define('BACKUP_ROOT_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'backups');
}
if (!defined('BACKUP_AUTO_DIR')) {
    define('BACKUP_AUTO_DIR', BACKUP_ROOT_DIR . DIRECTORY_SEPARATOR . 'automaticos');
}
if (!defined('BACKUP_MANUAL_DIR')) {
    define('BACKUP_MANUAL_DIR', BACKUP_ROOT_DIR . DIRECTORY_SEPARATOR . 'manuales');
}
if (!defined('BACKUP_ERROR_LOG')) {
    define('BACKUP_ERROR_LOG', BACKUP_ROOT_DIR . DIRECTORY_SEPARATOR . 'backup_errors.log');
}

/**
 * Convierte bytes a formato amigable (KB, MB, GB)
 */
function formatearTamanoBytes($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } elseif ($bytes > 1) {
        return $bytes . ' bytes';
    } elseif ($bytes == 1) {
        return '1 byte';
    } else {
        return '0 bytes';
    }
}

/**
 * Registra fallos y alertas en backup_errors.log
 */
function registrarFalloBackup($mensaje, $detalles = '') {
    if (!is_dir(BACKUP_ROOT_DIR)) {
        @mkdir(BACKUP_ROOT_DIR, 0777, true);
    }
    $fecha = date('Y-m-d H:i:s');
    $linea = "[{$fecha}] ERROR: {$mensaje}";
    if (!empty($detalles)) {
        $linea .= " | Detalles: {$detalles}";
    }
    $linea .= PHP_EOL;
    @file_put_contents(BACKUP_ERROR_LOG, $linea, FILE_APPEND | LOCK_EX);
}

/**
 * Valida la integridad estricta de un archivo comprimido .sql.gz
 * Retorna true si existe, pesa más de 1024 bytes y contiene la cabecera gzip válida (\x1f\x8b)
 */
function validarIntegridadGz($rutaArchivo) {
    if (!file_exists($rutaArchivo)) {
        registrarFalloBackup("El archivo no existe", $rutaArchivo);
        return false;
    }

    $tamano = filesize($rutaArchivo);
    if ($tamano <= 1024) {
        registrarFalloBackup("Archivo corrupto o incompleto (tamaño <= 1024 bytes)", "Tamaño: {$tamano} bytes en {$rutaArchivo}");
        return false;
    }

    // Verificar firma mágica de compresión GZIP (primeros 2 bytes deben ser 0x1F 0x8B)
    $handle = @fopen($rutaArchivo, 'rb');
    if (!$handle) {
        registrarFalloBackup("No se pudo abrir el archivo para lectura", $rutaArchivo);
        return false;
    }
    $bytes = fread($handle, 2);
    fclose($handle);

    if ($bytes !== "\x1f\x8b") {
        registrarFalloBackup("Firma GZIP inválida en cabecera", $rutaArchivo);
        return false;
    }

    return true;
}

/**
 * Genera un respaldo completo de la base de datos comprimido en .sql.gz
 * @param mysqli $conn Conexión MySQL activa
 * @param string $tipo 'auto' o 'manual'
 * @param int|null $usuarioId ID del usuario para auditoría
 * @param string $nombreUsuario Nombre para auditoría
 * @return array
 */
function generarRespaldoGz($conn, $tipo = 'manual', $usuarioId = null, $nombreUsuario = 'Sistema') {
    date_default_timezone_set('America/Managua');

    // Crear subdirectorios si no existen
    if (!is_dir(BACKUP_ROOT_DIR)) {
        @mkdir(BACKUP_ROOT_DIR, 0777, true);
    }
    if (!is_dir(BACKUP_AUTO_DIR)) {
        @mkdir(BACKUP_AUTO_DIR, 0777, true);
    }
    if (!is_dir(BACKUP_MANUAL_DIR)) {
        @mkdir(BACKUP_MANUAL_DIR, 0777, true);
    }

    // Carpeta destino y nombre del archivo según tipo
    if ($tipo === 'auto') {
        $directorioDestino = BACKUP_AUTO_DIR;
        $nombreArchivo = 'auto_bd_' . date('Y-m-d') . '.sql.gz';
    } else {
        $directorioDestino = BACKUP_MANUAL_DIR;
        $nombreArchivo = 'manual_bd_' . date('Y-m-d_H-i-s') . '.sql.gz';
    }

    $rutaGz = $directorioDestino . DIRECTORY_SEPARATOR . $nombreArchivo;
    $rutaSqlTemp = $directorioDestino . DIRECTORY_SEPARATOR . 'temp_' . uniqid() . '.sql';

    // 1. Exportación Full Backup MySQL
    $exitoExportacion = false;
    $mysqldumpBin = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';

    // Obtener parámetros de conexión
    $host = getenv('MYSQLHOST') ?: '127.0.0.1';
    $port = getenv('MYSQLPORT') ?: 3307;
    $user = getenv('MYSQLUSER') ?: 'root';
    $pass = getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : '';
    $db   = getenv('MYSQLDATABASE') ?: 'tienda';

    if (file_exists($mysqldumpBin)) {
        $passParam = !empty($pass) ? "-p\"{$pass}\"" : "";
        // Usar --single-transaction para no bloquear tablas, con rutinas y disparadores
        $cmd = "\"{$mysqldumpBin}\" --host={$host} --port={$port} --user={$user} {$passParam} --single-transaction --quick --routines --triggers --default-character-set=utf8mb4 {$db} > \"{$rutaSqlTemp}\" 2>&1";
        @exec($cmd, $outputDump, $codeDump);

        if ($codeDump === 0 && file_exists($rutaSqlTemp) && filesize($rutaSqlTemp) > 500) {
            $exitoExportacion = true;
        }
    }

    // Si mysqldump falla o no existe, usar motor nativo PHP con volcado completo
    if (!$exitoExportacion) {
        $exitoExportacion = exportarDumpNativoPHP($conn, $rutaSqlTemp);
    }

    if (!$exitoExportacion || !file_exists($rutaSqlTemp)) {
        registrarFalloBackup("Fallo en la exportación SQL de la base de datos", $nombreArchivo);
        if (file_exists($rutaSqlTemp)) @unlink($rutaSqlTemp);
        return [
            'ok' => false,
            'mensaje' => 'Error: Falló la exportación completa de la base de datos.'
        ];
    }

    // 2. Compresión a .sql.gz mediante zlib nativo
    $gz = @gzopen($rutaGz, 'wb9'); // Compresión nivel 9 (máxima)
    if (!$gz) {
        registrarFalloBackup("No se pudo crear el archivo comprimido .sql.gz", $rutaGz);
        if (file_exists($rutaSqlTemp)) @unlink($rutaSqlTemp);
        return [
            'ok' => false,
            'mensaje' => 'Error: No se pudo inicializar la compresión GZIP.'
        ];
    }

    $sqlFp = @fopen($rutaSqlTemp, 'rb');
    if ($sqlFp) {
        while (!feof($sqlFp)) {
            gzwrite($gz, fread($sqlFp, 524288)); // Bloques de 512 KB
        }
        fclose($sqlFp);
    }
    gzclose($gz);
    @unlink($rutaSqlTemp); // Eliminar archivo temporal SQL no comprimido

    // 3. Validación Estricta de Integridad
    if (!validarIntegridadGz($rutaGz)) {
        @unlink($rutaGz); // Descartar archivo inválido o menor a 1024 bytes
        return [
            'ok' => false,
            'mensaje' => 'Error de validación: El archivo generado no cumple los criterios de integridad (>1024 bytes y cabecera GZIP válida).'
        ];
    }

    $tamano = filesize($rutaGz);
    $tamanoFormateado = formatearTamanoBytes($tamano);

    // 4. Registro en Auditoría
    if ($conn) {
        $campoMod = ($tipo === 'auto') ? 'Respaldo Automático GZ (11:50 PM)' : 'Respaldo Manual GZ';
        $valNvo = "Generado por {$nombreUsuario} ({$tamanoFormateado})";
        $regId = 0;
        $tablaAud = 'respaldos';

        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        if ($stmtAud) {
            $stmtAud->bind_param("sisssi", $tablaAud, $regId, $campoMod, $nombreArchivo, $valNvo, $usuarioId);
            $stmtAud->execute();
            $stmtAud->close();
        }
    }

    return [
        'ok' => true,
        'archivo' => $nombreArchivo,
        'ruta' => $rutaGz,
        'tamano_bytes' => $tamano,
        'tamano' => $tamanoFormateado,
        'tipo' => $tipo,
        'fecha' => date('Y-m-d H:i:s'),
        'mensaje' => 'Respaldo completo comprimido (.sql.gz) generado con éxito.'
    ];
}

/**
 * Ejecuta la limpieza semanal ÚNICAMENTE los días lunes y ÚNICAMENTE sobre respaldos automáticos
 * Los respaldos manuales (manuales/) NUNCA son tocados
 * @param string $archivoHoy Ruta o nombre del archivo generado hoy que ya pasó validación
 * @return array
 */
function ejecutarLimpiezaSemanalLunes($archivoHoy) {
    date_default_timezone_set('America/Managua');

    // date('N'): 1 = Lunes, 7 = Domingo
    $diaSemana = intval(date('N'));

    if ($diaSemana !== 1) {
        return [
            'ejecutado' => false,
            'motivo' => 'Hoy no es lunes (Día ' . $diaSemana . '). La política de limpieza solo opera los lunes.',
            'eliminados' => 0
        ];
    }

    $nombreHoy = basename($archivoHoy);
    $rutaHoy = BACKUP_AUTO_DIR . DIRECTORY_SEPARATOR . $nombreHoy;

    // Validación crítica: Solo limpiar si el respaldo de hoy existe y es 100% válido
    if (!validarIntegridadGz($rutaHoy)) {
        registrarFalloBackup("Limpieza semanal abortada: El respaldo automático del lunes no superó la validación de integridad", $rutaHoy);
        return [
            'ejecutado' => false,
            'error' => 'Limpieza abortada por fallo en la integridad del respaldo de hoy.',
            'eliminados' => 0
        ];
    }

    $eliminados = [];
    $archivosAuto = scandir(BACKUP_AUTO_DIR);

    foreach ($archivosAuto as $f) {
        if ($f === '.' || $f === '..' || $f === '.htaccess') continue;

        // Solo procesar archivos que coincidan estrictamente con auto_bd_*.sql.gz
        if (preg_match('/^auto_bd_.*\.sql\.gz$/', $f)) {
            // Conservar intacto el archivo del lunes recién creado
            if ($f === $nombreHoy) {
                continue;
            }

            $rutaBorrar = BACKUP_AUTO_DIR . DIRECTORY_SEPARATOR . $f;
            if (@unlink($rutaBorrar)) {
                $eliminados[] = $f;
            }
        }
    }

    return [
        'ejecutado' => true,
        'motivo' => 'Limpieza semanal de lunes completada exitosamente.',
        'eliminados' => count($eliminados),
        'archivos_eliminados' => $eliminados,
        'conservado' => $nombreHoy
    ];
}

/**
 * Obtiene la lista completa de respaldos (automáticos y manuales)
 */
function obtenerTodosLosRespaldos($filtroFecha = '', $filtroTipo = '', $busqueda = '') {
    date_default_timezone_set('America/Managua');
    $lista = [];

    $directorios = [
        'auto' => BACKUP_AUTO_DIR,
        'manual' => BACKUP_MANUAL_DIR
    ];

    foreach ($directorios as $tipo => $dir) {
        if (!is_dir($dir)) continue;

        $archivos = scandir($dir);
        foreach ($archivos as $archivo) {
            if ($archivo === '.' || $archivo === '..' || $archivo === '.htaccess') continue;

            $ext = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));
            if ($ext !== 'gz' && $ext !== 'sql') continue;

            $ruta = $dir . DIRECTORY_SEPARATOR . $archivo;
            $timestamp = filemtime($ruta);
            $fechaSolo = date('Y-m-d', $timestamp);
            $fechaHora = date('Y-m-d H:i:s', $timestamp);

            if (!empty($filtroFecha) && $fechaSolo !== $filtroFecha) {
                continue;
            }

            if (!empty($filtroTipo) && $filtroTipo !== $tipo) {
                continue;
            }

            if (!empty($busqueda) && stripos($archivo, $busqueda) === false) {
                continue;
            }

            $tamanoBytes = filesize($ruta);
            $esAuto = ($tipo === 'auto' || str_starts_with($archivo, 'auto_'));

            $lista[] = [
                'nombre' => $archivo,
                'ruta' => $ruta,
                'carpeta' => $tipo,
                'tamano_bytes' => $tamanoBytes,
                'tamano_formateado' => formatearTamanoBytes($tamanoBytes),
                'fecha' => $fechaHora,
                'fecha_solo' => $fechaSolo,
                'timestamp' => $timestamp,
                'tipo' => $esAuto ? 'Automático (11:50 PM)' : 'Manual',
                'es_auto' => $esAuto
            ];
        }
    }

    // Ordenar de más reciente a más antiguo
    usort($lista, function ($a, $b) {
        return $b['timestamp'] - $a['timestamp'];
    });

    return $lista;
}

/**
 * Generador nativo PHP de volcado SQL completo
 */
function exportarDumpNativoPHP($conn, $rutaDestino) {
    $fp = @fopen($rutaDestino, 'w');
    if (!$fp) return false;

    fwrite($fp, "-- ==========================================================\n");
    fwrite($fp, "-- RESPALDO COMPLETO MYSQL: PERFUMERÍA GARAGON\n");
    fwrite($fp, "-- FECHA: " . date('Y-m-d H:i:s') . "\n");
    fwrite($fp, "-- ZONA HORARIA: America/Managua\n");
    fwrite($fp, "-- ==========================================================\n\n");
    fwrite($fp, "SET FOREIGN_KEY_CHECKS=0;\n");
    fwrite($fp, "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n");
    fwrite($fp, "SET NAMES utf8mb4;\n\n");

    $resultTablas = $conn->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
    if (!$resultTablas) {
        fclose($fp);
        return false;
    }

    while ($row = $resultTablas->fetch_row()) {
        $tabla = $row[0];
        fwrite($fp, "-- Estructura de tabla `{$tabla}`\n");
        fwrite($fp, "DROP TABLE IF EXISTS `{$tabla}`;\n");

        $createRes = $conn->query("SHOW CREATE TABLE `{$tabla}`");
        if ($createRes && $createRow = $createRes->fetch_row()) {
            fwrite($fp, $createRow[1] . ";\n\n");
        }

        $dataRes = $conn->query("SELECT * FROM `{$tabla}`");
        if ($dataRes && $dataRes->num_rows > 0) {
            $columnasCount = $dataRes->field_count;
            $batchSize = 100;
            $count = 0;
            $values = [];

            while ($r = $dataRes->fetch_row()) {
                $campos = [];
                for ($j = 0; $j < $columnasCount; $j++) {
                    if (is_null($r[$j])) {
                        $campos[] = "NULL";
                    } else {
                        $campos[] = "'" . $conn->real_escape_string($r[$j]) . "'";
                    }
                }
                $values[] = "(" . implode(", ", $campos) . ")";
                $count++;

                if ($count % $batchSize === 0) {
                    fwrite($fp, "INSERT INTO `{$tabla}` VALUES \n" . implode(",\n", $values) . ";\n");
                    $values = [];
                }
            }

            if (!empty($values)) {
                fwrite($fp, "INSERT INTO `{$tabla}` VALUES \n" . implode(",\n", $values) . ";\n");
            }
            fwrite($fp, "\n");
        }
    }

    fwrite($fp, "SET FOREIGN_KEY_CHECKS=1;\n");
    fwrite($fp, "-- Fin del volcado\n");
    fclose($fp);

    return true;
}
