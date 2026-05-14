<!DOCTYPE html>

<html class="light" lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <link
        href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,400;0,500;0,600;1,400&amp;family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap"
        rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap"
        rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap"
        rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>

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
                }
            }
        }
    </script>
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        .scrollbar-hide::-webkit-scrollbar {
            display: none;
        }

        .scrollbar-hide {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
    <style>
        body {
            min-height: max(884px, 100dvh);
        }
    </style>
</head>

<body
    class="bg-background text-on-surface font-body-md selection:bg-primary-container selection:text-on-primary-container">
    <!-- TopAppBar -->
    <header
        class="fixed top-0 left-0 w-full z-50 flex justify-between items-center px-6 h-16 bg-white/80 dark:bg-stone-950/80 backdrop-blur-md border-b border-rose-50 dark:border-stone-900 shadow-sm shadow-rose-100/20">
        <div class="flex items-center">
            <img src="rosa_sin_fondo.png" alt="Logo" class="h-8 w-auto">
        </div>
        <h1 class="text-2xl font-serif tracking-widest text-rose-400 dark:text-rose-200 uppercase">LUMINA</h1>
        <div class="flex items-center"> <span
                class="material-symbols-outlined text-rose-300 dark:text-rose-200 cursor-pointer">shopping_bag</span>
        </div>
    </header>
    <main class="pt-24 pb-32 px-margin-mobile max-w-2xl mx-auto space-y-stack-lg">
        <!-- Hero Section -->
        <section class="text-center space-y-unit">
            <p class="font-label-caps text-label-caps text-primary tracking-widest uppercase mb-2">Connect With Us</p>
            <h2 class="font-display-lg text-display-lg text-on-surface leading-tight">Get in Touch</h2>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-sm mx-auto mt-4">We'd love to help you
                find your signature scent or answer any questions about our collection.</p>
        </section>
        <!-- Map Placeholder Section -->
        <section
            class="relative h-64 w-full rounded-xl overflow-hidden shadow-sm shadow-rose-100/20 border border-rose-50">
            <div class="absolute inset-0 bg-secondary-container flex items-center justify-center">
                <img class="w-full h-full object-cover mix-blend-overlay opacity-60"
                    data-alt="A stylized, minimalist architectural map view of a high-end shopping district in Paris. The aesthetic is clean and bright with soft pastel pink and light blue color overlays. The map features elegant, thin lines and delicate typography for street names, maintaining a luminous and sophisticated brand identity consistent with luxury perfume branding."
                    data-location="Paris, France"
                    src="https://lh3.googleusercontent.com/aida-public/AB6AXuDwQd54gkzMdAP9mbUvgf43YakBd9HQhYL_ljDsDowDNJn2D7RqBCpuKpATYGjfQOo8p3KlhWAZTDe9SQhTCNnWkND1ttr58-3w3H1PZQwZfRZLsf3-bCF4jHbqewgUrXrVZOlkVIAPab2ZGMlWB40ntaImFrcyvWVLr2oKb77OOPRODRDEQkXJNfr_g2893sWusf7OpPWXePpVZEQZ373e8qg-Vz4foHC-6bUElEbrJK-7o5AqejtLa99B7WI_mDe5ye321Cw00Gif" />
                <div class="absolute inset-0 flex items-center justify-center">
                    <div
                        class="bg-white/90 backdrop-blur-md p-4 rounded-full shadow-lg border border-primary-container">
                        <span class="material-symbols-outlined text-primary text-3xl" data-icon="location_on"
                            style="font-variation-settings: 'FILL' 1;">location_on</span>
                    </div>
                </div>
            </div>
            <div
                class="absolute bottom-4 left-4 right-4 bg-white/90 backdrop-blur-md p-4 rounded-lg border border-rose-50 flex items-start gap-3">
                <span class="material-symbols-outlined text-primary mt-0.5" data-icon="apartment">apartment</span>
                <div>
                    <p class="font-title-sm text-title-sm text-on-surface">Flagship Boutique</p>
                    <p class="font-body-md text-body-md text-on-surface-variant text-sm">124 Rue de Rivoli, 75001 Paris,
                        France</p>
                </div>
            </div>
        </section>
        <!-- Contact Info Cards (Bento Style) -->
        <section class="grid grid-cols-1 md:grid-cols-2 gap-gutter">
            <div class="p-6 bg-surface-container-lowest rounded-xl border border-rose-50 shadow-sm flex flex-col gap-2">
                <span class="material-symbols-outlined text-secondary text-2xl" data-icon="mail">mail</span>
                <h3 class="font-title-sm text-title-sm mt-2">Email Us</h3>
                <p class="font-body-md text-body-md text-on-surface-variant">concierge@lumina-fragrance.com</p>
            </div>
            <div class="p-6 bg-surface-container-lowest rounded-xl border border-rose-50 shadow-sm flex flex-col gap-2">
                <span class="material-symbols-outlined text-secondary text-2xl" data-icon="call">call</span>
                <h3 class="font-title-sm text-title-sm mt-2">Call Us</h3>
                <p class="font-body-md text-body-md text-on-surface-variant">+33 1 42 60 00 00</p>
            </div>
        </section>
        <!-- WhatsApp CTA -->
        <section>
            <a class="group relative flex items-center justify-between p-6 bg-primary-container text-on-primary-container rounded-xl shadow-lg shadow-rose-100/30 transition-all hover:scale-[1.02] active:scale-95"
                href="#">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-white/30 rounded-full flex items-center justify-center">
                        <span class="material-symbols-outlined text-3xl" data-icon="chat"
                            style="font-variation-settings: 'FILL' 1;">chat</span>
                    </div>
                    <div>
                        <p class="font-label-caps text-[10px] tracking-widest uppercase opacity-80">Instant Assistance
                        </p>
                        <p class="font-title-sm text-title-sm">Chat via WhatsApp</p>
                    </div>
                </div>
                <span class="material-symbols-outlined transition-transform group-hover:translate-x-1"
                    data-icon="arrow_forward">arrow_forward</span>
            </a>
        </section>
        <!-- Contact Form -->
        <section class="space-y-stack-md bg-tertiary-fixed/20 p-8 rounded-2xl border border-tertiary-container/30">
            <div class="space-y-unit">
                <h3 class="font-headline-md text-headline-md text-on-surface">Send a Message</h3>
                <p class="font-body-md text-body-md text-on-surface-variant">Fill out the form below and we'll get back
                    to you within 24 hours.</p>
            </div>
            <form class="space-y-4">
                <div class="space-y-1">
                    <label class="font-label-caps text-[10px] text-primary ml-1">Full Name</label>
                    <input
                        class="w-full bg-white border-none rounded-lg p-4 focus:ring-2 focus:ring-primary-container shadow-sm font-body-md"
                        placeholder="Your name" type="text" />
                </div>
                <div class="space-y-1">
                    <label class="font-label-caps text-[10px] text-primary ml-1">Email Address</label>
                    <input
                        class="w-full bg-white border-none rounded-lg p-4 focus:ring-2 focus:ring-primary-container shadow-sm font-body-md"
                        placeholder="hello@example.com" type="email" />
                </div>
                <div class="space-y-1">
                    <label class="font-label-caps text-[10px] text-primary ml-1">Your Inquiry</label>
                    <textarea
                        class="w-full bg-white border-none rounded-lg p-4 focus:ring-2 focus:ring-primary-container shadow-sm font-body-md resize-none"
                        placeholder="How can we help you today?" rows="4"></textarea>
                </div>
                <button
                    class="w-full bg-primary text-on-primary py-4 rounded-full font-button text-button shadow-md hover:shadow-lg transition-all active:scale-95"
                    type="submit">
                    Send Message
                </button>
            </form>
        </section>
        <!-- Socials Footer -->
        <section class="text-center space-y-4 pt-4">
            <div class="flex justify-center gap-6">
                <span class="material-symbols-outlined text-primary cursor-pointer hover:scale-110 transition-transform"
                    data-icon="brand_awareness">brand_awareness</span>
                <span class="material-symbols-outlined text-primary cursor-pointer hover:scale-110 transition-transform"
                    data-icon="photo_camera">photo_camera</span>
                <span class="material-symbols-outlined text-primary cursor-pointer hover:scale-110 transition-transform"
                    data-icon="video_library">video_library</span>
            </div>
            <p class="font-label-caps text-[10px] text-stone-400 tracking-widest uppercase">© 2024 LUMINA FRAGRANCE
                HOUSE</p>
        </section>
    </main>
    <!-- BottomNavBar -->
    <nav
        class="fixed bottom-0 left-0 w-full z-50 flex justify-around items-center px-4 py-3 pb-safe bg-white/90 dark:bg-stone-950/90 backdrop-blur-xl border-t border-rose-50 dark:border-stone-900 shadow-[0_-4px_20px_rgba(244,194,194,0.15)] rounded-t-2xl">
        <a class="flex flex-col items-center justify-center text-stone-400 dark:text-stone-600 hover:text-rose-300"
            href="inicio">
            <span class="material-symbols-outlined" data-icon="home">home</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">Home</span>
        </a>
        <a class="flex flex-col items-center justify-center text-stone-400 dark:text-stone-600 hover:text-rose-300"
            href="catalogo">
            <span class="material-symbols-outlined" data-icon="auto_stories">auto_stories</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">Catalog</span>
        </a>
        <a class="flex flex-col items-center justify-center text-rose-400 dark:text-rose-300 scale-110 transition-transform"
            href="contacto">
            <span class="material-symbols-outlined" data-icon="contact_support"
                style="font-variation-settings: 'FILL' 1;">contact_support</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">Contact</span>
        </a>
        <!----  <a class="flex flex-col items-center justify-center text-stone-400 dark:text-stone-600 hover:text-rose-300"
            href="#">
            <span class="material-symbols-outlined" data-icon="chat">chat</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">WhatsApp</span>
        </a>-->
    </nav>
</body>

</html>