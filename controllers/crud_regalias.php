<?php
error_reporting(E_ALL);
@ini_set('display_errors', 0);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');
    echo json_encode(["status" => "error", "message" => "Sesión no válida. Inicia sesión nuevamente."]);
    exit;
}

$tasaCambio = defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62;
$usuario_id = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));
$rol_id     = intval($_SESSION['rol_id'] ?? 2);
$rol_nombre = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
$es_admin   = ($rol_id === 1 || $rol_nombre === 'administrador' || $rol_nombre === 'admin');

$accion = $_REQUEST['accion'] ?? '';

if (!function_exists('asegurarColumnasReposicionRegalias')) {
    function asegurarColumnasReposicionRegalias($conn) {
        static $verificado = false;
        if ($verificado) return;
        $verificado = true;

        $chk = @$conn->query("SHOW COLUMNS FROM regalias LIKE 'costo_repuesto'");
        if ($chk && $chk->num_rows === 0) {
            @$conn->query("
                ALTER TABLE regalias
                    ADD COLUMN costo_repuesto TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
                    ADD COLUMN deudor_usuario_id INT(11) NULL DEFAULT NULL AFTER costo_repuesto,
                    ADD COLUMN fecha_reposicion DATETIME NULL DEFAULT NULL AFTER deudor_usuario_id
            ");
        }
    }
}
asegurarColumnasReposicionRegalias($conn);

function registrarIngresoReposicionCaja($conn, $usuarioId, $monto, $concepto) {
    $monto = round(floatval($monto), 2);
    if ($monto <= 0) {
        return ['registrado' => false, 'caja_id' => 0];
    }

    // Buscar caja abierta (priorizar la del usuario actual; si no, cualquier caja abierta de un admin)
    $cajaId = 0;
    $stPropia = $conn->prepare("SELECT id FROM cajas WHERE status = 'ABIERTA' AND usuario_id = ? ORDER BY id DESC LIMIT 1");
    if ($stPropia) {
        $stPropia->bind_param("i", $usuarioId);
        $stPropia->execute();
        $rowC = $stPropia->get_result()->fetch_assoc();
        $stPropia->close();
        if ($rowC) $cajaId = intval($rowC['id']);
    }

    if ($cajaId <= 0) {
        $resC = @$conn->query("
            SELECT c.id
            FROM cajas c
            INNER JOIN usuarios u ON c.usuario_id = u.id
            WHERE c.status = 'ABIERTA' AND u.rol_id = 1
            ORDER BY c.id DESC
            LIMIT 1
        ");
        if ($resC && $rowC = $resC->fetch_assoc()) {
            $cajaId = intval($rowC['id']);
        }
    }

    if ($cajaId <= 0) {
        return ['registrado' => false, 'caja_id' => 0];
    }

    $conceptoLimpio = mb_substr(trim($concepto), 0, 250, 'UTF-8');
    $fechaAhora     = date('Y-m-d H:i:s');
    $stMov = $conn->prepare("INSERT INTO movimientos_caja (caja_id, usuario_id, tipo, monto, concepto, fecha) VALUES (?, ?, 'INGRESO', ?, ?, ?)");
    if (!$stMov) {
        return ['registrado' => false, 'caja_id' => 0];
    }
    $stMov->bind_param("iidss", $cajaId, $usuarioId, $monto, $conceptoLimpio, $fechaAhora);
    $ok = $stMov->execute();
    $stMov->close();

    return ['registrado' => $ok, 'caja_id' => $cajaId];
}

function obtenerCostoUnitarioRegalia($conn, $prodId, $varId = null) {
    $prodId = intval($prodId);
    $varId  = intval($varId);
    if ($varId > 0) {
        $stmt = $conn->prepare("
            SELECT COALESCE(
                vp.precio_compra,
                (SELECT dc.precio_costo FROM detalle_compras dc INNER JOIN compras c ON dc.compra_id = c.id WHERE dc.variante_id = vp.id AND c.status = 'RECIBIDO' ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
                p.precio_compra,
                0
            ) AS costo
            FROM variantes_producto vp
            INNER JOIN productos p ON vp.producto_id = p.id
            WHERE vp.id = ? LIMIT 1
        ");
        $stmt->bind_param("i", $varId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return round(floatval($row['costo'] ?? 0), 2);
    }

    $stmt = $conn->prepare("
        SELECT COALESCE(
            p.precio_compra,
            (SELECT dc.precio_costo FROM detalle_compras dc INNER JOIN compras c ON dc.compra_id = c.id WHERE dc.producto_id = p.id AND c.status = 'RECIBIDO' ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
            0
        ) AS costo
        FROM productos p
        WHERE p.id = ? LIMIT 1
    ");
    $stmt->bind_param("i", $prodId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return round(floatval($row['costo'] ?? 0), 2);
}

// ============================================================================
// 1. REGISTRAR REGALÍA / MUESTRA SIN VENTA (SOLO ADMIN)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'registrar_regalia_suelta') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    if (!$es_admin) {
        echo json_encode(["status" => "error", "message" => "Solo un administrador puede registrar regalías sin venta."]);
        exit;
    }

    try {
        $itemKey          = trim($_POST['item_key'] ?? ''); // formato: "prod_12" o "var_5"
        $cantidad         = intval($_POST['cantidad'] ?? 1);
        $cliente_id       = !empty($_POST['cliente_id']) ? intval($_POST['cliente_id']) : null;
        $destinatario     = trim($_POST['destinatario'] ?? '');
        $motivo           = trim($_POST['motivo'] ?? 'Cortesía');
        $notas            = trim($_POST['notas'] ?? '');
        $tieneReposicion  = intval($_POST['tiene_reposicion'] ?? 0) === 1;
        $deudorUsuarioId  = !empty($_POST['deudor_usuario_id']) ? intval($_POST['deudor_usuario_id']) : null;
        $estadoReposicion = strtoupper(trim($_POST['estado_reposicion'] ?? 'PENDIENTE'));
        $registrarEnCaja  = intval($_POST['registrar_en_caja'] ?? 0) === 1;

        $costoRepuesto   = 0;
        $fechaReposicion = null;
        $deudorNombre    = '';

        if ($tieneReposicion) {
            if (!$deudorUsuarioId || $deudorUsuarioId <= 0) {
                throw new Exception("Selecciona al administrador que repondrá el costo de este perfume.");
            }
            $stAdm = $conn->prepare("SELECT id, nombre FROM usuarios WHERE id = ? AND rol_id = 1 AND activo = 1 LIMIT 1");
            $stAdm->bind_param("i", $deudorUsuarioId);
            $stAdm->execute();
            $admRow = $stAdm->get_result()->fetch_assoc();
            $stAdm->close();
            if (!$admRow) {
                throw new Exception("El administrador seleccionado no es válido o está inactivo.");
            }
            $deudorNombre = $admRow['nombre'];

            if ($estadoReposicion === 'REPUESTO') {
                $costoRepuesto   = 1;
                $fechaReposicion = date('Y-m-d H:i:s');
            } else {
                $costoRepuesto   = 0;
                $fechaReposicion = null;
            }
        } else {
            $deudorUsuarioId = null;
            $costoRepuesto   = 0;
            $fechaReposicion = null;
            $registrarEnCaja = false;
        }

        if ($cantidad <= 0) throw new Exception("La cantidad debe ser mayor a cero.");
        if ($itemKey === '') throw new Exception("Selecciona el perfume, variante o muestra a entregar.");

        $producto_id = 0;
        $variante_id = null;

        if (strpos($itemKey, 'var_') === 0) {
            $variante_id = intval(substr($itemKey, 4));
        } elseif (strpos($itemKey, 'prod_') === 0) {
            $producto_id = intval(substr($itemKey, 5));
        } else {
            throw new Exception("Artículo inválido.");
        }

        // Si eligió un cliente registrado y no escribió destinatario, tomar su nombre
        if ($cliente_id && $cliente_id > 0) {
            $stmtC = $conn->prepare("SELECT nombre FROM clientes WHERE id = ? LIMIT 1");
            $stmtC->bind_param("i", $cliente_id);
            $stmtC->execute();
            $cRow = $stmtC->get_result()->fetch_assoc();
            $stmtC->close();
            if ($cRow && $destinatario === '') {
                $destinatario = $cRow['nombre'];
            }
        } else {
            $cliente_id = null;
        }
        if ($destinatario === '') {
            $destinatario = 'Entrega general / Cortesía';
        }

        $conn->begin_transaction();

        $nombreItem = '';
        if ($variante_id && $variante_id > 0) {
            $stmtV = $conn->prepare("
                SELECT vp.id, vp.producto_id, vp.nombre_variante, vp.stock_actual, p.nombre AS prod_nombre
                FROM variantes_producto vp
                INNER JOIN productos p ON vp.producto_id = p.id
                WHERE vp.id = ? AND vp.activo = 1
                FOR UPDATE
            ");
            $stmtV->bind_param("i", $variante_id);
            $stmtV->execute();
            $vData = $stmtV->get_result()->fetch_assoc();
            $stmtV->close();

            if (!$vData) throw new Exception("La variante seleccionada no está disponible.");
            if (intval($vData['stock_actual']) < $cantidad) {
                throw new Exception("Stock insuficiente para '{$vData['nombre_variante']}'. Disponible: {$vData['stock_actual']} uds.");
            }
            $producto_id = intval($vData['producto_id']);
            $nombreItem  = $vData['prod_nombre'] . ' (' . $vData['nombre_variante'] . ')';

            $stmtDesc = $conn->prepare("UPDATE variantes_producto SET stock_actual = stock_actual - ? WHERE id = ?");
            $stmtDesc->bind_param("ii", $cantidad, $variante_id);
            $stmtDesc->execute();
            $stmtDesc->close();
        } else {
            $stmtP = $conn->prepare("SELECT id, nombre, stock_actual FROM productos WHERE id = ? AND activo = 1 FOR UPDATE");
            $stmtP->bind_param("i", $producto_id);
            $stmtP->execute();
            $pData = $stmtP->get_result()->fetch_assoc();
            $stmtP->close();

            if (!$pData) throw new Exception("El producto seleccionado no está disponible.");
            if (intval($pData['stock_actual']) < $cantidad) {
                throw new Exception("Stock insuficiente para '{$pData['nombre']}'. Disponible: {$pData['stock_actual']} uds.");
            }
            $nombreItem = $pData['nombre'];

            $stmtDesc = $conn->prepare("UPDATE productos SET stock_actual = stock_actual - ? WHERE id = ?");
            $stmtDesc->bind_param("ii", $cantidad, $producto_id);
            $stmtDesc->execute();
            $stmtDesc->close();
        }

        $costoUnit  = obtenerCostoUnitarioRegalia($conn, $producto_id, $variante_id);
        $costoTotal = round($costoUnit * $cantidad, 2);
        $fechaReg   = date('Y-m-d H:i:s');

        $stmtIns = $conn->prepare("
            INSERT INTO regalias (
                origen, venta_id, promocion_regalia_id, producto_id, variante_id,
                cantidad, costo_unitario, costo_total, cliente_id, destinatario,
                motivo, notas, usuario_id, status, costo_repuesto, deudor_usuario_id, fecha_reposicion, fecha
            ) VALUES ('SIN_VENTA', NULL, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVO', ?, ?, ?, ?)
        ");
        $stmtIns->bind_param(
            "iiiddisssiiiss",
            $producto_id,
            $variante_id,
            $cantidad,
            $costoUnit,
            $costoTotal,
            $cliente_id,
            $destinatario,
            $motivo,
            $notas,
            $usuario_id,
            $costoRepuesto,
            $deudorUsuarioId,
            $fechaReposicion,
            $fechaReg
        );
        $stmtIns->execute();
        $regaliaId = $conn->insert_id;
        $stmtIns->close();

        // Kardex
        $cantNeg = -$cantidad;
        $notaKardex = "Salida por Regalía sin venta (#{$regaliaId}) - {$motivo} para {$destinatario}"
            . ($variante_id ? " (Variante #{$variante_id})" : "")
            . ($tieneReposicion ? ($costoRepuesto === 1 ? " [Costo Repuesto por {$deudorNombre}]" : " [Deudor: {$deudorNombre}]") : "");
        $stmtK = $conn->prepare("INSERT INTO movimientos_productos (producto_id, usuario_id, tipo_movimiento, cantidad_cambio, notas, fecha) VALUES (?, ?, 'REGALIA', ?, ?, ?)");
        $stmtK->bind_param("iiiss", $producto_id, $usuario_id, $cantNeg, $notaKardex, $fechaReg);
        $stmtK->execute();
        $stmtK->close();

        // Ingreso opcional en Caja si ya fue repuesto hoy
        $ingresoCajaInfo = ['registrado' => false, 'caja_id' => 0];
        if ($costoRepuesto === 1 && $registrarEnCaja && $costoTotal > 0) {
            $conceptoCaja = "Reposición costo regalía #RG-" . str_pad((string)$regaliaId, 3, '0', STR_PAD_LEFT) . " ({$nombreItem} x{$cantidad}) - {$deudorNombre}";
            $ingresoCajaInfo = registrarIngresoReposicionCaja($conn, $usuario_id, $costoTotal, $conceptoCaja);
        }

        // Auditoría
        $extraAud = '';
        if ($tieneReposicion) {
            $extraAud = ($costoRepuesto === 1)
                ? " | Costo Repuesto por: {$deudorNombre}" . ($ingresoCajaInfo['registrado'] ? " (Ingreso en Caja #{$ingresoCajaInfo['caja_id']})" : "")
                : " | Pendiente de reposición (Deudor: {$deudorNombre})";
        }
        $descAud = "Artículo: {$nombreItem} x{$cantidad} | Para: {$destinatario} | Motivo: {$motivo} | Costo est.: C$ " . number_format($costoTotal, 2) . $extraAud;
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('regalias', ?, 'Regalía entregada sin venta', NULL, ?, ?, ?)");
        $stmtAud->bind_param("isis", $regaliaId, $descAud, $usuario_id, $fechaReg);
        $stmtAud->execute();
        $stmtAud->close();

        $conn->commit();

        $msgResp = "Regalía registrada correctamente ({$nombreItem} x{$cantidad}) y descontada del inventario.";
        if ($tieneReposicion) {
            if ($costoRepuesto === 1) {
                $msgResp .= " Marcada como Costo Repuesto por {$deudorNombre} (no cuenta como pérdida).";
                if ($registrarEnCaja && $costoTotal > 0) {
                    $msgResp .= $ingresoCajaInfo['registrado']
                        ? " Se registró el ingreso de C$ " . number_format($costoTotal, 2) . " en Caja."
                        : " No se encontró una caja abierta para registrar el ingreso.";
                }
            } else {
                $msgResp .= " Quedó asignada como Deudor a {$deudorNombre} (C$ " . number_format($costoTotal, 2) . ").";
            }
        }

        echo json_encode([
            "status"  => "success",
            "message" => $msgResp
        ]);
        exit;
    } catch (Exception $e) {
        if ($conn) $conn->rollback();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        exit;
    }
}

// ============================================================================
// 2. ANULAR REGALÍA SIN VENTA Y DEVOLVER STOCK (SOLO ADMIN)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'anular_regalia') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    if (!$es_admin) {
        echo json_encode(["status" => "error", "message" => "Solo un administrador puede anular regalías."]);
        exit;
    }

    try {
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) throw new Exception("ID de regalía inválido.");

        $conn->begin_transaction();

        $stmt = $conn->prepare("SELECT * FROM regalias WHERE id = ? FOR UPDATE");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $reg = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$reg) throw new Exception("Regalía no encontrada.");
        if ($reg['status'] === 'ANULADO') throw new Exception("Esta regalía ya fue anulada.");
        if ($reg['origen'] !== 'SIN_VENTA') {
            throw new Exception("Esta regalía pertenece a una factura de venta. Para revertirla, anula la factura en Historial de Ventas.");
        }

        $cant   = intval($reg['cantidad']);
        $prodId = intval($reg['producto_id']);
        $varId  = !empty($reg['variante_id']) ? intval($reg['variante_id']) : 0;

        if ($varId > 0) {
            $stmtR = $conn->prepare("UPDATE variantes_producto SET stock_actual = stock_actual + ? WHERE id = ?");
            $stmtR->bind_param("ii", $cant, $varId);
            $stmtR->execute();
            $stmtR->close();
        } else {
            $stmtR = $conn->prepare("UPDATE productos SET stock_actual = stock_actual + ? WHERE id = ?");
            $stmtR->bind_param("ii", $cant, $prodId);
            $stmtR->execute();
            $stmtR->close();
        }

        $stmtUpd = $conn->prepare("UPDATE regalias SET status = 'ANULADO' WHERE id = ?");
        $stmtUpd->bind_param("i", $id);
        $stmtUpd->execute();
        $stmtUpd->close();

        $notaK = "Reingreso por anulación de regalía sin venta (#{$id})";
        $stmtK = $conn->prepare("INSERT INTO movimientos_productos (producto_id, usuario_id, tipo_movimiento, cantidad_cambio, notas, fecha) VALUES (?, ?, 'ENTRADA', ?, ?, NOW())");
        $stmtK->bind_param("iiis", $prodId, $usuario_id, $cant, $notaK);
        $stmtK->execute();
        $stmtK->close();

        $descAud = "Regalía #{$id} anulada | Devuelto al inventario: +{$cant} ud(s) | Destinatario: " . ($reg['destinatario'] ?: 'N/A');
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('regalias', ?, 'Regalía anulada', 'ACTIVO', ?, ?, NOW())");
        $stmtAud->bind_param("isi", $id, $descAud, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();

        $conn->commit();

        echo json_encode(["status" => "success", "message" => "Regalía anulada y stock restaurado al inventario."]);
        exit;
    } catch (Exception $e) {
        if ($conn) $conn->rollback();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        exit;
    }
}

// ============================================================================
// 2B. MARCAR REGALÍA COMO COSTO REPUESTO (SALDAR DEUDOR ADMIN)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'marcar_regalia_repuesta') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    if (!$es_admin) {
        echo json_encode(["status" => "error", "message" => "Solo un administrador puede marcar reposiciones de costo."]);
        exit;
    }

    try {
        $id              = intval($_POST['id'] ?? 0);
        $deudorPostId    = !empty($_POST['deudor_usuario_id']) ? intval($_POST['deudor_usuario_id']) : 0;
        $registrarEnCaja = intval($_POST['registrar_en_caja'] ?? 0) === 1;
        $notaReposicion  = trim($_POST['nota_reposicion'] ?? '');

        if ($id <= 0) throw new Exception("ID de regalía inválido.");

        $conn->begin_transaction();

        $stmt = $conn->prepare("
            SELECT r.*, p.nombre AS prod_nombre, vp.nombre_variante,
                   ud.nombre AS deudor_nombre_actual
            FROM regalias r
            INNER JOIN productos p ON r.producto_id = p.id
            LEFT JOIN variantes_producto vp ON r.variante_id = vp.id
            LEFT JOIN usuarios ud ON r.deudor_usuario_id = ud.id
            WHERE r.id = ?
            FOR UPDATE
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $reg = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$reg) throw new Exception("Regalía no encontrada.");
        if ($reg['status'] !== 'ACTIVO') throw new Exception("No se puede marcar como repuesta una regalía anulada.");
        if (intval($reg['costo_repuesto'] ?? 0) === 1) {
            throw new Exception("Esta regalía ya estaba marcada como Costo Repuesto.");
        }

        $deudorFinalId = intval($reg['deudor_usuario_id'] ?? 0);
        $deudorNombre  = trim((string)($reg['deudor_nombre_actual'] ?? ''));

        if ($deudorPostId > 0) {
            $stAdm = $conn->prepare("SELECT id, nombre FROM usuarios WHERE id = ? AND rol_id = 1 AND activo = 1 LIMIT 1");
            $stAdm->bind_param("i", $deudorPostId);
            $stAdm->execute();
            $admRow = $stAdm->get_result()->fetch_assoc();
            $stAdm->close();
            if (!$admRow) throw new Exception("El administrador seleccionado no es válido o está inactivo.");
            $deudorFinalId = intval($admRow['id']);
            $deudorNombre  = $admRow['nombre'];
        }

        if ($deudorFinalId <= 0) {
            throw new Exception("Selecciona qué administrador repuso el costo de este perfume.");
        }

        $fechaAhora = date('Y-m-d H:i:s');
        $notasNuevas = trim((string)($reg['notas'] ?? ''));
        if ($notaReposicion !== '') {
            $notasNuevas = ($notasNuevas !== '' ? $notasNuevas . ' | ' : '') . "Reposición: " . $notaReposicion;
        }

        $stmtUpd = $conn->prepare("
            UPDATE regalias
            SET costo_repuesto = 1,
                deudor_usuario_id = ?,
                fecha_reposicion = ?,
                notas = ?
            WHERE id = ?
        ");
        $stmtUpd->bind_param("issi", $deudorFinalId, $fechaAhora, $notasNuevas, $id);
        $stmtUpd->execute();
        $stmtUpd->close();

        $nomArt     = !empty($reg['nombre_variante']) ? ($reg['prod_nombre'] . ' (' . $reg['nombre_variante'] . ')') : $reg['prod_nombre'];
        $costoTotal = round(floatval($reg['costo_total'] ?? 0), 2);
        $cant       = intval($reg['cantidad'] ?? 1);

        $ingresoCajaInfo = ['registrado' => false, 'caja_id' => 0];
        if ($registrarEnCaja && $costoTotal > 0) {
            $conceptoCaja = "Reposición costo regalía #RG-" . str_pad((string)$id, 3, '0', STR_PAD_LEFT) . " ({$nomArt} x{$cant}) - {$deudorNombre}";
            $ingresoCajaInfo = registrarIngresoReposicionCaja($conn, $usuario_id, $costoTotal, $conceptoCaja);
        }

        $valAnt  = !empty($reg['deudor_nombre_actual']) ? "Deudor pendiente: {$reg['deudor_nombre_actual']}" : "Asumido por tienda";
        $descAud = "Costo Repuesto por {$deudorNombre} | {$nomArt} x{$cant} | Monto: C$ " . number_format($costoTotal, 2)
            . ($ingresoCajaInfo['registrado'] ? " | Ingreso en Caja #{$ingresoCajaInfo['caja_id']}" : "")
            . ($notaReposicion !== '' ? " | Nota: {$notaReposicion}" : "");

        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('regalias', ?, 'Costo repuesto', ?, ?, ?, ?)");
        $stmtAud->bind_param("issis", $id, $valAnt, $descAud, $usuario_id, $fechaAhora);
        $stmtAud->execute();
        $stmtAud->close();

        $conn->commit();

        $msg = "Regalía marcada como Costo Repuesto por {$deudorNombre} (C$ " . number_format($costoTotal, 2) . "). Ya no se descontará como pérdida en Ganancias Reales.";
        if ($registrarEnCaja && $costoTotal > 0) {
            $msg .= $ingresoCajaInfo['registrado']
                ? " Se registró el ingreso en la Caja abierta."
                : " No había una caja abierta, así que solo se marcó la reposición.";
        }

        echo json_encode(["status" => "success", "message" => $msg]);
        exit;
    } catch (Exception $e) {
        if ($conn) $conn->rollback();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        exit;
    }
}

// ============================================================================
// 3. GUARDAR / EDITAR PROMOCIÓN DE REGALÍA (SOLO ADMIN)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'guardar_promo_regalia') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    if (!$es_admin) {
        echo json_encode(["status" => "error", "message" => "Solo un administrador puede gestionar promociones de regalía."]);
        exit;
    }

    try {
        $id              = intval($_POST['id'] ?? 0);
        $nombre          = trim($_POST['nombre'] ?? '');
        $tipo_condicion  = strtoupper(trim($_POST['tipo_condicion'] ?? 'PRODUCTOS'));
        if (!in_array($tipo_condicion, ['PRODUCTOS', 'CANTIDAD', 'MONTO'])) $tipo_condicion = 'PRODUCTOS';

        $modo_productos  = strtoupper(trim($_POST['modo_productos'] ?? 'TODOS'));
        if (!in_array($modo_productos, ['TODOS', 'CUALQUIERA'])) $modo_productos = 'TODOS';

        $cantidad_minima = max(1, intval($_POST['cantidad_minima'] ?? 1));
        $monto_minimo    = max(0, round(floatval($_POST['monto_minimo'] ?? 0), 2));
        $filtro_genero   = trim($_POST['filtro_genero'] ?? 'TODOS');
        $generosValidos  = ['TODOS', 'Mujer', 'Hombre', 'Niño', 'Niña'];
        if (!in_array($filtro_genero, $generosValidos, true)) {
            $filtro_genero = 'TODOS';
        }
        $regalo_key      = trim($_POST['regalo_key'] ?? '');
        $regalo_cantidad = max(1, intval($_POST['regalo_cantidad'] ?? 1));
        $fecha_inicio    = trim($_POST['fecha_inicio'] ?? '');
        $fecha_fin       = trim($_POST['fecha_fin'] ?? '');
        $productos_cond_raw = $_POST['productos_condicion'] ?? [];
        if (!is_array($productos_cond_raw)) $productos_cond_raw = [];
        $condItemsParsed = [];
        $vistosCond = [];
        $stmtVarProdId = $conn->prepare("SELECT producto_id FROM variantes_producto WHERE id = ? LIMIT 1");
        foreach ($productos_cond_raw as $rawVal) {
            $rawStr = trim((string)$rawVal);
            if ($rawStr === '') continue;
            $pIdC = 0;
            $vIdC = null;
            if (strpos($rawStr, 'var_') === 0) {
                $vIdC = intval(substr($rawStr, 4));
                if ($vIdC > 0 && $stmtVarProdId) {
                    $stmtVarProdId->bind_param("i", $vIdC);
                    $stmtVarProdId->execute();
                    $vrC = $stmtVarProdId->get_result()->fetch_assoc();
                    if ($vrC) $pIdC = intval($vrC['producto_id']);
                }
            } elseif (strpos($rawStr, 'prod_') === 0) {
                $pIdC = intval(substr($rawStr, 5));
            } else {
                $pIdC = intval($rawStr);
            }
            if ($pIdC <= 0) continue;
            $claveUnica = $pIdC . '_' . ($vIdC ?: 0);
            if (isset($vistosCond[$claveUnica])) continue;
            $vistosCond[$claveUnica] = true;
            $condItemsParsed[] = ['producto_id' => $pIdC, 'variante_id' => $vIdC];
        }
        if ($stmtVarProdId) $stmtVarProdId->close();
        $productos_cond = $condItemsParsed;

        if ($nombre === '') throw new Exception("Ingresa un nombre para la promoción de regalía.");
        if ($regalo_key === '') throw new Exception("Selecciona el perfume, variante o muestra que se entregará gratis.");

        $regalo_producto_id = 0;
        $regalo_variante_id = null;
        if (strpos($regalo_key, 'var_') === 0) {
            $regalo_variante_id = intval(substr($regalo_key, 4));
            $stmtV = $conn->prepare("SELECT producto_id FROM variantes_producto WHERE id = ? LIMIT 1");
            $stmtV->bind_param("i", $regalo_variante_id);
            $stmtV->execute();
            $vr = $stmtV->get_result()->fetch_assoc();
            $stmtV->close();
            if (!$vr) throw new Exception("La variante de regalo no existe.");
            $regalo_producto_id = intval($vr['producto_id']);
        } elseif (strpos($regalo_key, 'prod_') === 0) {
            $regalo_producto_id = intval(substr($regalo_key, 5));
        }
        if ($regalo_producto_id <= 0) throw new Exception("Producto de regalía inválido.");

        if ($tipo_condicion === 'PRODUCTOS' && empty($productos_cond)) {
            throw new Exception("Selecciona al menos un perfume que active esta promoción.");
        }
        if ($tipo_condicion === 'MONTO' && $monto_minimo <= 0) {
            throw new Exception("Ingresa un monto mínimo mayor a C$ 0.00.");
        }

        $fIni = ($fecha_inicio !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_inicio)) ? $fecha_inicio : null;
        $fFin = ($fecha_fin !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_fin)) ? $fecha_fin : null;

        // Manejo opcional de imagen promocional
        $imagen_url_final = null;
        $quitar_imagen    = !empty($_POST['quitar_imagen']) && $_POST['quitar_imagen'] == '1';
        if ($id > 0) {
            $stmtImgAnt = $conn->prepare("SELECT imagen_url FROM promociones_regalias WHERE id = ? LIMIT 1");
            $stmtImgAnt->bind_param("i", $id);
            $stmtImgAnt->execute();
            $rowImgAnt = $stmtImgAnt->get_result()->fetch_assoc();
            $stmtImgAnt->close();
            $imagen_url_final = $quitar_imagen ? null : ($rowImgAnt['imagen_url'] ?? null);
        }

        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                throw new Exception("Formato de imagen no permitido. Usa JPG, PNG o WEBP.");
            }
            $dirDestino = __DIR__ . '/../uploads/promociones_regalias/';
            if (!is_dir($dirDestino)) {
                mkdir($dirDestino, 0777, true);
            }
            $nombreArch = 'promo_regalia_' . time() . '_' . uniqid() . '.' . $ext;
            if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $dirDestino . $nombreArch)) {
                throw new Exception("No se pudo guardar la imagen de la promoción.");
            }
            $imagen_url_final = 'uploads/promociones_regalias/' . $nombreArch;
        }

        $conn->begin_transaction();

        if ($id > 0) {
            $stmt = $conn->prepare("
                UPDATE promociones_regalias
                SET nombre = ?, tipo_condicion = ?, modo_productos = ?, cantidad_minima = ?, monto_minimo = ?, filtro_genero = ?,
                    regalo_producto_id = ?, regalo_variante_id = ?, regalo_cantidad = ?, imagen_url = ?, fecha_inicio = ?, fecha_fin = ?
                WHERE id = ?
            ");
            $stmt->bind_param(
                "sssidsiiisssi",
                $nombre,
                $tipo_condicion,
                $modo_productos,
                $cantidad_minima,
                $monto_minimo,
                $filtro_genero,
                $regalo_producto_id,
                $regalo_variante_id,
                $regalo_cantidad,
                $imagen_url_final,
                $fIni,
                $fFin,
                $id
            );
            $stmt->execute();
            $stmt->close();

            if ($regalo_variante_id === null) {
                $conn->query("UPDATE promociones_regalias SET regalo_variante_id = NULL WHERE id = " . intval($id));
            }
            $conn->query("DELETE FROM promocion_regalia_productos WHERE promocion_regalia_id = " . intval($id));
            $promoId = $id;
            $campoAud = 'Edición de promo de regalía';
        } else {
            $stmt = $conn->prepare("
                INSERT INTO promociones_regalias (
                    nombre, tipo_condicion, modo_productos, cantidad_minima, monto_minimo, filtro_genero,
                    regalo_producto_id, regalo_variante_id, regalo_cantidad, imagen_url, fecha_inicio, fecha_fin, activo
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");
            $stmt->bind_param(
                "sssidsiiisss",
                $nombre,
                $tipo_condicion,
                $modo_productos,
                $cantidad_minima,
                $monto_minimo,
                $filtro_genero,
                $regalo_producto_id,
                $regalo_variante_id,
                $regalo_cantidad,
                $imagen_url_final,
                $fIni,
                $fFin
            );
            $stmt->execute();
            $promoId = $conn->insert_id;
            $stmt->close();

            if ($regalo_variante_id === null) {
                $conn->query("UPDATE promociones_regalias SET regalo_variante_id = NULL WHERE id = " . intval($promoId));
            }
            $campoAud = 'Nueva promo de regalía';
        }

        if (in_array($tipo_condicion, ['PRODUCTOS', 'CANTIDAD'], true) && !empty($productos_cond)) {
            $stmtP = $conn->prepare("INSERT INTO promocion_regalia_productos (promocion_regalia_id, producto_id, variante_id) VALUES (?, ?, NULLIF(?, 0))");
            foreach ($productos_cond as $condIt) {
                $pidC = intval($condIt['producto_id']);
                $vidC = !empty($condIt['variante_id']) ? intval($condIt['variante_id']) : 0;
                $stmtP->bind_param("iii", $promoId, $pidC, $vidC);
                $stmtP->execute();
            }
            $stmtP->close();
        }

        // Auditoría
        if ($tipo_condicion === 'CANTIDAD') {
            $condTxt = !empty($productos_cond)
                ? "Mínimo {$cantidad_minima} uds en " . count($productos_cond) . " perfume(s) seleccionado(s)"
                : "Mínimo {$cantidad_minima} perfumes (cualquiera)";
        } elseif ($tipo_condicion === 'MONTO') {
            $genLbl = $filtro_genero === 'TODOS' ? 'cualquier perfume' : "perfumes de {$filtro_genero}";
            $condTxt = "Compra mínima C$ " . number_format($monto_minimo, 2) . " ({$genLbl})";
        } else {
            $condTxt = count($productos_cond) . " perfume(s) (" . ($modo_productos === 'TODOS' ? 'Todos' : 'Cualquiera') . ")";
        }
        $descAud = "Promo: {$nombre} | Condición: {$condTxt} | Regalía x{$regalo_cantidad}";
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('promociones_regalias', ?, ?, NULL, ?, ?, NOW())");
        $stmtAud->bind_param("issi", $promoId, $campoAud, $descAud, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();

        $conn->commit();

        echo json_encode([
            "status"  => "success",
            "message" => ($id > 0) ? "Promoción de regalía actualizada." : "Promoción de regalía creada correctamente."
        ]);
        exit;
    } catch (Exception $e) {
        if ($conn) $conn->rollback();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        exit;
    }
}

// ============================================================================
// 4. OBTENER PROMOCIÓN DE REGALÍA PARA EDITAR
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $accion === 'obtener_promo_regalia') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    $id = intval($_GET['id'] ?? 0);
    $stmt = $conn->prepare("SELECT * FROM promociones_regalias WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $promo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$promo) {
        echo json_encode(["status" => "error", "message" => "Promoción no encontrada."]);
        exit;
    }

    $prods = [];
    $resP = $conn->query("SELECT producto_id, variante_id FROM promocion_regalia_productos WHERE promocion_regalia_id = " . intval($id));
    if ($resP) {
        while ($r = $resP->fetch_assoc()) {
            $prods[] = !empty($r['variante_id'])
                ? ('var_' . intval($r['variante_id']))
                : ('prod_' . intval($r['producto_id']));
        }
    }
    $promo['productos_condicion'] = $prods;
    $promo['regalo_key'] = !empty($promo['regalo_variante_id']) ? ('var_' . $promo['regalo_variante_id']) : ('prod_' . $promo['regalo_producto_id']);

    echo json_encode(["status" => "success", "promo" => $promo]);
    exit;
}

