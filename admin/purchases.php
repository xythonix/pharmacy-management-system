<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
require_once '../includes/layout.php';

$db = getDB();
$suppliers = $db->query("SELECT * FROM suppliers WHERE is_active=1 ORDER BY name")->fetchAll();
$medicines = $db->query("SELECT id, name, unit, purchase_price FROM medicines WHERE is_active=1 ORDER BY name")->fetchAll();

renderHeader('Purchases', 'admin');
?>
<div class="d-flex justify-between align-center mb-3">
    <div class="d-flex gap-2">
        <input type="date" id="dateFrom" class="form-control" style="width:145px" value="<?= date('Y-m-01') ?>" onchange="loadPurchases()">
        <input type="date" id="dateTo" class="form-control" style="width:145px" value="<?= date('Y-m-d') ?>" onchange="loadPurchases()">
    </div>
    <button class="btn btn-primary" onclick="openAdd()"><i class="fas fa-plus"></i> New Purchase</button>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-shopping-cart" style="color:var(--green)"></i> Purchase Records</h3>
        <span id="purchaseSummary" class="badge badge-info"></span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Invoice No</th><th>Supplier</th><th>Total</th><th>Paid</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody id="purchTable"><tr><td colspan="8"><div class="loading"><i class="fas fa-spinner spinner"></i></div></td></tr></tbody>
        </table>
    </div>
</div>

