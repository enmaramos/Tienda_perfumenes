/**
 * PWA Manager – SIGOP Perfumería Garagon
 * Instalación nativa directa sin popups molestos.
 */
(function () {
    const base = typeof window.PWA_BASE_PATH === 'string'
        ? window.PWA_BASE_PATH.replace(/\/+$/, '')
        : '';

    function obtenerPrompt() {
        return window.__pwaDeferredPrompt || null;
    }

    function estaInstaladaPWA() {
        return (
            window.matchMedia('(display-mode: standalone)').matches ||
            window.navigator.standalone === true
        );
    }

    function mostrarNotaInline(texto, esExito = false) {
        const nota = document.getElementById('pwa-inline-msg');
        if (!nota) return;
        if (!texto) {
            nota.textContent = '';
            nota.classList.add('hidden');
            return;
        }
        nota.textContent = texto;
        nota.className = esExito
            ? 'text-[11px] font-semibold text-emerald-700 text-center mt-1.5'
            : 'text-[11px] font-medium text-rose-700/80 text-center mt-1.5';
        nota.classList.remove('hidden');
    }

    function actualizarBotonesPWA(instaladaManual = false) {
        const botones = document.querySelectorAll('[data-pwa-install-btn]');
        const instalada = instaladaManual || estaInstaladaPWA();
        const listo = Boolean(obtenerPrompt());

        botones.forEach((btn) => {
            if (instalada) {
                if (btn.getAttribute('data-pwa-only-prompt') === '1') {
                    btn.classList.add('hidden');
                } else {
                    btn.disabled = true;
                    btn.classList.add('opacity-70', 'cursor-default');
                    btn.innerHTML = '<i class="ph-bold ph-check-circle text-base text-emerald-600"></i><span>App Instalada</span>';
                }
                return;
            }

            const soloPrompt = btn.getAttribute('data-pwa-only-prompt') === '1';
            if (soloPrompt) {
                btn.classList.toggle('hidden', !listo);
            } else {
                btn.classList.remove('hidden');
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.classList.toggle('animate-bounce', listo);
                }
            }
        });

        if (listo) {
            mostrarNotaInline('');
        }
    }

    window.__onPwaPromptReady = () => actualizarBotonesPWA(false);

    // Registro de respaldo del SW si no se registró en <head>
    if ('serviceWorker' in navigator && !window.__pwaSwRegistered) {
        window.__pwaSwRegistered = true;
        const swPath = document.querySelector('link[rel="manifest"]')?.getAttribute('data-sw')
            || ((base ? base : '') + '/sw.js');
        navigator.serviceWorker
            .register(swPath, { scope: (base ? base : '') + '/' })
            .catch((err) => console.warn('[Garagon PWA] SW error:', err));
    }

    if (!window.__pwaPromptListenerBound) {
        window.__pwaPromptListenerBound = true;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            window.__pwaDeferredPrompt = e;
            actualizarBotonesPWA(false);
        });
    }

    window.addEventListener('appinstalled', () => {
        window.__pwaDeferredPrompt = null;
        actualizarBotonesPWA(true);
        mostrarNotaInline('¡App descargada e instalada correctamente!', true);
    });

    // Acción directa al pulsar "Descargar App" (sin alertas/modales invasivos)
    window.instalarAppPWA = async function () {
        if (estaInstaladaPWA()) {
            actualizarBotonesPWA(true);
            mostrarNotaInline('La app ya está instalada en este dispositivo.', true);
            return;
        }

        if (!obtenerPrompt()) {
            await new Promise((r) => setTimeout(r, 400));
        }

        const promptEvent = obtenerPrompt();
        if (promptEvent) {
            try {
                window.__pwaDeferredPrompt = null;
                await promptEvent.prompt();
                const choice = await promptEvent.userChoice;
                if (choice && choice.outcome === 'accepted') {
                    actualizarBotonesPWA(true);
                    mostrarNotaInline('Descargando e instalando app...', true);
                } else {
                    actualizarBotonesPWA(false);
                }
            } catch (err) {
                console.warn('[Garagon PWA] Error al instalar:', err);
            }
            return;
        }

        // Sin alerta modal: solo una línea discreta debajo del botón
        mostrarNotaInline('Ábrelo en Google Chrome o Edge (ventana normal) para instalar con un toque.');
    };

    document.addEventListener('DOMContentLoaded', () => actualizarBotonesPWA(false));
    actualizarBotonesPWA(false);
})();
