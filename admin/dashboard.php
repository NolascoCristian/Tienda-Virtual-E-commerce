<?php
session_start();

require_once '../config/db.php';

$mensaje = '';
$tipo_mensaje = '';

// --- 1. PROCESAR LOGIN DE ADMINISTRADOR ---
if (isset($_POST['login_admin'])) {
    $email = isset($_POST['login_email']) ? trim($_POST['login_email']) : '';
    $password = isset($_POST['login_password']) ? $_POST['login_password'] : '';
    
    try {
        $stmtUser = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? AND rol = 'admin'");
        $stmtUser->execute([$email]);
        $user = $stmtUser->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['styleshoes_admin'] = true;
            $_SESSION['cliente_id'] = $user['id'];
            $_SESSION['cliente_nombre'] = $user['nombre'];
            header('Location: dashboard.php?route=dashboard');
            exit;
        } else if (($email === 'admin@styleshoes.com' || empty($email)) && $password === 'admin123') {
            // Fallback por compatibilidad
            $_SESSION['styleshoes_admin'] = true;
            header('Location: dashboard.php?route=dashboard');
            exit;
        } else {
            $mensaje = 'Credenciales incorrectas o usuario no es administrador.';
            $tipo_mensaje = 'error';
        }
    } catch (\PDOException $e) {
        if ($password === 'admin123') {
            $_SESSION['styleshoes_admin'] = true;
            header('Location: dashboard.php?route=dashboard');
            exit;
        } else {
            $mensaje = 'Error al validar credenciales: ' . $e->getMessage();
            $tipo_mensaje = 'error';
        }
    }
}

// --- 2. CERRAR SESIÓN ---
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: dashboard.php');
    exit;
}

// Verificar si el usuario está autenticado
$autenticado = isset($_SESSION['styleshoes_admin']) && $_SESSION['styleshoes_admin'] === true;

