<?php
session_start();

// EVITAR CACHE OBSOLETA
header("Cache-Control: no-cache, must-revalidate");
header("Pragma: no-cache");

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
    || (($_SERVER['SERVER_PORT'] ?? '') == 443);
$pwaOrigin = ($isHttps ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$pwaBase = preg_replace('#/views/admin$#', '', rtrim($scriptDir, '/'));
if ($pwaBase === '/') $pwaBase = '';
$pwaFullBase = $pwaOrigin . $pwaBase;
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>SIGOP – Perfumería Garagon | Recuperar Contraseña</title>

    <!-- PWA & Favicon -->
    <link rel="manifest" href="<?= $pwaFullBase ?>/manifest.json" crossorigin="use-credentials" data-sw="<?= $pwaFullBase ?>/sw.js">
    <meta name="theme-color" content="#4c0519">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Garagon SIGOP">
    <link rel="apple-touch-icon" href="<?= $pwaFullBase ?>/assets/img/pwa-icon-192.png">
    <link rel="icon" type="image/png" href="<?= $pwaFullBase ?>/assets/img/pwa-icon-192.png">
    <script>
        window.PWA_BASE_PATH = <?= json_encode($pwaBase) ?>;
        window.__pwaDeferredPrompt = null;
        window.__pwaPromptListenerBound = true;
        window.addEventListener('beforeinstallprompt', function (e) {
            e.preventDefault();
            window.__pwaDeferredPrompt = e;
            if (typeof window.__onPwaPromptReady === 'function') window.__onPwaPromptReady();
        });
        if ('serviceWorker' in navigator) {
            window.__pwaSwRegistered = true;
            navigator.serviceWorker.register('<?= $pwaFullBase ?>/sw.js', { scope: '<?= $pwaFullBase ?>/' }).catch(function () {});
        }
    </script>

    <!-- Fonts: Inter & Playfair Display -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">

    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Tailwind CSS CDN con Plugins -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>

    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        serif: ['Playfair Display', 'serif'],
                    },
                    colors: {
                        rosebase: {
                            50: '#fff1f2',
                            100: '#ffe4e6',
                            200: '#fecdd3',
                            300: '#fda4af',
                            400: '#fb7185',
                            500: '#f43f5e',
                            600: '#e11d48',
                            700: '#be123c',
                            800: '#9f1239',
                            900: '#4c0519',
                        },
                        noir: {
                            DEFAULT: '#181114',
                            surface: '#22181c',
                            muted: '#524349',
                        }
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-gradient-to-br from-rose-50 via-pink-50 to-rose-100 text-noir font-sans antialiased min-h-screen flex flex-col justify-between selection:bg-rosebase-300 selection:text-rosebase-900">

    <!-- CONTENEDOR PRINCIPAL PANTALLA COMPLETA -->
    <main class="w-full flex-1 flex items-center justify-center p-4 sm:p-6 lg:p-8">
        
        <div class="w-full max-w-md lg:max-w-5xl bg-white rounded-3xl shadow-2xl shadow-rose-900/10 border border-rose-200/80 overflow-hidden grid grid-cols-1 lg:grid-cols-12 lg:min-h-[600px]">

            <!-- SECCIÓN IZQUIERDA: BRANDING CORPORATIVO & COMPOSICIÓN DE PERFUMERÍA (Solo Escritorio) -->
            <div class="hidden lg:flex lg:col-span-5 bg-gradient-to-br from-rose-950 via-noir to-rose-900 text-white p-8 sm:p-10 flex-col justify-between relative overflow-hidden">
                
                <!-- DESTELLOS Y PATRÓN DE ICONOS DE PERFUMERÍA FLOTANTES -->
                <div class="absolute -top-20 -left-20 w-64 h-64 bg-rose-600/30 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-20 -right-20 w-64 h-64 bg-pink-500/20 rounded-full blur-3xl pointer-events-none"></div>
                
                <i class="ph-duotone ph-drop absolute top-12 right-8 text-white/5 text-7xl pointer-events-none"></i>
                <i class="ph-duotone ph-flower-tulip absolute bottom-24 right-10 text-white/5 text-8xl pointer-events-none"></i>
                <i class="ph-duotone ph-sparkle absolute top-1/2 left-4 text-white/10 text-5xl pointer-events-none"></i>
                <i class="ph-duotone ph-crown absolute bottom-12 left-10 text-white/5 text-6xl pointer-events-none"></i>

                <!-- Header de Marca (Logo Prominente) -->
                <div class="relative z-10 space-y-4">
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-2xl bg-white/10 backdrop-blur-md border border-amber-300/30 p-1.5 flex items-center justify-center shrink-0 shadow-lg shadow-rose-950/50">
                            <img src="../../assets/img/logo_GG_transparente.png" alt="Perfumería Garagon" class="w-full h-full object-contain filter drop-shadow">
                        </div>
                        <div>
                            <span class="font-serif text-2xl sm:text-3xl font-extrabold tracking-tight block leading-none text-white">
                                Perfumería <span class="text-rose-400">Garagon</span>
                            </span>
                            <span class="text-xs tracking-widest uppercase font-bold text-rose-300/90 block mt-1.5">&bull; SIGOP</span>
                        </div>
                    </div>
                </div>

                <!-- Mensaje Institucional Central -->
                <div class="relative z-10 my-8 space-y-5">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-rose-500/20 border border-rose-400/30 text-rose-300 text-xs font-bold tracking-wider uppercase backdrop-blur-xs">
                        <i class="ph-bold ph-lock-key-open text-rose-400 text-sm"></i>
                        <span>Recuperación de Acceso</span>
                    </div>

                    <h1 class="font-serif text-3xl sm:text-4xl font-bold leading-tight">
                        Restablezca su <span class="italic text-rose-300 font-normal">Contraseña</span>
                    </h1>

                    <p class="text-white/75 text-xs sm:text-sm leading-relaxed font-normal">
                        La seguridad de los datos de inventario y caja es nuestra prioridad. Siga los pasos para recuperar el acceso administrativo de manera segura.
                    </p>

                    <div class="pt-2 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center text-rose-300 text-lg shadow-xs">
                            <i class="ph-bold ph-shield-check"></i>
                        </div>
                        <div class="w-9 h-9 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center text-rose-300 text-lg shadow-xs">
                            <i class="ph-bold ph-envelope-simple"></i>
                        </div>
                        <div class="w-9 h-9 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center text-rose-300 text-lg shadow-xs">
                            <i class="ph-bold ph-key"></i>
                        </div>
                    </div>
                </div>

                <!-- Footer Izquierdo -->
                <div class="relative z-10 pt-4 border-t border-white/10 flex items-center justify-between text-xs text-white/60 font-medium">
                    <span>SIGOP v2.4</span>
                </div>
            </div>

            <!-- SECCIÓN DERECHA: FORMULARIO DE RECUPERACIÓN -->
            <div class="lg:col-span-7 p-6 sm:p-10 lg:p-12 flex flex-col justify-center bg-white">
                
                <div class="max-w-md w-full mx-auto space-y-6">
                    
                    <!-- Encabezado del Formulario -->
                    <div class="text-center lg:text-left">
                        <!-- Logo compacto centrado solo para móvil -->
                        <div class="flex flex-col items-center justify-center mb-4 lg:hidden">
                            <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-rose-950 via-noir to-rose-900 border border-amber-300/40 p-2 flex items-center justify-center shadow-lg shadow-rose-950/20 mb-2.5">
                                <img src="../../assets/img/logo_GG_transparente.png" alt="Perfumería Garagon" class="w-full h-full object-contain drop-shadow-[0_2px_6px_rgba(251,191,36,0.35)]">
                            </div>
                            <span class="font-serif text-lg font-bold tracking-tight text-noir leading-none">
                                Perfumería <span class="text-rose-600">Garagon</span>
                            </span>
                        </div>
                        <h2 class="font-serif text-2xl sm:text-3xl font-bold text-noir">Recuperar Acceso</h2>
                        <p class="text-xs sm:text-sm text-rose-700 font-medium mt-1">
                            Ingrese su correo asociado para enviar las instrucciones de restablecimiento.
                        </p>
                    </div>

                    <!-- Formulario -->
                    <form action="../../controllers/recuperar_procesar.php" method="POST" class="space-y-4">
                        
                        <!-- Correo Electrónico -->
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-noir/80 uppercase tracking-wider block ml-0.5" for="email">
                                Correo Electrónico Registrado
                            </label>
                            <div class="relative group">
                                <input class="w-full h-12 px-4 pl-11 rounded-xl border border-rose-200 bg-rose-50/20 text-xs font-medium text-noir placeholder:text-noir/30 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-rose-600/20 focus:border-rose-600 focus:bg-white shadow-xs" 
                                       id="email" name="email" placeholder="usuario@garagon.com" required type="email" />
                                <i class="ph-bold ph-envelope-simple absolute left-3.5 top-1/2 -translate-y-1/2 text-rose-400 group-focus-within:text-rose-600 transition-colors text-lg"></i>
                            </div>
                        </div>

                        <!-- Botón Enviar -->
                        <button class="w-full h-12 mt-2 bg-gradient-to-r from-rose-600 via-pink-600 to-rose-600 hover:from-rose-700 hover:to-rose-700 active:scale-[0.99] text-white text-xs font-bold tracking-wider uppercase rounded-xl shadow-md shadow-rose-600/25 transition-all duration-200 flex items-center justify-center gap-2 group cursor-pointer" type="submit">
                            <span>Enviar Enlace de Recuperación</span>
                            <i class="ph-bold ph-paper-plane-tilt text-sm transition-transform duration-200 group-hover:translate-x-1"></i>
                        </button>
                    </form>

                    <!-- Acciones Secundarias (Volver al Login) -->
                    <div class="space-y-3 pt-2">
                        <a href="login.php" class="w-full h-11 border border-rose-200 hover:bg-rose-50/50 text-rose-700 text-xs font-bold tracking-wider uppercase rounded-xl transition-all duration-200 flex items-center justify-center gap-2">
                            <i class="ph-bold ph-arrow-left text-sm"></i>
                            <span>Volver al Inicio de Sesión</span>
                        </a>
                    </div>

                    <!-- Pie Informativo -->
                    <div class="pt-4 border-t border-rose-100 flex flex-col sm:flex-row items-center justify-between gap-1 text-xs text-noir/50 text-center sm:text-left">
                        <span class="font-medium">Perfumería Garagon © <?= date('Y'); ?></span>
                        <span class="font-medium">Todos los derechos reservados.</span>
                    </div>

                </div>

            </div>

        </div>

    </main>

    <script src="<?= $pwaFullBase ?>/assets/js/pwa.js?v=5"></script>
</body>

</html>