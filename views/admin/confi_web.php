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
    "logo_url" => "VARCHAR(255) NULL DEFAULT 'assets/img/logo_sin _fondo.png'",
    "color_primario" => "VARCHAR(30) NOT NULL DEFAULT '#d4af37'",
    "color_secundario" => "VARCHAR(30) NOT NULL DEFAULT '#e11d48'",
    "color_fondo" => "VARCHAR(30) NOT NULL DEFAULT '#0b0910'",
    "color_cards" => "VARCHAR(30) NOT NULL DEFAULT '#15121e'",
    "color_texto" => "VARCHAR(30) NOT NULL DEFAULT '#f4f4f5'",
    "fuente_titulos" => "VARCHAR(50) NOT NULL DEFAULT 'Cinzel'",
    "tamano_letra" => "VARCHAR(20) NOT NULL DEFAULT '14'",
    "tema_predeterminado" => "VARCHAR(20) NOT NULL DEFAULT 'dark'",
    "categorias_ocultas" => "TEXT NULL",
    "productos_ocultos" => "TEXT NULL"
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
$slogan = $config_web['slogan'] ?? 'Haute Parfumerie & Fragancias Exclusivas';
$logo_url = !empty($config_web['logo_url']) ? $config_web['logo_url'] : 'assets/img/logo_sin _fondo.png';
$color_primario = $config_web['color_primario'] ?? '#d4af37';
$color_secundario = $config_web['color_secundario'] ?? '#e11d48';
$color_fondo = $config_web['color_fondo'] ?? '#0b0910';
$color_cards = $config_web['color_cards'] ?? '#15121e';
$color_texto = $config_web['color_texto'] ?? '#f4f4f5';
$fuente_titulos = $config_web['fuente_titulos'] ?? 'Cinzel';
$tamano_letra = $config_web['tamano_letra'] ?? '14';
$tema_predeterminado = $config_web['tema_predeterminado'] ?? 'dark';

// Listas de IDs ocultos
$categorias_ocultas = !empty($config_web['categorias_ocultas']) ? json_decode($config_web['categorias_ocultas'], true) : [];
if (!is_array($categorias_ocultas)) $categorias_ocultas = [];

$productos_ocultos = !empty($config_web['productos_ocultos']) ? json_decode($config_web['productos_ocultos'], true) : [];
if (!is_array($productos_ocultos)) $productos_ocultos = [];

// ==========================================================================
// MATRIZ CROMÁTICA EXACTA (12 columnas x 10 filas de tonalidades)
// ==========================================================================
$matriz_colores = [
    // Col 0: Rojo / Carmesí
    ['#ffebee', '#ffcdd2', '#ef9a9a', '#e57373', '#ef5350', '#f44336', '#e53935', '#d32f2f', '#c62828', '#b71c1c'],
    // Col 1: Naranja / Albaricoque
    ['#fff3e0', '#ffe0b2', '#ffcc80', '#ffb74d', '#ffa726', '#ff9800', '#fb8c00', '#f57c00', '#ef6c00', '#e65100'],
    // Col 2: Amarillo / Oro
    ['#fffde7', '#fff9c4', '#fff59d', '#fff176', '#ffee58', '#ffeb3b', '#fdd835', '#fbc02d', '#f9a825', '#f57f17'],
    // Col 3: Lima / Pistacho
    ['#f9fbe7', '#f0f4c3', '#e6ee9c', '#dce775', '#d4e157', '#cddc39', '#c0ca33', '#afb42b', '#9e9d24', '#827717'],
    // Col 4: Verde Esmeralda
    ['#e8f5e9', '#c8e6c9', '#a5d6a7', '#81c784', '#66bb6a', '#4caf50', '#43a047', '#388e3c', '#2e7d32', '#1b5e20'],
    // Col 5: Turquesa / Menta
    ['#e0f2f1', '#b2dfdb', '#80cbc4', '#4db6ac', '#26a69a', '#009688', '#00897b', '#00796b', '#00695c', '#004d40'],
    // Col 6: Cian / Glaciar / Celeste
    ['#e0f7fa', '#b2ebf2', '#80deea', '#4dd0e1', '#26c6da', '#00bcd4', '#00acc1', '#0097a7', '#00838f', '#006064'],
    // Col 7: Azul Cielo / Real
    ['#e3f2fd', '#bbdefb', '#90caf9', '#64b5f6', '#42a5f5', '#2196f3', '#1e88e5', '#1976d2', '#1565c0', '#0d47a1'],
    // Col 8: Azul Marino / Índigo
    ['#e8eaf6', '#c5cae9', '#9fa8da', '#7986cb', '#5c6bc0', '#3f51b5', '#3949ab', '#303f9f', '#283593', '#1a237e'],
    // Col 9: Violeta / Amatista
    ['#ede7f6', '#d1c4e9', '#b39ddb', '#a78bfa', '#8b5cf6', '#7c3aed', '#6d28d9', '#5b21b6', '#4c1d95', '#2e1065'],
    // Col 10: Magenta / Fucsia / Rosa
    ['#fce4ec', '#f8bbd0', '#f48fb1', '#f06292', '#ec407a', '#e91e63', '#d81b60', '#c2185b', '#ad1457', '#880e4f'],
    // Col 11: Escala Grises (Blanco Puro a Negro Absoluto)
    ['#ffffff', '#f5f5f5', '#e0e0e0', '#cccccc', '#9e9e9e', '#757575', '#616161', '#424242', '#212121', '#000000']
];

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

