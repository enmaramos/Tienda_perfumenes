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
// Motor silencioso de respaldo automático diario (funciona en XAMPP local y en hosting web sin cron del servidor)
(function () {
    const endpoint = (window.APP_BASE || '') + '/controllers/respaldos.php?accion=verificar_auto';
    let enCurso = false;

    async function revisarRespaldoAuto() {
        if (enCurso) return;
        enCurso = true;
        try {
            const res = await fetch(endpoint, { credentials: 'same-origin', cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();
            if (data && data.estado === 'ok' && data.ejecutado) {
                if (typeof Swal !== 'undefined') {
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
                if (window.location.pathname.indexOf('respaldos.php') !== -1) {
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

</body>
</html>