<?php
$pagina_actual = basename($_SERVER['PHP_SELF'], ".php");
?>

<!-- TopAppBar -->
<header
    class="fixed top-0 w-full flex justify-between items-center px-6 h-16 bg-white/80 dark:bg-zinc-950/80 backdrop-blur-md border-b border-rose-100/50 dark:border-rose-900/30 shadow-sm shadow-rose-200/10 z-40">
    <div class="flex items-center gap-4">
        <span
            class="material-symbols-outlined text-rose-300 dark:text-rose-200 cursor-pointer hover:opacity-80 transition-opacity"
            id="menu-toggle">menu</span>
        <span class="text-2xl font-serif italic text-rose-400 dark:text-rose-300">Lumina</span>
    </div>
    <div class="flex items-center gap-4">
        <div id="open-profile-modal"
            class="w-8 h-8 rounded-full bg-primary-container flex items-center justify-center overflow-hidden cursor-pointer">
            <img alt="Admin Profile" class="w-full h-full object-cover"
                data-alt="A professional headshot of a sophisticated woman with a warm expression, set against a minimalist studio background with soft pink ambient lighting. The style is clean and high-end editorial, matching the Lumina brand aesthetic of soft vitality and luxury. The lighting is diffused and flattering, emphasizing a modern professional identity."
                src="https://lh3.googleusercontent.com/aida-public/AB6AXuBACTZy7csIr83Rx_-Ys1j7oSFBXgkbG7ZnskiWMdD7aOKJpekGp413K7VG_oBGFnWL15LQMg2A76dE_uw6lPGpU7gGVspm6vP_0-MASFl6zStd3xRwGekYmLW5c47xyyWFbaCXEqWBoRKUqxf38hNbqAUHKWsGeTOWMpm37MeIAZZxL6HYZG6U6W-uwDAmxfva15coG_TQK4Bv2dCog9F9YKKnLWUIitEyTmieh5d8uUY-nJbwEc4geDDZo6eGZwWRMQgUNDUWYSXq" />
        </div>
    </div>
</header>


