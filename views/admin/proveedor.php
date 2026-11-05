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
    $whereClauses[] = "(pr.nombre LIKE ? OR pr.contacto_nombre LIKE ? OR pr.telefono LIKE ? OR pr.email LIKE ? OR pr.direccion LIKE ?)";
    $like = "%{$buscar}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sssss";
}

if ($filtroEstado !== 'todos') {
    if ($filtroEstado === 'activos' || $filtroEstado === '1') {
        $whereClauses[] = "pr.activo = 1";
    } elseif ($filtroEstado === 'inactivos' || $filtroEstado === '0') {
        $whereClauses[] = "pr.activo = 0";
    }
}

$sqlWhere = " WHERE " . implode(" AND ", $whereClauses);

/* ==========================================================================
   3. TOTAL DE REGISTROS PARA PAGINACIÓN
   ========================================================================== */
$sqlTotal = "SELECT COUNT(*) AS total FROM proveedores pr" . $sqlWhere;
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

$sqlProveedores = "
    SELECT 
        pr.id,
        pr.nombre,
        pr.contacto_nombre,
        pr.telefono,
        pr.email,
        pr.direccion,
        pr.notas,
        pr.imagen_url,
        pr.activo,
        (SELECT COUNT(*) FROM productos p WHERE p.proveedor_id = pr.id) AS total_productos,
        (SELECT COUNT(*) FROM compras c WHERE c.proveedor_id = pr.id) AS total_compras
    FROM proveedores pr
    $sqlWhere
    ORDER BY pr.id DESC
    $limitSQL
";

$stmtProv = $conn->prepare($sqlProveedores);
if (!empty($params)) {
    $stmtProv->bind_param($types, ...$params);
}
$stmtProv->execute();
$resProveedores = $stmtProv->get_result();
?>

