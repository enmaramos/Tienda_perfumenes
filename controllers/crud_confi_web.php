<?php
error_reporting(E_ALL);
@ini_set('display_errors', 0);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
include '../config/conexion.php';

/* ==========================================================================
   AUTO-MIGRACIÓN: ASEGURAR COLUMNAS EN CONFIGURACION_WEB
   ========================================================================== */
function asegurarColumnasConfigWeb($conn) {
    $cols = [
        "nombre_tienda" => "VARCHAR(150) NOT NULL DEFAULT 'Perfumería Garagon'",
        "slogan" => "VARCHAR(255) NOT NULL DEFAULT 'Haute Parfumerie & Fragancias Exclusivas'",
        "logo_url" => "VARCHAR(255) NULL DEFAULT 'assets/img/logo_GG_transparente.png'",
        "color_primario" => "VARCHAR(30) NOT NULL DEFAULT '#a65d57'",
        "color_secundario" => "VARCHAR(30) NOT NULL DEFAULT '#141414'",
        "color_fondo" => "VARCHAR(30) NOT NULL DEFAULT '#ffffff'",
        "color_cards" => "VARCHAR(30) NOT NULL DEFAULT '#ffffff'",
        "color_texto" => "VARCHAR(30) NOT NULL DEFAULT '#141414'",
        "fuente_titulos" => "VARCHAR(50) NOT NULL DEFAULT 'Cinzel'",
        "tamano_letra" => "VARCHAR(20) NOT NULL DEFAULT '14'",
        "tema_predeterminado" => "VARCHAR(20) NOT NULL DEFAULT 'light'",
        "categorias_ocultas" => "TEXT NULL",
        "productos_ocultos" => "TEXT NULL",
        "whatsapp" => "VARCHAR(30) NULL DEFAULT '50589385359'",
        "telefono" => "VARCHAR(30) NULL DEFAULT '+505 8938-5359'",
        "direccion" => "VARCHAR(255) NULL DEFAULT '11 Western Haven Gicot 011 · Managua, Nicaragua'",
        "correo" => "VARCHAR(100) NULL DEFAULT 'info@glance.com'",
        "horario" => "VARCHAR(100) NULL DEFAULT 'Open 24/7 (Atención continua en línea)'",
        "instagram" => "VARCHAR(255) NULL DEFAULT 'https://www.instagram.com/perfumeriagaragon?stkn=MWNyeG44aXNweXFuMw=='",
        "facebook" => "VARCHAR(255) NULL DEFAULT 'https://www.facebook.com/share/19W42yGAeV/'",
        "tiktok" => "VARCHAR(255) NULL DEFAULT 'https://www.tiktok.com/@perfumeria_garagon?_r=1&_t=ZS-99iABLA2iVo'"
    ];

    $existingCols = [];
    $res = $conn->query("SHOW COLUMNS FROM configuracion_web");
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $existingCols[] = $r['Field'];
        }
    }

    foreach ($cols as $col => $def) {
        if (!in_array($col, $existingCols)) {
            $conn->query("ALTER TABLE configuracion_web ADD COLUMN {$col} {$def}");
        }
    }

    // Asegurar registro inicial
    $r1 = $conn->query("SELECT id FROM configuracion_web WHERE id = 1");
    if (!$r1 || $r1->num_rows == 0) {
        $conn->query("INSERT INTO configuracion_web (id, modo_bestsellers, minimo_ventas_bestseller, nombre_tienda, slogan) 
                      VALUES (1, 'manual', 3, 'Perfumería Garagon', 'Haute Parfumerie & Fragancias Exclusivas')");
    }
}

asegurarColumnasConfigWeb($conn);

$accion = $_POST['accion'] ?? '';
$usuario_id = $_SESSION['id_usuario'] ?? $_SESSION['usuario_id'] ?? 1;

/* ==========================================================================
   1. GUARDAR IDENTIDAD DE LA WEB (NOMBRE Y LOGO)
   ========================================================================== */
