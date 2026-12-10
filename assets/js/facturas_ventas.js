/**
 * Lógica para la vista de Facturas de Ventas (historial_fac.php)
 */

const TASA_CAMBIO_FACTURAS = 36.62;

// ============================================================================
// 1. FILTRADO DE LA TABLA DE FACTURAS (BÚSQUEDA, CAJA/TURNO Y FECHA)
// ============================================================================
function filtrarTablaGeneral(tablaId, valor) {
    aplicarFiltrosFacturas();
}

function filtrarPorCaja(cajaId) {
    aplicarFiltrosFacturas();
}

function limpiarFiltroFecha() {
    const inputFecha = document.getElementById("filtro-fecha-admin");
    if (inputFecha) {
        inputFecha.value = "";
        aplicarFiltrosFacturas();
    }
}

function aplicarFiltrosFacturas() {
    const inputBuscar = document.getElementById("filtro-facturas");
    const selectCaja = document.getElementById("filtro-caja-select");
    const inputFecha = document.getElementById("filtro-fecha-admin");
    const selectEstado = document.getElementById("filtro-estado-select");

    const q = (inputBuscar?.value || '').toLowerCase().trim();
    const cajaFiltro = (selectCaja?.value || 'todas').trim();
    const fechaFiltro = (inputFecha?.value || '').trim();
    const estadoFiltro = (selectEstado?.value || 'todos').toUpperCase().trim();

    const filas = document.querySelectorAll(`#cuerpo-facturas tr.fila-factura`);
    let visibles = 0;
    let sumaTotal = 0;

    filas.forEach(fila => {
        const texto = fila.textContent.toLowerCase();
        const filaCaja = (fila.getAttribute('data-caja') || '').trim();
        const filaFecha = (fila.getAttribute('data-fecha') || '').trim();
        const esAnulada = fila.getAttribute('data-anulada') === '1';

        const coincideTexto = !q || texto.includes(q);
        const coincideCaja = (cajaFiltro === 'todas') || (filaCaja === cajaFiltro);
        const coincideFecha = !fechaFiltro || (filaFecha === fechaFiltro);
        const coincideEstado = (estadoFiltro === 'TODOS') ||
            (estadoFiltro === 'ANULADO' && esAnulada) ||
            (estadoFiltro === 'COMPLETADO' && !esAnulada);

        if (coincideTexto && coincideCaja && coincideFecha && coincideEstado) {
            fila.style.display = '';
            visibles++;
            if (!esAnulada) {
                const totalUSD = parseFloat(fila.getAttribute('data-total') || 0);
                sumaTotal += totalUSD;
            }
        } else {
            fila.style.display = 'none';
        }
    });

    // Actualizar celda de suma en tfoot si se filtra en tiempo real
    const celdaSuma = document.querySelector('.col-suma-total');
    if (celdaSuma && q !== '') {
        celdaSuma.innerHTML = `
            <span class="font-serif font-black text-lg sm:text-xl text-rose-700 block leading-tight">
              C$ ${sumaTotal.toFixed(2)}
            </span>
            <span class="text-[10px] text-zinc-600 font-bold block mt-0.5">
              ≈ $${(sumaTotal / TASA_CAMBIO_FACTURAS).toFixed(2)} USD
            </span>
        `;
    }

    const lblContador = document.getElementById('contador-facturas-visibles');
    if (lblContador) {
        lblContador.textContent = `${visibles} venta(s) · Total: C$ ${sumaTotal.toFixed(2)}`;
    }

    const msgVacio = document.getElementById('sin-resultados-facturas');
    if (msgVacio) {
        msgVacio.style.display = (visibles === 0 && filas.length > 0) ? '' : 'none';
    }
}

