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
<main class="pt-24 pb-20 md:pb-10 min-h-screen px-5 md:px-10 w-full">


    <!-- Header Section -->
    <section class="mb-stack-lg">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-8">
            <div class="space-y-2">
                <h2 class="font-display-lg text-display-lg text-primary">Proveedores</h2>
            </div>
            <button id="abrir-modal-proveedor" class="flex items-center justify-center gap-2 bg-primary text-on-primary font-button text-button px-6 py-3 rounded-xl shadow-lg hover:opacity-90 active:scale-95 transition-all">

                <span class="material-symbols-outlined">
                    add
                </span>

                Agregar Nuevo Proveedor

            </button>
        </div>
        <!-- Search & Filters -->
        <div class="mt-8 flex flex-col lg:flex-row gap-4">
            <div class="relative flex-grow">
                <span
                    class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline">search</span>
                <input
                    id="buscar-proveedor"
                    class="w-full pl-12 pr-4 py-3 bg-surface-container-lowest border border-outline-variant/50 rounded-xl focus:ring-2 focus:ring-primary-container focus:border-primary transition-all font-body-md"
                    placeholder="Buscar por nombre ..." type="text" />
            </div>
            <div class="relative">

                <button
                    id="btn-filtros-proveedores"
                    class="flex items-center gap-2 px-4 py-3 bg-secondary-container text-on-secondary-container rounded-xl font-button text-button">

                    <span class="material-symbols-outlined">
                        filter_list
                    </span>

                    Filtros

                </button>

                <!-- MENÚ -->
                <div
                    id="menu-filtros-proveedores"
                    class="hidden absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border z-50">

                    <a
                        href="?estado=todos"
                        class="block w-full text-left px-4 py-3 hover:bg-gray-100">

                        Todos

                    </a>

                    <a
                        href="?estado=activos"
                        class="block w-full text-left px-4 py-3 hover:bg-gray-100">

                        Activos

                    </a>

                    <a
                        href="?estado=inactivos"
                        class="block w-full text-left px-4 py-3 hover:bg-gray-100">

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
        class="
            max-w-[1800px]
            mx-auto

            bg-surface-container-low

            border
            border-primary/10

            rounded-[28px] md:rounded-[40px]

            px-4 py-8
            md:p-10

            overflow-hidden">

        <!-- CABECERA -->
        <div
            class="
                    flex
                    flex-col
                    md:flex-row

                    justify-between
                    items-center

                    gap-4

                    mb-14">

            <!-- IZQUIERDA -->
            <div
                class="
                w-full
                md:w-auto

                text-left">

                <p
                    class="
                    text-lg
                    text-primary">

                    Total registrados:

                    <span
                        class="
                        font-bold
                        text-2xl">

                        <?= $total ?>

                    </span>

                </p>

            </div>


            <!-- DERECHA -->
            <form
                class="
                w-full
                md:w-auto">

                <input
                    type="hidden"
                    name="pagina"
                    value="1">

                <select
                    name="mostrar"

                    onchange="this.form.submit()"

                    class="
                        w-full
                        md:w-auto

                        px-5
                        py-3

                        rounded-xl

                        border
                        border-primary/15">

                    <option
                        value="6"
                        <?= $porPagina == 6 ? "selected" : "" ?>>

                        Mostrar 6

                    </option>

                    <option
                        value="9"
                        <?= $porPagina == 9 ? "selected" : "" ?>>

                        Mostrar 9

                    </option>

                    <option
                        value="12"
                        <?= $porPagina == 12 ? "selected" : "" ?>>

                        Mostrar 12

                    </option>

                    <option
                        value="18"
                        <?= $porPagina == 18 ? "selected" : "" ?>>

                        Mostrar 18

                    </option>

                </select>

            </form>

        </div>



        <!-- GRID -->
        <section
            class="
                grid
                grid-cols-1
                md:grid-cols-2
                xl:grid-cols-3

                gap-16
                md:gap-10">

            <?php if (!empty($proveedoresPagina)): ?>

                <?php foreach ($proveedoresPagina as $proveedor): ?>

                    <div
                        data-estado="<?= $proveedor['activo'] ?>"
                        data-nombre="<?= strtolower(htmlspecialchars($proveedor['nombre'])) ?>"
                        class=" card-proveedor

                relative

                mt-16

                bg-surface-container-lowest

                rounded-[32px]

                border-[3px]
                border-primary/15

                shadow-[0_25px_55px_rgba(244,194,194,.15)]

                pt-20
                pb-8
                px-5

                hover:-translate-y-2
                hover:border-primary/30

                transition-all">

                        <!-- FOTO -->
                        <div
                            class="
                    absolute
                    -top-16

                    left-1/2
                    -translate-x-1/2">

                            <div
                                class="
                        w-32
                        h-32

                        rounded-full

                        overflow-hidden

                        border-[8px]
                        border-primary/15

                        bg-white">

                                <?php if (!empty($proveedor["imagen_url"])): ?>

                                    <img
                                        src="/Tienda_perfumenes/<?= $proveedor["imagen_url"] ?>"
                                        class="w-full h-full object-cover">

                                <?php else: ?>

                                    <div
                                        class="
                                w-full
                                h-full

                                flex
                                justify-center
                                items-center">

                                        <span
                                            class="
                                    material-symbols-outlined
                                    text-[50px]
                                    text-primary">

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
                                class="
                        text-xl
                        md:text-2xl

                        font-semibold
                        text-primary">

                                <?= htmlspecialchars($proveedor["nombre"]) ?>

                            </h3>

                            <p
                                class="
                        mt-2
                        text-secondary">

                                <?= $proveedor["contacto_nombre"] ?: "Sin contacto" ?>

                            </p>

                        </div>



                        <!-- INFO -->
                        <div class="mt-8 space-y-4">

                            <?php if ($proveedor["telefono"]): ?>

                                <div
                                    class="
                            flex
                            gap-3

                            p-3

                            rounded-xl

                            bg-primary/5">

                                    <span>📞</span>

                                    <span class="break-all">

                                        <?= htmlspecialchars($proveedor["telefono"]) ?>

                                    </span>

                                </div>

                            <?php endif; ?>


                            <?php if ($proveedor["email"]): ?>

                                <div
                                    class="
                            flex
                            gap-3

                            p-3

                            rounded-xl

                            bg-primary/5

                            min-w-0">

                                    <span
                                        class="
                                material-symbols-outlined
                                text-primary
                                shrink-0">

                                        mail

                                    </span>

                                    <span
                                        class="
                                break-all
                                text-sm
                                min-w-0">

                                        <?= htmlspecialchars($proveedor["email"]) ?>

                                    </span>

                                </div>

                            <?php endif; ?>


                            <?php if ($proveedor["direccion"]): ?>

                                <div
                                    class="
                            flex
                            gap-3

                            p-3

                            rounded-xl

                            bg-primary/5">

                                    <span>📍</span>

                                    <span class="break-words">

                                        <?= htmlspecialchars($proveedor["direccion"]) ?>

                                    </span>

                                </div>

                            <?php endif; ?>

                        </div>



                        <!-- BOTONES -->
                        <div
                            class="
                                flex
                                justify-center

                                gap-4

                                mt-8">

                            <button
                                data-id="<?= $proveedor['id'] ?>"
                                data-nombre="<?= htmlspecialchars($proveedor['nombre']) ?>"
                                data-contacto="<?= htmlspecialchars($proveedor['contacto_nombre']) ?>"
                                data-telefono="<?= htmlspecialchars($proveedor['telefono']) ?>"
                                data-email="<?= htmlspecialchars($proveedor['email']) ?>"
                                data-direccion="<?= htmlspecialchars($proveedor['direccion']) ?>"
                                data-notas="<?= htmlspecialchars($proveedor['notas']) ?>"
                                data-imagen="<?= htmlspecialchars($proveedor['imagen_url']) ?>"

                                class=" editar-proveedor w-12 h-12 rounded-full bg-secondary-container/20 hover:scale-110 transition">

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

                <div class="col-span-full text-center py-24">

                    No hay proveedores registrados

                </div>

            <?php endif; ?>

        </section>



        <!-- PAGINACION -->
        <?php if ($totalPaginas > 1): ?>

            <div
                class="
        mt-14

        flex
        flex-wrap

        justify-center

        gap-3">

                <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>

                    <a
                        href="?pagina=<?= $i ?>&mostrar=<?= $porPagina ?>"

                        class="
                w-12
                h-12

                rounded-full

                flex
                justify-center
                items-center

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
<div id="modal-proveedor" class="fixed inset-0 z-[999] hidden items-center justify-center">

    <!-- Modal Backdrop -->
    <div
        id="cerrar-modal-fondo"
        class="absolute inset-0 bg-on-background/40 backdrop-blur-sm">
    </div>

    <main class="relative z-20 w-[92%] max-w-[580px] max-h-[90vh] bg-surface-bright rounded-[28px] shadow-[0_30px_60px_rgba(123,84,85,0.12)] overflow-hidden animate-slide-up flex flex-col">
        <!-- Header Image & Overlay -->
        <div class="relative h-48 w-full shrink-0">
            <img class="w-full h-full object-cover"
                data-alt="A soft-focus lifestyle photography shot of a high-end apothecary shelf featuring elegant glass perfume bottles and raw botanical ingredients. The lighting is warm and luminous, characteristic of a bright midday sun filtering through linen curtains. The palette is dominated by soft creams, muted roses, and delicate wood tones, perfectly embodying the Aura and Essence luxury fragrance brand identity. The mood is serene, professional, and deeply aesthetic."
                src="https://lh3.googleusercontent.com/aida-public/AB6AXuCf7kZ4K8G9XaMlp90BWo9ybXgEcaZv-MOW4Y9wokzoywazNtzSp_PscRin0S5cvsBiKlZ95Jjapnia-8ELSWozDnkBuOAtTgjRls_CrAgxPmPnCNdap4RmNnjoKxCAF1Y3m_oZ935G4HPf0fVtVsyJna7TX4SJmvHjHrEa38hHfPOJOlnvnrCSKGslVf4_cTr4pYtwQb9oPhXxZAindcJckv0JxkvNJKYKnInMq3G1iZaZld_wPzLkLJJio3oLa38AcTOQWTYM_24n" />
            <div class="absolute inset-0 bg-gradient-to-b from-transparent to-surface-bright"></div>

            <!-- Photo Upload -->
            <div class="absolute bottom-0 left-1/2 -translate-x-1/2 translate-y-1/2">

                <div id="abrir-selector-foto"
                    class="relative group cursor-pointer">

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
                        class="w-24 h-24 rounded-full border-4 border-surface-bright bg-surface-container-high overflow-hidden shadow-lg flex items-center justify-center group-hover:scale-105 transition">

                        <!-- Imagen -->
                        <img
                            id="preview-imagen"
                            class="hidden w-full h-full object-cover">

                        <!-- Icono inicial -->
                        <span
                            id="icono-camara"
                            class="material-symbols-outlined text-outline text-3xl">
                            add_a_photo
                        </span>

                    </div>

                    <!-- Botón editar -->
                    <button
                        type="button"
                        class="absolute bottom-0 right-0 bg-primary text-on-primary w-8 h-8 rounded-full flex items-center justify-center shadow-md">

                        <span class="material-symbols-outlined text-[18px]">
                            edit
                        </span>

                    </button>

                </div>

            </div>

            <!-- Close Button (Mobile Dismissal) -->
            <button id="cerrar-modal-proveedor"
                class="absolute top-4 right-4 w-10 h-10 rounded-full bg-surface-bright/80 backdrop-blur-md flex items-center justify-center text-on-surface-variant transition-all hover:bg-surface-bright active:scale-90">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        <!-- Content Area -->
        <div class="px-margin-mobile pt-16 pb-margin-mobile flex-1 overflow-y-auto">

            <!-- Form -->
            <form id="form-proveedor" class="space-y-5">

                <input
                    type="hidden"
                    name="accion"
                    value="guardar">

                <!-- EMPRESA -->
                <div class="space-y-2">
                    <label class="text-sm text-on-surface-variant font-medium">
                        Nombre Empresa
                    </label>

                    <input
                        name="nombre_empresa"
                        type="text"
                        placeholder="Ej. Lumina Essence Supply"
                        class="w-full h-12 px-4 rounded-xl bg-surface-container-low border border-outline-variant/30
        focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all" />
                </div>

                <!-- CONTACTO -->
                <div class="space-y-2">
                    <label class="text-sm text-on-surface-variant font-medium">
                        Nombre del Contacto
                    </label>

                    <input
                        name="contacto_nombre"
                        type="text"
                        placeholder="Ej. María González"
                        class="w-full h-12 px-4 rounded-xl bg-surface-container-low border border-outline-variant/30
        focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all" />
                </div>

                <!-- TELÉFONO + EMAIL -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <div class="space-y-2">
                        <label class="text-sm text-on-surface-variant font-medium">
                            Teléfono
                        </label>

                        <input
                            name="telefono"
                            type="tel"
                            placeholder="+505 8888 8888"
                            class="w-full h-12 px-4 rounded-xl bg-surface-container-low border border-outline-variant/30
            focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all" />
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm text-on-surface-variant font-medium">
                            Email
                        </label>

                        <input
                            name="email"
                            type="email"
                            placeholder="empresa@email.com"
                            class="w-full h-12 px-4 rounded-xl bg-surface-container-low border border-outline-variant/30
            focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all" />
                    </div>

                </div>

                <!-- DIRECCIÓN -->
                <div class="space-y-2">

                    <label class="text-sm text-on-surface-variant font-medium">
                        Dirección
                    </label>

                    <textarea
                        name="direccion"
                        rows="3"
                        placeholder="Ciudad, calle, referencia..."
                        class="w-full min-h-[110px] px-4 py-3 rounded-xl resize-none bg-surface-container-low border border-outline-variant/30 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all"></textarea>

                </div>

                <!-- NOTAS -->
                <div class="space-y-2">

                    <label class="text-sm text-on-surface-variant font-medium">
                        Notas
                    </label>

                    <textarea name="notas" rows="3" placeholder="Observaciones del proveedor..." class="w-full px-4 py-3 rounded-xl resize-none bg-surface-container-low border border-outline-variant/30 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition-all"></textarea>

                </div>



            </form>

        </div>
        <!-- Sticky Action Buttons -->
        <div class="px-margin-mobile py-stack-md bg-surface-bright/90 backdrop-blur-xl border-t border-outline-variant/20 flex flex-col gap-3 shrink-0">
            <button
                id="guardar-proveedor"
                type="submit"
                form="form-proveedor"
                class="w-full py-4 bg-primary text-on-primary rounded-xl">

                Guardar Proveedor

            </button>
            <button class="cerrar-modal"
                class="w-full py-4 bg-surface-container-high text-on-surface-variant rounded-xl font-button text-button active:scale-[0.98] transition-all hover:bg-surface-variant">
                Cancelar
            </button>
        </div>

    </main>

