/**
 * PWA Manager – SIGOP Perfumería Garagon
 * Instalación nativa directa en Android/PC y guía discreta inline para iPhone/iPad (iOS).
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

    function esDispositivoIOS() {
        const ua = navigator.userAgent || '';
        return /iPad|iPhone|iPod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    }

    function esSafariIOS() {
        const ua = navigator.userAgent || '';
        return esDispositivoIOS() && /Safari/i.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS|DuckDuckGo|FBAN|FBAV|Instagram|WhatsApp/i.test(ua);
    }

    function mostrarNotaInline(htmlTexto, esExito = false) {
        const nota = document.getElementById('pwa-inline-msg');
        if (!nota) return;
        if (!htmlTexto) {
            nota.innerHTML = '';
            nota.classList.add('hidden');
            return;
        }
        nota.innerHTML = htmlTexto;
        nota.className = esExito
            ? 'text-[11px] font-semibold text-emerald-700 text-center mt-2 leading-relaxed'
            : 'text-[11px] font-medium text-rose-800 bg-rose-50/90 border border-rose-200 rounded-xl px-3 py-2 text-center mt-2 leading-relaxed';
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

    // Acción al pulsar "Descargar App"
    window.instalarAppPWA = async function () {
        if (estaInstaladaPWA()) {
            actualizarBotonesPWA(true);
            mostrarNotaInline('La app ya está instalada en este dispositivo.', true);
            return;
        }

        // En iPhone / iPad (iOS), Apple exige agregar desde el botón Compartir de Safari
        if (esDispositivoIOS()) {
            if (esSafariIOS()) {
                mostrarNotaInline(
                    'En <b>iPhone / iPad</b>: toca el botón <b>Compartir</b> (<i class="ph-bold ph-export inline align-middle"></i>) en la barra inferior de Safari y elige <b>«Agregar a inicio»</b>.'
                );
            } else {
                mostrarNotaInline(
                    'En <b>iPhone / iPad</b>: abre este enlace en <b>Safari</b>, toca <b>Compartir</b> (<i class="ph-bold ph-export inline align-middle"></i>) abajo y elige <b>«Agregar a inicio»</b>.'
                );
            }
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

        mostrarNotaInline('Ábrelo en Google Chrome o Edge (ventana normal) para instalar con un toque.');
    };

    document.addEventListener('DOMContentLoaded', () => actualizarBotonesPWA(false));
    actualizarBotonesPWA(false);
})();
