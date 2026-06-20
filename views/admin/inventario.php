<?php
include 'includes/auth.php';

include 'includes/head.php';
include 'includes/menu.php';
?>



<?php

include '../../config/conexion.php';


/*
|--------------------------------------------------------------------------
| CONSULTAR CATEGORÍAS (PARA FILTRO Y MODAL AGREGAR)
|--------------------------------------------------------------------------
*/

$sql_categorias =
    "SELECT
id,
nombre
FROM categorias
ORDER BY nombre ASC";

$resultado_categorias =
    $conn->query(
        $sql_categorias
    );


/*
|--------------------------------------------------------------------------
| FILTROS
|--------------------------------------------------------------------------
*/

$filtro_categoria =
    $_GET['categoria']
    ?? '';

$buscar =
    $_GET['buscar']
    ?? '';


/*
|--------------------------------------------------------------------------
| CONSULTA PRODUCTOS
|--------------------------------------------------------------------------
*/

$sql =

    "SELECT

productos.id,
productos.nombre,
productos.sku,
productos.descripcion,
productos.precio_venta,
productos.stock_actual,
productos.stock_minimo,
productos.stock_maximo,
productos.imagen_url,
productos.categoria_id,
productos.activo,

categorias.nombre
AS categoria

FROM productos

LEFT JOIN categorias
ON productos.categoria_id = categorias.id

WHERE 1=1";


$params = [];

$types = "";


/*
|--------------------------------------------------------------------------
| FILTRO CATEGORÍA
|--------------------------------------------------------------------------
*/

if (

    !empty($filtro_categoria)

) {

    $sql .=

        " AND categorias.nombre = ?";

    $params[] =
        $filtro_categoria;

    $types .=
        "s";
}


/*
|--------------------------------------------------------------------------
| BUSCADOR
|--------------------------------------------------------------------------
*/

if (

    !empty($buscar)

) {

    $sql .=

        " AND (

productos.nombre LIKE ?

OR productos.sku LIKE ?

)";

    $busqueda =
        "%{$buscar}%";

    $params[] =
        $busqueda;

    $params[] =
        $busqueda;

    $types .=
        "ss";
}


/*
|--------------------------------------------------------------------------
| EJECUTAR
|--------------------------------------------------------------------------
*/

$stmt =
    $conn->prepare(
        $sql
    );


if (

    !empty($params)

) {

    $stmt
        ->bind_param(

            $types,

            ...$params

        );
}


$stmt
    ->execute();

$resultado =
    $stmt
    ->get_result();

?>


