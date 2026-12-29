<?php
header('Content-Type: text/html; charset=UTF-8');
// ============================================================================
// PERFUMERÍA GARAGON — CATÁLOGO COMPLETO POR CATEGORÍAS
// Diseño Editorial de Lujo 100% Responsivo con Header Idéntico y Navegación
// ============================================================================

// Conexión a la base de datos
include __DIR__ . '/../../config/conexion.php';

// Zona Horaria Local & Configuración
date_default_timezone_set('America/Managua');
$moneda = 'C$';
$tasa_cambio = 36.65;
$whatsapp_tienda = "50589385359"; // WhatsApp Oficial

// Cargar configuración de la tienda web (si existe)
$config_web = [];
if (isset($conn) && !$conn->connect_error) {
    $res_cfg = $conn->query("SELECT * FROM configuracion_web WHERE id = 1");
    $config_web = ($res_cfg && $res_cfg->num_rows > 0) ? $res_cfg->fetch_assoc() : [];
}

$nombre_tienda_web = !empty($config_web['nombre_tienda']) ? $config_web['nombre_tienda'] : 'Perfumería Garagon';
$slogan_web = !empty($config_web['slogan']) ? $config_web['slogan'] : '';
$logo_url_web = !empty($config_web['logo_url']) ? BASE_PATH . '/' . ltrim($config_web['logo_url'], '/') : BASE_PATH . '/assets/img/logo_GG_transparente.png';
$whatsapp_tienda = !empty($config_web['whatsapp']) ? preg_replace('/[^0-9]/', '', $config_web['whatsapp']) : $whatsapp_tienda;
$telefono_tienda = !empty($config_web['telefono']) ? $config_web['telefono'] : '+505 8938-5359';
$direccion_tienda = !empty($config_web['direccion']) ? $config_web['direccion'] : '11 Western Haven Gicot 011 · Managua, Nicaragua';
$correo_tienda = !empty($config_web['correo']) ? $config_web['correo'] : 'info@glance.com';
$horario_tienda = !empty($config_web['horario']) ? $config_web['horario'] : 'Atención continua en línea 24/7';
$horario_tienda = str_replace(['Atenci?n', 'l?nea', 'Atencin', 'lnea'], ['Atención', 'línea', 'Atención', 'línea'], $horario_tienda);
$instagram_tienda = !empty($config_web['instagram']) ? $config_web['instagram'] : 'https://www.instagram.com/perfumeriagaragon?stkn=MWNyeG44aXNweXFuMw==';
$facebook_tienda = !empty($config_web['facebook']) ? $config_web['facebook'] : 'https://www.facebook.com/share/19W42yGAeV/';
$tiktok_tienda = !empty($config_web['tiktok']) ? $config_web['tiktok'] : 'https://www.tiktok.com/@perfumeria_garagon?_r=1&_t=ZS-99iABLA2iVo';

$categorias_ocultas_web = !empty($config_web['categorias_ocultas']) ? json_decode($config_web['categorias_ocultas'], true) : [];
if (!is_array($categorias_ocultas_web)) $categorias_ocultas_web = [];

$productos_ocultos_web = !empty($config_web['productos_ocultos']) ? json_decode($config_web['productos_ocultos'], true) : [];
if (!is_array($productos_ocultos_web)) $productos_ocultos_web = [];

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
    return BASE_PATH . '/' . implode('/', $partesEncoded);
}

// 1. Promociones activas vigentes
require_once __DIR__ . '/includes/promos_regalias_web.php';
$regaliasWebData       = obtenerPromosRegaliasWeb($conn, 'resolverUrlImagen');
$promos_regalia_web    = $regaliasWebData['promos'];
$promos_regalia_por_id = $regaliasWebData['por_producto'];
$hay_promos_regalia    = !empty($promos_regalia_web);

$promos_activas = [];
$now = date('Y-m-d H:i:s');
if (isset($conn) && !$conn->connect_error) {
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
}

// 2. Variantes activas con stock disponible agrupadas por producto
$variantes_por_producto = [];
if (isset($conn) && !$conn->connect_error) {
    $sql_v = "SELECT * FROM variantes_producto WHERE activo = 1 AND COALESCE(stock_actual, 0) > 0 ORDER BY precio_venta ASC";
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
                    $descuento_badge_v = '-C$' . number_format($val, 2);
                }
            }
            $v['tiene_promo'] = $tiene_promo_var;
            $v['precio_promo'] = $precio_promo_v;
            $v['descuento_badge'] = $descuento_badge_v;
            $v['precio_mayorista'] = !empty($v['precio_mayorista']) ? floatval($v['precio_mayorista']) : 0;
            $variantes_por_producto[$v['producto_id']][] = $v;
        }
    }
}

// 3. Obtener productos activos de la base de datos
$lista_productos = [];
if (isset($conn) && !$conn->connect_error) {
    $sql_prod = "SELECT p.*, c.nombre AS categoria_nombre, m.nombre AS marca_nombre 
                 FROM productos p 
                 LEFT JOIN categorias c ON p.categoria_id = c.id 
                 LEFT JOIN marcas m ON p.marca_id = m.id 
                 WHERE p.activo = 1
                   AND p.precio_venta > 0
                   AND (
                       COALESCE(p.stock_actual, 0) > 0
                       OR EXISTS (
                           SELECT 1 FROM variantes_producto vp
                           WHERE vp.producto_id = p.id
                             AND vp.activo = 1
                             AND COALESCE(vp.stock_actual, 0) > 0
                       )
                   )";
    if (!empty($productos_ocultos_web)) {
        $ids_ocultos_str = implode(',', array_map('intval', $productos_ocultos_web));
        $sql_prod .= " AND p.id NOT IN ($ids_ocultos_str)";
    }
    if (!empty($categorias_ocultas_web)) {
        $cats_ocultas_str = implode(',', array_map('intval', $categorias_ocultas_web));
        $sql_prod .= " AND (p.categoria_id IS NULL OR p.categoria_id NOT IN ($cats_ocultas_str))";
    }
    $sql_prod .= " ORDER BY p.id ASC";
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
                    $descuento_badge = '-C$' . number_format($val, 2);
                }
            }

            $p['precio_venta'] = $precio;
            $p['precio_promo'] = $precio_promo;
            $p['precio_mayorista'] = !empty($p['precio_mayorista']) ? floatval($p['precio_mayorista']) : 0;
            $p['tiene_promo'] = $tiene_promo;
            $p['descuento_badge'] = $descuento_badge;
            $p['imagen_url'] = resolverUrlImagen($p['imagen_url']);
            $p['variantes'] = $variantes_por_producto[$p['id']] ?? [];

            $generoDb = !empty($p['genero']) ? $p['genero'] : 'Mujer';
            $tipoDb = !empty($p['tipo']) ? $p['tipo'] : 'Perfume';
            $catTexto = strtolower(($p['categoria_nombre'] ?? '') . ' ' . $p['nombre']);

            $es_set = ($tipoDb === 'Set' || strpos($catTexto, 'set') !== false || strpos($catTexto, 'kit') !== false || strpos($catTexto, 'regalo') !== false || strpos($catTexto, 'coffret') !== false);
            $p['es_set'] = $es_set;
            $p['genero'] = $generoDb;
            $p['tipo'] = $tipoDb;

            // Rango de precio si tiene variantes
            if (!empty($p['variantes'])) {
                $preciosVar = array_column($p['variantes'], 'precio_promo');
                $minP = min($preciosVar);
                $maxP = max($preciosVar);
                if ($minP != $maxP) {
                    $p['precio_display'] = 'C$ ' . number_format($minP, 2) . ' – C$ ' . number_format($maxP, 2);
                } else {
                    $p['precio_display'] = 'C$ ' . number_format($minP, 2);
                }

                // Rango de precio mayorista
                $preciosMayorVar = array_filter(array_column($p['variantes'], 'precio_mayorista'), fn($x) => floatval($x) > 0);
                if (!empty($preciosMayorVar)) {
                    $minM = min($preciosMayorVar);
                    $maxM = max($preciosMayorVar);
                    if ($minM != $maxM) {
                        $p['precio_mayorista_display'] = 'C$ ' . number_format($minM, 2) . ' – C$ ' . number_format($maxM, 2);
                    } else {
                        $p['precio_mayorista_display'] = 'C$ ' . number_format($minM, 2);
                    }
                } else {
                    $p['precio_mayorista_display'] = ($p['precio_mayorista'] > 0) ? ('C$ ' . number_format($p['precio_mayorista'], 2)) : '';
                }
            } else {
                $p['precio_display'] = 'C$ ' . number_format($precio_promo, 2);
                $p['precio_mayorista_display'] = ($p['precio_mayorista'] > 0) ? ('C$ ' . number_format($p['precio_mayorista'], 2)) : '';
            }

            // Términos para el buscador en tiempo real del producto base
            $searchTerms = [
                $p['nombre'] ?? '',
                $p['categoria_nombre'] ?? '',
                $p['marca_nombre'] ?? '',
                $p['sku'] ?? '',
                $p['genero'] ?? '',
                $p['tipo'] ?? '',
                $p['descripcion'] ?? ''
            ];

            $p['search_blob'] = mb_strtolower(implode(' ', array_filter($searchTerms)), 'UTF-8');
            $p['promos_regalia'] = $promos_regalia_por_id[intval($p['id'])] ?? [];

            $lista_productos[] = $p;
        }
    }
}

// Marcas disponibles con stock para búsqueda rápida en el buscador
$marcas_disponibles = [];
foreach ($lista_productos as $p) {
    $mNom = trim((string)($p['marca_nombre'] ?? ''));
    if ($mNom === '') continue;
    $mKey = mb_strtolower($mNom, 'UTF-8');
    if (!isset($marcas_disponibles[$mKey])) {
        $marcas_disponibles[$mKey] = ['nombre' => $mNom, 'total' => 0];
    }
    $marcas_disponibles[$mKey]['total']++;
}
uasort($marcas_disponibles, function ($a, $b) {
    if ($b['total'] !== $a['total']) return $b['total'] <=> $a['total'];
    return strcasecmp($a['nombre'], $b['nombre']);
});

// 4. Filtrar productos por categorías reales
$prods_damas_perfumes      = array_values(array_filter($lista_productos, fn($p) => !$p['es_set'] && $p['genero'] === 'Mujer'));
$prods_damas_sets          = array_values(array_filter($lista_productos, fn($p) => $p['es_set'] && $p['genero'] === 'Mujer'));
$prods_caballeros_perfumes = array_values(array_filter($lista_productos, fn($p) => !$p['es_set'] && $p['genero'] === 'Hombre'));
$prods_caballeros_sets     = array_values(array_filter($lista_productos, fn($p) => $p['es_set'] && $p['genero'] === 'Hombre'));
$prods_ninos               = array_values(array_filter($lista_productos, fn($p) => $p['genero'] === 'Niño'));
$prods_ninas               = array_values(array_filter($lista_productos, fn($p) => $p['genero'] === 'Niña'));
$prods_descuentos          = array_values(array_filter($lista_productos, fn($p) => !empty($p['tiene_promo'])));

$hay_ninos      = !empty($prods_ninos);
$hay_ninas      = !empty($prods_ninas);
$hay_descuentos = !empty($prods_descuentos);

// Categoría seleccionada por parámetro URL (damas por defecto)
$cat_raw = strtolower(trim($_GET['categoria'] ?? ($_GET['url'] ?? 'damas')));
if ($cat_raw === 'damas' || $cat_raw === 'women') {
    $categoria_activa = 'damas';
} elseif ($cat_raw === 'caballeros' || $cat_raw === 'men' || $cat_raw === 'hombres') {
    $categoria_activa = 'caballeros';
} elseif ($cat_raw === 'todo' || $cat_raw === 'all' || $cat_raw === 'catalogo') {
    $categoria_activa = 'todo';
} elseif ($cat_raw === 'descuentos' || $cat_raw === 'promociones') {
    $categoria_activa = 'descuentos';
} elseif ($cat_raw === 'regalias' || $cat_raw === 'promos-gratis') {
    $categoria_activa = 'regalias';
} elseif ($cat_raw === 'ninos') {
    $categoria_activa = 'ninos';
} elseif ($cat_raw === 'ninas') {
    $categoria_activa = 'ninas';
} else {
    $categoria_activa = 'damas';
}

