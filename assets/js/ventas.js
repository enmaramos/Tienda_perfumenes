let carritoPOS = [];
const TASA_CAMBIO = 36.65; // C$ por cada $1 USD
let esperadoDolaresCalculado = 0;

// ============================================================================
// 1. INICIALIZACIÓN SEGURA Y BÚSQUEDA EN TIEMPO REAL
// ============================================================================
document.addEventListener("DOMContentLoaded", function () {
    const inputBuscar = document.getElementById("buscar-producto-pos");
    const tarjetas = document.querySelectorAll(".pos-card-item");
    const noResults = document.getElementById("no-pos-results");

    if (inputBuscar) {
        inputBuscar.addEventListener("input", function () {
            const criterio = this.value.toLowerCase().trim();
            let visibles = 0;

            tarjetas.forEach(card => {
                const nombre = card.dataset.nombre || "";
                const sku = card.dataset.sku || "";
                const match = nombre.includes(criterio) || sku.includes(criterio);

                if (match) {
                    card.classList.remove("hidden");
                    visibles++;
                } else {
                    card.classList.add("hidden");
                }
            });

            if (noResults) {
                noResults.classList.toggle("hidden", visibles > 0);
            }
        });
    }

    renderizarCarritoPOS();
});

// ============================================================================
// 2. APERTURA DE CAJA (CONTEO DE BILLETES Y MONEDAS)
// ============================================================================
function abrirModalAperturaCaja() {
    const modal = document.getElementById("modal-apertura-caja");
    const form = document.getElementById("form-abrir-caja");

    if (form) form.reset();
    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    }
    calcularAperturaBilletes();
}

function cerrarModalAperturaCaja() {
    const modal = document.getElementById("modal-apertura-caja");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

function calcularAperturaBilletes() {
    let subtotalNIO = 0;
    let subtotalUSD = 0;

    // Córdobas (Billetes y Monedas fraccionarias)
    document.querySelectorAll('#modal-apertura-caja input[data-moneda="NIO"]').forEach(inp => {
        const cant = parseInt(inp.value) || 0;
        const den = parseFloat(inp.dataset.denominacion) || 0;
        subtotalNIO += (cant * den);
    });

    // Dólares
    document.querySelectorAll('#modal-apertura-caja input[data-moneda="USD"]').forEach(inp => {
        const cant = parseInt(inp.value) || 0;
        const den = parseFloat(inp.dataset.denominacion) || 0;
        subtotalUSD += (cant * den);
    });

    const totalConsolidadoUSD = subtotalUSD + (subtotalNIO / TASA_CAMBIO);

    const txtSubNIO = document.getElementById("apertura_subtotal_nio");
    const txtSubUSD = document.getElementById("apertura_subtotal_usd");
    const txtTotal = document.getElementById("apertura_total_general_usd");
    const txtResumen = document.getElementById("apertura_txt_desglose_resumen");

    if (txtSubNIO) txtSubNIO.textContent = `C$ ${subtotalNIO.toFixed(2)}`;
    if (txtSubUSD) txtSubUSD.textContent = `$ ${subtotalUSD.toFixed(2)}`;
    if (txtTotal) txtTotal.textContent = `$ ${totalConsolidadoUSD.toFixed(2)}`;
    if (txtResumen) txtResumen.textContent = `C$ ${subtotalNIO.toFixed(2)} + $ ${subtotalUSD.toFixed(2)}`;

    return { totalUSD: totalConsolidadoUSD, subtotalNIO, subtotalUSD };
}

document.getElementById("form-abrir-caja")?.addEventListener("submit", async function (e) {
    e.preventDefault();

    const calculo = calcularAperturaBilletes();
    const inputNotas = document.getElementById("apertura_notas");
    const notas = inputNotas ? inputNotas.value.trim() : '';

    const desglose = {
        cordobas: {},
        dolares: {},
        subtotal_nio: calculo.subtotalNIO,
        subtotal_usd: calculo.subtotalUSD,
        total_consolidado_usd: calculo.totalUSD
    };

    document.querySelectorAll('#modal-apertura-caja input[data-moneda="NIO"]').forEach(inp => {
        desglose.cordobas[inp.dataset.denominacion] = parseInt(inp.value) || 0;
    });
    document.querySelectorAll('#modal-apertura-caja input[data-moneda="USD"]').forEach(inp => {
        desglose.dolares[inp.dataset.denominacion] = parseInt(inp.value) || 0;
    });

    const btn = document.getElementById("btn-submit-abrir-caja");
    if (btn) {
        btn.disabled = true;
        btn.textContent = "Abriendo caja...";
    }

    try {
        const datos = new FormData();
        datos.append("accion", "abrir_caja");
        datos.append("monto_inicial", calculo.totalUSD.toFixed(2));
        datos.append("desglose_json", JSON.stringify(desglose));
        datos.append("notas", notas);

        const res = await fetch("/Tienda_perfumenes/controllers/crud_ventas.php", { method: "POST", body: datos });
        const data = await res.json();

        if (data.status === "success") {
            cerrarModalAperturaCaja();
            await Swal.fire({
                icon: 'success',
                title: '¡Caja Abierta!',
                html: `Turno abierto con un total de <b>$ ${calculo.totalUSD.toFixed(2)}</b>`,
                confirmButtonColor: '#7b5455'
            });
            window.location.reload();
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message, confirmButtonColor: '#ba1a1a' });
        }
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Error al comunicarse con el servidor.', confirmButtonColor: '#ba1a1a' });
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.textContent = "Confirmar Apertura";
        }
    }
});

