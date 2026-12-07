<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';

// Conexión a la base de datos
require_once __DIR__ . '/../../config/conexion.php';

// 1. Proveedores para el modal (Asegúrate de que no tenga espacios raros al copiar)
$queryProveedores = "SELECT id, nombre, contacto_nombre FROM proveedores ORDER BY nombre ASC";
$resProveedores = $conn->query($queryProveedores);

// 2. Filtros dinámicos por URL (Buscador, Estados y Fechas)
$where = [];

// A) Filtro por Buscador (N° Orden, N° Factura o Proveedor)
if (!empty($_GET['buscar'])) {
  $buscar = $conn->real_escape_string(trim($_GET['buscar']));
  $where[] = "(c.numero_orden LIKE '%$buscar%' OR c.numero_factura_proveedor LIKE '%$buscar%' OR pr.nombre LIKE '%$buscar%')";
}

// B) Filtro por Estado (Pendientes, Recibidos, Cancelados)
if (isset($_GET['estado']) && !empty($_GET['estado']) && $_GET['estado'] !== 'todos') {
  $estadoFiltro = trim($_GET['estado']);
  if ($estadoFiltro === 'pendientes') {
    $where[] = "c.status = 'PENDIENTE'";
  } elseif ($estadoFiltro === 'recibidos') {
    $where[] = "c.status = 'RECIBIDO'";
  } elseif ($estadoFiltro === 'cancelados') {
    $where[] = "c.status = 'CANCELADO'";
  }
}

// C) Filtro por Proveedor
if (!empty($_GET['proveedor'])) {
  $provFiltro = intval($_GET['proveedor']);
  if ($provFiltro > 0) {
    $where[] = "c.proveedor_id = $provFiltro";
  }
}

// D) Filtro por Fecha Única (Actualizado al campo único que acordamos)
if (!empty($_GET['fecha'])) {
  $fechaSeleccionada = $conn->real_escape_string($_GET['fecha']);
  $where[] = "DATE(c.fecha) = '$fechaSeleccionada'";
}

$whereSQL = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// E) Parámetros de paginación (5, 10, 50, 100, todos)
$porPagina = isset($_GET['mostrar']) ? $_GET['mostrar'] : 10;
if ($porPagina !== 'todos' && !in_array((int)$porPagina, [5, 10, 50, 100])) {
  $porPagina = 10;
}
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina < 1) {
  $pagina = 1;
}

// Total de registros para paginación
$sqlTotalCompras = "SELECT COUNT(*) AS total FROM compras c LEFT JOIN proveedores pr ON c.proveedor_id = pr.id $whereSQL";
$resTotalCompras = $conn->query($sqlTotalCompras);
$totalRegistros = $resTotalCompras ? (int)$resTotalCompras->fetch_assoc()['total'] : 0;

$totalPaginas = ($porPagina === "todos") ? 1 : (int)ceil($totalRegistros / (int)$porPagina);
if ($totalPaginas < 1) {
  $totalPaginas = 1;
}
if ($pagina > $totalPaginas) {
  $pagina = $totalPaginas;
}

$limitSQL = "";
if ($porPagina !== "todos") {
  $inicio = ($pagina - 1) * (int)$porPagina;
  $limitSQL = "LIMIT " . (int)$inicio . ", " . (int)$porPagina;
}

// 3. Consulta principal de compras
$queryCompras = "
    SELECT 
        c.id,
        c.numero_orden,
        c.numero_factura_proveedor,
        c.proveedor_id,
        c.fecha,
        c.status,
        c.total,
        c.notas,
        COALESCE(pr.nombre, 'Sin Proveedor') AS nombre_proveedor,
        (
            SELECT GROUP_CONCAT(DISTINCT 
                CASE 
                    WHEN dc.variante_id IS NOT NULL AND vp.id IS NOT NULL 
                    THEN vp.nombre_variante
                    ELSE p.nombre 
                END 
                SEPARATOR ', ')
            FROM detalle_compras dc
            INNER JOIN productos p ON dc.producto_id = p.id
            LEFT JOIN variantes_producto vp ON dc.variante_id = vp.id
            WHERE dc.compra_id = c.id
        ) AS productos_comprados
    FROM compras c
    LEFT JOIN proveedores pr ON c.proveedor_id = pr.id
    $whereSQL
    ORDER BY c.id DESC
    $limitSQL
";

$resCompras = $conn->query($queryCompras);

if (!$resCompras) {
  die("<div class='p-4 bg-red-100 text-red-700 font-bold'>Error MySQL: " . $conn->error . "</div>");
}
?>

