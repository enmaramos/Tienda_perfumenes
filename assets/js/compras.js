////////////////////////////////////////////////////////////////////////////
//////////////////// MODAL NUEVA ORDEN DE COMPRA //////////////////////////
////////////////////////////////////////////////////////////////////////////

document.addEventListener("DOMContentLoaded", function () {
    const modal         = document.getElementById("modal-compra-proveedor");
    const abrirModal    = document.getElementById("abrir-modal-compra");
    const cerrarModal   = document.getElementById("cerrar-modal-compra");
    const cancelarModal = document.getElementById("btn-cancelar-compra");

    // =====================================================================
    // ABRIR MODAL
    // =====================================================================
    if (abrirModal) {
        abrirModal.addEventListener("click", function () {
            abrirModalNuevaCompra();
        });
    }

    // =====================================================================
    // CERRAR MODAL
    // =====================================================================
    function cerrarCompra() {
        if (modal) {
            modal.classList.add("hidden");
            modal.classList.remove("flex");
        }
    }

    if (cerrarModal) {
        cerrarModal.addEventListener("click", cerrarCompra);
    }

    if (cancelarModal) {
        cancelarModal.addEventListener("click", cerrarCompra);
    }
});

////////////////////////////////////////////////////////////////////////////
//////////////////// GENERAR NÚMERO DE ORDEN ///////////////////////////////
////////////////////////////////////////////////////////////////////////////

async function abrirModalNuevaCompra() {
    const modal = document.getElementById("modal-compra-proveedor");
    const badge = document.getElementById("badge_codigo_texto");

    // Limpiar campos de gastos de envío/retiro y notas al abrir una nueva compra
    ["compra_costo_envio", "compra_peso_libras", "compra_tarifa_libra", "compra_costo_retiro", "compra_notas", "buscar-prod-catalogo-compra"].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = "";
    });
    toggleGastosEnvioCompra(false);
    const chkIng = document.getElementById("compra_ingreso_inmediato");
    if (chkIng) chkIng.checked = true;
    actualizarModoIngresoUI();
    recalcularTotalesCompra();

    if (badge) {
        badge.textContent = "#Cargando...";
    }

    try {
        const respuesta = await fetch(
            `${window.APP_BASE || ''}/controllers/generar_N_fac.php?accion=obtener_codigo`
        );

        if (!respuesta.ok) {
            throw new Error(`Error HTTP: ${respuesta.status}`);
        }

        const data = await respuesta.json();

        if (data.status === "success") {
            if (badge) badge.textContent = "#" + data.codigo;
        } else {
            if (badge) badge.textContent = "#Error";
            console.error("Error al generar número:", data.message);
        }

    } catch (error) {
        console.error("Error al obtener número de orden:", error);
        if (badge) badge.textContent = "#Error";
    }

    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    }
}

////////////////////////////////////////////////////////////////////////////
/////////// MOSTRAR PRODUCTOS SEGÚN EL PROVEEDOR SELECCIONADO //////////////
////////////////////////////////////////////////////////////////////////////

// Variables de estado en memoria
let productosProveedorActual = [];
let proveedorIdSeleccionadoAnterior = "";
let monedaCompraActual = "NIO"; // 'NIO' (C$) o 'USD' ($)

function obtenerTasaCompra() {
    const inp = document.getElementById("compra_tasa_cambio");
    const val = parseFloat(inp ? inp.value : 0);
    if (!isNaN(val) && val > 0) return val;
    return (typeof window.TASA_CAMBIO_COMPRAS === "number" && window.TASA_CAMBIO_COMPRAS > 0) ? window.TASA_CAMBIO_COMPRAS : 36.62;
}

function obtenerFactorMonedaCompra() {
    return monedaCompraActual === "USD" ? obtenerTasaCompra() : 1.0;
}

function simboloMonedaCompra() {
    return monedaCompraActual === "USD" ? "$" : "C$";
}

function esProveedorInternoSeleccionado() {
    const sel = document.getElementById("compra_proveedor_id");
    if (!sel || !sel.value) return false;
    const pid = parseInt(sel.value, 10);
    if (pid === 1) return true;
    const txt = (sel.options[sel.selectedIndex]?.text || "").toLowerCase();
    return txt.includes("garag") && txt.includes("interno");
}

function actualizarModoIngresoUI() {
    const esInterno = esProveedorInternoSeleccionado();
    const bannerInterno = document.getElementById("banner-surtido-interno");
    const wrapExterno = document.getElementById("wrap-ingreso-inmediato");
    const titCatalogo = document.getElementById("titulo-catalogo-compra");

    if (bannerInterno) bannerInterno.classList.toggle("hidden", !esInterno);
    if (wrapExterno) wrapExterno.classList.toggle("hidden", esInterno);
    if (titCatalogo) {
        titCatalogo.textContent = esInterno
            ? "Catálogo completo (Perfumería Garagón)"
            : "Productos del proveedor";
    }
    actualizarBotonRegistrarCompra();
}

function actualizarBotonRegistrarCompra() {
    const esInterno = esProveedorInternoSeleccionado();
    const chk = document.getElementById("compra_ingreso_inmediato");
    const ingresoDirecto = esInterno ? true : Boolean(chk ? chk.checked : true);
    const btn = document.getElementById("btn-registrar-compra");
    const badge = document.getElementById("badge-modo-ingreso");

    if (badge) {
        if (ingresoDirecto) {
            badge.textContent = "Directo";
            badge.className = "px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[9px] font-extrabold uppercase";
        } else {
            badge.textContent = "Pendiente";
            badge.className = "px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[9px] font-extrabold uppercase";
        }
    }

    if (btn) {
        btn.textContent = ingresoDirecto
            ? "Registrar Compra e Ingresar Stock"
            : "Guardar como Pedido Pendiente";
    }
}

function cambiarMonedaCompra(nuevaMoneda) {
    const destino = nuevaMoneda === "USD" ? "USD" : "NIO";
    if (destino === monedaCompraActual) return;

    const tasa = obtenerTasaCompra();
    const convertir = (v) => {
        const n = parseFloat(v) || 0;
        if (n <= 0) return 0;
        return destino === "USD" ? +(n / tasa).toFixed(2) : +(n * tasa).toFixed(2);
    };

    // Convertir precios de los productos ya agregados al carrito
    carritoCompra.forEach(item => {
        item.precio_costo = convertir(item.precio_costo);
    });

    // Convertir gastos de envío / tarifa / retiro si tenían monto
    ["compra_costo_envio", "compra_tarifa_libra", "compra_costo_retiro"].forEach(id => {
        const el = document.getElementById(id);
        if (el && el.value !== "" && parseFloat(el.value) > 0) {
            el.value = convertir(el.value).toFixed(2);
        }
    });

    monedaCompraActual = destino;

    const btnNio = document.getElementById("btn-moneda-nio");
    const btnUsd = document.getElementById("btn-moneda-usd");
    const boxTasa = document.getElementById("box-tasa-cambio-compra");

    if (btnNio && btnUsd) {
        if (destino === "USD") {
            btnUsd.className = "px-2.5 py-1 rounded-md text-[10px] font-extrabold bg-rose-600 text-white shadow-2xs transition-all cursor-pointer";
            btnNio.className = "px-2.5 py-1 rounded-md text-[10px] font-extrabold text-rose-800 hover:bg-white/70 transition-all cursor-pointer";
        } else {
            btnNio.className = "px-2.5 py-1 rounded-md text-[10px] font-extrabold bg-rose-600 text-white shadow-2xs transition-all cursor-pointer";
            btnUsd.className = "px-2.5 py-1 rounded-md text-[10px] font-extrabold text-rose-800 hover:bg-white/70 transition-all cursor-pointer";
        }
    }

    if (boxTasa) {
        boxTasa.classList.toggle("hidden", destino !== "USD");
        boxTasa.classList.toggle("flex", destino === "USD");
    }

    const simb = simboloMonedaCompra();
    document.querySelectorAll(".lbl-moneda-compra").forEach(el => {
        el.textContent = simb;
    });

    renderizarCarrito();
}

function toggleGastosEnvioCompra(forzarAbierto = null) {
    const panel = document.getElementById("panel-gastos-envio-compra");
    const icono = document.getElementById("icono-toggle-envio-compra");
    if (!panel) return;
    const abrir = (forzarAbierto === null) ? panel.classList.contains("hidden") : Boolean(forzarAbierto);
    panel.classList.toggle("hidden", !abrir);
    if (icono) icono.classList.toggle("rotate-180", abrir);
}

function calcularRetiroPorPeso() {
    const peso = parseFloat(document.getElementById("compra_peso_libras")?.value || 0) || 0;
    const tarifa = parseFloat(document.getElementById("compra_tarifa_libra")?.value || 0) || 0;
    const inpRetiro = document.getElementById("compra_costo_retiro");

    if (peso > 0 && tarifa > 0 && inpRetiro) {
        inpRetiro.value = (peso * tarifa).toFixed(2);
    }
    recalcularTotalesCompra();
}

function filtrarCatalogoCompraModal(query) {
    const norm = (t) => String(t || "").toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").trim();
    const q = norm(query);
    const cards = document.querySelectorAll("#lista-productos-proveedor .item-catalogo-compra");
    cards.forEach(card => {
        const blob = norm(card.getAttribute("data-search") || card.textContent);
        card.classList.toggle("hidden", q !== "" && !blob.includes(q));
    });
}

function obtenerResumenCostosCompra() {
    const factor = obtenerFactorMonedaCompra();
    const tasa = obtenerTasaCompra();
    const envioIn = Math.max(0, parseFloat(document.getElementById("compra_costo_envio")?.value || 0) || 0);
    const pesoLb = Math.max(0, parseFloat(document.getElementById("compra_peso_libras")?.value || 0) || 0);
    const retiroIn = Math.max(0, parseFloat(document.getElementById("compra_costo_retiro")?.value || 0) || 0);

    let totalUnidades = 0;
    let subtotalIn = 0;
    carritoCompra.forEach(it => {
        totalUnidades += (parseInt(it.cantidad, 10) || 0);
        subtotalIn += (parseInt(it.cantidad, 10) || 0) * (parseFloat(it.precio_costo) || 0);
    });

    const subtotalC = +(subtotalIn * factor).toFixed(2);
    const envioC = +(envioIn * factor).toFixed(2);
    const retiroC = +(retiroIn * factor).toFixed(2);
    const gastosExtraC = +(envioC + retiroC).toFixed(2);
    const totalC = +(subtotalC + gastosExtraC).toFixed(2);
    const totalUsd = tasa > 0 ? +(totalC / tasa).toFixed(2) : 0;
    const extraPorUnidadC = totalUnidades > 0 ? (gastosExtraC / totalUnidades) : 0;

    return {
        moneda: monedaCompraActual,
        simbolo: simboloMonedaCompra(),
        factor,
        tasa,
        totalUnidades,
        subtotalIn,
        subtotalC,
        envioIn,
        envioC,
        pesoLb,
        retiroIn,
        retiroC,
        gastosExtraC,
        totalC,
        totalUsd,
        extraPorUnidadC
    };
}

