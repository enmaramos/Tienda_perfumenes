


//////////////////////////////////////////////////////////////////////////////////////////
////////////// Script para la búsqueda en tiempo real con la barra de busar///////////////
//////////////////////////////////////////////////////////////////////////////////////////

const buscador = document.getElementById('buscador');
const tablaProductosAjax = document.getElementById('tabla-productos');

if (buscador && tablaProductosAjax) {
    buscador.addEventListener('keyup', function () {
        let texto = buscador.value;
        fetch('../../controllers/productos.php?buscar=' + texto)
            .then(response => response.text())
            .then(data => {
                tablaProductosAjax.innerHTML = data;
            });
    });
}


//////////////////////////////////////////////////////////////
//////////////// FILTRO CATEGORIAS ///////////////////////////
//////////////////////////////////////////////////////////////

const btnCategorias =
    document.getElementById(
        "btn-filtros-categorias"
    );

const menuCategorias =
    document.getElementById(
        "menu-categorias"
    );

btnCategorias?.addEventListener(
    "click",
    function (e) {

        e.stopPropagation();

        menuCategorias.classList.toggle(
            "hidden"
        );

    }
);

document.addEventListener(
    "click",
    function () {

        menuCategorias?.classList.add(
            "hidden"
        );

    }
);

//////////////////////////////////////////////////////////////////////////////////////////
////////////// Script para cambiar el estado del producto (activar/desactivar) ///////////
//////////////////////////////////////////////////////////////////////////////////////////



function cambiarEstadoProducto(id, nombre, stock, estadoNuevo) {

    let titulo = '';
    let texto = '';
    let boton = '';
    let icono = '';

    // DAR DE BAJA
    if (estadoNuevo == 0) {

        titulo = '¡Atención!';

        texto = `Este producto aún tiene ${stock} unidades en stock. ¿Estás seguro de que deseas ocultarlo del catálogo?`;

        boton = 'Sí, ocultar';

        icono = 'warning';

    } else {

        // ACTIVAR
        titulo = '¿Activar producto?';

        texto = `El producto "${nombre}" volverá a aparecer en el catálogo.`;

        boton = 'Sí, activar';

        icono = 'question';
    }

    Swal.fire({
        title: titulo,
        text: texto,
        icon: icono,
        showCancelButton: true,
        confirmButtonColor: estadoNuevo == 0 ? '#dc2626' : '#16a34a',
        cancelButtonColor: '#6b7280',
        confirmButtonText: boton,
        cancelButtonText: 'Cancelar'
    }).then((result) => {

        if (result.isConfirmed) {

            fetch(`../../controllers/productos.php?accion=cambiar_estado&id=${id}&activo=${estadoNuevo}`)

                .then(response => response.text())

                .then(data => {

                    if (data.trim() == 'ok') {

                        Swal.fire({
                            icon: 'success',
                            title: estadoNuevo == 0 ?
                                'Producto ocultado' : 'Producto activado',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {

                            // RECARGAR LA PÁGINA
                            location.reload();

                        });

                    }

                });

        }

    });

}




/////////////////////////////////////////////////////////
//////////////   Scripts para modal de edición ///////////
/////////////////////////////////////////////////////////

let variantesEditables = []; // Arreglo para almacenar tanto las variantes existentes como las nuevas

async function abrirModalEditar(id) {
    try {
        const respuesta = await fetch(
            `../../controllers/productos.php?accion=obtener_producto&id=${id}`
        );

        const producto = await respuesta.json();

        /*
        ---------------------------------
        GUARDAR ID DEL PRODUCTO
        ---------------------------------
        */
        document.getElementById('edit_id').value = producto.id;

        /*
        ---------------------------------
        LLENAR CAMPOS PRINCIPALES
        ---------------------------------
        */
        document.getElementById('edit_nombre').value = producto.nombre ?? '';
        document.getElementById('edit_sku').value = producto.sku ?? '';
        document.getElementById('edit_precio').value = producto.precio_venta ?? '';
        if (document.getElementById('edit_precio_mayorista')) {
            document.getElementById('edit_precio_mayorista').value = producto.precio_mayorista ?? '';
        }
        if (document.getElementById('edit_genero')) {
            document.getElementById('edit_genero').value = producto.genero ?? 'Mujer';
        }
        if (document.getElementById('edit_tipo')) {
            document.getElementById('edit_tipo').value = producto.tipo ?? 'Perfume';
        }
        document.getElementById('edit_stock_minimo').value = producto.stock_minimo ?? '';
        document.getElementById('edit_stock_maximo').value = producto.stock_maximo ?? '';
        document.getElementById('edit_descripcion').value = producto.descripcion ?? '';

        if (document.getElementById('edit_categoria')) {
            document.getElementById('edit_categoria').value = producto.categoria_id ?? '';
        }

        if (document.getElementById('edit_marca')) {
            document.getElementById('edit_marca').value = producto.marca_id ?? '';
        }

        if (document.getElementById('edit_proveedor')) {
            document.getElementById('edit_proveedor').value = producto.proveedor_id ?? '';
        }

        /*
        ---------------------------------
        IMAGEN PRINCIPAL
        ---------------------------------
        */
        if (document.getElementById('edit_imagen')) {
            document.getElementById('edit_imagen').src =
                producto.imagen_url ?
                    '../../' + producto.imagen_url :
                    'https://via.placeholder.com/400';
        }

        if (document.getElementById('edit_input_imagen')) {
            document.getElementById('edit_input_imagen').value = '';
        }

        /*
        ---------------------------------
        CARGAR Y VALIDAR VARIANTES
        ---------------------------------
        */
        await cargarVariantesEdicion(producto.id);

        /*
        ---------------------------------
        ABRIR MODAL
        ---------------------------------
        */
        const modal = document.getElementById('modalEditar');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

    } catch (error) {
        console.error(error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'No se pudo cargar el producto'
        });
    }
}


