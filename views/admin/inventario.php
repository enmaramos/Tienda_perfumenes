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
    class="fixed inset-0 bg-stone-900/10 backdrop-blur-md z-50 hidden items-center justify-center p-3 md:p-4 transition-all duration-500">

    <div
        class="bg-surface-container-lowest
        w-full max-w-xl
        max-h-[90vh]
        rounded-3xl
        shadow-[0_20px_50px_rgba(123,84,85,0.15)]
        flex flex-col
        overflow-hidden">

        <!-- HEADER -->
        <div class="px-5 py-4 flex justify-between items-center border-b border-rose-50">

            <h2 class="font-headline-sm text-primary">
                Detalles del Producto
            </h2>

            <button
                onclick="cerrarModalVer()"
                class="text-outline hover:text-primary p-1">

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>

        <!-- BODY -->
        <div class="flex-1 overflow-y-auto no-scrollbar p-5 space-y-5">

            <!-- IMAGEN -->
            <div>

                <div
                    class="w-[60%] md:w-[50%]
                    h-36
                    mx-auto
                    rounded-2xl
                    bg-tertiary-fixed
                    overflow-hidden
                    flex items-center justify-center">

                    <img
                        id="view_imagen"
                        src="https://via.placeholder.com/400"
                        class="max-w-full max-h-full object-contain p-1">

                </div>

            </div>

            <!-- CAMPOS -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <!-- NOMBRE -->
                <div>
                    <label class="text-sm text-outline">
                        Nombre
                    </label>

                    <div
                        id="view_nombre"
                        class="mt-1 px-3 py-2 rounded-xl bg-stone-50 break-words">
                    </div>
                </div>

                <!-- SKU -->
                <div>
                    <label class="text-sm text-outline">
                        SKU
                    </label>

                    <div
                        id="view_sku"
                        class="mt-1 px-3 py-2 rounded-xl bg-stone-50 break-words">
                    </div>
                </div>

                <!-- PRECIO -->
                <div>
                    <label class="text-sm text-outline">
                        Precio
                    </label>

                    <div
                        id="view_precio"
                        class="mt-1 px-3 py-2 rounded-xl bg-stone-50 break-words">
                    </div>
                </div>

                <!-- CATEGORIA -->
                <div>
                    <label class="text-sm text-outline">
                        Categoría
                    </label>

                    <div
                        id="view_categoria"
                        class="mt-1 px-3 py-2 rounded-xl bg-stone-50 break-words">
                    </div>
                </div>

                <!-- STOCK -->
                <div>
                    <label class="text-sm text-outline">
                        Stock Actual
                    </label>

                    <div
                        id="view_stock"
                        class="mt-1 px-3 py-2 rounded-xl bg-stone-50 break-words">
                    </div>
                </div>

                <!-- STOCK MINIMO -->
                <div>
                    <label class="text-sm text-outline">
                        Stock Mínimo
                    </label>

                    <div
                        id="view_stock_minimo"
                        class="mt-1 px-3 py-2 rounded-xl bg-stone-50 break-words">
                    </div>
                </div>

                <!-- STOCK MAXIMO -->
                <div>
                    <label class="text-sm text-outline">
                        Stock Máximo
                    </label>

                    <div
                        id="view_stock_maximo"
                        class="mt-1 px-3 py-2 rounded-xl bg-stone-50 break-words">
                    </div>
                </div>

                <!-- ESTADO -->
                <div>
                    <label class="text-sm text-outline">
                        Estado
                    </label>

                    <div
                        id="view_estado"
                        class="mt-1 px-3 py-2 rounded-xl bg-stone-50 break-words">
                    </div>
                </div>

                <!-- DESCRIPCION -->
                <div class="md:col-span-2">

                    <label class="text-sm text-outline">
                        Descripción
                    </label>

                    <div
                        id="view_descripcion"
                        class="mt-1 px-3 py-3 rounded-xl bg-stone-50 min-h-[90px] break-words">
                    </div>

                </div>

            </div>

        </div>

        <!-- FOOTER -->
        <div class="px-5 py-4 flex justify-end border-t">

            <button
                onclick="cerrarModalVer()"
                class="px-6 py-2 rounded-full bg-primary text-white">

                Cerrar

            </button>

        </div>

    </div>

