/**
 * confi_web.js - Panel de Configuración Web (Maison Rose)
 * Gestiona Identidad, Nombre de Tienda, Logo, Contacto & Redes, y Visibilidad Web.
 */

document.addEventListener("DOMContentLoaded", function () {
    initIdentidad();
    initContacto();
    initLogoPreview();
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
   3. GUARDAR IDENTIDAD (NOMBRE DE TIENDA Y LOGO)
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
                confirmButtonColor: "#a65d57",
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
                    confirmButtonColor: "#a65d57",
                    customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire({
                    icon: "error",
                    title: "Error al guardar",
                    text: data.mensaje || "No se pudo actualizar la identidad.",
                    confirmButtonColor: "#a65d57"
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
                confirmButtonColor: "#a65d57"
            });
        });
    });
}

/* ==========================================================================
   4. GUARDAR CONTACTO, WHATSAPP Y REDES SOCIALES
   ========================================================================== */
function initContacto() {
    const btnGuardar = document.getElementById("btn-guardar-contacto");
    const form = document.getElementById("form-contacto");

    btnGuardar?.addEventListener("click", function () {
        const whatsapp = document.getElementById("whatsapp")?.value.trim();

        if (!whatsapp) {
            Swal.fire({
                icon: "warning",
                title: "Campo requerido",
                text: "Por favor ingresa el número de WhatsApp oficial.",
                confirmButtonColor: "#a65d57",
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
                    title: "¡Contacto Guardado!",
                    text: data.mensaje || "Los datos de contacto y redes sociales fueron actualizados con éxito.",
                    confirmButtonColor: "#a65d57",
                    customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire({
                    icon: "error",
                    title: "Error al guardar",
                    text: data.mensaje || "No se pudo actualizar la información de contacto.",
                    confirmButtonColor: "#a65d57"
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
                confirmButtonColor: "#a65d57"
            });
        });
    });
}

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
