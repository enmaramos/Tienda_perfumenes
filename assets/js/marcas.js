/**
 * marcas.js - Gestión del Módulo de Marcas de Perfumes (Maison Rose Theme)
 * Soporta creación, edición, cambio de estado (auditoría limpia), filtros y exportación a Excel.
 */

document.addEventListener("DOMContentLoaded", function () {
    initModalesMarcas();
    initAccionesMarcas();
    initBuscadorEnVivoMarcas();
});

/* ==========================================================================
   1. CONTROLADORES DE MODALES (CREAR Y EDITAR)
   ========================================================================== */
function initModalesMarcas() {
    const modalCrear = document.getElementById("modal-marca");
    const modalEditar = document.getElementById("modal-editar-marca");

    const btnAbrirCrear = document.getElementById("abrir-modal-marca");
    const btnCerrarCrear = document.getElementById("cerrar-modal-marca");
    const btnCerrarCrearX = document.getElementById("cerrar-modal-x");

    const btnCerrarEditar = document.getElementById("cerrar-modal-editar-marca");
    const btnCerrarEditarX = document.getElementById("cerrar-modal-editar-x");

    // Abrir Modal Crear
    btnAbrirCrear?.addEventListener("click", () => {
        document.getElementById("form-marca")?.reset();
        modalCrear?.classList.remove("hidden");
        modalCrear?.classList.add("flex");
        document.getElementById("nombre-marca")?.focus();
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

    // Cerrar al presionar Escape
    window.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
            cerrarCrear();
            cerrarEditar();
        }
    });
}

/* ==========================================================================
   2. ACCIONES CRUD (GUARDAR, EDITAR, CAMBIAR ESTADO)
   ========================================================================== */
