<?php
/**
 * Controlador y Helpers de Limpieza de Imágenes sin Uso (uploads/)
 * - Escanea exclusivamente la carpeta uploads/ del proyecto.
 * - Cruza contra todas las tablas que referencian imágenes en la base de datos.
 * - Nunca toca assets/img/ ni archivos fuera de uploads/.
 */

if (!function_exists('formatearBytesImagen')) {
    function formatearBytesImagen($bytes) {
        $bytes = max(0, (int)$bytes);
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }
}

if (!function_exists('normalizarRutaUpload')) {
    /**
     * Normaliza una ruta almacenada en BD para compararla contra rutas relativas a la raíz del proyecto.
     * Ej: "/Tienda_perfumenes/uploads/productos/foto.png?v=1" -> "uploads/productos/foto.png"
     */
    function normalizarRutaUpload($ruta) {
        $ruta = trim((string)$ruta);
        if ($ruta === '') return '';

        // Quitar query string o hash
        $ruta = preg_replace('/[?#].*$/', '', $ruta);
        $ruta = urldecode($ruta);
        $ruta = str_replace('\\', '/', $ruta);

        // Si trae prefijo de dominio o subcarpeta /Tienda_perfumenes/
        $posUploads = stripos($ruta, 'uploads/');
        if ($posUploads !== false) {
            $ruta = substr($ruta, $posUploads);
        }

        $ruta = ltrim($ruta, './');
        return strtolower($ruta);
    }
}

if (!function_exists('obtenerRutasImagenesEnUso')) {
    /**
     * Devuelve un mapa asociativo (clave = ruta relativa normalizada en minúsculas) con todas
     * las imágenes actualmente vinculadas en la base de datos.
     */
    function obtenerRutasImagenesEnUso($conn) {
        $enUso = [];
        if (!$conn) return $enUso;

        // Todas las tablas y columnas que almacenan rutas de imágenes en el sistema
        $fuentes = [
            ['tabla' => 'productos',            'columna' => 'imagen_url'],
            ['tabla' => 'variantes_producto',   'columna' => 'imagen_url'],
            ['tabla' => 'promociones_regalias', 'columna' => 'imagen_url'],
            ['tabla' => 'configuracion_web',    'columna' => 'logo_url'],
            ['tabla' => 'proveedores',          'columna' => 'imagen_url'],
            ['tabla' => 'usuarios',             'columna' => 'foto_url'],
            ['tabla' => 'marcas',               'columna' => 'imagen_url'],
        ];

        foreach ($fuentes as $f) {
            $tabla = $f['tabla'];
            $col   = $f['columna'];

            // Verificar de forma segura que exista la tabla y la columna
            $chk = @$conn->query("SHOW COLUMNS FROM `$tabla` LIKE '$col'");
            if (!$chk || $chk->num_rows === 0) {
                continue;
            }

            $res = @$conn->query("SELECT `$col` FROM `$tabla` WHERE `$col` IS NOT NULL AND `$col` <> ''");
            if (!$res) continue;

            while ($row = $res->fetch_row()) {
                $norm = normalizarRutaUpload($row[0]);
                if ($norm !== '') {
                    $enUso[$norm] = true;
                }
            }
        }

        return $enUso;
    }
}

if (!function_exists('eliminarArchivoUploadSiHuerfano')) {
    /**
     * Elimina físicamente una imagen dentro de uploads/ únicamente si ya NO está
     * referenciada por ningún registro en la base de datos.
     */
    function eliminarArchivoUploadSiHuerfano($conn, $rutaRelativa) {
        $norm = normalizarRutaUpload($rutaRelativa);
        if ($norm === '' || strpos($norm, 'uploads/') !== 0) {
            return false;
        }

        $baseProyecto = realpath(__DIR__ . '/..');
        $uploadsReal  = realpath(__DIR__ . '/../uploads');
        if (!$baseProyecto || !$uploadsReal) {
            return false;
        }

        // Verificar que ningún otro registro en BD siga usando esta misma ruta
        $enUso = obtenerRutasImagenesEnUso($conn);
        if (isset($enUso[$norm])) {
            return false;
        }

        $rutaFisica = realpath($baseProyecto . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $norm));
        if (!$rutaFisica || !is_file($rutaFisica)) {
            return false;
        }

        // Protección estricta: el archivo debe vivir dentro de uploads/
        $uploadsPrefix = rtrim($uploadsReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (stripos($rutaFisica, $uploadsPrefix) !== 0) {
            return false;
        }

        $ext = strtolower(pathinfo($rutaFisica, PATHINFO_EXTENSION));
        $extPermitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'svg'];
        if (!in_array($ext, $extPermitidas, true)) {
            return false;
        }

        return @unlink($rutaFisica);
    }
}

