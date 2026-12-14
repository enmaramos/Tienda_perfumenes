<?php


include("../config/conexion.php");

/*
|--------------------------------------------------------------------------
| HELPER: GENERADOR AUTOMÁTICO DE SKU ÚNICO (PRODUCTOS Y VARIANTES)
| Formato: {MARCA}-{3 LETRAS}[-SET|-MEDIDA]-{01,02...}
|--------------------------------------------------------------------------
*/
function limpiarTokenSku($texto) {
    $texto = trim((string)$texto);
    if ($texto === '') return '';
    $mapa = [
        'á'=>'a','à'=>'a','ä'=>'a','â'=>'a','Á'=>'A','À'=>'A','Ä'=>'A','Â'=>'A',
        'é'=>'e','è'=>'e','ë'=>'e','ê'=>'e','É'=>'E','È'=>'E','Ë'=>'E','Ê'=>'E',
        'í'=>'i','ì'=>'i','ï'=>'i','î'=>'i','Í'=>'I','Ì'=>'I','Ï'=>'I','Î'=>'I',
        'ó'=>'o','ò'=>'o','ö'=>'o','ô'=>'o','Ó'=>'O','Ò'=>'O','Ö'=>'O','Ô'=>'O',
        'ú'=>'u','ù'=>'u','ü'=>'u','û'=>'u','Ú'=>'U','Ù'=>'U','Ü'=>'U','Û'=>'U',
        'ñ'=>'N','Ñ'=>'N'
    ];
    $texto = strtr($texto, $mapa);
    $texto = strtoupper($texto);
    return preg_replace('/[^A-Z0-9\s]/', ' ', $texto);
}

function skuExisteEnSistema($conn, $skuCandidato, $excluirLista = []) {
    $candUpper = strtoupper(trim($skuCandidato));
    if ($candUpper === '') return true;

    foreach ($excluirLista as $ex) {
        if (strtoupper(trim($ex)) === $candUpper) {
            return true;
        }
    }

    $stmt1 = $conn->prepare("SELECT id FROM productos WHERE UPPER(sku) = ? LIMIT 1");
    if ($stmt1) {
        $stmt1->bind_param("s", $candUpper);
        $stmt1->execute();
        $existe1 = $stmt1->get_result()->num_rows > 0;
        $stmt1->close();
        if ($existe1) return true;
    }

    $stmt2 = $conn->prepare("SELECT id FROM variantes_producto WHERE UPPER(sku_variante) = ? LIMIT 1");
    if ($stmt2) {
        $stmt2->bind_param("s", $candUpper);
        $stmt2->execute();
        $existe2 = $stmt2->get_result()->num_rows > 0;
        $stmt2->close();
        if ($existe2) return true;
    }

    return false;
}

function generarSkuAutomatico($conn, $nombre = '', $marcaId = 0, $marcaNombre = '', $tipo = 'Perfume', $esVariante = false, $skuPadre = '', $medida = '', $excluirLista = []) {
    // 1) Resolver nombre de marca si viene por ID
    $marcaLimpia = trim((string)$marcaNombre);
    if ($marcaLimpia === '' && intval($marcaId) > 0 && $conn) {
        $stmtM = $conn->prepare("SELECT nombre FROM marcas WHERE id = ? LIMIT 1");
        if ($stmtM) {
            $mid = intval($marcaId);
            $stmtM->bind_param("i", $mid);
            $stmtM->execute();
            $rowM = $stmtM->get_result()->fetch_assoc();
            $stmtM->close();
            if ($rowM && !empty($rowM['nombre'])) {
                $marcaLimpia = $rowM['nombre'];
            }
        }
    }

    // Prefijo de marca (primera palabra limpia, máx 8 chars) o "GAR"
    $prefMarca = '';
    if ($marcaLimpia !== '') {
        $palabrasMarca = preg_split('/\s+/', trim(limpiarTokenSku($marcaLimpia)));
        $primeraMarca = $palabrasMarca[0] ?? '';
        $prefMarca = substr($primeraMarca, 0, 8);
    }
    if ($prefMarca === '' && $esVariante && trim((string)$skuPadre) !== '') {
        $partesPadre = explode('-', strtoupper(trim($skuPadre)));
        $prefMarca = preg_replace('/[^A-Z0-9]/', '', $partesPadre[0] ?? '');
    }
    if ($prefMarca === '') {
        $prefMarca = 'GAR';
    }

    // 2) Código de 3 letras del nombre (ignorando prefijos genéricos como SET, ESTUCHE, PERFUME, MUESTRA)
    $palabrasIgnorar = ['SET', 'ESTUCHE', 'PERFUME', 'PERFUMES', 'MUESTRA', 'MUESTRAS', 'FRAGANCIA', 'DE', 'LA', 'EL', 'LOS', 'LAS', 'DEL', 'CON', 'PARA', 'MINI', 'EDP', 'EDT'];
    $tokensNombre = array_values(array_filter(preg_split('/\s+/', trim(limpiarTokenSku($nombre)))));
    $palabraClave = '';
    foreach ($tokensNombre as $tk) {
        if (!in_array($tk, $palabrasIgnorar, true) && strlen($tk) >= 2) {
            // Evitar repetir la marca exacta si el nombre empieza con la marca
            if ($tk === $prefMarca && count($tokensNombre) > 1) continue;
            $palabraClave = $tk;
            break;
        }
    }
    if ($palabraClave === '' && !empty($tokensNombre)) {
        $palabraClave = $tokensNombre[0];
    }

    $codNombre = substr(preg_replace('/[^A-Z0-9]/', '', $palabraClave), 0, 3);
    if ($codNombre === '' && $esVariante && trim((string)$skuPadre) !== '') {
        $partesPadre = explode('-', strtoupper(trim($skuPadre)));
        $codNombre = substr(preg_replace('/[^A-Z0-9]/', '', $partesPadre[1] ?? 'VAR'), 0, 3);
    }
    if ($codNombre === '') {
        $codNombre = 'PRF';
    }

    // 3) Construir base del SKU
    $segmentos = [$prefMarca, $codNombre];

    if ($esVariante) {
        // Si trae medida útil (ej: 100ml, 50ml, 30ml), incorporarla si es corta y numérica
        $medLimpia = preg_replace('/[^A-Z0-9]/', '', limpiarTokenSku($medida));
        if ($medLimpia !== '' && preg_match('/^\d+(ML|OZ|G|GR|L)?$/', $medLimpia) && strlen($medLimpia) <= 6) {
            $segmentos[] = $medLimpia;
        }
    } else {
        if (strcasecmp(trim((string)$tipo), 'Set') === 0) {
            $segmentos[] = 'SET';
        }
    }

    $base = implode('-', $segmentos);

    // 4) Buscar siguiente consecutivo libre (01, 02, 03...) consultando BD + lista de exclusión
    $num = 1;
    do {
        $sufijo = str_pad((string)$num, 2, '0', STR_PAD_LEFT);
        $candidato = $base . '-' . $sufijo;
        $num++;
    } while (skuExisteEnSistema($conn, $candidato, $excluirLista) && $num < 999);

    return $candidato;
}

