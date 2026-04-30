<!-- PRICE HISTORY TAB -->
<div id="pricing" class="tab-content <?= $activeTab === 'pricing' ? 'active' : ''; ?>">
    <div class="actions-container">
        <div class="section-header">
            <h2>💰 Price Change History</h2>
            <span class="action-badge"><?= $total_history; ?> total changes</span>
        </div>

        <div class="info-message">
            <p>📊 Track all price changes, discounts, and reversions. You can revert changes or delete history entries as needed.</p>
        </div>

        <div class="search-filter-container">
            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" id="historySearch" placeholder="Search by car name..." onkeyup="filterHistoryTable()">
            </div>
            <div class="filter-options">
                <select id="historyTypeFilter" onchange="filterHistoryTable()">
                    <option value="all">All Types</option>
                    <option value="discount">Discount</option>
                    <option value="revert">Revert</option>
                </select>
                <select id="historyDateFilter" onchange="filterHistoryTable()">
                    <option value="all">All Time</option>
                    <option value="today">Today</option>
                    <option value="week">Last 7 Days</option>
                    <option value="month">Last 30 Days</option>
                </select>
                <button class="btn-clear-filters" onclick="clearHistoryFilters()">
                    <i class="fas fa-times"></i> Clear Filters
                </button>
            </div>
        </div>

        <?php if($all_price_history->num_rows > 0): ?>
            <form method="POST" id="bulkDeleteForm" action="">
                <div class="bulk-actions-bar" id="bulkActionsBar" style="display: none;">
                    <div class="selection-info">
                        <span id="selectedCount">0</span> entries selected
                    </div>
                    <div class="bulk-buttons">
                        <button type="button" class="btn-bulk-delete" onclick="confirmBulkDelete()">
                            🗑️ Delete Selected
                        </button>
                    </div>
                </div>

                <table class="price-history-table" id="historyTable">
                    <thead>
                        <tr>
                            <th class="checkbox-column"><input type="checkbox" id="selectAll" onclick="toggleSelectAll(this)"></th>
                            <th>Car</th><th>Old Price</th><th>New Price</th><th>Discount</th><th>% Off</th><th>Type</th><th>Changed By</th><th>Date</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="historyTableBody">
                        <?php while($change = $all_price_history->fetch_assoc()): ?>
                            <?php $isRevert = ($change['change_type'] == 'revert'); ?>
                            <tr data-type="<?= $isRevert ? 'revert' : 'discount'; ?>" data-car-name="<?= strtolower(htmlspecialchars($change['car_name'])); ?>" data-date="<?= $change['changed_at']; ?>">
                                <td class="checkbox-column"><input type="checkbox" name="selected_history_ids[]" value="<?= $change['id']; ?>" class="history-checkbox" onclick="updateSelectionCount()"></td>
                                <td><strong><?= htmlspecialchars($change['car_name']); ?></strong></td>
                                <td class="old-price">€<?= number_format($change['old_price'], 0, ',', '.'); ?></td>
                                <td class="new-price">€<?= number_format($change['new_price'], 0, ',', '.'); ?></td>
                                <td><?php if($change['discount_amount'] > 0 && !$isRevert): ?><span class="discount-badge discount-positive">-€<?= number_format($change['discount_amount'], 0, ',', '.'); ?></span><?php elseif($isRevert): ?><span class="discount-badge revert-badge">↩️ Revert</span><?php else: ?>€0<?php endif; ?></td>
                                <td><?php if($change['discount_percentage'] > 0 && !$isRevert): ?><span class="discount-badge discount-positive">-<?= round($change['discount_percentage']); ?>%</span><?php elseif($isRevert): ?><span class="discount-badge revert-badge">↩️ Restored</span><?php else: ?>0%<?php endif; ?></td>
                                <td><?= $isRevert ? '<span class="badge badge-revert">Reverted</span>' : '<span class="badge badge-discount">Discount</span>'; ?></td>
                                <td><?= htmlspecialchars($change['changed_by']); ?></td>
                                <td><?= date('M d, Y H:i', strtotime($change['changed_at'])); ?></td>
                                <td class="actions-cell">
                                    <?php if(!$isRevert && $change['discount_amount'] > 0): ?>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('⚠️ Reverting will change the car price back to €<?= number_format($change['old_price'], 0, ',', '.'); ?>. Continue?');">
                                            <input type="hidden" name="history_id" value="<?= $change['id']; ?>">
                                            <input type="hidden" name="car_id" value="<?= $change['car_id']; ?>">
                                            <input type="hidden" name="revert_price" value="1">
                                            <button type="submit" class="btn-action btn-revert" title="Revert to old price">↩️ Revert</button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="?delete_history=<?= $change['id']; ?>&tab=pricing" class="btn-action btn-delete" onclick="return confirm('❌ Delete this history entry? This action cannot be undone.')" title="Delete entry">🗑️</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <input type="hidden" name="bulk_delete_history" value="1" id="bulkDeleteInput">
            </form>

            <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php if($page > 1): ?><a href="?tab=pricing&page=<?= $page - 1; ?>">← Previous</a><?php endif; ?>
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <?= $i == $page ? '<span class="active-page">'.$i.'</span>' : '<a href="?tab=pricing&page='.$i.'">'.$i.'</a>'; ?>
                    <?php endfor; ?>
                    <?php if($page < $total_pages): ?><a href="?tab=pricing&page=<?= $page + 1; ?>">Next →</a><?php endif; ?>
                </div>
            <?php endif; ?>

            <div id="historyNoResults" class="no-results-message" style="display: none;">
                <i class="fas fa-search"></i>
                <p>No price history entries match your search criteria.</p>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h3>No price changes recorded yet</h3>
                <p>When you update car prices, the history will appear here.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
