<?php
session_start();
// Incluir conexión a base de datos
require_once 'config/db.php';

// Definir categorías válidas y la activa
$categorias = [
    'todos' => 'Todos'
];

try {
    $stmtCats = $pdo->query("SELECT slug, nombre FROM categorias ORDER BY id ASC");
    while ($cat = $stmtCats->fetch()) {
        $categorias[$cat['slug']] = $cat['nombre'];
    }
} catch (\PDOException $e) {
    // Fallback si la tabla no existe o falla
    $categorias = [
        'todos' => 'Todos',
        'zapatillas' => 'Zapatillas',
        'sandalias' => 'Sandalias',
        'zapatos-vestir' => 'Zapatos de Vestir',
        'tacos' => 'Tacos'
    ];
}


$categoria_activa = isset($_GET['categoria']) && array_key_type_exists($_GET['categoria'], $categorias) ? $_GET['categoria'] : 'todos';

// Consultar productos según categoría
try {
    if ($categoria_activa === 'todos') {
        $stmt = $pdo->query("SELECT * FROM productos ORDER BY destacado DESC, id DESC");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM productos WHERE categoria = ? ORDER BY id DESC");
        $stmt->execute([$categoria_activa]);
    }
    $productos = $stmt->fetchAll();
} catch (\PDOException $e) {
    // Si la tabla no existe aún, mostraremos un mensaje amigable o una lista vacía para no romper la UI.
    $productos = [];
    $db_error = $e->getMessage();
}

