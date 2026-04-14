<?php
require_once '../includes/config.php';
requireLogin('../index.php');
if (isAdmin()) { header('Location: ../admin/customers.php'); exit; }
require_once '../includes/layout.php';
renderHeader('Customers', 'salesman');
?>
<div class="search-bar mb-3" style="width:280px">
    <i class="fas fa-search"></i>
    <input type="text" id="searchInput" class="form-control" placeholder="Search by name or phone..." onkeyup="loadCustomers()">
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-users" style="color:var(--green)"></i> Customers</h3>
        <span id="custCount" class="badge badge-info"></span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Name</th><th>Phone</th><th>City</th><th>Outstanding Balance</th></tr></thead>
            <tbody id="custsTable"><tr><td colspan="5"><div class="loading"><i class="fas fa-spinner spinner"></i></div></td></tr></tbody>
        </table>
    </div>
</div>

<script>
function loadCustomers() {
    $.get('../ajax/customers.php', { action:'list', search:$('#searchInput').val() }, function(data) {
        if (!data.customers.length) { $('#custsTable').html('<tr><td colspan="5"><div class="empty-state"><i class="fas fa-users"></i><p>No customers</p></div></td></tr>'); return; }
        $('#custCount').text(data.customers.length+' customers');
        let html = data.customers.map((c,i) => `<tr>
            <td>${i+1}</td>
            <td><strong>${esc(c.name)}</strong></td>
            <td>${esc(c.phone||'-')}</td>
            <td>${esc(c.city||'-')}</td>
            <td style="color:${c.outstanding_balance>0?'var(--danger)':'var(--green)'};font-weight:700">Rs. ${parseFloat(c.outstanding_balance).toFixed(2)}</td>
        </tr>`).join('');
        $('#custsTable').html(html);
    }, 'json');
}
function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
loadCustomers();
</script>
<?php renderFooter(); ?>
