<?php
// Conexión a la base de datos
include __DIR__ . '/../../config/conexion.php';

// Zona Horaria Local
date_default_timezone_set('America/Managua');
$moneda = '$';
$tasa_cambio = 36.65;
$whatsapp_tienda = "50589385359"; // WhatsApp Oficial Garagon

// Cargar configuración de la tienda web
$res_cfg = $conn->query("SELECT * FROM configuracion_web WHERE id = 1");
$config_web = ($res_cfg && $res_cfg->num_rows > 0) ? $res_cfg->fetch_assoc() : [];
$nombre_tienda_web = !empty($config_web['nombre_tienda']) ? $config_web['nombre_tienda'] : 'Perfumería Garagon';
$slogan_web = !empty($config_web['slogan']) ? $config_web['slogan'] : 'Haute Parfumerie & Fragancias Exclusivas';
$logo_url_web = !empty($config_web['logo_url']) ? '/Tienda_perfumenes/' . ltrim($config_web['logo_url'], '/') : '/Tienda_perfumenes/assets/img/logo_sin _fondo.png';
$color_primario_web = !empty($config_web['color_primario']) ? $config_web['color_primario'] : '#d4af37';
$color_fondo_web = !empty($config_web['color_fondo']) ? $config_web['color_fondo'] : '#0b0910';
$color_cards_web = !empty($config_web['color_cards']) ? $config_web['color_cards'] : '#15121e';
$color_texto_web = !empty($config_web['color_texto']) ? $config_web['color_texto'] : '#f4f4f5';
$fuente_titulos_web = !empty($config_web['fuente_titulos']) ? $config_web['fuente_titulos'] : 'Cinzel';
$tamano_letra_web = !empty($config_web['tamano_letra']) ? $config_web['tamano_letra'] : '14';
$tamano_letra_px = is_numeric($tamano_letra_web) ? intval($tamano_letra_web) : 14;

// Listas de exclusión momentánea
$categorias_ocultas_arr = !empty($config_web['categorias_ocultas']) ? json_decode($config_web['categorias_ocultas'], true) : [];
if (!is_array($categorias_ocultas_arr)) $categorias_ocultas_arr = [];

$productos_ocultos_arr = !empty($config_web['productos_ocultos']) ? json_decode($config_web['productos_ocultos'], true) : [];
if (!is_array($productos_ocultos_arr)) $productos_ocultos_arr = [];

// Helper robusto para resolver URLs de imágenes de productos y variantes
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
    return '/Tienda_perfumenes/' . implode('/', $partesEncoded);
}

// 1. Promociones activas vigentes (soporte producto base y variante)
$promos_activas = [];
$now = date('Y-m-d H:i:s');
$sql_pr = "SELECT pr.*, pp.producto_id, pp.variante_id 
           FROM promociones pr 
           INNER JOIN producto_promocion pp ON pr.id = pp.promocion_id 
           WHERE pr.activo = 1 
             AND (pr.fecha_inicio IS NULL OR pr.fecha_inicio <= '$now') 
             AND (pr.fecha_fin IS NULL OR pr.fecha_fin >= '$now')";
$res_pr = $conn->query($sql_pr);
if ($res_pr) {
    while ($p = $res_pr->fetch_assoc()) {
        $key = !empty($p['variante_id']) ? "var_{$p['variante_id']}" : "prod_{$p['producto_id']}";
        $promos_activas[$key] = $p;
    }
}

// 2. Variantes activas agrupadas por producto
$variantes_por_producto = [];
$sql_v = "SELECT * FROM variantes_producto WHERE activo = 1 ORDER BY precio_venta ASC";
$res_v = $conn->query($sql_v);
if ($res_v) {
    while ($v = $res_v->fetch_assoc()) {
        $v['imagen_url'] = resolverUrlImagen($v['imagen_url']);
        $var_key = "var_{$v['id']}";
        $tiene_promo_var = isset($promos_activas[$var_key]);
        $precio_v = floatval($v['precio_venta']);
        $precio_promo_v = $precio_v;
        $descuento_badge_v = '';

        if ($tiene_promo_var) {
            $promo = $promos_activas[$var_key];
            $val = floatval($promo['valor_descuento']);
            if ($promo['tipo_promocion'] === 'PORCENTAJE') {
                $precio_promo_v = max(0, $precio_v - ($precio_v * ($val / 100)));
                $descuento_badge_v = '-' . intval($val) . '%';
            } else {
                $precio_promo_v = max(0, $precio_v - $val);
                $descuento_badge_v = '-$' . number_format($val, 2);
            }
        }
        $v['tiene_promo'] = $tiene_promo_var;
        $v['precio_promo'] = $precio_promo_v;
        $v['descuento_badge'] = $descuento_badge_v;
        $variantes_por_producto[$v['producto_id']][] = $v;
    }
}

// Filtros de exclusión momentánea de productos y categorías
$filtroOcultosSql = "";
if (!empty($productos_ocultos_arr)) {
    $idsOcultos = implode(',', array_map('intval', $productos_ocultos_arr));
    $filtroOcultosSql .= " AND p.id NOT IN ($idsOcultos)";
}
if (!empty($categorias_ocultas_arr)) {
    $catsOcultas = implode(',', array_map('intval', $categorias_ocultas_arr));
    $filtroOcultosSql .= " AND (p.categoria_id IS NULL OR p.categoria_id NOT IN ($catsOcultas))";
}

// 3. Productos activos con cálculo de promociones
$lista_productos = [];
$sql_prod = "SELECT p.*, c.nombre AS categoria_nombre 
             FROM productos p 
             LEFT JOIN categorias c ON p.categoria_id = c.id 
             WHERE p.activo = 1 {$filtroOcultosSql}
             ORDER BY p.id DESC";
$res_prod = $conn->query($sql_prod);
if ($res_prod) {
    while ($p = $res_prod->fetch_assoc()) {
        $prod_key = "prod_{$p['id']}";
        $tiene_promo = isset($promos_activas[$prod_key]);
        $precio = floatval($p['precio_venta']);
        $precio_promo = $precio;
        $descuento_badge = '';

        if ($tiene_promo) {
            $promo = $promos_activas[$prod_key];
            $val = floatval($promo['valor_descuento']);
            if ($promo['tipo_promocion'] === 'PORCENTAJE') {
                $precio_promo = max(0, $precio - ($precio * ($val / 100)));
                $descuento_badge = '-' . intval($val) . '%';
            } else {
                $precio_promo = max(0, $precio - $val);
                $descuento_badge = '-$' . number_format($val, 2);
            }
        }

        $p['precio_venta'] = $precio;
        $p['precio_promo'] = $precio_promo;
        $p['tiene_promo'] = $tiene_promo;
        $p['descuento_badge'] = $descuento_badge;
        $p['imagen_url'] = resolverUrlImagen($p['imagen_url']);
        $p['variantes'] = $variantes_por_producto[$p['id']] ?? [];

        $lista_productos[] = $p;
    }
}

// 4. Categorías activas con conteo de productos (excluyendo categorías ocultas)
$filtroCatSql = "";
if (!empty($categorias_ocultas_arr)) {
    $catsOcultas = implode(',', array_map('intval', $categorias_ocultas_arr));
    $filtroCatSql .= " AND c.id NOT IN ($catsOcultas)";
}
$sql_cat = "SELECT c.id, c.nombre, COUNT(p.id) AS total_prods 
            FROM categorias c 
            INNER JOIN productos p ON p.categoria_id = c.id 
            WHERE p.activo = 1 {$filtroOcultosSql} {$filtroCatSql}
            GROUP BY c.id, c.nombre 
            ORDER BY c.nombre ASC";
$res_cat = $conn->query($sql_cat);
$lista_categorias = [];
if ($res_cat) {
    while ($c = $res_cat->fetch_assoc()) $lista_categorias[] = $c;
}

