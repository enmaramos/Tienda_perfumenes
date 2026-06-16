<?php
include 'includes/auth.php';

include 'includes/head.php';
include 'includes/menu.php';
?>

<?php

include("../../config/conexion.php");

/* ==========================================
   PAGINACIÓN
========================================== */

$porPagina =
    isset($_GET['mostrar'])
    ? $_GET['mostrar']
    : 10;

$pagina =
    isset($_GET['pagina'])
    ? (int)$_GET['pagina']
    : 1;

if ($pagina < 1) {
    $pagina = 1;
}

/* ==========================================
   TOTAL DE REGISTROS
========================================== */

$totalConsulta =
    $conn->query(
        "SELECT COUNT(*) AS total
         FROM auditoria_cambios"
    );

$totalRegistros =
    $totalConsulta->fetch_assoc()['total'];

/* ==========================================
   LIMIT
========================================== */

$limitSQL = "";

if ($porPagina !== "todos") {

    $inicio =
        ($pagina - 1)
        * (int)$porPagina;

    $limitSQL =
        " LIMIT $inicio, " .
        (int)$porPagina;
}

/* ==========================================
   CONSULTA PRINCIPAL
========================================== */

$sql = "
SELECT
    ac.tabla_afectada,

    CASE
        WHEN ac.tabla_afectada = 'productos'
            THEN p.nombre

        WHEN ac.tabla_afectada = 'proveedores'
            THEN pr.nombre

        WHEN ac.tabla_afectada = 'categorias'
            THEN c.nombre

        WHEN ac.tabla_afectada = 'usuarios'
            THEN us.nombre

        ELSE CONCAT('ID: ', ac.registro_id)
    END AS elemento,

    ac.campo_modificado,
    ac.valor_anterior,
    ac.valor_nuevo,
    ac.fecha,

    u.nombre AS usuario

FROM auditoria_cambios ac

LEFT JOIN productos p
    ON ac.tabla_afectada = 'productos'
    AND ac.registro_id = p.id

LEFT JOIN proveedores pr
    ON ac.tabla_afectada = 'proveedores'
    AND ac.registro_id = pr.id

LEFT JOIN categorias c
    ON ac.tabla_afectada = 'categorias'
    AND ac.registro_id = c.id

LEFT JOIN usuarios us
    ON ac.tabla_afectada = 'usuarios'
    AND ac.registro_id = us.id

LEFT JOIN usuarios u
    ON ac.usuario_id = u.id

ORDER BY ac.fecha DESC

$limitSQL
";

$resultado =
    $conn->query($sql);

if (!$resultado) {

    die("Error SQL: "
        . $conn->error);
}

/* ==========================================
   TOTAL DE PÁGINAS
========================================== */

$totalPaginas =
    ($porPagina === "todos")
    ? 1
    : ceil(
        $totalRegistros /
            (int)$porPagina
    );

?>

