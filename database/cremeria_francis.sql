-- ============================================================
-- CREMERÍA FRANCIS — Script SQL completo
-- Versión 1.0
-- Codificación: UTF8MB4
-- Motor: InnoDB
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `cremeria_francis`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `cremeria_francis`;

-- ------------------------------------------------------------
-- TABLA: usuarios
-- ------------------------------------------------------------
CREATE TABLE `usuarios` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`     VARCHAR(120) NOT NULL,
  `correo`     VARCHAR(180) NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `rol`        ENUM('admin','vendedor') NOT NULL DEFAULT 'vendedor',
  `activo`     TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_correo` (`correo`),
  KEY `idx_rol` (`rol`),
  KEY `idx_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLA: categorias
-- ------------------------------------------------------------
CREATE TABLE `categorias` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(80) NOT NULL,
  `descripcion` TEXT DEFAULT NULL,
  `activo`      TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cat_nombre` (`nombre`),
  KEY `idx_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLA: productos
-- ------------------------------------------------------------
CREATE TABLE `productos` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo_barras`  VARCHAR(60) DEFAULT NULL,
  `nombre`         VARCHAR(200) NOT NULL,
  `categoria_id`   INT UNSIGNED NOT NULL,
  `descripcion`    TEXT DEFAULT NULL,
  `precio_compra`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `precio_venta`   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `stock`          INT NOT NULL DEFAULT 0,
  `stock_minimo`   INT NOT NULL DEFAULT 5,
  `tipo_medida`    VARCHAR(30) NOT NULL DEFAULT 'pieza',
  `imagen`         VARCHAR(255) DEFAULT NULL,
  `activo`         TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_codigo_barras` (`codigo_barras`),
  KEY `idx_categoria` (`categoria_id`),
  KEY `idx_activo` (`activo`),
  KEY `idx_stock` (`stock`),
  KEY `idx_nombre` (`nombre`),
  FULLTEXT KEY `ft_nombre_desc` (`nombre`, `descripcion`),
  CONSTRAINT `fk_prod_categoria` FOREIGN KEY (`categoria_id`)
    REFERENCES `categorias` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLA: ventas
-- ------------------------------------------------------------
CREATE TABLE `ventas` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `folio`          VARCHAR(20) NOT NULL,
  `usuario_id`     INT UNSIGNED NOT NULL,
  `subtotal`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `iva`            DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total`          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `metodo_pago`    ENUM('efectivo','tarjeta','transferencia') NOT NULL DEFAULT 'efectivo',
  `monto_recibido` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `cambio`         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `notas`          TEXT DEFAULT NULL,
  `fecha`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_folio` (`folio`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `idx_fecha` (`fecha`),
  KEY `idx_metodo` (`metodo_pago`),
  CONSTRAINT `fk_venta_usuario` FOREIGN KEY (`usuario_id`)
    REFERENCES `usuarios` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLA: detalle_ventas
-- ------------------------------------------------------------
CREATE TABLE `detalle_ventas` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `venta_id`        INT UNSIGNED NOT NULL,
  `producto_id`     INT UNSIGNED NOT NULL,
  `cantidad`        INT NOT NULL DEFAULT 1,
  `precio_unitario` DECIMAL(10,2) NOT NULL,
  `subtotal`        DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_venta` (`venta_id`),
  KEY `idx_producto` (`producto_id`),
  CONSTRAINT `fk_det_venta` FOREIGN KEY (`venta_id`)
    REFERENCES `ventas` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_det_producto` FOREIGN KEY (`producto_id`)
    REFERENCES `productos` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLA: movimientos_inventario
-- ------------------------------------------------------------
CREATE TABLE `movimientos_inventario` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `producto_id`    INT UNSIGNED NOT NULL,
  `usuario_id`     INT UNSIGNED NOT NULL,
  `tipo_movimiento` ENUM('entrada','salida','ajuste') NOT NULL,
  `cantidad`       INT NOT NULL,
  `stock_anterior` INT NOT NULL DEFAULT 0,
  `stock_nuevo`    INT NOT NULL DEFAULT 0,
  `motivo`         VARCHAR(255) DEFAULT NULL,
  `fecha`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_producto` (`producto_id`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `idx_tipo` (`tipo_movimiento`),
  KEY `idx_fecha` (`fecha`),
  CONSTRAINT `fk_mov_producto` FOREIGN KEY (`producto_id`)
    REFERENCES `productos` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_mov_usuario` FOREIGN KEY (`usuario_id`)
    REFERENCES `usuarios` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLA: configuracion
-- ------------------------------------------------------------
CREATE TABLE `configuracion` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre_negocio`  VARCHAR(150) NOT NULL DEFAULT 'Cremería Francis',
  `direccion`       VARCHAR(255) DEFAULT NULL,
  `telefono`        VARCHAR(30) DEFAULT NULL,
  `logo`            VARCHAR(255) DEFAULT NULL,
  `pie_ticket`      TEXT DEFAULT NULL,
  `iva_porcentaje`  DECIMAL(5,2) NOT NULL DEFAULT 16.00,
  `moneda`          VARCHAR(10) NOT NULL DEFAULT 'MXN',
  `simbolo_moneda`  VARCHAR(5) NOT NULL DEFAULT '$',
  `updated_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATOS INICIALES
-- ============================================================

-- Usuario administrador (password: Admin123!)
INSERT INTO `usuarios` (`nombre`, `correo`, `password`, `rol`) VALUES
('Administrador', 'admin@cremeria.com', '$2y$12$pLiMCrU7qqPnSqAA6VbwpOqLJxX5bNw9bQdPZKOjlf.o.v.VZm4ly', 'admin');

-- Categorías base
INSERT INTO `categorias` (`nombre`, `descripcion`) VALUES
('Lácteos',     'Quesos, cremas, requesón, mantequilla'),
('Embutidos',   'Jamones, salchichas, chorizos, mortadela'),
('Bebidas',     'Leche, jugos, aguas'),
('Botanas',     'Frituras, galletas, dulces'),
('Abarrotes',   'Productos de despensa general'),
('Congelados',  'Productos que requieren refrigeración'),
('Otros',       'Productos varios');

-- Configuración inicial
INSERT INTO `configuracion`
  (`nombre_negocio`, `direccion`, `telefono`, `pie_ticket`, `iva_porcentaje`, `moneda`, `simbolo_moneda`)
VALUES
  ('Cremería Francis', 'Av. Principal #123, Col. Centro', '(55) 1234-5678',
   'Gracias por su compra. ¡Vuelva pronto!', 16.00, 'MXN', '$');

-- Productos de muestra
INSERT INTO `productos`
  (`codigo_barras`, `nombre`, `categoria_id`, `descripcion`, `precio_compra`, `precio_venta`, `stock`, `stock_minimo`, `tipo_medida`)
VALUES
  ('7501000000001', 'Queso Oaxaca 1kg',         1, 'Queso Oaxaca tipo hebra', 85.00, 130.00, 20, 5, 'kilogramo'),
  ('7501000000002', 'Crema ácida 1L',            1, 'Crema ácida de primera',  30.00,  50.00, 15, 5, 'litro'),
  ('7501000000003', 'Jamón de pierna 100g',      2, 'Jamón de pierna rebanado',12.00,  22.00, 30, 10,'pieza'),
  ('7501000000004', 'Chorizo rojo 250g',         2, 'Chorizo estilo español',  20.00,  38.00, 25, 8, 'pieza'),
  ('7501000000005', 'Leche entera 1L',           3, 'Leche entera pasteurizada',14.00, 24.00, 40, 10,'litro'),
  ('7501000000006', 'Requesón 500g',             1, 'Requesón fresco artesanal',25.00, 45.00, 10, 4, 'pieza'),
  ('7501000000007', 'Mantequilla 90g',           1, 'Mantequilla con sal',      18.00, 32.00, 20, 5, 'pieza'),
  ('7501000000008', 'Salchicha Viena 500g',      2, 'Salchicha tipo Viena',     35.00, 58.00, 18, 6, 'pieza');
