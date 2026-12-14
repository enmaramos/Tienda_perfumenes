/**
 * Lógica del Módulo de Créditos y Abonos (views/admin/creditos.php)
 */

let monedaAbonoActual = "NIO";
let saldoActualModalAbono = 0;

function abrirModalAbono(ventaId, numFactura, clienteNombre, totalFactura, yaPagado, saldoPendiente) {
    if (!HAY_CAJA_ABIERTA_CREDITOS) {
        Swal.fire({
            icon: "warning",
            title: "Caja Cerrada",
            text: "Debes abrir un turno en Caja y Turnos antes de registrar abonos.",
            showCancelButton: true,
            confirmButtonColor: "#e11d48",
            cancelButtonColor: "#181114",
            confirmButtonText: "Ir a Caja y Turnos",
            cancelButtonText: "Cerrar"
        }).then((r) => {
            if (r.isConfirmed) window.location.href = `${window.APP_BASE || ''}/views/admin/caja_arqueo.php`;
        });
        return;
    }

    saldoActualModalAbono = parseFloat(saldoPendiente) || 0;
    document.getElementById("abono_venta_id").value = ventaId;
    document.getElementById("abono-subtitulo").textContent = `Factura #${numFactura}`;
    document.getElementById("abono_cliente_lbl").textContent = clienteNombre;
    document.getElementById("abono_total_pagado_lbl").textContent = `C$ ${parseFloat(totalFactura).toFixed(2)} / C$ ${parseFloat(yaPagado).toFixed(2)}`;
    document.getElementById("abono_saldo_actual_lbl").textContent = `C$ ${saldoActualModalAbono.toFixed(2)}`;
    document.getElementById("abono_monto_input").value = "";
    document.getElementById("abono_notas").value = "";

    seleccionarMonedaAbono("NIO");

    const modal = document.getElementById("modal-registrar-abono");
    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
        setTimeout(() => document.getElementById("abono_monto_input")?.focus(), 80);
    }
}