if ($accion === 'guardar_identidad') {
    $nombre_tienda = trim($_POST['nombre_tienda'] ?? 'Perfumería Garagon');
    $slogan = trim($_POST['slogan'] ?? '');

    if (empty($nombre_tienda)) {
        echo json_encode(['success' => false, 'mensaje' => 'El nombre de la tienda no puede estar vacío.']);
        exit;
    }

    // Consultar datos actuales
    $cfgActual = $conn->query("SELECT * FROM configuracion_web WHERE id = 1")->fetch_assoc();
    $logo_url = $cfgActual['logo_url'] ?? 'assets/img/logo_GG_transparente.png';
    $cambioLogo = false;

    // Subir logo si se adjuntó archivo
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === 0) {
        $carpeta = ROOT_PATH . '/uploads/web/';
        if (!file_exists($carpeta)) {
            mkdir($carpeta, 0777, true);
        }

        $extension = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        $permitidas = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
        if (in_array($extension, $permitidas)) {
            $nombreArchivo = 'logo_' . uniqid() . '.' . $extension;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $carpeta . $nombreArchivo)) {
                $logo_url = 'uploads/web/' . $nombreArchivo;
                $cambioLogo = true;
            }
        }
    }

    $stmt = $conn->prepare("UPDATE configuracion_web SET nombre_tienda = ?, slogan = ?, logo_url = ? WHERE id = 1");
    $stmt->bind_param("sss", $nombre_tienda, $slogan, $logo_url);
    $ok = $stmt->execute();
    $stmt->close();

    // Auditoría con nombres claros
    if ($ok) {
        $cambiosAnt = [];
        $cambiosNvo = [];

        if (($cfgActual['nombre_tienda'] ?? '') !== $nombre_tienda) {
            $cambiosAnt[] = "Nombre Web: " . ($cfgActual['nombre_tienda'] ?? 'Sin nombre');
            $cambiosNvo[] = "Nombre Web: {$nombre_tienda}";
        }
        if (($cfgActual['slogan'] ?? '') !== $slogan) {
            $cambiosAnt[] = "Eslogan: " . ($cfgActual['slogan'] ?? 'Sin eslogan');
            $cambiosNvo[] = "Eslogan: {$slogan}";
        }
        if ($cambioLogo) {
            $cambiosAnt[] = "Logo: " . basename($cfgActual['logo_url'] ?? 'logo_anterior.png');
            $cambiosNvo[] = "Logo: " . basename($logo_url);
        }

        if (!empty($cambiosNvo)) {
            $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id) VALUES (?, ?, ?, ?, ?, ?)");
            $tabla = "configuracion_web";
            $campo = "Identidad y Nombre de Tienda";
            $valAnt = implode(" | ", $cambiosAnt);
            $valNvo = implode(" | ", $cambiosNvo);
            $regId = 1;
            $stmtAud->bind_param("sisssi", $tabla, $regId, $campo, $valAnt, $valNvo, $usuario_id);
            $stmtAud->execute();
            $stmtAud->close();
        }
    }

    echo json_encode([
        'success' => $ok,
        'mensaje' => $ok ? 'Identidad de la tienda actualizada correctamente.' : 'Error al guardar configuración.'
    ]);
    exit;
}

/* ==========================================================================
   2. GUARDAR CONTACTO Y REDES SOCIALES DE LA TIENDA
   ========================================================================== */
