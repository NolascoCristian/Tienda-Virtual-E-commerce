<?php
session_start();
require_once 'config/db.php';

// Redirigir si no está logueado como cliente
if (!isset($_SESSION['cliente_id'])) {
    header('Location: login-cliente.php');
    exit;
}

$cliente_id = $_SESSION['cliente_id'];
$mensaje = '';
$tipo_mensaje = '';

// Procesar Cierre de Sesión del Cliente
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['cliente_id']);
    unset($_SESSION['cliente_nombre']);
    header('Location: index.php');
    exit;
}

// 1. Procesar Actualización de Datos de Envío Preguardados
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_perfil'])) {
    $nombre = trim($_POST['nombre']);
    $telefono = trim($_POST['telefono']);
    $direccion = trim($_POST['direccion']);
    $departamento = $_POST['departamento'];
    $ciudad = trim($_POST['ciudad']);
    
    if (empty($nombre) || empty($telefono) || empty($direccion) || empty($departamento) || empty($ciudad)) {
        $mensaje = 'Por favor complete todos los campos requeridos.';
        $tipo_mensaje = 'error';
    } else {
        try {
            $stmtUpdate = $pdo->prepare("UPDATE usuarios SET nombre = ?, telefono = ?, direccion = ?, departamento = ?, ciudad = ? WHERE id = ?");
            $stmtUpdate->execute([$nombre, $telefono, $direccion, $departamento, $ciudad, $cliente_id]);
            
            $_SESSION['cliente_nombre'] = $nombre; // Actualizar sesión
            $mensaje = 'Tus datos de envío fueron actualizados con éxito.';
            $tipo_mensaje = 'success';
        } catch (\PDOException $e) {
            $mensaje = 'Error al actualizar los datos: ' . $e->getMessage();
            $tipo_mensaje = 'error';
        }
    }
}

// 2. Cargar Datos Actuales del Cliente
try {
    $stmtUser = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmtUser->execute([$cliente_id]);
    $user = $stmtUser->fetch();
    if (!$user) {
        unset($_SESSION['cliente_id']);
        header('Location: login-cliente.php');
        exit;
    }
} catch (\PDOException $e) {
    die("Error al consultar el perfil del cliente.");
}