/*
|--------------------------------------------------------------------------
| ENDPOINT: GENERAR SKU AUTOMÁTICO (GET)
|--------------------------------------------------------------------------
*/
if (isset($_GET['accion']) && $_GET['accion'] === 'generar_sku') {
    header('Content-Type: application/json');
    $nombre      = trim($_GET['nombre'] ?? '');
    $marcaId     = intval($_GET['marca_id'] ?? 0);
    $marcaNombre = trim($_GET['marca_nombre'] ?? '');
    $tipo        = trim($_GET['tipo'] ?? 'Perfume');
    $esVariante  = (isset($_GET['es_variante']) && ($_GET['es_variante'] === '1' || $_GET['es_variante'] === 'true'));
    $skuPadre    = trim($_GET['sku_padre'] ?? '');
    $medida      = trim($_GET['medida'] ?? '');
    $excluirRaw  = trim($_GET['excluir'] ?? '');
    $excluirArr  = $excluirRaw !== '' ? array_filter(array_map('trim', explode(',', $excluirRaw))) : [];

    $skuGen = generarSkuAutomatico($conn, $nombre, $marcaId, $marcaNombre, $tipo, $esVariante, $skuPadre, $medida, $excluirArr);
    echo json_encode(['estado' => 'ok', 'sku' => $skuGen]);
    exit;
}