<!-- Main Content -->
<main class="pt-24 px-6 pb-12 min-h-screen">
    <div class="w-full px-6">
        <!-- Header Section -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-10 gap-6">
            <div>
                <h1 class="text-3xl font-bold text-primary mb-2 whitespace-nowrap">
                    Control de Inventario
                </h1>
                <p class="font-body-md text-on-surface-variant">Gestiona tu colección de fragancias de lujo y los
                    niveles de stock.</p>
            </div>
            <button
                onclick="abrirModalAgregar()"
                class="bg-primary text-on-primary px-6 py-3 rounded-full font-button text-button flex items-center gap-2 shadow-lg shadow-primary/20 hover:scale-105 transition-transform duration-200">

                <span class="material-symbols-outlined text-sm">
                    add
                </span>

                Agregar Producto

            </button>
        </div>

        <!-- Bento Grid Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">




            <!-- Product Table Container -->
            <div class="lg:col-span-12">

                <div
                    class="rounded-2xl glass-card border border-stone-200/50 overflow-hidden shadow-xl shadow-rose-100/10">

                    <div
                        class="p-6 border-b border-stone-100 flex flex-col md:flex-row justify-between items-center gap-4 bg-white/40">

                        <h3 class="font-title-sm text-title-sm text-primary">

                            Productos

                        </h3>

                        <!-- Grupo Buscar + Filtros -->
                        <div class="flex flex-col md:flex-row items-stretch md:items-center gap-3 w-full md:w-auto">

                            <!-- Buscador -->
                            <div class="relative w-full md:w-72">

                                <input
                                    type="hidden"
                                    id="categoria"
                                    value="<?= $_GET['categoria'] ?? '' ?>">

                                <span
                                    class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400 text-sm">

                                    search

                                </span>

                                <input
                                    id="buscador"
                                    type="text"
                                    placeholder="Buscar producto o SKU..."
                                    class="pl-10 pr-4 py-2 rounded-full border-stone-200 bg-white/50 text-sm focus:ring-rose-300 focus:border-rose-300 w-full border shadow-inner">

                            </div>

                            <!-- Botón Filtros -->
                            <div class="relative w-full md:w-auto">

                                <button
                                    id="btn-filtros-categorias"
                                    class="w-full md:w-auto flex items-center justify-center gap-2 bg-secondary-container px-5 py-2 rounded-full shadow-lg hover:scale-105 transition">

                                    <span class="material-symbols-outlined text-sm">
                                        filter_list
                                    </span>

                                    Categorías

                                </button>

                                <!-- Dropdown -->
                                <div
                                    id="menu-categorias"
                                    class="hidden absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-stone-200 z-50">

                                    <a
                                        href="inventario.php"
                                        class="block px-4 py-3 hover:bg-stone-100">

                                        Todas las categorías

                                    </a>

                                    <?php while ($categoria = $resultado_categorias->fetch_assoc()) : ?>

                                        <a
                                            href="inventario.php?categoria=<?= urlencode($categoria['nombre']) ?>"
                                            class="block px-4 py-3 hover:bg-stone-100">

                                            <?= htmlspecialchars($categoria['nombre']) ?>

                                        </a>

                                    <?php endwhile; ?>

                                </div>

                            </div>

                        </div>
                    </div>



                    <!-- CONTROLES PAGINACIÓN -->
                    <div
                        class="px-6 py-4 border-b border-stone-100 flex justify-between items-center">

                        <span
                            id="textoMostrando"
                            class="text-sm text-on-surface-variant">

                        </span>

                        <div class="flex items-center gap-3">

                            <span class="text-sm">

                                Mostrar

                            </span>

                            <select
                                id="productosPorPagina"
                                class="px-3 py-2 rounded-lg border border-stone-200">

                                <option value="5">

                                    5

                                </option>

                                <option value="10" selected>

                                    10

                                </option>

                                <option value="50">

                                    50

                                </option>

                                <option value="100">

                                    100

                                </option>

                                <option value="todos">

                                    Todos

                                </option>

                            </select>

                        </div>

                    </div>







                    <!-- TABLA -->
                    <div class="overflow-x-auto">

                        <table class="w-full border-collapse">

                            <thead class="bg-stone-50/50">

                                <tr>

                                    <th
                                        class="text-left py-4 px-6 font-label-caps text-label-caps text-on-surface-variant">
                                        Product
                                    </th>

                                    <th
                                        class="text-left py-4 px-6 font-label-caps text-label-caps text-on-surface-variant">
                                        SKU
                                    </th>

                                    <th
                                        class="text-left py-4 px-6 font-label-caps text-label-caps text-on-surface-variant">
                                        Category
                                    </th>

                                    <th
                                        class="text-left py-4 px-6 font-label-caps text-label-caps text-on-surface-variant">
                                        Stock
                                    </th>

                                    <th
                                        class="text-left py-4 px-6 font-label-caps text-label-caps text-on-surface-variant">
                                        Price
                                    </th>

                                    <th
                                        class="text-right py-4 px-6 font-label-caps text-label-caps text-on-surface-variant">
                                        Actions
                                    </th>

                                </tr>

                            </thead>


                            <tbody
                                id="tabla-productos"
                                class="divide-y divide-stone-100">

                                <?php while ($producto = $resultado->fetch_assoc()) : ?>

                                    <?php
                                    $imagen =
                                        !empty($producto['imagen_url'])
                                        ? '/Tienda_perfumenes/' . $producto['imagen_url']
                                        : 'https://via.placeholder.com/150';
                                    ?>

                                    <tr

                                        class="fila-producto hover:bg-rose-50/20 transition-colors cursor-pointer"

                                        onclick="abrirModalVer(this)"

                                        data-imagen="<?= $imagen ?>"
                                        data-nombre="<?= htmlspecialchars($producto['nombre']) ?>"
                                        data-sku="<?= htmlspecialchars($producto['sku']) ?>"
                                        data-precio="<?= number_format($producto['precio_venta'], 2) ?>"
                                        data-categoria="<?= htmlspecialchars($producto['categoria'] ?? 'Sin categoría') ?>"
                                        data-stock="<?= $producto['stock_actual'] ?>"
                                        data-stock-minimo="<?= $producto['stock_minimo'] ?>"
                                        data-stock-maximo="<?= $producto['stock_maximo'] ?>"
                                        data-estado="<?= $producto['activo'] == 1 ? 'Activo' : 'Inactivo' ?>"
                                        data-descripcion="<?= htmlspecialchars($producto['descripcion']) ?>">

                                        <!-- PRODUCTO -->
                                        <td class="py-4 px-6">

                                            <div class="flex items-center gap-3">

                                                <div class="w-20 h-20 rounded-lg overflow-hidden bg-tertiary-container/30">

                                                    <img
                                                        src="<?= $imagen ?>"
                                                        class="w-full h-full object-cover"
                                                        alt="<?= $producto['nombre'] ?>" />

                                                </div>

                                                <div>

                                                    <div class="font-medium text-primary">

                                                        <?= $producto['nombre'] ?>

                                                    </div>

                                                    <div class="text-xs text-on-surface-variant">

                                                        <?= $producto['descripcion'] ?>

                                                    </div>

                                                </div>

                                            </div>

                                        </td>


                                        <!-- SKU -->
                                        <td class="py-4 px-6">

                                            <span class="text-sm font-medium text-on-surface-variant">

                                                <?= $producto['sku'] ?>

                                            </span>

                                        </td>


                                        <!-- CATEGORÍA -->
                                        <td class="py-4 px-6">

                                            <span
                                                class="px-3 py-1 rounded-full bg-secondary-container/40 text-secondary text-xs">

                                                <?= $producto['categoria'] ?? 'Sin categoría' ?>

                                            </span>

                                        </td>


                                        <!-- STOCK -->
                                        <td class="py-4 px-6">

                                            <div class="flex items-center gap-2">

                                                <div class="w-24 h-1.5 bg-stone-100 rounded-full overflow-hidden">

                                                    <div
                                                        class="<?= ($producto['stock_actual'] <= $producto['stock_minimo']) ? 'bg-red-500' : 'bg-primary' ?> h-full"
                                                        style="width: <?= min($producto['stock_actual'], 100) ?>%;">

                                                    </div>

                                                </div>

                                                <span
                                                    class="text-sm font-medium <?= ($producto['stock_actual'] <= $producto['stock_minimo']) ? 'text-red-500 font-bold' : '' ?>">

                                                    <?= $producto['stock_actual'] ?>

                                                </span>

                                            </div>

                                        </td>


                                        <!-- PRECIO -->
                                        <td class="py-4 px-6 font-medium text-on-surface">

                                            $<?= number_format($producto['precio_venta'], 2) ?>

                                        </td>


                                        <!-- ACCIONES -->
                                        <td class="py-4 px-6">

                                            <div class="flex items-center justify-end gap-2">

                                                <!-- EDITAR -->
                                                <button
                                                    type="button"

                                                    onclick="
                                event.stopPropagation();
                                abrirModalEditar(<?= $producto['id'] ?>)
                                "

                                                    class="text-secondary hover:text-primary">

                                                    <span class="material-symbols-outlined">

                                                        edit_note

                                                    </span>

                                                </button>


                                                <?php if ($producto['activo'] == 1): ?>

                                                    <!-- DAR BAJA -->
                                                    <button

                                                        onclick="
                                    event.stopPropagation();

                                    cambiarEstadoProducto(
                                    <?= $producto['id'] ?>,
                                    '<?= addslashes($producto['nombre']) ?>',
                                    <?= $producto['stock_actual'] ?>,
                                    0
                                    )
                                    "

                                                        class="text-red-400 hover:text-red-600">

                                                        <span class="material-symbols-outlined">

                                                            delete

                                                        </span>

                                                    </button>

                                                <?php else: ?>

                                                    <!-- ACTIVAR -->
                                                    <button

                                                        onclick="
                                    event.stopPropagation();

                                    cambiarEstadoProducto(
                                    <?= $producto['id'] ?>,
                                    '<?= addslashes($producto['nombre']) ?>',
                                    <?= $producto['stock_actual'] ?>,
                                    1
                                    )
                                    "

                                                        class="text-green-500 hover:text-green-700">

                                                        <span class="material-symbols-outlined">

                                                            restore_from_trash

                                                        </span>

                                                    </button>

                                                <?php endif; ?>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            </tbody>

                        </table>

                    </div>



                    <!-- PAGINACION ABAJO -->
                    <div
                        class="p-4 border-t border-stone-100 flex justify-center items-center text-sm text-on-surface-variant bg-stone-50/30">

                        <div
                            id="paginacion"
                            class="flex gap-2">

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>
</main>




