<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
require_once '../includes/layout.php';
renderHeader('Categories', 'admin');
?>
<div class="d-flex justify-between align-center mb-3">
    <h3 style="font-size:16px; color:var(--text-muted)">Manage medicine categories</h3>
    <button class="btn btn-primary" onclick="openAdd()"><i class="fas fa-plus"></i> Add Category</button>
</div>
<div class="card">
    <div class="card-header"><h3><i class="fas fa-tags" style="color:var(--green)"></i> Categories</h3></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Category Name</th><th>Description</th><th>Medicines Count</th><th>Actions</th></tr></thead>
            <tbody id="catTable"><tr><td colspan="5"><div class="loading"><i class="fas fa-spinner spinner"></i></div></td></tr></tbody>
        </table>
    </div>
</div>
<div class="modal-overlay" id="catModal">
    <div class="modal modal-sm">
        <div class="modal-header">
            <h4 id="catTitle"><i class="fas fa-tag"></i> Add Category</h4>
            <button class="modal-close" onclick="closeModal('catModal')">&times;</button>
        </div>
        <form onsubmit="saveCat(event)">
            <div class="modal-body">
                <input type="hidden" id="cat_id" name="id">
                <div class="form-group"><label>Name *</label><input type="text" class="form-control" name="name" id="cat_name" required></div>
                <div class="form-group"><label>Description</label><textarea class="form-control" name="description" id="cat_desc" rows="3"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick="closeModal('catModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>
<script>
function loadCats() {
    $.get('../ajax/customers.php', { action: 'cat_list' }, function(data) {
        if (!data.categories.length) { $('#catTable').html('<tr><td colspan="5"><div class="empty-state"><i class="fas fa-tags"></i><p>No categories</p></div></td></tr>'); return; }
        let html = data.categories.map((c, i) => `<tr>
            <td>${i+1}</td>
            <td><strong>${esc(c.name)}</strong></td>
            <td>${esc(c.description||'-')}</td>
            <td><span class="badge badge-info">${c.med_count}</span></td>
            <td>
                <button class="btn btn-warning btn-sm" onclick="editCat(${c.id})"><i class="fas fa-edit"></i></button>
                <button class="btn btn-danger btn-sm" onclick="Swal.fire({title:'Delete category?',text:'This action cannot be undone.',icon:'warning',showCancelButton:true,confirmButtonColor:'#e3342f',cancelButtonColor:'#6c757d',confirmButtonText:'Yes, delete!'}).then(r=>{if(r.isConfirmed)deleteCat(${c.id})})"><i class="fas fa-trash"></i></button>
            </td>
        </tr>`).join('');
        $('#catTable').html(html);
    }, 'json');
}
function openAdd() {
    $('#catTitle').html('<i class="fas fa-plus"></i> Add Category');
    $('#cat_id').val(''); $('#cat_name').val(''); $('#cat_desc').val('');
    openModal('catModal');
}
function editCat(id) {
    $.get('../ajax/customers.php', { action: 'cat_get', id }, function(data) {
        const c = data.category;
        $('#catTitle').html('<i class="fas fa-edit"></i> Edit Category');
        $('#cat_id').val(c.id); $('#cat_name').val(c.name); $('#cat_desc').val(c.description||'');
        openModal('catModal');
    }, 'json');
}
function saveCat(e) {
    e.preventDefault();
    $.post('../ajax/customers.php', $(e.target).serialize() + '&action=cat_save', function(data) {
        if (data.success) { toastr.success(data.message); closeModal('catModal'); loadCats(); }
        else toastr.error(data.message);
    }, 'json');
}
function deleteCat(id) {
    $.post('../ajax/customers.php', { action: 'cat_delete', id }, function(data) {
        if (data.success) { toastr.success(data.message); loadCats(); }
        else toastr.error(data.message);
    }, 'json');
}
function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
loadCats();
</script>
<?php renderFooter(); ?>