<!-- Main Content -->
<main class="pt-24 px-6 pb-12 min-h-screen">

    <div class="max-w-7xl mx-auto">

        <!-- Header -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-10 gap-6">

            <div>

                <h1 class="text-3xl font-bold text-primary mb-2">

                    Auditoría del Sistema

                </h1>

                <p class="font-body-md text-on-surface-variant">

                    Historial de cambios realizados por los usuarios del sistema.

                </p>

            </div>

        </div>





        <!-- Tabla -->
        <div class="rounded-2xl glass-card border border-stone-200/50 overflow-hidden shadow-xl shadow-rose-100/10">

            <!-- Header Tabla -->
            <div class="p-6 border-b border-stone-100 flex flex-col md:flex-row justify-between items-center gap-4 bg-white/40">

                <h3 class="font-title-sm text-title-sm text-primary">

                    Registros de Auditoría

                </h3>

                <div class="relative w-full md:w-72">

                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400 text-sm">

                        search

                    </span>

                    <input
                        id="buscador-auditoria"
                        type="text"
                        placeholder="Buscar tabla, campo o usuario..."
                        class="pl-10 pr-4 py-2 rounded-full border-stone-200 bg-white/50 text-sm focus:ring-rose-300 focus:border-rose-300 w-full border shadow-inner">

                </div>

            </div>

            <!-- CONTROLES PAGINACIÓN -->
            <div
                class="px-6 py-4 border-b border-stone-100 flex justify-between items-center">

                <?php

                $inicioMostrado =
                    ($porPagina === "todos")
                    ? 1
                    : (($pagina - 1) * (int)$porPagina) + 1;

                $finMostrado =
                    ($porPagina === "todos")
                    ? $totalRegistros
                    : min(
                        $pagina * (int)$porPagina,
                        $totalRegistros
                    );

                ?>

                <span
                    class="text-sm text-on-surface-variant">

                    Mostrando
                    <?= $inicioMostrado ?>
                    -
                    <?= $finMostrado ?>
                    de
                    <?= $totalRegistros ?>
                    registros

                </span>

                <form method="GET">

                    <div class="flex items-center gap-3">

                        <span class="text-sm">

                            Mostrar

                        </span>

                        <select
                            name="mostrar"
                            onchange="this.form.submit()"
                            class="px-3 py-2 rounded-lg border border-stone-200">

                            <option
                                value="5"
                                <?= $porPagina == 5 ? 'selected' : '' ?>>

                                5

                            </option>

                            <option
                                value="10"
                                <?= $porPagina == 10 ? 'selected' : '' ?>>

                                10

                            </option>

                            <option
                                value="50"
                                <?= $porPagina == 50 ? 'selected' : '' ?>>

                                50

                            </option>

                            <option
                                value="100"
                                <?= $porPagina == 100 ? 'selected' : '' ?>>

                                100

                            </option>

                            <option
                                value="todos"
                                <?= $porPagina == 'todos' ? 'selected' : '' ?>>

                                Todos

                            </option>

                        </select>

                    </div>

                </form>

            </div>


            <!-- Tabla -->
            <div class="overflow-x-auto">

                <table class="w-full border-collapse">

                    <thead class="bg-stone-50/50">

                        <tr>

                            <th class="text-left py-4 px-6 font-label-caps text-on-surface-variant">

                                Modulo Afectado

                            </th>

                            <th class="text-left py-4 px-6 font-label-caps text-on-surface-variant">

                                Elemento Modificado

                            </th>

                            <th class="text-left py-4 px-6 font-label-caps text-on-surface-variant">

                                Campo

                            </th>

                            <th class="text-left py-4 px-6 font-label-caps text-on-surface-variant">

                                Valor Anterior

                            </th>

                            <th class="text-left py-4 px-6 font-label-caps text-on-surface-variant">

                                Valor Nuevo

                            </th>

                            <th class="text-left py-4 px-6 font-label-caps text-on-surface-variant">

                                Usuario

                            </th>

                            <th class="text-left py-4 px-6 font-label-caps text-on-surface-variant">

                                Fecha/Hora

                            </th>

                        </tr>

                    </thead>

                    <tbody
                        id="tabla-auditoria"
                        class="divide-y divide-stone-100">

                        <?php if ($resultado->num_rows > 0): ?>

                            <?php while ($cambio = $resultado->fetch_assoc()) : ?>

                                <tr class="hover:bg-rose-50/20 transition-colors">

                                    <!-- MODULO AFECTADO -->
                                    <td class="py-4 px-6">

                                        <span
                                            class="px-3 py-1 rounded-full bg-secondary-container/40 text-secondary text-xs">

                                            <?=
                                            match ($cambio['tabla_afectada']) {
                                                'productos' => 'Productos',
                                                'proveedores' => 'Proveedores',
                                                'categorias' => 'Categorías',
                                                'usuarios' => 'Usuarios',
                                                default => ucfirst($cambio['tabla_afectada'])
                                            }
                                            ?>

                                        </span>

                                    </td>

                                    <!-- REGISTRO -->
                                    <td class="py-4 px-6">

                                        <span class="font-medium text-primary">

                                            <?= htmlspecialchars($cambio['elemento']) ?>

                                        </span>

                                    </td>

                                    <!-- CAMPO -->
                                    <td class="py-4 px-6">

                                        <?= htmlspecialchars($cambio['campo_modificado']) ?>

                                    </td>

                                    <!-- VALOR ANTERIOR -->
                                    <td class="py-4 px-6">

                                        <div class="max-w-[250px] break-words text-red-600">

                                            <?= htmlspecialchars($cambio['valor_anterior'] ?? '-') ?>

                                        </div>

                                    </td>

                                    <!-- VALOR NUEVO -->
                                    <td class="py-4 px-6">

                                        <div class="max-w-[250px] break-words text-green-600">

                                            <?= htmlspecialchars($cambio['valor_nuevo'] ?? '-') ?>

                                        </div>

                                    </td>

                                    <!-- USUARIO -->
                                    <td class="py-4 px-6">

                                        <?= htmlspecialchars($cambio['usuario'] ?? 'Sistema') ?>

                                    </td>

                                    <!-- FECHA -->
                                    <td class="py-4 px-6 whitespace-nowrap">

                                        <?= date(
                                            "d/m/Y H:i",
                                            strtotime($cambio['fecha'])
                                        ) ?>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="7"
                                    class="py-12 text-center text-on-surface-variant">

                                    No existen registros de auditoría.

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- PAGINACIÓN ABAJO -->
            <?php if ($porPagina !== "todos" && $totalPaginas > 1): ?>

                <div
                    class="p-4 border-t border-stone-100 flex justify-center items-center bg-stone-50/30">

                    <div class="flex flex-wrap gap-2">

                        <!-- BOTÓN ANTERIOR -->
                        <?php if ($pagina > 1): ?>

                            <a
                                href="?pagina=<?= $pagina - 1 ?>&mostrar=<?= $porPagina ?>"
                                class="px-4 py-2 border border-stone-200 rounded-lg hover:bg-stone-100">

                                ←

                            </a>

                        <?php endif; ?>

                        <!-- NÚMEROS -->
                        <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>

                            <a
                                href="?pagina=<?= $i ?>&mostrar=<?= $porPagina ?>"
                                class="
                        px-4 py-2 rounded-lg transition

                        <?= $i == $pagina
                                ? 'bg-primary text-white'
                                : 'border border-stone-200 hover:bg-stone-100'
                        ?>
                    ">

                                <?= $i ?>

                            </a>

                        <?php endfor; ?>

                        <!-- BOTÓN SIGUIENTE -->
                        <?php if ($pagina < $totalPaginas): ?>

                            <a
                                href="?pagina=<?= $pagina + 1 ?>&mostrar=<?= $porPagina ?>"
                                class="px-4 py-2 border border-stone-200 rounded-lg hover:bg-stone-100">

                                →

                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </div>

</main>






<?php include 'includes/footer.php'; ?>