<!-- Modal Ver Producto -->
<div
    id="modalVerProducto"
    class="hidden fixed inset-0 z-50 items-center justify-center">

    <!-- Fondo -->
    <div
        
        class="absolute inset-0 bg-on-background/40 backdrop-blur-sm">
    </div>

    <!-- CARD -->
    <main
        class="relative z-20 flex flex-col bg-surface-bright rounded-[28px]
        shadow-[0_30px_60px_rgba(123,84,85,0.12)]
        w-[92%] max-w-xl max-h-[90vh] overflow-hidden animate-slide-up">

        <!-- HEADER CON IMAGEN -->
        <div class="relative h-40">

            <img
                id="view_imagen"
                src="https://via.placeholder.com/400"
                class="w-full h-full object-cover">

            <div class="absolute inset-0 bg-gradient-to-b from-transparent to-surface-bright"></div>

            <!-- Botón cerrar -->
            <button
                onclick="cerrarModalVer()"
                class="absolute top-3 right-3 flex items-center justify-center
                w-10 h-10 rounded-full bg-surface-bright/80 hover:bg-surface-bright">

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>

        <!-- BODY -->
        <div class="flex-1 overflow-y-auto px-6 pb-6 pt-6 space-y-5">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <div>
                    <label class="text-sm text-on-surface-variant">Nombre</label>
                    <div id="view_nombre" class="mt-2 bg-surface-container-low rounded-xl px-4 py-3"></div>
                </div>

                <div>
                    <label class="text-sm text-on-surface-variant">SKU</label>
                    <div id="view_sku" class="mt-2 bg-surface-container-low rounded-xl px-4 py-3"></div>
                </div>

                <div>
                    <label class="text-sm text-on-surface-variant">Precio</label>
                    <div id="view_precio" class="mt-2 bg-surface-container-low rounded-xl px-4 py-3"></div>
                </div>

                <div>
                    <label class="text-sm text-on-surface-variant">Categoría</label>
                    <div id="view_categoria" class="mt-2 bg-surface-container-low rounded-xl px-4 py-3"></div>
                </div>

                <div>
                    <label class="text-sm text-on-surface-variant">Stock Actual</label>
                    <div id="view_stock" class="mt-2 bg-surface-container-low rounded-xl px-4 py-3"></div>
                </div>

                <div>
                    <label class="text-sm text-on-surface-variant">Stock Mínimo</label>
                    <div id="view_stock_minimo" class="mt-2 bg-surface-container-low rounded-xl px-4 py-3"></div>
                </div>

                <div>
                    <label class="text-sm text-on-surface-variant">Stock Máximo</label>
                    <div id="view_stock_maximo" class="mt-2 bg-surface-container-low rounded-xl px-4 py-3"></div>
                </div>

                <div>
                    <label class="text-sm text-on-surface-variant">Estado</label>
                    <div id="view_estado" class="mt-2 bg-surface-container-low rounded-xl px-4 py-3"></div>
                </div>

                <div class="md:col-span-2">
                    <label class="text-sm text-on-surface-variant">Descripción</label>
                    <div id="view_descripcion"
                        class="mt-2 bg-surface-container-low rounded-xl px-4 py-4 min-h-[100px] break-words">
                    </div>
                </div>

            </div>

        </div>

        <!-- FOOTER -->
        <div class="border-t border-outline-variant/20 p-5 bg-surface-bright">

            <button
                onclick="cerrarModalVer()"
                class="w-full py-3 rounded-xl bg-primary text-white">

                Cerrar

            </button>

        </div>

    </main>

