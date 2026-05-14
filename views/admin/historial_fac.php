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

    <!-- Main Content Area -->
    <main class="lg:ml-64 ml-0 pt-24 pb-12 px-4 sm:px-6 lg:px-12 min-h-screen max-w-6xl mx-auto">
        <!-- Action Header -->
        <div class="flex justify-between items-center mb-8">
            <div>
                <h2 class="font-headline-md text-headline-md text-primary mb-1">Vista de Factura</h2>
                <p class="font-body-md text-body-md text-outline">Gestión y visualización de recibos emitidos.</p>
            </div>
            <div class="flex gap-4">
                <button class="bg-white border border-outline-variant px-6 py-3 rounded-xl flex items-center gap-2 hover:bg-surface-container-low transition-colors font-button text-button text-secondary">
                    <span class="material-symbols-outlined text-[18px]" data-icon="share">share</span>
                    Enviar por WhatsApp
                </button>
                <button class="bg-primary text-on-primary px-6 py-3 rounded-xl flex items-center gap-2 hover:opacity-90 transition-opacity font-button text-button shadow-lg shadow-primary/20">
                    <span class="material-symbols-outlined text-[18px]" data-icon="print">print</span>
                    Imprimir Factura
                </button>
            </div>
        </div>
        <!-- Invoice Canvas -->
        <div class="invoice-paper rounded-2xl border border-rose-50 p-12 relative overflow-hidden">
            <!-- Decorative Bloom -->
            <div class="absolute -top-24 -right-24 w-64 h-64 bg-primary-container/10 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -left-24 w-64 h-64 bg-secondary-container/10 rounded-full blur-3xl"></div>
            <div class="relative z-10">
                <!-- Invoice Header -->
                <div class="flex justify-between items-start mb-16">
                    <div class="flex flex-col gap-4">
                        <span class="text-3xl italic font-serif text-rose-500 tracking-[0.25em]">LUMINA</span>
                        <div class="mt-4">
                            <p class="font-label-caps text-label-caps text-outline mb-1 uppercase">Factura de Venta</p>
                            <p class="font-title-sm text-title-sm text-on-background">#INV-2024-0892</p>
                            <p class="font-body-md text-body-md text-outline">Fecha: 24 de Octubre, 2023</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="font-label-caps text-label-caps text-outline mb-2 uppercase">Datos del Cliente</p>
                        <h3 class="font-title-sm text-title-sm text-primary">Isabella Montgomery</h3>
                        <p class="font-body-md text-body-md text-secondary">isabella.m@example.com</p>
                        <p class="font-body-md text-body-md text-secondary">+34 612 345 678</p>
                        <p class="font-body-md text-body-md text-secondary">Barcelona, España</p>
                    </div>
                </div>
                <!-- Product Table -->
                <div class="w-full mb-12">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-rose-100">
                                <th class="py-4 font-label-caps text-label-caps text-outline uppercase">Descripción del Producto</th>
                                <th class="py-4 font-label-caps text-label-caps text-outline uppercase text-center">Cant.</th>
                                <th class="py-4 font-label-caps text-label-caps text-outline uppercase text-right">Unitario</th>
                                <th class="py-4 font-label-caps text-label-caps text-outline uppercase text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="text-on-background">
                            <tr class="border-b border-rose-50/50">
                                <td class="py-6">
                                    <div class="flex items-center gap-4">
                                        <div class="w-12 h-12 rounded-lg bg-tertiary-fixed flex items-center justify-center overflow-hidden">
                                            <img alt="Fragrance bottle" class="w-full h-full object-cover" data-alt="A luxurious glass perfume bottle with a soft gold cap, set against a minimalist cream background with soft, diffused sunlight casting gentle shadows. The bottle is elegantly simple, reflecting a sophisticated and luminous brand identity consistent with high-end fragrance boutiques. The lighting is warm and ethereal, highlighting the liquid's clarity." src="https://lh3.googleusercontent.com/aida-public/AB6AXuDJxTL-w_cZVMSvru6A1OUzxgZMZDygpLaAEaEzqAKbP-4mi-QiyhSYhPKHtmUw_HxDqROCNVa3AUtFJGFfR0oqvpykc8lPwsuATvueSeAkDwy5VwVpTGfhMdUQSkcY2rzDLIzLhp1ta5jPx9yPvmVzFjBMFBWahs4jYnuu-KeMaatmH5txzI5mlPfR_eadlBMD6dlVRn8IagjYzXkRXP7uRtPru3uBgWre7APkjiyG_wG6aUmkP6a6i6GuedSf3KSMMiZgNP6aGE_Y" />
                                        </div>
                                        <div>
                                            <p class="font-serif font-medium text-body-lg">Velvet Peony Eau de Parfum</p>
                                            <p class="text-label-caps text-outline uppercase">50ml • Floral Notes</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-6 text-center font-body-md text-secondary">1</td>
                                <td class="py-6 text-right font-body-md text-secondary">€125.00</td>
                                <td class="py-6 text-right font-title-sm text-primary">€125.00</td>
                            </tr>
                            <tr class="border-b border-rose-50/50">
                                <td class="py-6">
                                    <div class="flex items-center gap-4">
                                        <div class="w-12 h-12 rounded-lg bg-secondary-container flex items-center justify-center overflow-hidden">
                                            <img alt="Aromatic candle" class="w-full h-full object-cover" data-alt="A premium scented candle in a frosted white glass jar, topped with a wooden lid, placed on a smooth marble surface. The atmosphere is serene and spa-like, with soft pink floral petals scattered nearby. High-key lighting emphasizes a clean, modern aesthetic with feminine pastel tones and delicate textures, reflecting a luxury lifestyle brand." src="https://lh3.googleusercontent.com/aida-public/AB6AXuCCM46biOTE5TiOcYbbfhJy-hYdkfkJnPXgoBCxH_Ec053OEIwZRHmuwWXVB7YmasJZO_Mw7LWkzA4Z4afYBrjzG8GxKARf5hwqphKtO4P-n2-xGrTzFitI2FHbPUAZcCBmZmVQvSZGGP3pZTgJPCokIr8UvlmQsZeFqHE8Cncr8lwfAwd3ewJ8D1xUS4SwXxDAKuDCv3fcwcjQWzJuqzIIM7GB1hMNumnBCyPHAlds6vO4NA2oxew6XjDxzhcSH27anyDvB6SOYo61" />
                                        </div>
                                        <div>
                                            <p class="font-serif font-medium text-body-lg">Midnight Jasmine Candle</p>
                                            <p class="text-label-caps text-outline uppercase">250g • Relaxing Aromas</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-6 text-center font-body-md text-secondary">2</td>
                                <td class="py-6 text-right font-body-md text-secondary">€45.00</td>
                                <td class="py-6 text-right font-title-sm text-primary">€90.00</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <!-- Totals Section -->
                <div class="flex justify-end">
                    <div class="w-72 space-y-4">
                        <div class="flex justify-between items-center text-secondary">
                            <span class="font-body-md">Subtotal</span>
                            <span class="font-body-md">€215.00</span>
                        </div>
                        <div class="flex justify-between items-center text-secondary">
                            <span class="font-body-md">Impuestos (21%)</span>
                            <span class="font-body-md">€45.15</span>
                        </div>
                        <div class="pt-4 border-t border-rose-100 flex justify-between items-center">
                            <span class="font-serif text-title-sm text-primary font-bold">Total General</span>
                            <span class="font-serif text-title-sm text-primary font-bold">€260.15</span>
                        </div>
                    </div>
                </div>
                <!-- Footer Note -->
                <div class="mt-20 pt-8 border-t border-rose-50 text-center">
                    <p class="font-serif italic text-body-md text-outline">Gracias por elegir LUMINA. Tu esencia, nuestra pasión.</p>
                    <p class="text-label-caps text-outline mt-2 uppercase tracking-widest text-[10px]">Lumina Fragrances S.A. • NIF: B12345678 • www.luminafragrance.com</p>
                </div>
            </div>
        </div>
        <!-- Bottom Actions -->
        <div class="mt-10 flex justify-center">
            <button class="flex items-center gap-2 text-primary font-button hover:underline group">
                <span class="material-symbols-outlined transition-transform group-hover:-translate-x-1" data-icon="arrow_back">arrow_back</span>
                Regresar al listado de ventas
            </button>
        </div>
        <!-- Floating Action Button for New Sale -->
        <button class="fixed bottom-10 right-10 w-16 h-16 rounded-full bg-primary text-on-primary shadow-2xl shadow-primary/40 flex items-center justify-center hover:scale-110 active:scale-95 transition-all z-50 group">
            <span class="material-symbols-outlined text-[32px]" data-icon="add_shopping_cart">add_shopping_cart</span>
            <span class="absolute right-full mr-4 bg-white px-4 py-2 rounded-lg text-primary font-button shadow-lg opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap pointer-events-none">Nueva Venta</span>
        </button>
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