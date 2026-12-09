

//////////////////////////////////////////////////////////////
////////////////////////MODAL DE VER/////////////////////////
////////////////////////////////////////////////////////////

const modal = document.getElementById("modal-ver-auditoria");

function activarEventosAuditoria() {
    document.querySelectorAll("#tabla-auditorias tbody tr").forEach(fila => {
        if (fila.dataset.listenerAsignado === "true") return;
        fila.dataset.listenerAsignado = "true";

        fila.addEventListener("click", () => {
            document.getElementById("ver-tabla").textContent = fila.dataset.tabla || "";
            document.getElementById("ver-elemento").textContent = fila.dataset.elemento || "";
            document.getElementById("ver-campo").textContent = fila.dataset.campo || "";

            const esCancelacionCompra = (fila.dataset.campo || "").trim().toLowerCase() === "solicitud de compra cancelada";
            const esCompraModal = (fila.dataset.campo || "").toLowerCase().includes("compra") || (fila.dataset.tabla || "").toLowerCase() === "compras";

            let valorAntRaw = (fila.dataset.anterior || "").trim();
            if (esCancelacionCompra) {
                document.getElementById("ver-anterior").textContent = "";
            } else {
                if (esCompraModal && /^\d+$/.test(valorAntRaw)) {
                    valorAntRaw = `Stock: ${valorAntRaw}`;
                }
                document.getElementById("ver-anterior").textContent = valorAntRaw || "-";
            }

            document.getElementById("ver-usuario").textContent = fila.dataset.usuario || "Sistema";
            document.getElementById("ver-fecha").textContent = fila.dataset.fecha || "";

            // Formatear y ordenar de forma limpia el "Valor Nuevo"
            let valorNuevoRaw = (fila.dataset.nuevo || "-").trim();
            if (esCancelacionCompra) {
                valorNuevoRaw = valorNuevoRaw.replace(/^CANCELADO\s*\([^)]*\)\s*/i, "CANCELADO ");
            } else if (esCompraModal && /^\d+$/.test(valorNuevoRaw)) {
                valorNuevoRaw = `Stock: ${valorNuevoRaw}`;
            }
            let valorNuevoFormateado = valorNuevoRaw;

            if (valorNuevoRaw !== "-") {
                // Si el texto contiene separadores de barras '|' (típico de creaciones o registros múltiples)
                if (valorNuevoRaw.includes("|")) {
                    let partes = valorNuevoRaw.split("|").map(p => p.trim());
                    valorNuevoFormateado = partes.join("\n");
                } 
                // Si el texto contiene formato tipo "Usuario: ... | Rol ID: X"
                else if (valorNuevoRaw.includes("Rol ID:")) {
                    // Reemplazamos genéricamente IDs numéricos de rol por nombres si es necesario, 
                    // o formateamos los saltos de línea con viñetas limpias
                    valorNuevoFormateado = valorNuevoRaw
                        .replace(/ \| /g, "\n")
                        .replace(/Rol ID: 2/g, "Rol: Vendedor")
                        .replace(/Rol ID: 1/g, "Rol: Administrador")
                        
                }
            }

            document.getElementById("ver-nuevo").textContent = valorNuevoFormateado;

            modal.classList.remove("hidden");
            modal.classList.add("flex");
        });
    });
}

// Inicializar eventos al cargar la página
activarEventosAuditoria();

// Botones de cierre del modal de vista detallada
document.querySelectorAll(
    "#cerrar-modal-ver-auditoria, .cerrar-modal-auditoria, #cerrar-modal-auditoria-fondo"
).forEach(btn => {
    btn.addEventListener("click", () => {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    });
});



//////////////////////////////////////////////////////////////
//////////////////// ABRIR MODAL FILTROS /////////////////////
//////////////////////////////////////////////////////////////

const modalFiltrosAuditoria = document.getElementById("modal-filtros-auditoria");
const btnExportarAuditoria = document.getElementById("btn-exportar-auditoria");

btnExportarAuditoria?.addEventListener("click", () => {
    modalFiltrosAuditoria?.classList.remove("hidden");
    modalFiltrosAuditoria?.classList.add("flex");
});

