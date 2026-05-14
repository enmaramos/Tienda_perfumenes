<!DOCTYPE html>

<html class="light" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:wght@400;500;600&amp;family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "tertiary": "#675d4e",
                        "primary-fixed-dim": "#ecbaba",
                        "outline": "#827473",
                        "on-tertiary-fixed-variant": "#4f4538",
                        "on-tertiary-container": "#605647",
                        "primary": "#7b5455",
                        "secondary-fixed-dim": "#abcbdd",
                        "on-primary-fixed-variant": "#613d3e",
                        "inverse-on-surface": "#f0f1f1",
                        "error": "#ba1a1a",
                        "on-primary-container": "#734e4e",
                        "on-primary": "#ffffff",
                        "surface-container-low": "#f3f3f4",
                        "surface-container-highest": "#e2e2e2",
                        "on-tertiary-fixed": "#221a0f",
                        "surface-dim": "#dadada",
                        "inverse-primary": "#ecbaba",
                        "on-secondary-fixed": "#001f2b",
                        "background": "#f9f9f9",
                        "secondary-fixed": "#c7e7fa",
                        "on-secondary": "#ffffff",
                        "tertiary-fixed": "#efe0cd",
                        "error-container": "#ffdad6",
                        "inverse-surface": "#2f3131",
                        "tertiary-fixed-dim": "#d2c4b2",
                        "on-primary-fixed": "#2f1314",
                        "surface-bright": "#f9f9f9",
                        "on-secondary-container": "#4a6878",
                        "on-background": "#1a1c1c",
                        "surface-container-high": "#e8e8e8",
                        "on-error-container": "#93000a",
                        "secondary": "#446272",
                        "on-secondary-fixed-variant": "#2c4b59",
                        "outline-variant": "#d4c2c2",
                        "on-tertiary": "#ffffff",
                        "on-surface": "#1a1c1c",
                        "on-error": "#ffffff",
                        "secondary-container": "#c7e7fa",
                        "primary-fixed": "#ffdad9",
                        "tertiary-container": "#daccba",
                        "surface-container": "#eeeeee",
                        "surface-variant": "#e2e2e2",
                        "surface-container-lowest": "#ffffff",
                        "surface-tint": "#7b5455",
                        "primary-container": "#f4c2c2",
                        "surface": "#f9f9f9",
                        "on-surface-variant": "#504444"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "unit": "4px",
                        "stack-lg": "48px",
                        "stack-sm": "8px",
                        "stack-md": "24px",
                        "section-padding": "64px",
                        "margin-mobile": "20px",
                        "gutter": "16px"
                    },
                    "fontFamily": {
                        "headline-md": ["Noto Serif"],
                        "title-sm": ["Noto Serif"],
                        "label-caps": ["Plus Jakarta Sans"],
                        "display-lg": ["Noto Serif"],
                        "body-md": ["Plus Jakarta Sans"],
                        "button": ["Plus Jakarta Sans"],
                        "body-lg": ["Plus Jakarta Sans"]
                    },
                    "fontSize": {
                        "headline-md": ["28px", {
                            "lineHeight": "1.3",
                            "fontWeight": "500"
                        }],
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
                        "body-md": ["16px", {
                            "lineHeight": "1.6",
                            "fontWeight": "400"
                        }],
                        "button": ["14px", {
                            "lineHeight": "1",
                            "letterSpacing": "0.02em",
                            "fontWeight": "600"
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

        .scent-gradient {
            background: linear-gradient(90deg, #f4c2c2 0%, #c7e7fa 100%);
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(12px);
        }
    </style>
    <style>
        body {
            min-height: max(884px, 100dvh);
        }
    </style>
</head>

<body class="bg-background text-on-background font-body-md min-h-screen pb-32">
    <!-- TopAppBar -->
    <header class="bg-white/90 backdrop-blur-xl dark:bg-stone-950/90 docked full-width top-0 z-50 border-b border-rose-50 dark:border-stone-800 shadow-sm fixed top-0 left-0 w-full">
        <div class="flex justify-between items-center w-full px-6 py-4">
            <button class="text-rose-300 dark:text-rose-200 hover:text-rose-300 transition-colors">
                <span class="material-symbols-outlined" data-icon="menu">menu</span>
            </button>
            <h1 class="text-2xl font-light tracking-[0.2em] text-rose-400 dark:text-rose-200 font-serif uppercase">Lumina</h1>
            <button class="text-rose-300 dark:text-rose-200 hover:text-rose-300 transition-colors">
                <span class="material-symbols-outlined" data-icon="shopping_bag">shopping_bag</span>
            </button>
        </div>
    </header>
    <main class="pt-[72px]">
        <!-- Hero Section -->
        <section class="relative w-full h-[442px] overflow-hidden">
            <img alt="Lumina Signature Perfume Bottle" class="w-full h-full object-cover" data-alt="An elegant and tall glass perfume bottle with a minimalist label titled Lumina Signature, set against a soft, creamy background. The scene is illuminated by diffused, golden-hour sunlight that creates delicate reflections and soft pink-tinted shadows. The overall aesthetic is high-end luxury editorial, using a sophisticated palette of rose gold, cream, and soft white to convey a sense of weightless vitality and premium fragrance quality." src="https://lh3.googleusercontent.com/aida-public/AB6AXuB7-o6VWeSWx8s5wGBxL_a3L6SMnGJer1GFYj57mR-hZGH2uWDgONf1tWTqLdKFLsETHRDl7ITQME94kJM3xdkMazJb4S4BFrQNcxtaPy9PBmauzawjDv2sfVJAn4aj3nVGAScqCH1hCvlX03MgSHPDnUD0i9-TWbAkDu8bQk94bHyK4Tswz8zs41-3Yxpk1e8EifsE74s-LrX3YJkezjU6PdQlnFI3Z6FNYX2p2vtEF4QsbfnQ-iCSEQ4-35cdy-s_OURxmxGe5u-e" />
            <!-- Floating Back Button -->
            <button class="absolute top-6 left-6 w-10 h-10 flex items-center justify-center bg-white/60 backdrop-blur-md rounded-full shadow-lg text-primary hover:bg-white transition-all active:scale-95">
                <span class="material-symbols-outlined" data-icon="arrow_back">arrow_back</span>
            </button>
        </section>
        <!-- Product Content Canvas -->
        <section class="px-margin-mobile -mt-12 relative z-10">
            <div class="bg-surface-container-lowest rounded-t-[40px] p-8 shadow-2xl shadow-rose-100/50">
                <!-- Title & Price -->
                <div class="flex flex-col gap-2 mb-stack-md">
                    <span class="font-label-caps text-label-caps text-secondary uppercase">Aura &amp; Essence</span>
                    <div class="flex justify-between items-start">
                        <h2 class="font-headline-md text-headline-md text-on-surface">Lumina Signature</h2>
                        <span class="font-title-sm text-title-sm text-primary">$145.00</span>
                    </div>
                    <div class="flex items-center gap-1 mt-1 text-primary-fixed-dim">
                        <span class="material-symbols-outlined text-sm" data-icon="star" style="font-variation-settings: 'FILL' 1;">star</span>
                        <span class="material-symbols-outlined text-sm" data-icon="star" style="font-variation-settings: 'FILL' 1;">star</span>
                        <span class="material-symbols-outlined text-sm" data-icon="star" style="font-variation-settings: 'FILL' 1;">star</span>
                        <span class="material-symbols-outlined text-sm" data-icon="star" style="font-variation-settings: 'FILL' 1;">star</span>
                        <span class="material-symbols-outlined text-sm" data-icon="star_half" style="font-variation-settings: 'FILL' 1;">star_half</span>
                        <span class="text-on-surface-variant text-xs ml-2 font-body-md">(124 reseñas)</span>
                    </div>
                </div>
                <!-- Size Selection -->
                <div class="mb-stack-md">
                    <h3 class="font-label-caps text-label-caps mb-4 uppercase text-on-surface-variant">Tamaño disponible</h3>
                    <div class="flex gap-3">
                        <button class="px-6 py-3 rounded-xl border border-primary-container bg-primary-container text-on-primary-container font-button text-button transition-all">50ml</button>
                        <button class="px-6 py-3 rounded-xl border border-outline-variant text-on-surface-variant font-button text-button hover:border-primary transition-all">100ml</button>
                        <button class="px-6 py-3 rounded-xl border border-outline-variant text-on-surface-variant font-button text-button hover:border-primary transition-all">200ml</button>
                    </div>
                </div>
                <!-- Scent Profile (Description) -->
                <div class="mb-stack-md space-y-4">
                    <h3 class="font-label-caps text-label-caps uppercase text-on-surface-variant">Notas del Aroma</h3>
                    <div class="grid grid-cols-1 gap-4">
                        <div class="p-4 rounded-2xl bg-tertiary-fixed/30 border border-tertiary-fixed">
                            <p class="font-body-md text-on-surface">
                                <strong class="text-primary font-semibold">Salida:</strong> Bergamota radiante y pimienta rosa chispeante.
                            </p>
                        </div>
                        <div class="p-4 rounded-2xl bg-secondary-container/30 border border-secondary-container">
                            <p class="font-body-md text-on-surface">
                                <strong class="text-secondary font-semibold">Corazón:</strong> Pétalos de peonía fresca y esencia de jazmín blanco.
                            </p>
                        </div>
                        <div class="p-4 rounded-2xl bg-surface-container-high border border-outline-variant">
                            <p class="font-body-md text-on-surface">
                                <strong class="text-tertiary font-semibold">Base:</strong> Almizcle sedoso, vainilla de Madagascar y madera de sándalo.
                            </p>
                        </div>
                    </div>
                </div>
                <!-- Intensity Indicator -->
                <div class="mb-stack-lg p-6 rounded-3xl bg-surface-container-low">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-label-caps text-label-caps uppercase text-on-surface-variant">Intensidad</h3>
                        <span class="text-primary font-semibold text-sm">Eau de Parfum</span>
                    </div>
                    <div class="relative h-2 w-full bg-surface-variant rounded-full overflow-hidden">
                        <div class="absolute top-0 left-0 h-full w-[75%] scent-gradient rounded-full"></div>
                    </div>
                    <div class="flex justify-between mt-2">
                        <span class="text-[10px] uppercase tracking-widest text-on-surface-variant">Ligera</span>
                        <span class="text-[10px] uppercase tracking-widest text-on-surface-variant">Intensa</span>
                    </div>
                </div>
                <!-- Action Buttons -->
                <div class="flex flex-col gap-4">
                    <button class="w-full py-5 bg-[#25D366] text-white rounded-2xl flex items-center justify-center gap-3 font-button text-button shadow-lg shadow-green-100 active:scale-95 transition-all">
                        <span class="material-symbols-outlined" data-icon="chat" style="font-variation-settings: 'FILL' 1;">chat</span>
                        COMPRAR POR WHATSAPP
                    </button>
                    <button class="w-full py-5 border-2 border-primary text-primary rounded-2xl font-button text-button hover:bg-primary/5 active:scale-95 transition-all">
                        AÑADIR AL CARRITO
                    </button>
                </div>
            </div>
        </section>
        <!-- Upsell Section (Editorial feel) -->
        <section class="px-margin-mobile py-stack-lg">
            <div class="relative rounded-[32px] overflow-hidden aspect-video group">
                <img alt="Perfume application lifestyle" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" data-alt="A macro lifestyle shot showing a person's elegant wrist being lightly misted with perfume. The background is a blurred garden of soft pink flowers under a bright, ethereal midday sun. The lighting is high-key and luminous, echoing the brand's aesthetic of sophisticated vitality. Soft bokeh effects and a slight lens flare add to the luxurious and sensorial mood of the scene." src="https://lh3.googleusercontent.com/aida-public/AB6AXuAJh1kywVGQPh8ciE39fFg-3v2Ry0emzJ3Ru1h3CgpYMidlat_UoQmha8rs3MEVevB8YpurK3QXMNFmsqERLbrhO1mGTXG20jk-BnG3LeaAbwlnwPfPlqUPLSra-MwmFw8mKCCogdiNxsScnUP59QTl7f5QsMIk_O2dgJM2GRdjsQJ0PxLTcbCWEwXB10CsFmuZk2DsfOMDQehQqdfRKhj6rJcnthe-9qDWZOUpRcoLTVHykDlHXvzh6-aNxhQkkUvdRkPMveIgQ9rb" />
                <div class="absolute inset-0 bg-gradient-to-t from-primary/60 to-transparent flex items-end p-8">
                    <p class="text-white font-title-sm italic">"Una fragancia que captura la luz del amanecer en cada gota."</p>
                </div>
            </div>
        </section>
    </main>
    <!-- BottomNavBar (Suppressed from transactional logic, but here per user request for inclusion) -->
    <!-- Note: Following the 'Destination' rule, usually hidden on detail, but specifically requested -->
    <nav class="fixed bottom-0 left-0 w-full z-50 rounded-t-[32px] bg-white/80 backdrop-blur-lg dark:bg-stone-900/80 border-t border-rose-50/30 dark:border-stone-800 shadow-[0_-10px_40px_rgba(244,194,194,0.15)]">
        <div class="fixed bottom-0 left-0 w-full flex justify-around items-center px-4 pt-3 pb-6">
            <div class="flex flex-col items-center justify-center text-stone-400 dark:text-stone-500 font-serif text-[10px] uppercase tracking-tighter">
                <span class="material-symbols-outlined" data-icon="home">home</span>
                <span class="mt-1">Inicio</span>
            </div>
            <!-- Active state: Catalog because we are viewing a product -->
            <div class="flex flex-col items-center justify-center text-rose-400 dark:text-rose-200 bg-rose-50/50 dark:bg-rose-900/20 rounded-2xl px-4 py-1 font-serif text-[10px] uppercase tracking-tighter">
                <span class="material-symbols-outlined" data-icon="auto_awesome" style="font-variation-settings: 'FILL' 1;">auto_awesome</span>
                <span class="mt-1">Catálogo</span>
            </div>
            <div class="flex flex-col items-center justify-center text-stone-400 dark:text-stone-500 font-serif text-[10px] uppercase tracking-tighter">
                <span class="material-symbols-outlined" data-icon="mail">mail</span>
                <span class="mt-1">Contacto</span>
            </div>
            <div class="flex flex-col items-center justify-center text-stone-400 dark:text-stone-500 font-serif text-[10px] uppercase tracking-tighter">
                <span class="material-symbols-outlined" data-icon="chat">chat</span>
                <span class="mt-1">WhatsApp</span>
            </div>
        </div>
    </nav>
</body>

</html>