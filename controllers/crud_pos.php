<?php
session_start();
require_once __DIR__ . '/../config/conexion.php';

// ============================================================================
// PROCESAR VENTA DESDE EL PUNTO DE VENTA (POS) - SOPORTE BASE Y VARIANTES
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'procesar_venta') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    try {
        if (!$conn) throw new Exception("Error de conexión a la base de datos.");

        $usuario_id     = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));
        $cliente_id     = intval($_POST['cliente_id'] ?? 1);
        $metodo_pago    = trim($_POST['metodo_pago'] ?? 'EFECTIVO');
        $es_mayorista   = !empty($_POST['es_mayorista']) ? 1 : 0;
        $monto_recibido = floatval($_POST['monto_recibido'] ?? 0);
        $carrito        = json_decode($_POST['carrito'] ?? '[]', true);

        if (empty($carrito) || !is_array($carrito)) {
            throw new Exception("El ticket de venta está vacío.");
        }

        // Verificar obligatoriamente que exista una caja abierta antes de permitir la venta
        $caja_id = null;
        $stmtCaja = $conn->prepare("SELECT id FROM cajas WHERE status = 'ABIERTA' ORDER BY CASE WHEN usuario_id = ? THEN 0 ELSE 1 END, id DESC LIMIT 1");
        if ($stmtCaja) {
            $stmtCaja->bind_param("i", $usuario_id);
            $stmtCaja->execute();
            $resCaja = $stmtCaja->get_result()->fetch_assoc();
            if ($resCaja) {
                $caja_id = intval($resCaja['id']);
            }
            $stmtCaja->close();
        }

        if (!$caja_id) {
            throw new Exception("No se puede realizar la venta porque la caja está cerrada. Abre un turno en Caja y Arqueo primero.");
        }

        // Prevención estricta de doble clic / solicitudes concurrentes duplicadas
        $hashVenta = md5(json_encode($carrito) . '_' . $monto_recibido . '_' . $usuario_id);
        $ahoraVenta = microtime(true);
        if (isset($_SESSION['pos_ultimo_hash']) && $_SESSION['pos_ultimo_hash'] === $hashVenta && ($ahoraVenta - ($_SESSION['pos_ultimo_tiempo'] ?? 0)) < 2.5) {
            throw new Exception("Esta venta ya se está procesando. Por favor espera un momento.");
        }
        $_SESSION['pos_ultimo_hash'] = $hashVenta;
        $_SESSION['pos_ultimo_tiempo'] = $ahoraVenta;

        $conn->begin_transaction();

        // Validar stock real (de producto base o variante) y calcular subtotal con precios normal / mayorista
        $subtotalVenta  = 0;
        $tieneMayoristaEnCarrito = false;
        $stmtCheckStockProd = $conn->prepare("SELECT stock_actual, nombre, precio_venta, precio_mayorista FROM productos WHERE id = ? AND activo = 1 FOR UPDATE");
        $stmtCheckStockVar  = $conn->prepare("SELECT stock_actual, nombre_variante, precio_venta, precio_mayorista FROM variantes_producto WHERE id = ? AND activo = 1 FOR UPDATE");

        foreach ($carrito as $item) {
            $prod_id     = intval($item['producto_id'] ?? ($item['id'] ?? 0));
            $variante_id = !empty($item['variante_id']) ? intval($item['variante_id']) : 0;
            $cantidad    = intval($item['cantidad'] ?? 0);
            $tipo_precio_item = (!empty($item['tipo_precio']) && $item['tipo_precio'] === 'MAYORISTA') ? 'MAYORISTA' : 'DETALLE';

            if ($tipo_precio_item === 'MAYORISTA') {
                $tieneMayoristaEnCarrito = true;
            }

            if ($cantidad <= 0) throw new Exception("Cantidad inválida en uno de los productos.");

            if ($variante_id > 0) {
                $stmtCheckStockVar->bind_param("i", $variante_id);
                $stmtCheckStockVar->execute();
                $vData = $stmtCheckStockVar->get_result()->fetch_assoc();

                if (!$vData) {
                    throw new Exception("La variante seleccionada ya no está disponible.");
                }
                if (intval($vData['stock_actual']) < $cantidad) {
                    throw new Exception("Stock insuficiente para la variante '{$vData['nombre_variante']}'. Disponible: {$vData['stock_actual']} uds.");
                }
                $precioItem = floatval($item['precio'] ?? 0);
                if ($precioItem > 0) {
                    $precioUnitario = $precioItem;
                } else {
                    $precioUnitario = ($tipo_precio_item === 'MAYORISTA' && !empty($vData['precio_mayorista']) && floatval($vData['precio_mayorista']) > 0)
                        ? floatval($vData['precio_mayorista'])
                        : floatval($vData['precio_venta']);
                }
            } else {
                $stmtCheckStockProd->bind_param("i", $prod_id);
                $stmtCheckStockProd->execute();
                $pData = $stmtCheckStockProd->get_result()->fetch_assoc();

                if (!$pData) {
                    throw new Exception("El perfume seleccionado ya no está disponible.");
                }
                if (intval($pData['stock_actual']) < $cantidad) {
                    throw new Exception("Stock insuficiente para '{$pData['nombre']}'. Disponible: {$pData['stock_actual']} uds.");
                }
                $precioItem = floatval($item['precio'] ?? 0);
                if ($precioItem > 0) {
                    $precioUnitario = $precioItem;
                } else {
                    $precioUnitario = ($tipo_precio_item === 'MAYORISTA' && !empty($pData['precio_mayorista']) && floatval($pData['precio_mayorista']) > 0)
                        ? floatval($pData['precio_mayorista'])
                        : floatval($pData['precio_venta']);
                }
            }

            $subtotalVenta += ($precioUnitario * $cantidad);
        }
        $stmtCheckStockProd->close();
        $stmtCheckStockVar->close();

        // Sin IVA por solicitud actual
        $ivaVenta   = 0.00;
        $totalVenta = round($subtotalVenta, 2);

        if ($monto_recibido + 0.009 < $totalVenta) {
            throw new Exception("El monto recibido ($" . number_format($monto_recibido, 2) . ") es menor al total a pagar ($" . number_format($totalVenta, 2) . ").");
        }

        $cambioDevuelto = max(0, round($monto_recibido - $totalVenta, 2));

        // Si algún ítem se cobró a mayorista o la venta global es mayorista, marcar la venta
        $venta_es_mayorista = ($es_mayorista || $tieneMayoristaEnCarrito) ? 1 : 0;

        // Generar correlativo de factura
        $numActual = $conn->query("SELECT COUNT(*) + 1 AS num FROM ventas")->fetch_assoc()['num'] ?? 1;
        $correlativo = "FAC-VEN-" . date("Y") . "-" . str_pad($numActual, 4, '0', STR_PAD_LEFT);

        // Insertar Venta
        $sqlVenta = "INSERT INTO ventas (numero_factura, usuario_id, caja_id, cliente_id, total, subtotal, metodo_pago, es_mayorista, monto_recibido, cambio_devuelto, status, fecha) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'COMPLETADO', NOW())";
        $stmtVenta = $conn->prepare($sqlVenta);
        $stmtVenta->bind_param("siiiddsidd", $correlativo, $usuario_id, $caja_id, $cliente_id, $totalVenta, $subtotalVenta, $metodo_pago, $venta_es_mayorista, $monto_recibido, $cambioDevuelto);
        $stmtVenta->execute();
        $venta_id = $conn->insert_id;
        $stmtVenta->close();

        // Detalle, descuento de stock (producto base o variante) y kardex
        $stmtDetalle       = $conn->prepare("INSERT INTO detalle_ventas (venta_id, producto_id, variante_id, cantidad, precio_venta_final, tipo_precio) VALUES (?, ?, ?, ?, ?, ?)");
        $stmtDescontarProd = $conn->prepare("UPDATE productos SET stock_actual = stock_actual - ? WHERE id = ?");
        $stmtDescontarVar  = $conn->prepare("UPDATE variantes_producto SET stock_actual = stock_actual - ? WHERE id = ?");
        $stmtKardex        = $conn->prepare("INSERT INTO movimientos_productos (producto_id, usuario_id, tipo_movimiento, cantidad_cambio, notas, fecha) VALUES (?, ?, 'VENTA', ?, ?, NOW())");

        $nombresVendidos = [];
        foreach ($carrito as $item) {
            $prod_id      = intval($item['producto_id'] ?? ($item['id'] ?? 0));
            $variante_id  = !empty($item['variante_id']) ? intval($item['variante_id']) : null;
            $cantidad     = intval($item['cantidad']);
            $precio       = floatval($item['precio']);
            $tipo_precio  = (!empty($item['tipo_precio']) && $item['tipo_precio'] === 'MAYORISTA') ? 'MAYORISTA' : ($es_mayorista ? 'MAYORISTA' : 'DETALLE');
            $cantNegativa = -$cantidad;

            if (!empty($item['nombre'])) {
                $nombresVendidos[] = trim($item['nombre']);
            }

            $stmtDetalle->bind_param("iiiids", $venta_id, $prod_id, $variante_id, $cantidad, $precio, $tipo_precio);
            $stmtDetalle->execute();

            if (!empty($variante_id) && $variante_id > 0) {
                $stmtDescontarVar->bind_param("ii", $cantidad, $variante_id);
                $stmtDescontarVar->execute();
                $notaKardex = "Salida por Venta POS (Variante #$variante_id): $correlativo";
            } else {
                $stmtDescontarProd->bind_param("ii", $cantidad, $prod_id);
                $stmtDescontarProd->execute();
                $notaKardex = "Salida por Venta POS: $correlativo";
            }

            $stmtKardex->bind_param("iiis", $prod_id, $usuario_id, $cantNegativa, $notaKardex);
            $stmtKardex->execute();
        }

        $stmtDetalle->close();
        $stmtDescontarProd->close();
        $stmtDescontarVar->close();
        $stmtKardex->close();

        // Auditoría
        $listaNombresAudit = !empty($nombresVendidos) ? implode(', ', array_unique($nombresVendidos)) : $correlativo;
        $stmtAuditoria = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('ventas', ?, 'Venta exitosa', NULL, ?, ?, NOW())");
        $descAuditoria = "Productos: $listaNombresAudit | Factura: $correlativo | Total: $" . number_format($totalVenta, 2);
        $stmtAuditoria->bind_param("isi", $venta_id, $descAuditoria, $usuario_id);
        $stmtAuditoria->execute();
        $stmtAuditoria->close();

        $conn->commit();

        echo json_encode([
            "status"      => "success",
            "message"     => "Venta realizada con éxito.",
            "factura"     => $correlativo,
            "subtotal"    => $subtotalVenta,
            "iva"         => $ivaVenta,
            "total"       => $totalVenta,
            "recibido"    => $monto_recibido,
            "cambio"      => $cambioDevuelto,
            "metodo_pago" => $metodo_pago
        ]);
        exit;

    } catch (Exception $e) {
        if ($conn) $conn->rollback();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        exit;
    }
}