/*
|--------------------------------------------------------------------------
| ENDPOINT: LISTAR PRODUCTOS Y VARIANTES CON STOCK PARA REGISTRAR MERMA / DAÑO
|--------------------------------------------------------------------------
*/
if (isset($_GET['accion']) && $_GET['accion'] === 'obtener_items_merma') {
    header('Content-Type: application/json; charset=UTF-8');
    $items = [];

    $sqlBase = "
        SELECT p.id AS producto_id, NULL AS variante_id, p.nombre, p.sku, p.stock_actual,
               COALESCE(
                   NULLIF(p.precio_compra, 0),
                   (SELECT COALESCE(dc.costo_unitario_real, dc.precio_costo) FROM detalle_compras dc INNER JOIN compras c ON dc.compra_id = c.id WHERE dc.producto_id = p.id AND dc.variante_id IS NULL AND c.status = 'RECIBIDO' ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
                   0
               ) AS costo_unitario,
               p.imagen_url
        FROM productos p
        WHERE p.activo = 1 AND p.stock_actual > 0
        ORDER BY p.nombre ASC
    ";
    $r1 = $conn->query($sqlBase);
    if ($r1) {
        while ($row = $r1->fetch_assoc()) {
            $items[] = [
                'key'            => 'p_' . intval($row['producto_id']),
                'producto_id'    => intval($row['producto_id']),
                'variante_id'    => null,
                'nombre'         => $row['nombre'],
                'sku'            => $row['sku'] ?: 'S/N',
                'stock'          => intval($row['stock_actual']),
                'costo_unitario' => round(floatval($row['costo_unitario']), 2),
                'imagen'         => !empty($row['imagen_url']) ? (BASE_PATH . '/' . ltrim($row['imagen_url'], '/')) : '',
                'es_variante'    => false
            ];
        }
    }

    $sqlVar = "
        SELECT vp.producto_id, vp.id AS variante_id,
               CONCAT(p.nombre, ' · ', vp.nombre_variante) AS nombre,
               COALESCE(NULLIF(vp.sku_variante, ''), p.sku, 'S/N') AS sku,
               vp.stock_actual,
               COALESCE(
                   NULLIF(vp.precio_compra, 0),
                   (SELECT COALESCE(dc.costo_unitario_real, dc.precio_costo) FROM detalle_compras dc INNER JOIN compras c ON dc.compra_id = c.id WHERE dc.variante_id = vp.id AND c.status = 'RECIBIDO' ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
                   NULLIF(p.precio_compra, 0),
                   0
               ) AS costo_unitario,
               COALESCE(NULLIF(vp.imagen_url, ''), p.imagen_url) AS imagen_url
        FROM variantes_producto vp
        INNER JOIN productos p ON vp.producto_id = p.id
        WHERE vp.activo = 1 AND p.activo = 1 AND vp.stock_actual > 0
        ORDER BY p.nombre ASC, vp.nombre_variante ASC
    ";
    $r2 = $conn->query($sqlVar);
    if ($r2) {
        while ($row = $r2->fetch_assoc()) {
            $items[] = [
                'key'            => 'v_' . intval($row['variante_id']),
                'producto_id'    => intval($row['producto_id']),
                'variante_id'    => intval($row['variante_id']),
                'nombre'         => $row['nombre'],
                'sku'            => $row['sku'] ?: 'S/N',
                'stock'          => intval($row['stock_actual']),
                'costo_unitario' => round(floatval($row['costo_unitario']), 2),
                'imagen'         => !empty($row['imagen_url']) ? (BASE_PATH . '/' . ltrim($row['imagen_url'], '/')) : '',
                'es_variante'    => true
            ];
        }
    }

    echo json_encode(['estado' => 'ok', 'items' => $items]);
    exit;
}

/*
|--------------------------------------------------------------------------
| ENDPOINT: OBTENER HISTORIAL DE MERMAS / DAÑOS / PROBADORES (GET)
|--------------------------------------------------------------------------
*/
if (isset($_GET['accion']) && $_GET['accion'] === 'obtener_historial_mermas') {
    header('Content-Type: application/json; charset=UTF-8');
    $historial = [];

    $sqlHist = "
        SELECT mp.id, mp.producto_id, mp.tipo_movimiento, ABS(mp.cantidad_cambio) AS cantidad,
               mp.notas, mp.fecha,
               p.nombre AS producto_nombre, p.sku AS producto_sku, p.imagen_url,
               COALESCE(NULLIF(p.precio_compra, 0), 0) AS precio_compra_prod,
               COALESCE(u.nombre, 'Sistema') AS usuario_nombre
        FROM movimientos_productos mp
        INNER JOIN productos p ON mp.producto_id = p.id
        LEFT JOIN usuarios u ON mp.usuario_id = u.id
        WHERE (mp.tipo_movimiento IN ('DAÑO', 'CONSUMO_PROPIO', 'VENCIMIENTO')
               OR mp.tipo_movimiento LIKE 'DA%O'
               OR mp.notas LIKE 'Merma (%')
        ORDER BY mp.fecha DESC, mp.id DESC
        LIMIT 80
    ";
    $resH = @$conn->query($sqlHist);
    if ($resH) {
        while ($row = $resH->fetch_assoc()) {
            $notas = (string)($row['notas'] ?? '');
            $tipoRaw = strtoupper(trim((string)($row['tipo_movimiento'] ?? '')));
            if ($tipoRaw === 'CONSUMO_PROPIO' || stripos($notas, 'Probador') !== false) {
                $tipoClave = 'CONSUMO_PROPIO';
                $tipoLabel = 'Probador / Uso';
            } elseif ($tipoRaw === 'VENCIMIENTO' || stripos($notas, 'Vencimiento') !== false) {
                $tipoClave = 'VENCIMIENTO';
                $tipoLabel = 'Vencimiento';
            } else {
                $tipoClave = 'DAÑO';
                $tipoLabel = 'Daño / Quiebre';
            }

            $cant = intval($row['cantidad'] ?? 0);
            $costoUnit = round(floatval($row['precio_compra_prod'] ?? 0), 2);
            if (preg_match('/Costo\s+unit:\s*C\$\s*([0-9]+(?:\.[0-9]+)?)/i', $notas, $mC)) {
                $costoUnit = round(floatval($mC[1]), 2);
            }
            $costoTotal = round($costoUnit * $cant, 2);

            // Extraer detalle/motivo legible y nombre de variante si venía en la nota
            $motivoLimpio = $notas;
            if (preg_match('/^Merma\s*\([^)]*\):\s*([^|]+)/u', $notas, $mM)) {
                $motivoLimpio = trim($mM[1]);
            }
            $nombreMostrar = $row['producto_nombre'];
            $partesNota = array_map('trim', explode('|', $notas));
            if (count($partesNota) >= 2 && stripos($partesNota[1], 'Costo unit:') === false && stripos($partesNota[1], 'Pérdida:') === false) {
                $nombreMostrar = $partesNota[1];
            }

            $historial[] = [
                'id'             => intval($row['id']),
                'nombre'         => $nombreMostrar,
                'sku'            => $row['producto_sku'] ?: 'S/N',
                'imagen'         => !empty($row['imagen_url']) ? (BASE_PATH . '/' . ltrim($row['imagen_url'], '/')) : '',
                'tipo_clave'     => $tipoClave,
                'tipo_label'     => $tipoLabel,
                'cantidad'       => $cant,
                'costo_unitario' => $costoUnit,
                'costo_total'    => $costoTotal,
                'motivo'         => $motivoLimpio !== '' ? $motivoLimpio : 'Sin detalle',
                'usuario'        => $row['usuario_nombre'],
                'fecha'          => !empty($row['fecha']) ? date('d/m/Y h:i A', strtotime($row['fecha'])) : ''
            ];
        }
    }

    echo json_encode(['estado' => 'ok', 'historial' => $historial]);
    exit;
}

/*
|--------------------------------------------------------------------------
| ACCIÓN: REGISTRAR MERMA / PÉRDIDA (DAÑO, CONSUMO PROPIO O VENCIMIENTO)
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'registrar_merma') {
    if (session_status() === PHP_SESSION_NONE) session_start();
    header('Content-Type: application/json; charset=UTF-8');

    try {
        if (empty($_SESSION['id_usuario'])) {
            throw new Exception('Sesión expirada. Inicia sesión nuevamente.');
        }
        $rolId  = intval($_SESSION['rol_id'] ?? 0);
        $rolTxt = strtolower(trim($_SESSION['rol_usuario'] ?? ''));
        if ($rolId !== 1 && $rolTxt !== 'administrador') {
            throw new Exception('Solo un administrador puede registrar mermas o bajas por daño.');
        }

        $usuarioId   = intval($_SESSION['id_usuario']);
        $productoId  = intval($_POST['producto_id'] ?? 0);
        $varianteId  = !empty($_POST['variante_id']) ? intval($_POST['variante_id']) : 0;
        $cantidad    = intval($_POST['cantidad'] ?? 0);
        $tipoMerma   = strtoupper(trim($_POST['tipo_merma'] ?? 'DAÑO'));
        $motivoNota  = trim($_POST['motivo'] ?? '');

        if ($productoId <= 0) throw new Exception('Debes seleccionar un perfume o variante.');
        if ($cantidad <= 0) throw new Exception('La cantidad debe ser mayor a cero.');
        if (!in_array($tipoMerma, ['DAÑO', 'CONSUMO_PROPIO', 'VENCIMIENTO'], true)) {
            throw new Exception('Tipo de merma no válido.');
        }

        $etiquetasTipo = [
            'DAÑO'           => 'Daño / Quiebre',
            'CONSUMO_PROPIO' => 'Probador / Consumo Propio',
            'VENCIMIENTO'    => 'Vencimiento'
        ];
        $etqTipo = $etiquetasTipo[$tipoMerma];

        $conn->begin_transaction();

        if ($varianteId > 0) {
            $stInfo = $conn->prepare("
                SELECT vp.stock_actual, CONCAT(p.nombre, ' · ', vp.nombre_variante) AS nombre,
                       COALESCE(
                           NULLIF(vp.precio_compra, 0),
                           (SELECT COALESCE(dc.costo_unitario_real, dc.precio_costo) FROM detalle_compras dc INNER JOIN compras c ON dc.compra_id = c.id WHERE dc.variante_id = vp.id AND c.status = 'RECIBIDO' ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
                           NULLIF(p.precio_compra, 0),
                           0
                       ) AS costo
                FROM variantes_producto vp
                INNER JOIN productos p ON vp.producto_id = p.id
                WHERE vp.id = ? AND vp.producto_id = ? LIMIT 1
            ");
            $stInfo->bind_param("ii", $varianteId, $productoId);
        } else {
            $stInfo = $conn->prepare("
                SELECT p.stock_actual, p.nombre,
                       COALESCE(
                           NULLIF(p.precio_compra, 0),
                           (SELECT COALESCE(dc.costo_unitario_real, dc.precio_costo) FROM detalle_compras dc INNER JOIN compras c ON dc.compra_id = c.id WHERE dc.producto_id = p.id AND dc.variante_id IS NULL AND c.status = 'RECIBIDO' ORDER BY c.fecha DESC, c.id DESC LIMIT 1),
                           0
                       ) AS costo
                FROM productos p
                WHERE p.id = ? LIMIT 1
            ");
            $stInfo->bind_param("i", $productoId);
        }
        $stInfo->execute();
        $infoItem = $stInfo->get_result()->fetch_assoc();
        $stInfo->close();

        if (!$infoItem) throw new Exception('No se encontró el perfume o variante seleccionado.');

        $stockActual = intval($infoItem['stock_actual'] ?? 0);
        if ($stockActual < $cantidad) {
            throw new Exception("Stock insuficiente: solo hay $stockActual unidad(es) disponibles de '{$infoItem['nombre']}'.");
        }

        $costoUnit  = round(floatval($infoItem['costo'] ?? 0), 2);
        $costoTotal = round($costoUnit * $cantidad, 2);
        $stockNuevo = $stockActual - $cantidad;
        $cantNeg    = -$cantidad;

        if ($varianteId > 0) {
            $stUp = $conn->prepare("UPDATE variantes_producto SET stock_actual = stock_actual - ? WHERE id = ?");
            $stUp->bind_param("ii", $cantidad, $varianteId);
            $stUp->execute();
            $stUp->close();
        } else {
            $stUp = $conn->prepare("UPDATE productos SET stock_actual = stock_actual - ? WHERE id = ?");
            $stUp->bind_param("ii", $cantidad, $productoId);
            $stUp->execute();
            $stUp->close();
        }

        $notaKardex = "Merma ({$etqTipo}): " . ($motivoNota !== '' ? $motivoNota : 'Sin detalle adicional')
            . ($varianteId > 0 ? " | {$infoItem['nombre']}" : '')
            . " | Costo unit: C$ " . number_format($costoUnit, 2, '.', '')
            . " | Pérdida: C$ " . number_format($costoTotal, 2, '.', '');
        $fechaAhora = date('Y-m-d H:i:s');

        // Compatibilidad segura si en algún hosting el ENUM 'DAÑO' tiene codificación heredada
        $tipoMovDb = $tipoMerma;
        if ($tipoMerma === 'DAÑO') {
            $colInfo = @$conn->query("SHOW COLUMNS FROM movimientos_productos LIKE 'tipo_movimiento'");
            if ($colInfo && $ci = $colInfo->fetch_assoc()) {
                if (preg_match("/'(DA[^']+O)'/u", $ci['Type'], $mEnum)) {
                    $tipoMovDb = $mEnum[1];
                }
            }
        }

        $stMov = $conn->prepare("INSERT INTO movimientos_productos (producto_id, usuario_id, tipo_movimiento, cantidad_cambio, notas, fecha) VALUES (?, ?, ?, ?, ?, ?)");
        $stMov->bind_param("iisiss", $productoId, $usuarioId, $tipoMovDb, $cantNeg, $notaKardex, $fechaAhora);
        $stMov->execute();
        $stMov->close();

        $tablaAud = $varianteId > 0 ? 'variantes_producto' : 'productos';
        $regIdAud = $varianteId > 0 ? $varianteId : $productoId;
        $campoAud = "Merma / {$etqTipo}";
        $valAnt   = "Stock: {$stockActual}";
        $valNvo   = "Stock: {$stockNuevo} (-{$cantidad} ud) | Pérdida: C$ " . number_format($costoTotal, 2) . ($motivoNota !== '' ? " | {$motivoNota}" : '');

        $stAud = $conn->prepare("INSERT INTO auditoria_cambios (tabla_afectada, registro_id, campo_modificado, valor_anterior, valor_nuevo, usuario_id, fecha) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stAud->bind_param("sisssis", $tablaAud, $regIdAud, $campoAud, $valAnt, $valNvo, $usuarioId, $fechaAhora);
        $stAud->execute();
        $stAud->close();

        $conn->commit();

        echo json_encode([
            'estado'      => 'ok',
            'mensaje'     => "Merma registrada: -{$cantidad} ud(s) de {$infoItem['nombre']} (Pérdida a costo: C$ " . number_format($costoTotal, 2) . ").",
            'costo_total' => $costoTotal
        ]);
        exit;
    } catch (Exception $e) {
        if ($conn) @$conn->rollback();
        echo json_encode(['estado' => 'error', 'mensaje' => $e->getMessage()]);
        exit;
    }
}




/*
|--------------------------------------------------------------------------
| OBTENER PRODUCTO PARA EDITAR
|--------------------------------------------------------------------------
*/

if (isset($_GET['accion']) && $_GET['accion'] == 'obtener_producto') {

    $id = $_GET['id'] ?? 0;

    $sql = "SELECT *
            FROM productos
            WHERE id = ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param("i", $id);

    $stmt->execute();

    $resultado = $stmt->get_result();

    $producto = $resultado->fetch_assoc();

    header('Content-Type: application/json');

    echo json_encode($producto);

    exit;
}

/*
|--------------------------------------------------------------------------
| OBTENER VARIANTES DE UN PRODUCTO
|--------------------------------------------------------------------------
*/

if (isset($_GET['accion']) && $_GET['accion'] == 'obtener_variantes') {
    $producto_id = $_GET['producto_id'] ?? 0;
    $variantes = [];

    if ($producto_id > 0) {
        // Agregamos color, medida, precio_mayorista, precio_compra e imagen_url a la consulta SQL para que lleguen al frontend
        $sql = "SELECT id, nombre_variante, color, medida, sku_variante, precio_venta, precio_mayorista, precio_compra, stock_actual, stock_minimo, stock_maximo, imagen_url 
                FROM variantes_producto 
                WHERE producto_id = ? AND activo = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $producto_id);
        $stmt->execute();
        $resultado_var = $stmt->get_result();

        while ($v = $resultado_var->fetch_assoc()) {
            $variantes[] = $v;
        }
    }

    header('Content-Type: application/json');
    echo json_encode($variantes);
    exit;
}

/*
|--------------------------------------------------------------------------
| CAMBIAR ESTADO DEL PRODUCTO
|--------------------------------------------------------------------------
*/

if (isset($_GET['accion']) && $_GET['accion'] == 'cambiar_estado') {

    session_start();

    $id = $_GET['id'] ?? 0;
    $activo = $_GET['activo'] ?? 0;

    // ID DEL USUARIO LOGUEADO
    $usuario_id = $_SESSION['id_usuario'] ?? null;

    /*
    |--------------------------------------------------------------------------
    | OBTENER ESTADO ACTUAL
    |--------------------------------------------------------------------------
    */

    $sql_actual = "SELECT activo 
                   FROM productos 
                   WHERE id = ?";

    $stmt_actual = $conn->prepare($sql_actual);

    $stmt_actual->bind_param("i", $id);

    $stmt_actual->execute();

    $resultado_actual = $stmt_actual->get_result();

    $producto_actual = $resultado_actual->fetch_assoc();

    $valor_anterior = $producto_actual['activo'];

    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR PRODUCTO
    |--------------------------------------------------------------------------
    */

    $sql_update = "UPDATE productos 
                   SET activo = ? 
                   WHERE id = ?";

    $stmt_update = $conn->prepare($sql_update);

    $stmt_update->bind_param("ii", $activo, $id);

    $stmt_update->execute();

    /*
    |--------------------------------------------------------------------------
    | GUARDAR AUDITORÍA
    |--------------------------------------------------------------------------
    */

    $valorAnteriorTexto = $valor_anterior == 1
        ? 'Activo'
        : 'Inactivo';

    $valorNuevoTexto = $activo == 1
        ? 'Activo'
        : 'Inactivo';

    $sql_auditoria = "INSERT INTO auditoria_cambios (
                            tabla_afectada,
                            registro_id,
                            campo_modificado,
                            valor_anterior,
                            valor_nuevo,
                            usuario_id
                        ) VALUES (?, ?, ?, ?, ?, ?)";

    $stmt_auditoria = $conn->prepare($sql_auditoria);

    $tabla = 'productos';
    $campo = ($activo == 1) ? 'producto reactivado' : 'producto dado de baja';

    $stmt_auditoria->bind_param(
        "sisssi",
        $tabla,
        $id,
        $campo,
        $valorAnteriorTexto,
        $valorNuevoTexto,
        $usuario_id
    );

    $stmt_auditoria->execute();

    echo "ok";

    exit;
}




