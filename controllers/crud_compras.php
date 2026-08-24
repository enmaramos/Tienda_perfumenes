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

    $sql = "SELECT id, sku, nombre, precio_venta, stock_actual, imagen_url, activo 
            FROM productos 
            WHERE proveedor_id = ? 
            ORDER BY activo DESC, nombre ASC";

    $stmt = $conn->prepare($sql);
    $productos = [];

    if ($stmt) {
        $stmt->bind_param("i", $proveedor_id);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado && $resultado->num_rows > 0) {
            while ($row = $resultado->fetch_assoc()) {
                $productos[] = $row;
            }
        }
        $stmt->close();
    }

    echo json_encode($productos);
    exit;
}

// ============================================================================
// 1.1 ACCIÓN: OBTENER DETALLE DE UNA COMPRA PARA FINALIZARLA O VERLA (GET)
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['accion']) && $_GET['accion'] === 'obtener_detalle_compra') {

    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    $compra_id = isset($_GET['compra_id']) ? intval($_GET['compra_id']) : 0;

    if ($compra_id <= 0 || !$conn) {
        echo json_encode(["status" => "error", "message" => "ID de compra inválido."]);
        exit;
    }

    // Cabecera de compra con proveedor y todas las fechas
    $sqlCabecera = "
        SELECT 
            c.id, 
            c.numero_orden, 
            c.numero_factura_proveedor, 
            c.status, 
            c.total, 
            c.notas,
            c.fecha,
            c.fecha_entrega,
            c.fecha_cancelacion,
            COALESCE(pr.nombre, 'Sin Proveedor') AS nombre_proveedor
        FROM compras c
        LEFT JOIN proveedores pr ON c.proveedor_id = pr.id
        WHERE c.id = ? 
        LIMIT 1
    ";
    
    $stmtC = $conn->prepare($sqlCabecera);
    $stmtC->bind_param("i", $compra_id);
    $stmtC->execute();
    $compra = $stmtC->get_result()->fetch_assoc();
    $stmtC->close();

    if (!$compra) {
        echo json_encode(["status" => "error", "message" => "Compra no encontrada."]);
        exit;
    }

    // Productos del detalle
    $sqlD = "SELECT dc.id, dc.producto_id, dc.cantidad, dc.precio_costo, p.nombre, p.sku, p.stock_actual, p.imagen_url
             FROM detalle_compras dc
             INNER JOIN productos p ON dc.producto_id = p.id
             WHERE dc.compra_id = ?";
    $stmtD = $conn->prepare($sqlD);
    $stmtD->bind_param("i", $compra_id);
    $stmtD->execute();
    $resD = $stmtD->get_result();

    $items = [];
    while ($row = $resD->fetch_assoc()) {
        $items[] = $row;
    }
    $stmtD->close();

    echo json_encode([
        "status" => "success",
        "compra" => $compra,
        "items" => $items
    ]);
    exit;
}

// ============================================================================
// 2. ACCIÓN: GUARDAR COMPRA (ESTADO PENDIENTE + AUDITORÍA DE SOLICITUD)
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'guardar_compra') {

    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    try {
        if (!$conn) {
            throw new Exception("No hay conexión con la base de datos.");
        }

        $numero_orden = trim($_POST['numero_orden'] ?? '');
        $numero_factura_proveedor = !empty($_POST['numero_factura_proveedor']) ? trim($_POST['numero_factura_proveedor']) : null;
        $proveedor_id = intval($_POST['proveedor_id'] ?? 0);
        $usuario_id = intval($_SESSION['usuario_id'] ?? 1);
        $carrito_json = $_POST['carrito'] ?? '[]';

        $carrito = json_decode($carrito_json, true);

        if (empty($numero_orden)) {
            throw new Exception("No se recibió el número de orden.");
        }

        if ($proveedor_id <= 0) {
            throw new Exception("Debes seleccionar un proveedor válido.");
        }

        if (empty($carrito) || !is_array($carrito)) {
            throw new Exception("El carrito de compra está vacío.");
        }

        // Calcular total
        $total = 0;
        foreach ($carrito as $item) {
            $cantidad = intval($item['cantidad'] ?? 0);
            $precio_costo = floatval($item['precio_costo'] ?? 0);

            if ($cantidad <= 0 || $precio_costo < 0) {
                throw new Exception("Hay datos inválidos en los productos.");
            }
            $total += ($cantidad * $precio_costo);
        }

        $conn->begin_transaction();

        // 1. Insertar Cabecera de Compra
        $sqlCompra = "INSERT INTO compras (numero_orden, numero_factura_proveedor, usuario_id, proveedor_id, status, total, fecha) 
                      VALUES (?, ?, ?, ?, 'PENDIENTE', ?, NOW())";

        $stmtCompra = $conn->prepare($sqlCompra);
        if (!$stmtCompra) {
            throw new Exception("Error preparando compra: " . $conn->error);
        }

        $stmtCompra->bind_param("ssiid", $numero_orden, $numero_factura_proveedor, $usuario_id, $proveedor_id, $total);
        if (!$stmtCompra->execute()) {
            throw new Exception("Error guardando orden: " . $stmtCompra->error);
        }

        $compra_id = $conn->insert_id;

        // 2. Detalle y Auditoría
        $sqlDetalle = "INSERT INTO detalle_compras (compra_id, producto_id, cantidad, precio_costo) VALUES (?, ?, ?, ?)";
        $stmtDetalle = $conn->prepare($sqlDetalle);

        $sqlGetStock = "SELECT stock_actual, nombre FROM productos WHERE id = ? LIMIT 1";
        $stmtGetStock = $conn->prepare($sqlGetStock);

        $sqlAuditoria = "INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) 
                         VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmtAuditoria = $conn->prepare($sqlAuditoria);

        foreach ($carrito as $item) {
            $producto_id = intval($item['id'] ?? 0);
            $cantidad = intval($item['cantidad'] ?? 0);
            $precio_costo = floatval($item['precio_costo'] ?? 0);

            $stmtDetalle->bind_param("iiid", $compra_id, $producto_id, $cantidad, $precio_costo);
            $stmtDetalle->execute();

            // Auditoría por producto
            $stmtGetStock->bind_param("i", $producto_id);
            $stmtGetStock->execute();
            $prodData = $stmtGetStock->get_result()->fetch_assoc();
            $stockActual = $prodData ? intval($prodData['stock_actual']) : 0;

            $tablaProd = "productos";
            $campoMod = "Solicitud de compra (#$numero_orden)";
            $strAnt = (string)$stockActual;
            $strNvo = "Nueva orden (+$cantidad)";

            $stmtAuditoria->bind_param("sisssi", $tablaProd, $producto_id, $campoMod, $strAnt, $strNvo, $usuario_id);
            $stmtAuditoria->execute();
        }

        $conn->commit();

        echo json_encode([
            "status" => "success",
            "message" => "Orden de compra registrada en estado PENDIENTE.",
            "compra_id" => $compra_id,
            "numero_orden" => $numero_orden,
            "total" => $total
        ]);
        exit;

    } catch (Exception $e) {
        if ($conn) $conn->rollback();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        exit;
    }
}

