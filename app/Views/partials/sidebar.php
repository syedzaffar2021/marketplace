<?php
use App\Services\MenuService;

$menuService    = service('menuService');
$sidebarTree    = $menuService->getSidebarTree();
$currentUri     = trim(service('uri')->getPath(), '/');
$tenantContext  = service('tenantContext');
$currentTenant  = $tenantContext->tenant() ?: [];
$currentSlug    = $currentTenant['slug'] ?? 'default';

if (! function_exists('can')) {
    function can(string $permission): bool
    {
        return function_exists('auth') && auth()->user()?->can($permission);
    }
}

/**
 * Check if user can view this menu item (permission gate).
 */
function menuItemVisible(array $menu): bool
{
    $permission = $menu['permission'] ?? null;
    if (empty($permission) || $permission === '') {
        return true; // No permission required = visible to everyone logged in
    }
    return can((string) $permission);
}

/**
 * Compute whether a menu item or any of its children is currently active.
 */
function menuIsActive(array $menu, string $currentUri): bool
{
    $route = trim($menu['route'] ?? '', '/');
    if (! empty($route) && $route !== '#' && str_starts_with($currentUri, $route)) {
        return true;
    }

    foreach ($menu['children'] ?? [] as $child) {
        $childRoute = trim($child['route'] ?? '', '/');
        if (! empty($childRoute) && $childRoute !== '#' && str_starts_with($currentUri, $childRoute)) {
            return true;
        }
    }

    return false;
}

/**
 * Build storefront URL for current tenant.
 */
function storefrontUrl(string $slug): string
{
    return '/shop/' . rawurlencode($slug);
}
?>

