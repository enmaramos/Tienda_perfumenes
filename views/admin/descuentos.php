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

// CONFIGURACIÓN DE MONEDA GLOBAL (Cámbialo a 'C$' cuando pasen a córdobas)
$moneda = '$';

// Consultar todas las promociones registradas con datos de producto y categoría
$sql_descuentos = "SELECT pr.*, 
                          p.id AS producto_id, 
                          p.nombre AS prod_nombre, 
                          p.sku, 
                          p.precio_venta, 
                          p.imagen_url, 
                          c.nombre AS categoria_nombre
                   FROM promociones pr
                   INNER JOIN producto_promocion pp ON pr.id = pp.promocion_id
                   INNER JOIN productos p ON pp.producto_id = p.id
                   LEFT JOIN categorias c ON p.categoria_id = c.id
                   WHERE p.activo = 1
                   ORDER BY pr.activo DESC, pr.id DESC";
$res_descuentos = $conn->query($sql_descuentos);
$lista_descuentos = [];
$total_activos = 0;
$total_expirados = 0;
$productos_con_promo_activa = [];
$mapa_promociones_js = [];

if ($res_descuentos) {
    while ($row = $res_descuentos->fetch_assoc()) {
        $es_exp = (!empty($row['fecha_fin']) && strtotime($row['fecha_fin']) < time());
        $esta_realmente_activo = ($row['activo'] == 1 && !$es_exp);
        
        $row['es_expirado'] = $es_exp;
        $row['esta_activo'] = $esta_realmente_activo;
        
        $lista_descuentos[] = $row;
        $mapa_promociones_js[$row['id']] = $row;
        
        if ($esta_realmente_activo) {
            $total_activos++;
            $productos_con_promo_activa[] = intval($row['producto_id']);
        } else {
            $total_expirados++;
        }
    }
}
$total_todos = count($lista_descuentos);

// Productos disponibles para aplicar descuento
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
?>

