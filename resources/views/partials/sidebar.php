<?php
$currentRoute = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
$roleLabel = ucfirst(strtolower((string) ($_SESSION['role'] ?? 'user')));
$displayName = (string) ($_SESSION['full_name'] ?? $_SESSION['fullname'] ?? 'Store User');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<aside id="sidebarMenu" class="app-sidebar">
    <div class="sidebar-header">
        <a href="/dashboard" class="d-flex align-items-center gap-2 text-decoration-none">
            <div class="sidebar-logo-badge">
                <img src="/public/img/logo.png" alt="logo" width="32" class="rounded">
            </div>
            <div class="d-flex flex-column">
                <span class="sidebar-logo-text">ADMIN PANEL</span>
                <span class="text-muted" style="font-size: 0.6875rem; letter-spacing: 0.02em;">Store Workspace</span>
            </div>
        </a>
    </div>

    <div class="sidebar-body">
        <div class="sidebar-title">Core Modules</div>
        <ul class="nav-list">
            <li class="nav-item-custom">
                <a class="nav-link-custom <?= ($currentRoute === '/dashboard') ? 'nav-link-active' : '' ?>" href="/dashboard">
                    <i class="bi bi-pie-chart"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item-custom">
                <a class="nav-link-custom <?= (strpos($currentRoute, '/inventory') === 0) ? 'nav-link-active' : '' ?>" href="/inventory">
                    <i class="bi bi-box-seam"></i>
                    <span>Inventory</span>
                </a>
            </li>
            <li class="nav-item-custom">
                <a class="nav-link-custom <?= (strpos($currentRoute, '/pos') === 0) ? 'nav-link-active' : '' ?>" href="/pos">
                    <i class="bi bi-receipt"></i>
                    <span>POS Terminal</span>
                </a>
            </li>
            <li class="nav-item-custom">
                <a class="nav-link-custom <?= (strpos($currentRoute, '/sales') === 0) ? 'nav-link-active' : '' ?>" href="/sales">
                    <i class="bi bi-bar-chart-line-fill"></i>
                    <span>Sales Transaction</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-title mt-4">Management</div>
        <ul class="nav-list">
            <li class="nav-item-custom">
                <a class="nav-link-custom <?= (strpos($currentRoute, '/debtors') === 0) ? 'nav-link-active' : '' ?>" href="/debtors">
                    <i class="bi bi-people"></i>
                    <span>Debtors &amp; Credit</span>
                </a>
            </li>
            <li class="nav-item-custom">
                <a class="nav-link-custom <?= (strpos($currentRoute, '/settings') === 0) ? 'nav-link-active' : '' ?>" href="/settings">
                    <i class="bi bi-gear"></i>
                    <span>Settings</span>
                </a>
            </li>
        </ul>
    </div>

    <div class="sidebar-footer">
        <div class="user-profile-card">
            <div class="user-avatar">
                <?php echo htmlspecialchars(strtoupper(substr((string) ($_SESSION['username'] ?? 'U'), 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="overflow-hidden flex-grow-1">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="overflow-hidden">
                        <div class="user-profile-name"><?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="user-profile-role"><?php echo htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                    <form method="POST" action="/logout" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit"
                                class="btn btn-sm btn-light border border-subtle text-danger px-3 py-2 rounded-2 shadow-none transition-hover"
                                title="Sign Out"
                                aria-label="Sign Out">
                            <i class="bi bi-box-arrow-right" style="font-size: 0.8125rem;"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</aside>
