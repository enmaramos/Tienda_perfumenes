<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';
include '../../config/conexion.php';

/* ==========================================================================
   1. PARÁMETROS DE FILTRADO Y PAGINACIÓN
   ========================================================================== */
$buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$filtroEstado = isset($_GET['estado']) ? trim($_GET['estado']) : 'todos';

$porPagina = isset($_GET['mostrar']) ? $_GET['mostrar'] : 10;
if ($porPagina !== 'todos' && !in_array((int)$porPagina, [5, 10, 50, 100])) {
    $porPagina = 10;
}

$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina < 1) {
    $pagina = 1;
}

/* ==========================================================================
   2. CONSTRUCCIÓN DE CONSULTA CON FILTROS DINÁMICOS
   ========================================================================== */
$whereClauses = ["1=1"];
$params = [];
$types = "";

if ($buscar !== '') {
    $whereClauses[] = "(m.nombre LIKE ? OR m.descripcion LIKE ?)";
    $like = "%{$buscar}%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}

if ($filtroEstado !== 'todos') {
    if ($filtroEstado === 'activos' || $filtroEstado === '1') {
        $whereClauses[] = "m.activo = 1";
    } elseif ($filtroEstado === 'inactivos' || $filtroEstado === '0') {
        $whereClauses[] = "m.activo = 0";
    }
}

$sqlWhere = " WHERE " . implode(" AND ", $whereClauses);

/* ==========================================================================
   3. TOTAL DE REGISTROS PARA PAGINACIÓN
   ========================================================================== */
$sqlTotal = "SELECT COUNT(*) AS total FROM marcas m" . $sqlWhere;
$stmtTotal = $conn->prepare($sqlTotal);
if (!empty($params)) {
    $stmtTotal->bind_param($types, ...$params);
}
$stmtTotal->execute();
$totalRegistros = $stmtTotal->get_result()->fetch_assoc()['total'];
$stmtTotal->close();

$totalPaginas = ($porPagina === "todos") ? 1 : (int)ceil($totalRegistros / (int)$porPagina);
if ($totalPaginas < 1) $totalPaginas = 1;
if ($pagina > $totalPaginas) $pagina = $totalPaginas;

/* ==========================================================================
   4. LIMIT SQL Y CONSULTA PRINCIPAL
   ========================================================================== */
$limitSQL = "";
if ($porPagina !== "todos") {
    $inicio = ($pagina - 1) * (int)$porPagina;
    $limitSQL = " LIMIT " . (int)$inicio . ", " . (int)$porPagina;
}

$sqlMarcas = "
    SELECT 
        m.id,
        m.nombre,
        m.descripcion,
        m.activo,
        (SELECT COUNT(*) FROM productos p WHERE p.marca_id = m.id) AS total_productos
    FROM marcas m
    $sqlWhere
    ORDER BY m.nombre ASC
    $limitSQL
";

$stmtMarcas = $conn->prepare($sqlMarcas);
if (!empty($params)) {
    $stmtMarcas->bind_param($types, ...$params);
}
$stmtMarcas->execute();
$resMarcas = $stmtMarcas->get_result();
?>

<!-- Main Content -->
<main class="pt-24 pb-32 px-8 w-full">
    <div class="w-full space-y-6">

        <!-- ======================= CONTROLES DE BÚSQUEDA, FILTROS Y ACCIONES ======================= -->
        <div class="flex flex-col lg:flex-row items-center justify-between gap-4 frosted-card p-5 rounded-2xl shadow-sm bg-white/60 backdrop-blur-md border border-rose-200/85">

            <!-- Lado Izquierdo: Buscador, Filtro por Estado y Paginador -->
            <form method="GET" id="form-filtros-marcas" class="flex flex-col sm:flex-row items-center gap-3 w-full lg:w-auto flex-wrap">

                <!-- Buscador de marcas -->
                <div class="relative w-full sm:w-80">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">search</span>
                    <input 
                        type="text" 
                        id="buscar-marca" 
                        name="buscar" 
                        value="<?= htmlspecialchars($buscar) ?>" 
                        placeholder="Buscar marca (Dior, Lattafa...)" 
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"
                    >
                </div>

                <!-- Filtro por Estado -->
                <select 
                    id="filtro-estado-marca" 
                    name="estado" 
                    onchange="this.form.submit()" 
                    class="w-full sm:w-auto bg-white border border-rose-200 text-sm rounded-xl px-4 pr-10 py-2.5 text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 font-medium cursor-pointer"
                >
                    <option value="todos" <?= ($filtroEstado === 'todos') ? 'selected' : '' ?>>Todos los estados</option>
                    <option value="activos" <?= ($filtroEstado === 'activos' || $filtroEstado === '1') ? 'selected' : '' ?>>Activas</option>
                    <option value="inactivos" <?= ($filtroEstado === 'inactivos' || $filtroEstado === '0') ? 'selected' : '' ?>>Inactivas</option>
                </select>

                <!-- Selector de filas por página -->
                <div class="flex items-center gap-2 bg-white/80 border border-rose-200 px-3.5 py-2 rounded-xl text-xs font-bold text-zinc-700">
                    <span>Mostrar:</span>
                    <select 
                        name="mostrar" 
                        onchange="this.form.submit()" 
                        class="bg-rose-50/50 border border-rose-200 rounded-lg px-2 py-1 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer font-bold"
                    >
                        <option value="5" <?= ($porPagina == 5) ? 'selected' : '' ?>>5</option>
                        <option value="10" <?= ($porPagina == 10) ? 'selected' : '' ?>>10</option>
                        <option value="50" <?= ($porPagina == 50) ? 'selected' : '' ?>>50</option>
                        <option value="100" <?= ($porPagina == 100) ? 'selected' : '' ?>>100</option>
                        <option value="todos" <?= ($porPagina === 'todos') ? 'selected' : '' ?>>Todos</option>
                    </select>
                    <span>x página</span>
                </div>

                <input type="hidden" name="pagina" value="1">
            </form>

            <!-- Lado Derecho: Botón Registrar Marca -->
            <div class="flex items-center gap-3 w-full lg:w-auto justify-end">
                <button 
                    type="button" 
                    id="abrir-modal-marca" 
                    class="w-full sm:w-auto px-5 py-3 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-sm flex items-center justify-center gap-2 shadow-md shadow-rose-400/30 transition-all cursor-pointer active:scale-95"
                >
                    <i class="ph-bold ph-plus text-base"></i>
                    <span>Registrar Marca</span>
                </button>
            </div>
        </div>

        <!-- ======================= TABLA DE MARCAS ESTILO MAISON ROSE ======================= -->
        <div class="frosted-card rounded-2xl overflow-hidden shadow-sm bg-white/70 backdrop-blur-md border border-rose-200/80">
            <div class="overflow-x-auto">
                <table id="tabla-marcas" class="w-full text-left text-sm">
                    <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-xs border-b border-rose-200">
                        <tr>
                            <th class="py-3.5 px-6"># ID</th>
                            <th class="py-3.5 px-6">Marca de Perfumes</th>
                            <th class="py-3.5 px-6">Descripción / Casa Perfumista</th>
                            <th class="py-3.5 px-6 text-center">Perfumes Asociados</th>
                            <th class="py-3.5 px-6 text-center">Estado</th>
                            <th class="py-3.5 px-6 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-marcas-cuerpo" class="divide-y divide-rose-100 text-noir">
                        <?php if ($resMarcas && $resMarcas->num_rows > 0): ?>
                            <?php while ($marca = $resMarcas->fetch_assoc()): ?>
                                <tr 
                                    class="hover:bg-rose-50/40 transition-colors"
                                    data-id="<?= $marca['id'] ?>"
                                    data-nombre="<?= htmlspecialchars($marca['nombre']) ?>"
                                    data-descripcion="<?= htmlspecialchars($marca['descripcion'] ?? '') ?>"
                                    data-estado="<?= $marca['activo'] ?>"
                                >
                                    <!-- ID -->
                                    <td class="py-4 px-6 font-mono font-bold text-rose-700">
                                        #<?= $marca['id'] ?>
                                    </td>

                                    <!-- NOMBRE DE MARCA CON ÍCONO ELEGANTE -->
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-800 flex items-center justify-center shrink-0 shadow-2xs">
                                                <i class="ph-bold ph-sparkle text-lg"></i>
                                            </div>
                                            <div>
                                                <span class="font-bold text-noir text-sm block">
                                                    <?= htmlspecialchars($marca['nombre']) ?>
                                                </span>
                                                <span class="text-[10px] text-zinc-400 font-medium block">
                                                    Casa Diseñadora
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- DESCRIPCIÓN -->
                                    <td class="py-4 px-6 text-zinc-600 max-w-md text-xs leading-relaxed">
                                        <?php if (!empty($marca['descripcion'])): ?>
                                            <?= htmlspecialchars($marca['descripcion']) ?>
                                        <?php else: ?>
                                            <span class="text-zinc-400 italic">Sin descripción registrada</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- PERFUMES ASOCIADOS -->
                                    <td class="py-4 px-6 text-center">
                                        <span class="inline-flex items-center px-3 py-1 rounded-xl text-xs font-extrabold bg-rose-50 text-rose-700 border border-rose-200/80">
                                            <?= $marca['total_productos'] ?>
                                        </span>
                                    </td>

                                    <!-- ESTADO -->
                                    <td class="py-4 px-6 text-center">
                                        <?php if ((int)$marca['activo'] === 1): ?>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span> Activo
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span> Inactivo
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- ACCIONES -->
                                    <td class="py-4 px-6 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <!-- Editar -->
                                            <button 
                                                type="button" 
                                                data-id="<?= $marca['id'] ?>" 
                                                data-nombre="<?= htmlspecialchars($marca['nombre']) ?>" 
                                                data-descripcion="<?= htmlspecialchars($marca['descripcion'] ?? '') ?>" 
                                                class="editar-marca p-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 transition-colors cursor-pointer" 
                                                title="Editar marca"
                                            >
                                                <i class="ph-bold ph-pencil-simple text-sm"></i>
                                            </button>

                                            <!-- Cambiar Estado (Baja / Reactivación) -->
                                            <button 
                                                type="button" 
                                                data-id="<?= $marca['id'] ?>" 
                                                data-nombre="<?= htmlspecialchars($marca['nombre']) ?>" 
                                                data-estado="<?= $marca['activo'] ?>" 
                                                class="eliminar-marca p-2 rounded-xl <?= ((int)$marca['activo'] === 1) ? 'bg-red-50 text-red-600 hover:bg-red-100' : 'bg-emerald-50 text-emerald-600 hover:bg-emerald-100' ?> transition-colors cursor-pointer" 
                                                title="<?= ((int)$marca['activo'] === 1) ? 'Dar de baja marca' : 'Reactivar marca' ?>"
                                            >
                                                <i class="ph-bold <?= ((int)$marca['activo'] === 1) ? 'ph-trash' : 'ph-arrow-counter-clockwise' ?> text-sm"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="py-12 text-center text-rose-400">
                                    <i class="ph-duotone ph-sparkle text-4xl block mb-2 opacity-50"></i>
                                    <p class="font-serif italic text-base">No se encontraron marcas de perfumes registradas</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- ======================= PAGINACIÓN DINÁMICA ======================= -->
            <div class="p-4 border-t border-rose-200/70 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs font-medium text-zinc-500">
                <p>
                    Mostrando 
                    <span class="font-bold text-rose-900"><?= ($totalRegistros > 0) ? (($pagina - 1) * (int)$porPagina) + 1 : 0 ?></span> 
                    a 
                    <span class="font-bold text-rose-900"><?= min($pagina * (int)$porPagina, $totalRegistros) ?></span> 
                    de 
                    <span class="font-bold text-rose-900"><?= $totalRegistros ?></span> marcas
                </p>

                <?php if ($totalPaginas > 1 && $porPagina !== "todos"): ?>
                    <div class="flex items-center gap-1">
                        <!-- Botón Anterior -->
                        <?php if ($pagina > 1): ?>
                            <a 
                                href="?pagina=<?= $pagina - 1 ?>&mostrar=<?= $porPagina ?>&estado=<?= urlencode($filtroEstado) ?>&buscar=<?= urlencode($buscar) ?>" 
                                class="px-3 py-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 transition-colors font-bold"
                            >
                                &laquo; Anterior
                            </a>
                        <?php endif; ?>

                        <!-- Números de Página -->
                        <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                            <a 
                                href="?pagina=<?= $i ?>&mostrar=<?= $porPagina ?>&estado=<?= urlencode($filtroEstado) ?>&buscar=<?= urlencode($buscar) ?>" 
                                class="px-3 py-1.5 rounded-lg font-bold transition-colors <?= ($i == $pagina) ? 'bg-rose-600 text-white shadow-xs' : 'border border-rose-200 text-zinc-700 hover:bg-rose-50' ?>"
                            >
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <!-- Botón Siguiente -->
                        <?php if ($pagina < $totalPaginas): ?>
                            <a 
                                href="?pagina=<?= $pagina + 1 ?>&mostrar=<?= $porPagina ?>&estado=<?= urlencode($filtroEstado) ?>&buscar=<?= urlencode($buscar) ?>" 
                                class="px-3 py-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 transition-colors font-bold"
                            >
                                Siguiente &raquo;
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</main>

<!-- ==========================================================================
     MODAL 1: REGISTRAR MARCA (DISEÑO MAISON ROSE)
     ========================================================================== -->
<div id="modal-marca" class="hidden fixed inset-0 z-[99] items-center justify-center p-4 bg-noir/60 backdrop-blur-sm transition-all duration-300">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-lg w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[90vh]">

        <!-- Header -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-5 bg-rose-50/40 shrink-0">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center text-xl shadow-xs">
                    <i class="ph-bold ph-sparkle"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-lg text-noir leading-tight">Registrar Nueva Marca</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">Agrega una casa diseñadora o fabricante de perfumes</p>
                </div>
            </div>
            <button id="cerrar-modal-x" type="button" class="w-9 h-9 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-lg"></i>
            </button>
        </div>

        <!-- Formulario -->
        <form id="form-marca" class="flex-1 overflow-y-auto px-6 py-6 space-y-4 text-xs">
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Nombre de la Marca <span class="text-rose-600">*</span>
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">label</span>
                    <input 
                        type="text" 
                        id="nombre-marca" 
                        placeholder="Ej. Dior, Lattafa, Armaf, Chanel..." 
                        class="w-full pl-10 pr-4 py-3 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400 font-bold"
                        required
                    >
                </div>
                <p class="text-[10px] text-zinc-400 mt-1">Este nombre se usará en el catálogo, en los filtros y al registrar perfumes.</p>
            </div>

            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Descripción / Casa Perfumista
                </label>
                <textarea 
                    id="descripcion-marca" 
                    rows="4" 
                    placeholder="Casa de alta perfumería francesa / Perfumistas de Dubai..."
                    class="w-full px-4 py-3 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400 resize-none leading-relaxed"
                ></textarea>
            </div>
        </form>

        <!-- Botones de Acción -->
        <div class="px-6 py-4 bg-rose-50/50 border-t border-rose-100 flex items-center gap-3 shrink-0">
            <button 
                type="button" 
                id="guardar-marca" 
                class="flex-1 py-3.5 px-5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold text-xs uppercase tracking-wider shadow-md shadow-rose-400/30 transition-all cursor-pointer flex items-center justify-center gap-2 active:scale-95"
            >
                <i class="ph-bold ph-check text-base"></i>
                <span>Guardar Marca</span>
            </button>

            <button 
                type="button" 
                id="cerrar-modal-marca" 
                class="py-3.5 px-6 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-xl font-bold text-xs uppercase tracking-wider transition-all cursor-pointer"
            >
                Cancelar
            </button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     MODAL 2: EDITAR MARCA (DISEÑO MAISON ROSE)
     ========================================================================== -->
<div id="modal-editar-marca" class="hidden fixed inset-0 z-[99] items-center justify-center p-4 bg-noir/60 backdrop-blur-sm transition-all duration-300">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-lg w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[90vh]">

        <input type="hidden" id="editar-id-marca">

        <!-- Header -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-5 bg-rose-50/40 shrink-0">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center text-xl shadow-xs">
                    <i class="ph-bold ph-note-pencil"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-lg text-noir leading-tight">Modificar Marca</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">Actualiza el nombre o la descripción de la casa perfumista</p>
                </div>
            </div>
            <button id="cerrar-modal-editar-x" type="button" class="w-9 h-9 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-lg"></i>
            </button>
        </div>

        <!-- Formulario -->
        <form id="form-editar-marca" class="flex-1 overflow-y-auto px-6 py-6 space-y-4 text-xs">
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Nombre de la Marca <span class="text-rose-600">*</span>
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">label</span>
                    <input 
                        type="text" 
                        id="editar-nombre-marca" 
                        class="w-full pl-10 pr-4 py-3 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400 font-bold"
                        required
                    >
                </div>
            </div>

            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Descripción / Casa Perfumista
                </label>
                <textarea 
                    id="editar-descripcion-marca" 
                    rows="4" 
                    class="w-full px-4 py-3 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400 resize-none leading-relaxed"
                ></textarea>
            </div>
        </form>

        <!-- Botones de Acción -->
        <div class="px-6 py-4 bg-rose-50/50 border-t border-rose-100 flex items-center gap-3 shrink-0">
            <button 
                type="button" 
                id="actualizar-marca" 
                class="flex-1 py-3.5 px-5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold text-xs uppercase tracking-wider shadow-md shadow-rose-400/30 transition-all cursor-pointer flex items-center justify-center gap-2 active:scale-95"
            >
                <i class="ph-bold ph-floppy-disk text-base"></i>
                <span>Actualizar Marca</span>
            </button>

            <button 
                type="button" 
                id="cerrar-modal-editar-marca" 
                class="py-3.5 px-6 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-xl font-bold text-xs uppercase tracking-wider transition-all cursor-pointer"
            >
                Cancelar
            </button>
        </div>
    </div>
</div>

<!-- Script de Funcionalidades y Eventos -->
<script src="../../assets/js/marcas.js?v=<?= time(); ?>"></script>

<?php include 'includes/footer.php'; ?>
