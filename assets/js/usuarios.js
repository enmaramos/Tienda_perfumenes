/**
 * usuarios.js - Gestión del Módulo de Usuarios (Maison Rose Theme)
 * Soporta creación, edición, visualización, cambio de estado (auditoría limpia), filtros y exportación a Excel.
 * Los modales únicamente se cierran con sus botones específicos (X y Cancelar).
 */

document.addEventListener("DOMContentLoaded", function () {
    initModalesUsuarios();
    initAccionesUsuarios();
    initBuscadorEnVivo();
    initTogglePasswords();
});

/* ==========================================================================
   1. CONTROLADORES DE MODALES (CREAR, EDITAR Y VER FICHA)
   ========================================================================== */
function initModalesUsuarios() {
    const modalCrear = document.getElementById("modal-usuario");
    const modalEditar = document.getElementById("modal-editar-usuario");
    const modalVer = document.getElementById("modal-ver-usuario");

    const btnAbrirCrear = document.getElementById("abrir-modal-usuario");
    const btnCerrarCrear = document.getElementById("cancelar-modal-usuario");
    const btnCerrarCrearX = document.getElementById("cerrar-modal-usuario-x");

    const btnCerrarEditar = document.getElementById("cancelar-modal-editar-usuario");
    const btnCerrarEditarX = document.getElementById("cerrar-modal-editar-x");

    const btnCerrarVer = document.getElementById("cerrar-modal-ver");
    const btnCerrarVerX = document.getElementById("cerrar-modal-ver-x");

    // Selectores de foto Crear
    const btnSubirFotoCrear = document.getElementById("btn-seleccionar-foto-crear");
    const inputFotoCrear = document.getElementById("crear-foto-input");
    const containerFotoCrear = document.getElementById("crear-avatar-container");
    const previewFotoCrear = document.getElementById("crear-preview-foto");
    const iconoFotoCrear = document.getElementById("crear-icono-foto");

    // Selectores de foto Editar
    const btnSubirFotoEditar = document.getElementById("btn-seleccionar-foto-editar");
    const inputFotoEditar = document.getElementById("editar-foto-input");
    const containerFotoEditar = document.getElementById("editar-avatar-container");
    const previewFotoEditar = document.getElementById("editar-preview-foto");
    const iconoFotoEditar = document.getElementById("editar-icono-foto");

    // Subir foto en Crear
    const triggerFotoCrear = () => inputFotoCrear?.click();
    btnSubirFotoCrear?.addEventListener("click", triggerFotoCrear);
    containerFotoCrear?.addEventListener("click", triggerFotoCrear);

    inputFotoCrear?.addEventListener("change", function (e) {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            if (previewFotoCrear) {
                previewFotoCrear.src = ev.target.result;
                previewFotoCrear.classList.remove("hidden");
            }
            if (iconoFotoCrear) iconoFotoCrear.classList.add("hidden");
        };
        reader.readAsDataURL(file);
    });

    // Subir foto en Editar
    const triggerFotoEditar = () => inputFotoEditar?.click();
    btnSubirFotoEditar?.addEventListener("click", triggerFotoEditar);
    containerFotoEditar?.addEventListener("click", triggerFotoEditar);

    inputFotoEditar?.addEventListener("change", function (e) {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            if (previewFotoEditar) {
                previewFotoEditar.src = ev.target.result;
                previewFotoEditar.classList.remove("hidden");
            }
            if (iconoFotoEditar) iconoFotoEditar.classList.add("hidden");
        };
        reader.readAsDataURL(file);
    });

    // Abrir Modal Crear
    btnAbrirCrear?.addEventListener("click", () => {
        document.getElementById("form-usuario")?.reset();
        if (previewFotoCrear) {
            previewFotoCrear.src = "";
            previewFotoCrear.classList.add("hidden");
        }
        if (iconoFotoCrear) iconoFotoCrear.classList.remove("hidden");
        modalCrear?.classList.remove("hidden");
        modalCrear?.classList.add("flex");
        document.getElementById("crear-nombre")?.focus();
    });

    // Funciones de cierre (SOLO mediante botones X o Cancelar)
    const cerrarCrear = () => {
        modalCrear?.classList.add("hidden");
        modalCrear?.classList.remove("flex");
    };
    btnCerrarCrear?.addEventListener("click", cerrarCrear);
    btnCerrarCrearX?.addEventListener("click", cerrarCrear);

    const cerrarEditar = () => {
        modalEditar?.classList.add("hidden");
        modalEditar?.classList.remove("flex");
    };
    btnCerrarEditar?.addEventListener("click", cerrarEditar);
    btnCerrarEditarX?.addEventListener("click", cerrarEditar);

    const cerrarVer = () => {
        modalVer?.classList.add("hidden");
        modalVer?.classList.remove("flex");
    };
    btnCerrarVer?.addEventListener("click", cerrarVer);
    btnCerrarVerX?.addEventListener("click", cerrarVer);

    // Los modales no se cierran al hacer click fuera del contenedor ni con clics en el backdrop.
}

