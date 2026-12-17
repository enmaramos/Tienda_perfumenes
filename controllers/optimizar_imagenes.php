<?php
/**
 * Controlador de Control, Diagnóstico y Optimización de Imágenes Asociadas a Productos y Variantes.
 * Acceso EXCLUSIVO para Super Administrador (esSuperAdmin()).
 */

require_once __DIR__ . '/imagen_helper.php';
require_once __DIR__ . '/limpiar_imagenes.php';

if (!function_exists('normalizarRutaRelativaUpload')) {
    /**
     * Devuelve la ruta relativa limpia conservando mayúsculas/minúsculas reales (ej. uploads/productos/foto.png).
     */
    function normalizarRutaRelativaUpload($ruta) {
        $ruta = trim((string)$ruta);
        if ($ruta === '') return '';
        if (preg_match('/^https?:\/\//i', $ruta) || strpos($ruta, 'data:') === 0) {
            return '';
        }
        $ruta = preg_replace('/[?#].*$/', '', $ruta);
        $ruta = str_replace('\\', '/', $ruta);
        $ruta = preg_replace('/^(\.\.\/)+/', '', $ruta);
        $ruta = ltrim($ruta, '/');

        if (stripos($ruta, 'Tienda_perfumenes/') === 0) {
            $ruta = substr($ruta, strlen('Tienda_perfumenes/'));
        }
        $posUp = stripos($ruta, 'uploads/');
        if ($posUp !== false) {
            $ruta = substr($ruta, $posUp);
        } elseif (stripos($ruta, 'assets/') !== 0) {
            $ruta = 'uploads/productos/' . $ruta;
        } else {
            return '';
        }

        return ltrim($ruta, '/');
    }
}

