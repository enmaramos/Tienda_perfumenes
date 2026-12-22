<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("../config/conexion.php");
$puedeVerAudDemo = esPropietarioTecnico($conn);
$filtroAudDemoSql = $puedeVerAudDemo
    ? ""
    : (" AND COALESCE(ac.usuario_id, 0) <> " . DEMO_USER_ID . " AND NOT (ac.tabla_afectada IN ('usuarios', 'accesos') AND ac.registro_id = " . DEMO_USER_ID . ") ");

/*
=========================================
BUSCAR AUDITORIA AJAX
=========================================
*/
if (isset($_POST['accion']) && $_POST['accion'] === 'buscar') {
    $buscar = trim($_POST['buscar'] ?? '');

    $sql = "
    SELECT
        ac.id AS id_log,
        ac.tabla_afectada,

        CASE
            WHEN ac.tabla_afectada = 'productos'
                THEN p.nombre
            WHEN ac.tabla_afectada = 'variantes_producto'
                THEN vp.nombre_variante
            WHEN ac.tabla_afectada = 'compras'
                THEN COALESCE(
                    (
                        SELECT GROUP_CONCAT(DISTINCT
                            CASE
                                WHEN dc.variante_id IS NOT NULL AND vp2.id IS NOT NULL
                                THEN vp2.nombre_variante
                                ELSE p2.nombre
                            END
                            SEPARATOR ', '
                        )
                        FROM detalle_compras dc
                        INNER JOIN productos p2 ON dc.producto_id = p2.id
                        LEFT JOIN variantes_producto vp2 ON dc.variante_id = vp2.id
                        WHERE dc.compra_id = ac.registro_id
                    ),
                    cm.numero_orden
                )
            WHEN ac.tabla_afectada = 'ventas'
                THEN COALESCE(
                    (
                        SELECT GROUP_CONCAT(DISTINCT p3.nombre SEPARATOR ', ')
                        FROM detalle_ventas dv
                        INNER JOIN productos p3 ON dv.producto_id = p3.id
                        WHERE dv.venta_id = ac.registro_id
                    ),
                    v.numero_factura,
                    'Venta'
                )
            WHEN ac.tabla_afectada = 'cajas'
                THEN CASE
                    WHEN UPPER(ac.campo_modificado) = 'APERTURA' THEN 'Apertura de caja'
                    WHEN UPPER(ac.campo_modificado) = 'CIERRE' THEN 'Cierre de caja'
                    WHEN UPPER(ac.campo_modificado) = 'ENTRADA CAJA' THEN 'Entrada de efectivo'
                    WHEN UPPER(ac.campo_modificado) = 'RETIRO CAJA' THEN 'Retiro de efectivo'
                    WHEN UPPER(ac.campo_modificado) = 'CONFIG CAJA ADMIN' THEN 'Política de Caja (Admins)'
                    ELSE 'Movimiento de caja'
                END
            WHEN ac.tabla_afectada = 'clientes'
                THEN COALESCE(
                    cl.nombre,
                    TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(ac.valor_nuevo, '|', 1), 'Cliente:', -1)),
                    'Cliente'
                )
            WHEN ac.tabla_afectada = 'abonos_credito'
                THEN COALESCE(
                    CONCAT(COALESCE(cl_ab.nombre, 'Cliente'), IF(v_ab.numero_factura IS NOT NULL, CONCAT(' (', v_ab.numero_factura, ')'), '')),
                    'Abono de crédito'
                )
            WHEN ac.tabla_afectada = 'proveedores'
                THEN pr.nombre
            WHEN ac.tabla_afectada = 'categorias'
                THEN c.nombre
            WHEN ac.tabla_afectada = 'marcas'
                THEN COALESCE(m.nombre, 'Marca')
            WHEN ac.tabla_afectada = 'usuarios'
                THEN us.nombre
            WHEN ac.tabla_afectada = 'accesos'
                THEN COALESCE(
                    CONCAT(us_acc.nombre, ' (', IF(us_acc.rol_id = 1, 'Administrador', 'Vendedor'), ')'),
                    u.nombre,
                    'Acceso al sistema'
                )
            WHEN ac.tabla_afectada = 'promociones'
                THEN COALESCE(pr_promo.nombre, 'Promoción')
            WHEN ac.tabla_afectada = 'regalias'
                THEN COALESCE(
                    CONCAT(
                        COALESCE(vp_reg.nombre_variante, p_reg.nombre, 'Artículo de regalía'),
                        IF(reg.destinatario IS NOT NULL AND reg.destinatario <> '', CONCAT(' (', reg.destinatario, ')'), '')
                    ),
                    'Regalía'
                )
            WHEN ac.tabla_afectada = 'promociones_regalias'
                THEN COALESCE(
                    pr_reg.nombre,
                    TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(ac.valor_nuevo, '|', 1), 'Promo:', -1)),
                    'Promoción de regalía'
                )
            WHEN ac.tabla_afectada = 'configuracion_web'
                THEN 'Portal Web & Tienda'
            WHEN ac.tabla_afectada = 'respaldos'
                THEN COALESCE(ac.valor_anterior, 'Respaldo Base de Datos')
            ELSE 'Registro del sistema'
        END AS elemento_modificado,

        ac.campo_modificado,
        ac.valor_anterior,
        ac.valor_nuevo,
        ac.fecha,
        u.nombre AS usuario

    FROM auditoria_cambios ac
    LEFT JOIN productos p ON ac.tabla_afectada = 'productos' AND ac.registro_id = p.id
    LEFT JOIN variantes_producto vp ON ac.tabla_afectada = 'variantes_producto' AND ac.registro_id = vp.id
    LEFT JOIN compras cm ON ac.tabla_afectada = 'compras' AND ac.registro_id = cm.id
    LEFT JOIN ventas v ON ac.tabla_afectada = 'ventas' AND ac.registro_id = v.id
    LEFT JOIN clientes cl ON ac.tabla_afectada = 'clientes' AND ac.registro_id = cl.id
    LEFT JOIN abonos_credito ab ON ac.tabla_afectada = 'abonos_credito' AND ac.registro_id = ab.id
    LEFT JOIN clientes cl_ab ON ab.cliente_id = cl_ab.id
    LEFT JOIN ventas v_ab ON ab.venta_id = v_ab.id
    LEFT JOIN proveedores pr ON ac.tabla_afectada = 'proveedores' AND ac.registro_id = pr.id
    LEFT JOIN categorias c ON ac.tabla_afectada = 'categorias' AND ac.registro_id = c.id
    LEFT JOIN marcas m ON ac.tabla_afectada = 'marcas' AND ac.registro_id = m.id
    LEFT JOIN usuarios us ON ac.tabla_afectada = 'usuarios' AND ac.registro_id = us.id
    LEFT JOIN usuarios us_acc ON ac.tabla_afectada = 'accesos' AND ac.registro_id = us_acc.id
    LEFT JOIN promociones pr_promo ON ac.tabla_afectada = 'promociones' AND ac.registro_id = pr_promo.id
    LEFT JOIN regalias reg ON ac.tabla_afectada = 'regalias' AND ac.registro_id = reg.id
    LEFT JOIN productos p_reg ON reg.producto_id = p_reg.id
    LEFT JOIN variantes_producto vp_reg ON reg.variante_id = vp_reg.id
    LEFT JOIN promociones_regalias pr_reg ON ac.tabla_afectada = 'promociones_regalias' AND ac.registro_id = pr_reg.id
    LEFT JOIN usuarios u ON ac.usuario_id = u.id

    WHERE NOT (ac.tabla_afectada = 'compras' AND ac.campo_modificado = 'Estado' AND ac.valor_nuevo LIKE 'RECIBIDO%')
    {$filtroAudDemoSql}
    ";

    $params = [];
    $types = "";

    if (!empty($buscar)) {
        $sql .= "
        AND (
            ac.tabla_afectada LIKE ?
            OR ac.campo_modificado LIKE ?
            OR p.nombre LIKE ?
            OR vp.nombre_variante LIKE ?
            OR cm.numero_orden LIKE ?
            OR pr.nombre LIKE ?
            OR c.nombre LIKE ?
            OR us.nombre LIKE ?
            OR cl.nombre LIKE ?
            OR cl_ab.nombre LIKE ?
            OR v_ab.numero_factura LIKE ?
            OR p_reg.nombre LIKE ?
            OR reg.destinatario LIKE ?
            OR pr_reg.nombre LIKE ?
            OR u.nombre LIKE ?
            OR DATE_FORMAT(ac.fecha, '%d/%m/%Y %H:%i') LIKE ?
        )
        ";

        $busqueda = "%{$buscar}%";
        for ($i = 0; $i < 16; $i++) {
            $params[] = $busqueda;
            $types .= "s";
        }
    }

    $sql .= " ORDER BY ac.fecha DESC";

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $resultado = $stmt->get_result();

    $datos = [];
    while ($fila = $resultado->fetch_assoc()) {
        $datos[] = $fila;
    }

    echo json_encode([
        "success" => true,
        "auditoria" => $datos
    ]);
    exit;
}

