<?php
include 'includes/auth.php';
include("../../config/conexion.php");

// Proteger acceso exclusivo para Super Administrador (Enmanuel Serrano)
if (!esSuperAdmin($conn)) {
    header('Location: dashboard.php');
    exit;
}

include 'includes/head.php';
include 'includes/menu.php';
require_once("../../controllers/optimizar_imagenes.php");

$inventario = obtenerInventarioImagenesProductos($conn);
$items      = $inventario['items'];
$resumen    = $inventario['resumen'];
$soporte    = $inventario['soporte'];
$huerfanas  = escanearImagenesHuerfanas($conn);
?>

<!-- ======================= CONTENEDOR PRINCIPAL ======================= -->
<main class="pt-24 pb-32 px-6 sm:px-8 w-full max-w-7xl mx-auto space-y-6">

    <!-- ======================= CABECERA Y DIAGNÓSTICO DEL SERVIDOR ======================= -->
    <div class="bg-white/75 backdrop-blur-md p-6 rounded-3xl border border-rose-200/80 shadow-xs space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="w-11 h-11 rounded-2xl bg-gradient-to-br from-rose-100 to-pink-100 border border-rose-200 flex items-center justify-center text-rose-700 shrink-0 shadow-2xs">
                    <i class="ph-duotone ph-images text-2xl"></i>
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-serif text-2xl font-bold text-noir">Control y Optimización de Imágenes</h2>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-950 text-amber-300 text-[10px] font-bold uppercase tracking-wider">
                            <i class="ph-fill ph-crown text-xs"></i>
                            Solo Soporte Técnico
                        </span>
                    </div>
                    <p class="text-xs text-zinc-500 font-medium mt-0.5">
                        Supervisa el peso de las fotos de productos/variantes, convierte formatos pesados a WebP/AVIF y mantén el hosting liviano y veloz.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" onclick="abrirModalHuerfanas()" id="btn-limpiar-huerfanas-opt"
                    class="px-4 py-2.5 rounded-2xl bg-white hover:bg-amber-50 text-amber-700 border border-amber-200 font-bold text-xs shadow-2xs flex items-center gap-2 active:scale-95 transition-all cursor-pointer">
                    <i class="ph-bold ph-broom text-base"></i>
                    <span>Huérfanas (<span id="badge-huerfanas-count"><?= intval($huerfanas['huerfanas_count'] ?? 0) ?></span>)</span>
                </button>
                <button type="button" onclick="optimizarPendientesEnLote()" id="btn-optimizar-lote"
                    <?= !$soporte['gd_activo'] ? 'disabled' : '' ?>
                    class="px-5 py-2.5 rounded-2xl bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-700 hover:to-pink-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold text-xs shadow-md shadow-rose-500/20 flex items-center gap-2 active:scale-95 transition-all cursor-pointer">
                    <i class="ph-bold ph-magic-wand text-base"></i>
                    <span>Optimizar Pendientes / Pesadas</span>
                </button>
            </div>
        </div>

        <!-- Barra de Diagnóstico Técnico del Servidor -->
        <div class="pt-3 border-t border-rose-100 flex flex-wrap items-center justify-between gap-2.5 text-[11px]">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-zinc-100 text-zinc-700 border border-zinc-200 font-bold">
                    <i class="ph-bold ph-code text-zinc-500"></i>
                    PHP <?= htmlspecialchars($soporte['php_version']) ?>
                </span>

                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-bold border <?= $soporte['gd_activo'] ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' ?>">
                    <span class="w-1.5 h-1.5 rounded-full <?= $soporte['gd_activo'] ? 'bg-emerald-500' : 'bg-red-500' ?>"></span>
                    PHP GD: <?= $soporte['gd_activo'] ? 'Activo' : 'Desactivado' ?>
                </span>

                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-bold border <?= $soporte['webp'] ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' ?>">
                    <i class="ph-bold <?= $soporte['webp'] ? 'ph-check-circle' : 'ph-warning-circle' ?>"></i>
                    WebP: <?= $soporte['webp'] ? 'Soportado' : 'No disponible' ?>
                </span>

                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-bold border <?= $soporte['avif'] ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-zinc-100 text-zinc-500 border-zinc-200' ?>">
                    <i class="ph-bold <?= $soporte['avif'] ? 'ph-check-circle' : 'ph-info' ?>"></i>
                    AVIF: <?= $soporte['avif'] ? 'Soportado' : 'No compilado en este servidor' ?>
                </span>
            </div>

            <?php if ($soporte['gd_activo'] && $soporte['webp']): ?>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-semibold">
                    <i class="ph-fill ph-sparkle text-rose-500"></i>
                    Auto-optimización silenciosa activa al subir productos nuevos (JPG/PNG → WebP)
                </span>
            <?php else: ?>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-semibold">
                    <i class="ph-bold ph-warning text-amber-600"></i>
                    Auto-optimización en pausa: habilita la extensión PHP GD para comprimir fotos
                </span>
            <?php endif; ?>
        </div>

        <?php if (!$soporte['gd_activo']): ?>
            <div class="p-3.5 rounded-2xl bg-amber-50/80 border border-amber-200 text-xs text-amber-900 flex items-start gap-3">
                <i class="ph-duotone ph-wrench text-xl text-amber-600 shrink-0 mt-0.5"></i>
                <div class="space-y-1">
                    <p class="font-bold">¿Cómo activar PHP GD en 30 segundos?</p>
                    <p class="text-[11px] text-amber-800 leading-relaxed">
                        <strong>En XAMPP (local):</strong> Abre el Panel de Control de XAMPP → botón <strong>Config</strong> de Apache → <strong>PHP (php.ini)</strong> → busca <code>;extension=gd</code>, quítale el punto y coma para dejarlo como <code>extension=gd</code>, guarda y reinicia Apache.<br>
                        <strong>En cPanel / iFastNet (hosting):</strong> Entra a <strong>Select PHP Version</strong> → pestaña <strong>Extensions</strong> → marca la casilla <code>gd</code>.
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- ======================= TARJETAS DE MÉTRICAS ======================= -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Imágenes Vinculadas -->
        <div class="bg-white/80 backdrop-blur-xs p-5 rounded-3xl border border-rose-200/70 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-rose-50 border border-rose-100 flex items-center justify-center text-rose-600 shrink-0">
                <i class="ph-duotone ph-image text-2xl"></i>
            </div>
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400 block">Fotos Vinculadas</span>
                <span id="kpi-total-registros" class="text-2xl font-black text-noir"><?= intval($resumen['total_registros']) ?></span>
                <span class="text-[10px] text-zinc-500 block"><span id="kpi-total-archivos"><?= intval($resumen['total_archivos']) ?></span> archivos únicos</span>
            </div>
        </div>

        <!-- Peso Total en Disco -->
        <div class="bg-white/80 backdrop-blur-xs p-5 rounded-3xl border border-rose-200/70 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 shrink-0">
                <i class="ph-duotone ph-hard-drive text-2xl"></i>
            </div>
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400 block">Peso Total Catálogo</span>
                <span id="kpi-peso-total" class="text-2xl font-black text-noir"><?= htmlspecialchars($resumen['total_formateado']) ?></span>
                <span class="text-[10px] text-indigo-600 font-semibold block">En uploads/productos/</span>
            </div>
        </div>

        <!-- Imágenes Pesadas -->
        <div class="bg-white/80 backdrop-blur-xs p-5 rounded-3xl border border-rose-200/70 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600 shrink-0">
                <i class="ph-duotone ph-warning-octagon text-2xl"></i>
            </div>
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400 block">Pesadas (≥ 250 KB)</span>
                <span id="kpi-pesadas" class="text-2xl font-black text-amber-700"><?= intval($resumen['pesadas_count']) ?></span>
                <span class="text-[10px] text-zinc-500 block">Prioridad de optimización</span>
            </div>
        </div>

        <!-- Sin Optimizar (JPG/PNG) -->
        <div class="bg-white/80 backdrop-blur-xs p-5 rounded-3xl border border-rose-200/70 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                <i class="ph-duotone ph-leaf text-2xl"></i>
            </div>
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400 block">En JPG / PNG</span>
                <span id="kpi-no-optimizadas" class="text-2xl font-black text-emerald-700"><?= intval($resumen['no_optimizadas_count']) ?></span>
                <span class="text-[10px] text-emerald-600 font-semibold block">Ahorro est.: ~<span id="kpi-ahorro-est"><?= htmlspecialchars($resumen['ahorro_estimado_fmt']) ?></span></span>
            </div>
        </div>
    </div>

    <!-- ======================= CONFIGURACIÓN DE CONVERSIÓN Y FILTROS ======================= -->
    <div class="bg-white/75 backdrop-blur-md p-5 rounded-3xl border border-rose-200/80 shadow-xs space-y-4">
        <!-- Fila 1: Parámetros de Conversión -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-4 border-b border-rose-100">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
                <!-- Formato Destino -->
                <div>
                    <label for="opt-formato" class="block text-[10px] font-extrabold uppercase tracking-wider text-rose-900 mb-1">
                        Formato de Salida
                    </label>
                    <select id="opt-formato" <?= !$soporte['gd_activo'] ? 'disabled' : '' ?> class="w-full bg-white border border-rose-200 rounded-xl px-3.5 py-2.5 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer disabled:bg-zinc-100 disabled:text-zinc-400 disabled:cursor-not-allowed">
                        <?php if (!$soporte['gd_activo']): ?>
                            <option value="" selected>Habilita PHP GD para elegir formato</option>
                        <?php else: ?>
                            <?php if ($soporte['webp']): ?>
                                <option value="webp" selected>WebP (Recomendado · Universal)</option>
                            <?php endif; ?>
                            <?php if ($soporte['avif']): ?>
                                <option value="avif">AVIF (Máxima compresión)</option>
                            <?php else: ?>
                                <option value="avif" disabled>AVIF (No soportado por este PHP GD)</option>
                            <?php endif; ?>
                            <?php if ($soporte['jpg']): ?>
                                <option value="jpg">JPG Comprimido (Compatibilidad clásica)</option>
                            <?php endif; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Calidad -->
                <div>
                    <label for="opt-calidad" class="block text-[10px] font-extrabold uppercase tracking-wider text-rose-900 mb-1">
                        Nivel de Calidad
                    </label>
                    <select id="opt-calidad" class="w-full bg-white border border-rose-200 rounded-xl px-3.5 py-2.5 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                        <option value="78">78% — Compresión fuerte (máximo ahorro)</option>
                        <option value="86" selected>86% — Alta nitidez (Recomendado · sin pérdida visible)</option>
                        <option value="92">92% — Máxima fidelidad visual</option>
                    </select>
                </div>

                <!-- Resolución Máxima -->
                <div>
                    <label for="opt-max-lado" class="block text-[10px] font-extrabold uppercase tracking-wider text-rose-900 mb-1">
                        Tamaño Máximo (px)
                    </label>
                    <select id="opt-max-lado" class="w-full bg-white border border-rose-200 rounded-xl px-3.5 py-2.5 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                        <option value="900">900 px (Súper rápido en móvil)</option>
                        <option value="1200" selected>1200 px (Ideal catálogo web)</option>
                        <option value="1600">1600 px (Zoom de alta resolución)</option>
                        <option value="0">Mantener resolución original</option>
                    </select>
                </div>
            </div>

            <!-- Botón Optimizar Seleccionadas -->
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" id="btn-optimizar-seleccionadas" onclick="optimizarSeleccionadas()" disabled
                    class="w-full lg:w-auto px-4 py-2.5 rounded-xl bg-noir hover:bg-zinc-800 disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold text-xs flex items-center justify-center gap-2 shadow-xs transition-all cursor-pointer active:scale-95">
                    <i class="ph-bold ph-lightning text-amber-300 text-sm"></i>
                    <span>Optimizar Seleccionadas (<span id="contador-seleccionadas">0</span>)</span>
                </button>
            </div>
        </div>

        <!-- Fila 2: Buscador y Filtros de Tabla -->
        <div class="flex flex-col md:flex-row items-center gap-3">
            <div class="relative flex-1 w-full">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">search</span>
                <input type="text" id="buscar-imagen-prod" placeholder="Buscar por perfume, variante, SKU o nombre de archivo..."
                    class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
            </div>

            <select id="filtro-formato-img" class="w-full md:w-auto bg-white border border-rose-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                <option value="todos">Todos los formatos</option>
                <option value="no_moderno">Solo JPG / PNG (Sin optimizar)</option>
                <option value="jpg">Solo JPG</option>
                <option value="png">Solo PNG</option>
                <option value="webp">Solo WEBP</option>
                <option value="avif">Solo AVIF</option>
            </select>

            <select id="filtro-peso-img" class="w-full md:w-auto bg-white border border-rose-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                <option value="todos">Todos los pesos</option>
                <option value="pesada">Pesadas (≥ 250 KB)</option>
                <option value="media">Medianas (100–250 KB)</option>
                <option value="liviana">Livianas (&lt; 100 KB)</option>
            </select>

            <select id="orden-img" class="w-full md:w-auto bg-white border border-rose-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                <option value="peso_desc">Más pesadas primero</option>
                <option value="peso_asc">Más livianas primero</option>
                <option value="nombre_asc">Nombre A–Z</option>
            </select>
        </div>
    </div>

    <!-- ======================= TABLA DE IMÁGENES ASOCIADAS ======================= -->
    <div class="frosted-card rounded-3xl overflow-hidden shadow-xs bg-white/80 border border-rose-200/80">
        <div class="overflow-x-auto">
            <table id="tabla-imagenes-opt" class="w-full text-left text-xs">
                <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-[11px] border-b border-rose-200">
                    <tr>
                        <th class="py-3.5 px-4 w-10 text-center">
                            <input type="checkbox" id="check-todas-img" class="rounded accent-rose-600 w-4 h-4 cursor-pointer" title="Seleccionar visibles">
                        </th>
                        <th class="py-3.5 px-4">Imagen / Archivo</th>
                        <th class="py-3.5 px-4">Producto / Variante Asociada</th>
                        <th class="py-3.5 px-4 text-center">Formato</th>
                        <th class="py-3.5 px-4 text-center">Resolución</th>
                        <th class="py-3.5 px-4 text-center">Peso Real</th>
                        <th class="py-3.5 px-4 text-center">Acción</th>
                    </tr>
                </thead>
                <tbody id="tbody-imagenes-opt" class="divide-y divide-rose-100 text-noir">
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="7" class="py-14 text-center text-zinc-500">
                                <i class="ph-duotone ph-images text-4xl text-rose-300 mb-2 block"></i>
                                No hay imágenes asociadas a productos o variantes en <code>uploads/</code>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $idx => $it):
                            $urlPreview = BASE_PATH . '/' . ltrim($it['ruta_relativa'], '/') . ($it['mtime'] ? ('?v=' . $it['mtime']) : '');
                            $badgePesoClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                            if ($it['tamano_bytes'] >= 512000) {
                                $badgePesoClass = 'bg-red-50 text-red-700 border-red-200';
                            } elseif ($it['tamano_bytes'] >= 256000) {
                                $badgePesoClass = 'bg-amber-50 text-amber-700 border-amber-200';
                            } elseif (!$it['existe']) {
                                $badgePesoClass = 'bg-zinc-100 text-zinc-500 border-zinc-200';
                            }

                            $badgeFmtClass = $it['es_moderno']
                                ? 'bg-indigo-50 text-indigo-700 border-indigo-200'
                                : 'bg-rose-50 text-rose-700 border-rose-200';
                            if (!$it['existe']) $badgeFmtClass = 'bg-zinc-100 text-zinc-500 border-zinc-200';
                            $optReg = $it['opt_registro'] ?? null;
                        ?>
                            <tr class="fila-imagen-opt hover:bg-rose-50/40 transition-colors"
                                data-ruta="<?= htmlspecialchars($it['ruta_relativa']) ?>"
                                data-titulo="<?= htmlspecialchars($it['nombre']) ?>"
                                data-preview-url="<?= htmlspecialchars($urlPreview) ?>"
                                data-info="<?= htmlspecialchars($it['formato'] . ' · ' . $it['tamano_formateado'] . ' · ' . $it['dimensiones']) ?>"
                                data-nombre="<?= htmlspecialchars(strtolower($it['nombre'])) ?>"
                                data-search="<?= htmlspecialchars(strtolower($it['nombre'] . ' ' . $it['sku'] . ' ' . $it['archivo'] . ' ' . $it['formato'])) ?>"
                                data-formato="<?= htmlspecialchars($it['formato_clave']) ?>"
                                data-moderno="<?= $it['es_moderno'] ? '1' : '0' ?>"
                                data-nivel="<?= htmlspecialchars($it['nivel_peso']) ?>"
                                data-bytes="<?= intval($it['tamano_bytes']) ?>"
                                data-ancho="<?= intval($it['ancho']) ?>"
                                data-alto="<?= intval($it['alto']) ?>"
                                data-opt-formato="<?= htmlspecialchars($optReg['formato'] ?? '') ?>"
                                data-opt-calidad="<?= isset($optReg['calidad']) ? intval($optReg['calidad']) : '' ?>"
                                data-opt-max-lado="<?= isset($optReg['max_lado']) ? intval($optReg['max_lado']) : '' ?>"
                                data-existe="<?= $it['existe'] ? '1' : '0' ?>">

                                <td class="py-3.5 px-4 text-center">
                                    <?php if ($it['existe']): ?>
                                        <input type="checkbox" class="check-fila-img rounded accent-rose-600 w-4 h-4 cursor-pointer"
                                            value="<?= htmlspecialchars($it['ruta_relativa']) ?>">
                                    <?php else: ?>
                                        <span class="text-zinc-300">—</span>
                                    <?php endif; ?>
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-3">
                                        <div onclick="abrirVisorDesdeFila(this)"
                                            title="Clic para inspeccionar con zoom"
                                            class="w-12 h-12 rounded-2xl bg-white border border-rose-200 overflow-hidden shrink-0 flex items-center justify-center p-1 cursor-zoom-in hover:ring-2 hover:ring-rose-300 transition shadow-2xs">
                                            <?php if ($it['existe']): ?>
                                                <img src="<?= htmlspecialchars($urlPreview) ?>" alt="<?= htmlspecialchars($it['nombre']) ?>" loading="lazy" class="img-thumb-opt w-full h-full object-contain">
                                            <?php else: ?>
                                                <i class="ph-bold ph-image-broken text-zinc-400 text-lg"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="lbl-archivo font-mono text-[11px] font-bold text-noir block truncate max-w-[210px]" title="<?= htmlspecialchars($it['archivo']) ?>">
                                                <?= htmlspecialchars($it['archivo']) ?>
                                            </span>
                                            <span class="text-[10px] text-zinc-400 block truncate max-w-[210px]">
                                                <?= htmlspecialchars(dirname($it['ruta_relativa'])) ?>/
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold text-noir text-xs truncate max-w-[250px]" title="<?= htmlspecialchars($it['nombre']) ?>">
                                                <?= htmlspecialchars($it['nombre']) ?>
                                            </span>
                                            <?php if ($it['tipo'] === 'variante'): ?>
                                                <span class="px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 border border-purple-200 text-[9px] font-extrabold uppercase">Variante</span>
                                            <?php else: ?>
                                                <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 text-[9px] font-extrabold uppercase">Producto</span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-[10px] text-zinc-500 font-mono">SKU: <?= htmlspecialchars($it['sku']) ?></span>
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 text-center">
                                    <span class="lbl-formato inline-flex items-center px-2.5 py-1 rounded-full border text-[10px] font-extrabold tracking-wider uppercase <?= $badgeFmtClass ?>">
                                        <?= htmlspecialchars($it['formato']) ?>
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 text-center">
                                    <span class="lbl-dimensiones font-mono text-[11px] text-zinc-600 font-semibold">
                                        <?= htmlspecialchars($it['dimensiones']) ?>
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 text-center">
                                    <span class="lbl-peso inline-flex items-center gap-1 px-2.5 py-1 rounded-full border text-[11px] font-extrabold <?= $badgePesoClass ?>">
                                        <?= htmlspecialchars($it['tamano_formateado']) ?>
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 text-center">
                                    <?php if ($it['existe'] && $soporte['gd_activo']): ?>
                                        <button type="button" onclick="optimizarImagenIndividual(this)"
                                            class="btn-opt-row px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-[11px] inline-flex items-center gap-1.5 shadow-xs transition-all cursor-pointer active:scale-95">
                                            <i class="ph-bold ph-arrows-in-simple text-xs"></i>
                                            <span>Optimizar</span>
                                        </button>
                                    <?php else: ?>
                                        <span class="text-[10px] text-zinc-400 italic"><?= !$it['existe'] ? 'Archivo faltante' : 'GD inactivo' ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="px-6 py-3.5 bg-rose-50/30 border-t border-rose-100 flex items-center justify-between text-[11px] font-semibold text-zinc-600">
            <span>Mostrando <strong id="conteo-visibles" class="text-rose-700"><?= count($items) ?></strong> de <strong class="text-noir"><?= count($items) ?></strong> imágenes vinculadas</span>
            <span class="text-zinc-400">Al convertir una imagen, la BD se actualiza y el archivo anterior se elimina automáticamente</span>
        </div>
    </div>

