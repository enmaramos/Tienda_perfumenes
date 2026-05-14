<!DOCTYPE html>

<html class="light" lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,400;0,500;0,600;1,400&amp;family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "on-tertiary-fixed-variant": "#4f4538",
                        "primary-fixed-dim": "#ecbaba",
                        "on-primary-fixed-variant": "#613d3e",
                        "error-container": "#ffdad6",
                        "secondary": "#446272",
                        "error": "#ba1a1a",
                        "primary-container": "#f4c2c2",
                        "surface-bright": "#f9f9f9",
                        "on-error-container": "#93000a",
                        "outline-variant": "#d4c2c2",
                        "surface-container": "#eeeeee",
                        "primary": "#7b5455",
                        "on-surface": "#1a1c1c",
                        "on-secondary-fixed": "#001f2b",
                        "surface-variant": "#e2e2e2",
                        "inverse-primary": "#ecbaba",
                        "background": "#f9f9f9",
                        "surface-container-high": "#e8e8e8",
                        "surface-container-low": "#f3f3f4",
                        "on-secondary-fixed-variant": "#2c4b59",
                        "secondary-container": "#c7e7fa",
                        "on-background": "#1a1c1c",
                        "secondary-fixed-dim": "#abcbdd",
                        "outline": "#827473",
                        "secondary-fixed": "#c7e7fa",
                        "on-tertiary-container": "#605647",
                        "tertiary": "#675d4e",
                        "inverse-surface": "#2f3131",
                        "on-surface-variant": "#504444",
                        "on-primary-container": "#734e4e",
                        "tertiary-container": "#daccba",
                        "surface": "#f9f9f9",
                        "on-primary-fixed": "#2f1314",
                        "primary-fixed": "#ffdad9",
                        "on-error": "#ffffff",
                        "tertiary-fixed-dim": "#d2c4b2",
                        "inverse-on-surface": "#f0f1f1",
                        "on-tertiary-fixed": "#221a0f",
                        "surface-tint": "#7b5455",
                        "on-tertiary": "#ffffff",
                        "on-primary": "#ffffff",
                        "surface-container-highest": "#e2e2e2",
                        "on-secondary": "#ffffff",
                        "surface-container-lowest": "#ffffff",
                        "on-secondary-container": "#4a6878",
                        "surface-dim": "#dadada",
                        "tertiary-fixed": "#efe0cd"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "section-padding": "64px",
                        "margin-mobile": "20px",
                        "unit": "4px",
                        "stack-md": "24px",
                        "stack-sm": "8px",
                        "stack-lg": "48px",
                        "gutter": "16px"
                    },
                    "fontFamily": {
                        "label-caps": ["Plus Jakarta Sans"],
                        "title-sm": ["Noto Serif"],
                        "headline-md": ["Noto Serif"],
                        "body-md": ["Plus Jakarta Sans"],
                        "display-lg": ["Noto Serif"],
                        "button": ["Plus Jakarta Sans"],
                        "body-lg": ["Plus Jakarta Sans"]
                    },
                    "fontSize": {
                        "label-caps": ["12px", {
                            "lineHeight": "1",
                            "letterSpacing": "0.1em",
                            "fontWeight": "700"
                        }],
                        "title-sm": ["20px", {
                            "lineHeight": "1.4",
                            "fontWeight": "500"
                        }],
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

        .glass-card {
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(12px);
        }

        .bento-grid {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 24px;
        }
    </style>
    <style>
        body {
            min-height: max(884px, 100dvh);
        }
    </style>
</head>

<body class="bg-background text-on-background min-h-screen font-body-md">
    <!-- TopAppBar -->
    <header class="fixed top-0 w-full flex justify-between items-center px-6 h-16 bg-white/80 dark:bg-zinc-950/80 backdrop-blur-md border-b border-rose-100/50 dark:border-rose-900/30 shadow-sm shadow-rose-200/10 z-40">
        <div class="flex items-center gap-4">
            <span class="material-symbols-outlined text-rose-300 dark:text-rose-200 cursor-pointer hover:opacity-80 transition-opacity" id="menu-toggle">menu</span>
            <span class="text-2xl font-serif italic text-rose-400 dark:text-rose-300">Lumina</span>
        </div>
        <div class="flex items-center gap-4">
            <div class="w-8 h-8 rounded-full bg-primary-container flex items-center justify-center overflow-hidden">
                <img alt="Admin Profile" class="w-full h-full object-cover" data-alt="A professional headshot of a sophisticated woman with a warm expression, set against a minimalist studio background with soft pink ambient lighting. The style is clean and high-end editorial, matching the Lumina brand aesthetic of soft vitality and luxury. The lighting is diffused and flattering, emphasizing a modern professional identity." src="https://lh3.googleusercontent.com/aida-public/AB6AXuBACTZy7csIr83Rx_-Ys1j7oSFBXgkbG7ZnskiWMdD7aOKJpekGp413K7VG_oBGFnWL15LQMg2A76dE_uw6lPGpU7gGVspm6vP_0-MASFl6zStd3xRwGekYmLW5c47xyyWFbaCXEqWBoRKUqxf38hNbqAUHKWsGeTOWMpm37MeIAZZxL6HYZG6U6W-uwDAmxfva15coG_TQK4Bv2dCog9F9YKKnLWUIitEyTmieh5d8uUY-nJbwEc4geDDZo6eGZwWRMQgUNDUWYSXq" />
            </div>
        </div>
    </header>
    <!-- NavigationDrawer -->
    <aside class="fixed left-0 top-0 h-full w-72 bg-white dark:bg-zinc-900 z-50 transform -translate-x-full transition-transform duration-300 ease-in-out shadow-2xl border-r border-stone-200/50" id="side-drawer">
        <div class="flex justify-end p-4 md:hidden"><button class="material-symbols-outlined text-zinc-500" id="close-drawer">close</button></div>
        <div class="px-6 mb-8 transition-opacity duration-300">
            <h2 class="font-serif text-sm uppercase tracking-widest text-rose-400">Lumina Essence</h2>
        </div>

        <nav class="flex flex-col gap-2 px-3">
            <a class="flex items-center gap-4 p-3 rounded-lg text-zinc-500 dark:text-zinc-400 hover:text-rose-400 hover:bg-white/40 transition-all duration-300" href="#">
                <span class="material-symbols-outlined">dashboard</span>
                <span class="font-serif text-sm uppercase tracking-widest whitespace-nowrap">Dashboard</span>
            </a>
            <a class="flex items-center gap-4 p-3 rounded-lg text-zinc-500 dark:text-zinc-400 hover:text-rose-400 hover:bg-white/40 transition-all duration-300" href="#">
                <span class="material-symbols-outlined">receipt_long</span>
                <span class="font-serif text-sm uppercase tracking-widest whitespace-nowrap">Facturación</span>
            </a>
            <a class="flex items-center gap-4 p-3 rounded-lg bg-rose-100/50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-300 border-r-2 border-rose-400 transition-all duration-300" href="#">
                <span class="material-symbols-outlined">inventory_2</span>
                <span class="font-serif text-sm uppercase tracking-widest whitespace-nowrap">Inventario</span>
            </a>
        </nav>
    </aside>

    <main class="pt-24 pb-28 px-margin-mobile md:ml-20 lg:mx-auto lg:max-w-7xl">
        <!-- Summary Section -->
        <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-gutter mb-stack-lg">
            <div class="glass-card p-6 rounded-xl shadow-[0_10px_30px_rgba(244,194,194,0.1)]">
                <p class="font-label-caps text-label-caps text-on-surface-variant mb-2 uppercase">Ventas del Mes</p>
                <div class="flex items-end gap-2">
                    <span class="font-display-lg text-display-lg text-primary">$42.850,00</span>
                    <span class="flex items-center text-green-600 text-sm font-bold mb-2">
                        <span class="material-symbols-outlined text-xs">trending_up</span>
                        12%
                    </span>
                </div>
            </div>
            <div class="glass-card p-6 rounded-xl shadow-[0_10px_30px_rgba(244,194,194,0.1)]">
                <p class="font-label-caps text-label-caps text-on-surface-variant mb-2 uppercase">Pedidos Nuevos</p>
                <div class="flex items-end gap-2">
                    <span class="font-display-lg text-display-lg text-primary">128</span>
                    <span class="flex items-center text-rose-400 text-sm font-bold mb-2">
                        <span class="material-symbols-outlined text-xs">remove</span>
                        2%
                    </span>
                </div>
            </div>
            <div class="glass-card p-6 rounded-xl shadow-[0_10px_30px_rgba(244,194,194,0.1)]">
                <p class="font-label-caps text-label-caps text-on-surface-variant mb-2 uppercase">Visitantes</p>
                <div class="flex items-end gap-2">
                    <span class="font-display-lg text-display-lg text-primary">8.4k</span>
                    <span class="flex items-center text-green-600 text-sm font-bold mb-2">
                        <span class="material-symbols-outlined text-xs">trending_up</span>
                        24%
                    </span>
                </div>
            </div>
            <div class="glass-card p-6 rounded-xl shadow-[0_10px_30_rgba(244,194,194,0.1)]">
                <p class="font-label-caps text-label-caps text-on-surface-variant mb-2 uppercase">Conversion Rate</p>
                <div class="flex items-end gap-2">
                    <span class="font-display-lg text-display-lg text-primary">3.2%</span>
                    <span class="flex items-center text-green-600 text-sm font-bold mb-2">
                        <span class="material-symbols-outlined text-xs">trending_up</span>
                        0.5%
                    </span>
                </div>
            </div>
        </section>
        <!-- Main Bento Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter items-start">
            <!-- Performance Chart -->
            <div class="lg:col-span-2 glass-card p-8 rounded-xl min-h-[400px]">
                <div class="flex justify-between items-center mb-8">
                    <h2 class="font-headline-md text-headline-md text-primary">Rendimiento Mensual</h2>
                    <div class="flex gap-2">
                        <button
                            class="px-4 py-1 rounded-full text-xs font-bold bg-primary-container text-on-primary-container">6
                            Meses</button>
                        <button class="px-4 py-1 rounded-full text-xs font-bold text-outline">Anual</button>
                    </div>
                </div>
                <div class="relative h-64 w-full flex items-end justify-between gap-2">
                    <!-- Faux Bar Chart with visual gradients -->
                    <div
                        class="w-full bg-tertiary-fixed/30 rounded-t-lg h-[40%] transition-all hover:bg-primary-container">
                    </div>
                    <div
                        class="w-full bg-tertiary-fixed/30 rounded-t-lg h-[65%] transition-all hover:bg-primary-container">
                    </div>
                    <div
                        class="w-full bg-tertiary-fixed/30 rounded-t-lg h-[50%] transition-all hover:bg-primary-container">
                    </div>
                    <div
                        class="w-full bg-tertiary-fixed/30 rounded-t-lg h-[85%] transition-all hover:bg-primary-container">
                    </div>
                    <div
                        class="w-full bg-primary-container rounded-t-lg h-[95%] shadow-[0_0_20px_rgba(244,194,194,0.5)]">
                    </div>
                    <div
                        class="w-full bg-tertiary-fixed/30 rounded-t-lg h-[60%] transition-all hover:bg-primary-container">
                    </div>
                </div>
                <div class="flex justify-between mt-4 text-xs font-label-caps text-outline uppercase">
                    <span>Ene</span><span>Feb</span><span>Mar</span><span>Abr</span><span>May</span><span>Jun</span>
                </div>
            </div>
            <!-- Critical Stock -->
            <div class="glass-card p-8 rounded-xl">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="font-title-sm text-title-sm text-primary">Stock Crítico</h2>
                    <span class="material-symbols-outlined text-error">warning</span>
                </div>
                <div class="space-y-4">
                    <div class="flex items-center gap-4 p-3 bg-error-container/20 rounded-lg">
                        <div class="w-12 h-12 rounded-lg bg-white p-1 overflow-hidden">
                            <img class="w-full h-full object-contain"
                                data-alt="A high-end luxury perfume bottle with a soft pink liquid and a gold cap, isolated against a clean white background. The bottle reflects soft, ambient studio lighting with delicate highlights on the glass facets, conveying a sense of premium fragrance and feminine elegance."
                                src="https://lh3.googleusercontent.com/aida-public/AB6AXuBNLDyew_VWIOoAi4RphVh9IikO-AHK5mEyeN1mK5KIH3Qs9KqDKCzYwMAPF9rj-JaJaeM9Oe9LvTA-H9Btq60eyMZON09Iu1bCC2epIFvh_Z2F9eoFdiM-FMsqfYJeW9js8how6jisM1aBH3y1pbiy-KdYkw3hqocWIz9ZX--hyDgNBh8u3x36j99tBQm9ntF-L_t82OHZINqFsaDnZ5VBBKF2tImNzcX1-twqdH23Ogoz0UOMPDkSpJKw-7NHdz0l-fZdQDYZh8tj" />
                        </div>
                        <div class="flex-1">
                            <p class="font-bold text-sm">Rose Essence EDP</p>
                            <p class="text-xs text-on-surface-variant">Quedan: 3 unidades</p>
                        </div>
                        <span class="text-error font-bold text-xs">PEDIR</span>
                    </div>
                    <div class="flex items-center gap-4 p-3 bg-secondary-container/20 rounded-lg">
                        <div class="w-12 h-12 rounded-lg bg-white p-1 overflow-hidden">
                            <img class="w-full h-full object-contain"
                                data-alt="An elegant crystal perfume bottle featuring a light blue tinted fragrance. The scene is illuminated by soft, diffused morning light creating ethereal shadows, reinforcing a weightless and sophisticated minimalist aesthetic characteristic of high-end perfume branding."
                                src="https://lh3.googleusercontent.com/aida-public/AB6AXuCeHdVtke8qTl7yrfAXOaRZSZbFk1Vkv9XK8aTIXIgmSuvunyllUYcM7A6JzgMHY7C2YeDwQSyZkA4bZEZXX9xownN3y1Osz_l7D78AWj_XSN6dFBfioZVI2q82S3fBWeLqRp9Ca_hF9KDv-k1KdyoWpGuV0u0erOXnP8hu2nui_961WBpA4VOk-gOtOnwyGYuiam17iWoeK4fS7Yrg0qLdWGiOycy8eUz2o0ZCpHm9QtqCIIdACPQw5ZvR0rdR4jpd_TA8TTXzL2vh" />
                        </div>
                        <div class="flex-1">
                            <p class="font-bold text-sm">Azure Breeze</p>
                            <p class="text-xs text-on-surface-variant">Quedan: 8 unidades</p>
                        </div>
                        <span class="text-secondary font-bold text-xs">VIGILAR</span>
                    </div>
                </div>
                <button
                    class="w-full mt-6 py-3 border border-outline-variant text-primary font-button text-button rounded-full hover:bg-primary-container/10 transition-colors">
                    Ver Inventario Completo
                </button>
            </div>
        </div>
        <!-- Best Sellers Section -->
        <section class="mt-stack-lg">
            <div class="flex justify-between items-end mb-6">
                <div>
                    <p class="font-label-caps text-label-caps text-secondary mb-1">CATÁLOGO</p>
                    <h2 class="font-headline-md text-headline-md text-primary">Productos Más Vendidos</h2>
                </div>
                <button
                    class="text-primary font-button text-button flex items-center gap-1 border-b border-primary/20 pb-1">
                    Exportar Reporte <span class="material-symbols-outlined text-sm">download</span>
                </button>
            </div>
            <div class="flex gap-gutter overflow-x-auto pb-6 -mx-margin-mobile px-margin-mobile scrollbar-hide">
                <!-- Product Card 1 -->
                <div
                    class="min-w-[280px] bg-white rounded-2xl overflow-hidden shadow-[0_15px_35px_rgba(0,0,0,0.03)] border border-rose-50/50">
                    <div class="h-48 relative bg-white">
                        <img class="w-full h-full object-contain"
                            data-alt="A close-up shot of a minimalist perfume bottle with a black matte cap sitting on a polished cream-colored stone surface. Soft daylight illuminates the bottle, creating clean highlights and deep, velvety shadows that emphasize its sleek, modern design and premium quality."
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuDWKdfdhHIaeKs5eSuxafq13lufMxb8d57QgA3dS_fmf4NQm1QL-NjIVHe1-dRhQQzNQGZsLYSbmTtNM9_9GUJzwUE1WzylHPdz7dsYods6M8ZBb03WaUfh1f9VClgOheu7Noz1pwXWiCsxpbyw6VGUVzJEtkFRa6YlllQH6dBcKMYruELokKK_0UWTI4vfoqtG9nPSuMhLQXRkOSWZ1iL5aam8nv-S1W5WlNHflAygsZl1LrbsRWHEXClrufkPdqvY-7aY8d3ilq6k" />
                        <div
                            class="absolute top-4 left-4 bg-primary text-on-primary px-3 py-1 rounded-full text-[10px] font-bold tracking-widest uppercase">
                            #1 Ventas
                        </div>
                    </div>
                    <div class="p-6 bg-tertiary-fixed/10">
                        <div class="flex justify-between items-start mb-2">
                            <h3 class="font-title-sm text-title-sm text-on-background">Midnight Velvet</h3>
                            <span class="font-bold text-primary">$120</span>
                        </div>
                        <div class="flex gap-1 mb-4">
                            <span
                                class="px-2 py-0.5 rounded-full bg-secondary-container/30 text-[10px] font-label-caps text-secondary uppercase">Musk</span>
                            <span
                                class="px-2 py-0.5 rounded-full bg-primary-container/30 text-[10px] font-label-caps text-primary uppercase">Nocturno</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-on-surface-variant">420 unidades vendidas</span>
                            <div class="flex items-center text-green-600 text-xs font-bold">
                                <span class="material-symbols-outlined text-xs">arrow_upward</span>
                                18%
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Product Card 2 -->
                <div
                    class="min-w-[280px] bg-white rounded-2xl overflow-hidden shadow-[0_15px_35px_rgba(0,0,0,0.03)] border border-rose-50/50">
                    <div class="h-48 relative bg-white">
                        <img class="w-full h-full object-contain"
                            data-alt="A designer perfume bottle with a golden gradient liquid inside, standing on a white pedestal. The background is a soft, warm peach tone, lit with dramatic top-down lighting that makes the gold elements sparkle, reflecting a luxurious and energetic brand identity."
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuDchAfzOJywVkTCKtaG24CZdlDwK_YEP2YRSOnTPCnCrYES49Fchqy76hjhEOW-BtqC-GCdBvSuKU8TESo6J0D_Das_Lw15quJBfjye_T_8lVM3mt-92cLYkjPrGs79euQJR5ZIYaUoK20zOnSQ4_W3PIueXLOe_z1RAEfLvZlxMt7DmgPd4qaQzT917RFRUWx9pOGNFnoijylVNVxoaSKu_CcxoKuTqhruubF1VSWzJ0NI2D1GlA4b7zoEHuU2JcFwWdM-YfbjJA_P" />
                    </div>
                    <div class="p-6 bg-tertiary-fixed/10">
                        <div class="flex justify-between items-start mb-2">
                            <h3 class="font-title-sm text-title-sm text-on-background">Golden Aura</h3>
                            <span class="font-bold text-primary">$145</span>
                        </div>
                        <div class="flex gap-1 mb-4">
                            <span
                                class="px-2 py-0.5 rounded-full bg-secondary-container/30 text-[10px] font-label-caps text-secondary uppercase">Citrus</span>
                            <span
                                class="px-2 py-0.5 rounded-full bg-primary-container/30 text-[10px] font-label-caps text-primary uppercase">Day</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-on-surface-variant">385 unidades vendidas</span>
                            <div class="flex items-center text-green-600 text-xs font-bold">
                                <span class="material-symbols-outlined text-xs">arrow_upward</span>
                                5%
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Product Card 3 -->
                <div
                    class="min-w-[280px] bg-white rounded-2xl overflow-hidden shadow-[0_15px_35px_rgba(0,0,0,0.03)] border border-rose-50/50">
                    <div class="h-48 relative bg-white">
                        <img class="w-full h-full object-contain"
                            data-alt="A delicate glass perfume bottle featuring a light lavender liquid, surrounded by fresh spring flowers in soft focus. The composition is bright and airy, with high-key lighting that emphasizes a feminine, floral, and weightless aesthetic consistent with a luxury fragrance collection."
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuAgEpj-3aZxc8UC7C6tNVgnzoTXdBTdJThHzjIVpZ5KdP1mIjMqazueFAy5Ck1Qdehf2AGFF_SMAYp4dKQbf-O9P5yEfdJ2tGZVUZjIVLjZmDRgqKddckEg0TZsaMenBMXsOg-jJNjB0w4MdDG0fBYWF6IFKOgepHJ4xSkIJHYzoccyAfjhlFyAq2hfuqGlqyvkZ784BblkgldQj6lIYcqevsNjDVy9olJ68gy-9LXS8qx0YVG6HAMWQkcdiL8vVWRaJzOOS7hdi6td" />
                    </div>
                    <div class="p-6 bg-tertiary-fixed/10">
                        <div class="flex justify-between items-start mb-2">
                            <h3 class="font-title-sm text-title-sm text-on-background">Lavender Silk</h3>
                            <span class="font-bold text-primary">$98</span>
                        </div>
                        <div class="flex gap-1 mb-4">
                            <span
                                class="px-2 py-0.5 rounded-full bg-secondary-container/30 text-[10px] font-label-caps text-secondary uppercase">Floral</span>
                            <span
                                class="px-2 py-0.5 rounded-full bg-primary-container/30 text-[10px] font-label-caps text-primary uppercase">Suave</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-on-surface-variant">290 unidades vendidas</span>
                            <div class="flex items-center text-rose-400 text-xs font-bold">
                                <span class="material-symbols-outlined text-xs">arrow_downward</span>
                                2%
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script>
        const menuToggle = document.getElementById('menu-toggle');
        const closeDrawer = document.getElementById('close-drawer');
        const sideDrawer = document.getElementById('side-drawer');
        const drawerLinks = sideDrawer.querySelectorAll('nav a');

        const toggleDrawer = () => {
            sideDrawer.classList.toggle('-translate-x-full');
        };

        menuToggle.addEventListener('click', toggleDrawer);
        if (closeDrawer) closeDrawer.addEventListener('click', toggleDrawer);

        drawerLinks.forEach(link => {
            link.addEventListener('click', () => {
                sideDrawer.classList.add('-translate-x-full');
            });
        });

        // Close drawer when clicking outside on content
        document.addEventListener('click', (e) => {
            if (!sideDrawer.contains(e.target) && !menuToggle.contains(e.target) && !sideDrawer.classList.contains('-translate-x-full')) {
                sideDrawer.classList.add('-translate-x-full');
            }
        });
    </script>
</body>

</html>