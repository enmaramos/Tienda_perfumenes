<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';
require_once __DIR__ . '/../../config/conexion.php';

$usuarioIdPOS = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));

// Verificar si existe una caja ABIERTA actualmente
$hayCajaAbiertaPOS = false;
$stmtCajaPOS = $conn->prepare("SELECT id FROM cajas WHERE status = 'ABIERTA' ORDER BY CASE WHEN usuario_id = ? THEN 0 ELSE 1 END, id DESC LIMIT 1");
if ($stmtCajaPOS) {
    $stmtCajaPOS->bind_param("i", $usuarioIdPOS);
    $stmtCajaPOS->execute();
    $resCajaPOS = $stmtCajaPOS->get_result()->fetch_assoc();
    if ($resCajaPOS) {
        $hayCajaAbiertaPOS = true;
    }
    $stmtCajaPOS->close();
}

// Obtener categorías activas de la base de datos
$categoriasDB = [];
$resCat = $conn->query("SELECT id, nombre FROM categorias WHERE activo = 1 ORDER BY nombre ASC");
if ($resCat) {
    while ($catRow = $resCat->fetch_assoc()) {
        $categoriasDB[] = $catRow['nombre'];
    }
}

// Consultar promociones activas vigentes para aplicar en POS
$sqlPromos = "
    SELECT pr.id, pr.nombre, pr.tipo_promocion, pr.valor_descuento,
           pp.producto_id, pp.variante_id
    FROM promociones pr
    INNER JOIN producto_promocion pp ON pr.id = pp.promocion_id
    WHERE pr.activo = 1
      AND (pr.fecha_inicio IS NULL OR pr.fecha_inicio <= NOW())
      AND (pr.fecha_fin IS NULL OR pr.fecha_fin >= NOW())
    ORDER BY pr.id DESC
";
$resPromos = $conn->query($sqlPromos);
$promosPorProducto = [];
$promosPorVariante = [];

if ($resPromos) {
    while ($promo = $resPromos->fetch_assoc()) {
        $pId = intval($promo['producto_id']);
        $vId = !empty($promo['variante_id']) ? intval($promo['variante_id']) : 0;
        
        $promoInfo = [
            'id'    => intval($promo['id']),
            'tipo'  => $promo['tipo_promocion'],
            'valor' => floatval($promo['valor_descuento'])
        ];
        
        if ($vId > 0) {
            if (!isset($promosPorVariante[$vId])) {
                $promosPorVariante[$vId] = $promoInfo;
            }
        } else {
            if (!isset($promosPorProducto[$pId])) {
                $promosPorProducto[$pId] = $promoInfo;
            }
        }
    }
}

function calcularPrecioPromoPOS($precioBase, $promo) {
    if (!$promo) return $precioBase;
    $tipo = $promo['tipo'];
    $valor = floatval($promo['valor']);
    if ($tipo === 'PORCENTAJE') {
        $descuento = $precioBase * ($valor / 100);
        return round(max(0, $precioBase - $descuento), 2);
    } else {
        return round(max(0, $precioBase - $valor), 2);
    }
}

