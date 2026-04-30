<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Add fuel_type column if it doesn't exist
$conn->query("ALTER TABLE cars ADD COLUMN IF NOT EXISTS fuel_type VARCHAR(50) DEFAULT 'Gasoline'");
// Add mileage, transmission, color columns if they don't exist
$conn->query("ALTER TABLE cars ADD COLUMN IF NOT EXISTS mileage INT UNSIGNED NULL DEFAULT NULL AFTER fuel_type");
$conn->query("ALTER TABLE cars ADD COLUMN IF NOT EXISTS transmission ENUM('Manual','Automatic','Semi-Automatic') NOT NULL DEFAULT 'Manual' AFTER mileage");
$conn->query("ALTER TABLE cars ADD COLUMN IF NOT EXISTS color VARCHAR(60) NULL DEFAULT NULL AFTER transmission");

// Add sold_date column for tracking when cars are sold
$conn->query("ALTER TABLE cars ADD COLUMN IF NOT EXISTS sold_date DATETIME DEFAULT NULL");

// Add is_active column to users if not exists
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1");

// Contract template settings table
$conn->query("CREATE TABLE IF NOT EXISTS contract_settings (
    setting_key   VARCHAR(80)  NOT NULL PRIMARY KEY,
    setting_value TEXT         NOT NULL
)");
// Seed defaults only if table is empty
$existing = $conn->query("SELECT COUNT(*) as n FROM contract_settings")->fetch_assoc();
if ((int)$existing['n'] === 0) {
    $defaults = [
        'seller_name'         => 'BML Cars - Automotive Dealership',
        'seller_address'      => '[Dealership Address]',
        'seller_phone'        => '[Contact Number]',
        'seller_email'        => '[Contact Email]',
        'payment_terms'       => 'Full payment upon delivery of the vehicle. Payment methods accepted: Bank Transfer, Cash, or Certified Check.',
        'section_condition'   => 'The vehicle is sold in "AS IS" condition with all faults and defects. The buyer acknowledges that they have inspected the vehicle and accepts its current condition. The seller makes no warranties, express or implied, regarding the vehicle\'s condition, performance, or fitness for any particular purpose.',
        'section_transfer'    => 'Upon full payment, the seller shall transfer ownership of the vehicle to the buyer. The buyer is responsible for all registration, licensing, and insurance costs associated with the vehicle after the sale.',
        'section_delivery'    => "Full payment of the purchase price\nCompletion of all necessary paperwork\nVerification of buyer's identification",
        'section_governing'   => 'This agreement shall be governed by and construed in accordance with the laws of the jurisdiction where the sale takes place.',
        'section_important'   => 'This is a legally binding document. By signing below, both parties acknowledge that they have read, understood, and agreed to all terms and conditions outlined in this agreement.',
        'footer_note'         => 'This contract is generated electronically and is legally binding. Keep a copy for your records.',
    ];
    $stmt = $conn->prepare("INSERT INTO contract_settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($defaults as $k => $v) { $stmt->bind_param("ss", $k, $v); $stmt->execute(); }
    $stmt->close();
}

// Delete individual image
if (isset($_GET['delete_image'])) {
    $image_id = (int)$_GET['delete_image'];
    $car_id = (int)$_GET['car_id'];
    
    // Get image filename
    $image = $conn->query("SELECT image FROM car_images WHERE id = $image_id")->fetch_assoc();
    if ($image) {
        // Delete file from server
        @unlink("uploads/" . $image['image']);
        // Delete from database
        $conn->query("DELETE FROM car_images WHERE id = $image_id");
        $_SESSION['success_message'] = "✅ Image deleted successfully!";
    }
    
    header("Location: admin_page.php?tab=cars&edit=" . $car_id);
    exit();
}

// Contract generation extracted to includes/generate_contract.php
require_once __DIR__ . '/includes/generate_contract.php';

// Dummy to satisfy old references — function now lives in the include above
if (false) { function generateContract($car, $customer_name, $customer_email, $customer_phone, $conn) {
    // Get car images
    $img_result = $conn->query("SELECT image FROM car_images WHERE car_id=" . $car['id'] . " LIMIT 1");
    $car_image = $img_result->fetch_assoc();
    $image_path = 'uploads/' . ($car_image['image'] ?? 'default.jpg');
    
    // Contract number (unique)
    $contract_number = 'BML-' . date('Y') . '-' . str_pad($car['id'], 5, '0', STR_PAD_LEFT);
    
    // Get last price change info
    $price_change = $conn->query("SELECT old_price, discount_percentage FROM price_history WHERE car_id=" . $car['id'] . " ORDER BY changed_at DESC LIMIT 1")->fetch_assoc();
    $original_price = $price_change['old_price'] ?? $car['price'];
    $discount_percent = $price_change['discount_percentage'] ?? 0;
    
    ob_start();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Vehicle Sale Contract - <?= htmlspecialchars($car['name']); ?></title>
        <style>
            body {
                font-family: 'Times New Roman', Times, serif;
                margin: 40px;
                line-height: 1.4;
                color: #000;
            }
            .contract-container {
                max-width: 800px;
                margin: 0 auto;
                border: 1px solid #ccc;
                padding: 30px;
                background: #fff;
            }
            .header {
                text-align: center;
                margin-bottom: 30px;
                border-bottom: 2px solid #000;
                padding-bottom: 15px;
            }
            .header h1 {
                margin: 0;
                font-size: 24px;
            }
            .header h2 {
                margin: 5px 0 0;
                font-size: 16px;
                font-weight: normal;
            }
            .contract-number {
                text-align: right;
                margin-bottom: 20px;
                font-size: 12px;
            }
            .date {
                text-align: right;
                margin-bottom: 20px;
            }
            .section {
                margin-bottom: 20px;
            }
            .section-title {
                font-weight: bold;
                font-size: 16px;
                margin-bottom: 10px;
                border-bottom: 1px solid #ccc;
                padding-bottom: 5px;
            }
            .vehicle-details {
                width: 100%;
                border-collapse: collapse;
                margin: 15px 0;
            }
            .vehicle-details td {
                padding: 8px;
                border-bottom: 1px solid #eee;
            }
            .vehicle-details td:first-child {
                font-weight: bold;
                width: 30%;
            }
            .price-breakdown {
                background: #f9f9f9;
                padding: 15px;
                margin: 15px 0;
            }
            .signature-line {
                display: flex;
                justify-content: space-between;
                margin-top: 40px;
                padding-top: 20px;
            }
            .signature {
                text-align: center;
                width: 45%;
            }
            .signature-line hr {
                margin: 10px 0;
            }
            .footer {
                margin-top: 40px;
                font-size: 11px;
                text-align: center;
                color: #666;
                border-top: 1px solid #ccc;
                padding-top: 15px;
            }
            .highlight {
                background: #ffffcc;
                padding: 10px;
                border-left: 4px solid #ff6600;
            }
            .car-image {
                text-align: center;
                margin: 15px 0;
            }
            .car-image img {
                max-width: 300px;
                border: 1px solid #ccc;
                padding: 5px;
            }
            @media print {
                body {
                    margin: 0;
                    padding: 0;
                }
                .contract-container {
                    border: none;
                    padding: 20px;
                }
            }
        </style>
    </head>
    <body>
        <div class="contract-container">
            <div class="contract-number">
                <strong>Contract No:</strong> <?= $contract_number; ?>
            </div>
            
            <div class="header">
                <h1>BML CARS</h1>
                <h2>Vehicle Sale and Purchase Agreement</h2>
            </div>
            
            <div class="date">
                Date: <?= date('F d, Y'); ?>
            </div>
            
            <div class="section">
                <div class="section-title">1. PARTIES TO THE AGREEMENT</div>
                <p><strong>SELLER:</strong> BML Cars - Automotive Dealership<br>
                Address: [Dealership Address]<br>
                Phone: [Contact Number]<br>
                Email: [Contact Email]</p>
                
                <p><strong>BUYER:</strong> <?= htmlspecialchars($customer_name); ?><br>
                <?php if($customer_email): ?>Email: <?= htmlspecialchars($customer_email); ?><br><?php endif; ?>
                <?php if($customer_phone): ?>Phone: <?= htmlspecialchars($customer_phone); ?><?php endif; ?></p>
            </div>
            
            <div class="section">
                <div class="section-title">2. VEHICLE INFORMATION</div>
                
                <?php if(file_exists($image_path)): ?>
                <div class="car-image">
                    <img src="<?= $image_path; ?>" alt="Vehicle Image">
                </div>
                <?php endif; ?>
                
                <table class="vehicle-details">
                    <tr><td>Make & Model:</td><td><strong><?= htmlspecialchars($car['name']); ?></strong></td></tr>
                    <tr><td>Model Year:</td><td><?= $car['year']; ?></td></tr>
                    <tr><td>Fuel Type:</td><td><?= htmlspecialchars($car['fuel_type']); ?></td></tr>
                    <tr><td>Vehicle Description:</td><td><?= nl2br(htmlspecialchars($car['description'])); ?></td></tr>
                    <tr><td>VIN/Chassis No.:</td><td><?= 'BML' . str_pad($car['id'], 8, '0', STR_PAD_LEFT); ?></td></tr>
                </table>
            </div>
            
            <div class="section">
                <div class="section-title">3. PRICE AND PAYMENT TERMS</div>
                
                <div class="price-breakdown">
                    <table class="vehicle-details">
                        <?php if($discount_percent > 0): ?>
                        <tr><td>Original Price:</td><td>€<?= number_format($original_price, 2, ',', '.'); ?></td></tr>
                        <tr><td>Discount Applied:</td><td style="color: #dc2626;">-<?= round($discount_percent); ?>% (€<?= number_format($original_price - $car['price'], 2, ',', '.'); ?>)</td></tr>
                        <?php endif; ?>
                        <tr><td><strong>Final Sale Price:</strong></td><td><strong style="font-size: 18px;">€<?= number_format($car['price'], 2, ',', '.'); ?></strong></td></tr>
                        <tr><td>VAT (if applicable):</td><td>Included in price</td></tr>
                    </table>
                </div>
                
                <p><strong>Payment Terms:</strong> Full payment upon delivery of the vehicle. Payment methods accepted: Bank Transfer, Cash, or Certified Check.</p>
            </div>
            
            <div class="section">
                <div class="section-title">4. CONDITION OF VEHICLE</div>
                <p>The vehicle is sold in "AS IS" condition with all faults and defects. The buyer acknowledges that they have inspected the vehicle and accepts its current condition. The seller makes no warranties, express or implied, regarding the vehicle's condition, performance, or fitness for any particular purpose.</p>
            </div>
            
            <div class="section">
                <div class="section-title">5. TRANSFER OF OWNERSHIP</div>
                <p>Upon full payment, the seller shall transfer ownership of the vehicle to the buyer. The buyer is responsible for all registration, licensing, and insurance costs associated with the vehicle after the sale.</p>
            </div>
            
            <div class="section">
                <div class="section-title">6. DELIVERY</div>
                <p>The vehicle shall be delivered to the buyer upon:</p>
                <ul>
                    <li>Full payment of the purchase price</li>
                    <li>Completion of all necessary paperwork</li>
                    <li>Verification of buyer's identification</li>
                </ul>
            </div>
            
            <div class="section">
                <div class="section-title">7. GOVERNING LAW</div>
                <p>This agreement shall be governed by and construed in accordance with the laws of the jurisdiction where the sale takes place.</p>
            </div>
            
            <div class="highlight">
                <strong>IMPORTANT:</strong> This is a legally binding document. By signing below, both parties acknowledge that they have read, understood, and agreed to all terms and conditions outlined in this agreement.
            </div>
            
            <div class="signature-line">
                <div class="signature">
                    <hr>
                    <strong>Seller's Signature</strong><br>
                    BML Cars Representative
                </div>
                <div class="signature">
                    <hr>
                    <strong>Buyer's Signature</strong><br>
                    <?= htmlspecialchars($customer_name); ?>
                </div>
            </div>
            
            <div class="footer">
                <p>This contract is generated electronically and is legally binding. Keep a copy for your records.</p>
                <p>BML Cars - Quality Pre-owned Vehicles | <?= date('Y'); ?></p>
            </div>
        </div>
    </body>
    </html>
    <?php
    $html = ob_get_clean();
    
    // Save as Word document
    $filename = "Contract_{$contract_number}_{$car['name']}.doc";
    header('Content-Type: application/msword');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $html;
    exit();
} }

/* UPDATE CAR STATUS */
if (isset($_POST['update_status'])) {
    $id = (int)$_POST['car_id'];
    $status = $conn->real_escape_string($_POST['status']);
    
    $car_info = $conn->query("SELECT name, status, sold_date FROM cars WHERE id=$id")->fetch_assoc();
    $old_status = $car_info['status'];
    
    if ($old_status == 'sold' && $status != 'sold') {
        $conn->query("UPDATE cars SET status='$status', sold_date = NULL WHERE id=$id");
        $_SESSION['success_message'] = "✅ Car status changed from 'Sold' to '" . ucfirst($status) . "'. Contract no longer valid.";
        header("Location: admin_page.php?tab=cars");
        exit();
    }
    elseif ($status == 'sold' && $old_status != 'sold') {
        $_SESSION['error_message'] = "❌ Please use the 'Mark as Sold' button to generate a contract when selling a car.";
        header("Location: admin_page.php?tab=cars");
        exit();
    }
    else {
        $conn->query("UPDATE cars SET status='$status' WHERE id=$id");
        $_SESSION['success_message'] = "✅ Car status updated to '" . ucfirst($status) . "' successfully!";
    }
    
    $conn->query("UPDATE admin_notifications SET is_read=1 WHERE car_id=$id AND notification_type='old_listing'");
    
    header("Location: admin_page.php?tab=cars");
    exit();
}

/* MARK AS SOLD WITH CONTRACT */
if (isset($_POST['mark_as_sold'])) {
    $id = (int)$_POST['car_id'];

    $car_info = $conn->query("SELECT status FROM cars WHERE id=$id")->fetch_assoc();

    if ($car_info && $car_info['status'] != 'sold') {
        $conn->query("UPDATE cars SET status='sold', sold_date = NOW() WHERE id=$id");
        $conn->query("UPDATE admin_notifications SET is_read=1 WHERE car_id=$id AND notification_type='old_listing'");

        // Store customer data in session so generate_contract.php can stream the file
        $_SESSION['pending_contract'] = [
            'car_id'         => $id,
            'customer_name'  => $_POST['customer_name'],
            'customer_email' => $_POST['customer_email'],
            'customer_phone' => $_POST['customer_phone'],
        ];

        $_SESSION['success_message'] = "✅ Car marked as sold! Contract will download automatically.";
        header("Location: admin_page.php?tab=cars&download_contract=1");
        exit();
    } else {
        $_SESSION['error_message'] = "❌ Car is already marked as sold.";
        header("Location: admin_page.php?tab=cars");
        exit();
    }
}

/* DELETE */
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Get all images to delete files
    $images = $conn->query("SELECT image FROM car_images WHERE car_id=$id");
    while($img = $images->fetch_assoc()) {
        @unlink("uploads/" . $img['image']);
    }
    
    $conn->query("DELETE FROM price_history WHERE car_id=$id");
    $conn->query("DELETE FROM car_images WHERE car_id=$id");
    $conn->query("DELETE FROM cars WHERE id=$id");
    
    $_SESSION['success_message'] = "✅ Car and all associated images deleted successfully!";
    header("Location: admin_page.php");
    exit();
}

