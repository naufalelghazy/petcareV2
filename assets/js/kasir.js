// Hybrid POS Shopping Cart System for PetCare
let cart = [];
let currentCategory = 'all';

function addToCart(item) {
    const id = parseInt(item.id_barang, 10);
    const existingIndex = cart.findIndex(c => parseInt(c.id_barang, 10) === id);
    if (existingIndex > -1) {
        if (item.tipe_item === 'retail' || item.tipe_item === 'repack') {
            if (cart[existingIndex].jumlah >= parseInt(item.stok, 10)) {
                alert('Stok barang tidak mencukupi! Tersisa: ' + item.stok);
                return;
            }
        }
        cart[existingIndex].jumlah += 1;
    } else {
        if ((item.tipe_item === 'retail' || item.tipe_item === 'repack') && parseInt(item.stok, 10) <= 0) {
            alert('Stok barang habis!');
            return;
        }
        cart.push({
            id_barang: id,
            kode_barang: item.kode_barang,
            nama_barang: item.nama_barang,
            tipe_item: item.tipe_item,
            harga_satuan: parseFloat(item.harga_jual),
            jumlah: 1
        });
    }
    renderCart();
}

function decrementCartById(idBarang) {
    const id = parseInt(idBarang, 10);
    const idx = cart.findIndex(c => parseInt(c.id_barang, 10) === id);
    if (idx === -1) return;
    updateCartQty(idx, cart[idx].jumlah - 1);
}

function updateCartQty(index, newQty) {
    newQty = parseInt(newQty, 10);
    if (newQty <= 0) {
        removeFromCart(index);
        return;
    }
    cart[index].jumlah = newQty;
    renderCart();
}

function removeFromCart(index) {
    cart.splice(index, 1);
    renderCart();
}

function clearCart() {
    cart = [];
    const bayarEl = document.getElementById('nominalBayar');
    if (bayarEl) bayarEl.value = '';
    renderCart();
}

function syncProductCardCounters() {
    const qtyMap = {};
    cart.forEach(item => {
        qtyMap[parseInt(item.id_barang, 10)] = item.jumlah;
    });

    document.querySelectorAll('.product-item-card[data-id]').forEach(card => {
        const id = parseInt(card.getAttribute('data-id'), 10);
        const qty = qtyMap[id] || 0;
        card.classList.toggle('in-cart', qty > 0);
        const qtyEl = card.querySelector('[data-qty-id]');
        if (qtyEl) qtyEl.textContent = String(qty);
    });
}

function renderCart() {
    const cartItemsEl = document.getElementById('cartItems');
    const totalBayarEl = document.getElementById('totalBayarDisplay');
    const subtotalEl = document.getElementById('subtotalDisplay');
    const countBadgeEl = document.getElementById('cartCountBadge');
    const cartInputEl = document.getElementById('cartInput');
    const serviceAlertEl = document.getElementById('serviceAlert');

    syncProductCardCounters();

    if (!cartItemsEl) return;

    const totalItems = cart.reduce((sum, item) => sum + item.jumlah, 0);
    if (countBadgeEl) {
        countBadgeEl.textContent = String(totalItems).padStart(2, '0');
    }

    if (cart.length === 0) {
        cartItemsEl.innerHTML = '<div style="text-align: center; color: #64748b; padding: 26px 10px; font-size: 12.5px;">Belum ada item. Klik tombol <strong>+</strong> pada menu di samping.</div>';
        if (totalBayarEl) totalBayarEl.innerText = 'Rp 0';
        if (subtotalEl) subtotalEl.innerText = 'Rp 0';
        if (cartInputEl) cartInputEl.value = JSON.stringify([]);
        if (serviceAlertEl) serviceAlertEl.style.display = 'none';
        calculateChange();
        return;
    }

    let total = 0;
    let hasGroomingService = false;
    let html = '';

    cart.forEach((item, idx) => {
        const subtotal = item.harga_satuan * item.jumlah;
        total += subtotal;
        if (item.tipe_item === 'jasa') {
            hasGroomingService = true;
        }

        html += `
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 8px 0; border-bottom: 1px solid #f1f5f9;">
                <div style="flex: 1; min-width: 0;">
                    <div style="font-weight: 600; font-size: 12.5px; color: #0f172a; line-height: 1.3;">
                        <span class="mono" style="color: #0277A8; font-weight: 700; margin-right: 4px;">${item.jumlah}x</span>
                        ${item.nama_barang}
                    </div>
                    <div class="mono" style="font-size: 11px; color: #64748b; margin-top: 2px;">
                        Rp ${item.harga_satuan.toLocaleString('id-ID')}
                    </div>
                </div>
                <div class="mono" style="font-weight: 700; font-size: 12.5px; color: #0f172a; white-space: nowrap;">
                    Rp ${subtotal.toLocaleString('id-ID')}
                </div>
                <button type="button" onclick="removeFromCart(${idx})" title="Hapus item" aria-label="Hapus ${item.nama_barang}" style="background: none; border: none; color: #dc2626; cursor: pointer; padding: 2px 6px; font-size: 16px; line-height: 1;">
                    &times;
                </button>
            </div>
        `;
    });

    cartItemsEl.innerHTML = html;
    const formattedTotal = 'Rp ' + total.toLocaleString('id-ID');
    if (totalBayarEl) totalBayarEl.innerText = formattedTotal;
    if (subtotalEl) subtotalEl.innerText = formattedTotal;
    if (cartInputEl) cartInputEl.value = JSON.stringify(cart);

    if (serviceAlertEl) {
        serviceAlertEl.style.display = hasGroomingService ? 'block' : 'none';
    }

    if (typeof activePaymentMethod !== 'undefined' && activePaymentMethod !== 'tunai') {
        const bayarEl = document.getElementById('nominalBayar');
        if (bayarEl) bayarEl.value = total;
    }

    calculateChange();
}

function calculateChange() {
    const bayarInput = document.getElementById('nominalBayar');
    const kembalianDisplay = document.getElementById('kembalianDisplay');
    if (!bayarInput || !kembalianDisplay) return;

    const total = cart.reduce((sum, item) => sum + (item.harga_satuan * item.jumlah), 0);
    if (total === 0) {
        kembalianDisplay.innerText = 'Rp 0';
        kembalianDisplay.style.color = '#047857';
        return;
    }
    const bayar = parseFloat(bayarInput.value) || 0;
    const kembali = bayar - total;

    if (kembali >= 0) {
        kembalianDisplay.innerText = 'Rp ' + kembali.toLocaleString('id-ID');
        kembalianDisplay.style.color = '#047857';
    } else {
        kembalianDisplay.innerText = '- Rp ' + Math.abs(kembali).toLocaleString('id-ID');
        kembalianDisplay.style.color = '#dc2626';
    }
}

function filterProducts(type) {
    currentCategory = type;
    const searchEl = document.getElementById('searchBox');
    const keyword = searchEl ? searchEl.value.trim().toLowerCase() : '';

    document.querySelectorAll('.product-item-card').forEach(card => {
        const itemType = card.getAttribute('data-type');
        const name = (card.getAttribute('data-name') || '').toLowerCase();
        const code = (card.getAttribute('data-code') || '').toLowerCase();
        const matchCat = (type === 'all' || itemType === type);
        const matchSearch = (keyword === '' || name.includes(keyword) || code.includes(keyword));
        card.style.display = (matchCat && matchSearch) ? '' : 'none';
    });

    document.querySelectorAll('.filter-pill').forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('data-type') === type);
    });
}

function searchProducts(keyword) {
    filterProducts(currentCategory);
}
