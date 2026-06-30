<?= $this->extend('shop/layout') ?>
<?= $this->section('shop_content') ?>

<?php
$slug = (string) ($tenant['slug'] ?? '');
$shopUrl = site_url('shop/' . rawurlencode($slug));
$status = strtolower(trim((string) ($order['delivery_status'] ?? 'pending')));

// Map delivery statuses to step indexes
$statusSteps = [
    'pending'   => 1,
    'ready'     => 2,
    'delivered' => 3,
    'completed' => 4,
    'cancelled' => -1,
];
$currentStep = $statusSteps[$status] ?? 1;
?>

<!-- ── Navbar ── -->
<nav class="shop-nav" id="shopNav">
    <div class="shop-container shop-nav__inner">
        <a href="<?= esc($shopUrl) ?>" class="shop-nav__brand">
            <span class="shop-nav__brand-icon">←</span>
            <span>Back to Store</span>
        </a>
        <span class="shop-nav__brand-title">Order Status</span>
    </div>
</nav>

<div class="shop-container shop-status-container">
    <div class="shop-success-card">
        <!-- Status Heading Banner -->
        <div class="shop-success-header">
            <h1 class="shop-success-header__title">Order Status Tracking</h1>
            <p class="shop-success-header__subtitle">Reference ID: #<?= esc($order['id']) ?> | Placed on <?= esc(date('d M Y, h:i A', strtotime($order['date']))) ?></p>
            
            <div class="shop-order-status-badge shop-order-status-badge--<?= esc($status) ?>">
                <?= esc(ucfirst($status)) ?>
            </div>
        </div>

        <!-- ── Tracker Steps Visualizer ── -->
        <?php if ($status === 'cancelled'): ?>
            <div class="shop-cancelled-alert">
                <div class="shop-cancelled-alert__icon">✕</div>
                <div class="shop-cancelled-alert__text">
                    <strong>This order booking has been cancelled.</strong><br>
                    Please contact the merchant directly if you have any questions or would like to submit a new inquiry.
                </div>
            </div>
        <?php else: ?>
            <div class="shop-tracker-flow">
                <div class="shop-tracker-step <?= $currentStep >= 1 ? 'shop-tracker-step--active' : '' ?>">
                    <div class="shop-tracker-step__number">1</div>
                    <span class="shop-tracker-step__label">Pending Review</span>
                    <span class="shop-tracker-step__desc">Inquiry received</span>
                </div>
                <div class="shop-tracker-flow__line <?= $currentStep >= 2 ? 'shop-tracker-flow__line--active' : '' ?>"></div>
                
                <div class="shop-tracker-step <?= $currentStep >= 2 ? 'shop-tracker-step--active' : '' ?>">
                    <div class="shop-tracker-step__number">2</div>
                    <span class="shop-tracker-step__label">Ready for Shipping</span>
                    <span class="shop-tracker-step__desc">Materials prepared</span>
                </div>
                <div class="shop-tracker-flow__line <?= $currentStep >= 3 ? 'shop-tracker-flow__line--active' : '' ?>"></div>
                
                <div class="shop-tracker-step <?= $currentStep >= 3 ? 'shop-tracker-step--active' : '' ?>">
                    <div class="shop-tracker-step__number">3</div>
                    <span class="shop-tracker-step__label">Out for Delivery</span>
                    <span class="shop-tracker-step__desc">Transit to site</span>
                </div>
                <div class="shop-tracker-flow__line <?= $currentStep >= 4 ? 'shop-tracker-flow__line--active' : '' ?>"></div>
                
                <div class="shop-tracker-step <?= $currentStep >= 4 ? 'shop-tracker-step--active' : '' ?>">
                    <div class="shop-tracker-step__number">4</div>
                    <span class="shop-tracker-step__label">Completed</span>
                    <span class="shop-tracker-step__desc">Delivered & paid</span>
                </div>
            </div>
        <?php endif; ?>

        <div class="shop-success-layout">
            <!-- ── Items Panel ── -->
            <div class="shop-success__details">
                <div class="shop-success-items-list" style="margin-top: 0;">
                    <h3 class="shop-success-section-title">Order Booking Items</h3>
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
                                <?php foreach ($items as $item): ?>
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
                                    <th class="text-right font-semibold text-lg">Rs. <?= esc(number_format((float) ($order['total'] ?? 0))) ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ── Shipping Panel ── -->
            <div class="shop-success__shipping">
                <div class="shop-card-box">
                    <h3 class="shop-card-box__title">Delivery Information</h3>
                    
                    <div class="shop-delivery-details">
                        <div class="shop-delivery-field">
                            <span class="shop-delivery-label">Contact Address</span>
                            <span class="shop-delivery-value shop-delivery-value--address"><?= esc($remarks['customer_address'] ?? 'Not specified') ?></span>
                        </div>
                        <?php if (! empty($remarks['customer_phone'])): ?>
                            <div class="shop-delivery-field">
                                <span class="shop-delivery-label">Mobile / WhatsApp</span>
                                <span class="shop-delivery-value"><?= esc($remarks['customer_phone']) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="shop-delivery-field">
                            <span class="shop-delivery-label">Payment Mode</span>
                            <span class="shop-delivery-value"><?= esc(ucfirst($order['payment_method'] ?? 'cash')) ?></span>
                        </div>
                    </div>
                </div>

                <div class="shop-success-footer-actions">
                    <a href="<?= esc($shopUrl) ?>" class="shop-btn shop-btn--primary shop-btn--lg w-100">
                        Back to Store
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