<!-- Admin Sidebar -->
<nav id="sidebarMenu" class="sidebar bg-primary text-white" data-simplebar>
    <div class="sidebar-inner px-3 pt-3 pb-4">
        <!-- Header -->
        <div class="pb-3 mb-3 border-bottom border-primary">
            <div class="d-flex align-items-center gap-2 mb-1">
                <?php $siteLogo = trim((string) (setting('Site.siteLogo') ?? '')); ?>
                <?php if ($siteLogo !== ''): ?>
                    <span class="sidebar-brand-logo-wrap">
                        <img src="<?= esc(site_url('site/logo/' . rawurlencode($siteLogo))) ?>" alt="Site logo"
                             class="sidebar-brand-logo rounded bg-white p-1">
                    </span>
                <?php endif; ?>
                <h5 class="mb-0 fw-semibold sidebar-brand-text">
                    <?= esc(setting('Site.siteName') ?? 'Construction POS') ?>
                </h5>
            </div>
            <div class="text-white-50 small">
                <?= esc($currentTenant['name'] ?? '') . ' · ' . ucfirst(ENVIRONMENT) ?>
            </div>
        </div>

        <ul class="nav flex-column">

            <?php if (! empty($sidebarTree)): ?>
                <?php foreach ($sidebarTree as $block): ?>
                    <?php
                    $categoryName = $block['category']['menu_category'] ?? 'Uncategorized';
                    $allMenus     = $block['menus'] ?? [];

                    // Filter menus by permission
                    $visibleMenus = array_filter($allMenus, 'menuItemVisible');
                    if (empty($visibleMenus)) {
                        continue; // Skip category if nothing visible for this user
                    }
                    ?>
                    <!-- Category label -->
                    <li class="nav-item mt-3 mb-1">
                        <span class="sidebar-heading text-uppercase text-white-50 small fw-semibold">
                            <?= esc($categoryName) ?>
                        </span>
                    </li>

                    <?php foreach ($visibleMenus as $menu): ?>
                        <?php
                        $route       = trim($menu['route'] ?? '', '/');
                        $isActive    = menuIsActive($menu, $currentUri);
                        $menuId      = 'submenu-' . ($menu['id'] ?? uniqid());

                        // Filter children by permission
                        $visibleChildren = array_filter($menu['children'] ?? [], 'menuItemVisible');
                        $hasVisibleChildren = ! empty($visibleChildren);

                        // Does this menu item navigate somewhere?
                        $hasRoute = ! empty($route) && $route !== '#';
                        ?>
                        <li class="nav-item">

                            <!-- Main row — clickable if has route, toggles submenu if has children -->
                            <?php if ($hasRoute || $hasVisibleChildren): ?>
                                <div
                                    class="nav-link-wrapper d-flex align-items-center rounded cursor-pointer
                                           <?= $isActive ? 'active bg-white bg-opacity-10 text-white fw-semibold' : 'text-white-75' ?>"
                                    role="button"
                                    tabindex="0"
                                    data-href="<?= $hasRoute ? site_url($route) : '' ?>"
                                    data-toggle="#<?= $menuId ?>"
                                    aria-expanded="<?= $isActive ? 'true' : 'false' ?>"
                                    aria-controls="<?= $menuId ?>"
                                    onclick="sidebarItemClick(this, event)"
                                >
                                    <span class="sidebar-icon me-2">
                                        <i class="<?= esc($menu['icon'] ?? 'fas fa-circle') ?>"></i>
                                    </span>
                                    <span class="sidebar-text flex-grow-1">
                                        <?= esc($menu['title']) ?>
                                    </span>

                                    <!-- Chevron: toggles submenu only -->
                                    <?php if ($hasVisibleChildren): ?>
                                        <span class="sidebar-chevron small ms-auto flex-shrink-0"
                                              onclick="event.stopPropagation(); toggleSubmenu('<?= $menuId ?>', this)"
                                        >
                                            <i class="fas fa-chevron-right"></i>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <!-- Submenu (collapsible) -->
                                <?php if ($hasVisibleChildren): ?>
                                    <div class="multi-level collapse <?= $isActive ? 'show' : '' ?>"
                                         id="<?= $menuId ?>">
                                        <ul class="nav flex-column ms-3 border-start border-primary border-opacity-25 ps-2 mt-1">
                                            <?php foreach ($visibleChildren as $child): ?>
                                                <?php
                                                $childRoute  = trim($child['route'] ?? '', '/');
                                                $childActive = ! empty($childRoute) && $childRoute !== '#' && str_starts_with($currentUri, $childRoute);
                                                ?>
                                                <li class="nav-item">
                                                    <a href="<?= $childRoute ? site_url($childRoute) : '#' ?>"
                                                       class="nav-link d-flex align-items-center py-1 px-2 rounded small
                                                                     <?= $childActive ? 'active text-white fw-semibold' : 'text-white-50' ?>"
                                                       onclick="<?= empty($childRoute) || $childRoute === '#' ? 'event.preventDefault();' : '' ?>"
                                                    >
                                                        <span class="sidebar-icon me-2">
                                                            <?php if (! empty($child['icon'])): ?>
                                                                <i class="<?= esc($child['icon']) ?>"></i>
                                                            <?php else: ?>
                                                                <i class="fas fa-circle small"></i>
                                                            <?php endif; ?>
                                                        </span>
                                                        <span class="sidebar-text">
                                                            <?= esc($child['title']) ?>
                                                        </span>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>

                            <?php else: ?>
                                <!-- Static entry (no link, no children) -->
                                <div class="nav-link d-flex align-items-center py-2 px-2 text-white-75">
                                    <span class="sidebar-icon me-2">
                                        <i class="<?= esc($menu['icon'] ?? 'fas fa-circle') ?>"></i>
                                    </span>
                                    <span class="sidebar-text">
                                        <?= esc($menu['title']) ?>
                                    </span>
                                </div>
                            <?php endif; ?>

                        </li>
                    <?php endforeach; ?>
                <?php endforeach; ?>

                <!-- Storefront quick-link -->
                <?php if (! empty($currentSlug)): ?>
                    <li class="nav-item mt-4 pt-3 border-top border-secondary border-opacity-25">
                        <a href="<?= storefrontUrl($currentSlug) ?>" target="_blank" rel="noopener"
                           class="nav-link btn btn-outline-light w-100 text-start d-flex align-items-center py-2 px-2 rounded text-white-75 hover:text-white"
                           style="font-size: 0.9rem;"
                        >
                            <span class="sidebar-icon me-2"><i class="fas fa-external-link-alt"></i></span>
                            <span class="sidebar-text flex-grow-1">View Storefront</span>
                        </a>
                    </li>
                <?php endif; ?>

            <?php else: ?>
                <li class="nav-item ps-2 text-white-50 small fst-italic">No menu items</li>
            <?php endif; ?>

        </ul>
    </div>
</nav>

