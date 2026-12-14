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
if (!defined('BACKUP_CONFIG_FILE')) {
    define('BACKUP_CONFIG_FILE', BACKUP_ROOT_DIR . DIRECTORY_SEPARATOR . 'backup_config.json');
}
if (!defined('BACKUP_LOCK_FILE')) {
    define('BACKUP_LOCK_FILE', BACKUP_ROOT_DIR . DIRECTORY_SEPARATOR . '.auto_backup.lock');
}

/**
 * Obtiene la configuración del respaldo automático (hora HH:MM y estado activo).
 * Por defecto 23:00 (11:00 PM) todos los días, editable desde el panel de Respaldos.
 */
function obtenerConfigRespaldoAuto() {
    date_default_timezone_set('America/Managua');
    $defecto = [
        'activo' => true,
        'hora'   => '23:00'
    ];
    if (!file_exists(BACKUP_CONFIG_FILE)) {
        if (!is_dir(BACKUP_ROOT_DIR)) {
            @mkdir(BACKUP_ROOT_DIR, 0777, true);
        }
        @file_put_contents(BACKUP_CONFIG_FILE, json_encode($defecto, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return $defecto;
    }
    $raw = @file_get_contents(BACKUP_CONFIG_FILE);
    $cfg = json_decode($raw ?: '', true);
    if (!is_array($cfg)) {
        return $defecto;
    }
    $hora = isset($cfg['hora']) && preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $cfg['hora'])
        ? $cfg['hora']
        : $defecto['hora'];
    return [
        'activo' => isset($cfg['activo']) ? (bool)$cfg['activo'] : true,
        'hora'   => $hora
    ];
}

/**
 * Guarda la configuración de respaldo automático (hora HH:MM y activo).
 */
function guardarConfigRespaldoAuto($hora, $activo = true) {
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $hora)) {
        return false;
    }
    if (!is_dir(BACKUP_ROOT_DIR)) {
        @mkdir(BACKUP_ROOT_DIR, 0777, true);
    }
    $data = [
        'activo' => (bool)$activo,
        'hora'   => $hora
    ];
    return @file_put_contents(BACKUP_CONFIG_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) !== false;
}

/**
 * Formatea una hora 'HH:MM' a formato amigable 12 horas (ej: '10:00 AM', '11:50 PM')
 */
function formatearHoraRespaldo($hora24) {
    $ts = strtotime('2000-01-01 ' . $hora24 . ':00');
    return $ts ? date('g:i A', $ts) : $hora24;
}

/**
 * Motor Lazy-Cron: Verifica si ya pasó la hora programada hoy y aún no existe el respaldo
 * automático del día. Si falta, lo genera automáticamente con bloqueo anti-duplicados.
 * Funciona tanto en XAMPP local como en hostings gratuitos (InfinityFree) sin cron de servidor.
 */