/*
|------------------------------------------------------------------------------------------------------------------------------------------
| AGREGAR PRODUCTO (CON SOPORTE DE VARIANTES, NUEVOS CAMPOS E IMÁGENES)
|------------------------------------------------------------------------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    &&
    isset($_POST['accion'])
    &&
    $_POST['accion'] === 'guardar_producto'
) {

    session_start();
    header('Content-Type: application/json');

    // Iniciar transacción de base de datos
    global $conn;
    $conn->begin_transaction();

    try {

        $usuario = $_SESSION['id_usuario'] ?? null;
        $nombre = trim($_POST['nombre']);
        $sku = trim($_POST['sku']);
        $precio = floatval($_POST['precio']);
        $stock_minimo = intval($_POST['stock_minimo']);
        $stock_maximo = intval($_POST['stock_maximo']);
        $descripcion = trim($_POST['descripcion']);
        $categoria = intval($_POST['categoria']);
        $marca_id = !empty($_POST['marca_id']) ? intval($_POST['marca_id']) : null;
        $proveedor_id = !empty($_POST['proveedor_id']) ? intval($_POST['proveedor_id']) : null;
        $precio_mayorista = (isset($_POST['precio_mayorista']) && $_POST['precio_mayorista'] !== '') ? floatval($_POST['precio_mayorista']) : null;
        $genero = (!empty($_POST['genero']) && in_array($_POST['genero'], ['Mujer', 'Hombre', 'Niño', 'Niña'], true)) ? $_POST['genero'] : 'Mujer';
        $tipo = !empty($_POST['tipo']) ? $_POST['tipo'] : 'Perfume';
        $stock_actual = 0;
        $imagen = null;
        $nombreImagen = 'Sin imagen';

        // Capturar y decodificar el JSON de metadatos de variantes enviado desde el JS
        $variantes_json = $_POST['variantes'] ?? '[]';
        $variantes = json_decode($variantes_json, true);

        /*
        |------------------------------------------------------------------
        | GENERAR AUTOMÁTICAMENTE SI VIENE VACÍO Y VALIDAR SKU PRINCIPAL
        |------------------------------------------------------------------
        */

        if ($sku === '') {
            $sku = generarSkuAutomatico($conn, $nombre, intval($marca_id ?? 0), '', $tipo, false);
        }

        if (skuExisteEnSistema($conn, $sku)) {
            $conn->rollback();
            echo json_encode([
                'estado' => 'sku_duplicado'
            ]);
            exit;
        }

        /*
        |------------------------------------------------------------------
        | SUBIR IMAGEN PRINCIPAL DEL PRODUCTO
        |------------------------------------------------------------------
        */

        $directorio = ROOT_PATH . '/uploads/productos/';

        if (
            isset($_FILES['imagen'])
            &&
            $_FILES['imagen']['error'] === UPLOAD_ERR_OK
        ) {
            if (!is_dir($directorio)) {
                mkdir($directorio, 0777, true);
            }

            $extension = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
            $nombreArchivo = 'producto_' . time() . '_' . uniqid() . '.' . $extension;
            $rutaFisica = $directorio . $nombreArchivo;

            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaFisica)) {
                $imagen = 'uploads/productos/' . $nombreArchivo;
                $nombreImagen = basename($imagen);
            }
        }

        /*
        |------------------------------------------------------------------
        | INSERTAR PRODUCTO PRINCIPAL
        |------------------------------------------------------------------
        */

        $sql = "INSERT INTO productos (
            sku,
            nombre,
            descripcion,
            precio_venta,
            precio_mayorista,
            stock_actual,
            stock_minimo,
            stock_maximo,
            imagen_url,
            categoria_id,
            marca_id,
            genero,
            tipo,
            proveedor_id,
            activo
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssddiiisiissi",
            $sku,
            $nombre,
            $descripcion,
            $precio,
            $precio_mayorista,
            $stock_actual,
            $stock_minimo,
            $stock_maximo,
            $imagen,
            $categoria,
            $marca_id,
            $genero,
            $tipo,
            $proveedor_id
        );
        $stmt->execute();

        $idProducto = $conn->insert_id;

        /*
        |------------------------------------------------------------------
        | INSERTAR VARIANTES Y SUS IMÁGENES
        |------------------------------------------------------------------
        */

        if (!empty($variantes) && is_array($variantes)) {
            // Nota: Asegúrate de que tu tabla variantes_producto tenga el campo 'imagen_url' o remuevelo de la consulta si no lo usas.
            $sql_var = "INSERT INTO variantes_producto (
                producto_id,
                nombre_variante,
                color,
                medida,
                sku_variante,
                precio_venta,
                precio_mayorista,
                stock_actual,
                stock_minimo,
                stock_maximo,
                imagen_url,
                activo
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";

            $stmt_var = $conn->prepare($sql_var);
            $skusUsadosEnLote = [$sku];

            foreach ($variantes as $v) {
                $v_nombre = trim($v['nombre'] ?? '');
                $v_color = trim($v['color'] ?? null);
                $v_medida = trim($v['medida'] ?? '');
                $v_sku = trim($v['sku'] ?? '');
                $v_pventa = floatval($v['precio_venta'] ?? 0);
                $v_pmayorista = (isset($v['precio_mayorista']) && $v['precio_mayorista'] !== '' && $v['precio_mayorista'] !== null) ? floatval($v['precio_mayorista']) : null;
                $v_stock = intval($v['stock_actual'] ?? 0);
                $v_min = intval($v['stock_minimo'] ?? 0);
                $v_max = intval($v['stock_maximo'] ?? 0);
                $idxImg = $v['index_imagen'] ?? null;
                $v_imagen_url = null;

                if (!empty($v_nombre) && $v_sku === '') {
                    $v_sku = generarSkuAutomatico($conn, $v_nombre, intval($marca_id ?? 0), '', $tipo, true, $sku, $v_medida, $skusUsadosEnLote);
                }
                if ($v_sku !== '') {
                    $skusUsadosEnLote[] = $v_sku;
                }

                // Procesar la imagen de la variante si fue adjuntada desde el JS
                if ($idxImg !== null && isset($_FILES["variante_imagen_{$idxImg}"]) && $_FILES["variante_imagen_{$idxImg}"]["error"] === UPLOAD_ERR_OK) {
                    if (!is_dir($directorio)) {
                        mkdir($directorio, 0777, true);
                    }

                    $extVar = strtolower(pathinfo($_FILES["variante_imagen_{$idxImg}"]['name'], PATHINFO_EXTENSION));
                    $nombreArchivoVar = 'variante_' . time() . '_' . uniqid() . '.' . $extVar;
                    $rutaFisicaVar = $directorio . $nombreArchivoVar;

                    if (move_uploaded_file($_FILES["variante_imagen_{$idxImg}"]['tmp_name'], $rutaFisicaVar)) {
                        $v_imagen_url = 'uploads/productos/' . $nombreArchivoVar;
                    }
                }

                // Validar que no vaya vacío lo obligatorio de la variante
                if (!empty($v_nombre) && !empty($v_sku)) {
                    $stmt_var->bind_param(
                        "issssddiiis",
                        $idProducto,
                        $v_nombre,
                        $v_color,
                        $v_medida,
                        $v_sku,
                        $v_pventa,
                        $v_pmayorista,
                        $v_stock,
                        $v_min,
                        $v_max,
                        $v_imagen_url
                    );
                    $stmt_var->execute();
                }
            }
        }

        /*
        |------------------------------------------------------------------
        | AUDITORÍA
        |------------------------------------------------------------------
        */

        $sqlAudit = "INSERT INTO auditoria_cambios (
            tabla_afectada,
            registro_id,
            campo_modificado,
            valor_anterior,
            valor_nuevo,
            usuario_id
        ) VALUES (?, ?, ?, ?, ?, ?)";

        $stmtAudit = $conn->prepare($sqlAudit);

        $tabla = 'productos';
        $campo = 'Ingreso de nuevo producto';
        $anterior = null;

        // OBTENER NOMBRE DE LA CATEGORÍA
        $sqlCategoria = "SELECT nombre FROM categorias WHERE id = ?";
        $stmtCategoria = $conn->prepare($sqlCategoria);
        $stmtCategoria->bind_param("i", $categoria);
        $stmtCategoria->execute();
        $resultadoCategoria = $stmtCategoria->get_result();
        $categoriaData = $resultadoCategoria->fetch_assoc();
        $nombreCategoria = $categoriaData['nombre'] ?? 'Sin categoría';

        // TEXTO QUE SE GUARDARÁ EN AUDITORÍA
        $nuevo = 'Nombre: ' . ucfirst($nombre)
            . ' | SKU: ' . strtoupper($sku)
            . ' | Descripción: ' . ucfirst($descripcion)
            . ' | Precio venta: C$ ' . number_format($precio, 2)
            . ' | Stock actual: ' . $stock_actual
            . ' | Stock mínimo: ' . $stock_minimo
            . ' | Stock máximo: ' . $stock_maximo
            . ' | Categoría: ' . $nombreCategoria
            . ' | Imagen: ' . $nombreImagen
            . ' | Estado: Activo';

        if (!empty($variantes)) {
            $nuevo .= ' | Presentaciones/Variantes: ' . count($variantes) . ' agregada(s)';
        }

        $stmtAudit->bind_param(
            "sisssi",
            $tabla,
            $idProducto,
            $campo,
            $anterior,
            $nuevo,
            $usuario
        );
        $stmtAudit->execute();

        // Confirmar transacción completa
        $conn->commit();

        echo json_encode([
            'estado' => 'ok'
        ]);
        exit;

    } catch (Exception $e) {
        // Revertir cambios en caso de error
        $conn->rollback();

        echo json_encode([
            'estado' => 'error',
            'mensaje' => $e->getMessage()
        ]);
        exit;
    }
}



