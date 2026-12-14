-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 14-12-2026 a las 16:49:49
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
(1, 'Perfumes', 'Fragancias, perfumes originales, sets y presentaciones para damas, caballeros, niños y niñas.', 1);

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
(1, 'Cliente General', 'N/A', 'N/A', 'general@garagon.com', 'Tienda Física', 1, 0, NULL, 'FLEXIBLE', NULL, NULL, '2026-11-24 22:40:48');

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
(1, 'manual', 3, 'GARAGON PARFUMS', '', 'assets/img/logo_GG_transparente.png', '#e11d48', '#e11d48', 'Cinzel', '14', 'dark', NULL, NULL, '#0b0910', '#27272a', '#ffffff', '50589385359', '+505 8938-5359', '11 Western Haven Gicot 011 - Managua, Nicaragua', 'info@garagon.com', 'Atención continua en línea 24/7', 'https://www.instagram.com/perfumeriagaragon?stkn=MWNyeG44aXNweXFuMw==', 'https://www.facebook.com/share/19W42yGAeV/', 'https://www.tiktok.com/@perfumeria_garagon?_r=1&_t=ZS-99iABLA2iVo', 0);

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
(1, 'Perfumería Garagón', 'Administración Garagón', '8888-8888', 'contacto@garagon.com', 'Managua, Nicaragua', 'Proveedor base para stock propio y surtido interno de Perfumería Garagón.', NULL, 1);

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
(1, 'Alged Garache', 'alged@garagon.com', '$2y$10$BOwfg187jwfnHILObu8gh.Bdl5wTyL5xefoNSaWqQYWODd9KoVek.', 1, NULL, 1),
(2, 'Carlos González', 'carlos@garagon.com', '$2y$10$9jVvU.Qj2OLta8MPics1VutoWBhtOWkFCsRPnazrnEHpmkKxP/yRy', 1, NULL, 1),
(3, 'Ashley González', 'ashley@garagon.com', '$2y$10$/gbmf.j8Yp/YObhs1srZH.97Z9ccfPpNkrcLF1OS83HJXdttxXCoi', 1, NULL, 1),
(4, 'Enmanuel Serrano', 'enmanuel@garagon.com', '$2y$10$7xFOPaYFyYU8DBaoey/EFOnUrf5VGYEUMiJQGhoUUuy/QtJ96gJp2', 1, NULL, 1);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `auditoria_cambios`
--
ALTER TABLE `auditoria_cambios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cajas`
--
ALTER TABLE `cajas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `compras`
--
ALTER TABLE `compras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `detalle_compras`
--
ALTER TABLE `detalle_compras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `detalle_ventas`
--
ALTER TABLE `detalle_ventas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `lotes`
--
ALTER TABLE `lotes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `marcas`
--
ALTER TABLE `marcas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `movimientos_caja`
--
ALTER TABLE `movimientos_caja`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `movimientos_productos`
--
ALTER TABLE `movimientos_productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `producto_promocion`
--
ALTER TABLE `producto_promocion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `promociones`
--
ALTER TABLE `promociones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `promociones_regalias`
--
ALTER TABLE `promociones_regalias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `promocion_regalia_productos`
--
ALTER TABLE `promocion_regalia_productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `regalias`
--
ALTER TABLE `regalias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `variantes_producto`
--
ALTER TABLE `variantes_producto`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
