-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 06-11-2026 a las 16:54:22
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
(198, 'usuarios', 19, 'CREACIÓN', NULL, 'Usuario: Vendedor 1 (Vendedorl1234@gmail.com) | Rol ID: 2 | Foto: Sin foto', NULL, '2026-10-19 21:00:43'),
(199, 'productos', 1, 'Imagen_Url', '', 'producto_1792626249_6ad94e49e36f7.jpg', 1, '2026-10-21 23:44:10'),
(200, 'productos', 1, 'Stock_Minimo | Imagen_Url', '5 | producto_1792626249_6ad94e49e36f7.jpg', '2 | producto_1792626249_6ad94e49e36f7.jpg', 1, '2026-10-22 21:38:18'),
(201, 'productos', 1, 'Stock_Maximo | Imagen_Url', '40 | producto_1792626249_6ad94e49e36f7.jpg', '50 | producto_1792626249_6ad94e49e36f7.jpg', 1, '2026-10-22 22:13:17'),
(202, 'productos', 18, 'Ingreso de nuevo producto', NULL, 'Nombre: Born In Roma For Him Eau De Toilette Spray 100 Ml | SKU: VAL-BIR-100ML | Descripción: El perfume que redefine la elegancia moderna. | Precio venta: C$ 135.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 20 | Categoría: Perfumería Fina | Imagen: producto_1792783345_6adbb3f13007c.webp | Estado: Activo | Presentaciones/Variantes: 1 agregada(s)', 1, '2026-10-23 19:22:25'),
(203, 'productos', 18, 'Stock_Minimo | Imagen_Url', '5 | producto_1792783345_6adbb3f13007c.webp', '2 | producto_1792783345_6adbb3f13007c.webp', 1, '2026-10-23 22:41:53'),
(204, 'productos', 18, 'Solicitud de compra (#FAC-COM-2026-0001)', '0', 'Nueva orden (+1)', 1, '2026-10-28 20:37:01'),
(205, 'productos', 18, 'Recepción de compra (#FAC-COM-2026-0001)', '0', '1', 1, '2026-10-28 21:05:06'),
(206, 'compras', 18, 'Estado', 'PENDIENTE', 'RECIBIDO (Fac: 12354-896) | Notas: EL proveedor entrego el perfume en buen estado', 1, '2026-10-28 21:05:06'),
(207, 'variantes_producto', 7, 'Solicitud de compra (#FAC-COM-2026-0002)', '0', 'Nueva orden (+5)', 1, '2026-10-28 21:45:06'),
(208, 'variantes_producto', 6, 'Solicitud de compra (#FAC-COM-2026-0002)', '0', 'Nueva orden (+2)', 1, '2026-10-28 21:45:06'),
(209, 'variantes_producto', 7, 'Recepción de compra (#FAC-COM-2026-0002 - Eau De T', '0', '5', 1, '2026-10-29 16:22:01'),
(210, 'variantes_producto', 6, 'Recepción de compra (#FAC-COM-2026-0002 - Eau De P', '0', '2', 1, '2026-10-29 16:22:01'),
(211, 'compras', 19, 'Estado', 'PENDIENTE', 'RECIBIDO (Fac: 32659-8484) | Notas: los productos llegaron en tipo y forma', 1, '2026-10-29 16:22:01'),
(212, 'productos', 1, 'Solicitud de compra (#FAC-COM-2026-0003)', 'Stock: 20', 'Nueva orden (+1)', 1, '2026-10-29 16:58:41'),
(213, 'productos', 1, 'Recepción de compra (#FAC-COM-2026-0003)', 'Stock: 20', 'Stock: 21', 1, '2026-10-29 16:59:24'),
(214, 'compras', 20, 'Estado', 'PENDIENTE', 'RECIBIDO (Fac: 9836-1245) | Notas: compra finalizada', 1, '2026-10-29 16:59:24'),
(215, 'productos', 18, 'Solicitud de compra (#FAC-COM-2026-0004)', 'Stock: 1', 'Nueva orden (+1)', 1, '2026-10-29 17:04:20'),
(216, 'compras', 21, 'Estado', 'PENDIENTE', 'CANCELADO (Orden #FAC-COM-2026-0004) | Motivo: El proveedor no trajo en tiempo y forma el producto', 1, '2026-10-29 17:05:06'),
(217, 'productos', 19, 'Ingreso de nuevo producto', NULL, 'Nombre: Asad Lattafa | SKU: LATT-ASD-100ML | Descripción: Su olor es cálido, especiado y seductor. | Precio venta: C$ 150.00 | Stock actual: 0 | Stock mínimo: 5 | Stock máximo: 10 | Categoría: Perfumería Fina | Imagen: producto_1793295092_6ae382f45cb0a.webp | Estado: Activo', 1, '2026-10-29 17:31:32'),
(218, 'productos', 19, 'Imagen_Url', 'producto_1793295092_6ae382f45cb0a.webp', 'producto_1793295168_6ae38340df5ad.avif', 1, '2026-10-29 17:32:48'),
(219, 'productos', 19, 'Estado', 'Activo', 'Inactivo', 1, '2026-10-29 17:33:32'),
(220, 'productos', 19, 'Estado', 'Inactivo', 'Activo', 1, '2026-10-29 17:33:58'),
(221, 'productos', 19, 'Imagen', 'producto_1793295168_6ae38340df5ad.avif', 'producto_1793295969_6ae3866195118.webp', 1, '2026-10-29 17:46:09'),
(222, 'ventas', 14, 'CREACIÓN', NULL, 'Venta FAC-VEN-2026-0001 | Total: $145.00', 1, '2026-10-29 21:17:37'),
(223, 'cajas', 8, 'APERTURA', NULL, 'Apertura de Turno #8 con Base $397.33', 1, '2026-10-29 21:56:54'),
(224, 'ventas', 15, 'Venta exitosa', NULL, 'Productos: Born In Roma For Him Eau De Toilette Spray 100 Ml, 60 ml | Factura: FAC-VEN-2026-0002 | Total: $235.00', 1, '2026-10-29 22:16:56'),
(225, 'cajas', 8, 'RETIRO CAJA', NULL, 'RETIRO CAJA ($200.00): Se entrego dinero para Compras de materiales', 1, '2026-10-29 22:19:00'),
(226, 'cajas', 8, 'CIERRE', NULL, 'Cierre Turno #8 | Esperado: $432.33 | Real: $432.33 | Dif: $0.00', 1, '2026-10-29 22:22:53'),
(227, 'ventas', 14, 'Venta anulada', 'COMPLETADO', 'Productos: Dior Sauvage | Factura anulada: FAC-VEN-2026-0001 | Total: $145.00', 1, '2026-10-30 20:09:58'),
(228, 'promociones', 4, 'Creación de Promoción', NULL, 'Oferta: Mes del terror | Perfume: Asad Lattafa | Descuento: 20% | Vigencia: 31/10/2026 al 02/11/2026 | Estado: ACTIVA', 1, '2026-10-31 20:46:40'),
(229, 'promociones', 4, 'Edición de Promoción', 'Oferta: Mes del terror | Perfume: Asad Lattafa | Descuento: 20% | Vigencia: 31/10/2026 al 02/11/2026', 'Oferta: Mes del terror | Perfume: Asad Lattafa | Descuento: 20% | Vigencia: 31/10/2026 al 03/11/2026', 1, '2026-10-31 20:48:36'),
(230, 'promociones', 3, 'Promoción Pausada', 'ACTIVA', 'PAUSADA', 1, '2026-10-31 20:49:29'),
(231, 'promociones', 3, 'Promoción Activada', 'PAUSADA', 'ACTIVA', 1, '2026-10-31 20:49:45'),
(232, 'cajas', 9, 'APERTURA', NULL, 'Apertura de Turno #9 con Base $0.00', 1, '2026-10-31 21:09:47'),
(233, 'ventas', 16, 'Venta exitosa', NULL, 'Productos: Eau De Parfum Born In Roma Purple Melancholia 50 Ml | Factura: FAC-VEN-2026-0003 | Total: $80.75', 1, '2026-10-31 21:26:29'),
(234, 'ventas', 17, 'Venta exitosa', NULL, 'Productos: Eau De Parfum Born In Roma Purple Melancholia 50 Ml | Factura: FAC-VEN-2026-0004 | Total: $80.75', 1, '2026-10-31 21:26:29'),
(235, 'promociones', 5, 'Creación de Promoción', NULL, 'Oferta: Mes del terror | Perfume: Dior Sauvage | Descuento: 20% | Vigencia: 31/10/2026 al 06/11/2026 | Estado: ACTIVA', 1, '2026-10-31 21:35:33'),
(236, 'ventas', 18, 'Venta exitosa', NULL, 'Productos: Dior Sauvage | Factura: FAC-VEN-2026-0005 | Total: $232.00', 1, '2026-10-31 21:36:09'),
(237, 'cajas', 9, 'CIERRE', NULL, 'Cierre Turno #9 | Esperado: $393.50 | Real: $393.49 | Dif: $-0.01', 1, '2026-10-31 22:38:47'),
(238, 'compras', 22, 'status', 'NUEVA_ORDEN', 'RECIBIDO', 1, '2026-10-23 02:16:09'),
(239, 'compras', 23, 'status', 'NUEVA_ORDEN', 'RECIBIDO', 1, '2026-10-27 02:16:09'),
(240, 'compras', 24, 'status', 'NUEVA_ORDEN', 'RECIBIDO', 1, '2026-10-29 02:16:10'),
(241, 'compras', 25, 'status', 'NUEVA_ORDEN', 'RECIBIDO', 1, '2026-10-31 02:16:10'),
(242, 'compras', 26, 'status', 'NUEVA_ORDEN', 'PENDIENTE', 1, '2026-11-03 02:16:11'),
(243, 'compras', 27, 'status', 'NUEVA_ORDEN', 'PENDIENTE', 1, '2026-11-02 02:16:11'),
(244, 'categorias', 20, 'Ingreso de nueva categoría', NULL, 'Nombre: Prueba 500 | Descripción: Prueba500', 1, '2026-11-04 20:50:20'),
(245, 'categorias', 20, 'categoría dada de baja', 'Activo', 'Inactivo', 1, '2026-11-04 20:50:43'),
(246, 'configuracion_web', 1, 'Identidad Web', 'Nombre: Perfumería Garagon', 'Nombre: Perfumería | Slogan: Haute Parfumerie & Fragancias Exclusivas | Logo: logo_sin _fondo.png', 1, '2026-11-04 23:58:46'),
(247, 'configuracion_web', 1, 'Identidad Web', 'Nombre: Perfumería', 'Nombre: Perfumería Garagon | Slogan: Haute Parfumerie & Fragancias Exclusivas | Logo: logo_sin _fondo.png', 1, '2026-11-04 23:59:22'),
(248, 'configuracion_web', 1, 'Estilos Visuales Web', 'Color: #d4af37', 'Primario: #e11d48 | Fuente: Cinzel | Tamaño: normal | Tema: dark', 1, '2026-11-05 00:00:14'),
(249, 'configuracion_web', 1, 'Estilos Visuales Web', 'Color: #e11d48', 'Primario: #059669 | Fuente: Cinzel | Tamaño: normal | Tema: dark', 1, '2026-11-05 00:00:27'),
(250, 'configuracion_web', 1, 'Estilos Visuales Web', 'Color: #059669', 'Primario: #d4af37 | Fuente: Cinzel | Tamaño: normal | Tema: dark', 1, '2026-11-05 00:00:37'),
(251, 'configuracion_web', 1, 'Colores y Tipografía Web', 'Tamaño Letra: normalpx', 'Tamaño Letra: 16px', 1, '2026-11-05 17:57:01'),
(252, 'cajas', 10, 'APERTURA', NULL, 'Apertura de Turno #10 con Base $0.00', 19, '2026-11-05 18:46:56'),
(253, 'cajas', 10, 'ENTRADA CAJA', NULL, 'ENTRADA CAJA ($27.29): Para Cambios (C$ 1000.00)', 19, '2026-11-05 18:47:41'),
(254, 'ventas', 19, 'Venta exitosa', NULL, 'Productos: Club de Nuit Sillage Armaf, Qaed Al Fursan Lattafa | Factura: FAC-VEN-2026-0006 | Total: $128.00', 19, '2026-11-05 18:48:28'),
(255, 'cajas', 10, 'CIERRE', NULL, 'Cierre Turno #10 | Esperado: $155.29 | Real: $155.29 | Dif: $0.00', 19, '2026-11-05 19:33:34'),
(256, 'cajas', 11, 'APERTURA', NULL, 'Apertura de Turno #11 con Base $0.00', 19, '2026-11-05 19:42:28'),
(257, 'ventas', 20, 'Venta exitosa', NULL, 'Productos: Afnan 9 PM Pour Homme, Pure Vanilla & Warm Amber Body Mist, Ejaazi Lattafa Eau de Parfum, Acqua di Giò Eau de Toilette Giorgio Armani | Factura: FAC-VEN-2026-0007 | Total: $204.75', 19, '2026-11-05 19:43:14'),
(258, 'cajas', 11, 'CIERRE', NULL, 'Cierre Turno #11 | Esperado: $204.75 | Real: $204.75 | Dif: $0.00', 19, '2026-11-05 20:57:06');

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
(8, 1, 397.33, '2026-10-29 21:56:54', 432.33, 235.00, 0.00, 0.00, 0.00, '2026-10-29 16:22:53', 'CERRADA', 'Apertura de caja, este es el dinero que encontré en caja', '{\"cordobas\":{\"1\":50,\"5\":20,\"10\":30,\"20\":10,\"50\":5,\"100\":8,\"200\":3,\"500\":2,\"1000\":1,\"0.50\":0,\"0.25\":0,\"0.10\":0,\"0.05\":0},\"dolares\":{\"1\":3,\"2\":1,\"5\":5,\"10\":5,\"20\":0,\"50\":0,\"100\":2,\"1.00\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0,\"0.05\":0,\"0.01\":0},\"subtotal_nio\":4300,\"subtotal_usd\":280,\"total_consolidado_usd\":397.3260572987722}', 'Termino mi turno deje el dinero contado y arqueado', '{\"cordobas\":{\"1\":0,\"5\":3,\"10\":50,\"20\":60,\"50\":20,\"100\":20,\"200\":4,\"500\":2,\"1000\":2,\"0.50\":0,\"0.25\":0,\"0.10\":0,\"0.05\":0},\"dolares\":{\"1\":0,\"2\":0,\"5\":0,\"10\":0,\"20\":0,\"50\":0,\"100\":2,\"1.00\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0,\"0.05\":0,\"0.01\":0},\"subtotal_nio\":8515,\"subtotal_usd\":200,\"total_real_usd\":432.3328785811733,\"diferencia\":0.002878581173376915}'),
(9, 1, 0.00, '2026-10-31 21:09:47', 393.49, 393.50, 0.00, 0.00, -0.01, '2026-10-31 16:38:47', 'CERRADA', 'Fondo fijo asignado para cambio', '{\"cordobas\":{\"1\":0,\"5\":0,\"10\":0,\"20\":0,\"50\":0,\"100\":0,\"200\":0,\"500\":0,\"1000\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0,\"0.05\":0},\"dolares\":{\"1\":0,\"2\":0,\"5\":0,\"10\":0,\"20\":0,\"50\":0,\"100\":0,\"1.00\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0,\"0.05\":0,\"0.01\":0},\"subtotal_nio\":0,\"subtotal_usd\":0,\"total_consolidado_usd\":0}', '', '{\"cordobas\":{\"1\":3,\"5\":1,\"10\":1,\"20\":0,\"50\":0,\"100\":0,\"200\":0,\"500\":0,\"1000\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0,\"0.05\":0},\"dolares\":{\"1\":1,\"2\":1,\"5\":0,\"10\":0,\"20\":2,\"50\":1,\"100\":3,\"1.00\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0,\"0.05\":0,\"0.01\":0},\"subtotal_nio\":18,\"subtotal_usd\":393,\"total_real_usd\":393.4911323328786,\"diferencia\":-0.008867667121421619}'),
(10, 19, 0.00, '2026-11-05 18:46:56', 155.29, 128.00, 0.00, 0.00, 0.00, '2026-11-05 13:33:34', 'CERRADA', 'Fondo fijo asignado para cambio', '{\"cordobas\":{\"1\":0,\"5\":0,\"10\":0,\"20\":0,\"50\":0,\"100\":0,\"200\":0,\"500\":0,\"1000\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0,\"0.05\":0},\"dolares\":{\"1\":0,\"2\":0,\"5\":0,\"10\":0,\"20\":0,\"50\":0,\"100\":0,\"1.00\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0,\"0.05\":0,\"0.01\":0},\"subtotal_nio\":0,\"subtotal_usd\":0,\"total_consolidado_usd\":0}', '', '{\"cordobas\":{\"1\":1,\"5\":1,\"10\":2,\"20\":0,\"50\":0,\"100\":0,\"200\":0,\"500\":2,\"1000\":1,\"0.50\":0,\"0.25\":0,\"0.10\":3,\"0.05\":0},\"dolares\":{\"1\":0,\"2\":0,\"5\":0,\"10\":0,\"20\":0,\"50\":0,\"100\":1,\"1.00\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0,\"0.05\":0,\"0.01\":0},\"subtotal_nio\":2026.3,\"subtotal_usd\":100,\"total_real_usd\":155.28785811732607,\"diferencia\":-0.0021418826739250107}'),
(11, 19, 0.00, '2026-11-05 19:42:28', 204.75, 204.75, 0.00, 0.00, 0.00, '2026-11-05 14:57:06', 'CERRADA', 'Fondo fijo asignado para cambio', '{\"cordobas\":{\"1\":0,\"5\":0,\"10\":0,\"20\":0,\"50\":0,\"100\":0,\"200\":0,\"500\":0,\"1000\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0,\"0.05\":0},\"dolares\":{\"1\":0,\"2\":0,\"5\":0,\"10\":0,\"20\":0,\"50\":0,\"100\":0,\"1.00\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0,\"0.05\":0,\"0.01\":0},\"subtotal_nio\":0,\"subtotal_usd\":0,\"total_consolidado_usd\":0}', '', '{\"cordobas\":{\"1\":4,\"5\":0,\"10\":0,\"20\":1,\"50\":1,\"100\":1,\"200\":0,\"500\":0,\"1000\":0,\"0.50\":0,\"0.25\":0,\"0.10\":1,\"0.05\":0},\"dolares\":{\"1\":0,\"2\":0,\"5\":0,\"10\":0,\"20\":0,\"50\":0,\"100\":2,\"1.00\":0,\"0.50\":0,\"0.25\":0,\"0.10\":0,\"0.05\":0,\"0.01\":0},\"subtotal_nio\":174.1,\"subtotal_usd\":200,\"total_real_usd\":204.75,\"total_real_nio\":7504.1,\"diferencia_usd\":0,\"diferencia_nio\":0,\"diferencia\":0}');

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
(1, 'Perfumería Fina', 'Fragancias y alta perfumería', 1),
(13, 'Perfumería Masculina de Diseñador', 'Fragancias selectas para caballeros de las casas de alta costura más prestigiosas del mundo.', 1),
(14, 'Perfumería Femenina de Lujo', 'Esencias florales, frutales y amaderadas diseñadas para la mujer sofisticada y moderna.', 1),
(15, 'Perfumería Árabe & Oriental (Niche)', 'Ouds, ámbar, especias dulces y acordes ahumados provenientes de las casas de Dubái y Oriente Medio.', 1),
(16, 'Fragancias Unisex Exclusivas', 'Creaciones olfativas versátiles de alta perfumería diseñadas sin género para todo momento.', 1),
(17, 'Elixires & Extractos de Perfume', 'Máxima concentración de fijación, aceites puros y proyección duradera de hasta 24 horas.', 1),
(18, 'Sets & Estuches de Obsequio', 'Cajas de lujo con frascos completos, travel sprays y lociones corporales para ocasiones especiales.', 1),
(19, 'Body Mists & Colección Ligera', 'Brumas perfumadas refrescantes de rápida absorción para el uso cotidiano y clima tropical.', 1),
(20, 'prueba 500', 'prueba500', 0);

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
(1, 'Cliente General', 'N/A', 'N/A', NULL, 'Venta en Mostrador', 1, '2026-10-13 18:51:53');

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
  `notas` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `compras`