<!-- Importar Fuentes de Google para Previsualización -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Alex+Brush&family=Bodoni+Moda:ital,opsz,wght@0,6..96,600;0,6..96,800;1,6..96,600&family=Cinzel:wght@600;700;800&family=Cinzel+Decorative:wght@700&family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Great+Vibes&family=Inter:wght@400;600;700&family=Italiana&family=Marcellus&family=Montserrat:wght@500;600;700;800&family=Outfit:wght@400;600;700&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Poppins:wght@400;600;700&family=Prata&family=Raleway:wght@400;600;700&family=Urbanist:wght@400;600;700&display=swap" rel="stylesheet">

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
                    Personaliza la identidad, colores de fondo y tarjetas, variedad de tipografías, escala de tamaño numérico y visibilidad de catálogo.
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
                <span>Identidad & Nombre</span>
            </button>
            <button type="button" onclick="mostrarTabConfi('estilos', this)" class="tab-btn px-4 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer bg-white text-zinc-600 hover:bg-rose-50 border border-rose-200">
                <i class="ph-bold ph-palette text-base text-rose-500"></i>
                <span>Estilos, Colores & Tipografía</span>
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
                        
                        <!-- Columna Izquierda: Nombres y Textos -->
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

                            <div>
                                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                                    Eslogan / Subtítulo Corporativo
                                </label>
                                <div class="relative">
                                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">format_quote</span>
                                    <input 
                                        type="text" 
                                        id="slogan" 
                                        name="slogan" 
                                        value="<?= htmlspecialchars($slogan) ?>" 
                                        placeholder="Ej. Haute Parfumerie & Fragancias Exclusivas" 
                                        class="w-full pl-10 pr-4 py-3 bg-white border border-rose-200 rounded-xl text-sm text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"
                                    >
                                </div>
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
             PESTAÑA 2: ESTILOS, VARIEDAD DE FUENTES, COLORES DE PÁGINA Y ESCALA NUMÉRICA
             ========================================================================== -->
        <section id="tab-estilos" class="tab-contenido hidden space-y-6">
            <div class="frosted-card p-6 md:p-8 rounded-3xl bg-white/70 backdrop-blur-md border border-rose-200/80 shadow-sm space-y-6">
                
                <div class="border-b border-rose-100 pb-4">
                    <h3 class="font-serif font-bold text-lg text-noir">Diseño Visual, Colores y Tipografía Integral</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">Controla los colores del fondo de la página, tarjetas, acento dorado, amplia variedad de fuentes y tamaño exacto en píxeles.</p>
                </div>

                <form id="form-estilos" class="space-y-6">
                    <input type="hidden" name="accion" value="guardar_estilos">

                    <!-- SECCIÓN A: COLORES INTEGRALES DE LA PÁGINA (DESPLEGABLES COMPACTOS) -->
                    <div class="space-y-3 relative">
                        <div class="flex items-center justify-between">
                            <h4 class="font-bold text-rose-900 text-xs uppercase tracking-wider flex items-center gap-2">
                                <i class="ph-bold ph-paint-brush-broad text-rose-600"></i>
                                <span>Colores Principales de la Web (Haz clic en el cuadro para abrir la paleta)</span>
                            </h4>
                        </div>

                        <!-- 4 Tarjetas de Colores Principales -->
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">

                            <!-- 1. Color de Fondo de la Página -->
                            <div class="p-4 bg-rose-50/40 border border-rose-200/80 rounded-2xl space-y-2.5 flex flex-col justify-between">
                                <div class="space-y-2.5">
                                    <label class="block font-bold text-noir text-xs">
                                        Fondo General de la Web
                                    </label>
                                    <div class="flex items-center gap-2.5">
                                        <!-- Cuadro de color interactivo que despliega la paleta al hacer clic -->
                                        <button 
                                            type="button" 
                                            onclick="abrirPaletaColor('color_fondo', 'hex_fondo', 'Fondo General de la Web', event)" 
                                            id="btn-swatch-color_fondo"
                                            class="w-10 h-10 rounded-xl cursor-pointer border border-rose-200 p-0.5 bg-white shadow-2xs hover:scale-105 active:scale-95 transition flex items-center justify-center relative group shrink-0"
                                            title="Haz clic para abrir la paleta de colores"
                                        >
                                            <div id="swatch-box-color_fondo" class="w-full h-full rounded-lg border border-black/15 shadow-inner" style="background-color: <?= htmlspecialchars($color_fondo) ?>;"></div>
                                        </button>
                                        <input type="hidden" id="color_fondo" name="color_fondo" value="<?= htmlspecialchars($color_fondo) ?>">
                                        <input 
                                            type="text" 
                                            id="hex_fondo" 
                                            value="<?= htmlspecialchars($color_fondo) ?>" 
                                            oninput="sincronizarHexManual('color_fondo', this.value)" 
                                            class="w-24 px-2.5 py-1.5 bg-white border border-rose-200 rounded-lg text-xs font-mono text-noir focus:outline-none focus:ring-1 focus:ring-rose-400"
                                        >
                                    </div>
                                    <div class="flex items-center gap-1.5 pt-1">
                                        <button type="button" onclick="aplicarColorRapido('color_fondo', 'hex_fondo', '#0b0910')" class="w-5 h-5 rounded-full bg-[#0b0910] border border-white/50 cursor-pointer shadow-2xs" title="Noche Obsidiana"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_fondo', 'hex_fondo', '#15121e')" class="w-5 h-5 rounded-full bg-[#15121e] border border-white/50 cursor-pointer shadow-2xs" title="Carbón Velvet"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_fondo', 'hex_fondo', '#18181b')" class="w-5 h-5 rounded-full bg-[#18181b] border border-white/50 cursor-pointer shadow-2xs" title="Pizarra"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_fondo', 'hex_fondo', '#ffffff')" class="w-5 h-5 rounded-full bg-[#ffffff] border border-zinc-300 cursor-pointer shadow-2xs" title="Blanco Puro"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_fondo', 'hex_fondo', '#fbf8f5')" class="w-5 h-5 rounded-full bg-[#fbf8f5] border border-zinc-300 cursor-pointer shadow-2xs" title="Porcelana Crema"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_fondo', 'hex_fondo', '#fff1f2')" class="w-5 h-5 rounded-full bg-[#fff1f2] border border-zinc-300 cursor-pointer shadow-2xs" title="Rosa Pálido"></button>
                                    </div>
                                </div>
                                <button 
                                    type="button" 
                                    onclick="abrirPaletaColor('color_fondo', 'hex_fondo', 'Fondo General de la Web', event)" 
                                    id="btn-paleta-color_fondo"
                                    class="w-full mt-3 py-2 px-3 rounded-xl border border-rose-200/90 hover:border-rose-300 bg-white hover:bg-rose-50 text-rose-700 text-xs font-bold flex items-center justify-center gap-2 shadow-2xs transition active:scale-98 cursor-pointer"
                                >
                                    <i class="ph-bold ph-paint-brush-broad text-rose-600 text-sm"></i>
                                    <span>Pintar con el Cuadro</span>
                                </button>
                            </div>

                            <!-- 2. Color de Tarjetas y Contenedores -->
                            <div class="p-4 bg-rose-50/40 border border-rose-200/80 rounded-2xl space-y-2.5 flex flex-col justify-between">
                                <div class="space-y-2.5">
                                    <label class="block font-bold text-noir text-xs">
                                        Tarjetas & Contenedores
                                    </label>
                                    <div class="flex items-center gap-2.5">
                                        <button 
                                            type="button" 
                                            onclick="abrirPaletaColor('color_cards', 'hex_cards', 'Tarjetas & Contenedores', event)" 
                                            id="btn-swatch-color_cards"
                                            class="w-10 h-10 rounded-xl cursor-pointer border border-rose-200 p-0.5 bg-white shadow-2xs hover:scale-105 active:scale-95 transition flex items-center justify-center relative group shrink-0"
                                            title="Haz clic para abrir la paleta de colores"
                                        >
                                            <div id="swatch-box-color_cards" class="w-full h-full rounded-lg border border-black/15 shadow-inner" style="background-color: <?= htmlspecialchars($color_cards) ?>;"></div>
                                        </button>
                                        <input type="hidden" id="color_cards" name="color_cards" value="<?= htmlspecialchars($color_cards) ?>">
                                        <input 
                                            type="text" 
                                            id="hex_cards" 
                                            value="<?= htmlspecialchars($color_cards) ?>" 
                                            oninput="sincronizarHexManual('color_cards', this.value)" 
                                            class="w-24 px-2.5 py-1.5 bg-white border border-rose-200 rounded-lg text-xs font-mono text-noir focus:outline-none focus:ring-1 focus:ring-rose-400"
                                        >
                                    </div>
                                    <div class="flex items-center gap-1.5 pt-1">
                                        <button type="button" onclick="aplicarColorRapido('color_cards', 'hex_cards', '#1f1a2c')" class="w-5 h-5 rounded-full bg-[#1f1a2c] border border-white/50 cursor-pointer shadow-2xs" title="Velvet"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_cards', 'hex_cards', '#1c1924')" class="w-5 h-5 rounded-full bg-[#1c1924] border border-white/50 cursor-pointer shadow-2xs" title="Carbón"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_cards', 'hex_cards', '#27272a')" class="w-5 h-5 rounded-full bg-[#27272a] border border-white/50 cursor-pointer shadow-2xs" title="Pizarra"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_cards', 'hex_cards', '#ffffff')" class="w-5 h-5 rounded-full bg-[#ffffff] border border-zinc-300 cursor-pointer shadow-2xs" title="Blanco Nieve"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_cards', 'hex_cards', '#f5efe6')" class="w-5 h-5 rounded-full bg-[#f5efe6] border border-zinc-300 cursor-pointer shadow-2xs" title="Crema Seda"></button>
                                    </div>
                                </div>
                                <button 
                                    type="button" 
                                    onclick="abrirPaletaColor('color_cards', 'hex_cards', 'Tarjetas & Contenedores', event)" 
                                    id="btn-paleta-color_cards"
                                    class="w-full mt-3 py-2 px-3 rounded-xl border border-rose-200/90 hover:border-rose-300 bg-white hover:bg-rose-50 text-rose-700 text-xs font-bold flex items-center justify-center gap-2 shadow-2xs transition active:scale-98 cursor-pointer"
                                >
                                    <i class="ph-bold ph-paint-brush-broad text-rose-600 text-sm"></i>
                                    <span>Pintar con el Cuadro</span>
                                </button>
                            </div>

                            <!-- 3. Color Primario / Acento / Botones -->
                            <div class="p-4 bg-rose-50/40 border border-rose-200/80 rounded-2xl space-y-2.5 flex flex-col justify-between">
                                <div class="space-y-2.5">
                                    <label class="block font-bold text-noir text-xs">
                                        Acento Dorado / Botones
                                    </label>
                                    <div class="flex items-center gap-2.5">
                                        <button 
                                            type="button" 
                                            onclick="abrirPaletaColor('color_primario', 'hex_primario', 'Acento Dorado / Botones', event)" 
                                            id="btn-swatch-color_primario"
                                            class="w-10 h-10 rounded-xl cursor-pointer border border-rose-200 p-0.5 bg-white shadow-2xs hover:scale-105 active:scale-95 transition flex items-center justify-center relative group shrink-0"
                                            title="Haz clic para abrir la paleta de colores"
                                        >
                                            <div id="swatch-box-color_primario" class="w-full h-full rounded-lg border border-black/15 shadow-inner" style="background-color: <?= htmlspecialchars($color_primario) ?>;"></div>
                                        </button>
                                        <input type="hidden" id="color_primario" name="color_primario" value="<?= htmlspecialchars($color_primario) ?>">
                                        <input 
                                            type="text" 
                                            id="hex_primario" 
                                            value="<?= htmlspecialchars($color_primario) ?>" 
                                            oninput="sincronizarHexManual('color_primario', this.value)" 
                                            class="w-24 px-2.5 py-1.5 bg-white border border-rose-200 rounded-lg text-xs font-mono text-noir focus:outline-none focus:ring-1 focus:ring-rose-400"
                                        >
                                    </div>
                                    <div class="flex items-center gap-1.5 pt-1">
                                        <button type="button" onclick="aplicarColorRapido('color_primario', 'hex_primario', '#d4af37')" class="w-5 h-5 rounded-full bg-[#d4af37] border border-white/50 cursor-pointer shadow-2xs" title="Oro Garagon"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_primario', 'hex_primario', '#e11d48')" class="w-5 h-5 rounded-full bg-[#e11d48] border border-white/50 cursor-pointer shadow-2xs" title="Maison Rose"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_primario', 'hex_primario', '#e5c158')" class="w-5 h-5 rounded-full bg-[#e5c158] border border-white/50 cursor-pointer shadow-2xs" title="Champán"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_primario', 'hex_primario', '#9f1239')" class="w-5 h-5 rounded-full bg-[#9f1239] border border-white/50 cursor-pointer shadow-2xs" title="Borgoña"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_primario', 'hex_primario', '#059669')" class="w-5 h-5 rounded-full bg-[#059669] border border-white/50 cursor-pointer shadow-2xs" title="Esmeralda"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_primario', 'hex_primario', '#2563eb')" class="w-5 h-5 rounded-full bg-[#2563eb] border border-white/50 cursor-pointer shadow-2xs" title="Zafiro"></button>
                                    </div>
                                </div>
                                <button 
                                    type="button" 
                                    onclick="abrirPaletaColor('color_primario', 'hex_primario', 'Acento Dorado / Botones', event)" 
                                    id="btn-paleta-color_primario"
                                    class="w-full mt-3 py-2 px-3 rounded-xl border border-rose-200/90 hover:border-rose-300 bg-white hover:bg-rose-50 text-rose-700 text-xs font-bold flex items-center justify-center gap-2 shadow-2xs transition active:scale-98 cursor-pointer"
                                >
                                    <i class="ph-bold ph-paint-brush-broad text-rose-600 text-sm"></i>
                                    <span>Pintar con el Cuadro</span>
                                </button>
                            </div>

                            <!-- 4. Color del Texto Principal -->
                            <div class="p-4 bg-rose-50/40 border border-rose-200/80 rounded-2xl space-y-2.5 flex flex-col justify-between">
                                <div class="space-y-2.5">
                                    <label class="block font-bold text-noir text-xs">
                                        Color de Texto de Lectura
                                    </label>
                                    <div class="flex items-center gap-2.5">
                                        <button 
                                            type="button" 
                                            onclick="abrirPaletaColor('color_texto', 'hex_texto', 'Color de Texto de Lectura', event)" 
                                            id="btn-swatch-color_texto"
                                            class="w-10 h-10 rounded-xl cursor-pointer border border-rose-200 p-0.5 bg-white shadow-2xs hover:scale-105 active:scale-95 transition flex items-center justify-center relative group shrink-0"
                                            title="Haz clic para abrir la paleta de colores"
                                        >
                                            <div id="swatch-box-color_texto" class="w-full h-full rounded-lg border border-black/15 shadow-inner" style="background-color: <?= htmlspecialchars($color_texto) ?>;"></div>
                                        </button>
                                        <input type="hidden" id="color_texto" name="color_texto" value="<?= htmlspecialchars($color_texto) ?>">
                                        <input 
                                            type="text" 
                                            id="hex_texto" 
                                            value="<?= htmlspecialchars($color_texto) ?>" 
                                            oninput="sincronizarHexManual('color_texto', this.value)" 
                                            class="w-24 px-2.5 py-1.5 bg-white border border-rose-200 rounded-lg text-xs font-mono text-noir focus:outline-none focus:ring-1 focus:ring-rose-400"
                                        >
                                    </div>
                                    <div class="flex items-center gap-1.5 pt-1">
                                        <button type="button" onclick="aplicarColorRapido('color_texto', 'hex_texto', '#ffffff')" class="w-5 h-5 rounded-full bg-[#ffffff] border border-zinc-300 cursor-pointer shadow-2xs" title="Blanco Puro"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_texto', 'hex_texto', '#f4f4f5')" class="w-5 h-5 rounded-full bg-[#f4f4f5] border border-zinc-300 cursor-pointer shadow-2xs" title="Plata"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_texto', 'hex_texto', '#d4d4d8')" class="w-5 h-5 rounded-full bg-[#d4d4d8] border border-zinc-300 cursor-pointer shadow-2xs" title="Gris"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_texto', 'hex_texto', '#09090b')" class="w-5 h-5 rounded-full bg-[#09090b] border border-zinc-300 cursor-pointer shadow-2xs" title="Negro Noir"></button>
                                        <button type="button" onclick="aplicarColorRapido('color_texto', 'hex_texto', '#292524')" class="w-5 h-5 rounded-full bg-[#292524] border border-zinc-300 cursor-pointer shadow-2xs" title="Café"></button>
                                    </div>
                                </div>
                                <button 
                                    type="button" 
                                    onclick="abrirPaletaColor('color_texto', 'hex_texto', 'Color de Texto de Lectura', event)" 
                                    id="btn-paleta-color_texto"
                                    class="w-full mt-3 py-2 px-3 rounded-xl border border-rose-200/90 hover:border-rose-300 bg-white hover:bg-rose-50 text-rose-700 text-xs font-bold flex items-center justify-center gap-2 shadow-2xs transition active:scale-98 cursor-pointer"
                                >
                                    <i class="ph-bold ph-paint-brush-broad text-rose-600 text-sm"></i>
                                    <span>Pintar con el Cuadro</span>
                                </button>
                            </div>

                        </div>

                        <!-- POPOVER / DROPDOWN FLOTANTE DESPLEGABLE (120 TONOS EXACTOS DE LA PALETA) -->
                        <div id="popover-paleta-colores" class="hidden fixed z-50 bg-white/95 backdrop-blur-md rounded-2xl shadow-2xl border border-rose-200/90 p-3.5 transition-all max-w-[94vw] sm:max-w-[440px] select-none">
                            <!-- Cabecera del Popover -->
                            <div class="flex items-center justify-between border-b border-rose-100 pb-2 mb-2.5">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div id="popover-swatch-actual" class="w-4 h-4 rounded-md border border-black/20 shadow-2xs shrink-0" style="background-color: #0b0910;"></div>
                                    <span id="popover-titulo-campo" class="font-bold text-xs text-rose-950 truncate max-w-[170px]">Fondo Web</span>
                                    <span id="popover-hex-actual" class="font-mono text-[11px] font-bold text-noir">#0b0910</span>
                                </div>
                                <button type="button" onclick="cerrarPaletaColor()" class="w-6 h-6 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 flex items-center justify-center transition cursor-pointer shrink-0">
                                    <i class="ph-bold ph-x text-xs"></i>
                                </button>
                            </div>

                            <!-- Matriz de 120 Colores (12 columnas x 10 filas) -->
                            <div class="overflow-x-auto pb-1 hide-scrollbar">
                                <div style="display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 3px;" class="min-w-[320px]">
                                    <?php for ($fila = 0; $fila < 10; $fila++): ?>
                                        <?php for ($col = 0; $col < 12; $col++): ?>
                                            <?php $hexCol = $matriz_colores[$col][$fila]; ?>
                                            <button 
                                                type="button" 
                                                onclick="aplicarColorDesdePaleta('<?= $hexCol ?>')" 
                                                class="celda-paleta w-full aspect-square rounded-[3px] border border-black/15 shadow-2xs hover:scale-135 hover:z-30 hover:shadow-md transition-transform duration-100 cursor-pointer" 
                                                style="background-color: <?= $hexCol ?>;" 
                                                data-hex="<?= $hexCol ?>"
                                                title="<?= $hexCol ?>"
                                            >
                                            </button>
                                        <?php endfor; ?>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <div class="flex items-center justify-between text-[10px] text-zinc-400 mt-2 pt-1.5 border-t border-rose-100/60 font-mono">
                                <span>120 colores &bull; Paleta Cromática Completa (12x10)</span>
                                <button type="button" onclick="cerrarPaletaColor()" class="text-rose-600 font-bold hover:underline cursor-pointer">Listo / Cerrar</button>
                            </div>
                        </div>

                    </div>

                    <!-- SECCIÓN B: TIPOGRAFÍA & ESCALA NUMÉRICA CON EJEMPLO EN VIVO -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-2">
                        
                        <!-- Columna Izquierda: Selectores -->
                        <div class="space-y-4">
                            
                            <!-- Variedad de Tipografías -->
                            <div>
                                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                                    Familia Tipográfica de la Tienda (Gran Variedad)
                                </label>
                                <select id="fuente_titulos" name="fuente_titulos" onchange="actualizarEstiloEnVivo()" class="w-full px-4 py-3 bg-white border border-rose-200 rounded-xl text-sm font-semibold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
                                    <optgroup label="👑 Serif de Alta Perfumería & Lujo">
                                        <option value="Cinzel" <?= ($fuente_titulos === 'Cinzel') ? 'selected' : '' ?>>Cinzel (Romana Clásica Imperial)</option>
                                        <option value="Playfair Display" <?= ($fuente_titulos === 'Playfair Display') ? 'selected' : '' ?>>Playfair Display (Haute Parfumerie)</option>
                                        <option value="Cormorant Garamond" <?= ($fuente_titulos === 'Cormorant Garamond') ? 'selected' : '' ?>>Cormorant Garamond (Elegante & Refinada)</option>
                                        <option value="Bodoni Moda" <?= ($fuente_titulos === 'Bodoni Moda') ? 'selected' : '' ?>>Bodoni Moda (Alta Costura & Vogue)</option>
                                        <option value="Marcellus" <?= ($fuente_titulos === 'Marcellus') ? 'selected' : '' ?>>Marcellus (Inscripciones Majestuosas)</option>
                                        <option value="Prata" <?= ($fuente_titulos === 'Prata') ? 'selected' : '' ?>>Prata (Diseño Editorial)</option>
                                        <option value="Italiana" <?= ($fuente_titulos === 'Italiana') ? 'selected' : '' ?>>Italiana (Belleza Italiana & Joyería)</option>
                                    </optgroup>
                                    <optgroup label="💎 Sans-Serif Modernas & Minimalistas">
                                        <option value="Plus Jakarta Sans" <?= ($fuente_titulos === 'Plus Jakarta Sans') ? 'selected' : '' ?>>Plus Jakarta Sans (Geométrica Ultra-Nítida)</option>
                                        <option value="Montserrat" <?= ($fuente_titulos === 'Montserrat') ? 'selected' : '' ?>>Montserrat (Moderna & Comercial)</option>
                                        <option value="Outfit" <?= ($fuente_titulos === 'Outfit') ? 'selected' : '' ?>>Outfit (Vanguardista & Limpia)</option>
                                        <option value="Poppins" <?= ($fuente_titulos === 'Poppins') ? 'selected' : '' ?>>Poppins (Amigable & Elegante)</option>
                                        <option value="Inter" <?= ($fuente_titulos === 'Inter') ? 'selected' : '' ?>>Inter (Claridad Suiza)</option>
                                        <option value="Raleway" <?= ($fuente_titulos === 'Raleway') ? 'selected' : '' ?>>Raleway (Art Déco Delicada)</option>
                                        <option value="Urbanist" <?= ($fuente_titulos === 'Urbanist') ? 'selected' : '' ?>>Urbanist (Minimalismo Futurista)</option>
                                    </optgroup>
                                    <optgroup label="✨ Cursivas & Exclusivas de Autor">
                                        <option value="Great Vibes" <?= ($fuente_titulos === 'Great Vibes') ? 'selected' : '' ?>>Great Vibes (Manuscrita Caligráfica)</option>
                                        <option value="Alex Brush" <?= ($fuente_titulos === 'Alex Brush') ? 'selected' : '' ?>>Alex Brush (Firma Fluida & Exclusiva)</option>
                                        <option value="Cinzel Decorative" <?= ($fuente_titulos === 'Cinzel Decorative') ? 'selected' : '' ?>>Cinzel Decorative (Monogramas & Majestad)</option>
                                    </optgroup>
                                </select>
                            </div>

                            <!-- Escala de Tamaño Numérico (12, 13, 14, 15, 16, 17, 18...) -->
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px]">
                                        Tamaño de Letra Base de la Web
                                    </label>
                                    <span class="text-xs font-mono font-bold px-2 py-0.5 rounded-md bg-rose-100 text-rose-800" id="label-tamano-actual">
                                        <?= intval($tamano_letra ?: 14) ?>px
                                    </span>
                                </div>

                                <!-- Botonera Rápida Numérica 12 - 20 -->
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <?php foreach ([12, 13, 14, 15, 16, 17, 18, 20] as $numTam): ?>
                                        <button 
                                            type="button" 
                                            onclick="fijarTamanoLetra(<?= $numTam ?>)" 
                                            class="btn-num-tam w-9 h-9 rounded-xl border text-xs font-bold transition cursor-pointer flex items-center justify-center <?= intval($tamano_letra ?: 14) == $numTam ? 'bg-rose-600 text-white border-rose-600 shadow-xs' : 'bg-white border-rose-200 text-zinc-700 hover:bg-rose-50' ?>"
                                            data-tam="<?= $numTam ?>"
                                        >
                                            <?= $numTam ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Slider continuo -->
                                <div class="pt-2">
                                    <input 
                                        type="range" 
                                        id="tamano_letra" 
                                        name="tamano_letra" 
                                        min="12" 
                                        max="22" 
                                        step="1" 
                                        value="<?= intval($tamano_letra ?: 14) ?>" 
                                        oninput="sliderTamanoLetra(this.value)" 
                                        class="w-full accent-rose-600 cursor-pointer"
                                    >
                                    <div class="flex justify-between text-[10px] text-zinc-400 font-mono">
                                        <span>12px (Compacto)</span>
                                        <span>14px (Estándar)</span>
                                        <span>16px (Mediano)</span>
                                        <span>20px (Grande)</span>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- Columna Derecha: EJEMPLO EN VIVO DINÁMICO -->
                        <div class="space-y-2">
                            <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px]">
                                Ejemplo en Vivo (Así se verá en la Tienda)
                            </label>

                            <!-- Contenedor de Previsualización que responde en tiempo real -->
                            <div id="simulador-tienda" class="p-5 rounded-2xl border transition-all duration-300 shadow-md flex flex-col justify-between" style="background-color: <?= htmlspecialchars($color_fondo) ?>; color: <?= htmlspecialchars($color_texto) ?>;">
                                
                                <div class="flex items-center justify-between border-b pb-3 mb-3" style="border-color: rgba(255,255,255,0.1);">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs shadow-xs" id="simulador-logo" style="background-color: <?= htmlspecialchars($color_primario) ?>; color: <?= htmlspecialchars($color_fondo) ?>;">
                                            <i class="ph-bold ph-sparkle"></i>
                                        </div>
                                        <span id="simulador-marca" class="font-bold text-sm tracking-wide" style="font-family: <?= htmlspecialchars($fuente_titulos) ?>; font-size: <?= intval($tamano_letra ?: 14) + 2 ?>px;">
                                            <?= htmlspecialchars($nombre_tienda) ?>
                                        </span>
                                    </div>
                                    <span class="text-[10px] uppercase font-bold tracking-widest px-2 py-0.5 rounded-full" id="simulador-tag" style="background-color: rgba(212,175,55,0.15); color: <?= htmlspecialchars($color_primario) ?>;">
                                        Vista Previa
                                    </span>
                                </div>

                                <!-- Tarjeta simulada de Perfume -->
                                <div id="simulador-card" class="p-4 rounded-xl border transition-all duration-300 flex gap-3.5 items-center" style="background-color: <?= htmlspecialchars($color_cards) ?>; border-color: rgba(255,255,255,0.12);">
                                    <div class="w-14 h-14 rounded-lg bg-white/10 flex items-center justify-center overflow-hidden shrink-0">
                                        <img src="/Tienda_perfumenes/uploads/productos/producto_1793295969_6ae3866195118.webp" alt="Yara" class="w-full h-full object-cover">
                                    </div>

                                    <div class="flex-1 min-w-0">
                                        <span class="text-[10px] uppercase font-mono block opacity-60">Lattafa Perfumes</span>
                                        <h5 id="simulador-prod-nombre" class="font-bold truncate leading-tight" style="font-family: <?= htmlspecialchars($fuente_titulos) ?>; font-size: <?= intval($tamano_letra ?: 14) + 1 ?>px;">
                                            Yara Candy Eau de Parfum
                                        </h5>
                                        <p id="simulador-prod-desc" class="opacity-75 leading-relaxed truncate" style="font-size: <?= intval($tamano_letra ?: 14) ?>px;">
                                            Grosellas dulces, vainilla, ámbar cálido y almizcle.
                                        </p>
                                    </div>

                                    <div class="text-right shrink-0">
                                        <span id="simulador-precio" class="font-extrabold block" style="color: <?= htmlspecialchars($color_primario) ?>; font-size: <?= intval($tamano_letra ?: 14) + 3 ?>px;">
                                            $48.00
                                        </span>
                                        <button type="button" id="simulador-btn" class="mt-1 px-3 py-1 rounded-lg text-xs font-bold shadow-xs" style="background-color: <?= htmlspecialchars($color_primario) ?>; color: #0b0910;">
                                            Comprar
                                        </button>
                                    </div>
                                </div>

                                <div class="mt-3 text-center">
                                    <span class="text-[11px] opacity-60" style="font-size: <?= max(10, intval($tamano_letra ?: 14) - 2) ?>px;">
                                        Texto en escala: <?= intval($tamano_letra ?: 14) ?>px | Tipografía: <?= htmlspecialchars($fuente_titulos) ?>
                                    </span>
                                </div>

                            </div>
                        </div>

                    </div>

                    <div class="flex justify-end pt-4 border-t border-rose-100">
                        <button type="button" id="btn-guardar-estilos" class="px-6 py-3.5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold text-xs uppercase tracking-wider shadow-md shadow-rose-400/30 transition active:scale-95 flex items-center gap-2 cursor-pointer">
                            <i class="ph-bold ph-floppy-disk text-base"></i>
                            <span>Guardar Estilos & Colores</span>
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
