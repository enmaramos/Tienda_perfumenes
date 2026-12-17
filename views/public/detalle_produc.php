<?php
header('Content-Type: text/html; charset=UTF-8');
// Conexión a la base de datos
include __DIR__ . '/../../config/conexion.php';

// Configuración general
date_default_timezone_set('America/Managua');
$moneda = '$';
$tasa_cambio = 36.65;
$whatsapp_tienda = "50589385359"; // WhatsApp Oficial Garagon

// Cargar configuración de la tienda web
$res_cfg = $conn->query("SELECT * FROM configuracion_web WHERE id = 1");
$config_web = ($res_cfg && $res_cfg->num_rows > 0) ? $res_cfg->fetch_assoc() : [];
$nombre_tienda_web = !empty($config_web['nombre_tienda']) ? $config_web['nombre_tienda'] : 'Perfumería Garagon';
$slogan_web = !empty($config_web['slogan']) ? $config_web['slogan'] : 'Haute Parfumerie & Fragancias Exclusivas';
$logo_url_web = !empty($config_web['logo_url']) ? BASE_PATH . '/' . ltrim($config_web['logo_url'], '/') : BASE_PATH . '/assets/img/logo_sin _fondo.png';
$color_primario_web = !empty($config_web['color_primario']) ? $config_web['color_primario'] : '#d4af37';
$color_fondo_web = !empty($config_web['color_fondo']) ? $config_web['color_fondo'] : '#0b0910';
$color_cards_web = !empty($config_web['color_cards']) ? $config_web['color_cards'] : '#15121e';
$color_texto_web = !empty($config_web['color_texto']) ? $config_web['color_texto'] : '#f4f4f5';
$fuente_titulos_web = !empty($config_web['fuente_titulos']) ? $config_web['fuente_titulos'] : 'Cinzel';
$tamano_letra_web = !empty($config_web['tamano_letra']) ? $config_web['tamano_letra'] : '14';
$tamano_letra_px = is_numeric($tamano_letra_web) ? intval($tamano_letra_web) : 14;

$categorias_ocultas_arr = !empty($config_web['categorias_ocultas']) ? json_decode($config_web['categorias_ocultas'], true) : [];
if (!is_array($categorias_ocultas_arr)) $categorias_ocultas_arr = [];

$productos_ocultos_arr = !empty($config_web['productos_ocultos']) ? json_decode($config_web['productos_ocultos'], true) : [];
if (!is_array($productos_ocultos_arr)) $productos_ocultos_arr = [];

// Helper robusto y veloz para resolver URLs de imágenes
function resolverUrlImagen($url) {
    if (empty($url)) return '';
    if (preg_match('/^https?:\/\//i', $url) || strpos($url, 'data:') === 0) return $url;
    $limpio = preg_replace('/^(\.\.\/)+/', '', trim($url));
    $limpio = ltrim($limpio, '/');
    if (strpos($limpio, 'Tienda_perfumenes/') === 0) {
        $limpio = substr($limpio, strlen('Tienda_perfumenes/'));
    }
    if (strpos($limpio, 'uploads/') !== 0 && strpos($limpio, 'assets/') !== 0) {
        $limpio = 'uploads/productos/' . $limpio;
    }
    $partes = explode('/', $limpio);
    $partesEncoded = array_map('rawurlencode', $partes);
    return BASE_PATH . '/' . implode('/', $partesEncoded);
}

// Capturar ID del producto
$prod_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$ahora = date('Y-m-d H:i:s');

