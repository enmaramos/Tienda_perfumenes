<?php
include 'includes/auth.php';

include 'includes/head.php';
include 'includes/menu.php';
?>


<?php

include("../../config/conexion.php");

/* ==========================
   USUARIOS
========================== */
$sql = "
    SELECT
        u.id,
        u.nombre,
        u.email,
        u.foto_url,
        u.activo,
        u.rol_id,
        r.nombre AS rol_nombre
    FROM usuarios u
    LEFT JOIN roles r
        ON u.rol_id = r.id
    ORDER BY u.id DESC
";

$resultado = $conn->query($sql);

if (!$resultado) {
    die("Error SQL Usuarios: " . $conn->error);
}

$usuarios = $resultado->fetch_all(MYSQLI_ASSOC);


/* ==========================
   ROLES
========================== */
$sqlRoles = "
    SELECT
        id,
        nombre
    FROM roles
    ORDER BY nombre ASC
";

$resultadoRoles = $conn->query($sqlRoles);

if (!$resultadoRoles) {
    die("Error SQL Roles: " . $conn->error);
}

$roles = $resultadoRoles->fetch_all(MYSQLI_ASSOC);

?>





<!-- Main Content -->
<main class="px-5 md:px-10 pt-24 pb-20 md:pb-10 w-full min-h-screen">


    <!-- Header Section -->
    <section class="mb-stack-lg">
        <div class="flex lg:flex-row flex-col justify-between lg:items-end gap-8">
            <div class="space-y-2">
                <h2 class="font-display-lg text-display-lg text-primary">Usuarios</h2>
            </div>
            <button id="abrir-modal-usuario"
                class="flex justify-center items-center gap-2 bg-primary hover:opacity-90 shadow-lg px-6 py-3 rounded-xl font-button text-button text-on-primary active:scale-95 transition-all">

                <span class="material-symbols-outlined">
                    add
                </span>

                Agregar Nuevo Usuario

            </button>
        </div>
        <!-- Search & Filters -->
        <div class="flex lg:flex-row flex-col gap-4 mt-8">
            <div class="relative flex-grow">
                <span
                    class="top-1/2 left-4 absolute text-outline -translate-y-1/2 material-symbols-outlined">search</span>
                <input
                    id="buscar-usuario"
                    class="bg-surface-container-lowest py-3 pr-4 pl-12 border focus:border-primary rounded-xl border-outline-variant/50 focus:ring-2 focus:ring-primary-container w-full font-body-md transition-all"
                    placeholder="Buscar por nombre ..." type="text" />
            </div>
            <div class="relative">

                <button
                    id="btn-filtros-usuario"
                    class="flex items-center gap-2 bg-secondary-container px-4 py-3 rounded-xl font-button text-button text-on-secondary-container">

                    <span class="material-symbols-outlined">
                        filter_list
                    </span>

                    Filtros

                </button>

                <!-- MENÚ -->
                <div
                    id="menu-filtros-usuarios"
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

        $usuarios = array_filter(
            $usuarios,
            fn($usuario) => $usuario["activo"] == 1
        );
    } elseif ($filtroEstado === "inactivos") {

        $usuarios = array_filter(
            $usuarios,
            fn($usuario) => $usuario["activo"] == 0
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
        count($usuarios);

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

    $usuariosPagina =
        array_slice(
            $usuarios,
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
            id="contenedor-usuario"
            class="gap-16 md:gap-10 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3">

            <?php if (!empty($usuariosPagina)): ?>

                <?php foreach ($usuariosPagina as $usuario): ?>

                    <div
                        data-estado="<?= $usuario['activo'] ?>"
                        data-nombre="<?= strtolower(htmlspecialchars($usuario['nombre'])) ?>"
                        class="relative bg-surface-container-lowest shadow-[0_25px_55px_rgba(244,194,194,.15)] mt-16 px-5 pt-20 pb-8 border-[3px] border-primary/15 hover:border-primary/30 rounded-[32px] transition-all hover:-translate-y-2 card-proveedor">

                        <!-- FOTO -->
                        <div
                            class="-top-16 left-1/2 absolute -translate-x-1/2">

                            <div
                                class="bg-white border-[8px] border-primary/15 rounded-full w-32 h-32 overflow-hidden">

                                <?php if (!empty($usuario["foto_url"])): ?>

                                    <img
                                        src="/Tienda_perfumenes/<?= $usuario["foto_url"] ?>"
                                        class="w-full h-full object-cover">

                                <?php else: ?>

                                    <div
                                        class="flex justify-center items-center w-full h-full">

                                        <span
                                            class="text-[50px] text-primary material-symbols-outlined">

                                            person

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

                        <?= $usuario["activo"]
                            ? "bg-green-100 text-green-700"
                            : "bg-orange-100 text-orange-700"
                        ?>">

                                <?= $usuario["activo"]
                                    ? "Activo"
                                    : "Inactivo" ?>

                            </span>

                        </div>



                        <!-- TITULO -->
                        <div class="text-center">

                            <h3
                                class="font-semibold text-primary text-xl md:text-2xl">

                                <?= htmlspecialchars($usuario["nombre"]) ?>

                            </h3>

                            <p
                                class="mt-2 text-secondary">

                                <?= htmlspecialchars($usuario["rol_nombre"] ?? "Sin rol") ?>

                            </p>

                        </div>



                        <!-- INFO -->
                        <div class="space-y-4 mt-8">



                            <?php if ($usuario["email"]): ?>

                                <div
                                    class="flex gap-3 bg-primary/5 p-3 rounded-xl min-w-0">

                                    <span
                                        class="text-primary material-symbols-outlined shrink-0">

                                        mail

                                    </span>

                                    <span
                                        class="min-w-0 text-sm break-all">

                                        <?= htmlspecialchars($usuario["email"]) ?>

                                    </span>

                                </div>

                            <?php endif; ?>

                        </div>



                        <!-- BOTONES -->
                        <div
                            class="flex justify-center gap-4 mt-8">

                            <button
                                data-id="<?= $usuario['id'] ?>"
                                data-nombre="<?= htmlspecialchars($usuario['nombre']) ?>"
                                data-email="<?= htmlspecialchars($usuario['email']) ?>"
                                data-rol="<?= $usuario['rol_id'] ?>"
                                data-foto="<?= htmlspecialchars($usuario['foto_url']) ?>"

                                class="bg-secondary-container/20 rounded-full w-12 h-12 hover:scale-110 transition editar-usuario">

                                <span class="material-symbols-outlined">

                                    edit

                                </span>

                            </button>



                            <button
                                data-id="<?= $usuario["id"] ?>"
                                data-estado="<?= $usuario["activo"] ?>"
                                class="eliminar-usuario
                            w-12 h-12 rounded-full
                            <?= $usuario["activo"]
                                ? "bg-error-container/20 text-error"
                                : "bg-green-100 text-green-700" ?>">

                                <span class="material-symbols-outlined">

                                    <?= $usuario["activo"]
                                        ? "delete"
                                        : "restart_alt" ?>

                                </span>

                            </button>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="col-span-full py-24 text-center">

                    No hay usuarios registrados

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




<!-- MODAL AGREGAR USUARIO -->
<div id="modal-usuario"
    class="hidden z-[999] fixed inset-0 justify-center items-center">

    <!-- Fondo -->
    <div id="cerrar-modal-fondo-usuario"
        class="absolute inset-0 bg-on-background/40 backdrop-blur-sm">
    </div>

    <main
        class="z-20 relative flex flex-col bg-surface-bright shadow-[0_30px_60px_rgba(123,84,85,0.12)] rounded-[28px] w-[92%] max-w-[580px] max-h-[90vh] overflow-hidden animate-slide-up">

        <!-- HEADER -->
        <div class="relative w-full h-48 shrink-0">

            <img
                class="w-full h-full object-cover"
                src="https://images.unsplash.com/photo-1517841905240-472988babdf9?q=80&w=1200&auto=format&fit=crop">

            <div class="absolute inset-0 bg-gradient-to-b from-transparent to-surface-bright"></div>

            <!-- FOTO -->
            <div class="bottom-0 left-1/2 absolute -translate-x-1/2 translate-y-1/2">

                <div id="abrir-selector-foto-usuario"
                    class="group relative cursor-pointer">

                    <input
                        id="foto-usuario"
                        name="foto"
                        type="file"
                        accept="image/*"
                        class="hidden">

                    <div
                        class="flex justify-center items-center bg-surface-container-high shadow-lg border-4 border-surface-bright rounded-full w-24 h-24 overflow-hidden group-hover:scale-105 transition">

                        <img
                            id="preview-foto-usuario"
                            class="hidden w-full h-full object-cover">

                        <span
                            id="icono-foto-usuario"
                            class="text-outline text-3xl material-symbols-outlined">

                            person_add

                        </span>

                    </div>

                    <button
                        type="button"
                        class="right-0 bottom-0 absolute flex justify-center items-center bg-primary shadow-md rounded-full w-8 h-8 text-on-primary">

                        <span class="text-[18px] material-symbols-outlined">
                            edit
                        </span>

                    </button>

                </div>

            </div>

            <!-- CERRAR -->
            <button
                id="cerrar-modal-usuario"
                class="top-4 right-4 absolute flex justify-center items-center bg-surface-bright/80 hover:bg-surface-bright backdrop-blur-md rounded-full w-10 h-10 text-on-surface-variant active:scale-90 transition-all">

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>

        <!-- CONTENIDO -->
        <div class="flex-1 px-margin-mobile pt-16 pb-margin-mobile overflow-y-auto">

            <form id="form-usuario" class="space-y-5">

                <input
                    type="hidden"
                    name="accion"
                    value="guardar">

                <!-- NOMBRE -->
                <div class="space-y-2">

                    <label class="font-medium text-on-surface-variant text-sm">
                        Nombre completo
                    </label>

                    <input
                        id="nombre-usuario"
                        name="nombre"
                        type="text"
                        placeholder="Ej. Enmanuel Ramos"
                        class="bg-surface-container-low px-4 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all">

                </div>

                <!-- EMAIL -->
                <div class="space-y-2">

                    <label class="font-medium text-on-surface-variant text-sm">
                        Correo electrónico
                    </label>

                    <input
                        id="email-usuario"
                        name="email"
                        type="email"
                        placeholder="usuario@email.com"
                        class="bg-surface-container-low px-4 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all">

                </div>

                <!-- CONTRASEÑAS -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <!-- CONTRASEÑA -->
                    <div class="space-y-2">

                        <label class="font-medium text-on-surface-variant text-sm">
                            Contraseña
                        </label>

                        <div class="relative">

                            <input
                                id="password-usuario"
                                name="password"
                                type="password"
                                placeholder="********"
                                class="bg-surface-container-low px-4 pr-12 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all">

                            <button
                                type="button"
                                id="toggle-password"
                                class="top-1/2 right-3 absolute text-outline hover:text-primary -translate-y-1/2">

                                <span
                                    id="icon-password"
                                    class="material-symbols-outlined">

                                    visibility

                                </span>

                            </button>

                        </div>

                    </div>

                    <!-- CONFIRMAR CONTRASEÑA -->
                    <div class="space-y-2">

                        <label class="font-medium text-on-surface-variant text-sm">
                            Confirmar contraseña
                        </label>

                        <div class="relative">

                            <input
                                id="confirmar-password-usuario"
                                type="password"
                                placeholder="********"
                                class="bg-surface-container-low px-4 pr-12 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all">

                            <button
                                type="button"
                                id="toggle-confirmar-password"
                                class="top-1/2 right-3 absolute text-outline hover:text-primary -translate-y-1/2">

                                <span
                                    id="icon-confirmar-password"
                                    class="material-symbols-outlined">

                                    visibility

                                </span>

                            </button>

                        </div>

                    </div>

                </div>

                <!-- ROL -->
                <div class="space-y-2">

                    <label class="font-medium text-on-surface-variant text-sm">
                        Rol del usuario
                    </label>

                    <select name="rol_id" id="rol-usuario">

                        <option value="">
                            Seleccione un rol
                        </option>

                        <?php foreach ($roles as $rol): ?>

                            <option value="<?= $rol['id'] ?>">
                                <?= htmlspecialchars($rol['nombre']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

            </form>

        </div>

        <!-- BOTONES -->
        <div
            class="flex flex-col gap-3 bg-surface-bright/90 backdrop-blur-xl px-margin-mobile py-stack-md border-t border-outline-variant/20 shrink-0">

            <button
                id="guardar-usuario"
                type="button"
                class="bg-primary py-4 rounded-xl w-full text-on-primary">

                Guardar Usuario

            </button>

            <button
                id="cancelar-modal-usuario"
                type="button"
                class="bg-surface-container-high hover:bg-surface-variant py-4 rounded-xl w-full font-button text-button text-on-surface-variant active:scale-[0.98] transition-all">

                Cancelar

            </button>

        </div>

    </main>

</div>



<!-- MODAL EDITAR USUARIO -->
<div id="modal-editar-usuario"
    class="hidden z-[999] fixed inset-0 justify-center items-center">

    <!-- Fondo -->
    <div id="cerrar-modal-fondo-editar-usuario"
        class="absolute inset-0 bg-on-background/40 backdrop-blur-sm">
    </div>

    <main
        class="z-20 relative flex flex-col bg-surface-bright shadow-[0_30px_60px_rgba(123,84,85,0.12)] rounded-[28px] w-[92%] max-w-[580px] max-h-[90vh] overflow-hidden animate-slide-up">

        <!-- HEADER -->
        <div class="relative w-full h-48 shrink-0">

            <img
                class="w-full h-full object-cover"
                src="https://images.unsplash.com/photo-1517841905240-472988babdf9?q=80&w=1200&auto=format&fit=crop">

            <div class="absolute inset-0 bg-gradient-to-b from-transparent to-surface-bright"></div>

            <!-- FOTO -->
            <div class="bottom-0 left-1/2 absolute -translate-x-1/2 translate-y-1/2">

                <div id="abrir-selector-foto-editar-usuario"
                    class="group relative cursor-pointer">

                    <input
                        id="foto-editar-usuario"
                        name="foto"
                        type="file"
                        accept="image/*"
                        class="hidden">

                    <div
                        class="flex justify-center items-center bg-surface-container-high shadow-lg border-4 border-surface-bright rounded-full w-24 h-24 overflow-hidden group-hover:scale-105 transition">

                        <img
                            id="preview-foto-editar-usuario"
                            class="hidden w-full h-full object-cover">

                        <span
                            id="icono-foto-editar-usuario"
                            class="text-outline text-3xl material-symbols-outlined">

                            person

                        </span>

                    </div>

                    <button
                        type="button"
                        class="right-0 bottom-0 absolute flex justify-center items-center bg-primary shadow-md rounded-full w-8 h-8 text-on-primary">

                        <span class="text-[18px] material-symbols-outlined">
                            edit
                        </span>

                    </button>

                </div>

            </div>

            <!-- CERRAR -->
            <button
                id="cerrar-modal-editar-usuario"
                class="top-4 right-4 absolute flex justify-center items-center bg-surface-bright/80 hover:bg-surface-bright backdrop-blur-md rounded-full w-10 h-10 text-on-surface-variant active:scale-90 transition-all">

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>

        <!-- CONTENIDO -->
        <div class="flex-1 px-margin-mobile pt-16 pb-margin-mobile overflow-y-auto">

            <form id="form-editar-usuario" class="space-y-5">

                <!-- ID USUARIO -->
                <input
                    type="hidden"
                    id="editar-id-usuario"
                    name="id">

                <input
                    type="hidden"
                    name="accion"
                    value="editar">

                <!-- NOMBRE -->
                <div class="space-y-2">

                    <label class="font-medium text-on-surface-variant text-sm">
                        Nombre completo
                    </label>

                    <input
                        id="editar-nombre-usuario"
                        name="nombre"
                        type="text"
                        placeholder="Ej. Enmanuel Ramos"
                        class="bg-surface-container-low px-4 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all">

                </div>

                <!-- EMAIL -->
                <div class="space-y-2">

                    <label class="font-medium text-on-surface-variant text-sm">
                        Correo electrónico
                    </label>

                    <input
                        id="editar-email-usuario"
                        name="email"
                        type="email"
                        placeholder="usuario@email.com"
                        class="bg-surface-container-low px-4 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all">

                </div>

                <!-- CONTRASEÑAS -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <!-- NUEVA CONTRASEÑA -->
                    <div class="space-y-2">

                        <label class="font-medium text-on-surface-variant text-sm">
                            Nueva contraseña (opcional)
                        </label>

                        <div class="relative">

                            <input
                                id="editar-password-usuario"
                                name="password"
                                type="password"
                                placeholder="Dejar vacío para conservar la actual"
                                class="bg-surface-container-low px-4 pr-12 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all">

                            <button
                                type="button"
                                id="toggle-editar-password"
                                class="top-1/2 right-3 absolute text-outline hover:text-primary -translate-y-1/2">

                                <span
                                    id="icon-editar-password"
                                    class="material-symbols-outlined">

                                    visibility

                                </span>

                            </button>

                        </div>

                    </div>

                    <!-- CONFIRMAR -->
                    <div class="space-y-2">

                        <label class="font-medium text-on-surface-variant text-sm">
                            Confirmar contraseña
                        </label>

                        <div class="relative">

                            <input
                                id="editar-confirmar-password-usuario"
                                type="password"
                                placeholder="Solo si desea cambiarla"
                                class="bg-surface-container-low px-4 pr-12 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all">

                            <button
                                type="button"
                                id="toggle-editar-confirmar-password"
                                class="top-1/2 right-3 absolute text-outline hover:text-primary -translate-y-1/2">

                                <span
                                    id="icon-editar-confirmar-password"
                                    class="material-symbols-outlined">

                                    visibility

                                </span>

                            </button>

                        </div>

                    </div>

                </div>

                <!-- ROL -->
                <div class="space-y-2">

                    <label class="font-medium text-on-surface-variant text-sm">
                        Rol del usuario
                    </label>

                    <select
                        name="rol_id"
                        id="editar-rol-usuario"
                        class="bg-surface-container-low px-4 border focus:border-primary rounded-xl border-outline-variant/30 outline-none focus:ring-2 focus:ring-primary/20 w-full h-12 transition-all">

                        <option value="">
                            Seleccione un rol
                        </option>

                        <?php foreach ($roles as $rol): ?>

                            <option value="<?= $rol['id'] ?>">
                                <?= htmlspecialchars($rol['nombre']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            </form>

        </div>

        <!-- BOTONES -->
        <div
            class="flex flex-col gap-3 bg-surface-bright/90 backdrop-blur-xl px-margin-mobile py-stack-md border-t border-outline-variant/20 shrink-0">

            <button
                id="actualizar-usuario"
                type="button"
                class="bg-primary py-4 rounded-xl w-full text-on-primary">

                Actualizar Usuario

            </button>

            <button
                id="cancelar-modal-editar-usuario"
                type="button"
                class="bg-surface-container-high hover:bg-surface-variant py-4 rounded-xl w-full font-button text-button text-on-surface-variant active:scale-[0.98] transition-all">

                Cancelar

            </button>

        </div>

    </main>

</div>



<script src="../../assets/js/usuarios.js"></script>


<?php include 'includes/footer.php'; ?>