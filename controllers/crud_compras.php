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

    $sql = "SELECT p.id, p.sku, p.nombre, p.precio_venta, p.stock_actual, p.stock_minimo, p.stock_maximo, p.imagen_url, p.activo,
            COALESCE(
                p.precio_compra,
                (SELECT dc.precio_costo FROM detalle_compras dc INNER JOIN compras c ON dc.compra_id = c.id WHERE dc.producto_id = p.id AND c.status = 'RECIBIDO' ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
                0.00
            ) AS ultimo_costo
            FROM productos p 
            WHERE p.proveedor_id = ? 
            ORDER BY p.activo DESC, p.nombre ASC";

    $stmt = $conn->prepare($sql);
    $productos = [];

    if ($stmt) {
        $stmt->bind_param("i", $proveedor_id);
        $stmt->execute();
        $resultado = $stmt->get_result();

        $stmtVar = $conn->prepare("
            SELECT vp.id, vp.producto_id, vp.nombre_variante, vp.color, vp.medida, vp.sku_variante, vp.precio_venta, vp.stock_actual, vp.stock_minimo, vp.stock_maximo, vp.imagen_url, vp.activo,
            COALESCE(
                vp.precio_compra,
                (SELECT dc.precio_costo FROM detalle_compras dc INNER JOIN compras c ON dc.compra_id = c.id WHERE dc.variante_id = vp.id AND c.status = 'RECIBIDO' ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
                0.00
            ) AS ultimo_costo
            FROM variantes_producto vp 
            WHERE vp.producto_id = ? 
            ORDER BY vp.activo DESC, vp.id ASC
        ");

        if ($resultado && $resultado->num_rows > 0) {
            while ($row = $resultado->fetch_assoc()) {
                $variantes = [];
                if ($stmtVar) {
                    $prodId = intval($row['id']);
                    $stmtVar->bind_param("i", $prodId);
                    $stmtVar->execute();
                    $resVar = $stmtVar->get_result();
                    while ($v = $resVar->fetch_assoc()) {
                        $variantes[] = $v;
                    }
                }
                $row['variantes'] = $variantes;
                $productos[] = $row;
            }
        }
        if ($stmtVar) $stmtVar->close();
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
            c.proveedor_id,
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

    // Productos del detalle (incluyendo soporte de variantes)
    $sqlD = "SELECT 
                dc.id, 
                dc.producto_id, 
                dc.variante_id,
                dc.cantidad, 
                dc.precio_costo, 
                p.nombre AS producto_nombre,
                vp.nombre_variante,
                vp.medida,
                vp.color,
                CASE 
                    WHEN dc.variante_id IS NOT NULL AND vp.id IS NOT NULL 
                    THEN vp.nombre_variante
                    ELSE p.nombre 
                END AS nombre,
                COALESCE(NULLIF(vp.sku_variante, ''), p.sku) AS sku,
                CASE 
                    WHEN dc.variante_id IS NOT NULL AND vp.id IS NOT NULL THEN vp.stock_actual 
                    ELSE p.stock_actual 
                END AS stock_actual,
                COALESCE(NULLIF(vp.imagen_url, ''), p.imagen_url) AS imagen_url
             FROM detalle_compras dc
             INNER JOIN productos p ON dc.producto_id = p.id
             LEFT JOIN variantes_producto vp ON dc.variante_id = vp.id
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

        // 2. Detalle y Auditoría (con soporte para variantes)
        $sqlDetalle = "INSERT INTO detalle_compras (compra_id, producto_id, variante_id, cantidad, precio_costo) VALUES (?, ?, ?, ?, ?)";
        $stmtDetalle = $conn->prepare($sqlDetalle);

        $sqlGetStockProd = "SELECT stock_actual, nombre FROM productos WHERE id = ? LIMIT 1";
        $stmtGetStockProd = $conn->prepare($sqlGetStockProd);

        $sqlGetStockVar = "SELECT stock_actual, nombre_variante FROM variantes_producto WHERE id = ? LIMIT 1";
        $stmtGetStockVar = $conn->prepare($sqlGetStockVar);

        $sqlAuditoria = "INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) 
                         VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmtAuditoria = $conn->prepare($sqlAuditoria);

        foreach ($carrito as $item) {
            $producto_id = intval($item['id'] ?? 0);
            $variante_id = !empty($item['variante_id']) ? intval($item['variante_id']) : null;
            $cantidad = intval($item['cantidad'] ?? 0);
            $precio_costo = floatval($item['precio_costo'] ?? 0);

            $stmtDetalle->bind_param("iiiid", $compra_id, $producto_id, $variante_id, $cantidad, $precio_costo);
            $stmtDetalle->execute();

            if ($variante_id && $variante_id > 0) {
                $stmtGetStockVar->bind_param("i", $variante_id);
                $stmtGetStockVar->execute();
                $varData = $stmtGetStockVar->get_result()->fetch_assoc();
                $stockActual = $varData ? intval($varData['stock_actual']) : 0;

                $tablaAudit = "variantes_producto";
                $campoMod = "Solicitud de compra (#$numero_orden)";
                $strAnt = "Stock: $stockActual";
                $strNvo = "Nueva orden (+$cantidad)";

                $stmtAuditoria->bind_param("sisssi", $tablaAudit, $variante_id, $campoMod, $strAnt, $strNvo, $usuario_id);
                $stmtAuditoria->execute();
            } else {
                // Auditoría por producto base
                $stmtGetStockProd->bind_param("i", $producto_id);
                $stmtGetStockProd->execute();
                $prodData = $stmtGetStockProd->get_result()->fetch_assoc();
                $stockActual = $prodData ? intval($prodData['stock_actual']) : 0;

                $tablaProd = "productos";
                $campoMod = "Solicitud de compra (#$numero_orden)";
                $strAnt = "Stock: $stockActual";
                $strNvo = "Nueva orden (+$cantidad)";

                $stmtAuditoria->bind_param("sisssi", $tablaProd, $producto_id, $campoMod, $strAnt, $strNvo, $usuario_id);
                $stmtAuditoria->execute();
            }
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

        // Obtener estado actual y datos de la orden (incluyendo proveedor para verificar si es interno)
        $stmtCheck = $conn->prepare("SELECT c.numero_orden, c.numero_factura_proveedor, c.status, c.total, c.proveedor_id, pr.nombre AS proveedor_nombre 
                                      FROM compras c 
                                      LEFT JOIN proveedores pr ON c.proveedor_id = pr.id 
                                      WHERE c.id = ? LIMIT 1");
        $stmtCheck->bind_param("i", $compra_id);
        $stmtCheck->execute();
        $resCompra = $stmtCheck->get_result();

        if (!$resCompra || $resCompra->num_rows === 0) {
            throw new Exception("Orden de compra no encontrada.");
        }
        
        $compraData   = $resCompra->fetch_assoc();
        $estadoActual = $compraData['status'];
        $numeroOrden  = $compraData['numero_orden'];
        $provId       = intval($compraData['proveedor_id'] ?? 0);
        $provNombre   = strtolower(trim($compraData['proveedor_nombre'] ?? ''));
        $esProveedorInterno = ($provId === 1 || (strpos($provNombre, 'garag') !== false && strpos($provNombre, 'interno') !== false));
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

            // Solo es obligatorio el número de factura/voucher si NO es el proveedor interno (ID 1 o Garagón Interno)
            if (!$esProveedorInterno && empty($factura_prov)) {
                throw new Exception("El número de factura del proveedor es obligatorio.");
            }

            $factura_guardar = !empty($factura_prov) ? $factura_prov : null;

            $itemsRecibidos = json_decode($items_json, true);
            if (empty($itemsRecibidos) || !is_array($itemsRecibidos)) {
                throw new Exception("No se enviaron los productos recibidos.");
            }

            // Preparar sentencias (stocks independientes para producto base y variantes)
            $stmtSumarStockProd = $conn->prepare("UPDATE productos SET stock_actual = stock_actual + ? WHERE id = ?");
            $stmtSumarStockVar  = $conn->prepare("UPDATE variantes_producto SET stock_actual = stock_actual + ? WHERE id = ?");
            $stmtMovimiento     = $conn->prepare("INSERT INTO movimientos_productos (producto_id, usuario_id, tipo_movimiento, cantidad_cambio, notas, fecha) VALUES (?, ?, 'COMPRA', ?, ?, NOW())");
            $stmtGetStockProd   = $conn->prepare("SELECT stock_actual, nombre FROM productos WHERE id = ? LIMIT 1");
            $stmtGetStockVar    = $conn->prepare("SELECT stock_actual, nombre_variante FROM variantes_producto WHERE id = ? LIMIT 1");
            $stmtGetDetalleVar  = $conn->prepare("SELECT variante_id FROM detalle_compras WHERE id = ? AND compra_id = ? LIMIT 1");
            $stmtUpdateDetalle  = $conn->prepare("UPDATE detalle_compras SET cantidad = ? WHERE id = ? AND compra_id = ?");

            $nuevoTotalCalculado = 0;

            foreach ($itemsRecibidos as $it) {
                $detalle_id    = intval($it['detalle_id'] ?? 0);
                $prod_id       = intval($it['producto_id'] ?? 0);
                $variante_id   = !empty($it['variante_id']) ? intval($it['variante_id']) : 0;
                $cantRecibida  = intval($it['cantidad_recibida'] ?? 0);
                $precioCosto   = floatval($it['precio_costo'] ?? 0);

                if ($cantRecibida < 0) {
                    throw new Exception("La cantidad recibida no puede ser negativa.");
                }

                // Si no vino variante_id en el JSON, consultarlo desde detalle_compras por seguridad
                if ($variante_id <= 0 && $detalle_id > 0) {
                    $stmtGetDetalleVar->bind_param("ii", $detalle_id, $compra_id);
                    $stmtGetDetalleVar->execute();
                    $detRow = $stmtGetDetalleVar->get_result()->fetch_assoc();
                    if ($detRow && !empty($detRow['variante_id'])) {
                        $variante_id = intval($detRow['variante_id']);
                    }
                }

                // Actualizar detalle de compra con la cantidad efectivamente recibida
                $stmtUpdateDetalle->bind_param("iii", $cantRecibida, $detalle_id, $compra_id);
                $stmtUpdateDetalle->execute();

                $nuevoTotalCalculado += ($cantRecibida * $precioCosto);

                if ($cantRecibida > 0) {
                    if ($variante_id > 0) {
                        // Consultar stock actual de la variante antes de sumar
                        $stmtGetStockVar->bind_param("i", $variante_id);
                        $stmtGetStockVar->execute();
                        $varInfo = $stmtGetStockVar->get_result()->fetch_assoc();
                        $stockAnt = intval($varInfo['stock_actual'] ?? 0);
                        $stockNvo = $stockAnt + $cantRecibida;
                        $nomVar   = $varInfo['nombre_variante'] ?? "Variante #$variante_id";

                        // Sumar stock únicamente en variantes_producto
                        $stmtSumarStockVar->bind_param("ii", $cantRecibida, $variante_id);
                        $stmtSumarStockVar->execute();

                        // Actualizar último precio de compra en la variante si se recibió con costo válido
                        if ($precioCosto > 0) {
                            $stmtUpCostoVar = $conn->prepare("UPDATE variantes_producto SET precio_compra = ? WHERE id = ?");
                            if ($stmtUpCostoVar) {
                                $stmtUpCostoVar->bind_param("di", $precioCosto, $variante_id);
                                $stmtUpCostoVar->execute();
                                $stmtUpCostoVar->close();
                            }
                        }

                        // Movimiento Kardex
                        $facTexto = !empty($factura_guardar) ? "Fac: $factura_guardar" : ($esProveedorInterno ? "Surtido Interno" : "Sin Fac");
                        $notaKardex = "Entrada por compra orden: $numeroOrden (Variante: $nomVar | $facTexto)" . (!empty($nota_usuario) ? " | $nota_usuario" : "");
                        $stmtMovimiento->bind_param("iiis", $prod_id, $usuario_id, $cantRecibida, $notaKardex);
                        $stmtMovimiento->execute();

                        // Auditoría de la variante recibida
                        $tablaVariantes  = "variantes_producto";
                        $campoModificado = "Recepción de compra (#$numeroOrden)";
                        $strAnt = "Stock: $stockAnt";
                        $strNvo = "Stock: $stockNvo";

                        $stmtAuditoria->bind_param("sisssi", $tablaVariantes, $variante_id, $campoModificado, $strAnt, $strNvo, $usuario_id);
                        $stmtAuditoria->execute();
                    } else {
                        // Consultar stock antes de sumar (producto base)
                        $stmtGetStockProd->bind_param("i", $prod_id);
                        $stmtGetStockProd->execute();
                        $prodInfo = $stmtGetStockProd->get_result()->fetch_assoc();
                        $stockAnt = intval($prodInfo['stock_actual'] ?? 0);
                        $stockNvo = $stockAnt + $cantRecibida;

                        // Sumar stock únicamente en productos
                        $stmtSumarStockProd->bind_param("ii", $cantRecibida, $prod_id);
                        $stmtSumarStockProd->execute();

                        // Actualizar último precio de compra en el producto base si se recibió con costo válido
                        if ($precioCosto > 0) {
                            $stmtUpCostoProd = $conn->prepare("UPDATE productos SET precio_compra = ? WHERE id = ?");
                            if ($stmtUpCostoProd) {
                                $stmtUpCostoProd->bind_param("di", $precioCosto, $prod_id);
                                $stmtUpCostoProd->execute();
                                $stmtUpCostoProd->close();
                            }
                        }

                        // Movimiento Kardex
                        $facTexto = !empty($factura_guardar) ? "Fac: $factura_guardar" : ($esProveedorInterno ? "Surtido Interno" : "Sin Fac");
                        $notaKardex = "Entrada por compra orden: $numeroOrden ($facTexto)" . (!empty($nota_usuario) ? " | $nota_usuario" : "");
                        $stmtMovimiento->bind_param("iiis", $prod_id, $usuario_id, $cantRecibida, $notaKardex);
                        $stmtMovimiento->execute();

                        // Auditoría del producto recibido
                        $tablaProductos  = "productos";
                        $campoModificado = "Recepción de compra (#$numeroOrden)";
                        $strAnt = "Stock: $stockAnt";
                        $strNvo = "Stock: $stockNvo";

                        $stmtAuditoria->bind_param("sisssi", $tablaProductos, $prod_id, $campoModificado, $strAnt, $strNvo, $usuario_id);
                        $stmtAuditoria->execute();
                    }
                }
            }

            // Actualizar Cabecera de compra con Factura, Notas, Total ajustado y Fecha de entrega
            $stmtUpdateCompra = $conn->prepare("UPDATE compras SET status = 'RECIBIDO', numero_factura_proveedor = ?, notas = ?, total = ?, fecha_entrega = NOW() WHERE id = ?");
            $stmtUpdateCompra->bind_param("ssdi", $factura_guardar, $nota_usuario, $nuevoTotalCalculado, $compra_id);
            $stmtUpdateCompra->execute();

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

            // Auditoría de cancelación
            $tablaCompras    = "compras";
            $campoModificado = "Solicitud de compra cancelada";
            $valorAnterior   = "";
            $valorNuevo      = "CANCELADO | Motivo: $nota_usuario";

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

// ============================================================================
// 4. ACCIÓN: EXPORTAR COMPRAS A EXCEL (CSV UTF-8 - FILAS SEPARADAS POR PRODUCTO)
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['accion']) && $_GET['accion'] === 'exportar_compras') {

    if (ob_get_length()) ob_clean();

    global $conn;

    $proveedorId = isset($_GET['proveedor_id']) && $_GET['proveedor_id'] !== '' ? intval($_GET['proveedor_id']) : 0;
    $estado      = isset($_GET['estado']) ? trim($_GET['estado']) : '';
    $fechaDesde  = isset($_GET['fecha_desde']) ? trim($_GET['fecha_desde']) : '';
    $fechaHasta  = isset($_GET['fecha_hasta']) ? trim($_GET['fecha_hasta']) : '';

    $sql = "
        SELECT 
            c.id,
            c.numero_orden,
            c.numero_factura_proveedor,
            c.fecha,
            c.status,
            c.total,
            c.notas,
            COALESCE(pr.nombre, 'Sin Proveedor') AS nombre_proveedor,
            COALESCE(u.nombre, 'Sistema') AS nombre_usuario,
            COALESCE(NULLIF(vp.sku_variante, ''), p.sku, 'S/N') AS sku_producto,
            CASE 
                WHEN dc.variante_id IS NOT NULL AND vp.id IS NOT NULL 
                THEN vp.nombre_variante
                ELSE COALESCE(p.nombre, 'Sin Producto')
            END AS nombre_producto,
            COALESCE(dc.cantidad, 0) AS cantidad_producto,
            COALESCE(dc.precio_costo, 0) AS precio_costo_producto,
            (COALESCE(dc.cantidad, 0) * COALESCE(dc.precio_costo, 0)) AS subtotal_producto
        FROM compras c
        LEFT JOIN detalle_compras dc ON dc.compra_id = c.id
        LEFT JOIN productos p ON dc.producto_id = p.id
        LEFT JOIN variantes_producto vp ON dc.variante_id = vp.id
        LEFT JOIN proveedores pr ON c.proveedor_id = pr.id
        LEFT JOIN usuarios u ON c.usuario_id = u.id
        WHERE 1=1
    ";

    $params = [];
    $types  = "";

    if ($proveedorId > 0) {
        $sql .= " AND c.proveedor_id = ?";
        $params[] = $proveedorId;
        $types   .= "i";
    }

    if (!empty($estado) && $estado !== 'todos') {
        $estadoUpper = strtoupper($estado);
        if ($estadoUpper === 'PENDIENTES') $estadoUpper = 'PENDIENTE';
        if ($estadoUpper === 'RECIBIDOS')  $estadoUpper = 'RECIBIDO';
        if ($estadoUpper === 'CANCELADOS') $estadoUpper = 'CANCELADO';

        $sql .= " AND c.status = ?";
        $params[] = $estadoUpper;
        $types   .= "s";
    }

    if (!empty($fechaDesde)) {
        $sql .= " AND DATE(c.fecha) >= ?";
        $params[] = $fechaDesde;
        $types   .= "s";
    }

    if (!empty($fechaHasta)) {
        $sql .= " AND DATE(c.fecha) <= ?";
        $params[] = $fechaHasta;
        $types   .= "s";
    }

    $sql .= " ORDER BY c.id DESC, dc.id ASC";

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $resultado = $stmt->get_result();

    $nombreArchivo = "compras_" . date("Y-m-d_H-i-s") . ".csv";

    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"$nombreArchivo\"");

    // BOM UTF-8 para compatibilidad directa con Microsoft Excel
    echo "\xEF\xBB\xBF";

    $salida = fopen("php://output", "w");

    fputcsv(
        $salida,
        [
            "N° Orden",
            "N° Factura Proveedor",
            "Proveedor",
            "Estado",
            "SKU",
            "Producto / Variante",
            "Cantidad",
            "Costo Unitario (C$)",
            "Subtotal Producto (C$)",
            "Total Orden (C$)",
            "Usuario",
            "Fecha/Hora",
            "Notas / Observaciones"
        ],
        ";"
    );

    while ($fila = $resultado->fetch_assoc()) {
        fputcsv(
            $salida,
            [
                $fila["numero_orden"] ?? "",
                !empty($fila["numero_factura_proveedor"]) ? $fila["numero_factura_proveedor"] : "S/N",
                $fila["nombre_proveedor"] ?? "Sin Proveedor",
                $fila["status"] ?? "PENDIENTE",
                $fila["sku_producto"] ?? "S/N",
                str_replace(["\r", "\n"], " ", $fila["nombre_producto"] ?? "Sin Producto"),
                intval($fila["cantidad_producto"] ?? 0),
                number_format((float)($fila["precio_costo_producto"] ?? 0), 2, ".", ""),
                number_format((float)($fila["subtotal_producto"] ?? 0), 2, ".", ""),
                number_format((float)($fila["total"] ?? 0), 2, ".", ""),
                $fila["nombre_usuario"] ?? "",
                !empty($fila["fecha"]) ? date("d/m/Y H:i:s", strtotime($fila["fecha"])) : "",
                str_replace(["\r", "\n"], " ", $fila["notas"] ?? "")
            ],
            ";"
        );
    }

    fclose($salida);
    exit;
}
?>