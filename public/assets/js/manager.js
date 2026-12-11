import { apiRequest, escapeHtml, formatPrice, showToast } from './api.js';

const STATUS_LABELS = {
    new: 'Нове',
    confirmed: 'Підтверджено',
    shipped: 'Відправлено',
    cancelled: 'Скасовано',
};

export function initManager({ getCategories, getAllComponents, onInventoryChanged }) {
    const kpisEl = document.getElementById('manager-kpis');
    const categorySelect = document.getElementById('admin-category-select');
    const addForm = document.getElementById('add-component-form');
    const stockTbody = document.getElementById('admin-stock-tbody');
    const ordersTbody = document.getElementById('admin-orders-tbody');

    function renderCategoryOptions() {
        categorySelect.innerHTML = getCategories()
            .map((cat) => `<option value="${cat.id}">${escapeHtml(cat.name)}</option>`)
            .join('');
    }

    function renderStockAndKpis(orders) {
        const components = getAllComponents();
        const totalUnits = components.reduce((s, c) => s + Number(c.stock_qty), 0);
        const warehouseValue = components.reduce((s, c) => s + Number(c.price) * Number(c.stock_qty), 0);
        const activeRevenue = orders
            .filter((o) => o.status !== 'cancelled')
            .reduce((s, o) => s + Number(o.total_amount), 0);

        kpisEl.innerHTML = `
            <div class="kpi-card"><div class="kpi-label">Позицій у каталозі</div><div class="kpi-value">${components.length}</div></div>
            <div class="kpi-card"><div class="kpi-label">Одиниць на складі</div><div class="kpi-value">${totalUnits} шт.</div></div>
            <div class="kpi-card"><div class="kpi-label">Вартість складу</div><div class="kpi-value">${formatPrice(warehouseValue)}</div></div>
            <div class="kpi-card"><div class="kpi-label">Сума активних замовлень</div><div class="kpi-value">${formatPrice(activeRevenue)}</div></div>
        `;

        stockTbody.innerHTML = components.map((c) => `
            <tr>
                <td><code>${escapeHtml(c.sku)}</code></td>
                <td>${escapeHtml(c.category_name)}</td>
                <td>${escapeHtml(c.brand)} ${escapeHtml(c.model)}</td>
                <td><input type="number" class="inline-input" step="0.01" min="0" value="${c.price}" data-price-id="${c.id}"></td>
                <td><input type="number" class="inline-input" step="1" min="0" value="${c.stock_qty}" data-stock-id="${c.id}"></td>
                <td><button type="button" class="btn btn-primary btn-sm" data-save-comp="${c.id}">Зберегти</button></td>
            </tr>
        `).join('');
    }

    function renderOrders(orders) {
        if (!orders.length) {
            ordersTbody.innerHTML = '<tr><td colspan="7" class="muted">Замовлень ще немає.</td></tr>';
            return;
        }

        ordersTbody.innerHTML = orders.map((o) => {
            const itemsList = (o.items || [])
                .map((i) => `${escapeHtml(i.brand)} ${escapeHtml(i.model)} × ${i.quantity}`)
                .join('<br>');

            const statusOptions = Object.entries(STATUS_LABELS).map(([code, label]) => `
                <option value="${code}" ${o.status === code ? 'selected' : ''}>${label}</option>
            `).join('');

            return `
                <tr>
                    <td><strong>#${o.id}</strong></td>
                    <td>${escapeHtml(o.created_at)}</td>
                    <td>
                        <strong>${escapeHtml(o.customer_name)}</strong><br>
                        <span class="muted">${escapeHtml(o.customer_phone)} · ${escapeHtml(o.delivery_address)}</span>
                    </td>
                    <td>${itemsList}</td>
                    <td><strong>${formatPrice(o.total_amount)}</strong></td>
                    <td>
                        <select data-order-status="${o.id}" ${o.status === 'cancelled' ? 'disabled' : ''}>
                            ${statusOptions}
                        </select>
                    </td>
                    <td>
                        <a href="/reports/order-invoice.php?id=${o.id}" target="_blank" class="btn btn-secondary btn-sm">Бланк</a>
                    </td>
                </tr>
            `;
        }).join('');
    }

    async function refresh() {
        renderCategoryOptions();
        try {
            const orders = await apiRequest('/api/orders');
            renderStockAndKpis(orders);
            renderOrders(orders);
        } catch (err) {
            showToast(err.message, true);
        }
    }

    addForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(addForm).entries());

        try {
            await apiRequest('/api/admin/components', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            addForm.reset();
            showToast('Нову комплектуючу додано до каталогу.');
            await onInventoryChanged();
        } catch (err) {
            showToast(err.message, true);
        }
    });

    stockTbody.addEventListener('click', async (event) => {
        const btn = event.target.closest('[data-save-comp]');
        if (!btn) return;
        const id = Number(btn.dataset.saveComp);
        const price = Number(stockTbody.querySelector(`[data-price-id="${id}"]`).value);
        const stockQty = Number(stockTbody.querySelector(`[data-stock-id="${id}"]`).value);

        try {
            await apiRequest(`/api/admin/components/${id}`, {
                method: 'PATCH',
                body: JSON.stringify({ price, stock_qty: stockQty }),
            });
            showToast('Ціну та залишок оновлено.');
            await onInventoryChanged();
        } catch (err) {
            showToast(err.message, true);
        }
    });

    ordersTbody.addEventListener('change', async (event) => {
        const select = event.target.closest('[data-order-status]');
        if (!select) return;
        const orderId = Number(select.dataset.orderStatus);

        try {
            await apiRequest(`/api/admin/orders/${orderId}/status`, {
                method: 'PATCH',
                body: JSON.stringify({ status: select.value }),
            });
            showToast(`Статус замовлення #${orderId} оновлено.`);
            await onInventoryChanged();
        } catch (err) {
            showToast(err.message, true);
            await refresh();
        }
    });

    return { refresh };
}