// Preparar consulta de variantes activas por producto
$stmtVarPOS = $conn->prepare("
    SELECT id, producto_id, nombre_variante, color, medida, sku_variante, precio_venta, precio_mayorista, stock_actual, imagen_url
    FROM variantes_producto
    WHERE producto_id = ? AND activo = 1
    ORDER BY id ASC
");

// Obtener productos activos para el catálogo POS junto con sus variantes
$productosPOS = [];
$sqlProductos = "
    SELECT p.id, p.sku, p.nombre, p.descripcion, p.precio_venta, p.precio_mayorista, p.genero, p.tipo, p.stock_actual, p.imagen_url,
           COALESCE(c.nombre, 'General') AS categoria
    FROM productos p
    LEFT JOIN categorias c ON p.categoria_id = c.id
    WHERE p.activo = 1
    ORDER BY p.stock_actual DESC, p.nombre ASC
";
$resProd = $conn->query($sqlProductos);
if ($resProd) {
    while ($p = $resProd->fetch_assoc()) {
        $prodId = intval($p['id']);
        $imgBase = !empty($p['imagen_url']) ? '/Tienda_perfumenes/' . $p['imagen_url'] : '';
        $precioBaseProd = floatval($p['precio_venta']);
        $precioMayoristaProd = !empty($p['precio_mayorista']) ? floatval($p['precio_mayorista']) : null;

        $promoP = $promosPorProducto[$prodId] ?? null;
        $precioPromoP = $promoP ? calcularPrecioPromoPOS($precioBaseProd, $promoP) : $precioBaseProd;
        $tienePromoP = ($promoP !== null && $precioPromoP < $precioBaseProd);

        $listaVariantes = [];
        if ($stmtVarPOS) {
            $stmtVarPOS->bind_param("i", $prodId);
            $stmtVarPOS->execute();
            $resV = $stmtVarPOS->get_result();
            while ($v = $resV->fetch_assoc()) {
                $vId = intval($v['id']);
                $precioBaseVar = floatval($v['precio_venta']);
                $precioMayoristaVar = !empty($v['precio_mayorista']) ? floatval($v['precio_mayorista']) : null;
                $promoV = $promosPorVariante[$vId] ?? null;
                $precioPromoV = $promoV ? calcularPrecioPromoPOS($precioBaseVar, $promoV) : $precioBaseVar;
                $tienePromoV = ($promoV !== null && $precioPromoV < $precioBaseVar);

                $listaVariantes[] = [
                    'id'               => $vId,
                    'producto_id'      => $prodId,
                    'nombre_variante'  => $v['nombre_variante'],
                    'color'            => $v['color'] ?? '',
                    'medida'           => $v['medida'] ?? '',
                    'sku'              => $v['sku_variante'] ?: 'S/N',
                    'precio'           => $precioBaseVar,
                    'precio_mayorista' => $precioMayoristaVar,
                    'precio_promo'     => $precioPromoV,
                    'tiene_promo'      => $tienePromoV,
                    'stock'            => intval($v['stock_actual']),
                    'imagen'           => !empty($v['imagen_url']) ? '/Tienda_perfumenes/' . $v['imagen_url'] : $imgBase
                ];
            }
        }

        $productosPOS[] = [
            'id'               => $prodId,
            'sku'              => $p['sku'] ?? 'S/N',
            'nombre'           => $p['nombre'],
            'genero'           => $p['genero'] ?? 'Mujer',
            'tipo'             => $p['tipo'] ?? 'Perfume',
            'precio'           => $precioBaseProd,
            'precio_mayorista' => $precioMayoristaProd,
            'precio_promo'     => $precioPromoP,
            'tiene_promo'      => $tienePromoP,
            'stock'            => intval($p['stock_actual']),
            'categoria'        => $p['categoria'],
            'imagen'           => $imgBase,
            'variantes'        => $listaVariantes
        ];
    }
}
if ($stmtVarPOS) {
    $stmtVarPOS->close();
}
?>

<main class="pt-20 pb-20 lg:pb-6 px-4 sm:px-6 md:px-8 w-full transition-all">

      <!-- 3. VISTA: VENTAS (PUNTO DE VENTA) -->
      <div id="vista-ventas">
        <?php if (!$hayCajaAbiertaPOS): ?>
          <div class="mb-4 p-3.5 rounded-2xl bg-amber-50 border border-amber-300 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                <i class="ph-bold ph-lock-key text-lg"></i>
              </div>
              <div>
                <h4 class="font-bold text-xs sm:text-sm text-amber-950">Caja Cerrada — Ventas bloqueadas</h4>
                <p class="text-[11px] text-amber-800">Para poder agregar productos al ticket y realizar ventas, primero debes abrir un turno en Caja y Arqueo.</p>
              </div>
            </div>
            <a href="/Tienda_perfumenes/views/admin/caja_arqueo.php" class="shrink-0 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition-all flex items-center gap-1.5">
              <i class="ph-bold ph-vault text-sm"></i>
              <span>Ir a Caja y Arqueo</span>
            </a>
          </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:h-[calc(100vh-145px)]">
          <!-- Catálogo Interactivo con Búsqueda -->
          <div class="lg:col-span-8 flex flex-col gap-4 lg:h-full min-h-0">
            <div class="frosted-card rounded-2xl p-4 flex flex-col sm:flex-row gap-3 items-center justify-between shadow-sm shrink-0 overflow-hidden">
              <div class="relative w-full sm:w-64 md:w-72 shrink-0">
                <input type="text" id="pos-filtro-buscar" onkeyup="filtrarCatalogoPOS()" placeholder="Buscar perfumes o SKU..." class="w-full bg-white border border-rose-200 text-xs rounded-xl pl-9 pr-3 py-2.5 text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
                <i class="ph-bold ph-magnifying-glass absolute left-3 top-3 text-rose-400 text-sm"></i>
              </div>
              <div id="pos-contenedor-categorias" class="flex items-center gap-2 w-full sm:flex-1 min-w-0 overflow-x-auto pb-1 scroll-smooth">
                <button type="button" data-cat="todos" onclick="filtrarCategoriaPOS('todos')" class="btn-cat-pos shrink-0 px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-600 text-white shadow-sm cursor-pointer whitespace-nowrap">Todos</button>
                <?php if (!empty($categoriasDB)): ?>
                  <?php foreach ($categoriasDB as $catNombre): ?>
                    <button type="button" data-cat="<?= htmlspecialchars($catNombre) ?>" onclick="filtrarCategoriaPOS('<?= htmlspecialchars(addslashes($catNombre)) ?>')" class="btn-cat-pos shrink-0 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-rose-200 text-rose-800 hover:bg-rose-100 cursor-pointer whitespace-nowrap"><?= htmlspecialchars($catNombre) ?></button>
                  <?php endforeach; ?>
                <?php else: ?>
                  <button type="button" data-cat="Floral" onclick="filtrarCategoriaPOS('Floral')" class="btn-cat-pos shrink-0 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-rose-200 text-rose-800 hover:bg-rose-100 cursor-pointer whitespace-nowrap">Floral</button>
                  <button type="button" data-cat="Amaderado" onclick="filtrarCategoriaPOS('Amaderado')" class="btn-cat-pos shrink-0 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-rose-200 text-rose-800 hover:bg-rose-100 cursor-pointer whitespace-nowrap">Amaderado</button>
                  <button type="button" data-cat="Oriental" onclick="filtrarCategoriaPOS('Oriental')" class="btn-cat-pos shrink-0 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-rose-200 text-rose-800 hover:bg-rose-100 cursor-pointer whitespace-nowrap">Oriental</button>
                <?php endif; ?>
              </div>
            </div>

            <!-- Grilla de Tarjetas POS (Con scroll propio) -->
            <div id="pos-catalogo-grid" class="grid grid-cols-2 sm:grid-cols-3 gap-4 flex-1 min-h-0 max-h-[560px] lg:max-h-none overflow-y-auto pr-1 content-start">
              <!-- Se inyecta dinámicamente con JS -->
            </div>
          </div>

          <!-- Ticket de Venta en Vivo (Fijo con scroll solo en los productos) -->
          <div class="lg:col-span-4 frosted-card rounded-2xl p-4 sm:p-5 flex flex-col justify-between shadow-lg border-2 border-rose-300 lg:h-full min-h-0 overflow-hidden">
            <!-- Cabecera Fija del Ticket -->
            <div class="flex items-center justify-between border-b border-rose-200 pb-2.5 mb-3 shrink-0">
              <div class="flex items-center gap-2">
                <i class="ph-duotone ph-receipt text-2xl text-rose-600"></i>
                <div>
                  <h3 class="font-serif font-bold text-lg text-noir leading-tight">Ticket Actual</h3>
                  <p class="text-[10px] text-zinc-500">Ajusta cantidad y precio unitario</p>
                </div>
              </div>
              <div class="flex items-center gap-2.5">
                <button type="button" onclick="vaciarTicket()" class="text-[11px] text-rose-600 hover:underline font-bold cursor-pointer">Limpiar</button>
                <span id="cant-items-ticket-pos" class="flex justify-center items-center bg-rose-600 rounded-full w-6 h-6 font-bold text-white text-[11px]">0</span>
              </div>
            </div>

            <!-- Lista de Items en Ticket (ÚNICA ZONA CON SCROLL EN EL TICKET) -->
            <div id="pos-ticket-items" class="space-y-2.5 flex-1 min-h-[220px] lg:min-h-0 overflow-y-auto pr-1 text-xs">
              <p class="text-center py-12 text-rose-400 italic">No hay perfumes seleccionados</p>
            </div>

            <!-- Subtotales y Botón Fijo de Cobrar -->
            <div class="border-t border-rose-200 pt-3 space-y-3 mt-3 shrink-0">
              <div class="space-y-1 text-xs text-rose-900">
                <div class="flex justify-between items-center">
                  <span class="font-semibold">Subtotal:</span>
                  <span id="ticket-subtotal" class="font-extrabold text-sm text-noir">C$ 0.00</span>
                </div>
                <!-- IVA oculto temporalmente por solicitud -->
                <div class="hidden justify-between">
                  <span>IVA (15%):</span>
                  <span id="ticket-iva" class="font-bold">C$ 0.00</span>
                </div>
                <div class="flex justify-between items-baseline text-base font-extrabold text-noir pt-1 border-t border-rose-100">
                  <span>Total General:</span>
                  <div class="text-right">
                    <span id="ticket-total" class="text-rose-600 font-serif text-2xl font-black block leading-tight">C$ 0.00</span>
                    <span id="ticket-total-cordobas" class="text-[11px] font-bold text-rose-700">Equivalente: $0.00 USD</span>
                  </div>
                </div>
              </div>

              <button type="button" onclick="abrirModalCobroPOS()" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-rose-600 via-pink-600 to-rose-600 hover:from-rose-500 hover:to-pink-500 text-white font-bold text-xs uppercase tracking-wider shadow-lg shadow-rose-400/40 transition-all cursor-pointer flex items-center justify-center gap-2">
                <i class="ph-bold ph-cash-register text-base"></i>
                <span>Cobrar y Generar Factura</span>
              </button>
            </div>
          </div>
        </div>
      </div>

</main>

<!-- ======================= MODAL DE MÉTODO DE PAGO Y COBRO EN POS ======================= -->
<div id="modalCobroPOS" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
  <div class="bg-white border border-rose-200 rounded-3xl max-w-md w-full shadow-2xl overflow-hidden flex flex-col animate-fade-in">
    <!-- Header -->
    <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-rose-50/50">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl shadow-xs">
          <i class="ph-duotone ph-wallet"></i>
        </div>
        <div>
          <h3 class="font-serif font-bold text-lg text-noir leading-tight">Confirmar Cobro</h3>
          <p class="text-[11px] text-rose-700 font-medium">Selecciona el método de pago e ingresa el monto recibido</p>
        </div>
      </div>
      <button type="button" onclick="cerrarModalCobroPOS()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
        <i class="ph-bold ph-x text-base"></i>
      </button>
    </div>

    <!-- Body -->
    <div class="p-6 space-y-5">
      <!-- Resumen de Total a Pagar -->
      <div class="p-4 rounded-2xl bg-rose-50/70 border border-rose-200 text-center space-y-1">
        <span class="text-[11px] font-bold uppercase tracking-wider text-rose-800 block">Total a Cobrar</span>
        <p id="modal-cobro-total-nio" class="font-serif font-black text-3xl text-rose-600 leading-none">C$ 0.00</p>
        <p id="modal-cobro-total-usd" class="text-xs font-bold text-rose-900 pt-1">Equivalente: $0.00 USD (T.C. 36.65)</p>
      </div>

      <!-- Selección de Método / Moneda de Pago: CÓRDOBAS POR DEFECTO -->
      <div class="space-y-2">
        <label class="block text-[11px] font-bold text-rose-900 uppercase tracking-wider">Moneda de Pago:</label>
        <div class="grid grid-cols-3 gap-2">
          <button type="button" id="btn-metodo-nio" onclick="seleccionarMetodoPagoPOS('NIO')" class="py-2.5 px-2 rounded-xl text-xs font-bold bg-rose-600 text-white shadow-sm transition-all cursor-pointer flex flex-col items-center justify-center gap-1">
            <span class="font-extrabold text-sm leading-none">C$</span>
            <span>Córdobas (C$)</span>
          </button>
          <button type="button" id="btn-metodo-usd" onclick="seleccionarMetodoPagoPOS('USD')" class="py-2.5 px-2 rounded-xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-800 hover:bg-rose-100 transition-all cursor-pointer flex flex-col items-center justify-center gap-1">
            <i class="ph-bold ph-currency-dollar text-base"></i>
            <span>Dólares ($)</span>
          </button>
          <button type="button" id="btn-metodo-transf" onclick="seleccionarMetodoPagoPOS('TRANSFERENCIA')" title="Deshabilitado hasta nuevo aviso" class="py-2.5 px-2 rounded-xl text-xs font-semibold bg-zinc-100 border border-zinc-200 text-zinc-400 cursor-not-allowed flex flex-col items-center justify-center gap-1">
            <i class="ph-bold ph-lock-key text-base"></i>
            <span>Transf.</span>
          </button>
        </div>
      </div>

      <!-- Ingreso de Efectivo y Cálculo de Cambio -->
      <div class="p-4 bg-white rounded-2xl border border-rose-200 space-y-3 shadow-2xs">
        <div class="flex items-center justify-between gap-3">
          <label id="lbl-paga-con-pos" class="font-bold text-noir text-sm">Paga con (C$):</label>
          <input type="number" step="0.01" id="pos-monto-pago" oninput="calcularCambioPOS()" placeholder="0.00" class="w-36 text-right bg-rose-50/70 border border-rose-300 rounded-xl px-3 py-2 font-extrabold text-base text-noir focus:outline-none focus:ring-2 focus:ring-rose-500">
        </div>
        <div class="flex items-center justify-between pt-2.5 border-t border-rose-100">
          <div>
            <span class="text-rose-800 text-sm font-bold block">Cambio a entregar:</span>
            <span id="lbl-cambio-secundario" class="text-[10px] text-emerald-700 font-bold block"></span>
          </div>
          <span id="pos-monto-cambio" class="text-emerald-700 text-lg font-black">C$ 0.00</span>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <div class="border-t border-rose-100 px-6 py-4 bg-rose-50/30 flex items-center justify-end gap-2.5">
      <button type="button" onclick="cerrarModalCobroPOS()" class="px-4 py-2.5 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 text-rose-800 font-bold text-xs transition-all cursor-pointer">
        Cancelar
      </button>
      <button type="button" onclick="procesarCobroPOS()" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-rose-600 via-pink-600 to-rose-600 hover:from-rose-500 hover:to-pink-500 text-white font-bold text-xs uppercase tracking-wider shadow-md shadow-rose-400/30 transition-all cursor-pointer flex items-center gap-1.5">
        <i class="ph-bold ph-printer text-sm"></i>
        <span>Facturar e Imprimir</span>
      </button>
    </div>
  </div>
</div>

<!-- ======================= MODAL DE SELECCIÓN DE VARIANTES EN POS ======================= -->
<div id="modalVariantesPOS" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
  <div class="bg-white border border-rose-200 rounded-3xl max-w-lg w-full shadow-2xl overflow-hidden flex flex-col max-h-[88vh]">
    <!-- Header -->
    <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-rose-50/50 shrink-0">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-lg shadow-xs">
          <i class="ph-bold ph-stack"></i>
        </div>
        <div>
          <h3 id="modal-var-pos-titulo" class="font-serif font-bold text-base sm:text-lg text-noir leading-tight">Variantes Disponibles</h3>
          <p class="text-[11px] text-rose-700 font-medium">Selecciona la variante que deseas agregar al ticket</p>
        </div>
      </div>
      <button type="button" onclick="cerrarModalVariantesPOS()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer">
        <i class="ph-bold ph-x text-base"></i>
      </button>
    </div>

    <!-- Lista de Presentaciones -->
    <div id="modal-var-pos-lista" class="p-5 space-y-3 overflow-y-auto flex-1">
      <!-- Se llena con JS -->
    </div>

    <!-- Footer -->
    <div class="border-t border-rose-100 px-6 py-3.5 bg-rose-50/30 flex justify-end shrink-0">
      <button type="button" onclick="cerrarModalVariantesPOS()" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition-all cursor-pointer">
        Listo / Cerrar
      </button>
    </div>
  </div>
</div>

<script>
    window.catalogoProductosPOS = <?= json_encode($productosPOS, JSON_UNESCAPED_UNICODE) ?>;
    window.hayCajaAbiertaPOS = <?= json_encode($hayCajaAbiertaPOS) ?>;
</script>
<?php include 'includes/footer.php'; ?>
<script src="/Tienda_perfumenes/assets/js/pos.js?v=<?= time() ?>"></script>
