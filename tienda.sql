-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 04-06-2026 a las 21:15:59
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
(31, 'productos', 13, 'ingreso de nuevo producto', NULL, 'Nombre: Mandarin SKY | SKU: ARM-OMS-100ML | Precio: 35', 1, '2026-05-21 23:53:35');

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
(2, 'Árabes', 'Perfumes de casas del Medio Oriente de alta duración', 1),
(3, 'Comerciales', 'Fragancias de diseñadores internacionales reconocidos', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `compras`
--

CREATE TABLE `compras` (
  `id` int(11) NOT NULL,
  `numero_factura_proveedor` varchar(100) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  `proveedor` varchar(150) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'PENDIENTE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `compras`
--

INSERT INTO `compras` (`id`, `numero_factura_proveedor`, `usuario_id`, `fecha`, `proveedor`, `status`) VALUES
(1, 'FAC-PROV-101', 1, '2026-05-14 16:29:09', 'Distribuidora Global Perfumes', 'COMPLETADO'),
(2, 'FAC-PROV-102', 1, '2026-05-14 16:29:09', 'Dubai Fragrance Nicaragua', 'COMPLETADO');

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
(1, 1, 1, 1, 145.00),
(2, 1, 4, 1, 60.00),
(3, 2, 1, 1, 145.00),
(4, 2, 4, 2, 120.00);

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
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id`, `sku`, `nombre`, `descripcion`, `precio_venta`, `stock_actual`, `stock_minimo`, `stock_maximo`, `imagen_url`, `categoria_id`, `activo`) VALUES
(1, 'DIOR-SAU-01', 'Dior - Sauvage (Eau de Parfum)', 'Fragancia fresca y noble con notas de Bergamota.', 145.00, 20, 5, 40, 'uploads/productos/producto_1779221433_6a0cc3b98a40b.png', 1, 0),
(2, 'DIOR-MIS-02', 'Dior - Miss Dior (Eau de Parfum)', 'Floral elegante con notas de Rosa de Grasse.', 130.00, 15, 3, 30, 'uploads/productos/producto_1779221628_6a0cc47ceaa02.jpeg', 1, 0),
(3, 'DIOR-FAH-03', 'Dior - Fahrenheit (Eau de Toilette)', 'Clásico amaderado con notas de violeta y cuero.', 110.00, 10, 2, 20, 'uploads/productos/producto_1779221594_6a0cc45a86213.png', 1, 1),
(4, 'LAT-KHA-04', 'Lattafa - Khamrah (Eau de Parfum)', 'Gourmand viral con canela y dátiles.', 65.00, 25, 5, 40, 'uploads/productos/Lattafa - Khamrah (Eau de Parfum).png', 2, 1),
(5, 'ARM-CDN-05', 'Armaf - Club de Nuit Intense Man (Eau de Parfum)', 'Cítrico ahumado de alta proyección.', 55.00, 30, 10, 60, 'uploads/productos/Armaf - Club de Nuit Intense Man (Eau de Parfum).png', 2, 1),
(6, 'LAT-ASA-06', 'Lattafa - Asad (Eau de Parfum)', 'Inspirado en Sauvage Elixir, especiado y cálido.', 50.00, 18, 5, 35, 'uploads/productos/Lattafa - Asad (Eau de Parfum).png', 2, 1),
(7, 'ALH-AOU-07', 'Al Haramain - Amber Oud Gold Edition (Eau de Parfum)', 'Frutal dulce con una duración extrema.', 85.00, 12, 3, 25, 'uploads/productos/Al Haramain - Amber Oud Gold Edition (Eau de Parfum).png', 2, 1),
(8, 'LAT-YAR-08', 'Lattafa - Yara (Eau de Parfum)', 'Aroma rosado, dulce y tropical.', 45.00, 40, 10, 80, 'uploads/productos/Lattafa - Yara (Eau de Parfum).png', 2, 1),
(9, 'GA-ADG-09', 'Giorgio Armani - Acqua di Giò (Eau de Toilette)', 'Acuático fresco ideal para climas cálidos.', 120.00, 15, 5, 30, 'uploads/productos/Giorgio Armani - Acqua di Giò (Eau de Toilette).png', 3, 1),
(10, 'CH-GGI-10', 'Carolina Herrera - Good Girl (Eau de Parfum)', 'Icónico frasco de tacón, aroma audaz.', 135.00, 10, 2, 20, 'uploads/productos/Carolina Herrera - Good Girl (Eau de Parfum).png', 3, 1),
(11, 'PERF-NA-007', 'Nasomatto Black Afgano', 'Fragancia nicho intensa y misteriosa con acordes amaderados, resinosos y ahumados. Reconocida por su carácter oscuro y larga duración.', 235.00, 0, 3, 20, 'uploads/productos/producto_1779305417_6a0e0bc9b9248.webp', 2, 1),
(12, 'DIO-AN-125-EDP', 'Dior Ambre Nuit', 'Fragancia intensa y elegante con notas de ámbar, rosa turca y matices especiados. Parte de la colección exclusiva Maison Christian Dior.', 395.00, 0, 3, 20, 'uploads/productos/producto_1779310054_6a0e1de68fde2.jpeg', 1, 1),
(13, 'ARM-OMS-100ML', 'Mandarin SKY', 'wfsfdsfsdfdsdsfsdffds', 35.00, 0, 5, 10, 'uploads/productos/producto_1779407615_6a0f9aff494df.jpg', 3, 1);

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
(1, 'Distribuidora Global Perfumes', 'Alberto Rostrán', '+505 2277-4321', 'ventas@globalperfumes.com', 'Altamira, de la Vicky 2c al oeste, Managua', 'Proveedor principal de marcas de lujo francesas (Dior, Chanel). Ofrece crédito a 30 días.', 'uploads/proveedores/prov_6a0f8fce8bc89.jpeg', 1),
(2, 'Dubai Fragrance Nicaragua', 'Fátima Al-Mansoor', '+505 8765-4321', 'info@dubaiperfumes.ni', 'Centro Comercial Managua, módulo B-12', 'Especialista directo en marcas del Medio Oriente (Lattafa, Armaf, Al Haramain).', 'uploads/proveedores/prov_6a0f90fd51e8e.jpeg', 1),
(3, 'EuroFragancias Nicaragua', 'Valeria Blandón', '+505 2266-7890', 'vblandon@eurofragancias.com', 'De los semáforos de La Vicky, 3c al sur, Altamira, Managua', 'Importador directo de saldos y testers de diseñadores europeos. Precios competitivos para mayoreo.', 'uploads/proveedores/prov_6a1207dfb81d9.png', 1),
(4, 'Al-Andalus Perfumes S.A.', 'Yasser Hammad', '+505 8555-0192', 'pedidos@alandalus.com.ni', 'Km 4.5 Carretera Masaya, Edificio Invercasa, Torre de las Américas, Managua', 'Distribuidor exclusivo de casas árabes premium como Afnan, Al Haramain y Rasasi', 'uploads/proveedores/prov_6a12082191e03.png', 1),
(5, 'Distribuidora Comercial El Mayoreo', 'Marlon Fonseca', '+505 2244-1122', 'mfonseca@elmayoreo.com.ni', 'Mercado Oriental, Callejón de los Perfumes, Módulo 45, Managua', 'Proveedor local de alta rotación. Excelente para fragancias comerciales económicas y estuches de regalo.', NULL, 1),
(6, 'Fragrance Hub Miami (Importaciones)', 'Christian Santos', '+1 (305) 555-0143', 'csantos@fragrancehub.com', '7200 NW 25th St, Miami, FL 33122 (Entregas en bodega de carga Managua)', 'Proveedor internacional. Se le compra directamente en EEUU y se consolidan los lotes mediante agencia de envíos.', NULL, 1),
(7, 'LUMINA - Stock Inicial', 'Sistema LUMINA', 'N/A', 'sistema@lumina.com', 'Oficina Central, Managua', 'Proveedor Comodín Interno. Creado para cargar los perfumes que ya estaban en físico antes de iniciar el software, muestras gratis o regalos sin proveedor directo.', 'uploads/proveedores/prov_6a1208be3ffc0.png', 1),
(8, 'Prestige Brands Nicaragua', 'Alejandro Argüello', '+505 2255-4321', 'aarguello@prestige.com.ni', 'Plaza Fontana, Módulo 7, Villa Fontana, Managua', 'Distribuidor autorizado directo de grandes corporaciones de lujo (L\'Oréal, Coty). Ideal para marcas como Giorgio Armani, Yves Saint Laurent y Ralph Lauren.', NULL, 1);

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
  `foto_url` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password_hash`, `rol_id`, `foto_url`) VALUES
(1, 'Enmanuel Serrano', 'mcdavo1309@gmail.com', 'Ramos13', 1, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas`
--

CREATE TABLE `ventas` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  `cliente_nombre` varchar(150) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'COMPLETADO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `ventas`
--

INSERT INTO `ventas` (`id`, `usuario_id`, `fecha`, `cliente_nombre`, `status`) VALUES
(1, 1, '2026-05-14 16:29:09', 'Juan Perez', 'COMPLETADO'),
(2, 1, '2026-05-14 16:29:09', 'Maria Lopez', 'COMPLETADO');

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
-- Indices de la tabla `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `compras`
--
ALTER TABLE `compras`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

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
  ADD KEY `fk_producto_categoria` (`categoria_id`);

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
  ADD KEY `usuario_id` (`usuario_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `auditoria_cambios`
--
ALTER TABLE `auditoria_cambios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `compras`
--
ALTER TABLE `compras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `detalle_compras`
--
ALTER TABLE `detalle_compras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `detalle_ventas`
--
ALTER TABLE `detalle_ventas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `lotes`
--
ALTER TABLE `lotes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `movimientos_productos`
--
ALTER TABLE `movimientos_productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `auditoria_cambios`
--
ALTER TABLE `auditoria_cambios`
  ADD CONSTRAINT `auditoria_cambios_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `compras`
--
ALTER TABLE `compras`
  ADD CONSTRAINT `compras_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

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
  ADD CONSTRAINT `fk_producto_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE SET NULL;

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
  ADD CONSTRAINT `ventas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
