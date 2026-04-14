<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
require_once '../includes/layout.php';

$db = getDB();
$categories = $db->query("SELECT * FROM categories WHERE is_active=1 ORDER BY name")->fetchAll();
$suppliers = $db->query("SELECT * FROM suppliers WHERE is_active=1 ORDER BY name")->fetchAll();

renderHeader('Medicines', 'admin');
?>
<div class="d-flex justify-between align-center mb-3 flex-wrap gap-2">
    <div class="d-flex gap-2 flex-wrap">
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
    <button class="btn btn-primary" onclick="openAddMedicine()">
        <i class="fas fa-plus"></i> Add Medicine
    </button>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-pills" style="color:var(--green)"></i> Medicines Inventory</h3>
        <span id="medicineCount" class="badge badge-info">Loading...</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Medicine Name</th>
                    <th>Generic</th>
                    <th>Category</th>
                    <th>Strength</th>
                    <th>Unit</th>
                    <th>Purchase Price</th>
                    <th>Sale Price</th>
                    <th>Stock</th>
                    <th>Rack</th>
                    <th>Rx</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="medicinesTable">
                <tr><td colspan="13"><div class="loading"><i class="fas fa-spinner spinner"></i> Loading...</div></td></tr>
            </tbody>
        </table>
    </div>
    <div class="card-body" style="border-top:1px solid var(--border)">
        <div id="pagination" class="pagination"></div>
    </div>
</div>

