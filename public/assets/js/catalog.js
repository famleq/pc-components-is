import { apiRequest, escapeHtml, formatPrice, showToast } from './api.js';

export function initCatalog({ onAddToCart, onAddToBuild }) {
    const form = document.getElementById('catalog-filters');
    const resetBtn = document.getElementById('reset-filters');
    const grid = document.getElementById('catalog-grid');

    async function loadFilteredComponents() {
        const params = new URLSearchParams();
        const formData = new FormData(form);

        for (const [key, value] of formData.entries()) {
            const trimmed = String(value).trim();
            if (trimmed !== '') {
                params.set(key, trimmed);
            }
        }

        try {
            const query = params.toString();
            const items = await apiRequest(`/api/components${query ? `?${query}` : ''}`);
            renderCards(items);
        } catch (err) {
            showToast(err.message, true);
        }
    }

    function buildSpecsTags(comp) {
        const tags = [];
        if (comp.socket) tags.push(`Сокет: ${comp.socket}`);
        if (comp.ram_type) tags.push(`ОЗП: ${comp.ram_type}`);
        if (comp.form_factor) tags.push(`Форм-фактор: ${comp.form_factor}`);
        if (Number(comp.tdp_watts) > 0) tags.push(`TDP: ${comp.tdp_watts} Вт`);
        if (comp.psu_wattage) tags.push(`Потужність: ${comp.psu_wattage} Вт`);
        if (comp.length_mm) tags.push(`Довжина: ${comp.length_mm} мм`);
        if (comp.height_mm) tags.push(`Висота: ${comp.height_mm} мм`);
        if (comp.capacity_gb) tags.push(`Обсяг: ${comp.capacity_gb} ГБ`);
        return tags.map((t) => `<span class="spec-tag">${escapeHtml(t)}</span>`).join('');
    }

    function renderCards(items) {
        if (!items.length) {
            grid.innerHTML = '<div class="card full-span muted">За обраними параметрами комплектуючих не знайдено.</div>';
            return;
        }

        grid.innerHTML = items.map((comp) => {
            const inStock = Number(comp.stock_qty) > 0;
            return `
                <article class="comp-card">
                    <div>
                        <div class="comp-meta">
                            <span>${escapeHtml(comp.category_name)}</span>
                            <span>${escapeHtml(comp.sku)}</span>
                        </div>
                        <h3 class="comp-title">${escapeHtml(comp.brand)} ${escapeHtml(comp.model)}</h3>
                        <p class="comp-desc">${escapeHtml(comp.description || '')}</p>
                        <div class="specs-tags">${buildSpecsTags(comp)}</div>
                    </div>
                    <div class="comp-footer">
                        <div class="price-row">
                            <span class="price-val">${formatPrice(comp.price)}</span>
                            <span class="${inStock ? 'stock-ok' : 'stock-out'}">
                                ${inStock ? `В наявності: ${comp.stock_qty} шт.` : 'Немає в наявності'}
                            </span>
                        </div>
                        <div class="card-actions">
                            <button type="button" class="btn btn-secondary btn-sm" data-build-id="${comp.id}">
                                У збірку
                            </button>
                            <button type="button" class="btn btn-primary btn-sm" data-cart-id="${comp.id}" ${inStock ? '' : 'disabled'}>
                                В кошик
                            </button>
                        </div>
                    </div>
                </article>
            `;
        }).join('');
    }

    grid.addEventListener('click', (event) => {
        const buildBtn = event.target.closest('[data-build-id]');
        if (buildBtn) {
            onAddToBuild(Number(buildBtn.dataset.buildId));
            return;
        }
        const cartBtn = event.target.closest('[data-cart-id]');
        if (cartBtn) {
            onAddToCart(Number(cartBtn.dataset.cartId), 1);
        }
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        loadFilteredComponents();
    });

    resetBtn.addEventListener('click', () => {
        form.reset();
        loadFilteredComponents();
    });

    return { reload: loadFilteredComponents };
}