/*
=========================================
================ EXPORTAR ===============
=========================================
*/
$fechaDesde = $_GET["fecha_desde"] ?? "";
$fechaHasta = $_GET["fecha_hasta"] ?? "";
$tabla      = $_GET["tabla"] ?? "";
$usuario    = $_GET["usuario"] ?? "";

$params = [];
$types  = "";

$sql = "
SELECT
    ac.tabla_afectada,

    CASE
        WHEN ac.tabla_afectada = 'productos'
            THEN p.nombre
        WHEN ac.tabla_afectada = 'variantes_producto'
            THEN vp.nombre_variante
        WHEN ac.tabla_afectada = 'compras'
            THEN COALESCE(
                (
                    SELECT GROUP_CONCAT(DISTINCT
                        CASE
                            WHEN dc.variante_id IS NOT NULL AND vp2.id IS NOT NULL
                            THEN vp2.nombre_variante
                            ELSE p2.nombre
                        END
                        SEPARATOR ', '
                    )
                    FROM detalle_compras dc
                    INNER JOIN productos p2 ON dc.producto_id = p2.id
                    LEFT JOIN variantes_producto vp2 ON dc.variante_id = vp2.id
                    WHERE dc.compra_id = ac.registro_id
                ),
                cm.numero_orden
            )
        WHEN ac.tabla_afectada = 'ventas'
            THEN COALESCE(
                (
                    SELECT GROUP_CONCAT(DISTINCT p3.nombre SEPARATOR ', ')
                    FROM detalle_ventas dv
                    INNER JOIN productos p3 ON dv.producto_id = p3.id
                    WHERE dv.venta_id = ac.registro_id
                ),
                v.numero_factura,
                'Venta'
            )
        WHEN ac.tabla_afectada = 'cajas'
            THEN CASE
                WHEN UPPER(ac.campo_modificado) = 'APERTURA' THEN 'Apertura de caja'
                WHEN UPPER(ac.campo_modificado) = 'CIERRE' THEN 'Cierre de caja'
                WHEN UPPER(ac.campo_modificado) = 'ENTRADA CAJA' THEN 'Entrada de efectivo'
                WHEN UPPER(ac.campo_modificado) = 'RETIRO CAJA' THEN 'Retiro de efectivo'
                ELSE 'Movimiento de caja'
            END
        WHEN ac.tabla_afectada = 'clientes'
            THEN COALESCE(cl.nombre, 'Cliente')
        WHEN ac.tabla_afectada = 'abonos_credito'
            THEN COALESCE(
                CONCAT(COALESCE(cl_ab.nombre, 'Cliente'), IF(v_ab.numero_factura IS NOT NULL, CONCAT(' (', v_ab.numero_factura, ')'), '')),
                'Abono de crédito'
            )
        WHEN ac.tabla_afectada = 'proveedores'
            THEN pr.nombre
        WHEN ac.tabla_afectada = 'categorias'
            THEN c.nombre
        WHEN ac.tabla_afectada = 'marcas'
            THEN COALESCE(m.nombre, 'Marca')
        WHEN ac.tabla_afectada = 'usuarios'
            THEN us.nombre
        WHEN ac.tabla_afectada = 'accesos'
            THEN COALESCE(
                CONCAT(us_acc.nombre, ' (', IF(us_acc.rol_id = 1, 'Administrador', 'Vendedor'), ')'),
                u.nombre,
                'Acceso al sistema'
            )
        WHEN ac.tabla_afectada = 'promociones'
            THEN COALESCE(pr_promo.nombre, 'Promoción')
        WHEN ac.tabla_afectada = 'regalias'
            THEN COALESCE(
                CONCAT(
                    COALESCE(vp_reg.nombre_variante, p_reg.nombre, 'Artículo de regalía'),
                    IF(reg.destinatario IS NOT NULL AND reg.destinatario <> '', CONCAT(' (', reg.destinatario, ')'), '')
                ),
                'Regalía'
            )
        WHEN ac.tabla_afectada = 'promociones_regalias'
            THEN COALESCE(
                pr_reg.nombre,
                TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(ac.valor_nuevo, '|', 1), 'Promo:', -1)),
                'Promoción de regalía'
            )
        WHEN ac.tabla_afectada = 'configuracion_web'
            THEN 'Portal Web & Tienda'
        WHEN ac.tabla_afectada = 'respaldos'
            THEN COALESCE(ac.valor_anterior, 'Respaldo Base de Datos')
        ELSE 'Registro del sistema'
    END AS elemento_modificado,

    ac.campo_modificado,
    ac.valor_anterior,
    ac.valor_nuevo,
    ac.fecha,
    u.nombre AS usuario

