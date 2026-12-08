<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Products Catalog Dashboard — {{ config('app.name', 'Laravel') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <!-- Header -->
        <header class="mb-8 flex flex-col gap-4 border-b border-slate-200 pb-6 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-600/20">
                        REST API v1
                    </span>
                    <span id="api-status-pill" class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 ring-1 ring-emerald-600/20">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        Ready
                    </span>
                </div>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Product &amp; Category Management
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Lightweight Blade &amp; Tailwind dashboard consuming <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-800">/api/products</code> and <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-800">/api/categories</code>.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 shadow-xs">
                    <label for="app-key-input" class="text-xs font-semibold tracking-wide text-slate-500 uppercase">
                        X-APP-KEY
                    </label>
                    <input
                        id="app-key-input"
                        type="text"
                        value="{{ $defaultAppKey }}"
                        class="w-28 border-0 bg-transparent p-0 text-sm font-mono text-slate-900 focus:ring-0 focus:outline-none"
                        placeholder="Enter key"
                    >
                </div>

                <button
                    id="open-categories-btn"
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50"
                >
                    Manage Categories
                </button>

                <button
                    id="open-create-product-btn"
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-500"
                >
                    + New Product
                </button>
            </div>
        </header>

        <!-- Summary Metrics -->
        <section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Matching Products</p>
                <p id="stat-total-products" class="mt-2 text-2xl font-bold text-slate-900">0</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Active on Page</p>
                <p id="stat-active-page" class="mt-2 text-2xl font-bold text-emerald-600">0</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Available Categories</p>
                <p id="stat-total-categories" class="mt-2 text-2xl font-bold text-indigo-600">0</p>
            </div>
        </section>

        <!-- Toast / Alert Banner -->
        <div id="alert-banner" class="mb-6 hidden rounded-xl border px-4 py-3 text-sm font-medium" role="alert"></div>

        <!-- Filters -->
        <section class="mb-6 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                <div class="md:col-span-5">
                    <label for="search-input" class="mb-1 block text-xs font-semibold text-slate-600">Search by Name</label>
                    <input
                        id="search-input"
                        type="search"
                        placeholder="Search products..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                    >
                </div>
                <div class="md:col-span-3">
                    <label for="status-filter" class="mb-1 block text-xs font-semibold text-slate-600">Status</label>
                    <select
                        id="status-filter"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                    >
                        <option value="">All Statuses</option>
                        <option value="1">Active (1)</option>
                        <option value="0">Inactive (0)</option>
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label for="category-filter" class="mb-1 block text-xs font-semibold text-slate-600">Category</label>
                    <select
                        id="category-filter"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                    >
                        <option value="">All Categories</option>
                    </select>
                </div>
                <div class="flex items-end md:col-span-1">
                    <button
                        id="reset-filters-btn"
                        type="button"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
                    >
                        Reset
                    </button>
                </div>
            </div>
        </section>

        <!-- Products Table -->
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold tracking-wider text-slate-500 uppercase">
                        <tr>
                            <th class="px-6 py-3.5">Product</th>
                            <th class="px-6 py-3.5">Price</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5">Categories</th>
                            <th class="px-6 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="products-tbody" class="divide-y divide-slate-100 bg-white">
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-500">Loading products...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-6 py-3 sm:flex-row">
                <p id="pagination-summary" class="text-xs text-slate-600">Showing 0 results</p>
                <div class="flex items-center gap-2">
                    <button
                        id="prev-page-btn"
                        type="button"
                        disabled
                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        Previous
                    </button>
                    <span id="page-indicator" class="text-xs font-medium text-slate-700">Page 1 of 1</span>
                    <button
                        id="next-page-btn"
                        type="button"
                        disabled
                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        Next
                    </button>
                </div>
            </div>
        </section>
    </div>

    <!-- Product Modal (Create / Edit) -->
    <div id="product-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
            <div class="mb-4 flex items-center justify-between">
                <h2 id="product-modal-title" class="text-lg font-bold text-slate-900">New Product</h2>
                <button type="button" data-close-modal="product-modal" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                    ✕
                </button>
            </div>

            <form id="product-form" class="space-y-4">
                <input type="hidden" id="product-id">

                <div>
                    <label for="product-name" class="mb-1 block text-xs font-semibold text-slate-700">Product Name *</label>
                    <input
                        id="product-name"
                        type="text"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                    >
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="product-price" class="mb-1 block text-xs font-semibold text-slate-700">Price ($) *</label>
                        <input
                            id="product-price"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                        >
                    </div>
                    <div>
                        <label for="product-status" class="mb-1 block text-xs font-semibold text-slate-700">Status *</label>
                        <select
                            id="product-status"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                        >
                            <option value="1">Active (1)</option>
                            <option value="0">Inactive (0)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="product-description" class="mb-1 block text-xs font-semibold text-slate-700">Description</label>
                    <textarea
                        id="product-description"
                        rows="3"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                    ></textarea>
                </div>

                <div>
                    <span class="mb-1.5 block text-xs font-semibold text-slate-700">Categories</span>
                    <div id="product-categories-checkboxes" class="grid max-h-36 grid-cols-2 gap-2 overflow-y-auto rounded-lg border border-slate-200 p-3"></div>
                </div>

                <div id="product-form-errors" class="hidden rounded-lg bg-rose-50 p-3 text-xs text-rose-700"></div>

                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        data-close-modal="product-modal"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500"
                    >
                        Save Product
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Assign Categories Modal -->
    <div id="assign-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900">Assign Categories</h2>
                <button type="button" data-close-modal="assign-modal" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                    ✕
                </button>
            </div>
            <p id="assign-product-label" class="mb-3 text-xs text-slate-600"></p>
            <form id="assign-form" class="space-y-4">
                <input type="hidden" id="assign-product-id">
                <div id="assign-checkboxes" class="grid max-h-48 grid-cols-1 gap-2 overflow-y-auto rounded-lg border border-slate-200 p-3"></div>
                <div id="assign-form-errors" class="hidden rounded-lg bg-rose-50 p-3 text-xs text-rose-700"></div>
                <div class="flex justify-end gap-2">
                    <button
                        type="button"
                        data-close-modal="assign-modal"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500"
                    >
                        Update Categories
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Manage Categories Modal -->
    <div id="categories-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900">Manage Categories</h2>
                <button type="button" data-close-modal="categories-modal" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                    ✕
                </button>
            </div>

            <form id="category-form" class="mb-4 flex gap-2">
                <input
                    id="new-category-name"
                    type="text"
                    required
                    placeholder="New category name..."
                    class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                >
                <button
                    type="submit"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500"
                >
                    Add
                </button>
            </form>

            <div id="category-form-errors" class="mb-3 hidden rounded-lg bg-rose-50 p-2.5 text-xs text-rose-700"></div>

            <ul id="categories-list" class="max-h-64 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200"></ul>
        </div>
    </div>

    <script>
        (() => {
            const state = {
                page: 1,
                perPage: 10,
                lastPage: 1,
                products: [],
                categories: [],
            };

            const els = {
                appKey: document.getElementById('app-key-input'),
                statusPill: document.getElementById('api-status-pill'),
                alertBanner: document.getElementById('alert-banner'),
                search: document.getElementById('search-input'),
                statusFilter: document.getElementById('status-filter'),
                categoryFilter: document.getElementById('category-filter'),
                resetFilters: document.getElementById('reset-filters-btn'),
                tbody: document.getElementById('products-tbody'),
                paginationSummary: document.getElementById('pagination-summary'),
                pageIndicator: document.getElementById('page-indicator'),
                prevPage: document.getElementById('prev-page-btn'),
                nextPage: document.getElementById('next-page-btn'),
                statTotalProducts: document.getElementById('stat-total-products'),
                statActivePage: document.getElementById('stat-active-page'),
                statTotalCategories: document.getElementById('stat-total-categories'),
                productModal: document.getElementById('product-modal'),
                productModalTitle: document.getElementById('product-modal-title'),
                productForm: document.getElementById('product-form'),
                productId: document.getElementById('product-id'),
                productName: document.getElementById('product-name'),
                productPrice: document.getElementById('product-price'),
                productStatus: document.getElementById('product-status'),
                productDescription: document.getElementById('product-description'),
                productCategoryBoxes: document.getElementById('product-categories-checkboxes'),
                productFormErrors: document.getElementById('product-form-errors'),
                assignModal: document.getElementById('assign-modal'),
                assignProductLabel: document.getElementById('assign-product-label'),
                assignProductId: document.getElementById('assign-product-id'),
                assignCheckboxes: document.getElementById('assign-checkboxes'),
                assignForm: document.getElementById('assign-form'),
                assignFormErrors: document.getElementById('assign-form-errors'),
                categoriesModal: document.getElementById('categories-modal'),
                categoryForm: document.getElementById('category-form'),
                newCategoryName: document.getElementById('new-category-name'),
                categoryFormErrors: document.getElementById('category-form-errors'),
                categoriesList: document.getElementById('categories-list'),
            };

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function showBanner(message, type = 'success') {
                const styles = type === 'error'
                    ? 'border-rose-200 bg-rose-50 text-rose-800'
                    : 'border-emerald-200 bg-emerald-50 text-emerald-800';
                els.alertBanner.className = `mb-6 rounded-xl border px-4 py-3 text-sm font-medium ${styles}`;
                els.alertBanner.textContent = message;
                els.alertBanner.classList.remove('hidden');
                clearTimeout(showBanner._timer);
                showBanner._timer = setTimeout(() => els.alertBanner.classList.add('hidden'), 4500);
            }

            function formatErrors(errors) {
                if (!errors || typeof errors !== 'object') {
                    return '';
                }
                return Object.values(errors).flat().join(' ');
            }

            async function apiRequest(url, options = {}) {
                const headers = {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-APP-KEY': els.appKey.value.trim(),
                    ...(options.headers || {}),
                };

                const response = await fetch(url, { ...options, headers });
                const payload = await response.json();

                if (!response.ok || payload.success === false) {
                    const detail = formatErrors(payload.errors);
                    const error = new Error(detail ? `${payload.message} ${detail}` : payload.message || 'API error');
                    error.payload = payload;
                    error.status = response.status;
                    throw error;
                }

                return payload;
            }

            function openModal(el) {
                el.classList.remove('hidden');
                el.classList.add('flex');
            }

            function closeModal(el) {
                el.classList.add('hidden');
                el.classList.remove('flex');
            }

            function renderCategorySelectAndList() {
                const selectedFilter = els.categoryFilter.value;
                els.categoryFilter.innerHTML = '<option value="">All Categories</option>';
                state.categories.forEach((cat) => {
                    const opt = document.createElement('option');
                    opt.value = String(cat.id);
                    opt.textContent = cat.name;
                    if (String(cat.id) === selectedFilter) {
                        opt.selected = true;
                    }
                    els.categoryFilter.appendChild(opt);
                });

                els.statTotalCategories.textContent = String(state.categories.length);

                els.categoriesList.innerHTML = state.categories.length === 0
                    ? '<li class="px-4 py-6 text-center text-xs text-slate-500">No categories found.</li>'
                    : state.categories.map((cat) => `
                        <li class="flex items-center justify-between px-4 py-2.5 text-sm">
                            <span class="font-medium text-slate-800">${escapeHtml(cat.name)}</span>
                            <button
                                type="button"
                                data-delete-category="${cat.id}"
                                class="text-xs font-semibold text-rose-600 hover:text-rose-800"
                            >
                                Delete
                            </button>
                        </li>
                    `).join('');
            }

            function renderCheckboxes(container, selectedIds = []) {
                const selectedSet = new Set(selectedIds.map(Number));
                if (state.categories.length === 0) {
                    container.innerHTML = '<p class="col-span-2 text-xs text-slate-500">Create categories first using Manage Categories.</p>';
                    return;
                }
                container.innerHTML = state.categories.map((cat) => `
                    <label class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1 text-xs text-slate-700 hover:bg-slate-50">
                        <input
                            type="checkbox"
                            value="${cat.id}"
                            ${selectedSet.has(Number(cat.id)) ? 'checked' : ''}
                            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        >
                        <span>${escapeHtml(cat.name)}</span>
                    </label>
                `).join('');
            }

            function renderProducts(meta) {
                const activeCount = state.products.filter((p) => Number(p.status) === 1).length;
                els.statTotalProducts.textContent = String(meta?.total ?? state.products.length);
                els.statActivePage.textContent = String(activeCount);

                if (state.products.length === 0) {
                    els.tbody.innerHTML = '<tr><td colspan="5" class="px-6 py-12 text-center text-slate-500">No products match your filters.</td></tr>';
                } else {
                    els.tbody.innerHTML = state.products.map((product) => {
                        const isActive = Number(product.status) === 1;
                        const statusBadge = isActive
                            ? '<span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-600/20">Active</span>'
                            : '<span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 ring-1 ring-slate-500/20">Inactive</span>';

                        const categoriesHtml = (product.categories || []).length > 0
                            ? product.categories.map((cat) => `<span class="inline-flex rounded-md bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">${escapeHtml(cat.name)}</span>`).join(' ')
                            : '<span class="text-xs text-slate-400">Uncategorized</span>';

                        return `
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-900">${escapeHtml(product.name)}</div>
                                    <div class="mt-0.5 max-w-md truncate text-xs text-slate-500">${escapeHtml(product.description || 'No description')}</div>
                                </td>
                                <td class="px-6 py-4 font-mono font-medium text-slate-900">$${Number(product.price).toFixed(2)}</td>
                                <td class="px-6 py-4">${statusBadge}</td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap gap-1.5">${categoriesHtml}</div>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button" data-assign-product="${product.id}" class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                            Categories
                                        </button>
                                        <button type="button" data-edit-product="${product.id}" class="rounded-md border border-indigo-200 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">
                                            Edit
                                        </button>
                                        <button type="button" data-delete-product="${product.id}" class="rounded-md border border-rose-200 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        `;
                    }).join('');
                }

                const currentPage = meta?.current_page ?? 1;
                const lastPage = meta?.last_page ?? 1;
                const total = meta?.total ?? 0;
                const from = meta?.from ?? 0;
                const to = meta?.to ?? 0;

                state.page = currentPage;
                state.lastPage = lastPage;
                els.paginationSummary.textContent = total > 0
                    ? `Showing ${from}-${to} of ${total} products`
                    : 'Showing 0 results';
                els.pageIndicator.textContent = `Page ${currentPage} of ${lastPage}`;
                els.prevPage.disabled = currentPage <= 1;
                els.nextPage.disabled = currentPage >= lastPage;
            }

            async function loadCategories() {
                const payload = await apiRequest('/api/categories');
                state.categories = payload.data || [];
                renderCategorySelectAndList();
            }

            async function loadProducts() {
                const params = new URLSearchParams({
                    page: String(state.page),
                    per_page: String(state.perPage),
                });

                if (els.search.value.trim() !== '') {
                    params.set('search', els.search.value.trim());
                }
                if (els.statusFilter.value !== '') {
                    params.set('status', els.statusFilter.value);
                }
                if (els.categoryFilter.value !== '') {
                    params.set('category_id', els.categoryFilter.value);
                }

                try {
                    const payload = await apiRequest(`/api/products?${params.toString()}`);
                    state.products = payload.data || [];
                    renderProducts(payload.meta || {});
                    els.statusPill.className = 'inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 ring-1 ring-emerald-600/20';
                    els.statusPill.innerHTML = '<span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Connected';
                } catch (err) {
                    els.statusPill.className = 'inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 ring-1 ring-rose-600/20';
                    els.statusPill.innerHTML = '<span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span> Auth / API Error';
                    els.tbody.innerHTML = `<tr><td colspan="5" class="px-6 py-10 text-center text-rose-600">${escapeHtml(err.message)}</td></tr>`;
                    showBanner(err.message, 'error');
                }
            }

            async function refreshAll() {
                try {
                    await loadCategories();
                } catch (err) {
                    showBanner(err.message, 'error');
                }
                await loadProducts();
            }

            // Event Listeners
            let searchTimeout;
            els.search.addEventListener('input', () => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    state.page = 1;
                    loadProducts();
                }, 250);
            });

            els.statusFilter.addEventListener('change', () => {
                state.page = 1;
                loadProducts();
            });

            els.categoryFilter.addEventListener('change', () => {
                state.page = 1;
                loadProducts();
            });

            els.appKey.addEventListener('change', () => {
                state.page = 1;
                refreshAll();
            });

            els.resetFilters.addEventListener('click', () => {
                els.search.value = '';
                els.statusFilter.value = '';
                els.categoryFilter.value = '';
                state.page = 1;
                loadProducts();
            });

            els.prevPage.addEventListener('click', () => {
                if (state.page > 1) {
                    state.page -= 1;
                    loadProducts();
                }
            });

            els.nextPage.addEventListener('click', () => {
                if (state.page < state.lastPage) {
                    state.page += 1;
                    loadProducts();
                }
            });

            document.querySelectorAll('[data-close-modal]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const modal = document.getElementById(btn.getAttribute('data-close-modal'));
                    if (modal) closeModal(modal);
                });
            });

            document.getElementById('open-create-product-btn').addEventListener('click', () => {
                els.productModalTitle.textContent = 'New Product';
                els.productId.value = '';
                els.productName.value = '';
                els.productPrice.value = '';
                els.productStatus.value = '1';
                els.productDescription.value = '';
                els.productFormErrors.classList.add('hidden');
                renderCheckboxes(els.productCategoryBoxes, []);
                openModal(els.productModal);
            });

            document.getElementById('open-categories-btn').addEventListener('click', () => {
                els.categoryFormErrors.classList.add('hidden');
                openModal(els.categoriesModal);
            });

            els.productForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                els.productFormErrors.classList.add('hidden');

                const id = els.productId.value;
                const categoryIds = Array.from(els.productCategoryBoxes.querySelectorAll('input:checked'))
                    .map((input) => Number(input.value));

                const body = {
                    name: els.productName.value.trim(),
                    price: Number(els.productPrice.value),
                    status: Number(els.productStatus.value),
                    description: els.productDescription.value.trim() || null,
                    category_ids: categoryIds,
                };

                try {
                    const payload = id
                        ? await apiRequest(`/api/products/${id}`, { method: 'PUT', body: JSON.stringify(body) })
                        : await apiRequest('/api/products', { method: 'POST', body: JSON.stringify(body) });

                    closeModal(els.productModal);
                    showBanner(payload.message);
                    await loadProducts();
                } catch (err) {
                    els.productFormErrors.textContent = err.message;
                    els.productFormErrors.classList.remove('hidden');
                }
            });

            els.assignForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                els.assignFormErrors.classList.add('hidden');

                const id = els.assignProductId.value;
                const categoryIds = Array.from(els.assignCheckboxes.querySelectorAll('input:checked'))
                    .map((input) => Number(input.value));

                try {
                    const payload = await apiRequest(`/api/products/${id}/categories`, {
                        method: 'POST',
                        body: JSON.stringify({ category_ids: categoryIds }),
                    });
                    closeModal(els.assignModal);
                    showBanner(payload.message);
                    await loadProducts();
                } catch (err) {
                    els.assignFormErrors.textContent = err.message;
                    els.assignFormErrors.classList.remove('hidden');
                }
            });

            els.categoryForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                els.categoryFormErrors.classList.add('hidden');

                try {
                    const payload = await apiRequest('/api/categories', {
                        method: 'POST',
                        body: JSON.stringify({ name: els.newCategoryName.value.trim() }),
                    });
                    els.newCategoryName.value = '';
                    showBanner(payload.message);
                    await loadCategories();
                } catch (err) {
                    els.categoryFormErrors.textContent = err.message;
                    els.categoryFormErrors.classList.remove('hidden');
                }
            });

            els.categoriesList.addEventListener('click', async (event) => {
                const btn = event.target.closest('[data-delete-category]');
                if (!btn) return;
                const categoryId = btn.getAttribute('data-delete-category');

                try {
                    const payload = await apiRequest(`/api/categories/${categoryId}`, { method: 'DELETE' });
                    showBanner(payload.message);
                    await refreshAll();
                } catch (err) {
                    showBanner(err.message, 'error');
                }
            });

            els.tbody.addEventListener('click', async (event) => {
                const editBtn = event.target.closest('[data-edit-product]');
                if (editBtn) {
                    const product = state.products.find((p) => String(p.id) === editBtn.getAttribute('data-edit-product'));
                    if (!product) return;

                    els.productModalTitle.textContent = `Edit Product #${product.id}`;
                    els.productId.value = String(product.id);
                    els.productName.value = product.name;
                    els.productPrice.value = String(product.price);
                    els.productStatus.value = String(product.status);
                    els.productDescription.value = product.description || '';
                    els.productFormErrors.classList.add('hidden');
                    renderCheckboxes(els.productCategoryBoxes, (product.categories || []).map((c) => c.id));
                    openModal(els.productModal);
                    return;
                }

                const assignBtn = event.target.closest('[data-assign-product]');
                if (assignBtn) {
                    const product = state.products.find((p) => String(p.id) === assignBtn.getAttribute('data-assign-product'));
                    if (!product) return;

                    els.assignProductId.value = String(product.id);
                    els.assignProductLabel.textContent = `Product: ${product.name} (#${product.id})`;
                    els.assignFormErrors.classList.add('hidden');
                    renderCheckboxes(els.assignCheckboxes, (product.categories || []).map((c) => c.id));
                    openModal(els.assignModal);
                    return;
                }

                const deleteBtn = event.target.closest('[data-delete-product]');
                if (deleteBtn) {
                    const id = deleteBtn.getAttribute('data-delete-product');
                    if (!confirm(`Soft delete product #${id}?`)) return;

                    try {
                        const payload = await apiRequest(`/api/products/${id}`, { method: 'DELETE' });
                        showBanner(payload.message);
                        await loadProducts();
                    } catch (err) {
                        showBanner(err.message, 'error');
                    }
                }
            });

            refreshAll();
        })();
    </script>
</body>
</html>
