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

$usuario_id = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));
$rol_id     = intval($_SESSION['rol_id'] ?? 2);
$rol_nombre = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
$es_admin   = ($rol_id === 1 || $rol_nombre === 'administrador' || $rol_nombre === 'admin');

$accion = $_REQUEST['accion'] ?? '';

// Helper: calcular próxima fecha de pago sugerida según la configuración del cliente
function calcularFechaProximoPago($tipo_dia_pago, $dia_pago) {
    date_default_timezone_set('America/Managua');
    $hoy = new DateTime('today');
    $anio = (int)$hoy->format('Y');
    $mes  = (int)$hoy->format('m');
    $diaActual = (int)$hoy->format('d');

    if ($tipo_dia_pago === '15') {
        $objetivo = 15;
    } elseif ($tipo_dia_pago === '30') {
        $objetivo = 30;
    } elseif ($tipo_dia_pago === 'PERSONALIZADO' && intval($dia_pago) >= 1 && intval($dia_pago) <= 31) {
        $objetivo = intval($dia_pago);
    } else {
        // Flexible: sin fecha fija de pago
        return '';
    }

    // Si el día objetivo aún no pasa este mes, usar este mes; si ya pasó o es hoy, pasar al siguiente mes
    $diasEnMesActual = (int)$hoy->format('t');
    $diaEfectivoMesActual = min($objetivo, $diasEnMesActual);

    if ($diaActual < $diaEfectivoMesActual) {
        return sprintf('%04d-%02d-%02d', $anio, $mes, $diaEfectivoMesActual);
    }

    $mesSiguiente = (clone $hoy)->modify('first day of next month');
    $diasMesSig = (int)$mesSiguiente->format('t');
    $diaEfectivoSig = min($objetivo, $diasMesSig);
    return sprintf('%04d-%02d-%02d', (int)$mesSiguiente->format('Y'), (int)$mesSiguiente->format('m'), $diaEfectivoSig);
}

function etiquetaDiaPago($tipo, $dia) {
    if ($tipo === '15') return 'Día 15 de cada mes';
    if ($tipo === '30') return 'Día 30 de cada mes';
    if ($tipo === 'PERSONALIZADO' && !empty($dia)) return 'Día ' . intval($dia) . ' de cada mes';
    return 'Flexible (sin día fijo)';
}

// ============================================================================
// 1. LISTAR CLIENTES ACTIVOS CON SU DEUDA (PARA POS Y SELECTORES)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $accion === 'listar_activos') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    $sql = "
        SELECT c.id, c.nombre, c.telefono, c.cedula_ruc, c.email, c.direccion,
               c.permite_credito, c.limite_credito, c.tipo_dia_pago, c.dia_pago, c.notas,
               COALESCE((
                   SELECT SUM(v.saldo_pendiente)
                   FROM ventas v
                   WHERE v.cliente_id = c.id
                     AND v.tipo_venta = 'CREDITO'
                     AND v.status NOT IN ('ANULADO', 'CANCELADO')
                     AND v.saldo_pendiente > 0
               ), 0) AS deuda_actual
        FROM clientes c
        WHERE c.activo = 1
        ORDER BY CASE WHEN c.id = 1 THEN 0 ELSE 1 END, c.nombre ASC
    ";
    $res = $conn->query($sql);
    $clientes = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $deuda = round(floatval($row['deuda_actual']), 2);
            $limite = ($row['limite_credito'] !== null && $row['limite_credito'] !== '') ? round(floatval($row['limite_credito']), 2) : null;
            $clientes[] = [
                'id'                   => intval($row['id']),
                'nombre'               => $row['nombre'],
                'telefono'             => $row['telefono'] ?? '',
                'cedula_ruc'           => $row['cedula_ruc'] ?? '',
                'email'                => $row['email'] ?? '',
                'direccion'            => $row['direccion'] ?? '',
                'permite_credito'      => intval($row['permite_credito']) === 1 && intval($row['id']) !== 1,
                'limite_credito'       => $limite,
                'deuda_actual'         => $deuda,
                'disponible'           => ($limite !== null) ? round(max(0, $limite - $deuda), 2) : null,
                'tipo_dia_pago'        => $row['tipo_dia_pago'] ?? 'FLEXIBLE',
                'dia_pago'             => $row['dia_pago'] !== null ? intval($row['dia_pago']) : null,
                'dia_pago_texto'       => etiquetaDiaPago($row['tipo_dia_pago'] ?? 'FLEXIBLE', $row['dia_pago']),
                'fecha_pago_sugerida'  => calcularFechaProximoPago($row['tipo_dia_pago'] ?? 'FLEXIBLE', $row['dia_pago']),
                'notas'                => $row['notas'] ?? ''
            ];
        }
    }

    echo json_encode(["status" => "success", "clientes" => $clientes]);
    exit;
}