<main class="pt-24 pb-28 px-6 md:px-10 w-full">

    <!-- Encabezado Principal -->
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-6">
        <div>
            <h2 class="font-headline-md text-2xl sm:text-3xl text-on-surface font-semibold">Gestión de Descuentos</h2>
            <p class="font-body-md text-sm text-on-surface-variant mt-1">
                Controla los precios rebajados, ofertas festivas y promociones de tu catálogo.
            </p>
        </div>
        <button onclick="abrirModalDescuento()" type="button"
            class="inline-flex items-center gap-2 bg-primary text-on-primary px-6 py-2.5 rounded-full shadow-md hover:shadow-lg transition-all active:scale-95 text-xs font-semibold uppercase tracking-wider">
            <span class="material-symbols-outlined text-lg">add_circle</span>
            <span>Agregar Producto a Descuento</span>
        </button>
    </div>

    <!-- Barra de Búsqueda y Filtros -->
    <div class="bg-surface-container-low p-2.5 sm:p-3 rounded-2xl flex flex-col md:flex-row items-center gap-3 border border-outline-variant/30 mb-8 shadow-sm">
        
        <div class="relative flex-1 w-full">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-lg pointer-events-none">search</span>
            <input id="input-filtro-busqueda" onkeyup="filtrarDescuentos()"
                class="w-full pl-10 pr-9 py-2 bg-surface rounded-xl border border-outline-variant/40 focus:border-primary focus:ring-1 focus:ring-primary outline-none text-xs text-on-surface placeholder:text-stone-400 transition-all"
                placeholder="Buscar perfume, oferta o código..." type="text" />
            <button id="btn-limpiar-busqueda" onclick="limpiarBusqueda()" type="button" 
                class="absolute right-3 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface hidden" title="Limpiar búsqueda">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>

        <div class="flex items-center gap-2 w-full md:w-auto justify-between md:justify-end flex-wrap sm:flex-nowrap">
            <div class="relative min-w-[145px]">
                <select id="filtro-tipo-promo" onchange="filtrarDescuentos()"
                    class="appearance-none w-full bg-surface border border-outline-variant/40 rounded-xl pl-3 pr-8 py-2 text-xs text-on-surface outline-none focus:ring-1 focus:ring-primary cursor-pointer font-medium">
                    <option value="todos">Descuento: Todos</option>
                    <option value="PORCENTAJE">Porcentajes (%)</option>
                    <option value="MONTO_FIJO">Monto en Dinero (<?= $moneda ?>)</option>
                </select>
                <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-outline pointer-events-none text-base">expand_more</span>
            </div>

            <div class="flex bg-surface-container-high rounded-xl p-1 text-xs font-semibold">
                <button onclick="cambiarFiltroEstado('todos', this)"
                    class="btn-tab-filtro flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface text-primary shadow-sm transition-all">
                    <span>Todos</span>
                    <span class="bg-primary/10 text-primary text-[10px] px-1.5 py-0.2 rounded-full font-bold"><?= $total_todos; ?></span>
                </button>
                <button onclick="cambiarFiltroEstado('activos', this)"
                    class="btn-tab-filtro flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-on-surface-variant hover:bg-surface/50 transition-all">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Activos</span>
                    <span class="bg-emerald-100 text-emerald-800 text-[10px] px-1.5 py-0.2 rounded-full font-bold"><?= $total_activos; ?></span>
                </button>
                <button onclick="cambiarFiltroEstado('expirados', this)"
                    class="btn-tab-filtro flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-on-surface-variant hover:bg-surface/50 transition-all">
                    <span class="w-2 h-2 rounded-full bg-stone-400"></span>
                    <span>Vencidos</span>
                    <span class="bg-stone-200 text-stone-700 text-[10px] px-1.5 py-0.2 rounded-full font-bold"><?= $total_expirados; ?></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Grid Homogéneo de Tarjetas -->
    <div id="contenedor-grid-descuentos" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-6">
        <?php if (!empty($lista_descuentos)): ?>
            <?php foreach ($lista_descuentos as $item):
                $precio_base = floatval($item['precio_venta']);
                $val_desc = floatval($item['valor_descuento']);
                $tipo = $item['tipo_promocion'];

                if ($tipo === 'PORCENTAJE') {
                    $precio_final = $precio_base - ($precio_base * ($val_desc / 100));
                    $badge_texto = '-' . intval($val_desc) . '%';
                } else {
                    $precio_final = max(0, $precio_base - $val_desc);
                    $badge_texto = '-' . $moneda . number_format($val_desc, 2);
                }

                $img_prod = !empty($item['imagen_url']) ? '/Tienda_perfumenes/' . $item['imagen_url'] : 'https://via.placeholder.com/300';
                $fecha_inicio_fmt = !empty($item['fecha_inicio']) ? date('d/m/Y', strtotime($item['fecha_inicio'])) : 'Inmediato';
                $fecha_fin_fmt = !empty($item['fecha_fin']) ? date('d/m/Y', strtotime($item['fecha_fin'])) : 'Sin límite';

                $esta_activo = $item['esta_activo'];
                $es_expirado = $item['es_expirado'];
            ?>
                <div class="tarjeta-descuento-item bg-surface border border-outline-variant/30 rounded-2xl p-4 shadow-sm hover:shadow-md transition-all flex flex-col justify-between"
                    data-estado="<?= $esta_activo ? 'activos' : 'expirados' ?>"
                    data-tipo="<?= htmlspecialchars($item['tipo_promocion']); ?>"
                    data-search="<?= strtolower(htmlspecialchars($item['prod_nombre'] . ' ' . $item['sku'] . ' ' . $item['nombre'])) ?>">

                    <div>
                        <div class="relative h-44 rounded-xl overflow-hidden mb-3 bg-stone-50 border border-outline-variant/20 flex items-center justify-center p-3">
                            <img class="max-h-full max-w-full object-contain" src="<?= $img_prod; ?>" alt="<?= htmlspecialchars($item['prod_nombre']); ?>" />
                            <span class="absolute top-2.5 right-2.5 bg-primary text-on-primary font-bold text-[11px] px-2.5 py-0.5 rounded-full shadow-sm">
                                <?= $badge_texto; ?>
                            </span>
                            <?php if (!empty($item['categoria_nombre'])): ?>
                                <span class="absolute bottom-2.5 left-2.5 bg-surface/90 backdrop-blur-sm text-on-surface-variant font-medium text-[9px] uppercase px-2 py-0.5 rounded border border-outline-variant/20">
                                    <?= htmlspecialchars($item['categoria_nombre']); ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <span class="text-[10px] font-bold uppercase text-primary tracking-wider block truncate">
                            <?= htmlspecialchars($item['nombre'] ?: 'Descuento'); ?>
                        </span>

                        <h4 class="font-title-sm text-sm font-semibold text-on-surface truncate mt-0.5" title="<?= htmlspecialchars($item['prod_nombre']); ?>">
                            <?= htmlspecialchars($item['prod_nombre']); ?>
                        </h4>
                        <p class="text-[10px] text-on-surface-variant uppercase tracking-wider mt-0.5">SKU: <?= htmlspecialchars($item['sku']); ?></p>

                        <div class="mt-2.5 flex justify-between text-on-surface-variant text-[10px] border-t border-outline-variant/20 pt-2">
                            <span>Desde: <?= $fecha_inicio_fmt; ?></span>
                            <span>Hasta: <?= $fecha_fin_fmt; ?></span>
                        </div>

                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-base font-bold text-primary"><?= $moneda ?><?= number_format($precio_final, 2); ?></span>
                            <span class="text-xs text-outline line-through"><?= $moneda ?><?= number_format($precio_base, 2); ?></span>
                        </div>
                    </div>

                    <!-- Footer: Switch Seguro con Confirmación Bidireccional -->
                    <div class="mt-4 pt-3 border-t border-outline-variant/20 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <label class="relative inline-flex items-center cursor-pointer scale-90">
                                <input type="checkbox" <?= $esta_activo ? 'checked' : ''; ?>
                                    id="switch-promo-<?= $item['id']; ?>"
                                    onchange="gestionarSwitchPromo(<?= $item['id']; ?>, this)" class="sr-only peer" />
                                <div class="w-10 h-5 bg-outline-variant peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-primary"></div>
                            </label>
                            <span id="label-estado-<?= $item['id']; ?>" class="text-[11px] font-medium <?= $esta_activo ? 'text-primary' : 'text-stone-400'; ?>">
                                <?= $esta_activo ? 'Activa' : ($es_expirado ? 'Vencida' : 'Pausada'); ?>
                            </span>
                        </div>

                        <div class="flex items-center gap-1">
                            <button onclick="abrirModalEditarPorId(<?= $item['id']; ?>)" type="button"
                                class="p-1.5 text-on-surface-variant hover:text-primary rounded-lg transition-colors" title="Editar">
                                <span class="material-symbols-outlined text-lg">edit</span>
                            </button>
                            <button onclick="eliminarDescuento(<?= $item['id']; ?>)" type="button"
                                class="p-1.5 text-on-surface-variant hover:text-red-600 rounded-lg transition-colors" title="Eliminar">
                                <span class="material-symbols-outlined text-lg">delete</span>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-span-full py-16 text-center text-on-surface-variant text-sm bg-surface rounded-2xl border border-outline-variant/20">
                <span class="material-symbols-outlined text-4xl mb-2 text-outline">local_offer</span>
                <p>No hay descuentos ni promociones registradas.</p>
                <p class="text-xs text-stone-400 mt-1">Haz clic en <strong>Agregar Producto a Descuento</strong> para crear el primero.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- MODAL GESTIÓN DE DESCUENTO -->
