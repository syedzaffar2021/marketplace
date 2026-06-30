<?= $this->extend('shop/layout') ?>
<?= $this->section('shop_content') ?>

<?php
$slug = (string) ($tenant['slug'] ?? '');
$backUrl = site_url('shop/' . rawurlencode($slug));
$cartUrl = site_url('shop/' . rawurlencode($slug) . '/cart');
$img  = ! empty($product['image']) ? site_url('shop/' . rawurlencode($slug) . '/img/' . rawurlencode((string) $product['image'])) : '';
$stock = (float) ($product['stock'] ?? 0);
$inStock = $stock > 0;
$lowStock = $stock > 0 && $stock <= 10;
$whatsapp = trim((string) ($tenant['contact'] ?? ''));
$shareText = rawurlencode("Check out " . ($product['name'] ?? 'this product') . " at " . ($tenant['name'] ?? 'our store') . ": " . current_url());
?>

<!-- ── Navbar ── -->
<nav class="shop-nav" id="shopNav">
    <div class="shop-container shop-nav__inner">
        <a href="<?= esc($backUrl) ?>" class="shop-nav__brand">
            <span class="shop-nav__brand-icon">←</span>
            <span>Back to Store</span>
        </a>
        <div class="shop-nav__actions">
            <a href="<?= esc($cartUrl) ?>" class="shop-nav__cart" id="shopCartBadge">
                <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 6h15l-1.5 9h-12z"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/><path d="M6 6L5.2 3H2"/></svg>
                <span class="shop-nav__cart-count"><?= esc($cartCount ?? 0) ?></span>
            </a>
        </div>
    </div>
</nav>

<div class="shop-container shop-details-container">
    <!-- ── Breadcrumbs ── -->
    <nav class="shop-breadcrumbs" aria-label="breadcrumb">
        <ol class="shop-breadcrumbs__list">
            <li class="shop-breadcrumbs__item"><a href="<?= esc($backUrl) ?>">Store</a></li>
            <?php if (! empty($product['category'])): ?>
                <li class="shop-breadcrumbs__item"><a href="<?= esc($backUrl . '?category=' . rawurlencode($product['category'])) ?>"><?= esc($product['category']) ?></a></li>
            <?php endif; ?>
            <li class="shop-breadcrumbs__item shop-breadcrumbs__item--active" aria-current="page"><?= esc($product['name'] ?? 'Product details') ?></li>
        </ol>
    </nav>

    <div class="shop-details-layout">
        <!-- ── Product Media Column ── -->
        <div class="shop-details__media">
            <?php if ($img): ?>
                <img src="<?= esc($img) ?>" class="shop-details__img" alt="<?= esc($product['name'] ?? '') ?>">
            <?php else: ?>
                <div class="shop-details__placeholder">
                    <svg width="72" height="72" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                </div>
            <?php endif; ?>
        </div>

        <!-- ── Product Details Info Column ── -->
        <div class="shop-details__info">
            <div class="shop-details__header">
                <span class="shop-details__cat"><?= esc($product['category'] ?? 'General') ?></span>
                
                <!-- Stock Badge -->
                <?php if (! $inStock): ?>
                    <span class="shop-details__stock-badge shop-details__stock-badge--out">Out of stock</span>
                <?php elseif ($lowStock): ?>
                    <span class="shop-details__stock-badge shop-details__stock-badge--low">Only <?= esc((int)$stock) ?> left</span>
                <?php else: ?>
                    <span class="shop-details__stock-badge shop-details__stock-badge--in">In stock</span>
                <?php endif; ?>
            </div>

            <h1 class="shop-details__title"><?= esc($product['name'] ?? '') ?></h1>
            
            <div class="shop-details__price-row">
                <span class="shop-details__price">Rs. <?= esc(number_format((float) ($product['sale_rate'] ?? 0))) ?></span>
                <span class="shop-details__unit">/ <?= esc($product['unit'] ?? 'unit') ?></span>
            </div>

            <!-- Description -->
            <?php if (! empty($product['description'])): ?>
                <div class="shop-details__desc">
                    <h3 class="shop-details__desc-title">Product Description</h3>
                    <p class="shop-details__desc-text"><?= nl2br(esc($product['description'])) ?></p>
                </div>
            <?php else: ?>
                <div class="shop-details__desc">
                    <h3 class="shop-details__desc-title">Product Details</h3>
                    <p class="shop-details__desc-text text-muted">No additional details provided. Indicative price shown, request a delivery quote below.</p>
                </div>
            <?php endif; ?>

            <!-- Interactive Actions Form -->
            <?php if ($inStock): ?>
                <div class="shop-details__purchase-box">
                    <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($slug) . '/cart/add')) ?>" data-ajax-cart class="shop-details__buy-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= (int) ($product['id'] ?? 0) ?>">
                        
                        <div class="shop-details__qty-control">
                            <label for="quantity" class="shop-details__qty-label">Quantity</label>
                            <input type="number" id="quantity" name="quantity" class="shop-details__qty-input" min="1" step="1" required value="<?= esc(old('quantity', $initialQuantity ?? 1)) ?>">
                        </div>

                        <div class="shop-details__actions">
                            <button type="submit" class="shop-btn shop-btn--outline shop-btn--lg w-100">Add to Cart</button>
                            
                            <button type="submit" name="buy_now" value="1" class="shop-btn shop-btn--primary shop-btn--lg w-100">Buy Now</button>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="shop-details__out-message">
                    This item is currently out of stock. Please check back later or contact us to pre-order.
                </div>
            <?php endif; ?>

            <!-- Share Options & WhatsApp -->
            <div class="shop-details__share">
                <span class="shop-details__share-label">Share:</span>
                <div class="shop-details__share-btns">
                    <?php if ($whatsapp): ?>
                        <a href="https://wa.me/<?= esc(preg_replace('/[^0-9]/', '', $whatsapp)) ?>?text=<?= $shareText ?>" target="_blank" rel="noopener" class="shop-btn shop-btn--outline shop-btn--sm shop-share-wa">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" style="margin-right: 6px;"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                            Share on WhatsApp
                        </a>
                    <?php endif; ?>
                    <button class="shop-btn shop-btn--outline shop-btn--sm" onclick="navigator.clipboard.writeText('<?= esc(current_url()) ?>'); alert('Link copied to clipboard!');">
                        Copy Link
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Toast notifications container -->
<div class="shop-toast-container" id="shopToastContainer"></div>

<?= $this->endSection() ?>