/*
--------------------------------------------------
CARGAR Y RENDERIZAR VARIANTES EN EDICIÓN
--------------------------------------------------
*/
async function cargarVariantesEdicion(productoId) {
    let btnAccion = document.getElementById('btn-accion-variante');
    if (btnAccion) {
        btnAccion.style.display = 'flex';
        btnAccion.setAttribute('onclick', 'abrirSubModalVarianteEdit()');
    }

    try {
        const response = await fetch(`../../controllers/productos.php?accion=obtener_variantes&producto_id=${productoId}`);
        const variantes = await response.json();

        variantesEditables = []; // Reiniciar arreglo

        if (variantes && variantes.length > 0) {
            variantes.forEach(v => {
                variantesEditables.push({
                    id: v.id, // ID real en base de datos
                    nombre: v.nombre_variante,
                    color: v.color || '',
                    medida: v.medida || '',
                    sku: v.sku_variante || '',
                    precio_venta: v.precio_venta || 0,
                    precio_mayorista: v.precio_mayorista || '',
                    stock_minimo: v.stock_minimo || 5,
                    stock_maximo: v.stock_maximo || 50,
                    imagen_url: v.imagen_url || null,
                    imagen_file: null, // Para nuevas imágenes si se suben
                    es_nueva: false
                });
            });
        }
        renderizarListaVariantesEdit();
    } catch (error) {
        console.error('Error al cargar variantes:', error);
        let contenedor = document.getElementById('contenedor-variantes-edit');
        if (contenedor) {
            contenedor.innerHTML = '<span class="text-red-500 font-medium text-xs p-2">Error al cargar las variantes.</span>';
        }
    }
}

function renderizarListaVariantesEdit() {
    const contenedor = document.getElementById('contenedor-variantes-edit');
    if (!contenedor) return;

    if (variantesEditables.length === 0) {
        contenedor.innerHTML = '<span class="text-zinc-400 italic text-[11px]">Sin presentaciones adicionales. Haga clic en "Añadir variante" para crear una.</span>';
        return;
    }

    contenedor.innerHTML = '';
    variantesEditables.forEach((v, index) => {
        let previewImg = 'https://via.placeholder.com/200';
        if (v.imagen_file) {
            previewImg = URL.createObjectURL(v.imagen_file);
        } else if (v.imagen_url) {
            previewImg = `../../${v.imagen_url}`;
        }

        contenedor.innerHTML += `
            <div class="bg-white border border-rose-200/90 p-4 rounded-2xl shadow-xs variante-item space-y-3 relative group transition-all hover:border-rose-300">
                <div class="flex items-center justify-between gap-2 border-b border-rose-100 pb-2">
                    <div class="flex items-center gap-2.5 w-full">
                        <label class="relative group/img cursor-pointer shrink-0" title="Cambiar imagen de la variante">
                            <input type="file" accept="image/*" class="hidden" onchange="cambiarImagenVarianteEdit(this, ${index})">
                            <img src="${previewImg}" class="w-10 h-10 rounded-xl object-cover border border-rose-200 shadow-2xs group-hover/img:opacity-75 transition-opacity">
                            <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover/img:opacity-100 bg-black/40 rounded-xl text-white text-[9px]">
                                <i class="ph-bold ph-camera"></i>
                            </div>
                        </label>
                        <input type="text" value="${v.nombre}" onchange="actualizarCampoVar(${index}, 'nombre', this.value)" placeholder="Presentación (Ej: 50 ml)" class="w-full px-3 py-1.5 bg-rose-50/50 border border-rose-200 rounded-xl text-sm font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <button type="button" onclick="eliminarVarianteEdit(${index})" class="w-9 h-9 rounded-xl bg-red-50 text-red-500 hover:bg-red-100 flex items-center justify-center transition-colors cursor-pointer shrink-0" title="Eliminar variante">
                        <i class="ph-bold ph-trash text-sm"></i>
                    </button>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-7 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Color (Opc.)</label>
                        <input type="text" value="${v.color || ''}" onchange="actualizarCampoVar(${index}, 'color', this.value)" placeholder="Ej: Rojo" class="w-full px-3 py-2 bg-rose-50/30 border border-rose-200 rounded-xl text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Medida</label>
                        <input type="text" value="${v.medida || ''}" onchange="actualizarCampoVar(${index}, 'medida', this.value)" placeholder="Ej: 50ml" class="w-full px-3 py-2 bg-rose-50/30 border border-rose-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">SKU Variante</label>
                        <input type="text" value="${v.sku}" onchange="actualizarCampoVar(${index}, 'sku', this.value)" placeholder="SKU único" class="w-full px-3 py-2 bg-rose-50/30 border border-rose-200 rounded-xl text-xs font-semibold text-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Precio Detalle ($)</label>
                        <input type="number" step="0.01" value="${v.precio_venta}" onchange="actualizarCampoVar(${index}, 'precio_venta', this.value)" placeholder="0.00" class="w-full px-3 py-2 bg-rose-50/30 border border-rose-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-amber-800 uppercase tracking-wider mb-1">P. Mayorista ($)</label>
                        <input type="number" step="0.01" value="${v.precio_mayorista || ''}" onchange="actualizarCampoVar(${index}, 'precio_mayorista', this.value)" placeholder="0.00" class="w-full px-3 py-2 bg-amber-50/40 border border-amber-200 rounded-xl text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-amber-400" title="Precio para ventas al por mayor">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Mínimo</label>
                        <input type="number" value="${v.stock_minimo}" onchange="actualizarCampoVar(${index}, 'stock_minimo', this.value)" placeholder="0" class="w-full px-3 py-2 bg-zinc-50 border border-zinc-200 rounded-xl text-xs font-bold text-center text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-rose-800 uppercase tracking-wider mb-1">Máximo</label>
                        <input type="number" value="${v.stock_maximo}" onchange="actualizarCampoVar(${index}, 'stock_maximo', this.value)" placeholder="0" class="w-full px-3 py-2 bg-zinc-50 border border-zinc-200 rounded-xl text-xs font-bold text-center text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                    </div>
                </div>
            </div>
        `;
    });
}

function actualizarCampoVar(index, campo, valor) {
    variantesEditables[index][campo] = valor.trim();
}

function cambiarImagenVarianteEdit(input, index) {
    if (input.files && input.files[0]) {
        variantesEditables[index].imagen_file = input.files[0];
        renderizarListaVariantesEdit();
    }
}

function eliminarVarianteEdit(index) {
    variantesEditables.splice(index, 1);
    renderizarListaVariantesEdit();
}


/*
--------------------------------------------------
CONTROL DEL SUB-MODAL FLOTANTE EXCLUSIVO DE EDICIÓN
--------------------------------------------------
*/
function abrirSubModalVarianteEdit() {
    if (document.getElementById('edit_sub_var_nombre')) document.getElementById('edit_sub_var_nombre').value = '';
    if (document.getElementById('edit_sub_var_color')) document.getElementById('edit_sub_var_color').value = '';
    if (document.getElementById('edit_sub_var_medida')) document.getElementById('edit_sub_var_medida').value = '';
    const inputVarSkuEdit = document.getElementById('edit_sub_var_sku');
    if (inputVarSkuEdit) {
        inputVarSkuEdit.value = '';
        inputVarSkuEdit.dataset.manual = '0';
    }
    if (document.getElementById('edit_sub_var_pventa')) document.getElementById('edit_sub_var_pventa').value = '';
    if (document.getElementById('edit_sub_var_pmayorista')) document.getElementById('edit_sub_var_pmayorista').value = '';
    if (document.getElementById('edit_sub_var_min')) document.getElementById('edit_sub_var_min').value = '5';
    if (document.getElementById('edit_sub_var_max')) document.getElementById('edit_sub_var_max').value = '50';
    if (document.getElementById('edit_sub_var_input_imagen')) document.getElementById('edit_sub_var_input_imagen').value = '';
    if (document.getElementById('edit_sub_var_imagen')) document.getElementById('edit_sub_var_imagen').src = 'https://via.placeholder.com/200';

    const subModal = document.getElementById('modalAgregarVarianteEdit');
    if (subModal) {
        subModal.classList.remove('hidden');
        subModal.classList.add('flex');
    }

    generarSkuVarianteAuto('edit', true);
}

