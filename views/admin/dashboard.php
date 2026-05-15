<?php
include 'includes/auth.php';

include 'includes/head.php';
include 'includes/menu.php';
?>



    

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

    <!-- SweetAlert2 for success message -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {

            const success = document.body.dataset.success;

            if (success) {

                Swal.fire({
                    icon: 'success',
                    title: 'Bienvenido',
                    text: success,
                    timer: 2000,
                    showConfirmButton: false,
                    confirmButtonColor: '#7b5455'
                });

            }

        });
    </script>

<?php include 'includes/footer.php'; ?>
