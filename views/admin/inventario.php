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

$sql_proveedores = "SELECT id, nombre FROM proveedores ORDER BY nombre ASC";
$resultado_proveedores = $conn->query($sql_proveedores);

/*
|--------------------------------------------------------------------------
| FILTROS
|--------------------------------------------------------------------------
*/
$filtro_categoria = $_GET['categoria'] ?? '';
$buscar = $_GET['buscar'] ?? '';

/*
|--------------------------------------------------------------------------
| CONSULTA PRODUCTOS
|--------------------------------------------------------------------------
*/
// Capturar filtros
$filtro_categoria = $_GET['categoria'] ?? '';
$filtro_estado = $_GET['estado'] ?? 'todos';
$buscar = $_GET['buscar'] ?? '';

$sql = "SELECT 
            productos.id,
            productos.nombre,
            productos.sku,
            productos.descripcion,
            productos.precio_venta,
            productos.stock_actual,
            productos.stock_minimo,
            productos.stock_maximo,
            productos.imagen_url,
            productos.categoria_id,
            productos.proveedor_id,
            productos.activo,
            categorias.nombre AS categoria,
            proveedores.nombre AS proveedor
        FROM productos
        LEFT JOIN categorias ON productos.categoria_id = categorias.id
        LEFT JOIN proveedores ON productos.proveedor_id = proveedores.id
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($filtro_categoria) && $filtro_categoria !== 'todos') {
    $sql .= " AND categorias.nombre = ?";
    $params[] = $filtro_categoria;
    $types .= "s";
}

// Filtro por Estado (Activo/Inactivo)
if ($filtro_estado !== 'todos') {
    $sql .= " AND productos.activo = ?";
    $params[] = intval($filtro_estado);
    $types .= "i";
}