function cerrarSubModalVarianteEdit() {
    const subModal = document.getElementById('modalAgregarVarianteEdit');
    if (subModal) {
        subModal.classList.add('hidden');
        subModal.classList.remove('flex');
    }
}

async function guardarVarianteTemporalEdit() {
    const nombre = document.getElementById('edit_sub_var_nombre')?.value.trim() || '';
    const color = document.getElementById('edit_sub_var_color')?.value.trim() || '';
    const medida = document.getElementById('edit_sub_var_medida')?.value.trim() || '';
    let sku = document.getElementById('edit_sub_var_sku')?.value.trim() || '';
    const pventa = document.getElementById('edit_sub_var_pventa')?.value || '';
    const pmayorista = document.getElementById('edit_sub_var_pmayorista')?.value || '';
    const min = document.getElementById('edit_sub_var_min')?.value || '';
    const max = document.getElementById('edit_sub_var_max')?.value || '';
    const imagenFile = document.getElementById('edit_sub_var_input_imagen')?.files[0] || null;

    if (!sku && nombre) {
        sku = await generarSkuVarianteAuto('edit', true) || '';
    }

    if (!nombre || !medida || !sku || !pventa || !min || !max) {
        Swal.fire({
            icon: 'warning',
            title: 'Campos incompletos',
            text: 'Debe llenar todos los campos obligatorios de la variante. El color, precio mayorista y la imagen son opcionales.'
        });
        return;
    }

    // Agregar la nueva variante al arreglo global de edición y renderizar de inmediato
    variantesEditables.push({
        id: null, // ID nulo indica que es una variante nueva
        nombre: nombre,
        color: color,
        medida: medida,
        sku: sku,
        precio_venta: pventa,
        precio_mayorista: pmayorista,
        stock_minimo: min,
        stock_maximo: max,
        imagen_url: null,
        imagen_file: imagenFile,
        es_nueva: true
    });

    renderizarListaVariantesEdit();
    cerrarSubModalVarianteEdit();
}


/*
---------------------------------
CERRAR MODAL PRINCIPAL EDITAR
---------------------------------
*/
function closeModal() {
    const modal = document.getElementById('modalEditar');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}


/*
---------------------------------
GUARDAR CAMBIOS (PRINCIPAL + VARIANTES)
---------------------------------
*/
async function saveChanges() {
    const confirmar = await Swal.fire({
        title: '¿Guardar cambios?',
        text: 'Se actualizará la información del producto y sus presentaciones.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Guardar',
        cancelButtonText: 'Cancelar'
    });

    if (!confirmar.isConfirmed) return;

    const formData = new FormData();

    formData.append('accion', 'guardar_edicion');
    formData.append('id', document.getElementById('edit_id').value);
    formData.append('nombre', document.getElementById('edit_nombre').value);
    formData.append('sku', document.getElementById('edit_sku').value);
    formData.append('precio', document.getElementById('edit_precio').value);
    formData.append('precio_mayorista', document.getElementById('edit_precio_mayorista')?.value || '');
    formData.append('genero', document.getElementById('edit_genero')?.value || 'Mujer');
    formData.append('tipo', document.getElementById('edit_tipo')?.value || 'Perfume');
    formData.append('stock_minimo', document.getElementById('edit_stock_minimo').value);
    formData.append('stock_maximo', document.getElementById('edit_stock_maximo').value);
    formData.append('descripcion', document.getElementById('edit_descripcion').value);

    if (document.getElementById('edit_categoria')) {
        formData.append('categoria_id', document.getElementById('edit_categoria').value);
    }

    if (document.getElementById('edit_marca')) {
        formData.append('marca_id', document.getElementById('edit_marca').value);
    }

    if (document.getElementById('edit_proveedor')) {
        formData.append('proveedor_id', document.getElementById('edit_proveedor').value);
    }

    // Mapear y enviar las variantes actuales del arreglo de control de edición
    let variantesMetadatos = variantesEditables.map((v, index) => {
        return {
            id: v.id || null,
            nombre: v.nombre,
            color: v.color,
            medida: v.medida,
            sku: v.sku,
            precio_venta: v.precio_venta,
            precio_mayorista: v.precio_mayorista || null,
            stock_minimo: v.stock_minimo,
            stock_maximo: v.stock_maximo,
            tiene_imagen: v.imagen_file ? true : false,
            indice_imagen: index
        };
    });

    formData.append('variantes', JSON.stringify(variantesMetadatos));

    // Adjuntar los archivos de imagen modificados o nuevos de las variantes
    variantesEditables.forEach((v, index) => {
        if (v.imagen_file) {
            formData.append(`variante_imagen_edit_${index}`, v.imagen_file);
        }
    });

    const imagenPrincipal = document.getElementById('edit_input_imagen').files[0];
    if (imagenPrincipal) {
        formData.append('imagen', imagenPrincipal);
    }

    try {
        const respuesta = await fetch(
            '../../controllers/productos.php', {
                method: 'POST',
                body: formData
            }
        );

        const data = await respuesta.json();

        if (data.estado === 'sku_duplicado') {
            Swal.fire({
                icon: 'warning',
                title: 'SKU duplicado',
                text: 'Ese código ya pertenece a otro producto o variante.'
            });
            return;
        }

        if (data.estado === 'ok') {
            Swal.fire({
                icon: 'success',
                title: 'Guardado',
                text: 'Producto actualizado correctamente',
                timer: 1800,
                showConfirmButton: false
            }).then(() => {
                location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.mensaje || 'No se pudo completar la acción'
            });
        }

    } catch (error) {
        console.log(error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'No se pudo guardar'
        });
    }
}

// Previsualización de imagen principal en edición
const inputImgEdit = document.getElementById('edit_input_imagen');
if (inputImgEdit) {
    inputImgEdit.addEventListener('change', function () {
        if (this.files[0]) {
            document.getElementById('edit_imagen').src = URL.createObjectURL(this.files[0]);
        }
    });
}

