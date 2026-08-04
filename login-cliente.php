<?php
session_start();
require_once 'config/db.php';

// Redirigir si ya está logueado como cliente
if (isset($_SESSION['cliente_id'])) {
    header('Location: mi-cuenta.php');
    exit;
}

$mensaje = '';
$tipo_mensaje = '';

// Procesar Registro
if (isset($_POST['registrar'])) {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $telefono = trim($_POST['telefono']);
    $direccion = trim($_POST['direccion']);
    $departamento = $_POST['departamento'];
    $ciudad = trim($_POST['ciudad']);
    
    if (empty($nombre) || empty($email) || empty($password) || empty($telefono) || empty($direccion) || empty($departamento) || empty($ciudad)) {
        $mensaje = 'Por favor complete todos los campos obligatorios.';
        $tipo_mensaje = 'error';
    } else {
        try {
            // Verificar si el email ya existe
            $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmtCheck->execute([$email]);
            if ($stmtCheck->fetch()) {
                $mensaje = 'El correo electrónico ya está registrado. Intente iniciar sesión.';
                $tipo_mensaje = 'error';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmtInsert = $pdo->prepare("INSERT INTO usuarios (nombre, email, password, telefono, direccion, departamento, ciudad, rol) VALUES (?, ?, ?, ?, ?, ?, ?, 'cliente')");
                $stmtInsert->execute([$nombre, $email, $hash, $telefono, $direccion, $departamento, $ciudad]);
                
                // Obtener ID insertado e iniciar sesión automáticamente
                $cliente_id = $pdo->lastInsertId();
                $_SESSION['cliente_id'] = $cliente_id;
                $_SESSION['cliente_nombre'] = $nombre;
                
                header('Location: mi-cuenta.php');
                exit;
            }
        } catch (\PDOException $e) {
            $mensaje = 'Error al registrar la cuenta: ' . $e->getMessage();
            $tipo_mensaje = 'error';
        }
    }
}

