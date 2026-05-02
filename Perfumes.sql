-- Crear la base de datos
CREATE DATABASE IF NOT EXISTS lumina_db;
USE lumina_db;

-- 1. Roles
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL
);

-- 2. Usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol_id INT,
    FOREIGN KEY (rol_id) REFERENCES roles(id)
);

-- 3. Productos
CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    precio_venta DECIMAL(10, 2) NOT NULL,
    stock_actual INT DEFAULT 0,
    stock_minimo INT DEFAULT 0,
    stock_maximo INT DEFAULT 0,
    imagen_url VARCHAR(500)
);

-- 4. Lotes
CREATE TABLE lotes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT,
    fecha_vencimiento DATE,
    cantidad_ingresada INT,
    FOREIGN KEY (producto_id) REFERENCES productos(id)
);

-- 5. Compras
CREATE TABLE compras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_factura_proveedor VARCHAR(100),
    usuario_id INT,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    proveedor VARCHAR(150),
    status VARCHAR(20) DEFAULT 'PENDIENTE', -- 'RECIBIDO', 'PENDIENTE'
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- 6. Detalle de Compras
CREATE TABLE detalle_compras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    compra_id INT,
    producto_id INT,
    cantidad INT,
    precio_costo DECIMAL(10, 2),
    FOREIGN KEY (compra_id) REFERENCES compras(id),
    FOREIGN KEY (producto_id) REFERENCES productos(id)
);

-- 7. Ventas
CREATE TABLE ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    cliente_nombre VARCHAR(150),
    status VARCHAR(20) DEFAULT 'COMPLETADO', -- 'COMPLETADO', 'CANCELADO'
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- 8. Detalle de Ventas
CREATE TABLE detalle_ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT,
    producto_id INT,
    cantidad INT,
    precio_venta_final DECIMAL(10, 2),
    FOREIGN KEY (venta_id) REFERENCES ventas(id),
    FOREIGN KEY (producto_id) REFERENCES productos(id)
);

-- 9. Movimientos de productos
CREATE TABLE movimientos_productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT,
    usuario_id INT,
    tipo_movimiento ENUM('VENTA', 'COMPRA', 'DAÑO', 'CONSUMO_PROPIO', 'VENCIMIENTO', 'AJUSTE'),
    cantidad_cambio INT,
    notas TEXT,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (producto_id) REFERENCES productos(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);