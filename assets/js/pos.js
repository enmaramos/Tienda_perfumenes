let catalogoPOS = window.catalogoProductosPOS || [];
let articulosRegaliaPOS = window.articulosRegaliaPOS || [];
let promosRegaliaPOS = window.promosRegaliaPOS || [];
const esAdminPOS = Boolean(window.esAdminPOS);
let clientesPOS = window.clientesPOS || [];
let historialMayoristaClientesPOS = window.historialMayoristaClientesPOS || {};
const MIN_UNIDADES_MAYORISTA_POS = parseInt(window.MIN_UNIDADES_MAYORISTA, 10) || 3;
const MESES_VIGENCIA_MAYORISTA_POS = parseInt(window.MESES_VIGENCIA_MAYORISTA, 10) || 2;
let clienteSeleccionadoIdPOS = 1;
let monedaPrimaPOS = 'NIO';
let hayCajaAbiertaPOS = Boolean(window.hayCajaAbiertaPOS);
let ticketPOS = [];
let categoriaActivaPOS = 'todos';
let monedaPagoPOS = 'NIO'; // 'NIO' (Córdobas por defecto) o 'USD'
let modoMayoristaActivo = false;
const TASA_CAMBIO_POS = parseFloat(window.tasaCambioPOS) || 36.62;
const IVA_TASA = 0; // Oculto / 0% por solicitud

function esItemRegaliaPOS(item) {
    return Boolean(item && (item.es_regalia || item.tipo_precio === 'REGALIA'));
}

function obtenerClaveArticuloMayoristaPOS(productoId, varianteId) {
    const vid = varianteId ? parseInt(varianteId, 10) : 0;
    if (vid > 0) return `var_${vid}`;
    return `prod_${parseInt(productoId, 10) || 0}`;
}

function obtenerHistorialMayoristaClienteActualPOS() {
    const cid = parseInt(clienteSeleccionadoIdPOS, 10) || 1;
    if (cid <= 1) return null;
    return historialMayoristaClientesPOS[cid] || historialMayoristaClientesPOS[String(cid)] || null;
}

function obtenerInfoMayoristaHistorialItemPOS(productoId, varianteId) {
    const hist = obtenerHistorialMayoristaClienteActualPOS();
    if (!hist || !hist.vigente || !hist.articulos) return null;
    const clave = obtenerClaveArticuloMayoristaPOS(productoId, varianteId);
    return hist.articulos[clave] || null;
}

function obtenerTotalUnidadesPagadasTicketPOS() {
    return ticketPOS.reduce((acc, it) => {
        if (esItemRegaliaPOS(it)) return acc;
        return acc + (parseInt(it.cantidad, 10) || 0);
    }, 0);
}

function recalcularTarifasMayoristaPOS(resetManual = false) {
    const totalPagadas = obtenerTotalUnidadesPagadasTicketPOS();
    const aplicaPorCantidad = (totalPagadas >= MIN_UNIDADES_MAYORISTA_POS);

    ticketPOS.forEach(item => {
        if (esItemRegaliaPOS(item)) return;
        if (resetManual) {
            item.tarifa_manual = false;
        }
        if (item.tarifa_manual) return;

        const pm = parseFloat(item.precio_mayorista);
        const tienePrecioMay = (item.precio_mayorista !== null && !isNaN(pm) && pm > 0);
        const infoHist = obtenerInfoMayoristaHistorialItemPOS(item.producto_id, item.variante_id);

        if (tienePrecioMay && (modoMayoristaActivo || aplicaPorCantidad || Boolean(infoHist))) {
            item.precio = pm;
            item.tipo_precio = 'MAYORISTA';
            item.motivo_mayorista = aplicaPorCantidad ? 'CANTIDAD' : (infoHist ? 'HISTORIAL' : 'MANUAL');
            item.mayorista_vence_fmt = infoHist ? (infoHist.vence_fmt || '') : '';
        } else {
            item.precio = parseFloat(item.precio_regular);
            item.tipo_precio = 'DETALLE';
            item.motivo_mayorista = null;
            item.mayorista_vence_fmt = '';
        }
    });
}

function actualizarBarraMayoristaTicketPOS() {
    const barra = document.getElementById("pos-barra-mayorista-ticket");
    if (!barra) return;

    const totalPagadas = obtenerTotalUnidadesPagadasTicketPOS();
    if (totalPagadas <= 0) {
        barra.classList.add("hidden");
        barra.innerHTML = "";
        return;
    }

    const cid = parseInt(clienteSeleccionadoIdPOS, 10) || 1;
    const itemsPorHistorial = ticketPOS.filter(it => !esItemRegaliaPOS(it) && it.tipo_precio === 'MAYORISTA' && it.motivo_mayorista === 'HISTORIAL').length;

    if (totalPagadas >= MIN_UNIDADES_MAYORISTA_POS) {
        barra.className = "text-[10px] px-2.5 py-1.5 rounded-lg border bg-emerald-50 border-emerald-300 text-emerald-900 flex items-center justify-between gap-2";
        barra.innerHTML = `
            <span class="font-extrabold flex items-center gap-1">
                <i class="ph-bold ph-seal-check text-emerald-600 text-xs shrink-0"></i>
                <span>Precio Por Mayor activo (${totalPagadas} uds)</span>
            </span>
            <span class="font-semibold text-emerald-700 shrink-0">${cid > 1 ? `Activa ${MESES_VIGENCIA_MAYORISTA_POS} meses` : 'Tarifa docena'}</span>
        `;
    } else {
        const faltan = MIN_UNIDADES_MAYORISTA_POS - totalPagadas;
        if (itemsPorHistorial > 0) {
            barra.className = "text-[10px] px-2.5 py-1.5 rounded-lg border bg-amber-50 border-amber-300 text-amber-950 flex items-center justify-between gap-2";
            barra.innerHTML = `
                <span class="font-bold flex items-center gap-1">
                    <i class="ph-bold ph-sparkle text-amber-600 text-xs shrink-0"></i>
                    <span>Por Mayor aplicado por historial (2m)</span>
                </span>
                <span class="text-[9px] font-bold text-amber-800 shrink-0">+${faltan} ud${faltan === 1 ? '' : 's'} p/ todo el ticket</span>
            `;
        } else {
            barra.className = "text-[10px] px-2.5 py-1.5 rounded-lg border bg-amber-50/70 border-amber-200 text-amber-900 flex items-center justify-between gap-2";
            barra.innerHTML = `
                <span class="font-semibold flex items-center gap-1">
                    <i class="ph-bold ph-tag text-amber-600 text-xs shrink-0"></i>
                    <span>Agrega <b>${faltan}</b> perfume${faltan === 1 ? '' : 's'} más para Precio Por Mayor</span>
                </span>
                <span class="font-bold text-amber-700 shrink-0">${totalPagadas}/${MIN_UNIDADES_MAYORISTA_POS}</span>
            `;
        }
    }
    barra.classList.remove("hidden");
}

function actualizarPillMayoristaClientePOS() {
    const pill = document.getElementById("pos-cliente-mayorista-pill");
    if (!pill) return;

    const cid = parseInt(clienteSeleccionadoIdPOS, 10) || 1;
    if (cid <= 1) {
        pill.classList.add("hidden");
        pill.innerHTML = "";
        return;
    }

    const hist = obtenerHistorialMayoristaClienteActualPOS();
    if (hist && hist.vigente && hist.articulos && Object.keys(hist.articulos).length > 0) {
        const cant = Object.keys(hist.articulos).length;
        pill.className = "text-[10px] px-2.5 py-1.5 rounded-lg border bg-emerald-50/90 border-emerald-300 text-emerald-950 flex items-center justify-between gap-2";
        pill.innerHTML = `
            <span class="font-bold flex items-center gap-1 min-w-0 truncate">
                <i class="ph-bold ph-crown text-amber-600 text-xs shrink-0"></i>
                <span class="truncate">Mayorista activo: <b>${cant}</b> perfume${cant === 1 ? '' : 's'} (hasta ${hist.vence_max_fmt})</span>
            </span>
            <button type="button" onclick="verPerfumesMayoristaClientePOS()" class="shrink-0 px-2 py-0.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] cursor-pointer transition-colors">
                Ver lista
            </button>
        `;
        pill.classList.remove("hidden");
    } else if (hist && !hist.vigente && hist.ultima_vencida_fmt) {
        pill.className = "text-[10px] px-2.5 py-1.5 rounded-lg border bg-zinc-100 border-zinc-200 text-zinc-700 flex items-center justify-between gap-2";
        pill.innerHTML = `
            <span class="font-semibold flex items-center gap-1 min-w-0">
                <i class="ph-bold ph-clock-countdown text-amber-600 text-xs shrink-0"></i>
                <span>Beneficio mayorista vencido (últ. 3+ el ${hist.ultima_vencida_fmt}) · Compra ${MIN_UNIDADES_MAYORISTA_POS}+ para reactivar</span>
            </span>
        `;
        pill.classList.remove("hidden");
    } else {
        pill.classList.add("hidden");
        pill.innerHTML = "";
    }
}

function verPerfumesMayoristaClientePOS() {
    const cli = obtenerClientePOSPorId(clienteSeleccionadoIdPOS);
    const hist = obtenerHistorialMayoristaClienteActualPOS();
    if (!cli || !hist || !hist.vigente || !hist.articulos) return;

    const lista = Object.values(hist.articulos);
    const filas = lista.map(a => `
        <div class="flex items-center justify-between gap-2 py-2 border-b border-rose-100 last:border-b-0">
            <div class="min-w-0 text-left">
                <span class="font-bold text-noir text-xs block truncate">${String(a.nombre || 'Perfume').replace(/</g, '&lt;')}</span>
                <span class="text-[10px] text-zinc-500">Últ. compra 3+: ${a.ultima_compra_fmt} · <b class="text-emerald-700">Vigente hasta ${a.vence_fmt}</b></span>
            </div>
            <span class="shrink-0 px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-800 font-extrabold text-[11px]">
                ${a.precio_mayorista > 0 ? `C$ ${Number(a.precio_mayorista).toFixed(2)}` : 'Sin tarifa'}
            </span>
        </div>
    `).join('');

    Swal.fire({
        title: `Beneficio Mayorista — ${cli.nombre}`,
        html: `
            <div class="text-left text-xs space-y-2.5 mt-1">
                <p class="text-[11px] text-zinc-600 bg-emerald-50 border border-emerald-200 rounded-xl p-2.5">
                    Por haber comprado <b>${MIN_UNIDADES_MAYORISTA_POS} o más perfumes</b> en los últimos <b>${MESES_VIGENCIA_MAYORISTA_POS} meses</b>, estos perfumes aplican automáticamente a <b>Precio Por Mayor</b> aunque lleve solo 1 unidad:
                </p>
                <div class="max-h-64 overflow-y-auto px-1">
                    ${filas}
                </div>
            </div>
        `,
        confirmButtonText: "Entendido",
        confirmButtonColor: "#e11d48"
    });
}

function cantidadEnTicketParaArticulo(productoId, varianteId, excluirUid = null) {
    const pid = parseInt(productoId) || 0;
    const vid = varianteId ? parseInt(varianteId) : 0;
    return ticketPOS.reduce((acc, item) => {
        if (excluirUid && item.uid === excluirUid) return acc;
        const itemVid = item.variante_id ? parseInt(item.variante_id) : 0;
        if (parseInt(item.producto_id) === pid && itemVid === vid) {
            return acc + (parseInt(item.cantidad) || 0);
        }
        return acc;
    }, 0);
}

function alternarModoMayoristaPOS(activo) {
    modoMayoristaActivo = Boolean(activo);
    const badge = document.getElementById("pos-badge-modo-precio");
    if (badge) {
        badge.textContent = modoMayoristaActivo ? "Modo Por Mayor ACTIVO" : "Modo Detalle Activo";
        badge.className = modoMayoristaActivo 
            ? "text-[10px] text-emerald-800 font-bold bg-emerald-100 px-1.5 py-0.5 rounded" 
            : "text-[10px] text-amber-700 font-medium";
    }

    // Actualizar precios de todos los productos pagados en el ticket (respetando regalías en C$ 0.00)
    ticketPOS.forEach(item => {
        if (esItemRegaliaPOS(item)) return;
        if (modoMayoristaActivo && item.precio_mayorista && item.precio_mayorista > 0) {
            item.precio = item.precio_mayorista;
            item.tipo_precio = 'MAYORISTA';
        } else {
            item.precio = item.precio_regular;
            item.tipo_precio = 'DETALLE';
        }
    });

    renderizarTicketPOS();
}

// Redondeo comercial estricto hacia arriba al múltiplo de 0.05 más cercano (5 o 10 centavos) - Cero Pérdidas
function redondearComercialArribaNIO(montoNIO) {
    const val = parseFloat(montoNIO) || 0;
    return Math.ceil(parseFloat((val * 20).toFixed(6))) / 20;
}