// ============================================================================
// 2. OBTENER DETALLE DE FACTURA PARA VISTA / REIMPRESIÓN POS (GET)
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['accion']) && $_GET['accion'] === 'obtener_factura') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;
    $venta_id = intval($_GET['id'] ?? 0);

    $stmt = $conn->prepare("
        SELECT v.*, COALESCE(u.nombre, 'Cajero') AS cajero_nombre
        FROM ventas v
        LEFT JOIN usuarios u ON v.usuario_id = u.id
        WHERE v.id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $venta_id);
    $stmt->execute();
    $venta = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$venta) {
        echo json_encode(["status" => "error", "message" => "Factura no encontrada."]);
        exit;
    }

    $stmtDet = $conn->prepare("
        SELECT dv.cantidad, dv.precio_venta_final AS precio, dv.tipo_precio,
               COALESCE(vp.nombre_variante, p.nombre, 'Perfume') AS nombre, 
               COALESCE(vp.sku_variante, p.sku, 'S/N') AS sku
        FROM detalle_ventas dv
        LEFT JOIN productos p ON dv.producto_id = p.id
        LEFT JOIN variantes_producto vp ON dv.variante_id = vp.id
        WHERE dv.venta_id = ?
    ");
    $stmtDet->bind_param("i", $venta_id);
    $stmtDet->execute();
    $resDet = $stmtDet->get_result();

    $items = [];
    while ($row = $resDet->fetch_assoc()) {
        $items[] = [
            'cantidad'    => intval($row['cantidad']),
            'precio'      => floatval($row['precio']),
            'tipo_precio' => $row['tipo_precio'] ?? 'DETALLE',
            'nombre'      => $row['nombre'] ?? 'Perfume',
            'sku'         => $row['sku'] ?? 'S/N'
        ];
    }
    $stmtDet->close();

    echo json_encode([
        "status"  => "success",
        "factura" => [
            "id"             => intval($venta['id']),
            "numero_factura" => $venta['numero_factura'],
            "fecha"          => date('Y-m-d', strtotime($venta['fecha'])),
            "hora"           => date('h:i:s A', strtotime($venta['fecha'])),
            "fecha_legible"  => date('d/m/Y h:i A', strtotime($venta['fecha'])),
            "cajero"         => $venta['cajero_nombre'],
            "cliente"        => "Cliente General",
            "metodo_pago"    => $venta['metodo_pago'] ?? 'EFECTIVO',
            "subtotal"       => floatval($venta['subtotal'] ?? $venta['total']),
            "total"          => floatval($venta['total']),
            "monto_recibido" => floatval($venta['monto_recibido'] ?? $venta['total']),
            "cambio"         => floatval($venta['cambio_devuelto'] ?? 0),
            "estado"         => $venta['status'] ?? 'COMPLETADO'
        ],
        "items" => $items
    ]);
    exit;
}

