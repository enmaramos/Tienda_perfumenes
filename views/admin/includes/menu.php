<?php
$pagina_actual = basename($_SERVER['PHP_SELF'], ".php");

// Mapeo amigable de títulos según la página activa (Sin términos técnicos confusos)
$titulos_paginas = [
    'dashboard'     => 'Inicio',
    'pos'           => 'Punto de Venta',
    'caja_arqueo'   => 'Caja y Turnos',
    'ventas'        => 'Caja y Turnos',
    'historial_fac' => 'Historial de Ventas',
    'clientes'      => 'Directorio de Clientes',
    'creditos'      => 'Créditos y Abonos',
    'detalles_fac'  => 'Detalle de Factura',
    'descuentos'    => 'Promociones y Regalías',
    'promociones'   => 'Promociones y Regalías',
    'regalias'      => 'Promociones y Regalías',
    'compras'       => 'Registro de Compras',
    'inventario'    => 'Perfumes y Stock',
    'categoria'     => 'Categorías de Perfumes',
    'marcas'        => 'Marcas de Perfumes',
    'proveedor'     => 'Directorio de Proveedores',
    'confi_web'     => 'Personalizar Tienda Web',
    'usuarios'      => 'Control de Usuarios',
    'auditoria'          => 'Historial de Actividades',
    'respaldos'          => 'Respaldos del Sistema',
    'optimizar_imagenes' => 'Control de Imágenes'
];

$titulo_seccion = $titulos_paginas[$pagina_actual] ?? 'Panel de Control';

// Datos reales de sesión
$id_usuario_menu = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 0));
$nombre_usuario  = $_SESSION['nombre_usuario'] ?? 'Usuario';
$email_usuario   = $_SESSION['email'] ?? ($_SESSION['email_usuario'] ?? 'usuario@garagon.com');
$rol_id          = intval($_SESSION['rol_id'] ?? 1); // 1: Admin, 2: Vendedor, 3: Demo Solo Lectura

$es_solo_lectura = ($rol_id === 3 || $id_usuario_menu === 5);

// Normalización de nombre de Rol
if ($es_solo_lectura) {
    $rol_usuario = 'Solo Lectura';
} elseif (isset($_SESSION['rol_usuario'])) {
    $rol_usuario = $_SESSION['rol_usuario'];
} else {
    $rol_usuario = ($rol_id === 1) ? 'Administrador' : 'Vendedor';
}

// El usuario Demo (Solo Lectura) puede ver el menú completo de administración, pero bloqueado para escribir
$es_admin = ($rol_id === 1 || $es_solo_lectura || strtolower($rol_usuario) === 'administrador');
$es_super_admin = !$es_solo_lectura && (function_exists('esSuperAdmin')
    ? esSuperAdmin(isset($conn) ? $conn : null)
    : (strtolower(trim((string)$email_usuario)) === 'mcdavo1309@gmail.com'));

// Generar Iniciales para el Avatar (Ej: "Enmanuel Serrano" -> "ES")
$palabras = explode(' ', trim($nombre_usuario));
$iniciales = '';
if (count($palabras) >= 2) {
    $iniciales = mb_strtoupper(mb_substr($palabras[0], 0, 1) . mb_substr($palabras[1], 0, 1));
} else {
    $iniciales = mb_strtoupper(mb_substr($nombre_usuario, 0, 2));
}
?>

