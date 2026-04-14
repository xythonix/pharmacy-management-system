<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
require_once '../includes/layout.php';
renderHeader('Expenses', 'admin');
?>
<div class="d-flex justify-between align-center mb-3 flex-wrap gap-2">
    <div class="d-flex gap-2">
        <input type="date" id="dateFrom" class="form-control" style="width:145px" value="<?= date('Y-m-01') ?>" onchange="loadExpenses()">
        <input type="date" id="dateTo" class="form-control" style="width:145px" value="<?= date('Y-m-d') ?>" onchange="loadExpenses()">
    </div>
    <button class="btn btn-primary" onclick="openAdd()"><i class="fas fa-plus"></i> Add Expense</button>
</div>
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-money-bill-wave" style="color:var(--danger)"></i> Expenses</h3>
        <span id="expSummary" class="badge badge-danger"></span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Category</th><th>Description</th><th>Amount</th><th>Date</th><th>Added By</th><th>Actions</th></tr></thead>
            <tbody id="expTable"><tr><td colspan="7"><div class="loading"><i class="fas fa-spinner spinner"></i></div></td></tr></tbody>
        </table>
    </div>
</div>
<div class="modal-overlay" id="expModal">
    <div class="modal modal-sm">
        <div class="modal-header">
            <h4 id="expTitle"><i class="fas fa-plus"></i> Add Expense</h4>
            <button class="modal-close" onclick="closeModal('expModal')">&times;</button>
        </div>
        <form onsubmit="saveExp(event)">
            <div class="modal-body">
                <input type="hidden" id="exp_id" name="id">
                <div class="form-group">
                    <label>Category *</label>
                    <select class="form-select" name="category" id="exp_cat" required>
                        <option value="">-- Select --</option>
                        <option>Rent</option><option>Electricity</option><option>Water</option>
                        <option>Salary</option><option>Repair & Maintenance</option>
                        <option>Transport</option><option>Stationery</option>
                        <option>Medicine Purchase</option><option>Miscellaneous</option>
                    </select>
                </div>
                <div class="form-group"><label>Description</label><textarea class="form-control" name="description" id="exp_desc" rows="2"></textarea></div>
                <div class="form-row">
                    <div class="form-group"><label>Amount (Rs.) *</label><input type="number" class="form-control" name="amount" id="exp_amt" step="0.01" min="0" required></div>
                    <div class="form-group"><label>Date *</label><input type="date" class="form-control" name="expense_date" id="exp_date" value="<?= date('Y-m-d') ?>" required></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick="closeModal('expModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>
<script>
function loadExpenses() {
    $.get('../ajax/expenses.php', { action: 'list', date_from: $('#dateFrom').val(), date_to: $('#dateTo').val() }, function(data) {
        if (!data.expenses.length) { $('#expTable').html('<tr><td colspan="7"><div class="empty-state"><i class="fas fa-receipt"></i><p>No expenses</p></div></td></tr>'); $('#expSummary').text(''); return; }
        const total = data.expenses.reduce((s,e) => s+parseFloat(e.amount),0);
        $('#expSummary').text('Total: Rs. ' + total.toFixed(2));
        let html = data.expenses.map((e,i) => `<tr>
            <td>${i+1}</td>
            <td><span class="badge badge-secondary">${esc(e.category)}</span></td>
            <td>${esc(e.description||'-')}</td>
            <td><strong style="color:var(--danger)">Rs. ${parseFloat(e.amount).toFixed(2)}</strong></td>
            <td>${new Date(e.expense_date+'T00:00:00').toLocaleDateString('en-PK')}</td>
            <td>${esc(e.added_by_name||'-')}</td>
            <td>
                <button class="btn btn-warning btn-sm" onclick="editExp(${e.id})"><i class="fas fa-edit"></i></button>
                <button class="btn btn-danger btn-sm" onclick="Swal.fire({title:'Delete expense?',text:'This action cannot be undone.',icon:'warning',showCancelButton:true,confirmButtonColor:'#e3342f',cancelButtonColor:'#6c757d',confirmButtonText:'Yes, delete!'}).then(r=>{if(r.isConfirmed)deleteExp(${e.id})})"><i class="fas fa-trash"></i></button>
            </td>
        </tr>`).join('');
        $('#expTable').html(html);
    }, 'json');
}
function openAdd() {
    $('#expTitle').html('<i class="fas fa-plus"></i> Add Expense');
    $('#exp_id').val(''); $('#exp_cat').val(''); $('#exp_desc').val(''); $('#exp_amt').val(''); $('#exp_date').val('<?= date('Y-m-d') ?>');
    openModal('expModal');
}
function editExp(id) {
    $.get('../ajax/expenses.php', { action: 'get', id }, function(data) {
        const e = data.expense;
        $('#expTitle').html('<i class="fas fa-edit"></i> Edit Expense');
        $('#exp_id').val(e.id); $('#exp_cat').val(e.category); $('#exp_desc').val(e.description||''); $('#exp_amt').val(e.amount); $('#exp_date').val(e.expense_date);
        openModal('expModal');
    }, 'json');
}
function saveExp(ev) {
    ev.preventDefault();
    $.post('../ajax/expenses.php', $(ev.target).serialize() + '&action=save', function(data) {
        if (data.success) { toastr.success(data.message); closeModal('expModal'); loadExpenses(); }
        else toastr.error(data.message);
    }, 'json');
}
function deleteExp(id) {
    $.post('../ajax/expenses.php', { action: 'delete', id }, function(data) {
        if (data.success) { toastr.success(data.message); loadExpenses(); }
        else toastr.error(data.message);
    }, 'json');
}
function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
loadExpenses();
</script>
<?php renderFooter(); ?>