// Previsualización de imagen en el sub-modal de variantes de edición de forma segura
document.addEventListener('DOMContentLoaded', () => {
    const inputSubImgEdit = document.getElementById('edit_sub_var_input_imagen');
    if (inputSubImgEdit) {
        inputSubImgEdit.addEventListener('change', function () {
            if (this.files[0]) {
                const imgPreview = document.getElementById('edit_sub_var_imagen');
                if (imgPreview) {
                    imgPreview.src = URL.createObjectURL(this.files[0]);
                }
            }
        });
    }
});



///////////////////////////////////////////////////////////////////////////////////////////////
//////////// Script para validar y mostrar preview de la imagen al editar un producto/////////
/////////////////////////////////////////////////////////////////////////////////////////////

document
    .getElementById('edit_input_imagen')
    .addEventListener('change', function (e) {

        const archivo =
            e.target.files[0];

        if (!archivo) return;

        /*
        VALIDAR TAMAÑO (5MB)
        */

        if (archivo.size > 5 * 1024 * 1024) {

            Swal.fire({
                icon: 'warning',
                title: 'Imagen muy grande',
                text: 'Máximo permitido: 5MB'
            });

            this.value = '';

            return;

        }

        /*
        MOSTRAR PREVIEW
        */

        const reader =
            new FileReader();

        reader.onload =
            function (event) {

                document
                    .getElementById('edit_imagen')
                    .src =
                    event.target.result;

            };

        reader.readAsDataURL(archivo);

    });





///////////////////////////////////////////////////////////////////////////////////////////
////////////////////////// Scripts para modal de agregar producto ////////////////////////
/////////////////////////////////////////////////////////////////////////////////////////

// ============================================================================
// GENERACIÓN AUTOMÁTICA DE SKU (PRODUCTO PRINCIPAL Y VARIANTES)
// ============================================================================
let _skuReqProdSeq = 0;
let _skuReqVarSeq = 0;
let _skuTimerProd = null;
let _skuTimerVarAdd = null;
let _skuTimerVarEdit = null;

async function generarSkuProductoAuto(forzar = false) {
    const inputSku = document.getElementById('add_sku');
    if (!inputSku) return '';

    if (!forzar && inputSku.dataset.manual === '1') {
        return inputSku.value.trim();
    }
    if (forzar) {
        inputSku.dataset.manual = '0';
    }

    const nombre = document.getElementById('add_nombre')?.value.trim() || '';
    const marcaId = document.getElementById('add_marca')?.value || '';
    const tipo = document.getElementById('add_tipo')?.value || 'Perfume';

    const reqId = ++_skuReqProdSeq;
    const params = new URLSearchParams({
        accion: 'generar_sku',
        nombre: nombre,
        marca_id: marcaId,
        tipo: tipo
    });

    try {
        const res = await fetch(`../../controllers/productos.php?${params.toString()}`);
        const data = await res.json();
        if (reqId === _skuReqProdSeq && data && data.estado === 'ok' && data.sku) {
            if (forzar || inputSku.dataset.manual !== '1') {
                inputSku.value = data.sku;
            }
            return data.sku;
        }
    } catch (e) {
        console.error('Error al generar SKU automático:', e);
    }
    return inputSku.value.trim();
}

async function generarSkuVarianteAuto(modo = 'add', forzar = false) {
    const esEdit = (modo === 'edit');
    const inputSku = document.getElementById(esEdit ? 'edit_sub_var_sku' : 'sub_var_sku');
    if (!inputSku) return '';

    if (!forzar && inputSku.dataset.manual === '1') {
        return inputSku.value.trim();
    }
    if (forzar) {
        inputSku.dataset.manual = '0';
    }

    const nombreVar = document.getElementById(esEdit ? 'edit_sub_var_nombre' : 'sub_var_nombre')?.value.trim() || '';
    const medidaVar = document.getElementById(esEdit ? 'edit_sub_var_medida' : 'sub_var_medida')?.value.trim() || '';
    const skuPadre = document.getElementById(esEdit ? 'edit_sku' : 'add_sku')?.value.trim() || '';
    const marcaId = document.getElementById(esEdit ? 'edit_marca' : 'add_marca')?.value || '';
    const tipo = document.getElementById(esEdit ? 'edit_tipo' : 'add_tipo')?.value || 'Perfume';

    const listaExistentes = esEdit ? variantesEditables : variantesAgregadas;
    const excluir = [
        skuPadre,
        ...listaExistentes.map(v => (v.sku || '').trim())
    ].filter(Boolean);

    const reqId = ++_skuReqVarSeq;
    const params = new URLSearchParams({
        accion: 'generar_sku',
        es_variante: '1',
        nombre: nombreVar,
        medida: medidaVar,
        sku_padre: skuPadre,
        marca_id: marcaId,
        tipo: tipo,
        excluir: excluir.join(',')
    });

    try {
        const res = await fetch(`../../controllers/productos.php?${params.toString()}`);
        const data = await res.json();
        if (reqId === _skuReqVarSeq && data && data.estado === 'ok' && data.sku) {
            if (forzar || inputSku.dataset.manual !== '1') {
                inputSku.value = data.sku;
            }
            return data.sku;
        }
    } catch (e) {
        console.error('Error al generar SKU de variante:', e);
    }
    return inputSku.value.trim();
}

