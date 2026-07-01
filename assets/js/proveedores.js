// ===============================================================================================================================================
// ===============================================================Agregar PROVEEDOR=============================================================
// ===============================================================================================================================================


const modalProveedor =
    document.getElementById("modal-proveedor");

const abrirModal =
    document.getElementById("abrir-modal-proveedor");

const cerrarModal =
    document.getElementById("cerrar-modal-proveedor");

const fondo =
    document.getElementById("cerrar-modal-fondo");

const modalContenido =
    modalProveedor.querySelector("main");

const formulario =
    modalProveedor.querySelector("form");



// ---------- IMAGEN ----------

const selectorFoto =
    document.getElementById("abrir-selector-foto");

const inputImagen =
    document.getElementById("imagen-proveedor");

const preview =
    document.getElementById("preview-imagen");

const icono =
    document.getElementById("icono-camara");


// Abrir explorador
selectorFoto?.addEventListener("click", () => {

    inputImagen?.click();

});


// Mostrar preview
inputImagen?.addEventListener("change", (e) => {

    const archivo =
        e.target.files[0];

    if (!archivo)
        return;

    const lector =
        new FileReader();

    lector.onload =
        (ev) => {

            preview.src =
                ev.target.result;

            preview.classList.remove(
                "hidden"
            );

            icono.classList.add(
                "hidden"
            );

        };

    lector.readAsDataURL(
        archivo
    );

});




// ---------- ABRIR MODAL ----------

abrirModal?.addEventListener(
    "click",
    () => {

        modalProveedor.classList.remove(
            "hidden"
        );

        modalProveedor.classList.add(
            "flex"
        );

        modalProveedor.style.opacity =
            "";

        modalContenido.style.transform =
            "";

        modalContenido.style.opacity =
            "";

    });




// ---------- LIMPIAR ----------

function limpiarModal() {

    formulario?.reset();

    // limpiar imagen
    if (inputImagen) {

        inputImagen.value =
            "";

    }

    if (preview) {

        preview.src =
            "";

        preview.classList.add(
            "hidden"
        );

    }

    if (icono) {

        icono.classList.remove(
            "hidden"
        );

    }

}




// ---------- CERRAR ----------

function cerrar() {

    modalContenido.style.transform =
        "translateY(20px)";

    modalContenido.style.opacity =
        "0";

    modalProveedor.style.opacity =
        "0";

    setTimeout(() => {

        modalProveedor.classList.add(
            "hidden"
        );

        modalProveedor.classList.remove(
            "flex"
        );

        modalProveedor.style.opacity =
            "";

        modalContenido.style.transform =
            "";

        modalContenido.style.opacity =
            "";

        limpiarModal();

    }, 250);

}




// SOLO X
cerrarModal?.addEventListener(
    "click",
    cerrar
);


// SOLO CANCELAR
document
    .querySelectorAll(".cerrar-modal")
    .forEach(btn => {

        btn.addEventListener(
            "click",
            cerrar
        );

    });




// ---------- EFECTO INPUTS ----------

document
    .querySelectorAll(
        '#modal-proveedor input, #modal-proveedor select, #modal-proveedor textarea'
    )
    .forEach(input => {

        input.addEventListener(
            "focus",
            () => {

                const label =
                    input.parentElement
                        ?.querySelector("label");

                if (label)
                    label.style.color =
                        "#7b5455";

            }
        );


        input.addEventListener(
            "blur",
            () => {

                const label =
                    input.parentElement
                        ?.querySelector("label");

                if (label)
                    label.style.color =
                        "";

            }
        );

    });


const formGuardar =
    document.getElementById(
        "form-proveedor"
    );

