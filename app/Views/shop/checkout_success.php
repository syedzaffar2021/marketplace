<?= $this->extend('shop/layout') ?>
<?= $this->section('shop_content') ?>

<?php
$slug = (string) ($tenant['slug'] ?? '');
$shopUrl = site_url('shop/' . rawurlencode($slug));
$trackUrl = site_url('shop/' . rawurlencode($slug) . '/order/' . (int) ($orderId ?? 0));
?>

<!-- ── Navbar ── -->
<nav class="shop-nav" id="shopNav">
    <div class="shop-container shop-nav__inner">
        <a href="<?= esc($shopUrl) ?>" class="shop-nav__brand">
            <span class="shop-nav__brand-icon">←</span>
            <span>Back to Store</span>
        </a>
        <span class="shop-nav__brand-title">Order Complete</span>
    </div>
</nav>

<div class="shop-container shop-success-container">
    <div class="shop-success-card">
        <!-- ── Success Header Banner ── -->
        <div class="shop-success-header">
            <div class="shop-success-header__icon">✓</div>
            <h1 class="shop-success-header__title">Booking Request Received!</h1>
            <p class="shop-success-header__subtitle">Thank you, <strong><?= esc($customerName) ?></strong>. Your booking inquiry is now pending merchant review.</p>
            <div class="shop-success-header__order-id">Order Reference ID: #<?= esc($orderId) ?></div>
        </div>

        <div class="shop-success-layout">
            <!-- ── Order Details Panel ── -->
            <div class="shop-success__details">
                <!-- Tracking Action Block -->
                <div class="shop-success-track-info">
                    <h3 class="shop-success-section-title">Track Your Order Status</h3>
                    <p>Save this link to track your order review progress online:</p>
                    <div class="shop-track-link-box">
                        <a href="<?= esc($trackUrl) ?>" class="shop-track-link"><?= esc($trackUrl) ?></a>
                        <button class="shop-btn shop-btn--outline shop-btn--sm" onclick="navigator.clipboard.writeText('<?= esc($trackUrl) ?>'); alert('Tracking link copied!');">
                            Copy Link
                        </button>
                    </div>
                </div>

                <!-- Payment Instruction Alert -->
                <div class="shop-payment-instructions">
                    <h3 class="shop-success-section-title">Payment: <?= esc($paymentMethod === 'bank' ? 'Bank Transfer' : 'Cash on Delivery') ?></h3>
                    <?php if ($paymentMethod === 'bank'): ?>
                        <p class="shop-payment-instructions__text">
                            Please complete your bank transfer request to the merchant's business account. Once done, share the receipt screenshot/reference via WhatsApp or phone call for rapid approval.
                        </p>
                    <?php else: ?>
                        <p class="shop-payment-instructions__text">
                            Payment will be collected at the delivery site upon physical verification of the materials. Please ensure the exact cash amount is ready.
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Summary List -->
                <div class="shop-success-items-list">
                    <h3 class="shop-success-section-title">Invoiced Items</h3>
                    <div class="shop-table-responsive">
                        <table class="shop-success-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th class="text-right">Qty</th>
                                    <th class="text-right">Rate</th>
                                    <th class="text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orderItems ?? [] as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="font-medium"><?= esc($item['name'] ?? '') ?></div>
                                            <span class="shop-cart-table__unit">Unit: <?= esc($item['unit'] ?? 'unit') ?></span>
                                        </td>
                                        <td class="text-right"><?= esc((float) ($item['quantity'] ?? 0)) ?></td>
                                        <td class="text-right">Rs. <?= esc(number_format((float) ($item['rate'] ?? 0))) ?></td>
                                        <td class="text-right font-medium">Rs. <?= esc(number_format((float) ($item['total'] ?? 0))) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-right">Grand Total:</th>
                                    <th class="text-right font-semibold text-lg">Rs. <?= esc(number_format((float) ($orderTotal ?? 0))) ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ── Shipping / Delivery Panel ── -->
            <div class="shop-success__shipping">
                <div class="shop-card-box">
                    <h3 class="shop-card-box__title">Delivery Information</h3>
                    
                    <div class="shop-delivery-details">
                        <div class="shop-delivery-field">
                            <span class="shop-delivery-label">Contact Mobile</span>
                            <span class="shop-delivery-value"><?= esc($customerMobile) ?></span>
                        </div>
                        <?php if (! empty($customerPhone)): ?>
                            <div class="shop-delivery-field">
                                <span class="shop-delivery-label">Secondary Phone</span>
                                <span class="shop-delivery-value"><?= esc($customerPhone) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="shop-delivery-field">
                            <span class="shop-delivery-label">Site Address</span>
                            <span class="shop-delivery-value shop-delivery-value--address"><?= esc($customerAddress) ?></span>
                        </div>
                    </div>
                </div>

                <div class="shop-success-footer-actions">
                    <a href="<?= esc($shopUrl) ?>" class="shop-btn shop-btn--primary shop-btn--lg w-100">
                        Continue Browsing
                    </a>
                    
                    <?php
                        $firstId = (int) ($firstProduct['id'] ?? ($orderItems[0]['product_id'] ?? 0));
                        $firstUrl = $firstId > 0 ? site_url('shop/' . rawurlencode($slug) . '/product/' . $firstId) : '';
                    ?>
                    <?php if ($firstUrl): ?>
                        <a href="<?= esc($firstUrl) ?>" class="shop-btn shop-btn--outline shop-btn--lg w-100">
                            View Order Item
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