function validarCajaAbiertaPOS() {
    if (hayCajaAbiertaPOS) return true;

    Swal.fire({
        icon: 'warning',
        title: 'Caja Cerrada',
        text: 'No se puede realizar ventas en el Punto de Venta mientras la caja esté cerrada. Por favor abre un turno en Caja y Arqueo primero.',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#181114',
        confirmButtonText: 'Ir a Caja y Arqueo',
        cancelButtonText: 'Cerrar',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `${window.APP_BASE || ''}/views/admin/caja_arqueo.php`;
        }
    });

    return false;
}

// ============================================================================
// 1. INICIALIZACIÓN Y RENDERIZADO DEL CATÁLOGO POS
// ============================================================================
document.addEventListener("DOMContentLoaded", function () {
    renderizarCatalogoPOS();
    renderizarTicketPOS();

    if (!hayCajaAbiertaPOS) {
        validarCajaAbiertaPOS();
    }
});

function filtrarCategoriaPOS(categoria) {
    categoriaActivaPOS = categoria;

    document.querySelectorAll('.btn-cat-pos').forEach(btn => {
        const catBtn = btn.getAttribute('data-cat') || '';
        if (catBtn.toLowerCase() === categoria.toLowerCase()) {
            btn.className = "btn-cat-pos shrink-0 px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-600 text-white shadow-sm cursor-pointer whitespace-nowrap";
        } else {
            btn.className = "btn-cat-pos shrink-0 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-rose-200 text-rose-800 hover:bg-rose-100 cursor-pointer whitespace-nowrap";
        }
    });

    filtrarCatalogoPOS();
}

function filtrarCatalogoPOS() {
    renderizarCatalogoPOS();
}

function renderizarCatalogoPOS() {
    const grid = document.getElementById("pos-catalogo-grid");
    if (!grid) return;

    const inputBuscar = document.getElementById("pos-filtro-buscar");
    const textoBusqueda = inputBuscar ? inputBuscar.value.toLowerCase().trim() : "";

    const filtrados = catalogoPOS.filter(prod => {
        const coincideCategoria =
            categoriaActivaPOS === 'todos' ||
            (prod.categoria || '').toLowerCase() === categoriaActivaPOS.toLowerCase();

        const coincideBase =
            !textoBusqueda ||
            (prod.nombre || '').toLowerCase().includes(textoBusqueda) ||
            (prod.sku || '').toLowerCase().includes(textoBusqueda) ||
            (prod.categoria || '').toLowerCase().includes(textoBusqueda);

        const coincideVariante =
            textoBusqueda &&
            Array.isArray(prod.variantes) &&
            prod.variantes.some(v =>
                (v.nombre_variante || '').toLowerCase().includes(textoBusqueda) ||
                (v.sku || '').toLowerCase().includes(textoBusqueda) ||
                (v.medida || '').toLowerCase().includes(textoBusqueda) ||
                (v.color || '').toLowerCase().includes(textoBusqueda)
            );

        return coincideCategoria && (coincideBase || coincideVariante);
    });

    if (filtrados.length === 0) {
        grid.innerHTML = `
            <div class="col-span-full py-12 text-center text-rose-400 italic text-xs frosted-card rounded-2xl p-6">
                <i class="ph-duotone ph-magnifying-glass text-3xl mb-1 block"></i>
                No se encontraron perfumes para esta búsqueda.
            </div>
        `;
        return;
    }

    grid.innerHTML = "";

    filtrados.forEach(prod => {
        const cantVariantes = Array.isArray(prod.variantes) ? prod.variantes.length : 0;
        const stockVariantesTotal = cantVariantes > 0
            ? prod.variantes.reduce((acc, v) => acc + (parseInt(v.stock) || 0), 0)
            : 0;
        const agotadoTotal = (prod.stock <= 0 && stockVariantesTotal <= 0);

        const imgHtml = prod.imagen
            ? `<img src="${prod.imagen}" alt="${prod.nombre}" loading="lazy" decoding="async" class="w-full h-24 sm:h-32 object-cover rounded-xl mb-2 sm:mb-2.5 border border-rose-100" onerror="this.style.display='none'">`
            : `<div class="w-full h-24 sm:h-32 rounded-xl mb-2 sm:mb-2.5 bg-rose-50 border border-rose-100 flex items-center justify-center text-rose-300 text-2xl sm:text-3xl">
                   <i class="ph-duotone ph-spray-bottle"></i>
               </div>`;

        const accionClickTarjeta = prod.stock > 0 ? `agregarBaseAlTicketPOS(${prod.id})` : '';

        const btnVariantesHtml = cantVariantes > 0
            ? `<button type="button"
                       onclick="event.stopPropagation(); abrirModalVariantesPOS(${prod.id})"
                       class="mt-2 w-full py-1.5 px-2 sm:px-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-bold text-[10px] sm:text-[11px] flex items-center justify-center gap-1 sm:gap-1.5 transition-all cursor-pointer shadow-2xs">
                   <i class="ph-bold ph-stack"></i>
                   <span>Variantes (${cantVariantes})</span>
               </button>`
            : '';

        const infoHistBase = obtenerInfoMayoristaHistorialItemPOS(prod.id, null);
        const tieneVarEnHist = Array.isArray(prod.variantes) && prod.variantes.some(v => Boolean(obtenerInfoMayoristaHistorialItemPOS(prod.id, v.id)));
        const badgeHistCard = infoHistBase
            ? `<span class="inline-flex items-center gap-0.5 text-[9px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300 px-1.5 py-0.5 rounded-md mt-1"><i class="ph-bold ph-crown text-amber-600"></i> Mayorista 2m${prod.precio_mayorista ? `: C$ ${parseFloat(prod.precio_mayorista).toFixed(2)}` : ''}</span>`
            : (tieneVarEnHist
                ? `<span class="inline-flex items-center gap-0.5 text-[9px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200 px-1.5 py-0.5 rounded-md mt-1"><i class="ph-bold ph-crown text-amber-600"></i> Variante Mayorista 2m</span>`
                : ((prod.precio_mayorista && parseFloat(prod.precio_mayorista) > 0)
                    ? `<span class="text-[9px] font-bold text-amber-700 block mt-0.5">Por mayor (${MIN_UNIDADES_MAYORISTA_POS}+): C$ ${parseFloat(prod.precio_mayorista).toFixed(2)}</span>`
                    : ''));

        grid.innerHTML += `
            <div onclick="${accionClickTarjeta}"
                 class="frosted-card rounded-2xl p-2.5 sm:p-3.5 shadow-sm hover:shadow-md hover:border-rose-400 active:scale-[0.98] sm:active:scale-100 transition-all flex flex-col justify-between ${agotadoTotal ? 'opacity-55 cursor-not-allowed' : 'cursor-pointer group'} ${infoHistBase ? 'ring-1 ring-emerald-300/90' : ''}">
                <div>
                    ${imgHtml}
                    <div class="flex items-center justify-between gap-1 mb-1">
                        <span class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-rose-600 bg-rose-50 px-1.5 sm:px-2 py-0.5 rounded-full truncate">
                            ${prod.categoria || 'General'}
                        </span>
                        <span class="text-[9px] sm:text-[10px] font-bold shrink-0 ${prod.stock <= 0 ? 'text-red-600' : (prod.stock <= 5 ? 'text-amber-600' : 'text-emerald-700')}">
                            ${prod.stock <= 0 ? 'Agotado' : `Stock: ${prod.stock}`}
                        </span>
                    </div>
                    <h4 class="font-bold text-xs sm:text-sm text-noir line-clamp-2 group-hover:text-rose-700 transition-colors" title="${prod.nombre}">
                        ${prod.nombre}
                    </h4>
                    <span class="text-[9px] sm:text-[10px] text-rose-400 font-semibold block mt-0.5 truncate">SKU: ${prod.sku}</span>
                    ${badgeHistCard}
                    ${btnVariantesHtml}
                </div>

                <div class="flex items-center justify-between gap-1 mt-2.5 sm:mt-3 pt-2 sm:pt-2.5 border-t border-rose-100">
                    ${prod.tiene_promo ? `
                        <div class="flex items-baseline gap-1 sm:gap-1.5 flex-wrap min-w-0">
                            <span class="font-serif font-extrabold text-base sm:text-xl text-rose-600 tracking-tight">C$ ${prod.precio_promo.toFixed(2)}</span>
                            <span class="line-through text-zinc-400 text-[10px] sm:text-xs font-semibold">C$ ${prod.precio.toFixed(2)}</span>
                        </div>
                    ` : `
                        <span class="font-serif font-extrabold text-base sm:text-xl text-rose-600 tracking-tight truncate">C$ ${prod.precio.toFixed(2)}</span>
                    `}
                    <button type="button"
                            onclick="event.stopPropagation(); agregarBaseAlTicketPOS(${prod.id})"
                            ${prod.stock <= 0 ? 'disabled' : ''}
                            title="Agregar perfume base al ticket"
                            class="w-8 h-8 rounded-xl shrink-0 ${prod.stock <= 0 ? 'bg-zinc-100 text-zinc-400 cursor-not-allowed' : 'bg-rose-100 group-hover:bg-rose-600 text-rose-700 group-hover:text-white cursor-pointer'} flex items-center justify-center transition-colors">
                        <i class="ph-bold ph-plus text-sm"></i>
                    </button>
                </div>
            </div>
        `;
    });
}

// ============================================================================
// 2. MODAL DE SELECCIÓN DE VARIANTES / PRESENTACIONES EN POS
// ============================================================================
function abrirModalVariantesPOS(prodId) {
    const prod = catalogoPOS.find(p => p.id === parseInt(prodId));
    if (!prod) return;

    const modal = document.getElementById("modalVariantesPOS");
    const titulo = document.getElementById("modal-var-pos-titulo");
    const lista = document.getElementById("modal-var-pos-lista");
    if (!modal || !lista) return;

    if (titulo) {
        titulo.textContent = prod.nombre;
    }

    const imgBase = prod.imagen || 'https://via.placeholder.com/100';
    let html = '';

    if (Array.isArray(prod.variantes) && prod.variantes.length > 0) {
        prod.variantes.forEach(v => {
            const varAgotada = v.stock <= 0;
            const imgVar = v.imagen || imgBase;
            const infoHistVar = obtenerInfoMayoristaHistorialItemPOS(prod.id, v.id);
            const pmVar = (v.precio_mayorista && parseFloat(v.precio_mayorista) > 0)
                ? parseFloat(v.precio_mayorista)
                : ((prod.precio_mayorista && parseFloat(prod.precio_mayorista) > 0) ? parseFloat(prod.precio_mayorista) : 0);

            html += `
                <div class="p-3.5 rounded-2xl border ${infoHistVar ? 'border-emerald-300 bg-emerald-50/25' : 'border-rose-200 bg-white'} hover:border-rose-300 transition-all flex items-center justify-between gap-3 shadow-2xs">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="${imgVar}" class="w-14 h-14 rounded-xl object-cover border border-rose-100 shrink-0 bg-rose-50" onerror="this.src='https://via.placeholder.com/100'">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap mb-1">
                                <span class="text-[9px] font-bold uppercase tracking-wider bg-rose-100 text-rose-800 px-2 py-0.5 rounded-md">Variante</span>
                                ${v.medida ? `<span class="text-[10px] font-bold bg-rose-50 border border-rose-200 text-rose-700 px-2 py-0.5 rounded-md">${v.medida}</span>` : ''}
                                ${v.color ? `<span class="text-[10px] font-semibold bg-zinc-100 text-zinc-700 px-2 py-0.5 rounded-md">${v.color}</span>` : ''}
                                ${infoHistVar ? `<span class="text-[9px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300 px-1.5 py-0.5 rounded-md">★ Mayorista 2m</span>` : ''}
                            </div>
                            <h4 class="font-bold text-xs sm:text-sm text-noir leading-snug break-words" title="${v.nombre_variante}">${v.nombre_variante}</h4>
                            <div class="text-[11px] text-zinc-600 font-medium">
                                SKU: <b class="text-rose-700">${v.sku}</b> &bull;
                                <span class="${varAgotada ? 'text-red-600 font-bold' : 'text-emerald-700 font-bold'}">
                                    ${varAgotada ? 'Agotado' : `Stock: ${v.stock}`}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        ${v.tiene_promo ? `
                            <span class="font-serif font-extrabold text-lg sm:text-xl text-rose-600 block leading-tight">C$ ${v.precio_promo.toFixed(2)}</span>
                            <span class="line-through text-zinc-400 text-xs font-semibold block -mt-0.5">C$ ${v.precio.toFixed(2)}</span>
                        ` : `
                            <span class="font-serif font-extrabold text-lg sm:text-xl text-rose-600 block">C$ ${v.precio.toFixed(2)}</span>
                        `}
                        ${pmVar > 0 ? `
                            <span class="text-[10px] font-bold ${infoHistVar ? 'text-emerald-800 bg-emerald-100 border-emerald-300' : 'text-amber-700 bg-amber-50 border-amber-200'} border px-1.5 py-0.5 rounded block mt-0.5">
                                ${infoHistVar ? '★ Mayor 2m:' : `Mayor (${MIN_UNIDADES_MAYORISTA_POS}+):`} C$ ${pmVar.toFixed(2)}
                            </span>
                        ` : ''}
                        <button type="button"
                                ${varAgotada ? 'disabled' : `onclick="agregarVarianteAlTicketPOS(${prod.id}, ${v.id})"`}
                                class="mt-1 px-3 py-1.5 rounded-xl text-xs font-bold ${varAgotada ? 'bg-zinc-200 text-zinc-400 cursor-not-allowed' : 'bg-rose-600 hover:bg-rose-700 text-white cursor-pointer shadow-xs'} transition-all">
                            + Agregar
                        </button>
                    </div>
                </div>
            `;
        });
    }

    lista.innerHTML = html;
    modal.classList.remove("hidden");
    modal.classList.add("flex");
}

