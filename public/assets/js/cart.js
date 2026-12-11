import { apiRequest, escapeHtml, formatPrice, showToast } from './api.js';

const STORAGE_KEY = 'pc_components_cart_v1';

export function initCart({ getAllComponents, onOrderCreated }) {
    const container = document.getElementById('cart-items-container');
    const totalEl = document.getElementById('cart-total');
    const badgeEl = document.getElementById('cart-badge');
    const checkoutForm = document.getElementById('checkout-form');
    const bannerEl = document.getElementById('order-success-banner');

    // [{ componentId: number, quantity: number }]
    let cart = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');

    function persist() {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(cart));
        const count = cart.reduce((sum, item) => sum + item.quantity, 0);
        badgeEl.textContent = String(count);
    }

    function addItem(componentId, quantity = 1) {
        const comp = getAllComponents().find((c) => Number(c.id) === Number(componentId));
        if (!comp) return;

        const maxStock = Number(comp.stock_qty);
        if (maxStock <= 0) {
            showToast('Цього товару немає в наявності.', true);
            return;
        }

        const existing = cart.find((item) => item.componentId === Number(componentId));
        if (existing) {
            existing.quantity = Math.min(maxStock, existing.quantity + quantity);
        } else {
            cart.push({ componentId: Number(componentId), quantity: Math.min(maxStock, quantity) });
        }

        persist();
        render();
        showToast(`«${comp.brand} ${comp.model}» додано в кошик.`);
    }

    function addMany(items) {
        let added = 0;
        for (const item of items) {
            const comp = getAllComponents().find((c) => Number(c.id) === Number(item.component_id));
            if (!comp || Number(comp.stock_qty) <= 0) continue;

            const existing = cart.find((c) => c.componentId === Number(item.component_id));
            if (existing) {
                existing.quantity = Math.min(Number(comp.stock_qty), existing.quantity + item.quantity);
            } else {
                cart.push({
                    componentId: Number(item.component_id),
                    quantity: Math.min(Number(comp.stock_qty), item.quantity),
                });
            }
            added++;
        }
        persist();
        render();
        showToast(`До кошика додано позицій зі збірки: ${added}.`);
    }

    function render() {
        persist();
        const catalog = getAllComponents();

        if (!cart.length) {
            container.innerHTML = '<p class="muted">Кошик порожній. Оберіть комплектуючі в каталозі або конфігураторі.</p>';
            totalEl.textContent = formatPrice(0);
            return;
        }

        let grandTotal = 0;
        const rowsHtml = cart.map((entry) => {
            const comp = catalog.find((c) => Number(c.id) === entry.componentId);
            if (!comp) return '';

            const lineSum = Number(comp.price) * entry.quantity;
            grandTotal += lineSum;

            return `
                <tr>
                    <td>
                        <strong>${escapeHtml(comp.brand)} ${escapeHtml(comp.model)}</strong><br>
                        <span class="muted">${escapeHtml(comp.category_name)} · ${escapeHtml(comp.sku)}</span>
                    </td>
                    <td>${formatPrice(comp.price)}</td>
                    <td>
                        <input type="number" class="inline-input" min="1" max="${comp.stock_qty}" value="${entry.quantity}" data-cart-qty="${comp.id}">
                    </td>
                    <td><strong>${formatPrice(lineSum)}</strong></td>
                    <td>
                        <button type="button" class="btn btn-danger btn-sm" data-cart-remove="${comp.id}">×</button>
                    </td>
                </tr>
            `;
        }).join('');

        container.innerHTML = `
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Товар</th><th>Ціна</th><th>К-сть</th><th>Сума</th><th></th></tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
            </div>
        `;
        totalEl.textContent = formatPrice(grandTotal);
    }

    container.addEventListener('change', (event) => {
        const input = event.target.closest('[data-cart-qty]');
        if (!input) return;
        const id = Number(input.dataset.cartQty);
        const item = cart.find((c) => c.componentId === id);
        if (item) {
            item.quantity = Math.max(1, Number(input.value) || 1);
            render();
        }
    });

    container.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-cart-remove]');
        if (!btn) return;
        const id = Number(btn.dataset.cartRemove);
        cart = cart.filter((c) => c.componentId !== id);
        render();
    });

    checkoutForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!cart.length) {
            showToast('Кошик порожній.', true);
            return;
        }

        const formData = new FormData(checkoutForm);
        const payload = {
            customer_name: formData.get('customer_name'),
            customer_phone: formData.get('customer_phone'),
            customer_email: formData.get('customer_email'),
            delivery_address: formData.get('delivery_address'),
            items: cart.map((c) => ({ component_id: c.componentId, quantity: c.quantity })),
        };

        try {
            const order = await apiRequest('/api/orders', {
                method: 'POST',
                body: JSON.stringify(payload),
            });

            cart = [];
            checkoutForm.reset();
            render();

            bannerEl.classList.remove('hidden');
            bannerEl.innerHTML = `
                Замовлення <strong>№${order.id}</strong> на суму <strong>${formatPrice(order.total_amount)}</strong> успішно оформлено!
                <a href="/reports/order-invoice.php?id=${order.id}" target="_blank" class="btn btn-success btn-sm" style="margin-left: 10px;">
                    Відкрити бланк замовлення
                </a>
            `;
            showToast(`Замовлення №${order.id} створено, залишки на складі оновлено.`);
            await onOrderCreated();
        } catch (err) {
            showToast(err.message, true);
        }
    });

    return { addItem, addMany, render };
}