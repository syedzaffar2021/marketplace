<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? ($tenant['name'] ?? 'Store')) ?></title>

    <!-- SEO & Metadata -->
    <?php if (! empty($prefs['noindex'])): ?>
    <meta name="robots" content="noindex,nofollow">
    <?php endif; ?>
    <?php if (! empty($metaDesc)): ?>
    <meta name="description" content="<?= esc($metaDesc) ?>">
    <meta property="og:description" content="<?= esc($metaDesc) ?>">
    <?php endif; ?>
    <meta property="og:title" content="<?= esc($title ?? ($tenant['name'] ?? 'Store')) ?>">
    <meta property="og:type" content="website">

    <!-- Google Fonts: Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Volt & Core App Stylesheet -->
    <link rel="stylesheet" href="<?= asset('admin/volt/css/volt.css') ?>">
    <link rel="stylesheet" href="<?= asset('app/css/app.css') ?>">
</head>
<body class="shop-body">
    <main class="shop-main-wrapper">
        <?= $this->renderSection('shop_content') ?>
    </main>

    <!-- Global Shop Interactions JS -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // ── Back to top button ──
            const backTop = document.getElementById('shopBackTop');
            if (backTop) {
                window.addEventListener('scroll', () => {
                    if (window.scrollY > 300) {
                        backTop.classList.add('shop-back-top--visible');
                    } else {
                        backTop.classList.remove('shop-back-top--visible');
                    }
                });
                backTop.addEventListener('click', () => {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            }

            // ── AJAX Cart submission helper ──
            const toastContainer = document.getElementById('shopToastContainer');

            function showToast(message, isSuccess = true) {
                if (!toastContainer) return;
                const toast = document.createElement('div');
                toast.className = `shop-toast ${isSuccess ? 'shop-toast--success' : 'shop-toast--error'}`;
                toast.innerHTML = `
                    <span class="shop-toast__icon">${isSuccess ? '✓' : '✗'}</span>
                    <span class="shop-toast__text">${message}</span>
                `;
                toastContainer.appendChild(toast);

                setTimeout(() => toast.classList.add('shop-toast--visible'), 10);

                setTimeout(() => {
                    toast.classList.remove('shop-toast--visible');
                    setTimeout(() => toast.remove(), 300);
                }, 3000);
            }

            document.querySelectorAll('form[data-ajax-cart]').forEach(form => {
                form.addEventListener('submit', async (e) => {
                    e.preventDefault();

                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) submitBtn.disabled = true;

                    const formData = new FormData(form);

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        const result = await response.json();

                        if (result.success) {
                            showToast(result.message || 'Cart updated!');

                            const badge = document.querySelector('#shopCartBadge .shop-nav__cart-count');
                            if (badge && result.cartCount !== undefined) {
                                const oldCount = parseInt(badge.textContent || '0');
                                const newCount = result.cartCount;
                                badge.textContent = newCount;

                                if (newCount > oldCount) {
                                    let current = oldCount;
                                    const interval = setInterval(() => {
                                        current++;
                                        badge.textContent = current;
                                        if (current >= newCount) {
                                            clearInterval(interval);
                                            badge.classList.add('shop-nav__cart-count--bump');
                                            setTimeout(() => badge.classList.remove('shop-nav__cart-count--bump'), 300);
                                        }
                                    }, 20);
                                } else {
                                    badge.classList.add('shop-nav__cart-count--bump');
                                    setTimeout(() => badge.classList.remove('shop-nav__cart-count--bump'), 300);
                                }
                            }

                            if (result.redirectUrl) {
                                window.location.href = result.redirectUrl;
                            } else {
                                if (window.location.pathname.endsWith('/cart')) {
                                    window.location.reload();
                                }
                            }
                        } else {
                            showToast(result.message || 'Something went wrong.', false);
                        }
                    } catch (error) {
                        showToast('Failed to contact server. Please try again.', false);
                    } finally {
                        if (submitBtn) submitBtn.disabled = false;
                    }
                });
            });

            // ── Price Range Slider ──
            const rangeMin = document.querySelector('input[name="price_min"]');
            const rangeMax = document.querySelector('input[name="price_max"]');
            const priceLabel = document.getElementById('priceRangeLabel');

            function updatePriceLabel() {
                if (rangeMin && rangeMax && priceLabel) {
                    priceLabel.textContent = `Rs. ${rangeMin.value} - Rs. ${rangeMax.value}`;
                }
            }

            if (rangeMin && rangeMax) {
                rangeMin.addEventListener('input', () => {
                    if (parseInt(rangeMin.value) > parseInt(rangeMax.value)) {
                        rangeMax.value = rangeMin.value;
                    }
                    updatePriceLabel();
                });

                rangeMax.addEventListener('input', () => {
                    if (parseInt(rangeMax.value) < parseInt(rangeMin.value)) {
                        rangeMin.value = rangeMax.value;
                    }
                    updatePriceLabel();
                });

                updatePriceLabel();
            }

            // ── Quick View Modal ──
            const quickViewModal = document.getElementById('quickViewModal');
            const quickViewOverlay = document.getElementById('quickViewOverlay');
            const quickViewClose = document.getElementById('quickViewClose');
            const quickViewBody = document.getElementById('quickViewBody');

            if (quickViewModal && quickViewOverlay && quickViewClose && quickViewBody) {
                document.querySelectorAll('.shop-quick-view-btn').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        e.preventDefault();

                        const name = btn.dataset.productName || '';
                        const price = btn.dataset.productPrice || '0';
                        const unit = btn.dataset.productUnit || 'unit';
                        const category = btn.dataset.productCategory || '';
                        const stock = parseInt(btn.dataset.productStock || '0');
                        const instock = btn.dataset.productInstock === 'true';
                        const description = btn.dataset.productDescription || '';
                        const image = btn.dataset.productImage || '';

                        let stockBadge = '';
                        if (!instock) {
                            stockBadge = '<span class="shop-details__stock-badge shop-details__stock-badge--out">Out of stock</span>';
                        } else if (stock > 0 && stock <= 10) {
                            stockBadge = `<span class="shop-details__stock-badge shop-details__stock-badge--low">Only ${stock} left</span>`;
                        } else {
                            stockBadge = '<span class="shop-details__stock-badge shop-details__stock-badge--in">In stock</span>';
                        }

                        const imageHtml = image
                            ? `<img src="${image}" class="shop-details__img" alt="${name}" style="width:100%;height:100%;object-fit:cover;display:block;">`
                            : `<div class="shop-details__placeholder" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:var(--shop-text-muted);"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg></div>`;

                        const slug = '<?= rawurlencode((string) ($tenant['slug'] ?? '')) ?>';
                        const addFormAction = `<?= site_url('shop/' . rawurlencode((string) ($tenant['slug'] ?? '')) . '/cart/add') ?>`;

                        quickViewBody.innerHTML = `
                            <div class="shop-card__placeholder" style="aspect-ratio:1;background:#f1f5f9;border-radius:8px;margin-bottom:1rem;">
                                ${imageHtml}
                            </div>
                            <div class="shop-details__header">
                                <span class="shop-details__cat">${category}</span>
                                ${stockBadge}
                            </div>
                            <h2 class="shop-details__title">${name}</h2>
                            <div class="shop-details__price-row">
                                <span class="shop-details__price">Rs. ${price}</span>
                                <span class="shop-details__unit">/ ${unit}</span>
                            </div>
                            <div class="shop-details__desc">
                                <h3 class="shop-details__desc-title">Product Details</h3>
                                <p class="shop-details__desc-text">${description || 'No additional details provided. Contact us for a quote.'}</p>
                            </div>
                            <div class="shop-details__purchase-box">
                                <form method="post" action="${addFormAction}" data-ajax-cart class="shop-details__buy-form">
                                    <input type="hidden" name="product_id" value="${btn.dataset.productId}">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="shop-btn shop-btn--outline shop-btn--lg w-100" ${!instock ? 'disabled' : ''}>Add to Cart</button>
                                    <button type="submit" name="buy_now" value="1" class="shop-btn shop-btn--primary shop-btn--lg w-100" ${!instock ? 'disabled' : ''}>Buy Now</button>
                                </form>
                                ${!instock ? '<div class="shop-details__out-message" style="margin-top:0.5rem;">This item is currently out of stock.</div>' : ''}
                            </div>
                            <div class="shop-details__share">
                                <span class="shop-details__share-label">Share:</span>
                                <div class="shop-details__share-btns">
                                    <button class="shop-btn shop-btn--outline shop-btn--sm" onclick="navigator.clipboard.writeText(window.location.origin + '<?= rawurlencode((string) ($tenant['slug'] ?? '')) ?>/product/${btn.dataset.productId}'); showToast('Link copied!')">
                                        Copy Link
                                    </button>
                                </div>
                            </div>
                        `;

                        quickViewModal.style.display = 'block';
                        quickViewOverlay.style.display = 'block';
                        document.body.style.overflow = 'hidden';
                        quickViewClose.focus();
                    });
                });

                function closeQuickView() {
                    quickViewModal.style.display = 'none';
                    quickViewOverlay.style.display = 'none';
                    document.body.style.overflow = '';
                }

                quickViewClose.addEventListener('click', closeQuickView);
                quickViewOverlay.addEventListener('click', closeQuickView);

                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && quickViewModal.style.display === 'block') {
                        closeQuickView();
                    }
                });
            }

            // ── AJAX Filter Submission ──
            const filterForm = document.getElementById('shopFilterForm');
            const productGrid = document.getElementById('shopProductGrid');

            if (filterForm && productGrid) {
                filterForm.addEventListener('submit', async (e) => {
                    e.preventDefault();

                    const formData = new FormData(filterForm);
                    const url = filterForm.action + '?' + new URLSearchParams(formData);

                    try {
                        const response = await fetch(url, {
                            method: 'GET',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'text/html'
                            }
                        });

                        if (!response.ok) throw new Error('Network response was not ok');

                        const html = await response.text();

                        productGrid.innerHTML = html.trim() || `
                            <div class="shop-empty">
                                <div class="shop-empty__icon">🔍</div>
                                <h2 class="shop-empty__title">No products found</h2>
                                <p class="shop-empty__text">Try adjusting your search or filters.</p>
                            </div>`;
                        productGrid.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    } catch (error) {
                        showToast('Failed to load products. Please try again.', false);
                    }
                });
            }

            // ── Countdown for stock badges ──
            document.querySelectorAll('.shop-card__badge--low').forEach(badge => {
                const stock = parseInt(badge.closest('.shop-card')?.dataset.stock || '0');
                if (stock > 0 && stock <= 10) {
                    badge.textContent = `Only ${stock} left`;
                }
            });
        });
    </script>
</body>
</html>