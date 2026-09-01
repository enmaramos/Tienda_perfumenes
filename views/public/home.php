<?php
// Conexión a la base de datos
include 'config/conexion.php'; // Ajusta la ruta a tu conexion.php si es necesario

// 1. OBTENER CONFIGURACIÓN WEB (Modo Manual vs Automático)
$res_config = $conn->query("SELECT * FROM configuracion_web WHERE id = 1");
if ($res_config && $res_config->num_rows > 0) {
    $config_web = $res_config->fetch_assoc();
    $modo_actual = $config_web['modo_bestsellers'];
    $min_ventas = intval($config_web['minimo_ventas_bestseller'] ?? 3);
} else {
    $modo_actual = 'manual';
    $min_ventas = 3;
}

// 2. CONSULTA: NUEVOS INGRESOS (Solo los que tienen Mostrar en Inicio activo)
$sql_nuevos = "SELECT * FROM productos 
               WHERE destacado_nuevo = 1 AND activo = 1 
               ORDER BY nombre ASC";
$res_nuevos = $conn->query($sql_nuevos);

// 3. CONSULTA: BEST SELLERS (Según el Modo Activo)
if ($modo_actual === 'automatico') {
    // Modo Automático: Por récord de ventas, excluyendo los apagados manualmente (ocultar_bestseller_auto = 0)
    $sql_bestsellers = "SELECT p.*, SUM(dv.cantidad) as total_vendido 
                        FROM productos p 
                        INNER JOIN detalle_ventas dv ON p.id = dv.producto_id 
                        WHERE p.activo = 1 
                          AND p.stock_actual > 0 
                          AND p.destacado_bestseller = 0 
                          AND p.ocultar_bestseller_auto = 0 
                        GROUP BY p.id 
                        HAVING total_vendido >= {$min_ventas} 
                        ORDER BY total_vendido DESC, p.nombre ASC 
                        LIMIT 8";
} else {
    // Modo Manual: Solo los marcados con Mostrar en Inicio
    $sql_bestsellers = "SELECT * FROM productos 
                        WHERE destacado_bestseller = 1 AND activo = 1 
                        ORDER BY nombre ASC 
                        LIMIT 8";
}
$res_bestsellers = $conn->query($sql_bestsellers);
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>LUMINA | Sophisticated Fragrances</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link
        href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,400;0,500;0,600;0,700;1,400&amp;family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap"
        rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap"
        rel="stylesheet" />

    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "on-tertiary-fixed-variant": "#4f4538",
                        "on-primary": "#ffffff",
                        "on-surface": "#1a1c1c",
                        "secondary-fixed-dim": "#abcbdd",
                        "on-secondary-container": "#4a6878",
                        "on-secondary-fixed": "#001f2b",
                        "surface-dim": "#dadada",
                        "on-secondary": "#ffffff",
                        "error-container": "#ffdad6",
                        "surface": "#f9f9f9",
                        "error": "#ba1a1a",
                        "on-surface-variant": "#504444",
                        "on-tertiary-container": "#605647",
                        "secondary-container": "#c7e7fa",
                        "surface-container-low": "#f3f3f4",
                        "on-primary-container": "#734e4e",
                        "outline-variant": "#d4c2c2",
                        "surface-variant": "#e2e2e2",
                        "surface-container": "#eeeeee",
                        "on-error-container": "#93000a",
                        "primary": "#7b5455",
                        "surface-container-highest": "#e2e2e2",
                        "on-tertiary-fixed": "#221a0f",
                        "surface-bright": "#f9f9f9",
                        "inverse-surface": "#2f3131",
                        "background": "#f9f9f9",
                        "tertiary-container": "#daccba",
                        "primary-fixed-dim": "#ecbaba",
                        "outline": "#827473",
                        "on-primary-fixed-variant": "#613d3e",
                        "on-secondary-fixed-variant": "#2c4b59",
                        "on-tertiary": "#ffffff",
                        "secondary-fixed": "#c7e7fa",
                        "on-background": "#1a1c1c",
                        "inverse-on-surface": "#f0f1f1",
                        "inverse-primary": "#ecbaba",
                        "tertiary-fixed-dim": "#d2c4b2",
                        "tertiary-fixed": "#efe0cd",
                        "surface-container-lowest": "#ffffff",
                        "primary-container": "#f4c2c2",
                        "surface-tint": "#7b5455",
                        "on-primary-fixed": "#2f1314",
                        "secondary": "#446272",
                        "primary-fixed": "#ffdad9",
                        "on-error": "#ffffff",
                        "surface-container-high": "#e8e8e8",
                        "tertiary": "#675d4e"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "margin-mobile": "20px",
                        "stack-lg": "48px",
                        "section-padding": "64px",
                        "stack-sm": "8px",
                        "gutter": "16px",
                        "unit": "4px",
                        "stack-md": "24px"
                    },
                    "fontFamily": {
                        "title-sm": ["Noto Serif"],
                        "label-caps": ["Plus Jakarta Sans"],
                        "display-lg": ["Noto Serif"],
                        "body-lg": ["Plus Jakarta Sans"],
                        "body-md": ["Plus Jakarta Sans"],
                        "headline-md": ["Noto Serif"],
                        "button": ["Plus Jakarta Sans"]
                    },
                    "fontSize": {
                        "title-sm": ["20px", {
                            "lineHeight": "1.4",
                            "fontWeight": "500"
                        }],
                        "label-caps": ["12px", {
                            "lineHeight": "1",
                            "letterSpacing": "0.1em",
                            "fontWeight": "700"
                        }],
                        "display-lg": ["40px", {
                            "lineHeight": "1.2",
                            "letterSpacing": "-0.02em",
                            "fontWeight": "600"
                        }],
                        "body-lg": ["18px", {
                            "lineHeight": "1.6",
                            "fontWeight": "400"
                        }],
                        "body-md": ["16px", {
                            "lineHeight": "1.6",
                            "fontWeight": "400"
                        }],
                        "headline-md": ["28px", {
                            "lineHeight": "1.3",
                            "fontWeight": "500"
                        }],
                        "button": ["14px", {
                            "lineHeight": "1",
                            "letterSpacing": "0.02em",
                            "fontWeight": "600"
                        }]
                    }
                },
            },
        }
    </script>
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        .hide-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .hide-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        body {
            min-height: max(884px, 100dvh);
        }
    </style>