formGuardar?.addEventListener(
    "submit",

    async (e) => {

        e.preventDefault();

        const boton =
            document.getElementById(
                "guardar-proveedor"
            );

        boton.disabled = true;

        boton.innerHTML =
            "Guardando...";


        const datos =
            new FormData(
                formGuardar
            );


        // imagen
        if (
            inputImagen &&
            inputImagen.files[0]
        ) {

            datos.append(
                "imagen",
                inputImagen.files[0]
            );

        }


        try {

            const respuesta =
                await fetch(
                    "../../controllers/crud_proveedor.php", {
                    method: "POST",
                    body: datos
                }
                );

            const texto =
                await respuesta.text();

            console.log(
                "RESPUESTA:",
                texto
            );

            const resultado =
                JSON.parse(
                    texto
                );


            if (
                resultado.ok
            ) {

                await Swal.fire({

                    icon: "success",

                    title: "Proveedor guardado",

                    text: resultado.mensaje,

                    confirmButtonColor: "#7b5455"

                });

                cerrar();

                // Recargar página
                location.reload();


            } else {

                await Swal.fire({

                    icon: "warning",

                    title: "Atención",

                    text: resultado.mensaje,

                    confirmButtonColor: "#7b5455"

                });

            }

        } catch (error) {

            console.log(error);

            await Swal.fire({

                icon: "error",

                title: "Error",

                text: error.message,

                confirmButtonColor: "#7b5455"

            });

        }

        boton.disabled = false;

        boton.innerHTML =
            "Guardar Proveedor";

    }

);




// ===============================================================================================================================================
// ===============================================================MODAL VER PROVEEDOR=============================================================
// ===============================================================================================================================================

const modalVerProveedor =
    document.getElementById("modal-ver-proveedor");

// =====================================================
// ABRIR MODAL Y CARGAR INFORMACIÓN DEL PROVEEDOR (CORREGIDO)
// =====================================================
document.addEventListener("click", function (e) {

    // Si el clic fue en Editar o Eliminar, salimos para que no se crucen los modales
    if (
        e.target.closest(".editar-proveedor") ||
        e.target.closest(".eliminar-proveedor")
    ) {
        return;
    }

    // Buscamos si el clic ocurrió dentro de una tarjeta (funciona con PHP nativo y con AJAX)
    const card = e.target.closest(".card-proveedor");
    
    if (card) {
        // ===============================================
        // DATOS DEL PROVEEDOR
        // ===============================================
        document.getElementById("view_proveedor_nombre").textContent =
            card.dataset.nombre || '';

        document.getElementById("view_proveedor_contacto").textContent =
            card.dataset.contacto || 'Sin contacto';

        document.getElementById("view_proveedor_telefono").textContent =
            card.dataset.telefono || 'N/A';

        document.getElementById("view_proveedor_email").textContent =
            card.dataset.email || 'N/A';

        document.getElementById("view_proveedor_direccion").textContent =
            card.dataset.direccion || 'No especificada';

        document.getElementById("view_proveedor_notas").textContent =
            card.dataset.notas || 'Sin notas';

        // ===============================================
        // IMAGEN DEL PROVEEDOR
        // ===============================================
        const imagenProveedor = document.getElementById("view_proveedor_imagen");
        const rutaImagen = card.dataset.imagen;

        if (rutaImagen && rutaImagen.trim() !== "") {
            // Evitamos duplicar la raíz si el backend ya la trae completa
            imagenProveedor.src = rutaImagen.startsWith("/Tienda_perfumenes/") || rutaImagen.startsWith("http")
                ? rutaImagen 
                : "/Tienda_perfumenes/" + rutaImagen;
        } else {
            imagenProveedor.src = "https://via.placeholder.com/400";
        }

        // ===============================================
        // MOSTRAR MODAL
        // ===============================================
        if (modalVerProveedor) {
            modalVerProveedor.classList.remove("hidden");
            modalVerProveedor.classList.add("flex");
        }
    }
});

// =====================================================
// CERRAR MODAL
// =====================================================
function cerrarModalVerProveedor() {
    if (modalVerProveedor) {
        modalVerProveedor.classList.remove("flex");
        modalVerProveedor.classList.add("hidden");
    }
}

// =====================================================
// EVENTOS PARA CERRAR
// =====================================================

// 1. BOTÓN X del encabezado
document
    .getElementById("cerrar-modal-ver-proveedor")
    ?.addEventListener("click", cerrarModalVerProveedor);

// 2. BOTÓN CERRAR DEL FOOTER
document
    .querySelector(".cerrar-modal-ver-proveedor")
    ?.addEventListener("click", cerrarModalVerProveedor);



// ===============================================================================================================================================
// ========================================================== MODAL EDITAR PROVEEDOR ============================================================
// ===============================================================================================================================================

const modalEditarProveedor =
    document.getElementById("modal-editar-proveedor");