</div>

<!-- Modal Agregar Producto -->
<div
    id="modalAgregar"
    class="hidden z-[999] fixed inset-0 justify-center items-center">

    <!-- Fondo -->
    <div class="absolute inset-0 bg-on-background/40 backdrop-blur-sm"></div>

    <main
        class="z-20 relative flex flex-col bg-surface-bright shadow-[0_30px_60px_rgba(123,84,85,0.12)] rounded-[28px] w-[92%] max-w-[580px] max-h-[90vh] overflow-hidden animate-slide-up">

        <!-- HEADER -->
        <div class="relative w-full h-40 shrink-0">

            <img
                class="w-full h-full object-cover"
                src="https://images.unsplash.com/photo-1615634260167-c8cdede054de?q=80&w=1200&auto=format&fit=crop">

            <div class="absolute inset-0 bg-gradient-to-b from-transparent to-surface-bright"></div>

            <!-- BOTÓN CERRAR -->
            <button
                onclick="closeModalAgregar()"
                class="top-4 right-4 absolute flex justify-center items-center bg-surface-bright/80 hover:bg-surface-bright backdrop-blur-md rounded-full w-10 h-10 text-on-surface-variant active:scale-90 transition-all">

                <span class="material-symbols-outlined">close</span>

            </button>

            <!-- IMAGEN PRODUCTO -->
            <div class="bottom-0 left-1/2 absolute -translate-x-1/2 translate-y-1/2">

                <label class="group cursor-pointer">

                    <input
                        id="add_input_imagen"
                        type="file"
                        accept="image/*"
                        class="hidden">

                    <!-- CUADRO MÁS GRANDE -->
                    <div
                        class="relative w-36 h-36 md:w-40 md:h-40 bg-surface-container-high shadow-lg border-4 border-surface-bright rounded-2xl overflow-hidden flex items-center justify-center group-hover:scale-105 transition">

                        <img
                            id="add_imagen"
                            src="https://via.placeholder.com/400"
                            class="w-full h-full object-cover">

                        <!-- OVERLAY -->
                        <div
                            class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition flex flex-col items-center justify-center text-white text-sm">

                            <span class="material-symbols-outlined text-3xl">
                                photo_camera
                            </span>

                            <span class="mt-1 font-medium">
                                Subir imagen
                            </span>

                        </div>

                    </div>

                </label>

            </div>

        </div>

        <!-- CONTENIDO -->
        <div class="flex-1 px-6 pt-20 pb-6 overflow-y-auto space-y-5">

            <!-- CAMPOS -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <!-- Nombre -->
                <div>
                    <label class="text-sm font-medium text-on-surface-variant">
                        Nombre del Producto
                    </label>

                    <input
                        id="add_nombre"
                        type="text"
                        class="mt-1 w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30">
                </div>

                <!-- SKU -->
                <div>
                    <label class="text-sm font-medium text-on-surface-variant">
                        SKU
                    </label>

                    <input
                        id="add_sku"
                        type="text"
                        class="mt-1 w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30">
                </div>

                <!-- PRECIO -->
                <div>
                    <label class="text-sm font-medium text-on-surface-variant">
                        Precio (USD)
                    </label>

                    <input
                        id="add_precio"
                        type="number"
                        step="0.01"
                        class="mt-1 w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30">
                </div>

                <!-- CATEGORIA -->
                <div>
                    <label class="text-sm font-medium text-on-surface-variant">
                        Categoría
                    </label>

                    <?php $resultado_categorias->data_seek(0); ?>

                    <select
                        id="add_categoria"
                        class="mt-1 w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30">

                        <option value="">Seleccione categoría</option>

                        <?php while ($cat = $resultado_categorias->fetch_assoc()): ?>
                            <option value="<?= $cat['id'] ?>">
                                <?= htmlspecialchars($cat['nombre']) ?>
                            </option>
                        <?php endwhile; ?>

                    </select>
                </div>

                <!-- STOCK MIN -->
                <div>
                    <label class="text-sm font-medium text-on-surface-variant">
                        Stock mínimo
                    </label>

                    <input
                        id="add_stock_minimo"
                        type="number"
                        class="mt-1 w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30">
                </div>

                <!-- STOCK MAX -->
                <div>
                    <label class="text-sm font-medium text-on-surface-variant">
                        Stock máximo
                    </label>

                    <input
                        id="add_stock_maximo"
                        type="number"
                        class="mt-1 w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30">
                </div>

                <!-- DESCRIPCION -->
                <div class="md:col-span-2">
                    <label class="text-sm font-medium text-on-surface-variant">
                        Descripción
                    </label>

                    <textarea
                        id="add_descripcion"
                        rows="3"
                        class="mt-1 w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30 resize-none"></textarea>
                </div>

            </div>

        </div>

        <!-- FOOTER -->
        <div class="px-6 py-4 border-t border-outline-variant/20 flex gap-3">

            <button
                onclick="closeModalAgregar()"
                class="w-full py-3 rounded-xl bg-surface-container-high text-on-surface-variant">

                Cancelar

            </button>

            <button
                onclick="saveProducto()"
                class="w-full py-3 rounded-xl bg-primary text-white">

                Guardar Producto

            </button>

        </div>

    </main>
