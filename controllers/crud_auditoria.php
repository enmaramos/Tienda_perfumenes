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

        ac.id,
        ac.tabla_afectada,

        CASE

            WHEN ac.tabla_afectada = 'productos'
                THEN p.nombre

            WHEN ac.tabla_afectada = 'proveedores'
                THEN pr.nombre

            WHEN ac.tabla_afectada = 'categorias'
                THEN c.nombre

            WHEN ac.tabla_afectada = 'usuarios'
                THEN us.nombre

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

    LEFT JOIN proveedores pr
        ON ac.tabla_afectada = 'proveedores'
        AND ac.registro_id = pr.id

    LEFT JOIN categorias c
        ON ac.tabla_afectada = 'categorias'
        AND ac.registro_id = c.id

    LEFT JOIN usuarios us
        ON ac.tabla_afectada = 'usuarios'
        AND ac.registro_id = us.id

    LEFT JOIN usuarios u
        ON ac.usuario_id = u.id

    WHERE 1=1
    ";

    $params = [];
    $types = "";

    if (!empty($buscar)) {

        $sql .= "
        AND (

            ac.tabla_afectada LIKE ?

            OR ac.campo_modificado LIKE ?

            OR p.nombre LIKE ?

            OR pr.nombre LIKE ?

            OR c.nombre LIKE ?

            OR us.nombre LIKE ?

            OR u.nombre LIKE ?
            
            OR DATE_FORMAT(ac.fecha, '%d/%m/%Y %H:%i') LIKE ?

        )
        ";

        $busqueda =
            "%{$buscar}%";

        for ($i = 0; $i < 8; $i++) {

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

        WHEN ac.tabla_afectada = 'proveedores'
            THEN pr.nombre

        WHEN ac.tabla_afectada = 'categorias'
            THEN c.nombre

        WHEN ac.tabla_afectada = 'usuarios'
            THEN us.nombre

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

LEFT JOIN proveedores pr
    ON ac.tabla_afectada = 'proveedores'
    AND ac.registro_id = pr.id

LEFT JOIN categorias c
    ON ac.tabla_afectada = 'categorias'
    AND ac.registro_id = c.id

LEFT JOIN usuarios us
    ON ac.tabla_afectada = 'usuarios'
    AND ac.registro_id = us.id

LEFT JOIN usuarios u
    ON ac.usuario_id = u.id

WHERE 1=1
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

    $sql .= "
        AND ac.tabla_afectada = ?
    ";

    $params[] = $tabla;
    $types .= "s";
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

    fputcsv(
        $salida,
        [

            ucfirst(
                $fila["tabla_afectada"]
            ),

            $fila["elemento_modificado"],

            $fila["campo_modificado"],

            str_replace(
                ["\r", "\n"],
                " ",
                $fila["valor_anterior"] ?? ""
            ),

            str_replace(
                ["\r", "\n"],
                " ",
                $fila["valor_nuevo"] ?? ""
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
