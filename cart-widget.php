<!-- Cart Widget: Floating Button + Slide-out Panel -->
<!-- Include cart.js before this file -->
<?php if (isset($db) && function_exists('getStoreWhatsApp')): ?>
<script>window.STORE_WHATSAPP = <?php echo json_encode(getStoreWhatsApp($db)); ?>;</script>
<?php endif; ?>
<script src="js/cart.js"></script>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

    /* ===== Floating Cart Button ===== */
    #cart-floating-btn {
        position: fixed;
        bottom: 28px;
        right: 28px;
        width: 62px;
        height: 62px;
        background: linear-gradient(135deg, #3b82f6, #8b5cf6);
        border: none;
        border-radius: 50%;
        color: white;
        font-size: 24px;
        cursor: pointer;
        box-shadow: 0 8px 32px rgba(99, 102, 241, 0.45);
        z-index: 9990;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    #cart-floating-btn:hover {
        transform: scale(1.12);
        box-shadow: 0 12px 40px rgba(99, 102, 241, 0.55);
    }

    #cart-floating-btn:active {
        transform: scale(0.95);
    }

    /* Badge */
    #cart-badge {
        position: absolute;
        top: -4px;
        right: -4px;
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
        font-size: 12px;
        font-weight: 800;
        min-width: 22px;
        height: 22px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 6px;
        font-family: 'Inter', sans-serif;
        box-shadow: 0 2px 8px rgba(239, 68, 68, 0.5);
        transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    #cart-badge.pulse {
        animation: badgePulse 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    #cart-badge.hidden-badge {
        display: none;
    }

    @keyframes badgePulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.4); }
        100% { transform: scale(1); }
    }

    /* ===== Cart Overlay ===== */
    #cart-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(4px);
        z-index: 9995;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
    }

    #cart-overlay.active {
        opacity: 1;
        visibility: visible;
    }

    /* ===== Cart Panel ===== */
    #cart-panel {
        position: fixed;
        top: 0;
        right: 0;
        width: 420px;
        max-width: 100vw;
        height: 100vh;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        box-shadow: -8px 0 40px rgba(0, 0, 0, 0.15);
        z-index: 9999;
        transform: translateX(100%);
        transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        display: flex;
        flex-direction: column;
        font-family: 'Inter', sans-serif;
    }

    #cart-panel.open {
        transform: translateX(0);
    }

    /* Panel Header */
    .cart-header {
        padding: 20px 24px;
        background: linear-gradient(135deg, #3b82f6, #8b5cf6);
        color: white;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-shrink: 0;
    }

    .cart-header h2 {
        font-size: 20px;
        font-weight: 800;
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
    }

    .cart-header-count {
        background: rgba(255,255,255,0.25);
        padding: 2px 10px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
    }

    .cart-close-btn {
        background: rgba(255,255,255,0.2);
        border: none;
        color: white;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        transition: all 0.2s;
    }

    .cart-close-btn:hover {
        background: rgba(255,255,255,0.35);
        transform: rotate(90deg);
    }

    /* Cart Items Container */
    .cart-items-container {
        flex: 1;
        overflow-y: auto;
        padding: 16px;
    }

    .cart-items-container::-webkit-scrollbar {
        width: 6px;
    }

    .cart-items-container::-webkit-scrollbar-track {
        background: transparent;
    }

    .cart-items-container::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 3px;
    }

    /* Cart Item */
    .cart-item {
        display: flex;
        gap: 14px;
        padding: 14px;
        background: white;
        border-radius: 16px;
        margin-bottom: 12px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        transition: all 0.2s;
        animation: cartItemIn 0.3s ease-out;
    }

    @keyframes cartItemIn {
        0% { opacity: 0; transform: translateX(30px); }
        100% { opacity: 1; transform: translateX(0); }
    }

    .cart-item:hover {
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    }

    .cart-item-img {
        width: 72px;
        height: 72px;
        border-radius: 12px;
        object-fit: cover;
        flex-shrink: 0;
    }

    .cart-item-info {
        flex: 1;
        min-width: 0;
    }

    .cart-item-name {
        font-weight: 700;
        font-size: 14px;
        color: #1e293b;
        margin-bottom: 4px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .cart-item-price {
        font-size: 13px;
        color: #3b82f6;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .cart-item-note-wrap {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 8px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 4px 8px;
        transition: border-color 0.2s, background 0.2s;
    }

    .cart-item-note-wrap:focus-within {
        border-color: #3b82f6;
        background: #ffffff;
    }

    .cart-item-note-input {
        width: 100%;
        border: none;
        background: transparent;
        font-size: 12px;
        color: #475569;
        font-family: 'Inter', sans-serif;
        padding: 0;
    }

    .cart-item-note-input:focus {
        outline: none;
    }

    .cart-item-controls {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .cart-qty-btn {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        border: 1.5px solid #e2e8f0;
        background: white;
        color: #475569;
        font-size: 13px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.15s;
    }

    .cart-qty-btn:hover {
        border-color: #3b82f6;
        color: #3b82f6;
        background: #eff6ff;
    }

    .cart-qty-value {
        font-weight: 700;
        font-size: 14px;
        color: #1e293b;
        min-width: 24px;
        text-align: center;
    }

    .cart-item-subtotal {
        font-size: 13px;
        color: #64748b;
        margin-left: auto;
        padding-left: 8px;
    }

    .cart-item-remove {
        background: none;
        border: none;
        color: #ef4444;
        cursor: pointer;
        padding: 4px;
        border-radius: 6px;
        transition: all 0.15s;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .cart-item-remove:hover {
        background: #fef2f2;
    }

    /* Empty Cart */
    .cart-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 60px 24px;
        text-align: center;
    }

    .cart-empty-icon {
        font-size: 64px;
        color: #cbd5e1;
        margin-bottom: 16px;
    }

    .cart-empty h3 {
        font-size: 18px;
        font-weight: 700;
        color: #475569;
        margin: 0 0 8px 0;
    }

    .cart-empty p {
        font-size: 14px;
        color: #94a3b8;
        margin: 0;
    }

    /* Cart Footer */
    .cart-footer {
        padding: 20px 24px;
        border-top: 1px solid #e2e8f0;
        background: white;
        flex-shrink: 0;
    }

    .cart-total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 16px;
    }

    .cart-total-label {
        font-size: 16px;
        font-weight: 600;
        color: #475569;
    }

    .cart-total-amount {
        font-size: 22px;
        font-weight: 800;
        background: linear-gradient(135deg, #3b82f6, #8b5cf6);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .cart-notes-input {
        width: 100%;
        padding: 10px 14px;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        font-size: 13px;
        color: #475569;
        resize: none;
        font-family: 'Inter', sans-serif;
        margin-bottom: 12px;
        transition: border-color 0.2s;
        box-sizing: border-box;
    }

    .cart-notes-input:focus {
        outline: none;
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
    }

    .cart-checkout-btn {
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, #22c55e, #16a34a);
        color: white;
        border: none;
        border-radius: 14px;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        transition: all 0.2s;
        box-shadow: 0 4px 16px rgba(34, 197, 94, 0.3);
        font-family: 'Inter', sans-serif;
    }

    .cart-checkout-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 24px rgba(34, 197, 94, 0.4);
    }

    .cart-checkout-btn:active {
        transform: translateY(0);
    }

    .cart-clear-btn {
        width: 100%;
        padding: 10px;
        background: transparent;
        color: #ef4444;
        border: 1.5px solid #fecaca;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        margin-top: 8px;
        transition: all 0.2s;
        font-family: 'Inter', sans-serif;
    }

    .cart-clear-btn:hover {
        background: #fef2f2;
        border-color: #ef4444;
    }

    /* ===== Add to Cart Button Styles (reusable) ===== */
    .btn-add-cart {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 16px;
        background: linear-gradient(135deg, #f97316, #ea580c);
        color: white;
        border: none;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        font-family: 'Inter', sans-serif;
        box-shadow: 0 2px 8px rgba(249, 115, 22, 0.3);
    }

    .btn-add-cart:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 16px rgba(249, 115, 22, 0.4);
    }

    .btn-add-cart:active {
        transform: scale(0.97);
    }

    .btn-add-cart-lg {
        padding: 12px 24px;
        font-size: 15px;
        border-radius: 12px;
        width: 100%;
    }

    /* Responsive */
    @media (max-width: 480px) {
        #cart-panel {
            width: 100vw;
        }
        
        #cart-floating-btn {
            bottom: 20px;
            right: 20px;
            width: 56px;
            height: 56px;
            font-size: 22px;
        }
    }
