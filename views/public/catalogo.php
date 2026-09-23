<?php
// Conexión a la base de datos
include 'config/conexion.php';

// 1. OBTENER CATEGORÍAS ACTIVAS CON PRODUCTOS
$sql_categorias = "SELECT c.id, c.nombre, COUNT(p.id) as total_prods 
                   FROM categorias c 
                   INNER JOIN productos p ON p.categoria_id = c.id 
                   WHERE p.activo = 1 AND LOWER(p.nombre) NOT LIKE '%prueba%'
                   GROUP BY c.id, c.nombre 
                   ORDER BY c.nombre ASC";
$res_categorias = $conn->query($sql_categorias);

// 2. OBTENER TODOS LOS PRODUCTOS ACTIVOS CON DETECCIÓN REAL DE PROMOCIÓN
$sql_productos = "SELECT p.*, c.nombre AS categoria_nombre,
                  (SELECT COUNT(*) FROM producto_promocion pp 
                   INNER JOIN promociones pr ON pp.promocion_id = pr.id 
                   WHERE pp.producto_id = p.id AND pr.activo = 1) as tiene_promo
                  FROM productos p 
                  LEFT JOIN categorias c ON p.categoria_id = c.id 
                  WHERE p.activo = 1 AND LOWER(p.nombre) NOT LIKE '%prueba%' 
                  ORDER BY p.id DESC";
