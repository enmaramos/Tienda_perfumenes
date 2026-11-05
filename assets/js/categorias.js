/**
 * categorias.js - Gestión del Módulo de Categorías (Maison Rose Theme)
 * Soporta creación, edición, cambio de estado (auditoría limpia), filtros y exportación a Excel.
 */

document.addEventListener("DOMContentLoaded", function () {
    initModalesCategorias();
    initAccionesCategorias();
    initBuscadorEnVivo();
});

/* ==========================================================================
   1. CONTROLADORES DE MODALES (CREAR Y EDITAR)
   ========================================================================== */
function initModalesCategorias() {
    const modalCrear = document.getElementById("modal-categoria");
    const modalEditar = document.getElementById("modal-editar-categoria");

    const btnAbrirCrear = document.getElementById("abrir-modal-categoria");
    const btnCerrarCrear = document.getElementById("cerrar-modal-categoria");
    const btnCerrarCrearX = document.getElementById("cerrar-modal-x");

    const btnCerrarEditar = document.getElementById("cerrar-modal-editar-categoria");
    const btnCerrarEditarX = document.getElementById("cerrar-modal-editar-x");

    // Abrir Modal Crear
    btnAbrirCrear?.addEventListener("click", () => {
        document.getElementById("form-categoria")?.reset();
        modalCrear?.classList.remove("hidden");
        modalCrear?.classList.add("flex");
        document.getElementById("nombre-categoria")?.focus();
    });

    // Cerrar Modal Crear
    const cerrarCrear = () => {
        modalCrear?.classList.add("hidden");
        modalCrear?.classList.remove("flex");
    };
    btnCerrarCrear?.addEventListener("click", cerrarCrear);
    btnCerrarCrearX?.addEventListener("click", cerrarCrear);

    // Cerrar Modal Editar
    const cerrarEditar = () => {
        modalEditar?.classList.add("hidden");
        modalEditar?.classList.remove("flex");
    };
    btnCerrarEditar?.addEventListener("click", cerrarEditar);
    btnCerrarEditarX?.addEventListener("click", cerrarEditar);

    // Cerrar al presionar Escape o clic fuera del contenedor
    window.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
            cerrarCrear();
            cerrarEditar();
        }
    });

    // Los modales solo se cierran con sus botones específicos (X y Cancelar)
}

/* ==========================================================================
   2. ACCIONES CRUD (GUARDAR, EDITAR, CAMBIAR ESTADO)
   ========================================================================== */
