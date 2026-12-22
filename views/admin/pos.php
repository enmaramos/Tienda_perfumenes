<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../controllers/mayorista_helper.php';

$historialMayoristaPOS = obtenerHistorialMayoristaClientesPOS($conn);

$usuarioIdPOS = intval($_SESSION['id_usuario'] ?? ($_SESSION['usuario_id'] ?? 1));
$tasaCambioPOS = defined('TASA_CAMBIO') ? TASA_CAMBIO : 36.62;
$rolIdPOS = intval($_SESSION['rol_id'] ?? 2);
$rolNomPOS = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
$esAdminPOS = ($rolIdPOS === 1 || $rolIdPOS === 3 || $rolNomPOS === 'administrador' || $rolNomPOS === 'admin');

// Helper para fecha sugerida de próximo pago según configuración del cliente
function sugerirFechaPagoPOS($tipoDia, $diaPago) {
    date_default_timezone_set('America/Managua');
    $hoy = new DateTime('today');
    $anio = (int)$hoy->format('Y');
    $mes  = (int)$hoy->format('m');
    $diaActual = (int)$hoy->format('d');

    if ($tipoDia === '15') {
        $objetivo = 15;
    } elseif ($tipoDia === '30') {
        $objetivo = 30;
    } elseif ($tipoDia === 'PERSONALIZADO' && intval($diaPago) >= 1 && intval($diaPago) <= 31) {
        $objetivo = intval($diaPago);
    } else {
        return ''; // Flexible: el usuario decide si poner fecha o dejarla vacía
    }

    $diasEnMesActual = (int)$hoy->format('t');
    $diaEfectivoMesActual = min($objetivo, $diasEnMesActual);
    if ($diaActual < $diaEfectivoMesActual) {
        return sprintf('%04d-%02d-%02d', $anio, $mes, $diaEfectivoMesActual);
    }
    $mesSig = (clone $hoy)->modify('first day of next month');
    $diaEfectivoSig = min($objetivo, (int)$mesSig->format('t'));
    return sprintf('%04d-%02d-%02d', (int)$mesSig->format('Y'), (int)$mesSig->format('m'), $diaEfectivoSig);
}

// Obtener clientes activos y su saldo pendiente actual
$clientesPOS = [];
$sqlClientesPOS = "
    SELECT c.id, c.nombre, c.telefono, c.cedula_ruc, c.permite_credito,
           c.limite_credito, c.tipo_dia_pago, c.dia_pago,
           COALESCE((
               SELECT SUM(v.saldo_pendiente)
               FROM ventas v
               WHERE v.cliente_id = c.id
                 AND v.tipo_venta = 'CREDITO'
                 AND v.status NOT IN ('ANULADO', 'CANCELADO')
                 AND v.saldo_pendiente > 0
           ), 0) AS deuda_actual
    FROM clientes c
    WHERE c.activo = 1
    ORDER BY CASE WHEN c.id = 1 THEN 0 ELSE 1 END, c.nombre ASC
";
$resCliPOS = $conn->query($sqlClientesPOS);
if ($resCliPOS) {
    while ($cRow = $resCliPOS->fetch_assoc()) {
        $tipoD = $cRow['tipo_dia_pago'] ?? 'FLEXIBLE';
        $diaP  = $cRow['dia_pago'] !== null ? intval($cRow['dia_pago']) : null;
        if ($tipoD === '15') $txtD = 'Día 15 de cada mes';
        elseif ($tipoD === '30') $txtD = 'Día 30 de cada mes';
        elseif ($tipoD === 'PERSONALIZADO' && $diaP) $txtD = "Día {$diaP} de cada mes";
        else $txtD = 'Flexible';

        $clientesPOS[] = [
            'id'                  => intval($cRow['id']),
            'nombre'              => $cRow['nombre'],
            'telefono'            => $cRow['telefono'] ?? '',
            'cedula_ruc'          => $cRow['cedula_ruc'] ?? '',
            'permite_credito'     => intval($cRow['permite_credito']) === 1 && intval($cRow['id']) !== 1,
            'limite_credito'      => ($cRow['limite_credito'] !== null && $cRow['limite_credito'] !== '') ? round(floatval($cRow['limite_credito']), 2) : null,
            'deuda_actual'        => round(floatval($cRow['deuda_actual']), 2),
            'tipo_dia_pago'       => $tipoD,
            'dia_pago'            => $diaP,
            'dia_pago_texto'      => $txtD,
            'fecha_pago_sugerida' => sugerirFechaPagoPOS($tipoD, $diaP)
        ];
    }
}

$exigirCajaAdminPOS = obtenerExigirCajaAdmin($conn);