document.addEventListener('DOMContentLoaded', () => {
    const addNombre = document.getElementById('add_nombre');
    const addMarca  = document.getElementById('add_marca');
    const addTipo   = document.getElementById('add_tipo');
    const addSku    = document.getElementById('add_sku');

    if (addSku) {
        addSku.addEventListener('input', () => {
            addSku.dataset.manual = addSku.value.trim() !== '' ? '1' : '0';
        });
    }
    if (addNombre) {
        addNombre.addEventListener('input', () => {
            clearTimeout(_skuTimerProd);
            _skuTimerProd = setTimeout(() => generarSkuProductoAuto(false), 240);
        });
    }
    if (addMarca) {
        addMarca.addEventListener('change', () => generarSkuProductoAuto(false));
    }
    if (addTipo) {
        addTipo.addEventListener('change', () => generarSkuProductoAuto(false));
    }

    // Sub-modal variantes (Agregar)
    const subVarNombre = document.getElementById('sub_var_nombre');
    const subVarMedida = document.getElementById('sub_var_medida');
    const subVarSku    = document.getElementById('sub_var_sku');

    if (subVarSku) {
        subVarSku.addEventListener('input', () => {
            subVarSku.dataset.manual = subVarSku.value.trim() !== '' ? '1' : '0';
        });
    }
    if (subVarNombre) {
        subVarNombre.addEventListener('input', () => {
            clearTimeout(_skuTimerVarAdd);
            _skuTimerVarAdd = setTimeout(() => generarSkuVarianteAuto('add', false), 240);
        });
    }
    if (subVarMedida) {
        subVarMedida.addEventListener('input', () => {
            clearTimeout(_skuTimerVarAdd);
            _skuTimerVarAdd = setTimeout(() => generarSkuVarianteAuto('add', false), 240);
        });
    }

    // Sub-modal variantes (Editar)
    const editSubVarNombre = document.getElementById('edit_sub_var_nombre');
    const editSubVarMedida = document.getElementById('edit_sub_var_medida');
    const editSubVarSku    = document.getElementById('edit_sub_var_sku');

    if (editSubVarSku) {
        editSubVarSku.addEventListener('input', () => {
            editSubVarSku.dataset.manual = editSubVarSku.value.trim() !== '' ? '1' : '0';
        });
    }
    if (editSubVarNombre) {
        editSubVarNombre.addEventListener('input', () => {
            clearTimeout(_skuTimerVarEdit);
            _skuTimerVarEdit = setTimeout(() => generarSkuVarianteAuto('edit', false), 240);
        });
    }
    if (editSubVarMedida) {
        editSubVarMedida.addEventListener('input', () => {
            clearTimeout(_skuTimerVarEdit);
            _skuTimerVarEdit = setTimeout(() => generarSkuVarianteAuto('edit', false), 240);
        });
    }
});

// Arreglo temporal para almacenar las variantes creadas antes de guardar el producto principal
let variantesAgregadas = [];

function abrirModalAgregar() {
    const modal = document.getElementById('modalAgregar');
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
    const inputSku = document.getElementById('add_sku');
    if (inputSku && inputSku.value.trim() === '') {
        inputSku.dataset.manual = '0';
        generarSkuProductoAuto(true);
    }
}

function closeModalAgregar() {
    const modal = document.getElementById('modalAgregar');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    /* LIMPIAR CAMPOS PRINCIPALES */
    if (document.getElementById('add_nombre')) document.getElementById('add_nombre').value = '';
    const addSkuEl = document.getElementById('add_sku');
    if (addSkuEl) {
        addSkuEl.value = '';
        addSkuEl.dataset.manual = '0';
    }
    if (document.getElementById('add_precio')) document.getElementById('add_precio').value = '';
    if (document.getElementById('add_stock_minimo')) document.getElementById('add_stock_minimo').value = '';
    if (document.getElementById('add_stock_maximo')) document.getElementById('add_stock_maximo').value = '';
    if (document.getElementById('add_descripcion')) document.getElementById('add_descripcion').value = '';
    if (document.getElementById('add_categoria')) document.getElementById('add_categoria').value = '';
    if (document.getElementById('add_marca')) document.getElementById('add_marca').value = '';
    if (document.getElementById('add_proveedor')) document.getElementById('add_proveedor').value = '1';
    if (document.getElementById('add_input_imagen')) document.getElementById('add_input_imagen').value = '';
    if (document.getElementById('add_imagen')) document.getElementById('add_imagen').src = 'https://via.placeholder.com/400';
    
    // Limpiar variantes temporales
    variantesAgregadas = [];
    renderizarListaVariantesTemp();
}

/*
---------------------------------
CONTROL DEL SUB-MODAL DE VARIANTES
---------------------------------
*/

function abrirSubModalVariante() {
    // Limpiar inputs del sub-modal al abrir
    if (document.getElementById('sub_var_nombre')) document.getElementById('sub_var_nombre').value = '';
    if (document.getElementById('sub_var_color')) document.getElementById('sub_var_color').value = '';
    if (document.getElementById('sub_var_medida')) document.getElementById('sub_var_medida').value = '';
    const inputSubSku = document.getElementById('sub_var_sku');
    if (inputSubSku) {
        inputSubSku.value = '';
        inputSubSku.dataset.manual = '0';
    }
    if (document.getElementById('sub_var_pventa')) document.getElementById('sub_var_pventa').value = '';
    if (document.getElementById('sub_var_pmayorista')) document.getElementById('sub_var_pmayorista').value = '';
    if (document.getElementById('sub_var_min')) document.getElementById('sub_var_min').value = '5';
    if (document.getElementById('sub_var_max')) document.getElementById('sub_var_max').value = '50';
    if (document.getElementById('sub_var_input_imagen')) document.getElementById('sub_var_input_imagen').value = '';
    if (document.getElementById('sub_var_imagen')) document.getElementById('sub_var_imagen').src = 'https://via.placeholder.com/200';

    const subModal = document.getElementById('modalAgregarVariante');
    if (subModal) {
        subModal.classList.remove('hidden');
        subModal.classList.add('flex');
    }

    generarSkuVarianteAuto('add', true);
}

function cerrarSubModalVariante() {
    const subModal = document.getElementById('modalAgregarVariante');
    if (subModal) {
        subModal.classList.add('hidden');
        subModal.classList.remove('flex');
    }
}

async function guardarVarianteTemporal() {
    const nombre = document.getElementById('sub_var_nombre')?.value.trim() || '';
    const color = document.getElementById('sub_var_color')?.value.trim() || '';
    const medida = document.getElementById('sub_var_medida')?.value.trim() || '';
    let sku = document.getElementById('sub_var_sku')?.value.trim() || '';
    const pventa = document.getElementById('sub_var_pventa')?.value || '';
    const pmayorista = document.getElementById('sub_var_pmayorista')?.value || '';
    const min = document.getElementById('sub_var_min')?.value || '';
    const max = document.getElementById('sub_var_max')?.value || '';
    const imagenFile = document.getElementById('sub_var_input_imagen')?.files[0] || null;

    if (!sku && nombre) {
        sku = await generarSkuVarianteAuto('add', true) || '';
    }

    // VALIDACIÓN: Todos obligatorios EXCEPTO el color, precio mayorista y la imagen.
    if (!nombre || !medida || !sku || !pventa || !min || !max) {
        Swal.fire({
            icon: 'warning',
            title: 'Campos incompletos en la variante',
            text: 'Debe llenar todos los campos obligatorios de la variante. El color, precio mayorista y la imagen son opcionales.'
        });
        return;
    }

    // Guardar en el arreglo temporal (stock_actual nace en 0)
    variantesAgregadas.push({
        nombre: nombre,
        color: color,
        medida: medida,
        sku: sku,
        precio_venta: pventa,
        precio_mayorista: pmayorista,
        stock_actual: 0, // Nace en 0, se incrementa mediante compras
        stock_minimo: min,
        stock_maximo: max,
        imagen: imagenFile
    });

    renderizarListaVariantesTemp();
    cerrarSubModalVariante();
}

