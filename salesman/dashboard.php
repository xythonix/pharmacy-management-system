<?php
require_once '../includes/config.php';
requireLogin('../index.php');
if (isAdmin()) { header('Location: ../admin/dashboard.php'); exit; }
require_once '../includes/layout.php';

$db = getDB();
$uid   = $_SESSION['user_id'];
$today = date('Y-m-d');

// Today's sales by this salesman
$stmt = $db->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(total_amount),0) as total, COALESCE(SUM(paid_amount),0) as collected FROM sales WHERE salesman_id=? AND DATE(created_at)=?");
$stmt->execute([$uid, $today]);
$todaySales = $stmt->fetch();

// This month
$stmt = $db->prepare("SELECT COALESCE(SUM(total_amount),0) as total FROM sales WHERE salesman_id=? AND MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())");
$stmt->execute([$uid]);
$monthSales = $stmt->fetch();

// Total all time
$stmt = $db->prepare("SELECT COALESCE(SUM(total_amount),0) as total, COUNT(*) as cnt FROM sales WHERE salesman_id=?");
$stmt->execute([$uid]);
$allSales = $stmt->fetch();

// Recent 8 sales
$recentSales = $db->prepare("SELECT * FROM sales WHERE salesman_id=? ORDER BY created_at DESC LIMIT 8");
$recentSales->execute([$uid]);
$recentSales = $recentSales->fetchAll();

// Low stock alert count
$lowCount = $db->query("SELECT COUNT(*) FROM medicines WHERE stock_quantity <= min_stock_alert AND is_active=1")->fetchColumn();

renderHeader('My Dashboard', 'salesman');
?>
<?php if ($lowCount > 0): ?>
<div class="alert alert-warning mb-3">
    <i class="fas fa-exclamation-triangle"></i>
    <strong><?= $lowCount ?> medicine(s)</strong> are low in stock. Please inform the admin for restocking.
</div>
<?php endif; ?>

<div class="stats-grid">
    <div class="stat-card green">
        <div class="stat-icon"><i class="fas fa-receipt"></i></div>
        <div class="stat-info">
            <h3>Rs. <?= number_format($todaySales['total'],0) ?></h3>
            <p>Today's Sales</p>
            <span class="stat-sub"><?= $todaySales['cnt'] ?> invoices</span>
        </div>
    </div>
    <div class="stat-card gold">
        <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
        <div class="stat-info">
            <h3>Rs. <?= number_format($monthSales['total'],0) ?></h3>
            <p>This Month Sales</p>
            <span class="stat-sub"><?= date('F Y') ?></span>
        </div>
    </div>
    <div class="stat-card blue">
        <div class="stat-icon"><i class="fas fa-hand-holding-usd"></i></div>
        <div class="stat-info">
            <h3>Rs. <?= number_format($todaySales['collected'],0) ?></h3>
            <p>Today Collected</p>
            <span class="stat-sub">Cash received</span>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon"><i class="fas fa-chart-bar"></i></div>
        <div class="stat-info">
            <h3><?= number_format($allSales['cnt']) ?></h3>
            <p>Total Invoices</p>
            <span class="stat-sub">All time</span>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns:2fr 1fr; gap:20px">
    <div class="card">
        <div class="card-header">
            <h3>My Recent Sales</h3>
            <a href="pos.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Sale</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Invoice</th><th>Customer</th><th>Amount</th><th>Payment</th><th>Status</th><th>Time</th><th></th></tr></thead>
                <tbody>
                <?php if ($recentSales): foreach ($recentSales as $s): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($s['invoice_no']) ?></strong></td>
                    <td><?= htmlspecialchars($s['customer_name'] ?: 'Walk-in') ?></td>
                    <td><strong>Rs. <?= number_format($s['total_amount'],0) ?></strong></td>
                    <td><?= ucfirst($s['payment_method']) ?></td>
                    <td>
                        <?php $b = $s['payment_status']==='paid'?'success':($s['payment_status']==='partial'?'warning':'danger'); ?>
                        <span class="badge badge-<?= $b ?>"><?= ucfirst($s['payment_status']) ?></span>
                    </td>
                    <td style="font-size:12px"><?= date('h:i A', strtotime($s['created_at'])) ?></td>
                    <td>
                        <button onclick="window.open('print_invoice.php?id=<?= $s['id'] ?>','_blank','width=900,height=700,menubar=yes,toolbar=yes,scrollbars=yes')" class="btn btn-info btn-sm"><i class="fas fa-print"></i></button>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="7"><div class="empty-state" style="padding:20px"><i class="fas fa-receipt"></i><p>No sales today</p></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div style="display:flex; flex-direction:column; gap:16px">
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header"><h3>Quick Actions</h3></div>
            <div class="card-body" style="display:flex; flex-direction:column; gap:10px">
                <a href="pos.php" class="btn btn-primary" style="width:100%; justify-content:center; padding:12px">
                    <i class="fas fa-cash-register"></i> New Sale (POS)
                </a>
                <a href="medicines.php" class="btn btn-outline" style="width:100%; justify-content:center; padding:12px">
                    <i class="fas fa-pills"></i> Browse Medicines
                </a>
                <a href="customers.php" class="btn btn-outline" style="width:100%; justify-content:center; padding:12px">
                    <i class="fas fa-users"></i> Customers
                </a>
                <a href="sales.php" class="btn btn-light" style="width:100%; justify-content:center; padding:12px; border:1px solid var(--border)">
                    <i class="fas fa-history"></i> View My Sales
                </a>
            </div>
        </div>

        <!-- Greeting -->
        <div class="card">
            <div class="card-body" style="text-align:center; padding:20px">
                <i class="fas fa-user-circle" style="font-size:40px; color:var(--green); margin-bottom:10px"></i>
                <h4 style="font-size:15px; margin-bottom:4px"><?= htmlspecialchars($_SESSION['full_name']) ?></h4>
                <p style="font-size:12px; color:var(--text-muted)">Salesman</p>
                <div style="margin-top:12px; padding-top:12px; border-top:1px solid var(--border); font-size:12px; color:var(--text-muted)">
                    <!-- <i class="fas fa-clock"></i> Pakistan Standard Time<br> -->
                     <p>Current Date & Time</p>
                    <strong id="dashClock" style="font-size:14px; color:var(--green)"></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function tick() {
    const el = document.getElementById('dashClock');
    if (el) el.textContent = new Date().toLocaleString('en-PK', { timeZone:'Asia/Karachi', weekday:'short', day:'2-digit', month:'short', hour:'2-digit', minute:'2-digit', hour12:true });
}
tick(); setInterval(tick, 1000);
</script>
<?php renderFooter(); ?>