</div>


<!-- MODAL EDITAR PROVEEDOR -->
<div id="modal-editar-proveedor"
    class="fixed inset-0 z-[999] hidden items-center justify-center">

    <!-- Fondo -->
    <div
        id="cerrar-modal-editar-fondo"
        class="absolute inset-0 bg-on-background/40 backdrop-blur-sm">
    </div>

    <main
        class="relative z-20 w-[92%] max-w-[580px] max-h-[90vh]
    bg-surface-bright rounded-[28px]
    shadow-[0_30px_60px_rgba(123,84,85,0.12)]
    overflow-hidden animate-slide-up flex flex-col">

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
                class="absolute bottom-0 left-1/2 -translate-x-1/2 translate-y-1/2">

                <div class="relative cursor-pointer">



                    <div
                        id="editar-preview-container"
                        class="w-24 h-24 rounded-full overflow-hidden
                    border-4 border-white bg-surface-container-high
                    shadow-lg">

                        <img
                            id="editar-preview"
                            class="w-full h-full object-cover hidden">

                        <div
                            id="editar-icono"
                            class="w-full h-full flex items-center justify-center">

                            <span
                                class="material-symbols-outlined text-3xl">

                                add_a_photo

                            </span>

                        </div>

                    </div>

                    <button
                        type="button"

                        onclick="document.getElementById('editar-imagen').click()"

                        class="absolute bottom-0 right-0
                    w-8 h-8 rounded-full
                    bg-primary text-white">

                        <span class="material-symbols-outlined text-[18px]">

                            edit

                        </span>

                    </button>

                </div>

            </div>


            <!-- CERRAR -->
            <button
                id="cerrar-modal-editar"

                class="absolute top-4 right-4
            w-10 h-10 rounded-full
            bg-white/80">

                <span class="material-symbols-outlined">

                    close

                </span>

            </button>

        </div>



        <!-- FORM -->
        <div class="px-margin-mobile pt-16 pb-margin-mobile flex-1 overflow-y-auto">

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

                    <label class="text-sm text-on-surface-variant font-medium">

                        Nombre Empresa

                    </label>

                    <input
                        id="editar-nombre"
                        name="nombre_empresa"

                        type="text"

                        class="
            w-full
            h-12
            px-4

            rounded-xl

            bg-surface-container-low

            border
            border-outline-variant/30

            focus:border-primary
            focus:ring-2
            focus:ring-primary/20

            outline-none
            transition-all">

                </div>


                <!-- CONTACTO -->
                <div class="space-y-2">

                    <label class="text-sm text-on-surface-variant font-medium">

                        Nombre del Contacto

                    </label>

                    <input
                        id="editar-contacto"
                        name="contacto_nombre"

                        type="text"

                        class="
            w-full
            h-12
            px-4

            rounded-xl

            bg-surface-container-low

            border
            border-outline-variant/30

            focus:border-primary
            focus:ring-2
            focus:ring-primary/20

            outline-none
            transition-all">

                </div>


                <!-- TELEFONO + EMAIL -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <div class="space-y-2">

                        <label class="text-sm text-on-surface-variant font-medium">

                            Teléfono

                        </label>

                        <input
                            id="editar-telefono"
                            name="telefono"

                            type="tel"

                            class="
                w-full
                h-12
                px-4

                rounded-xl

                bg-surface-container-low

                border
                border-outline-variant/30

                focus:border-primary
                focus:ring-2
                focus:ring-primary/20

                outline-none
                transition-all">

                    </div>


                    <div class="space-y-2">

                        <label class="text-sm text-on-surface-variant font-medium">

                            Email

                        </label>

                        <input
                            id="editar-email"
                            name="email"

                            type="email"

                            class="
                w-full
                h-12
                px-4

                rounded-xl

                bg-surface-container-low

                border
                border-outline-variant/30

                focus:border-primary
                focus:ring-2
                focus:ring-primary/20

                outline-none
                transition-all">

                    </div>

                </div>


                <!-- DIRECCIÓN -->
                <div class="space-y-2">

                    <label class="text-sm text-on-surface-variant font-medium">

                        Dirección

                    </label>

                    <textarea
                        id="editar-direccion"
                        name="direccion"

                        rows="3"

                        class="
            w-full

            min-h-[110px]

            px-4
            py-3

            rounded-xl

            resize-none

            bg-surface-container-low

            border
            border-outline-variant/30

            focus:border-primary
            focus:ring-2
            focus:ring-primary/20

            outline-none
            transition-all">
        </textarea>

                </div>


                <!-- NOTAS -->
                <div class="space-y-2">

                    <label class="text-sm text-on-surface-variant font-medium">

                        Notas

                    </label>

                    <textarea
                        id="editar-notas"
                        name="notas"

                        rows="3"

                        class="
            w-full

            px-4
            py-3

            rounded-xl

            resize-none

            bg-surface-container-low

            border
            border-outline-variant/30

            focus:border-primary
            focus:ring-2
            focus:ring-primary/20

            outline-none
            transition-all">
        </textarea>

                </div>

            </form>

        </div>

        <!-- BOTONES -->
        <div
            class="p-6 border-t flex flex-col gap-3">

            <button
                id="actualizar-proveedor"

                form="form-editar-proveedor"

                class="w-full py-4 rounded-xl
            bg-primary text-white">

                Actualizar Proveedor

            </button>


            <button
                class="cerrar-modal w-full py-4 rounded-xl">

                Cancelar

            </button>

        </div>

    </main>

</div>





<script src="../../assets/js/proveedores.js"></script>

<?php include 'includes/footer.php'; ?>