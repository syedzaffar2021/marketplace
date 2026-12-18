<?php foreach ($products as $p): ?>
    <?php
        $slug = (string) ($slug ?? '');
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