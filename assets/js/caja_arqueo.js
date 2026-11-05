const TASA_CAMBIO = 36.65; // C$ por cada $1 USD
let esperadoDolaresCalculado = 0;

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
    let subtotalNIO = 0;
    let subtotalUSD = 0;

    // Córdobas (Billetes, Monedas y Centavos)
    document.querySelectorAll('#modal-apertura-caja input[data-moneda="NIO"]').forEach(inp => {
        const cant = parseInt(inp.value) || 0;
        const den = parseFloat(inp.dataset.denominacion) || 0;
        subtotalNIO += (cant * den);
    });

    // Dólares (Billetes, Monedas y Centavos)
    document.querySelectorAll('#modal-apertura-caja input[data-moneda="USD"]').forEach(inp => {
        const cant = parseInt(inp.value) || 0;
        const den = parseFloat(inp.dataset.denominacion) || 0;
        subtotalUSD += (cant * den);
    });

    const centsUSD = aCentavos(subtotalUSD);
    const centsNIO = aCentavos(subtotalNIO);

    // Conversión cruzada homogénea en centavos enteros
    const equivUSDCents = Math.round((subtotalNIO / TASA_CAMBIO) * 100);
    const totalConsolidadoUSDCents = centsUSD + equivUSDCents;
    const totalConsolidadoUSD = totalConsolidadoUSDCents / 100;

    const equivNIOCentavos = Math.round(subtotalUSD * TASA_CAMBIO * 100);
    const totalConsolidadoNIOCentavos = centsNIO + equivNIOCentavos;
    const totalConsolidadoNIO = totalConsolidadoNIOCentavos / 100;

    const txtSubNIO = document.getElementById("apertura_subtotal_nio");
    const txtSubUSD = document.getElementById("apertura_subtotal_usd");
    const txtTotal = document.getElementById("apertura_total_general_usd");
    const txtTotalNIO = document.getElementById("apertura_total_general_nio");
    const txtResumen = document.getElementById("apertura_txt_desglose_resumen");

    if (txtSubNIO) txtSubNIO.textContent = `C$ ${subtotalNIO.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    if (txtSubUSD) txtSubUSD.textContent = `$ ${subtotalUSD.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    if (txtTotal) txtTotal.textContent = `$ ${totalConsolidadoUSD.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    if (txtTotalNIO) txtTotalNIO.textContent = `≈ C$ ${totalConsolidadoNIO.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} NIO`;
    if (txtResumen) txtResumen.textContent = `C$ ${subtotalNIO.toFixed(2)} + $ ${subtotalUSD.toFixed(2)} (T.C. ${TASA_CAMBIO})`;

    return { totalUSD: totalConsolidadoUSD, totalNIO: totalConsolidadoNIO, subtotalNIO, subtotalUSD };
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

        const res = await fetch("/Tienda_perfumenes/controllers/crud_caja_arqueo.php", { method: "POST", body: datos });
        const data = await res.json();

        if (data.status === "success") {
            cerrarModalAperturaCaja();
            await Swal.fire({
                icon: 'success',
                title: '¡Caja Abierta!',
                html: `Turno iniciado con un saldo inicial consolidado de <b>$${calculo.totalUSD.toFixed(2)}</b>`,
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
// 2. ENTRADAS Y RETIROS MANUALES DE CAJA (+ ENTRADA / - RETIRO EN $ O C$)
// ============================================================================
let monedaMovimientoCaja = 'USD'; // 'USD' o 'NIO'

function seleccionarMonedaMovimientoCaja(moneda) {
    monedaMovimientoCaja = (moneda === 'NIO') ? 'NIO' : 'USD';

    const btnUSD = document.getElementById("btn-mov-moneda-usd");
    const btnNIO = document.getElementById("btn-mov-moneda-nio");
    const lblMonto = document.getElementById("lbl-mov-caja-monto");
    const txtEquiv = document.getElementById("txt-mov-caja-equivalente");
    const inpMonto = document.getElementById("mov_caja_monto");

    if (monedaMovimientoCaja === 'USD') {
        if (btnUSD) btnUSD.className = "py-2 px-3 rounded-xl text-xs font-bold bg-rose-600 text-white shadow-sm transition-all cursor-pointer flex items-center justify-center gap-1.5";
        if (btnNIO) btnNIO.className = "py-2 px-3 rounded-xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-800 hover:bg-rose-100 transition-all cursor-pointer flex items-center justify-center gap-1.5";
        if (lblMonto) lblMonto.textContent = "Monto en Dólares ($ USD):";
        if (txtEquiv) txtEquiv.classList.add("hidden");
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
        txtEquiv.textContent = `Equivalente en gaveta: $${equivUSD.toFixed(2)} USD (T.C. ${TASA_CAMBIO})`;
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
    seleccionarMonedaMovimientoCaja('USD');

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

    const montoUSD = (monedaMovimientoCaja === 'NIO')
        ? (montoOriginal / TASA_CAMBIO)
        : montoOriginal;

    const conceptoFinal = (monedaMovimientoCaja === 'NIO')
        ? `${conceptoRaw} (C$ ${montoOriginal.toFixed(2)})`
        : conceptoRaw;

    const btn = document.getElementById("btn-submit-mov-caja");
    if (btn) btn.disabled = true;

    try {
        const datos = new FormData();
        datos.append("accion", "registrar_movimiento_caja");
        datos.append("caja_id", cajaId);
        datos.append("tipo", tipo);
        datos.append("monto", montoUSD.toFixed(2));
        datos.append("concepto", conceptoFinal);

        const res = await fetch("/Tienda_perfumenes/controllers/crud_caja_arqueo.php", {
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

    if (inpId) inpId.value = id;
    if (txtNotas) txtNotas.value = "";
    if (txtDif) txtDif.textContent = "$ 0.00";

    document.querySelectorAll('#modal-cierre-caja input[type="number"]').forEach(i => i.value = "");

    if (cargando) cargando.classList.remove("hidden");
    if (form) form.classList.add("hidden");
    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    }

    try {
        const res = await fetch(`/Tienda_perfumenes/controllers/crud_caja_arqueo.php?accion=obtener_resumen_caja&caja_id=${id}`);
        const data = await res.json();

        if (data.status === "success") {
            esperadoDolaresCalculado = Math.round((parseFloat(data.esperado_efectivo) || 0) * 100) / 100;
            const ventasTurno = Math.round((parseFloat(data.total_efectivo) || 0) * 100) / 100;
            const entradasExtra = Math.round((parseFloat(data.total_entradas) || 0) * 100) / 100;
            const egresosTotales = Math.round((parseFloat(data.total_egresos) || 0) * 100) / 100;
            // Esperado en Córdobas con redondeo comercial estricto al alza (múltiplos de 0.05 / 5 y 10 centavos)
            const esperadoNioInicial = data.esperado_nio 
                ? parseFloat(data.esperado_nio) 
                : redondearComercialArribaNIO(esperadoDolaresCalculado * TASA_CAMBIO);

            const lblBase = document.getElementById("cierre_txt_base");
            const lblEfec = document.getElementById("cierre_txt_efectivo");
            const lblEnt = document.getElementById("cierre_txt_entradas");
            const lblEgr = document.getElementById("cierre_txt_egresos");
            const lblEsp = document.getElementById("cierre_txt_esperado");
            const lblEspNio = document.getElementById("cierre_txt_esperado_nio");

            if (lblBase) lblBase.textContent = `$ ${data.monto_inicial.toFixed(2)}`;
            if (lblEfec) lblEfec.textContent = `+$ ${ventasTurno.toFixed(2)}`;
            if (lblEnt) lblEnt.textContent = `+$ ${entradasExtra.toFixed(2)}`;
            if (lblEgr) lblEgr.textContent = `-$ ${egresosTotales.toFixed(2)}`;
            if (lblEsp) lblEsp.textContent = `$ ${esperadoDolaresCalculado.toFixed(2)}`;
            if (lblEspNio) lblEspNio.textContent = `≈ C$ ${esperadoNioInicial.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})} NIO`;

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
    let subtotalNIO = 0;
    let subtotalUSD = 0;

    // Córdobas (Billetes, Monedas y Centavos)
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

    // 1. Unificación de base a Centavos de Córdobas (moneda física principal en gaveta) y Dólares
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

    // 2. Total Esperado en Córdobas con Redondeo Comercial hacia arriba (múltiplos de 0.05 - Cero Pérdidas)
    // El sistema redime centavos residuales (ej: 0.09) redondeando hacia arriba a los 10 centavos superiores (7,504.10 NIO)
    const esperadoUSD = Math.round(esperadoDolaresCalculado * 100) / 100;
    const esperadoNIO = redondearComercialArribaNIO(esperadoUSD * TASA_CAMBIO);
    const esperadoNIOCentavos = Math.round(esperadoNIO * 100);
    const esperadoUSDCents = aCentavos(esperadoUSD);

    // Diferencias en centavos enteros
    const difNIOCentavos = totalRealNIOCentavos - esperadoNIOCentavos;
    const difUSDCents = totalRealUSDCents - esperadoUSDCents;

    // 3. Validación de Cuadre Comercial Cero:
    // Si el conteo físico coincide exactamente con el monto esperado o no hay diferencia en gaveta
    const esCuadrada = (difNIOCentavos === 0 || (difUSDCents === 0 && Math.abs(difNIOCentavos) < 5));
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
    const txtRealNIO = document.getElementById("cierre_txt_total_real_nio");
    const txtDif = document.getElementById("cierre_txt_diferencia");
    const txtDifNIO = document.getElementById("cierre_txt_diferencia_nio");
    const lblEspNio = document.getElementById("cierre_txt_esperado_nio");

    if (txtSubNIO) txtSubNIO.textContent = `C$ ${subtotalNIO.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    if (txtSubUSD) txtSubUSD.textContent = `$ ${subtotalUSD.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    if (txtReal) txtReal.textContent = `$ ${totalRealUSD.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    if (txtRealNIO) txtRealNIO.textContent = `≈ C$ ${totalRealNIO.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} NIO`;

    // El Total Esperado en Córdobas siempre muestra el valor real en circulación
    if (lblEspNio) {
        lblEspNio.textContent = `≈ C$ ${esperadoNIO.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} NIO`;
    }

    if (txtDif) {
        const difNIOFormatted = Math.abs(diferenciaNIO).toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (esCuadrada) {
            txtDif.textContent = "$ 0.00 (Cuadrada)";
            txtDif.className = "text-base font-black text-emerald-700";
            if (txtDifNIO) {
                txtDifNIO.textContent = "≈ C$ 0.00 NIO (Cuadrada)";
                txtDifNIO.className = "text-[11px] text-emerald-600 font-bold block";
            }
        } else if (diferenciaUSD > 0) {
            txtDif.textContent = `+ $ ${diferenciaUSD.toFixed(2)} (Sobrante)`;
            txtDif.className = "text-base font-black text-blue-700";
            if (txtDifNIO) {
                txtDifNIO.textContent = `≈ + C$ ${difNIOFormatted} NIO (Sobrante)`;
                txtDifNIO.className = "text-[11px] text-blue-600 font-bold block";
            }
        } else {
            txtDif.textContent = `- $ ${Math.abs(diferenciaUSD).toFixed(2)} (Faltante)`;
            txtDif.className = "text-base font-black text-red-600";
            if (txtDifNIO) {
                txtDifNIO.textContent = `≈ - C$ ${difNIOFormatted} NIO (Faltante)`;
                txtDifNIO.className = "text-[11px] text-red-500 font-bold block";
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
        diferencia: diferenciaUSD,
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
        cordobas: {},
        dolares: {},
        subtotal_nio: calculo.subtotalNIO,
        subtotal_usd: calculo.subtotalUSD,
        total_real_usd: calculo.totalRealUSD,
        total_real_nio: calculo.totalRealNIO,
        diferencia_usd: calculo.diferenciaUSD,
        diferencia_nio: calculo.diferenciaNIO,
        diferencia: calculo.diferenciaUSD
    };

    document.querySelectorAll('#modal-cierre-caja input[data-cierre-moneda="NIO"]').forEach(inp => {
        desglose.cordobas[inp.dataset.cierreDenominacion] = parseInt(inp.value) || 0;
    });
    document.querySelectorAll('#modal-cierre-caja input[data-cierre-moneda="USD"]').forEach(inp => {
        desglose.dolares[inp.dataset.cierreDenominacion] = parseInt(inp.value) || 0;
    });

    let difTexto = '$0.00 (Cuadrada)';
    let difColorClass = 'text-emerald-700';
    if (!calculo.esCuadrada) {
        if (calculo.diferenciaUSD > 0) {
            difTexto = `+$${calculo.diferenciaUSD.toFixed(2)} (Sobrante) | +C$ ${Math.abs(calculo.diferenciaNIO).toFixed(2)}`;
            difColorClass = 'text-blue-700';
        } else {
            difTexto = `-$${Math.abs(calculo.diferenciaUSD).toFixed(2)} (Faltante) | -C$ ${Math.abs(calculo.diferenciaNIO).toFixed(2)}`;
            difColorClass = 'text-red-600';
        }
    }

    const esperadoNIOValor = redondearComercialArribaNIO(esperadoDolaresCalculado * TASA_CAMBIO);
    const esperadoNIOTexto = esperadoNIOValor.toLocaleString('es-NI', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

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

                <!-- Resumen consolidado del Arqueo -->
                <div class="pt-2 border-t border-rose-200 space-y-1.5 font-mono text-[11px]">
                    <div class="flex justify-between items-center text-noir">
                        <span class="font-sans font-semibold text-rose-950">Total Físico Contado:</span>
                        <b class="text-xs font-bold text-noir">$${calculo.totalRealUSD.toFixed(2)} <span class="text-rose-700 font-normal text-[10px]">(≈ C$ ${calculo.totalRealNIO.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})})</span></b>
                    </div>
                    <div class="flex justify-between items-center text-noir">
                        <span class="font-sans font-semibold text-rose-950">Esperado en Gaveta:</span>
                        <b class="text-xs font-bold text-noir">$${esperadoDolaresCalculado.toFixed(2)} <span class="text-rose-700 font-normal text-[10px]">(≈ C$ ${esperadoNIOTexto})</span></b>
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
        // Si la caja está cuadrada según la tolerancia estricta, enviamos el monto esperado exacto
        const montoRealAEnviar = calculo.esCuadrada ? esperadoDolaresCalculado.toFixed(2) : calculo.totalRealUSD.toFixed(2);
        datos.append("monto_real", montoRealAEnviar);
        datos.append("desglose_json", JSON.stringify(desglose));
        datos.append("notas", notas);

        const res = await fetch("/Tienda_perfumenes/controllers/crud_caja_arqueo.php", { method: "POST", body: datos });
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
    if (!desglose || (!desglose.cordobas && !desglose.dolares)) {
        return '<p class="text-zinc-400 italic text-[11px] py-1 text-center">Sin desglose de denominaciones registrado</p>';
    }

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
        return '<p class="text-zinc-400 italic text-[11px] py-1 text-center">Sin denominaciones físicas individuales</p>';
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
        const res = await fetch(`/Tienda_perfumenes/controllers/crud_caja_arqueo.php?accion=obtener_detalle_caja&caja_id=${cajaId}`);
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
                        <b class="text-base font-black text-red-600">-$${Math.abs(dif).toFixed(2)} USD</b>
                        <span class="block text-xs font-black text-red-500">Faltó: -C$ ${difNIO.toFixed(2)} NIO</span>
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
                        <b class="text-base font-black text-blue-700">+$${dif.toFixed(2)} USD</b>
                        <span class="block text-xs font-bold text-blue-600">+C$ ${difNIO.toFixed(2)} NIO</span>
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
                        <b class="text-base font-black text-emerald-700">$0.00 (Cuadrada)</b>
                        <span class="block text-xs font-bold text-emerald-600">≈ C$ 0.00 NIO</span>
                    </div>
                `;
            }
        }

        // 3. Apertura
        document.getElementById("det_apertura_fecha").textContent = caja.fecha_apertura;
        document.getElementById("det_apertura_nio").textContent = `C$ ${caja.apertura_nio.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
        document.getElementById("det_apertura_usd").textContent = `$ ${caja.apertura_usd.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
        document.getElementById("det_apertura_total_usd").textContent = `$${caja.monto_inicial.toFixed(2)}`;
        const apertTotalNIO = Math.round(caja.monto_inicial * caja.tasa_cambio * 100) / 100;
        document.getElementById("det_apertura_total_nio").textContent = `≈ C$ ${apertTotalNIO.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})} NIO`;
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
        document.getElementById("det_cierre_total_usd").textContent = estaAbierta ? '$0.00' : `$${caja.monto_final.toFixed(2)}`;
        const cierreTotalNIO = Math.round(caja.monto_final * caja.tasa_cambio * 100) / 100;
        document.getElementById("det_cierre_total_nio").textContent = estaAbierta ? 'Pendiente' : `≈ C$ ${cierreTotalNIO.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})} NIO`;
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
        document.getElementById("det_ventas_efectivo").textContent = `+$${caja.ventas_efectivo.toFixed(2)}`;
        const totalBancos = (caja.ventas_transferencia || 0) + (caja.ventas_tarjeta || 0);
        document.getElementById("det_ventas_bancos").textContent = `$${totalBancos.toFixed(2)}`;
        document.getElementById("det_ventas_bancos_desc").textContent = `Transf: $${(caja.ventas_transferencia||0).toFixed(2)} • Tarj: $${(caja.ventas_tarjeta||0).toFixed(2)}`;
        document.getElementById("det_entradas_manuales").textContent = `+$${(caja.total_entradas || 0).toFixed(2)}`;
        document.getElementById("det_egresos_manuales").textContent = `-$${(caja.total_egresos || 0).toFixed(2)}`;

        document.getElementById("det_esperado_efectivo_usd").textContent = `$${caja.esperado_efectivo.toFixed(2)}`;
        document.getElementById("det_esperado_efectivo_nio").textContent = `≈ C$ ${caja.esperado_nio.toLocaleString('es-NI', {minimumFractionDigits: 2, maximumFractionDigits: 2})} NIO`;

        const resAudit = document.getElementById("det_resultado_auditoria");
        const resAuditNIO = document.getElementById("det_resultado_auditoria_nio");
        if (estaAbierta) {
            resAudit.className = "text-base font-black font-serif text-zinc-600";
            resAudit.textContent = "Pendiente de Cierre";
            resAuditNIO.className = "text-xs font-bold block text-zinc-400";
            resAuditNIO.textContent = "Arqueo no realizado";
        } else if (dif < -0.01) {
            resAudit.className = "text-base font-black font-serif text-red-600";
            resAudit.textContent = `-$${Math.abs(dif).toFixed(2)} (Faltante)`;
            resAuditNIO.className = "text-xs font-black block text-red-500";
            resAuditNIO.textContent = `Faltó: -C$ ${difNIO.toFixed(2)} NIO`;
        } else if (dif > 0.01) {
            resAudit.className = "text-base font-black font-serif text-blue-700";
            resAudit.textContent = `+$${dif.toFixed(2)} (Sobrante)`;
            resAuditNIO.className = "text-xs font-bold block text-blue-600";
            resAuditNIO.textContent = `+C$ ${difNIO.toFixed(2)} NIO`;
        } else {
            resAudit.className = "text-base font-black font-serif text-emerald-700";
            resAudit.textContent = "$0.00 (Cuadrada)";
            resAuditNIO.className = "text-xs font-bold block text-emerald-600";
            resAuditNIO.textContent = "≈ C$ 0.00 NIO";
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
                        <b class="font-mono ${esEgreso ? 'text-red-600' : 'text-emerald-700'}">${signo}$${m.monto.toFixed(2)}</b>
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
