/////////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////Script para modal agregar proveedor/////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////////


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



/////////////////////////////////////////////////////////////////////////////////////////////////////////////
//////////////////////////////// Script para modal Editar proveedor /////////////////////////////////////////
/////////////////////////////////////////////////////////////////////////////////////////////////////////////
document.addEventListener(
    "click",
    function (e) {

        const boton =
            e.target.closest(
                ".editar-proveedor"
            );

        if (!boton) return;

        // Obtener datos
        const id =
            boton.dataset.id;

        const nombre =
            boton.dataset.nombre;

        const contacto =
            boton.dataset.contacto;

        const telefono =
            boton.dataset.telefono;

        const email =
            boton.dataset.email;

        const direccion =
            boton.dataset.direccion;

        const notas =
            boton.dataset.notas;

        const imagen =
            boton.dataset.imagen;

        // Llenar formulario
        document.getElementById(
            "editar-id"
        ).value = id;

        document.getElementById(
            "editar-nombre"
        ).value = nombre;

        document.getElementById(
            "editar-contacto"
        ).value = contacto;

        document.getElementById(
            "editar-telefono"
        ).value = telefono;

        document.getElementById(
            "editar-email"
        ).value = email;

        document.getElementById(
            "editar-direccion"
        ).value = direccion;

        document.getElementById(
            "editar-notas"
        ).value = notas;

        // Imagen
        const preview =
            document.getElementById(
                "editar-preview"
            );

        const icono =
            document.getElementById(
                "editar-icono"
            );

        if (
            imagen &&
            imagen.trim() !== ""
        ) {

            preview.src =
                "/Tienda_perfumenes/" +
                imagen;

            preview.classList.remove(
                "hidden"
            );

            icono?.classList.add(
                "hidden"
            );

        } else {

            preview.src = "";

            preview.classList.add(
                "hidden"
            );

            icono?.classList.remove(
                "hidden"
            );

        }

        // Abrir modal
        const modal =
            document.getElementById(
                "modal-editar-proveedor"
            );

        modal.classList.remove(
            "hidden"
        );

        modal.classList.add(
            "flex"
        );

    }
);

// =====================================================
// CAMBIAR VISTA PREVIA AL SELECCIONAR NUEVA IMAGEN
// =====================================================

document
    .getElementById("editar-imagen")
    ?.addEventListener("change", function (e) {

        const archivo = e.target.files[0];

        if (!archivo) return;

        const preview =
            document.getElementById(
                "editar-preview"
            );

        const icono =
            document.getElementById(
                "editar-icono"
            );

        const lector =
            new FileReader();

        lector.onload = function (evento) {

            preview.src =
                evento.target.result;

            preview.classList.remove(
                "hidden"
            );

            if (icono) {

                icono.classList.add(
                    "hidden"
                );

            }

        };

        lector.readAsDataURL(
            archivo
        );

    });

// =====================================================
// ACTUALIZAR PROVEEDOR 
// =====================================================

document
    .getElementById("form-editar-proveedor")
    ?.addEventListener("submit", async function (e) {

        e.preventDefault();

        const boton =
            document.getElementById(
                "actualizar-proveedor"
            );

        boton.disabled = true;
        boton.innerHTML = "Actualizando...";

        try {

            const datos =
                new FormData(this);

            const respuesta =
                await fetch(
                    "../../controllers/crud_proveedor.php",
                    {
                        method: "POST",
                        body: datos
                    }
                );

            const resultado =
                await respuesta.json();

            if (resultado.ok) {

                await Swal.fire({

                    icon: "success",

                    title: "Proveedor actualizado",

                    text: resultado.mensaje,

                    confirmButtonColor:
                        "#7b5455"

                });

                const modal =
                    document.getElementById(
                        "modal-editar-proveedor"
                    );

                modal.classList.add(
                    "hidden"
                );

                modal.classList.remove(
                    "flex"
                );

                location.reload();

            } else {

                await Swal.fire({

                    icon: "warning",

                    title: "Atención",

                    text: resultado.mensaje,

                    confirmButtonColor:
                        "#7b5455"

                });

            }

        } catch (error) {

            console.error(error);

            await Swal.fire({

                icon: "error",

                title: "Error",

                text: "No se pudo actualizar el proveedor",

                confirmButtonColor:
                    "#7b5455"

            });

        }

        boton.disabled = false;
        boton.innerHTML =
            "Actualizar Proveedor";

    });