/* ==========================================================================
   2. TOGGLE VISIBILIDAD DE CONTRASEÑAS
   ========================================================================== */
function initTogglePasswords() {
    const bindToggle = (btnId, inputId) => {
        const btn = document.getElementById(btnId);
        const input = document.getElementById(inputId);
        if (!btn || !input) return;

        btn.addEventListener("click", () => {
            const esPassword = input.type === "password";
            input.type = esPassword ? "text" : "password";
            const icon = btn.querySelector("i");
            if (icon) {
                icon.className = esPassword ? "ph-bold ph-eye-slash text-base text-rose-600" : "ph-bold ph-eye text-base text-zinc-400";
            }
        });
    };

    bindToggle("toggle-crear-pass", "crear-password");
    bindToggle("toggle-crear-confirm-pass", "crear-confirmar-password");
    bindToggle("toggle-editar-pass", "editar-password");
    bindToggle("toggle-editar-confirm-pass", "editar-confirmar-password");
}

/* ==========================================================================
   3. ACCIONES CRUD (GUARDAR, EDITAR, VER, CAMBIAR ESTADO)
   ========================================================================== */
function initAccionesUsuarios() {
    const modalCrear = document.getElementById("modal-usuario");
    const modalEditar = document.getElementById("modal-editar-usuario");
    const modalVer = document.getElementById("modal-ver-usuario");

    // A) GUARDAR NUEVO USUARIO
    const btnGuardar = document.getElementById("guardar-usuario");
    btnGuardar?.addEventListener("click", function () {
        const nombre = document.getElementById("crear-nombre")?.value.trim();
        const email = document.getElementById("crear-email")?.value.trim();
        const password = document.getElementById("crear-password")?.value;
        const confirmPass = document.getElementById("crear-confirmar-password")?.value;
        const rolId = document.getElementById("crear-rol")?.value;
        const inputFoto = document.getElementById("crear-foto-input");

        if (!nombre || !email || !password || !rolId) {
            Swal.fire({
                icon: "warning",
                title: "Campos obligatorios",
                text: "Por favor completa el nombre, correo, contraseña y rol del usuario.",
                confirmButtonColor: "#e11d48",
                customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
            });
            return;
        }

        if (password !== confirmPass) {
            Swal.fire({
                icon: "warning",
                title: "Contraseñas no coinciden",
                text: "La confirmación de la contraseña no coincide con la original.",
                confirmButtonColor: "#e11d48",
                customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
            });
            document.getElementById("crear-confirmar-password")?.focus();
            return;
        }

        if (password.length < 6) {
            Swal.fire({
                icon: "warning",
                title: "Contraseña muy corta",
                text: "La contraseña debe tener al menos 6 caracteres por seguridad.",
                confirmButtonColor: "#e11d48",
                customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
            });
            return;
        }

        const formData = new FormData();
        formData.append("accion", "guardar");
        formData.append("nombre", nombre);
        formData.append("email", email);
        formData.append("password", password);
        formData.append("rol_id", rolId);

        if (inputFoto && inputFoto.files.length > 0) {
            formData.append("foto", inputFoto.files[0]);
        }

        btnGuardar.disabled = true;
        btnGuardar.classList.add("opacity-50", "cursor-not-allowed");

        fetch("../../controllers/crud_usuario.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btnGuardar.disabled = false;
            btnGuardar.classList.remove("opacity-50", "cursor-not-allowed");

            if (data.success || data.ok) {
                Swal.fire({
                    icon: "success",
                    title: "¡Usuario Registrado!",
                    text: data.mensaje || "El usuario fue creado correctamente.",
                    confirmButtonColor: "#e11d48",
                    customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
                }).then(() => {
                    modalCrear?.classList.add("hidden");
                    modalCrear?.classList.remove("flex");
                    location.reload();
                });
            } else {
                Swal.fire({
                    icon: "error",
                    title: "Error al registrar",
                    text: data.mensaje || "Ocurrió un error al crear la cuenta.",
                    confirmButtonColor: "#e11d48",
                    customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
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
                text: "No se pudo conectar con el servidor.",
                confirmButtonColor: "#e11d48"
            });
        });
    });

    // B) ABRIR MODAL EDITAR CON DATOS
    document.addEventListener("click", function (e) {
        const btnEdit = e.target.closest(".editar-usuario");
        if (!btnEdit) return;

        const fila = btnEdit.closest("tr");
        if (!fila) return;

        const id = fila.dataset.id;
        const nombre = fila.dataset.nombre || "";
        const email = fila.dataset.email || "";
        const rolId = fila.dataset.rolId || "";
        const fotoUrl = fila.dataset.foto || "";

        document.getElementById("editar-id").value = id;
        document.getElementById("editar-nombre").value = nombre;
        document.getElementById("editar-email").value = email;
        document.getElementById("editar-rol").value = rolId;

        // Limpiar inputs de contraseña
        const pass = document.getElementById("editar-password");
        const confirmPass = document.getElementById("editar-confirmar-password");
        if (pass) pass.value = "";
        if (confirmPass) confirmPass.value = "";

        // Reset file input
        const fileInput = document.getElementById("editar-foto-input");
        if (fileInput) fileInput.value = "";

        // Preview foto
        const previewFoto = document.getElementById("editar-preview-foto");
        const iconoFoto = document.getElementById("editar-icono-foto");

        if (fotoUrl) {
            previewFoto.src = fotoUrl;
            previewFoto.classList.remove("hidden");
            iconoFoto?.classList.add("hidden");
        } else {
            previewFoto.src = "";
            previewFoto.classList.add("hidden");
            iconoFoto?.classList.remove("hidden");
        }

        modalEditar?.classList.remove("hidden");
        modalEditar?.classList.add("flex");
        document.getElementById("editar-nombre")?.focus();
    });

    // C) ACTUALIZAR USUARIO
    const btnActualizar = document.getElementById("actualizar-usuario");
    btnActualizar?.addEventListener("click", function () {
        const id = document.getElementById("editar-id")?.value;
        const nombre = document.getElementById("editar-nombre")?.value.trim();
        const email = document.getElementById("editar-email")?.value.trim();
        const rolId = document.getElementById("editar-rol")?.value;
        const password = document.getElementById("editar-password")?.value;
        const confirmPass = document.getElementById("editar-confirmar-password")?.value;
        const inputFoto = document.getElementById("editar-foto-input");

        if (!id || !nombre || !email || !rolId) {
            Swal.fire({
                icon: "warning",
                title: "Campos requeridos",
                text: "Nombre, correo y rol son obligatorios.",
                confirmButtonColor: "#e11d48",
                customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
            });
            return;
        }

        if (password) {
            if (password !== confirmPass) {
                Swal.fire({
                    icon: "warning",
                    title: "Contraseñas no coinciden",
                    text: "La confirmación de la nueva contraseña no coincide.",
                    confirmButtonColor: "#e11d48"
                });
                return;
            }
            if (password.length < 6) {
                Swal.fire({
                    icon: "warning",
                    title: "Contraseña muy corta",
                    text: "La nueva contraseña debe tener mínimo 6 caracteres.",
                    confirmButtonColor: "#e11d48"
                });
                return;
            }
        }

        const formData = new FormData();
        formData.append("accion", "editar");
        formData.append("id", id);
        formData.append("nombre", nombre);
        formData.append("email", email);
        formData.append("rol_id", rolId);

        if (password) {
            formData.append("password", password);
        }

        if (inputFoto && inputFoto.files.length > 0) {
            formData.append("foto", inputFoto.files[0]);
        }

        btnActualizar.disabled = true;
        btnActualizar.classList.add("opacity-50", "cursor-not-allowed");

        fetch("../../controllers/crud_usuario.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btnActualizar.disabled = false;
            btnActualizar.classList.remove("opacity-50", "cursor-not-allowed");

            if (data.success || data.ok) {
                Swal.fire({
                    icon: "success",
                    title: "¡Usuario Actualizado!",
                    text: data.mensaje || "Los cambios fueron guardados exitosamente.",
                    confirmButtonColor: "#e11d48",
                    customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
                }).then(() => {
                    modalEditar?.classList.add("hidden");
                    modalEditar?.classList.remove("flex");
                    location.reload();
                });
            } else {
                Swal.fire({
                    icon: "error",
                    title: "Error al actualizar",
                    text: data.mensaje || "No se pudo actualizar el usuario.",
                    confirmButtonColor: "#e11d48",
                    customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
                });
            }
        })
        .catch(err => {
            btnActualizar.disabled = false;
            btnActualizar.classList.remove("opacity-50", "cursor-not-allowed");
            console.error(err);
            Swal.fire({
                icon: "error",
                title: "Error de conexión",
                text: "No se pudo conectar con el servidor.",
                confirmButtonColor: "#e11d48"
            });
        });
    });

    // D) VER FICHA DE USUARIO
    document.addEventListener("click", function (e) {
        const btnVer = e.target.closest(".ver-usuario");
        if (!btnVer) return;

        const fila = btnVer.closest("tr");
        if (!fila) return;

        const nombre = fila.dataset.nombre || "";
        const email = fila.dataset.email || "Sin correo registrado";
        const rolNombre = fila.dataset.rolNombre || "Sin rol";
        const fotoUrl = fila.dataset.foto || "";
        const estado = fila.dataset.estado;

        const totalVentas = fila.querySelector("td:nth-child(5) span:first-child")?.innerText.trim() || "0 ventas";
        const totalCompras = fila.querySelector("td:nth-child(5) span:last-child")?.innerText.trim() || "0 compras";

        document.getElementById("ver-usuario-nombre").textContent = nombre;
        document.getElementById("ver-usuario-email").textContent = email;
        document.getElementById("ver-usuario-rol").textContent = rolNombre;
        document.getElementById("ver-usuario-ventas").textContent = totalVentas;
        document.getElementById("ver-usuario-compras").textContent = totalCompras;

        // Foto / Inicial
        const verFoto = document.getElementById("ver-usuario-foto");
        const verInicial = document.getElementById("ver-usuario-inicial");

        if (fotoUrl) {
            verFoto.src = fotoUrl;
            verFoto.classList.remove("hidden");
            verInicial?.classList.add("hidden");
        } else {
            verFoto.src = "";
            verFoto.classList.add("hidden");
            if (verInicial) {
                verInicial.textContent = nombre.charAt(0).toUpperCase();
                verInicial.classList.remove("hidden");
            }
        }

        // Badge Estado
        const badgeEstado = document.getElementById("ver-usuario-estado-badge");
        if (estado === "1") {
            badgeEstado.className = "mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200";
            badgeEstado.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Usuario Activo';
        } else {
            badgeEstado.className = "mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-zinc-100 text-zinc-600 border border-zinc-200";
            badgeEstado.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-zinc-400"></span> Usuario Inactivo';
        }

        modalVer?.classList.remove("hidden");
        modalVer?.classList.add("flex");
    });

    // E) CAMBIAR ESTADO (DAR DE BAJA O REACTIVAR)
    document.addEventListener("click", function (e) {
        const btnEliminar = e.target.closest(".eliminar-usuario");
        if (!btnEliminar) return;

        const fila = btnEliminar.closest("tr");
        if (!fila) return;

        if (fila.dataset.esSesion === "1") {
            Swal.fire({
                icon: "info",
                title: "Acción no permitida",
                text: "No puedes dar de baja tu propia cuenta de usuario en sesión activa.",
                confirmButtonColor: "#e11d48"
            });
            return;
        }

        const id = fila.dataset.id;
        const nombre = fila.dataset.nombre || "este usuario";
        const estadoActual = parseInt(fila.dataset.estado || "1");

        const esBaja = (estadoActual === 1);
        const accionTexto = esBaja ? "dar de baja" : "reactivar";
        const confirmBtnTexto = esBaja ? "Sí, dar de baja" : "Sí, reactivar";
        const nuevoEstado = esBaja ? 0 : 1;

        Swal.fire({
            title: esBaja ? `¿Dar de baja a ${nombre}?` : `¿Reactivar a ${nombre}?`,
            text: esBaja 
                ? "El usuario quedará inactivo y no podrá iniciar sesión en el punto de venta ni en el sistema." 
                : "El usuario volverá a estar activo y podrá acceder al sistema con sus credenciales.",
            icon: esBaja ? "warning" : "question",
            showCancelButton: true,
            confirmButtonText: confirmBtnTexto,
            cancelButtonText: "Cancelar",
            confirmButtonColor: esBaja ? "#e11d48" : "#10b981",
            cancelButtonColor: "#181114",
            customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
        }).then((result) => {
            if (!result.isConfirmed) return;

            const formData = new URLSearchParams();
            formData.append("accion", "cambiar_estado");
            formData.append("id", id);
            formData.append("activo", nuevoEstado);

            fetch("../../controllers/crud_usuario.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success || data.ok) {
                    Swal.fire({
                        icon: "success",
                        title: data.titulo || "Operación exitosa",
                        text: data.mensaje || "El estado del usuario fue modificado.",
                        confirmButtonColor: "#e11d48",
                        customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: data.mensaje || "No se pudo cambiar el estado.",
                        confirmButtonColor: "#e11d48"
                    });
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire({
                    icon: "error",
                    title: "Error de conexión",
                    text: "Error de comunicación con el servidor.",
                    confirmButtonColor: "#e11d48"
                });
            });
        });
    });
}