/* REVERT PRICE CHANGE */
if (isset($_POST['revert_price'])) {
    $history_id = (int)$_POST['history_id'];
    $car_id = (int)$_POST['car_id'];
    
    $history = $conn->query("SELECT * FROM price_history WHERE id = $history_id")->fetch_assoc();
    
    if ($history) {
        $old_price = $history['old_price'];
        $current_price = $history['new_price'];
        $conn->query("UPDATE cars SET price = $old_price WHERE id = $car_id");
        
        $admin_name = $_SESSION['username'] ?? 'Admin';
        $discount_amount = $current_price - $old_price;
        $discount_percentage = ($old_price > 0) ? ($discount_amount / $old_price) * 100 : 0;
        
        $stmt = $conn->prepare("INSERT INTO price_history (car_id, old_price, new_price, discount_amount, discount_percentage, changed_by, change_type) VALUES (?, ?, ?, ?, ?, ?, 'revert')");
        $stmt->bind_param("idddds", $car_id, $current_price, $old_price, $discount_amount, $discount_percentage, $admin_name);
        $stmt->execute();
        $stmt->close();
        
        $_SESSION['success_message'] = "✅ Price successfully reverted to €" . number_format($old_price, 0, ',', '.');
    }
    
    header("Location: admin_page.php?tab=pricing");
    exit();
}

