<?php
/**
 * Helper compartido para mostrar Promociones con Regalía ("Compra X -> Lleva Y Gratis")
 * en la tienda web pública (home.php, catalogo.php y detalle_produc.php),
 * siguiendo exactamente la línea editorial minimalista de Perfumería Garagon.
 */

if (!function_exists('obtenerPromosRegaliasWeb')) {
    function obtenerPromosRegaliasWeb($conn, ?callable $resolverImgFn = null) {
        $resultado = [
            'promos'       => [],
            'por_producto' => []
        ];
        if (!$conn || $conn->connect_error) {
            return $resultado;
        }

        $sql = "
            SELECT pr.id, pr.nombre, pr.tipo_condicion, pr.modo_productos,
                   pr.cantidad_minima, pr.monto_minimo, pr.filtro_genero,
                   pr.regalo_producto_id, pr.regalo_variante_id, pr.regalo_cantidad,
                   pr.imagen_url AS promo_imagen_url,
                   pr.fecha_inicio, pr.fecha_fin,
                   p.nombre AS regalo_prod_nombre, p.stock_actual AS regalo_prod_stock, p.imagen_url AS regalo_prod_img,
                   vp.nombre_variante AS regalo_var_nombre, vp.medida AS regalo_var_medida,
                   vp.stock_actual AS regalo_var_stock, vp.imagen_url AS regalo_var_img
            FROM promociones_regalias pr
            INNER JOIN productos p ON pr.regalo_producto_id = p.id AND p.activo = 1
            LEFT JOIN variantes_producto vp ON pr.regalo_variante_id = vp.id AND vp.activo = 1
            WHERE pr.activo = 1
              AND (pr.fecha_inicio IS NULL OR pr.fecha_inicio <= CURDATE())
              AND (pr.fecha_fin IS NULL OR pr.fecha_fin >= CURDATE())
            ORDER BY pr.id DESC
        ";
        $res = @$conn->query($sql);
        if (!$res) {
            return $resultado;
        }

        $stmtCond = $conn->prepare("
            SELECT prp.producto_id, prp.variante_id,
                   COALESCE(vp2.nombre_variante, p.nombre) AS prod_nombre,
                   COALESCE(vp2.sku_variante, p.sku) AS prod_sku,
                   COALESCE(vp2.precio_venta, p.precio_venta) AS precio_venta,
                   COALESCE(NULLIF(vp2.imagen_url, ''), p.imagen_url) AS prod_img
            FROM promocion_regalia_productos prp
            INNER JOIN productos p ON prp.producto_id = p.id AND p.activo = 1
            LEFT JOIN variantes_producto vp2 ON prp.variante_id = vp2.id AND vp2.activo = 1
            WHERE prp.promocion_regalia_id = ?
              AND (
                  (prp.variante_id IS NOT NULL AND COALESCE(vp2.stock_actual, 0) > 0)
                  OR (
                      prp.variante_id IS NULL
                      AND (
                          COALESCE(p.stock_actual, 0) > 0
                          OR EXISTS (
                              SELECT 1 FROM variantes_producto vp3
                              WHERE vp3.producto_id = p.id
                                AND vp3.activo = 1
                                AND COALESCE(vp3.stock_actual, 0) > 0
                          )
                      )
                  )
              )
            ORDER BY prod_nombre ASC
        ");

        while ($row = $res->fetch_assoc()) {
            $prId      = intval($row['id']);
            $regVarId  = !empty($row['regalo_variante_id']) ? intval($row['regalo_variante_id']) : null;
            $regCant   = max(1, intval($row['regalo_cantidad'] ?? 1));
            $regStock  = $regVarId ? intval($row['regalo_var_stock'] ?? 0) : intval($row['regalo_prod_stock'] ?? 0);

            // Solo mostrar en la web promos cuyo regalo tenga stock disponible para cumplirlas
            if ($regVarId && empty($row['regalo_var_nombre'])) continue;
            if ($regStock < $regCant) continue;

            $regNombre = $regVarId
                ? ($row['regalo_prod_nombre'] . ' (' . $row['regalo_var_nombre'] . (!empty($row['regalo_var_medida']) ? ' ' . $row['regalo_var_medida'] : '') . ')')
                : $row['regalo_prod_nombre'];

            $rawImg = !empty($row['regalo_var_img']) ? $row['regalo_var_img'] : ($row['regalo_prod_img'] ?? '');
            $regImg = $resolverImgFn ? $resolverImgFn($rawImg) : $rawImg;
            $rawPromoImg = trim((string)($row['promo_imagen_url'] ?? ''));
            $promoImg = $rawPromoImg !== '' ? ($resolverImgFn ? $resolverImgFn($rawPromoImg) : $rawPromoImg) : $regImg;

            $condProds = [];
            $nombresCond = [];
            $comboTotal = 0.0;
            if ($stmtCond) {
                $stmtCond->bind_param("i", $prId);
                $stmtCond->execute();
                $resC = $stmtCond->get_result();
                while ($cp = $resC->fetch_assoc()) {
                    $pImg = $resolverImgFn ? $resolverImgFn($cp['prod_img'] ?? '') : ($cp['prod_img'] ?? '');
                    $pPrecio = floatval($cp['precio_venta'] ?? 0);
                    $comboTotal += $pPrecio;
                    $condProds[] = [
                        'producto_id'  => intval($cp['producto_id']),
                        'variante_id'  => !empty($cp['variante_id']) ? intval($cp['variante_id']) : null,
                        'nombre'       => $cp['prod_nombre'],
                        'sku'          => $cp['prod_sku'] ?? 'S/N',
                        'precio_venta' => $pPrecio,
                        'imagen'       => $pImg
                    ];
                    $nombresCond[] = $cp['prod_nombre'];
                }
            }

            $tipoCond     = strtoupper($row['tipo_condicion'] ?? 'PRODUCTOS');
            $modoProd     = strtoupper($row['modo_productos'] ?? 'TODOS');
            $cantMin      = intval($row['cantidad_minima'] ?? 1);
            $montoMin     = floatval($row['monto_minimo'] ?? 0);
            $filtroGenero = trim($row['filtro_genero'] ?? 'TODOS');

            $mapaGeneros = [
                'Mujer'  => 'en perfumes de Damas',
                'Hombre' => 'en perfumes de Caballeros',
                'Niño'   => 'en perfumes de Niños',
                'Niña'   => 'en perfumes de Niñas',
                'TODOS'  => 'en cualquier perfume'
            ];
            $mapaGenerosCorto = [
                'Mujer'  => 'Damas',
                'Hombre' => 'Caballeros',
                'Niño'   => 'Niños',
                'Niña'   => 'Niñas',
                'TODOS'  => 'Todos'
            ];
            $generoTexto      = $mapaGeneros[$filtroGenero] ?? 'en cualquier perfume';
            $generoTextoCorto = $mapaGenerosCorto[$filtroGenero] ?? 'Todos';

            if ($tipoCond === 'PRODUCTOS') {
                if (empty($condProds)) continue;
                if (count($nombresCond) === 1) {
                    $condTexto = "Por la compra de " . $nombresCond[0];
                } elseif ($modoProd === 'CUALQUIERA') {
                    $condTexto = "Comprando cualquiera de: " . implode(' ó ', $nombresCond);
                } else {
                    $condTexto = "Comprando " . implode(' + ', $nombresCond);
                }
            } elseif ($tipoCond === 'CANTIDAD') {
                if (!empty($nombresCond)) {
                    $condTexto = "Por la compra de {$cantMin} unidades de " . implode(' ó ', $nombresCond);
                } else {
                    $condTexto = "Por la compra de {$cantMin} o más perfumes";
                }
            } else {
                $condTexto = "En compras desde C$ " . number_format($montoMin, 2) . " " . $generoTexto;
            }

            $fechaFinTxt   = !empty($row['fecha_fin']) ? ('Válida hasta el ' . date('d/m/Y', strtotime($row['fecha_fin']))) : 'Vigente hasta agotar existencias';
            $fechaFinCorta = !empty($row['fecha_fin']) ? ('Hasta ' . date('d/m/Y', strtotime($row['fecha_fin']))) : 'Hasta agotar existencias';

            $comboTotalFinal = null;
            if ($tipoCond === 'PRODUCTOS' && $modoProd === 'TODOS' && $comboTotal > 0) {
                $comboTotalFinal = round($comboTotal, 2);
            } elseif ($tipoCond === 'CANTIDAD' && count($condProds) === 1 && $condProds[0]['precio_venta'] > 0) {
                $comboTotalFinal = round($condProds[0]['precio_venta'] * $cantMin, 2);
            }

            $promoData = [
                'id'                  => $prId,
                'nombre'              => $row['nombre'],
                'tipo_condicion'      => $tipoCond,
                'modo_productos'      => $modoProd,
                'cantidad_minima'     => $cantMin,
                'monto_minimo'        => $montoMin,
                'filtro_genero'       => $filtroGenero,
                'filtro_genero_corto' => $generoTextoCorto,
                'productos_condicion' => $condProds,
                'combo_total'         => $comboTotalFinal,
                'condicion_texto'     => $condTexto,
                'regalo_producto_id'  => intval($row['regalo_producto_id']),
                'regalo_variante_id'  => $regVarId,
                'regalo_nombre'       => $regNombre,
                'regalo_cantidad'     => $regCant,
                'regalo_imagen'       => $regImg,
                'imagen'              => $promoImg,
                'fecha_fin_txt'       => $fechaFinTxt,
                'fecha_fin_corta'     => $fechaFinCorta
            ];

            $resultado['promos'][] = $promoData;

            if (in_array($tipoCond, ['PRODUCTOS', 'CANTIDAD'], true) && !empty($condProds)) {
                foreach ($condProds as $cp) {
                    $pid = $cp['producto_id'];
                    if (!isset($resultado['por_producto'][$pid])) {
                        $resultado['por_producto'][$pid] = [];
                    }
                    $resultado['por_producto'][$pid][] = $promoData;
                }
            }
        }
        if ($stmtCond) $stmtCond->close();

        return $resultado;
    }
}

if (!function_exists('renderSeccionPromosRegaliaWeb')) {
    function renderSeccionPromosRegaliaWeb(array $promosRegaliaWeb, string $whatsappTienda, string $nombreTiendaWeb, string $idSeccion = 'section-promos-regalia', bool $mostrarBotonVerTodas = false) {
        if (empty($promosRegaliaWeb)) return;
        $claseGrid = $mostrarBotonVerTodas
            ? 'grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-x-3.5 gap-y-7 sm:gap-x-5 sm:gap-y-9 max-w-4xl mx-auto'
            : 'grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-x-3.5 gap-y-7 sm:gap-x-5 sm:gap-y-9';
        ?>
        <section id="<?= htmlspecialchars($idSeccion) ?>" class="fragrance-section mb-14">
          <?php if ($mostrarBotonVerTodas): ?>
            <h3 class="section-title text-center text-sm sm:text-base font-serif font-bold tracking-editorial uppercase text-brand my-5">
              Promociones con Regalía
            </h3>
          <?php else: ?>
            <div class="border-b border-brand-border pb-3 mb-6">
              <div class="flex items-baseline gap-2">
                <h2 class="text-sm sm:text-base font-serif font-bold tracking-editorial uppercase text-brand">
                  Promociones con Regalía
                </h2>
                <span class="text-xs text-brand-muted">(<?= count($promosRegaliaWeb) ?>)</span>
              </div>
            </div>
          <?php endif; ?>

          <!-- Grilla alineada a la izquierda, idéntica a Damas / Caballeros / Descuentos -->
          <div class="<?= $claseGrid ?>">
            <?php foreach ($promosRegaliaWeb as $pr):
              $searchBlob = strtolower($pr['nombre'] . ' ' . $pr['regalo_nombre'] . ' ' . $pr['condicion_texto']);
              $imgMostrar = !empty($pr['imagen']) ? $pr['imagen'] : ($pr['regalo_imagen'] ?: BASE_PATH . '/assets/img/logo_GG_transparente.png');
            ?>
              <article
                class="text-center group cursor-pointer"
                data-promo-regalia-id="<?= intval($pr['id']) ?>"
                data-search="<?= htmlspecialchars($searchBlob) ?>"
                onclick="abrirModalPromoRegaliaWeb(<?= intval($pr['id']) ?>)"
              >
                <div class="product-cylinder is-loading">
                  <img
                    src="<?= htmlspecialchars($imgMostrar) ?>"
                    alt="<?= htmlspecialchars($pr['nombre']) ?>"
                    loading="lazy"
                    decoding="async"
                    onload="this.parentElement && this.parentElement.classList.remove('is-loading')"
                    onerror="this.src='<?= BASE_PATH ?>/assets/img/logo_GG_transparente.png'; this.parentElement && this.parentElement.classList.remove('is-loading');"
                  />
                  <span class="absolute bottom-2.5 left-1/2 -translate-x-1/2 px-2.5 py-0.5 rounded-full bg-brand/90 text-white text-[8px] font-bold tracking-widest uppercase shadow-xs whitespace-nowrap">
                    Regalía Gratis
                  </span>
                </div>

                <h4 class="text-[11px] sm:text-xs font-semibold tracking-card uppercase text-brand truncate mt-1 px-1" title="<?= htmlspecialchars($pr['nombre']) ?>">
                  <?= htmlspecialchars($pr['nombre']) ?>
                </h4>

                <span class="inline-block text-[9px] font-bold text-rose-700 bg-rose-50 px-1.5 py-0.5 rounded tracking-wider uppercase mt-0.5 max-w-full truncate" title="Gratis: <?= htmlspecialchars($pr['regalo_nombre']) ?>">
                  🎁 <?= intval($pr['regalo_cantidad']) ?>× <?= htmlspecialchars($pr['regalo_nombre']) ?> Gratis
                </span>

                <p class="text-[10px] sm:text-[11px] text-brand font-medium mt-1 leading-snug line-clamp-2 px-1" title="<?= htmlspecialchars($pr['condicion_texto']) ?>">
                  <?= htmlspecialchars($pr['condicion_texto']) ?>
                </p>

                <?php if (!empty($pr['combo_total'])): ?>
                  <p class="text-[10px] sm:text-[11px] text-amber-800 font-semibold tracking-tight mt-0.5">
                    <span class="text-stone-500 font-normal">Combo:</span> C$ <?= number_format($pr['combo_total'], 2) ?>
                  </p>
                <?php endif; ?>

                <p class="text-[10px] text-stone-400 mt-0.5">
                  <?= htmlspecialchars($pr['fecha_fin_corta']) ?>
                </p>

                <a
                  href="javascript:void(0)"
                  onclick="event.stopPropagation(); abrirModalPromoRegaliaWeb(<?= intval($pr['id']) ?>)"
                  class="inline-flex items-center justify-center gap-1 text-[10px] sm:text-[11px] tracking-editorial uppercase text-brand hover:text-brand-rose font-medium transition mt-1.5"
                >
                  Ver más detalle →
                </a>
              </article>
            <?php endforeach; ?>
          </div>

          <?php if ($mostrarBotonVerTodas): ?>
            <div class="text-center mt-7">
              <a
                href="<?= BASE_PATH ?>/catalogo?categoria=regalias"
                class="inline-flex items-center justify-center gap-2 border border-brand text-brand hover:bg-brand hover:text-white px-7 py-2.5 text-[10px] sm:text-[11px] tracking-editorial uppercase font-semibold transition-all duration-200 cursor-pointer shadow-2xs group"
              >
                <span>Ver todas las promociones</span>
                <svg class="w-3.5 h-3.5 stroke-current stroke-[2] transition-transform duration-200 group-hover:translate-x-1" viewBox="0 0 24 24" fill="none">
                  <path d="M5 12h14M12 5l7 7-7 7" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
              </a>
            </div>
          <?php endif; ?>
        </section>
        <?php
    }
}

if (!function_exists('renderScriptPromosRegaliaCarritoWeb')) {
    function renderScriptPromosRegaliaCarritoWeb(array $promosRegaliaWeb, string $whatsappTienda = '', string $nombreTiendaWeb = 'Perfumería Garagon') {
        $json = json_encode(array_values($promosRegaliaWeb), JSON_UNESCAPED_UNICODE);
        ?>
        <!-- Modal de Vista Rápida de Promoción con Regalía (Mismo estilo 2 columnas que #quickViewModal) -->
        <div
          id="modalPromoRegaliaWeb"
          onclick="if(event.target === this) cerrarModalPromoRegaliaWeb()"
          class="fixed inset-0 z-[70] hidden items-center justify-center p-3 sm:p-5 overflow-y-auto bg-black/60 backdrop-blur-sm"
        >
          <div class="relative w-full max-w-3xl bg-white rounded-2xl shadow-2xl border border-stone-200 overflow-hidden my-auto max-h-[92vh] flex flex-col animate-fadeIn">

            <!-- Botón Cerrar Flotante (Idéntico a #quickViewModal) -->
            <button
              type="button"
              onclick="cerrarModalPromoRegaliaWeb()"
              aria-label="Cerrar modal"
              class="absolute top-3.5 right-3.5 z-20 w-8 h-8 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-600 hover:text-black flex items-center justify-center transition cursor-pointer text-sm font-bold shadow-xs"
            >✕</button>

            <!-- Contenedor scrollable interior -->
            <div class="overflow-y-auto p-5 sm:p-7 hide-scrollbar">
              <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">

                <!-- COLUMNA IZQUIERDA: GALERÍA VISUAL Y MINIATURAS (5 cols) -->
                <div class="md:col-span-5 flex flex-col items-center">
                  <div
                    id="modal-pr-web-arch"
                    onclick="abrirLightboxImagenWeb(document.getElementById('modal-pr-web-img')?.src, document.getElementById('modal-pr-web-img')?.alt || document.getElementById('modal-pr-web-titulo')?.textContent)"
                    title="Toca la imagen para verla más grande"
                    class="product-cylinder w-full p-4 flex items-center justify-center bg-brand-soft relative rounded-3xl shadow-xs cursor-zoom-in group/zoom"
                  >
                    <span id="modal-pr-web-badge-regalia" class="hidden absolute top-3 left-3 bg-rose-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-full shadow-xs tracking-wider uppercase">
                      Regalía Gratis
                    </span>

                    <img id="modal-pr-web-img" src="" alt="Promoción" class="w-full h-full object-contain mix-blend-multiply transition-all duration-300" onerror="this.src='<?= BASE_PATH ?>/assets/img/logo_GG_transparente.png';" />

                    <span class="absolute bottom-3 left-1/2 -translate-x-1/2 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white/90 border border-stone-200 text-[9px] font-semibold uppercase tracking-wider text-brand shadow-xs opacity-85 group-hover/zoom:opacity-100 transition pointer-events-none">
                      <svg class="w-3 h-3 stroke-current stroke-[2]" viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><line x1="11" y1="8" x2="11" y2="14"></line><line x1="8" y1="11" x2="14" y2="11"></line></svg>
                      <span>Ampliar</span>
                    </span>
                  </div>

                  <!-- Miniaturas interactivas (Promo / Regalo / Perfumes del combo) -->
                  <div id="modal-pr-web-thumbs" class="w-full mt-3 flex items-center justify-center gap-2 overflow-x-auto hide-scrollbar py-1"></div>
                  <p id="modal-pr-web-thumb-tip" class="text-[10px] text-stone-400 text-center mt-1 hidden">
                    Toca una foto para cambiar la vista · Clic en la grande para ampliar
                  </p>
                </div>

                <!-- COLUMNA DERECHA: INFORMACIÓN, CONDICIÓN, REGALÍA Y ACCIONES (7 cols) -->
                <div class="md:col-span-7 flex flex-col">

                  <!-- Etiquetas superiores -->
                  <div class="flex items-center gap-2 flex-wrap mb-1">
                    <span class="text-[10px] uppercase tracking-widest text-brand-rose font-bold bg-rose-50 px-2 py-0.5 rounded">
                      Promoción con Regalía
                    </span>
                    <span id="modal-pr-web-tipo-lbl" class="text-[10px] uppercase tracking-widest text-stone-500 font-medium"></span>
                  </div>

                  <!-- Título de la Promoción -->
                  <h3 id="modal-pr-web-titulo" class="text-lg sm:text-xl font-serif font-bold text-brand uppercase tracking-card mt-1">
                    Promoción
                  </h3>

                  <!-- Bloque Destacado de Regalía y Precio Combo (Mismo diseño stone-50 que #quickViewModal) -->
                  <div class="mt-2.5 p-3 rounded-xl bg-stone-50 border border-stone-200/80">
                    <div id="modal-pr-web-combo-row" class="flex items-baseline gap-2 flex-wrap">
                      <span class="text-xs text-stone-500 font-normal">Total del combo:</span>
                      <span id="modal-pr-web-combo-total" class="text-lg sm:text-xl font-bold text-brand"></span>
                      <span id="modal-pr-web-combo-usd" class="text-[11px] text-stone-500"></span>
                    </div>

                    <div id="modal-pr-web-regalo-row" class="mt-1.5 pt-1.5 border-t border-stone-200/60 flex items-center justify-between flex-wrap gap-1.5">
                      <span class="text-xs text-emerald-800 font-medium flex items-center gap-1">
                        <span>🎁</span> Te llevas gratis:
                      </span>
                      <span id="modal-pr-web-regalo" class="text-xs sm:text-sm font-bold text-emerald-900 bg-emerald-100/80 px-2 py-0.5 rounded"></span>
                    </div>
                  </div>

                  <!-- Ficha Técnica de Condición y Vigencia (Mismo grid 2 cols que #quickViewModal) -->
                  <div class="mt-3 grid grid-cols-2 gap-2 text-[11px] bg-white border border-stone-200 rounded-xl p-2.5">
                    <div class="flex flex-col">
                      <span class="text-stone-400 text-[10px] uppercase tracking-wider">Modalidad</span>
                      <span id="modal-pr-web-modalidad" class="font-semibold text-brand truncate">—</span>
                    </div>
                    <div class="flex flex-col">
                      <span class="text-stone-400 text-[10px] uppercase tracking-wider">Vigencia</span>
                      <span id="modal-pr-web-vigencia" class="font-semibold text-brand truncate">—</span>
                    </div>
                  </div>

                  <!-- Descripción / Condición y Perfumes Participantes -->
                  <div class="mt-3.5 space-y-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400 block">¿Cómo obtener esta regalía?</span>
                    <p id="modal-pr-web-condicion" class="text-xs text-stone-600 leading-relaxed"></p>
                    <div id="modal-pr-web-productos" class="space-y-1.5 max-h-36 overflow-y-auto pr-1 hidden"></div>
                  </div>

                  <!-- Botones de Acción (Idénticos a #quickViewModal) -->
                  <div class="mt-4 pt-3 border-t border-stone-200">
                    <div id="modal-pr-web-botones-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                      <button
                        type="button"
                        id="btn-pr-web-agregar-combo"
                        class="w-full py-2.5 px-4 bg-brand hover:bg-black text-white text-[11px] font-semibold tracking-editorial uppercase transition-all duration-200 rounded-xl cursor-pointer shadow-md flex items-center justify-center gap-2 hover:scale-[1.01] active:scale-[0.99]"
                      >
                        <svg class="w-4 h-4 stroke-current stroke-[2]" viewBox="0 0 24 24" fill="none">
                          <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                          <line x1="3" y1="6" x2="21" y2="6"></line>
                          <path d="M16 10a4 4 0 0 1-8 0"></path>
                        </svg>
                        <span>Añadir combo a la bolsa</span>
                      </button>

                      <a
                        id="btn-pr-web-whatsapp"
                        href="#"
                        target="_blank"
                        rel="noopener"
                        class="w-full py-2.5 px-4 bg-[#25D366] hover:bg-[#20bd5a] text-white text-[11px] font-bold tracking-editorial uppercase transition-all duration-200 rounded-xl cursor-pointer shadow-md flex items-center justify-center gap-2 hover:scale-[1.01] active:scale-[0.99]"
                      >
                        <i class="fa-brands fa-whatsapp text-sm"></i>
                        <span>Pedir por WhatsApp</span>
                      </a>
                    </div>
                  </div>

                </div>
              </div>
            </div>
          </div>
        </div>

        <script>
          window.PROMOS_REGALIA_WEB = <?= $json ?: '[]' ?>;
          window.WA_PROMO_WEB = <?= json_encode($whatsappTienda) ?>;
          window.NOMBRE_TIENDA_PROMO_WEB = <?= json_encode($nombreTiendaWeb, JSON_UNESCAPED_UNICODE) ?>;

          function abrirModalPromoRegaliaWeb(promoId) {
            const pr = (window.PROMOS_REGALIA_WEB || []).find(p => parseInt(p.id, 10) === parseInt(promoId, 10));
            const modal = document.getElementById('modalPromoRegaliaWeb');
            if (!pr || !modal) return;

            const imgPrincipal = pr.imagen || pr.regalo_imagen || '<?= BASE_PATH ?>/assets/img/logo_GG_transparente.png';
            const imgEl = document.getElementById('modal-pr-web-img');
            if (imgEl) imgEl.src = imgPrincipal;

            document.getElementById('modal-pr-web-titulo').textContent = pr.nombre || 'Promoción';
            document.getElementById('modal-pr-web-regalo').textContent = `${pr.regalo_cantidad}× ${pr.regalo_nombre} (GRATIS)`;
            document.getElementById('modal-pr-web-vigencia').textContent = pr.fecha_fin_corta || 'Vigente';
            document.getElementById('modal-pr-web-condicion').textContent = pr.condicion_texto || '';

            const lblTipo = document.getElementById('modal-pr-web-tipo-lbl');
            const lblMod = document.getElementById('modal-pr-web-modalidad');
            if (pr.tipo_condicion === 'CANTIDAD') {
              if (lblTipo) lblTipo.textContent = '• POR CANTIDAD';
              if (lblMod) lblMod.textContent = (Array.isArray(pr.productos_condicion) && pr.productos_condicion.length > 0)
                ? `${pr.cantidad_minima} unidades en elegidos`
                : `Mínimo ${pr.cantidad_minima} perfumes`;
            } else if (pr.tipo_condicion === 'MONTO') {
              if (lblTipo) lblTipo.textContent = '• POR MONTO';
              const gCorto = (pr.filtro_genero && pr.filtro_genero !== 'TODOS') ? ` (${pr.filtro_genero_corto || pr.filtro_genero})` : ' (Todos)';
              if (lblMod) lblMod.textContent = `Desde C$ ${Number(pr.monto_minimo || 0).toFixed(2)}${gCorto}`;
            } else {
              if (lblTipo) lblTipo.textContent = '• COMBO ESPECIAL';
              if (lblMod) lblMod.textContent = pr.modo_productos === 'CUALQUIERA' ? 'Cualquiera del listado' : 'Todos los del combo';
            }

            const comboRow = document.getElementById('modal-pr-web-combo-row');
            const comboTotalEl = document.getElementById('modal-pr-web-combo-total');
            const comboUsdEl = document.getElementById('modal-pr-web-combo-usd');
            const regaloRow = document.getElementById('modal-pr-web-regalo-row');
            const tasa = (typeof TASA_CAMBIO !== 'undefined' && TASA_CAMBIO > 0) ? TASA_CAMBIO : 36.62;

            if (pr.combo_total && comboRow && comboTotalEl) {
              comboTotalEl.textContent = `C$ ${Number(pr.combo_total).toFixed(2)}`;
              if (comboUsdEl) comboUsdEl.textContent = `(≈ $${(Number(pr.combo_total) / tasa).toFixed(2)} USD)`;
              comboRow.classList.remove('hidden');
              if (regaloRow) {
                regaloRow.classList.add('mt-1.5', 'pt-1.5', 'border-t', 'border-stone-200/60');
              }
            } else if (comboRow) {
              comboRow.classList.add('hidden');
              if (regaloRow) {
                regaloRow.classList.remove('mt-1.5', 'pt-1.5', 'border-t', 'border-stone-200/60');
              }
            }

            // Miniaturas interactivas (foto de promo + foto de regalo + perfumes del combo)
            // La insignia "Regalía Gratis" solo aparece cuando se está viendo la foto del producto de regalo
            const badgeRegalia = document.getElementById('modal-pr-web-badge-regalia');
            const thumbsRow = document.getElementById('modal-pr-web-thumbs');
            const thumbTip = document.getElementById('modal-pr-web-thumb-tip');
            const conds = Array.isArray(pr.productos_condicion) ? pr.productos_condicion : [];

            const aplicarFotoPromo = (src, label, esRegalo) => {
              if (imgEl) {
                imgEl.src = src;
                imgEl.alt = label || pr.nombre || 'Promoción';
              }
              if (badgeRegalia) {
                badgeRegalia.classList.toggle('hidden', !esRegalo);
              }
            };

            const tieneFotoPropia = Boolean(pr.imagen && pr.regalo_imagen && pr.imagen !== pr.regalo_imagen);
            const galeria = [];
            const agregarFotoGaleria = (src, label, esRegalo) => {
              if (!src) return;
              if (galeria.some(g => g.src === src)) return;
              galeria.push({ src, label, esRegalo: Boolean(esRegalo) });
            };

            if (tieneFotoPropia) {
              agregarFotoGaleria(pr.imagen, pr.nombre, false);
              agregarFotoGaleria(pr.regalo_imagen, `Regalía: ${pr.regalo_nombre}`, true);
            } else {
              agregarFotoGaleria(imgPrincipal, `Regalía: ${pr.regalo_nombre}`, true);
            }
            conds.forEach(cp => {
              if (cp.imagen) agregarFotoGaleria(cp.imagen, cp.nombre, false);
            });

            if (galeria.length > 0) {
              aplicarFotoPromo(galeria[0].src, galeria[0].label, galeria[0].esRegalo);
            } else {
              aplicarFotoPromo(imgPrincipal, pr.nombre, !tieneFotoPropia);
            }

            if (thumbsRow) {
              thumbsRow.innerHTML = '';
              if (galeria.length > 1) {
                if (thumbTip) thumbTip.classList.remove('hidden');
                galeria.forEach((g, idx) => {
                  const btn = document.createElement('button');
                  btn.type = 'button';
                  btn.title = g.label;
                  btn.className = `w-12 h-14 rounded-xl p-1 bg-stone-100 border shrink-0 cursor-pointer transition-all duration-200 ${idx === 0 ? 'border-brand ring-2 ring-brand/20 opacity-100' : 'border-stone-200 opacity-70 hover:opacity-100'}`;
                  btn.innerHTML = `<img src="${g.src}" alt="${g.label}" loading="lazy" decoding="async" class="w-full h-full object-contain mix-blend-multiply" onerror="this.src='<?= BASE_PATH ?>/assets/img/logo_GG_transparente.png';">`;
                  btn.onclick = () => {
                    aplicarFotoPromo(g.src, g.label, g.esRegalo);
                    thumbsRow.querySelectorAll('button').forEach(b => {
                      b.className = 'w-12 h-14 rounded-xl p-1 bg-stone-100 border border-stone-200 shrink-0 cursor-pointer opacity-70 hover:opacity-100 transition-all duration-200';
                    });
                    btn.className = 'w-12 h-14 rounded-xl p-1 bg-stone-100 border border-brand ring-2 ring-brand/20 shrink-0 cursor-pointer opacity-100 transition-all duration-200';
                  };
                  thumbsRow.appendChild(btn);
                });
              } else {
                if (thumbTip) thumbTip.classList.add('hidden');
              }
            }

            const contProds = document.getElementById('modal-pr-web-productos');
            const btnCombo = document.getElementById('btn-pr-web-agregar-combo');
            const gridBtns = document.getElementById('modal-pr-web-botones-grid');

            if ((pr.tipo_condicion === 'PRODUCTOS' || pr.tipo_condicion === 'CANTIDAD') && conds.length > 0 && contProds) {
              contProds.innerHTML = conds.map(cp => {
                const imgCp = cp.imagen || '<?= BASE_PATH ?>/assets/img/logo_GG_transparente.png';
                const nomSafe = String(cp.nombre || '').replace(/'/g, "\\'");
                const imgSafe = String(imgCp).replace(/'/g, "\\'");
                return `
                <div class="flex items-center justify-between gap-2.5 bg-stone-50 p-2 rounded-xl border border-stone-200/80">
                  <div class="flex items-center gap-2.5 min-w-0">
                    <div onclick="abrirLightboxImagenWeb('${imgSafe}', '${nomSafe}')" title="Ver foto en grande" class="w-9 h-9 rounded-full bg-white border border-stone-200 flex items-center justify-center p-1 shrink-0 overflow-hidden cursor-zoom-in hover:ring-2 hover:ring-brand-rose/40 transition">
                      <img src="${imgCp}" alt="${cp.nombre}" loading="lazy" decoding="async" class="w-full h-full object-contain mix-blend-multiply" onerror="this.src='<?= BASE_PATH ?>/assets/img/logo_GG_transparente.png';">
                    </div>
                    <span class="text-[11px] font-semibold text-brand uppercase truncate">${cp.nombre}</span>
                  </div>
                  <span class="text-[11px] font-bold text-brand-rose shrink-0">C$ ${Number(cp.precio_venta || 0).toFixed(2)}</span>
                </div>
              `;
              }).join('');
              contProds.classList.remove('hidden');
            } else if (contProds) {
              contProds.innerHTML = '';
              contProds.classList.add('hidden');
            }

            const esComboTodos = (pr.tipo_condicion === 'PRODUCTOS' && pr.modo_productos === 'TODOS' && conds.length > 0);
            const esCantUnProd = (pr.tipo_condicion === 'CANTIDAD' && conds.length === 1 && (parseInt(pr.cantidad_minima, 10) || 0) > 0);
            const puedeAgregarCombo = (
              (esComboTodos || esCantUnProd) &&
              typeof agregarAlCarrito === 'function' &&
              typeof window.PRODUCTOS_MAP === 'object' &&
              conds.every(cp => Boolean(window.PRODUCTOS_MAP[cp.producto_id]))
            );

            if (btnCombo) {
              if (puedeAgregarCombo) {
                btnCombo.classList.remove('hidden');
                if (gridBtns) gridBtns.className = 'grid grid-cols-1 sm:grid-cols-2 gap-2';
                const resolverVarObj = (pObj, cp) => {
                  if (!pObj || !cp || !cp.variante_id || !Array.isArray(pObj.variantes)) return null;
                  return pObj.variantes.find(v => parseInt(v.id, 10) === parseInt(cp.variante_id, 10)) || null;
                };
                btnCombo.onclick = () => {
                  if (esCantUnProd) {
                    const pObj = window.PRODUCTOS_MAP[conds[0].producto_id];
                    const vObj = resolverVarObj(pObj, conds[0]);
                    if (pObj) agregarAlCarrito(pObj, vObj, parseInt(pr.cantidad_minima, 10) || 1);
                  } else {
                    conds.forEach(cp => {
                      const pObj = window.PRODUCTOS_MAP[cp.producto_id];
                      const vObj = resolverVarObj(pObj, cp);
                      if (pObj) agregarAlCarrito(pObj, vObj, 1);
                    });
                  }
                  cerrarModalPromoRegaliaWeb();
                };
              } else {
                btnCombo.classList.add('hidden');
                if (gridBtns) gridBtns.className = 'grid grid-cols-1 gap-2';
                btnCombo.onclick = null;
              }
            }

            const btnWa = document.getElementById('btn-pr-web-whatsapp');
            if (btnWa) {
              const waNum = window.WA_PROMO_WEB || (typeof WHATSAPP_TIENDA !== 'undefined' ? WHATSAPP_TIENDA : '');
              const tiendaNom = window.NOMBRE_TIENDA_PROMO_WEB || 'Perfumería Garagon';
              const msgWa = `Hola *${tiendaNom}*, deseo aprovechar la promoción *${pr.nombre}* (${pr.condicion_texto} → ${pr.regalo_cantidad}x ${pr.regalo_nombre} GRATIS). ¿Me confirman disponibilidad?`;
              btnWa.href = `https://wa.me/${waNum}?text=${encodeURIComponent(msgWa)}`;
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
          }

          function cerrarModalPromoRegaliaWeb() {
            const modal = document.getElementById('modalPromoRegaliaWeb');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
          }

          function normalizarGeneroWeb(txt) {
            return String(txt || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
          }

          function obtenerPromosRegaliaDesbloqueadasWeb(listaCarrito) {
            const promos = Array.isArray(window.PROMOS_REGALIA_WEB) ? window.PROMOS_REGALIA_WEB : [];
            const items = Array.isArray(listaCarrito) ? listaCarrito : [];
            if (promos.length === 0 || items.length === 0) return [];

            const matchCondWeb = (it, c) => {
              if (c.variante_id) {
                const vid = parseInt(c.variante_id, 10);
                if (String(it.uid || '') === `var_${vid}`) return true;
                if (parseInt(it.variante_id || 0, 10) === vid) return true;
                return false;
              }
              return parseInt(it.id, 10) === parseInt(c.producto_id, 10);
            };

            return promos.filter(p => {
              const tipo = String(p.tipo_condicion || '').toUpperCase();
              const conds = Array.isArray(p.productos_condicion) ? p.productos_condicion : [];

              if (tipo === 'CANTIDAD') {
                const elegibles = conds.length > 0
                  ? items.filter(it => conds.some(c => matchCondWeb(it, c)))
                  : items;
                const totalUds = elegibles.reduce((a, i) => a + (parseInt(i.cantidad, 10) || 0), 0);
                return (parseInt(p.cantidad_minima, 10) || 0) > 0 && totalUds >= parseInt(p.cantidad_minima, 10);
              }
              if (tipo === 'MONTO') {
                const fg = normalizarGeneroWeb(p.filtro_genero || 'todos');
                const elegibles = (fg && fg !== 'todos')
                  ? items.filter(it => {
                      const gen = it.genero || (window.PRODUCTOS_MAP && window.PRODUCTOS_MAP[it.id] ? window.PRODUCTOS_MAP[it.id].genero : '');
                      return normalizarGeneroWeb(gen) === fg;
                    })
                  : items;
                const totalMonto = elegibles.reduce((a, i) => a + ((parseFloat(i.precio) || 0) * (parseInt(i.cantidad, 10) || 0)), 0);
                return (parseFloat(p.monto_minimo) || 0) > 0 && (totalMonto + 0.001) >= parseFloat(p.monto_minimo);
              }
              if (tipo === 'PRODUCTOS') {
                if (conds.length === 0) return false;
                const matchCond = (c) => items.some(it => matchCondWeb(it, c));
                return String(p.modo_productos || 'TODOS').toUpperCase() === 'CUALQUIERA'
                  ? conds.some(matchCond)
                  : conds.every(matchCond);
              }
              return false;
            });
          }

          function renderBannerRegaliasEnBolsaWeb(listaCarrito) {
            const desbloqueadas = obtenerPromosRegaliaDesbloqueadasWeb(listaCarrito);
            if (desbloqueadas.length === 0) return '';
            return desbloqueadas.map(pr => `
              <div class="p-2.5 rounded-xl bg-rose-50/70 border border-rose-200 text-brand text-[11px] flex items-start gap-2">
                <span class="text-sm leading-none">🎁</span>
                <div class="min-w-0">
                  <span class="font-bold uppercase tracking-wider text-[10px] block text-brand-rose">Promo aplicada: ${pr.nombre}</span>
                  <span>Tu pedido incluye <b>${pr.regalo_cantidad}× ${pr.regalo_nombre} GRATIS</b>.</span>
                </div>
              </div>
            `).join('');
          }

          function textoRegaliasWhatsAppWeb(listaCarrito) {
            const desbloqueadas = obtenerPromosRegaliaDesbloqueadasWeb(listaCarrito);
            if (desbloqueadas.length === 0) return '';
            let txt = '\n\n🎁 *REGALÍA INCLUIDA POR PROMOCIÓN:*';
            desbloqueadas.forEach(pr => {
              txt += `\n• ${pr.regalo_cantidad}x ${pr.regalo_nombre} (*GRATIS* — Promo: ${pr.nombre})`;
            });
            return txt;
          }
        </script>
        <?php
        renderLightboxImagenWeb();
    }
}

if (!function_exists('renderLightboxImagenWeb')) {
    function renderLightboxImagenWeb() {
        static $renderizado = false;
        if ($renderizado) return;
        $renderizado = true;
        ?>
        <!-- Visor / Lightbox de Imagen en Grande -->
        <div
          id="lightboxImagenWeb"
          onclick="if(event.target === this) cerrarLightboxImagenWeb()"
          class="fixed inset-0 bg-black/85 backdrop-blur-sm z-[95] hidden flex-col items-center justify-center p-4 sm:p-6"
          role="dialog"
          aria-modal="true"
          aria-label="Vista ampliada de imagen"
        >
          <button
            type="button"
            onclick="cerrarLightboxImagenWeb()"
            aria-label="Cerrar visor"
            class="absolute top-4 right-4 sm:top-6 sm:right-6 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-lg font-bold transition cursor-pointer"
          >✕</button>

          <div class="relative max-w-[92vw] max-h-[82vh] flex items-center justify-center overflow-auto rounded-2xl bg-white p-3 sm:p-5 shadow-2xl">
            <img
              id="lightboxImagenWebSrc"
              src=""
              alt="Vista ampliada"
              onclick="alternarZoomLightboxWeb(this)"
              title="Toca para acercar / alejar"
              class="max-w-[86vw] max-h-[76vh] object-contain transition-transform duration-300 cursor-zoom-in select-none"
            />
          </div>

          <div class="mt-3 text-center px-4">
            <p id="lightboxImagenWebCaption" class="text-white text-xs sm:text-sm font-serif font-semibold uppercase tracking-widest"></p>
            <span class="text-[10px] text-white/60 block mt-0.5">Toca la imagen para acercar · Clic afuera o Esc para cerrar</span>
          </div>
        </div>

        <script>
          function abrirLightboxImagenWeb(src, titulo) {
            const modal = document.getElementById('lightboxImagenWeb');
            const img = document.getElementById('lightboxImagenWebSrc');
            const cap = document.getElementById('lightboxImagenWebCaption');
            if (!modal || !img || !src) return;

            img.src = src;
            img.alt = titulo || 'Imagen ampliada';
            img.dataset.zoomed = '0';
            img.style.transform = 'scale(1)';
            img.classList.remove('cursor-zoom-out');
            img.classList.add('cursor-zoom-in');
            if (cap) cap.textContent = (titulo || '').trim();

            modal.classList.remove('hidden');
            modal.classList.add('flex');
          }

          function alternarZoomLightboxWeb(img) {
            if (!img) return;
            const zoomed = img.dataset.zoomed === '1';
            if (zoomed) {
              img.dataset.zoomed = '0';
              img.style.transform = 'scale(1)';
              img.classList.remove('cursor-zoom-out');
              img.classList.add('cursor-zoom-in');
            } else {
              img.dataset.zoomed = '1';
              img.style.transform = 'scale(1.6)';
              img.classList.remove('cursor-zoom-in');
              img.classList.add('cursor-zoom-out');
            }
          }

          function cerrarLightboxImagenWeb() {
            const modal = document.getElementById('lightboxImagenWeb');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
          }

          document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
              cerrarLightboxImagenWeb();
            }
          });
        </script>
        <?php
    }
}