function recalcularTotalesCompra() {
    const r = obtenerResumenCostosCompra();

    const lblSub = document.getElementById("compra_subtotal_texto");
    const lblGastos = document.getElementById("compra_gastos_texto");
    const lblTotal = document.getElementById("compra_total_texto");
    const lblUsd = document.getElementById("compra_total_usd_texto");
    const badgeExtra = document.getElementById("compra_extra_por_unidad_badge");

    if (lblSub) lblSub.textContent = `C$ ${r.subtotalC.toFixed(2)}`;
    if (lblGastos) lblGastos.textContent = `C$ ${r.gastosExtraC.toFixed(2)}`;
    if (lblTotal) lblTotal.textContent = `C$ ${r.totalC.toFixed(2)}`;
    if (lblUsd) lblUsd.textContent = `(≈ $${r.totalUsd.toFixed(2)} USD)`;
    if (badgeExtra) badgeExtra.textContent = `Extra/frasco: +C$ ${r.extraPorUnidadC.toFixed(2)}`;

    // Actualizar costo real y margen en vivo en cada tarjeta del carrito sin perder foco
    carritoCompra.forEach(item => {
        const costoBaseC = (parseFloat(item.precio_costo) || 0) * r.factor;
        const costoRealC = costoBaseC + r.extraPorUnidadC;
        const elReal = document.getElementById(`carrito-costo-real-${item.cart_key}`);
        if (elReal) {
            const pVenta = parseFloat(item.precio_venta) || 0;
            if (pVenta > 0) {
                const gan = pVenta - costoRealC;
                const colGan = gan > 0 ? "text-emerald-700" : "text-red-600";
                elReal.innerHTML = `Costo real: <b class="text-noir">C$ ${costoRealC.toFixed(2)}</b> · Venta: C$ ${pVenta.toFixed(2)} · <b class="${colGan}">${gan >= 0 ? '+' : ''}C$ ${gan.toFixed(2)}</b>`;
            } else {
                elReal.innerHTML = `Costo real puesto en tienda: <b class="text-noir">C$ ${costoRealC.toFixed(2)}</b>`;
            }
        }
    });
}

// Configuración visual unificada Estilo Maison Rose para SweetAlert2
const swalClassesMaisonRose = {
    popup: 'rounded-3xl border border-rose-200/80 shadow-2xl bg-white',
    title: 'font-serif text-xl font-bold text-noir',
    htmlContainer: 'text-xs sm:text-sm text-zinc-600',
    confirmButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-5 py-2.5 shadow-sm cursor-pointer',
    cancelButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-5 py-2.5 cursor-pointer'
};

document.addEventListener("DOMContentLoaded", function () {
    const selectProveedor = document.getElementById("compra_proveedor_id");

    if (selectProveedor) {
        selectProveedor.addEventListener("change", function () {
            const nuevoProveedorId = this.value;

            // Validación: Si el usuario intenta cambiar de proveedor teniendo productos en el carrito
            if (carritoCompra.length > 0 && proveedorActualId !== null && nuevoProveedorId !== "" && parseInt(nuevoProveedorId) !== proveedorActualId) {
                Swal.fire({
                    title: '¿Cambiar de proveedor?',
                    text: 'Ya tienes productos agregados de otro proveedor. Al cambiarlo se vaciará el carrito actual.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#181114',
                    confirmButtonText: 'Sí, cambiar y vaciar',
                    cancelButtonText: 'Mantener actual',
                    reverseButtons: true,
                    customClass: swalClassesMaisonRose
                }).then((result) => {
                    if (result.isConfirmed) {
                        carritoCompra = [];
                        proveedorActualId = null;
                        proveedorActualNombre = "";
                        renderizarCarrito();
                        proveedorIdSeleccionadoAnterior = nuevoProveedorId;
                        cargarProductosPorProveedor(nuevoProveedorId);
                    } else {
                        // Revertir la selección en el dropdown
                        selectProveedor.value = proveedorIdSeleccionadoAnterior;
                    }
                });
                return;
            }

            proveedorIdSeleccionadoAnterior = nuevoProveedorId;
            cargarProductosPorProveedor(nuevoProveedorId);
        });
    }
});

