<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';
include("../../config/conexion.php");

/* ==========================================
   PARÁMETROS DE FILTRADO Y PAGINACIÓN
========================================== */
$porPagina = isset($_GET['mostrar']) ? $_GET['mostrar'] : 10;
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina < 1) {
    $pagina = 1;
}

$filtroModulo = isset($_GET['modulo']) ? trim($_GET['modulo']) : '';
$filtroFecha  = isset($_GET['fecha']) ? trim($_GET['fecha']) : '';

/* ==========================================
   CONSTRUCCIÓN DE CONDICIONES WHERE
========================================== */
$whereClauses = [
    "NOT (ac.tabla_afectada = 'compras' AND ac.campo_modificado = 'Estado' AND ac.valor_nuevo LIKE 'RECIBIDO%')"
];
if (!esPropietarioTecnico($conn)) {
    $whereClauses[] = "COALESCE(ac.usuario_id, 0) <> " . DEMO_USER_ID;
    $whereClauses[] = "NOT (ac.tabla_afectada IN ('usuarios', 'accesos') AND ac.registro_id = " . DEMO_USER_ID . ")";
}
$params = [];
$types = "";

if (!empty($filtroModulo)) {
    if ($filtroModulo === 'compras') {
        $whereClauses[] = "(ac.tabla_afectada = 'compras' OR ac.campo_modificado LIKE '%compra%')";
    } elseif ($filtroModulo === 'productos') {
        $whereClauses[] = "(ac.tabla_afectada IN ('productos', 'variantes_producto') AND ac.campo_modificado NOT LIKE '%compra%')";
    } else {
        $whereClauses[] = "ac.tabla_afectada = ?";
        $params[] = $filtroModulo;
        $types .= "s";
    }
}

if (!empty($filtroFecha)) {
    $whereClauses[] = "DATE(ac.fecha) = ?";
    $params[] = $filtroFecha;
    $types .= "s";
}

$sqlWhere = "";
if (!empty($whereClauses)) {
    $sqlWhere = " WHERE " . implode(" AND ", $whereClauses);
}

/* ==========================================
   TOTAL DE REGISTROS (CON FILTROS)
========================================== */
$sqlTotal = "SELECT COUNT(*) AS total FROM auditoria_cambios ac" . $sqlWhere;
$stmtTotal = $conn->prepare($sqlTotal);
if (!empty($params)) {
    $stmtTotal->bind_param($types, ...$params);
}
$stmtTotal->execute();
$totalRegistros = $stmtTotal->get_result()->fetch_assoc()['total'];

/* ==========================================
   LIMIT
========================================== */
$limitSQL = "";
if ($porPagina !== "todos") {
    $inicio = ($pagina - 1) * (int)$porPagina;
    $limitSQL = " LIMIT " . (int)$inicio . ", " . (int)$porPagina;
}

/* ==========================================
   CONSULTA PRINCIPAL (CON FILTROS)
========================================== */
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
                CONCAT('ID: ', ac.registro_id)
            )
        WHEN ac.tabla_afectada = 'proveedores'
            THEN pr.nombre
        WHEN ac.tabla_afectada = 'categorias'
            THEN c.nombre
        WHEN ac.tabla_afectada = 'marcas'
            THEN COALESCE(
                m.nombre,
                TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(ac.valor_nuevo, '|', 1), 'Nombre:', -1)),
                CONCAT('ID: ', ac.registro_id)
            )
        WHEN ac.tabla_afectada = 'usuarios'
            THEN us.nombre
        WHEN ac.tabla_afectada = 'accesos'
            THEN COALESCE(
                CONCAT(us_acc.nombre, ' (', IF(us_acc.rol_id = 1, 'Administrador', 'Vendedor'), ')'),
                u.nombre,
                'Acceso al sistema'
            )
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
    END AS elemento,

    ac.campo_modificado,
    ac.valor_anterior,
    ac.valor_nuevo,
    ac.fecha,

    u.nombre AS usuario

