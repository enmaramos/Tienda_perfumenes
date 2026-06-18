//////////////////////////////////////////////////////////////
////////////////////////MODAL DE VER/////////////////////////
////////////////////////////////////////////////////////////

const modal = document.getElementById("modal-ver-auditoria");

function activarEventosAuditoria() {

    document.querySelectorAll(
        "#tabla-auditoria tr"
    ).forEach(fila => {

        fila.addEventListener("click", () => {

            document.getElementById("ver-tabla").textContent =
                fila.dataset.tabla;

            document.getElementById("ver-elemento").textContent =
                fila.dataset.elemento;

            document.getElementById("ver-campo").textContent =
                fila.dataset.campo;

            document.getElementById("ver-anterior").textContent =
                fila.dataset.anterior || "-";

            document.getElementById("ver-nuevo").textContent =
                fila.dataset.nuevo || "-";

            document.getElementById("ver-usuario").textContent =
                fila.dataset.usuario || "";

            document.getElementById("ver-fecha").textContent =
                fila.dataset.fecha;

            modal.classList.remove("hidden");
            modal.classList.add("flex");

        });

    });

}

activarEventosAuditoria();

document.querySelectorAll(
    "#cerrar-modal-ver-auditoria, .cerrar-modal-auditoria, #cerrar-modal-auditoria-fondo"
).forEach(btn => {

    btn.addEventListener("click", () => {

        modal.classList.add("hidden");
        modal.classList.remove("flex");

    });

});

//////////////////////////////////////////////////////////////
//////////////////// ABRIL MODAL FILTROS /////////////////////
//////////////////////////////////////////////////////////////

const modalFiltrosAuditoria =
    document.getElementById(
        "modal-filtros-auditoria"
    );

const btnExportarAuditoria =
    document.getElementById(
        "btn-exportar-auditoria"
    );

btnExportarAuditoria?.addEventListener(
    "click",
    () => {

        modalFiltrosAuditoria.classList.remove(
            "hidden"
        );

        modalFiltrosAuditoria.classList.add(
            "flex"
        );

    }
);

document.querySelectorAll(
    "#cerrar-modal-filtros-auditoria, #cancelar-filtros-auditoria"
).forEach(btn => {

    btn.addEventListener(
        "click",
        () => {

            modalFiltrosAuditoria.classList.add(
                "hidden"
            );

            modalFiltrosAuditoria.classList.remove(
                "flex"
            );

        }
    );

});

//////////////////////////////////////////////////////////////
//////////////// EXPORTAR AUDITORÍA //////////////////////////
//////////////////////////////////////////////////////////////

