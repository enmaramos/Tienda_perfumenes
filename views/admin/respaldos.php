<?php
include 'includes/auth.php';
include("../../config/conexion.php");

// Proteger acceso exclusivo para Super Administrador (Enmanuel Serrano)
if (!esSuperAdmin($conn)) {
    header('Location: dashboard.php');
    exit;
}

include 'includes/head.php';
include 'includes/menu.php';
require_once("../../controllers/backup_helper.php");
require_once("../../controllers/limpiar_imagenes.php");

// Parámetros de filtrado
$filtroFecha = isset($_GET['fecha']) ? trim($_GET['fecha']) : '';
$filtroTipo  = isset($_GET['tipo']) ? trim($_GET['tipo']) : '';
$filtroBusqueda = isset($_GET['busqueda']) ? trim($_GET['busqueda']) : '';

// Verificar y ejecutar respaldo automático si ya llegó la hora programada hoy
$autoCheckInicio = verificarYEjecutarRespaldoAutomatico($conn, false);
$cfgAuto         = obtenerConfigRespaldoAuto();
$horaAuto24      = $cfgAuto['hora'];
$horaAutoFmt     = formatearHoraRespaldo($horaAuto24);
$autoActivo      = !empty($cfgAuto['activo']);

// Obtener lista completa y filtrada desde backups/automaticos y backups/manuales
$todosRespaldos = obtenerTodosLosRespaldos();
$respaldos = obtenerTodosLosRespaldos($filtroFecha, $filtroTipo, $filtroBusqueda);

// Métricas y estadísticas
$totalArchivos = count($todosRespaldos);
$totalBytes = 0;
$ultimoRespaldo = !empty($todosRespaldos) ? $todosRespaldos[0] : null;

foreach ($todosRespaldos as $r) {
    $totalBytes += $r['tamano_bytes'];
}
$espacioTotalFormateado = formatearTamanoBytes($totalBytes);

// Próximo respaldo programado según hora configurada
$hoyAutoExiste = file_exists(BACKUP_AUTO_DIR . DIRECTORY_SEPARATOR . 'auto_bd_' . date('Y-m-d') . '.sql.gz');
$timestampHoyProg = strtotime(date('Y-m-d') . ' ' . $horaAuto24 . ':00');
if (!$autoActivo) {
    $proximoRespaldoTexto = "Pausado manualmente";
} elseif ($hoyAutoExiste) {
    $proximoRespaldoTexto = "Hoy completado · Mañana {$horaAutoFmt}";
} elseif (time() < $timestampHoyProg) {
    $proximoRespaldoTexto = "Hoy a las {$horaAutoFmt} (" . date('d/m/Y') . ")";
} else {
    $proximoRespaldoTexto = "Pendiente hoy ({$horaAutoFmt})";
}

// Resumen de imágenes en uploads/ (en uso vs huérfanas)
$resumenImagenes = escanearImagenesHuerfanas($conn);
?>