// Pestaña inicial según la URL (por defecto productos)
$tab_inicial = (isset($_GET['url']) && $_GET['url'] === 'contacto') ? 'contactos' : 'productos';
?>
<!DOCTYPE html>
<html lang="es" class="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <title><?= htmlspecialchars($nombre_tienda_web) ?> — <?= htmlspecialchars($slogan_web) ?></title>

  <!-- Google Fonts Integrales (17 fuentes de lujo) -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Alex+Brush&family=Bodoni+Moda:ital,opsz,wght@0,6..96,400..700;1,6..96,400..700&family=Cinzel+Decorative:wght@700&family=Cinzel:wght@600;700;800&family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Great+Vibes&family=Inter:wght@400;500;600;700&family=Italiana&family=Marcellus&family=Montserrat:wght@500;600;700&family=Outfit:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&family=Prata&family=Raleway:wght@400;500;600;700&family=Urbanist:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <!-- Tailwind CSS vía CDN configurado dinámicamente -->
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

  <!-- Estilos base dinámicos (Colores y Tamaño numérico) -->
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
  </style>

  <!-- Iconos Lucide -->
  <script src="https://unpkg.com/lucide@latest"></script>

  <style>
    .material-symbols-outlined {
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
    }
    .hide-scrollbar::-webkit-scrollbar { display: none; }
    .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    /* ========================================================= */
    /* REDES SOCIALES ISOMÉTRICAS 3D (ADAPTADAS AL NUEVO DISEÑO)  */
    /* ========================================================= */
    .social-iso-wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 3rem 1rem;
        width: 100%;
        overflow: visible;
    }
    .social-iso-list {
        position: relative;
        display: flex;
        transform: rotate(-22deg) skew(22deg);
        transform-style: preserve-3d;
        gap: 1.5rem;
        margin: 0;
        padding: 0;
    }
    .social-iso-list li {
        position: relative;
        list-style: none;
        width: 58px;
        height: 58px;
        cursor: pointer;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }
    .social-iso-list li::before {
        content: '';
        position: absolute;
        bottom: -8px;
        left: -4px;
        width: 100%;
        height: 8px;
        background: #14111d;
        transform: skewX(-41deg);
    }
    .social-iso-list li::after {
        content: '';
        position: absolute;
        top: 4px;
        left: -8px;
        width: 8px;
        height: 100%;
        background: #0f0d16;
        transform: skewY(-49deg);
    }
    .social-iso-list li span {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        display: flex !important;
        background: #1f1a2c;
        border: 1px solid rgba(229, 184, 75, 0.25);
        justify-content: center;
        align-items: center;
        color: #e5b84b;
        font-size: 24px;
        transition: 0.3s cubic-bezier(0.2, 0.9, 0.3, 1.2);
    }
    .social-iso-list li:hover span:nth-child(5),
    .social-iso-list li.is-touched span:nth-child(5) {
        transform: translate(32px, -32px);
        opacity: 1;
    }
    .social-iso-list li:hover span:nth-child(4),
    .social-iso-list li.is-touched span:nth-child(4) {
        transform: translate(24px, -24px);
        opacity: 0.8;
    }
    .social-iso-list li:hover span:nth-child(3),
    .social-iso-list li.is-touched span:nth-child(3) {
        transform: translate(16px, -16px);
        opacity: 0.6;
    }
    .social-iso-list li:hover span:nth-child(2),
    .social-iso-list li.is-touched span:nth-child(2) {
        transform: translate(8px, -8px);
        opacity: 0.4;
    }
    .social-iso-list li:hover span:nth-child(1),
    .social-iso-list li.is-touched span:nth-child(1) {
        transform: translate(0px, 0px);
        opacity: 0.2;
    }
    /* Colores oficiales en elevación */
    .social-iso-list li.item-facebook:hover span,
    .social-iso-list li.item-facebook.is-touched span { background: #1877f2 !important; color: #fff !important; }
    .social-iso-list li.item-instagram:hover span,
    .social-iso-list li.item-instagram.is-touched span { background: #e4405f !important; color: #fff !important; }
    .social-iso-list li.item-tiktok:hover span,
    .social-iso-list li.item-tiktok.is-touched span { background: #000000 !important; color: #00f2fe !important; }
    .social-iso-list li.item-whatsapp:hover span,
    .social-iso-list li.item-whatsapp.is-touched span { background: #25d366 !important; color: #fff !important; }
  </style>
</head>
<body class="bg-stone-100 dark:bg-obsidian text-stone-900 dark:text-stone-100 font-sans min-h-screen pb-24 transition-colors duration-200">

  <!-- ====================================================================== -->
  <!-- CABECERA SUPERIOR ESTILO ALIEXPRESS APP (Buscador + Carrito + Filtros) -->
  <!-- ====================================================================== -->
  <header class="sticky top-0 z-40 bg-white/95 dark:bg-velvet/95 backdrop-blur-md border-b border-stone-200 dark:border-gold/20 shadow-sm">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 pt-2.5 pb-2">
      <!-- Fila 1: Marca compacta + Buscador estilo AliExpress + Botones Tema y Carrito -->
      <div class="flex items-center gap-2.5 sm:gap-4">
        <a href="javascript:void(0)" onclick="cambiarPestana('productos')" id="logoHomeLink" class="flex items-center gap-2.5 shrink-0 group">
          <?php if (!empty($logo_url_web)): ?>
            <div class="w-9 h-9 rounded-full bg-white/10 border border-gold/30 p-1 flex items-center justify-center overflow-hidden shadow-md group-hover:scale-105 transition-transform">
              <img src="<?= htmlspecialchars($logo_url_web) ?>" alt="<?= htmlspecialchars($nombre_tienda_web) ?>" class="max-w-full max-h-full object-contain">
            </div>
          <?php else: ?>
            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-gold to-amber-600 text-obsidian flex items-center justify-center shadow-md shadow-gold/20 group-hover:scale-105 transition-transform">
              <i data-lucide="sparkles" class="w-5 h-5"></i>
            </div>
          <?php endif; ?>
          <div class="hidden sm:block leading-none">
            <span class="font-serif font-extrabold text-base tracking-wider block text-stone-900 dark:text-stone-100"><?= htmlspecialchars($nombre_tienda_web) ?></span>
            <span class="text-[9px] text-gold tracking-widest uppercase font-semibold"><?= htmlspecialchars($slogan_web) ?></span>
          </div>
        </a>

        <!-- Buscador estilo píldora AliExpress -->
        <div class="relative flex-1">
          <input
            type="search"
            id="searchInput"
            oninput="filtrarProductosEnVivo()"
            placeholder="Buscar Lattafa, Dior, Yara, notas dulces..."
            aria-label="Buscar perfumes"
            class="w-full pl-4 pr-11 py-2 rounded-full text-sm bg-stone-100 dark:bg-obsidian border-2 border-gold/60 focus:border-gold focus:outline-none text-stone-900 dark:text-stone-100 placeholder-stone-400 shadow-inner"
          />
          <button
            type="button"
            onclick="document.getElementById('searchInput').focus()"
            class="absolute right-1.5 top-1/2 -translate-y-1/2 bg-gradient-to-r from-gold to-amber-500 text-obsidian px-2.5 py-1 rounded-full flex items-center justify-center cursor-pointer shadow-sm hover:brightness-105 transition">
            <i data-lucide="search" class="w-4 h-4 stroke-[2.5]"></i>
          </button>
        </div>

        <!-- Botones Rápidos (Tema Claro/Oscuro, Carrito) -->
        <div class="flex items-center gap-1.5 shrink-0">
          <button
            type="button"
            id="themeToggleBtn"
            onclick="toggleModoOscuro()"
            title="Cambiar tema claro / oscuro"
            aria-label="Cambiar tema"
            class="w-10 h-10 rounded-full bg-stone-100 dark:bg-obsidian border border-stone-200 dark:border-white/10 flex items-center justify-center hover:border-gold hover:text-gold transition cursor-pointer"
          >
            <i data-lucide="sun" id="themeIcon" class="w-5 h-5 text-gold"></i>
          </button>

          <button
            type="button"
            id="openCartBtn"
            onclick="abrirCarritoDrawer()"
            title="Ver carrito de compras"
            aria-label="Abrir carrito"
            class="relative w-10 h-10 rounded-full bg-gold/15 border border-gold/50 text-gold flex items-center justify-center hover:bg-gold hover:text-obsidian transition cursor-pointer"
          >
            <i data-lucide="shopping-cart" class="w-5 h-5"></i>
            <span
              id="cartCountBadge"
              class="absolute -top-1 -right-1 min-w-[19px] h-[19px] px-1 rounded-full bg-aliRed text-white text-[11px] font-extrabold flex items-center justify-center shadow"
            >0</span>
          </button>
        </div>
      </div>

      <!-- Fila 2: Categorías Horizontales + Selector de Orden (Solo visible en vista Productos) -->
      <div id="catalogHeaderControls" class="mt-2.5 flex items-center justify-between gap-3">
        <nav
          id="categoryPills"
          aria-label="Categorías de perfumes"
          class="flex items-center gap-2 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden py-0.5 flex-1"
        >
          <button
            type="button"
            onclick="seleccionarCategoriaPill('todos', this)"
            class="cat-pill shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold transition bg-gradient-to-r from-gold to-amber-500 text-obsidian shadow-md shadow-gold/25 cursor-pointer"
            data-category="todos">
            Todos
          </button>

          <button
            type="button"
            onclick="seleccionarCategoriaPill('ofertas', this)"
            class="cat-pill shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold transition bg-stone-100 dark:bg-white/5 border border-stone-200 dark:border-gold/20 text-stone-500 dark:text-stone-400 hover:border-gold hover:text-gold cursor-pointer"
            data-category="ofertas">
            🔥 En Oferta
          </button>

          <?php foreach ($lista_categorias as $cat): ?>
            <button
              type="button"
              onclick="seleccionarCategoriaPill('cat-<?= $cat['id']; ?>', this)"
              class="cat-pill shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold transition bg-stone-100 dark:bg-white/5 border border-stone-200 dark:border-gold/20 text-stone-500 dark:text-stone-400 hover:border-gold hover:text-gold cursor-pointer"
              data-category="cat-<?= $cat['id']; ?>">
              <?= htmlspecialchars($cat['nombre']); ?>
            </button>
          <?php endforeach; ?>
        </nav>

        <div class="shrink-0 hidden sm:block">
          <select
            id="sortSelect"
            onchange="filtrarProductosEnVivo()"
            aria-label="Ordenar perfumes"
            class="bg-stone-100 dark:bg-obsidian border border-stone-200 dark:border-white/10 rounded-lg px-2.5 py-1.5 text-xs font-semibold focus:outline-none focus:border-gold text-stone-800 dark:text-stone-200 cursor-pointer"
          >
            <option value="featured">Destacados</option>
            <option value="rating">Más vendidos</option>
            <option value="price-asc">Menor precio</option>
            <option value="price-desc">Mayor precio</option>
          </select>
        </div>
      </div>
    </div>
  </header>

  <!-- ====================================================================== -->
  <!-- CONTENIDO PRINCIPAL: 2 VISTAS (PRODUCTOS Y CONTACTOS)                  -->
  <!-- ====================================================================== -->
  <main class="max-w-7xl mx-auto px-3 sm:px-6 pt-4">

    <!-- ==================== VISTA 1: PRODUCTOS ==================== -->
    <section id="viewProductos">
      <!-- Grid Responsivo con Tailwind: 2 cols en móvil (como AliExpress), 3 en tablet, 4 en desktop -->
      <div
        id="productsGrid"
        class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5 sm:gap-5"
      >
        <?php if (!empty($lista_productos)): ?>
          <?php foreach ($lista_productos as $prod): 
            $tiene_promo = $prod['tiene_promo'];
            $precio_final = $prod['precio_promo'];
            $precio_regular = $prod['precio_venta'];
            $descuento_badge = $prod['descuento_badge'];
            $img = !empty($prod['imagen_url']) ? $prod['imagen_url'] : '';
            $cat_clave = 'cat-' . ($prod['categoria_id'] ?? '0');
            $es_agotado = (intval($prod['stock_actual']) <= 0);
            $tiene_variantes = !empty($prod['variantes']);
            $search_blob = strtolower($prod['nombre'] . ' ' . ($prod['sku'] ?? '') . ' ' . ($prod['categoria_nombre'] ?? '') . ' ' . ($prod['descripcion'] ?? ''));
          ?>
            <article
              class="producto-card bg-white dark:bg-velvet border border-stone-200 dark:border-gold/20 rounded-2xl overflow-hidden hover:border-gold dark:hover:border-gold transition-all duration-300 shadow-sm hover:shadow-xl group flex flex-col justify-between cursor-pointer"
              data-id="<?= $prod['id']; ?>"
              data-nombre="<?= htmlspecialchars($prod['nombre']); ?>"
              data-sku="<?= htmlspecialchars($prod['sku'] ?? ''); ?>"
              data-precio="<?= $precio_final; ?>"
              data-precio-regular="<?= $precio_regular; ?>"
              data-categoria="<?= $cat_clave; ?>"
              data-promo="<?= $tiene_promo ? '1' : '0'; ?>"
              data-search="<?= htmlspecialchars($search_blob); ?>"
              onclick="location.href='producto?id=<?= $prod['id']; ?>'"
            >
              <!-- Contenedor de Imagen -->
              <div class="relative w-full aspect-square bg-stone-100 dark:bg-velvetLight overflow-hidden flex items-center justify-center p-2">
                <!-- Badges Superiores -->
                <div class="absolute top-2 left-2 z-10 flex flex-col gap-1 items-start">
                  <?php if ($tiene_promo): ?>
                    <span class="bg-aliRed text-white font-extrabold text-[10px] sm:text-xs px-2 py-0.5 rounded-full shadow-md">
                      <?= $descuento_badge; ?>
                    </span>
                  <?php endif; ?>
                  <?php if (!empty($prod['destacado_nuevo'])): ?>
                    <span class="bg-emerald-500 text-obsidian font-extrabold text-[9px] sm:text-[10px] px-2 py-0.2 rounded-full uppercase tracking-wider shadow-sm">
                      ✨ Nuevo
                    </span>
                  <?php endif; ?>
                  <?php if ($es_agotado): ?>
                    <span class="bg-stone-900/90 text-stone-200 font-bold text-[9px] sm:text-[10px] px-2 py-0.2 rounded-full uppercase tracking-wider">
                      Agotado
                    </span>
                  <?php endif; ?>
                </div>

                <!-- Imagen del perfume -->
                <?php if ($img): ?>
                  <img
                    src="<?= $img; ?>"
                    alt="<?= htmlspecialchars($prod['nombre']); ?>"
                    loading="lazy"
                    class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-300 select-none"
                    onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                  />
                  <div class="hidden w-full h-full flex items-center justify-center text-gold/40">
                    <i data-lucide="sparkles" class="w-12 h-12"></i>
                  </div>
                <?php else: ?>
                  <div class="w-full h-full flex items-center justify-center text-gold/40">
                    <i data-lucide="sparkles" class="w-12 h-12"></i>
                  </div>
                <?php endif; ?>
              </div>

              <!-- Info de la Tarjeta -->
              <div class="p-3 sm:p-4 flex-1 flex flex-col justify-between">
                <div>
                  <span class="text-[10px] uppercase font-bold text-gold tracking-wider block truncate">
                    <?= htmlspecialchars($prod['categoria_nombre'] ?: 'Perfumería Fina'); ?>
                  </span>
                  <h3 class="font-bold text-xs sm:text-sm text-stone-900 dark:text-stone-100 line-clamp-2 mt-0.5 leading-snug group-hover:text-gold transition-colors" title="<?= htmlspecialchars($prod['nombre']); ?>">
                    <?= htmlspecialchars($prod['nombre']); ?>
                  </h3>
                  <p class="text-[10px] text-stone-400 mt-0.5 truncate">SKU: <?= htmlspecialchars($prod['sku'] ?: 'S/N'); ?></p>
                </div>

                <div class="mt-2.5 pt-2 border-t border-stone-100 dark:border-white/5 flex items-center justify-between gap-1.5">
                  <div>
                    <div class="flex items-baseline gap-1.5 flex-wrap">
                      <span class="font-black text-sm sm:text-base text-gold leading-none">
                        $<?= number_format($precio_final, 2); ?>
                      </span>
                      <?php if ($tiene_promo): ?>
                        <span class="text-[10px] sm:text-[11px] text-stone-400 line-through">
                          $<?= number_format($precio_regular, 2); ?>
                        </span>
                      <?php endif; ?>
                    </div>
                    <span class="text-[9px] text-stone-400 font-medium block mt-0.5">
                      C$ <?= number_format($precio_final * $tasa_cambio, 2); ?>
                    </span>
                  </div>

                  <!-- Botón rápido agregar a la bolsa -->
                  <?php if ($es_agotado): ?>
                    <span
                      title="Producto Agotado"
                      class="px-2 py-1 rounded-lg bg-stone-200 dark:bg-white/10 text-stone-400 text-[10px] font-bold uppercase tracking-wider shrink-0 cursor-not-allowed select-none"
                    >
                      Agotado
                    </span>
                  <?php else: ?>
                    <button
                      type="button"
                      onclick="event.stopPropagation(); agregarProductoDirecto(<?= $prod['id']; ?>)"
                      title="Añadir a la bolsa"
                      class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-gold/15 hover:bg-gold text-gold hover:text-obsidian flex items-center justify-center transition-all active:scale-95 shrink-0 shadow-xs cursor-pointer"
                    >
                      <i data-lucide="plus" class="w-4 h-4 sm:w-5 sm:h-5 stroke-[2.5]"></i>
                    </button>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Estado vacío cuando no hay resultados -->
      <div
        id="emptyCatalogState"
        class="hidden text-center py-16 px-4 flex flex-col items-center justify-center gap-3"
      >
        <div class="w-14 h-14 rounded-full bg-gold/15 text-gold flex items-center justify-center shadow-lg shadow-gold/20">
          <i data-lucide="sparkles" class="w-7 h-7"></i>
        </div>
        <h3 class="text-lg font-bold text-stone-900 dark:text-stone-100">No encontramos ese perfume</h3>
        <p class="text-sm text-stone-500 dark:text-stone-400 max-w-sm">
          Intenta con otra marca, nota olfativa o vuelve a mostrar todas las categorías.
        </p>
        <button
          type="button"
          id="resetFiltersBtn"
          onclick="resetearFiltrosCatalogo()"
          class="mt-2 px-6 py-2.5 rounded-full bg-gradient-to-r from-gold to-amber-500 text-obsidian font-extrabold text-xs uppercase tracking-wider shadow-lg shadow-gold/20 hover:brightness-105 active:scale-95 transition cursor-pointer"
        >
          Ver todos los productos
        </button>
      </div>
    </section>

    <!-- ==================== VISTA 2: CONTACTOS ==================== -->
    <section id="viewContactos" hidden class="max-w-4xl mx-auto py-2 space-y-10">

      <!-- CABECERA HERO EDITORIAL DE CONTACTO -->
      <div class="bg-white dark:bg-velvet border border-stone-200 dark:border-gold/25 rounded-3xl p-6 sm:p-8 shadow-xl">
        <div class="flex items-center gap-3.5 mb-4">
          <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-gold to-amber-600 text-obsidian flex items-center justify-center shadow-lg shadow-gold/20">
            <i data-lucide="phone-call" class="w-6 h-6"></i>
          </div>
          <div>
            <span class="text-[11px] font-extrabold uppercase tracking-widest text-gold block">Atención Personalizada</span>
            <h1 class="text-xl sm:text-2xl font-serif font-extrabold text-stone-900 dark:text-stone-100">Contacto & Pedidos Garagon</h1>
          </div>
        </div>

        <p class="text-xs sm:text-sm text-stone-600 dark:text-stone-300 font-light leading-relaxed">
          Nuestra pasión es conectar a cada persona con la fragancia que defina su presencia. ¿Buscas un perfume en especial, asesoría de notas olfativas o compras directas? Escríbenos o visítanos por cualquiera de nuestros canales oficiales:
        </p>

        <!-- Tarjetas de canales de contacto directo -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-6">
          <a
            href="https://wa.me/<?= $whatsapp_tienda; ?>?text=Hola%20Perfumer%C3%ADa%20Garagon,%20deseo%20m%C3%A1s%20informaci%C3%B3n"
            target="_blank"
            rel="noopener noreferrer"
            class="flex items-center gap-4 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 hover:border-emerald-400 transition group"
          >
            <div class="w-12 h-12 rounded-xl bg-emerald-500 text-obsidian flex items-center justify-center shrink-0 group-hover:scale-105 transition">
              <i data-lucide="message-circle" class="w-6 h-6"></i>
            </div>
            <div>
              <span class="text-[10px] font-bold text-emerald-400 uppercase tracking-wider block">Respuesta Inmediata</span>
              <strong class="text-sm sm:text-base block text-stone-900 dark:text-stone-100">WhatsApp Oficial</strong>
              <span class="text-xs text-stone-500 dark:text-stone-400">+505 8938-5359</span>
            </div>
          </a>

          <div class="flex items-center gap-4 p-4 rounded-2xl bg-stone-100 dark:bg-velvetLight border border-stone-200 dark:border-white/10">
            <div class="w-12 h-12 rounded-xl bg-gold/20 text-gold flex items-center justify-center shrink-0">
              <i data-lucide="map-pin" class="w-6 h-6"></i>
            </div>
            <div>
              <span class="text-[10px] font-bold text-gold uppercase tracking-wider block">Tienda & Delivery</span>
              <strong class="text-sm sm:text-base block text-stone-900 dark:text-stone-100">Envíos a Domicilio</strong>
              <span class="text-xs text-stone-500 dark:text-stone-400">Managua y todos los departamentos</span>
            </div>
          </div>

          <a
            href="https://www.instagram.com/perfumeriagaragon?stkn=MWNyeG44aXNweXFuMw=="
            target="_blank"
            rel="noopener noreferrer"
            class="flex items-center gap-4 p-4 rounded-2xl bg-stone-100 dark:bg-velvetLight border border-stone-200 dark:border-white/10 hover:border-pink-400 transition group"
          >
            <div class="w-12 h-12 rounded-xl bg-pink-500/20 text-pink-400 flex items-center justify-center shrink-0 group-hover:scale-105 transition">
              <i data-lucide="instagram" class="w-6 h-6"></i>
            </div>
            <div>
              <span class="text-[10px] font-bold text-pink-400 uppercase tracking-wider block">Síguenos</span>
              <strong class="text-sm sm:text-base block text-stone-900 dark:text-stone-100">@perfumeriagaragon</strong>
              <span class="text-xs text-stone-500 dark:text-stone-400">Reseñas y nuevos ingresos</span>
            </div>
          </a>

          <div class="flex items-center gap-4 p-4 rounded-2xl bg-stone-100 dark:bg-velvetLight border border-stone-200 dark:border-white/10">
            <div class="w-12 h-12 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
              <i data-lucide="shield-check" class="w-6 h-6"></i>
            </div>
            <div>
              <span class="text-[10px] font-bold text-amber-400 uppercase tracking-wider block">Garantía Garagon</span>
              <strong class="text-sm sm:text-base block text-stone-900 dark:text-stone-100">100% Originales</strong>
              <span class="text-xs text-stone-500 dark:text-stone-400">Sellados y verificados por lote</span>
            </div>
          </div>
        </div>

        <!-- Formulario rápido de consulta WhatsApp -->
        <form onsubmit="enviarMensajeRapidoWhatsApp(event)" class="space-y-4 border-t border-stone-200 dark:border-white/10 pt-6 mt-6">
          <h2 class="text-sm sm:text-base font-bold flex items-center gap-2 text-stone-900 dark:text-stone-100">
            <i data-lucide="send" class="w-4 h-4 text-gold"></i>
            Envíanos un mensaje rápido
          </h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
              <label for="contactName" class="block text-xs font-semibold text-stone-500 dark:text-stone-400 mb-1">Tu nombre</label>
              <input
                type="text"
                id="contactName"
                required
                placeholder="Ej. Andrea Morales"
                class="w-full px-3.5 py-2.5 rounded-xl bg-stone-100 dark:bg-obsidian border border-stone-200 dark:border-white/10 text-xs sm:text-sm focus:outline-none focus:border-gold text-stone-900 dark:text-stone-100"
              />
            </div>
            <div>
              <label for="contactPref" class="block text-xs font-semibold text-stone-500 dark:text-stone-400 mb-1">Tipo de Consulta</label>
              <select
                id="contactPref"
                class="w-full px-3.5 py-2.5 rounded-xl bg-stone-100 dark:bg-obsidian border border-stone-200 dark:border-white/10 text-xs sm:text-sm focus:outline-none focus:border-gold text-stone-900 dark:text-stone-100"
              >
                <option value="Disponibilidad de perfume">Consultar Disponibilidad</option>
                <option value="Recomendación o asesoría">Asesoría Olfativa</option>
                <option value="Pedido a domicilio">Envío / Delivery</option>
                <option value="Compras por mayor">Venta al Mayor</option>
              </select>
            </div>
          </div>
          <div>
            <label for="contactMessage" class="block text-xs font-semibold text-stone-500 dark:text-stone-400 mb-1">¿Qué perfume buscas o qué duda tienes?</label>
            <textarea
              id="contactMessage"
              rows="3"
              required
              placeholder="Hola, quisiera consultar disponibilidad o recomendación de un perfume..."
              class="w-full px-3.5 py-2.5 rounded-xl bg-stone-100 dark:bg-obsidian border border-stone-200 dark:border-white/10 text-xs sm:text-sm focus:outline-none focus:border-gold text-stone-900 dark:text-stone-100 resize-none"
            ></textarea>
          </div>
          <button
            type="submit"
            class="w-full py-3 rounded-xl bg-gradient-to-r from-gold to-amber-500 text-obsidian font-extrabold text-xs sm:text-sm flex items-center justify-center gap-2 hover:brightness-105 transition shadow-lg shadow-gold/20 cursor-pointer active:scale-98"
          >
            <i data-lucide="message-circle" class="w-5 h-5"></i>
            <span>Enviar Consulta por WhatsApp</span>
          </button>
        </form>
      </div>

      <!-- COMPONENTE: MISIÓN Y VISIÓN -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="p-6 sm:p-7 rounded-3xl bg-white dark:bg-velvet border border-stone-200 dark:border-gold/25 shadow-lg relative overflow-hidden group">
          <div class="w-12 h-12 rounded-2xl bg-gold/15 text-gold flex items-center justify-center mb-4 shadow-sm">
            <span class="material-symbols-outlined text-2xl">diamond</span>
          </div>
          <span class="text-[10px] uppercase tracking-[0.25em] text-gold font-bold block mb-1">Nuestro Compromiso</span>
          <h3 class="font-serif text-lg sm:text-xl font-bold text-stone-900 dark:text-stone-100 mb-2">Nuestra Misión</h3>
          <p class="text-xs sm:text-sm text-stone-600 dark:text-stone-300 font-light leading-relaxed">
            Ofrecer una selecta colección de fragancias 100% originales de las casas más prestigiosas del mundo, tanto árabes como de diseñador. Brindamos una asesoría cercana y transparente para que encuentres tu aroma ideal, aquel que proyecte tu estilo y personalidad con distinción.
          </p>
        </div>

        <div class="p-6 sm:p-7 rounded-3xl bg-white dark:bg-velvet border border-stone-200 dark:border-gold/25 shadow-lg relative overflow-hidden group">
          <div class="w-12 h-12 rounded-2xl bg-gold/15 text-gold flex items-center justify-center mb-4 shadow-sm">
            <span class="material-symbols-outlined text-2xl">auto_awesome</span>
          </div>
          <span class="text-[10px] uppercase tracking-[0.25em] text-gold font-bold block mb-1">Nuestra Proyección</span>
          <h3 class="font-serif text-lg sm:text-xl font-bold text-stone-900 dark:text-stone-100 mb-2">Nuestra Visión</h3>
          <p class="text-xs sm:text-sm text-stone-600 dark:text-stone-300 font-light leading-relaxed">
            Consolidarnos como la tienda de referencia y máxima confianza en fragancias exclusivas en Nicaragua, distinguiéndonos por la originalidad garantizada de nuestros perfumes, la atención personalizada y una experiencia de compra confiable y accesible.
          </p>
        </div>
      </div>

      <!-- COMPONENTE: NUESTRA UBICACIÓN & HORARIOS EN VIVO -->
      <div class="bg-white dark:bg-velvet border border-stone-200 dark:border-gold/25 rounded-3xl overflow-hidden shadow-xl">
        <div class="p-6 sm:p-7 border-b border-stone-200 dark:border-white/10">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gold/15 text-gold flex items-center justify-center text-xl">
              <span class="material-symbols-outlined">location_on</span>
            </div>
            <div>
              <span class="text-[10px] uppercase tracking-[0.25em] text-gold font-bold block">Punto de Encuentro</span>
              <h3 class="font-serif text-lg sm:text-xl font-bold text-stone-900 dark:text-stone-100">Nuestra Ubicación & Horarios</h3>
            </div>
          </div>
        </div>

        <!-- Mapa interactivo -->
        <div class="relative h-72 sm:h-80 w-full group cursor-pointer bg-black">
          <iframe 
            title="Ubicación Real Perfumería Garagon"
            class="w-full h-full border-0 grayscale invert contrast-125 opacity-90 pointer-events-none"
            src="https://maps.google.com/maps?q=12.126488,-86.264426&z=17&output=embed" 
            loading="lazy">
          </iframe>
          <a href="https://maps.app.goo.gl/BanuQrxCzB68aFnD7?g_st=aw" target="_blank" rel="noopener noreferrer" class="absolute inset-0 z-10 flex items-center justify-center bg-black/20 group-hover:bg-black/40 transition-colors">
            <span class="bg-black/85 text-gold border border-gold/40 text-xs uppercase tracking-widest font-bold px-5 py-2.5 rounded-full shadow-2xl flex items-center gap-2 group-hover:scale-105 transition-transform">
              <span class="material-symbols-outlined text-sm">near_me</span>
              <span>Abrir en Google Maps</span>
            </span>
          </a>
        </div>

        <div class="p-6 sm:p-7 grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
          <div>
            <h4 class="text-xs uppercase font-bold text-gold tracking-wider mb-1">Dirección</h4>
            <p class="text-xs sm:text-sm text-stone-600 dark:text-stone-300 leading-relaxed">
              Managua, Nicaragua.<br>
              <span class="text-stone-400 text-xs">Zona céntrica de fácil acceso para entregas directas y visitas.</span>
            </p>
          </div>

          <div class="md:col-span-2 md:border-l md:border-stone-200 dark:md:border-white/10 md:pl-6">
            <div class="flex items-center gap-2 mb-3">
              <span class="material-symbols-outlined text-gold text-lg">schedule</span>
              <h4 class="text-xs uppercase font-bold text-gold tracking-wider">Horario de Atención (Abierto Siempre)</h4>
            </div>
            
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs" id="grid-horarios">
              <div class="dia-horario p-2 rounded-xl bg-stone-100 dark:bg-velvetLight border border-stone-200 dark:border-white/10" data-dia="1">
                <span class="nombre-dia text-stone-400 block text-[10px] uppercase tracking-wider font-semibold">Lunes</span>
                <span class="text-stone-900 dark:text-stone-100 font-medium mt-0.5 block text-[11px]">8:00 AM - 7:00 PM</span>
              </div>
              <div class="dia-horario p-2 rounded-xl bg-stone-100 dark:bg-velvetLight border border-stone-200 dark:border-white/10" data-dia="2">
                <span class="nombre-dia text-stone-400 block text-[10px] uppercase tracking-wider font-semibold">Martes</span>
                <span class="text-stone-900 dark:text-stone-100 font-medium mt-0.5 block text-[11px]">8:00 AM - 7:00 PM</span>
              </div>
              <div class="dia-horario p-2 rounded-xl bg-stone-100 dark:bg-velvetLight border border-stone-200 dark:border-white/10" data-dia="3">
                <span class="nombre-dia text-stone-400 block text-[10px] uppercase tracking-wider font-semibold">Miércoles</span>
                <span class="text-stone-900 dark:text-stone-100 font-medium mt-0.5 block text-[11px]">8:00 AM - 7:00 PM</span>
              </div>
              <div class="dia-horario p-2 rounded-xl bg-stone-100 dark:bg-velvetLight border border-stone-200 dark:border-white/10" data-dia="4">
                <span class="nombre-dia text-stone-400 block text-[10px] uppercase tracking-wider font-semibold">Jueves</span>
                <span class="text-stone-900 dark:text-stone-100 font-medium mt-0.5 block text-[11px]">8:00 AM - 7:00 PM</span>
              </div>
              <div class="dia-horario p-2 rounded-xl bg-stone-100 dark:bg-velvetLight border border-stone-200 dark:border-white/10" data-dia="5">
                <span class="nombre-dia text-stone-400 block text-[10px] uppercase tracking-wider font-semibold">Viernes</span>
                <span class="text-stone-900 dark:text-stone-100 font-medium mt-0.5 block text-[11px]">8:00 AM - 7:00 PM</span>
              </div>
              <div class="dia-horario p-2 rounded-xl bg-stone-100 dark:bg-velvetLight border border-stone-200 dark:border-white/10" data-dia="6">
                <span class="nombre-dia text-stone-400 block text-[10px] uppercase tracking-wider font-semibold">Sábado</span>
                <span class="text-stone-900 dark:text-stone-100 font-medium mt-0.5 block text-[11px]">8:00 AM - 7:00 PM</span>
              </div>
              <div class="dia-horario p-2 rounded-xl bg-stone-100 dark:bg-velvetLight border border-stone-200 dark:border-white/10 sm:col-span-2" data-dia="0">
                <span class="nombre-dia text-stone-400 block text-[10px] uppercase tracking-wider font-semibold">Domingo</span>
                <span class="text-stone-900 dark:text-stone-100 font-medium mt-0.5 block text-[11px]">8:00 AM - 7:00 PM</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- COMPONENTE: REDES SOCIALES ISOMÉTRICAS 3D -->
      <div class="bg-white dark:bg-velvet border border-stone-200 dark:border-gold/25 rounded-3xl p-6 sm:p-8 shadow-xl text-center">
        <span class="text-[10px] uppercase tracking-[0.25em] text-gold font-bold block mb-1">Comunidad Oficial</span>
        <h3 class="font-serif text-xl sm:text-2xl font-bold text-stone-900 dark:text-stone-100">Síguenos &amp; Conecta</h3>
        <p class="text-xs sm:text-sm text-stone-500 dark:text-stone-400 max-w-md mx-auto mt-1">
          Toca cualquiera de nuestras redes 3D para seguirnos o consultar vía WhatsApp.
        </p>

        <div class="social-iso-wrapper">
          <ul class="social-iso-list" id="lista-redes-iso">
            <!-- Facebook -->
            <li class="item-facebook" onclick="navegarRedSocial('https://www.facebook.com/share/19W42yGAeV/', this)" title="Facebook Oficial">
              <span></span><span></span><span></span><span></span>
              <span class="fa-brands fa-facebook-f"></span>
            </li>

            <!-- Instagram -->
            <li class="item-instagram" onclick="navegarRedSocial('https://www.instagram.com/perfumeriagaragon?stkn=MWNyeG44aXNweXFuMw==', this)" title="Instagram Oficial">
              <span></span><span></span><span></span><span></span>
              <span class="fa-brands fa-instagram"></span>
            </li>

            <!-- TikTok -->
            <li class="item-tiktok" onclick="navegarRedSocial('https://www.tiktok.com/@perfumeria_garagon?_r=1&_t=ZS-99iABLA2iVo', this)" title="TikTok Oficial">
              <span></span><span></span><span></span><span></span>
              <span class="fa-brands fa-tiktok"></span>
            </li>

            <!-- WhatsApp Oficial -->
            <li class="item-whatsapp" onclick="navegarRedSocial('https://wa.me/<?= $whatsapp_tienda; ?>?text=Hola%20Perfumer%C3%ADa%20Garagon,%20deseo%20m%C3%A1s%20informaci%C3%B3n', this)" title="WhatsApp Oficial">
              <span></span><span></span><span></span><span></span>
              <span class="fa-brands fa-whatsapp"></span>
            </li>
          </ul>
        </div>
      </div>


      <!-- COMPONENTE: PREGUNTAS FRECUENTES (FAQ) -->
      <div class="bg-white dark:bg-velvet border border-stone-200 dark:border-gold/25 rounded-3xl p-6 sm:p-8 shadow-xl">
        <div class="text-center mb-6">
          <span class="text-[10px] uppercase tracking-[0.25em] text-gold font-bold block mb-1">Dudas Comunes</span>
          <h3 class="font-serif text-xl sm:text-2xl font-bold text-stone-900 dark:text-stone-100">Preguntas &amp; Respuestas</h3>
        </div>

        <div class="space-y-3">
          <details class="group bg-stone-50 dark:bg-velvetLight border border-stone-200 dark:border-white/10 rounded-2xl p-4 transition-colors hover:border-gold/50">
            <summary class="text-xs sm:text-sm font-bold text-stone-900 dark:text-stone-100 cursor-pointer list-none flex items-center justify-between">
              <span>¿Todas las fragancias son 100% originales?</span>
              <span class="material-symbols-outlined text-gold group-open:rotate-180 transition-transform">expand_more</span>
            </summary>
            <p class="text-xs text-stone-500 dark:text-stone-400 mt-2.5 font-light leading-relaxed">
              Sí. En Perfumería Garagon únicamente comercializamos fragancias 100% originales en sus empaques sellados de fábrica y con códigos de lote verificables ante distribuidores autorizados.
            </p>
          </details>

          <details class="group bg-stone-50 dark:bg-velvetLight border border-stone-200 dark:border-white/10 rounded-2xl p-4 transition-colors hover:border-gold/50">
            <summary class="text-xs sm:text-sm font-bold text-stone-900 dark:text-stone-100 cursor-pointer list-none flex items-center justify-between">
              <span>¿Realizan entregas y envíos nacionales?</span>
              <span class="material-symbols-outlined text-gold group-open:rotate-180 transition-transform">expand_more</span>
            </summary>
            <p class="text-xs text-stone-500 dark:text-stone-400 mt-2.5 font-light leading-relaxed">
              Sí, coordinamos entregas inmediatas vía delivery en Managua y envíos seguros a todos los departamentos de Nicaragua mediante agencias de transporte con número de seguimiento.
            </p>
          </details>

          <details class="group bg-stone-50 dark:bg-velvetLight border border-stone-200 dark:border-white/10 rounded-2xl p-4 transition-colors hover:border-gold/50">
            <summary class="text-xs sm:text-sm font-bold text-stone-900 dark:text-stone-100 cursor-pointer list-none flex items-center justify-between">
              <span>¿Cómo puedo confirmar o consultar un pedido?</span>
              <span class="material-symbols-outlined text-gold group-open:rotate-180 transition-transform">expand_more</span>
            </summary>
            <p class="text-xs text-stone-500 dark:text-stone-400 mt-2.5 font-light leading-relaxed">
              Puedes armar tu pedido en el carrito de compras y tocar "ENVIAR PEDIDO A WHATSAPP", o escribirnos directamente a nuestro WhatsApp Oficial (+505 8938-5359) para atención directa y cotización personalizada.
            </p>
          </details>
        </div>
      </div>

    </section>

  </main>

  <!-- ====================================================================== -->
  <!-- MENÚ INFERIOR ESTILO APP MÓVIL ALIEXPRESS (SOLO PRODUCTOS Y CONTACTOS) -->
  <!-- ====================================================================== -->
  <nav
    aria-label="Menú principal inferior"
    class="fixed bottom-0 inset-x-0 z-50 bg-white/95 dark:bg-velvet/95 backdrop-blur-lg border-t border-stone-200 dark:border-gold/25 shadow-[0_-8px_25px_rgba(0,0,0,0.35)]"
  >
    <div class="max-w-md mx-auto grid grid-cols-2 h-16 px-4">
      <!-- Pestaña 1: Productos -->
      <button
        type="button"
        id="navTabProductos"
        onclick="cambiarPestana('productos')"
        class="bottom-tab flex flex-col items-center justify-center gap-1 relative text-gold transition cursor-pointer"
      >
        <span class="tab-indicator absolute top-0 w-12 h-0.5 rounded-full bg-gold"></span>
        <div class="tab-icon-wrap px-4 py-1 rounded-full bg-gold/15 flex items-center justify-center transition">
          <i data-lucide="grid" class="w-5 h-5"></i>
        </div>
        <span class="text-[11px] font-extrabold tracking-wide">Productos</span>
      </button>

      <!-- Pestaña 2: Contactos -->
      <button
        type="button"
        id="navTabContactos"
        onclick="cambiarPestana('contactos')"
        class="bottom-tab flex flex-col items-center justify-center gap-1 relative text-stone-400 transition cursor-pointer"
      >
        <span class="tab-indicator absolute top-0 w-12 h-0.5 rounded-full bg-transparent"></span>
        <div class="tab-icon-wrap px-4 py-1 rounded-full flex items-center justify-center transition">
          <i data-lucide="headset" class="w-5 h-5"></i>
        </div>
        <span class="text-[11px] font-extrabold tracking-wide">Contactos</span>
      </button>
    </div>
  </nav>

  <!-- ====================================================================== -->
  <!-- OVERLAY DE FONDO (DRAWER Y MODALES)                                    -->
  <!-- ====================================================================== -->
  <div id="overlay" hidden onclick="cerrarTodo()" class="fixed inset-0 bg-black/75 backdrop-blur-xs z-50"></div>

  <!-- ====================================================================== -->
  <!-- PANEL LATERAL DEL CARRITO / BOLSA DE COMPRAS                           -->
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
      <!-- Items generados dinámicamente por JavaScript -->
    </div>

    <div class="p-4 sm:p-5 border-t border-stone-200 dark:border-white/10 bg-stone-50 dark:bg-obsidian/80 space-y-3">
      <div class="space-y-1.5 text-sm">
        <div class="flex justify-between text-stone-500 dark:text-stone-400">
          <span>Subtotal</span>
          <span id="cartSubtotal" class="font-bold text-stone-800 dark:text-stone-200">$0.00</span>
        </div>
        <div class="flex justify-between items-center text-xs sm:text-sm text-stone-500 dark:text-stone-400">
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
        id="clearCartBtn"
        onclick="vaciarCarritoCompleto()"
        class="w-full py-1.5 text-xs font-semibold text-stone-400 hover:text-aliRed transition cursor-pointer"
      >
        Vaciar carrito
      </button>
    </div>
  </aside>

  <!-- ====================================================================== -->
  <!-- CONTENEDOR TOASTS FLOTANTES                                            -->
  <!-- ====================================================================== -->
  <div id="toastContainer" aria-live="polite" class="fixed top-20 right-4 z-[90] flex flex-col gap-2"></div>

  <!-- ====================================================================== -->
  <!-- CONTROLADORES JAVASCRIPT INTEGRADOS                                    -->
  <!-- ====================================================================== -->
  <script>
    // Datos globales inyectados desde PHP
    const TASA_CAMBIO = <?= floatval($tasa_cambio); ?>;
    const WHATSAPP_TIENDA = "<?= htmlspecialchars($whatsapp_tienda); ?>";
    window.PRODUCTOS_DATA = <?= json_encode($lista_productos); ?>;
    window.PRODUCTOS_MAP = {};
    window.PRODUCTOS_DATA.forEach(p => {
      window.PRODUCTOS_MAP[p.id] = p;
    });

    let carrito = JSON.parse(localStorage.getItem('garagon_aura_cart')) || [];
    let categoriaActiva = 'todos';

    // 1. GESTIÓN DE TEMA (CLARO / OSCURO)
    function aplicarTema(modo) {
      const html = document.documentElement;
      const icon = document.getElementById('themeIcon');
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

    function toggleModoOscuro() {
      const esOscuro = document.documentElement.classList.contains('dark');
      aplicarTema(esOscuro ? 'light' : 'dark');
    }

    // 2. GESTIÓN DE PESTAÑAS (PRODUCTOS / CONTACTOS)
    function cambiarPestana(tab) {
      const vProd = document.getElementById('viewProductos');
      const vCont = document.getElementById('viewContactos');
      const controls = document.getElementById('catalogHeaderControls');
      const tabP = document.getElementById('navTabProductos');
      const tabC = document.getElementById('navTabContactos');

      if (tab === 'contactos') {
        vProd.hidden = true;
        vCont.hidden = false;
        controls.classList.add('hidden');

        tabC.classList.add('text-gold');
        tabC.classList.remove('text-stone-400');
        tabC.querySelector('.tab-indicator').classList.remove('bg-transparent');
        tabC.querySelector('.tab-indicator').classList.add('bg-gold');
        tabC.querySelector('.tab-icon-wrap').classList.add('bg-gold/15');

        tabP.classList.remove('text-gold');
        tabP.classList.add('text-stone-400');
        tabP.querySelector('.tab-indicator').classList.add('bg-transparent');
        tabP.querySelector('.tab-indicator').classList.remove('bg-gold');
        tabP.querySelector('.tab-icon-wrap').classList.remove('bg-gold/15');

        window.scrollTo({ top: 0, behavior: 'smooth' });
      } else {
        vProd.hidden = false;
        vCont.hidden = true;
        controls.classList.remove('hidden');

        tabP.classList.add('text-gold');
        tabP.classList.remove('text-stone-400');
        tabP.querySelector('.tab-indicator').classList.remove('bg-transparent');
        tabP.querySelector('.tab-indicator').classList.add('bg-gold');
        tabP.querySelector('.tab-icon-wrap').classList.add('bg-gold/15');

        tabC.classList.remove('text-gold');
        tabC.classList.add('text-stone-400');
        tabC.querySelector('.tab-indicator').classList.add('bg-transparent');
        tabC.querySelector('.tab-indicator').classList.remove('bg-gold');
        tabC.querySelector('.tab-icon-wrap').classList.remove('bg-gold/15');

        window.scrollTo({ top: 0, behavior: 'smooth' });
      }

      // Precarga instantánea en segundo plano de productos al pasar cursor o tocar en móvil
      const prefetchedLinks = new Set();
      const prefetchProduct = (prodId) => {
        if (!prodId || prefetchedLinks.has(prodId)) return;
        prefetchedLinks.add(prodId);
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.as = 'document';
        link.href = 'producto?id=' + prodId;
        document.head.appendChild(link);
      };

      document.querySelectorAll('.producto-card').forEach(card => {
        const id = card.dataset.id;
        card.addEventListener('pointerenter', () => prefetchProduct(id), { passive: true, once: true });
        card.addEventListener('touchstart', () => prefetchProduct(id), { passive: true, once: true });
      });

      if (window.lucide) lucide.createIcons();
    }

    // 3. FILTRADO DE PRODUCTOS EN VIVO
    function seleccionarCategoriaPill(cat, btn) {
      categoriaActiva = cat;
      document.querySelectorAll('.cat-pill').forEach(b => {
        b.className = 'cat-pill shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold transition bg-stone-100 dark:bg-white/5 border border-stone-200 dark:border-gold/20 text-stone-500 dark:text-stone-400 hover:border-gold hover:text-gold cursor-pointer';
      });
      btn.className = 'cat-pill shrink-0 px-3.5 py-1.5 rounded-full text-xs font-bold transition bg-gradient-to-r from-gold to-amber-500 text-obsidian shadow-md shadow-gold/25 cursor-pointer';
      filtrarProductosEnVivo();
    }

    function filtrarProductosEnVivo() {
      const q = (document.getElementById('searchInput')?.value || '').toLowerCase().trim();
      const sortVal = document.getElementById('sortSelect')?.value || 'featured';
      const cards = Array.from(document.querySelectorAll('.producto-card'));
      const emptyState = document.getElementById('emptyCatalogState');

      let visibles = 0;

      cards.forEach(card => {
        const cat = card.getAttribute('data-categoria') || '';
        const searchBlob = card.getAttribute('data-search') || '';
        const esPromo = card.getAttribute('data-promo') === '1';

        let coincideCat = (categoriaActiva === 'todos');
        if (categoriaActiva === 'ofertas') coincideCat = esPromo;
        else if (categoriaActiva !== 'todos') coincideCat = (cat === categoriaActiva);

        const coincideSearch = (q === '' || searchBlob.includes(q));

        if (coincideCat && coincideSearch) {
          card.classList.remove('hidden');
          visibles++;
        } else {
          card.classList.add('hidden');
        }
      });

      // Ordenar los elementos visibles dentro del grid
      const grid = document.getElementById('productsGrid');
      if (grid) {
        cards.sort((a, b) => {
          const precioA = parseFloat(a.getAttribute('data-precio') || 0);
          const precioB = parseFloat(b.getAttribute('data-precio') || 0);
          const idA = parseInt(a.getAttribute('data-id') || 0, 10);
          const idB = parseInt(b.getAttribute('data-id') || 0, 10);

          if (sortVal === 'price-asc') return precioA - precioB;
          if (sortVal === 'price-desc') return precioB - precioA;
          return idB - idA;
        });
        cards.forEach(card => grid.appendChild(card));
      }

      if (emptyState) {
        if (visibles === 0) {
          emptyState.classList.remove('hidden');
          emptyState.classList.add('flex');
        } else {
          emptyState.classList.add('hidden');
          emptyState.classList.remove('flex');
        }
      }
    }

    function resetearFiltrosCatalogo() {
      const search = document.getElementById('searchInput');
      if (search) search.value = '';
      const primerPill = document.querySelector('.cat-pill[data-category="todos"]');
      if (primerPill) seleccionarCategoriaPill('todos', primerPill);
      filtrarProductosEnVivo();
    }

    // 4. CARRITO DE COMPRAS & STORAGE
    function guardarCarrito() {
      localStorage.setItem('garagon_aura_cart', JSON.stringify(carrito));
      renderizarCarrito();
    }

    function agregarProductoDirecto(prodId) {
      const p = window.PRODUCTOS_MAP[prodId];
      if (!p) return;

      // Si el producto no tiene existencias
      if (parseInt(p.stock_actual || 0) <= 0) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Producto Agotado',
            text: `Lo sentimos, "${p.nombre}" no cuenta con existencias disponibles en este momento.`,
            confirmButtonColor: '#e5b84b'
          });
        } else {
          mostrarToast('Producto agotado', 'error');
        }
        return;
      }

      // Si tiene variantes, redirigir a la página completa para que elija tamaño y color
      if (p.variantes && p.variantes.length > 0) {
        window.location.href = 'producto?id=' + prodId;
        return;
      }

      agregarItemAlCarrito({
        uid: `prod_${p.id}`,
        id: p.id,
        variante_id: null,
        nombre: p.nombre,
        presentacion: 'Frasco Principal',
        sku: p.sku || 'S/N',
        precio: p.precio_promo,
        precio_regular: p.precio_venta,
        imagen: p.imagen_url,
        stock: parseInt(p.stock_actual || 0),
        cantidad: 1
      });
    }

    function agregarItemAlCarrito(itemData) {
      const idx = carrito.findIndex(i => i.uid === itemData.uid);
      const stockDisponible = parseInt(itemData.stock || 0);

      if (stockDisponible <= 0) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Producto Agotado',
            text: 'Este artículo no cuenta con existencias disponibles.',
            confirmButtonColor: '#e5b84b'
          });
        }
        return;
      }

      if (idx > -1) {
        if (carrito[idx].cantidad + 1 > stockDisponible) {
          if (typeof Swal !== 'undefined') {
            Swal.fire({
              icon: 'warning',
              title: 'Límite de Stock',
              text: `Solo disponemos de ${stockDisponible} unidad(es) de este producto.`,
              confirmButtonColor: '#e5b84b'
            });
          }
          return;
        }
        carrito[idx].cantidad += 1;
      } else {
        carrito.push(itemData);
      }
      guardarCarrito();
      mostrarToast(`¡${itemData.nombre} añadido a la bolsa!`, 'success');
      abrirCarritoDrawer();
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
        if (carrito[idx].cantidad <= 0) {
          carrito.splice(idx, 1);
        }
        guardarCarrito();
      }
    }

    function eliminarItemCarrito(uid) {
      carrito = carrito.filter(i => i.uid !== uid);
      guardarCarrito();
    }

    function vaciarCarritoCompleto() {
      if (carrito.length === 0) return;
      Swal.fire({
        title: '¿Vaciar tu bolsa de compras?',
        text: 'Se eliminarán todos los perfumes añadidos.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e5b84b',
        cancelButtonColor: '#ff385c',
        confirmButtonText: 'Sí, vaciar',
        cancelButtonText: 'Cancelar'
      }).then((r) => {
        if (r.isConfirmed) {
          carrito = [];
          guardarCarrito();
        }
      });
    }

    function renderizarCarrito() {
      const cont = document.getElementById('cartItemsContainer');
      const badge = document.getElementById('cartCountBadge');
      const subtotalEl = document.getElementById('cartSubtotal');
      const totalEl = document.getElementById('cartTotal');
      const totalCordEl = document.getElementById('cartTotalCordobas');
      const btnCheckout = document.getElementById('checkoutBtn');

      let totalItems = 0;
      let totalDinero = 0;

      carrito.forEach(i => {
        totalItems += i.cantidad;
        totalDinero += (i.precio * i.cantidad);
      });

      if (badge) {
        badge.innerText = totalItems;
        badge.classList.toggle('scale-100', totalItems > 0);
        badge.classList.toggle('scale-0', totalItems === 0);
      }

      if (subtotalEl) subtotalEl.innerText = `$${totalDinero.toFixed(2)}`;
      if (totalEl) totalEl.innerText = `$${totalDinero.toFixed(2)}`;
      if (totalCordEl) totalCordEl.innerText = `Equiv: C$ ${(totalDinero * TASA_CAMBIO).toFixed(2)}`;

      if (btnCheckout) {
        btnCheckout.disabled = (totalItems === 0);
        btnCheckout.classList.toggle('opacity-50', totalItems === 0);
        btnCheckout.classList.toggle('pointer-events-none', totalItems === 0);
      }

      if (!cont) return;

      if (carrito.length === 0) {
        cont.innerHTML = `
          <div class="text-center py-16 px-4 flex flex-col items-center justify-center gap-2.5">
            <div class="w-14 h-14 rounded-full bg-gold/15 text-gold flex items-center justify-center">
              <i data-lucide="shopping-bag" class="w-7 h-7"></i>
            </div>
            <h4 class="font-bold text-sm text-stone-800 dark:text-stone-200">Tu bolsa de compras está vacía</h4>
            <p class="text-xs text-stone-500 max-w-xs">Explora nuestras fragancias árabes y de diseñador y agrega tus favoritas.</p>
          </div>
        `;
        if (window.lucide) lucide.createIcons();
        return;
      }

      let html = '';
      carrito.forEach(item => {
        const itemSubtotal = item.precio * item.cantidad;
        html += `
          <div class="flex items-center gap-3 p-3 rounded-2xl bg-stone-50 dark:bg-velvetLight border border-stone-200 dark:border-white/10 shadow-xs">
            <div class="w-14 h-14 rounded-xl bg-white dark:bg-obsidian border border-stone-200 dark:border-white/10 overflow-hidden flex items-center justify-center shrink-0 p-1">
              ${item.imagen
                ? `<img src="${item.imagen}" alt="${item.nombre}" class="w-full h-full object-contain">`
                : `<i data-lucide="sparkles" class="w-6 h-6 text-gold/40"></i>`
              }
            </div>

            <div class="flex-1 min-w-0">
              <h4 class="font-bold text-xs text-stone-900 dark:text-stone-100 truncate" title="${item.nombre}">${item.nombre}</h4>
              <p class="text-[10px] text-stone-400 mt-0.5">${item.presentacion} · SKU: ${item.sku}</p>
              <div class="flex items-center justify-between mt-2">
                <span class="font-extrabold text-xs text-gold">$${itemSubtotal.toFixed(2)}</span>
                <div class="flex items-center gap-1.5 bg-white dark:bg-obsidian border border-stone-200 dark:border-white/10 rounded-lg p-0.5">
                  <button type="button" onclick="cambiarCantidadItem('${item.uid}', -1)" class="w-6 h-6 flex items-center justify-center text-xs font-bold text-stone-500 hover:text-gold cursor-pointer">-</button>
                  <span class="text-xs font-bold px-1">${item.cantidad}</span>
                  <button type="button" onclick="cambiarCantidadItem('${item.uid}', 1)" class="w-6 h-6 flex items-center justify-center text-xs font-bold text-stone-500 hover:text-gold cursor-pointer">+</button>
                </div>
              </div>
            </div>

            <button type="button" onclick="eliminarItemCarrito('${item.uid}')" title="Quitar item" class="w-7 h-7 rounded-lg text-stone-400 hover:text-aliRed flex items-center justify-center cursor-pointer transition">
              <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
          </div>
        `;
      });

      cont.innerHTML = html;
      // Precarga instantánea en segundo plano de productos al pasar cursor o tocar en móvil
      const prefetchedLinks = new Set();
      const prefetchProduct = (prodId) => {
        if (!prodId || prefetchedLinks.has(prodId)) return;
        prefetchedLinks.add(prodId);
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.as = 'document';
        link.href = 'producto?id=' + prodId;
        document.head.appendChild(link);
      };

      document.querySelectorAll('.producto-card').forEach(card => {
        const id = card.dataset.id;
        card.addEventListener('pointerenter', () => prefetchProduct(id), { passive: true, once: true });
        card.addEventListener('touchstart', () => prefetchProduct(id), { passive: true, once: true });
      });

      if (window.lucide) lucide.createIcons();
    }

    function abrirCarritoDrawer() {
      const drawer = document.getElementById('cartDrawer');
      const overlay = document.getElementById('overlay');
      if (drawer) drawer.classList.remove('translate-x-full');
      if (overlay) overlay.hidden = false;
      renderizarCarrito();
    }

    function cerrarCarritoDrawer() {
      const drawer = document.getElementById('cartDrawer');
      const overlay = document.getElementById('overlay');
      if (drawer) drawer.classList.add('translate-x-full');
      if (overlay) overlay.hidden = true;
    }

    // 5. NAVEGACIÓN A DETALLE DE PRODUCTO
    function abrirModalDetalleProducto(prodId) {
      window.location.href = 'producto?id=' + prodId;
    }

    // 6. ENVIAR PEDIDO POR WHATSAPP DIRECTO (SIN MODAL DE ENTREGA)
    function enviarPedidoWhatsAppDirecto() {
      if (carrito.length === 0) {
        mostrarToast('Tu bolsa de compras está vacía', 'info');
        return;
      }

      // Validar si algún producto en el carrito está agotado
      const itemAgotado = carrito.find(i => typeof i.stock !== 'undefined' && parseInt(i.stock) <= 0);
      if (itemAgotado) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'error',
            title: 'Producto Agotado en la Bolsa',
            text: `El artículo "${itemAgotado.nombre} (${itemAgotado.presentacion})" no cuenta con existencias. Elimínalo del carrito para continuar.`,
            confirmButtonColor: '#e5b84b'
          });
        } else {
          mostrarToast(`"${itemAgotado.nombre}" está agotado.`, 'error');
        }
        return;
      }

      let totalDinero = 0;
      let lineas = [];

      carrito.forEach((i, idx) => {
        const sub = i.precio * i.cantidad;
        totalDinero += sub;
        lineas.push(
          `*${idx + 1}. ${i.nombre}*\n` +
          `   • Presentación: ${i.presentacion}\n` +
          `   • SKU: ${i.sku}\n` +
          `   • Cantidad: ${i.cantidad} frasco(s)\n` +
          `   • Precio Unitario: $${i.precio.toFixed(2)} USD\n` +
          `   • Subtotal: $${sub.toFixed(2)} USD`
        );
      });

      const totalCord = totalDinero * TASA_CAMBIO;

      let msg = `✨ *NUEVO PEDIDO DE PERFUMES — GARAGON* ✨\n\n`;
      msg += `👋 *Hola, deseo adquirir los siguientes perfumes de la tienda web:*\n\n`;
      msg += `🛍️ *DETALLE DE FRAGANCIAS:*\n${lineas.join('\n\n')}\n\n`;
      msg += `💰 *TOTAL A PAGAR: $${totalDinero.toFixed(2)} USD* (C$ ${totalCord.toFixed(2)} NIO)\n`;
      msg += `🚚 *Envío Delivery:* Gratis a puntos céntricos en Managua\n\n`;
      msg += `_Quedo a la espera de su respuesta para acordar los datos de entrega y el método de pago. ¡Muchas gracias!_`;

      const url = `https://wa.me/${WHATSAPP_TIENDA}?text=${encodeURIComponent(msg)}`;
      window.open(url, '_blank');

      cerrarCarritoDrawer();
      carrito = [];
      guardarCarrito();

      Swal.fire({
        icon: 'success',
        title: '¡Pedido Enviado!',
        text: 'Tu pedido se ha enviado a nuestro WhatsApp oficial (+505 8938 5359). Te atenderemos de inmediato.',
        confirmButtonColor: '#e5b84b'
      });
    }

    // 7. MENSAJE RÁPIDO DE CONTACTO POR WHATSAPP
    function enviarMensajeRapidoWhatsApp(e) {
      e.preventDefault();
      const nombre = document.getElementById('contactName').value.trim();
      const pref = document.getElementById('contactPref').value;
      const msgUser = document.getElementById('contactMessage').value.trim();

      let msg = `👋 *CONSULTA DESDE LA TIENDA WEB*\n\n`;
      msg += `👤 *Nombre:* ${nombre}\n`;
      msg += `📌 *Asunto:* ${pref}\n`;
      msg += `💬 *Mensaje:* ${msgUser}\n`;

      window.open(`https://wa.me/${WHATSAPP_TIENDA}?text=${encodeURIComponent(msg)}`, '_blank');
      document.getElementById('contactMessage').value = '';
    }

    // 8. REDES SOCIALES 3D ISOMÉTRICAS
    function navegarRedSocial(url, elemento) {
      const esTouch = window.matchMedia('(hover: none)').matches || ('ontouchstart' in window);
      if (esTouch) {
        elemento.classList.add('is-touched');
        setTimeout(() => {
          window.open(url, '_blank');
          elemento.classList.remove('is-touched');
        }, 280);
      } else {
        window.open(url, '_blank');
      }
    }

    // 9. TOASTS
    function mostrarToast(mensaje, tipo = 'info') {
      const cont = document.getElementById('toastContainer');
      if (!cont) return;

      const toast = document.createElement('div');
      toast.className = 'px-4 py-3 rounded-2xl bg-white dark:bg-velvet border border-gold/50 text-stone-900 dark:text-stone-100 shadow-xl text-xs font-bold flex items-center gap-2.5 transition-all duration-300 transform translate-x-10 opacity-0';
      toast.innerHTML = `
        <span class="w-2 h-2 rounded-full ${tipo === 'success' ? 'bg-emerald-400' : 'bg-gold'} animate-ping"></span>
        <span>${mensaje}</span>
      `;
      cont.appendChild(toast);

      setTimeout(() => {
        toast.classList.remove('translate-x-10', 'opacity-0');
      }, 10);

      setTimeout(() => {
        toast.classList.add('translate-x-10', 'opacity-0');
        setTimeout(() => toast.remove(), 300);
      }, 2500);
    }

    function cerrarTodo() {
      cerrarCarritoDrawer();
    }

    // 11. INICIALIZACIÓN
    document.addEventListener('DOMContentLoaded', () => {
      // Tema guardado o oscuro por defecto
      const temaGuardado = localStorage.getItem('garagon_theme') || 'dark';
      aplicarTema(temaGuardado);

      // Resaltar día actual en horarios
      const hoy = new Date().getDay(); // 0 = Domingo, 1 = Lunes, ...
      document.querySelectorAll('.dia-horario').forEach(card => {
        const dia = parseInt(card.getAttribute('data-dia'), 10);
        const spanNombre = card.querySelector('.nombre-dia');
        if (dia === hoy) {
          card.classList.remove('bg-stone-100', 'dark:bg-velvetLight', 'border-stone-200', 'dark:border-white/10');
          card.classList.add('bg-gold/15', 'border-gold', 'shadow-md', 'shadow-gold/10');
          if (spanNombre) {
            spanNombre.classList.remove('text-stone-400');
            spanNombre.classList.add('text-gold', 'font-bold');
            spanNombre.innerText = spanNombre.innerText + ' (Abierto hoy)';
          }
        }
      });

      // Renderizar carrito inicial
      renderizarCarrito();

      // Pestaña inicial según URL
      const tabInit = "<?= $tab_inicial; ?>";
      cambiarPestana(tabInit);

      // Precarga instantánea en segundo plano de productos al pasar cursor o tocar en móvil
      const prefetchedLinks = new Set();
      const prefetchProduct = (prodId) => {
        if (!prodId || prefetchedLinks.has(prodId)) return;
        prefetchedLinks.add(prodId);
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.as = 'document';
        link.href = 'producto?id=' + prodId;
        document.head.appendChild(link);
      };

      document.querySelectorAll('.producto-card').forEach(card => {
        const id = card.dataset.id;
        card.addEventListener('pointerenter', () => prefetchProduct(id), { passive: true, once: true });
        card.addEventListener('touchstart', () => prefetchProduct(id), { passive: true, once: true });
      });

      if (window.lucide) lucide.createIcons();
    });
  </script>
</body>
</html>