if (!function_exists('obtenerInventarioImagenesProductos')) {
    /**
     * Escanea todas las imágenes asociadas a productos y variantes en la base de datos
     * y recopila su peso real, formato, dimensiones y métricas globales.
     */
    function obtenerInventarioImagenesProductos($conn) {
        $baseProyecto = realpath(__DIR__ . '/..');
        $uploadsReal  = $baseProyecto ? realpath($baseProyecto . DIRECTORY_SEPARATOR . 'uploads') : false;

        $items = [];
        $rutasVistasBytes = [];
        $totalBytesUnicos = 0;
        $pesadasCount     = 0;
        $noWebpAvifCount  = 0;
        $faltantesCount   = 0;
        $ahorroEstimado   = 0;

        if (!$conn || $conn->connect_error || !$baseProyecto) {
            return [
                'items'           => [],
                'soporte'         => obtenerSoporteImagenesServidor(),
                'resumen'         => [
                    'total_registros'      => 0,
                    'total_archivos'       => 0,
                    'total_bytes'          => 0,
                    'total_formateado'     => '0 B',
                    'pesadas_count'        => 0,
                    'no_optimizadas_count' => 0,
                    'faltantes_count'      => 0,
                    'ahorro_estimado_fmt'  => '0 B',
                ],
            ];
        }

        // 1. Productos principales
        $sqlProd = "
            SELECT p.id, p.nombre, p.sku, p.activo, p.imagen_url,
                   COALESCE(c.nombre, 'Sin categoría') AS categoria_nombre
            FROM productos p
            LEFT JOIN categorias c ON p.categoria_id = c.id
            WHERE p.imagen_url IS NOT NULL AND TRIM(p.imagen_url) <> ''
            ORDER BY p.id DESC
        ";
        $resP = @$conn->query($sqlProd);
        if ($resP) {
            while ($row = $resP->fetch_assoc()) {
                $rutaRel = normalizarRutaRelativaUpload($row['imagen_url']);
                if ($rutaRel === '' || stripos($rutaRel, 'uploads/') !== 0) continue;

                $items[] = [
                    'tipo'             => 'producto',
                    'registro_id'      => intval($row['id']),
                    'producto_id'      => intval($row['id']),
                    'nombre'           => $row['nombre'],
                    'subtitulo'        => $row['categoria_nombre'],
                    'sku'              => $row['sku'] ?: 'S/N',
                    'activo'           => intval($row['activo'] ?? 1),
                    'ruta_bd'          => $row['imagen_url'],
                    'ruta_relativa'    => $rutaRel,
                ];
            }
        }

        // 2. Variantes de producto
        $sqlVar = "
            SELECT vp.id, vp.producto_id, vp.nombre_variante, vp.medida, vp.sku_variante,
                   vp.activo, vp.imagen_url, p.nombre AS producto_nombre
            FROM variantes_producto vp
            INNER JOIN productos p ON vp.producto_id = p.id
            WHERE vp.imagen_url IS NOT NULL AND TRIM(vp.imagen_url) <> ''
            ORDER BY vp.id DESC
        ";
        $resV = @$conn->query($sqlVar);
        if ($resV) {
            while ($row = $resV->fetch_assoc()) {
                $rutaRel = normalizarRutaRelativaUpload($row['imagen_url']);
                if ($rutaRel === '' || stripos($rutaRel, 'uploads/') !== 0) continue;

                $etqVar = $row['nombre_variante'] . (!empty($row['medida']) ? ' (' . $row['medida'] . ')' : '');
                $items[] = [
                    'tipo'             => 'variante',
                    'registro_id'      => intval($row['id']),
                    'producto_id'      => intval($row['producto_id']),
                    'nombre'           => $row['producto_nombre'] . ' — ' . $etqVar,
                    'subtitulo'        => 'Variante de ' . $row['producto_nombre'],
                    'sku'              => $row['sku_variante'] ?: 'S/N',
                    'activo'           => intval($row['activo'] ?? 1),
                    'ruta_bd'          => $row['imagen_url'],
                    'ruta_relativa'    => $rutaRel,
                ];
            }
        }

        // Enriquecer cada item con información física del archivo
        $uploadsPrefix = $uploadsReal ? (rtrim($uploadsReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) : '';

        foreach ($items as &$it) {
            $rutaFisica = $baseProyecto . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $it['ruta_relativa']);
            $realFisica = realpath($rutaFisica);

            $existe = ($realFisica && is_file($realFisica) && $uploadsPrefix !== '' && stripos($realFisica, $uploadsPrefix) === 0);
            $it['archivo'] = basename($it['ruta_relativa']);
            $it['existe']  = $existe;

            if ($existe) {
                $bytes = (int)@filesize($realFisica);
                $info  = @getimagesize($realFisica);
                $ancho = intval($info[0] ?? 0);
                $alto  = intval($info[1] ?? 0);
                $ext   = strtolower(pathinfo($realFisica, PATHINFO_EXTENSION));
                if ($ext === 'jpeg') $ext = 'jpg';

                $esPesada = ($bytes >= 256000); // >= 250 KB
                $esMedia  = ($bytes >= 102400 && $bytes < 256000);
                $esModerno = in_array($ext, ['webp', 'avif'], true);

                $it['tamano_bytes']      = $bytes;
                $it['tamano_formateado'] = formatearBytesOpt($bytes);
                $it['ancho']             = $ancho;
                $it['alto']              = $alto;
                $it['dimensiones']       = ($ancho > 0 && $alto > 0) ? "{$ancho} × {$alto} px" : 'Desconocida';
                $it['formato']           = strtoupper($ext ?: 'IMG');
                $it['formato_clave']     = $ext ?: 'otro';
                $it['nivel_peso']        = $esPesada ? 'pesada' : ($esMedia ? 'media' : 'liviana');
                $it['es_moderno']        = $esModerno;
                $it['mtime']             = (int)@filemtime($realFisica);

                $claveUnica = strtolower($it['ruta_relativa']);
                if (!isset($rutasVistasBytes[$claveUnica])) {
                    $rutasVistasBytes[$claveUnica] = $bytes;
                    $totalBytesUnicos += $bytes;
                    if ($esPesada) $pesadasCount++;
                    if (!$esModerno) {
                        $noWebpAvifCount++;
                        if ($bytes > 60000) {
                            $ahorroEstimado += (int)round($bytes * 0.65);
                        }
                    } elseif ($esPesada) {
                        $ahorroEstimado += (int)round($bytes * 0.45);
                    }
                }
            } else {
                $faltantesCount++;
                $it['tamano_bytes']      = 0;
                $it['tamano_formateado'] = 'No existe';
                $it['ancho']             = 0;
                $it['alto']              = 0;
                $it['dimensiones']       = '—';
                $it['formato']           = 'FALTANTE';
                $it['formato_clave']     = 'faltante';
                $it['nivel_peso']        = 'faltante';
                $it['es_moderno']        = false;
                $it['mtime']             = 0;
            }
        }
        unset($it);

        // Ordenar por defecto: más pesadas primero
        usort($items, function ($a, $b) {
            return $b['tamano_bytes'] <=> $a['tamano_bytes'];
        });

        return [
            'items'   => $items,
            'soporte' => obtenerSoporteImagenesServidor(),
            'resumen' => [
                'total_registros'      => count($items),
                'total_archivos'       => count($rutasVistasBytes),
                'total_bytes'          => $totalBytesUnicos,
                'total_formateado'     => formatearBytesOpt($totalBytesUnicos),
                'pesadas_count'        => $pesadasCount,
                'no_optimizadas_count' => $noWebpAvifCount,
                'faltantes_count'      => $faltantesCount,
                'ahorro_estimado_fmt'  => formatearBytesOpt($ahorroEstimado),
            ],
        ];
    }
}

