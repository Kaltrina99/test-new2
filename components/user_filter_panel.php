<div id="filterPanel" class="filter-panel <?= $panel_open ? 'show' : '' ?>">
    <div class="filter-row">
        <div class="filter-group">
            <label>💰 MIN PRICE (€)</label>
            <input type="number" name="min_price" form="mainFilterForm" placeholder="0" value="<?= htmlspecialchars($_GET['min_price'] ?? '') ?>">
        </div>
        <div class="filter-group">
            <label>💰 MAX PRICE (€)</label>
            <input type="number" name="max_price" form="mainFilterForm" placeholder="Any" value="<?= htmlspecialchars($_GET['max_price'] ?? '') ?>">
        </div>
        <div class="filter-group">
            <label>⭐ FAVORITES</label>
            <select name="filter_favorite" form="mainFilterForm">
                <option value="all" <?= ($filter_favorite === 'all') ? 'selected' : ''; ?>>All Cars</option>
                <option value="fav" <?= ($filter_favorite === 'fav') ? 'selected' : ''; ?>>❤️ Only Favorites</option>
            </select>
        </div>
        <div class="filter-group">
            <label>📊 SORT BY</label>
            <select name="sort_by" form="mainFilterForm">
                <option value="newest" <?= ($sort_by === 'newest') ? 'selected' : ''; ?>>Newest First</option>
                <option value="price-asc" <?= ($sort_by === 'price-asc') ? 'selected' : ''; ?>>Price: Low → High</option>
                <option value="price-desc" <?= ($sort_by === 'price-desc') ? 'selected' : ''; ?>>Price: High → Low</option>
            </select>
        </div>
    </div>
    <div class="status-filters">
        <a href="javascript:void(0)" onclick="setStatusFilter('all')" class="status-badge all <?= ($filter === 'all') ? 'active' : ''; ?>">🚗 All Cars</a>
        <a href="javascript:void(0)" onclick="setStatusFilter('active')" class="status-badge active <?= ($filter === 'active') ? 'active-status' : ''; ?>">🟢 Active</a>
        <a href="javascript:void(0)" onclick="setStatusFilter('sold')" class="status-badge sold <?= ($filter === 'sold') ? 'active-status' : ''; ?>">🔴 Sold</a>
    </div>
</div>