// Función para consultar y pintar la lista de productos
async function cargarProductosPorProveedor(proveedorId) {
    const contenedor = document.getElementById("lista-productos-proveedor");
    const badgeCantidad = document.getElementById("cant-productos-disponibles");
    const inpBuscar = document.getElementById("buscar-prod-catalogo-compra");
    if (inpBuscar) inpBuscar.value = "";
    actualizarModoIngresoUI();

    if (!proveedorId) {
        contenedor.innerHTML = `
            <div class="py-12 text-center text-on-surface-variant text-sm">
                Selecciona un proveedor para ver sus productos disponibles
            </div>`;
        if (badgeCantidad) badgeCantidad.textContent = "0";
        productosProveedorActual = [];
        return;
    }

    contenedor.innerHTML = `
        <div class="py-12 text-center text-on-surface-variant text-sm flex justify-center items-center gap-2">
            <span class="material-symbols-outlined animate-spin">progress_activity</span>
            <span>Cargando productos...</span>
        </div>`;

    try {
        const respuesta = await fetch(`${window.APP_BASE || ''}/controllers/crud_compras.php?accion=obtener_productos_proveedor&proveedor_id=${proveedorId}`);

        if (!respuesta.ok) {
            throw new Error(`Error HTTP: ${respuesta.status}`);
        }

        const productos = await respuesta.json();
        productosProveedorActual = productos;

        if (badgeCantidad) badgeCantidad.textContent = productos.length;

        if (productos.length === 0) {
            contenedor.innerHTML = `
                <div class="py-12 text-center text-on-surface-variant text-sm">
                    Este proveedor no tiene productos asignados.
                </div>`;
            return;
        }

        contenedor.innerHTML = "";

        productos.forEach(prod => {
            const imagenUrl = prod.imagen_url ? `${window.APP_BASE || ''}/${prod.imagen_url}` : null;
            const esActivo = parseInt(prod.activo) === 1;
            const variantes = Array.isArray(prod.variantes) ? prod.variantes : [];

            const contenedorClases = esActivo
                ? "bg-white border border-rose-200/80 rounded-2xl overflow-hidden shadow-2xs transition-all"
                : "bg-surface-container-low border border-dashed border-error/40 rounded-2xl overflow-hidden opacity-60 hover:opacity-85 transition-all";

            const badgeEstado = esActivo
                ? `<span class="text-[10px] bg-rose-50 border border-rose-200 px-2 py-0.5 rounded-full text-rose-800 font-semibold">Stock: ${prod.stock_actual}</span>`
                : `<span class="text-[10px] bg-error/15 text-error px-2 py-0.5 rounded-full font-bold uppercase tracking-wider flex items-center gap-1">
                     <span class="w-1.5 h-1.5 rounded-full bg-error inline-block animate-pulse"></span> DE BAJA (Stock: ${prod.stock_actual})
                   </span>`;

            const botonAgregar = esActivo
                ? `<button type="button" onclick="intentarAgregarProducto(${prod.id}, null)" class="inline-flex items-center justify-center w-8 h-8 bg-rose-100 text-rose-700 hover:bg-rose-600 hover:text-white rounded-xl transition-all active:scale-90 cursor-pointer" title="Agregar producto principal al pedido">
                     <span class="material-symbols-outlined text-[18px]">add</span>
                   </button>`
                : `<button type="button" onclick="intentarAgregarProducto(${prod.id}, null)" class="inline-flex items-center justify-center w-8 h-8 bg-error/10 text-error hover:bg-error hover:text-white rounded-xl transition-all active:scale-90 cursor-pointer" title="Producto de baja">
                     <span class="material-symbols-outlined text-[18px]">add</span>
                   </button>`;

            let htmlVariantes = "";
            if (variantes.length > 0) {
                let filasVariantes = "";
                variantes.forEach(v => {
                    const varActiva = esActivo && parseInt(v.activo) === 1;
                    const imgVar = v.imagen_url ? `${window.APP_BASE || ''}/${v.imagen_url}` : imagenUrl;
                    const detallesExtra = [
                        v.medida ? v.medida : null,
                        v.color ? `Color: ${v.color}` : null
                    ].filter(Boolean).join(" · ");

                    const badgeStockVar = varActiva
                        ? `<span class="text-[10px] bg-white border border-rose-200 px-2 py-0.5 rounded-full text-rose-700 font-semibold">Stock: ${v.stock_actual}</span>`
                        : `<span class="text-[10px] bg-error/15 text-error px-2 py-0.5 rounded-full font-bold uppercase">Inactiva (Stock: ${v.stock_actual})</span>`;

                    const btnAgregarVar = varActiva
                        ? `<button type="button" onclick="intentarAgregarProducto(${prod.id}, ${v.id})" class="inline-flex items-center justify-center w-7 h-7 bg-rose-600/10 text-rose-700 hover:bg-rose-600 hover:text-white rounded-lg transition-all active:scale-90 cursor-pointer" title="Agregar variante al pedido">
                             <span class="material-symbols-outlined text-[16px]">add</span>
                           </button>`
                        : `<button type="button" onclick="intentarAgregarProducto(${prod.id}, ${v.id})" class="inline-flex items-center justify-center w-7 h-7 bg-error/10 text-error hover:bg-error hover:text-white rounded-lg transition-all active:scale-90 cursor-pointer" title="Variante de baja">
                             <span class="material-symbols-outlined text-[16px]">add</span>
                           </button>`;

                    const ultimoCostoVar = parseFloat(v.ultimo_costo || 0);
                    const labelCostoVar = ultimoCostoVar > 0
                        ? `<span class="block text-xs font-bold text-zinc-700" title="Último precio de compra registrado">C$ ${ultimoCostoVar.toFixed(2)}</span>`
                        : `<span class="block text-[11px] text-zinc-400 font-medium italic" title="Sin compra previa registrada">C$ 0.00</span>`;

                    filasVariantes += `
                        <div class="flex items-center gap-2.5 p-2 bg-rose-50/50 hover:bg-rose-50 border border-rose-100 rounded-xl transition-all">
                            <div class="w-9 h-9 bg-white border border-rose-100 rounded-lg overflow-hidden flex justify-center items-center shrink-0">
                                ${imgVar
                                    ? `<img src="${imgVar}" class="w-full h-full object-cover ${!varActiva ? 'grayscale' : ''}" alt="${v.nombre_variante}" onerror="this.style.display='none'">`
                                    : `<span class="material-symbols-outlined text-rose-300 text-[18px]">sell</span>`
                                }
                            </div>
                            <div class="flex-1 min-w-0 pr-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-bold text-noir text-xs truncate">${v.nombre_variante}</span>
                                    ${detallesExtra ? `<span class="text-[10px] text-rose-600 font-medium">(${detallesExtra})</span>` : ''}
                                </div>
                                <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                                    <span class="text-[10px] text-zinc-500 font-medium">SKU: ${v.sku_variante || 'S/N'}</span>
                                    ${badgeStockVar}
                                </div>
                            </div>
                            <div class="flex items-center gap-2.5 shrink-0">
                                ${labelCostoVar}
                                ${btnAgregarVar}
                            </div>
                        </div>`;
                });

                htmlVariantes = `
                    <div class="border-t border-rose-100 bg-rose-50/20">
                        <button type="button" onclick="toggleVariantesProducto(${prod.id}, ${variantes.length})"
                            class="w-full px-3 py-1.5 flex items-center justify-between text-[11px] font-bold text-rose-700 hover:bg-rose-50/70 transition-colors cursor-pointer">
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">style</span>
                                <span id="texto-toggle-var-${prod.id}">Ver variantes (${variantes.length})</span>
                            </span>
                            <span id="icono-toggle-var-${prod.id}" class="material-symbols-outlined text-[18px] transition-transform duration-200">expand_more</span>
                        </button>
                        <div id="contenedor-variantes-prod-${prod.id}" class="hidden px-3 pb-3 pt-1.5 space-y-1.5 border-t border-rose-100/60">
                            ${filasVariantes}
                        </div>
                    </div>`;
            }

            const ultimoCosto = parseFloat(prod.ultimo_costo || 0);
            const labelCostoProd = ultimoCosto > 0
                ? `<span class="block text-xs font-bold text-zinc-700" title="Último precio de compra registrado">C$ ${ultimoCosto.toFixed(2)}</span>`
                : `<span class="block text-[11px] text-zinc-400 font-medium italic" title="Sin compra previa registrada">C$ 0.00</span>`;

            const varSearchBlob = variantes.map(v => `${v.nombre_variante || ''} ${v.sku_variante || ''}`).join(' ');
            const prodSearchBlob = `${prod.nombre || ''} ${prod.sku || ''} ${varSearchBlob}`.replace(/"/g, '&quot;');

            const htmlProducto = `
                <div class="item-catalogo-compra ${contenedorClases}" data-search="${prodSearchBlob}">
                    <div class="group flex items-center gap-3 p-3 hover:bg-rose-50/30 transition-all">
                        <!-- FOTO / ÍCONO -->
                        <div class="w-12 h-12 bg-surface-container-high rounded-lg overflow-hidden flex justify-center items-center shrink-0">
                            ${imagenUrl
                                ? `<img src="${imagenUrl}" class="w-full h-full object-cover ${!esActivo ? 'grayscale' : ''}" alt="${prod.nombre}" onerror="this.style.display='none'">`
                                : `<span class="material-symbols-outlined text-outline text-[22px]">inventory_2</span>`
                            }
                        </div>

                        <!-- INFORMACIÓN -->
                        <div class="flex-1 min-w-0 pr-2">
                            <div class="flex items-center gap-1.5">
                                <h4 class="font-semibold ${esActivo ? 'text-on-surface' : 'text-on-surface line-through decoration-error/50'} text-sm truncate">
                                    ${prod.nombre}
                                </h4>
                                <span class="text-[9px] bg-zinc-100 text-zinc-600 px-1.5 py-0.5 rounded font-semibold uppercase shrink-0">Principal</span>
                            </div>
                            <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                                <span class="text-[11px] text-outline font-medium">SKU: ${prod.sku || 'S/N'}</span>
                                ${badgeEstado}
                            </div>
                        </div>

                        <!-- PRECIO Y BOTÓN + -->
                        <div class="flex items-center gap-3 shrink-0">
                            ${labelCostoProd}
                            ${botonAgregar}
                        </div>
                    </div>
                    ${htmlVariantes}
                </div>`;

            contenedor.innerHTML += htmlProducto;
        });

    } catch (error) {
        console.error("Error al cargar productos:", error);
        contenedor.innerHTML = `
            <div class="py-12 text-center text-error text-sm">
                Error al conectar con la base de datos.
            </div>`;
    }
}

// Función para desplegar u ocultar las variantes de un producto en el catálogo del proveedor
function toggleVariantesProducto(productoId, cantidad) {
    const contenedorVar = document.getElementById(`contenedor-variantes-prod-${productoId}`);
    const icono = document.getElementById(`icono-toggle-var-${productoId}`);
    const texto = document.getElementById(`texto-toggle-var-${productoId}`);

    if (!contenedorVar) return;

    const estaOculto = contenedorVar.classList.contains("hidden");

    if (estaOculto) {
        contenedorVar.classList.remove("hidden");
        if (icono) icono.classList.add("rotate-180");
        if (texto) texto.textContent = `Ocultar variantes (${cantidad})`;
    } else {
        contenedorVar.classList.add("hidden");
        if (icono) icono.classList.remove("rotate-180");
        if (texto) texto.textContent = `Ver variantes (${cantidad})`;
    }
}

// ============================================================================
// GESTIÓN DINÁMICA DEL CARRITO DE COMPRA (CON RESTRICCIÓN DE PROVEEDOR)
// ============================================================================

let carritoCompra = [];
let proveedorActualId = null;
let proveedorActualNombre = "";

/**
 * Función interceptora para validar antes de agregar al carrito (soporta producto base y variantes)
 */
function intentarAgregarProducto(productoId, varianteId = null) {
    const producto = productosProveedorActual.find(p => parseInt(p.id) === parseInt(productoId));
    if (!producto) return;

    // 1. VALIDACIÓN: Producto dado de baja
    if (parseInt(producto.activo) === 0 || producto.activo === false || producto.activo === "0") {
        Swal.fire({
            icon: 'error',
            title: '¡Producto no disponible!',
            text: `El producto "${producto.nombre}" se encuentra dado de baja. No es posible realizar compras de productos inactivos.`,
            confirmButtonText: 'Entendido',
            confirmButtonColor: '#e11d48',
            customClass: swalClassesMaisonRose
        });
        return;
    }

    let variante = null;
    if (varianteId !== null && varianteId !== undefined) {
        const listaVar = Array.isArray(producto.variantes) ? producto.variantes : [];
        variante = listaVar.find(v => parseInt(v.id) === parseInt(varianteId));
        if (!variante) return;

        if (parseInt(variante.activo) === 0 || variante.activo === false || variante.activo === "0") {
            Swal.fire({
                icon: 'error',
                title: '¡Variante no disponible!',
                text: `La presentación "${variante.nombre_variante}" se encuentra dada de baja.`,
                confirmButtonText: 'Entendido',
                confirmButtonColor: '#e11d48',
                customClass: swalClassesMaisonRose
            });
            return;
        }
    }

    // 2. VALIDACIÓN: Proveedor único por orden de compra
    const selectProveedor = document.getElementById("compra_proveedor_id");
    const idProveedorSeleccionado = parseInt(selectProveedor ? selectProveedor.value : 0);
    const nombreProveedorSeleccionado = selectProveedor ? selectProveedor.options[selectProveedor.selectedIndex].text : "Proveedor actual";

    if (carritoCompra.length > 0 && proveedorActualId !== null) {
        if (proveedorActualId !== idProveedorSeleccionado) {
            Swal.fire({
                icon: 'error',
                title: 'Proveedor no coincidente',
                html: `Esta orden ya contiene productos del proveedor <b class="text-rose-700">"${proveedorActualNombre}"</b>.<br><br>Una orden de compra solo puede procesar productos de un único proveedor a la vez.`,
                confirmButtonText: 'Entendido',
                confirmButtonColor: '#e11d48',
                customClass: swalClassesMaisonRose
            });
            return;
        }
    } else {
        // Asignación inicial del proveedor activo para el pedido
        proveedorActualId = idProveedorSeleccionado;
        proveedorActualNombre = nombreProveedorSeleccionado;
    }

    agregarAlCarrito(producto, variante);
}

/**
 * 1. Agregar o incrementar producto o variante en el carrito
 */
function agregarAlCarrito(producto, variante = null) {
    const idProducto = parseInt(producto.id);
    const idVariante = variante ? parseInt(variante.id) : null;
    const cartKey = idVariante ? `var_${idVariante}` : `prod_${idProducto}`;

    const itemExistente = carritoCompra.find(item => item.cart_key === cartKey);

    if (itemExistente) {
        itemExistente.cantidad += 1;
    } else {
        const costoBaseC = variante
            ? (parseFloat(variante.ultimo_costo || 0) || 0.00)
            : (parseFloat(producto.ultimo_costo || 0) || 0.00);
        const factor = obtenerFactorMonedaCompra();
        const costoEnMonedaActual = factor > 0 ? +(costoBaseC / factor).toFixed(2) : costoBaseC;
        const precioVentaC = variante
            ? (parseFloat(variante.precio_venta || 0) || parseFloat(producto.precio_venta || 0))
            : (parseFloat(producto.precio_venta || 0) || 0);

        const imgPath = (variante && variante.imagen_url) ? variante.imagen_url : producto.imagen_url;
        const etiquetaVariante = variante
            ? `${variante.nombre_variante}${variante.medida ? ' (' + variante.medida + ')' : ''}`
            : null;

        carritoCompra.push({
            cart_key: cartKey,
            id: idProducto,
            variante_id: idVariante,
            variante_nombre: etiquetaVariante,
            nombre: variante ? variante.nombre_variante : producto.nombre,
            sku: (variante && variante.sku_variante) ? variante.sku_variante : (producto.sku || 'S/N'),
            precio_costo: costoEnMonedaActual,
            precio_anterior: costoBaseC,
            precio_venta: precioVentaC,
            cantidad: 1,
            stock_actual: variante ? parseInt(variante.stock_actual || 0) : parseInt(producto.stock_actual || 0),
            stock_maximo: variante ? parseInt(variante.stock_maximo || 0) : parseInt(producto.stock_maximo || 0),
            stock_minimo: variante ? parseInt(variante.stock_minimo || 0) : parseInt(producto.stock_minimo || 0),
            imagen_url: imgPath ? `${window.APP_BASE || ''}/${imgPath}` : null
        });
    }

    renderizarCarrito();
}

/**
 * 2. Modificar cantidad (+ / - / input)
 */
function cambiarCantidad(cartKey, cambio) {
    const item = carritoCompra.find(item => item.cart_key === String(cartKey));
    if (!item) return;

    if (item.cantidad + cambio <= 0) {
        confirmarEliminarDelCarrito(cartKey);
    } else {
        item.cantidad += cambio;
        renderizarCarrito();
    }
}

function actualizarCantidadManual(cartKey, nuevaCantidad) {
    const item = carritoCompra.find(item => item.cart_key === String(cartKey));
    if (!item) return;

    const cant = parseInt(nuevaCantidad);
    if (isNaN(cant) || cant <= 0) {
        confirmarEliminarDelCarrito(cartKey);
    } else {
        item.cantidad = cant;
        renderizarCarrito();
    }
}

/**
 * 3. Actualizar costo unitario manualmente
 */
function actualizarCostoManual(cartKey, nuevoCosto) {
    const item = carritoCompra.find(item => item.cart_key === String(cartKey));
    if (!item) return;

    const costo = parseFloat(nuevoCosto);
    item.precio_costo = isNaN(costo) || costo < 0 ? 0 : costo;
    renderizarCarrito();
}

/**
 * 4. Confirmación con SweetAlert2 antes de eliminar del carrito
 */
function confirmarEliminarDelCarrito(cartKey) {
    const item = carritoCompra.find(i => i.cart_key === String(cartKey));
    const nombreProducto = item ? item.nombre : "este producto";

    Swal.fire({
        title: '¿Quitar del pedido?',
        text: `¿Estás seguro de que deseas eliminar "${nombreProducto}" de la lista de compra?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#181114',
        confirmButtonText: 'Sí, quitar',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        customClass: swalClassesMaisonRose
    }).then((result) => {
        if (result.isConfirmed) {
            eliminarDelCarrito(cartKey);

            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 1500,
                timerProgressBar: true,
                customClass: {
                    popup: 'rounded-2xl border border-rose-200 bg-white/95 backdrop-blur-md shadow-lg'
                }
            });
            Toast.fire({
                icon: 'info',
                title: 'Producto eliminado del pedido'
            });
        }
    });
}

function eliminarDelCarrito(cartKey) {
    carritoCompra = carritoCompra.filter(item => item.cart_key !== String(cartKey));

    // Si el carrito queda totalmente vacío, liberamos la restricción de proveedor
    if (carritoCompra.length === 0) {
        proveedorActualId = null;
        proveedorActualNombre = "";
    }

    renderizarCarrito();
}

/**
 * 5. Dibujar el carrito en el HTML y calcular totales
 */
function renderizarCarrito() {
    const contenedor = document.getElementById("contenedor-carrito-compra");
    const badgeCantidadItems = document.getElementById("cant-items-carrito");

    const r = obtenerResumenCostosCompra();

    if (carritoCompra.length === 0) {
        contenedor.innerHTML = `
            <div id="carrito-vacio-msg" class="flex flex-col justify-center items-center py-10 text-center text-muted">
                <span class="mb-1 text-2xl text-rose-300 material-symbols-outlined">shopping_cart</span>
                <p class="font-medium text-xs text-noir/70">El carrito de compra está vacío</p>
                <p class="mt-0.5 text-[10px] text-muted">Agrega productos desde la columna izquierda</p>
            </div>`;
        if (badgeCantidadItems) badgeCantidadItems.textContent = "0";
        recalcularTotalesCompra();
        return;
    }

    contenedor.innerHTML = "";
    let totalUnidades = 0;

    carritoCompra.forEach(item => {
        const subtotalIn = item.cantidad * item.precio_costo;
        const costoBaseC = item.precio_costo * r.factor;
        const costoRealC = costoBaseC + r.extraPorUnidadC;
        totalUnidades += item.cantidad;

        const precioAnteriorTexto = item.precio_anterior && item.precio_anterior > 0
            ? `C$ ${item.precio_anterior.toFixed(2)}`
            : `Sin compra previa`;

        const badgeTipo = item.variante_id
            ? `<span class="inline-block text-[9px] bg-rose-100 text-rose-800 px-1.5 py-0.5 rounded font-bold uppercase">Variante: ${item.variante_nombre}</span>`
            : `<span class="inline-block text-[9px] bg-zinc-100 text-zinc-600 px-1.5 py-0.5 rounded font-semibold uppercase">Principal</span>`;

        const sMax = parseInt(item.stock_maximo) || 0;
        const sAct = parseInt(item.stock_actual) || 0;
        const superaMax = sMax > 0 && ((item.cantidad > sMax) || ((sAct + item.cantidad) > sMax));
        const badgeExceso = superaMax
            ? `<span class="inline-flex items-center gap-1 text-[9px] bg-amber-100 text-amber-900 border border-amber-300 px-1.5 py-0.5 rounded font-bold" title="Superará el stock máximo (${sMax}). Proyección: ${sAct + item.cantidad}"><span class="material-symbols-outlined text-[12px] text-amber-700">warning</span> Supera Máx (${sMax})</span>`
            : '';

        const pVenta = parseFloat(item.precio_venta) || 0;
        const gan = pVenta - costoRealC;
        const lineaCostoRealHtml = pVenta > 0
            ? `Costo real: <b class="text-noir">C$ ${costoRealC.toFixed(2)}</b> · Venta: C$ ${pVenta.toFixed(2)} · <b class="${gan > 0 ? 'text-emerald-700' : 'text-red-600'}">${gan >= 0 ? '+' : ''}C$ ${gan.toFixed(2)}</b>`
            : `Costo real puesto en tienda: <b class="text-noir">C$ ${costoRealC.toFixed(2)}</b>`;

        const htmlItem = `
            <div class="bg-white shadow-2xs px-2.5 py-2 border ${superaMax ? 'border-amber-300 bg-amber-50/20' : 'border-rose-200/80'} rounded-xl animate-fade-in">
            
                <!-- FILA PRINCIPAL COMPACTA: FOTO + NOMBRE + COSTO + CANTIDAD + SUBTOTAL + QUITAR -->
                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                    <div class="w-9 h-9 bg-rose-50/70 border border-rose-100 rounded-lg flex justify-center items-center overflow-hidden shrink-0">
                        ${item.imagen_url
                            ? `<img src="${item.imagen_url}" class="w-full h-full object-cover" alt="${item.nombre}" onerror="this.style.display='none'">`
                            : `<span class="material-symbols-outlined text-rose-400 text-[16px]">inventory_2</span>`
                        }
                    </div>

                    <div class="flex-1 min-w-[120px]">
                        <h4 class="font-bold text-noir text-xs truncate leading-tight" title="${item.nombre}">${item.nombre}</h4>
                        <div class="flex items-center gap-1 mt-0.5 flex-wrap">
                            <span class="text-[9px] text-zinc-400 font-mono">${item.sku}</span>
                            ${badgeTipo}
                            ${badgeExceso}
                        </div>
                    </div>

                    <!-- COSTO UNITARIO -->
                    <div class="w-24 shrink-0">
                        <label class="block text-[9px] font-bold text-zinc-500 leading-none mb-0.5">Costo (C$)</label>
                        <input type="number" step="0.01" min="0"
                            value="${item.precio_costo > 0 ? item.precio_costo.toFixed(2) : ''}"
                            placeholder="0.00"
                            onfocus="this.select()"
                            title="Costo anterior: ${precioAnteriorTexto}"
                            onchange="actualizarCostoManual('${item.cart_key}', this.value)"
                            class="bg-rose-50/40 px-2 border border-rose-200 focus:border-rose-500 rounded-lg w-full h-7 font-bold text-noir placeholder:text-zinc-400 placeholder:font-normal text-xs outline-none">
                    </div>

                    <!-- CANTIDAD -->
                    <div class="shrink-0">
                        <label class="block text-[9px] font-bold text-zinc-500 leading-none mb-0.5 text-center">Cant.</label>
                        <div class="flex items-center gap-0.5">
                            <button type="button" onclick="cambiarCantidad('${item.cart_key}', -1)" class="flex justify-center items-center hover:bg-rose-50 border border-rose-200 rounded-md w-6 h-7 font-bold text-noir text-xs transition active:scale-95 cursor-pointer">-</button>
                            <input type="number" min="1" value="${item.cantidad}"
                                onchange="actualizarCantidadManual('${item.cart_key}', this.value)"
                                class="bg-rose-50/40 border border-rose-200 rounded-md w-9 h-7 font-bold text-center text-noir text-xs outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <button type="button" onclick="cambiarCantidad('${item.cart_key}', 1)" class="flex justify-center items-center bg-rose-600 hover:bg-rose-700 rounded-md w-6 h-7 font-bold text-white text-xs transition active:scale-95 cursor-pointer">+</button>
                        </div>
                    </div>

                    <!-- SUBTOTAL + QUITAR -->
                    <div class="flex items-center gap-1.5 ml-auto shrink-0">
                        <div class="text-right min-w-[70px]">
                            <span class="block text-[9px] text-zinc-400 font-bold uppercase leading-none">Subtotal</span>
                            <p class="font-black text-rose-700 text-xs mt-0.5">C$ ${subtotalIn.toFixed(2)}</p>
                        </div>
                        <button type="button" onclick="confirmarEliminarDelCarrito('${item.cart_key}')" title="Quitar del pedido"
                            class="w-7 h-7 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200/80 text-red-600 flex items-center justify-center transition-all active:scale-95 cursor-pointer shrink-0">
                            <span class="material-symbols-outlined text-[15px]">delete</span>
                        </button>
                    </div>
                </div>

                <!-- LÍNEA FINA DE COSTO REAL + MARGEN -->
                <div id="carrito-costo-real-${item.cart_key}" class="mt-1.5 px-2 py-0.5 rounded-md bg-emerald-50/60 border border-emerald-200/60 text-[10px] text-zinc-600 truncate">
                    ${lineaCostoRealHtml}
                </div>

            </div>`;

        contenedor.innerHTML += htmlItem;
    });

    if (badgeCantidadItems) badgeCantidadItems.textContent = totalUnidades;
    recalcularTotalesCompra();
}

////////////////////////////////////////////////////////////////////////////
//////////////////// REGISTRAR ORDEN DE COMPRA ////////////////////////////
////////////////////////////////////////////////////////////////////////////

document.addEventListener("DOMContentLoaded", function () {
    const formulario = document.getElementById("form-nueva-compra");

    if (!formulario) {
        console.warn("No se encontró el formulario form-nueva-compra");
        return;
    }

    formulario.addEventListener("submit", async function (e) {
        e.preventDefault();

        // 1. VALIDAR CARRITO
        if (carritoCompra.length === 0) {
            Swal.fire({
                icon: "warning",
                title: "Carrito vacío",
                text: "Agrega al menos un producto antes de registrar la compra.",
                confirmButtonColor: '#e11d48',
                confirmButtonText: "Entendido",
                customClass: swalClassesMaisonRose
            });
            return;
        }

        // 2. VALIDAR PROVEEDOR
        const proveedorSelect = document.getElementById("compra_proveedor_id");
        const proveedor_id = proveedorSelect ? parseInt(proveedorSelect.value) : 0;
        const nombreProveedor = proveedorSelect ? proveedorSelect.options[proveedorSelect.selectedIndex].text : "Proveedor";

        if (!proveedor_id || proveedor_id <= 0) {
            Swal.fire({
                icon: "warning",
                title: "Proveedor requerido",
                text: "Selecciona un proveedor antes de registrar la compra.",
                confirmButtonColor: '#e11d48',
                confirmButtonText: "Entendido",
                customClass: swalClassesMaisonRose
            });
            return;
        }

        // 3. OBTENER NÚMERO DE ORDEN
        const badge = document.getElementById("badge_codigo_texto");
        let numero_orden = "";
        if (badge) {
            numero_orden = badge.textContent.replace("#", "").trim();
        }

        if (!numero_orden || numero_orden === "Cargando..." || numero_orden === "Error") {
            Swal.fire({
                icon: "error",
                title: "Número de orden inválido",
                text: "No se pudo obtener el número de orden de compra.",
                confirmButtonColor: '#dc2626',
                confirmButtonText: "Entendido",
                customClass: swalClassesMaisonRose
            });
            return;
        }

        const inputFactura = document.getElementById("compra_numero_factura");
        const numero_factura_proveedor = inputFactura ? inputFactura.value.trim() : "";
        const notasCompra = document.getElementById("compra_notas")?.value.trim() || "";

        const esInterno = esProveedorInternoSeleccionado();
        const chkIngreso = document.getElementById("compra_ingreso_inmediato");
        const ingresoInmediato = esInterno ? true : Boolean(chkIngreso ? chkIngreso.checked : true);

        const resCostos = obtenerResumenCostosCompra();
        const totalActual = resCostos.totalC;

        const bloqueDesgloseHtml = `
            <p><b>Productos (${resCostos.totalUnidades} uds):</b> C$ ${resCostos.subtotalC.toFixed(2)}</p>
            ${resCostos.envioC > 0 ? `<p><b>Envío:</b> C$ ${resCostos.envioC.toFixed(2)}</p>` : ''}
            ${resCostos.retiroC > 0 ? `<p><b>Retiro${resCostos.pesoLb > 0 ? ` (${resCostos.pesoLb} lb)` : ''}:</b> C$ ${resCostos.retiroC.toFixed(2)}</p>` : ''}
            ${resCostos.gastosExtraC > 0 ? `<p class="text-[11px] text-amber-800"><b>Extra prorrateado por frasco:</b> +C$ ${resCostos.extraPorUnidadC.toFixed(2)}</p>` : ''}
            <p class="text-rose-700 font-black text-base pt-2 border-t border-rose-200/60 mt-2">
                Total Real: C$ ${totalActual.toFixed(2)}
            </p>
        `;
        const notaEstadoHtml = ingresoInmediato
            ? `<p class="text-xs text-emerald-700 font-semibold mt-3">⚡ El stock se sumará <b>automáticamente</b> al inventario y se actualizará el costo real por perfume.</p>`
            : `<p class="text-xs text-muted mt-3">La orden se guardará como <b class="text-amber-700">PENDIENTE</b> (el stock ingresará al confirmarla).</p>`;

        // 4. VERIFICAR SI HAY PRODUCTOS CUYA COMPRA SUPERE EL STOCK MÁXIMO
        const itemsExcedidos = carritoCompra.filter(item => {
            const sMax = parseInt(item.stock_maximo) || 0;
            const sAct = parseInt(item.stock_actual) || 0;
            return sMax > 0 && ((item.cantidad > sMax) || ((sAct + item.cantidad) > sMax));
        });

        if (itemsExcedidos.length > 0) {
            let listaHTML = itemsExcedidos.map(it => {
                const sMax = parseInt(it.stock_maximo) || 0;
                const sAct = parseInt(it.stock_actual) || 0;
                const sProy = sAct + it.cantidad;
                const exceso = sProy - sMax;
                return `
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-amber-50/90 border border-amber-200/90 text-left text-xs mb-2">
                        <div class="min-w-0 pr-2">
                            <p class="font-bold text-amber-950 truncate">${it.nombre} ${it.variante_nombre ? '<span class="text-[10px] text-rose-700 font-semibold">(' + it.variante_nombre + ')</span>' : ''}</p>
                            <p class="text-[10px] text-amber-800">Stock actual: <b>${sAct}</b> · Pide en orden: <b class="text-rose-700">${it.cantidad} uds</b></p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-block px-2 py-0.5 rounded-md bg-amber-200/90 text-amber-950 font-black text-[10px]">Máx: ${sMax}</span>
                            <p class="text-[10px] font-extrabold text-rose-700">Proyección: ${sProy} <span class="text-red-600 font-bold">(+${exceso})</span></p>
                        </div>
                    </div>
                `;
            }).join("");

            const avisoExceso = await Swal.fire({
                title: 'Aviso: Stock Máximo Excedido',
                html: `
                    <div class="text-left space-y-3">
                        <p class="text-xs text-zinc-600">La compra generará un inventario que <b>supera el stock máximo configurado</b>:</p>
                        <div class="max-h-52 overflow-y-auto pr-1">${listaHTML}</div>
                        <div class="p-2.5 bg-rose-50/70 rounded-xl border border-rose-200/80 text-xs space-y-1">
                            <p><b>N° Orden:</b> <span class="font-mono text-rose-700 font-bold">#${numero_orden}</span></p>
                            ${bloqueDesgloseHtml}
                        </div>
                        ${notaEstadoHtml}
                        <p class="text-xs font-bold text-noir text-center pt-1">¿Deseas autorizar y registrar esta compra?</p>
                    </div>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#181114',
                confirmButtonText: ingresoInmediato ? 'Sí, registrar e ingresar stock' : 'Sí, guardar pendiente',
                cancelButtonText: 'Revisar pedido',
                reverseButtons: true,
                customClass: swalClassesMaisonRose
            });

            if (!avisoExceso.isConfirmed) return;
        } else {
            const confirmacion = await Swal.fire({
                title: ingresoInmediato ? '¿Registrar e Ingresar Stock?' : '¿Guardar Pedido Pendiente?',
                html: `
                    <div class="text-left text-xs space-y-1.5 bg-rose-50/70 p-4 rounded-2xl border border-rose-200/80 text-noir">
                        <p><b>N° Orden:</b> <span class="font-mono text-rose-700 font-bold">#${numero_orden}</span></p>
                        <p><b>Proveedor:</b> ${nombreProveedor}</p>
                        ${bloqueDesgloseHtml}
                    </div>
                    ${notaEstadoHtml}
                `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#181114',
                confirmButtonText: ingresoInmediato ? 'Sí, ingresar stock' : 'Sí, guardar pendiente',
                cancelButtonText: 'Revisar pedido',
                reverseButtons: true,
                customClass: swalClassesMaisonRose
            });

            if (!confirmacion.isConfirmed) return;
        }

        // 5. ENVIAR DATOS
        const datos = new FormData();
        datos.append("accion", "guardar_compra");
        datos.append("numero_orden", numero_orden);
        datos.append("numero_factura_proveedor", numero_factura_proveedor);
        datos.append("proveedor_id", proveedor_id);
        datos.append("moneda", resCostos.moneda);
        datos.append("tasa_cambio", resCostos.tasa);
        datos.append("costo_envio", resCostos.envioIn);
        datos.append("peso_libras", resCostos.pesoLb);
        datos.append("costo_retiro", resCostos.retiroIn);
        datos.append("ingreso_inmediato", ingresoInmediato ? "1" : "0");
        datos.append("notas", notasCompra);
        datos.append("carrito", JSON.stringify(carritoCompra));

        const botonGuardar = document.getElementById("btn-registrar-compra");
        if (botonGuardar) {
            botonGuardar.disabled = true;
            botonGuardar.textContent = "Procesando...";
        }

        try {
            const respuesta = await fetch(`${window.APP_BASE || ''}/controllers/crud_compras.php`, {
                method: "POST",
                body: datos
            });

            if (!respuesta.ok) throw new Error(`Error HTTP: ${respuesta.status}`);

            const data = await respuesta.json();

            if (data.status === "success") {
                await Swal.fire({
                    icon: "success",
                    title: data.ingreso_directo ? "¡Stock ingresado!" : "¡Pedido registrado!",
                    text: data.message || `Orden #${data.numero_orden} registrada correctamente.`,
                    confirmButtonColor: '#e11d48',
                    confirmButtonText: "Aceptar",
                    customClass: swalClassesMaisonRose
                });

                window.location.reload();

            } else {
                Swal.fire({
                    icon: "error",
                    title: "No se pudo registrar",
                    text: data.message || "Ocurrió un error al guardar la compra.",
                    confirmButtonColor: '#dc2626',
                    confirmButtonText: "Entendido",
                    customClass: swalClassesMaisonRose
                });
            }

        } catch (error) {
            console.error("Error al registrar compra:", error);
            Swal.fire({
                icon: "error",
                title: "Error",
                text: "No fue posible comunicarse con el servidor.",
                confirmButtonColor: '#dc2626',
                confirmButtonText: "Entendido",
                customClass: swalClassesMaisonRose
            });
        } finally {
            if (botonGuardar) {
                botonGuardar.disabled = false;
                actualizarBotonRegistrarCompra();
            }
        }
    });
});

