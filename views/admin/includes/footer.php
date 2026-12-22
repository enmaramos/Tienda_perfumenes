<?php
// Variables de contexto para avisos inteligentes en el panel administrativo
$emailFooterActual    = $_SESSION['email'] ?? ($_SESSION['email_usuario'] ?? '');
$uidFooterActual      = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 0));
$rolIdFooter          = intval($_SESSION['rol_id'] ?? 2);
$rolNombreFooter      = strtolower(trim((string)($_SESSION['rol_usuario'] ?? '')));
$esSoloLecturaFooter  = (isset($es_solo_lectura) && $es_solo_lectura) || ($rolIdFooter === 3) || ($uidFooterActual === 5);
$esAdminFooter        = !$esSoloLecturaFooter && (
    (isset($es_admin) && $es_admin)
    || ($rolIdFooter === 1)
    || ($rolNombreFooter === 'administrador' || $rolNombreFooter === 'admin')
);
$esSuperAdminFooter   = !$esSoloLecturaFooter && (
    (isset($es_super_admin) && $es_super_admin)
    || (function_exists('esSuperAdmin') && esSuperAdmin(isset($conn) ? $conn : null))
    || (strtolower(trim((string)$emailFooterActual)) === 'mcdavo1309@gmail.com')
);

if (session_status() === PHP_SESSION_ACTIVE && empty($_SESSION['alerta_sesion_token'])) {
    try {
        $_SESSION['alerta_sesion_token'] = bin2hex(random_bytes(8));
    } catch (Exception $e) {
        $_SESSION['alerta_sesion_token'] = uniqid('sg_', true);
    }
}
$alertaSesionToken = $_SESSION['alerta_sesion_token'] ?? 'default';
$alertaUsuarioId   = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 0));
?>
<!-- ======================= FOOTER CORPORATIVO (PERFUMERÍA GARAGON) ======================= -->
<footer class="fixed bottom-0 left-0 w-full py-1.5 px-4 sm:px-6 border-t border-rose-200/60 bg-white/85 backdrop-blur-md flex flex-wrap items-center justify-center gap-x-2.5 gap-y-0.5 text-[11px] text-center z-30">
    <div class="flex items-center gap-1.5">
        <span class="w-2 h-2 rounded-full bg-rose-600"></span>
        <span class="font-serif font-bold tracking-tight text-noir text-xs">
            SIGOP <span class="text-rose-600 font-sans font-semibold text-[11px]">| Perfumería Garagon</span>
        </span>
    </div>
    <span class="hidden sm:inline text-rose-300">•</span>
    <span class="hidden md:inline text-[11px] text-rose-700/80 font-medium">
        Sistema de Gestión Operativa para Perfumería
    </span>
    <span class="hidden md:inline text-rose-300">•</span>
    <p class="text-noir/65 font-medium text-[11px]">
        © <?= date('Y'); ?> Todos los derechos reservados.
    </p>
</footer>

<script>
// Motor silencioso de respaldo automático diario (corre en segundo plano; aviso visual solo para Super Admin)
(function () {
    const endpoint = (window.APP_BASE || '') + '/controllers/respaldos.php?accion=verificar_auto';
    const esSuperAdmin = <?= $esSuperAdminFooter ? 'true' : 'false'; ?>;
    let enCurso = false;

    async function revisarRespaldoAuto() {
        if (enCurso) return;
        enCurso = true;
        try {
            const res = await fetch(endpoint, { credentials: 'same-origin', cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();
            if (data && data.estado === 'ok' && data.ejecutado) {
                if (esSuperAdmin && typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: `Respaldo automático generado (${data.hora_fmt || ''})`,
                        text: data.archivo || '',
                        showConfirmButton: false,
                        timer: 3500
                    });
                }
                if (esSuperAdmin && window.location.pathname.indexOf('respaldos.php') !== -1) {
                    setTimeout(() => window.location.reload(), 1600);
                }
            }
        } catch (e) {
            // Silencioso para no interrumpir la operación diaria
        } finally {
            enCurso = false;
        }
    }

    setTimeout(revisarRespaldoAuto, 2500);
    setInterval(revisarRespaldoAuto, 30000);
})();
</script>