<!-- ======================= TOP APP BAR ======================= -->
<header class="fixed top-0 w-full flex justify-between items-center px-5 h-16 bg-white/80 backdrop-blur-md border-b border-rose-200/80 shadow-xs shadow-rose-200/20 z-40">
    <div class="flex items-center gap-3.5 min-w-0">
        <!-- Botón Hamburguesa -->
        <button id="menu-toggle" type="button" class="w-9 h-9 rounded-xl bg-rose-100/70 border border-rose-200/70 flex items-center justify-center text-rose-700 hover:bg-rose-200/60 transition-all active:scale-95 cursor-pointer shrink-0">
            <i class="ph-bold ph-list text-xl"></i>
        </button>
        <!-- Título Dinámico No Técnico -->
        <div class="flex items-center gap-2 min-w-0">
            <h1 class="font-serif text-xl sm:text-2xl font-bold tracking-tight text-noir truncate">
                <?= $titulo_seccion; ?>
            </h1>
        </div>
    </div>

    <!-- Campanita de Alertas, Perfil de Usuario & Botón Cerrar Sesión en Header -->
    <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">

        <?php if ($es_solo_lectura): ?>
        <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-100/90 text-amber-900 border border-amber-300 text-[10px] font-extrabold uppercase tracking-wider shadow-2xs" title="Cuenta de demostración en modo solo lectura">
            <i class="ph-bold ph-eye text-xs text-amber-700"></i>
            <span>Solo Lectura</span>
        </span>
        <?php endif; ?>

        <?php if ($es_admin && !$es_solo_lectura): ?>
        <!-- Botón Campanita (Centro de Alertas + Interruptor PWA Opcional — Solo Administradores) -->
        <button id="btn-alertas-header" type="button" title="Alertas de Stock y Pagos de Hoy" aria-expanded="false" aria-controls="panel-alertas-header" class="relative w-9 h-9 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200/80 flex items-center justify-center transition-all duration-200 shadow-2xs active:scale-95 cursor-pointer">
            <i class="ph-bold ph-bell text-lg"></i>
            <span id="badge-alertas-header" class="hidden absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-black leading-none flex items-center justify-center ring-2 ring-white shadow-xs">0</span>
        </button>
        <?php endif; ?>

        <!-- Tarjeta Informativa del Perfil (Abre el modal con los datos) -->
        <div id="open-profile-modal" class="flex items-center gap-2.5 p-1 sm:pl-3 rounded-xl bg-white/85 border border-rose-200/80 shadow-2xs cursor-pointer hover:bg-rose-50 transition-all">
            <div class="text-right hidden sm:block">
                <p class="text-xs font-bold text-noir leading-none"><?= htmlspecialchars($nombre_usuario); ?></p>
                <p class="text-[10px] text-rose-600 font-semibold uppercase mt-0.5 leading-none"><?= htmlspecialchars($rol_usuario); ?></p>
            </div>
            <div class="w-8 h-8 rounded-xl bg-rose-600 text-white font-bold flex items-center justify-center text-xs shadow-2xs shadow-rose-300">
                <?= $iniciales; ?>
            </div>
        </div>

        <!-- Botón Destacado para Cerrar Sesión Directo -->
        <button id="btn-logout-header" type="button" title="Cerrar Sesión" class="w-9 h-9 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200/80 flex items-center justify-center transition-all duration-200 shadow-2xs hover:shadow-md hover:shadow-rose-600/20 active:scale-95 cursor-pointer group">
            <i class="ph-bold ph-sign-out text-lg transition-transform group-hover:scale-110"></i>
        </button>

    </div>
</header>

