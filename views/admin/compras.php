<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';

// Conexión a la base de datos
require_once __DIR__ . '/../../config/conexion.php';

// 1. Proveedores para el modal
$queryProveedores = "SELECT id, nombre, contacto_nombre FROM proveedores WHERE activo = 1 ORDER BY nombre ASC";
$resProveedores   = $conn->query($queryProveedores);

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

// C) Filtro por Rango de Fechas
if (!empty($_GET['fecha_desde']) && !empty($_GET['fecha_hasta'])) {
  $desde = $conn->real_escape_string($_GET['fecha_desde']) . ' 00:00:00';
  $hasta = $conn->real_escape_string($_GET['fecha_hasta']) . ' 23:59:59';
  $where[] = "c.fecha BETWEEN '$desde' AND '$hasta'";
}

$whereSQL = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// 3. Consulta principal de compras
$queryCompras = "
    SELECT 
        c.id,
        c.numero_orden,
        c.numero_factura_proveedor,
        c.fecha,
        c.status,
        c.total,
        c.notas,
        COALESCE(pr.nombre, 'Sin Proveedor') AS nombre_proveedor,
        (
            SELECT GROUP_CONCAT(DISTINCT p.nombre SEPARATOR ', ')
            FROM detalle_compras dc
            INNER JOIN productos p ON dc.producto_id = p.id
            WHERE dc.compra_id = c.id
        ) AS productos_comprados
    FROM compras c
    LEFT JOIN proveedores pr ON c.proveedor_id = pr.id
    $whereSQL
    ORDER BY c.id DESC
";

$resCompras = $conn->query($queryCompras);

if (!$resCompras) {
  die("<div class='p-4 bg-red-100 text-red-700 font-bold'>Error MySQL: " . $conn->error . "</div>");
}
?>


