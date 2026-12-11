import { apiRequest, escapeHtml, formatPrice, showToast } from './api.js';

export function initConfigurator({ getCategories, getAllComponents, onAddManyToCart }) {
    const slotsContainer = document.getElementById('configurator-slots');
    const compatBox = document.getElementById('compatibility-box');
    const savedList = document.getElementById('saved-builds-list');
    const saveForm = document.getElementById('save-build-form');
    const addBuildToCartBtn = document.getElementById('add-build-to-cart-btn');
    const clearBtn = document.getElementById('clear-build-btn');

    // { [categorySlug]: { componentId: number, quantity: number } }
    let selection = {};
    let lastEvaluation = null;

    function getSelectedItemsPayload() {
        return Object.values(selection)
            .filter((entry) => entry && entry.componentId > 0)
            .map((entry) => ({
                component_id: entry.componentId,
                quantity: entry.quantity,
            }));
    }

    function renderSlots() {
        const categories = getCategories();
        const components = getAllComponents();

        slotsContainer.innerHTML = categories.map((cat) => {
            const options = components.filter((c) => c.category_slug === cat.slug);
            const current = selection[cat.slug] || { componentId: 0, quantity: 1 };
            const allowsMulti = cat.slug === 'ram' || cat.slug === 'storage';

            const optionsHtml = options.map((c) => `
                <option value="${c.id}" ${Number(c.id) === current.componentId ? 'selected' : ''}>
                    ${escapeHtml(c.brand)} ${escapeHtml(c.model)} — ${formatPrice(c.price)} (${c.stock_qty} шт.)
                </option>
            `).join('');

            return `
                <div class="slot-row">
                    <div class="slot-label">${escapeHtml(cat.name)}</div>
                    <select class="slot-select" data-slot-slug="${escapeHtml(cat.slug)}">
                        <option value="0">— Не обрано —</option>
                        ${optionsHtml}
                    </select>
                    ${allowsMulti
                ? `<input type="number" class="slot-qty" min="1" max="4" value="${current.quantity}" data-qty-slug="${escapeHtml(cat.slug)}" title="Кількість">`
                : `<span class="muted">1 шт.</span>`
            }
                </div>
            `;
        }).join('');
    }

    async function evaluateBuild() {
        const items = getSelectedItemsPayload();
        if (!items.length) {
            lastEvaluation = null;
            compatBox.className = 'card status-card';
            compatBox.innerHTML = `
                <h3>Перевірка сумісності</h3>
                <p class="muted">Оберіть комплектуючі у слотах ліворуч або натисніть «У збірку» в каталозі.</p>
            `;
            return;
        }

        try {
            const res = await apiRequest('/api/builds/check', {
                method: 'POST',
                body: JSON.stringify({ items }),
            });
            lastEvaluation = res;

            const isOk = Boolean(res.is_compatible);
            compatBox.className = `card status-card ${isOk ? 'status-ok-box' : 'status-err-box'}`;

            const errorsHtml = res.errors.length
                ? `<strong>Конфлікти сумісності:</strong><ul class="issue-list errors">${res.errors.map((e) => `<li>${escapeHtml(e)}</li>`).join('')}</ul>`
                : '';

            const warningsHtml = res.warnings.length
                ? `<strong>Комплектність:</strong><ul class="issue-list warnings">${res.warnings.map((w) => `<li>${escapeHtml(w)}</li>`).join('')}</ul>`
                : '';

            compatBox.innerHTML = `
                <h3>${isOk ? 'Конфігурація сумісна' : 'Виявлено несумісність'}</h3>
                <div class="wattage-box">
                    <div><span>Сумарний TDP системи:</span><strong>${res.estimated_wattage} Вт</strong></div>
                    <div><span>Рекомендований БЖ (×1.3):</span><strong>від ${res.recommended_psu_wattage} Вт</strong></div>
                    <div><span>Обраний БЖ:</span><strong>${res.selected_psu_wattage ? `${res.selected_psu_wattage} Вт` : 'не обрано'}</strong></div>
                    <div><span>Загальна вартість:</span><strong>${formatPrice(res.total_price)}</strong></div>
                </div>
                ${errorsHtml}
                ${warningsHtml}
            `;
        } catch (err) {
            showToast(err.message, true);
        }
    }

    async function loadSavedBuilds() {
        try {
            const builds = await apiRequest('/api/builds');
            if (!builds.length) {
                savedList.innerHTML = '<p class="muted">Збережених конфігурацій поки немає.</p>';
                return;
            }

            savedList.innerHTML = builds.map((b) => `
                <article class="card">
                    <div class="comp-meta">
                        <span>Збірка #${b.id}</span>
                        <span>${Number(b.is_compatible) === 1 ? 'Сумісна' : 'Є зауваження'}</span>
                    </div>
                    <h4 class="comp-title">${escapeHtml(b.title)}</h4>
                    <p class="muted">Потужність: ${b.estimated_wattage} Вт · Вартість: <strong>${formatPrice(b.total_price)}</strong></p>
                    <ul class="issue-list">
                        ${(b.items || []).map((i) => `<li>${escapeHtml(i.category_name)}: ${escapeHtml(i.brand)} ${escapeHtml(i.model)} × ${i.quantity}</li>`).join('')}
                    </ul>
                    <div class="card-actions" style="margin-top: 12px;">
                        <button type="button" class="btn btn-secondary btn-sm" data-load-build="${b.id}">Завантажити</button>
                        <a href="/reports/build-spec.php?id=${b.id}" target="_blank" class="btn btn-primary btn-sm">Специфікація</a>
                    </div>
                </article>
            `).join('');

            savedList.querySelectorAll('[data-load-build]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const target = builds.find((item) => Number(item.id) === Number(btn.dataset.loadBuild));
                    if (!target) return;
                    selection = {};
                    for (const item of target.items || []) {
                        selection[item.category_slug] = {
                            componentId: Number(item.component_id),
                            quantity: Number(item.quantity),
                        };
                    }
                    renderSlots();
                    evaluateBuild();
                    showToast(`Збірку «${target.title}» завантажено у конфігуратор.`);
                });
            });
        } catch (err) {
            showToast(err.message, true);
        }
    }

    slotsContainer.addEventListener('change', (event) => {
        const select = event.target.closest('[data-slot-slug]');
        if (select) {
            const slug = select.dataset.slotSlug;
            const componentId = Number(select.value);
            if (componentId === 0) {
                delete selection[slug];
            } else {
                const prevQty = selection[slug]?.quantity || 1;
                selection[slug] = { componentId, quantity: prevQty };
            }
            evaluateBuild();
            return;
        }

        const qtyInput = event.target.closest('[data-qty-slug]');
        if (qtyInput) {
            const slug = qtyInput.dataset.qtySlug;
            if (selection[slug]) {
                selection[slug].quantity = Math.max(1, Number(qtyInput.value) || 1);
                evaluateBuild();
            }
        }
    });

    clearBtn.addEventListener('click', () => {
        selection = {};
        renderSlots();
        evaluateBuild();
    });

    addBuildToCartBtn.addEventListener('click', () => {
        const items = getSelectedItemsPayload();
        if (!items.length) {
            showToast('Спочатку оберіть хоча б одну комплектуючу у конфігураторі.', true);
            return;
        }
        onAddManyToCart(items);
    });

    saveForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const items = getSelectedItemsPayload();
        const titleInput = document.getElementById('build-title');
        if (!items.length) {
            showToast('Додайте комплектуючі перед збереженням збірки.', true);
            return;
        }

        try {
            const created = await apiRequest('/api/builds', {
                method: 'POST',
                body: JSON.stringify({ title: titleInput.value, items }),
            });
            titleInput.value = '';
            showToast(`Збірку #${created.id} збережено в базі даних.`);
            await loadSavedBuilds();
        } catch (err) {
            showToast(err.message, true);
        }
    });

    function selectComponentById(componentId) {
        const comp = getAllComponents().find((c) => Number(c.id) === Number(componentId));
        if (!comp) return;
        selection[comp.category_slug] = { componentId: Number(comp.id), quantity: 1 };
        renderSlots();
        evaluateBuild();
        showToast(`${comp.brand} ${comp.model} додано до конфігуратора.`);
    }

    return {
        refresh() {
            renderSlots();
            evaluateBuild();
            loadSavedBuilds();
        },
        selectComponentById,
    };
}