function eliminarVarianteTemporal(index) {
    variantesAgregadas.splice(index, 1);
    renderizarListaVariantesTemp();
}

function renderizarListaVariantesTemp() {
    const contenedor = document.getElementById('contenedor-variantes-add');
    if (!contenedor) return;

    if (variantesAgregadas.length === 0) {
        contenedor.innerHTML = '<span class="text-zinc-400 italic text-[11px]">Sin variantes adicionales (Opcional).</span>';
        return;
    }

    contenedor.innerHTML = '';
    variantesAgregadas.forEach((v, index) => {
        let previewImg = v.imagen ? URL.createObjectURL(v.imagen) : 'https://via.placeholder.com/200';
        let mayoristaHtml = v.precio_mayorista ? ` &bull; <span class="text-amber-700 font-bold">Mayorista: $${v.precio_mayorista}</span>` : '';
        contenedor.innerHTML += `
            <div class="flex items-center justify-between bg-white border border-rose-200 p-2.5 rounded-xl shadow-2xs gap-3">
                <div class="flex items-center gap-2.5">
                    <img src="${previewImg}" class="w-10 h-10 rounded-lg object-cover border border-rose-100">
                    <div>
                        <span class="font-bold text-noir text-xs block">${v.nombre} <span class="text-[10px] font-normal text-zinc-500">(${v.medida || 'N/D'})</span></span>
                        <span class="text-[10px] text-rose-700 font-medium">SKU: ${v.sku || 'N/D'} &bull; Venta: $${v.precio_venta}${mayoristaHtml} &bull; Stock: ${v.stock_actual}</span>
                    </div>
                </div>
                <button type="button" onclick="eliminarVarianteTemporal(${index})" class="w-7 h-7 rounded-lg bg-red-50 text-red-500 hover:bg-red-100 flex items-center justify-center transition-colors cursor-pointer shrink-0" title="Eliminar">
                    <i class="ph-bold ph-trash text-xs"></i>
                </button>
            </div>
        `;
    });
}

/*
---------------------------------
PREVISUALIZAR IMÁGENES
---------------------------------
*/

const inputImagenAdd = document.getElementById('add_input_imagen');
if (inputImagenAdd) {
    inputImagenAdd.addEventListener('change', function () {
        if (this.files[0]) {
            const imgElement = document.getElementById('add_imagen');
            if (imgElement) {
                imgElement.src = URL.createObjectURL(this.files[0]);
            }
        }
    });
}

const inputSubImagenAdd = document.getElementById('sub_var_input_imagen');
if (inputSubImagenAdd) {
    inputSubImagenAdd.addEventListener('change', function () {
        if (this.files[0]) {
            const imgSubElement = document.getElementById('sub_var_imagen');
            if (imgSubElement) {
                imgSubElement.src = URL.createObjectURL(this.files[0]);
            }
        }
    });
}

/*
---------------------------------
GUARDAR PRODUCTO (CON LAS VARIANTES E IMÁGENES)
---------------------------------
*/

async function saveProducto() {
    const nombre = document.getElementById('add_nombre')?.value.trim() || '';
    let sku = document.getElementById('add_sku')?.value.trim() || '';
    const precio = document.getElementById('add_precio')?.value || '';
    const categoria = document.getElementById('add_categoria')?.value || '';
    const proveedor = document.getElementById('add_proveedor')?.value || '1';
    const stockMin = document.getElementById('add_stock_minimo')?.value || '';
    const stockMax = document.getElementById('add_stock_maximo')?.value || '';

    if (nombre === '' || precio === '' || categoria === '' || stockMin === '' || stockMax === '') {
        Swal.fire({
            icon: 'warning',
            title: 'Campos principales incompletos',
            text: 'Debe completar los campos obligatorios del producto base (Nombre, Precio, Categoría, Stock Mínimo y Máximo).'
        });
        return;
    }

    if (sku === '') {
        sku = await generarSkuProductoAuto(true) || '';
    }

    const confirmar = await Swal.fire({
        title: '¿Guardar producto?',
        text: 'Se agregará al inventario con sus respectivas presentaciones e imágenes.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Guardar',
        cancelButtonText: 'Cancelar'
    });

    if (!confirmar.isConfirmed) return;

    const formData = new FormData();
    formData.append('accion', 'guardar_producto');
    formData.append('nombre', nombre);
    formData.append('sku', sku);
    formData.append('precio', precio);
    formData.append('precio_mayorista', document.getElementById('add_precio_mayorista')?.value || '');
    formData.append('genero', document.getElementById('add_genero')?.value || 'Mujer');
    formData.append('tipo', document.getElementById('add_tipo')?.value || 'Perfume');
    formData.append('categoria', categoria);
    formData.append('marca_id', document.getElementById('add_marca')?.value || '');
    formData.append('proveedor_id', proveedor);
    formData.append('stock_minimo', stockMin);
    formData.append('stock_maximo', stockMax);
    formData.append('descripcion', document.getElementById('add_descripcion')?.value || '');

    let variantesMetadatos = variantesAgregadas.map((v, idx) => {
        return {
            nombre: v.nombre,
            color: v.color,
            medida: v.medida,
            sku: v.sku,
            precio_venta: v.precio_venta,
            precio_mayorista: v.precio_mayorista || null,
            stock_actual: v.stock_actual,
            stock_minimo: v.stock_minimo,
            stock_maximo: v.stock_maximo,
            tiene_imagen: v.imagen ? true : false,
            index_imagen: idx
        };
    });

    formData.append('variantes', JSON.stringify(variantesMetadatos));

    variantesAgregadas.forEach((v, idx) => {
        if (v.imagen) {
            formData.append(`variante_imagen_${idx}`, v.imagen);
        }
    });

    const imagenInput = document.getElementById('add_input_imagen');
    if (imagenInput && imagenInput.files[0]) {
        formData.append('imagen', imagenInput.files[0]);
    }

    try {
        const respuesta = await fetch('../../controllers/productos.php', {
            method: 'POST',
            body: formData
        });

        const data = await respuesta.json();

        if (data.estado === 'sku_duplicado') {
            Swal.fire({
                icon: 'warning',
                title: 'SKU duplicado',
                text: 'Ese SKU ya existe'
            });
            return;
        }

        if (data.estado === 'ok') {
            await Swal.fire({
                icon: 'success',
                title: 'Producto agregado',
                text: 'Se guardó correctamente con sus variantes',
                timer: 1800,
                showConfirmButton: false
            });

            closeModalAgregar();
            location.reload();
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.mensaje || 'No se pudo completar la acción'
            });
        }

    } catch (error) {
        console.log(error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'No se pudo conectar con el servidor'
        });
    }
}


