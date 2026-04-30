<!-- Tab Navigation -->
<div class="admin-tabs">
    <a href="admin_page.php?tab=dashboard" class="<?= $activeTab === 'dashboard' ? 'active' : ''; ?>">📊 Dashboard</a>
    <a href="admin_page.php?tab=cars" class="<?= $activeTab === 'cars' ? 'active' : ''; ?>">🚗 Manage Cars</a>
    <a href="admin_page.php?tab=pricing" class="<?= $activeTab === 'pricing' ? 'active' : ''; ?>">💰 Price History</a>
    <a href="admin_page.php?tab=users" class="<?= $activeTab === 'users' ? 'active' : ''; ?>">👥 Users</a>
    <a href="admin_page.php?tab=actions" class="<?= $activeTab === 'actions' ? 'active' : ''; ?>">
        ⚡ Actions Needed
        <?php if(count($old_cars_data) > 0): ?>
            <span class="notification-badge"><?= count($old_cars_data); ?></span>
        <?php endif; ?>
    </a>
</div>
