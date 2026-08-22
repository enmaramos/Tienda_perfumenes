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
// MODAL FINALIZAR / RECIBIR COMPRA (VALIDACIÓN EXACTA)
// ============================================================================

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
    contenedor.innerHTML = `<div class="p-6 text-center text-xs text-on-surface-variant flex items-center justify-center gap-2"><span class="material-symbols-outlined animate-spin text-sm">progress_activity</span> Cargando productos...</div>`;

    modal.classList.remove("hidden");
    modal.classList.add("flex");

    try {
        const res = await fetch(`/Tienda_perfumenes/controllers/crud_compras.php?accion=obtener_detalle_compra&compra_id=${compraId}`);
        const data = await res.json();

        if (data.status === "success") {
            if (data.compra.numero_factura_proveedor) {
                inputFactura.value = data.compra.numero_factura_proveedor;
            }

            contenedor.innerHTML = "";
            data.items.forEach(it => {
                contenedor.innerHTML += `
                    <div class="flex items-center justify-between p-2.5 bg-surface-bright rounded-xl border border-outline-variant/20 gap-3">
                        <div class="flex-1 min-w-0">
                            <h4 class="font-semibold text-xs text-on-surface truncate">${it.nombre}</h4>
                            <p class="text-[10px] text-outline">Solicitado: <b class="text-primary font-bold">${it.cantidad}</b> uds | SKU: ${it.sku || 'S/N'}</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <label class="text-[11px] font-medium text-on-surface-variant">Recibido:</label>
                            <input type="number" 
                                   id="cant_recibida_${it.id}" 
                                   data-detalle-id="${it.id}" 
                                   data-prod-id="${it.producto_id}" 
                                   data-costo="${it.precio_costo}" 
                                   data-pedido="${it.cantidad}" 
                                   data-nombre="${it.nombre}"
                                   min="0" 
                                   value="${it.cantidad}" 
                                   class="w-16 h-8 px-2 text-xs text-center font-bold bg-surface-container-low border border-outline-variant/40 focus:border-primary rounded-lg outline-none transition-all">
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

// Validación y envío de recepción
document.addEventListener("DOMContentLoaded", function () {
    const formFinalizar = document.getElementById("form-confirmar-recepcion");

    if (formFinalizar) {
        formFinalizar.addEventListener("submit", async function (e) {
            e.preventDefault();

            const compraId = document.getElementById("finalizar_compra_id").value;
            const numFactura = document.getElementById("finalizar_numero_factura").value.trim();
            const notas = document.getElementById("finalizar_notas").value.trim();

            // 1. VALIDACIÓN: N° Factura OBLIGATORIO (NO CIERRA EL MODAL)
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

            // 2. VALIDACIÓN: Cantidad exacta recibida vs solicitada (NO CIERRA EL MODAL)
            const itemsRecibidos = [];
            const inputs = document.querySelectorAll("[id^='cant_recibida_']");

            for (const inp of inputs) {
                const detalleId = parseInt(inp.dataset.detalleId);
                const prodId = parseInt(inp.dataset.prodId);
                const precioCosto = parseFloat(inp.dataset.costo);
                const cantPedida = parseInt(inp.dataset.pedido);
                const nombreProducto = inp.dataset.nombre;
                const cantRecibida = parseInt(inp.value);

                if (isNaN(cantRecibida) || cantRecibida < 0) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Cantidad inválida',
                        text: `Ingresa una cantidad válida para el producto "${nombreProducto}".`,
                        confirmButtonColor: '#ba1a1a',
                        confirmButtonText: 'Corregir'
                    });
                    return;
                }

                // VALIDACIÓN ESTRICTA: NI MÁS NI MENOS
                if (cantRecibida < cantPedida) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Discrepancia en cantidades',
                        html: `La cantidad recibida de <b>"${nombreProducto}"</b> (${cantRecibida}) es <b>menor</b> a la solicitada (${cantPedida}).<br><br>Para finalizar la compra, la cantidad debe coincidir exactamente.`,
                        confirmButtonColor: '#ba1a1a',
                        confirmButtonText: 'Entendido'
                    });
                    return;
                }

                if (cantRecibida > cantPedida) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Discrepancia en cantidades',
                        html: `La cantidad recibida de <b>"${nombreProducto}"</b> (${cantRecibida}) <b>sobrepasa</b> la cantidad solicitada (${cantPedida}).<br><br>No puedes ingresar más unidades de las registradas en la orden de compra.`,
                        confirmButtonColor: '#ba1a1a',
                        confirmButtonText: 'Entendido'
                    });
                    return;
                }

                itemsRecibidos.push({
                    detalle_id: detalleId,
                    producto_id: prodId,
                    cantidad_recibida: cantRecibida,
                    precio_costo: precioCosto
                });
            }

            // 3. Confirmación y Envío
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