// Procesar Login
if (isset($_POST['ingresar'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $mensaje = 'Por favor ingrese su correo y contraseña.';
        $tipo_mensaje = 'error';
    } else {
        try {
            $stmtUser = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
            $stmtUser->execute([$email]);
            $user = $stmtUser->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Iniciar sesión
                if ($user['rol'] === 'admin') {
                    $_SESSION['styleshoes_admin'] = true;
                    header('Location: admin/dashboard.php');
                } else {
                    $_SESSION['cliente_id'] = $user['id'];
                    $_SESSION['cliente_nombre'] = $user['nombre'];
                    header('Location: mi-cuenta.php');
                }
                exit;
            } else {
                $mensaje = 'Correo electrónico o contraseña incorrectos.';
                $tipo_mensaje = 'error';
            }
        } catch (\PDOException $e) {
            $mensaje = 'Error al iniciar sesión: ' . $e->getMessage();
            $tipo_mensaje = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Cliente | StyleShoes</title>
    <!-- CSS principal -->
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Iconos FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .auth-container {
            max-width: 500px;
            margin: 60px auto;
            background-color: #ffffff;
            border: 1px solid var(--border-color);
            padding: 40px;
            box-shadow: var(--shadow-md);
        }

        .auth-tabs {
            display: flex;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 30px;
        }

        .auth-tab {
            flex: 1;
            text-align: center;
            padding: 12px 0;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-muted);
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: var(--transition);
        }

        .auth-tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }

        .auth-form {
            display: none;
        }

        .auth-form.active {
            display: block;
        }

        .alert-auth {
            padding: 14px;
            margin-bottom: 20px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .alert-auth.success {
            background-color: var(--accent-light);
            color: var(--accent);
            border: 1px solid var(--border-color);
        }

        .alert-auth.error {
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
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
                <a href="login-cliente.php" class="icon-btn active" title="Mi Cuenta">
                    <i class="fa-regular fa-user-circle" style="font-size: 1.3rem;"></i>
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

    <!-- CUERPO DE AUTENTICACIÓN -->
    <main class="container" style="min-height: 70vh;">
        
        <div class="auth-container">
            
            <div class="auth-tabs">
                <div class="auth-tab active" onclick="switchTab('login')">Ingresar</div>
                <div class="auth-tab" onclick="switchTab('registro')">Registrarse</div>
            </div>
            
            <?php if (!empty($mensaje)): ?>
                <div class="alert-auth <?php echo $tipo_mensaje; ?>">
                    <i class="fa-solid <?php echo $tipo_mensaje === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>

            <!-- FORMULARIO 1: INICIAR SESIÓN -->
            <form id="form-login" action="login-cliente.php" method="POST" class="auth-form active checkout-form">
                <input type="hidden" name="ingresar" value="1">
                
                <div class="form-group">
                    <label for="login-email" class="form-label">Correo Electrónico</label>
                    <input type="email" id="login-email" name="email" class="form-input" placeholder="ejemplo@correo.com" required>
                </div>
                
                <div class="form-group">
                    <label for="login-pass" class="form-label">Contraseña</label>
                    <input type="password" id="login-pass" name="password" class="form-input" placeholder="••••••••" required>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; height: 50px; margin-top: 15px;">
                    INICIAR SESIÓN
                </button>
            </form>

            <!-- FORMULARIO 2: REGISTRO -->
            <form id="form-registro" action="login-cliente.php" method="POST" class="auth-form checkout-form">
                <input type="hidden" name="registrar" value="1">
                
                <div class="form-group">
                    <label for="reg-nombre" class="form-label">Nombre y Apellidos *</label>
                    <input type="text" id="reg-nombre" name="nombre" class="form-input" placeholder="Ej. Juan Pérez" required>
                </div>
                
                <div class="form-group">
                    <label for="reg-email" class="form-label">Correo Electrónico *</label>
                    <input type="email" id="reg-email" name="email" class="form-input" placeholder="ejemplo@correo.com" required>
                </div>
                
                <div class="form-group-row">
                    <div class="form-group">
                        <label for="reg-pass" class="form-label">Contraseña *</label>
                        <input type="password" id="reg-pass" name="password" class="form-input" placeholder="Min. 6 caracteres" minlength="6" required>
                    </div>
                    <div class="form-group">
                        <label for="reg-telefono" class="form-label">Celular (WhatsApp) *</label>
                        <input type="tel" id="reg-telefono" name="telefono" class="form-input" placeholder="Ej. 987654321" pattern="[0-9]{9}" required>
                    </div>
                </div>
                
                <div class="form-group-row">
                    <div class="form-group">
                        <label for="reg-depto" class="form-label">Departamento *</label>
                        <select id="reg-depto" name="departamento" class="form-select" style="width:100%; height:45px; border: 1px solid var(--border-color); padding: 0 16px;" required>
                            <option value="" disabled selected>Seleccione...</option>
                            <option value="Lima">Lima</option>
                            <option value="Arequipa">Arequipa</option>
                            <option value="La Libertad">La Libertad</option>
                            <option value="Lambayeque">Lambayeque</option>
                            <option value="Piura">Piura</option>
                            <option value="Cusco">Cusco</option>
                            <option value="Junín">Junín</option>
                            <option value="Ancash">Áncash</option>
                            <option value="Ica">Ica</option>
                            <option value="Cajamarca">Cajamarca</option>
                            <option value="Loreto">Loreto</option>
                            <option value="San Martín">San Martín</option>
                            <option value="Otro">Otro Departamento</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="reg-ciudad" class="form-label">Distrito y Ciudad *</label>
                        <input type="text" id="reg-ciudad" name="ciudad" class="form-input" placeholder="Ej. Miraflores, Lima" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reg-dir" class="form-label">Dirección Completa *</label>
                    <input type="text" id="reg-dir" name="direccion" class="form-input" placeholder="Calle, Avenida, Mza, Lote, Dpto..." required>
                </div>
                
                <button type="submit" class="btn btn-accent" style="width: 100%; height: 50px; margin-top: 15px;">
                    CREAR CUENTA NUEVA
                </button>
            </form>
            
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
    <script>
        function switchTab(tab) {
            const tabs = document.querySelectorAll('.auth-tab');
            const formLogin = document.getElementById('form-login');
            const formRegistro = document.getElementById('form-registro');
            
            tabs.forEach(t => t.classList.remove('active'));
            
            if (tab === 'login') {
                tabs[0].classList.add('active');
                formLogin.classList.add('active');
                formRegistro.classList.remove('active');
            } else {
                tabs[1].classList.add('active');
                formLogin.classList.remove('active');
                formRegistro.classList.add('active');
            }
        }
        
        // Auto-cambiar pestaña si viene del registro o hay mensajes de error que induzcan a registrarse
        <?php if (isset($_POST['registrar'])): ?>
            switchTab('registro');
        <?php endif; ?>
    </script>

</body>
</html>
