<?php

function get_favorite_car_ids(mysqli $conn, ?string $user_email): array
{
    if (!$user_email) {
        return [];
    }

    $fav_ids = [];
    $email_esc = $conn->real_escape_string($user_email);
    $res = $conn->query("SELECT car_id FROM favorites WHERE user_email='" . $email_esc . "'");

    while ($res && ($f = $res->fetch_assoc())) {
        $fav_ids[] = (int)$f['car_id'];
    }

    return $fav_ids;
}

function build_user_notifications(mysqli $conn, ?string $user_email, array $fav_ids): array
{
    $notifications = [];
    $unread_count = 0;

    if (!$user_email || empty($fav_ids)) {
        return [$notifications, $unread_count];
    }

    $fav_ids = array_map('intval', $fav_ids);
    $fav_ids_str = implode(',', $fav_ids);
    $email_esc = $conn->real_escape_string($user_email);

    $discount_check = $conn->query(
        "SELECT DISTINCT c.id, c.name,
                ph.old_price, ph.new_price, ph.changed_at,
                ROUND(((ph.old_price - ph.new_price) / ph.old_price) * 100) as discount_percentage
         FROM price_history ph
         JOIN cars c ON ph.car_id = c.id
         WHERE ph.car_id IN ($fav_ids_str)
         AND ph.new_price < ph.old_price
         AND (c.status IS NULL OR c.status = 'active')
         AND ph.changed_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
         ORDER BY ph.changed_at DESC"
    );

    while ($discount_check && ($notif = $discount_check->fetch_assoc())) {
        $car_id = (int)$notif['id'];
        $seen_check = $conn->query(
            "SELECT 1 FROM user_notifications
             WHERE user_email='$email_esc'
             AND car_id='$car_id'
             AND notification_type='discount'
             AND is_read=1
             LIMIT 1"
        );
        $is_read = $seen_check && $seen_check->num_rows > 0;

        $notifications[] = [
            'id' => $car_id,
            'name' => $notif['name'],
            'type' => 'discount',
            'message' => "🎉 {$notif['name']} is now {$notif['discount_percentage']}% off!",
            'old_price' => $notif['old_price'],
            'new_price' => $notif['new_price'],
            'date' => $notif['changed_at'],
            'is_read' => $is_read
        ];

        if (!$is_read) {
            $unread_count++;
        }
    }

    $sold_check = $conn->query(
        "SELECT id, name, updated_at
         FROM cars
         WHERE id IN ($fav_ids_str)
         AND status = 'sold'
         AND updated_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
         ORDER BY updated_at DESC"
    );

    while ($sold_check && ($notif = $sold_check->fetch_assoc())) {
        $car_id = (int)$notif['id'];
        $seen_check = $conn->query(
            "SELECT 1 FROM user_notifications
             WHERE user_email='$email_esc'
             AND car_id='$car_id'
             AND notification_type='sold'
             AND is_read=1
             LIMIT 1"
        );
        $is_read = $seen_check && $seen_check->num_rows > 0;

        $notifications[] = [
            'id' => $car_id,
            'name' => $notif['name'],
            'type' => 'sold',
            'message' => "🔴 {$notif['name']} has been sold! Check out other similar cars.",
            'date' => $notif['updated_at'],
            'is_read' => $is_read
        ];

        if (!$is_read) {
            $unread_count++;
        }
    }

    return [$notifications, $unread_count];
}

function handle_notification_actions(mysqli $conn, ?string $user_email, array $notifications): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }

    if (!isset($_POST['mark_read']) && !isset($_POST['mark_all_read'])) {
        return false;
    }

    header('Content-Type: application/json');

    if (!$user_email) {
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit();
    }

    if (isset($_POST['mark_read'])) {
        $car_id = (int)($_POST['car_id'] ?? 0);
        $type = $_POST['type'] ?? '';

        if (!in_array($type, ['discount', 'sold', 'general'], true) || $car_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid data']);
            exit();
        }

        $stmt = $conn->prepare(
            "INSERT INTO user_notifications (user_email, car_id, notification_type, is_read, read_at)
             VALUES (?, ?, ?, 1, NOW())
             ON DUPLICATE KEY UPDATE is_read=1, read_at=NOW()"
        );
        $stmt->bind_param('sis', $user_email, $car_id, $type);
        $ok = $stmt->execute();
        $stmt->close();

        echo json_encode(['success' => (bool)$ok]);
        exit();
    }

    // mark_all_read
    $ok_all = true;
    foreach ($notifications as $notif) {
        $car_id = (int)$notif['id'];
        $type = $notif['type'];

        if ($car_id <= 0 || !in_array($type, ['discount', 'sold', 'general'], true)) {
            continue;
        }

        $stmt = $conn->prepare(
            "INSERT INTO user_notifications (user_email, car_id, notification_type, is_read, read_at)
             VALUES (?, ?, ?, 1, NOW())
             ON DUPLICATE KEY UPDATE is_read=1, read_at=NOW()"
        );
        $stmt->bind_param('sis', $user_email, $car_id, $type);
        $exec_ok = $stmt->execute();
        $stmt->close();

        if (!$exec_ok) {
            $ok_all = false;
        }
    }

    echo json_encode(['success' => $ok_all]);
    exit();
}