</div>

<!-- Modal Agregar Producto -->
<div
    id="modalAgregar"
    class="fixed inset-0 bg-stone-900/10 backdrop-blur-md z-50 hidden items-center justify-center p-3 md:p-4 transition-all duration-500">

    <div
        class="bg-surface-container-lowest
        w-full max-w-xl
        max-h-[90vh]
        rounded-3xl
        shadow-[0_20px_50px_rgba(123,84,85,0.15)]
        flex flex-col
        overflow-hidden">

        <!-- Header -->
        <div class="px-5 py-4 flex justify-between items-center border-b border-rose-50">

            <h2 class="font-headline-sm text-primary">
                Agregar Producto
            </h2>

            <button
                onclick="closeModalAgregar()"
                class="text-outline hover:text-primary p-1">

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>

        <!-- Body -->
        <div class="flex-1 overflow-y-auto no-scrollbar p-5 pt-4 space-y-5">

            <!-- IMAGEN -->
            <div class="relative group">

                <div
                    class="w-[60%]
                    md:w-[50%]
                    h-32
                    md:h-40
                    mx-auto
                    rounded-2xl
                    bg-tertiary-fixed
                    overflow-hidden
                    flex
                    items-center
                    justify-center
                    border-2
                    border-dashed
                    border-outline-variant/50">

                    <img
                        id="add_imagen"
                        src="https://via.placeholder.com/400"
                        class="max-w-full max-h-full object-contain p-1">

                    <div
                        class="absolute inset-0
                        bg-black/20
                        opacity-0
                        group-hover:opacity-100
                        transition-opacity
                        flex
                        items-center
                        justify-center">

                        <label
                            class="cursor-pointer
                            bg-white/90
                            px-4 py-2
                            rounded-full
                            flex
                            items-center
                            gap-2">

                            <span class="material-symbols-outlined">
                                photo_camera
                            </span>

                            Subir Imagen

                            <input
                                id="add_input_imagen"
                                type="file"
                                accept="image/*"
                                class="hidden">

                        </label>

                    </div>

                </div>

            </div>

            <!-- CAMPOS -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <!-- Nombre -->
                <div>

                    <label class="text-sm">
                        Nombre del Producto
                    </label>

                    <input
                        id="add_nombre"
                        type="text"
                        class="w-full px-3 py-2 rounded-xl border">

                </div>

                <!-- SKU -->
                <div>

                    <label class="text-sm">
                        SKU
                    </label>

                    <input
                        id="add_sku"
                        type="text"
                        class="w-full px-3 py-2 rounded-xl border">

                </div>

                <!-- PRECIO -->
                <div>

                    <label class="text-sm">
                        Precio (USD)
                    </label>

                    <div class="relative mt-1">

                        <span
                            class="absolute left-3 top-1/2 -translate-y-1/2 text-outline">

                            $

                        </span>

                        <input
                            id="add_precio"
                            type="number"
                            step="0.01"
                            placeholder="0.00"
                            class="w-full pl-7 pr-3 py-2 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary-container bg-white">

                    </div>

                </div>

                <!-- CATEGORIA -->
                <div>

                    <label class="text-sm">
                        Categoría
                    </label>

                    <?php
                    $resultado_categorias->data_seek(0);
                    ?>

                    <select
                        id="add_categoria"
                        class="w-full px-3 py-2 rounded-xl border">

                        <option value="">
                            Seleccione categoría
                        </option>

                        <?php while ($cat = $resultado_categorias->fetch_assoc()): ?>

                            <option value="<?= $cat['id'] ?>">
                                <?= htmlspecialchars($cat['nombre']) ?>
                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <!-- STOCK MINIMO -->
                <div>

                    <label class="text-sm">
                        Stock mínimo
                    </label>

                    <input
                        id="add_stock_minimo"
                        type="number"
                        class="w-full px-3 py-2 rounded-xl border">

                </div>

                <!-- STOCK MAXIMO -->
                <div>

                    <label class="text-sm">
                        Stock máximo
                    </label>

                    <input
                        id="add_stock_maximo"
                        type="number"
                        class="w-full px-3 py-2 rounded-xl border">

                </div>

                <!-- DESCRIPCION -->
                <div class="md:col-span-2">

                    <label class="text-sm">
                        Descripción
                    </label>

                    <textarea
                        id="add_descripcion"
                        rows="3"
                        class="w-full px-3 py-2 rounded-xl border resize-none"></textarea>

                </div>

            </div>

        </div>

        <!-- Footer -->
        <div class="px-5 py-4 flex justify-end gap-3 border-t border-rose-50">

            <button
                onclick="closeModalAgregar()"
                class="px-6 py-2 rounded-full border">

                Cancelar

            </button>

            <button
                onclick="saveProducto()"
                class="px-6 py-2 rounded-full bg-primary text-white">

                Guardar Producto

            </button>

        </div>

    </div>

