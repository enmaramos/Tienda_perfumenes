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
    $whereClauses[] = "(c.nombre LIKE ? OR c.descripcion LIKE ?)";
    $like = "%{$buscar}%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}

if ($filtroEstado !== 'todos') {
    if ($filtroEstado === 'activos' || $filtroEstado === '1') {
        $whereClauses[] = "c.activo = 1";
    } elseif ($filtroEstado === 'inactivos' || $filtroEstado === '0') {
        $whereClauses[] = "c.activo = 0";
    }
}

$sqlWhere = " WHERE " . implode(" AND ", $whereClauses);

/* ==========================================================================
   3. TOTAL DE REGISTROS PARA PAGINACIÓN
   ========================================================================== */
$sqlTotal = "SELECT COUNT(*) AS total FROM categorias c" . $sqlWhere;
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

$sqlCategorias = "
    SELECT 
        c.id,
        c.nombre,
        c.descripcion,
        c.activo,
        (SELECT COUNT(*) FROM productos p WHERE p.categoria_id = c.id) AS total_productos
    FROM categorias c
    $sqlWhere
    ORDER BY c.id DESC
    $limitSQL
";

$stmtCat = $conn->prepare($sqlCategorias);
if (!empty($params)) {
    $stmtCat->bind_param($types, ...$params);
}
$stmtCat->execute();
$resCategorias = $stmtCat->get_result();
?>