function cerrarModalVariantesPOS() {
    const modal = document.getElementById("modalVariantesPOS");
    if (!modal) return;
    modal.classList.add("hidden");
    modal.classList.remove("flex");
}

// ============================================================================
// 3. GESTIÓN DEL TICKET ACTUAL (PRODUCTOS BASE Y VARIANTES)
// ============================================================================
function agregarBaseAlTicketPOS(prodId) {
    if (!validarCajaAbiertaPOS()) return;

    const prod = catalogoPOS.find(p => p.id === parseInt(prodId));
    if (!prod || prod.stock <= 0) return;

    const totalUsado = cantidadEnTicketParaArticulo(prod.id, null);
    if (totalUsado >= prod.stock) {
        Swal.fire({
            icon: 'warning',
            title: 'Stock límite alcanzado',
            text: `Solo hay ${prod.stock} unidades disponibles de "${prod.nombre}" (incluyendo regalías en ticket).`,
            confirmButtonColor: '#e11d48'
        });
        return;
    }

    const uid = `base_${prod.id}`;
    const itemExistente = ticketPOS.find(i => i.uid === uid);

    if (itemExistente) {
        itemExistente.cantidad += 1;
    } else {
        const precioRegular = (prod.tiene_promo && prod.precio_promo) ? prod.precio_promo : prod.precio;
        const precioMayorista = (prod.precio_mayorista && prod.precio_mayorista > 0) ? prod.precio_mayorista : null;
        const usaMayorista = (modoMayoristaActivo && precioMayorista !== null);

        ticketPOS.push({
            uid: uid,
            id: prod.id,
            producto_id: prod.id,
            variante_id: null,
            variante_nombre: null,
            sku: prod.sku,
            nombre: prod.nombre,
            genero: prod.genero || 'Mujer',
            imagen: prod.imagen,
            etiqueta: 'Base',
            precio_regular: precioRegular,
            precio_mayorista: precioMayorista,
            precio: usaMayorista ? precioMayorista : precioRegular,
            precio_ref: prod.precio,
            tipo_precio: usaMayorista ? 'MAYORISTA' : 'DETALLE',
            es_regalia: false,
            promocion_regalia_id: null,
            stockMax: prod.stock,
            cantidad: 1
        });
    }

    renderizarTicketPOS();
    notificarAgregadoMovilPOS(prod.nombre);
}

function agregarVarianteAlTicketPOS(prodId, varId) {
    if (!validarCajaAbiertaPOS()) return;

    const prod = catalogoPOS.find(p => p.id === parseInt(prodId));
    if (!prod || !Array.isArray(prod.variantes)) return;

    const variante = prod.variantes.find(v => v.id === parseInt(varId));
    if (!variante || variante.stock <= 0) return;

    const totalUsado = cantidadEnTicketParaArticulo(prod.id, variante.id);
    if (totalUsado >= variante.stock) {
        Swal.fire({
            icon: 'warning',
            title: 'Stock límite alcanzado',
            text: `Solo hay ${variante.stock} unidades disponibles de "${variante.nombre_variante}" (incluyendo regalías en ticket).`,
            confirmButtonColor: '#e11d48'
        });
        return;
    }

    const uid = `var_${variante.id}`;
    const itemExistente = ticketPOS.find(i => i.uid === uid);

    if (itemExistente) {
        itemExistente.cantidad += 1;
    } else {
        const etiquetaVariante = `${variante.nombre_variante}${variante.medida ? ' (' + variante.medida + ')' : ''}${variante.color ? ' - ' + variante.color : ''}`;
        const precioRegular = (variante.tiene_promo && variante.precio_promo) ? variante.precio_promo : variante.precio;
        const precioMayorista = (variante.precio_mayorista && variante.precio_mayorista > 0) 
            ? variante.precio_mayorista 
            : ((prod.precio_mayorista && prod.precio_mayorista > 0) ? prod.precio_mayorista : null);
        const usaMayorista = (modoMayoristaActivo && precioMayorista !== null);

        ticketPOS.push({
            uid: uid,
            id: prod.id,
            producto_id: prod.id,
            variante_id: variante.id,
            variante_nombre: etiquetaVariante,
            sku: variante.sku,
            nombre: variante.nombre_variante,
            genero: prod.genero || 'Mujer',
            imagen: variante.imagen || prod.imagen,
            medida: variante.medida || '',
            color: variante.color || '',
            etiqueta: 'Variante',
            precio_regular: precioRegular,
            precio_mayorista: precioMayorista,
            precio: usaMayorista ? precioMayorista : precioRegular,
            precio_ref: variante.precio,
            tipo_precio: usaMayorista ? 'MAYORISTA' : 'DETALLE',
            es_regalia: false,
            promocion_regalia_id: null,
            stockMax: variante.stock,
            cantidad: 1
        });
    }

    renderizarTicketPOS();
    cerrarModalVariantesPOS();
    notificarAgregadoMovilPOS(variante.nombre_variante);
}

function cambiarCantidadTicket(uid, delta) {
    const item = ticketPOS.find(i => i.uid === uid);
    if (!item) return;

    const otrosUsados = cantidadEnTicketParaArticulo(item.producto_id, item.variante_id, item.uid);
    const maxDisponibleParaEstaFila = Math.max(0, item.stockMax - otrosUsados);

    if (item.cantidad + delta > maxDisponibleParaEstaFila) {
        Swal.fire({
            icon: 'warning',
            title: 'Stock límite alcanzado',
            text: `Solo hay ${item.stockMax} unidades disponibles en inventario para "${item.nombre}".`,
            confirmButtonColor: '#e11d48'
        });
        return;
    }

    if (item.cantidad + delta <= 0) {
        confirmarEliminarDelTicket(uid);
        return;
    }

    item.cantidad += delta;
    renderizarTicketPOS();
}

function actualizarCantidadManualTicket(uid, nuevaCantidad) {
    const item = ticketPOS.find(i => i.uid === uid);
    if (!item) return;

    const cant = parseInt(nuevaCantidad);
    if (isNaN(cant) || cant <= 0) {
        confirmarEliminarDelTicket(uid);
        return;
    }

    const otrosUsados = cantidadEnTicketParaArticulo(item.producto_id, item.variante_id, item.uid);
    const maxDisponibleParaEstaFila = Math.max(1, item.stockMax - otrosUsados);

    if (cant > maxDisponibleParaEstaFila) {
        Swal.fire({
            icon: 'warning',
            title: 'Stock límite alcanzado',
            text: `Solo hay ${item.stockMax} unidades disponibles en inventario para "${item.nombre}".`,
            confirmButtonColor: '#e11d48'
        });
        item.cantidad = maxDisponibleParaEstaFila;
    } else {
        item.cantidad = cant;
    }

    renderizarTicketPOS();
}

function actualizarPrecioManualTicket(uid, nuevoPrecio) {
    const item = ticketPOS.find(i => i.uid === uid);
    if (!item || esItemRegaliaPOS(item)) return;

    const p = parseFloat(nuevoPrecio);
    item.precio = isNaN(p) || p < 0 ? 0 : p;
    item.tarifa_manual = true;
    item.motivo_mayorista = null;
    renderizarTicketPOS();
}

function alternarMayoristaItem(uid, esMayorista) {
    const item = ticketPOS.find(i => i.uid === uid);
    if (!item || esItemRegaliaPOS(item)) return;

    if (esMayorista) {
        const pm = parseFloat(item.precio_mayorista);
        if (!item.precio_mayorista || isNaN(pm) || pm <= 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Sin precio al por mayor',
                text: `El producto "${item.nombre}" no cuenta con precio mayorista configurado.`,
                confirmButtonColor: '#e11d48'
            });
            return;
        }
        item.precio = pm;
        item.tipo_precio = 'MAYORISTA';
        item.tarifa_manual = true;
        item.motivo_mayorista = 'MANUAL';
    } else {
        item.precio = parseFloat(item.precio_regular);
        item.tipo_precio = 'DETALLE';
        item.tarifa_manual = true;
        item.motivo_mayorista = null;
    }

    renderizarTicketPOS();
}