<style>
/* Sidebar UI Overrides */
.sidebar-heading {
    font-size: 0.725rem;
    letter-spacing: 0.05em;
    padding-left: 0.5rem;
}
.nav-link-wrapper {
    transition: background 0.15s ease, color 0.15s ease;
}
.nav-link-wrapper:hover {
    background: rgba(255, 255, 255, 0.08);
    color: #fff !important;
    text-decoration: none;
}
.nav-link-wrapper.active {
    background: rgba(255, 255, 255, 0.12);
    color: #fff !important;
    text-decoration: none;
}
.nav-link-wrapper.active .sidebar-text {
    color: #fff !important;
}
.nav-link-wrapper.active .sidebar-icon i {
    color: #fff !important;
}
.nav-link-wrapper.active .sidebar-chevron i {
    color: #fff !important;
}
.sidebar .nav-link.active {
    font-weight: 600;
}
.sidebar-icon {
    width: 1.5rem;
    text-align: center;
    flex-shrink: 0;
}
.sidebar-chevron {
    transition: transform 0.2s ease;
    cursor: pointer;
    opacity: 0.6;
}
.sidebar-chevron:hover {
    opacity: 1;
}
.sidebar-chevron i {
    font-size: 0.75rem;
    transition: transform 0.2s ease;
}
.sidebar-chevron.rotated i {
    transform: rotate(90deg);
}

/* Submenu Styling */
.multi-level .nav-link {
    font-size: 0.875rem;
}
.multi-level .nav-link:hover {
    color: #fff !important;
    background: rgba(255, 255, 255, 0.06);
}

/* Scrollbar for simplebar */
[data-simplebar] {
    overflow-x: hidden;
}

/* Mobile responsiveness */
@media (max-width: 767.98px) {
    #sidebarMenu {
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        width: 280px;
        z-index: 1035;
        transform: translateX(-100%);
        transition: transform 0.2s ease;
    }
    body.mobile-sidebar-open #sidebarMenu {
        transform: translateX(0);
    }
}
</style>

<script>
/**
 * Handle clicks on main sidebar items.
 * - If the item has a data-href, navigate to it
 * - If the item has a data-toggle submenu id, toggle it
 * - If both, do both (navigate + toggle)
 */
function sidebarItemClick(element, event) {
    // Don't navigate if the click was on the chevron (handled separately)
    if (event.target.closest('.sidebar-chevron')) {
        return;
    }

    const href = element.getAttribute('data-href');
    const toggleId = element.getAttribute('data-toggle');

    // Navigate if there's a non-empty href
    if (href && href !== '#' && href !== '') {
        window.location.href = href;
    }

    // Toggle submenu if there's one
    if (toggleId) {
        const target = document.querySelector(toggleId);
        if (target) {
            const isShown = target.classList.contains('show');
            if (isShown) {
                target.classList.remove('show');
                element.setAttribute('aria-expanded', 'false');
                const chevron = element.querySelector('.sidebar-chevron i');
                if (chevron) chevron.classList.remove('rotated');
            } else {
                target.classList.add('show');
                element.setAttribute('aria-expanded', 'true');
                const chevron = element.querySelector('.sidebar-chevron i');
                if (chevron) chevron.classList.add('rotated');
            }
        }
    }
}

/**
 * Toggle a submenu from the chevron button only.
 */
function toggleSubmenu(id, chevronElement) {
    const target = document.querySelector(id);
    if (! target) return;

    // Find the parent row element
    const row = chevronElement.closest('.nav-link-wrapper');
    const isShown = target.classList.contains('show');

    if (isShown) {
        target.classList.remove('show');
        if (row) row.setAttribute('aria-expanded', 'false');
        const icon = chevronElement.querySelector('i');
        if (icon) icon.classList.remove('rotated');
    } else {
        target.classList.add('show');
        if (row) row.setAttribute('aria-expanded', 'true');
        const icon = chevronElement.querySelector('i');
        if (icon) icon.classList.add('rotated');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // Scroll active item into view
    const active = document.querySelector('.nav-link-wrapper.active');
    if (active) active.scrollIntoView({ behavior: 'smooth', block: 'center' });

    // Initialize rotated state for already-open submenus
    document.querySelectorAll('.multi-level.show').forEach(el => {
        const parentRow = el.closest('.nav-item')?.querySelector('.nav-link-wrapper');
        const icon = parentRow?.querySelector('.sidebar-chevron i');
        if (icon) icon.classList.add('rotated');
    });
});
</script>