<!-- NavigationDrawer -->
<aside
    class="fixed left-0 top-0 h-full w-72 bg-white dark:bg-zinc-900 z-50 transform -translate-x-full transition-transform duration-300 ease-in-out shadow-2xl border-r border-stone-200/50"
    id="side-drawer">

    <div class="flex justify-end p-4 md:hidden">
        <button class="material-symbols-outlined text-zinc-500" id="close-drawer">
            close
        </button>
    </div>

    <div class="px-6 mb-8 transition-opacity duration-300">
        <h2 class="font-serif text-sm uppercase tracking-widest text-rose-400">
            Lumina Essence
        </h2>
    </div>

    <nav class="flex flex-col gap-2 px-3">

        <!-- INICIO -->
        <a
            href="dashboard.php"
            class="flex items-center gap-4 p-3 rounded-lg transition-all duration-300
            <?= ($pagina_actual == 'dashboard')
                ? 'bg-rose-100/50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-300 border-r-2 border-rose-400'
                : 'text-zinc-500 dark:text-zinc-400 hover:text-rose-400 hover:bg-white/40'
            ?>">

            <span class="material-symbols-outlined">
                dashboard
            </span>

            <span class="font-serif text-sm uppercase tracking-widest whitespace-nowrap">
                Inicio
            </span>
        </a>

        <!-- CAJA -->
        <a
            href="facturacion.php"
            class="flex items-center gap-4 p-3 rounded-lg transition-all duration-300
            <?= ($pagina_actual == 'facturacion' || $pagina_actual == 'detalles_fac')
                ? 'bg-rose-100/50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-300 border-r-2 border-rose-400'
                : 'text-zinc-500 dark:text-zinc-400 hover:text-rose-400 hover:bg-white/40'
            ?>">

            <span class="material-symbols-outlined">
                point_of_sale
            </span>

            <span class="font-serif text-sm uppercase tracking-widest whitespace-nowrap">
                Caja
            </span>
        </a>

        <!-- FACTURAS -->
        <a
            href="historial_fac.php"
            class="flex items-center gap-4 p-3 rounded-lg transition-all duration-300
            <?= ($pagina_actual == 'historial_fac')
                ? 'bg-rose-100/50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-300 border-r-2 border-rose-400'
                : 'text-zinc-500 dark:text-zinc-400 hover:text-rose-400 hover:bg-white/40'
            ?>">

            <span class="material-symbols-outlined">
                receipt_long
            </span>

            <span class="font-serif text-sm uppercase tracking-widest whitespace-nowrap">
                Facturas
            </span>
        </a>

        <!-- PROMOCIONES -->
        <a
            href="descuentos.php"
            class="flex items-center gap-4 p-3 rounded-lg transition-all duration-300
            <?= ($pagina_actual == 'descuentos')
                ? 'bg-rose-100/50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-300 border-r-2 border-rose-400'
                : 'text-zinc-500 dark:text-zinc-400 hover:text-rose-400 hover:bg-white/40'
            ?>">

            <span class="material-symbols-outlined">
                local_offer
            </span>

            <span class="font-serif text-sm uppercase tracking-widest whitespace-nowrap">
                Promociones
            </span>
        </a>

        <!-- COMPRAS (CORREGIDO A 'compras') -->
        <a
            href="compras.php"
            class="flex items-center gap-4 p-3 rounded-lg transition-all duration-300
            <?= ($pagina_actual == 'compras')
                ? 'bg-rose-100/50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-300 border-r-2 border-rose-400'
                : 'text-zinc-500 dark:text-zinc-400 hover:text-rose-400 hover:bg-white/40'
            ?>">

            <span class="material-symbols-outlined">
                shopping_cart
            </span>

            <span class="font-serif text-sm uppercase tracking-widest whitespace-nowrap">
                Compras
            </span>
        </a>

        <!-- CATEGORÍAS -->
        <a
            href="categoria.php"
            class="flex items-center gap-4 p-3 rounded-lg transition-all duration-300
                <?= ($pagina_actual == 'categoria')
                    ? 'bg-rose-100/50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-300 border-r-2 border-rose-400'
                    : 'text-zinc-500 dark:text-zinc-400 hover:text-rose-400 hover:bg-white/40'
                ?>">

            <span class="material-symbols-outlined">
                category
            </span>

            <span class="font-serif text-sm uppercase tracking-widest whitespace-nowrap">
                Categorías
            </span>

        </a>

        <!-- INVENTARIO -->
        <a
            href="inventario.php"
            class="flex items-center gap-4 p-3 rounded-lg transition-all duration-300
            <?= ($pagina_actual == 'inventario')
                ? 'bg-rose-100/50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-300 border-r-2 border-rose-400'
                : 'text-zinc-500 dark:text-zinc-400 hover:text-rose-400 hover:bg-white/40'
            ?>">

            <span class="material-symbols-outlined">
                inventory_2
            </span>

            <span class="font-serif text-sm uppercase tracking-widest whitespace-nowrap">
                Inventario
            </span>
        </a>

        <!-- PROVEEDORES -->
        <a
            href="proveedor.php"
            class="flex items-center gap-4 p-3 rounded-lg transition-all duration-300
            <?= ($pagina_actual == 'proveedor')
                ? 'bg-rose-100/50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-300 border-r-2 border-rose-400'
                : 'text-zinc-500 dark:text-zinc-400 hover:text-rose-400 hover:bg-white/40'
            ?>">

            <span class="material-symbols-outlined">
                local_shipping
            </span>

            <span class="font-serif text-sm uppercase tracking-widest whitespace-nowrap">
                Proveedores
            </span>

        </a>

        <!-- TIENDA WEB -->
        <a
            href="confi_web.php"
            class="flex items-center gap-4 p-3 rounded-lg transition-all duration-300
            <?= ($pagina_actual == 'confi_web')
                ? 'bg-rose-100/50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-300 border-r-2 border-rose-400'
                : 'text-zinc-500 dark:text-zinc-400 hover:text-rose-400 hover:bg-white/40'
            ?>">

            <span class="material-symbols-outlined">
                storefront
            </span>

            <span class="font-serif text-sm uppercase tracking-widest whitespace-nowrap">
                Tienda Web
            </span>
        </a>

        <!-- USUARIOS -->
        <a
            href="usuarios.php"
            class="flex items-center gap-4 p-3 rounded-lg transition-all duration-300
            <?= ($pagina_actual == 'usuarios')
                ? 'bg-rose-100/50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-300 border-r-2 border-rose-400'
                : 'text-zinc-500 dark:text-zinc-400 hover:text-rose-400 hover:bg-white/40'
            ?>">

            <span class="material-symbols-outlined">
                group
            </span>

            <span class="font-serif text-sm uppercase tracking-widest whitespace-nowrap">
                Usuarios
            </span>

        </a>

        <!-- AUDITORÍAS -->
        <a
            href="auditoria.php"
            class="flex items-center gap-4 p-3 rounded-lg transition-all duration-300
            <?= ($pagina_actual == 'auditoria')
                ? 'bg-rose-100/50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-300 border-r-2 border-rose-400'
                : 'text-zinc-500 dark:text-zinc-400 hover:text-rose-400 hover:bg-white/40'
            ?>">

            <span class="material-symbols-outlined">
                history
            </span>

            <span class="font-serif text-sm uppercase tracking-widest whitespace-nowrap">
                Auditorías
            </span>

        </a>

    </nav>

</aside>

