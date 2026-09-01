<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';

// Conexión a la base de datos
include '../../config/conexion.php';

// Consultar la configuración general (Modo Manual vs Automático)
$res_config = $conn->query("SELECT * FROM configuracion_web WHERE id = 1");
if ($res_config && $res_config->num_rows > 0) {
    $config_web = $res_config->fetch_assoc();
    $modo_actual = $config_web['modo_bestsellers'];
} else {
    // Si la tabla está vacía, forzar modo manual por defecto
    $config_web = ['modo_bestsellers' => 'manual', 'minimo_ventas_bestseller' => 3];
    $modo_actual = 'manual';
}
?>

<!-- Main Content Canvas -->
<main class="pt-24 pb-32 px-8 w-full">
    <div class="max-w-7xl mx-auto space-y-12">
        <!-- Page Title Section -->
        <section class="flex flex-col gap-2">
            <h2 class="font-display-lg text-display-lg text-primary">Configuración de Inicio</h2>
            <p class="font-body-lg text-body-lg text-on-surface-variant max-w-2xl">
                Personaliza la experiencia de tus clientes gestionando las colecciones destacadas en la página principal.
            </p>
        </section>

        <!-- ========================================================= -->
        <!-- SECCIÓN: GESTIONAR NUEVOS INGRESOS                        -->
        <!-- ========================================================= -->
        <section class="space-y-6">
            <?php
            // Consulta ordenada de A-Z para Nuevos Ingresos
            $sql_nuevos = "SELECT * FROM productos WHERE destacado_nuevo = 1 AND activo = 1 ORDER BY nombre ASC";
            $res_nuevos = $conn->query($sql_nuevos);
            $productos_nuevos = [];
            if ($res_nuevos) {
                while ($r = $res_nuevos->fetch_assoc()) {
                    $productos_nuevos[] = $r;
                }
            }
            $total_nuevos = count($productos_nuevos);
            $paginas_nuevos = array_chunk($productos_nuevos, 8); // Dividir en páginas de 8 (4 cols x 2 filas)
            ?>

            <div class="flex items-center justify-between border-b border-outline-variant pb-4">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-primary" data-icon="new_releases">new_releases</span>
                    <h3 class="font-headline-md text-headline-md text-on-surface">Gestionar Nuevos Ingresos</h3>
                    <button onclick="abrirModalAgregar('nuevo')" class="flex items-center justify-center w-8 h-8 rounded-full bg-primary-container/30 text-primary hover:bg-primary-container transition-colors ml-2" title="Agregar a Nuevos Ingresos">
                        <span class="material-symbols-outlined text-xl">add</span>
                    </button>
                </div>
                <span class="text-label-caps font-label-caps text-secondary uppercase tracking-widest">
                    <?= $total_nuevos ?> Productos Activos
                </span>
            </div>

            <!-- CONTENEDOR DE PÁGINAS NUEVOS INGRESOS -->
            <div id="contenedor-paginas-nuevos" class="relative">
                <?php if ($total_nuevos > 0) : ?>
                    <?php foreach ($paginas_nuevos as $indexPag => $grupo8) : ?>
                        <!-- PÁGINA (4 Columnas x 2 Filas = 8 Productos) -->
                        <div class="pagina-nuevos grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6 transition-all duration-300 <?= $indexPag > 0 ? 'hidden' : '' ?>" data-pagina="<?= $indexPag ?>">
                            <?php foreach ($grupo8 as $prod_home) :
                                $imagen_prod = !empty($prod_home['imagen_url']) ? '/Tienda_perfumenes/' . $prod_home['imagen_url'] : 'https://via.placeholder.com/300';
                            ?>
                                <div id="card-prod-<?= $prod_home['id']; ?>" class="relative bg-white rounded-xl overflow-hidden shadow-sm group border border-rose-50/50 flex flex-col justify-between">
                                    <!-- Botón X para eliminar -->
                                    <button onclick="quitarDelHome(<?= $prod_home['id']; ?>, 'nuevo')" class="absolute top-2 right-2 flex items-center justify-center w-8 h-8 rounded-full bg-surface-bright/80 hover:bg-red-500 hover:text-white text-on-surface shadow transition-colors z-10" title="Quitar de Inicio">
                                        <span class="material-symbols-outlined text-sm">close</span>
                                    </button>

                                    <div class="relative h-44 overflow-hidden">
                                        <img class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" src="<?= $imagen_prod; ?>" alt="<?= htmlspecialchars($prod_home['nombre']); ?>" />
                                    </div>

                                    <div class="p-4 space-y-3 flex-1 flex flex-col justify-between">
                                        <div>
                                            <h4 class="font-title-sm text-title-sm text-on-surface text-base truncate" title="<?= htmlspecialchars($prod_home['nombre']); ?>">
                                                <?= htmlspecialchars($prod_home['nombre']); ?>
                                            </h4>

                                            <!-- SKU Y PRECIO -->
                                            <div class="flex items-center justify-between mt-1">
                                                <p class="font-label-caps text-stone-400 text-[10px]">SKU: <?= htmlspecialchars($prod_home['sku']); ?></p>
                                                <p class="font-bold text-sm text-primary">$<?= number_format($prod_home['precio_venta'], 2); ?></p>
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-between pt-2 border-t border-stone-100">
                                            <span class="font-body-md text-on-surface-variant text-xs">Mostrar en Inicio</span>
                                            <label class="relative inline-flex items-center cursor-pointer scale-90">
                                                <input type="checkbox" <?= $prod_home['destacado_nuevo'] ? 'checked' : ''; ?> onchange="cambiarEstadoHome(<?= $prod_home['id']; ?>, 'nuevo', this.checked)" class="sr-only peer" />
                                                <div class="w-11 h-6 bg-surface-container-highest rounded-full peer peer-checked:after:translate-x-full peer-checked:bg-primary-container after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all"></div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>

                    <!-- BOTONES DE PAGINACIÓN -->
                    <?php if (count($paginas_nuevos) > 1) : ?>
                        <div class="flex justify-center items-center gap-4 pt-6">
                            <button onclick="cambiarPagina('nuevos', -1)" class="p-2 rounded-full bg-surface-container hover:bg-surface-container-high transition-colors">
                                <span class="material-symbols-outlined">chevron_left</span>
                            </button>
                            <span id="label-pagina-nuevos" class="text-sm font-medium text-on-surface-variant">Página 1 de <?= count($paginas_nuevos) ?></span>
                            <button onclick="cambiarPagina('nuevos', 1)" class="p-2 rounded-full bg-surface-container hover:bg-surface-container-high transition-colors">
                                <span class="material-symbols-outlined">chevron_right</span>
                            </button>
                        </div>
                    <?php endif; ?>

                <?php else : ?>
                    <div class="py-8 text-center text-on-surface-variant text-sm">
                        No hay productos agregados en esta sección. Haz clic en el botón <strong>+</strong> para añadir uno.
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- SECCIÓN: GESTIONAR BEST SELLERS                           -->
        <!-- ========================================================= -->
        <section class="space-y-6">
            <?php
            // Lógica según el modo seleccionado (Manual vs Automático)
            if ($modo_actual === 'automatico') {
                $min_ventas = intval($config_web['minimo_ventas_bestseller'] ?? 3);

                // Modo automático: Excluye manuales (destacado_bestseller = 0) y los ocultados (ocultar_bestseller_auto = 0)
                $sql_bestsellers = "SELECT p.*, SUM(dv.cantidad) as total_vendido 
                            FROM productos p 
                            INNER JOIN detalle_ventas dv ON p.id = dv.producto_id 
                            WHERE p.activo = 1 
                              AND p.stock_actual > 0 
                              AND p.destacado_bestseller = 0 
                              AND p.ocultar_bestseller_auto = 0 
                            GROUP BY p.id 
                            HAVING total_vendido >= {$min_ventas} 
                            ORDER BY total_vendido DESC, p.nombre ASC";
            } else {
                // Modo manual
                $sql_bestsellers = "SELECT * FROM productos 
                            WHERE destacado_bestseller = 1 
                              AND activo = 1 
                            ORDER BY nombre ASC";
            }

            $res_bestsellers = $conn->query($sql_bestsellers);
            $productos_bestsellers = [];
            if ($res_bestsellers) {
                while ($r = $res_bestsellers->fetch_assoc()) {
                    $productos_bestsellers[] = $r;
                }
            }
            $total_bestsellers = count($productos_bestsellers);
            $paginas_bestsellers = array_chunk($productos_bestsellers, 8); // Dividir en páginas de 8 (4 cols x 2 filas)
            ?>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-outline-variant pb-4 gap-4">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-primary" data-icon="star">star</span>
                    <h3 class="font-headline-md text-headline-md text-on-surface">Gestionar Best Sellers</h3>

                    <!-- Botón + (Solo visible si está en modo manual) -->
                    <?php if ($modo_actual === 'manual'): ?>
                        <button onclick="abrirModalAgregar('bestseller')" class="flex items-center justify-center w-8 h-8 rounded-full bg-primary-container/30 text-primary hover:bg-primary-container transition-colors ml-2" title="Agregar a Best Sellers">
                            <span class="material-symbols-outlined text-xl">add</span>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- SELECTOR DE MODO MANUAL / AUTOMÁTICO -->
                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-3 bg-surface-container-low px-3.5 py-1.5 rounded-2xl border border-outline-variant/10">
                        <span class="text-xs font-semibold text-on-surface-variant">Modo:</span>
                        <label class="flex items-center gap-1.5 cursor-pointer text-xs font-medium">
                            <input type="radio" name="modo_bestseller" value="manual"
                                <?= $modo_actual === 'manual' ? 'checked' : ''; ?>
                                onchange="cambiarModoBestSeller('manual')" class="accent-primary">
                            Manual
                        </label>
                        <label class="flex items-center gap-1.5 cursor-pointer text-xs font-medium">
                            <input type="radio" name="modo_bestseller" value="automatico"
                                <?= $modo_actual === 'automatico' ? 'checked' : ''; ?>
                                onchange="cambiarModoBestSeller('automatico')" class="accent-primary">
                            Automático
                        </label>
                    </div>

                    <span class="text-label-caps font-label-caps text-secondary uppercase tracking-widest whitespace-nowrap">
                        <?= $total_bestsellers ?> Productos <?= $modo_actual === 'automatico' ? 'Detectados' : 'Activos' ?>
                    </span>
                </div>
            </div>

            <!-- CONTENEDOR DE PÁGINAS BEST SELLERS -->
            <div id="contenedor-paginas-bestsellers" class="relative">
                <?php if ($total_bestsellers > 0) : ?>
                    <?php foreach ($paginas_bestsellers as $indexPag => $grupo8) : ?>
                        <!-- PÁGINA (4 Columnas x 2 Filas = 8 Productos) -->
                        <div class="pagina-bestsellers grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6 transition-all duration-300 <?= $indexPag > 0 ? 'hidden' : '' ?>" data-pagina="<?= $indexPag ?>">
                            <?php foreach ($grupo8 as $best_home) :
                                $img_best = !empty($best_home['imagen_url']) ? '/Tienda_perfumenes/' . $best_home['imagen_url'] : 'https://via.placeholder.com/300';
                            ?>
                                <div id="card-best-<?= $best_home['id']; ?>" class="relative bg-white/60 backdrop-blur-md rounded-2xl p-4 shadow-sm border border-white/60 flex flex-col justify-between">

                                    <!-- Botón X para eliminar (Solo en modo manual) -->
                                    <?php if ($modo_actual === 'manual'): ?>
                                        <button onclick="quitarDelHome(<?= $best_home['id']; ?>, 'bestseller')" class="absolute top-2 right-2 flex items-center justify-center w-8 h-8 rounded-full bg-white/80 hover:bg-red-500 hover:text-white text-on-surface shadow transition-colors z-10" title="Quitar de Best Sellers">
                                            <span class="material-symbols-outlined text-sm">close</span>
                                        </button>
                                    <?php endif; ?>

                                    <div class="relative h-40 rounded-xl overflow-hidden mb-3">
                                        <img class="w-full h-full object-cover transition-transform duration-700 hover:scale-110" src="<?= $img_best; ?>" alt="<?= htmlspecialchars($best_home['nombre']); ?>" />
                                    </div>

                                    <div class="space-y-2 flex-1 flex flex-col justify-between">
                                        <div>
                                            <h5 class="font-title-sm text-title-sm text-on-surface font-semibold text-base truncate" title="<?= htmlspecialchars($best_home['nombre']); ?>">
                                                <?= htmlspecialchars($best_home['nombre']); ?>
                                            </h5>

                                            <!-- SKU Y PRECIO -->
                                            <div class="flex items-center justify-between mt-1">
                                                <span class="text-xs font-label-caps text-stone-500 uppercase">SKU: <?= htmlspecialchars($best_home['sku']); ?></span>
                                                <span class="font-bold text-sm text-primary">$<?= number_format($best_home['precio_venta'], 2); ?></span>
                                            </div>
                                        </div>

                                        <!-- INTERRUPTOR MOSTRAR EN INICIO HABILITADO EN AMBOS MODOS -->
                                        <div class="flex items-center justify-between pt-2 border-t border-stone-200/50">
                                            <span class="font-body-md text-on-surface-variant text-xs">Mostrar en Inicio</span>
                                            <label class="relative inline-flex items-center cursor-pointer scale-90">
                                                <input type="checkbox"
                                                    <?= ($modo_actual === 'automatico')
                                                        ? ($best_home['ocultar_bestseller_auto'] == 0 ? 'checked' : '')
                                                        : ($best_home['destacado_bestseller'] == 1 ? 'checked' : ''); ?>
                                                    onchange="cambiarEstadoHome(<?= $best_home['id']; ?>, 'bestseller', this.checked)"
                                                    class="sr-only peer" />
                                                <div class="w-11 h-6 bg-surface-container-highest rounded-full peer peer-checked:after:translate-x-full peer-checked:bg-primary-container after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all"></div>
                                            </label>
                                        </div>

                                    </div>

                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>

                    <!-- BOTONES DE PAGINACIÓN BEST SELLERS -->
                    <?php if (count($paginas_bestsellers) > 1) : ?>
                        <div class="flex justify-center items-center gap-4 pt-6">
                            <button onclick="cambiarPagina('bestseller', -1)" class="p-2 rounded-full bg-surface-container hover:bg-surface-container-high transition-colors">
                                <span class="material-symbols-outlined">chevron_left</span>
                            </button>
                            <span id="label-pagina-bestseller" class="text-sm font-medium text-on-surface-variant">Página 1 de <?= count($paginas_bestsellers) ?></span>
                            <button onclick="cambiarPagina('bestseller', 1)" class="p-2 rounded-full bg-surface-container hover:bg-surface-container-high transition-colors">
                                <span class="material-symbols-outlined">chevron_right</span>
                            </button>
                        </div>
                    <?php endif; ?>

                <?php else : ?>
                    <div class="py-8 text-center text-on-surface-variant text-sm">
                        <?= $modo_actual === 'automatico' ? 'No se detectaron ventas suficientes en el sistema todavía.' : 'No hay productos agregados en Best Sellers. Haz clic en el botón <strong>+</strong> para añadir uno.' ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>

