   ///////////////////////////////////////////////////////////
   ///////// Script para el menú lateral /////////////////////
   //////////////////////////////////////////////////////////
   
   const menuToggle = document.getElementById('menu-toggle');
    const closeDrawer = document.getElementById('close-drawer');
    const sideDrawer = document.getElementById('side-drawer');
    const drawerLinks = sideDrawer.querySelectorAll('nav a');

    const toggleDrawer = () => {
        sideDrawer.classList.toggle('-translate-x-full');
    };

    menuToggle.addEventListener('click', toggleDrawer);
    if (closeDrawer) closeDrawer.addEventListener('click', toggleDrawer);

    drawerLinks.forEach(link => {
        link.addEventListener('click', () => {
            sideDrawer.classList.add('-translate-x-full');
        });
    });

    // Close drawer when clicking outside on content
    document.addEventListener('click', (e) => {
        if (!sideDrawer.contains(e.target) && !menuToggle.contains(e.target) && !sideDrawer.classList.contains('-translate-x-full')) {
            sideDrawer.classList.add('-translate-x-full');
        }
    });


    //////////////////////////////////////////////////////////////////////////////////////////
   ////////////// Script para la búsqueda en tiempo real con la barra de busar///////////////
   //////////////////////////////////////////////////////////////////////////////////////////

 const buscador = document.getElementById('buscador');

    buscador.addEventListener('keyup', function() {

        let texto = buscador.value;

        fetch('../../controllers/productos.php?buscar=' + texto)

            .then(response => response.text())

            .then(data => {

                document.getElementById('tabla-productos').innerHTML = data;

            });

    });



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
    //////////////  Scripts para modal de edición ///////////
   /////////////////////////////////////////////////////////

    

   
    async function abrirModalEditar(id) {

        try {

            const respuesta =
                await fetch(
                    `../../controllers/productos.php?accion=obtener_producto&id=${id}`
                );

            const producto =
                await respuesta.json();

            console.log(producto);


            /*
            ---------------------------------
            GUARDAR ID DEL PRODUCTO
            ---------------------------------
            */

            document.getElementById('edit_id').value =
                producto.id;


            /*
            ---------------------------------
            LLENAR CAMPOS
            ---------------------------------
            */

            document.getElementById('edit_nombre').value =
                producto.nombre ?? '';

            document.getElementById('edit_sku').value =
                producto.sku ?? '';

            document.getElementById('edit_precio').value =
                producto.precio_venta ?? '';

            document.getElementById('edit_stock_minimo').value =
                producto.stock_minimo ?? '';

            document.getElementById('edit_stock_maximo').value =
                producto.stock_maximo ?? '';

            document.getElementById('edit_descripcion').value =
                producto.descripcion ?? '';


            /*
            ---------------------------------
            IMAGEN
            ---------------------------------
            */

            if (document.getElementById('edit_imagen')) {

                document.getElementById('edit_imagen').src =
                    producto.imagen_url ?
                    '../../' + producto.imagen_url :
                    'https://via.placeholder.com/400';

            }


            /*
            ---------------------------------
            ABRIR MODAL
            ---------------------------------
            */

            const modal =
                document.getElementById('modalEditar');

            modal.classList.remove('hidden');

            modal.classList.add('flex');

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
    ---------------------------------
    CERRAR MODAL
    ---------------------------------
    */

    function closeModal() {

        document.getElementById('modalEditar')
            .classList.add('hidden');

        document.getElementById('modalEditar')
            .classList.remove('flex');

    }



    /*
    ---------------------------------
    CLICK FUERA
    ---------------------------------
    */

    document
        .getElementById('modalEditar')
        .addEventListener('click', function(e) {

            if (e.target.id === 'modalEditar') {

                closeModal();

            }

        });


        

    async function saveChanges() {

        const confirmar =
            await Swal.fire({
                title: '¿Guardar cambios?',
                text: 'Se actualizará la información del producto.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Guardar',
                cancelButtonText: 'Cancelar'
            });

        if (!confirmar.isConfirmed) return;


        /*
        -------------------------
        FORM DATA
        -------------------------
        */

        const formData =
            new FormData();

        formData.append(
            'accion',
            'guardar_edicion'
        );

        formData.append(
            'id',
            document.getElementById('edit_id').value
        );

        formData.append(
            'nombre',
            document.getElementById('edit_nombre').value
        );

        formData.append(
            'sku',
            document.getElementById('edit_sku').value
        );

        formData.append(
            'precio',
            document.getElementById('edit_precio').value
        );

        formData.append(
            'stock_minimo',
            document.getElementById('edit_stock_minimo').value
        );

        formData.append(
            'stock_maximo',
            document.getElementById('edit_stock_maximo').value
        );

        formData.append(
            'descripcion',
            document.getElementById('edit_descripcion').value
        );


        /*
        -------------------------
        IMAGEN
        -------------------------
        */

        const imagen =
            document.getElementById('edit_input_imagen')
            .files[0];

        if (imagen) {

            formData.append(
                'imagen',
                imagen
            );

        }


        try {

            const respuesta =
                await fetch(
                    '../../controllers/productos.php', {
                        method: 'POST',
                        body: formData
                    }
                );

            const data =
                await respuesta.json();


            /*
            -------------------------
            RESPUESTAS
            -------------------------
            */

            if (data.estado === 'sku_duplicado') {

                Swal.fire({
                    icon: 'warning',
                    title: 'SKU duplicado',
                    text: 'Ese código ya pertenece a otro producto.'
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
                    text: data.mensaje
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

///////////////////////////////////////////////////////////////////////////////////////////////
//////////// Script para validar y mostrar preview de la imagen al editar un producto/////////
/////////////////////////////////////////////////////////////////////////////////////////////

    document
        .getElementById('edit_input_imagen')
        .addEventListener('change', function(e) {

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
                function(event) {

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



    /*
        ---------------------------------
        ABRIR MODAL
        ---------------------------------
        */

    function abrirModalAgregar() {

        const modal =

            document.getElementById(
                'modalAgregar'
            );

        modal.classList.remove(
            'hidden'
        );

        modal.classList.add(
            'flex'
        );

    }


    /*
    ---------------------------------
    CERRAR MODAL
    ---------------------------------
    */

    function closeModalAgregar() {

        const modal =

            document.getElementById(
                'modalAgregar'
            );

        modal.classList.add(
            'hidden'
        );

        modal.classList.remove(
            'flex'
        );


        /*
        LIMPIAR CAMPOS
        */

        document.getElementById(
            'add_nombre'
        ).value = '';

        document.getElementById(
            'add_sku'
        ).value = '';

        document.getElementById(
            'add_precio'
        ).value = '';

        document.getElementById(
            'add_stock_minimo'
        ).value = '';

        document.getElementById(
            'add_stock_maximo'
        ).value = '';

        document.getElementById(
            'add_descripcion'
        ).value = '';

        document.getElementById(
            'add_categoria'
        ).value = '';

        document.getElementById(
            'add_input_imagen'
        ).value = '';

        document.getElementById(
                'add_imagen'
            ).src =
            'https://via.placeholder.com/400';

    }


    /*
    ---------------------------------
    CLICK FUERA
    ---------------------------------
    */

    document
        .getElementById(
            'modalAgregar'
        )
        .addEventListener(
            'click',

            function(e) {

                if (

                    e.target.id ===
                    'modalAgregar'

                ) {

                    closeModalAgregar();

                }

            }

        );


    /*
    ---------------------------------
    PREVISUALIZAR IMAGEN
    ---------------------------------
    */

    document
        .getElementById(
            'add_input_imagen'
        )
        .addEventListener(

            'change',

            function() {

                if (

                    this.files[0]

                ) {

                    document
                        .getElementById(
                            'add_imagen'
                        )
                        .src =

                        URL.createObjectURL(
                            this.files[0]
                        );

                }

            }

        );



    /*
        ---------------------------------
        GUARDAR PRODUCTO
        ---------------------------------
        */

    async function saveProducto() {

        const nombre =
            document
            .getElementById(
                'add_nombre'
            )
            .value
            .trim();

        const sku =
            document
            .getElementById(
                'add_sku'
            )
            .value
            .trim();

        const precio =
            document
            .getElementById(
                'add_precio'
            )
            .value;

        const categoria =
            document
            .getElementById(
                'add_categoria'
            )
            .value;


        /*
        VALIDACIONES
        */

        if (

            nombre === '' ||
            sku === '' ||
            precio === '' ||
            categoria === ''

        ) {

            Swal.fire({

                icon: 'warning',

                title: 'Campos incompletos',

                text: 'Complete los campos obligatorios'

            });

            return;

        }


        const confirmar =
            await Swal.fire({

                title: '¿Guardar producto?',

                text: 'Se agregará al inventario.',

                icon: 'question',

                showCancelButton: true,

                confirmButtonText: 'Guardar',

                cancelButtonText: 'Cancelar'

            });


        if (

            !confirmar.isConfirmed

        ) {

            return;

        }


        /*
        CREAR FORM DATA
        */

        const formData =
            new FormData();


        formData.append(
            'accion',
            'guardar_producto'
        );


        formData.append(
            'nombre',
            nombre
        );


        formData.append(
            'sku',

            document
            .getElementById(
                'add_sku'
            )
            .value
        );


        formData.append(
            'precio',

            document
            .getElementById(
                'add_precio'
            )
            .value
        );


        formData.append(
            'categoria',

            document
            .getElementById(
                'add_categoria'
            )
            .value
        );


        formData.append(
            'stock_minimo',

            document
            .getElementById(
                'add_stock_minimo'
            )
            .value
        );


        formData.append(
            'stock_maximo',

            document
            .getElementById(
                'add_stock_maximo'
            )
            .value
        );


        formData.append(
            'descripcion',

            document
            .getElementById(
                'add_descripcion'
            )
            .value
        );


        const imagen =
            document
            .getElementById(
                'add_input_imagen'
            )
            .files[0];


        if (

            imagen

        ) {

            formData.append(
                'imagen',
                imagen
            );

        }


        try {

            const respuesta =
                await fetch(

                    '../../controllers/productos.php',

                    {

                        method: 'POST',

                        body: formData

                    }

                );


            const data =
                await respuesta.json();



            if (

                data.estado ===
                'sku_duplicado'

            ) {

                Swal.fire({

                    icon: 'warning',

                    title: 'SKU duplicado',

                    text: 'Ese SKU ya existe'

                });

                return;

            }



            if (

                data.estado ===
                'ok'

            ) {

                await Swal.fire({

                    icon: 'success',

                    title: 'Producto agregado',

                    text: 'Se guardó correctamente',

                    timer: 1800,

                    showConfirmButton: false

                });


                closeModalAgregar();

                location.reload();

            } else {

                Swal.fire({

                    icon: 'error',

                    title: 'Error',

                    text: data.mensaje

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





    ////////////////////////////////////////////////////////////////////////////////////////////
    ////////////////////////// Scripts para paginación de productos ////////////////////////////
    ////////////////////////////////////////////////////////////////////////////////////////////



    let pagina = 1;


    function renderTabla() {


        const filas =

            $('#tabla-productos tr');


        const total =

            filas.length;


        const mostrar =

            $('#productosPorPagina')
            .val();


        if (

            mostrar ===
            'todos'

        ) {

            filas.show();

            $('#textoMostrando')

                .text(

                    `Mostrando ${total} productos`

                );

            $('#paginacion')

                .empty();

            return;

        }


        const porPagina =

            parseInt(
                mostrar
            );


        const totalPaginas =

            Math.ceil(

                total

                /

                porPagina

            );


        const inicio =

            (
                pagina - 1
            )

            *

            porPagina;


        const fin =

            inicio

            +

            porPagina;


        filas.hide();

        filas
            .slice(

                inicio,

                fin

            )

            .show();



        $('#textoMostrando')

            .text(

                `Mostrando ${Math.min(fin,total)} de ${total} productos`

            );



        let botones = '';


        if (

            pagina > 1

        ) {

            botones += `

<button

onclick="cambiarPagina(${pagina-1})"

class="w-8 h-8 rounded-lg border">

<span class="material-symbols-outlined">

chevron_left

</span>

</button>

`;

        }



        for (

            let i = 1;

            i <= totalPaginas;

            i++

        ) {

            botones += `

<button

onclick="cambiarPagina(${i})"

class="

w-8

h-8

rounded-lg

${
i===pagina

?

'bg-primary text-white'

:

'border'

}

">

${i}

</button>

`;

        }



        if (

            pagina < totalPaginas

        ) {

            botones += `

<button

onclick="cambiarPagina(${pagina+1})"

class="w-8 h-8 rounded-lg border">

<span class="material-symbols-outlined">

chevron_right

</span>

</button>

`;

        }


        $('#paginacion')

            .html(

                botones

            );


    }


    function cambiarPagina(

        num

    ) {

        pagina =

            num;

        renderTabla();

    }


    $('#productosPorPagina')

        .change(

            function() {

                pagina = 1;

                renderTabla();

            }

        );


    renderTabla();

//////////////////////////////////////////////////////////////////////////////////////////////
//////////////////////////// Scripts para modal de ver producto ////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////////////////

/*
--------------------------
ABRIR MODAL VER
--------------------------
*/

function abrirModalVer(fila){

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
'$' + fila.dataset.precio;

document.getElementById(
'view_categoria'
).textContent =
fila.dataset.categoria;

document.getElementById(
'view_stock'
).textContent =
fila.dataset.stock;

document.getElementById(
'view_estado'
).textContent =
fila.dataset.estado;

document.getElementById(
'view_descripcion'
).textContent =
fila.dataset.descripcion;

document.getElementById(
'view_imagen'
).src =
fila.dataset.imagen;


modal.classList.remove(
'hidden'
);

modal.classList.add(
'flex');

}


/*
--------------------------
CERRAR
--------------------------
*/

function cerrarModalVer(){

const modal =
document.getElementById(
'modalVerProducto'
);

modal.classList.add(
'hidden'
);

modal.classList.remove(
'flex');

}


/*
--------------------------
CLICK FUERA
--------------------------
*/

document
.getElementById(
'modalVerProducto'
)
.addEventListener(
'click',

function(e){

if(
e.target.id
===
'modalVerProducto'
){

cerrarModalVer();

}

}

);

