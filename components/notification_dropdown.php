<div class="notification-container">
    <button class="notification-bell" id="notificationBell">
        🔔
        <?php if ($unread_count > 0): ?>
            <span class="notification-badge"><?= $unread_count; ?></span>
        <?php endif; ?>
    </button>
    <div class="notification-dropdown" id="notificationDropdown">
        <div class="notification-header">
            <h3>🔔 Notifications</h3>
            <?php if ($unread_count > 0): ?>
                <button class="mark-all-read" onclick="markAllRead()">Mark all as read</button>
            <?php endif; ?>
        </div>
        <div class="notification-list" id="notificationList">
            <?php if (count($notifications) > 0): ?>
                <?php foreach ($notifications as $notif): ?>
                    <div class="notification-item <?= !$notif['is_read'] ? 'unread' : ''; ?>" onclick="markAsRead(<?= $notif['id']; ?>, '<?= $notif['type']; ?>', this)">
                        <div class="notification-message"><?= htmlspecialchars($notif['message']); ?></div>
                        <div class="notification-time"><?= date('M d, H:i', strtotime($notif['date'])); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="notification-empty">
                    <div>🔔</div>
                    <p>No new notifications</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