function confirmarEliminarDelTicket(uid) {
    const item = ticketPOS.find(i => i.uid === uid);
    const nombreProducto = item ? item.nombre : "este producto";

    Swal.fire({
        title: '¿Quitar del ticket?',
        text: `¿Estás seguro de que deseas quitar "${nombreProducto}" del ticket actual?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#181114',
        confirmButtonText: 'Sí, quitar',
        cancelButtonText: 'Cancelar',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            eliminarDelTicket(uid);
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'info',
                title: 'Producto eliminado del ticket',
                showConfirmButton: false,
                timer: 1400,
                timerProgressBar: true
            });
        } else {
            renderizarTicketPOS();
        }
    });
}

function eliminarDelTicket(uid) {
    ticketPOS = ticketPOS.filter(i => i.uid !== uid);
    renderizarTicketPOS();
}

function vaciarTicket() {
    if (ticketPOS.length === 0) {
        Swal.fire({
            icon: 'info',
            title: 'Ticket vacío',
            text: 'No hay productos en el ticket para limpiar.',
            confirmButtonColor: '#e11d48'
        });
        return;
    }

    Swal.fire({
        title: '¿Limpiar todo el ticket?',
        text: 'Se eliminarán todos los productos seleccionados del ticket actual.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#181114',
        confirmButtonText: 'Sí, limpiar todo',
        cancelButtonText: 'Cancelar',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            ticketPOS = [];
            const inputPago = document.getElementById("pos-monto-pago");
            if (inputPago) inputPago.value = "";
            renderizarTicketPOS();

            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Ticket limpiado correctamente',
                showConfirmButton: false,
                timer: 1400,
                timerProgressBar: true
            });
        }
    });
}

function obtenerTotalesTicket() {
    const subtotal = ticketPOS.reduce((acc, item) => {
        if (esItemRegaliaPOS(item)) return acc;
        return acc + ((parseFloat(item.precio) || 0) * item.cantidad);
    }, 0);
    const iva = 0; // IVA deshabilitado/oculto
    const total = subtotal;
    return { subtotal, iva, total };
}

function validarTicketTieneVentaPaga() {
    const { total } = obtenerTotalesTicket();
    if (total > 0) return true;

    Swal.fire({
        icon: 'info',
        title: 'Solo hay regalías en el ticket',
        html: 'El total a cobrar es <b>C$ 0.00</b>.<br>Si deseas entregar muestras o perfumes gratis <b>sin realizar una venta</b>, regístralo en <b>Regalías → Regalar Sin Venta</b>.',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#181114',
        confirmButtonText: 'Ir a Regalías Sin Venta',
        cancelButtonText: 'Volver al Ticket',
        reverseButtons: true
    }).then((res) => {
        if (res.isConfirmed) {
            window.location.href = `${window.APP_BASE || ''}/views/admin/regalias.php`;
        }
    });
    return false;
}

// ============================================================================
// CONTROL DE TICKET EN MÓVIL (< lg) — SIN AFECTAR ESCRITORIO
// ============================================================================
function abrirTicketMovilPOS() {
    if (window.innerWidth >= 1024) return;
    const panel = document.getElementById("pos-ticket-panel");
    const barra = document.getElementById("pos-barra-movil");
    if (panel) {
        panel.classList.remove("hidden");
        panel.classList.add("flex");
    }
    if (barra) barra.classList.add("hidden");
    document.body.classList.add("overflow-hidden", "lg:overflow-auto");
}

function cerrarTicketMovilPOS() {
    const panel = document.getElementById("pos-ticket-panel");
    const barra = document.getElementById("pos-barra-movil");
    if (panel) {
        panel.classList.add("hidden");
        panel.classList.remove("flex");
    }
    if (barra) barra.classList.remove("hidden");
    document.body.classList.remove("overflow-hidden");
}

window.addEventListener("resize", function () {
    if (window.innerWidth >= 1024) {
        document.body.classList.remove("overflow-hidden");
    }
});

function actualizarBarraMovilPOS(totalUnidades, totalMonto) {
    const badgeMovil = document.getElementById("pos-movil-badge-cant");
    const totalMovil = document.getElementById("pos-movil-total");
    if (badgeMovil) badgeMovil.textContent = String(totalUnidades || 0);
    if (totalMovil) totalMovil.textContent = `C$ ${(Number(totalMonto) || 0).toFixed(2)}`;
}

function notificarAgregadoMovilPOS(nombreProd) {
    if (window.innerWidth >= 1024) return;
    const barra = document.getElementById("pos-barra-movil");
    if (barra) {
        barra.classList.add("scale-[1.02]");
        setTimeout(() => barra.classList.remove("scale-[1.02]"), 180);
    }
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            toast: true,
            position: 'top',
            icon: 'success',
            title: `Agregado: ${nombreProd}`,
            showConfirmButton: false,
            timer: 1100,
            customClass: { popup: 'rounded-2xl text-xs shadow-lg border border-rose-200' }
        });
    }
}

function renderizarTicketPOS() {
    const contenedor = document.getElementById("pos-ticket-items");
    const badgeCantidad = document.getElementById("cant-items-ticket-pos");
    const lblSubtotal = document.getElementById("ticket-subtotal");
    const lblIva = document.getElementById("ticket-iva");
    const lblTotal = document.getElementById("ticket-total");
    const lblTotalCordobas = document.getElementById("ticket-total-cordobas");

    if (!contenedor) return;

    // Aplicar automáticamente la regla de Mayorista (3+ unidades pagadas o historial de 2 meses del cliente registrado)
    recalcularTarifasMayoristaPOS(false);

    // Validar promos de regalía activas en ticket (si se eliminó un producto requerido, retirar la promo ligada)
    limpiarPromosRegaliaInvalidasEnTicket();

    if (ticketPOS.length === 0) {
        contenedor.innerHTML = `<p class="text-center py-12 text-rose-400 italic">No hay perfumes seleccionados</p>`;
        if (badgeCantidad) badgeCantidad.textContent = "0";
        if (lblSubtotal) lblSubtotal.textContent = "C$ 0.00";
        if (lblIva) lblIva.textContent = "C$ 0.00";
        if (lblTotal) lblTotal.textContent = "C$ 0.00";
        if (lblTotalCordobas) lblTotalCordobas.textContent = "Equivalente: $0.00 USD";
        actualizarBarraMovilPOS(0, 0);
        actualizarBarraMayoristaTicketPOS();
        evaluarPromosRegaliaPOS();
        calcularCambioPOS();
        return;
    }

    contenedor.innerHTML = "";
    if (badgeCantidad) badgeCantidad.textContent = String(ticketPOS.length);

    ticketPOS.forEach(item => {
        const esReg = esItemRegaliaPOS(item);
        const precioEfectivo = esReg ? 0 : (parseFloat(item.precio) || 0);
        const importe = precioEfectivo * item.cantidad;

        const badgeTipo = item.variante_id
            ? `<span class="inline-block text-[9px] bg-rose-100 text-rose-800 px-1.5 py-0.5 rounded font-bold uppercase leading-tight">Variante: ${item.variante_nombre || item.nombre}</span>`
            : `<span class="inline-block text-[9px] bg-zinc-100 text-zinc-600 px-1.5 py-0.5 rounded font-semibold uppercase">Producto Principal</span>`;

        let badgeMayorista = '';
        if (!esReg && item.tipo_precio === 'MAYORISTA') {
            if (item.motivo_mayorista === 'HISTORIAL') {
                badgeMayorista = `<span class="inline-block text-[9px] bg-emerald-100 text-emerald-800 border border-emerald-300 px-1.5 py-0.5 rounded font-extrabold uppercase leading-tight" title="Vigente hasta ${item.mayorista_vence_fmt || '2 meses'}">★ Por Mayor (Historial 2m)</span>`;
            } else if (item.motivo_mayorista === 'CANTIDAD') {
                badgeMayorista = `<span class="inline-block text-[9px] bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded font-extrabold uppercase leading-tight">Por Mayor (${MIN_UNIDADES_MAYORISTA_POS}+ uds)</span>`;
            } else {
                badgeMayorista = `<span class="inline-block text-[9px] bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded font-bold uppercase leading-tight">Por Mayor</span>`;
            }
        }

        const badgeRegalia = esReg
            ? `<span class="inline-flex items-center gap-0.5 text-[9px] bg-amber-100 text-amber-900 border border-amber-300 px-1.5 py-0.5 rounded font-extrabold uppercase leading-tight"><i class="ph-bold ph-gift text-[10px]"></i> ${item.promocion_regalia_id ? 'Promo Regalía' : 'Regalía / Cortesía'}</span>`
            : '';

        const bloqueTarifaHtml = esReg ? `
            <div class="mt-2 pt-2 border-t border-amber-200/70 flex items-center justify-between gap-2 bg-amber-50/70 px-2.5 py-1.5 rounded-xl">
                <span class="text-[10px] font-bold text-amber-900 truncate">
                    <i class="ph-bold ph-gift text-amber-600"></i>
                    ${item.promocion_regalia_id
                        ? `Promo: ${item.promo_nombre || 'Regalía promocional'}`
                        : (item.motivo_regalia ? `Motivo: ${item.motivo_regalia}` : 'Cortesía incluida en la venta (C$ 0.00)')}
                </span>
                <span class="text-[10px] font-black text-emerald-700 uppercase shrink-0">GRATIS</span>
            </div>
        ` : `
            <div class="mt-2.5 pt-2 border-t border-rose-100/70 flex items-center justify-between gap-2 flex-wrap bg-rose-50/30 px-2.5 py-1.5 rounded-xl">
                <div class="flex items-center gap-1.5">
                    <i class="ph-bold ph-tag ${item.tipo_precio === 'MAYORISTA' ? 'text-amber-600' : 'text-rose-500'} text-xs"></i>
                    <span class="text-[10px] font-bold ${item.tipo_precio === 'MAYORISTA' ? 'text-amber-900 font-extrabold' : 'text-zinc-600'}">Tarifa:</span>
                </div>
                ${(item.precio_mayorista !== null && parseFloat(item.precio_mayorista) > 0) ? `
                    <div class="inline-flex p-0.5 rounded-xl bg-zinc-100 border border-zinc-200 text-[10px] font-bold">
                        <button type="button" onclick="alternarMayoristaItem('${item.uid}', false)"
                            class="px-2.5 py-1 rounded-lg transition-all cursor-pointer ${item.tipo_precio !== 'MAYORISTA' ? 'bg-white text-rose-700 shadow-xs font-black' : 'text-zinc-500 hover:text-noir'}">
                            Detalle (C$ ${parseFloat(item.precio_regular).toFixed(2)})
                        </button>
                        <button type="button" onclick="alternarMayoristaItem('${item.uid}', true)"
                            class="px-2.5 py-1 rounded-lg transition-all cursor-pointer ${item.tipo_precio === 'MAYORISTA' ? 'bg-amber-500 text-white shadow-xs font-black' : 'text-amber-800 hover:text-amber-950'}">
                            Por Mayor (C$ ${parseFloat(item.precio_mayorista).toFixed(2)})
                        </button>
                    </div>
                ` : `
                    <div class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-zinc-100 border border-zinc-200 text-zinc-400 text-[10px] font-medium" title="Este producto no tiene configurado precio al por mayor">
                        <i class="ph-bold ph-prohibit text-xs text-zinc-400"></i>
                        <span>Sin precio mayorista</span>
                    </div>
                `}
            </div>
        `;

        contenedor.innerHTML += `
            <div class="${esReg ? 'bg-amber-50/40 border-amber-300/90 hover:border-amber-400' : 'bg-white border-rose-200/80 hover:border-rose-300'} shadow-xs p-3.5 border rounded-2xl transition-all">
                <!-- FILA SUPERIOR: FOTO, NOMBRE Y SUBTOTAL -->
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 ${esReg ? 'bg-amber-100/70 border-amber-200' : 'bg-rose-50/70 border-rose-100'} border rounded-xl flex justify-center items-center overflow-hidden shrink-0">
                        ${item.imagen
                            ? `<img src="${item.imagen}" class="w-full h-full object-cover" alt="${item.nombre}" onerror="this.src='${window.APP_BASE || ''}/assets/img/no-image.png'">`
                            : `<i class="ph-duotone ${esReg ? 'ph-gift text-amber-600' : 'ph-sparkle text-rose-400'} text-lg"></i>`
                        }
                    </div>

                    <div class="flex-1 pr-2 min-w-0">
                        <h4 class="font-bold text-noir text-xs sm:text-sm truncate" title="${item.nombre}">${item.nombre}</h4>
                        <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                            <p class="text-[10px] text-zinc-500">SKU: ${item.sku}</p>
                            ${badgeRegalia}
                            ${badgeTipo}
                            ${badgeMayorista}
                        </div>
                    </div>

                    <div class="text-right shrink-0">
                        <span class="block text-[9px] text-zinc-500 font-bold uppercase tracking-wider">${esReg ? 'Regalía' : 'Subtotal'}</span>
                        ${esReg
                            ? `<p class="font-black text-emerald-700 text-xs sm:text-sm">GRATIS</p><span class="text-[9px] text-zinc-500 font-semibold block">C$ 0.00</span>`
                            : `<p class="font-black text-rose-700 text-xs sm:text-sm">C$ ${importe.toFixed(2)}</p>`
                        }
                    </div>
                </div>

                <!-- CONTROL DE TARIFA / NOTA DE REGALÍA -->
                ${bloqueTarifaHtml}

                <!-- FILA INFERIOR: PRECIO UNITARIO, CANTIDAD Y BOTÓN QUITAR -->
                <div class="gap-2 grid grid-cols-12 items-end mt-2.5 pt-2.5 ${esReg ? 'border-amber-200/80' : 'border-rose-100'} border-t">
                    <!-- PRECIO UNITARIO -->
                    <div class="col-span-5">
                        <label class="block mb-1 text-[10px] font-bold text-noir/80 truncate">Precio (C$)</label>
                        ${esReg
                            ? `<input type="text" value="0.00 (Regalía)" readonly class="bg-amber-100/60 px-2 border border-amber-200 rounded-lg w-full h-8 font-bold text-amber-900 text-xs outline-none cursor-not-allowed">`
                            : `<input type="number" step="0.01" min="0" value="${precioEfectivo.toFixed(2)}" onfocus="this.select()" onchange="actualizarPrecioManualTicket('${item.uid}', this.value)" class="bg-rose-50/40 px-2 border border-rose-200 focus:border-rose-500 rounded-lg w-full h-8 font-bold text-noir text-xs outline-none transition-all">`
                        }
                    </div>

                    <!-- CANTIDAD (+ / -) -->
                    <div class="col-span-4">
                        <label class="block mb-1 text-[10px] font-bold text-noir/80">Cantidad</label>
                        <div class="flex items-center gap-1">
                            <button type="button" onclick="cambiarCantidadTicket('${item.uid}', -1)" class="flex justify-center items-center hover:bg-rose-50 border border-rose-200 rounded-lg w-7 sm:w-6 h-8 font-bold text-noir transition active:scale-95 cursor-pointer shrink-0">-</button>
                            <input type="number" min="1" max="${item.stockMax}" value="${item.cantidad}"
                                onchange="actualizarCantidadManualTicket('${item.uid}', this.value)"
                                class="bg-rose-50/40 border border-rose-200 rounded-lg w-8 sm:w-9 h-8 font-bold text-center text-noir text-xs outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <button type="button" onclick="cambiarCantidadTicket('${item.uid}', 1)" class="flex justify-center items-center ${esReg ? 'bg-amber-500 hover:bg-amber-600' : 'bg-rose-600 hover:bg-rose-700'} rounded-lg w-7 sm:w-6 h-8 font-bold text-white transition active:scale-95 cursor-pointer shrink-0">+</button>
                        </div>
                    </div>

                    <!-- BOTÓN QUITAR -->
                    <div class="col-span-3 flex justify-end">
                        <button type="button" onclick="confirmarEliminarDelTicket('${item.uid}')" title="Quitar del ticket"
                            class="flex justify-center items-center gap-1 bg-red-50 hover:bg-red-100 border border-red-200/80 px-2 rounded-lg w-full sm:w-auto h-8 font-bold text-red-600 text-[11px] transition-all active:scale-95 cursor-pointer">
                            <i class="ph-bold ph-trash text-[13px]"></i>
                            <span class="hidden sm:inline">Quitar</span>
                        </button>
                    </div>
                </div>
            </div>
        `;
    });

    const { subtotal, iva, total } = obtenerTotalesTicket();
    const equivUSD = total / TASA_CAMBIO_POS;
    const totalUnidadesTicket = ticketPOS.reduce((acc, it) => acc + (parseInt(it.cantidad) || 0), 0);

    if (lblSubtotal) lblSubtotal.textContent = `C$ ${subtotal.toFixed(2)}`;
    if (lblIva) lblIva.textContent = `C$ ${iva.toFixed(2)}`;
    if (lblTotal) lblTotal.textContent = `C$ ${total.toFixed(2)}`;
    if (lblTotalCordobas) lblTotalCordobas.textContent = `Equivalente: $${equivUSD.toFixed(2)} USD (T.C. ${TASA_CAMBIO_POS})`;
    actualizarBarraMovilPOS(totalUnidadesTicket, total);
    actualizarBarraMayoristaTicketPOS();

    evaluarPromosRegaliaPOS();
    calcularCambioPOS();
}

// ============================================================================
// 4. MODAL DE COBRO, SELECCIÓN DE MONEDA Y CÁLCULO DE CAMBIO
// ============================================================================
function abrirModalCobroPOS() {
    if (!validarCajaAbiertaPOS()) return;

    if (ticketPOS.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Ticket vacío',
            text: 'Selecciona al menos un perfume o variante del catálogo para proceder al cobro.',
            confirmButtonColor: '#e11d48'
        });
        return;
    }

    if (!validarTicketTieneVentaPaga()) return;

    const { total } = obtenerTotalesTicket();
    const equivUSD = total / TASA_CAMBIO_POS;

    const lblModalUSD = document.getElementById("modal-cobro-total-usd");
    const lblModalNIO = document.getElementById("modal-cobro-total-nio");
    const lblModalCli = document.getElementById("modal-cobro-cliente-lbl");
    const inputPago = document.getElementById("pos-monto-pago");
    const modal = document.getElementById("modalCobroPOS");

    const cliActual = obtenerClientePOSPorId(clienteSeleccionadoIdPOS);
    if (lblModalNIO) lblModalNIO.textContent = `C$ ${total.toFixed(2)}`;
    if (lblModalUSD) lblModalUSD.textContent = `Equivalente: $${equivUSD.toFixed(2)} USD (T.C. ${TASA_CAMBIO_POS.toFixed(2)})`;
    if (lblModalCli) lblModalCli.textContent = `Cliente: ${cliActual ? cliActual.nombre : 'Cliente General'}`;
    if (inputPago) inputPago.value = "";

    seleccionarMetodoPagoPOS('NIO');

    if (modal) {
        modal.classList.remove("hidden");
        setTimeout(() => {
            if (inputPago) inputPago.focus();
        }, 100);
    }
}

function cerrarModalCobroPOS() {
    const modal = document.getElementById("modalCobroPOS");
    if (modal) modal.classList.add("hidden");
}

function seleccionarMetodoPagoPOS(metodo) {
    if (metodo === 'TRANSFERENCIA') {
        Swal.fire({
            icon: 'info',
            title: 'Transferencia deshabilitada',
            text: 'El pago por transferencia se encuentra deshabilitado hasta nuevo aviso. Por favor selecciona Córdobas (C$) o Dólares ($).',
            confirmButtonColor: '#e11d48'
        });
        return;
    }

    monedaPagoPOS = metodo; // 'NIO' (por defecto) o 'USD'

    const btnUSD = document.getElementById("btn-metodo-usd");
    const btnNIO = document.getElementById("btn-metodo-nio");
    const lblPagaCon = document.getElementById("lbl-paga-con-pos");
    const inputPago = document.getElementById("pos-monto-pago");

    if (metodo === 'USD') {
        if (btnUSD) btnUSD.className = "py-2.5 px-2 rounded-xl text-xs font-bold bg-rose-600 text-white shadow-sm transition-all cursor-pointer flex flex-col items-center justify-center gap-1";
        if (btnNIO) btnNIO.className = "py-2.5 px-2 rounded-xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-800 hover:bg-rose-100 transition-all cursor-pointer flex flex-col items-center justify-center gap-1";
        if (lblPagaCon) lblPagaCon.textContent = "Paga con ($ USD):";
    } else {
        if (btnNIO) btnNIO.className = "py-2.5 px-2 rounded-xl text-xs font-bold bg-rose-600 text-white shadow-sm transition-all cursor-pointer flex flex-col items-center justify-center gap-1";
        if (btnUSD) btnUSD.className = "py-2.5 px-2 rounded-xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-800 hover:bg-rose-100 transition-all cursor-pointer flex flex-col items-center justify-center gap-1";
        if (lblPagaCon) lblPagaCon.textContent = "Paga con (C$):";
    }

    if (inputPago) {
        inputPago.value = "";
        inputPago.focus();
    }
    calcularCambioPOS();
}

function calcularCambioPOS() {
    const inputPago = document.getElementById("pos-monto-pago");
    const lblCambio = document.getElementById("pos-monto-cambio");
    const lblSecundario = document.getElementById("lbl-cambio-secundario");
    if (!lblCambio) return;

    const { total } = obtenerTotalesTicket();
    const montoPago = inputPago ? (parseFloat(inputPago.value) || 0) : 0;

    if (total <= 0 || montoPago <= 0) {
        lblCambio.textContent = "C$ 0.00";
        if (lblSecundario) lblSecundario.textContent = "";
        lblCambio.className = "text-emerald-700 text-lg font-black";
        return;
    }

    if (monedaPagoPOS === 'USD') {
        const totalUSD = total / TASA_CAMBIO_POS;
        const cambioUSD = montoPago - totalUSD;
        if (cambioUSD >= -0.001) {
            const cambioNIO = cambioUSD * TASA_CAMBIO_POS;
            lblCambio.textContent = `C$ ${cambioNIO.toFixed(2)}`;
            if (lblSecundario) lblSecundario.textContent = `ó $${cambioUSD.toFixed(2)} USD`;
            lblCambio.className = "text-emerald-700 text-lg font-black";
        } else {
            lblCambio.textContent = `Faltan $${Math.abs(cambioUSD).toFixed(2)} USD`;
            if (lblSecundario) lblSecundario.textContent = `(≈ C$ ${(Math.abs(cambioUSD) * TASA_CAMBIO_POS).toFixed(2)})`;
            lblCambio.className = "text-red-600 text-xs font-bold";
        }
    } else {
        const cambioNIO = montoPago - total;
        if (cambioNIO >= 0) {
            const cambioEquivUSD = cambioNIO / TASA_CAMBIO_POS;
            lblCambio.textContent = `C$ ${cambioNIO.toFixed(2)}`;
            if (lblSecundario) lblSecundario.textContent = `≈ $${cambioEquivUSD.toFixed(2)} USD`;
            lblCambio.className = "text-emerald-700 text-lg font-black";
        } else {
            lblCambio.textContent = `Faltan C$ ${Math.abs(cambioNIO).toFixed(2)}`;
            if (lblSecundario) lblSecundario.textContent = "";
            lblCambio.className = "text-red-600 text-xs font-bold";
        }
    }
}

let cobroEnProcesoPOS = false;

async function procesarCobroPOS() {
    if (cobroEnProcesoPOS) {
        console.warn("Cobro ya en proceso, ignorando doble clic.");
        return;
    }

    if (ticketPOS.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Ticket vacío',
            text: 'Selecciona al menos un perfume o variante del catálogo para cobrar.',
            confirmButtonColor: '#e11d48'
        });
        return;
    }

    if (!validarTicketTieneVentaPaga()) return;

    const { subtotal, iva, total } = obtenerTotalesTicket();
    const inputPago = document.getElementById("pos-monto-pago");
    const montoPagoIngresado = inputPago ? (parseFloat(inputPago.value) || 0) : 0;

    let montoRecibidoCordobas = 0;

    if (monedaPagoPOS === 'USD') {
        const totalUSD = total / TASA_CAMBIO_POS;
        if (montoPagoIngresado + 0.009 < totalUSD) {
            Swal.fire({
                icon: 'warning',
                title: 'Monto insuficiente',
                text: `El total a cobrar es $${totalUSD.toFixed(2)} USD (C$ ${total.toFixed(2)}). Ingresa un monto en dólares igual o mayor.`,
                confirmButtonColor: '#e11d48'
            });
            return;
        }
        montoRecibidoCordobas = montoPagoIngresado * TASA_CAMBIO_POS;
    } else {
        if (montoPagoIngresado < total) {
            Swal.fire({
                icon: 'warning',
                title: 'Monto insuficiente',
                text: `El total a cobrar es C$ ${total.toFixed(2)}. Ingresa un monto en córdobas igual o mayor.`,
                confirmButtonColor: '#e11d48'
            });
            return;
        }
        montoRecibidoCordobas = montoPagoIngresado;
    }

    // Bloquear inmediatamente para impedir doble clic
    cobroEnProcesoPOS = true;
    const btnCobrar = document.querySelector('#modalCobroPOS button[onclick*="procesarCobroPOS"]');
    if (btnCobrar) {
        btnCobrar.disabled = true;
        btnCobrar.classList.add('opacity-60', 'cursor-not-allowed');
        btnCobrar.innerHTML = `<i class="ph-bold ph-spinner animate-spin text-sm"></i> <span>Facturando...</span>`;
    }

    try {
        const datos = new FormData();
        datos.append("accion", "procesar_venta");
        datos.append("tipo_venta", "CONTADO");
        datos.append("cliente_id", String(clienteSeleccionadoIdPOS || 1));
        datos.append("subtotal", subtotal.toFixed(2));
        datos.append("iva", iva.toFixed(2));
        datos.append("total", total.toFixed(2));
        datos.append("moneda_pago", monedaPagoPOS);
        datos.append("monto_recibido", montoRecibidoCordobas.toFixed(2));
        const tieneMayorista = ticketPOS.some(i => i.tipo_precio === 'MAYORISTA');
        datos.append("es_mayorista", (modoMayoristaActivo || tieneMayorista) ? "1" : "0");
        datos.append("carrito", JSON.stringify(ticketPOS));

        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_pos.php`, {
            method: "POST",
            body: datos
        });
        const data = await res.json();

        if (data.status === "success") {
            cerrarModalCobroPOS();
            const copiaItems = [...ticketPOS];
            ticketPOS = []; // Vaciar inmediatamente el ticket para evitar cualquier duplicación

            imprimirFacturaPOS(data, copiaItems, subtotal, total, montoPagoIngresado, monedaPagoPOS);

            const cambioNIO = parseFloat(data.cambio || 0);
            const cambioUSD = cambioNIO / TASA_CAMBIO_POS;
            const textoCambio = (monedaPagoPOS === 'USD')
                ? `C$ ${cambioNIO.toFixed(2)} (ó $${cambioUSD.toFixed(2)} USD)`
                : `C$ ${cambioNIO.toFixed(2)}`;

            await Swal.fire({
                icon: 'success',
                title: '¡Venta Completada!',
                html: `Factura: <b>${data.factura}</b><br>Total: <b>C$ ${total.toFixed(2)}</b><br>Cambio: <b>${textoCambio}</b>`,
                confirmButtonColor: '#e11d48'
            });

            window.location.reload();
        } else {
            cobroEnProcesoPOS = false;
            if (btnCobrar) {
                btnCobrar.disabled = false;
                btnCobrar.classList.remove('opacity-60', 'cursor-not-allowed');
                btnCobrar.innerHTML = `<i class="ph-bold ph-printer text-sm"></i> <span>Facturar e Imprimir</span>`;
            }
            Swal.fire({
                icon: 'error',
                title: 'No se pudo procesar la venta',
                text: data.message || 'Ocurrió un error al guardar la factura.',
                confirmButtonColor: '#e11d48'
            });
        }
    } catch (error) {
        cobroEnProcesoPOS = false;
        if (btnCobrar) {
            btnCobrar.disabled = false;
            btnCobrar.classList.remove('opacity-60', 'cursor-not-allowed');
            btnCobrar.innerHTML = `<i class="ph-bold ph-printer text-sm"></i> <span>Facturar e Imprimir</span>`;
        }
        console.error(error);
        Swal.fire({
            icon: 'error',
            title: 'Error de conexión',
            text: 'No se pudo comunicar con el servidor.',
            confirmButtonColor: '#e11d48'
        });
    }
}

