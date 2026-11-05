<?php
session_start();
require_once __DIR__ . '/../config/conexion.php';

// Verificar autenticación
if (!isset($_SESSION['id_usuario']) && !isset($_SESSION['usuario_id'])) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$tipo_exportacion = trim($_GET['tipo_exportacion'] ?? 'todos');
$producto_id      = !empty($_GET['producto_id']) ? intval($_GET['producto_id']) : 0;
$estado_filtro    = trim($_GET['estado'] ?? '');
$fecha_desde      = trim($_GET['fecha_desde'] ?? '');
$fecha_hasta      = trim($_GET['fecha_hasta'] ?? '');

$whereClauses = ["p.activo = 1"];
$params = [];
$types  = "";

if ($tipo_exportacion === 'producto' && $producto_id > 0) {
    $whereClauses[] = "p.id = ?";
    $params[] = $producto_id;
    $types   .= "i";
} elseif ($tipo_exportacion === 'estado' && !empty($estado_filtro)) {
    if ($estado_filtro === 'activas') {
        $whereClauses[] = "pr.activo = 1 AND (pr.fecha_fin IS NULL OR pr.fecha_fin >= NOW())";
    } elseif ($estado_filtro === 'pausadas') {
        $whereClauses[] = "pr.activo = 0 AND (pr.fecha_fin IS NULL OR pr.fecha_fin >= NOW())";
    } elseif ($estado_filtro === 'expiradas') {
        $whereClauses[] = "pr.fecha_fin IS NOT NULL AND pr.fecha_fin < NOW()";
    }
} elseif ($tipo_exportacion === 'fecha' && !empty($fecha_desde) && !empty($fecha_hasta)) {
    $whereClauses[] = "(DATE(pr.fecha_inicio) <= ? AND (pr.fecha_fin IS NULL OR DATE(pr.fecha_fin) >= ?))";
    $params[] = $fecha_hasta;
    $params[] = $fecha_desde;
    $types   .= "ss";
}

$sqlWhere = " WHERE " . implode(" AND ", $whereClauses);

$sql = "
    SELECT pr.*, 
           p.id AS producto_id, 
           p.nombre AS prod_nombre, 
           p.sku, 
           p.precio_venta, 
           c.nombre AS categoria_nombre,
           pp.variante_id,
           vp.nombre_variante,
           vp.sku_variante,
           vp.precio_venta AS variante_precio_venta
    FROM promociones pr
    INNER JOIN producto_promocion pp ON pr.id = pp.promocion_id
    INNER JOIN productos p ON pp.producto_id = p.id
    LEFT JOIN variantes_producto vp ON pp.variante_id = vp.id
    LEFT JOIN categorias c ON p.categoria_id = c.id
    $sqlWhere
    ORDER BY pr.id DESC
";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    $resultado = $conn->query($sql);
}

$nombreArchivo = "promociones_descuentos_" . date("Y-m-d_H-i-s") . ".csv";
header("Content-Type: text/csv; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$nombreArchivo\"");

// BOM UTF-8 para Excel
echo "\xEF\xBB\xBF";

$salida = fopen("php://output", "w");

// Cabeceras del archivo Excel CSV
fputcsv($salida, [
    "ID Promoción",
    "Nombre de la Campaña",
    "Perfume Aplicable",
    "Presentación / Variante",
    "SKU",
    "Categoría",
    "Precio Regular ($)",
    "Tipo de Descuento",
    "Valor Descuento",
    "Precio con Descuento ($)",
    "Ahorro ($)",
    "Fecha de Inicio",
    "Fecha de Vencimiento",
    "Estado"
], ";");

if ($resultado) {
    while ($row = $resultado->fetch_assoc()) {
        $tieneVar = !empty($row['variante_id']) && !empty($row['nombre_variante']);
        $precioBase = floatval($tieneVar ? ($row['variante_precio_venta'] ?: $row['precio_venta']) : $row['precio_venta']);
        $valDesc    = floatval($row['valor_descuento']);
        $tipo       = $row['tipo_promocion'];
        $skuFinal   = $tieneVar ? ($row['sku_variante'] ?: $row['sku']) : $row['sku'];
        $varTexto   = $tieneVar ? $row['nombre_variante'] : 'Principal / Estándar';

        if ($tipo === 'PORCENTAJE') {
            $ahorro = $precioBase * ($valDesc / 100);
            $precioFinal = $precioBase - $ahorro;
            $descTexto = number_format($valDesc, 0) . "%";
        } else {
            $ahorro = $valDesc;
            $precioFinal = max(0, $precioBase - $valDesc);
            $descTexto = "$" . number_format($valDesc, 2);
        }

        $esExp = (!empty($row['fecha_fin']) && strtotime($row['fecha_fin']) < time());
        if ($esExp) {
            $estadoTexto = "Expirada / Vencida";
        } elseif ($row['activo'] == 1) {
            $estadoTexto = "Activa";
        } else {
            $estadoTexto = "Pausada / Inactiva";
        }

        fputcsv($salida, [
            "#" . $row['id'],
            $row['nombre'] ?? 'Descuento',
            $row['prod_nombre'] ?? 'Perfume',
            $varTexto,
            $skuFinal ?? 'S/N',
            $row['categoria_nombre'] ?? 'Sin Categoría',
            number_format($precioBase, 2, '.', ''),
            $tipo === 'PORCENTAJE' ? 'Porcentaje' : 'Monto Fijo',
            $descTexto,
            number_format($precioFinal, 2, '.', ''),
            number_format($ahorro, 2, '.', ''),
            !empty($row['fecha_inicio']) ? date("d/m/Y", strtotime($row['fecha_inicio'])) : 'Inmediato',
            !empty($row['fecha_fin']) ? date("d/m/Y", strtotime($row['fecha_fin'])) : 'Sin vencimiento',
            $estadoTexto
        ], ";");
    }
}

fclose($salida);
exit;
