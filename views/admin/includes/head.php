<!DOCTYPE html>

<html class="light" lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,400;0,500;0,600;1,400&amp;family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "on-tertiary-fixed-variant": "#4f4538",
                        "primary-fixed-dim": "#ecbaba",
                        "on-primary-fixed-variant": "#613d3e",
                        "error-container": "#ffdad6",
                        "secondary": "#446272",
                        "error": "#ba1a1a",
                        "primary-container": "#f4c2c2",
                        "surface-bright": "#f9f9f9",
                        "on-error-container": "#93000a",
                        "outline-variant": "#d4c2c2",
                        "surface-container": "#eeeeee",
                        "primary": "#7b5455",
                        "on-surface": "#1a1c1c",
                        "on-secondary-fixed": "#001f2b",
                        "surface-variant": "#e2e2e2",
                        "inverse-primary": "#ecbaba",
                        "background": "#f9f9f9",
                        "surface-container-high": "#e8e8e8",
                        "surface-container-low": "#f3f3f4",
                        "on-secondary-fixed-variant": "#2c4b59",
                        "secondary-container": "#c7e7fa",
                        "on-background": "#1a1c1c",
                        "secondary-fixed-dim": "#abcbdd",
                        "outline": "#827473",
                        "secondary-fixed": "#c7e7fa",
                        "on-tertiary-container": "#605647",
                        "tertiary": "#675d4e",
                        "inverse-surface": "#2f3131",
                        "on-surface-variant": "#504444",
                        "on-primary-container": "#734e4e",
                        "tertiary-container": "#daccba",
                        "surface": "#f9f9f9",
                        "on-primary-fixed": "#2f1314",
                        "primary-fixed": "#ffdad9",
                        "on-error": "#ffffff",
                        "tertiary-fixed-dim": "#d2c4b2",
                        "inverse-on-surface": "#f0f1f1",
                        "on-tertiary-fixed": "#221a0f",
                        "surface-tint": "#7b5455",
                        "on-tertiary": "#ffffff",
                        "on-primary": "#ffffff",
                        "surface-container-highest": "#e2e2e2",
                        "on-secondary": "#ffffff",
                        "surface-container-lowest": "#ffffff",
                        "on-secondary-container": "#4a6878",
                        "surface-dim": "#dadada",
                        "tertiary-fixed": "#efe0cd"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "section-padding": "64px",
                        "margin-mobile": "20px",
                        "unit": "4px",
                        "stack-md": "24px",
                        "stack-sm": "8px",
                        "stack-lg": "48px",
                        "gutter": "16px"
                    },
                    "fontFamily": {
                        "label-caps": ["Plus Jakarta Sans"],
                        "title-sm": ["Noto Serif"],
                        "headline-md": ["Noto Serif"],
                        "body-md": ["Plus Jakarta Sans"],
                        "display-lg": ["Noto Serif"],
                        "button": ["Plus Jakarta Sans"],
                        "body-lg": ["Plus Jakarta Sans"]
                    },
                    "fontSize": {
                        "label-caps": ["12px", {
                            "lineHeight": "1",
                            "letterSpacing": "0.1em",
                            "fontWeight": "700"
                        }],
                        "title-sm": ["20px", {
                            "lineHeight": "1.4",
                            "fontWeight": "500"
                        }],
                        "headline-md": ["28px", {
                            "lineHeight": "1.3",
                            "fontWeight": "500"
                        }],
                        "body-md": ["16px", {
                            "lineHeight": "1.6",
                            "fontWeight": "400"
                        }],
                        "display-lg": ["40px", {
                            "lineHeight": "1.2",
                            "letterSpacing": "-0.02em",
                            "fontWeight": "600"
                        }],
                        "button": ["14px", {
                            "lineHeight": "1",
                            "letterSpacing": "0.02em",
                            "fontWeight": "600"
                        }],
                        "body-lg": ["18px", {
                            "lineHeight": "1.6",
                            "fontWeight": "400"
                        }]
                    }
                },
            },
        }
    </script>

    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(12px);
        }

        .bento-grid {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 24px;
        }
    </style>
    
    <style>
        body {
            min-height: max(884px, 100dvh);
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

    class="bg-background text-on-background min-h-screen font-body-md">