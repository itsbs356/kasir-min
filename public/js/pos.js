(function () {
    const dataNode = document.getElementById('productData');

    if (!dataNode) {
        return;
    }

    const products = JSON.parse(dataNode.textContent || '[]');
    const cart = new Map();

    const productGrid = document.getElementById('productGrid');
    const productSearch = document.getElementById('productSearch');
    const categoryTabs = document.getElementById('categoryTabs');
    const cartItems = document.getElementById('cartItems');
    const cartPayload = document.getElementById('cartPayload');
    const subtotalText = document.getElementById('subtotalText');
    const taxText = document.getElementById('taxText');
    const grandTotalText = document.getElementById('grandTotalText');
    const changeText = document.getElementById('changeText');
    const discountInput = document.getElementById('discountInput');
    const taxInput = document.getElementById('taxInput');
    const paidAmount = document.getElementById('paidAmount');
    const paymentMethod = document.getElementById('paymentMethod');
    const checkoutButton = document.getElementById('checkoutButton');
    const checkoutForm = document.getElementById('checkoutForm');
    const clearCart = document.getElementById('clearCart');
    const exactPayment = document.getElementById('exactPayment');

    let activeCategory = '';

    const money = (value) => new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value || 0));

    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    const getProduct = (id) => products.find((product) => Number(product.id) === Number(id));
    const subtotal = () => Array.from(cart.values()).reduce((total, item) => total + (item.product.price * item.quantity), 0);
    const discount = () => Math.min(Number(discountInput.value || 0), subtotal());
    const taxAmount = () => Math.round(Math.max(subtotal() - discount(), 0) * (Number(taxInput.value || 0) / 100));
    const grandTotal = () => Math.max(subtotal() - discount(), 0) + taxAmount();

    function renderProducts() {
        const keyword = productSearch.value.trim().toLowerCase();
        const visibleProducts = products.filter((product) => {
            const matchesCategory = !activeCategory || String(product.category_id) === String(activeCategory);
            const haystack = [product.name, product.sku, product.barcode, product.category].join(' ').toLowerCase();
            return matchesCategory && haystack.includes(keyword);
        });

        if (!visibleProducts.length) {
            productGrid.innerHTML = '<p class="empty-state">Produk tidak ditemukan.</p>';
            return;
        }

        productGrid.innerHTML = visibleProducts.map((product) => {
            const cartItem = cart.get(Number(product.id));
            const inCart = cartItem ? cartItem.quantity : 0;
            const available = product.stock - inCart;
            const disabled = available <= 0 ? 'disabled' : '';
            const stockClass = product.low_stock || available <= 0 ? 'badge-danger' : 'badge-success';

            return `
                <button type="button" class="product-tile" data-add-product="${product.id}" ${disabled}>
                    <strong>${escapeHtml(product.name)}</strong>
                    <small>${escapeHtml(product.sku)}${product.barcode ? ' / ' + escapeHtml(product.barcode) : ''}</small>
                    <span class="product-price">${money(product.price)}</span>
                    <span class="product-meta">
                        <small>${escapeHtml(product.category || 'Tanpa kategori')}</small>
                        <span class="badge ${stockClass}">${available} ${escapeHtml(product.unit)}</span>
                    </span>
                </button>
            `;
        }).join('');
    }

    function renderCart() {
        if (!cart.size) {
            cartItems.innerHTML = '<p class="empty-state">Pilih produk untuk mulai transaksi.</p>';
            cartPayload.value = '[]';
            checkoutButton.disabled = true;
            renderTotals();
            renderProducts();
            return;
        }

        cartItems.innerHTML = Array.from(cart.values()).map((item) => {
            const lineTotal = item.product.price * item.quantity;

            return `
                <div class="cart-line">
                    <div class="cart-line-header">
                        <div>
                            <strong>${escapeHtml(item.product.name)}</strong>
                            <small>${escapeHtml(item.product.sku)} - ${money(item.product.price)}</small>
                        </div>
                        <button type="button" class="remove-item" data-action="remove" data-id="${item.product.id}">Hapus</button>
                    </div>
                    <div class="cart-line-footer">
                        <div class="qty-control">
                            <button type="button" data-action="decrease" data-id="${item.product.id}">-</button>
                            <span>${item.quantity}</span>
                            <button type="button" data-action="increase" data-id="${item.product.id}">+</button>
                        </div>
                        <strong>${money(lineTotal)}</strong>
                    </div>
                </div>
            `;
        }).join('');

        cartPayload.value = JSON.stringify(Array.from(cart.values()).map((item) => ({
            id: item.product.id,
            quantity: item.quantity,
        })));
        checkoutButton.disabled = false;
        renderTotals();
        renderProducts();
    }

    function renderTotals() {
        const total = grandTotal();
        const paid = Number(paidAmount.value || 0);
        const change = paid - total;

        subtotalText.textContent = money(subtotal());
        taxText.textContent = money(taxAmount());
        grandTotalText.textContent = money(total);
        changeText.textContent = money(Math.max(change, 0));
    }

    function addProduct(id) {
        const product = getProduct(id);

        if (!product || product.stock <= 0) {
            return;
        }

        const existing = cart.get(Number(id));

        if (existing) {
            if (existing.quantity >= product.stock) {
                return;
            }

            existing.quantity += 1;
        } else {
            cart.set(Number(id), { product, quantity: 1 });
        }

        renderCart();
    }

    function setExactPayment() {
        paidAmount.value = Math.ceil(grandTotal());
        renderTotals();
    }

    productGrid.addEventListener('click', (event) => {
        const button = event.target.closest('[data-add-product]');
        if (!button) {
            return;
        }

        addProduct(button.dataset.addProduct);
    });

    categoryTabs.addEventListener('click', (event) => {
        const button = event.target.closest('[data-category-id]');
        if (!button) {
            return;
        }

        activeCategory = button.dataset.categoryId;
        categoryTabs.querySelectorAll('.category-tab').forEach((tab) => tab.classList.remove('active'));
        button.classList.add('active');
        renderProducts();
    });

    cartItems.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) {
            return;
        }

        const id = Number(button.dataset.id);
        const item = cart.get(id);

        if (!item) {
            return;
        }

        if (button.dataset.action === 'increase' && item.quantity < item.product.stock) {
            item.quantity += 1;
        }

        if (button.dataset.action === 'decrease') {
            item.quantity -= 1;
        }

        if (button.dataset.action === 'remove' || item.quantity <= 0) {
            cart.delete(id);
        }

        renderCart();
    });

    productSearch.addEventListener('input', renderProducts);
    productSearch.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') {
            return;
        }

        event.preventDefault();
        const keyword = productSearch.value.trim().toLowerCase();
        if (!keyword) {
            return;
        }

        const exact = products.find((product) => String(product.barcode || '').toLowerCase() === keyword || String(product.sku || '').toLowerCase() === keyword);

        if (exact) {
            addProduct(exact.id);
            productSearch.value = '';
            renderProducts();
        }
    });

    [discountInput, taxInput, paidAmount].forEach((input) => input.addEventListener('input', renderTotals));

    paymentMethod.addEventListener('change', () => {
        if (paymentMethod.value !== 'cash') {
            setExactPayment();
        }
    });

    exactPayment.addEventListener('click', setExactPayment);

    document.querySelectorAll('[data-add-payment]').forEach((button) => {
        button.addEventListener('click', () => {
            paidAmount.value = Number(paidAmount.value || 0) + Number(button.dataset.addPayment);
            renderTotals();
        });
    });

    clearCart.addEventListener('click', () => {
        cart.clear();
        renderCart();
    });

    checkoutForm.addEventListener('submit', (event) => {
        if (!cart.size || Number(paidAmount.value || 0) < grandTotal()) {
            event.preventDefault();
            renderTotals();
        }
    });

    renderProducts();
    renderCart();
})();