<?php if ($es_admin && !$es_solo_lectura): ?>
<!-- ======================= PANEL DESPLEGABLE: CENTRO DE ALERTAS (SOLO ADMIN) ======================= -->
<div id="panel-alertas-header" class="hidden fixed top-[68px] left-3 right-3 sm:left-auto sm:right-5 sm:w-[370px] bg-white/95 backdrop-blur-xl rounded-3xl border border-rose-200/90 shadow-2xl shadow-rose-950/15 z-50 overflow-hidden">
    <!-- Cabecera -->
    <div class="px-4 py-3 bg-gradient-to-r from-rose-50 via-pink-50/70 to-white border-b border-rose-100 flex items-center justify-between">
        <div class="flex items-center gap-2">
            <div class="w-7 h-7 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-sm">
                <i class="ph-duotone ph-bell-ringing"></i>
            </div>
            <div>
                <h3 class="font-serif text-sm font-bold text-noir leading-tight">Centro de Alertas</h3>
                <p class="text-[10px] text-zinc-500 font-medium leading-tight">Stock bajo y cobros programados hoy</p>
            </div>
        </div>
        <button id="cerrar-panel-alertas" type="button" class="w-7 h-7 rounded-lg text-zinc-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-colors cursor-pointer" title="Cerrar">
            <i class="ph-bold ph-x text-sm"></i>
        </button>
    </div>

    <!-- Interruptor Opcional de Notificaciones en el Celular (PWA) -->
    <div class="px-4 py-3 bg-rose-50/40 border-b border-rose-100">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold text-noir flex items-center gap-1.5">
                    <i class="ph-duotone ph-device-mobile text-rose-600 text-sm"></i>
                    <span>Notificaciones en este celular</span>
                </p>
                <p id="estado-pwa-alertas" class="text-[10px] text-zinc-500 font-medium mt-0.5 leading-snug">
                    Desactivadas · Opcional (máx. 1 aviso por día)
                </p>
            </div>
            <button id="toggle-pwa-alertas" type="button" role="switch" aria-checked="false" class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-zinc-300 transition-colors duration-200 cursor-pointer focus:outline-none focus:ring-2 focus:ring-rose-400 focus:ring-offset-1" title="Activar o desactivar notificaciones en este dispositivo">
                <span id="toggle-pwa-knob" class="inline-block h-4 w-4 transform rounded-full bg-white shadow-sm transition-transform duration-200 translate-x-1"></span>
            </button>
        </div>
    </div>

    <!-- Contenido Desplazable de Alertas -->
    <div class="max-h-[60vh] overflow-y-auto divide-y divide-rose-100">
        <!-- Sección 1: Pagos de Hoy -->
        <div class="p-3.5 space-y-2">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-900">Pagos de Hoy</span>
                    <span id="contador-alertas-pagos" class="px-1.5 py-0.2 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black">0</span>
                </div>
                <a href="creditos.php?estado=hoy" class="text-[11px] font-bold text-rose-600 hover:text-rose-700 hover:underline">Ver en Créditos</a>
            </div>
            <div id="alertas-lista-pagos" class="space-y-1.5">
                <p class="text-[11px] text-zinc-400 py-1.5 text-center">Cargando alertas...</p>
            </div>
        </div>

        <!-- Sección 2: Stock Bajo / Agotados -->
        <div class="p-3.5 space-y-2">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-rose-900">Stock Bajo</span>
                    <span id="contador-alertas-stock" class="px-1.5 py-0.2 rounded-full bg-rose-100 text-rose-700 text-[10px] font-black">0</span>
                </div>
                <a href="dashboard.php#seccion-stock-bajo" id="link-alertas-ir-stock" class="text-[11px] font-bold text-rose-600 hover:text-rose-700 hover:underline">Ver en Inicio</a>
            </div>
            <div id="alertas-lista-stock" class="space-y-1.5">
                <p class="text-[11px] text-zinc-400 py-1.5 text-center">Cargando inventario...</p>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ======================= SIDEBAR (ROSE LUXE DESLIZANTE CON CATEGORÍAS) ======================= -->