function initAccionesMarcas() {
    const modalCrear = document.getElementById("modal-marca");
    const modalEditar = document.getElementById("modal-editar-marca");

    // A) GUARDAR NUEVA MARCA
    const btnGuardar = document.getElementById("guardar-marca");
    btnGuardar?.addEventListener("click", function () {
        const nombre = document.getElementById("nombre-marca")?.value.trim();
        const descripcion = document.getElementById("descripcion-marca")?.value.trim();

        if (!nombre) {
            Swal.fire({
                icon: "warning",
                title: "Campo requerido",
                text: "Por favor ingresa el nombre de la marca.",
                confirmButtonColor: "#e11d48",
                customClass: { popup: 'rounded-3xl border border-rose-200 shadow-2xl' }
            });
            document.getElementById("nombre-marca")?.focus();
            return;
        }

        const formData = new URLSearchParams();
        formData.append("accion", "guardar");
        formData.append("nombre", nombre);
        formData.append("descripcion", descripcion);

        btnGuardar.disabled = true;
        btnGuardar.classList.add("opacity-50", "cursor-not-allowed");

        fetch("../../controllers/crud_marcas.php", {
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
                    title: "¡Marca Guardada!",
                    text: data.mensaje || "La marca fue registrada con éxito.",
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
        const btnEdit = e.target.closest(".editar-marca");
        if (!btnEdit) return;

        const id = btnEdit.dataset.id;
        const nombre = btnEdit.dataset.nombre || "";
        const descripcion = btnEdit.dataset.descripcion || "";

        document.getElementById("editar-id-marca").value = id;
        document.getElementById("editar-nombre-marca").value = nombre;
        document.getElementById("editar-descripcion-marca").value = descripcion;

        modalEditar?.classList.remove("hidden");
        modalEditar?.classList.add("flex");
        document.getElementById("editar-nombre-marca")?.focus();
    });

    // C) ACTUALIZAR MARCA
    const btnActualizar = document.getElementById("actualizar-marca");
    btnActualizar?.addEventListener("click", function () {
        const id = document.getElementById("editar-id-marca")?.value;
        const nombre = document.getElementById("editar-nombre-marca")?.value.trim();
        const descripcion = document.getElementById("editar-descripcion-marca")?.value.trim();

        if (!id || !nombre) {
            Swal.fire({
                icon: "warning",
                title: "Campo requerido",
                text: "El nombre de la marca es obligatorio.",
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

        fetch("../../controllers/crud_marcas.php", {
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
                    title: "¡Marca Actualizada!",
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
                    text: data.mensaje || "No se pudo actualizar la marca.",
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
        const btnEliminar = e.target.closest(".eliminar-marca");
        if (!btnEliminar) return;

        const id = btnEliminar.dataset.id;
        const nombre = btnEliminar.dataset.nombre || "esta marca";
        const estadoActual = parseInt(btnEliminar.dataset.estado || "1");

        const esBaja = (estadoActual === 1);
        const accionTexto = esBaja ? "dar de baja" : "reactivar";
        const confirmBtnTexto = esBaja ? "Sí, dar de baja" : "Sí, reactivar";

        Swal.fire({
            title: esBaja ? `¿Dar de baja a ${nombre}?` : `¿Reactivar ${nombre}?`,
            text: esBaja 
                ? "La marca quedará inactiva y no se mostrará como opción para nuevos productos." 
                : "La marca volverá a estar activa y disponible en todo el sistema.",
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

            fetch("../../controllers/crud_marcas.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: "success",
                        title: data.titulo || "Operación exitosa",
                        text: data.mensaje || "El estado de la marca fue modificado.",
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
function initBuscadorEnVivoMarcas() {
    const inputBuscar = document.getElementById("buscar-marca");
    const selectEstado = document.getElementById("filtro-estado-marca");
    const tablaCuerpo = document.getElementById("tabla-marcas-cuerpo");

    let debounceTimer = null;

    function ejecutarBusqueda() {
        const buscar = inputBuscar ? inputBuscar.value.trim() : "";
        const estado = selectEstado ? selectEstado.value : "todos";

        const formData = new URLSearchParams();
        formData.append("accion", "buscar");
        formData.append("buscar", buscar);
        formData.append("estado", estado);

        fetch("../../controllers/crud_marcas.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success || !tablaCuerpo) return;

            if (data.marcas.length === 0) {
                tablaCuerpo.innerHTML = `
                    <tr>
                        <td colspan="5" class="py-12 text-center text-rose-400">
                            <i class="ph-duotone ph-tag-chevron text-4xl block mb-2 opacity-50"></i>
                            <p class="font-serif italic text-base">No se encontraron marcas de perfumes</p>
                        </td>
                    </tr>
                `;
                return;
            }

            tablaCuerpo.innerHTML = data.marcas.map(m => {
                const esActivo = parseInt(m.activo) === 1;
                const badgeEstado = esActivo
                    ? `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                           <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span> Activo
                       </span>`
                    : `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                           <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span> Inactivo
                       </span>`;

                return `
                    <tr class="hover:bg-rose-50/40 transition-colors border-b border-rose-100">
                        <td class="py-4 px-6 font-bold text-noir text-sm">${m.nombre}</td>
                        <td class="py-4 px-6 text-xs text-zinc-600 max-w-xs truncate" title="${m.descripcion || ''}">${m.descripcion || '<span class="italic text-zinc-400">Sin descripción</span>'}</td>
                        <td class="py-4 px-6 text-center">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-extrabold bg-rose-50 text-rose-700 border border-rose-200/80">
                                ${m.total_productos}
                            </span>
                        </td>
                        <td class="py-4 px-6 text-center">${badgeEstado}</td>
                        <td class="py-4 px-6 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <button type="button"
                                        data-id="${m.id}"
                                        data-nombre="${m.nombre}"
                                        data-descripcion="${m.descripcion || ''}"
                                        class="editar-marca p-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 transition-colors cursor-pointer"
                                        title="Editar marca">
                                    <i class="ph-bold ph-pencil-simple text-sm"></i>
                                </button>
                                <button type="button"
                                        data-id="${m.id}"
                                        data-nombre="${m.nombre}"
                                        data-estado="${m.activo}"
                                        class="eliminar-marca p-2 rounded-xl ${esActivo ? 'bg-red-50 text-red-600 hover:bg-red-100' : 'bg-emerald-50 text-emerald-600 hover:bg-emerald-100'} transition-colors cursor-pointer"
                                        title="${esActivo ? 'Desactivar marca' : 'Reactivar marca'}">
                                    <i class="ph-bold ${esActivo ? 'ph-trash' : 'ph-arrow-counter-clockwise'} text-sm"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join("");
        })
        .catch(err => console.error("Error al buscar marcas:", err));
    }

    inputBuscar?.addEventListener("input", () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(ejecutarBusqueda, 250);
    });

    selectEstado?.addEventListener("change", ejecutarBusqueda);
}