/* DELETE SINGLE PRICE HISTORY ENTRY */
if (isset($_GET['delete_history'])) {
    $history_id = (int)$_GET['delete_history'];
    $history = $conn->query("SELECT car_id FROM price_history WHERE id = $history_id")->fetch_assoc();
    $car_id = $history['car_id'];
    $conn->query("DELETE FROM price_history WHERE id = $history_id");
    $_SESSION['success_message'] = "✅ Price history entry deleted successfully.";
    header("Location: admin_page.php?tab=pricing");
    exit();
}

/* DELETE ALL PRICE HISTORY FOR A CAR */
if (isset($_GET['delete_all_history'])) {
    $car_id = (int)$_GET['delete_all_history'];
    $conn->query("DELETE FROM price_history WHERE car_id = $car_id");
    $_SESSION['success_message'] = "✅ All price history entries for this car have been deleted.";
    header("Location: admin_page.php?tab=pricing");
    exit();
}

/* BULK DELETE ALL DISCOUNT HISTORY */
if (isset($_POST['bulk_delete_history'])) {
    $selected_ids = $_POST['selected_history_ids'] ?? [];
    if (!empty($selected_ids)) {
        $ids = implode(',', array_map('intval', $selected_ids));
        $conn->query("DELETE FROM price_history WHERE id IN ($ids)");
        $_SESSION['success_message'] = "✅ " . count($selected_ids) . " price history entries deleted successfully.";
    } else {
        $_SESSION['error_message'] = "❌ No entries selected for deletion.";
    }
    header("Location: admin_page.php?tab=pricing");
    exit();
}

