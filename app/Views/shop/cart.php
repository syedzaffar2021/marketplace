<?= $this->extend('shop/layout') ?>
<?= $this->section('shop_content') ?>

<?php
$slug = (string) ($tenant['slug'] ?? '');
$back = site_url('shop/' . rawurlencode($slug));
?>

<nav class="navbar navbar-dark bg-primary mb-4 shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <a class="navbar-brand text-white text-decoration-none" href="<?= esc($back) ?>">← <?= esc($tenant['name'] ?? 'Store') ?></a>
            <span class="text-white-50 small ms-2">Shopping cart</span>
        </div>
        <a href="<?= esc($back) ?>" class="btn btn-outline-light btn-sm">Continue shopping</a>
    </div>
</nav>

<div class="container pb-5">
    <?php if (session('cartSuccess')): ?>
        <div class="alert alert-success"><?= esc(session('cartSuccess')) ?></div>
    <?php endif; ?>
    <?php if (session('cartError')): ?>
        <div class="alert alert-danger"><?= esc(session('cartError')) ?></div>
    <?php endif; ?>

    <?php if (empty($cart)): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center">
                <h2 class="h5">Your cart is empty</h2>
                <p class="text-muted">Add products from the catalog and come back to checkout.</p>
                <a href="<?= esc($back) ?>" class="btn btn-primary mt-3">Browse products</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Cart items</h2>
                        <div class="table-responsive">
                            <table class="table table-borderless align-middle">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th class="text-end">Qty</th>
                                        <th class="text-end">Rate</th>
                                        <th class="text-end">Total</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cart as $item): ?>
                                        <tr>
                                            <td>
                                        <div class="mb-2"><?= esc($item['name'] ?? '') ?></div>
                                        <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($slug) . '/cart/update')) ?>" class="d-flex gap-2 align-items-center">
                                            <input type="hidden" name="product_id" value="<?= esc((int) ($item['product_id'] ?? 0)) ?>">
                                            <input type="number" name="quantity" class="form-control form-control-sm" min="0" value="<?= esc((int) ($item['quantity'] ?? 0)) ?>" style="width: 90px;">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">Update</button>
                                        </form>
                                    </td>
                                            <td class="text-end"><?= esc((float) ($item['quantity'] ?? 0)) ?></td>
                                            <td class="text-end"><?= esc(number_format((float) ($item['rate'] ?? 0), 2)) ?></td>
                                            <td class="text-end"><?= esc(number_format((float) ($item['total'] ?? 0), 2)) ?></td>
                                            <td class="text-end">
                                                <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($slug) . '/cart/remove')) ?>">
                                                    <input type="hidden" name="product_id" value="<?= esc((int) ($item['product_id'] ?? 0)) ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                            <div class="text-muted"><?= esc($cartSummary['count']) ?> item<?= $cartSummary['count'] === 1 ? '' : 's' ?></div>
                            <div class="fs-5 fw-semibold">Grand total: <?= esc(number_format((float) ($cartSummary['total'] ?? 0), 2)) ?></div>
                        </div>
                        <div class="mt-3 text-end">
                            <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($slug) . '/cart/clear')) ?>">
                                <button type="submit" class="btn btn-outline-secondary btn-sm">Clear cart</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Checkout</h2>
                        <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($slug) . '/checkout')) ?>">
                            <div class="mb-3">
                                <label class="form-label">Buyer name</label>
                                <input type="text" name="customer_name" class="form-control" required value="<?= esc(old('customer_name', '')) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Mobile number</label>
                                <input type="tel" name="customer_mobile" class="form-control" required placeholder="03XXXXXXXXX" value="<?= esc(old('customer_mobile', '')) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Phone number</label>
                                <input type="tel" name="customer_phone" class="form-control" placeholder="Optional" value="<?= esc(old('customer_phone', '')) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Delivery address</label>
                                <textarea name="customer_address" class="form-control" rows="4" required><?= esc(old('customer_address', '')) ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Payment method</label>
                                <select name="payment_method" class="form-select">
                                    <option value="cash" <?= old('payment_method') === 'cash' ? 'selected' : '' ?>>Cash on delivery</option>
                                    <option value="bank" <?= old('payment_method') === 'bank' ? 'selected' : '' ?>>Bank transfer</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Proceed to order</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