FROM auditoria_cambios ac

LEFT JOIN productos p
    ON ac.tabla_afectada = 'productos'
    AND ac.registro_id = p.id

LEFT JOIN variantes_producto vp
    ON ac.tabla_afectada = 'variantes_producto'
    AND ac.registro_id = vp.id

LEFT JOIN compras cm
    ON ac.tabla_afectada = 'compras'
    AND ac.registro_id = cm.id

LEFT JOIN ventas v
    ON ac.tabla_afectada = 'ventas'
    AND ac.registro_id = v.id

LEFT JOIN proveedores pr
    ON ac.tabla_afectada = 'proveedores'
    AND ac.registro_id = pr.id

LEFT JOIN categorias c
    ON ac.tabla_afectada = 'categorias'
    AND ac.registro_id = c.id

LEFT JOIN marcas m
    ON ac.tabla_afectada = 'marcas'
    AND ac.registro_id = m.id

LEFT JOIN usuarios us
    ON ac.tabla_afectada = 'usuarios'
    AND ac.registro_id = us.id

LEFT JOIN usuarios us_acc
    ON ac.tabla_afectada = 'accesos'
    AND ac.registro_id = us_acc.id

LEFT JOIN promociones pr_promo
    ON ac.tabla_afectada = 'promociones'
    AND ac.registro_id = pr_promo.id

LEFT JOIN regalias reg
    ON ac.tabla_afectada = 'regalias'
    AND ac.registro_id = reg.id

LEFT JOIN productos p_reg
    ON reg.producto_id = p_reg.id

LEFT JOIN variantes_producto vp_reg
    ON reg.variante_id = vp_reg.id

LEFT JOIN promociones_regalias pr_reg
    ON ac.tabla_afectada = 'promociones_regalias'
    AND ac.registro_id = pr_reg.id

LEFT JOIN clientes cl
    ON ac.tabla_afectada = 'clientes'
    AND ac.registro_id = cl.id

LEFT JOIN abonos_credito ab
    ON ac.tabla_afectada = 'abonos_credito'
    AND ac.registro_id = ab.id

LEFT JOIN clientes cl_ab
    ON ab.cliente_id = cl_ab.id

LEFT JOIN ventas v_ab
    ON ab.venta_id = v_ab.id

LEFT JOIN usuarios u
    ON ac.usuario_id = u.id

$sqlWhere

ORDER BY ac.fecha DESC

$limitSQL
";

$stmtMain = $conn->prepare($sql);
if (!empty($params)) {
    $stmtMain->bind_param($types, ...$params);
}
$stmtMain->execute();
$resultado = $stmtMain->get_result();

if (!$resultado) {
    die("Error SQL: " . $conn->error);
}

/* ==========================================
   TOTAL DE PÁGINAS
========================================== */
$totalPaginas = ($porPagina === "todos") ? 1 : ceil($totalRegistros / (int)$porPagina);

/* ==========================================
   OBTENER LOS USUARIOS DE LA TABLA DE AUDITORIA 
========================================== */
$sqlUsuarios = "
    SELECT DISTINCT
        u.id,
        u.nombre
    FROM auditoria_cambios ac
    INNER JOIN usuarios u
        ON ac.usuario_id = u.id
    ORDER BY u.nombre ASC
";
$resultadoUsuarios = $conn->query($sqlUsuarios);
$usuarios = [];
while ($fila = $resultadoUsuarios->fetch_assoc()) {
    $usuarios[] = $fila;
}
?>

