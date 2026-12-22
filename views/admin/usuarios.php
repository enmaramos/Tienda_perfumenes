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
$filtroRol = isset($_GET['rol']) ? trim($_GET['rol']) : 'todos';

$porPagina = isset($_GET['mostrar']) ? $_GET['mostrar'] : 10;
if ($porPagina !== 'todos' && !in_array((int)$porPagina, [5, 10, 50, 100])) {
    $porPagina = 10;
}

$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina < 1) {
    $pagina = 1;
}

/* ==========================================================================
   2. ROLES DISPONIBLES EN SISTEMA (Usuario id = 5 / rol 3 solo visible para id = 4)
   ========================================================================== */
$puedeVerUsuarioDemo = esPropietarioTecnico($conn);
$roles = [];
$sqlRoles = $puedeVerUsuarioDemo
    ? "SELECT id, nombre FROM roles ORDER BY id ASC"
    : ("SELECT id, nombre FROM roles WHERE id <> " . DEMO_ROLE_ID . " ORDER BY id ASC");
$resR = $conn->query($sqlRoles);
if ($resR) {
    $roles = $resR->fetch_all(MYSQLI_ASSOC);
}

/* ==========================================================================
   3. CONSTRUCCIÓN DE CONSULTA CON FILTROS DINÁMICOS
   ========================================================================== */
$whereClauses = ["1=1"];
if (!$puedeVerUsuarioDemo) {
    $whereClauses[] = "u.id <> " . DEMO_USER_ID;
    $whereClauses[] = "COALESCE(u.rol_id, 0) <> " . DEMO_ROLE_ID;
}
$params = [];
$types = "";