// ============================================================================
// 5. ACTIVAR / PAUSAR PROMOCIÓN DE REGALÍA (SOLO ADMIN)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'cambiar_estado_promo') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    if (!$es_admin) {
        echo json_encode(["status" => "error", "message" => "Solo un administrador puede cambiar el estado."]);
        exit;
    }

    $id              = intval($_POST['id'] ?? 0);
    $activo          = intval($_POST['activo'] ?? 0) === 1 ? 1 : 0;
    $limpiarFechaFin = intval($_POST['limpiar_fecha_fin'] ?? 0) === 1;

    if ($activo === 1 && $limpiarFechaFin) {
        $stmt = $conn->prepare("UPDATE promociones_regalias SET activo = 1, fecha_fin = NULL WHERE id = ?");
        $stmt->bind_param("i", $id);
    } else {
        $stmt = $conn->prepare("UPDATE promociones_regalias SET activo = ? WHERE id = ?");
        $stmt->bind_param("ii", $activo, $id);
    }
    if ($stmt->execute()) {
        $stmt->close();
        $vAnt = $activo === 1 ? 'Pausada' : 'Activa';
        $vNvo = ($activo === 1 && $limpiarFechaFin) ? 'Activa (sin fecha límite)' : ($activo === 1 ? 'Activa' : 'Pausada');
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('promociones_regalias', ?, 'Estado promo regalía', ?, ?, ?, NOW())");
        $stmtAud->bind_param("issi", $id, $vAnt, $vNvo, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();
        echo json_encode(["status" => "success", "message" => $activo === 1 ? "Promoción activada." : "Promoción pausada."]);
    } else {
        echo json_encode(["status" => "error", "message" => "No se pudo cambiar el estado."]);
    }
    exit;
}

