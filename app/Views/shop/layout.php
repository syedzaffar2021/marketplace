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
            // Back to top button logic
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

            // AJAX Cart submission helper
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
                
                // Animate in
                setTimeout(() => toast.classList.add('shop-toast--visible'), 10);
                
                // Remove after 3s
                setTimeout(() => {
                    toast.classList.remove('shop-toast--visible');
                    setTimeout(() => toast.remove(), 300);
                }, 3000);
            }

            // Bind to forms marked with data-ajax-cart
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
                            
                            // Update badge if present
                            const badge = document.querySelector('#shopCartBadge .shop-nav__cart-count');
                            if (badge && result.cartCount !== undefined) {
                                badge.textContent = result.cartCount;
                                badge.classList.add('shop-nav__cart-count--bump');
                                setTimeout(() => badge.classList.remove('shop-nav__cart-count--bump'), 300);
                            }
                            
                            // If buy_now or custom redirect
                            if (result.redirectUrl) {
                                window.location.href = result.redirectUrl;
                            } else {
                                // If we're on the cart page, reload to reflect changes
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
        });
    </script>
</body>
</html>