// ============================================================================
// 5. IMPRESIÓN DE TICKET / FACTURA POS
// ============================================================================
function imprimirFacturaPOS(dataVenta, items, subtotal, total, montoOriginal, moneda) {
    const rutaLogo = `${window.APP_BASE || ''}/assets/img/garagon_logo_formal_corners.png`;
    const ahora = new Date();
    const fechaStr = ahora.toISOString().split('T')[0];
    const horaStr = ahora.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });

    let filasProductos = "";
    items.forEach(i => {
        const esReg = esItemRegaliaPOS(i);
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

    const esCredito = (dataVenta.tipo_venta === 'CREDITO');
    const clienteNombre = dataVenta.cliente_nombre || 'Cliente General';
    const cambioNIO = parseFloat(dataVenta.cambio || 0);
    const primaNIO = parseFloat(dataVenta.prima || 0);
    const saldoPendNIO = parseFloat(dataVenta.saldo_pendiente || 0);
    const fechaProxPago = dataVenta.fecha_proximo_pago || 'Flexible';

    const pagoTexto = moneda === 'USD'
        ? `$${montoOriginal.toFixed(2)} USD (≈ C$ ${(montoOriginal * TASA_CAMBIO_POS).toFixed(2)})`
        : `C$ ${montoOriginal.toFixed(2)}`;
    const cambioTexto = moneda === 'USD'
        ? `C$ ${cambioNIO.toFixed(2)} (ó $${(cambioNIO / TASA_CAMBIO_POS).toFixed(2)} USD)`
        : `C$ ${cambioNIO.toFixed(2)}`;

    const bloquePagoHtml = esCredito ? `
        <div style="display:flex; justify-content:space-between; font-size:9.5px;">
            <span>Prima / Abono Inicial:</span><b>C$ ${primaNIO.toFixed(2)}</b>
        </div>
        <div style="display:flex; justify-content:space-between; font-size:11px; font-weight:900; margin-top:2px;">
            <span>SALDO PENDIENTE:</span><span>C$ ${saldoPendNIO.toFixed(2)}</span>
        </div>
        <div style="display:flex; justify-content:space-between; font-size:9px; color:#374151; margin-top:2px;">
            <span>Próxima fecha de pago:</span><b>${fechaProxPago}</b>
        </div>
        <div style="margin-top: 18px; border-top: 1px solid #111827; padding-top: 3px; text-align: center; font-size: 8.5px; color: #374151;">
            Firma de recibido (${clienteNombre})
        </div>
    ` : `
        <div style="display:flex; justify-content:space-between; font-size:9.5px;">
            <span>Paga con (${moneda}):</span><b>${pagoTexto}</b>
        </div>
        <div style="display:flex; justify-content:space-between; font-size:10px; font-weight:800;">
            <span>Cambio:</span><span>${cambioTexto}</span>
        </div>
    `;

    const ventana = window.open('', '_blank');
    if (!ventana) return;

    ventana.document.write(`
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>Factura ${dataVenta.factura}</title>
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
                        <div style="font-size: 10.5px; font-weight: 900;">${esCredito ? 'COMPROBANTE DE VENTA AL CRÉDITO' : 'FACTURA DE VENTA'}</div>
                        <div style="font-size: 11px; font-weight: 800;">${dataVenta.factura}</div>
                        <div style="font-size: 8.5px; color: #4b5563;">Fecha: ${fechaStr} · Hora: ${horaStr}</div>
                        <div style="font-size: 9px; font-weight: 700; color: #111827; margin-top: 2px;">Cliente: ${clienteNombre}</div>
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
                        <span>Subtotal:</span><b>C$ ${subtotal.toFixed(2)}</b>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:900; margin-top:3px;">
                        <span>TOTAL CÓRDOBAS:</span><span>C$ ${total.toFixed(2)}</span>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size:9.5px; font-weight:700; color:#4b5563;">
                        <span>EQUIVALENTE USD:</span><span>$${(total / TASA_CAMBIO_POS).toFixed(2)} USD (T.C. ${TASA_CAMBIO_POS.toFixed(2)})</span>
                    </div>
                    <div class="line-dashed"></div>
                    ${bloquePagoHtml}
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
}

// ============================================================================
// 6. CLIENTES Y VENTA AL CRÉDITO / FIADO EN POS
// ============================================================================
function obtenerClientePOSPorId(id) {
    const cid = parseInt(id) || 1;
    return clientesPOS.find(c => parseInt(c.id) === cid) || null;
}

function seleccionarClientePOS(clienteId) {
    clienteSeleccionadoIdPOS = parseInt(clienteId) || 1;
    const cli = obtenerClientePOSPorId(clienteSeleccionadoIdPOS);
    const pill = document.getElementById("pos-cliente-info-pill");

    if (pill) {
        if (!cli || cli.id === 1) {
            pill.classList.add("hidden");
            pill.innerHTML = "";
        } else {
            const badgeCred = cli.permite_credito
                ? `<span class="font-bold text-emerald-700"><i class="ph-bold ph-check-circle"></i> Crédito activo (${cli.dia_pago_texto})</span>`
                : `<span class="font-semibold text-zinc-500">Solo contado</span>`;
            const deudaTxt = cli.deuda_actual > 0
                ? `<span class="font-extrabold text-amber-800">Debe: C$ ${cli.deuda_actual.toFixed(2)}</span>`
                : `<span class="text-emerald-700 font-bold">Sin deuda</span>`;

            pill.innerHTML = `${badgeCred} ${deudaTxt}`;
            pill.classList.remove("hidden");
        }
    }

    // Actualizar beneficio mayorista de 2 meses del cliente, catálogo y tarifas del ticket
    actualizarPillMayoristaClientePOS();
    recalcularTarifasMayoristaPOS(true);
    renderizarCatalogoPOS();
    renderizarTicketPOS();
}

function abrirModalClienteRapidoPOS() {
    const modal = document.getElementById("modalClienteRapidoPOS");
    const form = document.getElementById("form-cliente-rapido-pos");
    if (form) form.reset();
    document.getElementById("rap_cli_cred_opts")?.classList.add("hidden");
    document.getElementById("rap_cli_dia_custom")?.classList.add("hidden");

    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
        setTimeout(() => document.getElementById("rap_cli_nombre")?.focus(), 80);
    }
}

function cerrarModalClienteRapidoPOS() {
    const modal = document.getElementById("modalClienteRapidoPOS");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

document.getElementById("form-cliente-rapido-pos")?.addEventListener("submit", async function (e) {
    e.preventDefault();
    const btn = document.getElementById("btn-guardar-cli-rapido");
    if (btn) {
        btn.disabled = true;
        btn.textContent = "Guardando...";
    }

    try {
        const fd = new FormData(this);
        fd.append("accion", "guardar");
        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_clientes.php`, { method: "POST", body: fd });
        const data = await res.json();

        if (data.status === "success" && data.cliente) {
            const nuevo = data.cliente;
            clientesPOS.push(nuevo);

            // Agregar al select del POS y seleccionarlo
            const sel = document.getElementById("pos-cliente-select");
            if (sel) {
                const opt = document.createElement("option");
                opt.value = nuevo.id;
                opt.textContent = nuevo.nombre + (nuevo.permite_credito ? " ★ Crédito" : "");
                sel.appendChild(opt);
                sel.value = String(nuevo.id);
            }
            seleccionarClientePOS(nuevo.id);
            cerrarModalClienteRapidoPOS();

            Swal.fire({
                toast: true,
                position: "top-end",
                icon: "success",
                title: `Cliente "${nuevo.nombre}" seleccionado`,
                showConfirmButton: false,
                timer: 2000
            });
        } else {
            Swal.fire({ icon: "error", title: "Error", text: data.message || "No se pudo registrar.", confirmButtonColor: "#e11d48" });
        }
    } catch (err) {
        Swal.fire({ icon: "error", title: "Error", text: "No se pudo conectar con el servidor.", confirmButtonColor: "#e11d48" });
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.textContent = "Guardar y Seleccionar";
        }
    }
});