// Verificar si existe una caja ABIERTA correspondiente al rol
$tieneCajaAbiertaRealPOS = false;
if ($esAdminPOS) {
    $stmtCajaPOS = $conn->prepare("
        SELECT c.id
        FROM cajas c
        INNER JOIN usuarios u ON c.usuario_id = u.id
        WHERE c.status = 'ABIERTA' AND u.rol_id = 1
        ORDER BY CASE WHEN c.usuario_id = ? THEN 0 ELSE 1 END, c.id DESC
        LIMIT 1
    ");
} else {
    $stmtCajaPOS = $conn->prepare("SELECT id FROM cajas WHERE status = 'ABIERTA' AND usuario_id = ? ORDER BY id DESC LIMIT 1");
}
if ($stmtCajaPOS) {
    $stmtCajaPOS->bind_param("i", $usuarioIdPOS);
    $stmtCajaPOS->execute();
    if ($stmtCajaPOS->get_result()->fetch_assoc()) {
        $tieneCajaAbiertaRealPOS = true;
    }
    $stmtCajaPOS->close();
}

// Los administradores pueden operar sin caja abierta cuando exigir_caja_admin = 0; vendedores siempre requieren caja
$puedeOperarPOS    = $tieneCajaAbiertaRealPOS || ($esAdminPOS && !$exigirCajaAdminPOS);
$hayCajaAbiertaPOS = $puedeOperarPOS;

// Obtener categorías activas que tengan al menos un producto vendible (precio > 0)
$categoriasDB = [];
$resCat = $conn->query("
    SELECT DISTINCT c.id, c.nombre
    FROM categorias c
    INNER JOIN productos p ON p.categoria_id = c.id AND p.activo = 1 AND p.precio_venta > 0
    WHERE c.activo = 1
    ORDER BY c.nombre ASC
");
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

// Obtener productos activos para el catálogo POS junto con sus variantes y lista de artículos elegibles para regalía
$productosPOS = [];
$articulosRegaliaPOS = [];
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
        $imgBase = !empty($p['imagen_url']) ? BASE_PATH . '/' . $p['imagen_url'] : '';
        $precioBaseProd = floatval($p['precio_venta']);
        $precioMayoristaProd = !empty($p['precio_mayorista']) ? floatval($p['precio_mayorista']) : null;
        $catNombreNorm = mb_strtolower(trim($p['categoria']), 'UTF-8');
        $esCatRegalia = in_array($catNombreNorm, ['regalías', 'regalias', 'muestras', 'muestra'], true) || $precioBaseProd <= 0;
        $stockBaseProd = intval($p['stock_actual']);

        $promoP = $promosPorProducto[$prodId] ?? null;
        $precioPromoP = $promoP ? calcularPrecioPromoPOS($precioBaseProd, $promoP) : $precioBaseProd;
        $tienePromoP = ($promoP !== null && $precioPromoP < $precioBaseProd);

        // Agregar producto base a la lista de artículos elegibles como regalía si tiene stock
        if ($stockBaseProd > 0) {
            $articulosRegaliaPOS[] = [
                'key'             => 'base_' . $prodId,
                'producto_id'     => $prodId,
                'variante_id'     => null,
                'variante_nombre' => null,
                'nombre'          => $p['nombre'],
                'sku'             => $p['sku'] ?? 'S/N',
                'categoria'       => $p['categoria'],
                'es_muestra'      => $esCatRegalia,
                'stock'           => $stockBaseProd,
                'imagen'          => $imgBase
            ];
        }

        $listaVariantes = [];
        $tieneVarianteVendible = false;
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
                $stockVar = intval($v['stock_actual']);
                $imgVar = !empty($v['imagen_url']) ? BASE_PATH . '/' . $v['imagen_url'] : $imgBase;

                if ($stockVar > 0) {
                    $etqVar = $v['nombre_variante']
                        . (!empty($v['medida']) ? ' (' . $v['medida'] . ')' : '')
                        . (!empty($v['color']) ? ' - ' . $v['color'] : '');
                    $articulosRegaliaPOS[] = [
                        'key'             => 'var_' . $vId,
                        'producto_id'     => $prodId,
                        'variante_id'     => $vId,
                        'variante_nombre' => $etqVar,
                        'nombre'          => $p['nombre'] . ' — ' . $etqVar,
                        'nombre_corto'    => $v['nombre_variante'],
                        'sku'             => $v['sku_variante'] ?: 'S/N',
                        'categoria'       => $p['categoria'],
                        'es_muestra'      => $esCatRegalia,
                        'stock'           => $stockVar,
                        'imagen'          => $imgVar
                    ];
                }

                if ($precioBaseVar > 0) {
                    $tieneVarianteVendible = true;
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
                        'stock'            => $stockVar,
                        'imagen'           => $imgVar
                    ];
                }
            }
        }

        // Solo mostrar en la grilla regular de venta los productos con precio > 0 (muestras gratuitas en C$ 0.00 van solo en Regalía)
        if ($precioBaseProd > 0 || $tieneVarianteVendible) {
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
                'stock'            => $stockBaseProd,
                'categoria'        => $p['categoria'],
                'imagen'           => $imgBase,
                'variantes'        => $listaVariantes
            ];
        }
    }
}
if ($stmtVarPOS) {
    $stmtVarPOS->close();
}

// Ordenar artículos de regalía: primero categoría Regalías / Muestras, luego alfabético
usort($articulosRegaliaPOS, function ($a, $b) {
    if ($a['es_muestra'] !== $b['es_muestra']) {
        return $a['es_muestra'] ? -1 : 1;
    }
    return strcasecmp($a['nombre'], $b['nombre']);
});

