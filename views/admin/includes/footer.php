<?php
// Variables de contexto para avisos inteligentes en el panel administrativo
$emailFooterActual = $_SESSION['email'] ?? ($_SESSION['email_usuario'] ?? '');
$esSuperAdminFooter = (isset($es_super_admin) && $es_super_admin)
    || (function_exists('esSuperAdmin') && esSuperAdmin(isset($conn) ? $conn : null))
    || (strtolower(trim((string)$emailFooterActual)) === 'mcdavo1309@gmail.com');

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

// Alerta inteligente de Stock Bajo (1 producto específico vs varios + clic directo a la tabla en Inicio)
(function () {
    const base = (window.APP_BASE || '').replace(/\/+$/, '');
    const endpointStock = base + '/controllers/alertas_stock.php';
    const dashboardStockUrl = base + '/views/admin/dashboard.php#seccion-stock-bajo';
    const storageKey = 'garagon_stock_alerta_v1_' + <?= json_encode($alertaUsuarioId . '_' . $alertaSesionToken); ?>;
    let consultando = false;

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
        const enDashboard = window.location.pathname.indexOf('dashboard.php') !== -1;
        if (enDashboard && enfocarTablaStockBajo()) {
            return;
        }
        window.location.href = dashboardStockUrl;
    }

    function obtenerClavesVistas() {
        try {
            const raw = sessionStorage.getItem(storageKey);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : null;
        } catch (e) {
            return null;
        }
    }

    function guardarClavesVistas(claves) {
        try {
            sessionStorage.setItem(storageKey, JSON.stringify(claves || []));
        } catch (e) {
            // Ignorar si sessionStorage no está disponible
        }
    }

    function mostrarToastStock(data) {
        if (typeof Swal === 'undefined') return;

        // Esperar si hay otro modal o toast visible (ej. ¡Bienvenido! o respaldo automático)
        if (Swal.isVisible()) {
            setTimeout(() => mostrarToastStock(data), 900);
            return;
        }

        const esSoloAgotados = data.agotados > 0 && data.bajos === 0;

        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: esSoloAgotados ? 'error' : 'warning',
            iconColor: esSoloAgotados ? '#e11d48' : '#d97706',
            title: data.titulo,
            text: data.mensaje,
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
                    irATablaStockBajo();
                });
            }
        });
    }

    async function verificarStockBajo() {
        if (consultando) return;
        consultando = true;
        try {
            const res = await fetch(endpointStock, { credentials: 'same-origin', cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();
            if (!data || data.estado !== 'ok') return;

            const clavesActuales = Array.isArray(data.claves) ? data.claves : [];
            if (data.total <= 0) {
                guardarClavesVistas([]);
                return;
            }

            const clavesVistas = obtenerClavesVistas();
            let debeNotificar = false;

            if (clavesVistas === null) {
                // Primer ingreso en esta sesión
                debeNotificar = true;
            } else {
                // Solo volver a avisar si entró un producto/variante NUEVO a stock bajo o agotado
                const setVistas = new Set(clavesVistas);
                debeNotificar = clavesActuales.some((clave) => !setVistas.has(clave));
            }

            if (debeNotificar) {
                guardarClavesVistas(clavesActuales);
                mostrarToastStock(data);
            } else if (clavesActuales.length !== clavesVistas.length) {
                // Si se surtieron productos, actualizar la referencia silenciosamente
                guardarClavesVistas(clavesActuales);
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

    // Esperar un poco más si acaba de iniciar sesión y se mostrará el modal "¡Bienvenido!"
    const tieneBienvenida = Boolean(document.body && document.body.dataset && document.body.dataset.success);
    setTimeout(verificarStockBajo, tieneBienvenida ? 3000 : 1200);
    setInterval(verificarStockBajo, 60000);
})();
</script>

</body>
</html>
