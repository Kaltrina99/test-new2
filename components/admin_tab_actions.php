<!-- ACTIONS NEEDED TAB -->
<div id="actions" class="tab-content <?= $activeTab === 'actions' ? 'active' : ''; ?>">
    <div class="actions-container">
        <div class="section-header">
            <h2>⚡ Actions Needed</h2>
            <?php if(count($old_cars_data) > 0): ?>
                <span class="action-badge" id="actionsCount"><?= count($old_cars_data); ?> cars need attention</span>
            <?php endif; ?>
        </div>

        <div class="info-message">
            <p>📌 <strong>Inventory Management:</strong> Listings older than 100 days may become stale. Update prices, refresh images, or mark as sold to keep your inventory fresh and engaging for customers.</p>
        </div>

        <div class="search-filter-container">
            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" id="actionsSearch" placeholder="Search by car name..." onkeyup="filterActionsTable()">
            </div>
            <div class="filter-options">
                <select id="actionsDaysFilter" onchange="filterActionsTable()">
                    <option value="all">All Days</option>
                    <option value="100">100+ Days</option>
                    <option value="150">150+ Days</option>
                    <option value="200">200+ Days</option>
                </select>
                <div class="price-range-filter">
                    <input type="number" id="actionsMinPrice" placeholder="Min Price" onkeyup="filterActionsTable()">
                    <span>-</span>
                    <input type="number" id="actionsMaxPrice" placeholder="Max Price" onkeyup="filterActionsTable()">
                </div>
                <button class="btn-clear-filters" onclick="clearActionsFilters()">
                    <i class="fas fa-times"></i> Clear Filters
                </button>
            </div>
        </div>

        <?php if(count($old_cars_data) > 0): ?>
            <div class="old-cars-list" id="oldCarsList">
                <?php foreach($old_cars_data as $old_car): ?>
                    <div class="old-car-card" data-days="<?= $old_car['days_old']; ?>" data-price="<?= $old_car['price']; ?>" data-name="<?= strtolower(htmlspecialchars($old_car['name'])); ?>" data-status="active">
                        <div class="old-car-info">
                            <div class="old-car-details">
                                <div class="old-car-name"><?= htmlspecialchars($old_car['name']); ?></div>
                                <div class="old-car-meta">
                                    <span>📅 Posted <?= $old_car['days_old']; ?> days ago</span>
                                    <span>💰 €<?= number_format($old_car['price'], 0, ',', '.'); ?></span>
                                    <span class="days-warning">⚠️ Over 100 days</span>
                                </div>
                            </div>
                            <div class="old-car-actions">
                                <button class="btn-update" onclick="editPriceFor(<?= $old_car['id']; ?>)">💰 Update Price</button>
                                <button class="btn-sold" onclick="openSoldModal(<?= $old_car['id']; ?>, '<?= htmlspecialchars($old_car['name']); ?>', <?= $old_car['price']; ?>)">✔️ Mark as Sold</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div id="actionsNoResults" class="no-results-message" style="display: none;">
                <i class="fas fa-search"></i>
                <p>No cars match your search criteria.</p>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h3>✨ All caught up!</h3>
                <p>No cars older than 100 days need attention.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
