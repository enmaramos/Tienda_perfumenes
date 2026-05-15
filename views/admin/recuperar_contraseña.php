<!DOCTYPE html>
<html class="light" lang="es">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:wght@500;600&amp;family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
    
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f9f9f9;
        }

        .font-display-lg {
            font-family: 'Noto Serif', serif;
        }

        .font-headline-md {
            font-family: 'Noto Serif', serif;
        }

        .font-title-sm {
            font-family: 'Noto Serif', serif;
        }

        /* Glassmorphism utility */
        .glass-panel {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
        }
    </style>
   
   <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "surface-bright": "#f9f9f9",
                        "on-tertiary-container": "#605647",
                        "surface-tint": "#7b5455",
                        "primary-fixed-dim": "#ecbaba",
                        "on-secondary-fixed-variant": "#2c4b59",
                        "background": "#f9f9f9",
                        "outline": "#827473",
                        "secondary-fixed-dim": "#abcbdd",
                        "inverse-surface": "#2f3131",
                        "on-primary-fixed-variant": "#613d3e",
                        "secondary-container": "#c7e7fa",
                        "on-primary": "#ffffff",
                        "on-secondary-container": "#4a6878",
                        "surface-container-low": "#f3f3f4",
                        "outline-variant": "#d4c2c2",
                        "on-primary-fixed": "#2f1314",
                        "on-background": "#1a1c1c",
                        "on-tertiary-fixed": "#221a0f",
                        "error": "#ba1a1a",
                        "surface-variant": "#e2e2e2",
                        "surface-container-high": "#e8e8e8",
                        "on-surface": "#1a1c1c",
                        "surface-dim": "#dadada",
                        "on-secondary": "#ffffff",
                        "primary-fixed": "#ffdad9",
                        "error-container": "#ffdad6",
                        "primary-container": "#f4c2c2",
                        "on-tertiary-fixed-variant": "#4f4538",
                        "on-error": "#ffffff",
                        "surface-container": "#eeeeee",
                        "secondary-fixed": "#c7e7fa",
                        "inverse-primary": "#ecbaba",
                        "tertiary-fixed": "#efe0cd",
                        "tertiary-container": "#daccba",
                        "on-tertiary": "#ffffff",
                        "tertiary": "#675d4e",
                        "on-primary-container": "#734e4e",
                        "surface": "#f9f9f9",
                        "on-error-container": "#93000a",
                        "inverse-on-surface": "#f0f1f1",
                        "primary": "#7b5455",
                        "on-secondary-fixed": "#001f2b",
                        "surface-container-highest": "#e2e2e2",
                        "on-surface-variant": "#504444",
                        "tertiary-fixed-dim": "#d2c4b2",
                        "surface-container-lowest": "#ffffff",
                        "secondary": "#446272"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "stack-lg": "48px",
                        "margin-mobile": "20px",
                        "stack-md": "24px",
                        "unit": "4px",
                        "section-padding": "64px",
                        "gutter": "16px",
                        "stack-sm": "8px"
                    },
                    "fontFamily": {
                        "display-lg": ["Noto Serif"],
                        "body-md": ["Plus Jakarta Sans"],
                        "button": ["Plus Jakarta Sans"],
                        "title-sm": ["Noto Serif"],
                        "headline-md": ["Noto Serif"],
                        "body-lg": ["Plus Jakarta Sans"],
                        "label-caps": ["Plus Jakarta Sans"]
                    },
                    "fontSize": {
                        "display-lg": ["40px", {
                            "lineHeight": "1.2",
                            "letterSpacing": "-0.02em",
                            "fontWeight": "600"
                        }],
                        "body-md": ["16px", {
                            "lineHeight": "1.6",
                            "fontWeight": "400"
                        }],
                        "button": ["14px", {
                            "lineHeight": "1",
                            "letterSpacing": "0.02em",
                            "fontWeight": "600"
                        }],
                        "title-sm": ["20px", {
                            "lineHeight": "1.4",
                            "fontWeight": "500"
                        }],
                        "headline-md": ["28px", {
                            "lineHeight": "1.3",
                            "fontWeight": "500"
                        }],
                        "body-lg": ["18px", {
                            "lineHeight": "1.6",
                            "fontWeight": "400"
                        }],
                        "label-caps": ["12px", {
                            "lineHeight": "1",
                            "letterSpacing": "0.1em",
                            "fontWeight": "700"
                        }]
                    }
                },
            },
        }
    </script>
    <style>
        body {
            min-height: max(884px, 100dvh);
        }
    </style>
    <style data-stitch-cursor=""></style>
    <style data-stitch-scroll-lock=""></style>
</head>