/* EXPORT TO EXCEL */
if (isset($_GET['export_excel'])) {
    $export_type = $_GET['export_type'] ?? 'cars';
    
    if ($export_type === 'cars') {
        $filename = "cars_export_" . date('Y-m-d') . ".xls";
        $cars = $conn->query("SELECT c.id, c.name, c.model, c.price, c.year, c.fuel_type, c.status, c.view_count, (SELECT COUNT(*) FROM favorites WHERE car_id = c.id) as favorites, c.created_at, c.sold_date FROM cars c ORDER BY c.id DESC");
        
        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=\"$filename\"");
        
        echo "ID\tName\tModel\tPrice\tYear\tFuel Type\tStatus\tViews\tFavorites\tCreated Date\tSold Date\n";
        while($car = $cars->fetch_assoc()) {
            echo $car['id'] . "\t" . $car['name'] . "\t" . $car['model'] . "\t€" . number_format($car['price'], 0, ',', '.') . "\t" . $car['year'] . "\t" . $car['fuel_type'] . "\t" . $car['status'] . "\t" . $car['view_count'] . "\t" . $car['favorites'] . "\t" . $car['created_at'] . "\t" . $car['sold_date'] . "\n";
        }
        exit();
    } 
    elseif ($export_type === 'price_history') {
        $filename = "price_history_export_" . date('Y-m-d') . ".xls";
        $history = $conn->query("SELECT ph.*, c.name as car_name FROM price_history ph JOIN cars c ON ph.car_id = c.id ORDER BY ph.changed_at DESC");
        
        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=\"$filename\"");
        
        echo "Car Name\tOld Price\tNew Price\tDiscount Amount\tDiscount %\tChange Type\tChanged By\tDate\n";
        while($row = $history->fetch_assoc()) {
            echo $row['car_name'] . "\t€" . number_format($row['old_price'], 0, ',', '.') . "\t€" . number_format($row['new_price'], 0, ',', '.') . "\t€" . number_format($row['discount_amount'], 0, ',', '.') . "\t" . round($row['discount_percentage']) . "%\t" . $row['change_type'] . "\t" . $row['changed_by'] . "\t" . $row['changed_at'] . "\n";
        }
        exit();
    }
    elseif ($export_type === 'dashboard_stats') {
        $filename = "dashboard_stats_" . date('Y-m-d') . ".xls";
        
        $total_cars = $conn->query("SELECT COUNT(*) as count FROM cars")->fetch_assoc()['count'];
        $total_views = $conn->query("SELECT SUM(view_count) as total FROM cars")->fetch_assoc()['total'] ?? 0;
        $total_favorites = $conn->query("SELECT COUNT(*) as total FROM favorites")->fetch_assoc()['total'] ?? 0;
        $total_discounts = $conn->query("SELECT SUM(discount_amount) as total FROM price_history WHERE discount_amount > 0")->fetch_assoc()['total'] ?? 0;
        $avg_discount = $conn->query("SELECT AVG(discount_percentage) as avg FROM price_history WHERE discount_percentage > 0")->fetch_assoc()['avg'] ?? 0;
        
        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=\"$filename\"");
        
        echo "Dashboard Statistics Export - " . date('Y-m-d H:i:s') . "\n\n";
        echo "Metric\tValue\n";
        echo "Total Cars\t$total_cars\nTotal Views\t$total_views\nTotal Favorites\t$total_favorites\nTotal Discounts Given\t€" . number_format($total_discounts, 0, ',', '.') . "\nAverage Discount Percentage\t" . round($avg_discount) . "%\n";
        
        echo "\n\nTop 10 Most Viewed Cars\nRank\tCar Name\tViews\n";
        $top_viewed = $conn->query("SELECT name, view_count FROM cars WHERE view_count > 0 ORDER BY view_count DESC LIMIT 10");
        $rank = 1;
        while($car = $top_viewed->fetch_assoc()) {
            echo "$rank\t{$car['name']}\t{$car['view_count']}\n";
            $rank++;
        }
        
        echo "\n\nTop 10 Most Favorited Cars\nRank\tCar Name\tFavorites\n";
        $top_fav = $conn->query("SELECT c.name, COUNT(f.id) as fav_count FROM cars c LEFT JOIN favorites f ON c.id = f.car_id GROUP BY c.id HAVING COUNT(f.id) > 0 ORDER BY fav_count DESC LIMIT 10");
        $rank = 1;
        while($car = $top_fav->fetch_assoc()) {
            echo "$rank\t{$car['name']}\t{$car['fav_count']}\n";
            $rank++;
        }
        exit();
    }
}