// ============================================================================
// 3. ANULAR / ELIMINAR FACTURA DE VENTA Y DEVOLVER STOCK (POST)
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'anular_venta') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    try {
        $venta_id   = intval($_POST['id'] ?? 0);
        $usuario_id = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));

        if ($venta_id <= 0) {
            throw new Exception("ID de factura inválido.");
        }

        $conn->begin_transaction();

        $stmtV = $conn->prepare("SELECT id, numero_factura, total, status FROM ventas WHERE id = ? FOR UPDATE");
        $stmtV->bind_param("i", $venta_id);
        $stmtV->execute();
        $venta = $stmtV->get_result()->fetch_assoc();
        $stmtV->close();

        if (!$venta) {
            throw new Exception("La factura no existe.");
        }
        if (strtoupper($venta['status']) === 'ANULADO' || strtoupper($venta['status']) === 'CANCELADO') {
            throw new Exception("Esta factura ya fue anulada anteriormente.");
        }

        // Devolver stock de los productos vendidos
        $stmtDet = $conn->prepare("
            SELECT dv.producto_id, dv.variante_id, dv.cantidad, 
                   COALESCE(vp.nombre_variante, p.nombre) AS nombre
            FROM detalle_ventas dv
            LEFT JOIN productos p ON dv.producto_id = p.id
            LEFT JOIN variantes_producto vp ON dv.variante_id = vp.id
            WHERE dv.venta_id = ?
        ");
        $stmtDet->bind_param("i", $venta_id);
        $stmtDet->execute();
        $resDet = $stmtDet->get_result();

        $stmtRestaurarProd = $conn->prepare("UPDATE productos SET stock_actual = stock_actual + ? WHERE id = ?");
        $stmtRestaurarVar  = $conn->prepare("UPDATE variantes_producto SET stock_actual = stock_actual + ? WHERE id = ?");
        $stmtKardex        = $conn->prepare("INSERT INTO movimientos_productos (producto_id, usuario_id, tipo_movimiento, cantidad_cambio, notas, fecha) VALUES (?, ?, 'ENTRADA', ?, ?, NOW())");

        $nombresProductos = [];
        while ($item = $resDet->fetch_assoc()) {
            $pid   = intval($item['producto_id']);
            $varId = !empty($item['variante_id']) ? intval($item['variante_id']) : 0;
            $cant  = intval($item['cantidad']);
            if (!empty($item['nombre'])) {
                $nombresProductos[] = $item['nombre'];
            }

            if ($varId > 0) {
                $stmtRestaurarVar->bind_param("ii", $cant, $varId);
                $stmtRestaurarVar->execute();
                $nota = "Reingreso por Anulación de Factura: " . $venta['numero_factura'] . " (Variante #$varId)";
            } else {
                $stmtRestaurarProd->bind_param("ii", $cant, $pid);
                $stmtRestaurarProd->execute();
                $nota = "Reingreso por Anulación de Factura: " . $venta['numero_factura'];
            }

            $stmtKardex->bind_param("iiis", $pid, $usuario_id, $cant, $nota);
            $stmtKardex->execute();
        }
        $stmtDet->close();
        $stmtRestaurarProd->close();
        $stmtRestaurarVar->close();
        $stmtKardex->close();

        // Actualizar estado de la venta a ANULADO
        $stmtUpd = $conn->prepare("UPDATE ventas SET status = 'ANULADO' WHERE id = ?");
        $stmtUpd->bind_param("i", $venta_id);
        $stmtUpd->execute();
        $stmtUpd->close();

        // Registrar en auditoría
        $listaProd = !empty($nombresProductos) ? implode(', ', array_unique($nombresProductos)) : $venta['numero_factura'];
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('ventas', ?, 'Venta anulada', 'COMPLETADO', ?, ?, NOW())");
        $descAud = "Productos: $listaProd | Factura anulada: " . $venta['numero_factura'] . " | Total: $" . number_format((float)$venta['total'], 2);
        $stmtAud->bind_param("isi", $venta_id, $descAud, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();

        $conn->commit();

        echo json_encode([
            "status"  => "success",
            "message" => "La factura " . $venta['numero_factura'] . " fue anulada correctamente y el stock fue restaurado."
        ]);
        exit;
    } catch (Exception $e) {
        if ($conn) $conn->rollback();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        exit;
    }
}