// Función auxiliar para verificar claves en PHP
function array_key_type_exists($key, $array) {
    return array_key_exists($key, $array);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StyleShoes | Calzado Premium en Perú</title>
    <meta name="description" content="Descubre la nueva colección de calzado de StyleShoes en Perú: zapatillas urbanas, sandalias, zapatos de vestir y tacos elegantes con envío a todo el país.">
    <!-- CSS principal -->
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Iconos FontAwesome para UI -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- CABECERA (HEADER) -->
    <header class="site-header">
        <div class="container header-container">
            <a href="index.php" class="logo">
                <img src="assets/img/logo.png" alt="StyleShoes Logo" class="logo-img" onerror="this.style.display='none'">
                <div class="logo-text">
                    StyleShoes
                    <span>PREMIUM SNEAKERS & URBAN WEAR</span>
                </div>
            </a>
            
            <nav class="main-nav">
                <a href="index.php" class="nav-link <?php echo $categoria_activa === 'todos' ? 'active' : ''; ?>">Inicio</a>
                <?php foreach ($categorias as $key => $label): 
                    if ($key === 'todos') continue;
                ?>
                    <a href="index.php?categoria=<?php echo $key; ?>" class="nav-link <?php echo $categoria_activa === $key ? 'active' : ''; ?>">
                        <?php echo $label; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            
            <div class="header-actions">
                <?php if (isset($_SESSION['cliente_id'])): ?>
                    <a href="mi-cuenta.php" class="icon-btn" title="Mi Cuenta" style="display:flex; align-items:center; gap: 6px; font-size:0.75rem; font-weight:600; color:var(--accent);">
                        <i class="fa-solid fa-user-circle" style="font-size: 1.3rem;"></i> Hola, <?php echo htmlspecialchars(explode(' ', $_SESSION['cliente_nombre'])[0]); ?>
                    </a>
                <?php else: ?>
                    <a href="login-cliente.php" class="icon-btn" title="Iniciar Sesión / Registrarse">
                        <i class="fa-regular fa-user-circle" style="font-size: 1.3rem;"></i>
                    </a>
                <?php endif; ?>
                <a href="carrito.php" class="icon-btn" title="Ver Carrito">
                    <i class="fa-solid fa-bag-shopping" style="font-size: 1.3rem;"></i>
                    <span class="cart-count">0</span>
                </a>
            </div>
        </div>
    </header>

    <?php if ($categoria_activa === 'todos'): ?>
    <!-- HERO BANNER (Solo en Home principal) -->
    <section class="hero-section">
        <div class="container hero-grid">
            <div class="hero-content">
                <span class="hero-tag">Nueva Colección 2026</span>
                <h1 class="hero-title">Tu mejor <span>elección</span> en calzado</h1>
                <p class="hero-desc">Luce espectacular con nuestra colección de calzado premium. Diseños modernos con materiales seleccionados para darte el mejor estilo y comodidad en Lima y todo el Perú.</p>
                <a href="#catalogo" class="btn btn-primary">Comprar Ahora</a>
            </div>
            <div class="hero-image-wrapper">
                <img src="assets/img/portada_hero.jpg" alt="StyleShoes Colección" class="hero-img" onerror="this.src='https://placehold.co/600x400?text=StyleShoes+Coleccion'">
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- SECCIÓN CATÁLOGO -->
    <main class="container" id="catalogo" style="padding-top: 20px;">
        
        <!-- Filtros por Categoría -->
        <div class="categories-filter">
            <?php foreach ($categorias as $key => $label): ?>
                <a href="index.php?categoria=<?php echo $key; ?>#catalogo" 
                   class="filter-btn <?php echo $categoria_activa === $key ? 'active' : ''; ?>">
                    <?php echo $label; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="section-title-container">
            <h2 class="section-title">
                <?php 
                if ($categoria_activa === 'todos') {
                    echo 'Colección Destacada';
                } else {
                    echo 'Categoría: ' . $categorias[$categoria_activa];
                }
                ?>
            </h2>
        </div>

        <!-- Manejo de errores de base de datos local -->
        <?php if (isset($db_error)): ?>
            <div style="background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; padding: 20px; text-align: center; margin: 40px 0; border-radius: 4px;">
                <p><strong>Aviso de Configuración:</strong> Parece que la base de datos aún no ha sido inicializada en XAMPP.</p>
                <p style="font-size: 0.85rem; margin-top: 8px;">Por favor, importa el archivo <code style="background-color: rgba(0,0,0,0.05); padding: 2px 4px;">database.sql</code> en phpMyAdmin para crear la tabla <code style="background-color: rgba(0,0,0,0.05); padding: 2px 4px;">productos</code> y ver los productos cargados dinámicamente.</p>
            </div>
        <?php elseif (empty($productos)): ?>
            <div style="text-align: center; padding: 60px 0;">
                <p style="color: var(--text-muted);">No se encontraron productos disponibles en esta categoría.</p>
                <a href="admin/dashboard.php?route=productos_add" class="btn btn-outline" style="margin-top: 20px;">Agregar un Producto</a>
            </div>
        <?php else: ?>
            <!-- GRID DE PRODUCTOS -->
            <div class="product-grid">
                <?php foreach ($productos as $producto): ?>
                    <article class="product-card">
                        <?php if ($producto['destacado'] == 1): ?>
                            <span class="product-badge">Top Ventas</span>
                        <?php endif; ?>
                        
                        <div class="product-image-container">
                            <a href="producto.php?id=<?php echo $producto['id']; ?>">
                                <img src="assets/img/<?php echo htmlspecialchars($producto['imagen']); ?>" 
                                     alt="<?php echo htmlspecialchars($producto['nombre']); ?>" 
                                     class="product-image primary"
                                     onerror="this.src='https://placehold.co/300x400?text=<?php echo urlencode($producto['nombre']); ?>'">
                                <?php if (!empty($producto['imagen_hover'])): ?>
                                    <img src="assets/img/<?php echo htmlspecialchars($producto['imagen_hover']); ?>" 
                                         alt="<?php echo htmlspecialchars($producto['nombre']); ?>" 
                                         class="product-image hover-img"
                                         onerror="this.style.display='none'">
                                <?php endif; ?>
                            </a>
                            <div class="product-action-overlay">
                                <a href="producto.php?id=<?php echo $producto['id']; ?>" class="btn-quick-add">
                                    Ver Detalle
                                </a>
                            </div>
                        </div>
                        
                        <div class="product-info">
                            <span class="product-category"><?php echo ucfirst(str_replace('-', ' ', $producto['categoria'])); ?></span>
                            <h3 class="product-name">
                                <a href="producto.php?id=<?php echo $producto['id']; ?>">
                                    <?php echo htmlspecialchars($producto['nombre']); ?>
                                </a>
                            </h3>
                            <div class="product-price">S/ <?php echo number_format($producto['precio'], 2); ?></div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </main>

    <!-- PIE DE PÁGINA (FOOTER) -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <h3 class="footer-title">StyleShoes</h3>
                    <p class="footer-desc">Ofrecemos calzado premium de última tendencia en Perú. Comodidad y diseño Zara/Shein adaptado al mercado nacional con atención personalizada.</p>
                </div>
                <div>
                    <h3 class="footer-title">Categorías</h3>
                    <ul class="footer-links">
                        <li><a href="index.php?categoria=zapatillas">Zapatillas</a></li>
                        <li><a href="index.php?categoria=sandalias">Sandalias</a></li>
                        <li><a href="index.php?categoria=zapatos-vestir">Zapatos de Vestir</a></li>
                        <li><a href="index.php?categoria=tacos">Tacos</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="footer-title">Servicio al Cliente</h3>
                    <ul class="footer-links">
                        <li><a href="https://wa.me/51987654321" target="_blank">Contacto WhatsApp</a></li>
                        <li><a href="#">Guía de Tallas</a></li>
                        <li><a href="#">Políticas de Cambio</a></li>
                        <li><a href="#">Envíos a Provincia</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="footer-title">Medios de Pago</h3>
                    <p class="footer-desc" style="margin-bottom: 12px;">Aceptamos Yape, Plin, Transferencias Bancarias (BCP, BBVA, Interbank) y Pago contra entrega.</p>
                    <div style="display: flex; gap: 10px; font-size: 1.5rem; color: #b0b0b0;">
                        <i class="fa-solid fa-money-bill-transfer" title="Yape/Plin"></i>
                        <i class="fa-solid fa-credit-card" title="Tarjetas"></i>
                        <i class="fa-solid fa-truck-ramp-box" title="Contraentrega"></i>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 StyleShoes. Todos los derechos reservados. Diseñado para alta conversión en Perú.</p>
                <div style="display: flex; gap: 16px;">
                    <a href="#"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#"><i class="fa-brands fa-tiktok"></i></a>
                </div>
            </div>
        </div>
    </footer>

    <!-- BOTÓN FLOTANTE WHATSAPP -->
    <a href="https://wa.me/51987654321?text=Hola%20StyleShoes!%20Quiero%20hacer%20una%20consulta." 
       class="wa-float-btn" target="_blank" title="Consultar por WhatsApp">
        <i class="fa-brands fa-whatsapp"></i>
    </a>

    <!-- BARRA NAVEGACIÓN INFERIOR (PERSISTENTE EN MÓVILES) -->
    <div class="mobile-nav-bar">
        <div class="mobile-nav-items">
            <a href="index.php" class="mobile-nav-item <?php echo $categoria_activa === 'todos' ? 'active' : ''; ?>">
                <i class="fa-solid fa-house"></i>
                Inicio
            </a>
            <a href="index.php?categoria=zapatillas" class="mobile-nav-item <?php echo $categoria_activa === 'zapatillas' ? 'active' : ''; ?>">
                <i class="fa-solid fa-shoe-prints"></i>
                Zapatillas
            </a>
            <a href="index.php?categoria=tacos" class="mobile-nav-item <?php echo $categoria_activa === 'tacos' ? 'active' : ''; ?>">
                <i class="fa-solid fa-shoe-prints" style="transform: rotate(-30deg);"></i>
                Tacos
            </a>
            <a href="carrito.php" class="mobile-nav-item" style="position: relative;">
                <i class="fa-solid fa-bag-shopping"></i>
                Bolsa
                <span class="cart-count" style="position: absolute; top: 4px; right: 12px; margin: 0;">0</span>
            </a>
        </div>
    </div>

    <!-- CONFIGURACIÓN DINÁMICA DE TIENDA (PHP → JS) -->
    <script>
        const STORES_CONFIG = {
            whatsapp: '<?php echo $config["whatsapp_tienda"]; ?>',
            envio_limite: <?php echo floatval($config["envio_gratis_limite"]); ?>,
            envio_costo: <?php echo floatval($config["costo_envio_base"]); ?>
        };
    </script>
    <!-- SCRIPTS -->
    <script src="assets/js/cart.js"></script>

</body>
</html>