// ============================================================================
// 3. CIERRE Y ARQUEO DE CAJA
// ============================================================================
async function abrirModalCierreCaja(cajaId) {
    const modal = document.getElementById("modal-cierre-caja");
    const cargando = document.getElementById("cierre-cargando");
    const form = document.getElementById("form-cerrar-caja");

    const inpId = document.getElementById("cierre_caja_id");
    const txtNotas = document.getElementById("cierre_notas");
    const txtDif = document.getElementById("cierre_txt_diferencia");

    if (inpId) inpId.value = cajaId;
    if (txtNotas) txtNotas.value = "";
    if (txtDif) txtDif.textContent = "$ 0.00";

    // Limpiar inputs numéricos del modal de cierre
    document.querySelectorAll('#modal-cierre-caja input[type="number"]').forEach(i => i.value = "");

    if (cargando) cargando.classList.remove("hidden");
    if (form) form.classList.add("hidden");
    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    }

    try {
        const res = await fetch(`/Tienda_perfumenes/controllers/crud_ventas.php?accion=obtener_resumen_caja&caja_id=${cajaId}`);
        const data = await res.json();

        if (data.status === "success") {
            esperadoDolaresCalculado = data.esperado_efectivo;
            document.getElementById("cierre_txt_base").textContent = `$ ${data.monto_inicial.toFixed(2)}`;
            document.getElementById("cierre_txt_efectivo").textContent = `$ ${data.total_efectivo.toFixed(2)}`;
            document.getElementById("cierre_txt_esperado").textContent = `$ ${data.esperado_efectivo.toFixed(2)}`;

            if (cargando) cargando.classList.add("hidden");
            if (form) form.classList.remove("hidden");
            calcularCierreBilletes();
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message });
            cerrarModalCierreCaja();
        }
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Error al obtener resumen de caja.' });
        cerrarModalCierreCaja();
    }
}