if ($accion === 'guardar_contacto') {
    $whatsapp = trim($_POST['whatsapp'] ?? '50589385359');
    $telefono = trim($_POST['telefono'] ?? '+505 8938-5359');
    $direccion = trim($_POST['direccion'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $horario = trim($_POST['horario'] ?? '');
    $instagram = trim($_POST['instagram'] ?? '');
    $facebook = trim($_POST['facebook'] ?? '');
    $tiktok = trim($_POST['tiktok'] ?? '');

    $cfgActual = $conn->query("SELECT * FROM configuracion_web WHERE id = 1")->fetch_assoc();

    $stmt = $conn->prepare("UPDATE configuracion_web SET whatsapp = ?, telefono = ?, direccion = ?, correo = ?, horario = ?, instagram = ?, facebook = ?, tiktok = ? WHERE id = 1");
    $stmt->bind_param("ssssssss", $whatsapp, $telefono, $direccion, $correo, $horario, $instagram, $facebook, $tiktok);
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) {
        $cambiosAnt = [];
        $cambiosNvo = [];

        if (($cfgActual['whatsapp'] ?? '') !== $whatsapp) {
            $cambiosAnt[] = "WhatsApp: " . ($cfgActual['whatsapp'] ?? '');
            $cambiosNvo[] = "WhatsApp: {$whatsapp}";
        }
        if (($cfgActual['telefono'] ?? '') !== $telefono) {
            $cambiosAnt[] = "Teléfono: " . ($cfgActual['telefono'] ?? '');
            $cambiosNvo[] = "Teléfono: {$telefono}";
        }
        if (($cfgActual['direccion'] ?? '') !== $direccion) {
            $cambiosAnt[] = "Dirección: " . ($cfgActual['direccion'] ?? '');
            $cambiosNvo[] = "Dirección: {$direccion}";
        }
        if (($cfgActual['correo'] ?? '') !== $correo) {
            $cambiosAnt[] = "Correo: " . ($cfgActual['correo'] ?? '');
            $cambiosNvo[] = "Correo: {$correo}";
        }
        if (($cfgActual['horario'] ?? '') !== $horario) {
            $cambiosAnt[] = "Horario: " . ($cfgActual['horario'] ?? '');
            $cambiosNvo[] = "Horario: {$horario}";
        }
        if (($cfgActual['instagram'] ?? '') !== $instagram) {
            $cambiosAnt[] = "Instagram: " . ($cfgActual['instagram'] ?? '');
            $cambiosNvo[] = "Instagram: {$instagram}";
        }
        if (($cfgActual['facebook'] ?? '') !== $facebook) {
            $cambiosAnt[] = "Facebook: " . ($cfgActual['facebook'] ?? '');
            $cambiosNvo[] = "Facebook: {$facebook}";
        }
        if (($cfgActual['tiktok'] ?? '') !== $tiktok) {
            $cambiosAnt[] = "TikTok: " . ($cfgActual['tiktok'] ?? '');
            $cambiosNvo[] = "TikTok: {$tiktok}";
        }

        if (!empty($cambiosNvo)) {
            $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id) VALUES (?, ?, ?, ?, ?, ?)");
            $tabla = "configuracion_web";
            $campo = "Contacto y Redes Sociales";
            $valAnt = implode(" | ", $cambiosAnt);
            $valNvo = implode(" | ", $cambiosNvo);
            $regId = 1;
            $stmtAud->bind_param("sisssi", $tabla, $regId, $campo, $valAnt, $valNvo, $usuario_id);
            $stmtAud->execute();
            $stmtAud->close();
        }
    }

    echo json_encode([
        'success' => $ok,
        'mensaje' => $ok ? 'Información de contacto y redes sociales guardada correctamente.' : 'Error al guardar los datos de contacto.'
    ]);
    exit;
}

/* ==========================================================================
   3. GUARDAR ESTILOS, COLORES, FUENTES Y TAMAÑO NUMÉRICO
   ========================================================================== */