/*
|---------------------------------------------------------------------------------------------------------------------------------------------------------------------
| ---------------------------------------------------------------------GUARDAR EDICIÓN-----------------------------------------------------------------------------
|-----------------------------------------------------------------------------------------------------------------------------------------------------------
*/

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    &&
    isset($_POST['accion'])
    &&
    $_POST['accion'] === 'guardar_edicion'
) {

    // Evitar que advertencias o errores de PHP rompan el JSON de respuesta
    error_reporting(0);
    @ini_set('display_errors', 0);

    session_start();
    header('Content-Type: application/json');

    // Iniciar transacción para asegurar que todo se guarde correctamente o nada
    global $conn;
    $conn->begin_transaction();

    try {

        $id = intval($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $sku = trim($_POST['sku'] ?? '');
        $precio = floatval($_POST['precio'] ?? 0);
        $precio_mayorista = (isset($_POST['precio_mayorista']) && $_POST['precio_mayorista'] !== '') ? floatval($_POST['precio_mayorista']) : null;
        $genero = (!empty($_POST['genero']) && in_array($_POST['genero'], ['Mujer', 'Hombre', 'Niño', 'Niña'], true)) ? $_POST['genero'] : 'Mujer';
        $tipo = !empty($_POST['tipo']) ? $_POST['tipo'] : 'Perfume';
        $stock_minimo = intval($_POST['stock_minimo'] ?? 0);
        $stock_maximo = intval($_POST['stock_maximo'] ?? 0);
        $descripcion = trim($_POST['descripcion'] ?? '');
        $categoria_id = !empty($_POST['categoria_id']) ? intval($_POST['categoria_id']) : null;
        $marca_id = !empty($_POST['marca_id']) ? intval($_POST['marca_id']) : null;
        $proveedor_id = !empty($_POST['proveedor_id']) ? intval($_POST['proveedor_id']) : null;
        $usuario = $_SESSION['id_usuario'] ?? null;
        
        // Capturar y decodificar el JSON de variantes que envía el JS
        $variantes_json = $_POST['variantes'] ?? '[]';
        $variantes = json_decode($variantes_json, true);

        if ($id <= 0) {
            throw new Exception('ID de producto inválido.');
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR SKU DEL PRODUCTO PRINCIPAL
        |--------------------------------------------------------------------------
        */

        $sql = "SELECT id FROM productos WHERE sku = ? AND id <> ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $sku, $id);
        $stmt->execute();
        $existe = $stmt->get_result();

        if ($existe->num_rows > 0) {
            echo json_encode(['estado' => 'sku_duplicado']);
            exit;
        }

        /*
        |--------------------------------------------------------------------------
        | OBTENER DATOS ANTERIORES
        |--------------------------------------------------------------------------
        */

        $sql = "SELECT * FROM productos WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $anterior = $stmt->get_result()->fetch_assoc();

        if (!$anterior) {
            throw new Exception('Producto no encontrado');
        }

        /*
        |--------------------------------------------------------------------------
        | IMAGEN PRINCIPAL
        |--------------------------------------------------------------------------
        */

        $imagen = $anterior['imagen_url'];
        $imagenAuditoria = basename($anterior['imagen_url'] ?? '');

        $imagenesARemover = [];

        if (
            isset($_FILES['imagen'])
            &&
            $_FILES['imagen']['error'] === UPLOAD_ERR_OK
        ) {
            $directorio = ROOT_PATH . '/uploads/productos/';

            if (!is_dir($directorio)) {
                mkdir($directorio, 0777, true);
            }

            $extension = strtolower(
                pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION)
            );

            $nombreArchivo = 'producto_' . time() . '_' . uniqid() . '.' . $extension;
            $rutaFisica = $directorio . $nombreArchivo;
            $rutaBD = 'uploads/productos/' . $nombreArchivo;

            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaFisica)) {
                if (!empty($anterior['imagen_url']) && $anterior['imagen_url'] !== $rutaBD) {
                    $imagenesARemover[] = $anterior['imagen_url'];
                }
                $imagen = $rutaBD;
                $imagenAuditoria = $nombreArchivo;
            } else {
                throw new Exception('No se pudo guardar la imagen principal');
            }
        }

        /*
        |--------------------------------------------------------------------------
        | ACTUALIZAR PRODUCTO PRINCIPAL
        |--------------------------------------------------------------------------
        */

        $sql = "UPDATE productos SET
                nombre=?,
                sku=?,
                descripcion=?,
                precio_venta=?,
                precio_mayorista=?,
                stock_minimo=?,
                stock_maximo=?,
                imagen_url=?,
                categoria_id=?,
                marca_id=?,
                genero=?,
                tipo=?,
                proveedor_id=?
                WHERE id=?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssddiisiissii",
            $nombre,
            $sku,
            $descripcion,
            $precio,
            $precio_mayorista,
            $stock_minimo,
            $stock_maximo,
            $imagen,
            $categoria_id,
            $marca_id,
            $genero,
            $tipo,
            $proveedor_id,
            $id
        );
        $stmt->execute();

        /*
        |--------------------------------------------------------------------------
        | PROCESAR Y GUARDAR / ACTUALIZAR VARIANTES
        |--------------------------------------------------------------------------
        */

        $sql_var_act = "SELECT id, imagen_url FROM variantes_producto WHERE producto_id = ?";
        $stmt_va = $conn->prepare($sql_var_act);
        $stmt_va->bind_param("i", $id);
        $stmt_va->execute();
        $res_va = $stmt_va->get_result();
        
        $variantes_db = [];
        while ($row = $res_va->fetch_assoc()) {
            $variantes_db[intval($row['id'])] = $row['imagen_url'];
        }

        $ids_existentes_db = array_keys($variantes_db);
        $ids_enviados = [];
        $directorioVar = ROOT_PATH . '/uploads/productos/';

        if (!empty($variantes)) {
            $skusUsadosEdit = [$sku];
            foreach ($variantes as $v) {
                $var_id = intval($v['id'] ?? 0);
                $var_nombre = trim($v['nombre'] ?? '');
                $var_color = !empty($v['color']) ? trim($v['color']) : null;
                $var_medida = !empty($v['medida']) ? trim($v['medida']) : null;
                $var_sku = !empty($v['sku']) ? trim($v['sku']) : null;
                $var_precio = floatval($v['precio_venta'] ?? 0);
                $var_pmayorista = (isset($v['precio_mayorista']) && $v['precio_mayorista'] !== '' && $v['precio_mayorista'] !== null) ? floatval($v['precio_mayorista']) : null;
                $var_min = intval($v['stock_minimo'] ?? 0);
                $var_max = intval($v['stock_maximo'] ?? 0);
                $idxImg = $v['indice_imagen'] ?? null;

                if (empty($var_nombre)) continue;

                if (empty($var_sku)) {
                    $var_sku = generarSkuAutomatico($conn, $var_nombre, intval($marca_id ?? 0), '', $tipo, true, $sku, (string)$var_medida, $skusUsadosEdit);
                }
                $skusUsadosEdit[] = $var_sku;

                // Manejo de imagen de la variante
                $var_imagen_url = $variantes_db[$var_id] ?? null;

                if ($idxImg !== null && isset($_FILES["variante_imagen_edit_{$idxImg}"]) && $_FILES["variante_imagen_edit_{$idxImg}"]["error"] === UPLOAD_ERR_OK) {
                    if (!is_dir($directorioVar)) {
                        mkdir($directorioVar, 0777, true);
                    }

                    $extVar = strtolower(pathinfo($_FILES["variante_imagen_edit_{$idxImg}"]['name'], PATHINFO_EXTENSION));
                    $nombreArchivoVar = 'variante_' . time() . '_' . uniqid() . '.' . $extVar;
                    $rutaFisicaVar = $directorioVar . $nombreArchivoVar;

                    if (move_uploaded_file($_FILES["variante_imagen_edit_{$idxImg}"]['tmp_name'], $rutaFisicaVar)) {
                        $nuevaRutaVar = 'uploads/productos/' . $nombreArchivoVar;
                        if (!empty($var_imagen_url) && $var_imagen_url !== $nuevaRutaVar) {
                            $imagenesARemover[] = $var_imagen_url;
                        }
                        $var_imagen_url = $nuevaRutaVar;
                    }
                }

                if ($var_id > 0) {
                    // Actualizar variante existente
                    $ids_enviados[] = $var_id;
                    $sql_up_v = "UPDATE variantes_producto SET 
                                   nombre_variante = ?, 
                                   color = ?,
                                   medida = ?,
                                   sku_variante = ?, 
                                   precio_venta = ?, 
                                   precio_mayorista = ?,
                                   stock_minimo = ?, 
                                   stock_maximo = ?,
                                   imagen_url = ?
                                   WHERE id = ? AND producto_id = ?";
                    $stmt_up_v = $conn->prepare($sql_up_v);
                    // 9 campos de actualización (s,s,s,s,d,d,i,i,s) + 2 condiciones WHERE (i,i) = "ssssddiisii"
                    $stmt_up_v->bind_param("ssssddiisii", $var_nombre, $var_color, $var_medida, $var_sku, $var_precio, $var_pmayorista, $var_min, $var_max, $var_imagen_url, $var_id, $id);
                    $stmt_up_v->execute();
                } else {
                    // Insertar nueva variante (10 parámetros: i,s,s,s,s,d,d,i,i,s)
                    $sql_in_v = "INSERT INTO variantes_producto (producto_id, nombre_variante, color, medida, sku_variante, precio_venta, precio_mayorista, stock_actual, stock_minimo, stock_maximo, imagen_url, activo) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, 1)";
                    $stmt_in_v = $conn->prepare($sql_in_v);
                    $stmt_in_v->bind_param("issssddiis", $id, $var_nombre, $var_color, $var_medida, $var_sku, $var_precio, $var_pmayorista, $var_min, $var_max, $var_imagen_url);
                    $stmt_in_v->execute();
                    $ids_enviados[] = $conn->insert_id;
                }
            }
        }

        // Eliminar variantes que el usuario quitó de la interfaz
        $ids_a_eliminar = array_diff($ids_existentes_db, $ids_enviados);
        if (!empty($ids_a_eliminar)) {
            foreach ($ids_a_eliminar as $idElim) {
                if (!empty($variantes_db[$idElim])) {
                    $imagenesARemover[] = $variantes_db[$idElim];
                }
            }
            $ids_str = implode(',', array_map('intval', $ids_a_eliminar));
            $conn->query("DELETE FROM variantes_producto WHERE id IN ($ids_str) AND producto_id = $id");
        }

        /*
        |--------------------------------------------------------------------------
        | AUDITORÍA
        |--------------------------------------------------------------------------
        */

        // Obtener nombres de Categoría y Proveedor anteriores y nuevos si cambiaron
        $catAntId = intval($anterior['categoria_id'] ?? 0);
        $catNvoId = intval($categoria_id ?? 0);
        $provAntId = intval($anterior['proveedor_id'] ?? 0);
        $provNvoId = intval($proveedor_id ?? 0);

        $mapaAuditorias = [
            'Nombre'          => [trim((string)($anterior['nombre'] ?? '')), trim($nombre)],
            'SKU'             => [trim((string)($anterior['sku'] ?? '')), trim($sku)],
            'Descripción'     => [trim((string)($anterior['descripcion'] ?? '')), trim($descripcion)],
            'Precio de Venta' => [number_format((float)($anterior['precio_venta'] ?? 0), 2, '.', ''), number_format((float)$precio, 2, '.', '')],
            'Stock Mínimo'    => [(string)(int)($anterior['stock_minimo'] ?? 0), (string)(int)$stock_minimo],
            'Stock Máximo'    => [(string)(int)($anterior['stock_maximo'] ?? 0), (string)(int)$stock_maximo],
            'Imagen'          => [basename($anterior['imagen_url'] ?? ''), $imagenAuditoria]
        ];

        if ($catAntId !== $catNvoId) {
            $nomCatAnt = 'Sin categoría';
            $nomCatNvo = 'Sin categoría';
            if ($catAntId > 0) {
                $resCA = $conn->query("SELECT nombre FROM categorias WHERE id = $catAntId LIMIT 1");
                if ($resCA && $rowCA = $resCA->fetch_assoc()) $nomCatAnt = $rowCA['nombre'];
            }
            if ($catNvoId > 0) {
                $resCN = $conn->query("SELECT nombre FROM categorias WHERE id = $catNvoId LIMIT 1");
                if ($resCN && $rowCN = $resCN->fetch_assoc()) $nomCatNvo = $rowCN['nombre'];
            }
            $mapaAuditorias['Categoría'] = [$nomCatAnt, $nomCatNvo];
        }

        $marcaAntId = intval($anterior['marca_id'] ?? 0);
        $marcaNvoId = intval($marca_id ?? 0);
        if ($marcaAntId !== $marcaNvoId) {
            $nomMarcaAnt = 'Sin marca';
            $nomMarcaNvo = 'Sin marca';
            if ($marcaAntId > 0) {
                $resMA = $conn->query("SELECT nombre FROM marcas WHERE id = $marcaAntId LIMIT 1");
                if ($resMA && $rowMA = $resMA->fetch_assoc()) $nomMarcaAnt = $rowMA['nombre'];
            }
            if ($marcaNvoId > 0) {
                $resMN = $conn->query("SELECT nombre FROM marcas WHERE id = $marcaNvoId LIMIT 1");
                if ($resMN && $rowMN = $resMN->fetch_assoc()) $nomMarcaNvo = $rowMN['nombre'];
            }
            $mapaAuditorias['Marca'] = [$nomMarcaAnt, $nomMarcaNvo];
        }

        if ($provAntId !== $provNvoId) {
            $nomProvAnt = 'Sin proveedor';
            $nomProvNvo = 'Sin proveedor';
            if ($provAntId > 0) {
                $resPA = $conn->query("SELECT nombre FROM proveedores WHERE id = $provAntId LIMIT 1");
                if ($resPA && $rowPA = $resPA->fetch_assoc()) $nomProvAnt = $rowPA['nombre'];
            }
            if ($provNvoId > 0) {
                $resPN = $conn->query("SELECT nombre FROM proveedores WHERE id = $provNvoId LIMIT 1");
                if ($resPN && $rowPN = $resPN->fetch_assoc()) $nomProvNvo = $rowPN['nombre'];
            }
            $mapaAuditorias['Proveedor'] = [$nomProvAnt, $nomProvNvo];
        }

        $campos = [];
        $anteriores = [];
        $nuevosValores = [];

        foreach ($mapaAuditorias as $etiquetaCampo => $parValores) {
            $viejo = trim((string)$parValores[0]);
            $nuevo = trim((string)$parValores[1]);

            if ($viejo !== $nuevo) {
                $campos[] = $etiquetaCampo;
                $anteriores[] = $viejo;
                $nuevosValores[] = $nuevo;
            }
        }

        if (!empty($campos)) {
            $sql = "INSERT INTO auditoria_cambios
            (
                tabla_afectada,
                registro_id,
                campo_modificado,
                valor_anterior,
                valor_nuevo,
                usuario_id
            )
            VALUES (?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);
            $tabla = 'productos';
            $camposTexto = implode(' | ', $campos);
            $anteriorTexto = implode(' | ', $anteriores);
            $nuevoTexto = implode(' | ', $nuevosValores);

            $stmt->bind_param(
                "sisssi",
                $tabla,
                $id,
                $camposTexto,
                $anteriorTexto,
                $nuevoTexto,
                $usuario
            );

            $stmt->execute();
        }

        // Confirmar transacción exitosa
        $conn->commit();

        // Depurar físicamente imágenes anteriores reemplazadas o de variantes eliminadas
        if (!empty($imagenesARemover)) {
            require_once __DIR__ . '/limpiar_imagenes.php';
            foreach ($imagenesARemover as $rutaVieja) {
                eliminarArchivoUploadSiHuerfano($conn, $rutaVieja);
            }
        }

        echo json_encode([
            'estado' => 'ok'
        ]);

        exit;

    } catch (Exception $e) {
        // Revertir cambios si ocurre algún error
        $conn->rollback();

        echo json_encode([
            'estado' => 'error',
            'mensaje' => $e->getMessage()
        ]);

        exit;
    }
}