// =====================================================
// BOTON DE FILTROS
// =====================================================

const btnFiltros =
    document.getElementById(
        "btn-filtros-proveedores"
    );

const menuFiltros =
    document.getElementById(
        "menu-filtros-proveedores"
    );


// ABRIR / CERRAR MENU
btnFiltros?.addEventListener(
    "click",
    (e) => {

        e.stopPropagation();

        menuFiltros.classList.toggle(
            "hidden"
        );

    }
);


// =====================================================
// FILTRAR PROVEEDORES
// =====================================================

document
    .querySelectorAll(
        ".filtro-proveedor"
    )
    .forEach((btn) => {

        btn.addEventListener(
            "click",
            function () {

                const filtro =
                    this.dataset.filtro;

                const cards =
                    document.querySelectorAll(
                        ".card-proveedor"
                    );

                cards.forEach((card) => {

                    const estado =
                        card.dataset.estado;

                    switch (filtro) {

                        case "todos":

                            card.style.display =
                                "";

                            break;

                        case "activos":

                            card.style.display =
                                estado === "1"
                                    ? ""
                                    : "none";

                            break;

                        case "inactivos":

                            card.style.display =
                                estado === "0"
                                    ? ""
                                    : "none";

                            break;

                    }

                });

                // Cerrar menú
                menuFiltros.classList.add(
                    "hidden"
                );

            }
        );

    });


// =====================================================
// CERRAR MENU AL HACER CLICK AFUERA
// =====================================================

document.addEventListener(
    "click",
    function (e) {

        if (
            btnFiltros &&
            menuFiltros &&
            !btnFiltros.contains(
                e.target
            ) &&
            !menuFiltros.contains(
                e.target
            )
        ) {

            menuFiltros.classList.add(
                "hidden"
            );

        }

    }
);



// =====================================================
// BUSCAR PROVEEDOR AJAX
// =====================================================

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