<main class="pt-24 pb-32 px-8 w-full">
  <!-- Header Section -->
  <section class="mb-stack-lg animate-fade-in">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-gutter">
      <div>
        <h1 class="font-headline-md text-headline-md text-on-surface mb-2">Gestión de Compras</h1>
        <p class="text-on-surface-variant font-body-md">Administra el inventario y las órdenes con tus proveedores
          globales.</p>
      </div>
      <button
        id="abrir-modal-compra"
        class="bg-primary text-on-primary px-6 py-3 rounded-xl font-button flex items-center justify-center gap-2 shadow-xl shadow-primary/20 hover:bg-primary/90 active:scale-95 transition-all">
        <span class="material-symbols-outlined">add</span>
        Nueva Orden de Compra
      </button>
    </div>
  </section>

  <!-- Search & Filters -->
  <div class="flex lg:flex-row flex-col gap-3 mb-stack-md">

    <!-- Buscador -->
    <div class="relative flex-grow">
      <span class="top-1/2 left-4 absolute text-outline -translate-y-1/2 material-symbols-outlined">
        search
      </span>
      <input
        id="buscar-compras"
        class="bg-surface-container-lowest py-3 pr-4 pl-12 border focus:border-primary rounded-xl border-outline-variant/50 focus:ring-2 focus:ring-primary-container w-full font-body-md transition-all outline-none"
        placeholder="Buscar por #Factura o Proveedor..."
        type="text" />
    </div>

    <!-- Contenedor de Botones de Filtro (Fecha y Estados) -->
    <div class="flex items-center gap-3">

      <!-- 1. Botón Desplegable de Fecha -->
      <div class="relative flex-1 sm:flex-none">
        <button
          id="btn-filtro-fecha-compras"
          type="button"
          class="flex items-center justify-center gap-2 bg-surface-container-high hover:bg-surface-variant px-4 py-3 rounded-xl font-button text-button text-on-surface-variant active:scale-95 transition-all w-full">
          <span class="material-symbols-outlined text-[20px]">
            calendar_today
          </span>
          <span id="label-filtro-fecha">Fecha</span>
          <span class="material-symbols-outlined text-[18px]">
            expand_more
          </span>
        </button>

        <!-- Menú Dropdown Rango de Fechas -->
        <div
          id="menu-filtro-fecha-compras"
          class="hidden right-0 z-50 absolute bg-surface-bright shadow-xl mt-2 p-4 border border-outline-variant/20 rounded-2xl w-72">
          <p class="font-semibold text-xs text-on-surface mb-3">Filtrar por rango de fecha</p>

          <form id="form-filtro-fechas" method="GET" class="space-y-3">
            <div>
              <label class="block text-[11px] font-medium text-on-surface-variant mb-1">Desde:</label>
              <input
                type="date"
                name="fecha_desde"
                id="filtro_fecha_desde"
                class="w-full px-3 py-2 text-xs bg-surface-container-low border border-outline-variant/30 rounded-lg outline-none focus:border-primary">
            </div>
            <div>
              <label class="block text-[11px] font-medium text-on-surface-variant mb-1">Hasta:</label>
              <input
                type="date"
                name="fecha_hasta"
                id="filtro_fecha_hasta"
                class="w-full px-3 py-2 text-xs bg-surface-container-low border border-outline-variant/30 rounded-lg outline-none focus:border-primary">
            </div>

            <div class="flex gap-2 pt-1">
              <button
                type="button"
                id="btn-limpiar-fecha"
                class="flex-1 py-2 text-xs font-medium text-on-surface-variant hover:bg-surface-container-high rounded-lg transition-colors">
                Limpiar
              </button>
              <button
                type="submit"
                class="flex-1 py-2 text-xs font-medium bg-primary text-on-primary rounded-lg hover:bg-primary/90 transition-colors shadow-sm">
                Aplicar
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- 2. Botón Desplegable de Estados -->
      <div class="relative flex-1 sm:flex-none">
        <button
          id="btn-filtros-compras"
          type="button"
          class="flex items-center justify-center gap-2 bg-secondary-container px-4 py-3 rounded-xl font-button text-button text-on-secondary-container hover:opacity-90 active:scale-95 transition-all w-full">
          <span class="material-symbols-outlined text-[20px]">
            filter_list
          </span>
          <span>Filtros</span>
        </button>

        <!-- Menú Dropdown Estados -->
        <div
          id="menu-filtros-compras"
          class="hidden right-0 z-50 absolute bg-surface-bright shadow-xl mt-2 border border-outline-variant/20 rounded-2xl w-48 overflow-hidden py-1">

          <a
            href="?estado=todos"
            class="block hover:bg-surface-container-high px-4 py-2.5 w-full text-left text-sm font-medium text-on-surface transition-colors">
            Todos
          </a>

          <a
            href="?estado=pendientes"
            class="block hover:bg-surface-container-high px-4 py-2.5 w-full text-left text-sm font-medium text-on-surface transition-colors">
            Pendientes
          </a>

          <a
            href="?estado=recibidos"
            class="block hover:bg-surface-container-high px-4 py-2.5 w-full text-left text-sm font-medium text-on-surface transition-colors">
            Recibidos
          </a>

          <a
            href="?estado=cancelados"
            class="block hover:bg-surface-container-high px-4 py-2.5 w-full text-left text-sm font-medium text-on-surface transition-colors">
            Cancelados
          </a>

        </div>
      </div>

    </div>

  </div>


  <!-- Contenedor de Tarjetas de Compras (4 Columnas) -->
  <section id="contenedor-tarjetas-compras" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">

    <?php if ($resCompras && $resCompras->num_rows > 0): ?>
      <?php while ($compra = $resCompras->fetch_assoc()): ?>
        <?php
        $fechaFormateada = !empty($compra['fecha']) ? date("d M Y", strtotime($compra['fecha'])) : 'S/F';
        $estado = strtoupper(trim($compra['status'] ?? 'PENDIENTE'));
        $badgeClase = "bg-surface-container-high text-on-surface-variant";

        if ($estado === 'EN TRANSITO' || $estado === 'EN TRÁNSITO') {
          $badgeClase = "bg-secondary-container text-on-secondary-container";
        } elseif ($estado === 'RECIBIDO' || $estado === 'COMPLETADO') {
          $badgeClase = "bg-green-100 text-green-700";
        } elseif ($estado === 'CANCELADO') {
          $badgeClase = "bg-red-100 text-red-700";
        }

        $productosTexto = !empty($compra['productos_comprados']) ? $compra['productos_comprados'] : 'Sin productos asignados';
        $esFinalizable = in_array($estado, ['PENDIENTE', 'EN TRANSITO', 'EN TRÁNSITO']);

        // Datos limpios para el buscador
        $numOrden = strtolower(trim($compra['numero_orden'] ?? ''));
        $numFactura = strtolower(trim($compra['numero_factura_proveedor'] ?? ''));
        $nomProveedor = strtolower(trim($compra['nombre_proveedor'] ?? ''));
        ?>

        <!-- Card Individual (Clic abre el detalle) -->
        <div onclick="verDetalleCompra(<?= $compra['id'] ?>)"
          class="tarjeta-compra-item cursor-pointer glass-card relative p-4 rounded-xl flex flex-col justify-between gap-3 shadow-md hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300 border border-outline-variant/30 bg-surface-bright/90 group"
          data-orden="<?= htmlspecialchars($numOrden) ?>"
          data-factura="<?= htmlspecialchars($numFactura) ?>"
          data-proveedor="<?= htmlspecialchars($nomProveedor) ?>">

          <!-- Header: N° Orden, Estado y Menú 3 Puntos -->
          <div class="flex justify-between items-center gap-1.5" onclick="event.stopPropagation()">
            <span class="text-primary font-label-caps text-[11px] font-bold tracking-wider truncate flex-1" title="<?= htmlspecialchars($compra['numero_orden'] ?? '') ?>">
              #<?= htmlspecialchars($compra['numero_orden'] ?? 'S/N') ?>
            </span>

            <span class="px-2 py-0.5 rounded-full <?= $badgeClase ?> font-label-caps text-[9px] uppercase font-semibold whitespace-nowrap shadow-xs">
              <?= htmlspecialchars($compra['status'] ?? 'PENDIENTE') ?>
            </span>

            <!-- Botón de 3 Puntos (Dropdown) -->
            <div class="relative dropdown-compra-wrapper">
              <button
                type="button"
                onclick="toggleMenuCard(event, <?= $compra['id'] ?>)"
                class="w-7 h-7 flex items-center justify-center rounded-lg text-outline hover:text-on-surface hover:bg-surface-container-high active:scale-90 transition-all"
                title="Opciones">
                <span class="material-symbols-outlined text-[18px]">more_vert</span>
              </button>

              <!-- Menú Flotante de Acciones -->
              <div
                id="menu-card-<?= $compra['id'] ?>"
                class="hidden menu-card-flotante absolute right-0 top-8 z-50 bg-surface-bright border border-outline-variant/30 shadow-2xl rounded-xl py-1.5 w-48 animate-fade-in text-left">

                <!-- Botón Ver Detalle (SIEMPRE DISPONIBLE) -->
                <button
                  type="button"
                  onclick="verDetalleCompra(<?= $compra['id'] ?>)"
                  class="w-full px-3 py-2 text-left text-xs font-medium text-on-surface hover:bg-surface-container-high flex items-center gap-2 transition-colors">
                  <span class="material-symbols-outlined text-[16px] text-primary">visibility</span>
                  <span>Ver Factura / Detalle</span>
                </button>

                <?php if ($esFinalizable): ?>
                  <div class="my-1 border-t border-outline-variant/20"></div>

                  <!-- Botón Finalizar / Recibir -->
                  <button
                    type="button"
                    onclick="cambiarEstadoCompra(<?= $compra['id'] ?>, 'RECIBIDO', '<?= htmlspecialchars($compra['numero_orden']) ?>')"
                    class="w-full px-3 py-2 text-left text-xs font-medium text-green-700 hover:bg-green-50 flex items-center gap-2 transition-colors">
                    <span class="material-symbols-outlined text-[16px] text-green-600">check_circle</span>
                    <span>Finalizar Compra</span>
                  </button>

                  <!-- Botón Cancelar -->
                  <button
                    type="button"
                    onclick="cambiarEstadoCompra(<?= $compra['id'] ?>, 'CANCELADO', '<?= htmlspecialchars($compra['numero_orden']) ?>')"
                    class="w-full px-3 py-2 text-left text-xs font-medium text-error hover:bg-error/10 flex items-center gap-2 transition-colors">
                    <span class="material-symbols-outlined text-[16px] text-error">cancel</span>
                    <span>Cancelar Compra</span>
                  </button>
                <?php endif; ?>

              </div>
            </div>
          </div>

          <!-- Info Proveedor y Productos -->
          <div>
            <p class="text-on-surface-variant text-[10px] font-label-caps opacity-60 uppercase truncate">
              <?= htmlspecialchars($compra['nombre_proveedor']) ?>
              <?php if (!empty($compra['numero_factura_proveedor'])): ?>
                <span class="normal-case opacity-75 font-normal">· (Fac: <?= htmlspecialchars($compra['numero_factura_proveedor']) ?>)</span>
              <?php endif; ?>
            </p>
            <h3 class="font-title-sm text-sm font-semibold text-on-surface line-clamp-2 mt-0.5 group-hover:text-primary transition-colors" title="<?= htmlspecialchars($productosTexto) ?>">
              <?= htmlspecialchars($productosTexto) ?>
            </h3>
          </div>

          <!-- Footer: Fecha y Total -->
          <div class="grid grid-cols-2 gap-2 border-t border-outline-variant/20 pt-2.5 mt-auto">
            <div>
              <p class="text-on-surface-variant text-[10px] font-label-caps opacity-60">FECHA</p>
              <p class="text-xs font-medium text-on-surface"><?= $fechaFormateada ?></p>
            </div>
            <div class="text-right">
              <p class="text-on-surface-variant text-[10px] font-label-caps opacity-60">TOTAL</p>
              <p class="text-xs font-bold text-primary">C$ <?= number_format((float)($compra['total'] ?? 0), 2) ?></p>
            </div>
          </div>

        </div>

      <?php endwhile; ?>
    <?php else: ?>
      <div class="col-span-full py-16 flex flex-col items-center justify-center text-center">
        <span class="material-symbols-outlined text-outline text-5xl mb-2">receipt_long</span>
        <h3 class="text-base font-semibold text-on-surface">No hay órdenes de compra registradas</h3>
        <p class="text-xs text-on-surface-variant mt-1">Registra una nueva compra desde el botón superior.</p>
      </div>
    <?php endif; ?>

    <!-- Mensaje flotante cuando no hay resultados en la búsqueda -->
    <div id="mensaje-sin-resultados-busqueda" class="hidden col-span-full py-12 flex flex-col items-center justify-center text-center">
      <span class="material-symbols-outlined text-outline text-4xl mb-1">search_off</span>
      <p class="text-sm font-semibold text-on-surface">No se encontraron resultados</p>
      <p class="text-xs text-on-surface-variant">Ninguna compra coincide con ese número de factura o proveedor.</p>
    </div>

  </section>