$res_productos = $conn->query($sql_productos);
?>
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport" />
    <title>Catálogo Exclusivo | Perfumería Garagon</title>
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
                            base: "#080808",
                            card: "#121212",
                            surface: "#181818",
                            border: "#242424"
                        }
                    },
                    fontFamily: {
                        "brand": ["Cinzel", "serif"],
                        "serif-title": ["Noto Serif", "Georgia", "serif"],
                        "sans-body": ["Plus Jakarta Sans", "sans-serif"]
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

        /* ========================================================= */
        /* TARJETA BÓVEDA CINEMÁTICA 3D                              */
        /* ========================================================= */
        .card-vault {
            position: relative;
            background: linear-gradient(145deg, #161616 0%, #0d0d0d 100%);
            border: 1px solid rgba(219, 174, 83, 0.2);
            border-radius: 1.5rem;
            overflow: hidden;
            transition: all 0.5s cubic-bezier(0.2, 0.8, 0.2, 1);
            perspective: 1000px;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }

        .card-vault::before {
            content: "";
            position: absolute;
            top: -30%;
            right: -20%;
            width: 140%;
            height: 80%;
            background: linear-gradient(135deg, rgba(219, 174, 83, 0.15) 0%, rgba(197, 146, 46, 0.02) 100%);
            clip-path: polygon(25% 0%, 100% 0%, 75% 100%, 0% 100%);
            transform: rotate(-12deg);
            transition: all 0.6s cubic-bezier(0.2, 0.8, 0.2, 1);
            z-index: 1;
            pointer-events: none;
        }

        .card-vault::after {
            content: "";
            position: absolute;
            inset: -1px;
            border-radius: 1.5rem;
            background: linear-gradient(120deg, transparent 20%, rgba(219, 174, 83, 0.6) 50%, transparent 80%);
            opacity: 0;
            transition: opacity 0.4s ease;
            z-index: 0;
            pointer-events: none;
        }

        .watermark-bg {
            position: absolute;
            top: 25%;
            left: -5%;
            font-family: 'Cinzel', serif;
            font-size: 4.5rem;
            font-weight: 800;
            color: rgba(255, 255, 255, 0.02);
            line-height: 1;
            letter-spacing: 0.1em;
            pointer-events: none;
            z-index: 1;
            transition: all 0.5s ease;
            white-space: nowrap;
        }

        .bottle-portal {
            position: relative;
            z-index: 2;
            transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
            will-change: transform;
        }

        .bottle-portal img {
            filter: drop-shadow(0 15px 25px rgba(0, 0, 0, 0.85));
            transition: filter 0.5s ease;
        }

        .btn-vault-tray {
            max-height: 0;
            opacity: 0;
            transform: translateY(12px);
            overflow: hidden;
            transition: max-height 0.45s cubic-bezier(0.16, 1, 0.3, 1),
                        opacity 0.35s ease,
                        transform 0.45s cubic-bezier(0.16, 1, 0.3, 1),
                        margin-top 0.35s ease;
            margin-top: 0;
            position: relative;
            z-index: 20;
        }

        .btn-ingot {
            position: relative;
            overflow: hidden;
            background: linear-gradient(90deg, #1a1a1a 0%, #2a2a2a 50%, #1a1a1a 100%);
            border: 1px solid rgba(219, 174, 83, 0.4);
            color: #dbae53;
            transition: all 0.4s ease;
            z-index: 10;
        }

        .btn-ingot::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(219, 174, 83, 0.4), transparent);
            transition: left 0.6s ease;
        }

        /* Hover para Computadora */
        @media (hover: hover) and (pointer: fine) {
            .card-vault:hover {
                transform: translateY(-8px) scale(1.01);
                border-color: rgba(219, 174, 83, 0.85);
                box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.95), 0 0 30px rgba(197, 146, 46, 0.3);
            }
            .card-vault:hover::before {
                top: -40%;
                transform: rotate(-5deg) scale(1.1);
                background: linear-gradient(135deg, rgba(219, 174, 83, 0.3) 0%, rgba(197, 146, 46, 0.05) 100%);
            }
            .card-vault:hover::after {
                opacity: 1;
            }
            .card-vault:hover .watermark-bg {
                color: rgba(219, 174, 83, 0.06);
                transform: translateX(10px);
            }
            .card-vault:hover .bottle-portal {
                transform: translateY(-10px) scale(1.08);
            }
            .card-vault:hover .bottle-portal img {
                filter: drop-shadow(0 22px 30px rgba(0, 0, 0, 0.95)) drop-shadow(0 0 15px rgba(219, 174, 83, 0.35));
            }
            .card-vault:hover .btn-vault-tray {
                max-height: 55px;
                opacity: 1;
                transform: translateY(0);
                margin-top: 1rem;
            }
            .card-vault:hover .btn-ingot {
                background: linear-gradient(90deg, #c5922e 0%, #dbae53 50%, #c5922e 100%);
                color: #000;
                border-color: #dbae53;
                box-shadow: 0 0 15px rgba(219, 174, 83, 0.5);
            }
            .card-vault:hover .btn-ingot::before {
                left: 100%;
            }
        }

        /* Celular (.is-active al tocar) */
        .card-vault.is-active {
            transform: translateY(-6px) scale(1.01) !important;
            border-color: rgba(219, 174, 83, 0.95) !important;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.95), 0 0 30px rgba(197, 146, 46, 0.35) !important;
        }
        .card-vault.is-active::before {
            top: -40% !important;
            transform: rotate(-5deg) scale(1.1) !important;
            background: linear-gradient(135deg, rgba(219, 174, 83, 0.3) 0%, rgba(197, 146, 46, 0.05) 100%) !important;
        }
        .card-vault.is-active::after {
            opacity: 1 !important;
        }
        .card-vault.is-active .watermark-bg {
            color: rgba(219, 174, 83, 0.06) !important;
            transform: translateX(10px) !important;
        }
        .card-vault.is-active .bottle-portal {
            transform: translateY(-8px) scale(1.06) !important;
        }
        .card-vault.is-active .bottle-portal img {
            filter: drop-shadow(0 22px 30px rgba(0, 0, 0, 0.95)) drop-shadow(0 0 15px rgba(219, 174, 83, 0.35)) !important;
        }
        .card-vault.is-active .btn-vault-tray {
            max-height: 55px !important;
            opacity: 1 !important;
            transform: translateY(0) !important;
            margin-top: 1rem !important;
        }
        .card-vault.is-active .btn-ingot {
            background: linear-gradient(90deg, #c5922e 0%, #dbae53 50%, #c5922e 100%) !important;
            color: #000 !important;
            border-color: #dbae53 !important;
            box-shadow: 0 0 15px rgba(219, 174, 83, 0.5) !important;
        }
    </style>
</head>

<body class="bg-dark-base text-stone-100 font-sans-body antialiased min-h-screen selection:bg-gold-500 selection:text-black">

    <!-- Top App Bar Oficial Garagon -->
    <header class="fixed top-0 left-0 w-full z-50 flex justify-between items-center px-6 h-18 bg-black/95 backdrop-blur-md border-b border-gold-500/30 shadow-2xl shadow-black/80">
        <div class="flex items-center">
            <a href="inicio" class="w-11 h-11 rounded-xl bg-gradient-to-b from-[#181818] to-black flex items-center justify-center p-1 border border-gold-500/40 shadow-inner">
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
            </a>
        </div>

        <h1 class="text-2xl md:text-3xl font-brand tracking-[0.25em] text-white font-bold">GARAGON</h1>

        <div class="flex items-center relative">
            <button id="btn-abrir-carrito" type="button" class="relative p-2 text-gold-400 hover:text-white transition-colors focus:outline-none">
                <span class="material-symbols-outlined text-2xl">shopping_bag</span>
                <span id="contador-carrito" class="absolute top-1 right-1 bg-gradient-to-r from-gold-500 to-gold-400 text-black text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center shadow-md scale-0 transition-transform duration-300">0</span>
            </button>
        </div>
    </header>

    <main class="pt-24 pb-28 px-4 sm:px-6 max-w-7xl mx-auto">
        
        <!-- SECCIÓN DE BÚSQUEDA Y FILTRADO DINÁMICO -->
        <section class="mb-10">
            <div class="relative group max-w-3xl mx-auto">
                <input id="input-buscador"
                    class="w-full bg-[#121212] border border-stone-800 rounded-2xl py-3.5 sm:py-4 pl-12 pr-12 focus:ring-2 focus:ring-gold-400/50 focus:border-gold-400 outline-none transition-all text-sm text-white placeholder-stone-500 shadow-inner"
                    placeholder="Buscar por fragancia, notas olfativas o casa..." type="text" autocomplete="off" />
                <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gold-400/70 text-xl">search</span>
                <button id="btn-limpiar-busqueda" type="button" class="hidden absolute right-4 top-1/2 -translate-y-1/2 text-stone-500 hover:text-gold-300 transition-colors">
                    <span class="material-symbols-outlined text-lg">cancel</span>
                </button>
            </div>

            <!-- Chips de Filtros Horizontales Fluidos -->
            <div class="w-full overflow-x-auto hide-scrollbar py-3 mt-4">
                <div class="flex items-center gap-2.5 px-4 w-max mx-auto min-w-full sm:min-w-0 justify-start sm:justify-center">
                    <button type="button"
                        data-filter="todos"
                        class="btn-categoria flex-shrink-0 whitespace-nowrap px-6 py-2.5 rounded-full text-xs font-semibold tracking-wider uppercase transition-all bg-gradient-to-r from-gold-500 to-gold-400 text-black shadow-md shadow-gold-500/10 active-chip">
                        Todas
                    </button>

                    <button type="button"
                        data-filter="nuevos"
                        class="btn-categoria flex-shrink-0 whitespace-nowrap px-5 py-2.5 rounded-full text-xs font-semibold tracking-wider uppercase transition-all bg-[#141414] text-stone-400 border border-stone-800 hover:border-gold-500/40 hover:text-gold-300">
                        Nuevos
                    </button>

                    <button type="button"
                        data-filter="bestsellers"
                        class="btn-categoria flex-shrink-0 whitespace-nowrap px-5 py-2.5 rounded-full text-xs font-semibold tracking-wider uppercase transition-all bg-[#141414] text-stone-400 border border-stone-800 hover:border-gold-500/40 hover:text-gold-300">
                        Best Sellers
                    </button>

                    <button type="button"
                        data-filter="promociones"
                        class="btn-categoria flex-shrink-0 whitespace-nowrap px-5 py-2.5 rounded-full text-xs font-semibold tracking-wider uppercase transition-all bg-[#141414] text-stone-400 border border-stone-800 hover:border-gold-500/40 hover:text-gold-300">
                        Promociones
                    </button>

                    <?php if ($res_categorias && $res_categorias->num_rows > 0) : ?>
                        <?php while ($cat = $res_categorias->fetch_assoc()) : ?>
                            <button type="button"
                                data-filter="cat-<?= $cat['id']; ?>"
                                class="btn-categoria flex-shrink-0 whitespace-nowrap px-5 py-2.5 rounded-full text-xs font-semibold tracking-wider uppercase transition-all bg-[#141414] text-stone-400 border border-stone-800 hover:border-gold-500/40 hover:text-gold-300">
                                <?= htmlspecialchars($cat['nombre']); ?>
                            </button>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Cabecera del Catálogo -->
        <div class="flex justify-between items-baseline mb-8 border-b border-stone-800/80 pb-4">
            <div>
                <span class="text-[10px] uppercase tracking-[0.35em] text-gold-400 font-bold block">Bóveda Privada</span>
                <h2 class="font-serif-title text-2xl sm:text-3xl text-white font-medium mt-0.5">La Colección</h2>
            </div>
            <span id="conteo-catalogo" class="text-xs uppercase tracking-widest text-stone-400 font-medium">Cargando...</span>
        </div>

        <!-- CUADRÍCULA DE BÓVEDAS 3D -->
        <div id="grid-productos" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
            <?php if ($res_productos && $res_productos->num_rows > 0) : ?>
                <?php while ($prod = $res_productos->fetch_assoc()) :
                    $img = !empty($prod['imagen_url']) ? '/Tienda_perfumenes/' . $prod['imagen_url'] : 'https://via.placeholder.com/300';
                    $es_nuevo = intval($prod['destacado_nuevo'] ?? 0);
                    $es_best = intval($prod['destacado_bestseller'] ?? 0);
                    $es_promo = intval($prod['tiene_promo'] ?? 0);
                    $cat_id = intval($prod['categoria_id'] ?? 0);
                    $nombre_corto = explode(' ', $prod['nombre'])[0];
                    
                    $acordes = $prod['acordes'] ?? 'Amaderado • Especiado';
                    $concentracion = $prod['concentracion'] ?? 'Eau de Parfum';
                    $mililitros = $prod['mililitros'] ?? 100;
                    $salida = $prod['notas_salida'] ?? 'Bergamota, Cítricos nobles';
                    $corazon = $prod['notas_corazon'] ?? 'Especias cálidas, Cedro';
                    $fondo = $prod['notas_fondo'] ?? 'Ámbar, Almizcle blanco';
                    $longevidad = $prod['longevidad'] ?? '8 - 12 Horas';
                    $estela = $prod['estela'] ?? 'Pesada / Alta';
                    $genero = $prod['genero'] ?? 'Unisex';
                ?>
                    <div class="tarjeta-producto card-vault flex flex-col justify-between p-4 sm:p-5 cursor-pointer"
                         data-nombre="<?= strtolower(htmlspecialchars($prod['nombre'])); ?>"
                         data-categoria="cat-<?= $cat_id; ?>"
                         data-nuevo="<?= $es_nuevo; ?>"
                         data-best="<?= $es_best; ?>"
                         data-promo="<?= $es_promo; ?>"
                         onclick="abrirModalDetalle(<?= htmlspecialchars(json_encode([
                             'id' => (int)$prod['id'],
                             'nombre' => $prod['nombre'],
                             'sku' => $prod['sku'],
                             'precio' => (float)$prod['precio_venta'],
                             'categoria' => $prod['categoria_nombre'] ?? 'Colección Privada',
                             'imagen' => $img,
                             'acordes' => $acordes,
                             'concentracion' => $concentracion,
                             'mililitros' => $mililitros,
                             'salida' => $salida,
                             'corazon' => $corazon,
                             'fondo' => $fondo,
                             'longevidad' => $longevidad,
                             'estela' => $estela,
                             'genero' => $genero,
                             'descripcion' => $prod['descripcion']
                         ])); ?>)">
                        
                        <span class="watermark-bg"><?= strtoupper($nombre_corto); ?></span>

                        <!-- Bloque Superior -->
                        <div class="relative z-10">
                            
                            <!-- Badges -->
                            <div class="flex justify-between items-start mb-2 relative z-20">
                                <span class="text-[9px] text-gold-400 uppercase tracking-widest font-bold block truncate max-w-[90px] sm:max-w-[120px]">
                                    <?= htmlspecialchars($prod['categoria_nombre'] ?? 'Colección Privada'); ?>
                                </span>

                                <div class="flex flex-col gap-1 items-end">
                                    <?php if ($es_promo === 1): ?>
                                        <span class="bg-red-950/80 text-red-300 border border-red-500/40 text-[8px] sm:text-[9px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider">Promo</span>
                                    <?php endif; ?>
                                    <?php if ($es_nuevo === 1): ?>
                                        <span class="bg-black/90 backdrop-blur-md text-gold-300 border border-gold-500/40 text-[8px] sm:text-[9px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider">Nuevo</span>
                                    <?php endif; ?>
                                    <?php if ($es_best === 1): ?>
                                        <span class="bg-gold-500 text-black text-[8px] sm:text-[9px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider">Top</span>
                                    <?php endif; ?>
                                    <?php if ($prod['stock_actual'] <= 0): ?>
                                        <span class="bg-stone-900/90 text-stone-400 border border-stone-700 text-[8px] sm:text-[9px] font-medium px-2 py-0.5 rounded-full uppercase">Bajo Pedido</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Frasco -->
                            <div class="bottle-portal relative aspect-[3/4] w-full flex items-center justify-center my-3 py-2">
                                <img src="<?= $img; ?>" 
                                     alt="<?= htmlspecialchars($prod['nombre']); ?>"
                                     class="max-h-full max-w-full object-contain pointer-events-none" />
                            </div>

                            <!-- Ficha de la Tarjeta con Acordes y Concentración -->
                            <div class="text-left mt-2 relative z-20">
                                <span class="inline-block text-[9px] text-gold-400/90 font-medium px-2 py-0.5 rounded-md bg-stone-900/80 border border-gold-500/20 mb-1">
                                    <?= htmlspecialchars($concentracion); ?> • <?= $mililitros; ?>ml
                                </span>

                                <h3 class="font-serif-title text-sm sm:text-base text-white leading-snug font-medium line-clamp-1" title="<?= htmlspecialchars($prod['nombre']); ?>">
                                    <?= htmlspecialchars($prod['nombre']); ?>
                                </h3>

                                <p class="text-[10px] text-stone-400 font-light truncate mt-0.5">
                                    <?= htmlspecialchars($acordes); ?>
                                </p>

                                <p class="text-gold-300 font-bold text-sm sm:text-base mt-1.5">$<?= number_format($prod['precio_venta'], 2); ?></p>
                            </div>
                        </div>

                        <!-- Botón Lingote Desplegable -->
                        <div class="btn-vault-tray">
                            <button type="button"
                                onclick="event.stopPropagation(); agregarAlCarrito(<?= $prod['id']; ?>, '<?= addslashes($prod['nombre']); ?>', <?= $prod['precio_venta']; ?>, '<?= $img; ?>', '<?= addslashes($prod['sku']); ?>')"
                                class="btn-ingot w-full py-2.5 rounded-xl flex items-center justify-center gap-2 text-xs font-semibold tracking-wider uppercase active:scale-95">
                                <span class="material-symbols-outlined text-[17px]">shopping_bag</span>
                                <span>Agregar</span>
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>

        <!-- Sin Resultados -->
        <div id="sin-resultados" class="hidden flex-col items-center justify-center text-center py-20">
            <span class="material-symbols-outlined text-stone-600 text-6xl mb-3">search_off</span>
            <h4 class="font-brand text-lg text-white tracking-widest">NO SE ENCONTRARON FRAGANCIAS</h4>
            <p class="text-stone-400 text-xs sm:text-sm mt-1 max-w-sm font-light">Prueba ajustando el término de búsqueda o selecciona otra categoría.</p>
        </div>

        <!-- ASESOR OLFATIVO GARAGON -->
        <section class="mt-20 p-8 rounded-3xl bg-gradient-to-r from-[#141414] via-stone-900 to-[#141414] border border-gold-500/30 text-center max-w-4xl mx-auto shadow-2xl relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-gold-500/10 rounded-full blur-3xl pointer-events-none"></div>
            <span class="text-[10px] uppercase tracking-[0.35em] text-gold-400 font-bold block mb-2">Asesoría Personalizada</span>
            <h3 class="font-serif-title text-2xl sm:text-3xl text-white font-medium mb-3">¿Buscas tu firma olfativa ideal?</h3>
            <p class="text-stone-400 text-xs sm:text-sm max-w-lg mx-auto mb-6 font-light leading-relaxed">
                Si no sabes qué notas elegir según la ocasión o el clima, nuestros especialistas te guían de forma personalizada para encontrar la fragancia que mejor hable de ti.
            </p>
            <a href="https://wa.me/50586018485?text=Hola%20Garagon,%20deseo%20asesoria%20para%20elegir%20mi%20perfume%20ideal" target="_blank" class="inline-flex items-center gap-2 bg-gradient-to-r from-gold-500 to-gold-400 text-black px-7 py-3 rounded-full text-xs font-brand font-bold uppercase tracking-widest shadow-lg shadow-gold-500/20 hover:scale-105 transition-all">
                <span class="material-symbols-outlined text-sm">support_agent</span>
                <span>Hablar con un Asesor</span>
            </a>
        </section>

        <!-- SELLO DE GARANTÍAS GARAGON -->
        <section class="mt-16 pt-10 border-t border-stone-800/80 grid grid-cols-1 md:grid-cols-3 gap-6 text-center max-w-5xl mx-auto text-xs text-stone-400">
            <div class="flex items-center justify-center gap-3">
                <span class="material-symbols-outlined text-gold-400 text-2xl">verified</span>
                <div class="text-left">
                    <h5 class="text-white font-bold uppercase tracking-wider text-[11px]">100% Originales Sellados</h5>
                    <p class="text-[10px]">Importación directa de distribuidores oficiales</p>
                </div>
            </div>
            <div class="flex items-center justify-center gap-3">
                <span class="material-symbols-outlined text-gold-400 text-2xl">security</span>
                <div class="text-left">
                    <h5 class="text-white font-bold uppercase tracking-wider text-[11px]">Entregas Protegidas</h5>
                    <p class="text-[10px]">Empaque reforzado contra impactos y calor</p>
                </div>
            </div>
            <div class="flex items-center justify-center gap-3">
                <span class="material-symbols-outlined text-gold-400 text-2xl">lock</span>
                <div class="text-left">
                    <h5 class="text-white font-bold uppercase tracking-wider text-[11px]">Atención de Confianza</h5>
                    <p class="text-[10px]">Seguimiento directo y consulta sin compromiso</p>
                </div>
            </div>
        </section>

    </main>

    <!-- ========================================================= -->
    <!-- MODAL DE FICHA TÉCNICA: "BÓVEDA SENSORIAL"                -->
    <!-- ========================================================= -->
    <div id="modal-detalle" class="fixed inset-0 z-[110] hidden items-center justify-center p-4 transition-all duration-300">
        <div id="modal-overlay" class="absolute inset-0 bg-black/80 backdrop-blur-md"></div>
        
        <div class="relative w-full max-w-2xl bg-[#111111] border border-gold-500/40 rounded-3xl p-6 sm:p-8 shadow-2xl overflow-y-auto max-h-[90vh] hide-scrollbar z-10">
            <button onclick="cerrarModalDetalle()" type="button" class="absolute top-5 right-5 w-9 h-9 rounded-full bg-stone-900 border border-stone-700 flex items-center justify-center text-stone-400 hover:text-white hover:border-gold-400 transition-colors">
                <span class="material-symbols-outlined text-xl">close</span>
            </button>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                <div class="relative aspect-[3/4] bg-stone-950/80 rounded-2xl p-4 flex items-center justify-center border border-stone-800">
                    <img id="md-imagen" src="" alt="" class="max-h-full max-w-full object-contain drop-shadow-2xl">
                    <span id="md-genero" class="absolute bottom-3 left-3 text-[9px] uppercase tracking-widest px-3 py-1 rounded-full bg-black/80 border border-gold-500/30 text-gold-400 font-bold"></span>
                </div>

                <div class="text-left flex flex-col justify-between">
                    <div>
                        <span id="md-categoria" class="text-[10px] uppercase tracking-[0.3em] text-gold-400 font-bold block mb-1"></span>
                        <h3 id="md-nombre" class="font-serif-title text-xl sm:text-2xl text-white font-medium leading-tight"></h3>
                        <p id="md-sku" class="text-[10px] text-stone-500 uppercase tracking-widest mt-0.5 mb-2"></p>
                        
                        <div class="flex items-center gap-3 mb-4">
                            <span id="md-precio" class="text-xl font-brand font-bold text-gold-400"></span>
                            <span id="md-concentracion" class="text-xs text-stone-300 font-medium px-2.5 py-0.5 rounded-full bg-stone-800/80 border border-stone-700"></span>
                        </div>

                        <p id="md-descripcion" class="text-xs text-stone-300 font-light leading-relaxed mb-5"></p>

                        <div class="space-y-2.5 p-3.5 rounded-2xl bg-black/50 border border-stone-800/80 mb-5">
                            <span class="text-[9px] uppercase tracking-[0.25em] text-gold-400 font-bold block mb-1.5">Pirámide Olfativa</span>
                            <div class="text-[11px] text-stone-300"><strong class="text-gold-300">Salida:</strong> <span id="md-salida"></span></div>
                            <div class="text-[11px] text-stone-300"><strong class="text-gold-300">Corazón:</strong> <span id="md-corazon"></span></div>
                            <div class="text-[11px] text-stone-300"><strong class="text-gold-300">Fondo:</strong> <span id="md-fondo"></span></div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 text-left mb-6">
                            <div class="p-2.5 rounded-xl bg-stone-900/60 border border-stone-800">
                                <span class="text-[9px] uppercase tracking-wider text-stone-500 block font-semibold">Longevidad</span>
                                <span id="md-longevidad" class="text-xs font-bold text-white mt-0.5 block"></span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-stone-900/60 border border-stone-800">
                                <span class="text-[9px] uppercase tracking-wider text-stone-500 block font-semibold">Estela</span>
                                <span id="md-estela" class="text-xs font-bold text-white mt-0.5 block"></span>
                            </div>
                        </div>
                    </div>

                    <button id="md-btn-agregar" type="button" class="w-full py-3.5 bg-gradient-to-r from-gold-500 via-gold-400 to-gold-500 text-black font-brand font-bold text-xs uppercase tracking-widest rounded-xl shadow-lg shadow-gold-500/20 flex items-center justify-center gap-2 hover:brightness-110 active:scale-95 transition-all">
                        <span class="material-symbols-outlined text-[18px]">shopping_bag</span>
                        <span>Agregar a la Selección</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Drawer de Selección Garagon -->
    <div id="drawer-carrito" class="fixed inset-0 z-[100] invisible transition-all duration-300">
        <div id="overlay-carrito" class="absolute inset-0 bg-black/70 backdrop-blur-sm opacity-0 transition-opacity duration-300"></div>

        <div id="panel-carrito" class="absolute top-0 right-0 h-full w-full max-w-md bg-stone-950 border-l border-gold-500/30 shadow-2xl flex flex-col translate-x-full transition-transform duration-300 ease-in-out">
            <div class="px-6 py-5 border-b border-stone-800 flex items-center justify-between bg-black/50">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-gold-400 text-2xl">shopping_bag</span>
                    <div>
                        <h3 class="font-brand text-base font-bold text-white tracking-widest">BOLSA GARAGON</h3>
                        <p class="text-[10px] text-stone-400 font-light">Fragancias seleccionadas para consulta</p>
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

    <!-- Bottom Nav Bar Oficial Garagon -->
    <nav class="fixed bottom-0 left-0 w-full z-50 flex justify-around items-center px-4 py-3 pb-safe bg-black/95 backdrop-blur-xl border-t border-gold-500/25 shadow-2xl rounded-t-2xl">
        <a class="flex flex-col items-center justify-center text-stone-500 hover:text-gold-300 transition-colors" href="inicio">
            <span class="material-symbols-outlined">home</span>
            <span class="font-serif-title text-[10px] uppercase tracking-tighter font-medium mt-1">Inicio</span>
        </a>
        <a class="flex flex-col items-center justify-center text-gold-400 scale-105 transition-transform" href="catalogo">
            <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">auto_stories</span>
            <span class="font-serif-title text-[10px] uppercase tracking-tighter font-medium mt-1">Catálogo</span>
        </a>
        <a class="flex flex-col items-center justify-center text-stone-500 hover:text-gold-300 transition-colors" href="contacto">
            <span class="material-symbols-outlined">contact_support</span>
            <span class="font-serif-title text-[10px] uppercase tracking-tighter font-medium mt-1">Contacto</span>
        </a>
    </nav>

    <!-- CONTROLADORES JAVASCRIPT CON ELIMINACIÓN Y PREVENCIÓN DE DUPLICADOS CORREGIDA -->
    <script>
        const TELEFONO_GARAGON = "50586018485";
        let rawCarrito = JSON.parse(localStorage.getItem('garagon_carrito')) || [];

        // Limpieza de duplicados previos al cargar
        let carrito = [];
        const idsVistos = new Set();
        const skusVistos = new Set();

        rawCarrito.forEach(item => {
            const cleanId = parseInt(item.id, 10);
            const cleanSku = String(item.sku || '').trim().toLowerCase();
            const idValido = !isNaN(cleanId);
            
            const yaRegistrado = (idValido && idsVistos.has(cleanId)) || (cleanSku !== '' && skusVistos.has(cleanSku));
            
            if (!yaRegistrado) {
                if (idValido) idsVistos.add(cleanId);
                if (cleanSku !== '') skusVistos.add(cleanSku);
                item.id = idValido ? cleanId : item.id;
                carrito.push(item);
            }
        });
        localStorage.setItem('garagon_carrito', JSON.stringify(carrito));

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
            setTimeout(() => {
                drawer.classList.add('invisible');
            }, 300);
        }

        btnAbrir.addEventListener('click', abrirDrawer);
        btnCerrar.addEventListener('click', cerrarDrawer);
        overlay.addEventListener('click', cerrarDrawer);

        function agregarAlCarrito(id, nombre, precio, imagen, sku) {
            const numericId = parseInt(id, 10);
            const strSku = String(sku || '').trim().toLowerCase();

            // Verificación cruzada (por ID numérico o SKU idéntico)
            const existe = carrito.some(item => {
                const itemId = parseInt(item.id, 10);
                const itemSku = String(item.sku || '').trim().toLowerCase();
                return (!isNaN(itemId) && !isNaN(numericId) && itemId === numericId) || 
                       (strSku !== '' && itemSku === strSku);
            });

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
                    cancelButtonText: 'Continuar',
                    cancelButtonColor: '#262626',
                    customClass: {
                        popup: 'rounded-2xl border border-gold-500/30 shadow-2xl'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        abrirDrawer();
                    }
                });
                return;
            }

            carrito.push({
                id: isNaN(numericId) ? id : numericId,
                nombre: String(nombre),
                imagen: String(imagen),
                sku: String(sku || ''),
                precio: parseFloat(precio) || 0
            });

            guardarCarrito();
            abrirDrawer();
        }

        // Eliminación por índice para evitar discrepancias de tipo
        function eliminarDelCarritoPorIndice(indice, evt) {
            if (evt) {
                evt.stopPropagation();
                evt.preventDefault();
            }
            if (indice >= 0 && indice < carrito.length) {
                carrito.splice(indice, 1);
                guardarCarrito();
            }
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
                        <p class="text-stone-500 text-xs mt-1 font-light">Agrega fragancias del catálogo para consultarlas.</p>
                    </div>
                `;
                totalPiezasTexto.innerText = "0 piezas";
                btnCotizar.disabled = true;
                btnCotizar.classList.add('opacity-50', 'pointer-events-none');
                return;
            }

            btnCotizar.disabled = false;
            btnCotizar.classList.remove('opacity-50', 'pointer-events-none');

            let html = '';
            carrito.forEach((item, index) => {
                html += `
                    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-[#141414] border border-stone-800/80 shadow-md">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <img src="${item.imagen}" alt="${item.nombre}" class="w-12 h-12 object-contain rounded-xl bg-stone-900/80 p-1 border border-stone-800 flex-shrink-0">
                            <div class="min-w-0 text-left">
                                <h5 class="text-xs font-serif-title text-white truncate font-medium">${item.nombre}</h5>
                                <p class="text-[10px] text-stone-400 uppercase tracking-wider mt-0.5">SKU: ${item.sku}</p>
                            </div>
                        </div>
                        <button type="button" onclick="eliminarDelCarritoPorIndice(${index}, event)" class="text-stone-400 hover:text-red-400 transition-colors p-2.5 ml-2 flex-shrink-0 z-30 cursor-pointer rounded-lg hover:bg-stone-900" title="Quitar">
                            <span class="material-symbols-outlined text-[20px] pointer-events-none">close</span>
                        </button>
                    </div>
                `;
            });

            listaContenedor.innerHTML = html;
            totalPiezasTexto.innerText = `${totalItems} ${totalItems === 1 ? 'pieza' : 'piezas'}`;
        }

        btnCotizar.addEventListener('click', () => {
            if (carrito.length === 0) return;

            let mensaje = "Hola Perfumería Garagon, deseo consultar la disponibilidad de las siguientes fragancias:\n\n";

            carrito.forEach((item, idx) => {
                mensaje += `${idx + 1}. *${item.nombre}* (SKU: ${item.sku})\n`;
            });

            mensaje += "\n¿Me podrían confirmar si tienen piezas disponibles para entrega?";

            const url = `https://wa.me/${TELEFONO_GARAGON}?text=${encodeURIComponent(mensaje)}`;
            window.open(url, '_blank');
        });

        // 2. CONTROL DEL MODAL DE DETALLE SENSORIAL
        const modalDetalle = document.getElementById('modal-detalle');
        const modalOverlay = document.getElementById('modal-overlay');

        function abrirModalDetalle(data) {
            document.getElementById('md-imagen').src = data.imagen;
            document.getElementById('md-categoria').innerText = data.categoria;
            document.getElementById('md-nombre').innerText = data.nombre;
            document.getElementById('md-sku').innerText = 'SKU: ' + data.sku;
            document.getElementById('md-precio').innerText = '$' + parseFloat(data.precio).toFixed(2);
            document.getElementById('md-concentracion').innerText = data.concentracion + ' • ' + data.mililitros + 'ml';
            document.getElementById('md-descripcion').innerText = data.descripcion || 'Una fragancia emblemática custodiada en nuestra bóveda privada.';
            document.getElementById('md-salida').innerText = data.salida;
            document.getElementById('md-corazon').innerText = data.corazon;
            document.getElementById('md-fondo').innerText = data.fondo;
            document.getElementById('md-longevidad').innerText = data.longevidad;
            document.getElementById('md-estela').innerText = data.estela;
            document.getElementById('md-genero').innerText = data.genero;

            const btnAgregar = document.getElementById('md-btn-agregar');
            btnAgregar.onclick = () => {
                cerrarModalDetalle();
                agregarAlCarrito(data.id, data.nombre, data.precio, data.imagen, data.sku);
            };

            modalDetalle.classList.remove('hidden');
            modalDetalle.classList.add('flex');
        }

        function cerrarModalDetalle() {
            modalDetalle.classList.add('hidden');
            modalDetalle.classList.remove('flex');
        }

        modalOverlay.addEventListener('click', cerrarModalDetalle);

        // 3. CONTROL DE INTERACCIÓN TÁCTIL EN CELULARES (TAP TOGGLE)
        document.addEventListener('DOMContentLoaded', () => {
            const cards = document.querySelectorAll('.card-vault');

            cards.forEach(card => {
                card.addEventListener('click', function(e) {
                    if (e.target.closest('button')) return;

                    const yaActiva = this.classList.contains('is-active');
                    cards.forEach(c => c.classList.remove('is-active'));

                    if (!yaActiva) {
                        this.classList.add('is-active');
                    }
                });
            });

            document.addEventListener('click', (e) => {
                if (!e.target.closest('.card-vault')) {
                    cards.forEach(c => c.classList.remove('is-active'));
                }
            });

            filtrarCatalogo();
            renderizarCarrito();
        });

        // 4. FILTRADO EN TIEMPO REAL
        let filtroActual = 'todos';
        const inputBuscador = document.getElementById('input-buscador');
        const btnLimpiar = document.getElementById('btn-limpiar-busqueda');
        const botonesFiltro = document.querySelectorAll('.btn-categoria');
        const tarjetas = document.querySelectorAll('.tarjeta-producto');
        const conteoTexto = document.getElementById('conteo-catalogo');
        const sinResultados = document.getElementById('sin-resultados');

        function filtrarCatalogo() {
            const query = inputBuscador.value.toLowerCase().trim();
            let visibles = 0;

            btnLimpiar.classList.toggle('hidden', query === '');

            tarjetas.forEach(card => {
                const nombre = card.getAttribute('data-nombre');
                const cat = card.getAttribute('data-categoria');
                const nuevo = card.getAttribute('data-nuevo');
                const best = card.getAttribute('data-best');
                const promo = card.getAttribute('data-promo');

                let matchFiltro = false;
                if (filtroActual === 'todos') {
                    matchFiltro = true;
                } else if (filtroActual === 'nuevos') {
                    matchFiltro = (nuevo === '1');
                } else if (filtroActual === 'bestsellers') {
                    matchFiltro = (best === '1');
                } else if (filtroActual === 'promociones') {
                    matchFiltro = (promo === '1');
                } else {
                    matchFiltro = (cat === filtroActual);
                }

                const matchTexto = (query === '' || nombre.includes(query));

                if (matchFiltro && matchTexto) {
                    card.classList.remove('hidden');
                    visibles++;
                } else {
                    card.classList.add('hidden');
                }
            });

            conteoTexto.innerText = `${visibles} ${visibles === 1 ? 'Fragancia' : 'Fragancias'}`;
            sinResultados.classList.toggle('hidden', visibles > 0);
            sinResultados.classList.toggle('flex', visibles === 0);
        }

        botonesFiltro.forEach(btn => {
            btn.addEventListener('click', () => {
                botonesFiltro.forEach(b => {
                    b.classList.remove('bg-gradient-to-r', 'from-gold-500', 'to-gold-400', 'text-black', 'shadow-md', 'shadow-gold-500/10');
                    b.classList.add('bg-[#141414]', 'text-stone-400', 'border', 'border-stone-800');
                });

                btn.classList.remove('bg-[#141414]', 'text-stone-400', 'border', 'border-stone-800');
                btn.classList.add('bg-gradient-to-r', 'from-gold-500', 'to-gold-400', 'text-black', 'shadow-md', 'shadow-gold-500/10');

                filtroActual = btn.getAttribute('data-filter');
                filtrarCatalogo();
            });
        });

        inputBuscador.addEventListener('input', filtrarCatalogo);
        btnLimpiar.addEventListener('click', () => {
            inputBuscador.value = '';
            filtrarCatalogo();
            inputBuscador.focus();
        });
    </script>
</body>

</html>