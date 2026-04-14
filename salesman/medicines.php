<?php
require_once '../includes/config.php';
requireLogin('../index.php');
if (isAdmin()) { header('Location: ../admin/medicines.php'); exit; }
require_once '../includes/layout.php';

$db = getDB();
$categories = $db->query("SELECT * FROM categories WHERE is_active=1 ORDER BY name")->fetchAll();

renderHeader('Medicines', 'salesman');
?>
<div class="d-flex gap-2 mb-3 flex-wrap">
    <div class="search-bar" style="width:260px">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" class="form-control" placeholder="Search medicines..." onkeyup="searchMedicines()">
    </div>
    <select id="filterCategory" class="form-select" style="width:180px" onchange="searchMedicines()">
        <option value="">All Categories</option>
        <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option><?php endforeach; ?>
    </select>
    <select id="filterStock" class="form-select" style="width:150px" onchange="searchMedicines()">
        <option value="">All Stock</option>
        <option value="low">Low Stock</option>
        <option value="out">Out of Stock</option>
        <option value="ok">In Stock</option>
    </select>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-pills" style="color:var(--green)"></i> Medicines (View Only)</h3>
        <span id="medicineCount" class="badge badge-info">Loading...</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Medicine Name</th><th>Generic</th><th>Category</th><th>Strength</th><th>Unit</th><th>Sale Price</th><th>Stock</th><th>Rack</th><th>Rx</th></tr>
            </thead>
            <tbody id="medicinesTable">
                <tr><td colspan="10"><div class="loading"><i class="fas fa-spinner spinner"></i></div></td></tr>
            </tbody>
        </table>
    </div>
    <div class="card-body" style="border-top:1px solid var(--border)">
        <div id="pagination" class="pagination"></div>
    </div>
</div>

<script>
let currentPage = 1;
const perPage = 25;

function searchMedicines(page = 1) {
    currentPage = page;
    $.get('../ajax/medicines.php', { action:'list', search:$('#searchInput').val(), category:$('#filterCategory').val(), stock_filter:$('#filterStock').val(), page, per_page:perPage }, function(data) {
        if (data.success) {
            renderTable(data.medicines);
            let pages = Math.ceil(data.total/perPage);
            let html = '';
            for (let i=1;i<=pages;i++) html+=`<button class="page-btn ${i===page?'active':''}" onclick="searchMedicines(${i})">${i}</button>`;
            $('#pagination').html(html);
            $('#medicineCount').text(data.total+' medicines');
        }
    }, 'json');
}

function renderTable(medicines) {
    if (!medicines.length) {
        $('#medicinesTable').html('<tr><td colspan="10"><div class="empty-state"><i class="fas fa-pills"></i><p>No medicines found</p></div></td></tr>');
        return;
    }
    let html = medicines.map((m, i) => {
        const sc = m.stock_quantity==0?'badge-danger':m.stock_quantity<=m.min_stock_alert?'badge-warning':'badge-success';
        return `<tr>
            <td>${(currentPage-1)*perPage+i+1}</td>
            <td><strong>${esc(m.name)}</strong></td>
            <td>${esc(m.generic_name||'-')}</td>
            <td>${esc(m.category_name||'-')}</td>
            <td>${esc(m.strength||'-')}</td>
            <td>${esc(m.unit)}</td>
            <td><strong>Rs. ${parseFloat(m.sale_price).toFixed(2)}</strong></td>
            <td><span class="badge ${sc}">${m.stock_quantity}</span></td>
            <td>${esc(m.rack_location||'-')}</td>
            <td>${m.is_prescription_required==1?'<span class="badge badge-warning">Rx</span>':'-'}</td>
        </tr>`;
    }).join('');
    $('#medicinesTable').html(html);
}

function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
searchMedicines();
</script>
<?php renderFooter(); ?>
