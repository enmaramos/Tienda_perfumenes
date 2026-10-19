<!DOCTYPE html>
<html lang="es" class="light">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>SIGOP – Perfumería Garagon</title>

    <!-- Favicon (Icono de la pestaña) -->
    <link rel="icon" type="image/png" href="../../assets/img/logo_sin _fondo.png" />

    <!-- Google Fonts: Inter, Playfair Display & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Material Icons & Phosphor Icons (Lujo & Compatibilidad) -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <script src="https://unpkg.com/@phosphor-icons/web"></script>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Tailwind CSS CDN con Plugins -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>

    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'Plus Jakarta Sans', 'sans-serif'],
                        serif: ['Playfair Display', 'serif'],
                    },
                    colors: {
                        rosebase: {
                            50: '#fff1f2',
                            100: '#ffe4e6',
                            200: '#fecdd3',
                            300: '#fda4af',
                            400: '#fb7185',
                            500: '#f43f5e',
                            600: '#e11d48',
                            700: '#be123c',
                            800: '#9f1239',
                            900: '#4c0519',
                            950: '#2b020c',
                        },
                        noir: {
                            DEFAULT: '#181114',
                            surface: '#22181c',
                            muted: '#524349',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        /* Estilos de Iconos Material */
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        /* Scrollbar Personalizado Elegante */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: #fce7f3;
        }

        ::-webkit-scrollbar-thumb {
            background: #f472b6;
            border-radius: 9999px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #db2777;
        }

        /* Tarjetas con Efecto Cristal (Glassmorphism / Frosted) */
        .frosted-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(253, 164, 175, 0.45);
        }

        .frosted-sidebar {
            background: rgba(255, 241, 242, 0.96);
            backdrop-filter: blur(16px);
            border-right: 1px solid #fecdd3;
        }
    </style>
</head>

<body
    data-success="<?php
                    if (isset($_SESSION['success'])) {
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                    }
                    ?>"
    class="bg-gradient-to-br from-rose-50 via-pink-50 to-rose-100 text-noir min-h-screen flex flex-col font-sans antialiased selection:bg-rosebase-300 selection:text-rosebase-900">