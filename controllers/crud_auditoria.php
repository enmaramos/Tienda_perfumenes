<?php

include("../config/conexion.php");


/*
=========================================
BUSCAR AUDITORIA AJAX
=========================================
*/

if (
    isset($_POST['accion']) &&
    $_POST['accion'] === 'buscar'
) {

    $buscar =
        trim(
            $_POST['buscar'] ?? ''
        );

    $sql = "
    SELECT

        ac.id AS id_log,
        ac.tabla_afectada,

        CASE

            WHEN ac.tabla_afectada = 'productos'
                THEN p.nombre

            WHEN ac.tabla_afectada = 'variantes_producto'
                THEN vp.nombre_variante

            WHEN ac.tabla_afectada = 'compras'
                THEN COALESCE(
                    (
                        SELECT GROUP_CONCAT(DISTINCT 
                            CASE 
                                WHEN dc.variante_id IS NOT NULL AND vp2.id IS NOT NULL 
                                THEN vp2.nombre_variante 
                                ELSE p2.nombre 
                            END 
                            SEPARATOR ', '
                        )
                        FROM detalle_compras dc
                        INNER JOIN productos p2 ON dc.producto_id = p2.id
                        LEFT JOIN variantes_producto vp2 ON dc.variante_id = vp2.id
                        WHERE dc.compra_id = ac.registro_id
                    ),
                    cm.numero_orden
                )

            WHEN ac.tabla_afectada = 'proveedores'
                THEN pr.nombre

            WHEN ac.tabla_afectada = 'categorias'
                THEN c.nombre

            WHEN ac.tabla_afectada = 'usuarios'
                THEN us.nombre

        WHEN ac.tabla_afectada = 'promociones'
            THEN COALESCE(pr_promo.nombre, CONCAT('Promo #', ac.registro_id))
            WHEN ac.tabla_afectada = 'promociones'
                THEN COALESCE(pr_promo.nombre, CONCAT('Promo #', ac.registro_id))

            ELSE CONCAT('ID: ', ac.registro_id)

        END AS elemento_modificado,

        ac.campo_modificado,
        ac.valor_anterior,
        ac.valor_nuevo,
        ac.fecha,

        u.nombre AS usuario

    FROM auditoria_cambios ac

    LEFT JOIN productos p
        ON ac.tabla_afectada = 'productos'
        AND ac.registro_id = p.id

    LEFT JOIN variantes_producto vp
        ON ac.tabla_afectada = 'variantes_producto'
        AND ac.registro_id = vp.id

    LEFT JOIN compras cm
        ON ac.tabla_afectada = 'compras'
        AND ac.registro_id = cm.id

    LEFT JOIN proveedores pr
        ON ac.tabla_afectada = 'proveedores'
        AND ac.registro_id = pr.id

    LEFT JOIN categorias c
        ON ac.tabla_afectada = 'categorias'
        AND ac.registro_id = c.id

    LEFT JOIN usuarios us
        ON ac.tabla_afectada = 'usuarios'
        AND ac.registro_id = us.id

LEFT JOIN promociones pr_promo
    ON ac.tabla_afectada = 'promociones'
    AND ac.registro_id = pr_promo.id



    LEFT JOIN usuarios u
        ON ac.usuario_id = u.id

    WHERE NOT (ac.tabla_afectada = 'compras' AND ac.campo_modificado = 'Estado' AND ac.valor_nuevo LIKE 'RECIBIDO%')
    ";

    $params = [];
    $types = "";

    if (!empty($buscar)) {

        $sql .= "
        AND (

            ac.tabla_afectada LIKE ?

            OR ac.campo_modificado LIKE ?

            OR p.nombre LIKE ?

            OR vp.nombre_variante LIKE ?

            OR cm.numero_orden LIKE ?

            OR pr.nombre LIKE ?

            OR c.nombre LIKE ?

            OR us.nombre LIKE ?

            OR u.nombre LIKE ?
            
            OR DATE_FORMAT(ac.fecha, '%d/%m/%Y %H:%i') LIKE ?

        )
        ";

        $busqueda =
            "%{$buscar}%";

        for ($i = 0; $i < 10; $i++) {

            $params[] =
                $busqueda;

            $types .= "s";
        }
    }

    $sql .= "
    ORDER BY ac.fecha DESC
    ";

    $stmt =
        $conn->prepare($sql);

    if (!empty($params)) {

        $stmt->bind_param(
            $types,
            ...$params
        );
    }

    $stmt->execute();

    $resultado =
        $stmt->get_result();

    $datos = [];

    while (
        $fila =
        $resultado->fetch_assoc()
    ) {

        $datos[] =
            $fila;
    }

    echo json_encode([
        "success" => true,
        "auditoria" => $datos
    ]);

    exit;
}




