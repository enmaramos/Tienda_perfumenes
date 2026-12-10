const TASA_CAMBIO = 36.62; // C$ por cada $1 USD
let esperadoNIOCalculado = 0;

// Utilidades para normalización a centavos enteros (evita errores de coma flotante)
function aCentavos(val) {
    return Math.round((parseFloat(val) || 0) * 100);
}

// Redondeo comercial estricto hacia arriba al múltiplo de 0.05 más cercano (5 o 10 centavos) - Cero Pérdidas
function redondearComercialArribaNIO(montoNIO) {
    const val = parseFloat(montoNIO) || 0;
    return Math.ceil(parseFloat((val * 20).toFixed(6))) / 20;
}

// ============================================================================
// 0. INTERRUPTOR: EXIGIR CAJA ABIERTA A ADMINISTRADORES (OPCIONAL VS OBLIGATORIA)
// ============================================================================
async function cambiarExigirCajaAdmin(activo) {
    const chk = document.getElementById("toggle-exigir-caja-admin");
    const fd = new FormData();
    fd.append("accion", "cambiar_config_caja_admin");
    fd.append("exigir_caja_admin", activo ? "1" : "0");

    try {
        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_caja_arqueo.php`, {
            method: "POST",
            body: fd
        });
        const data = await res.json();

        if (data.status === "success") {
            const badge = document.getElementById("badge-modo-caja-admin");
            const desc = document.getElementById("desc-modo-caja-admin");
            const icono = document.getElementById("icono-modo-caja-admin");

            if (badge) {
                badge.textContent = activo ? "Obligatoria" : "Opcional (Venta Directa)";
                badge.className = activo
                    ? "px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-900 border border-amber-200"
                    : "px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 border border-emerald-200";
            }
            if (desc) {
                desc.textContent = activo
                    ? "Modo estricto activo: los administradores también deben abrir turno antes de facturar o recibir abonos. Vendedores siempre obligados."
                    : "Los administradores pueden facturar y recibir abonos directamente sin abrir caja (o abrir turno cuando quieran hacer arqueo). Vendedores siempre obligados.";
            }
            if (icono) {
                icono.className = activo
                    ? "w-9 h-9 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0 text-lg"
                    : "w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 text-lg";
                icono.innerHTML = activo
                    ? '<i class="ph-duotone ph-lock-key"></i>'
                    : '<i class="ph-duotone ph-lock-key-open"></i>';
            }

            Swal.fire({
                toast: true,
                position: "top-end",
                icon: "success",
                title: activo ? "Caja obligatoria para Admins" : "Modo libre activo para Admins",
                showConfirmButton: false,
                timer: 2200,
                timerProgressBar: true
            });
        } else {
            if (chk) chk.checked = !activo;
            Swal.fire({ icon: "error", title: "Error", text: data.message, confirmButtonColor: "#e11d48" });
        }
    } catch (err) {
        if (chk) chk.checked = !activo;
        Swal.fire({ icon: "error", title: "Error de conexión", text: "No se pudo guardar la configuración.", confirmButtonColor: "#e11d48" });
    }
}

// ============================================================================
// 1. APERTURA DE CAJA (CONTEO DE BILLETES, MONEDAS Y CENTAVOS NIO + USD)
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
    const inpNio = document.getElementById("apertura_input_nio");
    const inpUsd = document.getElementById("apertura_input_usd");

    let subtotalNIO = inpNio ? (parseFloat(inpNio.value) || 0) : 0;
    let subtotalUSD = inpUsd ? (parseFloat(inpUsd.value) || 0) : 0;

    // Soporte retrocompatible si existieran campos de desglose
    document.querySelectorAll('#modal-apertura-caja input[data-moneda="NIO"]').forEach(inp => {
        const cant = parseInt(inp.value) || 0;
        const den = parseFloat(inp.dataset.denominacion) || 0;
        subtotalNIO += (cant * den);
    });
    document.querySelectorAll('#modal-apertura-caja input[data-moneda="USD"]').forEach(inp => {
        const cant = parseInt(inp.value) || 0;
        const den = parseFloat(inp.dataset.denominacion) || 0;
        subtotalUSD += (cant * den);
    });

    const centsUSD = aCentavos(subtotalUSD);
    const centsNIO = aCentavos(subtotalNIO);

    // Conversión cruzada homogénea en centavos enteros
    const equivNIOCentavos = Math.round(subtotalUSD * TASA_CAMBIO * 100);
    const totalConsolidadoNIOCentavos = centsNIO + equivNIOCentavos;
    const totalConsolidadoNIO = totalConsolidadoNIOCentavos / 100;

    const equivUSDCents = Math.round((subtotalNIO / TASA_CAMBIO) * 100);
    const totalConsolidadoUSDCents = centsUSD + equivUSDCents;
    const totalConsolidadoUSD = totalConsolidadoUSDCents / 100;

    const txtSubNIO = document.getElementById("apertura_subtotal_nio");
    const txtSubUSD = document.getElementById("apertura_subtotal_usd");
    const txtTotalNIO = document.getElementById("apertura_total_general_nio");
    const txtTotalUSD = document.getElementById("apertura_total_general_usd");
    const txtResumen = document.getElementById("apertura_txt_desglose_resumen");

    if (txtSubNIO) txtSubNIO.textContent = `C$ ${subtotalNIO.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    if (txtSubUSD) txtSubUSD.textContent = `$ ${subtotalUSD.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    if (txtTotalNIO) txtTotalNIO.textContent = `C$ ${totalConsolidadoNIO.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    if (txtTotalUSD) txtTotalUSD.textContent = `≈ $ ${totalConsolidadoUSD.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} USD`;
    if (txtResumen) txtResumen.textContent = `C$ ${subtotalNIO.toFixed(2)} + $ ${subtotalUSD.toFixed(2)} (T.C. ${TASA_CAMBIO})`;

    return { totalUSD: totalConsolidadoUSD, totalNIO: totalConsolidadoNIO, subtotalNIO, subtotalUSD };
}

document.getElementById("form-abrir-caja")?.addEventListener("submit", async function (e) {
    e.preventDefault();

    const calculo = calcularAperturaBilletes();
    const inputNotas = document.getElementById("apertura_notas");
    const notas = inputNotas ? inputNotas.value.trim() : '';

    const desglose = {
        modo: "directo",
        cordobas: {},
        dolares: {},
        subtotal_nio: calculo.subtotalNIO,
        subtotal_usd: calculo.subtotalUSD,
        total_consolidado_nio: calculo.totalNIO,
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
        // Se guarda en Córdobas como moneda principal del sistema
        datos.append("monto_inicial", calculo.totalNIO.toFixed(2));
        datos.append("desglose_json", JSON.stringify(desglose));
        datos.append("notas", notas);

        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_caja_arqueo.php`, { method: "POST", body: datos });
        const data = await res.json();

        if (data.status === "success") {
            cerrarModalAperturaCaja();
            await Swal.fire({
                icon: 'success',
                title: '¡Caja Abierta!',
                html: `Turno iniciado con saldo inicial en Córdobas de <b>C$ ${calculo.totalNIO.toFixed(2)}</b> <br><span class="text-xs text-zinc-500">(≈ $${calculo.totalUSD.toFixed(2)} USD)</span>`,
                confirmButtonColor: '#e11d48'
            });
            window.location.reload();
        } else {
            Swal.fire({ icon: 'error', title: 'No se pudo abrir la caja', text: data.message, confirmButtonColor: '#e11d48' });
        }
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Error al comunicarse con el servidor.', confirmButtonColor: '#e11d48' });
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.textContent = "Confirmar Apertura de Caja";
        }
    }
});

// ============================================================================
// 2. ENTRADAS Y RETIROS MANUALES DE CAJA (+ ENTRADA / - RETIRO EN C$ O $)
// ============================================================================
let monedaMovimientoCaja = 'NIO'; // 'NIO' o 'USD' (Córdobas por defecto)

function seleccionarMonedaMovimientoCaja(moneda) {
    monedaMovimientoCaja = (moneda === 'USD') ? 'USD' : 'NIO';

    const btnUSD = document.getElementById("btn-mov-moneda-usd");
    const btnNIO = document.getElementById("btn-mov-moneda-nio");
    const lblMonto = document.getElementById("lbl-mov-caja-monto");
    const txtEquiv = document.getElementById("txt-mov-caja-equivalente");
    const inpMonto = document.getElementById("mov_caja_monto");

    if (monedaMovimientoCaja === 'USD') {
        if (btnUSD) btnUSD.className = "py-2 px-3 rounded-xl text-xs font-bold bg-rose-600 text-white shadow-sm transition-all cursor-pointer flex items-center justify-center gap-1.5";
        if (btnNIO) btnNIO.className = "py-2 px-3 rounded-xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-800 hover:bg-rose-100 transition-all cursor-pointer flex items-center justify-center gap-1.5";
        if (lblMonto) lblMonto.textContent = "Monto en Dólares ($ USD):";
        if (txtEquiv) txtEquiv.classList.remove("hidden");
    } else {
        if (btnNIO) btnNIO.className = "py-2 px-3 rounded-xl text-xs font-bold bg-rose-600 text-white shadow-sm transition-all cursor-pointer flex items-center justify-center gap-1.5";
        if (btnUSD) btnUSD.className = "py-2 px-3 rounded-xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-800 hover:bg-rose-100 transition-all cursor-pointer flex items-center justify-center gap-1.5";
        if (lblMonto) lblMonto.textContent = "Monto en Córdobas (C$ NIO):";
        if (txtEquiv) txtEquiv.classList.remove("hidden");
    }

    actualizarEquivalenteMovimientoCaja();
    if (inpMonto) inpMonto.focus();
}

function actualizarEquivalenteMovimientoCaja() {
    const inpMonto = document.getElementById("mov_caja_monto");
    const txtEquiv = document.getElementById("txt-mov-caja-equivalente");
    if (!txtEquiv) return;

    const montoIngresado = parseFloat(inpMonto?.value || 0);
    if (monedaMovimientoCaja === 'NIO') {
        const equivUSD = montoIngresado > 0 ? (montoIngresado / TASA_CAMBIO) : 0;
        txtEquiv.textContent = `Equivalente en dólares: $${equivUSD.toFixed(2)} USD (T.C. ${TASA_CAMBIO})`;
    } else {
        const equivNIO = montoIngresado > 0 ? (montoIngresado * TASA_CAMBIO) : 0;
        txtEquiv.textContent = `Equivalente en córdobas: C$ ${equivNIO.toFixed(2)} NIO (T.C. ${TASA_CAMBIO})`;
    }
}

function modalMovimientoCaja(tipo) {
    const modal = document.getElementById("modal-movimiento-caja");
    const form = document.getElementById("form-movimiento-caja");
    const inputTipo = document.getElementById("mov_caja_tipo");
    const titulo = document.getElementById("titulo-modal-mov-caja");
    const icono = document.getElementById("icono-modal-mov-caja");
    const btnSubmit = document.getElementById("btn-submit-mov-caja");

    if (form) form.reset();
    seleccionarMonedaMovimientoCaja('NIO');

    const esEgreso = (String(tipo).toLowerCase() === 'egreso');
    if (inputTipo) inputTipo.value = esEgreso ? 'EGRESO' : 'INGRESO';

    if (titulo) {
        titulo.textContent = esEgreso ? 'Registrar Retiro / Gasto Menor' : 'Registrar Entrada de Efectivo';
    }
    if (icono) {
        icono.className = esEgreso
            ? 'w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-lg'
            : 'w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg';
        icono.innerHTML = esEgreso
            ? '<i class="ph-bold ph-arrow-up-right"></i>'
            : '<i class="ph-bold ph-arrow-down-left"></i>';
    }
    if (btnSubmit) {
        btnSubmit.textContent = esEgreso ? 'Confirmar Retiro' : 'Confirmar Entrada';
    }

    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
        setTimeout(() => {
            document.getElementById("mov_caja_monto")?.focus();
        }, 100);
    }
}

function cerrarModalMovimientoCaja() {
    const modal = document.getElementById("modal-movimiento-caja");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

document.getElementById("form-movimiento-caja")?.addEventListener("submit", async function (e) {
    e.preventDefault();

    const cajaId = document.getElementById("mov_caja_id")?.value || window.cajaIdActiva;
    const tipo = document.getElementById("mov_caja_tipo")?.value || 'INGRESO';
    const montoOriginal = parseFloat(document.getElementById("mov_caja_monto")?.value || 0);
    const conceptoRaw = (document.getElementById("mov_caja_concepto")?.value || '').trim();

    if (montoOriginal <= 0 || !conceptoRaw) {
        Swal.fire({
            icon: 'warning',
            title: 'Datos incompletos',
            text: 'Ingresa un monto válido y el concepto del movimiento.',
            confirmButtonColor: '#e11d48'
        });
        return;
    }

    // Convertir a Córdobas si fue ingresado en USD para guardar homogéneo en DB
    const montoNIO = (monedaMovimientoCaja === 'USD')
        ? (montoOriginal * TASA_CAMBIO)
        : montoOriginal;

    const conceptoFinal = (monedaMovimientoCaja === 'USD')
        ? `${conceptoRaw} ($ ${montoOriginal.toFixed(2)} USD)`
        : conceptoRaw;

    const btn = document.getElementById("btn-submit-mov-caja");
    if (btn) btn.disabled = true;

    try {
        const datos = new FormData();
        datos.append("accion", "registrar_movimiento_caja");
        datos.append("caja_id", cajaId);
        datos.append("tipo", tipo);
        datos.append("monto", montoNIO.toFixed(2));
        datos.append("concepto", conceptoFinal);

        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_caja_arqueo.php`, {
            method: "POST",
            body: datos
        });
        const data = await res.json();

        if (data.status === "success") {
            cerrarModalMovimientoCaja();
            await Swal.fire({
                icon: 'success',
                title: 'Movimiento Registrado',
                text: data.message,
                confirmButtonColor: '#e11d48'
            });
            window.location.reload();
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message, confirmButtonColor: '#e11d48' });
        }
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudo conectar con el servidor.', confirmButtonColor: '#e11d48' });
    } finally {
        if (btn) btn.disabled = false;
    }
});