</main>

<!-- ======================= MODAL: GESTOR DE IMÁGENES HUÉRFANAS ======================= -->
<div id="modal-huerfanas" class="hidden fixed inset-0 z-[99] items-center justify-center p-4 bg-noir/60 backdrop-blur-sm">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-4xl w-full shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        <!-- Header -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-rose-50/50 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-700 border border-amber-200 flex items-center justify-center text-xl shadow-2xs">
                    <i class="ph-duotone ph-broom"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-lg text-noir leading-tight">Imágenes Huérfanas (Sin Uso en BD)</h3>
                    <p id="modal-huerfanas-subtitulo" class="text-xs text-zinc-500 mt-0.5">
                        Selecciona cuáles archivos deseas eliminar y cuáles conservar.
                    </p>
                </div>
            </div>
            <button type="button" onclick="cerrarModalHuerfanas()" class="w-9 h-9 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-lg"></i>
            </button>
        </div>

        <!-- Barra de filtros y selección rápida -->
        <div class="px-6 py-3.5 bg-white border-b border-rose-100 flex flex-col sm:flex-row items-center gap-2.5 shrink-0">
            <div class="relative flex-1 w-full">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400 text-base">search</span>
                <input type="text" id="buscar-huerfana" placeholder="Buscar por nombre de archivo o carpeta..."
                    class="w-full pl-9 pr-3 py-2 bg-rose-50/30 border border-rose-200 rounded-xl text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
            </div>

            <select id="filtro-carpeta-huerfana" class="w-full sm:w-auto bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs font-semibold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                <option value="todas">Todas las carpetas</option>
            </select>

            <div class="flex items-center gap-1.5 w-full sm:w-auto justify-end shrink-0">
                <button type="button" onclick="seleccionarTodasHuerfanas(true)"
                    class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-bold transition cursor-pointer">
                    Marcar todas
                </button>
                <button type="button" onclick="seleccionarTodasHuerfanas(false)"
                    class="px-3 py-2 rounded-xl bg-white hover:bg-zinc-50 text-zinc-600 border border-zinc-200 text-[11px] font-bold transition cursor-pointer">
                    Desmarcar
                </button>
            </div>
        </div>

        <!-- Grid de imágenes huérfanas -->
        <div id="contenedor-grid-huerfanas" class="flex-1 overflow-y-auto p-6 bg-rose-50/20">
            <div class="py-12 text-center text-xs text-zinc-400">
                <i class="ph-bold ph-spinner animate-spin text-2xl text-rose-500 mb-2 block"></i>
                Escaneando carpeta uploads/...
            </div>
        </div>

        <!-- Footer del Modal -->
        <div class="px-6 py-4 bg-rose-50/50 border-t border-rose-100 flex flex-col sm:flex-row items-center justify-between gap-3 shrink-0">
            <div class="text-xs text-zinc-600 font-semibold">
                <strong id="huerfanas-sel-count" class="text-rose-700">0</strong> seleccionada(s) ·
                Espacio a liberar: <strong id="huerfanas-sel-peso" class="text-emerald-700">0 B</strong>
            </div>

            <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                <button type="button" onclick="cerrarModalHuerfanas()"
                    class="px-5 py-2.5 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 font-bold text-xs uppercase tracking-wider transition cursor-pointer">
                    Cerrar
                </button>
                <button type="button" id="btn-eliminar-huerfanas-sel" onclick="eliminarHuerfanasSeleccionadas()" disabled
                    class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold text-xs uppercase tracking-wider shadow-md shadow-rose-500/20 inline-flex items-center gap-2 transition cursor-pointer active:scale-95">
                    <i class="ph-bold ph-trash text-sm"></i>
                    <span>Eliminar Seleccionadas</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ======================= MODAL: VISOR INTERACTIVO CON ZOOM Y ARRASTRE ======================= -->