<body class="bg-surface-bright min-h-screen flex flex-col selection:bg-primary-container selection:text-on-primary-container">
    <!-- Top App Bar (Shared Component) -->
    <header class="fixed top-0 left-0 w-full z-50 flex justify-between items-center px-margin-mobile h-16 bg-surface/80 dark:bg-surface-dim/80 backdrop-blur-md border-b border-outline-variant/30 dark:border-outline/20">
        <div class="flex items-center gap-stack-sm">
            <span class="material-symbols-outlined text-primary" data-icon="temp_preferences_custom">temp_preferences_custom</span>
            <h1 class="font-headline-md text-headline-md text-primary">Lumina Fragrance</h1>
        </div>
        <div>
            <!-- Header navigation is suppressed for transactional page -->
        </div>
    </header>
    <!-- Main Content Canvas -->
    <main class="flex-grow flex items-center justify-center pt-16 px-margin-mobile relative overflow-hidden">
        <!-- Abstract Decorative Elements (Scent-inspired Blooms) -->
        <div class="absolute top-[-10%] right-[-10%] w-[500px] h-[500px] rounded-full bg-primary-container/20 blur-[100px] -z-10"></div>
        <div class="absolute bottom-[-5%] left-[-5%] w-[400px] h-[400px] rounded-full bg-secondary-container/30 blur-[80px] -z-10"></div>
        <div class="w-full max-w-md">
            <!-- Back Action -->

            <!-- Forgot Password Card -->
            <div class="bg-surface-container-lowest/60 backdrop-blur-xl border border-white/40 p-stack-lg rounded-xl shadow-[0_20px_40px_-15px_rgba(123,84,85,0.08)]">
                <div class="text-center mb-stack-lg">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary-container/30 mb-stack-md">
                        <span class="material-symbols-outlined text-primary text-[32px]" data-icon="lock_reset">lock_reset</span>
                    </div>
                    <h2 class="font-headline-md text-headline-md text-on-surface mb-2">Recuperar Contraseña</h2>
                    <p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
                        Ingresa el correo electrónico asociado a tu cuenta de Lumina Fragrance y te enviaremos un enlace para restablecer tu acceso.
                    </p>
                </div>
                <form class="space-y-gutter">
                    <!-- Email Input -->
                    <div class="space-y-unit">
                        <label class="font-label-caps text-label-caps text-on-surface-variant px-1" for="email">CORREO ELECTRÓNICO</label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <span class="material-symbols-outlined text-on-surface-variant/50 group-focus-within:text-primary transition-colors" data-icon="mail">mail</span>
                            </div>
                            <input class="w-full pl-12 pr-4 py-3 bg-surface-container-low border-transparent border-b-2 border-b-outline-variant/20 focus:border-b-primary focus:ring-0 transition-all font-body-md text-on-surface placeholder:text-on-surface-variant/40 rounded-t-lg" id="email" name="email" placeholder="tu@luminafragrance.com" required="" type="email">
                        </div>
                    </div>
                    <!-- Action Button -->
                    <button class="w-full bg-primary text-on-primary font-button text-button py-4 rounded-lg shadow-lg shadow-primary/10 hover:opacity-90 active:scale-[0.98] transition-all duration-300 flex items-center justify-center gap-281050" type="submit">
                        <span class="">Enviar Enlace</span>
                        <span class="material-symbols-outlined text-[18px]" data-icon="send">send</span>
                    </button>
                </form>
                <!-- Help Link -->
                <div class="mt-stack-lg pt-stack-md border-t border-outline-variant/20 text-center">
                    <div class="flex flex-col gap-stack-md">
                        <a href="../admin/login.php" class="w-full inline-flex items-center justify-center px-4 py-3 border border-primary text-primary font-button text-button rounded-lg hover:bg-primary/5 transition-all duration-300">
                            Volver al Inicio de Sesión
                        </a>
                        <p class="font-body-md text-body-md text-on-surface-variant">
                            ¿Tienes problemas? <a class="text-primary font-semibold hover:underline decoration-primary-container underline-offset-4" href="#">Contacta a Soporte</a>
                        </p>
                    </div>
                </div>
            </div>
            <!-- Footer Decorative Quote/Note -->
            <div class="mt-stack-lg text-center opacity-40">
                <p class="font-title-sm text-on-surface italic">"Lumina: Where every scent tells a story."</p>
            </div>
        </div>
    </main>
    <!-- Footer (Shared Component) -->
    <footer class="w-full py-stack-md flex flex-col md:flex-row items-center justify-center gap-gutter bg-transparent">
        <span class="text-primary font-bold">Lumina Fragrance Admin Panel</span>
        <div class="flex gap-gutter items-center">
            <a class="font-label-caps text-label-caps text-on-surface-variant/60 hover:text-primary transition-colors" href="#">Return to Store</a>
            <span class="w-1 h-1 rounded-full bg-outline-variant"></span>
            <a class="font-label-caps text-label-caps text-on-surface-variant/60 hover:text-primary transition-colors" href="#">Contact Support</a>
            <span class="w-1 h-1 rounded-full bg-outline-variant"></span>
            <a class="font-label-caps text-label-caps text-on-surface-variant/60 hover:text-primary transition-colors" href="#">Privacy Policy</a>
        </div>
        <p class="font-label-caps text-label-caps text-on-surface-variant/60">© 2024 Lumina Fragrance Admin Panel</p>
    </footer>
    <!-- Background Image Asset (Abstract Fragrance Flow) -->
    <div class="fixed inset-0 pointer-events-none -z-20">
        <img alt="" class="w-full h-full object-cover opacity-[0.03] mix-blend-multiply" data-alt="A high-end editorial background featuring soft, ethereal swirls of translucent pink and cream vapors, mimicking the diffusion of perfume in water. The lighting is bright and airy, with subtle prismatic light refractions and a clean, luxury aesthetic. The composition uses vast negative space to maintain a sophisticated minimalist feel consistent with premium fragrance branding." src="https://lh3.googleusercontent.com/aida-public/AB6AXuD9OxJBiONbVdF5bs0955oBDu-TZImXzm-GwxExUswgFq9M2L-kR86yy0LSoyi1vIA7zohr7N3GWUQ1vclmjB-thKutDjNybTcoJ3Tj8eKx4IsJN43L7lflALMMWJoefJPl9kRP3avJC0FrtiAjI7rgNmQH8ChqQQdNdB3yugyEPE-juWpyzuG7KbxVWzvjycdGZP77trlfQ0jDDF0chqOlGLWe112q7BLMXFdgRMMmjpiQUVjs8Ux06chwWte1wsTL8AojWtjyiPDn">
    </div>


</body>

</html>