<?= $this->extend('shop/layout') ?>
<?= $this->section('shop_content') ?>

<nav class="navbar navbar-dark bg-primary mb-4 shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <span class="navbar-brand mb-0 h1 fs-4"><?= esc($tenant['name'] ?? 'Store') ?></span>
            <span class="text-white-50 small">Public catalog</span>
        </div>
        <a href="<?= esc(site_url('shop/' . rawurlencode((string) ($tenant['slug'] ?? '')) . '/cart')) ?>" class="btn btn-outline-secondary btn-sm">
            Cart (<?= esc($cartCount ?? 0) ?>)
        </a>
    </div>
</nav>

<div class="container pb-5">
    <?php if (! empty($prefs['welcome_text'])): ?>
        <p class="lead text-muted"><?= esc($prefs['welcome_text']) ?></p>
    <?php endif; ?>

    <form class="row g-2 align-items-end mb-4" method="get" action="<?= site_url('shop/' . rawurlencode((string) ($tenant['slug'] ?? ''))) ?>">
        <div class="col-md-4">
            <label class="form-label small text-muted">Search</label>
            <input type="search" name="q" value="<?= esc($q ?? '') ?>" class="form-control" placeholder="Product name…">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted">Category</label>
            <select name="category" class="form-select">
                <option value="">All</option>
                <?php foreach ($categories ?? [] as $cat): ?>
                    <option value="<?= esc($cat) ?>" <?= ($category ?? '') === $cat ? 'selected' : '' ?>><?= esc($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted">Filter</label>
            <select name="filter" class="form-select">
                <option value="">All products</option>
                <option value="top" <?= ($filter ?? '') === 'top' ? 'selected' : '' ?>>Top selling (30d)</option>
                <option value="views" <?= ($filter ?? '') === 'views' ? 'selected' : '' ?>>Most viewed</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted">Sort by name</label>
            <select name="sort" class="form-select">
                <option value="name" <?= ($sort ?? '') !== 'name_desc' ? 'selected' : '' ?>>A → Z</option>
                <option value="name_desc" <?= ($sort ?? '') === 'name_desc' ? 'selected' : '' ?>>Z → A</option>
            </select>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary">Apply</button>
        </div>
    </form>

    <div class="row g-3">
        <?php foreach ($products ?? [] as $p): ?>
            <?php
                $slug = (string) ($tenant['slug'] ?? '');
                $href = site_url('shop/' . rawurlencode($slug) . '/product/' . (int) ($p['id'] ?? 0));
                $img  = ! empty($p['image']) ? site_url('shop/' . rawurlencode($slug) . '/img/' . rawurlencode((string) $p['image'])) : '';
            ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <?php if ($img): ?>
                        <a href="<?= esc($href) ?>"><img src="<?= esc($img) ?>" class="card-img-top" alt="" style="height: 160px; object-fit: cover;"></a>
                    <?php endif; ?>
                    <div class="card-body d-flex flex-column">
                        <h2 class="h6 card-title"><a href="<?= esc($href) ?>" class="text-decoration-none text-dark"><?= esc($p['name'] ?? '') ?></a></h2>
                        <p class="small text-muted mb-1"><?= esc($p['category'] ?? '') ?></p>
                        <p class="fw-semibold mb-2"><?= esc(number_format((float) ($p['sale_rate'] ?? 0), 2)) ?></p>
                        <?php $cartItem = $cartByProduct[(int) ($p['id'] ?? 0)] ?? null; ?>
                        <?php if ($cartItem): ?>
                            <div class="mb-2"><span class="badge bg-primary">In cart: <?= esc((int) $cartItem['quantity']) ?></span></div>
                        <?php endif; ?>
                        <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($tenant['slug'] ?? '') . '/cart/add')) ?>" class="d-flex gap-2 align-items-center mb-2">
                            <input type="hidden" name="product_id" value="<?= (int) ($p['id'] ?? 0) ?>">
                            <input type="number" name="quantity" class="form-control form-control-sm" min="1" value="1" style="width: 80px;">
                            <button type="submit" class="btn btn-sm btn-outline-primary">Add to cart</button>
                        </form>
                        <form method="post" action="<?= esc(site_url('shop/' . rawurlencode($tenant['slug'] ?? '') . '/cart/add')) ?>" class="mb-0">
                            <input type="hidden" name="product_id" value="<?= (int) ($p['id'] ?? 0) ?>">
                            <input type="hidden" name="quantity" value="1">
                            <input type="hidden" name="buy_now" value="1">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Buy now</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($products)): ?>
        <p class="text-muted">No products match your filters.</p>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
