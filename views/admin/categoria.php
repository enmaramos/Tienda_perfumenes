<?php
include 'includes/auth.php';

include 'includes/head.php';
include 'includes/menu.php';
?>


<?php

include("../../config/conexion.php");

$sql =
    "SELECT *
     FROM categorias
     ORDER BY id DESC";

$resultado =
    $conn->query($sql);

if (!$resultado) {
    die("Error SQL: " . $conn->error);
}

$categorias =
    $resultado->fetch_all(MYSQLI_ASSOC);

?>


<!-- Main Content -->
<main class="px-5 md:px-10 pt-24 pb-20 md:pb-10 w-full min-h-screen">


    <!-- Header Section -->
    <section class="mb-stack-lg">
        <div class="flex lg:flex-row flex-col justify-between lg:items-end gap-8">
            <div class="space-y-2">
                <h2 class="font-display-lg text-display-lg text-primary">Categorias</h2>
            </div>
            <button id="abrir-modal-categoria"
                class="flex justify-center items-center gap-2 bg-primary hover:opacity-90 shadow-lg px-6 py-3 rounded-xl font-button text-button text-on-primary active:scale-95 transition-all">

                <span class="material-symbols-outlined">
                    add
                </span>

                Agregar Nueva Categoria

            </button>
        </div>
        <!-- Search & Filters -->
        <div class="flex lg:flex-row flex-col gap-4 mt-8">
            <div class="relative flex-grow">

                <span
                    class="top-1/2 left-4 absolute text-outline -translate-y-1/2 material-symbols-outlined">

                    search

                </span>

                <input
                    id="buscar-categoria"
                    class="bg-surface-container-lowest py-3 pr-4 pl-12 border focus:border-primary rounded-xl border-outline-variant/50 focus:ring-2 focus:ring-primary-container w-full font-body-md transition-all"
                    placeholder="Buscar categoría..."
                    type="text" />

            </div>

            <div class="relative">

                <button
                    id="btn-filtros-proveedores"
                    class="flex items-center gap-2 bg-secondary-container px-4 py-3 rounded-xl font-button text-button text-on-secondary-container">

                    <span class="material-symbols-outlined">
                        filter_list
                    </span>

                    Filtros

                </button>

                <!-- MENÚ -->
                <div
                    id="menu-filtros-proveedores"
                    class="hidden right-0 z-50 absolute bg-white shadow-lg mt-2 border rounded-xl w-48">

                    <a
                        href="?estado=todos"
                        class="block hover:bg-gray-100 px-4 py-3 w-full text-left">

                        Todos

                    </a>

                    <a
                        href="?estado=activos"
                        class="block hover:bg-gray-100 px-4 py-3 w-full text-left">

                        Activos

                    </a>

                    <a
                        href="?estado=inactivos"
                        class="block hover:bg-gray-100 px-4 py-3 w-full text-left">

                        Inactivos

                    </a>

                </div>

            </div>
        </div>

    </section>


    <?php


    $filtroEstado = $_GET["estado"] ?? "todos";

    if ($filtroEstado === "activos") {

        $categorias = array_filter(
            $categorias,
            fn($c) => $c["activo"] == 1
        );
    } elseif ($filtroEstado === "inactivos") {

        $categorias = array_filter(
            $categorias,
            fn($c) => $c["activo"] == 0
        );
    }



    // PAGINACIÓN
    $porPagina =
        isset($_GET["mostrar"])
        ? (int)$_GET["mostrar"]
        : 6;

    if ($porPagina <= 0) {
        $porPagina = 6;
    }

    $pagina =
        isset($_GET["pagina"])
        ? (int)$_GET["pagina"]
        : 1;

    if ($pagina <= 0) {
        $pagina = 1;
    }


    // TOTAL
    $total =
        count($categorias);

    $totalPaginas =
        ceil(
            $total /
                $porPagina
        );


    // RECORTAR
    $inicio =
        ($pagina - 1)
        *
        $porPagina;

    $categoriasPagina =
        array_slice(
            $categorias,
            $inicio,
            $porPagina
        );

    ?>

    <!-- Suppliers Grid -->
    <div
        class="bg-surface-container-low mx-auto md:p-10 px-4 py-8 border border-primary/10 rounded-[28px] md:rounded-[40px] max-w-[1800px] overflow-hidden">

        <!-- CABECERA -->
        <div
            class="flex md:flex-row flex-col justify-between items-center gap-4 mb-14">

            <!-- IZQUIERDA -->
            <div
                class="w-full md:w-auto text-left">

                <p
                    class="text-primary text-lg">

                    Total registrados:

                    <span
                        class="font-bold text-2xl">

                        <?= $total ?>

                    </span>

                </p>

            </div>


            <!-- DERECHA -->
            <form class="w-full md:w-auto">

                <input
                    type="hidden"
                    name="pagina"
                    value="1">

                <input
                    type="hidden"
                    name="estado"
                    value="<?= $filtroEstado ?>">


                <select
                    name="mostrar"
                    onchange="this.form.submit()"
                    class="px-5 py-3 border border-primary/15 rounded-xl w-full md:w-auto">

                    <option value="6" <?= $porPagina == 6 ? "selected" : "" ?>>
                        Mostrar 6
                    </option>

                    <option value="12" <?= $porPagina == 12 ? "selected" : "" ?>>
                        Mostrar 12
                    </option>

                    <option value="50" <?= $porPagina == 50 ? "selected" : "" ?>>
                        Mostrar 50
                    </option>

                    <option value="100" <?= $porPagina == 100 ? "selected" : "" ?>>
                        Mostrar 100
                    </option>

                </select>

            </form>

        </div>



        <!-- GRID -->
        <section
            id="contenedor-categorias"
            class="gap-8 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3">

            <?php if (!empty($categoriasPagina)): ?>

                <?php foreach ($categoriasPagina as $categoria): ?>

                    <div
                        data-estado="<?= $categoria['activo'] ?>"
                        data-nombre="<?= strtolower(htmlspecialchars($categoria['nombre'])) ?>"
                        class="relative bg-surface-container-lowest shadow-[0_25px_55px_rgba(244,194,194,.15)] p-6 border-[3px] border-primary/15 hover:border-primary/30 rounded-[32px] transition-all hover:-translate-y-2 card-categoria">

                        <!-- ESTADO -->
                        <div class="top-4 right-4 absolute">

                            <span
                                class="px-4 py-2 rounded-full text-xs font-medium

                        <?= $categoria["activo"]
                            ? "bg-green-100 text-green-700"
                            : "bg-orange-100 text-orange-700" ?>">

                                <?= $categoria["activo"]
                                    ? "Activa"
                                    : "Inactiva" ?>

                            </span>

                        </div>

                        <!-- NOMBRE -->
                        <div class="text-center">

                            <h3
                                class="font-semibold text-primary text-xl md:text-2xl">

                                <?= htmlspecialchars($categoria["nombre"]) ?>

                            </h3>

                        </div>

                        <!-- DESCRIPCIÓN -->
                        <div class="mt-4">

                            <p
                                class="text-on-surface-variant text-center">

                                <?= !empty($categoria["descripcion"])
                                    ? htmlspecialchars($categoria["descripcion"])
                                    : "Sin descripción" ?>

                            </p>

                        </div>

                        <!-- BOTONES -->
                        <div
                            class="flex justify-center gap-4 mt-6">

                            <!-- EDITAR -->
                            <button
                                data-id="<?= $categoria['id'] ?>"
                                data-nombre="<?= htmlspecialchars($categoria['nombre']) ?>"
                                data-descripcion="<?= htmlspecialchars($categoria['descripcion']) ?>"

                                class="bg-secondary-container/20 rounded-full w-12 h-12 hover:scale-110 transition editar-categoria">

                                <span class="material-symbols-outlined">
                                    edit
                                </span>

                            </button>

                            <!-- ELIMINAR / REACTIVAR -->
                            <button
                                data-id="<?= $categoria['id'] ?>"
                                data-estado="<?= $categoria['activo'] ?>"

                                class="eliminar-categoria

                        w-12 h-12
                        rounded-full

                        <?= $categoria['activo']
                            ? 'bg-error-container/20 text-error'
                            : 'bg-green-100 text-green-700' ?>">

                                <span class="material-symbols-outlined">

                                    <?= $categoria['activo']
                                        ? 'delete'
                                        : 'restart_alt' ?>

                                </span>

                            </button>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-span-full py-24 text-center">

                    No hay categorías registradas

                </div>

            <?php endif; ?>

        </section>



        <!-- PAGINACION -->
        <?php if ($totalPaginas > 1): ?>

            <div
                class="flex flex-wrap justify-center gap-3 mt-14">

                <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>

                    <a
                        href="?pagina=<?= $i ?>&mostrar=<?= $porPagina ?>&estado=<?= $filtroEstado ?>"

                        class="
                w-12
                h-12

                rounded-full

                flex
                justify-center
                items-center

                <?= $pagina == $i
                        ? 'bg-primary text-white'
                        : 'border border-primary/15 hover:bg-primary/10'
                ?>">

                        <?= $i ?>

                    </a>

                <?php endfor; ?>

            </div>

        <?php endif; ?>

    </div>

