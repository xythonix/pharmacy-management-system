<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
require_once '../includes/layout.php';

$db = getDB();
$salesmen = $db->query("SELECT id, full_name FROM users WHERE role='salesman' AND is_active=1")->fetchAll();

renderHeader('Sales History', 'admin');
?>
<div class="d-flex justify-between align-center mb-3 flex-wrap gap-2">
    <div class="d-flex gap-2 flex-wrap align-center">
        <div class="search-bar" style="width:220px">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" class="form-control" placeholder="Invoice or customer..." onkeyup="loadSales()">
        </div>
        <input type="date" id="dateFrom" class="form-control" style="width:145px" onchange="loadSales()" value="<?= date('Y-m-01') ?>">
        <input type="date" id="dateTo" class="form-control" style="width:145px" onchange="loadSales()" value="<?= date('Y-m-d') ?>">
        <select id="salesmanFilter" class="form-select" style="width:160px" onchange="loadSales()">
            <option value="">All Salesmen</option>
            <?php foreach ($salesmen as $s): ?><option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['full_name']) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="d-flex gap-2">
        <span class="badge badge-success" id="totalBadge" style="font-size:13px; padding:8px 14px"></span>
        <a href="pos.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Sale</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-receipt" style="color:var(--green)"></i> Sales Records</h3>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Invoice No</th><th>Customer</th><th>Salesman</th><th>Subtotal</th><th>Discount</th><th>Total</th><th>Paid</th><th>Method</th><th>Status</th><th>Doctor</th><th>Date & Time</th><th>Actions</th></tr></thead>
            <tbody id="salesTable"><tr><td colspan="13"><div class="loading"><i class="fas fa-spinner spinner"></i></div></td></tr></tbody>
        </table>
    </div>
    <div class="card-body" style="border-top:1px solid var(--border); display:flex; justify-content:space-between; align-items:center">
        <div id="salesStats" style="font-size:13px; color:var(--text-muted)"></div>
        <div id="pagination" class="pagination"></div>
    </div>
</div>

<!-- Sale Detail Modal -->
<div class="modal-overlay" id="saleDetailModal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h4><i class="fas fa-receipt"></i> Sale Details</h4>
            <button class="modal-close" onclick="closeModal('saleDetailModal')">&times;</button>
        </div>
        <div class="modal-body" id="saleDetailBody">Loading...</div>
        <div class="modal-footer">
            <button class="btn btn-light" onclick="closeModal('saleDetailModal')">Close</button>
            <a id="printInvoiceBtn" href="#" target="_blank" class="btn btn-info"><i class="fas fa-print"></i> Print Invoice</a>
        </div>
    </div>
</div>

<script>
let currentPage = 1;
const perPage = 20;

function loadSales(page = 1) {
    currentPage = page;
    $('#salesTable').html('<tr><td colspan="13"><div class="loading"><i class="fas fa-spinner spinner"></i></div></td></tr>');
    $.get('../ajax/sales.php', {
        action: 'list',
        search: $('#searchInput').val(),
        date_from: $('#dateFrom').val(),
        date_to: $('#dateTo').val(),
        salesman_id: $('#salesmanFilter').val(),
        page, per_page: perPage
    }, function(data) {
        if (data.success) {
            renderSales(data.sales, data.total);
            renderPagination(data.total, page);
        }
    }, 'json');
}

function renderSales(sales, total) {
    if (!sales.length) {
        $('#salesTable').html('<tr><td colspan="13"><div class="empty-state"><i class="fas fa-receipt"></i><p>No sales found</p></div></td></tr>');
        $('#salesStats').text('');
        $('#totalBadge').text('');
        return;
    }
    let totalAmt = sales.reduce((s,i) => s + parseFloat(i.total_amount), 0);
    $('#totalBadge').text('Total: Rs. ' + totalAmt.toLocaleString('en-PK', {minimumFractionDigits:2}));
    $('#salesStats').text('Showing ' + sales.length + ' of ' + total + ' records');
    
    let html = sales.map((s, i) => {
        const badges = { paid: 'success', partial: 'warning', credit: 'danger' };
        const statusBadge = `<span class="badge badge-${badges[s.payment_status]||'secondary'}">${s.payment_status.charAt(0).toUpperCase()+s.payment_status.slice(1)}</span>`;
        const dt = new Date(s.created_at);
        const dateStr = dt.toLocaleDateString('en-PK', {day:'2-digit',month:'2-digit',year:'numeric'});
        const timeStr = dt.toLocaleTimeString('en-PK', {hour:'2-digit',minute:'2-digit',hour12:true});
        return `<tr>
            <td>${(currentPage-1)*perPage+i+1}</td>
            <td><strong style="color:var(--green)">${esc(s.invoice_no)}</strong></td>
            <td>${esc(s.customer_name||'Walk-in')}</td>
            <td>${esc(s.salesman_name||'-')}</td>
            <td>Rs. ${parseFloat(s.subtotal).toFixed(2)}</td>
            <td>${s.discount_percent > 0 ? s.discount_percent+'%' : '-'}</td>
            <td><strong>Rs. ${parseFloat(s.total_amount).toFixed(2)}</strong></td>
            <td>Rs. ${parseFloat(s.paid_amount).toFixed(2)}</td>
            <td>${s.payment_method}</td>
            <td>${statusBadge}</td>
            <td>${esc(s.doctor_name||'-')}</td>
            <td style="font-size:12px">${dateStr}<br>${timeStr}</td>
            <td>
                <button class="btn btn-info btn-sm" onclick="viewSale(${s.id})" title="View"><i class="fas fa-eye"></i></button>
                <button class="btn btn-secondary btn-sm" onclick="window.open('print_invoice.php?id=${s.id}','_blank','width=900,height=700,menubar=yes,toolbar=yes,scrollbars=yes')" title="Print"><i class="fas fa-print"></i></button>
                <button class="btn btn-danger btn-sm" onclick="Swal.fire({title:'Delete this sale?',text:'Stock will be restored. This action cannot be undone.',icon:'warning',showCancelButton:true,confirmButtonColor:'#e3342f',cancelButtonColor:'#6c757d',confirmButtonText:'Yes, delete!'}).then(r=>{if(r.isConfirmed)deleteSale(${s.id})})" title="Delete"><i class="fas fa-trash"></i></button>
            </td>
        </tr>`;
    }).join('');
    $('#salesTable').html(html);
}

