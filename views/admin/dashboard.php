<?php
include 'includes/auth.php';
include 'includes/head.php';
include 'includes/menu.php';
include '../../config/conexion.php';

// Configuración de zona horaria y moneda
date_default_timezone_set('America/Managua');
$moneda = '$';
$hoy = date('Y-m-d');

// 1. VENTAS DE HOY (Corregido: status = 'COMPLETADO')
$sql_ventas_hoy = "SELECT COALESCE(SUM(total), 0) AS total_hoy, COUNT(id) AS cant_clientes 
                    FROM ventas 
                    WHERE DATE(fecha) = '$hoy' AND status = 'COMPLETADO'";
$res_ventas_hoy = $conn->query($sql_ventas_hoy);
$datos_hoy = $res_ventas_hoy ? $res_ventas_hoy->fetch_assoc() : ['total_hoy' => 0, 'cant_clientes' => 0];

$ventas_hoy = floatval($datos_hoy['total_hoy']);
$clientes_hoy = intval($datos_hoy['cant_clientes']);

// 2. VENTAS DE LA SEMANA PASADA (Corregido: status = 'COMPLETADO')
$hace_una_semana = date('Y-m-d', strtotime('-7 days'));
$sql_ventas_pasadas = "SELECT COALESCE(SUM(total), 0) AS total_pasado 
                        FROM ventas 
                        WHERE DATE(fecha) = '$hace_una_semana' AND status = 'COMPLETADO'";
$res_pasado = $conn->query($sql_ventas_pasadas);
$total_pasado = $res_pasado ? floatval($res_pasado->fetch_assoc()['total_pasado']) : 0;

$porcentaje_crecimiento = 0;
if ($total_pasado > 0) {
    $porcentaje_crecimiento = (($ventas_hoy - $total_pasado) / $total_pasado) * 100;
} else {
    $porcentaje_crecimiento = $ventas_hoy > 0 ? 100 : 0;
}

// 3. CAJA ABIERTA ACTUAL (Corregido: tabla 'cajas' y status = 'ABIERTA')
$sql_caja = "SELECT monto_inicial, total_ventas_efectivo 
             FROM cajas 
             WHERE status = 'ABIERTA' 
             ORDER BY id DESC LIMIT 1";
$res_caja = $conn->query($sql_caja);
if ($res_caja && $res_caja->num_rows > 0) {
    $caja_row = $res_caja->fetch_assoc();
    $saldo_caja = floatval($caja_row['monto_inicial']) + floatval($caja_row['total_ventas_efectivo']);
    $estado_caja_txt = "Turno activo en caja";
} else {
    $saldo_caja = 0.00;
    $estado_caja_txt = "Caja cerrada";
}

// 4. PERFUMES ACTIVOS Y STOCK BAJO (Bajo umbral <= 5)
$sql_perfumes = "SELECT COUNT(id) AS total_activos, 
                        SUM(CASE WHEN stock_actual <= 5 THEN 1 ELSE 0 END) AS bajo_umbral 
                 FROM productos 
                 WHERE activo = 1";
$res_perfumes = $conn->query($sql_perfumes);
$datos_perfumes = $res_perfumes ? $res_perfumes->fetch_assoc() : ['total_activos' => 0, 'bajo_umbral' => 0];

$total_perfumes = intval($datos_perfumes['total_activos']);
$bajo_umbral = intval($datos_perfumes['bajo_umbral']);

// 5. MOVIMIENTO SEMANAL DE VENTAS (Lunes a Domingo)
$dias_semana = [
    'Lun' => date('Y-m-d', strtotime('monday this week')),
    'Mar' => date('Y-m-d', strtotime('tuesday this week')),
    'Mié' => date('Y-m-d', strtotime('wednesday this week')),
    'Jue' => date('Y-m-d', strtotime('thursday this week')),
    'Vie' => date('Y-m-d', strtotime('friday this week')),
    'Sáb' => date('Y-m-d', strtotime('saturday this week')),
    'Dom' => date('Y-m-d', strtotime('sunday this week'))
];