// ============================================================================
// 2. OBTENER UN CLIENTE PARA EDITAR
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $accion === 'obtener') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    $id = intval($_GET['id'] ?? 0);
    $stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $cliente = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$cliente) {
        echo json_encode(["status" => "error", "message" => "Cliente no encontrado."]);
        exit;
    }

    echo json_encode(["status" => "success", "cliente" => $cliente]);
    exit;
}

// ============================================================================
// 3. OBTENER ESTADO DE CUENTA E HISTORIAL DEL CLIENTE
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $accion === 'estado_cuenta') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    $id = intval($_GET['id'] ?? 0);
    $stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $cliente = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$cliente) {
        echo json_encode(["status" => "error", "message" => "Cliente no encontrado."]);
        exit;
    }

    // Facturas del cliente
    $stmtV = $conn->prepare("
        SELECT v.id, v.numero_factura, v.fecha, v.total, v.tipo_venta, v.estado_pago,
               v.monto_pagado, v.saldo_pendiente, v.fecha_proximo_pago, v.status, v.metodo_pago,
               COALESCE(u.nombre, 'Cajero') AS cajero_nombre
        FROM ventas v
        LEFT JOIN usuarios u ON v.usuario_id = u.id
        WHERE v.cliente_id = ?
        ORDER BY v.id DESC
        LIMIT 50
    ");
    $stmtV->bind_param("i", $id);
    $stmtV->execute();
    $resV = $stmtV->get_result();

    $ventas = [];
    $deudaTotal = 0.00;
    $totalComprado = 0.00;
    $facturasPendientes = 0;

    while ($row = $resV->fetch_assoc()) {
        $anulada = in_array(strtoupper($row['status'] ?? ''), ['ANULADO', 'CANCELADO']);
        $total = floatval($row['total']);
        $saldo = floatval($row['saldo_pendiente']);
        if (!$anulada) {
            $totalComprado += $total;
            if (($row['tipo_venta'] ?? 'CONTADO') === 'CREDITO' && $saldo > 0) {
                $deudaTotal += $saldo;
                $facturasPendientes++;
            }
        }
        $ventas[] = [
            'id'                 => intval($row['id']),
            'numero_factura'     => $row['numero_factura'],
            'fecha'              => date('d/m/Y h:i A', strtotime($row['fecha'])),
            'total'              => round($total, 2),
            'tipo_venta'         => $row['tipo_venta'] ?? 'CONTADO',
            'estado_pago'        => $row['estado_pago'] ?? 'PAGADO',
            'monto_pagado'       => round(floatval($row['monto_pagado']), 2),
            'saldo_pendiente'    => round($saldo, 2),
            'fecha_proximo_pago' => !empty($row['fecha_proximo_pago']) ? date('d/m/Y', strtotime($row['fecha_proximo_pago'])) : '—',
            'status'             => $row['status'] ?? 'COMPLETADO',
            'cajero'             => $row['cajero_nombre']
        ];
    }
    $stmtV->close();

    // Abonos del cliente
    $stmtA = $conn->prepare("
        SELECT a.id, a.venta_id, a.monto, a.metodo_pago, a.moneda, a.es_prima,
               a.saldo_anterior, a.saldo_nuevo, a.notas, a.status, a.fecha,
               v.numero_factura, COALESCE(u.nombre, 'Cajero') AS usuario_nombre
        FROM abonos_credito a
        INNER JOIN ventas v ON a.venta_id = v.id
        LEFT JOIN usuarios u ON a.usuario_id = u.id
        WHERE a.cliente_id = ?
        ORDER BY a.id DESC
        LIMIT 50
    ");
    $stmtA->bind_param("i", $id);
    $stmtA->execute();
    $resA = $stmtA->get_result();
    $abonos = [];
    while ($a = $resA->fetch_assoc()) {
        $abonos[] = [
            'id'             => intval($a['id']),
            'venta_id'       => intval($a['venta_id']),
            'numero_factura' => $a['numero_factura'],
            'monto'          => round(floatval($a['monto']), 2),
            'metodo_pago'    => $a['metodo_pago'],
            'moneda'         => $a['moneda'],
            'es_prima'       => intval($a['es_prima']) === 1,
            'saldo_anterior' => round(floatval($a['saldo_anterior']), 2),
            'saldo_nuevo'    => round(floatval($a['saldo_nuevo']), 2),
            'notas'          => $a['notas'] ?? '',
            'status'         => $a['status'],
            'usuario'        => $a['usuario_nombre'],
            'fecha'          => date('d/m/Y h:i A', strtotime($a['fecha']))
        ];
    }
    $stmtA->close();

    $limite = ($cliente['limite_credito'] !== null && $cliente['limite_credito'] !== '') ? round(floatval($cliente['limite_credito']), 2) : null;

    echo json_encode([
        "status" => "success",
        "cliente" => [
            'id'                 => intval($cliente['id']),
            'nombre'             => $cliente['nombre'],
            'telefono'           => $cliente['telefono'] ?? '',
            'cedula_ruc'         => $cliente['cedula_ruc'] ?? '',
            'email'              => $cliente['email'] ?? '',
            'direccion'          => $cliente['direccion'] ?? '',
            'permite_credito'    => intval($cliente['permite_credito']) === 1,
            'limite_credito'     => $limite,
            'tipo_dia_pago'      => $cliente['tipo_dia_pago'] ?? 'FLEXIBLE',
            'dia_pago'           => $cliente['dia_pago'],
            'dia_pago_texto'     => etiquetaDiaPago($cliente['tipo_dia_pago'] ?? 'FLEXIBLE', $cliente['dia_pago']),
            'notas'              => $cliente['notas'] ?? '',
            'deuda_total'        => round($deudaTotal, 2),
            'total_comprado'     => round($totalComprado, 2),
            'facturas_pendientes'=> $facturasPendientes,
            'disponible'         => ($limite !== null) ? round(max(0, $limite - $deudaTotal), 2) : null
        ],
        "ventas" => $ventas,
        "abonos" => $abonos
    ]);
    exit;
}

// ============================================================================
// 4. GUARDAR NUEVO CLIENTE
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'guardar') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    $nombre     = trim($_POST['nombre'] ?? '');
    $telefono   = trim($_POST['telefono'] ?? '');
    $cedula_ruc = trim($_POST['cedula_ruc'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $direccion  = trim($_POST['direccion'] ?? '');
    $notas      = trim($_POST['notas'] ?? '');

    if ($nombre === '') {
        echo json_encode(["status" => "error", "message" => "El nombre del cliente es obligatorio."]);
        exit;
    }

    // Configuración de crédito: solo el Administrador puede habilitar crédito o fijar límite
    $permite_credito = 0;
    $limite_credito  = null;
    $tipo_dia_pago   = 'FLEXIBLE';
    $dia_pago        = null;

    if ($es_admin) {
        $permite_credito = !empty($_POST['permite_credito']) ? 1 : 0;

        $limiteRaw = trim($_POST['limite_credito'] ?? '');
        if ($limiteRaw !== '' && is_numeric($limiteRaw) && floatval($limiteRaw) > 0) {
            $limite_credito = round(floatval($limiteRaw), 2);
        } else {
            $limite_credito = null; // Sin tope
        }

        $tipoDiaRaw = strtoupper(trim($_POST['tipo_dia_pago'] ?? 'FLEXIBLE'));
        $diaDigitado = intval($_POST['dia_pago'] ?? 0);
        if (in_array($tipoDiaRaw, ['FLEXIBLE', '15', '30', 'PERSONALIZADO'])) {
            $tipo_dia_pago = $tipoDiaRaw;
        }
        // Si digitó un día personalizado (1-31) aunque no haya hecho clic en el botón, tomarlo automáticamente
        if ($tipo_dia_pago === 'FLEXIBLE' && $diaDigitado >= 1 && $diaDigitado <= 31) {
            $tipo_dia_pago = 'PERSONALIZADO';
        }
        if ($tipo_dia_pago === '15') {
            $dia_pago = 15;
        } elseif ($tipo_dia_pago === '30') {
            $dia_pago = 30;
        } elseif ($tipo_dia_pago === 'PERSONALIZADO') {
            if ($diaDigitado < 1 || $diaDigitado > 31) {
                echo json_encode(["status" => "error", "message" => "El día de pago personalizado debe ser un número entre 1 y 31."]);
                exit;
            }
            $dia_pago = $diaDigitado;
        }
    }

    $stmt = $conn->prepare("
        INSERT INTO clientes (nombre, telefono, cedula_ruc, email, direccion, activo, permite_credito, limite_credito, tipo_dia_pago, dia_pago, notas)
        VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "sssssidsis",
        $nombre,
        $telefono,
        $cedula_ruc,
        $email,
        $direccion,
        $permite_credito,
        $limite_credito,
        $tipo_dia_pago,
        $dia_pago,
        $notas
    );

    // Manejo correcto de NULL en limite_credito y dia_pago con bind_param
    if ($stmt->execute()) {
        $nuevoId = $conn->insert_id;
        $stmt->close();

        // Asegurar NULL real cuando no se indicó tope o día
        if ($limite_credito === null) {
            $conn->query("UPDATE clientes SET limite_credito = NULL WHERE id = " . intval($nuevoId));
        }
        if ($dia_pago === null) {
            $conn->query("UPDATE clientes SET dia_pago = NULL WHERE id = " . intval($nuevoId));
        }

        // Auditoría
        $txtCredito = $permite_credito
            ? ('Crédito: SÍ | Tope: ' . ($limite_credito !== null ? 'C$ ' . number_format($limite_credito, 2) : 'Sin límite') . ' | Pago: ' . etiquetaDiaPago($tipo_dia_pago, $dia_pago))
            : 'Crédito: Solo Contado';
        $descAud = "Cliente: $nombre | Tel: " . ($telefono ?: 'N/A') . " | $txtCredito";
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('clientes', ?, 'Nuevo cliente', NULL, ?, ?, NOW())");
        $stmtAud->bind_param("isi", $nuevoId, $descAud, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();

        echo json_encode([
            "status"  => "success",
            "message" => "Cliente registrado correctamente.",
            "cliente" => [
                'id'                  => intval($nuevoId),
                'nombre'              => $nombre,
                'telefono'            => $telefono,
                'cedula_ruc'          => $cedula_ruc,
                'permite_credito'     => $permite_credito === 1,
                'limite_credito'      => $limite_credito,
                'deuda_actual'        => 0.00,
                'disponible'          => $limite_credito,
                'tipo_dia_pago'       => $tipo_dia_pago,
                'dia_pago'            => $dia_pago,
                'dia_pago_texto'      => etiquetaDiaPago($tipo_dia_pago, $dia_pago),
                'fecha_pago_sugerida' => calcularFechaProximoPago($tipo_dia_pago, $dia_pago)
            ]
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error al guardar el cliente: " . $conn->error]);
    }
    exit;
}

// ============================================================================
// 5. EDITAR CLIENTE
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'editar') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    $id         = intval($_POST['id'] ?? 0);
    $nombre     = trim($_POST['nombre'] ?? '');
    $telefono   = trim($_POST['telefono'] ?? '');
    $cedula_ruc = trim($_POST['cedula_ruc'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $direccion  = trim($_POST['direccion'] ?? '');
    $notas      = trim($_POST['notas'] ?? '');

    if ($id <= 0) {
        echo json_encode(["status" => "error", "message" => "ID de cliente inválido."]);
        exit;
    }
    if ($id === 1) {
        echo json_encode(["status" => "error", "message" => "El Cliente General predeterminado no puede modificarse."]);
        exit;
    }
    if ($nombre === '') {
        echo json_encode(["status" => "error", "message" => "El nombre del cliente es obligatorio."]);
        exit;
    }

    $stmtPrev = $conn->prepare("SELECT * FROM clientes WHERE id = ? LIMIT 1");
    $stmtPrev->bind_param("i", $id);
    $stmtPrev->execute();
    $prev = $stmtPrev->get_result()->fetch_assoc();
    $stmtPrev->close();

    if (!$prev) {
        echo json_encode(["status" => "error", "message" => "El cliente no existe."]);
        exit;
    }

    if ($es_admin) {
        $permite_credito = !empty($_POST['permite_credito']) ? 1 : 0;

        $limiteRaw = trim($_POST['limite_credito'] ?? '');
        if ($limiteRaw !== '' && is_numeric($limiteRaw) && floatval($limiteRaw) > 0) {
            $limite_credito = round(floatval($limiteRaw), 2);
        } else {
            $limite_credito = null;
        }

        $tipo_dia_pago = 'FLEXIBLE';
        $dia_pago      = null;
        $tipoDiaRaw    = strtoupper(trim($_POST['tipo_dia_pago'] ?? 'FLEXIBLE'));
        $diaDigitado   = intval($_POST['dia_pago'] ?? 0);
        if (in_array($tipoDiaRaw, ['FLEXIBLE', '15', '30', 'PERSONALIZADO'])) {
            $tipo_dia_pago = $tipoDiaRaw;
        }
        if ($tipo_dia_pago === 'FLEXIBLE' && $diaDigitado >= 1 && $diaDigitado <= 31) {
            $tipo_dia_pago = 'PERSONALIZADO';
        }
        if ($tipo_dia_pago === '15') {
            $dia_pago = 15;
        } elseif ($tipo_dia_pago === '30') {
            $dia_pago = 30;
        } elseif ($tipo_dia_pago === 'PERSONALIZADO') {
            if ($diaDigitado < 1 || $diaDigitado > 31) {
                echo json_encode(["status" => "error", "message" => "El día de pago personalizado debe ser un número entre 1 y 31."]);
                exit;
            }
            $dia_pago = $diaDigitado;
        }

        $stmt = $conn->prepare("
            UPDATE clientes
            SET nombre = ?, telefono = ?, cedula_ruc = ?, email = ?, direccion = ?,
                permite_credito = ?, limite_credito = ?, tipo_dia_pago = ?, dia_pago = ?, notas = ?
            WHERE id = ?
        ");
        $stmt->bind_param(
            "sssssidsisi",
            $nombre,
            $telefono,
            $cedula_ruc,
            $email,
            $direccion,
            $permite_credito,
            $limite_credito,
            $tipo_dia_pago,
            $dia_pago,
            $notas,
            $id
        );
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok) {
            if ($limite_credito === null) {
                $conn->query("UPDATE clientes SET limite_credito = NULL WHERE id = " . intval($id));
            }
            if ($dia_pago === null) {
                $conn->query("UPDATE clientes SET dia_pago = NULL WHERE id = " . intval($id));
            }
        }
    } else {
        // Vendedor: solo actualiza datos de contacto, sin tocar crédito ni límites
        $stmt = $conn->prepare("
            UPDATE clientes
            SET nombre = ?, telefono = ?, cedula_ruc = ?, email = ?, direccion = ?, notas = ?
            WHERE id = ?
        ");
        $stmt->bind_param("ssssssi", $nombre, $telefono, $cedula_ruc, $email, $direccion, $notas, $id);
        $ok = $stmt->execute();
        $stmt->close();
    }

    if ($ok) {
        $descNuevo = "Cliente: $nombre | Tel: " . ($telefono ?: 'N/A');
        if ($es_admin) {
            $descNuevo .= $permite_credito
                ? (' | Crédito: SÍ (' . ($limite_credito !== null ? 'Tope C$ ' . number_format($limite_credito, 2) : 'Sin límite') . ', ' . etiquetaDiaPago($tipo_dia_pago, $dia_pago) . ')')
                : ' | Crédito: NO';
        }
        $descAnt = "Cliente: {$prev['nombre']} | Tel: " . ($prev['telefono'] ?: 'N/A');
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('clientes', ?, 'Edición de cliente', ?, ?, ?, NOW())");
        $stmtAud->bind_param("issi", $id, $descAnt, $descNuevo, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();

        echo json_encode(["status" => "success", "message" => "Cliente actualizado correctamente."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error al actualizar cliente: " . $conn->error]);
    }
    exit;
}

// ============================================================================
// 6. ACTIVAR / INACTIVAR CLIENTE (SOLO ADMIN)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'cambiar_estado') {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');

    if (!$es_admin) {
        echo json_encode(["status" => "error", "message" => "Solo un administrador puede activar o inactivar clientes."]);
        exit;
    }

    $id     = intval($_POST['id'] ?? 0);
    $activo = intval($_POST['activo'] ?? 0) === 1 ? 1 : 0;

    if ($id <= 1) {
        echo json_encode(["status" => "error", "message" => "No se puede desactivar el Cliente General predeterminado."]);
        exit;
    }

    // Si intenta desactivar, verificar si tiene saldo pendiente
    if ($activo === 0) {
        $stmtDeuda = $conn->prepare("SELECT COALESCE(SUM(saldo_pendiente), 0) AS deuda FROM ventas WHERE cliente_id = ? AND tipo_venta = 'CREDITO' AND status NOT IN ('ANULADO','CANCELADO') AND saldo_pendiente > 0");
        $stmtDeuda->bind_param("i", $id);
        $stmtDeuda->execute();
        $deuda = floatval($stmtDeuda->get_result()->fetch_assoc()['deuda'] ?? 0);
        $stmtDeuda->close();

        if ($deuda > 0.009) {
            echo json_encode(["status" => "error", "message" => "No se puede desactivar este cliente porque todavía tiene un saldo pendiente de C$ " . number_format($deuda, 2) . "."]);
            exit;
        }
    }

    $stmt = $conn->prepare("UPDATE clientes SET activo = ? WHERE id = ?");
    $stmt->bind_param("ii", $activo, $id);
    if ($stmt->execute()) {
        $stmt->close();

        $valAnt = $activo === 1 ? 'Inactivo' : 'Activo';
        $valNvo = $activo === 1 ? 'Activo' : 'Inactivo';
        $stmtAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES ('clientes', ?, 'Estado cliente', ?, ?, ?, NOW())");
        $stmtAud->bind_param("issi", $id, $valAnt, $valNvo, $usuario_id);
        $stmtAud->execute();
        $stmtAud->close();

        echo json_encode(["status" => "success", "message" => $activo === 1 ? "Cliente reactivado." : "Cliente inactivado."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error al actualizar estado."]);
    }
    exit;
}

// ============================================================================
// 7. EXPORTAR CLIENTES A EXCEL / CSV
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $accion === 'exportar_clientes') {
    $filtro = trim($_GET['filtro'] ?? 'todos');

    $sql = "
        SELECT c.*,
               COALESCE((
                   SELECT SUM(v.saldo_pendiente)
                   FROM ventas v
                   WHERE v.cliente_id = c.id
                     AND v.tipo_venta = 'CREDITO'
                     AND v.status NOT IN ('ANULADO', 'CANCELADO')
                     AND v.saldo_pendiente > 0
               ), 0) AS deuda_actual,
               COALESCE((
                   SELECT COUNT(*)
                   FROM ventas v
                   WHERE v.cliente_id = c.id AND v.status NOT IN ('ANULADO', 'CANCELADO')
               ), 0) AS total_compras
        FROM clientes c
        WHERE c.id > 1
        ORDER BY deuda_actual DESC, c.nombre ASC
    ";
    $res = $conn->query($sql);

    $nombreArchivo = "clientes_garagon_" . date("Y-m-d_H-i-s") . ".csv";
    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"$nombreArchivo\"");

    echo "\xEF\xBB\xBF";
    $out = fopen("php://output", "w");
    fputcsv($out, [
        "ID",
        "Nombre",
        "Teléfono",
        "Cédula / RUC",
        "Correo",
        "Dirección",
        "Crédito Habilitado",
        "Tope de Crédito (C$)",
        "Día de Pago",
        "Compras Realizadas",
        "Saldo Pendiente (C$)",
        "Saldo Pendiente ($ USD)",
        "Estado",
        "Notas"
    ], ";");

    $tasa = defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62;
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $deuda = round(floatval($row['deuda_actual']), 2);
            if ($filtro === 'con_deuda' && $deuda <= 0) continue;
            if ($filtro === 'con_credito' && intval($row['permite_credito']) !== 1) continue;

            $topeTxt = ($row['limite_credito'] !== null && $row['limite_credito'] !== '')
                ? number_format(floatval($row['limite_credito']), 2, '.', '')
                : 'Sin límite';

            fputcsv($out, [
                $row['id'],
                $row['nombre'],
                $row['telefono'] ?? '',
                $row['cedula_ruc'] ?? '',
                $row['email'] ?? '',
                $row['direccion'] ?? '',
                intval($row['permite_credito']) === 1 ? 'SÍ' : 'NO',
                $topeTxt,
                etiquetaDiaPago($row['tipo_dia_pago'] ?? 'FLEXIBLE', $row['dia_pago']),
                intval($row['total_compras']),
                number_format($deuda, 2, '.', ''),
                number_format($deuda / $tasa, 2, '.', ''),
                intval($row['activo']) === 1 ? 'ACTIVO' : 'INACTIVO',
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