<div id="modal-visor-zoom" class="hidden fixed inset-0 z-[110] flex-col bg-noir/90 backdrop-blur-md select-none">
    <!-- Barra superior -->
    <div class="px-4 sm:px-6 py-3 bg-noir/95 border-b border-white/10 flex flex-wrap items-center justify-between gap-3 shrink-0 text-white">
        <div class="min-w-0 flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-rose-600/20 border border-rose-400/30 text-rose-300 flex items-center justify-center shrink-0">
                <i class="ph-bold ph-magnifying-glass-plus text-lg"></i>
            </div>
            <div class="min-w-0">
                <h4 id="visor-zoom-titulo" class="font-serif font-bold text-sm sm:text-base text-white truncate max-w-[240px] sm:max-w-md">Inspector de Imagen</h4>
                <p id="visor-zoom-info" class="text-[11px] text-zinc-400 font-mono truncate">—</p>
            </div>
        </div>

        <!-- Controles de Zoom y Fondo -->
        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
            <!-- Controles de zoom -->
            <div class="inline-flex items-center bg-white/10 border border-white/15 rounded-xl p-1 gap-1">
                <button type="button" onclick="ajustarZoomVisor(-0.5)" title="Alejar (-)" class="w-7 h-7 rounded-lg hover:bg-white/15 text-white flex items-center justify-center cursor-pointer transition">
                    <i class="ph-bold ph-minus text-xs"></i>
                </button>
                <span id="visor-zoom-porcentaje" class="px-2 text-[11px] font-mono font-bold text-amber-300 min-w-[48px] text-center">100%</span>
                <button type="button" onclick="ajustarZoomVisor(0.5)" title="Acercar (+)" class="w-7 h-7 rounded-lg hover:bg-white/15 text-white flex items-center justify-center cursor-pointer transition">
                    <i class="ph-bold ph-plus text-xs"></i>
                </button>
            </div>

            <!-- Accesos rápidos de zoom -->
            <div class="hidden md:inline-flex items-center bg-white/10 border border-white/15 rounded-xl p-1 gap-1 text-[10px] font-bold">
                <button type="button" onclick="fijarZoomVisor(1)" class="px-2 py-1 rounded-lg hover:bg-white/15 text-zinc-200 cursor-pointer transition">100%</button>
                <button type="button" onclick="fijarZoomVisor(2)" class="px-2 py-1 rounded-lg hover:bg-white/15 text-zinc-200 cursor-pointer transition">200%</button>
                <button type="button" onclick="fijarZoomVisor(3.5)" class="px-2 py-1 rounded-lg hover:bg-white/15 text-zinc-200 cursor-pointer transition">350%</button>
            </div>

            <!-- Selector de fondo para inspeccionar bordes/transparencia -->
            <div class="inline-flex items-center bg-white/10 border border-white/15 rounded-xl p-1 gap-1 text-[10px] font-bold">
                <button type="button" onclick="cambiarFondoVisor('cuadricula')" id="btn-bg-cuadricula" title="Fondo cuadrícula (transparencia)" class="px-2 py-1 rounded-lg bg-rose-600 text-white cursor-pointer transition">Transp.</button>
                <button type="button" onclick="cambiarFondoVisor('claro')" id="btn-bg-claro" title="Fondo blanco" class="px-2 py-1 rounded-lg hover:bg-white/15 text-zinc-200 cursor-pointer transition">Claro</button>
                <button type="button" onclick="cambiarFondoVisor('oscuro')" id="btn-bg-oscuro" title="Fondo oscuro" class="px-2 py-1 rounded-lg hover:bg-white/15 text-zinc-200 cursor-pointer transition">Oscuro</button>
            </div>

            <!-- Botón cerrar -->
            <button type="button" onclick="cerrarVisorZoom()" title="Cerrar (Esc)" class="w-9 h-9 rounded-xl bg-rose-600 hover:bg-rose-500 text-white flex items-center justify-center cursor-pointer transition shadow-sm">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>
    </div>

    <!-- Área interactiva de zoom y arrastre -->
    <div id="visor-zoom-stage"
        class="flex-1 relative overflow-hidden flex items-center justify-center cursor-grab active:cursor-grabbing"
        style="touch-action: none; background-color: #f3f4f6; background-image: linear-gradient(45deg, #e5e7eb 25%, transparent 25%), linear-gradient(-45deg, #e5e7eb 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #e5e7eb 75%), linear-gradient(-45deg, transparent 75%, #e5e7eb 75%); background-size: 20px 20px; background-position: 0 0, 0 10px, 10px -10px, -10px 0px;">
        <img id="visor-zoom-img" src="" alt="Vista ampliada" draggable="false"
            class="max-w-[88vw] max-h-[76vh] object-contain pointer-events-none will-change-transform transition-transform duration-75 ease-out shadow-xl">
    </div>

    <!-- Barra inferior de ayuda -->
    <div class="px-4 py-2 bg-noir/95 border-t border-white/10 text-center text-[11px] text-zinc-400 shrink-0">
        Usa la <strong class="text-zinc-200">rueda del mouse</strong> o los botones <strong class="text-zinc-200">+ / −</strong> para hacer zoom (hasta 500%) ·
        <strong class="text-zinc-200">Arrastra la imagen</strong> para revisar todos los bordes y detalles ·
        <strong class="text-zinc-200">Doble clic</strong> para acercar o restablecer.
    </div>