<!-- Main Content -->
<main class="pt-24 pb-32 px-8 w-full">
    <div class="w-full space-y-6">

        <!-- ======================= CONTROLES DE BÚSQUEDA, FILTROS Y ACCIONES ======================= -->
        <form method="GET" class="flex flex-col lg:flex-row items-center justify-between gap-4 frosted-card p-5 rounded-2xl shadow-sm bg-white/60 backdrop-blur-md border border-rose-200/85 relative overflow-visible">

            <!-- Preservar el parámetro de paginación o mostrar al filtrar -->
            <input type="hidden" name="mostrar" value="<?= htmlspecialchars($porPagina) ?>">

            <!-- Lado Izquierdo: Buscador y Filtros Directos -->
            <div class="flex flex-col sm:flex-row items-center gap-3 w-full lg:w-auto flex-wrap">

                <!-- Buscador -->
                <div class="relative w-full sm:w-72">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">search</span>
                    <input type="text" id="buscador-auditoria" onkeyup="filtrarTablaGeneral('tabla-auditorias', this.value)" placeholder="Buscar por evento, tabla o usuario..." class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>

                <!-- Filtro por Módulo / Tabla corregido con espacio a la derecha (pr-10) -->
                <select name="modulo" onchange="this.form.submit()" class="w-full sm:w-auto bg-white border border-rose-200 text-sm rounded-xl px-4 pr-10 py-2.5 text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 font-medium cursor-pointer">
                    <option value="">Todos los módulos</option>
                    <option value="accesos" <?= $filtroModulo === 'accesos' ? 'selected' : '' ?>>Accesos al Sistema</option>
                    <option value="ventas" <?= $filtroModulo === 'ventas' ? 'selected' : '' ?>>Ventas</option>
                    <option value="clientes" <?= $filtroModulo === 'clientes' ? 'selected' : '' ?>>Clientes</option>
                    <option value="abonos_credito" <?= $filtroModulo === 'abonos_credito' ? 'selected' : '' ?>>Créditos y Abonos</option>
                    <option value="cajas" <?= $filtroModulo === 'cajas' ? 'selected' : '' ?>>Caja y Turnos</option>
                    <option value="productos" <?= $filtroModulo === 'productos' ? 'selected' : '' ?>>Productos</option>
                    <option value="marcas" <?= $filtroModulo === 'marcas' ? 'selected' : '' ?>>Marcas</option>
                    <option value="proveedores" <?= $filtroModulo === 'proveedores' ? 'selected' : '' ?>>Proveedores</option>
                    <option value="categorias" <?= $filtroModulo === 'categorias' ? 'selected' : '' ?>>Categorías</option>
                    <option value="usuarios" <?= $filtroModulo === 'usuarios' ? 'selected' : '' ?>>Usuarios</option>
                    <option value="compras" <?= $filtroModulo === 'compras' ? 'selected' : '' ?>>Compras</option>
                    <option value="promociones" <?= $filtroModulo === 'promociones' ? 'selected' : '' ?>>Promociones</option>
                    <option value="regalias" <?= $filtroModulo === 'regalias' ? 'selected' : '' ?>>Regalías y Cortesías</option>
                    <option value="promociones_regalias" <?= $filtroModulo === 'promociones_regalias' ? 'selected' : '' ?>>Promos de Regalía</option>
                    <option value="configuracion_web" <?= $filtroModulo === 'configuracion_web' ? 'selected' : '' ?>>Configuración Web</option>
                    <option value="respaldos" <?= $filtroModulo === 'respaldos' ? 'selected' : '' ?>>Respaldos del Sistema</option>
                </select>

                <!-- Filtro por Fecha -->
                <div class="flex items-center gap-2 bg-white border border-rose-200 px-3 py-2 rounded-xl w-full sm:w-auto">
                    <span class="material-symbols-outlined text-zinc-400 text-base">calendar_today</span>
                    <input type="date" name="fecha" value="<?= htmlspecialchars($filtroFecha) ?>" onchange="this.form.submit()" class="bg-transparent text-xs text-noir focus:outline-none font-medium cursor-pointer w-full">
                    <?php if (!empty($filtroFecha)): ?>
                        <a href="auditoria.php" class="text-rose-500 hover:text-rose-700 text-xs font-bold ml-1" title="Limpiar fecha">✕</a>
                    <?php endif; ?>
                </div>

                <!-- Selector de filas por página -->
                <div class="flex items-center gap-2 bg-white/80 border border-rose-200 px-3.5 py-2.5 rounded-xl text-xs font-bold text-zinc-700 w-full sm:w-auto justify-between sm:justify-start">
                    <span>Mostrar:</span>
                    <select name="mostrar" onchange="this.form.submit()" class="bg-rose-50/50 border border-rose-200 rounded-lg px-2 py-1 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer font-bold">
                        <option value="5" <?= $porPagina == 5 ? 'selected' : '' ?>>5</option>
                        <option value="10" <?= $porPagina == 10 ? 'selected' : '' ?>>10</option>
                        <option value="50" <?= $porPagina == 50 ? 'selected' : '' ?>>50</option>
                        <option value="100" <?= $porPagina == 100 ? 'selected' : '' ?>>100</option>
                        <option value="todos" <?= $porPagina == 'todos' ? 'selected' : '' ?>>Todos</option>
                    </select>
                    <span>x página</span>
                </div>

            </div>

            <!-- Lado Derecho: Botón Exportar -->
            <div class="flex items-center gap-3 w-full lg:w-auto justify-end">
                <button type="button" id="btn-exportar-auditoria" class="w-full sm:w-auto px-4 py-3 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 font-bold text-sm flex items-center justify-center gap-2 shadow-xs transition-all cursor-pointer">
                    <i class="ph-bold ph-file-xls text-base text-rose-600"></i> Exportar
                </button>
            </div>
        </form>

        <!-- Tabla de Auditorías Estilo Maison Rose -->
        <div class="frosted-card rounded-2xl overflow-hidden shadow-sm bg-white/70 backdrop-blur-md border border-rose-200/80">
            <div class="overflow-x-auto">
                <table id="tabla-auditorias" class="w-full text-left text-sm">
                    <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-xs border-b border-rose-200">
                        <tr>
                            <th class="py-3.5 px-6">ID Log</th>
                            <th class="py-3.5 px-6">Fecha / Hora</th>
                            <th class="py-3.5 px-6">Usuario Responsable</th>
                            <th class="py-3.5 px-6">Módulo / Tabla</th>
                            <th class="py-3.5 px-6">Elemento Modificado</th>
                            <th class="py-3.5 px-6">Campo / Suceso</th>
                            <th class="py-3.5 px-6 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpo-auditorias" class="divide-y divide-rose-100 text-noir">
                        <?php if ($resultado->num_rows > 0): ?>
                            <?php while ($cambio = $resultado->fetch_assoc()) : ?>
                                <?php
                                $esEventoCompra = (stripos($cambio['campo_modificado'] ?? '', 'compra') !== false) || ($cambio['tabla_afectada'] === 'compras');
                                $nombreModuloVista = $esEventoCompra ? 'Compras' : match ($cambio['tabla_afectada']) {
                                    'productos', 'variantes_producto' => 'Productos',
                                    'proveedores' => 'Proveedores',
                                    'categorias' => 'Categorías',
                                    'marcas' => 'Marcas',
                                    'usuarios' => 'Usuarios',
                                    'accesos' => 'Accesos',
                                    'compras' => 'Compras',
                                    'ventas' => 'Ventas',
                                    'cajas' => 'Caja y Turnos',
                                    'clientes' => 'Clientes',
                                    'abonos_credito' => 'Créditos y Abonos',
                                    'promociones' => 'Promociones',
                                    'regalias' => 'Regalías',
                                    'promociones_regalias' => 'Promos de Regalía',
                                    'configuracion_web' => 'Configuración Web',
                                    'respaldos' => 'Respaldos',
                                    default => ucfirst(str_replace('_', ' ', $cambio['tabla_afectada']))
                                };
                                $campoVista = preg_replace('/^(Recepción de compra \(#[A-Za-z0-9-]+)\s+-\s+.*$/u', '$1)', $cambio['campo_modificado'] ?? '');
                                if ($cambio['tabla_afectada'] === 'compras' && $campoVista === 'Estado' && stripos($cambio['valor_nuevo'] ?? '', 'CANCELADO') !== false) {
                                    $campoVista = 'Solicitud de compra cancelada';
                                }
                                if ($cambio['tabla_afectada'] === 'ventas') {
                                    $campoRawVenta = trim($cambio['campo_modificado'] ?? '');
                                    if (stripos($campoRawVenta, 'anulad') !== false) {
                                        $campoVista = 'Venta anulada';
                                    } elseif (stripos($campoRawVenta, 'crédito') !== false || stripos($campoRawVenta, 'credito') !== false) {
                                        $campoVista = 'Venta al crédito registrada';
                                    } else {
                                        $campoVista = 'Venta exitosa';
                                    }
                                    if (preg_match('/Productos:\s*([^|]+)/i', $cambio['valor_nuevo'] ?? '', $mProdVenta)) {
                                        $cambio['elemento'] = trim($mProdVenta[1]);
                                    }
                                }
                                if ($cambio['tabla_afectada'] === 'clientes') {
                                    $campoCli = mb_strtolower(trim($cambio['campo_modificado'] ?? ''));
                                    if (strpos($campoCli, 'nuevo') !== false) {
                                        $campoVista = 'Cliente registrado';
                                    } elseif (strpos($campoCli, 'edici') !== false) {
                                        $campoVista = 'Datos del cliente actualizados';
                                    } elseif (strpos($campoCli, 'estado') !== false) {
                                        $campoVista = (strcasecmp(trim($cambio['valor_nuevo'] ?? ''), 'Activo') === 0) ? 'Cliente reactivado' : 'Cliente inactivado';
                                    }
                                }
                                if ($cambio['tabla_afectada'] === 'abonos_credito') {
                                    $campoAb = mb_strtolower(trim($cambio['campo_modificado'] ?? ''));
                                    if (strpos($campoAb, 'anulaci') !== false || strpos($campoAb, 'anulad') !== false) {
                                        $campoVista = 'Abono anulado';
                                    } else {
                                        $montoTxt = '';
                                        if (preg_match('/Monto:\s*(C\$\s*[0-9,\.]+)/i', $cambio['valor_nuevo'] ?? '', $mMonto)) {
                                            $montoTxt = ' (' . trim($mMonto[1]) . ')';
                                        }
                                        $campoVista = 'Abono registrado' . $montoTxt;
                                    }
                                }
                                if ($cambio['tabla_afectada'] === 'cajas') {
                                    $campoUpper = mb_strtoupper(trim($cambio['campo_modificado'] ?? ''));
                                    if ($campoUpper === 'APERTURA') {
                                        $cambio['elemento'] = 'Apertura de caja';
                                        $campoVista = 'Caja aperturada correctamente';
                                    } elseif ($campoUpper === 'CIERRE') {
                                        $cambio['elemento'] = 'Cierre de caja';
                                        $campoVista = 'Caja cerrada correctamente';
                                    } elseif ($campoUpper === 'ENTRADA CAJA') {
                                        $cambio['elemento'] = 'Entrada de efectivo';
                                        $campoVista = 'Entrada registrada en caja';
                                    } elseif ($campoUpper === 'RETIRO CAJA') {
                                        $cambio['elemento'] = 'Retiro de efectivo';
                                        $campoVista = 'Retiro registrado en caja';
                                    } elseif ($campoUpper === 'CONFIG CAJA ADMIN') {
                                        $cambio['elemento'] = 'Política de Caja (Admins)';
                                        $campoVista = $cambio['valor_nuevo'] ?: 'Configuración de caja actualizada';
                                    } else {
                                        $cambio['elemento'] = 'Apertura de caja';
                                        $campoVista = 'Caja aperturada correctamente';
                                    }
                                }

                                // Normalizar nombres técnicos de columnas de productos
                                $reemplazosCampos = [
                                    'Imagen_Url'   => 'Imagen',
                                    'Precio_Venta' => 'Precio de Venta',
                                    'Stock_Minimo' => 'Stock Mínimo',
                                    'Stock_Maximo' => 'Stock Máximo',
                                    'Descripcion'  => 'Descripción',
                                    'Sku'          => 'SKU',
                                    'Categoria_Id' => 'Categoría',
                                    'Proveedor_Id' => 'Proveedor'
                                ];
                                $campoVista = str_ireplace(array_keys($reemplazosCampos), array_values($reemplazosCampos), $campoVista);

                                $valAntRaw = trim((string)($cambio['valor_anterior'] ?? ''));
                                $valNvoRaw = trim((string)($cambio['valor_nuevo'] ?? ''));

                                // Baja y reactivación de productos y variantes
                                $esBajaOReactivacionProducto = false;
                                if (in_array($cambio['tabla_afectada'], ['productos', 'variantes_producto', 'categorias', 'marcas', 'proveedores', 'usuarios'])) {
                                    if ($campoVista === 'Estado') {
                                        if (strcasecmp($valNvoRaw, 'Inactivo') === 0) {
                                            $campoVista = match ($cambio['tabla_afectada']) {
                                                'categorias' => 'categoría dada de baja',
                                                'marcas' => 'marca dada de baja',
                                                'proveedores' => 'proveedor dado de baja',
                                                'usuarios' => 'usuario dado de baja',
                                                default => 'producto dado de baja'
                                            };
                                            $esBajaOReactivacionProducto = true;
                                        } elseif (strcasecmp($valNvoRaw, 'Activo') === 0) {
                                            $campoVista = match ($cambio['tabla_afectada']) {
                                                'categorias' => 'categoría reactivada',
                                                'marcas' => 'marca reactivada',
                                                'proveedores' => 'proveedor reactivado',
                                                'usuarios' => 'usuario reactivado',
                                                default => 'producto reactivado'
                                            };
                                            $esBajaOReactivacionProducto = true;
                                        }
                                    } elseif (in_array(mb_strtolower($campoVista), ['producto dado de baja', 'producto reactivado', 'categoría dada de baja', 'categoría reactivada', 'categoria dada de baja', 'categoria reactivada', 'marca dada de baja', 'marca reactivada', 'proveedor dado de baja', 'proveedor reactivado', 'usuario dado de baja', 'usuario reactivado'])) {
                                        $esBajaOReactivacionProducto = true;
                                    }
                                }
                                if ($campoVista === 'Solicitud de compra cancelada') {
                                    $valorAntVista = '';
                                    $valorNvoVista = preg_replace('/^CANCELADO\s*\([^)]*\)\s*/i', 'CANCELADO ', $valNvoRaw);
                                } else {
                                    $valorAntVista = ($esEventoCompra && $valAntRaw !== '' && is_numeric($valAntRaw)) ? "Stock: $valAntRaw" : $valAntRaw;
                                    $valorNvoVista = ($esEventoCompra && $valNvoRaw !== '' && is_numeric($valNvoRaw)) ? "Stock: $valNvoRaw" : $valNvoRaw;
                                }
                                ?>
                                <tr
                                    class="hover:bg-rose-50/40 transition-colors cursor-pointer"
                                    data-tabla="<?= htmlspecialchars($nombreModuloVista) ?>"
                                    data-elemento="<?= htmlspecialchars($cambio['elemento']) ?>"
                                    data-campo="<?= htmlspecialchars($campoVista) ?>"
                                    data-anterior="<?= htmlspecialchars($valorAntVista) ?>"
                                    data-nuevo="<?= htmlspecialchars($valorNvoVista) ?>"
                                    data-usuario="<?= htmlspecialchars($cambio['usuario'] ?? 'Sistema') ?>"
                                    data-fecha="<?= date('d/m/Y H:i', strtotime($cambio['fecha'])) ?>">

                                    <!-- ID LOG -->
                                    <td class="py-4 px-6 font-mono font-bold text-rose-700">
                                        #<?= $cambio['id_log'] ?>
                                    </td>

                                    <!-- TIMESTAMP -->
                                    <td class="py-4 px-6 whitespace-nowrap text-zinc-600 text-xs">
                                        <?= date("d/m/Y H:i", strtotime($cambio['fecha'])) ?>
                                    </td>

                                    <!-- USUARIO RESPONSABLE -->
                                    <td class="py-4 px-6 font-bold text-noir">
                                        <?= htmlspecialchars($cambio['usuario'] ?? 'Sistema') ?>
                                    </td>

                                    <!-- MÓDULO / TABLA -->
                                    <td class="py-4 px-6">
                                        <span class="px-3 py-1 rounded-full bg-rose-100/80 text-rose-800 text-xs font-semibold uppercase">
                                            <?= htmlspecialchars($nombreModuloVista) ?>
                                        </span>
                                    </td>

                                    <!-- ELEMENTO MODIFICADO -->
                                    <td class="py-4 px-6 font-bold text-primary">
                                        <?= htmlspecialchars($cambio['elemento']) ?>
                                    </td>

                                    <!-- CAMPO / SUCESO -->
                                    <td class="py-4 px-6 text-xs text-zinc-700">
                                        <?php if (in_array($cambio['tabla_afectada'], ['ventas', 'cajas', 'clientes', 'abonos_credito', 'accesos', 'regalias', 'promociones_regalias'])): ?>
                                            <span class="font-bold text-noir"><?= htmlspecialchars($campoVista) ?></span>
                                        <?php elseif ($esBajaOReactivacionProducto): ?>
                                            Modificación: <span class="font-bold text-noir"><?= htmlspecialchars($campoVista) ?></span>
                                        <?php else: ?>
                                            Modificación en <span class="font-bold text-noir"><?= htmlspecialchars($campoVista) ?></span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- ACCIONES -->
                                    <td class="py-4 px-6 text-center">
                                        <!-- Se removió el onclick="event.stopPropagation()" para que el clic llegue a la fila y abra el modal -->
                                        <div class="flex items-center justify-center gap-2">
                                            <button type="button" class="w-10 h-10 rounded-2xl bg-[#ffe4e6] text-[#be123c] hover:bg-[#fecdd3] flex items-center justify-center transition-all cursor-pointer shadow-2xs" title="Ver detalles">
                                                <span class="material-symbols-outlined text-lg">visibility</span>
                                            </button>
                                        </div>
                                    </td>

                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="py-12 text-center text-zinc-400 italic">
                                    No existen registros de auditoría con los filtros seleccionados.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- ======================= BARRA DE PAGINACIÓN INFERIOR ======================= -->
            <div class="px-6 py-4 bg-rose-50/30 border-t border-rose-100 flex flex-col sm:flex-row items-center justify-between gap-4">

                <?php
                $inicioMostrado = ($porPagina === "todos") ? 1 : (($pagina - 1) * (int)$porPagina) + 1;
                $finMostrado = ($porPagina === "todos") ? $totalRegistros : min($pagina * (int)$porPagina, $totalRegistros);
                ?>
                <div class="text-xs font-semibold text-zinc-600">
                    Mostrando <span class="font-bold"><?= $inicioMostrado ?></span> - <span class="font-bold"><?= $finMostrado ?></span> de <span class="font-bold"><?= $totalRegistros ?></span> registros
                </div>

                <!-- Botones de Paginación (Modificado para mostrarse si totalPaginas >= 1) -->
                <?php if ($porPagina !== "todos" && $totalPaginas >= 1): ?>
                    <?php
                    $queryParameters = "&mostrar=" . urlencode($porPagina);
                    if (!empty($filtroModulo)) $queryParameters .= "&modulo=" . urlencode($filtroModulo);
                    if (!empty($filtroFecha)) $queryParameters .= "&fecha=" . urlencode($filtroFecha);
                    ?>
                    <div class="flex items-center gap-1.5">
                        <?php if ($pagina > 1): ?>
                            <a href="?pagina=<?= $pagina - 1 ?><?= $queryParameters ?>" class="px-3.5 py-2 border border-rose-200 rounded-xl bg-white text-xs font-bold hover:bg-rose-50 text-noir shadow-xs">
                                ←
                            </a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                            <a href="?pagina=<?= $i ?><?= $queryParameters ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold transition shadow-xs <?= $i == $pagina ? 'bg-rose-600 text-white shadow-md shadow-rose-600/20' : 'border border-rose-200 bg-white hover:bg-rose-50 text-rose-900' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($pagina < $totalPaginas): ?>
                            <a href="?pagina=<?= $pagina + 1 ?><?= $queryParameters ?>" class="px-3.5 py-2 border border-rose-200 rounded-xl bg-white text-xs font-bold hover:bg-rose-50 text-noir shadow-xs">
                                →
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>

    </div>
