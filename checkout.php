<?php
session_start();
require_once 'config/db.php';

// Si el usuario está logueado, cargar sus datos para autocompletar
$user_data = [
    'nombre' => '',
    'telefono' => '',
    'direccion' => '',
    'departamento' => '',
    'ciudad' => ''
];
if (isset($_SESSION['cliente_id'])) {
    try {
        $stmtUser = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmtUser->execute([$_SESSION['cliente_id']]);
        $fetched = $stmtUser->fetch();
        if ($fetched) {
            $user_data = $fetched;
        }
    } catch (\PDOException $e) {}
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Pedido | StyleShoes</title>
    <meta name="description" content="Completa tus datos de envío para procesar tu pedido de StyleShoes vía WhatsApp.">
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
                <a href="carrito.php" class="icon-btn" title="Ver Carrito">
                    <i class="fa-solid fa-bag-shopping" style="font-size: 1.3rem;"></i>
                    <span class="cart-count">0</span>
                </a>
            </div>
        </div>
    </header>

    <!-- CUERPO DEL CHECKOUT -->
    <main class="container" style="min-height: 80vh;">
        <section class="checkout-section">
            <h1 style="font-family: var(--font-serif); font-size: 2.2rem; font-weight: 400; margin-bottom: 40px; border-bottom: 1px solid var(--border-color); padding-bottom: 20px;">
                Finalizar Pedido
            </h1>
            
            <!-- Banner de Login si es Invitado -->
            <?php if (!isset($_SESSION['cliente_id'])): ?>
                <div style="background-color: var(--accent-light); border: 1px solid var(--border-color); padding: 18px 24px; margin-bottom: 35px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap: 15px; border-radius: 4px;">
                    <div>
                        <strong style="font-size:0.9rem; color:var(--primary); display:block;">¿Ya tienes una cuenta de cliente?</strong>
                        <span style="font-size:0.8rem; color:var(--text-muted);">Inicia sesión para autocompletar tus datos de envío de forma inmediata.</span>
                    </div>
                    <a href="login-cliente.php" class="btn btn-outline" style="font-size: 0.75rem; padding: 8px 16px;">INICIAR SESIÓN</a>
                </div>
            <?php endif; ?>
            
            <div class="checkout-grid">
                
                <!-- Formulario de Envío -->
                <div>
                    <h2 class="form-title">Datos de Entrega</h2>
                    <form id="checkout-order-form" onsubmit="sendOrderToWhatsApp(event)" class="checkout-form">
                        
                        <div class="form-group">
                            <label for="nombre" class="form-label">Nombre y Apellidos *</label>
                            <input type="text" id="nombre" class="form-input" placeholder="Ej. Juan Pérez" value="<?php echo htmlspecialchars($user_data['nombre']); ?>" required>
                        </div>
                        
                        <div class="form-group-row">
                            <div class="form-group">
                                <label for="telefono" class="form-label">Número de Celular (WhatsApp) *</label>
                                <input type="tel" id="telefono" class="form-input" placeholder="Ej. 987654321" value="<?php echo htmlspecialchars($user_data['telefono']); ?>" pattern="[0-9]{9}" title="Debe ingresar 9 dígitos de celular peruano" required>
                            </div>
                            <div class="form-group">
                                <label for="departamento" class="form-label">Departamento *</label>
                                <select id="departamento" class="form-select" style="width:100%; height:45px; border: 1px solid var(--border-color); padding: 0 16px;" required>
                                    <option value="" disabled <?php echo empty($user_data['departamento']) ? 'selected' : ''; ?>>Seleccione...</option>
                                    <?php 
                                    $deptos = ['Lima', 'Arequipa', 'La Libertad', 'Lambayeque', 'Piura', 'Cusco', 'Junín', 'Ancash', 'Ica', 'Cajamarca', 'Loreto', 'San Martín', 'Otro'];
                                    foreach ($deptos as $d):
                                        $sel = ($user_data['departamento'] === $d) ? 'selected' : '';
                                        echo "<option value='$d' $sel>$d</option>";
                                    endforeach;
                                    ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group-row">
                            <div class="form-group" style="grid-column: span 2;">
                                <label for="ciudad" class="form-label">Distrito y Ciudad de Destino *</label>
                                <input type="text" id="ciudad" class="form-input" placeholder="Ej. Miraflores, Lima o Tarapoto" value="<?php echo htmlspecialchars($user_data['ciudad']); ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="direccion" class="form-label">Dirección Completa (Calle, Nro, Dpto, Urb) *</label>
                            <input type="text" id="direccion" class="form-input" placeholder="Ej. Av. Larco 123, Dpto 402" value="<?php echo htmlspecialchars($user_data['direccion']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="notas" class="form-label">Indicaciones de entrega / Referencias (Opcional)</label>
                            <textarea id="notas" class="form-textarea" placeholder="Ej. Portón de madera frente al parque, llamar antes de llegar."></textarea>
                        </div>

                        <!-- Opción de Pago -->
                        <div class="form-group">
                            <label class="form-label">Método de Pago Preferido *</label>
                            <div class="payment-options">
                                <label>
                                    <input type="radio" name="pago" value="Yape / Plin" class="payment-radio" checked>
                                    <div class="payment-box">
                                        <i class="fa-solid fa-mobile-screen-button"></i> Yape / Plin
                                    </div>
                                </label>
                                <label>
                                    <input type="radio" name="pago" value="Transferencia Bancaria" class="payment-radio">
                                    <div class="payment-box">
                                        <i class="fa-solid fa-building-columns"></i> Transferencia (BCP/BBVA)
                                    </div>
                                </label>
                                <label>
                                    <input type="radio" name="pago" value="Pago Contra Entrega (Solo Lima)" class="payment-radio">
                                    <div class="payment-box">
                                        <i class="fa-solid fa-hand-holding-dollar"></i> Contra entrega (Lima)
                                    </div>
                                </label>
                                <label>
                                    <input type="radio" name="pago" value="Tarjeta de Crédito/Débito" class="payment-radio">
                                    <div class="payment-box">
                                        <i class="fa-solid fa-credit-card"></i> Tarjeta Link (Niubiz/IziPay)
                                    </div>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" style="margin-top: 10px; width: 100%; height: 55px; font-size: 0.95rem; display: flex; align-items: center; justify-content: center; gap: 12px; letter-spacing: 2px;">
                            <i class="fa-brands fa-whatsapp" style="font-size: 1.4rem;"></i> CONFIRMAR PEDIDO POR WHATSAPP
                        </button>
                    </form>
                </div>
                
                <!-- Resumen de Pedido -->
                <div>
                    <div class="checkout-summary-card">
                        <h2 class="checkout-summary-title">Resumen del Pedido</h2>
                        
                        <!-- Listado mini de productos -->
                        <div id="checkout-items-summary" class="checkout-summary-items">
                            <!-- JS cargará dinámicamente el carrito -->
                        </div>
                        
                        <div class="summary-row" style="margin-top: 20px;">
                            <span>Subtotal</span>
                            <span id="checkout-subtotal">S/ 0.00</span>
                        </div>
                        <div class="summary-row">
                            <span>Costo de Envío</span>
                            <span id="checkout-envio">S/ 0.00</span>
                        </div>
                        <div class="summary-row total" style="margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border-color); font-size: 1.2rem;">
                            <span>Total a Pagar</span>
                            <strong id="checkout-total" style="color: var(--primary)">S/ 0.00</strong>
                        </div>
                        
                        <div style="background-color: var(--accent-light); padding: 15px; margin-top: 20px; font-size: 0.75rem; color: var(--accent); line-height: 1.5; border-left: 3px solid var(--accent);">
                            <p><strong>💡 ¿Cómo funciona el pedido por WhatsApp?</strong></p>
                            <p style="margin-top: 5px;">Al dar clic en "Confirmar", se abrirá una conversación de WhatsApp con nuestra tienda y un mensaje precargado detallando tu pedido y dirección. El asesor te enviará los datos de pago para procesar el envío de inmediato.</p>
                        </div>
                    </div>
                </div>
                
            </div>
        </section>
    </main>

    <!-- PIE DE PÁGINA (FOOTER) -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-bottom" style="border-top: none; padding-top: 0;">
                <p>&copy; 2026 StyleShoes. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

    <!-- CONFIGURACIÓN DINÁMICA DE TIENDA (PHP → JS) + SESIÓN DE CLIENTE -->
    <script>
        const STORES_CONFIG = {
            whatsapp: '<?php echo $config["whatsapp_tienda"]; ?>',
            envio_limite: <?php echo floatval($config["envio_gratis_limite"]); ?>,
            envio_costo: <?php echo floatval($config["costo_envio_base"]); ?>
        };
        const CLIENT_SESSION_ID = <?php echo isset($_SESSION['cliente_id']) ? intval($_SESSION['cliente_id']) : 'null'; ?>;
    </script>
    <!-- SCRIPTS -->
    <script src="assets/js/cart.js"></script>

</body>
</html>
