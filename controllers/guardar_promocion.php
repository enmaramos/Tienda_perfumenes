<?php
error_reporting(E_ALL);
@ini_set('display_errors', 0);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
include '../config/conexion.php';

// Leer JSON enviado por Fetch
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'No se recibieron datos en el servidor']);
    exit;
}

// Obtener ID del usuario logueado en la sesión
$usuario_id = $_SESSION['id_usuario'] ?? $_SESSION['usuario_id'] ?? null;

// Validación de permisos de rol (solo administradores pueden crear o modificar promociones)
$rol_id = intval($_SESSION['rol_id'] ?? 2);
$rol_nombre = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
$es_admin = ($rol_id === 1 || $rol_nombre === 'administrador');

if (!$es_admin) {
    echo json_encode(['status' => 'error', 'message' => 'Acceso denegado: solo los administradores pueden crear o editar promociones.']);
    exit;
}

// Asegurar columna variante_id en producto_promocion si no existe
$check_col = $conn->query("SHOW COLUMNS FROM producto_promocion LIKE 'variante_id'");
if ($check_col && $check_col->num_rows === 0) {
    $conn->query("ALTER TABLE producto_promocion ADD COLUMN variante_id INT(11) NULL DEFAULT NULL AFTER producto_id");
}

$id = !empty($data['id']) ? intval($data['id']) : 0;
$producto_id = intval($data['producto_id'] ?? 0);
$variante_id = !empty($data['variante_id']) ? intval($data['variante_id']) : null;
$nombre = trim($data['nombre'] ?? 'Descuento');
$tipo = ($data['tipo_promocion'] === 'MONTO_FIJO') ? 'MONTO_FIJO' : 'PORCENTAJE';
$valor = floatval($data['valor_descuento'] ?? 0);
$fecha_inicio = !empty($data['fecha_inicio']) ? $data['fecha_inicio'] . ' 00:00:00' : date('Y-m-d H:i:s');
$fecha_fin = !empty($data['fecha_fin']) ? $data['fecha_fin'] . ' 23:59:59' : null;

// Helper para obtener datos legibles del producto o variante
function obtenerDetalleProducto($conn, $prod_id, $var_id = null) {
    $prod_id = intval($prod_id);
    $var_id = intval($var_id);
    $sql = "SELECT p.nombre AS prod_nombre, p.sku AS prod_sku, p.precio_venta AS prod_precio,
                   vp.nombre_variante, vp.sku_variante, vp.precio_venta AS var_precio
            FROM productos p
            LEFT JOIN variantes_producto vp ON vp.id = $var_id
            WHERE p.id = $prod_id";
    $res = $conn->query($sql);
    if ($res && $row = $res->fetch_assoc()) {
        $nombre = $row['prod_nombre'];
        if (!empty($row['nombre_variante'])) {
            $nombre .= " ({$row['nombre_variante']})";
        }
        $sku = !empty($row['sku_variante']) ? $row['sku_variante'] : $row['prod_sku'];
        $precio = !empty($row['var_precio']) ? $row['var_precio'] : $row['prod_precio'];
        return [
            'nombre_completo' => $nombre,
            'sku' => $sku,
            'precio' => $precio
        ];
    }
    return [
        'nombre_completo' => "Producto #$prod_id",
        'sku' => 'S/N',
        'precio' => 0
    ];
}

