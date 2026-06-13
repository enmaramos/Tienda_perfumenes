// =====================================================
// MODAL AGREGAR USUARIO
// =====================================================

const btnAbrirModalUsuario =
    document.getElementById(
        "abrir-modal-usuario"
    );

const modalUsuario =
    document.getElementById(
        "modal-usuario"
    );

const btnCerrarModalUsuario =
    document.getElementById(
        "cerrar-modal-usuario"
    );

const btnCancelarModalUsuario =
    document.getElementById(
        "cancelar-modal-usuario"
    );


// =====================================================
// FUNCIÓN LIMPIAR MODAL
// =====================================================

function limpiarModalUsuario() {

    document.getElementById(
        "form-usuario"
    ).reset();

    previewFotoUsuario.src = "";

    previewFotoUsuario.classList.add(
        "hidden"
    );

    iconoFotoUsuario.classList.remove(
        "hidden"
    );

    inputFotoUsuario.value = "";

}


// =====================================================
// FUNCIÓN CERRAR MODAL
// =====================================================

function cerrarModalUsuario() {

    limpiarModalUsuario();

    modalUsuario.classList.add(
        "hidden"
    );

    modalUsuario.classList.remove(
        "flex"
    );

}


// =====================================================
// ABRIR MODAL
// =====================================================

btnAbrirModalUsuario?.addEventListener(
    "click",
    () => {

        limpiarModalUsuario();

        modalUsuario.classList.remove(
            "hidden"
        );

        modalUsuario.classList.add(
            "flex"
        );

    }
);


// =====================================================
// CERRAR CON X
// =====================================================

btnCerrarModalUsuario?.addEventListener(
    "click",
    cerrarModalUsuario
);


// =====================================================
// CERRAR CON CANCELAR
// =====================================================

btnCancelarModalUsuario?.addEventListener(
    "click",
    cerrarModalUsuario
);


// =====================================================
// GUARDAR USUARIO
// =====================================================

const btnGuardarUsuario =
    document.getElementById(
        "guardar-usuario"
    );

