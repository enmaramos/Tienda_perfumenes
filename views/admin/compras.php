<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';

// Conexión segura usando la ruta absoluta desde views/admin
require_once __DIR__ . '/../../config/conexion.php';

// Consulta con los nombres de columnas REALES de tu base de datos
$queryProveedores = "SELECT id, nombre, contacto_nombre FROM proveedores WHERE activo = 1 ORDER BY nombre ASC";
$resProveedores   = $conn->query($queryProveedores);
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
  <section class="mb-stack-md">
    <div class="flex flex-col gap-4">
      <div class="relative w-full">
        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline">search</span>
        <input
          class="w-full pl-12 pr-4 py-3 bg-surface-container-lowest border-outline-variant/30 rounded-xl focus:ring-2 focus:ring-primary-container focus:border-primary transition-all"
          placeholder="Buscar por ID o Proveedor..." type="text">
      </div>
      <div class="flex items-center gap-3 overflow-x-auto scroll-hide pb-2">
        <button
          class="whitespace-nowrap px-4 py-2 rounded-full bg-primary-container text-on-primary-container font-label-caps text-label-caps border border-primary/10 shadow-sm">TODOS</button>
        <button
          class="whitespace-nowrap px-4 py-2 rounded-full bg-surface-container-high text-on-surface-variant font-label-caps text-label-caps hover:bg-secondary-container/30 transition-colors">PENDIENTES</button>
        <button
          class="whitespace-nowrap px-4 py-2 rounded-full bg-surface-container-high text-on-surface-variant font-label-caps text-label-caps hover:bg-secondary-container/30 transition-colors">EN TRÁNSITO</button>
        <button
          class="whitespace-nowrap px-4 py-2 rounded-full bg-surface-container-high text-on-surface-variant font-label-caps text-label-caps hover:bg-secondary-container/30 transition-colors">RECIBIDOS</button>
        <button
          class="whitespace-nowrap px-4 py-2 rounded-full bg-surface-container-high text-on-surface-variant font-label-caps text-label-caps hover:bg-secondary-container/30 transition-colors">CANCELADOS</button>
        <button
          class="whitespace-nowrap px-4 py-2 rounded-full bg-surface-container-high text-on-surface-variant font-label-caps text-label-caps hover:bg-secondary-container/30 transition-colors">FECHA</button>
      </div>
    </div>
  </section>
  <!-- Orders List -->
  <section class="space-y-gutter">
    <!-- Card 1 -->
    <div class="glass-card p-5 rounded-2xl flex flex-col gap-4 shadow-sm hover:shadow-md transition-shadow"
      style="opacity: 1; transform: translateY(0px); transition: 0.6s cubic-bezier(0.22, 1, 0.36, 1);">
      <div class="flex justify-between items-start">
        <div class="flex flex-col">
          <span class="text-primary font-label-caps text-label-caps tracking-widest">#PO-2024-001</span>
          <h3 class="font-title-sm text-title-sm text-on-surface">Essence of Grasse</h3>
        </div>
        <span
          class="px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-caps text-[10px] uppercase">En
          Tránsito</span>
      </div>
      <div class="grid grid-cols-2 gap-4 border-t border-outline-variant/20 pt-4">
        <div>
          <p class="text-on-surface-variant text-[11px] font-label-caps opacity-60">FECHA</p>
          <p class="font-body-md font-medium">12 Oct 2023</p>
        </div>
        <div class="text-right">
          <p class="text-on-surface-variant text-[11px] font-label-caps opacity-60">TOTAL</p>
          <p class="font-body-md font-bold text-primary">$4,250.00</p>
        </div>
      </div>
      <div class="flex items-center gap-2 mt-2">
        <div class="flex -space-x-2">
          <div
            class="w-8 h-8 rounded-full bg-tertiary-container flex items-center justify-center border-2 border-white shadow-sm overflow-hidden">
            <img class="w-full h-full object-cover"
              data-alt="Close-up macro photography of a crystal glass perfume bottle with a golden liquid inside, captured with soft focus and bokeh light effects that evoke luxury and elegance in a light-mode aesthetic."
              src="https://lh3.googleusercontent.com/aida-public/AB6AXuC24CjWakBiGnLyAYP58a0BeyJq_oakhT3NHhVDrtrwdZF0DyT1_pLFA2bVGblii07mxDpXJ-3g9jWDslwnL7LIjCLCJb3pM6wHk-IGU2rc1POD7VbQ4mGzNsj5H2ncelr_Jpz3HMWjvSNvT4n9QgBljX2Nh207r_qxC7SHx5v_3rNpWhV8zpX86mY4fgHfeUAKv1lE4my2m3B2JNTXo09NUYqdWUrweIWiqwnKyshk_8gTefHr_1w6lQ">
          </div>
          <div
            class="w-8 h-8 rounded-full bg-primary-container flex items-center justify-center border-2 border-white shadow-sm overflow-hidden">
            <img class="w-full h-full object-cover"
              data-alt="Artistic composition of lavender sprigs and jasmine petals on a clean white linen surface, brightly lit with natural sunlight, highlighting textures and freshness for a premium fragrance catalog."
              src="https://lh3.googleusercontent.com/aida-public/AB6AXuAULsx9jVztiMRghyyvKkbFBKSY51XiPRm32SLvtgsPFtcrzCTn38bdVT1y4kQdjlZoJpZpCC7xPpCC0oRNcsHrlQvbp66Ze6BXjyKIIWmQOp6-8VmciBKxsRRcmhAAO6TECltpUqDx8Xv1ejfyOlo49a8TglO2oo6FgLw40D87p15XxD24RpO27JZ86mhb6ueLHXPADw0Rc_FmWmIJdb-T2GPx22Vod1J8mdXuJmnOydrn53w5M9l3lw">
          </div>
          <div
            class="w-8 h-8 rounded-full bg-surface-container-highest flex items-center justify-center border-2 border-white shadow-sm text-[10px] font-bold">
            +3</div>
        </div>
        <span class="text-[12px] text-on-surface-variant italic">Rose Absolute, Jasmine Sambac...</span>
      </div>
    </div>
    <!-- Card 2 -->
    <div class="glass-card p-5 rounded-2xl flex flex-col gap-4 shadow-sm hover:shadow-md transition-shadow"
      style="opacity: 1; transform: translateY(0px); transition: 0.6s cubic-bezier(0.22, 1, 0.36, 1);">
      <div class="flex justify-between items-start">
        <div class="flex flex-col">
          <span class="text-primary font-label-caps text-label-caps tracking-widest">#PO-2024-002</span>
          <h3 class="font-title-sm text-title-sm text-on-surface">Viales de Cristal S.A.</h3>
        </div>
        <span
          class="px-3 py-1 rounded-full bg-surface-container-high text-on-surface-variant font-label-caps text-[10px] uppercase">Pendiente</span>
      </div>
      <div class="grid grid-cols-2 gap-4 border-t border-outline-variant/20 pt-4">
        <div>
          <p class="text-on-surface-variant text-[11px] font-label-caps opacity-60">FECHA</p>
          <p class="font-body-md font-medium">15 Oct 2023</p>
        </div>
        <div class="text-right">
          <p class="text-on-surface-variant text-[11px] font-label-caps opacity-60">TOTAL</p>
          <p class="font-body-md font-bold text-primary">$1,120.00</p>
        </div>
      </div>
    </div>
    <!-- Card 3 -->
    <div class="glass-card p-5 rounded-2xl flex flex-col gap-4 shadow-sm hover:shadow-md transition-shadow"
      style="opacity: 1; transform: translateY(0px); transition: 0.6s cubic-bezier(0.22, 1, 0.36, 1);">
      <div class="flex justify-between items-start">
        <div class="flex flex-col">
          <span class="text-primary font-label-caps text-label-caps tracking-widest">#PO-2024-003</span>
          <h3 class="font-title-sm text-title-sm text-on-surface">Fragrance Labs UK</h3>
        </div>
        <span
          class="px-3 py-1 rounded-full bg-green-100 text-green-700 font-label-caps text-[10px] uppercase">Recibido</span>
      </div>
      <div class="grid grid-cols-2 gap-4 border-t border-outline-variant/20 pt-4">
        <div>
          <p class="text-on-surface-variant text-[11px] font-label-caps opacity-60">FECHA</p>
          <p class="font-body-md font-medium">10 Oct 2023</p>
        </div>
        <div class="text-right">
          <p class="text-on-surface-variant text-[11px] font-label-caps opacity-60">TOTAL</p>
          <p class="font-body-md font-bold text-primary">$8,900.00</p>
        </div>
      </div>
    </div>
    <!-- Fragrance Strength Indicator Micro-comp (Decorative) -->
    <div class="p-6 bg-tertiary-container/30 rounded-3xl border border-tertiary-container/50">
      <div class="flex items-center justify-between mb-4">
        <h4 class="font-title-sm text-on-tertiary-container">Saturación de Inventario</h4>
        <span class="material-symbols-outlined text-tertiary">insights</span>
      </div>
      <div class="h-2 w-full bg-surface-container-highest rounded-full overflow-hidden">
        <div class="h-full bg-primary w-[72%] rounded-full shadow-[0_0_10px_rgba(123,84,85,0.4)]"></div>
      </div>
      <div class="flex justify-between mt-2">
        <span class="text-[10px] font-label-caps text-on-tertiary-container opacity-70">CRÍTICO</span>
        <span class="text-[10px] font-label-caps text-on-tertiary-container opacity-70">72% CAPACIDAD</span>
        <span class="text-[10px] font-label-caps text-on-tertiary-container opacity-70">OPTIMO</span>
      </div>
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

        <button  id="btn-registrar-compra" type="submit" class="sm:order-2 order-1 bg-primary hover:bg-primary/90 shadow-sm py-2 rounded-xl w-full sm:flex-1 font-medium text-on-primary text-xs sm:text-sm active:scale-[0.98] transition-all">
          Registrar Compra
        </button>

      </div>

    </form>

  </main>

</div>




<script src="../../assets/js/compras.js"></script>


<?php include 'includes/footer.php'; ?>