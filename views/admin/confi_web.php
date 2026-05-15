<?php
include 'includes/auth.php';

include 'includes/head.php';
include 'includes/menu.php';
?>

    <!-- Main Content Canvas -->
    <main class="pt-24 pb-12 px-6 md:ml-64 min-h-screen">
        <div class="max-w-7xl mx-auto space-y-12">
            <!-- Page Title Section -->
            <section class="flex flex-col gap-2">
                <h2 class="font-display-lg text-display-lg text-primary">Configuración de Inicio</h2>
                <p class="font-body-lg text-body-lg text-on-surface-variant max-w-2xl">Personaliza la experiencia de tus
                    clientes gestionando las colecciones destacadas en la página principal.</p>
            </section>
            <!-- Gestionar Nuevos Ingresos Section -->
            <section class="space-y-6">
                <div class="flex items-center justify-between border-b border-outline-variant pb-4">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-primary"
                            data-icon="new_releases">new_releases</span>
                        <h3 class="font-headline-md text-headline-md text-on-surface">Gestionar Nuevos Ingresos</h3>
                        <button
                            class="flex items-center justify-center w-8 h-8 rounded-full bg-primary-container/30 text-primary hover:bg-primary-container transition-colors ml-2">
                            <span class="material-symbols-outlined text-xl">add</span>
                        </button>
                    </div>
                    <span class="text-label-caps font-label-caps text-secondary uppercase tracking-widest">8 Productos
                        Activos</span>
                </div>
                <div class="grid grid-rows-2 grid-flow-col gap-6 overflow-x-auto pb-4 custom-scrollbar">
                    <!-- Product Card 1 -->
                    <div
                        class="flex-none w-72 bg-white rounded-xl overflow-hidden shadow-[0_10px_25px_rgba(244,194,194,0.1)] group border border-rose-50/50">
                        <div class="relative h-48 overflow-hidden">
                            <img class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110"
                                src="https://lh3.googleusercontent.com/aida-public/AB6AXuBYqwb-nRrC2Jnxeloscdz2Jg86wBMff_jaEmGSKtSV840xBWLzCDAm3WAvGtuq44g4SbRZhmtOTF8Rnn7k-mOGsuukWhX8NWxWo5adx_O5ibH4EgkVcf-FLbgwQH74x5BF-bwCMpJ8GhB8DNkWxU2xp_V4lmSYoBKdBG_Hns4ncIzAxK0QU3A4Pp4zY0KGGfHn53GH-EK4S7kZT0u1-lz4YwjZZA4nTD-ipQeYqVRptzb0Ob-idNXpcTyygeHEb3WRtC6cg70bDdwa" />
                        </div>
                        <div class="p-4 space-y-3">
                            <div>
                                <h4 class="font-title-sm text-title-sm text-on-surface text-lg">Aura de Rose</h4>
                                <p class="font-label-caps text-stone-400 text-[10px]">EAU DE PARFUM</p>
                            </div>
                            <div class="flex items-center justify-between pt-1">
                                <span class="font-body-md text-on-surface-variant text-sm">Show on Home</span>
                                <label class="relative inline-flex items-center cursor-pointer scale-90">
                                    <input checked="" class="sr-only peer" type="checkbox" />
                                    <div
                                        class="w-11 h-6 bg-surface-container-highest rounded-full peer peer-checked:after:translate-x-full peer-checked:bg-primary-container after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all">
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                    <!-- Product Card 2 -->
                    <div
                        class="flex-none w-72 bg-white rounded-xl overflow-hidden shadow-[0_10px_25px_rgba(244,194,194,0.1)] group border border-rose-50/50">
                        <div class="relative h-48 overflow-hidden">
                            <img class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110"
                                src="https://lh3.googleusercontent.com/aida-public/AB6AXuC_ClzIbk-ACdXxaTgc8tKoY-IAXjmDnsyyPjnnO2MK86FBvW9G3G70I_TEYc340nlILCCtV4u1R5IrqCPcJl5qZcy07crHMKjtZd3MjbmaFZzRMFXR7IGCD0hr9XDofpU1FlJ0Tl7PpZ3-vVe-vDpfHAORly7E48dTIpJ-yPOFzzEs6aIdONINIlFl97r9gHEC_89gzKr2OYNdjhAorvaW4ko0AWy0AceMMI2ScqcycgaRzJdcq3SDoGgsMgDBbkOLHXZ-Y7NJU2yr" />
                        </div>
                        <div class="p-4 space-y-3">
                            <div>
                                <h4 class="font-title-sm text-title-sm text-on-surface text-lg">Essence Wood</h4>
                                <p class="font-label-caps text-stone-400 text-[10px]">COLLECTION PRIVÉE</p>
                            </div>
                            <div class="flex items-center justify-between pt-1">
                                <span class="font-body-md text-on-surface-variant text-sm">Show on Home</span>
                                <label class="relative inline-flex items-center cursor-pointer scale-90">
                                    <input checked="" class="sr-only peer" type="checkbox" />
                                    <div
                                        class="w-11 h-6 bg-surface-container-highest rounded-full peer peer-checked:after:translate-x-full peer-checked:bg-primary-container after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all">
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                    <!-- Product Card 3 -->
                    <div
                        class="flex-none w-72 bg-white rounded-xl overflow-hidden shadow-[0_10px_25px_rgba(244,194,194,0.1)] group border border-rose-50/50">
                        <div class="relative h-48 overflow-hidden">
                            <img class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110"
                                src="https://lh3.googleusercontent.com/aida-public/AB6AXuCxIgQnzuFBzncYCKTc8MY5fn3Mnhs8LG5CrKHYZ15C9TKmi2CqViv0gacon6D97AAmx-YumAp0xnuYbw0w6BCzLoAA66l1WYTGyzIt77Prq67iIh7gtS5YG9ILIPVCo3i_XD2t1I7xZ18Sf1a7i4uE30tghykwobc6Y1QqblYUVqHLhgRLci6n8U8M-F2W1jcqHfL2JyPFfu4ltf_9t9f19XIhu412j6pycHUEUojyZhgiaMklIG-ybndz-dbW-Nd9OHfHT1S3jNBH" />
                        </div>
                        <div class="p-4 space-y-3">
                            <div>
                                <h4 class="font-title-sm text-title-sm text-on-surface text-lg">Crystal Bloom</h4>
                                <p class="font-label-caps text-stone-400 text-[10px]">FLORAL NOTES</p>
                            </div>
                            <div class="flex items-center justify-between pt-1">
                                <span class="font-body-md text-on-surface-variant text-sm">Show on Home</span>
                                <label class="relative inline-flex items-center cursor-pointer scale-90">
                                    <input class="sr-only peer" type="checkbox" />
                                    <div
                                        class="w-11 h-6 bg-surface-container-highest rounded-full peer peer-checked:after:translate-x-full peer-checked:bg-primary-container after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all">
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                    <!-- Product Card 4 (Placeholder example) -->
                    <div
                        class="flex-none w-72 bg-white rounded-xl overflow-hidden shadow-[0_10px_25px_rgba(244,194,194,0.1)] group border border-rose-50/50">
                        <div class="relative h-48 overflow-hidden">
                            <img class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110"
                                src="https://lh3.googleusercontent.com/aida-public/AB6AXuBwiYoiLX5c6s1LCdRhDPDpvDJ_4d3loOsFYc2yjNJ9EhnuOFM2ysFs8lXx3y7hRBjrXcJ3xfOR0QQStkRsOkpis3WH1i8QE8IVP9EEGmf-Cm603t0saT4wv-n9UHKyulg_F3e2UvXKTgIEiysN8vGWNYMBeA2MNrfvpR7BBrX6tBE0uPE0yA-Sqaz0GjPYt__erJEMZHnorovCqd03guc3wcOu4jPSMH0wYekcOQDNpYYhHN1v4kpb_uenZAzacAW7WJJVMWx-KQj-" />
                        </div>
                        <div class="p-4 space-y-3">
                            <div>
                                <h4 class="font-title-sm text-title-sm text-on-surface text-lg">Golden Hour</h4>
                                <p class="font-label-caps text-stone-400 text-[10px]">LIMITED EDITION</p>
                            </div>
                            <div class="flex items-center justify-between pt-1">
                                <span class="font-body-md text-on-surface-variant text-sm">Show on Home</span>
                                <label class="relative inline-flex items-center cursor-pointer scale-90">
                                    <input checked="" class="sr-only peer" type="checkbox" />
                                    <div
                                        class="w-11 h-6 bg-surface-container-highest rounded-full peer peer-checked:after:translate-x-full peer-checked:bg-primary-container after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all">
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <!-- Gestionar Best Sellers Section -->
            <section class="space-y-6">
                <div class="flex items-center justify-between border-b border-outline-variant pb-4">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-primary" data-icon="star">star</span>
                        <h3 class="font-headline-md text-headline-md text-on-surface">Gestionar Best Sellers</h3>
                        <button
                            class="flex items-center justify-center w-8 h-8 rounded-full bg-primary-container/30 text-primary hover:bg-primary-container transition-colors ml-2">
                            <span class="material-symbols-outlined text-xl">add</span>
                        </button>
                    </div>
                    <button
                        class="text-label-caps font-label-caps text-primary flex items-center gap-1 hover:underline">
                        Ver Todos <span class="material-symbols-outlined text-sm"
                            data-icon="arrow_forward">arrow_forward</span>
                    </button>
                </div>
                <div class="grid grid-rows-2 grid-flow-col gap-6 overflow-x-auto pb-4 custom-scrollbar">
                    <!-- Best Seller 1 -->
                    <div
                        class="flex-none w-72 bg-white/60 backdrop-blur-md rounded-2xl p-4 shadow-sm border border-white/60">
                        <div class="relative h-40 rounded-xl overflow-hidden mb-4">
                            <img class="w-full h-full object-cover"
                                src="https://lh3.googleusercontent.com/aida-public/AB6AXuBwiYoiLX5c6s1LCdRhDPDpvDJ_4d3loOsFYc2yjNJ9EhnuOFM2ysFs8lXx3y7hRBjrXcJ3xfOR0QQStkRsOkpis3WH1i8QE8IVP9EEGmf-Cm603t0saT4wv-n9UHKyulg_F3e2UvXKTgIEiysN8vGWNYMBeA2MNrfvpR7BBrX6tBE0uPE0yA-Sqaz0GjPYt__erJEMZHnorovCqd03guc3wcOu4jPSMH0wYekcOQDNpYYhHN1v4kpb_uenZAzacAW7WJJVMWx-KQj-" />
                        </div>
                        <h5 class="font-title-sm text-title-sm text-on-surface mb-1">Golden Hour</h5>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-label-caps text-stone-500 uppercase">320 VENTAS / MES</span>
                            <label class="relative inline-flex items-center cursor-pointer scale-90">
                                <input checked="" class="sr-only peer" type="checkbox" />
                                <div
                                    class="w-11 h-6 bg-surface-container-highest rounded-full peer peer-checked:after:translate-x-full peer-checked:bg-primary-container after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all">
                                </div>
                            </label>
                        </div>
                    </div>
                    <!-- Best Seller 2 -->
                    <div
                        class="flex-none w-72 bg-white/60 backdrop-blur-md rounded-2xl p-4 shadow-sm border border-white/60">
                        <div class="relative h-40 rounded-xl overflow-hidden mb-4">
                            <img class="w-full h-full object-cover"
                                src="https://lh3.googleusercontent.com/aida-public/AB6AXuDr-7i-1EVHUVcNecdFDmxiL_1OZObQWwAnagqk89pSgm-SAFTYhtTzMnHZqhs_VdA0lgympkNdUeU-Q-oUlLsxoUr-bw1CwF0by8l9b_l0SwVrgGlHV4-K2xQYakrFxL-9y08gOd0i8pQy3I4enCib4ucSDG1s0VsmdDlOwmbZZmslsuvtPw8yaO5DLqOyvZUZ6i3ausN1iLfyTYIEesnT0r70BFJuS_L_M8kNgLTUPT563zx5G1ijsDDhu2RhbVVEOeHOd-mQvFad" />
                        </div>
                        <h5 class="font-title-sm text-title-sm text-on-surface mb-1">Midnight Stone</h5>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-label-caps text-stone-500 uppercase">285 VENTAS / MES</span>
                            <label class="relative inline-flex items-center cursor-pointer scale-90">
                                <input checked="" class="sr-only peer" type="checkbox" />
                                <div
                                    class="w-11 h-6 bg-surface-container-highest rounded-full peer peer-checked:after:translate-x-full peer-checked:bg-primary-container after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all">
                                </div>
                            </label>
                        </div>
                    </div>
                    <!-- Best Seller 3 -->
                    <div
                        class="flex-none w-72 bg-white/60 backdrop-blur-md rounded-2xl p-4 shadow-sm border border-white/60">
                        <div class="relative h-40 rounded-xl overflow-hidden mb-4">
                            <img class="w-full h-full object-cover"
                                src="https://lh3.googleusercontent.com/aida-public/AB6AXuA9r47rR2HJrqt52mBwdlNd79K9W7rhIeiPKuGSKqLCfv32vyKGkrIzIPZx7mIOBZMevTNzew_SX1iobO2l7xsWPCj_e7tzP2m_jlelONQ9YQ7qhZQ9-3_1OGtqIvazbXzPMKgltFj1hXumeoCFhn8WXmoGsG3nljASbkogj5lZM_52mewOk4cKmG2yaN3ECXSk2Fh20rYB5nqNkLriwYRmE-8UFfeXosZvTGlhsB3d1NLVHsZtWD4CBHpKCaIuDwa0XQLkTW4SlMfl" />
                        </div>
                        <h5 class="font-title-sm text-title-sm text-on-surface mb-1">Peony Silk</h5>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-label-caps text-stone-500 uppercase">240 VENTAS / MES</span>
                            <label class="relative inline-flex items-center cursor-pointer scale-90">
                                <input class="sr-only peer" type="checkbox" />
                                <div
                                    class="w-11 h-6 bg-surface-container-highest rounded-full peer peer-checked:after:translate-x-full peer-checked:bg-primary-container after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all">
                                </div>
                            </label>
                        </div>
                    </div>
                    <!-- Best Seller 4 -->
                    <div
                        class="flex-none w-72 bg-white/60 backdrop-blur-md rounded-2xl p-4 shadow-sm border border-white/60">
                        <div class="relative h-40 rounded-xl overflow-hidden mb-4">
                            <img class="w-full h-full object-cover"
                                src="https://lh3.googleusercontent.com/aida-public/AB6AXuC3eXFtUlJc6fkvySBtqaxw4jgI0ZMNxQooxpT80lfn43HAJgTBSf86ftZLQtusG_d1SaZ1QO2ntSsIrSPgmNgsoRFUwQ2b3RzGAJarynHyoTewhirIOpj-sQzoghTirr5sroEN4VEZq5FElTBokBj19zvvlEaDfMWBjOvXQZUaatE8SaTH6pUGH3fXkTH_VUuKmcrJK5ttLXfumCFkHBIleUk1DeUJrmXq_eRZ-ICnkXh_3qXoBrOmtDXAWj0fys9_i9r-u9afw2E4" />
                        </div>
                        <h5 class="font-title-sm text-title-sm text-on-surface mb-1">Amber Night</h5>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-label-caps text-stone-500 uppercase">190 VENTAS / MES</span>
                            <label class="relative inline-flex items-center cursor-pointer scale-90">
                                <input checked="" class="sr-only peer" type="checkbox" />
                                <div
                                    class="w-11 h-6 bg-surface-container-highest rounded-full peer peer-checked:after:translate-x-full peer-checked:bg-primary-container after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all">
                                </div>
                            </label>
                        </div>
                    </div>
                </div>
            </section>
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