function verificarYEjecutarRespaldoAutomatico($conn, $forzar = false) {
    date_default_timezone_set('America/Managua');
    $cfg = obtenerConfigRespaldoAuto();
    $horaProg = $cfg['hora'];
    $horaFmt  = formatearHoraRespaldo($horaProg);

    if (!$forzar && empty($cfg['activo'])) {
        return [
            'ok' => true,
            'ejecutado' => false,
            'motivo' => 'pausado',
            'hora' => $horaProg,
            'hora_fmt' => $horaFmt
        ];
    }

    $hoy = date('Y-m-d');
    $ayer = date('Y-m-d', strtotime('-1 day'));
    $nombreHoy = 'auto_bd_' . $hoy . '.sql.gz';
    $rutaHoy = BACKUP_AUTO_DIR . DIRECTORY_SEPARATOR . $nombreHoy;
    $nombreAyer = 'auto_bd_' . $ayer . '.sql.gz';
    $rutaAyer = BACKUP_AUTO_DIR . DIRECTORY_SEPARATOR . $nombreAyer;

    // Verificar si ya llegamos o pasamos la hora programada de hoy
    $tsProgramado = strtotime($hoy . ' ' . $horaProg . ':00');
    $fechaObjetivo = $hoy;
    $esRecuperacionAyer = false;

    if ($forzar) {
        $fechaObjetivo = $hoy;
    } elseif (time() >= $tsProgramado) {
        // Ya pasó la hora programada hoy: si ya existe el de hoy, no repetir
        if (file_exists($rutaHoy) && filesize($rutaHoy) > 1024) {
            return [
                'ok' => true,
                'ejecutado' => false,
                'ya_existe' => true,
                'archivo' => $nombreHoy,
                'hora' => $horaProg,
                'hora_fmt' => $horaFmt
            ];
        }
        $fechaObjetivo = $hoy;
    } else {
        // Todavía no llega la hora de hoy: revisar si ayer quedó sin respaldo (p. ej. nadie entró a las 11 PM)
        $existeAyer = (file_exists($rutaAyer) && filesize($rutaAyer) > 1024);
        $existeHoy  = (file_exists($rutaHoy) && filesize($rutaHoy) > 1024);
        if (!$existeAyer && !$existeHoy) {
            $fechaObjetivo = $ayer;
            $esRecuperacionAyer = true;
        } else {
            return [
                'ok' => true,
                'ejecutado' => false,
                'pendiente' => true,
                'faltan_seg' => max(0, $tsProgramado - time()),
                'hora' => $horaProg,
                'hora_fmt' => $horaFmt
            ];
        }
    }

    // Bloqueo atómico para evitar dos ejecuciones simultáneas
    if (!is_dir(BACKUP_ROOT_DIR)) {
        @mkdir(BACKUP_ROOT_DIR, 0777, true);
    }
    if (file_exists(BACKUP_LOCK_FILE) && (time() - filemtime(BACKUP_LOCK_FILE)) < 120) {
        return [
            'ok' => true,
            'ejecutado' => false,
            'en_proceso' => true,
            'hora' => $horaProg,
            'hora_fmt' => $horaFmt
        ];
    }
    @file_put_contents(BACKUP_LOCK_FILE, date('Y-m-d H:i:s'));

    @set_time_limit(180);

    try {
        $adminId = 1;
        if ($conn) {
            $resAdmin = @$conn->query("SELECT id FROM usuarios WHERE rol_id = 1 OR rol_id = '1' ORDER BY id ASC LIMIT 1");
            if ($resAdmin && $rowAdmin = $resAdmin->fetch_assoc()) {
                $adminId = intval($rowAdmin['id']);
            }
        }

        $etiquetaOrigen = $esRecuperacionAyer
            ? "Sistema (Automático recuperado {$ayer})"
            : "Sistema (Automático {$horaFmt})";
        $res = generarRespaldoGz($conn, 'auto', $adminId, $etiquetaOrigen, $fechaObjetivo);
        if (!$res['ok']) {
            @unlink(BACKUP_LOCK_FILE);
            return [
                'ok' => false,
                'ejecutado' => false,
                'mensaje' => $res['mensaje'] ?? 'No se pudo generar el respaldo automático.',
                'hora' => $horaProg,
                'hora_fmt' => $horaFmt
            ];
        }

        $limpieza = ejecutarLimpiezaSemanalLunes($res['ruta']);
        @unlink(BACKUP_LOCK_FILE);

        return [
            'ok' => true,
            'ejecutado' => true,
            'archivo' => $res['archivo'],
            'tamano' => $res['tamano'],
            'fecha' => $res['fecha'],
            'limpieza' => $limpieza,
            'hora' => $horaProg,
            'hora_fmt' => $horaFmt,
            'mensaje' => "Respaldo automático ({$horaFmt}) generado correctamente."
        ];
    } catch (Throwable $e) {
        @unlink(BACKUP_LOCK_FILE);
        registrarFalloBackup("Excepción en respaldo automático", $e->getMessage());
        return [
            'ok' => false,
            'ejecutado' => false,
            'mensaje' => $e->getMessage(),
            'hora' => $horaProg,
            'hora_fmt' => $horaFmt
        ];
    }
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
function generarRespaldoGz($conn, $tipo = 'manual', $usuarioId = null, $nombreUsuario = 'Sistema', $fechaEtiqueta = null) {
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
        $fechaNom = ($fechaEtiqueta && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEtiqueta)) ? $fechaEtiqueta : date('Y-m-d');
        $nombreArchivo = 'auto_bd_' . $fechaNom . '.sql.gz';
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
        $cfgHoraLbl = formatearHoraRespaldo(obtenerConfigRespaldoAuto()['hora']);
        $campoMod = ($tipo === 'auto') ? "Respaldo Automático GZ ({$cfgHoraLbl})" : 'Respaldo Manual GZ';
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
            $horaAutoLabel = formatearHoraRespaldo(obtenerConfigRespaldoAuto()['hora']);

            $lista[] = [
                'nombre' => $archivo,
                'ruta' => $ruta,
                'carpeta' => $tipo,
                'tamano_bytes' => $tamanoBytes,
                'tamano_formateado' => formatearTamanoBytes($tamanoBytes),
                'fecha' => $fechaHora,
                'fecha_solo' => $fechaSolo,
                'timestamp' => $timestamp,
                'tipo' => $esAuto ? "Automático ({$horaAutoLabel})" : 'Manual',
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
