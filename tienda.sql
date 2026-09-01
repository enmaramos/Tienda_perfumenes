-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
<<<<<<< HEAD
-- Tiempo de generación: 25-08-2026 a las 00:52:45
=======
-- Tiempo de generación: 24-08-2026 a las 22:53:25
>>>>>>> origin/main
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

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
(1, 'productos', 1, 'precio_venta', '150.00', '145.00', 1, '2026-05-14 16:29:50'),
(2, 'categorias', 2, 'nombre', 'Arabes', 'Perfumes Árabes', 1, '2026-05-14 16:29:50'),
(3, 'productos', 6, 'stock_actual', '20', '18', 1, '2026-05-14 16:29:50'),
(4, 'productos', 10, 'sku', 'CH-GIRL-10', 'CH-GGI-10', 1, '2026-05-14 16:29:50'),
(5, 'productos', 1, 'activo', 'Activo', 'Inactivo', 1, '2026-05-18 20:40:58'),
(6, 'productos', 1, 'activo', 'Inactivo', 'Activo', 1, '2026-05-18 20:45:56'),
(7, 'productos', 1, 'estado', 'Activo', 'Inactivo', 1, '2026-05-18 20:50:56'),
(8, 'productos', 1, 'precio_venta', '145.00', NULL, 1, '2026-05-19 19:26:57'),
(9, 'productos', 1, 'stock_minimo', '5', '10', 1, '2026-05-19 19:26:57'),
(10, 'productos', 1, 'imagen_url', 'uploads/productos/Dior - Sauvage (Eau de Parfum).png', NULL, 1, '2026-05-19 19:26:58'),
(11, 'productos', 1, 'precio_venta, stock_minimo', '145.00 | 10', '145 | 5', 1, '2026-05-19 19:37:03'),
(12, 'productos', 1, 'stock_minimo', '5', '10', 1, '2026-05-19 19:43:12'),
(13, 'productos', 1, 'precio_venta, stock_maximo', '145.00 | 50', '150.00 | 40', 1, '2026-05-19 19:44:12'),
(14, 'productos', 1, 'precio_venta, stock_minimo, stock_maximo', '150.00 | 10 | 40', '145.00 | 5 | 60', 1, '2026-05-19 19:45:12'),
(15, 'productos', 1, 'imagen_url', 'uploads/productos/Dior - Sauvage (Eau de Parfum).png', 'uploads/productos/producto_1779220115_6a0cbe9356879.jpg', 1, '2026-05-19 19:48:35'),
(16, 'productos', 1, 'imagen_url', 'uploads/productos/producto_1779220115_6a0cbe9356879.jpg', 'uploads/productos/producto_1779220482_6a0cc0029e104.png', 1, '2026-05-19 19:54:42'),
(17, 'productos', 1, 'imagen_url', 'uploads/productos/producto_1779220482_6a0cc0029e104.png', 'uploads/productos/producto_1779220616_6a0cc088a2976.png', 1, '2026-05-19 19:56:56'),
(18, 'productos', 2, 'imagen_url', 'uploads/productos/Dior - Miss Dior (Eau de Parfum).png', 'uploads/productos/producto_1779220659_6a0cc0b3619e7.jpg', 1, '2026-05-19 19:57:39'),
(19, 'productos', 1, 'imagen_url', 'uploads/productos/producto_1779220616_6a0cc088a2976.png', 'uploads/productos/producto_1779220845_6a0cc16db9975.png', 1, '2026-05-19 20:00:45'),
(20, 'productos', 2, 'imagen_url', 'uploads/productos/producto_1779220659_6a0cc0b3619e7.jpg', 'uploads/productos/producto_1779220857_6a0cc179962a0.png', 1, '2026-05-19 20:00:57'),
(21, 'productos', 3, 'imagen_url', 'uploads/productos/Dior - Fahrenheit (Eau de Toilette).png', 'uploads/productos/producto_1779220991_6a0cc1ffb4631.jpg', 1, '2026-05-19 20:03:11'),
(22, 'productos', 1, 'imagen_url', 'uploads/productos/producto_1779220845_6a0cc16db9975.png', 'uploads/productos/producto_1779221048_6a0cc238d6df7.jpg', 1, '2026-05-19 20:04:08'),
(23, 'productos', 3, 'imagen_url', 'uploads/productos/producto_1779220991_6a0cc1ffb4631.jpg', 'uploads/productos/producto_1779221420_6a0cc3ac6af78.jpeg', 1, '2026-05-19 20:10:20'),
(24, 'productos', 1, 'imagen_url', 'uploads/productos/producto_1779221048_6a0cc238d6df7.jpg', 'uploads/productos/producto_1779221433_6a0cc3b98a40b.png', 1, '2026-05-19 20:10:33'),
(25, 'productos', 3, 'imagen_url', 'uploads/productos/producto_1779221420_6a0cc3ac6af78.jpeg', 'uploads/productos/producto_1779221594_6a0cc45a86213.png', 1, '2026-05-19 20:13:14'),
(26, 'productos', 2, 'imagen_url', 'uploads/productos/producto_1779220857_6a0cc179962a0.png', 'uploads/productos/producto_1779221628_6a0cc47ceaa02.jpeg', 1, '2026-05-19 20:13:49'),
(27, 'productos', 11, 'ingreso de nuevo producto', NULL, 'Nombre: Nasomatto Black Afgano | SKU: PERF-NA-007 | Precio: 235', 1, '2026-05-20 19:30:17'),
(28, 'productos', 12, 'ingreso de nuevo producto', NULL, 'Nombre: Dior Ambre Nuit | SKU: DIO-AN-125-EDP | Precio: 395', 1, '2026-05-20 20:47:34'),
(29, 'productos', 1, 'stock_maximo', '60', '40', 1, '2026-05-20 20:48:05'),
(30, 'productos', 2, 'estado', 'Activo', 'Inactivo', 1, '2026-05-20 20:48:14'),
(31, 'productos', 13, 'ingreso de nuevo producto', NULL, 'Nombre: Mandarin SKY | SKU: ARM-OMS-100ML | Precio: 35', 1, '2026-05-21 23:53:35'),
(32, 'productos', 1, 'stock_minimo', '5', '10', 1, '2026-06-04 19:54:56'),
(33, 'productos', 14, 'ingreso de nuevo producto', NULL, 'Nombre: Prueba | SKU: Prueba | Precio: 30', 1, '2026-06-04 20:12:52'),
(34, 'productos', 14, 'imagen_url', 'uploads/productos/producto_1780603972_6a21dc442464a.webp', 'uploads/productos/producto_1780605165_6a21e0ed2288b.avif', 1, '2026-06-04 20:32:45'),
(35, 'proveedores', 10, 'ingreso de nuevo proveedor', NULL, 'Nombre: prueba 2 | Contacto: Prueba2 | Teléfono: 9874568561 | Email: prueba_2@gmail.com', 1, '2026-06-05 22:05:06'),
(36, 'proveedores', 11, 'ingreso de nuevo proveedor', NULL, 'Nombre: prueba 3 | Contacto: Prueba3 | Teléfono: 9874568561 | Email: prueba_2@gmail.com', 1, '2026-06-05 22:24:53'),
(37, 'proveedores', 12, 'ingreso de nuevo proveedor', NULL, 'Nombre: prueba 4 | Contacto: Prueba4 | Teléfono: 9874568561 | Email: prueba_4@gmail.com', 1, '2026-06-05 22:54:54'),
(38, 'proveedores', 13, 'ingreso de nuevo proveedor', NULL, 'Nombre: prueba 5 | Contacto: Prueba5', 1, '2026-06-05 23:08:06'),
(39, 'proveedores', 13, 'nombre', 'prueba 5', 'prueba_5', 1, '2026-06-05 23:15:20'),
(40, 'proveedores', 13, 'imagen_url', 'uploads/proveedores/prov_6a2356d6bbcd7.jpg', 'uploads/proveedores/prov_6a272e157c498.webp', 1, '2026-06-08 21:03:17'),
(41, 'proveedores', 13, 'nombre', 'prueba_5', 'prueba_10', 1, '2026-06-08 21:04:13'),
(42, 'proveedores', 13, 'telefono', '9874568561', '987456856153165465', 1, '2026-06-08 21:04:13'),
(43, 'proveedores', 13, 'email', 'prueba_4@gmail.com', 'prueba_10@gmail.com', 1, '2026-06-08 21:04:13'),
(44, 'proveedores', 13, 'imagen_url', 'uploads/proveedores/prov_6a272e157c498.webp', 'uploads/proveedores/prov_6a272e4da728f.avif', 1, '2026-06-08 21:04:13'),
(45, 'proveedores', 13, 'nombre, telefono, email, imagen_url', 'prueba_10 | 987456856153165465 | prueba_10@gmail.com | uploads/proveedores/prov_6a272e4da728f.avif', 'prueba_5 | 98745645 | prueba_5@gmail.com | uploads/proveedores/prov_6a27317697b77.webp', 1, '2026-06-08 21:17:42'),
(46, 'proveedores', 13, 'imagen_url', 'uploads/proveedores/prov_6a27317697b77.webp', 'uploads/proveedores/prov_6a2731d0c2fec.avif', 1, '2026-06-08 21:19:12'),
(47, 'proveedores', 13, 'activo', '1', '0', 1, '2026-06-08 22:01:05'),
(48, 'proveedores', 12, 'activo', '1', '0', 1, '2026-06-08 22:06:38'),
(49, 'proveedores', 13, 'activo', '0', '1', 1, '2026-06-08 22:06:47'),
(50, 'proveedores', 6, 'activo', '1', '0', 1, '2026-06-09 21:44:32'),
(51, 'proveedores', 1, 'activo', '1', '0', 1, '2026-06-09 21:44:37'),
(52, 'categorias', 10, 'ingreso de nueva categoria', '', 'Nombre: Maderados | Descripción: Madera', 1, '2026-06-10 22:35:38'),
(53, 'categorias', 11, 'ingreso de nueva categoria', '', 'Nombre: prueba 500 | Descripción: kasdhasdhhdkajhdkasjd', 1, '2026-06-10 22:38:47'),
(54, 'categorias', 11, 'descripcion', 'kasdhasdhhdkajhdkasjd', '500', 1, '2026-06-10 22:50:58'),
(55, 'categorias', 11, 'activo', '1', '0', 1, '2026-06-10 22:57:35'),
(56, 'categorias', 10, 'activo', '1', '0', 1, '2026-06-10 22:58:26'),
(57, 'categorias', 9, 'Estado', '1', '0', 1, '2026-06-10 22:59:31'),
(58, 'categorias', 11, 'Estado', '0', '1', 1, '2026-06-10 23:00:05'),
(59, 'productos', 1, 'imagen_url', 'uploads/productos/producto_1779221433_6a0cc3b98a40b.png', 'uploads/productos/producto_1781299561_6a2c796972a9f.webp', 1, '2026-06-12 21:26:01'),
(60, 'productos', 1, 'imagen_url', 'uploads/productos/producto_1781299561_6a2c796972a9f.webp', 'uploads/productos/producto_1781299603_6a2c7993ac730.png', 1, '2026-06-12 21:26:43'),
(61, 'usuarios', 2, 'CREACIÓN', NULL, 'Usuario: Derek Jamenson Somoza Chavarria (DerekSomoza@hotmil.com)', NULL, '2026-06-12 21:48:16'),
(62, 'usuarios', 3, 'CREACIÓN', NULL, 'Usuario: pruebausuario (pruebausuario@gmail.com) | Rol ID: 2 | Foto: usuario_6a2c8324c23e0.jfif', NULL, '2026-06-12 22:07:32'),
(63, 'usuarios', 3, 'EDICIÓN', 'Usuario ID: 3', 'Email: pruebausuario@gmail.com → pruebausuario5@gmail.com', NULL, '2026-06-12 22:48:50'),
(64, 'usuarios', 3, 'EDICIÓN', 'Usuario ID: 3', 'Email: pruebausuario5@gmail.com → pruebausuario@gmail.com', NULL, '2026-06-12 22:59:02'),
(65, 'usuarios', 3, 'EDICIÓN', 'Usuario ID: 3', 'Email: pruebausuario@gmail.com → pruebausuario5@gmail.com', NULL, '2026-06-12 23:05:43'),
(66, 'usuarios', 3, 'EDICIÓN', 'Usuario ID: 3', 'Email: pruebausuario5@gmail.com → pruebausuario@gmail.com', NULL, '2026-06-12 23:09:47'),
(67, 'usuarios', 3, 'EDICIÓN', 'Usuario ID: 3', 'Contraseña actualizada | Foto actualizada', NULL, '2026-06-12 23:11:35'),
(68, 'usuarios', 1, 'EDICIÓN', 'Contraseña: Anterior', 'Contraseña: Actualizada', NULL, '2026-06-12 23:26:56'),
(69, 'usuarios', 1, 'EDICIÓN', 'Contraseña: Anterior', 'Contraseña: Actualizada', NULL, '2026-06-12 23:26:56'),
(70, 'usuarios', 3, 'EDICIÓN', 'Nombre: pruebausuario | Email: pruebausuario@gmail.com | Contraseña: Anterior | Foto: usuario_6a2c9227a8f2e.jfif', 'Nombre: Prueba Usuario | Email: pruebausuario5@gmail.com | Contraseña: Actualizada | Foto: usuario_6a2c9611ca55f.jfif', NULL, '2026-06-12 23:28:17'),
(71, 'usuarios', 3, 'EDICIÓN', 'Nombre: pruebausuario | Email: pruebausuario@gmail.com | Contraseña: Anterior | Foto: usuario_6a2c9227a8f2e.jfif', 'Nombre: Prueba Usuario | Email: pruebausuario5@gmail.com | Contraseña: Actualizada | Foto: usuario_6a2c9611ca55f.jfif', NULL, '2026-06-12 23:28:17'),
(72, 'usuarios', 3, 'EDICIÓN', 'Email: pruebausuario5@gmail.com | Foto: usuario_6a2c9611ca55f.jfif', 'Email: pruebausuario@gmail.com | Foto: usuario_6a2c96dc6ccfe.jfif', NULL, '2026-06-12 23:31:40'),
(73, 'usuarios', 3, 'ESTADO', 'Activo', 'Inactivo', NULL, '2026-06-12 23:50:18'),
(74, 'usuarios', 3, 'ESTADO', 'Inactivo', 'Activo', NULL, '2026-06-12 23:50:24'),
(75, 'usuarios', 3, 'ESTADO', 'Activo', 'Inactivo', NULL, '2026-06-12 23:50:53'),
(76, 'usuarios', 3, 'ESTADO', 'Inactivo', 'Activo', NULL, '2026-06-12 23:51:02'),
(77, 'usuarios', 15, 'ESTADO', 'Activo', 'Inactivo', NULL, '2026-06-13 00:09:44'),
(78, 'usuarios', 14, 'ESTADO', 'Activo', 'Inactivo', NULL, '2026-06-13 00:09:46'),
(79, 'usuarios', 2, 'EDICIÓN', 'Email: DerekSomoza@hotmil.com', 'Email: DerekSomoza9@hotmil.com', NULL, '2026-06-13 21:18:43'),
(80, 'usuarios', 2, 'ESTADO', 'Activo', 'Inactivo', NULL, '2026-06-13 21:20:49'),
(81, 'usuarios', 2, 'ESTADO', 'Inactivo', 'Activo', NULL, '2026-06-13 21:21:12'),
(82, 'proveedores', 5, 'activo', '1', '0', 1, '2026-06-13 21:30:23'),
(83, 'proveedores', 7, 'telefono', 'N/A', '5454546554112', 1, '2026-06-13 21:34:16'),
(84, 'proveedores', 7, 'telefono', '5454546554112', '88688476', 1, '2026-06-13 21:38:58'),
(85, 'proveedores', 7, 'telefono', '88688476', '+505 8868-8476', 1, '2026-06-13 21:39:59'),
(86, 'categorias', 10, 'Estado', '0', '1', 1, '2026-06-13 21:51:18'),
(87, 'categorias', 10, 'descripcion', 'Madera', 'Maderados', 1, '2026-06-13 21:53:20'),
(88, 'categorias', 11, 'Estado', 'Activo', 'Inactivo', 1, '2026-06-19 23:16:54'),
(89, 'categorias', 11, 'Nombre| Descripcion', 'prueba 500 | 500', 'prueba #500 | #500', 1, '2026-06-19 23:17:21'),
(90, 'categorias', 12, 'Ingreso de nueva categoria', '', 'Nombre: Rebicion #2 | Descripción: #2', 1, '2026-06-19 23:18:36'),
(91, 'productos', 15, 'Ingreso de nuevo producto', NULL, 'Nombre: Prueba final | SKU: PRUEBA FINAL | Descripción: Prueba final | Precio venta: C$ 51,651.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: prueba #500 | Imagen: uploads/productos/producto_1781989648_6a370110a3710.jpeg | Estado: Activo', 1, '2026-06-20 21:07:28'),
(92, 'productos', 16, 'Ingreso de nuevo producto', NULL, 'Nombre: Asddasdada | SKU: ASDASDASDADASD | Descripción: Asdadasdasdsa | Precio venta: C$ 1,111.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Rebicion #2 | Imagen: producto_1781990933_6a3706156767c.jpg | Estado: Activo', 1, '2026-06-20 21:28:53'),
(93, 'productos', 16, 'Nombre | Sku | Descripcion | Precio_Venta | Stock_', ' |  |  |  |  |  | ', 'asddasdada | asdasdasdadasd | asdadasdasdsa | 1111.00 | 5 | 10 | producto_1781990933_6a3706156767c.jpg', 1, '2026-06-20 21:56:41'),
(94, 'productos', 16, 'Nombre | Sku | Descripcion | Precio_Venta | Stock_', ' |  |  |  |  |  | ', 'asddasdada | asdasdasdadasd | asdadasdasdsa | 1111.00 | 5 | 10 | producto_1781992601_6a370c99aca58.jpg', 1, '2026-06-20 21:58:41'),
(95, 'productos', 16, 'imagen_url', 'uploads/productos/producto_1781992721_6a370d117a000.jpg', 'uploads/productos/producto_1781992805_6a370d655e7f6.png', 1, '2026-06-20 22:00:05'),
(96, 'productos', 16, 'imagen_url', 'uploads/productos/producto_1781992805_6a370d655e7f6.png', 'producto_1781993381_6a370fa5d79b0.png', 1, '2026-06-20 22:09:41'),
(97, 'productos', 16, 'imagen_url', 'uploads/productos/producto_1781993381_6a370fa5d79b0.png', 'producto_1781993415_6a370fc73782a.jpg', 1, '2026-06-20 22:10:15'),
(98, 'productos', 16, 'nombre, sku, descripcion, precio_venta, stock_mini', 'asddasdada | asdasdasdadasd | asdadasdasdsa | 1111.00 | 5 | 10 | uploads/productos/producto_1781993415_6a370fc73782a.jpg', 'fghfghgfgh | klklklkkl | vbnvbnbvnbvn | 110.00 | 10 | 30 | producto_1781993415_6a370fc73782a.jpg', 1, '2026-06-20 22:12:00'),
(99, 'productos', 16, 'Nombre | Sku | Descripcion | Precio_Venta | Stock_', ' |  |  |  |  |  | ', 'fghfghgfgh | klklklkkl | vbnvbnbvnbvn | 110.00 | 10 | 30 | producto_1781993775_6a37112fee1c4.png', 1, '2026-06-20 22:16:16'),
(100, 'productos', 16, 'imagen_url', 'producto_1781993775_6a37112fee1c4.png', 'producto_1781993998_6a37120e2402c.png', 1, '2026-06-20 22:19:58'),
(101, 'productos', 16, 'stock_minimo | stock_maximo | imagen_url', '10 | 30 | producto_1781993998_6a37120e2402c.png', '15 | 10 | producto_1781993998_6a37120e2402c.png', 1, '2026-06-20 22:20:42'),
(102, 'productos', 16, 'stock_minimo | stock_maximo | imagen_url', '15 | 10 | producto_1781993998_6a37120e2402c.png', '10 | 50 | producto_1781993998_6a37120e2402c.png', 1, '2026-06-20 22:21:15'),
(103, 'productos', 16, 'Imagen_Url', 'producto_1781993998_6a37120e2402c.png', 'producto_1781994326_6a371356590ab.png', 1, '2026-06-20 22:25:26'),
(104, 'productos', 16, 'Nombre | Sku | Descripcion | Stock_Minimo | Stock_', 'fghfghgfgh | klklklkkl | vbnvbnbvnbvn | 10 | 50 | producto_1781994326_6a371356590ab.png', 'ñpñpñp | sasasasas | gfgffgfgfg | 20 | 60 | producto_1781994326_6a371356590ab.png', 1, '2026-06-20 22:26:07'),
(105, 'productos', 16, 'Estado', 'Activo', 'Inactivo', 1, '2026-06-20 22:28:33'),
(106, 'productos', 17, 'Ingreso de nuevo producto', NULL, 'Nombre: Modal | SKU: MODAL | Descripción: Modal | Precio venta: C$ 2.00 | Stock actual: 0 | Stock mínimo: 2 | Stock máximo: 10 | Categoría: Rebicion #2 | Imagen: Sin imagen | Estado: Activo', 1, '2026-06-20 22:52:38'),
(107, 'productos', 17, 'Imagen_Url', '', 'producto_1781996089_6a371a3960a0a.jpg', 1, '2026-06-20 22:54:49'),
(108, 'proveedores', 14, 'Ingreso de nuevo proveedor', NULL, 'Empresa: Ultima rebicion | Contacto: Ultima rebicion | Teléfono: 889898955 | Email: ultima_rebicion@gmail.com | Dirección: Ultima rebicion | Notas: Ultima rebicion | Imagen: Sin imagen', 1, '2026-06-22 23:17:43'),
(109, 'proveedores', 15, 'Ingreso de nuevo proveedor', NULL, 'Empresa: Ultima rebicion2 | Contacto: Ultima rebicion2 | Teléfono: 63625154 | Email: ultima_rebicion2@gmail.com | Dirección: Ultima rebicion2 | Notas: Ultima rebicion2 | Imagen: prov_6a39c34d46f34.jpg', 1, '2026-06-22 23:20:45'),
(110, 'proveedores', 15, 'Nombre', 'Nombre: Ultima rebicion2', 'Nombre: Ultima rebicion#2', 1, '2026-06-22 23:28:31'),
(111, 'proveedores', 15, 'Contacto | Email | Dirección | Notas', 'Contacto: Ultima rebicion2 | Email: Ultima_rebicion2@gmail.com | Dirección: Ultima rebicion2 | Notas: Ultima rebicion2', 'Contacto: Ultima rebicion#2 | Email: Ultima_rebicion#2@gmail.com | Dirección: Ultima rebicion#2 | Notas: Ultima rebicion#2', 1, '2026-06-22 23:29:03'),
(112, 'proveedores', 14, 'Nombre | Contacto', 'Ultima rebicion | Ultima rebicion', 'Ultima rebicion#1 | Ultima rebicion#1', 1, '2026-06-22 23:35:28'),
(113, 'proveedores', 14, 'activo', '1', '0', 1, '2026-06-22 23:40:23'),
(114, 'proveedores', 14, 'activo', '0', '1', 1, '2026-06-22 23:42:58'),
(115, 'proveedores', 14, 'activo', '1', '0', 1, '2026-06-22 23:47:44'),
(116, 'proveedores', 15, 'activo', '1', '0', 1, '2026-06-22 23:48:28'),
(117, 'proveedores', 14, 'activo', '0', '1', 1, '2026-06-22 23:54:41'),
(118, 'proveedores', 15, 'activo', 'Inactivo', 'Activo', 1, '2026-06-23 00:00:45'),
(119, 'proveedores', 14, 'Estado', 'Activo', 'Inactivo', 1, '2026-06-23 00:01:29'),
(120, 'proveedores', 14, 'Estado', 'Inactivo', 'Activo', 1, '2026-06-23 00:01:40'),
(121, 'proveedores', 14, 'Estado', 'Activo', 'Inactivo', 1, '2026-06-24 20:41:00'),
(122, 'proveedores', 14, 'Estado', 'Inactivo', 'Activo', 1, '2026-06-24 20:41:13'),
(123, 'proveedores', 15, 'Teléfono', '63625154', '6362515469', 1, '2026-06-24 21:13:05'),
(124, 'proveedores', 16, 'Ingreso de nuevo proveedor', NULL, 'Empresa: Moto | Contacto: Moto | Teléfono: 262626262 | Email: moto@gmail.com | Dirección: Dasdasdasdasd | Notas: Asdasdasdasdasd | Imagen: prov_6a459ea0292cf.jpeg', 1, '2026-07-01 23:11:28'),
(125, 'proveedores', 16, 'Nombre', 'Moto', 'Moto_nestor', 1, '2026-07-01 23:22:44'),
(126, 'proveedores', 16, 'Estado', 'Activo', 'Inactivo', 1, '2026-07-01 23:46:17'),
(127, 'proveedores', 16, 'Estado', 'Inactivo', 'Activo', 1, '2026-07-01 23:46:23'),
(128, 'productos', 3, 'Estado', 'Activo', 'Inactivo', 1, '2026-07-29 00:18:55'),
(129, 'productos', 3, 'Estado', 'Inactivo', 'Activo', 1, '2026-07-29 00:19:24'),
<<<<<<< HEAD
(130, 'compras', 6, 'CREACIÓN', NULL, 'Orden: FAC-COM-2026-0004 | Total: C$ 70.00 | Proveedor ID: 3', 1, '2026-08-18 18:02:15'),
(131, 'productos', 13, 'stock_actual', '0', '2', 1, '2026-08-18 18:02:15'),
(132, 'productos', 13, 'Stock (Compra #FAC-COM-2026-0005)', '2', '4', 1, '2026-08-18 18:18:33'),
(133, 'productos', 14, 'Stock (Compra #FAC-COM-2026-0006)', '10', '11', 1, '2026-08-18 19:40:47'),
(134, 'productos', 10, 'Stock (Compra #FAC-COM-2026-0007)', '10', '15', 1, '2026-08-18 19:41:00'),
(135, 'productos', 12, 'Stock (Cancelación #FAC-COM-2026-0002)', '10', '0', 1, '2026-08-18 19:47:13'),
(136, 'compras', 4, 'status', 'PENDIENTE', 'CANCELADO (Orden #FAC-COM-2026-0002)', 1, '2026-08-18 19:47:13'),
(137, 'usuarios', 2, 'EDICIÓN', 'Email: DerekSomoza9@hotmil.com | Rol: 2 | Contraseña: Anterior', 'Email: jamesonsomoza@gmail.com | Rol: 1 | Contraseña: Actualizada', NULL, '2026-08-18 19:56:12'),
(138, 'usuarios', 2, 'ESTADO', 'Activo', 'Inactivo', NULL, '2026-08-18 20:00:29'),
(139, 'usuarios', 17, 'CREACIÓN', NULL, 'Usuario: Derek Jamenson Somoza Chavarria (jamesonsomoza@gmail.com) | Rol ID: 1 | Foto: Sin foto', NULL, '2026-08-18 20:03:18'),
(140, 'productos', 13, 'Stock (Compra #FAC-COM-2026-0008)', '4', '5', 1, '2026-08-18 22:40:09'),
(141, 'compras', 11, 'CREACIÓN', NULL, 'Orden creada: #FAC-COM-2026-0009 | Total: C$ 675.00 | Unidades: 5', 1, '2026-08-18 22:47:24'),
(142, 'productos', 9, 'Solicitud de compra (#FAC-COM-2026-0010)', '15', 'Nueva orden (+5)', 1, '2026-08-18 22:58:11'),
(143, 'productos', 10, 'Recepción de compra (#FAC-COM-2026-0009)', '15', '20', 1, '2026-08-18 22:59:23'),
(144, 'compras', 11, 'status', 'PENDIENTE', 'RECIBIDO (Orden #FAC-COM-2026-0009)', 1, '2026-08-18 22:59:23'),
(145, 'productos', 9, 'Recepción de compra (#FAC-COM-2026-0010)', '15', '20', 1, '2026-08-18 23:00:11'),
(146, 'compras', 12, 'status', 'PENDIENTE', 'RECIBIDO (Orden #FAC-COM-2026-0010)', 1, '2026-08-18 23:00:11'),
(147, 'productos', 13, 'Solicitud de compra (#FAC-COM-2026-0011)', '5', 'Nueva orden (+1)', 1, '2026-08-18 23:23:01'),
(148, 'productos', 13, 'Recepción de compra (#FAC-COM-2026-0011)', '5', '6', 1, '2026-08-18 23:23:39'),
(149, 'compras', 13, 'status', 'PENDIENTE', 'RECIBIDO (Fac: 12345678936) | Notas: producto completo y en buen estado', 1, '2026-08-18 23:23:39'),
(150, 'productos', 14, 'Solicitud de compra (#FAC-COM-2026-0012)', '6', 'Nueva orden (+1)', 1, '2026-08-18 23:24:10'),
(151, 'productos', 14, 'Recepción de compra (#FAC-COM-2026-0012)', '6', '8', 1, '2026-08-18 23:24:42'),
(152, 'compras', 14, 'status', 'PENDIENTE', 'RECIBIDO (Fac: adada654951615) | Notas: asdadas', 1, '2026-08-18 23:24:42'),
(153, 'productos', 14, 'Solicitud de compra (#FAC-COM-2026-0013)', '8', 'Nueva orden (+1)', 1, '2026-08-18 23:25:16'),
(154, 'productos', 14, 'Recepción de compra (#FAC-COM-2026-0013)', '8', '10', 1, '2026-08-18 23:25:26'),
(155, 'compras', 15, 'status', 'PENDIENTE', 'RECIBIDO (Fac: adasdadsad)', 1, '2026-08-18 23:25:26'),
(156, 'productos', 12, 'Solicitud de compra (#FAC-COM-2026-0014)', '0', 'Nueva orden (+1)', 1, '2026-08-18 23:32:56'),
(157, 'productos', 10, 'Solicitud de compra (#FAC-COM-2026-0015)', '20', 'Nueva orden (+2)', 1, '2026-08-18 23:46:42'),
(158, 'productos', 10, 'Recepción de compra (#FAC-COM-2026-0015)', '20', '22', 1, '2026-08-18 23:46:53'),
(159, 'compras', 17, 'status', 'PENDIENTE', 'RECIBIDO (Fac: asdasdsadasda) | Notas: sdfsfsdfsdfs', 1, '2026-08-18 23:46:53'),
(160, 'cajas', 1, 'APERTURA', NULL, 'Apertura de Turno #1 con Base C$ 100.00', 1, '2026-08-24 20:36:52'),
(161, 'ventas', 3, 'CREACIÓN', NULL, 'Venta FAC-VEN-2026-0003 realizada en Caja #1 | Total: C$ 45.00', 1, '2026-08-24 21:23:09'),
(162, 'cajas', 1, 'CIERRE', NULL, 'Cierre Turno #1 | Esperado: C$ 145.00 | Real: C$ 145.00 | Dif: C$ 0.00', 1, '2026-08-24 21:29:14'),
(163, 'cajas', 2, 'APERTURA', NULL, 'Apertura de Turno #2 con Base $ 79.57', 1, '2026-08-24 21:43:04'),
(164, 'ventas', 4, 'CREACIÓN', NULL, 'Venta FAC-VEN-2026-0004 realizada en Caja #2 | Total: $ 90.00', 1, '2026-08-24 21:43:34'),
(165, 'cajas', 2, 'CIERRE', NULL, 'Cierre Turno #2 | Esperado: $ 169.57 | Real: $ 169.57 | Dif: $ 0.00', 1, '2026-08-24 21:45:22'),
(166, 'cajas', 3, 'APERTURA', NULL, 'Apertura de Turno #3 con Base $ 27.29', 1, '2026-08-24 21:45:29'),
(167, 'ventas', 5, 'CREACIÓN', NULL, 'Venta FAC-VEN-2026-0005 realizada en Caja #3 | Total: $ 55.00', 1, '2026-08-24 21:45:49'),
(168, 'cajas', 3, 'CIERRE', NULL, 'Cierre Turno #3 | Esperado: $ 82.29 | Real: $ 82.29 | Dif: $ 0.00', 1, '2026-08-24 21:47:48'),
(169, 'cajas', 4, 'APERTURA', NULL, 'Apertura de Turno #4 con Base $ 2.73', 1, '2026-08-24 22:12:23'),
(170, 'ventas', 6, 'CREACIÓN', NULL, 'Venta FAC-VEN-2026-0006 realizada en Caja #4 | Total: $ 45.00', 1, '2026-08-24 22:13:22'),
(171, 'cajas', 4, 'CIERRE', NULL, 'Cierre Turno #4 | Esperado: $ 47.73 | Real: $ 47.72 | Dif: $ -0.01', 1, '2026-08-24 22:16:22'),
(172, 'cajas', 5, 'APERTURA', NULL, 'Apertura de Turno #5 con Base $ 8.19', 1, '2026-08-24 22:27:31'),
(173, 'ventas', 7, 'CREACIÓN', NULL, 'Venta FAC-VEN-2026-0007 realizada en Caja #5 | Total: $ 45.00', 1, '2026-08-24 22:28:47'),
(174, 'ventas', 8, 'CREACIÓN', NULL, 'Venta FAC-VEN-2026-0008 realizada en Caja #5 | Total: $ 190.00', 1, '2026-08-24 22:32:29'),
(175, 'ventas', 9, 'CREACIÓN', NULL, 'Venta FAC-VEN-2026-0009 realizada en Caja #5 | Total: $ 100.00', 1, '2026-08-24 22:40:11'),
(176, 'ventas', 10, 'CREACIÓN', NULL, 'Venta FAC-VEN-2026-0010 realizada en Caja #5 | Total: $ 45.00', 1, '2026-08-24 22:41:07'),
(177, 'ventas', 11, 'CREACIÓN', NULL, 'Venta FAC-VEN-2026-0011 realizada en Caja #5 | Total: $ 55.00', 1, '2026-08-24 22:43:13'),
(178, 'ventas', 12, 'CREACIÓN', NULL, 'Venta FAC-VEN-2026-0012 realizada en Caja #5 | Total: $ 65.00', 1, '2026-08-24 22:44:07'),
(179, 'cajas', 5, 'CIERRE', NULL, 'Cierre Turno #5 | Esperado: $ 508.19 | Real: $ 508.19 | Dif: $ 0.00', 1, '2026-08-24 22:46:08');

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

