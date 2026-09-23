<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';

require_once __DIR__ . '/../../config/conexion.php';

$usuarioId = intval($_SESSION['usuario_id'] ?? 1);

// 1. Verificar si el usuario actual tiene una caja ABIERTA
$queryCaja = "SELECT id, monto_inicial, fecha_apertura FROM cajas WHERE usuario_id = ? AND status = 'ABIERTA' ORDER BY id DESC LIMIT 1";
$stmtCaja = $conn->prepare($queryCaja);
$stmtCaja->bind_param("i", $usuarioId);
$stmtCaja->execute();
$cajaAbierta = $stmtCaja->get_result()->fetch_assoc();
$stmtCaja->close();

$hayCajaAbierta = !empty($cajaAbierta);
$cajaIdActual = $hayCajaAbierta ? intval($cajaAbierta['id']) : 0;

// 2. Obtener clientes activos (Cliente General primero)
$queryClientes = "SELECT id, nombre, telefono, cedula_ruc FROM clientes WHERE activo = 1 ORDER BY (id = 1) DESC, nombre ASC";
$resClientes   = $conn->query($queryClientes);

// 3. Obtener productos activos con stock disponible (Precios en Dólares)
$queryProductos = "
    SELECT p.id, p.sku, p.nombre, p.descripcion, p.precio_venta, p.stock_actual, p.imagen_url, c.nombre AS categoria_nombre
    FROM productos p
    LEFT JOIN categorias c ON p.categoria_id = c.id
    WHERE p.activo = 1
    ORDER BY p.stock_actual DESC, p.nombre ASC
";
$resProductos = $conn->query($queryProductos);
?>

