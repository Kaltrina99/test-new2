<!-- CARS MANAGEMENT TAB -->
<div id="cars" class="tab-content <?= $activeTab === 'cars' ? 'active' : ''; ?>">

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;">
        <h3 style="margin: 0; color: #111827;">All Cars</h3>
        <div style="display: flex; gap: 10px;">
            <div class="export-dropdown">
                <button class="export-btn" style="background: #1e7e34; padding: 10px 20px;">
                    <i class="fas fa-file-excel"></i> Export
                </button>
                <div class="export-dropdown-content">
                    <a href="?export_excel=1&export_type=cars"><i class="fas fa-car"></i> Export Cars List</a>
                    <a href="?export_excel=1&export_type=price_history"><i class="fas fa-history"></i> Export Price History</a>
                    <a href="?export_excel=1&export_type=dashboard_stats"><i class="fas fa-chart-line"></i> Export Dashboard Stats</a>
                </div>
            </div>
            <button class="btn-submit" onclick="openAddModal()" style="margin: 0;">➕ Add New Car</button>
        </div>
    </div>

    <div class="search-filter-container">
        <div class="search-bar">
            <i class="fas fa-search"></i>
            <input type="text" id="carsSearch" placeholder="Search by name, model, or description..." onkeyup="filterCarsTable()">
        </div>
        <div class="filter-options">
            <select id="carsStatusFilter" onchange="filterCarsTable()">
                <option value="all">All Status</option>
                <option value="active">Active</option>
                <option value="sold">Sold</option>
                <option value="inactive">Inactive</option>
            </select>
            <select id="carsFuelFilter" onchange="filterCarsTable()">
                <option value="all">All Fuel Types</option>
                <?php
                $fuel_types_result = $conn->query("SELECT DISTINCT fuel_type FROM cars");
                while($ft = $fuel_types_result->fetch_assoc()): ?>
                    <option value="<?= htmlspecialchars($ft['fuel_type']); ?>"><?= htmlspecialchars($ft['fuel_type']); ?></option>
                <?php endwhile; ?>
            </select>
            <select id="carsYearFilter" onchange="filterCarsTable()">
                <option value="all">All Years</option>
                <?php
                $years_result = $conn->query("SELECT DISTINCT year FROM cars ORDER BY year DESC");
                while($yr = $years_result->fetch_assoc()): ?>
                    <option value="<?= $yr['year']; ?>"><?= $yr['year']; ?></option>
                <?php endwhile; ?>
            </select>
            <div class="price-range-filter">
                <input type="number" id="minPrice" placeholder="Min Price" onkeyup="filterCarsTable()">
                <span>-</span>
                <input type="number" id="maxPrice" placeholder="Max Price" onkeyup="filterCarsTable()">
            </div>
            <button class="btn-clear-filters" onclick="clearCarsFilters()">
                <i class="fas fa-times"></i> Clear Filters
            </button>
        </div>
    </div>

    <div class="cars-table-wrapper">
        <table class="cars-table" id="carsTable">
        <thead>
            <tr>
                <th>Image</th>
                <th>Name</th>
                <th>Model</th>
                <th>Price</th>
                <th>Year</th>
                <th>Fuel</th>
                <th>Status</th>
                <th>Age (Days)</th>
                <th>Views</th>
                <th>Favorites</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="carsTableBody">
        <?php
        $cars = $conn->query("SELECT * FROM cars ORDER BY id DESC");
        while($row = $cars->fetch_assoc()):
            $img = $conn->query("SELECT image FROM car_images WHERE car_id=".$row['id']." LIMIT 1")->fetch_assoc();
            $image = $img['image'] ?? 'default.jpg';
            $fav_count = $conn->query("SELECT COUNT(*) as count FROM favorites WHERE car_id=".$row['id'])->fetch_assoc()['count'];
            $last_price_change = $conn->query("SELECT old_price, new_price, discount_percentage FROM price_history WHERE car_id=".$row['id']." ORDER BY changed_at DESC LIMIT 1")->fetch_assoc();
            $created = new DateTime($row['created_at']);
            $now = new DateTime();
            $days_old = $now->diff($created)->days;
        ?>
        <tr data-status="<?= strtolower($row['status']); ?>" data-fuel="<?= htmlspecialchars($row['fuel_type']); ?>" data-year="<?= $row['year']; ?>" data-price="<?= $row['price']; ?>" data-name="<?= strtolower(htmlspecialchars($row['name'])); ?>" data-model="<?= strtolower(htmlspecialchars($row['model'])); ?>" data-description="<?= strtolower(htmlspecialchars($row['description'])); ?>">
            <td><img src="uploads/<?= $image; ?>" class="car-thumb"></td>
            <td><strong><?= htmlspecialchars($row['name']); ?></strong></td>
            <td><?= htmlspecialchars($row['model']); ?></td>
            <td class="price-cell">
                <?php if($last_price_change && $last_price_change['discount_percentage'] > 0): ?>
                    <span class="old-price-cell">€<?= number_format($last_price_change['old_price'], 0, ',', '.'); ?></span><br>
                <?php endif; ?>
                €<?= number_format($row['price'], 0, ',', '.'); ?>
                <?php if($last_price_change && $last_price_change['discount_percentage'] > 0): ?>
                    <span class="badge badge-discount">-<?= round($last_price_change['discount_percentage']); ?>%</span>
                <?php endif; ?>
               </td>
            <td><?= $row['year']; ?></td>
            <td><?= htmlspecialchars($row['fuel_type']); ?></td>
            <td>
                <form method="POST" style="display: inline;" onsubmit="return confirmStatusChange(this);">
                    <input type="hidden" name="car_id" value="<?= $row['id']; ?>">
                    <select name="status" onchange="this.form.submit();" class="status-select" data-car-name="<?= htmlspecialchars($row['name']); ?>" data-current-status="<?= $row['status']; ?>">
                        <option value="active" <?= ($row['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="sold" <?= ($row['status'] == 'sold') ? 'selected' : ''; ?>>Sold</option>
                        <option value="inactive" <?= ($row['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                    <input type="hidden" name="update_status" value="1">
                </form>
             </td>
            <td><span style="<?= ($days_old > 100) ? 'color: #dc2626; font-weight: bold;' : ''; ?>"><?= $days_old; ?></span></td>
            <td><span class="badge badge-views">👀 <?= $row['view_count'] ?? 0; ?></span></td>
            <td><span class="badge badge-fav">❤️ <?= $fav_count; ?></span></td>
            <td class="actions-cell">
                <?php if($row['status'] != 'sold'): ?>
                <button class="btn-action btn-edit" onclick="openSoldModal(<?= $row['id']; ?>, '<?= htmlspecialchars($row['name']); ?>', <?= $row['price']; ?>)">✅ Mark as Sold</button>
                <?php endif; ?>
                <button class="btn-action btn-edit" onclick="openEditModal(<?= $row['id']; ?>, '<?= htmlspecialchars($row['name']); ?>', '<?= htmlspecialchars($row['model']); ?>', <?= $row['price']; ?>, <?= $row['year']; ?>, '<?= htmlspecialchars($row['description']); ?>', '<?= htmlspecialchars($row['fuel_type']); ?>')">✏️ Edit</button>
                <button class="btn-action btn-delete" onclick="openDeleteModal(<?= $row['id']; ?>, '<?= htmlspecialchars($row['name']); ?>')">🗑️ Delete</button>
                <button class="btn-action btn-history" onclick="viewPriceHistory(<?= $row['id']; ?>, '<?= htmlspecialchars($row['name']); ?>')">📊 History</button>
             </td>
         </tr>
        <?php endwhile; ?>
        </tbody>
        </table>
    </div>
    <div id="carsNoResults" class="no-results-message" style="display: none;">
        <i class="fas fa-search"></i>
        <p>No cars match your search criteria.</p>
    </div>
</div>