INSERT INTO `cajas` (`id`, `usuario_id`, `monto_inicial`, `fecha_apertura`, `monto_final`, `total_ventas_efectivo`, `total_ventas_transferencia`, `total_ventas_tarjeta`, `diferencia`, `fecha_cierre`, `status`, `notas_apertura`, `desglose_apertura_json`, `notas_cierre`, `desglose_cierre_json`) VALUES
(1, 1, 100.00, '2026-08-24 20:36:52', 145.00, 45.00, 0.00, 0.00, 0.00, '2026-08-24 15:29:14', 'CERRADA', 'Encontre 10 billetes de 10 cordobas', NULL, '', NULL),
(2, 1, 79.57, '2026-08-24 21:43:04', 169.57, 90.00, 0.00, 0.00, 0.00, '2026-08-24 15:45:22', 'CERRADA', '', '{\"cordobas\":{\"10\":0,\"20\":0,\"50\":0,\"100\":10,\"200\":0,\"500\":0,\"1000\":1},\"dolares\":{\"1\":0,\"5\":1,\"10\":2,\"20\":0,\"50\":0,\"100\":0},\"monedas_nio\":0,\"subtotal_nio\":2000,\"subtotal_usd\":25,\"total_consolidado_usd\":79.57025920873124}', '', '{\"cordobas\":{\"10\":0,\"20\":0,\"50\":0,\"100\":10,\"200\":0,\"500\":0,\"1000\":1},\"dolares\":{\"1\":0,\"5\":1,\"10\":1,\"20\":0,\"50\":0,\"100\":1},\"monedas_nio\":0,\"subtotal_nio\":2000,\"subtotal_usd\":115,\"total_real_usd\":169.57025920873124,\"diferencia\":0.0002592087312507374}'),
(3, 1, 27.29, '2026-08-24 21:45:29', 82.29, 55.00, 0.00, 0.00, 0.00, '2026-08-24 15:47:48', 'CERRADA', '', '{\"cordobas\":{\"10\":0,\"20\":0,\"50\":0,\"100\":0,\"200\":0,\"500\":0,\"1000\":1},\"dolares\":{\"1\":0,\"5\":0,\"10\":0,\"20\":0,\"50\":0,\"100\":0},\"monedas_nio\":0,\"subtotal_nio\":1000,\"subtotal_usd\":0,\"total_consolidado_usd\":27.285129604365622}', '', '{\"cordobas\":{\"10\":1,\"20\":0,\"50\":0,\"100\":0,\"200\":0,\"500\":4,\"1000\":1},\"dolares\":{\"1\":0,\"5\":0,\"10\":0,\"20\":0,\"50\":0,\"100\":0},\"monedas_nio\":6,\"subtotal_nio\":3016,\"subtotal_usd\":0,\"total_real_usd\":82.29195088676671,\"diferencia\":0.0019508867667212826}'),
(4, 1, 2.73, '2026-08-24 22:12:23', 47.72, 45.00, 0.00, 0.00, -0.01, '2026-08-24 16:16:21', 'CERRADA', '', '{\"cordobas\":{\"1\":0,\"5\":0,\"10\":10,\"20\":0,\"50\":0,\"100\":0,\"200\":0,\"500\":0,\"1000\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0},\"dolares\":{\"1\":0,\"5\":0,\"10\":0,\"20\":0,\"50\":0,\"100\":0},\"subtotal_nio\":100,\"subtotal_usd\":0,\"total_consolidado_usd\":2.728512960436562}', '', '{\"cordobas\":{\"1\":4,\"5\":1,\"10\":12,\"20\":1,\"50\":0,\"100\":1,\"200\":0,\"500\":1,\"1000\":1,\"0.50\":0,\"0.25\":0,\"0.10\":0},\"dolares\":{\"1\":0,\"5\":0,\"10\":0,\"20\":0,\"50\":0,\"100\":0},\"subtotal_nio\":1749,\"subtotal_usd\":0,\"total_real_usd\":47.72169167803547,\"diferencia\":-0.008308321964527465}'),
(5, 1, 8.19, '2026-08-24 22:27:31', 508.19, 500.00, 0.00, 0.00, 0.00, '2026-08-24 16:46:08', 'CERRADA', '', '{\"cordobas\":{\"1\":0,\"5\":0,\"10\":30,\"20\":0,\"50\":0,\"100\":0,\"200\":0,\"500\":0,\"1000\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0},\"dolares\":{\"1\":0,\"5\":0,\"10\":0,\"20\":0,\"50\":0,\"100\":0},\"subtotal_nio\":300,\"subtotal_usd\":0,\"total_consolidado_usd\":8.185538881309686}', '', '{\"cordobas\":{\"1\":2,\"5\":1,\"10\":0,\"20\":0,\"50\":0,\"100\":0,\"200\":0,\"500\":0,\"1000\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0},\"dolares\":{\"1\":3,\"5\":1,\"10\":10,\"20\":5,\"50\":2,\"100\":2},\"subtotal_nio\":7,\"subtotal_usd\":508,\"total_real_usd\":508.19099590723056,\"diferencia\":0.0009959072305605332}');
=======
(130, 'productos', 1, 'Estado', 'Inactivo', 'Activo', 1, '2026-08-13 21:43:55');
>>>>>>> origin/main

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
(1, 'Dior', 'Fragancias de la casa de lujo Christian Dior', 1),
(2, 'Árabes', 'Perfumes de casas del Medio Oriente de alta duración', 0),
(3, 'Comerciales', 'Fragancias de diseñadores internacionales reconocidos', 1),
(4, 'pruba1', 'pruba1', 1),
(5, 'pruba2', 'pruba2', 0),
(6, 'pruba3', 'pruba3', 1),
(7, 'pruba4', 'pruba4', 1),
(8, 'pruba5', 'pruba5', 0),
(9, 'pruba6', 'pruba6', 0),
(10, 'Maderados', 'Maderados', 1),
(11, 'prueba #500', '#500', 0),
(12, 'Rebicion #2', '#2', 1);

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
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `clientes`
--

