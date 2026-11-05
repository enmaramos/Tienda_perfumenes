/**
 * proveedores.js - Gestión del Módulo de Proveedores (Maison Rose Theme)
 * Soporta creación con logo, edición, visualización, cambio de estado (auditoría limpia), filtros y exportación a Excel.
 */

document.addEventListener("DOMContentLoaded", function () {
    initModalesProveedores();
    initAccionesProveedores();
    initBuscadorEnVivo();
});

/* ==========================================================================
   1. CONTROLADORES DE MODALES (CREAR, EDITAR Y VER DETALLES)
   ========================================================================== */
function initModalesProveedores() {
    const modalCrear = document.getElementById("modal-proveedor");
    const modalEditar = document.getElementById("modal-editar-proveedor");
    const modalVer = document.getElementById("modal-ver-proveedor");

    const btnAbrirCrear = document.getElementById("abrir-modal-proveedor");
    const btnCerrarCrear = document.getElementById("cerrar-modal-proveedor");
    const btnCerrarCrearX = document.getElementById("cerrar-modal-x");

    const btnCerrarEditar = document.getElementById("cerrar-modal-editar-proveedor");
    const btnCerrarEditarX = document.getElementById("cerrar-modal-editar-x");

    const btnCerrarVer = document.getElementById("cerrar-modal-ver");
    const btnCerrarVerX = document.getElementById("cerrar-modal-ver-x");

    // Selectores de imagen Crear
    const btnSubirCrear = document.getElementById("btn-seleccionar-logo-crear");
    const inputImgCrear = document.getElementById("crear-imagen");
    const previewContainerCrear = document.getElementById("crear-preview-container");
    const previewImgCrear = document.getElementById("crear-preview-img");
    const iconoCamaraCrear = document.getElementById("crear-icono-camara");

    // Selectores de imagen Editar
    const btnSubirEditar = document.getElementById("btn-seleccionar-logo-editar");
    const inputImgEditar = document.getElementById("editar-imagen");
    const previewContainerEditar = document.getElementById("editar-preview-container");
    const previewImgEditar = document.getElementById("editar-preview-img");
    const iconoCamaraEditar = document.getElementById("editar-icono-camara");

    // Subir imagen en Crear
    const activarInputCrear = () => inputImgCrear?.click();
    btnSubirCrear?.addEventListener("click", activarInputCrear);
    previewContainerCrear?.addEventListener("click", activarInputCrear);

    inputImgCrear?.addEventListener("change", function (e) {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            if (previewImgCrear) {
                previewImgCrear.src = ev.target.result;
                previewImgCrear.classList.remove("hidden");
            }
            if (iconoCamaraCrear) iconoCamaraCrear.classList.add("hidden");
        };
        reader.readAsDataURL(file);
    });

    // Subir imagen en Editar
    const activarInputEditar = () => inputImgEditar?.click();
    btnSubirEditar?.addEventListener("click", activarInputEditar);
    previewContainerEditar?.addEventListener("click", activarInputEditar);

    inputImgEditar?.addEventListener("change", function (e) {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            if (previewImgEditar) {
                previewImgEditar.src = ev.target.result;
                previewImgEditar.classList.remove("hidden");
            }
            if (iconoCamaraEditar) iconoCamaraEditar.classList.add("hidden");
        };
        reader.readAsDataURL(file);
    });

    // Abrir Modal Crear
    btnAbrirCrear?.addEventListener("click", () => {
        document.getElementById("form-proveedor")?.reset();
        if (previewImgCrear) {
            previewImgCrear.src = "";
            previewImgCrear.classList.add("hidden");
        }
        if (iconoCamaraCrear) iconoCamaraCrear.classList.remove("hidden");
        modalCrear?.classList.remove("hidden");
        modalCrear?.classList.add("flex");
        document.getElementById("crear-nombre")?.focus();
    });

    // Funciones de cierre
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

    // Cerrar al presionar Escape o clic fuera
    window.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
            cerrarCrear();
            cerrarEditar();
            cerrarVer();
        }
    });

    // Los modales solo se cierran con sus botones específicos (X y Cancelar)
}

/* ==========================================================================
   2. ACCIONES CRUD (GUARDAR, EDITAR, VER, CAMBIAR ESTADO)
   ========================================================================== */