if ($id > 0) {
    // Modo Edición: Obtener datos previos para registrar en auditoría
    $stmt_prev = $conn->prepare("
        SELECT pr.*, pp.producto_id, pp.variante_id 
        FROM promociones pr 
        LEFT JOIN producto_promocion pp ON pr.id = pp.promocion_id 
        WHERE pr.id = ?
    ");
    $stmt_prev->bind_param("i", $id);
    $stmt_prev->execute();
    $prev_data = $stmt_prev->get_result()->fetch_assoc();

    $stmt = $conn->prepare("UPDATE promociones SET nombre = ?, tipo_promocion = ?, valor_descuento = ?, fecha_inicio = ?, fecha_fin = ? WHERE id = ?");
    $stmt->bind_param("ssdssi", $nombre, $tipo, $valor, $fecha_inicio, $fecha_fin, $id);
    
    if ($stmt->execute()) {
        if ($variante_id) {
            $stmt_up_rel = $conn->prepare("UPDATE producto_promocion SET variante_id = ? WHERE promocion_id = ?");
            $stmt_up_rel->bind_param("ii", $variante_id, $id);
            $stmt_up_rel->execute();
        } else {
            $stmt_up_rel = $conn->prepare("UPDATE producto_promocion SET variante_id = NULL WHERE promocion_id = ?");
            $stmt_up_rel->bind_param("i", $id);
            $stmt_up_rel->execute();
        }

        // REGISTRAR CAMBIO EN AUDITORÍA
        if ($prev_data) {
            $detPrev = obtenerDetalleProducto($conn, $prev_data['producto_id'], $prev_data['variante_id']);
            $desc_prev = ($prev_data['tipo_promocion'] === 'PORCENTAJE') ? (intval($prev_data['valor_descuento']) . "%") : ("$" . number_format($prev_data['valor_descuento'], 2));
            $f_fin_prev = !empty($prev_data['fecha_fin']) ? date('d/m/Y', strtotime($prev_data['fecha_fin'])) : 'Sin límite';
            $f_ini_prev = !empty($prev_data['fecha_inicio']) ? date('d/m/Y', strtotime($prev_data['fecha_inicio'])) : 'Inmediato';

            $valor_ant = "Oferta: {$prev_data['nombre']} | Perfume: {$detPrev['nombre_completo']} | Descuento: {$desc_prev} | Vigencia: {$f_ini_prev} al {$f_fin_prev}";

            $prod_final_id = $producto_id ?: $prev_data['producto_id'];
            $var_final_id = ($variante_id !== null) ? $variante_id : $prev_data['variante_id'];
            $detNuevo = obtenerDetalleProducto($conn, $prod_final_id, $var_final_id);
            $desc_nuevo = ($tipo === 'PORCENTAJE') ? (intval($valor) . "%") : ("$" . number_format($valor, 2));
            $f_fin_nuevo = !empty($fecha_fin) ? date('d/m/Y', strtotime($fecha_fin)) : 'Sin límite';
            $f_ini_nuevo = date('d/m/Y', strtotime($fecha_inicio));

            $valor_nuevo = "Oferta: {$nombre} | Perfume: {$detNuevo['nombre_completo']} | Descuento: {$desc_nuevo} | Vigencia: {$f_ini_nuevo} al {$f_fin_nuevo}";

            $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('promociones', ?, 'Edición de Promoción', ?, ?, ?, NOW())");
            $stmtAud->bind_param("issi", $id, $valor_ant, $valor_nuevo, $usuario_id);
            $stmtAud->execute();
        }

        echo json_encode(['status' => 'success', 'message' => 'Descuento actualizado correctamente']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $stmt->error]);
    }
} else {
    // Modo Nuevo: Validación de campos básicos
    if ($producto_id <= 0 || $valor <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Selecciona un perfume y asigna un valor de descuento válido']);
        exit;
    }

    // REGLA DE NEGOCIO: Verificar si el perfume o variante ya tiene un descuento activo vigente
    if ($variante_id) {
        $sql_check = "SELECT pr.id, pr.nombre 
                      FROM promociones pr
                      INNER JOIN producto_promocion pp ON pr.id = pp.promocion_id
                      WHERE pp.producto_id = ? 
                        AND (pp.variante_id = ? OR pp.variante_id IS NULL)
                        AND pr.activo = 1 
                        AND (pr.fecha_fin IS NULL OR pr.fecha_fin >= NOW())
                      LIMIT 1";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("ii", $producto_id, $variante_id);
    } else {
        $sql_check = "SELECT pr.id, pr.nombre 
                      FROM promociones pr
                      INNER JOIN producto_promocion pp ON pr.id = pp.promocion_id
                      WHERE pp.producto_id = ? 
                        AND pp.variante_id IS NULL
                        AND pr.activo = 1 
                        AND (pr.fecha_fin IS NULL OR pr.fecha_fin >= NOW())
                      LIMIT 1";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bind_param("i", $producto_id);
    }
    $stmt_check->execute();
    $res_check = $stmt_check->get_result();

    if ($res_check && $res_check->num_rows > 0) {
        $promo_existente = $res_check->fetch_assoc();
        echo json_encode([
            'status' => 'error', 
            'message' => 'Esta fragancia o presentación ya tiene la promoción activa "' . $promo_existente['nombre'] . '". Para aplicar otra, edita la vigente o elimínala primero.'
        ]);
        exit;
    }

    // Insertar promoción
    $stmt = $conn->prepare("INSERT INTO promociones (nombre, tipo_promocion, valor_descuento, fecha_inicio, fecha_fin, activo) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->bind_param("ssdss", $nombre, $tipo, $valor, $fecha_inicio, $fecha_fin);
    
    if ($stmt->execute()) {
        $promo_id = $stmt->insert_id;
        if ($variante_id) {
            $stmt_rel = $conn->prepare("INSERT INTO producto_promocion (producto_id, variante_id, promocion_id) VALUES (?, ?, ?)");
            $stmt_rel->bind_param("iii", $producto_id, $variante_id, $promo_id);
        } else {
            $stmt_rel = $conn->prepare("INSERT INTO producto_promocion (producto_id, promocion_id) VALUES (?, ?)");
            $stmt_rel->bind_param("ii", $producto_id, $promo_id);
        }
        $stmt_rel->execute();

        // REGISTRAR MOVIMIENTO EN AUDITORÍA
        $detProd = obtenerDetalleProducto($conn, $producto_id, $variante_id);
        $desc_texto = ($tipo === 'PORCENTAJE') ? (intval($valor) . "%") : ("$" . number_format($valor, 2));
        $f_fin_texto = !empty($fecha_fin) ? date('d/m/Y', strtotime($fecha_fin)) : 'Sin límite';
        $f_ini_texto = date('d/m/Y', strtotime($fecha_inicio));

        $valor_nuevo = "Oferta: {$nombre} | Perfume: {$detProd['nombre_completo']} | Descuento: {$desc_texto} | Vigencia: {$f_ini_texto} al {$f_fin_texto} | Estado: ACTIVA";

        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('promociones', ?, 'Creación de Promoción', NULL, ?, ?, NOW())");
        $stmtAud->bind_param("isi", $promo_id, $valor_nuevo, $usuario_id);
        $stmtAud->execute();

        echo json_encode(['status' => 'success', 'message' => 'Descuento creado con éxito']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $stmt->error]);
    }
}