INSERT INTO `clientes` (`id`, `nombre`, `telefono`, `cedula_ruc`, `email`, `direccion`, `activo`, `fecha_creacion`) VALUES
(1, 'Cliente General', 'N/A', 'N/A', NULL, 'Venta en Mostrador', 1, '2026-08-24 19:46:06');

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
  `total` decimal(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `compras`
--

INSERT INTO `compras` (`id`, `numero_orden`, `numero_factura_proveedor`, `usuario_id`, `proveedor_id`, `fecha`, `fecha_en_camino`, `fecha_entrega`, `fecha_cancelacion`, `proveedor`, `status`, `total`) VALUES
(1, 'ORD-2026-001', 'FAC-PROV-101', 1, 1, '2026-05-14 16:29:09', NULL, NULL, NULL, 'Distribuidora Global Perfumes', 'COMPLETADO', 1350.00),
(2, 'ORD-2026-002', 'FAC-PROV-102', 1, 2, '2026-05-14 16:29:09', NULL, NULL, NULL, 'Dubai Fragrance Nicaragua', 'COMPLETADO', 1715.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion_web`
--

CREATE TABLE `configuracion_web` (
  `id` int(11) NOT NULL,
  `modo_bestsellers` enum('manual','automatico') NOT NULL DEFAULT 'manual',
  `minimo_ventas_bestseller` int(11) NOT NULL DEFAULT 3
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `configuracion_web`
--

INSERT INTO `configuracion_web` (`id`, `modo_bestsellers`, `minimo_ventas_bestseller`) VALUES
(1, 'manual', 3);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_compras`
--

CREATE TABLE `detalle_compras` (
  `id` int(11) NOT NULL,
  `compra_id` int(11) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `precio_costo` decimal(12,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalle_compras`
--

INSERT INTO `detalle_compras` (`id`, `compra_id`, `producto_id`, `cantidad`, `precio_costo`) VALUES
(1, 1, 1, 10, 95.00),
(2, 1, 9, 5, 80.00),
(3, 2, 4, 25, 35.00),
(4, 2, 5, 30, 28.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_ventas`
--

CREATE TABLE `detalle_ventas` (
  `id` int(11) NOT NULL,
  `venta_id` int(11) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `precio_venta_final` decimal(12,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalle_ventas`
--

INSERT INTO `detalle_ventas` (`id`, `venta_id`, `producto_id`, `cantidad`, `precio_venta_final`) VALUES
<<<<<<< HEAD
(1, 1, 1, 1, 145.00),
(2, 1, 4, 1, 60.00),
(3, 2, 1, 1, 145.00),
(4, 2, 4, 2, 120.00),
(5, 3, 8, 1, 45.00),
(6, 4, 8, 2, 45.00),
(7, 5, 5, 1, 55.00),
(8, 6, 8, 1, 45.00),
(9, 7, 8, 1, 45.00),
(10, 8, 8, 3, 45.00),
(11, 8, 5, 1, 55.00),
(12, 9, 8, 1, 45.00),
(13, 9, 5, 1, 55.00),
(14, 10, 8, 1, 45.00),
(15, 11, 5, 1, 55.00),
(16, 12, 4, 1, 65.00);
=======
(9, 500, 6, 4, 50.00),
(10, 600, 8, 6, 45.00);
>>>>>>> origin/main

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

--
-- Volcado de datos para la tabla `lotes`
--

INSERT INTO `lotes` (`id`, `producto_id`, `fecha_vencimiento`, `cantidad_ingresada`, `fecha_ingreso`, `usuario_id`, `fecha_registro`) VALUES
(1, 1, '2029-12-01', 10, '2026-05-14 16:29:09', 1, '2026-05-14 16:29:09'),
(2, 1, '2030-01-15', 10, '2026-05-14 16:29:09', 1, '2026-05-14 16:29:09'),
(3, 4, '2028-06-20', 12, '2026-05-14 16:29:09', 1, '2026-05-14 16:29:09'),
(4, 4, '2028-08-10', 13, '2026-05-14 16:29:09', 1, '2026-05-14 16:29:09'),
(5, 5, '2028-05-01', 15, '2026-05-14 16:29:09', 1, '2026-05-14 16:29:09'),
(6, 5, '2028-11-20', 15, '2026-05-14 16:29:09', 1, '2026-05-14 16:29:09');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos_productos`
--

CREATE TABLE `movimientos_productos` (
  `id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `tipo_movimiento` enum('VENTA','COMPRA','DAÑO','CONSUMO_PROPIO','VENCIMIENTO','AJUSTE') NOT NULL,
  `cantidad_cambio` int(11) NOT NULL,
  `notas` text DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

<<<<<<< HEAD
--
-- Volcado de datos para la tabla `movimientos_productos`
--

INSERT INTO `movimientos_productos` (`id`, `producto_id`, `usuario_id`, `tipo_movimiento`, `cantidad_cambio`, `notas`, `fecha`) VALUES
(1, 14, 1, 'COMPRA', 5, 'Entrada por compra orden: FAC-COM-2026-0001', '2026-08-18 17:42:58'),
(2, 12, 1, 'COMPRA', 10, 'Entrada por compra orden: FAC-COM-2026-0002', '2026-08-18 17:47:39'),
(3, 14, 1, 'COMPRA', 5, 'Entrada por compra orden: FAC-COM-2026-0003', '2026-08-18 17:57:29'),
(4, 13, 1, 'COMPRA', 2, 'Entrada por compra orden: FAC-COM-2026-0004', '2026-08-18 18:02:15'),
(5, 13, 1, 'COMPRA', 2, 'Entrada por compra orden: FAC-COM-2026-0005', '2026-08-18 18:18:33'),
(6, 14, 1, 'COMPRA', 1, 'Entrada por compra orden: FAC-COM-2026-0006', '2026-08-18 19:40:47'),
(7, 10, 1, 'COMPRA', 5, 'Entrada por compra orden: FAC-COM-2026-0007', '2026-08-18 19:41:00'),
(8, 14, 1, 'AJUSTE', -5, 'Reversión de stock por cancelación de orden: FAC-COM-2026-0001', '2026-08-18 19:42:23'),
(9, 12, 1, 'AJUSTE', -10, 'Reversión de stock por cancelación de orden: FAC-COM-2026-0002', '2026-08-18 19:47:13'),
(10, 13, 1, 'COMPRA', 1, 'Entrada por recepción de orden: FAC-COM-2026-0008', '2026-08-18 22:40:09'),
(11, 10, 1, 'COMPRA', 5, 'Entrada por recepción de orden: FAC-COM-2026-0009', '2026-08-18 22:59:23'),
(12, 9, 1, 'COMPRA', 5, 'Entrada por recepción de orden: FAC-COM-2026-0010', '2026-08-18 23:00:11'),
(13, 13, 1, 'COMPRA', 1, 'Entrada por compra orden: FAC-COM-2026-0011 (Fac: 12345678936) | producto completo y en buen estado', '2026-08-18 23:23:39'),
(14, 14, 1, 'COMPRA', 2, 'Entrada por compra orden: FAC-COM-2026-0012 (Fac: adada654951615) | asdadas', '2026-08-18 23:24:42'),
(15, 14, 1, 'COMPRA', 2, 'Entrada por compra orden: FAC-COM-2026-0013 (Fac: adasdadsad)', '2026-08-18 23:25:26'),
(16, 10, 1, 'COMPRA', 2, 'Entrada por compra orden: FAC-COM-2026-0015 (Fac: asdasdsadasda) | sdfsfsdfsdfs', '2026-08-18 23:46:53'),
(17, 8, 1, 'VENTA', -1, 'Salida por Venta: FAC-VEN-2026-0003 (Caja #1)', '2026-08-24 21:23:09'),
(18, 8, 1, 'VENTA', -2, 'Salida por Venta: FAC-VEN-2026-0004 (Caja #2)', '2026-08-24 21:43:34'),
(19, 5, 1, 'VENTA', -1, 'Salida por Venta: FAC-VEN-2026-0005 (Caja #3)', '2026-08-24 21:45:49'),
(20, 8, 1, 'VENTA', -1, 'Salida por Venta: FAC-VEN-2026-0006 (Caja #4)', '2026-08-24 22:13:22'),
(21, 8, 1, 'VENTA', -1, 'Salida por Venta: FAC-VEN-2026-0007 (Caja #5)', '2026-08-24 22:28:47'),
(22, 8, 1, 'VENTA', -3, 'Salida por Venta: FAC-VEN-2026-0008 (Caja #5)', '2026-08-24 22:32:29'),
(23, 5, 1, 'VENTA', -1, 'Salida por Venta: FAC-VEN-2026-0008 (Caja #5)', '2026-08-24 22:32:29'),
(24, 8, 1, 'VENTA', -1, 'Salida por Venta: FAC-VEN-2026-0009 (Caja #5)', '2026-08-24 22:40:11'),
(25, 5, 1, 'VENTA', -1, 'Salida por Venta: FAC-VEN-2026-0009 (Caja #5)', '2026-08-24 22:40:11'),
(26, 8, 1, 'VENTA', -1, 'Salida por Venta: FAC-VEN-2026-0010 (Caja #5)', '2026-08-24 22:41:07'),
(27, 5, 1, 'VENTA', -1, 'Salida por Venta: FAC-VEN-2026-0011 (Caja #5)', '2026-08-24 22:43:13'),
(28, 4, 1, 'VENTA', -1, 'Salida por Venta: FAC-VEN-2026-0012 (Caja #5)', '2026-08-24 22:44:07');

=======
>>>>>>> origin/main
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
  `stock_actual` int(11) DEFAULT 0,
  `stock_minimo` int(11) DEFAULT 0,
  `stock_maximo` int(11) DEFAULT 0,
  `imagen_url` varchar(500) DEFAULT NULL,
  `categoria_id` int(11) DEFAULT NULL,
  `proveedor_id` int(11) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `destacado_nuevo` tinyint(1) NOT NULL DEFAULT 0,
  `destacado_bestseller` tinyint(1) NOT NULL DEFAULT 0,
  `ocultar_bestseller_auto` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `productos`
--

<<<<<<< HEAD
INSERT INTO `productos` (`id`, `sku`, `nombre`, `descripcion`, `precio_venta`, `stock_actual`, `stock_minimo`, `stock_maximo`, `imagen_url`, `categoria_id`, `proveedor_id`, `activo`) VALUES
(1, 'DIOR-SAU-01', 'Dior - Sauvage (Eau de Parfum)', 'Fragancia fresca y noble con notas de Bergamota.', 145.00, 20, 10, 40, 'uploads/productos/producto_1781299603_6a2c7993ac730.png', 1, 1, 0),
(2, 'DIOR-MIS-02', 'Dior - Miss Dior (Eau de Parfum)', 'Floral elegante con notas de Rosa de Grasse.', 130.00, 15, 3, 30, 'uploads/productos/producto_1779221628_6a0cc47ceaa02.jpeg', 1, 2, 0),
(3, 'DIOR-FAH-03', 'Dior - Fahrenheit (Eau de Toilette)', 'Clásico amaderado con notas de violeta y cuero.', 110.00, 10, 2, 20, 'uploads/productos/producto_1779221594_6a0cc45a86213.png', 1, 3, 1),
(4, 'LAT-KHA-04', 'Lattafa - Khamrah (Eau de Parfum)', 'Gourmand viral con canela y dátiles.', 65.00, 24, 5, 40, 'uploads/productos/Lattafa - Khamrah (Eau de Parfum).png', 2, 1, 1),
(5, 'ARM-CDN-05', 'Armaf - Club de Nuit Intense Man (Eau de Parfum)', 'Cítrico ahumado de alta proyección.', 55.00, 26, 10, 60, 'uploads/productos/Armaf - Club de Nuit Intense Man (Eau de Parfum).png', 2, 1, 1),
(6, 'LAT-ASA-06', 'Lattafa - Asad (Eau de Parfum)', 'Inspirado en Sauvage Elixir, especiado y cálido.', 50.00, 18, 5, 35, 'uploads/productos/Lattafa - Asad (Eau de Parfum).png', 2, 2, 1),
(7, 'ALH-AOU-07', 'Al Haramain - Amber Oud Gold Edition (Eau de Parfum)', 'Frutal dulce con una duración extrema.', 85.00, 12, 3, 25, 'uploads/productos/Al Haramain - Amber Oud Gold Edition (Eau de Parfum).png', 2, 2, 1),
(8, 'LAT-YAR-08', 'Lattafa - Yara (Eau de Parfum)', 'Aroma rosado, dulce y tropical.', 45.00, 30, 10, 80, 'uploads/productos/Lattafa - Yara (Eau de Parfum).png', 2, 3, 1),
(9, 'GA-ADG-09', 'Giorgio Armani - Acqua di Giò (Eau de Toilette)', 'Acuático fresco ideal para climas cálidos.', 120.00, 20, 5, 30, 'uploads/productos/Giorgio Armani - Acqua di Giò (Eau de Toilette).png', 3, 3, 1),
(10, 'CH-GGI-10', 'Carolina Herrera - Good Girl (Eau de Parfum)', 'Icónico frasco de tacón, aroma audaz.', 135.00, 22, 2, 20, 'uploads/productos/Carolina Herrera - Good Girl (Eau de Parfum).png', 3, 3, 1),
(11, 'PERF-NA-007', 'Nasomatto Black Afgano', 'Fragancia nicho intensa y misteriosa con acordes amaderados, resinosos y ahumados. Reconocida por su carácter oscuro y larga duración.', 235.00, 0, 3, 20, 'uploads/productos/producto_1779305417_6a0e0bc9b9248.webp', 2, 1, 1),
(12, 'DIO-AN-125-EDP', 'Dior Ambre Nuit', 'Fragancia intensa y elegante con notas de ámbar, rosa turca y matices especiados. Parte de la colección exclusiva Maison Christian Dior.', 395.00, 0, 3, 20, 'uploads/productos/producto_1779310054_6a0e1de68fde2.jpeg', 1, 2, 1),
(13, 'ARM-OMS-100ML', 'Mandarin SKY', 'wfsfdsfsdfdsdsfsdffds', 35.00, 6, 5, 10, 'uploads/productos/producto_1779407615_6a0f9aff494df.jpg', 3, 3, 1),
(14, 'Prueba', 'Prueba', 'prueba', 30.00, 10, 5, 20, 'uploads/productos/producto_1780605165_6a21e0ed2288b.avif', 3, 2, 1),
(15, 'prueba final', 'prueba final', 'prueba final', 51651.00, 0, 5, 10, 'uploads/productos/producto_1781989648_6a370110a3710.jpeg', 11, 1, 1),
(16, 'sasasasas', 'ñpñpñp', 'gfgffgfgfg', 110.00, 0, 20, 60, 'uploads/productos/producto_1781994326_6a371356590ab.png', 12, 3, 0),
(17, 'modal', 'modal', 'modal', 2.00, 0, 2, 10, 'uploads/productos/producto_1781996089_6a371a3960a0a.jpg', 12, 1, 1);
=======
INSERT INTO `productos` (`id`, `sku`, `nombre`, `descripcion`, `precio_venta`, `stock_actual`, `stock_minimo`, `stock_maximo`, `imagen_url`, `categoria_id`, `proveedor_id`, `activo`, `destacado_nuevo`, `destacado_bestseller`, `ocultar_bestseller_auto`) VALUES
(1, 'DIOR-SAU-01', 'Dior - Sauvage (Eau de Parfum)', 'Fragancia fresca y noble con notas de Bergamota.', 145.00, 20, 10, 40, 'uploads/productos/producto_1781299603_6a2c7993ac730.png', 1, NULL, 1, 1, 0, 0),
(2, 'DIOR-MIS-02', 'Dior - Miss Dior (Eau de Parfum)', 'Floral elegante con notas de Rosa de Grasse.', 130.00, 15, 3, 30, 'uploads/productos/producto_1779221628_6a0cc47ceaa02.jpeg', 1, NULL, 0, 0, 0, 0),
(3, 'DIOR-FAH-03', 'Dior - Fahrenheit (Eau de Toilette)', 'Clásico amaderado con notas de violeta y cuero.', 110.00, 10, 2, 20, 'uploads/productos/producto_1779221594_6a0cc45a86213.png', 1, NULL, 1, 1, 0, 0),
(4, 'LAT-KHA-04', 'Lattafa - Khamrah (Eau de Parfum)', 'Gourmand viral con canela y dátiles.', 65.00, 25, 5, 40, 'uploads/productos/Lattafa - Khamrah (Eau de Parfum).png', 2, NULL, 1, 1, 0, 0),
(5, 'ARM-CDN-05', 'Armaf - Club de Nuit Intense Man (Eau de Parfum)', 'Cítrico ahumado de alta proyección.', 55.00, 30, 10, 60, 'uploads/productos/Armaf - Club de Nuit Intense Man (Eau de Parfum).png', 2, NULL, 1, 0, 1, 0),
(6, 'LAT-ASA-06', 'Lattafa - Asad (Eau de Parfum)', 'Inspirado en Sauvage Elixir, especiado y cálido.', 50.00, 18, 5, 35, 'uploads/productos/Lattafa - Asad (Eau de Parfum).png', 2, NULL, 1, 1, 0, 1),
(7, 'ALH-AOU-07', 'Al Haramain - Amber Oud Gold Edition (Eau de Parfum)', 'Frutal dulce con una duración extrema.', 85.00, 12, 3, 25, 'uploads/productos/Al Haramain - Amber Oud Gold Edition (Eau de Parfum).png', 2, NULL, 1, 1, 1, 0),
(8, 'LAT-YAR-08', 'Lattafa - Yara (Eau de Parfum)', 'Aroma rosado, dulce y tropical.', 45.00, 40, 10, 80, 'uploads/productos/Lattafa - Yara (Eau de Parfum).png', 2, NULL, 1, 1, 0, 0),
(9, 'GA-ADG-09', 'Giorgio Armani - Acqua di Giò (Eau de Toilette)', 'Acuático fresco ideal para climas cálidos.', 120.00, 15, 5, 30, 'uploads/productos/Giorgio Armani - Acqua di Giò (Eau de Toilette).png', 3, NULL, 1, 1, 0, 0),
(10, 'CH-GGI-10', 'Carolina Herrera - Good Girl (Eau de Parfum)', 'Icónico frasco de tacón, aroma audaz.', 135.00, 10, 2, 20, 'uploads/productos/Carolina Herrera - Good Girl (Eau de Parfum).png', 3, NULL, 1, 0, 0, 0),
(11, 'PERF-NA-007', 'Nasomatto Black Afgano', 'Fragancia nicho intensa y misteriosa con acordes amaderados, resinosos y ahumados. Reconocida por su carácter oscuro y larga duración.', 235.00, 0, 3, 20, 'uploads/productos/producto_1779305417_6a0e0bc9b9248.webp', 2, NULL, 1, 1, 0, 0),
(12, 'DIO-AN-125-EDP', 'Dior Ambre Nuit', 'Fragancia intensa y elegante con notas de ámbar, rosa turca y matices especiados. Parte de la colección exclusiva Maison Christian Dior.', 395.00, 0, 3, 20, 'uploads/productos/producto_1779310054_6a0e1de68fde2.jpeg', 1, NULL, 1, 1, 0, 0),
(13, 'ARM-OMS-100ML', 'Mandarin SKY', 'wfsfdsfsdfdsdsfsdffds', 35.00, 0, 5, 10, 'uploads/productos/producto_1779407615_6a0f9aff494df.jpg', 3, NULL, 1, 1, 0, 0),
(14, 'Prueba', 'Prueba', 'prueba', 30.00, 0, 5, 20, 'uploads/productos/producto_1780605165_6a21e0ed2288b.avif', 3, NULL, 1, 1, 0, 0),
(15, 'prueba final', 'prueba final', 'prueba final', 51651.00, 0, 5, 10, 'uploads/productos/producto_1781989648_6a370110a3710.jpeg', 11, NULL, 1, 1, 0, 0),
(16, 'sasasasas', 'ñpñpñp', 'gfgffgfgfg', 110.00, 0, 20, 60, 'uploads/productos/producto_1781994326_6a371356590ab.png', 12, NULL, 0, 0, 0, 0),
(17, 'modal', 'modal', 'modal', 2.00, 0, 2, 10, 'uploads/productos/producto_1781996089_6a371a3960a0a.jpg', 12, NULL, 1, 1, 0, 0);
>>>>>>> origin/main

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `producto_promocion`
--

CREATE TABLE `producto_promocion` (
  `id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `promocion_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `producto_promocion`
--

INSERT INTO `producto_promocion` (`id`, `producto_id`, `promocion_id`) VALUES
(1, 1, 1),
(2, 4, 2),
(3, 8, 2);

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
(1, 'Oferta de Apertura', 'PORCENTAJE', 15.00, '2026-05-01 00:00:00', '2026-06-01 00:00:00', 1),
(2, 'Descuento Fijo Árabes', 'MONTO_FIJO', 5.00, '2026-05-14 00:00:00', '2026-05-20 00:00:00', 1);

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
(1, 'Distribuidora Global Perfumes', 'Alberto Rostrán', '+505 2277-4321', 'ventas@globalperfumes.com', 'Altamira, de la Vicky 2c al oeste, Managua', 'Proveedor principal de marcas de lujo francesas (Dior, Chanel). Ofrece crédito a 30 días.', 'uploads/proveedores/prov_6a0f8fce8bc89.jpeg', 0),
(2, 'Dubai Fragrance Nicaragua', 'Fátima Al-Mansoor', '+505 8765-4321', 'info@dubaiperfumes.ni', 'Centro Comercial Managua, módulo B-12', 'Especialista directo en marcas del Medio Oriente (Lattafa, Armaf, Al Haramain).', 'uploads/proveedores/prov_6a0f90fd51e8e.jpeg', 1),
(3, 'EuroFragancias Nicaragua', 'Valeria Blandón', '+505 2266-7890', 'vblandon@eurofragancias.com', 'De los semáforos de La Vicky, 3c al sur, Altamira, Managua', 'Importador directo de saldos y testers de diseñadores europeos. Precios competitivos para mayoreo.', 'uploads/proveedores/prov_6a1207dfb81d9.png', 1),
(4, 'Al-Andalus Perfumes S.A.', 'Yasser Hammad', '+505 8555-0192', 'pedidos@alandalus.com.ni', 'Km 4.5 Carretera Masaya, Edificio Invercasa, Torre de las Américas, Managua', 'Distribuidor exclusivo de casas árabes premium como Afnan, Al Haramain y Rasasi', 'uploads/proveedores/prov_6a12082191e03.png', 1),
(5, 'Distribuidora Comercial El Mayoreo', 'Marlon Fonseca', '+505 2244-1122', 'mfonseca@elmayoreo.com.ni', 'Mercado Oriental, Callejón de los Perfumes, Módulo 45, Managua', 'Proveedor local de alta rotación. Excelente para fragancias comerciales económicas y estuches de regalo.', NULL, 0),
(6, 'Fragrance Hub Miami (Importaciones)', 'Christian Santos', '+1 (305) 555-0143', 'csantos@fragrancehub.com', '7200 NW 25th St, Miami, FL 33122 (Entregas en bodega de carga Managua)', 'Proveedor internacional. Se le compra directamente en EEUU y se consolidan los lotes mediante agencia de envíos.', NULL, 0),
(7, 'LUMINA - Stock Inicial', 'Sistema LUMINA', '+505 8868-8476', 'sistema@lumina.com', 'Oficina Central, Managua', 'Proveedor Comodín Interno. Creado para cargar los perfumes que ya estaban en físico antes de iniciar el software, muestras gratis o regalos sin proveedor directo.', 'uploads/proveedores/prov_6a1208be3ffc0.png', 1),
(8, 'Prestige Brands Nicaragua', 'Alejandro Argüello', '+505 2255-4321', 'aarguello@prestige.com.ni', 'Plaza Fontana, Módulo 7, Villa Fontana, Managua', 'Distribuidor autorizado directo de grandes corporaciones de lujo (L\'Oréal, Coty). Ideal para marcas como Giorgio Armani, Yves Saint Laurent y Ralph Lauren.', NULL, 1),
(9, 'Prueba', 'Prueba1', '561465465', 'prueba_1@gmail.com', 'Prueba', 'Prueba', NULL, 1),
(10, 'prueba 2', 'Prueba2', '9874568561', 'prueba_2@gmail.com', 'Prueba_2', 'Prueba_2', NULL, 1),
(11, 'prueba 3', 'Prueba3', '9874568561', 'prueba_2@gmail.com', 'Prueba3', 'prueba3', NULL, 1),
(12, 'prueba 4', 'Prueba4', '9874568561', 'prueba_4@gmail.com', 'Prueba4', 'Prueba4', 'uploads/proveedores/prov_6a2353be5de7b.webp', 0),
(13, 'prueba_5', 'Prueba5', '98745645', 'prueba_5@gmail.com', 'Prueba 5', 'Pueba 5', 'uploads/proveedores/prov_6a2731d0c2fec.avif', 1),
(14, 'ultima rebicion#1', 'ultima rebicion#1', '889898955', 'ultima_rebicion@gmail.com', 'ultima rebicion', 'ultima rebicion', 'uploads/proveedores/prov_6a39c29753a95.jpg', 1),
(15, 'ultima rebicion#2', 'ultima rebicion#2', '6362515469', 'ultima_rebicion#2@gmail.com', 'ultima rebicion#2', 'ultima rebicion#2', 'uploads/proveedores/prov_6a39c34d46f34.jpg', 1),
(16, 'moto_nestor', 'moto', '262626262', 'moto@gmail.com', 'dasdasdasdasd', 'asdasdasdasdasd', 'uploads/proveedores/prov_6a459ea0292cf.jpeg', 1);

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
(1, 'Enmanuel Serrano', 'mcdavo1309@gmail.com', 'Ramos13$', 1, 'uploads/usuarios/usuario_6a2c95207a6b1.jfif', 1),
(2, 'Derek Jamenson Somoza Chavarria', 'DerekSomoza9@hotmil.com', '$2y$10$8r2HrXKwbpPYkGIXq5CY8.HThEOJKritkp7T/zuk1XRXI/02fGbXK', 2, 'uploads/usuarios/usuario_6a2c7ea081573.jfif', 1),
(3, 'Prueba Usuario', 'pruebausuario@gmail.com', '$2y$10$0VuCJvBvQZH2rhVLR8fd2OBs3P4306Qa0gkWa5mUEGusZgcTkqR0W', 2, 'uploads/usuarios/usuario_6a2c96dc6ccfe.jfif', 1),
(4, 'prueba 2', 'pruebausuario3@gmail.com', '', 2, NULL, 1),
(5, 'preuba 4', 'pruebausuario4@gmail.com', '', 2, NULL, 1),
(9, 'prueba 2', 'pruebausuario2@gmail.com', '', 2, NULL, 1),
(13, 'prueba 2', 'pruebausuario2jh@gmail.com', '$2y$10$0VuCJvBvQZH2rhVLR8fd2OBs3P4306Qa0gkWa5mUEGusZgcTkqR0W', 2, NULL, 1),
(14, 'preuba 4', 'pruebausuario4gg@gmail.com', '$2y$10$0VuCJvBvQZH2rhVLR8fd2OBs3P4306Qa0gkWa5mUEGusZgcTkqR0W', 2, NULL, 0),
(15, 'prueba 3', 'pruebausuario3a@gmail.com', '$2y$10$0VuCJvBvQZH2rhVLR8fd2OBs3P4306Qa0gkWa5mUEGusZgcTkqR0W', 2, NULL, 0),
(16, 'preuba 4', 'pruebausuario5c@gmail.com', '$2y$10$0VuCJvBvQZH2rhVLR8fd2OBs3P4306Qa0gkWa5mUEGusZgcTkqR0W', 2, NULL, 1);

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
  `metodo_pago` enum('EFECTIVO','TRANSFERENCIA','TARJETA','MIXTO') NOT NULL DEFAULT 'EFECTIVO',
  `monto_recibido` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cambio_devuelto` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notas` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `ventas`
--

<<<<<<< HEAD
INSERT INTO `ventas` (`id`, `numero_factura`, `usuario_id`, `caja_id`, `cliente_id`, `fecha`, `cliente_nombre`, `status`, `subtotal`, `descuento`, `total`, `metodo_pago`, `monto_recibido`, `cambio_devuelto`, `notas`) VALUES
(1, NULL, 1, NULL, 1, '2026-05-14 16:29:09', 'Juan Perez', 'COMPLETADO', 0.00, 0.00, 0.00, 'EFECTIVO', 0.00, 0.00, NULL),
(2, NULL, 1, NULL, 1, '2026-05-14 16:29:09', 'Maria Lopez', 'COMPLETADO', 0.00, 0.00, 0.00, 'EFECTIVO', 0.00, 0.00, NULL),
(3, 'FAC-VEN-2026-0003', 1, 1, 1, '2026-08-24 21:23:09', NULL, 'COMPLETADO', 45.00, 0.00, 45.00, 'EFECTIVO', 50.00, 5.00, NULL),
(4, 'FAC-VEN-2026-0004', 1, 2, 1, '2026-08-24 21:43:34', NULL, 'COMPLETADO', 90.00, 0.00, 90.00, 'EFECTIVO', 100.00, 10.00, NULL),
(5, 'FAC-VEN-2026-0005', 1, 3, 1, '2026-08-24 21:45:49', NULL, 'COMPLETADO', 55.00, 0.00, 55.00, 'EFECTIVO', 68.21, 13.21, NULL),
(6, 'FAC-VEN-2026-0006', 1, 4, 1, '2026-08-24 22:13:21', NULL, 'COMPLETADO', 45.00, 0.00, 45.00, 'EFECTIVO', 54.57, 9.57, NULL),
(7, 'FAC-VEN-2026-0007', 1, 5, 1, '2026-08-24 22:28:47', NULL, 'COMPLETADO', 45.00, 0.00, 45.00, 'EFECTIVO', 50.00, 5.00, NULL),
(8, 'FAC-VEN-2026-0008', 1, 5, 1, '2026-08-24 22:32:29', NULL, 'COMPLETADO', 190.00, 0.00, 190.00, 'EFECTIVO', 200.00, 10.00, NULL),
(9, 'FAC-VEN-2026-0009', 1, 5, 1, '2026-08-24 22:40:11', NULL, 'COMPLETADO', 100.00, 0.00, 100.00, 'EFECTIVO', 100.00, 0.00, NULL),
(10, 'FAC-VEN-2026-0010', 1, 5, 1, '2026-08-24 22:41:07', NULL, 'COMPLETADO', 45.00, 0.00, 45.00, 'EFECTIVO', 45.00, 0.00, NULL),
(11, 'FAC-VEN-2026-0011', 1, 5, 1, '2026-08-24 22:43:13', NULL, 'COMPLETADO', 55.00, 0.00, 55.00, 'EFECTIVO', 55.00, 0.00, NULL),
(12, 'FAC-VEN-2026-0012', 1, 5, 1, '2026-08-24 22:44:07', NULL, 'COMPLETADO', 65.00, 0.00, 65.00, 'EFECTIVO', 65.00, 0.00, NULL);
=======
INSERT INTO `ventas` (`id`, `usuario_id`, `fecha`, `cliente_nombre`, `status`) VALUES
(500, 1, '2026-08-18 23:04:39', 'Cliente VIP', 'COMPLETADO'),
(600, 1, '2026-08-18 23:36:18', 'Cliente Frecuente', 'COMPLETADO');
>>>>>>> origin/main

--
-- Índices para tablas volcadas
--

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
  ADD KEY `producto_id` (`producto_id`);

--
-- Indices de la tabla `detalle_ventas`
--
ALTER TABLE `detalle_ventas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `venta_id` (`venta_id`),
  ADD KEY `producto_id` (`producto_id`);

--
-- Indices de la tabla `lotes`
--
ALTER TABLE `lotes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `producto_id` (`producto_id`),
  ADD KEY `fk_lotes_usuario` (`usuario_id`);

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
  ADD KEY `fk_productos_proveedor` (`proveedor_id`);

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
-- Indices de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  ADD PRIMARY KEY (`id`);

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
-- AUTO_INCREMENT de la tabla `auditoria_cambios`
--
ALTER TABLE `auditoria_cambios`
<<<<<<< HEAD
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=180;

--
-- AUTO_INCREMENT de la tabla `cajas`
--
ALTER TABLE `cajas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
=======
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=131;
>>>>>>> origin/main

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `compras`
--
ALTER TABLE `compras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `configuracion_web`
--
ALTER TABLE `configuracion_web`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `detalle_compras`
--
ALTER TABLE `detalle_compras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `detalle_ventas`
--
ALTER TABLE `detalle_ventas`
<<<<<<< HEAD
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;
=======
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;
>>>>>>> origin/main

--
-- AUTO_INCREMENT de la tabla `lotes`
--
ALTER TABLE `lotes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `movimientos_productos`
--
ALTER TABLE `movimientos_productos`
<<<<<<< HEAD
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;
=======
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
>>>>>>> origin/main

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT de la tabla `producto_promocion`
--
ALTER TABLE `producto_promocion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `promociones`
--
ALTER TABLE `promociones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
<<<<<<< HEAD
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;
=======
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=601;
>>>>>>> origin/main

--
-- Restricciones para tablas volcadas
--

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
  ADD CONSTRAINT `detalle_compras_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`);

--
-- Filtros para la tabla `detalle_ventas`
--
ALTER TABLE `detalle_ventas`
  ADD CONSTRAINT `detalle_ventas_ibfk_1` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `detalle_ventas_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`);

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
  ADD CONSTRAINT `fk_productos_proveedor` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `producto_promocion`
--
ALTER TABLE `producto_promocion`
  ADD CONSTRAINT `producto_promocion_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `producto_promocion_ibfk_2` FOREIGN KEY (`promocion_id`) REFERENCES `promociones` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL;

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
