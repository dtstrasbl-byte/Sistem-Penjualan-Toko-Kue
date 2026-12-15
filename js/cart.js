/**
 * CartManager — Mengelola keranjang belanja menggunakan localStorage
 * Idew Bakery Shopping Cart System
 */
class CartManager {
    constructor() {
        this.storageKey = 'idew_bakery_cart';
        this.notesKey = 'idew_bakery_cart_notes';
        this.listeners = [];
    }

    /** Ambil semua item dari keranjang */
    getCart() {
        try {
            const data = localStorage.getItem(this.storageKey);
            return data ? JSON.parse(data) : [];
        } catch (e) {
            console.error('Error reading cart:', e);
            return [];
        }
    }

    /** Simpan keranjang ke localStorage */
    saveCart(cart) {
        try {
            localStorage.setItem(this.storageKey, JSON.stringify(cart));
            this.notifyListeners();
        } catch (e) {
            console.error('Error saving cart:', e);
        }
    }

    /** Tambah item ke keranjang (dengan cek stok & catatan per item) */
    addToCart(product, quantity = 1, note = '') {
        const cleanNote = (note || '').trim();

        // Cek stok
        const stok = product.stok !== undefined ? parseInt(product.stok) : null;
        if (stok !== null && stok <= 0) {
            this.showToastError(product.nama, 'Stok habis!');
            return this.getCart();
        }

        const cart = this.getCart();
        const existingIndex = cart.findIndex(item => item.id == product.id);

        if (existingIndex > -1) {
            const newQty = cart[existingIndex].quantity + quantity;
            // Cek apakah melebihi stok
            if (stok !== null && newQty > stok) {
                this.showToastError(product.nama, `Stok tersisa ${stok} saja!`);
                return cart;
            }
            cart[existingIndex].quantity = newQty;
            if (cleanNote) {
                const prevNote = (cart[existingIndex].note || '').trim();
                if (!prevNote) {
                    cart[existingIndex].note = cleanNote;
                } else if (!prevNote.split('; ').includes(cleanNote)) {
                    cart[existingIndex].note = prevNote + '; ' + cleanNote;
                }
            }
        } else {
            if (stok !== null && quantity > stok) {
                this.showToastError(product.nama, `Stok tersisa ${stok} saja!`);
                return this.getCart();
            }
            cart.push({
                id: product.id,
                nama: product.nama,
                harga: parseFloat(product.harga),
                gambar: product.gambar,
                kategori: product.kategori,
                stok: stok,
                quantity: quantity,
                note: cleanNote
            });
        }

        this.saveCart(cart);
        this.showToast(product.nama, quantity, cleanNote);
        return cart;
    }

    /** Perbarui catatan khusus pada satu item di keranjang */
    updateItemNote(productId, note) {
        const cart = this.getCart();
        const item = cart.find(i => i.id == productId);
        if (item) {
            item.note = (note || '').trim();
            this.saveCart(cart);
        }
        return cart;
    }

    /** Ambil catatan umum pesanan dari localStorage */
    getOrderNotes() {
        try {
            return localStorage.getItem(this.notesKey) || '';
        } catch (e) {
            return '';
        }
    }

    /** Simpan catatan umum pesanan ke localStorage */
    saveOrderNotes(notes) {
        try {
            localStorage.setItem(this.notesKey, notes || '');
        } catch (e) {
            console.error('Error saving order notes:', e);
        }
    }

    /** Hapus item dari keranjang */
    removeFromCart(productId) {
        let cart = this.getCart();
        cart = cart.filter(item => item.id != productId);
        this.saveCart(cart);
        return cart;
    }

    /** Update jumlah item */
    updateQuantity(productId, newQuantity) {
        const cart = this.getCart();
        const item = cart.find(item => item.id == productId);
        if (item) {
            if (newQuantity <= 0) {
                return this.removeFromCart(productId);
            }
            item.quantity = newQuantity;
            this.saveCart(cart);
        }
        return cart;
    }

    /** Hitung total harga */
    getTotal() {
        return this.getCart().reduce((total, item) => {
            return total + (item.harga * item.quantity);
        }, 0);
    }

    /** Hitung jumlah total item */
    getItemCount() {
        return this.getCart().reduce((count, item) => count + item.quantity, 0);
    }

    /** Kosongkan keranjang */
    clearCart() {
        this.saveCart([]);
        this.saveOrderNotes('');
    }

    /** Checkout via WhatsApp */
    checkoutWhatsApp(notes = '') {
        const cart = this.getCart();
        if (cart.length === 0) {
            alert('Keranjang masih kosong!');
            return;
        }

        const whatsappNumber = window.STORE_WHATSAPP || '';
        if (!whatsappNumber) {
            alert('Nomor WhatsApp toko belum diatur oleh admin.');
            return;
        }

        let message = `Halo, saya ingin memesan:\n\n`;
        let grandTotal = 0;

        cart.forEach((item, index) => {
            const subtotal = item.harga * item.quantity;
            grandTotal += subtotal;
            message += `${index + 1}. *${item.nama}*\n`;
            message += `   Qty: ${item.quantity} x Rp ${new Intl.NumberFormat('id-ID').format(item.harga)}\n`;
            if (item.note && item.note.trim()) {
                message += `   Catatan: ${item.note.trim()}\n`;
            }
            message += `   Subtotal: Rp ${new Intl.NumberFormat('id-ID').format(subtotal)}\n\n`;
        });

        message += `──────────────────\n`;
        message += `*TOTAL: Rp ${new Intl.NumberFormat('id-ID').format(grandTotal)}*\n`;

        if (notes.trim()) {
            message += `\nCatatan Pesanan: ${notes}\n`;
        }

        message += `\nTerima kasih! 🎂`;

        const whatsappUrl = `https://wa.me/${whatsappNumber}?text=${encodeURIComponent(message)}`;
        window.open(whatsappUrl, '_blank');

        // Kosongkan keranjang setelah checkout
        this.clearCart();
    }