/*
=========================================
================EXPORTAR================= 
=========================================
*/


/*
=========================================
FILTROS
=========================================
*/

$fechaDesde =
    $_GET["fecha_desde"] ?? "";

$fechaHasta =
    $_GET["fecha_hasta"] ?? "";

$tabla =
    $_GET["tabla"] ?? "";

$usuario =
    $_GET["usuario"] ?? "";

/*
=========================================
PARAMETROS
=========================================
*/

$params = [];
$types  = "";

/*
=========================================
CONSULTA
=========================================
*/

$sql = "
SELECT

    ac.tabla_afectada,

    CASE

        WHEN ac.tabla_afectada = 'productos'
            THEN p.nombre

        WHEN ac.tabla_afectada = 'variantes_producto'
            THEN vp.nombre_variante

        WHEN ac.tabla_afectada = 'compras'
            THEN COALESCE(
                (
                    SELECT GROUP_CONCAT(DISTINCT 
                        CASE 
                            WHEN dc.variante_id IS NOT NULL AND vp2.id IS NOT NULL 
                            THEN vp2.nombre_variante 
                            ELSE p2.nombre 
                        END 
                        SEPARATOR ', '
                    )
                    FROM detalle_compras dc
                    INNER JOIN productos p2 ON dc.producto_id = p2.id
                    LEFT JOIN variantes_producto vp2 ON dc.variante_id = vp2.id
                    WHERE dc.compra_id = ac.registro_id
                ),
                cm.numero_orden
            )

        WHEN ac.tabla_afectada = 'proveedores'
            THEN pr.nombre

        WHEN ac.tabla_afectada = 'categorias'
            THEN c.nombre

        WHEN ac.tabla_afectada = 'usuarios'
            THEN us.nombre

        WHEN ac.tabla_afectada = 'promociones'
            THEN COALESCE(pr_promo.nombre, CONCAT('Promo #', ac.registro_id))

        ELSE CONCAT('ID: ', ac.registro_id)

    END AS elemento_modificado,

    ac.campo_modificado,
    ac.valor_anterior,
    ac.valor_nuevo,
    ac.fecha,

    u.nombre AS usuario

FROM auditoria_cambios ac

LEFT JOIN productos p
    ON ac.tabla_afectada = 'productos'
    AND ac.registro_id = p.id

LEFT JOIN variantes_producto vp
    ON ac.tabla_afectada = 'variantes_producto'
    AND ac.registro_id = vp.id

LEFT JOIN compras cm
    ON ac.tabla_afectada = 'compras'
    AND ac.registro_id = cm.id

LEFT JOIN proveedores pr
    ON ac.tabla_afectada = 'proveedores'
    AND ac.registro_id = pr.id

LEFT JOIN categorias c
    ON ac.tabla_afectada = 'categorias'
    AND ac.registro_id = c.id

LEFT JOIN usuarios us
    ON ac.tabla_afectada = 'usuarios'
    AND ac.registro_id = us.id

LEFT JOIN promociones pr_promo
    ON ac.tabla_afectada = 'promociones'
    AND ac.registro_id = pr_promo.id

LEFT JOIN usuarios u
    ON ac.usuario_id = u.id

WHERE NOT (ac.tabla_afectada = 'compras' AND ac.campo_modificado = 'Estado' AND ac.valor_nuevo LIKE 'RECIBIDO%')
";

/*
=========================================
FECHA DESDE
=========================================
*/

if (!empty($fechaDesde)) {

    $sql .= "
        AND DATE(ac.fecha) >= ?
    ";

    $params[] = $fechaDesde;
    $types .= "s";
}

/*
=========================================
FECHA HASTA
=========================================
*/

if (!empty($fechaHasta)) {

    $sql .= "
        AND DATE(ac.fecha) <= ?
    ";

    $params[] = $fechaHasta;
    $types .= "s";
}

/*
=========================================
MÓDULO
=========================================
*/

if (!empty($tabla)) {
    if ($tabla === 'compras') {
        $sql .= " AND (ac.tabla_afectada = 'compras' OR ac.campo_modificado LIKE '%compra%') ";
    } elseif ($tabla === 'productos') {
        $sql .= " AND (ac.tabla_afectada IN ('productos', 'variantes_producto') AND ac.campo_modificado NOT LIKE '%compra%') ";
    } else {
        $sql .= "
            AND ac.tabla_afectada = ?
        ";

        $params[] = $tabla;
        $types .= "s";
    }
}