if ($accion === 'guardar_estilos') {
    $color_primario = trim($_POST['color_primario'] ?? '#d4af37');
    $color_secundario = trim($_POST['color_secundario'] ?? '#e11d48');
    $color_fondo = trim($_POST['color_fondo'] ?? '#0b0910');
    $color_cards = trim($_POST['color_cards'] ?? '#15121e');
    $color_texto = trim($_POST['color_texto'] ?? '#f4f4f5');
    $fuente_titulos = trim($_POST['fuente_titulos'] ?? 'Cinzel');
    $tamano_letra = trim($_POST['tamano_letra'] ?? '14');
    $tema_predeterminado = trim($_POST['tema_predeterminado'] ?? 'dark');

    $cfgActual = $conn->query("SELECT * FROM configuracion_web WHERE id = 1")->fetch_assoc();

    $stmt = $conn->prepare("UPDATE configuracion_web SET color_primario = ?, color_secundario = ?, color_fondo = ?, color_cards = ?, color_texto = ?, fuente_titulos = ?, tamano_letra = ?, tema_predeterminado = ? WHERE id = 1");
    $stmt->bind_param("ssssssss", $color_primario, $color_secundario, $color_fondo, $color_cards, $color_texto, $fuente_titulos, $tamano_letra, $tema_predeterminado);
    $ok = $stmt->execute();
    $stmt->close();

    // Auditoría con detalles legibles campo por campo
    if ($ok) {
        $cambiosAnt = [];
        $cambiosNvo = [];

        if (($cfgActual['color_primario'] ?? '') !== $color_primario) {
            $cambiosAnt[] = "Color Acento: " . ($cfgActual['color_primario'] ?? '');
            $cambiosNvo[] = "Color Acento: {$color_primario}";
        }
        if (($cfgActual['color_fondo'] ?? '') !== $color_fondo) {
            $cambiosAnt[] = "Fondo Página: " . ($cfgActual['color_fondo'] ?? '');
            $cambiosNvo[] = "Fondo Página: {$color_fondo}";
        }
        if (($cfgActual['color_cards'] ?? '') !== $color_cards) {
            $cambiosAnt[] = "Tarjetas: " . ($cfgActual['color_cards'] ?? '');
            $cambiosNvo[] = "Tarjetas: {$color_cards}";
        }
        if (($cfgActual['color_texto'] ?? '') !== $color_texto) {
            $cambiosAnt[] = "Texto: " . ($cfgActual['color_texto'] ?? '');
            $cambiosNvo[] = "Texto: {$color_texto}";
        }
        if (($cfgActual['fuente_titulos'] ?? '') !== $fuente_titulos) {
            $cambiosAnt[] = "Tipografía: " . ($cfgActual['fuente_titulos'] ?? '');
            $cambiosNvo[] = "Tipografía: {$fuente_titulos}";
        }
        if (($cfgActual['tamano_letra'] ?? '') !== $tamano_letra) {
            $cambiosAnt[] = "Tamaño Letra: " . ($cfgActual['tamano_letra'] ?? '14') . "px";
            $cambiosNvo[] = "Tamaño Letra: {$tamano_letra}px";
        }

        if (!empty($cambiosNvo)) {
            $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id) VALUES (?, ?, ?, ?, ?, ?)");
            $tabla = "configuracion_web";
            $campo = "Colores y Tipografía Web";
            $valAnt = implode(" | ", $cambiosAnt);
            $valNvo = implode(" | ", $cambiosNvo);
            $regId = 1;
            $stmtAud->bind_param("sisssi", $tabla, $regId, $campo, $valAnt, $valNvo, $usuario_id);
            $stmtAud->execute();
            $stmtAud->close();
        }
    }

    echo json_encode([
        'success' => $ok,
        'mensaje' => $ok ? 'Estilos, colores y tipografía guardados correctamente.' : 'Error al guardar estilos.'
    ]);
    exit;
}

/* ==========================================================================
   3. QUITAR / MOSTRAR CATEGORÍA MOMENTÁNEAMENTE EN LA WEB
   ========================================================================== */
if ($accion === 'toggle_categoria_web') {
    $cat_id = intval($_POST['categoria_id'] ?? 0);
    $visible = intval($_POST['visible'] ?? 1); // 1 = visible en web, 0 = oculta temporalmente

    if ($cat_id <= 0) {
        echo json_encode(['success' => false, 'mensaje' => 'Categoría inválida']);
        exit;
    }

    $cfg = $conn->query("SELECT categorias_ocultas FROM configuracion_web WHERE id = 1")->fetch_assoc();
    $ocultas = !empty($cfg['categorias_ocultas']) ? json_decode($cfg['categorias_ocultas'], true) : [];
    if (!is_array($ocultas)) $ocultas = [];

    if ($visible == 0) {
        // Ocultar: agregar si no está
        if (!in_array($cat_id, $ocultas)) {
            $ocultas[] = $cat_id;
        }
    } else {
        // Mostrar: remover
        $ocultas = array_values(array_diff($ocultas, [$cat_id]));
    }

    $jsonOcultas = json_encode($ocultas);
    $stmt = $conn->prepare("UPDATE configuracion_web SET categorias_ocultas = ? WHERE id = 1");
    $stmt->bind_param("s", $jsonOcultas);
    $ok = $stmt->execute();
    $stmt->close();

    // Obtener nombre de la categoría para auditoría limpia
    $catName = "Categoría #$cat_id";
    $rC = $conn->query("SELECT nombre FROM categorias WHERE id = $cat_id");
    if ($rC && $rw = $rC->fetch_assoc()) $catName = $rw['nombre'];

    if ($ok) {
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id) VALUES (?, ?, ?, ?, ?, ?)");
        $tabla = "categorias";
        $campo = ($visible == 1) ? "Categoría mostrada en web" : "Categoría quitada de la web";
        $valAnt = ($visible == 1) ? "Estado web: Oculta temporalmente" : "Estado web: Visible en catálogo";
        $valNvo = ($visible == 1) ? "Familia '{$catName}' visible en catálogo" : "Familia '{$catName}' quitada del catálogo web";
        $stmtAud->bind_param("sisssi", $tabla, $cat_id, $campo, $valAnt, $valNvo, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();
    }

    echo json_encode([
        'success' => $ok,
        'visible' => ($visible == 1),
        'titulo' => ($visible == 1) ? 'Categoría Visible' : 'Categoría Ocultada',
        'mensaje' => ($visible == 1) 
            ? "La categoría '{$catName}' ahora es visible en la tienda pública." 
            : "La categoría '{$catName}' ha sido quitada temporalmente del catálogo web."
    ]);
    exit;
}

