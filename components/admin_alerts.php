<!-- Display Alert Messages -->
<?php if (isset($_SESSION['error_message'])): ?>
    <div class="alert-error" onclick="this.style.display='none'">
        <?php echo htmlspecialchars($_SESSION['error_message']); ?>
    </div>
    <?php unset($_SESSION['error_message']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert-success" onclick="this.style.display='none'">
        <?php echo htmlspecialchars($_SESSION['success_message']); ?>
    </div>
    <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>