<!-- ======================= CONTENEDOR PRINCIPAL ======================= -->
<main class="pt-24 pb-32 px-6 sm:px-8 w-full max-w-7xl mx-auto space-y-6">

    <!-- ======================= CABECERA Y ACCIONES ======================= -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white/70 backdrop-blur-md p-6 rounded-3xl border border-rose-200/80 shadow-xs">
        <div>
            <div class="flex items-center gap-2.5">
                <span class="w-10 h-10 rounded-2xl bg-rose-100 flex items-center justify-center text-rose-700 font-bold shadow-2xs">
                    <i class="ph-duotone ph-database text-2xl"></i>
                </span>
                <div>
                    <h2 class="font-serif text-2xl font-bold text-noir">Respaldos Comprimidos (.sql.gz)</h2>
                    <p class="text-xs text-zinc-500 font-medium">
                        Copias de seguridad MySQL completas. Respaldo automático diario a las <strong class="text-rose-700"><?= htmlspecialchars($horaAutoFmt) ?></strong> con depuración semanal los lunes.
                    </p>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="abrirConfigHoraRespaldo()" class="px-4 py-2.5 rounded-2xl bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 font-bold text-xs shadow-2xs flex items-center gap-2 active:scale-95 transition-all cursor-pointer">
                <i class="ph-bold ph-clock-clockwise text-base"></i>
                <span>Hora Automática (<?= htmlspecialchars($horaAutoFmt) ?>)</span>
            </button>
            <button type="button" onclick="generarRespaldoManual()" class="px-5 py-2.5 rounded-2xl bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-700 hover:to-pink-700 text-white font-bold text-xs shadow-md shadow-rose-500/20 flex items-center gap-2 active:scale-95 transition-all cursor-pointer">
                <i class="ph-bold ph-cloud-arrow-up text-base"></i>
                <span>Generar Respaldo Manual</span>
            </button>
        </div>
    </div>

    <!-- ======================= TARJETAS DE MÉTRICAS ======================= -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Respaldos -->
        <div class="bg-white/80 backdrop-blur-xs p-5 rounded-3xl border border-rose-200/70 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-rose-50 border border-rose-100 flex items-center justify-center text-rose-600 shrink-0">
                <i class="ph-duotone ph-files text-2xl"></i>
            </div>
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400 block">Total Respaldos</span>
                <span class="text-2xl font-black text-noir"><?= $totalArchivos ?></span>
                <span class="text-[10px] text-zinc-500 block">En backups/ (GZ)</span>
            </div>
        </div>

        <!-- Espacio en Disco -->
        <div class="bg-white/80 backdrop-blur-xs p-5 rounded-3xl border border-rose-200/70 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600 shrink-0">
                <i class="ph-duotone ph-hard-drive text-2xl"></i>
            </div>
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400 block">Espacio Ocupado</span>
                <span class="text-2xl font-black text-noir"><?= $espacioTotalFormateado ?></span>
                <span class="text-[10px] text-emerald-600 font-semibold block">Comprimido al 85%</span>
            </div>
        </div>

        <!-- Último Respaldo -->
        <div class="bg-white/80 backdrop-blur-xs p-5 rounded-3xl border border-rose-200/70 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                <i class="ph-duotone ph-check-circle text-2xl"></i>
            </div>
            <div class="min-w-0">
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400 block">Último Respaldo</span>
                <span class="text-sm font-bold text-noir truncate block">
                    <?= $ultimoRespaldo ? date('d/m/Y H:i', $ultimoRespaldo['timestamp']) : 'Ninguno' ?>
                </span>
                <span class="text-[10px] text-emerald-600 font-semibold block truncate">
                    <?= $ultimoRespaldo ? $ultimoRespaldo['tipo'] : 'Sin respaldos' ?>
                </span>
            </div>
        </div>

        <!-- Próximo Respaldo Programado -->
        <div onclick="abrirConfigHoraRespaldo()" title="Clic para cambiar la hora automática" class="bg-white/80 backdrop-blur-xs p-5 rounded-3xl border border-rose-200/70 hover:border-indigo-300 shadow-xs flex items-center gap-4 cursor-pointer transition-all">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 shrink-0">
                <i class="ph-duotone ph-clock-countdown text-2xl"></i>
            </div>
            <div class="min-w-0">
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400 block">Respaldo Automático</span>
                <span class="text-xs font-bold text-noir block"><?= htmlspecialchars($horaAutoFmt) ?> (<?= htmlspecialchars($horaAuto24) ?>)</span>
                <span class="text-[10px] <?= $autoActivo ? 'text-indigo-600' : 'text-amber-600' ?> font-semibold block truncate"><?= htmlspecialchars($proximoRespaldoTexto) ?></span>
            </div>
        </div>
    </div>

    <!-- ======================= FILTROS POR DÍA Y BÚSQUEDA ======================= -->
    <div class="bg-white/70 backdrop-blur-md p-5 rounded-3xl border border-rose-200/80 shadow-xs flex flex-col md:flex-row items-center justify-between gap-4">
        <form method="GET" class="flex flex-wrap items-center gap-3 w-full md:w-auto">
            <!-- Filtro por Día (Fecha específica) -->
            <div class="flex items-center gap-2 bg-white px-3 py-2 rounded-2xl border border-rose-200 shadow-2xs">
                <label for="fecha" class="text-[11px] font-bold text-rose-800 uppercase tracking-wider flex items-center gap-1">
                    <i class="ph-bold ph-calendar text-sm"></i>
                    <span>Día:</span>
                </label>
                <input type="date" id="fecha" name="fecha" value="<?= htmlspecialchars($filtroFecha) ?>" onchange="this.form.submit()" class="text-xs font-bold text-noir focus:outline-none bg-transparent cursor-pointer">
            </div>

            <!-- Filtro por Tipo (Automático vs Manual) -->
            <div class="bg-white px-3 py-2 rounded-2xl border border-rose-200 shadow-2xs">
                <select name="tipo" onchange="this.form.submit()" class="text-xs font-bold text-noir focus:outline-none bg-transparent cursor-pointer">
                    <option value="">Todos los tipos</option>
                    <option value="auto" <?= $filtroTipo === 'auto' ? 'selected' : '' ?>>Automáticos (<?= htmlspecialchars($horaAutoFmt) ?>)</option>
                    <option value="manual" <?= $filtroTipo === 'manual' ? 'selected' : '' ?>>Manuales (A demanda)</option>
                </select>
            </div>

            <!-- Búsqueda rápida por nombre (filtro instantáneo en vivo) -->
            <div class="relative min-w-[240px]">
                <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-400 text-sm"></i>
                <input type="text" id="buscador-respaldos" onkeyup="filtrarTablaRespaldos(this.value)" placeholder="Buscar por nombre..." class="w-full pl-9 pr-3 py-2 bg-white border border-rose-200 rounded-2xl text-xs font-medium text-noir focus:outline-none focus:ring-2 focus:ring-rose-400 shadow-2xs">
            </div>

            <?php if (!empty($filtroFecha) || !empty($filtroTipo)): ?>
                <a href="respaldos.php" class="px-3.5 py-2 bg-zinc-100 hover:bg-zinc-200 text-zinc-600 font-bold text-xs rounded-2xl transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs" title="Restablecer filtros">
                    <i class="ph-bold ph-x text-xs"></i>
                    <span>Ver Todos</span>
                </a>
            <?php endif; ?>
        </form>

        <div class="text-xs text-zinc-500 font-medium self-end md:self-center">
            Mostrando <strong class="text-noir font-bold"><?= count($respaldos) ?></strong> de <?= $totalArchivos ?> copias
        </div>
    </div>

    <!-- ======================= TABLA DE ARCHIVOS DE RESPALDO ======================= -->
    <div class="bg-white/80 backdrop-blur-md rounded-3xl border border-rose-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-rose-100 bg-rose-50/50 text-[11px] font-bold text-rose-900 uppercase tracking-wider">
                        <th class="py-4 px-6">Archivo (.sql.gz)</th>
                        <th class="py-4 px-6">Ubicación / Carpeta</th>
                        <th class="py-4 px-6">Fecha y Hora</th>
                        <th class="py-4 px-6">Tamaño</th>
                        <th class="py-4 px-6">Tipo</th>
                        <th class="py-4 px-6 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tbody-respaldos" class="divide-y divide-rose-100/70 text-sm">
                    <?php if (!empty($respaldos)): ?>
                        <?php foreach ($respaldos as $r): ?>
                            <tr class="fila-respaldo hover:bg-rose-50/40 transition-colors">
                                <!-- Nombre del archivo con icono GZ -->
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl <?= $r['es_auto'] ? 'bg-indigo-50 text-indigo-600 border border-indigo-200' : 'bg-rose-50 text-rose-600 border border-rose-200' ?> flex items-center justify-center shrink-0">
                                            <i class="ph-bold ph-archive text-lg"></i>
                                        </div>
                                        <div>
                                            <span class="font-bold text-noir text-xs block font-mono"><?= htmlspecialchars($r['nombre']) ?></span>
                                            <span class="text-[10px] text-zinc-400">Base: <strong class="text-zinc-600 font-semibold">tienda</strong> &bull; GZIP Nivel 9</span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Carpeta -->
                                <td class="py-4 px-6">
                                    <span class="font-mono text-xs px-2.5 py-1 rounded-xl bg-zinc-50 border border-zinc-200 text-zinc-600 font-semibold">
                                        backups/<?= htmlspecialchars($r['carpeta']) ?>/
                                    </span>
                                </td>

                                <!-- Fecha y Hora -->
                                <td class="py-4 px-6">
                                    <span class="font-bold text-xs text-noir block"><?= date('d/m/Y', $r['timestamp']) ?></span>
                                    <span class="text-[11px] text-zinc-500 font-mono"><?= date('h:i:s A', $r['timestamp']) ?></span>
                                </td>

                                <!-- Tamaño -->
                                <td class="py-4 px-6">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-xl bg-zinc-100 border border-zinc-200 text-xs font-bold text-zinc-800">
                                        <?= $r['tamano_formateado'] ?>
                                    </span>
                                </td>

                                <!-- Tipo / Modalidad -->
                                <td class="py-4 px-6">
                                    <?php if ($r['es_auto']): ?>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-700 text-xs font-bold">
                                            <i class="ph-bold ph-alarm"></i>
                                            <span>Automático (<?= htmlspecialchars($horaAutoFmt) ?>)</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold">
                                            <i class="ph-bold ph-hand-pointing"></i>
                                            <span>Manual (Exento Limpieza)</span>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Acciones (Descargar y Eliminar) -->
                                <td class="py-4 px-6 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <!-- Botón Descargar (Registra auditoría en el backend) -->
                                        <a href="../../controllers/respaldos.php?accion=descargar&archivo=<?= urlencode($r['nombre']) ?>" class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 font-bold text-xs flex items-center gap-1.5 transition-all shadow-2xs group" title="Descargar copia de seguridad comprimida">
                                            <i class="ph-bold ph-download-simple text-sm transition-transform group-hover:scale-110"></i>
                                            <span>Descargar</span>
                                        </a>

                                        <!-- Botón Eliminar -->
                                        <button type="button" onclick="eliminarRespaldo('<?= htmlspecialchars($r['nombre'], ENT_QUOTES) ?>')" class="w-9 h-9 rounded-xl bg-red-50 hover:bg-red-600 text-red-600 hover:text-white border border-red-200 flex items-center justify-center transition-all shadow-2xs group cursor-pointer" title="Eliminar archivo del servidor">
                                            <i class="ph-bold ph-trash text-sm transition-transform group-hover:scale-110"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="py-12 text-center text-zinc-400">
                                <div class="w-12 h-12 rounded-full bg-rose-50 mx-auto flex items-center justify-center text-rose-400 mb-2">
                                    <i class="ph-duotone ph-folder-open text-2xl"></i>
                                </div>
                                <p class="font-bold text-noir text-sm">No se encontraron respaldos</p>
                                <p class="text-xs text-zinc-400 mt-0.5">
                                    <?= (!empty($filtroFecha) || !empty($filtroTipo) || !empty($filtroBusqueda)) ? 'No hay archivos que coincidan con los filtros aplicados.' : 'Presione "Generar Respaldo Manual" para crear su primera copia comprimida.' ?>
                                </p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ======================= MANTENIMIENTO DE IMÁGENES SIN USO (uploads/) ======================= -->
    <div class="bg-white/80 backdrop-blur-md p-5 rounded-3xl border border-rose-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5">
            <div class="w-11 h-11 rounded-2xl <?= $resumenImagenes['huerfanas_count'] > 0 ? 'bg-amber-50 border-amber-200 text-amber-600' : 'bg-emerald-50 border-emerald-200 text-emerald-600' ?> border flex items-center justify-center shrink-0">
                <i class="ph-duotone ph-images text-2xl"></i>
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h3 class="font-serif text-base font-bold text-noir">Mantenimiento de Imágenes (<code class="font-mono text-xs text-rose-700">uploads/</code>)</h3>
                    <?php if ($resumenImagenes['huerfanas_count'] > 0): ?>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-extrabold uppercase">
                            <?= $resumenImagenes['huerfanas_count'] ?> sin uso · <?= htmlspecialchars($resumenImagenes['huerfanas_formateado']) ?>
                        </span>
                    <?php else: ?>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-extrabold uppercase">
                            Almacenamiento limpio
                        </span>
                    <?php endif; ?>
                </div>
                <p class="text-xs text-zinc-500 mt-0.5">
                    Total en disco: <strong class="text-noir"><?= $resumenImagenes['total_archivos'] ?> archivos (<?= htmlspecialchars($resumenImagenes['total_formateado']) ?>)</strong>
                    &bull; En uso: <strong class="text-emerald-700"><?= $resumenImagenes['en_uso_count'] ?></strong>
                    &bull; Sin vincular: <strong class="<?= $resumenImagenes['huerfanas_count'] > 0 ? 'text-amber-700' : 'text-zinc-600' ?>"><?= $resumenImagenes['huerfanas_count'] ?></strong>.
                    Las fotos de productos, variantes, promociones, proveedores, usuarios y tienda web activas nunca se eliminan.
                </p>
            </div>
        </div>

        <button type="button" onclick="abrirLimpiezaImagenes()" class="px-4 py-2.5 rounded-2xl <?= $resumenImagenes['huerfanas_count'] > 0 ? 'bg-amber-500 hover:bg-amber-600 text-white shadow-md shadow-amber-500/20' : 'bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 shadow-2xs' ?> font-bold text-xs flex items-center justify-center gap-2 active:scale-95 transition-all cursor-pointer shrink-0 whitespace-nowrap">
            <i class="ph-bold ph-broom text-base"></i>
            <span><?= $resumenImagenes['huerfanas_count'] > 0 ? 'Limpiar Imágenes sin Uso' : 'Escanear Imágenes' ?></span>
        </button>
    </div>

    <!-- ======================= NOTA INFORMATIVA DE SEGURIDAD ======================= -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Tarjeta de Reglas de Limpieza -->
        <div class="p-5 rounded-3xl bg-indigo-50/60 border border-indigo-200/80 flex items-start gap-3.5">
            <i class="ph-duotone ph-calendar-check text-2xl text-indigo-700 shrink-0 mt-0.5"></i>
            <div class="text-xs text-indigo-950 space-y-1">
                <h4 class="font-bold text-indigo-900">Política de Respaldo Automático y Limpieza (Solo Lunes)</h4>
                <p class="leading-relaxed">
                    Los respaldos automáticos se ejecutan a diario a partir de las <strong><?= htmlspecialchars($horaAutoFmt) ?></strong> tanto en local como en hosting web (sin requerir Cron del servidor).
                    De martes a domingo se conservan todos los archivos. <strong>Únicamente los lunes</strong>, tras validar que el respaldo nuevo pese más de 1 KB, se depuran los automáticos de la semana anterior.
                    <strong>Los respaldos manuales nunca se eliminan automáticamente.</strong>
                </p>
            </div>
        </div>

        <!-- Tarjeta de Seguridad y Trazabilidad -->
        <div class="p-5 rounded-3xl bg-amber-50/60 border border-amber-200/80 flex items-start gap-3.5">
            <i class="ph-duotone ph-shield-check text-2xl text-amber-700 shrink-0 mt-0.5"></i>
            <div class="text-xs text-amber-950 space-y-1">
                <h4 class="font-bold text-amber-900">Protección y Auditoría de Descargas</h4>
                <p class="leading-relaxed">
                    La carpeta raíz <code class="font-bold bg-amber-100 px-1 py-0.5 rounded text-[10px]">backups/</code> está protegida con <code class="font-bold bg-amber-100 px-1 py-0.5 rounded text-[10px]">.htaccess</code> para impedir descargas directas.
                    Toda descarga y eliminación se audita con el usuario responsable en el
                    <a href="auditoria.php?modulo=respaldos" class="font-bold underline text-amber-800 hover:text-amber-900">Historial de Actividades</a>.
                </p>
            </div>
        </div>
    </div>