const formEditarProveedor =
    document.getElementById("form-editar-proveedor");

const previewEditar =
    document.getElementById("editar-preview");

const iconoEditar =
    document.getElementById("editar-icono");

const inputImagenEditar =
    document.getElementById("editar-imagen");


// ======================================================================
// ABRIR MODAL EDITAR
// ======================================================================

document.addEventListener("click", function (e) {

    const boton = e.target.closest(".editar-proveedor");

    if (!boton) return;

    e.stopPropagation();

    // -------------------------
    // Llenar formulario
    // -------------------------

    document.getElementById("editar-id").value =
        boton.dataset.id;

    document.getElementById("editar-nombre").value =
        boton.dataset.nombre;

    document.getElementById("editar-contacto").value =
        boton.dataset.contacto;

    document.getElementById("editar-telefono").value =
        boton.dataset.telefono;

    document.getElementById("editar-email").value =
        boton.dataset.email;

    document.getElementById("editar-direccion").value =
        boton.dataset.direccion;

    document.getElementById("editar-notas").value =
        boton.dataset.notas;


    // -------------------------
    // Imagen
    // -------------------------

    if (boton.dataset.imagen !== "") {

        previewEditar.src =
            "/Tienda_perfumenes/" +
            boton.dataset.imagen;

        previewEditar.classList.remove("hidden");

        iconoEditar.classList.add("hidden");

    } else {

        previewEditar.src = "";

        previewEditar.classList.add("hidden");

        iconoEditar.classList.remove("hidden");

    }

    // -------------------------
    // Mostrar modal
    // -------------------------

    modalEditarProveedor.classList.remove("hidden");
    modalEditarProveedor.classList.add("flex");

});


// ======================================================================
// CERRAR MODAL EDITAR PROVEEDOR
// ======================================================================

function cerrarModalEditarProveedor() {
    const modalEditar = document.getElementById("modal-editar-proveedor");
    if (modalEditar) {
        modalEditar.classList.remove("flex");
        modalEditar.classList.add("hidden");
    }
}

// 1. Cierra con la equis (X) del encabezado
document
    .getElementById("cerrar-modal-editar")
    ?.addEventListener("click", cerrarModalEditarProveedor);

// 2. Cierra buscando estrictamente el botón Cancelar que está ADENTRO del modal de editar
document
    .querySelector("#modal-editar-proveedor .cerrar-modal")
    ?.addEventListener("click", cerrarModalEditarProveedor);


// ======================================================================
// CAMBIAR VISTA PREVIA
// ======================================================================

inputImagenEditar?.addEventListener("change", function (e) {

    const archivo = e.target.files[0];

    if (!archivo) return;

    const lector = new FileReader();

    lector.onload = function (evento) {

        previewEditar.src =
            evento.target.result;

        previewEditar.classList.remove("hidden");

        iconoEditar.classList.add("hidden");

    };

    lector.readAsDataURL(archivo);

});


// ======================================================================
// ACTUALIZAR PROVEEDOR
// ======================================================================

formEditarProveedor?.addEventListener("submit", async function (e) {

    e.preventDefault();

    const boton =
        document.getElementById("actualizar-proveedor");

    boton.disabled = true;
    boton.innerHTML = "Actualizando...";

    try {

        const datos = new FormData(this);

        const respuesta = await fetch(
            "../../controllers/crud_proveedor.php",
            {
                method: "POST",
                body: datos
            }
        );

        const resultado = await respuesta.json();

        if (resultado.ok) {

            await Swal.fire({

                icon: "success",

                title: "Proveedor actualizado",

                text: resultado.mensaje,

                confirmButtonColor: "#7b5455"

            });

            cerrarModalEditarProveedor();

            location.reload();

        } else {

            await Swal.fire({

                icon: "warning",

                title: "Atención",

                text: resultado.mensaje,

                confirmButtonColor: "#7b5455"

            });

        }

    } catch (error) {

        console.error(error);

        await Swal.fire({

            icon: "error",

            title: "Error",

            text: "No se pudo actualizar el proveedor",

            confirmButtonColor: "#7b5455"

        });

    }

    boton.disabled = false;
    boton.innerHTML = "Actualizar Proveedor";

});