// ============================================================================
// 2. VER DETALLE DE LA FACTURA EN MODAL
// ============================================================================
async function verDetalleVenta(ventaId) {
    const modal = document.getElementById("modalDetalleFactura");
    const cargando = document.getElementById("detalle-factura-cargando");
    const contenido = document.getElementById("detalle-factura-contenido");

    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    }
    if (cargando) cargando.classList.remove("hidden");
    if (contenido) contenido.classList.add("hidden");

    try {
        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_pos.php?accion=obtener_factura&id=${ventaId}`);
        const data = await res.json();

        if (data.status === "success") {
            const fac = data.factura;
            const items = data.items || [];

            document.getElementById("modal-fac-numero").textContent = fac.numero_factura;
            document.getElementById("modal-fac-fecha").textContent = fac.fecha_legible;
            document.getElementById("modal-fac-cajero").textContent = fac.cajero;
            document.getElementById("modal-fac-cliente").textContent = fac.cliente;
            document.getElementById("modal-fac-metodo").textContent = (fac.tipo_venta === 'CREDITO') ? 'CRÉDITO / FIADO' : fac.metodo_pago;

            const badgeEstado = document.getElementById("modal-fac-estado");
            const esAnulada = (fac.estado === 'ANULADO' || fac.estado === 'CANCELADO');
            if (badgeEstado) {
                if (esAnulada) {
                    badgeEstado.textContent = 'ANULADA';
                    badgeEstado.className = "px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-red-100 text-red-700";
                } else if (fac.tipo_venta === 'CREDITO' && parseFloat(fac.saldo_pendiente || 0) > 0) {
                    badgeEstado.textContent = fac.estado_pago || 'PENDIENTE';
                    badgeEstado.className = "px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-900";
                } else {
                    badgeEstado.textContent = fac.tipo_venta === 'CREDITO' ? 'PAGADO' : 'COMPLETADA';
                    badgeEstado.className = "px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-700";
                }
            }

            const tbody = document.getElementById("modal-fac-items");
            if (tbody) {
                tbody.innerHTML = "";
                items.forEach(it => {
                    const esReg = (it.tipo_precio === 'REGALIA');
                    const sub = esReg ? 0 : (it.cantidad * it.precio);
                    const badgeMayor = (!esReg && it.tipo_precio === 'MAYORISTA')
                        ? `<span class="ml-1.5 px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase bg-amber-100 text-amber-900 border border-amber-300">Por Mayor</span>`
                        : '';
                    const badgeRegalia = esReg
                        ? `<span class="ml-1.5 px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase bg-emerald-100 text-emerald-800 border border-emerald-300">🎁 ${it.promo_regalia_nombre ? ('Promo: ' + it.promo_regalia_nombre) : 'Regalía'}</span>`
                        : '';
                    tbody.innerHTML += `
                        <tr class="${esReg ? 'bg-emerald-50/40' : 'hover:bg-rose-50/40'}">
                            <td class="py-2.5 px-3 font-semibold text-noir">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span>${it.nombre}</span>
                                    ${badgeMayor}
                                    ${badgeRegalia}
                                </div>
                            </td>
                            <td class="py-2.5 px-3 font-mono text-zinc-500 text-[11px]">${it.sku}</td>
                            <td class="py-2.5 px-3 text-center font-bold text-noir">${it.cantidad}</td>
                            <td class="py-2.5 px-3 text-right font-medium text-noir">${esReg ? '<span class="text-emerald-700 font-bold">GRATIS</span>' : `C$ ${it.precio.toFixed(2)}`}</td>
                            <td class="py-2.5 px-3 text-right font-bold ${esReg ? 'text-emerald-700' : 'text-rose-700'}">${esReg ? 'C$ 0.00' : `C$ ${sub.toFixed(2)}`}</td>
                        </tr>
                    `;
                });
            }

            document.getElementById("modal-fac-total-usd").textContent = `C$ ${fac.total.toFixed(2)}`;
            document.getElementById("modal-fac-total-nio").textContent = `≈ $${(fac.total / TASA_CAMBIO_FACTURAS).toFixed(2)} USD (T.C. ${TASA_CAMBIO_FACTURAS.toFixed(2)})`;
            const lblCredRes = document.getElementById("modal-fac-credito-resumen");
            if (lblCredRes) {
                if (fac.tipo_venta === 'CREDITO') {
                    lblCredRes.textContent = `Pagado: C$ ${parseFloat(fac.monto_pagado || 0).toFixed(2)} · Saldo pendiente: C$ ${parseFloat(fac.saldo_pendiente || 0).toFixed(2)} · Próx. pago: ${fac.fecha_proximo_pago || 'Flexible'}`;
                    lblCredRes.classList.remove("hidden");
                } else {
                    lblCredRes.classList.add("hidden");
                }
            }

            const btnImprimir = document.getElementById("btn-modal-reimprimir");
            if (btnImprimir) {
                btnImprimir.onclick = () => imprimirTicketVenta(fac.id);
            }

            if (cargando) cargando.classList.add("hidden");
            if (contenido) contenido.classList.remove("hidden");
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'No se pudo cargar la factura.',
                confirmButtonColor: '#e11d48'
            });
            cerrarModalDetalleFactura();
        }
    } catch (err) {
        console.error(err);
        Swal.fire({
            icon: 'error',
            title: 'Error de conexión',
            text: 'No se pudo comunicar con el servidor.',
            confirmButtonColor: '#e11d48'
        });
        cerrarModalDetalleFactura();
    }
}

function cerrarModalDetalleFactura() {
    const modal = document.getElementById("modalDetalleFactura");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

// ============================================================================
// 3. REIMPRESIÓN DE TICKET POS DE VENTA
// ============================================================================
async function imprimirTicketVenta(ventaId) {
    try {
        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_pos.php?accion=obtener_factura&id=${ventaId}`);
        const data = await res.json();

        if (data.status !== "success" || !data.factura) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'No se pudo obtener los datos para imprimir.',
                confirmButtonColor: '#e11d48'
            });
            return;
        }

        const fac = data.factura;
        const items = data.items || [];
        const rutaLogo = `${window.APP_BASE || ''}/assets/img/garagon_logo_formal_corners.png`;

        let filasProductos = "";
        items.forEach(i => {
            const esReg = (i.tipo_precio === 'REGALIA');
            const precioUnit = esReg ? 0 : (parseFloat(i.precio) || 0);
            const importe = i.cantidad * precioUnit;
            const etiquetaMayor = (!esReg && i.tipo_precio === 'MAYORISTA')
                ? ` <span style="font-size: 7.5px; font-weight: 800; background: #fef3c7; color: #92400e; padding: 1px 3px; border-radius: 3px; border: 0.5px solid #fde68a;">[POR MAYOR]</span>`
                : '';
            const etiquetaRegalia = esReg
                ? ` <span style="font-size: 7.5px; font-weight: 800; background: #dcfce7; color: #166534; padding: 1px 3px; border-radius: 3px; border: 0.5px solid #86efac;">[REGALÍA]</span>`
                : '';
            filasProductos += `
                <tr style="border-bottom: 1px solid rgba(0,0,0,0.08);">
                    <td style="text-align: center; padding: 5px 2px; font-weight: 700;">${i.cantidad}</td>
                    <td style="padding: 5px 4px;">
                        <div style="font-weight: 700; font-size: 10px;">${i.nombre.toUpperCase()}${etiquetaMayor}${etiquetaRegalia}</div>
                        <div style="font-size: 8.5px; color: #4b5563;">SKU: ${i.sku || 'S/N'} · ${esReg ? 'CORTESÍA GRATIS' : `C$ ${precioUnit.toFixed(2)} c/u`}</div>
                    </td>
                    <td style="text-align: right; padding: 5px 2px; font-weight: 800;">${esReg ? 'GRATIS' : `C$ ${importe.toFixed(2)}`}</td>
                </tr>
            `;
        });

        const cambioTexto = `C$ ${fac.cambio.toFixed(2)}`;
        const pagoTexto = `C$ ${fac.monto_recibido.toFixed(2)}`;

        const ventana = window.open('', '_blank');
        if (!ventana) {
            Swal.fire({
                icon: 'warning',
                title: 'Ventana bloqueada',
                text: 'Por favor permite las ventanas emergentes en tu navegador para imprimir la factura.',
                confirmButtonColor: '#e11d48'
            });
            return;
        }

        ventana.document.write(`
            <!DOCTYPE html>
            <html lang="es">
            <head>
                <meta charset="UTF-8">
                <title>Factura ${fac.numero_factura}</title>
                <style>
                    @page { size: 80mm auto; margin: 3mm 4mm; }
                    body {
                        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
                        font-size: 10px;
                        line-height: 1.35;
                        color: #111827;
                        margin: 0;
                        padding: 6px 2px;
                        background: #fff;
                    }
                    .ticket-box { position: relative; max-width: 74mm; margin: 0 auto; overflow: hidden; }
                    .watermark-container {
                        position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
                        width: 260px; height: 260px; opacity: 0.25; pointer-events: none; z-index: 0;
                    }
                    .watermark-container img { width: 100%; height: 100%; object-fit: contain; }
                    .ticket-content { position: relative; z-index: 1; }
                    .text-center { text-align: center; }
                    .line-solid { border-top: 1.5px solid #111827; margin: 6px 0; }
                    .line-dashed { border-top: 1px dashed #6b7280; margin: 6px 0; }
                    table.detalle-table { width: 100%; border-collapse: collapse; margin: 4px 0; }
                    table.detalle-table th {
                        border-top: 1px solid #111827; border-bottom: 1px solid #111827;
                        padding: 4px 2px; font-size: 8.5px; font-weight: 800; text-transform: uppercase;
                    }
                </style>
            </head>
            <body>
                <div class="ticket-box">
                    <div class="watermark-container">
                        <img id="logo-watermark-img" src="${rutaLogo}" alt="Logo Garagon">
                    </div>
                    <div class="ticket-content">
                        <div class="text-center">
                            <div style="font-size: 14px; font-weight: 900;">PERFUMERÍA GARAGON</div>
                            <div style="font-size: 8.5px; font-weight: 700; color: #374151; text-transform: uppercase;">Alta Perfumería & Fragancias de Lujo</div>
                            <div style="font-size: 8px; color: #4b5563; margin-top: 2px;">Managua, Nicaragua</div>
                        </div>
                        <div class="line-solid"></div>
                        <div class="text-center">
                            <div style="font-size: 10.5px; font-weight: 900;">${fac.tipo_venta === 'CREDITO' ? 'COMPROBANTE DE VENTA AL CRÉDITO' : 'FACTURA DE VENTA'}</div>
                            <div style="font-size: 11px; font-weight: 800;">${fac.numero_factura}</div>
                            <div style="font-size: 8.5px; color: #4b5563;">Fecha: ${fac.fecha} · Hora: ${fac.hora}</div>
                            <div style="font-size: 8.5px; color: #4b5563;">Cajero: ${fac.cajero}</div>
                            <div style="font-size: 9px; font-weight: 700; color: #111827; margin-top: 2px;">Cliente: ${fac.cliente}</div>
                        </div>
                        <div class="line-dashed"></div>
                        <table class="detalle-table">
                            <thead>
                                <tr>
                                    <th style="width: 15%; text-align: center;">CANT</th>
                                    <th style="width: 60%; text-align: left;">DESCRIPCIÓN</th>
                                    <th style="width: 25%; text-align: right;">TOTAL</th>
                                </tr>
                            </thead>
                            <tbody>${filasProductos}</tbody>
                        </table>
                        <div class="line-solid"></div>
                        <div style="display:flex; justify-content:space-between; font-size:9.5px;">
                            <span>Subtotal:</span><b>C$ ${fac.subtotal.toFixed(2)}</b>
                        </div>
                        <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:900; margin-top:3px;">
                            <span>TOTAL CÓRDOBAS:</span><span>C$ ${fac.total.toFixed(2)}</span>
                        </div>
                        <div style="display:flex; justify-content:space-between; font-size:9.5px; font-weight:700; color:#4b5563;">
                            <span>EQUIVALENTE USD:</span><span>$${(fac.total / TASA_CAMBIO_FACTURAS).toFixed(2)} USD</span>
                        </div>
                        <div class="line-dashed"></div>
                        ${fac.tipo_venta === 'CREDITO' ? `
                            <div style="display:flex; justify-content:space-between; font-size:9.5px;">
                                <span>Pagado / Abonado:</span><b>C$ ${parseFloat(fac.monto_pagado || 0).toFixed(2)}</b>
                            </div>
                            <div style="display:flex; justify-content:space-between; font-size:11px; font-weight:900; margin-top:2px;">
                                <span>SALDO PENDIENTE:</span><span>C$ ${parseFloat(fac.saldo_pendiente || 0).toFixed(2)}</span>
                            </div>
                            <div style="display:flex; justify-content:space-between; font-size:9px; color:#374151;">
                                <span>Próximo pago:</span><b>${fac.fecha_proximo_pago || 'Flexible'}</b>
                            </div>
                        ` : `
                            <div style="display:flex; justify-content:space-between; font-size:9.5px;">
                                <span>Método / Recibido:</span><b>${fac.metodo_pago} (${pagoTexto})</b>
                            </div>
                            <div style="display:flex; justify-content:space-between; font-size:10px; font-weight:800;">
                                <span>Cambio:</span><span>${cambioTexto}</span>
                            </div>
                        `}
                        <div class="text-center" style="margin-top: 12px; font-size: 8.5px; font-weight: 700;">
                            ¡GRACIAS POR SU COMPRA!
                        </div>
                    </div>
                </div>
                <script>
                    const imgW = document.getElementById('logo-watermark-img');
                    function doPrint() { window.focus(); window.print(); window.close(); }
                    if (imgW.complete) { setTimeout(doPrint, 100); }
                    else { imgW.onload = doPrint; imgW.onerror = doPrint; }
                </script>
            </body>
            </html>
        `);
        ventana.document.close();
    } catch (err) {
        console.error(err);
        Swal.fire({
            icon: 'error',
            title: 'Error al imprimir',
            text: 'Ocurrió un error al preparar la impresión de la factura.',
            confirmButtonColor: '#e11d48'
        });
    }
}