function initAccionesProveedores() {
    const modalCrear = document.getElementById("modal-proveedor");
    const modalEditar = document.getElementById("modal-editar-proveedor");
    const modalVer = document.getElementById("modal-ver-proveedor");

    // A) GUARDAR NUEVO PROVEEDOR
    const btnGuardar = document.getElementById("guardar-proveedor");
    btnGuardar?.addEventListener("click", function () {
        const nombre = document.getElementById("crear-nombre")?.value.trim();
        const contacto = document.getElementById("crear-contacto")?.value.trim();
        const telefono = document.getElementById("crear-telefono")?.value.trim();
        const email = document.getElementById("crear-email")?.value.trim();
        const direccion = document.getElementById("crear-direccion")?.value.trim();
        const notas = document.getElementById("crear-notas")?.value.trim();
        const inputImg = document.getElementById("crear-imagen");

        if (!nombre) {
            Swal.fire({
                icon: "warning",
                title: "Campo requerido",
                text: "Por favor ingresa el nombre de la empresa proveedora.",
                confirmButtonColor: "#e11d48",
                customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
            });
            document.getElementById("crear-nombre")?.focus();
            return;
        }

        const formData = new FormData();
        formData.append("accion", "guardar");
        formData.append("nombre_empresa", nombre);
        formData.append("contacto_nombre", contacto);
        formData.append("telefono", telefono);
        formData.append("email", email);
        formData.append("direccion", direccion);
        formData.append("notas", notas);

        if (inputImg && inputImg.files.length > 0) {
            formData.append("imagen", inputImg.files[0]);
        }

        btnGuardar.disabled = true;
        btnGuardar.classList.add("opacity-50", "cursor-not-allowed");

        fetch("../../controllers/crud_proveedor.php", {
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
                    title: "¡Proveedor Guardado!",
                    text: data.mensaje || "El proveedor fue registrado con éxito.",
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
                    title: "No se pudo registrar",
                    text: data.mensaje || "Ocurrió un error al procesar el proveedor.",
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
        const btnEdit = e.target.closest(".editar-proveedor");
        if (!btnEdit) return;

        const fila = btnEdit.closest("tr");
        if (!fila) return;

        const id = fila.dataset.id;
        const nombre = fila.dataset.nombre || "";
        const contacto = fila.dataset.contacto || "";
        const telefono = fila.dataset.telefono || "";
        const email = fila.dataset.email || "";
        const direccion = fila.dataset.direccion || "";
        const notas = fila.dataset.notas || "";
        const imagenUrl = fila.dataset.imagen || "";

        document.getElementById("editar-id").value = id;
        document.getElementById("editar-nombre").value = nombre;
        document.getElementById("editar-contacto").value = contacto;
        document.getElementById("editar-telefono").value = telefono;
        document.getElementById("editar-email").value = email;
        document.getElementById("editar-direccion").value = direccion;
        document.getElementById("editar-notas").value = notas;

        // Reset file input
        const fileInput = document.getElementById("editar-imagen");
        if (fileInput) fileInput.value = "";

        // Preview imagen
        const previewImg = document.getElementById("editar-preview-img");
        const iconoCamara = document.getElementById("editar-icono-camara");

        if (imagenUrl) {
            previewImg.src = imagenUrl;
            previewImg.classList.remove("hidden");
            iconoCamara?.classList.add("hidden");
        } else {
            previewImg.src = "";
            previewImg.classList.add("hidden");
            iconoCamara?.classList.remove("hidden");
        }

        modalEditar?.classList.remove("hidden");
        modalEditar?.classList.add("flex");
        document.getElementById("editar-nombre")?.focus();
    });

    // C) ACTUALIZAR PROVEEDOR
    const btnActualizar = document.getElementById("actualizar-proveedor");
    btnActualizar?.addEventListener("click", function () {
        const id = document.getElementById("editar-id")?.value;
        const nombre = document.getElementById("editar-nombre")?.value.trim();
        const contacto = document.getElementById("editar-contacto")?.value.trim();
        const telefono = document.getElementById("editar-telefono")?.value.trim();
        const email = document.getElementById("editar-email")?.value.trim();
        const direccion = document.getElementById("editar-direccion")?.value.trim();
        const notas = document.getElementById("editar-notas")?.value.trim();
        const inputImg = document.getElementById("editar-imagen");

        if (!id || !nombre) {
            Swal.fire({
                icon: "warning",
                title: "Campo requerido",
                text: "El nombre de la empresa proveedora es obligatorio.",
                confirmButtonColor: "#e11d48",
                customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
            });
            return;
        }

        const formData = new FormData();
        formData.append("accion", "editar");
        formData.append("id", id);
        formData.append("nombre_empresa", nombre);
        formData.append("contacto_nombre", contacto);
        formData.append("telefono", telefono);
        formData.append("email", email);
        formData.append("direccion", direccion);
        formData.append("notas", notas);

        if (inputImg && inputImg.files.length > 0) {
            formData.append("imagen", inputImg.files[0]);
        }

        btnActualizar.disabled = true;
        btnActualizar.classList.add("opacity-50", "cursor-not-allowed");

        fetch("../../controllers/crud_proveedor.php", {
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
                    title: "¡Proveedor Actualizado!",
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
                    text: data.mensaje || "No se pudo actualizar el proveedor.",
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

    // D) VER DETALLES DE PROVEEDOR
    document.addEventListener("click", function (e) {
        const btnVer = e.target.closest(".ver-proveedor");
        if (!btnVer) return;

        const fila = btnVer.closest("tr");
        if (!fila) return;

        const nombre = fila.dataset.nombre || "";
        const contacto = fila.dataset.contacto || "No registrado";
        const telefono = fila.dataset.telefono || "Sin teléfono registrado";
        const email = fila.dataset.email || "Sin correo registrado";
        const direccion = fila.dataset.direccion || "Sin dirección registrada";
        const notas = fila.dataset.notas || "Sin notas comerciales registradas";
        const imagenUrl = fila.dataset.imagen || "";
        const estado = fila.dataset.estado;

        document.getElementById("ver-proveedor-nombre").textContent = nombre;
        document.getElementById("ver-proveedor-contacto").textContent = contacto;
        document.getElementById("ver-proveedor-telefono").textContent = telefono;
        document.getElementById("ver-proveedor-email").textContent = email;
        document.getElementById("ver-proveedor-direccion").textContent = direccion;
        document.getElementById("ver-proveedor-notas").textContent = notas;

        // Imagen
        const verImg = document.getElementById("ver-proveedor-imagen");
        const verSinImg = document.getElementById("ver-proveedor-sin-imagen");
        if (imagenUrl) {
            verImg.src = imagenUrl;
            verImg.classList.remove("hidden");
            verSinImg?.classList.add("hidden");
        } else {
            verImg.src = "";
            verImg.classList.add("hidden");
            verSinImg?.classList.remove("hidden");
        }

        // Badge Estado
        const badgeEstado = document.getElementById("ver-proveedor-estado-badge");
        if (estado === "1") {
            badgeEstado.className = "mt-1 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200";
            badgeEstado.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Proveedor Activo';
        } else {
            badgeEstado.className = "mt-1 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-zinc-100 text-zinc-600 border border-zinc-200";
            badgeEstado.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-zinc-400"></span> Proveedor Inactivo';
        }

        modalVer?.classList.remove("hidden");
        modalVer?.classList.add("flex");
    });

    // E) CAMBIAR ESTADO (DAR DE BAJA O REACTIVAR)
    document.addEventListener("click", function (e) {
        const btnEliminar = e.target.closest(".eliminar-proveedor");
        if (!btnEliminar) return;

        const fila = btnEliminar.closest("tr");
        if (!fila) return;

        const id = fila.dataset.id;
        const nombre = fila.dataset.nombre || "este proveedor";
        const estadoActual = parseInt(fila.dataset.estado || "1");

        const esBaja = (estadoActual === 1);
        const accionTexto = esBaja ? "dar de baja" : "reactivar";
        const confirmBtnTexto = esBaja ? "Sí, dar de baja" : "Sí, reactivar";

        Swal.fire({
            title: esBaja ? `¿Dar de baja a ${nombre}?` : `¿Reactivar a ${nombre}?`,
            text: esBaja 
                ? "El proveedor quedará inactivo y no se podrá asociar a nuevas órdenes de compra." 
                : "El proveedor volverá a estar activo y disponible en el módulo de compras e inventario.",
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

            fetch("../../controllers/crud_proveedor.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success || data.ok) {
                    Swal.fire({
                        icon: "success",
                        title: data.titulo || "Operación exitosa",
                        text: data.mensaje || "El estado del proveedor fue modificado.",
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
   3. BUSCADOR EN VIVO Y CONTROL DE FILTROS
   ========================================================================== */
function initBuscadorEnVivo() {
    const inputBuscar = document.getElementById("buscar-proveedor");
    const tabla = document.getElementById("tabla-proveedores");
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
            document.getElementById("form-filtros-proveedores")?.submit();
        }
    });
}

/* ==========================================================================
   4. EXPORTACIÓN A EXCEL USANDO SHEETJS
   ========================================================================== */
function exportarProveedoresExcel() {
    Swal.fire({
        title: 'Exportar Proveedores a Excel',
        html: `
            <div class="text-left space-y-3 pt-2">
                <p class="text-xs text-zinc-500 mb-3">Selecciona el alcance del reporte que deseas generar:</p>
                
                <!-- Opción 1: Todos los Proveedores -->
                <label class="flex items-center gap-3 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <input type="radio" name="tipo_export_prov" value="todos" checked class="accent-rose-600 w-4 h-4">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir">🏢 Exportar Todos los Proveedores</span>
                        <span class="block text-[10px] text-zinc-500">Incluye todas las casas y mayoristas activos e inactivos.</span>
                    </div>
                </label>

                <!-- Opción 2: Solo Activos -->
                <label class="flex items-center gap-3 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <input type="radio" name="tipo_export_prov" value="activos" class="accent-rose-600 w-4 h-4">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir">✅ Solo Proveedores Activos</span>
                        <span class="block text-[10px] text-zinc-500">Filtra únicamente las casas con operaciones vigentes.</span>
                    </div>
                </label>

                <!-- Opción 3: Solo Inactivos -->
                <label class="flex items-center gap-3 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <input type="radio" name="tipo_export_prov" value="inactivos" class="accent-rose-600 w-4 h-4">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir">⏸️ Solo Proveedores Inactivos</span>
                        <span class="block text-[10px] text-zinc-500">Proveedores dados de baja o pausados.</span>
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
            const radio = document.querySelector('input[name="tipo_export_prov"]:checked');
            return radio ? radio.value : 'todos';
        }
    }).then((result) => {
        if (!result.isConfirmed) return;
        generarExcelProveedores(result.value);
    });
}

function generarExcelProveedores(modo) {
    if (typeof XLSX === "undefined") {
        Swal.fire({
            icon: "error",
            title: "Librería no cargada",
            text: "No se pudo cargar la herramienta de exportación a Excel.",
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    const tabla = document.getElementById("tabla-proveedores");
    if (!tabla) {
        Swal.fire({
            icon: "error",
            title: "Error",
            text: "No se encontró la tabla de proveedores.",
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
        const contacto = fila.dataset.contacto || "";
        const telefono = fila.dataset.telefono || "";
        const email = fila.dataset.email || "";
        const direccion = fila.dataset.direccion || "";
        const notas = fila.dataset.notas || "";
        const totalProds = fila.querySelector("td:nth-child(6) span:first-child")?.innerText.trim() || "";
        const totalCompras = fila.querySelector("td:nth-child(6) span:last-child")?.innerText.trim() || "";
        const estado = (fila.dataset.estado === "1") ? "Activo" : "Inactivo";

        // Filtrado según el modal
        if (modo === "activos" && estado !== "Activo") return;
        if (modo === "inactivas" && estado !== "Inactivo") return;

        datosExportar.push({
            "ID Proveedor": id,
            "Empresa / Casa Perfumista": nombre,
            "Contacto Principal": contacto,
            "Teléfono": telefono,
            "Correo Electrónico": email,
            "Dirección / Sede": direccion,
            "Notas Comerciales": notas,
            "Perfumes Asociados": totalProds,
            "Órdenes de Compra": totalCompras,
            "Estado": estado
        });
    });

    if (datosExportar.length === 0) {
        Swal.fire({
            icon: "info",
            title: "Sin registros",
            text: "No hay proveedores para exportar con el filtro seleccionado.",
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    // Crear libro de trabajo Excel
    const hoja = XLSX.utils.json_to_sheet(datosExportar);

    // Ajustar ancho de columnas automáticamente
    hoja['!cols'] = [
        { wch: 12 },
        { wch: 35 },
        { wch: 25 },
        { wch: 18 },
        { wch: 28 },
        { wch: 35 },
        { wch: 30 },
        { wch: 20 },
        { wch: 20 },
        { wch: 14 }
    ];

    const libro = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(libro, hoja, "Proveedores");

    const fechaHoy = new Date().toISOString().slice(0, 10);
    const nombreArchivo = `Proveedores_Garagon_${modo}_${fechaHoy}.xlsx`;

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
