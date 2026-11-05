/**
 * confi_web.js - Panel de Configuración Web (Maison Rose)
 * Gestiona Identidad, Nombre de Tienda, Logo, Estilos/Colores Integrales, Fuentes, Escala de Tamaño y Visibilidad Web.
 */

document.addEventListener("DOMContentLoaded", function () {
    initIdentidad();
    initEstilos();
    initLogoPreview();
    actualizarEstiloEnVivo();
});

/* ==========================================================================
   1. CONTROL DE PESTAÑAS (MAISON ROSE)
   ========================================================================== */
function mostrarTabConfi(tabNombre) {
    const tabs = document.querySelectorAll(".tab-contenido");
    tabs.forEach(t => t.classList.add("hidden"));

    const targetTab = document.getElementById(`tab-${tabNombre}`);
    if (targetTab) targetTab.classList.remove("hidden");

    // Actualizar estilos de los botones
    const botones = document.querySelectorAll("#tabs-config-web .tab-btn");
    botones.forEach(b => {
        b.classList.remove("bg-rose-600", "text-white", "shadow-sm", "shadow-rose-600/30");
        b.classList.add("bg-white", "text-zinc-600", "hover:bg-rose-50", "border", "border-rose-200");
    });

    const botonActivo = window.event ? window.event.currentTarget : null;
    if (botonActivo) {
        botonActivo.classList.remove("bg-white", "text-zinc-600", "hover:bg-rose-50", "border", "border-rose-200");
        botonActivo.classList.add("bg-rose-600", "text-white", "shadow-sm", "shadow-rose-600/30");
    }
}

/* ==========================================================================
   2. PREVIEW DE LOGO Y NOMBRE DE ARCHIVO
   ========================================================================== */