document
    .getElementById("exportar-auditoria")
    ?.addEventListener(
        "click",
        () => {

            const fechaDesde =
                document.getElementById(
                    "fecha-desde"
                ).value;

            const fechaHasta =
                document.getElementById(
                    "fecha-hasta"
                ).value;

            const tabla =
                document.getElementById(
                    "filtro-tabla"
                ).value;

            const selectUsuario =
                document.getElementById(
                    "filtro-usuario"
                );

            const usuario =
                selectUsuario.value;

            const usuarioTexto =
                selectUsuario.options[
                    selectUsuario.selectedIndex
                ].text;

            // Validar fechas

            if (
                fechaDesde &&
                fechaHasta &&
                fechaDesde > fechaHasta
            ) {

                Swal.fire({
                    icon: "error",
                    title: "Fechas incorrectas",
                    text: "La fecha inicial no puede ser mayor que la fecha final."
                });

                return;
            }

            const sinFiltros =
                !fechaDesde &&
                !fechaHasta &&
                !tabla &&
                !usuario;

            let mensaje = "";

            if (sinFiltros) {

                mensaje =
                    "Se descargará el historial completo de auditoría.";

            } else {

                const moduloTexto =
                    tabla
                        ? document.querySelector(
                            `#filtro-tabla option[value="${tabla}"]`
                        )?.textContent
                        : "Todos";

                mensaje =
                    `
                        <div style="text-align:left">

                            <b>Fecha desde:</b>
                            ${fechaDesde || "Todas"}
                            <br>

                            <b>Fecha hasta:</b>
                            ${fechaHasta || "Todas"}
                            <br>

                            <b>Módulo:</b>
                            ${moduloTexto}
                            <br>

                            <b>Usuario:</b>
                            ${usuario
                        ? usuarioTexto
                        : "Todos los usuarios"}

                        </div>
                        `;
            }

            Swal.fire({
                icon: "question",
                title: sinFiltros
                    ? "¿Descargar auditoría completa?"
                    : "¿Descargar auditoría filtrada?",
                html: mensaje,
                showCancelButton: true,
                confirmButtonText: "Descargar",
                cancelButtonText: "Cancelar",
                confirmButtonColor: "#2563eb"
            }).then((result) => {

                if (!result.isConfirmed)
                    return;

                let url =
                    "../../controllers/crud_auditoria.php?";

                url +=
                    "fecha_desde=" +
                    encodeURIComponent(
                        fechaDesde
                    );

                url +=
                    "&fecha_hasta=" +
                    encodeURIComponent(
                        fechaHasta
                    );

                url +=
                    "&tabla=" +
                    encodeURIComponent(
                        tabla
                    );

                url +=
                    "&usuario=" +
                    encodeURIComponent(
                        usuario
                    );

                const iframe =
                    document.createElement("iframe");

                iframe.style.display =
                    "none";

                iframe.src = url;

                document.body.appendChild(
                    iframe
                );

                Swal.fire({
                    icon: "success",
                    title: "Descarga iniciada",
                    text: "El archivo se está descargando. Presione OK para terminar con la descarga.",
                    confirmButtonText: "OK",
                    confirmButtonColor: "#2563eb",
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then((result) => {

                    if (result.isConfirmed) {

                        location.reload();

                    }

                });

            });

        }
    );




//////////////////////////////////////////////////////////////
///////////////////////// BUSCAR //////////////////////////
//////////////////////////////////////////////////////////////

const buscadorAuditoria =
    document.getElementById(
        "buscador-auditoria"
    );

const tablaAuditoria =
    document.getElementById(
        "tabla-auditoria"
    );

let temporizadorAuditoria;

buscadorAuditoria?.addEventListener(
    "input",
    function () {

        clearTimeout(
            temporizadorAuditoria
        );

        temporizadorAuditoria =
            setTimeout(() => {

                buscarAuditoria(
                    this.value.trim()
                );

            }, 300);

    }
);

function buscarAuditoria(texto) {

    fetch(
        "../../controllers/crud_auditoria.php",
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

            tablaAuditoria.innerHTML = "";

            if (
                !data.success ||
                data.auditoria.length === 0
            ) {

                tablaAuditoria.innerHTML = `
                <tr>
                    <td
                        colspan="7"
                        class="py-12 text-center text-on-surface-variant">

                        No se encontraron registros de auditoría.

                    </td>
                </tr>
            `;

                return;
            }

            data.auditoria.forEach(cambio => {

                let modulo = cambio.tabla_afectada;

                switch (modulo) {

                    case "productos":
                        modulo = "Productos";
                        break;

                    case "proveedores":
                        modulo = "Proveedores";
                        break;

                    case "categorias":
                        modulo = "Categorías";
                        break;

                    case "usuarios":
                        modulo = "Usuarios";
                        break;

                    default:
                        modulo =
                            cambio.tabla_afectada;
                }

                tablaAuditoria.innerHTML += `
                <tr
                    class="hover:bg-rose-50/20 cursor-pointer"

                    data-tabla="${cambio.tabla_afectada}"
                    data-elemento="${cambio.elemento_modificado ?? ''}"
                    data-campo="${cambio.campo_modificado ?? ''}"
                    data-anterior="${cambio.valor_anterior ?? ''}"
                    data-nuevo="${cambio.valor_nuevo ?? ''}"
                    data-usuario="${cambio.usuario ?? ''}"
                    data-fecha="${cambio.fecha ?? ''}">

                    <!-- MODULO -->
                    <td class="py-4 px-6">

                        <span
                            class="px-3 py-1 rounded-full bg-secondary-container/40 text-secondary text-xs">

                            ${modulo}

                        </span>

                    </td>

                    <!-- ELEMENTO -->
                    <td class="py-4 px-6">

                        <span class="font-medium text-primary">

                            ${cambio.elemento_modificado ?? ''}

                        </span>

                    </td>

                    <!-- CAMPO -->
                    <td class="py-4 px-6">

                        ${cambio.campo_modificado ?? ''}

                    </td>

                    <!-- VALOR ANTERIOR -->
                    <td class="py-4 px-6">

                        <div class="max-w-[250px] break-words text-red-600">

                            ${cambio.valor_anterior ?? '-'}

                        </div>

                    </td>

                    <!-- VALOR NUEVO -->
                    <td class="py-4 px-6">

                        <div class="max-w-[250px] break-words text-green-600">

                            ${cambio.valor_nuevo ?? '-'}

                        </div>

                    </td>

                    <!-- USUARIO -->
                    <td class="py-4 px-6">

                        ${cambio.usuario ?? ''}

                    </td>

                    <!-- FECHA -->
                    <td class="py-4 px-6 whitespace-nowrap">

                        ${formatearFecha(
                    cambio.fecha
                )}

                    </td>

                </tr>
            `;

            });

            // Reactivar eventos del modal
            activarEventosAuditoria();

        })
        .catch(error => {

            console.error(
                "Error al buscar auditoría:",
                error
            );

        });

}

function formatearFecha(fecha) {

    const f =
        new Date(fecha);

    return f.toLocaleString(
        "es-NI",
        {
            day: "2-digit",
            month: "2-digit",
            year: "numeric",
            hour: "2-digit",
            minute: "2-digit"
        }
    );

}