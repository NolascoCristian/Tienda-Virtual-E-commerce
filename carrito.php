<?php
session_start();
require_once 'config/db.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tu Bolsa de Compras | StyleShoes</title>
    <meta name="description" content="Revisa los productos en tu carrito de compras de StyleShoes y finaliza tu pedido de calzado premium.">
    <!-- CSS principal -->
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Iconos FontAwesome -->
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
                <a href="index.php" class="nav-link">Inicio</a>
                <a href="index.php?categoria=zapatillas" class="nav-link">Zapatillas</a>
                <a href="index.php?categoria=sandalias" class="nav-link">Sandalias</a>
                <a href="index.php?categoria=zapatos-vestir" class="nav-link">Zapatos</a>
                <a href="index.php?categoria=tacos" class="nav-link">Tacos</a>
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
                <a href="carrito.php" class="icon-btn active" title="Ver Carrito">
                    <i class="fa-solid fa-bag-shopping" style="font-size: 1.3rem;"></i>
                    <span class="cart-count">0</span>
                </a>
            </div>
        </div>
    </header>

    <!-- CUERPO DEL CARRITO -->
    <main class="container" style="min-height: 75vh;">
        <section class="cart-page-section">
            <h1 style="font-family: var(--font-serif); font-size: 2.2rem; font-weight: 400; margin-bottom: 40px; border-bottom: 1px solid var(--border-color); padding-bottom: 20px;">
                Bolsa de Compras
            </h1>
            
            <div class="cart-grid">
                <!-- Contenedor dinámico de productos del carrito (Cargados por JS) -->
                <div id="cart-items-list" class="cart-items-container">
                    <!-- JS inyectará el listado aquí -->
                    <div style="text-align: center; padding: 40px 0;">
                        <i class="fa-solid fa-circle-notch fa-spin" style="font-size: 2rem; color: var(--accent);"></i>
                        <p style="margin-top: 15px; color: var(--text-muted);">Cargando tu bolsa de compras...</p>
                    </div>
                </div>
                
                <!-- Contenedor dinámico del resumen y totales (Cargados por JS) -->
                <div id="cart-summary">
                    <!-- JS inyectará el resumen de pagos aquí -->
                </div>
            </div>
        </section>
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
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 StyleShoes. Todos los derechos reservados. Diseñado para alta conversión en Perú.</p>
            </div>
        </div>
    </footer>

    <!-- BARRA NAVEGACIÓN INFERIOR (MÓVIL) -->
    <div class="mobile-nav-bar">
        <div class="mobile-nav-items">
            <a href="index.php" class="mobile-nav-item">
                <i class="fa-solid fa-house"></i>
                Inicio
            </a>
            <a href="index.php?categoria=zapatillas" class="mobile-nav-item">
                <i class="fa-solid fa-shoe-prints"></i>
                Zapatillas
            </a>
            <a href="index.php?categoria=tacos" class="mobile-nav-item">
                <i class="fa-solid fa-shoe-prints" style="transform: rotate(-30deg);"></i>
                Tacos
            </a>
            <a href="carrito.php" class="mobile-nav-item active" style="position: relative;">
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
