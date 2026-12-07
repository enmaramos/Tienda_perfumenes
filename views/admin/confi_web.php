<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';
include '../../config/conexion.php';

/* ==========================================================================
   AUTO-MIGRACIÓN Y CONSULTA DE CONFIGURACIÓN
   ========================================================================== */
$cols = [
    "nombre_tienda" => "VARCHAR(150) NOT NULL DEFAULT 'Perfumería Garagon'",
    "slogan" => "VARCHAR(255) NOT NULL DEFAULT 'Haute Parfumerie & Fragancias Exclusivas'",
    "logo_url" => "VARCHAR(255) NULL DEFAULT 'assets/img/logo_GG_transparente.png'",
    "color_primario" => "VARCHAR(30) NOT NULL DEFAULT '#a65d57'",
    "color_secundario" => "VARCHAR(30) NOT NULL DEFAULT '#141414'",
    "color_fondo" => "VARCHAR(30) NOT NULL DEFAULT '#ffffff'",
    "color_cards" => "VARCHAR(30) NOT NULL DEFAULT '#ffffff'",
    "color_texto" => "VARCHAR(30) NOT NULL DEFAULT '#141414'",
    "fuente_titulos" => "VARCHAR(50) NOT NULL DEFAULT 'Cinzel'",
    "tamano_letra" => "VARCHAR(20) NOT NULL DEFAULT '14'",
    "tema_predeterminado" => "VARCHAR(20) NOT NULL DEFAULT 'light'",
    "categorias_ocultas" => "TEXT NULL",
    "productos_ocultos" => "TEXT NULL",
    "whatsapp" => "VARCHAR(30) NULL DEFAULT '50589385359'",
    "telefono" => "VARCHAR(30) NULL DEFAULT '+505 8938-5359'",
    "direccion" => "VARCHAR(255) NULL DEFAULT '11 Western Haven Gicot 011 · Managua, Nicaragua'",
    "correo" => "VARCHAR(100) NULL DEFAULT 'info@glance.com'",
    "horario" => "VARCHAR(100) NULL DEFAULT 'Open 24/7 (Atención continua en línea)'",
    "instagram" => "VARCHAR(255) NULL DEFAULT 'https://www.instagram.com/perfumeriagaragon?stkn=MWNyeG44aXNweXFuMw=='",
    "facebook" => "VARCHAR(255) NULL DEFAULT 'https://www.facebook.com/share/19W42yGAeV/'",
    "tiktok" => "VARCHAR(255) NULL DEFAULT 'https://www.tiktok.com/@perfumeria_garagon?_r=1&_t=ZS-99iABLA2iVo'"
];

$existingCols = [];
$resCols = $conn->query("SHOW COLUMNS FROM configuracion_web");
if ($resCols) {
    while ($r = $resCols->fetch_assoc()) {
        $existingCols[] = $r['Field'];
    }
}
foreach ($cols as $col => $def) {
    if (!in_array($col, $existingCols)) {
        $conn->query("ALTER TABLE configuracion_web ADD COLUMN {$col} {$def}");
    }
}

