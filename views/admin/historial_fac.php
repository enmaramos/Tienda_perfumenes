
<?php
include 'includes/auth.php';

include 'includes/head.php';
include 'includes/menu.php';
?>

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

    <?php include 'includes/footer.php'; ?>
