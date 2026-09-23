<?php
// Conexión a la base de datos
include 'config/conexion.php';

// Zona Horaria Local
date_default_timezone_set('America/Managua');

// CONFIGURACIÓN DE MONEDA (Cámbialo a 'C$' cuando pasen a córdobas)
$moneda = '$';

// 1. CONFIGURACIÓN WEB
$res_config = $conn->query("SELECT * FROM configuracion_web WHERE id = 1");
if ($res_config && $res_config->num_rows > 0) {
    $config_web = $res_config->fetch_assoc();
    $modo_actual = $config_web['modo_bestsellers'];
    $min_ventas = intval($config_web['minimo_ventas_bestseller'] ?? 3);
} else {
    $modo_actual = 'manual';
    $min_ventas = 3;
}

// 2. DETECTOR DE FESTIVIDADES: AMBIENTES CÁLIDOS, ALEGRES Y BRILLANTES
function clasificarCampana($nombre_campana) {
    $nombre_lower = mb_strtolower($nombre_campana, 'UTF-8');

    // NAVIDAD: Rojo rubí festivo y marco champán
    if (strpos($nombre_lower, 'navidad') !== false || strpos($nombre_lower, 'navideñ') !== false || strpos($nombre_lower, 'diciembre') !== false) {
        return [
            'id_cat' => 'navidad',
            'etiqueta_tab' => '🎄 Especial Navideño',
            'titulo_evento' => 'Magia & Colección Navideña',
            'subtitulo_evento' => 'El obsequio perfecto de gala para iluminar estas fiestas',
            'icono' => 'ac_unit',
            'badge_clase' => 'bg-red-600/30 text-red-200 border-red-400/80',
            'banner_clase' => 'from-red-900/70 via-red-950/40 to-stone-950/90',
            'borde_podio' => 'border-amber-400/90 shadow-[0_0_40px_rgba(239,68,68,0.25)]',
            'glow_aura' => 'rgba(239, 68, 68, 0.35)',
            'btn_estilo' => 'from-red-600 via-amber-500 to-red-600 text-white shadow-red-900/40'
        ];
    } 
    // DÍA DE LAS MADRES: Rosa fucsia / rubí radiante
    elseif (strpos($nombre_lower, 'madre') !== false || strpos($nombre_lower, 'mamá') !== false) {
        return [
            'id_cat' => 'madres',
            'etiqueta_tab' => '🌸 Día de las Madres',
            'titulo_evento' => 'Homenaje al Día de las Madres',
            'subtitulo_evento' => 'Fragancias sublimes creadas para honrar su amor eterno',
            'icono' => 'favorite',
            'badge_clase' => 'bg-rose-500/30 text-rose-200 border-rose-300/80',
            'banner_clase' => 'from-rose-900/70 via-pink-950/40 to-stone-950/90',
            'borde_podio' => 'border-rose-400/90 shadow-[0_0_40px_rgba(244,63,94,0.25)]',
            'glow_aura' => 'rgba(244, 63, 94, 0.35)',
            'btn_estilo' => 'from-rose-500 via-pink-500 to-rose-600 text-white shadow-rose-900/40'
        ];
    } 
    // DÍA DEL PADRE: Zafiro noble y brillante
    elseif (strpos($nombre_lower, 'padre') !== false || strpos($nombre_lower, 'papá') !== false) {
        return [
            'id_cat' => 'padres',
            'etiqueta_tab' => '👔 Día del Padre',
            'titulo_evento' => 'Edición Exclusiva Día del Padre',
            'subtitulo_evento' => 'Maderas nobles y resinas que proyectan carácter y distinción',
            'icono' => 'military_tech',
            'badge_clase' => 'bg-sky-500/30 text-sky-200 border-sky-300/80',
            'banner_clase' => 'from-sky-900/70 via-blue-950/40 to-stone-950/90',
            'borde_podio' => 'border-sky-400/90 shadow-[0_0_40px_rgba(14,165,233,0.25)]',
            'glow_aura' => 'rgba(14, 165, 233, 0.35)',
            'btn_estilo' => 'from-sky-500 via-blue-600 to-sky-600 text-white shadow-sky-900/40'
        ];
    } 
    // SAN VALENTÍN / AMOR Y AMISTAD
    elseif (strpos($nombre_lower, 'amor') !== false || strpos($nombre_lower, 'san valentín') !== false || strpos($nombre_lower, 'valentin') !== false) {
        return [
            'id_cat' => 'sanvalentin',
            'etiqueta_tab' => '💖 San Valentín',
            'titulo_evento' => 'Especial Amor & Amistad',
            'subtitulo_evento' => 'Notas embriagadoras para celebrar la complicidad y el afecto',
            'icono' => 'volunteer_activism',
            'badge_clase' => 'bg-pink-500/30 text-pink-200 border-pink-300/80',
            'banner_clase' => 'from-pink-900/70 via-rose-950/40 to-stone-950/90',
            'borde_podio' => 'border-pink-400/90 shadow-[0_0_40px_rgba(236,72,153,0.25)]',
            'glow_aura' => 'rgba(236, 72, 153, 0.35)',
            'btn_estilo' => 'from-pink-500 via-rose-500 to-pink-600 text-white shadow-pink-900/40'
        ];
    } 
    // BLACK WEEKEND
    elseif (strpos($nombre_lower, 'black') !== false || strpos($nombre_lower, 'liquidac') !== false) {
        return [
            'id_cat' => 'flash',
            'etiqueta_tab' => '⚡ Black Weekend',
            'titulo_evento' => 'Venta Relámpago Black Weekend',
            'subtitulo_evento' => 'Oportunidad de privilegio: piezas seleccionadas con precio de liquidación',
            'icono' => 'bolt',
            'badge_clase' => 'bg-amber-500/30 text-amber-200 border-amber-300/80',
            'banner_clase' => 'from-amber-950/60 via-stone-900 to-stone-950/90',
            'borde_podio' => 'border-amber-400/90 shadow-[0_0_40px_rgba(245,158,11,0.25)]',
            'glow_aura' => 'rgba(245, 158, 11, 0.35)',
            'btn_estilo' => 'from-gold-500 via-amber-400 to-gold-500 text-black font-bold shadow-gold-900/40'
        ];
    }

    // GENERAL
    return [
        'id_cat' => 'semana',
        'etiqueta_tab' => '✨ Oferta de Semana',
        'titulo_evento' => 'Edición en Oferta Especial',
        'subtitulo_evento' => 'Precios de privilegio por tiempo limitado en piezas destacadas',
        'icono' => 'local_offer',
        'badge_clase' => 'bg-gold-500/20 text-gold-300 border-gold-400/60',
        'banner_clase' => 'from-stone-900 via-stone-950 to-black',
        'borde_podio' => 'border-gold-400/80 shadow-[0_0_35px_rgba(219,174,83,0.22)]',
        'glow_aura' => 'rgba(219, 174, 83, 0.25)',
        'btn_estilo' => 'from-gold-500 via-gold-400 to-gold-500 text-black font-bold shadow-gold-900/30'
    ];
}

// 3. CONSULTA ESTRICTA DE OFERTAS: SOLO ACTIVAS Y NO EXPIRADAS
$ahora_sql = date('Y-m-d H:i:s');
$sql_promos_home = "SELECT pr.nombre AS promo_nombre, pr.tipo_promocion, pr.valor_descuento, pr.fecha_fin, pr.activo,
                           p.id, p.nombre, p.sku, p.precio_venta, p.imagen_url, p.stock_actual,
                           c.nombre AS categoria_nombre
                    FROM promociones pr
                    INNER JOIN producto_promocion pp ON pr.id = pp.promocion_id
                    INNER JOIN productos p ON pp.producto_id = p.id
                    LEFT JOIN categorias c ON p.categoria_id = c.id
                    WHERE pr.activo = 1 
                      AND p.activo = 1 
                      AND (pr.fecha_fin IS NULL OR pr.fecha_fin >= '{$ahora_sql}')
                    ORDER BY pr.id DESC 
                    LIMIT 10";
$res_promos_home = $conn->query($sql_promos_home);
$promos_home_data = [];
$campanas_disponibles = [];

if ($res_promos_home && $res_promos_home->num_rows > 0) {
    while ($promo = $res_promos_home->fetch_assoc()) {
        if (!empty($promo['fecha_fin']) && strtotime($promo['fecha_fin']) < time()) {
            continue; 
        }

        $precio_orig = floatval($promo['precio_venta']);
        $val_desc = floatval($promo['valor_descuento']);
        if ($promo['tipo_promocion'] === 'PORCENTAJE') {
            $precio_final = $precio_orig - ($precio_orig * ($val_desc / 100));
            $tag_descuento = '-' . intval($val_desc) . '%';
        } else {
            $precio_final = max(0, $precio_orig - $val_desc);
            $tag_descuento = '-' . $moneda . number_format($val_desc, 2);
        }
        
        $tema = clasificarCampana($promo['promo_nombre']);
        $promo['tema_visual'] = $tema;
        $promo['categoria_tab'] = $tema['id_cat'];
        $promo['precio_final'] = $precio_final;
        $promo['tag_descuento'] = $tag_descuento;
        $promo['imagen_completa'] = !empty($promo['imagen_url']) ? '/Tienda_perfumenes/' . $promo['imagen_url'] : 'https://via.placeholder.com/400';
        $promo['fecha_fin_iso'] = !empty($promo['fecha_fin']) ? date('Y-m-d\TH:i:s', strtotime($promo['fecha_fin'])) : '';
        $promo['fecha_fin_humana'] = !empty($promo['fecha_fin']) ? date('d/m/Y', strtotime($promo['fecha_fin'])) : 'Sin límite';

        $promos_home_data[] = $promo;
        $campanas_disponibles[$tema['id_cat']] = [
            'etiqueta' => $tema['etiqueta_tab'],
            'icono' => $tema['icono']
        ];
    }
}

