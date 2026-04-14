<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
require_once '../includes/layout.php';

$db = getDB();
$low  = $db->query("SELECT m.*, c.name as category_name, s.name as supplier_name FROM medicines m LEFT JOIN categories c ON m.category_id=c.id LEFT JOIN suppliers s ON m.supplier_id=s.id WHERE m.is_active=1 AND m.stock_quantity <= m.min_stock_alert ORDER BY m.stock_quantity ASC")->fetchAll();
$out  = array_filter($low, fn($r) => $r['stock_quantity'] == 0);

renderHeader('Low Stock Alerts', 'admin');
?>
<div class="d-flex gap-2 mb-3">
    <div class="stat-card red" style="flex:1">
        <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
        <div class="stat-info"><h3><?= count($out) ?></h3><p>Out of Stock</p></div>
    </div>
    <div class="stat-card gold" style="flex:1">
        <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-info"><h3><?= count($low) - count($out) ?></h3><p>Low Stock</p></div>
    </div>
    <div class="stat-card blue" style="flex:1">
        <div class="stat-icon"><i class="fas fa-list"></i></div>
        <div class="stat-info"><h3><?= count($low) ?></h3><p>Total Alerts</p></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-exclamation-triangle" style="color:var(--warning)"></i> Low Stock Medicines</h3>
        <button class="btn btn-secondary btn-sm no-print" onclick="window.print()"><i class="fas fa-print"></i> Print List</button>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Medicine</th><th>Generic</th><th>Category</th><th>Supplier</th><th>Current Stock</th><th>Min Alert</th><th>Rack</th><th>Status</th><th class="no-print">Action</th></tr>
            </thead>
            <tbody>
            <?php if ($low): foreach ($low as $i => $m): ?>
            <tr style="<?= $m['stock_quantity']==0 ? 'background:#fff5f5' : 'background:#fffbf0' ?>">
                <td><?= $i+1 ?></td>
                <td><strong><?= htmlspecialchars($m['name']) ?></strong><br><small class="text-muted"><?= htmlspecialchars($m['unit']) ?></small></td>
                <td><?= htmlspecialchars($m['generic_name'] ?: '-') ?></td>
                <td><?= htmlspecialchars($m['category_name'] ?: '-') ?></td>
                <td><?= htmlspecialchars($m['supplier_name'] ?: '-') ?></td>
                <td>
                    <?php if ($m['stock_quantity'] == 0): ?>
                        <span class="badge badge-danger" style="font-size:13px">OUT OF STOCK</span>
                    <?php else: ?>
                        <span class="badge badge-warning" style="font-size:13px"><?= $m['stock_quantity'] ?></span>
                    <?php endif; ?>
                </td>
                <td><?= $m['min_stock_alert'] ?></td>
                <td><?= htmlspecialchars($m['rack_location'] ?: '-') ?></td>
                <td>
                    <?= $m['stock_quantity']==0
                        ? '<span class="badge badge-danger">Out of Stock</span>'
                        : '<span class="badge badge-warning">Low Stock</span>' ?>
                </td>
                <td class="no-print">
                    <a href="purchases.php" class="btn btn-primary btn-sm"><i class="fas fa-shopping-cart"></i> Reorder</a>
                    <button class="btn btn-info btn-sm" onclick="quickAdjust(<?= $m['id'] ?>, '<?= htmlspecialchars(addslashes($m['name'])) ?>', <?= $m['stock_quantity'] ?>)"><i class="fas fa-boxes"></i> Adjust</button>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="10"><div class="empty-state" style="color:var(--green)">
                <i class="fas fa-check-circle" style="color:var(--green)"></i>
                <p>All stocks are at healthy levels!</p>
            </div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Quick Stock Adjust Modal -->
<div class="modal-overlay" id="adjModal">
    <div class="modal modal-sm">
        <div class="modal-header">
            <h4><i class="fas fa-boxes"></i> Add Stock</h4>
            <button class="modal-close" onclick="closeModal('adjModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="adj_id">
            <p style="margin-bottom:12px">Medicine: <strong id="adjName"></strong></p>
            <p style="margin-bottom:16px">Current: <strong id="adjCurrent"></strong></p>
            <div class="form-group">
                <label>Add Quantity</label>
                <input type="number" class="form-control" id="adjQty" min="1" value="1">
            </div>
            <div class="form-group">
                <label>Reason</label>
                <input type="text" class="form-control" id="adjReason" value="Stock replenishment">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-light" onclick="closeModal('adjModal')">Cancel</button>
            <button class="btn btn-primary" onclick="doAdjust()"><i class="fas fa-check"></i> Add Stock</button>
        </div>
    </div>
</div>

<script>
function quickAdjust(id, name, current) {
    $('#adj_id').val(id);
    $('#adjName').text(name);
    $('#adjCurrent').text(current);
    $('#adjQty').val(1);
    openModal('adjModal');
}
function doAdjust() {
    $.post('../ajax/medicines.php', { action: 'adjust_stock', id: $('#adj_id').val(), type: 'add', qty: $('#adjQty').val(), reason: $('#adjReason').val() }, function(data) {
        if (data.success) { toastr.success(data.message); closeModal('adjModal'); setTimeout(() => location.reload(), 800); }
        else toastr.error(data.message);
    }, 'json');
}
</script>
<?php renderFooter(); ?>
