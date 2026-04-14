<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
require_once '../includes/layout.php';

$db = getDB();

// Today's stats
$today = date('Y-m-d');

// Today's sales
$stmt = $db->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(total_amount),0) as total, COALESCE(SUM(paid_amount),0) as collected FROM sales WHERE DATE(created_at) = ?");
$stmt->execute([$today]);
$todaySales = $stmt->fetch();

// This month
$stmt = $db->prepare("SELECT COALESCE(SUM(total_amount),0) as total FROM sales WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())");
$stmt->execute();
$monthSales = $stmt->fetch();

// Total medicines
$stmt = $db->query("SELECT COUNT(*) as cnt, COALESCE(SUM(stock_quantity),0) as total_stock FROM medicines WHERE is_active=1");
$medicineStats = $stmt->fetch();

// Low stock count
$stmt = $db->query("SELECT COUNT(*) as cnt FROM medicines WHERE stock_quantity <= min_stock_alert AND is_active=1");
$lowStock = $stmt->fetch();

// Today's expenses
$stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) as total FROM expenses WHERE expense_date = ?");
$stmt->execute([$today]);
$todayExpenses = $stmt->fetch();

// Recent sales
$recentSales = $db->query("SELECT s.*, u.full_name as salesman FROM sales s LEFT JOIN users u ON s.salesman_id=u.id ORDER BY s.created_at DESC LIMIT 8")->fetchAll();

// Monthly sales chart data (last 6 months)
$chartData = $db->query("SELECT DATE_FORMAT(created_at,'%b %Y') as month, SUM(total_amount) as total FROM sales WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY MONTH(created_at), YEAR(created_at) ORDER BY MIN(created_at)")->fetchAll();

// Top selling medicines this month
$topMeds = $db->query("SELECT m.name, SUM(si.quantity) as qty, SUM(si.total_price) as revenue FROM sale_items si JOIN medicines m ON si.medicine_id=m.id JOIN sales s ON si.sale_id=s.id WHERE MONTH(s.created_at)=MONTH(NOW()) AND YEAR(s.created_at)=YEAR(NOW()) GROUP BY si.medicine_id ORDER BY qty DESC LIMIT 5")->fetchAll();

// Salesman performance today
$salesmanPerf = $db->query("SELECT u.full_name, COUNT(s.id) as sales_count, COALESCE(SUM(s.total_amount),0) as total FROM users u LEFT JOIN sales s ON u.id=s.salesman_id AND DATE(s.created_at)=CURDATE() WHERE u.role='salesman' AND u.is_active=1 GROUP BY u.id ORDER BY total DESC")->fetchAll();

// Outstanding credit
$stmt = $db->query("SELECT COALESCE(SUM(outstanding_balance),0) as total FROM customers");
$outstanding = $stmt->fetch();