// ============================================================================
// 4. EXPORTAR FACTURAS DE VENTAS A EXCEL / CSV (GET)
// ============================================================================
if (isset($_GET['accion']) && $_GET['accion'] === 'exportar_facturas') {
    $usuarioSesionId = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));
    $rol_id          = intval($_SESSION['rol_id'] ?? 1);
    $rol_nombre      = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
    $es_admin        = ($rol_id === 1 || $rol_nombre === 'administrador');

    $tipo_exportacion = trim($_GET['tipo_exportacion'] ?? 'todos');
    $caja_id          = !empty($_GET['caja_id']) ? intval($_GET['caja_id']) : 0;
    $usuario_id_filtro= !empty($_GET['usuario_id']) ? intval($_GET['usuario_id']) : 0;
    $fecha_desde      = trim($_GET['fecha_desde'] ?? '');
    $fecha_hasta      = trim($_GET['fecha_hasta'] ?? '');
    $estado_filtro    = isset($_GET['estado']) ? strtoupper(trim($_GET['estado'])) : '';

    $whereConditions = [];
    $params = [];
    $types  = "";

    // Si NO es admin, restringir estrictamente a sus propias ventas
    if (!$es_admin) {
        $whereConditions[] = "v.usuario_id = ?";
        $params[] = $usuarioSesionId;
        $types   .= "i";
    }

    if ($tipo_exportacion === 'caja' && $caja_id > 0) {
        $whereConditions[] = "v.caja_id = ?";
        $params[] = $caja_id;
        $types   .= "i";
    } elseif ($tipo_exportacion === 'usuario' && $es_admin && $usuario_id_filtro > 0) {
        $whereConditions[] = "v.usuario_id = ?";
        $params[] = $usuario_id_filtro;
        $types   .= "i";
    } elseif ($tipo_exportacion === 'fecha' && !empty($fecha_desde) && !empty($fecha_hasta)) {
        $whereConditions[] = "DATE(v.fecha) BETWEEN ? AND ?";
        $params[] = $fecha_desde;
        $params[] = $fecha_hasta;
        $types   .= "ss";
    } elseif ($tipo_exportacion === 'estado' && !empty($estado_filtro) && $estado_filtro !== 'TODOS') {
        if ($estado_filtro === 'ANULADO') {
            $whereConditions[] = "v.status IN ('ANULADO', 'CANCELADO')";
        } else {
            $whereConditions[] = "v.status NOT IN ('ANULADO', 'CANCELADO')";
        }
    }

    $whereClause = !empty($whereConditions) ? " WHERE " . implode(" AND ", $whereConditions) : "";

    $sql = "
        SELECT v.id, v.numero_factura, v.fecha, v.subtotal, v.total, v.metodo_pago, v.status, v.caja_id,
               COALESCE(c.nombre, v.cliente_nombre, 'Cliente General') AS nombre_cliente,
               COALESCE(u.nombre, 'Cajero') AS nombre_cajero,
               (
                   SELECT GROUP_CONCAT(CONCAT(COALESCE(p.nombre, 'Perfume'), IF(vp.nombre_variante IS NOT NULL, CONCAT(' (', vp.nombre_variante, ')'), ''), ' x', dv.cantidad) SEPARATOR ' | ')
                   FROM detalle_ventas dv
                   LEFT JOIN productos p ON dv.producto_id = p.id
                   LEFT JOIN variantes_producto vp ON dv.variante_id = vp.id
                   WHERE dv.venta_id = v.id
               ) AS productos_vendidos
        FROM ventas v
        LEFT JOIN clientes c ON v.cliente_id = c.id
        LEFT JOIN usuarios u ON v.usuario_id = u.id
        $whereClause
        ORDER BY v.id DESC
    ";

    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $resultado = $stmt->get_result();
    } else {
        $resultado = $conn->query($sql);
    }

    $nombreArchivo = "facturas_ventas_" . date("Y-m-d_H-i-s") . ".csv";
    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"$nombreArchivo\"");

    // BOM UTF-8 para compatibilidad directa con Microsoft Excel
    echo "\xEF\xBB\xBF";
    $salida = fopen("php://output", "w");

    // Encabezados con delimitador de punto y coma para Excel español
    fputcsv($salida, [
        "N° Factura",
        "Fecha y Hora",
        "Caja / Turno",
        "Vendedor / Cajero",
        "Cliente",
        "Método de Pago",
        "Subtotal ($)",
        "Total ($)",
        "Total (C$)",
        "Estado",
        "Detalle de Productos Vendidos"
    ], ";");

    $tasa = 36.65;
    if ($resultado) {
        while ($fila = $resultado->fetch_assoc()) {
            $totalUSD = floatval($fila['total']);
            $totalNIO = $totalUSD * $tasa;
            $subtotalUSD = floatval($fila['subtotal'] ?? $fila['total']);

            fputcsv($salida, [
                $fila['numero_factura'] ?? ('#' . $fila['id']),
                date('d/m/Y H:i:s', strtotime($fila['fecha'])),
                !empty($fila['caja_id']) ? ('Caja #' . $fila['caja_id']) : 'Sin Caja',
                $fila['nombre_cajero'] ?? '',
                $fila['nombre_cliente'] ?? 'Cliente General',
                strtoupper($fila['metodo_pago'] ?? 'EFECTIVO'),
                number_format($subtotalUSD, 2, '.', ''),
                number_format($totalUSD, 2, '.', ''),
                number_format($totalNIO, 2, '.', ''),
                strtoupper($fila['status'] ?? 'COMPLETADO'),
                $fila['productos_vendidos'] ?? ''
            ], ";");
        }
    }

    fclose($salida);
    exit;
}
?>
