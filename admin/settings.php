<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
require_once '../includes/layout.php';

$db = getDB();

// Load all settings
$stmt = $db->query("SELECT setting_key, setting_value FROM settings");
$settings = [];
while ($row = $stmt->fetch()) $settings[$row['setting_key']] = $row['setting_value'];

// Handle save
$saved = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $keys = ['pharmacy_name','pharmacy_address','pharmacy_phone','pharmacy_phone2','pharmacy_owner','currency_symbol','invoice_prefix','tax_percent','footer_text','low_stock_alert'];
    foreach ($keys as $key) {
        $val = trim($_POST[$key] ?? '');
        $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?")->execute([$key, $val, $val]);
        $settings[$key] = $val;
    }
    logActivity('SETTINGS_UPDATE', 'System settings updated');
    $saved = true;
}

renderHeader('Settings', 'admin');
?>
<?php if ($saved): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> Settings saved successfully!</div>
<?php endif; ?>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px;">
    <form method="POST">
        <!-- Pharmacy Info -->
        <div class="card mb-3">
            <div class="card-header">
                <h3><i class="fas fa-store" style="color:var(--green)"></i> Pharmacy Information</h3>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label>Pharmacy Name *</label>
                    <input type="text" class="form-control" name="pharmacy_name" value="<?= htmlspecialchars($settings['pharmacy_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Owner Name</label>
                    <input type="text" class="form-control" name="pharmacy_owner" value="<?= htmlspecialchars($settings['pharmacy_owner'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea class="form-control" name="pharmacy_address" rows="2"><?= htmlspecialchars($settings['pharmacy_address'] ?? '') ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone 1</label>
                        <input type="text" class="form-control" name="pharmacy_phone" value="<?= htmlspecialchars($settings['pharmacy_phone'] ?? '') ?>" placeholder="042-00000000">
                    </div>
                    <div class="form-group">
                        <label>Phone 2 (Mobile)</label>
                        <input type="text" class="form-control" name="pharmacy_phone2" value="<?= htmlspecialchars($settings['pharmacy_phone2'] ?? '') ?>" placeholder="0300-0000000">
                    </div>
                </div>
            </div>
        </div>

        <!-- Billing Settings -->
        <div class="card mb-3">
            <div class="card-header">
                <h3><i class="fas fa-receipt" style="color:var(--gold)"></i> Billing Settings</h3>
            </div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Currency Symbol</label>
                        <input type="text" class="form-control" name="currency_symbol" value="<?= htmlspecialchars($settings['currency_symbol'] ?? 'Rs.') ?>">
                    </div>
                    <div class="form-group">
                        <label>Invoice Prefix</label>
                        <input type="text" class="form-control" name="invoice_prefix" value="<?= htmlspecialchars($settings['invoice_prefix'] ?? 'INV') ?>" placeholder="INV">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Tax Percentage (%)</label>
                        <input type="number" class="form-control" name="tax_percent" value="<?= htmlspecialchars($settings['tax_percent'] ?? '0') ?>" step="0.01" min="0" max="100">
                        <small class="text-muted">Set to 0 for no tax</small>
                    </div>
                    <div class="form-group">
                        <label>Low Stock Alert Threshold</label>
                        <input type="number" class="form-control" name="low_stock_alert" value="<?= htmlspecialchars($settings['low_stock_alert'] ?? '10') ?>" min="1">
                    </div>
                </div>
                <div class="form-group">
                    <label>Invoice Footer Text</label>
                    <input type="text" disabled class="form-control" name="footer_text" value="<?= htmlspecialchars($settings['footer_text'] ?? '') ?>" placeholder="Thank you message...">
                </div>
            </div>
        </div>

        <button type="submit" name="save_settings" class="btn btn-primary" style="width:fit-content">
            <i class="fas fa-save"></i> Save Settings
        </button>
    </form>

    <div>
        <!-- Invoice Preview -->
        <div class="card mb-3">
            <div class="card-header">
                <h3><i class="fas fa-eye" style="color:var(--info)"></i> Invoice Preview</h3>
            </div>
            <div class="card-body">
                <div style="border: 1px dashed #ccc; border-radius:8px; padding:16px; font-size:13px; font-family:monospace; text-align:center;">
                    <div style="font-size:16px; font-weight:800; color:#1a7a4a; margin-bottom:6px"><?= htmlspecialchars($settings['pharmacy_name'] ?? 'Pharmacy Name') ?></div>
                    <div style="font-size:11px; color:#666"><?= htmlspecialchars($settings['pharmacy_address'] ?? 'Address') ?></div>
                    <div style="font-size:11px; color:#666">Ph: <?= htmlspecialchars($settings['pharmacy_phone'] ?? '') ?></div>
                    <hr style="border:1px dashed #ccc; margin:8px 0">
                    <div style="text-align:left; font-size:11px">
                        Invoice: <?= htmlspecialchars($settings['invoice_prefix'] ?? 'INV') ?>-250101-000001<br>
                        Date: <?= date('d/m/Y') ?> &nbsp; Time: <?= date('h:i A') ?> PKT
                    </div>
                    <hr style="border:1px dashed #ccc; margin:8px 0">
                    <table style="width:100%; font-size:11px">
                        <tr><td>Panadol 500mg x2</td><td style="text-align:right">Rs.60</td></tr>
                        <tr><td>Augmentin 625 x1</td><td style="text-align:right">Rs.180</td></tr>
                    </table>
                    <hr style="border:1px dashed #ccc; margin:8px 0">
                    <div style="text-align:right; font-size:13px; font-weight:800; color:#1a7a4a">TOTAL: <?= htmlspecialchars($settings['currency_symbol'] ?? 'Rs.') ?> 240.00</div>
                    <hr style="border:1px dashed #ccc; margin:8px 0">
                    <div style="font-size:10px; color:#888"><?= htmlspecialchars($settings['footer_text'] ?? 'Thank you!') ?></div>
                </div>
            </div>
        </div>

        <!-- System Info -->
        <div class="card mb-3">
            <div class="card-header">
                <h3><i class="fas fa-info-circle" style="color:var(--blue)"></i> System Information</h3>
            </div>
            <div class="card-body">
                <table style="width:100%; font-size:13px">
                    <tr style="border-bottom:1px solid var(--border)">
                        <td style="padding:8px; color:var(--text-muted)">System</td>
                        <td style="padding:8px; font-weight:700">Pharmacy CMS</td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border)">
                        <td style="padding:8px; color:var(--text-muted)">Owner</td>
                        <td style="padding:8px; font-weight:700">Owner name</td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border)">
                        <td style="padding:8px; color:var(--text-muted)">Timezone</td>
                        <td style="padding:8px; font-weight:700">Asia/Karachi (PKT +05:00)</td>
                    </tr>
                    <tr style="border-bottom:1px solid var(--border)">
                        <td style="padding:8px; color:var(--text-muted)">Server Time</td>
                        <td style="padding:8px; font-weight:700"><?= date('d/m/Y h:i A') ?> PKT</td>
                    </tr>
                    <tr>
                        <td style="padding:8px; color:var(--text-muted)">Logged In As</td>
                        <td style="padding:8px; font-weight:700"><?= htmlspecialchars($_SESSION['full_name'] ?? '') ?> (<?= htmlspecialchars($_SESSION['role'] ?? '') ?>)</td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Change My Password -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-key" style="color:var(--warning)"></i> Change My Password</h3>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" class="form-control" id="curr_pass" placeholder="Enter current password">
                </div>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" class="form-control" id="new_pass" placeholder="New password (min 4 chars)">
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" class="form-control" id="conf_pass" placeholder="Confirm new password">
                </div>
                <button class="btn btn-warning" onclick="changeMyPassword()" style="width:fit-content">
                    <i class="fas fa-key"></i> Change Password
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function changeMyPassword() {
    const curr = $('#curr_pass').val();
    const newp = $('#new_pass').val();
    const conf = $('#conf_pass').val();
    if (!curr || !newp) { toastr.error('Fill all password fields'); return; }
    if (newp !== conf) { toastr.error('New passwords do not match'); return; }
    if (newp.length < 4) { toastr.error('Password must be at least 4 characters'); return; }
    $.post('../ajax/users.php', { action: 'change_my_password', current_password: curr, new_password: newp }, function(data) {
        if (data.success) { toastr.success(data.message); $('#curr_pass,#new_pass,#conf_pass').val(''); }
        else toastr.error(data.message);
    }, 'json');
}
</script>
<?php renderFooter(); ?>
