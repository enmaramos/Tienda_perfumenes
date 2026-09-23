<?php
header('Content-Type: application/json');
include '../config/conexion.php';

// Leer JSON enviado por Fetch
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'No se recibieron datos en el servidor']);
    exit;
}

$id = !empty($data['id']) ? intval($data['id']) : 0;
$producto_id = intval($data['producto_id'] ?? 0);
$nombre = trim($data['nombre'] ?? 'Descuento');
$tipo = ($data['tipo_promocion'] === 'MONTO_FIJO') ? 'MONTO_FIJO' : 'PORCENTAJE';
$valor = floatval($data['valor_descuento'] ?? 0);
$fecha_inicio = !empty($data['fecha_inicio']) ? $data['fecha_inicio'] . ' 00:00:00' : date('Y-m-d H:i:s');
$fecha_fin = !empty($data['fecha_fin']) ? $data['fecha_fin'] . ' 23:59:59' : null;

if ($id > 0) {
    // Modo Edición: Actualiza la promoción existente
    $stmt = $conn->prepare("UPDATE promociones SET nombre = ?, tipo_promocion = ?, valor_descuento = ?, fecha_inicio = ?, fecha_fin = ? WHERE id = ?");
    $stmt->bind_param("ssdssi", $nombre, $tipo, $valor, $fecha_inicio, $fecha_fin, $id);
    if ($stmt->execute()) {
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

    // REGLA DE NEGOCIO: Verificar si el perfume ya tiene un descuento activo vigente
    $sql_check = "SELECT pr.id, pr.nombre 
                  FROM promociones pr
                  INNER JOIN producto_promocion pp ON pr.id = pp.promocion_id
                  WHERE pp.producto_id = ? 
                    AND pr.activo = 1 
                    AND (pr.fecha_fin IS NULL OR pr.fecha_fin >= NOW())
                  LIMIT 1";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("i", $producto_id);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result();

    if ($res_check && $res_check->num_rows > 0) {
        $promo_existente = $res_check->fetch_assoc();
        echo json_encode([
            'status' => 'error', 
            'message' => 'Esta fragancia ya tiene la promoción activa "' . $promo_existente['nombre'] . '". Para aplicar otra, edita la vigente o elimínala primero.'
        ]);
        exit;
    }

    // Insertar promoción
    $stmt = $conn->prepare("INSERT INTO promociones (nombre, tipo_promocion, valor_descuento, fecha_inicio, fecha_fin, activo) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->bind_param("ssdss", $nombre, $tipo, $valor, $fecha_inicio, $fecha_fin);
    
    if ($stmt->execute()) {
        $promo_id = $stmt->insert_id;
        $stmt_rel = $conn->prepare("INSERT INTO producto_promocion (producto_id, promocion_id) VALUES (?, ?)");
        $stmt_rel->bind_param("ii", $producto_id, $promo_id);
        $stmt_rel->execute();
        echo json_encode(['status' => 'success', 'message' => 'Descuento creado con éxito']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $stmt->error]);
    }
}