// Consultar Promociones con Regalía activas y vigentes ("Compra X -> Lleva Y Gratis")
$promosRegaliaPOS = [];
$sqlPromosReg = "
    SELECT pr.id, pr.nombre, pr.tipo_condicion, pr.modo_productos,
           pr.cantidad_minima, pr.monto_minimo, pr.filtro_genero,
           pr.regalo_producto_id, pr.regalo_variante_id, pr.regalo_cantidad,
           p.nombre AS regalo_prod_nombre, p.sku AS regalo_prod_sku,
           p.stock_actual AS regalo_prod_stock, p.imagen_url AS regalo_prod_img,
           vp.nombre_variante AS regalo_var_nombre, vp.medida AS regalo_var_medida,
           vp.color AS regalo_var_color, vp.sku_variante AS regalo_var_sku,
           vp.stock_actual AS regalo_var_stock, vp.imagen_url AS regalo_var_img
    FROM promociones_regalias pr
    INNER JOIN productos p ON pr.regalo_producto_id = p.id AND p.activo = 1
    LEFT JOIN variantes_producto vp ON pr.regalo_variante_id = vp.id AND vp.activo = 1
    WHERE pr.activo = 1
      AND (pr.fecha_inicio IS NULL OR pr.fecha_inicio <= NOW())
      AND (pr.fecha_fin IS NULL OR pr.fecha_fin >= NOW())
    ORDER BY pr.id DESC
";
$resPromosReg = $conn->query($sqlPromosReg);
if ($resPromosReg) {
    $stmtCondProd = $conn->prepare("SELECT producto_id, variante_id FROM promocion_regalia_productos WHERE promocion_regalia_id = ?");
    while ($pr = $resPromosReg->fetch_assoc()) {
        $prId = intval($pr['id']);
        $regVarId = !empty($pr['regalo_variante_id']) ? intval($pr['regalo_variante_id']) : null;
        if ($regVarId && empty($pr['regalo_var_nombre'])) {
            continue; // Variante regalo inactiva o eliminada
        }

        $condProductos = [];
        if ($stmtCondProd) {
            $stmtCondProd->bind_param("i", $prId);
            $stmtCondProd->execute();
            $resCP = $stmtCondProd->get_result();
            while ($cp = $resCP->fetch_assoc()) {
                $condProductos[] = [
                    'producto_id' => intval($cp['producto_id']),
                    'variante_id' => !empty($cp['variante_id']) ? intval($cp['variante_id']) : null
                ];
            }
        }

        $imgReg = !empty($pr['regalo_var_img'])
            ? BASE_PATH . '/' . $pr['regalo_var_img']
            : (!empty($pr['regalo_prod_img']) ? BASE_PATH . '/' . $pr['regalo_prod_img'] : '');
        $varEtq = $regVarId
            ? ($pr['regalo_var_nombre'] . (!empty($pr['regalo_var_medida']) ? ' (' . $pr['regalo_var_medida'] . ')' : '') . (!empty($pr['regalo_var_color']) ? ' - ' . $pr['regalo_var_color'] : ''))
            : null;

        $promosRegaliaPOS[] = [
            'id'                  => $prId,
            'nombre'              => $pr['nombre'],
            'tipo_condicion'      => $pr['tipo_condicion'],
            'modo_productos'      => $pr['modo_productos'] ?? 'TODOS',
            'cantidad_minima'     => intval($pr['cantidad_minima'] ?? 0),
            'monto_minimo'        => floatval($pr['monto_minimo'] ?? 0),
            'filtro_genero'       => $pr['filtro_genero'] ?? 'TODOS',
            'productos_condicion' => $condProductos,
            'regalo_producto_id'  => intval($pr['regalo_producto_id']),
            'regalo_variante_id'  => $regVarId,
            'regalo_variante_nom' => $varEtq,
            'regalo_nombre'       => $regVarId ? ($pr['regalo_var_nombre']) : $pr['regalo_prod_nombre'],
            'regalo_sku'          => $regVarId ? ($pr['regalo_var_sku'] ?: 'S/N') : ($pr['regalo_prod_sku'] ?: 'S/N'),
            'regalo_stock'        => $regVarId ? intval($pr['regalo_var_stock']) : intval($pr['regalo_prod_stock']),
            'regalo_cantidad'     => max(1, intval($pr['regalo_cantidad'] ?? 1)),
            'regalo_imagen'       => $imgReg
        ];
    }
    if ($stmtCondProd) $stmtCondProd->close();
}
?>