// ============================================================================
// MENÚ DE 3 PUNTOS Y ACCIONES DE ORDEN
// ============================================================================

function toggleMenuCard(event, compraId) {
    event.stopPropagation();
    const menuActual = document.getElementById(`menu-card-${compraId}`);

    document.querySelectorAll('.menu-card-flotante').forEach(menu => {
        if (menu !== menuActual) menu.classList.add('hidden');
    });

    if (menuActual) {
        menuActual.classList.toggle('hidden');
    }
}

document.addEventListener('click', function () {
    document.querySelectorAll('.menu-card-flotante').forEach(menu => {
        menu.classList.add('hidden');
    });
});

// Enrutador de acciones
function cambiarEstadoCompra(compraId, accion, numeroOrden) {
    if (accion === 'RECIBIDO') {
        abrirModalFinalizar(compraId, numeroOrden);
    } else if (accion === 'CANCELADO') {
        abrirModalCancelar(compraId, numeroOrden);
    }
}

// ============================================================================
// MODAL FINALIZAR / RECIBIR COMPRA (CANTIDAD ESTÁTICA / NO EDITABLE)
// ============================================================================

let productosOrdenActual = [];

async function abrirModalFinalizar(compraId, numeroOrden) {
    const modal = document.getElementById("modal-finalizar-compra");
    const badgeTexto = document.getElementById("finalizar_codigo_texto");
    const idInput = document.getElementById("finalizar_compra_id");
    const contenedor = document.getElementById("lista-productos-recepcion");
    const inputFactura = document.getElementById("finalizar_numero_factura");
    const inputNotas = document.getElementById("finalizar_notas");

    idInput.value = compraId;
    if (badgeTexto) badgeTexto.textContent = `#${numeroOrden}`;
    inputFactura.value = "";
    inputNotas.value = "";
    productosOrdenActual = [];
    contenedor.innerHTML = `<div class="p-6 text-center text-xs text-muted flex items-center justify-center gap-2"><span class="material-symbols-outlined animate-spin text-sm text-rose-500">progress_activity</span> Cargando productos...</div>`;

    modal.classList.remove("hidden");
    modal.classList.add("flex");

    try {
        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_compras.php?accion=obtener_detalle_compra&compra_id=${compraId}`);
        const data = await res.json();

        if (data.status === "success") {
            productosOrdenActual = data.items;

            const provId = parseInt(data.compra.proveedor_id || 0);
            const provNombre = (data.compra.nombre_proveedor || "").toLowerCase();
            const esInterno = (provId === 1 || (provNombre.includes("garag") && provNombre.includes("interno")));

            const formFinalizar = document.getElementById("form-confirmar-recepcion");
            if (formFinalizar) {
                formFinalizar.dataset.esInterno = esInterno ? "1" : "0";
            }

            const labelFactura = document.getElementById("label-finalizar-factura");
            if (labelFactura) {
                if (esInterno) {
                    labelFactura.innerHTML = `N° de Factura / Voucher <span class="text-zinc-400 font-normal normal-case text-[10px]">(Opcional - Surtido Interno)</span>`;
                    if (inputFactura) inputFactura.placeholder = "Opcional (Ej: INT-001 o dejar en blanco)";
                } else {
                    labelFactura.innerHTML = `N° de Factura del Proveedor <span class="text-red-600">*</span>`;
                    if (inputFactura) inputFactura.placeholder = "Ej: FAC-PROV-9082";
                }
            }

            if (data.compra.numero_factura_proveedor) {
                inputFactura.value = data.compra.numero_factura_proveedor;
            }

            contenedor.innerHTML = "";
            data.items.forEach(it => {
                const img = it.imagen_url ? `${window.APP_BASE || ''}/${it.imagen_url}` : null;

                contenedor.innerHTML += `
                    <div class="flex items-center justify-between p-2.5 bg-white rounded-xl border border-rose-200/80 gap-3 shadow-2xs">
                        <div class="flex items-center gap-2.5 flex-1 min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-rose-50/70 border border-rose-100 flex justify-center items-center overflow-hidden shrink-0">
                                ${img ? `<img src="${img}" class="w-full h-full object-cover" alt="${it.nombre}">` : `<span class="material-symbols-outlined text-rose-400 text-[18px]">inventory_2</span>`}
                            </div>
                            <div class="min-w-0">
                                <h4 class="font-bold text-xs text-noir truncate">${it.nombre}</h4>
                                <p class="text-[10px] text-muted">SKU: ${it.sku || 'S/N'} · Costo: C$ ${parseFloat(it.precio_costo).toFixed(2)}</p>
                            </div>
                        </div>

                        <!-- Cantidad Fija Estática -->
                        <div class="flex items-center gap-1.5 shrink-0 bg-rose-50 px-3 py-1.5 rounded-lg border border-rose-200/80 select-none">
                            <span class="text-[10px] text-muted font-medium">A ingresar:</span>
                            <span class="text-xs font-black text-rose-700 font-mono">${it.cantidad} uds</span>
                        </div>
                    </div>
                `;
            });
        } else {
            contenedor.innerHTML = `<div class="p-4 text-center text-xs text-red-600 font-semibold">Error al cargar productos de la orden.</div>`;
        }
    } catch (e) {
        contenedor.innerHTML = `<div class="p-4 text-center text-xs text-red-600 font-semibold">Error de comunicación con el servidor.</div>`;
    }
}

function cerrarModalFinalizar() {
    const modal = document.getElementById("modal-finalizar-compra");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

// Envío y Confirmación de Recepción
document.addEventListener("DOMContentLoaded", function () {
    const formFinalizar = document.getElementById("form-confirmar-recepcion");

    if (formFinalizar) {
        formFinalizar.addEventListener("submit", async function (e) {
            e.preventDefault();

            const compraId = document.getElementById("finalizar_compra_id").value;
            const numFactura = document.getElementById("finalizar_numero_factura").value.trim();
            const notas = document.getElementById("finalizar_notas").value.trim();

            const esInterno = formFinalizar.dataset.esInterno === "1";

            // 1. Factura obligatoria solo si no es surtidor interno (NO CIERRA EL MODAL)
            if (!esInterno && !numFactura) {
                Swal.fire({
                    icon: 'warning',
                    title: 'N° de Factura Requerido',
                    text: 'Debes ingresar el número de factura física del proveedor para poder finalizar la compra.',
                    confirmButtonColor: '#e11d48',
                    confirmButtonText: 'Entendido',
                    customClass: swalClassesMaisonRose
                });
                return;
            }

            // 2. Mapear los productos cargados con sus cantidades exactas (incluyendo variante_id si aplica)
            const itemsRecibidos = productosOrdenActual.map(it => ({
                detalle_id: parseInt(it.id),
                producto_id: parseInt(it.producto_id),
                variante_id: it.variante_id ? parseInt(it.variante_id) : null,
                cantidad_recibida: parseInt(it.cantidad),
                precio_costo: parseFloat(it.precio_costo)
            }));

            const btn = document.getElementById("btn-submit-finalizar");
            btn.disabled = true;
            btn.textContent = "Ingresando stock...";

            try {
                const datos = new FormData();
                datos.append("accion", "cambiar_estado_orden");
                datos.append("compra_id", compraId);
                datos.append("nuevo_estado", "RECIBIDO");
                datos.append("numero_factura_proveedor", numFactura);
                datos.append("motivo_nota", notas);
                datos.append("items_recibidos", JSON.stringify(itemsRecibidos));

                const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_compras.php`, {
                    method: "POST",
                    body: datos
                });

                const data = await res.json();

                if (data.status === "success") {
                    cerrarModalFinalizar();
                    await Swal.fire({
                        icon: 'success',
                        title: '¡Compra Finalizada con Éxito!',
                        text: data.message,
                        confirmButtonColor: '#e11d48',
                        confirmButtonText: 'Aceptar',
                        customClass: swalClassesMaisonRose
                    });
                    window.location.reload();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo finalizar',
                        text: data.message || 'Error en el servidor.',
                        confirmButtonColor: '#dc2626',
                        customClass: swalClassesMaisonRose
                    });
                }
            } catch (err) {
                console.error("Error al finalizar:", err);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No fue posible comunicarse con el servidor.',
                    confirmButtonColor: '#dc2626',
                    customClass: swalClassesMaisonRose
                });
            } finally {
                btn.disabled = false;
                btn.textContent = "Confirmar e Ingresar Stock";
            }
        });
    }
});

