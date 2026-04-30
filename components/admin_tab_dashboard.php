<!-- DASHBOARD TAB -->
<div id="dashboard" class="tab-content <?= $activeTab === 'dashboard' ? 'active' : ''; ?>">

    <div style="display: flex; justify-content: flex-end; margin-bottom: 20px;">
        <div class="export-dropdown">
            <button class="export-btn">
                <i class="fas fa-file-excel"></i> Export Data
            </button>
            <div class="export-dropdown-content">
                <a href="?export_excel=1&export_type=cars"><i class="fas fa-car"></i> Export Cars List</a>
                <a href="?export_excel=1&export_type=price_history"><i class="fas fa-history"></i> Export Price History</a>
                <a href="?export_excel=1&export_type=dashboard_stats"><i class="fas fa-chart-line"></i> Export Dashboard Stats</a>
            </div>
        </div>
    </div>


    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Cars</h3>
            <div class="number"><?= $total_cars; ?></div>
        </div>
        <div class="stat-card">
            <h3>Total Views</h3>
            <div class="number"><?= number_format($total_views); ?></div>
        </div>
        <div class="stat-card">
            <h3>Total Favorites</h3>
            <div class="number"><?= number_format($total_favorites); ?></div>
        </div>
        <div class="stat-card stat-card-discount">
            <h3>💰 Total Discounts Given</h3>
            <div class="number">€<?= number_format($total_discount_amount, 0, ',', '.'); ?></div>
        </div>
        <div class="stat-card">
            <h3>Price Reductions</h3>
            <div class="number"><?= $total_price_reductions; ?></div>
        </div>
        <div class="stat-card stat-card-discount">
            <h3>Avg Discount</h3>
            <div class="number"><?= round($avg_discount); ?>%</div>
        </div>
    </div>

    <div class="charts-grid">
        <div class="chart-container">
            <h3>📈 Views Last 7 Days</h3>
            <div class="chart-wrapper">
                <canvas id="dailyViewsChart"></canvas>
            </div>
        </div>
        <div class="chart-container">
            <h3>💰 Discount Trends (Last 7 Days)</h3>
            <div class="chart-wrapper">
                <canvas id="discountTrendsChart"></canvas>
            </div>
        </div>
        <div class="chart-container">
            <h3>🏷️ Top 5 Biggest Discounts</h3>
            <div class="chart-wrapper">
                <canvas id="topDiscountedChart"></canvas>
            </div>
        </div>
        <div class="chart-container">
            <h3>🏆 Top 5 - Views vs Favorites</h3>
            <div class="chart-wrapper">
                <canvas id="topComparison"></canvas>
            </div>
        </div>
    </div>

    <div class="lists-grid">
        <div class="list-container">
            <h3>👀 Top 5 Viewed Cars</h3>
            <div id="topViewedList">
                <?php if(count($top_viewed_data) > 0): ?>
                    <?php foreach($top_viewed_data as $index => $car): ?>
                        <div class="list-item">
                            <span class="list-item-name"><?= ($index + 1) . ". " . htmlspecialchars($car['name']); ?></span>
                            <span class="list-item-count"><?= $car['view_count']; ?> views</span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #9ca3af; text-align: center;">No views yet</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="list-container">
            <h3>❤️ Top 5 Favorited Cars</h3>
            <div id="topFavoritedList">
                <?php if(count($top_favorited_data) > 0): ?>
                    <?php foreach($top_favorited_data as $index => $car): ?>
                        <div class="list-item">
                            <span class="list-item-name"><?= ($index + 1) . ". " . htmlspecialchars($car['name']); ?></span>
                            <span class="list-item-count"><?= $car['favorite_count']; ?> ❤️</span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #9ca3af; text-align: center;">No favorites yet</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="list-container">
            <h3>🏷️ Top 5 Discounted Cars</h3>
            <div id="topDiscountedList">
                <?php
                $top_discounted = $conn->query("SELECT DISTINCT c.id, c.name, ph.discount_percentage, ph.new_price, ph.old_price FROM price_history ph JOIN cars c ON ph.car_id = c.id WHERE ph.discount_percentage > 0 ORDER BY ph.discount_percentage DESC LIMIT 5");
                if($top_discounted->num_rows > 0): ?>
                    <?php while($discount = $top_discounted->fetch_assoc()): ?>
                        <div class="list-item">
                            <span class="list-item-name"><?= htmlspecialchars($discount['name']); ?></span>
                            <span class="list-item-count discount-positive" style="background:#fee2e2;">-<?= round($discount['discount_percentage']); ?>%</span>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color: #9ca3af; text-align: center;">No discounts applied yet</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
