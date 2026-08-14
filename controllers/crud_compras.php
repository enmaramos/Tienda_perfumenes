<?php
session_start();

// 1. INCLUIR LA CONEXIÓN
require_once __DIR__ . '/../config/conexion.php';

// ============================================================================
// ACCIÓN: OBTENER PRODUCTOS DEL PROVEEDOR SELECCIONADO (GET)
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['accion']) && $_GET['accion'] === 'obtener_productos_proveedor') {
    
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    $proveedor_id = isset($_GET['proveedor_id']) ? intval($_GET['proveedor_id']) : 0;

    if ($proveedor_id <= 0 || !$conn) {
        echo json_encode([]);
        exit;
    }

    // Ordena primero los activos (1) y al final los inactivos (0)
    $sql = "SELECT id, sku, nombre, precio_venta, stock_actual, imagen_url, activo 
            FROM productos 
            WHERE proveedor_id = $proveedor_id 
            ORDER BY activo DESC, nombre ASC";

    $resultado = $conn->query($sql);
    $productos = [];

    if ($resultado && $resultado->num_rows > 0) {
        while ($row = $resultado->fetch_assoc()) {
            $productos[] = $row;
        }
    }

    echo json_encode($productos);
    exit;
}