</main>




<!-- =========================================================
     MODAL - REALIZAR COMPRA A PROVEEDOR (HEADER COMPACTO)
========================================================= -->
<div id="modal-compra-proveedor" class="hidden z-[999] fixed inset-0 justify-center items-center p-3 sm:p-4">

  <!-- BACKDROP -->
  <div id="cerrar-modal-compra-fondo" class="absolute inset-0 bg-on-background/40 backdrop-blur-sm"></div>

  <!-- MODAL CONTAINER -->
  <main class="z-20 relative flex flex-col bg-surface-bright shadow-[0_30px_60px_rgba(123,84,85,0.12)] rounded-[24px] w-full max-w-[1100px] h-[94vh] max-h-[920px] overflow-hidden animate-slide-up">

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
      <div class="absolute inset-0 bg-gradient-to-t from-surface-bright via-surface-bright/75 to-black/35"></div>

      <!-- BOTÓN CERRAR SUPERIOR DERECHO -->
      <button
        id="cerrar-modal-compra"
        type="button"
        class="absolute top-3 right-4 z-10 flex justify-center items-center bg-surface-bright/80 hover:bg-surface-bright backdrop-blur-md rounded-full w-8 h-8 text-on-surface-variant shadow-sm active:scale-90 transition-all"
        title="Cerrar">
        <span class="material-symbols-outlined text-base">close</span>
      </button>

      <!-- TEXTO Y BADGES DENTRO DEL HEADER (MÁS ARRIBA Y COMPACTO) -->
      <div class="absolute bottom-2.5 left-5 right-14 flex items-center justify-between">
        <div>
          <div class="flex items-center gap-2.5">
            <h2 class="font-bold text-on-surface text-lg sm:text-xl drop-shadow-sm">Nueva Compra</h2>
            <!-- BADGE DE NÚMERO DE ORDEN -->
            <span id="compra_numero_orden_badge" class="flex items-center gap-1 bg-surface-bright/90 backdrop-blur-md px-2.5 py-0.5 border border-primary/30 rounded-full font-bold text-primary text-[11px] shadow-sm tracking-wider">
              <span class="material-symbols-outlined text-[13px]">shopping_bag</span>
              <span id="badge_codigo_texto">#Cargando...</span>
            </span>
          </div>
          <p class="text-on-surface-variant text-[11px] mt-0.5">Selecciona el proveedor y abastece el inventario de fragancias</p>
        </div>
      </div>

    </div>

    <!-- =====================================================
         FORMULARIO Y CUERPO PRINCIPAL
    ====================================================== -->
    <form id="form-nueva-compra" class="flex flex-col flex-1 min-h-0 overflow-hidden">

      <!-- ÁREA DE CONTENIDO (PADDINGS OPTIMIZADOS PARA MÁS ALTURA ÚTIL) -->
      <div class="flex-1 p-3.5 sm:p-4 min-h-0 overflow-hidden">
        <div class="gap-4 grid grid-cols-1 lg:grid-cols-2 h-full min-h-0">

          <!-- =================================================
               COLUMNA IZQUIERDA: PROVEEDOR Y CATÁLOGO
          ================================================== -->
          <section class="flex flex-col h-full min-h-0">

            <!-- CABECERA: PROVEEDOR Y FACTURA -->
            <div class="gap-3 grid grid-cols-1 sm:grid-cols-2 mb-3 shrink-0">

              <!-- SELECTOR DE PROVEEDOR -->
              <div>
                <label class="block mb-1 font-medium text-on-surface-variant text-xs">
                  Proveedor <span class="text-error">*</span>
                </label>
                <div class="relative">
                  <select id="compra_proveedor_id" name="proveedor_id" required class="bg-surface-container-low px-3.5 pr-8 border border-outline-variant/30 focus:border-primary rounded-xl outline-none focus:ring-2 focus:ring-primary/20 w-full h-10 text-on-surface text-xs appearance-none transition-all">
                    <option value="">Seleccionar proveedor</option>

                    <?php
                    if ($resProveedores && $resProveedores->num_rows > 0):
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
                <label class="block mb-1 font-medium text-on-surface-variant text-xs">
                  N° Factura <span class="text-outline/70">(Opcional)</span>
                </label>
                <input type="text" id="compra_numero_factura" name="numero_factura_proveedor" placeholder="Ej: FAC-102" class="bg-surface-container-low px-3.5 border border-outline-variant/30 focus:border-primary rounded-xl outline-none focus:ring-2 focus:ring-primary/20 w-full h-10 text-on-surface text-xs transition-all">
              </div>

            </div>

            <!-- CONTENEDOR DE PRODUCTOS DEL PROVEEDOR -->
            <div class="flex flex-col flex-1 bg-surface-container-low/50 border border-outline-variant/20 rounded-2xl min-h-0 overflow-hidden">

              <!-- HEADER CATÁLOGO (FIJO) -->
              <div class="flex justify-between items-center px-4 py-2.5 border-outline-variant/20 border-b shrink-0 bg-surface-bright/50">
                <div>
                  <h3 class="font-semibold text-on-surface text-xs sm:text-sm">Productos del proveedor</h3>
                  <p class="text-[10px] text-on-surface-variant">Clic en el botón (+) para agregar al pedido</p>
                </div>
                <span id="cant-productos-disponibles" class="flex justify-center items-center bg-primary/10 rounded-full w-6 h-6 font-bold text-primary text-[11px]">
                  0
                </span>
              </div>

              <!-- LISTA SCROLLABLE DE PRODUCTOS DISPONIBLES -->
              <div id="lista-productos-proveedor" class="flex-1 space-y-2 p-2.5 overflow-y-auto">
                <div class="py-10 text-center text-on-surface-variant text-xs">
                  Selecciona un proveedor para ver sus productos disponibles
                </div>
              </div>

            </div>

          </section>

          <!-- =================================================
               COLUMNA DERECHA: CARRITO Y TOTAL FIJO
          ================================================== -->
          <section class="flex flex-col flex-1 bg-surface-container-low/50 border border-outline-variant/20 rounded-2xl h-full min-h-0 overflow-hidden">

            <!-- HEADER CARRITO (FIJO) -->
            <div class="flex justify-between items-center px-4 py-2.5 border-outline-variant/20 border-b shrink-0 bg-surface-bright/50">
              <div>
                <h3 class="font-semibold text-on-surface text-xs sm:text-sm">Productos a comprar</h3>
                <p class="text-[10px] text-on-surface-variant">Ajusta cantidad y precio costo</p>
              </div>
              <span id="cant-items-carrito" class="flex justify-center items-center bg-primary rounded-full w-6 h-6 font-bold text-on-primary text-[11px]">
                0
              </span>
            </div>

            <!-- CONTENEDOR SCROLLABLE DEL CARRITO DINÁMICO -->
            <div id="contenedor-carrito-compra" class="flex-1 space-y-2 p-2.5 overflow-y-auto">

              <!-- MENSAJE DE CARRITO VACÍO -->
              <div id="carrito-vacio-msg" class="flex flex-col justify-center items-center py-12 text-center text-on-surface-variant">
                <span class="mb-1 text-2xl text-outline material-symbols-outlined">shopping_cart</span>
                <p class="font-medium text-xs">El carrito de compra está vacío</p>
                <p class="mt-0.5 text-[10px] text-outline">Agrega productos desde la columna izquierda</p>
              </div>

            </div>

            <!-- TOTAL COMPRA (FIJO) -->
            <div class="bg-surface-bright px-4 py-2.5 border-outline-variant/20 border-t shrink-0">
              <div class="flex justify-between items-center">
                <span class="font-semibold text-on-surface-variant text-xs tracking-wide uppercase">Total de compra</span>
                <span id="compra_total_texto" class="font-bold text-primary text-lg sm:text-xl">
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
      <div class="flex sm:flex-row flex-col gap-2.5 bg-surface-bright px-5 py-3 border-outline-variant/20 border-t shrink-0">

        <button id="btn-cancelar-compra" type="button" class="sm:order-1 order-2 hover:bg-surface-variant py-2 border border-outline-variant/30 rounded-xl w-full sm:w-auto sm:min-w-[130px] font-medium text-on-surface-variant text-xs sm:text-sm active:scale-[0.98] transition-all">
          Cancelar
        </button>

        <button id="btn-registrar-compra" type="submit" class="sm:order-2 order-1 bg-primary hover:bg-primary/90 shadow-sm py-2 rounded-xl w-full sm:flex-1 font-medium text-on-primary text-xs sm:text-sm active:scale-[0.98] transition-all">
          Registrar Compra
        </button>

      </div>

    </form>

  </main>

