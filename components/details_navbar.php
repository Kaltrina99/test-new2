<div class="navbar">
    <div class="nav-left">
        <div class="nav-logo-wrap">
            <img src="assets/logo.jpeg" alt="BML">
        </div>
        <span class="nav-brand">BML Cars</span>
    </div>

    <div class="nav-right">
        <?php if ($user_email): ?>
            <?php include __DIR__ . '/notification_dropdown.php'; ?>
            <a href="user_page.php" class="nav-auth-link">← Back to Listings</a>
            <a href="logout.php" class="nav-auth-link">🚪 Logout</a>
        <?php else: ?>
            <a href="index.php" class="nav-auth-link">🔐 Login</a>
        <?php endif; ?>
    </div>
</div>