    /** Subscribe ke perubahan keranjang */
    onChange(callback) {
        this.listeners.push(callback);
    }

    /** Notify semua listener */
    notifyListeners() {
        this.listeners.forEach(cb => cb(this.getCart(), this.getItemCount(), this.getTotal()));
    }

    /** Toast notification */
    showToast(productName, quantity, note = '') {
        // Remove existing toast
        const existingToast = document.getElementById('cart-toast');
        if (existingToast) existingToast.remove();

        const safeDiv = document.createElement('div');
        safeDiv.textContent = productName || '';
        const safeName = safeDiv.innerHTML;
        let noteHtml = '';
        if (note) {
            const noteDiv = document.createElement('div');
            noteDiv.textContent = note;
            noteHtml = `<div style="font-size: 11px; opacity: 0.9; margin-top: 3px; font-style: italic;">"${noteDiv.innerHTML}"</div>`;
        }

        const toast = document.createElement('div');
        toast.id = 'cart-toast';
        toast.innerHTML = `
            <div style="
                position: fixed;
                top: 80px;
                right: 20px;
                background: linear-gradient(135deg, #10b981, #059669);
                color: white;
                padding: 16px 24px;
                border-radius: 16px;
                box-shadow: 0 10px 40px rgba(16, 185, 129, 0.4);
                z-index: 10000;
                display: flex;
                align-items: center;
                gap: 12px;
                animation: toastSlideIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
                backdrop-filter: blur(10px);
                font-family: 'Inter', sans-serif;
                max-width: 360px;
            ">
                <div style="
                    width: 40px; height: 40px;
                    background: rgba(255,255,255,0.2);
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    flex-shrink: 0;
                ">
                    <i class="fas fa-check" style="font-size: 18px;"></i>
                </div>
                <div>
                    <div style="font-weight: 700; font-size: 14px; margin-bottom: 2px;">Ditambahkan ke keranjang!</div>
                    <div style="font-size: 12px; opacity: 0.9;">${quantity}x ${safeName}</div>
                    ${noteHtml}
                </div>
            </div>
        `;

        // Add animation keyframes if not present
        if (!document.getElementById('cart-toast-styles')) {
            const style = document.createElement('style');
            style.id = 'cart-toast-styles';
            style.textContent = `
                @keyframes toastSlideIn {
                    0% { transform: translateX(120%); opacity: 0; }
                    100% { transform: translateX(0); opacity: 1; }
                }
                @keyframes toastSlideOut {
                    0% { transform: translateX(0); opacity: 1; }
                    100% { transform: translateX(120%); opacity: 0; }
                }
            `;
            document.head.appendChild(style);
        }

        document.body.appendChild(toast);

        // Auto remove after 2.5s
        setTimeout(() => {
            const inner = toast.querySelector('div');
            if (inner) inner.style.animation = 'toastSlideOut 0.3s ease-in forwards';
            setTimeout(() => toast.remove(), 300);
        }, 2500);
    }

    /** Format harga ke format Indonesia */
    formatPrice(price) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(price);
    }

    /** Toast error notification (stok habis, dll) */
    showToastError(productName, message) {
        const existingToast = document.getElementById('cart-toast');
        if (existingToast) existingToast.remove();

        const toast = document.createElement('div');
        toast.id = 'cart-toast';
        toast.innerHTML = `
            <div style="
                position: fixed;
                top: 80px;
                right: 20px;
                background: linear-gradient(135deg, #ef4444, #dc2626);
                color: white;
                padding: 16px 24px;
                border-radius: 16px;
                box-shadow: 0 10px 40px rgba(239, 68, 68, 0.4);
                z-index: 10000;
                display: flex;
                align-items: center;
                gap: 12px;
                animation: toastSlideIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
                font-family: 'Inter', sans-serif;
                max-width: 360px;
            ">
                <div style="
                    width: 40px; height: 40px;
                    background: rgba(255,255,255,0.2);
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    flex-shrink: 0;
                ">
                    <i class="fas fa-exclamation-triangle" style="font-size: 18px;"></i>
                </div>
                <div>
                    <div style="font-weight: 700; font-size: 14px; margin-bottom: 2px;">${message}</div>
                    <div style="font-size: 12px; opacity: 0.9;">${productName}</div>
                </div>
            </div>
        `;
        document.body.appendChild(toast);
        setTimeout(() => {
            const inner = toast.querySelector('div');
            if (inner) inner.style.animation = 'toastSlideOut 0.3s ease-in forwards';
            setTimeout(() => toast.remove(), 300);
        }, 2500);
    }
}

// Global cart instance
const cart = new CartManager();

/**
 * Global helper: tambah produk ke keranjang
 * Dipakai oleh onclick di product cards
 */
function addProductToCart(product, qty, note = '') {
    cart.addToCart(product, qty, note);
}