</div>

<script>
const BASE_PATH_OPT = <?= json_encode(BASE_PATH) ?>;
const SOPORTE_GD = <?= json_encode($soporte) ?>;

function formatearBytesJS(bytes) {
    bytes = Math.max(0, Number(bytes) || 0);
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
    if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return bytes + ' B';
}

/* ==========================================================================
   VISOR INTERACTIVO DE IMÁGENES CON ZOOM (100%–500%) Y ARRASTRE LIBRE (PAN)
   ========================================================================== */
const visorState = {
    scale: 1,
    tx: 0,
    ty: 0,
    dragging: false,
    startX: 0,
    startY: 0,
    pinchDist: 0,
    pinchScale: 1
};

function aplicarTransformVisor(conTransicion = false) {
    const img = document.getElementById('visor-zoom-img');
    const lbl = document.getElementById('visor-zoom-porcentaje');
    const stage = document.getElementById('visor-zoom-stage');
    if (!img) return;

    if (visorState.scale <= 1) {
        visorState.scale = 1;
        visorState.tx = 0;
        visorState.ty = 0;
    }

    img.style.transition = conTransicion ? 'transform 140ms ease-out' : 'none';
    img.style.transform = `translate3d(${visorState.tx}px, ${visorState.ty}px, 0) scale(${visorState.scale})`;
    if (lbl) lbl.textContent = `${Math.round(visorState.scale * 100)}%`;
    if (stage) {
        stage.style.cursor = visorState.scale > 1
            ? (visorState.dragging ? 'grabbing' : 'grab')
            : 'zoom-in';
    }
}

function fijarZoomVisor(nuevoScale) {
    const clamped = Math.max(1, Math.min(5, Number(nuevoScale) || 1));
    if (clamped === 1) {
        visorState.tx = 0;
        visorState.ty = 0;
    } else if (visorState.scale > 0) {
        const factor = clamped / visorState.scale;
        visorState.tx *= factor;
        visorState.ty *= factor;
    }
    visorState.scale = clamped;
    aplicarTransformVisor(true);
}

function ajustarZoomVisor(delta) {
    fijarZoomVisor(Math.round((visorState.scale + delta) * 100) / 100);
}

function cambiarFondoVisor(modo) {
    const stage = document.getElementById('visor-zoom-stage');
    if (!stage) return;

    ['cuadricula', 'claro', 'oscuro'].forEach(m => {
        const b = document.getElementById(`btn-bg-${m}`);
        if (!b) return;
        b.className = (m === modo)
            ? 'px-2 py-1 rounded-lg bg-rose-600 text-white cursor-pointer transition'
            : 'px-2 py-1 rounded-lg hover:bg-white/15 text-zinc-200 cursor-pointer transition';
    });

    if (modo === 'claro') {
        stage.style.backgroundImage = 'none';
        stage.style.backgroundColor = '#ffffff';
    } else if (modo === 'oscuro') {
        stage.style.backgroundImage = 'none';
        stage.style.backgroundColor = '#09090b';
    } else {
        stage.style.backgroundColor = '#f3f4f6';
        stage.style.backgroundImage = 'linear-gradient(45deg, #e5e7eb 25%, transparent 25%), linear-gradient(-45deg, #e5e7eb 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #e5e7eb 75%), linear-gradient(-45deg, transparent 75%, #e5e7eb 75%)';
        stage.style.backgroundSize = '20px 20px';
        stage.style.backgroundPosition = '0 0, 0 10px, 10px -10px, -10px 0px';
    }
}