<!-- MODAL PERFIL -->
<div id="profile-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center p-6 sm:p-12 backdrop-blur-xl bg-black/20">

    <div
        class="relative w-full max-w-lg bg-white/90 rounded-3xl overflow-hidden border border-white/50 shadow-2xl">

        <!-- BOTÓN CERRAR -->
        <button id="close-profile-modal"
            class="absolute top-6 right-6 p-2 rounded-full text-outline hover:bg-primary-container transition-all">

            <span class="material-symbols-outlined text-[28px]">close</span>
        </button>

        <!-- CONTENIDO -->
        <div class="p-12 flex flex-col items-center text-center">

            <!-- FOTO -->
            <div class="relative mb-8 group">

                <div
                    class="absolute inset-0 bg-primary-container/20 rounded-full scale-110 blur-xl group-hover:scale-125 transition-transform duration-500">
                </div>

                <div
                    class="relative w-40 h-40 rounded-full border-4 border-white shadow-md overflow-hidden bg-surface-container">

                    <img class="w-full h-full object-cover"
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuAi_ZuRGh82Xj72D-3tF6x4VfriSNdpB9DK-2V42XphJGkm0vhRoh0P7vBdW0nSrHpBFFt8cGmeGz7tgKQDwGLU1iwsv4TBwgsTSrgPX9iiT7L8zc3NkdsI3C99CLN7zyGsScus6gk3Owl0E1sXryTjyj2Tgtxpu3TW25T5mAxV_N1s3gMICJqb6aq0Qnm3srb40UrkDsTvUukXEkZARjpIKxTBJE6_McynQs-P_bN0lylAv3swE2f0h5CKLR8PNP9X09A6ZkOl7Lub" />
                </div>
            </div>

            <!-- DATOS -->
            <div class="space-y-2 mb-12">

                <h2 class="font-headline-md text-headline-md text-on-surface">
                    Administrador
                </h2>

                <div class="flex flex-col items-center gap-1">

                    <span
                        class="font-label-caps text-label-caps text-primary tracking-[0.15em] uppercase">
                        Panel Administrativo
                    </span>

                    <div class="flex items-center gap-2 text-outline mt-1">

                        <span class="material-symbols-outlined text-sm">mail</span>

                        <span class="font-body-md text-body-md">
                            admin@lumina.com
                        </span>

                    </div>

                </div>

            </div>

            <!-- OPCIONES -->
            <div class="w-full grid grid-cols-2 gap-4 mb-10">

                <div
                    class="p-4 rounded-2xl bg-surface-container-low border border-rose-50 flex flex-col items-center gap-1 cursor-pointer hover:bg-primary-container/20 transition-colors">

                    <span class="material-symbols-outlined text-primary">
                        manage_accounts
                    </span>

                    <span class="font-label-caps text-[10px] text-outline">
                        Mi Perfil
                    </span>

                </div>

                <div
                    class="p-4 rounded-2xl bg-surface-container-low border border-rose-50 flex flex-col items-center gap-1 cursor-pointer hover:bg-primary-container/20 transition-colors">

                    <span class="material-symbols-outlined text-primary">
                        security
                    </span>

                    <span class="font-label-caps text-[10px] text-outline">
                        Privacidad
                    </span>

                </div>

            </div>

            <!-- BOTÓN CERRAR SESIÓN -->
            <a href="../../controllers/logout.php"
                class="w-full py-5 bg-primary text-on-primary rounded-2xl font-button text-button shadow-lg hover:opacity-90 transition-all flex items-center justify-center gap-3">

                <span class="material-symbols-outlined text-lg">logout</span>

                Cerrar Sesión

            </a>

        </div>

    </div>

</div>

<script>
    // MODAL PERFIL
    const profileModal = document.getElementById('profile-modal');
    const openProfileModal = document.getElementById('open-profile-modal');
    const closeProfileModal = document.getElementById('close-profile-modal');

    // Abrir modal
    openProfileModal.addEventListener('click', () => {
        profileModal.classList.remove('hidden');
        profileModal.classList.add('flex');
    });

    // Cerrar modal
    closeProfileModal.addEventListener('click', () => {
        profileModal.classList.add('hidden');
        profileModal.classList.remove('flex');
    });

    // Cerrar al hacer click afuera
    profileModal.addEventListener('click', (e) => {
        if (e.target === profileModal) {
            profileModal.classList.add('hidden');
            profileModal.classList.remove('flex');
        }
    });
</script>

<script>
    // Bloquear botón atrás después del logout
    window.history.pushState(null, "", window.location.href);

    window.onpopstate = function() {
        window.history.pushState(null, "", window.location.href);
    };
</script>

<!-- Script para el menú lateral -->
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
        if (!sideDrawer.contains(e.target) && !menuToggle.contains(e.target) && !sideDrawer.classList.contains(
                '-translate-x-full')) {
            sideDrawer.classList.add('-translate-x-full');
        }
    });
</script>