/* ADD CAR */
if (isset($_POST['add_car'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $model = $conn->real_escape_string($_POST['model']);
    $price = (float)$_POST['price'];
    $year = (int)$_POST['year'];
    $description = $conn->real_escape_string($_POST['description']);
    $fuel_type    = $conn->real_escape_string($_POST['fuel_type']    ?? 'Gasoline');
    $mileage      = isset($_POST['mileage']) && $_POST['mileage'] !== '' ? (int)$_POST['mileage'] : 'NULL';
    $transmission = $conn->real_escape_string($_POST['transmission'] ?? 'Manual');
    $color        = $conn->real_escape_string($_POST['color']        ?? '');
    $mileage_sql  = ($mileage === 'NULL') ? 'NULL' : "'$mileage'";

    $conn->query("INSERT INTO cars (name, model, price, year, description, fuel_type, mileage, transmission, color, view_count, favorite_count) VALUES ('$name','$model','$price','$year','$description','$fuel_type',$mileage_sql,'$transmission','$color',0,0)");
    $car_id = $conn->insert_id;

    if (!empty($_FILES['images']['name'][0])) {
        foreach ($_FILES['images']['name'] as $key => $img) {
            $tmp = $_FILES['images']['tmp_name'][$key];
            $newName = time() . "_" . rand(1000, 9999) . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $img);
            move_uploaded_file($tmp, "uploads/" . $newName);
            $conn->query("INSERT INTO car_images (car_id, image) VALUES ('$car_id','$newName')");
        }
    }

    $_SESSION['success_message'] = "✅ Car added successfully!";
    header("Location: admin_page.php");
    exit();
}

/* UPDATE CAR */
if (isset($_POST['update_car'])) {
    $id = (int)$_POST['car_id'];
    $name = $conn->real_escape_string($_POST['name']);
    $model = $conn->real_escape_string($_POST['model']);
    $new_price = (float)$_POST['price'];
    $year = (int)$_POST['year'];
    $description = $conn->real_escape_string($_POST['description']);
    $fuel_type    = $conn->real_escape_string($_POST['fuel_type']    ?? 'Gasoline');
    $mileage      = isset($_POST['mileage']) && $_POST['mileage'] !== '' ? (int)$_POST['mileage'] : null;
    $transmission = $conn->real_escape_string($_POST['transmission'] ?? 'Manual');
    $color        = $conn->real_escape_string($_POST['color']        ?? '');
    $mileage_sql  = ($mileage === null) ? 'NULL' : "'$mileage'";
    
    $current_car = $conn->query("SELECT price FROM cars WHERE id=$id")->fetch_assoc();
    $old_price = $current_car['price'];
    
    if ($new_price > $old_price) {
        $_SESSION['error_message'] = "❌ Price update failed. The new price (€" . number_format($new_price, 0, ',', '.') . ") cannot be higher than the old price (€" . number_format($old_price, 0, ',', '.') . "). Only price reductions or equal prices are allowed.";
        header("Location: admin_page.php?tab=cars&edit=" . $id . "&error=price_too_high");
        exit();
    }
    
    $conn->query("UPDATE cars SET name='$name', model='$model', price='$new_price', year='$year', description='$description', fuel_type='$fuel_type', mileage=$mileage_sql, transmission='$transmission', color='$color' WHERE id=$id");
    
    if ($old_price != $new_price) {
        $discount_amount = $old_price - $new_price;
        $discount_percentage = ($old_price > 0) ? ($discount_amount / $old_price) * 100 : 0;
        $admin_name = $_SESSION['username'] ?? 'Admin';
        
        $stmt = $conn->prepare("INSERT INTO price_history (car_id, old_price, new_price, discount_amount, discount_percentage, changed_by, change_type) VALUES (?, ?, ?, ?, ?, ?, 'discount')");
        $stmt->bind_param("idddds", $id, $old_price, $new_price, $discount_amount, $discount_percentage, $admin_name);
        $stmt->execute();
        $stmt->close();
    }

    // Add new images (don't delete existing ones)
    if (!empty($_FILES['images']['name'][0])) {
        foreach ($_FILES['images']['name'] as $key => $img) {
            if (!empty($img)) {
                $tmp = $_FILES['images']['tmp_name'][$key];
                $newName = time() . "_" . rand(1000, 9999) . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $img);
                move_uploaded_file($tmp, "uploads/" . $newName);
                $conn->query("INSERT INTO car_images (car_id, image) VALUES ($id, '$newName')");
            }
        }
    }

    $_SESSION['success_message'] = "✅ Car updated successfully!";
    header("Location: admin_page.php?tab=cars");
    exit();
}