</div>


<!-- Modal Editar -->
<div
    id="modalEditar"
    class="hidden z-[999] fixed inset-0 justify-center items-center">

    <!-- Fondo -->
    <div class="absolute inset-0 bg-on-background/40 backdrop-blur-sm"></div>

    <main
        id="modalContainer "
        class="z-20 relative flex flex-col bg-surface-bright shadow-[0_30px_60px_rgba(123,84,85,0.12)] rounded-[28px] w-[92%] max-w-[580px] max-h-[90vh] overflow-hidden animate-slide-up">

        <!-- HEADER -->
        <div class="relative w-full h-40 shrink-0">

            <img
                class="w-full h-full object-cover"
                src="https://images.unsplash.com/photo-1615634260167-c8cdede054de?q=80&w=1200&auto=format&fit=crop">

            <div class="absolute inset-0 bg-gradient-to-b from-transparent to-surface-bright"></div>

            <!-- BOTÓN CERRAR -->
            <button
                onclick="closeModal()"
                class="top-4 right-4 absolute flex justify-center items-center bg-surface-bright/80 hover:bg-surface-bright backdrop-blur-md rounded-full w-10 h-10 text-on-surface-variant active:scale-90 transition-all">

                <span class="material-symbols-outlined">close</span>

            </button>

            <!-- IMAGEN PRODUCTO -->
            <div class="bottom-0 left-1/2 absolute -translate-x-1/2 translate-y-1/2">

                <label class="group cursor-pointer">

                    <input
                        id="edit_input_imagen"
                        class="hidden"
                        type="file"
                        accept="image/*">

                    <!-- CUADRO MÁS GRANDE -->
                    <div
                        class="relative w-36 h-36 md:w-40 md:h-40 bg-surface-container-high shadow-lg border-4 border-surface-bright rounded-2xl overflow-hidden flex items-center justify-center group-hover:scale-105 transition">

                        <img
                            id="edit_imagen"
                            class="w-full h-full object-cover"
                            src="https://via.placeholder.com/400">

                        <!-- OVERLAY -->
                        <div
                            class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition flex flex-col items-center justify-center text-white text-sm">

                            <span class="material-symbols-outlined text-3xl">
                                photo_camera
                            </span>

                            <span class="mt-1 font-medium">
                                Cambiar imagen
                            </span>

                        </div>

                    </div>

                </label>

            </div>

        </div>

        <!-- CONTENIDO -->
        <div class="flex-1 px-6 pt-20 pb-6 overflow-y-auto space-y-5">

            <input id="edit_id" type="hidden">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <!-- Nombre -->
                <div>
                    <label class="text-sm font-medium text-on-surface-variant">
                        Nombre del Producto
                    </label>

                    <input
                        id="edit_nombre"
                        type="text"
                        class="mt-1 w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30">
                </div>

                <!-- SKU -->
                <div>
                    <label class="text-sm font-medium text-on-surface-variant">
                        SKU
                    </label>

                    <input
                        id="edit_sku"
                        type="text"
                        class="mt-1 w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30">
                </div>

                <!-- PRECIO -->
                <div>
                    <label class="text-sm font-medium text-on-surface-variant">
                        Precio (USD)
                    </label>

                    <input
                        id="edit_precio"
                        type="number"
                        step="0.01"
                        class="mt-1 w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30">
                </div>

                <!-- STOCK MIN -->
                <div>
                    <label class="text-sm font-medium text-on-surface-variant">
                        Stock mínimo
                    </label>

                    <input
                        id="edit_stock_minimo"
                        type="number"
                        class="mt-1 w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30">
                </div>

                <!-- STOCK MAX -->
                <div>
                    <label class="text-sm font-medium text-on-surface-variant">
                        Stock máximo
                    </label>

                    <input
                        id="edit_stock_maximo"
                        type="number"
                        class="mt-1 w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30">
                </div>

                <!-- DESCRIPCION -->
                <div class="md:col-span-2">
                    <label class="text-sm font-medium text-on-surface-variant">
                        Descripción
                    </label>

                    <textarea
                        id="edit_descripcion"
                        rows="3"
                        class="mt-1 w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30 resize-none"></textarea>
                </div>

            </div>

        </div>

        <!-- FOOTER -->
        <div class="px-6 py-4 border-t border-outline-variant/20 flex gap-3">

            <button
                onclick="closeModal()"
                class="w-full py-3 rounded-xl bg-surface-container-high text-on-surface-variant">

                Cancelar

            </button>

            <button
                onclick="saveChanges()"
                class="w-full py-3 rounded-xl bg-primary text-white">

                Guardar Cambios

            </button>

        </div>

    </main>

</div>





<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="../../assets/js/producto.js"></script>


<?php include 'includes/footer.php'; ?>