function buscarProveedores(
    texto
) {

    fetch(
        "../../controllers/crud_proveedor.php",
        {
            method: "POST",

            headers: {
                "Content-Type":
                    "application/x-www-form-urlencoded"
            },

            body:
                "accion=buscar&buscar=" +
                encodeURIComponent(
                    texto
                )
        }
    )
        .then(
            response => response.json()
        )
        .then(data => {

            if (!data.success)
                return;

            contenedorProveedores.innerHTML = "";

            if (
                data.proveedores.length === 0
            ) {

                contenedorProveedores.innerHTML = `
                    <div class="col-span-full py-24 text-center">
                        No hay proveedores registrados
                    </div>
                `;

                return;
            }

            data.proveedores.forEach(
                proveedor => {

                    contenedorProveedores.innerHTML += `

                    <div
                        data-estado="${proveedor.activo}"
                        data-nombre="${proveedor.nombre.toLowerCase()}"
                        class="relative bg-surface-container-lowest shadow-[0_25px_55px_rgba(244,194,194,.15)] mt-16 px-5 pt-20 pb-8 border-[3px] border-primary/15 hover:border-primary/30 rounded-[32px] transition-all hover:-translate-y-2 card-proveedor">

                        <!-- FOTO -->
                        <div
                            class="-top-16 left-1/2 absolute -translate-x-1/2">

                            <div
                                class="bg-white border-[8px] border-primary/15 rounded-full w-32 h-32 overflow-hidden">

                                ${proveedor.imagen_url
                            ? `
                                        <img
                                            src="/Tienda_perfumenes/${proveedor.imagen_url}"
                                            class="w-full h-full object-cover">
                                    `
                            : `
                                        <div
                                            class="flex justify-center items-center w-full h-full">

                                            <span
                                                class="text-[50px] text-primary material-symbols-outlined">

                                                business

                                            </span>

                                        </div>
                                    `
                        }

                            </div>

                        </div>

                        <!-- ESTADO -->
                        <div class="flex justify-center mb-6">

                            <span
                                class="
                                px-5
                                py-2
                                rounded-full
                                text-xs
                                ${proveedor.activo == 1
                            ? "bg-green-100 text-green-700"
                            : "bg-orange-100 text-orange-700"
                        }">

                                ${proveedor.activo == 1
                            ? "Activo"
                            : "Inactivo"
                        }

                            </span>

                        </div>

                        <!-- TITULO -->
                        <div class="text-center">

                            <h3
                                class="font-semibold text-primary text-xl md:text-2xl">

                                ${proveedor.nombre}

                            </h3>

                            <p
                                class="mt-2 text-secondary">

                                ${proveedor.contacto_nombre || "Sin contacto"}

                            </p>

                        </div>

                        <!-- INFO -->
                        <div class="space-y-4 mt-8">

                            ${proveedor.telefono
                            ? `
                                    <div
                                        class="flex gap-3 bg-primary/5 p-3 rounded-xl">

                                        <span>📞</span>

                                        <span class="break-all">

                                            ${proveedor.telefono}

                                        </span>

                                    </div>
                                `
                            : ""
                        }

                            ${proveedor.email
                            ? `
                                    <div
                                        class="flex gap-3 bg-primary/5 p-3 rounded-xl min-w-0">

                                        <span
                                            class="text-primary material-symbols-outlined shrink-0">

                                            mail

                                        </span>

                                        <span
                                            class="min-w-0 text-sm break-all">

                                            ${proveedor.email}

                                        </span>

                                    </div>
                                `
                            : ""
                        }

                            ${proveedor.direccion
                            ? `
                                    <div
                                        class="flex gap-3 bg-primary/5 p-3 rounded-xl">

                                        <span>📍</span>

                                        <span class="break-words">

                                            ${proveedor.direccion}

                                        </span>

                                    </div>
                                `
                            : ""
                        }

                        </div>

                        <!-- BOTONES -->
                        <div
                            class="flex justify-center gap-4 mt-8">

                            <button
                                data-id="${proveedor.id}"
                                data-nombre="${proveedor.nombre}"
                                data-contacto="${proveedor.contacto_nombre || ""}"
                                data-telefono="${proveedor.telefono || ""}"
                                data-email="${proveedor.email || ""}"
                                data-direccion="${proveedor.direccion || ""}"
                                data-notas="${proveedor.notas || ""}"
                                data-imagen="${proveedor.imagen_url || ""}"

                                class="bg-secondary-container/20 rounded-full w-12 h-12 hover:scale-110 transition editar-proveedor">

                                <span class="material-symbols-outlined">

                                    edit

                                </span>

                            </button>

                            <button
                                data-id="${proveedor.id}"
                                data-estado="${proveedor.activo}"

                                class="eliminar-proveedor
                                w-12 h-12 rounded-full
                                ${proveedor.activo == 1
                            ? "bg-error-container/20 text-error"
                            : "bg-green-100 text-green-700"
                        }">

                                <span class="material-symbols-outlined">

                                    ${proveedor.activo == 1
                            ? "delete"
                            : "restart_alt"
                        }

                                </span>

                            </button>

                        </div>

                    </div>
                    `;

                }
            );

        })
        .catch(
            error =>
                console.error(
                    error
                )
        );

}



// =====================================================
// CAMBIAR ESTADO PROVEEDOR
// =====================================================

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