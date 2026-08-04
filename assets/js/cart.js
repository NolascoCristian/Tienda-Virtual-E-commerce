/**
 * Lógica del Carrito de Compras Mejorada (CRO & Drawer) - StyleShoes
 */

// Inicializar el carrito desde localStorage
let cart = JSON.parse(localStorage.getItem('styleshoes_cart')) || [];

// Configuraciones dinámicas de la tienda (con fallbacks si no se definen desde PHP)
const storeNumber = typeof STORES_CONFIG !== 'undefined' ? STORES_CONFIG.whatsapp : '51987654321';
const shippingThreshold = typeof STORES_CONFIG !== 'undefined' ? STORES_CONFIG.envio_limite : 200;
const shippingCost = typeof STORES_CONFIG !== 'undefined' ? STORES_CONFIG.envio_costo : 15;

document.addEventListener('DOMContentLoaded', () => {
    updateCartBadges();
    initCartDrawer();
    
    // Si estamos en la página de carrito
    if (document.getElementById('cart-items-list')) {
        renderCartPage();
    }
    
    // Si estamos en la página de checkout
    if (document.getElementById('checkout-items-summary')) {
        renderCheckoutSummary();
    }
});

// Guardar en localStorage y actualizar UIs
function saveCart() {
    localStorage.setItem('styleshoes_cart', JSON.stringify(cart));
    updateCartBadges();
    renderCartDrawer(); // Actualizar el drawer siempre que cambie el carrito
}

// Obtener cantidad total de artículos
function getCartCount() {
    return cart.reduce((total, item) => total + item.cantidad, 0);
}

// Obtener precio total del carrito
function getCartTotal() {
    return cart.reduce((total, item) => total + (item.precio * item.cantidad), 0);
}

// Actualizar contadores visuales
function updateCartBadges() {
    const badges = document.querySelectorAll('.cart-count');
    const count = getCartCount();
    badges.forEach(badge => {
        badge.textContent = count;
        badge.style.display = count > 0 ? 'flex' : 'none';
    });
}

// =========================================================================
// INICIALIZACIÓN Y LÓGICA DEL CART DRAWER (CARRITO LATERAL)
// =========================================================================
function initCartDrawer() {
    let drawer = document.getElementById('cart-drawer');
    let overlay = document.getElementById('cart-drawer-overlay');
    
    if (!drawer) {
        // Inyectar el HTML del Drawer al final del body
        const drawerHtml = `
            <div id="cart-drawer-overlay" class="cart-drawer-overlay" onclick="closeCartDrawer()"></div>
            <div id="cart-drawer" class="cart-drawer">
                <div class="drawer-header">
                    <h3 class="drawer-title">Bolsa de Compras (<span class="cart-count">0</span>)</h3>
                    <button class="btn-close-drawer" onclick="closeCartDrawer()">&times;</button>
                </div>
                
                <!-- Barra de Envío Gratis (CRO) -->
                <div class="free-shipping-container">
                    <div id="free-shipping-msg" class="free-shipping-text"></div>
                    <div class="progress-bar-bg">
                        <div id="free-shipping-progress" class="progress-bar-fill"></div>
                    </div>
                </div>
                
                <div id="drawer-items-list" class="drawer-body">
                    <!-- Contenido dinámico -->
                </div>
                
                <div class="drawer-footer">
                    <div class="summary-row" style="margin-bottom: 12px; font-weight: 500;">
                        <span>Subtotal:</span>
                        <strong id="drawer-subtotal" style="font-size: 1.15rem; color: var(--primary);">S/ 0.00</strong>
                    </div>
                    <p style="font-size: 0.75rem; color: var(--text-muted); margin-bottom: 16px;">* Envío calculado al finalizar compra.</p>
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <a href="carrito.php" class="btn btn-outline" style="width: 100%; text-align: center; padding: 12px 0;">Ver Bolsa Completa</a>
                        <a href="checkout.php" class="btn btn-primary" style="width: 100%; text-align: center; padding: 12px 0; letter-spacing: 1px;">Proceder al Pago</a>
                    </div>
                </div>
            </div>
        `;
        document.body.insertAdjacentHTML('beforeend', drawerHtml);
        
        drawer = document.getElementById('cart-drawer');
        overlay = document.getElementById('cart-drawer-overlay');
    }
    
    // Vincular clics en iconos de carrito para abrir el drawer
    const cartTriggers = document.querySelectorAll('.icon-btn[href="carrito.php"], .mobile-nav-item[href="carrito.php"]');
    cartTriggers.forEach(trigger => {
        trigger.addEventListener('click', (e) => {
            const path = window.location.pathname;
            if (!path.includes('carrito.php') && !path.includes('checkout.php')) {
                e.preventDefault();
                openCartDrawer();
            }
        });
    });
    
    renderCartDrawer();
}

