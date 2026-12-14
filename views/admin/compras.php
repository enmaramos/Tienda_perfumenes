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
    $where[] = "c.status IN ('CANCELADO', 'ANULADO')";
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
        c.moneda,
        c.subtotal_productos,
        c.costo_envio,
        c.peso_libras,
        c.costo_retiro,
        c.notas,
        COALESCE(pr.nombre, 'Sin Proveedor') AS nombre_proveedor,
        (
            SELECT COALESCE(SUM(dc2.cantidad), 0)
            FROM detalle_compras dc2
            WHERE dc2.compra_id = c.id
        ) AS total_unidades,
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
    <div class="flex flex-wrap xl:flex-nowrap items-center justify-between gap-2 frosted-card p-3 rounded-2xl shadow-sm bg-white/60 backdrop-blur-md border border-rose-200/85">

      <!-- Lado Izquierdo: Buscador, Proveedor, Estado, Fecha y Paginación en una sola fila -->
      <form method="GET" class="flex flex-wrap xl:flex-nowrap items-center gap-2 w-full xl:w-auto flex-1 min-w-0">

        <!-- Buscador -->
        <div class="relative w-full sm:w-52 xl:w-auto xl:flex-1 min-w-[150px] xl:max-w-[260px]">
          <span class="material-symbols-outlined absolute left-2.5 top-1/2 -translate-y-1/2 text-zinc-400 text-[17px] pointer-events-none">search</span>
          <input type="text" id="buscar-compras" name="buscar" value="<?= htmlspecialchars($_GET['buscar'] ?? '') ?>" placeholder="Buscar orden, factura, perfume..." class="w-full h-9 pl-8 pr-2.5 bg-white border border-rose-200 rounded-xl text-xs font-medium text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
        </div>

        <!-- Filtro por Proveedor -->
        <select name="proveedor" onchange="this.form.submit()" class="w-full sm:w-auto xl:max-w-[165px] h-9 truncate bg-white border border-rose-200 text-xs rounded-xl px-2.5 pr-7 text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 font-semibold cursor-pointer shrink-0">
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
        <select name="estado" onchange="this.form.submit()" class="w-full sm:w-auto xl:max-w-[150px] h-9 truncate bg-white border border-rose-200 text-xs rounded-xl px-2.5 pr-7 text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 font-semibold cursor-pointer shrink-0">
          <option value="todos" <?= (!isset($_GET['estado']) || $_GET['estado'] === 'todos') ? 'selected' : '' ?>>Todos los estados</option>
          <option value="pendientes" <?= (isset($_GET['estado']) && $_GET['estado'] === 'pendientes') ? 'selected' : '' ?>>Pendientes</option>
          <option value="recibidos" <?= (isset($_GET['estado']) && $_GET['estado'] === 'recibidos') ? 'selected' : '' ?>>Recibidos</option>
          <option value="cancelados" <?= (isset($_GET['estado']) && $_GET['estado'] === 'cancelados') ? 'selected' : '' ?>>Cancelados / Anulados</option>
        </select>

        <!-- Filtro por Fecha Única -->
        <div class="flex items-center gap-1 h-9 bg-white border border-rose-200 px-2.5 rounded-xl w-full sm:w-auto shrink-0">
          <span class="material-symbols-outlined text-zinc-400 text-[15px] shrink-0">calendar_today</span>
          <input type="date" name="fecha" value="<?= htmlspecialchars($_GET['fecha'] ?? '') ?>" onchange="this.form.submit()" class="!border-0 !ring-0 !p-0 !shadow-none bg-transparent w-[114px] text-xs text-noir focus:outline-none font-semibold cursor-pointer" title="Filtrar por fecha">
          <?php if (!empty($_GET['fecha']) || !empty($_GET['proveedor']) || (!empty($_GET['estado']) && $_GET['estado'] !== 'todos') || !empty($_GET['buscar'])): ?>
            <a href="compras.php" class="text-rose-500 hover:text-rose-700 text-xs font-bold ml-0.5" title="Limpiar filtros">✕</a>
          <?php endif; ?>
        </div>

        <!-- Selector de filas por página -->
        <div class="flex items-center gap-1.5 h-9 bg-white border border-rose-200 px-2.5 rounded-xl text-xs font-bold text-zinc-700 whitespace-nowrap shrink-0">
          <span>Mostrar:</span>
          <select name="mostrar" onchange="this.form.submit()" class="bg-rose-50/60 border border-rose-200 rounded-lg px-2 py-0.5 pr-6 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer font-bold">
            <option value="5" <?= ($porPagina == 5) ? 'selected' : '' ?>>5</option>
            <option value="10" <?= ($porPagina == 10) ? 'selected' : '' ?>>10</option>
            <option value="50" <?= ($porPagina == 50) ? 'selected' : '' ?>>50</option>
            <option value="100" <?= ($porPagina == 100) ? 'selected' : '' ?>>100</option>
            <option value="todos" <?= ($porPagina === 'todos') ? 'selected' : '' ?>>Todos</option>
          </select>
        </div>

      </form>

      <!-- Lado Derecho: Botón Exportar y Botón Nueva Orden (misma altura h-9) -->
      <div class="flex items-center gap-2 w-full xl:w-auto justify-end shrink-0">
        <button type="button" id="btn-exportar-compras" onclick="exportarComprasExcel()" class="h-9 px-3 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 font-bold text-xs flex items-center justify-center gap-1.5 shadow-xs transition-all cursor-pointer whitespace-nowrap shrink-0">
          <i class="ph-bold ph-file-xls text-base text-rose-600"></i> Exportar
        </button>
        <button
          id="abrir-modal-compra"
          class="h-9 px-3.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs flex items-center justify-center gap-1 shadow-md shadow-rose-400/30 transition-all cursor-pointer whitespace-nowrap shrink-0">
          <span class="material-symbols-outlined text-[17px]">add</span>
          Nueva Compra
        </button>
      </div>
    </div>

    <!-- ======================= CONTENEDOR UNIFICADO: TABLA DE COMPRAS + PAGINACIÓN ======================= -->
    <div class="frosted-card rounded-2xl overflow-hidden shadow-sm bg-white/80 backdrop-blur-md border border-rose-200/80">

      <!-- Tabla Ejecutiva de Registro de Compras -->
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse min-w-[920px]" id="tabla-registro-compras">
          <thead>
            <tr class="bg-rose-50/75 border-b border-rose-200/80 text-[11px] font-bold uppercase tracking-wider text-rose-900">
              <th class="py-3.5 px-4">Orden / Factura</th>
              <th class="py-3.5 px-4">Proveedor</th>
              <th class="py-3.5 px-4">Perfumes Adquiridos</th>
              <th class="py-3.5 px-3 text-center">Uds.</th>
              <th class="py-3.5 px-4">Fecha</th>
              <th class="py-3.5 px-4 text-right">Total (C$)</th>
              <th class="py-3.5 px-4 text-center">Estado</th>
              <th class="py-3.5 px-4 text-center">Acciones</th>
            </tr>
          </thead>
          <tbody id="tbody-registro-compras" class="divide-y divide-rose-100/80 text-xs">

            <?php if ($resCompras && $resCompras->num_rows > 0): ?>
              <?php while ($compra = $resCompras->fetch_assoc()): ?>
                <?php
                $fechaFormateada = !empty($compra['fecha']) ? date("d M Y", strtotime($compra['fecha'])) : 'S/F';
                $horaFormateada  = !empty($compra['fecha']) ? date("h:i A", strtotime($compra['fecha'])) : '';
                $estado = strtoupper(trim($compra['status'] ?? 'PENDIENTE'));

                $badgeClase = "bg-amber-50 text-amber-700 border border-amber-200/80";
                $dotClase   = "bg-amber-500";
                $esAnulada  = false;

                if ($estado === 'EN TRANSITO' || $estado === 'EN TRÁNSITO') {
                  $badgeClase = "bg-amber-50 text-amber-700 border border-amber-200/80";
                  $dotClase   = "bg-amber-500";
                } elseif ($estado === 'RECIBIDO' || $estado === 'COMPLETADO') {
                  $badgeClase = "bg-emerald-50 text-emerald-700 border border-emerald-200/80";
                  $dotClase   = "bg-emerald-500";
                } elseif ($estado === 'CANCELADO' || $estado === 'ANULADO') {
                  $badgeClase = "bg-red-50 text-red-700 border border-red-200/80";
                  $dotClase   = "bg-red-500";
                  $esAnulada  = true;
                }

                $productosTexto = !empty($compra['productos_comprados']) ? $compra['productos_comprados'] : 'Sin productos asignados';
                $esFinalizable  = in_array($estado, ['PENDIENTE', 'EN TRANSITO', 'EN TRÁNSITO']);
                $esAnulable     = ($estado === 'RECIBIDO' && !empty($es_admin));
                $totalUnidades  = intval($compra['total_unidades'] ?? 0);

                $numOrden     = strtolower(trim($compra['numero_orden'] ?? ''));
                $numFactura   = strtolower(trim($compra['numero_factura_proveedor'] ?? ''));
                $nomProveedor = strtolower(trim($compra['nombre_proveedor'] ?? ''));
                $nomProductos = strtolower(trim($productosTexto));

                $envRow  = floatval($compra['costo_envio'] ?? 0);
                $retRow  = floatval($compra['costo_retiro'] ?? 0);
                $pesoRow = floatval($compra['peso_libras'] ?? 0);
                ?>

                <tr
                  onclick="verDetalleCompra(<?= $compra['id'] ?>)"
                  class="fila-compra-item cursor-pointer transition-colors hover:bg-rose-50/45 <?= $esAnulada ? 'bg-zinc-50/60 opacity-75' : 'bg-white' ?>"
                  data-orden="<?= htmlspecialchars($numOrden) ?>"
                  data-factura="<?= htmlspecialchars($numFactura) ?>"
                  data-proveedor="<?= htmlspecialchars($nomProveedor) ?>"
                  data-productos="<?= htmlspecialchars($nomProductos) ?>">

                  <!-- 1. Orden / Factura -->
                  <td class="py-3 px-4 align-middle whitespace-nowrap">
                    <div class="flex items-center gap-2.5">
                      <div class="w-8 h-8 rounded-xl <?= $esAnulada ? 'bg-red-50 border-red-100 text-red-500' : 'bg-rose-50 border-rose-100 text-rose-600' ?> border flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[16px]">receipt_long</span>
                      </div>
                      <div class="min-w-0">
                        <p class="font-mono font-bold text-xs <?= $esAnulada ? 'text-zinc-500 line-through' : 'text-rose-800' ?> tracking-wide">
                          #<?= htmlspecialchars($compra['numero_orden'] ?? 'S/N') ?>
                        </p>
                        <?php if (!empty($compra['numero_factura_proveedor'])): ?>
                          <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-zinc-100 text-zinc-600 font-semibold text-[10px]">
                            Fac: <?= htmlspecialchars($compra['numero_factura_proveedor']) ?>
                          </span>
                        <?php elseif (!empty($compra['proveedor_id']) && intval($compra['proveedor_id']) === 1): ?>
                          <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200/70 font-semibold text-[10px]">
                            Surtido Interno
                          </span>
                        <?php else: ?>
                          <span class="inline-block mt-0.5 text-[10px] text-zinc-400">Sin factura</span>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>

                  <!-- 2. Proveedor -->
                  <td class="py-3 px-4 align-middle">
                    <div class="flex items-center gap-1.5 max-w-[190px]">
                      <span class="material-symbols-outlined text-[15px] text-rose-400 shrink-0">storefront</span>
                      <span class="font-bold text-noir truncate" title="<?= htmlspecialchars($compra['nombre_proveedor']) ?>">
                        <?= htmlspecialchars($compra['nombre_proveedor']) ?>
                      </span>
                    </div>
                  </td>

                  <!-- 3. Perfumes Adquiridos -->
                  <td class="py-3 px-4 align-middle max-w-[290px]">
                    <p class="font-semibold text-zinc-700 line-clamp-2 leading-snug" title="<?= htmlspecialchars($productosTexto) ?>">
                      <?= htmlspecialchars($productosTexto) ?>
                    </p>
                    <?php if (($envRow + $retRow) > 0 || $pesoRow > 0): ?>
                      <div class="flex items-center gap-1.5 flex-wrap mt-1 text-[10px]">
                        <?php if ($pesoRow > 0): ?>
                          <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200/70 font-bold"><?= number_format($pesoRow, 1) ?> lb</span>
                        <?php endif; ?>
                        <?php if (($envRow + $retRow) > 0): ?>
                          <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200/70 font-semibold">Envío/Retiro: C$ <?= number_format($envRow + $retRow, 2) ?></span>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  </td>

                  <!-- 4. Unidades -->
                  <td class="py-3 px-3 align-middle text-center whitespace-nowrap">
                    <span class="inline-flex items-center justify-center min-w-[36px] px-2 py-1 rounded-lg bg-rose-50 border border-rose-100 text-rose-700 font-bold font-mono text-xs">
                      <?= $totalUnidades ?>
                    </span>
                  </td>

                  <!-- 5. Fecha -->
                  <td class="py-3 px-4 align-middle whitespace-nowrap">
                    <p class="font-semibold text-zinc-700 text-xs"><?= $fechaFormateada ?></p>
                    <?php if ($horaFormateada): ?>
                      <p class="text-[10px] text-zinc-400"><?= $horaFormateada ?></p>
                    <?php endif; ?>
                  </td>

                  <!-- 6. Total -->
                  <td class="py-3 px-4 align-middle text-right whitespace-nowrap">
                    <span class="font-extrabold text-sm <?= $esAnulada ? 'text-zinc-400 line-through' : 'text-rose-700' ?>">
                      C$ <?= number_format((float)($compra['total'] ?? 0), 2) ?>
                    </span>
                  </td>

                  <!-- 7. Estado -->
                  <td class="py-3 px-4 align-middle text-center whitespace-nowrap">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full <?= $badgeClase ?> text-[10px] uppercase font-bold shadow-2xs">
                      <span class="w-1.5 h-1.5 rounded-full <?= $dotClase ?>"></span>
                      <?= htmlspecialchars($estado) ?>
                    </span>
                  </td>

                  <!-- 8. Acciones -->
                  <td class="py-3 px-4 align-middle text-center whitespace-nowrap" onclick="event.stopPropagation()">
                    <div class="inline-flex items-center justify-center gap-1.5">
                      <!-- Ver Comprobante -->
                      <button
                        type="button"
                        onclick="verDetalleCompra(<?= $compra['id'] ?>)"
                        title="Ver detalle / comprobante"
                        class="w-8 h-8 rounded-xl bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 hover:border-rose-300 flex items-center justify-center transition-all shadow-2xs active:scale-95 cursor-pointer">
                        <span class="material-symbols-outlined text-[17px]">visibility</span>
                      </button>

                      <?php if ($esFinalizable): ?>
                        <!-- Finalizar / Ingresar Stock -->
                        <button
                          type="button"
                          onclick="cambiarEstadoCompra(<?= $compra['id'] ?>, 'RECIBIDO', '<?= htmlspecialchars($compra['numero_orden'], ENT_QUOTES) ?>')"
                          title="Confirmar recepción e ingresar stock"
                          class="w-8 h-8 rounded-xl bg-white border border-emerald-200 text-emerald-600 hover:bg-emerald-50 hover:border-emerald-300 flex items-center justify-center transition-all shadow-2xs active:scale-95 cursor-pointer">
                          <span class="material-symbols-outlined text-[17px]">check_circle</span>
                        </button>

                        <!-- Cancelar Orden Pendiente -->
                        <button
                          type="button"
                          onclick="cambiarEstadoCompra(<?= $compra['id'] ?>, 'CANCELADO', '<?= htmlspecialchars($compra['numero_orden'], ENT_QUOTES) ?>')"
                          title="Cancelar orden pendiente"
                          class="w-8 h-8 rounded-xl bg-white border border-red-200 text-red-600 hover:bg-red-50 hover:border-red-300 flex items-center justify-center transition-all shadow-2xs active:scale-95 cursor-pointer">
                          <span class="material-symbols-outlined text-[17px]">cancel</span>
                        </button>
                      <?php elseif ($esAnulable): ?>
                        <!-- Anular Compra Recibida y Revertir Stock -->
                        <button
                          type="button"
                          onclick="anularCompraRecibida(<?= $compra['id'] ?>, '<?= htmlspecialchars($compra['numero_orden'], ENT_QUOTES) ?>', <?= $totalUnidades ?>)"
                          title="Anular compra y descontar el stock ingresado"
                          class="w-8 h-8 rounded-xl bg-white border border-red-200 text-red-600 hover:bg-red-50 hover:border-red-300 flex items-center justify-center transition-all shadow-2xs active:scale-95 cursor-pointer">
                          <span class="material-symbols-outlined text-[17px]">undo</span>
                        </button>
                      <?php endif; ?>
                    </div>
                  </td>

                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="8" class="py-16 text-center">
                  <div class="flex flex-col items-center justify-center">
                    <span class="material-symbols-outlined text-rose-300 text-5xl mb-2">receipt_long</span>
                    <h3 class="text-sm font-bold text-noir">No hay órdenes de compra registradas</h3>
                    <p class="text-xs text-zinc-500 mt-1">Registra una nueva compra desde el botón superior.</p>
                  </div>
                </td>
              </tr>
            <?php endif; ?>

            <!-- Fila flotante cuando no hay resultados en la búsqueda -->
            <tr id="mensaje-sin-resultados-busqueda" class="hidden">
              <td colspan="8" class="py-12 text-center">
                <div class="flex flex-col items-center justify-center">
                  <span class="material-symbols-outlined text-rose-300 text-4xl mb-1">search_off</span>
                  <p class="text-sm font-bold text-noir">No se encontraron resultados</p>
                  <p class="text-xs text-zinc-500">Ninguna compra coincide con ese número de orden, factura, proveedor o perfume.</p>
                </div>
              </td>
            </tr>

          </tbody>
        </table>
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
  <main class="z-20 relative flex flex-col bg-white border border-rose-200 shadow-2xl rounded-3xl w-full max-w-[1220px] max-h-[95vh] lg:h-[94vh] overflow-hidden animate-slide-up">

    <!-- =====================================================
         HEADER COMPACTO (LIBERA ESPACIO PARA LOS PRODUCTOS)
    ====================================================== -->
    <div class="flex items-center justify-between gap-3 px-5 py-3 bg-gradient-to-r from-rose-50 via-white to-rose-50/60 border-b border-rose-200/80 shrink-0">
      <div class="flex items-center gap-2.5 flex-wrap min-w-0">
        <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-[18px]">shopping_bag</span>
        </div>
        <h2 class="font-serif font-bold text-noir text-base sm:text-lg leading-none">Nueva Compra</h2>
        <span id="compra_numero_orden_badge" class="inline-flex items-center gap-1 bg-white px-2.5 py-0.5 border border-rose-200 rounded-full font-bold text-rose-700 text-[11px] shadow-2xs tracking-wider">
          <span id="badge_codigo_texto">#Cargando...</span>
        </span>
      </div>

      <button
        id="cerrar-modal-compra"
        type="button"
        class="flex justify-center items-center bg-rose-50 hover:bg-rose-100 rounded-full w-8 h-8 text-rose-700 active:scale-90 transition-all cursor-pointer shrink-0"
        title="Cerrar">
        <span class="material-symbols-outlined text-base">close</span>
      </button>
    </div>

    <!-- =====================================================
         FORMULARIO Y CUERPO PRINCIPAL (SCROLL NATURAL EN MÓVIL, 2 COLUMNAS AMPLIAS EN PC)
    ====================================================== -->
    <form id="form-nueva-compra" class="flex flex-col flex-1 min-h-0 overflow-hidden">

      <!-- ÁREA DE CONTENIDO -->
      <div class="flex-1 p-3 sm:p-4 min-h-0 overflow-y-auto lg:overflow-hidden">
        <div class="gap-3.5 grid grid-cols-1 lg:grid-cols-12 lg:h-full min-h-0">

          <!-- =================================================
               COLUMNA IZQUIERDA (5 cols): PROVEEDOR Y CATÁLOGO
          ================================================== -->
          <section class="lg:col-span-5 flex flex-col lg:h-full min-h-0">

            <!-- CABECERA: PROVEEDOR Y FACTURA -->
            <div class="gap-2.5 grid grid-cols-1 sm:grid-cols-2 mb-2.5 shrink-0 text-xs">

              <!-- SELECTOR DE PROVEEDOR -->
              <div>
                <label class="block mb-1 font-bold text-rose-800 uppercase tracking-wider text-[10px]">
                  Proveedor <span class="text-red-600">*</span>
                </label>
                <div class="relative">
                  <select id="compra_proveedor_id" name="proveedor_id" required class="bg-rose-50/40 px-3 pr-7 border border-rose-200 focus:border-rose-400 rounded-xl outline-none focus:ring-2 focus:ring-rose-400 w-full h-9 text-noir font-semibold appearance-none transition-all text-xs">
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
                <input type="text" id="compra_numero_factura" name="numero_factura_proveedor" placeholder="Ej: FAC-102" class="bg-rose-50/40 px-3 border border-rose-200 focus:border-rose-400 rounded-xl outline-none focus:ring-2 focus:ring-rose-400 w-full h-9 text-noir font-semibold transition-all text-xs">
              </div>

            </div>

            <!-- CONTENEDOR DE PRODUCTOS DEL PROVEEDOR -->
            <div class="flex flex-col flex-1 bg-rose-50/20 border border-rose-100 rounded-2xl min-h-0 overflow-hidden">

              <!-- HEADER CATÁLOGO + BUSCADOR (COMPACTO) -->
              <div class="px-3 py-2 border-b border-rose-100 shrink-0 bg-white/80 space-y-1.5">
                <div class="flex justify-between items-center gap-2">
                  <h3 id="titulo-catalogo-compra" class="font-bold text-noir text-xs truncate">Productos disponibles</h3>
                  <span id="cant-productos-disponibles" class="flex justify-center items-center bg-rose-100 rounded-full min-w-[22px] h-5 px-1.5 font-bold text-rose-700 text-[10px] shrink-0">
                    0
                  </span>
                </div>
                <div class="relative">
                  <span class="material-symbols-outlined absolute left-2.5 top-1/2 -translate-y-1/2 text-rose-400 text-[15px] pointer-events-none">search</span>
                  <input type="text" id="buscar-prod-catalogo-compra" oninput="filtrarCatalogoCompraModal(this.value)" placeholder="Buscar perfume, variante o SKU..." class="w-full pl-8 pr-3 py-1.5 bg-white border border-rose-200 rounded-xl text-xs font-medium text-noir focus:outline-none focus:ring-2 focus:ring-rose-300">
                </div>
              </div>

              <!-- LISTA SCROLLABLE DE PRODUCTOS DISPONIBLES -->
              <div id="lista-productos-proveedor" class="flex-1 min-h-[200px] max-h-[280px] lg:max-h-none space-y-1.5 p-2 overflow-y-auto">
                <div class="py-10 text-center text-zinc-400 text-xs italic">
                  Selecciona un proveedor para ver sus productos disponibles
                </div>
              </div>

            </div>

          </section>

          <!-- =================================================
               COLUMNA DERECHA (7 cols): PRODUCTOS A COMPRAR + ENVÍO/RETIRO + TOTAL
          ================================================== -->
          <section class="lg:col-span-7 flex flex-col bg-rose-50/20 border border-rose-100 rounded-2xl lg:h-full min-h-0 overflow-hidden">

            <!-- HEADER CARRITO EN UNA SOLA FILA -->
            <div class="px-3.5 py-2 border-b border-rose-100 shrink-0 bg-white/85 flex items-center justify-between gap-2 flex-wrap">
              <div class="flex items-center gap-2">
                <h3 class="font-bold text-noir text-xs">Productos a comprar</h3>
                <span id="cant-items-carrito" class="flex justify-center items-center bg-rose-600 rounded-full min-w-[22px] h-5 px-1.5 font-bold text-white text-[10px]">
                  0
                </span>
              </div>

              <!-- Indicador compacto de modo de ingreso -->
              <div id="banner-surtido-interno" class="hidden inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-bold">
                <span class="material-symbols-outlined text-[13px] text-emerald-600">bolt</span>
                <span>Surtido Interno · Stock directo</span>
              </div>
              <label id="wrap-ingreso-inmediato" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-50/80 border border-rose-200 cursor-pointer text-[10px] font-bold text-noir">
                <input type="checkbox" id="compra_ingreso_inmediato" checked onchange="actualizarBotonRegistrarCompra()" class="w-3.5 h-3.5 rounded text-rose-600 border-rose-300 cursor-pointer">
                <span>Ingreso inmediato de stock</span>
                <span id="badge-modo-ingreso" class="px-1.5 py-0.2 rounded-full bg-emerald-100 text-emerald-800 text-[9px] font-extrabold uppercase">Directo</span>
              </label>
            </div>

            <!-- CONTENEDOR AMPLIO DEL CARRITO DINÁMICO -->
            <div id="contenedor-carrito-compra" class="flex-1 min-h-[220px] lg:min-h-0 space-y-2 p-2.5 overflow-y-auto">

              <!-- MENSAJE DE CARRITO VACÍO -->
              <div id="carrito-vacio-msg" class="flex flex-col justify-center items-center py-10 text-center text-zinc-400">
                <span class="mb-1 text-2xl material-symbols-outlined">shopping_cart</span>
                <p class="font-semibold text-xs">El carrito de compra está vacío</p>
                <p class="mt-0.5 text-[10px]">Agrega productos desde la columna izquierda</p>
              </div>

            </div>

            <!-- ACORDEÓN COMPACTO: ENVÍO Y RETIRO POR PESO DEL PAQUETE COMPLETO -->
            <div class="bg-amber-50/60 border-t border-amber-200/80 shrink-0">
              <button type="button" onclick="toggleGastosEnvioCompra()" class="w-full px-3.5 py-2 flex items-center justify-between gap-2 text-left hover:bg-amber-100/50 transition-colors cursor-pointer">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-900 flex items-center gap-1.5">
                  <span class="material-symbols-outlined text-[15px] text-amber-700">local_shipping</span>
                  <span>Envío y Retiro del Paquete (Opcional)</span>
                </span>
                <div class="flex items-center gap-2 shrink-0">
                  <span id="compra_extra_por_unidad_badge" class="text-[10px] font-bold text-amber-800 bg-white border border-amber-200 px-2 py-0.5 rounded-full">
                    Extra/frasco: +C$ 0.00
                  </span>
                  <span id="icono-toggle-envio-compra" class="material-symbols-outlined text-[18px] text-amber-800 transition-transform duration-200">expand_more</span>
                </div>
              </button>

              <div id="panel-gastos-envio-compra" class="hidden px-3.5 pb-2.5 pt-1 space-y-2 border-t border-amber-200/60">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px]">
                  <div>
                    <label class="block text-[9px] font-bold text-zinc-600 uppercase mb-0.5">Envío (C$)</label>
                    <input type="number" step="0.01" min="0" id="compra_costo_envio" placeholder="0.00" oninput="recalcularTotalesCompra()" class="w-full h-8 px-2 bg-white border border-amber-200 rounded-lg font-bold text-noir text-xs focus:ring-2 focus:ring-amber-300 outline-none">
                  </div>
                  <div>
                    <label class="block text-[9px] font-bold text-zinc-600 uppercase mb-0.5">Peso Total (lb)</label>
                    <input type="number" step="0.01" min="0" id="compra_peso_libras" placeholder="Ej: 12" oninput="calcularRetiroPorPeso()" class="w-full h-8 px-2 bg-white border border-amber-200 rounded-lg font-bold text-noir text-xs focus:ring-2 focus:ring-amber-300 outline-none">
                  </div>
                  <div>
                    <label class="block text-[9px] font-bold text-zinc-600 uppercase mb-0.5">Tarifa/lb (C$)</label>
                    <input type="number" step="0.01" min="0" id="compra_tarifa_libra" placeholder="Opcional" oninput="calcularRetiroPorPeso()" class="w-full h-8 px-2 bg-white border border-amber-200 rounded-lg font-bold text-noir text-xs focus:ring-2 focus:ring-amber-300 outline-none">
                  </div>
                  <div>
                    <label class="block text-[9px] font-bold text-amber-900 uppercase mb-0.5">Retiro Total (C$)</label>
                    <input type="number" step="0.01" min="0" id="compra_costo_retiro" placeholder="0.00" oninput="recalcularTotalesCompra()" class="w-full h-8 px-2 bg-white border border-amber-300 rounded-lg font-extrabold text-noir text-xs focus:ring-2 focus:ring-amber-400 outline-none">
                  </div>
                </div>
                <input type="text" id="compra_notas" placeholder="Nota opcional (Ej: Agencia courier, guía o detalle del pedido...)" class="w-full h-7 px-2.5 bg-white/95 border border-amber-200/80 rounded-lg text-[11px] text-noir placeholder:text-zinc-400 focus:ring-1 focus:ring-amber-300 outline-none">
              </div>
            </div>

            <!-- TOTAL COMPRA COMPACTO (FIJO) -->
            <div class="bg-white px-4 py-2 border-t border-rose-100 shrink-0 flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-3 text-[11px] text-zinc-600">
                <span>Productos: <b id="compra_subtotal_texto" class="text-noir">C$ 0.00</b></span>
                <span class="text-zinc-300">|</span>
                <span>Envío + Retiro: <b id="compra_gastos_texto" class="text-amber-700">C$ 0.00</b></span>
              </div>
              <div class="flex items-baseline gap-2">
                <span class="font-bold text-rose-800 uppercase tracking-wider text-[10px]">Total Real:</span>
                <span id="compra_total_texto" class="font-extrabold text-rose-700 text-base sm:text-lg">C$ 0.00</span>
              </div>
            </div>

          </section>

        </div>
      </div>

      <!-- =====================================================
           FOOTER FIJO COMPACTO
      ====================================================== -->
      <div class="flex sm:flex-row flex-col gap-2.5 bg-white px-5 py-2.5 border-t border-rose-100 shrink-0">

        <button id="btn-cancelar-compra" type="button" class="sm:order-1 order-2 hover:bg-rose-50 py-2 border border-rose-200 rounded-xl w-full sm:w-auto sm:min-w-[120px] font-bold text-noir text-xs transition-all cursor-pointer shadow-2xs">
          Cancelar
        </button>

        <button id="btn-registrar-compra" type="submit" class="sm:order-2 order-1 bg-rose-600 hover:bg-rose-700 shadow-md shadow-rose-600/20 py-2 rounded-xl w-full sm:flex-1 font-bold text-white text-xs transition-all cursor-pointer">
          Registrar Compra e Ingresar Stock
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
                <th class="py-2.5 px-3 text-right">Costo Base</th>
                <th class="py-2.5 px-3 text-right">Costo Real</th>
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

        <div class="bg-rose-50/40 p-3.5 rounded-2xl border border-rose-100 flex flex-col justify-between space-y-1">
          <div class="flex justify-between items-center text-xs text-zinc-600">
            <span>Total Unidades:</span>
            <b id="detalle_txt_total_unidades" class="text-noir font-bold">0</b>
          </div>
          <div class="flex justify-between items-center text-xs text-zinc-600">
            <span>Subtotal Productos:</span>
            <b id="detalle_txt_subtotal_prods" class="text-noir font-bold">C$ 0.00</b>
          </div>
          <div id="detalle_row_envio" class="hidden flex justify-between items-center text-xs text-amber-800">
            <span>Costo de Envío:</span>
            <b id="detalle_txt_envio" class="font-bold">C$ 0.00</b>
          </div>
          <div id="detalle_row_retiro" class="hidden flex justify-between items-center text-xs text-amber-800">
            <span id="detalle_lbl_retiro">Retiro por Peso:</span>
            <b id="detalle_txt_retiro" class="font-bold">C$ 0.00</b>
          </div>
          <div class="flex justify-between items-center pt-2 border-t border-rose-200">
            <span class="text-xs font-bold uppercase tracking-wider text-rose-900">Total Real:</span>
            <span id="detalle_txt_total_general" class="text-base font-extrabold text-rose-700">C$ 0.00</span>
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

<script>
  window.TASA_CAMBIO_COMPRAS = <?= defined('TASA_CAMBIO') ? json_encode(floatval(TASA_CAMBIO)) : '36.62' ?>;
</script>
<script src="../../assets/js/compras.js?v=<?= time() ?>"></script>

<?php include 'includes/footer.php'; ?>