// Consultar configuración actual
$res_config = $conn->query("SELECT * FROM configuracion_web WHERE id = 1");
if ($res_config && $res_config->num_rows > 0) {
    $config_web = $res_config->fetch_assoc();
} else {
    $conn->query("INSERT INTO configuracion_web (id, modo_bestsellers, minimo_ventas_bestseller, nombre_tienda, slogan) 
                  VALUES (1, 'manual', 3, 'Perfumería Garagon', 'Haute Parfumerie & Fragancias Exclusivas')");
    $config_web = $conn->query("SELECT * FROM configuracion_web WHERE id = 1")->fetch_assoc();
}

$nombre_tienda = $config_web['nombre_tienda'] ?? 'Perfumería Garagon';
$slogan = $config_web['slogan'] ?? '';
$logo_url = !empty($config_web['logo_url']) ? $config_web['logo_url'] : 'assets/img/logo_GG_transparente.png';
$color_primario = $config_web['color_primario'] ?? '#a65d57';
$color_secundario = $config_web['color_secundario'] ?? '#141414';
$color_fondo = $config_web['color_fondo'] ?? '#ffffff';
$color_cards = $config_web['color_cards'] ?? '#ffffff';
$color_texto = $config_web['color_texto'] ?? '#141414';
$fuente_titulos = $config_web['fuente_titulos'] ?? 'Cinzel';
$tamano_letra = $config_web['tamano_letra'] ?? '14';
$tema_predeterminado = $config_web['tema_predeterminado'] ?? 'light';
$whatsapp = $config_web['whatsapp'] ?? '50589385359';
$telefono = $config_web['telefono'] ?? '+505 8938-5359';
$direccion = $config_web['direccion'] ?? '11 Western Haven Gicot 011 · Managua, Nicaragua';
$correo = $config_web['correo'] ?? 'info@glance.com';
$horario = $config_web['horario'] ?? 'Open 24/7 (Atención continua en línea)';
$instagram = $config_web['instagram'] ?? 'https://www.instagram.com/perfumeriagaragon?stkn=MWNyeG44aXNweXFuMw==';
$facebook = $config_web['facebook'] ?? 'https://www.facebook.com/share/19W42yGAeV/';
$tiktok = $config_web['tiktok'] ?? 'https://www.tiktok.com/@perfumeria_garagon?_r=1&_t=ZS-99iABLA2iVo';

// Listas de IDs ocultos
$categorias_ocultas = !empty($config_web['categorias_ocultas']) ? json_decode($config_web['categorias_ocultas'], true) : [];
if (!is_array($categorias_ocultas)) $categorias_ocultas = [];

$productos_ocultos = !empty($config_web['productos_ocultos']) ? json_decode($config_web['productos_ocultos'], true) : [];
if (!is_array($productos_ocultos)) $productos_ocultos = [];

// Todas las categorías para la sección de visibilidad
$sqlTodasCat = "SELECT c.*, (SELECT COUNT(*) FROM productos p WHERE p.categoria_id = c.id) AS total_productos 
                FROM categorias c ORDER BY c.nombre ASC";
$resTodasCat = $conn->query($sqlTodasCat);
$categoriasList = ($resTodasCat) ? $resTodasCat->fetch_all(MYSQLI_ASSOC) : [];

// Todos los productos para la sección de visibilidad
$sqlTodosProd = "SELECT p.id, p.nombre, p.sku, p.precio_venta, p.stock_actual, p.imagen_url, p.activo, c.nombre as categoria_nombre 
                 FROM productos p 
                 LEFT JOIN categorias c ON p.categoria_id = c.id 
                 ORDER BY p.nombre ASC";
$resTodosProd = $conn->query($sqlTodosProd);
$productosList = ($resTodosProd) ? $resTodosProd->fetch_all(MYSQLI_ASSOC) : [];
?>

<!-- Main Content Canvas -->
<main class="pt-24 pb-32 px-8 w-full">
    <div class="max-w-7xl mx-auto space-y-8">

        <!-- ======================= HEADER SECTION ======================= -->
        <section class="flex flex-col md:flex-row md:items-center justify-between gap-4 frosted-card p-6 rounded-3xl bg-white/70 backdrop-blur-md border border-rose-200/80 shadow-xs">
            <div class="space-y-1">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center text-xl shadow-xs">
                        <i class="ph-bold ph-sliders-horizontal"></i>
                    </div>
                    <h2 class="font-serif font-bold text-2xl text-noir">Personalización y Configuración Web</h2>
                </div>
                <p class="text-xs text-zinc-500 pl-13">
                    Personaliza el nombre de marca oficial, logotipo, canales de contacto/redes sociales y visibilidad del catálogo web.
                </p>
            </div>

            <!-- Botón Visitar Tienda Pública -->
            <a href="/Tienda_perfumenes/" target="_blank" class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold shadow-xs transition active:scale-95">
                <i class="ph-bold ph-arrow-square-out text-base"></i>
                <span>Abrir Tienda en Línea</span>
            </a>
        </section>

        <!-- ======================= PESTAÑAS DE NAVEGACIÓN ======================= -->
        <div class="flex flex-wrap items-center gap-2 border-b border-rose-200/80 pb-3" id="tabs-config-web">
            <button type="button" onclick="mostrarTabConfi('identidad', this)" class="tab-btn px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer bg-rose-600 text-white shadow-sm shadow-rose-600/30">
                <i class="ph-bold ph-storefront text-base"></i>
                <span>Identidad & Logo</span>
            </button>
            <button type="button" onclick="mostrarTabConfi('contacto', this)" class="tab-btn px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer bg-white text-zinc-600 hover:bg-rose-50 border border-rose-200">
                <i class="ph-bold ph-chats-circle text-base text-rose-500"></i>
                <span>Contacto & Redes</span>
            </button>
            <button type="button" onclick="mostrarTabConfi('categorias', this)" class="tab-btn px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer bg-white text-zinc-600 hover:bg-rose-50 border border-rose-200">
                <i class="ph-bold ph-circles-three-plus text-base text-rose-500"></i>
                <span>Quitar Categorías Web</span>
            </button>
            <button type="button" onclick="mostrarTabConfi('productos', this)" class="tab-btn px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer bg-white text-zinc-600 hover:bg-rose-50 border border-rose-200">
                <i class="ph-bold ph-spray-bottle text-base text-rose-500"></i>
                <span>Quitar Productos Web</span>
            </button>
        </div>

        <!-- ==========================================================================
             PESTAÑA 1: IDENTIDAD, NOMBRE Y LOGO DE LA TIENDA WEB
             ========================================================================== -->
        <section id="tab-identidad" class="tab-contenido space-y-6">
            <div class="frosted-card p-6 md:p-8 rounded-3xl bg-white/70 backdrop-blur-md border border-rose-200/80 shadow-sm space-y-6">
                
                <div class="border-b border-rose-100 pb-4">
                    <h3 class="font-serif font-bold text-lg text-noir">Identidad Corporativa de la Tienda</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">Define el nombre de marca oficial que verán tus clientes en la web (sustituyendo "Aura Perfum").</p>
                </div>

                <form id="form-identidad" class="space-y-6" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="guardar_identidad">

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        
                        <!-- Columna Izquierda: Nombre Oficial -->
                        <div class="space-y-4">
                            <div>
                                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                                    Nombre Oficial de la Tienda Web <span class="text-rose-600">*</span>
                                </label>
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">storefront</span>
                                    <input 
                                        type="text" 
                                        id="nombre_tienda" 
                                        name="nombre_tienda" 
                                        value="<?= htmlspecialchars($nombre_tienda) ?>" 
                                        placeholder="Ej. Perfumería Garagon" 
                                        class="w-full pl-10 pr-4 py-3 bg-white border border-rose-200 rounded-xl text-sm font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"
                                        required
                                    >
                                </div>
                                <p class="text-[10px] text-zinc-400 mt-1">Este nombre se muestra en la cabecera principal, títulos del navegador y pedidos por WhatsApp.</p>
                            </div>
                        </div>

                        <!-- Columna Derecha: Carga de Logotipo -->
                        <div class="space-y-3">
                            <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px]">
                                Logotipo Oficial de la Tienda
                            </label>
                            
                            <div class="p-5 rounded-2xl bg-rose-50/50 border border-rose-200/80 flex flex-col sm:flex-row items-center gap-5">
                                <div class="w-24 h-24 rounded-2xl bg-noir/90 border border-rose-200 flex items-center justify-center p-2 shrink-0 overflow-hidden shadow-inner relative group">
                                    <img id="preview-logo-img" src="/Tienda_perfumenes/<?= ltrim($logo_url, '/') ?>" alt="Logo actual" class="max-w-full max-h-full object-contain">
                                </div>

                                <div class="space-y-2 text-center sm:text-left flex-1 min-w-0">
                                    <input type="file" id="input-logo" name="logo" accept="image/*" class="hidden">
                                    <button type="button" onclick="document.getElementById('input-logo').click()" class="px-4 py-2 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-xl text-xs font-bold transition shadow-xs cursor-pointer">
                                        Cambiar Logotipo...
                                    </button>
                                    <p class="text-[11px] text-zinc-500">Recomendado archivo PNG con fondo transparente o SVG.</p>
                                    <span id="nombre-archivo-logo" class="text-[10px] text-zinc-400 block truncate"></span>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="flex justify-end pt-4 border-t border-rose-100">
                        <button type="button" id="btn-guardar-identidad" class="px-6 py-3.5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold text-xs uppercase tracking-wider shadow-md shadow-rose-400/30 transition active:scale-95 flex items-center gap-2 cursor-pointer">
                            <i class="ph-bold ph-floppy-disk text-base"></i>
                            <span>Guardar Identidad</span>
                        </button>
                    </div>
                </form>

            </div>
        </section>

        <!-- ==========================================================================
             PESTAÑA 2: CONTACTO, WHATSAPP, UBICACIÓN Y REDES SOCIALES
             ========================================================================== -->
        <section id="tab-contacto" class="tab-contenido hidden space-y-6">
            <div class="frosted-card p-6 md:p-8 rounded-3xl bg-white/70 backdrop-blur-md border border-rose-200/80 shadow-sm space-y-6">
                
                <div class="border-b border-rose-100 pb-4">
                    <h3 class="font-serif font-bold text-lg text-noir">Canales de Atención, Contacto & Redes Oficiales</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">Controla el número de WhatsApp para pedidos directos, ubicación física, correo y los enlaces de redes sociales mostrados en la tienda.</p>
                </div>

                <form id="form-contacto" class="space-y-6">
                    <input type="hidden" name="accion" value="guardar_contacto">

                    <!-- SECCIÓN 1: CONTACTO DIRECTO & ATENCIÓN AL CLIENTE -->
                    <div class="space-y-4">
                        <h4 class="font-bold text-rose-900 text-xs uppercase tracking-wider flex items-center gap-2">
                            <i class="ph-bold ph-chats-circle text-rose-600 text-base"></i>
                            <span>Atención Directa & Pedidos de la Tienda</span>
                        </h4>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                            
                            <!-- WhatsApp para Pedidos -->
                            <div>
                                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                                    Número de WhatsApp Oficial <span class="text-rose-600">*</span>
                                </label>
                                <div class="relative">
                                    <span class="ph-bold ph-whatsapp-logo absolute left-3.5 top-1/2 -translate-y-1/2 text-emerald-600 text-lg"></span>
                                    <input 
                                        type="text" 
                                        id="whatsapp" 
                                        name="whatsapp" 
                                        value="<?= htmlspecialchars($whatsapp) ?>" 
                                        placeholder="Ej. 50589385359" 
                                        class="w-full pl-10 pr-4 py-3 bg-white border border-rose-200 rounded-xl text-sm font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"
                                        required
                                    >
                                </div>
                                <p class="text-[10px] text-zinc-400 mt-1">Número donde los clientes envían su pedido con el carrito de compras (con código de país).</p>
                            </div>

                            <!-- Teléfono de Llamadas -->
                            <div>
                                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                                    Teléfono de Contacto / Llamadas
                                </label>
                                <div class="relative">
                                    <span class="ph-bold ph-phone-call absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-lg"></span>
                                    <input 
                                        type="text" 
                                        id="telefono" 
                                        name="telefono" 
                                        value="<?= htmlspecialchars($telefono) ?>" 
                                        placeholder="Ej. +505 8938-5359" 
                                        class="w-full pl-10 pr-4 py-3 bg-white border border-rose-200 rounded-xl text-sm text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"
                                    >
                                </div>
                                <p class="text-[10px] text-zinc-400 mt-1">Mostrado en el pie de página y cabecera de la tienda.</p>
                            </div>

                            <!-- Correo Electrónico -->
                            <div>
                                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                                    Correo Electrónico Oficial
                                </label>
                                <div class="relative">
                                    <span class="ph-bold ph-envelope-simple absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-lg"></span>
                                    <input 
                                        type="email" 
                                        id="correo" 
                                        name="correo" 
                                        value="<?= htmlspecialchars($correo) ?>" 
                                        placeholder="Ej. info@garagon.com" 
                                        class="w-full pl-10 pr-4 py-3 bg-white border border-rose-200 rounded-xl text-sm text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"
                                    >
                                </div>
                                <p class="text-[10px] text-zinc-400 mt-1">Canal de atención para cotizaciones y consultas.</p>
                            </div>

                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-1">
                            
                            <!-- Dirección Física -->
                            <div>
                                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                                    Dirección Física de la Perfumería
                                </label>
                                <div class="relative">
                                    <span class="ph-bold ph-map-pin absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-lg"></span>
                                    <input 
                                        type="text" 
                                        id="direccion" 
                                        name="direccion" 
                                        value="<?= htmlspecialchars($direccion) ?>" 
                                        placeholder="Ej. 11 Western Haven Gicot 011 · Managua, Nicaragua" 
                                        class="w-full pl-10 pr-4 py-3 bg-white border border-rose-200 rounded-xl text-sm text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"
                                    >
                                </div>
                            </div>

                            <!-- Horario de Atención -->
                            <div>
                                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                                    Horario de Atención al Público
                                </label>
                                <div class="relative">
                                    <span class="ph-bold ph-clock absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-lg"></span>
                                    <input 
                                        type="text" 
                                        id="horario" 
                                        name="horario" 
                                        value="<?= htmlspecialchars($horario) ?>" 
                                        placeholder="Ej. Lun - Sáb: 9:00 AM - 7:00 PM / En línea 24/7" 
                                        class="w-full pl-10 pr-4 py-3 bg-white border border-rose-200 rounded-xl text-sm text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"
                                    >
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- SECCIÓN 2: REDES SOCIALES OFICIALES -->
                    <div class="space-y-4 pt-4 border-t border-rose-100">
                        <h4 class="font-bold text-rose-900 text-xs uppercase tracking-wider flex items-center gap-2">
                            <i class="ph-bold ph-share-network text-rose-600 text-base"></i>
                            <span>Redes Sociales Oficiales de la Tienda</span>
                        </h4>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            
                            <!-- Instagram -->
                            <div>
                                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                                    Perfil de Instagram
                                </label>
                                <div class="relative">
                                    <span class="ph-bold ph-instagram-logo absolute left-3.5 top-1/2 -translate-y-1/2 text-pink-600 text-lg"></span>
                                    <input 
                                        type="url" 
                                        id="instagram" 
                                        name="instagram" 
                                        value="<?= htmlspecialchars($instagram) ?>" 
                                        placeholder="https://www.instagram.com/tu_cuenta" 
                                        class="w-full pl-10 pr-4 py-3 bg-white border border-rose-200 rounded-xl text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"
                                    >
                                </div>
                            </div>

                            <!-- Facebook -->
                            <div>
                                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                                    Página de Facebook
                                </label>
                                <div class="relative">
                                    <span class="ph-bold ph-facebook-logo absolute left-3.5 top-1/2 -translate-y-1/2 text-blue-600 text-lg"></span>
                                    <input 
                                        type="url" 
                                        id="facebook" 
                                        name="facebook" 
                                        value="<?= htmlspecialchars($facebook) ?>" 
                                        placeholder="https://www.facebook.com/tu_pagina" 
                                        class="w-full pl-10 pr-4 py-3 bg-white border border-rose-200 rounded-xl text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"
                                    >
                                </div>
                            </div>

                            <!-- TikTok -->
                            <div>
                                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                                    Perfil de TikTok
                                </label>
                                <div class="relative">
                                    <span class="ph-bold ph-tiktok-logo absolute left-3.5 top-1/2 -translate-y-1/2 text-noir text-lg"></span>
                                    <input 
                                        type="url" 
                                        id="tiktok" 
                                        name="tiktok" 
                                        value="<?= htmlspecialchars($tiktok) ?>" 
                                        placeholder="https://www.tiktok.com/@tu_cuenta" 
                                        class="w-full pl-10 pr-4 py-3 bg-white border border-rose-200 rounded-xl text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"
                                    >
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-rose-100">
                        <button type="button" id="btn-guardar-contacto" class="px-6 py-3.5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold text-xs uppercase tracking-wider shadow-md shadow-rose-400/30 transition active:scale-95 flex items-center gap-2 cursor-pointer">
                            <i class="ph-bold ph-floppy-disk text-base"></i>
                            <span>Guardar Contacto & Redes</span>
                        </button>
                    </div>
                </form>

            </div>
        </section>

        <!-- ==========================================================================
             PESTAÑA 3: QUITAR CATEGORÍAS MOMENTÁNEAMENTE DE LA WEB
             ========================================================================== -->
        <section id="tab-categorias" class="tab-contenido hidden space-y-6">
            <div class="frosted-card p-6 md:p-8 rounded-3xl bg-white/70 backdrop-blur-md border border-rose-200/80 shadow-sm space-y-6">
                
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-rose-100 pb-4">
                    <div>
                        <h3 class="font-serif font-bold text-lg text-noir">Quitar Categorías Momentáneamente de la Web</h3>
                        <p class="text-xs text-zinc-500 mt-0.5">Apaga el interruptor para ocultar una familia olfativa del catálogo web sin tener que eliminarla del sistema.</p>
                    </div>

                    <span class="px-3 py-1.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold self-start sm:self-auto" id="badge-contador-cat-ocultas">
                        <?= count($categorias_ocultas) ?> Categorías Ocultadas
                    </span>
                </div>

                <!-- Tabla de Categorías con Switch de Visibilidad -->
                <div class="overflow-x-auto rounded-2xl border border-rose-200">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-xs border-b border-rose-200">
                            <tr>
                                <th class="py-3.5 px-6"># ID</th>
                                <th class="py-3.5 px-6">Familia / Categoría</th>
                                <th class="py-3.5 px-6 text-center">Perfumes</th>
                                <th class="py-3.5 px-6 text-center">Estado en Web</th>
                                <th class="py-3.5 px-6 text-center">Interruptor</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-rose-100 text-noir">
                            <?php if (!empty($categoriasList)): ?>
                                <?php foreach ($categoriasList as $cat): ?>
                                    <?php 
                                    $estaOculta = in_array((int)$cat['id'], $categorias_ocultas);
                                    ?>
                                    <tr class="hover:bg-rose-50/30 transition-colors">
                                        <td class="py-4 px-6 font-mono font-bold text-rose-700">#<?= $cat['id'] ?></td>
                                        
                                        <td class="py-4 px-6">
                                            <div class="flex items-center gap-3">
                                                <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center shrink-0">
                                                    <i class="ph-bold ph-tag text-base"></i>
                                                </div>
                                                <div>
                                                    <span class="font-bold text-sm block"><?= htmlspecialchars($cat['nombre']) ?></span>
                                                    <span class="text-[10px] text-zinc-400 block"><?= htmlspecialchars($cat['descripcion'] ?? 'Sin descripción') ?></span>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="py-4 px-6 text-center">
                                            <span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold">
                                                <?= intval($cat['total_productos']) ?> fragancias
                                            </span>
                                        </td>

                                        <td class="py-4 px-6 text-center" id="badge-cat-status-<?= $cat['id'] ?>">
                                            <?php if (!$estaOculta): ?>
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    <span>Visible en Web</span>
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                    <span>Oculta temporalmente</span>
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="py-4 px-6 text-center">
                                            <label class="relative inline-flex items-center cursor-pointer">
                                                <input 
                                                    type="checkbox" 
                                                    <?= !$estaOculta ? 'checked' : '' ?> 
                                                    onchange="toggleCategoriaWeb(<?= $cat['id'] ?>, this.checked)"
                                                    class="sr-only peer"
                                                >
                                                <div class="w-11 h-6 bg-zinc-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:bg-emerald-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-zinc-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all"></div>
                                            </label>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-zinc-400">No hay categorías registradas.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </section>

        <!-- ==========================================================================
             PESTAÑA 4: QUITAR PRODUCTOS MOMENTÁNEAMENTE DE LA WEB
             ========================================================================== -->
        <section id="tab-productos" class="tab-contenido hidden space-y-6">
            <div class="frosted-card p-6 md:p-8 rounded-3xl bg-white/70 backdrop-blur-md border border-rose-200/80 shadow-sm space-y-6">
                
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-rose-100 pb-4">
                    <div>
                        <h3 class="font-serif font-bold text-lg text-noir">Quitar Productos Momentáneamente de la Web</h3>
                        <p class="text-xs text-zinc-500 mt-0.5">Oculta fragancias específicas del catálogo de la tienda en línea mientras se renueva stock o precio.</p>
                    </div>

                    <!-- Buscador en tiempo real de productos -->
                    <div class="relative w-full md:w-72">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">search</span>
                        <input 
                            type="text" 
                            id="buscar-producto-ocultar" 
                            oninput="filtrarProductosOcultar(this.value)" 
                            placeholder="Buscar perfume o SKU..." 
                            class="w-full pl-10 pr-4 py-2 bg-white border border-rose-200 rounded-xl text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"
                        >
                    </div>
                </div>

                <!-- Tabla de Productos con Switch de Visibilidad -->
                <div class="overflow-x-auto rounded-2xl border border-rose-200 max-h-[600px] overflow-y-auto">
                    <table id="tabla-productos-ocultar" class="w-full text-left text-sm">
                        <thead class="sticky top-0 z-10 bg-rose-100 text-rose-900 uppercase font-bold text-xs border-b border-rose-200">
                            <tr>
                                <th class="py-3.5 px-6">Perfume / Fragancia</th>
                                <th class="py-3.5 px-6">Categoría</th>
                                <th class="py-3.5 px-6">Precio & Stock</th>
                                <th class="py-3.5 px-6 text-center">Estado en Web</th>
                                <th class="py-3.5 px-6 text-center">Interruptor</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-rose-100 text-noir">
                            <?php if (!empty($productosList)): ?>
                                <?php foreach ($productosList as $p): ?>
                                    <?php 
                                    $pImg = !empty($p['imagen_url']) ? '/Tienda_perfumenes/' . ltrim($p['imagen_url'], '/') : 'https://via.placeholder.com/150';
                                    $estaProdOculto = in_array((int)$p['id'], $productos_ocultos);
                                    ?>
                                    <tr class="hover:bg-rose-50/30 transition-colors fila-prod-ocultar" data-nombre="<?= strtolower(htmlspecialchars($p['nombre'] . ' ' . $p['sku'])) ?>">
                                        
                                        <td class="py-3.5 px-6">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-xl bg-white border border-rose-200 overflow-hidden shrink-0 flex items-center justify-center">
                                                    <img src="<?= htmlspecialchars($pImg) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>" class="w-full h-full object-cover">
                                                </div>
                                                <div class="min-w-0">
                                                    <span class="font-bold text-sm block truncate max-w-[250px]"><?= htmlspecialchars($p['nombre']) ?></span>
                                                    <span class="text-[10px] text-zinc-400 block font-mono">SKU: <?= htmlspecialchars($p['sku']) ?></span>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="py-3.5 px-6 text-xs text-zinc-600">
                                            <?= htmlspecialchars($p['categoria_nombre'] ?? 'Sin categoría') ?>
                                        </td>

                                        <td class="py-3.5 px-6 text-xs">
                                            <span class="font-bold text-rose-700 block">$<?= number_format($p['precio_venta'], 2) ?></span>
                                            <span class="text-[10px] text-zinc-400 block">Stock: <?= intval($p['stock_actual']) ?></span>
                                        </td>

                                        <td class="py-3.5 px-6 text-center" id="badge-prod-status-<?= $p['id'] ?>">
                                            <?php if (!$estaProdOculto): ?>
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    <span>Visible en Web</span>
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                    <span>Oculto en Web</span>
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="py-3.5 px-6 text-center">
                                            <label class="relative inline-flex items-center cursor-pointer">
                                                <input 
                                                    type="checkbox" 
                                                    <?= !$estaProdOculto ? 'checked' : '' ?> 
                                                    onchange="toggleProductoWeb(<?= $p['id'] ?>, this.checked)"
                                                    class="sr-only peer"
                                                >
                                                <div class="w-11 h-6 bg-zinc-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:bg-emerald-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-zinc-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all"></div>
                                            </label>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-zinc-400">No hay productos registrados en el inventario.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </section>

    </div>
</main>

<!-- SweetAlert2 CDN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Script de Funcionalidades y Eventos -->
<script src="../../assets/js/confi_web.js?v=<?= time(); ?>"></script>

<?php include 'includes/footer.php'; ?>
