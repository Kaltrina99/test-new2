<?php
session_start();
require_once 'config.php';

// Admin-only, no public link exists to this page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// ── Save ──────────────────────────────────────────────────────────────────
$saved = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_template'])) {
    $fields = [
        'seller_name', 'seller_address', 'seller_phone', 'seller_email',
        'payment_terms', 'section_condition', 'section_transfer',
        'section_delivery', 'section_governing', 'section_important', 'footer_note',
    ];
    $stmt = $conn->prepare(
        "INSERT INTO contract_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    );
    foreach ($fields as $f) {
        $val = $_POST[$f] ?? '';
        $stmt->bind_param("ss", $f, $val);
        $stmt->execute();
    }
    $stmt->close();
    $saved = true;
}

// ── Load current values ───────────────────────────────────────────────────
$settings = [];
$res = $conn->query("SELECT setting_key, setting_value FROM contract_settings");
while ($row = $res->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
function cs($key, $settings) {
    return htmlspecialchars($settings[$key] ?? '');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Contract Template Editor</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Sora:wght@700;800&display=swap" rel="stylesheet">
<style>
:root {
    --bg: #f7fafc;
    --surface: #fff;
    --line: #dbe7f4;
    --text: #10233f;
    --muted: #5c748f;
    --primary: #1478ff;
}
* { margin:0; padding:0; box-sizing:border-box; }
body {
    font-family: 'Space Grotesk', sans-serif;
    background:
        radial-gradient(720px circle at 0% -20%, rgba(20,120,255,.10), transparent 55%),
        radial-gradient(840px circle at 100% 0%, rgba(0,169,214,.10), transparent 58%),
        linear-gradient(180deg, #f7fbff 0%, #f1f7ff 42%, #f8fbff 100%);
    color: var(--text);
    min-height: 100vh;
    padding: 40px 24px 80px;
}

.page-header {
    max-width: 860px;
    margin: 0 auto 32px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}
.page-title {
    font-family: 'Sora', sans-serif;
    font-size: 1.6rem;
    font-weight: 800;
    color: #0d2647;
}
.page-subtitle { color: var(--muted); font-size: 0.86rem; margin-top: 4px; }
.btn-back {
    text-decoration: none;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 9px 16px;
    font-size: 0.84rem;
    font-weight: 700;
    color: #31567f;
    background: #fff;
    transition: .15s ease;
}
.btn-back:hover { border-color: #8ab8ee; background: #f3f9ff; }

.card {
    max-width: 860px;
    margin: 0 auto 22px;
    background: var(--surface);
    border-radius: 18px;
    border: 1px solid var(--line);
    box-shadow: 0 8px 24px rgba(16,35,63,.07);
    padding: 28px 32px;
}
.card-title {
    font-family: 'Sora', sans-serif;
    font-size: 0.95rem;
    font-weight: 800;
    color: #1a4070;
    text-transform: uppercase;
    letter-spacing: .06em;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid var(--line);
}
.field-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
@media (max-width:600px) { .field-grid { grid-template-columns: 1fr; } }

.field { display: flex; flex-direction: column; gap: 6px; }
.field.full { grid-column: 1 / -1; }
label {
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: .05em;
}
input[type="text"], textarea {
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 10px 14px;
    font-family: inherit;
    font-size: 0.9rem;
    color: var(--text);
    background: #f8fbff;
    transition: .2s ease;
    outline: none;
    resize: vertical;
}
input[type="text"]:focus, textarea:focus {
    border-color: rgba(20,120,255,.5);
    box-shadow: 0 0 0 3px rgba(20,120,255,.1);
    background: #fff;
}
textarea { min-height: 90px; }
textarea.tall { min-height: 130px; }

.hint {
    font-size: 0.74rem;
    color: #8ba5c2;
    margin-top: 2px;
}

.actions-bar {
    max-width: 860px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    gap: 14px;
}
.btn-save {
    background: linear-gradient(135deg, #1478ff, #00a9d6);
    color: #fff;
    border: 0;
    border-radius: 12px;
    padding: 12px 28px;
    font-size: 0.92rem;
    font-weight: 800;
    font-family: inherit;
    cursor: pointer;
    box-shadow: 0 8px 18px rgba(20,120,255,.28);
    transition: .2s ease;
}
.btn-save:hover { transform: translateY(-1px); box-shadow: 0 12px 24px rgba(20,120,255,.36); }

.toast {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #eafbf2;
    border: 1px solid #b7e6cf;
    color: #1a6b47;
    border-radius: 10px;
    padding: 10px 16px;
    font-size: 0.86rem;
    font-weight: 700;
    opacity: 0;
    transition: opacity .4s ease;
}
.toast.show { opacity: 1; }

.preview-btn {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 10px 18px;
    font-size: 0.84rem;
    font-weight: 700;
    font-family: inherit;
    color: #355a84;
    cursor: pointer;
    transition: .15s ease;
    margin-left: auto;
}
.preview-btn:hover { border-color: #8ab8ee; background: #f3f9ff; }
</style>
</head>
<body>

<div class="page-header">
    <div>
        <div class="page-title">📄 Contract Template Editor</div>
        <div class="page-subtitle">Changes apply to all future contracts. This page is not linked anywhere.</div>
    </div>
    <a href="admin_page.php" class="btn-back">← Back to Admin</a>
</div>

<form method="POST">
    <input type="hidden" name="save_template" value="1">

    <!-- SELLER INFO -->
    <div class="card">
        <div class="card-title">Seller Information</div>
        <div class="field-grid">
            <div class="field">
                <label>Company Name</label>
                <input type="text" name="seller_name" value="<?= cs('seller_name', $settings); ?>">
            </div>
            <div class="field">
                <label>Address</label>
                <input type="text" name="seller_address" value="<?= cs('seller_address', $settings); ?>">
            </div>
            <div class="field">
                <label>Phone</label>
                <input type="text" name="seller_phone" value="<?= cs('seller_phone', $settings); ?>">
            </div>
            <div class="field">
                <label>Email</label>
                <input type="text" name="seller_email" value="<?= cs('seller_email', $settings); ?>">
            </div>
        </div>
    </div>

    <!-- CONTRACT SECTIONS -->
    <div class="card">
        <div class="card-title">Contract Sections</div>
        <div class="field-grid">
            <div class="field full">
                <label>Payment Terms</label>
                <textarea name="payment_terms" class="tall"><?= cs('payment_terms', $settings); ?></textarea>
            </div>
            <div class="field full">
                <label>4. Condition of Vehicle</label>
                <textarea name="section_condition" class="tall"><?= cs('section_condition', $settings); ?></textarea>
            </div>
            <div class="field full">
                <label>5. Transfer of Ownership</label>
                <textarea name="section_transfer" class="tall"><?= cs('section_transfer', $settings); ?></textarea>
            </div>
            <div class="field full">
                <label>6. Delivery (one item per line → becomes bullet list)</label>
                <textarea name="section_delivery"><?= cs('section_delivery', $settings); ?></textarea>
                <span class="hint">Each line will be rendered as a separate bullet point in the contract.</span>
            </div>
            <div class="field full">
                <label>7. Governing Law</label>
                <textarea name="section_governing"><?= cs('section_governing', $settings); ?></textarea>
            </div>
        </div>
    </div>

    <!-- NOTICE & FOOTER -->
    <div class="card">
        <div class="card-title">Notice &amp; Footer</div>
        <div class="field-grid">
            <div class="field full">
                <label>⚠ Important Notice (shown before signatures)</label>
                <textarea name="section_important"><?= cs('section_important', $settings); ?></textarea>
            </div>
            <div class="field full">
                <label>Footer Note</label>
                <textarea name="footer_note"><?= cs('footer_note', $settings); ?></textarea>
            </div>
        </div>
    </div>

    <!-- SAVE -->
    <div class="actions-bar">
        <button type="submit" class="btn-save">💾 Save Template</button>
        <?php if ($saved): ?>
            <span class="toast show" id="savedToast">✅ Template saved successfully!</span>
        <?php else: ?>
            <span class="toast" id="savedToast"></span>
        <?php endif; ?>
    </div>
</form>

</body>
</html>
