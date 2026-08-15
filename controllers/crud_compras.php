<?php
session_start();

// 1. INCLUIR LA CONEXIÓN
require_once __DIR__ . '/../config/conexion.php';

// ============================================================================
// 1. ACCIÓN: OBTENER PRODUCTOS DEL PROVEEDOR SELECCIONADO (GET)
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

// ============================================================================
// 2. ACCIÓN: GUARDAR COMPRA COMPLETA (POST)
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'guardar_compra') {

    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    try {
        if (!$conn) {
            throw new Exception("No hay conexión con la base de datos.");
        }

        // ------------------------------------------------------------
        // RECIBIR DATOS DEL FORMULARIO
        // ------------------------------------------------------------
        $numero_orden = trim($_POST['numero_orden'] ?? '');
        $numero_factura_proveedor = !empty($_POST['numero_factura_proveedor']) ? trim($_POST['numero_factura_proveedor']) : null;
        $proveedor_id = intval($_POST['proveedor_id'] ?? 0);
        $usuario_id = intval($_SESSION['usuario_id'] ?? 1); // Si no hay sesión activa usa 1 por defecto
        $carrito_json = $_POST['carrito'] ?? '[]';

        $carrito = json_decode($carrito_json, true);

        // ------------------------------------------------------------
        // VALIDACIONES PREVIAS
        // ------------------------------------------------------------
        if (empty($numero_orden)) {
            throw new Exception("No se recibió el número de orden.");
        }

        if ($proveedor_id <= 0) {
            throw new Exception("Debes seleccionar un proveedor válido.");
        }

        if (empty($carrito) || !is_array($carrito)) {
            throw new Exception("El carrito de compra está vacío.");
        }

        // ------------------------------------------------------------
        // CALCULAR TOTAL Y VALIDAR ITEMS
        // ------------------------------------------------------------
        $total = 0;
        foreach ($carrito as $item) {
            $cantidad = intval($item['cantidad'] ?? 0);
            $precio_costo = floatval($item['precio_costo'] ?? 0);

            if ($cantidad <= 0) {
                throw new Exception("Hay un producto con cantidad inválida en el carrito.");
            }

            if ($precio_costo < 0) {
                throw new Exception("Hay un producto con precio de costo inválido.");
            }

            $total += ($cantidad * $precio_costo);
        }

        // ------------------------------------------------------------
        // TRANSACCIÓN: INSERTAR COMPRA Y DETALLES
        // ------------------------------------------------------------
        $conn->begin_transaction();

        // 1. Cabecera (compras)
        $sqlCompra = "INSERT INTO compras (numero_orden, numero_factura_proveedor, usuario_id, proveedor_id, status, total, fecha) 
                      VALUES (?, ?, ?, ?, 'PENDIENTE', ?, NOW())";

        $stmtCompra = $conn->prepare($sqlCompra);
        if (!$stmtCompra) {
            throw new Exception("Error preparando compra: " . $conn->error);
        }

        $stmtCompra->bind_param("ssiid", $numero_orden, $numero_factura_proveedor, $usuario_id, $proveedor_id, $total);

        if (!$stmtCompra->execute()) {
            throw new Exception("Error guardando la orden de compra: " . $stmtCompra->error);
        }

        $compra_id = $conn->insert_id;

        // 2. Detalle de compras (detalle_compras)
        $sqlDetalle = "INSERT INTO detalle_compras (compra_id, producto_id, cantidad, precio_costo) VALUES (?, ?, ?, ?)";
        $stmtDetalle = $conn->prepare($sqlDetalle);

        if (!$stmtDetalle) {
            throw new Exception("Error preparando el detalle de compra: " . $conn->error);
        }

        foreach ($carrito as $item) {
            $producto_id = intval($item['id'] ?? 0);
            $cantidad = intval($item['cantidad'] ?? 0);
            $precio_costo = floatval($item['precio_costo'] ?? 0);

            if ($producto_id <= 0) {
                throw new Exception("Se encontró un identificador de producto inválido.");
            }

            $stmtDetalle->bind_param("iiid", $compra_id, $producto_id, $cantidad, $precio_costo);

            if (!$stmtDetalle->execute()) {
                throw new Exception("Error insertando el producto ID $producto_id: " . $stmtDetalle->error);
            }
        }

        // Confirmar transacción
        $conn->commit();

        echo json_encode([
            "status" => "success",
            "message" => "Compra registrada correctamente.",
            "compra_id" => $compra_id,
            "numero_orden" => $numero_orden,
            "total" => $total
        ]);
        exit;

    } catch (Exception $e) {
        if ($conn) {
            $conn->rollback();
        }

        echo json_encode([
            "status" => "error",
            "message" => $e->getMessage()
        ]);
        exit;
    }
}
?>