</style>

<!-- Floating Cart Button -->
<button id="cart-floating-btn" onclick="toggleCartPanel()" aria-label="Buka Keranjang">
    <i class="fas fa-shopping-cart"></i>
    <span id="cart-badge" class="hidden-badge">0</span>
</button>

<!-- Cart Overlay -->
<div id="cart-overlay" onclick="closeCartPanel()"></div>

<!-- Cart Slide-out Panel -->
<div id="cart-panel">
    <!-- Header -->
    <div class="cart-header">
        <h2>
            <i class="fas fa-shopping-cart"></i>
            Keranjang
            <span class="cart-header-count" id="cart-header-count">0 item</span>
        </h2>
        <button class="cart-close-btn" onclick="closeCartPanel()" aria-label="Tutup Keranjang">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- Items -->
    <div class="cart-items-container" id="cart-items-container">
        <!-- Items will be rendered here by JS -->
    </div>

    <!-- Footer -->
    <div class="cart-footer" id="cart-footer" style="display: none;">
        <div class="cart-total-row">
            <span class="cart-total-label">Total Pesanan</span>
            <span class="cart-total-amount" id="cart-total-amount">Rp 0</span>
        </div>
        <textarea class="cart-notes-input" id="cart-checkout-notes" rows="2"
            placeholder="Catatan pesanan (opsional)..."></textarea>
        <a href="checkout.php" class="cart-checkout-btn" style="text-decoration:none;text-align:center;">
            <i class="fas fa-check-circle" style="font-size: 18px;"></i>
            Checkout Pesanan
        </a>
        <button class="cart-clear-btn" onclick="cartClearAll()">
            <i class="fas fa-trash-alt" style="margin-right: 4px;"></i>
            Kosongkan Keranjang
        </button>
    </div>