// ===============================================================================================================================================
// ========================================================== CAMBIAR ESTADO PROVEEDOR =============================================================
// ===============================================================================================================================================
document.addEventListener(
    "click",
    async function (e) {

        const btn =
            e.target.closest(
                ".eliminar-proveedor"
            );

        if (!btn) return;

        const id =
            btn.dataset.id;

        const estado =
            btn.dataset.estado;

        const esActivo =
            estado == "1";

        const resultado =
            await Swal.fire({

                title: esActivo
                    ? "¿Dar de baja proveedor?"
                    : "¿Reactivar proveedor?",

                text: esActivo
                    ? "El proveedor dejará de estar activo, pero seguirá almacenado en el sistema."
                    : "El proveedor volverá a estar disponible en el sistema.",

                icon: "warning",

                showCancelButton: true,

                confirmButtonText: esActivo
                    ? "Sí, dar de baja"
                    : "Sí, reactivar",

                cancelButtonText:
                    "Cancelar",

                confirmButtonColor: esActivo
                    ? "#dc2626"
                    : "#16a34a",

                cancelButtonColor:
                    "#6b7280"

            });

        if (!resultado.isConfirmed) {
            return;
        }

        try {

            const datos =
                new FormData();

            datos.append(
                "accion",
                "cambiar_estado"
            );

            datos.append(
                "id",
                id
            );

            const respuesta =
                await fetch(
                    "../../controllers/crud_proveedor.php",
                    {
                        method: "POST",
                        body: datos
                    }
                );

            const json =
                await respuesta.json();

            if (json.ok) {

                await Swal.fire({

                    icon: "success",

                    title:
                        json.titulo,

                    text:
                        json.mensaje,

                    confirmButtonColor:
                        "#7b5455"

                });

                location.reload();

            } else {

                Swal.fire({

                    icon: "error",

                    title: "Error",

                    text:
                        json.mensaje

                });

            }

        } catch (error) {

            console.error(
                error
            );

            Swal.fire({

                icon: "error",

                title: "Error",

                text:
                    "No se pudo procesar la solicitud"

            });

        }

    }
);








// ===============================================================================================================================================
// ========================================================== BUSCAR PROVEEDOR AJAX =============================================================
// ===============================================================================================================================================
const inputBuscarProveedor =
    document.getElementById(
        "buscar-proveedor"
    );

const contenedorProveedores =
    document.getElementById(
        "contenedor-proveedores"
    );

let temporizadorProveedor;

inputBuscarProveedor?.addEventListener(
    "input",
    function () {

        clearTimeout(
            temporizadorProveedor
        );

        temporizadorProveedor =
            setTimeout(() => {

                buscarProveedores(
                    this.value.trim()
                );

            }, 300);

    }
);

