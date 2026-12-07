let catalogoPOS = window.catalogoProductosPOS || [];
let hayCajaAbiertaPOS = Boolean(window.hayCajaAbiertaPOS);
let ticketPOS = [];
let categoriaActivaPOS = 'todos';
let monedaPagoPOS = 'NIO'; // 'NIO' (Córdobas por defecto) o 'USD'
let modoMayoristaActivo = false;
const TASA_CAMBIO_POS = 36.65;
const IVA_TASA = 0; // Oculto / 0% por solicitud

function alternarModoMayoristaPOS(activo) {
    modoMayoristaActivo = Boolean(activo);
    const badge = document.getElementById("pos-badge-modo-precio");
    if (badge) {
        badge.textContent = modoMayoristaActivo ? "Modo Por Mayor ACTIVO" : "Modo Detalle Activo";
        badge.className = modoMayoristaActivo 
            ? "text-[10px] text-emerald-800 font-bold bg-emerald-100 px-1.5 py-0.5 rounded" 
            : "text-[10px] text-amber-700 font-medium";
    }

    // Actualizar precios de todos los productos en el ticket
    ticketPOS.forEach(item => {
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
            window.location.href = '/Tienda_perfumenes/views/admin/caja_arqueo.php';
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
            ? `<img src="${prod.imagen}" alt="${prod.nombre}" class="w-full h-32 object-cover rounded-xl mb-2.5 border border-rose-100" onerror="this.style.display='none'">`
            : `<div class="w-full h-32 rounded-xl mb-2.5 bg-rose-50 border border-rose-100 flex items-center justify-center text-rose-300 text-3xl">
                   <i class="ph-duotone ph-spray-bottle"></i>
               </div>`;

        const accionClickTarjeta = prod.stock > 0 ? `agregarBaseAlTicketPOS(${prod.id})` : '';

        const btnVariantesHtml = cantVariantes > 0
            ? `<button type="button"
                       onclick="event.stopPropagation(); abrirModalVariantesPOS(${prod.id})"
                       class="mt-2 w-full py-1.5 px-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-bold text-[11px] flex items-center justify-center gap-1.5 transition-all cursor-pointer shadow-2xs">
                   <i class="ph-bold ph-stack"></i>
                   <span>Ver variantes (${cantVariantes})</span>
               </button>`
            : '';

        grid.innerHTML += `
            <div onclick="${accionClickTarjeta}"
                 class="frosted-card rounded-2xl p-3.5 shadow-sm hover:shadow-md hover:border-rose-400 transition-all flex flex-col justify-between ${agotadoTotal ? 'opacity-55 cursor-not-allowed' : 'cursor-pointer group'}">
                <div>
                    ${imgHtml}
                    <div class="flex items-center justify-between gap-1 mb-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-rose-600 bg-rose-50 px-2 py-0.5 rounded-full truncate">
                            ${prod.categoria || 'General'}
                        </span>
                        <span class="text-[10px] font-bold ${prod.stock <= 0 ? 'text-red-600' : (prod.stock <= 5 ? 'text-amber-600' : 'text-emerald-700')}">
                            ${prod.stock <= 0 ? 'Agotado' : `Stock: ${prod.stock}`}
                        </span>
                    </div>
                    <h4 class="font-bold text-xs sm:text-sm text-noir line-clamp-2 group-hover:text-rose-700 transition-colors" title="${prod.nombre}">
                        ${prod.nombre}
                    </h4>
                    <span class="text-[10px] text-rose-400 font-semibold block mt-0.5">SKU: ${prod.sku}</span>
                    ${btnVariantesHtml}
                </div>

                <div class="flex items-center justify-between mt-3 pt-2.5 border-t border-rose-100">
                    ${prod.tiene_promo ? `
                        <div class="flex items-baseline gap-1.5 flex-wrap">
                            <span class="font-serif font-extrabold text-lg sm:text-xl text-rose-600 tracking-tight">C$ ${prod.precio_promo.toFixed(2)}</span>
                            <span class="line-through text-zinc-400 text-xs font-semibold">C$ ${prod.precio.toFixed(2)}</span>
                        </div>
                    ` : `
                        <span class="font-serif font-extrabold text-lg sm:text-xl text-rose-600 tracking-tight">C$ ${prod.precio.toFixed(2)}</span>
                    `}
                    <button type="button"
                            onclick="event.stopPropagation(); agregarBaseAlTicketPOS(${prod.id})"
                            ${prod.stock <= 0 ? 'disabled' : ''}
                            title="Agregar perfume base al ticket"
                            class="w-8 h-8 rounded-xl ${prod.stock <= 0 ? 'bg-zinc-100 text-zinc-400 cursor-not-allowed' : 'bg-rose-100 group-hover:bg-rose-600 text-rose-700 group-hover:text-white cursor-pointer'} flex items-center justify-center transition-colors">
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

            html += `
                <div class="p-3.5 rounded-2xl border border-rose-200 bg-white hover:border-rose-300 transition-all flex items-center justify-between gap-3 shadow-2xs">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="${imgVar}" class="w-14 h-14 rounded-xl object-cover border border-rose-100 shrink-0 bg-rose-50" onerror="this.src='https://via.placeholder.com/100'">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap mb-1">
                                <span class="text-[9px] font-bold uppercase tracking-wider bg-rose-100 text-rose-800 px-2 py-0.5 rounded-md">Variante</span>
                                ${v.medida ? `<span class="text-[10px] font-bold bg-rose-50 border border-rose-200 text-rose-700 px-2 py-0.5 rounded-md">${v.medida}</span>` : ''}
                                ${v.color ? `<span class="text-[10px] font-semibold bg-zinc-100 text-zinc-700 px-2 py-0.5 rounded-md">${v.color}</span>` : ''}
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
                        ${(v.precio_mayorista && parseFloat(v.precio_mayorista) > 0) ? `
                            <span class="text-[10px] font-bold text-amber-700 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded block mt-0.5">
                                Mayor: C$ ${parseFloat(v.precio_mayorista).toFixed(2)}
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

    const uid = `base_${prod.id}`;
    const itemExistente = ticketPOS.find(i => i.uid === uid);

    if (itemExistente) {
        if (itemExistente.cantidad >= prod.stock) {
            Swal.fire({
                icon: 'warning',
                title: 'Stock límite alcanzado',
                text: `Solo hay ${prod.stock} unidades disponibles de "${prod.nombre}".`,
                confirmButtonColor: '#e11d48'
            });
            return;
        }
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
            imagen: prod.imagen,
            etiqueta: 'Base',
            precio_regular: precioRegular,
            precio_mayorista: precioMayorista,
            precio: usaMayorista ? precioMayorista : precioRegular,
            precio_ref: prod.precio,
            tipo_precio: usaMayorista ? 'MAYORISTA' : 'DETALLE',
            stockMax: prod.stock,
            cantidad: 1
        });
    }

    renderizarTicketPOS();
}

function agregarVarianteAlTicketPOS(prodId, varId) {
    if (!validarCajaAbiertaPOS()) return;

    const prod = catalogoPOS.find(p => p.id === parseInt(prodId));
    if (!prod || !Array.isArray(prod.variantes)) return;

    const variante = prod.variantes.find(v => v.id === parseInt(varId));
    if (!variante || variante.stock <= 0) return;

    const uid = `var_${variante.id}`;
    const itemExistente = ticketPOS.find(i => i.uid === uid);

    if (itemExistente) {
        if (itemExistente.cantidad >= variante.stock) {
            Swal.fire({
                icon: 'warning',
                title: 'Stock límite alcanzado',
                text: `Solo hay ${variante.stock} unidades disponibles de "${variante.nombre_variante}".`,
                confirmButtonColor: '#e11d48'
            });
            return;
        }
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
            imagen: variante.imagen || prod.imagen,
            medida: variante.medida || '',
            color: variante.color || '',
            etiqueta: 'Variante',
            precio_regular: precioRegular,
            precio_mayorista: precioMayorista,
            precio: usaMayorista ? precioMayorista : precioRegular,
            precio_ref: variante.precio,
            tipo_precio: usaMayorista ? 'MAYORISTA' : 'DETALLE',
            stockMax: variante.stock,
            cantidad: 1
        });
    }

    renderizarTicketPOS();
    cerrarModalVariantesPOS();
}

function cambiarCantidadTicket(uid, delta) {
    const item = ticketPOS.find(i => i.uid === uid);
    if (!item) return;

    if (item.cantidad + delta > item.stockMax) {
        Swal.fire({
            icon: 'warning',
            title: 'Stock límite alcanzado',
            text: `Solo hay ${item.stockMax} unidades disponibles.`,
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

    if (cant > item.stockMax) {
        Swal.fire({
            icon: 'warning',
            title: 'Stock límite alcanzado',
            text: `Solo hay ${item.stockMax} unidades disponibles.`,
            confirmButtonColor: '#e11d48'
        });
        item.cantidad = item.stockMax;
    } else {
        item.cantidad = cant;
    }

    renderizarTicketPOS();
}

function actualizarPrecioManualTicket(uid, nuevoPrecio) {
    const item = ticketPOS.find(i => i.uid === uid);
    if (!item) return;

    const p = parseFloat(nuevoPrecio);
    item.precio = isNaN(p) || p < 0 ? 0 : p;
    renderizarTicketPOS();
}

function alternarMayoristaItem(uid, esMayorista) {
    const item = ticketPOS.find(i => i.uid === uid);
    if (!item) return;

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
    } else {
        item.precio = parseFloat(item.precio_regular);
        item.tipo_precio = 'DETALLE';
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
    const subtotal = ticketPOS.reduce((acc, item) => acc + (item.precio * item.cantidad), 0);
    const iva = 0; // IVA deshabilitado/oculto
    const total = subtotal;
    return { subtotal, iva, total };
}

function renderizarTicketPOS() {
    const contenedor = document.getElementById("pos-ticket-items");
    const badgeCantidad = document.getElementById("cant-items-ticket-pos");
    const lblSubtotal = document.getElementById("ticket-subtotal");
    const lblIva = document.getElementById("ticket-iva");
    const lblTotal = document.getElementById("ticket-total");
    const lblTotalCordobas = document.getElementById("ticket-total-cordobas");

    if (!contenedor) return;

    if (ticketPOS.length === 0) {
        contenedor.innerHTML = `<p class="text-center py-12 text-rose-400 italic">No hay perfumes seleccionados</p>`;
        if (badgeCantidad) badgeCantidad.textContent = "0";
        if (lblSubtotal) lblSubtotal.textContent = "C$ 0.00";
        if (lblIva) lblIva.textContent = "C$ 0.00";
        if (lblTotal) lblTotal.textContent = "C$ 0.00";
        if (lblTotalCordobas) lblTotalCordobas.textContent = "Equivalente: $0.00 USD";
        calcularCambioPOS();
        return;
    }

    contenedor.innerHTML = "";
    if (badgeCantidad) badgeCantidad.textContent = String(ticketPOS.length);

    ticketPOS.forEach(item => {
        const importe = item.precio * item.cantidad;
        const precioRef = item.precio_ref !== undefined ? item.precio_ref : item.precio;

        const badgeTipo = item.variante_id
            ? `<span class="inline-block text-[9px] bg-rose-100 text-rose-800 px-1.5 py-0.5 rounded font-bold uppercase leading-tight">Variante: ${item.variante_nombre}</span>`
            : `<span class="inline-block text-[9px] bg-zinc-100 text-zinc-600 px-1.5 py-0.5 rounded font-semibold uppercase">Producto Principal</span>`;

        const badgeMayorista = (item.tipo_precio === 'MAYORISTA')
            ? `<span class="inline-block text-[9px] bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded font-bold uppercase leading-tight">Por Mayor</span>`
            : '';

        contenedor.innerHTML += `
            <div class="bg-white shadow-xs p-3.5 border border-rose-200/80 rounded-2xl transition-all hover:border-rose-300">
                <!-- FILA SUPERIOR: FOTO, NOMBRE Y SUBTOTAL -->
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-rose-50/70 border border-rose-100 rounded-xl flex justify-center items-center overflow-hidden shrink-0">
                        ${item.imagen
                            ? `<img src="${item.imagen}" class="w-full h-full object-cover" alt="${item.nombre}" onerror="this.src='/Tienda_perfumenes/assets/img/no-image.png'">`
                            : `<i class="ph-duotone ph-sparkle text-rose-400 text-lg"></i>`
                        }
                    </div>

                    <div class="flex-1 pr-2 min-w-0">
                        <h4 class="font-bold text-noir text-xs sm:text-sm truncate" title="${item.nombre}">${item.nombre}</h4>
                        <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                            <p class="text-[10px] text-zinc-500">SKU: ${item.sku}</p>
                            ${badgeTipo}
                            ${badgeMayorista}
                        </div>
                    </div>

                    <div class="text-right shrink-0">
                        <span class="block text-[9px] text-zinc-500 font-bold uppercase tracking-wider">Subtotal</span>
                        <p class="font-black text-rose-700 text-xs sm:text-sm">C$ ${importe.toFixed(2)}</p>
                    </div>
                </div>

                <!-- CONTROL DE TARIFA: DETALLE VS AL POR MAYOR -->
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

                <!-- FILA INFERIOR: PRECIO UNITARIO, CANTIDAD Y BOTÓN QUITAR -->
                <div class="gap-2 grid grid-cols-1 sm:grid-cols-12 items-end mt-2.5 pt-2.5 border-rose-100 border-t">
                    <!-- PRECIO UNITARIO -->
                    <div class="sm:col-span-5">
                        <label class="block mb-1 text-[10px] font-bold text-noir/80">Precio Unitario (C$)</label>
                        <input type="number" step="0.01" min="0" value="${item.precio.toFixed(2)}"
                            onchange="actualizarPrecioManualTicket('${item.uid}', this.value)"
                            class="bg-rose-50/40 px-2 border border-rose-200 focus:border-rose-500 rounded-lg w-full h-8 font-bold text-noir text-xs outline-none transition-all">
                    </div>

                    <!-- CANTIDAD (+ / -) -->
                    <div class="sm:col-span-4">
                        <label class="block mb-1 text-[10px] font-bold text-noir/80">Cantidad</label>
                        <div class="flex items-center gap-1">
                            <button type="button" onclick="cambiarCantidadTicket('${item.uid}', -1)" class="flex justify-center items-center hover:bg-rose-50 border border-rose-200 rounded-lg w-6 h-8 font-bold text-noir transition active:scale-95 cursor-pointer">-</button>
                            <input type="number" min="1" max="${item.stockMax}" value="${item.cantidad}"
                                onchange="actualizarCantidadManualTicket('${item.uid}', this.value)"
                                class="bg-rose-50/40 border border-rose-200 rounded-lg w-9 h-8 font-bold text-center text-noir text-xs outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <button type="button" onclick="cambiarCantidadTicket('${item.uid}', 1)" class="flex justify-center items-center bg-rose-600 hover:bg-rose-700 rounded-lg w-6 h-8 font-bold text-white transition active:scale-95 cursor-pointer">+</button>
                        </div>
                    </div>

                    <!-- BOTÓN QUITAR -->
                    <div class="sm:col-span-3 flex sm:justify-end">
                        <button type="button" onclick="confirmarEliminarDelTicket('${item.uid}')"
                            class="flex justify-center items-center gap-1 bg-red-50 hover:bg-red-100 border border-red-200/80 px-2 rounded-lg w-full sm:w-auto h-8 font-bold text-red-600 text-[11px] transition-all active:scale-95 cursor-pointer">
                            <i class="ph-bold ph-trash text-[13px]"></i>
                            <span>Quitar</span>
                        </button>
                    </div>
                </div>
            </div>
        `;
    });

    const { subtotal, iva, total } = obtenerTotalesTicket();
    const equivUSD = total / TASA_CAMBIO_POS;

    if (lblSubtotal) lblSubtotal.textContent = `C$ ${subtotal.toFixed(2)}`;
    if (lblIva) lblIva.textContent = `C$ ${iva.toFixed(2)}`;
    if (lblTotal) lblTotal.textContent = `C$ ${total.toFixed(2)}`;
    if (lblTotalCordobas) lblTotalCordobas.textContent = `Equivalente: $${equivUSD.toFixed(2)} USD (T.C. ${TASA_CAMBIO_POS})`;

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

    const { total } = obtenerTotalesTicket();
    const equivUSD = total / TASA_CAMBIO_POS;

    const lblModalUSD = document.getElementById("modal-cobro-total-usd");
    const lblModalNIO = document.getElementById("modal-cobro-total-nio");
    const inputPago = document.getElementById("pos-monto-pago");
    const modal = document.getElementById("modalCobroPOS");

    if (lblModalNIO) lblModalNIO.textContent = `C$ ${total.toFixed(2)}`;
    if (lblModalUSD) lblModalUSD.textContent = `Equivalente: $${equivUSD.toFixed(2)} USD (T.C. ${TASA_CAMBIO_POS})`;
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
        datos.append("subtotal", subtotal.toFixed(2));
        datos.append("iva", iva.toFixed(2));
        datos.append("total", total.toFixed(2));
        datos.append("moneda_pago", monedaPagoPOS);
        datos.append("monto_recibido", montoRecibidoCordobas.toFixed(2));
        const tieneMayorista = ticketPOS.some(i => i.tipo_precio === 'MAYORISTA');
        datos.append("es_mayorista", (modoMayoristaActivo || tieneMayorista) ? "1" : "0");
        datos.append("carrito", JSON.stringify(ticketPOS));

        const res = await fetch("/Tienda_perfumenes/controllers/crud_pos.php", {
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
    const rutaLogo = "/Tienda_perfumenes/assets/img/garagon_logo_formal_corners.png";
    const ahora = new Date();
    const fechaStr = ahora.toISOString().split('T')[0];
    const horaStr = ahora.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });

    let filasProductos = "";
    items.forEach(i => {
        const importe = i.cantidad * i.precio;
        const etiquetaMayor = (i.tipo_precio === 'MAYORISTA')
            ? ` <span style="font-size: 7.5px; font-weight: 800; background: #fef3c7; color: #92400e; padding: 1px 3px; border-radius: 3px; border: 0.5px solid #fde68a;">[POR MAYOR]</span>`
            : '';
        filasProductos += `
            <tr style="border-bottom: 1px solid rgba(0,0,0,0.08);">
                <td style="text-align: center; padding: 5px 2px; font-weight: 700;">${i.cantidad}</td>
                <td style="padding: 5px 4px;">
                    <div style="font-weight: 700; font-size: 10px;">${i.nombre.toUpperCase()}${etiquetaMayor}</div>
                    <div style="font-size: 8.5px; color: #4b5563;">SKU: ${i.sku || 'S/N'} · C$ ${i.precio.toFixed(2)} c/u</div>
                </td>
                <td style="text-align: right; padding: 5px 2px; font-weight: 800;">C$ ${importe.toFixed(2)}</td>
            </tr>
        `;
    });

    const cambioNIO = parseFloat(dataVenta.cambio || 0);
    const pagoTexto = moneda === 'USD'
        ? `$${montoOriginal.toFixed(2)} USD (≈ C$ ${(montoOriginal * TASA_CAMBIO_POS).toFixed(2)})`
        : `C$ ${montoOriginal.toFixed(2)}`;
    const cambioTexto = moneda === 'USD'
        ? `C$ ${cambioNIO.toFixed(2)} (ó $${(cambioNIO / TASA_CAMBIO_POS).toFixed(2)} USD)`
        : `C$ ${cambioNIO.toFixed(2)}`;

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
                        <div style="font-size: 10.5px; font-weight: 900;">FACTURA DE VENTA</div>
                        <div style="font-size: 11px; font-weight: 800;">${dataVenta.factura}</div>
                        <div style="font-size: 8.5px; color: #4b5563;">Fecha: ${fechaStr} · Hora: ${horaStr}</div>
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
                        <span>EQUIVALENTE USD:</span><span>$${(total / TASA_CAMBIO_POS).toFixed(2)} USD (T.C. ${TASA_CAMBIO_POS})</span>
                    </div>
                    <div class="line-dashed"></div>
                    <div style="display:flex; justify-content:space-between; font-size:9.5px;">
                        <span>Paga con (${moneda}):</span><b>${pagoTexto}</b>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size:10px; font-weight:800;">
                        <span>Cambio:</span><span>${cambioTexto}</span>
                    </div>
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
