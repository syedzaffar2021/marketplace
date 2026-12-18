<?= $this->extend('shop/layout') ?>
<?= $this->section('shop_content') ?>

<?php
$slug = (string) ($tenant['slug'] ?? '');
$shopUrl = site_url('shop/' . rawurlencode($slug));
$cartUrl = site_url('shop/' . rawurlencode($slug) . '/cart');
$whatsapp = trim((string) ($tenant['contact'] ?? ''));
$minPrice = isset($products[0]) ? min(array_column($products, 'sale_rate')) : 0;
$maxPrice = isset($products[0]) ? max(array_column($products, 'sale_rate')) : 10000;
$priceMinDefault = $priceMin !== null && $priceMin !== '' ? $priceMin : 0;
$priceMaxDefault = $priceMax !== null && $priceMax !== '' ? $priceMax : ceil($maxPrice/100)*100;
?>

<!-- Skip links for accessibility -->
<a href="#shopProductGrid" class="shop-skip-link">Skip to product grid</a>
<a href="#shopFilterForm" class="shop-skip-link">Skip to filters</a>

<!-- ── Navbar ── -->
<nav class="shop-nav" id="shopNav">
    <div class="shop-container shop-nav__inner">
        <a href="<?= esc($shopUrl) ?>" class="shop-nav__brand">
            <span class="shop-nav__brand-icon">🏗️</span>
            <span><?= esc($tenant['name'] ?? 'Store') ?></span>
        </a>
        <div class="shop-nav__actions">
            <a href="<?= esc($cartUrl) ?>" class="shop-nav__cart" id="shopCartBadge">
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 6h15l-1.5 9h-12z"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/><path d="M6 6L5.2 3H2"/></svg>
                <span class="shop-nav__cart-count"><?= esc($cartCount ?? 0) ?></span>
            </a>
            <?php if ($whatsapp): ?>
                <a href="https://wa.me/<?= esc(preg_replace('/[^0-9]/', '', $whatsapp)) ?>" target="_blank" rel="noopener" class="shop-nav__whatsapp" title="Chat on WhatsApp">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- ── Hero / Welcome ── -->
<?php if (! empty($prefs['welcome_text'])): ?>
<section class="shop-hero">
    <div class="shop-container">
        <p class="shop-hero__text"><?= esc($prefs['welcome_text']) ?></p>
    </div>
</section>
<?php endif; ?>