<aside id="side-drawer" class="fixed left-0 top-0 h-full w-80 bg-gradient-to-br from-rose-50 via-pink-50 to-rose-100 frosted-sidebar flex flex-col justify-between shrink-0 shadow-2xl shadow-rose-950/20 z-50 transform -translate-x-full transition-transform duration-300 ease-in-out">
    <div class="flex flex-col h-full overflow-hidden">

        <!-- Header del Menú Lateral -->
        <div class="relative px-4 py-3.5 bg-gradient-to-r from-rose-950 via-noir to-rose-900 border-b border-rose-200/30 flex items-center justify-between gap-2.5 shrink-0 overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-24 h-24 bg-amber-400/10 rounded-full blur-xl pointer-events-none"></div>
            <div class="flex items-center gap-3 min-w-0 relative z-10">
                <div class="w-12 h-12 rounded-2xl bg-white/10 border border-amber-300/30 flex items-center justify-center p-1 shadow-md shadow-black/30 backdrop-blur-xs shrink-0">
                    <img src="../../assets/img/logo_GG_transparente.png" alt="Perfumería Garagon" class="w-full h-full object-contain drop-shadow-[0_1px_4px_rgba(251,191,36,0.35)]">
                </div>
                <div class="min-w-0">
                    <span class="font-serif text-[17px] font-bold tracking-tight text-white block leading-tight truncate">
                        Perfumería <span class="text-amber-300">Garagon</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 mt-1 px-2 py-0.5 rounded-full bg-white/10 border border-white/15 text-[9px] text-rose-100 font-bold tracking-widest uppercase">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-300"></span>
                        Panel de Control
                    </span>
                </div>
            </div>
            <button id="close-drawer" class="relative z-10 w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 flex items-center justify-center text-rose-100 hover:text-white transition-colors shrink-0 cursor-pointer" title="Cerrar menú">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <!-- Links de Navegación Organizados por Grupos Operativos -->
        <nav class="flex-1 px-3 py-3 space-y-4 overflow-y-auto text-sm font-semibold hide-scrollbar">

            <!-- ==========================================
                 GRUPO 1: VENTAS Y CAJA (Operación diaria)
                 ========================================== -->
            <div class="space-y-1">
                <div class="px-3 pt-1 pb-1 flex items-center gap-2">
                    <span class="text-[10px] font-black uppercase tracking-widest text-rose-900/60">
                        Ventas y Caja
                    </span>
                    <div class="h-px bg-rose-200/70 flex-1"></div>
                </div>

                <!-- INICIO -->
                <a href="dashboard.php"
                    class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'dashboard') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                    <i class="ph-duotone ph-house-line text-lg <?= ($pagina_actual == 'dashboard') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                    <span>Inicio</span>
                </a>

                <!-- PUNTO DE VENTA -->
                <a href="pos.php"
                    class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'pos') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                    <i class="ph-duotone ph-shopping-cart-simple text-lg <?= ($pagina_actual == 'pos') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                    <span>Punto de Venta</span>
                </a>

                <!-- CAJA Y TURNOS -->
                <a href="caja_arqueo.php"
                    class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'caja_arqueo' || $pagina_actual == 'ventas' || $pagina_actual == 'facturacion') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                    <i class="ph-duotone ph-cash-register text-lg <?= ($pagina_actual == 'caja_arqueo' || $pagina_actual == 'ventas' || $pagina_actual == 'facturacion') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                    <span>Caja y Turnos</span>
                </a>

                <!-- HISTORIAL DE VENTAS -->
                <a href="historial_fac.php"
                    class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'historial_fac' || $pagina_actual == 'detalles_fac') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                    <i class="ph-duotone ph-receipt text-lg <?= ($pagina_actual == 'historial_fac' || $pagina_actual == 'detalles_fac') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                    <span>Historial de Ventas</span>
                </a>

                <!-- DIRECTORIO DE CLIENTES -->
                <a href="clientes.php"
                    class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'clientes') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                    <i class="ph-duotone ph-address-book text-lg <?= ($pagina_actual == 'clientes') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                    <span>Clientes</span>
                </a>

                <!-- CRÉDITOS Y ABONOS -->
                <a href="creditos.php"
                    class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'creditos') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                    <i class="ph-duotone ph-hand-coins text-lg <?= ($pagina_actual == 'creditos') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                    <span>Créditos y Abonos</span>
                </a>
            </div>

            <!-- ==========================================
                 GRUPO 2: CATÁLOGO Y OFERTAS (Productos)
                 ========================================== -->
            <div class="space-y-1">
                <div class="px-3 pt-1 pb-1 flex items-center gap-2">
                    <span class="text-[10px] font-black uppercase tracking-widest text-rose-900/60">
                        Catálogo y Ofertas
                    </span>
                    <div class="h-px bg-rose-200/70 flex-1"></div>
                </div>

                <!-- PERFUMES Y STOCK (Solo Admin) -->
                <?php if ($es_admin): ?>
                    <a href="inventario.php"
                        class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'inventario') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                        <i class="ph-duotone ph-spray-bottle text-lg <?= ($pagina_actual == 'inventario') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                        <span>Perfumes y Stock</span>
                    </a>
                <?php endif; ?>

                <!-- CATEGORÍAS (Solo Admin) -->
                <?php if ($es_admin): ?>
                    <a href="categoria.php"
                        class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'categoria') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                        <i class="ph-duotone ph-circles-three-plus text-lg <?= ($pagina_actual == 'categoria') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                        <span>Categorías</span>
                    </a>
                <?php endif; ?>

                <!-- MARCAS (Solo Admin) -->
                <?php if ($es_admin): ?>
                    <a href="marcas.php"
                        class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'marcas') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                        <i class="ph-duotone ph-sparkle text-lg <?= ($pagina_actual == 'marcas') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                        <span>Marcas</span>
                    </a>
                <?php endif; ?>

                <!-- PROMOCIONES Y REGALÍAS (Unificado) -->
                <a href="descuentos.php"
                    class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'descuentos' || $pagina_actual == 'promociones' || $pagina_actual == 'regalias' || (isset($menu_activo) && $menu_activo == 'promociones')) ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                    <i class="ph-duotone ph-tag-chevron text-lg <?= ($pagina_actual == 'descuentos' || $pagina_actual == 'promociones' || $pagina_actual == 'regalias') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                    <span>Promociones y Regalías</span>
                </a>
            </div>

            <!-- ==========================================
                 GRUPO 3: COMPRAS Y PROVEEDORES (Solo Admin)
                 ========================================== -->
            <?php if ($es_admin): ?>
                <div class="space-y-1">
                    <div class="px-3 pt-1 pb-1 flex items-center gap-2">
                        <span class="text-[10px] font-black uppercase tracking-widest text-rose-900/60">
                            Compras y Abastecimiento
                        </span>
                        <div class="h-px bg-rose-200/70 flex-1"></div>
                    </div>

                    <!-- REGISTRO DE COMPRAS -->
                    <a href="compras.php"
                        class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'compras') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                        <i class="ph-duotone ph-shopping-bag-open text-lg <?= ($pagina_actual == 'compras') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                        <span>Registro de Compras</span>
                    </a>

                    <!-- PROVEEDORES -->
                    <a href="proveedor.php"
                        class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'proveedor') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                        <i class="ph-duotone ph-truck text-lg <?= ($pagina_actual == 'proveedor') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                        <span>Proveedores</span>
                    </a>
                </div>
            <?php endif; ?>

            <!-- ==========================================
                 GRUPO 4: ADMINISTRACIÓN GENERAL (Solo Admin)
                 ========================================== -->
            <?php if ($es_admin): ?>
                <div class="space-y-1">
                    <div class="px-3 pt-1 pb-1 flex items-center gap-2">
                        <span class="text-[10px] font-black uppercase tracking-widest text-rose-900/60">
                            Administración y Tienda
                        </span>
                        <div class="h-px bg-rose-200/70 flex-1"></div>
                    </div>

                    <!-- TIENDA EN LÍNEA -->
                    <a href="confi_web.php"
                        class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'confi_web') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                        <i class="ph-duotone ph-storefront text-lg <?= ($pagina_actual == 'confi_web') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                        <span>Tienda en Línea</span>
                    </a>

                    <!-- PERSONAL Y USUARIOS -->
                    <a href="usuarios.php"
                        class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'usuarios') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                        <i class="ph-duotone ph-users-three text-lg <?= ($pagina_actual == 'usuarios') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                        <span>Personal y Usuarios</span>
                    </a>

                    <!-- HISTORIAL DE ACTIVIDADES (AUDITORÍA) -->
                    <a href="auditoria.php"
                        class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'auditoria') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                        <i class="ph-duotone ph-shield-check text-lg <?= ($pagina_actual == 'auditoria') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                        <span>Historial de Actividades</span>
                    </a>
                </div>
            <?php endif; ?>

            <!-- ==========================================
                 GRUPO 5: MANTENIMIENTO Y SERVIDOR (Exclusivo Super Admin)
                 ========================================== -->
            <?php if ($es_super_admin): ?>
                <div class="space-y-1">
                    <div class="px-3 pt-1 pb-1 flex items-center gap-2">
                        <span class="text-[10px] font-black uppercase tracking-widest text-rose-900/60">
                            Mantenimiento y Servidor
                        </span>
                        <div class="h-px bg-rose-200/70 flex-1"></div>
                    </div>

                    <!-- RESPALDOS DE BASE DE DATOS -->
                    <a href="respaldos.php"
                        class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'respaldos') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                        <i class="ph-duotone ph-database text-lg <?= ($pagina_actual == 'respaldos') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                        <span>Respaldos del Sistema</span>
                    </a>

                    <!-- CONTROL Y OPTIMIZACIÓN DE IMÁGENES -->
                    <a href="optimizar_imagenes.php"
                        class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all font-medium <?= ($pagina_actual == 'optimizar_imagenes') ? 'text-rose-700 bg-white shadow-xs border border-rose-200 font-bold' : 'text-zinc-700 hover:text-rose-600 hover:bg-white/60' ?>">
                        <i class="ph-duotone ph-images text-lg <?= ($pagina_actual == 'optimizar_imagenes') ? 'text-rose-600' : 'text-zinc-500' ?>"></i>
                        <span>Control de Imágenes</span>
                    </a>
                </div>
            <?php endif; ?>

        </nav>

        <!-- Botón Instalar App (solo visible si aún no está instalada como PWA) -->
        <div class="p-3 border-t border-rose-200/70 bg-white/60 shrink-0 hidden" data-pwa-install-btn data-pwa-only-prompt="1">
            <button type="button" onclick="instalarAppPWA()"
                class="w-full flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-rose-950 via-noir to-rose-900 hover:from-rose-900 hover:to-rose-800 text-white text-xs font-bold tracking-wide shadow-sm cursor-pointer transition-all active:scale-[0.99]">
                <i class="ph-bold ph-download-simple text-amber-300 text-sm"></i>
                <span>Instalar App SIGOP</span>
            </button>
        </div>

    </div>