function initLogoPreview() {
    const inputLogo = document.getElementById("input-logo");
    const previewImg = document.getElementById("preview-logo-img");
    const labelNombre = document.getElementById("nombre-archivo-logo");

    inputLogo?.addEventListener("change", function (e) {
        const file = e.target.files[0];
        if (!file) return;

        if (labelNombre) labelNombre.textContent = file.name;

        const reader = new FileReader();
        reader.onload = function (ev) {
            if (previewImg) previewImg.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    });
}

/* ==========================================================================
   3. GUARDAR IDENTIDAD (NOMBRE DE TIENDA, ESLOGAN Y LOGO)
   ========================================================================== */
function initIdentidad() {
    const btnGuardar = document.getElementById("btn-guardar-identidad");
    const form = document.getElementById("form-identidad");

    btnGuardar?.addEventListener("click", function () {
        const nombreTienda = document.getElementById("nombre_tienda")?.value.trim();

        if (!nombreTienda) {
            Swal.fire({
                icon: "warning",
                title: "Campo requerido",
                text: "Por favor ingresa el nombre de la tienda web.",
                confirmButtonColor: "#e11d48",
                customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
            });
            return;
        }

        const formData = new FormData(form);

        btnGuardar.disabled = true;
        btnGuardar.classList.add("opacity-50", "cursor-not-allowed");

        fetch("../../controllers/crud_confi_web.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btnGuardar.disabled = false;
            btnGuardar.classList.remove("opacity-50", "cursor-not-allowed");

            if (data.success) {
                Swal.fire({
                    icon: "success",
                    title: "¡Identidad Actualizada!",
                    text: data.mensaje || "El nombre y logotipo de la tienda fueron guardados con éxito.",
                    confirmButtonColor: "#e11d48",
                    customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire({
                    icon: "error",
                    title: "Error al guardar",
                    text: data.mensaje || "No se pudo actualizar la identidad.",
                    confirmButtonColor: "#e11d48"
                });
            }
        })
        .catch(err => {
            btnGuardar.disabled = false;
            btnGuardar.classList.remove("opacity-50", "cursor-not-allowed");
            console.error(err);
            Swal.fire({
                icon: "error",
                title: "Error de conexión",
                text: "No se pudo comunicar con el servidor.",
                confirmButtonColor: "#e11d48"
            });
        });
    });
}

/* ==========================================================================
   4. ESTILOS, COLORES INTEGRALES, FUENTES Y TAMAÑO NUMÉRICO CON SIMULADOR EN VIVO
   ========================================================================== */
function initEstilos() {
    const btnGuardarEstilos = document.getElementById("btn-guardar-estilos");
    const formEstilos = document.getElementById("form-estilos");

    // Guardar estilos
    btnGuardarEstilos?.addEventListener("click", function () {
        const formData = new FormData(formEstilos);

        btnGuardarEstilos.disabled = true;
        btnGuardarEstilos.classList.add("opacity-50", "cursor-not-allowed");

        fetch("../../controllers/crud_confi_web.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btnGuardarEstilos.disabled = false;
            btnGuardarEstilos.classList.remove("opacity-50", "cursor-not-allowed");

            if (data.success) {
                Swal.fire({
                    icon: "success",
                    title: "¡Diseño Visual Guardado!",
                    text: data.mensaje || "La apariencia integral de la tienda web fue actualizada con éxito.",
                    confirmButtonColor: "#e11d48",
                    customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire({
                    icon: "error",
                    title: "Error al guardar",
                    text: data.mensaje || "No se pudieron actualizar los estilos.",
                    confirmButtonColor: "#e11d48"
                });
            }
        })
        .catch(err => {
            btnGuardarEstilos.disabled = false;
            btnGuardarEstilos.classList.remove("opacity-50", "cursor-not-allowed");
            console.error(err);
            Swal.fire({
                icon: "error",
                title: "Error de conexión",
                text: "No se pudo comunicar con el servidor.",
                confirmButtonColor: "#e11d48"
            });
        });
    });
}

/**
 * Actualiza en tiempo real el simulador de la tienda web con los valores seleccionados
 */
function actualizarEstiloEnVivo() {
    const colorFondo = document.getElementById("color_fondo")?.value || "#0b0910";
    const colorCards = document.getElementById("color_cards")?.value || "#15121e";
    const colorPrimario = document.getElementById("color_primario")?.value || "#d4af37";
    const colorTexto = document.getElementById("color_texto")?.value || "#ffffff";
    const fuenteTitulos = document.getElementById("fuente_titulos")?.value || "Cinzel";
    const tamanoLetra = parseInt(document.getElementById("tamano_letra")?.value || "14", 10);

    // Sincronizar inputs hex y cuadros de color (swatches)
    const hexFondo = document.getElementById("hex_fondo");
    if (hexFondo) hexFondo.value = colorFondo;
    const swFondo = document.getElementById("swatch-box-color_fondo");
    if (swFondo) swFondo.style.backgroundColor = colorFondo;

    const hexCards = document.getElementById("hex_cards");
    if (hexCards) hexCards.value = colorCards;
    const swCards = document.getElementById("swatch-box-color_cards");
    if (swCards) swCards.style.backgroundColor = colorCards;

    const hexPrimario = document.getElementById("hex_primario");
    if (hexPrimario) hexPrimario.value = colorPrimario;
    const swPrimario = document.getElementById("swatch-box-color_primario");
    if (swPrimario) swPrimario.style.backgroundColor = colorPrimario;

    const hexTexto = document.getElementById("hex_texto");
    if (hexTexto) hexTexto.value = colorTexto;
    const swTexto = document.getElementById("swatch-box-color_texto");
    if (swTexto) swTexto.style.backgroundColor = colorTexto;

    // Actualizar contenedor general simulador
    const simuladorTienda = document.getElementById("simulador-tienda");
    if (simuladorTienda) {
        simuladorTienda.style.backgroundColor = colorFondo;
        simuladorTienda.style.color = colorTexto;
        simuladorTienda.style.borderColor = "rgba(255, 255, 255, 0.15)";
    }

    // Logo y etiqueta
    const simuladorLogo = document.getElementById("simulador-logo");
    if (simuladorLogo) {
        simuladorLogo.style.backgroundColor = colorPrimario;
        simuladorLogo.style.color = colorFondo;
    }

    const simuladorTag = document.getElementById("simulador-tag");
    if (simuladorTag) {
        simuladorTag.style.color = colorPrimario;
    }

    // Marca
    const simuladorMarca = document.getElementById("simulador-marca");
    if (simuladorMarca) {
        simuladorMarca.style.fontFamily = `"${fuenteTitulos}", serif`;
        simuladorMarca.style.fontSize = `${tamanoLetra + 2}px`;
    }

    // Tarjeta simulada de perfume
    const simuladorCard = document.getElementById("simulador-card");
    if (simuladorCard) {
        simuladorCard.style.backgroundColor = colorCards;
    }

    // Título de perfume
    const prodNombre = document.getElementById("simulador-prod-nombre");
    if (prodNombre) {
        prodNombre.style.fontFamily = `"${fuenteTitulos}", serif`;
        prodNombre.style.fontSize = `${tamanoLetra + 1}px`;
    }

    // Descripción del perfume
    const prodDesc = document.getElementById("simulador-prod-desc");
    if (prodDesc) {
        prodDesc.style.fontSize = `${tamanoLetra}px`;
    }

    // Precio y botón
    const precio = document.getElementById("simulador-precio");
    if (precio) {
        precio.style.color = colorPrimario;
        precio.style.fontSize = `${tamanoLetra + 3}px`;
    }

    const btn = document.getElementById("simulador-btn");
    if (btn) {
        btn.style.backgroundColor = colorPrimario;
        btn.style.color = colorFondo;
        btn.style.fontSize = `${Math.max(10, tamanoLetra - 2)}px`;
    }
}

/**
 * Fija el tamaño de letra mediante los botones numéricos (12, 13, 14, 15, 16, 17, 18, 20)
 */
function fijarTamanoLetra(num) {
    const inputRango = document.getElementById("tamano_letra");
    const labelActual = document.getElementById("label-tamano-actual");

    if (inputRango) inputRango.value = num;
    if (labelActual) labelActual.textContent = `${num}px`;

    // Resaltar el botón activo
    const botones = document.querySelectorAll(".btn-num-tam");
    botones.forEach(btn => {
        if (parseInt(btn.dataset.tam, 10) === parseInt(num, 10)) {
            btn.classList.add("bg-rose-600", "text-white", "border-rose-600", "shadow-xs");
            btn.classList.remove("bg-white", "border-rose-200", "text-zinc-700", "hover:bg-rose-50");
        } else {
            btn.classList.remove("bg-rose-600", "text-white", "border-rose-600", "shadow-xs");
            btn.classList.add("bg-white", "border-rose-200", "text-zinc-700", "hover:bg-rose-50");
        }
    });

    actualizarEstiloEnVivo();
}

/**
 * Escucha el slider de rango continuo y sincroniza el valor numérico
 */
function sliderTamanoLetra(num) {
    const labelActual = document.getElementById("label-tamano-actual");
    if (labelActual) labelActual.textContent = `${num}px`;

    const botones = document.querySelectorAll(".btn-num-tam");
    botones.forEach(btn => {
        if (parseInt(btn.dataset.tam, 10) === parseInt(num, 10)) {
            btn.classList.add("bg-rose-600", "text-white", "border-rose-600", "shadow-xs");
            btn.classList.remove("bg-white", "border-rose-200", "text-zinc-700", "hover:bg-rose-50");
        } else {
            btn.classList.remove("bg-rose-600", "text-white", "border-rose-600", "shadow-xs");
            btn.classList.add("bg-white", "border-rose-200", "text-zinc-700", "hover:bg-rose-50");
        }
    });

    actualizarEstiloEnVivo();
}

/**
 * Sincroniza la entrada de texto Hexadecimal manual
 */
function sincronizarHexManual(idPicker, valor) {
    if (/^#[0-9A-Fa-f]{6}$/.test(valor)) {
        const hiddenInput = document.getElementById(idPicker);
        const swatchBox = document.getElementById(`swatch-box-${idPicker}`);
        if (hiddenInput) hiddenInput.value = valor;
        if (swatchBox) swatchBox.style.backgroundColor = valor;
        actualizarEstiloEnVivo();
    }
}

/**
 * Aplica un color rápido desde los puntos predefinidos
 */
function aplicarColorRapido(pickerId, hexId, valor) {
    const hiddenInput = document.getElementById(pickerId);
    const hexInput = document.getElementById(hexId);
    const swatchBox = document.getElementById(`swatch-box-${pickerId}`);

    if (hiddenInput) hiddenInput.value = valor;
    if (hexInput) hexInput.value = valor;
    if (swatchBox) swatchBox.style.backgroundColor = valor;

    actualizarEstiloEnVivo();
}

/* ==========================================================================
   4.1 PALETA CROMÁTICA DESPLEGABLE (160 TONOS EN POPOVER FLOTANTE)
   ========================================================================== */
let paletaActiva = {
    idPicker: 'color_fondo',
    idHex: 'hex_fondo',
    nombre: 'Fondo General de la Web'
};

/**
 * Abre el popover flotante con las 120 tonalidades exactas de la paleta
 */
function abrirPaletaColor(idPicker, idHex, nombre, event) {
    if (event) event.stopPropagation();

    const popover = document.getElementById("popover-paleta-colores");
    if (!popover) return;

    // Si ya está abierto para el mismo campo, actuar como toggle (cerrar)
    if (!popover.classList.contains("hidden") && paletaActiva && paletaActiva.idPicker === idPicker) {
        cerrarPaletaColor();
        return;
    }

    paletaActiva = { idPicker, idHex, nombre };

    // Obtener valor actual
    const hiddenInput = document.getElementById(idPicker);
    const hexVal = hiddenInput ? hiddenInput.value : "#0b0910";

    // Actualizar encabezado del popover
    const tit = document.getElementById("popover-titulo-campo");
    if (tit) tit.textContent = nombre;

    const sw = document.getElementById("popover-swatch-actual");
    if (sw) sw.style.backgroundColor = hexVal;

    const hx = document.getElementById("popover-hex-actual");
    if (hx) hx.textContent = hexVal;

    // Mostrar el popover para poder medir sus dimensiones
    popover.classList.remove("hidden");

    // Posicionar de forma inteligente respecto al elemento pulsado
    const triggerEl = event ? event.currentTarget : document.getElementById(`btn-swatch-${idPicker}`);
    if (triggerEl) {
        const rect = triggerEl.getBoundingClientRect();
        const popWidth = Math.min(440, window.innerWidth - 24);
        const popHeight = popover.offsetHeight || 290;

        let left = rect.left;
        if (left + popWidth > window.innerWidth - 12) {
            left = window.innerWidth - popWidth - 12;
        }
        if (left < 12) left = 12;

        let top = rect.bottom + 8;
        if (top + popHeight > window.innerHeight - 12) {
            if (rect.top - popHeight - 8 > 12) {
                top = rect.top - popHeight - 8;
            } else {
                top = Math.max(12, window.innerHeight - popHeight - 12);
            }
        }

        popover.style.top = `${top}px`;
        popover.style.left = `${left}px`;
    }
}

/**
 * Cierra el popover flotante de la paleta
 */
function cerrarPaletaColor() {
    const popover = document.getElementById("popover-paleta-colores");
    if (popover) popover.classList.add("hidden");
}

/**
 * Aplica el color seleccionado de la paleta al campo activo
 */
function aplicarColorDesdePaleta(hex) {
    if (!paletaActiva || !paletaActiva.idPicker) return;

    const hiddenInput = document.getElementById(paletaActiva.idPicker);
    const hexInput = document.getElementById(paletaActiva.idHex);
    const swatchBox = document.getElementById(`swatch-box-${paletaActiva.idPicker}`);

    if (hiddenInput) hiddenInput.value = hex;
    if (hexInput) hexInput.value = hex;
    if (swatchBox) swatchBox.style.backgroundColor = hex;

    // Actualizar indicador en el popover
    const sw = document.getElementById("popover-swatch-actual");
    if (sw) sw.style.backgroundColor = hex;

    const hx = document.getElementById("popover-hex-actual");
    if (hx) hx.textContent = hex;

    // Actualizar tienda en vivo
    actualizarEstiloEnVivo();
}

// Cerrar la paleta flotante si se hace clic afuera de ella
document.addEventListener("click", function (e) {
    const popover = document.getElementById("popover-paleta-colores");
    if (!popover || popover.classList.contains("hidden")) return;

    if (!popover.contains(e.target) && !e.target.closest("[id^='btn-swatch-']") && !e.target.closest("[id^='btn-paleta-']")) {
        cerrarPaletaColor();
    }
});

/* ==========================================================================
   5. QUITAR / MOSTRAR CATEGORÍA EN LA WEB (SWITCH TOGGLE)
   ========================================================================== */
function toggleCategoriaWeb(catId, isChecked) {
    const visible = isChecked ? 1 : 0;
    const badgeContainer = document.getElementById(`badge-cat-status-${catId}`);

    const formData = new URLSearchParams();
    formData.append("accion", "toggle_categoria_web");
    formData.append("categoria_id", catId);
    formData.append("visible", visible);

    fetch("../../controllers/crud_confi_web.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            // Actualizar badge visual inmediato
            if (badgeContainer) {
                if (data.visible) {
                    badgeContainer.innerHTML = `
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>Visible en Web</span>
                        </span>
                    `;
                } else {
                    badgeContainer.innerHTML = `
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>Oculta temporalmente</span>
                        </span>
                    `;
                }
            }

            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2500,
                timerProgressBar: true
            });
            Toast.fire({
                icon: data.visible ? 'success' : 'info',
                title: data.titulo,
                text: data.mensaje
            });
        } else {
            Swal.fire({
                icon: "error",
                title: "Error",
                text: data.mensaje || "No se pudo cambiar la visibilidad de la categoría.",
                confirmButtonColor: "#e11d48"
            });
        }
    })
    .catch(err => {
        console.error(err);
        Swal.fire({
            icon: "error",
            title: "Error de conexión",
            text: "No se pudo conectar con el servidor.",
            confirmButtonColor: "#e11d48"
        });
    });
}

