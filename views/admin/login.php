<?php
session_start();

// SI YA INICIÓ SESIÓN
if (isset($_SESSION['id_usuario'])) {
    header("Location: dashboard.php");
    exit();
}

// EVITAR CACHE DEL NAVEGADOR
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

$bloqueado = "false";

if (isset($_SESSION['bloqueado'])) {

    $bloqueado = "true";

    unset($_SESSION['bloqueado']);
}
?>
<!DOCTYPE html>

<html class="light" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Lumina Fragrance - Admin Login</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:wght@500;600&amp;family=Plus+Jakarta+Sans:wght@400;600;700&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "primary": "#7b5455",
                        "on-primary-container": "#734e4e",
                        "surface-container": "#eeeeee",
                        "error-container": "#ffdad6",
                        "on-tertiary": "#ffffff",
                        "on-error-container": "#93000a",
                        "secondary-container": "#c7e7fa",
                        "outline-variant": "#d4c2c2",
                        "primary-container": "#f4c2c2",
                        "on-secondary-fixed": "#001f2b",
                        "on-surface": "#1a1c1c",
                        "tertiary-fixed-dim": "#d2c4b2",
                        "on-tertiary-fixed-variant": "#4f4538",
                        "surface-tint": "#7b5455",
                        "inverse-primary": "#ecbaba",
                        "primary-fixed-dim": "#ecbaba",
                        "outline": "#827473",
                        "tertiary": "#675d4e",
                        "on-error": "#ffffff",
                        "tertiary-fixed": "#efe0cd",
                        "on-primary-fixed-variant": "#613d3e",
                        "surface-container-highest": "#e2e2e2",
                        "surface-container-high": "#e8e8e8",
                        "primary-fixed": "#ffdad9",
                        "inverse-surface": "#2f3131",
                        "background": "#f9f9f9",
                        "surface-variant": "#e2e2e2",
                        "on-tertiary-fixed": "#221a0f",
                        "surface-dim": "#dadada",
                        "on-surface-variant": "#504444",
                        "on-secondary-container": "#4a6878",
                        "on-tertiary-container": "#605647",
                        "surface-container-low": "#f3f3f4",
                        "secondary-fixed": "#c7e7fa",
                        "secondary-fixed-dim": "#abcbdd",
                        "secondary": "#446272",
                        "on-secondary": "#ffffff",
                        "surface-bright": "#f9f9f9",
                        "inverse-on-surface": "#f0f1f1",
                        "on-primary": "#ffffff",
                        "on-background": "#1a1c1c",
                        "surface-container-lowest": "#ffffff",
                        "on-secondary-fixed-variant": "#2c4b59",
                        "tertiary-container": "#daccba",
                        "on-primary-fixed": "#2f1314",
                        "surface": "#f9f9f9",
                        "error": "#ba1a1a"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "stack-lg": "48px",
                        "stack-md": "24px",
                        "margin-mobile": "20px",
                        "unit": "4px",
                        "stack-sm": "8px",
                        "section-padding": "64px",
                        "gutter": "16px"
                    },
                    "fontFamily": {
                        "headline-md": ["Noto Serif"],
                        "body-md": ["Plus Jakarta Sans"],
                        "display-lg": ["Noto Serif"],
                        "title-sm": ["Noto Serif"],
                        "button": ["Plus Jakarta Sans"],
                        "label-caps": ["Plus Jakarta Sans"],
                        "body-lg": ["Plus Jakarta Sans"]
                    },
                    "fontSize": {
                        "headline-md": ["28px", {
                            "lineHeight": "1.3",
                            "fontWeight": "500"
                        }],
                        "body-md": ["16px", {
                            "lineHeight": "1.6",
                            "fontWeight": "400"
                        }],
                        "display-lg": ["40px", {
                            "lineHeight": "1.2",
                            "letterSpacing": "-0.02em",
                            "fontWeight": "600"
                        }],
                        "title-sm": ["20px", {
                            "lineHeight": "1.4",
                            "fontWeight": "500"
                        }],
                        "button": ["14px", {
                            "lineHeight": "1",
                            "letterSpacing": "0.02em",
                            "fontWeight": "600"
                        }],
                        "label-caps": ["12px", {
                            "lineHeight": "1",
                            "letterSpacing": "0.1em",
                            "fontWeight": "700"
                        }],
                        "body-lg": ["18px", {
                            "lineHeight": "1.6",
                            "fontWeight": "400"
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

        .bg-login-pattern {
            background-color: #f9f9f9;
            background-image: radial-gradient(#f4c2c2 0.5px, transparent 0.5px), radial-gradient(#f4c2c2 0.5px, #f9f9f9 0.5px);
            background-size: 20px 20px;
            background-position: 0 0, 10px 10px;
            opacity: 0.4;
        }
    </style>

    <style>
        body {
            min-height: max(884px, 100dvh);
        }
    </style>
</head>

<body

    data-error="<?php
                if (isset($_SESSION['error'])) {
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                }
                ?>"

    data-success="<?php
                    if (isset($_SESSION['success'])) {
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                    }
                    ?>"

    data-bloqueado="<?= $bloqueado ?>"

    class="bg-background font-body-md text-on-surface selection:bg-primary-container">
    <!-- Top Navigation Anchor (As per Shared Components, but contextualized for Login: Shell Suppressed) -->
    <header class="fixed top-0 left-0 w-full z-50 flex justify-center items-center px-margin-mobile h-16 bg-surface/80 backdrop-blur-md border-b border-outline-variant/30">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-primary" data-icon="temp_preferences_custom">temp_preferences_custom</span>
            <h1 class="font-headline-md text-headline-md text-primary">Lumina Fragrance</h1>
        </div>
    </header>
    <main class="relative min-h-screen flex items-center justify-center pt-16 px-margin-mobile overflow-hidden">
        <!-- Abstract Background Decoration -->
        <div class="absolute inset-0 bg-login-pattern -z-10"></div>
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-primary-container/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-secondary-container/30 rounded-full blur-3xl"></div>
        <section class="w-full max-w-md">
            <!-- Login Canvas -->
            <div class="bg-surface-container-lowest p-stack-lg rounded-xl shadow-[0_20px_40px_rgba(244,194,194,0.15)] border border-outline-variant/20 backdrop-blur-sm">
                <!-- Welcome Branding -->
                <div class="text-center mb-stack-lg">
                    <h2 class="font-display-lg text-display-lg text-primary mb-2">Bienvenido</h2>
                    <p class="font-body-md text-body-md text-on-surface-variant">Panel Administrativo de Lumina</p>
                </div>
                <!-- Interaction Form -->
                <form action="../../controllers/login_validar.php" method="POST" class="space-y-gutter">
                    <!-- Email Input -->
                    <div class="space-y-2">
                        <label class="font-label-caps text-label-caps text-on-surface-variant block ml-1" for="email">Email</label>
                        <div class="relative group">
                            <input class="w-full h-12 px-4 rounded-lg border border-outline-variant bg-surface transition-all duration-300 focus:outline-none focus:ring-2 focus:ring-primary-container focus:border-primary placeholder:text-outline/50 font-body-md" id="email" name="email" placeholder="ejemplo@lumina.com" required="" type="email" />
                            <span class="material-symbols-outlined absolute right-4 top-1/2 -translate-y-1/2 text-outline/40 group-focus-within:text-primary transition-colors" data-icon="mail">mail</span>
                        </div>
                    </div>
                    <!-- Password Input -->
                    <div class="space-y-2">
                        <div class="flex justify-between items-center ml-1">
                            <label class="font-label-caps text-label-caps text-on-surface-variant block" for="password">Password</label>
                            <a class="font-label-caps text-label-caps text-primary hover:opacity-80 transition-opacity" href="#">¿Olvidé mi contraseña?</a>
                        </div>
                        <div class="relative group">
                            <input class="w-full h-12 px-4 rounded-lg border border-outline-variant bg-surface transition-all duration-300 focus:outline-none focus:ring-2 focus:ring-primary-container focus:border-primary placeholder:text-outline/50 font-body-md" id="password" name="password" placeholder="••••••••" required="" type="password" />
                            <span
                                id="togglePassword"
                                class="material-symbols-outlined absolute right-4 top-1/2 -translate-y-1/2 text-outline/40 group-focus-within:text-primary transition-colors cursor-pointer">
                                visibility
                            </span>
                        </div>
                    </div>
                    <!-- Action Button -->
                    <button class="w-full h-14 mt-stack-sm bg-primary-container text-primary font-button text-button rounded-full shadow-[0_8px_16px_rgba(123,84,85,0.1)] hover:shadow-[0_12px_24px_rgba(123,84,85,0.2)] hover:bg-primary hover:text-white transition-all duration-300 active:scale-95 flex items-center justify-center gap-2" type="submit">
                        Iniciar Sesión
                        <span class="material-symbols-outlined text-[18px]" data-icon="arrow_forward">arrow_forward</span>
                    </button>
                </form>
                <!-- Soft Brand Imagery inside Card -->
                <div class="mt-stack-lg pt-stack-md border-t border-outline-variant/30 flex items-center justify-center gap-gutter">
                    <img alt="Fragrance Bottle" class="w-12 h-12 rounded-full object-cover grayscale opacity-40" data-alt="A macro close-up of a luxury perfume bottle with a glass cap, resting on a soft cream silk fabric. The lighting is ethereal and diffused, casting gentle pink shadows. The aesthetic is clean and minimal, emphasizing the clarity of the glass and the sophisticated essence of a high-end fragrance boutique in light-mode." src="https://lh3.googleusercontent.com/aida-public/AB6AXuCJ4gSo4toQmMlZw96v7xKkDjmNJ92f3c0kJbNmXi7_cirXIqrRWGG6RgS3XUXsGIJQwLc-HLoSfleTK2kXhgpsLIAlj5MNDcUv1TmfCWIiS61jiIdJ9IPRIEdSoeV9B7P-gRm4dN0BhVk1yuAG0xkUhH0BqZtSHGBEgs8QrbUH4saiPQp9bzNSOTO-lDMvTVRyFr6Wv9KwxrJAZ-OYs5tI2FAlGFhay-jLEo16F07wExQgWUfdPzol4BFpwgBC-yV87rIuvWT77_rU" />
                    <p class="font-label-caps text-label-caps text-on-surface-variant/40 tracking-widest uppercase">Essence &amp; Aura</p>
                </div>
            </div>
        </section>
    </main>
    <!-- Footer Cluster (As per Shared Components, Transactional State Logic) -->
    <footer class="w-full py-stack-md flex flex-col md:flex-row items-center justify-center gap-gutter bg-transparent">
        <div class="flex flex-col md:flex-row items-center gap-gutter">
            <span class="font-label-caps text-label-caps text-primary font-bold">Lumina</span>
            <p class="font-label-caps text-label-caps text-on-surface-variant/60">© 2024 Lumina Fragrance Admin Panel</p>
        </div>
        <div class="flex gap-gutter">
            <a class="font-label-caps text-label-caps text-on-surface-variant/60 hover:text-primary transition-colors underline decoration-primary-container/50 underline-offset-4" href="#">Return to Store</a>
            <a class="font-label-caps text-label-caps text-on-surface-variant/60 hover:text-primary transition-colors" href="#">Privacy Policy</a>
        </div>
    </footer>


    <script>
        const passwordInput = document.getElementById('password');
        const togglePassword = document.getElementById('togglePassword');

        togglePassword.addEventListener('click', () => {

            // CAMBIAR TIPO DEL INPUT
            const isPassword = passwordInput.type === 'password';

            passwordInput.type = isPassword ? 'text' : 'password';

            // CAMBIAR ICONO
            togglePassword.textContent = isPassword ?
                'visibility_off' :
                'visibility';

        });
    </script>

    <script src="../../assets/js/login.js?123454"></script>

</body>



</html>