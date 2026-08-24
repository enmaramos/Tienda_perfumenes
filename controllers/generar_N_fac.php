<?php
// controllers/generar_N_fac.php
session_start();

// Incluimos la conexión
require_once __DIR__ . '/../config/conexion.php'; 

/**
 * Función que busca el último número del AÑO ACTUAL y calcula el siguiente para COMPRAS
 */
function obtenerSiguienteNumeroFactura() {
    global $conn;

    if (!$conn) {
        return "FAC-COM-" . date("Y") . "-0001";
    }

    $anio_actual = date("Y");
    $prefix = "FAC-COM-" . $anio_actual . "-";

    // Búsqueda del correlativo más alto creado en este año
    $sql = "SELECT numero_orden 
            FROM compras 
            WHERE YEAR(fecha) = '$anio_actual' AND numero_orden LIKE '$prefix%' 
            ORDER BY id DESC LIMIT 1";

    $resultado = $conn->query($sql);

    if ($resultado && $resultado->num_rows > 0) {
        $row = $resultado->fetch_assoc();
        $ultimo_numero = intval(substr($row['numero_orden'], -4));
        $siguiente_numero = $ultimo_numero + 1;
    } else {
        $siguiente_numero = 1;
    }

    return $prefix . str_pad($siguiente_numero, 4, "0", STR_PAD_LEFT);
}

/**
 * Función que busca el último número del AÑO ACTUAL y calcula el siguiente para VENTAS (FAC-VEN)
 */
function obtenerSiguienteNumeroVenta() {
    global $conn;

    if (!$conn) {
        return "FAC-VEN-" . date("Y") . "-0001";
    }

    $anio_actual = date("Y");
    $prefix = "FAC-VEN-" . $anio_actual . "-";

    // Búsqueda del correlativo de venta más alto creado en este año
    $sql = "SELECT numero_factura 
            FROM ventas 
            WHERE YEAR(fecha) = '$anio_actual' AND numero_factura LIKE '$prefix%' 
            ORDER BY id DESC LIMIT 1";

    $resultado = $conn->query($sql);

    if ($resultado && $resultado->num_rows > 0) {
        $row = $resultado->fetch_assoc();
        $ultimo_numero = intval(substr($row['numero_factura'], -4));
        $siguiente_numero = $ultimo_numero + 1;
    } else {
        $siguiente_numero = 1;
    }

    return $prefix . str_pad($siguiente_numero, 4, "0", STR_PAD_LEFT);
}

// ============================================================================
// 1. PETICIÓN GET: Obtener el código de factura de COMPRAS (Modal Compras)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['accion']) && $_GET['accion'] === 'obtener_codigo') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    $codigo_siguiente = obtenerSiguienteNumeroFactura();
    echo json_encode(['status' => 'success', 'codigo' => $codigo_siguiente]);
    exit;
}

// ============================================================================
// 1.1 PETICIÓN GET: Obtener el código de factura de VENTAS (POS / Facturación)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['accion']) && $_GET['accion'] === 'obtener_codigo_venta') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    $codigo_venta = obtenerSiguienteNumeroVenta();
    echo json_encode(['status' => 'success', 'codigo' => $codigo_venta]);
    exit;
}

// ============================================================================
// 2. PETICIÓN POST: Guardar la nueva compra en la Base de Datos
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar_compra') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    try {
        // Generar número correlativo definitivo
        $numero_orden = obtenerSiguienteNumeroFactura();

        // Datos del formulario
        $numero_factura = !empty($_POST['numero_factura_proveedor']) ? trim($_POST['numero_factura_proveedor']) : NULL;
        $usuario_id     = $_SESSION['usuario_id'] ?? 1;
        $proveedor_id   = intval($_POST['proveedor_id']);
        $total          = floatval($_POST['total']);

        // Insertar cabecera de compra
        $stmtInsert = $conn->prepare("
            INSERT INTO compras (numero_orden, numero_factura_proveedor, usuario_id, proveedor_id, status, total, fecha) 
            VALUES (?, ?, ?, ?, 'PENDIENTE', ?, NOW())
        ");

        $stmtInsert->bind_param("ssiid", $numero_orden, $numero_factura, $usuario_id, $proveedor_id, $total);

        if ($stmtInsert->execute()) {
            echo json_encode([
                "status" => "success",
                "message" => "Compra registrada correctamente",
                "compra_id" => $conn->insert_id,
                "numero_orden" => $numero_orden
            ]);
        } else {
            echo json_encode([
                "status" => "error",
                "message" => "Error en la BD: " . $conn->error
            ]);
        }
        exit;

    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        exit;
    }
}
?>