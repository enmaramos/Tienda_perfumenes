<!DOCTYPE html>

<html class="light" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>LUMINA | Sophisticated Fragrances</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link
        href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,400;0,500;0,600;0,700;1,400&amp;family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap"
        rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap"
        rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap"
        rel="stylesheet" />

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
    <style>
        body {
            min-height: max(884px, 100dvh);
        }
    </style>
</head>

<body class="bg-background text-on-background font-body-md antialiased">
    <!-- Top App Bar (Shared Component Logic) -->
    <header
        class="fixed top-0 left-0 w-full z-50 flex justify-between items-center px-6 h-16 bg-white/80 dark:bg-stone-950/80 backdrop-blur-md border-b border-rose-50 dark:border-stone-900 shadow-sm shadow-rose-100/20">
        <div class="flex items-center">
            <img src="rosa_sin_fondo.png" alt="Logo" class="h-8 w-auto">
        </div>
        <h1 class="text-2xl font-serif tracking-widest text-rose-400 dark:text-rose-200">LUMINA</h1>
        <div class="flex items-center"> <span
                class="material-symbols-outlined text-rose-300 dark:text-rose-200 cursor-pointer">shopping_bag</span>
        </div>
    </header>
    <main class="pt-16 pb-24">
        <!-- Hero Section -->
        <section class="relative w-full overflow-hidden bg-surface-container-lowest">
            <div class="flex flex-col md:flex-row items-center">
                <div class="w-full md:w-1/2 relative h-[450px] md:h-[600px]">
                    <img alt="Hero Fragrance" class="w-full h-full object-cover"
                        data-alt="A luxurious aesthetic composition of high-end glass perfume bottles placed on a reflective marble surface. The scene is bathed in soft, diffused golden hour sunlight coming from a nearby window, creating long, elegant shadows. The color palette features warm creams, soft pinks, and gold accents, reflecting a sophisticated and luminous brand identity. The mood is serene, feminine, and high-fashion editorial."
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuD7DKPkYZ4DS_OyuwISUWHK-UaIVtjqrW4Bw9Qx-CmGISKcXkwUOY6Fms_HtyfKu1Z3YlAzxA04UJhnJoJTF91VugORKCnA9UgiMc415Nv6VAY6SAncu_R5wfH_KJ0rPH_xS8wsA0pO95QLwAinnLHFOCaIpZxxQlIx3jUS60Qt04Ezu8FQHm-vIrCx0mMpqLgtsJKnvDv-FI3YaY2UBH2MYJIpJ7meU2EUFtSoH7LISmTse9KFACtNouGT-7hKNNUr8kPRW30nrejK" />
                    <div class="absolute inset-0 bg-gradient-to-t from-background/40 to-transparent"></div>
                </div>
                <div
                    class="w-full md:w-1/2 px-margin-mobile py-stack-lg flex flex-col items-center md:items-start text-center md:text-left">
                    <span class="font-label-caps text-label-caps text-primary uppercase mb-stack-sm">Elegancia &amp;
                        Esencia</span>
                    <h2 class="font-display-lg text-display-lg text-primary mb-stack-md">Lumina Fragancias</h2>
                    <p class="font-body-lg text-body-lg text-on-surface-variant max-w-md mb-stack-lg leading-relaxed">
                        Somos una empresa liderada por mujeres apasionadas por el arte de la perfumería. Creemos que
                        cada fragancia es una extensión de tu personalidad única y luminosa.
                    </p>
                    <a href="catalogo"
                        class="bg-primary-container text-on-primary-fixed-variant font-button text-button px-8 py-4 rounded-full shadow-lg shadow-rose-100/50 hover:scale-105 transition-transform inline-block text-center">
                        Ver todos nuestros productos
                    </a>
                </div>
            </div>
        </section>
        <!-- New Arrivals Carousel -->
        <section class="py-section-padding px-margin-mobile">
            <div class="flex justify-between items-end mb-stack-md">
                <div>
                    <h3 class="font-headline-md text-headline-md text-primary">Nuevos Ingresos</h3>
                    <div class="h-1 w-12 bg-primary-container mt-2"></div>
                </div>
                <button class="font-label-caps text-label-caps text-secondary uppercase">Ver más</button>
            </div>
            <div class="flex overflow-x-auto gap-gutter hide-scrollbar snap-x pb-4">
                <!-- Item 1 -->
                <div class="min-w-[240px] snap-start group">
                    <div
                        class="aspect-[3/4] bg-tertiary-fixed rounded-xl overflow-hidden mb-4 shadow-sm group-hover:shadow-md transition-shadow">
                        <img alt="Perfume One"
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                            data-alt="A sleek, minimalist glass perfume bottle with a soft pink liquid inside, positioned against a clean, off-white background with a hint of floral shadows. The lighting is soft and airy, highlighting the transparency of the glass and the premium quality of the product. The overall aesthetic is clean, modern, and feminine, fitting the Lumina brand's minimalist luxury style."
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuBZixIYmlUsIaQxZ7L6pnsGRY-N7lTsc9akCJA6Mt-61aIIIfyk2nH-VMrUp2db6CRYSeAUGaLzmnhvyDMI3h4K7oGZ4FzQAn88_EXewOMv5tUX5ERAzbYSdsbXwhgidamF2Dwl__Pj-lFx-nkoxpKioxqq8vAnTl6lS8_DXjsafhZp5M6wew66CeHDHDyDQTu5TZ-R3vLcOKpMtOGpuzjOX-Ql6kuMMD3GQc0vB-CFYi9rhKff4ahYTBzq9ApO3v5wg6Hj1r63cf7w" />
                    </div>
                    <p class="font-label-caps text-label-caps text-outline mb-1">MISTIQUE</p>
                    <h4 class="font-title-sm text-title-sm text-on-surface mb-1">Eclat de Fleur</h4>
                    <p class="font-body-md text-body-md text-primary font-bold">$12.500</p>
                </div>
                <!-- Item 2 -->
                <div class="min-w-[240px] snap-start group">
                    <div
                        class="aspect-[3/4] bg-tertiary-fixed rounded-xl overflow-hidden mb-4 shadow-sm group-hover:shadow-md transition-shadow">
                        <img alt="Perfume Two"
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                            data-alt="A vintage-inspired perfume flacon with an ornate gold cap, resting on a beige velvet cloth. The lighting creates a warm, opulent atmosphere with soft highlights on the gold elements. This image captures the essence of luxury and timeless elegance, using a palette of creams, golds, and muted browns consistent with the sophisticated vitality theme."
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuAQyZr57l2JqIC6s72p18jMCznkdw-A7rL1lvxIcS-5E7w_Lodr7CRQfrrJ-WCPpWe5ZA4IIOVwg4EVS2IsTKZR21GkmyyUMby2isive9UHXGCkEMqCZBsvCqNJ_3rrc9v9f7bPaE4hdcCiEYT47qA13OW-jH2MwVkIaXtaKKnT57VfNDwtMOv37pSLFmhzwDqLG4W3-jGa9goLPrE1CWTJl4BJdbTna7IvjWM4D932_tVdJcuQe-s8RAjRk6zgcU4ytgLoImAKjTJt" />
                    </div>
                    <p class="font-label-caps text-label-caps text-outline mb-1">VELVET</p>
                    <h4 class="font-title-sm text-title-sm text-on-surface mb-1">Amber Silk</h4>
                    <p class="font-body-md text-body-md text-primary font-bold">$14.200</p>
                </div>
                <!-- Item 3 -->
                <div class="min-w-[240px] snap-start group">
                    <div
                        class="aspect-[3/4] bg-tertiary-fixed rounded-xl overflow-hidden mb-4 shadow-sm group-hover:shadow-md transition-shadow">
                        <img alt="Perfume Three"
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                            data-alt="A modern perfume bottle featuring a minimalist label and a clear rectangular design, surrounded by fresh white jasmine petals. The background is a soft, textured cream surface that adds a tactile feel. The lighting is bright and ethereal, emphasizing freshness and natural beauty. The composition is clean and focused, reflecting a high-end minimalist editorial style."
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuD_ZOu86fzdhtQ7FU7mQ4MoUIwqNYpYk-inV6uW-R84O3sWlFNSsdiseIs0Wf7sT8yVlngGXrzfrPEhEV8Li2afoH9jS_s2nNw2sqNFQH84BViEL1itXfTS8jnxSxnnd8d_-oUvjPaYJzJzpgnLo5DFMpbqe2zpuzaincP8NyvIMVBjKTyfdt-sWe5VQERM5hnzIMXILISgY-oNy7OOtmlsrbOXRcW1N3R5HilB8M4LGxRFMRlxox5lBQXRisos2L55wHPQWyYnue4e" />
                    </div>
                    <p class="font-label-caps text-label-caps text-outline mb-1">PURE</p>
                    <h4 class="font-title-sm text-title-sm text-on-surface mb-1">Jasmine Whisper</h4>
                    <p class="font-body-md text-body-md text-primary font-bold">$11.800</p>
                </div>
                <!-- Item 4 -->
                <div class="min-w-[240px] snap-start group">
                    <div
                        class="aspect-[3/4] bg-tertiary-fixed rounded-xl overflow-hidden mb-4 shadow-sm group-hover:shadow-md transition-shadow">
                        <img alt="Perfume Four"
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                            data-alt="A collection of three varied perfume bottles of different shapes and heights arranged artistically on a glass shelf. The background is a soft-focus interior with neutral tones and plenty of negative space. The lighting is gentle, creating a serene and weightless feel. The palette includes translucent glass, soft peach, and cool silver, maintaining the brand's airy and luminous aesthetic."
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuA5s9bzUV20KJA9PQKynX8lA2a3KHsxuDFkqx_KUt03-KlQuCn_CJ50deVPI-RUq4xsuiTqMlXlg4-dx9oe48ID7lPUGOh37kdtEmWpVP1f49FVvC_tOgpOnYkuH8EbVBVT4YnZFN5N_dh8vEeK9F4pgryKP6xXqIVeIW1PaY0wMhoxNKOaRC8pIL7Yuf0zoZO_HeVCixJ07XRxddHyA7cdumhggnOhfNzUYzn8-FR7wzOCu5bZWFJjE_mV6aHeV1Ofun5eidPuU9Y4" />
                    </div>
                    <p class="font-label-caps text-label-caps text-outline mb-1">ELIXIR</p>
                    <h4 class="font-title-sm text-title-sm text-on-surface mb-1">Rose Dusk</h4>
                    <p class="font-body-md text-body-md text-primary font-bold">$15.500</p>
                </div>
            </div>
            <!-- Action Button -->
            <div class="mt-stack-lg flex justify-center">
                <a href="catalogo"
                    class="border-2 border-primary-container text-primary font-button text-button px-10 py-3 rounded-full hover:bg-primary-container hover:text-on-primary-fixed-variant transition-colors uppercase tracking-widest">
                    Explorar Colección
                </a>
            </div>
        </section>
        <!-- Bestsellers Grid -->
        <section class="py-section-padding px-margin-mobile bg-tertiary-container/20">
            <div class="text-center mb-stack-lg">
                <h3 class="font-headline-md text-headline-md text-primary">Nuestros Best Sellers</h3>
                <p class="font-body-md text-body-md text-on-surface-variant mt-2 italic">Las fragancias favoritas de
                    nuestra comunidad</p>
            </div>
            <div class="grid grid-cols-2 gap-gutter">
                <!-- Product Card 1 -->
                <div class="bg-white rounded-2xl p-3 shadow-[0_10px_25px_-5px_rgba(244,194,194,0.2)] flex flex-col">
                    <div class="aspect-square rounded-xl overflow-hidden mb-3 bg-surface">
                        <img alt="Bestseller 1" class="w-full h-full object-cover"
                            data-alt="A close-up photograph of a luxury perfume bottle with a faceted glass body that catches and refracts the light, creating a sparkling effect. It is set against a soft, unfocused background of rose petals. The lighting is warm and high-key, emphasizing the clarity of the fragrance. The color scheme is dominated by soft pinks and crystalline whites, embodying sophisticated vitality and luxury."
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuAy4fl5JyXEEeE5SDWDVsZPbnjBMAey0wwWjmVnOWQIWNW6uM0Nmzu2PPgxacTdc8y4OtCupD-WTEJlQDUlIWEoCVha4ROxk8TCST_dy0c-LHXAuIF5RVRGiihiCYgHe4hMJRPVjFEtpvR5G2xYkzlZVcA7rs-0XBUr5ZAK-xiLV7di4IBSjCzoJT8M71qGaAWyn0gshg4tOlfat_nsLQWVl9qn_6gsHICZXjQw_vZ-P3xD6AHYkBWk14hu1XrQAVdkPhtoaRkLZ2vU" />
                    </div>
                    <div class="flex-grow px-1">
                        <p class="text-[10px] font-label-caps text-outline uppercase mb-1">Chanel Style</p>
                        <h5 class="font-title-sm text-[16px] text-on-surface leading-tight mb-1">Coco Lumière</h5>
                        <p class="font-body-md text-primary font-bold text-sm mb-3">$21.000</p>
                    </div>
                    <button
                        class="w-full bg-[#25D366] text-white rounded-xl py-2 flex items-center justify-center gap-2 text-[12px] font-button hover:opacity-90 transition-opacity">
                        Ver Producto
                    </button>
                </div>
                <!-- Product Card 2 -->
                <div class="bg-white rounded-2xl p-3 shadow-[0_10px_25px_-5px_rgba(244,194,194,0.2)] flex flex-col">
                    <div class="aspect-square rounded-xl overflow-hidden mb-3 bg-surface">
                        <img alt="Bestseller 2" class="w-full h-full object-cover"
                            data-alt="A minimalist perfume bottle with a sleek black cap standing on a pedestal of light-colored sandstone. The setting is stark and architectural, with strong side lighting creating dramatic but soft shadows. The color palette is a sophisticated mix of beige, black, and glass. The image conveys a sense of grounded luxury and modern minimalist design, fitting the Lumina brand's premium identity."
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuDNgmf_aMNJIlylxwblqdBJa0D88lUyq8H_SSQITcaE452U59Ko8bnYH8i0TDi5XzswmcbbGhNG1xryTavvKq5LfIwWjbvmkRTeQPmTgCx9RVu4ckjcJ7-9zD0zaM_ptiebw7a_1pza3lS_MpEuMNoX9-2OE3LdrmcI-BITBNwHSuqH3qEDRmuHfjjlpx_M9XQP7A2jayRfd6L8qmaR6Oy9qt74pe-aVYsafpXbxlVJ3Os66qGzopqCo7dt1AcAnfYkBmREcZPc33GE" />
                    </div>
                    <div class="flex-grow px-1">
                        <p class="text-[10px] font-label-caps text-outline uppercase mb-1">Dior Essence</p>
                        <h5 class="font-title-sm text-[16px] text-on-surface leading-tight mb-1">Miss Nectar</h5>
                        <p class="font-body-md text-primary font-bold text-sm mb-3">$18.900</p>
                    </div>
                    <button
                        class="w-full bg-[#25D366] text-white rounded-xl py-2 flex items-center justify-center gap-2 text-[12px] font-button hover:opacity-90 transition-opacity">
                        Ver Producto
                    </button>
                </div>
                <!-- Product Card 3 -->
                <div class="bg-white rounded-2xl p-3 shadow-[0_10px_25px_-5px_rgba(244,194,194,0.2)] flex flex-col">
                    <div class="aspect-square rounded-xl overflow-hidden mb-3 bg-surface">
                        <img alt="Bestseller 3" class="w-full h-full object-cover"
                            data-alt="An elegant perfume bottle resting amidst a soft cloud of delicate white tulle fabric. The lighting is extremely soft and diffused, creating an ethereal, almost floating appearance. The color palette is monochromatic whites and creams, with the subtle liquid color providing a tiny hint of warmth. The overall mood is weightless, feminine, and dreamlike, aligning with the brand's 'Sophisticated Vitality' aesthetic."
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuAOtSnQuB8CbHh-pAPuknbwJb77slYENBtTqVPOV3T5g7ehVGJsE7fntE-FOBNu3xFv5wR50O5YhJV_NRZQuOgL2VIQyfipA9QHDm_xEGMDzt_SjdbtQO7AfAUT1VPcgUSrztuosuoSslCvvbg3fB0AOXq1bhr_YVcN3lPkYbGHZjjFOLNlz8OqLm5mPXNwvFbwSpd_zgIyH2GOvPS-EBNTTvpM2_ovleJnRv4F963IvQZA_wOYFPL8fy6VJn68-V1XNv7TJX3Wkfhf" />
                    </div>
                    <div class="flex-grow px-1">
                        <p class="text-[10px] font-label-caps text-outline uppercase mb-1">Lumina Signature</p>
                        <h5 class="font-title-sm text-[16px] text-on-surface leading-tight mb-1">Silk Orchid</h5>
                        <p class="font-body-md text-primary font-bold text-sm mb-3">$16.500</p>
                    </div>
                    <button
                        class="w-full bg-[#25D366] text-white rounded-xl py-2 flex items-center justify-center gap-2 text-[12px] font-button hover:opacity-90 transition-opacity">
                        Ver Producto
                    </button>
                </div>
                <!-- Product Card 4 -->
                <div class="bg-white rounded-2xl p-3 shadow-[0_10px_25px_-5px_rgba(244,194,194,0.2)] flex flex-col">
                    <div class="aspect-square rounded-xl overflow-hidden mb-3 bg-surface">
                        <img alt="Bestseller 4" class="w-full h-full object-cover"
                            data-alt="A luxurious dark-toned perfume bottle with gold metallic accents, positioned on a dark wooden surface with a soft light hitting the side of the bottle. The image is moody and sophisticated, showcasing the premium quality of the nighttime range. The palette is deep browns, ambers, and golds. It represents the more intense and grounded side of the Lumina fragrance collection."
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuD5U74e_azlQC4E17yFtKuZLfCLiR5GHh5YnnVJUD9RiLoIHv5IrmMWhAqPnsb8i8zd5HqZ9nNGAA2ftY2OOVf3igXbHrkTzmoBlnLAw1t7MU3N4m4__O9N7NKbBJ0Eh9Xq3DfXsEH4Ihk0RLTotsN_ugkD-bVT0kclUkC6Ftt1kzqKkArVY4e8vpo4fjWE2SObbxT3-3gVzfAM600OkBOq0Xhnp5tA20Oe27rL3c5WR7FBnuF2vSejUkKENxXiJMcRw5tnUmMQ0DKP" />
                    </div>
                    <div class="flex-grow px-1">
                        <p class="text-[10px] font-label-caps text-outline uppercase mb-1">Yves Saint</p>
                        <h5 class="font-title-sm text-[16px] text-on-surface leading-tight mb-1">Black Velvet</h5>
                        <p class="font-body-md text-primary font-bold text-sm mb-3">$24.000</p>
                    </div>
                    <button
                        class="w-full bg-[#25D366] text-white rounded-xl py-2 flex items-center justify-center gap-2 text-[12px] font-button hover:opacity-90 transition-opacity">
                        Ver Producto
                    </button>
                </div>
            </div>
        </section>
        <!-- Newsletter / Footer Text -->
        <section class="py-section-padding px-margin-mobile text-center">
            <h4 class="font-title-sm text-title-sm text-primary mb-stack-sm">Únete a nuestra luz</h4>
            <p class="font-body-md text-body-md text-on-surface-variant mb-stack-md px-4">Recibe novedades sobre
                lanzamientos exclusivos y tips de cuidado de fragancias.</p>
            <div class="flex flex-col gap-unit">
                <input
                    class="w-full border-none bg-white rounded-xl px-6 py-4 shadow-sm focus:ring-2 focus:ring-primary-container text-body-md"
                    placeholder="Tu correo electrónico" type="email" />
                <button
                    class="mt-4 bg-secondary-container text-on-secondary-container font-button text-button py-4 rounded-xl uppercase tracking-widest shadow-sm">Suscribirme</button>
            </div>
        </section>
    </main>
    <!-- Bottom Nav Bar (Shared Component Logic) -->
    <nav
        class="fixed bottom-0 left-0 w-full z-50 flex justify-around items-center px-4 py-3 pb-safe bg-white/90 dark:bg-stone-950/90 backdrop-blur-xl border-t border-rose-50 dark:border-stone-900 shadow-[0_-4px_20px_rgba(244,194,194,0.15)] rounded-t-2xl">
        <!-- Home (Active) -->
        <a class="flex flex-col items-center justify-center text-rose-400 dark:text-rose-300 scale-110 transition-transform"
            href="inicio">
            <span class="material-symbols-outlined" data-icon="home"
                style="font-variation-settings: 'FILL' 1;">home</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">Home</span>
        </a>
        <!-- Catalog -->
        <a class="flex flex-col items-center justify-center text-stone-400 dark:text-stone-600 hover:text-rose-300 transition-colors"
            href="catalogo">
            <span class="material-symbols-outlined" data-icon="auto_stories">auto_stories</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">Catalog</span>
        </a>
        <!-- Contact -->
        <a class="flex flex-col items-center justify-center text-stone-400 dark:text-stone-600 hover:text-rose-300 transition-colors"
            href="contacto">
            <span class="material-symbols-outlined" data-icon="contact_support">contact_support</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">Contact</span>
        </a>
        <!-- WhatsApp -->
        <!-- <a class="flex flex-col items-center justify-center text-stone-400 dark:text-stone-600 hover:text-rose-300 transition-colors"
            href="#">
            <span class="material-symbols-outlined" data-icon="chat">chat</span>
            <span class="font-serif text-[10px] uppercase tracking-tighter font-medium mt-1">WhatsApp</span>
        </a>-->
    </nav>
</body>

</html>