function buscarProveedores(texto) {
    fetch("../../controllers/crud_proveedor.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "accion=buscar&buscar=" + encodeURIComponent(texto)
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) return;

        contenedorProveedores.innerHTML = "";

        if (data.proveedores.length === 0) {
            contenedorProveedores.innerHTML = `
                <div class="col-span-full py-24 text-center">
                    No hay proveedores registrados
                </div>
            `;
            return;
        }

        data.proveedores.forEach(proveedor => {
            // Guardamos los valores de forma segura controlando los nulos
            const contacto = proveedor.contacto_nombre || "";
            const telefono = proveedor.telefono || "";
            const email = proveedor.email || "";
            const direccion = proveedor.direccion || "";
            const notas = proveedor.notas || "";
            const imagen = proveedor.imagen_url || "";
            const estadoTexto = proveedor.activo == 1 ? "Activo" : "Inactivo";

            contenedorProveedores.innerHTML += `
            <div
                data-id="${proveedor.id}"
                data-nombre="${proveedor.nombre}"
                data-contacto="${contacto}"
                data-telefono="${telefono}"
                data-email="${email}"
                data-direccion="${direccion}"
                data-notas="${notas}"
                data-imagen="${imagen}"
                data-estado="${estadoTexto}"
                class="relative bg-surface-container-lowest shadow-[0_25px_55px_rgba(244,194,194,.15)] mt-16 px-5 pt-20 pb-8 border-[3px] border-primary/15 hover:border-primary/30 rounded-[32px] transition-all hover:-translate-y-2 card-proveedor cursor-pointer">

                <div class="absolute -top-16 left-1/2 -translate-x-1/2">
                    <div class="bg-white border-[8px] border-primary/15 rounded-full w-32 h-32 overflow-hidden">
                        ${imagen 
                            ? `<img src="/Tienda_perfumenes/${imagen}" class="w-full h-full object-cover">`
                            : `<div class="flex justify-center items-center w-full h-full"><span class="text-[50px] text-primary material-symbols-outlined">business</span></div>`
                        }
                    </div>
                </div>

                <div class="flex justify-center mb-6">
                    <span class="px-5 py-2 rounded-full text-xs ${proveedor.activo == 1 ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700'}">
                        ${estadoTexto}
                    </span>
                </div>

                <div class="text-center">
                    <h3 class="font-semibold text-primary text-xl md:text-2xl">${proveedor.nombre}</h3>
                    <p class="mt-2 text-secondary">${contacto || "Sin contacto"}</p>
                </div>

                <div class="space-y-4 mt-8">
                    ${telefono ? `<div class="flex gap-3 bg-primary/5 p-3 rounded-xl"><span>📞</span><span class="break-all">${telefono}</span></div>` : ""}
                    ${email ? `<div class="flex gap-3 bg-primary/5 p-3 rounded-xl min-w-0"><span class="text-primary material-symbols-outlined shrink-0">mail</span><span class="min-w-0 text-sm break-all">${email}</span></div>` : ""}
                    ${direccion ? `<div class="flex gap-3 bg-primary/5 p-3 rounded-xl"><span>📍</span><span class="break-words">${direccion}</span></div>` : ""}
                </div>

                <div class="flex justify-center gap-4 mt-8">
                    <button
                        data-id="${proveedor.id}"
                        data-nombre="${proveedor.nombre}"
                        data-contacto="${contacto}"
                        data-telefono="${telefono}"
                        data-email="${email}"
                        data-direccion="${direccion}"
                        data-notas="${notas}"
                        data-imagen="${imagen}"
                        class="bg-secondary-container/20 rounded-full w-12 h-12 hover:scale-110 transition editar-proveedor">
                        <span class="material-symbols-outlined">edit</span>
                    </button>

                    <button
                        data-id="${proveedor.id}"
                        data-estado="${proveedor.activo}"
                        class="eliminar-proveedor w-12 h-12 rounded-full ${proveedor.activo == 1 ? 'bg-error-container/20 text-error' : 'bg-green-100 text-green-700'}">
                        <span class="material-symbols-outlined">${proveedor.activo == 1 ? 'delete' : 'restart_alt'}</span>
                    </button>
                </div>
            </div>
            `;
        });
    })
    .catch(error => console.error(error));
}








// ===============================================================================================================================================
// ========================================================== FILTROS Y MENÚ DE PROVEEDORES ======================================================
// ===============================================================================================================================================
document.addEventListener("click", function (e) {
    const menuFiltros = document.getElementById("menu-filtros-proveedores");
    if (!menuFiltros) return; // Si no existe el menú en la página, no hace nada

    // 1. CLICK EN EL BOTÓN PRINCIPAL DE FILTROS (Abrir / Cerrar)
    const btnFiltros = e.target.closest("#btn-filtros-proveedores");
    if (btnFiltros) {
        e.preventDefault();
        e.stopPropagation();
        menuFiltros.classList.toggle("hidden");
        return;
    }

    // 2. CLICK EN UNA OPCIÓN DE FILTRO
    const btnOpcion = e.target.closest(".filtro-proveedor");
    if (btnOpcion) {
        e.preventDefault();
        const filtro = btnOpcion.dataset.filtro;
        const cards = document.querySelectorAll(".card-proveedor");

        cards.forEach((card) => {
            const estado = card.dataset.estado;

            switch (filtro) {
                case "todos":
                    card.style.display = "";
                    break;
                case "activos":
                    card.style.display = estado === "1" ? "" : "none";
                    break;
                case "inactivos":
                    card.style.display = estado === "0" ? "" : "none";
                    break;
            }
        });

        // Ocultar el menú después de seleccionar la opción
        menuFiltros.classList.add("hidden");
        return;
    }

    // 3. CLICK AFUERA DEL MENÚ (Cerrar automáticamente)
    if (!menuFiltros.contains(e.target)) {
        menuFiltros.classList.add("hidden");
    }
});