function renderPagination(total, page) {
    const pages = Math.ceil(total/perPage);
    let html = '';
    for (let i = 1; i <= pages; i++) html += `<button class="page-btn ${i===page?'active':''}" onclick="loadSales(${i})">${i}</button>`;
    $('#pagination').html(html);
}

function viewSale(id) {
    $('#saleDetailBody').html('<div class="loading"><i class="fas fa-spinner spinner"></i> Loading...</div>');
    openModal('saleDetailModal');
    $('#printInvoiceBtn').attr('href', 'print_invoice.php?id=' + id);
    $.get('../ajax/sales.php', { action: 'get', id }, function(data) {
        if (data.success) renderSaleDetail(data.sale, data.items);
    }, 'json');
}

function renderSaleDetail(sale, items) {
    const badges = { paid: 'success', partial: 'warning', credit: 'danger' };
    let html = `
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px">
        <div><strong>Invoice:</strong> ${esc(sale.invoice_no)}<br><strong>Date:</strong> ${new Date(sale.created_at).toLocaleString('en-PK')}</div>
        <div><strong>Customer:</strong> ${esc(sale.customer_name||'Walk-in')}<br><strong>Salesman:</strong> ${esc(sale.salesman_name||'-')}</div>
        ${sale.doctor_name ? `<div><strong>Doctor:</strong> ${esc(sale.doctor_name)}</div>` : ''}
        ${sale.notes ? `<div><strong>Notes:</strong> ${esc(sale.notes)}</div>` : ''}
    </div>
    <table style="width:100%;border-collapse:collapse">
        <thead><tr style="background:#f8fafb">
            <th style="padding:8px;text-align:left;font-size:12px;border-bottom:2px solid var(--border)">#</th>
            <th style="padding:8px;text-align:left;font-size:12px;border-bottom:2px solid var(--border)">Medicine</th>
            <th style="padding:8px;text-align:right;font-size:12px;border-bottom:2px solid var(--border)">Price</th>
            <th style="padding:8px;text-align:center;font-size:12px;border-bottom:2px solid var(--border)">Qty</th>
            <th style="padding:8px;text-align:right;font-size:12px;border-bottom:2px solid var(--border)">Total</th>
        </tr></thead>
        <tbody>
        ${items.map((it,i)=>`<tr style="border-bottom:1px solid var(--border)">
            <td style="padding:8px">${i+1}</td>
            <td style="padding:8px">${esc(it.medicine_name)}</td>
            <td style="padding:8px;text-align:right">Rs. ${parseFloat(it.unit_price).toFixed(2)}</td>
            <td style="padding:8px;text-align:center">${it.quantity}</td>
            <td style="padding:8px;text-align:right"><strong>Rs. ${parseFloat(it.total_price).toFixed(2)}</strong></td>
        </tr>`).join('')}
        </tbody>
    </table>
    <div style="margin-top:12px;text-align:right;font-size:14px">
        <div>Subtotal: Rs. ${parseFloat(sale.subtotal).toFixed(2)}</div>
        ${sale.discount_amount>0?`<div style="color:var(--danger)">Discount (${sale.discount_percent}%): -Rs. ${parseFloat(sale.discount_amount).toFixed(2)}</div>`:''}
        ${sale.tax_amount>0?`<div>Tax: Rs. ${parseFloat(sale.tax_amount).toFixed(2)}</div>`:''}
        <div style="font-size:18px;font-weight:800;color:var(--green);margin-top:8px">Total: Rs. ${parseFloat(sale.total_amount).toFixed(2)}</div>
        <div>Paid: Rs. ${parseFloat(sale.paid_amount).toFixed(2)} (${sale.payment_method})</div>
        <span class="badge badge-${badges[sale.payment_status]||'secondary'}" style="margin-top:6px">${sale.payment_status}</span>
    </div>`;
    $('#saleDetailBody').html(html);
}

function deleteSale(id) {
    $.post('../ajax/sales.php', { action: 'delete', id }, function(data) {
        if (data.success) { toastr.success(data.message); loadSales(currentPage); }
        else toastr.error(data.message);
    }, 'json');
}

function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

loadSales();
</script>
<?php renderFooter(); ?>