<main class="pt-24 pb-32 px-8 w-full">
  <div class="max-w-7xl mx-auto">

    <!-- Header y Estado de Caja -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h2 class="text-xl sm:text-2xl font-bold text-on-surface">Punto de Venta / Facturación</h2>
        <p class="text-xs sm:text-sm text-on-surface-variant">Venta directa en mostrador de fragancias exclusivas</p>
      </div>

      <div class="flex items-center gap-2.5">
        <?php if ($hayCajaAbierta): ?>
          <div class="flex items-center gap-2 bg-green-50 border border-green-200/80 px-3 py-1.5 rounded-xl shadow-xs">
            <span class="w-2.5 h-2.5 rounded-full bg-green-600 animate-pulse"></span>
            <span class="text-xs font-bold text-green-800">Caja #<?= $cajaIdActual ?> Abierta</span>
            <span class="text-[11px] text-green-700/80 hidden sm:inline">(Base: $ <?= number_format((float)$cajaAbierta['monto_inicial'], 2) ?>)</span>
          </div>

          <button
            type="button"
            onclick="abrirModalCierreCaja(<?= $cajaIdActual ?>)"
            class="px-3 py-1.5 bg-surface-container-high hover:bg-error/15 text-on-surface-variant hover:text-error border border-outline-variant/30 rounded-xl text-xs font-semibold flex items-center gap-1.5 transition-all active:scale-95"
            title="Cerrar turno de caja">
            <span class="material-symbols-outlined text-[16px]">lock</span>
            <span>Cerrar Caja</span>
          </button>
        <?php else: ?>
          <div class="flex items-center gap-2 bg-amber-50 border border-amber-200/80 px-3 py-1.5 rounded-xl shadow-xs">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-600"></span>
            <span class="text-xs font-bold text-amber-800">Caja Cerrada</span>
          </div>

          <button
            type="button"
            onclick="abrirModalAperturaCaja()"
            class="px-4 py-2 bg-primary hover:bg-primary/90 text-on-primary rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm active:scale-95 transition-all">
            <span class="material-symbols-outlined text-[16px]">point_of_sale</span>
            <span>Abrir Caja de Turno</span>
          </button>
        <?php endif; ?>
      </div>
    </div>

    <!-- Bloqueo si la caja está cerrada -->
    <?php if (!$hayCajaAbierta): ?>
      <div class="bg-surface-bright border border-outline-variant/30 rounded-3xl p-12 text-center shadow-sm max-w-2xl mx-auto my-6 space-y-4 animate-fade-in">
        <div class="w-16 h-16 rounded-2xl bg-primary/10 text-primary flex items-center justify-center mx-auto shadow-inner">
          <span class="material-symbols-outlined text-3xl">point_of_sale</span>
        </div>
        <div>
          <h3 class="text-lg font-bold text-on-surface">No hay un turno de caja activo</h3>
          <p class="text-xs text-on-surface-variant mt-1 max-w-md mx-auto">
            Para realizar ventas, registrar pagos e ingresar movimientos al inventario, primero debes abrir el turno indicando tu fondo o caja inicial en dólares ($).
          </p>
        </div>
        <button
          type="button"
          onclick="abrirModalAperturaCaja()"
          class="px-6 py-3 bg-primary hover:bg-primary/90 text-on-primary rounded-xl text-xs sm:text-sm font-bold shadow-md hover:shadow-lg active:scale-95 transition-all inline-flex items-center gap-2">
          <span class="material-symbols-outlined text-[18px]">key</span>
          <span>Abrir Turno de Caja Ahora</span>
        </button>
      </div>
    <?php else: ?>

      <div class="grid grid-cols-12 gap-6">

        <!-- COLUMNA IZQUIERDA: BUSCADOR Y CATÁLOGO DE PERFUMES -->
        <div class="col-span-12 lg:col-span-7 space-y-4">
          <div class="relative">
            <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline">search</span>
            <input
              id="buscar-producto-pos"
              type="text"
              class="w-full pl-11 pr-4 py-3.5 bg-surface-bright border border-outline-variant/30 rounded-2xl focus:border-primary focus:ring-2 focus:ring-primary/20 text-xs sm:text-sm text-on-surface outline-none shadow-xs transition-all placeholder:text-outline"
              placeholder="Buscar por nombre de perfume o SKU..." />
          </div>

          <div id="grid-productos-pos" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 max-h-[calc(100vh-280px)] overflow-y-auto pr-1">
            <?php if ($resProductos && $resProductos->num_rows > 0): ?>
              <?php while ($prod = $resProductos->fetch_assoc()): ?>
                <?php
                $stock = intval($prod['stock_actual']);
                $agotado = ($stock <= 0);
                $imgUrl = !empty($prod['imagen_url']) ? "/Tienda_perfumenes/" . htmlspecialchars($prod['imagen_url']) : null;
                ?>
                <div
                  class="pos-card-item glass-card p-3.5 rounded-2xl border border-outline-variant/25 bg-surface-bright/90 flex gap-3 shadow-xs hover:shadow-md transition-all duration-300 <?= $agotado ? 'opacity-50 pointer-events-none' : '' ?>"
                  data-id="<?= $prod['id'] ?>"
                  data-sku="<?= strtolower(htmlspecialchars($prod['sku'] ?? '')) ?>"
                  data-nombre="<?= strtolower(htmlspecialchars($prod['nombre'])) ?>"
                  data-precio="<?= $prod['precio_venta'] ?>"
                  data-stock="<?= $stock ?>"
                  data-img="<?= $imgUrl ?? '' ?>">

                  <div class="w-20 h-20 rounded-xl bg-surface-container-high overflow-hidden shrink-0 flex items-center justify-center">
                    <?php if ($imgUrl): ?>
                      <img src="<?= $imgUrl ?>" class="w-full h-full object-cover" alt="<?= htmlspecialchars($prod['nombre']) ?>" onerror="this.style.display='none'">
                    <?php else: ?>
                      <span class="material-symbols-outlined text-outline text-2xl">inventory_2</span>
                    <?php endif; ?>
                  </div>

                  <div class="flex-1 flex flex-col justify-between min-w-0">
                    <div>
                      <span class="text-[9px] font-label-caps uppercase tracking-wider text-outline block truncate">
                        SKU: <?= htmlspecialchars($prod['sku'] ?? 'S/N') ?>
                      </span>
                      <h4 class="font-semibold text-xs text-on-surface line-clamp-1 mt-0.5" title="<?= htmlspecialchars($prod['nombre']) ?>">
                        <?= htmlspecialchars($prod['nombre']) ?>
                      </h4>
                      <div class="flex items-center gap-2 mt-1">
                        <span class="text-xs font-bold text-primary">$ <?= number_format((float)$prod['precio_venta'], 2) ?></span>
                        <span class="text-[10px] px-2 py-0.2 rounded-full font-medium <?= $agotado ? 'bg-error/15 text-error font-bold' : ($stock <= 3 ? 'bg-amber-100 text-amber-800' : 'bg-surface-container-high text-on-surface-variant') ?>">
                          <?= $agotado ? 'Agotado' : "Stock: $stock" ?>
                        </span>
                      </div>
                    </div>

                    <button
                      type="button"
                      onclick="agregarAlCarritoPOS(<?= $prod['id'] ?>)"
                      class="self-end px-3 py-1.5 bg-primary/10 hover:bg-primary text-primary hover:text-on-primary rounded-lg text-xs font-semibold flex items-center gap-1 transition-all active:scale-95">
                      <span class="material-symbols-outlined text-[15px]">add</span>
                      <span>Agregar</span>
                    </button>
                  </div>
                </div>
              <?php endwhile; ?>
            <?php else: ?>
              <div class="col-span-full py-16 text-center text-on-surface-variant text-xs">
                No hay productos con stock disponibles para venta.
              </div>
            <?php endif; ?>

            <div id="no-pos-results" class="hidden col-span-full py-12 text-center text-outline text-xs">
              No se encontraron perfumes coincidentes.
            </div>
          </div>
        </div>

        <!-- COLUMNA DERECHA: CLIENTE Y CARRITO DE FACTURACIÓN -->
        <div class="col-span-12 lg:col-span-5 space-y-4">
          <div class="bg-surface-bright p-4 rounded-2xl border border-outline-variant/30 shadow-xs">
            <div class="flex items-center justify-between mb-2">
              <label class="text-xs font-bold text-on-surface uppercase tracking-wider flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px] text-primary">person</span>
                Cliente
              </label>
              <button type="button" onclick="abrirModalNuevoCliente()" class="text-[11px] text-primary hover:underline font-semibold flex items-center gap-0.5">
                <span class="material-symbols-outlined text-[14px]">person_add</span> Nuevo
              </button>
            </div>

            <select id="venta_cliente_id" class="w-full py-2.5 px-3 bg-surface-container-low border border-outline-variant/30 rounded-xl text-xs font-medium text-on-surface outline-none focus:border-primary">
              <?php if ($resClientes && $resClientes->num_rows > 0): ?>
                <?php while ($c = $resClientes->fetch_assoc()): ?>
                  <option value="<?= $c['id'] ?>" <?= $c['id'] == 1 ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['nombre']) ?> <?= !empty($c['telefono']) && $c['telefono'] !== 'N/A' ? '· (' . htmlspecialchars($c['telefono']) . ')' : '' ?>
                  </option>
                <?php endwhile; ?>
              <?php else: ?>
                <option value="1">Cliente General / Consumidor Final</option>
              <?php endif; ?>
            </select>
          </div>

          <div class="bg-surface-bright p-5 rounded-2xl border border-outline-variant/30 shadow-sm flex flex-col justify-between min-h-[420px]">
            <div>
              <div class="flex items-center justify-between border-b border-outline-variant/20 pb-3 mb-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-on-surface flex items-center gap-1.5">
                  <span class="material-symbols-outlined text-[18px] text-primary">shopping_bag</span>
                  Detalle de Venta
                </h3>
                <button type="button" onclick="vaciarCarritoPOS()" class="text-[11px] text-error hover:underline font-medium flex items-center gap-1">
                  <span class="material-symbols-outlined text-[14px]">delete_sweep</span> Vaciar
                </button>
              </div>

              <div id="contenedor-items-pos" class="space-y-2.5 max-h-60 overflow-y-auto pr-1">
                <!-- Render dinámico vía JS -->
              </div>
            </div>

            <div class="pt-4 border-t border-outline-variant/20 mt-4 space-y-2">
              <div class="flex justify-between text-xs text-on-surface-variant">
                <span>Cant. Artículos:</span>
                <b id="pos_total_unidades" class="text-on-surface">0</b>
              </div>
              <div class="flex justify-between items-center text-sm font-bold text-on-surface pt-1">
                <span>Total a Pagar:</span>
                <span id="pos_total_texto" class="text-xl font-black text-primary">$ 0.00</span>
              </div>

              <button
                type="button"
                id="btn-abrir-cobro"
                onclick="abrirModalCobro()"
                disabled
                class="w-full mt-3 bg-primary hover:bg-primary/90 disabled:opacity-50 disabled:pointer-events-none text-on-primary py-3.5 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-sm active:scale-95 transition-all">
                <span class="material-symbols-outlined text-[18px]">payments</span>
                <span>Proceder al Cobro</span>
              </button>
            </div>
          </div>
        </div>

      </div>
    <?php endif; ?>

  </div>
