<?php


include("../config/conexion.php");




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
    $campo = 'estado';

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
| AGREGAR PRODUCTO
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

    try {

        $usuario =
            $_SESSION['id_usuario'] ?? null;

        $nombre =
            trim($_POST['nombre']);

        $sku =
            trim($_POST['sku']);

        $precio =
            floatval($_POST['precio']);

        $stock_minimo =
            intval($_POST['stock_minimo']);

        $stock_maximo =
            intval($_POST['stock_maximo']);

        $descripcion =
            trim($_POST['descripcion']);

        $categoria =
            intval($_POST['categoria']);

        $stock_actual =
            0;

        $imagen =
            null;


        /*
        |------------------------------------------------------------------
        | VALIDAR SKU
        |------------------------------------------------------------------
        */

        $sql = "

        SELECT id
        FROM productos
        WHERE sku=?

        ";

        $stmt =
            $conn->prepare($sql);

        $stmt->bind_param(
            "s",
            $sku
        );

        $stmt->execute();

        if (

            $stmt
            ->get_result()
            ->num_rows > 0

        ) {

            echo json_encode([

                'estado' =>
                'sku_duplicado'

            ]);

            exit;
        }


        /*
        |------------------------------------------------------------------
        | SUBIR IMAGEN
        |------------------------------------------------------------------
        */

        if (

            isset($_FILES['imagen'])
            &&
            $_FILES['imagen']['error']
            ===
            UPLOAD_ERR_OK

        ) {

            $directorio =

                $_SERVER['DOCUMENT_ROOT']
                .
                '/Tienda_perfumenes/uploads/productos/';


            if (

                !is_dir(
                    $directorio
                )

            ) {

                mkdir(

                    $directorio,

                    0777,

                    true

                );
            }


            $extension =

                strtolower(

                    pathinfo(

                        $_FILES['imagen']['name'],

                        PATHINFO_EXTENSION

                    )

                );


            $nombreArchivo =

                'producto_'

                .

                time()

                .

                '_'

                .

                uniqid()

                .

                '.'

                .

                $extension;


            $rutaFisica =

                $directorio
                .
                $nombreArchivo;


            if (

                move_uploaded_file(

                    $_FILES['imagen']['tmp_name'],

                    $rutaFisica

                )

            ) {

                $imagen =

                    'uploads/productos/'
                    .
                    $nombreArchivo;
            }
        }


        /*
        |------------------------------------------------------------------
        | INSERTAR PRODUCTO
        |------------------------------------------------------------------
        */

        $sql = "

        INSERT INTO productos

        (

        sku,
        nombre,
        descripcion,
        precio_venta,
        stock_actual,
        stock_minimo,
        stock_maximo,
        imagen_url,
        categoria_id,
        activo

        )

        VALUES

        (

        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        1

        )

        ";

        $stmt =
            $conn->prepare($sql);

        $stmt->bind_param(

            "sssdiiisi",

            $sku,
            $nombre,
            $descripcion,
            $precio,
            $stock_actual,
            $stock_minimo,
            $stock_maximo,
            $imagen,
            $categoria

        );

        $stmt->execute();


        $idProducto =
            $conn->insert_id;



        /*
        |------------------------------------------------------------------
        | AUDITORÍA
        |------------------------------------------------------------------
        */

        $sqlAudit = "

        INSERT INTO auditoria_cambios

        (

        tabla_afectada,
        registro_id,
        campo_modificado,
        valor_anterior,
        valor_nuevo,
        usuario_id

        )

        VALUES

        (

        ?,
        ?,
        ?,
        ?,
        ?,
        ?

        )

        ";

        $stmtAudit =
            $conn->prepare(
                $sqlAudit
            );


        $tabla =
            'productos';

        $campo =
            'ingreso de nuevo producto';

        $anterior =
            null;

        $nuevo =

            'Nombre: '
            .
            $nombre

            .

            ' | SKU: '

            .
            $sku

            .

            ' | Precio: '

            .
            $precio;


        $stmtAudit
            ->bind_param(

                "sisssi",

                $tabla,
                $idProducto,
                $campo,
                $anterior,
                $nuevo,
                $usuario

            );

        $stmtAudit
            ->execute();



        echo json_encode([

            'estado' =>
            'ok'

        ]);

        exit;
    } catch (Exception $e) {

        echo json_encode([

            'estado' =>
            'error',

            'mensaje' =>
            $e->getMessage()

        ]);

        exit;
    }
}










/*
|-------------------------------------------------------------------------------------------------------------------------------------------------------------------
|                                                                                GUARDAR EDICIÓN
|-------------------------------------------------------------------------------------------------------------------------------------------------------------------
*/