function cerrarModalAbono() {
    const modal = document.getElementById("modal-registrar-abono");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

function seleccionarMonedaAbono(moneda) {
    monedaAbonoActual = moneda === "USD" ? "USD" : "NIO";
    const btnNio = document.getElementById("btn-ab-moneda-nio");
    const btnUsd = document.getElementById("btn-ab-moneda-usd");

    if (btnNio && btnUsd) {
        if (monedaAbonoActual === "USD") {
            btnUsd.className = "px-3 py-1 rounded-lg bg-rose-600 text-white cursor-pointer";
            btnNio.className = "px-3 py-1 rounded-lg text-rose-800 cursor-pointer";
        } else {
            btnNio.className = "px-3 py-1 rounded-lg bg-rose-600 text-white cursor-pointer";
            btnUsd.className = "px-3 py-1 rounded-lg text-rose-800 cursor-pointer";
        }
    }
    actualizarPreviewAbono();
}

function liquidarTodoAbono() {
    const inp = document.getElementById("abono_monto_input");
    if (!inp) return;
    if (monedaAbonoActual === "USD") {
        inp.value = (saldoActualModalAbono / TASA_CAMBIO_CREDITOS).toFixed(2);
    } else {
        inp.value = saldoActualModalAbono.toFixed(2);
    }
    actualizarPreviewAbono();
}

function actualizarPreviewAbono() {
    const raw = parseFloat(document.getElementById("abono_monto_input")?.value || 0) || 0;
    const montoNIO = monedaAbonoActual === "USD" ? (raw * TASA_CAMBIO_CREDITOS) : raw;
    const nuevoSaldo = Math.max(0, saldoActualModalAbono - montoNIO);

    const lblEquiv = document.getElementById("abono_equiv_lbl");
    const lblNuevo = document.getElementById("abono_nuevo_saldo_lbl");

    if (lblEquiv) {
        if (raw <= 0) {
            lblEquiv.textContent = `Tasa referencial: C$ ${TASA_CAMBIO_CREDITOS.toFixed(2)} por $1 USD`;
        } else if (monedaAbonoActual === "USD") {
            lblEquiv.textContent = `Equivale a C$ ${montoNIO.toFixed(2)} (T.C. ${TASA_CAMBIO_CREDITOS.toFixed(2)})`;
        } else {
            lblEquiv.textContent = `Equivale a $${(raw / TASA_CAMBIO_CREDITOS).toFixed(2)} USD`;
        }
    }

    if (lblNuevo) {
        if (montoNIO > saldoActualModalAbono + 0.5) {
            lblNuevo.textContent = "Excede el saldo pendiente";
            lblNuevo.className = "font-bold text-xs text-red-600";
        } else {
            lblNuevo.textContent = `C$ ${nuevoSaldo.toFixed(2)}`;
            lblNuevo.className = "font-serif font-black text-lg text-emerald-700";
        }
    }
}

document.getElementById("form-registrar-abono")?.addEventListener("submit", async function (e) {
    e.preventDefault();

    const btn = document.getElementById("btn-submit-abono");
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin text-sm"></i> <span>Guardando...</span>`;
    }

    try {
        const fd = new FormData(this);
        fd.append("accion", "registrar_abono");
        fd.append("moneda", monedaAbonoActual);
        fd.append("metodo_pago", "EFECTIVO");

        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_creditos.php`, { method: "POST", body: fd });
        const data = await res.json();

        if (data.status === "success") {
            cerrarModalAbono();
            if (data.recibo) {
                imprimirReciboAbono(data.recibo);
            }
            await Swal.fire({
                icon: "success",
                title: "¡Abono Registrado!",
                html: `${data.message}<br>Nuevo saldo: <b>C$ ${parseFloat(data.recibo?.saldo_nuevo || 0).toFixed(2)}</b>`,
                confirmButtonColor: "#e11d48"
            });
            window.location.reload();
        } else {
            Swal.fire({ icon: "error", title: "No se pudo registrar", text: data.message, confirmButtonColor: "#e11d48" });
        }
    } catch (err) {
        Swal.fire({ icon: "error", title: "Error de conexión", text: "No se pudo comunicar con el servidor.", confirmButtonColor: "#e11d48" });
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = `<i class="ph-bold ph-printer text-sm"></i> <span>Guardar e Imprimir Recibo</span>`;
        }
    }
});

function imprimirReciboAbono(r) {
    const rutaLogo = `${window.APP_BASE || ''}/assets/img/garagon_logo_formal_corners.png`;
    const ventana = window.open("", "_blank");
    if (!ventana) return;

    const pagoTxt = r.moneda === "USD"
        ? `$${parseFloat(r.monto_original).toFixed(2)} USD (C$ ${parseFloat(r.monto_nio).toFixed(2)})`
        : `C$ ${parseFloat(r.monto_nio).toFixed(2)}`;

    ventana.document.write(`
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>Recibo de Abono #${r.abono_id}</title>
            <style>
                @page { size: 80mm auto; margin: 3mm 4mm; }
                body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; font-size: 10px; line-height: 1.4; color: #111827; margin: 0; padding: 6px 2px; }
                .box { position: relative; max-width: 74mm; margin: 0 auto; overflow: hidden; }
                .wm { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 220px; height: 220px; opacity: 0.2; z-index: 0; pointer-events: none; }
                .wm img { width: 100%; height: 100%; object-fit: contain; }
                .content { position: relative; z-index: 1; }
                .center { text-align: center; }
                .line { border-top: 1.5px solid #111827; margin: 6px 0; }
                .dash { border-top: 1px dashed #6b7280; margin: 6px 0; }
                .row { display: flex; justify-content: space-between; margin: 2px 0; }
            </style>
        </head>
        <body>
            <div class="box">
                <div class="wm"><img id="wm-img" src="${rutaLogo}" alt="Logo"></div>
                <div class="content">
                    <div class="center">
                        <div style="font-size:14px; font-weight:900;">PERFUMERÍA GARAGON</div>
                        <div style="font-size:8.5px; color:#374151;">Managua, Nicaragua</div>
                    </div>
                    <div class="line"></div>
                    <div class="center">
                        <div style="font-size:11px; font-weight:900;">RECIBO DE ABONO A CRÉDITO</div>
                        <div style="font-size:10px; font-weight:800;">Recibo #${r.abono_id} · Factura ${r.numero_factura}</div>
                        <div style="font-size:8.5px; color:#4b5563;">Fecha: ${r.fecha} · Cajero: ${r.cajero}</div>
                    </div>
                    <div class="dash"></div>
                    <div class="row"><span>Cliente:</span><b>${r.cliente}</b></div>
                    <div class="row"><span>Total Factura:</span><b>C$ ${parseFloat(r.total_factura).toFixed(2)}</b></div>
                    <div class="row"><span>Saldo Anterior:</span><b>C$ ${parseFloat(r.saldo_anterior).toFixed(2)}</b></div>
                    <div class="dash"></div>
                    <div class="row" style="font-size:12px; font-weight:900;"><span>ABONO RECIBIDO:</span><span>${pagoTxt}</span></div>
                    <div class="row" style="font-size:11px; font-weight:900; margin-top:3px;"><span>SALDO RESTANTE:</span><span>C$ ${parseFloat(r.saldo_nuevo).toFixed(2)}</span></div>
                    ${r.notas ? `<div style="margin-top:5px; font-size:8.5px; color:#374151;">Nota: ${r.notas}</div>` : ''}
                    <div class="line"></div>
                    <div class="center" style="font-size:9px; font-weight:700; margin-top:6px;">
                        ${parseFloat(r.saldo_nuevo) <= 0 ? '¡CUENTA CANCELADA EN SU TOTALIDAD!' : '¡GRACIAS POR SU ABONO!'}
                    </div>
                </div>
            </div>
            <script>
                const img = document.getElementById('wm-img');
                function p() { window.focus(); window.print(); window.close(); }
                if (img.complete) setTimeout(p, 100); else { img.onload = p; img.onerror = p; }
            </script>
        </body>
        </html>
    `);
    ventana.document.close();
}

async function verHistorialAbonos(ventaId) {
    const modal = document.getElementById("modal-historial-abonos");
    const body = document.getElementById("hist-ab-body");
    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    }
    if (body) {
        body.innerHTML = `<div class="py-10 text-center text-rose-600"><i class="ph-bold ph-spinner animate-spin text-xl"></i> Cargando abonos...</div>`;
    }

    try {
        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_creditos.php?accion=obtener_abonos_venta&venta_id=${ventaId}`);
        const data = await res.json();
        if (data.status !== "success") {
            body.innerHTML = `<p class="text-center text-red-600 py-6">${data.message}</p>`;
            return;
        }

        const v = data.venta;
        document.getElementById("hist-ab-titulo").textContent = `Abonos — Factura #${v.numero_factura}`;
        document.getElementById("hist-ab-subtitulo").textContent = `Cliente: ${v.cliente} · Total: C$ ${v.total.toFixed(2)} · Saldo: C$ ${v.saldo_pendiente.toFixed(2)}`;

        if (!data.abonos || data.abonos.length === 0) {
            body.innerHTML = `<div class="py-8 text-center text-zinc-400 italic">Aún no se han registrado abonos ni prima inicial para esta factura.</div>`;
            return;
        }

        body.innerHTML = data.abonos.map(a => {
            const anulado = a.status === "ANULADO";
            const reciboPayload = encodeURIComponent(JSON.stringify({
                abono_id: a.id,
                numero_factura: v.numero_factura,
                cliente: v.cliente,
                cajero: a.usuario,
                fecha: a.fecha,
                monto_nio: a.monto,
                moneda: a.moneda,
                monto_original: a.monto_original,
                total_factura: v.total,
                saldo_anterior: a.saldo_anterior,
                saldo_nuevo: a.saldo_nuevo,
                notas: a.notas
            }));

            return `
                <div class="p-3.5 rounded-2xl border ${anulado ? 'bg-zinc-50 border-zinc-200 opacity-60' : 'bg-white border-rose-200'} flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-noir">Recibo #${a.id}</span>
                            ${a.es_prima ? '<span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 text-[10px] font-bold">Prima Inicial</span>' : '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">Abono</span>'}
                            ${anulado ? '<span class="px-2 py-0.5 rounded bg-red-100 text-red-700 text-[10px] font-bold">ANULADO</span>' : ''}
                        </div>
                        <p class="text-[11px] text-zinc-500 mt-0.5">${a.fecha} · Cajero: ${a.usuario}</p>
                        ${a.notas ? `<p class="text-[11px] text-rose-800 italic mt-0.5">${a.notas}</p>` : ''}
                    </div>
                    <div class="flex items-center gap-2 sm:text-right">
                        <div>
                            <span class="font-black text-sm ${anulado ? 'line-through text-zinc-400' : 'text-emerald-700'} block">+C$ ${a.monto.toFixed(2)}</span>
                            <span class="text-[10px] text-zinc-500">Saldo tras abono: C$ ${a.saldo_nuevo.toFixed(2)}</span>
                        </div>
                        ${!anulado ? `
                            <button type="button" onclick="reimprimirReciboDesdeJson('${reciboPayload}')" title="Reimprimir recibo" class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 flex items-center justify-center cursor-pointer">
                                <i class="ph-bold ph-printer text-sm"></i>
                            </button>
                            ${ES_ADMIN_CREDITOS ? `
                                <button type="button" onclick="confirmarAnularAbono(${a.id})" title="Anular abono (Solo Admin)" class="w-8 h-8 rounded-xl bg-red-50 hover:bg-red-600 text-red-600 hover:text-white border border-red-200 flex items-center justify-center cursor-pointer">
                                    <i class="ph-bold ph-trash text-sm"></i>
                                </button>
                            ` : ''}
                        ` : ''}
                    </div>
                </div>
            `;
        }).join("");
    } catch (err) {
        body.innerHTML = `<p class="text-center text-red-600 py-6">Error al cargar historial.</p>`;
    }
}

function reimprimirReciboDesdeJson(encoded) {
    try {
        const obj = JSON.parse(decodeURIComponent(encoded));
        imprimirReciboAbono(obj);
    } catch (e) {
        console.error(e);
    }
}

function cerrarModalHistorialAbonos() {
    const modal = document.getElementById("modal-historial-abonos");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

function confirmarAnularAbono(abonoId) {
    Swal.fire({
        title: "¿Anular este abono?",
        text: "El monto volverá a sumarse al saldo pendiente de la factura.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#dc2626",
        cancelButtonColor: "#181114",
        confirmButtonText: "Sí, anular abono",
        cancelButtonText: "Cancelar",
        reverseButtons: true
    }).then(async (res) => {
        if (!res.isConfirmed) return;
        const fd = new FormData();
        fd.append("accion", "anular_abono");
        fd.append("abono_id", abonoId);

        const r = await fetch(`${window.APP_BASE || ''}/controllers/crud_creditos.php`, { method: "POST", body: fd });
        const data = await r.json();
        if (data.status === "success") {
            await Swal.fire({ icon: "success", title: "Abono Anulado", text: data.message, confirmButtonColor: "#e11d48" });
            window.location.reload();
        } else {
            Swal.fire({ icon: "error", title: "Error", text: data.message, confirmButtonColor: "#e11d48" });
        }
    });
}

function recordarCreditoWhatsApp(nombre, telefono, numFactura, saldo) {
    let digits = String(telefono || "").replace(/\D/g, "");
    if (!digits) return;
    if (digits.length === 8) digits = "505" + digits;

    const msg = `Hola ${nombre}, le saludamos de Perfumería Garagon. Le recordamos que su factura #${numFactura} tiene un saldo pendiente de C$ ${parseFloat(saldo).toFixed(2)}. ¡Gracias por su preferencia!`;
    window.open(`https://wa.me/${digits}?text=${encodeURIComponent(msg)}`, "_blank");
}

function exportarCreditosExcel(estadoActual) {
    window.location.href = `${window.APP_BASE || ''}/controllers/crud_creditos.php?accion=exportar_creditos&estado=${encodeURIComponent(estadoActual || 'pendientes')}`;
}

function filtrarTablaCreditos(texto) {
    const q = String(texto || "").toLowerCase().trim();
    const tbody = document.getElementById("cuerpo-creditos");
    if (!tbody) return;

    tbody.querySelectorAll("tr").forEach(tr => {
        if (tr.querySelector("td[colspan]")) return;
        const contenido = (tr.textContent || "").toLowerCase();
        tr.style.display = (!q || contenido.includes(q)) ? "" : "none";
    });
}
