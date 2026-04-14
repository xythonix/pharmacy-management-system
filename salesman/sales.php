<?php
require_once '../includes/config.php';
requireLogin('../index.php');
if (isAdmin()) { header('Location: ../admin/sales.php'); exit; }
require_once '../includes/layout.php';
renderHeader('My Sales', 'salesman');
?>
<div class="d-flex justify-between align-center mb-3 flex-wrap gap-2">
    <div class="d-flex gap-2 flex-wrap">
        <div class="search-bar" style="width:220px">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" class="form-control" placeholder="Invoice or customer..." onkeyup="loadSales()">
        </div>
        <input type="date" id="dateFrom" class="form-control" style="width:145px" onchange="loadSales()" value="<?= date('Y-m-01') ?>">
        <input type="date" id="dateTo" class="form-control" style="width:145px" onchange="loadSales()" value="<?= date('Y-m-d') ?>">
    </div>
    <div class="d-flex gap-2">
        <span class="badge badge-success" id="totalBadge" style="font-size:13px;padding:8px 14px"></span>
        <a href="pos.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Sale</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-receipt" style="color:var(--green)"></i> My Sales</h3>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Invoice No</th><th>Customer</th><th>Total</th><th>Paid</th><th>Method</th><th>Status</th><th>Doctor</th><th>Date & Time</th><th>Actions</th></tr></thead>
            <tbody id="salesTable"><tr><td colspan="10"><div class="loading"><i class="fas fa-spinner spinner"></i></div></td></tr></tbody>
        </table>
    </div>
    <div class="card-body" style="border-top:1px solid var(--border); display:flex; justify-content:space-between; align-items:center">
        <div id="salesStats" style="font-size:13px; color:var(--text-muted)"></div>
        <div id="pagination" class="pagination"></div>
    </div>
</div>

<script>
let currentPage = 1;
const perPage = 20;

function loadSales(page = 1) {
    currentPage = page;
    $('#salesTable').html('<tr><td colspan="10"><div class="loading"><i class="fas fa-spinner spinner"></i></div></td></tr>');
    $.get('../ajax/sales.php', { action:'list', search:$('#searchInput').val(), date_from:$('#dateFrom').val(), date_to:$('#dateTo').val(), page, per_page:perPage }, function(data) {
        if (data.success) { renderSales(data.sales, data.total); renderPagination(data.total, page); }
    }, 'json');
}

function renderSales(sales, total) {
    if (!sales.length) {
        $('#salesTable').html('<tr><td colspan="10"><div class="empty-state"><i class="fas fa-receipt"></i><p>No sales found</p></div></td></tr>');
        $('#totalBadge').text(''); $('#salesStats').text('');
        return;
    }
    let totalAmt = sales.reduce((s,i)=>s+parseFloat(i.total_amount),0);
    $('#totalBadge').text('Total: Rs. '+totalAmt.toLocaleString('en-PK',{minimumFractionDigits:2}));
    $('#salesStats').text('Showing '+sales.length+' of '+total+' records');
    const badges = {paid:'success',partial:'warning',credit:'danger'};
    let html = sales.map((s,i) => {
        const dt = new Date(s.created_at);
        return `<tr>
            <td>${(currentPage-1)*perPage+i+1}</td>
            <td><strong style="color:var(--green)">${esc(s.invoice_no)}</strong></td>
            <td>${esc(s.customer_name||'Walk-in')}</td>
            <td><strong>Rs. ${parseFloat(s.total_amount).toFixed(2)}</strong></td>
            <td>Rs. ${parseFloat(s.paid_amount).toFixed(2)}</td>
            <td>${s.payment_method}</td>
            <td><span class="badge badge-${badges[s.payment_status]||'secondary'}">${s.payment_status}</span></td>
            <td>${esc(s.doctor_name||'-')}</td>
            <td style="font-size:12px">${dt.toLocaleDateString('en-PK')}<br>${dt.toLocaleTimeString('en-PK',{hour:'2-digit',minute:'2-digit',hour12:true})}</td>
            <td>
                <button class="btn btn-info btn-sm" onclick="window.open('print_invoice.php?id=${s.id}','_blank','width=900,height=700,menubar=yes,toolbar=yes,scrollbars=yes')"><i class="fas fa-print"></i></button>
            </td>
        </tr>`;
    }).join('');
    $('#salesTable').html(html);
}

function renderPagination(total, page) {
    const pages = Math.ceil(total/perPage);
    let html = '';
    for (let i=1;i<=pages;i++) html += `<button class="page-btn ${i===page?'active':''}" onclick="loadSales(${i})">${i}</button>`;
    $('#pagination').html(html);
}

function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
loadSales();
</script>
<?php renderFooter(); ?>