function abrirModalCreditoPOS() {
    if (!validarCajaAbiertaPOS()) return;

    if (ticketPOS.length === 0) {
        Swal.fire({
            icon: "warning",
            title: "Ticket vacío",
            text: "Agrega al menos un perfume al ticket antes de registrar una venta al crédito.",
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    if (!validarTicketTieneVentaPaga()) return;

    const clientesCredito = clientesPOS.filter(c => c.permite_credito && c.id !== 1);
    if (clientesCredito.length === 0) {
        Swal.fire({
            icon: "info",
            title: "Sin clientes con crédito habilitado",
            html: "Aún no hay clientes autorizados para ventas al crédito.<br>Un administrador puede habilitar el crédito en el módulo de <b>Clientes</b> o con el botón <b>+</b> de cliente rápido.",
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    const selCred = document.getElementById("cred-pos-cliente");
    if (selCred) {
        selCred.innerHTML = `<option value="">— Selecciona un cliente autorizado —</option>`;
        clientesCredito.forEach(c => {
            const opt = document.createElement("option");
            opt.value = c.id;
            opt.textContent = `${c.nombre}${c.deuda_actual > 0 ? ` (Debe C$ ${c.deuda_actual.toFixed(2)})` : ''}`;
            selCred.appendChild(opt);
        });

        // Preseleccionar si el cliente actual del ticket ya tiene crédito
        const actual = obtenerClientePOSPorId(clienteSeleccionadoIdPOS);
        if (actual && actual.permite_credito && actual.id !== 1) {
            selCred.value = String(actual.id);
        }
    }

    const { total } = obtenerTotalesTicket();
    document.getElementById("cred-pos-total-nio").textContent = `C$ ${total.toFixed(2)}`;
    document.getElementById("cred-pos-total-usd").textContent = `≈ $${(total / TASA_CAMBIO_POS).toFixed(2)} USD (T.C. ${TASA_CAMBIO_POS.toFixed(2)})`;
    document.getElementById("cred-pos-prima").value = "";
    document.getElementById("cred-pos-notas").value = "";

    seleccionarMonedaPrimaPOS("NIO");
    actualizarInfoClienteModalCredito();
    calcularSaldoCreditoPOS();

    const modal = document.getElementById("modalCreditoPOS");
    if (modal) {
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    }
}

function cerrarModalCreditoPOS() {
    const modal = document.getElementById("modalCreditoPOS");
    if (modal) {
        modal.classList.add("hidden");
        modal.classList.remove("flex");
    }
}

function actualizarInfoClienteModalCredito() {
    const selCred = document.getElementById("cred-pos-cliente");
    const box = document.getElementById("cred-pos-cliente-resumen");
    const inpFecha = document.getElementById("cred-pos-fecha-pago");
    const bloqueFecha = document.getElementById("cred-pos-bloque-fecha");
    const bloqueFlexible = document.getElementById("cred-pos-bloque-flexible");
    const badgeDiaFijo = document.getElementById("cred-pos-dia-fijo-badge");

    const cliId = parseInt(selCred?.value || 0);
    const cli = obtenerClientePOSPorId(cliId);

    if (!cli || !box) {
        if (box) box.classList.add("hidden");
        if (bloqueFecha) bloqueFecha.classList.add("hidden");
        if (bloqueFlexible) bloqueFlexible.classList.add("hidden");
        if (inpFecha) inpFecha.value = "";
        return;
    }

    // Sincronizar con el select del ticket (recalcula tarifas mayoristas por historial de 2 meses)
    clienteSeleccionadoIdPOS = cli.id;
    const selTicket = document.getElementById("pos-cliente-select");
    if (selTicket) selTicket.value = String(cli.id);
    seleccionarClientePOS(cli.id);

    // Refrescar totales del modal de crédito tras recalcular tarifas mayoristas
    const { total: totalCredActual } = obtenerTotalesTicket();
    const lblCredNio = document.getElementById("cred-pos-total-nio");
    const lblCredUsd = document.getElementById("cred-pos-total-usd");
    if (lblCredNio) lblCredNio.textContent = `C$ ${totalCredActual.toFixed(2)}`;
    if (lblCredUsd) lblCredUsd.textContent = `≈ $${(totalCredActual / TASA_CAMBIO_POS).toFixed(2)} USD (T.C. ${TASA_CAMBIO_POS.toFixed(2)})`;
    calcularSaldoCreditoPOS();

    const topeTxt = cli.limite_credito !== null
        ? `Tope: <b>C$ ${cli.limite_credito.toFixed(2)}</b> (Disp: <b>C$ ${Math.max(0, cli.limite_credito - cli.deuda_actual).toFixed(2)}</b>)`
        : `Tope: <b>Sin límite</b>`;

    box.innerHTML = `
        <span>Deuda actual: <b>C$ ${cli.deuda_actual.toFixed(2)}</b></span>
        <span>${topeTxt}</span>
        <span>Pago: <b>${cli.dia_pago_texto}</b></span>
    `;
    box.classList.remove("hidden");

    const esFlexible = ((cli.tipo_dia_pago || 'FLEXIBLE').toUpperCase() === 'FLEXIBLE');
    if (esFlexible) {
        if (bloqueFecha) bloqueFecha.classList.add("hidden");
        if (bloqueFlexible) bloqueFlexible.classList.remove("hidden");
        if (inpFecha) inpFecha.value = "";
    } else {
        if (bloqueFlexible) bloqueFlexible.classList.add("hidden");
        if (bloqueFecha) bloqueFecha.classList.remove("hidden");
        if (badgeDiaFijo) badgeDiaFijo.textContent = cli.dia_pago_texto || "Día fijo";
        if (inpFecha) inpFecha.value = cli.fecha_pago_sugerida || "";
    }
}

function seleccionarMonedaPrimaPOS(moneda) {
    monedaPrimaPOS = moneda === "USD" ? "USD" : "NIO";
    const btnNio = document.getElementById("btn-cred-moneda-nio");
    const btnUsd = document.getElementById("btn-cred-moneda-usd");
    if (btnNio && btnUsd) {
        if (monedaPrimaPOS === "USD") {
            btnUsd.className = "px-2 py-0.5 rounded-md bg-rose-600 text-white cursor-pointer";
            btnNio.className = "px-2 py-0.5 rounded-md text-rose-800 cursor-pointer";
        } else {
            btnNio.className = "px-2 py-0.5 rounded-md bg-rose-600 text-white cursor-pointer";
            btnUsd.className = "px-2 py-0.5 rounded-md text-rose-800 cursor-pointer";
        }
    }
    calcularSaldoCreditoPOS();
}

function calcularSaldoCreditoPOS() {
    const { total } = obtenerTotalesTicket();
    const raw = parseFloat(document.getElementById("cred-pos-prima")?.value || 0) || 0;
    const primaNIO = monedaPrimaPOS === "USD" ? (raw * TASA_CAMBIO_POS) : raw;
    const saldo = Math.max(0, total - primaNIO);
    const lbl = document.getElementById("cred-pos-saldo-pendiente");

    if (lbl) {
        if (primaNIO >= total && total > 0) {
            lbl.textContent = "Cubre el total (usar Contado)";
            lbl.className = "font-bold text-xs text-red-600";
        } else {
            lbl.textContent = `C$ ${saldo.toFixed(2)}`;
            lbl.className = "font-serif font-black text-lg text-amber-700";
        }
    }
}

function fijarFechaPagoRapidaPOS(diaObjetivo) {
    const inpFecha = document.getElementById("cred-pos-fecha-pago");
    if (!inpFecha) return;
    if (!diaObjetivo) {
        inpFecha.value = "";
        return;
    }

    const hoy = new Date();
    let anio = hoy.getFullYear();
    let mes = hoy.getMonth(); // 0-indexed
    const diasMesActual = new Date(anio, mes + 1, 0).getDate();
    let diaEfectivo = Math.min(diaObjetivo, diasMesActual);

    if (hoy.getDate() >= diaEfectivo) {
        mes += 1;
        if (mes > 11) {
            mes = 0;
            anio += 1;
        }
        const diasMesSig = new Date(anio, mes + 1, 0).getDate();
        diaEfectivo = Math.min(diaObjetivo, diasMesSig);
    }

    const mm = String(mes + 1).padStart(2, "0");
    const dd = String(diaEfectivo).padStart(2, "0");
    inpFecha.value = `${anio}-${mm}-${dd}`;
}

async function procesarCreditoPOS() {
    if (cobroEnProcesoPOS) return;
    if (ticketPOS.length === 0) return;
    if (!validarTicketTieneVentaPaga()) return;

    const cliId = parseInt(document.getElementById("cred-pos-cliente")?.value || 0);
    const cli = obtenerClientePOSPorId(cliId);
    if (!cli || !cli.permite_credito || cli.id === 1) {
        Swal.fire({
            icon: "warning",
            title: "Selecciona un cliente",
            text: "Debes seleccionar un cliente autorizado para registrar una venta al crédito.",
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    const { subtotal, iva, total } = obtenerTotalesTicket();
    const primaOriginal = parseFloat(document.getElementById("cred-pos-prima")?.value || 0) || 0;
    const primaNIO = monedaPrimaPOS === "USD" ? (primaOriginal * TASA_CAMBIO_POS) : primaOriginal;

    if (primaOriginal < 0) {
        Swal.fire({ icon: "warning", title: "Prima inválida", text: "La prima inicial no puede ser negativa.", confirmButtonColor: "#e11d48" });
        return;
    }
    if (primaNIO + 0.009 >= total) {
        Swal.fire({
            icon: "info",
            title: "Pago completo detectado",
            text: "La prima ingresada cubre todo el ticket. Usa el botón 'Cobrar Contado' para facturarla como pagada.",
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    const saldoNuevo = total - primaNIO;
    if (cli.limite_credito !== null && (cli.deuda_actual + saldoNuevo) > (cli.limite_credito + 0.009)) {
        const disp = Math.max(0, cli.limite_credito - cli.deuda_actual);
        Swal.fire({
            icon: "warning",
            title: "Tope de crédito excedido",
            html: `El cliente <b>${cli.nombre}</b> tiene un tope de <b>C$ ${cli.limite_credito.toFixed(2)}</b>.<br>Deuda actual: <b>C$ ${cli.deuda_actual.toFixed(2)}</b> · Disponible: <b>C$ ${disp.toFixed(2)}</b>.`,
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    const esFlexible = ((cli.tipo_dia_pago || 'FLEXIBLE').toUpperCase() === 'FLEXIBLE');
    const fechaProx = esFlexible ? "" : (document.getElementById("cred-pos-fecha-pago")?.value || "");
    const notas = (document.getElementById("cred-pos-notas")?.value || "").trim();

    cobroEnProcesoPOS = true;
    const btn = document.getElementById("btn-confirmar-credito-pos");
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin text-sm"></i> <span>Registrando...</span>`;
    }

    try {
        const datos = new FormData();
        datos.append("accion", "procesar_venta");
        datos.append("tipo_venta", "CREDITO");
        datos.append("cliente_id", String(cli.id));
        datos.append("subtotal", subtotal.toFixed(2));
        datos.append("iva", iva.toFixed(2));
        datos.append("total", total.toFixed(2));
        datos.append("moneda_pago", monedaPrimaPOS);
        datos.append("prima_inicial", primaNIO.toFixed(2));
        datos.append("prima_original", primaOriginal.toFixed(2));
        datos.append("fecha_proximo_pago", fechaProx);
        datos.append("notas", notas);
        const tieneMayorista = ticketPOS.some(i => i.tipo_precio === 'MAYORISTA');
        datos.append("es_mayorista", (modoMayoristaActivo || tieneMayorista) ? "1" : "0");
        datos.append("carrito", JSON.stringify(ticketPOS));

        const res = await fetch(`${window.APP_BASE || ''}/controllers/crud_pos.php`, { method: "POST", body: datos });
        const data = await res.json();

        if (data.status === "success") {
            cerrarModalCreditoPOS();
            const copiaItems = [...ticketPOS];
            ticketPOS = [];

            imprimirFacturaPOS(data, copiaItems, subtotal, total, primaOriginal, monedaPrimaPOS);

            await Swal.fire({
                icon: "success",
                title: "¡Venta al Crédito Registrada!",
                html: `Factura: <b>${data.factura}</b><br>Cliente: <b>${data.cliente_nombre}</b><br>Total: <b>C$ ${total.toFixed(2)}</b> · Prima: <b>C$ ${parseFloat(data.prima || 0).toFixed(2)}</b><br>Saldo Pendiente: <b class="text-rose-700">C$ ${parseFloat(data.saldo_pendiente || 0).toFixed(2)}</b>`,
                confirmButtonColor: "#e11d48"
            });

            window.location.reload();
        } else {
            cobroEnProcesoPOS = false;
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = `<i class="ph-bold ph-printer text-sm text-amber-300"></i> <span>Registrar Fiado e Imprimir</span>`;
            }
            Swal.fire({ icon: "error", title: "No se pudo registrar", text: data.message || "Error al guardar crédito.", confirmButtonColor: "#e11d48" });
        }
    } catch (err) {
        cobroEnProcesoPOS = false;
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = `<i class="ph-bold ph-printer text-sm text-amber-300"></i> <span>Registrar Fiado e Imprimir</span>`;
        }
        Swal.fire({ icon: "error", title: "Error de conexión", text: "No se pudo comunicar con el servidor.", confirmButtonColor: "#e11d48" });
    }
}

// ============================================================================
// 7. REGALÍAS MANUALES EN TICKET Y PROMOCIONES "COMPRA X -> LLEVA Y GRATIS"
// ============================================================================
function normalizarTextoBusqPOS(txt) {
    return String(txt || "")
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .trim();
}

function abrirModalRegaliaPOS() {
    if (!esAdminPOS) return;
    if (!validarCajaAbiertaPOS()) return;

    const modal = document.getElementById("modalRegaliaPOS");
    const inpBuscar = document.getElementById("pos-reg-buscar");
    const inpArt = document.getElementById("pos-reg-articulo");
    const inpCant = document.getElementById("pos-reg-cantidad");
    const inpMotivo = document.getElementById("pos-reg-motivo");
    const boxSel = document.getElementById("pos-reg-seleccionado");
    const btnLimpiar = document.getElementById("btn-limpiar-buscar-reg");
    if (!modal) return;

    if (inpBuscar) inpBuscar.value = "";
    if (inpArt) inpArt.value = "";
    if (inpCant) {
        inpCant.value = "1";
        inpCant.max = "";
    }
    if (inpMotivo) inpMotivo.value = "";
    if (boxSel) {
        boxSel.innerHTML = "";
        boxSel.classList.add("hidden");
    }
    if (btnLimpiar) btnLimpiar.classList.add("hidden");

    renderizarListaVisualRegaliaPOS("");
    abrirListaRegaliaPOS();

    modal.classList.remove("hidden");
    modal.classList.add("flex");
    setTimeout(() => inpBuscar?.focus(), 80);
}

function cerrarModalRegaliaPOS() {
    const modal = document.getElementById("modalRegaliaPOS");
    if (!modal) return;
    modal.classList.add("hidden");
    modal.classList.remove("flex");
}

function abrirListaRegaliaPOS() {
    const lista = document.getElementById("pos-reg-lista-visual");
    const inpBuscar = document.getElementById("pos-reg-buscar");
    if (!lista) return;
    renderizarListaVisualRegaliaPOS(inpBuscar ? inpBuscar.value : "");
    lista.classList.remove("hidden");
}

function limpiarBusquedaRegaliaPOS() {
    const inpBuscar = document.getElementById("pos-reg-buscar");
    if (inpBuscar) {
        inpBuscar.value = "";
        inpBuscar.focus();
    }
    filtrarOpcionesRegaliaPOS("");
}

function filtrarOpcionesRegaliaPOS(texto) {
    const btnLimpiar = document.getElementById("btn-limpiar-buscar-reg");
    if (btnLimpiar) {
        btnLimpiar.classList.toggle("hidden", !String(texto || "").trim());
    }
    renderizarListaVisualRegaliaPOS(texto);
    const lista = document.getElementById("pos-reg-lista-visual");
    if (lista) lista.classList.remove("hidden");
}

function renderizarListaVisualRegaliaPOS(texto) {
    const lista = document.getElementById("pos-reg-lista-visual");
    const keySeleccionada = document.getElementById("pos-reg-articulo")?.value || "";
    if (!lista) return;

    const q = normalizarTextoBusqPOS(texto);
    const filtrados = articulosRegaliaPOS.filter(art => {
        if (!q) return true;
        const blob = normalizarTextoBusqPOS(`${art.nombre || ""} ${art.sku || ""} ${art.categoria || ""} ${art.variante_nombre || ""}`);
        return blob.includes(q);
    });

    if (filtrados.length === 0) {
        lista.innerHTML = `
            <div class="py-8 px-4 text-center text-rose-400 italic text-xs">
                <i class="ph-duotone ph-magnifying-glass text-2xl block mx-auto mb-1"></i>
                No se encontraron perfumes o muestras con "${String(texto || "").replace(/</g, "&lt;")}".
            </div>
        `;
        return;
    }

    const muestras = filtrados.filter(a => a.es_muestra);
    const normales = filtrados.filter(a => !a.es_muestra);

    const construirGrupo = (titulo, icono, items) => {
        if (items.length === 0) return "";
        let html = `
            <div class="sticky top-0 z-10 px-3 py-1.5 bg-amber-50/95 backdrop-blur-xs border-b border-amber-100 text-[10px] font-black uppercase tracking-wider text-amber-900 flex items-center gap-1.5">
                <i class="ph-bold ${icono} text-amber-600"></i>
                <span>${titulo} (${items.length})</span>
            </div>
        `;
        items.forEach(art => {
            const usado = cantidadEnTicketParaArticulo(art.producto_id, art.variante_id);
            const disp = Math.max(0, art.stock - usado);
            const agotado = disp <= 0;
            const seleccionado = keySeleccionada === art.key;
            const badge = art.es_muestra
                ? `<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[9px] font-bold uppercase">Muestra</span>`
                : (art.variante_id
                    ? `<span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 text-[9px] font-bold uppercase">Variante</span>`
                    : `<span class="px-1.5 py-0.5 rounded bg-zinc-100 text-zinc-600 text-[9px] font-semibold uppercase">Perfume</span>`);

            const imgHtml = art.imagen
                ? `<img src="${art.imagen}" alt="${art.nombre}" class="w-full h-full object-cover" onerror="this.style.display='none'">`
                : `<i class="ph-duotone ph-spray-bottle text-rose-400 text-lg"></i>`;

            html += `
                <button
                    type="button"
                    ${agotado ? "disabled" : `onclick="seleccionarArticuloRegaliaPOS('${art.key}')"`}
                    class="w-full text-left px-3 py-2.5 flex items-center gap-3 transition-all ${agotado ? "opacity-45 cursor-not-allowed bg-zinc-50" : (seleccionado ? "bg-emerald-50/80 hover:bg-emerald-50 cursor-pointer" : "hover:bg-amber-50/60 cursor-pointer")}"
                >
                    <div class="w-11 h-11 rounded-xl bg-rose-50 border border-rose-200/70 flex items-center justify-center overflow-hidden shrink-0">
                        ${imgHtml}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-bold text-noir text-xs truncate">${art.nombre}</span>
                            ${badge}
                        </div>
                        <span class="text-[10px] text-zinc-500 block mt-0.5">SKU: ${art.sku || "S/N"} · ${art.categoria || "General"}</span>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold ${agotado ? "bg-red-100 text-red-700" : "bg-emerald-100 text-emerald-800"}">
                            ${agotado ? "Agotado" : `Disp: ${disp}`}
                        </span>
                    </div>
                </button>
            `;
        });
        return html;
    };

    lista.innerHTML =
        construirGrupo("Muestras / Categoría Regalías", "ph-gift", muestras) +
        construirGrupo("Perfumes y Variantes", "ph-sparkle", normales);
}

function seleccionarArticuloRegaliaPOS(key) {
    const art = articulosRegaliaPOS.find(a => a.key === key);
    if (!art) return;

    const inpArt = document.getElementById("pos-reg-articulo");
    const boxSel = document.getElementById("pos-reg-seleccionado");
    const lista = document.getElementById("pos-reg-lista-visual");
    const inpCant = document.getElementById("pos-reg-cantidad");

    if (inpArt) inpArt.value = art.key;

    const usado = cantidadEnTicketParaArticulo(art.producto_id, art.variante_id);
    const disp = Math.max(0, art.stock - usado);

    if (inpCant) {
        inpCant.max = String(Math.max(1, disp));
        if (parseInt(inpCant.value || "1", 10) > disp) {
            inpCant.value = String(Math.max(1, disp));
        }
    }

    if (boxSel) {
        const imgHtml = art.imagen
            ? `<img src="${art.imagen}" alt="${art.nombre}" class="w-full h-full object-cover" onerror="this.style.display='none'">`
            : `<i class="ph-duotone ph-gift text-emerald-600 text-lg"></i>`;
        boxSel.innerHTML = `
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-11 h-11 rounded-xl bg-white border border-emerald-200 flex items-center justify-center overflow-hidden shrink-0">
                    ${imgHtml}
                </div>
                <div class="min-w-0">
                    <span class="text-[9px] font-black uppercase tracking-wider text-emerald-700 block">Seleccionado para regalar</span>
                    <span class="font-bold text-noir text-xs block truncate">${art.nombre}</span>
                    <span class="text-[10px] text-emerald-800 font-semibold">SKU: ${art.sku || "S/N"} · Stock disponible: ${disp} ud(s)</span>
                </div>
            </div>
            <button type="button" onclick="limpiarSeleccionRegaliaPOS()" class="shrink-0 px-2.5 py-1 rounded-lg bg-white hover:bg-emerald-100 border border-emerald-300 text-emerald-800 font-bold text-[10px] cursor-pointer">
                Cambiar
            </button>
        `;
        boxSel.classList.remove("hidden");
    }

    if (lista) lista.classList.add("hidden");
}

function limpiarSeleccionRegaliaPOS() {
    const inpArt = document.getElementById("pos-reg-articulo");
    const boxSel = document.getElementById("pos-reg-seleccionado");
    const inpBuscar = document.getElementById("pos-reg-buscar");
    if (inpArt) inpArt.value = "";
    if (boxSel) {
        boxSel.innerHTML = "";
        boxSel.classList.add("hidden");
    }
    abrirListaRegaliaPOS();
    inpBuscar?.focus();
}

function actualizarLimiteStockRegaliaPOS() {
    const key = document.getElementById("pos-reg-articulo")?.value || "";
    const inpCant = document.getElementById("pos-reg-cantidad");
    if (!key || !inpCant) return;
    const art = articulosRegaliaPOS.find(a => a.key === key);
    if (!art) return;
    const usado = cantidadEnTicketParaArticulo(art.producto_id, art.variante_id);
    const disp = Math.max(0, art.stock - usado);
    inpCant.max = String(Math.max(1, disp));
}

function agregarRegaliaManualAlTicket() {
    if (!esAdminPOS) return;
    if (!validarCajaAbiertaPOS()) return;

    const sel = document.getElementById("pos-reg-articulo");
    const inpCant = document.getElementById("pos-reg-cantidad");
    const inpMotivo = document.getElementById("pos-reg-motivo");
    const key = sel ? sel.value : "";

    const art = articulosRegaliaPOS.find(a => a.key === key);
    if (!art) {
        Swal.fire({
            icon: "warning",
            title: "Selecciona un artículo",
            text: "Elige una muestra, perfume o variante para agregar como regalía.",
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    const cantidad = Math.max(1, parseInt(inpCant?.value || "1") || 1);
    const motivo = (inpMotivo?.value || "").trim();
    const usado = cantidadEnTicketParaArticulo(art.producto_id, art.variante_id);
    const disp = Math.max(0, art.stock - usado);

    if (cantidad > disp) {
        Swal.fire({
            icon: "warning",
            title: "Stock insuficiente",
            text: `Solo quedan ${disp} unidad(es) disponibles de "${art.nombre}".`,
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    const uid = `reg_manual_${art.key}`;
    const existente = ticketPOS.find(i => i.uid === uid);

    if (existente) {
        existente.cantidad += cantidad;
        if (motivo) existente.motivo_regalia = motivo;
    } else {
        ticketPOS.push({
            uid: uid,
            id: art.producto_id,
            producto_id: art.producto_id,
            variante_id: art.variante_id,
            variante_nombre: art.variante_nombre,
            sku: art.sku,
            nombre: art.nombre_corto || art.nombre,
            imagen: art.imagen,
            etiqueta: art.variante_id ? 'Variante' : 'Base',
            precio_regular: 0,
            precio_mayorista: null,
            precio: 0,
            precio_ref: 0,
            tipo_precio: 'REGALIA',
            es_regalia: true,
            promocion_regalia_id: null,
            promo_nombre: null,
            motivo_regalia: motivo || 'Cortesía en venta POS',
            stockMax: art.stock,
            cantidad: cantidad
        });
    }

    cerrarModalRegaliaPOS();
    renderizarTicketPOS();

    Swal.fire({
        toast: true,
        position: "top-end",
        icon: "success",
        title: `Regalía "${art.nombre_corto || art.nombre}" agregada gratis`,
        showConfirmButton: false,
        timer: 1800
    });
}

function cumpleCondicionPromoRegalia(promo) {
    const itemsPagos = ticketPOS.filter(i => !esItemRegaliaPOS(i));
    if (itemsPagos.length === 0) return false;

    const tipo = (promo.tipo_condicion || "").toUpperCase();
    const conds = Array.isArray(promo.productos_condicion) ? promo.productos_condicion : [];

    if (tipo === "CANTIDAD") {
        let itemsElegibles = itemsPagos;
        if (conds.length > 0) {
            itemsElegibles = itemsPagos.filter(item =>
                conds.some(cond =>
                    parseInt(item.producto_id, 10) === parseInt(cond.producto_id, 10) &&
                    (!cond.variante_id || parseInt(item.variante_id || 0, 10) === parseInt(cond.variante_id, 10))
                )
            );
        }
        const totalUds = itemsElegibles.reduce((acc, i) => acc + (parseInt(i.cantidad, 10) || 0), 0);
        return promo.cantidad_minima > 0 && totalUds >= promo.cantidad_minima;
    }

    if (tipo === "MONTO") {
        const fg = normalizarTextoBusqPOS(promo.filtro_genero || "todos");
        let itemsElegibles = itemsPagos;
        if (fg && fg !== "todos") {
            itemsElegibles = itemsPagos.filter(item => {
                let genItem = item.genero || "";
                if (!genItem) {
                    const pCat = catalogoPOS.find(p => parseInt(p.id, 10) === parseInt(item.producto_id, 10));
                    genItem = pCat ? (pCat.genero || "") : "";
                }
                return normalizarTextoBusqPOS(genItem) === fg;
            });
        }
        const totalMonto = itemsElegibles.reduce((acc, i) => acc + ((parseFloat(i.precio) || 0) * (parseInt(i.cantidad, 10) || 0)), 0);
        return promo.monto_minimo > 0 && totalMonto + 0.001 >= promo.monto_minimo;
    }

    if (tipo === "PRODUCTOS") {
        if (conds.length === 0) return false;

        const coincideCond = (cond) => itemsPagos.some(item => {
            if (parseInt(item.producto_id, 10) !== parseInt(cond.producto_id, 10)) return false;
            if (cond.variante_id && parseInt(item.variante_id || 0, 10) !== parseInt(cond.variante_id, 10)) return false;
            return true;
        });

        const modo = (promo.modo_productos || "TODOS").toUpperCase();
        return modo === "CUALQUIERA" ? conds.some(coincideCond) : conds.every(coincideCond);
    }

    return false;
}

function limpiarPromosRegaliaInvalidasEnTicket() {
    if (!Array.isArray(ticketPOS) || ticketPOS.length === 0) return;

    const prevLen = ticketPOS.length;
    ticketPOS = ticketPOS.filter(item => {
        if (!esItemRegaliaPOS(item) || !item.promocion_regalia_id) return true;
        const promo = promosRegaliaPOS.find(p => parseInt(p.id) === parseInt(item.promocion_regalia_id));
        if (!promo) return false;
        return cumpleCondicionPromoRegalia(promo);
    });

    if (ticketPOS.length < prevLen) {
        Swal.fire({
            toast: true,
            position: "top-end",
            icon: "info",
            title: "Se retiró una regalía promocional porque cambió la condición del ticket",
            showConfirmButton: false,
            timer: 2400
        });
    }
}

function evaluarPromosRegaliaPOS() {
    const contenedor = document.getElementById("pos-banner-promos-regalia");
    if (!contenedor) return;

    if (!Array.isArray(promosRegaliaPOS) || promosRegaliaPOS.length === 0) {
        contenedor.classList.add("hidden");
        contenedor.innerHTML = "";
        return;
    }

    const elegibles = promosRegaliaPOS.filter(promo => {
        const yaAplicada = ticketPOS.some(i => esItemRegaliaPOS(i) && parseInt(i.promocion_regalia_id) === parseInt(promo.id));
        if (yaAplicada) return false;
        return cumpleCondicionPromoRegalia(promo);
    });

    if (elegibles.length === 0) {
        contenedor.classList.add("hidden");
        contenedor.innerHTML = "";
        return;
    }

    let html = "";
    elegibles.forEach(promo => {
        const usado = cantidadEnTicketParaArticulo(promo.regalo_producto_id, promo.regalo_variante_id);
        const disp = Math.max(0, promo.regalo_stock - usado);
        const hayStock = disp >= promo.regalo_cantidad;
        const nombreRegalo = promo.regalo_variante_nom
            ? `${promo.regalo_nombre} (${promo.regalo_variante_nom})`
            : promo.regalo_nombre;

        html += `
            <div class="p-2.5 rounded-xl bg-gradient-to-r from-emerald-50 to-amber-50 border border-emerald-300 shadow-2xs flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="flex items-center gap-1 text-[10px] font-black uppercase text-emerald-800">
                        <i class="ph-bold ph-gift text-amber-600 text-xs"></i>
                        <span class="truncate">Promo desbloqueada: ${promo.nombre}</span>
                    </div>
                    <p class="text-[11px] font-bold text-noir truncate">
                        Regalo: ${promo.regalo_cantidad}x ${nombreRegalo} <span class="text-emerald-700 font-black">GRATIS</span>
                    </p>
                </div>
                ${hayStock ? `
                    <button type="button" onclick="aplicarPromoRegaliaAlTicket(${promo.id})"
                        class="shrink-0 px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] uppercase tracking-wide shadow-xs cursor-pointer transition-all">
                        + Agregar Gratis
                    </button>
                ` : `
                    <span class="shrink-0 px-2 py-1 rounded-lg bg-red-100 text-red-700 font-bold text-[10px]">Sin stock</span>
                `}
            </div>
        `;
    });

    contenedor.innerHTML = html;
    contenedor.classList.remove("hidden");
}

function aplicarPromoRegaliaAlTicket(promoId) {
    if (!validarCajaAbiertaPOS()) return;

    const promo = promosRegaliaPOS.find(p => parseInt(p.id) === parseInt(promoId));
    if (!promo || !cumpleCondicionPromoRegalia(promo)) return;

    const yaAplicada = ticketPOS.some(i => esItemRegaliaPOS(i) && parseInt(i.promocion_regalia_id) === parseInt(promo.id));
    if (yaAplicada) return;

    const usado = cantidadEnTicketParaArticulo(promo.regalo_producto_id, promo.regalo_variante_id);
    const disp = Math.max(0, promo.regalo_stock - usado);
    if (disp < promo.regalo_cantidad) {
        Swal.fire({
            icon: "warning",
            title: "Stock insuficiente para el regalo",
            text: `No hay suficientes unidades disponibles de "${promo.regalo_nombre}" para entregar esta promoción.`,
            confirmButtonColor: "#e11d48"
        });
        return;
    }

    ticketPOS.push({
        uid: `reg_promo_${promo.id}`,
        id: promo.regalo_producto_id,
        producto_id: promo.regalo_producto_id,
        variante_id: promo.regalo_variante_id,
        variante_nombre: promo.regalo_variante_nom,
        sku: promo.regalo_sku,
        nombre: promo.regalo_nombre,
        imagen: promo.regalo_imagen,
        etiqueta: promo.regalo_variante_id ? 'Variante' : 'Base',
        precio_regular: 0,
        precio_mayorista: null,
        precio: 0,
        precio_ref: 0,
        tipo_precio: 'REGALIA',
        es_regalia: true,
        promocion_regalia_id: promo.id,
        promo_nombre: promo.nombre,
        motivo_regalia: `Promoción: ${promo.nombre}`,
        stockMax: promo.regalo_stock,
        cantidad: promo.regalo_cantidad
    });

    renderizarTicketPOS();

    Swal.fire({
        toast: true,
        position: "top-end",
        icon: "success",
        title: `¡Regalo de promo "${promo.nombre}" agregado!`,
        showConfirmButton: false,
        timer: 2000
    });
}