<div id="modal-gestion-descuento" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
    <div onclick="cerrarModalDescuento()" class="absolute inset-0 bg-black/45 backdrop-blur-sm"></div>

    <div class="relative w-full max-w-xl md:max-w-4xl bg-surface rounded-3xl shadow-2xl border border-outline-variant/30 z-10 text-left overflow-hidden transition-all duration-300 max-h-[92vh] flex flex-col">

        <div class="relative h-28 md:h-32 w-full overflow-hidden bg-surface flex items-end px-6 sm:px-8 pb-3 flex-shrink-0">
            <img src="https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?q=80&w=1400&auto=format&fit=crop"
                alt="Fondo Perfumería"
                class="absolute inset-0 w-full h-full object-cover object-center opacity-70 select-none pointer-events-none">

            <div class="absolute inset-0 bg-gradient-to-r from-surface/95 via-surface/75 to-transparent"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-surface via-surface/50 to-transparent"></div>

            <button onclick="cerrarModalDescuento()" type="button"
                class="absolute top-4 right-4 z-20 w-8 h-8 rounded-full bg-surface/85 backdrop-blur-md flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface transition-all border border-outline-variant/30 shadow-sm">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>

            <div class="relative z-10">
                <div class="flex items-center gap-2 mb-1">
                    <h3 id="modal-titulo" class="text-xl sm:text-2xl font-bold text-on-surface tracking-tight drop-shadow-sm">Nueva Promoción</h3>
                    <span class="bg-primary/10 border border-primary/25 text-primary text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider flex items-center gap-1 shadow-sm bg-surface/70 backdrop-blur-sm">
                        <span class="material-symbols-outlined text-xs">local_offer</span>
                        <span>#PROMO-DESCUENTO</span>
                    </span>
                </div>
                <p class="text-xs text-on-surface-variant font-medium drop-shadow-sm">
                    Aplica rebajas directas por temporada o crea promociones especiales en tus fragancias.
                </p>
            </div>
        </div>

        <form id="form-descuento" onsubmit="guardarDescuento(event)" class="px-6 sm:px-8 pb-6 sm:pb-8 pt-4 overflow-y-auto flex-1 hide-scrollbar">
            <input type="hidden" id="form-promo-id" value="">

            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                
                <div class="md:col-span-4 bg-surface-container-low/80 p-4 rounded-2xl border border-outline-variant/30 flex flex-col items-center justify-between text-center min-h-[290px] shadow-sm">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400 block mb-1">Fragancia Seleccionada</span>
                    
                    <div class="w-36 h-36 bg-white rounded-2xl p-2 border border-outline-variant/20 flex items-center justify-center shadow-inner my-2">
                        <img id="prev-img-frasco" src="https://via.placeholder.com/200?text=Perfume" alt="Frasco" class="max-h-full max-w-full object-contain drop-shadow-md">
                    </div>

                    <div class="w-full">
                        <h5 id="prev-nombre-frasco" class="text-xs font-semibold text-on-surface truncate">Elige un perfume</h5>
                        <p id="prev-sku-frasco" class="text-[10px] text-on-surface-variant uppercase tracking-wider mt-0.5">SKU: ---</p>
                        <div class="mt-2 pt-2 border-t border-outline-variant/20 flex justify-between items-center text-[11px]">
                            <span class="text-stone-400">Precio Regular:</span>
                            <span id="prev-tag-precio" class="font-bold text-primary"><?= $moneda ?>0.00</span>
                        </div>
                    </div>
                </div>

                <div class="md:col-span-8 space-y-3.5">
                    <div id="campo-producto-contenedor">
                        <label class="text-[11px] uppercase font-bold text-on-surface-variant block mb-1">Perfume a Rebajar</label>
                        <select id="form-producto-id" required onchange="actualizarSeleccionProducto()"
                            class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-2.5 text-xs text-on-surface outline-none focus:ring-1 focus:ring-primary cursor-pointer truncate">
                            <option value="">Selecciona el perfume...</option>
                            <?php foreach ($productos_disponibles as $p):
                                $tiene_promo = in_array(intval($p['id']), $productos_con_promo_activa);
                                $img_item = !empty($p['imagen_url']) ? '/Tienda_perfumenes/' . $p['imagen_url'] : 'https://via.placeholder.com/150';
                            ?>
                                <option value="<?= $p['id']; ?>" 
                                    <?= $tiene_promo ? 'disabled class="text-stone-400 bg-stone-100"' : ''; ?>
                                    data-precio="<?= $p['precio_venta']; ?>"
                                    data-sku="<?= htmlspecialchars($p['sku']); ?>" 
                                    data-nombre="<?= htmlspecialchars($p['nombre']); ?>"
                                    data-img="<?= $img_item; ?>">
                                    <?= htmlspecialchars($p['nombre']); ?> (SKU: <?= htmlspecialchars($p['sku']); ?>) — <?= $moneda ?><?= number_format($p['precio_venta'], 2); ?> <?= $tiene_promo ? ' [Ya en Promoción]' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="text-[11px] uppercase font-bold text-on-surface-variant block mb-1">Motivo o Campaña</label>
                        <input type="text" id="form-promo-nombre" required
                            class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-2 text-xs text-on-surface outline-none focus:ring-1 focus:ring-primary"
                            placeholder="Ej: Día de las Madres, Especial Navideño, Oferta Especial..." />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="text-[11px] uppercase font-bold text-on-surface-variant block mb-1">Modalidad</label>
                            <select id="form-tipo-descuento" onchange="actualizarCalculoEnVivo()"
                                class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-2 text-xs text-on-surface outline-none focus:ring-1 focus:ring-primary cursor-pointer">
                                <option value="PORCENTAJE">Porcentaje (%)</option>
                                <option value="MONTO_FIJO">Monto en Dinero (<?= $moneda ?>)</option>
                            </select>
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-[11px] uppercase font-bold text-on-surface-variant">Valor</label>
                                <div class="flex items-center gap-1">
                                    <button type="button" onclick="aplicarAtajo(10)" class="px-1.5 py-0.5 rounded bg-surface-container-high hover:bg-primary hover:text-white text-[9px] font-bold text-on-surface transition-colors">-10%</button>
                                    <button type="button" onclick="aplicarAtajo(15)" class="px-1.5 py-0.5 rounded bg-surface-container-high hover:bg-primary hover:text-white text-[9px] font-bold text-on-surface transition-colors">-15%</button>
                                    <button type="button" onclick="aplicarAtajo(20)" class="px-1.5 py-0.5 rounded bg-surface-container-high hover:bg-primary hover:text-white text-[9px] font-bold text-on-surface transition-colors">-20%</button>
                                    <button type="button" onclick="aplicarAtajo(30)" class="px-1.5 py-0.5 rounded bg-surface-container-high hover:bg-primary hover:text-white text-[9px] font-bold text-on-surface transition-colors">-30%</button>
                                </div>
                            </div>
                            <input type="number" step="0.01" min="0.01" id="form-valor-descuento" required oninput="actualizarCalculoEnVivo()"
                                class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-2 text-xs text-on-surface outline-none focus:ring-1 focus:ring-primary font-semibold"
                                placeholder="Ej: 15" />
                        </div>
                    </div>

                    <div class="p-3 bg-surface-container-low/90 backdrop-blur-sm rounded-2xl border border-outline-variant/40 grid grid-cols-3 gap-2 text-center items-center shadow-sm">
                        <div>
                            <span class="text-stone-400 block text-[9px] uppercase font-bold tracking-wider">Precio Normal</span>
                            <span id="prev-precio-original" class="font-bold text-on-surface text-sm mt-0.5 block"><?= $moneda ?>0.00</span>
                        </div>
                        <div class="border-x border-outline-variant/30">
                            <span class="text-emerald-700 block text-[9px] uppercase font-bold tracking-wider">Ahorro Cliente</span>
                            <span id="prev-ahorro" class="font-bold text-emerald-700 text-sm mt-0.5 block"><?= $moneda ?>0.00</span>
                        </div>
                        <div>
                            <span class="text-primary block text-[9px] uppercase font-bold tracking-wider">Nuevo Precio</span>
                            <span id="prev-precio-final" class="font-bold text-primary text-base mt-0.5 block"><?= $moneda ?>0.00</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="text-[11px] uppercase font-bold text-on-surface-variant block mb-1">Fecha de Inicio</label>
                            <input type="date" id="form-fecha-inicio" required
                                class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-2 text-xs text-on-surface outline-none focus:ring-1 focus:ring-primary cursor-pointer" />
                        </div>
                        <div>
                            <label class="text-[11px] uppercase font-bold text-on-surface-variant block mb-1">Vencimiento (Opcional)</label>
                            <input type="date" id="form-fecha-fin"
                                class="w-full bg-surface-container-low border border-outline-variant rounded-xl px-4 py-2 text-xs text-on-surface outline-none focus:ring-1 focus:ring-primary cursor-pointer" />
                        </div>
                    </div>

                    <div class="pt-2 flex gap-3">
                        <button onclick="cerrarModalDescuento()" type="button"
                            class="w-1/2 py-2.5 rounded-xl bg-surface-container text-on-surface hover:bg-surface-container-high transition-colors font-semibold text-xs">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="w-1/2 py-2.5 rounded-xl bg-primary text-on-primary hover:bg-primary/90 transition-colors font-semibold text-xs shadow-md">
                            Guardar Descuento
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    const SIMBOLO_MONEDA = "<?= $moneda ?>";
    window.promocionesData = <?= json_encode($mapa_promociones_js); ?>;

    function actualizarSeleccionProducto() {
        const select = document.getElementById('form-producto-id');

        if (select.selectedIndex > 0) {
            const opt = select.options[select.selectedIndex];
            document.getElementById('prev-img-frasco').src = opt.getAttribute('data-img');
            document.getElementById('prev-nombre-frasco').innerText = opt.getAttribute('data-nombre');
            document.getElementById('prev-sku-frasco').innerText = 'SKU: ' + opt.getAttribute('data-sku');
            document.getElementById('prev-tag-precio').innerText = SIMBOLO_MONEDA + parseFloat(opt.getAttribute('data-precio')).toFixed(2);
        } else {
            document.getElementById('prev-img-frasco').src = 'https://via.placeholder.com/200?text=Perfume';
            document.getElementById('prev-nombre-frasco').innerText = 'Elige un perfume';
            document.getElementById('prev-sku-frasco').innerText = 'SKU: ---';
            document.getElementById('prev-tag-precio').innerText = SIMBOLO_MONEDA + '0.00';
        }
        actualizarCalculoEnVivo();
    }

    function aplicarAtajo(porcentaje) {
        document.getElementById('form-tipo-descuento').value = 'PORCENTAJE';
        document.getElementById('form-valor-descuento').value = porcentaje;
        actualizarCalculoEnVivo();
    }

    function actualizarCalculoEnVivo(precioForzado = null) {
        let precioBase = 0;
        const selectProd = document.getElementById('form-producto-id');

        if (precioForzado !== null) {
            precioBase = parseFloat(precioForzado) || 0;
        } else if (selectProd.selectedIndex > 0) {
            const opt = selectProd.options[selectProd.selectedIndex];
            precioBase = parseFloat(opt.getAttribute('data-precio')) || 0;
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
        document.getElementById('form-descuento').reset();
        document.getElementById('form-promo-id').value = '';
        document.getElementById('modal-titulo').innerText = 'Nueva Promoción';
        document.getElementById('campo-producto-contenedor').classList.remove('hidden');
        document.getElementById('form-producto-id').required = true;

        document.getElementById('form-fecha-inicio').value = new Date().toISOString().split('T')[0];

        actualizarSeleccionProducto();
        document.getElementById('modal-gestion-descuento').classList.remove('hidden');
        document.getElementById('modal-gestion-descuento').classList.add('flex');
    }

    function abrirModalEditarPorId(id) {
        const promoData = window.promocionesData[id];
        if (!promoData) return;

        document.getElementById('modal-titulo').innerText = 'Editar Promoción';
        document.getElementById('form-promo-id').value = promoData.id;

        document.getElementById('form-producto-id').value = promoData.producto_id;
        document.getElementById('campo-producto-contenedor').classList.add('hidden');
        document.getElementById('form-producto-id').required = false;

        document.getElementById('prev-img-frasco').src = promoData.imagen_url ? '/Tienda_perfumenes/' + promoData.imagen_url : 'https://via.placeholder.com/200?text=Perfume';
        document.getElementById('prev-nombre-frasco').innerText = promoData.prod_nombre;
        document.getElementById('prev-sku-frasco').innerText = 'SKU: ' + promoData.sku;
        document.getElementById('prev-tag-precio').innerText = SIMBOLO_MONEDA + parseFloat(promoData.precio_venta).toFixed(2);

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

        actualizarCalculoEnVivo(promoData.precio_venta);
        document.getElementById('modal-gestion-descuento').classList.remove('hidden');
        document.getElementById('modal-gestion-descuento').classList.add('flex');
    }

    function cerrarModalDescuento() {
        document.getElementById('modal-gestion-descuento').classList.add('hidden');
        document.getElementById('modal-gestion-descuento').classList.remove('flex');
    }

    // GESTIÓN DEL SWITCH CON CONFIRMACIÓN MODAL TANTO AL ACTIVAR COMO AL DESACTIVAR
    function gestionarSwitchPromo(id, checkbox) {
        const promoData = window.promocionesData[id];
        if (!promoData) return;

        const activando = checkbox.checked;
        const esVencido = promoData.es_expirado;

        if (activando) {
            checkbox.checked = false; // Mantener apagado hasta que confirme

            if (esVencido) {
                // Caso 1: Estaba vencida por fecha
                Swal.fire({
                    title: '<span style="font-size: 1.15rem; font-weight: bold;">Promoción Vencida</span>',
                    html: `<p style="font-size: 0.85rem; color: #555; margin-bottom: 0.5rem;">La oferta de <strong>${promoData.prod_nombre}</strong> ya llegó a su fecha límite.</p><p style="font-size: 0.82rem; color: #777;">¿Deseas editar su fecha de vigencia para renovarla o activarla inmediatamente sin límite de fecha?</p>`,
                    icon: 'warning',
                    showCancelButton: true,
                    showDenyButton: true,
                    confirmButtonText: '✏️ Editar y Renovar Fecha',
                    denyButtonText: '⚡ Activar sin límite',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#7b5455',
                    denyButtonColor: '#2b2b2b',
                    cancelButtonColor: '#9e9e9e'
                }).then((res) => {
                    if (res.isConfirmed) {
                        abrirModalEditarPorId(id);
                    } else if (res.isDenied) {
                        // Activar sin fecha límite en el backend
                        fetch('../../controllers/guardar_promocion.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                id: promoData.id,
                                producto_id: promoData.producto_id,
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
                // Caso 2: Estaba pausada normal
                Swal.fire({
                    title: '¿Activar Descuento?',
                    text: `La fragancia "${promoData.prod_nombre}" se publicará con precio rebajado en la tienda web y caja inmediatamente.`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#7b5455',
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
            // Caso 3: Desactivar / Pausar con Confirmación
            checkbox.checked = true; // Mantener encendido hasta que confirme
            Swal.fire({
                title: '¿Pausar Promoción?',
                text: `La fragancia "${promoData.prod_nombre}" volverá a su precio regular y ya no se mostrará como rebajada.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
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
                const label = document.getElementById('label-estado-' + id);
                if (label) {
                    label.innerText = activo ? 'Activa' : 'Pausada';
                    label.className = 'text-[11px] font-medium ' + (activo ? 'text-primary' : 'text-stone-400');
                }
                if (window.promocionesData[id]) {
                    window.promocionesData[id].esta_activo = activo;
                    window.promocionesData[id].es_expirado = false;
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

        if (!idVal && !productoVal) {
            Swal.fire({
                icon: 'warning',
                title: 'Atención',
                text: 'Por favor selecciona una fragancia.',
                confirmButtonColor: '#7b5455'
            });
            return;
        }

        const payload = {
            id: idVal,
            producto_id: productoVal,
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
                    confirmButtonColor: '#7b5455'
                }).then(() => location.reload());
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Regla de Negocio',
                    text: data.message || 'No se pudo registrar la oferta.',
                    confirmButtonColor: '#7b5455'
                });
            }
        })
        .catch(error => {
            Swal.fire({
                icon: 'error',
                title: 'Error de Comunicación',
                text: error.message,
                confirmButtonColor: '#7b5455'
            });
        });
    }

    function eliminarDescuento(id) {
        Swal.fire({
            title: '¿Quitar este descuento?',
            text: 'La fragancia volverá a su precio habitual inmediatamente.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#7b5455',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sí, quitar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('../../controllers/eliminar_promocion.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        location.reload();
                    } else {
                        Swal.fire('Error', 'No se pudo eliminar el descuento.', 'error');
                    }
                });
            }
        });
    }

    let filtroEstadoActual = 'todos';

    function cambiarFiltroEstado(estado, btn) {
        document.querySelectorAll('.btn-tab-filtro').forEach(b => {
            b.classList.remove('bg-surface', 'text-primary', 'shadow-sm');
            b.classList.add('text-on-surface-variant');
        });
        btn.classList.add('bg-surface', 'text-primary', 'shadow-sm');
        btn.classList.remove('text-on-surface-variant');

        filtroEstadoActual = estado;
        filtrarDescuentos();
    }

    function filtrarDescuentos() {
        const queryInput = document.getElementById('input-filtro-busqueda');
        const query = queryInput.value.toLowerCase().trim();
        const tipoSeleccionado = document.getElementById('filtro-tipo-promo').value;
        const tarjetas = document.querySelectorAll('.tarjeta-descuento-item');
        const btnLimpiar = document.getElementById('btn-limpiar-busqueda');

        if (query.length > 0) {
            btnLimpiar.classList.remove('hidden');
        } else {
            btnLimpiar.classList.add('hidden');
        }

        tarjetas.forEach(card => {
            const estadoCard = card.getAttribute('data-estado');
            const tipoCard = card.getAttribute('data-tipo');
            const searchData = card.getAttribute('data-search');

            const matchTexto = (query === '' || searchData.includes(query));
            const matchEstado = (filtroEstadoActual === 'todos' || estadoCard === filtroEstadoActual);
            const matchTipo = (tipoSeleccionado === 'todos' || tipoCard === tipoSeleccionado);

            card.classList.toggle('hidden', !(matchTexto && matchEstado && matchTipo));
        });
    }

    function limpiarBusqueda() {
        const queryInput = document.getElementById('input-filtro-busqueda');
        queryInput.value = '';
        filtrarDescuentos();
        queryInput.focus();
    }
</script>

<?php include 'includes/footer.php'; ?>