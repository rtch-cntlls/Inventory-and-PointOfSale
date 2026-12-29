<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$username = (string) ($_SESSION['username'] ?? 'User');
$displayName = (string) ($_SESSION['full_name'] ?? $_SESSION['fullname'] ?? $username);
$userEmail = trim((string) (
    $account['email']
    ?? $GLOBALS['account']['email']
    ?? $_SESSION['user_email']
    ?? $_SESSION['email']
    ?? ''
));
$avatarInitial = strtoupper(substr($username !== '' ? $username : $displayName, 0, 1));
$currentPageTitle = trim((string) ($pageTitle ?? 'Dashboard'));
$shortPageTitle = preg_replace('/\s*-\s*.*$/', '', $currentPageTitle) ?: 'Dashboard';
?>
<header class="app-header">
    <div class="d-flex align-items-center gap-2 min-w-0">
        <button class="btn btn-sm btn-light border border-subtle d-lg-none d-inline-flex align-items-center justify-content-center"
                style="width: 34px; height: 34px;"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#sidebarMenu"
                aria-controls="sidebarMenu"
                aria-expanded="false"
                aria-label="Toggle navigation">
            <i class="bi bi-list"></i>
        </button>

        <nav class="header-breadcrumb" aria-label="Breadcrumb">
            <span>Workspace</span>
            <i class="bi bi-chevron-right text-muted" style="font-size: 0.7rem;"></i>
            <span class="header-breadcrumb-current text-truncate"><?php echo htmlspecialchars($shortPageTitle, ENT_QUOTES, 'UTF-8'); ?></span>
        </nav>
    </div>

    <div class="header-actions">
        <div class="dropdown">
            <button class="btn btn-sm btn-light border border-subtle rounded-pill d-inline-flex align-items-center gap-2 py-1 ps-1 pe-2 shadow-none"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">
                <span class="user-avatar" style="width: 28px; height: 28px; font-size: 0.75rem;">
                    <?php echo htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8'); ?>
                </span>
                <span class="small fw-medium text-dark d-none d-sm-inline text-truncate" style="max-width: 140px;">
                    <?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?>
                </span>
                <i class="bi bi-chevron-down text-muted" style="font-size: 0.7rem;"></i>
            </button>

            <ul class="dropdown-menu dropdown-menu-end shadow-sm border border-subtle mt-2 p-1 rounded-3" style="min-width: 220px;">
                <li>
                    <div class="px-3 py-2">
                        <div class="small fw-semibold text-dark text-truncate">
                            <?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <div class="small text-muted text-truncate">
                            <?php echo htmlspecialchars($userEmail !== '' ? $userEmail : '@' . $username, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    </div>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <a class="dropdown-item small py-2 px-3 rounded-2 d-flex align-items-center gap-2" href="/settings">
                        <i class="bi bi-gear text-muted"></i>
                        <span>Settings</span>
                    </a>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <form method="POST" action="/logout" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="dropdown-item small py-2 px-3 rounded-2 text-danger d-flex align-items-center gap-2">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>Sign out</span>
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