<main class="pt-[72px] pb-28 lg:pb-10 px-3 sm:px-6 md:px-8 w-full transition-all">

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
            <a href="<?= BASE_PATH ?>/views/admin/caja_arqueo.php" class="shrink-0 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition-all flex items-center gap-1.5">
              <i class="ph-bold ph-vault text-sm"></i>
              <span>Ir a Caja y Arqueo</span>
            </a>
          </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-6 lg:h-[calc(100vh-120px)]">
          <!-- Catálogo Interactivo con Búsqueda -->
          <div class="lg:col-span-8 flex flex-col gap-3 lg:gap-4 lg:h-full min-h-0">
            <div class="sticky top-[68px] z-20 lg:static lg:z-auto frosted-card rounded-2xl p-3 sm:p-4 flex flex-col sm:flex-row gap-2.5 sm:gap-3 items-center justify-between shadow-sm shrink-0 overflow-hidden bg-white/95 lg:bg-white/70 backdrop-blur-md">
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

            <!-- Grilla de Tarjetas POS (Scroll natural en móvil, scroll interno en escritorio) -->
            <div id="pos-catalogo-grid" class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-4 flex-1 min-h-0 lg:overflow-y-auto lg:pr-1 content-start">
              <!-- Se inyecta dinámicamente con JS -->
            </div>
          </div>

          <!-- Ticket de Venta en Vivo (Drawer pantalla completa en móvil, panel lateral fijo en escritorio) -->
          <div id="pos-ticket-panel" class="hidden lg:flex fixed inset-0 z-40 lg:static lg:inset-auto lg:z-auto lg:col-span-4 bg-white lg:bg-transparent frosted-card rounded-none lg:rounded-2xl p-4 sm:p-5 flex-col justify-between shadow-2xl lg:shadow-lg border-0 lg:border-2 border-rose-300 h-[100dvh] lg:h-full min-h-0 overflow-hidden">
            <!-- Cabecera Fija del Ticket -->
            <div class="border-b border-rose-200 pb-2.5 mb-2.5 shrink-0 space-y-2">
              <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                  <!-- Botón volver al catálogo (solo móvil) -->
                  <button type="button" onclick="cerrarTicketMovilPOS()" title="Seguir agregando perfumes" class="lg:hidden w-8 h-8 rounded-xl bg-rose-100 text-rose-700 hover:bg-rose-200 flex items-center justify-center shrink-0 active:scale-95 transition-all cursor-pointer">
                    <i class="ph-bold ph-arrow-left text-base"></i>
                  </button>
                  <i class="ph-duotone ph-receipt text-2xl text-rose-600 hidden lg:inline-block"></i>
                  <div class="min-w-0">
                    <h3 class="font-serif font-bold text-base sm:text-lg text-noir leading-tight truncate">Ticket Actual</h3>
                    <p class="text-[10px] text-zinc-500 truncate">Ajusta cantidad y precio unitario</p>
                  </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <?php if ($esAdminPOS): ?>
                    <button type="button" onclick="abrirModalRegaliaPOS()" title="Agregar un perfume, variante o muestra gratis como cortesía (C$ 0.00)"
                      class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-900 font-bold text-[11px] flex items-center gap-1 transition-all cursor-pointer shadow-2xs">
                      <i class="ph-bold ph-gift text-amber-600 text-xs"></i>
                      <span>Regalía</span>
                    </button>
                  <?php endif; ?>
                  <button type="button" onclick="vaciarTicket()" class="text-[11px] text-rose-600 hover:underline font-bold cursor-pointer">Limpiar</button>
                  <span id="cant-items-ticket-pos" class="flex justify-center items-center bg-rose-600 rounded-full w-6 h-6 font-bold text-white text-[11px]">0</span>
                </div>
              </div>

              <!-- Selector Compacto de Cliente -->
              <div class="flex items-center gap-1.5">
                <div class="relative flex-1 min-w-0">
                  <i class="ph-bold ph-user absolute left-2.5 top-1/2 -translate-y-1/2 text-rose-500 text-xs pointer-events-none"></i>
                  <select id="pos-cliente-select" onchange="seleccionarClientePOS(this.value)" class="w-full bg-white border border-rose-200 rounded-xl pl-7 pr-2.5 py-1.5 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer truncate">
                    <?php foreach ($clientesPOS as $cliP):
                      $tieneMayVig = !empty($historialMayoristaPOS[$cliP['id']]['vigente']);
                    ?>
                      <option value="<?= $cliP['id'] ?>">
                        <?= htmlspecialchars($cliP['nombre']) ?><?= $tieneMayVig ? ' · Mayorista 2m' : '' ?><?= $cliP['permite_credito'] ? ' ★ Crédito' : '' ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <button type="button" onclick="abrirModalClienteRapidoPOS()" title="Registrar nuevo cliente rápido" class="shrink-0 w-8 h-8 rounded-xl bg-rose-100 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 flex items-center justify-center transition-all cursor-pointer">
                  <i class="ph-bold ph-user-plus text-sm"></i>
                </button>
              </div>
              <div id="pos-cliente-info-pill" class="hidden text-[10px] px-2.5 py-1 rounded-lg bg-rose-50/80 border border-rose-200/80 text-rose-900 flex items-center justify-between gap-2"></div>
              <div id="pos-cliente-mayorista-pill" class="hidden text-[10px] px-2.5 py-1.5 rounded-lg border flex items-center justify-between gap-2"></div>
              <div id="pos-barra-mayorista-ticket" class="hidden text-[10px] px-2.5 py-1.5 rounded-lg border flex items-center justify-between gap-2"></div>
            </div>

            <!-- Lista de Items en Ticket (ÚNICA ZONA CON SCROLL EN EL TICKET) -->
            <div id="pos-ticket-items" class="space-y-2.5 flex-1 min-h-[220px] lg:min-h-0 overflow-y-auto pr-1 text-xs">
              <p class="text-center py-12 text-rose-400 italic">No hay perfumes seleccionados</p>
            </div>

            <!-- Banner dinámico de Promociones con Regalía desbloqueadas -->
            <div id="pos-banner-promos-regalia" class="hidden mt-2 space-y-1.5 shrink-0 max-h-28 overflow-y-auto pr-0.5"></div>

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

              <div class="grid grid-cols-12 gap-2">
                <button type="button" onclick="abrirModalCobroPOS()" class="col-span-7 py-3 rounded-xl bg-gradient-to-r from-rose-600 via-pink-600 to-rose-600 hover:from-rose-500 hover:to-pink-500 text-white font-bold text-[11px] uppercase tracking-wider shadow-lg shadow-rose-400/40 transition-all cursor-pointer flex items-center justify-center gap-1.5">
                  <i class="ph-bold ph-cash-register text-sm"></i>
                  <span>Cobrar Contado</span>
                </button>
                <button type="button" onclick="abrirModalCreditoPOS()" class="col-span-5 py-3 rounded-xl bg-noir hover:bg-noir/90 text-white font-bold text-[11px] uppercase tracking-wider shadow-md transition-all cursor-pointer flex items-center justify-center gap-1.5">
                  <i class="ph-bold ph-handshake text-sm text-amber-300"></i>
                  <span>Fiado / Crédito</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ======================= BARRA FLOTANTE DE TICKET SOLO PARA MÓVIL (< lg) ======================= -->
      <div id="pos-barra-movil" class="lg:hidden fixed bottom-9 left-3 right-3 z-30">
        <button type="button" onclick="abrirTicketMovilPOS()"
          class="w-full px-4 py-3 rounded-2xl bg-gradient-to-r from-noir via-rose-950 to-noir text-white shadow-xl shadow-rose-950/35 border border-rose-400/40 flex items-center justify-between gap-3 active:scale-[0.98] transition-all cursor-pointer">
          <div class="flex items-center gap-3 min-w-0">
            <div class="relative w-10 h-10 rounded-xl bg-rose-600 text-white flex items-center justify-center shrink-0 shadow-md">
              <i class="ph-bold ph-shopping-bag-open text-lg"></i>
              <span id="pos-movil-badge-cant" class="absolute -top-1.5 -right-1.5 min-w-[20px] h-5 px-1 rounded-full bg-amber-400 text-noir font-black text-[10px] flex items-center justify-center shadow-xs">0</span>
            </div>
            <div class="text-left min-w-0">
              <span class="block text-[10px] uppercase tracking-wider text-rose-200 font-bold leading-none">Ticket Actual</span>
              <span id="pos-movil-total" class="block font-serif font-black text-lg text-white leading-tight mt-0.5 truncate">C$ 0.00</span>
            </div>
          </div>
          <span class="px-3.5 py-2 rounded-xl bg-rose-600 text-white font-bold text-xs flex items-center gap-1.5 shrink-0 shadow-sm">
            <span>Ver Ticket</span>
            <i class="ph-bold ph-arrow-right text-xs"></i>
          </span>
        </button>
      </div>