/*
=========================================
USUARIO
=========================================
*/

if (!empty($usuario)) {

    $sql .= "
        AND ac.usuario_id = ?
    ";

    $params[] = $usuario;
    $types .= "i";
}

$sql .= "
ORDER BY ac.fecha DESC
";

$stmt =
    $conn->prepare($sql);

if (!empty($params)) {

    $stmt->bind_param(
        $types,
        ...$params
    );
}

$stmt->execute();

$resultado =
    $stmt->get_result();

/*
=========================================
DESCARGA CSV UTF-8
=========================================
*/

$nombreArchivo =
    "auditoria_" .
    date("Y-m-d_H-i-s") .
    ".csv";

header(
    "Content-Type: text/csv; charset=UTF-8"
);

header(
    "Content-Disposition: attachment; filename=\"$nombreArchivo\""
);

/*
=========================================
UTF-8 PARA EXCEL
=========================================
*/

echo "\xEF\xBB\xBF";

$salida =
    fopen(
        "php://output",
        "w"
    );

/*
=========================================
ENCABEZADOS
=========================================
*/

fputcsv(
    $salida,
    [
        "Modulo Afectado",
        "Elemento Modificado",
        "Campo",
        "Valor Anterior",
        "Valor Nuevo",
        "Usuario",
        "Fecha/Hora"
    ],
    ";"
);

/*
=========================================
DATOS
=========================================
*/

while (
    $fila =
    $resultado->fetch_assoc()
) {
    $esCompraExport = (stripos($fila["campo_modificado"] ?? "", "compra") !== false) || ($fila["tabla_afectada"] === "compras");
    $nombreModuloExport = $esCompraExport ? "Compras" : (
        $fila["tabla_afectada"] === "variantes_producto" ? "Productos" : ucfirst($fila["tabla_afectada"])
    );

    $valAntExport = trim((string)($fila["valor_anterior"] ?? ""));
    $valNvoExport = trim((string)($fila["valor_nuevo"] ?? ""));
    if ($esCompraExport && $valAntExport !== "" && is_numeric($valAntExport)) {
        $valAntExport = "Stock: $valAntExport";
    }
    if ($esCompraExport && $valNvoExport !== "" && is_numeric($valNvoExport)) {
        $valNvoExport = "Stock: $valNvoExport";
    }

    $campoExport = $fila["campo_modificado"] ?? "";
    if ($fila["tabla_afectada"] === "compras" && $campoExport === "Estado" && stripos($fila["valor_nuevo"] ?? "", "CANCELADO") !== false) {
        $campoExport = "Solicitud de compra cancelada";
    }

    $reemplazosExport = [
        'Imagen_Url'   => 'Imagen',
        'Precio_Venta' => 'Precio de Venta',
        'Stock_Minimo' => 'Stock Mínimo',
        'Stock_Maximo' => 'Stock Máximo',
        'Descripcion'  => 'Descripción',
        'Sku'          => 'SKU',
        'Categoria_Id' => 'Categoría',
        'Proveedor_Id' => 'Proveedor'
    ];
    $campoExport = str_ireplace(array_keys($reemplazosExport), array_values($reemplazosExport), $campoExport);

    if ($fila["tabla_afectada"] === "productos" && $campoExport === "Estado") {
        if (strcasecmp($valNvoExport, "Inactivo") === 0) {
            $campoExport = "producto dado de baja";
        } elseif (strcasecmp($valNvoExport, "Activo") === 0) {
            $campoExport = "producto reactivado";
        }
    }

    if ($campoExport === "Solicitud de compra cancelada") {
        $valAntExport = "";
        $valNvoExport = preg_replace('/^CANCELADO\s*\([^)]*\)\s*/i', 'CANCELADO ', $valNvoExport);
    }

    fputcsv(
        $salida,
        [

            $nombreModuloExport,

            $fila["elemento_modificado"],

            $campoExport,

            str_replace(
                ["\r", "\n"],
                " ",
                $valAntExport
            ),

            str_replace(
                ["\r", "\n"],
                " ",
                $valNvoExport
            ),

            $fila["usuario"] ?? "",

            date(
                "d/m/Y H:i:s",
                strtotime(
                    $fila["fecha"]
                )
            )

        ],
        ";"
    );
}

fclose($salida);
exit;
