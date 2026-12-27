<header class="app-header">
    <div class="d-flex align-items-center gap-3">
        <button class="btn border-0 btn-outline-secondary d-lg-none d-flex align-items-center gap-1 px-2 py-1" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <i class="bi bi-list"></i>
        </button>
        
        <div class="header-breadcrumb">
            <span>Portal</span>
            <i class="bi bi-chevron-right text-muted" style="font-size: 0.7rem;"></i>
            <span class="header-breadcrumb-current"><?php echo htmlspecialchars($pageTitle ?? 'Dashboard'); ?></span>
        </div>
    </div>

    <div class="header-actions">
        <span class="header-status-badge">
            <span class="d-inline-block bg-success rounded-circle me-1" style="width: 6px; height: 6px;"></span>
            Store #01 - Active
        </span>

        <div class="dropdown">
            <button class="btn p-0 border-0 d-flex align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?>
                </div>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border border-subtle mt-2 p-1" style="min-width: 200px;">
                <li>
                    <div class="dropdown-header py-2 px-3 text-wrap">
                        <span class="d-block text-muted small">Signed in as</span>
                        <strong class="text-dark text-truncate d-block"><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></strong>
                    </div>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <a class="dropdown-item small py-2 px-3 rounded-2 d-flex align-items-center gap-2" href="/profile">
                        <i class="bi bi-person text-muted"></i> Profile Settings
                    </a>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <a class="dropdown-item small py-2 px-3 rounded-2 text-danger d-flex align-items-center gap-2" href="/logout.php">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</header>