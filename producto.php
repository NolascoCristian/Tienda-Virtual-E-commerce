<?php
session_start();
// Incluir conexión a base de datos
require_once 'config/db.php';

// Cargar categorías dinámicas
$categorias = [
    'todos' => 'Todos'
];
try {
    $stmtCats = $pdo->query("SELECT slug, nombre FROM categorias ORDER BY id ASC");
    while ($cat = $stmtCats->fetch()) {
        $categorias[$cat['slug']] = $cat['nombre'];
    }
} catch (\PDOException $e) {
    $categorias = [
        'todos' => 'Todos',
        'zapatillas' => 'Zapatillas',
        'sandalias' => 'Sandalias',
        'zapatos-vestir' => 'Zapatos de Vestir',
        'tacos' => 'Tacos'
    ];
}


// Validar que venga el ID por GET
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Consultar el producto por su ID
try {
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->execute([$id]);
    $producto = $stmt->fetch();
    
    if (!$producto) {
        // Redirigir a inicio si el producto no existe
        header('Location: index.php');
        exit;
    }
} catch (\PDOException $e) {
    die("Error al consultar el producto: " . $e->getMessage());
}

// Consultar tallas y stock desde la base de datos para este producto
$categoria = $producto['categoria'];
try {
    $stmtTallas = $pdo->prepare("SELECT talla, stock FROM producto_tallas WHERE producto_id = ? ORDER BY talla ASC");
    $stmtTallas->execute([$id]);
    $tallas_db = $stmtTallas->fetchAll();
    
    // Fallback por si la tabla de tallas aún no tiene registros para este producto
    if (empty($tallas_db)) {
        $tallas_lista = ($categoria === 'sandalias' || $categoria === 'tacos') ? ['35', '36', '37', '38', '39'] : ['38', '39', '40', '41', '42'];
        $tallas_db = [];
        foreach ($tallas_lista as $t) {
            $tallas_db[] = ['talla' => $t, 'stock' => 10]; // stock inicial por defecto para fallback
        }
    }
} catch (\PDOException $e) {
    // Fallback silencioso en caso de error
    $tallas_db = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($producto['nombre']); ?> | StyleShoes</title>
    <meta name="description" content="<?php echo htmlspecialchars(substr($producto['descripcion'], 0, 150)) . '...'; ?>">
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
                <?php foreach ($categorias as $key => $label): 
                    if ($key === 'todos') continue;
                ?>
                    <a href="index.php?categoria=<?php echo $key; ?>" class="nav-link <?php echo $categoria === $key ? 'active' : ''; ?>">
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

    <!-- NAVEGACIÓN SECUNDARIA (BREADCRUMB) -->
    <div style="background-color: var(--bg-sec); padding: 15px 0; border-bottom: 1px solid var(--border-color); font-size: 0.8rem; color: var(--text-muted);">
        <div class="container">
            <a href="index.php">Inicio</a> &gt; 
            <a href="index.php?categoria=<?php echo $producto['categoria']; ?>"><?php echo ucfirst(str_replace('-', ' ', $producto['categoria'])); ?></a> &gt; 
            <span><?php echo htmlspecialchars($producto['nombre']); ?></span>
        </div>
    </div>

    <!-- DETALLE DEL PRODUCTO -->
    <main class="container" style="min-height: 70vh;">
        <section class="product-detail-section">
            <div class="product-detail-grid">
                
                <!-- Galería / Imagen del Producto -->
                <div class="product-gallery">
                    <img src="assets/img/<?php echo htmlspecialchars($producto['imagen']); ?>" 
                         alt="<?php echo htmlspecialchars($producto['nombre']); ?>" 
                         class="product-gallery-img"
                         id="main-product-image"
                         onerror="this.src='https://placehold.co/600x600?text=<?php echo urlencode($producto['nombre']); ?>'">
                </div>
                
                <!-- Información del Producto -->
                <div class="product-meta">
                    <span class="product-detail-category"><?php echo str_replace('-', ' ', $producto['categoria']); ?></span>
                    <h1 class="product-detail-title"><?php echo htmlspecialchars($producto['nombre']); ?></h1>
                    
                    <div class="product-detail-price">S/ <?php echo number_format($producto['precio'], 2); ?></div>
                    
                    <p class="product-detail-desc"><?php echo nl2br(htmlspecialchars($producto['descripcion'])); ?></p>
                    
                    <?php if ($producto['stock'] > 0): ?>
                        <form id="add-to-cart-form" onsubmit="event.preventDefault(); handleAddToCart();">
                            
                            <!-- Selector de Tallas (Crítico en calzado) -->
                            <div class="product-option-group">
                                <div class="option-label">
                                    <span>Selecciona tu Talla (Perú)</span>
                                    <a href="#" style="text-decoration: underline; font-size: 0.75rem; text-transform: none; color: var(--accent);" onclick="alert('Guía de Tallas Perú:\n\nPrueba medir tu pie en centímetros:\n- 22.5cm: Talla 35\n- 23.5cm: Talla 36\n- 24cm: Talla 37\n- 25cm: Talla 38\n- 25.5cm: Talla 39\n- 26.5cm: Talla 40\n- 27cm: Talla 41\n- 28cm: Talla 42\n\nSi estás entre dos tallas, te recomendamos la mayor.');">Guía de tallas</a>
                                </div>
                                <div class="size-selector">
                                    <?php foreach ($tallas_db as $tdata): 
                                        $talla = $tdata['talla'];
                                        $tstock = $tdata['stock'];
                                        $is_disabled = ($tstock <= 0);
                                        $disabled_attr = $is_disabled ? 'disabled' : '';
                                        $disabled_class = $is_disabled ? 'disabled' : '';
                                    ?>
                                        <label>
                                            <input type="radio" name="talla" value="<?php echo $talla; ?>" class="size-radio" <?php echo $disabled_attr; ?> required>
                                            <span class="size-box <?php echo $disabled_class; ?>" <?php echo $is_disabled ? 'title="Agotado"' : ''; ?>><?php echo $talla; ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <!-- Selector de Cantidad -->
                            <div class="product-option-group">
                                <div class="option-label">Cantidad</div>
                                <div class="quantity-selector">
                                    <button type="button" class="qty-btn" onclick="adjustQty(-1)">-</button>
                                    <input type="number" id="cantidad" class="qty-input" value="1" min="1" max="<?php echo $producto['stock']; ?>" readonly>
                                    <button type="button" class="qty-btn" onclick="adjustQty(1)">+</button>
                                </div>
                                <small style="color: var(--text-muted); display: block; margin-top: 8px;">
                                    Disponibles en almacén: <?php echo $producto['stock']; ?> unidades
                                </small>
                            </div>
                            
                            <!-- Botones de Acción -->
                            <div class="product-actions-block">
                                <button type="submit" class="btn btn-primary btn-add-cart-large">
                                    <i class="fa-solid fa-cart-plus"></i> Agregar al Carrito
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <!-- Mensaje de Agotado -->
                        <div style="background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 16px; text-align: center; margin-bottom: 30px; font-weight: 600;">
                            🚫 PRODUCTO AGOTADO TEMPORALMENTE
                        </div>
                        <button class="btn btn-outline" style="width: 100%; cursor: not-allowed; opacity: 0.6;" disabled>
                            No disponible
                        </button>
                    <?php endif; ?>

                    <!-- Beneficios de confianza (Para optimizar Conversión) -->
                    <div style="margin-top: 20px; border-top: 1px solid var(--border-color); padding-top: 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 16px; font-size: 0.8rem;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <i class="fa-solid fa-truck" style="color: var(--accent); font-size: 1.1rem;"></i>
                            <div>
                                <strong>Envíos Rápidos</strong>
                                <span style="display:block; color: var(--text-muted);">A todo el Perú</span>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <i class="fa-solid fa-arrows-rotate" style="color: var(--accent); font-size: 1.1rem;"></i>
                            <div>
                                <strong>Cambios Fáciles</strong>
                                <span style="display:block; color: var(--text-muted);">Garantía de 7 días por talla</span>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <i class="fa-solid fa-shield-check" style="color: var(--accent); font-size: 1.1rem; font-family: 'Font Awesome 6 Free'; font-weight: 900;"></i>
                            <div>
                                <strong>Compra Segura</strong>
                                <span style="display:block; color: var(--text-muted);">Pagas al recibir o vía Yape</span>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <i class="fa-solid fa-headset" style="color: var(--accent); font-size: 1.1rem;"></i>
                            <div>
                                <strong>Asistencia Personalizada</strong>
                                <span style="display:block; color: var(--text-muted);">Soporte WhatsApp 24/7</span>
                            </div>
                        </div>
                    </div>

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
                <div>
                    <h3 class="footer-title">Medios de Pago</h3>
                    <p class="footer-desc" style="margin-bottom: 12px;">Aceptamos Yape, Plin, Transferencias Bancarias (BCP, BBVA, Interbank) y Pago contra entrega.</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 StyleShoes. Todos los derechos reservados. Diseñado para alta conversión en Perú.</p>
            </div>
        </div>
    </footer>

    <!-- BOTÓN FLOTANTE WHATSAPP -->
    <a href="https://wa.me/51987654321?text=Hola%20StyleShoes!%20Quiero%20hacer%20una%20consulta." 
       class="wa-float-btn" target="_blank" title="Consultar por WhatsApp">
        <i class="fa-brands fa-whatsapp"></i>
    </a>

    <!-- BARRA NAVEGACIÓN INFERIOR (MÓVIL) -->
    <div class="mobile-nav-bar">
        <div class="mobile-nav-items">
            <a href="index.php" class="mobile-nav-item">
                <i class="fa-solid fa-house"></i>
                Inicio
            </a>
            <a href="index.php?categoria=zapatillas" class="mobile-nav-item <?php echo $categoria === 'zapatillas' ? 'active' : ''; ?>">
                <i class="fa-solid fa-shoe-prints"></i>
                Zapatillas
            </a>
            <a href="index.php?categoria=tacos" class="mobile-nav-item <?php echo $categoria === 'tacos' ? 'active' : ''; ?>">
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
    <script>
        // Ajustar la cantidad dinámicamente con botones + y -
        function adjustQty(amount) {
            const qtyInput = document.getElementById('cantidad');
            let currentVal = parseInt(qtyInput.value);
            let newVal = currentVal + amount;
            
            const maxVal = parseInt(qtyInput.min || 1) ? parseInt(qtyInput.max) : 99;
            
            if (newVal >= 1 && newVal <= maxVal) {
                qtyInput.value = newVal;
            }
        }
        
        // Manejar el submit del formulario de agregar al carrito
        function handleAddToCart() {
            const id = <?php echo $producto['id']; ?>;
            const nombre = "<?php echo addslashes($producto['nombre']); ?>";
            const precio = <?php echo $producto['precio']; ?>;
            const imagen = "<?php echo addslashes($producto['imagen']); ?>";
            
            // Obtener talla seleccionada
            const selectedSizeEl = document.querySelector('input[name="talla"]:checked');
            if (!selectedSizeEl) {
                alert('Por favor, selecciona una talla antes de agregar el calzado.');
                return;
            }
            const talla = selectedSizeEl.value;
            
            // Obtener cantidad
            const cantidad = parseInt(document.getElementById('cantidad').value);
            
            // Agregar al carrito
            const success = addToCart(id, nombre, precio, imagen, talla, cantidad);
            
            if (success) {
                // Pequeña animación del botón para dar feedback táctil
                const btn = document.querySelector('.btn-add-cart-large');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fa-solid fa-check"></i> ¡Agregado!';
                btn.style.backgroundColor = 'var(--accent)';
                btn.style.borderColor = 'var(--accent)';
                
                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.style.backgroundColor = '';
                    btn.style.borderColor = '';
                }, 1500);
            }
        }
    </script>

</body>
</html>