////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////// Scripts para paginación de productos ////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

let pagina = 1;

function renderTabla() {
    // Apuntamos al tbody correcto de tu tabla de inventario
    const filas = $('#cuerpo-inventario tr');
    const total = filas.length;
    const mostrar = $('#productosPorPagina').val();

    if (mostrar === 'todos') {
        filas.show();
        $('#textoMostrando').text(`Mostrando ${total} productos en total`);
        $('#paginacion').empty();
        return;
    }

    const porPagina = parseInt(mostrar);
    const totalPaginas = Math.ceil(total / porPagina) || 1;

    // Ajustar si la página actual excede el total de páginas tras un filtro
    if (pagina > totalPaginas) {
        pagina = totalPaginas;
    }

    const inicio = (pagina - 1) * porPagina;
    const fin = inicio + porPagina;

    filas.hide();
    filas.slice(inicio, fin).show();

    const registrosMostrados = Math.min(fin, total);
    $('#textoMostrando').text(`Mostrando del ${total > 0 ? inicio + 1 : 0} al ${registrosMostrados} de ${total} productos`);

    let botones = '';

    // Botón Anterior (Deshabilitado o no se muestra si estamos en la 1)
    if (pagina > 1) {
        botones += `
            <button onclick="cambiarPagina(${pagina - 1})" class="w-9 h-9 rounded-xl bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 flex items-center justify-center transition-all cursor-pointer shadow-2xs" title="Anterior">
                <span class="material-symbols-outlined text-sm">chevron_left</span>
            </button>
        `;
    } else {
        botones += `
            <button disabled class="w-9 h-9 rounded-xl bg-zinc-100 border border-zinc-200 text-zinc-300 flex items-center justify-center cursor-not-allowed shadow-2xs">
                <span class="material-symbols-outlined text-sm">chevron_left</span>
            </button>
        `;
    }

    // Indicador de Página Actual
    botones += `
        <div class="px-3.5 h-9 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-bold flex items-center justify-center shadow-2xs">
            Página ${pagina} de ${totalPaginas}
        </div>
    `;

    // Botón Siguiente (Deshabilitado o no se muestra si estamos en la última)
    if (pagina < totalPaginas) {
        botones += `
            <button onclick="cambiarPagina(${pagina + 1})" class="w-9 h-9 rounded-xl bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 flex items-center justify-center transition-all cursor-pointer shadow-2xs" title="Siguiente">
                <span class="material-symbols-outlined text-sm">chevron_right</span>
            </button>
        `;
    } else {
        botones += `
            <button disabled class="w-9 h-9 rounded-xl bg-zinc-100 border border-zinc-200 text-zinc-300 flex items-center justify-center cursor-not-allowed shadow-2xs">
                <span class="material-symbols-outlined text-sm">chevron_right</span>
            </button>
        `;
    }

    $('#paginacion').html(botones);
}

function cambiarPagina(num) {
    pagina = num;
    renderTabla();
}

$('#productosPorPagina').change(function () {
    pagina = 1;
    renderTabla();
});

// Inicializar la tabla al cargar la vista
$(document).ready(function () {
    renderTabla();
});

//////////////////////////////////////////////////////////////////////////////////////////////
//////////////////////////// Scripts para modal de ver producto ////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////////////////

/*
--------------------------
ABRIR MODAL VER
--------------------------
*/

