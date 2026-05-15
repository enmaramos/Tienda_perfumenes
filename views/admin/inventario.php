<?php
include 'includes/auth.php';

include 'includes/head.php';
include 'includes/menu.php';
?>

    <!-- Main Content -->
    <main class="pt-24 px-6 pb-12 min-h-screen">
        <div class="max-w-7xl mx-auto">
            <!-- Header Section -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-10 gap-6">
                <div>
                    <h1 class="font-display-lg text-display-lg text-primary mb-2">Inventory Control</h1>
                    <p class="font-body-md text-on-surface-variant">Manage your luxury fragrance collection and stock levels.</p>
                </div>
                <button class="bg-primary text-on-primary px-6 py-3 rounded-full font-button text-button flex items-center gap-2 shadow-lg shadow-primary/20 hover:scale-105 transition-transform duration-200">
                    <span class="material-symbols-outlined text-sm">add</span>
                    Add New Product
                </button>
            </div>
            <!-- Bento Grid Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
               
                   
                    <div class="p-6 rounded-xl bg-secondary-container/20 border border-secondary/10 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <span class="font-label-caps text-label-caps text-on-secondary-container">Categories</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span class="px-3 py-1 bg-white rounded-full text-xs font-medium text-secondary">Floral</span>
                            <span class="px-3 py-1 bg-white rounded-full text-xs font-medium text-secondary">Woody</span>
                            <span class="px-3 py-1 bg-white rounded-full text-xs font-medium text-secondary">Oriental</span>
                            <span class="px-3 py-1 bg-white rounded-full text-xs font-medium text-secondary">Fresh</span>
                        </div>
                    </div>
                </div>
                <!-- Product Table Container -->
                <div class="lg:col-span-8">
                    <div class="rounded-2xl glass-card border border-stone-200/50 overflow-hidden shadow-xl shadow-rose-100/10">
                        <div class="p-6 border-b border-stone-100 flex justify-between items-center bg-white/40">
                            <h3 class="font-title-sm text-title-sm text-primary">Product Catalogue</h3>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400 text-sm">search</span>
                                <input class="pl-10 pr-4 py-2 rounded-full border-stone-200 bg-white/50 text-sm focus:ring-rose-300 focus:border-rose-300 w-64 border-0 shadow-inner" placeholder="Search essence..." type="text" />
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse">
                                <thead class="bg-stone-50/50">
                                    <tr>
                                        <th class="text-left py-4 px-6 font-label-caps text-label-caps text-on-surface-variant">Product</th>
                                        <th class="text-left py-4 px-6 font-label-caps text-label-caps text-on-surface-variant">Category</th>
                                        <th class="text-left py-4 px-6 font-label-caps text-label-caps text-on-surface-variant">Stock</th>
                                        <th class="text-left py-4 px-6 font-label-caps text-label-caps text-on-surface-variant">Price</th>
                                        <th class="text-right py-4 px-6 font-label-caps text-label-caps text-on-surface-variant">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-100">
                                    <!-- Row 1 -->
                                    <tr class="hover:bg-rose-50/20 transition-colors">
                                        <td class="py-4 px-6">
                                            <div class="flex items-center gap-3">
                                                <div class="w-12 h-12 rounded-lg overflow-hidden bg-tertiary-container/30">
                                                    <img alt="Velvet Rose" class="w-full h-full object-cover" data-alt="A minimalist perfume bottle made of frosted glass with a gold cap, positioned on a smooth marble surface. The lighting is soft and directional, creating elegant shadows. The background is a clean, neutral cream color, evoking a sense of high-end luxury and sophisticated vitality." src="https://lh3.googleusercontent.com/aida-public/AB6AXuAk5roq7fGWKH3YO1zhsJ4uUXVImIXnSQkm7MgI-KtvY63duTWej2Q4cDo-U_HXJejgocg7KgfMzkPqGnylZKIfJabnWRP2oRIG9na-g5FQUbEnUig3RaAsJr6FLDwO69GTj3MIg-puitPgvwBCwv1ycH9cuD59loAGHwD05g1K3Yb_u5AI_Ooomp61o7jqI5NhPOnjPWFN2JYUAmkFCxOPE0S-boWJsU4Tzmqq1q_XBsIC-m_Ra_gaVFRHHUUufSlM3yA-DvfSrQob" />
                                                </div>
                                                <div>
                                                    <div class="font-medium text-primary">Velvet Rose</div>
                                                    <div class="text-xs text-on-surface-variant">Eau de Parfum</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6">
                                            <span class="px-3 py-1 rounded-full bg-secondary-container/40 text-secondary text-xs">Floral</span>
                                        </td>
                                        <td class="py-4 px-6">
                                            <div class="flex items-center gap-2">
                                                <div class="w-24 h-1.5 bg-stone-100 rounded-full overflow-hidden">
                                                    <div class="bg-primary h-full" style="width: 85%;"></div>
                                                </div>
                                                <span class="text-sm font-medium">85</span>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6 font-medium text-on-surface">$120.00</td>
                                        <td class="py-4 px-6 text-right">
                                            <button class="text-secondary hover:text-primary transition-colors">
                                                <span class="material-symbols-outlined text-xl">edit_note</span>
                                            </button>
                                        </td>
                                    </tr>
                                    <!-- Row 2: Low Stock -->
                                    <tr class="hover:bg-rose-50/20 transition-colors bg-error-container/5">
                                        <td class="py-4 px-6">
                                            <div class="flex items-center gap-3">
                                                <div class="w-12 h-12 rounded-lg overflow-hidden bg-tertiary-container/30">
                                                    <img alt="Midnight Oud" class="w-full h-full object-cover" data-alt="A deep amber-colored fragrance bottle with intricate gold detailing, set against a dark, atmospheric background with soft blue backlighting. The scene suggests a premium, oriental scent profile. The lighting is low-key but precise, highlighting the textures of the glass and liquid inside." src="https://lh3.googleusercontent.com/aida-public/AB6AXuAoTPqjcLH9CYNHDwq8lNM-W2kXx2RRp2tbmXSkb3Yn2vfxrJT5SjLW1QOAXOUPcirt0Sn1rl-F1iLvNJfxk08_WCnO3AaJYUkvt4Hv645fQKZvJFNeYokC__ViMLwENm5HQgjJOWEsKWDgYhKBPSfyMqZgA8p5vy-MLYdBr3Q94Pe0D5yI_Krk0B_3D6UW3QR3DRYczBAuUd3wOvqe3DGWc_9yTH7QwQ28ss1FOd-bFzS1USJohJft5I-ujQ0rhgAYx-GXGkBft0LW" />
                                                </div>
                                                <div>
                                                    <div class="font-medium text-primary">Midnight Oud</div>
                                                    <div class="text-xs text-on-surface-variant">Extrait de Parfum</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6">
                                            <span class="px-3 py-1 rounded-full bg-tertiary-container/40 text-tertiary text-xs">Woody</span>
                                        </td>
                                        <td class="py-4 px-6">
                                            <div class="flex items-center gap-2">
                                                <div class="w-24 h-1.5 bg-stone-100 rounded-full overflow-hidden">
                                                    <div class="bg-error h-full" style="width: 12%;"></div>
                                                </div>
                                                <span class="text-sm font-bold text-error">12</span>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6 font-medium text-on-surface">$185.00</td>
                                        <td class="py-4 px-6 text-right">
                                            <button class="bg-error text-white px-3 py-1 rounded-full text-xs font-button flex items-center gap-1 ml-auto hover:opacity-90">
                                                <span class="material-symbols-outlined text-xs">add_box</span>
                                                Restock
                                            </button>
                                        </td>
                                    </tr>
                                    <!-- Row 3 -->
                                    <tr class="hover:bg-rose-50/20 transition-colors">
                                        <td class="py-4 px-6">
                                            <div class="flex items-center gap-3">
                                                <div class="w-12 h-12 rounded-lg overflow-hidden bg-tertiary-container/30">
                                                    <img alt="Citrus Breeze" class="w-full h-full object-cover" data-alt="A vibrant, clear glass perfume bottle with a minimalist label, surrounded by artistic slices of fresh citrus and green leaves. The lighting is bright and airy, a high-key aesthetic that feels refreshing and energetic. The overall color palette is dominated by soft whites, pale greens, and citrus yellows." src="https://lh3.googleusercontent.com/aida-public/AB6AXuDivb5JfVZ_gpmDenQUNfPN0ZLAn2wM6vIj6qgvWHZq8zpH6FdHfNmHIHIlbxCFFHF0-jFb27LwdzQexSknabyFoDffGs6goMWlSoZ6sjpMTaeUeoKHkZznS1VKP2iYQWzoF2ajtuy17BDU7fk40MQa0pfpb8Mnvr7hiP4XUPlc1KIwzUNhSTxCPj4297IjpiBBBTHRU15-7besW6S3BmZ4psv7sfoSoN2xQCDaQB83mF--GAGBnBZrDJAa60T3k_1OlhSKzp1aduiu" />
                                                </div>
                                                <div>
                                                    <div class="font-medium text-primary">Citrus Breeze</div>
                                                    <div class="text-xs text-on-surface-variant">Cologne Splash</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6">
                                            <span class="px-3 py-1 rounded-full bg-secondary-container/40 text-secondary text-xs">Fresh</span>
                                        </td>
                                        <td class="py-4 px-6">
                                            <div class="flex items-center gap-2">
                                                <div class="w-24 h-1.5 bg-stone-100 rounded-full overflow-hidden">
                                                    <div class="bg-primary h-full" style="width: 42%;"></div>
                                                </div>
                                                <span class="text-sm font-medium">42</span>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6 font-medium text-on-surface">$95.00</td>
                                        <td class="py-4 px-6 text-right">
                                            <button class="text-secondary hover:text-primary transition-colors">
                                                <span class="material-symbols-outlined text-xl">edit_note</span>
                                            </button>
                                        </td>
                                    </tr>
                                    <!-- Row 4 -->
                                    <tr class="hover:bg-rose-50/20 transition-colors">
                                        <td class="py-4 px-6">
                                            <div class="flex items-center gap-3">
                                                <div class="w-12 h-12 rounded-lg overflow-hidden bg-tertiary-container/30">
                                                    <img alt="Amber Silk" class="w-full h-full object-cover" data-alt="An elegant perfume bottle with a soft peach-tinted liquid, placed on a silk draped background. The lighting is warm and golden, creating a shimmering effect. The mood is intimate and luxurious, emphasizing the premium quality of the Lumina fragrance collection." src="https://lh3.googleusercontent.com/aida-public/AB6AXuA8K_RzoO9No9Q7SJhW9ENUytibwmbS3mDVQ_0swGhS3Ssyt5oKCqss2oxBdkK3C46T6AQl6UAvKQUgtC_c64o6S-p-oF95KvlxDcQfdgWpNA9gqDwqYvP4BosA-mVxy2aoBTw2Kq9JAhJL_hm9U5diLH7Y1iQa-o8X4orqkrXkYHn3Bfi9JaWrkWpwb5lOUOTo3wOw2eJ_cJPXyD5qE14svQqtWlzNTp3rZ4mgKpC4njFHT1xTRCfrlAX6yE3Xx36F3GE51lYccmWj" />
                                                </div>
                                                <div>
                                                    <div class="font-medium text-primary">Amber Silk</div>
                                                    <div class="text-xs text-on-surface-variant">Parfum de Toilette</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6">
                                            <span class="px-3 py-1 rounded-full bg-tertiary-container/40 text-tertiary text-xs">Oriental</span>
                                        </td>
                                        <td class="py-4 px-6">
                                            <div class="flex items-center gap-2">
                                                <div class="w-24 h-1.5 bg-stone-100 rounded-full overflow-hidden">
                                                    <div class="bg-primary h-full" style="width: 68%;"></div>
                                                </div>
                                                <span class="text-sm font-medium">68</span>
                                            </div>
                                        </td>
                                        <td class="py-4 px-6 font-medium text-on-surface">$145.00</td>
                                        <td class="py-4 px-6 text-right">
                                            <button class="text-secondary hover:text-primary transition-colors">
                                                <span class="material-symbols-outlined text-xl">edit_note</span>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="p-4 border-t border-stone-100 flex justify-between items-center text-sm text-on-surface-variant bg-stone-50/30">
                            <div>Showing 4 of 32 essences</div>
                            <div class="flex gap-2">
                                <button class="w-8 h-8 flex items-center justify-center rounded-lg border border-stone-200 hover:bg-white transition-colors">
                                    <span class="material-symbols-outlined text-sm">chevron_left</span>
                                </button>
                                <button class="w-8 h-8 flex items-center justify-center rounded-lg bg-primary text-white">1</button>
                                <button class="w-8 h-8 flex items-center justify-center rounded-lg border border-stone-200 hover:bg-white transition-colors">2</button>
                                <button class="w-8 h-8 flex items-center justify-center rounded-lg border border-stone-200 hover:bg-white transition-colors">
                                    <span class="material-symbols-outlined text-sm">chevron_right</span>
                                </button>
                            </div>
                        </div>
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