// ============================================================================
// 4. ANULAR FACTURA DE VENTA CON CONFIRMACIÓN SWEETALERT2
// ============================================================================
function confirmarAnularFactura(ventaId, numFactura) {
    Swal.fire({
        title: '¿Anular esta factura?',
        html: `¿Estás seguro de que deseas anular la factura <b>#${numFactura}</b>?<br><br><span class="text-xs text-rose-800">Los perfumes y variantes vendidos reingresarán automáticamente al inventario.</span>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#181114',
        confirmButtonText: 'Sí, anular factura',
        cancelButtonText: 'Cancelar',
        reverseButtons: true
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const datos = new FormData();
                datos.append("accion", "anular_venta");
                datos.append("id", ventaId);

                const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_pos.php`, {
                    method: "POST",
                    body: datos
                });
                const data = await res.json();

                if (data.status === "success") {
                    await Swal.fire({
                        icon: 'success',
                        title: 'Factura Anulada',
                        text: data.message,
                        confirmButtonColor: '#e11d48'
                    });
                    window.location.reload();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo anular',
                        text: data.message || 'Ocurrió un error al anular la factura.',
                        confirmButtonColor: '#e11d48'
                    });
                }
            } catch (err) {
                console.error(err);
                Swal.fire({
                    icon: 'error',
                    title: 'Error de conexión',
                    text: 'No se pudo comunicar con el servidor.',
                    confirmButtonColor: '#e11d48'
                });
            }
        }
    });
}