function abrirModalVer(fila) {

    const modal =
        document.getElementById(
            'modalVerProducto'
        );

    document.getElementById(
        'view_nombre'
    ).textContent =
        fila.dataset.nombre;

    document.getElementById(
        'view_sku'
    ).textContent =
        fila.dataset.sku;

    document.getElementById(
        'view_precio'
    ).textContent =
        'C$ ' + fila.dataset.precio;

    if (document.getElementById('view_precio_mayorista')) {
        document.getElementById('view_precio_mayorista').textContent =
            fila.dataset.precioMayorista ? ('C$ ' + fila.dataset.precioMayorista) : 'No asignado';
    }

    if (document.getElementById('view_precio_compra')) {
        document.getElementById('view_precio_compra').textContent =
            fila.dataset.precioCompra ? ('C$ ' + fila.dataset.precioCompra) : 'Sin compra previa';
    }

    if (document.getElementById('view_genero')) {
        document.getElementById('view_genero').textContent =
            fila.dataset.genero || 'Mujer';
    }

    if (document.getElementById('view_tipo')) {
        document.getElementById('view_tipo').textContent =
            fila.dataset.tipo || 'Perfume';
    }

    document.getElementById(
        'view_categoria'
    ).textContent =
        fila.dataset.categoria;

    if (document.getElementById('view_marca')) {
        document.getElementById('view_marca').textContent =
            fila.dataset.marca || 'Sin marca';
    }

    if (document.getElementById('view_proveedor')) {
        document.getElementById('view_proveedor').textContent =
            fila.dataset.proveedor || 'Sin proveedor';
    }

    const stockVal = parseInt(fila.dataset.stock) || 0;
    const stockMaxVal = parseInt(fila.dataset.stockMaximo) || 0;
    const elStock = document.getElementById('view_stock');
    if (elStock) {
        if (stockMaxVal > 0 && stockVal > stockMaxVal) {
            elStock.innerHTML = `<span class="text-amber-700 font-black text-sm">${stockVal}</span> <span class="block text-[9px] text-amber-900 bg-amber-200/90 rounded px-1.5 py-0.2 mt-0.5 font-bold">⚠️ Exceso (+${stockVal - stockMaxVal})</span>`;
        } else {
            elStock.textContent = stockVal;
        }
    }

    const elStockMin = document.getElementById('view_stock_minimo');
    if (elStockMin) elStockMin.textContent = fila.dataset.stockMinimo;

    const elStockMax = document.getElementById('view_stock_maximo');
    if (elStockMax) {
        if (stockMaxVal > 0 && stockVal > stockMaxVal) {
            elStockMax.innerHTML = `<span class="text-amber-700 font-black">${stockMaxVal}</span> <span class="block text-[9px] text-amber-800 font-bold">(Superado)</span>`;
        } else {
            elStockMax.textContent = fila.dataset.stockMaximo;
        }
    }

    document.getElementById(
        'view_estado'
    ).textContent =
        fila.dataset.estado;

    document.getElementById(
        'view_descripcion'
    ).textContent =
        fila.dataset.descripcion;

    const imgPrincipalUrl = fila.dataset.imagen;
    document.getElementById(
        'view_imagen'
    ).src = imgPrincipalUrl;

    // ==========================================
    // CARGAR VARIANTES DINÁMICAMENTE CON IMAGEN Y STOCK
    // ==========================================
    let productoId = fila.dataset.id;
    let contenedorVariantes = document.getElementById('view_variantes');

    if (contenedorVariantes) {
        contenedorVariantes.innerHTML = '<span class="text-zinc-500 italic text-xs p-2">Cargando presentaciones e imagen...</span>';

        if (productoId) {
            fetch(`../../controllers/productos.php?accion=obtener_variantes&producto_id=${productoId}`)
                .then(response => response.json())
                .then(variantes => {
                    contenedorVariantes.innerHTML = '';

                    if (variantes && variantes.length > 0) {
                        variantes.forEach(v => {
                            // Validar si la variante tiene imagen propia, si no, usa la principal del producto
                            let imgVariante = v.imagen_url ? `../../${v.imagen_url}` : (imgPrincipalUrl || 'https://via.placeholder.com/200');

                            let vStockAct = parseInt(v.stock_actual) || 0;
                            let vStockMax = parseInt(v.stock_maximo) || 0;
                            let vExceso = vStockMax > 0 && vStockAct > vStockMax;

                            contenedorVariantes.innerHTML += `
                                <div class="bg-white border ${vExceso ? 'border-amber-300 bg-amber-50/20' : 'border-rose-200'} p-3.5 rounded-2xl shadow-xs flex flex-col md:flex-row items-start md:items-center justify-between gap-3 w-full transition-all hover:border-rose-300">
                                    <div class="flex items-center gap-3">
                                        <div class="relative w-12 h-12 rounded-xl overflow-hidden border border-rose-100 shadow-2xs shrink-0 cursor-pointer group hover:scale-105 transition-all"
                                             onclick="verImagenGrande('${imgVariante}', '${encodeURIComponent(v.nombre_variante)}', 'Presentación / Variante')"
                                             title="Clic para ver imagen más grande">
                                            <img src="${imgVariante}" class="w-full h-full object-cover">
                                            <div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white">
                                                <i class="ph-bold ph-magnifying-glass-plus text-xs"></i>
                                            </div>
                                        </div>
                                        <div>
                                            <span class="font-bold text-noir text-sm block">${v.nombre_variante} <span class="text-xs font-normal text-rose-600">(${v.medida || 'N/D'})</span></span>
                                            <span class="text-xs text-zinc-600 font-medium">SKU: <span class="font-semibold text-rose-700">${v.sku_variante || 'N/D'}</span> ${v.color ? '&bull; Color: <span class="text-noir">' + v.color + '</span>' : ''} &bull; Precio: <span class="font-bold text-noir">C$ ${v.precio_venta}</span> ${v.precio_mayorista ? '&bull; Mayorista: <span class="font-bold text-amber-700">C$ ' + Number(v.precio_mayorista).toFixed(2) + '</span>' : ''} ${v.precio_compra && Number(v.precio_compra) > 0 ? '&bull; Compra: <span class="font-bold text-zinc-700">C$ ' + Number(v.precio_compra).toFixed(2) + '</span>' : '&bull; <span class="text-zinc-400 italic">Sin compra</span>'}</span>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 text-xs w-full md:w-auto justify-between md:justify-end pt-2 md:pt-0 border-t md:border-t-0 border-rose-100">
                                        <span class="px-3 py-1.5 ${vExceso ? 'bg-amber-100 text-amber-950 border border-amber-300' : 'bg-rose-50 text-rose-900 border border-rose-200'} rounded-xl font-bold">
                                            Stock: <strong class="text-sm ${vExceso ? 'text-amber-700' : ''}">${v.stock_actual}</strong>
                                            ${vExceso ? '<span class="text-[9px] bg-amber-200/90 text-amber-950 px-1 py-0.5 rounded ml-1 font-black">Sobrestock</span>' : ''}
                                        </span>
                                        <span class="text-zinc-600 font-medium bg-zinc-50 px-2.5 py-1.5 rounded-xl border border-zinc-200">
                                            Mín: <strong class="text-noir">${v.stock_minimo}</strong> &bull; Máx: <strong class="text-noir">${v.stock_maximo}</strong>
                                        </span>
                                    </div>
                                </div>
                            `;
                        });
                    } else {
                        contenedorVariantes.innerHTML = '<span class="text-zinc-500 italic text-xs p-2">Presentación única (Sin variantes adicionales)</span>';
                    }
                })
                .catch(error => {
                    console.error('Error al cargar variantes:', error);
                    contenedorVariantes.innerHTML = '<span class="text-red-500 font-medium text-xs p-2">Error al cargar las variantes.</span>';
                });
        } else {
            contenedorVariantes.innerHTML = '<span class="text-zinc-500 italic text-xs p-2">ID de producto no válido.</span>';
        }
    }

    modal.classList.remove(
        'hidden'
    );

    modal.classList.add(
        'flex'
    );

}


/*
--------------------------
CERRAR
--------------------------
*/

function cerrarModalVer() {
    const modal = document.getElementById('modalVerProducto');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

/*
---------------------------------------------------------
VISUALIZADOR DE IMAGEN EN TAMAÑO COMPLETO (LIGHTBOX ZOOM)
---------------------------------------------------------
*/

function verImagenGrande(url, titulo = 'Perfume', subtitulo = 'Vista ampliada') {
    if (!url || url.includes('placeholder')) return;

    try {
        titulo = decodeURIComponent(titulo);
    } catch (e) {}

    const modal = document.getElementById('modal-lightbox-imagen');
    const img = document.getElementById('lightbox-img');
    const titleEl = document.getElementById('lightbox-titulo');
    const subtitleEl = document.getElementById('lightbox-subtitulo');

    if (modal && img) {
        img.src = url;
        if (titleEl) titleEl.textContent = titulo;
        if (subtitleEl) subtitleEl.textContent = subtitulo;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
}

function verImagenGrandeModalVer() {
    const imgEl = document.getElementById('view_imagen');
    const nombreEl = document.getElementById('view_nombre');
    const skuEl = document.getElementById('view_sku');
    if (imgEl && imgEl.src) {
        const titulo = nombreEl ? nombreEl.textContent : 'Detalle del Perfume';
        const subtitulo = skuEl ? `SKU: ${skuEl.textContent}` : 'Imagen principal';
        verImagenGrande(imgEl.src, titulo, subtitulo);
    }
}

function cerrarLightboxImagen(e) {
    if (e && e.target && e.target !== e.currentTarget && !e.target.closest('button')) {
        return;
    }
    const modal = document.getElementById('modal-lightbox-imagen');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

// Cerrar Lightbox con tecla Escape
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        cerrarLightboxImagen();
    }
});