// 3. Cargar Historial de Pedidos del Cliente con sus Items
$pedidos = [];
try {
    $stmtPedidos = $pdo->prepare("SELECT * FROM pedidos WHERE usuario_id = ? ORDER BY id DESC");
    $stmtPedidos->execute([$cliente_id]);
    while ($pedido = $stmtPedidos->fetch()) {
        // Consultar artículos de este pedido
        $stmtItems = $pdo->prepare("SELECT * FROM pedido_items WHERE pedido_id = ?");
        $stmtItems->execute([$pedido['id']]);
        $pedido['items'] = $stmtItems->fetchAll();
        $pedidos[] = $pedido;
    }
} catch (\PDOException $e) {
    $pedidos = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Cuenta | StyleShoes</title>
    <!-- CSS principal -->
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Iconos FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .profile-layout {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 40px;
            margin-top: 30px;
        }

        .profile-sidebar {
            background-color: var(--bg-sec);
            border: 1px solid var(--border-color);
            padding: 30px;
            border-radius: 4px;
            height: fit-content;
        }

        .profile-card {
            background-color: #ffffff;
            border: 1px solid var(--border-color);
            padding: 30px;
            border-radius: 4px;
            margin-bottom: 30px;
        }

        .profile-title {
            font-family: var(--font-serif);
            font-size: 1.35rem;
            color: var(--primary);
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 12px;
        }

        .order-box {
            border: 1px solid var(--border-color);
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 4px;
            transition: var(--transition);
        }

        .order-box:hover {
            box-shadow: var(--shadow-sm);
            border-color: var(--border-color-dark);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 12px;
            margin-bottom: 12px;
        }

        .status-badge {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 2px;
        }

        .status-badge.pendiente {
            background-color: #fff8e1;
            color: #ffb300;
        }

        .status-badge.completado {
            background-color: #e8f5e9;
            color: var(--success);
        }

        .status-badge.cancelado {
            background-color: #ffebee;
            color: var(--error);
        }

        .alert-perfil {
            padding: 14px;
            margin-bottom: 20px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .alert-perfil.success {
            background-color: #e8f5e9;
            color: var(--success);
            border: 1px solid #c8e6c9;
        }

        .alert-perfil.error {
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }

        @media (max-width: 768px) {
            .profile-layout {
                grid-template-columns: 1fr;
            }
        }
    </style>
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
                <a href="mi-cuenta.php" class="icon-btn active" title="Hola, <?php echo htmlspecialchars($user['nombre']); ?>">
                    <i class="fa-solid fa-user-circle" style="font-size: 1.3rem; color: var(--accent);"></i>
                </a>
                <a href="carrito.php" class="icon-btn" title="Ver Carrito">
                    <i class="fa-solid fa-bag-shopping" style="font-size: 1.3rem;"></i>
                    <span class="cart-count">0</span>
                </a>
            </div>
        </div>
    </header>

    <!-- NAVEGACIÓN BREADCRUMB -->
    <div style="background-color: var(--bg-sec); padding: 15px 0; border-bottom: 1px solid var(--border-color); font-size: 0.8rem; color: var(--text-muted);">
        <div class="container">
            <a href="index.php">Inicio</a> &gt; <span>Mi Cuenta</span>
        </div>
    </div>

    <!-- CUERPO DE MI CUENTA -->
    <main class="container" style="min-height: 75vh;">
        
        <div style="margin-top: 30px;">
            <h1 style="font-family: var(--font-serif); font-weight: 600; color: var(--primary);">Mi Cuenta</h1>
            <p style="color:var(--text-muted); font-size:0.85rem;">Bienvenido, <?php echo htmlspecialchars($user['nombre']); ?>. Gestiona tus datos de envío y consulta tus compras.</p>
        </div>
        
        <?php if (!empty($mensaje)): ?>
            <div class="alert-perfil <?php echo $tipo_mensaje; ?>" style="margin-top: 20px;">
                <i class="fa-solid <?php echo $tipo_mensaje === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <div class="profile-layout">
            
            <!-- PANEL LATERAL: DATOS DE ENVÍO PREGUARDADOS -->
            <aside class="profile-sidebar">
                <h3 class="profile-title">Dirección de Envío</h3>
                
                <form action="mi-cuenta.php" method="POST" class="checkout-form" style="display:flex; flex-direction:column; gap: 15px;">
                    <input type="hidden" name="actualizar_perfil" value="1">
                    
                    <div class="form-group">
                        <label class="form-label" style="font-size: 0.75rem;">Nombre Completo *</label>
                        <input type="text" name="nombre" class="form-input" value="<?php echo htmlspecialchars($user['nombre']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" style="font-size: 0.75rem;">Celular (WhatsApp) *</label>
                        <input type="tel" name="telefono" class="form-input" value="<?php echo htmlspecialchars($user['telefono']); ?>" pattern="[0-9]{9}" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" style="font-size: 0.75rem;">Departamento *</label>
                        <select name="departamento" class="form-select" style="width:100%; height:45px; border: 1px solid var(--border-color); padding: 0 12px;" required>
                            <option value="" disabled>Seleccione...</option>
                            <?php 
                            $deptos = ['Lima', 'Arequipa', 'La Libertad', 'Lambayeque', 'Piura', 'Cusco', 'Junín', 'Ancash', 'Ica', 'Cajamarca', 'Loreto', 'San Martín', 'Otro'];
                            foreach ($deptos as $d):
                                $sel = ($user['departamento'] === $d) ? 'selected' : '';
                                echo "<option value='$d' $sel>$d</option>";
                            endforeach;
                            ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" style="font-size: 0.75rem;">Distrito / Ciudad *</label>
                        <input type="text" name="ciudad" class="form-input" value="<?php echo htmlspecialchars($user['ciudad']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" style="font-size: 0.75rem;">Dirección de Entrega *</label>
                        <input type="text" name="direccion" class="form-input" value="<?php echo htmlspecialchars($user['direccion']); ?>" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="font-size: 0.75rem; padding: 12px 0;">
                        ACTUALIZAR DATOS
                    </button>
                </form>
                
                <div style="margin-top: 30px; border-top: 1px solid var(--border-color); padding-top: 20px; text-align: center;">
                    <a href="mi-cuenta.php?action=logout" class="btn btn-outline" style="width:100%; border-color:#d32f2f; color:#d32f2f; font-size:0.75rem; padding: 10px 0;">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i> Cerrar Sesión
                    </a>
                </div>
            </aside>

            <!-- PANEL CENTRAL: HISTORIAL DE PEDIDOS -->
            <section>
                <div class="profile-card">
                    <h3 class="profile-title" style="border:none; margin-bottom: 0; padding-bottom: 0;">Historial de Pedidos</h3>
                </div>
                
                <?php if (empty($pedidos)): ?>
                    <div class="profile-card" style="text-align: center; padding: 50px 0; color: var(--text-muted);">
                        <i class="fa-solid fa-bag-shopping" style="font-size: 3rem; margin-bottom: 15px; display:block; color:var(--border-color-dark);"></i>
                        Aún no has registrado pedidos en nuestra tienda.
                        <br>
                        <a href="index.php" class="btn btn-accent" style="margin-top: 20px; font-size:0.75rem;">Ver Catálogo</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($pedidos as $p): ?>
                        <div class="order-box">
                            <div class="order-header">
                                <div>
                                    <span style="font-size:0.9rem; font-weight:600; color:var(--primary);">Pedido #<?php echo $p['id']; ?></span>
                                    <span style="font-size:0.75rem; color:var(--text-muted); margin-left: 15px;"><?php echo date('d/m/Y H:i', strtotime($p['fecha_creacion'])); ?></span>
                                </div>
                                <span class="status-badge <?php echo $p['estado']; ?>"><?php echo $p['estado']; ?></span>
                            </div>
                            
                            <!-- Detalles de Productos Comprados -->
                            <div style="display:flex; flex-direction:column; gap: 10px;">
                                <?php foreach ($p['items'] as $item): ?>
                                    <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.8rem;">
                                        <div>
                                            • <?php echo htmlspecialchars($item['producto_nombre']); ?> 
                                            (Talla: <strong><?php echo $item['talla']; ?></strong>) x<?php echo $item['cantidad']; ?>
                                        </div>
                                        <span style="font-weight: 500;">S/ <?php echo number_format($item['precio'] * $item['cantidad'], 2); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Totales -->
                            <div style="display:flex; justify-content:space-between; align-items:center; border-top: 1px dotted var(--border-color); margin-top: 15px; padding-top: 12px; font-size: 0.85rem;">
                                <div style="color:var(--text-muted);">
                                    Método de pago: <strong><?php echo htmlspecialchars($p['metodo_pago']); ?></strong>
                                </div>
                                <div>
                                    Total: <strong style="font-size: 1rem; color: var(--primary);">S/ <?php echo number_format($p['total'], 2); ?></strong>
                                </div>
                            </div>
                            
                            <!-- Botón WhatsApp de Ayuda -->
                            <?php if ($p['estado'] === 'pendiente'): ?>
                                <div style="display:flex; justify-content:flex-end; margin-top: 15px;">
                                    <a href="https://wa.me/<?php echo str_replace(' ', '', $config['whatsapp_tienda']); ?>?text=<?php echo urlencode('¡Hola! Deseo consultar sobre el estado de mi pedido #' . $p['id'] . ' en StyleShoes.'); ?>" target="_blank" class="btn btn-outline" style="font-size:0.7rem; padding: 6px 12px; color:#25d366; border-color:#25d366;">
                                        <i class="fa-brands fa-whatsapp"></i> Consultar por WhatsApp
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
            
        </div>
        
    </main>

    <!-- PIE DE PÁGINA (FOOTER) -->
    <footer class="site-footer" style="margin-top: 60px;">
        <div class="container">
            <div class="footer-bottom" style="border-top: none; padding-top: 0;">
                <p>&copy; 2026 StyleShoes. Todos los derechos reservados. Compras seguras en todo el Perú.</p>
            </div>
        </div>
    </footer>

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
