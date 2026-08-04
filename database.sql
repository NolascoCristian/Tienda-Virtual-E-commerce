-- ============================================================
-- StyleShoes - Base de Datos Limpia (Producción)
-- Última actualización: 2026-06-24
-- ============================================================
-- Servidor: 127.0.0.1 (XAMPP / MariaDB)
-- Base de datos: styleshoes
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `styleshoes`
--
CREATE DATABASE IF NOT EXISTS `styleshoes` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `styleshoes`;

-- --------------------------------------------------------
--
-- Estructura de tabla para la tabla `configuraciones`
--
DROP TABLE IF EXISTS `pedido_items`;
DROP TABLE IF EXISTS `pedidos`;
DROP TABLE IF EXISTS `producto_tallas`;
DROP TABLE IF EXISTS `productos`;
DROP TABLE IF EXISTS `tallas`;
DROP TABLE IF EXISTS `categorias`;
DROP TABLE IF EXISTS `usuarios`;
DROP TABLE IF EXISTS `configuraciones`;

CREATE TABLE `configuraciones` (
  `clave` varchar(50) NOT NULL,
  `valor` varchar(255) NOT NULL,
  PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `configuraciones` (`clave`, `valor`) VALUES
('costo_envio_base', '15.00'),
('envio_gratis_limite', '200.00'),
('whatsapp_tienda', '51987654321');

-- --------------------------------------------------------
--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `departamento` varchar(100) DEFAULT NULL,
  `ciudad` varchar(100) DEFAULT NULL,
  `rol` varchar(20) DEFAULT 'cliente',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Usuario administrador inicial (contraseña: admin123)
--
INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password`, `rol`) VALUES
(1, 'Administrador', 'admin@styleshoes.com', '$2y$10$RDUhcaDz56NFww0OPNfVu.QngT75UIxvgjBfXbEAyRuWjujaB.vHy', 'admin');

-- --------------------------------------------------------
--
-- Estructura de tabla para la tabla `categorias`
--

CREATE TABLE `categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categorias` (`id`, `nombre`, `slug`, `descripcion`) VALUES
(1, 'Zapatillas', 'zapatillas', 'Calzado deportivo y urbano de tendencia.'),
(2, 'Sandalias', 'sandalias', 'Sandalias cómodas y elegantes para verano.'),
(3, 'Zapatos de Vestir', 'zapatos-vestir', 'Zapatos formales y elegantes para caballero y dama.'),
(4, 'Tacos', 'tacos', 'Tacos altos y stilettos premium.');

-- --------------------------------------------------------
--
-- Estructura de tabla para la tabla `tallas`
--

CREATE TABLE `tallas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `talla` varchar(10) NOT NULL,
  `descripcion` varchar(100) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `talla` (`talla`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tallas` (`id`, `talla`, `descripcion`) VALUES
(1, '35', 'Talla estándar 35'),
(2, '36', 'Talla estándar 36'),
(3, '37', 'Talla estándar 37'),
(4, '38', 'Talla estándar 38'),
(5, '39', 'Talla estándar 39'),
(6, '40', 'Talla estándar 40'),
(7, '41', 'Talla estándar 41'),
(8, '42', 'Talla estándar 42');

-- --------------------------------------------------------
--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `imagen` varchar(255) NOT NULL,
  `imagen_hover` varchar(255) DEFAULT NULL,
  `categoria` varchar(50) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `destacado` tinyint(1) DEFAULT 0,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `productos` (`id`, `nombre`, `descripcion`, `precio`, `imagen`, `imagen_hover`, `categoria`, `stock`, `destacado`) VALUES
(1, 'Zapatilla Urban White Platform', 'Zapatillas urbanas de plataforma con diseño minimalista. Elaboradas con materiales eco-amigables, suela antideslizante y máxima comodidad para el día a día. Ideales para un look urbano y casual de tendencia.', 189.90, 'zapatilla_urban.jpg', 'zapatilla_urban_hover.jpg', 'zapatillas', 45, 1),
(2, 'Sandalia Nude Chic Verano', 'Sandalias de cuero sintético premium en tono nude. Diseño de tiras delgadas cruzadas con hebilla ajustable. Suela de corcho ligera y cómoda para paseos por la tarde o días de playa.', 99.90, 'sandalia_nude.jpg', 'sandalia_nude_hover.jpg', 'sandalias', 32, 1),
(3, 'Zapato Oxford Classic Cuero', 'Zapatos de vestir tipo Oxford en cuero genuino color marrón tabaco. Acabados artesanales y costuras reforzadas. Ideales para eventos formales, reuniones de negocios o un look elegante de oficina.', 249.90, 'zapato_oxford.jpg', 'zapato_oxford_hover.jpg', 'zapatos-vestir', 18, 0),
(4, 'Taco Stiletto Glam Negro', 'Tacos altos estilo Stiletto de 9 cm con acabado de gamuza fina. Punta fina y plantilla acolchada \"comfort-step\" para lucir espectacular en fiestas y compromisos sin perder comodidad.', 179.90, 'taco_stiletto.jpg', 'taco_stiletto_hover.jpg', 'tacos', 25, 1),
(5, 'Zapatilla Running Neo-Boost', 'Zapatillas deportivas para running con tecnología de amortiguación activa y malla transpirable. Máxima ligereza y tracción en todo tipo de terreno para tus rutinas diarias de ejercicio.', 219.90, 'zapatilla_running.jpg', 'zapatilla_running_hover.jpg', 'zapatillas', 50, 0),
(6, 'Sandalia Plataforma Yute', 'Sandalias con plataforma de yute tejido a mano y capellada textil premium. Un estilo bohemio-chic que combina perfectamente con vestidos veraniegos y shorts.', 129.90, 'sandalia_yute.jpg', 'sandalia_yute_hover.jpg', 'sandalias', 20, 0),
(7, 'Taco Bloque Ante Rosado', 'Tacos de bloque medio (6 cm) en color rosado pastel. Brindan excelente estabilidad y un toque sofisticado y romántico para cualquier ocasión semi-formal.', 159.90, 'taco_bloque.jpg', 'taco_bloque_hover.jpg', 'tacos', 14, 0),
(8, 'Mocasín Premium Cuero Negro', 'Mocasines clásicos de cuero vacuno con detalle de hebilla metálica dorada. Plantilla acolchada para máxima suavidad al caminar. La combinación perfecta de estilo casual y formal.', 229.90, 'zapato_mocasin.jpg', 'zapato_mocasin_hover.jpg', 'zapatos-vestir', 22, 1);

-- --------------------------------------------------------
--
-- Estructura de tabla para la tabla `producto_tallas`
--

CREATE TABLE `producto_tallas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) NOT NULL,
  `talla` varchar(10) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_producto_talla` (`producto_id`, `talla`),
  CONSTRAINT `producto_tallas_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `producto_tallas` (`producto_id`, `talla`, `stock`) VALUES
-- Zapatilla Urban White Platform (#1)
(1, '38', 10), (1, '39', 15), (1, '40', 0), (1, '41', 12), (1, '42', 8),
-- Sandalia Nude Chic Verano (#2)
(2, '35', 5), (2, '36', 0), (2, '37', 12), (2, '38', 10), (2, '39', 5),
-- Zapato Oxford Classic Cuero (#3)
(3, '38', 4), (3, '39', 6), (3, '40', 0), (3, '41', 5), (3, '42', 3),
-- Taco Stiletto Glam Negro (#4)
(4, '35', 6), (4, '36', 8), (4, '37', 0), (4, '38', 7), (4, '39', 4),
-- Zapatilla Running Neo-Boost (#5)
(5, '38', 12), (5, '39', 10), (5, '40', 15), (5, '41', 10), (5, '42', 3),
-- Sandalia Plataforma Yute (#6)
(6, '35', 4), (6, '36', 6), (6, '37', 8), (6, '38', 0), (6, '39', 2),
-- Taco Bloque Ante Rosado (#7)
(7, '35', 3), (7, '36', 4), (7, '37', 3), (7, '38', 4), (7, '39', 0),
-- Mocasín Premium Cuero Negro (#8)
(8, '38', 5), (8, '39', 5), (8, '40', 0), (8, '41', 8), (8, '42', 4);

-- --------------------------------------------------------
--
-- Estructura de tabla para la tabla `pedidos`
--

CREATE TABLE `pedidos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_nombre` varchar(150) NOT NULL,
  `cliente_telefono` varchar(20) NOT NULL,
  `cliente_direccion` varchar(255) NOT NULL,
  `cliente_departamento` varchar(100) NOT NULL,
  `cliente_ciudad` varchar(100) NOT NULL,
  `metodo_pago` varchar(50) NOT NULL,
  `notas` text DEFAULT NULL,
  `total` decimal(10,2) NOT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'pendiente',
  `usuario_id` int(11) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `pedidos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- No hay pedidos iniciales (los pedidos se generan desde la tienda)

-- --------------------------------------------------------
--
-- Estructura de tabla para la tabla `pedido_items`
--

CREATE TABLE `pedido_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pedido_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `producto_nombre` varchar(150) NOT NULL,
  `talla` varchar(10) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `pedido_id` (`pedido_id`),
  CONSTRAINT `pedido_items_ibfk_1` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- No hay items iniciales (se generan con cada pedido)

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