// ============================================================================
// 3. CIERRE Y ARQUEO DE CAJA (CONTEO DE BILLETES, MONEDAS Y CENTAVOS)
// ============================================================================
function modalCierreCaja(cajaId) {
    const id = cajaId || window.cajaIdActiva;
    abrirModalCierreCaja(id);
}

async function abrirModalCierreCaja(cajaId) {
    const id = cajaId || window.cajaIdActiva;
    const modal = document.getElementById("modal-cierre-caja");
    const cargando = document.getElementById("cierre-cargando");
    const form = document.getElementById("form-cerrar-caja");

    const inpId = document.getElementById("cierre_caja_id");
    const txtNotas = document.getElementById("cierre_notas");
    const txtDif = document.getElementById("cierre_txt_diferencia");
    const inpCierreNio = document.getElementById("cierre_input_nio");
    const inpCierreUsd = document.getElementById("cierre_input_usd");

    if (inpId) inpId.value = id;
    if (txtNotas) txtNotas.value = "";
    if (txtDif) txtDif.textContent = "$ 0.00";
    if (inpCierreNio) inpCierreNio.value = "";
    if (inpCierreUsd) inpCierreUsd.value = "";

    document.querySelectorAll('#modal-cierre-caja input[type="number"]').forEach(i => i.value = "");

    if (cargando) cargando.classList.remove("hidden");
    if (form) form.classList.add("hidden");
    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    }

    try {
        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_caja_arqueo.php?accion=obtener_resumen_caja&caja_id=${id}`);
        const data = await res.json();

        if (data.status === "success") {
            // El backend devuelve los montos en Córdobas (moneda principal)
            esperadoNIOCalculado = Math.round((parseFloat(data.esperado_nio || data.esperado_efectivo) || 0) * 100) / 100;
            const esperadoUSD = Math.round((esperadoNIOCalculado / TASA_CAMBIO) * 100) / 100;
            const ventasTurno = Math.round((parseFloat(data.total_efectivo) || 0) * 100) / 100;
            const abonosTurno = Math.round((parseFloat(data.total_abonos_credito) || 0) * 100) / 100;
            const totalVentasYAbonos = Math.round((ventasTurno + abonosTurno) * 100) / 100;
            const entradasExtra = Math.round((parseFloat(data.total_entradas) || 0) * 100) / 100;
            const egresosTotales = Math.round((parseFloat(data.total_egresos) || 0) * 100) / 100;

            const lblBase = document.getElementById("cierre_txt_base");
            const lblEfec = document.getElementById("cierre_txt_efectivo");
            const lblEnt = document.getElementById("cierre_txt_entradas");
            const lblEgr = document.getElementById("cierre_txt_egresos");
            const lblEsp = document.getElementById("cierre_txt_esperado");
            const lblEspUsd = document.getElementById("cierre_txt_esperado_usd") || document.getElementById("cierre_txt_esperado_nio");

            if (lblBase) lblBase.textContent = `C$ ${data.monto_inicial.toFixed(2)}`;
            if (lblEfec) lblEfec.textContent = `+C$ ${totalVentasYAbonos.toFixed(2)}`;
            if (lblEnt) lblEnt.textContent = `+C$ ${entradasExtra.toFixed(2)}`;
            if (lblEgr) lblEgr.textContent = `-C$ ${egresosTotales.toFixed(2)}`;
            if (lblEsp) lblEsp.textContent = `C$ ${esperadoNIOCalculado.toFixed(2)}`;
            if (lblEspUsd) lblEspUsd.textContent = `≈ $ ${esperadoUSD.toFixed(2)} USD`;

            if (cargando) cargando.classList.add("hidden");
            if (form) form.classList.remove("hidden");
            calcularCierreBilletes();
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message, confirmButtonColor: '#e11d48' });
            cerrarModalCierreCaja();
        }
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Error al obtener resumen de caja.', confirmButtonColor: '#e11d48' });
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
    const inpNio = document.getElementById("cierre_input_nio");
    const inpUsd = document.getElementById("cierre_input_usd");

    let subtotalNIO = inpNio ? (parseFloat(inpNio.value) || 0) : 0;
    let subtotalUSD = inpUsd ? (parseFloat(inpUsd.value) || 0) : 0;

    // Soporte retrocompatible si existieran denominaciones físicas
    document.querySelectorAll('#modal-cierre-caja input[data-cierre-moneda="NIO"]').forEach(inp => {
        const cant = parseInt(inp.value) || 0;
        const den = parseFloat(inp.dataset.cierreDenominacion) || 0;
        subtotalNIO += (cant * den);
    });

    // Dólares (Billetes, Monedas y Centavos)
    document.querySelectorAll('#modal-cierre-caja input[data-cierre-moneda="USD"]').forEach(inp => {
        const cant = parseInt(inp.value) || 0;
        const den = parseFloat(inp.dataset.cierreDenominacion) || 0;
        subtotalUSD += (cant * den);
    });

    // 1. Unificación de base a Centavos de Córdobas (moneda principal)
    const centsUSD = aCentavos(subtotalUSD);
    const centsNIO = aCentavos(subtotalNIO);

    // Contado homogeneizado en Córdobas (C$ NIO):
    const equivNIOCentavos = Math.round(subtotalUSD * TASA_CAMBIO * 100);
    const totalRealNIOCentavos = centsNIO + equivNIOCentavos;
    const totalRealNIO = totalRealNIOCentavos / 100;

    // Contado homogeneizado en Dólares ($ USD):
    const equivUSDCents = Math.round((subtotalNIO / TASA_CAMBIO) * 100);
    const totalRealUSDCents = centsUSD + equivUSDCents;
    const totalRealUSD = totalRealUSDCents / 100;

    // 2. Total Esperado en Córdobas y Dólares
    const esperadoNIOCentavos = Math.round(esperadoNIOCalculado * 100);
    const esperadoUSD = Math.round((esperadoNIOCalculado / TASA_CAMBIO) * 100) / 100;

    // Diferencias en centavos enteros de Córdobas
    const difNIOCentavos = totalRealNIOCentavos - esperadoNIOCentavos;

    // 3. Validación de Cuadre Comercial Cero:
    // Si la diferencia es de 0 centavos (o menor a 1 centavo por redondeo)
    const esCuadrada = (Math.abs(difNIOCentavos) < 2);
    let diferenciaUSD = 0;
    let diferenciaNIO = 0;

    if (esCuadrada) {
        diferenciaUSD = 0;
        diferenciaNIO = 0;
    } else {
        diferenciaNIO = difNIOCentavos / 100;
        diferenciaUSD = Math.round((diferenciaNIO / TASA_CAMBIO) * 100) / 100;
    }

    const txtSubNIO = document.getElementById("cierre_subtotal_nio");
    const txtSubUSD = document.getElementById("cierre_subtotal_usd");
    const txtReal = document.getElementById("cierre_txt_total_real");
    const txtRealUSD = document.getElementById("cierre_txt_total_real_usd") || document.getElementById("cierre_txt_total_real_nio");
    const txtDif = document.getElementById("cierre_txt_diferencia");
    const txtDifUSD = document.getElementById("cierre_txt_diferencia_usd") || document.getElementById("cierre_txt_diferencia_nio");
    const lblEspUsd = document.getElementById("cierre_txt_esperado_usd") || document.getElementById("cierre_txt_esperado_nio");

    if (txtSubNIO) txtSubNIO.textContent = `C$ ${subtotalNIO.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    if (txtSubUSD) txtSubUSD.textContent = `$ ${subtotalUSD.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    if (txtReal) txtReal.textContent = `C$ ${totalRealNIO.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    if (txtRealUSD) txtRealUSD.textContent = `≈ $ ${totalRealUSD.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} USD`;

    if (lblEspUsd) {
        lblEspUsd.textContent = `≈ $ ${esperadoUSD.toFixed(2)} USD`;
    }

    if (txtDif) {
        const difNIOFormatted = Math.abs(diferenciaNIO).toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const difUSDFormatted = Math.abs(diferenciaUSD).toFixed(2);
        if (esCuadrada) {
            txtDif.textContent = "C$ 0.00 (Cuadrada)";
            txtDif.className = "text-base font-black text-emerald-700 font-mono";
            if (txtDifUSD) {
                txtDifUSD.textContent = "≈ $ 0.00 USD";
                txtDifUSD.className = "text-[11px] text-emerald-600 font-bold block font-mono";
            }
        } else if (diferenciaNIO > 0) {
            txtDif.textContent = `+ C$ ${difNIOFormatted} (Sobrante)`;
            txtDif.className = "text-base font-black text-blue-700 font-mono";
            if (txtDifUSD) {
                txtDifUSD.textContent = `≈ + $ ${difUSDFormatted} USD`;
                txtDifUSD.className = "text-[11px] text-blue-600 font-bold block font-mono";
            }
        } else {
            txtDif.textContent = `- C$ ${difNIOFormatted} (Faltante)`;
            txtDif.className = "text-base font-black text-red-600 font-mono";
            if (txtDifUSD) {
                txtDifUSD.textContent = `≈ - $ ${difUSDFormatted} USD`;
                txtDifUSD.className = "text-[11px] text-red-500 font-bold block font-mono";
            }
        }
    }

    return {
        totalRealUSD,
        totalRealNIO,
        subtotalNIO,
        subtotalUSD,
        diferenciaUSD,
        diferenciaNIO,
        diferencia: diferenciaNIO,
        esCuadrada
    };
}

document.getElementById("form-cerrar-caja")?.addEventListener("submit", async function (e) {
    e.preventDefault();

    const cajaId = document.getElementById("cierre_caja_id").value;
    const calculo = calcularCierreBilletes();
    const inputNotas = document.getElementById("cierre_notas");
    const notas = inputNotas ? inputNotas.value.trim() : '';

    const desglose = {
        modo: "directo",
        cordobas: {},
        dolares: {},
        subtotal_nio: calculo.subtotalNIO,
        subtotal_usd: calculo.subtotalUSD,
        total_real_nio: calculo.totalRealNIO,
        total_real_usd: calculo.totalRealUSD,
        diferencia_nio: calculo.diferenciaNIO,
        diferencia_usd: calculo.diferenciaUSD,
        diferencia: calculo.diferenciaNIO
    };

    document.querySelectorAll('#modal-cierre-caja input[data-cierre-moneda="NIO"]').forEach(inp => {
        desglose.cordobas[inp.dataset.cierreDenominacion] = parseInt(inp.value) || 0;
    });
    document.querySelectorAll('#modal-cierre-caja input[data-cierre-moneda="USD"]').forEach(inp => {
        desglose.dolares[inp.dataset.cierreDenominacion] = parseInt(inp.value) || 0;
    });

    let difTexto = 'C$ 0.00 (Cuadrada)';
    let difColorClass = 'text-emerald-700';
    if (!calculo.esCuadrada) {
        if (calculo.diferenciaNIO > 0) {
            difTexto = `+C$ ${Math.abs(calculo.diferenciaNIO).toFixed(2)} (Sobrante) | +$ ${Math.abs(calculo.diferenciaUSD).toFixed(2)} USD`;
            difColorClass = 'text-blue-700';
        } else {
            difTexto = `-C$ ${Math.abs(calculo.diferenciaNIO).toFixed(2)} (Faltante) | -$ ${Math.abs(calculo.diferenciaUSD).toFixed(2)} USD`;
            difColorClass = 'text-red-600';
        }
    }

    const esperadoNIOTxt = esperadoNIOCalculado.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const esperadoUSDTxt = (esperadoNIOCalculado / TASA_CAMBIO).toFixed(2);

    const confirm = await Swal.fire({
        title: '¿Confirmar Arqueo y Cierre de Turno?',
        html: `
            <div class="text-left text-xs space-y-2.5 p-3.5 bg-rose-50/70 rounded-2xl border border-rose-200 mt-2 font-sans">
                <!-- Desglose físico en efectivo (Córdobas y Dólares) -->
                <div>
                    <span class="text-[10px] font-bold text-rose-900 uppercase tracking-wider block mb-1.5">Efectivo Físico Contado en Caja:</span>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="bg-white p-2.5 rounded-xl border border-blue-200/80 shadow-xs">
                            <span class="text-[10px] font-bold text-blue-700 flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-blue-600"></span> Córdobas (C$):
                            </span>
                            <b class="text-sm font-black text-blue-900 mt-0.5 block">C$ ${calculo.subtotalNIO.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</b>
                        </div>
                        <div class="bg-white p-2.5 rounded-xl border border-emerald-200/80 shadow-xs">
                            <span class="text-[10px] font-bold text-emerald-700 flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span> Dólares ($):
                            </span>
                            <b class="text-sm font-black text-emerald-900 mt-0.5 block">$ ${calculo.subtotalUSD.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</b>
                        </div>
                    </div>
                </div>

                <!-- Resumen consolidado del Arqueo en Córdobas como principal -->
                <div class="pt-2 border-t border-rose-200 space-y-1.5 font-mono text-[11px]">
                    <div class="flex justify-between items-center text-noir">
                        <span class="font-sans font-semibold text-rose-950">Total Físico Contado:</span>
                        <b class="text-xs font-bold text-noir">C$ ${calculo.totalRealNIO.toFixed(2)} <span class="text-zinc-500 font-normal text-[10px]">(≈ $${calculo.totalRealUSD.toFixed(2)} USD)</span></b>
                    </div>
                    <div class="flex justify-between items-center text-noir">
                        <span class="font-sans font-semibold text-rose-950">Esperado en Gaveta:</span>
                        <b class="text-xs font-bold text-noir">C$ ${esperadoNIOTxt} <span class="text-zinc-500 font-normal text-[10px]">(≈ $${esperadoUSDTxt} USD)</span></b>
                    </div>
                    <div class="flex justify-between items-center pt-1.5 border-t border-rose-200">
                        <span class="font-sans font-bold text-noir">Diferencia de Arqueo:</span>
                        <b class="${difColorClass} font-bold text-xs">${difTexto}</b>
                    </div>
                </div>
            </div>
        `,
        icon: calculo.esCuadrada ? 'success' : 'warning',
        showCancelButton: true,
        confirmButtonColor: '#181114',
        cancelButtonColor: '#e11d48',
        confirmButtonText: 'Sí, cerrar turno',
        cancelButtonText: 'Cancelar',
        reverseButtons: true
    });

    if (!confirm.isConfirmed) return;

    const btn = document.getElementById("btn-submit-cerrar-caja");
    if (btn) {
        btn.disabled = true;
        btn.textContent = "Cerrando caja...";
    }

    try {
        const datos = new FormData();
        datos.append("accion", "cerrar_caja");
        datos.append("caja_id", cajaId);
        // Se envía monto_real en Córdobas (C$)
        const montoRealAEnviar = calculo.esCuadrada ? esperadoNIOCalculado.toFixed(2) : calculo.totalRealNIO.toFixed(2);
        datos.append("monto_real", montoRealAEnviar);
        datos.append("desglose_json", JSON.stringify(desglose));
        datos.append("notas", notas);

        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_caja_arqueo.php`, { method: "POST", body: datos });
        const data = await res.json();

        if (data.status === "success") {
            cerrarModalCierreCaja();
            await Swal.fire({
                icon: 'success',
                title: '¡Turno Cerrado!',
                text: 'El arqueo y cierre de caja se ha guardado correctamente.',
                confirmButtonColor: '#e11d48'
            });
            window.location.reload();
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message, confirmButtonColor: '#e11d48' });
        }
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Error al conectar con el servidor.', confirmButtonColor: '#e11d48' });
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.textContent = "Confirmar Arqueo y Cerrar Turno";
        }
    }
});

// ============================================================================
// 4. DETALLE COMPLETO DE TURNO (HISTORIAL, APERTURA, CIERRE, FALTANTES)
// ============================================================================
function cerrarModalDetalleTurno() {
    const modal = document.getElementById("modal-detalle-turno");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

function generarHtmlDesglose(desglose) {
    if (!desglose) {
        return '<p class="text-zinc-400 italic text-[11px] py-1 text-center">Sin registro de efectivo</p>';
    }

    const subNio = parseFloat(desglose.subtotal_nio) || 0;
    const subUsd = parseFloat(desglose.subtotal_usd) || 0;

    let itemsNIO = [];
    let itemsUSD = [];

    if (desglose.cordobas) {
        Object.entries(desglose.cordobas).forEach(([den, cant]) => {
            const c = parseInt(cant) || 0;
            const d = parseFloat(den) || 0;
            if (c > 0) {
                const sub = (c * d).toFixed(2);
                const labelDen = d >= 1 ? `C$ ${d}` : `${Math.round(d * 100)}¢`;
                itemsNIO.push(`
                    <div class="flex justify-between items-center py-1 px-1.5 rounded bg-blue-50/50 border border-blue-100/60 font-mono text-[10px]">
                        <span class="text-blue-900 font-semibold">${labelDen} &times; ${c}</span>
                        <b class="text-blue-950 font-bold">C$ ${sub}</b>
                    </div>
                `);
            }
        });
    }

    if (desglose.dolares) {
        Object.entries(desglose.dolares).forEach(([den, cant]) => {
            const c = parseInt(cant) || 0;
            const d = parseFloat(den) || 0;
            if (c > 0) {
                const sub = (c * d).toFixed(2);
                const labelDen = d >= 1 ? `$ ${d}` : `${Math.round(d * 100)}¢`;
                itemsUSD.push(`
                    <div class="flex justify-between items-center py-1 px-1.5 rounded bg-emerald-50/50 border border-emerald-100/60 font-mono text-[10px]">
                        <span class="text-emerald-900 font-semibold">${labelDen} &times; ${c}</span>
                        <b class="text-emerald-950 font-bold">$ ${sub}</b>
                    </div>
                `);
            }
        });
    }

    if (itemsNIO.length === 0 && itemsUSD.length === 0) {
        return `
            <div class="grid grid-cols-2 gap-2 text-[11px] font-mono py-1">
                <div class="bg-blue-50/70 border border-blue-200/70 rounded-lg p-2 text-center">
                    <span class="text-[10px] text-blue-700 block font-sans font-bold">Córdobas (C$)</span>
                    <b class="text-blue-950 font-bold text-xs">C$ ${subNio.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</b>
                </div>
                <div class="bg-emerald-50/70 border border-emerald-200/70 rounded-lg p-2 text-center">
                    <span class="text-[10px] text-emerald-700 block font-sans font-bold">Dólares ($)</span>
                    <b class="text-emerald-950 font-bold text-xs">$ ${subUsd.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</b>
                </div>
            </div>
        `;
    }

    let html = '';
    if (itemsNIO.length > 0) {
        html += '<div class="space-y-1 mb-2">' + itemsNIO.join('') + '</div>';
    }
    if (itemsUSD.length > 0) {
        html += '<div class="space-y-1">' + itemsUSD.join('') + '</div>';
    }
    return html;
}

async function abrirModalDetalleTurno(cajaId) {
    const modal = document.getElementById("modal-detalle-turno");
    const loading = document.getElementById("det_loading");
    const cuerpo = document.getElementById("det_cuerpo");

    if (!modal) return;

    modal.classList.remove("hidden");
    modal.classList.add("flex");
    if (loading) loading.classList.remove("hidden");
    if (cuerpo) cuerpo.classList.add("hidden");

    try {
        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_caja_arqueo.php?accion=obtener_detalle_caja&caja_id=${cajaId}`);
        const data = await res.json();

        if (data.status !== "success" || !data.caja) {
            cerrarModalDetalleTurno();
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'No se pudo cargar el detalle del turno.',
                confirmButtonColor: '#e11d48'
            });
            return;
        }

        const caja = data.caja;
        const estaAbierta = (caja.status || '').toUpperCase() === 'ABIERTA';
        const dif = parseFloat(caja.diferencia) || 0;
        const difNIO = parseFloat(caja.diferencia_nio) || 0;

        // 1. Título y badges
        const detTitulo = document.getElementById("det_titulo");
        const detBadge = document.getElementById("det_status_badge");
        const detSubtitulo = document.getElementById("det_subtitulo");

        if (detTitulo) detTitulo.textContent = `Turno #${caja.id} - ${caja.usuario_nombre}`;
        if (detBadge) {
            if (estaAbierta) {
                detBadge.className = "px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 border border-emerald-200 inline-flex items-center gap-1";
                detBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Abierta (En curso)';
            } else {
                detBadge.className = "px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-zinc-100 text-zinc-700 border border-zinc-200";
                detBadge.textContent = "Cerrada";
            }
        }
        if (detSubtitulo) {
            detSubtitulo.textContent = `Apertura: ${caja.fecha_apertura} ${caja.fecha_cierre ? '• Cierre: ' + caja.fecha_cierre : ''}`;
        }

        // 2. Banner de Diferencia / Faltante
        const bannerDif = document.getElementById("det_banner_diferencia");
        if (bannerDif) {
            if (estaAbierta) {
                bannerDif.className = "p-3.5 rounded-2xl border bg-blue-50/70 border-blue-200 text-blue-900 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 text-xs";
                bannerDif.innerHTML = `
                    <div class="flex items-center gap-2.5">
                        <i class="ph-bold ph-hourglass-high text-xl text-blue-600 shrink-0"></i>
                        <div>
                            <b class="text-sm font-bold text-blue-950">Turno de Caja en Curso</b>
                            <span class="block text-[11px] text-blue-700">El arqueo físico y resultado de auditoría se determinarán al realizar el cierre.</span>
                        </div>
                    </div>
                `;
            } else if (dif < -0.01) {
                // FALTANTE
                bannerDif.className = "p-3.5 rounded-2xl border bg-red-50 border-red-200 text-red-950 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 text-xs";
                bannerDif.innerHTML = `
                    <div class="flex items-start gap-2.5">
                        <i class="ph-bold ph-warning-circle text-2xl text-red-600 shrink-0 mt-0.5"></i>
                        <div>
                            <b class="text-sm font-black text-red-700 flex items-center gap-1.5">
                                ¡Faltante Registrado en Caja!
                            </b>
                            <span class="block text-[11px] text-red-600 font-medium">
                                El conteo físico en gaveta fue menor al total esperado por ventas y movimientos.
                            </span>
                            ${caja.notas_cierre ? `
                                <div class="mt-1.5 p-2 rounded-lg bg-white/80 border border-red-200/80 text-[11px] text-red-900">
                                    <span class="font-bold text-red-800">Justificación / Motivo del Cajero:</span> "${caja.notas_cierre}"
                                </div>
                            ` : ''}
                        </div>
                    </div>
                    <div class="sm:text-right shrink-0 bg-white/70 p-2 sm:p-2.5 rounded-xl border border-red-200/60 w-full sm:w-auto">
                        <span class="text-[10px] font-bold text-red-800 uppercase block tracking-wider">Monto Faltante:</span>
                        <b class="text-base font-black text-red-600 font-mono">-C$ ${Math.abs(dif).toFixed(2)}</b>
                        <span class="block text-xs font-bold text-red-500 font-mono">≈ -$${(Math.abs(dif) / TASA_CAMBIO).toFixed(2)} USD</span>
                    </div>
                `;
            } else if (dif > 0.01) {
                // SOBRANTE
                bannerDif.className = "p-3.5 rounded-2xl border bg-blue-50 border-blue-200 text-blue-950 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 text-xs";
                bannerDif.innerHTML = `
                    <div class="flex items-start gap-2.5">
                        <i class="ph-bold ph-plus-circle text-2xl text-blue-600 shrink-0 mt-0.5"></i>
                        <div>
                            <b class="text-sm font-black text-blue-800">¡Sobrante de Efectivo Registrado!</b>
                            <span class="block text-[11px] text-blue-700 font-medium">
                                El conteo físico en gaveta superó el total esperado.
                            </span>
                            ${caja.notas_cierre ? `
                                <div class="mt-1.5 p-2 rounded-lg bg-white/80 border border-blue-200/80 text-[11px] text-blue-900">
                                    <span class="font-bold text-blue-800">Nota del Cajero:</span> "${caja.notas_cierre}"
                                </div>
                            ` : ''}
                        </div>
                    </div>
                    <div class="sm:text-right shrink-0 bg-white/70 p-2 sm:p-2.5 rounded-xl border border-blue-200/60 w-full sm:w-auto">
                        <span class="text-[10px] font-bold text-blue-800 uppercase block tracking-wider">Monto Sobrante:</span>
                        <b class="text-base font-black text-blue-700 font-mono">+C$ ${dif.toFixed(2)}</b>
                        <span class="block text-xs font-bold text-blue-600 font-mono">≈ +$${(dif / TASA_CAMBIO).toFixed(2)} USD</span>
                    </div>
                `;
            } else {
                // CUADRADA
                bannerDif.className = "p-3.5 rounded-2xl border bg-emerald-50 border-emerald-200 text-emerald-950 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 text-xs";
                bannerDif.innerHTML = `
                    <div class="flex items-start gap-2.5">
                        <i class="ph-bold ph-check-circle text-2xl text-emerald-600 shrink-0 mt-0.5"></i>
                        <div>
                            <b class="text-sm font-black text-emerald-800">¡Caja Cuadrada Perfectamente!</b>
                            <span class="block text-[11px] text-emerald-700 font-medium">
                                El conteo físico de billetes y monedas coincidió con exactitud con el monto esperado.
                            </span>
                        </div>
                    </div>
                    <div class="sm:text-right shrink-0 bg-white/70 p-2 sm:p-2.5 rounded-xl border border-emerald-200/60 w-full sm:w-auto">
                        <span class="text-[10px] font-bold text-emerald-800 uppercase block tracking-wider">Diferencia:</span>
                        <b class="text-base font-black text-emerald-700 font-mono">C$ 0.00 (Cuadrada)</b>
                        <span class="block text-xs font-bold text-emerald-600 font-mono">≈ $0.00 USD</span>
                    </div>
                `;
            }
        }

        // 3. Apertura
        document.getElementById("det_apertura_fecha").textContent = caja.fecha_apertura;
        document.getElementById("det_apertura_nio").textContent = `C$ ${caja.apertura_nio.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
        document.getElementById("det_apertura_usd").textContent = `$ ${caja.apertura_usd.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
        const apertTotalNIO = caja.monto_inicial;
        const apertTotalUSD = Math.round((apertTotalNIO / caja.tasa_cambio) * 100) / 100;
        const elApertNIO = document.getElementById("det_apertura_total_nio");
        const elApertUSD = document.getElementById("det_apertura_total_usd");
        if (elApertNIO) elApertNIO.textContent = `C$ ${apertTotalNIO.toFixed(2)}`;
        if (elApertUSD) elApertUSD.textContent = `≈ $ ${apertTotalUSD.toFixed(2)} USD`;
        document.getElementById("det_apertura_desglose_lista").innerHTML = generarHtmlDesglose(caja.desglose_apertura);

        const apertNotasBox = document.getElementById("det_apertura_notas_box");
        const apertNotas = document.getElementById("det_apertura_notas");
        if (caja.notas_apertura && caja.notas_apertura.trim() !== '') {
            apertNotas.textContent = caja.notas_apertura;
            apertNotasBox.classList.remove("hidden");
        } else {
            apertNotasBox.classList.add("hidden");
        }

        // 4. Cierre
        document.getElementById("det_cierre_fecha").textContent = caja.fecha_cierre ? caja.fecha_cierre : 'En curso';
        document.getElementById("det_cierre_nio").textContent = `C$ ${caja.cierre_nio.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
        document.getElementById("det_cierre_usd").textContent = `$ ${caja.cierre_usd.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
        const cierreTotalNIO = caja.monto_final;
        const cierreTotalUSD = Math.round((cierreTotalNIO / caja.tasa_cambio) * 100) / 100;
        const elCierreNIO = document.getElementById("det_cierre_total_nio");
        const elCierreUSD = document.getElementById("det_cierre_total_usd");
        if (elCierreNIO) elCierreNIO.textContent = estaAbierta ? 'C$ 0.00' : `C$ ${cierreTotalNIO.toFixed(2)}`;
        if (elCierreUSD) elCierreUSD.textContent = estaAbierta ? 'Pendiente' : `≈ $ ${cierreTotalUSD.toFixed(2)} USD`;
        document.getElementById("det_cierre_desglose_lista").innerHTML = estaAbierta 
            ? '<p class="text-zinc-400 italic text-[11px] py-2 text-center">Turno en curso: arqueo pendiente</p>'
            : generarHtmlDesglose(caja.desglose_cierre);

        const cierreNotasBox = document.getElementById("det_cierre_notas_box");
        const cierreNotas = document.getElementById("det_cierre_notas");
        if (caja.notas_cierre && caja.notas_cierre.trim() !== '') {
            cierreNotas.textContent = caja.notas_cierre;
            cierreNotasBox.classList.remove("hidden");
        } else {
            cierreNotasBox.classList.add("hidden");
        }

        // 5. Flujo de Caja
        const totalEfecYAbonos = (parseFloat(caja.ventas_efectivo) || 0) + (parseFloat(caja.abonos_credito) || 0);
        document.getElementById("det_ventas_efectivo").textContent = `+C$ ${totalEfecYAbonos.toFixed(2)}`;
        const totalBancos = (caja.ventas_transferencia || 0) + (caja.ventas_tarjeta || 0);
        document.getElementById("det_ventas_bancos").textContent = `C$ ${totalBancos.toFixed(2)}`;
        document.getElementById("det_ventas_bancos_desc").textContent = `Transf: C$ ${(caja.ventas_transferencia||0).toFixed(2)} • Tarj: C$ ${(caja.ventas_tarjeta||0).toFixed(2)}`;
        document.getElementById("det_entradas_manuales").textContent = `+C$ ${(caja.total_entradas || 0).toFixed(2)}`;
        document.getElementById("det_egresos_manuales").textContent = `-C$ ${(caja.total_egresos || 0).toFixed(2)}`;

        const elEspNIO = document.getElementById("det_esperado_efectivo_nio") || document.getElementById("det_esperado_efectivo_usd");
        const elEspUSD = document.getElementById("det_esperado_efectivo_usd");
        if (elEspNIO) elEspNIO.textContent = `C$ ${caja.esperado_efectivo.toFixed(2)}`;
        if (elEspUSD && elEspUSD !== elEspNIO) elEspUSD.textContent = `≈ $ ${(caja.esperado_efectivo / caja.tasa_cambio).toFixed(2)} USD`;

        const resAudit = document.getElementById("det_resultado_auditoria");
        const resAuditUSD = document.getElementById("det_resultado_auditoria_usd") || document.getElementById("det_resultado_auditoria_nio");
        if (estaAbierta) {
            resAudit.className = "text-base font-black font-serif text-zinc-600 font-mono";
            resAudit.textContent = "Pendiente de Cierre";
            if (resAuditUSD) {
                resAuditUSD.className = "text-xs font-bold block text-zinc-400 font-mono";
                resAuditUSD.textContent = "Arqueo no realizado";
            }
        } else if (dif < -0.01) {
            resAudit.className = "text-base font-black font-serif text-red-600 font-mono";
            resAudit.textContent = `-C$ ${Math.abs(dif).toFixed(2)} (Faltante)`;
            if (resAuditUSD) {
                resAuditUSD.className = "text-xs font-black block text-red-500 font-mono";
                resAuditUSD.textContent = `≈ -$${(Math.abs(dif) / caja.tasa_cambio).toFixed(2)} USD`;
            }
        } else if (dif > 0.01) {
            resAudit.className = "text-base font-black font-serif text-blue-700 font-mono";
            resAudit.textContent = `+C$ ${dif.toFixed(2)} (Sobrante)`;
            if (resAuditUSD) {
                resAuditUSD.className = "text-xs font-bold block text-blue-600 font-mono";
                resAuditUSD.textContent = `≈ +$${(dif / caja.tasa_cambio).toFixed(2)} USD`;
            }
        } else {
            resAudit.className = "text-base font-black font-serif text-emerald-700 font-mono";
            resAudit.textContent = "C$ 0.00 (Cuadrada)";
            if (resAuditUSD) {
                resAuditUSD.className = "text-xs font-bold block text-emerald-600 font-mono";
                resAuditUSD.textContent = "≈ $ 0.00 USD";
            }
        }

        // 6. Lista de movimientos si existen
        const movWrapper = document.getElementById("det_movimientos_wrapper");
        const movLista = document.getElementById("det_movimientos_lista");
        if (caja.movimientos && caja.movimientos.length > 0) {
            movWrapper.classList.remove("hidden");
            movLista.innerHTML = caja.movimientos.map(m => {
                const esEgreso = m.tipo === 'EGRESO';
                const colorTipo = esEgreso ? 'text-red-700 bg-red-50 border-red-200' : 'text-emerald-700 bg-emerald-50 border-emerald-200';
                const signo = esEgreso ? '-' : '+';
                return `
                    <div class="flex justify-between items-center py-1.5 text-[11px]">
                        <div class="flex items-center gap-2">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase border ${colorTipo}">
                                ${m.tipo}
                            </span>
                            <span class="text-noir font-medium">${m.concepto}</span>
                            <span class="text-zinc-400 text-[10px]">• ${m.fecha}</span>
                        </div>
                        <b class="font-mono ${esEgreso ? 'text-red-600' : 'text-emerald-700'}">${signo}C$ ${m.monto.toFixed(2)}</b>
                    </div>
                `;
            }).join('');
        } else {
            movWrapper.classList.add("hidden");
        }

        // Mostrar contenido
        if (loading) loading.classList.add("hidden");
        if (cuerpo) cuerpo.classList.remove("hidden");

    } catch (err) {
        cerrarModalDetalleTurno();
        Swal.fire({
            icon: 'error',
            title: 'Error de conexión',
            text: 'Ocurrió un error al obtener la información del turno.',
            confirmButtonColor: '#e11d48'
        });
    }
}