</main>

<!-- ======================= MODAL DE MÉTODO DE PAGO Y COBRO EN POS ======================= -->
<div id="modalCobroPOS" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-3 sm:p-4">
  <div class="bg-white border border-rose-200 rounded-3xl max-w-md w-full shadow-2xl overflow-hidden flex flex-col max-h-[92dvh] animate-fade-in">
    <!-- Header -->
    <div class="flex items-center justify-between border-b border-rose-100 px-5 sm:px-6 py-3.5 sm:py-4 bg-rose-50/50 shrink-0">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xl shadow-xs shrink-0">
          <i class="ph-duotone ph-wallet"></i>
        </div>
        <div>
          <h3 class="font-serif font-bold text-base sm:text-lg text-noir leading-tight">Confirmar Cobro</h3>
          <p class="text-[11px] text-rose-700 font-medium">Selecciona el método de pago e ingresa el monto recibido</p>
        </div>
      </div>
      <button type="button" onclick="cerrarModalCobroPOS()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center transition-colors cursor-pointer shrink-0">
        <i class="ph-bold ph-x text-base"></i>
      </button>
    </div>

    <!-- Body -->
    <div class="p-4 sm:p-6 space-y-4 sm:space-y-5 overflow-y-auto flex-1">
      <!-- Resumen de Total a Pagar -->
      <div class="p-4 rounded-2xl bg-rose-50/70 border border-rose-200 text-center space-y-1">
        <span class="text-[11px] font-bold uppercase tracking-wider text-rose-800 block">Total a Cobrar</span>
        <p id="modal-cobro-total-nio" class="font-serif font-black text-3xl text-rose-600 leading-none">C$ 0.00</p>
        <p id="modal-cobro-total-usd" class="text-xs font-bold text-rose-900 pt-1">Equivalente: $0.00 USD (T.C. <?= number_format($tasaCambioPOS, 2) ?>)</p>
        <p id="modal-cobro-cliente-lbl" class="text-[11px] font-semibold text-zinc-600 pt-0.5">Cliente: Cliente General</p>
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
    <div class="border-t border-rose-100 px-5 sm:px-6 py-3.5 sm:py-4 bg-rose-50/30 flex items-center justify-end gap-2.5 shrink-0">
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