<!-- New Purchase Modal -->
<div class="modal-overlay" id="purchModal">
    <div class="modal modal-xl">
        <div class="modal-header">
            <h4><i class="fas fa-shopping-cart"></i> New Purchase Entry</h4>
            <button class="modal-close" onclick="closeModal('purchModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="form-row">
                <div class="form-group">
                    <label>Supplier</label>
                    <select class="form-select" id="p_supplier">
                        <option value="">-- Select Supplier --</option>
                        <?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>" data-name="<?= htmlspecialchars($s['name']) ?>"><?= htmlspecialchars($s['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Supplier Invoice No</label>
                    <input type="text" class="form-control" id="p_inv_no" placeholder="Supplier's invoice number">
                </div>
                <div class="form-group">
                    <label>Payment Status</label>
                    <select class="form-select" id="p_pay_status">
                        <option value="paid">Paid</option>
                        <option value="credit">Credit</option>
                        <option value="partial">Partial</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Notes</label>
                <input type="text" class="form-control" id="p_notes" placeholder="Optional notes">
            </div>
            
            <h4 style="margin:16px 0 10px; font-size:15px">Purchase Items</h4>
            <div class="d-flex gap-2 align-center mb-2">
                <select class="form-select" id="addMedSelect" style="flex:1">
                    <option value="">-- Select Medicine to Add --</option>
                    <?php foreach ($medicines as $m): ?>
                    <option value="<?= $m['id'] ?>" data-name="<?= htmlspecialchars($m['name']) ?>" data-price="<?= $m['purchase_price'] ?>" data-unit="<?= htmlspecialchars($m['unit']) ?>"><?= htmlspecialchars($m['name']) ?> (<?= htmlspecialchars($m['unit']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="btn btn-primary" onclick="addPurchaseItem()"><i class="fas fa-plus"></i> Add</button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Medicine</th><th>Batch No</th><th>Expiry</th><th>Qty</th><th>Unit Cost (Rs.)</th><th>Total</th><th></th></tr></thead>
                    <tbody id="purchItems"><tr><td colspan="7" class="text-center text-muted" style="padding:20px">Add medicines above</td></tr></tbody>
                </table>
            </div>
            <div style="text-align:right; margin-top:12px; font-size:16px; font-weight:800; color:var(--green)">
                Total: Rs. <span id="purchTotal">0.00</span>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-light" onclick="closeModal('purchModal')">Cancel</button>
            <button class="btn btn-primary" onclick="savePurchase()"><i class="fas fa-save"></i> Save Purchase</button>
        </div>
    </div>
</div>

<script>
let purchItems = [];

function loadPurchases() {
    $.get('../ajax/purchases.php', { action: 'list', date_from: $('#dateFrom').val(), date_to: $('#dateTo').val() }, function(data) {
        if (!data.purchases.length) {
            $('#purchTable').html('<tr><td colspan="8"><div class="empty-state"><i class="fas fa-shopping-cart"></i><p>No purchases found</p></div></td></tr>');
            $('#purchaseSummary').text('');
            return;
        }
        const total = data.purchases.reduce((s,p) => s+parseFloat(p.total_amount),0);
        $('#purchaseSummary').text('Total: Rs. ' + total.toFixed(0));
        let html = data.purchases.map((p,i) => `<tr>
            <td>${i+1}</td>
            <td><strong>${esc(p.invoice_no)}</strong></td>
            <td>${esc(p.supplier_name||'Walk-in')}</td>
            <td><strong>Rs. ${parseFloat(p.total_amount).toFixed(2)}</strong></td>
            <td>Rs. ${parseFloat(p.paid_amount).toFixed(2)}</td>
            <td><span class="badge badge-${p.payment_status==='paid'?'success':p.payment_status==='partial'?'warning':'danger'}">${p.payment_status}</span></td>
            <td style="font-size:12px">${new Date(p.created_at).toLocaleDateString('en-PK')}</td>
            <td>
                <button class="btn btn-info btn-sm" onclick="viewPurchase(${p.id})"><i class="fas fa-eye"></i></button>
                <button class="btn btn-danger btn-sm" onclick="Swal.fire({title:'Delete this purchase?',text:'This action cannot be undone.',icon:'warning',showCancelButton:true,confirmButtonColor:'#e3342f',cancelButtonColor:'#6c757d',confirmButtonText:'Yes, delete!'}).then(r=>{if(r.isConfirmed)deletePurchase(${p.id})})"><i class="fas fa-trash"></i></button>
            </td>
        </tr>`).join('');
        $('#purchTable').html(html);
    }, 'json');
}

function openAdd() {
    purchItems = [];
    $('#p_supplier').val(''); $('#p_inv_no').val(''); $('#p_pay_status').val('paid'); $('#p_notes').val('');
    renderPurchItems();
    openModal('purchModal');
}

function addPurchaseItem() {
    const sel = $('#addMedSelect')[0];
    const opt = sel.options[sel.selectedIndex];
    if (!opt.value) { toastr.warning('Select a medicine'); return; }
    const existing = purchItems.find(i => i.id == opt.value);
    if (existing) { existing.qty++; existing.total = existing.qty * existing.cost; }
    else {
        purchItems.push({ id: opt.value, name: opt.getAttribute('data-name'), unit: opt.getAttribute('data-unit'), batch: '', expiry: '', qty: 1, cost: parseFloat(opt.getAttribute('data-price')), total: parseFloat(opt.getAttribute('data-price')) });
    }
    renderPurchItems();
}

function renderPurchItems() {
    if (!purchItems.length) {
        $('#purchItems').html('<tr><td colspan="7" class="text-center text-muted" style="padding:20px">Add medicines above</td></tr>');
        $('#purchTotal').text('0.00');
        return;
    }
    let html = purchItems.map((it,i) => `<tr>
        <td><strong>${esc(it.name)}</strong><br><small>${esc(it.unit)}</small></td>
        <td><input class="form-control" style="width:100px;padding:5px" placeholder="Batch#" value="${esc(it.batch)}" onchange="purchItems[${i}].batch=this.value"></td>
        <td><input type="date" class="form-control" style="width:130px;padding:5px" value="${it.expiry}" onchange="purchItems[${i}].expiry=this.value"></td>
        <td><input type="number" class="form-control" style="width:70px;padding:5px;text-align:center" value="${it.qty}" min="1" onchange="setPurchQty(${i},this.value)"></td>
        <td><input type="number" class="form-control" style="width:100px;padding:5px" value="${it.cost}" step="0.01" min="0" onchange="setPurchCost(${i},this.value)"></td>
        <td><strong style="color:var(--green)">Rs. ${it.total.toFixed(2)}</strong></td>
        <td><button class="btn btn-danger btn-sm" onclick="removePurchItem(${i})"><i class="fas fa-times"></i></button></td>
    </tr>`).join('');
    $('#purchItems').html(html);
    const total = purchItems.reduce((s,i) => s+i.total, 0);
    $('#purchTotal').text(total.toFixed(2));
}

function setPurchQty(i, val) {
    purchItems[i].qty = parseInt(val)||1;
    purchItems[i].total = purchItems[i].qty * purchItems[i].cost;
    renderPurchItems();
}
function setPurchCost(i, val) {
    purchItems[i].cost = parseFloat(val)||0;
    purchItems[i].total = purchItems[i].qty * purchItems[i].cost;
    renderPurchItems();
}
function removePurchItem(i) { purchItems.splice(i,1); renderPurchItems(); }

function savePurchase() {
    if (!purchItems.length) { toastr.error('Add at least one item!'); return; }
    $.post('../ajax/purchases.php', {
        action: 'save',
        supplier_id: $('#p_supplier').val(),
        invoice_no: $('#p_inv_no').val(),
        payment_status: $('#p_pay_status').val(),
        notes: $('#p_notes').val(),
        items: JSON.stringify(purchItems)
    }, function(data) {
        if (data.success) { toastr.success(data.message); closeModal('purchModal'); loadPurchases(); }
        else toastr.error(data.message);
    }, 'json');
}

function viewPurchase(id) {
    $.get('../ajax/purchases.php', { action: 'get', id }, function(data) {
        if (!data.success) return;
        const p = data.purchase; const items = data.items;
        let msg = `Invoice: ${esc(p.invoice_no)}\nSupplier: ${esc(p.supplier_name||'-')}\nDate: ${new Date(p.created_at).toLocaleDateString('en-PK')}\n\nItems:\n`;
        items.forEach(it => msg += `${esc(it.medicine_name)} x${it.quantity} @ Rs.${it.unit_cost} = Rs.${it.total_cost}\n`);
        msg += `\nTotal: Rs. ${parseFloat(p.total_amount).toFixed(2)}`;
        Swal.fire({
            title: 'Purchase Details',
            html: `<pre style="text-align:left;font-size:13px;white-space:pre-wrap">${msg}</pre>`,
            icon: 'info',
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'Close'
        });
    }, 'json');
}

function deletePurchase(id) {
    $.post('../ajax/purchases.php', { action: 'delete', id }, function(data) {
        if (data.success) { toastr.success(data.message); loadPurchases(); }
        else toastr.error(data.message);
    }, 'json');
}

function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
loadPurchases();
</script>
<?php renderFooter(); ?>