if (!function_exists('escanearImagenesHuerfanas')) {
    /**
     * Escanea recursivamente uploads/ y separa imágenes en uso vs huérfanas (sin referencia en BD).
     * Ignora archivos creados/modificados en los últimos 60 segundos para evitar interferir con subidas activas.
     */
    function escanearImagenesHuerfanas($conn, $margenSegundos = 60) {
        $uploadsReal = realpath(__DIR__ . '/../uploads');
        $resumen = [
            'total_archivos'       => 0,
            'total_bytes'          => 0,
            'total_formateado'     => '0 B',
            'en_uso_count'         => 0,
            'en_uso_bytes'         => 0,
            'en_uso_formateado'    => '0 B',
            'huerfanas_count'      => 0,
            'huerfanas_bytes'      => 0,
            'huerfanas_formateado' => '0 B',
            'huerfanas'            => []
        ];

        if (!$uploadsReal || !is_dir($uploadsReal)) {
            return $resumen;
        }

        $enUso = obtenerRutasImagenesEnUso($conn);
        $extPermitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'svg'];
        $ahora = time();
        $uploadsPrefixLen = strlen(rtrim($uploadsReal, DIRECTORY_SEPARATOR)) + 1;

        $iterador = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($uploadsReal, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterador as $archivo) {
            if (!$archivo->isFile()) continue;

            $ext = strtolower($archivo->getExtension());
            if (!in_array($ext, $extPermitidas, true)) continue;

            $rutaReal = $archivo->getRealPath();
            if (!$rutaReal) continue;

            $subRuta = str_replace('\\', '/', substr($rutaReal, $uploadsPrefixLen));
            $rutaRelativa = 'uploads/' . ltrim($subRuta, '/');
            $claveNorm = strtolower($rutaRelativa);
            $bytes = (int)$archivo->getSize();
            $mtime = (int)$archivo->getMTime();

            $resumen['total_archivos']++;
            $resumen['total_bytes'] += $bytes;

            $esReciente = ($margenSegundos > 0 && ($ahora - $mtime) < $margenSegundos);

            if (isset($enUso[$claveNorm]) || $esReciente) {
                $resumen['en_uso_count']++;
                $resumen['en_uso_bytes'] += $bytes;
            } else {
                $resumen['huerfanas_count']++;
                $resumen['huerfanas_bytes'] += $bytes;
                $partes = explode('/', $subRuta);
                $carpeta = count($partes) > 1 ? $partes[0] : 'raiz';
                $resumen['huerfanas'][] = [
                    'ruta'              => $rutaRelativa,
                    'nombre'            => $archivo->getFilename(),
                    'carpeta'           => $carpeta,
                    'tamano_bytes'      => $bytes,
                    'tamano_formateado' => formatearBytesImagen($bytes),
                    'fecha'             => date('d/m/Y H:i', $mtime)
                ];
            }
        }

        $resumen['total_formateado']     = formatearBytesImagen($resumen['total_bytes']);
        $resumen['en_uso_formateado']    = formatearBytesImagen($resumen['en_uso_bytes']);
        $resumen['huerfanas_formateado'] = formatearBytesImagen($resumen['huerfanas_bytes']);

        return $resumen;
    }
}

