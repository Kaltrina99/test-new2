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

// Function to generate Word document contract
function generateContract($car, $customer_name, $customer_email, $customer_phone, $conn) {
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
}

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
    $status = 'sold';
    $customer_name = $conn->real_escape_string($_POST['customer_name']);
    $customer_email = $conn->real_escape_string($_POST['customer_email']);
    $customer_phone = $conn->real_escape_string($_POST['customer_phone']);
    
    $car_info = $conn->query("SELECT * FROM cars WHERE id=$id")->fetch_assoc();
    
    if ($car_info['status'] != 'sold') {
        $conn->query("UPDATE cars SET status='$status', sold_date = NOW() WHERE id=$id");
        generateContract($car_info, $customer_name, $customer_email, $customer_phone, $conn);
        $conn->query("UPDATE admin_notifications SET is_read=1 WHERE car_id=$id AND notification_type='old_listing'");
        $_SESSION['success_message'] = "✅ Car marked as sold! Contract generated and downloaded.";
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

$activeTab = $_GET['tab'] ?? 'dashboard';
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel - BML Cars</title>
<link rel="stylesheet" href="admin_page.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body data-daily-views='<?= json_encode($daily_views_data); ?>' data-top-viewed='<?= json_encode($top_viewed_data); ?>' data-top-favorited='<?= json_encode($top_favorited_data); ?>'>

<div class="navbar">
   <div class="nav-left">
        <img src="assets/logo.jpeg" alt="logo">
        <div class="brand">
            <strong>BML Cars</strong>
        </div>
    </div>
    <div>
        <a href="logout.php" style="text-decoration: none; color: white;">Logout</a>
    </div>
</div>

<div class="admin-box">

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

    <!-- Tab Navigation -->
    <div class="admin-tabs">
        <a href="admin_page.php?tab=dashboard" class="<?= $activeTab === 'dashboard' ? 'active' : ''; ?>">📊 Dashboard</a>
        <a href="admin_page.php?tab=cars" class="<?= $activeTab === 'cars' ? 'active' : ''; ?>">🚗 Manage Cars</a>
        <a href="admin_page.php?tab=pricing" class="<?= $activeTab === 'pricing' ? 'active' : ''; ?>">💰 Price History</a>
        <a href="admin_page.php?tab=actions" class="<?= $activeTab === 'actions' ? 'active' : ''; ?>">
            ⚡ Actions Needed
            <?php if(count($old_cars_data) > 0): ?>
                <span class="notification-badge"><?= count($old_cars_data); ?></span>
            <?php endif; ?>
        </a>
    </div>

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

</div>

<!-- ADD/EDIT CAR MODAL -->
<div id="carModal" class="modal-overlay">
    <div class="modal modal-large">
        <div class="modal-header">
            <h2 id="modalTitle">➕ Add New Car</h2>
            <button class="modal-close" onclick="closeCarModal()">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data" id="carForm" class="modal-form">
            <input type="hidden" name="car_id" id="carId" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label for="carName">Car Name</label>
                    <input type="text" name="name" id="carName" required>
                </div>
                <div class="form-group">
                    <label for="carModel">Model</label>
                    <input type="text" name="model" id="carModel" required>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="carPrice">Price (€)</label>
                        <input type="number" name="price" id="carPrice" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label for="carYear">Year</label>
                        <input type="number" name="year" id="carYear" required>
                    </div>
                    <div class="form-group">
                        <label for="carFuelType">Fuel Type</label>
                        <select name="fuel_type" id="carFuelType" required>
                            <option value="Gasoline">Gasoline</option>
                            <option value="Diesel">Diesel</option>
                            <option value="Electric">Electric</option>
                            <option value="Hybrid">Hybrid</option>
                            <option value="LPG">LPG</option>
                            <option value="CNG">CNG</option>
                        </select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label for="carMileage">Mileage (km)</label>
                        <input type="number" name="mileage" id="carMileage" min="0" placeholder="Optional">
                    </div>
                    <div class="form-group">
                        <label for="carTransmission">Transmission</label>
                        <select name="transmission" id="carTransmission">
                            <option value="Manual">Manual</option>
                            <option value="Automatic">Automatic</option>
                            <option value="Semi-Automatic">Semi-Automatic</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="carColor">Color</label>
                        <input type="text" name="color" id="carColor" placeholder="e.g. Pearl White">
                    </div>
                </div>
                <div class="form-group">
                    <label for="carDescription">Description</label>
                    <textarea name="description" id="carDescription"></textarea>
                </div>
                
                <!-- Current Images Display - Will be populated by JavaScript -->
                <div id="currentImagesContainer" style="margin-top: 20px; display: none;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600; color: #374151;">Current Images</label>
                    <div id="currentImagesList" style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px;"></div>
                </div>
                
                <div class="form-group">
                    <label for="carImages">Upload New Images</label>
                    <input type="file" name="images[]" id="carImages" multiple accept="image/*">
                    <small style="color: #6b7280; display: block; margin-top: 5px;">You can upload multiple images. Existing images will be preserved.</small>
                </div>
                
                <!-- Image Preview for new uploads -->
                <div id="imagePreviewContainer" style="margin-top: 15px; display: none;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600; color: #374151;">New Images Preview</label>
                    <div id="imagePreviewList" style="display: flex; flex-wrap: wrap; gap: 15px;"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeCarModal()">Cancel</button>
                <button type="submit" name="add_car" id="submitBtn" class="btn-modal btn-modal-primary">➕ Add Car</button>
            </div>
        </form>
    </div>
</div>

<div id="soldModal" class="modal-overlay">
    <div class="modal sold-modal">
        <div class="modal-header">
            <h2>✅ Mark as Sold & Generate Contract</h2>
            <button class="modal-close" onclick="closeSoldModal()">&times;</button>
        </div>
        <form method="POST" id="soldForm" onsubmit="return confirmSoldWithContract();">
            <input type="hidden" name="car_id" id="soldCarId" value="">
            <input type="hidden" name="mark_as_sold" value="1">
            <div class="modal-body">
                <p><strong id="soldCarName"></strong> - Price: <strong id="soldCarPrice"></strong></p>
                <div class="form-group">
                    <label for="customerName">Customer Name *</label>
                    <input type="text" name="customer_name" id="customerName" required>
                </div>
                <div class="form-group">
                    <label for="customerEmail">Customer Email</label>
                    <input type="email" name="customer_email" id="customerEmail">
                </div>
                <div class="form-group">
                    <label for="customerPhone">Customer Phone *</label>
                    <input type="text" name="customer_phone" id="customerPhone" required>
                </div>
                <div class="info-message">
                    <p>📄 A Word document contract will be generated and downloaded automatically.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeSoldModal()">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-primary">✅ Confirm Sale & Generate Contract</button>
            </div>
        </form>
    </div>
</div>

<div id="priceHistoryModal" class="modal-overlay">
    <div class="modal modal-large">
        <div class="modal-header">
            <h2 id="priceHistoryTitle">💰 Price History</h2>
            <button class="modal-close" onclick="closePriceHistoryModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="priceHistoryContent"></div>
            <div style="margin-top: 20px; text-align: center;">
                <a href="#" id="deleteAllHistoryLink" class="btn-action btn-delete" style="display: none;" onclick="return confirm('⚠️ Delete ALL price history for this car? This action cannot be undone.');">🗑️ Delete All History for This Car</a>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-modal btn-modal-secondary" onclick="closePriceHistoryModal()">Close</button>
        </div>
    </div>
</div>

<div id="deleteModal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h2>⚠️ Delete Car</h2>
            <button class="modal-close" onclick="closeDeleteModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete <strong id="deletCarName"></strong>?<br><br><strong style="color: #dc2626;">This action cannot be undone.</strong></p>
        </div>
        <div class="modal-footer">
            <button class="btn-modal btn-modal-secondary" onclick="closeDeleteModal()">❌ Cancel</button>
            <a id="deleteLink" href="#" class="btn-modal btn-modal-danger">🗑️ Delete Permanently</a>
        </div>
    </div>
</div>

<div id="confirmBulkDeleteModal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h2>⚠️ Confirm Bulk Delete</h2>
            <button class="modal-close" onclick="closeConfirmBulkDeleteModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete <strong id="bulkDeleteCount"></strong> price history entries?<br><br><strong style="color: #dc2626;">This action cannot be undone.</strong></p>
        </div>
        <div class="modal-footer">
            <button class="btn-modal btn-modal-secondary" onclick="closeConfirmBulkDeleteModal()">❌ Cancel</button>
            <button class="btn-modal btn-modal-danger" onclick="submitBulkDelete()">🗑️ Delete Permanently</button>
        </div>
    </div>
</div>

<script src="admin_page.js"></script>
</body>
</html>