function verImagenAmpliada(src, titulo, info) {
    const modal = document.getElementById('modal-visor-zoom');
    const img   = document.getElementById('visor-zoom-img');
    const tEl   = document.getElementById('visor-zoom-titulo');
    const iEl   = document.getElementById('visor-zoom-info');
    if (!modal || !img) return;

    img.src = src;
    img.alt = titulo || 'Imagen';
    if (tEl) tEl.textContent = titulo || 'Inspector de Imagen';
    if (iEl) iEl.textContent = info || '';

    visorState.scale = 1;
    visorState.tx = 0;
    visorState.ty = 0;
    visorState.dragging = false;
    aplicarTransformVisor(false);

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function abrirVisorDesdeFila(el) {
    const tr = el.closest('tr.fila-imagen-opt');
    if (!tr || tr.dataset.existe !== '1') return;
    verImagenAmpliada(tr.dataset.previewUrl, tr.dataset.titulo, tr.dataset.info);
}

function cerrarVisorZoom() {
    const modal = document.getElementById('modal-visor-zoom');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function initEventosVisorZoom() {
    const stage = document.getElementById('visor-zoom-stage');
    if (!stage) return;

    // Rueda del mouse para zoom suave hacia el punto donde está el cursor
    stage.addEventListener('wheel', (e) => {
        e.preventDefault();
        const factor = e.deltaY < 0 ? 1.18 : (1 / 1.18);
        const nuevaEscala = Math.max(1, Math.min(5, visorState.scale * factor));
        if (nuevaEscala === visorState.scale) return;

        if (nuevaEscala === 1) {
            visorState.tx = 0;
            visorState.ty = 0;
        } else {
            const rect = stage.getBoundingClientRect();
            const cx = e.clientX - (rect.left + rect.width / 2);
            const cy = e.clientY - (rect.top + rect.height / 2);
            const ratio = nuevaEscala / visorState.scale;
            visorState.tx = cx - (cx - visorState.tx) * ratio;
            visorState.ty = cy - (cy - visorState.ty) * ratio;
        }
        visorState.scale = nuevaEscala;
        aplicarTransformVisor(false);
    }, { passive: false });

    // Doble clic alterna 100% <-> 250%
    stage.addEventListener('dblclick', (e) => {
        if (visorState.scale > 1.1) {
            fijarZoomVisor(1);
        } else {
            const rect = stage.getBoundingClientRect();
            const cx = e.clientX - (rect.left + rect.width / 2);
            const cy = e.clientY - (rect.top + rect.height / 2);
            visorState.scale = 2.5;
            visorState.tx = -cx * 1.5;
            visorState.ty = -cy * 1.5;
            aplicarTransformVisor(true);
        }
    });

    // Arrastrar con mouse (pan)
    stage.addEventListener('mousedown', (e) => {
        if (e.button !== 0 || visorState.scale <= 1) return;
        visorState.dragging = true;
        visorState.startX = e.clientX - visorState.tx;
        visorState.startY = e.clientY - visorState.ty;
        aplicarTransformVisor(false);
    });

    window.addEventListener('mousemove', (e) => {
        if (!visorState.dragging) return;
        visorState.tx = e.clientX - visorState.startX;
        visorState.ty = e.clientY - visorState.startY;
        aplicarTransformVisor(false);
    });

    window.addEventListener('mouseup', () => {
        if (!visorState.dragging) return;
        visorState.dragging = false;
        aplicarTransformVisor(false);
    });

    // Soporte táctil (arrastre 1 dedo + pellizco 2 dedos)
    stage.addEventListener('touchstart', (e) => {
        if (e.touches.length === 1 && visorState.scale > 1) {
            visorState.dragging = true;
            visorState.startX = e.touches[0].clientX - visorState.tx;
            visorState.startY = e.touches[0].clientY - visorState.ty;
        } else if (e.touches.length === 2) {
            visorState.dragging = false;
            const dx = e.touches[0].clientX - e.touches[1].clientX;
            const dy = e.touches[0].clientY - e.touches[1].clientY;
            visorState.pinchDist = Math.hypot(dx, dy);
            visorState.pinchScale = visorState.scale;
        }
    }, { passive: true });

    stage.addEventListener('touchmove', (e) => {
        if (e.touches.length === 1 && visorState.dragging) {
            e.preventDefault();
            visorState.tx = e.touches[0].clientX - visorState.startX;
            visorState.ty = e.touches[0].clientY - visorState.startY;
            aplicarTransformVisor(false);
        } else if (e.touches.length === 2 && visorState.pinchDist > 0) {
            e.preventDefault();
            const dx = e.touches[0].clientX - e.touches[1].clientX;
            const dy = e.touches[0].clientY - e.touches[1].clientY;
            const dist = Math.hypot(dx, dy);
            visorState.scale = Math.max(1, Math.min(5, visorState.pinchScale * (dist / visorState.pinchDist)));
            aplicarTransformVisor(false);
        }
    }, { passive: false });

    stage.addEventListener('touchend', () => {
        visorState.dragging = false;
        visorState.pinchDist = 0;
    });

    // Atajos de teclado cuando el visor está abierto
    document.addEventListener('keydown', (e) => {
        const modal = document.getElementById('modal-visor-zoom');
        if (!modal || modal.classList.contains('hidden')) return;
        if (e.key === 'Escape') cerrarVisorZoom();
        else if (e.key === '+' || e.key === '=') ajustarZoomVisor(0.5);
        else if (e.key === '-') ajustarZoomVisor(-0.5);
        else if (e.key === '0') fijarZoomVisor(1);
    });
}

function obtenerOpcionesOpt() {
    return {
        formato: document.getElementById('opt-formato')?.value || 'webp',
        calidad: document.getElementById('opt-calidad')?.value || '86',
        max_lado: document.getElementById('opt-max-lado')?.value || '1200'
    };
}

function aplicarFiltrosYOrden() {
    const q       = (document.getElementById('buscar-imagen-prod')?.value || '').trim().toLowerCase();
    const fmt     = document.getElementById('filtro-formato-img')?.value || 'todos';
    const peso    = document.getElementById('filtro-peso-img')?.value || 'todos';
    const orden   = document.getElementById('orden-img')?.value || 'peso_desc';
    const tbody   = document.getElementById('tbody-imagenes-opt');
    if (!tbody) return;

    const filas = Array.from(tbody.querySelectorAll('tr.fila-imagen-opt'));

    filas.sort((a, b) => {
        if (orden === 'peso_asc') return Number(a.dataset.bytes) - Number(b.dataset.bytes);
        if (orden === 'nombre_asc') return (a.dataset.nombre || '').localeCompare(b.dataset.nombre || '');
        return Number(b.dataset.bytes) - Number(a.dataset.bytes);
    });

    let visibles = 0;
    filas.forEach(tr => {
        tbody.appendChild(tr);

        const matchQ = !q || (tr.dataset.search || '').includes(q);
        let matchFmt = true;
        if (fmt === 'no_moderno') {
            matchFmt = (tr.dataset.moderno === '0' && tr.dataset.existe === '1');
        } else if (fmt !== 'todos') {
            matchFmt = (tr.dataset.formato === fmt);
        }

        let matchPeso = true;
        if (peso !== 'todos') {
            matchPeso = (tr.dataset.nivel === peso);
        }

        if (matchQ && matchFmt && matchPeso) {
            tr.style.display = '';
            visibles++;
        } else {
            tr.style.display = 'none';
        }
    });

    const elVis = document.getElementById('conteo-visibles');
    if (elVis) elVis.textContent = String(visibles);
    actualizarContadorSeleccionadas();
}

function actualizarContadorSeleccionadas() {
    const checks = Array.from(document.querySelectorAll('.check-fila-img:checked'));
    const rutasUnicas = new Set(checks.map(c => c.value));
    const count = rutasUnicas.size;
    const span = document.getElementById('contador-seleccionadas');
    const btn  = document.getElementById('btn-optimizar-seleccionadas');
    if (span) span.textContent = String(count);
    if (btn) btn.disabled = (count === 0 || !SOPORTE_GD.gd_activo);
}

function recalcularKPIsEnVista() {
    const filas = Array.from(document.querySelectorAll('tr.fila-imagen-opt'));
    const vistos = new Map();
    let pesadas = 0;
    let noOpt   = 0;
    let totalBytes = 0;
    let ahorroEst  = 0;

    filas.forEach(tr => {
        if (tr.dataset.existe !== '1') return;
        const ruta = (tr.dataset.ruta || '').toLowerCase();
        if (vistos.has(ruta)) return;
        const b = Number(tr.dataset.bytes || 0);
        const esMod = tr.dataset.moderno === '1';
        vistos.set(ruta, b);
        totalBytes += b;
        if (b >= 256000) pesadas++;
        if (!esMod) {
            noOpt++;
            if (b > 60000) ahorroEst += Math.round(b * 0.65);
        } else if (b >= 256000) {
            ahorroEst += Math.round(b * 0.45);
        }
    });

    const elPeso = document.getElementById('kpi-peso-total');
    const elPes  = document.getElementById('kpi-pesadas');
    const elNo   = document.getElementById('kpi-no-optimizadas');
    const elAh   = document.getElementById('kpi-ahorro-est');
    if (elPeso) elPeso.textContent = formatearBytesJS(totalBytes);
    if (elPes)  elPes.textContent  = String(pesadas);
    if (elNo)   elNo.textContent   = String(noOpt);
    if (elAh)   elAh.textContent   = formatearBytesJS(ahorroEst);
}

function actualizarFilasPorRuta(rutaAnterior, data) {
    const filas = Array.from(document.querySelectorAll('tr.fila-imagen-opt'));
    const rutaNueva = data.ruta_nueva || rutaAnterior;
    const bytes = Number(data.bytes_despues || 0);
    const fmtClave = data.formato_clave || 'webp';
    const esMod = (fmtClave === 'webp' || fmtClave === 'avif');
    const nivel = bytes >= 256000 ? 'pesada' : (bytes >= 102400 ? 'media' : 'liviana');
    const archivoNuevo = rutaNueva.split('/').pop();
    const urlNueva = `${BASE_PATH_OPT}/${rutaNueva.replace(/^\/+/, '')}?v=${data.mtime || Date.now()}`;

    filas.forEach(tr => {
        if ((tr.dataset.ruta || '').toLowerCase() !== rutaAnterior.toLowerCase()) return;

        tr.dataset.ruta       = rutaNueva;
        tr.dataset.previewUrl = urlNueva;
        tr.dataset.info       = `${data.formato_nuevo || fmtClave.toUpperCase()} · ${data.tamano_formateado || formatearBytesJS(bytes)} · ${data.dimensiones || ''}`;
        tr.dataset.formato    = fmtClave;
        tr.dataset.moderno    = esMod ? '1' : '0';
        tr.dataset.nivel      = nivel;
        tr.dataset.bytes      = String(bytes);
        tr.dataset.search     = `${tr.dataset.nombre} ${archivoNuevo.toLowerCase()} ${fmtClave}`;

        if (data.dimensiones) {
            const mDim = String(data.dimensiones).match(/(\d+)\s*[×x]\s*(\d+)/i);
            if (mDim) {
                tr.dataset.ancho = mDim[1];
                tr.dataset.alto  = mDim[2];
            }
        }

        if (data.opt_registro) {
            tr.dataset.optFormato = data.opt_registro.formato || '';
            tr.dataset.optCalidad = data.opt_registro.calidad !== undefined ? String(data.opt_registro.calidad) : '';
            tr.dataset.optMaxLado = data.opt_registro.max_lado !== undefined ? String(data.opt_registro.max_lado) : '';
        }

        const chk = tr.querySelector('.check-fila-img');
        if (chk) {
            chk.value = rutaNueva;
            chk.checked = false;
        }

        const thumb = tr.querySelector('.img-thumb-opt');
        if (thumb) thumb.src = urlNueva;

        const lblArch = tr.querySelector('.lbl-archivo');
        if (lblArch) {
            lblArch.textContent = archivoNuevo;
            lblArch.title = archivoNuevo;
        }

        const lblFmt = tr.querySelector('.lbl-formato');
        if (lblFmt) {
            lblFmt.textContent = data.formato_nuevo || fmtClave.toUpperCase();
            lblFmt.className = `lbl-formato inline-flex items-center px-2.5 py-1 rounded-full border text-[10px] font-extrabold tracking-wider uppercase ${esMod ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-rose-50 text-rose-700 border-rose-200'}`;
        }

        const lblDim = tr.querySelector('.lbl-dimensiones');
        if (lblDim && data.dimensiones) lblDim.textContent = data.dimensiones;

        const lblPeso = tr.querySelector('.lbl-peso');
        if (lblPeso) {
            let clsPeso = 'bg-emerald-50 text-emerald-700 border-emerald-200';
            if (bytes >= 512000) clsPeso = 'bg-red-50 text-red-700 border-red-200';
            else if (bytes >= 256000) clsPeso = 'bg-amber-50 text-amber-700 border-amber-200';
            lblPeso.textContent = data.tamano_formateado || formatearBytesJS(bytes);
            lblPeso.className = `lbl-peso inline-flex items-center gap-1 px-2.5 py-1 rounded-full border text-[11px] font-extrabold ${clsPeso}`;
        }
    });

    recalcularKPIsEnVista();
    actualizarContadorSeleccionadas();
    actualizarEstadoBotonesFilas();
}

function marcarFilasComoOptimas(ruta, optRegistro, optsFallback) {
    const reg = optRegistro || optsFallback || null;
    if (!reg) return;
    const rutaNorm = String(ruta || '').toLowerCase();
    const filas = Array.from(document.querySelectorAll('tr.fila-imagen-opt'));

    filas.forEach(tr => {
        if ((tr.dataset.ruta || '').toLowerCase() !== rutaNorm) return;
        tr.dataset.optFormato = reg.formato || '';
        tr.dataset.optCalidad = reg.calidad !== undefined ? String(reg.calidad) : '';
        tr.dataset.optMaxLado = reg.max_lado !== undefined ? String(reg.max_lado) : '';

        const chk = tr.querySelector('.check-fila-img');
        if (chk) chk.checked = false;
    });

    actualizarContadorSeleccionadas();
    actualizarEstadoBotonesFilas();
}

function esFilaOptimaParaOpciones(tr, opts) {
    const optFmt = tr.dataset.optFormato || '';
    const optCal = parseInt(tr.dataset.optCalidad || '0', 10) || 0;
    if (!optFmt || optCal <= 0) return false;

    const maxLado = parseInt(opts.max_lado || '0', 10) || 0;
    const calSel  = parseInt(opts.calidad || '86', 10) || 86;
    const ancho   = parseInt(tr.dataset.ancho || '0', 10) || 0;
    const alto    = parseInt(tr.dataset.alto || '0', 10) || 0;
    const excedeDim = (maxLado > 0 && (ancho > maxLado || alto > maxLado));

    return (optFmt === opts.formato && optCal <= calSel && !excedeDim);
}

function actualizarEstadoBotonesFilas() {
    const opts = obtenerOpcionesOpt();
    const filas = Array.from(document.querySelectorAll('tr.fila-imagen-opt'));

    filas.forEach(tr => {
        const btn = tr.querySelector('.btn-opt-row');
        if (!btn) return;
        const yaOptima = esFilaOptimaParaOpciones(tr, opts);

        if (yaOptima) {
            btn.className = 'btn-opt-row px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-[11px] inline-flex items-center gap-1.5 transition-all cursor-pointer';
            btn.innerHTML = '<i class="ph-bold ph-check-circle text-xs"></i><span>Óptima</span>';
        } else {
            btn.className = 'btn-opt-row px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-[11px] inline-flex items-center gap-1.5 shadow-xs transition-all cursor-pointer active:scale-95';
            btn.innerHTML = '<i class="ph-bold ph-arrows-in-simple text-xs"></i><span>Optimizar</span>';
        }
    });
}

async function ejecutarOptimizacionRuta(ruta, opciones, forzar = false) {
    const fd = new FormData();
    fd.append('accion', 'optimizar_una');
    fd.append('ruta', ruta);
    fd.append('formato', opciones.formato);
    fd.append('calidad', opciones.calidad);
    fd.append('max_lado', opciones.max_lado);
    if (forzar) fd.append('forzar', '1');

    const res = await fetch('../../controllers/optimizar_imagenes.php', {
        method: 'POST',
        body: fd
    });
    const text = await res.text();
    try {
        return JSON.parse(text);
    } catch (e) {
        console.error('Respuesta inválida del servidor:', text);
        return { status: 'error', message: 'Respuesta inválida del servidor.' };
    }
}

async function optimizarImagenIndividual(btn) {
    const tr = btn.closest('tr.fila-imagen-opt');
    if (!tr) return;
    const ruta = tr.dataset.ruta;
    const opts = obtenerOpcionesOpt();

    const textoOrig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-xs"></i><span>Procesando...</span>';

    try {
        const data = await ejecutarOptimizacionRuta(ruta, opts, false);
        btn.disabled = false;
        btn.innerHTML = textoOrig;

        if (data.status === 'success') {
            actualizarFilasPorRuta(ruta, data);
            Swal.fire({
                icon: 'success',
                title: '¡Imagen Optimizada!',
                html: `<p class="text-xs text-zinc-600">${data.message}</p>
                       <p class="text-xs font-bold text-emerald-700 mt-1">Ahorro: ${data.ahorro_formateado} (${data.ahorro_pct}%)</p>`,
                timer: 2600,
                showConfirmButton: false,
                customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
            });
        } else if (data.status === 'skipped') {
            marcarFilasComoOptimas(ruta, data.opt_registro, opts);
            Swal.fire({
                icon: 'info',
                title: 'Ya está optimizada',
                text: data.message,
                confirmButtonColor: '#e11d48',
                customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'No se pudo optimizar',
                text: data.message || 'Ocurrió un error al procesar la imagen.',
                confirmButtonColor: '#e11d48',
                customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
            });
        }
    } catch (err) {
        btn.disabled = false;
        btn.innerHTML = textoOrig;
        console.error(err);
        Swal.fire({ icon: 'error', title: 'Error de conexión', text: 'No se pudo comunicar con el servidor.', confirmButtonColor: '#e11d48' });
    }
}

async function procesarLoteRutas(rutasUnicas, tituloLote) {
    if (!rutasUnicas.length) {
        Swal.fire({
            icon: 'info',
            title: 'Todo al día',
            text: 'No hay imágenes pendientes o pesadas que optimizar con los criterios actuales.',
            confirmButtonColor: '#e11d48',
            customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
        });
        return;
    }

    const opts = obtenerOpcionesOpt();
    const conf = await Swal.fire({
        title: tituloLote,
        html: `<p class="text-xs text-zinc-600">Se procesarán <strong>${rutasUnicas.length}</strong> imagen(es) al formato <strong>${opts.formato.toUpperCase()}</strong> (calidad ${opts.calidad}%, máx. ${opts.max_lado == '0' ? 'original' : opts.max_lado + ' px'}).</p>
               <p class="text-[11px] text-zinc-400 mt-2">La base de datos se actualizará automáticamente y los archivos pesados anteriores se eliminarán.</p>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, optimizar ahora',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#181114',
        customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
    });

    if (!conf.isConfirmed) return;

    Swal.fire({
        title: 'Optimizando imágenes...',
        html: `<div class="space-y-3 pt-2">
                 <p id="prog-texto" class="text-xs text-zinc-600 font-semibold">Preparando 0 de ${rutasUnicas.length}...</p>
                 <div class="w-full h-2.5 bg-rose-100 rounded-full overflow-hidden">
                   <div id="prog-barra" class="h-full bg-gradient-to-r from-rose-600 to-pink-500 transition-all duration-200" style="width: 0%"></div>
                 </div>
               </div>`,
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
    });

    let okCount = 0;
    let skipCount = 0;
    let errCount = 0;
    let totalAhorro = 0;

    for (let i = 0; i < rutasUnicas.length; i++) {
        const ruta = rutasUnicas[i];
        const pct = Math.round(((i + 1) / rutasUnicas.length) * 100);
        const elTxt = document.getElementById('prog-texto');
        const elBar = document.getElementById('prog-barra');
        if (elTxt) elTxt.textContent = `Procesando ${i + 1} de ${rutasUnicas.length}: ${ruta.split('/').pop()}`;
        if (elBar) elBar.style.width = pct + '%';

        try {
            const data = await ejecutarOptimizacionRuta(ruta, opts, false);
            if (data.status === 'success') {
                okCount++;
                totalAhorro += Math.max(0, Number(data.ahorro_bytes || 0));
                actualizarFilasPorRuta(ruta, data);
            } else if (data.status === 'skipped') {
                skipCount++;
                marcarFilasComoOptimas(ruta, data.opt_registro, opts);
            } else {
                errCount++;
            }
        } catch (errLote) {
            console.error('Error optimizando ruta en lote:', ruta, errLote);
            errCount++;
        }
    }

    const chkAll = document.getElementById('check-todas-img');
    if (chkAll) chkAll.checked = false;
    actualizarContadorSeleccionadas();
    actualizarEstadoBotonesFilas();

    Swal.fire({
        icon: errCount > 0 && okCount === 0 ? 'warning' : 'success',
        title: 'Optimización completada',
        html: `<div class="text-xs text-zinc-600 space-y-1.5">
                 <p>✅ Optimizadas: <strong class="text-emerald-700">${okCount}</strong></p>
                 ${skipCount > 0 ? `<p>ℹ️ Ya estaban óptimas: <strong>${skipCount}</strong></p>` : ''}
                 ${errCount > 0 ? `<p>⚠️ Con error: <strong class="text-rose-600">${errCount}</strong></p>` : ''}
                 <p class="pt-1 font-extrabold text-noir">Espacio liberado: <span class="text-emerald-700">${formatearBytesJS(totalAhorro)}</span></p>
               </div>`,
        confirmButtonColor: '#e11d48',
        customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
    });
}

function optimizarSeleccionadas() {
    const checks = Array.from(document.querySelectorAll('.check-fila-img:checked'));
    const rutasUnicas = Array.from(new Set(checks.map(c => c.value)));
    procesarLoteRutas(rutasUnicas, '¿Optimizar imágenes seleccionadas?');
}

function optimizarPendientesEnLote() {
    const opts = obtenerOpcionesOpt();
    const filas = Array.from(document.querySelectorAll('tr.fila-imagen-opt'));
    const setRutas = new Set();

    filas.forEach(tr => {
        if (tr.dataset.existe !== '1') return;
        if (!esFilaOptimaParaOpciones(tr, opts)) {
            setRutas.add(tr.dataset.ruta);
        }
    });

    procesarLoteRutas(Array.from(setRutas), '¿Optimizar todas las imágenes pendientes?');
}

let LISTA_HUERFANAS_ACTUAL = [];
const SELECCION_HUERFANAS = new Set();

function escapeHtmlOpt(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

async function abrirModalHuerfanas() {
    const modal = document.getElementById('modal-huerfanas');
    if (!modal) return;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    await cargarHuerfanasEnModal();
}

function cerrarModalHuerfanas() {
    const modal = document.getElementById('modal-huerfanas');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

async function cargarHuerfanasEnModal() {
    const grid = document.getElementById('contenedor-grid-huerfanas');
    if (grid) {
        grid.innerHTML = `<div class="py-12 text-center text-xs text-zinc-400">
            <i class="ph-bold ph-spinner animate-spin text-2xl text-rose-500 mb-2 block"></i>
            Escaneando carpeta uploads/...
        </div>`;
    }

    SELECCION_HUERFANAS.clear();
    actualizarResumenSeleccionHuerfanas();

    try {
        const res = await fetch('../../controllers/limpiar_imagenes.php?accion=escanear');
        const data = await res.json();
        if (data.status !== 'success' || !data.resumen) {
            throw new Error(data.message || 'No se pudo escanear.');
        }

        const resumen = data.resumen;
        LISTA_HUERFANAS_ACTUAL = (resumen.huerfanas || []).slice().sort((a, b) => Number(b.tamano_bytes || 0) - Number(a.tamano_bytes || 0));

        const badge = document.getElementById('badge-huerfanas-count');
        if (badge) badge.textContent = String(resumen.huerfanas_count || 0);

        const sub = document.getElementById('modal-huerfanas-subtitulo');
        if (sub) {
            sub.textContent = LISTA_HUERFANAS_ACTUAL.length > 0
                ? `${resumen.huerfanas_count} archivo(s) sin uso ocupando ${resumen.huerfanas_formateado}. Marca las que deseas eliminar.`
                : 'No hay imágenes huérfanas. Tu almacenamiento está limpio.';
        }

        // Poblar filtro de carpetas dinámicamente
        const selCarpeta = document.getElementById('filtro-carpeta-huerfana');
        if (selCarpeta) {
            const carpetas = Array.from(new Set(LISTA_HUERFANAS_ACTUAL.map(h => h.carpeta || 'raiz'))).sort();
            selCarpeta.innerHTML = '<option value="todas">Todas las carpetas</option>' +
                carpetas.map(c => `<option value="${escapeHtmlOpt(c)}">uploads/${escapeHtmlOpt(c)}/</option>`).join('');
        }

        renderizarGridHuerfanas();
    } catch (e) {
        console.error(e);
        if (grid) {
            grid.innerHTML = `<div class="py-12 text-center text-xs text-rose-600 font-semibold">
                No se pudo cargar el listado de imágenes huérfanas.
            </div>`;
        }
    }
}

function obtenerHuerfanasFiltradas() {
    const q = (document.getElementById('buscar-huerfana')?.value || '').trim().toLowerCase();
    const carpeta = document.getElementById('filtro-carpeta-huerfana')?.value || 'todas';

    return LISTA_HUERFANAS_ACTUAL.filter(h => {
        const matchCarpeta = (carpeta === 'todas') || ((h.carpeta || 'raiz') === carpeta);
        const blob = `${h.nombre || ''} ${h.carpeta || ''} ${h.ruta || ''}`.toLowerCase();
        const matchQ = !q || blob.includes(q);
        return matchCarpeta && matchQ;
    });
}

function renderizarGridHuerfanas() {
    const grid = document.getElementById('contenedor-grid-huerfanas');
    if (!grid) return;

    const filtradas = obtenerHuerfanasFiltradas();

    if (!LISTA_HUERFANAS_ACTUAL.length) {
        grid.innerHTML = `<div class="py-14 text-center">
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center mx-auto mb-3 text-2xl">
                <i class="ph-duotone ph-check-circle"></i>
            </div>
            <p class="font-bold text-sm text-noir">¡Almacenamiento limpio!</p>
            <p class="text-xs text-zinc-500 mt-1">No se encontraron imágenes huérfanas sin uso en uploads/.</p>
        </div>`;
        actualizarResumenSeleccionHuerfanas();
        return;
    }

    if (!filtradas.length) {
        grid.innerHTML = `<div class="py-12 text-center text-xs text-zinc-500">
            No hay imágenes huérfanas que coincidan con el filtro actual.
        </div>`;
        actualizarResumenSeleccionHuerfanas();
        return;
    }

    grid.innerHTML = `<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5">` +
        filtradas.map(h => {
            const ruta = h.ruta || '';
            const marcada = SELECCION_HUERFANAS.has(ruta);
            const urlImg = `${BASE_PATH_OPT}/${ruta.replace(/^\/+/, '')}`;
            const nombreEsc = escapeHtmlOpt(h.nombre || '');
            const rutaEsc = escapeHtmlOpt(ruta);
            const carpetaEsc = escapeHtmlOpt(h.carpeta || 'raiz');
            const pesoEsc = escapeHtmlOpt(h.tamano_formateado || '0 B');
            const fechaEsc = escapeHtmlOpt(h.fecha || '');

            return `
            <div onclick="toggleSeleccionHuerfana('${rutaEsc.replace(/'/g, "\\'")}')"
                class="group relative rounded-2xl border p-3 bg-white transition-all cursor-pointer select-none flex flex-col gap-2.5 ${marcada ? 'border-rose-500 ring-2 ring-rose-300/60 bg-rose-50/30 shadow-sm' : 'border-rose-200/80 hover:border-rose-300 shadow-2xs'}">
                <div class="flex items-start justify-between gap-2">
                    <label onclick="event.stopPropagation()" class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" ${marcada ? 'checked' : ''} onchange="toggleSeleccionHuerfana('${rutaEsc.replace(/'/g, "\\'")}')"
                            class="rounded accent-rose-600 w-4 h-4 cursor-pointer">
                        <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 text-[9px] font-extrabold uppercase">
                            ${carpetaEsc}/
                        </span>
                    </label>
                    <button type="button" onclick="event.stopPropagation(); verImagenAmpliada('${escapeHtmlOpt(urlImg).replace(/'/g, "\\'")}', '${nombreEsc.replace(/'/g, "\\'")}', '${pesoEsc} · ${fechaEsc}')"
                        title="Ampliar imagen"
                        class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 flex items-center justify-center transition cursor-pointer">
                        <i class="ph-bold ph-magnifying-glass-plus text-xs"></i>
                    </button>
                </div>

                <div class="w-full h-32 rounded-xl bg-rose-50/40 border border-rose-100 flex items-center justify-center p-2 overflow-hidden">
                    <img src="${escapeHtmlOpt(urlImg)}" alt="${nombreEsc}" loading="lazy" class="max-w-full max-h-full object-contain">
                </div>

                <div class="min-w-0">
                    <p class="font-mono text-[11px] font-bold text-noir truncate" title="${nombreEsc}">${nombreEsc}</p>
                    <div class="flex items-center justify-between gap-2 mt-1">
                        <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-700 border border-zinc-200">${pesoEsc}</span>
                        <span class="text-[10px] text-zinc-400">${fechaEsc}</span>
                    </div>
                </div>
            </div>`;
        }).join('') + `</div>`;

    actualizarResumenSeleccionHuerfanas();
}

function toggleSeleccionHuerfana(ruta) {
    if (SELECCION_HUERFANAS.has(ruta)) {
        SELECCION_HUERFANAS.delete(ruta);
    } else {
        SELECCION_HUERFANAS.add(ruta);
    }
    renderizarGridHuerfanas();
}

function seleccionarTodasHuerfanas(marcar) {
    const filtradas = obtenerHuerfanasFiltradas();
    filtradas.forEach(h => {
        if (marcar) SELECCION_HUERFANAS.add(h.ruta);
        else SELECCION_HUERFANAS.delete(h.ruta);
    });
    renderizarGridHuerfanas();
}

function actualizarResumenSeleccionHuerfanas() {
    let bytesSel = 0;
    LISTA_HUERFANAS_ACTUAL.forEach(h => {
        if (SELECCION_HUERFANAS.has(h.ruta)) {
            bytesSel += Number(h.tamano_bytes || 0);
        }
    });

    const elCount = document.getElementById('huerfanas-sel-count');
    const elPeso  = document.getElementById('huerfanas-sel-peso');
    const btnDel  = document.getElementById('btn-eliminar-huerfanas-sel');
    if (elCount) elCount.textContent = String(SELECCION_HUERFANAS.size);
    if (elPeso)  elPeso.textContent  = formatearBytesJS(bytesSel);
    if (btnDel)  btnDel.disabled     = (SELECCION_HUERFANAS.size === 0);
}

async function eliminarHuerfanasSeleccionadas() {
    const rutas = Array.from(SELECCION_HUERFANAS);
    if (!rutas.length) return;

    let bytesSel = 0;
    LISTA_HUERFANAS_ACTUAL.forEach(h => {
        if (SELECCION_HUERFANAS.has(h.ruta)) bytesSel += Number(h.tamano_bytes || 0);
    });

    const conf = await Swal.fire({
        title: `¿Eliminar ${rutas.length} imagen(es)?`,
        html: `<p class="text-xs text-zinc-600">Se eliminarán permanentemente <strong>${rutas.length}</strong> archivo(s) huérfano(s) seleccionados, liberando <strong>${formatearBytesJS(bytesSel)}</strong>.</p>
               <p class="text-[11px] text-zinc-400 mt-1">Las imágenes no seleccionadas se conservarán intactas.</p>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar seleccionadas',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#181114',
        customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
    });
    if (!conf.isConfirmed) return;

    const fd = new FormData();
    fd.append('accion', 'limpiar');
    fd.append('rutas', JSON.stringify(rutas));

    try {
        const res = await fetch('../../controllers/limpiar_imagenes.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.status === 'success') {
            await cargarHuerfanasEnModal();
            Swal.fire({
                icon: 'success',
                title: 'Imágenes eliminadas',
                text: data.message,
                confirmButtonColor: '#e11d48',
                customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
            });
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'No se pudieron eliminar las imágenes.', confirmButtonColor: '#e11d48' });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error de conexión', text: 'No se pudo comunicar con el servidor.', confirmButtonColor: '#e11d48' });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('buscar-imagen-prod')?.addEventListener('input', aplicarFiltrosYOrden);
    document.getElementById('filtro-formato-img')?.addEventListener('change', aplicarFiltrosYOrden);
    document.getElementById('filtro-peso-img')?.addEventListener('change', aplicarFiltrosYOrden);
    document.getElementById('orden-img')?.addEventListener('change', aplicarFiltrosYOrden);
    document.getElementById('opt-formato')?.addEventListener('change', actualizarEstadoBotonesFilas);
    document.getElementById('opt-calidad')?.addEventListener('change', actualizarEstadoBotonesFilas);
    document.getElementById('opt-max-lado')?.addEventListener('change', actualizarEstadoBotonesFilas);
    document.getElementById('buscar-huerfana')?.addEventListener('input', renderizarGridHuerfanas);
    document.getElementById('filtro-carpeta-huerfana')?.addEventListener('change', renderizarGridHuerfanas);

    initEventosVisorZoom();
    actualizarEstadoBotonesFilas();

    document.getElementById('check-todas-img')?.addEventListener('change', function () {
        const checked = this.checked;
        document.querySelectorAll('tr.fila-imagen-opt').forEach(tr => {
            if (tr.style.display === 'none') return;
            const chk = tr.querySelector('.check-fila-img');
            if (chk) chk.checked = checked;
        });
        actualizarContadorSeleccionadas();
    });

    document.getElementById('tbody-imagenes-opt')?.addEventListener('change', (e) => {
        if (e.target.classList.contains('check-fila-img')) {
            actualizarContadorSeleccionadas();
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
