<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';
include '../../config/conexion.php';

/*
|--------------------------------------------------------------------------
| CONSULTAR CATEGORÍAS Y PROVEEDORES (PARA FILTRO Y MODALES)
|--------------------------------------------------------------------------
*/
$sql_categorias = "SELECT id, nombre FROM categorias ORDER BY nombre ASC";
$resultado_categorias = $conn->query($sql_categorias);

$sql_marcas = "SELECT id, nombre FROM marcas WHERE activo = 1 ORDER BY nombre ASC";
$resultado_marcas = $conn->query($sql_marcas);

$sql_proveedores = "SELECT id, nombre FROM proveedores ORDER BY nombre ASC";
$resultado_proveedores = $conn->query($sql_proveedores);

/*
|--------------------------------------------------------------------------
| FILTROS
|--------------------------------------------------------------------------
*/
$filtro_categoria = $_GET['categoria'] ?? '';
$filtro_marca = $_GET['marca'] ?? '';
$filtro_estado = $_GET['estado'] ?? 'todos';
$buscar = $_GET['buscar'] ?? '';

$sql = "SELECT 
            productos.id,
            productos.nombre,
            productos.sku,
            productos.descripcion,
            productos.precio_venta,
            productos.precio_mayorista,
            COALESCE(
                productos.precio_compra,
                (SELECT dc.precio_costo FROM detalle_compras dc INNER JOIN compras c ON dc.compra_id = c.id WHERE dc.producto_id = productos.id AND c.status = 'RECIBIDO' ORDER BY c.fecha DESC, c.id DESC LIMIT 1)
            ) AS precio_compra,
            productos.stock_actual,
            productos.stock_minimo,
            productos.stock_maximo,
            productos.imagen_url,
            productos.categoria_id,
            productos.marca_id,
            productos.genero,
            productos.tipo,
            productos.proveedor_id,
            productos.activo,
            categorias.nombre AS categoria,
            marcas.nombre AS marca,
            proveedores.nombre AS proveedor,
            COALESCE((
                SELECT GROUP_CONCAT(CONCAT(v.nombre_variante, ' ', COALESCE(v.sku_variante, ''), ' ', COALESCE(v.color, ''), ' ', COALESCE(v.medida, '')) SEPARATOR ' ')
                FROM variantes_producto v 
                WHERE v.producto_id = productos.id
            ), '') AS variantes_info
        FROM productos
        LEFT JOIN categorias ON productos.categoria_id = categorias.id
        LEFT JOIN marcas ON productos.marca_id = marcas.id
        LEFT JOIN proveedores ON productos.proveedor_id = proveedores.id
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($filtro_categoria) && $filtro_categoria !== 'todos') {
    $sql .= " AND categorias.nombre = ?";
    $params[] = $filtro_categoria;
    $types .= "s";
}

if (!empty($filtro_marca) && $filtro_marca !== 'todos') {
    $sql .= " AND marcas.nombre = ?";
    $params[] = $filtro_marca;
    $types .= "s";
}

// Filtro por Estado (Activo/Inactivo/Exceso de stock)
if ($filtro_estado === 'exceso_stock') {
    $sql .= " AND productos.stock_maximo > 0 AND productos.stock_actual > productos.stock_maximo";
} elseif ($filtro_estado !== 'todos') {
    $sql .= " AND productos.activo = ?";
    $params[] = intval($filtro_estado);
    $types .= "i";
}

if (!empty($buscar)) {
    $sql .= " AND (
        productos.nombre LIKE ? 
        OR productos.sku LIKE ?
        OR EXISTS (
            SELECT 1 FROM variantes_producto vp 
            WHERE vp.producto_id = productos.id 
            AND (vp.nombre_variante LIKE ? OR vp.sku_variante LIKE ? OR vp.color LIKE ? OR vp.medida LIKE ?)
        )
    )";
    $busqueda = "%{$buscar}%";
    $params[] = $busqueda;
    $params[] = $busqueda;
    $params[] = $busqueda;
    $params[] = $busqueda;
    $params[] = $busqueda;
    $params[] = $busqueda;
    $types .= "ssssss";
}

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$resultado = $stmt->get_result();
?>