if (

    $_SERVER['REQUEST_METHOD'] === 'POST'
    &&
    isset($_POST['accion'])
    &&
    $_POST['accion'] === 'guardar_edicion'

) {

    session_start();

    header('Content-Type: application/json');

    try {

        $id =
            intval($_POST['id']);

        $nombre =
            trim($_POST['nombre']);

        $sku =
            trim($_POST['sku']);

        $precio =
            floatval($_POST['precio']);

        $stock_minimo =
            intval($_POST['stock_minimo']);

        $stock_maximo =
            intval($_POST['stock_maximo']);

        $descripcion =
            trim($_POST['descripcion']);

        $usuario =
            $_SESSION['id_usuario'] ?? null;



        /*
        |--------------------------------------------------------------------------
        | VALIDAR SKU
        |--------------------------------------------------------------------------
        */

        $sql =

            "SELECT id
            FROM productos
            WHERE sku = ?
            AND id <> ?";

        $stmt =
            $conn->prepare($sql);

        $stmt->bind_param(
            "si",
            $sku,
            $id
        );

        $stmt->execute();

        $existe =
            $stmt
            ->get_result();

        if (

            $existe->num_rows > 0

        ) {

            echo json_encode([

                'estado' =>
                'sku_duplicado'

            ]);

            exit;
        }



        /*
        |--------------------------------------------------------------------------
        | OBTENER DATOS ANTERIORES
        |--------------------------------------------------------------------------
        */

        $sql =

            "SELECT *
            FROM productos
            WHERE id=?";

        $stmt =
            $conn->prepare($sql);

        $stmt->bind_param(
            "i",
            $id
        );

        $stmt->execute();

        $anterior =
            $stmt
            ->get_result()
            ->fetch_assoc();



        if (!$anterior) {

            throw new Exception(
                'Producto no encontrado'
            );
        }


        /*
|--------------------------------------------------------------------------
| IMAGEN (CORREGIDO DEFINITIVO)
|--------------------------------------------------------------------------
*/

        $imagen =
            $anterior['imagen_url'];


        /*
SUBIR NUEVA IMAGEN
*/

        if (

            isset($_FILES['imagen'])
            &&
            $_FILES['imagen']['error'] === UPLOAD_ERR_OK

        ) {

            /*
    RUTA REAL DEL PROYECTO
    */

            $directorio =

                $_SERVER['DOCUMENT_ROOT']
                .
                '/Tienda_perfumenes/uploads/productos/';


            /*
    CREAR CARPETA
    */

            if (

                !is_dir($directorio)

            ) {

                mkdir(
                    $directorio,
                    0777,
                    true
                );
            }


            /*
    EXTENSIÓN
    */

            $extension =

                strtolower(

                    pathinfo(

                        $_FILES['imagen']['name'],

                        PATHINFO_EXTENSION

                    )

                );


            /*
    NOMBRE ÚNICO
    */

            $nombreArchivo =

                'producto_'
                .
                time()
                .
                '_'
                .
                uniqid()
                .
                '.'
                .
                $extension;


            /*
    GUARDAR ARCHIVO
    */

            $rutaFisica =

                $directorio
                .
                $nombreArchivo;


            /*
    RUTA PARA MYSQL
    */

            $rutaBD =

                'uploads/productos/'
                .
                $nombreArchivo;


            if (

                !move_uploaded_file(

                    $_FILES['imagen']['tmp_name'],

                    $rutaFisica

                )

            ) {

                throw new Exception(
                    'No se pudo guardar la imagen'
                );
            }



            /*
    ACTUALIZAR RUTA
    */

            $imagen =
                $rutaBD;
        }



        /*
        |--------------------------------------------------------------------------
        | ACTUALIZAR PRODUCTO
        |--------------------------------------------------------------------------
        */

        $sql =

            "UPDATE productos

            SET

            nombre=?,
            sku=?,
            descripcion=?,
            precio_venta=?,
            stock_minimo=?,
            stock_maximo=?,
            imagen_url=?

            WHERE id=?";


        $stmt =
            $conn->prepare($sql);

        $stmt->bind_param(

            "sssdiisi",

            $nombre,
            $sku,
            $descripcion,
            $precio,
            $stock_minimo,
            $stock_maximo,
            $imagen,
            $id

        );

        $stmt->execute();


        /*
|--------------------------------------------------------------------------
| AUDITORÍA (UNA SOLA FILA - PRECISA)
|--------------------------------------------------------------------------
*/

        $nuevos = [

            'nombre' =>
            trim($nombre),

            'sku' =>
            trim($sku),

            'descripcion' =>
            trim($descripcion),

            'precio_venta' =>
            number_format(
                (float)$precio,
                2,
                '.',
                ''
            ),

            'stock_minimo' =>
            (int)$stock_minimo,

            'stock_maximo' =>
            (int)$stock_maximo,

            'imagen_url' =>
            trim($imagen)

        ];


        $campos = [];

        $anteriores = [];

        $nuevosValores = [];


        /*
|--------------------------------------------------------------------------
| COMPARAR SOLO CAMBIOS REALES
|--------------------------------------------------------------------------
*/

        foreach (

            $nuevos
            as
            $campo => $nuevo

        ) {

            $viejo =
                $anterior[$campo]
                ??
                '';


            /*
    NORMALIZAR SEGÚN TIPO
    */

            if (

                $campo === 'precio_venta'

            ) {

                $viejo =
                    number_format(
                        (float)$viejo,
                        2,
                        '.',
                        ''
                    );
            }


            if (

                $campo === 'stock_minimo'
                ||
                $campo === 'stock_maximo'

            ) {

                $viejo =
                    (int)$viejo;
            }


            if (

                $campo === 'nombre'
                ||
                $campo === 'sku'
                ||
                $campo === 'descripcion'
                ||
                $campo === 'imagen_url'

            ) {

                $viejo =
                    trim(
                        (string)$viejo
                    );
            }


            /*
    COMPARAR
    */

            if (

                $viejo != $nuevo

            ) {

                $campos[] =
                    $campo;

                $anteriores[] =
                    $anterior[$campo];

                $nuevosValores[] =
                    $nuevo;
            }
        }



        /*
|--------------------------------------------------------------------------
| INSERTAR AUDITORÍA SOLO SI HUBO CAMBIOS
|--------------------------------------------------------------------------
*/

        if (

            !empty($campos)

        ) {

            $sql =

                "INSERT INTO auditoria_cambios
        (

        tabla_afectada,
        registro_id,
        campo_modificado,
        valor_anterior,
        valor_nuevo,
        usuario_id

        )

        VALUES

        (

        ?,
        ?,
        ?,
        ?,
        ?,
        ?

        )";


            $stmt =
                $conn->prepare(
                    $sql
                );


            $tabla =
                'productos';


            $camposTexto =
                implode(
                    ', ',
                    $campos
                );


            $anteriorTexto =
                implode(
                    ' | ',
                    $anteriores
                );


            $nuevoTexto =
                implode(
                    ' | ',
                    $nuevosValores
                );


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



        /*
|--------------------------------------------------------------------------
| RESPUESTA
|--------------------------------------------------------------------------
*/

        echo json_encode([

            'estado' =>
            'ok'

        ]);

        exit;
    } catch (Exception $e) {

        echo json_encode([

            'estado' =>
            'error',

            'mensaje' =>
            $e->getMessage()

        ]);

        exit;
    }
}


/*
|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
|                                                                               FIN DE GUARDAR EDICIÓN
|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
*/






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
            productos.imagen_url,
            productos.activo,
            categorias.nombre AS categoria
        FROM productos
        LEFT JOIN categorias 
            ON productos.categoria_id = categorias.id
        WHERE productos.nombre LIKE ?
        OR productos.sku LIKE ?";

$stmt = $conn->prepare($sql);

$busqueda = "%$buscar%";

$stmt->bind_param("ss", $busqueda, $busqueda);

$stmt->execute();

$resultado = $stmt->get_result();

while ($producto = $resultado->fetch_assoc()) :

    $imagen = !empty($producto['imagen_url'])
        ? '../../' . str_replace(' ', '%20', $producto['imagen_url'])
        : 'https://via.placeholder.com/150';

?>

    <tr class="hover:bg-rose-50/20 transition-colors">

        <!-- PRODUCTO -->
        <td class="py-4 px-6">

            <div class="flex items-center gap-3">

                <div class="w-20 h-20 rounded-lg overflow-hidden bg-tertiary-container/30">

                    <img
                        src="<?= $imagen ?>"
                        class="w-full h-full object-cover"
                        alt="<?= $producto['nombre'] ?>" />

                </div>

                <div>

                    <div class="font-medium text-primary">
                        <?= $producto['nombre'] ?>
                    </div>

                    <div class="text-xs text-on-surface-variant">
                        <?= $producto['descripcion'] ?>
                    </div>

                </div>

            </div>

        </td>

        <!-- SKU -->
        <td class="py-4 px-6">
            <?= $producto['sku'] ?>
        </td>

        <!-- CATEGORÍA -->
        <td class="py-4 px-6">

            <span class="px-3 py-1 rounded-full bg-secondary-container/40 text-secondary text-xs">
                <?= $producto['categoria'] ?? 'Sin categoría' ?>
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
                    onclick="abrirModalEditar(<?= $producto['id'] ?>)"
                    class="text-secondary hover:text-primary transition-colors">

                    <span class="material-symbols-outlined text-xl">

                        edit_note

                    </span>

                </button>


                <?php if ((int)$producto['activo'] === 1): ?>

                    <!-- DAR DE BAJA -->
                    <button
                        onclick="cambiarEstadoProducto(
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
                        onclick="cambiarEstadoProducto(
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