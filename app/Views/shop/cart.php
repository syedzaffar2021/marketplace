<?= $this->extend('shop/layout') ?>
<?= $this->section('shop_content') ?>

<?php
$slug = (string) ($tenant['slug'] ?? '');
$backUrl = site_url('shop/' . rawurlencode($slug));
?>

<!-- ── Navbar ── -->
<nav class="shop-nav" id="shopNav">
    <div class="shop-container shop-nav__inner">
        <a href="<?= esc($backUrl) ?>" class="shop-nav__brand">
            <span class="shop-nav__brand-icon">←</span>
            <span>Continue Shopping</span>
        </a>
        <span class="shop-nav__brand-title">Your Cart</span>
    </div>
</nav>

<div class="shop-container shop-cart-container">
    <!-- Flash Messages / Errors -->
    <?php if (session('cartSuccess')): ?>
        <div class="shop-alert shop-alert--success"><?= esc(session('cartSuccess')) ?></div>
    <?php endif; ?>
    <?php if (session('cartError')): ?>
        <div class="shop-alert shop-alert--error"><?= esc(session('cartError')) ?></div>
    <?php endif; ?>
    <?php if (session('checkoutError')): ?>
        <div class="shop-alert shop-alert--error"><?= esc(session('checkoutError')) ?></div>
    <?php endif; ?>

    <?php if (empty($cart)): ?>
        <div class="shop-empty">
            <div class="shop-empty__icon">🛒</div>
            <h2 class="shop-empty__title">Your cart is empty</h2>
            <p class="shop-empty__text">Add products from the catalog to request a delivery or booking.</p>
            <a href="<?= esc($backUrl) ?>" class="shop-btn shop-btn--primary">Browse Products</a>
        </div>
    <?php else: ?>
        <div class="shop-cart-layout">
            <!-- ── Cart List Column ── -->
            <div class="shop-cart__list-column">
                <div class="shop-card-box">
                    <h2 class="shop-card-box__title">Cart Items (<?= esc($cartSummary['count']) ?>)</h2>
                    
                    <div class="shop-table-responsive">
                        <table class="shop-cart-table">
                            <thead>
                                <tr>
                                    <th>Product Details</th>
                                    <th class="text-right">Rate</th>
                                    <th class="text-right">Qty</th>
                                    <th class="text-right">Total</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart as $item): ?>
                                    <?php
                                        $productId = (int) ($item['product_id'] ?? 0);
                                        $productUrl = site_url('shop/' . rawurlencode($slug) . '/product/' . $productId);
                                    ?>
                                    <tr id="cart-row-<?= $productId ?>">
                                        <td>
                                            <a href="<?= esc($productUrl) ?>" class="shop-cart-table__name"><?= esc($item['name'] ?? '') ?></a>
                                            <span class="shop-cart-table__unit">Unit: <?= esc($item['unit'] ?? 'unit') ?></span>
                                        </td>
                                        <td class="text-right">Rs. <?= esc(number_format((float) ($item['rate'] ?? 0))) ?></td>
                                        <td class="text-right">
                                            <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($slug) . '/cart/update')) ?>" data-ajax-cart class="shop-cart-table__qty-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="product_id" value="<?= $productId ?>">
                                                <input type="number" name="quantity" class="shop-cart-table__qty-input" min="0" value="<?= esc((int) ($item['quantity'] ?? 0)) ?>">
                                                <button type="submit" class="shop-btn shop-btn--outline shop-btn--xs">Update</button>
                                            </form>
                                        </td>
                                        <td class="text-right font-medium">Rs. <?= esc(number_format((float) ($item['total'] ?? 0))) ?></td>
                                        <td class="text-right">
                                            <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($slug) . '/cart/remove')) ?>" data-ajax-cart>
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="product_id" value="<?= $productId ?>">
                                                <button type="submit" class="shop-cart-table__remove-btn" title="Remove item">
                                                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="shop-cart__footer">
                        <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($slug) . '/cart/clear')) ?>" data-ajax-cart>
                            <?= csrf_field() ?>
                            <button type="submit" class="shop-btn shop-btn--outline shop-btn--sm">Clear Cart</button>
                        </form>
                        <div class="shop-cart__grand-total">
                            <span class="shop-cart__grand-total-label">Grand Total:</span>
                            <span class="shop-cart__grand-total-value">Rs. <?= esc(number_format((float) ($cartSummary['total'] ?? 0))) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Checkout Form Column ── -->
            <div class="shop-cart__checkout-column">
                <div class="shop-card-box">
                    <h2 class="shop-card-box__title">Delivery Checkout</h2>
                    
                    <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($slug) . '/checkout')) ?>" class="shop-checkout-form">
                        <?= csrf_field() ?>
                        
                        <div class="shop-form-group">
                            <label class="shop-form-label">Full Name <span class="shop-required">*</span></label>
                            <input type="text" name="customer_name" class="shop-form-input" required placeholder="John Doe" value="<?= esc(old('customer_name', '')) ?>">
                        </div>
                        
                        <div class="shop-form-group">
                            <label class="shop-form-label">Mobile Number <span class="shop-required">*</span></label>
                            <input type="tel" name="customer_mobile" class="shop-form-input" required placeholder="03001234567" value="<?= esc(old('customer_mobile', '')) ?>">
                            <small class="shop-form-help">Main contact number for delivery coordination</small>
                        </div>
                        
                        <div class="shop-form-group">
                            <label class="shop-form-label">WhatsApp/Phone Number <span class="shop-form-help">(Optional)</span></label>
                            <input type="tel" name="customer_phone" class="shop-form-input" placeholder="03121234567" value="<?= esc(old('customer_phone', '')) ?>">
                        </div>
                        
                        <div class="shop-form-group">
                            <label class="shop-form-label">Delivery Address <span class="shop-required">*</span></label>
                            <textarea name="customer_address" class="shop-form-textarea" rows="4" required placeholder="Complete building site, street address, or plot location details..." ><?= esc(old('customer_address', '')) ?></textarea>
                        </div>
                        
                        <div class="shop-form-group">
                            <label class="shop-form-label">Payment Method <span class="shop-required">*</span></label>
                            <select name="payment_method" class="shop-form-select">
                                <option value="cash" <?= old('payment_method') === 'cash' ? 'selected' : '' ?>>Cash on delivery</option>
                                <option value="bank" <?= old('payment_method') === 'bank' ? 'selected' : '' ?>>Bank transfer</option>
                            </select>
                        </div>

                        <button type="submit" class="shop-btn shop-btn--primary shop-btn--lg w-100 shop-checkout-form__submit">
                            Request Order Booking
                        </button>
                        <p class="shop-checkout-form__disclaimer">
                            By placing this request, a pre-booking quote will be generated. The merchant will call you to confirm items availability, shipping charge, and payment setup.
                        </p>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Toast notifications container -->
<div class="shop-toast-container" id="shopToastContainer"></div>

<?= $this->endSection() ?>
