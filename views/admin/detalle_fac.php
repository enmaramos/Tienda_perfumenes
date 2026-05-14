<!DOCTYPE html>

<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;family=Noto+Serif:ital,wght@0,400;0,500;0,600;1,400&amp;family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 300, 'GRAD' 0, 'opsz' 24;
        }

        .glass-panel {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
    </style>
           
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "on-secondary-fixed-variant": "#2c4b59",
                        "inverse-primary": "#ecbaba",
                        "primary-container": "#f4c2c2",
                        "error-container": "#ffdad6",
                        "secondary-fixed-dim": "#abcbdd",
                        "on-secondary": "#ffffff",
                        "tertiary-fixed-dim": "#d2c4b2",
                        "tertiary": "#675d4e",
                        "on-primary-container": "#734e4e",
                        "surface-container-low": "#f3f3f4",
                        "on-tertiary-fixed": "#221a0f",
                        "on-primary-fixed-variant": "#613d3e",
                        "on-background": "#1a1c1c",
                        "secondary-container": "#c7e7fa",
                        "surface-container-highest": "#e2e2e2",
                        "on-primary": "#ffffff",
                        "secondary": "#446272",
                        "primary": "#7b5455",
                        "error": "#ba1a1a",
                        "secondary-fixed": "#c7e7fa",
                        "on-surface-variant": "#504444",
                        "on-primary-fixed": "#2f1314",
                        "tertiary-fixed": "#efe0cd",
                        "on-secondary-container": "#4a6878",
                        "primary-fixed": "#ffdad9",
                        "on-tertiary": "#ffffff",
                        "primary-fixed-dim": "#ecbaba",
                        "on-secondary-fixed": "#001f2b",
                        "outline-variant": "#d4c2c2",
                        "surface-container": "#eeeeee",
                        "inverse-surface": "#2f3131",
                        "surface-dim": "#dadada",
                        "surface-bright": "#f9f9f9",
                        "surface": "#f9f9f9",
                        "on-tertiary-fixed-variant": "#4f4538",
                        "on-tertiary-container": "#605647",
                        "inverse-on-surface": "#f0f1f1",
                        "on-error-container": "#93000a",
                        "on-error": "#ffffff",
                        "outline": "#827473",
                        "surface-variant": "#e2e2e2",
                        "on-surface": "#1a1c1c",
                        "background": "#f9f9f9",
                        "tertiary-container": "#daccba",
                        "surface-container-lowest": "#ffffff",
                        "surface-container-high": "#e8e8e8",
                        "surface-tint": "#7b5455"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "stack-md": "24px",
                        "section-padding": "64px",
                        "margin-mobile": "20px",
                        "stack-sm": "8px",
                        "stack-lg": "48px",
                        "gutter": "16px",
                        "unit": "4px"
                    },
                    "fontFamily": {
                        "button": ["Plus Jakarta Sans"],
                        "title-sm": ["Noto Serif"],
                        "body-lg": ["Plus Jakarta Sans"],
                        "label-caps": ["Plus Jakarta Sans"],
                        "body-md": ["Plus Jakarta Sans"],
                        "display-lg": ["Noto Serif"],
                        "headline-md": ["Noto Serif"]
                    },
                    "fontSize": {
                        "button": ["14px", {
                            "lineHeight": "1",
                            "letterSpacing": "0.02em",
                            "fontWeight": "600"
                        }],
                        "title-sm": ["20px", {
                            "lineHeight": "1.4",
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
                        "headline-md": ["28px", {
                            "lineHeight": "1.3",
                            "fontWeight": "500"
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
</head>

<body class="bg-background text-on-background min-h-screen font-body-md">
    <!-- Top Navigation Bar -->
    <header class="fixed top-0 w-full z-50 bg-white/80 dark:bg-stone-950/80 backdrop-blur-lg border-b border-orange-50/50 flex justify-between items-center px-6 h-16 shadow-[0_10px_30px_-15px_rgba(244,194,194,0.15)]">
        <div class="flex items-center gap-4">
            <button class="flex items-center justify-center w-10 h-10 rounded-full hover:bg-rose-50/50 transition-colors active:scale-95 duration-200">
                <span class="material-symbols-outlined text-primary">arrow_back</span>
            </button>
            <h1 class="font-serif italic text-2xl text-rose-400">Lumina</h1>
        </div>
        <div class="flex items-center gap-4">
            <span class="material-symbols-outlined text-rose-300">shopping_bag</span>
        </div>
    </header>
    <main class="pt-24 pb-32 px-margin-mobile max-w-4xl mx-auto">
        <!-- Invoice Header -->
        <section class="mb-stack-lg">
            <div class="flex flex-col md:flex-row md:justify-between md:items-end gap-4">
                <div>
                    <span class="font-label-caps text-primary tracking-widest uppercase mb-2 block">Detalle de Factura</span>
                    <h2 class="font-headline-md text-on-surface mb-1">#INV-2024-0892</h2>
                    <p class="font-body-md text-on-surface-variant">Emitida el 14 de Octubre, 2024</p>
                </div>
                <div class="flex flex-col items-start md:items-end">
                    <span class="bg-secondary-container text-on-secondary-container px-4 py-1.5 rounded-full font-label-caps text-[10px] tracking-widest uppercase flex items-center gap-2">
                        <span class="w-1.5 h-1.5 bg-secondary rounded-full"></span>
                        Pagada
                    </span>
                </div>
            </div>
        </section>
        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter">
            <!-- Left Column: Customer & Payment -->
            <div class="md:col-span-1 space-y-gutter">
                <!-- Customer Info -->
                <div class="bg-surface-container-lowest p-6 rounded-3xl border border-orange-50/50 shadow-sm">
                    <h3 class="font-label-caps text-primary mb-4">CLIENTE</h3>
                    <div class="space-y-4">
                        <div>
                            <p class="font-button text-[12px] text-stone-400 uppercase tracking-tight">Nombre</p>
                            <p class="font-title-sm text-on-surface">Elena Rodriguez</p>
                        </div>
                        <div>
                            <p class="font-button text-[12px] text-stone-400 uppercase tracking-tight">Correo</p>
                            <p class="font-body-md text-on-surface-variant">elena.r@example.com</p>
                        </div>
                        <div>
                            <p class="font-button text-[12px] text-stone-400 uppercase tracking-tight">Dirección</p>
                            <p class="font-body-md text-on-surface-variant">Calle de la Seda 12, Piso 4B<br />28001 Madrid, España</p>
                        </div>
                    </div>
                </div>
                <!-- Payment Method -->
                <div class="bg-tertiary-container/30 p-6 rounded-3xl border border-tertiary-container/50">
                    <h3 class="font-label-caps text-tertiary mb-4">MÉTODO DE PAGO</h3>
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-7 bg-white rounded flex items-center justify-center border border-stone-200">
                            <span class="material-symbols-outlined text-stone-600 text-[20px]" style="font-variation-settings: 'FILL' 1;">credit_card</span>
                        </div>
                        <div>
                            <p class="font-button text-on-tertiary-container text-[14px]">Mastercard •••• 8821</p>
                            <p class="text-[12px] text-tertiary/70">Autorización: #92011</p>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Right Column: Product Table -->
            <div class="md:col-span-2 space-y-gutter">
                <div class="bg-surface-container-lowest p-6 rounded-3xl border border-orange-50/50 shadow-sm">
                    <h3 class="font-label-caps text-primary mb-6">ARTÍCULOS</h3>
                    <div class="space-y-6">
                        <!-- Product Item 1 -->
                        <div class="flex items-center justify-between pb-4 border-b border-orange-50/50">
                            <div class="flex items-center gap-4">
                                <div class="w-16 h-16 rounded-2xl overflow-hidden bg-surface-container">
                                    <img alt="Aura Mist" class="w-full h-full object-cover" data-alt="Close up of a minimalist glass perfume bottle labeled Aura Mist, featuring a soft pink liquid inside. The lighting is ethereal and bright, highlighting the delicate textures of the glass against a clean, off-white background in a sophisticated editorial style." src="https://lh3.googleusercontent.com/aida-public/AB6AXuAOqIP0qwgVb423zSYwFqGTri4ZYHk5k7n3hOg15wgpOfz9gD8oPmZa5cfXCKnmGG1pbAZk96t1xynml72LiF0ktM7wX51SzicZ7QbGUPlUJl_E1gHg8LIuxbZYMclFwjGjDJz7J6AOEA8LCKN0xHOxsskWpPdBKI4w_lINrJ0TDpYB01TypxtwTtJIshVvidwICWNqKrfPsWXVOanLmsGWpYL5xmvZNW69TW5e5PJCuKNPh5hSrSWmN6r5j53S1NLXwic4nJyY56xE" />
                                </div>
                                <div>
                                    <h4 class="font-title-sm text-[16px]">Aura Mist</h4>
                                    <p class="text-stone-400 text-sm">Fragancia de día • 50ml</p>
                                    <p class="text-stone-400 text-sm">Cant: 1</p>
                                </div>
                            </div>
                            <p class="font-title-sm text-primary">€85.00</p>
                        </div>
                        <!-- Product Item 2 -->
                        <div class="flex items-center justify-between pb-4 border-b border-orange-50/50">
                            <div class="flex items-center gap-4">
                                <div class="w-16 h-16 rounded-2xl overflow-hidden bg-surface-container">
                                    <img alt="Essence de Rose" class="w-full h-full object-cover" data-alt="A luxurious perfume bottle titled Essence de Rose sits elegantly on a marble surface. The bottle is clear with a gold-trimmed cap, and the scent is a pale amber color. Soft-focus pink rose petals surround the base, creating a feminine and airy atmosphere under warm, diffused light." src="https://lh3.googleusercontent.com/aida-public/AB6AXuC9Dor04St-3LCi50Hc9i7yvWm1ma8uM310p76mdaqyQypidCr6ThBvUZ1vwx0j_QaoLinD53_sLcFWvqdSx_HUF8QYz-JerMNzOBDWxIsVZEDGz_q2Zkm-pV5mvZFjn7pYoR0aBLvgHF-NoH0JjE3o0umf-gzkB2gj1jaePlMI-WmO8vVz6UH_6wtrfzk6gadDY7n9ffGU4LHRo38A_TL1T9mlwHfhMHncpMxmqaPgSIqTIrwDPAHVlRUnvpOeXEwWtWahFtx1sufI" />
                                </div>
                                <div>
                                    <h4 class="font-title-sm text-[16px]">Essence de Rose</h4>
                                    <p class="text-stone-400 text-sm">Eau de Parfum • 30ml</p>
                                    <p class="text-stone-400 text-sm">Cant: 2</p>
                                </div>
                            </div>
                            <p class="font-title-sm text-primary">€130.00</p>
                        </div>
                    </div>
                    <!-- Financial Summary -->
                    <div class="mt-8 pt-6 space-y-3">
                        <div class="flex justify-between items-center text-on-surface-variant">
                            <span class="font-body-md">Subtotal</span>
                            <span class="font-body-md">€215.00</span>
                        </div>
                        <div class="flex justify-between items-center text-on-surface-variant">
                            <span class="font-body-md">IVA (21%)</span>
                            <span class="font-body-md">€45.15</span>
                        </div>
                        <div class="flex justify-between items-center text-on-surface-variant">
                            <span class="font-body-md">Envío</span>
                            <span class="font-body-md">Gratis</span>
                        </div>
                        <div class="pt-4 border-t border-stone-200 flex justify-between items-center">
                            <span class="font-headline-md text-on-surface">Total</span>
                            <span class="font-display-lg text-primary text-[32px]">€260.15</span>
                        </div>
                    </div>
                </div>
                <!-- Footer Action -->
                <div class="flex flex-col sm:flex-row gap-4 mt-6">
                    <button class="flex-1 bg-primary text-on-primary py-4 rounded-full font-button text-button shadow-lg shadow-primary-container hover:opacity-90 active:scale-95 transition-all flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">download</span>
                        Descargar PDF
                    </button>
                    <button class="flex-1 bg-surface-container-lowest border border-primary text-primary py-4 rounded-full font-button text-button hover:bg-rose-50/30 active:scale-95 transition-all flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">print</span>
                        Imprimir
                    </button>
                </div>
            </div>
        </div>
    </main>
  
</body>

</html>