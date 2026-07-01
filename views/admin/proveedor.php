<?php
include 'includes/auth.php';

include 'includes/head.php';
include 'includes/menu.php';
?>

<?php

include("../../config/conexion.php");

$sql =
    "SELECT *
FROM proveedores
ORDER BY id DESC";

$resultado =
    $conn->query($sql);

if (!$resultado) {
    die("Error SQL: " . $conn->error);
}

$proveedores =
    $resultado->fetch_all(MYSQLI_ASSOC);




?>




<!-- Main Content -->
<main class="px-5 md:px-10 pt-24 pb-20 md:pb-10 w-full min-h-screen">


    <!-- Header Section -->
    <section class="mb-stack-lg">
        <div class="flex lg:flex-row flex-col justify-between lg:items-end gap-8">
            <div class="space-y-2">
                <h2 class="font-display-lg text-display-lg text-primary">Proveedores</h2>
            </div>
            <button id="abrir-modal-proveedor"
                class="flex justify-center items-center gap-2 bg-primary hover:opacity-90 shadow-lg px-6 py-3 rounded-xl font-button text-button text-on-primary active:scale-95 transition-all">

                <span class="material-symbols-outlined">
                    add
                </span>

                Agregar Nuevo Proveedor

            </button>
        </div>
        <!-- Search & Filters -->
        <div class="flex lg:flex-row flex-col gap-4 mt-8">
            <div class="relative flex-grow">
                <span
                    class="top-1/2 left-4 absolute text-outline -translate-y-1/2 material-symbols-outlined">search</span>
                <input
                    id="buscar-proveedor"
                    class="bg-surface-container-lowest py-3 pr-4 pl-12 border focus:border-primary rounded-xl border-outline-variant/50 focus:ring-2 focus:ring-primary-container w-full font-body-md transition-all"
                    placeholder="Buscar por nombre ..." type="text" />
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

        $proveedores = array_filter(
            $proveedores,
            fn($p) => $p["activo"] == 1
        );
    } elseif ($filtroEstado === "inactivos") {

        $proveedores = array_filter(
            $proveedores,
            fn($p) => $p["activo"] == 0
        );
    }




    // PAGINACIÓN
    $porPagina =
        isset($_GET["mostrar"])
        ? (int)$_GET["mostrar"]
        : 6;

    if (
        $porPagina <= 0
    ) {
        $porPagina = 6;
    }

    $pagina =
        isset($_GET["pagina"])
        ? (int)$_GET["pagina"]
        : 1;

    if (
        $pagina <= 0
    ) {
        $pagina = 1;
    }


    // TOTAL
    $total =
        count($proveedores);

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

    $proveedoresPagina =
        array_slice(
            $proveedores,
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
            <form
                class="w-full md:w-auto">

                <input
                    type="hidden"
                    name="pagina"
                    value="1">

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
            id="contenedor-proveedores"
            class="gap-16 md:gap-10 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3">

            <?php if (!empty($proveedoresPagina)): ?>

                <?php foreach ($proveedoresPagina as $proveedor): ?>

                    <div
                        data-id="<?= $proveedor['id'] ?>"
                        data-estado="<?= $proveedor['activo'] ?>"

                        data-nombre="<?= htmlspecialchars($proveedor['nombre']) ?>"
                        data-contacto="<?= htmlspecialchars($proveedor['contacto_nombre']) ?>"
                        data-telefono="<?= htmlspecialchars($proveedor['telefono']) ?>"
                        data-email="<?= htmlspecialchars($proveedor['email']) ?>"
                        data-direccion="<?= htmlspecialchars($proveedor['direccion']) ?>"
                        data-notas="<?= htmlspecialchars($proveedor['notas']) ?>"
                        data-imagen="<?= htmlspecialchars($proveedor['imagen_url']) ?>"

                        class="relative bg-surface-container-lowest shadow-[0_25px_55px_rgba(244,194,194,.15)] mt-16 px-5 pt-20 pb-8 border-[3px] border-primary/15 hover:border-primary/30 rounded-[32px] transition-all hover:-translate-y-2 card-proveedor cursor-pointer">

                        <!-- FOTO -->
                        <div
                            class="-top-16 left-1/2 absolute -translate-x-1/2">

                            <div
                                class="bg-white border-[8px] border-primary/15 rounded-full w-32 h-32 overflow-hidden">

                                <?php if (!empty($proveedor["imagen_url"])): ?>

                                    <img
                                        src="/Tienda_perfumenes/<?= $proveedor["imagen_url"] ?>"
                                        class="w-full h-full object-cover">

                                <?php else: ?>

                                    <div
                                        class="flex justify-center items-center w-full h-full">

                                        <span
                                            class="text-[50px] text-primary material-symbols-outlined">

                                            business

                                        </span>

                                    </div>

                                <?php endif; ?>

                            </div>

                        </div>



                        <!-- ESTADO -->
                        <div class="flex justify-center mb-6">

                            <span
                                class="
                        px-5
                        py-2

                        rounded-full

                        text-xs

                        <?= $proveedor["activo"]
                            ? "bg-green-100 text-green-700"
                            : "bg-orange-100 text-orange-700"
                        ?>">

                                <?= $proveedor["activo"]
                                    ? "Activo"
                                    : "Inactivo" ?>

                            </span>

                        </div>



                        <!-- TITULO -->
                        <div class="text-center">

                            <h3
                                class="font-semibold text-primary text-xl md:text-2xl">

                                <?= htmlspecialchars($proveedor["nombre"]) ?>

                            </h3>

                            <p
                                class="mt-2 text-secondary">

                                <?= $proveedor["contacto_nombre"] ?: "Sin contacto" ?>

                            </p>

                        </div>



                        <!-- INFO -->
                        <div class="space-y-4 mt-8">

                            <?php if ($proveedor["telefono"]): ?>

                                <div
                                    class="flex gap-3 bg-primary/5 p-3 rounded-xl">

                                    <span>📞</span>

                                    <span class="break-all">

                                        <?= htmlspecialchars($proveedor["telefono"]) ?>

                                    </span>

                                </div>

                            <?php endif; ?>


                            <?php if ($proveedor["email"]): ?>

                                <div
                                    class="flex gap-3 bg-primary/5 p-3 rounded-xl min-w-0">

                                    <span
                                        class="text-primary material-symbols-outlined shrink-0">

                                        mail

                                    </span>

                                    <span
                                        class="min-w-0 text-sm break-all">

                                        <?= htmlspecialchars($proveedor["email"]) ?>

                                    </span>

                                </div>

                            <?php endif; ?>


                            <?php if ($proveedor["direccion"]): ?>

                                <div
                                    class="flex gap-3 bg-primary/5 p-3 rounded-xl">

                                    <span>📍</span>

                                    <span class="break-words">

                                        <?= htmlspecialchars($proveedor["direccion"]) ?>

                                    </span>

                                </div>

                            <?php endif; ?>

                        </div>



                        <!-- BOTONES -->
                        <div
                            class="flex justify-center gap-4 mt-8">

                            <button
                                data-id="<?= $proveedor['id'] ?>"
                                data-nombre="<?= htmlspecialchars($proveedor['nombre']) ?>"
                                data-contacto="<?= htmlspecialchars($proveedor['contacto_nombre']) ?>"
                                data-telefono="<?= htmlspecialchars($proveedor['telefono']) ?>"
                                data-email="<?= htmlspecialchars($proveedor['email']) ?>"
                                data-direccion="<?= htmlspecialchars($proveedor['direccion']) ?>"
                                data-notas="<?= htmlspecialchars($proveedor['notas']) ?>"
                                data-imagen="<?= htmlspecialchars($proveedor['imagen_url']) ?>"

                                class="bg-secondary-container/20 rounded-full w-12 h-12 hover:scale-110 transition editar-proveedor">

                                <span class="material-symbols-outlined">

                                    edit

                                </span>

                            </button>



                            <button
                                data-id="<?= $proveedor["id"] ?>"
                                data-estado="<?= $proveedor["activo"] ?>"
                                class="eliminar-proveedor
                            w-12 h-12 rounded-full
                            <?= $proveedor["activo"]
                                ? "bg-error-container/20 text-error"
                                : "bg-green-100 text-green-700" ?>">

                                <span class="material-symbols-outlined">

                                    <?= $proveedor["activo"]
                                        ? "delete"
                                        : "restart_alt" ?>

                                </span>

                            </button>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-span-full py-24 text-center">

                    No hay proveedores registrados

                </div>

            <?php endif; ?>

        </section>



        <!-- PAGINACION -->
        <?php if ($totalPaginas > 1): ?>

            <div
                class="flex flex-wrap justify-center gap-3 mt-14">

                <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>

                    <a
                        href="?pagina=<?= $i ?>&mostrar=<?= $porPagina ?>"

                        class=" w-12 h-12 rounded-full flex justify-center items-center

                <?= $pagina == $i
                        ? "bg-primary text-white"
                        : "border border-primary/15 hover:bg-primary/10"
                ?>">

                        <?= $i ?>

                    </a>

                <?php endfor; ?>

            </div>

        <?php endif; ?>

    </div>

</main>


<!-- MODAL AGREGAR PROVEEDOR -->
<div id="modal-proveedor" class="hidden z-[999] fixed inset-0 justify-center items-center">

    <!-- Modal Backdrop -->
    <div
        id="cerrar-modal-fondo"
        class="absolute inset-0 bg-on-background/40 backdrop-blur-sm">
    </div>

    <main
        class="z-20 relative flex flex-col bg-surface-bright shadow-[0_30px_60px_rgba(123,84,85,0.12)] rounded-[28px] w-[92%] max-w-[580px] max-h-[90vh] overflow-hidden animate-slide-up">
        <!-- Header Image & Overlay -->
        <div class="relative w-full h-48 shrink-0">
            <img class="w-full h-full object-cover"
                data-alt="A soft-focus lifestyle photography shot of a high-end apothecary shelf featuring elegant glass perfume bottles and raw botanical ingredients. The lighting is warm and luminous, characteristic of a bright midday sun filtering through linen curtains. The palette is dominated by soft creams, muted roses, and delicate wood tones, perfectly embodying the Aura and Essence luxury fragrance brand identity. The mood is serene, professional, and deeply aesthetic."
                src="https://lh3.googleusercontent.com/aida-public/AB6AXuCf7kZ4K8G9XaMlp90BWo9ybXgEcaZv-MOW4Y9wokzoywazNtzSp_PscRin0S5cvsBiKlZ95Jjapnia-8ELSWozDnkBuOAtTgjRls_CrAgxPmPnCNdap4RmNnjoKxCAF1Y3m_oZ935G4HPf0fVtVsyJna7TX4SJmvHjHrEa38hHfPOJOlnvnrCSKGslVf4_cTr4pYtwQb9oPhXxZAindcJckv0JxkvNJKYKnInMq3G1iZaZld_wPzLkLJJio3oLa38AcTOQWTYM_24n" />
            <div class="absolute inset-0 bg-gradient-to-b from-transparent to-surface-bright"></div>

            <!-- Photo Upload -->
            <div class="bottom-0 left-1/2 absolute -translate-x-1/2 translate-y-1/2">

                <div id="abrir-selector-foto"
                    class="group relative cursor-pointer">

                    <!-- Input oculto -->
                    <input
                        id="imagen-proveedor"
                        name="imagen"
                        type="file"
                        accept="image/*"
                        class="hidden">

                    <!-- Vista previa -->
                    <div
                        id="preview-container"
                        class="flex justify-center items-center bg-surface-container-high shadow-lg border-4 border-surface-bright rounded-full w-24 h-24 overflow-hidden group-hover:scale-105 transition">

                        <!-- Imagen -->
                        <img
                            id="preview-imagen"
                            class="hidden w-full h-full object-cover">

                        <!-- Icono inicial -->
                        <span
                            id="icono-camara"
                            class="text-outline text-3xl material-symbols-outlined">
                            add_a_photo
                        </span>

                    </div>

                    <!-- Botón editar -->
                    <button
                        type="button"
                        class="right-0 bottom-0 absolute flex justify-center items-center bg-primary shadow-md rounded-full w-8 h-8 text-on-primary">

                        <span class="text-[18px] material-symbols-outlined">
                            edit
                        </span>

                    </button>

                </div>

            </div>

            <!-- Close Button (Mobile Dismissal) -->
            <button id="cerrar-modal-proveedor"
                class="top-4 right-4 absolute flex justify-center items-center bg-surface-bright/80 hover:bg-surface-bright backdrop-blur-md rounded-full w-10 h-10 text-on-surface-variant active:scale-90 transition-all">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <!-- Content Area -->
        <div class="flex-1 px-margin-mobile pt-16 pb-margin-mobile overflow-y-auto">

            <!-- Form -->
            <form id="form-proveedor" class="space-y-5">

                <input
                    type="hidden"
                    name="accion"
                    value="guardar">

                <!-- EMPRESA -->
                <div class="space-y-2">
                    <label class="font-medium text-on-surface-variant text-sm">
                        Nombre Empresa
                    </label>

                    <input
                        name="nombre_empresa"
                        type="text"
                        placeholder="Ej. Lumina Essence Supply"
                        class="bg-surface-container-low px-4 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all" />
                </div>

                <!-- CONTACTO -->
                <div class="space-y-2">
                    <label class="font-medium text-on-surface-variant text-sm">
                        Nombre del Contacto
                    </label>

                    <input
                        name="contacto_nombre"
                        type="text"
                        placeholder="Ej. María González"
                        class="bg-surface-container-low px-4 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all" />
                </div>

                <!-- TELÉFONO + EMAIL -->
                <div class="gap-4 grid grid-cols-1 md:grid-cols-2">

                    <div class="space-y-2">
                        <label class="font-medium text-on-surface-variant text-sm">
                            Teléfono
                        </label>

                        <input
                            name="telefono"
                            type="tel"
                            placeholder="+505 8888 8888"
                            class="bg-surface-container-low px-4 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all" />
                    </div>

                    <div class="space-y-2">
                        <label class="font-medium text-on-surface-variant text-sm">
                            Email
                        </label>

                        <input
                            name="email"
                            type="email"
                            placeholder="empresa@email.com"
                            class="bg-surface-container-low px-4 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all" />
                    </div>

                </div>

                <!-- DIRECCIÓN -->
                <div class="space-y-2">

                    <label class="font-medium text-on-surface-variant text-sm">
                        Dirección
                    </label>

                    <textarea
                        name="direccion"
                        rows="3"
                        placeholder="Ciudad, calle, referencia..."
                        class="bg-surface-container-low px-4 py-3 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full min-h-[110px] transition-all resize-none"></textarea>

                </div>

                <!-- NOTAS -->
                <div class="space-y-2">

                    <label class="font-medium text-on-surface-variant text-sm">
                        Notas
                    </label>

                    <textarea name="notas" rows="3" placeholder="Observaciones del proveedor..."
                        class="bg-surface-container-low px-4 py-3 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full transition-all resize-none"></textarea>

                </div>



            </form>

        </div>
        <!-- Sticky Action Buttons -->
        <div
            class="flex flex-col gap-3 bg-surface-bright/90 backdrop-blur-xl px-margin-mobile py-stack-md border-t border-outline-variant/20 shrink-0">
            <button
                id="guardar-proveedor"
                type="submit"
                form="form-proveedor"
                class="bg-primary py-4 rounded-xl w-full text-on-primary">

                Guardar Proveedor

            </button>
            <button class="cerrar-modal"
                class="bg-surface-container-high hover:bg-surface-variant py-4 rounded-xl w-full font-button text-button text-on-surface-variant active:scale-[0.98] transition-all">
                Cancelar
            </button>
        </div>

    </main>

</div>


<!-- MODAL EDITAR PROVEEDOR -->
<div id="modal-editar-proveedor"
    class="hidden z-[999] fixed inset-0 justify-center items-center">

    <!-- Fondo -->
    <div
        id="cerrar-modal-editar-fondo"
        class="absolute inset-0 bg-on-background/40 backdrop-blur-sm">
    </div>

    <main
        class="z-20 relative flex flex-col bg-surface-bright shadow-[0_30px_60px_rgba(123,84,85,0.12)] rounded-[28px] w-[92%] max-w-[580px] max-h-[90vh] overflow-hidden animate-slide-up">

        <!-- CABECERA -->
        <div class="relative h-48">

            <img
                src="https://lh3.googleusercontent.com/aida-public/AB6AXuCf7kZ4K8G9XaMlp90BWo9ybXgEcaZv-MOW4Y9wokzoywazNtzSp_PscRin0S5cvsBiKlZ95Jjapnia-8ELSWozDnkBuOAtTgjRls_CrAgxPmPnCNdap4RmNnjoKxCAF1Y3m_oZ935G4HPf0fVtVsyJna7TX4SJmvHjHrEa38hHfPOJOlnvnrCSKGslVf4_cTr4pYtwQb9oPhXxZAindcJckv0JxkvNJKYKnInMq3G1iZaZld_wPzLkLJJio3oLa38AcTOQWTYM_24n"
                class="w-full h-full object-cover">

            <div
                class="absolute inset-0 bg-gradient-to-b from-transparent to-surface-bright">
            </div>


            <!-- FOTO -->
            <div
                class="bottom-0 left-1/2 absolute -translate-x-1/2 translate-y-1/2">

                <div class="relative cursor-pointer">



                    <div
                        id="editar-preview-container"
                        class="bg-surface-container-high shadow-lg border-4 border-white rounded-full w-24 h-24 overflow-hidden">

                        <img
                            id="editar-preview"
                            class="hidden w-full h-full object-cover">

                        <div
                            id="editar-icono"
                            class="flex justify-center items-center w-full h-full">

                            <span
                                class="text-3xl material-symbols-outlined">

                                add_a_photo

                            </span>

                        </div>

                    </div>

                    <button
                        type="button"

                        onclick="document.getElementById('editar-imagen').click()"

                        class="right-0 bottom-0 absolute bg-primary rounded-full w-8 h-8 text-white">

                        <span class="text-[18px] material-symbols-outlined">

                            edit

                        </span>

                    </button>

                </div>

            </div>


            <!-- CERRAR -->
            <button
                id="cerrar-modal-editar"

                class="top-4 right-4 absolute bg-white/80 rounded-full w-10 h-10">

                <span class="material-symbols-outlined">

                    close

                </span>

            </button>

        </div>



        <!-- FORM -->
        <div class="flex-1 px-margin-mobile pt-16 pb-margin-mobile overflow-y-auto">

            <form
                id="form-editar-proveedor"
                class="space-y-5">

                <input
                    type="hidden"
                    name="accion"
                    value="editar">

                <input
                    id="editar-imagen"
                    name="imagen"
                    type="file"
                    accept="image/*"
                    class="hidden">

                <!-- ID -->
                <input
                    type="hidden"
                    name="id"
                    id="editar-id">


                <!-- EMPRESA -->
                <div class="space-y-2">

                    <label class="font-medium text-on-surface-variant text-sm">

                        Nombre Empresa

                    </label>

                    <input
                        id="editar-nombre"
                        name="nombre_empresa"

                        type="text"

                        class="bg-surface-container-low px-4 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all">

                </div>


                <!-- CONTACTO -->
                <div class="space-y-2">

                    <label class="font-medium text-on-surface-variant text-sm">

                        Nombre del Contacto

                    </label>

                    <input
                        id="editar-contacto"
                        name="contacto_nombre"

                        type="text"

                        class="bg-surface-container-low px-4 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all">

                </div>


                <!-- TELEFONO + EMAIL -->
                <div class="gap-4 grid grid-cols-1 md:grid-cols-2">

                    <div class="space-y-2">

                        <label class="font-medium text-on-surface-variant text-sm">

                            Teléfono

                        </label>

                        <input
                            id="editar-telefono"
                            name="telefono"

                            type="tel"

                            class="bg-surface-container-low px-4 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all">

                    </div>


                    <div class="space-y-2">

                        <label class="font-medium text-on-surface-variant text-sm">

                            Email

                        </label>

                        <input
                            id="editar-email"
                            name="email"

                            type="email"

                            class="bg-surface-container-low px-4 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all">

                    </div>

                </div>


                <!-- DIRECCIÓN -->
                <div class="space-y-2">

                    <label class="font-medium text-on-surface-variant text-sm">

                        Dirección

                    </label>

                    <textarea
                        id="editar-direccion"
                        name="direccion"

                        rows="3"

                        class="bg-surface-container-low px-4 py-3 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full min-h-[110px] transition-all resize-none">
        </textarea>

                </div>


                <!-- NOTAS -->
                <div class="space-y-2">

                    <label class="font-medium text-on-surface-variant text-sm">

                        Notas

                    </label>

                    <textarea
                        id="editar-notas"
                        name="notas"

                        rows="3"

                        class="bg-surface-container-low px-4 py-3 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full transition-all resize-none">
        </textarea>

                </div>

            </form>

        </div>

        <!-- BOTONES -->
        <div
            class="flex flex-col gap-3 p-6 border-t">

            <button
                id="actualizar-proveedor"

                form="form-editar-proveedor"

                class="bg-primary py-4 rounded-xl w-full text-white">

                Actualizar Proveedor

            </button>


            <button
                class="py-4 rounded-xl w-full cerrar-modal">

                Cancelar

            </button>

        </div>

    </main>

</div>


<!-- MODAL VER PROVEEDOR -->
<div
    id="modal-ver-proveedor"
    class="hidden fixed inset-0 z-[999] items-center justify-center">

    <!-- Fondo -->
    <div
        id="cerrar-modal-ver-proveedor-fondo"
        class="absolute inset-0 bg-on-background/40 backdrop-blur-sm">
    </div>

    <main
        class="relative z-20 flex flex-col bg-surface-bright rounded-[28px]
        shadow-[0_30px_60px_rgba(123,84,85,0.12)]
        w-[92%] max-w-[650px] max-h-[90vh]
        overflow-hidden animate-slide-up">

        <!-- Header -->
        <div class="relative h-48">

            <img
                src="https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=1200"
                class="w-full h-full object-cover">

            <div class="absolute inset-0 bg-gradient-to-b from-transparent to-surface-bright"></div>

            <!-- Imagen proveedor -->
            <div class="absolute left-1/2 bottom-0 -translate-x-1/2 translate-y-1/2">

                <div
                    class="w-28 h-28 rounded-full overflow-hidden border-4 border-white shadow-lg bg-surface-container">

                    <img
                        id="view_proveedor_imagen"
                        src=""
                        class="w-full h-full object-cover">

                </div>

            </div>

            <!-- Cerrar -->
            <button
                id="cerrar-modal-ver-proveedor"
                class="absolute top-4 right-4 flex items-center justify-center
                w-10 h-10 rounded-full bg-surface-bright/80 hover:bg-surface-bright">

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>

        <!-- Contenido -->
        <div class="flex-1 overflow-y-auto pt-20 px-8 pb-8">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                <!-- Empresa -->
                <div>

                    <label class="text-sm font-medium text-on-surface-variant">

                        Empresa

                    </label>

                    <div
                        id="view_proveedor_nombre"
                        class="mt-2 bg-surface-container-low rounded-xl px-4 py-3">

                    </div>

                </div>

                <!-- Contacto -->
                <div>

                    <label class="text-sm font-medium text-on-surface-variant">

                        Contacto

                    </label>

                    <div
                        id="view_proveedor_contacto"
                        class="mt-2 bg-surface-container-low rounded-xl px-4 py-3">

                    </div>

                </div>

                <!-- Teléfono -->
                <div>

                    <label class="text-sm font-medium text-on-surface-variant">

                        Teléfono

                    </label>

                    <div
                        id="view_proveedor_telefono"
                        class="mt-2 bg-surface-container-low rounded-xl px-4 py-3">

                    </div>

                </div>

                <!-- Email -->
                <div>

                    <label class="text-sm font-medium text-on-surface-variant">

                        Email

                    </label>

                    <div
                        id="view_proveedor_email"
                        class="mt-2 bg-surface-container-low rounded-xl px-4 py-3 break-all">

                    </div>

                </div>

            </div>

            <!-- Dirección -->
            <div class="mt-5">

                <label class="text-sm font-medium text-on-surface-variant">

                    Dirección

                </label>

                <div
                    id="view_proveedor_direccion"
                    class="mt-2 bg-surface-container-low rounded-xl px-4 py-3 min-h-[90px] break-words">

                </div>

            </div>

            <!-- Notas -->
            <div class="mt-5">

                <label class="text-sm font-medium text-on-surface-variant">

                    Notas

                </label>

                <div
                    id="view_proveedor_notas"
                    class="mt-2 bg-surface-container-low rounded-xl px-4 py-3 min-h-[120px] break-words">

                </div>

            </div>

        </div>

        <!-- Footer -->
        <div
            class="border-t border-outline-variant/20 p-6 bg-surface-bright">

            <button
                class="cerrar-modal-ver-proveedor w-full py-4 rounded-xl
                bg-primary text-white">

                Cerrar

            </button>

        </div>

    </main>

</div>


<script src="../../assets/js/proveedores.js"></script>

<?php include 'includes/footer.php'; ?>