<!-- Main Content -->
<main class="pt-24 pb-32 px-8 w-full">
    <div class="w-full space-y-6">

        <!-- ======================= CONTROLES DE BÚSQUEDA, FILTROS Y ACCIONES ======================= -->
        <div class="flex flex-col lg:flex-row items-center justify-between gap-4 frosted-card p-5 rounded-2xl shadow-sm bg-white/60 backdrop-blur-md border border-rose-200/85">

            <!-- Lado Izquierdo: Buscador, Filtro por Estado y Paginador -->
            <form method="GET" id="form-filtros-categorias" class="flex flex-col sm:flex-row items-center gap-3 w-full lg:w-auto flex-wrap">

                <!-- Buscador de categorías -->
                <div class="relative w-full sm:w-80">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">search</span>
                    <input 
                        type="text" 
                        id="buscar-categoria" 
                        name="buscar" 
                        value="<?= htmlspecialchars($buscar) ?>" 
                        placeholder="Buscar categoría o notas..." 
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir focus:outline-none focus:ring-2 focus:ring-rose-400"
                    >
                </div>

                <!-- Filtro por Estado -->
                <select 
                    id="filtro-estado" 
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

            <!-- Lado Derecho: Botón Exportar y Botón Registrar Categoría -->
            <div class="flex items-center gap-3 w-full lg:w-auto justify-end">
                <button 
                    type="button" 
                    onclick="exportarCategoriasExcel()" 
                    class="w-full sm:w-auto px-4 py-3 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 font-bold text-sm flex items-center justify-center gap-2 shadow-xs transition-all cursor-pointer active:scale-95"
                >
                    <i class="ph-bold ph-file-xls text-base text-rose-600"></i>
                    <span>Exportar</span>
                </button>

                <button 
                    type="button" 
                    id="abrir-modal-categoria" 
                    class="w-full sm:w-auto px-5 py-3 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-sm flex items-center justify-center gap-2 shadow-md shadow-rose-400/30 transition-all cursor-pointer active:scale-95"
                >
                    <i class="ph-bold ph-plus text-base"></i>
                    <span>Registrar Categoría</span>
                </button>
            </div>
        </div>

        <!-- ======================= TABLA DE CATEGORÍAS ESTILO MAISON ROSE ======================= -->
        <div class="frosted-card rounded-2xl overflow-hidden shadow-sm bg-white/70 backdrop-blur-md border border-rose-200/80">
            <div class="overflow-x-auto">
                <table id="tabla-categorias" class="w-full text-left text-sm">
                    <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-xs border-b border-rose-200">
                        <tr>
                            <th class="py-3.5 px-6"># ID</th>
                            <th class="py-3.5 px-6">Familia / Categoría</th>
                            <th class="py-3.5 px-6">Descripción</th>
                            <th class="py-3.5 px-6 text-center">Perfumes Asociados</th>
                            <th class="py-3.5 px-6 text-center">Estado</th>
                            <th class="py-3.5 px-6 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpo-categorias" class="divide-y divide-rose-100 text-noir">
                        <?php if ($resCategorias && $resCategorias->num_rows > 0): ?>
                            <?php while ($cat = $resCategorias->fetch_assoc()): ?>
                                <tr 
                                    class="hover:bg-rose-50/40 transition-colors"
                                    data-id="<?= $cat['id'] ?>"
                                    data-nombre="<?= htmlspecialchars($cat['nombre']) ?>"
                                    data-descripcion="<?= htmlspecialchars($cat['descripcion'] ?? '') ?>"
                                    data-estado="<?= $cat['activo'] ?>"
                                >
                                    <!-- ID -->
                                    <td class="py-4 px-6 font-mono font-bold text-rose-700">
                                        #<?= $cat['id'] ?>
                                    </td>

                                    <!-- NOMBRE DE CATEGORÍA CON ÍCONO ELEGANTE -->
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-rose-100 border border-rose-200/80 text-rose-700 flex items-center justify-center shrink-0 shadow-2xs">
                                                <i class="ph-bold ph-tag text-lg"></i>
                                            </div>
                                            <div>
                                                <span class="font-bold text-noir text-sm block">
                                                    <?= htmlspecialchars($cat['nombre']) ?>
                                                </span>
                                                <span class="text-[10px] text-zinc-400 font-medium block">
                                                    Familia Olfativa
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- DESCRIPCIÓN -->
                                    <td class="py-4 px-6 text-zinc-600 max-w-md text-xs leading-relaxed">
                                        <?php if (!empty($cat['descripcion'])): ?>
                                            <?= htmlspecialchars($cat['descripcion']) ?>
                                        <?php else: ?>
                                            <span class="text-zinc-400 italic">Sin descripción registrada</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- TOTAL PERFUMES ASOCIADOS -->
                                    <td class="py-4 px-6 text-center">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 text-rose-800 border border-rose-200/70 font-extrabold text-xs shadow-2xs">
                                            <i class="ph-bold ph-drop text-rose-600 text-[11px]"></i>
                                            <span><?= intval($cat['total_productos']) ?> perfumes</span>
                                        </span>
                                    </td>

                                    <!-- ESTADO -->
                                    <td class="py-4 px-6 text-center">
                                        <?php if ($cat['activo'] == 1): ?>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold shadow-2xs">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                <span>Activa</span>
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-zinc-100 text-zinc-600 border border-zinc-200 text-xs font-bold shadow-2xs">
                                                <span class="w-1.5 h-1.5 rounded-full bg-zinc-400"></span>
                                                <span>Inactiva</span>
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- ACCIONES -->
                                    <td class="py-4 px-6 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <!-- Botón Editar -->
                                            <button 
                                                type="button"
                                                data-id="<?= $cat['id'] ?>"
                                                data-nombre="<?= htmlspecialchars($cat['nombre']) ?>"
                                                data-descripcion="<?= htmlspecialchars($cat['descripcion'] ?? '') ?>"
                                                class="editar-categoria w-9 h-9 rounded-xl bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 hover:border-rose-300 flex items-center justify-center transition-all shadow-2xs cursor-pointer active:scale-95" 
                                                title="Editar Categoría"
                                            >
                                                <i class="ph-bold ph-pencil-simple text-base"></i>
                                            </button>

                                            <!-- Botón Cambiar Estado / Dar de Baja / Reactivar -->
                                            <button 
                                                type="button"
                                                data-id="<?= $cat['id'] ?>"
                                                data-nombre="<?= htmlspecialchars($cat['nombre']) ?>"
                                                data-estado="<?= $cat['activo'] ?>"
                                                class="eliminar-categoria w-9 h-9 rounded-xl transition-all shadow-2xs flex items-center justify-center cursor-pointer active:scale-95 <?= $cat['activo'] == 1 ? 'bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-100' ?>"
                                                title="<?= $cat['activo'] == 1 ? 'Dar de baja' : 'Reactivar' ?>"
                                            >
                                                <i class="ph-bold <?= $cat['activo'] == 1 ? 'ph-trash' : 'ph-arrow-counter-clockwise' ?> text-base"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="py-16 text-center">
                                    <div class="flex flex-col items-center justify-center gap-2 text-zinc-400">
                                        <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-400 flex items-center justify-center text-2xl">
                                            <i class="ph-bold ph-tag-chevron"></i>
                                        </div>
                                        <p class="font-bold text-sm text-zinc-600">No se encontraron categorías registradas</p>
                                        <p class="text-xs text-zinc-400 max-w-sm">Intenta ajustar el término de búsqueda o cambia el filtro de estado.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- ======================= BARRA DE PAGINACIÓN INFERIOR ======================= -->
            <div class="px-6 py-4 bg-rose-50/30 border-t border-rose-100 flex flex-col sm:flex-row items-center justify-between gap-4">

                <?php
                $inicioMostrado = ($porPagina === "todos" || $totalRegistros == 0) ? ($totalRegistros > 0 ? 1 : 0) : (($pagina - 1) * (int)$porPagina) + 1;
                $finMostrado = ($porPagina === "todos") ? $totalRegistros : min($pagina * (int)$porPagina, $totalRegistros);
                ?>
                <div class="text-xs font-semibold text-zinc-600">
                    Mostrando <span class="font-bold text-rose-700"><?= $inicioMostrado ?></span> - <span class="font-bold text-rose-700"><?= $finMostrado ?></span> de <span class="font-bold text-noir"><?= $totalRegistros ?></span> categorías
                </div>

                <!-- Botones de Paginación -->
                <?php if ($porPagina !== "todos" && $totalPaginas >= 1): ?>
                    <?php
                    $queryParameters = "&mostrar=" . urlencode($porPagina);
                    if ($filtroEstado !== 'todos') $queryParameters .= "&estado=" . urlencode($filtroEstado);
                    if ($buscar !== '') $queryParameters .= "&buscar=" . urlencode($buscar);
                    ?>
                    <div class="flex items-center gap-1.5">
                        <?php if ($pagina > 1): ?>
                            <a href="?pagina=<?= $pagina - 1 ?><?= $queryParameters ?>" class="px-3.5 py-2 border border-rose-200 rounded-xl bg-white text-xs font-bold hover:bg-rose-50 text-noir shadow-xs transition">
                                ←
                            </a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                            <a href="?pagina=<?= $i ?><?= $queryParameters ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold transition shadow-xs <?= $i == $pagina ? 'bg-rose-600 text-white shadow-md shadow-rose-600/20' : 'border border-rose-200 bg-white hover:bg-rose-50 text-rose-900' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($pagina < $totalPaginas): ?>
                            <a href="?pagina=<?= $pagina + 1 ?><?= $queryParameters ?>" class="px-3.5 py-2 border border-rose-200 rounded-xl bg-white text-xs font-bold hover:bg-rose-50 text-noir shadow-xs transition">
                                →
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</main>

