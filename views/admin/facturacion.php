<?php
include 'includes/auth.php';

include 'includes/head.php';
include 'includes/menu.php';
?>

    <!-- Main Content Canvas -->
    <main class="lg:ml-64 ml-0 pt-24 pb-12 px-4 sm:px-6 lg:px-8 min-h-screen">
        <div class="max-w-7xl mx-auto">
            <!-- Page Header -->
            <div class="mb-10">
                <h2 class="text-display-lg font-display-lg text-primary mb-2">Nueva Factura</h2>
                <p class="text-body-md text-stone-500">Gestione una nueva venta de fragancias exclusivas.</p>
            </div>
            <div class="grid grid-cols-12 gap-8">
                <!-- Left Column: Search and Product Selection -->
                <div class="col-span-12 lg:col-span-7 space-y-8">
                    <!-- Search Bar Section -->
                    <div class="bg-white p-6 rounded-xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-rose-50">
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-rose-300" data-icon="search">search</span>
                            <input class="w-full pl-12 pr-4 py-4 bg-background border-none rounded-lg focus:ring-2 focus:ring-primary-container font-body-md placeholder:text-stone-300" placeholder="Buscar perfumes por nombre o SKU..." type="text" />
                        </div>
                    </div>
                    <!-- Selection List Section (Asymmetric Grid) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 custom-scrollbar max-h-[600px] overflow-y-auto pr-2">
                        <!-- Product Card 1 -->
                        <div class="bg-white p-4 rounded-xl border border-rose-50 shadow-sm hover:shadow-md transition-shadow group">
                            <div class="flex gap-4">
                                <div class="w-24 h-24 rounded-lg overflow-hidden bg-tertiary-fixed flex-shrink-0">
                                    <img class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" data-alt="A luxurious glass perfume bottle with soft golden liquid, placed on a marble surface with delicate rose petals scattered around. The lighting is ethereal and soft, reflecting a premium Aura &amp; Essence brand aesthetic with warm cream and soft pink undertones. The composition is elegant and high-end, focusing on the refined craftsmanship of the bottle design." src="https://lh3.googleusercontent.com/aida-public/AB6AXuBCQ6wNDCF4TKvQQ-oF7c2dhfEzPjyD1uhSEF-qIcS6zLZHWolIm73vhZzOKKuIHcxv1GgFPLHhv7P_YbTTJsj7F-6l23HaPpCgnvdaslTPjwNG1a93pxS3efI24GcpVHZTkWrT_hEOTn22PWJp0dKBnbTvgxpZ91b2h8d5JeW8YZyuAvswxmkJGLVvnmwOnMq6B9d7PTH--yK3wZW6-51eJhfIZa0FG2WWt6S1gGg2BWNc3iB2NeYVM8aXyKSvbOIhRby7daynCQuK" />
                                </div>
                                <div class="flex-1 flex flex-col justify-between py-1">
                                    <div>
                                        <span class="text-label-caps font-label-caps text-secondary-fixed-dim uppercase">SKU: LUM-001</span>
                                        <h3 class="text-title-sm font-title-sm text-on-background mt-1 leading-tight">Velvet Peony</h3>
                                        <p class="text-primary font-bold mt-1">$125.00</p>
                                    </div>
                                    <button class="self-end bg-primary-container text-on-primary-container p-2 rounded-lg hover:bg-primary hover:text-white transition-colors active:scale-95">
                                        <span class="material-symbols-outlined" data-icon="add">add</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <!-- Product Card 2 -->
                        <div class="bg-white p-4 rounded-xl border border-rose-50 shadow-sm hover:shadow-md transition-shadow group">
                            <div class="flex gap-4">
                                <div class="w-24 h-24 rounded-lg overflow-hidden bg-tertiary-fixed flex-shrink-0">
                                    <img class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" data-alt="A sleek, modern perfume atomizer in a frosted glass bottle containing a light blue fragrance, set against a minimalist white background with soft, long shadows. The atmosphere is sophisticated and fresh, aligning with the Lumière collection's refined aesthetic. High-key lighting highlights the clarity and premium quality of the product, with a touch of modern minimalism." src="https://lh3.googleusercontent.com/aida-public/AB6AXuCaRrv3qET36YxdEEP-LcvHJcI_dGjJvDj2rKwVztCnxQUKeVvo6SXP5WaKZTMUjb_S4Z08cxMjpMDDwe1aY5ZF45VIjn0drTyKZ6piGaD2p786X2fJ5-GDQP4F-PnReLF2ZsKCysV0mf7mw0fCFAWRRSJ9bvRQ-XZMTQCxYhXbam0b9_0ccql2p99RH8k17YZ_lLko3X0TkqA0s1oRUL5BdTu3-oukYjwMTiHf1ItXsoICfxj-IlF83n75nP0C_nqdHR4mxzh_B6na" />
                                </div>
                                <div class="flex-1 flex flex-col justify-between py-1">
                                    <div>
                                        <span class="text-label-caps font-label-caps text-secondary-fixed-dim uppercase">SKU: LUM-042</span>
                                        <h3 class="text-title-sm font-title-sm text-on-background mt-1 leading-tight">Azure Mist</h3>
                                        <p class="text-primary font-bold mt-1">$98.00</p>
                                    </div>
                                    <button class="self-end bg-primary-container text-on-primary-container p-2 rounded-lg hover:bg-primary hover:text-white transition-colors active:scale-95">
                                        <span class="material-symbols-outlined" data-icon="add">add</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <!-- Product Card 3 -->
                        <div class="bg-white p-4 rounded-xl border border-rose-50 shadow-sm hover:shadow-md transition-shadow group">
                            <div class="flex gap-4">
                                <div class="w-24 h-24 rounded-lg overflow-hidden bg-tertiary-fixed flex-shrink-0">
                                    <img class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" data-alt="An artisanal perfume bottle with a wooden cap and amber liquid, positioned on a textured linen cloth with soft sunlight streaming through a window. The scene evokes a sense of warm, organic luxury and sophisticated vitality. The color palette features rich earthy creams and warm ambers, maintaining a high-end, editorial feel consistent with the brand identity." src="https://lh3.googleusercontent.com/aida-public/AB6AXuABmhfMx1A8IKDnfdWQvuOZFgeFq-VRrvrglGkp5r34QFJtPdeFhVCXW1VQSswL_mgoWP-cr5ff0rlL0l-WXB2e7HDuCOV8_HC4qMIBSqKfUeUTVQTO0yi_R6sHld7Ab_NY8XYF5XjkKNxfnlKu5DxvrFiiO-1XfLdmubIJkJ0Il9hGhTaGZOQx4vXPx2lBhvE0kCkPKRjd857RUP5rMU9-IbR0EfiWXKRs7xRIu1tWaRKpQi8WBRxvW13PvbuNlf5ygd78zlZsDgAP" />
                                </div>
                                <div class="flex-1 flex flex-col justify-between py-1">
                                    <div>
                                        <span class="text-label-caps font-label-caps text-secondary-fixed-dim uppercase">SKU: LUM-088</span>
                                        <h3 class="text-title-sm font-title-sm text-on-background mt-1 leading-tight">Golden Oud</h3>
                                        <p class="text-primary font-bold mt-1">$145.00</p>
                                    </div>
                                    <button class="self-end bg-primary-container text-on-primary-container p-2 rounded-lg hover:bg-primary hover:text-white transition-colors active:scale-95">
                                        <span class="material-symbols-outlined" data-icon="add">add</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <!-- Product Card 4 -->
                        <div class="bg-white p-4 rounded-xl border border-rose-50 shadow-sm hover:shadow-md transition-shadow group">
                            <div class="flex gap-4">
                                <div class="w-24 h-24 rounded-lg overflow-hidden bg-tertiary-fixed flex-shrink-0">
                                    <img class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" data-alt="A close-up of a designer perfume bottle with intricate floral patterns etched into the glass, illuminated by soft pink neon lights. The background is a soft-focus garden at dusk, creating a romantic and youthful mood. The visual style is modern minimalist with a soft tactile accent, emphasizing both luxury and the joy of self-expression." src="https://lh3.googleusercontent.com/aida-public/AB6AXuAyBqjk8kezaSaEkn4AKdd1qu3y0hbQ7rZENbbKOndMrHoa7cx9eS77Gd940NEFlRqPiGJQVrYXMfRBctWygT7tlPpnqh3lM-zgKYRhf59951s3PqGgqTvVCVW_Ok1EjtTOwatJ0p8dPzpYqz4NCCUuNvT8n3nY4wYE7iadJKgLpOr4pFGDriY7uxmhthg0qnthKS-7nFlbChj9AByz5Ns4P34dlCpgEXSNLWDfffAAv5VLOkxlYp9erqtuJFIPwSPFdjnx9F_k-gzj" />
                                </div>
                                <div class="flex-1 flex flex-col justify-between py-1">
                                    <div>
                                        <span class="text-label-caps font-label-caps text-secondary-fixed-dim uppercase">SKU: LUM-015</span>
                                        <h3 class="text-title-sm font-title-sm text-on-background mt-1 leading-tight">Rose Silk</h3>
                                        <p class="text-primary font-bold mt-1">$110.00</p>
                                    </div>
                                    <button class="self-end bg-primary-container text-on-primary-container p-2 rounded-lg hover:bg-primary hover:text-white transition-colors active:scale-95">
                                        <span class="material-symbols-outlined" data-icon="add">add</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Right Column: Cart and Customer Info -->
                <div class="col-span-12 lg:col-span-5 space-y-8">
                    <!-- Customer Info Section -->
                    <div class="bg-white p-8 rounded-xl border border-rose-50 shadow-[0_15px_40px_rgba(244,194,194,0.1)]">
                        <h3 class="text-title-sm font-title-sm text-primary mb-6 flex items-center gap-2">
                            <span class="material-symbols-outlined" data-icon="person">person</span>
                            Información del Cliente
                        </h3>
                        <div class="space-y-4">
                            <div class="group">
                                <label class="text-label-caps font-label-caps text-stone-400 block mb-2 px-1">Nombre Completo</label>
                                <input class="w-full bg-surface-container-low border-none rounded-lg py-3 px-4 focus:ring-2 focus:ring-primary-container font-body-md transition-all" type="text" value="Isabella Martinez" />
                            </div>
                            <div class="group">
                                <label class="text-label-caps font-label-caps text-stone-400 block mb-2 px-1">Correo o Teléfono</label>
                                <input class="w-full bg-surface-container-low border-none rounded-lg py-3 px-4 focus:ring-2 focus:ring-primary-container font-body-md transition-all" placeholder="isabella.m@example.com" type="text" />
                            </div>
                        </div>
                    </div>
                    <!-- Billing Cart Section -->
                    <div class="bg-white p-8 rounded-xl border border-rose-50 shadow-[0_15px_40px_rgba(244,194,194,0.1)] relative overflow-hidden">
                        <!-- Decorative glow -->
                        <div class="absolute -top-10 -right-10 w-32 h-32 bg-primary-container/20 rounded-full blur-3xl"></div>
                        <h3 class="text-title-sm font-title-sm text-primary mb-6 flex items-center gap-2 relative z-10">
                            <span class="material-symbols-outlined" data-icon="shopping_bag">shopping_bag</span>
                            Carrito de Facturación
                        </h3>
                        <!-- Cart Items -->
                        <div class="space-y-6 mb-10 relative z-10">
                            <!-- Item 1 -->
                            <div class="flex items-center justify-between gap-4">
                                <div class="flex-1">
                                    <h4 class="font-body-md font-semibold text-on-background">Velvet Peony</h4>
                                    <p class="text-stone-400 text-xs">Eau de Parfum - 50ml</p>
                                </div>
                                <div class="flex items-center gap-3 bg-surface-container-low rounded-full px-3 py-1">
                                    <button class="text-primary hover:text-on-primary-fixed-variant"><span class="material-symbols-outlined text-lg" data-icon="remove">remove</span></button>
                                    <span class="text-body-md font-bold w-4 text-center">1</span>
                                    <button class="text-primary hover:text-on-primary-fixed-variant"><span class="material-symbols-outlined text-lg" data-icon="add">add</span></button>
                                </div>
                                <span class="font-body-md font-bold text-on-background">$125.00</span>
                            </div>
                            <!-- Item 2 -->
                            <div class="flex items-center justify-between gap-4">
                                <div class="flex-1">
                                    <h4 class="font-body-md font-semibold text-on-background">Rose Silk</h4>
                                    <p class="text-stone-400 text-xs">Essential Oil - 30ml</p>
                                </div>
                                <div class="flex items-center gap-3 bg-surface-container-low rounded-full px-3 py-1">
                                    <button class="text-primary hover:text-on-primary-fixed-variant"><span class="material-symbols-outlined text-lg" data-icon="remove">remove</span></button>
                                    <span class="text-body-md font-bold w-4 text-center">2</span>
                                    <button class="text-primary hover:text-on-primary-fixed-variant"><span class="material-symbols-outlined text-lg" data-icon="add">add</span></button>
                                </div>
                                <span class="font-body-md font-bold text-on-background">$220.00</span>
                            </div>
                        </div>
                        <!-- Summary -->
                        <div class="pt-6 border-t border-rose-50 space-y-3 relative z-10">
                            <div class="flex justify-between text-body-md text-stone-500">
                                <span>Subtotal</span>
                                <span>$345.00</span>
                            </div>
                            <div class="flex justify-between text-body-md text-stone-500">
                                <span>IVA (16%)</span>
                                <span>$55.20</span>
                            </div>
                            <div class="flex justify-between text-headline-md font-headline-md text-primary pt-2">
                                <span>Total</span>
                                <span>$400.20</span>
                            </div>
                        </div>
                        <!-- Action Button -->
                        <button class="w-full mt-8 bg-primary text-white font-button text-button py-5 rounded-xl shadow-[0_10px_25px_rgba(123,84,85,0.2)] hover:shadow-[0_15px_30px_rgba(123,84,85,0.3)] transition-all active:scale-95 flex items-center justify-center gap-3 relative z-10">
                            <span class="material-symbols-outlined" data-icon="receipt">receipt</span>
                            Generar Factura
                        </button>
                    </div>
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

<?php include 'includes/footer.php'; ?>