// ============================================================================
// 6. ELIMINAR PROMOCIÓN DE REGALÍA (SOLO ADMIN)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'eliminar_promo_regalia') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    if (!$es_admin) {
        echo json_encode(["status" => "error", "message" => "Solo un administrador puede eliminar promociones."]);
        exit;
    }

    $id = intval($_POST['id'] ?? 0);
    $stmtSel = $conn->prepare("SELECT nombre FROM promociones_regalias WHERE id = ? LIMIT 1");
    $stmtSel->bind_param("i", $id);
    $stmtSel->execute();
    $row = $stmtSel->get_result()->fetch_assoc();
    $stmtSel->close();

    if (!$row) {
        echo json_encode(["status" => "error", "message" => "Promoción no encontrada."]);
        exit;
    }

    $stmtDel = $conn->prepare("DELETE FROM promociones_regalias WHERE id = ?");
    $stmtDel->bind_param("i", $id);
    if ($stmtDel->execute()) {
        $stmtDel->close();
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('promociones_regalias', ?, 'Eliminación promo regalía', ?, 'Eliminada', ?, NOW())");
        $stmtAud->bind_param("isi", $id, $row['nombre'], $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();
        echo json_encode(["status" => "success", "message" => "Promoción eliminada correctamente."]);
    } else {
        echo json_encode(["status" => "error", "message" => "No se pudo eliminar la promoción."]);
    }
    exit;
}

