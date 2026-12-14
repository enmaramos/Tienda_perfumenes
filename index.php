<?php
// Este es el archivo que se queda afuera en la raíz

// Capturamos lo que el usuario escribe en la URL
$seccion = isset($_GET['url']) ? $_GET['url'] : 'inicio';

// Decidimos qué archivo de la carpeta "views" mostrar
switch ($seccion) {

    case 'inicio':
    case 'contacto':
        include 'views/public/home.php';
        break;

    case 'catalogo':
    case 'categoria':
    case 'damas':
    case 'caballeros':
        include 'views/public/catalogo.php';
        break;

    case 'producto':
    case 'detalle-producto':
    case 'detalle_produc':
        include 'views/public/detalle_produc.php';
        break;

    case 'panel-secreto': // Este es tu link oculto para trabajadores
        include 'views/admin/login.php';
        break;

    case 'admin-login':
        include 'views/admin/login.php';
        break;

    case 'admin-usiarios':
        include 'views/admin/usuarios.php';
        break;

    case 'admin-dashboard':
        include 'views/admin/dashboard.php';
        break;

    case 'admin-inventario':
        include 'views/admin/inventario.php';
        break;

    case 'admin-facturacion':
        include 'views/admin/facturacion.php';
        break;

    case 'admin-historial-facturas':
        include 'views/admin/historial_fac.php';
        break;

    case 'admin-detalle-facturas':
        include 'views/admin/detalle_fac.php';
        break;

    case 'admin-descuentos':
        include 'views/admin/descuentos.php';
        break;

    case 'admin-confi_web':
        include 'views/admin/confi_web.php';
        break;

    case 'admin-recuperar-contraseña':
        include 'views/admin/recuperar_contrasena.php';
        break;

    case 'admin-proveedores':
        include 'views/admin/proveedor.php';
        break;

    case 'admin-categoria':
        include 'views/admin/categoria.php';
        break;

    case 'admin-auditoria':
        include 'views/admin/auditoria.php';
        break;

    case 'admin-clientes':
        include 'views/admin/clientes.php';
        break;

    case 'admin-creditos':
        include 'views/admin/creditos.php';
        break;

    case 'admin-regalias':
        include 'views/admin/regalias.php';
        break;

    default:
        echo "Lo siento, esta página no existe.";
        break;
}