</main>


<!-- Modal agregar categoria -->
<div
    id="modal-categoria"
    class="hidden fixed inset-0 z-50 flex justify-center items-center bg-black/50 p-4">

    <main
        class="relative z-20 w-full max-w-lg bg-surface-bright rounded-t-[32px] md:rounded-[32px] shadow-[0_40px_80px_rgba(123,84,85,0.15)] overflow-hidden animate-slide-up h-[795px] md:h-auto flex flex-col">

        <!-- BOTÓN CERRAR -->
        <button
            id="cerrar-modal-x"
            type="button"
            class="top-4 right-4 absolute flex justify-center items-center hover:bg-surface-container rounded-full w-10 h-10 text-on-surface-variant transition">

            <span class="material-symbols-outlined">
                close
            </span>

        </button>

        <!-- Header Image & Overlay -->
        <!-- Content Area -->
        <div class="px-margin-mobile pb-margin-mobile flex-1 overflow-y-auto py-stack-md">
            <div class="text-center mb-stack-lg">
                <h1 class="font-headline-md text-headline-md text-primary tracking-tight">Agregar Categoría</h1>
                <p class="text-on-surface-variant text-body-md opacity-80">Define una nueva familia olfativa para tu
                    catálogo</p>
            </div>
            <!-- Form -->
            <form id="form-categoria" class="space-y-stack-md">
                <div class="space-y-unit"><label
                        class="font-label-caps text-label-caps text-on-surface-variant block ml-1">Nombre de la
                        Categoría</label><input id="nombre-categoria"
                        class="w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-all placeholder:text-outline/50"
                        placeholder="Ej. Esencias Florales" type="text" /></div>
                <div class="space-y-unit"><label
                        class="font-label-caps text-label-caps text-on-surface-variant block ml-1">Descripción</label><textarea
                        id="descripcion-categoria"
                        class="w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-all placeholder:text-outline/50 resize-none"
                        placeholder="Fragancias delicadas con notas de jazmín y rosa" rows="3"></textarea></div>

            </form>
        </div>

        <!-- Botones -->
        <div
            class="px-margin-mobile py-stack-md bg-surface-bright/90 backdrop-blur-xl border-t border-outline-variant/20 flex gap-3 shrink-0">

            <button
                id="guardar-categoria"
                type="button"
                class="flex-1 py-4 bg-primary text-on-primary rounded-xl font-button text-button shadow-[0_12px_24px_rgba(123,84,85,0.2)] active:scale-[0.98] transition-all hover:bg-on-primary-fixed-variant">

                Guardar Categoría

            </button>

            <button
                id="cerrar-modal-categoria"
                type="button"
                class="flex-1 py-4 bg-surface-container-high text-on-surface-variant rounded-xl font-button text-button hover:bg-surface-variant transition-all">

                Cancelar

            </button>

        </div>
    </main>