<!-- Main Content -->
<main class="pt-24 pb-32 px-8 w-full">
  <div class="w-full space-y-6">

    <!-- ======================= CONTROLES DE BÚSQUEDA, FILTROS Y ACCIONES ======================= -->
    <div class="flex flex-col xl:flex-row items-center justify-between gap-3 frosted-card p-4 rounded-2xl shadow-sm bg-white/60 backdrop-blur-md border border-rose-200/85">

      <!-- Lado Izquierdo: Buscador, Proveedor, Estado, Fecha y Paginación en una sola fila -->
      <form method="GET" class="flex flex-wrap lg:flex-nowrap items-center gap-2.5 w-full xl:w-auto flex-1 min-w-0">

        <!-- Buscador -->
        <div class="relative w-full sm:w-56 md:w-64 shrink-0">
          <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400 text-[18px]">search</span>
          <input type="text" id="buscar-compras" name="buscar" value="<?= htmlspecialchars($_GET['buscar'] ?? '') ?>" placeholder="Buscar por #Factura o Proveedor..." class="w-full h-10 pl-9 pr-3 bg-white border border-rose-200 rounded-xl text-xs font-medium text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
        </div>

        <!-- Filtro por Proveedor -->
        <select name="proveedor" onchange="this.form.submit()" class="w-full sm:w-auto max-w-[190px] h-10 truncate bg-white border border-rose-200 text-xs rounded-xl px-3.5 pr-8 text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 font-semibold cursor-pointer shrink-0">
          <option value="">Todos los proveedores</option>
          <?php
          if ($resProveedores) {
            $resProveedores->data_seek(0);
            while ($prov = $resProveedores->fetch_assoc()):
          ?>
              <option value="<?= $prov['id'] ?>" <?= (isset($_GET['proveedor']) && $_GET['proveedor'] == $prov['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($prov['nombre']) ?>
              </option>
          <?php
            endwhile;
          }
          ?>
        </select>

        <!-- Filtro por Estado -->
        <select name="estado" onchange="this.form.submit()" class="w-full sm:w-auto h-10 bg-white border border-rose-200 text-xs rounded-xl px-3.5 pr-8 text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 font-semibold cursor-pointer whitespace-nowrap shrink-0">
          <option value="todos" <?= (!isset($_GET['estado']) || $_GET['estado'] === 'todos') ? 'selected' : '' ?>>Todos los estados</option>
          <option value="pendientes" <?= (isset($_GET['estado']) && $_GET['estado'] === 'pendientes') ? 'selected' : '' ?>>Pendientes</option>
          <option value="recibidos" <?= (isset($_GET['estado']) && $_GET['estado'] === 'recibidos') ? 'selected' : '' ?>>Recibidos</option>
          <option value="cancelados" <?= (isset($_GET['estado']) && $_GET['estado'] === 'cancelados') ? 'selected' : '' ?>>Cancelados</option>
        </select>

        <!-- Filtro por Fecha Única -->
        <div class="flex items-center gap-1.5 h-10 bg-white border border-rose-200 px-3 rounded-xl w-full sm:w-auto shrink-0">
          <span class="material-symbols-outlined text-zinc-400 text-[16px]">calendar_today</span>
          <input type="date" name="fecha" value="<?= htmlspecialchars($_GET['fecha'] ?? '') ?>" onchange="this.form.submit()" class="bg-transparent text-xs text-noir focus:outline-none font-semibold cursor-pointer" title="Filtrar por fecha">
          <?php if (!empty($_GET['fecha']) || !empty($_GET['proveedor']) || (!empty($_GET['estado']) && $_GET['estado'] !== 'todos') || !empty($_GET['buscar'])): ?>
            <a href="compras.php" class="text-rose-500 hover:text-rose-700 text-xs font-bold ml-0.5" title="Limpiar filtros">✕</a>
          <?php endif; ?>
        </div>

        <!-- Selector de filas por página (a la par de la fecha) -->
        <div class="flex items-center gap-1.5 h-10 bg-white border border-rose-200 px-3.5 rounded-xl text-xs font-bold text-zinc-700 whitespace-nowrap shrink-0">
          <span>Mostrar:</span>
          <select name="mostrar" onchange="this.form.submit()" class="bg-rose-50/60 border border-rose-200 rounded-lg px-2 py-1 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer font-bold">
            <option value="5" <?= ($porPagina == 5) ? 'selected' : '' ?>>5</option>
            <option value="10" <?= ($porPagina == 10) ? 'selected' : '' ?>>10</option>
            <option value="50" <?= ($porPagina == 50) ? 'selected' : '' ?>>50</option>
            <option value="100" <?= ($porPagina == 100) ? 'selected' : '' ?>>100</option>
            <option value="todos" <?= ($porPagina === 'todos') ? 'selected' : '' ?>>Todos</option>
          </select>
          <span>x página</span>
        </div>

      </form>

      <!-- Lado Derecho: Botón Exportar y Botón Nueva Orden (misma altura h-10) -->
      <div class="flex items-center gap-2.5 w-full xl:w-auto justify-end shrink-0">
        <button type="button" id="btn-exportar-compras" onclick="exportarComprasExcel()" class="h-10 px-4 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 font-bold text-xs flex items-center justify-center gap-1.5 shadow-xs transition-all cursor-pointer whitespace-nowrap shrink-0">
          <i class="ph-bold ph-file-xls text-base text-rose-600"></i> Exportar
        </button>
        <button
          id="abrir-modal-compra"
          class="h-10 px-4 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs flex items-center justify-center gap-1.5 shadow-md shadow-rose-400/30 transition-all cursor-pointer whitespace-nowrap shrink-0">
          <span class="material-symbols-outlined text-[18px]">add</span>
          Nueva Orden de Compra
        </button>
      </div>
    </div>

    <!-- ======================= CONTENEDOR UNIFICADO: TARJETAS DE COMPRAS + PAGINACIÓN ======================= -->
    <div class="frosted-card rounded-2xl overflow-visible shadow-sm bg-white/70 backdrop-blur-md border border-rose-200/80">

      <!-- Grid de Tarjetas de Facturas de Compra -->
      <div class="p-5">
        <section id="contenedor-tarjetas-compras" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">

          <?php if ($resCompras && $resCompras->num_rows > 0): ?>
            <?php while ($compra = $resCompras->fetch_assoc()): ?>
              <?php
              $fechaFormateada = !empty($compra['fecha']) ? date("d M Y", strtotime($compra['fecha'])) : 'S/F';
              $estado = strtoupper(trim($compra['status'] ?? 'PENDIENTE'));
              $badgeClase = "bg-amber-50 text-amber-700 border border-amber-200/80";
              $dotClase = "bg-amber-500";

              if ($estado === 'EN TRANSITO' || $estado === 'EN TRÁNSITO') {
                $badgeClase = "bg-amber-50 text-amber-700 border border-amber-200/80";
                $dotClase = "bg-amber-500";
              } elseif ($estado === 'RECIBIDO' || $estado === 'COMPLETADO') {
                $badgeClase = "bg-emerald-50 text-emerald-700 border border-emerald-200/80 font-bold";
                $dotClase = "bg-emerald-500";
              } elseif ($estado === 'CANCELADO') {
                $badgeClase = "bg-red-50 text-red-700 border border-red-200/80 font-bold";
                $dotClase = "bg-red-500";
              }

              $productosTexto = !empty($compra['productos_comprados']) ? $compra['productos_comprados'] : 'Sin productos asignados';
              $esFinalizable = in_array($estado, ['PENDIENTE', 'EN TRANSITO', 'EN TRÁNSITO']);

              $numOrden = strtolower(trim($compra['numero_orden'] ?? ''));
              $numFactura = strtolower(trim($compra['numero_factura_proveedor'] ?? ''));
              $nomProveedor = strtolower(trim($compra['nombre_proveedor'] ?? ''));
              ?>

              <!-- Card Individual Estilo Maison Rose -->
              <div onclick="verDetalleCompra(<?= $compra['id'] ?>)"
                class="tarjeta-compra-item cursor-pointer relative p-4 rounded-2xl flex flex-col justify-between gap-3.5 shadow-xs hover:shadow-lg hover:shadow-rose-200/40 hover:-translate-y-0.5 transition-all duration-300 border border-rose-200/90 hover:border-rose-300 bg-white group"
                data-orden="<?= htmlspecialchars($numOrden) ?>"
                data-factura="<?= htmlspecialchars($numFactura) ?>"
                data-proveedor="<?= htmlspecialchars($nomProveedor) ?>">

                <!-- Header: Icono + N° Orden, Estado y Menú 3 Puntos -->
                <div class="flex justify-between items-center gap-2" onclick="event.stopPropagation()">
                  <div class="flex items-center gap-2 min-w-0 flex-1">
                    <div class="w-8 h-8 rounded-xl bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center shrink-0 group-hover:bg-rose-600 group-hover:text-white transition-colors">
                      <span class="material-symbols-outlined text-[17px]">receipt_long</span>
                    </div>
                    <span class="text-rose-800 font-mono font-bold text-xs tracking-wider truncate" title="<?= htmlspecialchars($compra['numero_orden'] ?? '') ?>">
                      #<?= htmlspecialchars($compra['numero_orden'] ?? 'S/N') ?>
                    </span>
                  </div>

                  <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full <?= $badgeClase ?> text-[10px] uppercase font-bold whitespace-nowrap shadow-2xs">
                    <span class="w-1.5 h-1.5 rounded-full <?= $dotClase ?>"></span>
                    <?= htmlspecialchars($compra['status'] ?? 'PENDIENTE') ?>
                  </span>

                  <!-- Botón de 3 Puntos -->
                  <div class="relative dropdown-compra-wrapper">
                    <button
                      type="button"
                      onclick="toggleMenuCard(event, <?= $compra['id'] ?>)"
                      class="w-7 h-7 flex items-center justify-center rounded-xl text-zinc-400 hover:text-rose-700 hover:bg-rose-50 active:scale-90 transition-all cursor-pointer"
                      title="Opciones">
                      <span class="material-symbols-outlined text-[18px]">more_vert</span>
                    </button>

                    <!-- Menú Flotante de Acciones -->
                    <div
                      id="menu-card-<?= $compra['id'] ?>"
                      class="hidden menu-card-flotante absolute right-0 top-8 z-50 bg-white border border-rose-200 shadow-xl rounded-2xl py-1.5 w-48 animate-fade-in text-left text-xs">

                      <button
                        type="button"
                        onclick="verDetalleCompra(<?= $compra['id'] ?>)"
                        class="w-full px-3.5 py-2 text-left font-semibold text-noir hover:bg-rose-50 flex items-center gap-2 transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[16px] text-rose-600">visibility</span>
                        <span>Ver Factura / Detalle</span>
                      </button>

                      <?php if ($esFinalizable): ?>
                        <div class="my-1 border-t border-rose-100"></div>

                        <button
                          type="button"
                          onclick="cambiarEstadoCompra(<?= $compra['id'] ?>, 'RECIBIDO', '<?= htmlspecialchars($compra['numero_orden']) ?>')"
                          class="w-full px-3.5 py-2 text-left font-semibold text-emerald-700 hover:bg-emerald-50 flex items-center gap-2 transition-colors cursor-pointer">
                          <span class="material-symbols-outlined text-[16px] text-emerald-600">check_circle</span>
                          <span>Finalizar Compra</span>
                        </button>

                        <button
                          type="button"
                          onclick="cambiarEstadoCompra(<?= $compra['id'] ?>, 'CANCELADO', '<?= htmlspecialchars($compra['numero_orden']) ?>')"
                          class="w-full px-3.5 py-2 text-left font-semibold text-red-600 hover:bg-red-50 flex items-center gap-2 transition-colors cursor-pointer">
                          <span class="material-symbols-outlined text-[16px] text-red-500">cancel</span>
                          <span>Cancelar Compra</span>
                        </button>
                      <?php endif; ?>

                    </div>
                  </div>
                </div>

                <!-- Info Proveedor y Productos -->
                <div class="space-y-2">
                  <div class="flex items-center justify-between gap-2 text-[11px]">
                    <span class="font-bold text-rose-800 uppercase tracking-wider truncate flex items-center gap-1">
                      <span class="material-symbols-outlined text-[14px] text-rose-500">storefront</span>
                      <?= htmlspecialchars($compra['nombre_proveedor']) ?>
                    </span>
                    <?php if (!empty($compra['numero_factura_proveedor'])): ?>
                      <span class="px-2 py-0.5 rounded-md bg-zinc-100 text-zinc-600 font-semibold text-[10px] shrink-0">
                        Fac: <?= htmlspecialchars($compra['numero_factura_proveedor']) ?>
                      </span>
                    <?php elseif (!empty($compra['proveedor_id']) && intval($compra['proveedor_id']) === 1): ?>
                      <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200/80 font-semibold text-[10px] shrink-0">
                        Surtido Interno
                      </span>
                    <?php endif; ?>
                  </div>

                  <div class="bg-rose-50/45 border border-rose-100/90 rounded-xl p-2.5">
                    <p class="text-[9px] font-bold uppercase tracking-wider text-rose-400 mb-0.5">Perfumes adquiridos</p>
                    <h3 class="text-xs font-bold text-noir line-clamp-2 group-hover:text-rose-700 transition-colors" title="<?= htmlspecialchars($productosTexto) ?>">
                      <?= htmlspecialchars($productosTexto) ?>
                    </h3>
                  </div>
                </div>

                <!-- Footer: Fecha y Total -->
                <div class="flex items-center justify-between gap-2 border-t border-rose-100 pt-2.5 mt-auto text-xs">
                  <div class="flex items-center gap-1.5 text-zinc-500">
                    <span class="material-symbols-outlined text-[15px] text-rose-400">calendar_today</span>
                    <div>
                      <p class="text-[9px] uppercase font-bold text-zinc-400 leading-none">Fecha</p>
                      <p class="font-semibold text-zinc-700 text-[11px] mt-0.5"><?= $fechaFormateada ?></p>
                    </div>
                  </div>
                  <div class="text-right">
                    <p class="text-[9px] uppercase font-bold text-zinc-400 leading-none">Total Orden</p>
                    <p class="font-extrabold text-rose-700 text-sm mt-0.5">C$ <?= number_format((float)($compra['total'] ?? 0), 2) ?></p>
                  </div>
                </div>

              </div>

            <?php endwhile; ?>
          <?php else: ?>
            <div class="col-span-full py-16 flex flex-col items-center justify-center text-center">
              <span class="material-symbols-outlined text-rose-300 text-5xl mb-2">receipt_long</span>
              <h3 class="text-sm font-bold text-noir">No hay órdenes de compra registradas</h3>
              <p class="text-xs text-zinc-500 mt-1">Registra una nueva compra desde el botón superior.</p>
            </div>
          <?php endif; ?>

          <!-- Mensaje flotante cuando no hay resultados en la búsqueda -->
          <div id="mensaje-sin-resultados-busqueda" class="hidden col-span-full py-12 flex flex-col items-center justify-center text-center">
            <span class="material-symbols-outlined text-rose-300 text-4xl mb-1">search_off</span>
            <p class="text-sm font-bold text-noir">No se encontraron resultados</p>
            <p class="text-xs text-zinc-500">Ninguna compra coincide con ese número de factura o proveedor.</p>
          </div>

        </section>
      </div>

      <!-- ======================= BARRA DE PAGINACIÓN INFERIOR (DENTRO DEL MISMO CONTENEDOR) ======================= -->
      <div class="px-6 py-4 bg-rose-50/30 border-t border-rose-100 rounded-b-2xl flex flex-col sm:flex-row items-center justify-between gap-4">

        <?php
        $inicioMostrado = ($totalRegistros === 0) ? 0 : (($porPagina === "todos") ? 1 : (($pagina - 1) * (int)$porPagina) + 1);
        $finMostrado = ($porPagina === "todos") ? $totalRegistros : min($pagina * (int)$porPagina, $totalRegistros);
        ?>
        <div class="text-xs font-semibold text-zinc-600">
          Mostrando <span class="font-bold text-noir"><?= $inicioMostrado ?></span> - <span class="font-bold text-noir"><?= $finMostrado ?></span> de <span class="font-bold text-noir"><?= $totalRegistros ?></span> registros
        </div>

        <!-- Botones de Paginación (Modificado para mostrarse si totalPaginas >= 1) -->
        <?php if ($porPagina !== "todos" && $totalPaginas >= 1): ?>
          <?php
          $queryParameters = "&mostrar=" . urlencode($porPagina);
          if (!empty($_GET['buscar'])) $queryParameters .= "&buscar=" . urlencode($_GET['buscar']);
          if (!empty($_GET['proveedor'])) $queryParameters .= "&proveedor=" . urlencode($_GET['proveedor']);
          if (!empty($_GET['estado']) && $_GET['estado'] !== 'todos') $queryParameters .= "&estado=" . urlencode($_GET['estado']);
          if (!empty($_GET['fecha'])) $queryParameters .= "&fecha=" . urlencode($_GET['fecha']);
          ?>
          <div class="flex items-center gap-1.5">
            <?php if ($pagina > 1): ?>
              <a href="?pagina=<?= $pagina - 1 ?><?= $queryParameters ?>" class="px-3.5 py-2 border border-rose-200 rounded-xl bg-white text-xs font-bold hover:bg-rose-50 text-noir shadow-xs">
                ←
              </a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
              <a href="?pagina=<?= $i ?><?= $queryParameters ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold transition shadow-xs <?= $i == $pagina ? 'bg-rose-600 text-white shadow-md shadow-rose-600/20' : 'border border-rose-200 bg-white hover:bg-rose-50 text-rose-900' ?>">
                <?= $i ?>
              </a>
            <?php endfor; ?>

            <?php if ($pagina < $totalPaginas): ?>
              <a href="?pagina=<?= $pagina + 1 ?><?= $queryParameters ?>" class="px-3.5 py-2 border border-rose-200 rounded-xl bg-white text-xs font-bold hover:bg-rose-50 text-noir shadow-xs">
                →
              </a>
            <?php endif; ?>
          </div>
        <?php endif; ?>

      </div>

    </div>

  </div>
</main>






<!-- =========================================================
     MODAL - REALIZAR COMPRA A PROVEEDOR (ESTILO MAISON ROSE)
========================================================= -->
<div id="modal-compra-proveedor" class="hidden z-[999] fixed inset-0 justify-center items-center p-3 sm:p-4 bg-noir/60 backdrop-blur-sm">

  <!-- BACKDROP -->
  <div id="cerrar-modal-compra-fondo" class="absolute inset-0"></div>

  <!-- MODAL CONTAINER -->
  <main class="z-20 relative flex flex-col bg-white border border-rose-200 shadow-2xl rounded-3xl w-full max-w-[1100px] h-[94vh] max-h-[920px] overflow-hidden animate-slide-up">

    <!-- =====================================================
         HEADER COMPACTO CON BANNER PANORÁMICO
    ====================================================== -->
    <div class="relative h-20 sm:h-22 shrink-0 overflow-hidden">

      <!-- FOTO DE CABECERA -->
      <img
        src="https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=1200&q=80"
        class="w-full h-full object-cover object-center brightness-90"
        alt="Gestión de Compras">

      <!-- GRADIENT OVERLAY -->
      <div class="absolute inset-0 bg-gradient-to-t from-white via-white/75 to-black/35"></div>

      <!-- BOTÓN CERRAR SUPERIOR DERECHO -->
      <button
        id="cerrar-modal-compra"
        type="button"
        class="absolute top-3 right-4 z-10 flex justify-center items-center bg-white/80 hover:bg-white backdrop-blur-md rounded-full w-8 h-8 text-rose-700 shadow-sm active:scale-90 transition-all cursor-pointer"
        title="Cerrar">
        <span class="material-symbols-outlined text-base">close</span>
      </button>

      <!-- TEXTO Y BADGES DENTRO DEL HEADER -->
      <div class="absolute bottom-2.5 left-5 right-14 flex items-center justify-between">
        <div>
          <div class="flex items-center gap-2.5">
            <h2 class="font-serif font-bold text-noir text-lg sm:text-xl">Nueva Compra</h2>
            <!-- BADGE DE NÚMERO DE ORDEN -->
            <span id="compra_numero_orden_badge" class="flex items-center gap-1 bg-white/90 backdrop-blur-md px-2.5 py-0.5 border border-rose-200 rounded-full font-bold text-rose-700 text-[11px] shadow-2xs tracking-wider">
              <span class="material-symbols-outlined text-[13px]">shopping_bag</span>
              <span id="badge_codigo_texto">#Cargando...</span>
            </span>
          </div>
          <p class="text-zinc-500 text-[11px] mt-0.5">Selecciona el proveedor y abastece el inventario de fragancias</p>
        </div>
      </div>

    </div>

    <!-- =====================================================
         FORMULARIO Y CUERPO PRINCIPAL
    ====================================================== -->
    <form id="form-nueva-compra" class="flex flex-col flex-1 min-h-0 overflow-hidden">

      <!-- ÁREA DE CONTENIDO -->
      <div class="flex-1 p-3.5 sm:p-4 min-h-0 overflow-hidden">
        <div class="gap-4 grid grid-cols-1 lg:grid-cols-2 h-full min-h-0">

          <!-- =================================================
               COLUMNA IZQUIERDA: PROVEEDOR Y CATÁLOGO
          ================================================== -->
          <section class="flex flex-col h-full min-h-0">

            <!-- CABECERA: PROVEEDOR Y FACTURA -->
            <div class="gap-3 grid grid-cols-1 sm:grid-cols-2 mb-3 shrink-0 text-xs">

              <!-- SELECTOR DE PROVEEDOR -->
              <div>
                <label class="block mb-1 font-bold text-rose-800 uppercase tracking-wider text-[10px]">
                  Proveedor <span class="text-red-600">*</span>
                </label>
                <div class="relative">
                  <select id="compra_proveedor_id" name="proveedor_id" required class="bg-rose-50/40 px-3.5 pr-8 border border-rose-200 focus:border-rose-400 rounded-xl outline-none focus:ring-2 focus:ring-rose-400 w-full h-10 text-noir font-semibold appearance-none transition-all">
                    <option value="">Seleccionar proveedor</option>

                    <?php
                    if ($resProveedores && $resProveedores->num_rows > 0):
                      $resProveedores->data_seek(0);
                      while ($prov = $resProveedores->fetch_assoc()):
                    ?>
                        <option value="<?= $prov['id'] ?>">
                          <?= htmlspecialchars($prov['nombre']) ?>
                          <?= !empty($prov['contacto_nombre']) ? '— (' . htmlspecialchars($prov['contacto_nombre']) . ')' : '' ?>
                        </option>
                      <?php
                      endwhile;
                    else:
                      ?>
                      <option value="" disabled>No hay proveedores registrados</option>
                    <?php endif; ?>
                  </select>
                </div>
              </div>

              <!-- NÚMERO DE FACTURA (OPCIONAL) -->
              <div>
                <label class="block mb-1 font-bold text-rose-800 uppercase tracking-wider text-[10px]">
                  N° Factura <span class="text-zinc-400">(Opcional)</span>
                </label>
                <input type="text" id="compra_numero_factura" name="numero_factura_proveedor" placeholder="Ej: FAC-102" class="bg-rose-50/40 px-3.5 border border-rose-200 focus:border-rose-400 rounded-xl outline-none focus:ring-2 focus:ring-rose-400 w-full h-10 text-noir font-semibold transition-all text-xs">
              </div>

            </div>

            <!-- CONTENEDOR DE PRODUCTOS DEL PROVEEDOR -->
            <div class="flex flex-col flex-1 bg-rose-50/20 border border-rose-100 rounded-2xl min-h-0 overflow-hidden">

              <!-- HEADER CATÁLOGO (FIJO) -->
              <div class="flex justify-between items-center px-4 py-2.5 border-b border-rose-100 shrink-0 bg-white/60">
                <div>
                  <h3 class="font-bold text-noir text-xs">Productos del proveedor</h3>
                  <p class="text-[10px] text-zinc-500">Clic en el botón (+) para agregar al pedido</p>
                </div>
                <span id="cant-productos-disponibles" class="flex justify-center items-center bg-rose-100 rounded-full w-6 h-6 font-bold text-rose-700 text-[11px]">
                  0
                </span>
              </div>

              <!-- LISTA SCROLLABLE DE PRODUCTOS DISPONIBLES -->
              <div id="lista-productos-proveedor" class="flex-1 space-y-2 p-2.5 overflow-y-auto">
                <div class="py-10 text-center text-zinc-400 text-xs italic">
                  Selecciona un proveedor para ver sus productos disponibles
                </div>
              </div>

            </div>

          </section>

          <!-- =================================================
               COLUMNA DERECHA: CARRITO Y TOTAL FIJO
          ================================================== -->
          <section class="flex flex-col flex-1 bg-rose-50/20 border border-rose-100 rounded-2xl h-full min-h-0 overflow-hidden">

            <!-- HEADER CARRITO (FIJO) -->
            <div class="flex justify-between items-center px-4 py-2.5 border-b border-rose-100 shrink-0 bg-white/60">
              <div>
                <h3 class="font-bold text-noir text-xs">Productos a comprar</h3>
                <p class="text-[10px] text-zinc-500">Ajusta cantidad y precio costo</p>
              </div>
              <span id="cant-items-carrito" class="flex justify-center items-center bg-rose-600 rounded-full w-6 h-6 font-bold text-white text-[11px]">
                0
              </span>
            </div>

            <!-- CONTENEDOR SCROLLABLE DEL CARRITO DINÁMICO -->
            <div id="contenedor-carrito-compra" class="flex-1 space-y-2 p-2.5 overflow-y-auto">

              <!-- MENSAJE DE CARRITO VACÍO -->
              <div id="carrito-vacio-msg" class="flex flex-col justify-center items-center py-12 text-center text-zinc-400">
                <span class="mb-1 text-2xl material-symbols-outlined">shopping_cart</span>
                <p class="font-semibold text-xs">El carrito de compra está vacío</p>
                <p class="mt-0.5 text-[10px]">Agrega productos desde la columna izquierda</p>
              </div>

            </div>

            <!-- TOTAL COMPRA (FIJO) -->
            <div class="bg-white px-4 py-3 border-t border-rose-100 shrink-0">
              <div class="flex justify-between items-center">
                <span class="font-bold text-rose-800 uppercase tracking-wider text-[11px]">Total de compra</span>
                <span id="compra_total_texto" class="font-extrabold text-primary text-lg">
                  C$ 0.00
                </span>
              </div>
            </div>

          </section>

        </div>
      </div>

      <!-- =====================================================
           FOOTER FIJO
      ====================================================== -->
      <div class="flex sm:flex-row flex-col gap-3 bg-white px-6 py-4 border-t border-rose-100 shrink-0">

        <button id="btn-cancelar-compra" type="button" class="sm:order-1 order-2 hover:bg-rose-50 py-2.5 border border-rose-200 rounded-xl w-full sm:w-auto sm:min-w-[130px] font-bold text-noir text-xs transition-all cursor-pointer shadow-2xs">
          Cancelar
        </button>

        <button id="btn-registrar-compra" type="submit" class="sm:order-2 order-1 bg-rose-600 hover:bg-rose-700 shadow-md shadow-rose-600/20 py-2.5 rounded-xl w-full sm:flex-1 font-bold text-white text-xs transition-all cursor-pointer">
          Registrar Compra
        </button>

      </div>

    </form>

  </main>

</div>


<!-- =========================================================
     MODAL: FINALIZAR / RECIBIR ORDEN DE COMPRA
========================================================= -->
<div id="modal-finalizar-compra" class="hidden z-[999] fixed inset-0 justify-center items-center p-3 sm:p-4 bg-noir/60 backdrop-blur-sm">
  <div onclick="cerrarModalFinalizar()" class="absolute inset-0"></div>

  <main class="z-20 relative flex flex-col bg-white border border-rose-200 shadow-2xl rounded-3xl w-full max-w-[650px] max-h-[92vh] overflow-hidden animate-slide-up">
    <div class="relative h-20 sm:h-22 shrink-0 overflow-hidden">
      <img src="https://images.unsplash.com/photo-1547887537-6158d64c35b3?auto=format&fit=crop&w=1200&q=80" class="w-full h-full object-cover object-center brightness-90" alt="Recepción de Fragancias">
      <div class="absolute inset-0 bg-gradient-to-t from-white via-white/75 to-black/35"></div>

      <button type="button" onclick="cerrarModalFinalizar()" class="absolute top-3 right-4 z-10 flex justify-center items-center bg-white/80 hover:bg-white rounded-full w-8 h-8 text-rose-700 shadow-sm transition-all cursor-pointer">
        <span class="material-symbols-outlined text-base">close</span>
      </button>

      <div class="absolute bottom-2.5 left-5 right-14 flex items-center justify-between">
        <div>
          <div class="flex items-center gap-2.5">
            <h2 class="font-serif font-bold text-noir text-lg sm:text-xl">Finalizar y Recibir Compra</h2>
            <span id="badge_finalizar_orden" class="flex items-center gap-1 bg-white/90 backdrop-blur-md px-2.5 py-0.5 border border-rose-200 rounded-full font-bold text-rose-700 text-[11px] shadow-2xs tracking-wider">
              <span class="material-symbols-outlined text-[13px]">verified</span>
              <span id="finalizar_codigo_texto">#Cargando...</span>
            </span>
          </div>
          <p class="text-zinc-500 text-[11px] mt-0.5">Verifica la entrega física de los perfumes para ingresar el stock</p>
        </div>
      </div>
    </div>

    <form id="form-confirmar-recepcion" class="flex flex-col flex-1 min-h-0 overflow-hidden text-xs">
      <input type="hidden" id="finalizar_compra_id">

      <div class="p-5 space-y-4 overflow-y-auto flex-1 min-h-0">
        <div>
          <label id="label-finalizar-factura" class="block mb-1 font-bold text-rose-800 uppercase tracking-wider text-[10px]">N° de Factura del Proveedor <span class="text-red-600">*</span></label>
          <input type="text" id="finalizar_numero_factura" placeholder="Ej: FAC-PROV-9082" class="bg-rose-50/40 px-3.5 border border-rose-200 focus:border-rose-400 rounded-xl outline-none focus:ring-2 focus:ring-rose-400 w-full h-10 text-noir font-semibold transition-all text-xs">
        </div>

        <div>
          <label class="block mb-1 font-bold text-rose-800 uppercase tracking-wider text-[10px]">Verificación de Productos Recibidos <span class="text-red-600">*</span></label>
          <div class="border border-rose-200 rounded-2xl overflow-hidden bg-rose-50/20">
            <div id="lista-productos-recepcion" class="divide-y divide-rose-100 max-h-52 overflow-y-auto p-2 space-y-1.5"></div>
          </div>
        </div>

        <div>
          <label class="block mb-1 font-bold text-rose-800 uppercase tracking-wider text-[10px]">Notas u Observaciones <span class="text-zinc-400">(Opcional)</span></label>
          <textarea id="finalizar_notas" rows="2" placeholder="Ej: Fragancias recibidas en perfecto estado..." class="bg-rose-50/40 p-3 border border-rose-200 focus:border-rose-400 rounded-xl outline-none focus:ring-2 focus:ring-rose-400 w-full text-noir font-semibold resize-none transition-all text-xs"></textarea>
        </div>
      </div>

      <div class="flex sm:flex-row flex-col gap-3 bg-white px-6 py-4 border-t border-rose-100 shrink-0">
        <button type="button" onclick="cerrarModalFinalizar()" class="sm:order-1 order-2 hover:bg-rose-50 py-2.5 border border-rose-200 rounded-xl w-full sm:w-auto sm:min-w-[120px] font-bold text-noir text-xs transition-all cursor-pointer shadow-2xs">Volver</button>
        <button type="submit" id="btn-submit-finalizar" class="sm:order-2 order-1 bg-rose-600 hover:bg-rose-700 shadow-md shadow-rose-600/20 py-2.5 rounded-xl w-full sm:flex-1 font-bold text-white text-xs transition-all cursor-pointer">Confirmar e Ingresar Stock</button>
      </div>
    </form>
  </main>
</div>


<!-- =========================================================
     MODAL: CANCELAR ORDEN DE COMPRA
========================================================= -->
<div id="modal-cancelar-compra" class="hidden z-[999] fixed inset-0 justify-center items-center p-3 sm:p-4 bg-noir/60 backdrop-blur-sm">
  <div onclick="cerrarModalCancelar()" class="absolute inset-0"></div>

  <main class="z-20 relative flex flex-col bg-white border border-rose-200 shadow-2xl rounded-3xl w-full max-w-[500px] overflow-hidden animate-slide-up">
    <div class="relative h-20 sm:h-22 shrink-0 overflow-hidden">
      <img src="https://images.unsplash.com/photo-1523293182086-7651a899d37f?auto=format&fit=crop&w=1200&q=80" class="w-full h-full object-cover object-center brightness-75" alt="Cancelar Compra">
      <div class="absolute inset-0 bg-gradient-to-t from-white via-white/75 to-black/40"></div>

      <button type="button" onclick="cerrarModalCancelar()" class="absolute top-3 right-4 z-10 flex justify-center items-center bg-white/80 hover:bg-white rounded-full w-8 h-8 text-rose-700 shadow-sm transition-all cursor-pointer">
        <span class="material-symbols-outlined text-base">close</span>
      </button>

      <div class="absolute bottom-2.5 left-5 right-14 flex items-center justify-between">
        <div>
          <div class="flex items-center gap-2.5">
            <h2 class="font-serif font-bold text-red-600 text-lg sm:text-xl">Cancelar Orden</h2>
            <span id="badge_cancelar_orden" class="flex items-center gap-1 bg-white/90 backdrop-blur-md px-2.5 py-0.5 border border-red-200 rounded-full font-bold text-red-600 text-[11px] shadow-2xs tracking-wider">
              <span class="material-symbols-outlined text-[13px]">cancel</span>
              <span id="cancelar_codigo_texto">#Cargando...</span>
            </span>
          </div>
          <p class="text-zinc-500 text-[11px] mt-0.5">La orden se anulará sin alterar el inventario</p>
        </div>
      </div>
    </div>

    <form id="form-confirmar-cancelacion" class="flex flex-col flex-1 min-h-0 overflow-hidden text-xs">
      <input type="hidden" id="cancelar_compra_id">

      <div class="p-5 space-y-3.5">
        <p class="text-zinc-600 text-xs">Indica el motivo de cancelación para la auditoría del sistema:</p>
        <div>
          <label class="block mb-1 font-bold text-red-700 uppercase tracking-wider text-[10px]">Motivo de Cancelación <span class="text-red-600">*</span></label>
          <textarea id="cancelar_motivo_nota" rows="3" required placeholder="Ej: Proveedor notificó falta de stock..." class="bg-red-50/40 p-3 border border-red-200 focus:border-red-400 rounded-xl outline-none focus:ring-2 focus:ring-red-400 w-full text-noir font-semibold resize-none transition-all text-xs"></textarea>
        </div>
      </div>

      <div class="flex sm:flex-row flex-col gap-3 bg-white px-6 py-4 border-t border-rose-100 shrink-0">
        <button type="button" onclick="cerrarModalCancelar()" class="sm:order-1 order-2 hover:bg-rose-50 py-2.5 border border-rose-200 rounded-xl w-full sm:w-auto sm:min-w-[120px] font-bold text-noir text-xs transition-all cursor-pointer shadow-2xs">Volver</button>
        <button type="submit" id="btn-submit-cancelar" class="sm:order-2 order-1 bg-red-600 hover:bg-red-700 shadow-md shadow-red-600/20 py-2.5 rounded-xl w-full sm:flex-1 font-bold text-white text-xs transition-all cursor-pointer">Sí, Cancelar Orden</button>
      </div>
    </form>
  </main>
</div>


<!-- =========================================================
     MODAL: VER DETALLE / FACTURA COMPLETA DE COMPRA
========================================================= -->
<div id="modal-ver-detalle-compra" class="hidden z-[999] fixed inset-0 justify-center items-center p-3 sm:p-4 bg-noir/60 backdrop-blur-sm">
  <div class="absolute inset-0"></div>

  <main class="z-20 relative flex flex-col bg-white border border-rose-200 shadow-2xl rounded-3xl w-full max-w-[750px] max-h-[92vh] overflow-hidden animate-slide-up">
    <div class="relative h-20 sm:h-22 shrink-0 overflow-hidden print:hidden">
      <img src="https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=1200&q=80" class="w-full h-full object-cover object-center brightness-90" alt="Detalle de Compra">
      <div class="absolute inset-0 bg-gradient-to-t from-white via-white/75 to-black/35"></div>

      <button type="button" onclick="cerrarModalDetalle()" class="absolute top-3 right-4 z-10 flex justify-center items-center bg-white/80 hover:bg-white rounded-full w-8 h-8 text-rose-700 shadow-sm transition-all cursor-pointer">
        <span class="material-symbols-outlined text-base">close</span>
      </button>

      <div class="absolute bottom-2.5 left-5 right-14 flex items-center justify-between">
        <div>
          <div class="flex items-center gap-2.5">
            <h2 class="font-serif font-bold text-noir text-lg sm:text-xl">Comprobante de Compra</h2>
            <span id="detalle_badge_orden" class="flex items-center gap-1 bg-white/90 backdrop-blur-md px-2.5 py-0.5 border border-rose-200 rounded-full font-bold text-rose-700 text-[11px] shadow-2xs tracking-wider">
              <span class="material-symbols-outlined text-[13px]">receipt</span>
              <span id="detalle_txt_orden">#Cargando...</span>
            </span>
          </div>
          <p class="text-zinc-500 text-[11px] mt-0.5">Información completa de la orden y productos adquiridos</p>
        </div>
      </div>
    </div>

    <div id="imprimible-comprobante-compra" class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1 min-h-0 text-xs">
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-rose-50/40 p-3.5 rounded-2xl border border-rose-100">
        <div>
          <p class="text-[10px] uppercase font-bold text-rose-800">Proveedor</p>
          <p id="detalle_txt_proveedor" class="text-xs font-bold text-noir mt-0.5 truncate">---</p>
        </div>
        <div>
          <p class="text-[10px] uppercase font-bold text-rose-800">N° Factura Prov.</p>
          <p id="detalle_txt_factura" class="text-xs font-bold text-primary mt-0.5 truncate">S/N</p>
        </div>
        <div>
          <p class="text-[10px] uppercase font-bold text-rose-800">Fecha Emisión</p>
          <p id="detalle_txt_fecha" class="text-xs font-semibold text-zinc-700 mt-0.5">---</p>
        </div>
        <div>
          <p class="text-[10px] uppercase font-bold text-rose-800">Estado</p>
          <span id="detalle_txt_estado_badge" class="inline-block mt-0.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase">---</span>
        </div>
      </div>

      <div>
        <h4 class="text-xs font-bold text-rose-900 mb-2 uppercase tracking-wide">Productos de la Orden</h4>
        <div class="border border-rose-200 rounded-2xl overflow-hidden bg-white">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-rose-200 bg-rose-100/70 text-[10px] font-bold text-rose-900 uppercase tracking-wider">
                <th class="py-2.5 px-3">Producto</th>
                <th class="py-2.5 px-2 text-center">Cant.</th>
                <th class="py-2.5 px-3 text-right">Costo Unit.</th>
                <th class="py-2.5 px-3 text-right">Subtotal</th>
              </tr>
            </thead>
            <tbody id="detalle_tabla_productos" class="divide-y divide-rose-100 text-xs"></tbody>
          </table>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
        <div id="detalle_bloque_notas" class="bg-rose-50/40 p-3 rounded-2xl border border-rose-100 text-xs">
          <p class="font-bold text-[10px] uppercase text-rose-800 mb-1">Notas / Observaciones</p>
          <p id="detalle_txt_notas" class="text-noir italic text-[11px]">Sin observaciones registradas.</p>
        </div>

        <div class="bg-rose-50/40 p-3.5 rounded-2xl border border-rose-100 flex flex-col justify-between">
          <div class="flex justify-between items-center text-xs text-zinc-600 mb-1">
            <span>Total Unidades:</span>
            <b id="detalle_txt_total_unidades" class="text-noir font-bold">0</b>
          </div>
          <div class="flex justify-between items-center pt-2 border-t border-rose-200">
            <span class="text-xs font-bold uppercase tracking-wider text-rose-900">Total Compra:</span>
            <span id="detalle_txt_total_general" class="text-base font-extrabold text-primary">C$ 0.00</span>
          </div>
        </div>
      </div>
    </div>

    <div class="flex justify-between items-center gap-2.5 bg-white px-6 py-4 border-t border-rose-100 shrink-0">
      <button type="button" onclick="imprimirComprobanteCompra()" class="flex items-center gap-1.5 px-4 py-2.5 text-xs font-bold bg-white hover:bg-rose-50 text-rose-700 rounded-xl border border-rose-200 transition cursor-pointer shadow-2xs">
        <span class="material-symbols-outlined text-[16px]">print</span>
        <span>Imprimir Comprobante</span>
      </button>

      <button type="button" onclick="cerrarModalDetalle()" class="px-5 py-2.5 text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white rounded-xl shadow-md shadow-rose-600/20 transition cursor-pointer">
        Cerrar
      </button>
    </div>
  </main>
</div>

<script src="../../assets/js/compras.js?v=<?= time() ?>"></script>

<?php include 'includes/footer.php'; ?>