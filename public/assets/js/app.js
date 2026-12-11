import { apiRequest, escapeHtml, showToast } from './api.js';
import { initCatalog } from './catalog.js';
import { initConfigurator } from './configurator.js';
import { initCart } from './cart.js';
import { initManager } from './manager.js';

let categories = [];
let allComponents = [];

function switchTab(tabName) {
    document.querySelectorAll('.tab-btn').forEach((btn) => {
        btn.classList.toggle('active', btn.dataset.tab === tabName);
    });
    document.querySelectorAll('.tab-panel').forEach((panel) => {
        panel.classList.toggle('active', panel.id === `tab-${tabName}`);
    });
}

async function bootstrap() {
    document.querySelectorAll('.tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => switchTab(btn.dataset.tab));
    });

    const cartModule = initCart({
        getAllComponents: () => allComponents,
        onOrderCreated: reloadSharedData,
    });

    const configuratorModule = initConfigurator({
        getCategories: () => categories,
        getAllComponents: () => allComponents,
        onAddManyToCart: (items) => {
            cartModule.addMany(items);
            switchTab('cart');
        },
    });

    const catalogModule = initCatalog({
        onAddToCart: (id, qty) => cartModule.addItem(id, qty),
        onAddToBuild: (id) => {
            configuratorModule.selectComponentById(id);
            switchTab('configurator');
        },
    });

    const managerModule = initManager({
        getCategories: () => categories,
        getAllComponents: () => allComponents,
        onInventoryChanged: reloadSharedData,
    });

    async function reloadSharedData() {
        try {
            [categories, allComponents] = await Promise.all([
                apiRequest('/api/categories'),
                apiRequest('/api/components'),
            ]);

            const filterCatSelect = document.getElementById('filter-category');
            const selectedFilter = filterCatSelect.value;
            filterCatSelect.innerHTML = '<option value="">Усі категорії</option>' +
                categories.map((c) => `<option value="${escapeHtml(c.slug)}">${escapeHtml(c.name)}</option>`).join('');
            filterCatSelect.value = selectedFilter;

            await catalogModule.reload();
            configuratorModule.refresh();
            cartModule.render();
            await managerModule.refresh();
        } catch (err) {
            showToast(err.message, true);
        }
    }

    await reloadSharedData();
}

bootstrap();