btnGuardarUsuario?.addEventListener(
    "click",
    () => {

        const nombre =
            document.getElementById(
                "nombre-usuario"
            ).value.trim();

        const email =
            document.getElementById(
                "email-usuario"
            ).value.trim();

        const password =
            document.getElementById(
                "password-usuario"
            ).value;

        const confirmarPassword =
            document.getElementById(
                "confirmar-password-usuario"
            ).value;

        const rol =
            document.getElementById(
                "rol-usuario"
            ).value;

        const foto =
            document.getElementById(
                "foto-usuario"
            ).files[0];


        // ========================
        // VALIDACIONES
        // ========================

        if (
            nombre === "" ||
            email === "" ||
            password === "" ||
            confirmarPassword === "" ||
            rol === ""
        ) {

            Swal.fire({
                icon: "warning",
                title: "Campos incompletos",
                text: "Debe completar todos los campos."
            });

            return;
        }

        if (password !== confirmarPassword) {

            Swal.fire({
                icon: "warning",
                title: "Contraseñas diferentes",
                text: "Las contraseñas no coinciden."
            });

            return;
        }


        // ========================
        // VALIDAR SEGURIDAD CONTRASEÑA
        // ========================

        const regexPassword =
            /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.#_-]).{8,}$/;

        if (!regexPassword.test(password)) {

            Swal.fire({
                icon: "warning",
                title: "Contraseña insegura",
                html: `
            La contraseña debe tener:
            <br><br>
            • Mínimo 8 caracteres<br>
            • Una letra mayúscula<br>
            • Una letra minúscula<br>
            • Un número<br>
            • Un carácter especial
        `
            });

            return;
        }

        // ========================
        // FORMDATA
        // ========================

        const datos =
            new FormData();

        datos.append(
            "accion",
            "guardar"
        );

        datos.append(
            "nombre",
            nombre
        );

        datos.append(
            "email",
            email
        );

        datos.append(
            "password",
            password
        );

        datos.append(
            "rol_id",
            rol
        );

        if (foto) {

            datos.append(
                "foto",
                foto
            );

        }


        // ========================
        // PETICIÓN AJAX
        // ========================

        fetch(
            "../../controllers/crud_usuario.php",
            {
                method: "POST",
                body: datos
            }
        )
            .then(response => response.json())
            .then(data => {

                if (data.success) {

                    Swal.fire({
                        icon: "success",
                        title: "Usuario guardado",
                        text: data.mensaje,
                        confirmButtonColor: "#7B5455"
                    }).then(() => {

                        cerrarModalUsuario();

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
                    text: "No se pudo guardar el usuario."
                });

            });

    }
);



// =====================================================
// SELECCIONAR FOTO USUARIO
// =====================================================

const selectorFotoUsuario =
    document.getElementById(
        "abrir-selector-foto-usuario"
    );

const inputFotoUsuario =
    document.getElementById(
        "foto-usuario"
    );

const previewFotoUsuario =
    document.getElementById(
        "preview-foto-usuario"
    );

const iconoFotoUsuario =
    document.getElementById(
        "icono-foto-usuario"
    );


// Abrir explorador de archivos
selectorFotoUsuario?.addEventListener(
    "click",
    () => {

        inputFotoUsuario.click();

    }
);


// Mostrar vista previa
inputFotoUsuario?.addEventListener(
    "change",
    function () {

        const archivo =
            this.files[0];

        if (!archivo) return;

        const lector =
            new FileReader();

        lector.onload =
            function (e) {

                previewFotoUsuario.src =
                    e.target.result;

                previewFotoUsuario.classList.remove(
                    "hidden"
                );

                iconoFotoUsuario.classList.add(
                    "hidden"
                );

            };

        lector.readAsDataURL(
            archivo
        );

    }
);



// =====================================================
// MOSTRAR / OCULTAR CONTRASEÑA
// =====================================================

// Contraseña
document.getElementById(
    "toggle-password"
)?.addEventListener(
    "click",
    () => {

        const input =
            document.getElementById(
                "password-usuario"
            );

        const icono =
            document.getElementById(
                "icon-password"
            );

        if (input.type === "password") {

            input.type = "text";

            icono.textContent =
                "visibility_off";

        } else {

            input.type = "password";

            icono.textContent =
                "visibility";

        }

    }
);


// Confirmar contraseña
document.getElementById(
    "toggle-confirmar-password"
)?.addEventListener(
    "click",
    () => {

        const input =
            document.getElementById(
                "confirmar-password-usuario"
            );

        const icono =
            document.getElementById(
                "icon-confirmar-password"
            );

        if (input.type === "password") {

            input.type = "text";

            icono.textContent =
                "visibility_off";

        } else {

            input.type = "password";

            icono.textContent =
                "visibility";

        }

    }
);


// ====================================================================================
// MODAL EDITAR USUARIO
// ====================================================================================

const modalEditarUsuario =
    document.getElementById(
        "modal-editar-usuario"
    );

const btnCerrarModalEditarUsuario =
    document.getElementById(
        "cerrar-modal-editar-usuario"
    );

const btnCancelarModalEditarUsuario =
    document.getElementById(
        "cancelar-modal-editar-usuario"
    );

const previewFotoEditarUsuario =
    document.getElementById(
        "preview-foto-editar-usuario"
    );

const iconoFotoEditarUsuario =
    document.getElementById(
        "icono-foto-editar-usuario"
    );

const inputFotoEditarUsuario =
    document.getElementById(
        "foto-editar-usuario"
    );


// =====================================================
// LIMPIAR MODAL EDITAR
// =====================================================

function limpiarModalEditarUsuario() {

    document.getElementById(
        "form-editar-usuario"
    ).reset();

    previewFotoEditarUsuario.src = "";

    previewFotoEditarUsuario.classList.add(
        "hidden"
    );

    iconoFotoEditarUsuario.classList.remove(
        "hidden"
    );

    inputFotoEditarUsuario.value = "";

}


// =====================================================
// CERRAR MODAL EDITAR
// =====================================================

function cerrarModalEditarUsuario() {

    limpiarModalEditarUsuario();

    modalEditarUsuario.classList.add(
        "hidden"
    );

    modalEditarUsuario.classList.remove(
        "flex"
    );

}


// =====================================================
// BOTONES EDITAR 
// =====================================================

document.addEventListener(
    "click",
    (e) => {

        const boton =
            e.target.closest(
                ".editar-usuario"
            );

        if (!boton) return;

        limpiarModalEditarUsuario();

        // ID
        document.getElementById(
            "editar-id-usuario"
        ).value =
            boton.dataset.id;

        // Nombre
        document.getElementById(
            "editar-nombre-usuario"
        ).value =
            boton.dataset.nombre;

        // Email
        document.getElementById(
            "editar-email-usuario"
        ).value =
            boton.dataset.email;

        // Rol
        document.getElementById(
            "editar-rol-usuario"
        ).value =
            boton.dataset.rol;

        // Contraseñas vacías
        document.getElementById(
            "editar-password-usuario"
        ).value = "";

        document.getElementById(
            "editar-confirmar-password-usuario"
        ).value = "";

        // Limpiar vista previa primero
        previewFotoEditarUsuario.classList.add(
            "hidden"
        );

        iconoFotoEditarUsuario.classList.remove(
            "hidden"
        );

        // FOTO ACTUAL
        const foto =
            boton.dataset.foto;

        if (
            foto &&
            foto !== "" &&
            foto !== "null"
        ) {

            previewFotoEditarUsuario.src =
                "../../" + foto;

            previewFotoEditarUsuario.classList.remove(
                "hidden"
            );

            iconoFotoEditarUsuario.classList.add(
                "hidden"
            );

        }

        // ABRIR MODAL
        modalEditarUsuario.classList.remove(
            "hidden"
        );

        modalEditarUsuario.classList.add(
            "flex"
        );

    }
);


// =====================================================
// CERRAR CON X
// =====================================================

btnCerrarModalEditarUsuario?.addEventListener(
    "click",
    cerrarModalEditarUsuario
);


// =====================================================
// CERRAR CON CANCELAR
// =====================================================

btnCancelarModalEditarUsuario?.addEventListener(
    "click",
    cerrarModalEditarUsuario
);

// =====================================================
// SELECCIONAR FOTO EDITAR USUARIO
// =====================================================

document.getElementById(
    "abrir-selector-foto-editar-usuario"
)?.addEventListener(
    "click",
    () => {

        inputFotoEditarUsuario.click();

    }
);


inputFotoEditarUsuario?.addEventListener(
    "change",
    function () {

        const archivo =
            this.files[0];

        if (!archivo) return;

        const lector =
            new FileReader();

        lector.onload =
            function (e) {

                previewFotoEditarUsuario.src =
                    e.target.result;

                previewFotoEditarUsuario.classList.remove(
                    "hidden"
                );

                iconoFotoEditarUsuario.classList.add(
                    "hidden"
                );

            };

        lector.readAsDataURL(
            archivo
        );

    }
);


// =====================================================
// ACTUALIZAR USUARIO
// =====================================================

const btnActualizarUsuario =
    document.getElementById(
        "actualizar-usuario"
    );

btnActualizarUsuario?.addEventListener(
    "click",
    () => {

        const id =
            document.getElementById(
                "editar-id-usuario"
            ).value;

        const nombre =
            document.getElementById(
                "editar-nombre-usuario"
            ).value.trim();

        const email =
            document.getElementById(
                "editar-email-usuario"
            ).value.trim();

        const password =
            document.getElementById(
                "editar-password-usuario"
            ).value;

        const confirmarPassword =
            document.getElementById(
                "editar-confirmar-password-usuario"
            ).value;

        const rol =
            document.getElementById(
                "editar-rol-usuario"
            ).value;

        const foto =
            document.getElementById(
                "foto-editar-usuario"
            ).files[0];

        // VALIDACIONES
        if (
            id === "" ||
            nombre === "" ||
            email === "" ||
            rol === ""
        ) {

            Swal.fire({
                icon: "warning",
                title: "Campos incompletos",
                text: "Debe completar todos los campos obligatorios."
            });

            return;
        }

        // Validar contraseña solo si se escribió
        if (password !== "") {

            if (password !== confirmarPassword) {

                Swal.fire({
                    icon: "warning",
                    title: "Contraseñas diferentes",
                    text: "Las contraseñas no coinciden."
                });

                return;
            }

            const regexPassword =
                /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.#_-]).{8,}$/;

            if (!regexPassword.test(password)) {

                Swal.fire({
                    icon: "warning",
                    title: "Contraseña insegura",
                    html: `
                        La contraseña debe tener:
                        <br><br>
                        • Mínimo 8 caracteres<br>
                        • Una letra mayúscula<br>
                        • Una letra minúscula<br>
                        • Un número<br>
                        • Un carácter especial
                    `
                });

                return;
            }
        }

        const datos =
            new FormData();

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
            "email",
            email
        );

        datos.append(
            "password",
            password
        );

        datos.append(
            "rol_id",
            rol
        );

        if (foto) {

            datos.append(
                "foto",
                foto
            );

        }

        fetch(
            "../../controllers/crud_usuario.php",
            {
                method: "POST",
                body: datos
            }
        )
            .then(response => response.json())
            .then(data => {

                if (data.success) {

                    Swal.fire({
                        icon: "success",
                        title: "Usuario actualizado",
                        text: data.mensaje,
                        confirmButtonColor: "#7B5455"
                    }).then(() => {

                        cerrarModalEditarUsuario();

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
                    text: "No se pudo actualizar el usuario."
                });

            });

    }
);


// =====================================================
// MOSTRAR / OCULTAR CONTRASEÑAS - MODAL EDITAR
// =====================================================

// Nueva contraseña
const btnToggleEditarPassword =
    document.getElementById(
        "toggle-editar-password"
    );

btnToggleEditarPassword?.addEventListener(
    "click",
    () => {

        const input =
            document.getElementById(
                "editar-password-usuario"
            );

        const icono =
            document.getElementById(
                "icon-editar-password"
            );

        if (input.type === "password") {

            input.type = "text";

            icono.textContent =
                "visibility_off";

        } else {

            input.type = "password";

            icono.textContent =
                "visibility";

        }

    }
);


// Confirmar contraseña
const btnToggleEditarConfirmarPassword =
    document.getElementById(
        "toggle-editar-confirmar-password"
    );

btnToggleEditarConfirmarPassword?.addEventListener(
    "click",
    () => {

        const input =
            document.getElementById(
                "editar-confirmar-password-usuario"
            );

        const icono =
            document.getElementById(
                "icon-editar-confirmar-password"
            );

        if (input.type === "password") {

            input.type = "text";

            icono.textContent =
                "visibility_off";

        } else {

            input.type = "password";

            icono.textContent =
                "visibility";

        }

    }

);

// =====================================================
// CAMBIAR ESTADO - FUNCIONA CON AJAX Y HTML ORIGINAL
// =====================================================

document.addEventListener("click", (e) => {

    const boton = e.target.closest(".eliminar-usuario");

    if (!boton) return;

    const id = boton.dataset.id;
    const estadoActual = boton.dataset.estado;

    const nuevoEstado = estadoActual == 1 ? 0 : 1;

    const mensaje = estadoActual == 1
        ? "¿Deseas desactivar este usuario?"
        : "¿Deseas reactivar este usuario?";

    Swal.fire({
        title: "Confirmar",
        text: mensaje,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#7B5455",
        cancelButtonColor: "#6B7280",
        confirmButtonText: "Sí",
        cancelButtonText: "Cancelar"
    }).then((result) => {

        if (result.isConfirmed) {

            const datos = new FormData();

            datos.append("accion", "cambiar_estado");
            datos.append("id", id);
            datos.append("activo", nuevoEstado);

            fetch("../../controllers/crud_usuario.php", {
                method: "POST",
                body: datos
            })
                .then(response => response.json())
                .then(data => {

                    if (data.success) {

                        Swal.fire({
                            icon: "success",
                            title: "Correcto",
                            text: data.mensaje
                        }).then(() => {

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
                        text: "Ocurrió un error al procesar la solicitud."
                    });

                });

        }

    });

});

// =====================================================
// BUSCAR USUARIOS AJAX
// =====================================================

const inputBuscarUsuario =
    document.getElementById(
        "buscar-usuario"
    );

const contenedorUsuarios =
    document.getElementById(
        "contenedor-usuario"
    );

let temporizadorUsuarios;

inputBuscarUsuario?.addEventListener(
    "input",
    function () {

        clearTimeout(
            temporizadorUsuarios
        );

        temporizadorUsuarios =
            setTimeout(() => {

                buscarUsuarios(
                    this.value.trim()
                );

            }, 300);

    }
);

function buscarUsuarios(
    texto
) {

    fetch(
        "../../controllers/crud_usuario.php",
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

            contenedorUsuarios.innerHTML = "";

            if (
                data.usuarios.length === 0
            ) {

                contenedorUsuarios.innerHTML = `
                <div class="col-span-full py-24 text-center">
                    No se encontraron usuarios
                </div>
            `;

                return;
            }

            data.usuarios.forEach(usuario => {

                const fotoHTML = usuario.foto_url
                    ? `
            <img
                src="/Tienda_perfumenes/${usuario.foto_url}"
                class="w-full h-full object-cover">
        `
                    : `
            <div
                class="flex justify-center items-center w-full h-full">

                <span
                    class="text-[50px] text-primary material-symbols-outlined">

                    person

                </span>

            </div>
        `;

                contenedorUsuarios.innerHTML += `

    <div
        data-estado="${usuario.activo}"
        data-nombre="${usuario.nombre.toLowerCase()}"
        class="relative bg-surface-container-lowest shadow-[0_25px_55px_rgba(244,194,194,.15)] mt-16 px-5 pt-20 pb-8 border-[3px] border-primary/15 hover:border-primary/30 rounded-[32px] transition-all hover:-translate-y-2 card-proveedor">

        <!-- FOTO -->
        <div class="-top-16 left-1/2 absolute -translate-x-1/2">

            <div
                class="bg-white border-[8px] border-primary/15 rounded-full w-32 h-32 overflow-hidden">

                ${fotoHTML}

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
                ${usuario.activo == 1
                        ? "bg-green-100 text-green-700"
                        : "bg-orange-100 text-orange-700"}">

                ${usuario.activo == 1
                        ? "Activo"
                        : "Inactivo"}

            </span>

        </div>

        <!-- TITULO -->
        <div class="text-center">

            <h3
                class="font-semibold text-primary text-xl md:text-2xl">

                ${usuario.nombre}

            </h3>

            <p
                class="mt-2 text-secondary">

                ${usuario.rol_nombre ?? "Sin rol"}

            </p>

        </div>

        <!-- INFO -->
        <div class="space-y-4 mt-8">

            <div
                class="flex gap-3 bg-primary/5 p-3 rounded-xl min-w-0">

                <span
                    class="text-primary material-symbols-outlined shrink-0">

                    mail

                </span>

                <span
                    class="min-w-0 text-sm break-all">

                    ${usuario.email}

                </span>

            </div>

        </div>

        <!-- BOTONES -->
        <div
            class="flex justify-center gap-4 mt-8">

            <button
                data-id="${usuario.id}"
                data-nombre="${usuario.nombre}"
                data-email="${usuario.email}"
                data-rol="${usuario.rol_id}"
                data-foto="${usuario.foto_url ?? ""}"

                class="bg-secondary-container/20 rounded-full w-12 h-12 hover:scale-110 transition editar-usuario">

                <span class="material-symbols-outlined">

                    edit

                </span>

            </button>

            <button
                data-id="${usuario.id}"
                data-estado="${usuario.activo}"

                class="eliminar-usuario
                w-12 h-12 rounded-full
                ${usuario.activo == 1
                        ? "bg-error-container/20 text-error"
                        : "bg-green-100 text-green-700"}">

                <span class="material-symbols-outlined">

                    ${usuario.activo == 1
                        ? "delete"
                        : "restart_alt"}

                </span>

            </button>

        </div>

    </div>
    `;
            });

        })

        .catch(error => {

            console.error(error);

        });

}

// =====================================================
// BOTON DE FILTROS USUARIOS
// =====================================================

const btnFiltrosUsuarios =
    document.getElementById(
        "btn-filtros-usuario"
    );

const menuFiltrosUsuarios =
    document.getElementById(
        "menu-filtros-usuarios"
    );

btnFiltrosUsuarios?.addEventListener(
    "click",
    function (e) {

        e.stopPropagation();

        menuFiltrosUsuarios.classList.toggle(
            "hidden"
        );

    }
);

// Cerrar el menú al hacer clic fuera
document.addEventListener(
    "click",
    function (e) {

        if (
            menuFiltrosUsuarios &&
            !menuFiltrosUsuarios.contains(e.target) &&
            !btnFiltrosUsuarios.contains(e.target)
        ) {

            menuFiltrosUsuarios.classList.add(
                "hidden"
            );

        }

    }
);