/* ==========================================================================
   4. BUSCADOR EN VIVO Y CONTROL DE FILTROS
   ========================================================================== */
function initBuscadorEnVivo() {
    const inputBuscar = document.getElementById("buscar-usuario");
    const tabla = document.getElementById("tabla-usuarios");
    if (!inputBuscar || !tabla) return;

    let timeoutBuscador;

    // Filtro instantáneo en cliente en tiempo real
    inputBuscar.addEventListener("input", function () {
        clearTimeout(timeoutBuscador);
        const query = this.value.trim().toLowerCase();

        timeoutBuscador = setTimeout(() => {
            const filas = tabla.querySelectorAll("tbody tr");
            let visibles = 0;

            filas.forEach(fila => {
                if (fila.querySelector("td[colspan]")) return;

                const textoFila = fila.textContent.toLowerCase();
                if (query === "" || textoFila.includes(query)) {
                    fila.style.display = "";
                    visibles++;
                } else {
                    fila.style.display = "none";
                }
            });
        }, 150);
    });

    // Al presionar Enter, enviar formulario para búsqueda completa por base de datos
    inputBuscar.addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
            e.preventDefault();
            document.getElementById("form-filtros-usuarios")?.submit();
        }
    });
}

/* ==========================================================================
   5. EXPORTACIÓN A EXCEL USANDO SHEETJS
   ========================================================================== */