function cerrarModalCierreCaja() {
    const modal = document.getElementById("modal-cierre-caja");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

function calcularCierreBilletes() {
    let subtotalNIO = 0;
    let subtotalUSD = 0;

    // Córdobas (Billetes y Monedas fraccionarias)
    document.querySelectorAll('#modal-cierre-caja input[data-cierre-moneda="NIO"]').forEach(inp => {
        const cant = parseInt(inp.value) || 0;
        const den = parseFloat(inp.dataset.cierreDenominacion) || 0;
        subtotalNIO += (cant * den);
    });

    // Dólares
    document.querySelectorAll('#modal-cierre-caja input[data-cierre-moneda="USD"]').forEach(inp => {
        const cant = parseInt(inp.value) || 0;
        const den = parseFloat(inp.dataset.cierreDenominacion) || 0;
        subtotalUSD += (cant * den);
    });

    const totalRealUSD = subtotalUSD + (subtotalNIO / TASA_CAMBIO);
    const diferencia = totalRealUSD - esperadoDolaresCalculado;

    const txtSubNIO = document.getElementById("cierre_subtotal_nio");
    const txtSubUSD = document.getElementById("cierre_subtotal_usd");
    const txtReal = document.getElementById("cierre_txt_total_real");
    const txtDif = document.getElementById("cierre_txt_diferencia");

    if (txtSubNIO) txtSubNIO.textContent = `C$ ${subtotalNIO.toFixed(2)}`;
    if (txtSubUSD) txtSubUSD.textContent = `$ ${subtotalUSD.toFixed(2)}`;
    if (txtReal) txtReal.textContent = `$ ${totalRealUSD.toFixed(2)}`;

    if (txtDif) {
        if (Math.abs(diferencia) < 0.01) {
            txtDif.textContent = "$ 0.00 (Cuadrada)";
            txtDif.className = "text-sm font-black text-green-700";
        } else if (diferencia > 0) {
            txtDif.textContent = `+ $ ${diferencia.toFixed(2)} (Sobrante)`;
            txtDif.className = "text-sm font-black text-blue-700";
        } else {
            txtDif.textContent = `- $ ${Math.abs(diferencia).toFixed(2)} (Faltante)`;
            txtDif.className = "text-sm font-black text-error";
        }
    }

    return { totalRealUSD, subtotalNIO, subtotalUSD, diferencia };
}

document.getElementById("form-cerrar-caja")?.addEventListener("submit", async function (e) {
    e.preventDefault();

    const cajaId = document.getElementById("cierre_caja_id").value;
    const calculo = calcularCierreBilletes();
    const inputNotas = document.getElementById("cierre_notas");
    const notas = inputNotas ? inputNotas.value.trim() : '';

    const desglose = {
        cordobas: {},
        dolares: {},
        subtotal_nio: calculo.subtotalNIO,
        subtotal_usd: calculo.subtotalUSD,
        total_real_usd: calculo.totalRealUSD,
        diferencia: calculo.diferencia
    };

    document.querySelectorAll('#modal-cierre-caja input[data-cierre-moneda="NIO"]').forEach(inp => {
        desglose.cordobas[inp.dataset.cierreDenominacion] = parseInt(inp.value) || 0;
    });
    document.querySelectorAll('#modal-cierre-caja input[data-cierre-moneda="USD"]').forEach(inp => {
        desglose.dolares[inp.dataset.cierreDenominacion] = parseInt(inp.value) || 0;
    });

    const confirm = await Swal.fire({
        title: '¿Confirmar Cierre de Caja?',
        html: `Total Contado: <b>$ ${calculo.totalRealUSD.toFixed(2)}</b><br>Diferencia: <b>$ ${calculo.diferencia.toFixed(2)}</b>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ba1a1a',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, cerrar turno',
        cancelButtonText: 'Revisar conteo'
    });

    if (!confirm.isConfirmed) return;

    const btn = document.getElementById("btn-submit-cerrar-caja");
    if (btn) {
        btn.disabled = true;
        btn.textContent = "Cerrando turno...";
    }

    try {
        const datos = new FormData();
        datos.append("accion", "cerrar_caja");
        datos.append("caja_id", cajaId);
        datos.append("monto_real", calculo.totalRealUSD.toFixed(2));
        datos.append("desglose_json", JSON.stringify(desglose));
        datos.append("notas", notas);

        const res = await fetch("/Tienda_perfumenes/controllers/crud_ventas.php", { method: "POST", body: datos });
        const data = await res.json();

        if (data.status === "success") {
            cerrarModalCierreCaja();
            await Swal.fire({
                icon: 'success',
                title: '¡Turno Cerrado!',
                text: data.message,
                confirmButtonColor: '#7b5455'
            });
            window.location.reload();
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message, confirmButtonColor: '#ba1a1a' });
        }
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Error al comunicarse con el servidor.', confirmButtonColor: '#ba1a1a' });
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.textContent = "Cerrar Turno";
        }
    }
});

// ============================================================================
// 4. CARRITO POS
// ============================================================================
function agregarAlCarritoPOS(productoId) {
    const card = document.querySelector(`.pos-card-item[data-id='${productoId}']`);
    if (!card) return;

    const id = parseInt(productoId);
    const nombre = card.querySelector("h4").textContent.trim();
    const sku = card.dataset.sku.toUpperCase();
    const precio = parseFloat(card.dataset.precio);
    const stockMax = parseInt(card.dataset.stock);
    const imagen = card.dataset.img;

    const item = carritoPOS.find(i => i.id === id);

    if (item) {
        if (item.cantidad >= stockMax) {
            Swal.fire({
                icon: 'warning',
                title: 'Límite de Stock',
                text: `Solo hay ${stockMax} unidades disponibles de "${nombre}".`,
                confirmButtonColor: '#ba1a1a'
            });
            return;
        }
        item.cantidad += 1;
    } else {
        carritoPOS.push({
            id: id,
            nombre: nombre,
            sku: sku,
            precio: precio,
            stockMax: stockMax,
            cantidad: 1,
            imagen: imagen
        });
    }

    renderizarCarritoPOS();
}

function cambiarCantidadPOS(id, delta) {
    const item = carritoPOS.find(i => i.id === id);
    if (!item) return;

    if (item.cantidad + delta > item.stockMax) {
        Swal.fire({
            icon: 'warning',
            title: 'Límite de Stock',
            text: `No puedes agregar más de ${item.stockMax} unidades.`,
            confirmButtonColor: '#ba1a1a'
        });
        return;
    }

    item.cantidad += delta;
    if (item.cantidad <= 0) {
        carritoPOS = carritoPOS.filter(i => i.id !== id);
    }
    renderizarCarritoPOS();
}

function vaciarCarritoPOS() {
    if (carritoPOS.length === 0) return;
    carritoPOS = [];
    renderizarCarritoPOS();
}

function renderizarCarritoPOS() {
    const contenedor = document.getElementById("contenedor-items-pos");
    const txtTotal = document.getElementById("pos_total_texto");
    const txtUnidades = document.getElementById("pos_total_unidades");
    const btnCobrar = document.getElementById("btn-abrir-cobro");

    if (!contenedor) return;

    if (carritoPOS.length === 0) {
        contenedor.innerHTML = `
            <div class="py-12 text-center text-outline">
                <span class="material-symbols-outlined text-3xl mb-1">shopping_basket</span>
                <p class="text-xs">El carrito está vacío</p>
                <p class="text-[10px] text-outline/80">Selecciona fragancias de la lista izquierda</p>
            </div>
        `;
        if (txtTotal) txtTotal.textContent = "$ 0.00";
        if (txtUnidades) txtUnidades.textContent = "0";
        if (btnCobrar) btnCobrar.disabled = true;
        return;
    }

    contenedor.innerHTML = "";
    let totalGeneral = 0;
    let unidadesTotales = 0;

    carritoPOS.forEach(item => {
        const subtotal = item.cantidad * item.precio;
        totalGeneral += subtotal;
        unidadesTotales += item.cantidad;

        contenedor.innerHTML += `
            <div class="flex items-center justify-between gap-3 p-2 bg-surface-container-low rounded-xl border border-outline-variant/20 animate-fade-in">
                <div class="flex-1 min-w-0">
                    <h5 class="font-semibold text-xs text-on-surface truncate">${item.nombre}</h5>
                    <p class="text-[10px] text-outline">$ ${item.precio.toFixed(2)} c/u</p>
                </div>

                <div class="flex items-center gap-1.5 bg-surface-bright border border-outline-variant/30 rounded-lg px-1.5 py-0.5">
                    <button type="button" onclick="cambiarCantidadPOS(${item.id}, -1)" class="text-on-surface-variant hover:text-primary font-bold px-1 text-xs">-</button>
                    <span class="text-xs font-bold w-4 text-center text-on-surface">${item.cantidad}</span>
                    <button type="button" onclick="cambiarCantidadPOS(${item.id}, 1)" class="text-on-surface-variant hover:text-primary font-bold px-1 text-xs">+</button>
                </div>

                <div class="text-right min-w-[70px]">
                    <span class="text-xs font-bold text-primary">$ ${subtotal.toFixed(2)}</span>
                </div>
            </div>
        `;
    });

    if (txtTotal) txtTotal.textContent = `$ ${totalGeneral.toFixed(2)}`;
    if (txtUnidades) txtUnidades.textContent = unidadesTotales;
    if (btnCobrar) btnCobrar.disabled = false;
}

// ============================================================================
// 5. MODAL DE COBRO BIMONEDA
// ============================================================================
async function abrirModalCobro() {
    if (carritoPOS.length === 0) return;

    const modal = document.getElementById("modal-cobro-pos");
    const badgeFactura = document.getElementById("modal_badge_factura");

    if (badgeFactura) badgeFactura.textContent = "Cargando...";

    // Consultar el siguiente número de factura correlativo anual (FAC-VEN-YYYY-XXXX)
    try {
        const res = await fetch("/Tienda_perfumenes/controllers/generar_N_fac.php?accion=obtener_codigo_venta");
        const data = await res.json();
        if (data.status === "success" && badgeFactura) {
            badgeFactura.textContent = data.codigo;
        }
    } catch (e) {
        console.error("Error al obtener correlativo de venta:", e);
        if (badgeFactura) badgeFactura.textContent = "FAC-VEN-PEND";
    }

    const totalDolares = carritoPOS.reduce((acc, i) => acc + (i.cantidad * i.precio), 0);
    const totalCordobas = totalDolares * TASA_CAMBIO;

    document.getElementById("modal_cobro_total").textContent = `$ ${totalDolares.toFixed(2)}`;
    document.getElementById("modal_cobro_total_cordobas").textContent = `Equivalente: C$ ${totalCordobas.toFixed(2)} (T.C. ${TASA_CAMBIO})`;

    document.getElementById("pos_metodo_pago").value = "EFECTIVO";
    const radioUSD = document.querySelector('input[name="pos_moneda_pago"][value="USD"]');
    if (radioUSD) radioUSD.checked = true;

    document.getElementById("label_monto_recibido").textContent = "Monto Recibido ($)";

    const inpMonto = document.getElementById("pos_monto_recibido");
    inpMonto.value = "";
    inpMonto.placeholder = "0.00";

    calcularVueltoBimoneda();

    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    }
}

function cerrarModalCobro() {
    const modal = document.getElementById("modal-cobro-pos");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

document.getElementById("pos_metodo_pago")?.addEventListener("change", function () {
    if (this.value !== "EFECTIVO") {
        Swal.fire({
            icon: 'info',
            title: 'Método no disponible',
            text: 'Por el momento solo se reciben pagos en efectivo (Dólares o Córdobas).',
            confirmButtonColor: '#7b5455'
        });
        this.value = "EFECTIVO";
    }
});

document.querySelectorAll('input[name="pos_moneda_pago"]').forEach(radio => {
    radio.addEventListener("change", function () {
        const label = document.getElementById("label_monto_recibido");
        const inpMonto = document.getElementById("pos_monto_recibido");
        if (inpMonto) inpMonto.value = "";

        if (label) {
            label.textContent = (this.value === "NIO") ? "Monto Recibido (C$)" : "Monto Recibido ($)";
        }
        calcularVueltoBimoneda();
    });
});

function calcularVueltoBimoneda() {
    const totalDolares = carritoPOS.reduce((acc, i) => acc + (i.cantidad * i.precio), 0);
    const totalCordobas = totalDolares * TASA_CAMBIO;

    const moneda = document.querySelector('input[name="pos_moneda_pago"]:checked')?.value || 'USD';
    const inputRecibido = document.getElementById("pos_monto_recibido");
    const recibido = inputRecibido ? (parseFloat(inputRecibido.value) || 0) : 0;
    const txtCambio = document.getElementById("pos_cambio_devuelto");

    if (!txtCambio) return;

    if (recibido <= 0) {
        txtCambio.value = "$ 0.00";
        txtCambio.className = "w-full py-2 px-3 bg-surface-container-high border border-outline-variant/20 rounded-xl text-xs font-bold text-on-surface-variant outline-none";
        return;
    }

    if (moneda === "USD") {
        const vueltoUSD = recibido - totalDolares;
        const vueltoNIO = vueltoUSD * TASA_CAMBIO;

        if (vueltoUSD >= 0) {
            txtCambio.value = `$ ${vueltoUSD.toFixed(2)} (C$ ${vueltoNIO.toFixed(2)})`;
            txtCambio.className = "w-full py-2 px-3 bg-surface-container-high border border-outline-variant/20 rounded-xl text-xs font-black text-green-700 outline-none";
        } else {
            txtCambio.value = `Faltan $ ${Math.abs(vueltoUSD).toFixed(2)}`;
            txtCambio.className = "w-full py-2 px-3 bg-error/10 border border-error/30 rounded-xl text-xs font-bold text-error outline-none";
        }
    } else {
        const vueltoNIO = recibido - totalCordobas;
        const vueltoUSD = vueltoNIO / TASA_CAMBIO;

        if (vueltoNIO >= 0) {
            txtCambio.value = `C$ ${vueltoNIO.toFixed(2)} ($ ${vueltoUSD.toFixed(2)})`;
            txtCambio.className = "w-full py-2 px-3 bg-surface-container-high border border-outline-variant/20 rounded-xl text-xs font-black text-green-700 outline-none";
        } else {
            txtCambio.value = `Faltan C$ ${Math.abs(vueltoNIO).toFixed(2)}`;
            txtCambio.className = "w-full py-2 px-3 bg-error/10 border border-error/30 rounded-xl text-xs font-bold text-error outline-none";
        }
    }
}

document.getElementById("pos_monto_recibido")?.addEventListener("input", calcularVueltoBimoneda);



// ============================================================================
// 6. CONFIRMAR VENTA E IMPRIMIR TICKET
// ============================================================================
document.getElementById("form-finalizar-venta")?.addEventListener("submit", async function (e) {
    e.preventDefault();

    const cajaId = document.getElementById("pos_caja_id")?.value || 0;
    const clienteId = document.getElementById("venta_cliente_id")?.value || 1;
    const metodoPago = document.getElementById("pos_metodo_pago")?.value || "EFECTIVO";
    const moneda = document.querySelector('input[name="pos_moneda_pago"]:checked')?.value || 'USD';
    const montoRecibido = parseFloat(document.getElementById("pos_monto_recibido")?.value) || 0;

    const totalDolares = carritoPOS.reduce((acc, i) => acc + (i.cantidad * i.precio), 0);
    const totalCordobas = totalDolares * TASA_CAMBIO;

    if (moneda === "USD" && montoRecibido < totalDolares) {
        Swal.fire({ icon: 'error', title: 'Monto Insuficiente', text: `El total a pagar es de $ ${totalDolares.toFixed(2)}.` });
        return;
    }

    if (moneda === "NIO" && montoRecibido < totalCordobas) {
        Swal.fire({ icon: 'error', title: 'Monto Insuficiente', text: `El total a pagar es de C$ ${totalCordobas.toFixed(2)}.` });
        return;
    }

    const montoRecibidoUSD = (moneda === "USD") ? montoRecibido : (montoRecibido / TASA_CAMBIO);

    const btn = document.getElementById("btn-confirmar-venta-final");
    if (btn) {
        btn.disabled = true;
        btn.textContent = "Procesando venta...";
    }

    try {
        const datos = new FormData();
        datos.append("accion", "procesar_venta");
        datos.append("caja_id", cajaId);
        datos.append("cliente_id", clienteId);
        datos.append("metodo_pago", metodoPago);
        datos.append("monto_recibido", montoRecibidoUSD.toFixed(2));
        datos.append("carrito", JSON.stringify(carritoPOS));

        const res = await fetch("/Tienda_perfumenes/controllers/crud_ventas.php", { method: "POST", body: datos });
        const data = await res.json();

        if (data.status === "success") {
            cerrarModalCobro();
            imprimirTicketPOS(data, moneda, montoRecibido);

            const vueltoTexto = (moneda === "USD")
                ? `$ ${data.cambio.toFixed(2)} (C$ ${(data.cambio * TASA_CAMBIO).toFixed(2)})`
                : `C$ ${(data.cambio * TASA_CAMBIO).toFixed(2)} ($ ${data.cambio.toFixed(2)})`;

            await Swal.fire({
                icon: 'success',
                title: '¡Venta Registrada!',
                html: `Factura: <b>${data.factura}</b><br>Cambio a entregar: <b>${vueltoTexto}</b>`,
                confirmButtonColor: '#7b5455'
            });

            window.location.reload();
        } else {
            Swal.fire({ icon: 'error', title: 'No se pudo completar la venta', text: data.message });
        }
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Error al comunicarse con el servidor.' });
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.textContent = "Finalizar Venta e Imprimir Ticket";
        }
    }
});

// ============================================================================
// IMPRESIÓN DE TICKET POS CON MARCA DE AGUA VISIBLE
// ============================================================================
function imprimirTicketPOS(dataVenta, monedaPago, montoOriginalRecibido) {
    const selectCliente = document.getElementById("venta_cliente_id");
    const nombreCliente = selectCliente ? selectCliente.options[selectCliente.selectedIndex].text : "Cliente General / Consumidor Final";

    // Ruta al logo de Perfumería Garagon
    const rutaLogo = "/Tienda_perfumenes/assets/img/garagon_logo_formal_corners.png";

    const ahora = new Date();
    const fechaStr = ahora.toISOString().split('T')[0];
    const horaStr = ahora.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });

    let totalItems = 0;
    let filasProductos = "";

    carritoPOS.forEach(i => {
        totalItems += i.cantidad;
        const subtotalUSD = i.cantidad * i.precio;
        filasProductos += `
            <tr style="border-bottom: 1px solid rgba(0,0,0,0.08);">
                <td style="text-align: center; vertical-align: top; padding: 5px 2px; font-weight: 700; color: #111827;">${i.cantidad}</td>
                <td style="padding: 5px 4px; vertical-align: top;">
                    <div style="font-weight: 700; color: #111827; font-size: 10px;">${i.nombre.toUpperCase()}</div>
                    <div style="font-size: 8.5px; color: #4b5563; margin-top: 1px;">SKU: ${i.sku || 'S/N'} · $ ${i.precio.toFixed(2)} c/u</div>
                </td>
                <td style="text-align: right; vertical-align: top; padding: 5px 2px; font-weight: 800; color: #111827;">$ ${subtotalUSD.toFixed(2)}</td>
            </tr>
        `;
    });

    const totalUSD = parseFloat(dataVenta.total);
    const totalNIO = totalUSD * TASA_CAMBIO;
    const cambioUSD = parseFloat(dataVenta.cambio);
    const cambioNIO = cambioUSD * TASA_CAMBIO;
    const recibidoTexto = (monedaPago === "USD") 
        ? `$ ${montoOriginalRecibido.toFixed(2)}` 
        : `C$ ${montoOriginalRecibido.toFixed(2)} ($ ${(montoOriginalRecibido / TASA_CAMBIO).toFixed(2)})`;

    const ventana = window.open('', '_blank');
    ventana.document.write(`
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>Factura ${dataVenta.factura}</title>
            <style>
                @page {
                    size: 80mm auto;
                    margin: 3mm 4mm;
                }
                body {
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
                    font-size: 10px;
                    line-height: 1.35;
                    color: #111827;
                    margin: 0;
                    padding: 6px 2px;
                    background: #fff;
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
                .ticket-box {
                    position: relative;
                    max-width: 74mm;
                    margin: 0 auto;
                    overflow: hidden;
                    background: transparent;
                }
                /* MARCA DE AGUA CENTRADA VISIBLE */
                .watermark-container {
                    position: absolute;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%);
                    width: 290px;
                    height: 290px;
                    opacity: 0.35;
                    pointer-events: none;
                    z-index: 0;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    mix-blend-mode: multiply;
                }
                .watermark-container img {
                    width: 100%;
                    height: 100%;
                    object-fit: contain;
                }
                .ticket-content {
                    position: relative;
                    z-index: 1;
                    background: transparent;
                }
                .text-center { text-align: center; }
                .text-right { text-align: right; }
                .font-bold { font-weight: 700; }
                .font-black { font-weight: 900; }
                .line-solid {
                    border-top: 1.5px solid #111827;
                    margin: 6px 0;
                }
                .line-dashed {
                    border-top: 1px dashed #6b7280;
                    margin: 6px 0;
                }
                .line-light {
                    border-top: 1px solid #d1d5db;
                    margin: 5px 0;
                }
                table.detalle-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 4px 0;
                }
                table.detalle-table th {
                    background: rgba(243, 244, 246, 0.75);
                    border-top: 1px solid #111827;
                    border-bottom: 1px solid #111827;
                    padding: 4px 2px;
                    font-size: 8.5px;
                    font-weight: 800;
                    letter-spacing: 0.5px;
                    text-transform: uppercase;
                }
            </style>
        </head>
        <body>
            <div class="ticket-box">
                
                <!-- MARCA DE AGUA -->
                <div class="watermark-container">
                    <img id="logo-watermark-img" src="${rutaLogo}" alt="Logo Garagon">
                </div>

                <div class="ticket-content">
                    
                    <!-- CABECERA PRINCIPAL -->
                    <div class="text-center">
                        <div style="font-size: 14px; font-weight: 900; letter-spacing: 0.8px; color: #111827;">PERFUMERÍA GARAGON</div>
                        <div style="font-size: 8.5px; font-weight: 700; color: #374151; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 1px;">Alta Perfumería & Fragancias de Lujo</div>
                        <div style="font-size: 8px; color: #4b5563; margin-top: 3px;">RUC: J0310000000000 · Managua, Nicaragua</div>
                        <div style="font-size: 8px; color: #4b5563;">Tel: +505 8888-8888 / 2222-2222</div>
                    </div>

                    <div class="line-solid"></div>

                    <!-- IDENTIFICADOR DE FACTURA -->
                    <div class="text-center" style="padding: 2px 0;">
                        <div style="font-size: 10.5px; font-weight: 900; letter-spacing: 0.5px;">COMPROBANTE FISCAL DE VENTA</div>
                        <div style="font-size: 11px; font-weight: 800; color: #111827; margin-top: 1px;">${dataVenta.factura}</div>
                    </div>

                    <div class="line-dashed"></div>

                    <!-- METADATOS DE VENTA -->
                    <table style="width: 100%; font-size: 9px; border-collapse: collapse;">
                        <tr>
                            <td style="width: 22%; font-weight: 700; color: #4b5563;">FECHA:</td>
                            <td style="width: 38%; font-weight: 600;">${fechaStr}</td>
                            <td style="width: 15%; font-weight: 700; color: #4b5563;">HORA:</td>
                            <td style="width: 25%; text-align: right; font-weight: 600;">${horaStr}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: 700; color: #4b5563; vertical-align: top; padding-top: 2px;">CLIENTE:</td>
                            <td colspan="3" style="font-weight: 700; color: #111827; padding-top: 2px;">${nombreCliente}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: 700; color: #4b5563; padding-top: 2px;">PAGO:</td>
                            <td colspan="3" style="padding-top: 2px; font-weight: 600;">Efectivo (${monedaPago})</td>
                        </tr>
                        <tr>
                            <td style="font-weight: 700; color: #4b5563; padding-top: 2px;">T. CAMBIO:</td>
                            <td colspan="3" style="padding-top: 2px; font-weight: 600;">1 USD = C$ ${TASA_CAMBIO.toFixed(2)}</td>
                        </tr>
                    </table>

                    <!-- TABLA DE PRODUCTOS -->
                    <table class="detalle-table">
                        <thead>
                            <tr>
                                <th style="width: 14%; text-align: center;">CANT</th>
                                <th style="width: 61%; text-align: left;">DESCRIPCIÓN</th>
                                <th style="width: 25%; text-align: right;">TOTAL</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${filasProductos}
                        </tbody>
                    </table>

                    <!-- TOTALES Y MONTOS -->
                    <div style="padding: 2px 0;">
                        <div style="display: flex; justify-content: space-between; font-size: 9px; color: #374151; margin-bottom: 2px;">
                            <span>Subtotal:</span>
                            <span style="font-weight: 600;">$ ${totalUSD.toFixed(2)}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 9px; color: #374151; margin-bottom: 3px;">
                            <span>Impuesto / IVA (0%):</span>
                            <span style="font-weight: 600;">$ 0.00</span>
                        </div>

                        <div class="line-solid" style="margin: 4px 0;"></div>

                        <!-- TOTAL DESTACADO -->
                        <div style="display: flex; justify-content: space-between; align-items: baseline;">
                            <span style="font-size: 11px; font-weight: 900; letter-spacing: 0.5px;">TOTAL USD:</span>
                            <span style="font-size: 14px; font-weight: 900; color: #111827;">$ ${totalUSD.toFixed(2)}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 9.5px; font-weight: 800; color: #111827; margin-top: 1px;">
                            <span>TOTAL CÓRDOBAS:</span>
                            <span>C$ ${totalNIO.toFixed(2)}</span>
                        </div>
                        <div style="text-align: right; font-size: 8px; color: #4b5563; margin-top: 2px;">
                            Unidades adquiridas: ${totalItems}
                        </div>
                    </div>

                    <div class="line-dashed"></div>

                    <!-- DESGLOSE DE PAGO Y VUELTO -->
                    <table style="width: 100%; font-size: 9px; border-collapse: collapse;">
                        <tr>
                            <td style="font-weight: 700; color: #374151;">Monto Recibido:</td>
                            <td style="text-align: right; font-weight: 600;">${recibidoTexto}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: 700; color: #111827; padding-top: 2px;">Cambio Entregado:</td>
                            <td style="text-align: right; font-weight: 800; color: #111827; padding-top: 2px;">$ ${cambioUSD.toFixed(2)} (C$ ${cambioNIO.toFixed(2)})</td>
                        </tr>
                    </table>

                    <!-- FIRMA DE CONFORMIDAD -->
                    <div style="margin-top: 24px; text-align: center;">
                        <div style="border-bottom: 1px solid #4b5563; width: 65%; margin: 0 auto 3px auto;"></div>
                        <div style="font-size: 8px; font-weight: 700; color: #374151; text-transform: uppercase;">Firma Cliente / Conforme</div>
                    </div>

                    <!-- SECCIÓN DE AGRADECIMIENTO -->
                    <div class="text-center" style="margin-top: 14px;">
                        <div class="line-light"></div>
                        <div style="font-size: 9.5px; font-weight: 900; color: #111827; letter-spacing: 0.5px; margin-top: 6px;">¡GRACIAS POR SU PREFERENCIA!</div>
                        <div style="font-size: 8px; color: #374151; margin-top: 1px;">Fragancias 100% Originales y Garantizadas</div>
                        <div style="font-size: 7.5px; color: #4b5563;">Conserve este ticket para cambios o garantías</div>

                        <div style="font-size: 7.5px; color: #6b7280; margin-top: 6px; letter-spacing: 0.5px;">
                            SIGOP ERP · PERFUMERÍA GARAGON
                        </div>
                    </div>

                </div>
            </div>
            
            <script>
                const imgWatermark = document.getElementById('logo-watermark-img');
                function ejecutarImpresion() {
                    window.focus();
                    window.print();
                    window.close();
                }

                if (imgWatermark.complete) {
                    setTimeout(ejecutarImpresion, 100);
                } else {
                    imgWatermark.onload = ejecutarImpresion;
                    imgWatermark.onerror = ejecutarImpresion;
                }
            </script>
        </body>
        </html>
    `);

    ventana.document.close();
}
// ============================================================================
// 7. REGISTRO RÁPIDO DE CLIENTE
// ============================================================================
function abrirModalNuevoCliente() {
    const modal = document.getElementById("modal-nuevo-cliente");
    const form = document.getElementById("form-crear-cliente-rapido");
    if (form) form.reset();
    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    }
}

function cerrarModalNuevoCliente() {
    const modal = document.getElementById("modal-nuevo-cliente");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

document.getElementById("form-crear-cliente-rapido")?.addEventListener("submit", async function (e) {
    e.preventDefault();

    const nombre = document.getElementById("nuevo_cli_nombre").value.trim();
    const tel = document.getElementById("nuevo_cli_telefono").value.trim();
    const cedula = document.getElementById("nuevo_cli_cedula").value.trim();

    const datos = new FormData();
    datos.append("accion", "crear_cliente_rapido");
    datos.append("nombre", nombre);
    datos.append("telefono", tel);
    datos.append("cedula_ruc", cedula);

    const res = await fetch("/Tienda_perfumenes/controllers/crud_ventas.php", { method: "POST", body: datos });
    const data = await res.json();

    if (data.status === "success") {
        const select = document.getElementById("venta_cliente_id");
        if (select) {
            const opt = document.createElement("option");
            opt.value = data.cliente.id;
            opt.textContent = `${data.cliente.nombre} ${data.cliente.telefono ? '· (' + data.cliente.telefono + ')' : ''}`;
            opt.selected = true;
            select.appendChild(opt);
        }

        cerrarModalNuevoCliente();
        Swal.fire({ icon: 'success', title: 'Cliente agregado', timer: 1200, showConfirmButton: false });
    } else {
        Swal.fire({ icon: 'error', title: 'Error', text: data.message });
    }
});