</main>

<!-- MODAL VER AUDITORÍA -->
<div id="modal-ver-auditoria" class="hidden fixed inset-0 z-[99] items-center justify-center flex p-4 bg-noir/60 backdrop-blur-sm">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-xl w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[90vh]">

        <!-- Header -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-rose-50/40 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-lg shadow-xs">
                    <span class="material-symbols-outlined text-base">visibility</span>
                </div>
                <h3 class="font-serif font-bold text-lg text-noir">Detalle del Registro de Auditoría</h3>
            </div>
            <button id="cerrar-modal-ver-auditoria" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>

        <!-- Contenido -->
        <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4 text-xs">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="font-bold text-rose-800 uppercase tracking-wider text-[10px]">Módulo afectado</label>
                    <div id="ver-tabla" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 font-bold text-noir"></div>
                </div>
                <div>
                    <label class="font-bold text-rose-800 uppercase tracking-wider text-[10px]">Elemento modificado</label>
                    <div id="ver-elemento" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 font-bold text-primary"></div>
                </div>
                <div>
                    <label class="font-bold text-rose-800 uppercase tracking-wider text-[10px]">Campo modificado</label>
                    <div id="ver-campo" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 font-semibold text-noir"></div>
                </div>
                <div>
                    <label class="font-bold text-rose-800 uppercase tracking-wider text-[10px]">Usuario responsable</label>
                    <div id="ver-usuario" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 font-semibold text-noir"></div>
                </div>
                <div class="md:col-span-2">
                    <label class="font-bold text-rose-800 uppercase tracking-wider text-[10px]">Fecha y hora</label>
                    <div id="ver-fecha" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 font-semibold text-zinc-600"></div>
                </div>
            </div>

            <!-- Valores -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2">
                <div>
                    <label class="font-bold text-red-600 uppercase tracking-wider text-[10px]">Valor anterior</label>
                    <div id="ver-anterior" class="mt-1 bg-red-50/60 border border-red-200 rounded-xl p-3 min-h-[100px] max-h-[150px] break-words whitespace-pre-wrap overflow-y-auto text-red-800 font-mono"></div>
                </div>
                <div>
                    <label class="font-bold text-green-600 uppercase tracking-wider text-[10px]">Valor nuevo</label>
                    <div id="ver-nuevo" class="mt-1 bg-green-50/60 border border-green-200 rounded-xl p-3 min-h-[100px] max-h-[150px] break-words whitespace-pre-wrap overflow-y-auto text-green-800 font-mono"></div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="border-t border-rose-100 px-6 py-4 bg-rose-50/30 flex justify-end shrink-0">
            <button class="cerrar-modal-auditoria px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md shadow-rose-600/20 transition-all cursor-pointer">
                Cerrar Detalle
            </button>
        </div>
    </div>
</div>



<script src="../../assets/js/auditoria.js"></script>

<?php include 'includes/footer.php'; ?>