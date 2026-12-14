<?php
$isHttpsHead = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
    || (($_SERVER['SERVER_PORT'] ?? '') == 443);
$pwaOriginHead = ($isHttpsHead ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$scriptDirHead = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$pwaBaseHead = preg_replace('#/views/admin$#', '', rtrim($scriptDirHead, '/'));
if ($pwaBaseHead === '/') $pwaBaseHead = '';
if (!defined('BASE_PATH')) define('BASE_PATH', $pwaBaseHead);
$pwaFullBaseHead = $pwaOriginHead . $pwaBaseHead;
?>
<!DOCTYPE html>
<html lang="es" class="light">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <title>SIGOP – Perfumería Garagon</title>

    <!-- PWA & Favicon (Android, Escritorio e iOS/iPhone) -->
    <link rel="manifest" href="<?= $pwaFullBaseHead ?>/manifest.json" data-sw="<?= $pwaFullBaseHead ?>/sw.js" />
    <meta name="theme-color" content="#4c0519" />
    <meta name="mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-status-bar-style" content="default" />
    <meta name="apple-mobile-web-app-title" content="Garagon SIGOP" />
    <link rel="apple-touch-icon" sizes="180x180" href="<?= $pwaFullBaseHead ?>/assets/img/apple-touch-icon.png" />
    <link rel="icon" type="image/png" sizes="192x192" href="<?= $pwaFullBaseHead ?>/assets/img/pwa-icon-192.png" />
    <script>
        window.APP_BASE = <?= json_encode($pwaBaseHead) ?>;
        window.PWA_BASE_PATH = window.APP_BASE;
        window.__pwaDeferredPrompt = null;
        window.__pwaPromptListenerBound = true;
        window.addEventListener('beforeinstallprompt', function (e) {
            e.preventDefault();
            window.__pwaDeferredPrompt = e;
            if (typeof window.__onPwaPromptReady === 'function') window.__onPwaPromptReady();
        });
        if ('serviceWorker' in navigator) {
            window.__pwaSwRegistered = true;
            navigator.serviceWorker.register('<?= $pwaFullBaseHead ?>/sw.js', { scope: '<?= $pwaFullBaseHead ?>/' }).catch(function () {});
        }
    </script>
    <script defer src="<?= $pwaFullBaseHead ?>/assets/js/pwa.js?v=6"></script>

    <!-- Google Fonts: Inter, Playfair Display & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Material Icons & Phosphor Icons (Lujo & Compatibilidad) -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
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
                            950: '#2b020c',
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

    <style>
        /* Estilos de Iconos Material */
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        /* Scrollbar Personalizado Elegante */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: #fce7f3;
        }

        ::-webkit-scrollbar-thumb {
            background: #f472b6;
            border-radius: 9999px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #db2777;
        }

        /* Tarjetas con Efecto Cristal (Glassmorphism / Frosted) */
        .frosted-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(253, 164, 175, 0.45);
        }

        .frosted-sidebar {
            background: rgba(255, 241, 242, 0.96);
            backdrop-filter: blur(16px);
            border-right: 1px solid #fecdd3;
        }

        /* Ajuste compacto global para el header (h-16 = 64px) y footer (~30px) */
        body > main.pt-24 {
            padding-top: 5rem !important;
        }
        body > main.pb-32,
        body > main.pb-28,
        body > main.pb-24,
        body > main.pb-20 {
            padding-bottom: 3.25rem !important;
        }
    </style>
</head>

<body
    data-success="<?php
                    if (isset($_SESSION['success'])) {
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                    }
                    ?>"
    class="bg-gradient-to-br from-rose-50 via-pink-50 to-rose-100 text-noir min-h-screen flex flex-col font-sans antialiased selection:bg-rosebase-300 selection:text-rosebase-900">