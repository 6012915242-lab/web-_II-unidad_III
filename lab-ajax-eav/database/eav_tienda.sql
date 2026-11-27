-- =====================================================================
-- Laboratorio: Filtrado de datos mediante AJAX aplicado a un modelo EAV
-- Desarrollo de Aplicaciones Web II - V Ciclo - FISME / UNTRM
-- Base de datos: eav_tienda
-- =====================================================================

SET NAMES utf8mb4;

DROP DATABASE IF EXISTS eav_tienda;
CREATE DATABASE eav_tienda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eav_tienda;

-- ---------------------------------------------------------------------
-- FASE 2: Esquema EAV
--   Entidad  -> productos
--   Atributo -> atributos
--   Valor    -> valores_productos
-- ---------------------------------------------------------------------

CREATE TABLE categorias (
    id     INT          NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categorias_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE productos (
    id           INT          NOT NULL AUTO_INCREMENT,
    nombre       VARCHAR(150) NOT NULL,
    id_categoria INT          NOT NULL,
    PRIMARY KEY (id),
    KEY idx_productos_categoria (id_categoria),
    CONSTRAINT fk_productos_categoria
        FOREIGN KEY (id_categoria) REFERENCES categorias (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE atributos (
    id     INT          NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_atributos_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE valores_productos (
    id          INT          NOT NULL AUTO_INCREMENT,
    producto_id INT          NOT NULL,
    atributo_id INT          NOT NULL,
    valor       VARCHAR(150) NOT NULL,
    PRIMARY KEY (id),
    -- Un producto no puede tener dos valores para el mismo atributo
    UNIQUE KEY uq_producto_atributo (producto_id, atributo_id),
    KEY idx_vp_atributo_valor (atributo_id, valor),
    CONSTRAINT fk_vp_producto
        FOREIGN KEY (producto_id) REFERENCES productos (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_vp_atributo
        FOREIGN KEY (atributo_id) REFERENCES atributos (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- FASE 3: Datos de prueba (los de la guía, sin modificar)
-- ---------------------------------------------------------------------

-- Categorías
INSERT INTO categorias VALUES (1, 'Ropa de Hombre'), (2, 'Teléfonos');

-- Atributos
INSERT INTO atributos VALUES (1, 'Marca'), (2, 'Color'), (3, 'Talla'), (4, 'Año'),
(5, 'Sist. Operativo'), (6, 'Almacenamiento');

-- Datos Ejemplo 1: Ropa
INSERT INTO productos VALUES (1, 'Polo Casual', 1);
INSERT INTO valores_productos (producto_id, atributo_id, valor) VALUES
(1, 1, 'Lacoste'), (1, 2, 'Rojo'), (1, 3, 'L');

-- Datos Ejemplo 2: Teléfonos
INSERT INTO productos VALUES (2, 'Smartphone X1', 2);
INSERT INTO valores_productos (producto_id, atributo_id, valor) VALUES
(2, 1, 'Samsung'), (2, 4, '2025'), (2, 5, 'Android 15'), (2, 6, '256GB'), (2, 2, 'Azul');

-- ---------------------------------------------------------------------
-- Registros adicionales (mínimo 5 más por tabla)
-- ---------------------------------------------------------------------

-- +5 categorías
INSERT INTO categorias VALUES
(3, 'Calzado'), (4, 'Laptops'), (5, 'Ropa de Mujer'), (6, 'Relojes'), (7, 'Televisores');

-- +6 atributos
INSERT INTO atributos VALUES
(7, 'Material'), (8, 'Memoria RAM'), (9, 'Procesador'),
(10, 'Pantalla'), (11, 'Resolución'), (12, 'Garantía');

-- +19 productos
INSERT INTO productos VALUES
-- Ropa de Hombre
(3,  'Camisa Oxford',      1),
(4,  'Jean Slim Fit',      1),
(5,  'Casaca Deportiva',   1),
(6,  'Polo Básico',        1),
-- Teléfonos
(7,  'iPhone 16',          2),
(8,  'Redmi Note 14',      2),
(9,  'Galaxy A56',         2),
(10, 'Moto G85',           2),
-- Calzado
(11, 'Zapatilla Running',  3),
(12, 'Botín de Cuero',     3),
(13, 'Zapatilla Urbana',   3),
-- Laptops
(14, 'IdeaPad Slim 5',     4),
(15, 'MacBook Air M3',     4),
(16, 'VivoBook 15',        4),
-- Ropa de Mujer
(17, 'Blusa de Lino',      5),
(18, 'Vestido Floral',     5),
-- Relojes
(19, 'Reloj Clásico',      6),
(20, 'Smartwatch Fit',     6),
-- Televisores
(21, 'Smart TV 55"',       7),
(22, 'Smart TV 43"',       7);

INSERT INTO valores_productos (producto_id, atributo_id, valor) VALUES
-- Completa los ejemplos de la guía
(1, 7, 'Algodón'),
(2, 8, '8GB'),

-- Ropa de Hombre: Marca, Color, Talla, Material
(3, 1, 'Tommy Hilfiger'), (3, 2, 'Blanco'), (3, 3, 'M'),  (3, 7, 'Algodón'),
(4, 1, 'Levi''s'),        (4, 2, 'Azul'),   (4, 3, '32'), (4, 7, 'Denim'),
(5, 1, 'Adidas'),         (5, 2, 'Negro'),  (5, 3, 'L'),  (5, 7, 'Poliéster'),
(6, 1, 'Lacoste'),        (6, 2, 'Blanco'), (6, 3, 'M'),  (6, 7, 'Algodón'),

-- Teléfonos: Marca, Año, Sist. Operativo, Almacenamiento, Color, Memoria RAM
(7,  1, 'Apple'),    (7,  4, '2024'), (7,  5, 'iOS 18'),     (7,  6, '128GB'), (7,  2, 'Negro'), (7,  8, '8GB'),
(8,  1, 'Xiaomi'),   (8,  4, '2025'), (8,  5, 'Android 15'), (8,  6, '256GB'), (8,  2, 'Azul'),  (8,  8, '8GB'),
(9,  1, 'Samsung'),  (9,  4, '2025'), (9,  5, 'Android 15'), (9,  6, '128GB'), (9,  2, 'Negro'), (9,  8, '8GB'),
(10, 1, 'Motorola'), (10, 4, '2024'), (10, 5, 'Android 14'), (10, 6, '256GB'), (10, 2, 'Verde'), (10, 8, '12GB'),

-- Calzado: Marca, Color, Talla, Material
(11, 1, 'Nike'),        (11, 2, 'Negro'),  (11, 3, '42'), (11, 7, 'Malla'),
(12, 1, 'Caterpillar'), (12, 2, 'Marrón'), (12, 3, '41'), (12, 7, 'Cuero'),
(13, 1, 'Adidas'),      (13, 2, 'Blanco'), (13, 3, '42'), (13, 7, 'Cuero sintético'),

-- Laptops: Marca, Año, Sist. Operativo, Almacenamiento, Memoria RAM, Procesador, Pantalla
(14, 1, 'Lenovo'), (14, 4, '2024'), (14, 5, 'Windows 11'),     (14, 6, '512GB'), (14, 8, '16GB'), (14, 9, 'Ryzen 7 7730U'), (14, 10, '15.6 pulg'),
(15, 1, 'Apple'),  (15, 4, '2024'), (15, 5, 'macOS Sequoia'),  (15, 6, '256GB'), (15, 8, '16GB'), (15, 9, 'Apple M3'),      (15, 10, '13.6 pulg'),
(16, 1, 'Asus'),   (16, 4, '2023'), (16, 5, 'Windows 11'),     (16, 6, '512GB'), (16, 8, '8GB'),  (16, 9, 'Core i5-1235U'), (16, 10, '15.6 pulg'),

-- Ropa de Mujer: Marca, Color, Talla, Material
(17, 1, 'Zara'),  (17, 2, 'Beige'),   (17, 3, 'S'), (17, 7, 'Lino'),
(18, 1, 'Mango'), (18, 2, 'Rosado'),  (18, 3, 'M'), (18, 7, 'Viscosa'),

-- Relojes: Marca, Color, Material, Garantía (+ SO en el smartwatch)
(19, 1, 'Casio'),  (19, 2, 'Plateado'), (19, 7, 'Acero'),    (19, 12, '1 año'),
(20, 1, 'Huawei'), (20, 2, 'Negro'),    (20, 7, 'Silicona'), (20, 12, '1 año'), (20, 5, 'HarmonyOS'),

-- Televisores: Marca, Año, Pantalla, Resolución, Sist. Operativo
(21, 1, 'LG'),      (21, 4, '2025'), (21, 10, '55 pulg'), (21, 11, '4K UHD'),  (21, 5, 'webOS'),
(22, 1, 'Samsung'), (22, 4, '2024'), (22, 10, '43 pulg'), (22, 11, 'Full HD'), (22, 5, 'Tizen');
