<?php
session_start();

// SI YA INICIÓ SESIÓN
if (isset($_SESSION['id_usuario'])) {
    header("Location: dashboard.php");
    exit();
}

// EVITAR CACHE DEL NAVEGADOR
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

$bloqueado = "false";

if (isset($_SESSION['bloqueado'])) {
    $bloqueado = "true";
    unset($_SESSION['bloqueado']);
}
?>
<!DOCTYPE html>
<html class="light" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Perfumería Garagon - Panel Administrativo</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:wght@500;600;700&amp;family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "primary": "#7b5455",
                        "on-primary-container": "#734e4e",
                        "surface-container": "#fff0f0",
                        "error-container": "#ffdad6",
                        "on-tertiary": "#ffffff",
                        "on-error-container": "#93000a",
                        "secondary-container": "#c7e7fa",
                        "outline-variant": "#e6cbd0",
                        "primary-container": "#fce4e4",
                        "on-surface": "#2d2324",
                        "outline": "#9c8283",
                        "surface": "#fffbfa",
                        "error": "#ba1a1a"
                    },
                    "fontFamily": {
                        "headline-md": ["Noto Serif"],
                        "body-md": ["Plus Jakarta Sans"],
                        "display-lg": ["Noto Serif"],
                        "title-sm": ["Noto Serif"],
                        "button": ["Plus Jakarta Sans"]
                    }
                },
            },
        }
    </script>

    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        .bg-login-gradient {
            background: linear-gradient(135deg, #fff5f5 0%, #fce4e4 50%, #f4d0d2 100%);
        }

        .bg-login-pattern {
            background-image: radial-gradient(rgba(123, 84, 85, 0.1) 1px, transparent 1px);
            background-size: 24px 24px;
        }

        /* Bloquear el scroll por completo para que encaje exacto en la vista */
        html,
        body {
            height: 100vh;
            overflow: hidden;
        }

        .perfume-glass-card {
            background: rgba(255, 255, 255, 0.94);
            border: 5px solid rgba(123, 84, 85, 0.25);
            box-shadow:
                0 0 0 8px rgba(255, 255, 255, 0.4),
                0 30px 60px rgba(123, 84, 85, 0.25),
                inset 0 0 35px rgba(255, 255, 255, 0.9);
            border-radius: 2.2rem;
        }
    </style>
</head>

<body
    data-error="<?php if (isset($_SESSION['error'])) {
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                } ?>"
    data-success="<?php if (isset($_SESSION['success'])) {
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                    } ?>"
    data-bloqueado="<?= $bloqueado ?>"
    class="bg-login-gradient font-body-md text-on-surface selection:bg-primary-container">

    <main class="relative h-screen flex flex-col items-center justify-center py-4 px-4 overflow-hidden">
        <div class="absolute inset-0 bg-login-pattern -z-20"></div>
        <div class="absolute -top-32 -right-32 w-[450px] h-[450px] bg-rose-300/30 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-32 -left-32 w-[450px] h-[450px] bg-amber-100/40 rounded-full blur-3xl pointer-events-none"></div>

        <!-- DISEÑO EN DOS COLUMNAS -->
        <div class="w-full max-w-6xl grid grid-cols-1 md:grid-cols-2 gap-6 items-center">

            <!-- COLUMNA IZQUIERDA: Detalle de la Perfumería (Oculto en móvil) -->
            <div class="hidden md:block space-y-6 text-left px-4">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-primary-container/60 border border-primary/20 text-primary text-xs font-semibold tracking-wider uppercase">
                    <span class="material-symbols-outlined text-sm">auto_awesome</span>
                    <span>Colección de Lujo Exclusiva</span>
                </div>
                <h1 class="font-headline-md text-4xl sm:text-5xl text-primary font-bold leading-tight">
                    El Arte de la <br><span class="italic font-normal">Alta Perfumería</span>
                </h1>
                <p class="text-outline text-sm sm:text-base leading-relaxed max-w-md">
                    Bienvenido al núcleo de Perfumería Garagon. Controla inventarios, compras y operaciones con una interfaz diseñada para evocar la máxima elegancia y distinción.
                </p>
                <div class="flex items-center gap-6 pt-4 text-xs font-semibold text-primary/80">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">verified</span>
                        <span>Autenticidad</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">local_mall</span>
                        <span>Control Total</span>
                    </div>
                </div>
            </div>

            <!-- COLUMNA DERECHA: Formulario con la botella de perfume por debajo -->
            <div class="w-full max-w-sm mx-auto relative flex flex-col items-center py-6 mt-4">

                <!-- IMAGEN DE LA BOTELLA DE PERFUME DE FONDO -->
                <div class="absolute inset-0 -z-10 flex items-center justify-center pointer-events-none -top-2">
                    <img src="../../assets/img/Empty_glass_perfume_bottle_2K_20260910174139-removebg-preview.png" alt="Frasco de Perfume" class="w-[380px] sm:w-[420px] h-auto object-contain drop-shadow-2xl opacity-90">
                </div>

                <!-- TAPA / ATOMIZADOR SUPERIOR CON ORIFICIO (Bajado proporcionalmente) -->
                <div class="absolute -top-6 z-20 flex flex-col items-center">
                    <div class="w-22 h-8 bg-gradient-to-r from-amber-200 via-rose-200 to-amber-300 rounded-t-xl shadow-[0_6px_15px_rgba(123,84,85,0.25)] border-2 border-amber-300/80 flex flex-col items-center justify-between py-1 relative">
                        <div class="w-2 h-2 bg-amber-900/60 rounded-full shadow-inner mb-0.5"></div>
                        <div class="w-7 h-0.5 bg-amber-600/40 rounded-full"></div>
                    </div>
                    <div class="w-11 h-5 bg-gradient-to-r from-amber-300 via-rose-300 to-amber-400 border-x-2 border-amber-500/40 shadow-inner"></div>
                </div>

                <!-- CONTENEDOR PRINCIPAL DEL FORMULARIO -->
                <div class="w-full perfume-glass-card pt-10 pb-8 px-6 sm:px-8 relative overflow-hidden transition-all duration-300">

                    <div class="text-center mb-6 mt-1">
                        <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-primary-container text-primary mb-2 shadow-inner border border-rose-200 overflow-hidden">
                            <img src="../../assets/img/image.png_2K_20260910171504.jpeg" alt="Logo" class="w-full h-full object-cover">
                        </div>
                        <h2 class="font-display-lg text-2xl text-primary font-bold mb-0.5">Acceso</h2>
                        <p class="font-body-md text-xs text-outline">Inicia sesión en tu panel</p>
                    </div>

                    <form action="../../controllers/login_validar.php" method="POST" class="space-y-4">
                        <!-- Email Input -->
                        <div class="space-y-1">
                            <label class="text-[11px] font-bold text-on-surface uppercase tracking-wider block ml-1" for="email">Correo Electrónico</label>
                            <div class="relative group">
                                <input class="w-full h-11 px-4 pl-10 rounded-xl border border-rose-200/80 bg-rose-50/30 transition-all duration-300 focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary focus:bg-white placeholder:text-outline/40 font-body-md text-xs shadow-xs" id="email" name="email" placeholder="ejemplo@garagon.com" required="" type="email" />
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline/50 group-focus-within:text-primary transition-colors text-[18px]">mail</span>
                            </div>
                        </div>

                        <!-- Password Input -->
                        <div class="space-y-1">
                            <div class="flex justify-between items-center ml-1">
                                <label class="text-[11px] font-bold text-on-surface uppercase tracking-wider block" for="password">Contraseña</label>
                                <a class="text-[10px] font-semibold text-primary hover:underline" href="#">¿Olvidé mi contraseña?</a>
                            </div>
                            <div class="relative group">
                                <input class="w-full h-11 px-4 pl-10 pr-10 rounded-xl border border-rose-200/80 bg-rose-50/30 transition-all duration-300 focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary focus:bg-white placeholder:text-outline/40 font-body-md text-xs shadow-xs" id="password" name="password" placeholder="••••••••" required="" type="password" />
                                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline/50 group-focus-within:text-primary transition-colors text-[18px]">lock</span>
                                <span id="togglePassword" class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-outline/50 group-hover:text-primary transition-colors cursor-pointer text-[18px]">
                                    visibility
                                </span>
                            </div>
                        </div>

                        <!-- Botón de Acceso -->
                        <button class="w-full h-12 mt-4 bg-gradient-to-r from-[#7b5455] via-[#8c6061] to-[#7b5455] text-white font-button text-xs font-bold tracking-wider rounded-xl shadow-[0_8px_20px_rgba(123,84,85,0.3)] hover:from-[#6b4849] hover:to-[#7b5455] transition-all duration-300 transform hover:-translate-y-0.5 active:translate-y-0 flex items-center justify-center gap-2.5 group" type="submit">
                            <span>Acceder al Sistema</span>
                            <span class="material-symbols-outlined text-[16px] transition-transform duration-300 group-hover:translate-x-1">arrow_forward</span>
                        </button>
                    </form>

                    <div class="mt-6 pt-4 border-t border-rose-100 flex items-center justify-center gap-1.5">
                        <span class="material-symbols-outlined text-primary text-xs">verified</span>
                        <p class="text-[10px] text-outline tracking-wider uppercase font-semibold">Perfumería Garagon &bull; Alta Seguridad</p>
                    </div>
                </div>
            </div>

        </div>

        <!-- Copyright centrado con estilo elegante -->
        <div class="text-center text-xs text-outline font-medium tracking-wide pb-2 mt-4">
            <p>© 2026 Perfumería Garagon. Todos los derechos reservados.</p>
        </div>
    </main>

    <script>
        const passwordInput = document.getElementById('password');
        const togglePassword = document.getElementById('togglePassword');

        togglePassword.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            togglePassword.textContent = isPassword ? 'visibility_off' : 'visibility';
        });
    </script>

    <script src="../../assets/js/login.js?123454"></script>
</body>

</html>