// 1. Consultar producto principal (rápido y directo)
$producto = null;
if ($prod_id > 0) {
    $stmt = $conn->prepare("SELECT p.*, c.nombre AS categoria_nombre 
                            FROM productos p 
                            LEFT JOIN categorias c ON p.categoria_id = c.id 
                            WHERE p.id = ?
                              AND p.activo = 1
                              AND (
                                  COALESCE(p.stock_actual, 0) > 0
                                  OR EXISTS (
                                      SELECT 1 FROM variantes_producto vp
                                      WHERE vp.producto_id = p.id
                                        AND vp.activo = 1
                                        AND COALESCE(vp.stock_actual, 0) > 0
                                  )
                              )
                            LIMIT 1");
    $stmt->bind_param("i", $prod_id);
    $stmt->execute();
    $res_prod = $stmt->get_result();
    if ($res_prod && $res_prod->num_rows > 0) {
        $prodTmp = $res_prod->fetch_assoc();
        // Si el producto o su categoría están ocultos momentáneamente, o no tiene precio de venta (muestra gratuita C$ 0.00), no mostrar
        $esRegaliaWeb = floatval($prodTmp['precio_venta'] ?? 0) <= 0;
        $estaOculto = $esRegaliaWeb ||
                      in_array((int)$prodTmp['id'], $productos_ocultos_arr) || 
                      (!empty($prodTmp['categoria_id']) && in_array((int)$prodTmp['categoria_id'], $categorias_ocultas_arr));
        if (!$estaOculto) {
            $producto = $prodTmp;
        }
    }
    $stmt->close();
}

$variantes = [];
$tiene_promo_base = false;
$precio_base_regular = 0;
$precio_base_final = 0;
$descuento_base_badge = '';
$relacionados = [];
$promos_regalia_este_prod = [];

require_once __DIR__ . '/includes/promos_regalias_web.php';
$regaliasWebDet = obtenerPromosRegaliasWeb($conn, 'resolverUrlImagen');
if ($producto) {
    $pidDet = intval($producto['id']);
    foreach ($regaliasWebDet['promos'] as $prDet) {
        if ($prDet['tipo_condicion'] === 'PRODUCTOS') {
            foreach ($prDet['productos_condicion'] as $cpDet) {
                if (intval($cpDet['producto_id']) === $pidDet) {
                    $promos_regalia_este_prod[] = $prDet;
                    break;
                }
            }
        } else {
            $promos_regalia_este_prod[] = $prDet;
        }
    }
}

if ($producto) {
    $producto['imagen_url'] = resolverUrlImagen($producto['imagen_url']);

    // 2. Cargar variantes activas con stock disponible del producto
    $stmt_v = $conn->prepare("SELECT * FROM variantes_producto WHERE producto_id = ? AND activo = 1 AND COALESCE(stock_actual, 0) > 0 ORDER BY precio_venta ASC");
    $stmt_v->bind_param("i", $producto['id']);
    $stmt_v->execute();
    $res_v = $stmt_v->get_result();
    $var_ids = [];
    if ($res_v) {
        while ($v = $res_v->fetch_assoc()) {
            $v['imagen_url'] = resolverUrlImagen($v['imagen_url']);
            $var_ids[] = intval($v['id']);
            $variantes[] = $v;
        }
    }
    $stmt_v->close();

    // 3. Consultar promociones activas ÚNICAMENTE para este producto y sus variantes (optimizado)
    $promos_activas = [];
    $cond_ids = "pp.producto_id = {$producto['id']}";
    if (!empty($var_ids)) {
        $cond_ids .= " OR pp.variante_id IN (" . implode(',', $var_ids) . ")";
    }

    $sql_pr = "SELECT pr.*, pp.producto_id, pp.variante_id 
               FROM promociones pr 
               INNER JOIN producto_promocion pp ON pr.id = pp.promocion_id 
               WHERE pr.activo = 1 
                 AND ($cond_ids)
                 AND (pr.fecha_inicio IS NULL OR pr.fecha_inicio <= '$ahora') 
                 AND (pr.fecha_fin IS NULL OR pr.fecha_fin >= '$ahora')";
    $res_pr = $conn->query($sql_pr);
    if ($res_pr) {
        while ($p = $res_pr->fetch_assoc()) {
            $key = !empty($p['variante_id']) ? "var_{$p['variante_id']}" : "prod_{$p['producto_id']}";
            $promos_activas[$key] = $p;
        }
    }

    // Calcular promo para producto base
    $prod_key = "prod_{$producto['id']}";
    $tiene_promo_base = isset($promos_activas[$prod_key]);
    $precio_base_regular = floatval($producto['precio_venta']);
    $precio_base_final = $precio_base_regular;

    if ($tiene_promo_base) {
        $promo = $promos_activas[$prod_key];
        $val = floatval($promo['valor_descuento']);
        if ($promo['tipo_promocion'] === 'PORCENTAJE') {
            $precio_base_final = max(0, $precio_base_regular - ($precio_base_regular * ($val / 100)));
            $descuento_base_badge = '-' . intval($val) . '%';
        } else {
            $precio_base_final = max(0, $precio_base_regular - $val);
            $descuento_base_badge = '-$' . number_format($val, 2);
        }
    }

    // Calcular promo para cada variante
    foreach ($variantes as &$v) {
        $var_key = "var_{$v['id']}";
        $tiene_promo_v = isset($promos_activas[$var_key]);
        $p_reg_v = floatval($v['precio_venta']);
        $p_fin_v = $p_reg_v;
        $badge_v = '';

        if ($tiene_promo_v) {
            $prm = $promos_activas[$var_key];
            $val = floatval($prm['valor_descuento']);
            if ($prm['tipo_promocion'] === 'PORCENTAJE') {
                $p_fin_v = max(0, $p_reg_v - ($p_reg_v * ($val / 100)));
                $badge_v = '-' . intval($val) . '%';
            } else {
                $p_fin_v = max(0, $p_reg_v - $val);
                $badge_v = '-$' . number_format($val, 2);
            }
        }

        $v['tiene_promo'] = $tiene_promo_v;
        $v['precio_regular'] = $p_reg_v;
        $v['precio_final'] = $p_fin_v;
        $v['descuento_badge'] = $badge_v;
    }
    unset($v);

    // 4. Productos recomendados de alta velocidad (solo con stock disponible)
    $cat_id = intval($producto['categoria_id'] ?? 0);
    $filtroStockRel = "AND p.precio_venta > 0 AND (COALESCE(p.stock_actual, 0) > 0 OR EXISTS (SELECT 1 FROM variantes_producto vp WHERE vp.producto_id = p.id AND vp.activo = 1 AND COALESCE(vp.stock_actual, 0) > 0))";
    $sql_rel = ($cat_id > 0)
        ? "SELECT p.id, p.nombre, p.precio_venta, p.imagen_url, c.nombre AS categoria_nombre 
           FROM productos p 
           LEFT JOIN categorias c ON p.categoria_id = c.id 
           WHERE p.activo = 1 $filtroStockRel AND p.categoria_id = $cat_id AND p.id != {$producto['id']} 
           ORDER BY p.id DESC LIMIT 4"
        : "SELECT p.id, p.nombre, p.precio_venta, p.imagen_url, c.nombre AS categoria_nombre 
           FROM productos p 
           LEFT JOIN categorias c ON p.categoria_id = c.id 
           WHERE p.activo = 1 $filtroStockRel AND p.id != {$producto['id']} 
           ORDER BY p.id DESC LIMIT 4";
    $res_rel = $conn->query($sql_rel);
    if ($res_rel) {
        while ($r = $res_rel->fetch_assoc()) {
            $r['imagen_url'] = resolverUrlImagen($r['imagen_url']);
            $r['precio_final'] = floatval($r['precio_venta']);
            $r['precio_regular'] = floatval($r['precio_venta']);
            $r['tiene_promo'] = false;
            $r['descuento_badge'] = '';
            $relacionados[] = $r;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es" class="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <title><?= $producto ? htmlspecialchars($producto['nombre']) . ' — ' . htmlspecialchars($nombre_tienda_web) : 'Perfume no encontrado — ' . htmlspecialchars($nombre_tienda_web); ?></title>

  <!-- Favicon del sistema -->
  <link rel="icon" type="image/png" sizes="192x192" href="<?= BASE_PATH ?>/assets/img/pwa-icon-192.png" />
  <link rel="shortcut icon" type="image/png" href="<?= BASE_PATH ?>/assets/img/pwa-icon-192.png" />
  <link rel="apple-touch-icon" sizes="180x180" href="<?= BASE_PATH ?>/assets/img/apple-touch-icon.png" />

  <!-- Preconnects para optimizar velocidad de carga -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin />
  <link rel="dns-prefetch" href="https://cdn.tailwindcss.com" />
  <link rel="dns-prefetch" href="https://cdn.jsdelivr.net" />

  <!-- Google Fonts Integrales (17 fuentes de lujo) -->
  <link href="https://fonts.googleapis.com/css2?family=Alex+Brush&family=Bodoni+Moda:ital,opsz,wght@0,6..96,400..700;1,6..96,400..700&family=Cinzel+Decorative:wght@700&family=Cinzel:wght@600;700;800&family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Great+Vibes&family=Inter:wght@400;500;600;700&family=Italiana&family=Marcellus&family=Montserrat:wght@500;600;700&family=Outfit:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&family=Prata&family=Raleway:wght@400;500;600;700&family=Urbanist:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />

  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>

  <!-- Tailwind CSS CDN configurado dinámicamente -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: "class",
      theme: {
        extend: {
          fontFamily: {
            sans: ["Plus Jakarta Sans", "system-ui", "sans-serif"],
            serif: [<?= json_encode($fuente_titulos_web) ?>, "Cinzel", "serif"]
          },
          colors: {
            obsidian: <?= json_encode($color_fondo_web) ?>,
            velvet: <?= json_encode($color_cards_web) ?>,
            velvetLight: <?= json_encode($color_cards_web) ?>,
            gold: {
              DEFAULT: <?= json_encode($color_primario_web) ?>,
              light: "#f9df8d",
              dark: "#b8860b"
            },
            aliRed: "#ff385c",
            emeraldAction: "#10b981"
          }
        }
      }
    };
  </script>

  <!-- Lucide Icons vía jsDelivr ultra rápido -->
  <script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>

  <style>
    :root {
      --color-web-fondo: <?= htmlspecialchars($color_fondo_web) ?>;
      --color-web-cards: <?= htmlspecialchars($color_cards_web) ?>;
      --color-web-texto: <?= htmlspecialchars($color_texto_web) ?>;
      --color-web-primario: <?= htmlspecialchars($color_primario_web) ?>;
      font-size: <?= $tamano_letra_px ?>px;
    }
    html.dark body {
      background-color: <?= htmlspecialchars($color_fondo_web) ?> !important;
      color: <?= htmlspecialchars($color_texto_web) ?>;
    }
    html:not(.dark) body {
      background-color: #f8fafc !important;
      color: #0f172a !important;
    }
    .material-symbols-outlined {
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
    }
    .hide-scrollbar::-webkit-scrollbar { display: none; }
    .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    /* Efecto Glow Dorado para la variante activa */
    .variant-card.active-variant {
      border-color: #e5b84b !important;
      background: rgba(229, 184, 75, 0.12) !important;
      box-shadow: 0 0 16px rgba(229, 184, 75, 0.25);
    }
  </style>
</head>

<body class="bg-stone-50 dark:bg-obsidian text-stone-900 dark:text-stone-100 min-h-screen flex flex-col font-sans transition-colors duration-200">

  <!-- ====================================================================== -->
  <!-- BARRA SUPERIOR ELEGANTE (STICKY)                                       -->
  <!-- ====================================================================== -->
  <header class="sticky top-0 z-40 bg-white/95 dark:bg-obsidian/95 backdrop-blur-md border-b border-stone-200 dark:border-white/10 px-4 py-3 sm:py-4 transition-colors">
    <div class="max-w-6xl mx-auto flex items-center justify-between gap-4">
      <!-- Botón Volver al Catálogo -->
      <a
        href="catalogo"
        class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-stone-600 dark:text-stone-300 hover:text-gold dark:hover:text-gold transition group py-1 px-2 rounded-xl hover:bg-stone-100 dark:hover:bg-velvet"
      >
        <i data-lucide="arrow-left" class="w-4 h-4 group-hover:-translate-x-1 transition-transform"></i>
        <span>Volver al Catálogo</span>
      </a>

      <!-- Logotipo de la Tienda -->
      <a href="catalogo" class="text-center group flex flex-col items-center">
        <h1 class="font-serif text-lg sm:text-xl font-bold tracking-[0.15em] text-stone-900 dark:text-stone-100 uppercase group-hover:text-gold transition leading-tight">
          <?= htmlspecialchars($nombre_tienda_web) ?>
        </h1>
        <span class="block text-[8px] sm:text-[9px] uppercase tracking-[0.3em] text-gold font-bold">
          <?= htmlspecialchars($slogan_web) ?>
        </span>
      </a>

      <!-- Botones de Acción: Tema y Carrito -->
      <div class="flex items-center gap-2">
        <button
          type="button"
          onclick="toggleModoOscuroDetalle()"
          id="btnThemeToggleDetalle"
          title="Cambiar a modo claro / oscuro"
          aria-label="Cambiar tema de color"
          class="p-2.5 rounded-full bg-stone-100 dark:bg-velvet border border-stone-200 dark:border-white/10 text-stone-700 dark:text-stone-300 hover:text-gold flex items-center justify-center transition cursor-pointer"
        >
          <i data-lucide="sun" id="themeIconDetalle" class="w-5 h-5 text-gold"></i>
        </button>

        <!-- Botón Carrito con Contador -->
        <button
          onclick="abrirCarritoDrawer()"
          type="button"
          class="relative p-2.5 rounded-full bg-stone-100 dark:bg-velvet border border-stone-200 dark:border-white/10 text-stone-700 dark:text-stone-200 hover:text-gold dark:hover:text-gold transition cursor-pointer"
          aria-label="Ver bolsa de compras"
        >
          <i data-lucide="shopping-bag" class="w-5 h-5"></i>
          <span
            id="cartBadgeHeader"
            class="absolute -top-1 -right-1 min-w-[20px] h-5 px-1 rounded-full bg-aliRed text-white text-[11px] font-black flex items-center justify-center shadow-md ring-2 ring-white dark:ring-obsidian"
          >
            0
          </span>
        </button>
      </div>
    </div>
  </header>

  <?php if (!$producto): ?>
    <!-- ====================================================================== -->
    <!-- ESTADO VACÍO / PRODUCTO NO ENCONTRADO                                  -->
    <!-- ====================================================================== -->
    <main class="flex-1 flex items-center justify-center p-6 text-center">
      <div class="max-w-md bg-white dark:bg-velvet border border-stone-200 dark:border-gold/20 rounded-3xl p-8 shadow-2xl">
        <div class="w-16 h-16 rounded-full bg-gold/15 text-gold flex items-center justify-center mx-auto mb-4">
          <i data-lucide="sparkles" class="w-8 h-8"></i>
        </div>
        <h2 class="text-xl font-serif font-bold text-stone-900 dark:text-stone-100 mb-2">Perfume no encontrado</h2>
        <p class="text-sm text-stone-500 dark:text-stone-400 mb-6">
          Lo sentimos, el producto solicitado no existe o no se encuentra disponible actualmente en el inventario.
        </p>
        <a
          href="catalogo"
          class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-gradient-to-r from-gold to-amber-500 text-obsidian font-extrabold text-xs uppercase tracking-wider shadow-lg shadow-gold/25 hover:brightness-105 active:scale-95 transition"
        >
          <i data-lucide="grid" class="w-4 h-4"></i>
          <span>Explorar Catálogo Completo</span>
        </a>
      </div>
    </main>
  <?php else: 
    $es_agotado_base = (intval($producto['stock_actual']) <= 0);
  ?>
    <!-- ====================================================================== -->
    <!-- DETALLE COMPLETO DEL PRODUCTO (PÁGINA DEDICADA Y ESPACIOSA)             -->
    <!-- ====================================================================== -->
    <main class="flex-1 max-w-6xl mx-auto w-full px-4 sm:px-6 py-6 sm:py-10 space-y-12">

      <!-- Breadcrumbs de Navegación -->
      <nav class="flex items-center gap-2 text-xs text-stone-400">
        <a href="catalogo" class="hover:text-gold transition">Catálogo</a>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
        <span class="text-gold font-semibold truncate"><?= htmlspecialchars($producto['categoria_nombre'] ?? 'Fragancias'); ?></span>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
        <span class="text-stone-300 font-medium truncate max-w-[200px]"><?= htmlspecialchars($producto['nombre']); ?></span>
      </nav>

      <!-- Fila Principal: Galería + Información & Variantes -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">

        <!-- COLUMNA IZQUIERDA: FOTOGRAFÍA EN ALTA DEFINICIÓN (5 / 12) -->
        <div class="lg:col-span-5 lg:sticky lg:top-24">
          <div class="relative bg-white dark:bg-velvet border border-stone-200 dark:border-gold/25 rounded-3xl p-6 sm:p-8 shadow-2xl flex flex-col items-center justify-center overflow-hidden group">
            
            <!-- Badges Flotantes -->
            <div class="absolute top-4 left-4 z-10 flex flex-col gap-2 items-start">
              <span id="badgePromoMain" class="<?= $tiene_promo_base ? '' : 'hidden'; ?> bg-aliRed text-white font-black text-xs px-3 py-1 rounded-full shadow-lg">
                <?= $descuento_base_badge; ?>
              </span>
              <?php if (!empty($producto['destacado_nuevo'])): ?>
                <span class="bg-emerald-500 text-obsidian font-extrabold text-[10px] px-2.5 py-0.5 rounded-full uppercase tracking-wider shadow-md">
                  ✨ Nueva Llegada
                </span>
              <?php endif; ?>
            </div>

            <!-- Imagen Principal Interactiva (clic para ampliar) -->
            <div
              onclick="abrirLightboxImagenWeb(document.getElementById('mainProductImage')?.src, <?= htmlspecialchars(json_encode($producto['nombre'], JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>)"
              title="Toca para ver la imagen más grande"
              class="w-full aspect-square max-w-[420px] flex items-center justify-center relative cursor-zoom-in"
            >
              <img
                id="mainProductImage"
                src="<?= $producto['imagen_url']; ?>"
                alt="<?= htmlspecialchars($producto['nombre']); ?>"
                fetchpriority="high"
                decoding="async"
                class="w-full h-full object-contain drop-shadow-2xl transition-all duration-300 group-hover:scale-105 select-none"
                onerror="this.onerror=null; this.src='<?= $producto['imagen_url']; ?>'; this.style.opacity='1';"
              />
              <span class="absolute bottom-2 right-2 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-black/60 text-white text-[10px] font-semibold uppercase tracking-wider backdrop-blur-xs opacity-85 group-hover:opacity-100 transition pointer-events-none">
                <svg class="w-3 h-3 stroke-current stroke-[2]" viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="11" y1="8" x2="11" y2="14"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg>
                <span>Ampliar</span>
              </span>
            </div>

            <!-- Garantía de Autenticidad debajo de la imagen -->
            <div class="w-full mt-6 pt-4 border-t border-stone-100 dark:border-white/10 flex items-center justify-around text-center text-[11px] text-stone-500 dark:text-stone-400">
              <div class="flex items-center gap-1.5">
                <i data-lucide="shield-check" class="w-4 h-4 text-gold"></i>
                <span>100% Original</span>
              </div>
              <div class="w-px h-3 bg-stone-300 dark:bg-white/10"></div>
              <div class="flex items-center gap-1.5">
                <i data-lucide="package-check" class="w-4 h-4 text-emerald-400"></i>
                <span>Sellado de Fábrica</span>
              </div>
              <div class="w-px h-3 bg-stone-300 dark:bg-white/10"></div>
              <div class="flex items-center gap-1.5">
                <i data-lucide="truck" class="w-4 h-4 text-gold"></i>
                <span>Envío Inmediato</span>
              </div>
            </div>
          </div>
        </div>

        <!-- COLUMNA DERECHA: DATOS, VARIANTES (SIN NOMBRE), PRECIO Y ACCIONES (7 / 12) -->
        <div class="lg:col-span-7 space-y-6">

          <!-- Categoría y Título -->
          <div>
            <div class="flex items-center justify-between gap-3 mb-1">
              <span class="text-[11px] uppercase tracking-[0.25em] font-extrabold text-gold">
                <?= htmlspecialchars($producto['categoria_nombre'] ?? 'Perfumería Fina'); ?>
              </span>
              <span id="stockStatusBadge" class="text-xs font-semibold px-2.5 py-1 rounded-full <?= $es_agotado_base ? 'bg-rose-500/15 text-rose-400' : 'bg-emerald-500/15 text-emerald-400'; ?>">
                <?= $es_agotado_base ? 'Agotado temporalmente' : 'En stock para entrega inmediata'; ?>
              </span>
            </div>

            <h1 class="font-serif text-2xl sm:text-3xl lg:text-4xl font-bold text-stone-900 dark:text-stone-100 tracking-tight leading-snug">
              <?= htmlspecialchars($producto['nombre']); ?>
            </h1>

            <div class="flex items-center gap-4 mt-2 text-xs text-stone-400">
              <span>SKU: <strong id="skuDisplay" class="text-stone-300 font-mono"><?= htmlspecialchars($producto['sku'] ?: 'S/N'); ?></strong></span>
              <span>•</span>
              <span class="flex items-center gap-1 text-gold">
                <i data-lucide="star" class="w-3.5 h-3.5 fill-current"></i>
                <i data-lucide="star" class="w-3.5 h-3.5 fill-current"></i>
                <i data-lucide="star" class="w-3.5 h-3.5 fill-current"></i>
                <i data-lucide="star" class="w-3.5 h-3.5 fill-current"></i>
                <i data-lucide="star" class="w-3.5 h-3.5 fill-current"></i>
                <span class="text-stone-400 ml-1 font-medium">(Garantizado)</span>
              </span>
            </div>
          </div>

          <!-- Bloque de Precio Activo -->
          <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-velvet border border-stone-200 dark:border-white/10 shadow-sm flex items-center justify-between">
            <div>
              <span class="text-[10px] uppercase tracking-wider text-stone-400 font-bold block mb-1">Precio actual</span>
              <div class="flex items-baseline gap-3 flex-wrap">
                <span id="priceDisplay" class="font-black text-3xl sm:text-4xl text-gold">
                  $<?= number_format($precio_base_final, 2); ?>
                </span>
                <span id="regularPriceDisplay" class="<?= $tiene_promo_base ? '' : 'hidden'; ?> text-base sm:text-lg text-stone-400 line-through">
                  $<?= number_format($precio_base_regular, 2); ?>
                </span>
              </div>
              <span id="cordobasDisplay" class="text-xs text-stone-400 font-medium block mt-1">
                Equivalente aproximado: C$ <?= number_format($precio_base_final * $tasa_cambio, 2); ?> NIO
              </span>
            </div>

            <!-- Entrega rápida -->
            <div class="hidden sm:flex flex-col items-end text-right">
              <span class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-400">
                <i data-lucide="truck" class="w-4 h-4"></i>
                <span>Gratis a puntos céntricos en Managua</span>
              </span>
              <span class="text-[10px] text-stone-400 mt-0.5">Envíos seguros a todos los departamentos</span>
            </div>
          </div>

          <!-- ================================================================ -->
          <?php if (!empty($promos_regalia_este_prod)): ?>
            <div class="space-y-2 pt-1">
              <?php foreach ($promos_regalia_este_prod as $prDet): ?>
                <div class="p-3.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 flex items-start gap-3">
                  <span class="text-lg leading-none shrink-0 mt-0.5">🎁</span>
                  <div class="min-w-0 text-xs">
                    <span class="font-extrabold uppercase tracking-wider text-emerald-400 block text-[10px]">
                      Promo con Regalía: <?= htmlspecialchars($prDet['nombre']) ?>
                    </span>
                    <p class="text-stone-200 mt-0.5 leading-snug">
                      <?= htmlspecialchars($prDet['condicion_texto']) ?> → Llévate
                      <b class="text-emerald-300"><?= intval($prDet['regalo_cantidad']) ?>x <?= htmlspecialchars($prDet['regalo_nombre']) ?> GRATIS</b>.
                    </p>
                    <span class="text-[10px] text-stone-400 block mt-0.5"><?= htmlspecialchars($prDet['fecha_fin_txt']) ?></span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <!-- SELECTOR DE VARIANTES: SOLO TAMAÑO, COLOR Y PRECIO (SIN NOMBRE)  -->
          <!-- ================================================================ -->
          <?php if (!empty($variantes)): ?>
            <div class="space-y-3 pt-2">
              <div class="flex items-center justify-between">
                <label class="text-xs font-bold uppercase tracking-wider text-stone-300 flex items-center gap-2">
                  <i data-lucide="layers" class="w-4 h-4 text-gold"></i>
                  <span>Selecciona Presentación / Tamaño &amp; Color:</span>
                </label>
                <span class="text-[11px] text-gold font-medium">
                  <?= count($variantes) + 1; ?> opciones disponibles
                </span>
              </div>

              <!-- Grid de Opciones de Variantes -->
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" id="variantsContainer">
                
                <!-- Opción 1: Producto Base / Frasco Principal -->
                <div
                  onclick="seleccionarVariante(null)"
                  id="variantCardBase"
                  class="variant-card active-variant p-3.5 rounded-2xl bg-white dark:bg-velvet border-2 border-stone-200 dark:border-white/10 hover:border-gold transition-all duration-200 cursor-pointer flex items-center justify-between gap-3"
                  data-id="null"
                  data-sku="<?= htmlspecialchars($producto['sku'] ?: 'S/N'); ?>"
                  data-precio="<?= $precio_base_final; ?>"
                  data-precio-reg="<?= $precio_base_regular; ?>"
                  data-tiene-promo="<?= $tiene_promo_base ? '1' : '0'; ?>"
                  data-badge="<?= $descuento_base_badge; ?>"
                  data-img="<?= $producto['imagen_url']; ?>"
                  data-stock="<?= intval($producto['stock_actual']); ?>"
                  data-presentacion="Frasco Estándar Principal"
                >
                  <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gold/10 border border-gold/30 flex items-center justify-center shrink-0 overflow-hidden">
                      <img src="<?= htmlspecialchars($producto['imagen_url']); ?>" alt="Base" loading="lazy" decoding="async" class="w-full h-full object-cover">
                    </div>
                    <div>
                      <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="font-bold text-xs text-stone-900 dark:text-stone-100">Tamaño Estándar</span>
                        <?php if (intval($producto['stock_actual']) <= 0): ?>
                          <span class="text-[9px] font-bold text-rose-400 bg-rose-500/15 px-1.5 py-0.5 rounded">Agotado</span>
                        <?php endif; ?>
                      </div>
                      <span class="text-[10px] text-stone-400 block mt-0.5">Presentación Original</span>
                    </div>
                  </div>

                  <div class="text-right shrink-0">
                    <span class="font-extrabold text-sm text-gold block">$<?= number_format($precio_base_final, 2); ?></span>
                    <?php if ($tiene_promo_base): ?>
                      <span class="text-[10px] text-stone-400 line-through">$<?= number_format($precio_base_regular, 2); ?></span>
                    <?php endif; ?>
                  </div>
                </div>

                <!-- Opciones de Variantes: SOLO TAMAÑO, COLOR Y PRECIO -->
                <?php foreach ($variantes as $v): 
                  $medida_txt = trim($v['medida'] ?? '');
                  $color_txt = trim($v['color'] ?? '');
                  $p_fin = $v['precio_final'];
                  $p_reg = $v['precio_regular'];
                  $v_promo = $v['tiene_promo'];
                  $badge_txt = $v['descuento_badge'];
                  $v_img = !empty($v['imagen_url']) ? $v['imagen_url'] : $producto['imagen_url'];
                  $v_stock = intval($v['stock'] ?? 0);

                  // Etiqueta limpia: SOLO Tamaño y Color
                  $label_parts = [];
                  if (!empty($medida_txt)) $label_parts[] = $medida_txt;
                  if (!empty($color_txt)) $label_parts[] = $color_txt;
                  $etiqueta_variante = !empty($label_parts) ? implode(' • ', $label_parts) : ('Opción #' . $v['id']);
                ?>
                  <div
                    onclick="seleccionarVariante(<?= $v['id']; ?>)"
                    id="variantCard_<?= $v['id']; ?>"
                    class="variant-card p-3.5 rounded-2xl bg-white dark:bg-velvet border-2 border-stone-200 dark:border-white/10 hover:border-gold transition-all duration-200 cursor-pointer flex items-center justify-between gap-3"
                    data-id="<?= $v['id']; ?>"
                    data-sku="<?= htmlspecialchars($v['sku_variante'] ?: ($producto['sku'] . '-V' . $v['id'])); ?>"
                    data-precio="<?= $p_fin; ?>"
                    data-precio-reg="<?= $p_reg; ?>"
                    data-tiene-promo="<?= $v_promo ? '1' : '0'; ?>"
                    data-badge="<?= $badge_txt; ?>"
                    data-img="<?= $v_img; ?>"
                    data-stock="<?= $v_stock; ?>"
                    data-medida="<?= htmlspecialchars($medida_txt); ?>"
                    data-color="<?= htmlspecialchars($color_txt); ?>"
                    data-presentacion="<?= htmlspecialchars($etiqueta_variante); ?>"
                  >
                    <div class="flex items-center gap-3">
                      <div class="w-10 h-10 rounded-xl bg-stone-100 dark:bg-velvetLight border border-stone-200 dark:border-white/10 flex items-center justify-center shrink-0 overflow-hidden shadow-2xs">
                        <img 
                          src="<?= htmlspecialchars($v_img); ?>" 
                          alt="<?= htmlspecialchars($etiqueta_variante); ?>" 
                          loading="lazy"
                          decoding="async"
                          class="w-full h-full object-cover"
                          onerror="this.onerror=null; this.src='<?= htmlspecialchars($producto['imagen_url']); ?>';"
                        >
                      </div>
                      <div>
                        <div class="flex items-center gap-1.5 flex-wrap">
                          <?php if (!empty($medida_txt)): ?>
                            <span class="font-bold text-xs text-stone-900 dark:text-stone-100 bg-stone-100 dark:bg-white/10 px-2 py-0.5 rounded-md">
                              <?= htmlspecialchars($medida_txt); ?>
                            </span>
                          <?php endif; ?>
                          <?php if (!empty($color_txt)): ?>
                            <span class="text-[11px] text-stone-300 bg-stone-100 dark:bg-white/5 px-2 py-0.5 rounded-md border border-stone-200 dark:border-white/5">
                              <?= htmlspecialchars($color_txt); ?>
                            </span>
                          <?php endif; ?>
                          <?php if ($v_stock <= 0): ?>
                            <span class="text-[9px] font-bold text-rose-400 bg-rose-500/15 px-1.5 py-0.5 rounded">Agotado</span>
                          <?php endif; ?>
                        </div>
                        <span class="text-[10px] text-stone-400 block mt-0.5">
                          SKU: <?= htmlspecialchars($v['sku_variante'] ?: 'S/N'); ?>
                        </span>
                      </div>
                    </div>

                    <div class="text-right shrink-0">
                      <span class="font-extrabold text-sm text-gold block">$<?= number_format($p_fin, 2); ?></span>
                      <?php if ($v_promo): ?>
                        <div class="flex items-center gap-1 justify-end">
                          <span class="text-[10px] text-stone-400 line-through">$<?= number_format($p_reg, 2); ?></span>
                          <span class="text-[9px] font-bold text-aliRed"><?= $badge_txt; ?></span>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>

              </div>
            </div>
          <?php endif; ?>

          <!-- Selector de Cantidad y Botones de Acción -->
          <div class="pt-2 space-y-4">
            
            <!-- Cantidad -->
            <div class="flex items-center justify-between p-3.5 rounded-2xl bg-white dark:bg-velvet border border-stone-200 dark:border-white/10">
              <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Cantidad de frascos:</span>
              <div class="flex items-center gap-3">
                <button
                  type="button"
                  onclick="modificarCantidadDetalle(-1)"
                  class="w-8 h-8 rounded-lg bg-stone-100 dark:bg-velvetLight text-stone-400 hover:text-gold flex items-center justify-center font-bold text-base transition cursor-pointer active:scale-95"
                >-</button>
                <span id="cantidadDetalle" class="w-8 text-center font-bold text-sm text-stone-900 dark:text-stone-100">1</span>
                <button
                  type="button"
                  onclick="modificarCantidadDetalle(1)"
                  class="w-8 h-8 rounded-lg bg-stone-100 dark:bg-velvetLight text-stone-400 hover:text-gold flex items-center justify-center font-bold text-base transition cursor-pointer active:scale-95"
                >+</button>
              </div>
            </div>

            <!-- Botones Primarios de Compra -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
              
              <!-- Botón 1: Comprar por WhatsApp Directo -->
              <button
                type="button"
                id="btnComprarWhatsapp"
                onclick="comprarProductoPorWhatsAppDirecto()"
                class="w-full py-4 px-6 rounded-2xl bg-[#25D366] hover:bg-[#20bd5a] text-obsidian font-extrabold text-sm flex items-center justify-center gap-3 shadow-lg shadow-[#25D366]/25 hover:brightness-105 transition cursor-pointer active:scale-98"
              >
                <svg class="w-5 h-5 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.359 5.016L2 22l5.141-1.344c1.484.813 3.156 1.25 4.89 1.25 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.828 14.125c-.25.703-1.453 1.344-2.016 1.422-.531.078-1.203.109-1.953-.125-.453-.141-1.047-.344-1.797-.672-3.156-1.359-5.219-4.547-5.375-4.766-.156-.203-1.281-1.703-1.281-3.25s.813-2.313 1.094-2.625c.297-.313.641-.391.859-.391.219 0 .422.016.609.016.203.016.469-.078.734.563.281.672.953 2.313 1.031 2.484.094.172.156.375.031.578-.109.219-.172.344-.344.547-.172.188-.359.422-.516.563-.172.172-.359.359-.156.703.203.344.891 1.469 1.906 2.375 1.313 1.172 2.422 1.531 2.766 1.703.344.172.547.141.75-.094.203-.234.859-1 1.094-1.344.219-.344.453-.281.766-.172.313.109 1.984.938 2.328 1.109.344.172.563.25.641.391.094.156.094.875-.172 1.594z"/>
                </svg>
                <span id="txtComprarWhatsapp">COMPRAR POR WHATSAPP</span>
              </button>

              <!-- Botón 2: Añadir a la Bolsa -->
              <button
                type="button"
                id="btnAgregarBolsa"
                onclick="agregarAlCarritoDesdeDetalle()"
                class="w-full py-4 px-6 rounded-2xl bg-gradient-to-r from-gold to-amber-500 hover:from-gold-light hover:to-amber-400 text-obsidian font-extrabold text-sm flex items-center justify-center gap-2.5 shadow-lg shadow-gold/25 transition cursor-pointer active:scale-98"
              >
                <i data-lucide="shopping-bag" class="w-5 h-5"></i>
                <span id="txtAgregarBolsa">AÑADIR A LA BOLSA</span>
              </button>
            </div>

            <!-- Aviso de Delivery Gratuito -->
            <p class="text-center text-xs text-stone-400 flex items-center justify-center gap-1.5 pt-1">
              <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-400"></i>
              <span>Envío <strong>Gratis a puntos céntricos en Managua</strong></span>
            </p>
          </div>

          <!-- Descripción y Detalles del Perfume -->
          <div class="p-6 rounded-3xl bg-white dark:bg-velvet border border-stone-200 dark:border-white/10 space-y-4">
            <h3 class="font-serif text-base font-bold text-stone-900 dark:text-stone-100 flex items-center gap-2">
              <i data-lucide="feather" class="w-4 h-4 text-gold"></i>
              <span>Perfil Olfativo &amp; Descripción</span>
            </h3>
            
            <p class="text-sm text-stone-600 dark:text-stone-300 leading-relaxed font-light">
              <?= !empty($producto['descripcion']) ? nl2br(htmlspecialchars($producto['descripcion'])) : 'Fragancia selecta de alta fijación, elaborada con esencias de primera línea para garantizar estela, proyección y sofisticación incomparables durante todo el día.'; ?>
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t border-stone-100 dark:border-white/10 text-xs">
              <div class="p-3 rounded-xl bg-stone-50 dark:bg-velvetLight border border-stone-200 dark:border-white/5">
                <span class="text-gold font-bold block mb-1">Duración</span>
                <span class="text-stone-300">8 a 14 Horas en piel</span>
              </div>
              <div class="p-3 rounded-xl bg-stone-50 dark:bg-velvetLight border border-stone-200 dark:border-white/5">
                <span class="text-gold font-bold block mb-1">Concentración</span>
                <span class="text-stone-300">Eau de Parfum / Elixir</span>
              </div>
              <div class="p-3 rounded-xl bg-stone-50 dark:bg-velvetLight border border-stone-200 dark:border-white/5">
                <span class="text-gold font-bold block mb-1">Garantía</span>
                <span class="text-stone-300">Batch Code Verificable</span>
              </div>
            </div>
          </div>

        </div>

      </div>

      <!-- ====================================================================== -->
      <!-- PRODUCTOS RECOMENDADOS / RELACIONADOS                                  -->
      <!-- ====================================================================== -->
      <?php if (!empty($relacionados)): ?>
        <section class="pt-8 border-t border-stone-200 dark:border-white/10 space-y-6">
          <div class="flex items-end justify-between">
            <div>
              <span class="text-[10px] uppercase tracking-[0.25em] text-gold font-bold block mb-1">También te podría interesar</span>
              <h2 class="font-serif text-xl sm:text-2xl font-bold text-stone-900 dark:text-stone-100">Fragancias Complementarias</h2>
            </div>
            <a href="catalogo" class="text-xs font-bold text-gold hover:underline flex items-center gap-1">
              <span>Ver todas</span>
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <?php foreach ($relacionados as $rel): ?>
              <a
                href="producto?id=<?= $rel['id']; ?>"
                class="group bg-white dark:bg-velvet border border-stone-200 dark:border-white/10 hover:border-gold rounded-2xl p-3 flex flex-col justify-between transition-all duration-300 hover:shadow-xl"
              >
                <div class="w-full aspect-square bg-stone-100 dark:bg-velvetLight rounded-xl overflow-hidden flex items-center justify-center p-2 mb-2">
                  <img
                    src="<?= $rel['imagen_url']; ?>"
                    alt="<?= htmlspecialchars($rel['nombre']); ?>"
                    loading="lazy"
                    decoding="async"
                    class="w-full h-full object-contain group-hover:scale-105 transition-transform"
                    onerror="this.style.opacity='0.25';"
                  />
                </div>
                <div>
                  <span class="text-[9px] uppercase font-bold text-gold block truncate"><?= htmlspecialchars($rel['categoria_nombre'] ?? 'Perfume'); ?></span>
                  <h4 class="font-bold text-xs text-stone-900 dark:text-stone-100 line-clamp-1 group-hover:text-gold transition"><?= htmlspecialchars($rel['nombre']); ?></h4>
                  <div class="mt-1 flex items-baseline gap-1.5">
                    <span class="font-black text-xs text-gold">$<?= number_format($rel['precio_final'], 2); ?></span>
                    <?php if ($rel['tiene_promo']): ?>
                      <span class="text-[9px] text-stone-400 line-through">$<?= number_format($rel['precio_regular'], 2); ?></span>
                    <?php endif; ?>
                  </div>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>

    </main>
  <?php endif; ?>

  <!-- ====================================================================== -->
  <!-- OVERLAY DE FONDO (DRAWER)                                              -->
  <!-- ====================================================================== -->
  <div id="overlay" hidden onclick="cerrarTodo()" class="fixed inset-0 bg-black/75 backdrop-blur-xs z-50"></div>

  <!-- ====================================================================== -->
  <!-- DRAWER DEL CARRITO / BOLSA DE COMPRAS                                  -->
  <!-- ====================================================================== -->
  <aside
    id="cartDrawer"
    aria-label="Tu carrito de perfumes"
    class="fixed top-0 right-0 w-full max-w-md h-screen bg-white dark:bg-velvet border-l border-stone-200 dark:border-gold/20 z-[60] flex flex-col translate-x-full transition-transform duration-300"
  >
    <div class="p-4 sm:p-5 border-b border-stone-200 dark:border-white/10 flex items-center justify-between">
      <div class="flex items-center gap-2.5 text-gold">
        <i data-lucide="shopping-bag" class="w-5 h-5"></i>
        <h2 class="font-bold text-base text-stone-900 dark:text-white">Tu Carrito de Compras</h2>
      </div>
      <button onclick="cerrarCarritoDrawer()" type="button" aria-label="Cerrar" class="w-9 h-9 rounded-full bg-stone-100 dark:bg-obsidian border border-stone-200 dark:border-white/10 flex items-center justify-center text-stone-500 hover:text-gold transition cursor-pointer">
        <i data-lucide="x" class="w-5 h-5"></i>
      </button>
    </div>

    <div id="cartItemsContainer" class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-3 hide-scrollbar">
      <!-- Se inyecta por JavaScript -->
    </div>

    <div class="p-4 sm:p-5 border-t border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-obsidian/80 space-y-3">
      <div class="space-y-1.5 text-sm">
        <div class="flex justify-between text-stone-500 dark:text-stone-400">
          <span>Subtotal</span>
          <span id="cartSubtotal" class="font-bold text-stone-800 dark:text-stone-200">$0.00</span>
        </div>
        <div class="flex justify-between items-center text-xs text-stone-500 dark:text-stone-400">
          <span>Envío Delivery</span>
          <span id="cartShipping" class="text-emerald-500 dark:text-emerald-400 font-semibold text-right">Gratis a puntos céntricos en Managua</span>
        </div>
        <div class="flex justify-between items-baseline text-base font-extrabold text-gold pt-2 border-t border-stone-200 dark:border-white/10">
          <span>Total a pagar</span>
          <div class="text-right">
            <span id="cartTotal" class="text-lg">$0.00</span>
            <span id="cartTotalCordobas" class="block text-[10px] text-stone-400 font-normal">C$ 0.00</span>
          </div>
        </div>
      </div>

      <button
        type="button"
        id="checkoutBtn"
        onclick="enviarPedidoWhatsAppDirecto()"
        class="w-full py-3.5 rounded-xl bg-[#25D366] hover:bg-[#20bd5a] text-obsidian font-extrabold text-sm flex items-center justify-center gap-2.5 shadow-lg shadow-[#25D366]/30 hover:brightness-105 transition cursor-pointer active:scale-98"
      >
        <svg class="w-5 h-5 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.359 5.016L2 22l5.141-1.344c1.484.813 3.156 1.25 4.89 1.25 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.828 14.125c-.25.703-1.453 1.344-2.016 1.422-.531.078-1.203.109-1.953-.125-.453-.141-1.047-.344-1.797-.672-3.156-1.359-5.219-4.547-5.375-4.766-.156-.203-1.281-1.703-1.281-3.25s.813-2.313 1.094-2.625c.297-.313.641-.391.859-.391.219 0 .422.016.609.016.203.016.469-.078.734.563.281.672.953 2.313 1.031 2.484.094.172.156.375.031.578-.109.219-.172.344-.344.547-.172.188-.359.422-.516.563-.172.172-.359.359-.156.703.203.344.891 1.469 1.906 2.375 1.313 1.172 2.422 1.531 2.766 1.703.344.172.547.141.75-.094.203-.234.859-1 1.094-1.344.219-.344.453-.281.766-.172.313.109 1.984.938 2.328 1.109.344.172.563.25.641.391.094.156.094.875-.172 1.594z"/>
        </svg>
        <span>ENVIAR PEDIDO A WHATSAPP</span>
      </button>

      <button
        type="button"
        onclick="vaciarCarritoCompleto()"
        class="w-full py-1.5 text-xs font-semibold text-stone-400 hover:text-aliRed transition cursor-pointer"
      >
        Vaciar carrito
      </button>
    </div>
  </aside>

  <!-- Pie de página elegante -->
  <footer class="mt-12 py-6 border-t border-stone-200 dark:border-white/10 text-center text-xs text-stone-500 dark:text-stone-400">
    <p>© <?= date('Y'); ?> Garagon Haute Parfumerie • Todos los derechos reservados.</p>
    <p class="text-[10px] text-stone-400 mt-1">Fragancias exclusivas en Managua, Nicaragua.</p>
  </footer>

  <!-- ====================================================================== -->
  <!-- JAVASCRIPT: LÓGICA DE VARIANTES, CARRITO COMPARTIDO Y WHATSAPP          -->
  <!-- ====================================================================== -->
  <script>
    // Parámetros globales
    const WHATSAPP_TIENDA = "<?= $whatsapp_tienda; ?>";
    const TASA_CAMBIO = <?= $tasa_cambio; ?>;

    // Estado del producto actual
    <?php if ($producto): ?>
      const CURRENT_PRODUCT = {
        id: <?= $producto['id']; ?>,
        nombre: <?= json_encode($producto['nombre']); ?>,
        sku: <?= json_encode($producto['sku'] ?: 'S/N'); ?>,
        precio_regular: <?= $precio_base_regular; ?>,
        precio_final: <?= $precio_base_final; ?>,
        tiene_promo: <?= $tiene_promo_base ? 'true' : 'false'; ?>,
        descuento_badge: <?= json_encode($descuento_base_badge); ?>,
        imagen_url: <?= json_encode($producto['imagen_url']); ?>,
        stock: <?= intval($producto['stock_actual']); ?>,
        categoria: <?= json_encode($producto['categoria_nombre'] ?? 'Perfumería Fina'); ?>
      };
    <?php else: ?>
      const CURRENT_PRODUCT = null;
    <?php endif; ?>

    // Variante seleccionada (null = producto base)
    let selectedVariant = null;
    let cantidadSeleccionada = 1;

    // Carrito compartido sincronizado con localStorage
    let carrito = JSON.parse(localStorage.getItem('garagon_aura_cart') || '[]');

    // Tema claro / oscuro sincronizado
    function aplicarTemaDetalle(modo) {
      const html = document.documentElement;
      const icon = document.getElementById('themeIconDetalle');
      if (modo === 'light') {
        html.classList.remove('dark');
        document.body.style.setProperty('background-color', '#f8fafc', 'important');
        document.body.style.setProperty('color', '#0f172a', 'important');
        if (icon) icon.setAttribute('data-lucide', 'moon');
      } else {
        html.classList.add('dark');
        document.body.style.setProperty('background-color', '<?= htmlspecialchars($color_fondo_web) ?>', 'important');
        document.body.style.setProperty('color', '<?= htmlspecialchars($color_texto_web) ?>', 'important');
        if (icon) icon.setAttribute('data-lucide', 'sun');
      }
      localStorage.setItem('garagon_theme', modo);
      if (window.lucide) lucide.createIcons();
    }

    function toggleModoOscuroDetalle() {
      const esOscuro = document.documentElement.classList.contains('dark');
      aplicarTemaDetalle(esOscuro ? 'light' : 'dark');
    }

    document.addEventListener('DOMContentLoaded', () => {
      const temaGuardado = localStorage.getItem('garagon_theme') || 'dark';
      aplicarTemaDetalle(temaGuardado);

      if (window.lucide) lucide.createIcons();
      actualizarContadorBolsa();
      renderizarCarrito();
      if (CURRENT_PRODUCT) {
        actualizarVistaConDatos({
          sku: CURRENT_PRODUCT.sku,
          precio_final: CURRENT_PRODUCT.precio_final,
          precio_reg: CURRENT_PRODUCT.precio_regular,
          tiene_promo: CURRENT_PRODUCT.tiene_promo,
          badge: CURRENT_PRODUCT.descuento_badge,
          img: CURRENT_PRODUCT.imagen_url,
          stock: CURRENT_PRODUCT.stock
        });
      }
    });

    // 1. SELECCIÓN DE VARIANTE (SOLO TAMAÑO, COLOR Y PRECIO)
    function seleccionarVariante(varId) {
      document.querySelectorAll('.variant-card').forEach(el => {
        el.classList.remove('active-variant');
      });

      const card = (varId === null) 
        ? document.getElementById('variantCardBase') 
        : document.getElementById('variantCard_' + varId);

      if (!card) return;
      card.classList.add('active-variant');

      if (varId === null) {
        selectedVariant = null;
        actualizarVistaConDatos({
          sku: CURRENT_PRODUCT.sku,
          precio_final: CURRENT_PRODUCT.precio_final,
          precio_reg: CURRENT_PRODUCT.precio_regular,
          tiene_promo: CURRENT_PRODUCT.tiene_promo,
          badge: CURRENT_PRODUCT.descuento_badge,
          img: CURRENT_PRODUCT.imagen_url,
          stock: CURRENT_PRODUCT.stock
        });
      } else {
        selectedVariant = {
          id: varId,
          sku: card.dataset.sku,
          precio_final: parseFloat(card.dataset.precio),
          precio_regular: parseFloat(card.dataset.precioReg),
          tiene_promo: card.dataset.tienePromo === '1',
          descuento_badge: card.dataset.badge,
          imagen_url: card.dataset.img,
          stock: parseInt(card.dataset.stock) || 0,
          medida: card.dataset.medida || '',
          color: card.dataset.color || '',
          presentacion: card.dataset.presentacion || `Opción #${varId}`
        };

        actualizarVistaConDatos({
          sku: selectedVariant.sku,
          precio_final: selectedVariant.precio_final,
          precio_reg: selectedVariant.precio_regular,
          tiene_promo: selectedVariant.tiene_promo,
          badge: selectedVariant.descuento_badge,
          img: selectedVariant.imagen_url,
          stock: selectedVariant.stock
        });
      }
    }

    function actualizarVistaConDatos(data) {
      document.getElementById('priceDisplay').textContent = '$' + data.precio_final.toFixed(2);
      
      const regEl = document.getElementById('regularPriceDisplay');
      if (data.tiene_promo) {
        regEl.textContent = '$' + data.precio_reg.toFixed(2);
        regEl.classList.remove('hidden');
      } else {
        regEl.classList.add('hidden');
      }

      const cord = data.precio_final * TASA_CAMBIO;
      document.getElementById('cordobasDisplay').textContent = `Equivalente aproximado: C$ ${cord.toFixed(2)} NIO`;
      document.getElementById('skuDisplay').textContent = data.sku;

      const badgeImg = document.getElementById('badgePromoMain');
      if (data.tiene_promo && data.badge) {
        badgeImg.textContent = data.badge;
        badgeImg.classList.remove('hidden');
      } else {
        badgeImg.classList.add('hidden');
      }

      const stockBadge = document.getElementById('stockStatusBadge');
      const btnWA = document.getElementById('btnComprarWhatsapp');
      const txtWA = document.getElementById('txtComprarWhatsapp');
      const btnBolsa = document.getElementById('btnAgregarBolsa');
      const txtBolsa = document.getElementById('txtAgregarBolsa');

      if (data.stock <= 0) {
        stockBadge.className = 'text-xs font-semibold px-2.5 py-1 rounded-full bg-rose-500/15 text-rose-400';
        stockBadge.textContent = 'Agotado temporalmente';

        if (btnWA) {
          btnWA.disabled = true;
          btnWA.className = "w-full py-4 px-6 rounded-2xl bg-stone-700 text-stone-400 font-extrabold text-sm flex items-center justify-center gap-3 cursor-not-allowed opacity-60";
          if (txtWA) txtWA.textContent = "AGOTADO";
        }
        if (btnBolsa) {
          btnBolsa.disabled = true;
          btnBolsa.className = "w-full py-4 px-6 rounded-2xl bg-stone-800 text-stone-400 font-extrabold text-sm flex items-center justify-center gap-2.5 cursor-not-allowed opacity-60";
          if (txtBolsa) txtBolsa.textContent = "AGOTADO";
        }
      } else {
        stockBadge.className = 'text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-400';
        stockBadge.textContent = 'En stock para entrega inmediata';

        if (btnWA) {
          btnWA.disabled = false;
          btnWA.className = "w-full py-4 px-6 rounded-2xl bg-[#25D366] hover:bg-[#20bd5a] text-obsidian font-extrabold text-sm flex items-center justify-center gap-3 shadow-lg shadow-[#25D366]/25 hover:brightness-105 transition cursor-pointer active:scale-98";
          if (txtWA) txtWA.textContent = "COMPRAR POR WHATSAPP";
        }
        if (btnBolsa) {
          btnBolsa.disabled = false;
          btnBolsa.className = "w-full py-4 px-6 rounded-2xl bg-gradient-to-r from-gold to-amber-500 hover:from-gold-light hover:to-amber-400 text-obsidian font-extrabold text-sm flex items-center justify-center gap-2.5 shadow-lg shadow-gold/25 transition cursor-pointer active:scale-98";
          if (txtBolsa) txtBolsa.textContent = "AÑADIR A LA BOLSA";
        }
      }

      if (data.img) {
        const imgEl = document.getElementById('mainProductImage');
        if (imgEl) {
          imgEl.style.opacity = '0.7';
          imgEl.src = data.img;
          setTimeout(() => {
            imgEl.style.opacity = '1';
          }, 80);
        }
      }
    }

    // 2. MODIFICADOR DE CANTIDAD
    function modificarCantidadDetalle(delta) {
      cantidadSeleccionada = Math.max(1, cantidadSeleccionada + delta);
      document.getElementById('cantidadDetalle').textContent = cantidadSeleccionada;
    }

    function generarTicketWhatsApp(items, totalCordobas, esDirecto = false) {
      let msg = `*✨ SOLICITUD DE PEDIDO - GARAGON PARFUMS ✨*\n\n`;
      msg += esDirecto 
        ? `👋 *Hola, deseo adquirir este perfume:*\n\n`
        : `👋 *Hola, deseo adquirir los siguientes productos:*\n\n`;

      msg += `━━━━━━━━━━━━━━━━━━━━━\n`;
      msg += `📦 *DETALLE DE LA COMPRA*\n`;
      msg += `━━━━━━━━━━━━━━━━━━━━━\n\n`;

      items.forEach((item) => {
        msg += `▫️ *${item.cantidad}x ${item.nombre}*\n`;
        if (item.presentacion && item.presentacion !== 'Frasco Oficial' && item.presentacion !== 'Original' && item.presentacion !== 'Tamaño Estándar' && item.presentacion !== 'Estándar Principal') {
          msg += `   • Variante: ${item.presentacion}\n`;
        }
        if (item.sku && item.sku !== 'S/N') {
          msg += `   • SKU: ${item.sku}\n`;
        }
        if (item.promoInfo) {
          msg += `   • ${item.promoInfo}\n`;
        }
        msg += `   • Subtotal: *C$ ${Number(item.subtotalCordobas).toFixed(2)}*\n\n`;
      });

      msg += `━━━━━━━━━━━━━━━━━━━━━\n`;
      msg += `💰 *TOTAL A PAGAR: C$ ${Number(totalCordobas).toFixed(2)} NIO*\n`;
      msg += `━━━━━━━━━━━━━━━━━━━━━\n\n`;
      msg += `Me confirman disponibilidad para coordinar la entrega inmediata? Muchas gracias!`;

      return msg;
    }

    // 3. COMPRA DIRECTA POR WHATSAPP (MENSAJE DIRECTO SIN ENLACES LARGOS)
    function comprarProductoPorWhatsAppDirecto() {
      if (!CURRENT_PRODUCT) return;

      const stockActivo = selectedVariant ? selectedVariant.stock : CURRENT_PRODUCT.stock;
      if (stockActivo <= 0) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Producto Agotado',
            text: 'Lo sentimos, esta presentación o fragancia no cuenta con existencias disponibles.',
            confirmButtonColor: '#e5b84b'
          });
        }
        return;
      }

      const pFinal = selectedVariant ? selectedVariant.precio_final : CURRENT_PRODUCT.precio_final;
      const pRegular = selectedVariant ? selectedVariant.precio_regular : CURRENT_PRODUCT.precio_regular;
      const tienePromo = pRegular > pFinal;
      const subtotalCord = (pFinal * cantidadSeleccionada) * TASA_CAMBIO;
      const origCord = (pRegular * cantidadSeleccionada) * TASA_CAMBIO;

      const presentacionTxt = selectedVariant ? selectedVariant.presentacion : 'Frasco Estándar Principal';
      const skuActivo = selectedVariant ? selectedVariant.sku : CURRENT_PRODUCT.sku;

      let promoInfo = '';
      if (tienePromo) {
        promoInfo = `Oferta Especial (~C$ ${origCord.toFixed(2)}~)`;
      }

      const item = {
        nombre: CURRENT_PRODUCT.nombre,
        presentacion: presentacionTxt,
        sku: skuActivo || 'S/N',
        cantidad: cantidadSeleccionada,
        subtotalCordobas: subtotalCord,
        promoInfo: promoInfo
      };

      const msg = generarTicketWhatsApp([item], subtotalCord, true);
      const waUrl = `https://wa.me/${WHATSAPP_TIENDA}?text=${encodeURIComponent(msg)}`;
      window.open(waUrl, '_blank');
    }

    // 4. AÑADIR A LA BOLSA DESDE DETALLE
    function agregarAlCarritoDesdeDetalle() {
      if (!CURRENT_PRODUCT) return;

      const stockActivo = selectedVariant ? selectedVariant.stock : CURRENT_PRODUCT.stock;
      if (stockActivo <= 0) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Producto Agotado',
            text: 'No es posible agregar esta opción a la bolsa porque está agotada.',
            confirmButtonColor: '#e5b84b'
          });
        }
        return;
      }

      const uid = selectedVariant ? `var_${selectedVariant.id}` : `prod_${CURRENT_PRODUCT.id}`;
      const presentacionTxt = selectedVariant ? selectedVariant.presentacion : 'Frasco Principal';
      const precioActivo = selectedVariant ? selectedVariant.precio_final : CURRENT_PRODUCT.precio_final;
      const precioReg = selectedVariant ? selectedVariant.precio_regular : CURRENT_PRODUCT.precio_regular;
      const skuActivo = selectedVariant ? selectedVariant.sku : CURRENT_PRODUCT.sku;
      const imgActiva = selectedVariant ? selectedVariant.imagen_url : CURRENT_PRODUCT.imagen_url;

      const idx = carrito.findIndex(i => i.uid === uid);
      const cantActual = idx > -1 ? carrito[idx].cantidad : 0;
      if (cantActual + cantidadSeleccionada > stockActivo) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Límite de Stock',
            text: `Solo disponemos de ${stockActivo} unidad(es) de esta opción.`,
            confirmButtonColor: '#e5b84b'
          });
        }
        return;
      }

      const item = {
        uid: uid,
        id: CURRENT_PRODUCT.id,
        variante_id: selectedVariant ? selectedVariant.id : null,
        nombre: CURRENT_PRODUCT.nombre,
        presentacion: presentacionTxt,
        sku: skuActivo,
        precio: precioActivo,
        precio_regular: precioReg,
        imagen: imgActiva,
        stock: stockActivo,
        cantidad: cantidadSeleccionada
      };

      if (idx > -1) {
        carrito[idx].cantidad += cantidadSeleccionada;
      } else {
        carrito.push(item);
      }

      guardarCarrito();
      
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'success',
          title: '¡Añadido a la Bolsa!',
          text: `${cantidadSeleccionada}x ${CURRENT_PRODUCT.nombre} (${presentacionTxt})`,
          showCancelButton: true,
          confirmButtonText: 'Ver Carrito',
          cancelButtonText: 'Seguir Viendo',
          confirmButtonColor: '#e5b84b',
          cancelButtonColor: '#1f1a2c'
        }).then((result) => {
          if (result.isConfirmed) {
            abrirCarritoDrawer();
          }
        });
      } else {
        abrirCarritoDrawer();
      }
    }

    // 5. GESTIÓN DEL CARRITO COMPARTIDO (STORAGE Y RENDER)
    function guardarCarrito() {
      localStorage.setItem('garagon_aura_cart', JSON.stringify(carrito));
      actualizarContadorBolsa();
      renderizarCarrito();
    }

    function actualizarContadorBolsa() {
      const totalItems = carrito.reduce((sum, i) => sum + i.cantidad, 0);
      const badge = document.getElementById('cartBadgeHeader');
      if (badge) {
        badge.textContent = totalItems;
        badge.classList.toggle('hidden', totalItems === 0);
      }
    }

    function renderizarCarrito() {
      const container = document.getElementById('cartItemsContainer');
      if (!container) return;

      if (carrito.length === 0) {
        container.innerHTML = `
          <div class="h-full flex flex-col items-center justify-center text-center p-6 text-stone-400 space-y-3">
            <div class="w-14 h-14 rounded-full bg-gold/10 text-gold flex items-center justify-center">
              <i data-lucide="shopping-bag" class="w-7 h-7"></i>
            </div>
            <p class="font-bold text-stone-300">Tu carrito está vacío</p>
            <p class="text-xs">Agrega fragancias selectas para enviarlas por WhatsApp.</p>
          </div>
        `;
        document.getElementById('cartSubtotal').textContent = '$0.00';
        document.getElementById('cartTotal').textContent = '$0.00';
        document.getElementById('cartTotalCordobas').textContent = 'C$ 0.00';
        if (window.lucide) lucide.createIcons();
        return;
      }

      let subtotal = 0;
      let html = '';

      carrito.forEach(item => {
        const itemSub = item.precio * item.cantidad;
        subtotal += itemSub;

        html += `
          <div class="p-3 rounded-2xl bg-stone-50 dark:bg-velvetLight border border-stone-200 dark:border-white/5 flex gap-3 items-center">
            <img src="${item.imagen}" loading="lazy" decoding="async" class="w-12 h-12 object-contain rounded-lg bg-white dark:bg-obsidian p-1 border border-stone-200 dark:border-white/5 shrink-0" onerror="this.style.opacity='0.25';" />
            <div class="flex-1 min-w-0">
              <h4 class="font-bold text-xs text-stone-900 dark:text-stone-100 truncate">${item.nombre}</h4>
              <p class="text-[10px] text-gold font-semibold truncate">${item.presentacion}</p>
              <span class="text-xs font-black text-gold">$${item.precio.toFixed(2)}</span>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
              <button onclick="cambiarCantidadItem('${item.uid}', -1)" class="w-6 h-6 rounded-md bg-stone-200 dark:bg-obsidian text-stone-400 hover:text-gold flex items-center justify-center text-xs font-bold cursor-pointer">-</button>
              <span class="w-5 text-center text-xs font-bold text-stone-200">${item.cantidad}</span>
              <button onclick="cambiarCantidadItem('${item.uid}', 1)" class="w-6 h-6 rounded-md bg-stone-200 dark:bg-obsidian text-stone-400 hover:text-gold flex items-center justify-center text-xs font-bold cursor-pointer">+</button>
              <button onclick="eliminarItemCarrito('${item.uid}')" class="w-6 h-6 ml-1 text-stone-500 hover:text-aliRed flex items-center justify-center transition cursor-pointer">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
              </button>
            </div>
          </div>
        `;
      });

      container.innerHTML = html;
      const totalCord = subtotal * TASA_CAMBIO;
      document.getElementById('cartSubtotal').textContent = '$' + subtotal.toFixed(2);
      document.getElementById('cartTotal').textContent = '$' + subtotal.toFixed(2);
      document.getElementById('cartTotalCordobas').textContent = `C$ ${totalCord.toFixed(2)}`;

      if (window.lucide) lucide.createIcons();
    }

    function cambiarCantidadItem(uid, delta) {
      const idx = carrito.findIndex(i => i.uid === uid);
      if (idx > -1) {
        if (delta > 0 && typeof carrito[idx].stock !== 'undefined' && (carrito[idx].cantidad + delta) > carrito[idx].stock) {
          if (typeof Swal !== 'undefined') {
            Swal.fire({
              icon: 'warning',
              title: 'Límite de Stock',
              text: `Solo hay ${carrito[idx].stock} unidad(es) disponibles.`,
              confirmButtonColor: '#e5b84b'
            });
          }
          return;
        }
        carrito[idx].cantidad += delta;
        if (carrito[idx].cantidad <= 0) carrito.splice(idx, 1);
        guardarCarrito();
      }
    }

    function eliminarItemCarrito(uid) {
      carrito = carrito.filter(i => i.uid !== uid);
      guardarCarrito();
    }

    function vaciarCarritoCompleto() {
      if (carrito.length === 0) return;
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          title: '¿Vaciar carrito?',
          text: 'Se eliminarán todos los perfumes de tu bolsa de compras.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#e5b84b',
          cancelButtonColor: '#1f1a2c',
          confirmButtonText: 'Sí, vaciar',
          cancelButtonText: 'Cancelar'
        }).then(r => {
          if (r.isConfirmed) {
            carrito = [];
            guardarCarrito();
          }
        });
      } else {
        carrito = [];
        guardarCarrito();
      }
    }

    // 6. ENVIAR PEDIDO COMPLETO A WHATSAPP DIRECTO (LIMPIO Y SIN ENLACES LARGOS)
    function enviarPedidoWhatsAppDirecto() {
      if (carrito.length === 0) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'info',
            title: 'Carrito vacío',
            text: 'Añade al menos un perfume antes de continuar con la compra.',
            confirmButtonColor: '#e5b84b'
          });
        }
        return;
      }

      // Validar si hay productos agotados en el carrito
      const itemAgotado = carrito.find(i => typeof i.stock !== 'undefined' && parseInt(i.stock) <= 0);
      if (itemAgotado) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'error',
            title: 'Producto Agotado en el Carrito',
            text: `El perfume "${itemAgotado.nombre} (${itemAgotado.presentacion})" no cuenta con existencias. Elimínalo del carrito para continuar.`,
            confirmButtonColor: '#e5b84b'
          });
        }
        return;
      }

      let totalCord = 0;
      const items = [];

      carrito.forEach((i) => {
        const subCord = (i.precio * i.cantidad) * TASA_CAMBIO;
        totalCord += subCord;
        items.push({
          nombre: i.nombre,
          presentacion: i.presentacion,
          sku: i.sku || 'S/N',
          cantidad: i.cantidad,
          subtotalCordobas: subCord,
          promoInfo: ''
        });
      });

      const msg = generarTicketWhatsApp(items, totalCord, false);
      const url = `https://wa.me/${WHATSAPP_TIENDA}?text=${encodeURIComponent(msg)}`;
      window.open(url, '_blank');

      cerrarCarritoDrawer();
      carrito = [];
      guardarCarrito();

      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'success',
          title: '¡Pedido Enviado!',
          text: 'Tu pedido se ha enviado a nuestro WhatsApp oficial (+505 8938 5359). Te atenderemos de inmediato.',
          confirmButtonColor: '#e5b84b'
        });
      }
    }

    // 7. CONTROL DE DRAWERS Y OVERLAYS
    function abrirCarritoDrawer() {
      document.getElementById('cartDrawer').classList.remove('translate-x-full');
      document.getElementById('overlay').hidden = false;
      document.body.style.overflow = 'hidden';
    }

    function cerrarCarritoDrawer() {
      document.getElementById('cartDrawer').classList.add('translate-x-full');
      document.getElementById('overlay').hidden = true;
      document.body.style.overflow = '';
    }

    function cerrarTodo() {
      cerrarCarritoDrawer();
    }
  </script>
  <?php if (function_exists('renderLightboxImagenWeb')) renderLightboxImagenWeb(); ?>
</body>
</html>