$ventas_semana = [];
$max_venta_dia = 1; // Prevenir división por cero

foreach ($dias_semana as $label => $fecha_dia) {
    $q_dia = "SELECT COALESCE(SUM(total), 0) AS total_dia FROM ventas WHERE DATE(fecha) = '$fecha_dia' AND status = 'COMPLETADO'";
    $r_dia = $conn->query($q_dia);
    $val = $r_dia ? floatval($r_dia->fetch_assoc()['total_dia']) : 0;
    $ventas_semana[$label] = [
        'monto' => $val,
        'fecha' => $fecha_dia,
        'es_hoy' => ($fecha_dia === $hoy)
    ];
    if ($val > $max_venta_dia) {
        $max_venta_dia = $val;
    }
}

// 6. TOP 3 FRAGANCIAS MÁS VENDIDAS (Corregido: status = 'COMPLETADO')
$sql_top = "SELECT p.nombre, SUM(dv.cantidad) AS total_vendidos, SUM(dv.precio_venta_final * dv.cantidad) AS total_recaudado
            FROM detalle_ventas dv
            INNER JOIN productos p ON dv.producto_id = p.id
            INNER JOIN ventas v ON dv.venta_id = v.id
            WHERE v.status = 'COMPLETADO'
            GROUP BY p.id
            ORDER BY total_vendidos DESC
            LIMIT 3";
$res_top = $conn->query($sql_top);
$top_fragancias = [];
if ($res_top) {
    while ($r = $res_top->fetch_assoc()) {
        $top_fragancias[] = $r;
    }
}

// 7. PRODUCTOS CON STOCK CRÍTICO (Para la nueva caja de alertas)
$sql_alertas = "SELECT nombre, stock_actual, stock_minimo 
                FROM productos 
                WHERE activo = 1 AND stock_actual <= 5 
                ORDER BY stock_actual ASC 
                LIMIT 3";
$res_alertas = $conn->query($sql_alertas);
$productos_alerta = [];
if ($res_alertas) {
    while ($r = $res_alertas->fetch_assoc()) {
        $productos_alerta[] = $r;
    }
}
?>