// 4. NUEVOS INGRESOS (Excluyendo pruebas)
$sql_nuevos = "SELECT p.*, c.nombre AS categoria_nombre 
               FROM productos p 
               LEFT JOIN categorias c ON p.categoria_id = c.id
               WHERE p.destacado_nuevo = 1 
                 AND p.activo = 1 
                 AND LOWER(p.nombre) NOT LIKE '%prueba%' 
                 AND LOWER(p.nombre) NOT LIKE '%modal%'
                 AND LOWER(p.nombre) NOT LIKE '%ñpñpñp%'
               ORDER BY p.id DESC 
               LIMIT 8";
$res_nuevos = $conn->query($sql_nuevos);

// 5. BEST SELLERS
if ($modo_actual === 'automatico') {
    $sql_bestsellers = "SELECT p.*, c.nombre AS categoria_nombre, SUM(dv.cantidad) as total_vendido 
                        FROM productos p 
                        LEFT JOIN categorias c ON p.categoria_id = c.id
                        INNER JOIN detalle_ventas dv ON p.id = dv.producto_id 
                        WHERE p.activo = 1 
                          AND p.stock_actual > 0 
                          AND p.destacado_bestseller = 0 
                          AND p.ocultar_bestseller_auto = 0 
                          AND LOWER(p.nombre) NOT LIKE '%prueba%'
                        GROUP BY p.id 
                        HAVING total_vendido >= {$min_ventas} 
                        ORDER BY total_vendido DESC, p.nombre ASC 
                        LIMIT 8";
} else {
    $sql_bestsellers = "SELECT p.*, c.nombre AS categoria_nombre 
                        FROM productos p 
                        LEFT JOIN categorias c ON p.categoria_id = c.id
                        WHERE p.destacado_bestseller = 1 
                          AND p.activo = 1 
                          AND LOWER(p.nombre) NOT LIKE '%prueba%'
                        ORDER BY p.nombre ASC 
                        LIMIT 8";
}
$res_bestsellers = $conn->query($sql_bestsellers);
?>
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Perfumería Garagon | Fragancias Exclusivas</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Noto+Serif:ital,wght@0,400;0,600;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />

    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        gold: {
                            100: "#faf4e6",
                            200: "#f3e5c2",
                            300: "#e8cf8d",
                            400: "#dbae53",
                            500: "#c5922e",
                            600: "#a27320",
                            700: "#7d5614"
                        },
                        dark: {
                            base: "#0a0a0a",
                            card: "#141414",
                            surface: "#181818",
                            border: "#262626"
                        }
                    },
                    fontFamily: {
                        "brand": ["Cinzel", "serif"],
                        "serif-title": ["Noto Serif", "Georgia", "serif"],
                        "sans-body": ["Plus Jakarta Sans", "sans-serif"]
                    },
                    animation: {
                        'kenburns': 'kenburns 8s infinite alternate ease-in-out',
                        'pulse-glow': 'pulseGlow 3s infinite alternate ease-in-out',
                    },
                    keyframes: {
                        kenburns: {
                            '0%': { transform: 'scale(1)' },
                            '100%': { transform: 'scale(1.08)' },
                        },
                        pulseGlow: {
                            '0%': { opacity: '0.4', transform: 'scale(0.95)' },
                            '100%': { opacity: '0.8', transform: 'scale(1.06)' }
                        }
                    }
                },
            },
        }
    </script>
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        .shape-tall { width: 14rem; height: 21rem; border-radius: 1.75rem; }
        .shape-square { width: 15rem; height: 15rem; border-radius: 2rem; }
        .shape-capsule { width: 13rem; height: 19rem; border-radius: 9999px 9999px 1.5rem 1.5rem; }
        .shape-asymmetric { width: 15rem; height: 18rem; border-radius: 2.5rem 0.75rem 2.5rem 0.75rem; }
        .shape-landscape { width: 18rem; height: 14rem; border-radius: 1.75rem; }
        .pos-up-high { transform: translateY(-34px) scale(0.95); }
        .pos-up-mid { transform: translateY(-14px) scale(1.03); }
        .pos-center { transform: translateY(0px) scale(1.08); }
        .pos-down-mid { transform: translateY(18px) scale(0.97); }
        .pos-down-low { transform: translateY(34px) scale(1.01); }

        .carousel-3d-wrap { perspective: 1200px; -webkit-perspective: 1200px; }
        .carousel-3d-track { transform-style: preserve-3d; -webkit-transform-style: preserve-3d; }
        .carousel-3d-track.smooth-return .carousel-card {
            transition: transform 0.35s cubic-bezier(0.2, 0.9, 0.3, 1), filter 0.25s ease, opacity 0.25s ease;
        }
        .carousel-card {
            position: absolute; top: 0; left: 50%; width: 270px; height: 400px; margin-left: -135px;
            -webkit-backface-visibility: hidden; backface-visibility: hidden; transform-style: preserve-3d;
            will-change: transform, opacity;
        }
        .carousel-card.highlight {
            filter: brightness(1) !important;
            box-shadow: 0 25px 50px -10px rgba(197, 146, 46, 0.4);
            border-color: rgba(219, 174, 83, 0.95);
            z-index: 100 !important;
            opacity: 1 !important;
        }

        :root {
            --bs-idx: calc(1vw + 1vh);
            --bs-ease: cubic-bezier(.15, .8, .25, 1);
        }
        .accordion-item-3d {
            position: relative; width: calc(var(--bs-idx) * 4.2); height: calc(var(--bs-idx) * 14); min-height: 380px;
            transition: transform 0.5s var(--bs-ease), width 0.5s var(--bs-ease), box-shadow 0.4s ease;
            will-change: transform, width;
            transform: translateZ(0);
        }
        .accordion-items-3d:hover .accordion-item-3d:hover {
            transform: translateZ(calc(var(--bs-idx) * 8));
            z-index: 50; width: 290px;
            box-shadow: 0 25px 50px -10px rgba(197, 146, 46, 0.45);
            border-color: rgba(219, 174, 83, 0.95);
        }
        .accordion-items-3d .accordion-item-3d:hover .item-content { opacity: 1; }
        .accordion-items-3d .accordion-item-3d:hover+* { transform: translateZ(calc(var(--bs-idx) * 6)) rotateY(28deg); z-index: 40; }
        .accordion-items-3d .accordion-item-3d:hover+*+* { transform: translateZ(calc(var(--bs-idx) * 3.8)) rotateY(32deg); z-index: 30; }
        .accordion-items-3d .accordion-item-3d:hover+*+*+* { transform: translateZ(calc(var(--bs-idx) * 1.8)) rotateY(24deg); z-index: 20; }
        .accordion-items-3d .accordion-item-3d:has(+ :hover) { transform: translateZ(calc(var(--bs-idx) * 6)) rotateY(-28deg); z-index: 40; }
        .accordion-items-3d .accordion-item-3d:has(+ * + :hover) { transform: translateZ(calc(var(--bs-idx) * 3.8)) rotateY(-32deg); z-index: 30; }
        .accordion-items-3d .accordion-item-3d:has(+ * + * + :hover) { transform: translateZ(calc(var(--bs-idx) * 1.8)) rotateY(-24deg); z-index: 20; }

        @media (max-width: 768px) {
            .accordion-items-3d { perspective: none; overflow-x: auto; padding-bottom: 1rem; }
            .accordion-item-3d { width: 220px !important; transform: none !important; }
            .accordion-item-3d .item-content { opacity: 1 !important; }
        }

        /* INTEGRACIÓN DEL FRASCO SIN FONDO BLANCO NI RECUADRO */
        .frasco-blend-modo {
            mix-blend-mode: multiply;
            filter: contrast(1.08) brightness(1.02);
        }
    </style>
</head>