/*
|--------------------------------------------------------------------------
| BÚSQUEDA DINÁMICA
|--------------------------------------------------------------------------
*/

$buscar = $_GET['buscar'] ?? '';

$sql = "SELECT 
            productos.id,
            productos.nombre,
            productos.sku,
            productos.descripcion,
            productos.precio_venta,
            productos.stock_actual,
            productos.stock_minimo,
            productos.stock_maximo,
            productos.imagen_url,
            productos.activo,
            categorias.nombre AS categoria
        FROM productos
        LEFT JOIN categorias 
            ON productos.categoria_id = categorias.id
        WHERE productos.nombre LIKE ?
        OR productos.sku LIKE ?
        OR EXISTS (
            SELECT 1 FROM variantes_producto vp 
            WHERE vp.producto_id = productos.id 
            AND (vp.nombre_variante LIKE ? OR vp.sku_variante LIKE ? OR vp.color LIKE ? OR vp.medida LIKE ?)
        )";

$stmt = $conn->prepare($sql);

$busqueda = "%$buscar%";

$stmt->bind_param("ssssss", $busqueda, $busqueda, $busqueda, $busqueda, $busqueda, $busqueda);

$stmt->execute();

$resultado = $stmt->get_result();

while ($producto = $resultado->fetch_assoc()) :

    $imagen = !empty($producto['imagen_url'])
        ? '../../' . str_replace(' ', '%20', $producto['imagen_url'])
        : 'https://via.placeholder.com/150';