<main class="pt-24 pb-32 px-4 sm:px-6 md:px-8 w-full transition-all">

    <!-- 1. VISTA: DASHBOARD (INICIO) -->
    <div id="vista-inicio" class="space-y-6">
        
        <!-- 4 Stat Cards in Rose & White Elegance -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            
            <!-- Ventas de Hoy -->
            <div class="frosted-card rounded-2xl p-5 shadow-sm hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-xs uppercase font-bold text-rose-800 tracking-wider">Ventas de Hoy</span>
                        <h3 class="text-2xl font-extrabold text-noir mt-1"><?= $moneda . number_format($ventas_hoy, 2); ?></h3>
                        <p class="text-xs font-semibold <?= $porcentaje_crecimiento >= 0 ? 'text-emerald-600' : 'text-rose-600'; ?> flex items-center gap-1 mt-1">
                            <i class="ph-bold <?= $porcentaje_crecimiento >= 0 ? 'ph-trend-up' : 'ph-trend-down'; ?>"></i> 
                            <?= ($porcentaje_crecimiento >= 0 ? '+' : '') . number_format($porcentaje_crecimiento, 1); ?>% vs semana previa
                        </p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-rose-100 flex items-center justify-center text-rose-600 text-2xl shadow-sm flex-shrink-0">
                        <i class="ph-duotone ph-currency-dollar-simple"></i>
                    </div>
                </div>
            </div>

            <!-- Saldo en Caja -->
            <div class="frosted-card rounded-2xl p-5 shadow-sm hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-xs uppercase font-bold text-rose-800 tracking-wider">Saldo en Caja</span>
                        <h3 class="text-2xl font-extrabold text-rose-600 mt-1"><?= $moneda . number_format($saldo_caja, 2); ?></h3>
                        <p class="text-xs font-semibold text-rose-700 mt-1"><?= $estado_caja_txt; ?></p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-pink-100 flex items-center justify-center text-pink-600 text-2xl shadow-sm flex-shrink-0">
                        <i class="ph-duotone ph-wallet"></i>
                    </div>
                </div>
            </div>

            <!-- Perfumes Activos -->
            <div class="frosted-card rounded-2xl p-5 shadow-sm hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-xs uppercase font-bold text-rose-800 tracking-wider">Perfumes Activos</span>
                        <h3 class="text-2xl font-extrabold text-noir mt-1"><?= $total_perfumes; ?></h3>
                        <p class="text-xs font-semibold <?= $bajo_umbral > 0 ? 'text-amber-700' : 'text-emerald-600'; ?> mt-1">
                            <?= $bajo_umbral; ?> unidades bajo umbral
                        </p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-amber-100 flex items-center justify-center text-amber-700 text-2xl shadow-sm flex-shrink-0">
                        <i class="ph-duotone ph-package"></i>
                    </div>
                </div>
            </div>

            <!-- Clientes Atendidos -->
            <div class="frosted-card rounded-2xl p-5 shadow-sm hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-xs uppercase font-bold text-rose-800 tracking-wider">Clientes Atendidos</span>
                        <h3 class="text-2xl font-extrabold text-noir mt-1"><?= $clientes_hoy; ?></h3>
                        <p class="text-xs font-semibold text-emerald-600 mt-1">Ticket promedio en crecimiento</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-purple-100 flex items-center justify-center text-purple-700 text-2xl shadow-sm flex-shrink-0">
                        <i class="ph-duotone ph-sparkle"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dashboard Charts & Activity Layout (3 Column Grid) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Columna Izquierda (2 espacios): Movimiento Semanal de Ventas -->
            <div class="lg:col-span-2 frosted-card rounded-2xl p-6 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between border-b border-rose-100 pb-4 mb-4 gap-2">
                        <div>
                            <h2 class="font-serif text-lg font-bold text-noir">Movimiento Semanal de Ventas</h2>
                            <p class="text-xs text-rose-700 font-medium">Comparativa de ingresos registrados en la semana</p>
                        </div>
                        <span class="text-xs bg-rose-100 font-bold text-rose-700 px-3 py-1 rounded-full whitespace-nowrap">Actualizado hoy</span>
                    </div>

                    <!-- Gráfico de Barras -->
                    <div class="h-60 sm:h-64 flex items-end justify-between gap-2 sm:gap-4 pt-6 px-2">
                        <?php foreach ($ventas_semana as $dia => $data): 
                            $porcentaje_altura = $max_venta_dia > 0 ? max(10, round(($data['monto'] / $max_venta_dia) * 100)) : 10;
                        ?>
                            <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end">
                                <div class="w-full <?= $data['es_hoy'] ? 'bg-gradient-to-t from-rose-500 to-pink-500 shadow-md shadow-rose-300' : 'bg-rose-200/70 hover:bg-rose-300' ?> rounded-t-xl transition-all cursor-pointer relative group" 
                                     style="height: <?= $porcentaje_altura; ?>%;">
                                    <span class="absolute -top-7 left-1/2 -translate-x-1/2 bg-noir text-white text-[10px] px-2 py-0.5 rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap z-10">
                                        <?= $moneda . number_format($data['monto'], 2); ?>
                                    </span>
                                </div>
                                <span class="text-[11px] sm:text-xs <?= $data['es_hoy'] ? 'font-extrabold text-rose-600' : 'font-bold text-noir/70' ?>">
                                    <?= $dia; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Columna Derecha (1 espacio): Paneles Apilados (Top Ventas + Alertas de Stock) -->
            <div class="space-y-6 flex flex-col justify-between">
                
                <!-- Panel 1: Fragancias Más Vendidas -->
                <div class="frosted-card rounded-2xl p-5 shadow-sm">
                    <h2 class="font-serif text-base font-bold text-noir mb-1">Fragancias Más Vendidas</h2>
                    <p class="text-[11px] text-rose-700 font-medium mb-3">Top perfumes con mayor demanda</p>

                    <div class="space-y-2.5">
                        <?php if (!empty($top_fragancias)): ?>
                            <?php foreach ($top_fragancias as $idx => $top_item): ?>
                                <div class="flex items-center justify-between p-2.5 rounded-xl <?= $idx === 0 ? 'bg-rose-50/80 border border-rose-100' : 'bg-white border border-rose-100' ?>">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-5 h-5 rounded-full <?= $idx === 0 ? 'bg-rose-600 text-white' : 'bg-rose-200 text-rose-800' ?> font-bold text-[10px] flex items-center justify-center flex-shrink-0">
                                            <?= $idx + 1; ?>
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-noir truncate" title="<?= htmlspecialchars($top_item['nombre']); ?>">
                                                <?= htmlspecialchars($top_item['nombre']); ?>
                                            </p>
                                            <span class="text-[10px] text-rose-600 font-medium">
                                                <?= intval($top_item['total_vendidos']); ?> vendidos
                                            </span>
                                        </div>
                                    </div>
                                    <span class="text-xs font-extrabold text-noir flex-shrink-0 ml-2">
                                        <?= $moneda . number_format($top_item['total_recaudado'], 2); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-4 text-center text-noir/60 text-xs bg-white/50 rounded-xl border border-rose-100">
                                No hay ventas registradas aún.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Panel 2 (NUEVO): Alertas de Stock Crítico -->
                <div class="frosted-card rounded-2xl p-5 shadow-sm border border-amber-200/60 bg-gradient-to-b from-white/90 to-amber-50/30">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center text-sm font-bold">
                                <i class="ph-bold ph-warning"></i>
                            </div>
                            <h2 class="font-serif text-base font-bold text-noir">Stock Crítico</h2>
                        </div>
                        <span class="text-[10px] bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded-full">Atención</span>
                    </div>
                    <p class="text-[11px] text-rose-700 font-medium mb-3">Perfumes con existencias bajas (&le; 5)</p>

                    <div class="space-y-2">
                        <?php if (!empty($productos_alerta)): ?>
                            <?php foreach ($productos_alerta as $prod_alerta): ?>
                                <div class="flex items-center justify-between p-2 rounded-xl bg-white border border-amber-100 text-xs">
                                    <span class="font-bold text-noir truncate max-w-[160px]" title="<?= htmlspecialchars($prod_alerta['nombre']); ?>">
                                        <?= htmlspecialchars($prod_alerta['nombre']); ?>
                                    </span>
                                    <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 font-extrabold text-[10px]">
                                        <?= intval($prod_alerta['stock_actual']); ?> disp.
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="p-3 text-center text-emerald-700 text-xs bg-emerald-50/60 rounded-xl border border-emerald-100 font-medium">
                                <i class="ph-bold ph-check-circle inline mr-1"></i> Inventario en niveles óptimos.
                            </div>
                        <?php endif; ?>
                    </div>

                    <a href="inventario.php" class="mt-4 w-full py-2.5 rounded-xl text-xs font-bold text-rose-700 bg-rose-100 hover:bg-rose-200 transition-colors text-center block shadow-sm">
                        Gestionar Inventario
                    </a>
                </div>

            </div>

        </div>
    </div>
</main>

<!-- SweetAlert2 for success message (Estilo Maison Rose / SIGOP) -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const success = document.body.dataset.success;
        if (success) {
            Swal.fire({
                icon: 'success',
                title: '¡Bienvenido!',
                text: success,
                timer: 2500,
                showConfirmButton: false,
                confirmButtonColor: '#e11d48',
                customClass: {
                    popup: 'rounded-3xl border border-rose-200/80 shadow-2xl',
                    title: 'font-serif text-2xl font-bold text-noir'
                }
            });
        }
    });
</script>

<?php include 'includes/footer.php'; ?>