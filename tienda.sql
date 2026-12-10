-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 10-12-2026 a las 01:36:27
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `tienda`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `abonos_credito`
--

CREATE TABLE `abonos_credito` (
  `id` int(11) NOT NULL,
  `venta_id` int(11) NOT NULL,
  `cliente_id` int(11) NOT NULL,
  `caja_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `monto` decimal(12,2) NOT NULL DEFAULT 0.00,
  `metodo_pago` enum('EFECTIVO','TRANSFERENCIA','TARJETA') NOT NULL DEFAULT 'EFECTIVO',
  `moneda` enum('NIO','USD') NOT NULL DEFAULT 'NIO',
  `monto_original` decimal(12,2) DEFAULT NULL,
  `es_prima` tinyint(1) NOT NULL DEFAULT 0,
  `saldo_anterior` decimal(12,2) NOT NULL DEFAULT 0.00,
  `saldo_nuevo` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notas` text DEFAULT NULL,
  `status` enum('ACTIVO','ANULADO') NOT NULL DEFAULT 'ACTIVO',
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `abonos_credito`
--

INSERT INTO `abonos_credito` (`id`, `venta_id`, `cliente_id`, `caja_id`, `usuario_id`, `monto`, `metodo_pago`, `moneda`, `monto_original`, `es_prima`, `saldo_anterior`, `saldo_nuevo`, `notas`, `status`, `fecha`) VALUES
(1, 6, 2, 3, 1, 500.00, 'EFECTIVO', 'NIO', 500.00, 0, 1170.00, 670.00, 'Primer abono', 'ACTIVO', '2026-12-07 17:33:26'),
(2, 6, 2, 3, 1, 300.00, 'EFECTIVO', 'NIO', 300.00, 0, 670.00, 370.00, 'Segundo abono', 'ACTIVO', '2026-12-07 17:35:45');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_cambios`
--

CREATE TABLE `auditoria_cambios` (
  `id` int(11) NOT NULL,
  `tabla_afectada` varchar(50) NOT NULL,
  `registro_id` int(11) NOT NULL,
  `campo_modificado` varchar(50) NOT NULL,
  `valor_anterior` text DEFAULT NULL,
  `valor_nuevo` text DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `auditoria_cambios`
--

INSERT INTO `auditoria_cambios` (`id`, `tabla_afectada`, `registro_id`, `campo_modificado`, `valor_anterior`, `valor_nuevo`, `usuario_id`, `fecha`) VALUES
(1, 'marcas', 1, 'Ingreso de nueva marca', NULL, 'Nombre: Lattafa | Descripción: Sin descripción', 1, '2026-11-24 19:37:18'),
(2, 'marcas', 2, 'Ingreso de nueva marca', NULL, 'Nombre: Armaf | Descripción: Sin descripción', 1, '2026-11-24 19:37:55'),
(3, 'categorias', 1, 'Ingreso de nueva categoría', NULL, 'Nombre: Perfumes | Descripción: Sin descripción', 1, '2026-11-24 19:38:25'),
(4, 'productos', 1, 'Ingreso de nuevo producto', NULL, 'Nombre: Odyssey Candee | SKU: ARMAF-ODY-01 | Descripción:  | Precio venta: C$ 900.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795550244_6b05ec240e72d.png | Estado: Activo', 1, '2026-11-24 19:57:24'),
(5, 'productos', 2, 'Ingreso de nuevo producto', NULL, 'Nombre: Yara Moi | SKU: LATTAFA-YAR-01 | Descripción:  | Precio venta: C$ 900.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 7 | Categoría: Perfumes | Imagen: producto_1795550369_6b05eca187f24.png | Estado: Activo', 1, '2026-11-24 19:59:29'),
(6, 'marcas', 3, 'Ingreso de nueva marca', NULL, 'Nombre: Bharara | Descripción: Sin descripción', 1, '2026-11-24 20:08:21'),
(7, 'productos', 3, 'Ingreso de nuevo producto', NULL, 'Nombre: Ivory | SKU: BHARARA-IVO-01 | Descripción:  | Precio venta: C$ 1,200.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795551174_6b05efc6e4000.jpg | Estado: Activo | Presentaciones/Variantes: 1 agregada(s)', 1, '2026-11-24 20:12:54'),
(8, 'productos', 4, 'Ingreso de nuevo producto', NULL, 'Nombre: Badee al Oud Sublime | SKU: LATTAFA-BAD-01 | Descripción:  | Precio venta: C$ 960.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795551396_6b05f0a4c628a.jpg | Estado: Activo | Presentaciones/Variantes: 1 agregada(s)', 1, '2026-11-24 20:16:37'),
(9, 'productos', 1, 'Imagen', 'producto_1795550244_6b05ec240e72d.png', 'producto_1795551615_6b05f17f20c15.png', 1, '2026-11-24 20:20:15'),
(10, 'productos', 2, 'Imagen', 'producto_1795550369_6b05eca187f24.png', 'producto_1795551690_6b05f1ca5b3d9.png', 1, '2026-11-24 20:21:30'),
(11, 'productos', 3, 'Imagen', 'producto_1795551174_6b05efc6e4000.jpg', 'producto_1795551737_6b05f1f9b1631.jpg', 1, '2026-11-24 20:22:17'),
(12, 'productos', 4, 'Imagen', 'producto_1795551396_6b05f0a4c628a.jpg', 'producto_1795551762_6b05f212e6ee2.jpg', 1, '2026-11-24 20:22:42'),
(13, 'productos', 5, 'Ingreso de nuevo producto', NULL, 'Nombre: Set Yara Woman | SKU: LATTAFA-YAR-SET-01 | Descripción:  | Precio venta: C$ 1,150.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795552064_6b05f3402ef20.png | Estado: Activo', 1, '2026-11-24 20:27:44'),
(14, 'productos', 6, 'Ingreso de nuevo producto', NULL, 'Nombre: Set Yara mini | SKU: LATTAFA-YAR-MIN-01 | Descripción:  | Precio venta: C$ 1,430.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795552193_6b05f3c1841b6.png | Estado: Activo', 1, '2026-11-24 20:29:53'),
(15, 'productos', 7, 'Ingreso de nuevo producto', NULL, 'Nombre: Set Noble Blush | SKU: LATTAFA-BAD-SET-01 | Descripción:  | Precio venta: C$ 1,120.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795552304_6b05f4307198c.jpg | Estado: Activo', 1, '2026-11-24 20:31:44'),
(16, 'productos', 8, 'Ingreso de nuevo producto', NULL, 'Nombre: Set Mayar | SKU: LATTAFA-MAY-SET-01 | Descripción:  | Precio venta: C$ 1,200.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795552381_6b05f47de4127.png | Estado: Activo', 1, '2026-11-24 20:33:01'),
(17, 'marcas', 4, 'Ingreso de nueva marca', NULL, 'Nombre: Emper | Descripción: Sin descripción', 1, '2026-11-24 20:34:01'),
(18, 'productos', 9, 'Ingreso de nuevo producto', NULL, 'Nombre: Stallion 53 | SKU: EMPER-STA-01 | Descripción:  | Precio venta: C$ 850.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795552497_6b05f4f1c2ebf.png | Estado: Activo', 1, '2026-11-24 20:34:57'),
(19, 'productos', 10, 'Ingreso de nuevo producto', NULL, 'Nombre: Fakhar Platin | SKU: LATTAFA-FAK-01 | Descripción:  | Precio venta: C$ 900.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795552567_6b05f5374a2c3.jpg | Estado: Activo', 1, '2026-11-24 20:36:07'),
(20, 'productos', 11, 'Ingreso de nuevo producto', NULL, 'Nombre: Odyssey Mandarin sky | SKU: ARMAF-ODY-02 | Descripción:  | Precio venta: C$ 1,170.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795552679_6b05f5a74793e.png | Estado: Activo', 1, '2026-11-24 20:37:59'),
(21, 'productos', 12, 'Ingreso de nuevo producto', NULL, 'Nombre: Qaed al Fursan | SKU: LATTAFA-QAE-01 | Descripción:  | Precio venta: C$ 700.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795552775_6b05f60767cd4.jpg | Estado: Activo', 1, '2026-11-24 20:39:35'),
(22, 'marcas', 5, 'Ingreso de nueva marca', NULL, 'Nombre: Rasasi | Descripción: Sin descripción', 1, '2026-11-24 20:43:14'),
(23, 'productos', 13, 'Ingreso de nuevo producto', NULL, 'Nombre: Set Hawas | SKU: RASASI-HAW-SET-01 | Descripción:  | Precio venta: C$ 1,590.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795553040_6b05f7105e4d5.png | Estado: Activo', 1, '2026-11-24 20:44:00'),
(24, 'productos', 14, 'Ingreso de nuevo producto', NULL, 'Nombre: Set Khamra | SKU: LATTAFA-KHA-SET-01 | Descripción:  | Precio venta: C$ 1,735.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795553145_6b05f77903a4a.jpg | Estado: Activo', 1, '2026-11-24 20:45:45'),
(25, 'marcas', 6, 'Ingreso de nueva marca', NULL, 'Nombre: Afnan | Descripción: Sin descripción', 1, '2026-11-24 20:46:33'),
(26, 'productos', 15, 'Ingreso de nuevo producto', NULL, 'Nombre: Set 9pm Rebel | SKU: AFNAN-9PM-SET-01 | Descripción:  | Precio venta: C$ 1,750.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795553463_6b05f8b74d24f.png | Estado: Activo', 1, '2026-11-24 20:51:03'),
(27, 'productos', 16, 'Ingreso de nuevo producto', NULL, 'Nombre: Set Sky Mandarin | SKU: ARMAF-ODY-SET-01 | Descripción:  | Precio venta: C$ 1,870.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumes | Imagen: producto_1795553601_6b05f9415005e.png | Estado: Activo', 1, '2026-11-24 20:53:21'),
(28, 'respaldos', 0, 'Respaldo Manual GZ', 'manual_bd_2026-11-24_15-01-36.sql.gz', 'Generado por General (5.76 KB)', 1, '2026-11-24 21:01:40'),
(29, 'respaldos', 0, 'Eliminación de Respaldo', 'manual_bd_2026-11-24_15-01-36.sql.gz', 'Eliminado por General (5.76 KB)', 1, '2026-11-24 21:02:38'),
(30, 'cajas', 1, 'APERTURA', NULL, 'Apertura de Turno #1 con Base $27.29', 1, '2026-11-24 21:12:53'),
(31, 'productos', 11, 'Solicitud de compra (#FAC-COM-2026-0001)', 'Stock: 0', 'Nueva orden (+10)', 1, '2026-11-24 21:15:26'),
(32, 'productos', 11, 'Recepción de compra (#FAC-COM-2026-0001)', 'Stock: 0', 'Stock: 10', 1, '2026-11-24 21:15:46'),
(33, 'productos', 1, 'Solicitud de compra (#FAC-COM-2026-0002)', 'Stock: 0', 'Nueva orden (+11)', 1, '2026-11-24 21:39:02'),
(34, 'productos', 1, 'Recepción de compra (#FAC-COM-2026-0002)', 'Stock: 0', 'Stock: 11', 1, '2026-11-24 21:39:25'),
(35, 'ventas', 0, 'Venta exitosa', NULL, 'Productos: Odyssey Candee | Factura: FAC-VEN-2026-0001 | Total: $900.00', 1, '2026-11-24 22:38:44'),
(37, 'ventas', 4, 'Venta exitosa', NULL, 'Productos: Odyssey Mandarin sky | Factura: FAC-VEN-2026-0001 | Total: $1,170.00', 1, '2026-11-24 22:44:06'),
(38, 'ventas', 5, 'Venta exitosa', NULL, 'Productos: Odyssey Mandarin sky, Odyssey Candee | Factura: FAC-VEN-2026-0002 | Total: $4,200.00', 1, '2026-11-24 22:44:59'),
(39, 'cajas', 1, 'CIERRE', NULL, 'Cierre Turno #1 | Esperado: C$ 6,370.00 | Real: C$ 6,370.00 | Dif: C$ 0.00', 1, '2026-11-24 22:50:55'),
(40, 'respaldos', 0, 'Respaldo Automático GZ (11:50 PM)', 'auto_bd_2026-11-24.sql.gz', 'Generado por Sistema (Automático 11:50 PM) (6.68 KB)', 1, '2026-11-25 05:50:04'),
(41, 'configuracion_web', 1, 'Contacto y Redes Sociales', 'Dirección: 11 Western Haven Gicot 011 À Managua, Nicaragua | Correo: info@glance.com | Horario: Open 24/7 (Atenci¾n continua en lÝnea)', 'Dirección: 11 Western Haven Gicot 011 · Managua, Nicaragua | Correo: info@garagon.com | Horario: Open 24/7 (Atención continua en línea)', 1, '2026-11-25 20:59:42'),
(42, 'configuracion_web', 1, 'Identidad y Nombre de Tienda', 'Nombre Web: PerfumerÝa Garagon', 'Nombre Web: Perfumería  Garagon', 1, '2026-11-25 21:05:03'),
(43, 'configuracion_web', 1, 'Colores y Tipografía Web', 'Color Acento: #a65d57 | Fondo Página: #ffffff | Tarjetas: #ffffff | Texto: #141414', 'Color Acento: #e11d48 | Fondo Página: #0b0910 | Tarjetas: #27272a | Texto: #ffffff', 1, '2026-11-25 21:25:04'),
(44, 'promociones', 1, 'Creación de Promoción', NULL, 'Oferta: Black Fridey | Perfume: Set Khamra | Descuento: 10% | Vigencia: 25/11/2026 al 30/11/2026 | Estado: ACTIVA', 1, '2026-11-25 21:51:37'),
(45, 'clientes', 2, 'Nuevo cliente', NULL, 'Cliente: Enmanuel Josue Serrano Ramos | Tel: 88688476 | Crédito: SÍ | Tope: Sin límite | Pago: Flexible (sin día fijo)', 1, '2026-12-07 17:26:10'),
(46, 'cajas', 2, 'APERTURA', NULL, 'Apertura de Turno #2 con Base C$ 0.00', 1, '2026-12-07 17:26:39'),
(47, 'ventas', 6, 'Venta al crédito', NULL, 'Cliente: Enmanuel Josue Serrano Ramos | Productos: Odyssey Mandarin sky | Factura: FAC-VEN-2026-0003 | Total: C$ 1,170.00 | Prima: C$ 0.00 | Saldo: C$ 1,170.00', 1, '2026-12-07 17:27:42'),
(48, 'cajas', 2, 'CIERRE', NULL, 'Cierre Turno #2 | Esperado: C$ 0.00 | Real: C$ 0.00 | Dif: C$ 0.00', 1, '2026-12-07 17:30:24'),
(49, 'cajas', 3, 'APERTURA', NULL, 'Apertura de Turno #3 con Base C$ 0.00', 1, '2026-12-07 17:32:44'),
(50, 'abonos_credito', 1, 'Registro de abono', 'Saldo: C$ 1,170.00', 'Abono #1 | Factura: FAC-VEN-2026-0003 | Cliente: Enmanuel Josue Serrano Ramos | Monto: C$ 500.00 | Saldo restante: C$ 670.00', 1, '2026-12-07 17:33:26'),
(51, 'abonos_credito', 2, 'Registro de abono', 'Saldo: C$ 670.00', 'Abono #2 | Factura: FAC-VEN-2026-0003 | Cliente: Enmanuel Josue Serrano Ramos | Monto: C$ 300.00 | Saldo restante: C$ 370.00', 1, '2026-12-07 17:35:46'),
(52, 'cajas', 3, 'CIERRE', NULL, 'Cierre Turno #3 | Esperado: C$ 800.00 | Real: C$ 800.00 | Dif: C$ 0.00', 1, '2026-12-07 18:20:39'),
(53, 'accesos', 1, 'Cierre de sesión', NULL, 'Usuario: General | Rol: Administrador | Sesión cerrada correctamente | IP: ::1', 1, '2026-12-07 18:28:30'),
(54, 'accesos', 1, 'Inicio de sesión', NULL, 'Usuario: General | Rol: Administrador | Correo: General1234@gmail.com | IP: ::1', 1, '2026-12-07 18:28:31'),
(55, 'promociones_regalias', 2, 'Nueva promo de regalía', NULL, 'Promo: Promoción Navideña | Condición: 2 perfume(s) (Todos) | Regalía x1', 1, '2026-12-07 19:22:37'),
(56, 'promociones_regalias', 2, 'Estado promo regalía', 'Activa', 'Pausada', 1, '2026-12-07 19:23:25'),
(57, 'promociones_regalias', 2, 'Estado promo regalía', 'Pausada', 'Activa', 1, '2026-12-07 19:23:29'),
(58, 'promociones_regalias', 2, 'Edición de promo de regalía', NULL, 'Promo: Promoción Navideña | Condición: 2 perfume(s) (Todos) | Regalía x1', 1, '2026-12-07 20:07:23'),
(59, 'productos', 17, 'Ingreso de nuevo producto', NULL, 'Nombre: Muestra Badee al Oud Sublime | SKU: ADADADADASDSA | Descripción:  | Precio venta: C$ 0.00 | Stock actual: 0 | Stock mínimo: 0 | Stock máximo: 0 | Categoría: Regalías | Imagen: Sin imagen | Estado: Activo', 1, '2026-12-07 20:14:49'),
(60, 'productos', 4, 'Solicitud de compra (#FAC-COM-2026-0003)', 'Stock: 0', 'Nueva orden (+10)', 1, '2026-12-07 20:18:35'),
(61, 'productos', 2, 'Solicitud de compra (#FAC-COM-2026-0003)', 'Stock: 0', 'Nueva orden (+5)', 1, '2026-12-07 20:18:35'),
(62, 'productos', 4, 'Recepción de compra (#FAC-COM-2026-0003)', 'Stock: 0', 'Stock: 10', 1, '2026-12-07 20:18:48'),
(63, 'productos', 2, 'Recepción de compra (#FAC-COM-2026-0003)', 'Stock: 0', 'Stock: 5', 1, '2026-12-07 20:18:48'),
(64, 'promociones', 1, 'Edición de Promoción', 'Oferta: Black Fridey | Perfume: Set Khamra | Descuento: 10% | Vigencia: 25/11/2026 al 30/11/2026', 'Oferta: Mes del Navideño | Perfume: Set Khamra | Descuento: 10% | Vigencia: 07/12/2026 al 31/12/2026', 1, '2026-12-07 20:21:07'),
(65, 'promociones_regalias', 4, 'Nueva promo de regalía', NULL, 'Promo: prueba de regalía 2 | Condición: 2 perfume(s) (Todos) | Regalía x1', 1, '2026-12-07 22:01:18'),
(66, 'productos', 15, 'Solicitud de compra (#FAC-COM-2026-0004)', 'Stock: 0', 'Nueva orden (+10)', 1, '2026-12-07 22:04:45'),
(67, 'productos', 15, 'Recepción de compra (#FAC-COM-2026-0004)', 'Stock: 0', 'Stock: 10', 1, '2026-12-07 22:04:54'),
(68, 'productos', 12, 'Solicitud de compra (#FAC-COM-2026-0005)', 'Stock: 0', 'Nueva orden (+10)', 1, '2026-12-07 22:05:16'),
(69, 'productos', 12, 'Recepción de compra (#FAC-COM-2026-0005)', 'Stock: 0', 'Stock: 10', 1, '2026-12-07 22:05:43'),
(70, 'variantes_producto', 1, 'Solicitud de compra (#FAC-COM-2026-0006)', 'Stock: 0', 'Nueva orden (+10)', 1, '2026-12-07 22:07:31'),
(71, 'variantes_producto', 1, 'Recepción de compra (#FAC-COM-2026-0006)', 'Stock: 0', 'Stock: 10', 1, '2026-12-07 22:07:36'),
(72, 'promociones_regalias', 7, 'Nueva promo de regalía', NULL, 'Promo: Prueba 3 | Condición: Mínimo 3 uds en 1 perfume(s) seleccionado(s) | Regalía x1', 1, '2026-12-07 22:34:47'),
(73, 'promociones_regalias', 8, 'Nueva promo de regalía', NULL, 'Promo: prueba 4 | Condición: Compra mínima C$ 2,000.00 (perfumes de Hombre) | Regalía x1', 1, '2026-12-07 22:36:03'),
(74, 'categorias', 2, 'Nombre', 'Regalías', 'Muestras', 1, '2026-12-07 22:39:18'),
(75, 'productos', 17, 'Solicitud de compra (#FAC-COM-2026-0007)', 'Stock: 0', 'Nueva orden (+10)', 1, '2026-12-07 22:40:12'),
(76, 'productos', 17, 'Recepción de compra (#FAC-COM-2026-0007)', 'Stock: 0', 'Stock: 10', 1, '2026-12-07 22:40:23'),
(77, 'regalias', 2, 'Regalía entregada sin venta', NULL, 'Artículo: Muestra Badee al Oud Sublime x1 | Para: Amigo | Motivo: Regalo del dueño | Costo est.: C$ 100.00', 1, '2026-12-07 22:57:39'),
(78, 'ventas', 7, 'Venta exitosa', NULL, 'Cliente: Cliente General | Productos: Set 9pm Rebel, Muestra Badee al Oud Sublime [Regalía] | Factura: FAC-VEN-2026-0004 | Total: C$ 1,750.00', 1, '2026-12-07 22:58:41'),
(79, 'accesos', 1, 'Cierre de sesión', NULL, 'Usuario: General | Rol: Administrador | Sesión cerrada correctamente | IP: ::1', 1, '2026-12-09 15:12:34'),
(80, 'accesos', 1, 'Inicio de sesión', NULL, 'Usuario: General | Rol: Administrador | Correo: General1234@gmail.com | IP: ::1', 1, '2026-12-09 15:16:03'),
(81, 'accesos', 1, 'Cierre de sesión', NULL, 'Usuario: General | Rol: Administrador | Sesión cerrada correctamente | IP: ::1', 1, '2026-12-09 15:16:34'),
(82, 'accesos', 1, 'Inicio de sesión', NULL, 'Usuario: General | Rol: Administrador | Correo: General1234@gmail.com | IP: ::1', 1, '2026-12-09 15:52:03'),
(83, 'respaldos', 0, 'Respaldo Automático GZ (10:00 AM)', 'auto_bd_2026-12-09.sql.gz', 'Generado por Sistema (Automático 10:00 AM) (10.68 KB)', 1, '2026-12-09 16:02:32'),
(84, 'respaldos', 0, 'Respaldo Automático GZ (10:10 AM)', 'auto_bd_2026-12-09.sql.gz', 'Generado por Sistema (Automático 10:10 AM) (10.71 KB)', 1, '2026-12-09 16:10:10'),
(85, 'productos', 13, 'Ingreso directo compra (#FAC-COM-2026-0008)', 'Stock: 0', 'Stock: 5 (+5)', 1, '2026-12-09 16:41:08'),
(86, 'proveedores', 2, 'Ingreso de nuevo proveedor', NULL, 'Empresa: Prueba | Contacto: Prueba | Teléfono: 123123123123 | Email: aadadad@ghaas.com | Dirección: Adadadasd | Notas: Asdadasdadasda | Imagen: Sin imagen', 1, '2026-12-09 17:01:56'),
(87, 'productos', 18, 'Ingreso de nuevo producto', NULL, 'Nombre: Prueba | SKU: PREUEBA | Descripción:  | Precio venta: C$ 555.00 | Stock actual: 0 | Stock mínimo: 1 | Stock máximo: 9 | Categoría: Perfumes | Imagen: Sin imagen | Estado: Activo', 1, '2026-12-09 17:03:04'),
(88, 'productos', 18, 'Proveedor', 'Perfumería Garagón (Surtido Interno)', 'prueba', 1, '2026-12-09 17:03:37'),
(89, 'productos', 18, 'Solicitud de compra (#FAC-COM-2026-0009)', 'Stock: 0', 'Nueva orden (+5)', 1, '2026-12-09 17:04:51'),
(90, 'accesos', 1, 'Cierre de sesión', NULL, 'Usuario: General | Rol: Administrador | Sesión cerrada correctamente | IP: ::1', 1, '2026-12-09 20:00:24'),
(91, 'accesos', 1, 'Inicio de sesión', NULL, 'Usuario: General | Rol: Administrador | Correo: General1234@gmail.com | IP: ::1', 1, '2026-12-09 20:11:35'),
(92, 'accesos', 1, 'Inicio de sesión', NULL, 'Usuario: General | Rol: Administrador | Correo: General1234@gmail.com | IP: ::1', 1, '2026-12-09 23:54:07'),
(93, 'productos', 12, 'Merma / Daño / Quiebre', 'Stock: 10', 'Stock: 9 (-1 ud) | Pérdida: C$ 500.00', 1, '2026-12-09 23:54:59'),
(94, 'regalias', 6, 'Regalía entregada sin venta', NULL, 'Artículo: Badee al Oud Sublime x1 | Para: Juan Perez | Motivo: Otro | Costo est.: C$ 0.00', 1, '2026-12-10 00:13:11'),
(95, 'regalias', 7, 'Regalía entregada sin venta', NULL, 'Artículo: Qaed al Fursan x1 | Para: Maria | Motivo: Cortesía a cliente | Costo est.: C$ 500.00 | Pendiente de reposición (Deudor: General)', 1, '2026-12-10 00:14:01'),
(96, 'ventas', 12, 'Venta exitosa', NULL, 'Cliente: Cliente General | Productos: Set Hawas | Factura: FAC-VEN-2026-0005 | Total: C$ 4,500.00', 1, '2026-12-10 00:29:16'),
(97, 'ventas', 12, 'Venta anulada', 'COMPLETADO', 'Productos: Set Hawas | Factura anulada: FAC-VEN-2026-0005 | Total: C$ 4,500.00', 1, '2026-12-10 00:29:32'),
(98, 'ventas', 13, 'Venta exitosa', NULL, 'Cliente: Enmanuel Josue Serrano Ramos | Productos: Set Hawas | Factura: FAC-VEN-2026-0006 | Total: C$ 4,500.00', 1, '2026-12-10 00:30:05'),
(99, 'ventas', 13, 'Venta anulada', 'COMPLETADO', 'Productos: Set Hawas | Factura anulada: FAC-VEN-2026-0006 | Total: C$ 4,500.00', 1, '2026-12-10 00:31:27'),
(100, 'ventas', 14, 'Venta exitosa', NULL, 'Cliente: Cliente General | Productos: Set Hawas, Qaed al Fursan [Regalía] | Factura: FAC-VEN-2026-0007 | Total: C$ 4,500.00', 1, '2026-12-10 00:31:49'),
(101, 'ventas', 14, 'Venta anulada', 'COMPLETADO', 'Productos: Set Hawas, Qaed al Fursan | Factura anulada: FAC-VEN-2026-0007 | Total: C$ 4,500.00', 1, '2026-12-10 00:32:16'),
(102, 'clientes', 5, 'Nuevo cliente', NULL, 'Cliente: Maria Lopez | Tel: 53454545 | Crédito: Solo Contado', 1, '2026-12-10 00:32:42'),
(103, 'ventas', 15, 'Venta exitosa', NULL, 'Cliente: Maria Lopez | Productos: Set Hawas, Qaed al Fursan [Regalía] | Factura: FAC-VEN-2026-0008 | Total: C$ 4,500.00', 1, '2026-12-10 00:33:15');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cajas`
--

CREATE TABLE `cajas` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `monto_inicial` decimal(12,2) NOT NULL DEFAULT 0.00,
  `fecha_apertura` timestamp NOT NULL DEFAULT current_timestamp(),
  `monto_final` decimal(12,2) DEFAULT NULL,
  `total_ventas_efectivo` decimal(12,2) DEFAULT 0.00,
  `total_ventas_transferencia` decimal(12,2) DEFAULT 0.00,
  `total_ventas_tarjeta` decimal(12,2) DEFAULT 0.00,
  `total_abonos_credito` decimal(12,2) NOT NULL DEFAULT 0.00,
  `diferencia` decimal(12,2) DEFAULT 0.00,
  `fecha_cierre` datetime DEFAULT NULL,
  `status` enum('ABIERTA','CERRADA') NOT NULL DEFAULT 'ABIERTA',
  `notas_apertura` text DEFAULT NULL,
  `desglose_apertura_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `notas_cierre` text DEFAULT NULL,
  `desglose_cierre_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `cajas`
--

INSERT INTO `cajas` (`id`, `usuario_id`, `monto_inicial`, `fecha_apertura`, `monto_final`, `total_ventas_efectivo`, `total_ventas_transferencia`, `total_ventas_tarjeta`, `total_abonos_credito`, `diferencia`, `fecha_cierre`, `status`, `notas_apertura`, `desglose_apertura_json`, `notas_cierre`, `desglose_cierre_json`) VALUES
(1, 1, 1000.00, '2026-11-24 21:12:53', 6370.00, 5370.00, 0.00, 0.00, 0.00, 0.00, '2026-11-24 16:50:55', 'CERRADA', 'Fondo fijo asignado para cambio', '{\"modo\":\"directo\",\"cordobas\":{},\"dolares\":{},\"subtotal_nio\":1000,\"subtotal_usd\":0,\"total_consolidado_usd\":27.29}', '', '{\"modo\":\"directo\",\"cordobas\":{},\"dolares\":{},\"subtotal_nio\":1972,\"subtotal_usd\":120,\"total_real_nio\":6370,\"total_real_usd\":173.81,\"diferencia_nio\":0,\"diferencia_usd\":0,\"diferencia\":0}'),
(2, 1, 0.00, '2026-12-07 17:26:38', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-12-07 11:30:24', 'CERRADA', 'Fondo fijo asignado para cambio', '{\"modo\":\"directo\",\"cordobas\":{},\"dolares\":{},\"subtotal_nio\":0,\"subtotal_usd\":0,\"total_consolidado_nio\":0,\"total_consolidado_usd\":0}', '', '{\"modo\":\"directo\",\"cordobas\":{},\"dolares\":{},\"subtotal_nio\":0,\"subtotal_usd\":0,\"total_real_nio\":0,\"total_real_usd\":0,\"diferencia_nio\":0,\"diferencia_usd\":0,\"diferencia\":0}'),
(3, 1, 0.00, '2026-12-07 17:32:44', 800.00, 0.00, 0.00, 0.00, 800.00, 0.00, '2026-12-07 12:20:39', 'CERRADA', 'Fondo fijo asignado para cambio', '{\"modo\":\"directo\",\"cordobas\":{},\"dolares\":{},\"subtotal_nio\":0,\"subtotal_usd\":0,\"total_consolidado_nio\":0,\"total_consolidado_usd\":0}', '', '{\"modo\":\"directo\",\"cordobas\":{},\"dolares\":{},\"subtotal_nio\":800,\"subtotal_usd\":0,\"total_real_nio\":800,\"total_real_usd\":21.85,\"diferencia_nio\":0,\"diferencia_usd\":0,\"diferencia\":0}');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias`
--

CREATE TABLE `categorias` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `categorias`
--

INSERT INTO `categorias` (`id`, `nombre`, `descripcion`, `activo`) VALUES
(1, 'Perfumes', '', 1),
(2, 'Muestras', 'Muestras, viales y productos destinados a regalías o cortesías (sin precio de venta obligatorio)', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `cedula_ruc` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `permite_credito` tinyint(1) NOT NULL DEFAULT 0,
  `limite_credito` decimal(12,2) DEFAULT NULL COMMENT 'NULL = Sin l├¡mite de cr├®dito',
  `tipo_dia_pago` enum('FLEXIBLE','15','30','PERSONALIZADO') NOT NULL DEFAULT 'FLEXIBLE',
  `dia_pago` tinyint(3) UNSIGNED DEFAULT NULL COMMENT 'D├¡a del mes (1-31)',
  `notas` text DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `clientes`
--

INSERT INTO `clientes` (`id`, `nombre`, `telefono`, `cedula_ruc`, `email`, `direccion`, `activo`, `permite_credito`, `limite_credito`, `tipo_dia_pago`, `dia_pago`, `notas`, `fecha_creacion`) VALUES
(1, 'Cliente General', 'N/A', 'N/A', 'general@garagon.com', 'Tienda F├¡sica', 1, 0, NULL, 'FLEXIBLE', NULL, NULL, '2026-11-24 22:40:48'),
(2, 'Enmanuel Josue Serrano Ramos', '88688476', '001-130901-1010W', 'mcdavo1309@gmail.com', 'Vi.Venezuela Colegio Hispano Americano 1/2 C.O Casa #1993-94', 1, 1, NULL, 'PERSONALIZADO', 31, '', '2026-12-07 17:26:10'),
(5, 'Maria Lopez', '53454545', '001-130901-1010W', 'mcdavo1309@gmail.com', 'Vi.Venezuela Colegio Hispano Americano 1/2 C.O Casa #1993-94', 1, 0, NULL, 'FLEXIBLE', NULL, '', '2026-12-10 00:32:42');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `compras`
--

CREATE TABLE `compras` (
  `id` int(11) NOT NULL,
  `numero_orden` varchar(50) NOT NULL,
  `numero_factura_proveedor` varchar(100) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `proveedor_id` int(11) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_en_camino` datetime DEFAULT NULL,
  `fecha_entrega` datetime DEFAULT NULL,
  `fecha_cancelacion` datetime DEFAULT NULL,
  `proveedor` varchar(150) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'PENDIENTE',
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `moneda` varchar(5) NOT NULL DEFAULT 'NIO',
  `tasa_cambio` decimal(10,4) NOT NULL DEFAULT 36.6200,
  `subtotal_productos` decimal(12,2) NOT NULL DEFAULT 0.00,
  `costo_envio` decimal(12,2) NOT NULL DEFAULT 0.00,
  `peso_libras` decimal(10,2) NOT NULL DEFAULT 0.00,
  `costo_retiro` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notas` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `compras`
--

INSERT INTO `compras` (`id`, `numero_orden`, `numero_factura_proveedor`, `usuario_id`, `proveedor_id`, `fecha`, `fecha_en_camino`, `fecha_entrega`, `fecha_cancelacion`, `proveedor`, `status`, `total`, `moneda`, `tasa_cambio`, `subtotal_productos`, `costo_envio`, `peso_libras`, `costo_retiro`, `notas`) VALUES
(1, 'FAC-COM-2026-0001', '123456789', 1, 1, '2026-11-24 21:15:26', NULL, '2026-11-24 15:15:46', NULL, NULL, 'RECIBIDO', 10000.00, 'NIO', 36.6200, 10000.00, 0.00, 0.00, 0.00, ''),
(2, 'FAC-COM-2026-0002', NULL, 1, 1, '2026-11-24 21:39:02', NULL, '2026-11-24 15:39:25', NULL, NULL, 'RECIBIDO', 8250.00, 'NIO', 36.6200, 8250.00, 0.00, 0.00, 0.00, ''),
(3, 'FAC-COM-2026-0003', NULL, 1, 1, '2026-12-07 20:18:35', NULL, '2026-12-07 14:18:48', NULL, NULL, 'RECIBIDO', 0.00, 'NIO', 36.6200, 0.00, 0.00, 0.00, 0.00, ''),
(4, 'FAC-COM-2026-0004', NULL, 1, 1, '2026-12-07 22:04:45', NULL, '2026-12-07 16:04:54', NULL, NULL, 'RECIBIDO', 8000.00, 'NIO', 36.6200, 8000.00, 0.00, 0.00, 0.00, ''),
(5, 'FAC-COM-2026-0005', NULL, 1, 1, '2026-12-07 22:05:15', NULL, '2026-12-07 16:05:43', NULL, NULL, 'RECIBIDO', 5000.00, 'NIO', 36.6200, 5000.00, 0.00, 0.00, 0.00, ''),
(6, 'FAC-COM-2026-0006', NULL, 1, 1, '2026-12-07 22:07:31', NULL, '2026-12-07 16:07:36', NULL, NULL, 'RECIBIDO', 5000.00, 'NIO', 36.6200, 5000.00, 0.00, 0.00, 0.00, ''),
(7, 'FAC-COM-2026-0007', NULL, 1, 1, '2026-12-07 22:40:12', NULL, '2026-12-07 16:40:23', NULL, NULL, 'RECIBIDO', 1000.00, 'NIO', 36.6200, 1000.00, 0.00, 0.00, 0.00, ''),
(9, 'FAC-COM-2026-0008', NULL, 1, 1, '2026-12-09 16:41:07', NULL, '2026-12-09 10:41:07', NULL, NULL, 'RECIBIDO', 5550.00, 'NIO', 36.6200, 5000.00, 0.00, 5.00, 550.00, NULL),
(11, 'FAC-COM-2026-0009', NULL, 1, 2, '2026-12-09 17:04:51', NULL, NULL, NULL, NULL, 'PENDIENTE', 940.00, 'NIO', 36.6200, 500.00, 0.00, 4.00, 440.00, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion_web`
--

CREATE TABLE `configuracion_web` (
  `id` int(11) NOT NULL,
  `modo_bestsellers` enum('manual','automatico') NOT NULL DEFAULT 'manual',
  `minimo_ventas_bestseller` int(11) NOT NULL DEFAULT 3,
  `nombre_tienda` varchar(150) NOT NULL DEFAULT 'PerfumerÃ­a Garagon',
  `slogan` varchar(255) NOT NULL DEFAULT 'Haute Parfumerie & Fragancias Exclusivas',
  `logo_url` varchar(255) DEFAULT 'assets/img/logo_sin _fondo.png',
  `color_primario` varchar(30) NOT NULL DEFAULT '#d4af37',
  `color_secundario` varchar(30) NOT NULL DEFAULT '#e11d48',
  `fuente_titulos` varchar(50) NOT NULL DEFAULT 'Cinzel',
  `tamano_letra` varchar(20) NOT NULL DEFAULT 'normal',
  `tema_predeterminado` varchar(20) NOT NULL DEFAULT 'dark',
  `categorias_ocultas` text DEFAULT NULL,
  `productos_ocultos` text DEFAULT NULL,
  `color_fondo` varchar(30) NOT NULL DEFAULT '#0b0910',
  `color_cards` varchar(30) NOT NULL DEFAULT '#15121e',
  `color_texto` varchar(30) NOT NULL DEFAULT '#f4f4f5',
  `whatsapp` varchar(30) DEFAULT '50589385359',
  `telefono` varchar(30) DEFAULT '+505 8938-5359',
  `direccion` varchar(255) DEFAULT '11 Western Haven Gicot 011 À Managua, Nicaragua',
  `correo` varchar(100) DEFAULT 'info@glance.com',
  `horario` varchar(100) DEFAULT 'Open 24/7 (Atenci¾n continua en lÝnea)',
  `instagram` varchar(255) DEFAULT 'https://www.instagram.com/perfumeriagaragon?stkn=MWNyeG44aXNweXFuMw==',
  `facebook` varchar(255) DEFAULT 'https://www.facebook.com/share/19W42yGAeV/',
  `tiktok` varchar(255) DEFAULT 'https://www.tiktok.com/@perfumeria_garagon?_r=1&_t=ZS-99iABLA2iVo',
  `exigir_caja_admin` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `configuracion_web`
--

INSERT INTO `configuracion_web` (`id`, `modo_bestsellers`, `minimo_ventas_bestseller`, `nombre_tienda`, `slogan`, `logo_url`, `color_primario`, `color_secundario`, `fuente_titulos`, `tamano_letra`, `tema_predeterminado`, `categorias_ocultas`, `productos_ocultos`, `color_fondo`, `color_cards`, `color_texto`, `whatsapp`, `telefono`, `direccion`, `correo`, `horario`, `instagram`, `facebook`, `tiktok`, `exigir_caja_admin`) VALUES
(1, 'manual', 3, 'GARAGON PARFUMS', '', 'assets/img/logo_GG_transparente.png', '#e11d48', '#e11d48', 'Cinzel', '14', 'dark', NULL, NULL, '#0b0910', '#27272a', '#ffffff', '50589385359', '+505 8938-5359', '11 Western Haven Gicot 011 - Managua, Nicaragua', 'info@garagon.com', 'Atenci?n continua en l?nea 24/7', 'https://www.instagram.com/perfumeriagaragon?stkn=MWNyeG44aXNweXFuMw==', 'https://www.facebook.com/share/19W42yGAeV/', 'https://www.tiktok.com/@perfumeria_garagon?_r=1&_t=ZS-99iABLA2iVo', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_compras`
--

CREATE TABLE `detalle_compras` (
  `id` int(11) NOT NULL,
  `compra_id` int(11) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `variante_id` int(11) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `precio_costo` decimal(12,2) DEFAULT NULL,
  `costo_unitario_real` decimal(12,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalle_compras`
--

INSERT INTO `detalle_compras` (`id`, `compra_id`, `producto_id`, `variante_id`, `cantidad`, `precio_costo`, `costo_unitario_real`) VALUES
(1, 1, 11, NULL, 10, 1000.00, 1000.00),
(2, 2, 1, NULL, 11, 750.00, 750.00),
(3, 3, 4, NULL, 10, 0.00, 0.00),
(4, 3, 2, NULL, 5, 0.00, 0.00),
(5, 4, 15, NULL, 10, 800.00, 800.00),
(6, 5, 12, NULL, 10, 500.00, 500.00),
(7, 6, 3, 1, 10, 500.00, 500.00),
(8, 7, 17, NULL, 10, 100.00, 100.00),
(10, 9, 13, NULL, 5, 1000.00, 1110.00),
(12, 11, 18, NULL, 5, 100.00, 188.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_ventas`
--

CREATE TABLE `detalle_ventas` (
  `id` int(11) NOT NULL,
  `venta_id` int(11) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `variante_id` int(11) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `precio_venta_final` decimal(12,2) DEFAULT NULL,
  `costo_unitario` decimal(12,2) DEFAULT NULL,
  `tipo_precio` enum('DETALLE','MAYORISTA','REGALIA') NOT NULL DEFAULT 'DETALLE',
  `promocion_regalia_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalle_ventas`
--

INSERT INTO `detalle_ventas` (`id`, `venta_id`, `producto_id`, `variante_id`, `cantidad`, `precio_venta_final`, `costo_unitario`, `tipo_precio`, `promocion_regalia_id`) VALUES
(3, 4, 11, NULL, 1, 1170.00, 1000.00, 'DETALLE', NULL),
(4, 5, 11, NULL, 3, 1100.00, 1000.00, 'MAYORISTA', NULL),
(5, 5, 1, NULL, 1, 900.00, 750.00, 'MAYORISTA', NULL),
(6, 6, 11, NULL, 1, 1170.00, 1000.00, 'DETALLE', NULL),
(7, 7, 15, NULL, 1, 1750.00, 800.00, 'DETALLE', NULL),
(8, 7, 17, NULL, 1, 0.00, 100.00, 'REGALIA', NULL),
(14, 12, 13, NULL, 3, 1500.00, 1110.00, 'MAYORISTA', NULL),
(15, 13, 13, NULL, 3, 1500.00, 1110.00, 'MAYORISTA', NULL),
(16, 14, 13, NULL, 3, 1500.00, 1110.00, 'MAYORISTA', NULL),
(17, 14, 12, NULL, 1, 0.00, 500.00, 'REGALIA', 8),
(18, 15, 13, NULL, 3, 1500.00, 1110.00, 'MAYORISTA', NULL),
(19, 15, 12, NULL, 1, 0.00, 500.00, 'REGALIA', 8);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `lotes`
--

CREATE TABLE `lotes` (
  `id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `cantidad_ingresada` int(11) DEFAULT NULL,
  `fecha_ingreso` timestamp NOT NULL DEFAULT current_timestamp(),
  `usuario_id` int(11) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `marcas`
--

CREATE TABLE `marcas` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `imagen_url` varchar(500) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `marcas`
--

INSERT INTO `marcas` (`id`, `nombre`, `descripcion`, `imagen_url`, `activo`, `creado_en`) VALUES
(1, 'Lattafa', '', NULL, 1, '2026-11-24 19:37:18'),
(2, 'Armaf', '', NULL, 1, '2026-11-24 19:37:55'),
(3, 'Bharara', '', NULL, 1, '2026-11-24 20:08:21'),
(4, 'Emper', '', NULL, 1, '2026-11-24 20:34:01'),
(5, 'Rasasi', '', NULL, 1, '2026-11-24 20:43:13'),
(6, 'Afnan', '', NULL, 1, '2026-11-24 20:46:33');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos_caja`
--

CREATE TABLE `movimientos_caja` (
  `id` int(11) NOT NULL,
  `caja_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `tipo` enum('INGRESO','EGRESO') NOT NULL,
  `monto` decimal(12,2) NOT NULL DEFAULT 0.00,
  `concepto` varchar(255) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos_productos`
--

CREATE TABLE `movimientos_productos` (
  `id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `tipo_movimiento` enum('VENTA','COMPRA','ENTRADA','REGALIA','DAÑO','CONSUMO_PROPIO','VENCIMIENTO','AJUSTE') NOT NULL,
  `cantidad_cambio` int(11) NOT NULL,
  `notas` text DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `movimientos_productos`
--

INSERT INTO `movimientos_productos` (`id`, `producto_id`, `usuario_id`, `tipo_movimiento`, `cantidad_cambio`, `notas`, `fecha`) VALUES
(1, 11, 1, 'COMPRA', 10, 'Entrada por compra orden: FAC-COM-2026-0001 (Fac: 123456789)', '2026-11-24 21:15:46'),
(2, 1, 1, 'COMPRA', 11, 'Entrada por compra orden: FAC-COM-2026-0002 (Surtido Interno)', '2026-11-24 21:39:25'),
(5, 11, 1, 'VENTA', -1, 'Salida por Venta POS: FAC-VEN-2026-0001', '2026-11-24 22:44:06'),
(6, 11, 1, 'VENTA', -3, 'Salida por Venta POS: FAC-VEN-2026-0002', '2026-11-24 22:44:59'),
(7, 1, 1, 'VENTA', -1, 'Salida por Venta POS: FAC-VEN-2026-0002', '2026-11-24 22:44:59'),
(8, 11, 1, 'VENTA', -1, 'Salida por Venta Crédito POS: FAC-VEN-2026-0003', '2026-12-07 17:27:42'),
(10, 4, 1, 'COMPRA', 10, 'Entrada por compra orden: FAC-COM-2026-0003 (Surtido Interno)', '2026-12-07 20:18:48'),
(11, 2, 1, 'COMPRA', 5, 'Entrada por compra orden: FAC-COM-2026-0003 (Surtido Interno)', '2026-12-07 20:18:48'),
(12, 15, 1, 'COMPRA', 10, 'Entrada por compra orden: FAC-COM-2026-0004 (Surtido Interno)', '2026-12-07 22:04:54'),
(13, 12, 1, 'COMPRA', 10, 'Entrada por compra orden: FAC-COM-2026-0005 (Surtido Interno)', '2026-12-07 22:05:43'),
(14, 3, 1, 'COMPRA', 10, 'Entrada por compra orden: FAC-COM-2026-0006 (Variante: Yum Yum | Surtido Interno)', '2026-12-07 22:07:36'),
(15, 17, 1, 'COMPRA', 10, 'Entrada por compra orden: FAC-COM-2026-0007 (Surtido Interno)', '2026-12-07 22:40:23'),
(16, 17, 1, 'REGALIA', -1, 'Salida por Regalía sin venta (#2) - Regalo del dueño para Amigo', '2026-12-07 22:57:39'),
(17, 15, 1, 'VENTA', -1, 'Salida por Venta POS: FAC-VEN-2026-0004', '2026-12-07 22:58:40'),
(18, 17, 1, 'REGALIA', -1, 'Salida por Regalía Cortesía POS: FAC-VEN-2026-0004', '2026-12-07 22:58:40'),
(19, 13, 1, 'COMPRA', 5, 'Entrada directa orden: FAC-COM-2026-0008 (Surtido Interno) | Costo real: C$ 1,110.00', '2026-12-09 16:41:08'),
(23, 12, 1, 'DAÑO', -1, 'Merma (Daño / Quiebre): Sin detalle adicional | Costo unit: C$ 500.00 | Pérdida: C$ 500.00', '2026-12-09 23:54:59'),
(26, 4, 1, 'REGALIA', -1, 'Salida por Regalía sin venta (#6) - Otro para Juan Perez', '2026-12-10 00:13:11'),
(27, 12, 1, 'REGALIA', -1, 'Salida por Regalía sin venta (#7) - Cortesía a cliente para Maria [Deudor: General]', '2026-12-10 00:14:01'),
(28, 13, 1, 'VENTA', -3, 'Salida por Venta POS: FAC-VEN-2026-0005', '2026-12-10 00:29:16'),
(29, 13, 1, 'ENTRADA', 3, 'Reingreso por Anulación de Factura: FAC-VEN-2026-0005', '2026-12-10 00:29:32'),
(30, 13, 1, 'VENTA', -3, 'Salida por Venta POS: FAC-VEN-2026-0006', '2026-12-10 00:30:05'),
(31, 13, 1, 'ENTRADA', 3, 'Reingreso por Anulación de Factura: FAC-VEN-2026-0006', '2026-12-10 00:31:27'),
(32, 13, 1, 'VENTA', -3, 'Salida por Venta POS: FAC-VEN-2026-0007', '2026-12-10 00:31:49'),
(33, 12, 1, 'REGALIA', -1, 'Salida por Regalía Promo POS: FAC-VEN-2026-0007', '2026-12-10 00:31:49'),
(34, 13, 1, 'ENTRADA', 3, 'Reingreso por Anulación de Factura: FAC-VEN-2026-0007', '2026-12-10 00:32:16'),
(35, 12, 1, 'ENTRADA', 1, 'Reingreso por Anulación de Factura: FAC-VEN-2026-0007', '2026-12-10 00:32:16'),
(36, 13, 1, 'VENTA', -3, 'Salida por Venta POS: FAC-VEN-2026-0008', '2026-12-10 00:33:15'),
(37, 12, 1, 'REGALIA', -1, 'Salida por Regalía Promo POS: FAC-VEN-2026-0008', '2026-12-10 00:33:15');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id` int(11) NOT NULL,
  `sku` varchar(50) DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `precio_venta` decimal(12,2) NOT NULL,
  `precio_mayorista` decimal(12,2) DEFAULT NULL,
  `precio_compra` decimal(12,2) DEFAULT NULL,
  `stock_actual` int(11) DEFAULT 0,
  `stock_minimo` int(11) DEFAULT 0,
  `stock_maximo` int(11) DEFAULT 0,
  `imagen_url` varchar(500) DEFAULT NULL,
  `categoria_id` int(11) DEFAULT NULL,
  `marca_id` int(11) DEFAULT NULL,
  `genero` enum('Mujer','Hombre','Niño','Niña') NOT NULL DEFAULT 'Mujer',
  `tipo` enum('Perfume','Set') NOT NULL DEFAULT 'Perfume',
  `proveedor_id` int(11) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `destacado_nuevo` tinyint(1) NOT NULL DEFAULT 0,
  `destacado_bestseller` tinyint(1) NOT NULL DEFAULT 0,
  `ocultar_bestseller_auto` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id`, `sku`, `nombre`, `descripcion`, `precio_venta`, `precio_mayorista`, `precio_compra`, `stock_actual`, `stock_minimo`, `stock_maximo`, `imagen_url`, `categoria_id`, `marca_id`, `genero`, `tipo`, `proveedor_id`, `activo`, `destacado_nuevo`, `destacado_bestseller`, `ocultar_bestseller_auto`) VALUES
(1, 'ARMAF-ODY-01', 'Odyssey Candee', '', 900.00, 750.00, 750.00, 9, 5, 10, 'uploads/productos/producto_1795551615_6b05f17f20c15.png', 1, 2, 'Mujer', 'Perfume', 1, 1, 0, 0, 0),
(2, 'Lattafa-Yar-01', 'Yara Moi', '', 900.00, 750.00, NULL, 5, 5, 7, 'uploads/productos/producto_1795551690_6b05f1ca5b3d9.png', 1, 1, 'Mujer', 'Perfume', 1, 1, 0, 0, 0),
(3, 'Bharara-ivo-01', 'Ivory', '', 1200.00, 1050.00, NULL, 0, 5, 10, 'uploads/productos/producto_1795551737_6b05f1f9b1631.jpg', 1, 3, 'Mujer', 'Perfume', 1, 1, 0, 0, 0),
(4, 'Lattafa-bad-01', 'Badee al Oud Sublime', '', 960.00, 890.00, NULL, 9, 5, 10, 'uploads/productos/producto_1795551762_6b05f212e6ee2.jpg', 1, 1, 'Mujer', 'Perfume', 1, 1, 0, 0, 0),
(5, 'Lattafa-yar-set-01', 'Set Yara Woman', '', 1150.00, 1000.00, NULL, 0, 5, 10, 'uploads/productos/producto_1795552064_6b05f3402ef20.png', 1, 1, 'Mujer', 'Set', 1, 1, 0, 0, 0),
(6, 'Lattafa-yar-min-01', 'Set Yara mini', '', 1430.00, 1200.00, NULL, 0, 5, 10, 'uploads/productos/producto_1795552193_6b05f3c1841b6.png', 1, 1, 'Mujer', 'Set', 1, 1, 0, 0, 0),
(7, 'Lattafa-bad-set-01', 'Set Noble Blush', '', 1120.00, 1000.00, NULL, 0, 5, 10, 'uploads/productos/producto_1795552304_6b05f4307198c.jpg', 1, 1, 'Mujer', 'Set', 1, 1, 0, 0, 0),
(8, 'Lattafa-may-set-01', 'Set Mayar', '', 1200.00, 1050.00, NULL, 0, 5, 10, 'uploads/productos/producto_1795552381_6b05f47de4127.png', 1, 1, 'Mujer', 'Set', 1, 1, 0, 0, 0),
(9, 'Emper-sta-01', 'Stallion 53', '', 850.00, 800.00, NULL, 0, 5, 10, 'uploads/productos/producto_1795552497_6b05f4f1c2ebf.png', 1, 4, 'Hombre', 'Perfume', 1, 1, 0, 0, 0),
(10, 'Lattafa-fak-01', 'Fakhar Platin', '', 900.00, 800.00, NULL, 0, 5, 10, 'uploads/productos/producto_1795552567_6b05f5374a2c3.jpg', 1, 1, 'Hombre', 'Perfume', 1, 1, 0, 0, 0),
(11, 'Armaf-ody-02', 'Odyssey Mandarin sky', '', 1170.00, 1100.00, 1000.00, 5, 5, 10, 'uploads/productos/producto_1795552679_6b05f5a74793e.png', 1, 2, 'Hombre', 'Perfume', 1, 1, 0, 0, 0),
(12, 'Lattafa-qae-01', 'Qaed al Fursan', '', 700.00, 650.00, 500.00, 7, 5, 10, 'uploads/productos/producto_1795552775_6b05f60767cd4.jpg', 1, 1, 'Hombre', 'Perfume', 1, 1, 0, 0, 0),
(13, 'Rasasi-haw-set-01', 'Set Hawas', '', 1590.00, 1500.00, 1110.00, 2, 5, 10, 'uploads/productos/producto_1795553040_6b05f7105e4d5.png', 1, 5, 'Hombre', 'Set', 1, 1, 0, 0, 0),
(14, 'Lattafa-kha-set-01', 'Set Khamra', '', 1735.00, 1700.00, NULL, 0, 5, 10, 'uploads/productos/producto_1795553145_6b05f77903a4a.jpg', 1, 1, 'Hombre', 'Set', 1, 1, 0, 0, 0),
(15, 'Afnan-9pm-set-01', 'Set 9pm Rebel', '', 1750.00, 1700.00, 800.00, 9, 5, 10, 'uploads/productos/producto_1795553463_6b05f8b74d24f.png', 1, 6, 'Hombre', 'Set', 1, 1, 0, 0, 0),
(16, 'Armaf-ody-set-01', 'Set Sky Mandarin', '', 1870.00, 1800.00, NULL, 0, 5, 10, 'uploads/productos/producto_1795553601_6b05f9415005e.png', 1, 2, 'Hombre', 'Set', 1, 1, 0, 0, 0),
(17, 'adadadadasdsa', 'Muestra Badee al Oud Sublime', '', 0.00, NULL, 100.00, 8, 0, 0, NULL, 2, 1, 'Mujer', 'Perfume', 1, 1, 0, 0, 0),
(18, 'preueba', 'prueba', '', 555.00, 123.00, NULL, 0, 1, 9, NULL, 1, 5, 'Hombre', 'Perfume', 2, 1, 0, 0, 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `producto_promocion`
--

CREATE TABLE `producto_promocion` (
  `id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `variante_id` int(11) DEFAULT NULL,
  `promocion_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `producto_promocion`
--

INSERT INTO `producto_promocion` (`id`, `producto_id`, `variante_id`, `promocion_id`) VALUES
(1, 14, NULL, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `promociones`
--

CREATE TABLE `promociones` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `tipo_promocion` enum('PORCENTAJE','MONTO_FIJO') NOT NULL,
  `valor_descuento` decimal(10,2) NOT NULL,
  `fecha_inicio` datetime DEFAULT NULL,
  `fecha_fin` datetime DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `promociones`
--

INSERT INTO `promociones` (`id`, `nombre`, `tipo_promocion`, `valor_descuento`, `fecha_inicio`, `fecha_fin`, `activo`) VALUES
(1, 'Mes del Navideño', 'PORCENTAJE', 10.00, '2026-12-07 00:00:00', '2026-12-31 23:59:59', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `promociones_regalias`
--

CREATE TABLE `promociones_regalias` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `tipo_condicion` enum('PRODUCTOS','CANTIDAD','MONTO') NOT NULL DEFAULT 'PRODUCTOS',
  `modo_productos` enum('TODOS','CUALQUIERA') NOT NULL DEFAULT 'TODOS' COMMENT 'TODOS = debe llevar todos los elegidos; CUALQUIERA = basta llevar uno',
  `cantidad_minima` int(11) NOT NULL DEFAULT 1,
  `monto_minimo` decimal(12,2) NOT NULL DEFAULT 0.00,
  `filtro_genero` varchar(20) NOT NULL DEFAULT 'TODOS',
  `regalo_producto_id` int(11) NOT NULL,
  `regalo_variante_id` int(11) DEFAULT NULL,
  `regalo_cantidad` int(11) NOT NULL DEFAULT 1,
  `imagen_url` varchar(500) DEFAULT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `promociones_regalias`
--

INSERT INTO `promociones_regalias` (`id`, `nombre`, `tipo_condicion`, `modo_productos`, `cantidad_minima`, `monto_minimo`, `filtro_genero`, `regalo_producto_id`, `regalo_variante_id`, `regalo_cantidad`, `imagen_url`, `fecha_inicio`, `fecha_fin`, `activo`, `creado_en`) VALUES
(2, 'Promoción Navideña', 'PRODUCTOS', 'TODOS', 2, 0.00, 'TODOS', 11, NULL, 1, 'uploads/promociones_regalias/promo_regalia_1796674042_6b1711fa4f571.webp', '2026-12-07', '2026-12-31', 1, '2026-12-07 19:22:36'),
(4, 'prueba de regalía 2', 'PRODUCTOS', 'TODOS', 2, 0.00, 'TODOS', 3, 1, 1, NULL, '2026-12-07', '2026-12-31', 1, '2026-12-07 22:01:18'),
(7, 'Prueba 3', 'CANTIDAD', 'TODOS', 3, 0.00, 'TODOS', 15, NULL, 1, NULL, '2026-12-07', '2026-12-31', 1, '2026-12-07 22:34:47'),
(8, 'prueba 4', 'MONTO', 'TODOS', 3, 2000.00, 'Hombre', 12, NULL, 1, NULL, '2026-12-07', '2026-12-31', 1, '2026-12-07 22:36:03');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `promocion_regalia_productos`
--

CREATE TABLE `promocion_regalia_productos` (
  `id` int(11) NOT NULL,
  `promocion_regalia_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `variante_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `promocion_regalia_productos`
--

INSERT INTO `promocion_regalia_productos` (`id`, `promocion_regalia_id`, `producto_id`, `variante_id`) VALUES
(4, 2, 4, NULL),
(5, 2, 2, NULL),
(6, 4, 12, NULL),
(7, 4, 15, NULL),
(9, 7, 11, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proveedores`
--

CREATE TABLE `proveedores` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `contacto_nombre` varchar(100) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `imagen_url` varchar(500) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `proveedores`
--

INSERT INTO `proveedores` (`id`, `nombre`, `contacto_nombre`, `telefono`, `email`, `direccion`, `notas`, `imagen_url`, `activo`) VALUES
(1, 'Perfumería Garagón (Surtido Interno)', 'Administración Garagón', '8888-8888', 'contacto@garagon.com', 'Managua, Nicaragua', 'Proveedor predeterminado para productos de stock propio y surtido directo de la tienda.', NULL, 1),
(2, 'prueba', 'prueba', '123123123123', 'aadadad@ghaas.com', 'adadadasd', 'asdadasdadasda', NULL, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `regalias`
--

CREATE TABLE `regalias` (
  `id` int(11) NOT NULL,
  `origen` enum('PROMOCION','CORTESIA_VENTA','SIN_VENTA') NOT NULL DEFAULT 'SIN_VENTA',
  `venta_id` int(11) DEFAULT NULL,
  `promocion_regalia_id` int(11) DEFAULT NULL,
  `producto_id` int(11) NOT NULL,
  `variante_id` int(11) DEFAULT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `costo_unitario` decimal(12,2) NOT NULL DEFAULT 0.00,
  `costo_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cliente_id` int(11) DEFAULT NULL,
  `destinatario` varchar(150) DEFAULT NULL,
  `motivo` varchar(100) NOT NULL DEFAULT 'Cortes├¡a',
  `notas` text DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `status` enum('ACTIVO','ANULADO') NOT NULL DEFAULT 'ACTIVO',
  `costo_repuesto` tinyint(1) NOT NULL DEFAULT 0,
  `deudor_usuario_id` int(11) DEFAULT NULL,
  `fecha_reposicion` datetime DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `regalias`
--

INSERT INTO `regalias` (`id`, `origen`, `venta_id`, `promocion_regalia_id`, `producto_id`, `variante_id`, `cantidad`, `costo_unitario`, `costo_total`, `cliente_id`, `destinatario`, `motivo`, `notas`, `usuario_id`, `status`, `costo_repuesto`, `deudor_usuario_id`, `fecha_reposicion`, `fecha`) VALUES
(2, 'SIN_VENTA', NULL, NULL, 17, NULL, 1, 100.00, 100.00, 2, 'Amigo', 'Regalo del dueño', 'Ragalo', 1, 'ACTIVO', 0, NULL, NULL, '2026-12-07 22:57:39'),
(3, 'CORTESIA_VENTA', 7, NULL, 17, NULL, 1, 100.00, 100.00, 1, 'Cliente General', 'Regalo para el cliente', 'Incluida en factura FAC-VEN-2026-0004', 1, 'ACTIVO', 0, NULL, NULL, '2026-12-07 22:58:41'),
(6, 'SIN_VENTA', NULL, NULL, 4, NULL, 1, 0.00, 0.00, NULL, 'Juan Perez', 'Otro', 'Regalo de Admin', 1, 'ACTIVO', 0, NULL, NULL, '2026-12-10 00:13:11'),
(7, 'SIN_VENTA', NULL, NULL, 12, NULL, 1, 500.00, 500.00, NULL, 'Maria', 'Cortesía a cliente', 'General lo Pagara despues', 1, 'ACTIVO', 0, 1, NULL, '2026-12-10 00:14:01'),
(8, 'PROMOCION', 14, 8, 12, NULL, 1, 500.00, 500.00, 1, 'Cliente General', 'Promoción: prueba 4', 'Incluida en factura FAC-VEN-2026-0007', 1, 'ANULADO', 0, NULL, NULL, '2026-12-10 00:31:49'),
(9, 'PROMOCION', 15, 8, 12, NULL, 1, 500.00, 500.00, 5, 'Maria Lopez', 'Promoción: prueba 4', 'Incluida en factura FAC-VEN-2026-0008', 1, 'ACTIVO', 0, NULL, NULL, '2026-12-10 00:33:15');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id`, `nombre`) VALUES
(1, 'admin'),
(2, 'vendedor');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol_id` int(11) DEFAULT NULL,
  `foto_url` varchar(500) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password_hash`, `rol_id`, `foto_url`, `activo`) VALUES
(1, 'General', 'General1234@gmail.com', '$2y$10$nuddSYu9xdYVtNEQO6ZTWuhJIGGzJ1RcY65H/u8EfJxCRtbU4mjPS', 1, NULL, 1),
(19, 'Vendedor 1', 'Vendedorl1234@gmail.com', '$2y$10$X3A1KsJppePAYd99c6TxkOxUA24Ackb6.r/RhpgJPBpOl8ieBSsfO', 2, NULL, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `variantes_producto`
--

CREATE TABLE `variantes_producto` (
  `id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `nombre_variante` varchar(100) NOT NULL COMMENT 'Ej: 50 ml, 100 ml, Talla M, Talla 40, Tono Claro',
  `color` varchar(50) DEFAULT NULL,
  `medida` varchar(50) DEFAULT NULL COMMENT 'Sirve para ml de perfumes, tallas de camisas, pantalones o zapatos',
  `sku_variante` varchar(50) DEFAULT NULL COMMENT 'CÃ³digo Ãºnico para esta presentaciÃ³n o medida',
  `precio_venta` decimal(12,2) NOT NULL DEFAULT 0.00,
  `precio_mayorista` decimal(12,2) DEFAULT NULL,
  `precio_compra` decimal(12,2) DEFAULT NULL,
  `stock_actual` int(11) NOT NULL DEFAULT 0,
  `stock_minimo` int(11) DEFAULT 0,
  `stock_maximo` int(11) DEFAULT 0,
  `imagen_url` varchar(500) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `variantes_producto`
--

INSERT INTO `variantes_producto` (`id`, `producto_id`, `nombre_variante`, `color`, `medida`, `sku_variante`, `precio_venta`, `precio_mayorista`, `precio_compra`, `stock_actual`, `stock_minimo`, `stock_maximo`, `imagen_url`, `activo`) VALUES
(1, 3, 'Yum Yum', 'Dorado', 'Tamaño Estándar', 'Bharara-yum-01', 1200.00, 1050.00, 500.00, 10, 5, 10, 'uploads/productos/variante_1795551737_6b05f1f9b3ddb.jpg', 1),
(2, 4, 'Badee al Oud Noble Blush', 'Rosado', 'Tamaño Estándar', 'Lattafa-bad-02', 960.00, 890.00, NULL, 0, 5, 10, 'uploads/productos/variante_1795551762_6b05f212ead0b.jpg', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas`
--

CREATE TABLE `ventas` (
  `id` int(11) NOT NULL,
  `numero_factura` varchar(50) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `caja_id` int(11) DEFAULT NULL,
  `cliente_id` int(11) DEFAULT 1,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  `cliente_nombre` varchar(150) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'COMPLETADO',
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `metodo_pago` enum('EFECTIVO','TRANSFERENCIA','TARJETA','MIXTO','CREDITO') NOT NULL DEFAULT 'EFECTIVO',
  `tipo_venta` enum('CONTADO','CREDITO') NOT NULL DEFAULT 'CONTADO',
  `estado_pago` enum('PAGADO','PARCIAL','PENDIENTE') NOT NULL DEFAULT 'PAGADO',
  `monto_pagado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `saldo_pendiente` decimal(12,2) NOT NULL DEFAULT 0.00,
  `fecha_proximo_pago` date DEFAULT NULL,
  `es_mayorista` tinyint(1) NOT NULL DEFAULT 0,
  `monto_recibido` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cambio_devuelto` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notas` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `ventas`
--

INSERT INTO `ventas` (`id`, `numero_factura`, `usuario_id`, `caja_id`, `cliente_id`, `fecha`, `cliente_nombre`, `status`, `subtotal`, `descuento`, `total`, `metodo_pago`, `tipo_venta`, `estado_pago`, `monto_pagado`, `saldo_pendiente`, `fecha_proximo_pago`, `es_mayorista`, `monto_recibido`, `cambio_devuelto`, `notas`) VALUES
(4, 'FAC-VEN-2026-0001', 1, 1, 1, '2026-11-24 22:44:06', NULL, 'COMPLETADO', 1170.00, 0.00, 1170.00, 'EFECTIVO', 'CONTADO', 'PAGADO', 1170.00, 0.00, NULL, 0, 1200.00, 30.00, NULL),
(5, 'FAC-VEN-2026-0002', 1, 1, 1, '2026-11-24 22:44:59', NULL, 'COMPLETADO', 4200.00, 0.00, 4200.00, 'EFECTIVO', 'CONTADO', 'PAGADO', 4200.00, 0.00, NULL, 1, 4398.00, 198.00, NULL),
(6, 'FAC-VEN-2026-0003', 1, 2, 2, '2026-12-07 17:27:42', 'Enmanuel Josue Serrano Ramos', 'COMPLETADO', 1170.00, 0.00, 1170.00, 'CREDITO', 'CREDITO', 'PARCIAL', 800.00, 370.00, '2026-12-31', 0, 0.00, 0.00, 'El pago todo los 31 de cada mes'),
(7, 'FAC-VEN-2026-0004', 1, NULL, 1, '2026-12-07 22:58:40', 'Cliente General', 'COMPLETADO', 1750.00, 0.00, 1750.00, 'EFECTIVO', 'CONTADO', 'PAGADO', 1750.00, 0.00, NULL, 0, 1800.00, 50.00, ''),
(12, 'FAC-VEN-2026-0005', 1, NULL, 1, '2026-12-10 00:29:16', 'Cliente General', 'ANULADO', 4500.00, 0.00, 4500.00, 'EFECTIVO', 'CONTADO', 'PAGADO', 4500.00, 0.00, NULL, 1, 5000.00, 500.00, ''),
(13, 'FAC-VEN-2026-0006', 1, NULL, 2, '2026-12-10 00:30:05', 'Enmanuel Josue Serrano Ramos', 'ANULADO', 4500.00, 0.00, 4500.00, 'EFECTIVO', 'CONTADO', 'PAGADO', 4500.00, 0.00, NULL, 1, 5000.00, 500.00, ''),
(14, 'FAC-VEN-2026-0007', 1, NULL, 1, '2026-12-10 00:31:49', 'Cliente General', 'ANULADO', 4500.00, 0.00, 4500.00, 'EFECTIVO', 'CONTADO', 'PAGADO', 4500.00, 0.00, NULL, 1, 5000.00, 500.00, ''),
(15, 'FAC-VEN-2026-0008', 1, NULL, 5, '2026-12-10 00:33:14', 'Maria Lopez', 'COMPLETADO', 4500.00, 0.00, 4500.00, 'EFECTIVO', 'CONTADO', 'PAGADO', 4500.00, 0.00, NULL, 1, 5000.00, 500.00, '');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `abonos_credito`
--
ALTER TABLE `abonos_credito`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_abonos_venta` (`venta_id`),
  ADD KEY `fk_abonos_cliente` (`cliente_id`),
  ADD KEY `fk_abonos_caja` (`caja_id`),
  ADD KEY `fk_abonos_usuario` (`usuario_id`);

--
-- Indices de la tabla `auditoria_cambios`
--
ALTER TABLE `auditoria_cambios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `cajas`
--
ALTER TABLE `cajas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_cajas_usuario` (`usuario_id`);

--
-- Indices de la tabla `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `compras`
--
ALTER TABLE `compras`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_orden` (`numero_orden`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `fk_compras_proveedor` (`proveedor_id`);

--
-- Indices de la tabla `configuracion_web`
--
ALTER TABLE `configuracion_web`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `detalle_compras`
--
ALTER TABLE `detalle_compras`
  ADD PRIMARY KEY (`id`),
  ADD KEY `compra_id` (`compra_id`),
  ADD KEY `producto_id` (`producto_id`),
  ADD KEY `fk_detalle_compra_variante` (`variante_id`);

--
-- Indices de la tabla `detalle_ventas`
--
ALTER TABLE `detalle_ventas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `venta_id` (`venta_id`),
  ADD KEY `producto_id` (`producto_id`),
  ADD KEY `fk_detalle_venta_variante` (`variante_id`);

--
-- Indices de la tabla `lotes`
--
ALTER TABLE `lotes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `producto_id` (`producto_id`),
  ADD KEY `fk_lotes_usuario` (`usuario_id`);

--
-- Indices de la tabla `marcas`
--
ALTER TABLE `marcas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `movimientos_caja`
--
ALTER TABLE `movimientos_caja`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `movimientos_productos`
--
ALTER TABLE `movimientos_productos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `producto_id` (`producto_id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `fk_producto_categoria` (`categoria_id`),
  ADD KEY `fk_productos_proveedor` (`proveedor_id`),
  ADD KEY `fk_productos_marcas` (`marca_id`);

--
-- Indices de la tabla `producto_promocion`
--
ALTER TABLE `producto_promocion`
  ADD PRIMARY KEY (`id`),
  ADD KEY `producto_id` (`producto_id`),
  ADD KEY `promocion_id` (`promocion_id`);

--
-- Indices de la tabla `promociones`
--
ALTER TABLE `promociones`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `promociones_regalias`
--
ALTER TABLE `promociones_regalias`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_pr_reg_prod` (`regalo_producto_id`),
  ADD KEY `fk_pr_reg_var` (`regalo_variante_id`);

--
-- Indices de la tabla `promocion_regalia_productos`
--
ALTER TABLE `promocion_regalia_productos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_prp_promo` (`promocion_regalia_id`),
  ADD KEY `fk_prp_prod` (`producto_id`);

--
-- Indices de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `regalias`
--
ALTER TABLE `regalias`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_reg_venta` (`venta_id`),
  ADD KEY `fk_reg_promo` (`promocion_regalia_id`),
  ADD KEY `fk_reg_prod` (`producto_id`),
  ADD KEY `fk_reg_var` (`variante_id`),
  ADD KEY `fk_reg_cli` (`cliente_id`),
  ADD KEY `fk_reg_usr` (`usuario_id`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `rol_id` (`rol_id`);

--
-- Indices de la tabla `variantes_producto`
--
ALTER TABLE `variantes_producto`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku_variante` (`sku_variante`),
  ADD KEY `fk_variante_producto` (`producto_id`);

--
-- Indices de la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `fk_ventas_cliente` (`cliente_id`),
  ADD KEY `fk_ventas_caja` (`caja_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `abonos_credito`
--
ALTER TABLE `abonos_credito`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `auditoria_cambios`
--
ALTER TABLE `auditoria_cambios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=104;

--
-- AUTO_INCREMENT de la tabla `cajas`
--
ALTER TABLE `cajas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `compras`
--
ALTER TABLE `compras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `detalle_compras`
--
ALTER TABLE `detalle_compras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `detalle_ventas`
--
ALTER TABLE `detalle_ventas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT de la tabla `lotes`
--
ALTER TABLE `lotes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `marcas`
--
ALTER TABLE `marcas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `movimientos_caja`
--
ALTER TABLE `movimientos_caja`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `movimientos_productos`
--
ALTER TABLE `movimientos_productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT de la tabla `producto_promocion`
--
ALTER TABLE `producto_promocion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `promociones`
--
ALTER TABLE `promociones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `promociones_regalias`
--
ALTER TABLE `promociones_regalias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `promocion_regalia_productos`
--
ALTER TABLE `promocion_regalia_productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `regalias`
--
ALTER TABLE `regalias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT de la tabla `variantes_producto`
--
ALTER TABLE `variantes_producto`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `abonos_credito`
--
ALTER TABLE `abonos_credito`
  ADD CONSTRAINT `fk_abonos_caja` FOREIGN KEY (`caja_id`) REFERENCES `cajas` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_abonos_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_abonos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_abonos_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `auditoria_cambios`
--
ALTER TABLE `auditoria_cambios`
  ADD CONSTRAINT `auditoria_cambios_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `cajas`
--
ALTER TABLE `cajas`
  ADD CONSTRAINT `fk_cajas_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `compras`
--
ALTER TABLE `compras`
  ADD CONSTRAINT `compras_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_compras_proveedor` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `detalle_compras`
--
ALTER TABLE `detalle_compras`
  ADD CONSTRAINT `detalle_compras_ibfk_1` FOREIGN KEY (`compra_id`) REFERENCES `compras` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `detalle_compras_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  ADD CONSTRAINT `fk_detalle_compra_variante` FOREIGN KEY (`variante_id`) REFERENCES `variantes_producto` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `detalle_ventas`
--
ALTER TABLE `detalle_ventas`
  ADD CONSTRAINT `detalle_ventas_ibfk_1` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `detalle_ventas_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  ADD CONSTRAINT `fk_detalle_venta_variante` FOREIGN KEY (`variante_id`) REFERENCES `variantes_producto` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `lotes`
--
ALTER TABLE `lotes`
  ADD CONSTRAINT `fk_lotes_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `lotes_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `movimientos_productos`
--
ALTER TABLE `movimientos_productos`
  ADD CONSTRAINT `movimientos_productos_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `movimientos_productos_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `productos`
--
ALTER TABLE `productos`
  ADD CONSTRAINT `fk_producto_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_productos_marcas` FOREIGN KEY (`marca_id`) REFERENCES `marcas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_productos_proveedor` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `producto_promocion`
--
ALTER TABLE `producto_promocion`
  ADD CONSTRAINT `producto_promocion_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `producto_promocion_ibfk_2` FOREIGN KEY (`promocion_id`) REFERENCES `promociones` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `promociones_regalias`
--
ALTER TABLE `promociones_regalias`
  ADD CONSTRAINT `fk_pr_reg_prod` FOREIGN KEY (`regalo_producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pr_reg_var` FOREIGN KEY (`regalo_variante_id`) REFERENCES `variantes_producto` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `promocion_regalia_productos`
--
ALTER TABLE `promocion_regalia_productos`
  ADD CONSTRAINT `fk_prp_prod` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_prp_promo` FOREIGN KEY (`promocion_regalia_id`) REFERENCES `promociones_regalias` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `regalias`
--
ALTER TABLE `regalias`
  ADD CONSTRAINT `fk_reg_cli` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reg_prod` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  ADD CONSTRAINT `fk_reg_promo` FOREIGN KEY (`promocion_regalia_id`) REFERENCES `promociones_regalias` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reg_usr` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reg_var` FOREIGN KEY (`variante_id`) REFERENCES `variantes_producto` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reg_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `variantes_producto`
--
ALTER TABLE `variantes_producto`
  ADD CONSTRAINT `fk_variante_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD CONSTRAINT `fk_ventas_caja` FOREIGN KEY (`caja_id`) REFERENCES `cajas` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_ventas_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ventas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
