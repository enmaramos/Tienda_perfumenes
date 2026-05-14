<!DOCTYPE html>

<html class="light" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap"
        rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,400;0,500;0,600;0,700;1,400&amp;family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap"
        rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap"
        rel="stylesheet" />
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        .hide-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .hide-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "on-tertiary-fixed-variant": "#4f4538",
                        "on-primary": "#ffffff",
                        "on-surface": "#1a1c1c",
                        "secondary-fixed-dim": "#abcbdd",
                        "on-secondary-container": "#4a6878",
                        "on-secondary-fixed": "#001f2b",
                        "surface-dim": "#dadada",
                        "on-secondary": "#ffffff",
                        "error-container": "#ffdad6",
                        "surface": "#f9f9f9",
                        "error": "#ba1a1a",
                        "on-surface-variant": "#504444",
                        "on-tertiary-container": "#605647",
                        "secondary-container": "#c7e7fa",
                        "surface-container-low": "#f3f3f4",
                        "on-primary-container": "#734e4e",
                        "outline-variant": "#d4c2c2",
                        "surface-variant": "#e2e2e2",
                        "surface-container": "#eeeeee",
                        "on-error-container": "#93000a",
                        "primary": "#7b5455",
                        "surface-container-highest": "#e2e2e2",
                        "on-tertiary-fixed": "#221a0f",
                        "surface-bright": "#f9f9f9",
                        "inverse-surface": "#2f3131",
                        "background": "#f9f9f9",
                        "tertiary-container": "#daccba",
                        "primary-fixed-dim": "#ecbaba",
                        "outline": "#827473",
                        "on-primary-fixed-variant": "#613d3e",
                        "on-secondary-fixed-variant": "#2c4b59",
                        "on-tertiary": "#ffffff",
                        "secondary-fixed": "#c7e7fa",
                        "on-background": "#1a1c1c",
                        "inverse-on-surface": "#f0f1f1",
                        "inverse-primary": "#ecbaba",
                        "tertiary-fixed-dim": "#d2c4b2",
                        "tertiary-fixed": "#efe0cd",
                        "surface-container-lowest": "#ffffff",
                        "primary-container": "#f4c2c2",
                        "surface-tint": "#7b5455",
                        "on-primary-fixed": "#2f1314",
                        "secondary": "#446272",
                        "primary-fixed": "#ffdad9",
                        "on-error": "#ffffff",
                        "surface-container-high": "#e8e8e8",
                        "tertiary": "#675d4e"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "margin-mobile": "20px",
                        "stack-lg": "48px",
                        "section-padding": "64px",
                        "stack-sm": "8px",
                        "gutter": "16px",
                        "unit": "4px",
                        "stack-md": "24px"
                    },
                    "fontFamily": {
                        "title-sm": ["Noto Serif"],
                        "label-caps": ["Plus Jakarta Sans"],
                        "display-lg": ["Noto Serif"],
                        "body-lg": ["Plus Jakarta Sans"],
                        "body-md": ["Plus Jakarta Sans"],
                        "headline-md": ["Noto Serif"],
                        "button": ["Plus Jakarta Sans"]
                    },
                    "fontSize": {
                        "title-sm": ["20px", { "lineHeight": "1.4", "fontWeight": "500" }],
                        "label-caps": ["12px", { "lineHeight": "1", "letterSpacing": "0.1em", "fontWeight": "700" }],
                        "display-lg": ["40px", { "lineHeight": "1.2", "letterSpacing": "-0.02em", "fontWeight": "600" }],
                        "body-lg": ["18px", { "lineHeight": "1.6", "fontWeight": "400" }],
                        "body-md": ["16px", { "lineHeight": "1.6", "fontWeight": "400" }],
                        "headline-md": ["28px", { "lineHeight": "1.3", "fontWeight": "500" }],
                        "button": ["14px", { "lineHeight": "1", "letterSpacing": "0.02em", "fontWeight": "600" }]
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

<body class="bg-background text-on-background font-body-md min-h-screen">
    <!-- TopAppBar -->
    <header
        class="fixed top-0 left-0 w-full z-50 flex justify-between items-center px-6 h-16 bg-white/80 dark:bg-stone-950/80 backdrop-blur-md border-b border-rose-50 dark:border-stone-900 shadow-sm shadow-rose-100/20">
        <div class="flex items-center">
            <img src="rosa_sin_fondo.png" alt="Logo" class="h-8 w-auto">
        </div>
        <div class="text-2xl font-serif tracking-widest text-rose-400 dark:text-rose-200">LUMINA</div>
        <div class="flex items-center"> <span
                class="material-symbols-outlined text-rose-300 dark:text-rose-200 cursor-pointer">shopping_bag</span>
        </div>
    </header>
    <main class="pt-20 pb-24 px-5">
        <!-- Search & Filter Section -->
        <section class="mb-8">
            <div class="relative group">
                <input
                    class="w-full bg-surface-container-lowest border border-outline-variant rounded-xl py-4 px-12 focus:ring-2 focus:ring-primary-container focus:border-primary outline-none transition-all font-body-md text-on-surface"
                    placeholder="Search your signature scent..." type="text" />
                <span
                    class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline">search</span>
                <span
                    class="material-symbols-outlined absolute right-4 top-1/2 -translate-y-1/2 text-outline cursor-pointer">tune</span>
            </div>
            <!-- Category Chips -->
            <div class="flex gap-3 mt-6 overflow-x-auto hide-scrollbar py-2">
                <button
                    class="whitespace-nowrap px-6 py-2 rounded-full bg-primary text-on-primary font-button text-button shadow-md">All
                    Fragrances</button>

                <button
                    class="whitespace-nowrap px-6 py-2 rounded-full bg-surface-container-high text-on-surface-variant font-button text-button hover:bg-secondary-container transition-colors">Nuevos</button>
                <button
                    class="whitespace-nowrap px-6 py-2 rounded-full bg-surface-container-high text-on-surface-variant font-button text-button hover:bg-secondary-container transition-colors">Destacados</button>
                <button
                    class="whitespace-nowrap px-6 py-2 rounded-full bg-surface-container-high text-on-surface-variant font-button text-button hover:bg-secondary-container transition-colors">Florales</button>
                <button
                    class="whitespace-nowrap px-6 py-2 rounded-full bg-surface-container-high text-on-surface-variant font-button text-button hover:bg-secondary-container transition-colors">Cítricos</button>
                <button
                    class="whitespace-nowrap px-6 py-2 rounded-full bg-surface-container-high text-on-surface-variant font-button text-button hover:bg-secondary-container transition-colors">Amaderados</button>
            </div>
        </section>
        <!-- Catalog Header -->
        <div class="flex justify-between items-baseline mb-6">
            <h2 class="font-headline-md text-headline-md text-on-surface">The Collection</h2>
            <span class="font-label-caps text-label-caps text-outline uppercase">24 Products</span>
        </div>
        <!-- Product Grid (2-column mobile masonry style) -->
        <div class="grid grid-cols-2 gap-x-4 gap-y-8">
            <!-- Product Card 1 -->
            <div class="flex flex-col group">
                <div
                    class="relative aspect-[3/4] rounded-2xl overflow-hidden bg-tertiary-container/30 mb-3 shadow-sm group-hover:shadow-xl transition-shadow duration-500">
                    <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                        data-alt="A luxury glass perfume bottle with a golden cap sits on a polished marble surface. Soft sunlight filters through a sheer curtain, creating elegant shadows. The background features a minimalist cream-toned wall and a single sprig of dried lavender. The overall aesthetic is high-end editorial and luminous."
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuCkClcwIHgG8_VqJ9M8TexarykdeIv1SzBdmLoYFsnocVSM_bZFqIC6VhU3AE6o7PGLw_jEAvkyH97pPuejGDrQMqeBaM58gldNPOhOAbnLNZj_ygsjGpA5YASaQsAAXOsVKVvuT3-jFM4jErpD-YS3YYuCafuIbieAwmEu68Lj_ucmyWowVCCzcwsWylfun10dI0wMdD8z4ta9ZEe6PrYd8PKCCGaD2L27RBCw2u1nnlS8GZbsjRkddYPlNCK_D3MbT34rcwvePwBB" />
                    <div class="absolute top-3 left-3">
                        <span
                            class="bg-white/90 backdrop-blur px-2 py-1 rounded-md font-label-caps text-[10px] text-primary">BESTSELLER</span>
                    </div>
                </div>
                <div class="px-1">
                    <span class="font-label-caps text-[10px] text-outline uppercase tracking-widest">Chanel</span>
                    <h3 class="font-title-sm text-[16px] text-on-surface mt-1 leading-tight">N°5 Eau de Parfum</h3>
                    <div class="flex items-center gap-1 mt-1">
                        <span class="font-body-md text-primary font-semibold">$145.00</span>
                    </div>
                    <a class="mt-3 flex items-center justify-center gap-2 w-full py-2 bg-[#25D366] hover:bg-[#128C7E] text-white rounded-lg font-button text-[12px] transition-all active:scale-95"
                        href="https://wa.me/1234567890?text=Hola,%20me%20gustaría%20pedir%20el%20Chanel%20N°5%20Eau%20de%20Parfum">
                        <span class="material-symbols-outlined text-[18px]">chat</span>
                        Pedir por WhatsApp
                    </a>
                </div>
            </div>
            <!-- Product Card 2 -->
            <div class="flex flex-col group mt-4">
                <div
                    class="relative aspect-[3/4] rounded-2xl overflow-hidden bg-tertiary-container/30 mb-3 shadow-sm group-hover:shadow-xl transition-shadow duration-500">
                    <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                        data-alt="A sleek, modern square perfume bottle with a minimalist black label is placed amidst fresh citrus fruits and sliced lemons on a clean white linen surface. Bright, high-key natural lighting emphasizes the freshness of the scene. The color palette is dominated by whites, vibrant yellows, and soft greys, evoking a revitalizing and clean atmosphere."
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuAunsMzUMrOW4OAiOeDP5R_rr5FGKYID1IgWsA3Ek1JFZC0zUXQxyOrq8s7cWpb6rfFUwmziWvY2rAYSp13FE-mX9ECEjve9DxsEJk4_TTVv3re9ynnqakSYWJy4YSpdvVO-g0P8u1AonYi8ngcvLGxa4umNxWlTT3pE4FK6DXABDgmB5VlWV6uofC1vgEDhzcLKVPNkMiyZ2E8aWcSIv1y0yRJEX9-CjSmB4f0Kj83umK-8XxkNQt3p04HIoMgPtpVqFRCixw7pXyt" />
                </div>
                <div class="px-1">
                    <span class="font-label-caps text-[10px] text-outline uppercase tracking-widest">Dior</span>
                    <h3 class="font-title-sm text-[16px] text-on-surface mt-1 leading-tight">Sauvage Elixir</h3>
                    <div class="flex items-center gap-1 mt-1">
                        <span class="font-body-md text-primary font-semibold">$120.00</span>
                    </div>
                    <a class="mt-3 flex items-center justify-center gap-2 w-full py-2 bg-[#25D366] hover:bg-[#128C7E] text-white rounded-lg font-button text-[12px] transition-all active:scale-95"
                        href="https://wa.me/1234567890?text=Hola,%20me%20gustaría%20pedir%20el%20Dior%20Sauvage%20Elixir">
                        <span class="material-symbols-outlined text-[18px]">chat</span>
                        Pedir por WhatsApp
                    </a>
                </div>
            </div>
            <!-- Product Card 3 -->
            <div class="flex flex-col group -mt-4">
                <div
                    class="relative aspect-[3/4] rounded-2xl overflow-hidden bg-tertiary-container/30 mb-3 shadow-sm group-hover:shadow-xl transition-shadow duration-500">
                    <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                        data-alt="An amber-colored perfume bottle with an ornate cap rests on a piece of dark, textured sandalwood. The background is a soft-focus forest floor at twilight, with warm golden light peeking through branches. The mood is deep, mysterious, and earthy, featuring a palette of rich browns, warm golds, and deep forest greens."
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuCYhhnLFITK8MalWLxiEAT7kMke-SZzBnK4xiQz3ut66qjw_NNVXvPtSQaGS6o1DItRRCthUjcwrw7xHhnjid2yEW6Vq_P6SuDXv6qx6V-l96HFh4mPmq_ykeZ9lyGFHKHezlJk5UCTZztZI3dm9jRPsRWdf_n9hHaLuhe3nxozA4JI2uSBRO4G17e8Pt9ikbn8QyqkGyAJcs1vfb6TnGxdvpuFOkJWqQt3GqWflKtdoXXo7_CBODycWj7cuDad0zaeHe8zSBaFdYMg" />
                </div>
                <div class="px-1">
                    <span class="font-label-caps text-[10px] text-outline uppercase tracking-widest">Tom Ford</span>
                    <h3 class="font-title-sm text-[16px] text-on-surface mt-1 leading-tight">Oud Wood</h3>
                    <div class="flex items-center gap-1 mt-1">
                        <span class="font-body-md text-primary font-semibold">$185.00</span>
                    </div>
                    <a class="mt-3 flex items-center justify-center gap-2 w-full py-2 bg-[#25D366] hover:bg-[#128C7E] text-white rounded-lg font-button text-[12px] transition-all active:scale-95"
                        href="https://wa.me/1234567890?text=Hola,%20me%20gustaría%20pedir%20el%20Tom%20Ford%20Oud%20Wood">
                        <span class="material-symbols-outlined text-[18px]">chat</span>
                        Pedir por WhatsApp
                    </a>
                </div>
            </div>
            <!-- Product Card 4 -->
            <div class="flex flex-col group">
                <div
                    class="relative aspect-[3/4] rounded-2xl overflow-hidden bg-tertiary-container/30 mb-3 shadow-sm group-hover:shadow-xl transition-shadow duration-500">
                    <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                        data-alt="A delicate pink perfume bottle with a floral design on the glass is surrounded by fresh pink roses and soft petals. The setting is a bright, airy morning terrace with diffused sunlight creating a dreamlike, romantic atmosphere. The palette is a soft gradient of blush pink, creamy whites, and pale sage greens."
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuBHjJHMAhDB9ghYlyRDwLsgoJi0u6U8eDkby_ApfrB620aiwkcu1NyZhowYQE5V0tTKga18RCy84OesC7wk64JyXwdIm7W8xLHRtqabpJU5UWYLA6-8oEEd7zaeEZkIk8ugv_5kV6DwiQAlL2docv2Qvc_XEzpquMFIGast-rQropZvPTLpbQdJQjn_gi0ONORvOF1Afhnw6bCgTp7hGhFc3N4M6yQ8dtS92SYPf43yjwvMEZe3HnkIbavuYpf8o4_7n5sQkM1vh9Ii" />
                </div>
                <div class="px-1">
                    <span class="font-label-caps text-[10px] text-outline uppercase tracking-widest">Gucci</span>
                    <h3 class="font-title-sm text-[16px] text-on-surface mt-1 leading-tight">Flora Gorgeous Gardenia
                    </h3>
                    <div class="flex items-center gap-1 mt-1">
                        <span class="font-body-md text-primary font-semibold">$135.00</span>
                    </div>
                    <a class="mt-3 flex items-center justify-center gap-2 w-full py-2 bg-[#25D366] hover:bg-[#128C7E] text-white rounded-lg font-button text-[12px] transition-all active:scale-95"
                        href="https://wa.me/1234567890?text=Hola,%20me%20gustaría%20pedir%20el%20Gucci%20Flora">
                        <span class="material-symbols-outlined text-[18px]">chat</span>
                        Pedir por WhatsApp
                    </a>
                </div>
            </div>
        </div>
        <!-- Pagination or Load More -->
        <div class="mt-12 flex flex-col items-center gap-4">
            <button
                class="px-10 py-3 rounded-full border border-primary text-primary font-button hover:bg-primary-container/10 transition-all">Explore
                More</button>
            <p class="text-[12px] text-outline font-label-caps uppercase tracking-wider">Showing 4 of 24 results</p>
        </div>
    </main>
    <!-- BottomNavBar -->
    <nav
        class="fixed bottom-0 left-0 w-full z-50 flex justify-around items-center px-4 py-3 pb-safe bg-white/90 dark:bg-stone-950/90 backdrop-blur-xl border-t border-rose-50 dark:border-stone-900 shadow-[0_-4px_20px_rgba(244,194,194,0.15)] rounded-t-2xl">
        <a class="flex flex-col items-center justify-center text-stone-400 dark:text-stone-600 hover:text-rose-300"
            href="inicio">
            <span class="material-symbols-outlined">home</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">Home</span>
        </a>
        <a class="flex flex-col items-center justify-center text-rose-400 dark:text-rose-300 scale-110 transition-transform"
            href="catalogo">
            <span class="material-symbols-outlined">auto_stories</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">Catalog</span>
        </a>
        <a class="flex flex-col items-center justify-center text-stone-400 dark:text-stone-600 hover:text-rose-300"
            href="contacto">
            <span class="material-symbols-outlined">contact_support</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">Contact</span>
        </a>
        <!--- <a class="flex flex-col items-center justify-center text-stone-400 dark:text-stone-600 hover:text-rose-300"
            href="https://wa.me/1234567890">
            <span class="material-symbols-outlined">chat</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">WhatsApp</span>
        </a>-->
    </nav>
</body>

</html>