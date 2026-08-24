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

    if (badge) {
        badge.textContent = "#Cargando...";
    }

    try {
        const respuesta = await fetch(
            "/Tienda_perfumenes/controllers/generar_N_fac.php?accion=obtener_codigo"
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
                    confirmButtonColor: '#ba1a1a',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, cambiar y vaciar',
                    cancelButtonText: 'Mantener actual',
                    reverseButtons: true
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
        const respuesta = await fetch(`/Tienda_perfumenes/controllers/crud_compras.php?accion=obtener_productos_proveedor&proveedor_id=${proveedorId}`);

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
            const imagenUrl = prod.imagen_url ? `/Tienda_perfumenes/${prod.imagen_url}` : null;
            const esActivo = parseInt(prod.activo) === 1;

            const contenedorClases = esActivo
                ? "group flex items-center gap-3 p-3 bg-surface-bright hover:bg-surface-container-high border border-outline-variant/20 rounded-xl transition-all"
                : "group flex items-center gap-3 p-3 bg-surface-container-low border border-dashed border-error/40 rounded-xl opacity-50 hover:opacity-85 transition-all";

            const badgeEstado = esActivo
                ? `<span class="text-[10px] bg-surface-container-highest px-2 py-0.5 rounded-full text-on-surface-variant font-medium">Stock: ${prod.stock_actual}</span>`
                : `<span class="text-[10px] bg-error/15 text-error px-2 py-0.5 rounded-full font-bold uppercase tracking-wider flex items-center gap-1">
                     <span class="w-1.5 h-1.5 rounded-full bg-error inline-block animate-pulse"></span> DE BAJA (Stock: ${prod.stock_actual})
                   </span>`;

            const botonAgregar = esActivo
                ? `<button type="button" onclick="intentarAgregarProducto(${prod.id})" class="inline-flex items-center justify-center w-8 h-8 bg-primary/10 text-primary hover:bg-primary hover:text-on-primary rounded-lg transition-all active:scale-90" title="Agregar al pedido">
                     <span class="material-symbols-outlined text-[18px]">add</span>
                   </button>`
                : `<button type="button" onclick="intentarAgregarProducto(${prod.id})" class="inline-flex items-center justify-center w-8 h-8 bg-error/10 text-error hover:bg-error hover:text-white rounded-lg transition-all active:scale-90" title="Producto de baja">
                     <span class="material-symbols-outlined text-[18px]">add</span>
                   </button>`;

            const htmlProducto = `
                <div class="${contenedorClases}">
                    
                    <!-- FOTO / ÍCONO -->
                    <div class="w-12 h-12 bg-surface-container-high rounded-lg overflow-hidden flex justify-center items-center shrink-0">
                        ${imagenUrl
                            ? `<img src="${imagenUrl}" class="w-full h-full object-cover ${!esActivo ? 'grayscale' : ''}" alt="${prod.nombre}" onerror="this.style.display='none'">`
                            : `<span class="material-symbols-outlined text-outline text-[22px]">inventory_2</span>`
                        }
                    </div>

                    <!-- INFORMACIÓN -->
                    <div class="flex-1 min-w-0 pr-2">
                        <h4 class="font-semibold ${esActivo ? 'text-on-surface' : 'text-on-surface line-through decoration-error/50'} text-sm truncate">
                            ${prod.nombre}
                        </h4>
                        <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                            <span class="text-[11px] text-outline font-medium">SKU: ${prod.sku || 'S/N'}</span>
                            ${badgeEstado}
                        </div>
                    </div>

                    <!-- PRECIO Y BOTÓN + -->
                    <div class="flex items-center gap-3 shrink-0">
                        <span class="block text-xs font-bold ${esActivo ? 'text-primary' : 'text-error'}">
                            C$ ${parseFloat(prod.precio_venta).toFixed(2)}
                        </span>
                        ${botonAgregar}
                    </div>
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

// ============================================================================
// GESTIÓN DINÁMICA DEL CARRITO DE COMPRA (CON RESTRICCIÓN DE PROVEEDOR)
// ============================================================================

let carritoCompra = [];
let proveedorActualId = null;
let proveedorActualNombre = "";

/**
 * Función interceptora para validar antes de agregar al carrito
 */
function intentarAgregarProducto(productoId) {
    const producto = productosProveedorActual.find(p => parseInt(p.id) === parseInt(productoId));
    if (!producto) return;

    // 1. VALIDACIÓN: Producto dado de baja
    if (parseInt(producto.activo) === 0 || producto.activo === false || producto.activo === "0") {
        Swal.fire({
            icon: 'error',
            title: '¡Producto no disponible!',
            text: `El producto "${producto.nombre}" se encuentra dado de baja. No es posible realizar compras de productos inactivos.`,
            confirmButtonText: 'Entendido',
            confirmButtonColor: '#dc2626'
        });
        return;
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
                html: `Esta orden ya contiene productos del proveedor <b>"${proveedorActualNombre}"</b>.<br><br>Una orden de compra solo puede procesar productos de un único proveedor a la vez.`,
                confirmButtonText: 'Entendido',
                confirmButtonColor: '#ba1a1a'
            });
            return;
        }
    } else {
        // Asignación inicial del proveedor activo para el pedido
        proveedorActualId = idProveedorSeleccionado;
        proveedorActualNombre = nombreProveedorSeleccionado;
    }

    agregarAlCarrito(producto);
}

/**
 * 1. Agregar o incrementar producto en el carrito
 */
function agregarAlCarrito(producto) {
    const idProducto = parseInt(producto.id);
    const itemExistente = carritoCompra.find(item => item.id === idProducto);

    if (itemExistente) {
        itemExistente.cantidad += 1;
    } else {
        const costoBase = parseFloat(producto.precio_venta) || 0.00;

        carritoCompra.push({
            id: idProducto,
            nombre: producto.nombre,
            sku: producto.sku || 'S/N',
            precio_costo: costoBase,
            precio_anterior: parseFloat(producto.ultimo_costo || producto.precio_venta) || 0.00,
            cantidad: 1,
            imagen_url: producto.imagen_url ? `/Tienda_perfumenes/${producto.imagen_url}` : null
        });
    }

    renderizarCarrito();
}

/**
 * 2. Modificar cantidad (+ / - / input)
 */
function cambiarCantidad(id, cambio) {
    const item = carritoCompra.find(item => item.id === id);
    if (!item) return;

    if (item.cantidad + cambio <= 0) {
        confirmarEliminarDelCarrito(id);
    } else {
        item.cantidad += cambio;
        renderizarCarrito();
    }
}

function actualizarCantidadManual(id, nuevaCantidad) {
    const item = carritoCompra.find(item => item.id === id);
    if (!item) return;

    const cant = parseInt(nuevaCantidad);
    if (isNaN(cant) || cant <= 0) {
        confirmarEliminarDelCarrito(id);
    } else {
        item.cantidad = cant;
        renderizarCarrito();
    }
}

/**
 * 3. Actualizar costo unitario manualmente
 */
function actualizarCostoManual(id, nuevoCosto) {
    const item = carritoCompra.find(item => item.id === id);
    if (!item) return;

    const costo = parseFloat(nuevoCosto);
    item.precio_costo = isNaN(costo) || costo < 0 ? 0 : costo;
    renderizarCarrito();
}

/**
 * 4. Confirmación con SweetAlert2 antes de eliminar del carrito
 */
function confirmarEliminarDelCarrito(id) {
    const item = carritoCompra.find(i => i.id === id);
    const nombreProducto = item ? item.nombre : "este producto";

    Swal.fire({
        title: '¿Quitar del pedido?',
        text: `¿Estás seguro de que deseas eliminar "${nombreProducto}" de la lista de compra?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ba1a1a',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, quitar',
        cancelButtonText: 'Cancelar',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            eliminarDelCarrito(id);

            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 1500,
                timerProgressBar: true
            });
            Toast.fire({
                icon: 'info',
                title: 'Producto eliminado del pedido'
            });
        }
    });
}