renderHeader('Dashboard', 'admin');
?>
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
        <div class="stat-icon"><i class="fas fa-pills"></i></div>
        <div class="stat-info">
            <h3><?= number_format($medicineStats['cnt']) ?></h3>
            <p>Active Medicines</p>
            <span class="stat-sub"><?= number_format($medicineStats['total_stock']) ?> units in stock</span>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-info">
            <h3><?= $lowStock['cnt'] ?></h3>
            <p>Low Stock Alerts</p>
            <span class="stat-sub"><a href="low_stock.php" style="color:var(--danger)">View items</a></span>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 24px;">
    <!-- Sales Chart -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-chart-line" style="color:var(--green)"></i> Monthly Sales Trend</h3>
        </div>
        <div class="card-body">
            <canvas id="salesChart" height="220"></canvas>
        </div>
    </div>
    <!-- Quick Stats -->
    <div style="display:flex; flex-direction:column; gap:16px;">
        <div class="card">
            <div class="card-body" style="text-align:center">
                <i class="fas fa-money-bill-wave" style="font-size:28px; color:var(--danger); margin-bottom:8px"></i>
                <h3 style="font-size:22px; color:var(--text)">Rs. <?= number_format($todayExpenses['total'],0) ?></h3>
                <p style="color:var(--text-muted); font-size:13px">Today's Expenses</p>
            </div>
        </div>
        <div class="card">
            <div class="card-body" style="text-align:center">
                <i class="fas fa-credit-card" style="font-size:28px; color:var(--warning); margin-bottom:8px"></i>
                <h3 style="font-size:22px; color:var(--text)">Rs. <?= number_format($outstanding['total'],0) ?></h3>
                <p style="color:var(--text-muted); font-size:13px">Outstanding Credit</p>
            </div>
        </div>
        <div class="card">
            <div class="card-body" style="text-align:center">
                <i class="fas fa-hand-holding-usd" style="font-size:28px; color:var(--green); margin-bottom:8px"></i>
                <h3 style="font-size:22px; color:var(--text)">Rs. <?= number_format($todaySales['collected'],0) ?></h3>
                <p style="color:var(--text-muted); font-size:13px">Today Collected</p>
            </div>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
    <!-- Top Medicines -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-star" style="color:var(--gold)"></i> Top Selling Medicines (This Month)</h3>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>#</th><th>Medicine</th><th>Qty Sold</th><th>Revenue</th></tr></thead>
                <tbody>
                <?php if ($topMeds): foreach ($topMeds as $i => $m): ?>
                <tr>
                    <td><span class="badge badge-info"><?= $i+1 ?></span></td>
                    <td><?= htmlspecialchars($m['name']) ?></td>
                    <td><strong><?= $m['qty'] ?></strong></td>
                    <td><strong style="color:var(--green)">Rs. <?= number_format($m['revenue'],0) ?></strong></td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="4" class="text-center text-muted" style="padding:20px">No sales this month</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- Salesman Performance -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-users" style="color:var(--info)"></i> Salesman Performance (Today)</h3>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Salesman</th><th>Sales</th><th>Amount</th></tr></thead>
                <tbody>
                <?php foreach ($salesmanPerf as $sp): ?>
                <tr>
                    <td><?= htmlspecialchars($sp['full_name']) ?></td>
                    <td><span class="badge badge-success"><?= $sp['sales_count'] ?></span></td>
                    <td><strong style="color:var(--green)">Rs. <?= number_format($sp['total'],0) ?></strong></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Recent Sales -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-receipt" style="color:var(--green)"></i> Recent Sales</h3>
        <a href="sales.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Invoice</th><th>Customer</th><th>Salesman</th><th>Amount</th><th>Payment</th><th>Status</th><th>Time</th><th>Action</th></tr></thead>
            <tbody>
            <?php if ($recentSales): foreach ($recentSales as $s): ?>
            <tr>
                <td><strong><?= htmlspecialchars($s['invoice_no']) ?></strong></td>
                <td><?= htmlspecialchars($s['customer_name'] ?: 'Walk-in') ?></td>
                <td><?= htmlspecialchars($s['salesman']) ?></td>
                <td><strong>Rs. <?= number_format($s['total_amount'],0) ?></strong></td>
                <td><?= ucfirst($s['payment_method']) ?></td>
                <td>
                    <?php $badge = $s['payment_status']==='paid' ? 'success' : ($s['payment_status']==='partial' ? 'warning' : 'danger'); ?>
                    <span class="badge badge-<?= $badge ?>"><?= ucfirst($s['payment_status']) ?></span>
                </td>
                <td style="font-size:12px"><?= date('h:i A', strtotime($s['created_at'])) ?></td>
                <td>
                    <button onclick="window.open('print_invoice.php?id=<?= $s['id'] ?>','_blank','width=900,height=700,menubar=yes,toolbar=yes,scrollbars=yes')" class="btn btn-info btn-sm"><i class="fas fa-print"></i></button>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="8"><div class="empty-state"><i class="fas fa-receipt"></i><p>No sales today</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('salesChart').getContext('2d');
const chartData = <?= json_encode($chartData) ?>;
new Chart(ctx, {
    type: 'line',
    data: {
        labels: chartData.map(d => d.month),
        datasets: [{
            label: 'Sales (Rs.)',
            data: chartData.map(d => parseFloat(d.total)),
            borderColor: '#1a7a4a',
            backgroundColor: 'rgba(26,122,74,0.08)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#1a7a4a',
            pointRadius: 5
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: v => 'Rs.' + v.toLocaleString()
                }
            }
        }
    }
});
</script>
<?php renderFooter(); ?>