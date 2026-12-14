<?php
session_start();

// SI YA INICIÓ SESIÓN
if (isset($_SESSION['id_usuario'])) {
    header("Location: dashboard.php");
    exit();
}

// EVITAR CACHE OBSOLETA
header("Cache-Control: no-cache, must-revalidate");
header("Pragma: no-cache");

$bloqueado = "false";

if (isset($_SESSION['bloqueado'])) {
    $bloqueado = "true";
    unset($_SESSION['bloqueado']);
}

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
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, viewport-fit=cover" name="viewport" />
    <title>SIGOP – Perfumería Garagon | Acceso</title>

    <!-- PWA & Favicon (Android, Escritorio e iOS/iPhone) -->
    <link rel="manifest" href="<?= $pwaFullBase ?>/manifest.json" data-sw="<?= $pwaFullBase ?>/sw.js">
    <meta name="theme-color" content="#4c0519">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Garagon SIGOP">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= $pwaFullBase ?>/assets/img/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= $pwaFullBase ?>/assets/img/pwa-icon-192.png">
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

    <!-- Fonts: Inter, Playfair Display & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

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
                        sans: ['Inter', 'Plus Jakarta Sans', 'sans-serif'],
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

<body
    data-error="<?php if (isset($_SESSION['error'])) {
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                } ?>"
    data-success="<?php if (isset($_SESSION['success'])) {
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                    } ?>"
    data-bloqueado="<?= $bloqueado ?>"
    class="bg-gradient-to-br from-rose-50 via-pink-50 to-rose-100 text-noir font-sans antialiased min-h-screen flex flex-col justify-between selection:bg-rosebase-300 selection:text-rosebase-900">

    <!-- CONTENEDOR PRINCIPAL PANTALLA COMPLETA -->
    <main class="w-full flex-1 flex items-center justify-center p-4 sm:p-6 lg:p-8">
        
        <div class="w-full max-w-md lg:max-w-5xl bg-white rounded-3xl shadow-2xl shadow-rose-900/10 border border-rose-200/80 overflow-hidden grid grid-cols-1 lg:grid-cols-12 lg:min-h-[600px]">

            <!-- SECCIÓN IZQUIERDA: BRANDING CORPORATIVO (Solo Escritorio) -->
            <div class="hidden lg:flex lg:col-span-5 bg-gradient-to-br from-rose-950 via-noir to-rose-900 text-white p-8 sm:p-10 flex-col justify-between relative overflow-hidden">
                
                <div class="absolute -top-20 -left-20 w-64 h-64 bg-rose-600/30 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-20 -right-20 w-64 h-64 bg-pink-500/20 rounded-full blur-3xl pointer-events-none"></div>
                
                <i class="ph-duotone ph-drop absolute top-12 right-8 text-white/5 text-7xl pointer-events-none"></i>
                <i class="ph-duotone ph-flower-tulip absolute bottom-24 right-10 text-white/5 text-8xl pointer-events-none"></i>
                <i class="ph-duotone ph-sparkle absolute top-1/2 left-4 text-white/10 text-5xl pointer-events-none"></i>
                <i class="ph-duotone ph-crown absolute bottom-12 left-10 text-white/5 text-6xl pointer-events-none"></i>

                <!-- Header de Marca -->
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
                        <i class="ph-bold ph-shield-check text-rose-400 text-sm"></i>
                        <span>Panel de Control de Lujo</span>
                    </div>

                    <h1 class="font-serif text-3xl sm:text-4xl font-bold leading-tight">
                        Gestión Operativa de <span class="italic text-rose-300 font-normal">Alta Perfumería</span>
                    </h1>

                    <p class="text-white/75 text-xs sm:text-sm leading-relaxed font-normal">
                        Acceso exclusivo para la administración de inventario, terminal punto de venta (POS), proveedores y analítica en tiempo real.
                    </p>

                    <div class="pt-2 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center text-rose-300 text-lg shadow-xs" title="Esencias & Fragancias">
                            <i class="ph-bold ph-drop"></i>
                        </div>
                        <div class="w-9 h-9 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center text-rose-300 text-lg shadow-xs" title="Notas Florales">
                            <i class="ph-bold ph-flower-tulip"></i>
                        </div>
                        <div class="w-9 h-9 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center text-rose-300 text-lg shadow-xs" title="Colección Exclusiva">
                            <i class="ph-bold ph-diamonds-four"></i>
                        </div>
                        <div class="w-9 h-9 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center text-rose-300 text-lg shadow-xs" title="Haute Parfumerie">
                            <i class="ph-bold ph-sparkle"></i>
                        </div>
                    </div>
                </div>

                <!-- Footer Izquierdo -->
                <div class="relative z-10 pt-4 border-t border-white/10 flex items-center justify-between text-xs text-white/60 font-medium">
                    <span>SIGOP v1.0</span>
                    
                </div>
            </div>

            <!-- SECCIÓN DERECHA: FORMULARIO -->
            <div class="lg:col-span-7 p-6 sm:p-10 lg:p-12 flex flex-col justify-center bg-white">
                
                <div class="max-w-md w-full mx-auto space-y-6">
                    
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
                        <h2 class="font-serif text-2xl sm:text-3xl font-bold text-noir">Iniciar Sesión</h2>
                        <p class="text-xs sm:text-sm text-rose-700 font-medium mt-1">
                            Ingrese sus credenciales para acceder al sistema.
                        </p>
                    </div>

                    <!-- Formulario de Acceso -->
                    <form action="../../controllers/login_validar.php" method="POST" class="space-y-4">
                        
                        <!-- Correo Electrónico -->
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-noir/80 uppercase tracking-wider block ml-0.5" for="email">
                                Correo Electrónico
                            </label>
                            <div class="relative group">
                                <input class="w-full h-12 px-4 pl-11 rounded-xl border border-rose-200 bg-rose-50/20 text-xs font-medium text-noir placeholder:text-noir/30 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-rose-600/20 focus:border-rose-600 focus:bg-white shadow-xs" 
                                       id="email" name="email" placeholder="usuario@garagon.com" required type="email" />
                                <i class="ph-bold ph-envelope-simple absolute left-3.5 top-1/2 -translate-y-1/2 text-rose-400 group-focus-within:text-rose-600 transition-colors text-lg"></i>
                            </div>
                        </div>

                        <!-- Contraseña -->
                        <div class="space-y-1.5">
                            <div class="flex justify-between items-center ml-0.5">
                                <label class="text-xs font-bold text-noir/80 uppercase tracking-wider block" for="password">
                                    Contraseña
                                </label>
                                <a class="text-xs font-semibold text-rose-600 hover:text-rose-800 hover:underline transition-colors" href="recuperar_contraseña.php">
                                    ¿Olvidó su contraseña?
                                </a>
                            </div>
                            <div class="relative group">
                                <input class="w-full h-12 px-4 pl-11 pr-11 rounded-xl border border-rose-200 bg-rose-50/20 text-xs font-medium text-noir placeholder:text-noir/30 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-rose-600/20 focus:border-rose-600 focus:bg-white shadow-xs" 
                                       id="password" name="password" placeholder="••••••••" required type="password" />
                                <i class="ph-bold ph-lock-key absolute left-3.5 top-1/2 -translate-y-1/2 text-rose-400 group-focus-within:text-rose-600 transition-colors text-lg"></i>
                                <button type="button" id="togglePassword" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-rose-400 hover:text-rose-600 transition-colors text-lg flex items-center justify-center">
                                    <i class="ph-bold ph-eye"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Botón Submit -->
                        <button class="w-full h-12 mt-2 bg-gradient-to-r from-rose-600 via-pink-600 to-rose-600 hover:from-rose-700 hover:to-rose-700 active:scale-[0.99] text-white text-xs font-bold tracking-wider uppercase rounded-xl shadow-md shadow-rose-600/25 transition-all duration-200 flex items-center justify-center gap-2 group cursor-pointer" type="submit">
                            <span>Acceder al Panel</span>
                            <i class="ph-bold ph-arrow-right text-sm transition-transform duration-200 group-hover:translate-x-1"></i>
                        </button>
                    </form>

                    <!-- Botón Instalar / Descargar App (PWA) -->
                    <div>
                        <button type="button" data-pwa-install-btn onclick="instalarAppPWA()"
                            class="w-full h-11 bg-rose-50/70 hover:bg-rose-100/80 active:scale-[0.99] text-rose-800 border border-rose-200/90 text-xs font-bold tracking-wider uppercase rounded-xl transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer shadow-2xs">
                            <i class="ph-bold ph-download-simple text-base text-rose-600"></i>
                            <span>Descargar App</span>
                        </button>
                        <p id="pwa-inline-msg" class="hidden"></p>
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

    <!-- SCRIPT MOSTRAR / OCULTAR CONTRASEÑA -->
    <script>
        const passwordInput = document.getElementById('password');
        const togglePassword = document.getElementById('togglePassword');

        togglePassword.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            togglePassword.innerHTML = isPassword 
                ? '<i class="ph-bold ph-eye-slash"></i>' 
                : '<i class="ph-bold ph-eye"></i>';
        });
    </script>

    <script src="<?= $pwaFullBase ?>/assets/js/pwa.js?v=6"></script>
    <script src="../../assets/js/login.js?123454"></script>
</body>

</html>