// ============================================================================
// 3. ACCIÓN: CAMBIAR ESTADO DE LA ORDEN (FINALIZAR / CANCELAR)
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'cambiar_estado_orden') {

    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    try {
        if (!$conn) throw new Exception("No hay conexión con la base de datos.");

        $compra_id    = intval($_POST['compra_id'] ?? 0);
        $nuevo_estado = trim($_POST['nuevo_estado'] ?? '');
        $nota_usuario = trim($_POST['motivo_nota'] ?? '');
        $factura_prov = trim($_POST['numero_factura_proveedor'] ?? '');
        $items_json   = $_POST['items_recibidos'] ?? '[]';
        $usuario_id   = intval($_SESSION['usuario_id'] ?? 1);

        if ($compra_id <= 0) throw new Exception("Identificador de compra no válido.");
        if (!in_array($nuevo_estado, ['RECIBIDO', 'CANCELADO'])) throw new Exception("Estado no válido.");

        // Obtener estado actual y datos de la orden
        $stmtCheck = $conn->prepare("SELECT numero_orden, numero_factura_proveedor, status, total FROM compras WHERE id = ? LIMIT 1");
        $stmtCheck->bind_param("i", $compra_id);
        $stmtCheck->execute();
        $resCompra = $stmtCheck->get_result();

        if (!$resCompra || $resCompra->num_rows === 0) {
            throw new Exception("Orden de compra no encontrada.");
        }
        
        $compraData   = $resCompra->fetch_assoc();
        $estadoActual = $compraData['status'];
        $numeroOrden  = $compraData['numero_orden'];
        $stmtCheck->close();

        if (in_array($estadoActual, ['RECIBIDO', 'CANCELADO'])) {
            throw new Exception("Esta orden ya se encuentra en estado $estadoActual.");
        }

        $conn->begin_transaction();

        // Sentencia para auditoría
        $sqlAuditoria = "INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) 
                         VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmtAuditoria = $conn->prepare($sqlAuditoria);

        // ====================================================================
        // CASO 1: FINALIZAR COMPRA (RECIBIDO -> AUMENTA STOCK REAL Y AUDITA)
        // ====================================================================
        if ($nuevo_estado === 'RECIBIDO') {

            if (empty($factura_prov)) {
                throw new Exception("El número de factura del proveedor es obligatorio.");
            }

            $itemsRecibidos = json_decode($items_json, true);
            if (empty($itemsRecibidos) || !is_array($itemsRecibidos)) {
                throw new Exception("No se enviaron los productos recibidos.");
            }

            // Preparar sentencias
            $stmtSumarStock = $conn->prepare("UPDATE productos SET stock_actual = stock_actual + ? WHERE id = ?");
            $stmtMovimiento = $conn->prepare("INSERT INTO movimientos_productos (producto_id, usuario_id, tipo_movimiento, cantidad_cambio, notas, fecha) VALUES (?, ?, 'COMPRA', ?, ?, NOW())");
            $stmtGetStock   = $conn->prepare("SELECT stock_actual, nombre FROM productos WHERE id = ? LIMIT 1");
            $stmtUpdateDetalle = $conn->prepare("UPDATE detalle_compras SET cantidad = ? WHERE id = ? AND compra_id = ?");

            $nuevoTotalCalculado = 0;

            foreach ($itemsRecibidos as $it) {
                $detalle_id    = intval($it['detalle_id'] ?? 0);
                $prod_id       = intval($it['producto_id'] ?? 0);
                $cantRecibida  = intval($it['cantidad_recibida'] ?? 0);
                $precioCosto   = floatval($it['precio_costo'] ?? 0);

                if ($cantRecibida < 0) {
                    throw new Exception("La cantidad recibida no puede ser negativa.");
                }

                // Actualizar detalle de compra con la cantidad efectivamente recibida
                $stmtUpdateDetalle->bind_param("iii", $cantRecibida, $detalle_id, $compra_id);
                $stmtUpdateDetalle->execute();

                $nuevoTotalCalculado += ($cantRecibida * $precioCosto);

                if ($cantRecibida > 0) {
                    // Consultar stock antes de sumar
                    $stmtGetStock->bind_param("i", $prod_id);
                    $stmtGetStock->execute();
                    $prodInfo = $stmtGetStock->get_result()->fetch_assoc();
                    $stockAnt = intval($prodInfo['stock_actual'] ?? 0);
                    $stockNvo = $stockAnt + $cantRecibida;

                    // Sumar stock
                    $stmtSumarStock->bind_param("ii", $cantRecibida, $prod_id);
                    $stmtSumarStock->execute();

                    // Movimiento Kardex
                    $notaKardex = "Entrada por compra orden: $numeroOrden (Fac: $factura_prov)" . (!empty($nota_usuario) ? " | $nota_usuario" : "");
                    $stmtMovimiento->bind_param("iiis", $prod_id, $usuario_id, $cantRecibida, $notaKardex);
                    $stmtMovimiento->execute();

                    // Auditoría del producto recibido
                    $tablaProductos  = "productos";
                    $campoModificado = "Recepción de compra (#$numeroOrden)";
                    $strAnt = (string)$stockAnt;
                    $strNvo = (string)$stockNvo;

                    $stmtAuditoria->bind_param("sisssi", $tablaProductos, $prod_id, $campoModificado, $strAnt, $strNvo, $usuario_id);
                    $stmtAuditoria->execute();
                }
            }

            // Actualizar Cabecera de compra con Factura, Notas, Total ajustado y Fecha de entrega
            $stmtUpdateCompra = $conn->prepare("UPDATE compras SET status = 'RECIBIDO', numero_factura_proveedor = ?, notas = ?, total = ?, fecha_entrega = NOW() WHERE id = ?");
            $stmtUpdateCompra->bind_param("ssdi", $factura_prov, $nota_usuario, $nuevoTotalCalculado, $compra_id);
            $stmtUpdateCompra->execute();

            // Auditoría del cambio de estado de la compra (CAMPO: Estado)
            $tablaCompras    = "compras";
            $campoModificado = "Estado";
            $valorAnterior   = $estadoActual;
            $valorNuevo      = "RECIBIDO (Fac: $factura_prov)" . (!empty($nota_usuario) ? " | Notas: $nota_usuario" : "");

            $stmtAuditoria->bind_param("sisssi", $tablaCompras, $compra_id, $campoModificado, $valorAnterior, $valorNuevo, $usuario_id);
            $stmtAuditoria->execute();

        // ====================================================================
        // CASO 2: CANCELAR COMPRA (CANCELADO -> REGISTRA MOTIVO OBLIGATORIO)
        // ====================================================================
        } elseif ($nuevo_estado === 'CANCELADO') {

            if (empty($nota_usuario)) {
                throw new Exception("El motivo de cancelación es obligatorio.");
            }

            $stmtUpdate = $conn->prepare("UPDATE compras SET status = 'CANCELADO', notas = ?, fecha_cancelacion = NOW() WHERE id = ?");
            $stmtUpdate->bind_param("si", $nota_usuario, $compra_id);
            $stmtUpdate->execute();

            // Auditoría de cancelación (CAMPO: Estado)
            $tablaCompras    = "compras";
            $campoModificado = "Estado";
            $valorAnterior   = $estadoActual;
            $valorNuevo      = "CANCELADO (Orden #$numeroOrden) | Motivo: $nota_usuario";

            $stmtAuditoria->bind_param("sisssi", $tablaCompras, $compra_id, $campoModificado, $valorAnterior, $valorNuevo, $usuario_id);
            $stmtAuditoria->execute();
        }

        $conn->commit();

        $msg = $nuevo_estado === 'RECIBIDO'
            ? "La orden #$numeroOrden fue finalizada correctamente y el stock ingresó al inventario."
            : "La orden #$numeroOrden fue cancelada exitosamente.";

        echo json_encode([
            "status"  => "success",
            "message" => $msg
        ]);
        exit;

    } catch (Exception $e) {
        if ($conn) $conn->rollback();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        exit;
    }
}
?>