if (!function_exists('actualizarReferenciasImagenBD')) {
    /**
     * Actualiza en todas las tablas del sistema cualquier referencia que apunte a $rutaViejaRel
     * para reemplazarla por $rutaNuevaRel.
     */
    function actualizarReferenciasImagenBD($conn, $rutaViejaRel, $rutaNuevaRel) {
        if (!$conn || $rutaViejaRel === '' || $rutaNuevaRel === '' || $rutaViejaRel === $rutaNuevaRel) {
            return 0;
        }

        $actualizados = 0;
        $objetivoNorm = strtolower(trim($rutaViejaRel));
        $nombreArchivoViejo = basename($rutaViejaRel);

        $fuentes = [
            ['tabla' => 'productos',            'col' => 'imagen_url'],
            ['tabla' => 'variantes_producto',   'col' => 'imagen_url'],
            ['tabla' => 'promociones_regalias', 'col' => 'imagen_url'],
            ['tabla' => 'configuracion_web',    'col' => 'logo_url'],
            ['tabla' => 'proveedores',          'col' => 'imagen_url'],
            ['tabla' => 'usuarios',             'col' => 'foto_url'],
            ['tabla' => 'marcas',               'col' => 'imagen_url'],
        ];

        foreach ($fuentes as $f) {
            $tabla = $f['tabla'];
            $col   = $f['col'];

            $chk = @$conn->query("SHOW COLUMNS FROM `{$tabla}` LIKE '{$col}'");
            if (!$chk || $chk->num_rows === 0) continue;

            // Buscar candidatos que contengan el mismo nombre de archivo para evitar escaneos pesados
            $like = '%' . $nombreArchivoViejo . '%';
            $stmtSel = @$conn->prepare("SELECT id, `{$col}` AS valor FROM `{$tabla}` WHERE `{$col}` LIKE ?");
            if (!$stmtSel) continue;

            $stmtSel->bind_param("s", $like);
            $stmtSel->execute();
            $res = $stmtSel->get_result();

            $idsActualizar = [];
            while ($row = $res->fetch_assoc()) {
                $norm = strtolower(normalizarRutaRelativaUpload($row['valor']));
                if ($norm === $objetivoNorm) {
                    $idsActualizar[] = intval($row['id']);
                }
            }
            $stmtSel->close();

            if (!empty($idsActualizar)) {
                $stmtUpd = @$conn->prepare("UPDATE `{$tabla}` SET `{$col}` = ? WHERE id = ?");
                if ($stmtUpd) {
                    foreach ($idsActualizar as $idRow) {
                        $stmtUpd->bind_param("si", $rutaNuevaRel, $idRow);
                        if ($stmtUpd->execute()) {
                            $actualizados++;
                        }
                    }
                    $stmtUpd->close();
                }
            }
        }

        return $actualizados;
    }
}