<!-- Main Content -->
<main class="pt-24 pb-32 px-8 w-full">
    <div class="w-full space-y-6">

        <!-- ======================= CONTROLES DE BÚSQUEDA, FILTROS Y ACCIONES ======================= -->
        <div class="flex flex-col lg:flex-row items-center justify-between gap-4 frosted-card p-5 rounded-2xl shadow-sm bg-white/60 backdrop-blur-md border border-rose-200/85">

            <!-- Lado Izquierdo: Buscador, Filtro por Estado y Paginador -->
            <form method="GET" id="form-filtros-proveedores" class="flex flex-col sm:flex-row items-center gap-3 w-full lg:w-auto flex-wrap">

                <!-- Buscador de proveedores -->
                <div class="relative w-full sm:w-80">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">search</span>
                    <input 
                        type="text" 
                        id="buscar-proveedor" 
                        name="buscar" 
                        value="<?= htmlspecialchars($buscar) ?>" 
                        placeholder="Buscar empresa, contacto, teléfono..." 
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
                    <option value="activos" <?= ($filtroEstado === 'activos' || $filtroEstado === '1') ? 'selected' : '' ?>>Activos</option>
                    <option value="inactivos" <?= ($filtroEstado === 'inactivos' || $filtroEstado === '0') ? 'selected' : '' ?>>Inactivos</option>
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

            <!-- Lado Derecho: Botón Exportar y Botón Registrar Proveedor -->
            <div class="flex items-center gap-3 w-full lg:w-auto justify-end">
                <button 
                    type="button" 
                    onclick="exportarProveedoresExcel()" 
                    class="w-full sm:w-auto px-4 py-3 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 font-bold text-sm flex items-center justify-center gap-2 shadow-xs transition-all cursor-pointer active:scale-95"
                >
                    <i class="ph-bold ph-file-xls text-base text-rose-600"></i>
                    <span>Exportar</span>
                </button>

                <button 
                    type="button" 
                    id="abrir-modal-proveedor" 
                    class="w-full sm:w-auto px-5 py-3 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-sm flex items-center justify-center gap-2 shadow-md shadow-rose-400/30 transition-all cursor-pointer active:scale-95"
                >
                    <i class="ph-bold ph-plus text-base"></i>
                    <span>Registrar Proveedor</span>
                </button>
            </div>
        </div>

        <!-- ======================= TABLA DE PROVEEDORES ESTILO MAISON ROSE ======================= -->
        <div class="frosted-card rounded-2xl overflow-hidden shadow-sm bg-white/70 backdrop-blur-md border border-rose-200/80">
            <div class="overflow-x-auto">
                <table id="tabla-proveedores" class="w-full text-left text-sm">
                    <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-xs border-b border-rose-200">
                        <tr>
                            <th class="py-3.5 px-6"># ID</th>
                            <th class="py-3.5 px-6">Logo / Empresa</th>
                            <th class="py-3.5 px-6">Contacto Principal</th>
                            <th class="py-3.5 px-6">Teléfono & Email</th>
                            <th class="py-3.5 px-6">Dirección / Sede</th>
                            <th class="py-3.5 px-6 text-center">Catálogo & Compras</th>
                            <th class="py-3.5 px-6 text-center">Estado</th>
                            <th class="py-3.5 px-6 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpo-proveedores" class="divide-y divide-rose-100 text-noir">
                        <?php if ($resProveedores && $resProveedores->num_rows > 0): ?>
                            <?php while ($pr = $resProveedores->fetch_assoc()): ?>
                                <?php
                                $imgSrc = '';
                                if (!empty($pr['imagen_url'])) {
                                    $imgSrc = (strpos($pr['imagen_url'], 'http') === 0) 
                                        ? $pr['imagen_url'] 
                                        : '/Tienda_perfumenes/' . ltrim($pr['imagen_url'], '/');
                                }
                                ?>
                                <tr 
                                    class="hover:bg-rose-50/40 transition-colors"
                                    data-id="<?= $pr['id'] ?>"
                                    data-nombre="<?= htmlspecialchars($pr['nombre']) ?>"
                                    data-contacto="<?= htmlspecialchars($pr['contacto_nombre'] ?? '') ?>"
                                    data-telefono="<?= htmlspecialchars($pr['telefono'] ?? '') ?>"
                                    data-email="<?= htmlspecialchars($pr['email'] ?? '') ?>"
                                    data-direccion="<?= htmlspecialchars($pr['direccion'] ?? '') ?>"
                                    data-notas="<?= htmlspecialchars($pr['notas'] ?? '') ?>"
                                    data-imagen="<?= htmlspecialchars($imgSrc) ?>"
                                    data-estado="<?= $pr['activo'] ?>"
                                >
                                    <!-- ID -->
                                    <td class="py-4 px-6 font-mono font-bold text-rose-700">
                                        #<?= $pr['id'] ?>
                                    </td>

                                    <!-- LOGO Y NOMBRE DE EMPRESA -->
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-3">
                                            <div class="w-12 h-12 rounded-xl bg-rose-50 border border-rose-200/80 overflow-hidden shrink-0 flex items-center justify-center shadow-2xs">
                                                <?php if (!empty($imgSrc)): ?>
                                                    <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($pr['nombre']) ?>" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <i class="ph-bold ph-buildings text-xl text-rose-400"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="min-w-0">
                                                <span class="font-bold text-noir text-sm block truncate max-w-[220px]">
                                                    <?= htmlspecialchars($pr['nombre']) ?>
                                                </span>
                                                <?php if (!empty($pr['notas'])): ?>
                                                    <span class="text-[11px] text-zinc-400 block truncate max-w-[220px]">
                                                        <?= htmlspecialchars($pr['notas']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-[11px] text-zinc-400 block">Distribuidor Autorizado</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- CONTACTO -->
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-2 text-zinc-700 font-medium text-xs">
                                            <i class="ph-bold ph-user text-rose-500"></i>
                                            <span><?= htmlspecialchars($pr['contacto_nombre'] ?: 'No registrado') ?></span>
                                        </div>
                                    </td>

                                    <!-- TELÉFONO & EMAIL -->
                                    <td class="py-4 px-6 text-xs space-y-1">
                                        <?php if (!empty($pr['telefono'])): ?>
                                            <div class="flex items-center gap-1.5 text-zinc-600 font-mono">
                                                <i class="ph-bold ph-phone text-rose-500 text-[11px]"></i>
                                                <span><?= htmlspecialchars($pr['telefono']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($pr['email'])): ?>
                                            <div class="flex items-center gap-1.5 text-zinc-500">
                                                <i class="ph-bold ph-envelope text-zinc-400 text-[11px]"></i>
                                                <span class="truncate max-w-[180px]"><?= htmlspecialchars($pr['email']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (empty($pr['telefono']) && empty($pr['email'])): ?>
                                            <span class="text-zinc-400 italic">Sin datos de contacto</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- DIRECCIÓN -->
                                    <td class="py-4 px-6 text-zinc-600 max-w-[200px] text-xs leading-relaxed">
                                        <?php if (!empty($pr['direccion'])): ?>
                                            <div class="flex items-start gap-1.5">
                                                <i class="ph-bold ph-map-pin text-rose-400 shrink-0 mt-0.5 text-[11px]"></i>
                                                <span class="line-clamp-2"><?= htmlspecialchars($pr['direccion']) ?></span>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-zinc-400 italic">Sin dirección</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- TOTAL PRODUCTOS & COMPRAS -->
                                    <td class="py-4 px-6 text-center">
                                        <div class="inline-flex flex-col gap-1 items-center">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-800 border border-rose-200/70 font-extrabold text-[11px] shadow-2xs">
                                                <i class="ph-bold ph-drop text-rose-600 text-[10px]"></i>
                                                <span><?= intval($pr['total_productos']) ?> perfumes</span>
                                            </span>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-zinc-100 text-zinc-700 border border-zinc-200 text-[10px] font-semibold">
                                                <i class="ph-bold ph-receipt text-zinc-500 text-[10px]"></i>
                                                <span><?= intval($pr['total_compras']) ?> órdenes</span>
                                            </span>
                                        </div>
                                    </td>

                                    <!-- ESTADO -->
                                    <td class="py-4 px-6 text-center">
                                        <?php if ($pr['activo'] == 1): ?>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold shadow-2xs">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                <span>Activo</span>
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-zinc-100 text-zinc-600 border border-zinc-200 text-xs font-bold shadow-2xs">
                                                <span class="w-1.5 h-1.5 rounded-full bg-zinc-400"></span>
                                                <span>Inactivo</span>
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- ACCIONES -->
                                    <td class="py-4 px-6 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <!-- Botón Ver Detalles -->
                                            <button 
                                                type="button"
                                                class="ver-proveedor w-9 h-9 rounded-xl bg-white border border-rose-200 text-zinc-700 hover:bg-rose-50 hover:text-rose-700 flex items-center justify-center transition-all shadow-2xs cursor-pointer active:scale-95" 
                                                title="Ver Detalles"
                                            >
                                                <i class="ph-bold ph-eye text-base"></i>
                                            </button>

                                            <!-- Botón Editar -->
                                            <button 
                                                type="button"
                                                class="editar-proveedor w-9 h-9 rounded-xl bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 hover:border-rose-300 flex items-center justify-center transition-all shadow-2xs cursor-pointer active:scale-95" 
                                                title="Editar Proveedor"
                                            >
                                                <i class="ph-bold ph-pencil-simple text-base"></i>
                                            </button>

                                            <!-- Botón Cambiar Estado / Dar de Baja / Reactivar -->
                                            <button 
                                                type="button"
                                                class="eliminar-proveedor w-9 h-9 rounded-xl transition-all shadow-2xs flex items-center justify-center cursor-pointer active:scale-95 <?= $pr['activo'] == 1 ? 'bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-100' ?>"
                                                title="<?= $pr['activo'] == 1 ? 'Dar de baja' : 'Reactivar' ?>"
                                            >
                                                <i class="ph-bold <?= $pr['activo'] == 1 ? 'ph-trash' : 'ph-arrow-counter-clockwise' ?> text-base"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="py-16 text-center">
                                    <div class="flex flex-col items-center justify-center gap-2 text-zinc-400">
                                        <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-400 flex items-center justify-center text-2xl">
                                            <i class="ph-bold ph-buildings"></i>
                                        </div>
                                        <p class="font-bold text-sm text-zinc-600">No se encontraron proveedores registrados</p>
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
                    Mostrando <span class="font-bold text-rose-700"><?= $inicioMostrado ?></span> - <span class="font-bold text-rose-700"><?= $finMostrado ?></span> de <span class="font-bold text-noir"><?= $totalRegistros ?></span> proveedores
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
     MODAL 1: REGISTRAR NUEVO PROVEEDOR (DISEÑO MAISON ROSE)
     ========================================================================== -->
<div id="modal-proveedor" class="hidden fixed inset-0 z-[99] items-center justify-center p-4 bg-noir/60 backdrop-blur-sm transition-all duration-300">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-xl w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[92vh]">

        <!-- Header -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-5 bg-rose-50/40 shrink-0">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center text-xl shadow-xs">
                    <i class="ph-bold ph-buildings"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-lg text-noir leading-tight">Registrar Nuevo Proveedor</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">Agrega una casa perfumista o importador mayorista</p>
                </div>
            </div>
            <button id="cerrar-modal-x" type="button" class="w-9 h-9 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-lg"></i>
            </button>
        </div>

        <!-- Formulario -->
        <form id="form-proveedor" class="flex-1 overflow-y-auto px-6 py-6 space-y-4 text-xs" enctype="multipart/form-data">
            
            <!-- Selector de Logo/Imagen -->
            <div class="flex items-center gap-4 p-3.5 bg-rose-50/40 border border-rose-200/80 rounded-2xl">
                <div id="crear-preview-container" class="w-16 h-16 rounded-xl bg-white border border-rose-200 flex items-center justify-center overflow-hidden shrink-0 shadow-2xs relative cursor-pointer group">
                    <img id="crear-preview-img" src="" class="hidden w-full h-full object-cover">
                    <i id="crear-icono-camara" class="ph-bold ph-camera text-2xl text-rose-400 group-hover:text-rose-600 transition"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1">
                        Logo o Imagen de la Empresa
                    </label>
                    <input type="file" id="crear-imagen" name="imagen" accept="image/*" class="hidden">
                    <button type="button" id="btn-seleccionar-logo-crear" class="px-3 py-1.5 bg-white border border-rose-200 hover:bg-rose-50 text-rose-700 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer">
                        Subir archivo...
                    </button>
                    <span class="text-[10px] text-zinc-400 block mt-1">Formatos JPG, PNG, WEBP (opcional)</span>
                </div>
            </div>

            <!-- Empresa -->
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Nombre de la Empresa / Casa <span class="text-rose-600">*</span>
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">storefront</span>
                    <input 
                        type="text" 
                        id="crear-nombre" 
                        name="nombre_empresa" 
                        placeholder="Ej. Lattafa Perfumes Industries L.L.C" 
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                        required
                    >
                </div>
            </div>

            <!-- Contacto -->
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Nombre del Contacto / Ejecutivo
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">person</span>
                    <input 
                        type="text" 
                        id="crear-contacto" 
                        name="contacto_nombre" 
                        placeholder="Ej. Tariq Al-Mansoor" 
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                    >
                </div>
            </div>

            <!-- Teléfono & Email -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                        Teléfono
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">call</span>
                        <input 
                            type="text" 
                            id="crear-telefono" 
                            name="telefono" 
                            placeholder="+971 4 883 4567" 
                            class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                        >
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                        Correo Electrónico
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">mail</span>
                        <input 
                            type="email" 
                            id="crear-email" 
                            name="email" 
                            placeholder="contacto@empresa.com" 
                            class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                        >
                    </div>
                </div>
            </div>

            <!-- Dirección -->
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Dirección / Ubicación
                </label>
                <textarea 
                    id="crear-direccion" 
                    name="direccion" 
                    rows="2" 
                    placeholder="Zona Franca, Boulevard Central o Ciudad..."
                    class="w-full px-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400 resize-none leading-relaxed"
                ></textarea>
            </div>

            <!-- Notas -->
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Notas Comerciales / Condiciones
                </label>
                <textarea 
                    id="crear-notas" 
                    name="notas" 
                    rows="2" 
                    placeholder="Línea de crédito 30 días, descuentos por volumen..."
                    class="w-full px-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400 resize-none leading-relaxed"
                ></textarea>
            </div>
        </form>

        <!-- Botones de Acción -->
        <div class="px-6 py-4 bg-rose-50/50 border-t border-rose-100 flex items-center gap-3 shrink-0">
            <button 
                type="button" 
                id="guardar-proveedor" 
                class="flex-1 py-3.5 px-5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold text-xs uppercase tracking-wider shadow-md shadow-rose-400/30 transition-all cursor-pointer flex items-center justify-center gap-2 active:scale-95"
            >
                <i class="ph-bold ph-check text-base"></i>
                <span>Guardar Proveedor</span>
            </button>

            <button 
                type="button" 
                id="cerrar-modal-proveedor" 
                class="py-3.5 px-6 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-xl font-bold text-xs uppercase tracking-wider transition-all cursor-pointer"
            >
                Cancelar
            </button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     MODAL 2: EDITAR PROVEEDOR (DISEÑO MAISON ROSE)
     ========================================================================== -->
<div id="modal-editar-proveedor" class="hidden fixed inset-0 z-[99] items-center justify-center p-4 bg-noir/60 backdrop-blur-sm transition-all duration-300">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-xl w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[92vh]">

        <input type="hidden" id="editar-id" name="id">

        <!-- Header -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-5 bg-rose-50/40 shrink-0">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center text-xl shadow-xs">
                    <i class="ph-bold ph-note-pencil"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-lg text-noir leading-tight">Modificar Proveedor</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">Actualiza los datos de la casa perfumista o contacto</p>
                </div>
            </div>
            <button id="cerrar-modal-editar-x" type="button" class="w-9 h-9 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-lg"></i>
            </button>
        </div>

        <!-- Formulario -->
        <form id="form-editar-proveedor" class="flex-1 overflow-y-auto px-6 py-6 space-y-4 text-xs" enctype="multipart/form-data">
            
            <!-- Selector de Logo/Imagen -->
            <div class="flex items-center gap-4 p-3.5 bg-rose-50/40 border border-rose-200/80 rounded-2xl">
                <div id="editar-preview-container" class="w-16 h-16 rounded-xl bg-white border border-rose-200 flex items-center justify-center overflow-hidden shrink-0 shadow-2xs relative cursor-pointer group">
                    <img id="editar-preview-img" src="" class="w-full h-full object-cover">
                    <i id="editar-icono-camara" class="hidden ph-bold ph-camera text-2xl text-rose-400 group-hover:text-rose-600 transition"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1">
                        Logo o Imagen de la Empresa
                    </label>
                    <input type="file" id="editar-imagen" name="imagen" accept="image/*" class="hidden">
                    <button type="button" id="btn-seleccionar-logo-editar" class="px-3 py-1.5 bg-white border border-rose-200 hover:bg-rose-50 text-rose-700 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer">
                        Cambiar imagen...
                    </button>
                    <span class="text-[10px] text-zinc-400 block mt-1">Selecciona para reemplazar la imagen actual</span>
                </div>
            </div>

            <!-- Empresa -->
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Nombre de la Empresa / Casa <span class="text-rose-600">*</span>
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">storefront</span>
                    <input 
                        type="text" 
                        id="editar-nombre" 
                        name="nombre_empresa" 
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                        required
                    >
                </div>
            </div>

            <!-- Contacto -->
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Nombre del Contacto / Ejecutivo
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">person</span>
                    <input 
                        type="text" 
                        id="editar-contacto" 
                        name="contacto_nombre" 
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                    >
                </div>
            </div>

            <!-- Teléfono & Email -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                        Teléfono
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">call</span>
                        <input 
                            type="text" 
                            id="editar-telefono" 
                            name="telefono" 
                            class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                        >
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                        Correo Electrónico
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">mail</span>
                        <input 
                            type="email" 
                            id="editar-email" 
                            name="email" 
                            class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                        >
                    </div>
                </div>
            </div>

            <!-- Dirección -->
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Dirección / Ubicación
                </label>
                <textarea 
                    id="editar-direccion" 
                    name="direccion" 
                    rows="2" 
                    class="w-full px-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400 resize-none leading-relaxed"
                ></textarea>
            </div>

            <!-- Notas -->
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Notas Comerciales / Condiciones
                </label>
                <textarea 
                    id="editar-notas" 
                    name="notas" 
                    rows="2" 
                    class="w-full px-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400 resize-none leading-relaxed"
                ></textarea>
            </div>
        </form>

        <!-- Botones de Acción -->
        <div class="px-6 py-4 bg-rose-50/50 border-t border-rose-100 flex items-center gap-3 shrink-0">
            <button 
                type="button" 
                id="actualizar-proveedor" 
                class="flex-1 py-3.5 px-5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold text-xs uppercase tracking-wider shadow-md shadow-rose-400/30 transition-all cursor-pointer flex items-center justify-center gap-2 active:scale-95"
            >
                <i class="ph-bold ph-floppy-disk text-base"></i>
                <span>Actualizar Proveedor</span>
            </button>

            <button 
                type="button" 
                id="cerrar-modal-editar-proveedor" 
                class="py-3.5 px-6 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-xl font-bold text-xs uppercase tracking-wider transition-all cursor-pointer"
            >
                Cancelar
            </button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     MODAL 3: VER DETALLES DE PROVEEDOR (DISEÑO MAISON ROSE)
     ========================================================================== -->
<div id="modal-ver-proveedor" class="hidden fixed inset-0 z-[99] items-center justify-center p-4 bg-noir/60 backdrop-blur-sm transition-all duration-300">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-lg w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[90vh]">

        <!-- Header -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-5 bg-rose-50/40 shrink-0">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center text-xl shadow-xs">
                    <i class="ph-bold ph-file-text"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-lg text-noir leading-tight">Ficha del Proveedor</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">Información corporativa y datos comerciales</p>
                </div>
            </div>
            <button id="cerrar-modal-ver-x" type="button" class="w-9 h-9 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-lg"></i>
            </button>
        </div>

        <!-- Contenido -->
        <div class="flex-1 overflow-y-auto px-6 py-6 space-y-5 text-xs">

            <!-- Banner / Perfil Proveedor -->
            <div class="flex items-center gap-4 p-4 rounded-2xl bg-rose-50/50 border border-rose-200/80">
                <div class="w-16 h-16 rounded-2xl bg-white border border-rose-200 flex items-center justify-center overflow-hidden shrink-0 shadow-xs">
                    <img id="ver-proveedor-imagen" src="" class="w-full h-full object-cover">
                    <i id="ver-proveedor-sin-imagen" class="ph-bold ph-buildings text-3xl text-rose-400"></i>
                </div>
                <div class="min-w-0">
                    <h4 id="ver-proveedor-nombre" class="font-bold text-base text-noir leading-tight truncate"></h4>
                    <span id="ver-proveedor-estado-badge" class="mt-1 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold"></span>
                </div>
            </div>

            <!-- Datos de Contacto Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="p-3 bg-white border border-rose-200/70 rounded-xl">
                    <span class="block text-[10px] font-bold text-rose-900 uppercase tracking-wider mb-0.5">Contacto Principal</span>
                    <span id="ver-proveedor-contacto" class="text-xs font-semibold text-zinc-800"></span>
                </div>

                <div class="p-3 bg-white border border-rose-200/70 rounded-xl">
                    <span class="block text-[10px] font-bold text-rose-900 uppercase tracking-wider mb-0.5">Teléfono Directo</span>
                    <span id="ver-proveedor-telefono" class="text-xs font-semibold text-zinc-800 font-mono"></span>
                </div>

                <div class="p-3 bg-white border border-rose-200/70 rounded-xl sm:col-span-2">
                    <span class="block text-[10px] font-bold text-rose-900 uppercase tracking-wider mb-0.5">Correo Electrónico</span>
                    <span id="ver-proveedor-email" class="text-xs font-semibold text-zinc-800"></span>
                </div>
            </div>

            <!-- Ubicación -->
            <div class="p-3 bg-white border border-rose-200/70 rounded-xl">
                <span class="block text-[10px] font-bold text-rose-900 uppercase tracking-wider mb-1">Dirección / Sede</span>
                <p id="ver-proveedor-direccion" class="text-xs text-zinc-600 leading-relaxed"></p>
            </div>

            <!-- Notas -->
            <div class="p-3 bg-white border border-rose-200/70 rounded-xl">
                <span class="block text-[10px] font-bold text-rose-900 uppercase tracking-wider mb-1">Notas Comerciales</span>
                <p id="ver-proveedor-notas" class="text-xs text-zinc-600 leading-relaxed"></p>
            </div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-4 bg-rose-50/50 border-t border-rose-100 flex items-center justify-end shrink-0">
            <button 
                type="button" 
                id="cerrar-modal-ver" 
                class="py-3 px-6 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-xl font-bold text-xs uppercase tracking-wider transition-all cursor-pointer"
            >
                Cerrar Ficha
            </button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     LIBRERÍA SHEETJS PARA EXPORTACIÓN A EXCEL
     ========================================================================== -->
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

<!-- Script de Funcionalidades y Eventos -->
<script src="../../assets/js/proveedores.js?v=<?= time(); ?>"></script>

<?php include 'includes/footer.php'; ?>
