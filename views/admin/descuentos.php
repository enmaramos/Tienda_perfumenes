<?php
include 'includes/auth.php';
include 'includes/head.php';

// Menú lateral: solo activa PROMOCIONES
$pagina_actual = 'promociones';
$menu_activo = 'promociones';
include 'includes/menu.php';

include '../../config/conexion.php';

// Zona horaria local
date_default_timezone_set('America/Managua');

// CONFIGURACIÓN DE MONEDA GLOBAL
$moneda = '$';

// Helper robusto para resolver URLs de imágenes de productos (sin forzar logos falsos)
function resolverUrlImagen($url) {
    if (empty($url)) {
        return '';
    }
    if (preg_match('/^https?:\/\//i', $url) || strpos($url, 'data:') === 0) {
        return $url;
    }
    $limpio = preg_replace('/^(\.\.\/)+/', '', trim($url));
    $limpio = ltrim($limpio, '/');
    if (strpos($limpio, 'Tienda_perfumenes/') === 0) {
        $limpio = substr($limpio, strlen('Tienda_perfumenes/'));
    }
    if (strpos($limpio, 'uploads/') !== 0 && strpos($limpio, 'assets/') !== 0) {
        $limpio = 'uploads/productos/' . $limpio;
    }
    $partes = explode('/', $limpio);
    $partesEncoded = array_map('rawurlencode', $partes);
    return BASE_PATH . '/' . implode('/', $partesEncoded);
}

// Consultar todas las promociones registradas con soporte para variantes
$sql_descuentos = "SELECT pr.*, 
                          p.id AS producto_id, 
                          p.nombre AS prod_nombre, 
                          p.sku AS prod_sku, 
                          p.precio_venta AS prod_precio_venta, 
                          p.imagen_url AS prod_imagen_url, 
                          c.nombre AS categoria_nombre,
                          pp.variante_id,
                          vp.nombre_variante,
                          vp.sku_variante,
                          vp.precio_venta AS variante_precio_venta,
                          vp.imagen_url AS variante_imagen_url
                   FROM promociones pr
                   INNER JOIN producto_promocion pp ON pr.id = pp.promocion_id
                   INNER JOIN productos p ON pp.producto_id = p.id
                   LEFT JOIN variantes_producto vp ON pp.variante_id = vp.id
                   LEFT JOIN categorias c ON p.categoria_id = c.id
                   WHERE p.activo = 1
                   ORDER BY pr.activo DESC, pr.id DESC";
$res_descuentos = $conn->query($sql_descuentos);
$lista_descuentos = [];
$total_activos = 0;
$total_pausados = 0;
$total_expirados = 0;
$productos_con_promo_activa = [];
$variantes_con_promo_activa = [];
$mapa_promociones_js = [];

if ($res_descuentos) {
    while ($row = $res_descuentos->fetch_assoc()) {
        $es_exp = (!empty($row['fecha_fin']) && strtotime($row['fecha_fin']) < time());
        $esta_realmente_activo = ($row['activo'] == 1 && !$es_exp);
        $esta_pausado = ($row['activo'] == 0 && !$es_exp);
        
        $row['es_expirado'] = $es_exp;
        $row['esta_activo'] = $esta_realmente_activo;
        $row['esta_pausado'] = $esta_pausado;
        
        if ($esta_realmente_activo) {
            $row['estado_clave'] = 'activas';
            $total_activos++;
            if (empty($row['variante_id'])) {
                $productos_con_promo_activa[] = intval($row['producto_id']);
            } else {
                $variantes_con_promo_activa[] = intval($row['variante_id']);
            }
        } elseif ($es_exp) {
            $row['estado_clave'] = 'expiradas';
            $total_expirados++;
        } else {
            $row['estado_clave'] = 'pausadas';
            $total_pausados++;
        }
        
        $lista_descuentos[] = $row;
        $mapa_promociones_js[$row['id']] = $row;
    }
}
$total_todos = count($lista_descuentos);

// Productos disponibles de cualquier categoría para aplicar descuento
$sql_prods = "SELECT p.id, p.nombre, p.sku, p.precio_venta, p.imagen_url, p.stock_actual, c.nombre AS categoria_nombre 
              FROM productos p 
              LEFT JOIN categorias c ON p.categoria_id = c.id 
              WHERE p.activo = 1
              ORDER BY p.nombre ASC";
$res_prods = $conn->query($sql_prods);
$productos_disponibles = [];
if ($res_prods) {
    while ($p = $res_prods->fetch_assoc()) {
        $productos_disponibles[] = $p;
    }
}

$promosRegaliaCountBadge = 0;
$resPRCnt = $conn->query("SELECT COUNT(*) AS c FROM promociones_regalias WHERE activo = 1 AND (fecha_fin IS NULL OR fecha_fin >= CURDATE())");
if ($resPRCnt) {
    $promosRegaliaCountBadge = intval($resPRCnt->fetch_assoc()['c'] ?? 0);
}

// Consultar todas las variantes activas agrupadas por producto_id (incluyendo stock_actual)
$sql_variantes = "SELECT id, producto_id, nombre_variante, sku_variante, precio_venta, stock_actual, imagen_url 
                  FROM variantes_producto 
                  WHERE activo = 1 
                  ORDER BY precio_venta ASC";
$res_variantes = $conn->query($sql_variantes);
$variantes_por_producto = [];
if ($res_variantes) {
    while ($v = $res_variantes->fetch_assoc()) {
        $variantes_por_producto[$v['producto_id']][] = $v;
    }
}
?>