<!-- ========================================================= -->
<!-- MODAL AGREGAR PRODUCTOS A SECCIONES                       -->
<!-- ========================================================= -->
<div id="modalAgregarProducto" class="hidden fixed inset-0 z-50 items-center justify-center">

    <!-- Fondo desenfocado -->
    <div onclick="cerrarModalAgregar()" class="absolute inset-0 bg-on-background/40 backdrop-blur-sm"></div>

    <!-- CARD -->
    <main class="relative z-20 flex flex-col bg-surface-bright rounded-[28px] shadow-[0_30px_60px_rgba(123,84,85,0.12)] w-[92%] max-w-xl max-h-[90vh] overflow-hidden animate-slide-up">

        <!-- HEADER CON BANNER -->
        <div class="relative h-28 shrink-0 w-full overflow-hidden">
            <img class="w-full h-full object-cover"
                src="https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?q=80&w=1000&auto=format&fit=crop">
            <div class="absolute inset-0 bg-gradient-to-b from-black/20 via-transparent to-surface-bright"></div>

            <!-- Botón cerrar -->
            <button onclick="cerrarModalAgregar()"
                class="absolute top-3 right-3 flex items-center justify-center w-10 h-10 rounded-full bg-surface-bright/80 hover:bg-surface-bright backdrop-blur-md text-on-surface-variant transition-transform active:scale-95 shadow z-10">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <!-- TÍTULO Y DESCRIPCIÓN (FUERA DE LA FOTO) -->
        <div class="px-6 pt-3">
            <h3 id="modal_titulo_seccion" class="font-headline-sm text-xl font-bold text-on-surface">Agregar a Nuevos Ingresos</h3>
            <p class="text-xs text-on-surface-variant mt-0.5">Selecciona los productos que deseas mostrar en esta sección.</p>
        </div>

        <!-- BUSCADOR -->
        <div class="px-6 pt-3">
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-2.5 text-on-surface-variant text-xl">search</span>
                <input type="text" id="buscar_producto_modal" onkeyup="filtrarProductosModal()" placeholder="Buscar por nombre o SKU..." class="w-full pl-10 pr-4 py-2.5 bg-surface-container-low text-on-surface rounded-xl text-sm border-none focus:ring-2 focus:ring-primary outline-none">
            </div>
        </div>

        <!-- BODY LISTA DE PRODUCTOS -->
        <div class="flex-1 overflow-y-auto px-6 py-4 space-y-3 custom-scrollbar max-h-[380px]" id="lista_productos_modal">
            <?php
            $min_ventas_cfg = intval($config_web['minimo_ventas_bestseller'] ?? 3);

            // Consultamos productos y calculamos ventas
            $sql_prod_modal = "SELECT p.*, c.nombre as categoria_nombre,
                              COALESCE(SUM(dv.cantidad), 0) as total_vendido
                       FROM productos p 
                       LEFT JOIN categorias c ON p.categoria_id = c.id 
                       LEFT JOIN detalle_ventas dv ON p.id = dv.producto_id
                       GROUP BY p.id
                       ORDER BY p.nombre ASC";
            $res_prod_modal = $conn->query($sql_prod_modal);

            if ($res_prod_modal && $res_prod_modal->num_rows > 0) :
                while ($prod = $res_prod_modal->fetch_assoc()) :
                    $img_modal = !empty($prod['imagen_url']) ? '/Tienda_perfumenes/' . $prod['imagen_url'] : 'https://via.placeholder.com/150';
                    $es_activo = ($prod['activo'] == 1);

                    // Calificación automática y estado Best Seller
                    $califica_por_ventas = ($prod['total_vendido'] >= $min_ventas_cfg && $prod['stock_actual'] > 0 && $prod['ocultar_bestseller_auto'] == 0);
                    $ya_es_bestseller = ($prod['destacado_bestseller'] == 1 || ($modo_actual === 'automatico' && $califica_por_ventas)) ? 1 : 0;
            ?>
                    <label id="item-modal-<?= $prod['id']; ?>"
                        data-activo="<?= $prod['activo']; ?>"
                        data-nuevo="<?= $prod['destacado_nuevo']; ?>"
                        data-bestseller="<?= $ya_es_bestseller; ?>"
                        class="item-producto-modal flex items-center justify-between p-3.5 bg-surface-container-low rounded-2xl transition-all border border-outline-variant/10">

                        <div class="flex items-center gap-3">
                            <img src="<?= $img_modal; ?>" class="w-12 h-12 rounded-xl object-cover">
                            <div>
                                <p class="font-title-sm text-sm font-semibold text-on-surface text-prod-nombre">
                                    <?= htmlspecialchars($prod['nombre']); ?>
                                    <span class="badge-estado-modal text-[11px] font-normal italic ml-1"></span>
                                </p>
                                <p class="text-xs text-on-surface-variant">SKU: <?= htmlspecialchars($prod['sku']); ?> | $<?= number_format($prod['precio_venta'], 2); ?></p>
                            </div>
                        </div>

                        <input type="checkbox"
                            value="<?= $prod['id']; ?>"
                            class="chk-producto w-5 h-5 accent-primary rounded">
                    </label>
            <?php
                endwhile;
            endif;
            ?>
        </div>

        <!-- FOOTER -->
        <div class="border-t border-outline-variant/20 p-5 bg-surface-bright flex gap-3">
            <button onclick="cerrarModalAgregar()" class="w-1/2 py-3 rounded-xl bg-surface-container text-on-surface hover:bg-surface-container-high transition-colors font-medium">
                Cancelar
            </button>
            <button onclick="guardarProductosSeleccionados()" class="w-1/2 py-3 rounded-xl bg-primary text-white hover:bg-primary/90 transition-colors font-medium shadow-md">
                Agregar Seleccionados
            </button>
        </div>

    </main>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="../../assets/js/confi_web.js"></script>

<?php include 'includes/footer.php'; ?>