// ============================================================================
// MODAL CANCELAR COMPRA
// ============================================================================

function abrirModalCancelar(compraId, numeroOrden) {
    const modal = document.getElementById("modal-cancelar-compra");
    const idInput = document.getElementById("cancelar_compra_id");
    const badgeTexto = document.getElementById("cancelar_codigo_texto");
    const txtMotivo = document.getElementById("cancelar_motivo_nota");

    idInput.value = compraId;
    if (badgeTexto) badgeTexto.textContent = `#${numeroOrden}`;
    txtMotivo.value = "";

    modal.classList.remove("hidden");
    modal.classList.add("flex");
}

function cerrarModalCancelar() {
    const modal = document.getElementById("modal-cancelar-compra");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

document.addEventListener("DOMContentLoaded", function () {
    const formCancelar = document.getElementById("form-confirmar-cancelacion");

    if (formCancelar) {
        formCancelar.addEventListener("submit", async function (e) {
            e.preventDefault();

            const compraId = document.getElementById("cancelar_compra_id").value;
            const motivo = document.getElementById("cancelar_motivo_nota").value.trim();

            if (!motivo) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Motivo Requerido',
                    text: 'Debes ingresar el motivo de cancelación para registrarlo en la auditoría.',
                    confirmButtonColor: '#dc2626',
                    confirmButtonText: 'Entendido',
                    customClass: swalClassesMaisonRose
                });
                return;
            }

            const btn = document.getElementById("btn-submit-cancelar");
            btn.disabled = true;
            btn.textContent = "Cancelando...";

            try {
                const datos = new FormData();
                datos.append("accion", "cambiar_estado_orden");
                datos.append("compra_id", compraId);
                datos.append("nuevo_estado", "CANCELADO");
                datos.append("motivo_nota", motivo);

                const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_compras.php`, {
                    method: "POST",
                    body: datos
                });

                const data = await res.json();

                if (data.status === "success") {
                    cerrarModalCancelar();
                    await Swal.fire({
                        icon: 'success',
                        title: '¡Orden Cancelada!',
                        text: data.message,
                        confirmButtonColor: '#e11d48',
                        confirmButtonText: 'Aceptar',
                        customClass: swalClassesMaisonRose
                    });
                    window.location.reload();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo cancelar',
                        text: data.message || 'Error en el servidor.',
                        confirmButtonColor: '#dc2626',
                        customClass: swalClassesMaisonRose
                    });
                }
            } catch (err) {
                console.error("Error al cancelar:", err);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No fue posible comunicarse con el servidor.',
                    confirmButtonColor: '#dc2626',
                    customClass: swalClassesMaisonRose
                });
            } finally {
                btn.disabled = false;
                btn.textContent = "Sí, Cancelar Orden";
            }
        });
    }
});






// ============================================================================
// ANULAR COMPRA RECIBIDA Y REVERTIR STOCK DEL INVENTARIO
// ============================================================================
async function anularCompraRecibida(compraId, numeroOrden, totalUnidades = 0) {
    const udsTxt = totalUnidades > 0
        ? `<strong>${totalUnidades} unidad(es)</strong> ingresadas`
        : `las unidades ingresadas`;

    const { value: motivo, isConfirmed } = await Swal.fire({
        title: `¿Anular compra #${numeroOrden}?`,
        html: `
            <div class="text-left space-y-3 text-xs">
                <div class="p-3 rounded-xl bg-red-50 border border-red-200/80 text-red-800 leading-relaxed">
                    <p class="font-bold flex items-center gap-1.5 mb-1">
                        <span class="material-symbols-outlined text-[16px]">warning</span>
                        Se revertirá el stock del inventario
                    </p>
                    <p>Al anular esta compra se descontarán automáticamente ${udsTxt} del stock actual de cada perfume/variante y quedará registrado en el Kardex y Auditoría.</p>
                </div>
                <div>
                    <label for="swal-motivo-anulacion" class="block text-[11px] font-bold uppercase tracking-wider text-zinc-600 mb-1">
                        Motivo de la anulación <span class="text-red-600">*</span>
                    </label>
                    <textarea id="swal-motivo-anulacion" rows="3"
                        class="w-full p-2.5 rounded-xl border border-rose-200 bg-white text-xs text-noir focus:outline-none focus:ring-2 focus:ring-red-400"
                        placeholder="Ej: Compra registrada por error / cantidad incorrecta / compra duplicada..."></textarea>
                </div>
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#181114',
        confirmButtonText: 'Sí, anular y descontar stock',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        customClass: swalClassesMaisonRose,
        focusConfirm: false,
        preConfirm: () => {
            const el = document.getElementById('swal-motivo-anulacion');
            const val = el ? el.value.trim() : '';
            if (!val) {
                Swal.showValidationMessage('Debes escribir el motivo de la anulación.');
                return false;
            }
            return val;
        }
    });

    if (!isConfirmed || !motivo) return;

    Swal.fire({
        title: 'Anulando compra...',
        text: 'Verificando stock actual y revirtiendo inventario...',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => Swal.showLoading(),
        customClass: swalClassesMaisonRose
    });

    try {
        const datos = new FormData();
        datos.append('accion', 'anular_compra_recibida');
        datos.append('compra_id', compraId);
        datos.append('motivo_nota', motivo);

        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_compras.php`, {
            method: 'POST',
            body: datos
        });

        const data = await res.json();

        if (data.status === 'success') {
            await Swal.fire({
                icon: 'success',
                title: '¡Compra Anulada!',
                text: data.message,
                confirmButtonColor: '#e11d48',
                confirmButtonText: 'Aceptar',
                customClass: swalClassesMaisonRose
            });
            window.location.reload();
        } else {
            Swal.fire({
                icon: 'error',
                title: 'No se pudo anular',
                text: data.message || 'No fue posible revertir el stock de esta compra.',
                confirmButtonColor: '#dc2626',
                confirmButtonText: 'Entendido',
                customClass: swalClassesMaisonRose
            });
        }
    } catch (err) {
        console.error('Error al anular compra:', err);
        Swal.fire({
            icon: 'error',
            title: 'Error de conexión',
            text: 'No fue posible comunicarse con el servidor.',
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'Entendido',
            customClass: swalClassesMaisonRose
        });
    }
}

// ============================================================================
// BUSCADOR EN TIEMPO REAL (N° ORDEN, FACTURA, PROVEEDOR O PERFUME)
// ============================================================================
document.addEventListener("DOMContentLoaded", function () {
    const inputBuscador = document.getElementById("buscar-compras");
    const filasCompras = document.querySelectorAll(".fila-compra-item, .tarjeta-compra-item");
    const msgSinResultados = document.getElementById("mensaje-sin-resultados-busqueda");

    if (inputBuscador) {
        inputBuscador.addEventListener("input", function () {
            const criterio = this.value.toLowerCase().trim();
            let filasVisibles = 0;

            filasCompras.forEach(fila => {
                const orden = fila.dataset.orden || "";
                const factura = fila.dataset.factura || "";
                const proveedor = fila.dataset.proveedor || "";
                const productos = fila.dataset.productos || "";

                const coincide = orden.includes(criterio) ||
                                 factura.includes(criterio) ||
                                 proveedor.includes(criterio) ||
                                 productos.includes(criterio);

                if (coincide) {
                    fila.classList.remove("hidden");
                    filasVisibles++;
                } else {
                    fila.classList.add("hidden");
                }
            });

            if (msgSinResultados) {
                if (filasVisibles === 0 && filasCompras.length > 0) {
                    msgSinResultados.classList.remove("hidden");
                } else {
                    msgSinResultados.classList.add("hidden");
                }
            }
        });
    }
});


// ============================================================================
// DROPDOWNS DE FILTRO (FECHAS Y ESTADOS)
// ============================================================================
document.addEventListener("DOMContentLoaded", function () {
    const btnFiltros = document.getElementById("btn-filtros-compras");
    const menuFiltros = document.getElementById("menu-filtros-compras");

    const btnFecha = document.getElementById("btn-filtro-fecha-compras");
    const menuFecha = document.getElementById("menu-filtro-fecha-compras");
    const btnLimpiarFecha = document.getElementById("btn-limpiar-fecha");

    // 1. Toggle Menú Estados
    if (btnFiltros && menuFiltros) {
        btnFiltros.addEventListener("click", function (e) {
            e.stopPropagation();
            if (menuFecha) menuFecha.classList.add("hidden");
            menuFiltros.classList.toggle("hidden");
        });
    }

    // 2. Toggle Menú Fechas
    if (btnFecha && menuFecha) {
        btnFecha.addEventListener("click", function (e) {
            e.stopPropagation();
            if (menuFiltros) menuFiltros.classList.add("hidden");
            menuFecha.classList.toggle("hidden");
        });
    }

    // 3. Limpiar campos de fecha y recargar sin filtros de fecha
    if (btnLimpiarFecha) {
        btnLimpiarFecha.addEventListener("click", function () {
            const inputDesde = document.getElementById("filtro_fecha_desde");
            const inputHasta = document.getElementById("filtro_fecha_hasta");
            if (inputDesde) inputDesde.value = "";
            if (inputHasta) inputHasta.value = "";

            const urlParams = new URLSearchParams(window.location.search);
            urlParams.delete('fecha_desde');
            urlParams.delete('fecha_hasta');

            const nuevaQuery = urlParams.toString();
            window.location.href = window.location.pathname + (nuevaQuery ? '?' + nuevaQuery : '');
        });
    }

    // 4. Cerrar desplegables al hacer clic fuera
    document.addEventListener("click", function (e) {
        if (menuFiltros && !menuFiltros.contains(e.target) && !btnFiltros.contains(e.target)) {
            menuFiltros.classList.add("hidden");
        }
        if (menuFecha && !menuFecha.contains(e.target) && !btnFecha.contains(e.target)) {
            menuFecha.classList.add("hidden");
        }
    });
});


// ============================================================================
// MODAL: VER DETALLE / FACTURA COMPLETA
// ============================================================================

async function verDetalleCompra(compraId) {
    const modal = document.getElementById("modal-ver-detalle-compra");
    const txtOrden = document.getElementById("detalle_txt_orden");
    const txtProv = document.getElementById("detalle_txt_proveedor");
    const txtFac = document.getElementById("detalle_txt_factura");
    const txtFecha = document.getElementById("detalle_txt_fecha");
    const badgeEstado = document.getElementById("detalle_txt_estado_badge");
    const tabla = document.getElementById("detalle_tabla_productos");
    const txtNotas = document.getElementById("detalle_txt_notas");
    const txtTotalUnidades = document.getElementById("detalle_txt_total_unidades");
    const txtTotalGeneral = document.getElementById("detalle_txt_total_general");

    txtOrden.textContent = "#Cargando...";
    tabla.innerHTML = `<tr><td colspan="5" class="p-6 text-center text-on-surface-variant text-xs"><span class="material-symbols-outlined animate-spin text-sm">progress_activity</span> Cargando factura...</td></tr>`;

    modal.classList.remove("hidden");
    modal.classList.add("flex");

    try {
        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_compras.php?accion=obtener_detalle_compra&compra_id=${compraId}`);
        const data = await res.json();

        if (data.status === "success") {
            const c = data.compra;
            
            // Asignación de datos
            txtOrden.textContent = `#${c.numero_orden || 'S/N'}`;
            txtProv.textContent = c.nombre_proveedor || 'Sin Proveedor';
            const esProvInterno = (c.proveedor_id == 1 || (c.nombre_proveedor && c.nombre_proveedor.toLowerCase().includes('garag') && c.nombre_proveedor.toLowerCase().includes('interno')));
            txtFac.textContent = (c.numero_factura_proveedor && c.numero_factura_proveedor.trim() !== '') 
                ? c.numero_factura_proveedor 
                : (esProvInterno ? 'Surtido Interno (Sin Factura)' : 'Sin Factura');
            txtNotas.textContent = (c.notas && c.notas.trim() !== '') ? c.notas : 'Sin observaciones registradas.';

            // Determinar la fecha según el estado
            const st = (c.status || 'PENDIENTE').toUpperCase();
            let fechaMostrar = c.fecha; // Por defecto la de creación

            if (st === 'RECIBIDO' && c.fecha_entrega) {
                fechaMostrar = c.fecha_entrega;
            } else if ((st === 'CANCELADO' || st === 'ANULADO') && c.fecha_cancelacion) {
                fechaMostrar = c.fecha_cancelacion;
            }

            if (fechaMostrar) {
                const f = new Date(fechaMostrar);
                txtFecha.textContent = f.toLocaleDateString('es-ES', { 
                    day: '2-digit', 
                    month: 'short', 
                    year: 'numeric', 
                    hour: '2-digit', 
                    minute: '2-digit' 
                });
            } else {
                txtFecha.textContent = 'S/F';
            }

            // Estado Badge
            badgeEstado.textContent = st;
            if (st === 'RECIBIDO') {
                badgeEstado.className = "inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-green-100 text-green-700";
            } else if (st === 'CANCELADO' || st === 'ANULADO') {
                badgeEstado.className = "inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-red-100 text-red-700";
            } else {
                badgeEstado.className = "inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-secondary-container text-on-secondary-container";
            }

            // Renderizar filas de productos (con Costo Base y Costo Real puesto en tienda)
            tabla.innerHTML = "";
            let sumaUnidades = 0;
            let sumaSubtotalProds = 0;

            data.items.forEach(it => {
                const cant = parseInt(it.cantidad) || 0;
                const costoBase = parseFloat(it.precio_costo) || 0;
                const costoReal = parseFloat(it.costo_unitario_real || it.precio_costo) || 0;
                const sub = cant * costoBase;
                
                sumaUnidades += cant;
                sumaSubtotalProds += sub;
                const img = it.imagen_url ? `${window.APP_BASE || ''}/${it.imagen_url}` : null;

                tabla.innerHTML += `
                    <tr class="hover:bg-rose-50/40 transition">
                        <td class="py-2.5 px-3 flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-rose-50 border border-rose-100 flex justify-center items-center overflow-hidden shrink-0">
                                ${img ? `<img src="${img}" class="w-full h-full object-cover" alt="${it.nombre}">` : `<span class="material-symbols-outlined text-rose-400 text-[16px]">inventory_2</span>`}
                            </div>
                            <div class="truncate">
                                <p class="font-semibold text-noir truncate">${it.nombre}</p>
                                <span class="text-[9px] text-zinc-400">SKU: ${it.sku || 'S/N'}</span>
                            </div>
                        </td>
                        <td class="py-2.5 px-2 text-center font-bold text-noir">${cant}</td>
                        <td class="py-2.5 px-3 text-right text-zinc-600 font-medium">C$ ${costoBase.toFixed(2)}</td>
                        <td class="py-2.5 px-3 text-right text-emerald-700 font-bold">C$ ${costoReal.toFixed(2)}</td>
                        <td class="py-2.5 px-3 text-right font-bold text-rose-700">C$ ${sub.toFixed(2)}</td>
                    </tr>
                `;
            });

            const costoEnvio = parseFloat(c.costo_envio) || 0;
            const costoRetiro = parseFloat(c.costo_retiro) || 0;
            const pesoLb = parseFloat(c.peso_libras) || 0;
            const totalRealDb = parseFloat(c.total) || (sumaSubtotalProds + costoEnvio + costoRetiro);

            txtTotalUnidades.textContent = sumaUnidades;
            const elSubProds = document.getElementById("detalle_txt_subtotal_prods");
            if (elSubProds) elSubProds.textContent = `C$ ${sumaSubtotalProds.toFixed(2)}`;

            const rowEnv = document.getElementById("detalle_row_envio");
            const txtEnv = document.getElementById("detalle_txt_envio");
            if (rowEnv && txtEnv) {
                rowEnv.classList.toggle("hidden", costoEnvio <= 0);
                txtEnv.textContent = `C$ ${costoEnvio.toFixed(2)}`;
            }

            const rowRet = document.getElementById("detalle_row_retiro");
            const lblRet = document.getElementById("detalle_lbl_retiro");
            const txtRet = document.getElementById("detalle_txt_retiro");
            if (rowRet && txtRet) {
                rowRet.classList.toggle("hidden", costoRetiro <= 0 && pesoLb <= 0);
                if (lblRet) lblRet.textContent = pesoLb > 0 ? `Retiro (${pesoLb} lb):` : "Retiro por Peso:";
                txtRet.textContent = `C$ ${costoRetiro.toFixed(2)}`;
            }

            const tasaDet = parseFloat(c.tasa_cambio) || (window.TASA_CAMBIO_COMPRAS || 36.62);
            if (c.moneda === "USD" && tasaDet > 0) {
                txtTotalGeneral.innerHTML = `C$ ${totalRealDb.toFixed(2)} <span class="text-[10px] font-semibold text-zinc-500 block">($${(totalRealDb / tasaDet).toFixed(2)} USD · T.C. ${tasaDet.toFixed(2)})</span>`;
            } else {
                txtTotalGeneral.textContent = `C$ ${totalRealDb.toFixed(2)}`;
            }

        } else {
            tabla.innerHTML = `<tr><td colspan="4" class="p-4 text-center text-error text-xs">Error al cargar datos de la compra.</td></tr>`;
        }
    } catch (e) {
        console.error("Error al obtener detalle:", e);
        tabla.innerHTML = `<tr><td colspan="4" class="p-4 text-center text-error text-xs">Error de comunicación con el servidor.</td></tr>`;
    }
}