/* ── USER MANAGEMENT ACTIONS ─────────────────────────────────── */

/* TOGGLE USER ACTIVE / INACTIVE */
if (isset($_POST['toggle_user_status'])) {
    $uid = (int)$_POST['user_id'];
    // Prevent deactivating yourself
    $target = $conn->query("SELECT email, is_active, role FROM users WHERE id=$uid")->fetch_assoc();
    if ($target && $target['email'] !== $_SESSION['email']) {
        $new_status = $target['is_active'] ? 0 : 1;
        $conn->query("UPDATE users SET is_active=$new_status WHERE id=$uid");
        $label = $new_status ? 'activated' : 'deactivated';
        $_SESSION['success_message'] = "✅ User {$label} successfully.";
    } else {
        $_SESSION['error_message'] = "❌ Cannot deactivate your own account.";
    }
    header("Location: admin_page.php?tab=users");
    exit();
}

/* SAVE USER EDIT */
if (isset($_POST['save_user'])) {
    $uid     = (int)$_POST['user_id'];
    $uname   = trim($_POST['user_name'] ?? '');
    $uemail  = trim($_POST['user_email'] ?? '');
    $urole   = in_array($_POST['user_role'] ?? '', ['user','admin']) ? $_POST['user_role'] : 'user';
    $upass   = $_POST['user_password'] ?? '';

    // Basic validation
    if ($uname === '' || $uemail === '' || !filter_var($uemail, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = "❌ Invalid name or email.";
        header("Location: admin_page.php?tab=users");
        exit();
    }
    // Check email uniqueness (excluding current user)
    $dup = $conn->query("SELECT id FROM users WHERE email='" . $conn->real_escape_string($uemail) . "' AND id<>$uid")->fetch_assoc();
    if ($dup) {
        $_SESSION['error_message'] = "❌ Email already in use by another account.";
        header("Location: admin_page.php?tab=users");
        exit();
    }

    $sname  = $conn->real_escape_string($uname);
    $semail = $conn->real_escape_string($uemail);

    if ($upass !== '') {
        $hashed = password_hash($upass, PASSWORD_DEFAULT);
        $conn->query("UPDATE users SET name='$sname', email='$semail', role='$urole', password='$hashed' WHERE id=$uid");
    } else {
        $conn->query("UPDATE users SET name='$sname', email='$semail', role='$urole' WHERE id=$uid");
    }
    // If admin just renamed/re-emailed their own account, sync the session
    if ($conn->query("SELECT email FROM users WHERE id=$uid")->fetch_assoc()['email'] === $_SESSION['email']
        || $semail === $_SESSION['email']) {
        $_SESSION['name']  = $uname;
        $_SESSION['email'] = $uemail;
    }
    $_SESSION['success_message'] = "✅ User updated successfully.";
    header("Location: admin_page.php?tab=users");
    exit();
}

/* IMPERSONATE USER */
if (isset($_POST['impersonate_user'])) {
    $uid = (int)$_POST['user_id'];
    $target = $conn->query("SELECT id, name, email, role, is_active FROM users WHERE id=$uid")->fetch_assoc();
    if ($target && $target['role'] !== 'admin' && $target['is_active']) {
        // Backup admin session
        $_SESSION['_admin_backup'] = [
            'name'  => $_SESSION['name'],
            'email' => $_SESSION['email'],
            'role'  => $_SESSION['role'],
        ];
        // Switch to the impersonated user
        $_SESSION['name']  = $target['name'];
        $_SESSION['email'] = $target['email'];
        $_SESSION['role']  = 'user';
        header("Location: user_page.php");
        exit();
    }
    $_SESSION['error_message'] = "❌ Cannot impersonate this account.";
    header("Location: admin_page.php?tab=users");
    exit();
}

/* LOAD FOR EDIT */
$editCar = null;
$car_images = [];
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $editCar = $conn->query("SELECT * FROM cars WHERE id=$id")->fetch_assoc();
    $images_query = $conn->query("SELECT * FROM car_images WHERE car_id=$id ORDER BY id ASC");
    while($img = $images_query->fetch_assoc()) {
        $car_images[] = $img;
    }
}

