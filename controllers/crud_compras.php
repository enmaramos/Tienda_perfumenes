<?php
error_reporting(E_ALL);
@ini_set('display_errors', 0);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. INCLUIR LA CONEXIÓN
require_once __DIR__ . '/../config/conexion.php';

/**
 * Determina si un proveedor corresponde al surtido interno (Perfumería Garagón, ID 1)
 */
function esProveedorInternoCompra($conn, $proveedor_id) {
    $pid = intval($proveedor_id);
    if ($pid === 1) return true;
    if ($pid <= 0 || !$conn) return false;
    $stmt = $conn->prepare("SELECT nombre FROM proveedores WHERE id = ? LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param("i", $pid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $nom = mb_strtolower(trim($row['nombre'] ?? ''), 'UTF-8');
    return (strpos($nom, 'garag') !== false && strpos($nom, 'interno') !== false);
}

// ============================================================================
// 1. ACCIÓN: OBTENER PRODUCTOS DEL PROVEEDOR SELECCIONADO (GET)
// Si es el proveedor base Perfumería Garagón (ID 1), retorna TODOS los perfumes activos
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

    $esInterno = esProveedorInternoCompra($conn, $proveedor_id);

    if ($esInterno) {
        $sql = "SELECT p.id, p.sku, p.nombre, p.precio_venta, p.stock_actual, p.stock_minimo, p.stock_maximo, p.imagen_url, p.activo,
                COALESCE(
                    p.precio_compra,
                    (SELECT COALESCE(dc.costo_unitario_real, dc.precio_costo) FROM detalle_compras dc INNER JOIN compras c ON dc.compra_id = c.id WHERE dc.producto_id = p.id AND c.status = 'RECIBIDO' ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
                    0.00
                ) AS ultimo_costo
                FROM productos p
                WHERE p.activo = 1
                ORDER BY p.nombre ASC";
        $stmt = $conn->prepare($sql);
    } else {
        $sql = "SELECT p.id, p.sku, p.nombre, p.precio_venta, p.stock_actual, p.stock_minimo, p.stock_maximo, p.imagen_url, p.activo,
                COALESCE(
                    p.precio_compra,
                    (SELECT COALESCE(dc.costo_unitario_real, dc.precio_costo) FROM detalle_compras dc INNER JOIN compras c ON dc.compra_id = c.id WHERE dc.producto_id = p.id AND c.status = 'RECIBIDO' ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
                    0.00
                ) AS ultimo_costo
                FROM productos p 
                WHERE p.proveedor_id = ? 
                ORDER BY p.activo DESC, p.nombre ASC";
        $stmt = $conn->prepare($sql);
    }

    $productos = [];

    if ($stmt) {
        if (!$esInterno) {
            $stmt->bind_param("i", $proveedor_id);
        }
        $stmt->execute();
        $resultado = $stmt->get_result();

        $sqlVarFiltro = $esInterno ? "WHERE vp.producto_id = ? AND vp.activo = 1" : "WHERE vp.producto_id = ?";
        $stmtVar = $conn->prepare("
            SELECT vp.id, vp.producto_id, vp.nombre_variante, vp.color, vp.medida, vp.sku_variante, vp.precio_venta, vp.stock_actual, vp.stock_minimo, vp.stock_maximo, vp.imagen_url, vp.activo,
            COALESCE(
                vp.precio_compra,
                (SELECT COALESCE(dc.costo_unitario_real, dc.precio_costo) FROM detalle_compras dc INNER JOIN compras c ON dc.compra_id = c.id WHERE dc.variante_id = vp.id AND c.status = 'RECIBIDO' ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
                0.00
            ) AS ultimo_costo
            FROM variantes_producto vp 
            {$sqlVarFiltro}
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

    // Cabecera de compra con proveedor, costos de importación y todas las fechas
    $sqlCabecera = "
        SELECT 
            c.id, 
            c.numero_orden, 
            c.numero_factura_proveedor, 
            c.status, 
            c.total,
            c.moneda,
            c.tasa_cambio,
            c.subtotal_productos,
            c.costo_envio,
            c.peso_libras,
            c.costo_retiro,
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

    // Productos del detalle (incluyendo soporte de variantes y costo unitario real)
    $sqlD = "SELECT 
                dc.id, 
                dc.producto_id, 
                dc.variante_id,
                dc.cantidad, 
                dc.precio_costo,
                COALESCE(dc.costo_unitario_real, dc.precio_costo) AS costo_unitario_real,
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
// 2. ACCIÓN: GUARDAR COMPRA (SOPORTA USD/C$, ENVÍO, PESO, RETIRO E INGRESO DIRECTO)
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
        $usuario_id = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));
        $carrito_json = $_POST['carrito'] ?? '[]';
        $notas_compra = trim($_POST['notas'] ?? '');

        $moneda = strtoupper(trim($_POST['moneda'] ?? 'NIO'));
        if (!in_array($moneda, ['NIO', 'USD'], true)) {
            $moneda = 'NIO';
        }
        $tasa_cambio = floatval($_POST['tasa_cambio'] ?? (defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62));
        if ($tasa_cambio <= 0) {
            $tasa_cambio = defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62;
        }
        $factor = ($moneda === 'USD') ? $tasa_cambio : 1.0;

        $costo_envio_in  = max(0, floatval($_POST['costo_envio'] ?? 0));
        $peso_libras     = max(0, floatval($_POST['peso_libras'] ?? 0));
        $costo_retiro_in = max(0, floatval($_POST['costo_retiro'] ?? 0));

        $costo_envio_c  = round($costo_envio_in * $factor, 2);
        $costo_retiro_c = round($costo_retiro_in * $factor, 2);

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

        $esProveedorInterno = esProveedorInternoCompra($conn, $proveedor_id);
        // Si es Perfumería Garagón (surtido interno), SIEMPRE suma stock directo.
        // Si es otro proveedor, por defecto también es ingreso rápido (1 paso) salvo que el usuario lo desmarque.
        $ingresoDirecto = $esProveedorInterno ? true : (intval($_POST['ingreso_inmediato'] ?? 1) === 1);
        $estadoInicial = $ingresoDirecto ? 'RECIBIDO' : 'PENDIENTE';

        // Calcular subtotal de productos (en C$) y total de unidades
        $subtotal_productos_c = 0.0;
        $total_unidades = 0;
        $itemsNormalizados = [];

        foreach ($carrito as $item) {
            $producto_id = intval($item['id'] ?? 0);
            $variante_id = !empty($item['variante_id']) ? intval($item['variante_id']) : null;
            $cantidad    = intval($item['cantidad'] ?? 0);
            $precio_in   = floatval($item['precio_costo'] ?? 0);

            if ($producto_id <= 0 || $cantidad <= 0 || $precio_in < 0) {
                throw new Exception("Hay datos inválidos en los productos del pedido.");
            }

            $precio_c = round($precio_in * $factor, 2);
            $subtotal_productos_c += ($cantidad * $precio_c);
            $total_unidades += $cantidad;

            $itemsNormalizados[] = [
                'producto_id' => $producto_id,
                'variante_id' => $variante_id,
                'cantidad'    => $cantidad,
                'precio_c'    => $precio_c
            ];
        }

        $subtotal_productos_c = round($subtotal_productos_c, 2);
        $gastos_extra_c       = round($costo_envio_c + $costo_retiro_c, 2);
        $total_c              = round($subtotal_productos_c + $gastos_extra_c, 2);
        $extra_por_unidad_c   = ($total_unidades > 0) ? ($gastos_extra_c / $total_unidades) : 0.0;

        $conn->begin_transaction();

        // 1. Insertar Cabecera de Compra
        if ($ingresoDirecto) {
            $sqlCompra = "INSERT INTO compras (
                              numero_orden, numero_factura_proveedor, usuario_id, proveedor_id, status,
                              total, moneda, tasa_cambio, subtotal_productos, costo_envio, peso_libras, costo_retiro,
                              notas, fecha, fecha_entrega
                          ) VALUES (?, ?, ?, ?, 'RECIBIDO', ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
        } else {
            $sqlCompra = "INSERT INTO compras (
                              numero_orden, numero_factura_proveedor, usuario_id, proveedor_id, status,
                              total, moneda, tasa_cambio, subtotal_productos, costo_envio, peso_libras, costo_retiro,
                              notas, fecha
                          ) VALUES (?, ?, ?, ?, 'PENDIENTE', ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        }

        $stmtCompra = $conn->prepare($sqlCompra);
        if (!$stmtCompra) {
            throw new Exception("Error preparando compra: " . $conn->error);
        }

        $notasGuardar = $notas_compra !== '' ? $notas_compra : null;
        $stmtCompra->bind_param(
            "ssiidsddddds",
            $numero_orden,
            $numero_factura_proveedor,
            $usuario_id,
            $proveedor_id,
            $total_c,
            $moneda,
            $tasa_cambio,
            $subtotal_productos_c,
            $costo_envio_c,
            $peso_libras,
            $costo_retiro_c,
            $notasGuardar
        );
        if (!$stmtCompra->execute()) {
            throw new Exception("Error guardando orden: " . $stmtCompra->error);
        }

        $compra_id = $conn->insert_id;
        $stmtCompra->close();

        // 2. Detalle, Stock (si ingreso directo), Kardex y Auditoría
        $stmtDetalle = $conn->prepare("INSERT INTO detalle_compras (compra_id, producto_id, variante_id, cantidad, precio_costo, costo_unitario_real) VALUES (?, ?, NULLIF(?, 0), ?, ?, ?)");

        $stmtGetStockProd   = $conn->prepare("SELECT stock_actual, nombre FROM productos WHERE id = ? LIMIT 1");
        $stmtGetStockVar    = $conn->prepare("SELECT stock_actual, nombre_variante FROM variantes_producto WHERE id = ? LIMIT 1");
        $stmtSumarStockProd = $conn->prepare("UPDATE productos SET stock_actual = stock_actual + ? WHERE id = ?");
        $stmtSumarStockVar  = $conn->prepare("UPDATE variantes_producto SET stock_actual = stock_actual + ? WHERE id = ?");
        $stmtUpCostoProd    = $conn->prepare("UPDATE productos SET precio_compra = ? WHERE id = ?");
        $stmtUpCostoVar     = $conn->prepare("UPDATE variantes_producto SET precio_compra = ? WHERE id = ?");
        $stmtMovimiento     = $conn->prepare("INSERT INTO movimientos_productos (producto_id, usuario_id, tipo_movimiento, cantidad_cambio, notas, fecha) VALUES (?, ?, 'COMPRA', ?, ?, NOW())");
        $stmtAuditoria      = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES (?, ?, ?, ?, ?, ?, NOW())");

        $facTexto = !empty($numero_factura_proveedor)
            ? "Fac: $numero_factura_proveedor"
            : ($esProveedorInterno ? "Surtido Interno" : "Ingreso Directo");

        foreach ($itemsNormalizados as $item) {
            $producto_id = $item['producto_id'];
            $variante_id = $item['variante_id'];
            $varIdBind   = $variante_id ? intval($variante_id) : 0;
            $cantidad    = $item['cantidad'];
            $precio_c    = $item['precio_c'];
            $costo_real  = round($precio_c + $extra_por_unidad_c, 2);

            $stmtDetalle->bind_param("iiiidd", $compra_id, $producto_id, $varIdBind, $cantidad, $precio_c, $costo_real);
            $stmtDetalle->execute();

            if ($ingresoDirecto) {
                if ($variante_id && $variante_id > 0) {
                    $stmtGetStockVar->bind_param("i", $variante_id);
                    $stmtGetStockVar->execute();
                    $varData  = $stmtGetStockVar->get_result()->fetch_assoc();
                    $stockAnt = intval($varData['stock_actual'] ?? 0);
                    $stockNvo = $stockAnt + $cantidad;
                    $nomVar   = $varData['nombre_variante'] ?? "Variante #$variante_id";

                    $stmtSumarStockVar->bind_param("ii", $cantidad, $variante_id);
                    $stmtSumarStockVar->execute();

                    if ($costo_real > 0) {
                        $stmtUpCostoVar->bind_param("di", $costo_real, $variante_id);
                        $stmtUpCostoVar->execute();
                    }

                    $notaKardex = "Entrada directa orden: $numero_orden (Variante: $nomVar | $facTexto)" . ($gastos_extra_c > 0 ? " | Costo real: C$ " . number_format($costo_real, 2) : "");
                    $stmtMovimiento->bind_param("iiis", $producto_id, $usuario_id, $cantidad, $notaKardex);
                    $stmtMovimiento->execute();

                    $tablaAudit = "variantes_producto";
                    $campoMod   = "Ingreso directo compra (#$numero_orden)";
                    $strAnt     = "Stock: $stockAnt";
                    $strNvo     = "Stock: $stockNvo (+$cantidad)";
                    $stmtAuditoria->bind_param("sisssi", $tablaAudit, $variante_id, $campoMod, $strAnt, $strNvo, $usuario_id);
                    $stmtAuditoria->execute();
                } else {
                    $stmtGetStockProd->bind_param("i", $producto_id);
                    $stmtGetStockProd->execute();
                    $prodData = $stmtGetStockProd->get_result()->fetch_assoc();
                    $stockAnt = intval($prodData['stock_actual'] ?? 0);
                    $stockNvo = $stockAnt + $cantidad;

                    $stmtSumarStockProd->bind_param("ii", $cantidad, $producto_id);
                    $stmtSumarStockProd->execute();

                    if ($costo_real > 0) {
                        $stmtUpCostoProd->bind_param("di", $costo_real, $producto_id);
                        $stmtUpCostoProd->execute();
                    }

                    $notaKardex = "Entrada directa orden: $numero_orden ($facTexto)" . ($gastos_extra_c > 0 ? " | Costo real: C$ " . number_format($costo_real, 2) : "");
                    $stmtMovimiento->bind_param("iiis", $producto_id, $usuario_id, $cantidad, $notaKardex);
                    $stmtMovimiento->execute();

                    $tablaProd = "productos";
                    $campoMod  = "Ingreso directo compra (#$numero_orden)";
                    $strAnt    = "Stock: $stockAnt";
                    $strNvo    = "Stock: $stockNvo (+$cantidad)";
                    $stmtAuditoria->bind_param("sisssi", $tablaProd, $producto_id, $campoMod, $strAnt, $strNvo, $usuario_id);
                    $stmtAuditoria->execute();
                }
            } else {
                // Orden en estado PENDIENTE
                if ($variante_id && $variante_id > 0) {
                    $stmtGetStockVar->bind_param("i", $variante_id);
                    $stmtGetStockVar->execute();
                    $varData  = $stmtGetStockVar->get_result()->fetch_assoc();
                    $stockAnt = intval($varData['stock_actual'] ?? 0);

                    $tablaAudit = "variantes_producto";
                    $campoMod   = "Solicitud de compra (#$numero_orden)";
                    $strAnt     = "Stock: $stockAnt";
                    $strNvo     = "Nueva orden (+$cantidad)";
                    $stmtAuditoria->bind_param("sisssi", $tablaAudit, $variante_id, $campoMod, $strAnt, $strNvo, $usuario_id);
                    $stmtAuditoria->execute();
                } else {
                    $stmtGetStockProd->bind_param("i", $producto_id);
                    $stmtGetStockProd->execute();
                    $prodData = $stmtGetStockProd->get_result()->fetch_assoc();
                    $stockAnt = intval($prodData['stock_actual'] ?? 0);

                    $tablaProd = "productos";
                    $campoMod  = "Solicitud de compra (#$numero_orden)";
                    $strAnt    = "Stock: $stockAnt";
                    $strNvo    = "Nueva orden (+$cantidad)";
                    $stmtAuditoria->bind_param("sisssi", $tablaProd, $producto_id, $campoMod, $strAnt, $strNvo, $usuario_id);
                    $stmtAuditoria->execute();
                }
            }
        }

        $stmtDetalle->close();
        $stmtGetStockProd->close();
        $stmtGetStockVar->close();
        $stmtSumarStockProd->close();
        $stmtSumarStockVar->close();
        $stmtUpCostoProd->close();
        $stmtUpCostoVar->close();
        $stmtMovimiento->close();
        $stmtAuditoria->close();

        $conn->commit();

        $msgExito = $ingresoDirecto
            ? "Compra #$numero_orden registrada e ingresada al stock automáticamente."
            : "Orden de compra #$numero_orden registrada en estado PENDIENTE.";

        echo json_encode([
            "status"           => "success",
            "message"          => $msgExito,
            "estado_final"     => $estadoInicial,
            "ingreso_directo"  => $ingresoDirecto,
            "compra_id"        => $compra_id,
            "numero_orden"     => $numero_orden,
            "total"            => $total_c,
            "subtotal"         => $subtotal_productos_c,
            "costo_envio"      => $costo_envio_c,
            "costo_retiro"     => $costo_retiro_c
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

        // Obtener estado actual y datos de la orden (incluyendo gastos de envío/retiro y proveedor interno)
        $stmtCheck = $conn->prepare("SELECT c.numero_orden, c.numero_factura_proveedor, c.status, c.total, c.costo_envio, c.costo_retiro, c.proveedor_id, pr.nombre AS proveedor_nombre 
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
        $costoEnvioGuardado  = floatval($compraData['costo_envio'] ?? 0);
        $costoRetiroGuardado = floatval($compraData['costo_retiro'] ?? 0);
        $stmtCheck->close();

        if (in_array($estadoActual, ['RECIBIDO', 'CANCELADO', 'ANULADO'])) {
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
            $stmtUpdateDetalle  = $conn->prepare("UPDATE detalle_compras SET cantidad = ?, costo_unitario_real = ? WHERE id = ? AND compra_id = ?");

            $totalUdsRecibidas = 0;
            foreach ($itemsRecibidos as $itTmp) {
                $totalUdsRecibidas += max(0, intval($itTmp['cantidad_recibida'] ?? 0));
            }
            $extraPorUdRec = ($totalUdsRecibidas > 0) ? (($costoEnvioGuardado + $costoRetiroGuardado) / $totalUdsRecibidas) : 0.0;

            $subtotalRecibido = 0;

            foreach ($itemsRecibidos as $it) {
                $detalle_id    = intval($it['detalle_id'] ?? 0);
                $prod_id       = intval($it['producto_id'] ?? 0);
                $variante_id   = !empty($it['variante_id']) ? intval($it['variante_id']) : 0;
                $cantRecibida  = intval($it['cantidad_recibida'] ?? 0);
                $precioCosto   = floatval($it['precio_costo'] ?? 0);
                $costoRealItem = round($precioCosto + $extraPorUdRec, 2);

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

                // Actualizar detalle de compra con la cantidad recibida y costo real prorrateado
                $stmtUpdateDetalle->bind_param("idii", $cantRecibida, $costoRealItem, $detalle_id, $compra_id);
                $stmtUpdateDetalle->execute();

                $subtotalRecibido += ($cantRecibida * $precioCosto);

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

                        // Actualizar último precio de compra con el costo real puesto en tienda
                        if ($costoRealItem > 0) {
                            $stmtUpCostoVar = $conn->prepare("UPDATE variantes_producto SET precio_compra = ? WHERE id = ?");
                            if ($stmtUpCostoVar) {
                                $stmtUpCostoVar->bind_param("di", $costoRealItem, $variante_id);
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

                        // Actualizar último precio de compra en el producto base con el costo real puesto en tienda
                        if ($costoRealItem > 0) {
                            $stmtUpCostoProd = $conn->prepare("UPDATE productos SET precio_compra = ? WHERE id = ?");
                            if ($stmtUpCostoProd) {
                                $stmtUpCostoProd->bind_param("di", $costoRealItem, $prod_id);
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

            $nuevoTotalCalculado = round($subtotalRecibido + $costoEnvioGuardado + $costoRetiroGuardado, 2);

            // Actualizar Cabecera de compra con Factura, Notas, Subtotal, Total ajustado y Fecha de entrega
            $stmtUpdateCompra = $conn->prepare("UPDATE compras SET status = 'RECIBIDO', numero_factura_proveedor = ?, notas = ?, subtotal_productos = ?, total = ?, fecha_entrega = NOW() WHERE id = ?");
            $stmtUpdateCompra->bind_param("ssddi", $factura_guardar, $nota_usuario, $subtotalRecibido, $nuevoTotalCalculado, $compra_id);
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
// 3.5 ACCIÓN: ANULAR COMPRA RECIBIDA Y REVERTIR STOCK DEL INVENTARIO
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'anular_compra_recibida') {

    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    try {
        if (!$conn) throw new Exception("No hay conexión con la base de datos.");

        if (empty($_SESSION['id_usuario']) && empty($_SESSION['usuario_id'])) {
            throw new Exception("Sesión no válida. Inicia sesión nuevamente.");
        }

        $rol_id      = intval($_SESSION['rol_id'] ?? 1);
        $rol_usuario = strtolower(trim($_SESSION['rol_usuario'] ?? (($rol_id === 1) ? 'administrador' : 'vendedor')));
        if ($rol_id !== 1 && $rol_usuario !== 'administrador') {
            throw new Exception("Solo un administrador puede anular compras ingresadas y revertir stock.");
        }

        $compra_id   = intval($_POST['compra_id'] ?? 0);
        $motivo_nota = trim($_POST['motivo_nota'] ?? '');
        $usuario_id  = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));

        if ($compra_id <= 0) {
            throw new Exception("Identificador de compra no válido.");
        }
        if ($motivo_nota === '') {
            throw new Exception("Debes ingresar el motivo de la anulación.");
        }

        $stmtCheck = $conn->prepare("SELECT numero_orden, status, notas FROM compras WHERE id = ? LIMIT 1");
        $stmtCheck->bind_param("i", $compra_id);
        $stmtCheck->execute();
        $resCompra = $stmtCheck->get_result();
        if (!$resCompra || $resCompra->num_rows === 0) {
            $stmtCheck->close();
            throw new Exception("Compra no encontrada.");
        }
        $compraData   = $resCompra->fetch_assoc();
        $stmtCheck->close();

        $estadoActual = strtoupper(trim($compraData['status'] ?? ''));
        $numeroOrden  = $compraData['numero_orden'] ?? $compra_id;

        if ($estadoActual === 'ANULADO' || $estadoActual === 'CANCELADO') {
            throw new Exception("La compra #$numeroOrden ya se encuentra en estado $estadoActual.");
        }
        if ($estadoActual !== 'RECIBIDO') {
            throw new Exception("Solo se pueden anular con reversión de stock las compras en estado RECIBIDO. Para pedidos pendientes usa Cancelar.");
        }

        $conn->begin_transaction();

        // Consultar el detalle de la compra junto al stock actual de cada perfume / variante
        $sqlDet = "
            SELECT 
                dc.id,
                dc.producto_id,
                dc.variante_id,
                dc.cantidad,
                p.nombre AS nombre_producto,
                p.stock_actual AS stock_producto,
                vp.nombre_variante,
                vp.stock_actual AS stock_variante
            FROM detalle_compras dc
            INNER JOIN productos p ON dc.producto_id = p.id
            LEFT JOIN variantes_producto vp ON dc.variante_id = vp.id
            WHERE dc.compra_id = ?
        ";
        $stmtDet = $conn->prepare($sqlDet);
        $stmtDet->bind_param("i", $compra_id);
        $stmtDet->execute();
        $resDet = $stmtDet->get_result();

        $itemsDetalle = [];
        $requeridoPorClave = [];
        $stockActualPorClave = [];
        $nombrePorClave = [];

        while ($row = $resDet->fetch_assoc()) {
            $itemsDetalle[] = $row;
            $cant = intval($row['cantidad'] ?? 0);
            if ($cant <= 0) continue;

            $varId = !empty($row['variante_id']) ? intval($row['variante_id']) : 0;
            if ($varId > 0) {
                $clave = "v:" . $varId;
                $stockActualPorClave[$clave] = intval($row['stock_variante'] ?? 0);
                $nombrePorClave[$clave] = !empty($row['nombre_variante']) ? $row['nombre_variante'] : ($row['nombre_producto'] ?? "Variante");
            } else {
                $clave = "p:" . intval($row['producto_id']);
                $stockActualPorClave[$clave] = intval($row['stock_producto'] ?? 0);
                $nombrePorClave[$clave] = $row['nombre_producto'] ?? "Producto";
            }
            $requeridoPorClave[$clave] = ($requeridoPorClave[$clave] ?? 0) + $cant;
        }
        $stmtDet->close();

        // 1) Validar suficiencia de stock ANTES de modificar nada (nunca dejar stock negativo)
        foreach ($requeridoPorClave as $clave => $cantRequerida) {
            $stockDisponible = $stockActualPorClave[$clave] ?? 0;
            if ($stockDisponible < $cantRequerida) {
                $nomItem = $nombrePorClave[$clave] ?? 'Producto';
                throw new Exception(
                    "No se puede anular la compra #$numeroOrden: '$nomItem' solo tiene $stockDisponible ud(s) en stock actual y esta compra ingresó $cantRequerida ud(s) (parte del stock ya fue vendido o ajustado)."
                );
            }
        }

        // 2) Descontar stock, registrar Kardex negativo ('AJUSTE') y auditar cada ítem
        $stmtRestarProd = $conn->prepare("UPDATE productos SET stock_actual = stock_actual - ? WHERE id = ?");
        $stmtRestarVar  = $conn->prepare("UPDATE variantes_producto SET stock_actual = stock_actual - ? WHERE id = ?");
        $stmtMovimiento = $conn->prepare("INSERT INTO movimientos_productos (producto_id, usuario_id, tipo_movimiento, cantidad_cambio, notas, fecha) VALUES (?, ?, 'AJUSTE', ?, ?, NOW())");
        $stmtAuditoria  = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES (?, ?, ?, ?, ?, ?, NOW())");

        $stockEnCurso = $stockActualPorClave;
        $totalUnidadesRevertidas = 0;

        foreach ($itemsDetalle as $it) {
            $cant = intval($it['cantidad'] ?? 0);
            if ($cant <= 0) continue;

            $prodId = intval($it['producto_id']);
            $varId  = !empty($it['variante_id']) ? intval($it['variante_id']) : 0;
            $cantNeg = -$cant;
            $totalUnidadesRevertidas += $cant;

            if ($varId > 0) {
                $clave = "v:" . $varId;
                $stockAnt = $stockEnCurso[$clave];
                $stockNvo = $stockAnt - $cant;
                $stockEnCurso[$clave] = $stockNvo;
                $nomVar = !empty($it['nombre_variante']) ? $it['nombre_variante'] : ($it['nombre_producto'] ?? 'Variante');

                $stmtRestarVar->bind_param("ii", $cant, $varId);
                $stmtRestarVar->execute();

                $notaKardex = "Anulación de compra orden: #$numeroOrden (Variante: $nomVar) | Motivo: $motivo_nota";
                $stmtMovimiento->bind_param("iiis", $prodId, $usuario_id, $cantNeg, $notaKardex);
                $stmtMovimiento->execute();

                $tablaAudit = "variantes_producto";
                $campoMod   = "Anulación de compra (#$numeroOrden)";
                $strAnt     = "Stock: $stockAnt";
                $strNvo     = "Stock: $stockNvo (-$cant)";
                $stmtAuditoria->bind_param("sisssi", $tablaAudit, $varId, $campoMod, $strAnt, $strNvo, $usuario_id);
                $stmtAuditoria->execute();
            } else {
                $clave = "p:" . $prodId;
                $stockAnt = $stockEnCurso[$clave];
                $stockNvo = $stockAnt - $cant;
                $stockEnCurso[$clave] = $stockNvo;

                $stmtRestarProd->bind_param("ii", $cant, $prodId);
                $stmtRestarProd->execute();

                $notaKardex = "Anulación de compra orden: #$numeroOrden | Motivo: $motivo_nota";
                $stmtMovimiento->bind_param("iiis", $prodId, $usuario_id, $cantNeg, $notaKardex);
                $stmtMovimiento->execute();

                $tablaAudit = "productos";
                $campoMod   = "Anulación de compra (#$numeroOrden)";
                $strAnt     = "Stock: $stockAnt";
                $strNvo     = "Stock: $stockNvo (-$cant)";
                $stmtAuditoria->bind_param("sisssi", $tablaAudit, $prodId, $campoMod, $strAnt, $strNvo, $usuario_id);
                $stmtAuditoria->execute();
            }
        }

        // 3) Actualizar cabecera de la compra a ANULADO
        $notasPrevias = trim($compraData['notas'] ?? '');
        $notasFinales = ($notasPrevias !== '') ? ($notasPrevias . " | Anulación: " . $motivo_nota) : ("Anulación: " . $motivo_nota);

        $stmtUpCompra = $conn->prepare("UPDATE compras SET status = 'ANULADO', notas = ?, fecha_cancelacion = NOW() WHERE id = ?");
        $stmtUpCompra->bind_param("si", $notasFinales, $compra_id);
        $stmtUpCompra->execute();
        $stmtUpCompra->close();

        // Auditoría general de la compra anulada
        $tablaCompras = "compras";
        $campoCompra  = "Anulación de compra (#$numeroOrden)";
        $valAntCompra = "RECIBIDO";
        $valNvoCompra = "ANULADO (-$totalUnidadesRevertidas uds) | Motivo: $motivo_nota";
        $stmtAuditoria->bind_param("sisssi", $tablaCompras, $compra_id, $campoCompra, $valAntCompra, $valNvoCompra, $usuario_id);
        $stmtAuditoria->execute();

        $stmtRestarProd->close();
        $stmtRestarVar->close();
        $stmtMovimiento->close();
        $stmtAuditoria->close();

        $conn->commit();

        echo json_encode([
            "status"  => "success",
            "message" => "Compra #$numeroOrden anulada correctamente. Se descontaron $totalUnidadesRevertidas unidad(es) del inventario."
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
            c.moneda,
            c.costo_envio,
            c.peso_libras,
            c.costo_retiro,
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
            COALESCE(dc.costo_unitario_real, dc.precio_costo, 0) AS costo_real_producto,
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

        if ($estadoUpper === 'CANCELADOS' || $estadoUpper === 'CANCELADO' || $estadoUpper === 'ANULADO') {
            $sql .= " AND c.status IN ('CANCELADO', 'ANULADO')";
        } else {
            $sql .= " AND c.status = ?";
            $params[] = $estadoUpper;
            $types   .= "s";
        }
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
            "Costo Base Unit. (C$)",
            "Costo Real Unit. (C$)",
            "Subtotal Producto (C$)",
            "Envío Orden (C$)",
            "Peso Paquete (lb)",
            "Retiro Orden (C$)",
            "Total Real Orden (C$)",
            "Moneda",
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
                number_format((float)($fila["costo_real_producto"] ?? 0), 2, ".", ""),
                number_format((float)($fila["subtotal_producto"] ?? 0), 2, ".", ""),
                number_format((float)($fila["costo_envio"] ?? 0), 2, ".", ""),
                number_format((float)($fila["peso_libras"] ?? 0), 2, ".", ""),
                number_format((float)($fila["costo_retiro"] ?? 0), 2, ".", ""),
                number_format((float)($fila["total"] ?? 0), 2, ".", ""),
                $fila["moneda"] ?? "NIO",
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