</div>


<!-- Modal Editar -->
<div
    id="modalEditar"
    class="fixed inset-0 bg-stone-900/10 backdrop-blur-md z-50 hidden items-center justify-center p-4 md:p-6 transition-all duration-500">

    <!-- Modal Content -->
    <div
        id="modalContainer"
        class="bg-surface-container-lowest w-full max-w-2xl max-h-[795px] rounded-3xl shadow-[0_20px_50px_rgba(123,84,85,0.15)] flex flex-col overflow-hidden transform transition-transform duration-500 scale-95">

        <!-- Modal Header -->
        <div class="px-8 py-6 flex justify-between items-center border-b border-rose-50">
            <h2 class="font-headline-md text-headline-md text-primary">Editar Producto</h2>
            <button
                class="text-outline hover:text-primary transition-colors p-2 rounded-full hover:bg-surface-container-high"
                onclick="closeModal()">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <!-- Modal Body (Scrollable) -->
        <div class="flex-1 overflow-y-auto no-scrollbar p-8 pt-6 space-y-8">

            <!-- ID DEL PRODUCTO -->
            <input
                id="edit_id"
                type="hidden">

            <!-- Image Upload Section -->
            <div class="relative group">

                <div
                    class="w-[75%]
                            md:w-[65%]
                            h-40
                            md:h-52
                            mx-auto
                            rounded-2xl
                            bg-tertiary-fixed
                            overflow-hidden
                            flex
                            items-center
                            justify-center
                            border-2
                            border-dashed
                            border-outline-variant/50">

                    <!-- IMAGEN -->
                    <img
                        id="edit_imagen"
                        src="https://lh3.googleusercontent.com/aida-public/AB6AXuAeCxiuYEfcBy6HktnfG5DDRmyfbfTUDlJq7hhe2UGvxnGhtc3smU_wqmt5hGDPxILQEfvqvkKpzpVs9BupKeDRXLN0q7h2_gZ3-tljIa-87i7lOkwky_dBj1O8Im9vSV23WLfeC73u-f7VHq8oFFbLvXeVKD2H7hJ4mbm6v_4SPP-r_3awMm_MVwNrypdKYOnX8FeH0M41siMOlKzkNaEdIowVCVztU1XBI81R-xhpqZt9nMj2-uMCPQfGGyHFellIZkq202RpPXj5"
                        alt="Imagen del producto"
                        class="max-w-full max-h-full object-contain p-2">

                    <!-- BOTÓN -->
                    <div
                        class="absolute
                                inset-0
                                bg-black/20
                                opacity-0
                                group-hover:opacity-100
                                transition-opacity
                                flex
                                items-center
                                justify-center">

                        <label
                            class="cursor-pointer
                                    bg-white/90
                                    px-5 py-2
                                    rounded-full
                                    text-primary
                                    flex items-center gap-2
                                    shadow-lg">

                            <span class="material-symbols-outlined">
                                photo_camera
                            </span>

                            Cambiar Imagen

                            <input
                                id="edit_input_imagen"
                                class="hidden"
                                type="file"
                                accept="image/*">

                        </label>

                    </div>

                </div>

                <p class="mt-2 text-center text-xs text-outline">
                    Formato sugerido: 4:3 · Máx 5MB
                </p>

            </div>

            <!-- Form Fields -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                <!-- Nombre -->
                <div class="space-y-2">

                    <label class="font-label-caps text-label-caps text-on-surface-variant">
                        Nombre del Producto
                    </label>

                    <input id="edit_nombre"
                        type="text"
                        value="Essence of Rose"
                        class="w-full px-4 py-3 rounded-xl
                        border border-outline-variant
                        focus:border-primary focus:ring-1
                        focus:ring-primary-container
                        bg-white outline-none transition-all">

                </div>


                <!-- SKU -->
                <div class="space-y-2">

                    <label class="font-label-caps text-label-caps text-on-surface-variant">
                        SKU (Codigo unico del producto)
                    </label>

                    <input id="edit_sku"
                        type="text"
                        value="PERF-001"
                        class="w-full px-4 py-3 rounded-xl
                                border border-outline-variant
                                focus:border-primary focus:ring-1
                                focus:ring-primary-container
                                bg-white outline-none transition-all">

                </div>


                <!-- Precio -->
                <div class="space-y-2">

                    <label class="font-label-caps text-label-caps text-on-surface-variant">
                        Precio (USD)
                    </label>

                    <div class="relative">

                        <span class="absolute left-4 top-3 text-outline">
                            $
                        </span>

                        <input id="edit_precio"
                            type="number"
                            value="145.00"
                            class="w-full pl-8 pr-4 py-3 rounded-xl
                                    border border-outline-variant
                                    focus:border-primary focus:ring-1
                                    focus:ring-primary-container
                                    bg-white">

                    </div>

                </div>


                <!-- Stock mínimo -->
                <div class="space-y-2">

                    <label class="font-label-caps text-label-caps text-on-surface-variant">
                        Stock mínimo
                    </label>

                    <input id="edit_stock_minimo"
                        type="number"
                        value="10"
                        class="w-full px-4 py-3 rounded-xl
                                border border-outline-variant
                                focus:border-primary focus:ring-1
                                focus:ring-primary-container
                                bg-white">

                </div>


                <!-- Stock máximo -->
                <div class="space-y-2">

                    <label class="font-label-caps text-label-caps text-on-surface-variant">
                        Stock máximo
                    </label>

                    <input id="edit_stock_maximo"
                        type="number"
                        value="100"
                        class="w-full px-4 py-3 rounded-xl
                                    border border-outline-variant
                                    focus:border-primary focus:ring-1
                                    focus:ring-primary-container
                                    bg-white">

                </div>


                <!-- Descripción -->
                <div class="space-y-2 md:col-span-2">

                    <label class="font-label-caps text-label-caps text-on-surface-variant">
                        Descripción
                    </label>

                    <textarea id="edit_descripcion"
                        rows="4"
                        class="w-full px-4 py-3 rounded-xl
                                    border border-outline-variant
                                    focus:border-primary focus:ring-1
                                    focus:ring-primary-container
                                    bg-white resize-none">

                            Una mezcla sofisticada de pétalos de rosa búlgara, pimienta rosa y ámbar blanco.

                        </textarea>

                </div>

            </div>

        </div>
        <!-- Modal Footer -->
        <div class="px-8 py-6 bg-surface-container-low flex flex-col-reverse md:flex-row gap-4 justify-end">
            <button
                class="px-8 py-3 rounded-full font-button text-button text-primary border border-primary/20 hover:bg-white transition-all"
                onclick="closeModal()">
                Cancelar
            </button>
            <button
                class="px-8 py-3 rounded-full font-button text-button text-white bg-primary shadow-lg shadow-primary/20 hover:shadow-xl hover:bg-primary/90 transition-all active:scale-95"
                onclick="saveChanges()">
                Guardar Cambios
            </button>
        </div>
    </div>
</div>






<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="../../assets/js/producto.js"></script>


<?php include 'includes/footer.php'; ?>