function initAccionesCategorias() {
    const modalCrear = document.getElementById("modal-categoria");
    const modalEditar = document.getElementById("modal-editar-categoria");

    // A) GUARDAR NUEVA CATEGORÍA
    const btnGuardar = document.getElementById("guardar-categoria");
    btnGuardar?.addEventListener("click", function () {
        const nombre = document.getElementById("nombre-categoria")?.value.trim();
        const descripcion = document.getElementById("descripcion-categoria")?.value.trim();

        if (!nombre) {
            Swal.fire({
                icon: "warning",
                title: "Campo requerido",
                text: "Por favor ingresa el nombre de la categoría.",
                confirmButtonColor: "#e11d48",
                customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
            });
            document.getElementById("nombre-categoria")?.focus();
            return;
        }

        const formData = new URLSearchParams();
        formData.append("accion", "guardar");
        formData.append("nombre", nombre);
        formData.append("descripcion", descripcion);

        btnGuardar.disabled = true;
        btnGuardar.classList.add("opacity-50", "cursor-not-allowed");

        fetch("../../controllers/crud_categorias.php", {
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
                    title: "¡Categoría Guardada!",
                    text: data.mensaje || "La categoría fue registrada con éxito.",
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
                    text: data.mensaje || "Ocurrió un error inesperado.",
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
                text: "No se pudo comunicar con el servidor.",
                confirmButtonColor: "#e11d48"
            });
        });
    });

    // B) ABRIR MODAL EDITAR CON DATOS
    document.addEventListener("click", function (e) {
        const btnEdit = e.target.closest(".editar-categoria");
        if (!btnEdit) return;

        const id = btnEdit.dataset.id;
        const nombre = btnEdit.dataset.nombre || "";
        const descripcion = btnEdit.dataset.descripcion || "";

        document.getElementById("editar-id-categoria").value = id;
        document.getElementById("editar-nombre-categoria").value = nombre;
        document.getElementById("editar-descripcion-categoria").value = descripcion;

        modalEditar?.classList.remove("hidden");
        modalEditar?.classList.add("flex");
        document.getElementById("editar-nombre-categoria")?.focus();
    });

    // C) ACTUALIZAR CATEGORÍA
    const btnActualizar = document.getElementById("actualizar-categoria");
    btnActualizar?.addEventListener("click", function () {
        const id = document.getElementById("editar-id-categoria")?.value;
        const nombre = document.getElementById("editar-nombre-categoria")?.value.trim();
        const descripcion = document.getElementById("editar-descripcion-categoria")?.value.trim();

        if (!id || !nombre) {
            Swal.fire({
                icon: "warning",
                title: "Campo requerido",
                text: "El nombre de la categoría es obligatorio.",
                confirmButtonColor: "#e11d48",
                customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
            });
            return;
        }

        const formData = new URLSearchParams();
        formData.append("accion", "editar");
        formData.append("id", id);
        formData.append("nombre", nombre);
        formData.append("descripcion", descripcion);

        btnActualizar.disabled = true;
        btnActualizar.classList.add("opacity-50", "cursor-not-allowed");

        fetch("../../controllers/crud_categorias.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btnActualizar.disabled = false;
            btnActualizar.classList.remove("opacity-50", "cursor-not-allowed");

            if (data.success) {
                Swal.fire({
                    icon: "success",
                    title: "¡Categoría Actualizada!",
                    text: data.mensaje || "Los cambios se guardaron exitosamente.",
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
                    text: data.mensaje || "No se pudo actualizar la categoría.",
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

    // D) CAMBIAR ESTADO (DAR DE BAJA O REACTIVAR)
    document.addEventListener("click", function (e) {
        const btnEliminar = e.target.closest(".eliminar-categoria");
        if (!btnEliminar) return;

        const id = btnEliminar.dataset.id;
        const nombre = btnEliminar.dataset.nombre || "esta categoría";
        const estadoActual = parseInt(btnEliminar.dataset.estado || "1");

        const esBaja = (estadoActual === 1);
        const accionTexto = esBaja ? "dar de baja" : "reactivar";
        const confirmBtnTexto = esBaja ? "Sí, dar de baja" : "Sí, reactivar";

        Swal.fire({
            title: esBaja ? `¿Dar de baja ${nombre}?` : `¿Reactivar ${nombre}?`,
            text: esBaja 
                ? "La categoría quedará inactiva y no se mostrará como opción para nuevos productos." 
                : "La categoría volverá a estar activa y disponible en todo el sistema.",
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

            fetch("../../controllers/crud_categorias.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: "success",
                        title: data.titulo || "Operación exitosa",
                        text: data.mensaje || "El estado de la categoría fue modificado.",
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
    const inputBuscar = document.getElementById("buscar-categoria");
    const tabla = document.getElementById("tabla-categorias");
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
                // Si es la fila de estado vacío, ignorarla en búsqueda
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
            document.getElementById("form-filtros-categorias")?.submit();
        }
    });
}

/* ==========================================================================
   4. EXPORTACIÓN A EXCEL USANDO SHEETJS
   ========================================================================== */
function exportarCategoriasExcel() {
    Swal.fire({
        title: 'Exportar Categorías a Excel',
        html: `
            <div class="text-left space-y-3 pt-2">
                <p class="text-xs text-zinc-500 mb-3">Selecciona el alcance del reporte que deseas generar:</p>
                
                <!-- Opción 1: Todas las Categorías -->
                <label class="flex items-center gap-3 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <input type="radio" name="tipo_export_cat" value="todos" checked class="accent-rose-600 w-4 h-4">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir">🏷️ Exportar Todas las Categorías</span>
                        <span class="block text-[10px] text-zinc-500">Incluye todas las familias olfativas activas e inactivas.</span>
                    </div>
                </label>

                <!-- Opción 2: Solo Activas -->
                <label class="flex items-center gap-3 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <input type="radio" name="tipo_export_cat" value="activas" class="accent-rose-600 w-4 h-4">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir">✅ Solo Categorías Activas</span>
                        <span class="block text-[10px] text-zinc-500">Filtra únicamente las categorías actualmente en catálogo.</span>
                    </div>
                </label>

                <!-- Opción 3: Solo Inactivas -->
                <label class="flex items-center gap-3 p-3.5 rounded-2xl bg-rose-50/50 border border-rose-200 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <input type="radio" name="tipo_export_cat" value="inactivas" class="accent-rose-600 w-4 h-4">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir">⏸️ Solo Categorías Inactivas</span>
                        <span class="block text-[10px] text-zinc-500">Categorías dadas de baja temporalmente.</span>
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
            const radio = document.querySelector('input[name="tipo_export_cat"]:checked');
            return radio ? radio.value : 'todos';
        }
    }).then((result) => {
        if (!result.isConfirmed) return;
        generarExcelCategorias(result.value);
    });
}

function generarExcelCategorias(modo) {
    if (typeof XLSX === "undefined") {
        Swal.fire({
            icon: "error",
            title: "Librería no cargada",
            text: "No se pudo cargar la herramienta de exportación a Excel.",
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    const tabla = document.getElementById("tabla-categorias");
    if (!tabla) {
        Swal.fire({
            icon: "error",
            title: "Error",
            text: "No se encontró la tabla de categorías.",
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    const datosExportar = [];
    const filas = tabla.querySelectorAll("tbody tr");

    filas.forEach(fila => {
        if (fila.querySelector("td[colspan]")) return;

        const id = fila.dataset.id || "";
        const nombre = fila.dataset.nombre || fila.querySelector("td:nth-child(2)")?.innerText.trim();
        const descripcion = fila.dataset.descripcion || fila.querySelector("td:nth-child(3)")?.innerText.trim();
        const totalProds = fila.querySelector("td:nth-child(4)")?.innerText.trim();
        const estado = (fila.dataset.estado === "1") ? "Activa" : "Inactiva";

        // Filtrado según el modal
        if (modo === "activas" && estado !== "Activa") return;
        if (modo === "inactivas" && estado !== "Inactiva") return;

        datosExportar.push({
            "ID Categoría": id,
            "Familia Olfativa / Categoría": nombre,
            "Descripción": descripcion,
            "Perfumes Asociados": totalProds,
            "Estado": estado
        });
    });

    if (datosExportar.length === 0) {
        Swal.fire({
            icon: "info",
            title: "Sin registros",
            text: "No hay categorías para exportar con el filtro seleccionado.",
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    // Crear libro de trabajo Excel
    const hoja = XLSX.utils.json_to_sheet(datosExportar);

    // Ajustar ancho de columnas automáticamente
    hoja['!cols'] = [
        { wch: 14 },
        { wch: 35 },
        { wch: 50 },
        { wch: 20 },
        { wch: 15 }
    ];

    const libro = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(libro, hoja, "Categorias");

    const fechaHoy = new Date().toISOString().slice(0, 10);
    const nombreArchivo = `Categorias_Garagon_${modo}_${fechaHoy}.xlsx`;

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