<!-- ==========================================================================
     MODAL 1: REGISTRAR NUEVA CATEGORÍA (DISEÑO MAISON ROSE)
     ========================================================================== -->
<div id="modal-categoria" class="hidden fixed inset-0 z-[99] items-center justify-center p-4 bg-noir/60 backdrop-blur-sm transition-all duration-300">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-lg w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[90vh]">

        <!-- Header -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-5 bg-rose-50/40 shrink-0">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center text-xl shadow-xs">
                    <i class="ph-bold ph-folder-plus"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-lg text-noir leading-tight">Registrar Nueva Categoría</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">Define una nueva familia olfativa para clasificar el catálogo</p>
                </div>
            </div>
            <button id="cerrar-modal-x" type="button" class="w-9 h-9 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-lg"></i>
            </button>
        </div>

        <!-- Formulario -->
        <form id="form-categoria" class="flex-1 overflow-y-auto px-6 py-6 space-y-4 text-xs">
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Nombre de la Categoría <span class="text-rose-600">*</span>
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">label</span>
                    <input 
                        type="text" 
                        id="nombre-categoria" 
                        placeholder="Ej. Perfumería Árabe & Oriental (Niche)" 
                        class="w-full pl-10 pr-4 py-3 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                        required
                    >
                </div>
                <p class="text-[10px] text-zinc-400 mt-1">Este nombre se mostrará en los filtros del catálogo web y en el punto de venta.</p>
            </div>

            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Descripción / Perfil Olfativo
                </label>
                <textarea 
                    id="descripcion-categoria" 
                    rows="4" 
                    placeholder="Fragancias con notas de ámbar, oud ahumado, especias dulces y acordes orientales..."
                    class="w-full px-4 py-3 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400 resize-none leading-relaxed"
                ></textarea>
            </div>
        </form>

        <!-- Botones de Acción -->
        <div class="px-6 py-4 bg-rose-50/50 border-t border-rose-100 flex items-center gap-3 shrink-0">
            <button 
                type="button" 
                id="guardar-categoria" 
                class="flex-1 py-3.5 px-5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold text-xs uppercase tracking-wider shadow-md shadow-rose-400/30 transition-all cursor-pointer flex items-center justify-center gap-2 active:scale-95"
            >
                <i class="ph-bold ph-check text-base"></i>
                <span>Guardar Categoría</span>
            </button>

            <button 
                type="button" 
                id="cerrar-modal-categoria" 
                class="py-3.5 px-6 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-xl font-bold text-xs uppercase tracking-wider transition-all cursor-pointer"
            >
                Cancelar
            </button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     MODAL 2: EDITAR CATEGORÍA (DISEÑO MAISON ROSE)
     ========================================================================== -->