/* ==========================================================================
   6. QUITAR / MOSTRAR PRODUCTO EN LA WEB (SWITCH TOGGLE)
   ========================================================================== */
function toggleProductoWeb(prodId, isChecked) {
    const visible = isChecked ? 1 : 0;
    const badgeContainer = document.getElementById(`badge-prod-status-${prodId}`);

    const formData = new URLSearchParams();
    formData.append("accion", "toggle_producto_web");
    formData.append("producto_id", prodId);
    formData.append("visible", visible);

    fetch("../../controllers/crud_confi_web.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            // Actualizar badge visual inmediato
            if (badgeContainer) {
                if (data.visible) {
                    badgeContainer.innerHTML = `
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>Visible en Web</span>
                        </span>
                    `;
                } else {
                    badgeContainer.innerHTML = `
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>Oculto en Web</span>
                        </span>
                    `;
                }
            }

            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2500,
                timerProgressBar: true
            });
            Toast.fire({
                icon: data.visible ? 'success' : 'info',
                title: data.titulo,
                text: data.mensaje
            });
        } else {
            Swal.fire({
                icon: "error",
                title: "Error",
                text: data.mensaje || "No se pudo cambiar la visibilidad del producto.",
                confirmButtonColor: "#e11d48"
            });
        }
    })
    .catch(err => {
        console.error(err);
        Swal.fire({
            icon: "error",
            title: "Error de conexión",
            text: "No se pudo conectar con el servidor.",
            confirmButtonColor: "#e11d48"
        });
    });
}

/* ==========================================================================
   7. BUSCADOR EN VIVO DE PRODUCTOS EN TABLA DE VISIBILIDAD
   ========================================================================== */
function filtrarProductosOcultar(query) {
    const q = query.trim().toLowerCase();
    const filas = document.querySelectorAll(".fila-prod-ocultar");

    filas.forEach(fila => {
        const texto = fila.dataset.nombre || "";
        if (q === "" || texto.includes(q)) {
            fila.style.display = "";
        } else {
            fila.style.display = "none";
        }
    });
}
