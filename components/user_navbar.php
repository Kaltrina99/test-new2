<div class="navbar">
    <div class="nav-left">
        <div class="nav-logo-wrap">
            <img src="assets/logo.jpeg" alt="BML">
        </div>
        <span class="nav-brand">BML Cars</span>
    </div>

    <form method="GET" class="nav-filters" id="mainFilterForm" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
        <div class="search-wrapper">
            <span class="search-icon">🔍</span>
            <input type="text" name="search" class="modern-search" placeholder="Find your dream car..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" id="searchInput" autocomplete="off">
            <button type="button" class="clear-search" id="clearSearchBtn" aria-label="Clear">✕</button>
        </div>
        <button type="submit" class="btn-filter">Search</button>
        <button type="button" id="toggleFilterBtn" class="toggle-filter-btn <?= $panel_open ? 'active' : '' ?>">
            <span>⚙️</span> Filters
            <?php if ($has_active_filters): ?>
                <span class="active-filter-badge">Active</span>
            <?php endif; ?>
        </button>

        <button type="button" id="clear-filters" class="btn-reset">Reset</button>
    </form>

    <div class="nav-right" style="display: flex; gap: 18px; align-items: center;">
        <?php if ($is_logged_in): ?>
            <?php include __DIR__ . '/notification_dropdown.php'; ?>
            <a href="logout.php" class="nav-auth-link">🚪 Logout</a>
        <?php else: ?>
            <a href="index.php" class="nav-auth-link">🔐 Login</a>
        <?php endif; ?>
    </div>
</div>
