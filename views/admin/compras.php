<?php
include 'includes/auth.php';

include 'includes/head.php';
include 'includes/menu.php';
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













<?php include 'includes/footer.php'; ?>