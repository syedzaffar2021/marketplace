<?= $this->extend('shop/layout') ?>
<?= $this->section('shop_content') ?>

<?php
$slug = (string) ($tenant['slug'] ?? '');
$back = site_url('shop/' . rawurlencode($slug));
$img  = ! empty($product['image']) ? site_url('shop/' . rawurlencode($slug) . '/img/' . rawurlencode((string) $product['image'])) : '';
?>

<nav class="navbar navbar-dark bg-primary mb-4 shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <a class="navbar-brand text-white text-decoration-none" href="<?= esc($back) ?>">← <?= esc($tenant['name'] ?? 'Store') ?></a>
        </div>
        <a href="<?= esc(site_url('shop/' . rawurlencode($slug) . '/cart')) ?>" class="btn btn-outline-light btn-sm">
            Cart (<?= esc($cartCount ?? 0) ?>)
        </a>
    </div>
</nav>

<div class="container pb-5">
    <div class="row g-4">
        <?php if ($img): ?>
        <div class="col-md-5">
            <img src="<?= esc($img) ?>" class="img-fluid rounded shadow-sm w-100" alt="">
        </div>
        <?php endif; ?>
        <div class="col-md-7">
            <h1 class="h3"><?= esc($product['name'] ?? '') ?></h1>
            <p class="text-muted"><?= esc($product['category'] ?? '') ?> · <?= esc($product['unit'] ?? '') ?></p>
            <p class="display-6 fw-semibold"><?= esc(number_format((float) ($product['sale_rate'] ?? 0), 2)) ?></p>
            <p class="small text-muted">Prices shown are indicative. Use the order form to request delivery and payment.</p>
        </div>
    </div>

    <div class="row justify-content-center mt-4">
        <div class="col-lg-8">
            <?php if (session('cartSuccess')): ?>
                <div class="alert alert-success"><?= esc(session('cartSuccess')) ?></div>
            <?php endif; ?>
            <?php if (session('cartError')): ?>
                <div class="alert alert-danger"><?= esc(session('cartError')) ?></div>
            <?php endif; ?>
            <?php if (session('checkoutError')): ?>
                <div class="alert alert-danger"><?= esc(session('checkoutError')) ?></div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h5 mb-3">Add to cart</h2>
                    <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($slug) . '/cart/add')) ?>">
                        <input type="hidden" name="product_id" value="<?= (int) ($product['id'] ?? 0) ?>">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-6">
                                <label class="form-label">Quantity</label>
                                <input type="number" name="quantity" class="form-control" min="1" step="1" required value="<?= esc(old('quantity', $initialQuantity ?? 1)) ?>">
                            </div>
                            <div class="col-md-6 text-end">
                                <button type="submit" class="btn btn-outline-primary w-100">Add to cart</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">Buy now</h2>
                    <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($slug) . '/cart/add')) ?>">
                        <input type="hidden" name="product_id" value="<?= (int) ($product['id'] ?? 0) ?>">
                        <input type="hidden" name="buy_now" value="1">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-6">
                                <label class="form-label">Quantity</label>
                                <input type="number" name="quantity" class="form-control" min="1" step="1" required value="<?= esc(old('quantity', $initialQuantity ?? 1)) ?>">
                            </div>
                            <div class="col-md-6 text-end">
                                <button type="submit" class="btn btn-primary w-100">Buy now</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