</main>

<!-- ======================= SCRIPTS DE GESTIÓN DE RESPALDOS ======================= -->
<script>
// Búsqueda en vivo en la tabla de respaldos
function filtrarTablaRespaldos(texto) {
    const busqueda = texto.toLowerCase().trim();
    const filas = document.querySelectorAll('.fila-respaldo');
    filas.forEach(fila => {
        const contenido = fila.innerText.toLowerCase();
        if (contenido.includes(busqueda)) {
            fila.style.display = '';
        } else {
            fila.style.display = 'none';
        }
    });
}

// Función para generar un respaldo manual a cualquier hora
function generarRespaldoManual() {
    Swal.fire({
        title: 'Generando Copia Comprimida',
        html: 'Exportando base de datos completa y comprimiendo a formato <strong class="text-rose-600">.sql.gz</strong>...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch('../../controllers/respaldos.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'accion=crear'
    })
    .then(res => res.json())
    .then(data => {
        if (data.estado === 'ok') {
            Swal.fire({
                icon: 'success',
                title: '¡Respaldo Exitoso!',
                html: `Se generó correctamente el archivo en <span class="text-zinc-600 font-semibold">backups/manuales/</span>: <br><strong class="font-mono text-xs text-rose-700">${data.archivo}</strong><br><span class="text-xs text-zinc-500">Tamaño: ${data.tamano}</span>`,
                confirmButtonColor: '#e11d48',
                confirmButtonText: 'Aceptar'
            }).then(() => {
                location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error al generar respaldo',
                text: data.mensaje || 'Ocurrió un error inesperado al procesar la base de datos.',
                confirmButtonColor: '#e11d48'
            });
        }
    })
    .catch(err => {
        console.error(err);
        Swal.fire({
            icon: 'error',
            title: 'Error de comunicación',
            text: 'No se pudo contactar con el servidor.',
            confirmButtonColor: '#e11d48'
        });
    });
}