</head>

<body class="bg-background text-on-background font-body-md antialiased">
    <!-- Top App Bar -->
    <header
        class="fixed top-0 left-0 w-full z-50 flex justify-between items-center px-6 h-16 bg-white/80 dark:bg-stone-950/80 backdrop-blur-md border-b border-rose-50 dark:border-stone-900 shadow-sm shadow-rose-100/20">
        <div class="flex items-center">
            <img src="rosa_sin_fondo.png" alt="Logo" class="h-8 w-auto">
        </div>
        <h1 class="text-2xl font-serif tracking-widest text-rose-400 dark:text-rose-200">LUMINA</h1>
        <div class="flex items-center">
            <span class="material-symbols-outlined text-rose-300 dark:text-rose-200 cursor-pointer">shopping_bag</span>
        </div>
    </header>

    <main class="pt-16 pb-24">
        <!-- Hero Section -->
        <section class="relative w-full overflow-hidden bg-surface-container-lowest">
            <div class="flex flex-col md:flex-row items-center">
                <div class="w-full md:w-1/2 relative h-[450px] md:h-[600px]">
                    <img alt="Hero Fragrance" class="w-full h-full object-cover"
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuD7DKPkYZ4DS_OyuwISUWHK-UaIVtjqrW4Bw9Qx-CmGISKcXkwUOY6Fms_HtyfKu1Z3YlAzxA04UJhnJoJTF91VugORKCnA9UgiMc415Nv6VAY6SAncu_R5wfH_KJ0rPH_xS8wsA0pO95QLwAinnLHFOCaIpZxxQlIx3jUS60Qt04Ezu8FQHm-vIrCx0mMpqLgtsJKnvDv-FI3YaY2UBH2MYJIpJ7meU2EUFtSoH7LISmTse9KFACtNouGT-7hKNNUr8kPRW30nrejK" />
                    <div class="absolute inset-0 bg-gradient-to-t from-background/40 to-transparent"></div>
                </div>
                <div
                    class="w-full md:w-1/2 px-margin-mobile py-stack-lg flex flex-col items-center md:items-start text-center md:text-left">
                    <span class="font-label-caps text-label-caps text-primary uppercase mb-stack-sm">Elegancia &amp; Esencia</span>
                    <h2 class="font-display-lg text-display-lg text-primary mb-stack-md">Lumina Fragancias</h2>
                    <p class="font-body-lg text-body-lg text-on-surface-variant max-w-md mb-stack-lg leading-relaxed">
                        Somos una empresa apasionada por el arte de la perfumería. Creemos que cada fragancia es una extensión de tu personalidad única y luminosa.
                    </p>
                    <a href="catalogo"
                        class="bg-primary-container text-on-primary-fixed-variant font-button text-button px-8 py-4 rounded-full shadow-lg shadow-rose-100/50 hover:scale-105 transition-transform inline-block text-center">
                        Ver todos nuestros productos
                    </a>
                </div>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- SECCIÓN: NUEVOS INGRESOS (DINÁMICA)                       -->
        <!-- ========================================================= -->
        <section class="py-section-padding px-margin-mobile">
            <div class="flex justify-between items-end mb-stack-md">
                <div>
                    <h3 class="font-headline-md text-headline-md text-primary">Nuevos Ingresos</h3>
                    <div class="h-1 w-12 bg-primary-container mt-2"></div>
                </div>
                <a href="catalogo" class="font-label-caps text-label-caps text-secondary uppercase">Ver más</a>
            </div>

            <div class="flex overflow-x-auto gap-gutter hide-scrollbar snap-x pb-4">
                <?php if ($res_nuevos && $res_nuevos->num_rows > 0) : ?>
                    <?php while ($prod_nuevo = $res_nuevos->fetch_assoc()) :
                        $img_nuevo = !empty($prod_nuevo['imagen_url']) ? '/Tienda_perfumenes/' . $prod_nuevo['imagen_url'] : 'https://via.placeholder.com/300';
                    ?>
                        <div class="min-w-[240px] max-w-[240px] snap-start group flex flex-col justify-between">
                            <div>
                                <div class="aspect-[3/4] bg-tertiary-fixed rounded-xl overflow-hidden mb-4 shadow-sm group-hover:shadow-md transition-shadow relative">
                                    <img alt="<?= htmlspecialchars($prod_nuevo['nombre']); ?>"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                        src="<?= $img_nuevo; ?>" />
                                    <?php if ($prod_nuevo['stock_actual'] <= 0): ?>
                                        <span class="absolute top-2 left-2 bg-stone-900/80 backdrop-blur-md text-white text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider">Agotado</span>
                                    <?php endif; ?>
                                </div>
                                <p class="font-label-caps text-label-caps text-outline mb-1 uppercase">SKU: <?= htmlspecialchars($prod_nuevo['sku']); ?></p>
                                <h4 class="font-title-sm text-title-sm text-on-surface mb-1 truncate" title="<?= htmlspecialchars($prod_nuevo['nombre']); ?>">
                                    <?= htmlspecialchars($prod_nuevo['nombre']); ?>
                                </h4>
                            </div>
                            <p class="font-body-md text-body-md text-primary font-bold mt-1">$<?= number_format($prod_nuevo['precio_venta'], 2); ?></p>
                        </div>
                    <?php endwhile; ?>
                <?php else : ?>
                    <p class="text-sm text-on-surface-variant italic py-4">No hay nuevos ingresos disponibles por el momento.</p>
                <?php endif; ?>
            </div>

            <div class="mt-stack-lg flex justify-center">
                <a href="catalogo"
                    class="border-2 border-primary-container text-primary font-button text-button px-10 py-3 rounded-full hover:bg-primary-container hover:text-on-primary-fixed-variant transition-colors uppercase tracking-widest">
                    Explorar Colección
                </a>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- SECCIÓN: BEST SELLERS (DINÁMICA)                          -->
        <!-- ========================================================= -->
        <section class="py-section-padding px-margin-mobile bg-tertiary-container/20">
            <div class="text-center mb-stack-lg">
                <h3 class="font-headline-md text-headline-md text-primary">Nuestros Best Sellers</h3>
                <p class="font-body-md text-body-md text-on-surface-variant mt-2 italic">Las fragancias favoritas de nuestra comunidad</p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-gutter">
                <?php if ($res_bestsellers && $res_bestsellers->num_rows > 0) : ?>
                    <?php while ($best = $res_bestsellers->fetch_assoc()) :
                        $img_best = !empty($best['imagen_url']) ? '/Tienda_perfumenes/' . $best['imagen_url'] : 'https://via.placeholder.com/300';
                        $msj_wpp = urlencode("Hola, me interesa pedir la fragancia: " . $best['nombre'] . " (SKU: " . $best['sku'] . ")");
                    ?>
                        <div class="bg-white rounded-2xl p-3 shadow-[0_10px_25px_-5px_rgba(244,194,194,0.2)] flex flex-col justify-between">
                            <div>
                                <div class="aspect-square rounded-xl overflow-hidden mb-3 bg-surface relative">
                                    <img alt="<?= htmlspecialchars($best['nombre']); ?>" class="w-full h-full object-cover <?= $best['stock_actual'] <= 0 ? 'opacity-50 grayscale' : ''; ?>"
                                        src="<?= $img_best; ?>" />
                                    <?php if ($best['stock_actual'] <= 0): ?>
                                        <span class="absolute top-2 left-2 bg-stone-900/80 backdrop-blur-md text-white text-[9px] font-bold px-2 py-0.5 rounded-full uppercase">Agotado</span>
                                    <?php endif; ?>
                                </div>
                                <div class="px-1">
                                    <p class="text-[10px] font-label-caps text-outline uppercase mb-1">SKU: <?= htmlspecialchars($best['sku']); ?></p>
                                    <h5 class="font-title-sm text-[15px] text-on-surface leading-tight mb-1 truncate" title="<?= htmlspecialchars($best['nombre']); ?>">
                                        <?= htmlspecialchars($best['nombre']); ?>
                                    </h5>
                                    <p class="font-body-md text-primary font-bold text-sm mb-3">$<?= number_format($best['precio_venta'], 2); ?></p>
                                </div>
                            </div>

                            <a href="https://wa.me/1234567890?text=<?= $msj_wpp; ?>" target="_blank"
                                class="w-full bg-[#25D366] text-white rounded-xl py-2 flex items-center justify-center gap-1.5 text-[12px] font-button hover:opacity-90 transition-opacity">
                                <span class="material-symbols-outlined text-[16px]">chat</span>
                                Ver Producto
                            </a>
                        </div>
                    <?php endwhile; ?>
                <?php else : ?>
                    <div class="col-span-2 sm:col-span-4 text-center py-6 text-sm text-on-surface-variant italic">
                        Próximamente más fragancias destacadas.
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Newsletter -->
        <section class="py-section-padding px-margin-mobile text-center">
            <h4 class="font-title-sm text-title-sm text-primary mb-stack-sm">Únete a nuestra luz</h4>
            <p class="font-body-md text-body-md text-on-surface-variant mb-stack-md px-4">Recibe novedades sobre lanzamientos exclusivos y tips de cuidado de fragancias.</p>
            <div class="flex flex-col gap-unit max-w-md mx-auto">
                <input
                    class="w-full border-none bg-white rounded-xl px-6 py-4 shadow-sm focus:ring-2 focus:ring-primary-container text-body-md"
                    placeholder="Tu correo electrónico" type="email" />
                <button
                    class="mt-4 bg-secondary-container text-on-secondary-container font-button text-button py-4 rounded-xl uppercase tracking-widest shadow-sm">Suscribirme</button>
            </div>
        </section>
    </main>

    <!-- Bottom Nav Bar -->
    <nav
        class="fixed bottom-0 left-0 w-full z-50 flex justify-around items-center px-4 py-3 pb-safe bg-white/90 dark:bg-stone-950/90 backdrop-blur-xl border-t border-rose-50 dark:border-stone-900 shadow-[0_-4px_20px_rgba(244,194,194,0.15)] rounded-t-2xl">
        <a class="flex flex-col items-center justify-center text-rose-400 dark:text-rose-300 scale-110 transition-transform"
            href="inicio">
            <span class="material-symbols-outlined" data-icon="home" style="font-variation-settings: 'FILL' 1;">home</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">Home</span>
        </a>
        <a class="flex flex-col items-center justify-center text-stone-400 dark:text-stone-600 hover:text-rose-300 transition-colors"
            href="catalogo">
            <span class="material-symbols-outlined" data-icon="auto_stories">auto_stories</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">Catalog</span>
        </a>
        <a class="flex flex-col items-center justify-center text-stone-400 dark:text-stone-600 hover:text-rose-300 transition-colors"
            href="contacto">
            <span class="material-symbols-outlined" data-icon="contact_support">contact_support</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">Contact</span>
        </a>
    </nav>
</body>

</html>