<!-- Add/Edit Medicine Modal -->
<div class="modal-overlay" id="medicineModal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h4 id="modalTitle"><i class="fas fa-pills"></i> Add Medicine</h4>
            <button class="modal-close" onclick="closeModal('medicineModal')">&times;</button>
        </div>
        <form id="medicineForm" onsubmit="saveMedicine(event)">
            <div class="modal-body">
                <input type="hidden" id="med_id" name="id" value="">
                <div class="form-row">
                    <div class="form-group">
                        <label>Medicine Name *</label>
                        <input type="text" class="form-control" name="name" id="med_name" required placeholder="e.g. Panadol">
                    </div>
                    <div class="form-group">
                        <label>Generic Name</label>
                        <input type="text" class="form-control" name="generic_name" id="med_generic" placeholder="e.g. Paracetamol">
                    </div>
                </div>
                <div class="form-row cols-3">
                    <div class="form-group">
                        <label>Category</label>
                        <select class="form-select" name="category_id" id="med_category">
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Supplier</label>
                        <select class="form-select" name="supplier_id" id="med_supplier">
                            <option value="">-- Select Supplier --</option>
                            <?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Unit</label>
                        <select class="form-select" name="unit" id="med_unit">
                            <option>Strip</option><option>Tablet</option><option>Capsule</option>
                            <option>Syrup</option><option>Injection</option><option>Cream</option>
                            <option>Drops</option><option>Sachet</option><option>Box</option>
                            <option>Bottle</option><option>Pcs</option>
                        </select>
                    </div>
                </div>
                <div class="form-row cols-3">
                    <div class="form-group">
                        <label>Strength/Dosage</label>
                        <input type="text" class="form-control" name="strength" id="med_strength" placeholder="e.g. 500mg">
                    </div>
                    <div class="form-group">
                        <label>Purchase Price (Rs.) *</label>
                        <input type="number" class="form-control" name="purchase_price" id="med_purchase" step="0.01" required placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label>Sale Price (Rs.) *</label>
                        <input type="number" class="form-control" name="sale_price" id="med_sale" step="0.01" required placeholder="0.00">
                    </div>
                </div>
                <div class="form-row cols-4">
                    <div class="form-group">
                        <label>Opening Stock</label>
                        <input type="number" class="form-control" name="stock_quantity" id="med_stock" value="0" min="0">
                    </div>
                    <div class="form-group">
                        <label>Min Stock Alert</label>
                        <input type="number" class="form-control" name="min_stock_alert" id="med_min_stock" value="10" min="0">
                    </div>
                    <div class="form-group">
                        <label>Rack Location</label>
                        <input type="text" class="form-control" name="rack_location" id="med_rack" placeholder="e.g. A1">
                    </div>
                    <div class="form-group">
                        <label>Prescription Required?</label>
                        <select class="form-select" name="is_prescription_required" id="med_rx">
                            <option value="0">No</option>
                            <option value="1">Yes (Rx)</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea class="form-control" name="description" id="med_desc" rows="2" placeholder="Optional description..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick="closeModal('medicineModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveMedBtn"><i class="fas fa-save"></i> Save Medicine</button>
            </div>
        </form>
    </div>
</div>

<!-- Stock Adjust Modal -->
<div class="modal-overlay" id="stockModal">
    <div class="modal modal-sm">
        <div class="modal-header">
            <h4><i class="fas fa-boxes"></i> Adjust Stock</h4>
            <button class="modal-close" onclick="closeModal('stockModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="stock_med_id">
            <p style="margin-bottom:12px;color:var(--text-muted)">Medicine: <strong id="stockMedName"></strong></p>
            <p style="margin-bottom:16px">Current Stock: <strong id="currentStock"></strong></p>
            <div class="form-group">
                <label>Adjustment Type</label>
                <select class="form-select" id="stockType">
                    <option value="add">Add Stock (+)</option>
                    <option value="remove">Remove Stock (-)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Quantity</label>
                <input type="number" class="form-control" id="stockQty" min="1" value="1">
            </div>
            <div class="form-group">
                <label>Reason</label>
                <input type="text" class="form-control" id="stockReason" placeholder="Reason for adjustment">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-light" onclick="closeModal('stockModal')">Cancel</button>
            <button class="btn btn-primary" onclick="saveStockAdjust()"><i class="fas fa-check"></i> Update</button>
        </div>
    </div>
</div>

<script>
let currentPage = 1;
const perPage = 20;

function searchMedicines(page = 1) {
    currentPage = page;
    const search = $('#searchInput').val();
    const category = $('#filterCategory').val();
    const stockFilter = $('#filterStock').val();
    
    $('#medicinesTable').html('<tr><td colspan="13"><div class="loading"><i class="fas fa-spinner spinner"></i> Loading...</div></td></tr>');
    
    $.get('../ajax/medicines.php', { action: 'list', search, category, stock_filter: stockFilter, page, per_page: perPage }, function(data) {
        if (data.success) {
            renderTable(data.medicines);
            renderPagination(data.total, page);
            $('#medicineCount').text(data.total + ' medicines');
        }
    }, 'json');
}

function renderTable(medicines) {
    if (!medicines.length) {
        $('#medicinesTable').html('<tr><td colspan="13"><div class="empty-state"><i class="fas fa-pills"></i><p>No medicines found</p></div></td></tr>');
        return;
    }
    let html = '';
    medicines.forEach((m, i) => {
        const stockClass = m.stock_quantity == 0 ? 'badge-danger' : (m.stock_quantity <= m.min_stock_alert ? 'badge-warning' : 'badge-success');
        const statusBadge = m.is_active == 1 ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-secondary">Inactive</span>';
        html += `<tr>
            <td>${(currentPage-1)*perPage + i + 1}</td>
            <td><strong>${escHtml(m.name)}</strong>${m.is_prescription_required==1 ? ' <span class="badge badge-warning" style="font-size:10px">Rx</span>' : ''}</td>
            <td>${escHtml(m.generic_name || '-')}</td>
            <td>${escHtml(m.category_name || '-')}</td>
            <td>${escHtml(m.strength || '-')}</td>
            <td>${escHtml(m.unit)}</td>
            <td>Rs. ${parseFloat(m.purchase_price).toFixed(2)}</td>
            <td><strong>Rs. ${parseFloat(m.sale_price).toFixed(2)}</strong></td>
            <td><span class="badge ${stockClass}">${m.stock_quantity}</span></td>
            <td>${escHtml(m.rack_location || '-')}</td>
            <td>${m.is_prescription_required==1 ? '<i class="fas fa-check-circle" style="color:var(--warning)"></i>' : '-'}</td>
            <td>${statusBadge}</td>
            <td>
                <button class="btn btn-warning btn-sm" onclick="editMedicine(${m.id})" title="Edit"><i class="fas fa-edit"></i></button>
                <button class="btn btn-info btn-sm" onclick="openStockAdjust(${m.id},'${escHtml(m.name)}',${m.stock_quantity})" title="Adjust Stock"><i class="fas fa-boxes"></i></button>
                <button class="btn btn-danger btn-sm" onclick="Swal.fire({title:'Delete this medicine?',text:'This action cannot be undone.',icon:'warning',showCancelButton:true,confirmButtonColor:'#e3342f',cancelButtonColor:'#6c757d',confirmButtonText:'Yes, delete!'}).then(r=>{if(r.isConfirmed)deleteMedicine(${m.id})})" title="Delete"><i class="fas fa-trash"></i></button>
            </td>
        </tr>`;
    });
    $('#medicinesTable').html(html);
}

function renderPagination(total, page) {
    const pages = Math.ceil(total / perPage);
    let html = '';
    for (let i = 1; i <= pages; i++) {
        html += `<button class="page-btn ${i===page?'active':''}" onclick="searchMedicines(${i})">${i}</button>`;
    }
    $('#pagination').html(html);
}

function openAddMedicine() {
    $('#modalTitle').html('<i class="fas fa-plus"></i> Add Medicine');
    $('#medicineForm')[0].reset();
    $('#med_id').val('');
    openModal('medicineModal');
}

function editMedicine(id) {
    $.get('../ajax/medicines.php', { action: 'get', id }, function(data) {
        if (data.success) {
            const m = data.medicine;
            $('#modalTitle').html('<i class="fas fa-edit"></i> Edit Medicine');
            $('#med_id').val(m.id);
            $('#med_name').val(m.name);
            $('#med_generic').val(m.generic_name || '');
            $('#med_category').val(m.category_id || '');
            $('#med_supplier').val(m.supplier_id || '');
            $('#med_unit').val(m.unit);
            $('#med_strength').val(m.strength || '');
            $('#med_purchase').val(m.purchase_price);
            $('#med_sale').val(m.sale_price);
            $('#med_stock').val(m.stock_quantity);
            $('#med_min_stock').val(m.min_stock_alert);
            $('#med_rack').val(m.rack_location || '');
            $('#med_rx').val(m.is_prescription_required);
            $('#med_desc').val(m.description || '');
            openModal('medicineModal');
        }
    }, 'json');
}

function saveMedicine(e) {
    e.preventDefault();
    const btn = $('#saveMedBtn');
    btn.prop('disabled', true).html('<i class="fas fa-spinner spinner"></i> Saving...');
    $.post('../ajax/medicines.php', $('#medicineForm').serialize() + '&action=save', function(data) {
        if (data.success) {
            toastr.success(data.message);
            closeModal('medicineModal');
            searchMedicines(currentPage);
        } else {
            toastr.error(data.message);
        }
        btn.prop('disabled', false).html('<i class="fas fa-save"></i> Save Medicine');
    }, 'json');
}

function deleteMedicine(id) {
    $.post('../ajax/medicines.php', { action: 'delete', id }, function(data) {
        if (data.success) { toastr.success(data.message); searchMedicines(currentPage); }
        else toastr.error(data.message);
    }, 'json');
}

function openStockAdjust(id, name, currentQty) {
    $('#stock_med_id').val(id);
    $('#stockMedName').text(name);
    $('#currentStock').text(currentQty);
    $('#stockQty').val(1);
    $('#stockReason').val('');
    openModal('stockModal');
}

function saveStockAdjust() {
    const id = $('#stock_med_id').val();
    const type = $('#stockType').val();
    const qty = $('#stockQty').val();
    const reason = $('#stockReason').val();
    $.post('../ajax/medicines.php', { action: 'adjust_stock', id, type, qty, reason }, function(data) {
        if (data.success) {
            toastr.success(data.message);
            closeModal('stockModal');
            searchMedicines(currentPage);
        } else toastr.error(data.message);
    }, 'json');
}

function escHtml(str) {
    if (!str) return '';
    return str.toString().replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

// Initial load
searchMedicines();
</script>
<?php renderFooter(); ?>