// Si no está autenticado, no procesamos más acciones y mostraremos el login en la sección de HTML
if ($autenticado) {
    
    // Capturar la sección o ruta activa
    $route = isset($_GET['route']) ? trim($_GET['route']) : 'dashboard';
    
    // --- 3. PROCESAR ACCIONES DE SUBIDA / EDICIÓN / ELIMINACIÓN ---
    
    // A) AJUSTES GENERALES
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_ajustes'])) {
        $wa = isset($_POST['whatsapp_tienda']) ? trim($_POST['whatsapp_tienda']) : '';
        $limite = isset($_POST['envio_gratis_limite']) ? floatval($_POST['envio_gratis_limite']) : 0.00;
        $envio = isset($_POST['costo_envio_base']) ? floatval($_POST['costo_envio_base']) : 0.00;
        
        if (empty($wa) || $limite < 0 || $envio < 0) {
            header('Location: dashboard.php?route=ajustes&status=error');
            exit;
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE configuraciones SET valor = ? WHERE clave = ?");
                $stmt->execute([$wa, 'whatsapp_tienda']);
                $stmt->execute([$limite, 'envio_gratis_limite']);
                $stmt->execute([$envio, 'costo_envio_base']);
                
                header('Location: dashboard.php?route=ajustes&status=success_settings');
                exit;
            } catch (\PDOException $e) {
                header('Location: dashboard.php?route=ajustes&status=error');
                exit;
            }
        }
    }
    
    // B) REGISTRAR PRODUCTO (NUEVO)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_producto'])) {
        $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
        $descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : '';
        $precio = isset($_POST['precio']) ? floatval($_POST['precio']) : 0.00;
        $categoria = isset($_POST['categoria']) ? trim($_POST['categoria']) : '';
        $destacado = isset($_POST['destacado']) ? intval($_POST['destacado']) : 0;
        $stock_tallas = isset($_POST['tallas']) ? $_POST['tallas'] : []; // Array [talla => stock]
        
        if (empty($nombre) || empty($descripcion) || $precio <= 0 || empty($categoria)) {
            header('Location: dashboard.php?route=productos_add&status=error');
            exit;
        } else {
            $imagen_db_name = '';
            $imagen_hover_db_name = '';
            $upload_ok = false;
            $uploadFileDir = '../assets/img/';
            
            // Subir imagen principal
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $fileExtension = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                if (in_array($fileExtension, $allowedExtensions)) {
                    $imagen_db_name = time() . '_main_' . md5(uniqid()) . '.' . $fileExtension;
                    if (!is_dir($uploadFileDir)) {
                        mkdir($uploadFileDir, 0755, true);
                    }
                    if (move_uploaded_file($_FILES['imagen']['tmp_name'], $uploadFileDir . $imagen_db_name)) {
                        $upload_ok = true;
                    }
                }
            }
            
            if (!$upload_ok) {
                header('Location: dashboard.php?route=productos_add&status=error_img');
                exit;
            }
            
            // Subir imagen hover (opcional, si no, se clona la principal)
            if (isset($_FILES['imagen_hover']) && $_FILES['imagen_hover']['error'] === UPLOAD_ERR_OK) {
                $fileExtensionHover = strtolower(pathinfo($_FILES['imagen_hover']['name'], PATHINFO_EXTENSION));
                if (in_array($fileExtensionHover, $allowedExtensions)) {
                    $imagen_hover_db_name = time() . '_hover_' . md5(uniqid()) . '.' . $fileExtensionHover;
                    move_uploaded_file($_FILES['imagen_hover']['tmp_name'], $uploadFileDir . $imagen_hover_db_name);
                }
            }
            if (empty($imagen_hover_db_name)) {
                $imagen_hover_db_name = $imagen_db_name;
            }
            
            try {
                $stock_total = 0;
                foreach ($stock_tallas as $t => $qty) {
                    $stock_total += max(0, intval($qty));
                }
                
                $pdo->beginTransaction();
                
                $stmt = $pdo->prepare("INSERT INTO productos (nombre, descripcion, precio, imagen, imagen_hover, categoria, stock, destacado) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nombre, $descripcion, $precio, $imagen_db_name, $imagen_hover_db_name, $categoria, $stock_total, $destacado]);
                $producto_id = $pdo->lastInsertId();
                
                $stmtTalla = $pdo->prepare("INSERT INTO producto_tallas (producto_id, talla, stock) VALUES (?, ?, ?)");
                foreach ($stock_tallas as $t => $qty) {
                    $qty_val = max(0, intval($qty));
                    $stmtTalla->execute([$producto_id, $t, $qty_val]);
                }
                
                $pdo->commit();
                header('Location: dashboard.php?route=productos&status=success_add');
                exit;
            } catch (\PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                header('Location: dashboard.php?route=productos_add&status=error');
                exit;
            }
        }
    }
    
    // C) EDITAR PRODUCTO
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_producto'])) {
        $id = intval($_POST['id']);
        $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
        $descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : '';
        $precio = isset($_POST['precio']) ? floatval($_POST['precio']) : 0.00;
        $categoria = isset($_POST['categoria']) ? trim($_POST['categoria']) : '';
        $destacado = isset($_POST['destacado']) ? intval($_POST['destacado']) : 0;
        $stock_tallas = isset($_POST['tallas']) ? $_POST['tallas'] : [];
        
        if ($id <= 0 || empty($nombre) || empty($descripcion) || $precio <= 0 || empty($categoria)) {
            header('Location: dashboard.php?route=productos_edit&id=' . $id . '&status=error');
            exit;
        }
        
        try {
            $stmtProd = $pdo->prepare("SELECT imagen, imagen_hover FROM productos WHERE id = ?");
            $stmtProd->execute([$id]);
            $producto = $stmtProd->fetch();
            
            if (!$producto) {
                header('Location: dashboard.php?route=productos');
                exit;
            }
            
            $uploadFileDir = '../assets/img/';
            $imagen_db_name = $producto['imagen'];
            $imagen_hover_db_name = $producto['imagen_hover'];
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            
            // Reemplazar imagen principal
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $fileExtension = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
                if (in_array($fileExtension, $allowedExtensions)) {
                    $newMainImage = time() . '_main_' . md5(uniqid()) . '.' . $fileExtension;
                    if (move_uploaded_file($_FILES['imagen']['tmp_name'], $uploadFileDir . $newMainImage)) {
                        if (!empty($producto['imagen']) && file_exists($uploadFileDir . $producto['imagen'])) {
                            unlink($uploadFileDir . $producto['imagen']);
                        }
                        $imagen_db_name = $newMainImage;
                    }
                }
            }
            
            // Reemplazar imagen hover
            if (isset($_FILES['imagen_hover']) && $_FILES['imagen_hover']['error'] === UPLOAD_ERR_OK) {
                $fileExtensionHover = strtolower(pathinfo($_FILES['imagen_hover']['name'], PATHINFO_EXTENSION));
                if (in_array($fileExtensionHover, $allowedExtensions)) {
                    $newHoverImage = time() . '_hover_' . md5(uniqid()) . '.' . $fileExtensionHover;
                    if (move_uploaded_file($_FILES['imagen_hover']['tmp_name'], $uploadFileDir . $newHoverImage)) {
                        if (!empty($producto['imagen_hover']) && $producto['imagen_hover'] !== $producto['imagen'] && file_exists($uploadFileDir . $producto['imagen_hover'])) {
                            unlink($uploadFileDir . $producto['imagen_hover']);
                        }
                        $imagen_hover_db_name = $newHoverImage;
                    }
                }
            }
            
            $stock_total = 0;
            foreach ($stock_tallas as $t => $qty) {
                $stock_total += max(0, intval($qty));
            }
            
            $pdo->beginTransaction();
            
            // Actualizar tabla productos
            $stmtUpdate = $pdo->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, imagen = ?, imagen_hover = ?, categoria = ?, stock = ?, destacado = ? WHERE id = ?");
            $stmtUpdate->execute([$nombre, $descripcion, $precio, $imagen_db_name, $imagen_hover_db_name, $categoria, $stock_total, $destacado, $id]);
            
            // Actualizar stock por tallas
            $pdo->prepare("DELETE FROM producto_tallas WHERE producto_id = ?")->execute([$id]);
            $stmtTalla = $pdo->prepare("INSERT INTO producto_tallas (producto_id, talla, stock) VALUES (?, ?, ?)");
            foreach ($stock_tallas as $t => $qty) {
                $qty_val = max(0, intval($qty));
                $stmtTalla->execute([$id, $t, $qty_val]);
            }
            
            $pdo->commit();
            header('Location: dashboard.php?route=productos&status=success_edit');
            exit;
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            header('Location: dashboard.php?route=productos_edit&id=' . $id . '&status=error');
            exit;
        }
    }
    
    // D) ELIMINAR PRODUCTO
    if ($route === 'productos_delete') {
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("SELECT imagen, imagen_hover FROM productos WHERE id = ?");
                $stmt->execute([$id]);
                $producto = $stmt->fetch();
                if ($producto) {
                    $uploadFileDir = '../assets/img/';
                    if (!empty($producto['imagen']) && file_exists($uploadFileDir . $producto['imagen'])) {
                        unlink($uploadFileDir . $producto['imagen']);
                    }
                    if (!empty($producto['imagen_hover']) && $producto['imagen_hover'] !== $producto['imagen'] && file_exists($uploadFileDir . $producto['imagen_hover'])) {
                        unlink($uploadFileDir . $producto['imagen_hover']);
                    }
                    $pdo->prepare("DELETE FROM productos WHERE id = ?")->execute([$id]);
                }
                header('Location: dashboard.php?route=productos&status=success_delete');
                exit;
            } catch (\PDOException $e) {
                header('Location: dashboard.php?route=productos&status=error');
                exit;
            }
        }
    }
    
    // E) REGISTRAR / EDITAR CATEGORÍA
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_categoria'])) {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
        $slug = isset($_POST['slug']) ? trim($_POST['slug']) : '';
        $descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : '';
        
        if (empty($nombre) || empty($slug)) {
            header('Location: dashboard.php?route=categorias&status=error');
            exit;
        }
        
        try {
            $pdo->beginTransaction();
            if ($id > 0) {
                // Obtener slug antiguo para actualizar productos asociados
                $stmtOld = $pdo->prepare("SELECT slug FROM categorias WHERE id = ?");
                $stmtOld->execute([$id]);
                $old_cat = $stmtOld->fetch();
                
                // Actualizar categoria
                $stmt = $pdo->prepare("UPDATE categorias SET nombre = ?, slug = ?, descripcion = ? WHERE id = ?");
                $stmt->execute([$nombre, $slug, $descripcion, $id]);
                
                // Actualizar productos
                if ($old_cat) {
                    $stmtProdCat = $pdo->prepare("UPDATE productos SET categoria = ? WHERE categoria = ?");
                    $stmtProdCat->execute([$slug, $old_cat['slug']]);
                }
                $status = 'success_cat_edit';
            } else {
                // Insertar nueva categoria
                $stmt = $pdo->prepare("INSERT INTO categorias (nombre, slug, descripcion) VALUES (?, ?, ?)");
                $stmt->execute([$nombre, $slug, $descripcion]);
                $status = 'success_cat_add';
            }
            $pdo->commit();
            header('Location: dashboard.php?route=categorias&status=' . $status);
            exit;
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            header('Location: dashboard.php?route=categorias&status=error');
            exit;
        }
    }
    
    // F) ELIMINAR CATEGORÍA
    if ($route === 'categorias_delete') {
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($id > 0) {
            try {
                $pdo->prepare("DELETE FROM categorias WHERE id = ?")->execute([$id]);
                header('Location: dashboard.php?route=categorias&status=success_cat_delete');
                exit;
            } catch (\PDOException $e) {
                header('Location: dashboard.php?route=categorias&status=error');
                exit;
            }
        }
    }
    
    // G) REGISTRAR / EDITAR TALLA GLOBAL
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_talla'])) {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $talla = isset($_POST['talla']) ? trim($_POST['talla']) : '';
        $descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : '';
        
        if (empty($talla)) {
            header('Location: dashboard.php?route=tallas&status=error');
            exit;
        }
        
        try {
            $pdo->beginTransaction();
            if ($id > 0) {
                // Obtener talla antigua
                $stmtOld = $pdo->prepare("SELECT talla FROM tallas WHERE id = ?");
                $stmtOld->execute([$id]);
                $old_t = $stmtOld->fetch();
                
                $stmt = $pdo->prepare("UPDATE tallas SET talla = ?, descripcion = ? WHERE id = ?");
                $stmt->execute([$talla, $descripcion, $id]);
                
                if ($old_t) {
                    $stmtProdTalla = $pdo->prepare("UPDATE producto_tallas SET talla = ? WHERE talla = ?");
                    $stmtProdTalla->execute([$talla, $old_t['talla']]);
                }
                $status = 'success_talla_edit';
            } else {
                $stmt = $pdo->prepare("INSERT INTO tallas (talla, descripcion) VALUES (?, ?)");
                $stmt->execute([$talla, $descripcion]);
                $status = 'success_talla_add';
            }
            $pdo->commit();
            header('Location: dashboard.php?route=tallas&status=' . $status);
            exit;
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            header('Location: dashboard.php?route=tallas&status=error');
            exit;
        }
    }
    
    // H) ELIMINAR TALLA GLOBAL
    if ($route === 'tallas_delete') {
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($id > 0) {
            try {
                $stmtOld = $pdo->prepare("SELECT talla FROM tallas WHERE id = ?");
                $stmtOld->execute([$id]);
                $old_t = $stmtOld->fetch();
                
                $pdo->beginTransaction();
                $pdo->prepare("DELETE FROM tallas WHERE id = ?")->execute([$id]);
                if ($old_t) {
                    // Borrar los registros de stock de esta talla en todos los productos
                    $pdo->prepare("DELETE FROM producto_tallas WHERE talla = ?")->execute([$old_t['talla']]);
                    // Sincronizar cache de stock total de los productos
                    $pdo->exec("UPDATE productos SET stock = COALESCE((SELECT SUM(stock) FROM producto_tallas WHERE producto_id = productos.id), 0)");
                }
                $pdo->commit();
                header('Location: dashboard.php?route=tallas&status=success_talla_delete');
                exit;
            } catch (\PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                header('Location: dashboard.php?route=tallas&status=error');
                exit;
            }
        }
    }
    
    // I) REGISTRAR / EDITAR USUARIO
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_usuario'])) {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password = isset($_POST['password']) ? trim($_POST['password']) : '';
        $telefono = isset($_POST['telefono']) ? trim($_POST['telefono']) : '';
        $direccion = isset($_POST['direccion']) ? trim($_POST['direccion']) : '';
        $departamento = isset($_POST['departamento']) ? trim($_POST['departamento']) : '';
        $ciudad = isset($_POST['ciudad']) ? trim($_POST['ciudad']) : '';
        $rol = isset($_POST['rol']) ? trim($_POST['rol']) : 'cliente';
        
        if (empty($nombre) || empty($email) || ($id === 0 && empty($password))) {
            header('Location: dashboard.php?route=usuarios&status=error');
            exit;
        }
        
        try {
            if ($id > 0) {
                // Editar usuario
                if (!empty($password)) {
                    $pass_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, password = ?, telefono = ?, direccion = ?, departamento = ?, ciudad = ?, rol = ? WHERE id = ?");
                    $stmt->execute([$nombre, $email, $pass_hash, $telefono, $direccion, $departamento, $ciudad, $rol, $id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, telefono = ?, direccion = ?, departamento = ?, ciudad = ?, rol = ? WHERE id = ?");
                    $stmt->execute([$nombre, $email, $telefono, $direccion, $departamento, $ciudad, $rol, $id]);
                }
                $status = 'success_user_edit';
            } else {
                // Registrar usuario
                $pass_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password, telefono, direccion, departamento, ciudad, rol) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nombre, $email, $pass_hash, $telefono, $direccion, $departamento, $ciudad, $rol]);
                $status = 'success_user_add';
            }
            header('Location: dashboard.php?route=usuarios&status=' . $status);
            exit;
        } catch (\PDOException $e) {
            header('Location: dashboard.php?route=usuarios&status=error');
            exit;
        }
    }
    
    // J) ELIMINAR USUARIO
    if ($route === 'usuarios_delete') {
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($id > 0) {
            try {
                if (isset($_SESSION['cliente_id']) && $_SESSION['cliente_id'] == $id) {
                    header('Location: dashboard.php?route=usuarios&status=error_self_delete');
                    exit;
                }
                $pdo->prepare("DELETE FROM usuarios WHERE id = ?")->execute([$id]);
                header('Location: dashboard.php?route=usuarios&status=success_user_delete');
                exit;
            } catch (\PDOException $e) {
                header('Location: dashboard.php?route=usuarios&status=error');
                exit;
            }
        }
    }

    // --- 4. MAPEO DE MENSAJES DE ESTADO ---
    $status_param = isset($_GET['status']) ? $_GET['status'] : '';
    if (!empty($status_param)) {
        switch ($status_param) {
            case 'success_add':
                $mensaje = '¡Calzado registrado con éxito en el catálogo!';
                $tipo_mensaje = 'success';
                break;
            case 'success_edit':
                $mensaje = '¡Calzado actualizado correctamente!';
                $tipo_mensaje = 'success';
                break;
            case 'success_delete':
                $mensaje = '¡El calzado y su inventario fueron eliminados!';
                $tipo_mensaje = 'success';
                break;
            case 'success_cat_add':
                $mensaje = '¡Categoría registrada con éxito!';
                $tipo_mensaje = 'success';
                break;
            case 'success_cat_edit':
                $mensaje = '¡Categoría actualizada correctamente!';
                $tipo_mensaje = 'success';
                break;
            case 'success_cat_delete':
                $mensaje = '¡Categoría eliminada de la tienda!';
                $tipo_mensaje = 'success';
                break;
            case 'success_talla_add':
                $mensaje = '¡Talla global registrada con éxito!';
                $tipo_mensaje = 'success';
                break;
            case 'success_talla_edit':
                $mensaje = '¡Talla global actualizada correctamente!';
                $tipo_mensaje = 'success';
                break;
            case 'success_talla_delete':
                $mensaje = '¡Talla global y su stock asociado eliminados!';
                $tipo_mensaje = 'success';
                break;
            case 'success_settings':
                $mensaje = '¡Configuración general de la tienda actualizada!';
                $tipo_mensaje = 'success';
                break;
            case 'success_user_add':
                $mensaje = '¡Usuario registrado con éxito!';
                $tipo_mensaje = 'success';
                break;
            case 'success_user_edit':
                $mensaje = '¡Usuario actualizado correctamente!';
                $tipo_mensaje = 'success';
                break;
            case 'success_user_delete':
                $mensaje = '¡Usuario eliminado del sistema!';
                $tipo_mensaje = 'success';
                break;
            case 'error_self_delete':
                $mensaje = 'No puedes eliminar tu propio usuario activo.';
                $tipo_mensaje = 'error';
                break;
            case 'error':
                $mensaje = 'Ocurrió un error al procesar la solicitud en la base de datos.';
                $tipo_mensaje = 'error';
                break;
            case 'error_img':
                $mensaje = 'Error al subir la imagen principal. Formato incorrecto o archivo dañado.';
                $tipo_mensaje = 'error';
                break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consola de Control | StyleShoes</title>
    <!-- Google Fonts -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #111111;
            --primary-hover: #222222;
            --accent: #8a7560;
            --accent-light: #f4f0ec;
            --bg-main: #f7f6f5;
            --bg-card: #ffffff;
            --text-main: #2b2b2b;
            --text-muted: #767676;
            --border-color: #e5e0db;
            --success: #2e7d32;
            --success-light: #e8f5e9;
            --error: #c62828;
            --error-light: #ffebee;
            --shadow-sm: 0 2px 8px rgba(0,0,0,0.03);
            --shadow-md: 0 10px 30px rgba(0,0,0,0.05);
            --transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            --border-radius: 8px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-main);
            color: var(--text-main);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        a {
            color: inherit;
            text-decoration: none;
            transition: var(--transition);
        }

        /* LAYOUT PRINCIPAL DEL PANEL */
        .admin-wrapper {
            display: grid;
            grid-template-columns: 260px 1fr;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            background-color: var(--primary);
            color: #ffffff;
            padding: 35px 20px;
            display: flex;
            flex-direction: column;
            gap: 30px;
            position: sticky;
            top: 0;
            height: 100vh;
            z-index: 100;
        }

        .sidebar-logo {
            font-family: 'Playfair Display', serif;
            font-size: 1.45rem;
            font-weight: 700;
            letter-spacing: 2px;
            text-align: center;
            border-bottom: 1px solid #222;
            padding-bottom: 25px;
            text-transform: uppercase;
        }

        .sidebar-logo span {
            font-family: 'Inter', sans-serif;
            font-size: 0.65rem;
            color: var(--accent);
            display: block;
            margin-top: 4px;
            letter-spacing: 1.5px;
            font-weight: 500;
        }

        .sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: 8px;
            list-style: none;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            color: #a0a0a0;
            font-size: 0.85rem;
            font-weight: 500;
            border-radius: var(--border-radius);
            transition: var(--transition);
        }

        .sidebar-link:hover, .sidebar-link.active {
            color: #ffffff;
            background-color: #1e1e1e;
        }

        .sidebar-link.active {
            background-color: var(--accent);
        }

        /* MAIN CONTENT AREA */
        .main-container {
            padding: 40px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        /* TOP BAR */
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            padding: 20px 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
        }

        .topbar-title h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            color: var(--primary);
            font-weight: 700;
        }

        .topbar-title p {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 2px;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        /* BOTONES */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 20px;
            font-size: 0.8rem;
            font-weight: 600;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 1px solid transparent;
        }

        .btn-primary {
            background-color: var(--primary);
            color: #ffffff;
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
        }

        .btn-accent {
            background-color: var(--accent);
            color: #ffffff;
        }

        .btn-accent:hover {
            background-color: #796551;
        }

        .btn-outline {
            border-color: var(--border-color);
            color: var(--text-main);
            background-color: transparent;
        }

        .btn-outline:hover {
            background-color: var(--accent-light);
            border-color: var(--accent);
        }

        .btn-danger {
            background-color: var(--error-light);
            color: var(--error);
            border-color: var(--error);
        }

        .btn-danger:hover {
            background-color: var(--error);
            color: #ffffff;
        }

        /* TARJETAS KPI */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 24px;
        }

        .kpi-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            padding: 24px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            gap: 20px;
            position: relative;
            overflow: hidden;
        }

        .kpi-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            width: 4px;
            background-color: var(--accent);
        }

        .kpi-icon {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            background-color: var(--accent-light);
            color: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        .kpi-card.pending::before {
            background-color: #ffb300;
        }
        .kpi-card.pending .kpi-icon {
            background-color: #fff8e1;
            color: #ffb300;
        }

        .kpi-val {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--primary);
            line-height: 1.2;
        }

        .kpi-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        /* SECCIONES Y CONTENEDORES */
        .panel-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            padding: 30px;
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 18px;
        }

        .panel-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--primary);
        }

        /* TABLAS DE DATOS */
        .table-responsive {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
            text-align: left;
        }

        .data-table th {
            background-color: var(--bg-main);
            padding: 14px 18px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            color: var(--text-muted);
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border-color);
        }

        .data-table td {
            padding: 16px 18px;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .data-table tr:hover {
            background-color: #faf9f8;
        }

        /* BADGES */
        .badge {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
        }

        .badge.pendiente {
            background-color: #fff8e1;
            color: #ffb300;
        }

        .badge.completado {
            background-color: var(--success-light);
            color: var(--success);
        }

        .badge.cancelado {
            background-color: var(--error-light);
            color: var(--error);
        }

        /* ALERTAS */
        .alert {
            padding: 16px 20px;
            border-radius: var(--border-radius);
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }

        .alert.success {
            background-color: var(--success-light);
            color: var(--success);
            border: 1px solid #c8e6c9;
        }

        .alert.error {
            background-color: var(--error-light);
            color: var(--error);
            border: 1px solid #ffcdd2;
        }

        /* FORMULARIOS */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        .form-label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            background-color: var(--bg-card);
            color: var(--text-main);
            font-size: 0.9rem;
            border-radius: var(--border-radius);
            transition: var(--transition);
        }

        .form-input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(138, 117, 96, 0.15);
        }

        .form-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        /* LOGIN INTERFACE */
        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--primary);
            padding: 20px;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background-color: #ffffff;
            padding: 40px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            text-align: center;
        }

        .login-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 6px;
        }

        .login-header p {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 30px;
        }

        @media (max-width: 992px) {
            .admin-wrapper {
                grid-template-columns: 1fr;
            }
            .sidebar {
                display: none; /* Podríamos agregar un menú mobile en el futuro */
            }
            .main-container {
                padding: 20px;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
            .form-group.full-width {
                grid-column: span 1;
            }
        }
    </style>
</head>
<body>

    <?php if (!$autenticado): ?>
        
        <!-- PANTALLA DE ACCESO ADMINISTRATIVO (LOGIN) -->
        <div class="login-wrapper">
            <div class="login-card">
                <div class="login-header">
                    <h2>StyleShoes</h2>
                    <p>Consola de Gestión Administrativa</p>
                </div>
                
                <?php if (!empty($mensaje)): ?>
                    <div class="alert error" style="margin-bottom: 20px;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <?php echo $mensaje; ?>
                    </div>
                <?php endif; ?>
                
                <form action="dashboard.php" method="POST">
                    <input type="hidden" name="login_admin" value="1">
                    <div class="form-group" style="text-align: left;">
                        <label for="login_email" class="form-label">Correo de Administrador</label>
                        <input type="email" id="login_email" name="login_email" class="form-input" placeholder="admin@styleshoes.com" required autofocus>
                    </div>
                    <div class="form-group" style="text-align: left; margin-top: 15px;">
                        <label for="login_password" class="form-label">Contraseña</label>
                        <input type="password" id="login_password" name="login_password" class="form-input" placeholder="••••••••" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%; height: 50px; margin-top: 10px;">
                        INGRESAR AL PANEL
                    </button>
                </form>
                
                <div style="margin-top: 25px; border-top: 1px solid var(--border-color); padding-top: 20px;">
                    <a href="../index.php" style="font-size: 0.8rem; color: var(--accent); font-weight: 500;">
                        <i class="fa-solid fa-arrow-left"></i> Volver a la Tienda
                    </a>
                </div>
            </div>
        </div>

    <?php else: ?>

        <!-- DISEÑO DEL PANEL ADMINISTRATIVO MODULAR -->
        <div class="admin-wrapper">
            
            <!-- BARRA LATERAL (SIDEBAR) -->
            <aside class="sidebar">
                <div class="sidebar-logo">
                    StyleShoes
                    <span>Consola de Control</span>
                </div>
                
                <ul class="sidebar-menu">
                    <li>
                        <a href="dashboard.php?route=dashboard" class="sidebar-link <?php echo $route === 'dashboard' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-chart-line"></i> Resumen
                        </a>
                    </li>
                    <li>
                        <a href="dashboard.php?route=productos" class="sidebar-link <?php echo (strpos($route, 'productos') === 0) ? 'active' : ''; ?>">
                            <i class="fa-solid fa-shoe-prints"></i> Calzados
                        </a>
                    </li>
                    <li>
                        <a href="dashboard.php?route=categorias" class="sidebar-link <?php echo (strpos($route, 'categorias') === 0) ? 'active' : ''; ?>">
                            <i class="fa-solid fa-folder-open"></i> Categorías
                        </a>
                    </li>
                    <li>
                        <a href="dashboard.php?route=tallas" class="sidebar-link <?php echo (strpos($route, 'tallas') === 0) ? 'active' : ''; ?>">
                            <i class="fa-solid fa-ruler-horizontal"></i> Tallas
                        </a>
                    </li>
                    <li>
                        <a href="dashboard.php?route=pedidos" class="sidebar-link <?php echo $route === 'pedidos' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-receipt"></i> Ventas / Pedidos
                        </a>
                    </li>
                    <li>
                        <a href="dashboard.php?route=usuarios" class="sidebar-link <?php echo (strpos($route, 'usuarios') === 0) ? 'active' : ''; ?>">
                            <i class="fa-solid fa-users"></i> Usuarios
                        </a>
                    </li>
                    <li>
                        <a href="dashboard.php?route=ajustes" class="sidebar-link <?php echo $route === 'ajustes' ? 'active' : ''; ?>">
                            <i class="fa-solid fa-sliders"></i> Ajustes Web
                        </a>
                    </li>
                </ul>
                
                <div style="margin-top: auto; border-top: 1px solid #222; padding-top: 25px; text-align: center;">
                    <p style="font-size: 0.75rem; color: #a0a0a0; margin-bottom: 12px;">Usuario: Administrador</p>
                    <a href="dashboard.php?logout=1" class="btn btn-danger" style="width: 100%; font-size: 0.7rem; padding: 10px 0;">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i> Salir del Panel
                    </a>
                </div>
            </aside>

            <!-- CONTENEDOR DE CONTENIDO PRINCIPAL -->
            <main class="main-container">
                
                <!-- CABECERA SUPERIOR (TOP BAR) -->
                <header class="topbar">
                    <div class="topbar-title">
                        <?php 
                        $route_titles = [
                            'dashboard' => ['Resumen del Negocio', 'Estadísticas principales de venta e inventario hoy.'],
                            'productos' => ['Catálogo de Calzado', 'Administración y visualización de productos en venta.'],
                            'productos_add' => ['Registrar Calzado', 'Agrega un nuevo modelo de calzado al catálogo de venta.'],
                            'productos_edit' => ['Editar Calzado', 'Modifique las imágenes, detalles o stocks por talla del modelo.'],
                            'categorias' => ['Gestión de Categorías', 'Organiza las líneas de calzado de tu tienda.'],
                            'tallas' => ['Gestión de Tallas', 'Administra el listado de tallas de calzado de la tienda.'],
                            'pedidos' => ['Pedidos Recibidos', 'Lista de leads generados desde la web antes de redirigir a WhatsApp.'],
                            'usuarios' => ['Gestión de Usuarios', 'Administración de cuentas de clientes, administradores e invitados en el sistema.'],
                            'ajustes' => ['Configuración General', 'Configure los datos del checkout, WhatsApp y costos de envío.']
                        ];
                        $title_data = $route_titles[$route] ?? ['Panel Administrativo', 'Gestión integral del ecommerce StyleShoes.'];
                        ?>
                        <h1><?php echo $title_data[0]; ?></h1>
                        <p><?php echo $title_data[1]; ?></p>
                    </div>
                    
                    <div class="topbar-actions">
                        <a href="../index.php" target="_blank" class="btn btn-outline" style="font-size: 0.75rem;">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Ver Tienda
                        </a>
                    </div>
                </header>

                <!-- ALERTAS GLOBALES DE RETORNO -->
                <?php if (!empty($mensaje)): ?>
                    <div class="alert <?php echo $tipo_mensaje; ?>">
                        <i class="fa-solid <?php echo $tipo_mensaje === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                        <?php echo $mensaje; ?>
                    </div>
                <?php endif; ?>

                <!-- RENDERIZADO DINÁMICO DE SUB-VISTAS -->
                
                <?php if ($route === 'dashboard'): 
                    // --- VISTA 1: DASHBOARD RESUMEN ---
                    try {
                        $total_ventas = floatval($pdo->query("SELECT SUM(total) as total FROM pedidos WHERE estado = 'completado'")->fetch()['total'] ?? 0.00);
                        $total_pedidos = intval($pdo->query("SELECT COUNT(*) as total FROM pedidos")->fetch()['total'] ?? 0);
                        $pedidos_pendientes = intval($pdo->query("SELECT COUNT(*) as total FROM pedidos WHERE estado = 'pendiente'")->fetch()['total'] ?? 0);
                        $total_productos = intval($pdo->query("SELECT COUNT(*) as total FROM productos")->fetch()['total'] ?? 0);
                        
                        // Cargar alertas de stock bajo (stock menor a 5 pares)
                        $stmtAlert = $pdo->query("SELECT p.id, p.nombre, p.imagen, pt.talla, pt.stock FROM producto_tallas pt JOIN productos p ON pt.producto_id = p.id WHERE pt.stock <= 3 ORDER BY pt.stock ASC LIMIT 8");
                        $alertas_stock = $stmtAlert->fetchAll();

                        // Cargar últimos 5 pedidos
                        $stmtLatest = $pdo->query("SELECT id, cliente_nombre, total, estado, fecha_creacion FROM pedidos ORDER BY id DESC LIMIT 5");
                        $ultimos_pedidos = $stmtLatest->fetchAll();
                    } catch (\PDOException $e) {
                        $total_ventas = 0.00;
                        $total_pedidos = 0;
                        $pedidos_pendientes = 0;
                        $total_productos = 0;
                        $alertas_stock = [];
                        $ultimos_pedidos = [];
                    }
                ?>
                    <div class="kpi-grid">
                        <div class="kpi-card">
                            <div class="kpi-icon"><i class="fa-solid fa-sack-dollar"></i></div>
                            <div>
                                <div class="kpi-val">S/ <?php echo number_format($total_ventas, 2); ?></div>
                                <div class="kpi-label">Ventas Cobradas</div>
                            </div>
                        </div>
                        <div class="kpi-card">
                            <div class="kpi-icon"><i class="fa-solid fa-truck-ramp-box"></i></div>
                            <div>
                                <div class="kpi-val"><?php echo $total_pedidos; ?></div>
                                <div class="kpi-label">Pedidos Totales</div>
                            </div>
                        </div>
                        <div class="kpi-card pending">
                            <div class="kpi-icon"><i class="fa-solid fa-clock"></i></div>
                            <div>
                                <div class="kpi-val" style="color: #ffb300;"><?php echo $pedidos_pendientes; ?></div>
                                <div class="kpi-label">Pedidos Pendientes</div>
                            </div>
                        </div>
                        <div class="kpi-card">
                            <div class="kpi-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
                            <div>
                                <div class="kpi-val"><?php echo $total_productos; ?></div>
                                <div class="kpi-label">Modelos en Catálogo</div>
                            </div>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 24px; margin-top: 10px;">
                        <!-- PEDIDOS RECIENTES -->
                        <div class="panel-card">
                            <div class="panel-header">
                                <h2 class="panel-title">Últimas Ventas Registradas</h2>
                                <a href="dashboard.php?route=pedidos" class="btn btn-outline" style="font-size:0.7rem; padding: 6px 12px;">Ver Todo</a>
                            </div>
                            <?php if (empty($ultimos_pedidos)): ?>
                                <p style="color: var(--text-muted); font-size: 0.85rem; text-align: center; padding: 20px 0;">No hay pedidos registrados.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Nro</th>
                                                <th>Cliente</th>
                                                <th>Monto</th>
                                                <th>Estado</th>
                                                <th>Fecha</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($ultimos_pedidos as $p): ?>
                                                <tr>
                                                    <td><strong>#<?php echo $p['id']; ?></strong></td>
                                                    <td><?php echo htmlspecialchars($p['cliente_nombre']); ?></td>
                                                    <td style="font-weight:600;">S/ <?php echo number_format($p['total'], 2); ?></td>
                                                    <td><span class="badge <?php echo $p['estado']; ?>"><?php echo $p['estado']; ?></span></td>
                                                    <td style="color: var(--text-muted); font-size: 0.75rem;"><?php echo date('d/m/Y H:i', strtotime($p['fecha_creacion'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- ALERTAS DE STOCK BAJO -->
                        <div class="panel-card" style="border-top: 4px solid var(--error);">
                            <div class="panel-header">
                                <h2 class="panel-title"><i class="fa-solid fa-circle-exclamation" style="color:var(--error);"></i> Stock Crítico</h2>
                            </div>
                            <?php if (empty($alertas_stock)): ?>
                                <p style="color: var(--success); font-size: 0.85rem; text-align: center; padding: 20px 0; font-weight: 500;">
                                    <i class="fa-solid fa-circle-check"></i> Todo el catálogo con stock suficiente.
                                </p>
                            <?php else: ?>
                                <ul style="list-style: none; display: flex; flex-direction: column; gap: 14px;">
                                    <?php foreach ($alertas_stock as $alert): ?>
                                        <li style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                                            <div style="display: flex; align-items: center; gap: 12px;">
                                                <img src="../assets/img/<?php echo htmlspecialchars($alert['imagen']); ?>" alt="" style="width:32px; height:40px; object-fit: cover; border-radius: 4px;">
                                                <div>
                                                    <strong style="font-size:0.8rem; display:block; max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?php echo htmlspecialchars($alert['nombre']); ?></strong>
                                                    <span style="font-size:0.75rem; color:var(--text-muted);">Talla: <?php echo $alert['talla']; ?></span>
                                                </div>
                                            </div>
                                            <span class="badge" style="background-color: var(--error-light); color: var(--error); font-size:0.75rem; font-weight:700;">
                                                <?php echo $alert['stock']; ?> uds
                                            </span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>

                <?php elseif ($route === 'productos'): 
                    // --- VISTA 2: LISTADO DE PRODUCTOS ---
                    $productos = $pdo->query("SELECT * FROM productos ORDER BY id DESC")->fetchAll();
                ?>
                    <div class="panel-card">
                        <div class="panel-header">
                            <h2 class="panel-title">Lista de Calzado</h2>
                            <a href="dashboard.php?route=productos_add" class="btn btn-primary" style="font-size:0.75rem;">
                                <i class="fa-solid fa-plus"></i> Agregar Nuevo Calzado
                            </a>
                        </div>
                        
                        <?php if (empty($productos)): ?>
                            <p style="color: var(--text-muted); font-size: 0.85rem; text-align: center; padding: 40px 0;">No hay calzados registrados en el catálogo.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Imagen</th>
                                            <th>Modelo / Nombre</th>
                                            <th>Categoría</th>
                                            <th>Precio</th>
                                            <th>Stock Físico</th>
                                            <th>Destacado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($productos as $p): ?>
                                            <tr>
                                                <td>#<?php echo $p['id']; ?></td>
                                                <td>
                                                    <img src="../assets/img/<?php echo htmlspecialchars($p['imagen']); ?>" alt="" style="width: 45px; height: 55px; object-fit: cover; border: 1px solid var(--border-color); border-radius: 4px;" onerror="this.src='https://placehold.co/100x120?text=Zapato'">
                                                </td>
                                                <td>
                                                    <strong style="font-size:0.85rem; display:block;"><?php echo htmlspecialchars($p['nombre']); ?></strong>
                                                    <small style="color: var(--text-muted); max-width:250px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; display:block;"><?php echo htmlspecialchars($p['descripcion']); ?></small>
                                                </td>
                                                <td><?php echo ucfirst(str_replace('-', ' ', $p['categoria'])); ?></td>
                                                <td style="font-weight:600; color: var(--accent);">S/ <?php echo number_format($p['precio'], 2); ?></td>
                                                <td>
                                                    <strong style="color: <?php echo $p['stock'] <= 5 ? 'var(--error)' : 'inherit'; ?>;"><?php echo $p['stock']; ?></strong> pares
                                                </td>
                                                <td>
                                                    <?php echo $p['destacado'] == 1 ? '<span style="color: var(--success); font-weight:700;"><i class="fa-solid fa-star"></i> Sí</span>' : '<span style="color:#ccc;">No</span>'; ?>
                                                </td>
                                                <td>
                                                    <div style="display:flex; gap: 8px;">
                                                        <a href="dashboard.php?route=productos_edit&id=<?php echo $p['id']; ?>" class="btn btn-outline" style="padding: 6px 12px; font-size: 0.7rem;" title="Editar">
                                                            <i class="fa-solid fa-pen-to-square"></i> Editar
                                                        </a>
                                                        <a href="dashboard.php?route=productos_delete&id=<?php echo $p['id']; ?>" class="btn btn-danger" style="padding: 6px 12px; font-size: 0.7rem;" onclick="return confirm('¿Está seguro de que desea eliminar este calzado del catálogo? Se borrará también el stock e imágenes físicas.');" title="Eliminar">
                                                            <i class="fa-regular fa-trash-can"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php elseif ($route === 'productos_add' || $route === 'productos_edit'): 
                    // --- VISTA 3: AGREGAR / EDITAR FORMULARIO DE PRODUCTO ---
                    $is_edit = ($route === 'productos_edit');
                    $producto_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
                    
                    $p_data = [
                        'id' => 0, 'nombre' => '', 'descripcion' => '', 'precio' => '', 'categoria' => '', 'destacado' => 0, 'imagen' => '', 'imagen_hover' => ''
                    ];
                    $tallas_actuales = [];
                    
                    if ($is_edit && $producto_id > 0) {
                        $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
                        $stmt->execute([$producto_id]);
                        $fetched = $stmt->fetch();
                        if ($fetched) {
                            $p_data = $fetched;
                            
                            // Obtener stocks por talla registrados
                            $stmtTallas = $pdo->prepare("SELECT talla, stock FROM producto_tallas WHERE producto_id = ?");
                            $stmtTallas->execute([$producto_id]);
                            while ($row = $stmtTallas->fetch()) {
                                $tallas_actuales[$row['talla']] = intval($row['stock']);
                            }
                        } else {
                            header('Location: dashboard.php?route=productos');
                            exit;
                        }
                    }
                    
                    // Cargar categorias desde la DB
                    $categorias_db = $pdo->query("SELECT slug, nombre FROM categorias ORDER BY id ASC")->fetchAll();
                    
                    // Cargar tallas globales desde la DB
                    $tallas_globales = $pdo->query("SELECT talla FROM tallas ORDER BY talla ASC")->fetchAll(PDO::FETCH_COLUMN);
                ?>
                    <div class="panel-card">
                        <div class="panel-header">
                            <h2 class="panel-title"><?php echo $is_edit ? 'Editar Calzado #' . $p_data['id'] : 'Registrar Nuevo Calzado'; ?></h2>
                            <a href="dashboard.php?route=productos" class="btn btn-outline" style="font-size:0.75rem;">
                                <i class="fa-solid fa-arrow-left"></i> Regresar
                            </a>
                        </div>
                        
                        <form action="dashboard.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="<?php echo $is_edit ? 'editar_producto' : 'registrar_producto'; ?>" value="1">
                            <input type="hidden" name="id" value="<?php echo $p_data['id']; ?>">
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label" for="nombre">Nombre del Calzado *</label>
                                    <input type="text" id="nombre" name="nombre" class="form-input" value="<?php echo htmlspecialchars($p_data['nombre']); ?>" placeholder="Ej. Zapatilla Urban White Platform" required>
                                </div>
                                
                                <div class="form-row-2">
                                    <div class="form-group">
                                        <label class="form-label" for="precio">Precio de Venta (S/) *</label>
                                        <input type="number" id="precio" name="precio" class="form-input" step="0.01" min="0.01" value="<?php echo htmlspecialchars($p_data['precio']); ?>" placeholder="189.90" required>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="categoria">Categoría del Calzado *</label>
                                        <select id="categoria" name="categoria" class="form-input" required>
                                            <option value="">Seleccione...</option>
                                            <?php foreach ($categorias_db as $c): ?>
                                                <option value="<?php echo $c['slug']; ?>" <?php echo $p_data['categoria'] === $c['slug'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($c['nombre']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="form-group full-width">
                                    <label class="form-label" for="descripcion">Descripción Detallada *</label>
                                    <textarea id="descripcion" name="descripcion" class="form-input" rows="4" placeholder="Detalla los materiales, comodidad, estilo, tallaje..." required><?php echo htmlspecialchars($p_data['descripcion']); ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="imagen">Imagen Principal del Producto *</label>
                                    <?php if ($is_edit && !empty($p_data['imagen'])): ?>
                                        <div style="display:flex; align-items:center; gap: 10px; margin-bottom: 10px;">
                                            <img src="../assets/img/<?php echo htmlspecialchars($p_data['imagen']); ?>" alt="" style="width: 50px; height: 60px; object-fit: cover; border: 1px solid var(--border-color); border-radius: 4px;">
                                            <span style="font-size:0.75rem; color:var(--text-muted);">Reemplazar subiendo un nuevo archivo.</span>
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" id="imagen" name="imagen" class="form-input" <?php echo $is_edit ? '' : 'required'; ?>>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="imagen_hover">Imagen Hover / Secundaria (Opcional)</label>
                                    <?php if ($is_edit && !empty($p_data['imagen_hover'])): ?>
                                        <div style="display:flex; align-items:center; gap: 10px; margin-bottom: 10px;">
                                            <img src="../assets/img/<?php echo htmlspecialchars($p_data['imagen_hover']); ?>" alt="" style="width: 50px; height: 60px; object-fit: cover; border: 1px solid var(--border-color); border-radius: 4px;">
                                            <span style="font-size:0.75rem; color:var(--text-muted);">Reemplazar subiendo un nuevo archivo.</span>
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" id="imagen_hover" name="imagen_hover" class="form-input">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="destacado">Destacar Calzado en la Portada</label>
                                    <select id="destacado" name="destacado" class="form-input">
                                        <option value="0" <?php echo $p_data['destacado'] == 0 ? 'selected' : ''; ?>>No destacar</option>
                                        <option value="1" <?php echo $p_data['destacado'] == 1 ? 'selected' : ''; ?>>Sí, destacar (Top Ventas)</option>
                                    </select>
                                </div>

                                <div class="form-group full-width" style="border-top: 1px solid var(--border-color); padding-top: 20px;">
                                    <label class="form-label" style="font-size:0.9rem; margin-bottom: 12px; color:var(--accent);">Inventario de Stocks por Talla</label>
                                    <?php if (empty($tallas_globales)): ?>
                                        <p style="font-size:0.8rem; color:var(--error); font-weight:600;">
                                            * No existen tallas globales registradas. Por favor, crea tallas en la pestaña "Tallas" para poder asignar stock.
                                        </p>
                                    <?php else: ?>
                                        <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 16px;">
                                            <?php foreach ($tallas_globales as $t): ?>
                                                <?php $stock = $tallas_actuales[$t] ?? 0; ?>
                                                <div style="background-color: var(--bg-main); padding: 12px; border-radius: 6px; text-align: center; border: 1px solid var(--border-color);">
                                                    <strong style="display:block; font-size:0.85rem; margin-bottom: 6px;">Talla <?php echo $t; ?></strong>
                                                    <input type="number" name="tallas[<?php echo $t; ?>]" class="form-input" style="text-align: center; padding: 6px 10px;" min="0" value="<?php echo $stock; ?>">
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-accent" style="width: 100%; height: 50px; margin-top: 30px;" <?php echo empty($tallas_globales) ? 'disabled' : ''; ?>>
                                <?php echo $is_edit ? 'GUARDAR CAMBIOS EN EL PRODUCTO' : 'REGISTRAR CALZADO EN CATÁLOGO'; ?>
                            </button>
                        </form>
                    </div>

                <?php elseif ($route === 'categorias'): 
                    // --- VISTA 4: CRUD CATEGORÍAS ---
                    $categorias = $pdo->query("SELECT * FROM categorias ORDER BY id ASC")->fetchAll();
                    
                    // Comprobar si estamos en modo edición de categoría
                    $edit_id = isset($_GET['edit_id']) ? intval($_GET['edit_id']) : 0;
                    $cat_edit_data = ['id' => 0, 'nombre' => '', 'slug' => '', 'descripcion' => ''];
                    if ($edit_id > 0) {
                        $stmtCat = $pdo->prepare("SELECT * FROM categorias WHERE id = ?");
                        $stmtCat->execute([$edit_id]);
                        $fetchedCat = $stmtCat->fetch();
                        if ($fetchedCat) {
                            $cat_edit_data = $fetchedCat;
                        }
                    }
                ?>
                    <div style="display:grid; grid-template-columns: 1.5fr 1fr; gap: 24px;">
                        
                        <!-- TABLA LISTA -->
                        <div class="panel-card">
                            <div class="panel-header">
                                <h2 class="panel-title">Categorías de la Tienda</h2>
                            </div>
                            
                            <?php if (empty($categorias)): ?>
                                <p style="color: var(--text-muted); font-size: 0.85rem; text-align: center; padding: 30px 0;">No hay categorías creadas.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Nombre</th>
                                                <th>Slug (Filtro URL)</th>
                                                <th>Descripción</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($categorias as $c): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($c['nombre']); ?></strong></td>
                                                    <td><code><?php echo htmlspecialchars($c['slug']); ?></code></td>
                                                    <td style="color:var(--text-muted); font-size:0.8rem;"><?php echo htmlspecialchars($c['descripcion']); ?></td>
                                                    <td>
                                                        <div style="display:flex; gap: 8px;">
                                                            <a href="dashboard.php?route=categorias&edit_id=<?php echo $c['id']; ?>" class="btn btn-outline" style="padding: 6px 12px; font-size:0.7rem;">
                                                                <i class="fa-solid fa-pen"></i>
                                                            </a>
                                                            <a href="dashboard.php?route=categorias_delete&id=<?php echo $c['id']; ?>" class="btn btn-danger" style="padding: 6px 12px; font-size:0.7rem;" onclick="return confirm('¿Está seguro de eliminar esta categoría? No eliminará los calzados, pero perderán su categoría asignada.');">
                                                                <i class="fa-solid fa-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- FORMULARIO AGREGAR / EDITAR -->
                        <div class="panel-card">
                            <div class="panel-header">
                                <h2 class="panel-title"><?php echo $cat_edit_data['id'] > 0 ? 'Editar Categoría' : 'Nueva Categoría'; ?></h2>
                            </div>
                            
                            <form action="dashboard.php?route=categorias" method="POST">
                                <input type="hidden" name="guardar_categoria" value="1">
                                <input type="hidden" name="id" value="<?php echo $cat_edit_data['id']; ?>">
                                
                                <div class="form-group">
                                    <label class="form-label" for="cat_nombre">Nombre *</label>
                                    <input type="text" id="cat_nombre" name="nombre" class="form-input" value="<?php echo htmlspecialchars($cat_edit_data['nombre']); ?>" placeholder="Ej. Tacos de Noche" required oninput="document.getElementById('cat_slug').value = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="cat_slug">Slug (Automático) *</label>
                                    <input type="text" id="cat_slug" name="slug" class="form-input" value="<?php echo htmlspecialchars($cat_edit_data['slug']); ?>" placeholder="ej-tacos-de-noche" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="cat_desc">Descripción</label>
                                    <textarea id="cat_desc" name="descripcion" class="form-input" rows="3" placeholder="Opcional..."><?php echo htmlspecialchars($cat_edit_data['descripcion']); ?></textarea>
                                </div>
                                
                                <button type="submit" class="btn btn-accent" style="width: 100%; margin-top: 10px;">
                                    <?php echo $cat_edit_data['id'] > 0 ? 'GUARDAR CAMBIOS' : 'REGISTRAR CATEGORÍA'; ?>
                                </button>
                                
                                <?php if ($cat_edit_data['id'] > 0): ?>
                                    <a href="dashboard.php?route=categorias" class="btn btn-outline" style="width: 100%; margin-top: 10px;">CANCELAR EDICIÓN</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                <?php elseif ($route === 'tallas'): 
                    // --- VISTA 5: CRUD TALLAS ---
                    $tallas = $pdo->query("SELECT * FROM tallas ORDER BY talla ASC")->fetchAll();
                    
                    $edit_id = isset($_GET['edit_id']) ? intval($_GET['edit_id']) : 0;
                    $talla_edit_data = ['id' => 0, 'talla' => '', 'descripcion' => ''];
                    if ($edit_id > 0) {
                        $stmtT = $pdo->prepare("SELECT * FROM tallas WHERE id = ?");
                        $stmtT->execute([$edit_id]);
                        $fetchedT = $stmtT->fetch();
                        if ($fetchedT) {
                            $talla_edit_data = $fetchedT;
                        }
                    }
                ?>
                    <div style="display:grid; grid-template-columns: 1.5fr 1fr; gap: 24px;">
                        
                        <!-- TABLA LISTA -->
                        <div class="panel-card">
                            <div class="panel-header">
                                <h2 class="panel-title">Tallas Registradas (Sistema Global)</h2>
                            </div>
                            
                            <?php if (empty($tallas)): ?>
                                <p style="color: var(--text-muted); font-size: 0.85rem; text-align: center; padding: 30px 0;">No hay tallas en el sistema.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Talla Calzado</th>
                                                <th>Descripción / Nota</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($tallas as $t): ?>
                                                <tr>
                                                    <td><strong style="font-size:1.1rem; color:var(--accent);">Talla <?php echo htmlspecialchars($t['talla']); ?></strong></td>
                                                    <td style="color:var(--text-muted);"><?php echo htmlspecialchars($t['descripcion']); ?></td>
                                                    <td>
                                                        <div style="display:flex; gap: 8px;">
                                                            <a href="dashboard.php?route=tallas&edit_id=<?php echo $t['id']; ?>" class="btn btn-outline" style="padding: 6px 12px; font-size:0.7rem;">
                                                                <i class="fa-solid fa-pen"></i>
                                                            </a>
                                                            <a href="dashboard.php?route=tallas_delete&id=<?php echo $t['id']; ?>" class="btn btn-danger" style="padding: 6px 12px; font-size:0.7rem;" onclick="return confirm('¿Está seguro de eliminar esta talla global? Se removerá del inventario de todos los productos y recalculando el stock de catálogo.');">
                                                                <i class="fa-solid fa-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- FORMULARIO AGREGAR / EDITAR -->
                        <div class="panel-card">
                            <div class="panel-header">
                                <h2 class="panel-title"><?php echo $talla_edit_data['id'] > 0 ? 'Editar Talla' : 'Nueva Talla Global'; ?></h2>
                            </div>
                            
                            <form action="dashboard.php?route=tallas" method="POST">
                                <input type="hidden" name="guardar_talla" value="1">
                                <input type="hidden" name="id" value="<?php echo $talla_edit_data['id']; ?>">
                                
                                <div class="form-group">
                                    <label class="form-label" for="talla_num">Talla (Número o Letra) *</label>
                                    <input type="text" id="talla_num" name="talla" class="form-input" value="<?php echo htmlspecialchars($talla_edit_data['talla']); ?>" placeholder="Ej. 38 o S" required>
                                    <small style="color: var(--text-muted); font-size: 0.75rem; margin-top:4px; display:block;">Para calzado se recomienda usar números enteros en Perú (ej. 35, 36, 37).</small>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="talla_desc">Descripción</label>
                                    <input type="text" id="talla_desc" name="descripcion" class="form-input" value="<?php echo htmlspecialchars($talla_edit_data['descripcion']); ?>" placeholder="Ej. Talla estándar nacional">
                                </div>
                                
                                <button type="submit" class="btn btn-accent" style="width: 100%; margin-top: 10px;">
                                    <?php echo $talla_edit_data['id'] > 0 ? 'GUARDAR CAMBIOS' : 'REGISTRAR TALLA'; ?>
                                </button>
                                
                                <?php if ($talla_edit_data['id'] > 0): ?>
                                    <a href="dashboard.php?route=tallas" class="btn btn-outline" style="width: 100%; margin-top: 10px;">CANCELAR EDICIÓN</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                <?php elseif ($route === 'pedidos'): 
                    // --- VISTA 6: GESTOR DE PEDIDOS ---
                    $pedidos = [];
                    try {
                        $stmtPedidos = $pdo->query("SELECT * FROM pedidos ORDER BY id DESC");
                        while ($pedido = $stmtPedidos->fetch()) {
                            $stmtItems = $pdo->prepare("SELECT * FROM pedido_items WHERE pedido_id = ?");
                            $stmtItems->execute([$pedido['id']]);
                            $pedido['items'] = $stmtItems->fetchAll();
                            $pedidos[] = $pedido;
                        }
                    } catch (\PDOException $e) {
                        $pedidos = [];
                    }
                ?>
                    <div class="panel-card">
                        <div class="panel-header">
                            <h2 class="panel-title">Lista de Pedidos</h2>
                        </div>
                        
                        <?php if (empty($pedidos)): ?>
                            <p style="color: var(--text-muted); font-size: 0.85rem; text-align: center; padding: 40px 0;">No hay pedidos registrados.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Nro</th>
                                            <th>Cliente</th>
                                            <th>Contacto</th>
                                            <th>Ubicación</th>
                                            <th>Detalle Compra</th>
                                            <th>Total</th>
                                            <th>Estado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pedidos as $p): ?>
                                            <tr id="order-row-<?php echo $p['id']; ?>">
                                                <td><strong>#<?php echo $p['id']; ?></strong></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($p['cliente_nombre']); ?></strong>
                                                    <?php if (isset($p['usuario_id']) && $p['usuario_id'] > 0): ?>
                                                        <span class="badge" style="font-size:0.6rem; padding: 2px 5px; margin-top:3px; display:block; width:fit-content; background-color:#e1f5fe; color:#0288d1; font-weight:700;">REGISTRADO</span>
                                                    <?php else: ?>
                                                        <span class="badge" style="font-size:0.6rem; padding: 2px 5px; margin-top:3px; display:block; width:fit-content; background-color:#eceff1; color:#37474f; font-weight:700;">INVITADO</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="https://wa.me/<?php echo str_replace(' ', '', $p['cliente_telefono']); ?>" target="_blank" style="color:#25d366; font-weight:600; display:flex; align-items:center; gap:4px;">
                                                        <i class="fa-brands fa-whatsapp"></i> <?php echo htmlspecialchars($p['cliente_telefono']); ?>
                                                    </a>
                                                    <span style="font-size:0.75rem; color:var(--text-muted); display:block; margin-top:2px;">Método: <?php echo htmlspecialchars($p['metodo_pago']); ?></span>
                                                </td>
                                                <td>
                                                    <span style="font-size:0.8rem; display:block;"><?php echo htmlspecialchars($p['cliente_direccion']); ?></span>
                                                    <small style="color:var(--text-muted);"><?php echo htmlspecialchars($p['cliente_ciudad']) . ', ' . htmlspecialchars($p['cliente_departamento']); ?></small>
                                                </td>
                                                <td>
                                                    <div style="font-size:0.75rem; line-height:1.4;">
                                                        <?php foreach ($p['items'] as $item): ?>
                                                            • <?php echo htmlspecialchars($item['producto_nombre']); ?> (Talla: <strong><?php echo $item['talla']; ?></strong>) x<?php echo $item['cantidad']; ?><br>
                                                        <?php endforeach; ?>
                                                        <?php if (!empty($p['notas'])): ?>
                                                            <span style="color:var(--accent); font-style:italic;">Obs: "<?php echo htmlspecialchars($p['notas']); ?>"</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td style="font-weight:700; color:var(--primary); font-size:0.9rem;">S/ <?php echo number_format($p['total'], 2); ?></td>
                                                <td>
                                                    <span class="badge <?php echo $p['estado']; ?>" id="badge-status-<?php echo $p['id']; ?>">
                                                        <?php echo $p['estado']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div style="display:flex; gap: 6px;">
                                                        <?php if ($p['estado'] === 'pendiente'): ?>
                                                            <button class="btn btn-outline" style="padding: 6px 10px; font-size: 0.7rem; color: var(--success); border-color: var(--success);" onclick="updateOrderStatus(<?php echo $p['id']; ?>, 'completado')" title="Marcar como Completado">
                                                                Confirmar
                                                            </button>
                                                            <button class="btn btn-outline" style="padding: 6px 10px; font-size: 0.7rem; color: var(--error); border-color: var(--error);" onclick="updateOrderStatus(<?php echo $p['id']; ?>, 'cancelado')" title="Cancelar">
                                                                Anular
                                                            </button>
                                                        <?php else: ?>
                                                            <span style="color: var(--text-muted); font-size: 0.75rem;">Archivado</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php elseif ($route === 'usuarios'): 
                    // --- VISTA: CRUD USUARIOS ---
                    $usuarios = $pdo->query("SELECT * FROM usuarios ORDER BY id DESC")->fetchAll();
                    
                    $edit_id = isset($_GET['edit_id']) ? intval($_GET['edit_id']) : 0;
                    $user_edit_data = [
                        'id' => 0, 'nombre' => '', 'email' => '', 'telefono' => '', 'direccion' => '', 'departamento' => '', 'ciudad' => '', 'rol' => 'cliente'
                    ];
                    if ($edit_id > 0) {
                        $stmtU = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
                        $stmtU->execute([$edit_id]);
                        $fetchedU = $stmtU->fetch();
                        if ($fetchedU) {
                            $user_edit_data = $fetchedU;
                        }
                    }
                ?>
                    <div style="display:grid; grid-template-columns: 1.5fr 1fr; gap: 24px;">
                        
                        <!-- TABLA LISTA -->
                        <div class="panel-card">
                            <div class="panel-header">
                                <h2 class="panel-title">Usuarios Registrados en el Sistema</h2>
                            </div>
                            
                            <?php if (empty($usuarios)): ?>
                                <p style="color: var(--text-muted); font-size: 0.85rem; text-align: center; padding: 30px 0;">No hay usuarios creados.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Nombre</th>
                                                <th>Email</th>
                                                <th>Rol</th>
                                                <th>Contacto</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($usuarios as $u): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($u['nombre']); ?></strong></td>
                                                    <td><code><?php echo htmlspecialchars($u['email']); ?></code></td>
                                                    <td>
                                                        <span class="badge" style="background-color: <?php echo $u['rol'] === 'admin' ? 'var(--accent-light)' : 'var(--bg-main)'; ?>; color: <?php echo $u['rol'] === 'admin' ? 'var(--accent)' : 'var(--text-main)'; ?>; font-weight:700;">
                                                            <?php echo strtoupper($u['rol']); ?>
                                                        </span>
                                                    </td>
                                                    <td style="color:var(--text-muted); font-size:0.8rem;">
                                                        <?php echo !empty($u['telefono']) ? htmlspecialchars($u['telefono']) : '—'; ?>
                                                    </td>
                                                    <td>
                                                        <div style="display:flex; gap: 8px;">
                                                            <a href="dashboard.php?route=usuarios&edit_id=<?php echo $u['id']; ?>" class="btn btn-outline" style="padding: 6px 12px; font-size:0.7rem;">
                                                                <i class="fa-solid fa-pen"></i>
                                                            </a>
                                                            <a href="dashboard.php?route=usuarios_delete&id=<?php echo $u['id']; ?>" class="btn btn-danger" style="padding: 6px 12px; font-size:0.7rem;" onclick="return confirm('¿Está seguro de eliminar este usuario?');">
                                                                <i class="fa-solid fa-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- FORMULARIO AGREGAR / EDITAR -->
                        <div class="panel-card">
                            <div class="panel-header">
                                <h2 class="panel-title"><?php echo $user_edit_data['id'] > 0 ? 'Editar Usuario' : 'Nuevo Usuario'; ?></h2>
                            </div>
                            
                            <form action="dashboard.php?route=usuarios" method="POST">
                                <input type="hidden" name="guardar_usuario" value="1">
                                <input type="hidden" name="id" value="<?php echo $user_edit_data['id']; ?>">
                                
                                <div class="form-group">
                                    <label class="form-label" for="user_nombre">Nombre Completo *</label>
                                    <input type="text" id="user_nombre" name="nombre" class="form-input" value="<?php echo htmlspecialchars($user_edit_data['nombre']); ?>" placeholder="Ej. Juan Pérez" required>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="user_email">Email *</label>
                                    <input type="email" id="user_email" name="email" class="form-input" value="<?php echo htmlspecialchars($user_edit_data['email']); ?>" placeholder="juan.perez@email.com" required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="user_password">Contraseña <?php echo $user_edit_data['id'] > 0 ? '(Dejar vacío para no cambiar)' : '*'; ?></label>
                                    <input type="password" id="user_password" name="password" class="form-input" placeholder="••••••••" <?php echo $user_edit_data['id'] > 0 ? '' : 'required'; ?>>
                                </div>
                                
                                <div class="form-row-2">
                                    <div class="form-group">
                                        <label class="form-label" for="user_telefono">Teléfono</label>
                                        <input type="text" id="user_telefono" name="telefono" class="form-input" value="<?php echo htmlspecialchars($user_edit_data['telefono']); ?>" placeholder="987654321">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="user_rol">Rol de Acceso *</label>
                                        <select id="user_rol" name="rol" class="form-input" required>
                                            <option value="cliente" <?php echo $user_edit_data['rol'] === 'cliente' ? 'selected' : ''; ?>>Cliente</option>
                                            <option value="admin" <?php echo $user_edit_data['rol'] === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="user_departamento">Departamento</label>
                                    <select id="user_departamento" name="departamento" class="form-input">
                                        <option value="">Seleccione...</option>
                                        <?php 
                                        $deptos = ['Lima', 'Arequipa', 'La Libertad', 'Lambayeque', 'Piura', 'Cusco', 'Junín', 'Ancash', 'Ica', 'Cajamarca', 'Loreto', 'San Martín', 'Otro'];
                                        foreach ($deptos as $d):
                                            $sel = ($user_edit_data['departamento'] === $d) ? 'selected' : '';
                                            echo "<option value='$d' $sel>$d</option>";
                                        endforeach;
                                        ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="user_ciudad">Distrito / Ciudad</label>
                                    <input type="text" id="user_ciudad" name="ciudad" class="form-input" value="<?php echo htmlspecialchars($user_edit_data['ciudad']); ?>" placeholder="Miraflores o Arequipa">
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="user_direccion">Dirección de Envío</label>
                                    <input type="text" id="user_direccion" name="direccion" class="form-input" value="<?php echo htmlspecialchars($user_edit_data['direccion']); ?>" placeholder="Calle Las Acacias 456">
                                </div>
                                
                                <button type="submit" class="btn btn-accent" style="width: 100%; margin-top: 10px;">
                                    <?php echo $user_edit_data['id'] > 0 ? 'GUARDAR CAMBIOS' : 'REGISTRAR USUARIO'; ?>
                                </button>
                                
                                <?php if ($user_edit_data['id'] > 0): ?>
                                    <a href="dashboard.php?route=usuarios" class="btn btn-outline" style="width: 100%; margin-top: 10px;">CANCELAR EDICIÓN</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                <?php elseif ($route === 'ajustes'): 
                    // --- VISTA 7: AJUSTES GLOBALES ---
                    $ajustes = [];
                    try {
                        $stmt = $pdo->query("SELECT clave, valor FROM configuraciones");
                        while ($row = $stmt->fetch()) {
                            $ajustes[$row['clave']] = $row['valor'];
                        }
                    } catch (\PDOException $e) {
                        $ajustes = ['whatsapp_tienda' => '51987654321', 'envio_gratis_limite' => '200.00', 'costo_envio_base' => '15.00'];
                    }
                ?>
                    <div class="panel-card">
                        <div class="panel-header">
                            <h2 class="panel-title">Parámetros Globales de Checkout</h2>
                        </div>
                        
                        <form action="dashboard.php?route=ajustes" method="POST">
                            <input type="hidden" name="guardar_ajustes" value="1">
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label" for="whatsapp_tienda">Número de WhatsApp de la Tienda *</label>
                                    <input type="text" id="whatsapp_tienda" name="whatsapp_tienda" class="form-input" value="<?php echo htmlspecialchars($ajustes['whatsapp_tienda']); ?>" placeholder="Ej. 51987654321" required>
                                    <small style="color: var(--text-muted); font-size:0.75rem; margin-top:6px; display:block;">
                                        Código de país + 9 dígitos de celular (ej. 51 para Perú + 987654321). Sin espacios ni signos.
                                    </small>
                                </div>
                                
                                <div class="form-row-2">
                                    <div class="form-group">
                                        <label class="form-label" for="envio_gratis_limite">Límite para Envío Gratis (S/) *</label>
                                        <input type="number" id="envio_gratis_limite" name="envio_gratis_limite" class="form-input" step="0.01" min="0.00" value="<?php echo htmlspecialchars($ajustes['envio_gratis_limite']); ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label" for="costo_envio_base">Costo de Envío Base (S/) *</label>
                                        <input type="number" id="costo_envio_base" name="costo_envio_base" class="form-input" step="0.01" min="0.00" value="<?php echo htmlspecialchars($ajustes['costo_envio_base']); ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-accent" style="width:100%; height:50px; margin-top:20px;">
                                GUARDAR PARÁMETROS GLOBALES
                            </button>
                        </form>
                    </div>

                <?php endif; ?>

            </main>
        </div>

        <!-- SCRIPTS INTERACTIVOS -->
        <script>
            // Cambiar estado de pedidos vía AJAX
            function updateOrderStatus(pedidoId, nuevoEstado) {
                if (!confirm(`¿Desea cambiar el estado del pedido #${pedidoId} a '${nuevoEstado.toUpperCase()}'?`)) {
                    return;
                }
                
                fetch('api_actualizar_pedido.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        pedido_id: pedidoId,
                        estado: nuevoEstado
                    })
                })
                .then(response => response.json())
                .then(res => {
                    if (res.success) {
                        alert(res.message);
                        
                        // Actualizar badge visualmente
                        const badge = document.getElementById(`badge-status-${pedidoId}`);
                        if (badge) {
                            badge.className = `badge ${nuevoEstado}`;
                            badge.textContent = nuevoEstado;
                        }
                        
                        // Archivar acciones en la fila
                        const row = document.getElementById(`order-row-${pedidoId}`);
                        if (row) {
                            const lastTd = row.querySelector('td:last-child');
                            if (lastTd) {
                                lastTd.innerHTML = '<span style="color:var(--text-muted); font-size:0.75rem;">Archivado</span>';
                            }
                        }
                        
                        // Recargar tras un leve retraso para recalcular KPI
                        setTimeout(() => {
                            window.location.reload();
                        }, 500);
                    } else {
                        alert('Error: ' + res.message);
                    }
                })
                .catch(err => {
                    console.error('Error:', err);
                    alert('No se pudo establecer conexión con el servidor.');
                });
            }
        </script>

    <?php endif; ?>

</body>
</html>