FROM auditoria_cambios ac
LEFT JOIN productos p ON ac.tabla_afectada = 'productos' AND ac.registro_id = p.id
LEFT JOIN variantes_producto vp ON ac.tabla_afectada = 'variantes_producto' AND ac.registro_id = vp.id
LEFT JOIN compras cm ON ac.tabla_afectada = 'compras' AND ac.registro_id = cm.id
LEFT JOIN ventas v ON ac.tabla_afectada = 'ventas' AND ac.registro_id = v.id
LEFT JOIN clientes cl ON ac.tabla_afectada = 'clientes' AND ac.registro_id = cl.id
LEFT JOIN abonos_credito ab ON ac.tabla_afectada = 'abonos_credito' AND ac.registro_id = ab.id
LEFT JOIN clientes cl_ab ON ab.cliente_id = cl_ab.id
LEFT JOIN ventas v_ab ON ab.venta_id = v_ab.id
LEFT JOIN proveedores pr ON ac.tabla_afectada = 'proveedores' AND ac.registro_id = pr.id
LEFT JOIN categorias c ON ac.tabla_afectada = 'categorias' AND ac.registro_id = c.id
LEFT JOIN marcas m ON ac.tabla_afectada = 'marcas' AND ac.registro_id = m.id
LEFT JOIN usuarios us ON ac.tabla_afectada = 'usuarios' AND ac.registro_id = us.id
LEFT JOIN usuarios us_acc ON ac.tabla_afectada = 'accesos' AND ac.registro_id = us_acc.id
LEFT JOIN promociones pr_promo ON ac.tabla_afectada = 'promociones' AND ac.registro_id = pr_promo.id
LEFT JOIN regalias reg ON ac.tabla_afectada = 'regalias' AND ac.registro_id = reg.id
LEFT JOIN productos p_reg ON reg.producto_id = p_reg.id
LEFT JOIN variantes_producto vp_reg ON reg.variante_id = vp_reg.id
LEFT JOIN promociones_regalias pr_reg ON ac.tabla_afectada = 'promociones_regalias' AND ac.registro_id = pr_reg.id
LEFT JOIN usuarios u ON ac.usuario_id = u.id