function eliminarDelCarrito(id) {
    carritoCompra = carritoCompra.filter(item => item.id !== id);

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
    const labelTotal = document.getElementById("compra_total_texto");

    let totalGeneral = 0;
    let totalUnidades = 0;

    if (carritoCompra.length === 0) {
        contenedor.innerHTML = `
            <div id="carrito-vacio-msg" class="flex flex-col justify-center items-center py-12 text-center text-on-surface-variant">
                <span class="mb-1 text-2xl text-outline material-symbols-outlined">shopping_cart</span>
                <p class="font-medium text-xs">El carrito de compra está vacío</p>
                <p class="mt-0.5 text-[10px] text-outline">Agrega productos desde la columna izquierda</p>
            </div>`;
        if (badgeCantidadItems) badgeCantidadItems.textContent = "0";
        if (labelTotal) labelTotal.textContent = "C$ 0.00";
        return;
    }

    contenedor.innerHTML = "";

    carritoCompra.forEach(item => {
        const subtotal = item.cantidad * item.precio_costo;
        totalGeneral += subtotal;
        totalUnidades += item.cantidad;

        const precioAnteriorTexto = item.precio_anterior && item.precio_anterior > 0
            ? `C$ ${item.precio_anterior.toFixed(2)}`
            : `C$ ${item.precio_costo.toFixed(2)}`;

        const htmlItem = `
            <div class="bg-surface-bright shadow-sm p-3.5 border border-outline-variant/20 rounded-2xl animate-fade-in">
            
                <!-- FILA SUPERIOR: FOTO, NOMBRE Y SUBTOTAL -->
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 bg-surface-container-high rounded-xl flex justify-center items-center overflow-hidden shrink-0">
                        ${item.imagen_url
                            ? `<img src="${item.imagen_url}" class="w-full h-full object-cover" alt="${item.nombre}" onerror="this.style.display='none'">`
                            : `<span class="material-symbols-outlined text-outline text-[20px]">inventory_2</span>`
                        }
                    </div>

                    <div class="flex-1 pr-2 min-w-0">
                        <h4 class="font-semibold text-on-surface text-xs sm:text-sm truncate">${item.nombre}</h4>
                        <p class="text-[10px] text-outline">SKU: ${item.sku}</p>
                    </div>

                    <div class="text-right shrink-0">
                        <span class="block text-[9px] text-outline font-medium uppercase tracking-wider">Subtotal</span>
                        <p class="font-bold text-primary text-xs sm:text-sm">C$ ${subtotal.toFixed(2)}</p>
                    </div>
                </div>

                <!-- FILA INFERIOR: COSTO, CANTIDAD Y BOTÓN QUITAR -->
                <div class="gap-3 grid grid-cols-1 sm:grid-cols-12 items-start mt-2.5 pt-2.5 border-outline-variant/20 border-t">
                    
                    <!-- COSTO UNITARIO -->
                    <div class="sm:col-span-5">
                        <label class="block mb-1 text-[10px] font-medium text-on-surface-variant">Costo Unitario (C$)</label>
                        <input type="number" step="0.01" min="0" value="${item.precio_costo.toFixed(2)}"
                            onchange="actualizarCostoManual(${item.id}, this.value)"
                            class="bg-surface-container-low px-2.5 border border-outline-variant/30 focus:border-primary rounded-lg w-full h-8 font-semibold text-on-surface text-xs outline-none transition-all">
                        
                        <span class="block mt-1 text-[9px] text-outline font-medium">
                            Precio anterior: <b class="text-on-surface font-semibold">${precioAnteriorTexto}</b>
                        </span>
                    </div>

                    <!-- CANTIDAD (+ / -) -->
                    <div class="sm:col-span-4">
                        <label class="block mb-1 text-[10px] font-medium text-on-surface-variant">Cantidad</label>
                        <div class="flex items-center gap-1">
                            <button type="button" onclick="cambiarCantidad(${item.id}, -1)" class="flex justify-center items-center hover:bg-surface-container-high border border-outline-variant/30 rounded-lg w-7 h-8 text-on-surface-variant transition active:scale-95">-</button>
                            <input type="number" min="1" value="${item.cantidad}"
                                onchange="actualizarCantidadManual(${item.id}, this.value)"
                                class="bg-surface-container-low border border-outline-variant/30 rounded-lg w-10 h-8 font-semibold text-center text-on-surface text-xs outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <button type="button" onclick="cambiarCantidad(${item.id}, 1)" class="flex justify-center items-center bg-primary hover:bg-primary/90 rounded-lg w-7 h-8 text-on-primary transition active:scale-95">+</button>
                        </div>
                    </div>

                    <!-- BOTÓN QUITAR -->
                    <div class="sm:col-span-3 flex sm:justify-end pt-4 sm:pt-3">
                        <button type="button" onclick="confirmarEliminarDelCarrito(${item.id})"
                            class="flex justify-center items-center gap-1 bg-error-container/20 hover:bg-error-container/40 px-2.5 rounded-lg w-full sm:w-auto h-8 font-medium text-error text-[11px] transition-all active:scale-95">
                            <span class="material-symbols-outlined text-[14px]">delete</span>
                            <span>Quitar</span>
                        </button>
                    </div>

                </div>

            </div>`;

        contenedor.innerHTML += htmlItem;
    });

    if (badgeCantidadItems) badgeCantidadItems.textContent = totalUnidades;
    if (labelTotal) labelTotal.textContent = `C$ ${totalGeneral.toFixed(2)}`;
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
                confirmButtonColor: '#7b5455',
                confirmButtonText: "Entendido"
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
                confirmButtonColor: '#7b5455',
                confirmButtonText: "Entendido"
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
                confirmButtonColor: '#ba1a1a',
                confirmButtonText: "Entendido"
            });
            return;
        }

        const inputFactura = document.getElementById("compra_numero_factura");
        const numero_factura_proveedor = inputFactura ? inputFactura.value.trim() : "";

        // Calcular total actual
        const totalActual = carritoCompra.reduce((acc, item) => acc + (item.cantidad * item.precio_costo), 0);

        // 4. CONFIRMACIÓN PREVIA CON SWEETALERT2
        const confirmacion = await Swal.fire({
            title: '¿Confirmar Orden de Compra?',
            html: `
                <div class="text-left text-sm space-y-1 bg-surface-container-low p-3 rounded-xl border border-outline-variant/30">
                    <p><b>N° Orden:</b> #${numero_orden}</p>
                    <p><b>Proveedor:</b> ${nombreProveedor}</p>
                    <p><b>Productos:</b> ${carritoCompra.length} ítem(s)</p>
                    <p class="text-primary font-bold text-base mt-2">Total: C$ ${totalActual.toFixed(2)}</p>
                </div>
                <p class="text-xs text-on-surface-variant mt-3">La orden se creará en estado <b>PENDIENTE</b> (el stock se ingresará al finalizar la compra).</p>
            `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#7b5455',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, generar orden',
            cancelButtonText: 'Revisar pedido',
            reverseButtons: true
        });

        if (!confirmacion.isConfirmed) return;

        // 5. ENVIAR DATOS
        const datos = new FormData();
        datos.append("accion", "guardar_compra");
        datos.append("numero_orden", numero_orden);
        datos.append("numero_factura_proveedor", numero_factura_proveedor);
        datos.append("proveedor_id", proveedor_id);
        datos.append("carrito", JSON.stringify(carritoCompra));

        const botonGuardar = document.getElementById("btn-registrar-compra");
        if (botonGuardar) {
            botonGuardar.disabled = true;
            botonGuardar.textContent = "Procesando...";
        }

        try {
            const respuesta = await fetch("/Tienda_perfumenes/controllers/crud_compras.php", {
                method: "POST",
                body: datos
            });

            if (!respuesta.ok) throw new Error(`Error HTTP: ${respuesta.status}`);

            const data = await respuesta.json();

            if (data.status === "success") {
                await Swal.fire({
                    icon: "success",
                    title: "¡Orden registrada!",
                    text: `La orden #${data.numero_orden} quedó registrada en estado PENDIENTE.`,
                    confirmButtonColor: '#7b5455',
                    confirmButtonText: "Aceptar"
                });

                window.location.reload();

            } else {
                Swal.fire({
                    icon: "error",
                    title: "No se pudo registrar",
                    text: data.message || "Ocurrió un error al guardar la compra.",
                    confirmButtonColor: '#ba1a1a',
                    confirmButtonText: "Entendido"
                });
            }

        } catch (error) {
            console.error("Error al registrar compra:", error);
            Swal.fire({
                icon: "error",
                title: "Error",
                text: "No fue posible comunicarse con el servidor.",
                confirmButtonColor: '#ba1a1a',
                confirmButtonText: "Entendido"
            });
        } finally {
            if (botonGuardar) {
                botonGuardar.disabled = false;
                botonGuardar.textContent = "Registrar Compra";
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
    contenedor.innerHTML = `<div class="p-6 text-center text-xs text-on-surface-variant flex items-center justify-center gap-2"><span class="material-symbols-outlined animate-spin text-sm">progress_activity</span> Cargando productos...</div>`;

    modal.classList.remove("hidden");
    modal.classList.add("flex");

    try {
        const res = await fetch(`/Tienda_perfumenes/controllers/crud_compras.php?accion=obtener_detalle_compra&compra_id=${compraId}`);
        const data = await res.json();

        if (data.status === "success") {
            productosOrdenActual = data.items;

            if (data.compra.numero_factura_proveedor) {
                inputFactura.value = data.compra.numero_factura_proveedor;
            }

            contenedor.innerHTML = "";
            data.items.forEach(it => {
                const img = it.imagen_url ? `/Tienda_perfumenes/${it.imagen_url}` : null;

                contenedor.innerHTML += `
                    <div class="flex items-center justify-between p-2.5 bg-surface-bright rounded-xl border border-outline-variant/20 gap-3">
                        <div class="flex items-center gap-2.5 flex-1 min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-surface-container-high flex justify-center items-center overflow-hidden shrink-0">
                                ${img ? `<img src="${img}" class="w-full h-full object-cover" alt="${it.nombre}">` : `<span class="material-symbols-outlined text-outline text-[18px]">inventory_2</span>`}
                            </div>
                            <div class="min-w-0">
                                <h4 class="font-semibold text-xs text-on-surface truncate">${it.nombre}</h4>
                                <p class="text-[10px] text-outline">SKU: ${it.sku || 'S/N'} · Costo: C$ ${parseFloat(it.precio_costo).toFixed(2)}</p>
                            </div>
                        </div>

                        <!-- Cantidad Fija Estática -->
                        <div class="flex items-center gap-1.5 shrink-0 bg-surface-container-low px-3 py-1.5 rounded-lg border border-outline-variant/30 select-none">
                            <span class="text-[10px] text-on-surface-variant font-medium">A ingresar:</span>
                            <span class="text-xs font-bold text-primary font-mono">${it.cantidad} uds</span>
                        </div>
                    </div>
                `;
            });
        } else {
            contenedor.innerHTML = `<div class="p-4 text-center text-xs text-error">Error al cargar productos de la orden.</div>`;
        }
    } catch (e) {
        contenedor.innerHTML = `<div class="p-4 text-center text-xs text-error">Error de comunicación con el servidor.</div>`;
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

            // 1. Factura obligatoria (NO CIERRA EL MODAL)
            if (!numFactura) {
                Swal.fire({
                    icon: 'warning',
                    title: 'N° de Factura Requerido',
                    text: 'Debes ingresar el número de factura física del proveedor para poder finalizar la compra.',
                    confirmButtonColor: '#7b5455',
                    confirmButtonText: 'Entendido'
                });
                return;
            }

            // 2. Mapear los productos cargados con sus cantidades exactas
            const itemsRecibidos = productosOrdenActual.map(it => ({
                detalle_id: parseInt(it.id),
                producto_id: parseInt(it.producto_id),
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

                const res = await fetch("/Tienda_perfumenes/controllers/crud_compras.php", {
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
                        confirmButtonColor: '#7b5455',
                        confirmButtonText: 'Aceptar'
                    });
                    window.location.reload();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo finalizar',
                        text: data.message || 'Error en el servidor.',
                        confirmButtonColor: '#ba1a1a'
                    });
                }
            } catch (err) {
                console.error("Error al finalizar:", err);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No fue posible comunicarse con el servidor.',
                    confirmButtonColor: '#ba1a1a'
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
                    confirmButtonColor: '#ba1a1a',
                    confirmButtonText: 'Entendido'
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

                const res = await fetch("/Tienda_perfumenes/controllers/crud_compras.php", {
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
                        confirmButtonColor: '#7b5455',
                        confirmButtonText: 'Aceptar'
                    });
                    window.location.reload();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo cancelar',
                        text: data.message || 'Error en el servidor.',
                        confirmButtonColor: '#ba1a1a'
                    });
                }
            } catch (err) {
                console.error("Error al cancelar:", err);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No fue posible comunicarse con el servidor.',
                    confirmButtonColor: '#ba1a1a'
                });
            } finally {
                btn.disabled = false;
                btn.textContent = "Sí, Cancelar Orden";
            }
        });
    }
});






