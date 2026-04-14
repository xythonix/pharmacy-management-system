<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
require_once '../includes/layout.php';

$db = getDB();
$page    = max(1, intval($_GET['page'] ?? 1));
$perPage = 30;
$offset  = ($page-1)*$perPage;

$total = $db->query("SELECT COUNT(*) FROM activity_log")->fetchColumn();
$stmt  = $db->prepare("SELECT a.*, u.full_name, u.username, u.role FROM activity_log a LEFT JOIN users u ON a.user_id=u.id ORDER BY a.created_at DESC LIMIT ? OFFSET ?");
$stmt->execute([$perPage, $offset]);
$logs = $stmt->fetchAll();
$pages = ceil($total/$perPage);

renderHeader('Activity Log', 'admin');
?>
<div class="d-flex justify-between align-center mb-3">
    <p style="color:var(--text-muted);font-size:13px">Total <?= number_format($total) ?> activity records</p>
    <button class="btn btn-danger btn-sm" onclick="Swal.fire({title:'Clear all logs?',text:'This action cannot be undone!',icon:'warning',showCancelButton:true,confirmButtonColor:'#e3342f',cancelButtonColor:'#6c757d',confirmButtonText:'Yes, clear all!'}).then(r=>{if(r.isConfirmed)clearLogs()})"><i class="fas fa-trash"></i> Clear Logs</button>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-history" style="color:var(--green)"></i> System Activity Log</h3>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>User</th><th>Role</th><th>Action</th><th>Description</th><th>IP Address</th><th>Date & Time</th></tr>
            </thead>
            <tbody>
            <?php if ($logs): foreach ($logs as $i => $log):
                $actionColors = [
                    'LOGIN'=>'success', 'LOGOUT'=>'secondary', 'SALE'=>'info',
                    'DELETE_SALE'=>'danger', 'ADD_MEDICINE'=>'success', 'UPDATE_MEDICINE'=>'warning',
                    'DELETE_MEDICINE'=>'danger', 'PURCHASE'=>'info', 'ADD_USER'=>'success',
                    'UPDATE_USER'=>'warning', 'DELETE_USER'=>'danger', 'SETTINGS_UPDATE'=>'warning',
                    'ADJUST_STOCK'=>'info', 'RECEIVE_PAYMENT'=>'success',
                ];
                $color = $actionColors[$log['action']] ?? 'secondary';
            ?>
            <tr>
                <td><?= ($page-1)*$perPage + $i + 1 ?></td>
                <td><strong><?= htmlspecialchars($log['full_name'] ?? 'System') ?></strong><br><small class="text-muted"><?= htmlspecialchars($log['username'] ?? '') ?></small></td>
                <td><?= $log['role'] ? '<span class="badge badge-'.($log['role']=='admin'?'danger':'info').'">'.ucfirst($log['role']).'</span>' : '-' ?></td>
                <td><span class="badge badge-<?= $color ?>"><?= htmlspecialchars($log['action']) ?></span></td>
                <td style="max-width:300px; word-break:break-word"><?= htmlspecialchars($log['description'] ?? '') ?></td>
                <td style="font-size:12px;font-family:monospace"><?= htmlspecialchars($log['ip_address'] ?? '') ?></td>
                <td style="font-size:12px; white-space:nowrap"><?= date('d/m/Y h:i A', strtotime($log['created_at'])) ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="7"><div class="empty-state"><i class="fas fa-history"></i><p>No activity logs</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
    <div class="card-body" style="border-top:1px solid var(--border)">
        <div class="pagination">
            <?php for ($p = 1; $p <= min($pages, 20); $p++): ?>
            <a href="?page=<?= $p ?>" class="page-btn <?= $p==$page?'active':'' ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function clearLogs() {
    $.post('../ajax/users.php', { action: 'clear_logs' }, function(data) {
        if (data.success) { toastr.success(data.message); setTimeout(() => location.reload(), 800); }
        else toastr.error(data.message);
    }, 'json');
}
</script>
<?php renderFooter(); ?>