// Función para eliminar un respaldo y evitar acumulación en disco
function eliminarRespaldo(archivo) {
    Swal.fire({
        title: '¿Eliminar este respaldo?',
        html: `Esta acción eliminará permanentemente el archivo <br><strong class="font-mono text-xs text-rose-700">${archivo}</strong> del servidor para liberar espacio.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#71717a',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Eliminando archivo...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('../../controllers/respaldos.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'accion=eliminar&archivo=' + encodeURIComponent(archivo)
            })
            .then(res => res.json())
            .then(data => {
                if (data.estado === 'ok') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Eliminado',
                        text: 'El archivo de respaldo fue eliminado con éxito.',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.mensaje || 'No se pudo eliminar el archivo.',
                        confirmButtonColor: '#e11d48'
                    });
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Ocurrió un error de conexión al eliminar el archivo.',
                    confirmButtonColor: '#e11d48'
                });
            });
        }
    });
}

// Configurar hora del respaldo automático diario
function abrirConfigHoraRespaldo() {
    Swal.fire({
        title: 'Programar Respaldo Automático',
        html: `
            <div class="text-left space-y-3 pt-2 text-xs">
                <p class="text-zinc-500">Elige la hora diaria en la que el sistema generará automáticamente tu copia comprimida <strong>.sql.gz</strong> (funciona en local y en hosting).</p>
                <div>
                    <label class="block font-bold text-rose-900 mb-1">Hora diaria (zona horaria Nicaragua):</label>
                    <input type="time" id="swal_hora_auto" value="<?= htmlspecialchars($horaAuto24) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-rose-200 bg-rose-50/40 font-extrabold text-noir text-sm text-center focus:outline-none focus:ring-2 focus:ring-rose-400">
                </div>
                <label class="flex items-center gap-2.5 p-3 rounded-xl bg-indigo-50/60 border border-indigo-200 cursor-pointer">
                    <input type="checkbox" id="swal_auto_activo" <?= $autoActivo ? 'checked' : '' ?> class="w-4 h-4 rounded accent-rose-600 cursor-pointer">
                    <span class="font-bold text-indigo-950">Activar respaldo automático diario</span>
                </label>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Guardar Horario',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#71717a',
        customClass: { popup: 'rounded-3xl' },
        preConfirm: () => {
            const hora = document.getElementById('swal_hora_auto')?.value || '';
            const activo = document.getElementById('swal_auto_activo')?.checked ? 1 : 0;
            if (!/^\d{2}:\d{2}$/.test(hora)) {
                Swal.showValidationMessage('Selecciona una hora válida.');
                return false;
            }
            return { hora, activo };
        }
    }).then((result) => {
        if (!result.isConfirmed || !result.value) return;
        const fd = new URLSearchParams();
        fd.append('accion', 'guardar_config_auto');
        fd.append('hora', result.value.hora);
        fd.append('activo', result.value.activo);

        fetch('../../controllers/respaldos.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: fd.toString()
        })
        .then(r => r.json())
        .then(data => {
            if (data.estado === 'ok') {
                Swal.fire({
                    icon: 'success',
                    title: 'Horario guardado',
                    text: data.mensaje,
                    confirmButtonColor: '#e11d48'
                }).then(() => location.reload());
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.mensaje || 'No se pudo guardar.', confirmButtonColor: '#e11d48' });
            }
        })
        .catch(() => {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Error de conexión con el servidor.', confirmButtonColor: '#e11d48' });
        });
    });
}