</div>

<script>
    // ===== Cart Panel UI Logic =====

    function toggleCartPanel() {
        const panel = document.getElementById('cart-panel');
        const overlay = document.getElementById('cart-overlay');
        if (panel.classList.contains('open')) {
            closeCartPanel();
        } else {
            panel.classList.add('open');
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
            renderCartItems();
        }
    }

    function closeCartPanel() {
        document.getElementById('cart-panel').classList.remove('open');
        document.getElementById('cart-overlay').classList.remove('active');
        document.body.style.overflow = '';
    }

    function renderCartItems() {
        const container = document.getElementById('cart-items-container');
        const footer = document.getElementById('cart-footer');
        const items = cart.getCart();

        if (items.length === 0) {
            container.innerHTML = `
                <div class="cart-empty">
                    <div class="cart-empty-icon">
                        <i class="fas fa-shopping-basket"></i>
                    </div>
                    <h3>Keranjang Kosong</h3>
                    <p>Yuk, mulai tambahkan kue favorit kamu!</p>
                </div>
            `;
            footer.style.display = 'none';
            return;
        }

        footer.style.display = 'block';
        let html = '';

        items.forEach(item => {
            const subtotal = item.harga * item.quantity;
            const itemNote = item.note ? escapeHtml(item.note) : '';
            html += `
                <div class="cart-item" id="cart-item-${item.id}">
                    <img src="admin/uploads/${escapeHtml(item.gambar)}" class="cart-item-img" alt="${escapeHtml(item.nama)}">
                    <div class="cart-item-info">
                        <div class="cart-item-name">${escapeHtml(item.nama)}</div>
                        <div class="cart-item-price">${cart.formatPrice(item.harga)}</div>
                        <div class="cart-item-note-wrap" title="Catatan untuk kue ini">
                            <i class="fas fa-pen text-slate-400" style="font-size:10px;color:#94a3b8;"></i>
                            <input type="text" class="cart-item-note-input"
                                placeholder="Tambah catatan kue..."
                                value="${itemNote}"
                                onchange="cartUpdateItemNote(${item.id}, this.value)">
                        </div>
                        <div class="cart-item-controls">
                            <button class="cart-qty-btn" onclick="cartUpdateQty(${item.id}, ${item.quantity - 1})">
                                <i class="fas fa-minus" style="font-size:10px"></i>
                            </button>
                            <span class="cart-qty-value">${item.quantity}</span>
                            <button class="cart-qty-btn" onclick="cartUpdateQty(${item.id}, ${item.quantity + 1})">
                                <i class="fas fa-plus" style="font-size:10px"></i>
                            </button>
                            <span class="cart-item-subtotal">${cart.formatPrice(subtotal)}</span>
                        </div>
                    </div>
                    <button class="cart-item-remove" onclick="cartRemoveItem(${item.id})" title="Hapus item">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>
            `;
        });

        container.innerHTML = html;
        document.getElementById('cart-total-amount').textContent = cart.formatPrice(cart.getTotal());
        const checkoutNotesEl = document.getElementById('cart-checkout-notes');
        if (checkoutNotesEl) {
            checkoutNotesEl.value = cart.getOrderNotes();
        }
    }

    function cartUpdateItemNote(productId, note) {
        cart.updateItemNote(productId, note);
    }

    function cartUpdateQty(productId, newQty) {
        cart.updateQuantity(productId, newQty);
        renderCartItems();
        updateCartBadges();
    }

    function cartRemoveItem(productId) {
        const el = document.getElementById('cart-item-' + productId);
        if (el) {
            el.style.transition = 'all 0.3s ease';
            el.style.opacity = '0';
            el.style.transform = 'translateX(50px)';
            setTimeout(() => {
                cart.removeFromCart(productId);
                renderCartItems();
                updateCartBadges();
            }, 300);
        } else {
            cart.removeFromCart(productId);
            renderCartItems();
            updateCartBadges();
        }
    }

    function cartClearAll() {
        if (confirm('Yakin ingin mengosongkan keranjang?')) {
            cart.clearCart();
            renderCartItems();
            updateCartBadges();
        }
    }


    /** Update all cart badge counters on the page */
    function updateCartBadges() {
        const count = cart.getItemCount();

        // Floating button badge
        const badge = document.getElementById('cart-badge');
        if (badge) {
            badge.textContent = count;
            if (count > 0) {
                badge.classList.remove('hidden-badge');
                badge.classList.add('pulse');
                setTimeout(() => badge.classList.remove('pulse'), 500);
            } else {
                badge.classList.add('hidden-badge');
            }
        }

        // Header count
        const headerCount = document.getElementById('cart-header-count');
        if (headerCount) {
            headerCount.textContent = count + ' item';
        }

        // Navbar badges
        document.querySelectorAll('.nav-cart-badge').forEach(el => {
            el.textContent = count;
            if (count > 0) {
                el.style.display = 'flex';
                el.classList.add('pulse');
                setTimeout(() => el.classList.remove('pulse'), 500);
            } else {
                el.style.display = 'none';
            }
        });
    }

    /** Helper: escape HTML for XSS safety */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text || '';
        return div.innerHTML;
    }

    /** Global function to add product to cart from any page */
    function addProductToCart(product, quantity, note) {
        quantity = quantity || 1;
        cart.addToCart(product, quantity, note || '');
        updateCartBadges();
    }

    // Subscribe to cart changes
    cart.onChange(function() {
        updateCartBadges();
    });

    // Initialize badges & general notes listener on page load
    document.addEventListener('DOMContentLoaded', function() {
        updateCartBadges();
        const checkoutNotesEl = document.getElementById('cart-checkout-notes');
        if (checkoutNotesEl) {
            checkoutNotesEl.value = cart.getOrderNotes();
            checkoutNotesEl.addEventListener('input', function() {
                cart.saveOrderNotes(this.value);
            });
        }
    });

    // Close cart on escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeCartPanel();
        }
    });
</script>