</aside>

<!-- ======================= MODAL PERFIL (HAUTE PARFUMERIE STYLE) ======================= -->
<div id="profile-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6 backdrop-blur-md bg-noir/40 transition-all duration-300">
    <div class="relative w-full max-w-sm bg-white rounded-3xl overflow-hidden border border-rose-200/80 shadow-2xl shadow-rose-950/20 transform transition-all">

        <!-- Banner de Encabezado Decorativo -->
        <div class="h-24 bg-gradient-to-r from-rose-950 via-noir to-rose-900 relative flex items-start justify-between p-4 overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-24 h-24 bg-rose-500/10 rounded-full blur-xl pointer-events-none"></div>
            <div class="flex items-center gap-2 relative z-10">
                <div class="w-7 h-7 rounded-lg bg-white/10 backdrop-blur-xs p-0.5 border border-amber-300/30 flex items-center justify-center">
                    <img src="../../assets/img/logo_GG_transparente.png" alt="Garagon" class="w-full h-full object-contain">
                </div>
                <span class="text-[10px] font-bold uppercase tracking-widest text-amber-200">Perfumería Garagon</span>
            </div>

            <!-- Botón Cerrar Modal -->
            <button id="close-profile-modal" type="button" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors cursor-pointer relative z-10 border border-white/10">
                <i class="ph-bold ph-x text-sm"></i>
            </button>
        </div>

        <!-- Cuerpo del Modal -->
        <div class="px-6 pb-7 pt-0 flex flex-col items-center text-center relative z-10">

            <!-- Avatar Superpuesto -->
            <div class="-mt-11 mb-3">
                <div class="w-20 h-20 rounded-2xl bg-gradient-to-tr from-rose-600 via-pink-600 to-rose-500 text-white font-serif text-2xl font-bold flex items-center justify-center shadow-lg shadow-rose-900/30 border-4 border-white">
                    <?= $iniciales; ?>
                </div>
            </div>

            <!-- Nombre de Usuario -->
            <h3 class="font-serif text-xl font-bold text-noir leading-snug">
                <?= htmlspecialchars($nombre_usuario); ?>
            </h3>

            <!-- Insignia de Rol -->
            <div class="mt-1.5 mb-4">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 border border-rose-200/80 text-[10px] font-bold text-rose-700 uppercase tracking-wider">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                    <?= htmlspecialchars($rol_usuario); ?>
                </span>
            </div>

            <!-- Tarjeta con Correo Electrónico -->
            <div class="w-full p-3.5 rounded-2xl bg-rose-50/40 border border-rose-100 flex items-center gap-3 text-left">
                <div class="w-9 h-9 rounded-xl bg-white border border-rose-200/60 text-rose-600 flex items-center justify-center text-lg shrink-0 shadow-xs">
                    <i class="ph-duotone ph-envelope-simple"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[10px] font-bold text-rose-700 uppercase tracking-wider">Correo Electrónico</p>
                    <p class="text-xs font-semibold text-noir truncate"><?= htmlspecialchars($email_usuario); ?></p>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- ======================= SCRIPTS MENÚ & PERFIL ======================= -->
