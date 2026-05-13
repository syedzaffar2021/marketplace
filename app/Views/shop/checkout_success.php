<?= $this->extend('shop/layout') ?>
<?= $this->section('shop_content') ?>

<nav class="navbar navbar-dark bg-primary mb-4 shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <a class="navbar-brand text-white text-decoration-none" href="<?= esc(site_url('shop/' . rawurlencode($tenant['slug'] ?? '') )) ?>">← <?= esc($tenant['name'] ?? 'Store') ?></a>
        <span class="text-white-50 small">Order received</span>
    </div>
</nav>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8">
            <div class="alert alert-success shadow-sm border-0">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-2 mb-2">
                    <h1 class="h4 mb-0">Thank you, <?= esc($customerName) ?>!</h1>
                    <?php if (! empty($storefrontOrder)): ?>
                        <span class="badge bg-success">Storefront order</span>
                    <?php endif; ?>
                </div>
                <p class="mb-2">Your order has been received and is now pending review by the store.</p>
                <p class="mb-0"><strong>Order #</strong> <?= esc($orderId) ?></p>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h6">Order summary</h2>
                    <?php if (! empty($orderItems) && count($orderItems) > 1): ?>
                        <div class="table-responsive">
                            <table class="table mb-3">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th class="text-end">Qty</th>
                                        <th class="text-end">Rate</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orderItems as $item): ?>
                                        <tr>
                                            <td><?= esc($item['name'] ?? '') ?></td>
                                            <td class="text-end"><?= esc((float) ($item['quantity'] ?? 0)) ?></td>
                                            <td class="text-end"><?= esc(number_format((float) ($item['rate'] ?? 0), 2)) ?></td>
                                            <td class="text-end"><?= esc(number_format((float) ($item['total'] ?? 0), 2)) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <p class="mb-0"><strong>Total:</strong> <?= esc(number_format((float) ($orderTotal ?? 0), 2)) ?></p>
                    <?php else: ?>
                        <p class="mb-1"><strong>Product:</strong> <?= esc($orderItems[0]['name'] ?? '') ?></p>
                        <p class="mb-1"><strong>Price:</strong> <?= esc(number_format((float) ($orderItems[0]['total'] ?? 0), 2)) ?></p>
                        <p class="mb-1"><strong>Payment method:</strong> <?= esc(ucfirst($paymentMethod === 'cash' ? 'Cash on delivery' : 'Bank transfer')) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h6">Buyer details</h2>
                    <p class="mb-1"><strong>Name:</strong> <?= esc($customerName) ?></p>
                    <p class="mb-1"><strong>Mobile:</strong> <?= esc($customerMobile) ?></p>
                    <?php if (! empty($customerPhone)): ?>
                        <p class="mb-1"><strong>Phone:</strong> <?= esc($customerPhone) ?></p>
                    <?php endif; ?>
                    <p class="mb-0"><strong>Address:</strong> <?= esc($customerAddress) ?></p>
                </div>
            </div>

            <div class="d-flex gap-2 flex-wrap">
                <a href="<?= esc(site_url('shop/' . rawurlencode($tenant['slug'] ?? ''))) ?>" class="btn btn-outline-primary">Back to catalog</a>
                <a href="<?= esc(site_url('shop/' . rawurlencode($tenant['slug'] ?? '') . '/product/' . (int) $product['id'])) ?>" class="btn btn-primary">View product</a>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
