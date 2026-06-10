// =====================================================
// MODAL AGREGAR CATEGORIA
// =====================================================

const btnAbrirModal =
    document.getElementById(
        "abrir-modal-categoria"
    );

const modalCategoria =
    document.getElementById(
        "modal-categoria"
    );

const btnCerrarModal =
    document.getElementById(
        "cerrar-modal-categoria"
    );

const btnCerrarX =
    document.getElementById(
        "cerrar-modal-x"
    );

btnAbrirModal?.addEventListener(
    "click",
    () => {

        modalCategoria.classList.remove(
            "hidden"
        );

    }
);

btnCerrarModal?.addEventListener(
    "click",
    () => {

        modalCategoria.classList.add(
            "hidden"
        );

    }
);

btnCerrarX?.addEventListener(
    "click",
    () => {

        modalCategoria.classList.add(
            "hidden"
        );

    }
);


// =====================================================
// GUARDAR CATEGORIA
// =====================================================

const btnGuardarCategoria =
    document.getElementById(
        "guardar-categoria"
    );

btnGuardarCategoria?.addEventListener(
    "click",
    () => {

        const nombre =
            document.getElementById(
                "nombre-categoria"
            ).value.trim();

        const descripcion =
            document.getElementById(
                "descripcion-categoria"
            ).value.trim();

        if (!nombre) {

            Swal.fire({
                icon: "warning",
                title: "Campo requerido",
                text: "Ingrese el nombre de la categoría",
                confirmButtonColor: "#7b5455"
            });

            return;
        }

        const datos =
            new URLSearchParams();

        datos.append(
            "accion",
            "guardar"
        );

        datos.append(
            "nombre",
            nombre
        );

        datos.append(
            "descripcion",
            descripcion
        );

        fetch(
            "../../controllers/crud_categorias.php",
            {
                method: "POST",
                body: datos
            }
        )
            .then(
                response =>
                    response.json()
            )
            .then(data => {

                if (data.success) {

                    Swal.fire({
                        icon: "success",
                        title: "¡Éxito!",
                        text: data.mensaje,
                        confirmButtonColor: "#7b5455"
                    }).then(() => {

                        modalCategoria.classList.add(
                            "hidden"
                        );

                        document.getElementById(
                            "form-categoria"
                        ).reset();

                        location.reload();

                    });

                } else {

                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: data.mensaje,
                        confirmButtonColor: "#7b5455"
                    });

                }

            })
            .catch(error => {

                console.error(error);

                Swal.fire({
                    icon: "error",
                    title: "Error",
                    text: "Ocurrió un error al guardar la categoría",
                    confirmButtonColor: "#7b5455"
                });

            });

    }
);


// =====================================================
// MODAL EDITAR CATEGORIA
// =====================================================

const modalEditarCategoria =
    document.getElementById(
        "modal-editar-categoria"
    );

const btnCerrarEditar =
    document.getElementById(
        "cerrar-modal-editar-categoria"
    );

const btnCerrarEditarX =
    document.getElementById(
        "cerrar-modal-editar-x"
    );

// Abrir modal
document
    .querySelectorAll(
        ".editar-categoria"
    )
    .forEach((btn) => {

        btn.addEventListener(
            "click",
            () => {

                document.getElementById(
                    "editar-id-categoria"
                ).value =
                    btn.dataset.id;

                document.getElementById(
                    "editar-nombre-categoria"
                ).value =
                    btn.dataset.nombre;

                document.getElementById(
                    "editar-descripcion-categoria"
                ).value =
                    btn.dataset.descripcion;

                modalEditarCategoria
                    .classList.remove(
                        "hidden"
                    );

            }
        );

    });

// Cerrar con botón Cancelar
btnCerrarEditar?.addEventListener(
    "click",
    () => {

        modalEditarCategoria
            .classList.add(
                "hidden"
            );

    }
);

// Cerrar con la X
btnCerrarEditarX?.addEventListener(
    "click",
    () => {

        modalEditarCategoria
            .classList.add(
                "hidden"
            );

    }
);


// Actualizar

const btnActualizarCategoria =
    document.getElementById(
        "actualizar-categoria"
    );

