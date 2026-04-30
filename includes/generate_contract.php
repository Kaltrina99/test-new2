<?php
/**
 * Contract generation component.
 * Provides generateContract($car, $customer_name, $customer_email, $customer_phone, $conn)
 * Call this function to stream a Word-format contract to the browser.
 */
function generateContract($car, $customer_name, $customer_email, $customer_phone, $conn) {
    // Load contract settings from DB (fall back to hardcoded defaults if table missing)
    $s = [];
    try {
        $res = $conn->query("SELECT setting_key, setting_value FROM contract_settings");
        if ($res) { while ($row = $res->fetch_assoc()) { $s[$row['setting_key']] = $row['setting_value']; } }
    } catch (Exception $e) {}
    $t = [
        'seller_name'       => $s['seller_name']       ?? 'BML Cars - Automotive Dealership',
        'seller_address'    => $s['seller_address']     ?? '[Dealership Address]',
        'seller_phone'      => $s['seller_phone']       ?? '[Contact Number]',
        'seller_email'      => $s['seller_email']       ?? '[Contact Email]',
        'payment_terms'     => $s['payment_terms']      ?? 'Full payment upon delivery of the vehicle.',
        'condition'         => $s['section_condition']  ?? 'The vehicle is sold in "AS IS" condition.',
        'transfer'          => $s['section_transfer']   ?? 'Upon full payment, the seller shall transfer ownership of the vehicle to the buyer.',
        'delivery'          => $s['section_delivery']   ?? "Full payment of the purchase price\nCompletion of all necessary paperwork\nVerification of buyer's identification",
        'governing'         => $s['section_governing']  ?? 'This agreement shall be governed by the laws of the jurisdiction where the sale takes place.',
        'important'         => $s['section_important']  ?? 'This is a legally binding document.',
        'footer_note'       => $s['footer_note']        ?? 'This contract is generated electronically and is legally binding.',
    ];
    // Convert delivery newlines to <li> items
    $delivery_items = array_filter(array_map('trim', explode("\n", $t['delivery'])));

    // Get car images
    $img_result = $conn->query("SELECT image FROM car_images WHERE car_id=" . (int)$car['id'] . " LIMIT 1");
    $car_image = $img_result->fetch_assoc();
    $image_path = 'uploads/' . ($car_image['image'] ?? 'default.jpg');

    // Contract number (unique)
    $contract_number = 'BML-' . date('Y') . '-' . str_pad($car['id'], 5, '0', STR_PAD_LEFT);

    // Get last price change info
    $price_change = $conn->query(
        "SELECT old_price, discount_percentage FROM price_history WHERE car_id=" . (int)$car['id'] . " ORDER BY changed_at DESC LIMIT 1"
    )->fetch_assoc();
    $original_price   = $price_change['old_price'] ?? $car['price'];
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
            .header h1 { margin: 0; font-size: 24px; }
            .header h2 { margin: 5px 0 0; font-size: 16px; font-weight: normal; }
            .contract-number { text-align: right; margin-bottom: 20px; font-size: 12px; }
            .date { text-align: right; margin-bottom: 20px; }
            .section { margin-bottom: 20px; }
            .section-title {
                font-weight: bold;
                font-size: 16px;
                margin-bottom: 10px;
                border-bottom: 1px solid #ccc;
                padding-bottom: 5px;
            }
            .vehicle-details { width: 100%; border-collapse: collapse; margin: 15px 0; }
            .vehicle-details td { padding: 8px; border-bottom: 1px solid #eee; }
            .vehicle-details td:first-child { font-weight: bold; width: 30%; }
            .price-breakdown { background: #f9f9f9; padding: 15px; margin: 15px 0; }
            .signature-line {
                display: flex;
                justify-content: space-between;
                margin-top: 40px;
                padding-top: 20px;
            }
            .signature { text-align: center; width: 45%; }
            .signature-line hr { margin: 10px 0; }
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
            .car-image { text-align: center; margin: 15px 0; }
            .car-image img { max-width: 300px; border: 1px solid #ccc; padding: 5px; }
            @media print {
                body { margin: 0; padding: 0; }
                .contract-container { border: none; padding: 20px; }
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

            <div class="date">Date: <?= date('F d, Y'); ?></div>

            <div class="section">
                <div class="section-title">1. PARTIES TO THE AGREEMENT</div>
                <p><strong>SELLER:</strong> <?= htmlspecialchars($t['seller_name']); ?><br>
                Address: <?= htmlspecialchars($t['seller_address']); ?><br>
                Phone: <?= htmlspecialchars($t['seller_phone']); ?><br>
                Email: <?= htmlspecialchars($t['seller_email']); ?></p>

                <p><strong>BUYER:</strong> <?= htmlspecialchars($customer_name); ?><br>
                <?php if ($customer_email): ?>Email: <?= htmlspecialchars($customer_email); ?><br><?php endif; ?>
                <?php if ($customer_phone): ?>Phone: <?= htmlspecialchars($customer_phone); ?><?php endif; ?></p>
            </div>

            <div class="section">
                <div class="section-title">2. VEHICLE INFORMATION</div>
                <?php if (file_exists($image_path)): ?>
                <div class="car-image">
                    <img src="<?= htmlspecialchars($image_path); ?>" alt="Vehicle Image">
                </div>
                <?php endif; ?>
                <table class="vehicle-details">
                    <tr><td>Make & Model:</td><td><strong><?= htmlspecialchars($car['name']); ?></strong></td></tr>
                    <tr><td>Model Year:</td><td><?= (int)$car['year']; ?></td></tr>
                    <tr><td>Fuel Type:</td><td><?= htmlspecialchars($car['fuel_type']); ?></td></tr>
                    <tr><td>Vehicle Description:</td><td><?= nl2br(htmlspecialchars($car['description'])); ?></td></tr>
                    <tr><td>VIN/Chassis No.:</td><td><?= 'BML' . str_pad($car['id'], 8, '0', STR_PAD_LEFT); ?></td></tr>
                </table>
            </div>

            <div class="section">
                <div class="section-title">3. PRICE AND PAYMENT TERMS</div>
                <div class="price-breakdown">
                    <table class="vehicle-details">
                        <?php if ($discount_percent > 0): ?>
                        <tr><td>Original Price:</td><td>€<?= number_format($original_price, 2, ',', '.'); ?></td></tr>
                        <tr><td>Discount Applied:</td><td style="color: #dc2626;">-<?= round($discount_percent); ?>% (€<?= number_format($original_price - $car['price'], 2, ',', '.'); ?>)</td></tr>
                        <?php endif; ?>
                        <tr><td><strong>Final Sale Price:</strong></td><td><strong style="font-size: 18px;">€<?= number_format($car['price'], 2, ',', '.'); ?></strong></td></tr>
                        <tr><td>VAT (if applicable):</td><td>Included in price</td></tr>
                    </table>
                </div>
                <p><strong>Payment Terms:</strong> <?= htmlspecialchars($t['payment_terms']); ?></p>
            </div>

            <div class="section">
                <div class="section-title">4. CONDITION OF VEHICLE</div>
                <p><?= nl2br(htmlspecialchars($t['condition'])); ?></p>
            </div>

            <div class="section">
                <div class="section-title">5. TRANSFER OF OWNERSHIP</div>
                <p><?= nl2br(htmlspecialchars($t['transfer'])); ?></p>
            </div>

            <div class="section">
                <div class="section-title">6. DELIVERY</div>
                <p>The vehicle shall be delivered to the buyer upon:</p>
                <ul>
                    <?php foreach ($delivery_items as $item): ?>
                    <li><?= htmlspecialchars($item); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="section">
                <div class="section-title">7. GOVERNING LAW</div>
                <p><?= nl2br(htmlspecialchars($t['governing'])); ?></p>
            </div>

            <div class="highlight">
                <strong>IMPORTANT:</strong> <?= nl2br(htmlspecialchars($t['important'])); ?>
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
                <p><?= htmlspecialchars($t['footer_note']); ?></p>
                <p>BML Cars - Quality Pre-owned Vehicles | <?= date('Y'); ?></p>
            </div>
        </div>
    </body>
    </html>
    <?php
    $html = ob_get_clean();

    $filename = 'Contract_' . $contract_number . '_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $car['name']) . '.doc';
    header('Content-Type: application/msword');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $html;
    exit();
}