function cerrarModalDetalle() {
    const modal = document.getElementById("modal-ver-detalle-compra");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

function imprimirComprobanteCompra() {
    const contenido = document.getElementById("imprimible-comprobante-compra").innerHTML;
    const numOrden = document.getElementById("detalle_txt_orden").textContent;
    
    // Ruta a tu imagen dentro del proyecto
    const rutaLogo = `${window.APP_BASE || ''}/assets/img/garagon_logo_formal_corners.png`; 

    const ventana = window.open('', '_blank');
    ventana.document.write(`
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>Comprobante de Compra - ${numOrden}</title>
            <script src="https://cdn.tailwindcss.com"></script>
            <style>
                @page {
                    size: letter;
                    margin: 12mm;
                }
                body {
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                    color: #1a1a1a;
                    background: #fff;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
                @media print {
                    .no-print { display: none !important; }
                    body { padding: 0 !important; }
                }
            </style>
        </head>
        <body class="p-6">
            <div class="max-w-3xl mx-auto border border-gray-200 rounded-3xl p-6 sm:p-8 shadow-xs">
                
                <!-- HEADER CON LOGO DE PERFUMERÍA GARAGON -->
                <div class="flex justify-between items-center border-b border-gray-200 pb-5 mb-6">
                    <div class="flex items-center gap-4">
                        <img 
                            src="${rutaLogo}" 
                            alt="Perfumería Garagon" 
                            class="w-16 h-16 rounded-2xl object-cover shadow-sm border border-amber-900/10"
                            onerror="this.style.display='none'">
                        <div>
                            <h1 class="text-xl font-black tracking-wider text-gray-900 uppercase">Perfumería Garagon</h1>
                            <p class="text-xs font-medium text-gray-500">Fragancias Exclusivas & Perfumería Fina</p>
                            <p class="text-[11px] text-gray-400">Sistema Integrado de Gestión (SIGOP)</p>
                        </div>
                    </div>
                    
                    <div class="text-right">
                        <span class="inline-block bg-amber-50 text-amber-900 border border-amber-200/60 px-3 py-1 rounded-full text-xs font-bold tracking-wide uppercase mb-1">
                            Orden de Compra
                        </span>
                        <p class="text-base font-black text-gray-800">${numOrden}</p>
                    </div>
                </div>

                <!-- CONTENIDO DEL COMPROBANTE -->
                <div class="space-y-4">
                    ${contenido}
                </div>

                <!-- FOOTER DE IMPRESIÓN / FIRMAS -->
                <div class="mt-12 pt-6 border-t border-gray-200 grid grid-cols-2 gap-8 text-center text-xs text-gray-500">
                    <div>
                        <div class="border-b border-gray-300 w-48 mx-auto mb-2 pb-8"></div>
                        <p class="font-bold text-gray-700">Recibido Conforme</p>
                        <p class="text-[10px] text-gray-400">Firma y Sello Almacén</p>
                    </div>
                    <div>
                        <div class="border-b border-gray-300 w-48 mx-auto mb-2 pb-8"></div>
                        <p class="font-bold text-gray-700">Autorizado Por</p>
                        <p class="text-[10px] text-gray-400">Administración / Compras</p>
                    </div>
                </div>

            </div>
        </body>
        </html>
    `);
    
    ventana.document.close();
    
    // Esperar carga de imagen antes de imprimir
    setTimeout(() => {
        ventana.focus();
        ventana.print();
        ventana.close();
    }, 450);
}

/////////////////////////////////////////////////////////////
//////////////// EXPORTAR COMPRAS (SWEETALERT2) //////////////
/////////////////////////////////////////////////////////////

window.toggleOpcionesExportarCompras = function(tipo) {
    const selProveedor = document.getElementById('export_select_proveedor');
    const selEstado    = document.getElementById('export_select_estado');
    const inpDesde     = document.getElementById('export_input_desde');
    const inpHasta     = document.getElementById('export_input_hasta');

    if (selProveedor) selProveedor.disabled = (tipo !== 'proveedor');
    if (selEstado)    selEstado.disabled    = (tipo !== 'estado');
    if (inpDesde)     inpDesde.disabled     = (tipo !== 'fecha');
    if (inpHasta)     inpHasta.disabled     = (tipo !== 'fecha');
};

function exportarComprasExcel() {
    let opcionesProveedores = document.querySelector('select[name="proveedor"]')?.innerHTML || `
        <option value="">Todos los proveedores</option>
    `;

    // Limpiar el atributo selected que venga del filtro actual de la vista
    opcionesProveedores = opcionesProveedores.replace(/selected/gi, '');

    Swal.fire({
        title: 'Exportar Compras',
        html: `
            <div class="text-left space-y-4 pt-2">
                <p class="text-xs text-zinc-500 mb-3">Selecciona una modalidad para generar tu reporte de compras:</p>
                
                <!-- Opción 1: Todo -->
                <label class="flex items-center gap-3 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <input type="radio" name="tipo_exportacion_compras" value="todos" checked class="accent-rose-600 w-4 h-4" onchange="toggleOpcionesExportarCompras('todos')">
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-noir">📋 Exportar Todo</span>
                        <span class="block text-[10px] text-zinc-500">Incluye todo el historial de órdenes de compra sin filtros.</span>
                    </div>
                </label>

                <!-- Opción 2: Por Proveedor -->
                <label class="flex flex-col gap-2 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="tipo_exportacion_compras" value="proveedor" class="accent-rose-600 w-4 h-4" onchange="toggleOpcionesExportarCompras('proveedor')">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-noir">🏢 Filtrar por Proveedor</span>
                            <span class="block text-[10px] text-zinc-500">Exporta las compras realizadas a un proveedor específico.</span>
                        </div>
                    </div>
                    <select id="export_select_proveedor" disabled class="w-full bg-white border border-rose-200 text-xs rounded-xl px-3 py-2 text-noir focus:outline-none disabled:opacity-50 transition-opacity mt-1">
                        ${opcionesProveedores}
                    </select>
                </label>

                <!-- Opción 3: Por Estado -->
                <label class="flex flex-col gap-2 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="tipo_exportacion_compras" value="estado" class="accent-rose-600 w-4 h-4" onchange="toggleOpcionesExportarCompras('estado')">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-noir">🏷️ Filtrar por Estado</span>
                            <span class="block text-[10px] text-zinc-500">Exporta las órdenes según su estado actual (Pendientes, Recibidos o Cancelados).</span>
                        </div>
                    </div>
                    <select id="export_select_estado" disabled class="w-full bg-white border border-rose-200 text-xs rounded-xl px-3 py-2 text-noir focus:outline-none disabled:opacity-50 transition-opacity mt-1">
                        <option value="">Seleccione un estado...</option>
                        <option value="PENDIENTE">Pendientes</option>
                        <option value="RECIBIDO">Recibidos</option>
                        <option value="CANCELADO">Cancelados</option>
                    </select>
                </label>

                <!-- Opción 4: Por Fechas -->
                <label class="flex flex-col gap-2 p-3 rounded-2xl bg-rose-50/50 border border-rose-200/80 cursor-pointer hover:bg-rose-100/50 transition-all">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="tipo_exportacion_compras" value="fecha" class="accent-rose-600 w-4 h-4" onchange="toggleOpcionesExportarCompras('fecha')">
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-noir">📅 Filtrar por Rango de Fechas</span>
                            <span class="block text-[10px] text-zinc-500">Exporta las órdenes de compra dentro de un periodo de tiempo.</span>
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
        allowOutsideClick: false,
        allowEscapeKey: false,
        customClass: {
            popup: 'rounded-3xl border border-rose-200/80 shadow-2xl',
            title: 'font-serif text-xl font-bold text-noir',
            confirmButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-4 py-3',
            cancelButton: 'rounded-xl text-xs uppercase font-bold tracking-wider px-4 py-3'
        },
        preConfirm: () => {
            let seleccion  = document.querySelector('input[name="tipo_exportacion_compras"]:checked').value;
            let proveedor  = '';
            let estado     = '';
            let fechaDesde = '';
            let fechaHasta = '';

            if (seleccion === 'proveedor') {
                proveedor = document.getElementById('export_select_proveedor').value;
                if (!proveedor) {
                    Swal.showValidationMessage('Por favor selecciona un proveedor válido.');
                    return false;
                }
            } else if (seleccion === 'estado') {
                estado = document.getElementById('export_select_estado').value;
                if (!estado) {
                    Swal.showValidationMessage('Por favor selecciona un estado válido.');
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

            return { proveedor, estado, fechaDesde, fechaHasta };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            let filtros = result.value;

            let url = "../../controllers/crud_compras.php?accion=exportar_compras";
            url += "&proveedor_id=" + encodeURIComponent(filtros.proveedor || '');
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
                text: "El archivo se está descargando correctamente.",
                confirmButtonText: "OK",
                confirmButtonColor: '#e11d48',
                allowOutsideClick: false,
                allowEscapeKey: false,
                customClass: swalClassesMaisonRose
            }).then((res) => {
                if (res.isConfirmed) {
                    location.reload();
                }
            });
        }
    });
}