<!-- ======================= MODAL DE VENTA AL CRÉDITO / FIADO EN POS ======================= -->
<div id="modalCreditoPOS" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
  <div class="bg-white border border-rose-200 rounded-3xl max-w-md w-full shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
    <!-- Header -->
    <div class="flex items-center justify-between border-b border-rose-100 px-6 py-4 bg-gradient-to-r from-amber-50 to-rose-50 shrink-0">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-xl shadow-xs">
          <i class="ph-duotone ph-handshake"></i>
        </div>
        <div>
          <h3 class="font-serif font-bold text-lg text-noir leading-tight">Venta al Crédito / Fiado</h3>
          <p class="text-[11px] text-amber-900/80 font-medium">Prima inicial opcional · Abonos libres sin intereses</p>
        </div>
      </div>
      <button type="button" onclick="cerrarModalCreditoPOS()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center cursor-pointer">
        <i class="ph-bold ph-x text-base"></i>
      </button>
    </div>

    <!-- Body -->
    <div class="p-5 space-y-4 overflow-y-auto text-xs">
      <!-- Cliente de Crédito -->
      <div class="space-y-1.5">
        <label class="block text-[11px] font-bold text-rose-900 uppercase tracking-wider">Cliente con Crédito Habilitado:</label>
        <select id="cred-pos-cliente" onchange="actualizarInfoClienteModalCredito()" class="w-full bg-white border border-rose-300 rounded-xl px-3 py-2.5 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 cursor-pointer">
          <option value="">— Selecciona un cliente autorizado —</option>
        </select>
        <div id="cred-pos-cliente-resumen" class="hidden p-2.5 rounded-xl bg-amber-50/70 border border-amber-200 text-[11px] text-amber-950 flex flex-wrap justify-between gap-1.5"></div>
      </div>

      <!-- Total de la Venta -->
      <div class="p-3.5 rounded-2xl bg-rose-50/70 border border-rose-200 flex items-center justify-between">
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-rose-800 block">Total del Ticket</span>
          <span id="cred-pos-total-usd" class="text-[11px] font-semibold text-zinc-600">≈ $0.00 USD (T.C. <?= number_format($tasaCambioPOS, 2) ?>)</span>
        </div>
        <span id="cred-pos-total-nio" class="font-serif font-black text-2xl text-rose-600">C$ 0.00</span>
      </div>

      <!-- Prima Inicial (OPCIONAL) -->
      <div class="p-3.5 rounded-2xl bg-white border border-rose-200 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <label class="font-bold text-noir text-xs">Prima / Abono Inicial <span class="text-emerald-700 font-semibold">(Opcional)</span></label>
          <div class="inline-flex rounded-lg bg-rose-50 border border-rose-200 p-0.5 text-[10px] font-bold">
            <button type="button" id="btn-cred-moneda-nio" onclick="seleccionarMonedaPrimaPOS('NIO')" class="px-2 py-0.5 rounded-md bg-rose-600 text-white cursor-pointer">C$</button>
            <button type="button" id="btn-cred-moneda-usd" onclick="seleccionarMonedaPrimaPOS('USD')" class="px-2 py-0.5 rounded-md text-rose-800 cursor-pointer">$ USD</button>
          </div>
        </div>
        <input type="number" step="0.01" min="0" id="cred-pos-prima" oninput="calcularSaldoCreditoPOS()" placeholder="0.00 (Déjalo vacío si no da prima)" class="w-full bg-rose-50/50 border border-rose-200 rounded-xl px-3 py-2 font-extrabold text-sm text-noir text-right focus:outline-none focus:ring-2 focus:ring-rose-400">
        <div class="flex items-center justify-between pt-2 border-t border-rose-100">
          <span class="font-bold text-rose-900">Saldo que quedará pendiente:</span>
          <span id="cred-pos-saldo-pendiente" class="font-serif font-black text-lg text-amber-700">C$ 0.00</span>
        </div>
      </div>

      <!-- Fecha de Próximo Pago (Solo si el cliente tiene día fijo; oculto para clientes Flexibles) -->
      <div id="cred-pos-bloque-fecha" class="hidden space-y-1.5">
        <div class="flex items-center justify-between gap-2">
          <label class="text-[11px] font-bold text-rose-900 uppercase tracking-wider">Próxima Fecha de Pago</label>
          <span id="cred-pos-dia-fijo-badge" class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-800 text-[10px] font-bold"></span>
        </div>
        <input type="date" id="cred-pos-fecha-pago" class="w-full bg-white border border-rose-200 rounded-xl px-3 py-2 text-xs font-bold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
      </div>

      <!-- Aviso para Clientes con Pago Flexible (Sin selección de fecha) -->
      <div id="cred-pos-bloque-flexible" class="hidden p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 text-[11px] text-emerald-900 flex items-center gap-2.5">
        <i class="ph-bold ph-calendar-slash text-base text-emerald-700 shrink-0"></i>
        <div>
          <span class="font-bold block">Cliente con Pagos Flexibles</span>
          <span class="text-[10px] text-emerald-800">No requiere fecha fija de pago; podrá abonar libremente cuando desee.</span>
        </div>
      </div>

      <!-- Notas -->
      <div>
        <label class="block text-[11px] font-bold text-rose-900 uppercase tracking-wider mb-1">Notas / Acuerdo <span class="text-zinc-400 font-normal normal-case">(Opcional)</span></label>
        <input type="text" id="cred-pos-notas" placeholder="Ej: Abona en la próxima quincena..." class="w-full bg-rose-50/40 border border-rose-200 rounded-xl px-3 py-2 text-xs text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
      </div>
    </div>

    <!-- Footer -->
    <div class="border-t border-rose-100 px-6 py-4 bg-rose-50/30 flex items-center justify-end gap-2.5 shrink-0">
      <button type="button" onclick="cerrarModalCreditoPOS()" class="px-4 py-2.5 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 text-rose-800 font-bold text-xs cursor-pointer">
        Cancelar
      </button>
      <button type="button" id="btn-confirmar-credito-pos" onclick="procesarCreditoPOS()" class="px-5 py-2.5 rounded-xl bg-noir hover:bg-noir/90 text-white font-bold text-xs uppercase tracking-wider shadow-md cursor-pointer flex items-center gap-1.5">
        <i class="ph-bold ph-printer text-sm text-amber-300"></i>
        <span>Registrar Fiado e Imprimir</span>
      </button>
    </div>
  </div>