// ============================================================================
// ENDPOINT HTTP JSON (SOLO CUANDO SE INVOCA DIRECTAMENTE)
// ============================================================================
if (
    isset($_SERVER['SCRIPT_FILENAME'])
    && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)
) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    error_reporting(E_ALL);
    ini_set('display_errors', 0);

    require_once __DIR__ . '/../config/conexion.php';

    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=UTF-8');

    // Validar sesión
    $usuarioId = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 0));
    if ($usuarioId <= 0) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Sesión no válida. Inicia sesión nuevamente.']);
        exit;
    }

    // Validar acceso exclusivo para Super Administrador (mcdavo1309@gmail.com)
    if (!esSuperAdmin($conn)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Acceso denegado. Módulo exclusivo del responsable técnico.']);
        exit;
    }

    $accion = $_POST['accion'] ?? ($_GET['accion'] ?? 'listar');

    if ($accion === 'listar') {
        $inventario = obtenerInventarioImagenesProductos($conn);
        $huerfanas  = escanearImagenesHuerfanas($conn);
        echo json_encode([
            'status'     => 'success',
            'inventario' => $inventario,
            'huerfanas'  => $huerfanas,
        ]);
        exit;
    }

    if ($accion === 'optimizar_una' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $rutaRel = normalizarRutaRelativaUpload($_POST['ruta'] ?? '');
        $formato = strtolower(trim($_POST['formato'] ?? 'webp'));
        $calidad = max(50, min(95, intval($_POST['calidad'] ?? 86)));
        $maxLado = max(0, min(3000, intval($_POST['max_lado'] ?? 1200)));
        $forzar  = !empty($_POST['forzar']);

        if ($rutaRel === '' || stripos($rutaRel, 'uploads/') !== 0) {
            echo json_encode(['status' => 'error', 'message' => 'Ruta de imagen no válida.']);
            exit;
        }

        $baseProyecto  = realpath(__DIR__ . '/..');
        $uploadsReal   = $baseProyecto ? realpath($baseProyecto . DIRECTORY_SEPARATOR . 'uploads') : false;
        $uploadsPrefix = $uploadsReal ? (rtrim($uploadsReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) : '';

        $rutaFisicaOrigen = realpath($baseProyecto . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rutaRel));
        if (!$rutaFisicaOrigen || !is_file($rutaFisicaOrigen) || $uploadsPrefix === '' || stripos($rutaFisicaOrigen, $uploadsPrefix) !== 0) {
            echo json_encode(['status' => 'error', 'message' => 'El archivo no existe dentro de la carpeta uploads/.']);
            exit;
        }

        $dirArchivo  = dirname($rutaFisicaOrigen);
        $nombreSinEx = pathinfo($rutaFisicaOrigen, PATHINFO_FILENAME);
        $extActual   = strtolower(pathinfo($rutaFisicaOrigen, PATHINFO_EXTENSION));
        if ($extActual === 'jpeg') $extActual = 'jpg';

        $formatoNorm = ($formato === 'jpeg') ? 'jpg' : $formato;
        $mismoArchivo = ($extActual === $formatoNorm);

        // Protección contra degradación por recompresión repetida (generation loss):
        // Si ya está en el formato destino, NO excede el tamaño máximo y ya es liviana (< 150 KB),
        // evitar recomprimirla una y otra vez para no degradar nitidez ni bajar 1-2 KB por clic.
        $bytesAntesPre = (int)@filesize($rutaFisicaOrigen);
        $infoPre       = @getimagesize($rutaFisicaOrigen);
        $anchoPre      = intval($infoPre[0] ?? 0);
        $altoPre       = intval($infoPre[1] ?? 0);
        $requiereResizePre = ($maxLado > 0 && ($anchoPre > $maxLado || $altoPre > $maxLado));

        if (!$forzar && $mismoArchivo && !$requiereResizePre && in_array($formatoNorm, ['webp', 'avif'], true) && $bytesAntesPre < 153600) {
            echo json_encode([
                'status'        => 'skipped',
                'message'       => 'Esta imagen ya está optimizada al máximo en ' . strtoupper($formatoNorm) . ' (' . formatearBytesOpt($bytesAntesPre) . ') sin sacrificar calidad.',
                'bytes_antes'   => $bytesAntesPre,
                'bytes_despues' => $bytesAntesPre,
                'ahorro_bytes'  => 0,
                'ahorro_pct'    => 0,
            ]);
            exit;
        }

        // Si ya existe otro archivo distinto con el mismo nombre y la extensión destino, usar sufijo único
        $baseDestinoSinExt = $dirArchivo . DIRECTORY_SEPARATOR . $nombreSinEx;
        if (!$mismoArchivo && is_file($baseDestinoSinExt . '.' . $formatoNorm)) {
            $baseDestinoSinExt .= '_opt_' . substr(uniqid(), -5);
        }

        // Generar en un destino temporal seguro si es el mismo archivo, o directo al destino nuevo
        $targetSinExt = $mismoArchivo ? ($dirArchivo . DIRECTORY_SEPARATOR . $nombreSinEx . '_tmpopt_' . substr(uniqid(), -5)) : $baseDestinoSinExt;

        $res = optimizarImagenGD($rutaFisicaOrigen, $targetSinExt, $formatoNorm, $calidad, $maxLado);

        if (empty($res['ok'])) {
            echo json_encode([
                'status'  => 'error',
                'message' => $res['mensaje'] ?? 'No se pudo optimizar la imagen.',
            ]);
            exit;
        }

        $redimensionada = ($res['ancho_despues'] < $res['ancho_antes'] || $res['alto_despues'] < $res['alto_antes']);
        $ahorroBytes    = (int)$res['ahorro_bytes'];
        $ahorroPct      = (float)$res['ahorro_pct'];

        // Regla anti-recompresión repetida:
        // 1) Si ya era el mismo formato y NO se redimensionó, exigir al menos 12% y 15 KB de ahorro real;
        //    de lo contrario, significa que ya estaba al tope óptimo y recomprimirla solo degrada calidad.
        if (!$forzar && $mismoArchivo && !$redimensionada && ($ahorroBytes < 15360 || $ahorroPct < 12.0)) {
            @unlink($res['ruta_final']);
            echo json_encode([
                'status'        => 'skipped',
                'message'       => 'La imagen ya está optimizada al tope en ' . strtoupper($formatoNorm) . ' (' . formatearBytesOpt($res['bytes_antes']) . '). No se recomprimió para proteger la calidad.',
                'bytes_antes'   => $res['bytes_antes'],
                'bytes_despues' => $res['bytes_antes'],
                'ahorro_bytes'  => 0,
                'ahorro_pct'    => 0,
            ]);
            exit;
        }

        // 2) Si cambió de formato sin redimensionar pero el nuevo archivo pesó más que el original, conservar el original.
        if (!$forzar && !$mismoArchivo && !$redimensionada && $res['bytes_despues'] >= $res['bytes_antes']) {
            @unlink($res['ruta_final']);
            echo json_encode([
                'status'        => 'skipped',
                'message'       => 'El archivo original (' . strtoupper($extActual) . ' · ' . formatearBytesOpt($res['bytes_antes']) . ') ya pesa menos que la versión ' . strtoupper($formatoNorm) . '. Se conservó el original para mantener la máxima calidad.',
                'bytes_antes'   => $res['bytes_antes'],
                'bytes_despues' => $res['bytes_antes'],
                'ahorro_bytes'  => 0,
                'ahorro_pct'    => 0,
            ]);
            exit;
        }

        // Si era el mismo archivo (ej. WebP -> WebP más liviano), reemplazar sobre el archivo original
        if ($mismoArchivo) {
            $rutaFinalDef = $rutaFisicaOrigen;
            if (!@rename($res['ruta_final'], $rutaFinalDef)) {
                if (!@copy($res['ruta_final'], $rutaFinalDef)) {
                    @unlink($res['ruta_final']);
                    echo json_encode(['status' => 'error', 'message' => 'No se pudo reemplazar el archivo optimizado en disco.']);
                    exit;
                }
                @unlink($res['ruta_final']);
            }
            $rutaNuevaRel = $rutaRel;
            $refsActualizadas = 0;
        } else {
            $rutaFinalDef = $res['ruta_final'];
            $subDirRel    = trim(str_replace('\\', '/', dirname($rutaRel)), '/.');
            $rutaNuevaRel = ($subDirRel !== '' ? $subDirRel . '/' : '') . basename($rutaFinalDef);

            // Actualizar referencias en BD antes de borrar el original
            $refsActualizadas = actualizarReferenciasImagenBD($conn, $rutaRel, $rutaNuevaRel);

            // Borrar archivo antiguo solo si el nuevo existe y es distinto
            if (realpath($rutaFinalDef) !== realpath($rutaFisicaOrigen)) {
                @unlink($rutaFisicaOrigen);
            }
        }

        // Registrar auditoría
        try {
            $stmtAud = @$conn->prepare(
                "INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha)
                 VALUES ('sistema', 0, 'Optimización de imagen', ?, ?, ?, NOW())"
            );
            if ($stmtAud) {
                $valAnt = basename($rutaRel) . ' (' . strtoupper($extActual) . ' · ' . formatearBytesOpt($res['bytes_antes']) . " · {$res['ancho_antes']}x{$res['alto_antes']})";
                $valNvo = basename($rutaNuevaRel) . ' (' . strtoupper($formatoNorm) . ' · ' . formatearBytesOpt($res['bytes_despues']) . " · {$res['ancho_despues']}x{$res['alto_despues']} · Ahorro {$res['ahorro_pct']}%)";
                $stmtAud->bind_param("ssi", $valAnt, $valNvo, $usuarioId);
                @$stmtAud->execute();
                $stmtAud->close();
            }
        } catch (\Throwable $e) {
            error_log('Error auditoría optimización imagen: ' . $e->getMessage());
        }

        echo json_encode([
            'status'            => 'success',
            'message'           => "Imagen optimizada a " . strtoupper($formatoNorm) . " (" . formatearBytesOpt($res['bytes_antes']) . " → " . formatearBytesOpt($res['bytes_despues']) . ").",
            'ruta_anterior'     => $rutaRel,
            'ruta_nueva'        => $rutaNuevaRel,
            'formato_nuevo'     => strtoupper($formatoNorm),
            'formato_clave'     => $formatoNorm,
            'dimensiones'       => "{$res['ancho_despues']} × {$res['alto_despues']} px",
            'bytes_antes'       => $res['bytes_antes'],
            'bytes_despues'     => $res['bytes_despues'],
            'tamano_formateado' => formatearBytesOpt($res['bytes_despues']),
            'ahorro_bytes'      => $res['ahorro_bytes'],
            'ahorro_formateado' => formatearBytesOpt(max(0, $res['ahorro_bytes'])),
            'ahorro_pct'        => $res['ahorro_pct'],
            'refs_actualizadas' => $refsActualizadas,
            'mtime'             => time(),
        ]);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Acción no reconocida.']);
    exit;
}