</div>



<!-- =========================================================
     MODAL: FINALIZAR / RECIBIR ORDEN DE COMPRA (PERFUMERÍA)
========================================================= -->
<div id="modal-finalizar-compra" class="hidden z-[999] fixed inset-0 justify-center items-center p-3 sm:p-4">

  <!-- BACKDROP -->
  <div onclick="cerrarModalFinalizar()" class="absolute inset-0 bg-on-background/40 backdrop-blur-sm"></div>

  <!-- MODAL CONTAINER -->
  <main class="z-20 relative flex flex-col bg-surface-bright shadow-[0_30px_60px_rgba(123,84,85,0.12)] rounded-[24px] w-full max-w-[650px] max-h-[92vh] overflow-hidden animate-slide-up">

    <!-- HEADER PANORÁMICO -->
    <div class="relative h-20 sm:h-22 shrink-0 overflow-hidden">
      <!-- FOTO DE CABECERA (FRASCOS DE PERFUME DORADOS) -->
      <img
        src="https://images.unsplash.com/photo-1547887537-6158d64c35b3?auto=format&fit=crop&w=1200&q=80"
        class="w-full h-full object-cover object-center brightness-90"
        alt="Recepción de Fragancias">

      <!-- GRADIENT OVERLAY -->
      <div class="absolute inset-0 bg-gradient-to-t from-surface-bright via-surface-bright/75 to-black/35"></div>

      <!-- BOTÓN CERRAR SUPERIOR DERECHO -->
      <button
        type="button"
        onclick="cerrarModalFinalizar()"
        class="absolute top-3 right-4 z-10 flex justify-center items-center bg-surface-bright/80 hover:bg-surface-bright backdrop-blur-md rounded-full w-8 h-8 text-on-surface-variant shadow-sm active:scale-90 transition-all"
        title="Cerrar">
        <span class="material-symbols-outlined text-base">close</span>
      </button>

      <!-- TEXTO Y BADGES DEL HEADER -->
      <div class="absolute bottom-2.5 left-5 right-14 flex items-center justify-between">
        <div>
          <div class="flex items-center gap-2.5">
            <h2 class="font-bold text-on-surface text-lg sm:text-xl drop-shadow-sm">Finalizar y Recibir Compra</h2>
            <span id="badge_finalizar_orden" class="flex items-center gap-1 bg-surface-bright/90 backdrop-blur-md px-2.5 py-0.5 border border-primary/30 rounded-full font-bold text-primary text-[11px] shadow-sm tracking-wider">
              <span class="material-symbols-outlined text-[13px]">verified</span>
              <span id="finalizar_codigo_texto">#Cargando...</span>
            </span>
          </div>
          <p class="text-on-surface-variant text-[11px] mt-0.5">Verifica la entrega física de los perfumes para ingresar el stock</p>
        </div>
      </div>
    </div>

    <!-- FORMULARIO Y CONTENIDO -->
    <form id="form-confirmar-recepcion" class="flex flex-col flex-1 min-h-0 overflow-hidden">
      <input type="hidden" id="finalizar_compra_id">

      <div class="p-4 sm:p-5 space-y-4 overflow-y-auto flex-1 min-h-0">

        <!-- N° FACTURA DEL PROVEEDOR (OBLIGATORIO) -->
        <div>
          <label class="block mb-1 font-medium text-on-surface-variant text-xs">
            N° de Factura del Proveedor <span class="text-error">*</span>
          </label>
          <input type="text" id="finalizar_numero_factura" placeholder="Ej: FAC-PROV-9082"
            class="bg-surface-container-low px-3.5 border border-outline-variant/30 focus:border-primary rounded-xl outline-none focus:ring-2 focus:ring-primary/20 w-full h-10 text-on-surface text-xs transition-all">
          <p class="text-[10px] text-outline mt-1">Ingresa el folio o número de comprobante físico emitido por el proveedor.</p>
        </div>

        <!-- LISTA DE PRODUCTOS Y VERIFICACIÓN DE CANTIDADES -->
        <div>
          <label class="block mb-1 font-medium text-on-surface-variant text-xs">
            Verificación de Productos Recibidos <span class="text-error">*</span>
          </label>
          <div class="border border-outline-variant/20 rounded-2xl overflow-hidden bg-surface-container-low/50">
            <div id="lista-productos-recepcion" class="divide-y divide-outline-variant/20 max-h-52 overflow-y-auto p-2 space-y-1.5">
              <!-- Cargado dinámicamente vía JS -->
            </div>
          </div>
          <p class="text-[10px] text-outline mt-1">La cantidad recibida debe coincidir exactamente con lo solicitado.</p>
        </div>

        <!-- NOTAS U OBSERVACIONES -->
        <div>
          <label class="block mb-1 font-medium text-on-surface-variant text-xs">
            Notas u Observaciones <span class="text-outline/70">(Opcional)</span>
          </label>
          <textarea id="finalizar_notas" rows="2" placeholder="Ej: Fragancias recibidas en perfecto estado, empaques y celofán sellados..."
            class="bg-surface-container-low p-3 border border-outline-variant/30 focus:border-primary rounded-xl outline-none focus:ring-2 focus:ring-primary/20 w-full text-on-surface text-xs resize-none transition-all"></textarea>
        </div>

      </div>

      <!-- FOOTER -->
      <div class="flex sm:flex-row flex-col gap-2.5 bg-surface-bright px-5 py-3 border-outline-variant/20 border-t shrink-0">
        <button type="button" onclick="cerrarModalFinalizar()" class="sm:order-1 order-2 hover:bg-surface-variant py-2 border border-outline-variant/30 rounded-xl w-full sm:w-auto sm:min-w-[120px] font-medium text-on-surface-variant text-xs sm:text-sm active:scale-[0.98] transition-all">
          Volver
        </button>
        <button type="submit" id="btn-submit-finalizar" class="sm:order-2 order-1 bg-primary hover:bg-primary/90 shadow-sm py-2 rounded-xl w-full sm:flex-1 font-medium text-on-primary text-xs sm:text-sm active:scale-[0.98] transition-all">
          Confirmar e Ingresar Stock
        </button>
      </div>

    </form>

  </main>
