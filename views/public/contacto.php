<?php
header('Content-Type: text/html; charset=UTF-8');
// Conexión a la base de datos
include_once __DIR__ . '/../../config/conexion.php';
?>
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" name="viewport" />
    <title>Contacto & Filosofía | Perfumería Garagon</title>
    <!-- Favicon del sistema -->
    <link rel="icon" type="image/png" sizes="192x192" href="<?= BASE_PATH ?>/assets/img/pwa-icon-192.png" />
    <link rel="shortcut icon" type="image/png" href="<?= BASE_PATH ?>/assets/img/pwa-icon-192.png" />
    <link rel="apple-touch-icon" sizes="180x180" href="<?= BASE_PATH ?>/assets/img/apple-touch-icon.png" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Noto+Serif:ital,wght@0,400;0,600;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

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
        /* REDES SOCIALES ISOMÉTRICAS 3D                             */
        /* ========================================================= */
        .social-iso-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 3.5rem 1rem;
            width: 100%;
            overflow: visible;
        }

        .social-iso-list {
            position: relative;
            display: flex;
            transform: rotate(-22deg) skew(22deg);
            transform-style: preserve-3d;
            gap: 1.75rem;
            margin: 0;
            padding: 0;
        }

        .social-iso-list li {
            position: relative;
            list-style: none;
            width: 58px;
            height: 58px;
            cursor: pointer;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }

        .social-iso-list li::before {
            content: '';
            position: absolute;
            bottom: -8px;
            left: -4px;
            width: 100%;
            height: 8px;
            background: #1c1c1c;
            transform: skewX(-41deg);
        }

        .social-iso-list li::after {
            content: '';
            position: absolute;
            top: 4px;
            left: -8px;
            width: 8px;
            height: 100%;
            background: #151515;
            transform: skewY(-49deg);
        }

        .social-iso-list li span {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex !important;
            background: #181818;
            border: 1px solid rgba(219, 174, 83, 0.2);
            justify-content: center;
            align-items: center;
            color: #dbae53;
            font-size: 24px;
            border-radius: 12px;
            transition: transform 0.4s cubic-bezier(0.2, 0.9, 0.3, 1), opacity 0.4s ease, background 0.3s ease;
        }

        /* Elevación de capas al pasar mouse o al dar toque */
        .social-iso-list li:hover span,
        .social-iso-list li.is-touched span {
            z-index: 50;
            transition: transform 0.25s cubic-bezier(0.2, 0.9, 0.3, 1), opacity 0.25s ease, background 0.25s ease;
            color: #ffffff;
            box-shadow: -1px 2px 12px rgba(0, 0, 0, 0.85);
        }

        .social-iso-list li:hover span:nth-child(5),
        .social-iso-list li.is-touched span:nth-child(5) { transform: translate(36px, -36px); opacity: 1; }

        .social-iso-list li:hover span:nth-child(4),
        .social-iso-list li.is-touched span:nth-child(4) { transform: translate(27px, -27px); opacity: 0.8; }

        .social-iso-list li:hover span:nth-child(3),
        .social-iso-list li.is-touched span:nth-child(3) { transform: translate(18px, -18px); opacity: 0.6; }

        .social-iso-list li:hover span:nth-child(2),
        .social-iso-list li.is-touched span:nth-child(2) { transform: translate(9px, -9px); opacity: 0.4; }

        .social-iso-list li:hover span:nth-child(1),
        .social-iso-list li.is-touched span:nth-child(1) { transform: translate(0, 0); opacity: 0.2; }

        .social-iso-list li.item-facebook:hover span,
        .social-iso-list li.item-facebook.is-touched span { background: #1877F2 !important; border-color: #1877F2; }

        .social-iso-list li.item-instagram:hover span,
        .social-iso-list li.item-instagram.is-touched span { background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%, #d6249f 60%, #285AEB 90%) !important; border-color: #d6249f; }

        .social-iso-list li.item-tiktok:hover span,
        .social-iso-list li.item-tiktok.is-touched span { background: #000000 !important; border-color: #00f2fe; text-shadow: -2px -2px 0 #00f2fe, 2px 2px 0 #fe0979; }

        .social-iso-list li.item-whatsapp:hover span,
        .social-iso-list li.item-whatsapp.is-touched span { background: #25D366 !important; border-color: #25D366; }

        .star-rating .star-btn {
            cursor: pointer;
            transition: color 0.2s ease, transform 0.2s ease;
        }
        .star-rating .star-btn:hover {
            transform: scale(1.2);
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

    <main class="pt-24 pb-32 px-5 sm:px-8 max-w-5xl mx-auto space-y-20">

        <!-- CABECERA HERO EDITORIAL -->
        <section class="text-center max-w-2xl mx-auto pt-6">
            <span class="text-[10px] uppercase tracking-[0.35em] text-gold-400 font-bold block mb-2">Filosofía &amp; Contacto</span>
            <h2 class="font-serif-title text-3xl sm:text-4xl md:text-5xl text-white font-normal italic leading-tight">
                El Sello de la Distinción
            </h2>
            <p class="text-stone-400 text-xs sm:text-sm mt-3 font-light leading-relaxed">
                Nuestra pasión es conectar a cada persona con la fragancia que defina su presencia. Conoce nuestra misión, visítanos y forma parte de nuestra comunidad exclusiva.
            </p>
            <div class="w-20 h-0.5 bg-gradient-to-r from-transparent via-gold-500/50 to-transparent mx-auto mt-6"></div>
        </section>

        <!-- ========================================================= -->
        <!-- 1 & 2: MISIÓN Y VISIÓN (TEXTOS CORREGIDOS Y PROFESIONALES) -->
        <!-- ========================================================= -->
        <section class="grid grid-cols-1 md:grid-cols-2 gap-6 sm:gap-8">
            <div class="relative p-7 sm:p-9 rounded-3xl bg-gradient-to-b from-[#141414] to-[#0c0c0c] border border-gold-500/25 shadow-xl hover:border-gold-500/50 transition-all group overflow-hidden">
                <div class="absolute -right-8 -top-8 w-28 h-28 bg-gold-500/5 rounded-full blur-2xl group-hover:bg-gold-500/10 transition-all"></div>
                <div class="w-12 h-12 rounded-2xl bg-black border border-gold-500/30 flex items-center justify-center text-gold-400 mb-5 shadow-inner">
                    <span class="material-symbols-outlined text-2xl">diamond</span>
                </div>
                <span class="text-[10px] uppercase tracking-[0.3em] text-gold-400 font-bold block mb-1">Nuestro Compromiso</span>
                <h3 class="font-serif-title text-xl sm:text-2xl text-white font-medium mb-3">Nuestra Misión</h3>
                <p class="text-stone-300 text-xs sm:text-sm font-light leading-relaxed">
                    Ofrecer una selecta colección de fragancias 100% originales de las casas más prestigiosas del mundo, tanto árabes como de diseñador. Nos dedicamos a brindar una asesoría cercana y transparente para ayudar a cada persona a encontrar su aroma ideal, aquel que proyecte su estilo y personalidad con total distinción.
                </p>
            </div>

            <div class="relative p-7 sm:p-9 rounded-3xl bg-gradient-to-b from-[#141414] to-[#0c0c0c] border border-gold-500/25 shadow-xl hover:border-gold-500/50 transition-all group overflow-hidden">
                <div class="absolute -right-8 -top-8 w-28 h-28 bg-gold-500/5 rounded-full blur-2xl group-hover:bg-gold-500/10 transition-all"></div>
                <div class="w-12 h-12 rounded-2xl bg-black border border-gold-500/30 flex items-center justify-center text-gold-400 mb-5 shadow-inner">
                    <span class="material-symbols-outlined text-2xl">auto_awesome</span>
                </div>
                <span class="text-[10px] uppercase tracking-[0.3em] text-gold-400 font-bold block mb-1">Nuestra Proyección</span>
                <h3 class="font-serif-title text-xl sm:text-2xl text-white font-medium mb-3">Nuestra Visión</h3>
                <p class="text-stone-300 text-xs sm:text-sm font-light leading-relaxed">
                    Consolidarnos como la tienda de referencia y máxima confianza en fragancias exclusivas en Nicaragua, distinguiéndonos por la originalidad garantizada de nuestros perfumes, la atención personalizada y una experiencia de compra confiable y accesible para todos nuestros clientes.
                </p>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- 3: NUESTRA UBICACIÓN (MAPA CLICKEABLE + HORARIOS VIVOS)   -->
        <!-- ========================================================= -->
        <section class="space-y-6">
            <div class="text-center max-w-lg mx-auto">
                <span class="text-[10px] uppercase tracking-[0.35em] text-gold-400 font-bold block mb-1">Punto de Encuentro</span>
                <h3 class="font-serif-title text-2xl sm:text-3xl text-white font-medium">Nuestra Ubicación</h3>
                <p class="text-stone-400 text-xs sm:text-sm mt-1 font-light">Toca el mapa para abrir la ruta directamente en Google Maps.</p>
            </div>

            <div class="relative rounded-3xl overflow-hidden border border-gold-500/30 shadow-2xl bg-black">
                
                <div class="relative h-80 sm:h-96 w-full group cursor-pointer">
                    <iframe 
                        title="Ubicación Real Perfumería Garagon"
                        class="w-full h-full border-0 grayscale invert contrast-125 opacity-90 pointer-events-none"
                        src="https://maps.google.com/maps?q=12.136444,-86.240139&z=17&output=embed" 
                        loading="lazy">
                    </iframe>
                    
                    <a href="https://www.google.com/maps/dir/?api=1&destination=12.136444,-86.240139" target="_blank" rel="noopener noreferrer" class="absolute inset-0 z-10 flex items-center justify-center bg-black/10 group-hover:bg-black/30 transition-colors">
                        <span class="opacity-0 group-hover:opacity-100 transition-opacity bg-black/85 text-gold-300 border border-gold-500/40 text-xs uppercase tracking-widest font-bold px-4 py-2 rounded-full shadow-2xl">
                            Abrir en Google Maps
                        </span>
                    </a>
                    
                    <div class="absolute inset-0 pointer-events-none bg-gradient-to-t from-[#080808] via-transparent to-transparent"></div>
                </div>

                <div class="p-6 sm:p-8 bg-[#111111]/95 backdrop-blur-md border-t border-gold-500/20 grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
                    
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="material-symbols-outlined text-gold-400 text-xl">location_on</span>
                            <h4 class="text-xs font-serif-title uppercase font-bold text-white tracking-wider">Dirección</h4>
                        </div>
                        <p class="text-stone-300 text-xs mt-1 leading-relaxed">
                            Managua, Nicaragua.<br>
                            <span class="text-stone-400 text-[11px]">12°08'11.2"N 86°14'24.5"W · Fácil acceso para entregas y visitas.</span>
                        </p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="https://www.google.com/maps/dir/?api=1&destination=12.136444,-86.240139" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-gold-500 to-gold-400 text-black font-brand font-bold text-xs uppercase tracking-widest hover:brightness-110 active:scale-95 transition-all shadow-md">
                                <span class="material-symbols-outlined text-sm">near_me</span>
                                <span>Google Maps</span>
                            </a>
                            <a href="https://waze.com/ul?ll=12.136444,-86.240139&navigate=yes" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#33ccff] text-black font-brand font-bold text-xs uppercase tracking-widest hover:brightness-110 active:scale-95 transition-all shadow-md">
                                <span class="material-symbols-outlined text-sm">directions_car</span>
                                <span>Waze</span>
                            </a>
                        </div>
                    </div>

                    <div class="md:col-span-2 md:border-l md:border-stone-800/80 md:pl-8">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="material-symbols-outlined text-gold-400 text-xl">schedule</span>
                            <h4 class="text-xs font-serif-title uppercase font-bold text-white tracking-wider">Horario de Atención (Abierto Siempre)</h4>
                        </div>
                        
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs" id="grid-horarios">
                            <div class="dia-horario p-2.5 rounded-xl bg-stone-900/60 border border-stone-800" data-dia="1">
                                <span class="nombre-dia text-stone-400 block text-[10px] uppercase tracking-wider font-semibold">Lunes</span>
                                <span class="text-white font-medium mt-0.5 block text-[11px]">8:00 AM - 7:00 PM</span>
                            </div>
                            <div class="dia-horario p-2.5 rounded-xl bg-stone-900/60 border border-stone-800" data-dia="2">
                                <span class="nombre-dia text-stone-400 block text-[10px] uppercase tracking-wider font-semibold">Martes</span>
                                <span class="text-white font-medium mt-0.5 block text-[11px]">8:00 AM - 7:00 PM</span>
                            </div>
                            <div class="dia-horario p-2.5 rounded-xl bg-stone-900/60 border border-stone-800" data-dia="3">
                                <span class="nombre-dia text-stone-400 block text-[10px] uppercase tracking-wider font-semibold">Miércoles</span>
                                <span class="text-white font-medium mt-0.5 block text-[11px]">8:00 AM - 7:00 PM</span>
                            </div>
                            <div class="dia-horario p-2.5 rounded-xl bg-stone-900/60 border border-stone-800" data-dia="4">
                                <span class="nombre-dia text-stone-400 block text-[10px] uppercase tracking-wider font-semibold">Jueves</span>
                                <span class="text-white font-medium mt-0.5 block text-[11px]">8:00 AM - 7:00 PM</span>
                            </div>
                            <div class="dia-horario p-2.5 rounded-xl bg-stone-900/60 border border-stone-800" data-dia="5">
                                <span class="nombre-dia text-stone-400 block text-[10px] uppercase tracking-wider font-semibold">Viernes</span>
                                <span class="text-white font-medium mt-0.5 block text-[11px]">8:00 AM - 7:00 PM</span>
                            </div>
                            <div class="dia-horario p-2.5 rounded-xl bg-stone-900/60 border border-stone-800" data-dia="6">
                                <span class="nombre-dia text-stone-400 block text-[10px] uppercase tracking-wider font-semibold">Sábado</span>
                                <span class="text-white font-medium mt-0.5 block text-[11px]">8:00 AM - 7:00 PM</span>
                            </div>
                            <div class="dia-horario p-2.5 rounded-xl bg-stone-900/60 border border-stone-800 sm:col-span-2" data-dia="0">
                                <span class="nombre-dia text-stone-400 block text-[10px] uppercase tracking-wider font-semibold">Domingo</span>
                                <span class="text-white font-medium mt-0.5 block text-[11px]">8:00 AM - 7:00 PM</span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- 4: REDES SOCIALES ISOMÉTRICAS 3D (1 TOQUE FLUIDO EN MÓVIL) -->
        <!-- ========================================================= -->
        <section class="space-y-4 text-center">
            <span class="text-[10px] uppercase tracking-[0.35em] text-gold-400 font-bold block">Comunidad Oficial</span>
            <h3 class="font-serif-title text-2xl sm:text-3xl text-white font-medium">Síguenos &amp; Conecta</h3>
            <p class="text-stone-400 text-xs sm:text-sm max-w-md mx-auto font-light">
                Toca cualquiera de nuestras redes para visitarnos o escribirnos directamente a WhatsApp.
            </p>

            <div class="social-iso-wrapper">
                <ul class="social-iso-list" id="lista-redes-iso">
                    <!-- Facebook -->
                    <li class="item-facebook" onclick="navegarRedSocial('https://www.facebook.com/share/19W42yGAeV/', this)">
                        <span></span>
                        <span></span>
                        <span></span>
                        <span></span>
                        <span class="fa-brands fa-facebook-f"></span>
                    </li>

                    <!-- Instagram -->
                    <li class="item-instagram" onclick="navegarRedSocial('https://www.instagram.com/perfumeriagaragon?stkn=MWNyeG44aXNweXFuMw==', this)">
                        <span></span>
                        <span></span>
                        <span></span>
                        <span></span>
                        <span class="fa-brands fa-instagram"></span>
                    </li>

                    <!-- TikTok -->
                    <li class="item-tiktok" onclick="navegarRedSocial('https://www.tiktok.com/@perfumeria_garagon?_r=1&_t=ZS-99iABLA2iVo', this)">
                        <span></span>
                        <span></span>
                        <span></span>
                        <span></span>
                        <span class="fa-brands fa-tiktok"></span>
                    </li>

                    <!-- WhatsApp Oficial: 78978297 -->
                    <li class="item-whatsapp" onclick="navegarRedSocial('https://wa.me/50578978297?text=Hola%20Perfumer%C3%ADa%20Garagon,%20deseo%20m%C3%A1s%20informaci%C3%B3n', this)">
                        <span></span>
                        <span></span>
                        <span></span>
                        <span></span>
                        <span class="fa-brands fa-whatsapp"></span>
                    </li>
                </ul>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- 5: EXPERIENCIAS & RESEÑAS DE CLIENTES                     -->
        <!-- ========================================================= -->
        <section class="space-y-8 pt-4">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between border-b border-stone-800/80 pb-4 gap-4">
                <div>
                    <span class="text-[10px] uppercase tracking-[0.35em] text-gold-400 font-bold block mb-1">Opiniones del Negocio</span>
                    <h3 class="font-serif-title text-2xl sm:text-3xl text-white font-medium">Experiencia Garagon</h3>
                    <p class="text-stone-400 text-xs sm:text-sm font-light mt-0.5">Testimonios de quienes compran en nuestra tienda.</p>
                </div>
                <button onclick="abrirModalResena()" type="button" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full border border-gold-400 text-gold-300 hover:bg-gold-500 hover:text-black font-brand font-bold text-xs uppercase tracking-widest transition-all shadow-md active:scale-95">
                    <span class="material-symbols-outlined text-base">rate_review</span>
                    <span>Dejar mi Reseña</span>
                </button>
            </div>

            <div id="contenedor-resenas" class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div class="p-6 rounded-2xl bg-[#121212] border border-stone-800/90 shadow-lg flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-1 text-gold-400 text-sm mb-3">
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                        </div>
                        <p class="font-serif-title italic text-xs sm:text-sm text-stone-200 leading-relaxed">
                            "Compré el Khamrah de Lattafa y la duración es de otro planeta, me duró más de 12 horas en piel. Llegó sellado y con empaque de lujo."
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-stone-800/80 flex items-center justify-between">
                        <span class="text-xs font-medium text-white">Carlos Mendoza</span>
                        <span class="text-[9px] uppercase tracking-wider text-stone-500">Cliente Verificado</span>
                    </div>
                </div>

                <div class="p-6 rounded-2xl bg-[#121212] border border-stone-800/90 shadow-lg flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-1 text-gold-400 text-sm mb-3">
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                        </div>
                        <p class="font-serif-title italic text-xs sm:text-sm text-stone-200 leading-relaxed">
                            "La atención por WhatsApp es rápida y amable. Me asesoraron sobre notas ambaradas y quedé completamente satisfecha con mi compra."
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-stone-800/80 flex items-center justify-between">
                        <span class="text-xs font-medium text-white">Sofía Morales V.</span>
                        <span class="text-[9px] uppercase tracking-wider text-stone-500">Cliente Verificado</span>
                    </div>
                </div>

                <div class="p-6 rounded-2xl bg-[#121212] border border-stone-800/90 shadow-lg flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-1 text-gold-400 text-sm mb-3">
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                            <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                        </div>
                        <p class="font-serif-title italic text-xs sm:text-sm text-stone-200 leading-relaxed">
                            "Originalidad 100% garantizada. Se nota la diferencia de comprar en una tienda seria y con garantía. Totalmente recomendado."
                        </p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-stone-800/80 flex items-center justify-between">
                        <span class="text-xs font-medium text-white">Dr. Javier Silva</span>
                        <span class="text-[9px] uppercase tracking-wider text-stone-500">Cliente Verificado</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- 6: PREGUNTAS FRECUENTES (FAQ GARAGON)                     -->
        <!-- ========================================================= -->
        <section class="space-y-4 max-w-3xl mx-auto pt-4">
            <div class="text-center mb-6">
                <span class="text-[10px] uppercase tracking-[0.35em] text-gold-400 font-bold block mb-1">Dudas Comunes</span>
                <h3 class="font-serif-title text-2xl sm:text-3xl text-white font-medium">Preguntas &amp; Respuestas</h3>
            </div>

            <div class="space-y-3">
                <details class="group bg-[#111111] border border-stone-800 rounded-2xl p-4 transition-colors hover:border-gold-500/30">
                    <summary class="font-serif-title text-sm sm:text-base text-white cursor-pointer list-none flex items-center justify-between font-medium">
                        <span>¿Todas las fragancias son 100% originales?</span>
                        <span class="material-symbols-outlined text-gold-400 group-open:rotate-180 transition-transform">expand_more</span>
                    </summary>
                    <p class="text-xs text-stone-400 mt-3 font-light leading-relaxed">
                        Sí. En Perfumería Garagon únicamente comercializamos fragancias originales en sus empaques y sellos de fábrica de distribuidores autorizados.
                    </p>
                </details>

                <details class="group bg-[#111111] border border-stone-800 rounded-2xl p-4 transition-colors hover:border-gold-500/30">
                    <summary class="font-serif-title text-sm sm:text-base text-white cursor-pointer list-none flex items-center justify-between font-medium">
                        <span>¿Realizan entregas y envíos nacionales?</span>
                        <span class="material-symbols-outlined text-gold-400 group-open:rotate-180 transition-transform">expand_more</span>
                    </summary>
                    <p class="text-xs text-stone-400 mt-3 font-light leading-relaxed">
                        Sí, coordinamos entregas inmediatas en Managua y envíos seguros a todos los departamentos de Nicaragua mediante agencias de transporte con número de seguimiento.
                    </p>
                </details>

                <details class="group bg-[#111111] border border-stone-800 rounded-2xl p-4 transition-colors hover:border-gold-500/30">
                    <summary class="font-serif-title text-sm sm:text-base text-white cursor-pointer list-none flex items-center justify-between font-medium">
                        <span>¿Cómo puedo consultar la disponibilidad de un perfume?</span>
                        <span class="material-symbols-outlined text-gold-400 group-open:rotate-180 transition-transform">expand_more</span>
                    </summary>
                    <p class="text-xs text-stone-400 mt-3 font-light leading-relaxed">
                        Puedes añadir los perfumes desde el catálogo y tocar "Consultar Disponibilidad", o escribirnos directamente a nuestro WhatsApp (+505 7897-8297) para confirmación inmediata.
                    </p>
                </details>
            </div>
        </section>

    </main>

    <!-- ========================================================= -->
    <!-- MODAL PARA DEJAR RESEÑA (LIMPIEZA AUTOMÁTICA)             -->
    <!-- ========================================================= -->
    <div id="modal-resena" class="fixed inset-0 z-[110] hidden items-center justify-center p-4 transition-all duration-300">
        <div id="modal-resena-overlay" class="absolute inset-0 bg-black/80 backdrop-blur-md"></div>

        <div class="relative w-full max-w-lg bg-[#121212] border border-gold-500/40 rounded-3xl p-6 sm:p-8 shadow-2xl z-10 text-left">
            <button onclick="cerrarModalResena()" type="button" class="absolute top-5 right-5 w-8 h-8 rounded-full bg-stone-900 border border-stone-700 flex items-center justify-center text-stone-400 hover:text-white hover:border-gold-400 transition-colors">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>

            <span class="text-[10px] uppercase tracking-[0.3em] text-gold-400 font-bold block mb-1">Tu Experiencia</span>
            <h3 class="font-serif-title text-2xl text-white font-medium mb-1">Deja tu Reseña</h3>
            <p class="text-stone-400 text-xs font-light mb-5">Comparte tu opinión sobre la fragancia adquirida o la atención recibida.</p>

            <form id="form-resena" onsubmit="enviarResena(event)" class="space-y-4">
                <div>
                    <label class="text-[10px] uppercase tracking-wider text-stone-400 block mb-1 font-semibold">Calificación</label>
                    <div class="flex items-center gap-2 star-rating text-gold-400 text-2xl" id="estrellas-rating">
                        <span class="star-btn material-symbols-outlined" data-val="1" style="font-variation-settings: 'FILL' 1;">star</span>
                        <span class="star-btn material-symbols-outlined" data-val="2" style="font-variation-settings: 'FILL' 1;">star</span>
                        <span class="star-btn material-symbols-outlined" data-val="3" style="font-variation-settings: 'FILL' 1;">star</span>
                        <span class="star-btn material-symbols-outlined" data-val="4" style="font-variation-settings: 'FILL' 1;">star</span>
                        <span class="star-btn material-symbols-outlined" data-val="5" style="font-variation-settings: 'FILL' 1;">star</span>
                    </div>
                </div>

                <div>
                    <label class="text-[10px] uppercase tracking-wider text-stone-400 block mb-1 font-semibold">Nombre Completo</label>
                    <input type="text" id="resena-nombre" required class="w-full bg-stone-950 border border-stone-800 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-1 focus:ring-gold-400 outline-none" placeholder="Tu nombre">
                </div>

                <div>
                    <label class="text-[10px] uppercase tracking-wider text-stone-400 block mb-1 font-semibold">Perfume Adquirido (Opcional)</label>
                    <input type="text" id="resena-perfume" class="w-full bg-stone-950 border border-stone-800 rounded-xl px-4 py-2.5 text-xs text-white focus:ring-1 focus:ring-gold-400 outline-none" placeholder="Ej: Lattafa Khamrah o Dior Sauvage">
                </div>

                <div>
                    <label class="text-[10px] uppercase tracking-wider text-stone-400 block mb-1 font-semibold">Tu Reseña</label>
                    <textarea id="resena-comentario" required rows="3" class="w-full bg-stone-950 border border-stone-800 rounded-xl p-3 text-xs text-white focus:ring-1 focus:ring-gold-400 outline-none resize-none" placeholder="Escribe aquí tu experiencia con el aroma, fijación o entrega..."></textarea>
                </div>

                <button type="submit" class="w-full py-3.5 bg-gradient-to-r from-gold-500 via-gold-400 to-gold-500 text-black font-brand font-bold text-xs uppercase tracking-widest rounded-xl shadow-lg shadow-gold-500/20 hover:brightness-110 active:scale-95 transition-all">
                    Publicar Reseña
                </button>
            </form>
        </div>
    </div>

    <!-- Drawer de Carrito Garagon -->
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
        <a class="flex flex-col items-center justify-center text-stone-500 hover:text-gold-300 transition-colors" href="catalogo">
            <span class="material-symbols-outlined">auto_stories</span>
            <span class="font-serif-title text-[10px] uppercase tracking-tighter font-medium mt-1">Catálogo</span>
        </a>
        <a class="flex flex-col items-center justify-center text-gold-400 scale-105 transition-transform" href="contacto">
            <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">contact_support</span>
            <span class="font-serif-title text-[10px] uppercase tracking-tighter font-medium mt-1">Contacto</span>
        </a>
    </nav>

    <!-- CONTROLADORES JAVASCRIPT -->
    <script>
        // 1. HORARIOS EN TIEMPO REAL
        document.addEventListener('DOMContentLoaded', () => {
            const hoy = new Date().getDay(); // 0 = Domingo, 1 = Lunes, ..., 6 = Sábado
            const tarjetasDias = document.querySelectorAll('.dia-horario');

            tarjetasDias.forEach(card => {
                const diaCard = parseInt(card.getAttribute('data-dia'), 10);
                const spanNombre = card.querySelector('.nombre-dia');

                if (diaCard === hoy) {
                    card.classList.remove('bg-stone-900/60', 'border-stone-800');
                    card.classList.add('bg-stone-950', 'border-gold-500/80', 'shadow-lg', 'shadow-gold-500/10');
                    spanNombre.classList.remove('text-stone-400');
                    spanNombre.classList.add('text-gold-400', 'font-bold');
                    spanNombre.innerText = spanNombre.innerText + ' (Abierto hoy)';
                } else {
                    card.classList.remove('bg-stone-950', 'border-gold-500/80', 'shadow-lg', 'shadow-gold-500/10');
                    card.classList.add('bg-stone-900/60', 'border-stone-800');
                    spanNombre.classList.remove('text-gold-400', 'font-bold');
                    spanNombre.classList.add('text-stone-400');
                }
            });
        });

        // 2. REDES SOCIALES (1 TOQUE CON RETARDO CINEMÁTICO EN MÓVIL)
        function navegarRedSocial(url, elemento) {
            const esTouch = window.matchMedia('(hover: none)').matches || ('ontouchstart' in window);

            if (esTouch) {
                // Activar animación 3D y color
                elemento.classList.add('is-touched');

                // 280ms para ver la animación antes de abrir
                setTimeout(() => {
                    window.open(url, '_blank');
                    elemento.classList.remove('is-touched');
                }, 280);
            } else {
                // En PC el hover ya hizo la animación, abre de inmediato
                window.open(url, '_blank');
            }
        }

        // 3. GESTIÓN Y LIMPIEZA DE RESEÑAS CON FILTRO ANTI-OFENSAS
        const modalResena = document.getElementById('modal-resena');
        const modalResenaOverlay = document.getElementById('modal-resena-overlay');
        let calificacionSeleccionada = 5;

        const palabrasProhibidas = [
            'mierda', 'estafa', 'ladron', 'ladrones', 'puta', 'puto', 'pendejo', 'pendejos',
            'estafadores', 'hijo de puta', 'malparido', 'cerote', 'imbecil', 'basura'
        ];

        function resetearFormularioResena() {
            document.getElementById('form-resena').reset();
            calificacionSeleccionada = 5;
            const estrellas = document.querySelectorAll('#estrellas-rating .star-btn');
            estrellas.forEach(s => {
                s.style.fontVariationSettings = "'FILL' 1";
            });
        }

        function abrirModalResena() {
            resetearFormularioResena();
            modalResena.classList.remove('hidden');
            modalResena.classList.add('flex');
        }

        function cerrarModalResena() {
            resetearFormularioResena();
            modalResena.classList.add('hidden');
            modalResena.classList.remove('flex');
        }

        modalResenaOverlay.addEventListener('click', cerrarModalResena);

        const estrellas = document.querySelectorAll('#estrellas-rating .star-btn');
        estrellas.forEach(star => {
            star.addEventListener('click', function() {
                calificacionSeleccionada = parseInt(this.getAttribute('data-val'), 10);
                estrellas.forEach(s => {
                    const val = parseInt(s.getAttribute('data-val'), 10);
                    s.style.fontVariationSettings = (val <= calificacionSeleccionada) ? "'FILL' 1" : "'FILL' 0";
                });
            });
        });

        function enviarResena(e) {
            e.preventDefault();
            const nombre = document.getElementById('resena-nombre').value.trim();
            const perfume = document.getElementById('resena-perfume').value.trim();
            const comentario = document.getElementById('resena-comentario').value.trim();

            if (!nombre || !comentario) return;

            const textoCompleto = (nombre + " " + comentario + " " + perfume).toLowerCase();
            const contieneOfensa = palabrasProhibidas.some(palabra => textoCompleto.includes(palabra));

            if (contieneOfensa) {
                Swal.fire({
                    title: '<span style="font-family: \'Cinzel\', serif; color: #f87171; font-size: 1.1rem; letter-spacing: 0.1em;">MENSAJE NO PERMITIDO</span>',
                    html: '<p style="color: #a8a29e; font-size: 0.85rem; margin-top: 0.5rem;">Tu comentario contiene términos inapropiados o no conformes con nuestra política de respeto mutuo.</p>',
                    icon: 'warning',
                    iconColor: '#f87171',
                    background: '#141414',
                    color: '#f5f5f4',
                    confirmButtonColor: '#262626',
                    confirmButtonText: 'Corregir',
                    customClass: { popup: 'rounded-2xl border border-red-500/30 shadow-2xl' }
                });
                return;
            }

            const contenedor = document.getElementById('contenedor-resenas');
            const nuevaCard = document.createElement('div');
            nuevaCard.className = 'p-6 rounded-2xl bg-[#121212] border border-gold-500/40 shadow-xl flex flex-col justify-between';
            
            let estrellasHtml = '';
            for (let i = 1; i <= 5; i++) {
                estrellasHtml += `<span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' ${i <= calificacionSeleccionada ? 1 : 0};">star</span>`;
            }

            nuevaCard.innerHTML = `
                <div>
                    <div class="flex items-center gap-1 text-gold-400 text-sm mb-3">
                        ${estrellasHtml}
                    </div>
                    <p class="font-serif-title italic text-xs sm:text-sm text-stone-200 leading-relaxed">
                        "${comentario}"
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-stone-800/80 flex items-center justify-between">
                    <span class="text-xs font-medium text-white">${nombre}</span>
                    <span class="text-[9px] uppercase tracking-wider text-gold-400 font-bold">Reseña Reciente</span>
                </div>
            `;

            contenedor.prepend(nuevaCard);
            cerrarModalResena();

            Swal.fire({
                title: '<span style="font-family: \'Cinzel\', serif; color: #dbae53; font-size: 1.1rem; letter-spacing: 0.1em;">¡GRACIAS POR TU RESEÑA!</span>',
                html: '<p style="color: #a8a29e; font-size: 0.85rem; margin-top: 0.5rem;">Tu testimonio se ha publicado exitosamente.</p>',
                icon: 'success',
                iconColor: '#dbae53',
                background: '#141414',
                color: '#f5f5f4',
                confirmButtonColor: '#c5922e',
                confirmButtonText: 'Entendido',
                customClass: { popup: 'rounded-2xl border border-gold-500/30 shadow-2xl' }
            });
        }

        // 4. BOLSA DE SELECCIÓN SINCRONIZADA
        const TELEFONO_WHATSAPP_GARAGON = "50578978297";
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
            setTimeout(() => {
                drawer.classList.add('invisible');
            }, 300);
        }

        btnAbrir.addEventListener('click', abrirDrawer);
        btnCerrar.addEventListener('click', cerrarDrawer);
        overlay.addEventListener('click', cerrarDrawer);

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
                            <img src="${item.imagen}" alt="${item.nombre}" loading="lazy" decoding="async" class="w-12 h-12 object-contain rounded-xl bg-stone-900/80 p-1 border border-stone-800 flex-shrink-0">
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

            const url = `https://wa.me/${TELEFONO_WHATSAPP_GARAGON}?text=${encodeURIComponent(mensaje)}`;
            window.open(url, '_blank');
        });

        document.addEventListener('DOMContentLoaded', () => {
            renderizarCarrito();
        });
    </script>
</body>

</html>