--

INSERT INTO `compras` (`id`, `numero_orden`, `numero_factura_proveedor`, `usuario_id`, `proveedor_id`, `fecha`, `fecha_en_camino`, `fecha_entrega`, `fecha_cancelacion`, `proveedor`, `status`, `total`, `notas`) VALUES
(18, 'FAC-COM-2026-0001', '12354-896', 1, 1, '2026-10-28 20:37:01', NULL, '2026-10-28 15:05:06', NULL, NULL, 'RECIBIDO', 135.00, 'EL proveedor entrego el perfume en buen estado'),
(19, 'FAC-COM-2026-0002', '32659-8484', 1, 1, '2026-10-28 21:45:06', NULL, '2026-10-29 10:22:01', NULL, NULL, 'RECIBIDO', 665.00, 'los productos llegaron en tipo y forma'),
(20, 'FAC-COM-2026-0003', '9836-1245', 1, 1, '2026-10-29 16:58:41', NULL, '2026-10-29 10:59:24', NULL, NULL, 'RECIBIDO', 145.00, 'compra finalizada'),
(21, 'FAC-COM-2026-0004', NULL, 1, 1, '2026-10-29 17:04:19', NULL, NULL, '2026-10-29 11:05:06', NULL, 'CANCELADO', 135.00, 'El proveedor no trajo en tiempo y forma el producto'),
(22, 'OC-2026-0022', 'FAC-DUB-2026-99182', 1, 19, '2026-10-23 02:16:09', NULL, '2026-10-29 20:16:09', NULL, 'Dubai Luxury Fragrance House Trading', 'RECIBIDO', 3910.00, 'Pedido contenedor marítimo express. Lote sellado con batch code verificado en origen.'),
(23, 'OC-2026-0023', 'FAC-PUIG-2026-4401', 1, 23, '2026-10-27 02:16:09', NULL, '2026-10-31 20:16:09', NULL, 'Puig Prestige Fragrances Latam', 'RECIBIDO', 3852.00, 'Reposición de stock para alta demanda de temporada. Carolina Herrera y Paco Rabanne.'),
(24, 'OC-2026-0024', 'FAC-LOR-2026-0819', 1, 21, '2026-10-29 02:16:10', NULL, '2026-11-01 20:16:10', NULL, 'L\'Oréal Luxe Distribution Latam', 'RECIBIDO', 5674.00, 'Suministro oficial de YSL, Giorgio Armani y Lancôme con material promocional POP.'),
(25, 'OC-2026-0025', 'FAC-MIA-2026-7731', 1, 18, '2026-10-31 02:16:10', NULL, '2026-11-02 20:16:10', NULL, 'Fragrance Global Logistics Miami LLC', 'RECIBIDO', 6760.00, 'Carga aérea consolidada vía DHL Global Forwarding. Marcas Niche exclusivas.'),
(26, 'OC-2026-0026', 'FAC-DUB-2026-10492', 1, 19, '2026-11-03 02:16:11', NULL, NULL, NULL, 'Dubai Luxury Fragrance House Trading', 'PENDIENTE', 2270.00, 'Carga en tránsito aduanero aeropuerto MGA. Pendiente de recepción física en bodega.'),
(27, 'OC-2026-0027', 'FAC-COTY-2026-5520', 1, 22, '2026-11-02 02:16:11', NULL, NULL, NULL, 'Coty Luxury Brands Central America', 'PENDIENTE', 1120.00, 'Orden de compra confirmada por proveedor. Factura proforma aprobada.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion_web`
--

CREATE TABLE `configuracion_web` (
  `id` int(11) NOT NULL,
  `modo_bestsellers` enum('manual','automatico') NOT NULL DEFAULT 'manual',
  `minimo_ventas_bestseller` int(11) NOT NULL DEFAULT 3,
  `nombre_tienda` varchar(150) NOT NULL DEFAULT 'Perfumería Garagon',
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
  `color_texto` varchar(30) NOT NULL DEFAULT '#f4f4f5'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `configuracion_web`
--

INSERT INTO `configuracion_web` (`id`, `modo_bestsellers`, `minimo_ventas_bestseller`, `nombre_tienda`, `slogan`, `logo_url`, `color_primario`, `color_secundario`, `fuente_titulos`, `tamano_letra`, `tema_predeterminado`, `categorias_ocultas`, `productos_ocultos`, `color_fondo`, `color_cards`, `color_texto`) VALUES
(1, 'manual', 3, 'Perfumería Garagon', 'Haute Parfumerie & Fragancias Exclusivas', 'assets/img/logo_sin _fondo.png', '#d4af37', '#e11d48', 'Cinzel', '16', 'dark', NULL, NULL, '#0b0910', '#15121e', '#f4f4f5');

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
  `precio_costo` decimal(12,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalle_compras`
--

INSERT INTO `detalle_compras` (`id`, `compra_id`, `producto_id`, `variante_id`, `cantidad`, `precio_costo`) VALUES
(1, 18, 18, NULL, 1, 135.00),
(2, 19, 18, 7, 5, 95.00),
(3, 19, 18, 6, 2, 95.00),
(4, 20, 1, NULL, 1, 145.00),
(5, 21, 18, NULL, 1, 135.00),
(6, 22, 20, NULL, 20, 32.00),
(7, 22, 21, NULL, 15, 52.00),
(8, 22, 27, NULL, 25, 26.00),
(9, 22, 35, NULL, 20, 41.00),
(10, 22, 52, NULL, 10, 102.00),
(11, 23, 22, NULL, 12, 78.00),
(12, 23, 33, NULL, 12, 85.00),
(13, 23, 34, NULL, 15, 72.00),
(14, 23, 42, NULL, 12, 68.00),
(15, 24, 24, NULL, 18, 72.00),
(16, 24, 31, NULL, 15, 82.00),
(17, 24, 41, NULL, 15, 76.00),
(18, 24, 45, NULL, 12, 88.00),
(19, 24, 64, NULL, 14, 68.00),
(20, 25, 25, NULL, 10, 98.00),
(21, 25, 26, NULL, 6, 210.00),
(22, 25, 29, NULL, 8, 165.00),
(23, 25, 30, NULL, 5, 240.00),
(24, 25, 48, NULL, 8, 130.00),
(25, 25, 50, NULL, 6, 160.00),
(26, 26, 28, NULL, 15, 28.00),
(27, 26, 36, NULL, 15, 25.00),
(28, 26, 37, NULL, 20, 22.00),
(29, 26, 56, NULL, 15, 31.00),
(30, 26, 62, NULL, 15, 38.00),
(31, 27, 65, NULL, 10, 82.00),
(32, 27, 66, NULL, 25, 12.00);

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
  `precio_venta_final` decimal(12,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalle_ventas`
--

INSERT INTO `detalle_ventas` (`id`, `venta_id`, `producto_id`, `variante_id`, `cantidad`, `precio_venta_final`) VALUES
(1, 14, 1, NULL, 1, 145.00),
(2, 15, 18, NULL, 1, 135.00),
(3, 15, 1, NULL, 1, 100.00),
(4, 16, 18, 6, 1, 80.75),
(5, 17, 18, 6, 1, 80.75),
(6, 18, 1, NULL, 2, 116.00),
(7, 19, 60, NULL, 1, 52.00),
(8, 19, 37, NULL, 2, 38.00),
(9, 20, 27, NULL, 1, 36.00),
(10, 20, 66, NULL, 1, 21.25),
(11, 20, 57, NULL, 1, 35.00),
(12, 20, 24, NULL, 1, 112.50);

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

--
-- Volcado de datos para la tabla `movimientos_caja`
--

INSERT INTO `movimientos_caja` (`id`, `caja_id`, `usuario_id`, `tipo`, `monto`, `concepto`, `fecha`) VALUES
(1, 8, 1, 'EGRESO', 200.00, 'Se entrego dinero para Compras de materiales', '2026-10-29 16:19:00'),
(2, 10, 19, 'INGRESO', 27.29, 'Para Cambios (C$ 1000.00)', '2026-11-05 12:47:41');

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

--
-- Volcado de datos para la tabla `movimientos_productos`
--

INSERT INTO `movimientos_productos` (`id`, `producto_id`, `usuario_id`, `tipo_movimiento`, `cantidad_cambio`, `notas`, `fecha`) VALUES
(1, 18, 1, 'COMPRA', 1, 'Entrada por compra orden: FAC-COM-2026-0001 (Fac: 12354-896) | EL proveedor entrego el perfume en buen estado', '2026-10-28 21:05:05'),
(2, 18, 1, 'COMPRA', 5, 'Entrada por compra orden: FAC-COM-2026-0002 (Variante: Eau De Toilette Born In Roma Coral Fantasy En Aerosol De 50 Ml | Fac: 32659-8484) | los productos llegaron en tipo y forma', '2026-10-29 16:22:01'),
(3, 18, 1, 'COMPRA', 2, 'Entrada por compra orden: FAC-COM-2026-0002 (Variante: Eau De Parfum Born In Roma Purple Melancholia 50 Ml | Fac: 32659-8484) | los productos llegaron en tipo y forma', '2026-10-29 16:22:01'),
(4, 1, 1, 'COMPRA', 1, 'Entrada por compra orden: FAC-COM-2026-0003 (Fac: 9836-1245) | compra finalizada', '2026-10-29 16:59:24'),
(5, 1, 1, 'VENTA', -1, 'Salida por Venta POS: FAC-VEN-2026-0001', '2026-10-29 21:17:37'),
(6, 18, 1, 'VENTA', -1, 'Salida por Venta POS: FAC-VEN-2026-0002', '2026-10-29 22:16:56'),
(7, 1, 1, 'VENTA', -1, 'Salida por Venta POS (Variante #1): FAC-VEN-2026-0002', '2026-10-29 22:16:56'),
(8, 1, 1, '', 1, 'Reingreso por Anulación de Factura: FAC-VEN-2026-0001', '2026-10-30 20:09:58'),
(9, 18, 1, 'VENTA', -1, 'Salida por Venta POS (Variante #6): FAC-VEN-2026-0003', '2026-10-31 21:26:28'),
(10, 18, 1, 'VENTA', -1, 'Salida por Venta POS (Variante #6): FAC-VEN-2026-0004', '2026-10-31 21:26:29'),
(11, 1, 1, 'VENTA', -2, 'Salida por Venta POS: FAC-VEN-2026-0005', '2026-10-31 21:36:09'),
(12, 20, 1, 'COMPRA', 20, 'Ingreso por Orden de Compra OC-2026-0022 (Factura: FAC-DUB-2026-99182)', '2026-10-30 02:16:09'),
(13, 21, 1, 'COMPRA', 15, 'Ingreso por Orden de Compra OC-2026-0022 (Factura: FAC-DUB-2026-99182)', '2026-10-30 02:16:09'),
(14, 27, 1, 'COMPRA', 25, 'Ingreso por Orden de Compra OC-2026-0022 (Factura: FAC-DUB-2026-99182)', '2026-10-30 02:16:09'),
(15, 35, 1, 'COMPRA', 20, 'Ingreso por Orden de Compra OC-2026-0022 (Factura: FAC-DUB-2026-99182)', '2026-10-30 02:16:09'),
(16, 52, 1, 'COMPRA', 10, 'Ingreso por Orden de Compra OC-2026-0022 (Factura: FAC-DUB-2026-99182)', '2026-10-30 02:16:09'),
(17, 22, 1, 'COMPRA', 12, 'Ingreso por Orden de Compra OC-2026-0023 (Factura: FAC-PUIG-2026-4401)', '2026-11-01 02:16:09'),
(18, 33, 1, 'COMPRA', 12, 'Ingreso por Orden de Compra OC-2026-0023 (Factura: FAC-PUIG-2026-4401)', '2026-11-01 02:16:09'),
(19, 34, 1, 'COMPRA', 15, 'Ingreso por Orden de Compra OC-2026-0023 (Factura: FAC-PUIG-2026-4401)', '2026-11-01 02:16:09'),
(20, 42, 1, 'COMPRA', 12, 'Ingreso por Orden de Compra OC-2026-0023 (Factura: FAC-PUIG-2026-4401)', '2026-11-01 02:16:09'),
(21, 24, 1, 'COMPRA', 18, 'Ingreso por Orden de Compra OC-2026-0024 (Factura: FAC-LOR-2026-0819)', '2026-11-02 02:16:10'),
(22, 31, 1, 'COMPRA', 15, 'Ingreso por Orden de Compra OC-2026-0024 (Factura: FAC-LOR-2026-0819)', '2026-11-02 02:16:10'),
(23, 41, 1, 'COMPRA', 15, 'Ingreso por Orden de Compra OC-2026-0024 (Factura: FAC-LOR-2026-0819)', '2026-11-02 02:16:10'),
(24, 45, 1, 'COMPRA', 12, 'Ingreso por Orden de Compra OC-2026-0024 (Factura: FAC-LOR-2026-0819)', '2026-11-02 02:16:10'),
(25, 64, 1, 'COMPRA', 14, 'Ingreso por Orden de Compra OC-2026-0024 (Factura: FAC-LOR-2026-0819)', '2026-11-02 02:16:10'),
(26, 25, 1, 'COMPRA', 10, 'Ingreso por Orden de Compra OC-2026-0025 (Factura: FAC-MIA-2026-7731)', '2026-11-03 02:16:10'),
(27, 26, 1, 'COMPRA', 6, 'Ingreso por Orden de Compra OC-2026-0025 (Factura: FAC-MIA-2026-7731)', '2026-11-03 02:16:10'),
(28, 29, 1, 'COMPRA', 8, 'Ingreso por Orden de Compra OC-2026-0025 (Factura: FAC-MIA-2026-7731)', '2026-11-03 02:16:10'),
(29, 30, 1, 'COMPRA', 5, 'Ingreso por Orden de Compra OC-2026-0025 (Factura: FAC-MIA-2026-7731)', '2026-11-03 02:16:10'),
(30, 48, 1, 'COMPRA', 8, 'Ingreso por Orden de Compra OC-2026-0025 (Factura: FAC-MIA-2026-7731)', '2026-11-03 02:16:10'),
(31, 50, 1, 'COMPRA', 6, 'Ingreso por Orden de Compra OC-2026-0025 (Factura: FAC-MIA-2026-7731)', '2026-11-03 02:16:10'),
(32, 60, 19, 'VENTA', -1, 'Salida por Venta POS: FAC-VEN-2026-0006', '2026-11-05 18:48:28'),
(33, 37, 19, 'VENTA', -2, 'Salida por Venta POS: FAC-VEN-2026-0006', '2026-11-05 18:48:28'),
(34, 27, 19, 'VENTA', -1, 'Salida por Venta POS: FAC-VEN-2026-0007', '2026-11-05 19:43:14'),
(35, 66, 19, 'VENTA', -1, 'Salida por Venta POS: FAC-VEN-2026-0007', '2026-11-05 19:43:14'),
(36, 57, 19, 'VENTA', -1, 'Salida por Venta POS: FAC-VEN-2026-0007', '2026-11-05 19:43:14'),
(37, 24, 19, 'VENTA', -1, 'Salida por Venta POS: FAC-VEN-2026-0007', '2026-11-05 19:43:14');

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

INSERT INTO `productos` (`id`, `sku`, `nombre`, `descripcion`, `precio_venta`, `stock_actual`, `stock_minimo`, `stock_maximo`, `imagen_url`, `categoria_id`, `proveedor_id`, `activo`, `destacado_nuevo`, `destacado_bestseller`, `ocultar_bestseller_auto`) VALUES
(1, 'DIOR-SAU', 'Dior Sauvage', 'Fragancia fresca y noble con notas de bergamota.', 145.00, 19, 2, 50, 'uploads/productos/producto_1792626249_6ad94e49e36f7.jpg', 1, 1, 1, 0, 0, 0),
(2, 'LAT-KHA', 'Lattafa Khamrah', 'Gourmand viral con canela, nuez moscada y dátiles.', 65.00, 15, 5, 30, NULL, 1, 1, 1, 0, 0, 0),
(3, 'LAT-YAR', 'Lattafa Yara', 'Aroma rosado, dulce, tropical y avainillado.', 45.00, 25, 5, 50, NULL, 1, 1, 1, 0, 0, 0),
(18, 'VAL-BIR-100ML', 'Born In Roma For Him Eau De Toilette Spray 100 Ml', 'El perfume que redefine la elegancia moderna.', 135.00, 0, 2, 20, 'uploads/productos/producto_1792783345_6adbb3f13007c.webp', 1, 1, 1, 0, 0, 0),
(19, 'LATT-ASD-100ML', 'Asad Lattafa', 'Su olor es cálido, especiado y seductor.', 150.00, 0, 5, 10, 'uploads/productos/producto_1793295969_6ae3866195118.webp', 1, NULL, 1, 0, 0, 0),
(20, 'ARM-CDN-IM', 'Club de Nuit Intense Man Armaf', 'Apertura cítrica radiante de limón, piña y bergamota con un corazón ahumado de abedul y jazmín. Base de almizcle, ámbar gris y pachulí. Considerado la mejor alternativa a fragancias nicho ahumadas de lujo.', 55.00, 24, 4, 50, 'uploads/productos/Armaf - Club de Nuit Intense Man (Eau de Parfum).png', 13, 19, 1, 0, 1, 0),
(21, 'ALH-AOG-120', 'Amber Oud Gold Edition Al Haramain', 'Explosión afrutada tropical y gourmand con melón dulce, piña, notas dulces ambaradas y una base cremosa de vainilla y almizcle blanco. Estela monumental que supera las 14 horas de duración.', 85.00, 18, 3, 40, 'uploads/productos/Al Haramain - Amber Oud Gold Edition (Eau de Parfum).png', 15, 19, 1, 0, 1, 0),
(22, 'CH-GG-EDP', 'Good Girl Eau de Parfum Carolina Herrera', 'Dualidad femenina irresistible: la luminosidad del nardo y el jazmín sambac combinada con la misteriosa oscuridad del haba tonka tostada, cacao fino, café y almendras dulces.', 135.00, 16, 3, 35, 'uploads/productos/Carolina Herrera - Good Girl (Eau de Parfum).png', 14, 23, 1, 0, 1, 0),
(23, 'DIOR-MISS-EDP', 'Miss Dior Eau de Parfum', 'Un ramillete floral multicolor y efervescente con rosa centifolia de Grasse, lirio de los valles fresco, peonía noble y un delicado lecho de maderas nobles y almizcle aterciopelado.', 145.00, 14, 2, 30, 'uploads/productos/Dior - Miss Dior (Eau de Parfum).png', 14, 18, 1, 1, 0, 0),
(24, 'GA-ADG-EDT', 'Acqua di Giò Eau de Toilette Giorgio Armani', 'El icono indiscutible de la frescura marina mediterránea. Notas acuáticas cristalinas, mandarina verde, romero fresco y maderas de cedro y pachulí de Indonesia.', 125.00, 21, 5, 60, 'uploads/productos/Giorgio Armani - Acqua di Giò (Eau de Toilette).png', 13, 21, 1, 0, 1, 0),
(25, 'CHAN-BDC-EDP', 'Bleu de Chanel Eau de Parfum', 'Tributo a la libertad masculina con acorde amaderado aromático cautivador. Salida de pomelo y menta fresca sobre un fondo cálido de sándalo de Nueva Caledonia y ámbar seco.', 165.00, 15, 3, 30, 'uploads/productos/producto_1779220991_6a0cc1ffb4631.jpg', 13, 18, 1, 0, 1, 0),
(26, 'MFK-BR540-EDP', 'Baccarat Rouge 540 Maison Francis Kurkdjian', 'Obra maestra de la perfumería nicho contemporánea. Salida aérea de jazmín y azafrán resplandeciente, corazón de cedro y fondo mineral de ámbar gris que deja una estela opulenta e inconfundible.', 340.00, 8, 2, 15, 'uploads/productos/producto_1779221048_6a0cc238d6df7.jpg', 17, 18, 1, 0, 1, 0),
(27, 'AFN-9PM-EDP', 'Afnan 9 PM Pour Homme', 'Fragancia nocturna y fiestera por excelencia. Manzana verde jugosa, bergamota, canela especiada, lavanda dulce y una base cálida de vainilla gourmand, haba tonka y cedro.', 45.00, 29, 5, 60, 'uploads/productos/producto_1779221420_6a0cc3ac6af78.jpeg', 15, 19, 1, 0, 1, 0),
(28, 'LAT-OFG-EDP', 'Bade\'e Al Oud Oud for Glory Lattafa', 'Perfil místico y suntuoso de oud ahumado con toques de azafrán, nuez moscada, lavanda aromática y pachulí oscuro. Presentado en frasco negro mate con detalles dorados arabescos.', 48.00, 20, 4, 40, 'uploads/productos/producto_1779221433_6a0cc3b98a40b.png', 15, 19, 1, 1, 0, 0),
(29, 'TF-TV-EDP', 'Tom Ford Tobacco Vanille', 'Opulento, cálido e icónico club de caballeros inglés. Hojas de tabaco aromático, especias orientales, vainilla cremosa, cacao, flor del tabaco y maderas dulces.', 260.00, 9, 2, 20, 'uploads/productos/producto_1779221594_6a0cc45a86213.png', 17, 18, 1, 0, 1, 0),
(30, 'CREED-AVT-EDP', 'Creed Aventus Millésime', 'La fragancia más admirada de la casa real Creed. Piña jugosa, grosellas negras, manzana gala, corazón floral de abedul de Luisiana y un fondo distintivo de musgo de roble y ámbar gris.', 380.00, 7, 2, 15, 'uploads/productos/producto_1779221628_6a0cc47ceaa02.jpeg', 13, 18, 1, 0, 1, 0),
(31, 'YSL-Y-EDP', 'Y Eau de Parfum Yves Saint Laurent', 'Contraste audaz entre acordes limpios y maderas profundas. Manzana crujiente, jengibre picante, salvia aromática de Provenza y maderas de ámbar y haba tonka.', 140.00, 17, 3, 35, 'uploads/productos/producto_1779305417_6a0e0bc9b9248.webp', 13, 21, 1, 0, 1, 0),
(32, 'VER-EF-EDP', 'Versace Eros Flame Eau de Parfum', 'Apasionado y volcánico. Mandarina siciliana madura, pimienta negra de Madagascar, romero silvestre, rosa, maderas nobles y vainilla suave con haba tonka.', 105.00, 19, 4, 40, 'uploads/productos/producto_1779310054_6a0e1de68fde2.jpeg', 13, 20, 1, 1, 0, 0),
(33, 'JPG-LME-PARF', 'Le Male Elixir Jean Paul Gaultier', 'Sensualidad ardiente y adictiva. Menta fresca sobre un corazón de lavanda dorada, haba tonka melosa, benjuí y un fondo licoroso de miel y tabaco cálido.', 145.00, 15, 3, 30, 'uploads/productos/producto_1779407615_6a0f9aff494df.jpg', 17, 23, 1, 0, 1, 0),
(34, 'PR-1MR-PARF', '1 Million Royal Paco Rabanne', 'Declaración de realeza masculina sin complejos. Lavanda enérgica, madera de cedro vibrante, benjuí sensual y acordes ambarados con salida de mandarina chispeante.', 120.00, 18, 3, 35, 'uploads/productos/producto_1780603972_6a21dc442464a.webp', 13, 23, 1, 1, 0, 0),
(35, 'LAT-KQ-EDP', 'Lattafa Khamrah Qahwa', 'Versión refinada del aclamado Khamrah con infusión de café arábica tostado, jengibre, canela, cardamomo, praliné confitado y haba tonka con toques de café moca.', 68.00, 25, 5, 50, 'uploads/productos/producto_1780605165_6a21e0ed2288b.avif', 15, 19, 1, 1, 1, 0),
(36, 'LAT-FAK-EDP', 'Fakhar Black Lattafa', 'Homenaje árabe a la frescura azul masculina de lujo. Manzana, bergamota, lavanda, geranio, bayas de enebro y una base amaderada de vetiver, cedro y haba tonka.', 42.00, 22, 4, 45, 'uploads/productos/producto_1781299561_6a2c796972a9f.webp', 15, 19, 1, 0, 0, 0),
(37, 'LAT-QAF-EDP', 'Qaed Al Fursan Lattafa', 'Piña asada y ahumada al carbón de leña con azafrán, jazmín blanco, abeto balsámico, cedro y ámbar gris. Proyección vibrante y versatilidad inigualable.', 38.00, 26, 5, 50, 'uploads/productos/producto_1781299603_6a2c7993ac730.png', 15, 19, 1, 0, 1, 0),
(38, 'MB-EXP-EDP', 'Montblanc Explorer Eau de Parfum', 'Espíritu aventurero insaciable. Bergamota italiana cítrica, vetiver de Haití ahumado y pachulí exclusivo de la isla de Célebes con maderas de cuero suave.', 95.00, 16, 3, 35, 'uploads/productos/producto_1781817905_6a346231e4868.jfif', 13, 20, 1, 0, 0, 0),
(39, 'DG-LB-INT', 'Light Blue Eau Intense Dolce & Gabbana', 'La frescura del mar Mediterráneo en Capri. Limón luminoso helado, manzana Granny Smith crujiente, jazmín y una dosis seductora de almizcle y maderas de ámbar.', 105.00, 18, 3, 40, 'uploads/productos/producto_1781818204_6a34635c8a1da.jfif', 16, 20, 1, 0, 1, 0),
(40, 'GA-SI-PASS', 'Sì Passione Giorgio Armani', 'Homenaje a la mujer que se atreve a decir sí con pasión. Grosella negra brillante, pera jugosa, pimienta rosa picante, rosa noble, jazmín y cedro aterciopelado.', 138.00, 12, 2, 25, 'uploads/productos/producto_1781989648_6a370110a3710.jpeg', 14, 21, 1, 1, 0, 0),
(41, 'LAN-LVEB-EDP', 'La Vie Est Belle Lancôme', 'Manifiesto universal a la felicidad. La nobleza del iris pallida de Florencia enriquecida con absoluto de jazmín sambac, flor de azahar, praliné fino y pachulí de Bali.', 132.00, 20, 4, 45, 'uploads/productos/producto_1781990933_6a3706156767c.jpg', 14, 21, 1, 0, 1, 0),
(42, 'CH-212VIPB', '212 VIP Black Carolina Herrera', 'Atracción magnética nocturna. Salida explosiva de absenta amarga y anís, corazón refinado de lavanda azul y fondo cálido de almizcle negro y vainilla oscura.', 115.00, 17, 3, 35, 'uploads/productos/producto_1781992601_6a370c99aca58.jpg', 13, 23, 1, 0, 0, 0),
(43, 'PRD-LRO-EDT', 'Prada Luna Rossa Ocean', 'La sofisticación moderna del iris fusionada con un cóctel cítrico brillante de bergamota y vetiver ahumado, realzado con un acorde elegante de haba tonka.', 122.00, 14, 3, 30, 'uploads/productos/producto_1781992721_6a370d117a000.jpg', 13, 21, 1, 1, 0, 0),
(44, 'VR-SB-EXT', 'Spicebomb Extreme Viktor&Rolf', 'Bomba incendiaria de especias y tabaco. Pimienta negra ardiente, comino, azafrán, canela picante, tabaco dulce y vainilla cremosa bourbon.', 135.00, 11, 2, 25, 'uploads/productos/producto_1781992805_6a370d655e7f6.png', 13, 21, 1, 0, 1, 0),
(45, 'YSL-LIB-INT', 'Libre Intense Yves Saint Laurent', 'El rugido de la libertad absoluta. Lavanda francesa floral, flor de azahar de Marruecos sensual, orquídea brillante y un fondo ahumado de vainilla de Madagascar y ámbar gris.', 148.00, 16, 3, 35, 'uploads/productos/producto_1781993381_6a370fa5d79b0.png', 14, 21, 1, 0, 1, 0),
(46, 'NR-MNR-EDP', 'Musc Noir Rose Narciso Rodriguez', 'Sensualidad femenina íntima y radiante. Notas de bergamota fresca, ciruela dulce, el corazón característico de almizcle blanco, nardos luminosos y vainilla oriental.', 130.00, 13, 3, 25, 'uploads/productos/producto_1781993415_6a370fc73782a.jpg', 14, 18, 1, 1, 0, 0),
(47, 'MUG-AG-EDP', 'Alien Goddess Mugler', 'Promesa solar de feminidad divina. Bergamota espumosa, jazmín grandiflorum radiante bañado por el sol, infusión de vainilla bourbon y madera de cachemira envolvente.', 145.00, 14, 3, 30, 'uploads/productos/producto_1781993775_6a37112fee1c4.png', 14, 21, 1, 1, 0, 0),
(48, 'TF-OL-EDP', 'Tom Ford Ombré Leather', 'Paisaje desértico del corazón del oeste americano. Cuero floral negro texturizado, cardamomo especiado, jazmín sambac, pachulí terroso y musgo de roble blanco.', 215.00, 11, 2, 25, 'uploads/productos/producto_1781993998_6a37120e2402c.png', 16, 18, 1, 0, 1, 0),
(49, 'ROJA-ELY-PARF', 'Elysium Parfum Cologne Roja Parfums', 'La cúspide de la perfumería británica ultra lujosa. Toronja, lima, lavanda, tomillo, grosellas negras, enebro, vetiver noble, ámbar gris y cedro.', 295.00, 6, 1, 12, 'uploads/productos/producto_1781994326_6a371356590ab.png', 17, 18, 1, 1, 0, 0),
(50, 'XER-EP-EDP', 'Erba Pura Xerjoff V Collection', 'Cesta mediterránea celestial de naranjas y limones sicilianos con bergamota de Calabria, un corazón de frutas dulces y una base cautivadora de vainilla de Madagascar y ámbar blanco.', 260.00, 8, 2, 18, 'uploads/productos/producto_1781996089_6a371a3960a0a.jpg', 16, 18, 1, 0, 1, 0),
(51, 'PDM-LAY-EDP', 'Layton Parfums de Marly', 'Aristocracia ecuestre francesa. Manzana verde dulce, lavanda aromática, bergamota, jazmín, violeta, pimienta rosa, vainilla bourbon, sándalo y madera de guayaco.', 295.00, 7, 2, 15, 'uploads/productos/producto_1792626249_6ad94e49e36f7.jpg', 17, 18, 1, 0, 1, 0),
(52, 'MAN-RT-EDP', 'Red Tobacco Mancera Paris', 'Potencia y calidez extrema. Canela de Madagascar, oud blanco, azafrán, nuez moscada, manzana verde, pera blanca, hojas de tabaco cubano, ámbar, maderas nobles y vainilla oscura.', 165.00, 14, 3, 30, 'uploads/productos/producto_1792783345_6adbb3f13007c.webp', 17, 19, 1, 0, 1, 0),
(53, 'MON-AT-EDP', 'Arabians Tonka Montale Paris', 'Tributo al noble caballo purasangre árabe. Haba tonka dulce, oud ardiente, azafrán, rosa de Bulgaria, ámbar blanco, azúcar de caña y musgo de roble.', 155.00, 15, 3, 30, 'uploads/productos/producto_1793295092_6ae382f45cb0a.webp', 17, 19, 1, 0, 1, 0),
(54, 'NIS-HAC-EXT', 'Hacivat Extrait de Parfum Nishane', 'Extracto de perfume turco ultra refinado. Piña chispeante, bergamota, pomelo, jazmín blanco, pachulí, cedro y una base duradera de musgo de roble puro.', 275.00, 8, 2, 18, 'uploads/productos/producto_1793295168_6ae38340df5ad.avif', 17, 18, 1, 1, 0, 0),
(55, 'AMU-INT-EDP', 'Interlude Man Amouage (The Blue Beast)', 'La bestia azul de Omán. Incienso de franquincienso, orégano picante, pimienta de Jamaica, bergamota, mirra sagrada, ámbar opulento, cuero negro y madera de agar oud.', 320.00, 5, 1, 12, 'uploads/productos/producto_1793295969_6ae3866195118.webp', 17, 19, 1, 0, 0, 0),
(56, 'LAT-NEB-EDP', 'Nebras Lattafa Eau de Parfum', 'Gourmand dulce con aroma celestial a frutos rojos confitados, mandarina, cacao cremoso, vainilla batida y madera de sándalo oriental.', 52.00, 20, 4, 45, 'uploads/productos/Armaf - Club de Nuit Intense Man (Eau de Parfum).png', 15, 19, 1, 1, 1, 0),
(57, 'LAT-EJA-EDP', 'Ejaazi Lattafa Eau de Parfum', 'Frescura aromática oriental para caballeros activos. Naranja dulce, mirto, cardamomo, lavanda, pachulí, cedro, musgo de roble y vetiver fresco.', 35.00, 24, 5, 50, 'uploads/productos/Al Haramain - Amber Oud Gold Edition (Eau de Parfum).png', 15, 19, 1, 0, 0, 0),
(58, 'FW-BR540-EDP', 'Barakkat Rouge 540 Fragrance World', 'La interpretación más aplaudida de la alta perfumería parisina en formato asequible. Azafrán dorado, jazmín nocturno, madera de cedro y un fondo dulce de ámbar gris.', 39.00, 30, 5, 60, 'uploads/productos/Carolina Herrera - Good Girl (Eau de Parfum).png', 15, 19, 1, 0, 1, 0),
(59, 'AFN-SNOI-EXT', 'Supremacy Not Only Intense Afnan', 'Extracto de perfume bestial con salida frutal de grosellas negras, bergamota y manzana fresca, corazón de musgo de roble terroso y pachulí, y fondo ambarado duradero.', 58.00, 18, 3, 40, 'uploads/productos/Dior - Miss Dior (Eau de Parfum).png', 15, 19, 1, 0, 1, 0),
(60, 'ARM-CDNS-EDP', 'Club de Nuit Sillage Armaf', 'Frescura alpina helada y metálica. Bergamota, grosellas negras, limón, violeta, iris, rosa, sándalo blanco y almizcle puro. Proyección limpia y distinguida.', 52.00, 18, 4, 45, 'uploads/productos/Giorgio Armani - Acqua di Giò (Eau de Toilette).png', 15, 19, 1, 1, 0, 0),
(61, 'LAT-VR-EDP', 'Velvet Rose Lattafa Eau de Parfum', 'Aura romántica y aterciopelada de rosas de Damasco confitadas con toques cítricos, pachulí oriental, almizcle blanco y madera de sándalo.', 42.00, 16, 3, 35, 'uploads/productos/Lattafa - Asad (Eau de Parfum).png', 15, 19, 1, 0, 0, 0),
(62, 'RAS-HAW-EDP', 'Hawas for Him Rasasi', 'Sensación fresca y seductora de notas acuáticas, manzana fresca, bergamota de Italia, canela dulce, cardamomo, ámbar gris y maderas de deriva.', 62.00, 22, 4, 45, 'uploads/productos/Lattafa - Khamrah (Eau de Parfum).png', 15, 19, 1, 0, 1, 0),
(63, 'ALH-LAV-EDP', 'L\'Aventure Al Haramain', 'El espíritu de la conquista masculina. Cítricos efervescentes de limón y bergamota con jazmín, lirio del valle, maderas blancas y una base ahumada de pachulí y almizcle.', 48.00, 20, 4, 40, 'uploads/productos/Lattafa - Yara (Eau de Parfum).png', 15, 19, 1, 0, 0, 0),
(64, 'AZZ-TMW-PARF', 'The Most Wanted Parfum Azzaro', 'Juego de seducción ardiente. Jengibre rojo picante, acorde amaderado incandescente, vainilla bourbon intensa y caramelo tostado.', 118.00, 16, 3, 35, 'uploads/productos/producto_1779220991_6a0cc1ffb4631.jpg', 13, 21, 1, 1, 1, 0),
(65, 'SET-ROYAL-BOX', 'Set Exclusivo Royal Gold Discovery Box', 'Estuche de colección especial para regalo en madera lacada. Incluye 3 travel atomizers recargables de 20ml con fragancias de alta fijación y notas orientales doradas.', 135.00, 12, 2, 25, 'uploads/productos/producto_1779221048_6a0cc238d6df7.jpg', 18, 22, 1, 1, 0, 0),
(66, 'MIST-VAN-AMB', 'Pure Vanilla & Warm Amber Body Mist', 'Bruma corporal perfumada hidratante con extracto de aloe vera y vitamina E. Delicioso aroma a vainilla cálida, ámbar dulce y flores de orquídea.', 25.00, 34, 8, 80, 'uploads/productos/producto_1779221420_6a0cc3ac6af78.jpeg', 19, 22, 1, 0, 0, 0);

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
(1, 18, 6, 3),
(3, 1, NULL, 5),
(4, 20, NULL, 7),
(5, 21, NULL, 6),
(6, 22, NULL, 8),
(7, 24, NULL, 9),
(8, 26, NULL, 10),
(9, 27, NULL, 6),
(10, 28, NULL, 6),
(11, 29, NULL, 8),
(12, 31, NULL, 9),
(13, 32, NULL, 11),
(14, 33, NULL, 7),
(15, 35, NULL, 6),
(16, 36, NULL, 6),
(17, 38, NULL, 9),
(18, 40, NULL, 10),
(19, 41, NULL, 11),
(20, 44, NULL, 7),
(21, 45, NULL, 8),
(22, 47, NULL, 11),
(23, 48, NULL, 10),
(24, 50, NULL, 7),
(25, 51, NULL, 8),
(26, 52, NULL, 6),
(27, 53, NULL, 6),
(28, 55, NULL, 10),
(29, 56, NULL, 6),
(30, 58, NULL, 6),
(31, 59, NULL, 7),
(32, 61, NULL, 9),
(33, 62, NULL, 6),
(34, 64, NULL, 7),
(35, 65, NULL, 10),
(36, 66, NULL, 11);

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
(3, 'Mes del terror', 'PORCENTAJE', 15.00, '2026-10-31 00:00:00', '2026-11-02 23:59:59', 1),
(5, 'Mes del terror', 'PORCENTAJE', 20.00, '2026-10-31 00:00:00', '2026-11-06 23:59:59', 1),
(6, 'Especial Perfumes Árabes -20%', 'PORCENTAJE', 20.00, '2026-11-03 13:16:02', '2026-12-03 13:16:02', 1),
(7, 'Black Friday Preview -25%', 'PORCENTAJE', 25.00, '2026-11-03 13:16:02', '2026-12-03 13:16:02', 1),
(8, 'Descuento Flash VIP -$15', 'MONTO_FIJO', 15.00, '2026-11-03 13:16:03', '2026-12-03 13:16:03', 1),
(9, 'Oferta de Temporada -10%', 'PORCENTAJE', 10.00, '2026-11-03 13:16:03', '2026-12-03 13:16:03', 1),
(10, 'Bono Regalo Parejas -$20', 'MONTO_FIJO', 20.00, '2026-11-03 13:16:03', '2026-12-03 13:16:03', 1),
(11, 'Semana de Lanzamientos -15%', 'PORCENTAJE', 15.00, '2026-11-03 13:16:03', '2026-12-03 13:16:03', 1);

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
(1, 'Proveedor General', 'Sistemas', '+505 8888-8888', 'proveedor@sistema.com', NULL, NULL, NULL, 1),
(18, 'Fragrance Global Logistics Miami LLC', 'Roberto Santander', '+1 (305) 555-8921', 'orders@fragranceglobal-miami.com', 'Doral Logistics Center, Suite 402, Miami, FL 33178, USA', 'Distribuidor mayorista oficial para marcas de diseñador de USA y Europa.', NULL, 1),
(19, 'Dubai Luxury Fragrance House Trading', 'Sheikh Tariq Al-Mansoor', '+971 4 883 2910', 'wholesale@dubaiperfumeshouse.ae', 'Deira Gold & Perfume Souk, Tower 3, Dubai, EAU', 'Proveedor directo de casas de perfumería árabe: Lattafa, Afnan, Armaf y Al Haramain.', NULL, 1),
(20, 'Distribuidora Internacional de Perfumes S.A.', 'Lic. Claudia Morales', '+505 2278 4400', 'ventas@distriperfumes-ni.com', 'Km 4.5 Carretera a Masaya, Edificio Invercasa, Managua, Nicaragua', 'Importador y distribuidor local exclusivo con entrega express y crédito a 30 días.', NULL, 1),
(21, 'L\'Oréal Luxe Distribution Latam', 'Jean-Paul Mercier', '+507 269 8811', 'luxe.orders@loreal-latam.com', 'Zona Libre de Colón, Manzana 14, Bodega 8, Colón, Panamá', 'Representante oficial para Yves Saint Laurent, Giorgio Armani, Lancôme y Ralph Lauren.', NULL, 1),
(22, 'Coty Luxury Brands Central America', 'Valeria Méndez', '+506 2505 1100', 'atencion@coty-luxury.cr', 'Centro Corporativo Plaza Roble, San José, Costa Rica', 'Distribución regional para Calvin Klein, Hugo Boss, Gucci y Burberry.', NULL, 1),
(23, 'Puig Prestige Fragrances Latam', 'Ignacio De la Vega', '+507 302 9940', 'contact@puig-prestige.pa', 'Torre Las Américas, Piso 18, Punta Pacífica, Ciudad de Panamá', 'Franquicia maestra de Carolina Herrera, Paco Rabanne y Jean Paul Gaultier.', NULL, 1);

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
  `sku_variante` varchar(50) DEFAULT NULL COMMENT 'Código único para esta presentación o medida',
  `precio_venta` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stock_actual` int(11) NOT NULL DEFAULT 0,
  `stock_minimo` int(11) DEFAULT 0,
  `stock_maximo` int(11) DEFAULT 0,
  `imagen_url` varchar(500) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `variantes_producto`
--

INSERT INTO `variantes_producto` (`id`, `producto_id`, `nombre_variante`, `color`, `medida`, `sku_variante`, `precio_venta`, `stock_actual`, `stock_minimo`, `stock_maximo`, `imagen_url`, `activo`) VALUES
(1, 1, '60 ml', NULL, NULL, 'DIOR-SAU-60ML', 100.00, 9, 2, 30, NULL, 1),
(2, 1, '100 ml', NULL, NULL, 'DIOR-SAU-100ML', 145.00, 10, 3, 30, NULL, 1),
(3, 2, '100 ml (Presentación única)', NULL, NULL, 'LAT-KHA-100ML', 65.00, 15, 5, 30, NULL, 1),
(4, 3, '50 ml', NULL, NULL, 'LAT-YAR-50ML', 30.00, 10, 2, 20, NULL, 1),
(5, 3, '100 ml', NULL, NULL, 'LAT-YAR-100ML', 45.00, 15, 3, 30, NULL, 1),
(6, 18, 'Eau De Parfum Born In Roma Purple Melancholia 50 Ml', 'Morado', '50ml', 'VAL-BRP-50ML', 95.00, 0, 2, 10, 'uploads/productos/variante_1792783345_6adbb3f144009.webp', 1),
(7, 18, 'Eau De Toilette Born In Roma Coral Fantasy En Aerosol De 50 Ml', 'Anaranjado', '50ml', 'VAL-BRC-50ML', 95.00, 5, 2, 10, 'uploads/productos/variante_1792795313_6adbe2b1c4664.webp', 1),
(8, 20, 'Eau de Toilette 105ml', 'Negro Mate', '105ml', 'ARM-CDN-105ML', 55.00, 14, 2, 30, 'uploads/productos/Armaf - Club de Nuit Intense Man (Eau de Parfum).png', 1),
(9, 20, 'Pure Parfum 150ml', 'Negro Brillante', '150ml', 'ARM-CDN-150ML', 75.00, 10, 2, 30, 'uploads/productos/Armaf - Club de Nuit Intense Man (Eau de Parfum).png', 1),
(10, 21, 'Frasco 60ml', 'Dorado Espejo', '60ml', 'ALH-AOG-60ML', 60.00, 8, 2, 30, 'uploads/productos/Al Haramain - Amber Oud Gold Edition (Eau de Parfum).png', 1),
(11, 21, 'Frasco 120ml', 'Dorado Real', '120ml', 'ALH-AOG-120ML', 85.00, 10, 2, 30, 'uploads/productos/Al Haramain - Amber Oud Gold Edition (Eau de Parfum).png', 1),
(12, 22, 'Presentación 50ml', 'Azul Medianoche', '50ml', 'CH-GG-50ML', 110.00, 6, 2, 30, 'uploads/productos/Carolina Herrera - Good Girl (Eau de Parfum).png', 1),
(13, 22, 'Presentación 80ml', 'Azul Profundo', '80ml', 'CH-GG-80ML', 135.00, 10, 2, 30, 'uploads/productos/Carolina Herrera - Good Girl (Eau de Parfum).png', 1),
(14, 23, 'Frasco 50ml', 'Rosa Cristal', '50ml', 'DIOR-MISS-50ML', 115.00, 6, 2, 30, 'uploads/productos/Dior - Miss Dior (Eau de Parfum).png', 1),
(15, 23, 'Frasco 100ml', 'Rosa Pastel', '100ml', 'DIOR-MISS-100ML', 145.00, 8, 2, 30, 'uploads/productos/Dior - Miss Dior (Eau de Parfum).png', 1),
(16, 24, 'Vaporizador 75ml', 'Blanco Esmerilado', '75ml', 'GA-ADG-75ML', 95.00, 10, 2, 30, 'uploads/productos/Giorgio Armani - Acqua di Giò (Eau de Toilette).png', 1),
(17, 24, 'Vaporizador 125ml', 'Blanco Satinado', '125ml', 'GA-ADG-125ML', 125.00, 8, 2, 30, 'uploads/productos/Giorgio Armani - Acqua di Giò (Eau de Toilette).png', 1),
(18, 24, 'Gran Formato 200ml', 'Cristal Mate', '200ml', 'GA-ADG-200ML', 160.00, 4, 2, 30, 'uploads/productos/Giorgio Armani - Acqua di Giò (Eau de Toilette).png', 1),
(19, 25, 'Frasco 50ml', 'Azul Noche', '50ml', 'CHAN-BDC-50ML', 125.00, 7, 2, 30, 'uploads/productos/producto_1779220991_6a0cc1ffb4631.jpg', 1),
(20, 25, 'Frasco 100ml', 'Azul Profundo', '100ml', 'CHAN-BDC-100ML', 165.00, 8, 2, 30, 'uploads/productos/producto_1779220991_6a0cc1ffb4631.jpg', 1),
(21, 26, 'Frasco 70ml', 'Rojo Rubí & Oro', '70ml', 'MFK-BR540-70ML', 340.00, 5, 2, 30, 'uploads/productos/producto_1779221048_6a0cc238d6df7.jpg', 1),
(22, 26, 'Travel Set 3x11ml', 'Oro Pulido', '3x11ml', 'MFK-BR540-SET', 195.00, 3, 2, 30, 'uploads/productos/producto_1779221048_6a0cc238d6df7.jpg', 1),
(23, 27, 'Frasco 100ml Estándar', 'Gris Ahumado', '100ml', 'AFN-9PM-100ML', 45.00, 30, 2, 30, 'uploads/productos/producto_1779221420_6a0cc3ac6af78.jpeg', 1),
(24, 28, 'Edición 100ml', 'Negro & Oro', '100ml', 'LAT-OFG-100ML', 48.00, 20, 2, 30, 'uploads/productos/producto_1779221433_6a0cc3b98a40b.png', 1),
(25, 29, 'Frasco 50ml', 'Ámbar Oscuro', '50ml', 'TF-TV-50ML', 260.00, 5, 2, 30, 'uploads/productos/producto_1779221594_6a0cc45a86213.png', 1),
(26, 29, 'Frasco 100ml', 'Ámbar Noche', '100ml', 'TF-TV-100ML', 385.00, 4, 2, 30, 'uploads/productos/producto_1779221594_6a0cc45a86213.png', 1),
(27, 30, 'Frasco 50ml', 'Plata & Cuero', '50ml', 'CREED-AVT-50ML', 280.00, 3, 2, 30, 'uploads/productos/producto_1779221628_6a0cc47ceaa02.jpeg', 1),
(28, 30, 'Frasco 100ml', 'Plata & Negro', '100ml', 'CREED-AVT-100ML', 380.00, 4, 2, 30, 'uploads/productos/producto_1779221628_6a0cc47ceaa02.jpeg', 1),
(29, 31, 'Frasco 60ml', 'Azul Degradé', '60ml', 'YSL-Y-60ML', 105.00, 7, 2, 30, 'uploads/productos/producto_1779305417_6a0e0bc9b9248.webp', 1),
(30, 31, 'Frasco 100ml', 'Azul Cobalto', '100ml', 'YSL-Y-100ML', 140.00, 10, 2, 30, 'uploads/productos/producto_1779305417_6a0e0bc9b9248.webp', 1),
(31, 32, 'Frasco 50ml', 'Rojo Pasión', '50ml', 'VER-EF-50ML', 78.00, 7, 2, 30, 'uploads/productos/producto_1779310054_6a0e1de68fde2.jpeg', 1),
(32, 32, 'Frasco 100ml', 'Rojo Escarlata', '100ml', 'VER-EF-100ML', 105.00, 8, 2, 30, 'uploads/productos/producto_1779310054_6a0e1de68fde2.jpeg', 1),
(33, 32, 'Frasco 200ml Jumbo', 'Rojo Imperial', '200ml', 'VER-EF-200ML', 145.00, 4, 2, 30, 'uploads/productos/producto_1779310054_6a0e1de68fde2.jpeg', 1),
(34, 33, 'Torso Dorado 75ml', 'Oro Rayado', '75ml', 'JPG-LME-75ML', 115.00, 6, 2, 30, 'uploads/productos/producto_1779407615_6a0f9aff494df.jpg', 1),
(35, 33, 'Torso Dorado 125ml', 'Oro Puro', '125ml', 'JPG-LME-125ML', 145.00, 9, 2, 30, 'uploads/productos/producto_1779407615_6a0f9aff494df.jpg', 1),
(36, 34, 'Lingote 50ml', 'Oro & Rubí', '50ml', 'PR-1MR-50ML', 92.00, 8, 2, 30, 'uploads/productos/producto_1780603972_6a21dc442464a.webp', 1),
(37, 34, 'Lingote 100ml', 'Oro Imperial', '100ml', 'PR-1MR-100ML', 120.00, 10, 2, 30, 'uploads/productos/producto_1780603972_6a21dc442464a.webp', 1),
(38, 35, 'Decantador Cristal 100ml', 'Café Ámbar', '100ml', 'LAT-KQ-100ML', 68.00, 25, 2, 30, 'uploads/productos/producto_1780605165_6a21e0ed2288b.avif', 1),
(39, 36, 'Frasco 100ml', 'Plata Cromada', '100ml', 'LAT-FAK-100ML', 42.00, 22, 2, 30, 'uploads/productos/producto_1781299561_6a2c796972a9f.webp', 1),
(40, 37, 'Frasco 90ml', 'Negro & Oro Real', '90ml', 'LAT-QAF-90ML', 38.00, 28, 2, 30, 'uploads/productos/producto_1781299603_6a2c7993ac730.png', 1),
(41, 38, 'Frasco 60ml', 'Cuero Saffiano', '60ml', 'MB-EXP-60ML', 72.00, 6, 2, 30, 'uploads/productos/producto_1781817905_6a346231e4868.jfif', 1),
(42, 38, 'Frasco 100ml', 'Cuero Negro', '100ml', 'MB-EXP-100ML', 95.00, 10, 2, 30, 'uploads/productos/producto_1781817905_6a346231e4868.jfif', 1),
(43, 39, 'Frasco 50ml', 'Azul Glaciar', '50ml', 'DG-LB-50ML', 80.00, 8, 2, 30, 'uploads/productos/producto_1781818204_6a34635c8a1da.jfif', 1),
(44, 39, 'Frasco 100ml', 'Azul Zafiro', '100ml', 'DG-LB-100ML', 105.00, 10, 2, 30, 'uploads/productos/producto_1781818204_6a34635c8a1da.jfif', 1),
(45, 40, 'Frasco 50ml', 'Rojo Carmín', '50ml', 'GA-SI-50ML', 105.00, 5, 2, 30, 'uploads/productos/producto_1781989648_6a370110a3710.jpeg', 1),
(46, 40, 'Frasco 100ml', 'Rojo Escarlata', '100ml', 'GA-SI-100ML', 138.00, 7, 2, 30, 'uploads/productos/producto_1781989648_6a370110a3710.jpeg', 1),
(47, 41, 'Presentación 50ml', 'Rosa Cristal', '50ml', 'LAN-LVEB-50ML', 98.00, 8, 2, 30, 'uploads/productos/producto_1781990933_6a3706156767c.jpg', 1),
(48, 41, 'Presentación 100ml', 'Rosa Chispeante', '100ml', 'LAN-LVEB-100ML', 132.00, 12, 2, 30, 'uploads/productos/producto_1781990933_6a3706156767c.jpg', 1),
(49, 42, 'Frasco 50ml', 'Negro Degradé', '50ml', 'CH-212VIP-50ML', 85.00, 7, 2, 30, 'uploads/productos/producto_1781992601_6a370c99aca58.jpg', 1),
(50, 42, 'Frasco 100ml', 'Negro Opaco', '100ml', 'CH-212VIP-100ML', 115.00, 10, 2, 30, 'uploads/productos/producto_1781992601_6a370c99aca58.jpg', 1),
(51, 43, 'Frasco 50ml', 'Azul Océano', '50ml', 'PRD-LRO-50ML', 92.00, 6, 2, 30, 'uploads/productos/producto_1781992721_6a370d117a000.jpg', 1),
(52, 43, 'Frasco 100ml', 'Azul Marino Profundo', '100ml', 'PRD-LRO-100ML', 122.00, 8, 2, 30, 'uploads/productos/producto_1781992721_6a370d117a000.jpg', 1),
(53, 44, 'Granada 90ml', 'Negro & Cobre', '90ml', 'VR-SB-90ML', 135.00, 11, 2, 30, 'uploads/productos/producto_1781992805_6a370d655e7f6.png', 1),
(54, 45, 'Frasco 50ml', 'Ámbar Dorado', '50ml', 'YSL-LIB-50ML', 115.00, 6, 2, 30, 'uploads/productos/producto_1781993381_6a370fa5d79b0.png', 1),
(55, 45, 'Frasco 90ml', 'Ámbar Real', '90ml', 'YSL-LIB-90ML', 148.00, 10, 2, 30, 'uploads/productos/producto_1781993381_6a370fa5d79b0.png', 1),
(56, 46, 'Frasco 50ml', 'Rosa Ahumado', '50ml', 'NR-MNR-50ML', 98.00, 5, 2, 30, 'uploads/productos/producto_1781993415_6a370fc73782a.jpg', 1),
(57, 46, 'Frasco 100ml', 'Rosa Profundo', '100ml', 'NR-MNR-100ML', 130.00, 8, 2, 30, 'uploads/productos/producto_1781993415_6a370fc73782a.jpg', 1),
(58, 47, 'Talismán 60ml', 'Oro Metálico', '60ml', 'MUG-AG-60ML', 110.00, 6, 2, 30, 'uploads/productos/producto_1781993775_6a37112fee1c4.png', 1),
(59, 47, 'Talismán 90ml', 'Oro Divino', '90ml', 'MUG-AG-90ML', 145.00, 8, 2, 30, 'uploads/productos/producto_1781993775_6a37112fee1c4.png', 1),
(60, 48, 'Frasco 50ml', 'Negro Mate & Placa Cuero', '50ml', 'TF-OL-50ML', 150.00, 5, 2, 30, 'uploads/productos/producto_1781993998_6a37120e2402c.png', 1),
(61, 48, 'Frasco 100ml', 'Negro Total', '100ml', 'TF-OL-100ML', 215.00, 6, 2, 30, 'uploads/productos/producto_1781993998_6a37120e2402c.png', 1),
(62, 49, 'Frasco 100ml Cristal Joya', 'Azul Zafiro & Tapa Oro', '100ml', 'ROJA-ELY-100ML', 295.00, 6, 2, 30, 'uploads/productos/producto_1781994326_6a371356590ab.png', 1),
(63, 50, 'Frasco Terciopelo 50ml', 'Terciopelo Turquesa', '50ml', 'XER-EP-50ML', 185.00, 3, 2, 30, 'uploads/productos/producto_1781996089_6a371a3960a0a.jpg', 1),
(64, 50, 'Frasco Terciopelo 100ml', 'Terciopelo Azul Real', '100ml', 'XER-EP-100ML', 260.00, 5, 2, 30, 'uploads/productos/producto_1781996089_6a371a3960a0a.jpg', 1),
(65, 51, 'Frasco 75ml', 'Azul Real & Caballos Plata', '75ml', 'PDM-LAY-75ML', 220.00, 3, 2, 30, 'uploads/productos/producto_1792626249_6ad94e49e36f7.jpg', 1),
(66, 51, 'Frasco 125ml', 'Azul Noche Profundo', '125ml', 'PDM-LAY-125ML', 295.00, 4, 2, 30, 'uploads/productos/producto_1792626249_6ad94e49e36f7.jpg', 1),
(67, 52, 'Frasco 60ml', 'Rojo Rubí', '60ml', 'MAN-RT-60ML', 115.00, 5, 2, 30, 'uploads/productos/producto_1792783345_6adbb3f13007c.webp', 1),
(68, 52, 'Frasco 120ml', 'Rojo Carmesí', '120ml', 'MAN-RT-120ML', 165.00, 9, 2, 30, 'uploads/productos/producto_1792783345_6adbb3f13007c.webp', 1),
(69, 53, 'Frasco Aluminio 50ml', 'Negro & Corcel Oro', '50ml', 'MON-AT-50ML', 110.00, 6, 2, 30, 'uploads/productos/producto_1793295092_6ae382f45cb0a.webp', 1),
(70, 53, 'Frasco Aluminio 100ml', 'Negro Brillante', '100ml', 'MON-AT-100ML', 155.00, 9, 2, 30, 'uploads/productos/producto_1793295092_6ae382f45cb0a.webp', 1),
(71, 54, 'Frasco 50ml', 'Blanco Porcelana & Oro', '50ml', 'NIS-HAC-50ML', 195.00, 3, 2, 30, 'uploads/productos/producto_1793295168_6ae38340df5ad.avif', 1),
(72, 54, 'Frasco 100ml', 'Blanco Oro Imperial', '100ml', 'NIS-HAC-100ML', 275.00, 5, 2, 30, 'uploads/productos/producto_1793295168_6ae38340df5ad.avif', 1),
(73, 55, 'Frasco Cristal Azul Real 100ml', 'Azul Cobalto & Cristal Swarovski', '100ml', 'AMU-INT-100ML', 320.00, 5, 2, 30, 'uploads/productos/producto_1793295969_6ae3866195118.webp', 1),
(74, 56, 'Frasco Dorado Espejo 100ml', 'Oro Espejado', '100ml', 'LAT-NEB-100ML', 52.00, 20, 2, 30, 'uploads/productos/Armaf - Club de Nuit Intense Man (Eau de Parfum).png', 1),
(75, 57, 'Frasco 100ml', 'Gris Titanio', '100ml', 'LAT-EJA-100ML', 35.00, 25, 2, 30, 'uploads/productos/Al Haramain - Amber Oud Gold Edition (Eau de Parfum).png', 1),
(76, 58, 'Frasco 100ml', 'Rojo & Oro', '100ml', 'FW-BR540-100ML', 39.00, 30, 2, 30, 'uploads/productos/Carolina Herrera - Good Girl (Eau de Parfum).png', 1),
(77, 59, 'Frasco 100ml', 'Negro Espejo', '100ml', 'AFN-SNOI-100ML', 58.00, 10, 2, 30, 'uploads/productos/Dior - Miss Dior (Eau de Parfum).png', 1),
(78, 59, 'Frasco 150ml Grande', 'Negro Onix', '150ml', 'AFN-SNOI-150ML', 78.00, 8, 2, 30, 'uploads/productos/Dior - Miss Dior (Eau de Parfum).png', 1),
(79, 60, 'Frasco 105ml', 'Plata Brillante', '105ml', 'ARM-CDNS-105ML', 52.00, 19, 2, 30, 'uploads/productos/Giorgio Armani - Acqua di Giò (Eau de Toilette).png', 1),
(80, 61, 'Frasco 100ml', 'Rosa & Oro Rosa', '100ml', 'LAT-VR-100ML', 42.00, 16, 2, 30, 'uploads/productos/Lattafa - Asad (Eau de Parfum).png', 1),
(81, 62, 'Frasco 100ml con Pitón', 'Púrpura Cristal', '100ml', 'RAS-HAW-100ML', 62.00, 22, 2, 30, 'uploads/productos/Lattafa - Khamrah (Eau de Parfum).png', 1),
(82, 63, 'Frasco Metálico 100ml', 'Plata Cepillada', '100ml', 'ALH-LAV-100ML', 48.00, 12, 2, 30, 'uploads/productos/Lattafa - Yara (Eau de Parfum).png', 1),
(83, 63, 'Frasco Metálico 200ml Jumbo', 'Plata Espejo', '200ml', 'ALH-LAV-200ML', 75.00, 8, 2, 30, 'uploads/productos/Lattafa - Yara (Eau de Parfum).png', 1),
(84, 64, 'Tambor Revólver 50ml', 'Negro Mate', '50ml', 'AZZ-TMW-50ML', 88.00, 6, 2, 30, 'uploads/productos/producto_1779220991_6a0cc1ffb4631.jpg', 1),
(85, 64, 'Tambor Revólver 100ml', 'Negro Total', '100ml', 'AZZ-TMW-100ML', 118.00, 10, 2, 30, 'uploads/productos/producto_1779220991_6a0cc1ffb4631.jpg', 1),
(86, 65, 'Estuche Luxury 3 Piezas', 'Cofre Oro', '3x20ml', 'SET-ROYAL-3P', 135.00, 7, 2, 30, 'uploads/productos/producto_1779221048_6a0cc238d6df7.jpg', 1),
(87, 65, 'Estuche VIP 5 Piezas', 'Cofre Negro Real', '5x20ml', 'SET-ROYAL-5P', 185.00, 5, 2, 30, 'uploads/productos/producto_1779221048_6a0cc238d6df7.jpg', 1),
(88, 66, 'Spray Corporal 250ml', 'Ámbar Claro', '250ml', 'MIST-VAN-250ML', 25.00, 35, 2, 30, 'uploads/productos/producto_1779221420_6a0cc3ac6af78.jpeg', 1);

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

INSERT INTO `ventas` (`id`, `numero_factura`, `usuario_id`, `caja_id`, `cliente_id`, `fecha`, `cliente_nombre`, `status`, `subtotal`, `descuento`, `total`, `metodo_pago`, `monto_recibido`, `cambio_devuelto`, `notas`) VALUES
(14, 'FAC-VEN-2026-0001', 1, NULL, 1, '2026-10-29 21:17:37', NULL, 'ANULADO', 145.00, 0.00, 145.00, 'EFECTIVO', 150.00, 5.00, NULL),
(15, 'FAC-VEN-2026-0002', 1, 8, 1, '2026-10-29 22:16:56', NULL, 'COMPLETADO', 235.00, 0.00, 235.00, 'EFECTIVO', 245.57, 10.57, NULL),
(16, 'FAC-VEN-2026-0003', 1, 9, 1, '2026-10-31 21:26:28', NULL, 'COMPLETADO', 80.75, 0.00, 80.75, 'EFECTIVO', 81.86, 1.11, NULL),
(17, 'FAC-VEN-2026-0004', 1, 9, 1, '2026-10-31 21:26:29', NULL, 'COMPLETADO', 80.75, 0.00, 80.75, 'EFECTIVO', 81.86, 1.11, NULL),
(18, 'FAC-VEN-2026-0005', 1, 9, 1, '2026-10-31 21:36:09', NULL, 'COMPLETADO', 232.00, 0.00, 232.00, 'EFECTIVO', 245.57, 13.57, NULL),
(19, 'FAC-VEN-2026-0006', 19, 10, 1, '2026-11-05 18:48:28', NULL, 'COMPLETADO', 128.00, 0.00, 128.00, 'EFECTIVO', 136.43, 8.43, NULL),
(20, 'FAC-VEN-2026-0007', 19, 11, 1, '2026-11-05 19:43:14', NULL, 'COMPLETADO', 204.75, 0.00, 204.75, 'EFECTIVO', 218.28, 13.53, NULL);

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
-- AUTO_INCREMENT de la tabla `auditoria_cambios`
--
ALTER TABLE `auditoria_cambios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=259;

--
-- AUTO_INCREMENT de la tabla `cajas`
--
ALTER TABLE `cajas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `compras`
--
ALTER TABLE `compras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT de la tabla `detalle_compras`
--
ALTER TABLE `detalle_compras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT de la tabla `detalle_ventas`
--
ALTER TABLE `detalle_ventas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `lotes`
--
ALTER TABLE `lotes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `movimientos_caja`
--
ALTER TABLE `movimientos_caja`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `movimientos_productos`
--
ALTER TABLE `movimientos_productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=67;

--
-- AUTO_INCREMENT de la tabla `producto_promocion`
--
ALTER TABLE `producto_promocion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT de la tabla `promociones`
--
ALTER TABLE `promociones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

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