function openCartDrawer() {
    const drawer = document.getElementById('cart-drawer');
    const overlay = document.getElementById('cart-drawer-overlay');
    if (drawer && overlay) {
        renderCartDrawer();
        drawer.classList.add('active');
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden'; 
    }
}

function closeCartDrawer() {
    const drawer = document.getElementById('cart-drawer');
    const overlay = document.getElementById('cart-drawer-overlay');
    if (drawer && overlay) {
        drawer.classList.remove('active');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    }
}

// Renderizar dinámicamente los artículos en el Cart Drawer
function renderCartDrawer() {
    const listContainer = document.getElementById('drawer-items-list');
    const subtotalEl = document.getElementById('drawer-subtotal');
    const freeShippingMsg = document.getElementById('free-shipping-msg');
    const freeShippingProgress = document.getElementById('free-shipping-progress');
    
    if (!listContainer) return;
    
    const subtotal = getCartTotal();
    
    // 1. Barra de progreso de envío gratis
    if (subtotal === 0) {
        freeShippingMsg.innerHTML = `Agrega calzados para calificar a <strong>Envío Gratis</strong>`;
        freeShippingProgress.style.width = `0%`;
    } else if (subtotal >= shippingThreshold) {
        freeShippingMsg.innerHTML = `🎉 ¡Felicidades! Tienes <strong>Envío Gratis</strong> a todo el Perú`;
        freeShippingProgress.style.width = `100%`;
    } else {
        const remaining = shippingThreshold - subtotal;
        const percent = Math.min((subtotal / shippingThreshold) * 100, 100);
        freeShippingMsg.innerHTML = `Te faltan <strong>S/ ${remaining.toFixed(2)}</strong> para <strong>Envío Gratis</strong>`;
        freeShippingProgress.style.width = `${percent}%`;
    }
    
    // 2. Subtotal
    if (subtotalEl) {
        subtotalEl.textContent = `S/ ${subtotal.toFixed(2)}`;
    }
    
    // 3. Renderizar listado de productos
    if (cart.length === 0) {
        listContainer.innerHTML = `
            <div class="drawer-empty">
                <div class="drawer-empty-icon">🛒</div>
                <h4 style="font-family: var(--font-serif); margin-bottom: 5px;">Tu bolsa está vacía</h4>
                <p style="font-size: 0.75rem; color: var(--text-muted); margin-bottom: 15px;">¡Agrega tus calzados favoritos!</p>
                <button class="btn btn-primary" onclick="closeCartDrawer()" style="padding: 10px 20px; font-size: 0.75rem;">Seguir Mirando</button>
            </div>
        `;
        return;
    }
    
    listContainer.innerHTML = '';
    cart.forEach(item => {
        const itemHtml = `
            <div class="drawer-item">
                <img src="assets/img/${item.imagen}" alt="${item.nombre}" class="drawer-item-img" onerror="this.src='https://placehold.co/150x200?text=Zapato'">
                <div class="drawer-item-details">
                    <h4 class="drawer-item-name">${item.nombre}</h4>
                    <span class="drawer-item-meta">Talla: <strong>${item.talla}</strong></span>
                    <span class="drawer-item-price">S/ ${item.precio.toFixed(2)}</span>
                    
                    <div class="drawer-item-qty-actions">
                        <div class="drawer-qty-selector">
                            <button class="drawer-qty-btn" onclick="updateQuantity('${item.cartItemId}', ${item.cantidad - 1})">-</button>
                            <input type="text" class="drawer-qty-input" value="${item.cantidad}" readonly>
                            <button class="drawer-qty-btn" onclick="updateQuantity('${item.cartItemId}', ${item.cantidad + 1})">+</button>
                        </div>
                        <button class="btn-drawer-remove" onclick="removeFromCart('${item.cartItemId}')">
                            <i class="fa-regular fa-trash-can"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
        listContainer.insertAdjacentHTML('beforeend', itemHtml);
    });
}

// =========================================================================
// AGREGAR, ELIMINAR Y ACTUALIZAR CANTIDADES
// =========================================================================

function addToCart(id, nombre, precio, imagen, talla, cantidad = 1) {
    if (!talla) {
        alert('Por favor, selecciona una talla antes de agregar.');
        return false;
    }
    
    const cartItemId = `${id}-${talla}`;
    const existingItem = cart.find(item => item.cartItemId === cartItemId);
    
    if (existingItem) {
        existingItem.cantidad += parseInt(cantidad);
    } else {
        cart.push({
            cartItemId: cartItemId,
            id: id,
            nombre: nombre,
            precio: parseFloat(precio),
            imagen: imagen,
            talla: talla,
            cantidad: parseInt(cantidad)
        });
    }
    
    saveCart();
    
    if (document.getElementById('cart-items-list')) {
        renderCartPage();
    }
    
    openCartDrawer();
    return true;
}

function removeFromCart(cartItemId) {
    cart = cart.filter(item => item.cartItemId !== cartItemId);
    saveCart();
    
    if (document.getElementById('cart-items-list')) {
        renderCartPage();
    }
    
    if (document.getElementById('checkout-items-summary')) {
        renderCheckoutSummary();
    }
}

function updateQuantity(cartItemId, nuevaCantidad) {
    nuevaCantidad = parseInt(nuevaCantidad);
    if (nuevaCantidad <= 0) {
        removeFromCart(cartItemId);
        return;
    }
    
    const item = cart.find(item => item.cartItemId === cartItemId);
    if (item) {
        item.cantidad = nuevaCantidad;
        saveCart();
        
        if (document.getElementById('cart-items-list')) {
            renderCartPage();
        }
    }
}

function clearCart() {
    cart = [];
    saveCart();
}

// =========================================================================
// RENDERIZADO DE LAS PÁGINAS INDEPENDIENTES (CARRITO Y CHECKOUT)
// =========================================================================

function renderCartPage() {
    const listContainer = document.getElementById('cart-items-list');
    const summaryContainer = document.getElementById('cart-summary');
    
    if (cart.length === 0) {
        listContainer.innerHTML = `
            <div class="empty-cart-message">
                <div class="empty-cart-icon">🛒</div>
                <h2 style="font-family: var(--font-serif); margin-bottom: 10px;">Tu carrito está vacío</h2>
                <p style="color: var(--text-muted); margin-bottom: 24px;">Descubre nuestras nuevas colecciones y agrega tus calzados favoritos.</p>
                <a href="index.php" class="btn btn-primary">Volver a la Tienda</a>
            </div>
        `;
        if (summaryContainer) summaryContainer.style.display = 'none';
        
        const cartGrid = document.querySelector('.cart-grid');
        if (cartGrid) cartGrid.style.gridTemplateColumns = '1fr';
        return;
    }
    
    const cartGrid = document.querySelector('.cart-grid');
    if (cartGrid && window.innerWidth > 768) {
        cartGrid.style.gridTemplateColumns = '1.8fr 1.2fr';
    }
    if (summaryContainer) summaryContainer.style.display = 'block';
    
    listContainer.innerHTML = '';
    cart.forEach(item => {
        const itemHtml = `
            <div class="cart-item">
                <a href="producto.php?id=${item.id}" class="cart-item-img-link">
                    <img src="assets/img/${item.imagen}" alt="${item.nombre}" class="cart-item-img" onerror="this.src='https://placehold.co/150x200?text=Zapato'">
                </a>
                <div class="cart-item-details">
                    <h3 class="cart-item-name"><a href="producto.php?id=${item.id}">${item.nombre}</a></h3>
                    <div class="cart-item-meta">
                        <span>Talla: <strong>${item.talla}</strong></span>
                    </div>
                    <div class="cart-item-price">S/ ${item.precio.toFixed(2)}</div>
                </div>
                <div class="cart-item-actions">
                    <div class="quantity-selector">
                        <button class="qty-btn minus" onclick="updateQuantity('${item.cartItemId}', ${item.cantidad - 1})">-</button>
                        <input type="text" class="qty-input" value="${item.cantidad}" readonly>
                        <button class="qty-btn plus" onclick="updateQuantity('${item.cartItemId}', ${item.cantidad + 1})">+</button>
                    </div>
                    <button class="btn-remove-item" onclick="removeFromCart('${item.cartItemId}')">
                        Eliminar
                    </button>
                </div>
            </div>
        `;
        listContainer.insertAdjacentHTML('beforeend', itemHtml);
    });
    
    const subtotal = getCartTotal();
    const envio = subtotal >= shippingThreshold ? 'Gratis' : `S/ ${shippingCost.toFixed(2)}`;
    const total = subtotal >= shippingThreshold ? subtotal : subtotal + shippingCost;
    
    // CRO: Barra de progreso de envío gratis en el carrito completo también
    let progressBarHtml = '';
    if (subtotal < shippingThreshold) {
        const remaining = shippingThreshold - subtotal;
        const percent = (subtotal / shippingThreshold) * 100;
        progressBarHtml = `
            <div class="free-shipping-container" style="margin-top: 20px; border-radius: 0;">
                <div class="free-shipping-text">Te faltan <strong>S/ ${remaining.toFixed(2)}</strong> para calificar a <strong>Envío Gratis</strong></div>
                <div class="progress-bar-bg"><div class="progress-bar-fill" style="width: ${percent}%;"></div></div>
            </div>
        `;
    } else {
        progressBarHtml = `
            <div class="free-shipping-container" style="margin-top: 20px; border-radius: 0; background-color: #e8f5e9; border-color: rgba(46,125,50,0.15); color: var(--success);">
                <div class="free-shipping-text">🎉 ¡Felicidades! Tu compra califica para <strong>Envío Gratis</strong></div>
                <div class="progress-bar-bg" style="background-color: #c8e6c9;"><div class="progress-bar-fill" style="width: 100%; background-color: var(--success);"></div></div>
            </div>
        `;
    }
    
    summaryContainer.innerHTML = `
        <div class="cart-summary-card">
            <h2 class="summary-title">Resumen de Compra</h2>
            <div class="summary-row">
                <span>Subtotal</span>
                <span>S/ ${subtotal.toFixed(2)}</span>
            </div>
            <div class="summary-row">
                <span>Envío (Nacional)</span>
                <span>${envio}</span>
            </div>
            <div class="summary-row total">
                <span>Total</span>
                <span>S/ ${total.toFixed(2)}</span>
            </div>
            ${progressBarHtml}
            <a href="checkout.php" class="btn btn-primary btn-checkout-link">Proceder al Pago</a>
            <a href="index.php" class="btn btn-outline" style="width: 100%; text-align: center; margin-top: 10px; padding: 12px 0;">Seguir Comprando</a>
        </div>
    `;
}

function renderCheckoutSummary() {
    const container = document.getElementById('checkout-items-summary');
    if (!container) return;
    
    if (cart.length === 0) {
        window.location.href = 'carrito.php';
        return;
    }
    
    container.innerHTML = '';
    cart.forEach(item => {
        const itemHtml = `
            <div class="checkout-item-mini">
                <div>
                    <span class="name">${item.nombre}</span>
                    <br>
                    <small style="color: var(--text-muted)">Cant: ${item.cantidad} | Talla: ${item.talla}</small>
                </div>
                <span class="price">S/ ${(item.precio * item.cantidad).toFixed(2)}</span>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', itemHtml);
    });
    
    const subtotal = getCartTotal();
    const envioVal = subtotal >= shippingThreshold ? 0 : shippingCost;
    const envioText = envioVal === 0 ? 'Gratis' : `S/ ${shippingCost.toFixed(2)}`;
    const total = subtotal + envioVal;
    
    document.getElementById('checkout-subtotal').textContent = `S/ ${subtotal.toFixed(2)}`;
    document.getElementById('checkout-envio').textContent = envioText;
    document.getElementById('checkout-total').textContent = `S/ ${total.toFixed(2)}`;
}