</div>


<!-- =========================================================
     MODAL: CANCELAR ORDEN DE COMPRA (PERFUMERÍA DARK AESTHETIC)
========================================================= -->
<div id="modal-cancelar-compra" class="hidden z-[999] fixed inset-0 justify-center items-center p-3 sm:p-4">

  <!-- BACKDROP -->
  <div onclick="cerrarModalCancelar()" class="absolute inset-0 bg-on-background/40 backdrop-blur-sm"></div>

  <!-- MODAL CONTAINER -->
  <main class="z-20 relative flex flex-col bg-surface-bright shadow-[0_30px_60px_rgba(123,84,85,0.12)] rounded-[24px] w-full max-w-[500px] overflow-hidden animate-slide-up">

    <!-- HEADER PANORÁMICO -->
    <div class="relative h-20 sm:h-22 shrink-0 overflow-hidden">
      <!-- FOTO DE CABECERA (FRASCO DE PERFUME DARK/SMOKY) -->
      <img
        src="https://images.unsplash.com/photo-1523293182086-7651a899d37f?auto=format&fit=crop&w=1200&q=80"
        class="w-full h-full object-cover object-center brightness-75"
        alt="Cancelar Compra de Fragancias">

      <!-- GRADIENT OVERLAY -->
      <div class="absolute inset-0 bg-gradient-to-t from-surface-bright via-surface-bright/75 to-black/40"></div>

      <!-- BOTÓN CERRAR SUPERIOR DERECHO -->
      <button
        type="button"
        onclick="cerrarModalCancelar()"
        class="absolute top-3 right-4 z-10 flex justify-center items-center bg-surface-bright/80 hover:bg-surface-bright backdrop-blur-md rounded-full w-8 h-8 text-on-surface-variant shadow-sm active:scale-90 transition-all"
        title="Cerrar">
        <span class="material-symbols-outlined text-base">close</span>
      </button>

      <!-- TEXTO Y BADGES DEL HEADER -->
      <div class="absolute bottom-2.5 left-5 right-14 flex items-center justify-between">
        <div>
          <div class="flex items-center gap-2.5">
            <h2 class="font-bold text-error text-lg sm:text-xl drop-shadow-sm">Cancelar Orden</h2>
            <span id="badge_cancelar_orden" class="flex items-center gap-1 bg-surface-bright/90 backdrop-blur-md px-2.5 py-0.5 border border-error/30 rounded-full font-bold text-error text-[11px] shadow-sm tracking-wider">
              <span class="material-symbols-outlined text-[13px]">cancel</span>
              <span id="cancelar_codigo_texto">#Cargando...</span>
            </span>
          </div>
          <p class="text-on-surface-variant text-[11px] mt-0.5">La orden se anulará sin alterar las existencias de inventario</p>
        </div>
      </div>
    </div>

    <!-- FORMULARIO Y CONTENIDO -->
    <form id="form-confirmar-cancelacion" class="flex flex-col flex-1 min-h-0 overflow-hidden">
      <input type="hidden" id="cancelar_compra_id">

      <div class="p-4 sm:p-5 space-y-3.5">
        <p class="text-xs text-on-surface-variant">
          Indica el motivo por el cual se cancela esta orden de compra para dejar constancia en la auditoría del sistema:
        </p>

        <div>
          <label class="block mb-1 font-medium text-on-surface-variant text-xs">
            Motivo de Cancelación <span class="text-error">*</span>
          </label>
          <textarea id="cancelar_motivo_nota" rows="3" required placeholder="Ej: Proveedor notificó falta de stock, pedido duplicado por error..."
            class="bg-surface-container-low p-3 border border-outline-variant/30 focus:border-error rounded-xl outline-none focus:ring-2 focus:ring-error/20 w-full text-on-surface text-xs resize-none transition-all"></textarea>
        </div>
      </div>

      <!-- FOOTER -->
      <div class="flex sm:flex-row flex-col gap-2.5 bg-surface-bright px-5 py-3 border-outline-variant/20 border-t shrink-0">
        <button type="button" onclick="cerrarModalCancelar()" class="sm:order-1 order-2 hover:bg-surface-variant py-2 border border-outline-variant/30 rounded-xl w-full sm:w-auto sm:min-w-[120px] font-medium text-on-surface-variant text-xs sm:text-sm active:scale-[0.98] transition-all">
          Volver
        </button>
        <button type="submit" id="btn-submit-cancelar" class="sm:order-2 order-1 bg-error hover:bg-error/90 shadow-sm py-2 rounded-xl w-full sm:flex-1 font-medium text-on-error text-xs sm:text-sm active:scale-[0.98] transition-all">
          Sí, Cancelar Orden
        </button>
      </div>

    </form>

  </main>