<?php if ($esAdminFooter): ?>
<script>
// ============================================================================
// CENTRO DE ALERTAS INTELIGENTES (SOLO ADMIN): STOCK BAJO + PAGOS HOY + PWA
// ============================================================================
(function () {
    const base = (window.APP_BASE || '').replace(/\/+$/, '');
    const endpointAlertas   = base + '/controllers/alertas_stock.php';
    const dashboardStockUrl = base + '/views/admin/dashboard.php#seccion-stock-bajo';
    const creditosHoyUrl    = base + '/views/admin/creditos.php?estado=hoy';
    const pwaIconUrl        = base + '/assets/img/pwa-icon-192.png';

    const usuarioId   = <?= json_encode($alertaUsuarioId); ?>;
    const sesionToken = <?= json_encode($alertaSesionToken); ?>;

    const keyStockSesion = 'garagon_stock_alerta_v1_' + usuarioId + '_' + sesionToken;
    const keyPagosSesion = 'garagon_pagos_alerta_v1_' + usuarioId + '_' + sesionToken;
    const keyPwaOptIn    = 'garagon_pwa_alertas_optin_u' + usuarioId;
    const keyPwaDiaStock = 'garagon_pwa_dia_stock_u' + usuarioId;
    const keyPwaDiaPagos = 'garagon_pwa_dia_pagos_u' + usuarioId;

    const btnBell       = document.getElementById('btn-alertas-header');
    const badgeBell     = document.getElementById('badge-alertas-header');
    const panelAlertas  = document.getElementById('panel-alertas-header');
    const btnCerrar     = document.getElementById('cerrar-panel-alertas');
    const togglePwa     = document.getElementById('toggle-pwa-alertas');
    const toggleKnob    = document.getElementById('toggle-pwa-knob');
    const estadoPwaTxt  = document.getElementById('estado-pwa-alertas');
    const listaPagosEl  = document.getElementById('alertas-lista-pagos');
    const listaStockEl  = document.getElementById('alertas-lista-stock');
    const contPagosEl   = document.getElementById('contador-alertas-pagos');
    const contStockEl   = document.getElementById('contador-alertas-stock');
    const linkIrStock   = document.getElementById('link-alertas-ir-stock');

    let consultando = false;
    let colaToasts = [];
    let procesandoCola = false;
    let ultimoPayload = null;

    function escaparHtml(str) {
        return String(str || '').replace(/[&<>"']/g, (ch) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[ch]);
    }

    function formatearCordobas(num) {
        const val = Number(num || 0);
        return 'C$ ' + val.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function esIOS() {
        const ua = navigator.userAgent || '';
        return /iPad|iPhone|iPod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    }

    function estaInstaladaPWA() {
        return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    }

    function soportaNotificaciones() {
        return ('Notification' in window);
    }

    function leerLocal(key) {
        try { return localStorage.getItem(key); } catch (e) { return null; }
    }

    function guardarLocal(key, val) {
        try { localStorage.setItem(key, val); } catch (e) {}
    }

    function pwaOptInActivo() {
        return leerLocal(keyPwaOptIn) === '1' && soportaNotificaciones() && Notification.permission === 'granted';
    }

    function enfocarTablaStockBajo() {
        const seccion = document.getElementById('seccion-stock-bajo');
        if (!seccion) return false;
        seccion.scrollIntoView({ behavior: 'smooth', block: 'center' });
        seccion.classList.add('ring-2', 'ring-rose-500', 'ring-offset-2');
        setTimeout(() => {
            seccion.classList.remove('ring-2', 'ring-rose-500', 'ring-offset-2');
        }, 2600);
        return true;
    }

    function irATablaStockBajo() {
        cerrarPanel();
        const enDashboard = window.location.pathname.indexOf('dashboard.php') !== -1;
        if (enDashboard && enfocarTablaStockBajo()) return;
        window.location.href = dashboardStockUrl;
    }

    function irAPagosHoy(clienteId) {
        cerrarPanel();
        if (clienteId && Number(clienteId) > 0) {
            window.location.href = base + '/views/admin/creditos.php?cliente_id=' + encodeURIComponent(clienteId);
            return;
        }
        window.location.href = creditosHoyUrl;
    }

    function cerrarPanel() {
        if (!panelAlertas) return;
        panelAlertas.classList.add('hidden');
        if (btnBell) btnBell.setAttribute('aria-expanded', 'false');
    }

    function abrirPanel() {
        if (!panelAlertas) return;
        panelAlertas.classList.remove('hidden');
        if (btnBell) btnBell.setAttribute('aria-expanded', 'true');
        actualizarEstadoTogglePWA();
    }

    // ------------------ INTERRUPTOR OPCIONAL PWA ------------------
    function actualizarEstadoTogglePWA(mensajePersonalizado) {
        if (!togglePwa || !toggleKnob || !estadoPwaTxt) return;

        const activo = pwaOptInActivo();
        togglePwa.setAttribute('aria-checked', activo ? 'true' : 'false');
        togglePwa.classList.toggle('bg-rose-600', activo);
        togglePwa.classList.toggle('bg-zinc-300', !activo);
        toggleKnob.classList.toggle('translate-x-6', activo);
        toggleKnob.classList.toggle('translate-x-1', !activo);

        if (mensajePersonalizado) {
            estadoPwaTxt.textContent = mensajePersonalizado;
            return;
        }

        if (!soportaNotificaciones()) {
            if (esIOS() && !estaInstaladaPWA()) {
                estadoPwaTxt.textContent = 'En iPhone, instala la app («Agregar a inicio») para activarlas';
            } else {
                estadoPwaTxt.textContent = 'Este navegador no soporta notificaciones del sistema';
            }
            return;
        }

        if (Notification.permission === 'denied') {
            estadoPwaTxt.textContent = 'Permiso bloqueado en los ajustes de tu navegador';
            return;
        }

        estadoPwaTxt.textContent = activo
            ? 'Activas · Máximo 1 aviso al día por stock y pagos'
            : 'Desactivadas · Opcional (máx. 1 aviso por día)';
    }

    async function enviarNotificacionNativa(titulo, cuerpo, targetUrl, tag) {
        if (!soportaNotificaciones() || Notification.permission !== 'granted') return false;

        const opciones = {
            body: cuerpo,
            icon: pwaIconUrl,
            badge: pwaIconUrl,
            tag: tag || 'garagon-alerta',
            renotify: false,
            data: { url: targetUrl }
        };

        try {
            if ('serviceWorker' in navigator) {
                const reg = await navigator.serviceWorker.ready;
                if (reg && typeof reg.showNotification === 'function') {
                    await reg.showNotification(titulo, opciones);
                    return true;
                }
            }
        } catch (e) {
            // Fallback a Notification directa
        }

        try {
            const n = new Notification(titulo, opciones);
            n.onclick = () => {
                window.focus();
                if (targetUrl) window.location.href = targetUrl;
                n.close();
            };
            return true;
        } catch (e) {
            return false;
        }
    }

    async function manejarClickTogglePWA() {
        if (pwaOptInActivo()) {
            guardarLocal(keyPwaOptIn, '0');
            actualizarEstadoTogglePWA('Desactivadas en este dispositivo');
            return;
        }

        if (!soportaNotificaciones()) {
            if (esIOS() && !estaInstaladaPWA()) {
                actualizarEstadoTogglePWA('En iPhone: abre en Safari → Compartir → «Agregar a inicio»');
            } else {
                actualizarEstadoTogglePWA('Tu navegador actual no soporta notificaciones nativas');
            }
            return;
        }

        if (Notification.permission === 'denied') {
            actualizarEstadoTogglePWA('Permiso bloqueado: actívalo en configuración del sitio');
            return;
        }

        try {
            const permiso = await Notification.requestPermission();
            if (permiso === 'granted') {
                guardarLocal(keyPwaOptIn, '1');
                actualizarEstadoTogglePWA('Activas · Máximo 1 aviso al día por stock y pagos');
                await enviarNotificacionNativa(
                    'Alertas de Garagon activadas',
                    'Te avisaremos sobre stock bajo y pagos del día (máx. 1 vez por día).',
                    dashboardStockUrl,
                    'garagon-pwa-bienvenida'
                );
            } else if (permiso === 'denied') {
                guardarLocal(keyPwaOptIn, '0');
                actualizarEstadoTogglePWA('Permiso denegado · Quedan desactivadas');
            } else {
                guardarLocal(keyPwaOptIn, '0');
                actualizarEstadoTogglePWA('Desactivadas · Opcional (máx. 1 aviso por día)');
            }
        } catch (e) {
            guardarLocal(keyPwaOptIn, '0');
            actualizarEstadoTogglePWA('No se pudo solicitar el permiso de notificación');
        }
    }

    if (btnBell && panelAlertas) {
        btnBell.addEventListener('click', (e) => {
            e.stopPropagation();
            if (panelAlertas.classList.contains('hidden')) {
                abrirPanel();
            } else {
                cerrarPanel();
            }
        });
    }
    if (btnCerrar) btnCerrar.addEventListener('click', cerrarPanel);
    if (togglePwa) togglePwa.addEventListener('click', manejarClickTogglePWA);
    if (linkIrStock) {
        linkIrStock.addEventListener('click', (e) => {
            if (window.location.pathname.indexOf('dashboard.php') !== -1) {
                e.preventDefault();
                irATablaStockBajo();
            }
        });
    }

    document.addEventListener('click', (e) => {
        if (!panelAlertas || panelAlertas.classList.contains('hidden')) return;
        if (panelAlertas.contains(e.target) || (btnBell && btnBell.contains(e.target))) return;
        cerrarPanel();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') cerrarPanel();
    });

    // ------------------ RENDER DEL PANEL DE LA CAMPANITA ------------------
    function renderizarCentroAlertas(data) {
        const totalStock = Number(data.total || 0);
        const pagosHoy   = data.pagos_hoy || { total: 0, clientes: [] };
        const totalPagos = Number(pagosHoy.total || 0);
        const sumaTotal  = totalStock + totalPagos;

        if (badgeBell) {
            if (sumaTotal > 0) {
                badgeBell.textContent = sumaTotal > 99 ? '99+' : String(sumaTotal);
                badgeBell.classList.remove('hidden');
            } else {
                badgeBell.classList.add('hidden');
            }
        }

        if (contPagosEl) contPagosEl.textContent = String(totalPagos);
        if (contStockEl) contStockEl.textContent = String(totalStock);

        if (listaPagosEl) {
            const clientes = Array.isArray(pagosHoy.clientes) ? pagosHoy.clientes : [];
            if (clientes.length === 0) {
                listaPagosEl.innerHTML = '<div class="px-3 py-2 rounded-xl bg-emerald-50/70 border border-emerald-100 text-[11px] font-medium text-emerald-700 flex items-center gap-1.5"><i class="ph-bold ph-check-circle text-sm"></i><span>Sin pagos programados para hoy</span></div>';
            } else {
                const topClientes = clientes.slice(0, 4);
                listaPagosEl.innerHTML = topClientes.map((c) => {
                    const href = c.cliente_id > 0
                        ? (base + '/views/admin/creditos.php?cliente_id=' + encodeURIComponent(c.cliente_id))
                        : creditosHoyUrl;
                    const facTxt = c.facturas > 1 ? (c.facturas + ' facturas') : '1 factura';
                    return `<a href="${href}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-amber-50/60 hover:bg-amber-100/70 border border-amber-200/70 transition-colors">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-noir truncate">${escaparHtml(c.nombre)}</p>
                            <p class="text-[10px] text-amber-800/90 font-medium">Le toca pago hoy · ${facTxt}</p>
                        </div>
                        <span class="text-[11px] font-black text-amber-900 whitespace-nowrap shrink-0">${formatearCordobas(c.saldo_total)}</span>
                    </a>`;
                }).join('') + (clientes.length > 4
                    ? `<a href="${creditosHoyUrl}" class="block text-center text-[11px] font-bold text-amber-800 hover:underline pt-1">+ Ver ${clientes.length - 4} cliente(s) más</a>`
                    : '');
            }
        }

        if (listaStockEl) {
            const items = Array.isArray(data.items) ? data.items : [];
            if (items.length === 0) {
                listaStockEl.innerHTML = '<div class="px-3 py-2 rounded-xl bg-emerald-50/70 border border-emerald-100 text-[11px] font-medium text-emerald-700 flex items-center gap-1.5"><i class="ph-bold ph-check-circle text-sm"></i><span>Todo el inventario está al día</span></div>';
            } else {
                const topItems = items.slice(0, 4);
                listaStockEl.innerHTML = topItems.map((it) => {
                    const badgeCls = it.agotado
                        ? 'bg-red-100 text-red-700'
                        : 'bg-amber-100 text-amber-800';
                    const badgeTxt = it.agotado
                        ? 'Agotado'
                        : (it.stock_actual + ' disp.');
                    return `<button type="button" data-ir-stock="1" class="w-full text-left flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-rose-50/40 hover:bg-rose-100/60 border border-rose-100 transition-colors cursor-pointer">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-noir truncate">${escaparHtml(it.nombre)}</p>
                            <p class="text-[10px] text-zinc-500 font-medium">SKU: ${escaparHtml(it.sku)}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-black whitespace-nowrap shrink-0 ${badgeCls}">${badgeTxt}</span>
                    </button>`;
                }).join('') + (totalStock > 4
                    ? `<button type="button" data-ir-stock="1" class="w-full text-center text-[11px] font-bold text-rose-700 hover:underline pt-1 cursor-pointer">+ Ver ${totalStock - 4} producto(s) más en Inicio</button>`
                    : '');

                listaStockEl.querySelectorAll('[data-ir-stock="1"]').forEach((btn) => {
                    btn.addEventListener('click', irATablaStockBajo);
                });
            }
        }
    }

    // ------------------ COLA DE TOASTS (NUNCA SE ENCIMAN) ------------------
    function encolarToast(cfg) {
        colaToasts.push(cfg);
        procesarColaToasts();
    }

    function procesarColaToasts() {
        if (procesandoCola || colaToasts.length === 0) return;
        if (typeof Swal === 'undefined') {
            colaToasts = [];
            return;
        }
        if (Swal.isVisible()) {
            setTimeout(procesarColaToasts, 250);
            return;
        }

        procesandoCola = true;
        const cfg = colaToasts.shift();

        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: cfg.icon || 'warning',
            iconColor: cfg.iconColor || '#d97706',
            title: cfg.titulo,
            text: cfg.mensaje,
            showConfirmButton: false,
            showCloseButton: true,
            timer: 7500,
            timerProgressBar: true,
            customClass: {
                popup: 'rounded-2xl border border-rose-200/90 shadow-xl cursor-pointer select-none',
                title: 'text-xs sm:text-sm font-extrabold text-noir leading-snug',
                htmlContainer: 'text-[11px] font-medium text-zinc-600 mt-0.5'
            },
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
                toast.addEventListener('click', (e) => {
                    if (e.target && e.target.closest('.swal2-close')) return;
                    Swal.close();
                    if (typeof cfg.onClick === 'function') cfg.onClick();
                });
            }
        }).then(() => {
            procesandoCola = false;
            if (colaToasts.length > 0) {
                setTimeout(procesarColaToasts, 250);
            }
        });
    }

    // ------------------ CONTROL POR SESIÓN (TOAST) Y POR DÍA (PWA) ------------------
    function obtenerClavesSesion(key) {
        try {
            const raw = sessionStorage.getItem(key);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : null;
        } catch (e) {
            return null;
        }
    }

    function guardarClavesSesion(key, claves) {
        try { sessionStorage.setItem(key, JSON.stringify(claves || [])); } catch (e) {}
    }

    function debeNotificarSesion(key, clavesActuales) {
        const vistas = obtenerClavesSesion(key);
        if (vistas === null) return true;
        const setVistas = new Set(vistas);
        return clavesActuales.some((c) => !setVistas.has(c));
    }

    function yaNotificoPwaHoy(keyDia, fechaHoy) {
        return leerLocal(keyDia) === fechaHoy;
    }

    async function verificarAlertasSistema() {
        if (consultando) return;
        consultando = true;
        try {
            const res = await fetch(endpointAlertas, { credentials: 'same-origin', cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();
            if (!data || data.estado !== 'ok') return;

            ultimoPayload = data;
            renderizarCentroAlertas(data);

            const fechaHoy = data.fecha_hoy || new Date().toISOString().slice(0, 10);
            const pwaActiva = pwaOptInActivo();

            // 1) STOCK BAJO / AGOTADO
            const clavesStock = Array.isArray(data.claves) ? data.claves : [];
            if (data.total <= 0) {
                guardarClavesSesion(keyStockSesion, []);
            } else {
                if (debeNotificarSesion(keyStockSesion, clavesStock)) {
                    guardarClavesSesion(keyStockSesion, clavesStock);
                    const soloAgotados = data.agotados > 0 && data.bajos === 0;
                    encolarToast({
                        icon: soloAgotados ? 'error' : 'warning',
                        iconColor: soloAgotados ? '#e11d48' : '#d97706',
                        titulo: data.titulo,
                        mensaje: data.mensaje,
                        onClick: irATablaStockBajo
                    });
                } else {
                    guardarClavesSesion(keyStockSesion, clavesStock);
                }

                // Notificación móvil PWA (opcional, máximo 1 vez al día)
                if (pwaActiva && !yaNotificoPwaHoy(keyPwaDiaStock, fechaHoy)) {
                    const ok = await enviarNotificacionNativa(
                        data.titulo,
                        data.mensaje,
                        dashboardStockUrl,
                        'garagon-stock-bajo-' + fechaHoy
                    );
                    if (ok) guardarLocal(keyPwaDiaStock, fechaHoy);
                }
            }

            // 2) CLIENTES CON PAGO EL DÍA DE HOY
            const pagosHoy = data.pagos_hoy || { total: 0, claves: [] };
            const clavesPagos = Array.isArray(pagosHoy.claves) ? pagosHoy.claves : [];
            if (pagosHoy.total <= 0) {
                guardarClavesSesion(keyPagosSesion, []);
            } else {
                const primerCid = (pagosHoy.total === 1 && pagosHoy.primer_cliente && pagosHoy.primer_cliente.cliente_id > 0)
                    ? pagosHoy.primer_cliente.cliente_id
                    : 0;
                const destinoPagoUrl = primerCid > 0
                    ? (base + '/views/admin/creditos.php?cliente_id=' + encodeURIComponent(primerCid))
                    : creditosHoyUrl;

                if (debeNotificarSesion(keyPagosSesion, clavesPagos)) {
                    guardarClavesSesion(keyPagosSesion, clavesPagos);
                    encolarToast({
                        icon: 'info',
                        iconColor: '#b45309',
                        titulo: pagosHoy.titulo,
                        mensaje: pagosHoy.mensaje,
                        onClick: () => irAPagosHoy(primerCid)
                    });
                } else {
                    guardarClavesSesion(keyPagosSesion, clavesPagos);
                }

                // Notificación móvil PWA (opcional, máximo 1 vez al día)
                if (pwaActiva && !yaNotificoPwaHoy(keyPwaDiaPagos, fechaHoy)) {
                    const ok = await enviarNotificacionNativa(
                        pagosHoy.titulo,
                        pagosHoy.mensaje,
                        destinoPagoUrl,
                        'garagon-pagos-hoy-' + fechaHoy
                    );
                    if (ok) guardarLocal(keyPwaDiaPagos, fechaHoy);
                }
            }
        } catch (e) {
            // Silencioso para no afectar la operación diaria
        } finally {
            consultando = false;
        }
    }

    // Si el usuario llegó desde la notificación a dashboard.php#seccion-stock-bajo, resaltar la tabla
    if (window.location.hash === '#seccion-stock-bajo') {
        window.addEventListener('load', () => {
            setTimeout(() => {
                enfocarTablaStockBajo();
                if (history.replaceState) {
                    history.replaceState(null, '', window.location.pathname + window.location.search);
                }
            }, 350);
        });
    }

    actualizarEstadoTogglePWA();
    const tieneBienvenida = Boolean(document.body && document.body.dataset && document.body.dataset.success);
    if (tieneBienvenida) {
        // Dejar abrir "¡Bienvenido!" en DOMContentLoaded; la cola mostrará los avisos apenas se cierre
        setTimeout(verificarAlertasSistema, 150);
    } else {
        verificarAlertasSistema();
    }
    setInterval(verificarAlertasSistema, 60000);
})();
</script>
<?php endif; ?>

<?php if ($esSoloLecturaFooter): ?>
<script>
// Protector visual de Modo Portafolio (Solo Lectura): muestra aviso elegante al intentar crear, editar o eliminar
(function () {
    const MSG_DEMO = 'Esta cuenta de portafolio es únicamente para visualización. Puedes explorar todos los módulos y reportes, pero crear, editar o eliminar datos está deshabilitado.';
    const ACCIONES_POST_LECTURA = new Set(['buscar', 'listar', 'obtener', 'consultar', 'verificar_auto']);
    const VERBOS_MUTACION_GET = [
        'cambiar_estado', 'eliminar', 'borrar', 'anular', 'guardar', 'editar',
        'crear', 'dar_baja', 'toggle', 'registrar', 'marcar', 'limpiar',
        'optimizar', 'descargar'
    ];

    function mostrarAvisoDemo() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'info',
                iconColor: '#d97706',
                title: 'Modo Demo (Solo Lectura)',
                text: MSG_DEMO,
                confirmButtonText: 'Entendido',
                confirmButtonColor: '#e11d48',
                customClass: {
                    popup: 'rounded-3xl border border-amber-200 shadow-2xl',
                    title: 'font-serif text-lg font-bold text-noir'
                }
            });
        } else {
            alert('Modo Demo (Solo Lectura): ' + MSG_DEMO);
        }
    }

    function extraerAccionDeBody(body) {
        try {
            if (!body) return '';
            if (body instanceof FormData) return String(body.get('accion') || '').trim().toLowerCase();
            if (body instanceof URLSearchParams) return String(body.get('accion') || '').trim().toLowerCase();
            if (typeof body === 'string') {
                if (body.trim().startsWith('{')) {
                    const obj = JSON.parse(body);
                    return String(obj.accion || '').trim().toLowerCase();
                }
                const sp = new URLSearchParams(body);
                return String(sp.get('accion') || '').trim().toLowerCase();
            }
        } catch (e) {}
        return '';
    }

    function esPeticionBloqueada(url, method, body) {
        const u = String(url || '');
        if (!u.includes('controllers/')) return false;
        if (u.includes('login_validar.php') || u.includes('logout.php')) return false;

        const m = String(method || 'GET').toUpperCase();
        let accionUrl = '';
        try {
            const parsed = new URL(u, window.location.href);
            accionUrl = String(parsed.searchParams.get('accion') || '').trim().toLowerCase();
        } catch (e) {}

        if (m !== 'GET' && m !== 'HEAD') {
            const accionBody = extraerAccionDeBody(body) || accionUrl;
            return !ACCIONES_POST_LECTURA.has(accionBody);
        }

        if (accionUrl) {
            return VERBOS_MUTACION_GET.some((v) => accionUrl.includes(v));
        }
        return false;
    }

    // 1) Interceptar envíos de formularios POST
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        const method = String(form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET') return;

        const action = String(form.getAttribute('action') || '');
        if (action.includes('logout.php') || action.includes('login_validar.php')) return;

        const fd = new FormData(form);
        const accion = String(fd.get('accion') || '').trim().toLowerCase();
        if (ACCIONES_POST_LECTURA.has(accion)) return;

        e.preventDefault();
        e.stopImmediatePropagation();
        mostrarAvisoDemo();
    }, true);

    // 2) Interceptar llamadas fetch() de escritura
    if (typeof window.fetch === 'function') {
        const fetchOriginal = window.fetch.bind(window);
        window.fetch = function (input, init) {
            const url = (typeof input === 'string') ? input : (input && input.url ? input.url : '');
            const method = (init && init.method) ? init.method : (input && input.method ? input.method : 'GET');
            const body = init ? init.body : null;

            if (esPeticionBloqueada(url, method, body)) {
                mostrarAvisoDemo();
                const payload = JSON.stringify({
                    status: 'error',
                    estado: 'error',
                    success: false,
                    demo: true,
                    message: MSG_DEMO,
                    mensaje: MSG_DEMO
                });
                return Promise.resolve(new Response(payload, {
                    status: 403,
                    headers: { 'Content-Type': 'application/json; charset=utf-8' }
                }));
            }
            return fetchOriginal(input, init);
        };
    }

    // 3) Interceptar XMLHttpRequest de escritura
    if (typeof window.XMLHttpRequest === 'function') {
        const origOpen = XMLHttpRequest.prototype.open;
        const origSend = XMLHttpRequest.prototype.send;
        XMLHttpRequest.prototype.open = function (method, url) {
            this.__demoMethod = method;
            this.__demoUrl = url;
            return origOpen.apply(this, arguments);
        };
        XMLHttpRequest.prototype.send = function (body) {
            if (esPeticionBloqueada(this.__demoUrl, this.__demoMethod, body)) {
                mostrarAvisoDemo();
                return;
            }
            return origSend.apply(this, arguments);
        };
    }
})();
</script>
<?php endif; ?>

</body>
</html>
