<?php
/**
 * Helper centralizado para diagnóstico, redimensionado y optimización de imágenes con PHP GD.
 * Compatible con XAMPP (Windows) y cPanel / iFastNet (Linux) sin dependencias externas.
 */

if (!function_exists('formatearBytesOpt')) {
    function formatearBytesOpt($bytes) {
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

if (!function_exists('obtenerSoporteImagenesServidor')) {
    /**
     * Detecta la versión de PHP y qué formatos soporta la extensión GD en este servidor.
     */
    function obtenerSoporteImagenesServidor() {
        $gdActivo = extension_loaded('gd') && function_exists('gd_info');
        $info = $gdActivo ? gd_info() : [];

        $soportaJpeg = $gdActivo && function_exists('imagejpeg') && function_exists('imagecreatefromjpeg')
            && (!empty($info['JPEG Support']) || !empty($info['JPG Support']));
        $soportaPng  = $gdActivo && function_exists('imagepng') && function_exists('imagecreatefrompng')
            && !empty($info['PNG Support']);
        $soportaWebp = $gdActivo && function_exists('imagewebp') && function_exists('imagecreatefromwebp')
            && !empty($info['WebP Support']);
        $soportaAvif = $gdActivo && function_exists('imageavif') && function_exists('imagecreatefromavif')
            && !empty($info['AVIF Support']);

        $formatos = [];
        if ($soportaWebp) $formatos[] = 'webp';
        if ($soportaAvif) $formatos[] = 'avif';
        if ($soportaJpeg) $formatos[] = 'jpg';
        if ($soportaPng)  $formatos[] = 'png';

        return [
            'php_version'          => PHP_VERSION,
            'gd_activo'            => $gdActivo,
            'gd_version'           => $info['GD Version'] ?? 'No disponible',
            'webp'                 => $soportaWebp,
            'avif'                 => $soportaAvif,
            'jpg'                  => $soportaJpeg,
            'png'                  => $soportaPng,
            'formatos_disponibles' => $formatos,
        ];
    }
}

if (!function_exists('cargarRecursoImagenGD')) {
    /**
     * Carga una imagen en GD según su tipo MIME real y corrige la orientación EXIF si aplica.
     */
    function cargarRecursoImagenGD($rutaFisica) {
        if (!is_file($rutaFisica) || !is_readable($rutaFisica)) {
            return [null, null, 'Archivo no accesible.'];
        }

        $info = @getimagesize($rutaFisica);
        if (!$info || empty($info['mime'])) {
            return [null, null, 'El archivo no es una imagen válida.'];
        }

        $mime = strtolower($info['mime']);
        $img = null;

        switch ($mime) {
            case 'image/jpeg':
            case 'image/jpg':
                if (function_exists('imagecreatefromjpeg')) {
                    $img = @imagecreatefromjpeg($rutaFisica);
                    // Corregir orientación EXIF en fotos tomadas con celular
                    if ($img && function_exists('exif_read_data')) {
                        $exif = @exif_read_data($rutaFisica);
                        $orient = intval($exif['Orientation'] ?? 1);
                        if ($orient === 3) {
                            $img = imagerotate($img, 180, 0);
                        } elseif ($orient === 6) {
                            $img = imagerotate($img, -90, 0);
                        } elseif ($orient === 8) {
                            $img = imagerotate($img, 90, 0);
                        }
                    }
                }
                break;

            case 'image/png':
                if (function_exists('imagecreatefrompng')) {
                    $img = @imagecreatefrompng($rutaFisica);
                }
                break;

            case 'image/webp':
                if (function_exists('imagecreatefromwebp')) {
                    $img = @imagecreatefromwebp($rutaFisica);
                }
                break;

            case 'image/avif':
                if (function_exists('imagecreatefromavif')) {
                    $img = @imagecreatefromavif($rutaFisica);
                }
                break;

            case 'image/gif':
                if (function_exists('imagecreatefromgif')) {
                    $img = @imagecreatefromgif($rutaFisica);
                }
                break;

            default:
                return [null, $mime, "Formato no soportado por GD ({$mime})."];
        }

        if (!$img) {
            return [null, $mime, 'No se pudo decodificar la imagen con PHP GD.'];
        }

        // Asegurar color verdadero con soporte alfa (evita errores al exportar PNG indexado a WebP/AVIF)
        if (function_exists('imagepalettetotruecolor') && !imageistruecolor($img)) {
            @imagepalettetotruecolor($img);
        }
        @imagealphablending($img, true);
        @imagesavealpha($img, true);

        return [$img, $mime, null];
    }
}

if (!function_exists('optimizarImagenGD')) {
    /**
     * Convierte y opcionalmente redimensiona una imagen usando PHP GD.
     *
     * @param string $rutaOrigen        Ruta física del archivo original.
     * @param string $rutaDestinoSinExt Ruta física destino SIN extensión.
     * @param string $formatoDestino    'webp' | 'avif' | 'jpg' | 'png'
     * @param int    $calidad           Calidad 40..95 (default 82)
     * @param int    $maxLado           Lado máximo en píxeles (0 = no redimensionar)
     * @return array
     */
    function optimizarImagenGD($rutaOrigen, $rutaDestinoSinExt, $formatoDestino = 'webp', $calidad = 82, $maxLado = 1200) {
        $soporte = obtenerSoporteImagenesServidor();
        if (!$soporte['gd_activo']) {
            return ['ok' => false, 'mensaje' => 'La extensión PHP GD no está habilitada en este servidor.'];
        }

        $formato = strtolower(trim($formatoDestino));
        if ($formato === 'jpeg') $formato = 'jpg';

        if (!in_array($formato, ['webp', 'avif', 'jpg', 'png'], true)) {
            return ['ok' => false, 'mensaje' => 'Formato de salida no válido.'];
        }

        if (empty($soporte[$formato])) {
            return [
                'ok' => false,
                'mensaje' => "Este servidor no tiene soporte habilitado para exportar a " . strtoupper($formato) . "."
            ];
        }

        if (!is_file($rutaOrigen)) {
            return ['ok' => false, 'mensaje' => 'No se encontró la imagen original en el servidor.'];
        }

        // Dar margen seguro de memoria para fotos de alta resolución
        @ini_set('memory_limit', '256M');

        $bytesAntes = (int)@filesize($rutaOrigen);
        list($imgOrigen, $mimeOrigen, $errCarga) = cargarRecursoImagenGD($rutaOrigen);
        if (!$imgOrigen) {
            return ['ok' => false, 'mensaje' => $errCarga ?: 'Error al leer la imagen.'];
        }

        $anchoAntes = imagesx($imgOrigen);
        $altoAntes  = imagesy($imgOrigen);

        $anchoDespues = $anchoAntes;
        $altoDespues  = $altoAntes;
        $maxLado = max(0, intval($maxLado));

        $necesitaResize = ($maxLado > 0 && ($anchoAntes > $maxLado || $altoAntes > $maxLado));
        if ($necesitaResize) {
            $ratio = min($maxLado / $anchoAntes, $maxLado / $altoAntes);
            $anchoDespues = max(1, (int)round($anchoAntes * $ratio));
            $altoDespues  = max(1, (int)round($altoAntes * $ratio));
        }

        // Si NO se redimensiona y NO requiere fondo blanco (JPG), usar el recurso original directo
        // para evitar un remuestreo innecesario que suavice bordes o textos finos.
        if (!$necesitaResize && $formato !== 'jpg') {
            $lienzo = $imgOrigen;
            imagealphablending($lienzo, false);
            imagesavealpha($lienzo, true);
        } else {
            $lienzo = imagecreatetruecolor($anchoDespues, $altoDespues);
            if (!$lienzo) {
                if (PHP_VERSION_ID < 80000 && function_exists('imagedestroy')) {
                    imagedestroy($imgOrigen);
                }
                unset($imgOrigen);
                return ['ok' => false, 'mensaje' => 'No se pudo crear el lienzo para optimizar la imagen.'];
            }

            if ($formato === 'jpg') {
                // Fondo blanco limpio para evitar fondo negro si venía de PNG/WebP transparente
                $blanco = imagecolorallocate($lienzo, 255, 255, 255);
                imagefill($lienzo, 0, 0, $blanco);
            } else {
                imagealphablending($lienzo, false);
                imagesavealpha($lienzo, true);
                $transparente = imagecolorallocatealpha($lienzo, 0, 0, 0, 127);
                imagefill($lienzo, 0, 0, $transparente);
            }

            imagecopyresampled(
                $lienzo,
                $imgOrigen,
                0, 0, 0, 0,
                $anchoDespues, $altoDespues,
                $anchoAntes, $altoAntes
            );

            if (PHP_VERSION_ID < 80000 && function_exists('imagedestroy')) {
                imagedestroy($imgOrigen);
            }
            unset($imgOrigen);
        }

        $calidad = max(40, min(95, intval($calidad)));
        $rutaFinal = $rutaDestinoSinExt . '.' . $formato;
        $rutaTmp   = $rutaFinal . '.tmp_' . uniqid();

        $guardado = false;
        switch ($formato) {
            case 'webp':
                $guardado = @imagewebp($lienzo, $rutaTmp, $calidad);
                break;
            case 'avif':
                // Calibrar la escala perceptual de libavif (en AVIF 55–66 equivale visualmente a WebP 78–92 sin inflar peso)
                // Speed 6 mantiene excelente compresión y procesa lotes 3x más rápido sin agotar tiempo de PHP
                $calidadAvif = max(35, min(78, (int)round(($calidad - 40) * 0.72 + 28)));
                $guardado = @imageavif($lienzo, $rutaTmp, $calidadAvif, 6);
                break;
            case 'jpg':
                @imageinterlace($lienzo, true);
                $guardado = @imagejpeg($lienzo, $rutaTmp, $calidad);
                break;
            case 'png':
                // Convertir calidad 40..95 a nivel de compresión PNG 9..1
                $compPng = max(1, min(9, (int)round((100 - $calidad) / 10)));
                $guardado = @imagepng($lienzo, $rutaTmp, $compPng);
                break;
        }

        if (PHP_VERSION_ID < 80000 && function_exists('imagedestroy')) {
            imagedestroy($lienzo);
        }
        unset($lienzo);

        if (!$guardado || !is_file($rutaTmp) || (int)@filesize($rutaTmp) <= 0) {
            if (is_file($rutaTmp)) @unlink($rutaTmp);
            return [
                'ok' => false,
                'mensaje' => "No se pudo generar la imagen en formato " . strtoupper($formato) . "."
            ];
        }

        // Reemplazar/mover el temporal al destino final de forma atómica
        if (!@rename($rutaTmp, $rutaFinal)) {
            if (!@copy($rutaTmp, $rutaFinal)) {
                @unlink($rutaTmp);
                return ['ok' => false, 'mensaje' => 'No se pudo escribir el archivo optimizado en disco.'];
            }
            @unlink($rutaTmp);
        }

        $bytesDespues = (int)@filesize($rutaFinal);
        $ahorroBytes  = $bytesAntes - $bytesDespues;
        $ahorroPct    = $bytesAntes > 0 ? round(($ahorroBytes / $bytesAntes) * 100, 1) : 0;

        return [
            'ok'            => true,
            'ruta_final'    => $rutaFinal,
            'extension'     => $formato,
            'ancho_antes'   => $anchoAntes,
            'alto_antes'    => $altoAntes,
            'ancho_despues' => $anchoDespues,
            'alto_despues'  => $altoDespues,
            'bytes_antes'   => $bytesAntes,
            'bytes_despues' => $bytesDespues,
            'ahorro_bytes'  => $ahorroBytes,
            'ahorro_pct'    => $ahorroPct,
        ];
    }
}

if (!function_exists('guardarYOptimizarImagenSubida')) {
    /**
     * Guarda una imagen recién subida ($_FILES[...]) y la optimiza silenciosamente en segundo plano
     * a WebP (máx. 1200px, calidad 82) si GD está disponible y aporta mejora real.
     * Si algo falla o el archivo ya es más liviano en su formato original, conserva el original sin error.
     *
     * @return string|null Ruta relativa para guardar en BD (ej. 'uploads/productos/producto_xxx.webp') o null si falló la subida.
     */
    function guardarYOptimizarImagenSubida($fileArray, $directorioFisico, $prefijoNombre = 'producto_', $rutaRelativaPrefijo = 'uploads/productos/', $opciones = []) {
        if (!is_array($fileArray) || ($fileArray['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }

        $directorioFisico = rtrim($directorioFisico, '/\\') . DIRECTORY_SEPARATOR;
        if (!is_dir($directorioFisico)) {
            @mkdir($directorioFisico, 0777, true);
        }

        $extOriginal = strtolower(pathinfo($fileArray['name'] ?? '', PATHINFO_EXTENSION));
        $extPermitidas = ['jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'];
        if (!in_array($extOriginal, $extPermitidas, true)) {
            $extOriginal = 'jpg';
        }

        $baseNombre   = $prefijoNombre . time() . '_' . uniqid();
        $nombreOrig   = $baseNombre . '.' . $extOriginal;
        $rutaFisOrig  = $directorioFisico . $nombreOrig;
        $rutaRelPref  = rtrim($rutaRelativaPrefijo, '/') . '/';

        if (!move_uploaded_file($fileArray['tmp_name'], $rutaFisOrig)) {
            return null;
        }

        // Parámetros de auto-optimización silenciosa (86% preserva nitidez sin pérdida visible)
        $calidad = intval($opciones['calidad'] ?? 86);
        $maxLado = intval($opciones['max_lado'] ?? 1200);
        $soporte = obtenerSoporteImagenesServidor();

        // Optimizar a WebP si el servidor soporta GD + WebP (no re-convertir GIF animados ni AVIF livianos)
        if ($soporte['gd_activo'] && $soporte['webp'] && $extOriginal !== 'gif') {
            $infoImg = @getimagesize($rutaFisOrig);
            $bytesOrig = (int)@filesize($rutaFisOrig);
            $anchoOrig = intval($infoImg[0] ?? 0);
            $altoOrig  = intval($infoImg[1] ?? 0);

            $necesitaRedimensionar = ($maxLado > 0 && ($anchoOrig > $maxLado || $altoOrig > $maxLado));
            $esFormatoPesado       = in_array($extOriginal, ['jpg', 'jpeg', 'png'], true);
            $esMuyPesada           = ($bytesOrig > 220 * 1024); // > 220 KB

            if ($esFormatoPesado || $necesitaRedimensionar || ($extOriginal === 'webp' && $esMuyPesada)) {
                $baseOpt = $baseNombre . '_opt';
                $resOpt  = optimizarImagenGD($rutaFisOrig, $directorioFisico . $baseOpt, 'webp', $calidad, $maxLado);

                if (!empty($resOpt['ok'])) {
                    // Conservar la versión optimizada si pesa menos o si se redujeron dimensiones gigantes
                    if ($resOpt['bytes_despues'] < $bytesOrig || $necesitaRedimensionar) {
                        $rutaWebpFinal = $directorioFisico . $baseNombre . '.webp';
                        @unlink($rutaFisOrig);
                        if (@rename($resOpt['ruta_final'], $rutaWebpFinal)) {
                            return $rutaRelPref . $baseNombre . '.webp';
                        }
                        return $rutaRelPref . basename($resOpt['ruta_final']);
                    } else {
                        // El original ya era más pequeño; limpiar temporal optimizado y conservar original
                        @unlink($resOpt['ruta_final']);
                    }
                }
            }
        }

        return $rutaRelPref . $nombreOrig;
    }
}