// ============================================================================
// 5. EXPORTAR FACTURAS (MODAL SWEETALERT2 AVANZADO)
// ============================================================================
window.toggleOpcionesExportar = function(tipo) {
    const selectCaja = document.getElementById('export_select_caja');
    const selectUsuario = document.getElementById('export_select_usuario');
    const selectEstado = document.getElementById('export_select_estado');
    const inputDesde = document.getElementById('export_input_desde');
    const inputHasta = document.getElementById('export_input_hasta');

    if (selectCaja) selectCaja.disabled = (tipo !== 'caja');
    if (selectUsuario) selectUsuario.disabled = (tipo !== 'usuario');
    if (selectEstado) selectEstado.disabled = (tipo !== 'estado');
    if (inputDesde) inputDesde.disabled = (tipo !== 'fecha');
    if (inputHasta) inputHasta.disabled = (tipo !== 'fecha');
};

function modalExportarReporte(tipo) {
    modalExportarFacturas();
}

function modalExportarFacturas() {
    const esAdmin = (typeof ES_ADMIN_FACTURAS !== 'undefined') ? ES_ADMIN_FACTURAS : true;

    // Obtener opciones de cajas existentes
    let opcionesCajas = document.getElementById('filtro-caja-select')?.innerHTML || '<option value="todas">Todas las cajas</option>';
    
    // Obtener opciones de usuarios si es admin
    let opcionesUsuarios = document.getElementById('lista-usuarios-exportar')?.innerHTML || '<option value="">Todos los vendedores y administradores</option>';

    // Bloque de filtro por usuario (exclusivo para administradores)
    const bloqueUsuario = esAdmin ? `
        <!-- Opción 3: Por Vendedor / Usuario (Solo Administrador) -->
        <label class="flex flex-col gap-2 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
            <div class="flex items-center gap-3">
                <input type="radio" name="tipo_exportacion" value="usuario" class="accent-rose-600 w-4 h-4 cursor-pointer" onchange="toggleOpcionesExportar('usuario')">
                <div class="min-w-0">
                    <span class="block text-xs font-bold text-noir">👤 Filtrar por Vendedor / Usuario</span>
                    <span class="block text-[10px] text-zinc-500">Exporta las ventas emitidas por un usuario o cajero específico.</span>
                </div>
            </div>
            <select id="export_select_usuario" disabled class="w-full bg-white border border-rose-200 text-xs rounded-xl px-3 py-2 text-noir font-medium focus:outline-none disabled:opacity-50 transition-opacity mt-1 cursor-pointer">
                ${opcionesUsuarios}
            </select>
        </label>
    ` : '';

    Swal.fire({
        title: 'Exportar Facturas de Ventas',
        html: `
            <div class="text-left space-y-3.5 pt-2">
                <p class="text-xs text-zinc-500 mb-2">Selecciona una modalidad para generar tu reporte de ventas en formato Excel:</p>
                
                <!-- Opción 1: Todo -->
                <label class="flex items-center gap-3 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <input type="radio" name="tipo_exportacion" value="todos" checked class="accent-rose-600 w-4 h-4 cursor-pointer" onchange="toggleOpcionesExportar('todos')">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir">📋 Exportar Todo</span>
                        <span class="block text-[10px] text-zinc-500">${esAdmin ? 'Incluye todo el historial de ventas de la tienda sin filtros.' : 'Incluye todas tus facturas de venta acumuladas.'}</span>
                    </div>
                </label>

                <!-- Opción 2: Por Turno / Caja -->
                <label class="flex flex-col gap-2 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="tipo_exportacion" value="caja" class="accent-rose-600 w-4 h-4 cursor-pointer" onchange="toggleOpcionesExportar('caja')">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-noir">🏷️ Filtrar por Turno / Caja</span>
                            <span class="block text-[10px] text-zinc-500">Exporta las ventas asociadas a un turno de caja específico.</span>
                        </div>
                    </div>
                    <select id="export_select_caja" disabled class="w-full bg-white border border-rose-200 text-xs rounded-xl px-3 py-2 text-noir font-medium focus:outline-none disabled:opacity-50 transition-opacity mt-1 cursor-pointer">
                        ${opcionesCajas}
                    </select>
                </label>

                ${bloqueUsuario}

                <!-- Opción: Por Estado -->
                <label class="flex flex-col gap-2 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="tipo_exportacion" value="estado" class="accent-rose-600 w-4 h-4 cursor-pointer" onchange="toggleOpcionesExportar('estado')">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-noir">⚡ Filtrar por Estado</span>
                            <span class="block text-[10px] text-zinc-500">Exporta únicamente facturas según su estado (Completadas o Anuladas).</span>
                        </div>
                    </div>
                    <select id="export_select_estado" disabled class="w-full bg-white border border-rose-200 text-xs rounded-xl px-3 py-2 text-noir font-medium focus:outline-none disabled:opacity-50 transition-opacity mt-1 cursor-pointer">
                        <option value="COMPLETADO">Solo Ventas Completadas</option>
                        <option value="CREDITO">Solo Ventas al Crédito</option>
                        <option value="ANULADO">Solo Ventas Anuladas</option>
                    </select>
                </label>

                <!-- Opción 4: Por Fechas -->
                <label class="flex flex-col gap-2 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="tipo_exportacion" value="fecha" class="accent-rose-600 w-4 h-4 cursor-pointer" onchange="toggleOpcionesExportar('fecha')">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-noir">📅 Filtrar por Rango de Fechas</span>
                            <span class="block text-[10px] text-zinc-500">Exporta ventas dentro de un periodo de fechas determinado.</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 mt-1">
                        <div>
                            <span class="text-[10px] font-semibold text-zinc-500 block mb-0.5">Desde:</span>
                            <input type="date" id="export_input_desde" disabled class="bg-white border border-rose-200 px-3 py-2 rounded-xl w-full text-xs text-noir disabled:opacity-50 cursor-pointer">
                        </div>
                        <div>
                            <span class="text-[10px] font-semibold text-zinc-500 block mb-0.5">Hasta:</span>
                            <input type="date" id="export_input_hasta" disabled class="bg-white border border-rose-200 px-3 py-2 rounded-xl w-full text-xs text-noir disabled:opacity-50 cursor-pointer">
                        </div>
                    </div>
                </label>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Descargar Excel',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#181114',
        allowOutsideClick: false,
        allowEscapeKey: false,
        customClass: {
            popup: 'rounded-3xl border border-rose-200/80 shadow-2xl max-w-lg',
            title: 'font-serif text-xl font-bold text-noir',
            confirmButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-4 py-3 cursor-pointer',
            cancelButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-4 py-3 cursor-pointer'
        },
        preConfirm: () => {
            const radioChecked = document.querySelector('input[name="tipo_exportacion"]:checked');
            const seleccion = radioChecked ? radioChecked.value : 'todos';
            let cajaId = '';
            let usuarioId = '';
            let estado = '';
            let fechaDesde = '';
            let fechaHasta = '';

            if (seleccion === 'caja') {
                cajaId = document.getElementById('export_select_caja')?.value;
                if (!cajaId || cajaId === 'todas') {
                    Swal.showValidationMessage('Por favor selecciona una caja o turno específico.');
                    return false;
                }
            } else if (seleccion === 'usuario') {
                usuarioId = document.getElementById('export_select_usuario')?.value;
                if (!usuarioId) {
                    Swal.showValidationMessage('Por favor selecciona un vendedor o usuario válido.');
                    return false;
                }
            } else if (seleccion === 'estado') {
                estado = document.getElementById('export_select_estado')?.value;
                if (!estado) {
                    Swal.showValidationMessage('Por favor selecciona un estado válido.');
                    return false;
                }
            } else if (seleccion === 'fecha') {
                fechaDesde = document.getElementById('export_input_desde')?.value;
                fechaHasta = document.getElementById('export_input_hasta')?.value;
                if (!fechaDesde || !fechaHasta) {
                    Swal.showValidationMessage('Por favor completa ambas fechas.');
                    return false;
                }
                if (fechaDesde > fechaHasta) {
                    Swal.showValidationMessage('La fecha inicial no puede ser posterior a la fecha final.');
                    return false;
                }
            }

            return { seleccion, cajaId, usuarioId, estado, fechaDesde, fechaHasta };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const filtros = result.value;
            
            let url = `${window.APP_BASE || ''}/controllers/crud_pos.php?accion=exportar_facturas`;
            url += "&tipo_exportacion=" + encodeURIComponent(filtros.seleccion || 'todos');
            url += "&caja_id=" + encodeURIComponent(filtros.cajaId || '');
            url += "&usuario_id=" + encodeURIComponent(filtros.usuarioId || '');
            url += "&estado=" + encodeURIComponent(filtros.estado || '');
            url += "&fecha_desde=" + encodeURIComponent(filtros.fechaDesde || '');
            url += "&fecha_hasta=" + encodeURIComponent(filtros.fechaHasta || '');

            const iframe = document.createElement("iframe");
            iframe.style.display = "none";
            iframe.src = url;
            document.body.appendChild(iframe);

            Swal.fire({
                icon: "success",
                title: "Descarga iniciada",
                text: "El archivo Excel se está descargando correctamente.",
                confirmButtonText: "OK",
                confirmButtonColor: '#e11d48',
                allowOutsideClick: false,
                allowEscapeKey: false
            });
        }
    });
}