<script>
    // Control del Drawer (Menú Lateral)
    const menuToggle = document.getElementById('menu-toggle');
    const closeDrawer = document.getElementById('close-drawer');
    const sideDrawer = document.getElementById('side-drawer');

    const toggleDrawer = () => {
        sideDrawer.classList.toggle('-translate-x-full');
    };

    if (menuToggle) menuToggle.addEventListener('click', toggleDrawer);
    if (closeDrawer) closeDrawer.addEventListener('click', toggleDrawer);

    // Cerrar menú lateral al hacer clic afuera
    document.addEventListener('click', (e) => {
        if (sideDrawer && menuToggle && !sideDrawer.contains(e.target) && !menuToggle.contains(e.target) && !sideDrawer.classList.contains('-translate-x-full')) {
            sideDrawer.classList.add('-translate-x-full');
        }
    });

    // Control Modal Perfil (Solo se cierra con la X)
    const profileModal = document.getElementById('profile-modal');
    const openProfileModal = document.getElementById('open-profile-modal');
    const closeProfileModal = document.getElementById('close-profile-modal');

    if (openProfileModal && profileModal) {
        openProfileModal.addEventListener('click', () => {
            profileModal.classList.remove('hidden');
            profileModal.classList.add('flex');
        });
    }

    if (closeProfileModal && profileModal) {
        closeProfileModal.addEventListener('click', () => {
            profileModal.classList.add('hidden');
            profileModal.classList.remove('flex');
        });
    }

    // CONFIRMACIÓN DE CERRAR SESIÓN DESDE EL HEADER O SIDEBAR
    const btnLogoutHeader = document.getElementById('btn-logout-header');

    if (btnLogoutHeader) {
        btnLogoutHeader.addEventListener('click', () => {
            Swal.fire({
                title: '¿Cerrar Sesión?',
                text: '¿Está seguro de que desea salir del sistema?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#e11d48', // Color Rose
                cancelButtonColor: '#181114',  // Color Noir
                confirmButtonText: '<i class="ph-bold ph-sign-out mr-1"></i> Sí, Cerrar Sesión',
                cancelButtonText: 'Cancelar',
                allowOutsideClick: false,
                allowEscapeKey: false,
                customClass: {
                    popup: 'rounded-3xl border border-rose-200/80 shadow-2xl',
                    title: 'font-serif text-xl font-bold text-noir',
                    confirmButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-4 py-3',
                    cancelButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-4 py-3'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "../../controllers/logout.php";
                }
            });
        });
    }

    // Bloqueo de navegación del botón atrás tras logout
    window.history.pushState(null, "", window.location.href);
    window.onpopstate = function() {
        window.history.pushState(null, "", window.location.href);
    };
</script>