<div id="modal-editar-categoria" class="hidden fixed inset-0 z-[99] items-center justify-center p-4 bg-noir/60 backdrop-blur-sm transition-all duration-300">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-lg w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[90vh]">

        <input type="hidden" id="editar-id-categoria">

        <!-- Header -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-5 bg-rose-50/40 shrink-0">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center text-xl shadow-xs">
                    <i class="ph-bold ph-note-pencil"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-lg text-noir leading-tight">Modificar Categoría</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">Actualiza el nombre o la descripción de la familia olfativa</p>
                </div>
            </div>
            <button id="cerrar-modal-editar-x" type="button" class="w-9 h-9 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-lg"></i>
            </button>
        </div>

        <!-- Formulario -->
        <form id="form-editar-categoria" class="flex-1 overflow-y-auto px-6 py-6 space-y-4 text-xs">
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Nombre de la Categoría <span class="text-rose-600">*</span>
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">label</span>
                    <input 
                        type="text" 
                        id="editar-nombre-categoria" 
                        class="w-full pl-10 pr-4 py-3 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                        required
                    >
                </div>
            </div>

            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Descripción / Perfil Olfativo
                </label>
                <textarea 
                    id="editar-descripcion-categoria" 
                    rows="4" 
                    class="w-full px-4 py-3 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400 resize-none leading-relaxed"
                ></textarea>
            </div>
        </form>

        <!-- Botones de Acción -->
        <div class="px-6 py-4 bg-rose-50/50 border-t border-rose-100 flex items-center gap-3 shrink-0">
            <button 
                type="button" 
                id="actualizar-categoria" 
                class="flex-1 py-3.5 px-5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold text-xs uppercase tracking-wider shadow-md shadow-rose-400/30 transition-all cursor-pointer flex items-center justify-center gap-2 active:scale-95"
            >
                <i class="ph-bold ph-floppy-disk text-base"></i>
                <span>Actualizar Categoría</span>
            </button>

            <button 
                type="button" 
                id="cerrar-modal-editar-categoria" 
                class="py-3.5 px-6 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-xl font-bold text-xs uppercase tracking-wider transition-all cursor-pointer"
            >
                Cancelar
            </button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     LIBRERÍA SHEETJS PARA EXPORTACIÓN A EXCEL
     ========================================================================== -->
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

<!-- Script de Funcionalidades y Eventos -->
<script src="../../assets/js/categorias.js?v=<?= time(); ?>"></script>

<?php include 'includes/footer.php'; ?>