if (!function_exists('limpiarImagenesHuerfanas')) {
    /**
     * Elimina las imágenes huérfanas detectadas dentro de uploads/ (todas, o solo las indicadas en $rutasSeleccionadas)
     * y deja registro en auditoría.
     */
    function limpiarImagenesHuerfanas($conn, $usuarioId = null, $margenSegundos = 60, $rutasSeleccionadas = null) {
        $baseProyecto = realpath(__DIR__ . '/..');
        $uploadsReal  = realpath(__DIR__ . '/../uploads');
        if (!$baseProyecto || !$uploadsReal) {
            return [
                'status'           => 'error',
                'message'          => 'No se encontró la carpeta uploads/.',
                'eliminadas'       => 0,
                'bytes_liberados'  => 0,
                'espacio_liberado' => '0 B',
                'errores'          => []
            ];
        }

        $escaneo = escanearImagenesHuerfanas($conn, $margenSegundos);
        $uploadsPrefix = rtrim($uploadsReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        $filtroRutas = null;
        if (is_array($rutasSeleccionadas)) {
            $filtroRutas = [];
            foreach ($rutasSeleccionadas as $rSel) {
                $norm = normalizarRutaUpload($rSel);
                if ($norm !== '') {
                    $filtroRutas[$norm] = true;
                }
            }
        }

        $eliminadas = 0;
        $bytesLiberados = 0;
        $errores = [];

        foreach ($escaneo['huerfanas'] as $img) {
            if ($filtroRutas !== null) {
                $claveImg = normalizarRutaUpload($img['ruta']);
                if (!isset($filtroRutas[$claveImg])) {
                    continue;
                }
            }

            $rutaFisica = realpath($baseProyecto . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $img['ruta']));
            if (!$rutaFisica || !is_file($rutaFisica)) continue;

            if (stripos($rutaFisica, $uploadsPrefix) !== 0) {
                $errores[] = $img['ruta'];
                continue;
            }

            if (@unlink($rutaFisica)) {
                $eliminadas++;
                $bytesLiberados += (int)$img['tamano_bytes'];
            } else {
                $errores[] = $img['ruta'];
            }
        }

        $espacioFmt = formatearBytesImagen($bytesLiberados);

        // Registrar auditoría si se eliminó al menos una imagen
        if ($eliminadas > 0 && $conn) {
            $stmtAud = @$conn->prepare(
                "INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha)
                 VALUES ('sistema', 0, 'Limpieza de imágenes sin uso', ?, ?, ?, NOW())"
            );
            if ($stmtAud) {
                $ant = $escaneo['huerfanas_count'] . ' imágenes huérfanas (' . $escaneo['huerfanas_formateado'] . ')';
                $nvo = $eliminadas . ' eliminadas (' . $espacioFmt . ' liberados)';
                $uid = $usuarioId ? intval($usuarioId) : null;
                $stmtAud->bind_param("ssi", $ant, $nvo, $uid);
                @$stmtAud->execute();
                $stmtAud->close();
            }
        }

        $resumenPost = escanearImagenesHuerfanas($conn, $margenSegundos);

        return [
            'status'           => 'success',
            'message'          => $eliminadas > 0
                ? "Se eliminaron $eliminadas imagen(es) sin uso y se liberaron $espacioFmt."
                : "No había imágenes sin uso para eliminar. Tu almacenamiento ya está limpio.",
            'eliminadas'       => $eliminadas,
            'bytes_liberados'  => $bytesLiberados,
            'espacio_liberado' => $espacioFmt,
            'errores'          => $errores,
            'resumen'          => $resumenPost
        ];
    }
}

// ============================================================================
// ENDPOINT DIRECTO HTTP (SOLO CUANDO SE INVOCA ESTE CONTROLADOR DIRECTAMENTE)
// ============================================================================
if (
    isset($_SERVER['SCRIPT_FILENAME'])
    && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)
) {
    error_reporting(E_ALL);
    @ini_set('display_errors', 0);
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    require_once __DIR__ . '/../config/conexion.php';

    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=UTF-8');

    // Validar sesión y rol de administrador
    if (empty($_SESSION['id_usuario'])) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Sesión no válida. Inicia sesión nuevamente.']);
        exit;
    }

    if (!esSuperAdmin($conn)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Acceso denegado. Solo el responsable técnico autorizado puede ejecutar la limpieza de imágenes.']);
        exit;
    }

    $accion = $_POST['accion'] ?? ($_GET['accion'] ?? 'escanear');

    if ($accion === 'escanear') {
        $resumen = escanearImagenesHuerfanas($conn);
        echo json_encode([
            'status'  => 'success',
            'resumen' => $resumen
        ]);
        exit;
    }

    if ($accion === 'limpiar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $usuarioId = intval($_SESSION['id_usuario']);
        $rutasSeleccionadas = null;

        if (isset($_POST['rutas'])) {
            if (is_array($_POST['rutas'])) {
                $rutasSeleccionadas = $_POST['rutas'];
            } else {
                $dec = json_decode((string)$_POST['rutas'], true);
                if (is_array($dec)) {
                    $rutasSeleccionadas = $dec;
                }
            }
            if (is_array($rutasSeleccionadas) && empty($rutasSeleccionadas)) {
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Selecciona al menos una imagen huérfana para eliminar.'
                ]);
                exit;
            }
        }

        $resultado = limpiarImagenesHuerfanas($conn, $usuarioId, 60, $rutasSeleccionadas);
        echo json_encode($resultado);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Acción no reconocida.']);
    exit;
}