/* ==========================================================================
   4. QUITAR / MOSTRAR PRODUCTO MOMENTÁNEAMENTE EN LA WEB
   ========================================================================== */
if ($accion === 'toggle_producto_web') {
    $prod_id = intval($_POST['producto_id'] ?? 0);
    $visible = intval($_POST['visible'] ?? 1); // 1 = visible en web, 0 = oculto temporalmente

    if ($prod_id <= 0) {
        echo json_encode(['success' => false, 'mensaje' => 'Producto inválido']);
        exit;
    }

    $cfg = $conn->query("SELECT productos_ocultos FROM configuracion_web WHERE id = 1")->fetch_assoc();
    $ocultos = !empty($cfg['productos_ocultos']) ? json_decode($cfg['productos_ocultos'], true) : [];
    if (!is_array($ocultos)) $ocultos = [];

    if ($visible == 0) {
        // Ocultar: agregar si no está
        if (!in_array($prod_id, $ocultos)) {
            $ocultos[] = $prod_id;
        }
    } else {
        // Mostrar: remover
        $ocultos = array_values(array_diff($ocultos, [$prod_id]));
    }

    $jsonOcultos = json_encode($ocultos);
    $stmt = $conn->prepare("UPDATE configuracion_web SET productos_ocultos = ? WHERE id = 1");
    $stmt->bind_param("s", $jsonOcultos);
    $ok = $stmt->execute();
    $stmt->close();

    // Obtener nombre del producto para auditoría limpia
    $prodName = "Producto #$prod_id";
    $rP = $conn->query("SELECT nombre FROM productos WHERE id = $prod_id");
    if ($rP && $rw = $rP->fetch_assoc()) $prodName = $rw['nombre'];

    if ($ok) {
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id) VALUES (?, ?, ?, ?, ?, ?)");
        $tabla = "productos";
        $campo = ($visible == 1) ? "Producto mostrado en web" : "Producto quitado de la web";
        $valAnt = ($visible == 1) ? "Estado web: Oculto temporalmente" : "Estado web: Visible en catálogo";
        $valNvo = ($visible == 1) ? "Fragancia '{$prodName}' visible en catálogo" : "Fragancia '{$prodName}' quitada del catálogo web";
        $stmtAud->bind_param("sisssi", $tabla, $prod_id, $campo, $valAnt, $valNvo, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();
    }

    echo json_encode([
        'success' => $ok,
        'visible' => ($visible == 1),
        'titulo' => ($visible == 1) ? 'Producto Visible' : 'Producto Ocultado',
        'mensaje' => ($visible == 1) 
            ? "El perfume '{$prodName}' ahora se mostrará en el catálogo web." 
            : "El perfume '{$prodName}' se quitó temporalmente de la tienda pública."
    ]);
    exit;
}

echo json_encode(['success' => false, 'mensaje' => 'Acción no reconocida']);