btnActualizarCategoria?.addEventListener(
    "click",
    () => {

        const id =
            document.getElementById(
                "editar-id-categoria"
            ).value;

        const nombre =
            document.getElementById(
                "editar-nombre-categoria"
            ).value.trim();

        const descripcion =
            document.getElementById(
                "editar-descripcion-categoria"
            ).value.trim();

        if (!nombre) {

            Swal.fire({
                icon: "warning",
                title: "Campo requerido",
                text: "Ingrese el nombre de la categoría"
            });

            return;
        }

        const datos =
            new URLSearchParams();

        datos.append(
            "accion",
            "editar"
        );

        datos.append(
            "id",
            id
        );

        datos.append(
            "nombre",
            nombre
        );

        datos.append(
            "descripcion",
            descripcion
        );

        fetch(
            "../../controllers/crud_categorias.php",
            {
                method: "POST",
                body: datos
            }
        )
            .then(
                response =>
                    response.json()
            )
            .then(data => {

                if (data.success) {

                    Swal.fire({
                        icon: "success",
                        title: "Actualizado",
                        text: data.mensaje,
                        confirmButtonColor: "#7B5455"
                    }).then(() => {

                        modalEditarCategoria
                            .classList.add(
                                "hidden"
                            );

                        location.reload();

                    });

                } else {

                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: data.mensaje
                    });

                }

            })
            .catch(error => {

                console.error(error);

                Swal.fire({
                    icon: "error",
                    title: "Error",
                    text: "No se pudo actualizar la categoría"
                });

            });

    }
);





// =====================================================
// CAMBIAR ESTADO CATEGORIA
// =====================================================

document
    .querySelectorAll(
        ".eliminar-categoria"
    )
    .forEach((btn) => {

        btn.addEventListener(
            "click",
            () => {

                const id =
                    btn.dataset.id;

                const estado =
                    btn.dataset.estado;

                Swal.fire({

                    title:
                        estado == 1
                            ? "¿Dar de baja la categoría?"
                            : "¿Reactivar la categoría?",

                    text:
                        estado == 1
                            ? "La categoría quedará inactiva."
                            : "La categoría volverá a estar activa.",

                    icon: "warning",

                    showCancelButton: true,

                    confirmButtonText:
                        estado == 1
                            ? "Sí, dar de baja"
                            : "Sí, reactivar",

                    cancelButtonText:
                        "Cancelar",

                    confirmButtonColor:
                        "#7B5455"

                }).then((result) => {

                    if (
                        !result.isConfirmed
                    ) return;

                    const datos =
                        new URLSearchParams();

                    datos.append(
                        "accion",
                        "cambiar_estado"
                    );

                    datos.append(
                        "id",
                        id
                    );

                    fetch(
                        "../../controllers/crud_categorias.php",
                        {
                            method: "POST",
                            body: datos
                        }
                    )
                    .then(
                        response =>
                            response.json()
                    )
                    .then(data => {

                        if (
                            data.success
                        ) {

                            Swal.fire({

                                icon: "success",

                                title:
                                    data.titulo,

                                text:
                                    data.mensaje

                            }).then(() => {

                                location.reload();

                            });

                        } else {

                            Swal.fire({

                                icon: "error",

                                title: "Error",

                                text:
                                    data.mensaje

                            });

                        }

                    });

                });

            }
        );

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


// =====================================================
// ABRIR / CERRAR MENU
// =====================================================

btnFiltros?.addEventListener(
    "click",
    function (e) {

        e.stopPropagation();

        menuFiltros.classList.toggle(
            "hidden"
        );

    }
);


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
// BUSCAR CATEGORIA AJAX
// =====================================================

const inputBuscar =
    document.getElementById(
        "buscar-categoria"
    );

const contenedor =
    document.getElementById(
        "contenedor-categorias"
    );

let temporizador;

inputBuscar?.addEventListener(
    "input",
    function () {

        clearTimeout(
            temporizador
        );

        temporizador =
            setTimeout(() => {

                buscarCategorias(
                    this.value.trim()
                );

            }, 300);

    }
);

function buscarCategorias(
    texto
) {

    fetch(
        "../../controllers/crud_categorias.php",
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
            response =>
                response.json()
        )
        .then(data => {

            if (!data.success)
                return;

            contenedor.innerHTML = "";

            if (
                data.categorias.length === 0
            ) {

                contenedor.innerHTML = `
                    <div class="col-span-full py-24 text-center">
                        No hay categorías registradas
                    </div>
                `;

                return;
            }

            data.categorias.forEach(
                categoria => {

                    contenedor.innerHTML += `
<div
    class="relative bg-surface-container-lowest shadow-[0_25px_55px_rgba(244,194,194,.15)] p-6 border-[3px] border-primary/15 hover:border-primary/30 rounded-[32px] transition-all">

    <div class="absolute top-4 right-4">

        <span
            class="px-4 py-2 rounded-full text-xs font-medium
            ${categoria.activo == 1
                            ? "bg-green-100 text-green-700"
                            : "bg-orange-100 text-orange-700"
                        }">

            ${categoria.activo == 1
                            ? "Activa"
                            : "Inactiva"
                        }

        </span>

    </div>

    <div class="text-center">

        <h3 class="font-semibold text-primary text-xl md:text-2xl">

            ${categoria.nombre}

        </h3>

    </div>

    <div class="mt-4">

        <p class="text-on-surface-variant text-center">

            ${categoria.descripcion || "Sin descripción"}

        </p>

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