/* GET DASHBOARD DATA */
$total_cars = $conn->query("SELECT COUNT(*) as count FROM cars")->fetch_assoc()['count'];
$total_views = $conn->query("SELECT SUM(view_count) as total FROM cars")->fetch_assoc()['total'] ?? 0;
$total_fav_result = $conn->query("SELECT COUNT(*) as total FROM favorites");
$total_favorites = $total_fav_result->fetch_assoc()['total'] ?? 0;
$total_price_reductions = $conn->query("SELECT COUNT(*) as count FROM price_history WHERE change_type = 'discount' OR discount_amount > 0")->fetch_assoc()['count'] ?? 0;
$total_discount_amount = $conn->query("SELECT SUM(discount_amount) as total FROM price_history WHERE discount_amount > 0")->fetch_assoc()['total'] ?? 0;
$avg_discount = $conn->query("SELECT AVG(discount_percentage) as avg FROM price_history WHERE discount_percentage > 0")->fetch_assoc()['avg'] ?? 0;

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;
$total_history = $conn->query("SELECT COUNT(*) as total FROM price_history")->fetch_assoc()['total'];
$total_pages = ceil($total_history / $limit);
$all_price_history = $conn->query("SELECT ph.*, c.name as car_name FROM price_history ph JOIN cars c ON ph.car_id = c.id ORDER BY ph.changed_at DESC LIMIT $limit OFFSET $offset");