</main>


<!-- ========================================================
     MODAL: APERTURA DE CAJA CON BILLETES Y MONEDAS NIO (3 COLUMNAS)
======================================================== -->
<div id="modal-apertura-caja" class="hidden z-[999] fixed inset-0 justify-center items-center p-3 sm:p-4">
  <div class="absolute inset-0 bg-on-background/40 backdrop-blur-sm"></div>

  <div class="z-20 relative bg-surface-bright rounded-3xl p-5 sm:p-6 shadow-2xl w-full max-w-4xl max-h-[92vh] overflow-y-auto border border-outline-variant/30 animate-slide-up">
    <div class="flex justify-between items-center border-b border-outline-variant/20 pb-3 mb-4">
      <div class="flex items-center gap-2">
        <span class="material-symbols-outlined text-primary text-xl">point_of_sale</span>
        <div>
          <h3 class="font-bold text-sm text-on-surface">Apertura de Caja — Conteo de Efectivo</h3>
          <p class="text-[11px] text-on-surface-variant">Ingresa la cantidad física de cada denominación</p>
        </div>
      </div>
      <button type="button" onclick="cerrarModalAperturaCaja()" class="text-outline hover:text-on-surface p-1">
        <span class="material-symbols-outlined text-base">close</span>
      </button>
    </div>

    <form id="form-abrir-caja" class="space-y-4">
      
      <!-- Panel de Conteo (2 Bloques: Córdobas con 3 cols y Dólares con 2 cols) -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        
        <!-- Billetes y Monedas en Córdobas (NIO) - 3 Columnas Internas -->
        <div class="lg:col-span-7 bg-surface-container-low p-3.5 rounded-2xl border border-outline-variant/20 space-y-2">
          <div class="flex justify-between items-center border-b border-outline-variant/20 pb-1.5 mb-2">
            <span class="text-xs font-bold text-on-surface flex items-center gap-1">
              <span class="w-2 h-2 rounded-full bg-blue-600"></span> Córdobas (NIO C$)
            </span>
            <span id="apertura_subtotal_nio" class="text-xs font-black text-blue-700">C$ 0.00</span>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-xs">
            <!-- Billetes -->
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 1000:</span>
              <input type="number" min="0" data-denominacion="1000" data-moneda="NIO" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 500:</span>
              <input type="number" min="0" data-denominacion="500" data-moneda="NIO" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 200:</span>
              <input type="number" min="0" data-denominacion="200" data-moneda="NIO" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 100:</span>
              <input type="number" min="0" data-denominacion="100" data-moneda="NIO" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 50:</span>
              <input type="number" min="0" data-denominacion="50" data-moneda="NIO" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 20:</span>
              <input type="number" min="0" data-denominacion="20" data-moneda="NIO" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 10:</span>
              <input type="number" min="0" data-denominacion="10" data-moneda="NIO" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            
            <!-- Monedas -->
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 5:</span>
              <input type="number" min="0" data-denominacion="5" data-moneda="NIO" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 1:</span>
              <input type="number" min="0" data-denominacion="1" data-moneda="NIO" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">50¢:</span>
              <input type="number" min="0" data-denominacion="0.50" data-moneda="NIO" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">25¢:</span>
              <input type="number" min="0" data-denominacion="0.25" data-moneda="NIO" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">10¢:</span>
              <input type="number" min="0" data-denominacion="0.10" data-moneda="NIO" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
          </div>
        </div>

        <!-- Billetes en Dólares (USD) - 2 Columnas Internas -->
        <div class="lg:col-span-5 bg-surface-container-low p-3.5 rounded-2xl border border-outline-variant/20 space-y-2">
          <div class="flex justify-between items-center border-b border-outline-variant/20 pb-1.5 mb-2">
            <span class="text-xs font-bold text-on-surface flex items-center gap-1">
              <span class="w-2 h-2 rounded-full bg-green-600"></span> Dólares (USD $)
            </span>
            <span id="apertura_subtotal_usd" class="text-xs font-black text-green-700">$ 0.00</span>
          </div>

          <div class="grid grid-cols-2 gap-1.5 text-xs">
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-10 font-bold text-[10px] text-outline">$ 100:</span>
              <input type="number" min="0" data-denominacion="100" data-moneda="USD" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-10 font-bold text-[10px] text-outline">$ 50:</span>
              <input type="number" min="0" data-denominacion="50" data-moneda="USD" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-10 font-bold text-[10px] text-outline">$ 20:</span>
              <input type="number" min="0" data-denominacion="20" data-moneda="USD" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-10 font-bold text-[10px] text-outline">$ 10:</span>
              <input type="number" min="0" data-denominacion="10" data-moneda="USD" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-10 font-bold text-[10px] text-outline">$ 5:</span>
              <input type="number" min="0" data-denominacion="5" data-moneda="USD" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-10 font-bold text-[10px] text-outline">$ 1:</span>
              <input type="number" min="0" data-denominacion="1" data-moneda="USD" oninput="calcularAperturaBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none focus:ring-1 focus:ring-primary" placeholder="0">
            </div>
          </div>
        </div>

      </div>

      <!-- Resumen Consolidado de Apertura -->
      <div class="bg-primary/10 border border-primary/25 p-3.5 rounded-2xl flex justify-between items-center">
        <div>
          <span class="text-[10px] font-bold text-on-surface-variant uppercase tracking-wider block">Total Inicial Consolidado</span>
          <span class="text-[11px] text-outline" id="apertura_txt_desglose_resumen">0 Córdobas + 0 Dólares</span>
        </div>
        <div class="text-right">
          <span id="apertura_total_general_usd" class="text-xl font-black text-primary">$ 0.00</span>
        </div>
      </div>

      <div>
        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Notas de Apertura <span class="text-outline">(Opcional)</span></label>
        <textarea id="apertura_notas" rows="1" placeholder="Observaciones sobre el fondo inicial..." class="w-full p-2.5 bg-surface-container-low border border-outline-variant/30 rounded-xl text-xs outline-none focus:border-primary resize-none"></textarea>
      </div>

      <div class="pt-2 flex gap-2">
        <button type="button" onclick="cerrarModalAperturaCaja()" class="flex-1 py-2.5 text-xs bg-surface-container-high rounded-xl font-medium text-on-surface-variant">Cancelar</button>
        <button type="submit" id="btn-submit-abrir-caja" class="flex-1 py-2.5 text-xs bg-primary text-on-primary rounded-xl font-bold hover:bg-primary/90 shadow-sm transition">Confirmar Apertura</button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================================
     MODAL: CIERRE Y ARQUEO DE CAJA (3 COLUMNAS NIO)