// Escanear, previsualizar y eliminar imágenes huérfanas de uploads/
async function abrirLimpiezaImagenes() {
    Swal.fire({
        title: 'Escaneando imágenes...',
        text: 'Verificando referencias en productos, variantes, promociones, proveedores y usuarios...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    try {
        const res = await fetch('../../controllers/limpiar_imagenes.php?accion=escanear');
        const data = await res.json();

        if (data.status !== 'success' || !data.resumen) {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'No se pudo escanear uploads/.', confirmButtonColor: '#e11d48' });
            return;
        }

        const r = data.resumen;

        if (!r.huerfanas || r.huerfanas.length === 0) {
            Swal.fire({
                icon: 'success',
                title: '¡Todo limpio!',
                html: `<p class="text-xs text-zinc-600">Se analizaron <strong>${r.total_archivos} imagen(es)</strong> (${r.total_formateado}) en <code class="font-mono text-rose-700">uploads/</code> y todas están vinculadas al sistema.</p>`,
                confirmButtonColor: '#e11d48',
                confirmButtonText: 'Entendido',
                customClass: { popup: 'rounded-3xl' }
            });
            return;
        }

        const itemsHtml = r.huerfanas.map(img => `
            <div class="flex items-center gap-2.5 p-2 rounded-xl bg-rose-50/40 border border-rose-100 text-left">
                <img src="../../${img.ruta}" class="w-9 h-9 rounded-lg object-cover border border-rose-200 shrink-0 bg-white" onerror="this.style.display='none'">
                <div class="min-w-0 flex-1">
                    <p class="font-mono text-[11px] font-bold text-noir truncate" title="${img.ruta}">${img.nombre}</p>
                    <p class="text-[10px] text-zinc-500">uploads/${img.carpeta}/ &bull; ${img.tamano_formateado} &bull; ${img.fecha}</p>
                </div>
            </div>
        `).join('');

        const confirm = await Swal.fire({
            title: `¿Eliminar ${r.huerfanas_count} imagen(es) sin uso?`,
            html: `
                <div class="text-left space-y-3 text-xs">
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900">
                        Se liberarán <strong>${r.huerfanas_formateado}</strong> de espacio. Ninguno de estos archivos está vinculado a productos, variantes, promociones, proveedores, usuarios ni configuración web.
                    </div>
                    <div class="max-h-56 overflow-y-auto space-y-1.5 pr-1">
                        ${itemsHtml}
                    </div>
                </div>
            `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#71717a',
            confirmButtonText: `Sí, eliminar (${r.huerfanas_count})`,
            cancelButtonText: 'Cancelar',
            reverseButtons: true,
            customClass: { popup: 'rounded-3xl' }
        });

        if (!confirm.isConfirmed) return;

        Swal.fire({
            title: 'Limpiando imágenes...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        const resDel = await fetch('../../controllers/limpiar_imagenes.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'accion=limpiar'
        });
        const dataDel = await resDel.json();

        if (dataDel.status === 'success') {
            await Swal.fire({
                icon: 'success',
                title: '¡Limpieza completada!',
                text: dataDel.message,
                confirmButtonColor: '#e11d48',
                confirmButtonText: 'Aceptar',
                customClass: { popup: 'rounded-3xl' }
            });
            location.reload();
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: dataDel.message || 'No se pudo completar la limpieza.', confirmButtonColor: '#e11d48' });
        }
    } catch (err) {
        console.error(err);
        Swal.fire({ icon: 'error', title: 'Error de conexión', text: 'No se pudo contactar con el servidor.', confirmButtonColor: '#e11d48' });
    }
}
</script>

<?php include 'includes/footer.php'; ?>