// ============================================================================
// BUSCADOR EN TIEMPO REAL (ÚNICAMENTE POR N° FACTURA/ORDEN O PROVEEDOR)
// ============================================================================
document.addEventListener("DOMContentLoaded", function () {
    const inputBuscador = document.getElementById("buscar-compras");
    const tarjetasCompras = document.querySelectorAll(".tarjeta-compra-item");
    const msgSinResultados = document.getElementById("mensaje-sin-resultados-busqueda");

    if (inputBuscador) {
        inputBuscador.addEventListener("input", function () {
            const criterio = this.value.toLowerCase().trim();
            let tarjetasVisibles = 0;

            tarjetasCompras.forEach(tarjeta => {
                const orden = tarjeta.dataset.orden || "";
                const factura = tarjeta.dataset.factura || "";
                const proveedor = tarjeta.dataset.proveedor || "";

                // Busca exclusivamente en Número de Orden, Factura del Proveedor o Nombre del Proveedor
                const coincide = orden.includes(criterio) || 
                                 factura.includes(criterio) || 
                                 proveedor.includes(criterio);

                if (coincide) {
                    tarjeta.classList.remove("hidden");
                    tarjetasVisibles++;
                } else {
                    tarjeta.classList.add("hidden");
                }
            });

            // Control del aviso "Sin resultados"
            if (msgSinResultados) {
                if (tarjetasVisibles === 0 && tarjetasCompras.length > 0) {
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
    tabla.innerHTML = `<tr><td colspan="4" class="p-6 text-center text-on-surface-variant text-xs"><span class="material-symbols-outlined animate-spin text-sm">progress_activity</span> Cargando factura...</td></tr>`;

    modal.classList.remove("hidden");
    modal.classList.add("flex");

    try {
        const res = await fetch(`/Tienda_perfumenes/controllers/crud_compras.php?accion=obtener_detalle_compra&compra_id=${compraId}`);
        const data = await res.json();

        if (data.status === "success") {
            const c = data.compra;
            
            // Asignación de datos
            txtOrden.textContent = `#${c.numero_orden || 'S/N'}`;
            txtProv.textContent = c.nombre_proveedor || 'Sin Proveedor';
            txtFac.textContent = (c.numero_factura_proveedor && c.numero_factura_proveedor.trim() !== '') ? c.numero_factura_proveedor : 'Sin Factura';
            txtNotas.textContent = (c.notas && c.notas.trim() !== '') ? c.notas : 'Sin observaciones registradas.';

            // Determinar la fecha según el estado
            const st = (c.status || 'PENDIENTE').toUpperCase();
            let fechaMostrar = c.fecha; // Por defecto la de creación

            if (st === 'RECIBIDO' && c.fecha_entrega) {
                fechaMostrar = c.fecha_entrega;
            } else if (st === 'CANCELADO' && c.fecha_cancelacion) {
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
            } else if (st === 'CANCELADO') {
                badgeEstado.className = "inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-red-100 text-red-700";
            } else {
                badgeEstado.className = "inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-secondary-container text-on-secondary-container";
            }

            // Renderizar filas de productos
            tabla.innerHTML = "";
            let sumaUnidades = 0;
            let sumaTotal = 0;

            data.items.forEach(it => {
                const cant = parseInt(it.cantidad) || 0;
                const costo = parseFloat(it.precio_costo) || 0;
                const sub = cant * costo;
                
                sumaUnidades += cant;
                sumaTotal += sub;
                const img = it.imagen_url ? `/Tienda_perfumenes/${it.imagen_url}` : null;

                tabla.innerHTML += `
                    <tr class="hover:bg-surface-bright/50 transition">
                        <td class="py-2.5 px-3 flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-surface-container-high flex justify-center items-center overflow-hidden shrink-0">
                                ${img ? `<img src="${img}" class="w-full h-full object-cover" alt="${it.nombre}">` : `<span class="material-symbols-outlined text-outline text-[16px]">inventory_2</span>`}
                            </div>
                            <div class="truncate">
                                <p class="font-semibold text-on-surface truncate">${it.nombre}</p>
                                <span class="text-[9px] text-outline">SKU: ${it.sku || 'S/N'}</span>
                            </div>
                        </td>
                        <td class="py-2.5 px-2 text-center font-bold text-on-surface">${cant}</td>
                        <td class="py-2.5 px-3 text-right text-on-surface-variant font-medium">C$ ${costo.toFixed(2)}</td>
                        <td class="py-2.5 px-3 text-right font-bold text-primary">C$ ${sub.toFixed(2)}</td>
                    </tr>
                `;
            });

            txtTotalUnidades.textContent = sumaUnidades;
            txtTotalGeneral.textContent = `C$ ${sumaTotal.toFixed(2)}`;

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
    const rutaLogo = "/Tienda_perfumenes/assets/img/garagon_logo_formal_corners.png"; 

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