<!-- ── Filters & Search ── -->
<div class="shop-container">
    <form class="shop-filters" method="get" action="<?= $shopUrl ?>" id="shopFilterForm">
        <div class="shop-filters__search">
            <svg class="shop-filters__search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            <input type="search" name="q" value="<?= esc($q ?? '') ?>" class="shop-filters__input" placeholder="Search products…" id="shopSearchInput">
        </div>
        <select name="category" class="shop-filters__select" id="shopCategorySelect">
            <option value="">All Categories</option>
            <?php foreach ($categories ?? [] as $cat): ?>
                <option value="<?= esc($cat) ?>" <?= ($category ?? '') === $cat ? 'selected' : '' ?>><?= esc($cat) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="filter" class="shop-filters__select" id="shopFilterSelect">
            <option value="">All products</option>
            <option value="top" <?= ($filter ?? '') === 'top' ? 'selected' : '' ?>>Top selling (30d)</option>
            <option value="views" <?= ($filter ?? '') === 'views' ? 'selected' : '' ?>>Most viewed</option>
            <option value="new" <?= ($filter ?? '') === 'new' ? 'selected' : '' ?>>New arrivals</option>
        </select>
        <select name="sort" class="shop-filters__select" id="shopSortSelect">
            <option value="name" <?= ($sort ?? '') !== 'name_desc' && ($sort ?? '') !== 'price_asc' && ($sort ?? '') !== 'price_desc' ? 'selected' : '' ?>>Name A → Z</option>
            <option value="name_desc" <?= ($sort ?? '') === 'name_desc' ? 'selected' : '' ?>>Name Z → A</option>
            <option value="price_asc" <?= ($sort ?? '') === 'price_asc' ? 'selected' : '' ?>>Price: Low → High</option>
            <option value="price_desc" <?= ($sort ?? '') === 'price_desc' ? 'selected' : '' ?>>Price: High → Low</option>
        </select>

        <!-- Price Range Filter -->
        <div class="shop-filters__price-range" id="priceRangeFilter">
            <input type="range" name="price_min" class="shop-range-input" min="0" max="<?= (int)ceil($maxPrice/100)*100 ?>" step="100" value="<?= (int)$priceMinDefault ?>" data-min="0" data-max="<?= (int)ceil($maxPrice/100)*100 ?>">
            <input type="range" name="price_max" class="shop-range-input" min="0" max="<?= (int)ceil($maxPrice/100)*100 ?>" step="100" value="<?= (int)$priceMaxDefault ?>" data-min="0" data-max="<?= (int)ceil($maxPrice/100)*100 ?>">
            <span class="shop-range-label" id="priceRangeLabel">Rs. <?= (int)$priceMinDefault ?> - Rs. <?= (int)$priceMaxDefault ?></span>
        </div>

        <button type="submit" class="shop-btn shop-btn--primary shop-filters__btn">Apply</button>
    </form>

    <?php if (! empty($q) || ! empty($category) || ! empty($filter) || ! empty($priceMin) || ! empty($priceMax)): ?>
    <div class="shop-filters__active">
        <span class="shop-filters__active-label"><?= esc($totalProducts ?? 0) ?> product<?= ($totalProducts ?? 0) !== 1 ? 's' : '' ?> found</span>
        <a href="<?= $shopUrl ?>" class="shop-filters__clear">Clear filters</a>
    </div>
    <?php endif; ?>
</div>

