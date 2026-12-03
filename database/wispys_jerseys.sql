-- =============================================================
-- Wispy's Jerseys - Script de base de datos (MySQL / MariaDB)
-- Autor: Osvaldo Juárez Tlamani
-- Ejecutar completo en phpMyAdmin (pestaña SQL) o con:
--   mysql -u root < wispys_jerseys.sql
-- =============================================================

SET NAMES utf8mb4;
DROP DATABASE IF EXISTS wispys_jerseys;
CREATE DATABASE wispys_jerseys CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE wispys_jerseys;

-- Usuarios del sistema (clientes y administradores)
CREATE TABLE usuarios (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(100) NOT NULL,
  email         VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  telefono      VARCHAR(20)  NULL,
  rol           ENUM('cliente','admin') NOT NULL DEFAULT 'cliente',
  activo        TINYINT(1) NOT NULL DEFAULT 1,
  creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Ligas o competiciones (incluye "Selecciones Nacionales")
CREATE TABLE ligas (
  id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  pais   VARCHAR(60) NOT NULL
) ENGINE=InnoDB;

-- Equipos: clubes o selecciones
CREATE TABLE equipos (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  liga_id INT UNSIGNED NOT NULL,
  nombre  VARCHAR(80) NOT NULL,
  tipo    ENUM('club','seleccion') NOT NULL DEFAULT 'club',
  UNIQUE KEY uq_equipo (liga_id, nombre),
  CONSTRAINT fk_equipo_liga FOREIGN KEY (liga_id) REFERENCES ligas(id)
) ENGINE=InnoDB;

-- Productos (playeras)
CREATE TABLE productos (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  equipo_id   INT UNSIGNED NOT NULL,
  nombre      VARCHAR(120) NOT NULL,
  descripcion TEXT NOT NULL,
  temporada   VARCHAR(20) NOT NULL,
  version     ENUM('replica','retro') NOT NULL DEFAULT 'replica',
  precio      DECIMAL(10,2) NOT NULL,
  imagen      VARCHAR(160) NOT NULL,
  destacado   TINYINT(1) NOT NULL DEFAULT 0,
  activo      TINYINT(1) NOT NULL DEFAULT 1,
  creado_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_producto_equipo FOREIGN KEY (equipo_id) REFERENCES equipos(id),
  CONSTRAINT chk_precio CHECK (precio > 0)
) ENGINE=InnoDB;

-- Existencias por talla
CREATE TABLE inventario (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  producto_id INT UNSIGNED NOT NULL,
  talla       ENUM('S','M','L','XL') NOT NULL,
  stock       INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_inv (producto_id, talla),
  CONSTRAINT fk_inv_producto FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Carrito persistente de cada cliente
CREATE TABLE carrito (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id    INT UNSIGNED NOT NULL,
  inventario_id INT UNSIGNED NOT NULL,
  cantidad      INT UNSIGNED NOT NULL DEFAULT 1,
  agregado_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_carrito (usuario_id, inventario_id),
  CONSTRAINT fk_car_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_car_inv FOREIGN KEY (inventario_id) REFERENCES inventario(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Pedidos (encabezado)
CREATE TABLE pedidos (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id          INT UNSIGNED NOT NULL,
  fecha               DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  subtotal            DECIMAL(10,2) NOT NULL,
  costo_envio         DECIMAL(10,2) NOT NULL,
  total               DECIMAL(10,2) NOT NULL,
  estatus             ENUM('pagado','enviado','entregado','cancelado') NOT NULL DEFAULT 'pagado',
  nombre_destinatario VARCHAR(100) NOT NULL,
  telefono            VARCHAR(20)  NOT NULL,
  calle               VARCHAR(150) NOT NULL,
  colonia             VARCHAR(100) NOT NULL,
  ciudad              VARCHAR(80)  NOT NULL,
  estado              VARCHAR(80)  NOT NULL,
  cp                  CHAR(5)      NOT NULL,
  metodo_pago         ENUM('tarjeta','transferencia','oxxo') NOT NULL,
  referencia_pago     VARCHAR(30)  NOT NULL,
  INDEX idx_ped_fecha (fecha),
  CONSTRAINT fk_ped_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Partidas de cada pedido (se guarda nombre y precio al momento de la compra)
CREATE TABLE pedido_detalle (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pedido_id       INT UNSIGNED NOT NULL,
  producto_id     INT UNSIGNED NOT NULL,
  nombre_producto VARCHAR(120) NOT NULL,
  talla           ENUM('S','M','L','XL') NOT NULL,
  cantidad        INT UNSIGNED NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_det_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
  CONSTRAINT fk_det_producto FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

-- =============================================================
-- DATOS INICIALES
-- =============================================================
INSERT INTO ligas (id, nombre, pais) VALUES
(1, 'LaLiga', 'España'),
(2, 'Premier League', 'Inglaterra'),
(3, 'Serie A', 'Italia'),
(4, 'Bundesliga', 'Alemania'),
(5, 'Ligue 1', 'Francia'),
(6, 'Liga MX', 'México'),
(7, 'Selecciones Nacionales', 'Internacional');
INSERT INTO equipos (id, liga_id, nombre, tipo) VALUES
(1, 1, 'Real Madrid', 'club'),
(2, 1, 'FC Barcelona', 'club'),
(3, 2, 'Manchester United', 'club'),
(4, 2, 'Liverpool', 'club'),
(5, 2, 'Manchester City', 'club'),
(6, 2, 'Arsenal', 'club'),
(7, 2, 'Chelsea', 'club'),
(8, 3, 'Juventus', 'club'),
(9, 3, 'AC Milan', 'club'),
(10, 3, 'Inter de Milán', 'club'),
(11, 4, 'Bayern Múnich', 'club'),
(12, 4, 'Borussia Dortmund', 'club'),
(13, 5, 'Paris Saint-Germain', 'club'),
(14, 6, 'Club América', 'club'),
(15, 6, 'Chivas de Guadalajara', 'club'),
(16, 7, 'México', 'seleccion'),
(17, 7, 'Argentina', 'seleccion'),
(18, 7, 'Brasil', 'seleccion'),
(19, 7, 'España', 'seleccion'),
(20, 7, 'Francia', 'seleccion');
INSERT INTO productos (id, equipo_id, nombre, descripcion, temporada, version, precio, imagen, destacado, activo, creado_en) VALUES
(1, 1, 'Playera Real Madrid Local 25/26', 'Réplica de la playera Real Madrid con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2025/26', 'replica', 1499.00, 'assets/img/productos/playera-real-madrid-local-25-26.svg', 1, 1, '2026-08-04 10:00:00'),
(2, 2, 'Playera FC Barcelona Local 25/26', 'Réplica de la playera FC Barcelona con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2025/26', 'replica', 1499.00, 'assets/img/productos/playera-fc-barcelona-local-25-26.svg', 1, 1, '2026-08-07 10:00:00'),
(3, 3, 'Playera Manchester United Retro 98/99', 'Edición retro inspirada en la temporada 1998/99. Tela de algodón-poliéster con textura clásica, cuello tradicional y corte holgado como en la época.', '1998/99', 'retro', 1199.00, 'assets/img/productos/playera-manchester-united-retro-98-99.svg', 1, 1, '2026-08-10 10:00:00'),
(4, 4, 'Playera Liverpool Local 25/26', 'Réplica de la playera Liverpool con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2025/26', 'replica', 1449.00, 'assets/img/productos/playera-liverpool-local-25-26.svg', 0, 1, '2026-08-13 10:00:00'),
(5, 5, 'Playera Manchester City Local 25/26', 'Réplica de la playera Manchester City con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2025/26', 'replica', 1449.00, 'assets/img/productos/playera-manchester-city-local-25-26.svg', 0, 1, '2026-08-16 10:00:00'),
(6, 6, 'Playera Arsenal Local 25/26', 'Réplica de la playera Arsenal con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2025/26', 'replica', 1449.00, 'assets/img/productos/playera-arsenal-local-25-26.svg', 0, 1, '2026-08-19 10:00:00'),
(7, 7, 'Playera Chelsea Local 25/26', 'Réplica de la playera Chelsea con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2025/26', 'replica', 1399.00, 'assets/img/productos/playera-chelsea-local-25-26.svg', 0, 1, '2026-08-22 10:00:00'),
(8, 8, 'Playera Juventus Local 25/26', 'Réplica de la playera Juventus con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2025/26', 'replica', 1399.00, 'assets/img/productos/playera-juventus-local-25-26.svg', 0, 1, '2026-08-25 10:00:00'),
(9, 9, 'Playera AC Milan Retro 88/89', 'Edición retro inspirada en la temporada 1988/89. Tela de algodón-poliéster con textura clásica, cuello tradicional y corte holgado como en la época.', '1988/89', 'retro', 1149.00, 'assets/img/productos/playera-ac-milan-retro-88-89.svg', 1, 1, '2026-08-28 10:00:00'),
(10, 10, 'Playera Inter de Milán Local 25/26', 'Réplica de la playera Inter de Milán con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2025/26', 'replica', 1399.00, 'assets/img/productos/playera-inter-de-milan-local-25-26.svg', 0, 1, '2026-08-31 10:00:00'),
(11, 11, 'Playera Bayern Múnich Local 25/26', 'Réplica de la playera Bayern Múnich con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2025/26', 'replica', 1449.00, 'assets/img/productos/playera-bayern-munich-local-25-26.svg', 0, 1, '2026-09-03 10:00:00'),
(12, 12, 'Playera Borussia Dortmund Local 25/26', 'Réplica de la playera Borussia Dortmund con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2025/26', 'replica', 1349.00, 'assets/img/productos/playera-borussia-dortmund-local-25-26.svg', 0, 1, '2026-09-06 10:00:00'),
(13, 13, 'Playera Paris Saint-Germain Local 25/26', 'Réplica de la playera Paris Saint-Germain con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2025/26', 'replica', 1449.00, 'assets/img/productos/playera-paris-saint-germain-local-25-26.svg', 0, 1, '2026-09-09 10:00:00'),
(14, 14, 'Playera Club América Local 25/26', 'Réplica de la playera Club América con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2025/26', 'replica', 1299.00, 'assets/img/productos/playera-club-america-local-25-26.svg', 1, 1, '2026-09-12 10:00:00'),
(15, 15, 'Playera Chivas Local 25/26', 'Réplica de la playera Chivas de Guadalajara con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2025/26', 'replica', 1299.00, 'assets/img/productos/playera-chivas-local-25-26.svg', 1, 1, '2026-09-15 10:00:00'),
(16, 16, 'Playera Selección México Local 2026', 'Réplica de la playera México con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2026', 'replica', 1599.00, 'assets/img/productos/playera-seleccion-mexico-local-2026.svg', 1, 1, '2026-09-18 10:00:00'),
(17, 17, 'Playera Selección Argentina Retro 1986', 'Edición retro inspirada en la temporada 1986. Tela de algodón-poliéster con textura clásica, cuello tradicional y corte holgado como en la época.', '1986', 'retro', 1199.00, 'assets/img/productos/playera-seleccion-argentina-retro-1986.svg', 1, 1, '2026-09-21 10:00:00'),
(18, 18, 'Playera Selección Brasil Retro 1970', 'Edición retro inspirada en la temporada 1970. Tela de algodón-poliéster con textura clásica, cuello tradicional y corte holgado como en la época.', '1970', 'retro', 1199.00, 'assets/img/productos/playera-seleccion-brasil-retro-1970.svg', 0, 1, '2026-09-24 10:00:00'),
(19, 19, 'Playera Selección España Local 2026', 'Réplica de la playera España con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2026', 'replica', 1549.00, 'assets/img/productos/playera-seleccion-espana-local-2026.svg', 0, 1, '2026-09-27 10:00:00'),
(20, 20, 'Playera Selección Francia Local 2026', 'Réplica de la playera Francia con tela ligera de poliéster transpirable, corte regular y acabados cosidos. Ideal para el estadio o para el día a día.', '2026', 'replica', 1549.00, 'assets/img/productos/playera-seleccion-francia-local-2026.svg', 0, 1, '2026-09-30 10:00:00');
INSERT INTO inventario (producto_id, talla, stock) VALUES
(1, 'S', 3),
(1, 'M', 0),
(1, 'L', 10),
(1, 'XL', 8),
(2, 'S', 8),
(2, 'M', 5),
(2, 'L', 3),
(2, 'XL', 3),
(3, 'S', 0),
(3, 'M', 15),
(3, 'L', 0),
(3, 'XL', 0),
(4, 'S', 3),
(4, 'M', 8),
(4, 'L', 8),
(4, 'XL', 0),
(5, 'S', 8),
(5, 'M', 15),
(5, 'L', 8),
(5, 'XL', 20),
(6, 'S', 10),
(6, 'M', 0),
(6, 'L', 5),
(6, 'XL', 15),
(7, 'S', 12),
(7, 'M', 10),
(7, 'L', 5),
(7, 'XL', 8),
(8, 'S', 12),
(8, 'M', 3),
(8, 'L', 3),
(8, 'XL', 15),
(9, 'S', 3),
(9, 'M', 12),
(9, 'L', 12),
(9, 'XL', 10),
(10, 'S', 0),
(10, 'M', 20),
(10, 'L', 3),
(10, 'XL', 15),
(11, 'S', 3),
(11, 'M', 10),
(11, 'L', 12),
(11, 'XL', 8),
(12, 'S', 3),
(12, 'M', 0),
(12, 'L', 8),
(12, 'XL', 10),
(13, 'S', 3),
(13, 'M', 8),
(13, 'L', 3),
(13, 'XL', 15),
(14, 'S', 10),
(14, 'M', 20),
(14, 'L', 12),
(14, 'XL', 5),
(15, 'S', 12),
(15, 'M', 12),
(15, 'L', 8),
(15, 'XL', 10),
(16, 'S', 3),
(16, 'M', 5),
(16, 'L', 8),
(16, 'XL', 5),
(17, 'S', 20),
(17, 'M', 15),
(17, 'L', 10),
(17, 'XL', 8),
(18, 'S', 12),
(18, 'M', 0),
(18, 'L', 8),
(18, 'XL', 0),
(19, 'S', 12),
(19, 'M', 15),
(19, 'L', 10),
(19, 'XL', 3),
(20, 'S', 8),
(20, 'M', 12),
(20, 'L', 8),
(20, 'XL', 20);
-- Contraseñas de prueba: Admin123! (administrador) y Cliente123! (clientes)
INSERT INTO usuarios (id, nombre, email, password_hash, telefono, rol, creado_en) VALUES
(1, 'Dafne Cirne Hernández', 'admin@wispysjerseys.mx', '$2y$10$q4Bvae9VTfkKxflEok50wObFwzV3CUoHJccd3tZe7KMOLsiS07ayS', '2221234567', 'admin', '2026-08-01 09:00:00'),
(2, 'Carlos Méndez Ruiz', 'cliente@correo.com', '$2y$10$klygLhJb4LmMZLBDO33s1OIZMS0zcmM0.iJpoYM0SnmMk8uczzi/W', '2229876543', 'cliente', '2026-08-01 09:00:00'),
(3, 'Ana Lucía Torres', 'ana.torres@correo.com', '$2y$10$zYcN6Maq/ABUDO2vXvDp0uoIz5g3.QQDvI/2YdnbuWUaPrGbW4M4u', '2225550101', 'cliente', '2026-08-01 09:00:00'),
(4, 'Jorge Ramírez Soto', 'jorge.ramirez@correo.com', '$2y$10$YH1lMLLTM/8Z2e2VX1lVXeNh9mGl1gXfnFO7.jpLpWnsWEma1REsq', '2225550202', 'cliente', '2026-08-01 09:00:00');
INSERT INTO pedidos (id, usuario_id, fecha, subtotal, costo_envio, total, estatus, nombre_destinatario, telefono, calle, colonia, ciudad, estado, cp, metodo_pago, referencia_pago) VALUES
(1, 3, '2026-09-10 14:00:00', 5696.00, 149.00, 5845.00, 'entregado', 'Ana Lucía Torres', '2225550101', 'Calle 14 Sur 3302', 'Volcanes', 'Puebla', 'Puebla', '72410', 'oxxo', 'SIM-107919'),
(2, 3, '2026-09-15 15:00:00', 1199.00, 149.00, 1348.00, 'entregado', 'Ana Lucía Torres', '2225550101', 'Calle 14 Sur 3302', 'Volcanes', 'Puebla', 'Puebla', '72410', 'tarjeta', 'SIM-115838'),
(3, 2, '2026-09-20 14:00:00', 6845.00, 149.00, 6994.00, 'entregado', 'Carlos Méndez Ruiz', '2229876543', 'Av. Reforma 1520', 'Centro', 'Puebla', 'Puebla', '72000', 'oxxo', 'SIM-123757'),
(4, 4, '2026-09-25 20:00:00', 2898.00, 149.00, 3047.00, 'entregado', 'Jorge Ramírez Soto', '2225550202', 'Blvd. Atlixcáyotl 5208', 'Angelópolis', 'Puebla', 'Puebla', '72830', 'tarjeta', 'SIM-131676'),
(5, 4, '2026-10-03 20:00:00', 1199.00, 149.00, 1348.00, 'entregado', 'Jorge Ramírez Soto', '2225550202', 'Blvd. Atlixcáyotl 5208', 'Angelópolis', 'Puebla', 'Puebla', '72830', 'oxxo', 'SIM-139595'),
(6, 4, '2026-10-08 14:00:00', 5296.00, 149.00, 5445.00, 'entregado', 'Jorge Ramírez Soto', '2225550202', 'Blvd. Atlixcáyotl 5208', 'Angelópolis', 'Puebla', 'Puebla', '72830', 'transferencia', 'SIM-147514'),
(7, 2, '2026-10-13 17:00:00', 2898.00, 149.00, 3047.00, 'entregado', 'Carlos Méndez Ruiz', '2229876543', 'Av. Reforma 1520', 'Centro', 'Puebla', 'Puebla', '72000', 'tarjeta', 'SIM-155433'),
(8, 4, '2026-10-20 14:00:00', 6145.00, 149.00, 6294.00, 'entregado', 'Jorge Ramírez Soto', '2225550202', 'Blvd. Atlixcáyotl 5208', 'Angelópolis', 'Puebla', 'Puebla', '72830', 'transferencia', 'SIM-163352'),
(9, 4, '2026-10-27 19:00:00', 5946.00, 149.00, 6095.00, 'enviado', 'Jorge Ramírez Soto', '2225550202', 'Blvd. Atlixcáyotl 5208', 'Angelópolis', 'Puebla', 'Puebla', '72830', 'tarjeta', 'SIM-171271'),
(10, 2, '2026-10-31 15:00:00', 1499.00, 149.00, 1648.00, 'enviado', 'Carlos Méndez Ruiz', '2229876543', 'Av. Reforma 1520', 'Centro', 'Puebla', 'Puebla', '72000', 'oxxo', 'SIM-179190'),
(11, 2, '2026-11-08 19:00:00', 1199.00, 149.00, 1348.00, 'pagado', 'Carlos Méndez Ruiz', '2229876543', 'Av. Reforma 1520', 'Centro', 'Puebla', 'Puebla', '72000', 'tarjeta', 'SIM-187109'),
(12, 3, '2026-11-15 15:00:00', 2898.00, 149.00, 3047.00, 'pagado', 'Ana Lucía Torres', '2225550101', 'Calle 14 Sur 3302', 'Volcanes', 'Puebla', 'Puebla', '72410', 'transferencia', 'SIM-195028'),
(13, 3, '2026-11-21 19:00:00', 1449.00, 149.00, 1598.00, 'cancelado', 'Ana Lucía Torres', '2225550101', 'Calle 14 Sur 3302', 'Volcanes', 'Puebla', 'Puebla', '72410', 'oxxo', 'SIM-202947');
INSERT INTO pedido_detalle (pedido_id, producto_id, nombre_producto, talla, cantidad, precio_unitario) VALUES
(1, 5, 'Playera Manchester City Local 25/26', 'L', 2, 1449.00),
(1, 8, 'Playera Juventus Local 25/26', 'XL', 2, 1399.00),
(2, 17, 'Playera Selección Argentina Retro 1986', 'S', 1, 1199.00),
(3, 20, 'Playera Selección Francia Local 2026', 'XL', 1, 1549.00),
(3, 3, 'Playera Manchester United Retro 98/99', 'L', 2, 1199.00),
(3, 13, 'Playera Paris Saint-Germain Local 25/26', 'S', 2, 1449.00),
(4, 11, 'Playera Bayern Múnich Local 25/26', 'XL', 1, 1449.00),
(4, 4, 'Playera Liverpool Local 25/26', 'XL', 1, 1449.00),
(5, 17, 'Playera Selección Argentina Retro 1986', 'L', 1, 1199.00),
(6, 6, 'Playera Arsenal Local 25/26', 'S', 2, 1449.00),
(6, 18, 'Playera Selección Brasil Retro 1970', 'L', 2, 1199.00),
(7, 8, 'Playera Juventus Local 25/26', 'S', 1, 1399.00),
(7, 2, 'Playera FC Barcelona Local 25/26', 'XL', 1, 1499.00),
(8, 18, 'Playera Selección Brasil Retro 1970', 'XL', 2, 1199.00),
(8, 6, 'Playera Arsenal Local 25/26', 'M', 1, 1449.00),
(8, 9, 'Playera AC Milan Retro 88/89', 'L', 2, 1149.00),
(9, 4, 'Playera Liverpool Local 25/26', 'L', 1, 1449.00),
(9, 8, 'Playera Juventus Local 25/26', 'M', 1, 1399.00),
(9, 19, 'Playera Selección España Local 2026', 'M', 2, 1549.00),
(10, 2, 'Playera FC Barcelona Local 25/26', 'S', 1, 1499.00),
(11, 18, 'Playera Selección Brasil Retro 1970', 'XL', 1, 1199.00),
(12, 4, 'Playera Liverpool Local 25/26', 'XL', 2, 1449.00),
(13, 4, 'Playera Liverpool Local 25/26', 'XL', 1, 1449.00);