</div>

<!-- ======================= MODAL REGISTRO RÁPIDO DE CLIENTE EN POS ======================= -->
<div id="modalClienteRapidoPOS" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
  <div class="bg-white border border-rose-200 rounded-3xl max-w-md w-full shadow-2xl overflow-hidden flex flex-col">
    <div class="flex items-center justify-between border-b border-rose-100 px-5 py-4 bg-rose-50/50">
      <div class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-lg">
          <i class="ph-duotone ph-user-plus"></i>
        </div>
        <div>
          <h3 class="font-serif font-bold text-base text-noir leading-tight">Nuevo Cliente Rápido</h3>
          <p class="text-[11px] text-rose-700">Se seleccionará automáticamente en tu ticket</p>
        </div>
      </div>
      <button type="button" onclick="cerrarModalClienteRapidoPOS()" class="w-8 h-8 rounded-full hover:bg-rose-100 text-rose-700 flex items-center justify-center cursor-pointer">
        <i class="ph-bold ph-x text-base"></i>
      </button>
    </div>

    <form id="form-cliente-rapido-pos" class="p-5 space-y-3 text-xs">
      <div>
        <label class="block font-bold text-rose-900 mb-1">Nombre Completo <span class="text-rose-600">*</span></label>
        <input type="text" id="rap_cli_nombre" name="nombre" required placeholder="Ej: Carlos Méndez" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl font-semibold text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
      </div>
      <div class="grid grid-cols-2 gap-2.5">
        <div>
          <label class="block font-bold text-rose-900 mb-1">Teléfono</label>
          <input type="text" id="rap_cli_telefono" name="telefono" placeholder="8888-8888" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
        </div>
        <div>
          <label class="block font-bold text-rose-900 mb-1">Cédula</label>
          <input type="text" id="rap_cli_cedula" name="cedula_ruc" placeholder="Opcional" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-noir focus:outline-none focus:ring-2 focus:ring-rose-400">
        </div>
      </div>

      <?php if ($esAdminPOS): ?>
        <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200 space-y-2.5">
          <label class="inline-flex items-center gap-2 cursor-pointer">
            <input type="checkbox" id="rap_cli_credito" name="permite_credito" value="1" onchange="document.getElementById('rap_cli_cred_opts').classList.toggle('hidden', !this.checked)" class="w-4 h-4 rounded text-rose-600 border-rose-300 cursor-pointer">
            <span class="font-bold text-amber-950">Habilitar Crédito / Fiado</span>
          </label>
          <div id="rap_cli_cred_opts" class="hidden space-y-2 pt-2 border-t border-amber-200/80">
            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="block font-bold text-amber-900 text-[10px] mb-0.5">Tope C$ (Vacío = Sin límite)</label>
                <input type="number" step="0.01" min="0" name="limite_credito" placeholder="Sin límite" class="w-full px-2.5 py-1.5 bg-white border border-amber-200 rounded-lg font-bold text-noir">
              </div>
              <div>
                <label class="block font-bold text-amber-900 text-[10px] mb-0.5">Día de Pago</label>
                <select name="tipo_dia_pago" onchange="document.getElementById('rap_cli_dia_custom').classList.toggle('hidden', this.value !== 'PERSONALIZADO')" class="w-full px-2 py-1.5 bg-white border border-amber-200 rounded-lg font-bold text-noir">
                  <option value="FLEXIBLE">Flexible</option>
                  <option value="15">Día 15</option>
                  <option value="30">Día 30</option>
                  <option value="PERSONALIZADO">Otro día...</option>
                </select>
              </div>
            </div>
            <div id="rap_cli_dia_custom" class="hidden">
              <input type="number" min="1" max="31" name="dia_pago" placeholder="Digita día del mes (1-31)" class="w-full px-2.5 py-1.5 bg-white border border-amber-200 rounded-lg font-bold text-noir">
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="cerrarModalClienteRapidoPOS()" class="px-4 py-2 rounded-xl border border-rose-200 bg-white text-rose-800 font-bold cursor-pointer">Cancelar</button>
        <button type="submit" id="btn-guardar-cli-rapido" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold cursor-pointer">Guardar y Seleccionar</button>
      </div>
    </form>
  </div>
</div>