// ============================================================================
// 7. EXPORTAR HISTORIAL DE REGALÍAS A EXCEL (CSV)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $accion === 'exportar_regalias') {
    $origen = trim($_GET['origen'] ?? 'todos');
    $where  = ["1=1"];
    if (in_array($origen, ['PROMOCION', 'CORTESIA_VENTA', 'SIN_VENTA'])) {
        $where[] = "r.origen = '" . $conn->real_escape_string($origen) . "'";
    } elseif ($origen === 'DEUDORES') {
        $where[] = "r.status = 'ACTIVO' AND r.deudor_usuario_id IS NOT NULL AND COALESCE(r.costo_repuesto, 0) = 0";
    } elseif ($origen === 'REPUESTO') {
        $where[] = "r.status = 'ACTIVO' AND COALESCE(r.costo_repuesto, 0) = 1";
    }

    $sql = "
        SELECT r.*,
               p.nombre AS prod_nombre, p.sku AS prod_sku,
               vp.nombre_variante, vp.sku_variante,
               v.numero_factura,
               pr.nombre AS promo_nombre,
               COALESCE(c.nombre, r.destinatario, 'General') AS destinatario_real,
               COALESCE(u.nombre, 'Usuario') AS usuario_nombre,
               ud.nombre AS deudor_nombre
        FROM regalias r
        INNER JOIN productos p ON r.producto_id = p.id
        LEFT JOIN variantes_producto vp ON r.variante_id = vp.id
        LEFT JOIN ventas v ON r.venta_id = v.id
        LEFT JOIN promociones_regalias pr ON r.promocion_regalia_id = pr.id
        LEFT JOIN clientes c ON r.cliente_id = c.id
        LEFT JOIN usuarios u ON r.usuario_id = u.id
        LEFT JOIN usuarios ud ON r.deudor_usuario_id = ud.id
        WHERE " . implode(" AND ", $where) . "
        ORDER BY r.id DESC
    ";
    $res = $conn->query($sql);

    $nombreArchivo = "regalias_cortesias_" . date("Y-m-d_H-i-s") . ".csv";
    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"$nombreArchivo\"");

    echo "\xEF\xBB\xBF";
    $out = fopen("php://output", "w");
    fputcsv($out, [
        "Fecha y Hora",
        "Origen",
        "Factura / Promoción",
        "Artículo Regalado",
        "SKU",
        "Cantidad",
        "Costo Unit. (C$)",
        "Costo Total (C$)",
        "Equiv. ($ USD)",
        "Cliente / Destinatario",
        "Motivo",
        "Deudor / Reposición",
        "Responsable",
        "Estado",
        "Notas"
    ], ";");

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $nomArt = !empty($row['nombre_variante']) ? ($row['prod_nombre'] . ' (' . $row['nombre_variante'] . ')') : $row['prod_nombre'];
            $skuArt = !empty($row['sku_variante']) ? $row['sku_variante'] : ($row['prod_sku'] ?: 'S/N');
            $ref = !empty($row['numero_factura']) ? ('Fac #' . $row['numero_factura']) : 'Sin factura';
            if (!empty($row['promo_nombre'])) $ref .= ' | Promo: ' . $row['promo_nombre'];
            $costoTot = floatval($row['costo_total']);
            $esRepuesto = intval($row['costo_repuesto'] ?? 0) === 1;
            $deudorNom  = trim((string)($row['deudor_nombre'] ?? ''));
            if ($esRepuesto) {
                $estadoRep = 'Costo Repuesto' . ($deudorNom !== '' ? ' (' . $deudorNom . ')' : '');
            } elseif ($deudorNom !== '') {
                $estadoRep = 'Deudor pendiente: ' . $deudorNom;
            } else {
                $estadoRep = 'Asumido por tienda';
            }

            fputcsv($out, [
                date('d/m/Y H:i', strtotime($row['fecha'])),
                $row['origen'],
                $ref,
                $nomArt,
                $skuArt,
                intval($row['cantidad']),
                number_format(floatval($row['costo_unitario']), 2, '.', ''),
                number_format($costoTot, 2, '.', ''),
                number_format($costoTot / $tasaCambio, 2, '.', ''),
                $row['destinatario_real'],
                $row['motivo'],
                $estadoRep,
                $row['usuario_nombre'],
                $row['status'],
                $row['notas'] ?? ''
            ], ";");
        }
    }
    fclose($out);
    exit;
}

if (ob_get_length()) ob_clean();
header('Content-Type: application/json');
echo json_encode(["status" => "error", "message" => "Acción no reconocida."]);
exit;
?>