======================================================== -->
<div id="modal-cierre-caja" class="hidden z-[999] fixed inset-0 justify-center items-center p-3 sm:p-4">
  <div class="absolute inset-0 bg-on-background/40 backdrop-blur-sm"></div>

  <div class="z-20 relative bg-surface-bright rounded-3xl p-5 sm:p-6 shadow-2xl w-full max-w-4xl max-h-[92vh] overflow-y-auto border border-outline-variant/30 animate-slide-up">
    <div class="flex justify-between items-center border-b border-outline-variant/20 pb-3 mb-4">
      <div>
        <h3 class="font-bold text-base text-on-surface">Cierre y Arqueo de Turno</h3>
        <p class="text-xs text-on-surface-variant">Cuenta el efectivo físico en gaveta para cuadrar la caja</p>
      </div>
      <button type="button" onclick="cerrarModalCierreCaja()" class="text-outline hover:text-on-surface p-1">
        <span class="material-symbols-outlined text-base">close</span>
      </button>
    </div>

    <div id="cierre-cargando" class="py-10 text-center text-xs text-on-surface-variant flex items-center justify-center gap-2">
      <span class="material-symbols-outlined animate-spin text-sm">progress_activity</span>
      <span>Calculando arqueo de ventas...</span>
    </div>

    <form id="form-cerrar-caja" class="hidden space-y-4">
      <input type="hidden" id="cierre_caja_id" />

      <!-- Tarjeta Resumen Sistema -->
      <div class="bg-surface-container-low p-3.5 rounded-2xl border border-outline-variant/20 grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
        <div>
          <span class="text-outline text-[10px] uppercase font-bold block">Fondo Base:</span>
          <b id="cierre_txt_base" class="text-on-surface">$ 0.00</b>
        </div>
        <div>
          <span class="text-outline text-[10px] uppercase font-bold block">Ventas Turno:</span>
          <b id="cierre_txt_efectivo" class="text-on-surface">$ 0.00</b>
        </div>
        <div class="col-span-2 sm:col-span-1">
          <span class="text-primary text-[10px] uppercase font-bold block">Total Esperado:</span>
          <b id="cierre_txt_esperado" class="text-sm font-black text-primary">$ 0.00</b>
        </div>
      </div>

      <!-- Panel Conteo de Billetes y Monedas para Cierre -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        
        <!-- Billetes y Monedas Córdobas (NIO) - 3 Columnas Internas -->
        <div class="lg:col-span-7 bg-surface-container-low p-3.5 rounded-2xl border border-outline-variant/20 space-y-2">
          <div class="flex justify-between items-center border-b border-outline-variant/20 pb-1.5">
            <span class="text-xs font-bold text-on-surface flex items-center gap-1">
              <span class="w-2 h-2 rounded-full bg-blue-600"></span> Córdobas Contados
            </span>
            <span id="cierre_subtotal_nio" class="text-xs font-black text-blue-700">C$ 0.00</span>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-xs">
            <!-- Billetes -->
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 1000:</span>
              <input type="number" min="0" data-cierre-denominacion="1000" data-cierre-moneda="NIO" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 500:</span>
              <input type="number" min="0" data-cierre-denominacion="500" data-cierre-moneda="NIO" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 200:</span>
              <input type="number" min="0" data-cierre-denominacion="200" data-cierre-moneda="NIO" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 100:</span>
              <input type="number" min="0" data-cierre-denominacion="100" data-cierre-moneda="NIO" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 50:</span>
              <input type="number" min="0" data-cierre-denominacion="50" data-cierre-moneda="NIO" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 20:</span>
              <input type="number" min="0" data-cierre-denominacion="20" data-cierre-moneda="NIO" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 10:</span>
              <input type="number" min="0" data-cierre-denominacion="10" data-cierre-moneda="NIO" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            
            <!-- Monedas -->
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 5:</span>
              <input type="number" min="0" data-cierre-denominacion="5" data-cierre-moneda="NIO" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">C$ 1:</span>
              <input type="number" min="0" data-cierre-denominacion="1" data-cierre-moneda="NIO" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">50¢:</span>
              <input type="number" min="0" data-cierre-denominacion="0.50" data-cierre-moneda="NIO" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">25¢:</span>
              <input type="number" min="0" data-cierre-denominacion="0.25" data-cierre-moneda="NIO" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-11 font-bold text-[10px] text-outline">10¢:</span>
              <input type="number" min="0" data-cierre-denominacion="0.10" data-cierre-moneda="NIO" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
          </div>
        </div>

        <!-- Billetes Dólares (USD) - 2 Columnas Internas -->
        <div class="lg:col-span-5 bg-surface-container-low p-3.5 rounded-2xl border border-outline-variant/20 space-y-2">
          <div class="flex justify-between items-center border-b border-outline-variant/20 pb-1.5">
            <span class="text-xs font-bold text-on-surface flex items-center gap-1">
              <span class="w-2 h-2 rounded-full bg-green-600"></span> Dólares Contados
            </span>
            <span id="cierre_subtotal_usd" class="text-xs font-black text-green-700">$ 0.00</span>
          </div>

          <div class="grid grid-cols-2 gap-1.5 text-xs">
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-10 font-bold text-[10px] text-outline">$ 100:</span>
              <input type="number" min="0" data-cierre-denominacion="100" data-cierre-moneda="USD" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-10 font-bold text-[10px] text-outline">$ 50:</span>
              <input type="number" min="0" data-cierre-denominacion="50" data-cierre-moneda="USD" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-10 font-bold text-[10px] text-outline">$ 20:</span>
              <input type="number" min="0" data-cierre-denominacion="20" data-cierre-moneda="USD" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-10 font-bold text-[10px] text-outline">$ 10:</span>
              <input type="number" min="0" data-cierre-denominacion="10" data-cierre-moneda="USD" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-10 font-bold text-[10px] text-outline">$ 5:</span>
              <input type="number" min="0" data-cierre-denominacion="5" data-cierre-moneda="USD" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
            <div class="flex items-center gap-1 bg-surface-bright p-1.5 rounded-xl border border-outline-variant/30">
              <span class="w-10 font-bold text-[10px] text-outline">$ 1:</span>
              <input type="number" min="0" data-cierre-denominacion="1" data-cierre-moneda="USD" oninput="calcularCierreBilletes()" class="w-full text-center font-bold bg-surface-container-low rounded-lg py-1 text-xs outline-none" placeholder="0">
            </div>
          </div>
        </div>

      </div>

      <!-- Cuadre y Diferencia -->
      <div class="flex justify-between items-center p-3.5 rounded-2xl bg-surface-container-high text-xs">
        <div>
          <span class="font-medium text-on-surface-variant block">Total Real Contado:</span>
          <b id="cierre_txt_total_real" class="text-sm font-black text-on-surface">$ 0.00</b>
        </div>
        <div class="text-right">
          <span class="font-medium text-on-surface-variant block">Diferencia de Cuadre:</span>
          <b id="cierre_txt_diferencia" class="text-sm font-black text-on-surface">$ 0.00</b>
        </div>
      </div>

      <div>
        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Observaciones de Cierre <span class="text-outline">(Opcional)</span></label>
        <textarea id="cierre_notas" rows="1" placeholder="Motivos de sobrante/faltante u observaciones..." class="w-full p-2.5 bg-surface-container-low border border-outline-variant/30 rounded-xl text-xs outline-none focus:border-primary resize-none"></textarea>
      </div>

      <div class="pt-2 flex gap-2">
        <button type="button" onclick="cerrarModalCierreCaja()" class="flex-1 py-2.5 text-xs bg-surface-container-high rounded-xl font-medium text-on-surface-variant">Cancelar</button>
        <button type="submit" id="btn-submit-cerrar-caja" class="flex-1 py-2.5 text-xs bg-error text-on-error rounded-xl font-bold hover:bg-error/90 shadow-sm transition">Cerrar Turno</button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================================
     MODAL: CONFIRMAR COBRO (USD $ / NIO C$) CON N° FACTURA