function exportarUsuariosExcel() {
    Swal.fire({
        title: 'Exportar Usuarios a Excel',
        html: `
            <div class="text-left space-y-3 pt-2">
                <p class="text-xs text-zinc-500 mb-3">Selecciona el alcance del reporte que deseas generar:</p>
                
                <!-- Opción 1: Todos los Usuarios -->
                <label class="flex items-center gap-3 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <input type="radio" name="tipo_export_user" value="todos" checked class="accent-rose-600 w-4 h-4">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir">👥 Exportar Todos los Usuarios</span>
                        <span class="block text-[10px] text-zinc-500">Incluye todo el personal activo e inactivo.</span>
                    </div>
                </label>

                <!-- Opción 2: Solo Activos -->
                <label class="flex items-center gap-3 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <input type="radio" name="tipo_export_user" value="activos" class="accent-rose-600 w-4 h-4">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir">✅ Solo Usuarios Activos</span>
                        <span class="block text-[10px] text-zinc-500">Filtra únicamente las cuentas con acceso habilitado.</span>
                    </div>
                </label>

                <!-- Opción 3: Solo Inactivos -->
                <label class="flex items-center gap-3 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <input type="radio" name="tipo_export_user" value="inactivos" class="accent-rose-600 w-4 h-4">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir">⏸️ Solo Usuarios Inactivos</span>
                        <span class="block text-[10px] text-zinc-500">Cuentas dadas de baja o suspendidas.</span>
                    </div>
                </label>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: '<i class="ph-bold ph-file-arrow-down mr-1"></i> Descargar Excel',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#181114',
        customClass: {
            popup: 'rounded-3xl border border-rose-200/80 shadow-2xl',
            title: 'font-serif text-xl font-bold text-noir',
            confirmButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-5 py-3',
            cancelButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-5 py-3'
        },
        preConfirm: () => {
            const radio = document.querySelector('input[name="tipo_export_user"]:checked');
            return radio ? radio.value : 'todos';
        }
    }).then((result) => {
        if (!result.isConfirmed) return;
        generarExcelUsuarios(result.value);
    });
}

function generarExcelUsuarios(modo) {
    if (typeof XLSX === "undefined") {
        Swal.fire({
            icon: "error",
            title: "Librería no cargada",
            text: "No se pudo cargar la herramienta de exportación a Excel.",
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    const tabla = document.getElementById("tabla-usuarios");
    if (!tabla) {
        Swal.fire({
            icon: "error",
            title: "Error",
            text: "No se encontró la tabla de usuarios.",
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    const datosExportar = [];
    const filas = tabla.querySelectorAll("tbody tr");

    filas.forEach(fila => {
        if (fila.querySelector("td[colspan]")) return;

        const id = fila.dataset.id || "";
        const nombre = fila.dataset.nombre || "";
        const email = fila.dataset.email || "";
        const rol = fila.dataset.rolNombre || "";
        const totalVentas = fila.querySelector("td:nth-child(5) span:first-child")?.innerText.trim() || "";
        const totalCompras = fila.querySelector("td:nth-child(5) span:last-child")?.innerText.trim() || "";
        const estado = (fila.dataset.estado === "1") ? "Activo" : "Inactivo";

        // Filtrado según el modal
        if (modo === "activos" && estado !== "Activo") return;
        if (modo === "inactivos" && estado !== "Inactivo") return;

        datosExportar.push({
            "ID Usuario": id,
            "Nombre Completo": nombre,
            "Correo Electrónico": email,
            "Rol en el Sistema": rol,
            "Ventas Emitidas": totalVentas,
            "Compras Registradas": totalCompras,
            "Estado": estado
        });
    });

    if (datosExportar.length === 0) {
        Swal.fire({
            icon: "info",
            title: "Sin registros",
            text: "No hay usuarios para exportar con el filtro seleccionado.",
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    // Crear libro de trabajo Excel
    const hoja = XLSX.utils.json_to_sheet(datosExportar);

    // Ajustar ancho de columnas automáticamente
    hoja['!cols'] = [
        { wch: 12 },
        { wch: 32 },
        { wch: 30 },
        { wch: 22 },
        { wch: 18 },
        { wch: 20 },
        { wch: 14 }
    ];

    const libro = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(libro, hoja, "Usuarios");

    const fechaHoy = new Date().toISOString().slice(0, 10);
    const nombreArchivo = `Usuarios_Garagon_${modo}_${fechaHoy}.xlsx`;

    XLSX.writeFile(libro, nombreArchivo);

    Swal.fire({
        icon: "success",
        title: "¡Exportación Exitosa!",
        text: `Se descargó el archivo ${nombreArchivo} con éxito.`,
        timer: 2200,
        showConfirmButton: false,
        customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
    });
}