if ($buscar !== '') {
    $whereClauses[] = "(u.nombre LIKE ? OR u.email LIKE ? OR r.nombre LIKE ?)";
    $like = "%{$buscar}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

if ($filtroEstado !== 'todos') {
    if ($filtroEstado === 'activos' || $filtroEstado === '1') {
        $whereClauses[] = "u.activo = 1";
    } elseif ($filtroEstado === 'inactivos' || $filtroEstado === '0') {
        $whereClauses[] = "u.activo = 0";
    }
}

if ($filtroRol !== 'todos' && !empty($filtroRol)) {
    $whereClauses[] = "u.rol_id = ?";
    $params[] = (int)$filtroRol;
    $types .= "i";
}

$sqlWhere = " WHERE " . implode(" AND ", $whereClauses);

/* ==========================================================================
   4. TOTAL DE REGISTROS PARA PAGINACIÓN
   ========================================================================== */
$sqlTotal = "SELECT COUNT(*) AS total FROM usuarios u LEFT JOIN roles r ON u.rol_id = r.id" . $sqlWhere;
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
   5. LIMIT SQL Y CONSULTA PRINCIPAL
   ========================================================================== */
$limitSQL = "";
if ($porPagina !== "todos") {
    $inicio = ($pagina - 1) * (int)$porPagina;
    $limitSQL = " LIMIT " . (int)$inicio . ", " . (int)$porPagina;
}

$sqlUsuarios = "
    SELECT 
        u.id,
        u.nombre,
        u.email,
        u.foto_url,
        u.activo,
        u.rol_id,
        COALESCE(r.nombre, 'Sin rol') AS rol_nombre,
        (SELECT COUNT(*) FROM ventas v WHERE v.usuario_id = u.id) AS total_ventas,
        (SELECT COUNT(*) FROM compras c WHERE c.usuario_id = u.id) AS total_compras
    FROM usuarios u
    LEFT JOIN roles r ON u.rol_id = r.id
    $sqlWhere
    ORDER BY u.id DESC
    $limitSQL
";

$stmtUser = $conn->prepare($sqlUsuarios);
if (!empty($params)) {
    $stmtUser->bind_param($types, ...$params);
}
$stmtUser->execute();
$resUsuarios = $stmtUser->get_result();

$idUsuarioSesion = $_SESSION['id_usuario'] ?? $_SESSION['usuario_id'] ?? 0;
?>

<!-- Main Content -->
<main class="pt-24 pb-32 px-8 w-full">
    <div class="w-full space-y-6">

        <!-- ======================= CONTROLES DE BÚSQUEDA, FILTROS Y ACCIONES ======================= -->
        <div class="flex flex-col lg:flex-row items-center justify-between gap-4 frosted-card p-5 rounded-2xl shadow-sm bg-white/60 backdrop-blur-md border border-rose-200/85">

            <!-- Lado Izquierdo: Buscador, Filtro por Estado, Rol y Paginador -->
            <form method="GET" id="form-filtros-usuarios" class="flex flex-col sm:flex-row items-center gap-3 w-full lg:w-auto flex-wrap">

                <!-- Buscador de usuarios -->
                <div class="relative w-full sm:w-72">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">search</span>
                    <input 
                        type="text" 
                        id="buscar-usuario" 
                        name="buscar" 
                        value="<?= htmlspecialchars($buscar) ?>" 
                        placeholder="Buscar usuario o correo..." 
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

                <!-- Filtro por Rol -->
                <select 
                    id="filtro-rol" 
                    name="rol" 
                    onchange="this.form.submit()" 
                    class="w-full sm:w-auto bg-white border border-rose-200 text-sm rounded-xl px-4 pr-10 py-2.5 text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 font-medium cursor-pointer"
                >
                    <option value="todos">Todos los roles</option>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= ($filtroRol == $r['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars(ucfirst($r['nombre'])) ?>
                        </option>
                    <?php endforeach; ?>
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

            <!-- Lado Derecho: Botón Exportar y Botón Registrar Usuario -->
            <div class="flex items-center gap-3 w-full lg:w-auto justify-end">
                <button 
                    type="button" 
                    onclick="exportarUsuariosExcel()" 
                    class="w-full sm:w-auto px-4 py-3 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 font-bold text-sm flex items-center justify-center gap-2 shadow-xs transition-all cursor-pointer active:scale-95"
                >
                    <i class="ph-bold ph-file-xls text-base text-rose-600"></i>
                    <span>Exportar</span>
                </button>

                <button 
                    type="button" 
                    id="abrir-modal-usuario" 
                    class="w-full sm:w-auto px-5 py-3 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-sm flex items-center justify-center gap-2 shadow-md shadow-rose-400/30 transition-all cursor-pointer active:scale-95"
                >
                    <i class="ph-bold ph-user-plus text-base"></i>
                    <span>Registrar Usuario</span>
                </button>
            </div>
        </div>

        <!-- ======================= TABLA DE USUARIOS ESTILO MAISON ROSE ======================= -->
        <div class="frosted-card rounded-2xl overflow-hidden shadow-sm bg-white/70 backdrop-blur-md border border-rose-200/80">
            <div class="overflow-x-auto">
                <table id="tabla-usuarios" class="w-full text-left text-sm">
                    <thead class="bg-rose-100/70 text-rose-900 uppercase font-bold text-xs border-b border-rose-200">
                        <tr>
                            <th class="py-3.5 px-6"># ID</th>
                            <th class="py-3.5 px-6">Foto / Usuario</th>
                            <th class="py-3.5 px-6">Correo Electrónico</th>
                            <th class="py-3.5 px-6 text-center">Rol en Sistema</th>
                            <th class="py-3.5 px-6 text-center">Actividad Comercial</th>
                            <th class="py-3.5 px-6 text-center">Estado</th>
                            <th class="py-3.5 px-6 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="cuerpo-usuarios" class="divide-y divide-rose-100 text-noir">
                        <?php if ($resUsuarios && $resUsuarios->num_rows > 0): ?>
                            <?php while ($u = $resUsuarios->fetch_assoc()): ?>
                                <?php
                                $fotoSrc = '';
                                if (!empty($u['foto_url'])) {
                                    $fotoSrc = (strpos($u['foto_url'], 'http') === 0) 
                                        ? $u['foto_url'] 
                                        : BASE_PATH . '/' . ltrim($u['foto_url'], '/');
                                }
                                $esSesionActual = ($u['id'] == $idUsuarioSesion);
                                $rolLower = strtolower($u['rol_nombre']);
                                ?>
                                <tr 
                                    class="hover:bg-rose-50/40 transition-colors <?= $esSesionActual ? 'bg-rose-50/20' : '' ?>"
                                    data-id="<?= $u['id'] ?>"
                                    data-nombre="<?= htmlspecialchars($u['nombre']) ?>"
                                    data-email="<?= htmlspecialchars($u['email']) ?>"
                                    data-rol-id="<?= $u['rol_id'] ?>"
                                    data-rol-nombre="<?= htmlspecialchars($u['rol_nombre']) ?>"
                                    data-foto="<?= htmlspecialchars($fotoSrc) ?>"
                                    data-estado="<?= $u['activo'] ?>"
                                    data-es-sesion="<?= $esSesionActual ? '1' : '0' ?>"
                                >
                                    <!-- ID -->
                                    <td class="py-4 px-6 font-mono font-bold text-rose-700">
                                        #<?= $u['id'] ?>
                                    </td>

                                    <!-- FOTO Y NOMBRE DE USUARIO -->
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-3.5">
                                            <div class="w-11 h-11 rounded-2xl bg-white border border-rose-200 overflow-hidden shrink-0 flex items-center justify-center shadow-2xs">
                                                <?php if (!empty($fotoSrc)): ?>
                                                    <img src="<?= htmlspecialchars($fotoSrc) ?>" alt="<?= htmlspecialchars($u['nombre']) ?>" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <div class="w-full h-full bg-rose-100 flex items-center justify-center text-rose-600 font-bold text-base uppercase">
                                                        <?= mb_substr($u['nombre'], 0, 1) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <span class="font-bold text-noir text-sm block truncate max-w-[200px]">
                                                        <?= htmlspecialchars($u['nombre']) ?>
                                                    </span>
                                                    <?php if ($esSesionActual): ?>
                                                        <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 border border-rose-200 text-[10px] font-extrabold uppercase tracking-wider">
                                                            Tú
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                <span class="text-[11px] text-zinc-400 block">
                                                    Cuenta del personal
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- CORREO ELECTRÓNICO -->
                                    <td class="py-4 px-6 text-xs text-zinc-700 font-mono">
                                        <div class="flex items-center gap-2">
                                            <i class="ph-bold ph-envelope-simple text-rose-500 text-sm"></i>
                                            <span><?= htmlspecialchars($u['email']) ?></span>
                                        </div>
                                    </td>

                                    <!-- ROL -->
                                    <td class="py-4 px-6 text-center">
                                        <?php if (stripos($rolLower, 'admin') !== false): ?>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold shadow-2xs">
                                                <i class="ph-bold ph-shield-check text-rose-600"></i>
                                                <span><?= htmlspecialchars($u['rol_nombre']) ?></span>
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold shadow-2xs">
                                                <i class="ph-bold ph-identification-card text-amber-600"></i>
                                                <span><?= htmlspecialchars($u['rol_nombre']) ?></span>
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- ACTIVIDAD COMERCIAL (VENTAS / COMPRAS) -->
                                    <td class="py-4 px-6 text-center">
                                        <div class="inline-flex flex-col gap-1 items-center">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-800 border border-rose-200/70 font-extrabold text-[11px] shadow-2xs">
                                                <i class="ph-bold ph-shopping-cart text-rose-600 text-[10px]"></i>
                                                <span><?= intval($u['total_ventas']) ?> ventas</span>
                                            </span>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-zinc-100 text-zinc-700 border border-zinc-200 text-[10px] font-semibold">
                                                <i class="ph-bold ph-receipt text-zinc-500 text-[10px]"></i>
                                                <span><?= intval($u['total_compras']) ?> compras</span>
                                            </span>
                                        </div>
                                    </td>

                                    <!-- ESTADO -->
                                    <td class="py-4 px-6 text-center">
                                        <?php if ($u['activo'] == 1): ?>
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
                                                class="ver-usuario w-9 h-9 rounded-xl bg-white border border-rose-200 text-zinc-700 hover:bg-rose-50 hover:text-rose-700 flex items-center justify-center transition-all shadow-2xs cursor-pointer active:scale-95" 
                                                title="Ver Ficha"
                                            >
                                                <i class="ph-bold ph-eye text-base"></i>
                                            </button>

                                            <!-- Botón Editar -->
                                            <button 
                                                type="button"
                                                class="editar-usuario w-9 h-9 rounded-xl bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 hover:border-rose-300 flex items-center justify-center transition-all shadow-2xs cursor-pointer active:scale-95" 
                                                title="Editar Usuario"
                                            >
                                                <i class="ph-bold ph-pencil-simple text-base"></i>
                                            </button>

                                            <!-- Botón Cambiar Estado / Dar de Baja / Reactivar -->
                                            <?php if (!$esSesionActual): ?>
                                                <button 
                                                    type="button"
                                                    class="eliminar-usuario w-9 h-9 rounded-xl transition-all shadow-2xs flex items-center justify-center cursor-pointer active:scale-95 <?= $u['activo'] == 1 ? 'bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-100' ?>"
                                                    title="<?= $u['activo'] == 1 ? 'Dar de baja' : 'Reactivar' ?>"
                                                >
                                                    <i class="ph-bold <?= $u['activo'] == 1 ? 'ph-trash' : 'ph-arrow-counter-clockwise' ?> text-base"></i>
                                                </button>
                                            <?php else: ?>
                                                <button 
                                                    type="button"
                                                    disabled
                                                    class="w-9 h-9 rounded-xl bg-zinc-100 border border-zinc-200 text-zinc-400 flex items-center justify-center cursor-not-allowed opacity-60"
                                                    title="No puedes desactivar tu propia cuenta activa"
                                                >
                                                    <i class="ph-bold ph-lock-simple text-base"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="py-16 text-center">
                                    <div class="flex flex-col items-center justify-center gap-2 text-zinc-400">
                                        <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-400 flex items-center justify-center text-2xl">
                                            <i class="ph-bold ph-users"></i>
                                        </div>
                                        <p class="font-bold text-sm text-zinc-600">No se encontraron usuarios registrados</p>
                                        <p class="text-xs text-zinc-400 max-w-sm">Intenta ajustar el término de búsqueda o cambia los filtros de rol y estado.</p>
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
                    Mostrando <span class="font-bold text-rose-700"><?= $inicioMostrado ?></span> - <span class="font-bold text-rose-700"><?= $finMostrado ?></span> de <span class="font-bold text-noir"><?= $totalRegistros ?></span> usuarios
                </div>

                <!-- Botones de Paginación -->
                <?php if ($porPagina !== "todos" && $totalPaginas >= 1): ?>
                    <?php
                    $queryParameters = "&mostrar=" . urlencode($porPagina);
                    if ($filtroEstado !== 'todos') $queryParameters .= "&estado=" . urlencode($filtroEstado);
                    if ($filtroRol !== 'todos') $queryParameters .= "&rol=" . urlencode($filtroRol);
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
     MODAL 1: REGISTRAR NUEVO USUARIO (DISEÑO MAISON ROSE)
     ========================================================================== -->
<div id="modal-usuario" class="hidden fixed inset-0 z-[99] items-center justify-center p-4 bg-noir/60 backdrop-blur-sm transition-all duration-300">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-lg w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[92vh]">

        <!-- Header -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-5 bg-rose-50/40 shrink-0">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center text-xl shadow-xs">
                    <i class="ph-bold ph-user-plus"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-lg text-noir leading-tight">Registrar Nuevo Usuario</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">Crea una cuenta con permisos para el personal</p>
                </div>
            </div>
            <button id="cerrar-modal-usuario-x" type="button" class="w-9 h-9 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-lg"></i>
            </button>
        </div>

        <!-- Formulario -->
        <form id="form-usuario" class="flex-1 overflow-y-auto px-6 py-6 space-y-4 text-xs" enctype="multipart/form-data">
            
            <!-- Selector de Avatar/Foto -->
            <div class="flex items-center gap-4 p-3.5 bg-rose-50/40 border border-rose-200/80 rounded-2xl">
                <div id="crear-avatar-container" class="w-16 h-16 rounded-2xl bg-white border border-rose-200 flex items-center justify-center overflow-hidden shrink-0 shadow-2xs relative cursor-pointer group">
                    <img id="crear-preview-foto" src="" class="hidden w-full h-full object-cover">
                    <i id="crear-icono-foto" class="ph-bold ph-camera text-2xl text-rose-400 group-hover:text-rose-600 transition"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1">
                        Foto de Perfil (Opcional)
                    </label>
                    <input type="file" id="crear-foto-input" name="foto" accept="image/*" class="hidden">
                    <button type="button" id="btn-seleccionar-foto-crear" class="px-3 py-1.5 bg-white border border-rose-200 hover:bg-rose-50 text-rose-700 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer">
                        Subir foto...
                    </button>
                    <span class="text-[10px] text-zinc-400 block mt-1">Formatos JPG, PNG, WEBP</span>
                </div>
            </div>

            <!-- Nombre Completo -->
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Nombre Completo <span class="text-rose-600">*</span>
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">person</span>
                    <input 
                        type="text" 
                        id="crear-nombre" 
                        name="nombre" 
                        placeholder="Ej. Enmanuel Ramos" 
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                        required
                    >
                </div>
            </div>

            <!-- Correo Electrónico -->
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Correo Electrónico <span class="text-rose-600">*</span>
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">mail</span>
                    <input 
                        type="email" 
                        id="crear-email" 
                        name="email" 
                        placeholder="ejemplo@garagon.com" 
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                        required
                    >
                </div>
            </div>

            <!-- Contraseñas Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                        Contraseña <span class="text-rose-600">*</span>
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">lock</span>
                        <input 
                            type="password" 
                            id="crear-password" 
                            name="password" 
                            placeholder="••••••••" 
                            class="w-full pl-10 pr-10 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                            required
                        >
                        <button type="button" id="toggle-crear-pass" class="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-rose-600 cursor-pointer">
                            <i class="ph-bold ph-eye text-base"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                        Confirmar Contraseña <span class="text-rose-600">*</span>
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">lock_reset</span>
                        <input 
                            type="password" 
                            id="crear-confirmar-password" 
                            placeholder="••••••••" 
                            class="w-full pl-10 pr-10 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                            required
                        >
                        <button type="button" id="toggle-crear-confirm-pass" class="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-rose-600 cursor-pointer">
                            <i class="ph-bold ph-eye text-base"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Rol del Usuario -->
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Rol y Permisos en el Sistema <span class="text-rose-600">*</span>
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">badge</span>
                    <select 
                        id="crear-rol" 
                        name="rol_id" 
                        class="w-full pl-10 pr-10 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer font-medium"
                        required
                    >
                        <option value="">Seleccione un rol...</option>
                        <?php foreach ($roles as $rol): ?>
                            <option value="<?= $rol['id'] ?>">
                                <?= htmlspecialchars(ucfirst($rol['nombre'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </form>

        <!-- Botones de Acción -->
        <div class="px-6 py-4 bg-rose-50/50 border-t border-rose-100 flex items-center gap-3 shrink-0">
            <button 
                type="button" 
                id="guardar-usuario" 
                class="flex-1 py-3.5 px-5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold text-xs uppercase tracking-wider shadow-md shadow-rose-400/30 transition-all cursor-pointer flex items-center justify-center gap-2 active:scale-95"
            >
                <i class="ph-bold ph-check text-base"></i>
                <span>Guardar Usuario</span>
            </button>

            <button 
                type="button" 
                id="cancelar-modal-usuario" 
                class="py-3.5 px-6 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-xl font-bold text-xs uppercase tracking-wider transition-all cursor-pointer"
            >
                Cancelar
            </button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     MODAL 2: EDITAR USUARIO (DISEÑO MAISON ROSE)
     ========================================================================== -->
<div id="modal-editar-usuario" class="hidden fixed inset-0 z-[99] items-center justify-center p-4 bg-noir/60 backdrop-blur-sm transition-all duration-300">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-lg w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[92vh]">

        <input type="hidden" id="editar-id" name="id">

        <!-- Header -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-5 bg-rose-50/40 shrink-0">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center text-xl shadow-xs">
                    <i class="ph-bold ph-note-pencil"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-lg text-noir leading-tight">Modificar Usuario</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">Actualiza datos personales, rol o credenciales</p>
                </div>
            </div>
            <button id="cerrar-modal-editar-x" type="button" class="w-9 h-9 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-lg"></i>
            </button>
        </div>

        <!-- Formulario -->
        <form id="form-editar-usuario" class="flex-1 overflow-y-auto px-6 py-6 space-y-4 text-xs" enctype="multipart/form-data">
            
            <!-- Selector de Avatar/Foto -->
            <div class="flex items-center gap-4 p-3.5 bg-rose-50/40 border border-rose-200/80 rounded-2xl">
                <div id="editar-avatar-container" class="w-16 h-16 rounded-2xl bg-white border border-rose-200 flex items-center justify-center overflow-hidden shrink-0 shadow-2xs relative cursor-pointer group">
                    <img id="editar-preview-foto" src="" class="w-full h-full object-cover">
                    <i id="editar-icono-foto" class="hidden ph-bold ph-camera text-2xl text-rose-400 group-hover:text-rose-600 transition"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1">
                        Foto de Perfil
                    </label>
                    <input type="file" id="editar-foto-input" name="foto" accept="image/*" class="hidden">
                    <button type="button" id="btn-seleccionar-foto-editar" class="px-3 py-1.5 bg-white border border-rose-200 hover:bg-rose-50 text-rose-700 rounded-lg text-xs font-bold transition shadow-xs cursor-pointer">
                        Cambiar foto...
                    </button>
                    <span class="text-[10px] text-zinc-400 block mt-1">Selecciona para reemplazar la foto actual</span>
                </div>
            </div>

            <!-- Nombre Completo -->
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Nombre Completo <span class="text-rose-600">*</span>
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">person</span>
                    <input 
                        type="text" 
                        id="editar-nombre" 
                        name="nombre" 
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                        required
                    >
                </div>
            </div>

            <!-- Correo Electrónico -->
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Correo Electrónico <span class="text-rose-600">*</span>
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">mail</span>
                    <input 
                        type="email" 
                        id="editar-email" 
                        name="email" 
                        class="w-full pl-10 pr-4 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                        required
                    >
                </div>
            </div>

            <!-- Nueva Contraseña (Opcional) -->
            <div class="p-3.5 bg-rose-50/40 border border-rose-200/80 rounded-2xl space-y-3">
                <span class="block text-[11px] font-bold text-rose-900 uppercase tracking-wider">
                    Cambiar Contraseña (Dejar vacío para conservar actual)
                </span>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">lock</span>
                            <input 
                                type="password" 
                                id="editar-password" 
                                name="password" 
                                placeholder="Nueva clave" 
                                class="w-full pl-10 pr-10 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                            >
                            <button type="button" id="toggle-editar-pass" class="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-rose-600 cursor-pointer">
                                <i class="ph-bold ph-eye text-base"></i>
                            </button>
                        </div>
                    </div>

                    <div>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">lock_reset</span>
                            <input 
                                type="password" 
                                id="editar-confirmar-password" 
                                placeholder="Confirmar nueva clave" 
                                class="w-full pl-10 pr-10 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir placeholder:text-zinc-400 focus:outline-none focus:ring-2 focus:ring-rose-400"
                            >
                            <button type="button" id="toggle-editar-confirm-pass" class="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-rose-600 cursor-pointer">
                                <i class="ph-bold ph-eye text-base"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rol del Usuario -->
            <div>
                <label class="block font-bold text-rose-900 uppercase tracking-wider text-[11px] mb-1.5">
                    Rol y Permisos en el Sistema <span class="text-rose-600">*</span>
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-base">badge</span>
                    <select 
                        id="editar-rol" 
                        name="rol_id" 
                        class="w-full pl-10 pr-10 py-2.5 bg-white border border-rose-200 rounded-xl text-sm text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer font-medium"
                        required
                    >
                        <?php foreach ($roles as $rol): ?>
                            <option value="<?= $rol['id'] ?>">
                                <?= htmlspecialchars(ucfirst($rol['nombre'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </form>

        <!-- Botones de Acción -->
        <div class="px-6 py-4 bg-rose-50/50 border-t border-rose-100 flex items-center gap-3 shrink-0">
            <button 
                type="button" 
                id="actualizar-usuario" 
                class="flex-1 py-3.5 px-5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl font-bold text-xs uppercase tracking-wider shadow-md shadow-rose-400/30 transition-all cursor-pointer flex items-center justify-center gap-2 active:scale-95"
            >
                <i class="ph-bold ph-floppy-disk text-base"></i>
                <span>Actualizar Usuario</span>
            </button>

            <button 
                type="button" 
                id="cancelar-modal-editar-usuario" 
                class="py-3.5 px-6 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-xl font-bold text-xs uppercase tracking-wider transition-all cursor-pointer"
            >
                Cancelar
            </button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     MODAL 3: VER FICHA DE USUARIO (DISEÑO MAISON ROSE)
     ========================================================================== -->
<div id="modal-ver-usuario" class="hidden fixed inset-0 z-[99] items-center justify-center p-4 bg-noir/60 backdrop-blur-sm transition-all duration-300">
    <div class="bg-white border border-rose-200 rounded-3xl max-w-md w-full shadow-2xl overflow-hidden animate-slide-up flex flex-col max-h-[90vh]">

        <!-- Header -->
        <div class="flex items-center justify-between border-b border-rose-100 px-6 py-5 bg-rose-50/40 shrink-0">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 border border-rose-200 flex items-center justify-center text-xl shadow-xs">
                    <i class="ph-bold ph-user"></i>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-lg text-noir leading-tight">Ficha del Usuario</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">Información de la cuenta y permisos de acceso</p>
                </div>
            </div>
            <button id="cerrar-modal-ver-x" type="button" class="w-9 h-9 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-lg"></i>
            </button>
        </div>

        <!-- Contenido -->
        <div class="flex-1 overflow-y-auto px-6 py-6 space-y-5 text-xs">

            <!-- Banner / Avatar -->
            <div class="flex items-center gap-4 p-4 rounded-2xl bg-rose-50/50 border border-rose-200/80">
                <div class="w-16 h-16 rounded-2xl bg-white border border-rose-200 flex items-center justify-center overflow-hidden shrink-0 shadow-xs">
                    <img id="ver-usuario-foto" src="" class="w-full h-full object-cover">
                    <span id="ver-usuario-inicial" class="font-serif font-bold text-2xl text-rose-600 uppercase"></span>
                </div>
                <div class="min-w-0">
                    <h4 id="ver-usuario-nombre" class="font-bold text-base text-noir leading-tight truncate"></h4>
                    <span id="ver-usuario-rol" class="text-xs text-zinc-500 block mt-0.5 font-medium"></span>
                    <span id="ver-usuario-estado-badge" class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold"></span>
                </div>
            </div>

            <!-- Datos de Cuenta Grid -->
            <div class="space-y-3">
                <div class="p-3.5 bg-white border border-rose-200/70 rounded-xl">
                    <span class="block text-[10px] font-bold text-rose-900 uppercase tracking-wider mb-1">Correo Electrónico</span>
                    <span id="ver-usuario-email" class="text-xs font-semibold text-zinc-800 font-mono"></span>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="p-3 bg-white border border-rose-200/70 rounded-xl">
                        <span class="block text-[10px] font-bold text-rose-900 uppercase tracking-wider mb-0.5">Ventas Emitidas</span>
                        <span id="ver-usuario-ventas" class="text-sm font-extrabold text-rose-700"></span>
                    </div>

                    <div class="p-3 bg-white border border-rose-200/70 rounded-xl">
                        <span class="block text-[10px] font-bold text-rose-900 uppercase tracking-wider mb-0.5">Compras Registradas</span>
                        <span id="ver-usuario-compras" class="text-sm font-extrabold text-zinc-800"></span>
                    </div>
                </div>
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
<script src="../../assets/js/usuarios.js?v=<?= time(); ?>"></script>

<?php include 'includes/footer.php'; ?>
