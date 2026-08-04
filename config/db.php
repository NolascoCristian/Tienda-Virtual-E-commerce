<?php
/**
 * Configuración de la Base de Datos para StyleShoes
 */

$host = 'localhost';
$db   = 'styleshoes';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Si la base de datos no existe, intentar crearla
    try {
        $temp_pdo = new PDO("mysql:host=$host;charset=$charset", $user, $pass, $options);
        $temp_pdo->exec("CREATE DATABASE IF NOT EXISTS styleshoes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (\PDOException $ex) {
        die("Error de conexión a la base de datos: " . $e->getMessage());
    }
}

// --- MIGRACIÓN AUTOMÁTICA DE TABLAS ---

// 1. Tabla CONFIGURACIONES
try {
    $pdo->query("SELECT 1 FROM configuraciones LIMIT 1");
} catch (\PDOException $e) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS configuraciones (
            clave VARCHAR(50) PRIMARY KEY,
            valor VARCHAR(255) NOT NULL
        )");
        $pdo->exec("INSERT IGNORE INTO configuraciones (clave, valor) VALUES 
        ('whatsapp_tienda', '51987654321'),
        ('envio_gratis_limite', '200.00'),
        ('costo_envio_base', '15.00')");
    } catch (\PDOException $ex) {}
}

// Cargar configuraciones globales
$config = [
    'whatsapp_tienda' => '51987654321',
    'envio_gratis_limite' => '200.00',
    'costo_envio_base' => '15.00'
];
try {
    $stmtConfig = $pdo->query("SELECT clave, valor FROM configuraciones");
    while ($row = $stmtConfig->fetch()) {
        $config[$row['clave']] = $row['valor'];
    }
} catch (\PDOException $e) {}

// 2. Tabla USUARIOS
try {
    $pdo->query("SELECT 1 FROM usuarios LIMIT 1");
} catch (\PDOException $e) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(150) NOT NULL,
            email VARCHAR(150) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            telefono VARCHAR(20) DEFAULT NULL,
            direccion VARCHAR(255) DEFAULT NULL,
            departamento VARCHAR(100) DEFAULT NULL,
            ciudad VARCHAR(100) DEFAULT NULL,
            rol VARCHAR(20) DEFAULT 'cliente',
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Crear administrador inicial
        $admin_email = 'admin@styleshoes.com';
        $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
        $stmtInsertAdmin = $pdo->prepare("INSERT IGNORE INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, 'admin')");
        $stmtInsertAdmin->execute(['Administrador', $admin_email, $admin_pass]);
    } catch (\PDOException $ex) {}
}

// 3. Tabla CATEGORIAS
try {
    $pdo->query("SELECT 1 FROM categorias LIMIT 1");
} catch (\PDOException $e) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS categorias (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(100) NOT NULL UNIQUE,
            slug VARCHAR(100) NOT NULL UNIQUE,
            descripcion TEXT,
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("INSERT IGNORE INTO categorias (nombre, slug, descripcion) VALUES
        ('Zapatillas', 'zapatillas', 'Calzado deportivo y urbano de tendencia.'),
        ('Sandalias', 'sandalias', 'Sandalias cómodas y elegantes para verano.'),
        ('Zapatos de Vestir', 'zapatos-vestir', 'Zapatos formales y elegantes para caballero y dama.'),
        ('Tacos', 'tacos', 'Tacos altos y stilettos premium.')");
    } catch (\PDOException $ex) {}
}

// 4. Tabla TALLAS
try {
    $pdo->query("SELECT 1 FROM tallas LIMIT 1");
} catch (\PDOException $e) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS tallas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            talla VARCHAR(10) NOT NULL UNIQUE,
            descripcion VARCHAR(100) DEFAULT NULL,
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("INSERT IGNORE INTO tallas (talla, descripcion) VALUES
        ('35', 'Talla estándar 35'),
        ('36', 'Talla estándar 36'),
        ('37', 'Talla estándar 37'),
        ('38', 'Talla estándar 38'),
        ('39', 'Talla estándar 39'),
        ('40', 'Talla estándar 40'),
        ('41', 'Talla estándar 41'),
        ('42', 'Talla estándar 42')");
    } catch (\PDOException $ex) {}
}

// 5. Tabla PRODUCTOS
try {
    $pdo->query("SELECT 1 FROM productos LIMIT 1");
} catch (\PDOException $e) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS productos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(150) NOT NULL,
            descripcion TEXT NOT NULL,
            precio DECIMAL(10,2) NOT NULL,
            imagen VARCHAR(255) NOT NULL,
            imagen_hover VARCHAR(255) DEFAULT NULL,
            categoria VARCHAR(50) NOT NULL,
            stock INT NOT NULL DEFAULT 0,
            destacado TINYINT(1) DEFAULT 0,
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    } catch (\PDOException $ex) {}
}

// 6. Tabla PRODUCTO_TALLAS
try {
    $pdo->query("SELECT 1 FROM producto_tallas LIMIT 1");
} catch (\PDOException $e) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS producto_tallas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            producto_id INT NOT NULL,
            talla VARCHAR(10) NOT NULL,
            stock INT NOT NULL DEFAULT 0,
            FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
            UNIQUE KEY uq_producto_talla (producto_id, talla)
        )");
    } catch (\PDOException $ex) {}
}

// 7. Tabla PEDIDOS (con relacion de usuario)
try {
    $pdo->query("SELECT 1 FROM pedidos LIMIT 1");
} catch (\PDOException $e) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            cliente_nombre VARCHAR(150) NOT NULL,
            cliente_telefono VARCHAR(20) NOT NULL,
            cliente_direccion VARCHAR(255) NOT NULL,
            cliente_departamento VARCHAR(100) NOT NULL,
            cliente_ciudad VARCHAR(100) NOT NULL,
            metodo_pago VARCHAR(50) NOT NULL,
            notas TEXT,
            total DECIMAL(10,2) NOT NULL,
            estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
            usuario_id INT DEFAULT NULL,
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
        )");
    } catch (\PDOException $ex) {}
}

// Verificar si existe la columna usuario_id en la tabla pedidos (si la tabla ya existía de antes)
try {
    $pdo->query("SELECT usuario_id FROM pedidos LIMIT 1");
} catch (\PDOException $e) {
    try {
        $pdo->exec("ALTER TABLE pedidos ADD COLUMN usuario_id INT DEFAULT NULL");
        $pdo->exec("ALTER TABLE pedidos ADD FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL");
    } catch (\PDOException $ex) {}
}

// 8. Tabla PEDIDO_ITEMS
try {
    $pdo->query("SELECT 1 FROM pedido_items LIMIT 1");
} catch (\PDOException $e) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS pedido_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            pedido_id INT NOT NULL,
            producto_id INT NOT NULL,
            producto_nombre VARCHAR(150) NOT NULL,
            talla VARCHAR(10) NOT NULL,
            cantidad INT NOT NULL,
            precio DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE
        )");
    } catch (\PDOException $ex) {}
}
?>