<?php if ($esAdminPOS): ?>
<!-- ======================= MODAL AGREGAR REGALÍA / CORTESÍA AL TICKET POS ======================= -->
<div id="modalRegaliaPOS" class="fixed inset-0 bg-noir/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
  <div class="bg-white border border-amber-200 rounded-3xl max-w-md w-full shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
    <div class="flex items-center justify-between border-b border-amber-100 px-5 py-4 bg-gradient-to-r from-amber-50 to-rose-50 shrink-0">
      <div class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg shadow-2xs">
          <i class="ph-duotone ph-gift"></i>
        </div>
        <div>
          <h3 class="font-serif font-bold text-base text-noir leading-tight">Agregar Regalía al Ticket</h3>
          <p class="text-[11px] text-amber-900/80 font-medium">Se factura en C$ 0.00 y descuenta inventario automáticamente</p>
        </div>
      </div>
      <button type="button" onclick="cerrarModalRegaliaPOS()" class="w-8 h-8 rounded-full hover:bg-amber-100 text-amber-800 flex items-center justify-center cursor-pointer">
        <i class="ph-bold ph-x text-base"></i>
      </button>
    </div>

    <div class="p-5 space-y-3.5 text-xs overflow-y-auto">
      <input type="hidden" id="pos-reg-articulo" value="">

      <!-- Buscador único con lista visual desplegable de imágenes -->
      <div class="space-y-2">
        <label class="block font-bold text-rose-900">Buscar y elegir perfume, variante o muestra <span class="text-rose-600">*</span></label>
        <div class="relative">
          <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-amber-600 text-sm pointer-events-none"></i>
          <input
            type="text"
            id="pos-reg-buscar"
            autocomplete="off"
            onfocus="abrirListaRegaliaPOS()"
            onclick="abrirListaRegaliaPOS()"
            oninput="filtrarOpcionesRegaliaPOS(this.value)"
            placeholder="Haz clic para ver todos o escribe nombre / SKU..."
            class="w-full pl-9 pr-8 py-2.5 bg-amber-50/40 border border-amber-300 rounded-xl text-xs font-semibold text-noir focus:outline-none focus:ring-2 focus:ring-amber-400"
          >
          <button
            type="button"
            id="btn-limpiar-buscar-reg"
            onclick="limpiarBusquedaRegaliaPOS()"
            title="Limpiar búsqueda"
            class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full bg-amber-100 hover:bg-amber-200 text-amber-800 flex items-center justify-center text-[10px] font-bold cursor-pointer"
          >✕</button>
        </div>

        <!-- Tarjeta del artículo seleccionado -->
        <div id="pos-reg-seleccionado" class="hidden p-2.5 rounded-2xl bg-emerald-50/70 border border-emerald-300 flex items-center justify-between gap-2.5"></div>

        <!-- Lista visual ordenada con imágenes -->
        <div id="pos-reg-lista-visual" class="hidden max-h-60 overflow-y-auto rounded-2xl border border-amber-200 bg-white shadow-inner divide-y divide-rose-100/70"></div>
      </div>

      <div class="grid grid-cols-3 gap-2.5">
        <div>
          <label class="block font-bold text-rose-900 mb-1">Cantidad</label>
          <input type="number" id="pos-reg-cantidad" min="1" value="1" class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl font-extrabold text-center text-noir focus:outline-none focus:ring-2 focus:ring-amber-400">
        </div>
        <div class="col-span-2">
          <label class="block font-bold text-rose-900 mb-1">Motivo / Nota <span class="text-zinc-400 font-normal">(Opcional)</span></label>
          <input type="text" id="pos-reg-motivo" placeholder="Ej: Cortesía al cliente, muestra gratis..." class="w-full px-3 py-2 bg-rose-50/40 border border-rose-200 rounded-xl text-noir focus:outline-none focus:ring-2 focus:ring-amber-400">
        </div>
      </div>

      <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200/80 text-[11px] text-amber-950 flex items-start gap-2">
        <i class="ph-bold ph-info text-amber-700 text-sm shrink-0 mt-0.5"></i>
        <span>Esta cortesía quedará ligada a la venta actual (Contado o Crédito). Si deseas regalar algo <b>sin realizar una venta</b>, usa el módulo <a href="<?= BASE_PATH ?>/views/admin/regalias.php" class="underline font-bold text-rose-700">Promociones y Regalías → Regalar Sin Venta</a>.</span>
      </div>
    </div>

    <div class="border-t border-amber-100 px-5 py-3.5 bg-amber-50/30 flex items-center justify-end gap-2 shrink-0">
      <button type="button" onclick="cerrarModalRegaliaPOS()" class="px-4 py-2 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 text-rose-800 font-bold text-xs cursor-pointer">
        Cancelar
      </button>
      <button type="button" onclick="agregarRegaliaManualAlTicket()" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-sm cursor-pointer flex items-center gap-1.5">
        <i class="ph-bold ph-gift text-sm"></i>
        <span>Agregar Gratis (C$ 0.00)</span>
      </button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
    window.catalogoProductosPOS = <?= json_encode($productosPOS, JSON_UNESCAPED_UNICODE) ?>;
    window.articulosRegaliaPOS = <?= json_encode($articulosRegaliaPOS, JSON_UNESCAPED_UNICODE) ?>;
    window.promosRegaliaPOS = <?= json_encode($promosRegaliaPOS, JSON_UNESCAPED_UNICODE) ?>;
    window.esAdminPOS = <?= json_encode($esAdminPOS) ?>;
    window.hayCajaAbiertaPOS = <?= json_encode($hayCajaAbiertaPOS) ?>;
    window.clientesPOS = <?= json_encode($clientesPOS, JSON_UNESCAPED_UNICODE) ?>;
    window.historialMayoristaClientesPOS = <?= json_encode($historialMayoristaPOS, JSON_UNESCAPED_UNICODE) ?>;
    window.MIN_UNIDADES_MAYORISTA = <?= json_encode(MIN_UNIDADES_MAYORISTA) ?>;
    window.MESES_VIGENCIA_MAYORISTA = <?= json_encode(MESES_VIGENCIA_MAYORISTA) ?>;
    window.tasaCambioPOS = <?= json_encode($tasaCambioPOS) ?>;
</script>
<?php include 'includes/footer.php'; ?>
<script src="<?= BASE_PATH ?>/assets/js/pos.js?v=<?= time() ?>"></script>
