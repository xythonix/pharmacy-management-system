<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
require_once '../includes/layout.php';
renderHeader('Suppliers', 'admin');
?>
<div class="d-flex justify-between align-center mb-3">
    <div class="search-bar" style="width:280px">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" class="form-control" placeholder="Search suppliers..." onkeyup="loadSuppliers()">
    </div>
    <button class="btn btn-primary" onclick="openAdd()"><i class="fas fa-plus"></i> Add Supplier</button>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-truck" style="color:var(--green)"></i> Suppliers</h3>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Name</th><th>Contact Person</th><th>Phone</th><th>City</th><th>Medicines</th><th>Actions</th></tr></thead>
            <tbody id="suppTable"><tr><td colspan="7"><div class="loading"><i class="fas fa-spinner spinner"></i></div></td></tr></tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="suppModal">
    <div class="modal">
        <div class="modal-header">
            <h4 id="suppTitle"><i class="fas fa-truck"></i> Add Supplier</h4>
            <button class="modal-close" onclick="closeModal('suppModal')">&times;</button>
        </div>
        <form onsubmit="saveSupp(event)">
            <div class="modal-body">
                <input type="hidden" id="supp_id" name="id">
                <div class="form-row">
                    <div class="form-group"><label>Supplier Name *</label><input type="text" class="form-control" name="name" id="supp_name" required></div>
                    <div class="form-group"><label>Contact Person</label><input type="text" class="form-control" name="contact_person" id="supp_contact"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Phone 1</label><input type="text" class="form-control" name="phone" id="supp_phone"></div>
                    <div class="form-group"><label>Phone 2</label><input type="text" class="form-control" name="phone2" id="supp_phone2"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Email</label><input type="email" class="form-control" name="email" id="supp_email"></div>
                    <div class="form-group"><label>City</label><input type="text" class="form-control" name="city" id="supp_city"></div>
                </div>
                <div class="form-group"><label>Address</label><textarea class="form-control" name="address" id="supp_address" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick="closeModal('suppModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>

<script>
function loadSuppliers() {
    $.get('../ajax/customers.php', { action: 'sup_list', search: $('#searchInput').val() }, function(data) {
        if (!data.suppliers.length) { $('#suppTable').html('<tr><td colspan="7"><div class="empty-state"><i class="fas fa-truck"></i><p>No suppliers</p></div></td></tr>'); return; }
        let html = data.suppliers.map((s, i) => `<tr>
            <td>${i+1}</td>
            <td><strong>${esc(s.name)}</strong></td>
            <td>${esc(s.contact_person||'-')}</td>
            <td>${esc(s.phone||'-')}${s.phone2?'<br><small>'+esc(s.phone2)+'</small>':''}</td>
            <td>${esc(s.city||'-')}</td>
            <td><span class="badge badge-info">${s.med_count}</span></td>
            <td>
                <button class="btn btn-warning btn-sm" onclick="editSupp(${s.id})"><i class="fas fa-edit"></i></button>
                <button class="btn btn-danger btn-sm" onclick="Swal.fire({title:'Delete supplier?',text:'This action cannot be undone.',icon:'warning',showCancelButton:true,confirmButtonColor:'#e3342f',cancelButtonColor:'#6c757d',confirmButtonText:'Yes, delete!'}).then(r=>{if(r.isConfirmed)deleteSupp(${s.id})})"><i class="fas fa-trash"></i></button>
            </td>
        </tr>`).join('');
        $('#suppTable').html(html);
    }, 'json');
}
function openAdd() {
    $('#suppTitle').html('<i class="fas fa-plus"></i> Add Supplier');
    $('#supp_id,#supp_name,#supp_contact,#supp_phone,#supp_phone2,#supp_email,#supp_city,#supp_address').val('');
    openModal('suppModal');
}
function editSupp(id) {
    $.get('../ajax/customers.php', { action: 'sup_get', id }, function(data) {
        const s = data.supplier;
        $('#suppTitle').html('<i class="fas fa-edit"></i> Edit Supplier');
        $('#supp_id').val(s.id); $('#supp_name').val(s.name); $('#supp_contact').val(s.contact_person||'');
        $('#supp_phone').val(s.phone||''); $('#supp_phone2').val(s.phone2||''); $('#supp_email').val(s.email||'');
        $('#supp_city').val(s.city||''); $('#supp_address').val(s.address||'');
        openModal('suppModal');
    }, 'json');
}
function saveSupp(e) {
    e.preventDefault();
    $.post('../ajax/customers.php', $(e.target).serialize() + '&action=sup_save', function(data) {
        if (data.success) { toastr.success(data.message); closeModal('suppModal'); loadSuppliers(); }
        else toastr.error(data.message);
    }, 'json');
}
function deleteSupp(id) {
    $.post('../ajax/customers.php', { action: 'sup_delete', id }, function(data) {
        if (data.success) { toastr.success(data.message); loadSuppliers(); }
        else toastr.error(data.message);
    }, 'json');
}
function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
loadSuppliers();
</script>
<?php renderFooter(); ?>