$busqueda_inicial = trim($_GET['q'] ?? '');
if ($busqueda_inicial !== '' && empty($_GET['categoria'])) {
    $categoria_activa = 'todo';
}
?>
<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0" />
  <title>Catálogo Completo — <?= htmlspecialchars(ucfirst($categoria_activa)) ?> | <?= htmlspecialchars($nombre_tienda_web) ?></title>

  <!-- Favicon del sistema -->
  <link rel="icon" type="image/png" sizes="192x192" href="<?= BASE_PATH ?>/assets/img/pwa-icon-192.png" />
  <link rel="shortcut icon" type="image/png" href="<?= BASE_PATH ?>/assets/img/pwa-icon-192.png" />
  <link rel="apple-touch-icon" sizes="180x180" href="<?= BASE_PATH ?>/assets/img/apple-touch-icon.png" />

  <!-- Fuentes Tipográficas Editoriales de Lujo -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,opsz,wght@0,6..96,400..700;1,6..96,400..700&family=Cinzel:wght@500;600;700&family=Inter:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" />

  <!-- FontAwesome 6 para Iconos de Redes Sociales -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>

  <!-- Tailwind CSS vía CDN con Configuración Exacta de Colores y Tipografía -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: "class",
      theme: {
        extend: {
          colors: {
            brand: {
              DEFAULT: "#141414",
              text: "#141414",
              muted: "#6b6b6b",
              border: "#e8e8e8",
              soft: "#f5f3f1",
              rose: "#a65d57",
              roseHover: "#8f4d47",
              grayBtn: "#6f6f6f",
              grayBtnHover: "#555555",
              footerLogo: "#5a524d"
            }
          },
          fontFamily: {
            sans: ["-apple-system", "BlinkMacSystemFont", "Plus Jakarta Sans", "Segoe UI", "Roboto", "sans-serif"],
            serif: ["Bodoni Moda", "Cinzel", "serif"]
          },
          letterSpacing: {
            widestPlus: "0.22em",
            editorial: "0.14em",
            card: "0.08em"
          }
        }
      }
    };
  </script>

  <!-- Iconos Lucide -->
  <script src="https://unpkg.com/lucide@latest" defer></script>

  <!-- Estilos Personalizados para Arcos y Scrollbar -->
  <style>
    :root {
      --bg: #ffffff;
      --text: #141414;
      --muted: #6b6b6b;
      --border: #e8e8e8;
      --accent-soft: #f5f3f1;
      --accent-rose: #a65d57;
    }

    [hidden], .is-hidden {
      display: none !important;
    }

    body {
      background-color: var(--bg);
      color: var(--text);
      font-family: -apple-system, BlinkMacSystemFont, "Plus Jakarta Sans", "Segoe UI", Roboto, sans-serif;
      -webkit-font-smoothing: antialiased;
    }

    /* Marco en forma de cilindro redondo suave para los perfumes y sets */
    .product-cylinder {
      position: relative;
      aspect-ratio: 1 / 1.16;
      border-radius: 9999px;
      overflow: hidden;
      background: var(--accent-soft);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 0.5rem;
      margin-bottom: 0.65rem;
      transition: transform 0.35s ease, box-shadow 0.35s ease;
    }
    .product-cylinder:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 24px -6px rgba(0, 0, 0, 0.07);
    }
    .product-cylinder img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      transform: scale(1.08);
      mix-blend-mode: multiply;
      transition: transform 0.5s cubic-bezier(0.2, 0.8, 0.2, 1), opacity 0.32s ease;
      user-select: none;
    }
    .product-cylinder:hover img {
      transform: scale(1.15);
    }

    /* Skeleton Shimmer elegante mientras descargan las fotos de perfumes */
    @keyframes shimmerSweep {
      0%   { background-position: -200% 0; }
      100% { background-position: 200% 0; }
    }
    .product-cylinder.is-loading {
      background: linear-gradient(90deg, #f5f3f1 25%, #ebe6e1 50%, #f5f3f1 75%);
      background-size: 200% 100%;
      animation: shimmerSweep 1.35s ease-in-out infinite;
    }
    .product-cylinder.is-loading img {
      opacity: 0;
    }

    /* Transición suave al cambiar de categoría sin recargar */
    @keyframes catFadeIn {
      from { opacity: 0; transform: translateY(6px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    .cat-section-enter {
      animation: catFadeIn 0.22s ease-out;
    }

    .hide-scrollbar::-webkit-scrollbar { display: none; }
    .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    /* Ocultar la X azul nativa del navegador en inputs de búsqueda (usamos nuestra X gris limpia) */
    input[type="search"]::-webkit-search-cancel-button,
    input[type="search"]::-webkit-search-decoration,
    input[type="search"]::-webkit-search-results-button,
    input[type="search"]::-webkit-search-results-decoration {
      -webkit-appearance: none;
      appearance: none;
      display: none;
    }

    /* Redes sociales horizontales */
    .social-horizontal-wrapper {
      display: flex;
      justify-content: center;
      align-items: center;
      width: 100%;
      padding: 0.75rem 0 1.5rem;
    }
    .social-horizontal-list {
      display: flex;
      flex-direction: row;
      align-items: center;
      justify-content: center;
      gap: 1.1rem;
      margin: 0;
      padding: 0;
      list-style: none;
    }
    .social-horizontal-list li.item-social {
      position: relative;
      cursor: pointer;
      touch-action: manipulation;
      -webkit-tap-highlight-color: transparent;
    }
    .social-icon-box {
      width: 52px;
      height: 52px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 14px;
      background: #191622;
      color: #e5b84b;
      font-size: 22px;
      border: 1px solid rgba(229, 184, 75, 0.25);
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.08);
      transition: all 0.28s cubic-bezier(0.2, 0.9, 0.3, 1.2);
    }
    .social-horizontal-list li.item-social:hover .social-icon-box {
      transform: translateY(-6px) scale(1.06);
      color: #ffffff !important;
    }
    .social-horizontal-list li.item-instagram:hover .social-icon-box {
      background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%, #d6249f 60%, #285AEB 90%) !important;
      border-color: #d6249f;
      box-shadow: 0 10px 22px rgba(214, 36, 159, 0.38);
    }
    .social-horizontal-list li.item-whatsapp:hover .social-icon-box {
      background: #25d366 !important;
      border-color: #25d366;
      box-shadow: 0 10px 22px rgba(37, 211, 102, 0.38);
    }
    .social-horizontal-list li.item-tiktok:hover .social-icon-box {
      background: #000000 !important;
      border-color: #00f2fe;
      color: #00f2fe !important;
      box-shadow: 0 10px 22px rgba(0, 242, 254, 0.3);
    }
    .social-horizontal-list li.item-facebook:hover .social-icon-box {
      background: #1877f2 !important;
      border-color: #1877f2;
      box-shadow: 0 10px 22px rgba(24, 119, 242, 0.38);
    }
  </style>
</head>
<body class="bg-white text-brand min-h-screen flex flex-col selection:bg-brand-rose selection:text-white">

  <!-- ====================================================================== -->
  <!-- HEADER / TOPBAR (IDÉNTICO A LA PÁGINA PRINCIPAL)                        -->
  <!-- ====================================================================== -->
  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-brand-border transition-all">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 sm:h-20 relative flex items-center justify-between">
      
      <!-- Lado Izquierdo: Logo con Perfumería Garagon (visible en móvil y desktop) -->
      <div class="flex items-center gap-3.5 sm:gap-5 z-10">
        <!-- LOGO CON PERFUMERÍA GARAGON A LA IZQUIERDA -->
        <a href="<?= BASE_PATH ?>/" class="flex items-center gap-2 sm:gap-2.5 py-1 group shrink-0" aria-label="Ir al inicio">
          <img
            src="<?= htmlspecialchars($logo_url_web) ?>"
            alt="Logo <?= htmlspecialchars($nombre_tienda_web) ?>"
            class="h-9 sm:h-11 md:h-12 w-auto max-w-[105px] sm:max-w-[150px] object-contain transition-transform duration-200 group-hover:scale-105"
          />
          <span class="font-serif text-xs sm:text-sm xl:text-base font-semibold tracking-editorial uppercase text-brand group-hover:text-brand-rose transition-colors whitespace-nowrap">
            <?= htmlspecialchars($nombre_tienda_web) ?>
          </span>
        </a>
      </div>

      <!-- Lado Derecho: Iconos (Búsqueda y Carrito con Badge) -->
      <div class="flex items-center gap-2.5 sm:gap-5 text-brand z-10">
        <!-- Botón de Búsqueda -->
        <button
          type="button"
          onclick="toggleBuscadorRapido()"
          title="Buscar fragancias"
          aria-label="Buscar"
          class="p-1 hover:text-brand-rose transition cursor-pointer"
        >
          <svg class="w-5 h-5 stroke-current stroke-[2]" viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
          </svg>
        </button>

        <!-- Botón de Carrito de Compras (Bolsa) -->
        <button
          type="button"
          onclick="abrirCarritoDrawer()"
          title="Ver bolsa de compras"
          aria-label="Carrito"
          class="p-1 hover:text-brand-rose transition cursor-pointer relative"
        >
          <svg class="w-5 h-5 stroke-current stroke-[2]" viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round">
            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <path d="M16 10a4 4 0 0 1-8 0"></path>
          </svg>
          <span
            id="cartCountBadge"
            class="absolute -top-1 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-brand-rose text-white text-[10px] font-bold flex items-center justify-center shadow-xs scale-0 transition-transform duration-200"
          >0</span>
        </button>
      </div>

    </div>

    <!-- Barra de búsqueda desplegable instantánea -->
    <div id="searchBarOverlay" class="<?= $busqueda_inicial !== '' ? '' : 'hidden' ?> border-t border-brand-border bg-white px-4 py-3 shadow-inner">
      <form
        onsubmit="event.preventDefault(); filtrarPorTexto(document.getElementById('liveSearchInput').value); document.getElementById('liveSearchInput').blur();"
        class="max-w-2xl mx-auto relative flex items-center gap-2"
      >
        <div class="relative flex-1 flex items-center">
          <input
            type="search"
            id="liveSearchInput"
            value="<?= htmlspecialchars($busqueda_inicial) ?>"
            enterkeyhint="search"
            autocomplete="off"
            oninput="filtrarPorTexto(this.value)"
            placeholder="Buscar por perfume, variante (ej. Yara, Khamrah), marca o notas..."
            class="w-full pl-10 pr-9 py-2 text-xs sm:text-sm bg-brand-soft border border-brand-border rounded-full focus:outline-none focus:border-brand-text text-brand placeholder:text-brand-muted"
          />
          <svg class="w-4 h-4 absolute left-3.5 text-brand-muted stroke-current stroke-[2] pointer-events-none" viewBox="0 0 24 24" fill="none">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
          </svg>
          <button
            type="button"
            onclick="cerrarBuscadorRapido()"
            title="Limpiar y cerrar búsqueda"
            class="absolute right-2.5 text-brand-muted hover:text-brand p-1 cursor-pointer text-xs"
          >✕</button>
        </div>
        <button
          type="submit"
          class="shrink-0 px-4 py-2 rounded-full bg-brand hover:bg-brand-rose text-white text-[11px] sm:text-xs font-semibold tracking-editorial uppercase transition-colors cursor-pointer shadow-xs"
        >
          Buscar
        </button>
      </form>
    </div>
  </header>

  <!-- ====================================================================== -->
  <!-- BARRA DE NAVEGACIÓN DE CATEGORÍAS (DEBAJO DEL HEADER)                  -->
  <!-- ====================================================================== -->
  <div class="bg-brand-soft/70 border-b border-brand-border sticky top-16 sm:top-20 z-30 backdrop-blur-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-2.5 flex items-center justify-between gap-4">
      
      <!-- Pestañas de Categoría con Inicio para volver a la página inicial en móvil y escritorio -->
      <nav class="flex items-center gap-5 sm:gap-8 text-[11px] sm:text-xs tracking-editorial uppercase font-medium overflow-x-auto hide-scrollbar" aria-label="Categorías">
        <a
          href="<?= BASE_PATH ?>/"
          class="pb-1 transition whitespace-nowrap text-brand-muted hover:text-brand flex items-center gap-1.5 font-semibold"
        >
          <svg class="w-3.5 h-3.5 stroke-current stroke-[2.2]" viewBox="0 0 24 24" fill="none"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
          <span>Inicio</span>
        </a>

        <a
          href="<?= BASE_PATH ?>/catalogo?categoria=todo"
          data-cat-tab="todo"
          onclick="return cambiarCategoriaCatalogo('todo', event)"
          class="pb-1 transition whitespace-nowrap <?= $categoria_activa === 'todo' ? 'text-brand-rose border-b-2 border-brand-rose font-bold' : 'text-brand-muted hover:text-brand' ?>"
        >
          Todo
        </a>

        <a
          href="<?= BASE_PATH ?>/catalogo?categoria=damas"
          data-cat-tab="damas"
          onclick="return cambiarCategoriaCatalogo('damas', event)"
          class="pb-1 transition whitespace-nowrap <?= $categoria_activa === 'damas' ? 'text-brand-rose border-b-2 border-brand-rose font-bold' : 'text-brand-muted hover:text-brand' ?>"
        >
          Damas
        </a>

        <a
          href="<?= BASE_PATH ?>/catalogo?categoria=caballeros"
          data-cat-tab="caballeros"
          onclick="return cambiarCategoriaCatalogo('caballeros', event)"
          class="pb-1 transition whitespace-nowrap <?= $categoria_activa === 'caballeros' ? 'text-brand-rose border-b-2 border-brand-rose font-bold' : 'text-brand-muted hover:text-brand' ?>"
        >
          Caballeros
        </a>

        <?php if ($hay_ninas): ?>
          <a
            href="<?= BASE_PATH ?>/catalogo?categoria=ninas"
            data-cat-tab="ninas"
            onclick="return cambiarCategoriaCatalogo('ninas', event)"
            class="pb-1 transition whitespace-nowrap <?= $categoria_activa === 'ninas' ? 'text-brand-rose border-b-2 border-brand-rose font-bold' : 'text-brand-muted hover:text-brand' ?>"
          >
            Niñas
          </a>
        <?php endif; ?>

        <?php if ($hay_ninos): ?>
          <a
            href="<?= BASE_PATH ?>/catalogo?categoria=ninos"
            data-cat-tab="ninos"
            onclick="return cambiarCategoriaCatalogo('ninos', event)"
            class="pb-1 transition whitespace-nowrap <?= $categoria_activa === 'ninos' ? 'text-brand-rose border-b-2 border-brand-rose font-bold' : 'text-brand-muted hover:text-brand' ?>"
          >
            Niños
          </a>
        <?php endif; ?>

        <?php if ($hay_descuentos): ?>
          <a
            href="<?= BASE_PATH ?>/catalogo?categoria=descuentos"
            data-cat-tab="descuentos"
            onclick="return cambiarCategoriaCatalogo('descuentos', event)"
            class="pb-1 transition whitespace-nowrap text-rose-600 font-bold <?= $categoria_activa === 'descuentos' ? 'border-b-2 border-rose-600' : 'hover:text-rose-700' ?>"
          >
            Descuentos
          </a>
        <?php endif; ?>

        <?php if ($hay_promos_regalia): ?>
          <a
            href="<?= BASE_PATH ?>/catalogo?categoria=regalias"
            data-cat-tab="regalias"
            onclick="return cambiarCategoriaCatalogo('regalias', event)"
            class="pb-1 transition whitespace-nowrap text-emerald-700 font-bold <?= $categoria_activa === 'regalias' ? 'border-b-2 border-emerald-700' : 'hover:text-emerald-800' ?>"
          >
            🎁 Promociones
          </a>
        <?php endif; ?>
      </nav>

    </div>
  </div>

  <!-- ====================================================================== -->
  <!-- CONTENIDO PRINCIPAL DEL CATÁLOGO                                       -->
  <!-- ====================================================================== -->
  <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-10">

    <?php if ($hay_promos_regalia): ?>
      <div data-cat-section="regalias" data-show-in-todo="1" class="<?= in_array($categoria_activa, ['todo', 'regalias'], true) ? '' : 'hidden' ?>">
        <?php renderSeccionPromosRegaliaWeb($promos_regalia_web, $whatsapp_tienda, $nombre_tienda_web, 'seccion-promos-regalia'); ?>
      </div>
    <?php endif; ?>

    <!-- ==================================================================== -->
    <!-- RENDERIZADO PARA DAMAS (PERFUMES Y ABAJO SETS DE DAMAS)               -->
    <!-- ==================================================================== -->
    <div data-cat-section="damas" data-show-in-todo="1" class="<?= ($categoria_activa === 'damas' || $categoria_activa === 'todo') ? '' : 'hidden' ?>">
      <section class="mb-14" id="perfumes-damas">
        <div class="border-b border-brand-border pb-3 mb-6">
          <div class="flex items-baseline gap-2">
            <h2 class="text-sm sm:text-base font-serif font-bold tracking-editorial uppercase text-brand">
              Perfumes de Mujer (Damas)
            </h2>
            <span class="text-xs text-brand-muted">(<?= count($prods_damas_perfumes) ?>)</span>
          </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-x-3.5 gap-y-7 sm:gap-x-5 sm:gap-y-9">
          <?php foreach ($prods_damas_perfumes as $prod): ?>
            <?php renderCardProductoCatalogo($prod, 'Damas', 'text-rose-600'); ?>
            <?php if (!empty($prod['variantes'])): ?>
              <?php foreach ($prod['variantes'] as $v): ?>
                <?php renderCardVarianteCatalogo($prod, $v, 'Variante', 'text-purple-600'); ?>
              <?php endforeach; ?>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- Y ABAJO DE ESTO: LOS SETS DE DAMAS -->
      <?php if (!empty($prods_damas_sets)): ?>
        <section class="mb-14 pt-4 border-t border-brand-border" id="sets-damas">
          <div class="border-b border-brand-border pb-3 mb-6">
            <div class="flex items-baseline gap-2">
              <h2 class="text-sm sm:text-base font-serif font-bold tracking-editorial uppercase text-brand">
                Sets & Cofres de Regalo para Damas
              </h2>
              <span class="text-xs text-brand-muted">(<?= count($prods_damas_sets) ?>)</span>
            </div>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-x-3.5 gap-y-7 sm:gap-x-5 sm:gap-y-9">
            <?php foreach ($prods_damas_sets as $prod): ?>
              <?php renderCardProductoCatalogo($prod, 'Set Dama', 'text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded font-bold'); ?>
              <?php if (!empty($prod['variantes'])): ?>
                <?php foreach ($prod['variantes'] as $v): ?>
                  <?php renderCardVarianteCatalogo($prod, $v, 'Variante Set', 'text-amber-700'); ?>
                <?php endforeach; ?>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    </div>

    <!-- ==================================================================== -->
    <!-- RENDERIZADO PARA CABALLEROS (PERFUMES Y ABAJO SETS DE CABALLEROS)     -->
    <!-- ==================================================================== -->
    <div data-cat-section="caballeros" data-show-in-todo="1" class="<?= ($categoria_activa === 'caballeros' || $categoria_activa === 'todo') ? '' : 'hidden' ?>">
      <section class="mb-14" id="perfumes-caballeros">
        <div class="border-b border-brand-border pb-3 mb-6">
          <div class="flex items-baseline gap-2">
            <h2 class="text-sm sm:text-base font-serif font-bold tracking-editorial uppercase text-brand">
              Perfumes de Hombre (Caballeros)
            </h2>
            <span class="text-xs text-brand-muted">(<?= count($prods_caballeros_perfumes) ?>)</span>
          </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-x-3.5 gap-y-7 sm:gap-x-5 sm:gap-y-9">
          <?php foreach ($prods_caballeros_perfumes as $prod): ?>
            <?php renderCardProductoCatalogo($prod, 'Caballeros', 'text-blue-700'); ?>
            <?php if (!empty($prod['variantes'])): ?>
              <?php foreach ($prod['variantes'] as $v): ?>
                <?php renderCardVarianteCatalogo($prod, $v, 'Variante', 'text-purple-600'); ?>
              <?php endforeach; ?>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- Y ABAJO DE ESTO: LOS SETS DE CABALLEROS -->
      <?php if (!empty($prods_caballeros_sets)): ?>
        <section class="mb-14 pt-4 border-t border-brand-border" id="sets-caballeros">
          <div class="border-b border-brand-border pb-3 mb-6">
            <div class="flex items-baseline gap-2">
              <h2 class="text-sm sm:text-base font-serif font-bold tracking-editorial uppercase text-brand">
                Sets & Cofres de Regalo para Caballeros
              </h2>
              <span class="text-xs text-brand-muted">(<?= count($prods_caballeros_sets) ?>)</span>
            </div>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-x-3.5 gap-y-7 sm:gap-x-5 sm:gap-y-9">
            <?php foreach ($prods_caballeros_sets as $prod): ?>
              <?php renderCardProductoCatalogo($prod, 'Set Caballero', 'text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded font-bold'); ?>
              <?php if (!empty($prod['variantes'])): ?>
                <?php foreach ($prod['variantes'] as $v): ?>
                  <?php renderCardVarianteCatalogo($prod, $v, 'Variante Set', 'text-emerald-700'); ?>
                <?php endforeach; ?>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    </div>

    <!-- ==================================================================== -->
    <!-- RENDERIZADO PARA NIÑAS (SI HAY EN BD O SE SELECCIONA)                 -->
    <!-- ==================================================================== -->
    <?php if ($hay_ninas): ?>
      <div data-cat-section="ninas" data-show-in-todo="1" class="<?= ($categoria_activa === 'ninas' || $categoria_activa === 'todo') ? '' : 'hidden' ?>">
        <section class="mb-14 pt-4 border-t border-brand-border" id="perfumes-ninas">
          <div class="border-b border-brand-border pb-3 mb-6">
            <div class="flex items-baseline gap-2">
              <h2 class="text-sm sm:text-base font-serif font-bold tracking-editorial uppercase text-brand">
                Perfumes de Niñas
              </h2>
              <span class="text-xs text-brand-muted">(<?= count($prods_ninas) ?>)</span>
            </div>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-x-3.5 gap-y-7 sm:gap-x-5 sm:gap-y-9">
            <?php foreach ($prods_ninas as $prod): ?>
              <?php renderCardProductoCatalogo($prod, 'Niñas', 'text-pink-600'); ?>
              <?php if (!empty($prod['variantes'])): ?>
                <?php foreach ($prod['variantes'] as $v): ?>
                  <?php renderCardVarianteCatalogo($prod, $v, 'Variante', 'text-pink-600'); ?>
                <?php endforeach; ?>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </section>
      </div>
    <?php endif; ?>

    <!-- ==================================================================== -->
    <!-- RENDERIZADO PARA NIÑOS (SI HAY EN BD O SE SELECCIONA)                 -->
    <!-- ==================================================================== -->
    <?php if ($hay_ninos): ?>
      <div data-cat-section="ninos" data-show-in-todo="1" class="<?= ($categoria_activa === 'ninos' || $categoria_activa === 'todo') ? '' : 'hidden' ?>">
        <section class="mb-14 pt-4 border-t border-brand-border" id="perfumes-ninos">
          <div class="border-b border-brand-border pb-3 mb-6">
            <div class="flex items-baseline gap-2">
              <h2 class="text-sm sm:text-base font-serif font-bold tracking-editorial uppercase text-brand">
                Perfumes de Niños
              </h2>
              <span class="text-xs text-brand-muted">(<?= count($prods_ninos) ?>)</span>
            </div>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-x-3.5 gap-y-7 sm:gap-x-5 sm:gap-y-9">
            <?php foreach ($prods_ninos as $prod): ?>
              <?php renderCardProductoCatalogo($prod, 'Niños', 'text-cyan-700'); ?>
              <?php if (!empty($prod['variantes'])): ?>
                <?php foreach ($prod['variantes'] as $v): ?>
                  <?php renderCardVarianteCatalogo($prod, $v, 'Variante', 'text-cyan-700'); ?>
                <?php endforeach; ?>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </section>
      </div>
    <?php endif; ?>

    <!-- ==================================================================== -->
    <!-- RENDERIZADO PARA DESCUENTOS (SI SE SELECCIONA)                        -->
    <!-- ==================================================================== -->
    <?php if (!empty($prods_descuentos)): ?>
      <div data-cat-section="descuentos" data-show-in-todo="0" class="<?= $categoria_activa === 'descuentos' ? '' : 'hidden' ?>">
        <section class="mb-14" id="seccion-descuentos">
          <div class="flex items-center justify-between border-b border-brand-border pb-3 mb-6">
            <h2 class="text-sm sm:text-base font-serif font-bold tracking-editorial uppercase text-rose-700">
              Ofertas y Descuentos Especiales
            </h2>
            <span class="text-xs text-brand-muted"><?= count($prods_descuentos) ?> artículo(s)</span>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-x-3.5 gap-y-7 sm:gap-x-5 sm:gap-y-9">
            <?php foreach ($prods_descuentos as $prod): ?>
              <?php 
                $badgeOferta = !empty($prod['descuento_badge']) ? ('Oferta ' . $prod['descuento_badge']) : 'Oferta';
                renderCardProductoCatalogo($prod, $badgeOferta, 'text-rose-700 bg-rose-50 px-1.5 py-0.5 rounded font-bold'); 
              ?>
              <?php if (!empty($prod['variantes'])): ?>
                <?php foreach ($prod['variantes'] as $v): ?>
                  <?php 
                    $badgeVarOferta = !empty($v['descuento_badge']) ? ('Oferta ' . $v['descuento_badge']) : 'Variante en Oferta';
                    renderCardVarianteCatalogo($prod, $v, $badgeVarOferta, 'text-rose-700 bg-rose-50 px-1.5 py-0.5 rounded font-bold'); 
                  ?>
                <?php endforeach; ?>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </section>
      </div>
    <?php endif; ?>

    <!-- Estado cuando no hay resultados de búsqueda -->
    <div id="noResultsMsg" class="hidden text-center py-16 px-4 max-w-md mx-auto">
      <div class="w-12 h-12 rounded-full bg-brand-soft border border-brand-border mx-auto mb-3 flex items-center justify-center text-brand-muted">
        <svg class="w-5 h-5 stroke-current stroke-[1.8]" viewBox="0 0 24 24" fill="none">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
      </div>
      <p id="noResultsText" class="text-xs sm:text-sm font-medium text-brand">No encontramos fragancias que coincidan con tu búsqueda.</p>
      <p class="text-[11px] text-brand-muted mt-1">Intenta con otro nombre, marca o revisa todo nuestro catálogo.</p>
      <button
        type="button"
        onclick="limpiarBusquedaCatalogo()"
        class="mt-5 inline-flex items-center justify-center px-6 py-2.5 border border-brand text-brand hover:bg-brand hover:text-white text-[11px] font-semibold uppercase tracking-editorial transition cursor-pointer"
      >
        Ver todo el catálogo
      </button>
    </div>

  </main>

  <?php
  // Helper para renderizar cada tarjeta de producto en el catálogo
  function renderCardProductoCatalogo($prod, $badgeTexto, $badgeColorClass) {
      $precioSort = floatval($prod['precio_promo'] ?? $prod['precio_venta'] ?? 0);
      if (!empty($prod['variantes'])) {
          $preciosV = array_column($prod['variantes'], 'precio_promo');
          if (!empty($preciosV)) $precioSort = floatval(min($preciosV));
      }
  ?>
    <article
      class="product-card text-center group cursor-pointer"
      data-id="<?= $prod['id']; ?>"
      data-precio="<?= number_format($precioSort, 2, '.', ''); ?>"
      data-marca="<?= htmlspecialchars(mb_strtolower(trim((string)($prod['marca_nombre'] ?? '')), 'UTF-8')); ?>"
      data-nombre="<?= htmlspecialchars($prod['nombre']); ?>"
      data-search="<?= htmlspecialchars($prod['search_blob'] ?? mb_strtolower($prod['nombre'] . ' ' . ($prod['marca_nombre'] ?? '') . ' ' . ($prod['categoria_nombre'] ?? '') . ' ' . ($prod['sku'] ?? ''), 'UTF-8')); ?>"
      onclick="abrirModalRapido(<?= $prod['id']; ?>)"
    >
      <div class="product-cylinder is-loading">
        <img
          src="<?= htmlspecialchars($prod['imagen_url']); ?>"
          alt="<?= htmlspecialchars($prod['nombre']); ?>"
          loading="lazy"
          decoding="async"
          onload="this.parentElement && this.parentElement.classList.remove('is-loading')"
          onerror="this.src='<?= BASE_PATH ?>/assets/img/logo_GG_transparente.png'; this.parentElement && this.parentElement.classList.remove('is-loading');"
        />
      </div>
      <h3 class="text-[11px] sm:text-xs font-semibold tracking-card uppercase text-brand truncate mt-1 px-1">
        <?= htmlspecialchars($prod['nombre']); ?>
      </h3>
      <?php if (!empty($prod['tiene_promo']) && !empty($prod['descuento_badge']) && strpos($badgeTexto, '%') === false): ?>
        <span class="inline-block text-[9px] font-bold text-rose-700 bg-rose-50 px-1.5 py-0.5 rounded tracking-wider uppercase mt-0.5">
          <?= htmlspecialchars($badgeTexto . ' ' . $prod['descuento_badge']) ?>
        </span>
      <?php else: ?>
        <span class="inline-block text-[9px] font-semibold <?= $badgeColorClass ?> tracking-wider uppercase mt-0.5">
          <?= htmlspecialchars($badgeTexto) ?>
        </span>
      <?php endif; ?>
      <?php if (!empty($prod['promos_regalia'])): ?>
        <span class="inline-block text-[9px] font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded tracking-wider uppercase mt-0.5">
          🎁 Incluye Regalía
        </span>
      <?php endif; ?>
      <?php if (!empty($prod['tiene_promo']) && !empty($prod['precio_venta']) && $prod['precio_venta'] > $prod['precio_promo']): ?>
        <div class="flex items-center justify-center gap-1.5 flex-wrap mt-0.5">
          <span class="text-[10px] text-stone-400 line-through font-normal">C$ <?= number_format($prod['precio_venta'], 2); ?></span>
          <span class="text-[11px] sm:text-xs text-rose-600 font-bold"><?= $prod['precio_display']; ?></span>
        </div>
      <?php else: ?>
        <p class="text-[11px] sm:text-xs text-brand font-semibold mt-0.5">
          <?= $prod['precio_display']; ?>
        </p>
      <?php endif; ?>
      <?php if (!empty($prod['precio_mayorista_display'])): ?>
        <p class="text-[10px] sm:text-[11px] text-amber-800 font-medium tracking-tight">
          <span class="text-stone-500 font-normal">Por mayor:</span> <?= $prod['precio_mayorista_display']; ?>
        </p>
      <?php endif; ?>
      <a
        href="javascript:void(0)"
        onclick="event.stopPropagation(); abrirModalRapido(<?= $prod['id']; ?>)"
        class="inline-flex items-center justify-center gap-1 text-[10px] sm:text-[11px] tracking-editorial uppercase text-brand hover:text-brand-rose font-medium transition mt-1.5"
      >
        Ver más detalle →
      </a>
    </article>
  <?php
  }

  // Helper para renderizar cada tarjeta de variante en el catálogo (oculta por defecto, visible como producto separado al buscar)
  function renderCardVarianteCatalogo($prod, $v, $badgeTexto = 'Variante', $badgeColorClass = 'text-purple-600') {
      $imgUrl = !empty($v['imagen_url']) ? $v['imagen_url'] : $prod['imagen_url'];
      $nombreVar = !empty($v['nombre_variante']) ? $v['nombre_variante'] : ($v['nombre'] ?? 'Variante');
      
      $precioOriginal = floatval($v['precio_venta'] ?? 0);
      $precioV = floatval($v['precio_promo'] ?? $v['precio_venta'] ?? 0);
      $precioMayor = floatval($v['precio_mayorista'] ?? 0);
      $tienePromoVar = !empty($v['tiene_promo']) && $precioOriginal > $precioV;
      
      $precioDisplay = 'C$ ' . number_format($precioV, 2);
      $precioMayorDisplay = $precioMayor > 0 ? 'C$ ' . number_format($precioMayor, 2) : '';
      
      $searchTerms = [
          $nombreVar,
          $v['sku_variante'] ?? '',
          $v['color'] ?? '',
          $v['medida'] ?? '',
          $prod['nombre'],
          $prod['categoria_nombre'] ?? '',
          $prod['marca_nombre'] ?? '',
          $prod['genero'] ?? '',
          $prod['tipo'] ?? ''
      ];
      $searchBlob = mb_strtolower(implode(' ', array_filter($searchTerms)), 'UTF-8');
  ?>
    <article
      class="product-card variant-card text-center group cursor-pointer"
      style="display: none;"
      data-id="<?= $prod['id']; ?>"
      data-variant-id="<?= $v['id']; ?>"
      data-is-variant="true"
      data-marca="<?= htmlspecialchars(mb_strtolower(trim((string)($prod['marca_nombre'] ?? '')), 'UTF-8')); ?>"
      data-nombre="<?= htmlspecialchars($nombreVar); ?>"
      data-search="<?= htmlspecialchars($searchBlob); ?>"
      onclick="abrirModalRapido(<?= $prod['id']; ?>, <?= $v['id']; ?>)"
    >
      <div class="product-cylinder is-loading">
        <img
          src="<?= htmlspecialchars($imgUrl); ?>"
          alt="<?= htmlspecialchars($nombreVar); ?>"
          loading="lazy"
          decoding="async"
          onload="this.parentElement && this.parentElement.classList.remove('is-loading')"
          onerror="this.src='<?= BASE_PATH ?>/assets/img/logo_GG_transparente.png'; this.parentElement && this.parentElement.classList.remove('is-loading');"
        />
      </div>
      <h3 class="text-[11px] sm:text-xs font-semibold tracking-card uppercase text-brand truncate mt-1 px-1" title="<?= htmlspecialchars($nombreVar); ?>">
        <?= htmlspecialchars($nombreVar); ?>
      </h3>
      <p class="text-[9px] text-brand-muted truncate px-1">
        <?= htmlspecialchars($prod['nombre']); ?>
      </p>
      <?php if ($tienePromoVar && !empty($v['descuento_badge']) && strpos($badgeTexto, '%') === false): ?>
        <span class="inline-block text-[9px] font-bold text-rose-700 bg-rose-50 px-1.5 py-0.5 rounded tracking-wider uppercase mt-0.5">
          <?= htmlspecialchars($badgeTexto . ' ' . $v['descuento_badge']) ?>
        </span>
      <?php else: ?>
        <span class="inline-block text-[9px] font-semibold <?= $badgeColorClass ?> tracking-wider uppercase mt-0.5">
          <?= htmlspecialchars($badgeTexto) ?>
        </span>
      <?php endif; ?>
      <?php if (!empty($prod['promos_regalia'])): ?>
        <span class="inline-block text-[9px] font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded tracking-wider uppercase mt-0.5">
          🎁 Incluye Regalía
        </span>
      <?php endif; ?>
      <?php if ($tienePromoVar): ?>
        <div class="flex items-center justify-center gap-1.5 flex-wrap mt-0.5">
          <span class="text-[10px] text-stone-400 line-through font-normal">C$ <?= number_format($precioOriginal, 2); ?></span>
          <span class="text-[11px] sm:text-xs text-rose-600 font-bold"><?= $precioDisplay; ?></span>
        </div>
      <?php else: ?>
        <p class="text-[11px] sm:text-xs text-brand font-semibold mt-0.5">
          <?= $precioDisplay; ?>
        </p>
      <?php endif; ?>
      <?php if (!empty($precioMayorDisplay)): ?>
        <p class="text-[10px] sm:text-[11px] text-amber-800 font-medium tracking-tight">
          <span class="text-stone-500 font-normal">Por mayor:</span> <?= $precioMayorDisplay; ?>
        </p>
      <?php endif; ?>
      <a
        href="javascript:void(0)"
        onclick="event.stopPropagation(); abrirModalRapido(<?= $prod['id']; ?>, <?= $v['id']; ?>)"
        class="inline-flex items-center justify-center gap-1 text-[10px] sm:text-[11px] tracking-editorial uppercase text-brand hover:text-brand-rose font-medium transition mt-1.5"
      >
        Ver más detalle →
      </a>
    </article>
  <?php
  }
  ?>

  <!-- ====================================================================== -->
  <!-- FOOTER EDITORIAL DE LUJO                                               -->
  <!-- ====================================================================== -->
  <footer class="bg-white border-t border-brand-border py-12 px-4 sm:px-6 mt-auto">
    <div class="max-w-4xl mx-auto text-center space-y-6">
      
      <!-- Logo Oficial GG Transparente en el Footer -->
      <div class="flex items-center justify-center">
        <a href="<?= BASE_PATH ?>/" class="inline-block group" aria-label="Inicio">
          <img
            src="<?= htmlspecialchars($logo_url_web) ?>"
            alt="<?= htmlspecialchars($nombre_tienda_web) ?>"
            loading="lazy"
            decoding="async"
            class="h-16 sm:h-20 w-auto max-w-[200px] object-contain transition-transform duration-300 group-hover:scale-105 select-none"
          />
        </a>
      </div>

      <!-- Redes Sociales en Horizontal con Animación de Elevación -->
      <div class="social-horizontal-wrapper">
        <ul class="social-horizontal-list">
          <li class="item-social item-instagram" onclick="window.open('<?= htmlspecialchars($instagram_tienda) ?>', '_blank')" title="Instagram Oficial">
            <span class="social-icon-box"><i class="fa-brands fa-instagram"></i></span>
          </li>
          <li class="item-social item-whatsapp" onclick="window.open('https://wa.me/<?= $whatsapp_tienda; ?>?text=Hola%20<?= urlencode($nombre_tienda_web) ?>,%20deseo%20m%C3%A1s%20informaci%C3%B3n', '_blank')" title="WhatsApp Oficial">
            <span class="social-icon-box"><i class="fa-brands fa-whatsapp"></i></span>
          </li>
          <li class="item-social item-tiktok" onclick="window.open('<?= htmlspecialchars($tiktok_tienda) ?>', '_blank')" title="TikTok Oficial">
            <span class="social-icon-box"><i class="fa-brands fa-tiktok"></i></span>
          </li>
          <li class="item-social item-facebook" onclick="window.open('<?= htmlspecialchars($facebook_tienda) ?>', '_blank')" title="Facebook Oficial">
            <span class="social-icon-box"><i class="fa-brands fa-facebook-f"></i></span>
          </li>
        </ul>
      </div>

      <!-- Copyright -->
      <div class="pt-4 border-t border-brand-border/60">
        <p class="text-xs font-medium tracking-editorial uppercase text-stone-500">
          © 2026 <?= htmlspecialchars($nombre_tienda_web) ?> · Todos los derechos reservados
        </p>
      </div>

    </div>
  </footer>

  <!-- ====================================================================== -->
  <!-- OVERLAY OSCURO PARA MODALES Y DRAWERS                                   -->
  <!-- ====================================================================== -->
  <div
    id="backdropOverlay"
    onclick="cerrarTodo()"
    class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden transition-opacity duration-300"
  ></div>

  <!-- ====================================================================== -->
  <!-- DRAWER DEL MENÚ LATERAL (HAMBURGUESA)                                   -->
  <!-- ====================================================================== -->
  <aside
    id="menuDrawer"
    class="fixed top-0 left-0 w-72 sm:w-80 h-full bg-white z-[60] shadow-2xl flex flex-col -translate-x-full transition-transform duration-300 ease-out"
    aria-label="Menú de Navegación"
  >
    <div class="p-5 border-b border-brand-border flex items-center justify-between">
      <a href="<?= BASE_PATH ?>/" class="flex items-center gap-2.5">
        <img src="<?= htmlspecialchars($logo_url_web) ?>" alt="Logo <?= htmlspecialchars($nombre_tienda_web) ?>" class="h-10 w-auto max-w-[120px] object-contain" />
        <span class="font-serif text-xs font-semibold tracking-editorial uppercase text-brand">
          <?= htmlspecialchars($nombre_tienda_web) ?>
        </span>
      </a>
      <button onclick="cerrarMenuDrawer()" type="button" class="p-1 text-brand-muted hover:text-brand text-base cursor-pointer">✕</button>
    </div>

    <nav class="p-5 space-y-4 flex-1 overflow-y-auto text-xs font-medium tracking-editorial uppercase text-brand">
      <a href="<?= BASE_PATH ?>/" class="block py-2 border-b border-brand-border/60 hover:text-brand-rose transition">Inicio</a>
      <a href="<?= BASE_PATH ?>/catalogo?categoria=todo" class="block py-2 border-b border-brand-border/60 hover:text-brand-rose transition">Todas las Fragancias</a>
      <a href="<?= BASE_PATH ?>/catalogo?categoria=damas" class="block py-2 border-b border-brand-border/60 <?= $categoria_activa === 'damas' ? 'text-brand-rose font-bold' : 'hover:text-brand-rose' ?> transition">Perfumes & Sets Damas</a>
      <a href="<?= BASE_PATH ?>/catalogo?categoria=caballeros" class="block py-2 border-b border-brand-border/60 <?= $categoria_activa === 'caballeros' ? 'text-brand-rose font-bold' : 'hover:text-brand-rose' ?> transition">Perfumes & Sets Caballeros</a>
      <?php if ($hay_descuentos): ?>
        <a href="<?= BASE_PATH ?>/catalogo?categoria=descuentos" class="block py-2 border-b border-brand-border/60 text-rose-600 font-bold hover:text-brand-rose transition">Descuentos & Promociones</a>
      <?php endif; ?>
      <?php if ($hay_ninos): ?>
        <a href="<?= BASE_PATH ?>/catalogo?categoria=ninos" class="block py-2 border-b border-brand-border/60 hover:text-brand-rose transition">Perfumes de Niños</a>
      <?php endif; ?>
      <?php if ($hay_ninas): ?>
        <a href="<?= BASE_PATH ?>/catalogo?categoria=ninas" class="block py-2 border-b border-brand-border/60 hover:text-brand-rose transition">Perfumes de Niñas</a>
      <?php endif; ?>
      <a href="<?= BASE_PATH ?>/#contacto-footer" onclick="cerrarMenuDrawer();" class="block py-2 border-b border-brand-border/60 hover:text-brand-rose transition">Contacto & Horarios</a>
      
      <div class="pt-4">
        <a
          href="https://wa.me/<?= $whatsapp_tienda; ?>"
          target="_blank"
          class="w-full py-2.5 px-4 rounded bg-[#25D366] text-white flex items-center justify-center gap-2 font-semibold text-xs tracking-wider normal-case"
        >
          <span>Escribir al WhatsApp</span>
        </a>
      </div>
    </nav>
  </aside>

  <!-- ====================================================================== -->
  <!-- DRAWER DEL CARRITO / BOLSA DE COMPRAS                                   -->
  <!-- ====================================================================== -->
  <aside
    id="cartDrawer"
    class="fixed top-0 right-0 w-full max-w-md h-full bg-white z-[60] shadow-2xl flex flex-col translate-x-full transition-transform duration-300 ease-out"
    aria-label="Tu Bolsa de Compras"
  >
    <div class="p-4 sm:p-5 border-b border-brand-border flex items-center justify-between">
      <div class="flex items-center gap-2 text-brand">
        <svg class="w-5 h-5 stroke-current stroke-[2]" viewBox="0 0 24 24" fill="none">
          <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
          <line x1="3" y1="6" x2="21" y2="6"></line>
          <path d="M16 10a4 4 0 0 1-8 0"></path>
        </svg>
        <h2 class="font-serif text-sm sm:text-base font-semibold tracking-editorial uppercase">Tu Bolsa de Compras</h2>
      </div>
      <button onclick="cerrarCarritoDrawer()" type="button" class="p-1.5 text-brand-muted hover:text-brand cursor-pointer text-base">✕</button>
    </div>

    <div id="cartItemsContainer" class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-3.5 hide-scrollbar"></div>

    <div class="p-4 sm:p-5 border-t border-brand-border bg-brand-soft/70 space-y-3">
      <div class="space-y-1.5 text-xs text-brand-muted">
        <div class="flex justify-between">
          <span>Subtotal</span>
          <span id="cartSubtotal" class="font-semibold text-brand">C$ 0.00</span>
        </div>
        <div class="flex justify-between items-center text-[11px]">
          <span>Envío Delivery</span>
          <span class="text-emerald-600 font-medium">Gratis a puntos céntricos</span>
        </div>
        <div class="flex justify-between items-baseline text-sm sm:text-base font-bold text-brand pt-2 border-t border-brand-border">
          <span>Total a pagar</span>
          <div class="text-right">
            <span id="cartTotal" class="text-base font-extrabold text-brand">C$ 0.00</span>
            <span id="cartTotalCordobas" class="block text-[10px] text-brand-muted font-normal">Aprox. $0.00 USD</span>
          </div>
        </div>
      </div>

      <button
        type="button"
        id="checkoutBtn"
        onclick="enviarPedidoWhatsApp()"
        class="w-full py-3 bg-[#25D366] hover:bg-[#20bd5a] text-white font-semibold text-xs tracking-wider uppercase flex items-center justify-center gap-2 shadow-md transition cursor-pointer"
      >
        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
          <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.359 5.016L2 22l5.141-1.344c1.484.813 3.156 1.25 4.89 1.25 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.828 14.125c-.25.703-1.453 1.344-2.016 1.422-.531.078-1.203.109-1.953-.125-.453-.141-1.047-.344-1.797-.672-3.156-1.359-5.219-4.547-5.375-4.766-.156-.203-1.281-1.703-1.281-3.25s.813-2.313 1.094-2.625c.297-.313.641-.391.859-.391.219 0 .422.016.609.016.203.016.469-.078.734.563.281.672.953 2.313 1.031 2.484.094.172.156.375.031.578-.109.219-.172.344-.344.547-.172.188-.359.422-.516.563-.172.172-.359.359-.156.703.203.344.891 1.469 1.906 2.375 1.313 1.172 2.422 1.531 2.766 1.703.344.172.547.141.75-.094.203-.234.859-1 1.094-1.344.219-.344.453-.281.766-.172.313.109 1.984.938 2.328 1.109.344.172.563.25.641.391.094.156.094.875-.172 1.594z"/>
        </svg>
        <span>Enviar Pedido a WhatsApp</span>
      </button>

      <button
        type="button"
        onclick="vaciarCarrito()"
        class="w-full py-1 text-[11px] text-brand-muted hover:text-brand-rose transition cursor-pointer"
      >
        Vaciar bolsa
      </button>
    </div>
  </aside>

  <!-- ====================================================================== -->
  <!-- MODAL DE VISTA RÁPIDA / DETALLE ORGANIZADO DE PRODUCTO Y VARIANTES      -->
  <!-- ====================================================================== -->
  <div
    id="quickViewModal"
    onclick="if(event.target === this) cerrarQuickViewModal()"
    class="fixed inset-0 z-[70] hidden items-end sm:items-center justify-center p-0 sm:p-5 bg-black/60 backdrop-blur-sm"
  >
    <div class="relative w-full max-w-3xl bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl border border-stone-200/90 overflow-hidden sm:my-auto max-h-[92dvh] flex flex-col animate-fadeIn">
      
      <!-- Indicador visual tipo Bottom-Sheet en móvil -->
      <div class="md:hidden pt-2.5 pb-0.5 flex justify-center shrink-0">
        <span class="w-10 h-1 rounded-full bg-stone-200"></span>
      </div>

      <!-- Botón Cerrar Flotante -->
      <button
        type="button"
        onclick="cerrarQuickViewModal()"
        aria-label="Cerrar modal"
        class="absolute top-2.5 right-3 sm:top-3.5 sm:right-3.5 z-30 w-8 h-8 rounded-full bg-stone-100/95 hover:bg-stone-200 text-stone-600 hover:text-black border border-stone-200/80 flex items-center justify-center transition cursor-pointer text-xs font-bold shadow-xs active:scale-95"
      >✕</button>

      <!-- Contenedor interior (en móvil: cabecera compacta lado a lado para encajar sin scroll; en escritorio: 2 columnas editoriales) -->
      <div class="overflow-y-auto px-4 pt-2 pb-4 sm:p-6 md:p-7 hide-scrollbar">
        <div class="grid grid-cols-12 gap-x-3 gap-y-2.5 md:gap-x-6 md:gap-y-3 items-start">
          
          <!-- BLOQUE 1: FOTO PRINCIPAL (izq compacta en móvil · col izq editorial en escritorio) -->
          <div class="col-span-5 md:col-start-1 md:col-span-5 md:row-start-1 md:row-span-3 flex flex-col items-center">
            <div
              id="modalProductArch"
              onclick="if(!window.__modalSwiped) abrirLightboxImagenWeb(document.getElementById('modalProductImg')?.src, document.getElementById('modalProductName')?.textContent)"
              title="Toca para ampliar o desliza para ver variantes"
              class="w-full h-[136px] min-[390px]:h-[148px] md:h-auto md:aspect-[4/4.6] p-2 md:p-4 flex items-center justify-center bg-brand-soft/90 border border-stone-100 relative rounded-2xl md:rounded-3xl shadow-2xs overflow-hidden cursor-zoom-in group/zoom"
            >
              <!-- Badges sobre la foto -->
              <span id="modalDiscountBadge" class="hidden absolute top-1.5 left-1.5 md:top-2.5 md:left-2.5 bg-rose-600 text-white text-[9px] md:text-[10px] font-bold px-1.5 md:px-2 py-0.5 rounded-full shadow-xs tracking-wider z-10"></span>
              <span id="modalVariantSelectedTag" class="hidden absolute top-1.5 right-1.5 md:top-2.5 md:right-3 bg-purple-700 text-white text-[8.5px] md:text-[9px] font-semibold px-1.5 md:px-2 py-0.5 rounded-full shadow-xs uppercase tracking-wider z-10 max-w-[85%] truncate">Variante</span>

              <!-- Flechas ‹ › para navegar entre foto base y variantes -->
              <button
                type="button"
                id="modalPrevImgBtn"
                onclick="event.stopPropagation(); navegarGaleriaModal(-1)"
                aria-label="Foto anterior"
                class="hidden absolute left-1.5 md:left-2 top-1/2 -translate-y-1/2 z-10 w-6 h-6 md:w-8 md:h-8 rounded-full bg-white/95 hover:bg-brand hover:text-white text-brand border border-stone-200 shadow-sm items-center justify-center transition cursor-pointer"
              >
                <svg class="w-3 h-3 md:w-4 md:h-4 stroke-current stroke-[2.2]" viewBox="0 0 24 24" fill="none"><polyline points="15 18 9 12 15 6"></polyline></svg>
              </button>
              <button
                type="button"
                id="modalNextImgBtn"
                onclick="event.stopPropagation(); navegarGaleriaModal(1)"
                aria-label="Foto siguiente"
                class="hidden absolute right-1.5 md:right-2 top-1/2 -translate-y-1/2 z-10 w-6 h-6 md:w-8 md:h-8 rounded-full bg-white/95 hover:bg-brand hover:text-white text-brand border border-stone-200 shadow-sm items-center justify-center transition cursor-pointer"
              >
                <svg class="w-3 h-3 md:w-4 md:h-4 stroke-current stroke-[2.2]" viewBox="0 0 24 24" fill="none"><polyline points="9 18 15 12 9 6"></polyline></svg>
              </button>

              <img id="modalProductImg" src="" alt="" class="w-full h-full object-contain mix-blend-multiply transition-all duration-300" />

              <!-- Botón lupa compacto en móvil · píldora "Ampliar" en escritorio -->
              <div class="absolute bottom-1.5 right-1.5 md:bottom-3 md:right-auto md:left-1/2 md:-translate-x-1/2 flex items-center gap-1 pointer-events-none">
                <span id="modalGalleryCounter" class="hidden px-1.5 md:px-2 py-0.5 rounded-full bg-brand/85 text-white text-[8.5px] md:text-[9px] font-bold tracking-wider">1 / 1</span>
                <span class="inline-flex items-center gap-1 p-1 md:px-2.5 md:py-1 rounded-full bg-white/90 border border-stone-200 text-[9px] font-semibold uppercase tracking-wider text-brand shadow-xs opacity-90 group-hover/zoom:opacity-100 transition">
                  <svg class="w-3 h-3 stroke-current stroke-[2.1]" viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="11" y1="8" x2="11" y2="14"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg>
                  <span class="hidden md:inline">Ampliar</span>
                </span>
              </div>
            </div>
          </div>

          <!-- BLOQUE 2: IDENTIDAD (Marca, Título, Disponibilidad — derecha de la foto en móvil y arriba-derecha en escritorio) -->
          <div class="col-span-7 md:col-start-6 md:col-span-7 md:row-start-1 flex flex-col justify-center min-w-0 pr-7 md:pr-10">
            <div class="flex items-center gap-1.5 flex-wrap">
              <span id="modalProductBrand" class="text-[9px] sm:text-[10px] uppercase tracking-widest text-brand-rose font-bold bg-rose-50 px-1.5 sm:px-2 py-0.5 rounded-md"></span>
              <span id="modalProductCategory" class="text-[9px] sm:text-[10px] uppercase tracking-wider text-stone-500 font-medium truncate"></span>
              <span id="modalProductSku" class="hidden md:inline text-[10px] text-stone-400 font-mono ml-auto"></span>
            </div>

            <h3 id="modalProductName" class="text-[15px] sm:text-xl font-serif font-bold text-brand uppercase tracking-card leading-tight mt-1 line-clamp-2"></h3>

            <!-- Indicador de Disponibilidad amigable para clientes -->
            <div id="modalStockBadge" class="mt-1.5 inline-flex items-center gap-1.5 self-start px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full text-[10px] sm:text-[11px] font-semibold border bg-emerald-50 text-emerald-800 border-emerald-200/80 max-w-full">
              <span id="modalStockDot" class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
              <span id="modalStockText" class="truncate">Disponible</span>
            </div>
          </div>

          <!-- BLOQUE 3: MINIATURAS DE VARIANTES (ancho completo debajo de cabecera en móvil · bajo foto en escritorio) -->
          <div id="modalThumbnailsWrapper" class="hidden col-span-12 md:col-start-1 md:col-span-5 md:row-start-4 flex-col items-center">
            <div id="modalThumbnailsRow" class="w-full flex items-center justify-center gap-1.5 sm:gap-2 overflow-x-auto hide-scrollbar py-0.5">
              <!-- Se generarán dinámicamente con JS -->
            </div>
            <p id="modalThumbTip" class="hidden md:block text-[10px] text-stone-400 text-center mt-1">
              Desliza la foto o toca una miniatura para cambiar la variante
            </p>
          </div>

          <!-- BLOQUE 4: SELECTOR DE PRECIO + ESPECIFICACIONES + DESCRIPCIÓN -->
          <div class="col-span-12 md:col-start-6 md:col-span-7 md:row-start-2 flex flex-col space-y-2 md:space-y-3 min-w-0">
            
            <!-- Selector Interactivo: Al detalle (Unitario) vs Por Mayor -->
            <div>
              <p id="modalPriceSelectHint" class="text-[9.5px] sm:text-[10px] uppercase tracking-wider text-stone-400 font-semibold mb-1">
                Selecciona el tipo de precio:
              </p>
              <div id="modalPriceGrid" class="grid grid-cols-2 gap-2">
                <!-- Opción 1: Precio al detalle / unitario -->
                <button
                  type="button"
                  id="modalPriceOptDetalle"
                  onclick="seleccionarTipoPrecioModal('detalle')"
                  class="text-left p-2 sm:p-2.5 rounded-xl border-2 border-brand bg-white ring-2 ring-brand/10 shadow-2xs transition-all cursor-pointer flex flex-col justify-between min-w-0"
                >
                  <div class="flex items-center gap-1.5 min-w-0">
                    <span id="modalRadioDetalle" class="w-3.5 h-3.5 rounded-full border-2 border-brand flex items-center justify-center shrink-0">
                      <span class="w-1.5 h-1.5 rounded-full bg-brand"></span>
                    </span>
                    <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wide text-stone-700 truncate">Al detalle</span>
                    <span id="modalProductDiscountTag" class="ml-auto text-[8.5px] sm:text-[9px] font-bold text-rose-700 bg-rose-100 px-1 py-0.5 rounded uppercase tracking-wider hidden shrink-0"></span>
                  </div>
                  <div class="mt-1 flex items-baseline gap-1 flex-wrap">
                    <span id="modalProductPrice" class="text-[15px] sm:text-lg font-bold text-brand leading-tight tabular-nums whitespace-nowrap"></span>
                    <span id="modalProductPriceOriginal" class="text-[10px] sm:text-xs text-stone-400 line-through font-normal hidden tabular-nums"></span>
                  </div>
                  <span id="modalProductPriceDolar" class="text-[10px] sm:text-[10.5px] text-stone-500 mt-0.5 tabular-nums"></span>
                </button>

                <!-- Opción 2: Precio por mayor -->
                <button
                  type="button"
                  id="modalPriceOptMayor"
                  onclick="seleccionarTipoPrecioModal('mayorista')"
                  class="text-left p-2 sm:p-2.5 rounded-xl border border-stone-200 bg-stone-50/80 hover:border-amber-400 hover:bg-amber-50/40 transition-all cursor-pointer flex flex-col justify-between min-w-0"
                >
                  <div class="flex items-center gap-1.5 min-w-0">
                    <span id="modalRadioMayor" class="w-3.5 h-3.5 rounded-full border-2 border-stone-300 flex items-center justify-center shrink-0">
                      <span class="w-1.5 h-1.5 rounded-full bg-amber-600 hidden"></span>
                    </span>
                    <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wide text-amber-900 truncate">🏷️ Por mayor</span>
                  </div>
                  <div class="mt-1 flex items-baseline gap-1 flex-wrap">
                    <span id="modalProductWholesalePrice" class="text-[15px] sm:text-lg font-bold text-amber-900 leading-tight tabular-nums whitespace-nowrap"></span>
                  </div>
                  <span id="modalProductWholesaleDolar" class="text-[10px] sm:text-[10.5px] text-amber-800/75 mt-0.5 tabular-nums"></span>
                </button>
              </div>
            </div>

            <!-- Ficha Técnica / Especificaciones de la variante actual -->
            <div class="grid grid-cols-2 gap-2 text-[11px] bg-stone-50/60 md:bg-white border border-stone-200/80 rounded-xl px-2.5 py-1.5 sm:p-2.5">
              <div class="flex flex-col min-w-0">
                <span class="text-stone-400 text-[9px] sm:text-[10px] uppercase tracking-wider">Tamaño / Medida</span>
                <span id="modalSpecMedida" class="font-semibold text-brand truncate">—</span>
              </div>
              <div class="flex flex-col min-w-0">
                <span id="modalSpecColorLabel" class="text-stone-400 text-[9px] sm:text-[10px] uppercase tracking-wider">Género</span>
                <span id="modalSpecColor" class="font-semibold text-brand truncate">—</span>
              </div>
            </div>

            <!-- Descripción del producto (Directamente de la base de datos) -->
            <div id="modalProductDescContainer" class="hidden">
              <span class="hidden sm:block text-[10px] font-bold uppercase tracking-wider text-stone-400 mb-1">Descripción:</span>
              <p id="modalProductDesc" class="text-[11px] sm:text-xs text-stone-600 leading-snug sm:leading-relaxed max-h-10 sm:max-h-24 overflow-y-auto pr-1"></p>
            </div>
          </div>

          <!-- BLOQUE 5: CANTIDAD Y BOTONES DE ACCIÓN -->
          <div class="col-span-12 md:col-start-6 md:col-span-7 md:row-start-3 pt-2.5 md:pt-3 border-t border-stone-200/80">
            <div class="flex items-center gap-2.5 sm:gap-3 mb-2 sm:mb-2.5">
              <span class="text-[11px] sm:text-xs font-semibold text-stone-600">Cantidad:</span>
              <div class="flex items-center border border-stone-300 rounded-xl overflow-hidden bg-white shadow-2xs">
                <button type="button" id="modalQtyMinusBtn" onclick="cambiarCantidadModal(-1)" class="w-8 h-8 flex items-center justify-center text-stone-600 hover:bg-stone-100 font-bold cursor-pointer text-sm active:bg-stone-200">−</button>
                <span id="modalQuantityDisplay" class="w-9 text-center font-bold text-xs text-brand tabular-nums">1</span>
                <button type="button" id="modalQtyPlusBtn" onclick="cambiarCantidadModal(1)" class="w-8 h-8 flex items-center justify-center text-stone-600 hover:bg-stone-100 font-bold cursor-pointer text-sm active:bg-stone-200">+</button>
              </div>
              <span id="modalSubtotalLive" class="text-[11px] sm:text-xs text-brand font-bold ml-auto tabular-nums"></span>
            </div>

            <div class="grid grid-cols-2 gap-2">
              <!-- Botón Añadir a la Bolsa -->
              <button
                type="button"
                id="modalAddBtn"
                class="w-full py-2.5 sm:py-3 px-2.5 sm:px-4 bg-brand hover:bg-black disabled:opacity-45 disabled:cursor-not-allowed text-white text-[10.5px] sm:text-[11px] font-semibold tracking-wider uppercase transition-all duration-200 rounded-xl cursor-pointer shadow-md flex items-center justify-center gap-1.5 sm:gap-2 active:scale-[0.98]"
              >
                <svg class="w-4 h-4 stroke-current stroke-[2] shrink-0" viewBox="0 0 24 24" fill="none">
                  <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                  <line x1="3" y1="6" x2="21" y2="6"></line>
                  <path d="M16 10a4 4 0 0 1-8 0"></path>
                </svg>
                <span class="sm:hidden">Añadir</span>
                <span class="hidden sm:inline">Añadir a la bolsa</span>
              </button>

              <!-- Botón Pedir directo por WhatsApp -->
              <button
                type="button"
                id="modalWhatsappBtn"
                onclick="comprarModalPorWhatsapp()"
                class="w-full py-2.5 sm:py-3 px-2.5 sm:px-4 bg-[#25D366] hover:bg-[#20bd5a] disabled:opacity-45 disabled:cursor-not-allowed text-white text-[10.5px] sm:text-[11px] font-bold tracking-wider uppercase transition-all duration-200 rounded-xl cursor-pointer shadow-md flex items-center justify-center gap-1.5 sm:gap-2 active:scale-[0.98]"
              >
                <i class="fa-brands fa-whatsapp text-sm shrink-0"></i>
                <span class="sm:hidden">WhatsApp</span>
                <span class="hidden sm:inline">Pedir por WhatsApp</span>
              </button>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <!-- BOTÓN FLOTANTE VOLVER ARRIBA + TOAST NOTIFICACIÓN -->
  <button
    type="button"
    id="btnScrollTopWeb"
    onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
    aria-label="Volver arriba"
    title="Volver arriba"
    class="fixed bottom-5 left-5 z-[55] w-10 h-10 rounded-full bg-white/95 hover:bg-brand text-brand hover:text-white border border-brand-border shadow-lg flex items-center justify-center transition-all duration-300 opacity-0 translate-y-4 pointer-events-none cursor-pointer"
  >
    <svg class="w-4 h-4 stroke-current stroke-[2.2]" viewBox="0 0 24 24" fill="none"><polyline points="18 15 12 9 6 15"></polyline></svg>
  </button>

  <div id="toastNotification" role="status" aria-live="polite" class="fixed top-16 sm:top-20 left-1/2 -translate-x-1/2 sm:left-auto sm:translate-x-0 sm:right-5 z-[80] w-[calc(100%-1.5rem)] max-w-sm sm:w-auto sm:max-w-md -translate-y-6 opacity-0 pointer-events-none transition-all duration-300 bg-brand/95 backdrop-blur-md text-white text-[11.5px] sm:text-xs py-2.5 px-3.5 rounded-2xl border border-white/10 shadow-2xl flex items-center gap-2.5">
    <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0">
      <svg class="w-3 h-3 stroke-current stroke-[2.6]" viewBox="0 0 24 24" fill="none"><polyline points="20 6 9 17 4 12"></polyline></svg>
    </span>
    <span id="toastMsg" class="flex-1 min-w-0 leading-snug line-clamp-2 font-medium">Producto añadido</span>
    <button type="button" id="toastCartBtn" onclick="ocultarToast(); abrirCarritoDrawer();" class="hidden shrink-0 px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-[10px] font-bold uppercase tracking-wider text-white transition cursor-pointer">
      Ver bolsa
    </button>
  </div>

  <!-- CONTROLADORES JAVASCRIPT -->
  <script>
    const TASA_CAMBIO = <?= floatval($tasa_cambio); ?>;
    const WHATSAPP_TIENDA = "<?= htmlspecialchars($whatsapp_tienda); ?>";
    window.PRODUCTOS_DATA = <?= json_encode($lista_productos); ?>;
    window.PRODUCTOS_MAP = {};
    window.PRODUCTOS_DATA.forEach(p => {
      window.PRODUCTOS_MAP[p.id] = p;
    });

    let carrito = JSON.parse(localStorage.getItem('glance_cart')) || [];
    let varianteSeleccionada = null;

    const BUSQUEDA_INICIAL_CATALOGO = <?= json_encode($busqueda_inicial, JSON_UNESCAPED_UNICODE) ?>;
    const NOMBRE_TIENDA_WEB = <?= json_encode($nombre_tienda_web, JSON_UNESCAPED_UNICODE) ?>;
    const BASE_PATH_CATALOGO = <?= json_encode(BASE_PATH) ?>;
    let CATEGORIA_ACTIVA = <?= json_encode($categoria_activa) ?>;

    // Cambio de categoría INSTANTÁNEO en cliente (0 ms, sin recargar la página ni parpadear)
    function aplicarCategoriaCatalogo(cat, animar = true) {
      const catNorm = String(cat || 'todo').toLowerCase();
      CATEGORIA_ACTIVA = catNorm;

      // 1. Mostrar / ocultar bloques de categorías instantáneamente
      document.querySelectorAll('main [data-cat-section]').forEach(wrapper => {
        const secCat = wrapper.getAttribute('data-cat-section');
        const showInTodo = wrapper.getAttribute('data-show-in-todo') === '1';
        const visible = (catNorm === 'todo') ? showInTodo : (secCat === catNorm);

        wrapper.classList.toggle('hidden', !visible);
        wrapper.style.display = '';

        if (visible && animar) {
          wrapper.classList.remove('cat-section-enter');
          void wrapper.offsetWidth;
          wrapper.classList.add('cat-section-enter');
        }

        // Asegurar que las secciones internas estén visibles (por si antes hubo búsqueda)
        wrapper.querySelectorAll('section').forEach(s => { s.style.display = ''; });
      });

      // 2. Actualizar estilos activos en barra de pestañas sticky
      document.querySelectorAll('[data-cat-tab]').forEach(tab => {
        const tCat = tab.getAttribute('data-cat-tab');
        const active = (tCat === catNorm);
        if (tCat === 'descuentos') {
          tab.className = `pb-1 transition whitespace-nowrap text-rose-600 font-bold ${active ? 'border-b-2 border-rose-600' : 'hover:text-rose-700'}`;
        } else if (tCat === 'regalias') {
          tab.className = `pb-1 transition whitespace-nowrap text-emerald-700 font-bold ${active ? 'border-b-2 border-emerald-700' : 'hover:text-emerald-800'}`;
        } else {
          tab.className = `pb-1 transition whitespace-nowrap ${active ? 'text-brand-rose border-b-2 border-brand-rose font-bold' : 'text-brand-muted hover:text-brand'}`;
        }
      });

      // 3. Actualizar estilos activos en navegación superior desktop
      document.querySelectorAll('[data-header-cat]').forEach(link => {
        const lCat = link.getAttribute('data-header-cat');
        const active = (lCat === catNorm);
        if (lCat === 'todo') {
          link.className = `hover:text-brand transition ${active ? 'text-brand font-semibold' : ''}`;
        } else if (lCat === 'descuentos') {
          link.className = `hover:text-brand-rose transition text-rose-600 font-bold ${active ? 'underline' : ''}`;
        } else {
          link.className = `hover:text-brand-rose transition ${active ? 'text-brand-rose font-bold' : ''}`;
        }
      });

      // 4. Actualizar título de la pestaña del navegador
      const etiquetasCat = {
        todo: 'Todo',
        damas: 'Damas',
        caballeros: 'Caballeros',
        ninas: 'Niñas',
        ninos: 'Niños',
        descuentos: 'Descuentos',
        regalias: 'Promociones'
      };
      document.title = `Catálogo Completo — ${etiquetasCat[catNorm] || 'Catálogo'} | ${NOMBRE_TIENDA_WEB}`;
    }

    function cambiarCategoriaCatalogo(cat, ev) {
      // Permitir abrir en nueva pestaña con Ctrl/Cmd/Shift o clic central
      if (ev && (ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey || ev.button !== 0)) {
        return true;
      }
      if (ev) ev.preventDefault();

      // Si había búsqueda activa, limpiarla suavemente al cambiar de categoría
      const inputBuscar = document.getElementById('liveSearchInput');
      if (inputBuscar && inputBuscar.value.trim() !== '') {
        inputBuscar.value = '';
        document.getElementById('noResultsMsg')?.classList.add('hidden');
        document.querySelectorAll('main .product-card').forEach(card => {
          card.style.display = card.classList.contains('variant-card') ? 'none' : 'block';
        });
      }

      aplicarCategoriaCatalogo(cat, true);

      // Actualizar URL limpia sin recargar la página
      try {
        const nuevaUrl = `${BASE_PATH_CATALOGO}/catalogo?categoria=${encodeURIComponent(cat)}`;
        window.history.pushState({ categoria: cat }, '', nuevaUrl);
      } catch (e) {}

      // Volver suavemente al inicio del catálogo si el usuario estaba muy abajo
      if (window.scrollY > 140) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
      return false;
    }

    window.addEventListener('popstate', () => {
      try {
        const params = new URLSearchParams(window.location.search);
        const cat = (params.get('categoria') || 'todo').toLowerCase();
        aplicarCategoriaCatalogo(cat, false);
      } catch (e) {}
    });

    function initShimmerImagenes() {
      document.querySelectorAll('.product-cylinder img').forEach(img => {
        if (img.complete && img.naturalWidth > 0) {
          img.parentElement?.classList.remove('is-loading');
        } else {
          img.addEventListener('load', () => img.parentElement?.classList.remove('is-loading'), { once: true });
          img.addEventListener('error', () => img.parentElement?.classList.remove('is-loading'), { once: true });
        }
      });
    }

    function normalizarTextoBusqueda(txt) {
      return String(txt || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim();
    }

    // Buscador rápido
    function toggleBuscadorRapido() {
      const overlay = document.getElementById('searchBarOverlay');
      overlay.classList.toggle('hidden');
      if (!overlay.classList.contains('hidden')) {
        const input = document.getElementById('liveSearchInput');
        setTimeout(() => input.focus(), 50);
      }
    }

    function limpiarBusquedaCatalogo() {
      const input = document.getElementById('liveSearchInput');
      if (input) input.value = '';
      filtrarPorTexto('');
      try {
        const url = new URL(window.location.href);
        if (url.searchParams.has('q')) {
          url.searchParams.delete('q');
          window.history.replaceState({}, '', url.toString());
        }
      } catch (e) {}
    }

    function cerrarBuscadorRapido() {
      const input = document.getElementById('liveSearchInput');
      if (input && input.value.trim() !== '') {
        limpiarBusquedaCatalogo();
        input.focus();
        return;
      }
      document.getElementById('searchBarOverlay').classList.add('hidden');
      limpiarBusquedaCatalogo();
    }

    const MARCAS_CATALOGO = <?= json_encode(array_values(array_map(fn($m) => $m['nombre'], $marcas_disponibles)), JSON_UNESCAPED_UNICODE) ?>;

    function filtrarPorTexto(q) {
      const rawQuery = String(q || '').trim();
      const query = normalizarTextoBusqueda(rawQuery);
      const words = query.split(/\s+/).filter(Boolean);
      const wrappers = document.querySelectorAll('main [data-cat-section]');
      const subBloquesSets = document.querySelectorAll('#sets-damas, #sets-caballeros');
      let visibles = 0;

      // Detectar si lo escrito coincide con una marca existente para mostrar los perfumes de esa marca sin duplicar variantes
      const esFiltroMarcaExacto = (query !== '' && MARCAS_CATALOGO.some(m => normalizarTextoBusqueda(m) === query));

      if (query !== '') {
        // Buscar en todas las categorías base (evitando duplicar resultados de descuentos)
        wrappers.forEach(w => {
          const secCat = w.getAttribute('data-cat-section');
          if (secCat === 'descuentos') {
            w.classList.add('hidden');
            return;
          }
          w.classList.remove('hidden');
          const cardsW = w.querySelectorAll('.product-card');
          cardsW.forEach(card => {
            const marcaCard = normalizarTextoBusqueda(card.getAttribute('data-marca') || '');
            const searchBlob = normalizarTextoBusqueda(card.getAttribute('data-search') || card.textContent || '');
            let matches = false;
            if (esFiltroMarcaExacto) {
              matches = !card.classList.contains('variant-card') && (marcaCard === query || words.every(wrd => searchBlob.includes(wrd)));
            } else {
              matches = words.every(wrd => searchBlob.includes(wrd));
            }
            if (matches) {
              card.style.display = 'block';
              visibles++;
            } else {
              card.style.display = 'none';
            }
          });

          // Evaluar promos con regalía si existen dentro de este wrapper
          w.querySelectorAll('[data-promo-regalia-id]').forEach(prCard => {
            const blob = normalizarTextoBusqueda(prCard.getAttribute('data-search') || prCard.textContent || '');
            const matches = words.every(wrd => blob.includes(wrd));
            prCard.style.display = matches ? 'block' : 'none';
            if (matches) visibles++;
          });

          let algunVisibleEnWrapper = false;
          w.querySelectorAll('section').forEach(s => {
            const itemsSec = s.querySelectorAll('.product-card, [data-promo-regalia-id]');
            const tieneCoinc = Array.from(itemsSec).some(c => c.style.display !== 'none');
            s.style.display = tieneCoinc ? 'block' : 'none';
            if (tieneCoinc) algunVisibleEnWrapper = true;
          });
          w.classList.toggle('hidden', !algunVisibleEnWrapper);
        });

        subBloquesSets.forEach(sub => {
          const tieneCoinc = Array.from(sub.querySelectorAll('.product-card')).some(c => c.style.display !== 'none');
          sub.style.display = tieneCoinc ? '' : 'none';
        });
      } else {
        document.querySelectorAll('main .product-card').forEach(card => {
          card.style.display = card.classList.contains('variant-card') ? 'none' : 'block';
        });
        document.querySelectorAll('main [data-promo-regalia-id]').forEach(prCard => {
          prCard.style.display = '';
        });
        subBloquesSets.forEach(sub => { sub.style.display = ''; });
        aplicarCategoriaCatalogo(CATEGORIA_ACTIVA, false);
      }

      const noRes = document.getElementById('noResultsMsg');
      const noResTxt = document.getElementById('noResultsText');
      if (noRes) {
        if (noResTxt && rawQuery !== '') {
          noResTxt.innerHTML = `No encontramos fragancias para <b>"${rawQuery.replace(/</g, '&lt;')}"</b>.`;
        }
        noRes.classList.toggle('hidden', visibles > 0 || query === '');
      }
    }

    document.addEventListener('DOMContentLoaded', function () {
      if (BUSQUEDA_INICIAL_CATALOGO) {
        filtrarPorTexto(BUSQUEDA_INICIAL_CATALOGO);
      }
    });

    let cantidadModal = 1;
    let productoModalActual = null;
    let tipoPrecioModal = 'detalle';

    function obtenerStockModalActual() {
      if (!productoModalActual) return 0;
      const raw = varianteSeleccionada
        ? varianteSeleccionada.stock_actual
        : productoModalActual.stock_actual;
      return Math.max(0, parseInt(raw ?? 0, 10) || 0);
    }

    function obtenerPrecioModalActual() {
      if (!productoModalActual) {
        return { tipo: 'detalle', precio: 0, origPrice: 0, tienePromo: false };
      }
      const p = productoModalActual;
      const v = varianteSeleccionada;
      const precioDetalle = v ? parseFloat(v.precio_promo || v.precio_venta || 0) : parseFloat(p.precio_promo || p.precio_venta || 0);
      const origPrice = v ? parseFloat(v.precio_venta || 0) : parseFloat(p.precio_venta || 0);
      const precioMayor = v ? parseFloat(v.precio_mayorista || 0) : parseFloat(p.precio_mayorista || 0);
      const tienePromo = (v ? v.tiene_promo : p.tiene_promo) && (origPrice > precioDetalle);

      if (tipoPrecioModal === 'mayorista' && precioMayor > 0) {
        return { tipo: 'mayorista', precio: precioMayor, origPrice: 0, tienePromo: false };
      }
      return { tipo: 'detalle', precio: precioDetalle, origPrice: origPrice, tienePromo: tienePromo };
    }

    function seleccionarTipoPrecioModal(tipo) {
      if (!productoModalActual) return;
      const v = varianteSeleccionada;
      const curMayor = v ? parseFloat(v.precio_mayorista || 0) : parseFloat(productoModalActual.precio_mayorista || 0);
      tipoPrecioModal = (tipo === 'mayorista' && curMayor > 0) ? 'mayorista' : 'detalle';

      const optDet   = document.getElementById('modalPriceOptDetalle');
      const optMay   = document.getElementById('modalPriceOptMayor');
      const radioDet = document.getElementById('modalRadioDetalle');
      const radioMay = document.getElementById('modalRadioMayor');
      const hintEl   = document.getElementById('modalPriceSelectHint');

      if (curMayor <= 0) {
        if (hintEl) hintEl.classList.add('hidden');
        if (optMay) optMay.classList.add('hidden');
        if (optDet) {
          optDet.className = 'col-span-2 text-left p-2.5 sm:p-3 rounded-xl border border-stone-200/80 bg-stone-50/95 flex flex-col justify-between min-w-0 cursor-default';
        }
        if (radioDet) radioDet.classList.add('hidden');
      } else {
        if (hintEl) hintEl.classList.remove('hidden');
        if (optMay) optMay.classList.remove('hidden');
        if (radioDet) radioDet.classList.remove('hidden');

        const esMayor = (tipoPrecioModal === 'mayorista');
        if (optDet) {
          optDet.className = esMayor
            ? 'text-left p-2 sm:p-2.5 rounded-xl border border-stone-200 bg-stone-50/80 hover:border-stone-400 transition-all cursor-pointer flex flex-col justify-between min-w-0 opacity-80 hover:opacity-100'
            : 'text-left p-2 sm:p-2.5 rounded-xl border-2 border-brand bg-white ring-2 ring-brand/10 shadow-2xs transition-all cursor-pointer flex flex-col justify-between min-w-0';
        }
        if (optMay) {
          optMay.className = esMayor
            ? 'text-left p-2 sm:p-2.5 rounded-xl border-2 border-amber-500 bg-amber-50/75 ring-2 ring-amber-400/25 shadow-2xs transition-all cursor-pointer flex flex-col justify-between min-w-0'
            : 'text-left p-2 sm:p-2.5 rounded-xl border border-stone-200 bg-stone-50/80 hover:border-amber-400 hover:bg-amber-50/40 transition-all cursor-pointer flex flex-col justify-between min-w-0 opacity-85 hover:opacity-100';
        }
        if (radioDet) {
          radioDet.className = esMayor
            ? 'w-3.5 h-3.5 rounded-full border-2 border-stone-300 flex items-center justify-center shrink-0'
            : 'w-3.5 h-3.5 rounded-full border-2 border-brand flex items-center justify-center shrink-0';
          const dotD = radioDet.querySelector('span');
          if (dotD) dotD.classList.toggle('hidden', esMayor);
        }
        if (radioMay) {
          radioMay.className = esMayor
            ? 'w-3.5 h-3.5 rounded-full border-2 border-amber-600 flex items-center justify-center shrink-0'
            : 'w-3.5 h-3.5 rounded-full border-2 border-stone-300 flex items-center justify-center shrink-0';
          const dotM = radioMay.querySelector('span');
          if (dotM) dotM.classList.toggle('hidden', !esMayor);
        }
      }

      actualizarSubtotalModal();
    }

    function cambiarCantidadModal(delta) {
      const maxDisp = obtenerStockModalActual();
      if (maxDisp <= 0) {
        mostrarToast('Este producto está agotado por el momento');
        return;
      }
      const next = cantidadModal + delta;
      if (delta > 0 && next > maxDisp) {
        mostrarToast(`Solo hay ${maxDisp} ${maxDisp === 1 ? 'unidad disponible' : 'unidades disponibles'}`);
        return;
      }
      cantidadModal = Math.max(1, Math.min(maxDisp, next));
      const qtyEl = document.getElementById('modalQuantityDisplay');
      if (qtyEl) qtyEl.innerText = cantidadModal;
      actualizarSubtotalModal();
    }

    function actualizarSubtotalModal() {
      if (!productoModalActual) return;
      const subtotalEl = document.getElementById('modalSubtotalLive');
      if (!subtotalEl) return;

      const infoP = obtenerPrecioModalActual();
      const total = infoP.precio * cantidadModal;
      if (infoP.tipo === 'mayorista') {
        subtotalEl.innerText = cantidadModal > 1
          ? `Por mayor: C$ ${total.toFixed(2)}`
          : `Tarifa por mayor`;
        subtotalEl.className = 'text-[11px] sm:text-xs text-amber-800 font-bold ml-auto tabular-nums';
        subtotalEl.classList.remove('hidden');
      } else if (cantidadModal > 1) {
        subtotalEl.innerText = `Subtotal: C$ ${total.toFixed(2)}`;
        subtotalEl.className = 'text-[11px] sm:text-xs text-brand font-bold ml-auto tabular-nums';
        subtotalEl.classList.remove('hidden');
      } else {
        subtotalEl.innerText = '';
        subtotalEl.classList.add('hidden');
      }
    }

    function generarTicketWhatsApp(items, totalCordobas, esDirecto = false) {
      let msg = `*✨ SOLICITUD DE PEDIDO - GARAGON PARFUMS ✨*\n\n`;
      msg += esDirecto 
        ? `👋 *Hola, deseo cotizar / adquirir este perfume:*\n\n`
        : `👋 *Hola, deseo cotizar / adquirir los siguientes productos:*\n\n`;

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
        if (item.tipoPrecio === 'MAYORISTA') {
          msg += `   • 🏷️ Tipo de precio: *Por mayor*${item.precioUnitario ? ` (C$ ${Number(item.precioUnitario).toFixed(2)} c/u)` : ''}\n`;
        } else {
          msg += `   • Tipo de precio: Al detalle / unitario${item.precioUnitario ? ` (C$ ${Number(item.precioUnitario).toFixed(2)} c/u)` : ''}\n`;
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

    function comprarModalPorWhatsapp() {
      if (!productoModalActual) return;
      if (obtenerStockModalActual() <= 0) return;
      const p = productoModalActual;
      const v = varianteSeleccionada;
      const infoP = obtenerPrecioModalActual();
      const esMayorista = (infoP.tipo === 'mayorista');
      const precioUnitCord = infoP.precio;
      const totalCord = precioUnitCord * cantidadModal;

      const presentacionTxt = v ? (v.nombre_variante || v.nombre || 'Variante') : (p.genero || 'Estándar Principal');
      const skuTxt = v ? (v.sku_variante || p.sku || 'S/N') : (p.sku || 'S/N');

      let promoInfo = '';
      if (!esMayorista && infoP.tienePromo) {
        const badge = v ? v.descuento_badge : p.descuento_badge;
        promoInfo = `Oferta: ${badge ? badge : 'Especial'} (~C$ ${infoP.origPrice.toFixed(2)}~)`;
      }

      const item = {
        nombre: p.nombre,
        presentacion: presentacionTxt,
        sku: skuTxt,
        cantidad: cantidadModal,
        precioUnitario: precioUnitCord,
        tipoPrecio: esMayorista ? 'MAYORISTA' : 'DETALLE',
        subtotalCordobas: totalCord,
        promoInfo: promoInfo
      };

      const msg = generarTicketWhatsApp([item], totalCord, true);
      window.open(`https://wa.me/${WHATSAPP_TIENDA}?text=${encodeURIComponent(msg)}`, '_blank');
    }

    // Modal Vista Rápida (con organización y detalle de variantes)
    function abrirModalRapido(prodId, varianteId = null) {
      const p = window.PRODUCTOS_MAP[prodId];
      if (!p) return;

      productoModalActual = p;
      cantidadModal = 1;
      tipoPrecioModal = 'detalle';
      const qtyEl = document.getElementById('modalQuantityDisplay');
      if (qtyEl) qtyEl.innerText = '1';

      const modal = document.getElementById('quickViewModal');
      const backdrop = document.getElementById('backdropOverlay');

      // Buscar si se especificó una variante directa (o elegir la primera variante si el producto base está en 0)
      let targetVariant = null;
      if (varianteId && p.variantes && p.variantes.length > 0) {
        targetVariant = p.variantes.find(v => parseInt(v.id, 10) === parseInt(varianteId, 10));
      } else if (parseInt(p.stock_actual ?? 0, 10) <= 0 && p.variantes && p.variantes.length > 0) {
        targetVariant = p.variantes[0];
      }

      // Elementos visuales del modal
      const brandEl = document.getElementById('modalProductBrand');
      const catEl = document.getElementById('modalProductCategory');
      const skuEl = document.getElementById('modalProductSku');
      const nameEl = document.getElementById('modalProductName');
      const imgEl = document.getElementById('modalProductImg');
      const priceEl = document.getElementById('modalProductPrice');
      const priceOriginalEl = document.getElementById('modalProductPriceOriginal');
      const discountTagEl = document.getElementById('modalProductDiscountTag');
      const priceDolarEl = document.getElementById('modalProductPriceDolar');
      const wsEl = document.getElementById('modalProductWholesalePrice');
      const wsDolarEl = document.getElementById('modalProductWholesaleDolar');
      const descContainer = document.getElementById('modalProductDescContainer');
      const descEl = document.getElementById('modalProductDesc');

      let regaliaBox = document.getElementById('modalProductRegaliaNotice');
      if (!regaliaBox && descContainer && descContainer.parentNode) {
        regaliaBox = document.createElement('div');
        regaliaBox.id = 'modalProductRegaliaNotice';
        regaliaBox.className = 'hidden mb-3 space-y-1.5';
        descContainer.parentNode.insertBefore(regaliaBox, descContainer);
      }
      if (regaliaBox) {
        if (Array.isArray(p.promos_regalia) && p.promos_regalia.length > 0) {
          regaliaBox.innerHTML = p.promos_regalia.map(pr => `
            <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-[11px] flex items-start gap-2">
              <span class="text-sm leading-none">🎁</span>
              <div>
                <span class="font-extrabold uppercase text-[10px] block text-emerald-800">${pr.nombre}</span>
                <span>${pr.condicion_texto} → Llévate <b>${pr.regalo_cantidad}x ${pr.regalo_nombre} GRATIS</b>.</span>
              </div>
            </div>
          `).join('');
          regaliaBox.classList.remove('hidden');
        } else {
          regaliaBox.innerHTML = '';
          regaliaBox.classList.add('hidden');
        }
      }
      const specMedida = document.getElementById('modalSpecMedida');
      const specColor = document.getElementById('modalSpecColor');
      const discountBadge = document.getElementById('modalDiscountBadge');
      const variantTag = document.getElementById('modalVariantSelectedTag');
      const thumbRow = document.getElementById('modalThumbnailsRow');
      const thumbTip = document.getElementById('modalThumbTip');

      if (brandEl) {
        brandEl.innerText = p.marca_nombre || (p.categoria_nombre || 'Perfume');
      }
      if (catEl) {
        catEl.innerText = (p.categoria_nombre ? `• ${p.categoria_nombre}` : '') + (p.genero ? ` (${p.genero})` : '');
      }
      if (nameEl) {
        nameEl.innerText = p.nombre;
      }
      
      // Descripción tomada directamente de la base de datos (sin textos inventados)
      const descTexto = (p.descripcion || '').trim();
      if (descContainer && descEl) {
        if (descTexto) {
          descEl.innerText = descTexto;
          descContainer.classList.remove('hidden');
        } else {
          descContainer.classList.add('hidden');
        }
      }

      function aplicarSeleccion(v) {
        varianteSeleccionada = v;
        const curImg = (v && v.imagen_url) ? v.imagen_url : p.imagen_url;
        const curNombre = (v && v.nombre_variante) ? v.nombre_variante : p.nombre;
        const curSku = (v && v.sku_variante) ? v.sku_variante : (p.sku || 'S/N');
        const curPrice = v ? parseFloat(v.precio_promo || v.precio_venta || 0) : parseFloat(p.precio_promo || p.precio_venta || 0);
        const origPrice = v ? parseFloat(v.precio_venta || 0) : parseFloat(p.precio_venta || 0);
        const curMayor = v ? parseFloat(v.precio_mayorista || 0) : parseFloat(p.precio_mayorista || 0);
        const curMedida = (v && v.medida) ? v.medida : 'Tamaño Estándar';
        const curColorReal = ((v && v.color) ? String(v.color) : (p.color ? String(p.color) : '')).trim();
        const curColorLabel = curColorReal ? 'Color / Tono' : 'Género';
        const curColor = curColorReal || (p.genero || 'Unisex');
        const curStock = Math.max(0, parseInt((v ? v.stock_actual : p.stock_actual) ?? 0, 10) || 0);
        const tienePromo = (v ? v.tiene_promo : p.tiene_promo) && (origPrice > curPrice);
        const badgeDesc = v ? v.descuento_badge : p.descuento_badge;

        // Actualizar indicador amigable de disponibilidad (sin jerga técnica)
        const stockBadgeEl = document.getElementById('modalStockBadge');
        const stockDotEl   = document.getElementById('modalStockDot');
        const stockTextEl  = document.getElementById('modalStockText');
        const addBtnEl     = document.getElementById('modalAddBtn');
        const waBtnEl      = document.getElementById('modalWhatsappBtn');

        if (stockBadgeEl && stockDotEl && stockTextEl) {
          if (curStock <= 0) {
            stockBadgeEl.className = 'mt-1.5 inline-flex items-center gap-1.5 self-start px-2.5 py-0.5 sm:py-1 rounded-full text-[10.5px] sm:text-[11px] font-semibold border bg-stone-100 text-stone-600 border-stone-200';
            stockDotEl.className = 'w-1.5 h-1.5 rounded-full bg-stone-400 shrink-0';
            stockTextEl.innerText = 'Agotado por el momento';
          } else if (curStock === 1) {
            stockBadgeEl.className = 'mt-1.5 inline-flex items-center gap-1.5 self-start px-2.5 py-0.5 sm:py-1 rounded-full text-[10.5px] sm:text-[11px] font-semibold border bg-rose-50 text-rose-700 border-rose-200';
            stockDotEl.className = 'w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse shrink-0';
            stockTextEl.innerText = '¡Última unidad disponible!';
          } else if (curStock <= 5) {
            stockBadgeEl.className = 'mt-1.5 inline-flex items-center gap-1.5 self-start px-2.5 py-0.5 sm:py-1 rounded-full text-[10.5px] sm:text-[11px] font-semibold border bg-amber-50 text-amber-800 border-amber-200';
            stockDotEl.className = 'w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0';
            stockTextEl.innerText = `¡Solo quedan ${curStock} unidades disponibles!`;
          } else {
            stockBadgeEl.className = 'mt-1.5 inline-flex items-center gap-1.5 self-start px-2.5 py-0.5 sm:py-1 rounded-full text-[10.5px] sm:text-[11px] font-semibold border bg-emerald-50 text-emerald-800 border-emerald-200/80';
            stockDotEl.className = 'w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0';
            stockTextEl.innerText = `${curStock} unidades disponibles`;
          }
        }

        if (addBtnEl) addBtnEl.disabled = (curStock <= 0);
        if (waBtnEl)  waBtnEl.disabled  = (curStock <= 0);

        if (curStock > 0 && cantidadModal > curStock) {
          cantidadModal = curStock;
          const qEl = document.getElementById('modalQuantityDisplay');
          if (qEl) qEl.innerText = cantidadModal;
        }

        if (imgEl) imgEl.src = curImg;
        if (nameEl) nameEl.innerText = curNombre;
        if (skuEl) skuEl.innerText = `SKU: ${curSku}`;

        if (priceEl) {
          priceEl.innerText = `C$ ${curPrice.toFixed(2)}`;
          if (tienePromo) {
            priceEl.classList.remove('text-brand');
            priceEl.classList.add('text-rose-600');
          } else {
            priceEl.classList.remove('text-rose-600');
            priceEl.classList.add('text-brand');
          }
        }

        if (priceOriginalEl) {
          if (tienePromo && origPrice > 0) {
            priceOriginalEl.innerText = `C$ ${origPrice.toFixed(2)}`;
            priceOriginalEl.classList.remove('hidden');
          } else {
            priceOriginalEl.classList.add('hidden');
          }
        }

        if (discountTagEl) {
          if (tienePromo && badgeDesc) {
            discountTagEl.innerText = badgeDesc;
            discountTagEl.classList.remove('hidden');
          } else {
            discountTagEl.classList.add('hidden');
          }
        }

        if (priceDolarEl) priceDolarEl.innerText = `≈ $${(curPrice / TASA_CAMBIO).toFixed(2)} USD`;
        if (specMedida) specMedida.innerText = curMedida;
        const specColorLabel = document.getElementById('modalSpecColorLabel');
        if (specColorLabel) specColorLabel.innerText = curColorLabel;
        if (specColor) specColor.innerText = curColor;

        if (wsEl) {
          wsEl.innerText = curMayor > 0 ? `C$ ${curMayor.toFixed(2)}` : '';
        }
        if (wsDolarEl) {
          wsDolarEl.innerText = curMayor > 0 ? `≈ $${(curMayor / TASA_CAMBIO).toFixed(2)} USD` : '';
        }
        seleccionarTipoPrecioModal(curMayor > 0 ? tipoPrecioModal : 'detalle');

        // Badges flotantes sobre la foto
        if (discountBadge) {
          if (tienePromo && badgeDesc) {
            discountBadge.innerText = badgeDesc;
            discountBadge.classList.remove('hidden');
          } else {
            discountBadge.classList.add('hidden');
          }
        }

        if (variantTag) {
          if (v) {
            variantTag.innerText = v.nombre_variante || 'Variante';
            variantTag.classList.remove('hidden');
          } else {
            variantTag.classList.add('hidden');
          }
        }

        // Resaltar miniatura activa
        document.querySelectorAll('#modalThumbnailsRow button').forEach(tb => {
          const tbVarId = tb.getAttribute('data-var-id');
          if ((v && tbVarId == v.id) || (!v && tbVarId === 'base')) {
            tb.className = 'w-10 h-11 md:w-12 md:h-14 rounded-xl p-1 bg-white border-2 border-brand-rose ring-2 ring-brand-rose/35 shrink-0 cursor-pointer transition-all duration-200 transform scale-105';
          } else {
            tb.className = 'w-10 h-11 md:w-12 md:h-14 rounded-xl p-1 bg-stone-100 border border-stone-200 shrink-0 cursor-pointer opacity-70 hover:opacity-100 transition-all duration-200';
          }
        });

        // Actualizar índice y contador de la galería del modal
        if (Array.isArray(window.__modalGaleriaItems) && window.__modalGaleriaItems.length > 0) {
          const idxActual = window.__modalGaleriaItems.findIndex(it => (v ? it.id == v.id : it.id === 'base'));
          window.__modalGaleriaIdx = idxActual >= 0 ? idxActual : 0;
          const counterEl = document.getElementById('modalGalleryCounter');
          if (counterEl && window.__modalGaleriaItems.length > 1) {
            counterEl.textContent = `${window.__modalGaleriaIdx + 1} / ${window.__modalGaleriaItems.length}`;
          }
        }

        actualizarSubtotalModal();
      }

      window.__modalAplicarSeleccion = aplicarSeleccion;

      // Generar fila de miniaturas interactivas (Frasco base + variantes)
      const itemsGaleria = [];
      itemsGaleria.push({
        id: 'base',
        nombre: p.nombre,
        img: p.imagen_url,
        obj: null
      });

      if (p.variantes && p.variantes.length > 0) {
        p.variantes.forEach(v => {
          if (v.imagen_url) {
            itemsGaleria.push({
              id: v.id,
              nombre: v.nombre_variante || 'Variante',
              img: v.imagen_url,
              obj: v
            });
          }
        });
      }

      window.__modalGaleriaItems = itemsGaleria;
      window.__modalGaleriaIdx = 0;

      const prevBtnM = document.getElementById('modalPrevImgBtn');
      const nextBtnM = document.getElementById('modalNextImgBtn');
      const counterM = document.getElementById('modalGalleryCounter');
      const tieneMulti = itemsGaleria.length > 1;
      if (prevBtnM) { prevBtnM.classList.toggle('hidden', !tieneMulti); prevBtnM.classList.toggle('flex', tieneMulti); }
      if (nextBtnM) { nextBtnM.classList.toggle('hidden', !tieneMulti); nextBtnM.classList.toggle('flex', tieneMulti); }
      if (counterM) { counterM.classList.toggle('hidden', !tieneMulti); }

      const thumbWrap = document.getElementById('modalThumbnailsWrapper');
      if (thumbRow) {
        thumbRow.innerHTML = '';
        if (tieneMulti) {
          if (thumbWrap) { thumbWrap.classList.remove('hidden'); thumbWrap.classList.add('flex'); }
          itemsGaleria.forEach(item => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('data-var-id', item.id);
            btn.title = item.nombre;
            btn.className = 'w-10 h-11 md:w-12 md:h-14 rounded-xl p-1 bg-stone-100 border border-stone-200 shrink-0 cursor-pointer opacity-70 hover:opacity-100 transition-all duration-200';
            btn.innerHTML = `<img src="${item.img}" alt="${item.nombre}" loading="lazy" decoding="async" class="w-full h-full object-contain mix-blend-multiply" onerror="this.src='<?= BASE_PATH ?>/assets/img/logo_GG_transparente.png';">`;
            btn.onclick = () => aplicarSeleccion(item.obj);
            thumbRow.appendChild(btn);
          });
        } else {
          if (thumbWrap) { thumbWrap.classList.add('hidden'); thumbWrap.classList.remove('flex'); }
        }
      }

      // Aplicar estado inicial (la variante directa si se especificó, o el perfume base)
      aplicarSeleccion(targetVariant);

      // Botón Añadir a la Bolsa
      const addBtn = document.getElementById('modalAddBtn');
      if (addBtn) {
        addBtn.onclick = () => {
          if (obtenerStockModalActual() <= 0) return;
          agregarAlCarrito(p, varianteSeleccionada, cantidadModal, tipoPrecioModal);
          cerrarQuickViewModal();
        };
      }

      modal.classList.remove('hidden');
      modal.classList.add('flex');
      backdrop.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
    }

    function cerrarQuickViewModal() {
      const modal = document.getElementById('quickViewModal');
      const backdrop = document.getElementById('backdropOverlay');
      if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
      }
      if (backdrop) {
        backdrop.classList.add('hidden');
      }
      document.body.style.overflow = '';
    }

    // Carrito
    function guardarCarrito() {
      localStorage.setItem('glance_cart', JSON.stringify(carrito));
      renderizarCarrito();
    }

    function agregarAlCarrito(p, variante = null, cant = 1, tipoPrecio = 'detalle') {
      const cantidad = Math.max(1, parseInt(cant || 1, 10));
      const precioMayor = variante ? parseFloat(variante.precio_mayorista || 0) : parseFloat(p.precio_mayorista || 0);
      const esMayorista = (tipoPrecio === 'mayorista' && precioMayor > 0);
      const precioUnit = esMayorista
        ? precioMayor
        : (variante ? parseFloat(variante.precio_promo || variante.precio_venta) : parseFloat(p.precio_promo || p.precio_venta));
      const baseUid = variante ? `var_${variante.id}` : `prod_${p.id}`;
      const uid = esMayorista ? `${baseUid}_mayor` : baseUid;
      const presentacion = variante ? (variante.nombre_variante || variante.nombre || 'Variante') : 'Frasco Oficial';
      const imgItem = (variante && variante.imagen_url) ? variante.imagen_url : p.imagen_url;
      const skuItem = (variante && variante.sku_variante) ? variante.sku_variante : (p.sku || 'S/N');

      const idx = carrito.findIndex(i => i.uid === uid);
      if (idx > -1) {
        carrito[idx].cantidad += cantidad;
      } else {
        carrito.push({
          uid: uid,
          id: p.id,
          nombre: p.nombre,
          genero: p.genero || 'Mujer',
          presentacion: presentacion,
          sku: skuItem,
          precio: precioUnit,
          tipo_precio: esMayorista ? 'MAYORISTA' : 'DETALLE',
          imagen: imgItem,
          cantidad: cantidad
        });
      }

      guardarCarrito();
      const etqTarifa = esMayorista ? ' · Por mayor' : '';
      const txtNombre = variante ? `${p.nombre} (${presentacion}${etqTarifa})` : `${p.nombre}${etqTarifa ? ` (${etqTarifa.replace(' · ', '')})` : ''}`;
      mostrarToast(`${cantidad > 1 ? cantidad + 'x ' : ''}${txtNombre} agregado a la bolsa`, true);
      const badge = document.getElementById('cartCountBadge');
      if (badge) {
        badge.classList.add('scale-125');
        setTimeout(() => badge.classList.remove('scale-125'), 260);
      }
    }

    function cambiarCantidad(uid, delta) {
      const idx = carrito.findIndex(i => i.uid === uid);
      if (idx > -1) {
        carrito[idx].cantidad += delta;
        if (carrito[idx].cantidad <= 0) {
          carrito.splice(idx, 1);
        }
        guardarCarrito();
      }
    }

    function eliminarItem(uid) {
      carrito = carrito.filter(i => i.uid !== uid);
      guardarCarrito();
    }

    function vaciarCarrito() {
      if (carrito.length === 0) return;
      carrito = [];
      guardarCarrito();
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

      if (subtotalEl) subtotalEl.innerText = `C$ ${totalDinero.toFixed(2)}`;
      if (totalEl) totalEl.innerText = `C$ ${totalDinero.toFixed(2)}`;
      if (totalCordEl) totalCordEl.innerText = `Aprox. $${(totalDinero / TASA_CAMBIO).toFixed(2)} USD`;

      if (btnCheckout) {
        btnCheckout.disabled = (totalItems === 0);
        btnCheckout.classList.toggle('opacity-50', totalItems === 0);
        btnCheckout.classList.toggle('pointer-events-none', totalItems === 0);
      }

      if (!cont) return;

      if (carrito.length === 0) {
        cont.innerHTML = `
          <div class="text-center py-16 px-4 flex flex-col items-center justify-center gap-2">
            <svg class="w-12 h-12 text-brand-muted/40 stroke-current stroke-[1.5]" viewBox="0 0 24 24" fill="none">
              <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <path d="M16 10a4 4 0 0 1-8 0"></path>
            </svg>
            <h4 class="font-serif text-sm font-semibold tracking-card uppercase text-brand mt-1">Tu bolsa está vacía</h4>
            <p class="text-xs text-brand-muted max-w-xs">Explora nuestra colección y añade tus fragancias favoritas.</p>
          </div>
        `;
        return;
      }

      let html = '';
      carrito.forEach(item => {
        const itemSubtotal = item.precio * item.cantidad;
        html += `
          <div class="flex items-center gap-3 p-2.5 rounded bg-brand-soft border border-brand-border/60">
            <div class="w-14 h-14 rounded bg-white overflow-hidden flex items-center justify-center shrink-0 p-1">
              <img src="${item.imagen}" alt="${item.nombre}" loading="lazy" decoding="async" class="w-full h-full object-contain mix-blend-multiply" onerror="this.src='<?= BASE_PATH ?>/assets/img/logo_GG_transparente.png';">
            </div>

            <div class="flex-1 min-w-0">
              <h4 class="font-semibold text-xs text-brand uppercase truncate">${item.nombre}</h4>
              <p class="text-[10px] text-brand-muted mt-0.5 flex items-center gap-1 flex-wrap">
                <span>${item.presentacion}</span>
                ${item.tipo_precio === 'MAYORISTA'
                  ? '<span class="inline-block px-1.5 py-0.2 rounded bg-amber-100 text-amber-900 font-bold text-[9px] uppercase tracking-wider">Por mayor</span>'
                  : '<span class="inline-block px-1.5 py-0.2 rounded bg-stone-100 text-stone-600 font-semibold text-[9px] uppercase tracking-wider">Al detalle</span>'}
              </p>
              <div class="flex items-center justify-between mt-1.5">
                <span class="font-semibold text-xs text-brand-rose">C$ ${itemSubtotal.toFixed(2)}</span>
                <div class="flex items-center gap-1.5 bg-white border border-brand-border rounded px-1.5 py-0.5">
                  <button type="button" onclick="cambiarCantidad('${item.uid}', -1)" class="text-xs font-bold text-brand-muted hover:text-brand px-1 cursor-pointer">-</button>
                  <span class="text-xs font-medium px-1">${item.cantidad}</span>
                  <button type="button" onclick="cambiarCantidad('${item.uid}', 1)" class="text-xs font-bold text-brand-muted hover:text-brand px-1 cursor-pointer">+</button>
                </div>
              </div>
            </div>

            <button type="button" onclick="eliminarItem('${item.uid}')" class="text-brand-muted hover:text-brand-rose p-1 text-xs cursor-pointer" title="Quitar">
              ✕
            </button>
          </div>
        `;
      });

      const bannerRegalias = (typeof renderBannerRegaliasEnBolsaWeb === 'function')
        ? renderBannerRegaliasEnBolsaWeb(carrito)
        : '';
      cont.innerHTML = bannerRegalias + html;
    }

    function abrirCarritoDrawer() {
      document.getElementById('cartDrawer').classList.remove('translate-x-full');
      document.getElementById('backdropOverlay').classList.remove('hidden');
      renderizarCarrito();
    }

    function cerrarCarritoDrawer() {
      document.getElementById('cartDrawer').classList.add('translate-x-full');
      document.getElementById('backdropOverlay').classList.add('hidden');
    }

    function abrirMenuDrawer() {
      document.getElementById('menuDrawer').classList.remove('-translate-x-full');
      document.getElementById('backdropOverlay').classList.remove('hidden');
    }

    function cerrarMenuDrawer() {
      document.getElementById('menuDrawer').classList.add('-translate-x-full');
      document.getElementById('backdropOverlay').classList.add('hidden');
    }

    function cerrarTodo() {
      cerrarMenuDrawer();
      cerrarCarritoDrawer();
      cerrarQuickViewModal();
      document.getElementById('backdropOverlay').classList.add('hidden');
    }

    function enviarPedidoWhatsApp() {
      if (carrito.length === 0) return;

      let totalCord = 0;
      const items = [];

      carrito.forEach((i) => {
        const subCord = i.precio * i.cantidad;
        totalCord += subCord;
        items.push({
          nombre: i.nombre,
          presentacion: i.presentacion,
          sku: i.sku || 'S/N',
          cantidad: i.cantidad,
          precioUnitario: i.precio,
          tipoPrecio: i.tipo_precio === 'MAYORISTA' ? 'MAYORISTA' : 'DETALLE',
          subtotalCordobas: subCord,
          promoInfo: ''
        });
      });

      let msg = generarTicketWhatsApp(items, totalCord, false);
      if (typeof textoRegaliasWhatsAppWeb === 'function') {
        msg += textoRegaliasWhatsAppWeb(carrito);
      }
      const url = `https://wa.me/${WHATSAPP_TIENDA}?text=${encodeURIComponent(msg)}`;
      window.open(url, '_blank');

      cerrarCarritoDrawer();
      carrito = [];
      guardarCarrito();
    }

    let __toastTimer = null;
    function ocultarToast() {
      const toast = document.getElementById('toastNotification');
      if (!toast) return;
      toast.classList.add('-translate-y-6', 'opacity-0', 'pointer-events-none');
      toast.classList.remove('pointer-events-auto');
    }
    function mostrarToast(msg, mostrarVerBolsa = false) {
      const toast = document.getElementById('toastNotification');
      const msgEl = document.getElementById('toastMsg');
      const btnBolsa = document.getElementById('toastCartBtn');
      if (!toast || !msgEl) return;

      if (__toastTimer) clearTimeout(__toastTimer);
      msgEl.innerText = msg;
      if (btnBolsa) btnBolsa.classList.toggle('hidden', !mostrarVerBolsa);

      toast.classList.remove('-translate-y-6', 'opacity-0', 'pointer-events-none');
      toast.classList.add('pointer-events-auto');
      __toastTimer = setTimeout(ocultarToast, mostrarVerBolsa ? 3000 : 2400);
    }

    function navegarGaleriaModal(delta) {
      const items = window.__modalGaleriaItems || [];
      if (items.length <= 1 || typeof window.__modalAplicarSeleccion !== 'function') return;
      const nextIdx = (window.__modalGaleriaIdx + delta + items.length) % items.length;
      window.__modalGaleriaIdx = nextIdx;
      window.__modalAplicarSeleccion(items[nextIdx].obj);
    }

    function initGestosModalYScrollTop() {
      const arch = document.getElementById('modalProductArch');
      if (arch) {
        let touchStartX = 0;
        let touchStartY = 0;
        arch.addEventListener('touchstart', (e) => {
          if (e.touches.length !== 1) return;
          touchStartX = e.touches[0].clientX;
          touchStartY = e.touches[0].clientY;
          window.__modalSwiped = false;
        }, { passive: true });
        arch.addEventListener('touchend', (e) => {
          if (!e.changedTouches.length) return;
          const dx = e.changedTouches[0].clientX - touchStartX;
          const dy = e.changedTouches[0].clientY - touchStartY;
          if (Math.abs(dx) > 42 && Math.abs(dx) > Math.abs(dy) * 1.2) {
            window.__modalSwiped = true;
            navegarGaleriaModal(dx < 0 ? 1 : -1);
            setTimeout(() => { window.__modalSwiped = false; }, 220);
          }
        }, { passive: true });
      }

      document.addEventListener('keydown', (e) => {
        const qv = document.getElementById('quickViewModal');
        const qvAbierto = qv && !qv.classList.contains('hidden');
        if (e.key === 'Escape') {
          if (typeof cerrarLightboxImagenWeb === 'function') cerrarLightboxImagenWeb();
          if (typeof cerrarModalPromoRegaliaWeb === 'function') cerrarModalPromoRegaliaWeb();
          cerrarTodo();
        } else if (qvAbierto && e.key === 'ArrowRight') {
          navegarGaleriaModal(1);
        } else if (qvAbierto && e.key === 'ArrowLeft') {
          navegarGaleriaModal(-1);
        }
      });

      const btnTop = document.getElementById('btnScrollTopWeb');
      if (btnTop) {
        const onScroll = () => {
          const mostrar = window.scrollY > 450;
          btnTop.classList.toggle('opacity-0', !mostrar);
          btnTop.classList.toggle('translate-y-4', !mostrar);
          btnTop.classList.toggle('pointer-events-none', !mostrar);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
      }
    }

    document.addEventListener('DOMContentLoaded', () => {
      document.documentElement.classList.remove('dark');
      renderizarCarrito();
      initShimmerImagenes();
      initGestosModalYScrollTop();
      if (window.lucide) {
        lucide.createIcons();
      }
    });
  </script>
  <?php renderScriptPromosRegaliaCarritoWeb($promos_regalia_web, $whatsapp_tienda, $nombre_tienda_web); ?>
</body>
</html>
