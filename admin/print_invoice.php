<?php
require_once '../includes/config.php';
requireLogin('../index.php');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Nunito', sans-serif; font-size: 13px; color: #000; background: #f4f4f4; }
        .invoice-wrap { width: 80mm; margin: 0 auto; background: white; padding: 10px; }
        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 10px; }
        .header h1 { font-size: 18px; font-weight: 800; color: #000; }
        .header .urdu { font-size: 14px; color: #000; }
        .header p { font-size: 11px; color: #000; margin-top: 3px; }
        .inv-info { display: flex; justify-content: space-between; font-size: 11.5px; margin-bottom: 8px; }
        .inv-info strong { color: #000; }
        .divider { border: none; border-top: 1px dashed #000; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        thead th { padding: 5px 3px; text-align: left; border-bottom: 1px solid #000; font-weight: 700; font-size: 11px; }
        tbody td { padding: 4px 3px; border-bottom: 1px dotted #000; vertical-align: top; }
        .text-right { text-align: right; }
        .totals { margin-top: 10px; }
        .totals-row { display: flex; justify-content: space-between; font-size: 12.5px; padding: 2px 0; }
        .total-final { font-size: 16px; font-weight: 800; color: #000; border-top: 2px solid #000; padding-top: 6px; margin-top: 4px; }
        .footer { text-align: center; margin-top: 12px; font-size: 11px; color: #000; border-top: 1px dashed #000; padding-top: 8px; }
        .rx-badge { background: #fff3cd; color: #000; padding: 1px 5px; border-radius: 4px; font-size: 10px; font-weight: 700; }
        .print-btn { display: block; margin: 20px auto; padding: 10px 24px; background: #1a7a4a; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-family: 'Nunito', sans-serif; font-weight: 700; }
        @media print {
            body { background: white; }
            .print-btn { display: none; }
            .invoice-wrap { margin: 0; padding: 5px; }
        }
        @page { margin: 5mm; size: 80mm auto; }
    </style>
</head>
<body>
<?php
require_once '../includes/config.php';
requireLogin('../index.php');

$id = intval($_GET['id'] ?? 0);
$db = getDB();

$stmt = $db->prepare("SELECT s.*, u.full_name as salesman_name FROM sales s LEFT JOIN users u ON s.salesman_id=u.id WHERE s.id=?");
$stmt->execute([$id]);
$sale = $stmt->fetch();

if (!$sale) die('<p style="padding:20px;color:red">Invoice not found.</p>');

$stmt = $db->prepare("SELECT si.*, m.unit FROM sale_items si LEFT JOIN medicines m ON si.medicine_id=m.id WHERE si.sale_id=?");
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$pharmacy_name = getSetting('pharmacy_name');
$pharmacy_address = getSetting('pharmacy_address');
$pharmacy_phone = getSetting('pharmacy_phone');
$pharmacy_phone2 = getSetting('pharmacy_phone2');
$pharmacy_owner = getSetting('pharmacy_owner');
$footer_text = getSetting('footer_text');
?>
<button class="print-btn" onclick="window.print()">🖨️ Print Invoice</button>
<div class="invoice-wrap" id="invoiceContent">
    <div class="header">
        <h1><?= htmlspecialchars($pharmacy_name) ?></h1>
        <p><?= htmlspecialchars($pharmacy_address) ?></p>
        <?php if ($pharmacy_phone): ?>
        <p>📞 <?= htmlspecialchars($pharmacy_phone) ?><?= $pharmacy_phone2 ? ' | ' . htmlspecialchars($pharmacy_phone2) : '' ?></p>
        <?php endif; ?>
        <?php if ($pharmacy_owner): ?><p>Owner: <?= htmlspecialchars($pharmacy_owner) ?></p><?php endif; ?>
    </div>
    
    <div class="inv-info">
        <div>
            <strong>Invoice:</strong> <?= htmlspecialchars($sale['invoice_no']) ?><br>
            <strong>Date:</strong> <?= date('d/m/Y', strtotime($sale['created_at'])) ?><br>
            <strong>Time:</strong> <?= date('h:i A', strtotime($sale['created_at'])) ?>
        </div>
        <div style="text-align:right">
            <strong>Customer:</strong> <?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in') ?><br>
            <strong>Salesman:</strong> <?= htmlspecialchars($sale['salesman_name']) ?><br>
            <?php if ($sale['doctor_name']): ?><strong>Doctor:</strong> <?= htmlspecialchars($sale['doctor_name']) ?><?php endif; ?>
        </div>
    </div>
    
    <hr class="divider">
    
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Medicine</th>
                <th>Qty</th>
                <th class="text-right">Price</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $i => $item): ?>
        <tr>
            <td><?= $i+1 ?></td>
            <td>
                <?= htmlspecialchars($item['medicine_name']) ?>
                <?php if ($item['unit']): ?><br><small style="color:#000"><?= htmlspecialchars($item['unit']) ?></small><?php endif; ?>
            </td>
            <td><?= $item['quantity'] ?></td>
            <td class="text-right">Rs.<?= number_format($item['unit_price'],2) ?></td>
            <td class="text-right"><strong>Rs.<?= number_format($item['total_price'],2) ?></strong></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    
    <hr class="divider">
    
    <div class="totals">
        <div class="totals-row"><span>Subtotal:</span><strong>Rs. <?= number_format($sale['subtotal'],2) ?></strong></div>
        <?php if ($sale['discount_amount'] > 0): ?>
        <div class="totals-row" style="color:#000"><span>Discount (<?= $sale['discount_percent'] ?>%):</span><strong>-Rs. <?= number_format($sale['discount_amount'],2) ?></strong></div>
        <?php endif; ?>
        <?php if ($sale['tax_amount'] > 0): ?>
        <div class="totals-row"><span>Tax (<?= $sale['tax_percent'] ?>%):</span><strong>Rs. <?= number_format($sale['tax_amount'],2) ?></strong></div>
        <?php endif; ?>
        <div class="totals-row total-final"><span>TOTAL:</span><span>Rs. <?= number_format($sale['total_amount'],2) ?></span></div>
        <div class="totals-row" style="margin-top:4px"><span>Paid (<?= ucfirst($sale['payment_method']) ?>):</span><strong>Rs. <?= number_format($sale['paid_amount'],2) ?></strong></div>
        <?php if ($sale['change_amount'] > 0): ?>
        <div class="totals-row" style="color:#000"><span>Change:</span><strong>Rs. <?= number_format($sale['change_amount'],2) ?></strong></div>
        <?php endif; ?>
        <?php if ($sale['payment_status'] === 'credit'): ?>
        <div style="background:#fff3cd;border:1px solid #ffc107;border-radius:6px;padding:6px;margin-top:8px;font-size:11.5px;text-align:center">
            <strong style="color:#000">⚠ CREDIT (UDHAR): Rs. <?= number_format($sale['total_amount'],2) ?></strong>
        </div>
        <?php elseif ($sale['payment_status'] === 'partial'): ?>
        <div style="background:#fff3cd;border-radius:6px;padding:6px;margin-top:8px;font-size:11.5px;text-align:center">
            <strong style="color:#000">Balance Due: Rs. <?= number_format($sale['total_amount']-$sale['paid_amount'],2) ?></strong>
        </div>
        <?php endif; ?>
    </div>
    
    <?php if ($sale['notes']): ?>
    <div style="margin-top:8px;font-size:11px;color:#000">Notes: <?= htmlspecialchars($sale['notes']) ?></div>
    <?php endif; ?>
    
    <div class="footer">
        <p><?= htmlspecialchars($footer_text) ?></p>
        <p style="margin-top:4px">Printed: <?= date('d/m/Y h:i A') ?> PKT</p>
    </div>
</div>

<script>
// Auto-print if ?autoprint=1
if (window.location.search.indexOf('autoprint=1') > -1) {
    window.onload = () => setTimeout(() => window.print(), 500);
}
</script>
</body>
</html>