// ENVIAR PEDIDO POR WHATSAPP (CON PRE-REGISTRO EN BD VIA AJAX)
function sendOrderToWhatsApp(event) {
    event.preventDefault();
    
    if (cart.length === 0) {
        alert('Tu carrito está vacío.');
        return;
    }
    
    const nombre = document.getElementById('nombre').value.trim();
    const telefono = document.getElementById('telefono').value.trim();
    const direccion = document.getElementById('direccion').value.trim();
    const departamento = document.getElementById('departamento').value;
    const ciudad = document.getElementById('ciudad').value.trim();
    const notas = document.getElementById('notas').value.trim();
    
    const pagoEl = document.querySelector('input[name="pago"]:checked');
    const pago = pagoEl ? pagoEl.value : 'Yape / Plin';
    
    if (!nombre || !telefono || !direccion || !departamento || !ciudad) {
        alert('Por favor complete todos los campos obligatorios del envío.');
        return;
    }
    
    const subtotal = getCartTotal();
    const envioVal = subtotal >= shippingThreshold ? 0 : shippingCost;
    const total = subtotal + envioVal;

    // Compilar datos para guardar en la BD
    const orderData = {
        nombre: nombre,
        telefono: telefono,
        direccion: direccion,
        departamento: departamento,
        ciudad: ciudad,
        pago: pago,
        notas: notas,
        items: cart,
        usuario_id: (typeof CLIENT_SESSION_ID !== 'undefined' ? CLIENT_SESSION_ID : null)
    };

    // Cambiar estado del botón a cargando
    const submitBtn = event.target.querySelector('button[type="submit"]');
    let originalBtnText = '';
    if (submitBtn) {
        originalBtnText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> PROCESANDO PEDIDO...';
        submitBtn.disabled = true;
    }

    // Guardar pedido por AJAX
    fetch('admin/api_guardar_pedido.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(orderData)
    })
    .then(response => response.json())
    .then(res => {
        let message = `¡Hola *StyleShoes*! Deseo realizar un pedido de calzado:\n\n`;
        message += `🛍️ *DETALLE DE MI PEDIDO:*\n`;
        
        cart.forEach(item => {
            message += `- *${item.nombre}* x ${item.cantidad} (Talla: ${item.talla}) - S/ ${(item.precio * item.cantidad).toFixed(2)}\n`;
        });
        
        message += `\n💵 *Subtotal:* S/ ${subtotal.toFixed(2)}`;
        message += `\n🚚 *Costo de Envío:* ${envioVal === 0 ? 'Gratis' : 'S/ ' + shippingCost.toFixed(2)}`;
        message += `\n💰 *TOTAL A PAGAR: S/ ${total.toFixed(2)}*\n\n`;
        
        message += `👤 *DATOS DE ENTREGA:*\n`;
        message += `*Cliente:* ${nombre}\n`;
        message += `*Teléfono:* ${telefono}\n`;
        message += `*Dirección:* ${direccion}\n`;
        message += `*Ubicación:* ${ciudad}, ${departamento} - Perú\n`;
        message += `*Método de Pago:* ${pago}\n`;
        
        if (notas) {
            message += `*Notas:* ${notas}\n`;
        }
        
        if (res.success) {
            message += `\n🔢 *Nro de Pedido Registrado:* #${res.pedido_id}\n`;
        }
        
        message += `\nQuedo a la espera de sus datos de pago para confirmar el pedido. ¡Muchas gracias!`;
        
        const encodedText = encodeURIComponent(message);
        const waUrl = `https://wa.me/${storeNumber}?text=${encodedText}`;
        
        clearCart();
        window.open(waUrl, '_blank');
        
        alert('¡Pedido registrado con éxito! Serás redirigido a WhatsApp para finalizar la confirmación de tu pago con nuestro asesor.');
        window.location.href = 'index.php';
    })
    .catch(err => {
        console.error('Error al guardar en base de datos:', err);
        // Fallback: abrir whatsapp de todos modos si el backend falla localmente
        let message = `¡Hola *StyleShoes*! Deseo realizar un pedido de calzado:\n\n`;
        message += `🛍️ *DETALLE DE MI PEDIDO:*\n`;
        
        cart.forEach(item => {
            message += `- *${item.nombre}* x ${item.cantidad} (Talla: ${item.talla}) - S/ ${(item.precio * item.cantidad).toFixed(2)}\n`;
        });
        
        message += `\n💵 *Subtotal:* S/ ${subtotal.toFixed(2)}`;
        message += `\n🚚 *Costo de Envío:* ${envioVal === 0 ? 'Gratis' : 'S/ ' + shippingCost.toFixed(2)}`;
        message += `\n💰 *TOTAL A PAGAR: S/ ${total.toFixed(2)}*\n\n`;
        
        message += `👤 *DATOS DE ENTREGA:*\n`;
        message += `*Cliente:* ${nombre}\n`;
        message += `*Teléfono:* ${telefono}\n`;
        message += `*Dirección:* ${direccion}\n`;
        message += `*Ubicación:* ${ciudad}, ${departamento} - Perú\n`;
        message += `*Método de Pago:* ${pago}\n`;
        
        const encodedText = encodeURIComponent(message);
        const waUrl = `https://wa.me/${storeNumber}?text=${encodedText}`;
        
        clearCart();
        window.open(waUrl, '_blank');
        window.location.href = 'index.php';
    });
}
