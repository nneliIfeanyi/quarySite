<div class="offcanvas offcanvas-start admin-offcanvas" tabindex="-1" id="offcanvasSidebar" aria-labelledby="offcanvasSidebarLabel">
    <div class="offcanvas-header">
        <div>
            <span class="admin-nav-eyebrow">Workspace</span>
            <h2 class="offcanvas-title" id="offcanvasSidebarLabel">Admin menu</h2>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
    </div>
    <div class="offcanvas-body p-0">
        <nav class="nav flex-column admin-sidebar" aria-label="Admin navigation">
            <span class="admin-nav-eyebrow">Manage</span>
            <?php $renderAdminLinks(); ?>
            <a class="nav-link admin-signout-link" href="logout.php">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" /></svg>
                <span>Sign out</span>
            </a>
        </nav>
    </div>
</div>

<aside class="col-lg-2 d-none d-lg-block admin-sidebar-column">
    <nav class="nav flex-column admin-sidebar" aria-label="Admin navigation">
        <span class="admin-nav-eyebrow">Manage</span>
        <?php $renderAdminLinks(); ?>
        <a class="nav-link admin-signout-link" href="logout.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" /></svg>
            <span>Sign out</span>
        </a>
    </nav>
</aside>