$top_viewed = $conn->query("SELECT id, name, view_count FROM cars WHERE view_count > 0 ORDER BY view_count DESC LIMIT 5");
$top_viewed_data = [];
while($row = $top_viewed->fetch_assoc()) { $top_viewed_data[] = $row; }

$top_favorited = $conn->query("SELECT c.id, c.name, COUNT(f.id) as favorite_count FROM cars c LEFT JOIN favorites f ON c.id = f.car_id GROUP BY c.id HAVING COUNT(f.id) > 0 ORDER BY favorite_count DESC LIMIT 5");
$top_favorited_data = [];
while($row = $top_favorited->fetch_assoc()) { $top_favorited_data[] = $row; }

$daily_views = $conn->query("SELECT DATE(viewed_at) as date, COUNT(*) as count FROM car_views WHERE viewed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY DATE(viewed_at) ORDER BY date ASC");
$daily_views_data = [];
while($row = $daily_views->fetch_assoc()) { $daily_views_data[] = $row; }

$old_cars = $conn->query("SELECT c.id, c.name, c.price, c.created_at, c.status, DATEDIFF(NOW(), c.created_at) as days_old FROM cars c WHERE c.status = 'active' AND DATEDIFF(NOW(), c.created_at) > 100 ORDER BY c.created_at ASC");
$old_cars_data = [];
while($row = $old_cars->fetch_assoc()) { $old_cars_data[] = $row; }

/* Users list for Users tab */
$users_list_query = $conn->query("
    SELECT u.id, u.name, u.email, u.role, u.is_active, u.created_at,
           COUNT(DISTINCT f.id) as fav_count
    FROM users u
    LEFT JOIN favorites f ON f.user_email = u.email
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$users_list = [];
while ($row = $users_list_query->fetch_assoc()) { $users_list[] = $row; }

$activeTab = $_GET['tab'] ?? 'dashboard';
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel - BML Cars</title>
<link rel="stylesheet" href="css/admin_page.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body data-daily-views='<?= json_encode($daily_views_data); ?>' data-top-viewed='<?= json_encode($top_viewed_data); ?>' data-top-favorited='<?= json_encode($top_favorited_data); ?>'>

<?php include __DIR__ . '/components/admin_navbar.php'; ?>

<div class="admin-box">

    <?php include __DIR__ . '/components/admin_alerts.php'; ?>
    <?php include __DIR__ . '/components/admin_tabs.php'; ?>

        <?php include __DIR__ . '/components/admin_tab_dashboard.php'; ?>



        <?php include __DIR__ . '/components/admin_tab_cars.php'; ?>



        <?php include __DIR__ . '/components/admin_tab_pricing.php'; ?>



        <?php include __DIR__ . '/components/admin_tab_users.php'; ?>



        <?php include __DIR__ . '/components/admin_tab_actions.php'; ?>


</div>

<?php include __DIR__ . '/components/admin_modals.php'; ?>

<?php if (isset($_GET['download_contract'])): ?>
<script>
    // Trigger contract download without blocking the page
    (function() {
        var a = document.createElement('a');
        a.href = 'generate_contract.php';
        a.style.display = 'none';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    })();
</script>
<?php endif; ?>

<script src="js/admin_page.js"></script>
</body>
</html>