WHERE NOT (ac.tabla_afectada = 'compras' AND ac.campo_modificado = 'Estado' AND ac.valor_nuevo LIKE 'RECIBIDO%')
";

if (!empty($fechaDesde)) {
    $sql .= " AND DATE(ac.fecha) >= ? ";
    $params[] = $fechaDesde;
    $types .= "s";
}

if (!empty($fechaHasta)) {
    $sql .= " AND DATE(ac.fecha) <= ? ";
    $params[] = $fechaHasta;
    $types .= "s";
}

if (!empty($tabla)) {
    if ($tabla === 'compras') {
        $sql .= " AND (ac.tabla_afectada = 'compras' OR ac.campo_modificado LIKE '%compra%') ";
    } elseif ($tabla === 'productos') {
        $sql .= " AND (ac.tabla_afectada IN ('productos', 'variantes_producto') AND ac.campo_modificado NOT LIKE '%compra%') ";
    } else {
        $sql .= " AND ac.tabla_afectada = ? ";
        $params[] = $tabla;
        $types .= "s";
    }
}

if (!empty($usuario)) {
    $sql .= " AND ac.usuario_id = ? ";
    $params[] = $usuario;
    $types .= "i";
}

$sql .= " ORDER BY ac.fecha DESC ";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$resultado = $stmt->get_result();

