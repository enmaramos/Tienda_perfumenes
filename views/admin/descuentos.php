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

    <main class="pt-24 px-margin-mobile md:px-section-padding max-w-7xl mx-auto">
        <!-- Header Section -->
        <div class="mb-stack-lg flex flex-col md:flex-row md:items-end md:justify-between gap-6">
            <div>
                <h2 class="font-headline-md text-headline-md text-on-surface">Gestión de Descuentos</h2>
                <p class="font-body-md text-body-md text-on-surface-variant mt-2 max-w-lg">Administra las ofertas y promociones
                    activas en tu catálogo.</p>
            </div>
            <button
                class="flex items-center gap-2 bg-primary text-on-primary px-6 py-3 rounded-full shadow-lg hover:shadow-xl transition-all active:scale-95 group">
                <span class="material-symbols-outlined" data-icon="add_circle">add_circle</span>
                <span class="font-button text-button">Agregar Producto a Descuento</span>
            </button>
        </div>
        <!-- Search and Filters Section -->
        <div
            class="bg-surface-container-low p-4 rounded-xl mb-stack-md flex flex-col lg:flex-row gap-4 items-center shadow-sm">
            <div class="relative w-full lg:w-1/3">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline">search</span>
                <input
                    class="w-full pl-10 pr-4 py-2 bg-surface rounded-lg border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary transition-all font-body-md text-body-md outline-none"
                    placeholder="Filtrar por nombre o SKU..." type="text" />
            </div>
            <div class="flex bg-surface-container-high rounded-lg p-1 w-full lg:w-auto">
                <button
                    class="flex-1 lg:px-6 py-1.5 rounded-md font-label-caps text-label-caps bg-surface text-primary shadow-sm">Todos</button>
                <button
                    class="flex-1 lg:px-6 py-1.5 rounded-md font-label-caps text-label-caps text-on-surface-variant hover:bg-surface/50 transition-colors">Activos</button>
                <button
                    class="flex-1 lg:px-6 py-1.5 rounded-md font-label-caps text-label-caps text-on-surface-variant hover:bg-surface/50 transition-colors">Expirados</button>
            </div>
            <div class="flex gap-2 w-full lg:w-auto ml-auto"><button
                    class="flex items-center gap-2 bg-surface border border-outline-variant px-4 py-2 rounded-lg font-button text-button text-primary hover:bg-primary-container/20 transition-all"><span
                        class="material-symbols-outlined text-[20px]">download</span><span>Exportar</span></button>
                <div class="relative"><select
                        class="appearance-none bg-surface border border-outline-variant rounded-lg px-4 py-2 pr-10 font-body-md text-body-md text-on-surface outline-none focus:ring-1 focus:ring-primary w-full">
                        <option>Filtrar por mes</option>
                        <option>Octubre 2023</option>
                        <option>Noviembre 2023</option>
                        <option>Diciembre 2023</option>
                    </select><span
                        class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-outline pointer-events-none">expand_more</span>
                </div>
            </div>
        </div>
        <!-- Discounts Grid (Asymmetric Bento-like Pattern) -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-stack-lg">
            <!-- Featured Discount Card -->
            <div
                class="lg:col-span-2 bg-primary-container/30 rounded-2xl overflow-hidden border border-primary-container/40 p-6 flex flex-col md:flex-row gap-6 shadow-[0_20px_40px_rgba(244,194,194,0.15)]">
                <div class="w-full md:w-48 h-48 rounded-xl overflow-hidden shadow-inner flex-shrink-0">
                    <img class="w-full h-full object-cover"
                        data-alt="Close up professional studio photography of a luxury perfume bottle made of faceted glass, reflecting soft pink and golden light. The background is a clean minimalist soft cream surface with delicate fabric textures, creating an atmosphere of sophisticated elegance and high-end retail quality."
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuDFG-Q1qGCrv0_NzR6kUSNaXF3HaNkdESUdUghpU_IaHY_pEfrSwJfcHFzfYw6l7NjiVsnduhKg1UU9zA29obcBLrXgFMt3Yo298t2ERHdKjr1QyvZL10RgqXWKC8Akkwo-_khKCo2XCuJUTAwBcYAgbyYNiS86q-UAl_TtbVy0ubVjmDHoWci8BJfBEAwxNp8_rjT8osRqW2NA3jyZqfjqU65455OWFLABaXEBaMauIgUw6PU0bbgleWZ6Rx143xfvlk4w_79PXr-n" />
                </div>
                <div class="flex flex-col justify-between flex-grow">
                    <div>
                        <div class="flex justify-between items-start">
                            <span class="font-label-caps text-label-caps bg-primary text-on-primary px-3 py-1 rounded-full">-35% HOT
                                SALE</span>
                            <div class="flex gap-2">
                                <span
                                    class="font-label-caps text-label-caps bg-secondary-container text-on-secondary-container px-2 py-1 rounded">Floral</span>
                            </div>
                        </div>
                        <h3 class="font-title-sm text-title-sm mt-4">Essence Royale Eau de Parfum</h3>
                        <p class="font-body-md text-body-md text-on-surface-variant mt-1">SKU: LUM-772-ER</p>
                        <div class="mt-3 flex gap-4 text-on-surface-variant font-label-caps text-[10px] uppercase tracking-wider">
                            <div class="flex flex-col"><span>Inicio</span><span
                                    class="font-body-md normal-case text-on-surface">01/10/2023</span></div>
                            <div class="flex flex-col"><span>Vencimiento</span><span
                                    class="font-body-md normal-case text-on-surface">31/10/2023</span></div>
                        </div>
                        <div class="mt-4 flex items-baseline gap-3">
                            <span class="font-headline-md text-headline-md text-primary">$120.00</span>
                            <span class="font-body-md text-body-md text-outline line-through">$185.00</span>
                        </div>
                    </div>
                    <div class="mt-6 flex items-center justify-between border-t border-primary-container/40 pt-4">
                        <div class="flex items-center gap-3">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input checked="" class="sr-only peer" type="checkbox" />
                                <div
                                    class="w-11 h-6 bg-outline-variant peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary">
                                </div>
                            </label>
                            <span class="font-label-caps text-label-caps text-primary">Oferta Activa</span>
                        </div>
                        <button
                            class="material-symbols-outlined text-primary hover:bg-primary-container p-2 rounded-full transition-all"
                            data-icon="edit_square">edit_square</button>
                    </div>
                </div>
            </div>
            <!-- Standard Discount Card 1 -->
            <div
                class="bg-surface border border-outline-variant/30 rounded-2xl p-4 shadow-sm hover:shadow-md transition-shadow">
                <div class="relative h-40 rounded-xl overflow-hidden mb-4">
                    <img class="w-full h-full object-cover"
                        data-alt="Minimalist aesthetic product shot of a cylindrical glass fragrance bottle with a white label, standing on a translucent light blue glass surface. The lighting is diffused and airy, featuring soft blue and pastel tones to match the sophisticated vitality and weightless luxury brand identity."
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuAJUdoDF-7Dnu-VuRDsGYuKt95tQ8htKQencqeQ3zVgA9OCXoZp8HSXTWJqlFPTYIF2EGyfNWbWjCva0ewyUy_oi8njXbMy9naTDo_pUN28Jg1A3ZBgOpcPP_VkUSkqYy1tY1sUHklwO7XlPI5YZudskJkmN5lBHNyYp5dGh4a91tyD6l_o_V3pQv1Pt-qmT362Ada1tYaAfwhgXoYx60_xiEDRLO9EptjLattJfSUW325Z7ygaPGwEJfyqDW9Of22Y3L9EERblzmwo" />
                    <div
                        class="absolute top-2 right-2 bg-tertiary-container/90 backdrop-blur-sm text-on-tertiary-container font-label-caps text-label-caps px-2 py-1 rounded">
                        -15%
                    </div>
                </div>
                <h4 class="font-title-sm text-title-sm">Aqua Luminous Cologne</h4>
                <p class="font-body-md text-body-md text-on-surface-variant">SKU: LUM-201-AL</p>
                <div class="mt-3 flex justify-between text-on-surface-variant font-label-caps text-[9px] uppercase">
                    <div class="flex flex-col"><span>Inicio: 01/10/23</span></div>
                    <div class="flex flex-col"><span>Fin: 31/10/23</span></div>
                </div>
                <div class="mt-4 flex items-center justify-between">
                    <div>
                        <span class="font-title-sm text-title-sm text-primary">$85.00</span>
                        <span class="font-label-caps text-label-caps text-outline line-through ml-2">$100.00</span>
                    </div>
                    <button class="material-symbols-outlined text-outline hover:text-primary transition-colors"
                        data-icon="more_vert"><button
                            class="material-symbols-outlined text-outline hover:text-primary transition-colors"
                            title="Reactivar">refresh</button>more_vert</button>
                </div>
            </div>
            <!-- Standard Discount Card 2 -->
            <div
                class="bg-surface border border-outline-variant/30 rounded-2xl p-4 shadow-sm hover:shadow-md transition-shadow">
                <div class="relative h-40 rounded-xl overflow-hidden mb-4">
                    <img class="w-full h-full object-cover"
                        data-alt="Elegant product arrangement of a rectangular golden liquid perfume bottle surrounded by fresh pink rose petals on a reflective surface. The scene is bright and feminine, with high-key lighting that emphasizes the crystalline transparency of the glass and the delicate textures of the florals."
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuBFXirVZywXsvQvaeChCL8chZht3QEx2HENv39aE-hjeL6cwpp5tXLe_ms8nirKAUjaOVUHSWwvw1sNiFGmAsVrzryx-JAuvv10Gz0T37Qh_RvJWLXg8Ua1RH5VS9tzvGyQ54L_Ffn2EEQwdGP6DW_xR3VoYz4gAXLQC3jSRcPdX-lKkZP1JXXprZUGAGrWcqZ9hMtp9PmZvPJIeqYGeckYyi0dZ6Ov1YBQnair56PuLKAQvKkgYFSpaKUKaheUnOOucmuzAkTacNd6" />
                    <div
                        class="absolute top-2 right-2 bg-tertiary-container/90 backdrop-blur-sm text-on-tertiary-container font-label-caps text-label-caps px-2 py-1 rounded">
                        -20%
                    </div>
                </div>
                <h4 class="font-title-sm text-title-sm">Rose Petal Mist</h4>
                <p class="font-body-md text-body-md text-on-surface-variant">SKU: LUM-104-RP</p>
                <div class="mt-3 flex justify-between text-on-surface-variant font-label-caps text-[9px] uppercase">
                    <div class="flex flex-col"><span>Inicio: 05/10/23</span></div>
                    <div class="flex flex-col"><span>Fin: 15/10/23</span></div>
                </div>
                <div class="mt-4 flex items-center justify-between">
                    <div>
                        <span class="font-title-sm text-title-sm text-primary">$64.00</span>
                        <span class="font-label-caps text-label-caps text-outline line-through ml-2">$80.00</span>
                    </div>
                    <button class="material-symbols-outlined text-outline hover:text-primary transition-colors"
                        data-icon="more_vert"><button
                            class="material-symbols-outlined text-outline hover:text-primary transition-colors"
                            title="Reactivar">refresh</button>more_vert</button>
                </div>
            </div>
            <!-- Standard Discount Card 3 -->
            <div
                class="bg-surface border border-outline-variant/30 rounded-2xl p-4 shadow-sm hover:shadow-md transition-shadow">
                <div class="relative h-40 rounded-xl overflow-hidden mb-4">
                    <img class="w-full h-full object-cover"
                        data-alt="Overhead shot of luxury scent bottles on a marble surface with soft shadows. The lighting is natural and sophisticated, using a palette of creams, beiges, and subtle metallic accents to convey a sense of weightless grounded premium quality for a fragrance line."
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuDX4i4AL2yBNlsJGtMg9zsTr9rtgGVg6ovj1WtDyPawMp_WHYXQPEMNmthcqXlQwIeh-7pKoM9S-O8vTxHg21dAYzY9sSxU15uOz5J4qqQGFAyWZccT-ry-NdRzvLo1HN6rpP0TsyN233eLEoP-lYgZCRC82m4x5QSGzjxRCRVmo-XZV21AFdL1fwv-OgQ21gMj4bhQdFtiDJLqM7ELEiiT5cI1xYq4gdiHgBp8Xp2NYTLuz7kszJKplpGNAFPuJZ69X3qrrFsztnHf" />
                    <div
                        class="absolute top-2 right-2 bg-tertiary-container/90 backdrop-blur-sm text-on-tertiary-container font-label-caps text-label-caps px-2 py-1 rounded">
                        -10%
                    </div>
                </div>
                <h4 class="font-title-sm text-title-sm">Velvet Amber Extract</h4>
                <p class="font-body-md text-body-md text-on-surface-variant">SKU: LUM-889-VA</p>
                <div class="mt-3 flex justify-between text-on-surface-variant font-label-caps text-[9px] uppercase">
                    <div class="flex flex-col"><span>Inicio: 10/10/23</span></div>
                    <div class="flex flex-col"><span>Fin: 20/10/23</span></div>
                </div>
                <div class="mt-4 flex items-center justify-between">
                    <div>
                        <span class="font-title-sm text-title-sm text-primary">$135.00</span>
                        <span class="font-label-caps text-label-caps text-outline line-through ml-2">$150.00</span>
                    </div>
                    <button class="material-symbols-outlined text-outline hover:text-primary transition-colors"
                        data-icon="more_vert"><button
                            class="material-symbols-outlined text-outline hover:text-primary transition-colors"
                            title="Reactivar">refresh</button>more_vert</button>
                </div>
            </div>
        </div>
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