?>

<tr
    class="fila-producto hover:bg-rose-50/20 transition-colors cursor-pointer"

    onclick="abrirModalVer(this)"

    data-imagen="<?= $imagen ?>"
    data-nombre="<?= htmlspecialchars($producto['nombre']) ?>"
    data-sku="<?= htmlspecialchars($producto['sku']) ?>"
    data-precio="<?= number_format($producto['precio_venta'], 2) ?>"
    data-categoria="<?= htmlspecialchars($producto['categoria'] ?? 'Sin categoría') ?>"
    data-stock="<?= $producto['stock_actual'] ?>"
    data-stock-minimo="<?= $producto['stock_minimo'] ?>"
    data-stock-maximo="<?= $producto['stock_maximo'] ?>"
    data-estado="<?= $producto['activo'] == 1 ? 'Activo' : 'Inactivo' ?>"
    data-descripcion="<?= htmlspecialchars($producto['descripcion']) ?>"
>

    <!-- PRODUCTO -->
    <td class="py-4 px-6">
        <div class="flex items-center gap-3">

            <div class="w-20 h-20 rounded-lg overflow-hidden bg-tertiary-container/30">
                <img
                    src="<?= $imagen ?>"
                    class="w-full h-full object-cover"
                    alt="<?= htmlspecialchars($producto['nombre']) ?>" />
            </div>

            <div>
                <div class="font-medium text-primary">
                    <?= htmlspecialchars($producto['nombre']) ?>
                </div>

                <div class="text-xs text-on-surface-variant">
                    <?= htmlspecialchars($producto['descripcion']) ?>
                </div>
            </div>

        </div>
    </td>

    <!-- SKU -->
    <td class="py-4 px-6">
        <?= htmlspecialchars($producto['sku']) ?>
    </td>

    <!-- CATEGORÍA -->
    <td class="py-4 px-6">
        <span class="px-3 py-1 rounded-full bg-secondary-container/40 text-secondary text-xs">
            <?= htmlspecialchars($producto['categoria'] ?? 'Sin categoría') ?>
        </span>
    </td>

    <!-- STOCK -->
    <td class="py-4 px-6">
        <?= $producto['stock_actual'] ?>
    </td>

    <!-- PRECIO -->
    <td class="py-4 px-6">
        $<?= number_format($producto['precio_venta'], 2) ?>
    </td>

    <!-- ACCIONES -->
    <td class="py-4 px-6">

        <div class="flex items-center justify-end gap-2">

            <!-- EDITAR -->
            <button
                type="button"
                onclick="event.stopPropagation(); abrirModalEditar(<?= $producto['id'] ?>)"
                class="text-secondary hover:text-primary transition-colors">

                <span class="material-symbols-outlined text-xl">
                    edit_note
                </span>

            </button>

            <?php if ((int)$producto['activo'] === 1): ?>

                <!-- DAR DE BAJA -->
                <button
                    onclick="event.stopPropagation(); cambiarEstadoProducto(
                        <?= $producto['id'] ?>,
                        '<?= addslashes($producto['nombre']) ?>',
                        <?= $producto['stock_actual'] ?>,
                        0
                    )"
                    class="text-red-400 hover:text-red-600 transition-colors">

                    <span class="material-symbols-outlined text-xl">
                        delete
                    </span>

                </button>

            <?php else: ?>

                <!-- ACTIVAR -->
                <button
                    onclick="event.stopPropagation(); cambiarEstadoProducto(
                        <?= $producto['id'] ?>,
                        '<?= addslashes($producto['nombre']) ?>',
                        <?= $producto['stock_actual'] ?>,
                        1
                    )"
                    class="text-green-500 hover:text-green-700 transition-colors">

                    <span class="material-symbols-outlined text-xl">
                        restore_from_trash
                    </span>

                </button>

            <?php endif; ?>

        </div>

    </td>

</tr>

<?php endwhile; ?>