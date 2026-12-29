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

// Resolve sidebar brand name & tagline from controller/global vars or singleton store_settings.
$sidebarBrandName = trim((string) ($storeName ?? $GLOBALS['storeName'] ?? ''));
$sidebarTagline   = trim((string) ($storeTagline ?? $GLOBALS['storeTagline'] ?? ''));

if ($sidebarBrandName === '' || $sidebarTagline === '') {
    $db = $pdo ?? ($GLOBALS['pdo'] ?? null);
    if ($db instanceof PDO) {
        try {
            $stmt = $db->query("SELECT store_name, store_tagline FROM store_settings WHERE id = 1 LIMIT 1");
            $row  = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
            if (is_array($row)) {
                if ($sidebarBrandName === '') {
                    $sidebarBrandName = trim((string) ($row['store_name'] ?? ''));
                }
                if ($sidebarTagline === '') {
                    $sidebarTagline = trim((string) ($row['store_tagline'] ?? ''));
                }
            }
        } catch (Throwable $e) {
            error_log('Sidebar store_settings load warning: ' . $e->getMessage());
        }
    }
}

if ($sidebarBrandName === '') {
    $sidebarBrandName = trim((string) ($_SESSION['store_name'] ?? 'ADMIN PANEL'));
}
if ($sidebarTagline === '') {
    $sidebarTagline = trim((string) ($_SESSION['store_tagline'] ?? 'Store Workspace'));
}

// Resolve user email/Gmail without changing the sidebar footer layout.
$userEmail = trim((string) (
    $account['email']
    ?? $GLOBALS['account']['email']
    ?? $_SESSION['user_email']
    ?? $_SESSION['email']
    ?? ''
));

if ($userEmail === '') {
    $userId = (int) ($_SESSION['user_id'] ?? $_SESSION['auth_user_id'] ?? 0);
    $db = $pdo ?? ($GLOBALS['pdo'] ?? null);
    if ($userId > 0 && $db instanceof PDO) {
        try {
            $emailStmt = $db->prepare("SELECT email FROM users WHERE id = :id LIMIT 1");
            $emailStmt->bindValue(':id', $userId, PDO::PARAM_INT);
            $emailStmt->execute();
            $userEmail = trim((string) ($emailStmt->fetchColumn() ?? ''));
        } catch (Throwable $e) {
            error_log('Sidebar email lookup warning: ' . $e->getMessage());
        }
    }
}

$secondaryLabel = $userEmail !== '' ? $userEmail : $roleLabel;
?>

<aside id="sidebarMenu" class="app-sidebar">
    <div class="sidebar-header">
        <a href="/dashboard" class="d-flex align-items-center gap-2 text-decoration-none">
            <div class="sidebar-logo-badge">
                <img src="/public/img/logo.png" alt="logo" width="32" class="rounded">
            </div>
            <div class="d-flex flex-column overflow-hidden">
                <span class="sidebar-logo-text text-truncate"><?php echo htmlspecialchars($sidebarBrandName, ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="text-muted text-truncate" style="font-size: 0.6875rem; letter-spacing: 0.02em;"><?php echo htmlspecialchars($sidebarTagline, ENT_QUOTES, 'UTF-8'); ?></span>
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
            <div class="user-avatar" aria-hidden="true">
                <?php echo htmlspecialchars(strtoupper(substr((string) ($_SESSION['username'] ?? 'U'), 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="user-profile-info">
                <div class="user-profile-name"><?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="user-profile-role" title="<?php echo htmlspecialchars($userEmail !== '' ? $userEmail . ' · ' . $roleLabel : $roleLabel, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($secondaryLabel, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            </div>
            <form method="POST" action="/logout" class="m-0">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit"
                        class="sidebar-logout-btn"
                        title="Sign Out"
                        aria-label="Sign Out">
                    <i class="bi bi-box-arrow-right"></i>
                </button>
            </form>
        </div>
    </div>
</aside>