======================================================== -->
<div id="modal-cobro-pos" class="hidden z-[999] fixed inset-0 justify-center items-center p-3 sm:p-4">
  <div class="absolute inset-0 bg-on-background/40 backdrop-blur-sm"></div>

  <div class="z-20 relative bg-surface-bright rounded-3xl p-6 shadow-2xl w-full max-w-md border border-outline-variant/30 animate-slide-up">
    <div class="flex justify-between items-center border-b border-outline-variant/20 pb-3 mb-4">
      <div>
        <div class="flex items-center gap-2">
          <h3 class="font-bold text-base text-on-surface">Confirmar Cobro</h3>
          <span id="modal_badge_factura" class="px-2 py-0.5 rounded-full bg-primary/10 text-primary border border-primary/20 text-[10px] font-black tracking-wider">
            FAC-VEN-Cargando...
          </span>
        </div>
        <p class="text-xs text-on-surface-variant mt-0.5">Pago en efectivo (Dólares o Córdobas)</p>
      </div>
      <button type="button" onclick="cerrarModalCobro()" class="text-outline hover:text-on-surface p-1 rounded-full">
        <span class="material-symbols-outlined">close</span>
      </button>
    </div>

    <form id="form-finalizar-venta" class="space-y-4">
      <input type="hidden" id="pos_caja_id" value="<?= $cajaIdActual ?>" />

      <!-- Tarjeta Resumen Total Bimoneda -->
      <div class="bg-surface-container-low p-4 rounded-2xl text-center border border-outline-variant/20 space-y-1">
        <span class="text-[11px] font-bold text-on-surface-variant uppercase tracking-wider">Total a Pagar</span>
        <h2 id="modal_cobro_total" class="text-2xl font-black text-primary">$ 0.00</h2>
        <p id="modal_cobro_total_cordobas" class="text-xs font-semibold text-on-surface-variant">Equivalente: C$ 0.00</p>
      </div>

      <!-- Método de Pago (Alert para Transferencia y Tarjeta) -->
      <div>
        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Método de Pago</label>
        <select id="pos_metodo_pago" class="w-full py-2.5 px-3 bg-surface-container-low border border-outline-variant/30 rounded-xl text-xs font-semibold text-on-surface outline-none focus:border-primary">
          <option value="EFECTIVO" selected>Efectivo</option>
          <option value="TRANSFERENCIA">Transferencia (BAC / Lafise / Banpro)</option>
          <option value="TARJETA">Tarjeta de Débito / Crédito</option>
        </select>
      </div>

      <!-- Moneda de Recepción -->
      <div>
        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Moneda de Pago</label>
        <div class="grid grid-cols-2 gap-2">
          <label class="flex items-center gap-2 p-2 bg-surface-container-low border border-outline-variant/30 rounded-xl cursor-pointer">
            <input type="radio" name="pos_moneda_pago" value="USD" checked class="text-primary focus:ring-0">
            <span class="text-xs font-bold text-on-surface">Dólares ($)</span>
          </label>
          <label class="flex items-center gap-2 p-2 bg-surface-container-low border border-outline-variant/30 rounded-xl cursor-pointer">
            <input type="radio" name="pos_moneda_pago" value="NIO" class="text-primary focus:ring-0">
            <span class="text-xs font-bold text-on-surface">Córdobas (C$)</span>
          </label>
        </div>
      </div>

      <!-- Monto Recibido y Cambio -->
      <div id="bloque-efectivo-calculo" class="grid grid-cols-2 gap-3">
        <div>
          <label id="label_monto_recibido" class="block text-xs font-semibold text-on-surface-variant mb-1">Monto Recibido ($)</label>
          <input
            type="number"
            step="0.01"
            id="pos_monto_recibido"
            class="w-full py-2 px-3 bg-surface-container-low border border-outline-variant/30 rounded-xl text-xs font-bold text-on-surface outline-none focus:border-primary"
            placeholder="0.00" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-on-surface-variant mb-1">Cambio / Vuelto</label>
          <input
            type="text"
            id="pos_cambio_devuelto"
            readonly
            class="w-full py-2 px-3 bg-surface-container-high border border-outline-variant/20 rounded-xl text-xs font-black text-green-700 outline-none"
            value="$ 0.00" />
        </div>
      </div>

      <div class="pt-2">
        <button
          type="submit"
          id="btn-confirmar-venta-final"
          class="w-full py-3.5 bg-primary text-on-primary font-bold text-xs sm:text-sm rounded-xl shadow-md hover:bg-primary/90 active:scale-95 transition-all flex items-center justify-center gap-2">
          <span class="material-symbols-outlined text-[18px]">check_circle</span>
          <span>Finalizar Venta e Imprimir Ticket</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================================
     MODAL RÁPIDO: AGREGAR NUEVO CLIENTE