<!-- ── Product Grid ── -->
<div class="shop-container">
    <div class="shop-grid" id="shopProductGrid">
    <?php if (empty($products)): ?>
        <div class="shop-empty">
            <div class="shop-empty__icon">🔍</div>
            <h2 class="shop-empty__title">No products found</h2>
            <p class="shop-empty__text">Try adjusting your search or filters.</p>
            <a href="<?= $shopUrl ?>" class="shop-btn shop-btn--primary">Browse all products</a>
        </div>
    <?php else: ?>
            <?php foreach ($products as $p): ?>
                <?php
                    $href = site_url('shop/' . rawurlencode($slug) . '/product/' . (int) ($p['id'] ?? 0));
                    $img  = ! empty($p['image']) ? site_url('shop/' . rawurlencode($slug) . '/img/' . rawurlencode((string) $p['image'])) : '';
                    $stock = (float) ($p['stock'] ?? 0);
                    $inStock = $stock > 0;
                    $lowStock = $stock > 0 && $stock <= 10;
                    $cartItem = $cartByProduct[(int) ($p['id'] ?? 0)] ?? null;
                ?>
                <div class="shop-card" id="product-card-<?= (int) ($p['id'] ?? 0) ?>" data-product-id="<?= (int) ($p['id'] ?? 0) ?>" data-stock="<?= (int)$stock ?>">
                    <a href="<?= esc($href) ?>" class="shop-card__img-wrap">
                        <?php if ($img): ?>
                            <img src="<?= esc($img) ?>" class="shop-card__img" alt="<?= esc($p['name'] ?? '') ?>" loading="lazy" sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw">
                        <?php else: ?>
                            <div class="shop-card__placeholder">
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                            </div>
                        <?php endif; ?>
                        <?php if (! $inStock): ?>
                            <span class="shop-card__badge shop-card__badge--out">Out of stock</span>
                        <?php elseif ($lowStock): ?>
                            <span class="shop-card__badge shop-card__badge--low">Low stock</span>
                        <?php endif; ?>
                    </a>
                    <div class="shop-card__body">
                        <span class="shop-card__cat"><?= esc($p['category'] ?? '') ?></span>
                        <h2 class="shop-card__title"><a href="<?= esc($href) ?>"><?= esc($p['name'] ?? '') ?></a></h2>
                        <div class="shop-card__price">Rs. <?= esc(number_format((float) ($p['sale_rate'] ?? 0))) ?> <span class="shop-card__unit">/ <?= esc($p['unit'] ?? 'unit') ?></span></div>
                        <?php if ($cartItem): ?>
                            <div class="shop-card__in-cart">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                                In cart: <?= esc((int) $cartItem['quantity']) ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($inStock): ?>
                        <div class="shop-card__actions">
                            <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($slug) . '/cart/add')) ?>" class="shop-card__add-form" data-ajax-cart>
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) ($p['id'] ?? 0) ?>">
                                <input type="number" name="quantity" class="shop-card__qty" min="1" value="1">
                                <button type="submit" class="shop-btn shop-btn--outline shop-btn--sm">Add</button>
                            </form>
                            <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($slug) . '/cart/add')) ?>" data-ajax-cart>
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) ($p['id'] ?? 0) ?>">
                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="buy_now" value="1">
                                <button type="submit" class="shop-btn shop-btn--primary shop-btn--sm shop-card__buy">Buy now</button>
                            </form>
                            <!-- Quick View Button -->
                            <button type="button" class="shop-btn shop-btn--outline shop-btn--xs shop-quick-view-btn"
                                    data-product-id="<?= (int) ($p['id'] ?? 0) ?>"
                                    data-product-name="<?= esc($p['name'] ?? '') ?>"
                                    data-product-price="<?= esc(number_format((float) ($p['sale_rate'] ?? 0))) ?>"
                                    data-product-unit="<?= esc($p['unit'] ?? 'unit') ?>"
                                    data-product-category="<?= esc($p['category'] ?? '') ?>"
                                    data-product-image="<?= esc($img) ?>"
                                    data-product-stock="<?= (int)$stock ?>"
                                    data-product-instock="<?= $inStock ? 'true' : 'false' ?>"
                                    data-product-description="<?= esc($p['description'] ?? '') ?>">
                                Quick View
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
    <?php endif; ?>
    </div>

    <!-- ── Pagination ── -->
    <?php if (($totalPages ?? 1) > 1): ?>
        <nav class="shop-pagination" aria-label="Product pages">
            <?php
                $baseUrl = $shopUrl . '?' . http_build_query(array_filter([
                    'q' => $q, 'category' => $category, 'filter' => $filter, 'sort' => $sort,
                    'price_min' => $priceMin,
                    'price_max' => $priceMax,
                ]));
                $sep = strpos($baseUrl, '?') !== false ? '&' : '?';
            ?>
            <?php if ($page > 1): ?>
                <a href="<?= esc($baseUrl . $sep . 'page=' . ($page - 1)) ?>" class="shop-pagination__link">← Prev</a>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <a href="<?= esc($baseUrl . $sep . 'page=' . $i) ?>" class="shop-pagination__link <?= $i === $page ? 'shop-pagination__link--active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?= esc($baseUrl . $sep . 'page=' . ($page + 1)) ?>" class="shop-pagination__link">Next →</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>

<!-- Quick View Modal -->
<div id="quickViewModal" class="modal" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="quickViewTitle">
    <div class="modal-overlay" id="quickViewOverlay"></div>
    <div class="modal-content">
        <button class="modal-close" id="quickViewClose" aria-label="Close quick view">×</button>
        <div class="modal-body" id="quickViewBody"></div>
    </div>
</div>

<!-- Toast container -->
<div class="shop-toast-container" id="shopToastContainer"></div>

<!-- Back to top -->
<button class="shop-back-top" id="shopBackTop" title="Back to top" aria-label="Back to top">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m18 15-6-6-6 6"/></svg>
</button>

<?= $this->endSection() ?>