document.querySelectorAll(
    "#cerrar-modal-filtros-auditoria, #cancelar-filtros-auditoria"
).forEach(btn => {
    btn.addEventListener("click", () => {
        modalFiltrosAuditoria?.classList.add("hidden");
        modalFiltrosAuditoria?.classList.remove("flex");
    });
});
//////////////////////////////////////////////////////////////
//////////////// EXPORTAR AUDITORÍA (SWEETALERT2) ////////////
//////////////////////////////////////////////////////////////

window.toggleOpcionesExportar = function(tipo) {
    document.getElementById('export_select_modulo').disabled = (tipo !== 'modulo');
    document.getElementById('export_select_usuario').disabled = (tipo !== 'usuario');
    document.getElementById('export_input_desde').disabled = (tipo !== 'fecha');
    document.getElementById('export_input_hasta').disabled = (tipo !== 'fecha');
};

document.getElementById("btn-exportar-auditoria")?.addEventListener("click", () => {
    let opcionesModulos = document.querySelector('select[name="modulo"]')?.innerHTML || `
        <option value="">Todos los módulos</option>
        <option value="productos">Productos</option>
        <option value="proveedores">Proveedores</option>
        <option value="categorias">Categorías</option>
        <option value="usuarios">Usuarios</option>
        <option value="compras">Compras</option>
    `;

    let opcionesUsuarios = document.getElementById('filtro-usuario')?.innerHTML || '<option value="">Todos los usuarios</option>';

    Swal.fire({
        title: 'Exportar Auditoría',
        html: `
            <div class="text-left space-y-4 pt-2">
                <p class="text-xs text-zinc-500 mb-3">Selecciona una modalidad para generar tu reporte de auditoría:</p>
                
                <!-- Opción 1: Todo -->
                <label class="flex items-center gap-3 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <input type="radio" name="tipo_exportacion" value="todos" checked class="accent-rose-600 w-4 h-4" onchange="toggleOpcionesExportar('todos')">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir">📋 Exportar Todo</span>
                        <span class="block text-[10px] text-zinc-500">Incluye todo el historial de cambios sin filtros.</span>
                    </div>
                </label>

                <!-- Opción 2: Por Módulo -->
                <label class="flex flex-col gap-2 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="tipo_exportacion" value="modulo" class="accent-rose-600 w-4 h-4" onchange="toggleOpcionesExportar('modulo')">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-noir">🏷️ Filtrar por Módulo</span>
                            <span class="block text-[10px] text-zinc-500">Exporta los registros de una tabla específica.</span>
                        </div>
                    </div>
                    <select id="export_select_modulo" disabled class="w-full bg-white border border-rose-200 text-xs rounded-xl px-3 py-2 text-noir focus:outline-none disabled:opacity-50 transition-opacity mt-1">
                        ${opcionesModulos}
                    </select>
                </label>

                <!-- Opción 3: Por Usuario -->
                <label class="flex flex-col gap-2 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="tipo_exportacion" value="usuario" class="accent-rose-600 w-4 h-4" onchange="toggleOpcionesExportar('usuario')">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-noir">👤 Filtrar por Usuario</span>
                            <span class="block text-[10px] text-zinc-500">Exporta las acciones realizadas por un usuario.</span>
                        </div>
                    </div>
                    <select id="export_select_usuario" disabled class="w-full bg-white border border-rose-200 text-xs rounded-xl px-3 py-2 text-noir focus:outline-none disabled:opacity-50 transition-opacity mt-1">
                        ${opcionesUsuarios}
                    </select>
                </label>

                <!-- Opción 4: Por Fechas -->
                <label class="flex flex-col gap-2 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="tipo_exportacion" value="fecha" class="accent-rose-600 w-4 h-4" onchange="toggleOpcionesExportar('fecha')">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-noir">📅 Filtrar por Rango de Fechas</span>
                            <span class="block text-[10px] text-zinc-500">Exporta logs dentro de un periodo de tiempo.</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 mt-1">
                        <input type="date" id="export_input_desde" disabled class="bg-white border border-rose-200 px-3 py-2 rounded-xl w-full text-xs text-noir disabled:opacity-50">
                        <input type="date" id="export_input_hasta" disabled class="bg-white border border-rose-200 px-3 py-2 rounded-xl w-full text-xs text-noir disabled:opacity-50">
                    </div>
                </label>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Descargar Excel',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#181114',
        allowOutsideClick: false, // Evita que se cierre al hacer clic fuera del modal
        allowEscapeKey: false,     // Evita que se cierre presionando la tecla Escape
        customClass: {
            popup: 'rounded-3xl border border-rose-200/80 shadow-2xl',
            title: 'font-serif text-xl font-bold text-noir',
            confirmButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-4 py-3',
            cancelButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-4 py-3'
        },
        preConfirm: () => {
            let seleccion = document.querySelector('input[name="tipo_exportacion"]:checked').value;
            let tabla = '';
            let usuario = '';
            let fechaDesde = '';
            let fechaHasta = '';

            if (seleccion === 'modulo') {
                tabla = document.getElementById('export_select_modulo').value;
                if (!tabla) {
                    Swal.showValidationMessage('Por favor selecciona un módulo válido.');
                    return false;
                }
            } else if (seleccion === 'usuario') {
                usuario = document.getElementById('export_select_usuario').value;
                if (!usuario) {
                    Swal.showValidationMessage('Por favor selecciona un usuario válido.');
                    return false;
                }
            } else if (seleccion === 'fecha') {
                fechaDesde = document.getElementById('export_input_desde').value;
                fechaHasta = document.getElementById('export_input_hasta').value;
                if (!fechaDesde || !fechaHasta) {
                    Swal.showValidationMessage('Por favor completa ambas fechas.');
                    return false;
                }
                if (fechaDesde > fechaHasta) {
                    Swal.showValidationMessage('La fecha inicial no puede ser mayor que la fecha final.');
                    return false;
                }
            }

            return { tabla, usuario, fechaDesde, fechaHasta };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            let filtros = result.value;
            
            let url = "../../controllers/crud_auditoria.php?";
            url += "fecha_desde=" + encodeURIComponent(filtros.fechaDesde || '');
            url += "&fecha_hasta=" + encodeURIComponent(filtros.fechaHasta || '');
            url += "&tabla=" + encodeURIComponent(filtros.tabla || '');
            url += "&usuario=" + encodeURIComponent(filtros.usuario || '');

            const iframe = document.createElement("iframe");
            iframe.style.display = "none";
            iframe.src = url;
            document.body.appendChild(iframe);

            Swal.fire({
                icon: "success",
                title: "Descarga iniciada",
                text: "El archivo se está descargando correctamente.",
                confirmButtonText: "OK",
                confirmButtonColor: '#e11d48',
                allowOutsideClick: false,
                allowEscapeKey: false
            }).then((res) => {
                if (res.isConfirmed) {
                    location.reload();
                }
            });
        }
    });
});

//////////////////////////////////////////////////////////////
///////////////////////// BUSCAR //////////////////////////
//////////////////////////////////////////////////////////////

const buscadorAuditoria = document.getElementById("buscador-auditoria");
// CORREGIDO: Apunta al tbody de la tabla nueva (#cuerpo-auditorias)
const cuerpoAuditorias = document.getElementById("cuerpo-auditorias");

let temporizadorAuditoria;

buscadorAuditoria?.addEventListener("input", function () {
    clearTimeout(temporizadorAuditoria);
    temporizadorAuditoria = setTimeout(() => {
        buscarAuditoria(this.value.trim());
    }, 300);
});

function buscarAuditoria(texto) {
    fetch("../../controllers/crud_auditoria.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "accion=buscar&buscar=" + encodeURIComponent(texto)
    })
    .then(response => response.json())
    .then(data => {
        cuerpoAuditorias.innerHTML = "";

        if (!data.success || data.auditoria.length === 0) {
            cuerpoAuditorias.innerHTML = `
                <tr>
                    <td colspan="7" class="py-12 text-center text-zinc-400 italic">
                        No se encontraron registros de auditoría.
                    </td>
                </tr>
            `;
            return;
        }

        data.auditoria.forEach(cambio => {
            let modulo = cambio.tabla_afectada;
            const esEventoCompra = (cambio.campo_modificado || "").toLowerCase().includes("compra") || modulo === "compras";

            if (esEventoCompra) {
                modulo = "Compras";
            } else {
                switch (modulo) {
                    case "productos":
                    case "variantes_producto":
                        modulo = "Productos";
                        break;
                    case "proveedores": modulo = "Proveedores"; break;
                    case "categorias": modulo = "Categorías"; break;
                    case "marcas": modulo = "Marcas"; break;
                    case "usuarios": modulo = "Usuarios"; break;
                    case "accesos": modulo = "Accesos"; break;
                    case "compras": modulo = "Compras"; break;
                    case "ventas": modulo = "Ventas"; break;
                    case "cajas": modulo = "Caja y Turnos"; break;
                    case "clientes": modulo = "Clientes"; break;
                    case "abonos_credito": modulo = "Créditos y Abonos"; break;
                    case "promociones": modulo = "Promociones"; break;
                    case "regalias": modulo = "Regalías"; break;
                    case "promociones_regalias": modulo = "Promos de Regalía"; break;
                    case "configuracion_web": modulo = "Configuración Web"; break;
                    case "respaldos": modulo = "Respaldos"; break;
                    default: modulo = cambio.tabla_afectada.replace(/_/g, ' ');
                }
            }

            // Renderizado adaptado al nuevo diseño de la tabla
            let campoMostrar = cambio.campo_modificado ?? '';
            let textoDirecto = false;
            if (cambio.tabla_afectada === 'compras' && campoMostrar === 'Estado' && (cambio.valor_nuevo || '').toUpperCase().includes('CANCELADO')) {
                campoMostrar = 'Solicitud de compra cancelada';
            }
            if (cambio.tabla_afectada === 'ventas') {
                textoDirecto = true;
                const rawV = campoMostrar.toLowerCase();
                if (rawV.includes('anulad')) campoMostrar = 'Venta anulada';
                else if (rawV.includes('crédito') || rawV.includes('credito')) campoMostrar = 'Venta al crédito registrada';
                else campoMostrar = 'Venta exitosa';
            }
            if (cambio.tabla_afectada === 'cajas') {
                textoDirecto = true;
                const cUp = campoMostrar.trim().toUpperCase();
                if (cUp === 'APERTURA') campoMostrar = 'Caja aperturada correctamente';
                else if (cUp === 'CIERRE') campoMostrar = 'Caja cerrada correctamente';
                else if (cUp === 'ENTRADA CAJA') campoMostrar = 'Entrada registrada en caja';
                else if (cUp === 'RETIRO CAJA') campoMostrar = 'Retiro registrado en caja';
                else if (cUp === 'CONFIG CAJA ADMIN') campoMostrar = cambio.valor_nuevo || 'Configuración de caja actualizada';
            }
            if (cambio.tabla_afectada === 'accesos' || cambio.tabla_afectada === 'regalias' || cambio.tabla_afectada === 'promociones_regalias') {
                textoDirecto = true;
            }
            if (cambio.tabla_afectada === 'clientes') {
                textoDirecto = true;
                const cLow = campoMostrar.toLowerCase();
                if (cLow.includes('nuevo')) campoMostrar = 'Cliente registrado';
                else if (cLow.includes('edici')) campoMostrar = 'Datos del cliente actualizados';
                else if (cLow.includes('estado')) campoMostrar = ((cambio.valor_nuevo || '').trim().toLowerCase() === 'activo') ? 'Cliente reactivado' : 'Cliente inactivado';
            }
            if (cambio.tabla_afectada === 'abonos_credito') {
                textoDirecto = true;
                const aLow = campoMostrar.toLowerCase();
                if (aLow.includes('anul')) {
                    campoMostrar = 'Abono anulado';
                } else {
                    const m = (cambio.valor_nuevo || '').match(/Monto:\s*(C\$\s*[0-9,\.]+)/i);
                    campoMostrar = 'Abono registrado' + (m ? ` (${m[1].trim()})` : '');
                }
            }

            campoMostrar = campoMostrar
                .replace(/Imagen_Url/gi, 'Imagen')
                .replace(/Precio_Venta/gi, 'Precio de Venta')
                .replace(/Stock_Minimo/gi, 'Stock Mínimo')
                .replace(/Stock_Maximo/gi, 'Stock Máximo')
                .replace(/Descripcion/gi, 'Descripción')
                .replace(/\bSku\b/gi, 'SKU')
                .replace(/Categoria_Id/gi, 'Categoría')
                .replace(/Proveedor_Id/gi, 'Proveedor');

            let esBajaOReactivacion = false;
            if (cambio.tabla_afectada === 'productos' || cambio.tabla_afectada === 'variantes_producto') {
                const valNvoUpper = (cambio.valor_nuevo || '').trim().toLowerCase();
                if (campoMostrar === 'Estado') {
                    if (valNvoUpper === 'inactivo') {
                        campoMostrar = 'producto dado de baja';
                        esBajaOReactivacion = true;
                    } else if (valNvoUpper === 'activo') {
                        campoMostrar = 'producto reactivado';
                        esBajaOReactivacion = true;
                    }
                } else if (campoMostrar.toLowerCase() === 'producto dado de baja' || campoMostrar.toLowerCase() === 'producto reactivado') {
                    esBajaOReactivacion = true;
                }
            }

            const htmlCampoSuceso = textoDirecto
                ? `<span class="font-bold text-noir">${campoMostrar}</span>`
                : (esBajaOReactivacion
                    ? `Modificación: <span class="font-bold text-noir">${campoMostrar}</span>`
                    : `Modificación en <span class="font-bold text-noir">${campoMostrar}</span>`);

            cuerpoAuditorias.innerHTML += `
                <tr class="hover:bg-rose-50/40 transition-colors cursor-pointer"
                    data-tabla="${modulo}"
                    data-elemento="${cambio.elemento_modificado ?? ''}"
                    data-campo="${campoMostrar}"
                    data-anterior="${cambio.valor_anterior ?? ''}"
                    data-nuevo="${cambio.valor_nuevo ?? ''}"
                    data-usuario="${cambio.usuario ?? ''}"
                    data-fecha="${formatearFecha(cambio.fecha)}">

                    <!-- ID LOG -->
                    <td class="py-4 px-6 font-mono font-bold text-rose-700">
                        #${cambio.id_log ?? ''}
                    </td>

                    <!-- TIMESTAMP -->
                    <td class="py-4 px-6 whitespace-nowrap text-zinc-600 text-xs">
                        ${formatearFecha(cambio.fecha)}
                    </td>

                    <!-- USUARIO RESPONSABLE -->
                    <td class="py-4 px-6 font-bold text-noir">
                        ${cambio.usuario ?? 'Sistema'}
                    </td>

                    <!-- MÓDULO / TABLA -->
                    <td class="py-4 px-6">
                        <span class="px-3 py-1 rounded-full bg-rose-100/80 text-rose-800 text-xs font-semibold uppercase">
                            ${modulo}
                        </span>
                    </td>

                    <!-- ELEMENTO MODIFICADO -->
                    <td class="py-4 px-6 font-bold text-primary">
                        ${cambio.elemento_modificado ?? ''}
                    </td>

                    <!-- CAMPO / SUCESO -->
                    <td class="py-4 px-6 text-xs text-zinc-700">
                        ${htmlCampoSuceso}
                    </td>

                    <!-- ACCIONES -->
                    <td class="py-4 px-6 text-center">
                        <div class="flex items-center justify-center gap-2" onclick="event.stopPropagation()">
                            <button type="button" class="w-10 h-10 rounded-2xl bg-[#ffe4e6] text-[#be123c] hover:bg-[#fecdd3] flex items-center justify-center transition-all cursor-pointer shadow-2xs" title="Ver detalles">
                                <span class="material-symbols-outlined text-lg">visibility</span>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });

        // Reactivar eventos del modal para las nuevas filas inyectadas
        activarEventosAuditoria();
    })
    .catch(error => {
        console.error("Error al buscar auditoría:", error);
    });
}

function formatearFecha(fecha) {
    if (!fecha) return "";
    const f = new Date(fecha);
    return f.toLocaleString("es-NI", {
        day: "2-digit",
        month: "2-digit",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit"
    });
}