======================================================== -->
<div id="modal-nuevo-cliente" class="hidden z-[999] fixed inset-0 justify-center items-center p-3 sm:p-4">
  <div class="absolute inset-0 bg-on-background/40 backdrop-blur-sm"></div>

  <div class="z-20 relative bg-surface-bright rounded-3xl p-6 shadow-2xl w-full max-w-sm border border-outline-variant/30 animate-slide-up">
    <div class="flex justify-between items-center border-b border-outline-variant/20 pb-3 mb-4">
      <h3 class="font-bold text-sm text-on-surface">Registrar Nuevo Cliente</h3>
      <button type="button" onclick="cerrarModalNuevoCliente()" class="text-outline hover:text-on-surface p-1">
        <span class="material-symbols-outlined text-base">close</span>
      </button>
    </div>

    <form id="form-crear-cliente-rapido" class="space-y-3">
      <div>
        <label class="block text-[11px] font-medium text-on-surface-variant mb-1">Nombre Completo <span class="text-error">*</span></label>
        <input type="text" id="nuevo_cli_nombre" required class="w-full py-2 px-3 bg-surface-container-low border border-outline-variant/30 rounded-xl text-xs outline-none focus:border-primary" />
      </div>
      <div>
        <label class="block text-[11px] font-medium text-on-surface-variant mb-1">Teléfono / WhatsApp</label>
        <input type="text" id="nuevo_cli_telefono" class="w-full py-2 px-3 bg-surface-container-low border border-outline-variant/30 rounded-xl text-xs outline-none focus:border-primary" />
      </div>
      <div>
        <label class="block text-[11px] font-medium text-on-surface-variant mb-1">Cédula / RUC (Opcional)</label>
        <input type="text" id="nuevo_cli_cedula" class="w-full py-2 px-3 bg-surface-container-low border border-outline-variant/30 rounded-xl text-xs outline-none focus:border-primary" />
      </div>
      <div class="pt-2 flex gap-2">
        <button type="button" onclick="cerrarModalNuevoCliente()" class="flex-1 py-2 text-xs bg-surface-container-high rounded-xl font-medium text-on-surface-variant">Cancelar</button>
        <button type="submit" class="flex-1 py-2 text-xs bg-primary text-on-primary rounded-xl font-bold hover:bg-primary/90">Guardar</button>
      </div>
    </form>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
<script src="/Tienda_perfumenes/assets/js/ventas.js"></script>