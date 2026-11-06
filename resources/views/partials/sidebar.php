<aside id="sidebarMenu" class="app-sidebar">
    <div class="sidebar-header">
        <a href="/dashboard" class="d-flex align-items-center gap-2 text-decoration-none">
            <div class="sidebar-logo-badge">S</div>
            <span class="sidebar-logo-text">Store Portal</span>
        </a>
    </div>

    <div class="sidebar-body">
        <div class="sidebar-title">Overview</div>
        <ul class="nav-list">
            <li class="nav-item-custom">
                <a class="nav-link-custom nav-link-active" href="/dashboard">
                    <i class="bi bi-shop-window"></i>
                    Dashboard
                </a>
            </li>
            <li class="nav-item-custom">
                <a class="nav-link-custom" href="/inventory">
                    <i class="bi bi-box-seam"></i>
                    Inventory
                </a>
            </li>
        </ul>
    </div>

    <div class="sidebar-footer">
        <div class="user-profile-card">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?>
            </div>
            <div class="overflow-hidden">
                <div class="d-flex align-items-center justify-content-between gap-5">
                    <div>
                        <div class="user-profile-name"><?php echo htmlspecialchars($_SESSION['fullname'] ?? 'Store User'); ?></div>
                        <div class="user-profile-role">Administrator</div>
                    </div>
                    <a class="nav-link-custom nav-link-danger" href="/logout.php">
                        <i class="bi bi-box-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</aside>