<main class="pt-24 pb-28 px-4 sm:px-6 md:px-8 w-full transition-all">

    <!-- 2. VISTA UNIFICADA: PROMOCIONES Y REGALÍAS -->
    <div id="vista-promociones" class="space-y-5">

        <!-- BARRA UNIFICADA DE 3 PESTAÑAS (DESCUENTOS + PROMOS REGALÍA + HISTORIAL REGALÍAS) -->
        <div class="frosted-card p-3 rounded-2xl shadow-sm flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
            <div class="inline-flex flex-wrap p-1 rounded-xl bg-rose-50 border border-rose-200 gap-1">
                <a href="descuentos.php" class="px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 bg-rose-600 text-white shadow-xs">
                    <i class="ph-bold ph-tag-chevron"></i>
                    <span>Descuentos y Ofertas</span>
                    <?php if ($total_activos > 0): ?>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-white/25 text-white font-black"><?= $total_activos ?></span>
                    <?php endif; ?>
                </a>
                <a href="regalias.php?tab=promos" class="px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 text-rose-800 hover:bg-white">
                    <i class="ph-bold ph-gift"></i>
                    <span>Promos con Regalía</span>
                    <?php if ($promosRegaliaCountBadge > 0): ?>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-rose-200/80 text-rose-900 font-black"><?= $promosRegaliaCountBadge ?></span>
                    <?php endif; ?>
                </a>
                <a href="regalias.php?tab=historial" class="px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 text-rose-800 hover:bg-white">
                    <i class="ph-bold ph-clock-counter-clockwise"></i>
                    <span>Historial de Regalías</span>
                </a>
            </div>
            <span class="text-[11px] text-zinc-500 font-medium hidden lg:inline">
                Rebajas de precio (% / C$) visibles en POS y tienda web
            </span>
        </div>
        
        <!-- BARRA SUPERIOR DE BÚSQUEDA, FILTROS Y ACCIONES -->
        <div class="flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-3 frosted-card p-4 rounded-2xl shadow-sm">
            
            <!-- Grupo de Filtros Izquierdo -->
            <div class="flex flex-wrap items-center gap-2.5 flex-1">
                <!-- Buscador por texto -->
                <div class="relative w-full sm:w-64">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-rose-400 text-base pointer-events-none">search</span>
                    <input type="text" id="filtro-promociones" onkeyup="filtrarTablaPromociones(true)" placeholder="Buscar promoción o perfume..." class="w-full pl-9 pr-3 py-2 bg-white border border-rose-200 rounded-xl text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 shadow-2xs">
                </div>

                <!-- Filtrar por Perfume Aplicable -->
                <div class="w-full sm:w-auto">
                    <select id="filtro-producto-select" onchange="filtrarTablaPromociones(true)" class="w-full sm:w-56 bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 font-medium cursor-pointer shadow-2xs">
                        <option value="">Todos los perfumes</option>
                        <?php foreach ($productos_disponibles as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Filtrar por Fecha Única -->
                <div class="flex items-center gap-2 bg-white border border-rose-200 px-3 py-2 rounded-xl text-xs text-noir shadow-2xs w-full sm:w-auto">
                    <i class="ph-bold ph-calendar text-rose-500 text-sm"></i>
                    <span class="text-xs font-semibold text-zinc-600 whitespace-nowrap">Filtrar por fecha:</span>
                    <input type="date" id="filtro-fecha" onchange="filtrarTablaPromociones(true)" class="bg-transparent text-xs text-noir focus:outline-none font-medium cursor-pointer">
                    <button type="button" id="btn-limpiar-fecha" onclick="limpiarFiltroFecha()" class="text-rose-400 hover:text-rose-700 text-xs font-bold hidden" title="Limpiar fecha">✕</button>
                </div>

                <!-- Filtrar por Estado -->
                <div class="w-full sm:w-auto">
                    <select id="filtro-estado-select" onchange="filtrarTablaPromociones(true)" class="w-full sm:w-36 bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 font-medium cursor-pointer shadow-2xs">
                        <option value="todos">Estado: Todos</option>
                        <option value="activas">Activas (<?= $total_activos ?>)</option>
                        <option value="pausadas">Pausadas (<?= $total_pausados ?>)</option>
                        <option value="expiradas">Expiradas (<?= $total_expirados ?>)</option>
                    </select>
                </div>

                <!-- Selector de filas por página (5, 10, 50, 100, todos) -->
                <div class="flex items-center gap-2 bg-white border border-rose-200 px-3 py-1.5 rounded-xl text-xs font-bold text-zinc-700 w-full sm:w-auto shrink-0 justify-between sm:justify-start shadow-2xs">
                    <span class="text-xs text-rose-800">Mostrar:</span>
                    <select id="filtro-mostrar-por-pagina" onchange="cambiarMostrarPorPagina()" class="bg-rose-50/50 border border-rose-200 rounded-lg px-2 py-1 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer font-bold">
                        <option value="5">5</option>
                        <option value="10" selected>10</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="todos">Todos</option>
                    </select>
                    <span class="text-zinc-500 hidden sm:inline text-xs font-normal">x pág.</span>
                </div>
            </div>

            <!-- Botones a la derecha: Exportar + Crear Nueva Promoción -->
            <div class="flex items-center gap-2 justify-end shrink-0 pt-2 xl:pt-0">
                <button type="button" onclick="abrirModalExportar()" class="px-4 py-2.5 rounded-xl bg-white border border-rose-200 text-xs font-bold text-rose-700 hover:bg-rose-50 flex items-center gap-2 shadow-xs transition-all cursor-pointer">
                    <i class="ph-bold ph-file-xls text-base text-rose-600"></i> Exportar
                </button>
                <?php if ($es_admin): ?>
                <button type="button" onclick="abrirModalDescuento()" class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs flex items-center gap-2 shadow-md shadow-rose-400/30 transition-all cursor-pointer">
                    <i class="ph-bold ph-plus"></i> Crear Nueva Promoción
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- TABLA DE PROMOCIONES -->
        <div class="frosted-card rounded-2xl overflow-hidden shadow-sm border border-rose-200/80">
            <div class="overflow-x-auto">
                <table id="tabla-promociones" class="w-full text-left text-xs">
                    <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-[11px] border-b border-rose-200">
                        <tr>
                            <th class="py-3.5 px-4">ID Promo</th>
                            <th class="py-3.5 px-4 text-center">Imagen</th>
                            <th class="py-3.5 px-4">Nombre de la Oferta</th>
                            <th class="py-3.5 px-4">Perfume Aplicable</th>
                            <th class="py-3.5 px-4">Descuento</th>
                            <th class="py-3.5 px-4">Desde / Hasta</th>
                            <th class="py-3.5 px-4 text-center">Estado</th>
                            <th class="py-3.5 px-4 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpo-promociones" class="divide-y divide-rose-100 text-noir">
                        <?php if (!empty($lista_descuentos)): ?>
                            <?php foreach ($lista_descuentos as $item):
                                $tiene_var = !empty($item['variante_id']) && !empty($item['nombre_variante']);
                                $precio_base = floatval($tiene_var ? ($item['variante_precio_venta'] ?: $item['prod_precio_venta']) : $item['prod_precio_venta']);
                                $val_desc = floatval($item['valor_descuento']);
                                $tipo = $item['tipo_promocion'];

                                if ($tipo === 'PORCENTAJE') {
                                    $precio_final = $precio_base - ($precio_base * ($val_desc / 100));
                                    $badge_texto = '-' . intval($val_desc) . '%';
                                } else {
                                    $precio_final = max(0, $precio_base - $val_desc);
                                    $badge_texto = '-' . $moneda . number_format($val_desc, 2);
                                }

                                $img_raw = ($tiene_var && !empty($item['variante_imagen_url'])) ? $item['variante_imagen_url'] : $item['prod_imagen_url'];
                                $img_prod = resolverUrlImagen($img_raw);
                                
                                $sku_mostrar = $tiene_var ? ($item['sku_variante'] ?: $item['prod_sku']) : $item['prod_sku'];
                                $nombre_mostrar = $tiene_var ? ($item['prod_nombre'] . ' (' . $item['nombre_variante'] . ')') : $item['prod_nombre'];

                                $fecha_inicio_fmt = !empty($item['fecha_inicio']) ? date('d/m/Y', strtotime($item['fecha_inicio'])) : 'Inmediato';
                                $fecha_fin_fmt = !empty($item['fecha_fin']) ? date('d/m/Y', strtotime($item['fecha_fin'])) : 'Sin límite';

                                $esta_activo = $item['esta_activo'];
                                $es_expirado = $item['es_expirado'];
                                $estado_clave = $item['estado_clave'];

                                $search_str = strtolower($item['id'] . ' ' . $item['nombre'] . ' ' . $nombre_mostrar . ' ' . $sku_mostrar . ' ' . ($item['categoria_nombre'] ?? ''));
                                $f_ini_raw = !empty($item['fecha_inicio']) ? date('Y-m-d', strtotime($item['fecha_inicio'])) : '';
                                $f_fin_raw = !empty($item['fecha_fin']) ? date('Y-m-d', strtotime($item['fecha_fin'])) : '';
                            ?>
                                <tr class="fila-promocion hover:bg-rose-50/40 transition-colors"
                                    data-id="<?= $item['id'] ?>"
                                    data-producto-id="<?= $item['producto_id'] ?>"
                                    data-variante-id="<?= $item['variante_id'] ?? '' ?>"
                                    data-estado="<?= $estado_clave ?>"
                                    data-fecha-inicio="<?= $f_ini_raw ?>"
                                    data-fecha-fin="<?= $f_fin_raw ?>"
                                    data-search="<?= htmlspecialchars($search_str) ?>">

                                    <!-- ID PROMO -->
                                    <td class="py-3 px-4 font-mono font-bold text-rose-700 whitespace-nowrap">
                                        <span class="bg-rose-50 border border-rose-200 px-2 py-1 rounded-lg text-[11px]">
                                            #PR-<?= str_pad($item['id'], 3, '0', STR_PAD_LEFT) ?>
                                        </span>
                                    </td>

                                    <!-- IMAGEN DEL PRODUCTO EN OFERTA -->
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <div class="w-12 h-12 mx-auto rounded-xl bg-white border border-rose-200 overflow-hidden flex items-center justify-center shadow-2xs p-0.5">
                                            <?php if (!empty($img_prod)): ?>
                                                <img src="<?= $img_prod ?>" alt="<?= htmlspecialchars($nombre_mostrar) ?>" 
                                                     class="w-full h-full object-cover rounded-lg"
                                                     onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                                <div class="hidden flex items-center justify-center text-zinc-300 w-full h-full">
                                                    <i class="ph-bold ph-drop text-lg"></i>
                                                </div>
                                            <?php else: ?>
                                                <div class="flex items-center justify-center text-zinc-300 w-full h-full">
                                                    <i class="ph-bold ph-drop text-lg"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- NOMBRE DE LA OFERTA -->
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-noir text-xs leading-tight">
                                            <?= htmlspecialchars($item['nombre'] ?: 'Descuento Especial') ?>
                                        </div>
                                        <div class="text-[10px] text-zinc-400 mt-0.5">
                                            Modalidad: <span class="font-semibold text-zinc-600"><?= $tipo === 'PORCENTAJE' ? 'Porcentaje' : 'Monto Fijo' ?></span>
                                        </div>
                                    </td>

                                    <!-- PERFUME APLICABLE -->
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-noir text-xs leading-tight max-w-[220px] truncate" title="<?= htmlspecialchars($nombre_mostrar) ?>">
                                            <?= htmlspecialchars($nombre_mostrar) ?>
                                        </div>
                                        <div class="text-[10px] text-zinc-400 flex items-center gap-1.5 mt-0.5">
                                            <span class="font-mono">SKU: <?= htmlspecialchars($sku_mostrar) ?></span>
                                            <?php if (!empty($item['categoria_nombre'])): ?>
                                                <span>•</span>
                                                <span class="text-rose-600 font-semibold"><?= htmlspecialchars($item['categoria_nombre']) ?></span>
                                            <?php endif; ?>
                                            <?php if ($tiene_var): ?>
                                                <span>•</span>
                                                <span class="bg-rose-100 text-rose-800 font-bold px-1.5 py-0.2 rounded text-[9px]">Variante</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- DESCUENTO -->
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="flex flex-col gap-0.5">
                                            <div class="flex items-center gap-1.5">
                                                <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-800 font-bold text-xs">
                                                    <?= $badge_texto ?>
                                                </span>
                                                <span class="font-bold text-rose-700 text-xs">
                                                    <?= $moneda ?><?= number_format($precio_final, 2) ?>
                                                </span>
                                            </div>
                                            <span class="text-[10px] text-zinc-400 line-through">
                                                Antes: <?= $moneda ?><?= number_format($precio_base, 2) ?>
                                            </span>
                                        </div>
                                    </td>

                                    <!-- DESDE / HASTA -->
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="text-[11px] font-medium text-zinc-600 flex flex-col gap-0.5">
                                            <div class="flex items-center gap-1">
                                                <i class="ph-bold ph-calendar text-rose-500 text-xs"></i>
                                                <span><?= $fecha_inicio_fmt ?></span>
                                            </div>
                                            <div class="flex items-center gap-1 text-[10px] text-zinc-400">
                                                <span>Hasta: <?= $fecha_fin_fmt ?></span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- ESTADO + SWITCH -->
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <div class="inline-flex flex-col items-center gap-1.5">
                                            <?php if ($esta_activo): ?>
                                                <span id="badge-estado-<?= $item['id'] ?>" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Activa
                                                </span>
                                            <?php elseif ($es_expirado): ?>
                                                <span id="badge-estado-<?= $item['id'] ?>" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-zinc-100 text-zinc-600 border border-zinc-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-zinc-400"></span> Vencida
                                                </span>
                                            <?php else: ?>
                                                <span id="badge-estado-<?= $item['id'] ?>" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Pausada
                                                </span>
                                            <?php endif; ?>

                                            <!-- Toggle Switch Rápido (Solo Administrador) -->
                                            <?php if ($es_admin): ?>
                                            <label class="relative inline-flex items-center cursor-pointer scale-75">
                                                <input type="checkbox" <?= $esta_activo ? 'checked' : ''; ?>
                                                    id="switch-promo-<?= $item['id']; ?>"
                                                    onchange="gestionarSwitchPromo(<?= $item['id']; ?>, this)" class="sr-only peer" />
                                                <div class="w-10 h-5 bg-rose-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-rose-600"></div>
                                            </label>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- ACCIONES (VER, EDITAR) -->
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <!-- Botón Ver Detalle -->
                                            <button type="button" onclick="verDetallePromocion(<?= $item['id'] ?>)"
                                                class="w-8 h-8 rounded-xl bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 flex items-center justify-center transition-all shadow-2xs cursor-pointer"
                                                title="Ver detalle completo">
                                                <i class="ph-bold ph-eye text-sm"></i>
                                            </button>

                                            <?php if ($es_admin): ?>
                                            <!-- Botón Editar -->
                                            <button type="button" onclick="abrirModalEditarPorId(<?= $item['id'] ?>)"
                                                class="w-8 h-8 rounded-xl bg-white border border-rose-200 text-zinc-700 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-all shadow-2xs cursor-pointer"
                                                title="Editar promoción">
                                                <i class="ph-bold ph-pencil-simple text-sm"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Fila vacía para cuando no hay resultados en la búsqueda -->
                        <tr id="fila-sin-resultados" class="<?= !empty($lista_descuentos) ? 'hidden' : '' ?>">
                            <td colspan="8" class="py-12 text-center text-zinc-400">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <i class="ph-bold ph-tag-chevron text-3xl text-rose-300"></i>
                                    <p class="text-xs font-semibold text-zinc-500">No se encontraron promociones que coincidan con los filtros.</p>
                                    <p class="text-[11px] text-zinc-400">Prueba ajustando los criterios de búsqueda o crea una nueva oferta.</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- ======================= BARRA DE PAGINACIÓN INFERIOR ======================= -->
            <div class="px-6 py-4 bg-rose-50/30 border-t border-rose-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="text-xs font-semibold text-zinc-600" id="info-paginacion-promos">
                    Mostrando <span class="font-bold text-zinc-800" id="pag-inicio">1</span> - <span class="font-bold text-zinc-800" id="pag-fin"><?= min(10, $total_todos) ?></span> de <span class="font-bold text-zinc-800" id="pag-total"><?= $total_todos ?></span> registros
                </div>

                <!-- Botones de Paginación (Se muestra si totalPaginas >= 1) -->
                <div class="flex items-center gap-1.5 flex-wrap" id="contenedor-paginacion-promos">
                    <!-- Botones generados dinámicamente con la página activa destacada -->
                </div>
            </div>
        </div>

    </div>
</main>

<!-- ============================================================== -->
<!-- 1. MODAL GESTIÓN DE DESCUENTO (CREAR / EDITAR)                 -->
<!-- ============================================================== -->
<div id="modal-gestion-descuento" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
    <!-- Fondo oscuro con blur (sin cierre accidental) -->
    <div class="absolute inset-0 bg-black/55 backdrop-blur-sm pointer-events-none"></div>

    <div class="relative w-full max-w-xl md:max-w-4xl bg-white rounded-3xl shadow-2xl border border-rose-200 z-10 text-left overflow-hidden transition-all duration-300 max-h-[92vh] flex flex-col">

        <!-- Encabezado con imagen -->
        <div class="relative h-28 md:h-32 w-full overflow-hidden bg-rose-900 flex items-end px-6 sm:px-8 pb-3 flex-shrink-0">
            <img src="https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?q=80&w=1400&auto=format&fit=crop"
                alt="Fondo Perfumería"
                class="absolute inset-0 w-full h-full object-cover object-center opacity-40 select-none pointer-events-none">

            <div class="absolute inset-0 bg-gradient-to-r from-rose-950 via-rose-900/80 to-transparent"></div>

            <!-- Botón X exclusivo para cerrar -->
            <button onclick="cerrarModalDescuento()" type="button"
                class="absolute top-4 right-4 z-20 w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 backdrop-blur-md flex items-center justify-center text-white transition-all shadow-sm cursor-pointer"
                title="Cerrar ventana">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>

            <div class="relative z-10">
                <div class="flex items-center gap-2 mb-1">
                    <h3 id="modal-titulo" class="text-xl sm:text-2xl font-bold font-serif text-white tracking-tight drop-shadow-sm">Nueva Promoción</h3>
                    <span class="bg-white/20 border border-white/30 text-rose-100 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider flex items-center gap-1 shadow-sm backdrop-blur-sm">
                        <i class="ph-bold ph-tag text-xs"></i>
                        <span>#PROMO-DESCUENTO</span>
                    </span>
                </div>
                <p class="text-xs text-rose-100/90 font-medium drop-shadow-sm">
                    Aplica rebajas directas por temporada o crea promociones especiales en tus fragancias.
                </p>
            </div>
        </div>

        <form id="form-descuento" onsubmit="guardarDescuento(event)" class="px-6 sm:px-8 pb-6 sm:pb-8 pt-4 overflow-y-auto flex-1 hide-scrollbar">
            <input type="hidden" id="form-promo-id" value="">

            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                
                <!-- Columna Izquierda: Fragancia Seleccionada + SELECT DE VARIANTES -->
                <div class="md:col-span-4 bg-rose-50/50 p-4 rounded-2xl border border-rose-200 flex flex-col justify-between min-h-[340px] shadow-sm">
                    <div class="w-full flex flex-col items-center text-center">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-rose-700 block mb-1">Fragancia Seleccionada</span>
                        
                        <!-- Caja de imagen con soporte limpio para productos sin foto -->
                        <div id="prev-img-contenedor" class="w-32 h-32 bg-white rounded-2xl p-2 border border-rose-200 flex items-center justify-center shadow-inner my-2 overflow-hidden">
                            <img id="prev-img-frasco" src="" alt="Frasco" class="max-h-full max-w-full object-contain drop-shadow-md hidden"
                                 onerror="mostrarSinImagenPreview()">
                            <div id="prev-sin-img" class="flex flex-col items-center justify-center text-zinc-300">
                                <i class="ph-bold ph-drop text-3xl"></i>
                                <span class="text-[9px] font-semibold text-zinc-400 mt-1">Sin imagen</span>
                            </div>
                        </div>

                        <div class="w-full">
                            <h5 id="prev-nombre-frasco" class="text-xs font-semibold text-noir truncate">Elige un perfume</h5>
                            <p id="prev-sku-frasco" class="text-[10px] text-zinc-400 uppercase tracking-wider mt-0.5">SKU: ---</p>
                        </div>
                    </div>

                    <!-- SELECT DE VARIANTES / PRESENTACIONES -->
                    <div class="w-full mt-3 pt-3 border-t border-rose-200 text-left">
                        <label class="text-[10px] uppercase font-bold text-rose-800 flex items-center gap-1 mb-1">
                            <i class="ph-bold ph-stack text-xs text-rose-600"></i> Seleccionar Presentación
                        </label>
                        <select id="form-variante-id" onchange="actualizarSeleccionVariante()"
                            class="w-full bg-white border border-rose-200 rounded-xl px-2.5 py-1.5 text-xs text-noir outline-none focus:ring-1 focus:ring-rose-400 font-medium cursor-pointer shadow-2xs">
                            <option value="">Presentación Principal</option>
                        </select>
                        <div class="mt-2.5 pt-2 border-t border-rose-100 flex justify-between items-center text-[11px]">
                            <span class="text-zinc-500 font-medium">Precio Regular:</span>
                            <span id="prev-tag-precio" class="font-bold text-rose-700"><?= $moneda ?>0.00</span>
                        </div>
                    </div>
                </div>

                <!-- Columna Derecha: Campos del Formulario -->
                <div class="md:col-span-8 space-y-3.5">
                    
                    <!-- SELECT INTELIGENTE CON BUSCADOR E IMÁGENES -->
                    <div id="campo-producto-contenedor" class="relative">
                        <label class="text-[11px] uppercase font-bold text-zinc-600 block mb-1">Perfume a Rebajar</label>
                        
                        <!-- Input oculto para guardarDescuento() -->
                        <input type="hidden" id="form-producto-id" value="">

                        <!-- Trigger del Select Personalizado -->
                        <div id="custom-select-trigger" onclick="toggleDropdownPerfumes()" 
                            class="w-full bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs text-noir flex items-center justify-between cursor-pointer shadow-2xs hover:border-rose-400 transition-colors">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div id="custom-select-box-img" class="w-8 h-8 rounded-lg bg-zinc-50 border border-zinc-200 overflow-hidden flex items-center justify-center shrink-0">
                                    <div class="text-zinc-300"><i class="ph-bold ph-drop text-sm"></i></div>
                                </div>
                                <div id="custom-select-texto" class="truncate min-w-0">
                                    <span class="font-medium text-zinc-400">Selecciona una fragancia...</span>
                                </div>
                            </div>
                            <i id="custom-select-caret" class="ph-bold ph-caret-down text-rose-500 text-sm shrink-0 transition-transform"></i>
                        </div>

                        <!-- Menú Desplegable con Buscador Integrado -->
                        <div id="custom-select-dropdown" class="hidden absolute top-full left-0 right-0 mt-1 bg-white border border-rose-200 rounded-2xl shadow-2xl z-50 overflow-hidden">
                            <!-- Buscador dentro del dropdown -->
                            <div class="p-2 border-b border-rose-100 bg-rose-50/50">
                                <div class="relative">
                                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-rose-400 text-xs pointer-events-none"></i>
                                    <input type="text" id="custom-select-search" oninput="filtrarListaPerfumesSelect()" placeholder="Escribe para buscar perfume por nombre o SKU..." 
                                        class="w-full pl-8 pr-3 py-1.5 bg-white border border-rose-200 rounded-lg text-xs text-noir focus:outline-none focus:ring-1 focus:ring-rose-400">
                                </div>
                            </div>

                            <!-- Lista scrollable de perfumes y variantes con stock disponible -->
                            <div id="custom-select-options" class="max-h-60 overflow-y-auto divide-y divide-rose-50 p-1">
                                <?php foreach ($productos_disponibles as $p):
                                    $stock_base = intval($p['stock_actual'] ?? 0);
                                    $tiene_promo = in_array(intval($p['id']), $productos_con_promo_activa);
                                    $img_item = resolverUrlImagen($p['imagen_url']);
                                    $search_item = strtolower($p['nombre'] . ' ' . $p['sku'] . ' ' . ($p['categoria_nombre'] ?? ''));
                                ?>
                                    <?php if ($stock_base > 0): ?>
                                    <div class="custom-select-item flex items-center justify-between p-2 rounded-xl transition-colors <?= $tiene_promo ? 'opacity-50 cursor-not-allowed bg-zinc-50/70' : 'cursor-pointer hover:bg-rose-50/80' ?>"
                                        data-id="<?= $p['id'] ?>"
                                        data-nombre="<?= htmlspecialchars($p['nombre']) ?>"
                                        data-sku="<?= htmlspecialchars($p['sku']) ?>"
                                        data-precio="<?= $p['precio_venta'] ?>"
                                        data-stock-base="<?= $stock_base ?>"
                                        data-img="<?= $img_item ?>"
                                        data-search="<?= htmlspecialchars($search_item) ?>"
                                        data-en-promo="<?= $tiene_promo ? '1' : '0' ?>"
                                        onclick="<?= $tiene_promo ? '' : 'seleccionarPerfumeCustom(this)' ?>">
                                        
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <?php if (!empty($img_item)): ?>
                                                <div class="w-9 h-9 rounded-lg bg-white border border-rose-200 overflow-hidden flex items-center justify-center shrink-0">
                                                    <img src="<?= $img_item ?>" alt="<?= htmlspecialchars($p['nombre']) ?>" class="w-full h-full object-cover" onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                                    <div class="hidden w-full h-full flex items-center justify-center text-zinc-300 bg-zinc-50">
                                                        <i class="ph-bold ph-drop text-sm"></i>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="w-9 h-9 rounded-lg bg-zinc-50 border border-zinc-200 flex items-center justify-center text-zinc-300 shrink-0">
                                                    <i class="ph-bold ph-drop text-sm"></i>
                                                </div>
                                            <?php endif; ?>

                                            <div class="min-w-0">
                                                <div class="font-bold text-noir text-xs truncate max-w-[240px]"><?= htmlspecialchars($p['nombre']) ?></div>
                                                <div class="text-[10px] text-zinc-400 flex items-center gap-1.5 flex-wrap">
                                                    <span class="font-mono">SKU: <?= htmlspecialchars($p['sku']) ?></span>
                                                    <span>•</span>
                                                    <span class="text-emerald-700 font-bold">Stock: <?= $stock_base ?></span>
                                                    <?php if (!empty($p['categoria_nombre'])): ?>
                                                        <span>•</span>
                                                        <span class="text-rose-600 font-medium"><?= htmlspecialchars($p['categoria_nombre']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="text-right shrink-0 ml-2">
                                            <span class="font-extrabold text-rose-700 text-xs block"><?= $moneda ?><?= number_format($p['precio_venta'], 2) ?></span>
                                            <?php if ($tiene_promo): ?>
                                                <span class="text-[9px] font-bold text-amber-700 bg-amber-100 px-1.5 py-0.2 rounded">En Promo</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <?php if (!empty($variantes_por_producto[$p['id']])): ?>
                                        <?php foreach ($variantes_por_producto[$p['id']] as $vItem):
                                            $stock_var = intval($vItem['stock_actual'] ?? 0);
                                            if ($stock_var <= 0) continue;
                                            $var_en_promo = in_array(intval($vItem['id']), $variantes_con_promo_activa);
                                            $img_var = !empty($vItem['imagen_url']) ? resolverUrlImagen($vItem['imagen_url']) : $img_item;
                                            $sku_var = !empty($vItem['sku_variante']) ? $vItem['sku_variante'] : $p['sku'];
                                            $search_var = strtolower($vItem['nombre_variante'] . ' ' . $p['nombre'] . ' ' . $sku_var . ' ' . ($p['categoria_nombre'] ?? ''));
                                        ?>
                                            <div class="custom-select-item flex items-center justify-between p-2 <?= $stock_base > 0 ? 'pl-4' : '' ?> rounded-xl transition-colors <?= $var_en_promo ? 'opacity-50 cursor-not-allowed bg-zinc-50/70' : 'cursor-pointer hover:bg-purple-50/70' ?>"
                                                data-id="<?= $p['id'] ?>"
                                                data-variante-id="<?= $vItem['id'] ?>"
                                                data-nombre="<?= htmlspecialchars($p['nombre']) ?>"
                                                data-sku="<?= htmlspecialchars($p['sku']) ?>"
                                                data-precio="<?= $p['precio_venta'] ?>"
                                                data-stock-base="<?= $stock_base ?>"
                                                data-img="<?= $img_item ?>"
                                                data-search="<?= htmlspecialchars($search_var) ?>"
                                                data-en-promo="<?= $var_en_promo ? '1' : '0' ?>"
                                                onclick="<?= $var_en_promo ? '' : 'seleccionarPerfumeCustom(this)' ?>">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <?php if (!empty($img_var)): ?>
                                                        <div class="w-9 h-9 rounded-lg bg-white border border-purple-200 overflow-hidden flex items-center justify-center shrink-0">
                                                            <img src="<?= $img_var ?>" alt="<?= htmlspecialchars($vItem['nombre_variante']) ?>" class="w-full h-full object-cover" onerror="this.style.display='none';">
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="w-9 h-9 rounded-lg bg-purple-50 border border-purple-200 flex items-center justify-center text-purple-300 shrink-0">
                                                            <i class="ph-bold ph-stack text-sm"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="min-w-0">
                                                        <div class="flex items-center gap-1.5">
                                                            <span class="font-bold text-noir text-xs truncate max-w-[200px]"><?= htmlspecialchars($vItem['nombre_variante']) ?></span>
                                                            <span class="px-1.5 py-0.2 rounded bg-purple-100 text-purple-800 text-[9px] font-bold uppercase shrink-0">Variante</span>
                                                        </div>
                                                        <div class="text-[10px] text-zinc-400 flex items-center gap-1.5 truncate">
                                                            <span class="text-zinc-500"><?= htmlspecialchars($p['nombre']) ?></span>
                                                            <span>•</span>
                                                            <span class="text-emerald-700 font-bold">Stock: <?= $stock_var ?></span>
                                                            <span>•</span>
                                                            <span class="font-mono">SKU: <?= htmlspecialchars($sku_var) ?></span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="text-right shrink-0 ml-2">
                                                    <span class="font-extrabold text-purple-700 text-xs block"><?= $moneda ?><?= number_format($vItem['precio_venta'], 2) ?></span>
                                                    <?php if ($var_en_promo): ?>
                                                        <span class="text-[9px] font-bold text-amber-700 bg-amber-100 px-1.5 py-0.2 rounded">En Promo</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <div id="custom-select-empty" class="hidden p-4 text-center text-xs text-zinc-400">
                                    No se encontraron perfumes con stock disponibles.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="text-[11px] uppercase font-bold text-zinc-600 block mb-1">Motivo o Campaña</label>
                        <input type="text" id="form-promo-nombre" required
                            class="w-full bg-white border border-rose-200 rounded-xl px-4 py-2 text-xs text-noir outline-none focus:ring-2 focus:ring-rose-400 shadow-2xs"
                            placeholder="Ej: Día de las Madres, Especial Navideño, Oferta Especial..." />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="text-[11px] uppercase font-bold text-zinc-600 block mb-1">Modalidad</label>
                            <select id="form-tipo-descuento" onchange="actualizarCalculoEnVivo()"
                                class="w-full bg-white border border-rose-200 rounded-xl px-4 py-2 text-xs text-noir outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer shadow-2xs">
                                <option value="PORCENTAJE">Porcentaje (%)</option>
                                <option value="MONTO_FIJO">Monto en Dinero (<?= $moneda ?>)</option>
                            </select>
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-[11px] uppercase font-bold text-zinc-600">Valor</label>
                                <div class="flex items-center gap-1">
                                    <button type="button" onclick="aplicarAtajo(10)" class="px-1.5 py-0.5 rounded bg-rose-100 hover:bg-rose-600 hover:text-white text-[9px] font-bold text-rose-800 transition-colors">-10%</button>
                                    <button type="button" onclick="aplicarAtajo(15)" class="px-1.5 py-0.5 rounded bg-rose-100 hover:bg-rose-600 hover:text-white text-[9px] font-bold text-rose-800 transition-colors">-15%</button>
                                    <button type="button" onclick="aplicarAtajo(20)" class="px-1.5 py-0.5 rounded bg-rose-100 hover:bg-rose-600 hover:text-white text-[9px] font-bold text-rose-800 transition-colors">-20%</button>
                                    <button type="button" onclick="aplicarAtajo(30)" class="px-1.5 py-0.5 rounded bg-rose-100 hover:bg-rose-600 hover:text-white text-[9px] font-bold text-rose-800 transition-colors">-30%</button>
                                </div>
                            </div>
                            <input type="number" step="0.01" min="0.01" id="form-valor-descuento" required oninput="actualizarCalculoEnVivo()"
                                class="w-full bg-white border border-rose-200 rounded-xl px-4 py-2 text-xs text-noir outline-none focus:ring-2 focus:ring-rose-400 font-semibold shadow-2xs"
                                placeholder="Ej: 15" />
                        </div>
                    </div>

                    <!-- Cuadro resumen de precios calculados -->
                    <div class="p-3 bg-rose-50/70 rounded-2xl border border-rose-200 grid grid-cols-3 gap-2 text-center items-center shadow-2xs">
                        <div>
                            <span class="text-zinc-400 block text-[9px] uppercase font-bold tracking-wider">Precio Normal</span>
                            <span id="prev-precio-original" class="font-bold text-zinc-600 text-sm mt-0.5 block"><?= $moneda ?>0.00</span>
                        </div>
                        <div class="border-x border-rose-200">
                            <span class="text-emerald-700 block text-[9px] uppercase font-bold tracking-wider">Ahorro Cliente</span>
                            <span id="prev-ahorro" class="font-bold text-emerald-700 text-sm mt-0.5 block"><?= $moneda ?>0.00</span>
                        </div>
                        <div>
                            <span class="text-rose-700 block text-[9px] uppercase font-bold tracking-wider">Nuevo Precio</span>
                            <span id="prev-precio-final" class="font-bold text-rose-700 text-base mt-0.5 block"><?= $moneda ?>0.00</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="text-[11px] uppercase font-bold text-zinc-600 block mb-1">Fecha de Inicio</label>
                            <input type="date" id="form-fecha-inicio" required
                                class="w-full bg-white border border-rose-200 rounded-xl px-4 py-2 text-xs text-noir outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer shadow-2xs" />
                        </div>
                        <div>
                            <label class="text-[11px] uppercase font-bold text-zinc-600 block mb-1">Vencimiento (Opcional)</label>
                            <input type="date" id="form-fecha-fin"
                                class="w-full bg-white border border-rose-200 rounded-xl px-4 py-2 text-xs text-noir outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer shadow-2xs" />
                        </div>
                    </div>

                    <!-- Botón Cancelar exclusivo para cerrar -->
                    <div class="pt-2 flex gap-3">
                        <button onclick="cerrarModalDescuento()" type="button"
                            class="w-1/2 py-2.5 rounded-xl bg-zinc-100 text-zinc-700 hover:bg-zinc-200 transition-colors font-semibold text-xs cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="w-1/2 py-2.5 rounded-xl bg-rose-600 text-white hover:bg-rose-500 transition-colors font-semibold text-xs shadow-md shadow-rose-400/30 cursor-pointer">
                            Guardar Descuento
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================== -->
<!-- 2. MODAL EXPORTAR PROMOCIONES (MISMO DISEÑO MAISON ROSE)        -->
<!-- ============================================================== -->
<div id="modal-exportar-promociones" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
    <!-- Fondo oscuro con blur (sin cierre accidental) -->
    <div class="absolute inset-0 bg-black/55 backdrop-blur-sm pointer-events-none"></div>

    <div class="relative w-full max-w-xl bg-white rounded-3xl shadow-2xl border border-rose-200 z-10 text-left overflow-hidden transition-all duration-300 max-h-[92vh] flex flex-col">

        <!-- Header con Banner Elegante Maison Rose -->
        <div class="relative h-24 md:h-28 w-full overflow-hidden bg-rose-900 flex items-end px-6 sm:px-8 pb-3 flex-shrink-0">
            <img src="https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?q=80&w=1400&auto=format&fit=crop"
                alt="Fondo Perfumería"
                class="absolute inset-0 w-full h-full object-cover object-center opacity-30 select-none pointer-events-none">
            <div class="absolute inset-0 bg-gradient-to-r from-rose-950 via-rose-900/85 to-transparent"></div>

            <!-- Botón X para cerrar -->
            <button onclick="cerrarModalExportar()" type="button"
                class="absolute top-4 right-4 z-20 w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 backdrop-blur-md flex items-center justify-center text-white transition-all shadow-sm cursor-pointer"
                title="Cerrar ventana">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>

            <div class="relative z-10">
                <div class="flex items-center gap-2 mb-1">
                    <h3 class="text-xl font-bold font-serif text-white tracking-tight drop-shadow-sm">Exportar Promociones</h3>
                    <span class="bg-white/20 border border-white/30 text-rose-100 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider flex items-center gap-1 shadow-sm backdrop-blur-sm">
                        <i class="ph-bold ph-file-xls text-xs"></i>
                        <span>REPORTE EXCEL</span>
                    </span>
                </div>
                <p class="text-xs text-rose-100/90 font-medium drop-shadow-sm">
                    Selecciona una modalidad para generar tu reporte de promociones y descuentos.
                </p>
            </div>
        </div>

        <!-- Cuerpo del Modal -->
        <div class="px-6 sm:px-8 py-5 overflow-y-auto flex-1 space-y-3.5 text-xs">
            <!-- Opción 1: Todo -->
            <label class="flex items-center gap-3 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                <input type="radio" name="export_modal_tipo" value="todos" checked class="accent-rose-600 w-4 h-4 cursor-pointer" onchange="toggleModalOpcionesExportar('todos')">
                <div class="min-w-0">
                    <span class="block text-xs font-bold text-noir flex items-center gap-1.5">
                        <i class="ph-bold ph-files text-rose-600"></i> Exportar Todo el Catálogo
                    </span>
                    <span class="block text-[11px] text-zinc-500 mt-0.5">Descarga todas las promociones registradas sin restricciones.</span>
                </div>
            </label>

            <!-- Opción 2: Por Perfume -->
            <label class="flex flex-col gap-2 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                <div class="flex items-center gap-3">
                    <input type="radio" name="export_modal_tipo" value="producto" class="accent-rose-600 w-4 h-4 cursor-pointer" onchange="toggleModalOpcionesExportar('producto')">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir flex items-center gap-1.5">
                            <i class="ph-bold ph-tag text-rose-600"></i> Filtrar por Perfume Aplicable
                        </span>
                        <span class="block text-[11px] text-zinc-500 mt-0.5">Exporta las ofertas asociadas a un perfume en específico.</span>
                    </div>
                </div>
                <select id="export_modal_select_producto" disabled class="w-full bg-white border border-rose-200 text-xs rounded-xl px-3 py-2 text-noir focus:outline-none focus:ring-1 focus:ring-rose-400 disabled:opacity-50 transition-opacity mt-1 cursor-pointer">
                    <option value="">Selecciona un perfume...</option>
                    <?php foreach ($productos_disponibles as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <!-- Opción 3: Por Estado -->
            <label class="flex flex-col gap-2 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                <div class="flex items-center gap-3">
                    <input type="radio" name="export_modal_tipo" value="estado" class="accent-rose-600 w-4 h-4 cursor-pointer" onchange="toggleModalOpcionesExportar('estado')">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir flex items-center gap-1.5">
                            <i class="ph-bold ph-lightning text-rose-600"></i> Filtrar por Estado
                        </span>
                        <span class="block text-[11px] text-zinc-500 mt-0.5">Exporta según el estado actual de la oferta.</span>
                    </div>
                </div>
                <select id="export_modal_select_estado" disabled class="w-full bg-white border border-rose-200 text-xs rounded-xl px-3 py-2 text-noir focus:outline-none focus:ring-1 focus:ring-rose-400 disabled:opacity-50 transition-opacity mt-1 cursor-pointer">
                    <option value="activas">Solo Ofertas Activas</option>
                    <option value="pausadas">Solo Ofertas Pausadas</option>
                    <option value="expiradas">Solo Ofertas Expiradas / Vencidas</option>
                </select>
            </label>

            <!-- Opción 4: Por Fechas -->
            <label class="flex flex-col gap-2 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                <div class="flex items-center gap-3">
                    <input type="radio" name="export_modal_tipo" value="fecha" class="accent-rose-600 w-4 h-4 cursor-pointer" onchange="toggleModalOpcionesExportar('fecha')">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir flex items-center gap-1.5">
                            <i class="ph-bold ph-calendar text-rose-600"></i> Filtrar por Rango de Fechas
                        </span>
                        <span class="block text-[11px] text-zinc-500 mt-0.5">Exporta promociones vigentes dentro de un periodo.</span>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 mt-1">
                    <div>
                        <span class="block text-[10px] text-zinc-400 mb-0.5">Desde:</span>
                        <input type="date" id="export_modal_input_desde" disabled class="bg-white border border-rose-200 px-3 py-2 rounded-xl w-full text-xs text-noir disabled:opacity-50 focus:outline-none focus:ring-1 focus:ring-rose-400 cursor-pointer">
                    </div>
                    <div>
                        <span class="block text-[10px] text-zinc-400 mb-0.5">Hasta:</span>
                        <input type="date" id="export_modal_input_hasta" disabled class="bg-white border border-rose-200 px-3 py-2 rounded-xl w-full text-xs text-noir disabled:opacity-50 focus:outline-none focus:ring-1 focus:ring-rose-400 cursor-pointer">
                    </div>
                </div>
            </label>
        </div>

        <!-- Footer del Modal -->
        <div class="border-t border-rose-100 px-6 sm:px-8 py-4 bg-rose-50/30 flex items-center justify-end gap-3 shrink-0">
            <button onclick="cerrarModalExportar()" type="button"
                class="px-5 py-2.5 rounded-xl bg-zinc-100 text-zinc-700 hover:bg-zinc-200 transition-colors font-semibold text-xs cursor-pointer">
                Cancelar
            </button>
            <button onclick="ejecutarDescargaReporteModal()" type="button"
                class="px-5 py-2.5 rounded-xl bg-rose-600 text-white hover:bg-rose-500 transition-colors font-semibold text-xs shadow-md shadow-rose-400/30 flex items-center gap-2 cursor-pointer">
                <i class="ph-bold ph-download-simple text-sm"></i>
                <span>Descargar Excel</span>
            </button>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- 3. MODAL VER DETALLE DE PROMOCIÓN (MISMO DISEÑO MAISON ROSE)    -->
<!-- ============================================================== -->
<div id="modal-ver-promocion" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/55 backdrop-blur-sm pointer-events-none"></div>

    <div class="relative w-full max-w-xl bg-white rounded-3xl shadow-2xl border border-rose-200 z-10 text-left overflow-hidden transition-all duration-300 max-h-[92vh] flex flex-col">

        <!-- Header con Banner -->
        <div class="relative h-24 md:h-28 w-full overflow-hidden bg-rose-900 flex items-end px-6 sm:px-8 pb-3 flex-shrink-0">
            <img src="https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?q=80&w=1400&auto=format&fit=crop"
                alt="Fondo Perfumería"
                class="absolute inset-0 w-full h-full object-cover object-center opacity-30 select-none pointer-events-none">
            <div class="absolute inset-0 bg-gradient-to-r from-rose-950 via-rose-900/85 to-transparent"></div>

            <button onclick="cerrarModalVerPromocion()" type="button"
                class="absolute top-4 right-4 z-20 w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 backdrop-blur-md flex items-center justify-center text-white transition-all shadow-sm cursor-pointer"
                title="Cerrar ventana">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>

            <div class="relative z-10">
                <div class="flex items-center gap-2 mb-1">
                    <h3 id="ver-modal-titulo" class="text-xl font-bold font-serif text-white tracking-tight drop-shadow-sm">Detalle de Promoción</h3>
                    <span id="ver-modal-id-badge" class="bg-white/20 border border-white/30 text-rose-100 text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider flex items-center gap-1 shadow-sm backdrop-blur-sm">
                        #PR-000
                    </span>
                </div>
                <p class="text-xs text-rose-100/90 font-medium drop-shadow-sm">
                    Información detallada de la oferta y desglose de precio.
                </p>
            </div>
        </div>

        <!-- Contenido -->
        <div class="px-6 sm:px-8 py-5 overflow-y-auto flex-1 space-y-4 text-xs">
            <!-- Tarjeta de Producto con Imagen -->
            <div class="flex items-center gap-3.5 p-3.5 bg-rose-50/50 border border-rose-200/80 rounded-2xl">
                <div id="ver-modal-img-box" class="w-16 h-16 rounded-xl bg-white border border-rose-200 overflow-hidden flex items-center justify-center shrink-0 shadow-sm">
                    <!-- Inyectado por JS -->
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 mb-0.5">
                        <span id="ver-modal-cat" class="text-[10px] font-semibold text-rose-600 uppercase bg-rose-100/60 px-2 py-0.5 rounded">Categoría</span>
                        <span id="ver-modal-var-badge" class="text-[10px] font-bold text-rose-800 bg-rose-200/80 px-2 py-0.5 rounded hidden">Variante</span>
                    </div>
                    <h4 id="ver-modal-nombre" class="font-bold text-noir text-sm truncate">Nombre del Perfume</h4>
                    <p class="text-[11px] text-zinc-400 mt-0.5">SKU: <span id="ver-modal-sku" class="font-mono font-medium text-zinc-600">---</span></p>
                </div>
            </div>

            <!-- Resumen de Precios -->
            <div class="grid grid-cols-3 gap-2.5 p-3.5 bg-white border border-rose-100 rounded-2xl text-center shadow-2xs">
                <div>
                    <span class="block text-[10px] uppercase font-bold text-zinc-400">Precio Regular</span>
                    <span id="ver-modal-precio-base" class="block text-sm font-bold text-zinc-500 line-through mt-0.5">$0.00</span>
                </div>
                <div class="border-x border-rose-100">
                    <span class="block text-[10px] uppercase font-bold text-emerald-600">Ahorro Cliente</span>
                    <span id="ver-modal-ahorro" class="block text-sm font-extrabold text-emerald-600 mt-0.5">-$0.00</span>
                </div>
                <div>
                    <span class="block text-[10px] uppercase font-bold text-rose-600">Precio Oferta</span>
                    <span id="ver-modal-precio-final" class="block text-base font-extrabold text-rose-700 mt-0.5">$0.00</span>
                </div>
            </div>

            <!-- Detalles de Campaña y Fechas -->
            <div class="space-y-2 bg-rose-50/30 p-3.5 border border-rose-100 rounded-2xl">
                <div class="flex justify-between items-center py-1 border-b border-rose-100/70">
                    <span class="text-zinc-500 font-medium">Beneficio Aplicado:</span>
                    <span id="ver-modal-beneficio" class="font-bold text-rose-700 bg-rose-100/70 px-2.5 py-0.5 rounded-lg">-0%</span>
                </div>
                <div class="flex justify-between items-center py-1 border-b border-rose-100/70">
                    <span class="text-zinc-500 font-medium">Vigente Desde:</span>
                    <span id="ver-modal-desde" class="font-bold text-noir">01/01/2026</span>
                </div>
                <div class="flex justify-between items-center py-1 border-b border-rose-100/70">
                    <span class="text-zinc-500 font-medium">Vigente Hasta:</span>
                    <span id="ver-modal-hasta" class="font-bold text-noir">Sin límite</span>
                </div>
                <div class="flex justify-between items-center py-1">
                    <span class="text-zinc-500 font-medium">Estado de la Oferta:</span>
                    <div id="ver-modal-estado-badge"></div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="border-t border-rose-100 px-6 sm:px-8 py-4 bg-rose-50/30 flex items-center justify-end gap-3 shrink-0">
            <button onclick="cerrarModalVerPromocion()" type="button"
                class="px-5 py-2.5 rounded-xl bg-zinc-100 text-zinc-700 hover:bg-zinc-200 transition-colors font-semibold text-xs cursor-pointer">
                Cerrar
            </button>
            <?php if ($es_admin): ?>
            <button id="ver-modal-btn-editar" type="button"
                class="px-5 py-2.5 rounded-xl bg-rose-600 text-white hover:bg-rose-500 transition-colors font-semibold text-xs shadow-md shadow-rose-400/30 flex items-center gap-2 cursor-pointer">
                <i class="ph-bold ph-pencil-simple text-sm"></i>
                <span>Editar Oferta</span>
            </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    const ES_ADMIN = <?= $es_admin ? 'true' : 'false' ?>;
    const SIMBOLO_MONEDA = "<?= $moneda ?>";
    window.promocionesData = <?= json_encode($mapa_promociones_js); ?>;
    window.variantesData = <?= json_encode($variantes_por_producto); ?>;

    function resolverUrlImagenJS(url) {
        if (!url) return '';
        if (url.startsWith('http://') || url.startsWith('https://') || url.startsWith('data:')) return url;
        let limpio = url.replace(/^(\.\.\/)+/, '').replace(/^\/+/, '');
        if (limpio.startsWith('Tienda_perfumenes/')) {
            limpio = limpio.substring('Tienda_perfumenes/'.length);
        }
        if (!limpio.startsWith('uploads/') && !limpio.startsWith('assets/')) {
            limpio = 'uploads/productos/' + limpio;
        }
        const partes = limpio.split('/').map(encodeURIComponent);
        return (window.APP_BASE || '') + '/' + partes.join('/');
    }

    function mostrarSinImagenPreview() {
        document.getElementById('prev-img-frasco').classList.add('hidden');
        document.getElementById('prev-sin-img').classList.remove('hidden');
    }

    function mostrarConImagenPreview(src) {
        const img = document.getElementById('prev-img-frasco');
        img.src = src;
        img.classList.remove('hidden');
        document.getElementById('prev-sin-img').classList.add('hidden');
    }

    /* ==========================================
       SELECT CON BUSCADOR E IMÁGENES
    ========================================== */
    function toggleDropdownPerfumes(forzarCerrar = false) {
        const dd = document.getElementById('custom-select-dropdown');
        const caret = document.getElementById('custom-select-caret');
        if (!dd) return;

        if (forzarCerrar || !dd.classList.contains('hidden')) {
            dd.classList.add('hidden');
            if (caret) caret.classList.remove('rotate-180');
        } else {
            dd.classList.remove('hidden');
            if (caret) caret.classList.add('rotate-180');
            const inputSearch = document.getElementById('custom-select-search');
            if (inputSearch) {
                inputSearch.value = '';
                filtrarListaPerfumesSelect();
                setTimeout(() => inputSearch.focus(), 60);
            }
        }
    }

    function filtrarListaPerfumesSelect() {
        const norm = (t) => String(t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
        const q = norm(document.getElementById('custom-select-search')?.value || '');
        const items = document.querySelectorAll('.custom-select-item');
        let visibles = 0;

        items.forEach(it => {
            const s = norm(it.getAttribute('data-search') || '');
            const coincide = (q === '' || s.includes(q));
            it.classList.toggle('hidden', !coincide);
            if (coincide) visibles++;
        });

        const empty = document.getElementById('custom-select-empty');
        if (empty) empty.classList.toggle('hidden', visibles > 0);
    }

    function seleccionarPerfumeCustom(elem) {
        const id = elem.getAttribute('data-id');
        const varId = elem.getAttribute('data-variante-id') || '';
        const nombre = elem.getAttribute('data-nombre');
        const sku = elem.getAttribute('data-sku');
        const precio = elem.getAttribute('data-precio');
        const stockBase = parseInt(elem.getAttribute('data-stock-base') || '0', 10);
        const img = elem.getAttribute('data-img');

        // Actualizar input oculto
        document.getElementById('form-producto-id').value = id;

        // Cargar variantes con stock del producto en el select del contenedor izquierdo
        cargarVariantesEnSelect(id, sku, precio, img, stockBase);

        let nombreMostrar = nombre;
        let skuMostrar = sku;
        let precioMostrar = precio;
        let imgMostrar = img;
        let badgeVarHtml = '';

        if (varId) {
            const selectVar = document.getElementById('form-variante-id');
            if (selectVar) {
                selectVar.value = varId;
                const optSel = selectVar.options[selectVar.selectedIndex];
                if (optSel) {
                    precioMostrar = optSel.getAttribute('data-precio') || precio;
                    skuMostrar = optSel.getAttribute('data-sku') || sku;
                    imgMostrar = optSel.getAttribute('data-img') || img;
                }
            }
            const listaVars = window.variantesData[id] || [];
            const vObj = listaVars.find(v => String(v.id) === String(varId));
            if (vObj && vObj.nombre_variante) {
                nombreMostrar = `${vObj.nombre_variante} (${nombre})`;
                badgeVarHtml = ` <span class="px-1.5 py-0.2 rounded bg-purple-100 text-purple-800 text-[9px] font-bold uppercase">Variante</span>`;
            }
        }

        // Actualizar caja del trigger
        const boxImg = document.getElementById('custom-select-box-img');
        if (imgMostrar) {
            boxImg.className = 'w-8 h-8 rounded-lg bg-white border border-rose-200 overflow-hidden flex items-center justify-center shrink-0';
            boxImg.innerHTML = `<img src="${imgMostrar}" class="w-full h-full object-cover" onerror="this.parentElement.className='w-8 h-8 rounded-lg bg-zinc-50 border border-zinc-200 flex items-center justify-center text-zinc-300 shrink-0'; this.parentElement.innerHTML='<i class=\\'ph-bold ph-drop text-sm\\'></i>';">`;
        } else {
            boxImg.className = 'w-8 h-8 rounded-lg bg-zinc-50 border border-zinc-200 flex items-center justify-center text-zinc-300 shrink-0';
            boxImg.innerHTML = `<i class="ph-bold ph-drop text-sm"></i>`;
        }

        document.getElementById('custom-select-texto').innerHTML = `
            <span class="font-bold text-noir text-xs truncate block">${nombreMostrar}${badgeVarHtml}</span>
            <span class="text-[10px] text-zinc-400 block">SKU: ${skuMostrar} — ${SIMBOLO_MONEDA}${parseFloat(precioMostrar).toFixed(2)}</span>
        `;

        // Actualizar tarjeta previa izquierda
        if (imgMostrar) {
            mostrarConImagenPreview(imgMostrar);
        } else {
            mostrarSinImagenPreview();
        }
        document.getElementById('prev-nombre-frasco').innerText = nombreMostrar;
        document.getElementById('prev-sku-frasco').innerText = 'SKU: ' + skuMostrar;
        document.getElementById('prev-tag-precio').innerText = SIMBOLO_MONEDA + parseFloat(precioMostrar).toFixed(2);

        actualizarCalculoEnVivo(precioMostrar);
        toggleDropdownPerfumes(true);
    }

    function cargarVariantesEnSelect(productoId, skuBase, precioBase, imgBase, stockBase = 1) {
        const selectVar = document.getElementById('form-variante-id');
        if (!selectVar) return;

        selectVar.innerHTML = '';

        const variantesConStock = (window.variantesData[productoId] || []).filter(v => parseInt(v.stock_actual || 0, 10) > 0);

        // Opción 1: Presentación Principal / Estándar (solo si el producto base tiene stock)
        if (stockBase > 0 || variantesConStock.length === 0) {
            const optPrincipal = document.createElement('option');
            optPrincipal.value = '';
            optPrincipal.text = `Principal / Estándar (${SIMBOLO_MONEDA}${parseFloat(precioBase).toFixed(2)})`;
            optPrincipal.setAttribute('data-precio', precioBase);
            optPrincipal.setAttribute('data-sku', skuBase);
            optPrincipal.setAttribute('data-img', imgBase || '');
            selectVar.appendChild(optPrincipal);
        }

        // Opciones adicionales: Variantes con stock disponible
        variantesConStock.forEach(v => {
            const opt = document.createElement('option');
            opt.value = v.id;
            opt.text = `${v.nombre_variante} (${SIMBOLO_MONEDA}${parseFloat(v.precio_venta).toFixed(2)}) — Stock: ${v.stock_actual}`;
            opt.setAttribute('data-precio', v.precio_venta);
            opt.setAttribute('data-sku', v.sku_variante || skuBase);
            opt.setAttribute('data-img', v.imagen_url ? resolverUrlImagenJS(v.imagen_url) : (imgBase || ''));
            selectVar.appendChild(opt);
        });
    }

    function actualizarSeleccionVariante() {
        const selectVar = document.getElementById('form-variante-id');
        if (!selectVar) return;

        const opt = selectVar.options[selectVar.selectedIndex];
        if (!opt) return;

        const precio = opt.getAttribute('data-precio') || 0;
        const sku = opt.getAttribute('data-sku') || '---';
        const img = opt.getAttribute('data-img') || '';

        document.getElementById('prev-sku-frasco').innerText = 'SKU: ' + sku;
        document.getElementById('prev-tag-precio').innerText = SIMBOLO_MONEDA + parseFloat(precio).toFixed(2);

        if (img) {
            mostrarConImagenPreview(img);
        } else {
            mostrarSinImagenPreview();
        }

        actualizarCalculoEnVivo(precio);
    }

    // Cerrar el dropdown del select inteligente si se hace clic fuera del select
    document.addEventListener('click', function(e) {
        const trigger = document.getElementById('custom-select-trigger');
        const dropdown = document.getElementById('custom-select-dropdown');
        if (trigger && dropdown && !trigger.contains(e.target) && !dropdown.contains(e.target)) {
            toggleDropdownPerfumes(true);
        }
    });

    /* ==============================================================
       PAGINACIÓN Y FILTRADO DINÁMICO DE LA TABLA (MAISON ROSE)
    ============================================================== */
    let paginaActualPromos = 1;

    function cambiarMostrarPorPagina() {
        paginaActualPromos = 1;
        filtrarTablaPromociones(false);
    }

    function irAPaginaPromos(numPagina) {
        paginaActualPromos = numPagina;
        filtrarTablaPromociones(false);
        const contenedorTabla = document.getElementById('tabla-promociones');
        if (contenedorTabla) {
            contenedorTabla.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    function filtrarTablaPromociones(resetearPagina = false) {
        if (resetearPagina) {
            paginaActualPromos = 1;
        }

        const texto = (document.getElementById('filtro-promociones')?.value || '').toLowerCase().trim();
        const productoId = document.getElementById('filtro-producto-select')?.value || '';
        const estado = document.getElementById('filtro-estado-select')?.value || 'todos';
        const fechaFiltro = document.getElementById('filtro-fecha')?.value || '';
        const porPaginaVal = document.getElementById('filtro-mostrar-por-pagina')?.value || '10';

        const btnLimpiarFecha = document.getElementById('btn-limpiar-fecha');
        if (btnLimpiarFecha) {
            btnLimpiarFecha.classList.toggle('hidden', !fechaFiltro);
        }

        const todasLasFilas = Array.from(document.querySelectorAll('#cuerpo-promociones tr.fila-promocion'));
        const filasCoincidentes = [];

        todasLasFilas.forEach(fila => {
            const search = fila.getAttribute('data-search') || '';
            const fProdId = fila.getAttribute('data-producto-id') || '';
            const fEstado = fila.getAttribute('data-estado') || '';
            const fIni = fila.getAttribute('data-fecha-inicio') || '';
            const fFin = fila.getAttribute('data-fecha-fin') || '';

            const matchTexto = (texto === '' || search.includes(texto));
            const matchProd = (productoId === '' || fProdId === productoId);
            const matchEstado = (estado === 'todos' || fEstado === estado);

            let matchFecha = true;
            if (fechaFiltro) {
                const cumpleInicio = (!fIni || fIni <= fechaFiltro);
                const cumpleFin = (!fFin || fFin >= fechaFiltro);
                matchFecha = (cumpleInicio && cumpleFin);
            }

            if (matchTexto && matchProd && matchEstado && matchFecha) {
                filasCoincidentes.push(fila);
            } else {
                fila.classList.add('hidden');
            }
        });

        const totalCoincidentes = filasCoincidentes.length;
        let totalPaginas = 1;
        let inicioMostrado = 0;
        let finMostrado = 0;

        if (porPaginaVal === 'todos') {
            filasCoincidentes.forEach(fila => fila.classList.remove('hidden'));
            inicioMostrado = totalCoincidentes > 0 ? 1 : 0;
            finMostrado = totalCoincidentes;
            totalPaginas = 1;
        } else {
            const itemsPorPagina = parseInt(porPaginaVal) || 10;
            totalPaginas = Math.ceil(totalCoincidentes / itemsPorPagina) || 1;

            if (paginaActualPromos > totalPaginas) {
                paginaActualPromos = totalPaginas;
            }
            if (paginaActualPromos < 1) {
                paginaActualPromos = 1;
            }

            const inicioIdx = (paginaActualPromos - 1) * itemsPorPagina;
            const finIdx = inicioIdx + itemsPorPagina;

            filasCoincidentes.forEach((fila, index) => {
                if (index >= inicioIdx && index < finIdx) {
                    fila.classList.remove('hidden');
                } else {
                    fila.classList.add('hidden');
                }
            });

            inicioMostrado = totalCoincidentes > 0 ? inicioIdx + 1 : 0;
            finMostrado = Math.min(finIdx, totalCoincidentes);
        }

        // Actualizar textos informativos de paginación
        const elInicio = document.getElementById('pag-inicio');
        const elFin = document.getElementById('pag-fin');
        const elTotal = document.getElementById('pag-total');
        if (elInicio) elInicio.innerText = inicioMostrado;
        if (elFin) elFin.innerText = finMostrado;
        if (elTotal) elTotal.innerText = totalCoincidentes;

        const filaVacia = document.getElementById('fila-sin-resultados');
        if (filaVacia) {
            filaVacia.classList.toggle('hidden', totalCoincidentes > 0);
        }

        renderizarBotonesPaginacion(totalPaginas, paginaActualPromos, porPaginaVal, totalCoincidentes);
    }

    function renderizarBotonesPaginacion(totalPaginas, paginaActual, porPaginaVal, totalCoincidentes) {
        const contenedor = document.getElementById('contenedor-paginacion-promos');
        if (!contenedor) return;

        // Se ocultan solo si es "todos", si no hay páginas válidas o no hay registros
        if (porPaginaVal === 'todos' || totalPaginas < 1 || totalCoincidentes === 0) {
            contenedor.innerHTML = '';
            return;
        }

        let html = '';

        // Botón Anterior ←
        if (paginaActual > 1) {
            html += `
                <button type="button" onclick="irAPaginaPromos(${paginaActual - 1})"
                    class="px-3.5 py-2 border border-rose-200 rounded-xl bg-white text-xs font-bold hover:bg-rose-50 text-noir shadow-xs transition-colors cursor-pointer"
                    title="Página anterior">
                    ←
                </button>
            `;
        }

        // Generar botones numerados
        let paginasAMostrar = [];
        if (totalPaginas <= 7) {
            for (let i = 1; i <= totalPaginas; i++) paginasAMostrar.push(i);
        } else {
            paginasAMostrar.push(1);
            if (paginaActual > 3) paginasAMostrar.push('...');
            let inicioRango = Math.max(2, paginaActual - 1);
            let finRango = Math.min(totalPaginas - 1, paginaActual + 1);
            for (let i = inicioRango; i <= finRango; i++) {
                if (!paginasAMostrar.includes(i)) paginasAMostrar.push(i);
            }
            if (paginaActual < totalPaginas - 2) paginasAMostrar.push('...');
            if (!paginasAMostrar.includes(totalPaginas)) paginasAMostrar.push(totalPaginas);
        }

        paginasAMostrar.forEach(p => {
            if (p === '...') {
                html += `<span class="px-2 py-1 text-xs text-zinc-400 font-bold select-none">...</span>`;
            } else if (p === paginaActual) {
                html += `
                    <button type="button"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition shadow-md shadow-rose-600/20 bg-rose-600 text-white cursor-default"
                        title="Página actual ${p}">
                        ${p}
                    </button>
                `;
            } else {
                html += `
                    <button type="button" onclick="irAPaginaPromos(${p})"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold transition shadow-xs border border-rose-200 bg-white hover:bg-rose-50 text-rose-900 cursor-pointer"
                        title="Ir a página ${p}">
                        ${p}
                    </button>
                `;
            }
        });

        // Botón Siguiente →
        if (paginaActual < totalPaginas) {
            html += `
                <button type="button" onclick="irAPaginaPromos(${paginaActual + 1})"
                    class="px-3.5 py-2 border border-rose-200 rounded-xl bg-white text-xs font-bold hover:bg-rose-50 text-noir shadow-xs transition-colors cursor-pointer"
                    title="Página siguiente">
                    →
                </button>
            `;
        }

        contenedor.innerHTML = html;
    }

    function filtrarTablaGeneral(tablaId, valor) {
        if (tablaId === 'tabla-promociones') {
            const input = document.getElementById('filtro-promociones');
            if (input && input.value !== valor) {
                input.value = valor;
            }
            filtrarTablaPromociones();
        }
    }

    function limpiarFiltroFecha() {
        const f = document.getElementById('filtro-fecha');
        if (f) f.value = '';
        const btn = document.getElementById('btn-limpiar-fecha');
        if (btn) btn.classList.add('hidden');
        filtrarTablaPromociones();
    }

    function abrirModalFormulario(tipo, id) {
        if (tipo === 'promociones') {
            if (id) {
                abrirModalEditarPorId(id);
            } else {
                abrirModalDescuento();
            }
        }
    }

    /* ============================================================== */
    /* MODAL EXPORTAR PROMOCIONES (CONTROLADORES DEL MODAL)            */
    /* ============================================================== */
    function abrirModalExportar() {
        const radioTodos = document.querySelector('input[name="export_modal_tipo"][value="todos"]');
        if (radioTodos) radioTodos.checked = true;
        toggleModalOpcionesExportar('todos');

        const modal = document.getElementById('modal-exportar-promociones');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function cerrarModalExportar() {
        const modal = document.getElementById('modal-exportar-promociones');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    function toggleModalOpcionesExportar(tipo) {
        const selProd = document.getElementById('export_modal_select_producto');
        const selEst = document.getElementById('export_modal_select_estado');
        const inDesde = document.getElementById('export_modal_input_desde');
        const inHasta = document.getElementById('export_modal_input_hasta');
        if (selProd) selProd.disabled = (tipo !== 'producto');
        if (selEst) selEst.disabled = (tipo !== 'estado');
        if (inDesde) inDesde.disabled = (tipo !== 'fecha');
        if (inHasta) inHasta.disabled = (tipo !== 'fecha');
    }

    function ejecutarDescargaReporteModal() {
        const tipo = document.querySelector('input[name="export_modal_tipo"]:checked')?.value || 'todos';
        let productoId = '';
        let estado = '';
        let fechaDesde = '';
        let fechaHasta = '';

        if (tipo === 'producto') {
            productoId = document.getElementById('export_modal_select_producto').value;
            if (!productoId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Atención',
                    text: 'Por favor selecciona un perfume de la lista.',
                    confirmButtonColor: '#e11d48'
                });
                return;
            }
        } else if (tipo === 'estado') {
            estado = document.getElementById('export_modal_select_estado').value;
            if (!estado) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Atención',
                    text: 'Por favor selecciona un estado válido.',
                    confirmButtonColor: '#e11d48'
                });
                return;
            }
        } else if (tipo === 'fecha') {
            fechaDesde = document.getElementById('export_modal_input_desde').value;
            fechaHasta = document.getElementById('export_modal_input_hasta').value;
            if (!fechaDesde || !fechaHasta) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Atención',
                    text: 'Por favor completa ambas fechas (Desde y Hasta).',
                    confirmButtonColor: '#e11d48'
                });
                return;
            }
            if (fechaDesde > fechaHasta) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Atención',
                    text: 'La fecha inicial no puede ser mayor que la fecha final.',
                    confirmButtonColor: '#e11d48'
                });
                return;
            }
        }

        cerrarModalExportar();

        let url = "../../controllers/exportar_promociones.php?";
        url += "tipo_exportacion=" + encodeURIComponent(tipo || 'todos');
        url += "&producto_id=" + encodeURIComponent(productoId || '');
        url += "&estado=" + encodeURIComponent(estado || '');
        url += "&fecha_desde=" + encodeURIComponent(fechaDesde || '');
        url += "&fecha_hasta=" + encodeURIComponent(fechaHasta || '');

        const iframe = document.createElement("iframe");
        iframe.style.display = "none";
        iframe.src = url;
        document.body.appendChild(iframe);

        Swal.fire({
            icon: "success",
            title: "Descarga iniciada",
            text: "El archivo Excel se está descargando correctamente.",
            confirmButtonText: "OK",
            confirmButtonColor: '#e11d48'
        });
    }

    /* ============================================================== */
    /* MODAL VER DETALLE DE PROMOCIÓN (CONTROLADORES DEL MODAL)        */
    /* ============================================================== */
    function verDetallePromocion(id) {
        const p = window.promocionesData[id];
        if (!p) return;

        const tieneVar = Boolean(p.variante_id && p.nombre_variante);
        const imgRaw = (tieneVar && p.variante_imagen_url) ? p.variante_imagen_url : p.prod_imagen_url;
        const imgProd = resolverUrlImagenJS(imgRaw);

        const precioBase = parseFloat(tieneVar ? (p.variante_precio_venta || p.prod_precio_venta) : p.prod_precio_venta) || 0;
        const valDesc = parseFloat(p.valor_descuento) || 0;
        let precioFinal = precioBase;
        let badgeDesc = '';

        if (p.tipo_promocion === 'PORCENTAJE') {
            const ahorro = precioBase * (valDesc / 100);
            precioFinal = precioBase - ahorro;
            badgeDesc = `-${parseInt(valDesc)}% de Descuento`;
        } else {
            precioFinal = Math.max(0, precioBase - valDesc);
            badgeDesc = `-${SIMBOLO_MONEDA}${valDesc.toFixed(2)} de Descuento`;
        }

        const ahorroTotal = precioBase - precioFinal;
        const fechaIni = p.fecha_inicio ? p.fecha_inicio.split(' ')[0] : 'Inmediato';
        const fechaFin = p.fecha_fin ? p.fecha_fin.split(' ')[0] : 'Sin límite';
        const skuMostrar = tieneVar ? (p.sku_variante || p.prod_sku) : p.prod_sku;
        const nombreMostrar = tieneVar ? `${p.prod_nombre} (${p.nombre_variante})` : p.prod_nombre;

        document.getElementById('ver-modal-titulo').innerText = p.nombre || 'Detalle de Oferta';
        document.getElementById('ver-modal-id-badge').innerText = '#PR-' + String(p.id).padStart(3, '0');
        document.getElementById('ver-modal-cat').innerText = p.categoria_nombre || 'General';
        document.getElementById('ver-modal-nombre').innerText = nombreMostrar;
        document.getElementById('ver-modal-sku').innerText = skuMostrar;
        document.getElementById('ver-modal-precio-base').innerText = SIMBOLO_MONEDA + precioBase.toFixed(2);
        document.getElementById('ver-modal-ahorro').innerText = '-' + SIMBOLO_MONEDA + ahorroTotal.toFixed(2);
        document.getElementById('ver-modal-precio-final').innerText = SIMBOLO_MONEDA + precioFinal.toFixed(2);
        document.getElementById('ver-modal-beneficio').innerText = badgeDesc;
        document.getElementById('ver-modal-desde').innerText = fechaIni;
        document.getElementById('ver-modal-hasta').innerText = fechaFin;

        // Variante badge
        const varBadge = document.getElementById('ver-modal-var-badge');
        if (tieneVar) {
            varBadge.classList.remove('hidden');
        } else {
            varBadge.classList.add('hidden');
        }

        // Imagen en el modal de detalle
        const imgBox = document.getElementById('ver-modal-img-box');
        if (imgProd) {
            imgBox.innerHTML = `<img src="${imgProd}" class="w-full h-full object-cover">`;
        } else {
            imgBox.innerHTML = `<div class="flex items-center justify-center text-zinc-300 w-full h-full"><i class="ph-bold ph-drop text-2xl"></i></div>`;
        }

        // Badge estado
        const estadoBox = document.getElementById('ver-modal-estado-badge');
        if (p.esta_activo) {
            estadoBox.innerHTML = `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200"><span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Activa en Tienda</span>`;
        } else if (p.es_expirado) {
            estadoBox.innerHTML = `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-zinc-100 text-zinc-600 border border-zinc-200"><span class="w-2 h-2 rounded-full bg-zinc-400"></span> Oferta Expirada</span>`;
        } else {
            estadoBox.innerHTML = `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200"><span class="w-2 h-2 rounded-full bg-amber-500"></span> Oferta Pausada</span>`;
        }

        // Botón Editar dentro del modal de ver (solo existe para admin)
        const btnEditar = document.getElementById('ver-modal-btn-editar');
        if (btnEditar) {
            btnEditar.onclick = function() {
                cerrarModalVerPromocion();
                abrirModalEditarPorId(id);
            };
        }

        const modal = document.getElementById('modal-ver-promocion');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function cerrarModalVerPromocion() {
        const modal = document.getElementById('modal-ver-promocion');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    /* ==========================================
       FORMULARIO Y CÁLCULOS EN VIVO
    ========================================== */
    function aplicarAtajo(porcentaje) {
        document.getElementById('form-tipo-descuento').value = 'PORCENTAJE';
        document.getElementById('form-valor-descuento').value = porcentaje;
        actualizarCalculoEnVivo();
    }

    function actualizarCalculoEnVivo(precioForzado = null) {
        let precioBase = 0;

        if (precioForzado !== null && !isNaN(parseFloat(precioForzado))) {
            precioBase = parseFloat(precioForzado) || 0;
        } else {
            const selectVar = document.getElementById('form-variante-id');
            if (selectVar && selectVar.selectedIndex >= 0) {
                const opt = selectVar.options[selectVar.selectedIndex];
                precioBase = parseFloat(opt.getAttribute('data-precio')) || 0;
            } else {
                const productoId = document.getElementById('form-producto-id').value;
                if (productoId) {
                    const itemMatch = document.querySelector(`.custom-select-item[data-id="${productoId}"]`);
                    if (itemMatch) {
                        precioBase = parseFloat(itemMatch.getAttribute('data-precio')) || 0;
                    }
                }
            }
        }

        const tipo = document.getElementById('form-tipo-descuento').value;
        const valor = parseFloat(document.getElementById('form-valor-descuento').value) || 0;
        let precioFinal = precioBase;
        let ahorro = 0;

        if (tipo === 'PORCENTAJE') {
            ahorro = precioBase * (valor / 100);
            precioFinal = precioBase - ahorro;
        } else {
            ahorro = valor;
            precioFinal = Math.max(0, precioBase - valor);
        }

        document.getElementById('prev-precio-original').innerText = SIMBOLO_MONEDA + precioBase.toFixed(2);
        document.getElementById('prev-ahorro').innerText = '-' + SIMBOLO_MONEDA + ahorro.toFixed(2);
        document.getElementById('prev-precio-final').innerText = SIMBOLO_MONEDA + precioFinal.toFixed(2);
    }

    function abrirModalDescuento() {
        if (!ES_ADMIN) return;
        document.getElementById('form-descuento').reset();
        document.getElementById('form-promo-id').value = '';
        document.getElementById('modal-titulo').innerText = 'Nueva Promoción';
        document.getElementById('campo-producto-contenedor').classList.remove('hidden');

        // Resetear select personalizado
        document.getElementById('form-producto-id').value = '';
        const boxImg = document.getElementById('custom-select-box-img');
        boxImg.className = 'w-8 h-8 rounded-lg bg-zinc-50 border border-zinc-200 flex items-center justify-center text-zinc-300 shrink-0';
        boxImg.innerHTML = '<i class="ph-bold ph-drop text-sm"></i>';
        document.getElementById('custom-select-texto').innerHTML = '<span class="font-medium text-zinc-400">Selecciona una fragancia...</span>';

        // Resetear preview izquierdo y select de variantes
        mostrarSinImagenPreview();
        document.getElementById('prev-nombre-frasco').innerText = 'Elige un perfume';
        document.getElementById('prev-sku-frasco').innerText = 'SKU: ---';
        document.getElementById('prev-tag-precio').innerText = SIMBOLO_MONEDA + '0.00';
        
        const selectVar = document.getElementById('form-variante-id');
        selectVar.innerHTML = '<option value="">Presentación Principal</option>';

        toggleDropdownPerfumes(true);

        document.getElementById('form-fecha-inicio').value = new Date().toISOString().split('T')[0];
        actualizarCalculoEnVivo(0);

        document.getElementById('modal-gestion-descuento').classList.remove('hidden');
        document.getElementById('modal-gestion-descuento').classList.add('flex');
    }

    function abrirModalEditarPorId(id) {
        if (!ES_ADMIN) return;
        const promoData = window.promocionesData[id];
        if (!promoData) return;

        document.getElementById('modal-titulo').innerText = 'Editar Promoción';
        document.getElementById('form-promo-id').value = promoData.id;

        const tieneVar = Boolean(promoData.variante_id && promoData.nombre_variante);
        const imgRaw = (tieneVar && promoData.variante_imagen_url) ? promoData.variante_imagen_url : promoData.prod_imagen_url;
        const imgUrl = resolverUrlImagenJS(imgRaw);
        const precioBase = parseFloat(tieneVar ? (promoData.variante_precio_venta || promoData.prod_precio_venta) : promoData.prod_precio_venta) || 0;
        const skuMostrar = tieneVar ? (promoData.sku_variante || promoData.prod_sku) : promoData.prod_sku;
        const nombreMostrar = tieneVar ? `${promoData.prod_nombre} (${promoData.nombre_variante})` : promoData.prod_nombre;

        document.getElementById('form-producto-id').value = promoData.producto_id;
        document.getElementById('campo-producto-contenedor').classList.add('hidden');

        if (imgUrl) {
            mostrarConImagenPreview(imgUrl);
        } else {
            mostrarSinImagenPreview();
        }

        document.getElementById('prev-nombre-frasco').innerText = nombreMostrar;
        document.getElementById('prev-sku-frasco').innerText = 'SKU: ' + skuMostrar;
        document.getElementById('prev-tag-precio').innerText = SIMBOLO_MONEDA + precioBase.toFixed(2);

        // Configurar select de variantes con la opción de la promoción
        const selectVar = document.getElementById('form-variante-id');
        selectVar.innerHTML = '';
        if (tieneVar) {
            const opt = document.createElement('option');
            opt.value = promoData.variante_id;
            opt.text = `${promoData.nombre_variante} (${SIMBOLO_MONEDA}${precioBase.toFixed(2)})`;
            opt.setAttribute('data-precio', precioBase);
            opt.setAttribute('data-sku', skuMostrar);
            opt.setAttribute('data-img', imgUrl);
            selectVar.appendChild(opt);
        } else {
            const opt = document.createElement('option');
            opt.value = '';
            opt.text = `Principal / Estándar (${SIMBOLO_MONEDA}${precioBase.toFixed(2)})`;
            opt.setAttribute('data-precio', precioBase);
            opt.setAttribute('data-sku', skuMostrar);
            opt.setAttribute('data-img', imgUrl);
            selectVar.appendChild(opt);
        }

        document.getElementById('form-promo-nombre').value = promoData.nombre || '';
        document.getElementById('form-tipo-descuento').value = promoData.tipo_promocion;
        document.getElementById('form-valor-descuento').value = promoData.valor_descuento;

        if (promoData.fecha_inicio) {
            document.getElementById('form-fecha-inicio').value = promoData.fecha_inicio.split(' ')[0];
        }
        if (promoData.fecha_fin) {
            document.getElementById('form-fecha-fin').value = promoData.fecha_fin.split(' ')[0];
        } else {
            document.getElementById('form-fecha-fin').value = '';
        }

        actualizarCalculoEnVivo(precioBase);
        document.getElementById('modal-gestion-descuento').classList.remove('hidden');
        document.getElementById('modal-gestion-descuento').classList.add('flex');
    }

    function cerrarModalDescuento() {
        toggleDropdownPerfumes(true);
        document.getElementById('modal-gestion-descuento').classList.add('hidden');
        document.getElementById('modal-gestion-descuento').classList.remove('flex');
    }

    /* ==========================================
       GESTIÓN DEL SWITCH CON CONFIRMACIÓN
    ========================================== */
    function gestionarSwitchPromo(id, checkbox) {
        if (!ES_ADMIN) {
            if (checkbox) checkbox.checked = !checkbox.checked;
            return;
        }
        const promoData = window.promocionesData[id];
        if (!promoData) return;

        const activando = checkbox.checked;
        const esVencido = promoData.es_expirado;

        if (activando) {
            checkbox.checked = false; // Mantener apagado hasta que confirme

            if (esVencido) {
                Swal.fire({
                    title: '<span style="font-size: 1.15rem; font-weight: bold; color: #e11d48;">Promoción Vencida</span>',
                    html: `<p style="font-size: 0.85rem; color: #555; margin-bottom: 0.5rem;">La oferta de <strong>${promoData.prod_nombre}</strong> ya llegó a su fecha límite.</p><p style="font-size: 0.82rem; color: #777;">¿Deseas editar su fecha de vigencia para renovarla o activarla inmediatamente sin límite de fecha?</p>`,
                    icon: 'warning',
                    showCancelButton: true,
                    showDenyButton: true,
                    confirmButtonText: '✏️ Editar y Renovar Fecha',
                    denyButtonText: '⚡ Activar sin límite',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#e11d48',
                    denyButtonColor: '#2b2b2b',
                    cancelButtonColor: '#9e9e9e'
                }).then((res) => {
                    if (res.isConfirmed) {
                        abrirModalEditarPorId(id);
                    } else if (res.isDenied) {
                        fetch('../../controllers/guardar_promocion.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                id: promoData.id,
                                producto_id: promoData.producto_id,
                                variante_id: promoData.variante_id || null,
                                nombre: promoData.nombre,
                                tipo_promocion: promoData.tipo_promocion,
                                valor_descuento: promoData.valor_descuento,
                                fecha_inicio: promoData.fecha_inicio ? promoData.fecha_inicio.split(' ')[0] : new Date().toISOString().split('T')[0],
                                fecha_fin: '' // Quita fecha de vencimiento
                            })
                        }).then(() => {
                            ejecutarCambioEstado(id, true, checkbox);
                        });
                    }
                });
            } else {
                Swal.fire({
                    title: '¿Activar Descuento?',
                    text: `La fragancia "${promoData.prod_nombre}" se publicará con precio rebajado en la tienda web y caja POS inmediatamente.`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#9e9e9e',
                    confirmButtonText: 'Sí, activar',
                    cancelButtonText: 'Cancelar'
                }).then((res) => {
                    if (res.isConfirmed) {
                        ejecutarCambioEstado(id, true, checkbox);
                    }
                });
            }
        } else {
            checkbox.checked = true; // Mantener encendido hasta que confirme
            Swal.fire({
                title: '¿Pausar Promoción?',
                text: `La fragancia "${promoData.prod_nombre}" volverá a su precio regular y ya no se mostrará como rebajada.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#9e9e9e',
                confirmButtonText: 'Sí, pausar oferta',
                cancelButtonText: 'Cancelar'
            }).then((res) => {
                if (res.isConfirmed) {
                    ejecutarCambioEstado(id, false, checkbox);
                }
            });
        }
    }

    function ejecutarCambioEstado(id, activo, checkbox) {
        fetch('../../controllers/actualizar_estado_promo.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id, activo: activo ? 1 : 0 })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                checkbox.checked = activo;
                const badge = document.getElementById('badge-estado-' + id);
                if (badge) {
                    if (activo) {
                        badge.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200';
                        badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Activa';
                    } else {
                        badge.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200';
                        badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Pausada';
                    }
                }
                if (window.promocionesData[id]) {
                    window.promocionesData[id].esta_activo = activo;
                    window.promocionesData[id].es_expirado = false;
                    window.promocionesData[id].estado_clave = activo ? 'activas' : 'pausadas';
                }
                const fila = document.querySelector(`tr.fila-promocion[data-id="${id}"]`);
                if (fila) {
                    fila.setAttribute('data-estado', activo ? 'activas' : 'pausadas');
                }
            } else {
                checkbox.checked = !activo;
                Swal.fire('Error', data.message || 'No se pudo actualizar.', 'error');
            }
        })
        .catch(() => {
            checkbox.checked = !activo;
            Swal.fire('Error', 'Problema de conexión con el servidor.', 'error');
        });
    }

    function guardarDescuento(e) {
        e.preventDefault();

        const idVal = document.getElementById('form-promo-id').value;
        const productoVal = document.getElementById('form-producto-id').value;
        const varianteVal = document.getElementById('form-variante-id')?.value || null;

        if (!idVal && !productoVal) {
            Swal.fire({
                icon: 'warning',
                title: 'Atención',
                text: 'Por favor selecciona una fragancia del catálogo.',
                confirmButtonColor: '#e11d48'
            });
            return;
        }

        const payload = {
            id: idVal,
            producto_id: productoVal,
            variante_id: varianteVal,
            nombre: document.getElementById('form-promo-nombre').value.trim(),
            tipo_promocion: document.getElementById('form-tipo-descuento').value,
            valor_descuento: document.getElementById('form-valor-descuento').value,
            fecha_inicio: document.getElementById('form-fecha-inicio').value,
            fecha_fin: document.getElementById('form-fecha-fin').value
        };

        fetch('../../controllers/guardar_promocion.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(async response => {
            const text = await response.text();
            try {
                return JSON.parse(text);
            } catch (err) {
                throw new Error("El servidor devolvió un error: " + text.substring(0, 100));
            }
        })
        .then(data => {
            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: '¡Descuento Guardado!',
                    text: 'Los cambios se aplicaron correctamente.',
                    confirmButtonColor: '#e11d48'
                }).then(() => location.reload());
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Regla de Negocio',
                    text: data.message || 'No se pudo registrar la oferta.',
                    confirmButtonColor: '#e11d48'
                });
            }
        })
        .catch(error => {
            Swal.fire({
                icon: 'error',
                title: 'Error de Comunicación',
                text: error.message,
                confirmButtonColor: '#e11d48'
            });
        });
    }

    // Inicializar la tabla y su paginación al cargar la página
    document.addEventListener('DOMContentLoaded', function() {
        filtrarTablaPromociones(true);
    });
</script>

<?php include 'includes/footer.php'; ?>