$nombreArchivo = "auditoria_" . date("Y-m-d_H-i-s") . ".csv";
header("Content-Type: text/csv; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$nombreArchivo\"");

echo "\xEF\xBB\xBF";
$salida = fopen("php://output", "w");

fputcsv($salida, [
    "Modulo Afectado",
    "Elemento Modificado",
    "Campo",
    "Valor Anterior",
    "Valor Nuevo",
    "Usuario",
    "Fecha/Hora"
], ";");

while ($fila = $resultado->fetch_assoc()) {
    $esCompraExport = (stripos($fila["campo_modificado"] ?? "", "compra") !== false) || ($fila["tabla_afectada"] === "compras");
    $nombreModuloExport = $esCompraExport ? "Compras" : match ($fila["tabla_afectada"]) {
        "productos", "variantes_producto" => "Productos",
        "clientes" => "Clientes",
        "abonos_credito" => "Créditos y Abonos",
        "accesos" => "Accesos",
        "ventas" => "Ventas",
        "cajas" => "Caja y Turnos",
        "regalias" => "Regalías",
        "promociones_regalias" => "Promos de Regalía",
        "configuracion_web" => "Configuración Web",
        default => ucfirst(str_replace("_", " ", $fila["tabla_afectada"]))
    };

    $valAntExport = trim((string)($fila["valor_anterior"] ?? ""));
    $valNvoExport = trim((string)($fila["valor_nuevo"] ?? ""));
    if ($esCompraExport && $valAntExport !== "" && is_numeric($valAntExport)) {
        $valAntExport = "Stock: $valAntExport";
    }
    if ($esCompraExport && $valNvoExport !== "" && is_numeric($valNvoExport)) {
        $valNvoExport = "Stock: $valNvoExport";
    }

    $campoExport = $fila["campo_modificado"] ?? "";
    if ($fila["tabla_afectada"] === "compras" && $campoExport === "Estado" && stripos($fila["valor_nuevo"] ?? "", "CANCELADO") !== false) {
        $campoExport = "Solicitud de compra cancelada";
    }

    $reemplazosExport = [
        'Imagen_Url'   => 'Imagen',
        'Precio_Venta' => 'Precio de Venta',
        'Stock_Minimo' => 'Stock Mínimo',
        'Stock_Maximo' => 'Stock Máximo',
        'Descripcion'  => 'Descripción',
        'Sku'          => 'SKU',
        'Categoria_Id' => 'Categoría',
        'Proveedor_Id' => 'Proveedor'
    ];
    $campoExport = str_ireplace(array_keys($reemplazosExport), array_values($reemplazosExport), $campoExport);

    if ($fila["tabla_afectada"] === "productos" && $campoExport === "Estado") {
        if (strcasecmp($valNvoExport, "Inactivo") === 0) {
            $campoExport = "producto dado de baja";
        } elseif (strcasecmp($valNvoExport, "Activo") === 0) {
            $campoExport = "producto reactivado";
        }
    }

    if ($campoExport === "Solicitud de compra cancelada") {
        $valAntExport = "";
        $valNvoExport = preg_replace('/^CANCELADO\s*\([^)]*\)\s*/i', 'CANCELADO ', $valNvoExport);
    }

    fputcsv($salida, [
        $nombreModuloExport,
        $fila["elemento_modificado"],
        $campoExport,
        str_replace(["\r", "\n"], " ", $valAntExport),
        str_replace(["\r", "\n"], " ", $valNvoExport),
        $fila["usuario"] ?? "",
        date("d/m/Y H:i:s", strtotime($fila["fecha"]))
    ], ";");
}

fclose($salida);
exit;