if (!empty($buscar)) {
    $sql .= " AND (productos.nombre LIKE ? OR productos.sku LIKE ?)";
    $busqueda = "\%{$buscar}%";
    $params[] = $busqueda;
    $params[] = $busqueda;
    $types .= "ss";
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
        <div class="flex flex-col lg:flex-row items-center justify-between gap-4 frosted-card p-5 rounded-2xl shadow-sm bg-white/60 backdrop-blur-md border border-rose-200/85">

            <!-- Lado Izquierdo: Buscador, Categorías, Estado y Paginación -->
            <div class="flex flex-col sm:flex-row items-center gap-3 w-full lg:w-auto flex-wrap">

                <!-- Buscador más ancho (Corregido) -->
                <div class="relative w-full sm:w-80">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">search</span>
                    <input type="text" id="buscador" value="<?= htmlspecialchars($buscar) ?>" placeholder="Buscar por categoria, perfume o SKU..." class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>

                <!-- Filtro Categoría / Familia -->
                <select id="filtro-inventario-categoria" onchange="actualizarFiltrosInventario()" class="w-full sm:w-auto bg-white border border-rose-200 text-sm rounded-xl px-4 pr-10 py-2.5 text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 font-medium cursor-pointer">
                    <option value="todos" <?= empty($filtro_categoria) ? 'selected' : '' ?>>Todas las categorías</option>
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

                <!-- Filtro Estado (Activos / Inactivos) -->
                <select id="filtro-inventario-estado" onchange="actualizarFiltrosInventario()" class="w-full sm:w-auto bg-white border border-rose-200 text-sm rounded-xl px-4 pr-10 py-2.5 text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 font-medium cursor-pointer">
                    <option value="todos" <?= ($filtro_estado === 'todos') ? 'selected' : '' ?>>Todos los estados</option>
                    <option value="1" <?= ($filtro_estado === '1') ? 'selected' : '' ?>>Activos</option>
                    <option value="0" <?= ($filtro_estado === '0') ? 'selected' : '' ?>>Inactivos</option>
                </select>

                <!-- Selector de filas por página -->
                <div class="flex items-center gap-2 bg-white/80 border border-rose-200 px-3.5 py-2 rounded-xl text-xs font-bold text-zinc-700">
                    <span>Mostrar:</span>
                    <select id="productosPorPagina" class="bg-rose-50/50 border border-rose-200 rounded-lg px-2 py-1 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer font-bold">
                        <option value="5">5</option>
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="todos">Todos</option>
                    </select>
                    <span>x página</span>
                </div>

            </div>

            <!-- Lado Derecho: Botón Exportar y Botón Registrar -->
            <div class="flex items-center gap-3 w-full lg:w-auto justify-end">
                <button onclick="exportarInventarioExcel()" class="w-full sm:w-auto px-4 py-3 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 font-bold text-sm flex items-center justify-center gap-2 shadow-xs transition-all cursor-pointer">
                    <i class="ph-bold ph-file-xls text-base text-rose-600"></i> Exportar
                </button>
                <button onclick="abrirModalAgregar()" class="w-full sm:w-auto px-5 py-3 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-sm flex items-center justify-center gap-2 shadow-md shadow-rose-400/30 transition-all cursor-pointer">
                    <i class="ph-bold ph-plus text-base"></i> Registrar Perfume
                </button>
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
                            <th class="py-3.5 px-6 text-right">P. Compra</th>
                            <th class="py-3.5 px-6 text-right">P. Venta</th>
                            <th class="py-3.5 px-6 text-center">Estado</th>
                            <th class="py-3.5 px-6 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpo-inventario" class="divide-y divide-rose-100 text-noir">
                        <?php while ($producto = $resultado->fetch_assoc()) :
                            $imagen = !empty($producto['imagen_url'])
                                ? '/Tienda_perfumenes/' . $producto['imagen_url']
                                : 'https://via.placeholder.com/150';

                            $precio_compra = $producto['precio_venta'] * 0.55;
                        ?>
                            <tr class="hover:bg-rose-50/40 transition-colors cursor-pointer"
                                onclick="abrirModalVer(this)"
                                data-id="<?= $producto['id'] ?>"
                                data-imagen="<?= $imagen ?>"
                                data-nombre="<?= htmlspecialchars($producto['nombre']) ?>"
                                data-sku="<?= htmlspecialchars($producto['sku']) ?>"
                                data-precio="<?= number_format($producto['precio_venta'], 2) ?>"
                                data-categoria="<?= htmlspecialchars($producto['categoria'] ?? 'Sin categoría') ?>"
                                data-proveedor="<?= htmlspecialchars($producto['proveedor'] ?? 'Sin proveedor') ?>"
                                data-stock="<?= $producto['stock_actual'] ?>"
                                data-stock-minimo="<?= $producto['stock_minimo'] ?>"
                                data-stock-maximo="<?= $producto['stock_maximo'] ?>"
                                data-estado="<?= $producto['activo'] == 1 ? 'Activo' : 'Inactivo' ?>"
                                data-descripcion="<?= htmlspecialchars($producto['descripcion']) ?>">

                                <!-- SKU / FOTO -->
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3.5">
                                        <div class="w-12 h-12 rounded-xl overflow-hidden bg-rose-100 border border-rose-200 shrink-0 shadow-xs">
                                            <img src="<?= $imagen ?>" class="w-full h-full object-cover" alt="<?= htmlspecialchars($producto['nombre']) ?>">
                                        </div>
                                        <div>
                                            <span class="font-bold text-rose-700 block text-sm"><?= htmlspecialchars($producto['sku']) ?></span>
                                            <span class="inline-block mt-0.5 text-[9px] font-bold uppercase tracking-wider bg-zinc-100 text-zinc-600 px-1.5 py-0.5 rounded">Principal</span>
                                        </div>
                                    </div>
                                </td>

                                <!-- PERFUME -->
                                <td class="py-4 px-6 font-bold text-noir text-base">
                                    <?= htmlspecialchars($producto['nombre']) ?>
                                </td>

                                <!-- FAMILIA -->
                                <td class="py-4 px-6">
                                    <span class="px-3 py-1 rounded-full bg-rose-100/80 text-rose-800 text-xs font-semibold">
                                        <?= htmlspecialchars($producto['categoria'] ?? 'General') ?>
                                    </span>
                                </td>

                                <!-- STOCK -->
                                <td class="py-4 px-6 text-center font-extrabold text-base <?= ($producto['stock_actual'] <= $producto['stock_minimo']) ? 'text-red-600' : 'text-noir' ?>">
                                    <?= $producto['stock_actual'] ?>
                                </td>

                                <!-- P. COMPRA -->
                                <td class="py-4 px-6 text-right text-zinc-500 font-semibold text-sm">
                                    $<?= number_format($precio_compra, 2) ?>
                                </td>

                                <!-- P. VENTA -->
                                <td class="py-4 px-6 text-right font-extrabold text-noir text-base">
                                    $<?= number_format($producto['precio_venta'], 2) ?>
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
                <div class="relative w-32 h-32 rounded-2xl overflow-hidden bg-rose-50 border-2 border-rose-200/80 shadow-md">
                    <img id="view_imagen" src="https://via.placeholder.com/400" class="w-full h-full object-cover">
                </div>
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
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Nombre</label>
                        <div id="view_nombre" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 text-xs font-bold text-noir"></div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">SKU</label>
                        <div id="view_sku" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 text-xs font-bold text-rose-700"></div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Precio de Venta</label>
                        <div id="view_precio" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 text-xs font-bold text-noir"></div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Categoría / Familia</label>
                        <div id="view_categoria" class="mt-1 bg-rose-50/40 border border-rose-100 rounded-xl px-3.5 py-2 text-xs font-bold text-noir"></div>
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
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">SKU</label>
                        <input id="add_sku" type="text" placeholder="Ej: DIOR-SAU-01" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Precio de Venta (USD)</label>
                        <input id="add_precio" type="number" step="0.01" placeholder="0.00" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Categoría / Familia</label>
                        <?php if ($resultado_categorias) $resultado_categorias->data_seek(0); ?>
                        <select id="add_categoria" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                            <option value="">Seleccione categoría</option>
                            <?php while ($cat = $resultado_categorias->fetch_assoc()): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Proveedor</label>
                        <?php if ($resultado_proveedores) $resultado_proveedores->data_seek(0); ?>
                        <select id="add_proveedor" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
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
                <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">SKU de la Variante</label>
                <input id="sub_var_sku" type="text" placeholder="Ej: DIOR-SAU-100M" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-semibold text-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-400">
            </div>

            <div>
                <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Precio de Venta ($)</label>
                <input id="sub_var_pventa" type="number" step="0.01" placeholder="0.00" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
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
                        <label class="text-[10px] font-bold text-rose-800 uppercase tracking-wider">Precio de Venta (USD)</label>
                        <input id="edit_precio" type="number" step="0.01" class="mt-1 w-full px-3.5 py-2 rounded-xl bg-rose-50/40 border border-rose-100 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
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
                <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">SKU de la Variante</label>
                <input id="edit_sub_var_sku" type="text" placeholder="Ej: SKU-VAR-01" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-semibold text-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-400">
            </div>

            <div>
                <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Precio de Venta ($)</label>
                <input id="edit_sub_var_pventa" type="number" step="0.01" placeholder="0.00" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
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

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="../../assets/js/producto.js"></script>
<script>
    function abrirModalVerDesdeFila(fila) {
        if (typeof abrirModalVer === 'function') {
            abrirModalVer(fila);
        }
    }

    $(document).ready(function() {
        $('#buscador').on('keyup', function() {
            var valor = $(this).val().toLowerCase();
            $('#cuerpo-inventario tr').filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(valor) > -1);
            });
        });
    });



    function actualizarFiltrosInventario() {
        let categoria = document.getElementById('filtro-inventario-categoria').value;
        let estado = document.getElementById('filtro-inventario-estado').value;
        window.location.href = `inventario.php?categoria=${encodeURIComponent(categoria)}&estado=${encodeURIComponent(estado)}`;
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

        // Limpiar botones desplegables de variantes y quitar la columna "Acciones" (última columna)
        $(tablaClon).find('.btn-toggle-variantes').remove();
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
</script>

<?php include 'includes/footer.php'; ?>