</div>

<!-- Modal editar categoria -->
<div
    id="modal-editar-categoria"
    class="hidden fixed inset-0 z-50 flex justify-center items-center bg-black/50 p-4">

    <main
        class="relative z-20 w-full max-w-lg bg-surface-bright rounded-t-[32px] md:rounded-[32px] shadow-[0_40px_80px_rgba(123,84,85,0.15)] overflow-hidden animate-slide-up h-[795px] md:h-auto flex flex-col">

        <!-- ID OCULTO -->
        <input
            type="hidden"
            id="editar-id-categoria">

        <!-- BOTÓN CERRAR -->
        <button
            id="cerrar-modal-editar-x"
            type="button"
            class="top-4 right-4 absolute flex justify-center items-center hover:bg-surface-container rounded-full w-10 h-10 text-on-surface-variant transition">

            <span class="material-symbols-outlined">
                close
            </span>

        </button>

        <!-- CONTENIDO -->
        <div class="px-margin-mobile pb-margin-mobile flex-1 overflow-y-auto py-stack-md">

            <div class="text-center mb-stack-lg">

                <h1
                    class="font-headline-md text-headline-md text-primary tracking-tight">

                    Editar Categoría

                </h1>

                <p
                    class="text-on-surface-variant text-body-md opacity-80">

                    Modifica la información de la categoría seleccionada

                </p>

            </div>

            <!-- FORM -->
            <form
                id="form-editar-categoria"
                class="space-y-stack-md">

                <div class="space-y-unit">

                    <label
                        class="font-label-caps text-label-caps text-on-surface-variant block ml-1">

                        Nombre de la Categoría

                    </label>

                    <input
                        id="editar-nombre-categoria"
                        type="text"
                        class="w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-all">

                </div>

                <div class="space-y-unit">

                    <label
                        class="font-label-caps text-label-caps text-on-surface-variant block ml-1">

                        Descripción

                    </label>

                    <textarea
                        id="editar-descripcion-categoria"
                        rows="3"
                        class="w-full px-4 py-3 rounded-xl bg-surface-container-low border border-outline-variant/30 focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-all resize-none"></textarea>

                </div>

            </form>

        </div>

        <!-- BOTONES -->
        <div
            class="px-margin-mobile py-stack-md bg-surface-bright/90 backdrop-blur-xl border-t border-outline-variant/20 flex gap-3 shrink-0">

            <button
                id="actualizar-categoria"
                type="button"
                class="flex-1 py-4 bg-primary text-on-primary rounded-xl font-button text-button shadow-[0_12px_24px_rgba(123,84,85,0.2)] active:scale-[0.98] transition-all hover:bg-on-primary-fixed-variant">

                Actualizar Categoría

            </button>

            <button
                id="cerrar-modal-editar-categoria"
                type="button"
                class="flex-1 py-4 bg-surface-container-high text-on-surface-variant rounded-xl font-button text-button hover:bg-surface-variant transition-all">

                Cancelar

            </button>

        </div>

    </main>

</div>




<script src="../../assets/js/categorias.js?12345"></script>


<?php include 'includes/footer.php'; ?>