<body class="bg-dark-base text-stone-100 font-sans-body antialiased selection:bg-gold-500 selection:text-black">

    <header class="fixed top-0 left-0 w-full z-50 flex justify-between items-center px-6 h-18 bg-black/95 backdrop-blur-md border-b border-gold-500/30 shadow-2xl shadow-black/80">
        <div class="flex items-center">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-b from-[#181818] to-black flex items-center justify-center p-1 border border-gold-500/40 shadow-inner">
                <svg viewBox="0 0 100 120" class="w-full h-full" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M50 4 C48.5 4 47.5 5.5 47.5 7.5 C47.5 9 48.5 10.5 49 11 L49 14 C44 15 40 18.5 38 23.5 C35 31 38 38 43.5 40 C42.5 44 38.5 48 32.5 57 C26.5 67 27 79 33 88 C38 95 44 98 50 98 C56 98 62 95 67 88 C73 79 73.5 67 67.5 57 C61.5 48 57.5 44 56.5 40 C62 38 65 31 62 23.5 C60 18.5 56 15 51 14 L51 11 C51.5 10.5 52.5 9 52.5 7.5 C52.5 5.5 51.5 4 50 4 Z" fill="#dbae53" stroke="#a27320" stroke-width="1.2" />
                    <path d="M33 100 L67 100 C68 100 69 101 68.5 102 L66 106 C65.5 107 64.5 107.5 63.5 107.5 L36.5 107.5 C35.5 107.5 34.5 107 34 106 L31.5 102 C31 101 32 100 33 100 Z" fill="#dbae53" stroke="#875e14" stroke-width="1" />
                    <path d="M50 46 C42.5 54 37 63 39 74 C41 84 48 88 50 88 C52 88 59 84 61 74 C63 63 57.5 54 50 46 Z" fill="#0d0d0d" stroke="#dbae53" stroke-width="1.8" />
                    <path d="M50 52 C48 57 44 61 44 67 C44 72 47 75 50 75 C53 75 56 72 56 67 C56 61 52 57 50 52 Z" fill="#dbae53" />
                    <circle cx="50" cy="80" r="2" fill="#dbae53" />
                    <circle cx="44.5" cy="71" r="1.5" fill="#0d0d0d" />
                    <circle cx="55.5" cy="71" r="1.5" fill="#0d0d0d" />
                    <path d="M50 26 C47 26 45 28 45 30.5 C45 33 47 35 50 35 C53 35 55 33 55 30.5 C55 28 53 26 50 26 Z" fill="#0d0d0d" stroke="#dbae53" stroke-width="1.2" />
                </svg>
            </div>
        </div>

        <h1 class="text-2xl md:text-3xl font-brand tracking-[0.25em] text-white font-bold">GARAGON</h1>

        <div class="flex items-center relative">
            <button id="btn-abrir-carrito" type="button" class="relative p-2 text-gold-400 hover:text-white transition-colors focus:outline-none">
                <span class="material-symbols-outlined text-2xl">shopping_bag</span>
                <span id="contador-carrito" class="absolute top-1 right-1 bg-gradient-to-r from-gold-500 to-gold-400 text-black text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center shadow-md scale-0 transition-transform duration-300">0</span>
            </button>
        </div>
    </header>

    <main class="pt-18 pb-24">
        <!-- HERO DINÁMICO -->
        <section class="relative w-full overflow-hidden bg-black text-white min-h-[560px] flex items-center">
            <div id="hero-slider" class="absolute inset-0 w-full h-full">
                <div class="hero-slide absolute inset-0 w-full h-full opacity-100 transition-all duration-700 ease-in-out" data-index="0">
                    <img class="w-full h-full object-cover animate-kenburns brightness-75" src="https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?q=80&w=1600&auto=format&fit=crop" alt="Perfumería Garagon Esencia">
                    <div class="absolute inset-0 bg-gradient-to-r from-black via-black/70 to-transparent"></div>
                </div>
                <div class="hero-slide absolute inset-0 w-full h-full opacity-0 transition-all duration-700 ease-in-out" data-index="1">
                    <img class="w-full h-full object-cover animate-kenburns brightness-75" src="https://images.unsplash.com/photo-1547887537-6158d64c35b3?q=80&w=1600&auto=format&fit=crop" alt="Perfumería Garagon Noche">
                    <div class="absolute inset-0 bg-gradient-to-r from-black via-black/70 to-transparent"></div>
                </div>
                <div class="hero-slide absolute inset-0 w-full h-full opacity-0 transition-all duration-700 ease-in-out" data-index="2">
                    <img class="w-full h-full object-cover animate-kenburns brightness-75" src="https://images.unsplash.com/photo-1588405748880-12d1d2a59f75?q=80&w=1600&auto=format&fit=crop" alt="Perfumería Garagon Exclusivo">
                    <div class="absolute inset-0 bg-gradient-to-r from-black via-black/70 to-transparent"></div>
                </div>
            </div>

            <div class="relative z-10 max-w-7xl mx-auto px-6 md:px-16 py-16 flex flex-col items-start w-full">
                <span id="hero-tag" class="text-xs uppercase tracking-[0.3em] text-gold-400 font-bold mb-3 transition-all duration-500">Aura &amp; Autenticidad</span>
                <h2 class="text-4xl sm:text-5xl md:text-6xl font-serif-title italic font-normal tracking-wide text-white mb-4">Perfumería Garagon</h2>
                <p id="hero-desc" class="text-stone-300 text-sm sm:text-base max-w-lg mb-8 leading-relaxed font-light transition-all duration-500">
                    Cada fragancia es una obra de arte diseñada para reflejar tu carácter. Encuentra la esencia que hable por ti antes de decir una sola palabra.
                </p>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="catalogo" class="bg-gradient-to-r from-gold-500 via-gold-400 to-gold-500 text-black font-bold text-xs uppercase tracking-widest px-8 py-4 rounded-full shadow-lg shadow-gold-500/20 hover:brightness-110 hover:scale-105 transition-all">
                        Ver todos nuestros productos
                    </a>
                </div>
                <div class="flex items-center gap-3 mt-12">
                    <button onclick="irASlide(0)" class="hero-dot w-8 h-1.5 rounded-full bg-gold-400 transition-all"></button>
                    <button onclick="irASlide(1)" class="hero-dot w-2.5 h-1.5 rounded-full bg-white/40 transition-all"></button>
                    <button onclick="irASlide(2)" class="hero-dot w-2.5 h-1.5 rounded-full bg-white/40 transition-all"></button>
                </div>
            </div>
        </section>

        <!-- GALERÍA PARALLAX -->
        <section class="py-14 overflow-hidden bg-dark-base border-b border-gold-500/20">
            <div class="max-w-7xl mx-auto px-6 mb-4 text-center">
                <span class="text-[11px] text-gold-400 uppercase tracking-[0.35em] font-bold">Catálogo Visual</span>
                <h3 class="text-3xl md:text-4xl font-serif-title italic text-white mt-1">Nuestra Colección en Detalle</h3>
                <p class="text-stone-400 text-xs md:text-sm mt-2 max-w-lg mx-auto font-light">Explora las texturas, matices y formas exclusivas de nuestras fragancias.</p>
            </div>

            <div class="relative w-full overflow-hidden py-14 select-none" id="galeria-parallax">
                <div class="flex items-center gap-10 w-max will-change-transform" id="track-parallax">
                    <div class="flex-shrink-0 overflow-hidden shadow-2xl border border-gold-500/35 transition-all duration-300 shape-tall pos-up-high">
                        <img src="https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?q=80&w=600&auto=format&fit=crop" alt="Perfume 1" class="w-full h-full object-cover pointer-events-none">
                    </div>
                    <div class="flex-shrink-0 overflow-hidden shadow-2xl border border-gold-500/35 transition-all duration-300 shape-square pos-down-mid">
                        <img src="https://images.unsplash.com/photo-1523293182086-7651a899d37f?q=80&w=600&auto=format&fit=crop" alt="Perfume 2" class="w-full h-full object-cover pointer-events-none">
                    </div>
                    <div class="flex-shrink-0 overflow-hidden shadow-2xl border border-gold-500/35 transition-all duration-300 shape-capsule pos-center">
                        <img src="https://images.unsplash.com/photo-1547887537-6158d64c35b3?q=80&w=600&auto=format&fit=crop" alt="Perfume 3" class="w-full h-full object-cover pointer-events-none">
                    </div>
                    <div class="flex-shrink-0 overflow-hidden shadow-2xl border border-gold-500/35 transition-all duration-300 shape-asymmetric pos-up-mid">
                        <img src="https://images.unsplash.com/photo-1588405748880-12d1d2a59f75?q=80&w=600&auto=format&fit=crop" alt="Perfume 4" class="w-full h-full object-cover pointer-events-none">
                    </div>
                    <div class="flex-shrink-0 overflow-hidden shadow-2xl border border-gold-500/35 transition-all duration-300 shape-landscape pos-down-low">
                        <img src="https://images.unsplash.com/photo-1594035910387-fea47794261f?q=80&w=600&auto=format&fit=crop" alt="Perfume 5" class="w-full h-full object-cover pointer-events-none">
                    </div>
                    <div class="flex-shrink-0 overflow-hidden shadow-2xl border border-gold-500/35 transition-all duration-300 shape-tall pos-up-high">
                        <img src="https://images.unsplash.com/photo-1595425970377-c9703cf48b6d?q=80&w=600&auto=format&fit=crop" alt="Perfume 6" class="w-full h-full object-cover pointer-events-none">
                    </div>
                    <div class="flex-shrink-0 overflow-hidden shadow-2xl border border-gold-500/35 transition-all duration-300 shape-square pos-center">
                        <img src="https://images.unsplash.com/photo-1616949755610-8c9bbc08f138?q=80&w=600&auto=format&fit=crop" alt="Perfume 7" class="w-full h-full object-cover pointer-events-none">
                    </div>
                </div>
            </div>
        </section>

        <!-- SECCIÓN: LUMINA VAULT SPOTLIGHT (FRASCO FLOTANTE INTEGRADO SIN CUADROS BLANCOS) -->
        <?php if (!empty($promos_home_data)): 
            $primera_promo = $promos_home_data[0];
            $primer_tema = $primera_promo['tema_visual'];
        ?>
        <section class="py-20 px-6 bg-gradient-to-b from-dark-base via-[#0f0e0c] to-dark-base border-b border-gold-500/25 relative overflow-hidden" id="seccion-vault-ofertas">
            <div id="spotlight-halo" class="absolute top-1/2 left-1/3 -translate-y-1/2 -translate-x-1/2 w-[550px] h-[550px] rounded-full blur-[150px] pointer-events-none transition-all duration-700" style="background-color: <?= $primer_tema['glow_aura']; ?>;"></div>

            <div class="max-w-7xl mx-auto relative z-10">
                
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-8">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-gold-500/10 border border-gold-500/40 text-gold-300 text-[10px] font-bold uppercase tracking-[0.25em] mb-2.5 shadow-sm">
                            <span class="w-2 h-2 rounded-full bg-amber-400 animate-ping"></span>
                            <span>Bóveda de Descuentos Activos</span>
                        </div>
                        <h3 class="text-3xl sm:text-4xl md:text-5xl font-serif-title italic font-normal text-white">
                            Ediciones en Oferta Especial
                        </h3>
                    </div>

                    <!-- Dropdown Festivo -->
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
                        <span class="text-xs uppercase tracking-widest text-stone-400 font-semibold">Campaña Activa:</span>
                        <div class="relative min-w-[250px]">
                            <select id="select-filtro-campana" onchange="filtrarCampanaSelect(this.value)"
                                class="appearance-none w-full bg-[#141414] border border-gold-500/50 rounded-2xl px-4 py-2.5 text-xs text-gold-300 font-semibold outline-none focus:ring-1 focus:ring-gold-400 cursor-pointer shadow-lg">
                                <option value="todas">✨ Todas las Festividades (<?= count($promos_home_data); ?>)</option>
                                <?php foreach ($campanas_disponibles as $key_cat => $info_cat): ?>
                                    <option value="<?= $key_cat; ?>">
                                        <?= htmlspecialchars($info_cat['etiqueta']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="material-symbols-outlined absolute right-3.5 top-1/2 -translate-y-1/2 text-gold-400 pointer-events-none text-base">expand_more</span>
                        </div>
                    </div>
                </div>

                <!-- Showcase: Podio Principal Inmersivo -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
                    
                    <!-- LADO IZQUIERDO: Podio Principal Iluminado -->
                    <div id="podio-principal" class="lg:col-span-7 bg-[#121212]/95 backdrop-blur-md rounded-3xl p-6 sm:p-8 border shadow-2xl relative flex flex-col justify-between overflow-hidden transition-all duration-500 <?= $primer_tema['borde_podio']; ?>">
                        
                        <div id="podio-banner-bg" class="absolute inset-0 bg-gradient-to-b <?= $primer_tema['banner_clase']; ?> pointer-events-none transition-all duration-700"></div>

                        <!-- CINTA SUPERIOR: Festividad Destacada -->
                        <div class="relative z-10 flex items-center justify-between gap-4 pb-4 border-b border-white/15 mb-6">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-black/50 border border-gold-400/40 flex items-center justify-center flex-shrink-0 text-gold-300 shadow-inner">
                                    <span id="spotlight-icono" class="material-symbols-outlined text-2xl"><?= $primer_tema['icono']; ?></span>
                                </div>
                                <div>
                                    <h4 id="spotlight-campana-texto" class="font-brand text-sm sm:text-base font-bold tracking-[0.18em] uppercase text-white drop-shadow-sm">
                                        <?= $primer_tema['titulo_evento']; ?>
                                    </h4>
                                    <p id="spotlight-campana-desc" class="text-[11px] text-stone-300 font-light">
                                        <?= $primer_tema['subtitulo_evento']; ?>
                                    </p>
                                </div>
                            </div>
                            <span id="spotlight-badge" class="bg-gradient-to-r from-red-600 via-rose-600 to-red-700 text-white font-brand text-xs font-bold px-3.5 py-1.5 rounded-full shadow-lg border border-red-400/50 flex-shrink-0">
                                <?= $primera_promo['tag_descuento']; ?>
                            </span>
                        </div>

                        <!-- CUERPO CENTRAL: FRASCO FLOTANTE TOTALMENTE INTEGRADO (SIN CUADRO BLANCO) -->
                        <div class="relative z-10 flex flex-col sm:flex-row items-center gap-8 my-auto">
                            <!-- Pedestal Luminoso Translúcido -->
                            <div class="relative w-64 h-72 sm:w-72 sm:h-80 flex-shrink-0 flex items-center justify-center p-2 rounded-2xl group overflow-hidden">
                                <!-- Luz focal cálida detrás del perfume -->
                                <div class="absolute inset-0 bg-gradient-to-t from-gold-500/15 via-transparent to-transparent rounded-2xl pointer-events-none"></div>
                                <img id="spotlight-img" src="<?= $primera_promo['imagen_completa']; ?>" 
                                     alt="<?= htmlspecialchars($primera_promo['nombre']); ?>"
                                     class="max-h-full max-w-full object-contain frasco-blend-modo drop-shadow-[0_20px_25px_rgba(0,0,0,0.85)] transition-all duration-500 transform group-hover:scale-105">
                            </div>

                            <div class="flex-1 text-left w-full">
                                <span class="text-[10px] uppercase font-bold tracking-widest text-gold-400 block mb-1">Fragancia Seleccionada</span>
                                <h4 id="spotlight-nombre" class="font-serif-title text-2xl text-white font-medium mb-1 leading-snug">
                                    <?= htmlspecialchars($primera_promo['nombre']); ?>
                                </h4>
                                <p id="spotlight-categoria" class="text-xs text-stone-400 uppercase tracking-widest font-light mb-6">
                                    <?= htmlspecialchars($primera_promo['categoria_nombre'] ?? 'Colección Privada'); ?> • SKU: <span id="spotlight-sku"><?= htmlspecialchars($primera_promo['sku']); ?></span>
                                </p>

                                <div class="mb-4">
                                    <span class="text-[10px] uppercase tracking-wider text-stone-400 block mb-0.5">Precio Promocional:</span>
                                    <div class="flex items-baseline gap-3">
                                        <span id="spotlight-precio-final" class="text-3xl sm:text-4xl font-brand font-bold text-gold-300">
                                            <?= $moneda . number_format($primera_promo['precio_final'], 2); ?>
                                        </span>
                                        <span id="spotlight-precio-base" class="text-base text-stone-500 line-through">
                                            <?= $moneda . number_format($primera_promo['precio_venta'], 2); ?>
                                        </span>
                                    </div>
                                </div>

                                <!-- Cronómetro Sutil -->
                                <div id="contenedor-cuenta-regresiva" class="py-2 px-3 rounded-xl bg-black/70 border border-stone-800/80 inline-flex items-center gap-3">
                                    <div class="flex items-center gap-1.5 text-stone-400 text-[11px]">
                                        <span class="material-symbols-outlined text-sm text-gold-400 animate-pulse">timer</span>
                                        <span>Finaliza en:</span>
                                    </div>
                                    <div class="text-xs font-brand font-bold text-gold-300 tracking-wider">
                                        <span id="timer-dias">00</span>d : 
                                        <span id="timer-horas">00</span>h : 
                                        <span id="timer-min">00</span>m : 
                                        <span id="timer-seg">00</span>s
                                    </div>
                                    <div id="countdown-permanente" class="hidden text-emerald-400 text-[10px] font-bold uppercase">
                                        Vigente
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Botón de Acción -->
                        <div class="relative z-10 pt-6 mt-6 border-t border-white/15">
                            <button id="btn-spotlight-comprar" type="button"
                                onclick="agregarAlCarrito(<?= $primera_promo['id']; ?>, '<?= addslashes($primera_promo['nombre']); ?>', <?= $primera_promo['precio_final']; ?>, '<?= $primera_promo['imagen_completa']; ?>', '<?= addslashes($primera_promo['sku']); ?>')"
                                class="w-full py-4 bg-gradient-to-r <?= $primer_tema['btn_estilo']; ?> font-brand font-bold text-xs uppercase tracking-[0.2em] rounded-xl shadow-xl hover:brightness-110 active:scale-95 transition-all flex items-center justify-center gap-2">
                                <span class="material-symbols-outlined text-lg">shopping_bag</span>
                                <span>Añadir a mi Selección</span>
                            </button>
                        </div>
                    </div>

                    <!-- LADO DERECHO: Runway con Identidad Festiva -->
                    <div id="contenedor-lista-runway" class="lg:col-span-5 space-y-3 flex flex-col justify-start overflow-y-auto max-h-[560px] pr-1 hide-scrollbar">
                        <?php foreach ($promos_home_data as $idx => $itemPromo): 
                            $temaItem = $itemPromo['tema_visual'];
                        ?>
                            <div onclick='seleccionarSpotlight(<?= json_encode($itemPromo); ?>, this)'
                                 data-campana="<?= $itemPromo['categoria_tab']; ?>"
                                 class="spotlight-item-tab cursor-pointer p-3.5 rounded-2xl border transition-all duration-300 flex items-center justify-between gap-3 <?= ($idx === 0) ? 'bg-[#181818] border-gold-400/80 shadow-md scale-[1.01]' : 'bg-[#111111]/70 border-stone-800/80 hover:bg-[#161616] hover:border-gold-500/40' ?>">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="w-14 h-14 rounded-xl bg-stone-900/60 p-1 border border-stone-800 flex-shrink-0 flex items-center justify-center overflow-hidden shadow-inner">
                                        <img src="<?= $itemPromo['imagen_completa']; ?>" alt="<?= htmlspecialchars($itemPromo['nombre']); ?>" class="max-h-full max-w-full object-contain frasco-blend-modo">
                                    </div>
                                    <div class="min-w-0 text-left">
                                        <h5 class="text-xs font-serif-title text-white font-medium truncate"><?= htmlspecialchars($itemPromo['nombre']); ?></h5>
                                        <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md border mt-1 <?= $temaItem['badge_clase']; ?>" style="font-size: 8.5px;">
                                            <span class="material-symbols-outlined text-[10px]"><?= $temaItem['icono']; ?></span>
                                            <span class="font-bold tracking-wider uppercase truncate"><?= htmlspecialchars($itemPromo['promo_nombre']); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right flex-shrink-0">
                                    <span class="text-xs font-bold text-gold-300 block"><?= $moneda . number_format($itemPromo['precio_final'], 2); ?></span>
                                    <span class="text-[10px] text-stone-500 line-through"><?= $moneda . number_format($itemPromo['precio_venta'], 2); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- FRANJA DE GARANTÍAS -->
        <section class="py-6 px-6 bg-[#0f0f0f] text-white border-b border-gold-500/25 shadow-md">
            <div class="max-w-6xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-6 text-center">
                <div class="flex items-center justify-center gap-3">
                    <span class="material-symbols-outlined text-gold-400 text-2xl">verified</span>
                    <div class="text-left">
                        <h4 class="text-xs uppercase font-bold tracking-widest text-gold-300">100% Originales</h4>
                        <p class="text-[11px] text-stone-400">Fragancias selladas y certificadas</p>
                    </div>
                </div>
                <div class="flex items-center justify-center gap-3 border-y md:border-y-0 md:border-x border-stone-800 py-3 md:py-0">
                    <span class="material-symbols-outlined text-gold-400 text-2xl">local_shipping</span>
                    <div class="text-left">
                        <h4 class="text-xs uppercase font-bold tracking-widest text-gold-300">Envíos Protegidos</h4>
                        <p class="text-[11px] text-stone-400">Empaque reforzado a todo el país</p>
                    </div>
                </div>
                <div class="flex items-center justify-center gap-3">
                    <span class="material-symbols-outlined text-gold-400 text-2xl">support_agent</span>
                    <div class="text-left">
                        <h4 class="text-xs uppercase font-bold tracking-widest text-gold-300">Asesoría Directa</h4>
                        <p class="text-[11px] text-stone-400">Atención personalizada en cada compra</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- NARRATIVA EDITORIAL -->
        <section class="pt-20 pb-24 px-6 max-w-6xl mx-auto w-full">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-10 items-center">
                <div class="relative rounded-2xl overflow-hidden border border-gold-500/25 shadow-2xl h-64 sm:h-72 group">
                    <img src="https://images.unsplash.com/photo-1615397349754-cfa2066a298e?q=80&w=800&auto=format&fit=crop" alt="Esencias Garagon" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 brightness-75">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
                    <span class="absolute bottom-4 left-4 text-[10px] uppercase tracking-[0.25em] text-gold-400 font-bold bg-black/70 backdrop-blur-md px-3.5 py-1.5 rounded-full border border-gold-500/30">
                        Notas &amp; Alquimia
                    </span>
                </div>
                <div class="text-center md:px-6 flex flex-col items-center">
                    <span class="text-[11px] uppercase tracking-[0.35em] text-gold-400 font-bold block mb-3">Curaduría Exclusiva</span>
                    <p class="font-serif-title italic text-base sm:text-lg text-stone-200 leading-relaxed max-w-md">
                        "No coleccionamos frascos; custodiamos memorias olfativas. Cada creación que entra a nuestra bóveda ha sido elegida por la nobleza de sus resinas, su longevidad en piel y el rastro imborrable de quien la lleva."
                    </p>
                    <div class="w-14 h-0.5 bg-gold-500/40 mt-5"></div>
                </div>
            </div>

            <div class="my-16 flex items-center justify-center">
                <div class="w-40 h-px bg-gradient-to-r from-transparent via-gold-500/40 to-transparent"></div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-10 items-center">
                <div class="text-center md:px-6 flex flex-col items-center order-2 md:order-1">
                    <div class="w-9 h-9 mb-3 text-gold-400">
                        <svg viewBox="0 0 100 120" fill="currentColor">
                            <path d="M50 8 C46 8 45 11 45 14 L45 20 C40 22 36 26 34 31 C30 40 33 48 38 52 C32 62 31 74 36 84 C41 93 47 96 50 96 C53 96 59 93 64 84 C69 74 68 62 62 52 C67 48 70 40 66 31 C64 26 60 22 55 20 L55 14 C55 11 54 8 50 8 Z" />
                        </svg>
                    </div>
                    <h4 class="font-brand text-lg sm:text-xl text-white font-bold tracking-[0.2em] mb-2.5">EL SELLO GARAGON</h4>
                    <p class="text-stone-300 text-xs sm:text-sm font-light leading-relaxed max-w-md mb-4">
                        Inspirados en los secretos del Medio Oriente y la sofisticación francesa, seleccionamos piezas olfativas que trascienden el tiempo. Maderas preciosas, resinas doradas y esencias puras unidas para quienes comprenden que un aroma inolvidable no se lleva: se impone con sutil distinción.
                    </p>
                    <span class="text-[9px] uppercase tracking-[0.3em] text-gold-500 font-semibold px-4 py-1.5 rounded-full border border-gold-500/20 bg-stone-900/80">
                        Autenticidad Garantizada • Managua
                    </span>
                </div>
                <div class="relative rounded-2xl overflow-hidden border border-gold-500/25 shadow-2xl h-64 sm:h-72 group order-1 md:order-2">
                    <img src="https://images.unsplash.com/photo-1594035910387-fea47794261f?q=80&w=800&auto=format&fit=crop" alt="El Sello Garagon" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 brightness-75">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
                    <span class="absolute bottom-4 right-4 text-[10px] uppercase tracking-[0.25em] text-gold-400 font-bold bg-black/70 backdrop-blur-md px-3.5 py-1.5 rounded-full border border-gold-500/30">
                        Bóveda Privada
                    </span>
                </div>
            </div>
        </section>

        <!-- SECCIÓN 1: NUEVOS INGRESOS -->
        <section class="py-10 px-6 max-w-7xl mx-auto overflow-hidden">
            <div class="mb-4 text-center sm:text-left">
                <span class="text-[10px] uppercase tracking-[0.3em] text-gold-400 font-bold">Lanzamientos</span>
                <h3 class="font-serif-title text-2xl md:text-3xl font-bold text-white mt-1">Nuevos Ingresos</h3>
                <p class="text-xs text-stone-400 mt-1 font-light">Directo de las casas más prestigiosas de París y Medio Oriente.</p>
                <div class="h-1 w-12 bg-gold-400 mt-2 mx-auto sm:mx-0"></div>
            </div>

            <div class="carousel-3d-wrap relative w-full min-h-[520px] flex justify-center items-center overflow-hidden select-none cursor-grab active:cursor-grabbing touch-pan-y">
                <div class="carousel-3d-track relative w-full max-w-4xl h-[420px] mx-auto" id="carrusel-3d-nuevos">
                    <?php if ($res_nuevos && $res_nuevos->num_rows > 0): ?>
                        <?php while ($prod_nuevo = $res_nuevos->fetch_assoc()):
                            $img_nuevo = !empty($prod_nuevo['imagen_url']) ? '/Tienda_perfumenes/' . $prod_nuevo['imagen_url'] : 'https://via.placeholder.com/300';
                        ?>
                            <div class="carousel-card bg-dark-card rounded-3xl p-5 shadow-2xl border border-gold-500/30 flex flex-col justify-between brightness-75">
                                <div class="w-full aspect-square rounded-xl bg-stone-900/60 flex items-center justify-center p-3 border border-stone-800 overflow-hidden relative">
                                    <img src="<?= $img_nuevo; ?>" alt="<?= htmlspecialchars($prod_nuevo['nombre']); ?>" class="max-h-full max-w-full object-contain pointer-events-none">
                                    <?php if ($prod_nuevo['stock_actual'] <= 0): ?>
                                        <span class="absolute top-2 left-2 bg-black/90 backdrop-blur-md text-gold-300 border border-gold-500/30 text-[9px] font-bold px-2 py-0.5 rounded-full uppercase">Bajo Pedido</span>
                                    <?php endif; ?>
                                </div>
                                <div class="my-2 text-left">
                                    <span class="text-[9px] text-gold-400 font-bold uppercase tracking-wider">
                                        <?= htmlspecialchars($prod_nuevo['categoria_nombre'] ?? 'Colección Privada'); ?>
                                    </span>
                                    <h4 class="font-serif-title text-sm text-white font-medium truncate mt-0.5" title="<?= htmlspecialchars($prod_nuevo['nombre']); ?>">
                                        <?= htmlspecialchars($prod_nuevo['nombre']); ?>
                                    </h4>
                                    <p class="text-gold-300 font-bold text-base mt-1"><?= $moneda . number_format($prod_nuevo['precio_venta'], 2); ?></p>
                                </div>
                                <button type="button"
                                    onclick="agregarAlCarrito(<?= $prod_nuevo['id']; ?>, '<?= addslashes($prod_nuevo['nombre']); ?>', <?= $prod_nuevo['precio_venta']; ?>, '<?= $img_nuevo; ?>', '<?= addslashes($prod_nuevo['sku']); ?>')"
                                    class="w-full py-2.5 bg-gradient-to-r from-[#1b1b1b] to-black text-gold-300 rounded-xl flex items-center justify-center gap-2 text-xs font-semibold hover:border-gold-400 hover:text-white border border-gold-500/30 transition-all shadow-md active:scale-95">
                                    <span class="material-symbols-outlined text-[17px] text-gold-400">shopping_bag</span>
                                    <span>Agregar al carrito</span>
                                </button>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-8 text-center">
                <a href="catalogo" class="border border-gold-400 text-gold-300 hover:bg-gold-500 hover:text-black text-xs px-9 py-3.5 rounded-full transition-all uppercase tracking-widest font-bold inline-block shadow-lg shadow-gold-500/10">
                    Explorar Colección Completa
                </a>
            </div>
        </section>

        <!-- SECCIÓN 2: BEST SELLERS -->
        <section class="py-16 px-6 bg-[#0d0d0d] border-t border-gold-500/20 overflow-hidden">
            <div class="max-w-7xl mx-auto">
                <div class="text-center mb-8">
                    <span class="text-[10px] uppercase tracking-[0.3em] text-gold-400 font-bold">Favoritos de la Comunidad</span>
                    <h3 class="font-serif-title text-2xl md:text-4xl font-bold text-white mt-1">Nuestros Best Sellers</h3>
                    <p class="text-stone-400 text-xs md:text-sm mt-1 italic font-light">Desliza el cursor sobre las fragancias para desplegar su perspectiva</p>
                </div>

                <div class="flex items-center justify-center w-full py-10 px-4 overflow-x-auto transform-gpu hide-scrollbar">
                    <div class="accordion-items-3d flex gap-2.5 [perspective:calc((1vw+1vh)*35)] [transform-style:preserve-3d]">
                        <?php if ($res_bestsellers && $res_bestsellers->num_rows > 0): ?>
                            <?php while ($best = $res_bestsellers->fetch_assoc()):
                                $img_best = !empty($best['imagen_url']) ? '/Tienda_perfumenes/' . $best['imagen_url'] : 'https://via.placeholder.com/300';
                            ?>
                                <div class="accordion-item-3d bg-[#121212] bg-cover bg-center cursor-pointer rounded-3xl shadow-2xl border border-gold-500/25 flex-shrink-0" tabindex="0" style="background-image: url('<?= $img_best; ?>');">
                                    <div class="item-content absolute inset-0 rounded-3xl bg-gradient-to-t from-black/95 via-black/35 to-transparent flex flex-col justify-end p-5 opacity-0 transition-opacity duration-300">
                                        <span class="text-[9px] text-gold-400 uppercase font-bold tracking-widest">
                                            <?= htmlspecialchars($best['categoria_nombre'] ?? 'Best Seller'); ?>
                                        </span>
                                        <h5 class="font-serif-title text-sm text-white font-semibold leading-tight my-1 truncate">
                                            <?= htmlspecialchars($best['nombre']); ?>
                                        </h5>
                                        <p class="text-gold-300 font-bold text-base mb-2"><?= $moneda . number_format($best['precio_venta'], 2); ?></p>
                                        <button type="button"
                                            onclick="agregarAlCarrito(<?= $best['id']; ?>, '<?= addslashes($best['nombre']); ?>', <?= $best['precio_venta']; ?>, '<?= $img_best; ?>', '<?= addslashes($best['sku']); ?>')"
                                            class="w-full bg-black/90 text-gold-300 rounded-xl py-2 flex items-center justify-center gap-1.5 text-xs font-semibold hover:bg-gold-500 hover:text-black border border-gold-400/40 transition-all shadow-md active:scale-95">
                                            <span class="material-symbols-outlined text-[16px]">shopping_bag</span>
                                            <span>Agregar</span>
                                        </button>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mt-8 text-center">
                    <a href="catalogo" class="inline-flex items-center gap-2 text-xs uppercase tracking-widest text-gold-400 font-bold hover:text-white transition-colors">
                        <span>Ver todos los Best Sellers en Catálogo</span>
                        <span class="material-symbols-outlined text-sm">arrow_forward</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- COMUNIDAD VIP GARAGON -->
        <section class="py-14 px-6 text-center max-w-xl mx-auto border-t border-gold-500/20">
            <span class="text-[10px] uppercase tracking-[0.3em] text-gold-400 font-bold block mb-2">Acceso Exclusivo</span>
            <h4 class="font-brand text-2xl sm:text-3xl font-bold text-white mb-3">Únete a la Comunidad Garagon</h4>
            <p class="text-stone-400 text-xs sm:text-sm mb-6 font-light leading-relaxed">
                Sé el primero en enterarte de la llegada de lotes árabes limitados, reposiciones de fragancias agotadas y promociones privadas antes de su publicación general.
            </p>
            <a href="https://wa.me/50586018485?text=Hola%20Garagon,%20deseo%20unirme%20a%20la%20comunidad%20VIP%20y%20recibir%20novedades" target="_blank"
                class="inline-flex items-center justify-center gap-2.5 bg-gradient-to-r from-gold-500 via-gold-400 to-gold-500 text-black font-brand font-bold text-xs uppercase tracking-widest px-8 py-3.5 rounded-full shadow-lg shadow-gold-500/20 hover:brightness-110 hover:scale-105 transition-all">
                <span class="w-2.5 h-2.5 rounded-full bg-[#25D366]"></span>
                <span>Entrar a la Comunidad VIP</span>
            </a>
        </section>
    </main>

    <!-- Drawer Carrito -->
    <div id="drawer-carrito" class="fixed inset-0 z-[100] invisible transition-all duration-300">
        <div id="overlay-carrito" class="absolute inset-0 bg-black/70 backdrop-blur-sm opacity-0 transition-opacity duration-300"></div>
        <div id="panel-carrito" class="absolute top-0 right-0 h-full w-full max-w-md bg-stone-950 border-l border-gold-500/30 shadow-2xl flex flex-col translate-x-full transition-transform duration-300 ease-in-out">
            <div class="px-6 py-5 border-b border-stone-800 flex items-center justify-between bg-black/50">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-gold-400 text-2xl">shopping_bag</span>
                    <div>
                        <h3 class="font-brand text-base font-bold text-white tracking-widest">BOLSA GARAGON</h3>
                        <p class="text-[10px] text-stone-400 font-light">Revisa tus fragancias seleccionadas</p>
                    </div>
                </div>
                <button id="btn-cerrar-carrito" type="button" class="w-8 h-8 rounded-full bg-stone-900 border border-stone-700 flex items-center justify-center text-stone-400 hover:text-white hover:border-gold-400 transition-colors">
                    <span class="material-symbols-outlined text-lg">close</span>
                </button>
            </div>
            <div id="lista-carrito" class="flex-1 overflow-y-auto p-6 space-y-4 hide-scrollbar"></div>
            <div class="p-6 border-t border-stone-800 bg-black/80">
                <div class="flex items-center justify-between mb-5">
                    <span class="text-xs uppercase tracking-[0.2em] text-stone-400 font-medium">Fragancias en Selección</span>
                    <span id="total-piezas-carrito" class="font-brand text-base font-bold text-gold-400">0 piezas</span>
                </div>
                <button id="btn-cotizar-whatsapp" type="button" class="w-full py-4 bg-gradient-to-r from-gold-500 via-gold-400 to-gold-500 text-black font-brand font-bold text-xs uppercase tracking-[0.2em] rounded-xl shadow-xl shadow-gold-500/10 flex items-center justify-center gap-2.5 hover:brightness-110 active:scale-95 transition-all">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#25D366]"></span>
                    <span>Consultar Disponibilidad</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Bottom Nav Bar -->
    <nav class="fixed bottom-0 left-0 w-full z-50 flex justify-around items-center px-4 py-3 pb-safe bg-black/95 backdrop-blur-xl border-t border-gold-500/25 shadow-2xl rounded-t-2xl">
        <a class="flex flex-col items-center justify-center text-gold-400 scale-105 transition-transform" href="inicio">
            <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">home</span>
            <span class="font-serif-title text-[10px] uppercase tracking-tighter font-medium mt-1">Inicio</span>
        </a>
        <a class="flex flex-col items-center justify-center text-stone-500 hover:text-gold-300 transition-colors" href="catalogo">
            <span class="material-symbols-outlined">auto_stories</span>
            <span class="font-serif-title text-[10px] uppercase tracking-tighter font-medium mt-1">Catálogo</span>
        </a>
        <a class="flex flex-col items-center justify-center text-stone-500 hover:text-gold-300 transition-colors" href="contacto">
            <span class="material-symbols-outlined">contact_support</span>
            <span class="font-serif-title text-[10px] uppercase tracking-tighter font-medium mt-1">Contacto</span>
        </a>
    </nav>

    <!-- CONTROLADORES JAVASCRIPT -->
    <script>
        const SIMBOLO_GLOBAL = "<?= $moneda ?>";
        let countdownInterval = null;

        function iniciarReloj(fechaFinIso) {
            if (countdownInterval) clearInterval(countdownInterval);

            const timerDias = document.getElementById('timer-dias');
            const timerHoras = document.getElementById('timer-horas');
            const timerMin = document.getElementById('timer-min');
            const timerSeg = document.getElementById('timer-seg');
            const contenedorReloj = document.getElementById('contenedor-cuenta-regresiva');

            if (!fechaFinIso) {
                contenedorReloj.classList.add('hidden');
                return;
            }

            contenedorReloj.classList.remove('hidden');
            const destino = new Date(fechaFinIso).getTime();

            function actualizar() {
                const ahora = new Date().getTime();
                const diferencia = destino - ahora;

                if (diferencia <= 0) {
                    clearInterval(countdownInterval);
                    timerDias.innerText = '00';
                    timerHoras.innerText = '00';
                    timerMin.innerText = '00';
                    timerSeg.innerText = '00';
                    
                    const seccionVault = document.getElementById('seccion-vault-ofertas');
                    if (seccionVault) {
                        seccionVault.style.transition = 'opacity 0.6s ease';
                        seccionVault.style.opacity = '0';
                        setTimeout(() => location.reload(), 700);
                    }
                    return;
                }

                const dias = Math.floor(diferencia / (1000 * 60 * 60 * 24));
                const horas = Math.floor((diferencia % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutos = Math.floor((diferencia % (1000 * 60 * 60)) / (1000 * 60));
                const segundos = Math.floor((diferencia % (1000 * 60)) / 1000);

                timerDias.innerText = String(dias).padStart(2, '0');
                timerHoras.innerText = String(horas).padStart(2, '0');
                timerMin.innerText = String(minutos).padStart(2, '0');
                timerSeg.innerText = String(segundos).padStart(2, '0');
            }

            actualizar();
            countdownInterval = setInterval(actualizar, 1000);
        }

        function seleccionarSpotlight(promo, elementoTab) {
            document.querySelectorAll('.spotlight-item-tab').forEach(tab => {
                tab.classList.remove('bg-[#181818]', 'border-gold-400/80', 'shadow-md', 'scale-[1.01]');
                tab.classList.add('bg-[#111111]/70', 'border-stone-800/80');
            });
            if (elementoTab) {
                elementoTab.classList.add('bg-[#181818]', 'border-gold-400/80', 'shadow-md', 'scale-[1.01]');
                elementoTab.classList.remove('bg-[#111111]/70', 'border-stone-800/80');
            }

            const imgEl = document.getElementById('spotlight-img');
            imgEl.style.opacity = '0';
            imgEl.style.transform = 'scale(0.92)';

            setTimeout(() => {
                imgEl.src = promo.imagen_completa;
                imgEl.alt = promo.nombre;
                document.getElementById('spotlight-badge').innerText = promo.tag_descuento;
                
                document.getElementById('spotlight-icono').innerText = promo.tema_visual.icono;
                document.getElementById('spotlight-campana-texto').innerText = promo.tema_visual.titulo_evento;
                document.getElementById('spotlight-campana-desc').innerText = promo.tema_visual.subtitulo_evento;

                document.getElementById('spotlight-halo').style.backgroundColor = promo.tema_visual.glow_aura;
                const podio = document.getElementById('podio-principal');
                podio.className = 'lg:col-span-7 bg-[#121212]/95 backdrop-blur-md rounded-3xl p-6 sm:p-8 border shadow-2xl relative flex flex-col justify-between overflow-hidden transition-all duration-500 ' + promo.tema_visual.borde_podio;
                document.getElementById('podio-banner-bg').className = 'absolute inset-0 bg-gradient-to-b ' + promo.tema_visual.banner_clase + ' pointer-events-none transition-all duration-700';

                document.getElementById('spotlight-nombre').innerText = promo.nombre;
                document.getElementById('spotlight-categoria').innerText = (promo.categoria_nombre || 'Colección Privada') + ' • SKU: ' + promo.sku;
                document.getElementById('spotlight-precio-final').innerText = SIMBOLO_GLOBAL + parseFloat(promo.precio_final).toFixed(2);
                document.getElementById('spotlight-precio-base').innerText = SIMBOLO_GLOBAL + parseFloat(promo.precio_venta).toFixed(2);

                const btnComprar = document.getElementById('btn-spotlight-comprar');
                btnComprar.className = 'w-full py-4 bg-gradient-to-r ' + promo.tema_visual.btn_estilo + ' font-brand font-bold text-xs uppercase tracking-[0.2em] rounded-xl shadow-xl hover:brightness-110 active:scale-95 transition-all flex items-center justify-center gap-2';
                btnComprar.setAttribute('onclick', `agregarAlCarrito(${promo.id}, '${promo.nombre.replace(/'/g, "\\'")}', ${promo.precio_final}, '${promo.imagen_completa}', '${promo.sku}')`);

                iniciarReloj(promo.fecha_fin_iso);

                imgEl.style.opacity = '1';
                imgEl.style.transform = 'scale(1)';
            }, 180);
        }

        function filtrarCampanaSelect(catId) {
            const itemsRunway = document.querySelectorAll('.spotlight-item-tab');
            let primerItemVisible = null;

            itemsRunway.forEach(item => {
                const catItem = item.getAttribute('data-campana');
                if (catId === 'todas' || catItem === catId) {
                    item.classList.remove('hidden');
                    if (!primerItemVisible) primerItemVisible = item;
                } else {
                    item.classList.add('hidden');
                }
            });

            if (primerItemVisible) {
                primerItemVisible.click();
            }
        }

        <?php if (!empty($promos_home_data)): ?>
            document.addEventListener('DOMContentLoaded', () => {
                iniciarReloj("<?= $promos_home_data[0]['fecha_fin_iso']; ?>");
            });
        <?php endif; ?>

        // Hero Slider
        const textosSlide = [
            { tag: "Aura & Autenticidad", desc: "Cada fragancia es una obra de arte diseñada para reflejar tu carácter." },
            { tag: "Distinción & Misterio", desc: "El aroma es la memoria más íntima. Descubre notas profundas y exclusivas." },
            { tag: "Frescura & Lujo Cotidiano", desc: "Fragancias ligeras y envolventes elaboradas con los ingredientes más finos." }
        ];
        let indiceActual = 0;
        const slides = document.querySelectorAll('.hero-slide');
        const dots = document.querySelectorAll('.hero-dot');
        const tagEl = document.getElementById('hero-tag');
        const descEl = document.getElementById('hero-desc');

        function mostrarSlide(indice) {
            slides.forEach((s, i) => s.style.opacity = (i === indice) ? '1' : '0');
            dots.forEach((d, i) => {
                if (i === indice) {
                    d.classList.remove('w-2.5', 'bg-white/40');
                    d.classList.add('w-8', 'bg-gold-400');
                } else {
                    d.classList.remove('w-8', 'bg-gold-400');
                    d.classList.add('w-2.5', 'bg-white/40');
                }
            });
            tagEl.style.opacity = '0';
            descEl.style.opacity = '0';
            setTimeout(() => {
                tagEl.innerText = textosSlide[indice].tag;
                descEl.innerText = textosSlide[indice].desc;
                tagEl.style.opacity = '1';
                descEl.style.opacity = '1';
            }, 300);
            indiceActual = indice;
        }

        function irASlide(i) { mostrarSlide(i); }
        setInterval(() => { mostrarSlide((indiceActual + 1) % slides.length); }, 4000);

        // Parallax Multiforma
        document.addEventListener('DOMContentLoaded', () => {
            const track = document.getElementById('track-parallax');
            if (track) {
                let posX = 0;
                function animarParallax() {
                    posX -= 2.0;
                    if (Math.abs(posX) >= track.scrollWidth / 2) posX = 0;
                    track.style.transform = `translate3d(${posX}px, 0, 0)`;
                    requestAnimationFrame(animarParallax);
                }
                requestAnimationFrame(animarParallax);
            }
        });

        // Coverflow 3D Dragging
        class DraggingEvent {
            constructor(target) { this.target = target; }
            event(callback) {
                let handler;
                const onStart = (e) => {
                    handler = callback(e);
                    const moveHandler = ev => handler(ev);
                    const clearHandler = () => {
                        window.removeEventListener("mousemove", moveHandler);
                        window.removeEventListener("mouseup", clearHandler);
                        document.removeEventListener("mouseleave", clearHandler);
                        window.removeEventListener("touchmove", moveHandler);
                        window.removeEventListener("touchend", clearHandler);
                        handler(null);
                    };
                    window.addEventListener("mousemove", moveHandler);
                    window.addEventListener("mouseup", clearHandler);
                    document.addEventListener("mouseleave", clearHandler);
                    window.addEventListener("touchmove", moveHandler, { passive: false });
                    window.addEventListener("touchend", clearHandler);
                };
                this.target.addEventListener("mousedown", (e) => { e.preventDefault(); onStart(e); });
                this.target.addEventListener("touchstart", (e) => { onStart(e); }, { passive: true });
            }
            getDistance(callback) {
                this.event(e1 => {
                    let startX = ("touches" in e1) ? e1.touches[0].clientX : e1.clientX;
                    return e2 => {
                        if (e2 === null) return callback(null);
                        let curX = ("touches" in e2) ? e2.touches[0].clientX : e2.clientX;
                        callback({ x: curX - startX });
                    };
                });
            }
        }

        class CardCarousel extends DraggingEvent {
            constructor(container) {
                super(container);
                this.container = container;
                this.cards = Array.from(container.querySelectorAll(".carousel-card"));
                if (this.cards.length === 0) return;
                this.total = this.cards.length;
                this.spacing = 230;
                this.currentIndex = 0;
                this.currentDragX = 0;
                this.updateAll(0);
                super.getDistance(this.onDrag.bind(this));
            }
            getCircularOffset(index, center) {
                let diff = index - center;
                while (diff > this.total / 2) diff -= this.total;
                while (diff < -this.total / 2) diff += this.total;
                return diff;
            }
            updateAll(dragProgress) {
                const effectiveCenter = this.currentIndex - dragProgress;
                this.cards.forEach((card, i) => {
                    const offset = this.getCircularOffset(i, effectiveCenter);
                    const absOffset = Math.abs(offset);
                    let scale, translateX, translateZ, rotateY, zIndex;

                    if (absOffset < 0.25) {
                        scale = 1;
                        translateX = Math.round(offset * this.spacing);
                        translateZ = 0;
                        rotateY = 0;
                        zIndex = 100;
                        card.classList.add("highlight");
                        card.style.opacity = "1";
                    } else {
                        scale = Math.max(0.72, 1 - absOffset * 0.12);
                        translateX = Math.round(offset * this.spacing);
                        translateZ = Math.round(-absOffset * 85);
                        rotateY = Math.round(Math.max(-35, Math.min(35, -offset * 14)));
                        zIndex = Math.round(80 - absOffset * 15);
                        card.classList.remove("highlight");
                        card.style.opacity = absOffset > 3.2 ? "0" : "0.78";
                    }
                    card.style.transform = `translateX(${translateX}px) translateZ(${translateZ}px) rotateY(${rotateY}deg) scale(${scale})`;
                    card.style.zIndex = zIndex;
                });
            }
            onDrag(data) {
                if (data !== null) {
                    this.container.classList.remove("smooth-return");
                    this.currentDragX = data.x / this.spacing;
                    this.updateAll(this.currentDragX);
                } else {
                    this.container.classList.add("smooth-return");
                    const deltaIndex = Math.round(this.currentDragX);
                    this.currentIndex = (this.currentIndex - deltaIndex) % this.total;
                    if (this.currentIndex < 0) this.currentIndex += this.total;
                    this.currentDragX = 0;
                    this.updateAll(0);
                }
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const el = document.getElementById("carrusel-3d-nuevos");
            if (el) new CardCarousel(el);
        });

        // Bolsa de Compras
        const TELEFONO_GARAGON = "50586018485";
        let carrito = JSON.parse(localStorage.getItem('garagon_carrito')) || [];

        const drawer = document.getElementById('drawer-carrito');
        const overlay = document.getElementById('overlay-carrito');
        const panel = document.getElementById('panel-carrito');
        const btnAbrir = document.getElementById('btn-abrir-carrito');
        const btnCerrar = document.getElementById('btn-cerrar-carrito');
        const listaContenedor = document.getElementById('lista-carrito');
        const totalPiezasTexto = document.getElementById('total-piezas-carrito');
        const contadorBadge = document.getElementById('contador-carrito');
        const btnCotizar = document.getElementById('btn-cotizar-whatsapp');

        function guardarCarrito() {
            localStorage.setItem('garagon_carrito', JSON.stringify(carrito));
            renderizarCarrito();
        }

        function abrirDrawer() {
            drawer.classList.remove('invisible');
            setTimeout(() => {
                overlay.classList.remove('opacity-0');
                panel.classList.remove('translate-x-full');
            }, 10);
        }

        function cerrarDrawer() {
            overlay.classList.add('opacity-0');
            panel.classList.add('translate-x-full');
            setTimeout(() => { drawer.classList.add('invisible'); }, 300);
        }

        btnAbrir.addEventListener('click', abrirDrawer);
        btnCerrar.addEventListener('click', cerrarDrawer);
        overlay.addEventListener('click', cerrarDrawer);

        function agregarAlCarrito(id, nombre, precio, imagen, sku) {
            const existe = carrito.some(item => item.id === id);
            if (existe) {
                Swal.fire({
                    title: '<span style="font-family: \'Cinzel\', serif; color: #dbae53; font-size: 1.1rem; letter-spacing: 0.1em;">FRAGANCIA EN SELECCIÓN</span>',
                    html: `<p style="color: #a8a29e; font-size: 0.85rem; margin-top: 0.5rem;"><strong style="color: #fff;">${nombre}</strong> ya forma parte de tu lista de consulta.</p>`,
                    icon: 'info',
                    iconColor: '#dbae53',
                    background: '#141414',
                    color: '#f5f5f4',
                    showConfirmButton: true,
                    confirmButtonText: 'Ver Selección',
                    confirmButtonColor: '#c5922e',
                    showCancelButton: true,
                    cancelButtonText: 'Continuar Explorando',
                    cancelButtonColor: '#262626',
                    customClass: { popup: 'rounded-2xl border border-gold-500/30 shadow-2xl' }
                }).then((result) => {
                    if (result.isConfirmed) abrirDrawer();
                });
                return;
            }

            carrito.push({ id: id, nombre: nombre, imagen: imagen, sku: sku });
            guardarCarrito();
            abrirDrawer();
        }

        function eliminarDelCarrito(id) {
            carrito = carrito.filter(item => item.id !== id);
            guardarCarrito();
        }

        function renderizarCarrito() {
            const totalItems = carrito.length;
            if (totalItems > 0) {
                contadorBadge.innerText = totalItems;
                contadorBadge.classList.remove('scale-0');
                contadorBadge.classList.add('scale-100');
            } else {
                contadorBadge.classList.remove('scale-100');
                contadorBadge.classList.add('scale-0');
            }

            if (totalItems === 0) {
                listaContenedor.innerHTML = `
                    <div class="h-full flex flex-col items-center justify-center text-center py-16">
                        <span class="material-symbols-outlined text-stone-600 text-5xl mb-3">production_quantity_limits</span>
                        <h4 class="font-brand text-white text-sm tracking-widest">TU BOLSA ESTÁ VACÍA</h4>
                        <p class="text-stone-500 text-xs mt-1 font-light">Agrega las fragancias que deseas consultar.</p>
                    </div>
                `;
                totalPiezasTexto.innerText = "0 fragancias";
                btnCotizar.disabled = true;
                btnCotizar.classList.add('opacity-50', 'pointer-events-none');
                return;
            }

            btnCotizar.disabled = false;
            btnCotizar.classList.remove('opacity-50', 'pointer-events-none');

            let html = '';
            carrito.forEach(item => {
                html += `
                    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-[#141414] border border-stone-800/80 shadow-md">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <img src="${item.imagen}" alt="${item.nombre}" class="w-12 h-12 object-contain rounded-xl bg-stone-900/80 p-1 border border-stone-800 flex-shrink-0">
                            <div class="min-w-0 text-left">
                                <h5 class="text-xs font-serif-title text-white truncate font-medium">${item.nombre}</h5>
                                <p class="text-[10px] text-stone-400 uppercase tracking-wider mt-0.5">SKU: ${item.sku}</p>
                            </div>
                        </div>
                        <button onclick="eliminarDelCarrito(${item.id})" class="text-stone-500 hover:text-red-400 transition-colors p-1.5 ml-2 flex-shrink-0" title="Quitar fragancia">
                            <span class="material-symbols-outlined text-[17px]">close</span>
                        </button>
                    </div>
                `;
            });

            listaContenedor.innerHTML = html;
            totalPiezasTexto.innerText = `${totalItems} ${totalItems === 1 ? 'fragancia' : 'fragancias'}`;
        }

        btnCotizar.addEventListener('click', () => {
            if (carrito.length === 0) return;
            let mensaje = "Hola Perfumería Garagon, deseo consultar la disponibilidad de las siguientes fragancias:\n\n";
            carrito.forEach((item, idx) => {
                mensaje += `${idx + 1}. *${item.nombre}* (SKU: ${item.sku})\n`;
            });
            mensaje += "\n¿Tienen disponibilidad de estas piezas para coordinar compra?";
            window.open(`https://wa.me/${TELEFONO_GARAGON}?text=${encodeURIComponent(mensaje)}`, '_blank');
        });

        document.addEventListener('DOMContentLoaded', () => {
            renderizarCarrito();
        });
    </script>
</body>
</html>