<!-- Main Content -->
<main class="pt-24 pb-32 px-8 w-full">
    <div class="w-full space-y-6">

        <!-- ======================= CONTROLES DE BÚSQUEDA, FILTROS Y ACCIONES ======================= -->
        <div class="frosted-card px-4 py-2.5 rounded-2xl shadow-sm bg-white/75 backdrop-blur-md border border-rose-200/85">
            <div class="flex flex-wrap items-center justify-between gap-2.5">

                <!-- Lado Izquierdo: Buscador, Categorías, Marcas, Estado y Paginación -->
                <div class="flex flex-wrap items-center gap-2 flex-1 min-w-0">

                    <!-- Buscador -->
                    <div class="relative w-44 sm:w-52 shrink-0">
                        <span class="material-symbols-outlined absolute left-2.5 top-1/2 -translate-y-1/2 text-zinc-400 text-sm">search</span>
                        <input type="text" id="buscador" value="<?= htmlspecialchars($buscar) ?>" placeholder="Buscar perfume o SKU..." class="w-full pl-8 pr-3 py-1.5 bg-white border border-rose-200 rounded-xl text-xs font-semibold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>

                    <!-- Filtro Categoría / Familia -->
                    <select id="filtro-inventario-categoria" onchange="actualizarFiltrosInventario()" class="shrink-0 bg-white border border-rose-200 text-xs rounded-xl px-2.5 py-1.5 text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 font-bold cursor-pointer max-w-[145px] truncate">
                        <option value="todos" <?= (empty($filtro_categoria) || $filtro_categoria === 'todos') ? 'selected' : '' ?>>Todas las categorías</option>
                        <?php
                        if ($resultado_categorias) {
                            $resultado_categorias->data_seek(0);
                            while ($cat = $resultado_categorias->fetch_assoc()):
                        ?>
                                <option value="<?= htmlspecialchars($cat['nombre']) ?>" <?= ($filtro_categoria === $cat['nombre']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nombre']) ?>
                                </option>
                        <?php
                            endwhile;
                        }
                        ?>
                    </select>

                    <!-- Filtro Marca / Casa -->
                    <select id="filtro-inventario-marca" onchange="actualizarFiltrosInventario()" class="shrink-0 bg-white border border-rose-200 text-xs rounded-xl px-2.5 py-1.5 text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 font-bold cursor-pointer max-w-[140px] truncate">
                        <option value="todos" <?= (empty($filtro_marca) || $filtro_marca === 'todos') ? 'selected' : '' ?>>Todas las marcas</option>
                        <?php
                        if ($resultado_marcas) {
                            $resultado_marcas->data_seek(0);
                            while ($m = $resultado_marcas->fetch_assoc()):
                        ?>
                                <option value="<?= htmlspecialchars($m['nombre']) ?>" <?= ($filtro_marca === $m['nombre']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($m['nombre']) ?>
                                </option>
                        <?php
                            endwhile;
                        }
                        ?>
                    </select>

                    <!-- Filtro Estado (Activos / Inactivos / Sobrestock) -->
                    <select id="filtro-inventario-estado" onchange="actualizarFiltrosInventario()" class="shrink-0 bg-white border border-rose-200 text-xs rounded-xl px-2.5 py-1.5 text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 font-bold cursor-pointer">
                        <option value="todos" <?= ($filtro_estado === 'todos') ? 'selected' : '' ?>>Todos los estados</option>
                        <option value="1" <?= ($filtro_estado === '1') ? 'selected' : '' ?>>Activos</option>
                        <option value="0" <?= ($filtro_estado === '0') ? 'selected' : '' ?>>Inactivos</option>
                        <option value="exceso_stock" <?= ($filtro_estado === 'exceso_stock') ? 'selected' : '' ?>>⚠️ Con sobrestock (Exceso)</option>
                    </select>

                    <!-- Selector de filas por página -->
                    <div class="flex items-center gap-1.5 bg-white border border-rose-200 px-2 py-1 rounded-xl text-xs font-bold text-zinc-700 shrink-0">
                        <span class="text-[11px] text-zinc-500">Ver:</span>
                        <select id="productosPorPagina" class="bg-rose-50/50 border border-rose-200 rounded-lg px-1.5 py-0.5 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer font-bold">
                            <option value="5">5</option>
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="todos">Todos</option>
                        </select>
                    </div>

                </div>

                <!-- Lado Derecho: Botón Merma/Daño, Exportar y Registrar -->
                <div class="flex items-center gap-2 shrink-0">
                    <?php if (!empty($es_admin)): ?>
                    <button type="button" onclick="abrirModalMerma()" title="Registrar perfume dañado, quebrado, vencido o abierto como probador" class="whitespace-nowrap px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 font-bold text-xs flex items-center justify-center gap-1.5 shadow-2xs transition-all cursor-pointer">
                        <i class="ph-bold ph-warning-circle text-sm text-amber-600"></i>
                        <span>Merma / Daño</span>
                    </button>
                    <?php endif; ?>
                    <button type="button" onclick="exportarInventarioExcel()" class="whitespace-nowrap px-3 py-1.5 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 font-bold text-xs flex items-center justify-center gap-1.5 shadow-2xs transition-all cursor-pointer">
                        <i class="ph-bold ph-file-xls text-sm text-rose-600"></i>
                        <span>Exportar</span>
                    </button>
                    <button type="button" onclick="abrirModalAgregar()" class="whitespace-nowrap px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs flex items-center justify-center gap-1.5 shadow-sm shadow-rose-400/30 transition-all cursor-pointer">
                        <i class="ph-bold ph-plus text-sm"></i>
                        <span>Registrar Perfume</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Tabla de Inventario Estilo Maison Rose -->
        <div class="frosted-card rounded-2xl overflow-hidden shadow-sm bg-white/70 backdrop-blur-md border border-rose-200/80">
            <div class="overflow-x-auto">
                <table id="tabla-inventario" class="w-full text-left text-sm">
                    <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-xs border-b border-rose-200">
                        <tr>
                            <th class="py-3.5 px-6">Foto / sku</th>
                            <th class="py-3.5 px-6">Perfume</th>
                            <th class="py-3.5 px-6">Categorias</th>
                            <th class="py-3.5 px-6 text-center">Stock</th>
                            <th class="py-3.5 px-6 text-right">P. Compra (C$)</th>
                            <th class="py-3.5 px-6 text-right">P. Venta & Mayor (C$)</th>
                            <th class="py-3.5 px-6 text-center">Estado</th>
                            <th class="py-3.5 px-6 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpo-inventario" class="divide-y divide-rose-100 text-noir">
                        <?php while ($producto = $resultado->fetch_assoc()) :
                            $imagen = !empty($producto['imagen_url'])
                                ? BASE_PATH . '/' . $producto['imagen_url']
                                : 'https://via.placeholder.com/150';

                            $precio_compra = (!empty($producto['precio_compra']) && floatval($producto['precio_compra']) > 0)
                                ? floatval($producto['precio_compra'])
                                : null;

                            $stockActual = intval($producto['stock_actual'] ?? 0);
                            $stockMinimo = intval($producto['stock_minimo'] ?? 0);
                            $stockMaximo = intval($producto['stock_maximo'] ?? 0);
                            $esExcesoStock = ($stockMaximo > 0 && $stockActual > $stockMaximo);
                            $esBajoStock   = ($stockActual <= $stockMinimo);

                            // Cálculo de barra visual de control de stock (debajo de la mitad: rojo | en la mitad: naranja | arriba de la mitad: verde)
                            if ($stockMaximo > 0) {
                                $stockRefMax = $stockMaximo;
                            } elseif ($stockMinimo > 0) {
                                $stockRefMax = $stockMinimo * 2;
                            } else {
                                $stockRefMax = max(10, $stockActual);
                            }
                            $porcStock = ($stockRefMax > 0) ? min(100, max(0, (int) round(($stockActual / $stockRefMax) * 100))) : 0;

                            if ($porcStock < 45) {
                                $barraFillClass  = 'bg-red-500';
                                $barraTrackClass = 'bg-red-100 border-red-200/80';
                                $numStockClass   = 'text-red-600';
                                $stockEstadoTxt  = 'Bajo';
                            } elseif ($porcStock <= 55) {
                                $barraFillClass  = 'bg-orange-500';
                                $barraTrackClass = 'bg-orange-100 border-orange-200/80';
                                $numStockClass   = 'text-orange-600';
                                $stockEstadoTxt  = 'Medio';
                            } else {
                                $barraFillClass  = 'bg-emerald-500';
                                $barraTrackClass = 'bg-emerald-100 border-emerald-200/80';
                                $numStockClass   = $esExcesoStock ? 'text-amber-700' : 'text-emerald-700';
                                $stockEstadoTxt  = $esExcesoStock ? 'Sobrestock' : 'Óptimo';
                            }
                            $stockTooltip = "Stock {$stockEstadoTxt}: {$stockActual} / {$stockRefMax} ({$porcStock}%)";
                        ?>
                            <tr class="<?= $esExcesoStock ? 'bg-amber-50/70 hover:bg-amber-100/80 border-l-4 border-l-amber-500 shadow-2xs' : 'hover:bg-rose-50/40' ?> transition-colors cursor-pointer"
                                onclick="abrirModalVer(this)"
                                data-id="<?= $producto['id'] ?>"
                                data-imagen="<?= $imagen ?>"
                                data-nombre="<?= htmlspecialchars($producto['nombre']) ?>"
                                data-sku="<?= htmlspecialchars($producto['sku']) ?>"
                                data-precio="<?= number_format($producto['precio_venta'], 2) ?>"
                                data-precio-mayorista="<?= !empty($producto['precio_mayorista']) ? number_format($producto['precio_mayorista'], 2) : '' ?>"
                                data-precio-compra="<?= $precio_compra !== null ? number_format($precio_compra, 2) : '' ?>"
                                data-categoria="<?= htmlspecialchars($producto['categoria'] ?? 'Sin categoría') ?>"
                                data-marca="<?= htmlspecialchars($producto['marca'] ?? 'Sin marca') ?>"
                                data-marca-id="<?= $producto['marca_id'] ?? '' ?>"
                                data-genero="<?= htmlspecialchars($producto['genero'] ?? 'Mujer') ?>"
                                data-tipo="<?= htmlspecialchars($producto['tipo'] ?? 'Perfume') ?>"
                                data-proveedor="<?= htmlspecialchars($producto['proveedor'] ?? 'Sin proveedor') ?>"
                                data-stock="<?= $stockActual ?>"
                                data-stock-minimo="<?= $stockMinimo ?>"
                                data-stock-maximo="<?= $stockMaximo ?>"
                                data-stock-exceso="<?= $esExcesoStock ? '1' : '0' ?>"
                                data-estado="<?= $producto['activo'] == 1 ? 'Activo' : 'Inactivo' ?>"
                                data-descripcion="<?= htmlspecialchars($producto['descripcion']) ?>"
                                data-variantes="<?= htmlspecialchars($producto['variantes_info'] ?? '') ?>">

                                <!-- SKU / FOTO -->
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3.5">
                                        <div class="relative w-12 h-12 rounded-xl overflow-hidden bg-rose-100 border border-rose-200 shrink-0 shadow-xs cursor-pointer group hover:scale-105 transition-all"
                                             onclick="event.stopPropagation(); verImagenGrande('<?= $imagen ?>', '<?= htmlspecialchars(addslashes($producto['nombre'])) ?>', 'SKU: <?= htmlspecialchars($producto['sku']) ?>')"
                                             title="Clic para ver imagen más grande">
                                            <img src="<?= $imagen ?>" class="w-full h-full object-cover" alt="<?= htmlspecialchars($producto['nombre']) ?>">
                                            <div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white">
                                                <i class="ph-bold ph-magnifying-glass-plus text-xs"></i>
                                            </div>
                                        </div>
                                        <div>
                                            <span class="font-bold text-rose-700 block text-sm"><?= htmlspecialchars($producto['sku']) ?></span>
                                            <span class="inline-block mt-0.5 text-[9px] font-bold uppercase tracking-wider bg-zinc-100 text-zinc-600 px-1.5 py-0.5 rounded">Principal</span>
                                        </div>
                                    </div>
                                </td>

                                <!-- PERFUME & CLASIFICACIÓN -->
                                <td class="py-4 px-6">
                                    <div class="font-bold text-noir text-base"><?= htmlspecialchars($producto['nombre']) ?></div>
                                    <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                        <?php if (!empty($producto['marca'])): ?>
                                            <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded-md bg-rose-50 text-rose-800 border border-rose-200/80">
                                                <?= htmlspecialchars($producto['marca']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 border border-purple-200/60">
                                            <?= htmlspecialchars($producto['genero'] ?? 'Mujer') ?>
                                        </span>
                                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200/60">
                                            <?= htmlspecialchars($producto['tipo'] ?? 'Perfume') ?>
                                        </span>
                                        <?php if ($esExcesoStock): ?>
                                            <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-md bg-amber-100 text-amber-900 border border-amber-300 flex items-center gap-1 shadow-2xs" title="Stock actual (<?= $stockActual ?>) excede el stock máximo permitido (<?= $stockMaximo ?>)">
                                                <i class="ph-bold ph-warning text-amber-700"></i> Sobrestock (+<?= ($stockActual - $stockMaximo) ?>)
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- FAMILIA -->
                                <td class="py-4 px-6">
                                    <span class="px-3 py-1 rounded-full bg-rose-100/80 text-rose-800 text-xs font-semibold">
                                        <?= htmlspecialchars($producto['categoria'] ?? 'General') ?>
                                    </span>
                                </td>

                                <!-- STOCK -->
                                <td class="py-4 px-6 text-center" title="<?= htmlspecialchars($stockTooltip) ?>">
                                    <div class="font-black text-base leading-none <?= $numStockClass ?>">
                                        <?= $stockActual ?>
                                    </div>
                                    <div class="barra-stock-visual w-20 mx-auto mt-1.5 h-2 rounded-full overflow-hidden border <?= $barraTrackClass ?>" title="<?= htmlspecialchars($stockTooltip) ?>">
                                        <div class="h-full rounded-full transition-all duration-300 <?= $barraFillClass ?>" style="width: <?= $porcStock ?>%;"></div>
                                    </div>
                                    <?php if ($esExcesoStock): ?>
                                        <span class="inline-flex items-center gap-0.5 text-[9px] font-black text-amber-950 bg-amber-200/90 border border-amber-300 px-1.5 py-0.2 rounded-full uppercase tracking-wider mt-1" title="Máximo permitido: <?= $stockMaximo ?>">
                                            Máx: <?= $stockMaximo ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- P. COMPRA -->
                                <td class="py-4 px-6 text-right font-semibold text-sm">
                                    <?php if ($precio_compra !== null): ?>
                                        <span class="text-zinc-700 font-bold">C$ <?= number_format($precio_compra, 2) ?></span>
                                    <?php else: ?>
                                        <span class="text-zinc-400 font-normal italic text-xs">Sin compra</span>
                                    <?php endif; ?>
                                </td>

                                <!-- P. VENTA & MAYORISTA -->
                                <td class="py-4 px-6 text-right">
                                    <div class="font-extrabold text-noir text-base">C$ <?= number_format($producto['precio_venta'], 2) ?></div>
                                    <?php if (!empty($producto['precio_mayorista'])): ?>
                                        <span class="inline-block mt-0.5 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/80 px-1.5 py-0.2 rounded" title="Precio al por Mayor">
                                            Mayor: C$ <?= number_format($producto['precio_mayorista'], 2) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- ESTADO -->
                                <td class="py-4 px-6 text-center">
                                    <?php if ($producto['activo'] == 1): ?>
                                        <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold uppercase tracking-wider">Activo</span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 rounded-full bg-red-100 text-red-700 text-xs font-bold uppercase tracking-wider">Inactivo</span>
                                    <?php endif; ?>
                                </td>

                                <!-- ACCIONES -->
                                <td class="py-4 px-6 text-center">
                                    <div class="flex items-center justify-center gap-2" onclick="event.stopPropagation()">
                                        <button type="button" onclick="abrirModalVerDesdeFila(this.closest('tr'))" class="w-10 h-10 rounded-2xl bg-[#ffe4e6] text-[#be123c] hover:bg-[#fecdd3] flex items-center justify-center transition-all cursor-pointer shadow-2xs" title="Ver detalles">
                                            <span class="material-symbols-outlined text-lg">visibility</span>
                                        </button>
                                        <button type="button" onclick="abrirModalEditar(<?= $producto['id'] ?>)" class="w-10 h-10 rounded-2xl bg-[#fae8ff] text-[#a21caf] hover:bg-[#f5d0fe] flex items-center justify-center transition-all cursor-pointer shadow-2xs" title="Editar">
                                            <span class="material-symbols-outlined text-lg">edit</span>
                                        </button>
                                        <?php if ($producto['activo'] == 1): ?>
                                            <button type="button" onclick="cambiarEstadoProducto(<?= $producto['id'] ?>, '<?= addslashes($producto['nombre']) ?>', <?= $producto['stock_actual'] ?>, 0)" class="w-10 h-10 rounded-2xl bg-[#fecdd3] text-[#9f1239] hover:bg-[#fda4af] flex items-center justify-center transition-all cursor-pointer shadow-2xs" title="Dar de baja">
                                                <span class="material-symbols-outlined text-lg">delete</span>
                                            </button>
                                        <?php else: ?>
                                            <button type="button" onclick="cambiarEstadoProducto(<?= $producto['id'] ?>, '<?= addslashes($producto['nombre']) ?>', <?= $producto['stock_actual'] ?>, 1)" class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 hover:bg-emerald-100 flex items-center justify-center transition-all cursor-pointer shadow-2xs" title="Restaurar">
                                                <span class="material-symbols-outlined text-lg">restore_from_trash</span>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- ======================= BARRA DE PAGINACIÓN INFERIOR ======================= -->
            <div class="px-6 py-4 bg-rose-50/30 border-t border-rose-100 flex flex-col sm:flex-row items-center justify-between gap-4">

                <!-- Información de registros -->
                <div class="text-xs font-semibold text-zinc-600" id="textoMostrando">
                    Mostrando registros...
                </div>

                <!-- Botones de Paginación -->
                <div class="flex items-center gap-1.5" id="paginacion">
                    <!-- Los botones se inyectan dinámicamente mediante JS -->
                </div>

            </div>
        </div>

    </div>
</main>



<!------------------------------------------------------------- Modales (Ver, Agregar, Editar) -------------------------------------------------------------------------->

<!-- ======================= MODAL DE DETALLE ('VER') ======================= -->
<div id="modalVerProducto" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-xl w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[90vh]">

        <!-- Header del Modal -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-rose-50/40 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-lg shadow-xs">
                    <i class="ph-bold ph-eye"></i>
                </div>
                <h3 class="font-serif font-bold text-lg text-noir">Detalle del Perfume</h3>
            </div>
            <!-- Botón de cierre con estilo -->
            <button onclick="cerrarModalVer()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <!-- Cuerpo con Scroll -->
        <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">

            <!-- Imagen en Cuadro Centrado -->
            <div class="flex flex-col items-center justify-center">
                <div class="relative w-32 h-32 rounded-2xl overflow-hidden bg-rose-50 border-2 border-rose-200/80 shadow-md group cursor-pointer hover:border-rose-400 transition-all"
                     onclick="verImagenGrandeModalVer()" title="Clic para ver imagen más grande">
                    <img id="view_imagen" src="https://via.placeholder.com/400" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                    <div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center text-white text-xs font-semibold gap-1">
                        <i class="ph-bold ph-magnifying-glass-plus text-xl"></i>
                        <span class="text-[9px] uppercase tracking-wider font-bold">Ampliar</span>
                    </div>
                </div>
                <span class="mt-2 text-[10px] font-bold text-rose-600 uppercase tracking-widest flex items-center gap-1 cursor-pointer hover:underline" onclick="verImagenGrandeModalVer()">
                    <i class="ph-bold ph-magnifying-glass-plus"></i> Ver en tamaño grande
                </span>
            </div>

            <!-- Sección 1: Información General -->
            <div>
                <h4 class="text-xs font-bold text-rose-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5 border-b border-rose-100 pb-1">
                    <i class="ph-bold ph-info text-rose-600"></i> Información Principal
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Nombre</label>
                        <div id="view_nombre" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 text-xs font-bold text-noir"></div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">SKU</label>
                        <div id="view_sku" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 text-xs font-bold text-rose-700"></div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Precio de Venta (C$)</label>
                        <div id="view_precio" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 text-xs font-bold text-noir"></div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Precio al por Mayor (C$)</label>
                        <div id="view_precio_mayorista" class="mt-1 bg-emerald-50/60 border border-emerald-200/80 rounded-xl px-3.5 py-2 text-xs font-bold text-emerald-800"></div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-[10px] font-bold text-zinc-600 uppercase tracking-wider">Último Precio de Compra (C$)</label>
                        <div id="view_precio_compra" class="mt-1 bg-zinc-50 border border-zinc-200 rounded-xl px-3.5 py-2 text-xs font-bold text-zinc-700"></div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Público / Género</label>
                        <div id="view_genero" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 text-xs font-bold text-noir"></div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Tipo de Producto</label>
                        <div id="view_tipo" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 text-xs font-bold text-noir"></div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Categoría / Familia</label>
                        <div id="view_categoria" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 text-xs font-bold text-noir"></div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-amber-800 uppercase tracking-wider">Marca / Casa</label>
                        <div id="view_marca" class="mt-1 bg-amber-50/40 border border-amber-200/80 rounded-xl px-3.5 py-2 text-xs font-bold text-amber-900"></div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Proveedor</label>
                        <div id="view_proveedor" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 text-xs font-bold text-noir"></div>
                    </div>
                </div>
            </div>

            <!-- Sección 2: Control de Stock y Estado (General del producto) -->
            <div>
                <h4 class="text-xs font-bold text-rose-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5 border-b border-rose-100 pb-1">
                    <i class="ph-bold ph-package text-rose-600"></i> Inventario y Disponibilidad General
                </h4>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Stock Actual</label>
                        <div id="view_stock" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3 py-2 text-xs font-bold text-center text-noir"></div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Mínimo</label>
                        <div id="view_stock_minimo" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3 py-2 text-xs font-bold text-center text-noir"></div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Máximo</label>
                        <div id="view_stock_maximo" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3 py-2 text-xs font-bold text-center text-noir"></div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Estado</label>
                        <div id="view_estado" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3 py-2 text-xs font-bold text-center text-noir"></div>
                    </div>
                </div>
            </div>

            <!-- Sección 3: Variantes Disponibles con Detalle de Stock -->
            <div>
                <h4 class="text-xs font-bold text-rose-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5 border-b border-rose-100 pb-1">
                    <i class="ph-bold ph-list-bullets text-rose-600"></i> Presentaciones / Variantes y Stocks Especificos
                </h4>
                <div id="view_variantes" class="bg-rose-50/40 border border-rose-100 rounded-xl p-3 text-xs text-noir min-h-[55px] space-y-2">
                    <span class="text-zinc-400 italic text-[11px]">Cargando variantes...</span>
                </div>
            </div>

            <!-- Sección 4: Descripción -->
            <div>
                <h4 class="text-xs font-bold text-rose-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5 border-b border-rose-100 pb-1">
                    <i class="ph-bold ph-note-pencil text-rose-600"></i> Descripción
                </h4>
                <div id="view_descripcion" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-4 py-3 min-h-[60px] break-words text-xs text-noir/80"></div>
            </div>

        </div>

        <!-- Footer del Modal -->
        <div class="border-t border-rose-100 px-6 py-4 bg-rose-50/30 flex justify-end shrink-0">
            <button onclick="cerrarModalVer()" class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md shadow-rose-600/20 transition-all cursor-pointer">
                Cerrar Detalle
            </button>
        </div>

    </div>
</div>

<!-- ======================= MODAL AGREGAR PRODUCTO (ESTILO MAISON ROSE UNIFICADO) ======================= -->
<div id="modalAgregar" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-xl w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[90vh]">

        <!-- Header del Modal -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-rose-50/40 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-lg shadow-xs">
                    <i class="ph-bold ph-plus"></i>
                </div>
                <h3 class="font-serif font-bold text-lg text-noir">Registrar Nuevo Perfume</h3>
            </div>
            <!-- Botón de cierre -->
            <button onclick="closeModalAgregar()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <!-- Cuerpo con Scroll -->
        <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">

            <!-- Imagen en Cuadro Centrado con opción de subida -->
            <div class="flex flex-col items-center justify-center">
                <label class="group cursor-pointer relative">
                    <input id="add_input_imagen" type="file" accept="image/*" class="hidden">
                    <div class="relative w-32 h-32 rounded-2xl overflow-hidden bg-rose-50 border-2 border-rose-200/80 shadow-md flex items-center justify-center group-hover:scale-105 transition-all">
                        <img id="add_imagen" src="https://via.placeholder.com/400" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center text-white text-center p-1">
                            <i class="ph-bold ph-camera text-xl mb-0.5"></i>
                            <span class="text-[9px] font-bold uppercase tracking-wider">Subir foto</span>
                        </div>
                    </div>
                </label>
                <span class="mt-2 text-[10px] font-bold text-rose-600 uppercase tracking-widest">
                    Gararon Parfumerie
                </span>
            </div>

            <!-- Sección 1: Información General -->
            <div>
                <h4 class="text-xs font-bold text-rose-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5 border-b border-rose-100 pb-1">
                    <i class="ph-bold ph-info text-rose-600"></i> Información Principal
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Nombre del Producto</label>
                        <input id="add_nombre" type="text" placeholder="Ej: Dior Sauvage" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider flex items-center justify-between">
                            <span>SKU</span>
                            <span class="text-emerald-700 font-bold normal-case text-[9px] bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-200">Automático</span>
                        </label>
                        <div class="relative mt-1">
                            <input id="add_sku" type="text" placeholder="Se genera automáticamente..." class="w-full pl-3.5 pr-9 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-rose-700 uppercase focus:outline-none focus:ring-2 focus:ring-rose-400">
                            <button type="button" onclick="generarSkuProductoAuto(true)" title="Regenerar SKU automático" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-lg bg-white hover:bg-rose-100 border border-rose-200 text-rose-600 flex items-center justify-center transition-all active:scale-90 cursor-pointer">
                                <i class="ph-bold ph-arrows-clockwise text-xs"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider flex items-center justify-between">
                            <span>Precio de Venta (C$)</span>
                            <span class="text-amber-700 font-semibold normal-case text-[9px]">0.00 para Regalías</span>
                        </label>
                        <input id="add_precio" type="number" step="0.01" min="0" placeholder="Ej: 900.00 (ó 0.00 si es Muestra)" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider flex items-center justify-between">
                            <span>Precio al por Mayor (C$)</span>
                            <span class="text-emerald-700 font-bold lowercase text-[9px] bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-200">Mayorista</span>
                        </label>
                        <input id="add_precio_mayorista" type="number" step="0.01" placeholder="Ej: 750.00" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Público / Género</label>
                        <select id="add_genero" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                            <option value="Mujer">Damas / Mujer</option>
                            <option value="Hombre">Caballeros / Hombre</option>
                            <option value="Niño">Niños</option>
                            <option value="Niña">Niñas</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Tipo de Producto</label>
                        <select id="add_tipo" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                            <option value="Perfume">Perfume Individual</option>
                            <option value="Set">Set / Estuche de Regalo</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Categoría / Familia</label>
                        <?php if ($resultado_categorias) $resultado_categorias->data_seek(0); ?>
                        <select id="add_categoria" onchange="(function(sel){ const txt=(sel.options[sel.selectedIndex]?.text||'').toLowerCase(); const p=document.getElementById('add_precio'); if(p && (txt==='regalías'||txt==='regalias'||txt==='muestras'||txt==='muestra') && p.value===''){ p.value='0.00'; } })(this)" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                            <option value="">Seleccione categoría</option>
                            <?php while ($cat = $resultado_categorias->fetch_assoc()): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Marca / Casa</label>
                        <?php if ($resultado_marcas) $resultado_marcas->data_seek(0); ?>
                        <select id="add_marca" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                            <option value="">Seleccione marca (Opcional)</option>
                            <?php if ($resultado_marcas): ?>
                                <?php while ($m = $resultado_marcas->fetch_assoc()): ?>
                                    <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nombre']) ?></option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Proveedor</label>
                        <?php if ($resultado_proveedores) $resultado_proveedores->data_seek(0); ?>
                        <select id="add_proveedor" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                            <option value="">Seleccione proveedor (Opcional)</option>
                            <?php if ($resultado_proveedores): ?>
                                <?php while ($prov = $resultado_proveedores->fetch_assoc()): ?>
                                    <option value="<?= $prov['id'] ?>" <?= ($prov['id'] == 1 || stripos($prov['nombre'], 'Garagón') !== false) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($prov['nombre']) ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Sección 2: Control de Stock General -->
            <div>
                <h4 class="text-xs font-bold text-rose-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5 border-b border-rose-100 pb-1">
                    <i class="ph-bold ph-package text-rose-600"></i> Inventario y Disponibilidad General
                </h4>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Stock Mínimo</label>
                        <input id="add_stock_minimo" type="number" placeholder="5" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Stock Máximo</label>
                        <input id="add_stock_maximo" type="number" placeholder="50" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                </div>
            </div>

            <!-- Sección 3: Variantes / Presentaciones -->
            <div>
                <div class="flex items-center justify-between mb-2.5 border-b border-rose-100 pb-1">
                    <h4 class="text-xs font-bold text-rose-900 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="ph-bold ph-list-bullets text-rose-600"></i> Presentaciones / Variantes (Opcional)
                    </h4>
                    <!-- Botón que abre el sub-modal pequeño -->
                    <button type="button" onclick="abrirSubModalVariante()" class="px-3 py-1 rounded-xl bg-rose-100 hover:bg-rose-200 text-rose-800 text-[11px] font-bold flex items-center gap-1 transition-colors cursor-pointer">
                        <i class="ph-bold ph-plus"></i> Añadir variante
                    </button>
                </div>

                <!-- Contenedor donde se listarán las variantes añadidas -->
                <div id="contenedor-variantes-add" class="bg-rose-50/40 border border-rose-100 rounded-xl p-3 text-xs text-noir min-h-[50px] space-y-2">
                    <span class="text-zinc-400 italic text-[11px]">Sin variantes adicionales (Opcional).</span>
                </div>
            </div>

            <!-- Sección 4: Descripción -->
            <div>
                <h4 class="text-xs font-bold text-rose-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5 border-b border-rose-100 pb-1">
                    <i class="ph-bold ph-note-pencil text-rose-600"></i> Descripción
                </h4>
                <textarea id="add_descripcion" rows="2" placeholder="Detalles de la fragancia..." class="mt-1 w-full px-4 py-3 rounded-xl bg-rose-50/40 border border-rose-100 resize-none text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"></textarea>
            </div>

        </div>

        <!-- Footer del Modal Principal -->
        <div class="border-t border-rose-100 px-6 py-4 bg-rose-50/30 flex gap-3 shrink-0">
            <button onclick="closeModalAgregar()" type="button" class="w-1/2 py-2.5 rounded-xl bg-white hover:bg-rose-50 text-noir border border-rose-200 font-bold text-xs shadow-xs transition-all cursor-pointer">
                Cancelar
            </button>
            <button onclick="saveProducto()" type="button" class="w-1/2 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md shadow-rose-600/20 transition-all cursor-pointer">
                Guardar Producto
            </button>
        </div>

    </div>
</div>


<!-- ======================= SUB-MODAL: AGREGAR VARIANTE (ESTILO MAISON ROSE) ======================= -->
<div id="modalAgregarVariante" class="fixed inset-0 bg-black/50 backdrop-blur-xs z-[60] hidden flex items-center justify-center p-4">
    <div class="bg-white border border-rose-200 rounded-2xl max-w-md w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[90vh]">

        <!-- Header del Sub-Modal -->
        <div class="flex items-center justify-between border-b border-rose-100 px-5 py-3.5 bg-rose-50/60 shrink-0">
            <h4 class="font-serif font-bold text-sm text-rose-900 flex items-center gap-2">
                <i class="ph-bold ph-tag text-rose-600"></i> Nueva Presentación / Variante
            </h4>
            <button onclick="cerrarSubModalVariante()" class="w-7 h-7 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-sm"></i>
            </button>
        </div>

        <!-- Inputs del Sub-Modal (Con Scroll interno) -->
        <div class="p-5 space-y-4 overflow-y-auto flex-1">

            <!-- Imagen de la Variante (Opcional) -->
            <div class="flex flex-col items-center justify-center">
                <label class="group cursor-pointer relative">
                    <input id="sub_var_input_imagen" type="file" accept="image/*" class="hidden">
                    <div class="relative w-24 h-24 rounded-xl overflow-hidden bg-rose-50 border-2 border-rose-200/80 shadow-xs flex items-center justify-center group-hover:scale-105 transition-all">
                        <img id="sub_var_imagen" src="https://via.placeholder.com/200" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center text-white text-center p-1">
                            <i class="ph-bold ph-camera text-base mb-0.5"></i>
                            <span class="text-[8px] font-bold uppercase tracking-wider">Foto variante</span>
                        </div>
                    </div>
                </label>
                <span class="mt-1 text-[9px] font-medium text-zinc-400">Imagen de la presentación (Opcional)</span>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Nombre de variante (Ej: 100 ml, Talla M)</label>
                <input id="sub_var_nombre" type="text" placeholder="Ej: Dior Sauvage 100 ml" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Color (Opcional)</label>
                    <input id="sub_var_color" type="text" placeholder="Ej: Transparente" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Medida / Talla</label>
                    <input id="sub_var_medida" type="text" placeholder="Ej: 100ml" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>
            </div>

            <div>
                <label class="flex items-center justify-between text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">
                    <span>SKU de la Variante</span>
                    <span class="text-emerald-700 font-bold normal-case text-[9px] bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-200">Automático</span>
                </label>
                <div class="relative">
                    <input id="sub_var_sku" type="text" placeholder="Se genera automáticamente..." class="w-full pl-3 pr-9 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-semibold text-rose-700 uppercase focus:outline-none focus:ring-2 focus:ring-rose-400">
                    <button type="button" onclick="generarSkuVarianteAuto('add', true)" title="Regenerar SKU de variante" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-lg bg-white hover:bg-rose-100 border border-rose-200 text-rose-600 flex items-center justify-center transition-all active:scale-90 cursor-pointer">
                        <i class="ph-bold ph-arrows-clockwise text-xs"></i>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Precio Detalle (C$)</label>
                    <input id="sub_var_pventa" type="number" step="0.01" placeholder="Ej: 900.00" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-amber-800 uppercase tracking-wider mb-1">Precio Mayorista (C$)</label>
                    <input id="sub_var_pmayorista" type="number" step="0.01" placeholder="Ej: 750.00" class="w-full px-3 py-2 bg-amber-50/40 border border-amber-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-amber-400" title="Precio especial para ventas al por mayor">
                </div>
            </div>

            <!-- Control de Stock Mínimo y Máximo (El stock actual se alimenta desde el módulo de compras) -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Stock Mínimo</label>
                    <input id="sub_var_min" type="number" placeholder="5" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-bold text-center text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Stock Máximo</label>
                    <input id="sub_var_max" type="number" placeholder="50" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-bold text-center text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>
            </div>
        </div>

        <!-- Footer del Sub-Modal -->
        <div class="border-t border-rose-100 px-5 py-3 bg-rose-50/30 flex gap-2 shrink-0">
            <button onclick="cerrarSubModalVariante()" type="button" class="w-1/2 py-2 rounded-xl bg-white hover:bg-rose-50 text-noir border border-rose-200 font-bold text-xs cursor-pointer">
                Cancelar
            </button>
            <button onclick="guardarVarianteTemporal()" type="button" class="w-1/2 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-xs cursor-pointer">
                Aceptar y Agregar
            </button>
        </div>

    </div>
</div>

<!-- ======================= MODAL EDITAR PRODUCTO (ESTILO MAISON ROSE UNIFICADO) ======================= -->
<div id="modalEditar" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-xl w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[90vh]">

        <!-- Header del Modal -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-rose-50/40 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-pink-100 text-pink-600 flex items-center justify-center text-lg shadow-xs">
                    <i class="ph-bold ph-pencil-simple"></i>
                </div>
                <h3 class="font-serif font-bold text-lg text-noir">Editar Perfume</h3>
            </div>
            <!-- Botón de cierre con estilo -->
            <button onclick="closeModal()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <!-- Cuerpo con Scroll -->
        <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">

            <input id="edit_id" type="hidden">

            <!-- Imagen en Cuadro Centrado con opción de cambio -->
            <div class="flex flex-col items-center justify-center">
                <label class="group cursor-pointer relative">
                    <input id="edit_input_imagen" class="hidden" type="file" accept="image/*">
                    <div class="relative w-32 h-32 rounded-2xl overflow-hidden bg-rose-50 border-2 border-rose-200/80 shadow-md flex items-center justify-center group-hover:scale-105 transition-all">
                        <img id="edit_imagen" src="https://via.placeholder.com/400" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center text-white text-center p-1">
                            <i class="ph-bold ph-camera text-xl mb-0.5"></i>
                            <span class="text-[9px] font-bold uppercase tracking-wider">Cambiar</span>
                        </div>
                    </div>
                </label>
                <span class="mt-2 text-[10px] font-bold text-rose-600 uppercase tracking-widest">
                    Gararon Parfumerie
                </span>
            </div>

            <!-- Sección 1: Información General -->
            <div>
                <h4 class="text-xs font-bold text-rose-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5 border-b border-rose-100 pb-1">
                    <i class="ph-bold ph-info text-rose-600"></i> Información Principal
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Nombre del Producto</label>
                        <input id="edit_nombre" type="text" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">SKU</label>
                        <input id="edit_sku" type="text" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Precio de Venta (C$)</label>
                        <input id="edit_precio" type="number" step="0.01" placeholder="Ej: 900.00" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider flex items-center justify-between">
                            <span>Precio al por Mayor (C$)</span>
                            <span class="text-emerald-700 font-bold lowercase text-[9px] bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-200">Mayorista</span>
                        </label>
                        <input id="edit_precio_mayorista" type="number" step="0.01" placeholder="Ej: 750.00" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Público / Género</label>
                        <select id="edit_genero" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                            <option value="Mujer">Damas / Mujer</option>
                            <option value="Hombre">Caballeros / Hombre</option>
                            <option value="Niño">Niños</option>
                            <option value="Niña">Niñas</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Tipo de Producto</label>
                        <select id="edit_tipo" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                            <option value="Perfume">Perfume Individual</option>
                            <option value="Set">Set / Estuche de Regalo</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Categoría / Familia</label>
                        <?php if ($resultado_categorias) $resultado_categorias->data_seek(0); ?>
                        <select id="edit_categoria" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                            <option value="">Seleccione categoría</option>
                            <?php while ($cat = $resultado_categorias->fetch_assoc()): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Marca / Casa</label>
                        <?php if ($resultado_marcas) $resultado_marcas->data_seek(0); ?>
                        <select id="edit_marca" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                            <option value="">Seleccione marca (Opcional)</option>
                            <?php if ($resultado_marcas): ?>
                                <?php while ($m = $resultado_marcas->fetch_assoc()): ?>
                                    <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nombre']) ?></option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Proveedor</label>
                        <?php if ($resultado_proveedores) $resultado_proveedores->data_seek(0); ?>
                        <select id="edit_proveedor" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                            <option value="">Seleccione proveedor</option>
                            <?php if ($resultado_proveedores): ?>
                                <?php while ($prov = $resultado_proveedores->fetch_assoc()): ?>
                                    <option value="<?= $prov['id'] ?>"><?= htmlspecialchars($prov['nombre']) ?></option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Sección 2: Control de Stock -->
            <div>
                <h4 class="text-xs font-bold text-rose-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5 border-b border-rose-100 pb-1">
                    <i class="ph-bold ph-package text-rose-600"></i> Inventario y Disponibilidad
                </h4>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Stock Mínimo</label>
                        <input id="edit_stock_minimo" type="number" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Stock Máximo</label>
                        <input id="edit_stock_maximo" type="number" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                </div>
            </div>

            <!-- Sección 3: Gestión Dinámica de Variantes (Validada) -->
            <div>
                <div class="flex items-center justify-between mb-2.5 border-b border-rose-100 pb-1">
                    <h4 id="titulo-seccion-variantes" class="text-xs font-bold text-rose-900 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="ph-bold ph-list-bullets text-rose-600"></i> Presentaciones / Variantes
                    </h4>
                    <!-- Botón correcto dentro del Modal de Edición -->
                    <button type="button" id="btn-accion-variante" onclick="abrirSubModalVarianteEdit()" class="px-3 py-1 rounded-xl bg-rose-100 hover:bg-rose-200 text-rose-800 text-[11px] font-bold flex items-center gap-1 transition-colors cursor-pointer">
                        <i class="ph-bold ph-plus"></i> Añadir variante
                    </button>
                </div>

                <div id="contenedor-variantes-edit" class="bg-rose-50/40 border border-rose-100 rounded-xl p-3 text-xs text-noir min-h-[50px] space-y-2">
                    <span class="text-zinc-400 italic text-[11px]">Cargando variantes...</span>
                </div>
            </div>

            <!-- Sección 4: Descripción -->
            <div>
                <h4 class="text-xs font-bold text-rose-900 uppercase tracking-wider mb-2.5 flex items-center gap-1.5 border-b border-rose-100 pb-1">
                    <i class="ph-bold ph-note-pencil text-rose-600"></i> Descripción
                </h4>
                <textarea id="edit_descripcion" rows="2" class="mt-1 w-full px-4 py-3 rounded-xl bg-rose-50/40 border border-rose-100 resize-none text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"></textarea>
            </div>

        </div>

        <!-- Footer del Modal -->
        <div class="border-t border-rose-100 px-6 py-4 bg-rose-50/30 flex gap-3 shrink-0">
            <button onclick="closeModal()" type="button" class="w-1/2 py-2.5 rounded-xl bg-white hover:bg-rose-50 text-noir border border-rose-200 font-bold text-xs shadow-xs transition-all cursor-pointer">
                Cancelar
            </button>
            <button onclick="saveChanges()" type="button" class="w-1/2 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md shadow-rose-600/20 transition-all cursor-pointer">
                Guardar Cambios
            </button>
        </div>

    </div>
</div>

<!-- ======================= SUB-MODAL: AGREGAR VARIANTE EN EDICIÓN ======================= -->
<div id="modalAgregarVarianteEdit" class="fixed inset-0 bg-black/50 backdrop-blur-xs z-[60] hidden flex items-center justify-center p-4">
    <div class="bg-white border border-rose-200 rounded-2xl max-w-md w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[90vh]">

        <!-- Header del Sub-Modal -->
        <div class="flex items-center justify-between border-b border-rose-100 px-5 py-3.5 bg-rose-50/60 shrink-0">
            <h4 class="font-serif font-bold text-sm text-rose-900 flex items-center gap-2">
                <i class="ph-bold ph-tag text-rose-600"></i> Nueva Presentación / Variante (Edición)
            </h4>
            <button onclick="cerrarSubModalVarianteEdit()" class="w-7 h-7 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-sm"></i>
            </button>
        </div>

        <!-- Inputs del Sub-Modal de Edición -->
        <div class="p-5 space-y-4 overflow-y-auto flex-1">
            <!-- Imagen de la Variante (Opcional) -->
            <div class="flex flex-col items-center justify-center">
                <label class="group cursor-pointer relative">
                    <input id="edit_sub_var_input_imagen" type="file" accept="image/*" class="hidden">
                    <div class="relative w-24 h-24 rounded-xl overflow-hidden bg-rose-50 border-2 border-rose-200/80 shadow-xs flex items-center justify-center group-hover:scale-105 transition-all">
                        <img id="edit_sub_var_imagen" src="https://via.placeholder.com/200" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center text-white text-center p-1">
                            <i class="ph-bold ph-camera text-base mb-0.5"></i>
                            <span class="text-[8px] font-bold uppercase tracking-wider">Foto variante</span>
                        </div>
                    </div>
                </label>
                <span class="mt-1 text-[9px] font-medium text-zinc-400">Imagen de la presentación (Opcional)</span>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Nombre de variante</label>
                <input id="edit_sub_var_nombre" type="text" placeholder="Ej: 50 ml" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Color (Opcional)</label>
                    <input id="edit_sub_var_color" type="text" placeholder="Ej: Transparente" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Medida / Talla</label>
                    <input id="edit_sub_var_medida" type="text" placeholder="Ej: 50ml" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>
            </div>

            <div>
                <label class="flex items-center justify-between text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">
                    <span>SKU de la Variante</span>
                    <span class="text-emerald-700 font-bold normal-case text-[9px] bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-200">Automático</span>
                </label>
                <div class="relative">
                    <input id="edit_sub_var_sku" type="text" placeholder="Se genera automáticamente..." class="w-full pl-3 pr-9 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-semibold text-rose-700 uppercase focus:outline-none focus:ring-2 focus:ring-rose-400">
                    <button type="button" onclick="generarSkuVarianteAuto('edit', true)" title="Regenerar SKU de variante" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-lg bg-white hover:bg-rose-100 border border-rose-200 text-rose-600 flex items-center justify-center transition-all active:scale-90 cursor-pointer">
                        <i class="ph-bold ph-arrows-clockwise text-xs"></i>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Precio Detalle (C$)</label>
                    <input id="edit_sub_var_pventa" type="number" step="0.01" placeholder="Ej: 900.00" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-amber-800 uppercase tracking-wider mb-1">Precio Mayorista (C$)</label>
                    <input id="edit_sub_var_pmayorista" type="number" step="0.01" placeholder="Ej: 750.00" class="w-full px-3 py-2 bg-amber-50/40 border border-amber-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-amber-400" title="Precio especial para ventas al por mayor">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Stock Mínimo</label>
                    <input id="edit_sub_var_min" type="number" value="5" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-bold text-center text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Stock Máximo</label>
                    <input id="edit_sub_var_max" type="number" value="50" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-bold text-center text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>
            </div>
        </div>

        <!-- Footer del Sub-Modal -->
        <div class="border-t border-rose-100 px-5 py-3 bg-rose-50/30 flex gap-2 shrink-0">
            <button onclick="cerrarSubModalVarianteEdit()" type="button" class="w-1/2 py-2 rounded-xl bg-white hover:bg-rose-50 text-noir border border-rose-200 font-bold text-xs cursor-pointer">
                Cancelar
            </button>
            <button onclick="guardarVarianteTemporalEdit()" type="button" class="w-1/2 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-xs cursor-pointer">
                Aceptar y Agregar
            </button>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL LIGHTBOX: VER IMAGEN EN TAMAÑO COMPLETO
========================================================= -->
<div id="modal-lightbox-imagen" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4 bg-noir/80 backdrop-blur-md animate-fade-in" onclick="cerrarLightboxImagen(event)">
    <div class="relative max-w-4xl max-h-[92vh] flex flex-col items-center bg-white/95 rounded-3xl p-4 shadow-2xl border border-rose-200/70 overflow-hidden" onclick="event.stopPropagation()">
        <!-- Botón cerrar flotante -->
        <button type="button" onclick="cerrarLightboxImagen()" class="absolute top-3 right-3 z-20 w-9 h-9 bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-800 rounded-full flex items-center justify-center shadow-md transition-all cursor-pointer">
            <i class="ph-bold ph-x text-base"></i>
        </button>

        <!-- Título -->
        <div class="w-full text-center pb-2.5 px-12 border-b border-rose-100">
            <h4 id="lightbox-titulo" class="font-serif font-bold text-base sm:text-lg text-rose-900 truncate">Perfume</h4>
            <span id="lightbox-subtitulo" class="text-[10px] text-zinc-500 font-semibold uppercase tracking-wider">Vista ampliada de alta resolución</span>
        </div>

        <!-- Imagen ampliada -->
        <div class="relative mt-3 max-h-[75vh] flex items-center justify-center overflow-hidden rounded-2xl bg-rose-50/40 p-2">
            <img id="lightbox-img" src="" alt="Imagen ampliada" class="max-h-[70vh] max-w-[85vw] object-contain rounded-xl shadow-xs transition-transform duration-300">
        </div>
    </div>
</div>

<?php if (!empty($es_admin)): ?>
<!-- ======================= MODAL REGISTRAR MERMA / DAÑO / PROBADOR ======================= -->
<div id="modalRegistrarMerma" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white border border-amber-200 rounded-3xl max-w-lg w-full shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
        <div class="flex items-center justify-between border-b border-amber-100 px-5 py-3.5 bg-gradient-to-r from-amber-50 to-rose-50 shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg shadow-2xs">
                    <i class="ph-duotone ph-warning-circle"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-base text-noir leading-tight">Mermas, Daños y Probadores</h3>
                    <p class="text-[11px] text-amber-900/80 font-medium">Registra bajas y consulta qué perfumes fueron dañados o usados</p>
                </div>
            </div>
            <button type="button" onclick="cerrarModalMerma()" class="w-8 h-8 rounded-full hover:bg-amber-100 text-amber-800 flex items-center justify-center cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <!-- Pestañas: Registrar / Historial -->
        <div class="px-5 pt-3 pb-2 border-b border-rose-100 bg-white flex items-center gap-2 shrink-0 text-xs font-bold">
            <button type="button" id="tab-merma-btn-form" onclick="cambiarTabModalMerma('form')" class="px-3.5 py-1.5 rounded-xl bg-rose-600 text-white shadow-xs transition-all cursor-pointer">
                Registrar Baja
            </button>
            <button type="button" id="tab-merma-btn-hist" onclick="cambiarTabModalMerma('historial')" class="px-3.5 py-1.5 rounded-xl bg-rose-50 text-rose-800 hover:bg-rose-100 transition-all cursor-pointer flex items-center gap-1.5">
                <span>Historial Registrado</span>
                <span id="merma-hist-count-badge" class="px-1.5 py-0.2 rounded-full bg-white text-rose-700 border border-rose-200 text-[10px] font-black">0</span>
            </button>
        </div>

        <form id="form-registrar-merma" class="p-5 space-y-4 text-xs overflow-y-auto flex-1">
            <input type="hidden" id="merma_producto_id" value="">
            <input type="hidden" id="merma_variante_id" value="">
            <input type="hidden" id="merma_stock_max" value="0">
            <input type="hidden" id="merma_costo_unit" value="0">

            <!-- Buscador y lista visual con imagen -->
            <div class="space-y-2">
                <label class="block font-bold text-rose-900">Perfume o Variante afectado (con stock) <span class="text-rose-600">*</span></label>
                <div class="relative">
                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-amber-600 text-sm pointer-events-none"></i>
                    <input type="text" id="merma_buscar" autocomplete="off" oninput="filtrarListaMerma(this.value)" placeholder="Buscar perfume, variante o SKU..." class="w-full pl-9 pr-3 py-2 bg-amber-50/40 border border-amber-300 rounded-xl text-xs font-semibold text-noir focus:outline-none focus:ring-2 focus:ring-amber-400">
                </div>
                <div id="merma_seleccionado_card" class="hidden p-2.5 rounded-2xl bg-emerald-50/70 border border-emerald-300 flex items-center justify-between gap-2.5"></div>
                <div id="merma_lista_items" class="max-h-44 overflow-y-auto rounded-2xl border border-amber-200 bg-white divide-y divide-rose-100/70"></div>
            </div>

            <!-- Tipo de Merma -->
            <div>
                <label class="block font-bold text-rose-900 mb-1.5">Tipo de Baja / Pérdida <span class="text-rose-600">*</span></label>
                <div class="grid grid-cols-3 gap-2">
                    <label class="cursor-pointer">
                        <input type="radio" name="tipo_merma" value="DAÑO" checked class="peer sr-only">
                        <div class="p-2.5 rounded-xl border border-rose-200 bg-white peer-checked:bg-red-50 peer-checked:border-red-400 peer-checked:text-red-800 text-center transition-all">
                            <i class="ph-bold ph-heart-break text-base block mb-0.5"></i>
                            <span class="font-bold text-[11px] block leading-tight">Daño / Quiebre</span>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="tipo_merma" value="CONSUMO_PROPIO" class="peer sr-only">
                        <div class="p-2.5 rounded-xl border border-rose-200 bg-white peer-checked:bg-amber-50 peer-checked:border-amber-400 peer-checked:text-amber-900 text-center transition-all">
                            <i class="ph-bold ph-spray-bottle text-base block mb-0.5"></i>
                            <span class="font-bold text-[11px] block leading-tight">Probador / Uso</span>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="tipo_merma" value="VENCIMIENTO" class="peer sr-only">
                        <div class="p-2.5 rounded-xl border border-rose-200 bg-white peer-checked:bg-zinc-100 peer-checked:border-zinc-400 peer-checked:text-zinc-900 text-center transition-all">
                            <i class="ph-bold ph-calendar-x text-base block mb-0.5"></i>
                            <span class="font-bold text-[11px] block leading-tight">Vencimiento</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Cantidad + Impacto en Costo -->
            <div class="grid grid-cols-12 gap-3 items-end">
                <div class="col-span-4">
                    <label class="block font-bold text-rose-900 mb-1">Cantidad</label>
                    <input type="number" id="merma_cantidad" min="1" value="1" oninput="actualizarCalculoMerma()" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl font-extrabold text-center text-noir focus:outline-none focus:ring-2 focus:ring-amber-400">
                </div>
                <div class="col-span-8 p-2.5 rounded-xl bg-red-50/70 border border-red-200 flex items-center justify-between">
                    <span class="text-[11px] font-bold text-red-900">Pérdida al costo:</span>
                    <span id="merma_perdida_total" class="font-serif font-black text-base text-red-700">C$ 0.00</span>
                </div>
            </div>

            <div>
                <label class="block font-bold text-rose-900 mb-1">Motivo / Detalle <span class="text-zinc-400 font-normal">(Opcional)</span></label>
                <input type="text" id="merma_motivo" placeholder="Ej: Se quebró el frasco en vitrina / Abierto como probador..." class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-noir focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <div class="pt-2 border-t border-amber-100 flex items-center justify-end gap-2">
                <button type="button" onclick="cerrarModalMerma()" class="px-4 py-2 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 text-rose-800 font-bold cursor-pointer">Cancelar</button>
                <button type="submit" id="btn-guardar-merma" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold shadow-sm cursor-pointer flex items-center gap-1.5">
                    <i class="ph-bold ph-check-circle text-sm"></i>
                    <span>Confirmar Baja</span>
                </button>
            </div>
        </form>

        <!-- Panel Historial de Mermas / Daños / Probadores -->
        <div id="panel-historial-mermas" class="hidden p-5 space-y-3 text-xs overflow-y-auto flex-1">
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" data-fmerma="TODOS" onclick="filtrarHistorialMerma('TODOS')" class="btn-filtro-merma px-2.5 py-1 rounded-lg bg-rose-600 text-white font-bold text-[11px] cursor-pointer">Todos</button>
                <button type="button" data-fmerma="DAÑO" onclick="filtrarHistorialMerma('DAÑO')" class="btn-filtro-merma px-2.5 py-1 rounded-lg bg-red-50 text-red-700 border border-red-200 font-bold text-[11px] cursor-pointer">Daño / Quiebre</button>
                <button type="button" data-fmerma="CONSUMO_PROPIO" onclick="filtrarHistorialMerma('CONSUMO_PROPIO')" class="btn-filtro-merma px-2.5 py-1 rounded-lg bg-amber-50 text-amber-900 border border-amber-200 font-bold text-[11px] cursor-pointer">Probador / Uso</button>
                <button type="button" data-fmerma="VENCIMIENTO" onclick="filtrarHistorialMerma('VENCIMIENTO')" class="btn-filtro-merma px-2.5 py-1 rounded-lg bg-zinc-100 text-zinc-700 border border-zinc-200 font-bold text-[11px] cursor-pointer">Vencimiento</button>
            </div>
            <div id="lista-historial-mermas" class="space-y-2">
                <div class="p-6 text-center text-zinc-400">Cargando historial...</div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="../../assets/js/producto.js?v=<?= time() ?>"></script>
<script>
    function abrirModalVerDesdeFila(fila) {
        if (typeof abrirModalVer === 'function') {
            abrirModalVer(fila);
        }
    }

    $(document).ready(function() {
        $('#buscador').on('keyup', function() {
            var valor = $(this).val().toLowerCase().trim();
            var palabras = valor.split(/\s+/).filter(Boolean);
            
            $('#cuerpo-inventario tr').each(function() {
                var $fila = $(this);
                if (palabras.length === 0) {
                    $fila.show();
                    return;
                }
                var textoVisible = $fila.text().toLowerCase();
                var textoVariantes = ($fila.attr('data-variantes') || '').toLowerCase();
                var textoCompleto = textoVisible + ' ' + textoVariantes;
                
                var coincide = palabras.every(function(p) {
                    return textoCompleto.indexOf(p) > -1;
                });
                
                $fila.toggle(coincide);
            });
            
            // Recalcular contador o paginación si aplica
            var visibles = $('#cuerpo-inventario tr:visible').length;
            var total = $('#cuerpo-inventario tr').length;
            if (valor !== '') {
                $('#textoMostrando').text(`Mostrando ${visibles} de ${total} productos (filtrados)`);
                $('#paginacion').empty();
            } else if (typeof renderTabla === 'function') {
                renderTabla();
            }
        });
    });



    function actualizarFiltrosInventario() {
        let categoria = document.getElementById('filtro-inventario-categoria').value;
        let marca = document.getElementById('filtro-inventario-marca') ? document.getElementById('filtro-inventario-marca').value : 'todos';
        let estado = document.getElementById('filtro-inventario-estado').value;
        window.location.href = `inventario.php?categoria=${encodeURIComponent(categoria)}&marca=${encodeURIComponent(marca)}&estado=${encodeURIComponent(estado)}`;
    }
</script>

<!-- Librería SheetJS para exportar a Excel -->
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<script>
    function exportarInventarioExcel() {
        // Extraer categorías dinámicamente desde el filtro del DOM o PHP
        let opcionesCategorias = $('#filtro-inventario-categoria').html();

        Swal.fire({
            title: 'Exportar Inventario',
            html: `
                <div class="text-left space-y-4 pt-2">
                    <p class="text-xs text-zinc-500 mb-3">Selecciona únicamente <strong>una modalidad</strong> para generar tu reporte en Excel:</p>
                    
                    <!-- Opción 1: Todo -->
                    <label class="flex items-center gap-3 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                        <input type="radio" name="tipo_exportacion" value="todos" checked class="accent-rose-600 w-4 h-4" onchange="toggleOpcionesExportar('todos')">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-noir">📦 Exportar Todo</span>
                            <span class="block text-[10px] text-zinc-500">Incluye todos los perfumes registrados sin filtro.</span>
                        </div>
                    </label>

                    <!-- Opción 2: Por Categoría -->
                    <label class="flex flex-col gap-2 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="tipo_exportacion" value="categoria" class="accent-rose-600 w-4 h-4" onchange="toggleOpcionesExportar('categoria')">
                            <div class="min-w-0">
                                <span class="block text-xs font-bold text-noir">🏷️ Filtrar por Categoría / Familia</span>
                                <span class="block text-[10px] text-zinc-500">Exporta solo las fragancias de una familia específica.</span>
                            </div>
                        </div>
                        <select id="export_select_categoria" disabled class="w-full bg-white border border-rose-200 text-xs rounded-xl px-3 py-2 text-noir focus:outline-none disabled:opacity-50 transition-opacity mt-1">
                            ${opcionesCategorias}
                        </select>
                    </label>

                    <!-- Opción 3: Por Estado -->
                    <label class="flex flex-col gap-2 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="tipo_exportacion" value="estado" class="accent-rose-600 w-4 h-4" onchange="toggleOpcionesExportar('estado')">
                            <div class="min-w-0">
                                <span class="block text-xs font-bold text-noir">⚡ Filtrar por Estado</span>
                                <span class="block text-[10px] text-zinc-500">Exporta según disponibilidad activa o inactiva.</span>
                            </div>
                        </div>
                        <select id="export_select_estado" disabled class="w-full bg-white border border-rose-200 text-xs rounded-xl px-3 py-2 text-noir focus:outline-none disabled:opacity-50 transition-opacity mt-1">
                            <option value="1">✅ Solo productos Activos</option>
                            <option value="0">❌ Solo productos Inactivos</option>
                        </select>
                    </label>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="ph-bold ph-file-arrow-down mr-1"></i> Descargar Excel',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#181114',
            customClass: {
                popup: 'rounded-3xl border border-rose-200/80 shadow-2xl',
                title: 'font-serif text-xl font-bold text-noir',
                confirmButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-4 py-3',
                cancelButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-4 py-3'
            },
            preConfirm: () => {
                let seleccion = document.querySelector('input[name="tipo_exportacion"]:checked').value;
                let valorFiltro = '';

                if (seleccion === 'categoria') {
                    valorFiltro = document.getElementById('export_select_categoria').value;
                    if (valorFiltro === 'todos' || !valorFiltro) {
                        Swal.showValidationMessage('Por favor selecciona una categoría válida.');
                        return false;
                    }
                } else if (seleccion === 'estado') {
                    valorFiltro = document.getElementById('export_select_estado').value;
                }

                return {
                    modo: seleccion,
                    valor: valorFiltro
                };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                ejecutarDescargaExcel(result.value.modo, result.value.valor);
            }
        });
    }

    // Activa/desactiva los selects según la opción marcada
    function toggleOpcionesExportar(modo) {
        document.getElementById('export_select_categoria').disabled = (modo !== 'categoria');
        document.getElementById('export_select_estado').disabled = (modo !== 'estado');
    }

    function ejecutarDescargaExcel(modo, valor) {
        let tabla = document.getElementById('tabla-inventario');
        if (!tabla) {
            Swal.fire('Error', 'No se encontró la tabla de inventario.', 'error');
            return;
        }

        // Clonamos la tabla para filtrar sin alterar la vista principal
        let tablaClon = tabla.cloneNode(true);

        // Limpiar botones desplegables de variantes, barras visuales y quitar la columna "Acciones" (última columna)
        $(tablaClon).find('.btn-toggle-variantes, .barra-stock-visual').remove();
        $(tablaClon).find('tr').each(function() {
            $(this).find('th:last-child, td:last-child').remove();
        });

        // Aplicar filtrado exclusivo en las filas del clon
        $(tablaClon).find('tbody tr').each(function() {
            let fila = $(this);
            let textoFila = fila.text().toLowerCase();

            if (modo === 'categoria') {
                let categoriaFila = fila.find('td:nth-child(3)').text().trim().toLowerCase();
                if (categoriaFila !== valor.toLowerCase()) {
                    fila.remove();
                }
            } else if (modo === 'estado') {
                let esActivo = textoFila.includes('activo');
                if (valor === '1' && !esActivo) fila.remove();
                if (valor === '0' && esActivo) fila.remove();
            }
        });

        // Generar archivo Excel
        let wb = XLSX.utils.table_to_book(tablaClon, {
            sheet: "Inventario"
        });
        let fechaIso = new Date().toISOString().slice(0, 10);
        let nombreArchivo = `Inventario_Garagon_${modo}_${fechaIso}.xlsx`;

        XLSX.writeFile(wb, nombreArchivo);

        Swal.fire({
            icon: 'success',
            title: '¡Exportación Exitosa!',
            text: `Se descargó el reporte ${nombreArchivo} con éxito.`,
            timer: 2000,
            showConfirmButton: false,
            customClass: {
                popup: 'rounded-3xl border border-rose-200/80 shadow-2xl',
                title: 'font-serif text-xl font-bold text-noir'
            }
        });
    }

    // ==================== GESTIÓN DE MERMA / DAÑO / PROBADOR ====================
    let _itemsMermaCache = [];
    let _historialMermasCache = [];
    let _filtroMermaTipo = 'TODOS';

    function cambiarTabModalMerma(tab) {
        const esHist = (tab === 'historial');
        document.getElementById('form-registrar-merma')?.classList.toggle('hidden', esHist);
        document.getElementById('panel-historial-mermas')?.classList.toggle('hidden', !esHist);

        const btnF = document.getElementById('tab-merma-btn-form');
        const btnH = document.getElementById('tab-merma-btn-hist');
        if (btnF) {
            btnF.className = !esHist
                ? 'px-3.5 py-1.5 rounded-xl bg-rose-600 text-white shadow-xs transition-all cursor-pointer'
                : 'px-3.5 py-1.5 rounded-xl bg-rose-50 text-rose-800 hover:bg-rose-100 transition-all cursor-pointer';
        }
        if (btnH) {
            btnH.className = esHist
                ? 'px-3.5 py-1.5 rounded-xl bg-rose-600 text-white shadow-xs transition-all cursor-pointer flex items-center gap-1.5'
                : 'px-3.5 py-1.5 rounded-xl bg-rose-50 text-rose-800 hover:bg-rose-100 transition-all cursor-pointer flex items-center gap-1.5';
        }
    }

    async function cargarHistorialMermas() {
        const cont = document.getElementById('lista-historial-mermas');
        try {
            const res = await fetch(`${window.APP_BASE || ''}/controllers/productos.php?accion=obtener_historial_mermas`);
            const data = await res.json();
            _historialMermasCache = (data && data.historial) ? data.historial : [];
            const badge = document.getElementById('merma-hist-count-badge');
            if (badge) badge.textContent = String(_historialMermasCache.length);
            filtrarHistorialMerma(_filtroMermaTipo);
        } catch (e) {
            if (cont) cont.innerHTML = '<div class="p-4 text-center text-red-500">Error al cargar historial.</div>';
        }
    }

    function filtrarHistorialMerma(tipo) {
        _filtroMermaTipo = tipo || 'TODOS';
        document.querySelectorAll('.btn-filtro-merma').forEach(b => {
            const act = b.dataset.fmerma === _filtroMermaTipo;
            b.classList.toggle('ring-2', act);
            b.classList.toggle('ring-rose-400', act);
        });
        const cont = document.getElementById('lista-historial-mermas');
        if (!cont) return;
        const lista = _historialMermasCache.filter(m => _filtroMermaTipo === 'TODOS' || m.tipo_clave === _filtroMermaTipo);
        if (lista.length === 0) {
            cont.innerHTML = '<div class="p-8 text-center text-zinc-400 bg-rose-50/30 rounded-2xl border border-rose-100">No hay registros en esta categoría.</div>';
            return;
        }
        cont.innerHTML = lista.map(m => {
            const clsBadge = m.tipo_clave === 'CONSUMO_PROPIO'
                ? 'bg-amber-100 text-amber-900 border-amber-200'
                : (m.tipo_clave === 'VENCIMIENTO' ? 'bg-zinc-200 text-zinc-800 border-zinc-300' : 'bg-red-100 text-red-700 border-red-200');
            return `
                <div class="p-3 rounded-2xl bg-white border border-rose-100 flex items-center justify-between gap-3 shadow-2xs">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-100 overflow-hidden flex items-center justify-center shrink-0">
                            ${m.imagen ? `<img src="${m.imagen}" class="w-full h-full object-cover" onerror="this.style.display='none'">` : '<i class="ph-duotone ph-drop text-rose-400"></i>'}
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <p class="font-bold text-noir text-xs truncate">${m.nombre}</p>
                                <span class="px-1.5 py-0.2 rounded border text-[9px] font-extrabold uppercase ${clsBadge}">${m.tipo_label}</span>
                            </div>
                            <p class="text-[10px] text-zinc-600 mt-0.5 truncate" title="${m.motivo}">${m.motivo}</p>
                            <p class="text-[9px] text-zinc-400 mt-0.5">${m.fecha} · Por: <b>${m.usuario}</b> · SKU: ${m.sku}</p>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="block font-black text-red-700 text-xs">- C$ ${Number(m.costo_total || 0).toFixed(2)}</span>
                        <span class="block text-[10px] font-bold text-zinc-500">-${m.cantidad} ud(s)</span>
                    </div>
                </div>
            `;
        }).join('');
    }

    async function abrirModalMerma(tabInicial = 'form') {
        const modal = document.getElementById('modalRegistrarMerma');
        if (!modal) return;
        cambiarTabModalMerma(tabInicial);
        document.getElementById('merma_producto_id').value = '';
        document.getElementById('merma_variante_id').value = '';
        document.getElementById('merma_stock_max').value = '0';
        document.getElementById('merma_costo_unit').value = '0';
        document.getElementById('merma_cantidad').value = '1';
        document.getElementById('merma_motivo').value = '';
        document.getElementById('merma_buscar').value = '';
        document.getElementById('merma_seleccionado_card').classList.add('hidden');
        document.getElementById('merma_lista_items').classList.remove('hidden');
        document.getElementById('merma_lista_items').innerHTML = '<div class="p-4 text-center text-zinc-400 text-xs">Cargando perfumes con stock...</div>';
        actualizarCalculoMerma();

        modal.classList.remove('hidden');
        modal.classList.add('flex');

        cargarHistorialMermas();

        try {
            const res = await fetch(`${window.APP_BASE || ''}/controllers/productos.php?accion=obtener_items_merma`);
            const data = await res.json();
            _itemsMermaCache = (data && data.items) ? data.items : [];
            filtrarListaMerma('');
        } catch (e) {
            document.getElementById('merma_lista_items').innerHTML = '<div class="p-4 text-center text-red-500 text-xs">Error al cargar productos.</div>';
        }
    }

    function cerrarModalMerma() {
        const modal = document.getElementById('modalRegistrarMerma');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function filtrarListaMerma(q) {
        const cont = document.getElementById('merma_lista_items');
        if (!cont) return;
        const term = (q || '').toLowerCase().trim();
        const lista = _itemsMermaCache.filter(it =>
            !term || it.nombre.toLowerCase().includes(term) || it.sku.toLowerCase().includes(term)
        );
        if (lista.length === 0) {
            cont.innerHTML = '<div class="p-4 text-center text-zinc-400 text-xs">No hay perfumes con stock que coincidan.</div>';
            return;
        }
        cont.innerHTML = lista.map(it => `
            <button type="button" onclick="seleccionarItemMerma('${it.key}')" class="w-full p-2.5 flex items-center justify-between gap-2.5 hover:bg-amber-50/70 text-left transition-colors cursor-pointer">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-rose-50 border border-rose-100 overflow-hidden flex items-center justify-center shrink-0">
                        ${it.imagen ? `<img src="${it.imagen}" class="w-full h-full object-cover" onerror="this.style.display='none'">` : '<i class="ph-duotone ph-drop text-rose-400"></i>'}
                    </div>
                    <div class="min-w-0">
                        <p class="font-bold text-noir text-xs truncate">${it.nombre}</p>
                        <p class="text-[10px] text-zinc-500 font-mono">SKU: ${it.sku} · Costo: C$ ${Number(it.costo_unitario || 0).toFixed(2)}</p>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold text-[10px] shrink-0">Stock: ${it.stock}</span>
            </button>
        `).join('');
    }

    function seleccionarItemMerma(key) {
        const it = _itemsMermaCache.find(x => x.key === key);
        if (!it) return;
        document.getElementById('merma_producto_id').value = it.producto_id;
        document.getElementById('merma_variante_id').value = it.variante_id || '';
        document.getElementById('merma_stock_max').value = it.stock;
        document.getElementById('merma_costo_unit').value = it.costo_unitario;
        document.getElementById('merma_cantidad').max = it.stock;
        document.getElementById('merma_cantidad').value = '1';

        const card = document.getElementById('merma_seleccionado_card');
        card.innerHTML = `
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-lg bg-white border border-emerald-200 overflow-hidden flex items-center justify-center shrink-0">
                    ${it.imagen ? `<img src="${it.imagen}" class="w-full h-full object-cover">` : '<i class="ph-duotone ph-drop text-emerald-600"></i>'}
                </div>
                <div class="min-w-0">
                    <p class="font-bold text-emerald-950 text-xs truncate">${it.nombre}</p>
                    <p class="text-[10px] text-emerald-800">Stock disp: <b>${it.stock}</b> · Costo: <b>C$ ${Number(it.costo_unitario || 0).toFixed(2)}</b></p>
                </div>
            </div>
            <button type="button" onclick="limpiarSeleccionMerma()" class="px-2 py-1 rounded-lg bg-white border border-emerald-200 text-emerald-800 hover:bg-emerald-100 text-[10px] font-bold cursor-pointer shrink-0">Cambiar</button>
        `;
        card.classList.remove('hidden');
        document.getElementById('merma_lista_items').classList.add('hidden');
        actualizarCalculoMerma();
    }

    function limpiarSeleccionMerma() {
        document.getElementById('merma_producto_id').value = '';
        document.getElementById('merma_variante_id').value = '';
        document.getElementById('merma_costo_unit').value = '0';
        document.getElementById('merma_seleccionado_card').classList.add('hidden');
        document.getElementById('merma_lista_items').classList.remove('hidden');
        actualizarCalculoMerma();
    }

    function actualizarCalculoMerma() {
        const cant = Math.max(0, parseInt(document.getElementById('merma_cantidad')?.value || '0') || 0);
        const unit = parseFloat(document.getElementById('merma_costo_unit')?.value || '0') || 0;
        const el = document.getElementById('merma_perdida_total');
        if (el) el.textContent = 'C$ ' + (cant * unit).toFixed(2);
    }

    document.getElementById('form-registrar-merma')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const prodId = document.getElementById('merma_producto_id').value;
        const varId  = document.getElementById('merma_variante_id').value;
        const cant   = parseInt(document.getElementById('merma_cantidad').value || '0') || 0;
        const maxStk = parseInt(document.getElementById('merma_stock_max').value || '0') || 0;
        const tipo   = document.querySelector('input[name="tipo_merma"]:checked')?.value || 'DAÑO';
        const motivo = document.getElementById('merma_motivo').value.trim();

        if (!prodId) {
            Swal.fire({ icon: 'warning', title: 'Selecciona un perfume', text: 'Elige primero el perfume o variante afectado.', confirmButtonColor: '#e11d48' });
            return;
        }
        if (cant <= 0 || cant > maxStk) {
            Swal.fire({ icon: 'warning', title: 'Cantidad inválida', text: `Ingresa una cantidad entre 1 y ${maxStk}.`, confirmButtonColor: '#e11d48' });
            return;
        }

        const btn = document.getElementById('btn-guardar-merma');
        btn.disabled = true;
        try {
            const fd = new FormData();
            fd.append('accion', 'registrar_merma');
            fd.append('producto_id', prodId);
            fd.append('variante_id', varId);
            fd.append('cantidad', cant);
            fd.append('tipo_merma', tipo);
            fd.append('motivo', motivo);

            const res = await fetch(`${window.APP_BASE || ''}/controllers/productos.php`, { method: 'POST', body: fd });
            const data = await res.json();
            if (data.estado === 'ok') {
                cerrarModalMerma();
                await Swal.fire({ icon: 'success', title: '¡Merma registrada!', text: data.mensaje, confirmButtonColor: '#e11d48' });
                location.reload();
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.mensaje || 'No se pudo registrar la merma.', confirmButtonColor: '#dc2626' });
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error de conexión', text: 'No fue posible comunicarse con el servidor.', confirmButtonColor: '#dc2626' });
        } finally {
            btn.disabled = false;
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        const paramsUrl = new URLSearchParams(window.location.search);
        if (paramsUrl.get('merma') === '1' && typeof abrirModalMerma === 'function') {
            abrirModalMerma();
        }
    });
</script>

<?php include 'includes/footer.php'; ?>