<?php
header('Content-Type: application/json');
include '../config/conexion.php'; 

$accion = $_POST['accion'] ?? '';
$seccion = $_POST['seccion'] ?? '';

// Definimos qué columna afectar según la sección seleccionada
$columna_bd = ($seccion === 'nuevo') ? 'destacado_nuevo' : 'destacado_bestseller';

if ($accion === 'toggle') {
    $id = intval($_POST['id'] ?? 0);
    $estado = intval($_POST['estado'] ?? 0);

    // Consultamos el modo actual de best sellers
    $res_cfg = $conn->query("SELECT modo_bestsellers FROM configuracion_web WHERE id = 1");
    $modo = ($res_cfg && $res_cfg->num_rows > 0) ? $res_cfg->fetch_assoc()['modo_bestsellers'] : 'manual';

    if ($seccion === 'bestseller' && $modo === 'automatico') {
        // En automático: Si se apaga (estado = 0), se marca ocultar_bestseller_auto = 1
        $ocultar = ($estado === 1) ? 0 : 1;
        $stmt = $conn->prepare("UPDATE productos SET ocultar_bestseller_auto = ? WHERE id = ?");
        $stmt->bind_param("ii", $ocultar, $id);
    } else {
        // Modo normal / manual
        $stmt = $conn->prepare("UPDATE productos SET {$columna_bd} = ? WHERE id = ?");
        $stmt->bind_param("ii", $estado, $id);
    }

    $success = $stmt->execute();
    echo json_encode(['success' => $success]);
    exit;
}

if ($accion === 'quitar') {
    $id = intval($_POST['id'] ?? 0);

    $stmt = $conn->prepare("UPDATE productos SET {$columna_bd} = 0 WHERE id = ?");
    $stmt->bind_param("i", $id);
    $success = $stmt->execute();

    echo json_encode(['success' => $success]);
    exit;
}

if ($accion === 'agregar_masivo') {
    $ids = json_decode($_POST['ids'] ?? '[]', true);

    if (!empty($ids) && is_array($ids)) {
        $ids_clean = array_map('intval', $ids);
        $ids_string = implode(',', $ids_clean);

        $sql = "UPDATE productos SET {$columna_bd} = 1 WHERE id IN ({$ids_string})";
        $success = $conn->query($sql);

        echo json_encode(['success' => $success]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No hay IDs seleccionados']);
    }
    exit;
}

if ($accion === 'sincronizar_masivo') {
    $marcados = json_decode($_POST['ids_marcados'] ?? '[]', true);
    $desmarcados = json_decode($_POST['ids_desmarcados'] ?? '[]', true);

    // 1. Poner en 1 los marcados
    if (!empty($marcados) && is_array($marcados)) {
        $ids_m = implode(',', array_map('intval', $marcados));
        $conn->query("UPDATE productos SET {$columna_bd} = 1 WHERE id IN ({$ids_m})");
    }

    // 2. Poner en 0 los desmarcados
    if (!empty($desmarcados) && is_array($desmarcados)) {
        $ids_d = implode(',', array_map('intval', $desmarcados));
        $conn->query("UPDATE productos SET {$columna_bd} = 0 WHERE id IN ({$ids_d})");
    }

    echo json_encode(['success' => true]);
    exit;
}

if ($accion === 'cambiar_modo_bestseller') {
    $modo = (isset($_POST['modo']) && $_POST['modo'] === 'automatico') ? 'automatico' : 'manual';
    
    $stmt = $conn->prepare("INSERT INTO configuracion_web (id, modo_bestsellers, minimo_ventas_bestseller) 
                            VALUES (1, ?, 3) 
                            ON DUPLICATE KEY UPDATE modo_bestsellers = ?");
    $stmt->bind_param("ss", $modo, $modo);
    $success = $stmt->execute();
    
    echo json_encode(['success' => $success]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Acción no válida']);