</div>


<!-- =========================================================
     MODAL: VER DETALLE / FACTURA COMPLETA DE COMPRA
========================================================= -->
<div id="modal-ver-detalle-compra" class="hidden z-[999] fixed inset-0 justify-center items-center p-3 sm:p-4">

  <!-- BACKDROP (SIN EVENTO CLICK PARA EVITAR CIERRES ACCIDENTALES) -->
  <div class="absolute inset-0 bg-on-background/40 backdrop-blur-sm"></div>

  <!-- MODAL CONTAINER -->
  <main class="z-20 relative flex flex-col bg-surface-bright shadow-[0_30px_60px_rgba(123,84,85,0.12)] rounded-[24px] w-full max-w-[750px] max-h-[92vh] overflow-hidden animate-slide-up">

    <!-- HEADER PANORÁMICO -->
    <div class="relative h-20 sm:h-22 shrink-0 overflow-hidden print:hidden">
      <!-- FOTO DE CABECERA PERFUMERÍA -->
      <img
        src="https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=1200&q=80"
        class="w-full h-full object-cover object-center brightness-90"
        alt="Detalle de Compra">

      <!-- GRADIENT OVERLAY -->
      <div class="absolute inset-0 bg-gradient-to-t from-surface-bright via-surface-bright/75 to-black/35"></div>

      <!-- BOTÓN CERRAR (X) SUPERIOR DERECHO -->
      <button 
        type="button" 
        onclick="cerrarModalDetalle()" 
        class="absolute top-3 right-4 z-10 flex justify-center items-center bg-surface-bright/80 hover:bg-surface-bright backdrop-blur-md rounded-full w-8 h-8 text-on-surface-variant shadow-sm active:scale-90 transition-all"
        title="Cerrar">
        <span class="material-symbols-outlined text-base">close</span>
      </button>

      <!-- TEXTO Y BADGES DEL HEADER -->
      <div class="absolute bottom-2.5 left-5 right-14 flex items-center justify-between">
        <div>
          <div class="flex items-center gap-2.5">
            <h2 class="font-bold text-on-surface text-lg sm:text-xl drop-shadow-sm">Comprobante de Compra</h2>
            <span id="detalle_badge_orden" class="flex items-center gap-1 bg-surface-bright/90 backdrop-blur-md px-2.5 py-0.5 border border-primary/30 rounded-full font-bold text-primary text-[11px] shadow-sm tracking-wider">
              <span class="material-symbols-outlined text-[13px]">receipt</span>
              <span id="detalle_txt_orden">#Cargando...</span>
            </span>
          </div>
          <p class="text-on-surface-variant text-[11px] mt-0.5">Información completa de la orden y productos adquiridos</p>
        </div>
      </div>
    </div>

    <!-- CUERPO IMPRIMIBLE Y SCROLLABLE -->
    <div id="imprimible-comprobante-compra" class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1 min-h-0">
      
      <!-- DATOS PRINCIPALES DE LA COMPRA (GRID 2x2) -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-surface-container-low p-3.5 rounded-2xl border border-outline-variant/20">
        <div>
          <p class="text-[10px] uppercase font-bold text-on-surface-variant opacity-60">Proveedor</p>
          <p id="detalle_txt_proveedor" class="text-xs font-semibold text-on-surface mt-0.5 truncate">---</p>
        </div>
        <div>
          <p class="text-[10px] uppercase font-bold text-on-surface-variant opacity-60">N° Factura Prov.</p>
          <p id="detalle_txt_factura" class="text-xs font-semibold text-primary mt-0.5 truncate">S/N</p>
        </div>
        <div>
          <p class="text-[10px] uppercase font-bold text-on-surface-variant opacity-60">Fecha Emisión</p>
          <p id="detalle_txt_fecha" class="text-xs font-medium text-on-surface mt-0.5">---</p>
        </div>
        <div>
          <p class="text-[10px] uppercase font-bold text-on-surface-variant opacity-60">Estado</p>
          <span id="detalle_txt_estado_badge" class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase">---</span>
        </div>
      </div>

      <!-- TABLA DE PRODUCTOS ADQUIRIDOS -->
      <div>
        <h4 class="text-xs font-bold text-on-surface mb-2 uppercase tracking-wide">Productos de la Orden</h4>
        <div class="border border-outline-variant/20 rounded-2xl overflow-hidden bg-surface-container-low/50">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-outline-variant/20 bg-surface-bright/70 text-[10px] font-bold text-on-surface-variant uppercase tracking-wider">
                <th class="py-2.5 px-3">Producto</th>
                <th class="py-2.5 px-2 text-center">Cant.</th>
                <th class="py-2.5 px-3 text-right">Costo Unit.</th>
                <th class="py-2.5 px-3 text-right">Subtotal</th>
              </tr>
            </thead>
            <tbody id="detalle_tabla_productos" class="divide-y divide-outline-variant/20 text-xs">
              <!-- Cargado dinámicamente vía JS -->
            </tbody>
          </table>
        </div>
      </div>

      <!-- RESUMEN DE TOTALES Y NOTAS -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
        <!-- BLOQUE DE NOTAS / OBSERVACIONES -->
        <div id="detalle_bloque_notas" class="bg-surface-container-low p-3 rounded-2xl border border-outline-variant/20 text-xs">
          <p class="font-bold text-[10px] uppercase text-on-surface-variant opacity-70 mb-1">Notas / Observaciones</p>
          <p id="detalle_txt_notas" class="text-on-surface italic text-[11px]">Sin observaciones registradas.</p>
        </div>

        <!-- TOTALES -->
        <div class="bg-surface-container-low p-3.5 rounded-2xl border border-outline-variant/20 flex flex-col justify-between">
          <div class="flex justify-between items-center text-xs text-on-surface-variant mb-1">
            <span>Total Unidades:</span>
            <b id="detalle_txt_total_unidades" class="text-on-surface font-semibold">0</b>
          </div>
          <div class="flex justify-between items-center pt-2 border-t border-outline-variant/20">
            <span class="text-xs font-bold uppercase tracking-wider text-on-surface">Total Compra:</span>
            <span id="detalle_txt_total_general" class="text-base font-bold text-primary">C$ 0.00</span>
          </div>
        </div>
      </div>

    </div>

    <!-- FOOTER CON BOTÓN DE IMPRESIÓN Y BOTÓN CERRAR -->
    <div class="flex justify-between items-center gap-2.5 bg-surface-bright px-5 py-3.5 border-outline-variant/20 border-t shrink-0">
      <button type="button" onclick="imprimirComprobanteCompra()" class="flex items-center gap-1.5 px-4 py-2 text-xs font-semibold bg-surface-container-high hover:bg-surface-variant text-on-surface rounded-xl transition">
        <span class="material-symbols-outlined text-[16px]">print</span>
        <span>Imprimir Comprobante</span>
      </button>

      <button type="button" onclick="cerrarModalDetalle()" class="px-5 py-2 text-xs font-semibold bg-primary text-on-primary rounded-xl hover:bg-primary/90 shadow-sm transition">
        Cerrar
      </button>
    </div>

  </main>
</div>



<script src="../../assets/js/compras.js"></script>


<?php include 'includes/footer.php'; ?>