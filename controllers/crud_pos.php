<?php
error_reporting(E_ALL);
@ini_set('display_errors', 0);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/mayorista_helper.php';

$tasaCambioSistema = defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62;

// Consulta rápida del historial mayorista (3+ perfumes en últimos 2 meses) para un cliente registrado
if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET['accion']) && $_GET['accion'] === 'historial_mayorista_cliente') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');
    if (!isset($_SESSION['id_usuario'])) {
        echo json_encode(["status" => "error", "message" => "Sesión no válida."]);
        exit;
    }
    $cid = intval($_GET['cliente_id'] ?? 0);
    if ($cid <= 1) {
        echo json_encode(["status" => "success", "historial" => null]);
        exit;
    }
    $mapa = obtenerHistorialMayoristaClientesPOS($conn, $cid);
    echo json_encode(["status" => "success", "historial" => $mapa[$cid] ?? null]);
    exit;
}

function obtenerCostoUnitarioRegaliaPOS($conn, $prodId, $varId = null) {
    $prodId = intval($prodId);
    $varId  = intval($varId);
    if ($varId > 0) {
        $stmt = $conn->prepare("
            SELECT COALESCE(
                NULLIF(vp.precio_compra, 0),
                (SELECT COALESCE(dc.costo_unitario_real, dc.precio_costo) FROM detalle_compras dc INNER JOIN compras c ON dc.compra_id = c.id WHERE dc.variante_id = vp.id AND c.status = 'RECIBIDO' ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
                NULLIF(p.precio_compra, 0),
                0
            ) AS costo
            FROM variantes_producto vp
            INNER JOIN productos p ON vp.producto_id = p.id
            WHERE vp.id = ? LIMIT 1
        ");
        if ($stmt) {
            $stmt->bind_param("i", $varId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            return round(floatval($row['costo'] ?? 0), 2);
        }
        return 0.00;
    }

    $stmt = $conn->prepare("
        SELECT COALESCE(
            NULLIF(p.precio_compra, 0),
            (SELECT COALESCE(dc.costo_unitario_real, dc.precio_costo) FROM detalle_compras dc INNER JOIN compras c ON dc.compra_id = c.id WHERE dc.producto_id = p.id AND dc.variante_id IS NULL AND c.status = 'RECIBIDO' ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
            0
        ) AS costo
        FROM productos p
        WHERE p.id = ? LIMIT 1
    ");
    if ($stmt) {
        $stmt->bind_param("i", $prodId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return round(floatval($row['costo'] ?? 0), 2);
    }
    return 0.00;
}

// ============================================================================
// 1. PROCESAR VENTA DESDE EL PUNTO DE VENTA (POS) - CONTADO Y CRÉDITO / FIADO
// ============================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'procesar_venta') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    global $conn;

    try {
        if (!$conn) throw new Exception("Error de conexión a la base de datos.");
        if (!isset($_SESSION['id_usuario'])) throw new Exception("Sesión expirada. Inicia sesión nuevamente.");

        $usuario_id     = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));
        $rol_id         = intval($_SESSION['rol_id'] ?? 2);
        $rol_nombre     = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
        $es_admin       = ($rol_id === 1 || $rol_nombre === 'administrador' || $rol_nombre === 'admin');
        $exigirCajaAdm  = obtenerExigirCajaAdmin($conn);

        $cliente_id     = intval($_POST['cliente_id'] ?? 1);
        if ($cliente_id <= 0) $cliente_id = 1;

        $tipo_venta     = strtoupper(trim($_POST['tipo_venta'] ?? 'CONTADO'));
        if (!in_array($tipo_venta, ['CONTADO', 'CREDITO'])) {
            $tipo_venta = 'CONTADO';
        }

        $metodo_pago    = strtoupper(trim($_POST['metodo_pago'] ?? 'EFECTIVO'));
        $moneda_pago    = strtoupper(trim($_POST['moneda_pago'] ?? 'NIO'));
        if (!in_array($moneda_pago, ['NIO', 'USD'])) $moneda_pago = 'NIO';

        $es_mayorista   = !empty($_POST['es_mayorista']) ? 1 : 0;
        $monto_recibido = round(floatval($_POST['monto_recibido'] ?? 0), 2);
        $prima_inicial  = round(floatval($_POST['prima_inicial'] ?? 0), 2);
        $prima_original = round(floatval($_POST['prima_original'] ?? $prima_inicial), 2);
        $fecha_prox_pago = trim($_POST['fecha_proximo_pago'] ?? '');
        $notas_venta    = trim($_POST['notas'] ?? '');
        $carrito        = json_decode($_POST['carrito'] ?? '[]', true);

        if (empty($carrito) || !is_array($carrito)) {
            throw new Exception("El ticket de venta está vacío.");
        }

        // Buscar caja abierta según rol:
        // - Vendedor: obligatoriamente su propia caja abierta
        // - Admin: usa su caja abierta (o la de otro admin si abrieron turno de tienda); si no hay y exigir_caja_admin=0, guarda con caja_id = NULL
        $caja_id = null;
        if ($es_admin) {
            $stmtCaja = $conn->prepare("
                SELECT c.id
                FROM cajas c
                INNER JOIN usuarios u ON c.usuario_id = u.id
                WHERE c.status = 'ABIERTA' AND u.rol_id = 1
                ORDER BY CASE WHEN c.usuario_id = ? THEN 0 ELSE 1 END, c.id DESC
                LIMIT 1
            ");
        } else {
            $stmtCaja = $conn->prepare("SELECT id FROM cajas WHERE status = 'ABIERTA' AND usuario_id = ? ORDER BY id DESC LIMIT 1");
        }
        if ($stmtCaja) {
            $stmtCaja->bind_param("i", $usuario_id);
            $stmtCaja->execute();
            $resCaja = $stmtCaja->get_result()->fetch_assoc();
            if ($resCaja) {
                $caja_id = intval($resCaja['id']);
            }
            $stmtCaja->close();
        }

        $requiereCaja = (!$es_admin || $exigirCajaAdm);
        if (!$caja_id && $requiereCaja) {
            throw new Exception("No se puede realizar la venta porque la caja está cerrada. Abre un turno en Caja y Turnos primero.");
        }

        // Verificar cliente válido
        $stmtCli = $conn->prepare("SELECT id, nombre, telefono, activo, permite_credito, limite_credito, tipo_dia_pago, dia_pago FROM clientes WHERE id = ? LIMIT 1");
        $stmtCli->bind_param("i", $cliente_id);
        $stmtCli->execute();
        $clienteData = $stmtCli->get_result()->fetch_assoc();
        $stmtCli->close();

        if (!$clienteData || intval($clienteData['activo']) !== 1) {
            throw new Exception("El cliente seleccionado no existe o está inactivo.");
        }
        $cliente_nombre = $clienteData['nombre'];

        // Prevención estricta de doble clic / solicitudes concurrentes duplicadas
        $hashVenta = md5(json_encode($carrito) . '_' . $tipo_venta . '_' . $cliente_id . '_' . $monto_recibido . '_' . $prima_inicial . '_' . $usuario_id);
        $ahoraVenta = microtime(true);
        if (isset($_SESSION['pos_ultimo_hash']) && $_SESSION['pos_ultimo_hash'] === $hashVenta && ($ahoraVenta - ($_SESSION['pos_ultimo_tiempo'] ?? 0)) < 2.5) {
            throw new Exception("Esta venta ya se está procesando. Por favor espera un momento.");
        }
        $_SESSION['pos_ultimo_hash'] = $hashVenta;
        $_SESSION['pos_ultimo_tiempo'] = $ahoraVenta;

        $conn->begin_transaction();

        // Validar stock real (de producto base o variante), permisos de regalía y calcular subtotal
        $subtotalVenta  = 0;
        $tieneMayoristaEnCarrito = false;
        $stockUsadoPorClave = [];
        $itemsNormalizados  = [];

        $stmtCheckStockProd = $conn->prepare("SELECT stock_actual, nombre, precio_venta, precio_mayorista FROM productos WHERE id = ? AND activo = 1 FOR UPDATE");
        $stmtCheckStockVar  = $conn->prepare("SELECT stock_actual, nombre_variante, precio_venta, precio_mayorista FROM variantes_producto WHERE id = ? AND activo = 1 FOR UPDATE");
        $stmtCheckPromoReg  = $conn->prepare("
            SELECT id, nombre
            FROM promociones_regalias
            WHERE id = ? AND activo = 1
              AND (fecha_inicio IS NULL OR fecha_inicio <= NOW())
              AND (fecha_fin IS NULL OR fecha_fin >= NOW())
            LIMIT 1
        ");

        foreach ($carrito as $item) {
            $prod_id      = intval($item['producto_id'] ?? ($item['id'] ?? 0));
            $variante_id  = !empty($item['variante_id']) ? intval($item['variante_id']) : 0;
            $cantidad     = intval($item['cantidad'] ?? 0);
            $es_regalia   = (!empty($item['es_regalia']) || strtoupper(trim($item['tipo_precio'] ?? '')) === 'REGALIA');
            $promo_reg_id = ($es_regalia && !empty($item['promocion_regalia_id'])) ? intval($item['promocion_regalia_id']) : null;
            $motivo_reg   = trim($item['motivo_regalia'] ?? '');

            if ($cantidad <= 0) throw new Exception("Cantidad inválida en uno de los productos.");

            if ($es_regalia) {
                $tipo_precio_item = 'REGALIA';
                if ($promo_reg_id && $promo_reg_id > 0) {
                    $stmtCheckPromoReg->bind_param("i", $promo_reg_id);
                    $stmtCheckPromoReg->execute();
                    $promoRow = $stmtCheckPromoReg->get_result()->fetch_assoc();
                    if (!$promoRow) {
                        throw new Exception("La promoción de regalía aplicada ya no está activa o expiró.");
                    }
                    if ($motivo_reg === '') {
                        $motivo_reg = 'Promoción: ' . $promoRow['nombre'];
                    }
                } else {
                    if (!$es_admin) {
                        throw new Exception("Solo un administrador puede agregar regalías manuales en el ticket.");
                    }
                    $promo_reg_id = null;
                    if ($motivo_reg === '') {
                        $motivo_reg = 'Cortesía en venta POS';
                    }
                }
            } else {
                $tipo_precio_item = (!empty($item['tipo_precio']) && $item['tipo_precio'] === 'MAYORISTA') ? 'MAYORISTA' : 'DETALLE';
                if ($tipo_precio_item === 'MAYORISTA') {
                    $tieneMayoristaEnCarrito = true;
                }
            }

            $claveStock = ($variante_id > 0) ? ("var_" . $variante_id) : ("prod_" . $prod_id);
            $acumulado  = ($stockUsadoPorClave[$claveStock] ?? 0) + $cantidad;

            if ($variante_id > 0) {
                $stmtCheckStockVar->bind_param("i", $variante_id);
                $stmtCheckStockVar->execute();
                $vData = $stmtCheckStockVar->get_result()->fetch_assoc();

                if (!$vData) {
                    throw new Exception("La variante seleccionada ya no está disponible.");
                }
                if (intval($vData['stock_actual']) < $acumulado) {
                    throw new Exception("Stock insuficiente para la variante '{$vData['nombre_variante']}'. Disponible: {$vData['stock_actual']} uds.");
                }
                $nombreItemReal = $vData['nombre_variante'];
                if ($es_regalia) {
                    $precioUnitario = 0.00;
                } else {
                    $precioItem = floatval($item['precio'] ?? 0);
                    if ($precioItem > 0) {
                        $precioUnitario = $precioItem;
                    } else {
                        $precioUnitario = ($tipo_precio_item === 'MAYORISTA' && !empty($vData['precio_mayorista']) && floatval($vData['precio_mayorista']) > 0)
                            ? floatval($vData['precio_mayorista'])
                            : floatval($vData['precio_venta']);
                    }
                }
            } else {
                $stmtCheckStockProd->bind_param("i", $prod_id);
                $stmtCheckStockProd->execute();
                $pData = $stmtCheckStockProd->get_result()->fetch_assoc();

                if (!$pData) {
                    throw new Exception("El perfume seleccionado ya no está disponible.");
                }
                if (intval($pData['stock_actual']) < $acumulado) {
                    throw new Exception("Stock insuficiente para '{$pData['nombre']}'. Disponible: {$pData['stock_actual']} uds.");
                }
                $nombreItemReal = $pData['nombre'];
                if ($es_regalia) {
                    $precioUnitario = 0.00;
                } else {
                    $precioItem = floatval($item['precio'] ?? 0);
                    if ($precioItem > 0) {
                        $precioUnitario = $precioItem;
                    } else {
                        $precioUnitario = ($tipo_precio_item === 'MAYORISTA' && !empty($pData['precio_mayorista']) && floatval($pData['precio_mayorista']) > 0)
                            ? floatval($pData['precio_mayorista'])
                            : floatval($pData['precio_venta']);
                    }
                }
            }

            $stockUsadoPorClave[$claveStock] = $acumulado;
            if (!$es_regalia) {
                $subtotalVenta += ($precioUnitario * $cantidad);
            }

            $itemsNormalizados[] = [
                'producto_id'          => $prod_id,
                'variante_id'          => ($variante_id > 0) ? $variante_id : null,
                'cantidad'             => $cantidad,
                'precio'               => round($precioUnitario, 2),
                'tipo_precio'          => $tipo_precio_item,
                'es_regalia'           => $es_regalia,
                'promocion_regalia_id' => $promo_reg_id,
                'motivo_regalia'       => $motivo_reg,
                'nombre'               => !empty($item['nombre']) ? trim($item['nombre']) : $nombreItemReal
            ];
        }
        $stmtCheckStockProd->close();
        $stmtCheckStockVar->close();
        $stmtCheckPromoReg->close();

        $ivaVenta   = 0.00;
        $totalVenta = round($subtotalVenta, 2);

        if ($totalVenta <= 0) {
            throw new Exception("El total de la venta es C$ 0.00. Si deseas entregar muestras o perfumes gratis sin venta, usa el módulo Regalías → Regalar Sin Venta.");
        }

        // Reglas según tipo de venta: CONTADO vs CREDITO
        $estado_pago     = 'PAGADO';
        $monto_pagado    = $totalVenta;
        $saldo_pendiente = 0.00;
        $cambioDevuelto  = 0.00;
        $fechaProxSQL    = null;

        if ($tipo_venta === 'CREDITO') {
            if ($cliente_id === 1) {
                throw new Exception("No se puede fiar a 'Cliente General'. Selecciona un cliente registrado.");
            }
            if (intval($clienteData['permite_credito']) !== 1) {
                throw new Exception("El cliente '{$cliente_nombre}' no tiene crédito habilitado. Un administrador debe autorizarlo en el módulo de Clientes.");
            }

            if ($prima_inicial < 0) {
                throw new Exception("La prima inicial no puede ser negativa.");
            }
            if ($prima_inicial + 0.009 >= $totalVenta) {
                throw new Exception("La prima ingresada (C$ " . number_format($prima_inicial, 2) . ") cubre o supera el total de la venta. Regístrala como venta de Contado.");
            }

            $saldo_pendiente = round($totalVenta - $prima_inicial, 2);
            $monto_pagado    = round($prima_inicial, 2);
            $estado_pago     = ($prima_inicial > 0) ? 'PARCIAL' : 'PENDIENTE';
            $metodo_pago     = 'CREDITO';
            $monto_recibido  = $monto_pagado;
            $cambioDevuelto  = 0.00;

            // Validar tope máximo SOLO si el cliente tiene un límite configurado (NULL = sin límite)
            if ($clienteData['limite_credito'] !== null && $clienteData['limite_credito'] !== '' && floatval($clienteData['limite_credito']) > 0) {
                $limiteCli = floatval($clienteData['limite_credito']);
                $stmtDeuda = $conn->prepare("
                    SELECT COALESCE(SUM(saldo_pendiente), 0) AS deuda_actual
                    FROM ventas
                    WHERE cliente_id = ? AND tipo_venta = 'CREDITO' AND status NOT IN ('ANULADO', 'CANCELADO') AND saldo_pendiente > 0
                ");
                $stmtDeuda->bind_param("i", $cliente_id);
                $stmtDeuda->execute();
                $deudaActual = floatval($stmtDeuda->get_result()->fetch_assoc()['deuda_actual'] ?? 0);
                $stmtDeuda->close();

                if (($deudaActual + $saldo_pendiente) > ($limiteCli + 0.009)) {
                    $disponible = max(0, $limiteCli - $deudaActual);
                    throw new Exception(
                        "Esta venta excede el tope de crédito de {$cliente_nombre}. " .
                        "Tope: C$ " . number_format($limiteCli, 2) .
                        " | Deuda actual: C$ " . number_format($deudaActual, 2) .
                        " | Disponible: C$ " . number_format($disponible, 2) . "."
                    );
                }
            }

            // Si el cliente tiene pagos FLEXIBLES, nunca se asigna fecha fija de pago
            $tipoDiaCliente = strtoupper(trim($clienteData['tipo_dia_pago'] ?? 'FLEXIBLE'));
            if ($tipoDiaCliente === 'FLEXIBLE') {
                $fechaProxSQL = null;
            } elseif ($fecha_prox_pago !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_prox_pago)) {
                $fechaProxSQL = $fecha_prox_pago;
            }
        } else {
            // CONTADO
            if ($monto_recibido + 0.009 < $totalVenta) {
                throw new Exception("El monto recibido (C$ " . number_format($monto_recibido, 2) . ") es menor al total a pagar (C$ " . number_format($totalVenta, 2) . ").");
            }
            $cambioDevuelto = max(0, round($monto_recibido - $totalVenta, 2));
            if (!in_array($metodo_pago, ['EFECTIVO', 'TRANSFERENCIA', 'TARJETA', 'MIXTO'])) {
                $metodo_pago = 'EFECTIVO';
            }
        }

        // Si algún ítem se cobró a mayorista o la venta global es mayorista, marcar la venta
        $venta_es_mayorista = ($es_mayorista || $tieneMayoristaEnCarrito) ? 1 : 0;

        // Generar correlativo de factura
        $numActual = $conn->query("SELECT COUNT(*) + 1 AS num FROM ventas")->fetch_assoc()['num'] ?? 1;
        $correlativo = "FAC-VEN-" . date("Y") . "-" . str_pad($numActual, 4, '0', STR_PAD_LEFT);

        // Insertar Venta
        $sqlVenta = "
            INSERT INTO ventas (
                numero_factura, usuario_id, caja_id, cliente_id, cliente_nombre,
                total, subtotal, metodo_pago, tipo_venta, estado_pago,
                monto_pagado, saldo_pendiente, fecha_proximo_pago,
                es_mayorista, monto_recibido, cambio_devuelto, notas, status, fecha
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'COMPLETADO', NOW())
        ";
        $stmtVenta = $conn->prepare($sqlVenta);
        $stmtVenta->bind_param(
            "siiisddsssddsidds",
            $correlativo,
            $usuario_id,
            $caja_id,
            $cliente_id,
            $cliente_nombre,
            $totalVenta,
            $subtotalVenta,
            $metodo_pago,
            $tipo_venta,
            $estado_pago,
            $monto_pagado,
            $saldo_pendiente,
            $fechaProxSQL,
            $venta_es_mayorista,
            $monto_recibido,
            $cambioDevuelto,
            $notas_venta
        );
        $stmtVenta->execute();
        $venta_id = $conn->insert_id;
        $stmtVenta->close();

        // Si es venta al crédito y hubo prima inicial > 0, registrarla en abonos_credito para que cuadre en caja
        if ($tipo_venta === 'CREDITO' && $prima_inicial > 0) {
            $notaPrima = "Prima inicial en venta POS ($correlativo)" . ($notas_venta !== '' ? " - $notas_venta" : "");
            $stmtPrima = $conn->prepare("
                INSERT INTO abonos_credito (
                    venta_id, cliente_id, caja_id, usuario_id, monto, metodo_pago,
                    moneda, monto_original, es_prima, saldo_anterior, saldo_nuevo, notas, status, fecha
                ) VALUES (?, ?, ?, ?, ?, 'EFECTIVO', ?, ?, 1, ?, ?, ?, 'ACTIVO', NOW())
            ");
            $stmtPrima->bind_param(
                "iiiidsddds",
                $venta_id,
                $cliente_id,
                $caja_id,
                $usuario_id,
                $prima_inicial,
                $moneda_pago,
                $prima_original,
                $totalVenta,
                $saldo_pendiente,
                $notaPrima
            );
            $stmtPrima->execute();
            $stmtPrima->close();
        }

        // Verificar si detalle_ventas tiene la columna costo_unitario (compatibilidad segura en hosting)
        $tieneColCostoDet = false;
        $chkColCosto = @$conn->query("SHOW COLUMNS FROM detalle_ventas LIKE 'costo_unitario'");
        if ($chkColCosto && $chkColCosto->num_rows > 0) {
            $tieneColCostoDet = true;
        }

        // Detalle, descuento de stock (producto base o variante), registro de regalías y kardex
        $stmtDetalle = $tieneColCostoDet
            ? $conn->prepare("INSERT INTO detalle_ventas (venta_id, producto_id, variante_id, cantidad, precio_venta_final, costo_unitario, tipo_precio, promocion_regalia_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
            : $conn->prepare("INSERT INTO detalle_ventas (venta_id, producto_id, variante_id, cantidad, precio_venta_final, tipo_precio, promocion_regalia_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmtDescontarProd = $conn->prepare("UPDATE productos SET stock_actual = stock_actual - ? WHERE id = ?");
        $stmtDescontarVar  = $conn->prepare("UPDATE variantes_producto SET stock_actual = stock_actual - ? WHERE id = ?");
        $stmtKardex        = $conn->prepare("INSERT INTO movimientos_productos (producto_id, usuario_id, tipo_movimiento, cantidad_cambio, notas, fecha) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmtRegalia       = $conn->prepare("
            INSERT INTO regalias (
                origen, venta_id, promocion_regalia_id, producto_id, variante_id,
                cantidad, costo_unitario, costo_total, cliente_id, destinatario,
                motivo, notas, usuario_id, status, fecha
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVO', NOW())
        ");

        $nombresVendidos = [];
        foreach ($itemsNormalizados as $item) {
            $prod_id      = $item['producto_id'];
            $variante_id  = $item['variante_id'];
            $cantidad     = $item['cantidad'];
            $precio       = $item['precio'];
            $tipo_precio  = $item['tipo_precio'];
            $es_regalia   = $item['es_regalia'];
            $promo_reg_id = $item['promocion_regalia_id'];
            $cantNegativa = -$cantidad;
            $costoUnitItem = obtenerCostoUnitarioRegaliaPOS($conn, $prod_id, $variante_id);

            if (!empty($item['nombre'])) {
                $nombresVendidos[] = $es_regalia ? ($item['nombre'] . ' [Regalía]') : $item['nombre'];
            }

            if ($tieneColCostoDet) {
                $stmtDetalle->bind_param("iiiiddsi", $venta_id, $prod_id, $variante_id, $cantidad, $precio, $costoUnitItem, $tipo_precio, $promo_reg_id);
            } else {
                $stmtDetalle->bind_param("iiiidsi", $venta_id, $prod_id, $variante_id, $cantidad, $precio, $tipo_precio, $promo_reg_id);
            }
            $stmtDetalle->execute();

            $etiquetaTipo = $es_regalia
                ? ($promo_reg_id ? 'Regalía Promo POS' : 'Regalía Cortesía POS')
                : (($tipo_venta === 'CREDITO') ? 'Venta Crédito POS' : 'Venta POS');
            $tipoMovKardex = $es_regalia ? 'REGALIA' : 'VENTA';

            if (!empty($variante_id) && $variante_id > 0) {
                $stmtDescontarVar->bind_param("ii", $cantidad, $variante_id);
                $stmtDescontarVar->execute();
                $notaKardex = "Salida por $etiquetaTipo (Variante #$variante_id): $correlativo";
            } else {
                $stmtDescontarProd->bind_param("ii", $cantidad, $prod_id);
                $stmtDescontarProd->execute();
                $notaKardex = "Salida por $etiquetaTipo: $correlativo";
            }

            $stmtKardex->bind_param("iisis", $prod_id, $usuario_id, $tipoMovKardex, $cantNegativa, $notaKardex);
            $stmtKardex->execute();

            // Si el ítem es regalía (por promoción o cortesía en venta), registrar en tabla regalias
            if ($es_regalia) {
                $origenReg  = ($promo_reg_id && $promo_reg_id > 0) ? 'PROMOCION' : 'CORTESIA_VENTA';
                $costoUnit  = obtenerCostoUnitarioRegaliaPOS($conn, $prod_id, $variante_id);
                $costoTotal = round($costoUnit * $cantidad, 2);
                $motivoReg  = $item['motivo_regalia'] !== '' ? $item['motivo_regalia'] : ($origenReg === 'PROMOCION' ? 'Promoción con regalía' : 'Cortesía en venta POS');
                $notaReg    = "Incluida en factura $correlativo";

                $stmtRegalia->bind_param(
                    "siiiiiddisssi",
                    $origenReg,
                    $venta_id,
                    $promo_reg_id,
                    $prod_id,
                    $variante_id,
                    $cantidad,
                    $costoUnit,
                    $costoTotal,
                    $cliente_id,
                    $cliente_nombre,
                    $motivoReg,
                    $notaReg,
                    $usuario_id
                );
                $stmtRegalia->execute();
            }
        }

        $stmtDetalle->close();
        $stmtDescontarProd->close();
        $stmtDescontarVar->close();
        $stmtKardex->close();
        $stmtRegalia->close();

        // Auditoría
        $listaNombresAudit = !empty($nombresVendidos) ? implode(', ', array_unique($nombresVendidos)) : $correlativo;
        $campoAud = ($tipo_venta === 'CREDITO') ? 'Venta al crédito' : 'Venta exitosa';
        $descAuditoria = "Cliente: $cliente_nombre | Productos: $listaNombresAudit | Factura: $correlativo | Total: C$ " . number_format($totalVenta, 2);
        if ($tipo_venta === 'CREDITO') {
            $descAuditoria .= " | Prima: C$ " . number_format($prima_inicial, 2) . " | Saldo: C$ " . number_format($saldo_pendiente, 2);
        }
        $stmtAuditoria = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('ventas', ?, ?, NULL, ?, ?, NOW())");
        $stmtAuditoria->bind_param("issi", $venta_id, $campoAud, $descAuditoria, $usuario_id);
        $stmtAuditoria->execute();
        $stmtAuditoria->close();

        $conn->commit();

        echo json_encode([
            "status"             => "success",
            "message"            => ($tipo_venta === 'CREDITO') ? "Venta al crédito registrada con éxito." : "Venta realizada con éxito.",
            "venta_id"           => $venta_id,
            "factura"            => $correlativo,
            "cliente_id"         => $cliente_id,
            "cliente_nombre"     => $cliente_nombre,
            "tipo_venta"         => $tipo_venta,
            "estado_pago"        => $estado_pago,
            "subtotal"           => $subtotalVenta,
            "iva"                => $ivaVenta,
            "total"              => $totalVenta,
            "recibido"           => $monto_recibido,
            "prima"              => $prima_inicial,
            "saldo_pendiente"    => $saldo_pendiente,
            "fecha_proximo_pago" => $fechaProxSQL ? date('d/m/Y', strtotime($fechaProxSQL)) : 'Flexible',
            "cambio"             => $cambioDevuelto,
            "metodo_pago"        => $metodo_pago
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
        SELECT v.*,
               COALESCE(u.nombre, 'Cajero') AS cajero_nombre,
               COALESCE(c.nombre, v.cliente_nombre, 'Cliente General') AS cliente_real,
               COALESCE(c.telefono, '') AS cliente_telefono
        FROM ventas v
        LEFT JOIN usuarios u ON v.usuario_id = u.id
        LEFT JOIN clientes c ON v.cliente_id = c.id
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
               dv.promocion_regalia_id,
               COALESCE(pr.nombre, '') AS promo_regalia_nombre,
               COALESCE(vp.nombre_variante, p.nombre, 'Perfume') AS nombre, 
               COALESCE(vp.sku_variante, p.sku, 'S/N') AS sku
        FROM detalle_ventas dv
        LEFT JOIN productos p ON dv.producto_id = p.id
        LEFT JOIN variantes_producto vp ON dv.variante_id = vp.id
        LEFT JOIN promociones_regalias pr ON dv.promocion_regalia_id = pr.id
        WHERE dv.venta_id = ?
    ");
    $stmtDet->bind_param("i", $venta_id);
    $stmtDet->execute();
    $resDet = $stmtDet->get_result();

    $items = [];
    while ($row = $resDet->fetch_assoc()) {
        $items[] = [
            'cantidad'             => intval($row['cantidad']),
            'precio'               => floatval($row['precio']),
            'tipo_precio'          => $row['tipo_precio'] ?? 'DETALLE',
            'promocion_regalia_id' => !empty($row['promocion_regalia_id']) ? intval($row['promocion_regalia_id']) : null,
            'promo_regalia_nombre' => $row['promo_regalia_nombre'] ?? '',
            'nombre'               => $row['nombre'] ?? 'Perfume',
            'sku'                  => $row['sku'] ?? 'S/N'
        ];
    }
    $stmtDet->close();

    // Si es venta al crédito, incluir historial de abonos
    $abonos = [];
    if (($venta['tipo_venta'] ?? 'CONTADO') === 'CREDITO') {
        $stmtAb = $conn->prepare("
            SELECT a.id, a.monto, a.es_prima, a.saldo_anterior, a.saldo_nuevo, a.notas, a.status, a.fecha,
                   COALESCE(u.nombre, 'Cajero') AS usuario_nombre
            FROM abonos_credito a
            LEFT JOIN usuarios u ON a.usuario_id = u.id
            WHERE a.venta_id = ?
            ORDER BY a.id ASC
        ");
        $stmtAb->bind_param("i", $venta_id);
        $stmtAb->execute();
        $resAb = $stmtAb->get_result();
        while ($ab = $resAb->fetch_assoc()) {
            $abonos[] = [
                'id'             => intval($ab['id']),
                'monto'          => floatval($ab['monto']),
                'es_prima'       => intval($ab['es_prima']) === 1,
                'saldo_anterior' => floatval($ab['saldo_anterior']),
                'saldo_nuevo'    => floatval($ab['saldo_nuevo']),
                'notas'          => $ab['notas'] ?? '',
                'status'         => $ab['status'],
                'usuario'        => $ab['usuario_nombre'],
                'fecha'          => date('d/m/Y h:i A', strtotime($ab['fecha']))
            ];
        }
        $stmtAb->close();
    }

    echo json_encode([
        "status"  => "success",
        "factura" => [
            "id"                 => intval($venta['id']),
            "numero_factura"     => $venta['numero_factura'],
            "fecha"              => date('Y-m-d', strtotime($venta['fecha'])),
            "hora"               => date('h:i:s A', strtotime($venta['fecha'])),
            "fecha_legible"      => date('d/m/Y h:i A', strtotime($venta['fecha'])),
            "cajero"             => $venta['cajero_nombre'],
            "cliente"            => $venta['cliente_real'],
            "cliente_telefono"   => $venta['cliente_telefono'],
            "metodo_pago"        => $venta['metodo_pago'] ?? 'EFECTIVO',
            "tipo_venta"         => $venta['tipo_venta'] ?? 'CONTADO',
            "estado_pago"        => $venta['estado_pago'] ?? 'PAGADO',
            "monto_pagado"       => floatval($venta['monto_pagado'] ?? $venta['total']),
            "saldo_pendiente"    => floatval($venta['saldo_pendiente'] ?? 0),
            "fecha_proximo_pago" => !empty($venta['fecha_proximo_pago']) ? date('d/m/Y', strtotime($venta['fecha_proximo_pago'])) : 'Flexible',
            "notas"              => $venta['notas'] ?? '',
            "subtotal"           => floatval($venta['subtotal'] ?? $venta['total']),
            "total"              => floatval($venta['total']),
            "monto_recibido"     => floatval($venta['monto_recibido'] ?? $venta['total']),
            "cambio"             => floatval($venta['cambio_devuelto'] ?? 0),
            "estado"             => $venta['status'] ?? 'COMPLETADO'
        ],
        "items"  => $items,
        "abonos" => $abonos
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
        $rol_id     = intval($_SESSION['rol_id'] ?? 2);
        $rol_nombre = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
        $es_admin   = ($rol_id === 1 || $rol_nombre === 'administrador' || $rol_nombre === 'admin');

        if ($venta_id <= 0) {
            throw new Exception("ID de factura inválido.");
        }

        $conn->begin_transaction();

        $stmtV = $conn->prepare("SELECT id, numero_factura, total, status, tipo_venta, saldo_pendiente FROM ventas WHERE id = ? FOR UPDATE");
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
        if (($venta['tipo_venta'] ?? 'CONTADO') === 'CREDITO' && !$es_admin) {
            throw new Exception("Solo un administrador puede anular una factura de venta al crédito.");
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

        // Si era venta al crédito, anular también sus abonos/primas y dejar saldo en 0
        if (($venta['tipo_venta'] ?? 'CONTADO') === 'CREDITO') {
            $stmtAnularAb = $conn->prepare("UPDATE abonos_credito SET status = 'ANULADO' WHERE venta_id = ?");
            $stmtAnularAb->bind_param("i", $venta_id);
            $stmtAnularAb->execute();
            $stmtAnularAb->close();
        }

        // Si la venta incluía regalías (promoción o cortesía), marcarlas como ANULADO (su stock ya fue restaurado arriba)
        $stmtAnularReg = $conn->prepare("UPDATE regalias SET status = 'ANULADO' WHERE venta_id = ?");
        if ($stmtAnularReg) {
            $stmtAnularReg->bind_param("i", $venta_id);
            $stmtAnularReg->execute();
            $stmtAnularReg->close();
        }

        // Actualizar estado de la venta a ANULADO
        $stmtUpd = $conn->prepare("UPDATE ventas SET status = 'ANULADO', saldo_pendiente = 0.00 WHERE id = ?");
        $stmtUpd->bind_param("i", $venta_id);
        $stmtUpd->execute();
        $stmtUpd->close();

        // Registrar en auditoría
        $listaProd = !empty($nombresProductos) ? implode(', ', array_unique($nombresProductos)) : $venta['numero_factura'];
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('ventas', ?, 'Venta anulada', 'COMPLETADO', ?, ?, NOW())");
        $descAud = "Productos: $listaProd | Factura anulada: " . $venta['numero_factura'] . " | Total: C$ " . number_format((float)$venta['total'], 2);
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
    $es_admin        = ($rol_id === 1 || $rol_nombre === 'administrador' || $rol_nombre === 'admin');

    $tipo_exportacion = trim($_GET['tipo_exportacion'] ?? 'todos');
    $caja_id          = !empty($_GET['caja_id']) ? intval($_GET['caja_id']) : 0;
    $usuario_id_filtro= !empty($_GET['usuario_id']) ? intval($_GET['usuario_id']) : 0;
    $fecha_desde      = trim($_GET['fecha_desde'] ?? '');
    $fecha_hasta      = trim($_GET['fecha_hasta'] ?? '');
    $estado_filtro    = isset($_GET['estado']) ? strtoupper(trim($_GET['estado'])) : '';

    $whereConditions = [];
    $params = [];
    $types  = "";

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
        } elseif ($estado_filtro === 'CREDITO') {
            $whereConditions[] = "v.tipo_venta = 'CREDITO' AND v.status NOT IN ('ANULADO', 'CANCELADO')";
        } else {
            $whereConditions[] = "v.status NOT IN ('ANULADO', 'CANCELADO')";
        }
    }

    $whereClause = !empty($whereConditions) ? " WHERE " . implode(" AND ", $whereConditions) : "";

    $sql = "
        SELECT v.id, v.numero_factura, v.fecha, v.subtotal, v.total, v.metodo_pago,
               v.tipo_venta, v.estado_pago, v.monto_pagado, v.saldo_pendiente, v.status, v.caja_id,
               COALESCE(c.nombre, v.cliente_nombre, 'Cliente General') AS nombre_cliente,
               COALESCE(u.nombre, 'Cajero') AS nombre_cajero,
               (
                   SELECT GROUP_CONCAT(CONCAT(COALESCE(p.nombre, 'Perfume'), IF(vp.nombre_variante IS NOT NULL, CONCAT(' (', vp.nombre_variante, ')'), ''), IF(dv.tipo_precio = 'REGALIA', ' [REGALÍA]', ''), ' x', dv.cantidad) SEPARATOR ' | ')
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

    echo "\xEF\xBB\xBF";
    $salida = fopen("php://output", "w");

    fputcsv($salida, [
        "N° Factura",
        "Fecha y Hora",
        "Caja / Turno",
        "Vendedor / Cajero",
        "Cliente",
        "Tipo Venta",
        "Método de Pago",
        "Subtotal (C$)",
        "Total (C$)",
        "Equivalente ($ USD)",
        "Pagado (C$)",
        "Saldo Pendiente (C$)",
        "Estado Pago",
        "Estado Factura",
        "Detalle de Productos Vendidos"
    ], ";");

    $tasa = $tasaCambioSistema;
    if ($resultado) {
        while ($fila = $resultado->fetch_assoc()) {
            $totalNIO    = floatval($fila['total']);
            $totalUSD    = $totalNIO / $tasa;
            $subtotalNIO = floatval($fila['subtotal'] ?? $fila['total']);

            fputcsv($salida, [
                $fila['numero_factura'] ?? ('#' . $fila['id']),
                date('d/m/Y H:i:s', strtotime($fila['fecha'])),
                !empty($fila['caja_id']) ? ('Caja #' . $fila['caja_id']) : 'Venta Directa (Admin)',
                $fila['nombre_cajero'] ?? '',
                $fila['nombre_cliente'] ?? 'Cliente General',
                strtoupper($fila['tipo_venta'] ?? 'CONTADO'),
                strtoupper($fila['metodo_pago'] ?? 'EFECTIVO'),
                number_format($subtotalNIO, 2, '.', ''),
                number_format($totalNIO, 2, '.', ''),
                number_format($totalUSD, 2, '.', ''),
                number_format(floatval($fila['monto_pagado'] ?? $totalNIO), 2, '.', ''),
                number_format(floatval($fila['saldo_pendiente'] ?? 0), 2, '.', ''),
                strtoupper($fila['estado_pago'] ?? 'PAGADO'),
                strtoupper($fila['status'] ?? 'COMPLETADO'),
                $fila['productos_vendidos'] ?? ''
            ], ";");
        }
    }

    fclose($salida);
    exit;
}
?>
