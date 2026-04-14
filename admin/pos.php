<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
require_once '../includes/layout.php';

$db = getDB();
$tax_percent = getSetting('tax_percent') ?: 0;
$currency = getSetting('currency_symbol') ?: 'Rs.';

renderHeader('Point of Sale', 'admin');
?>
<div id="posArea">
<div style="display:grid; grid-template-columns: 1fr 380px; gap: 20px; height: calc(100vh - 130px);">
    
    <!-- LEFT: Products & Cart -->
    <div style="display:flex; flex-direction:column; gap: 16px; overflow-y:auto;">
        
        <!-- Medicine Search -->
        <div class="card">
            <div class="card-body" style="padding:14px">
                <div class="d-flex gap-2 align-center flex-wrap">
                    <div class="search-bar" style="flex:1; min-width:200px">
                        <i class="fas fa-search"></i>
                        <input type="text" id="medSearch" class="form-control" placeholder="Search medicine by name or generic name..." oninput="searchMeds(this.value)" autocomplete="off">
                    </div>
                    <div class="form-group" style="margin:0">
                        <input type="text" id="doctorName" class="form-control" placeholder="Doctor Name (optional)">
                    </div>
                </div>
                <div id="searchResults" style="margin-top:10px; display:none; max-height:200px; overflow-y:auto; border:1px solid var(--border); border-radius:8px; background:white; box-shadow: var(--shadow-lg);"></div>
            </div>
        </div>
        
        <!-- Cart Table -->
        <div class="card" style="flex:1">
            <div class="card-header">
                <h3><i class="fas fa-shopping-cart" style="color:var(--green)"></i> Sale Items</h3>
                <button class="btn btn-danger btn-sm" onclick="clearCart()"><i class="fas fa-trash"></i> Clear</button>
            </div>
            <div class="table-wrap" style="flex:1">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Medicine</th>
                            <th>Price</th>
                            <th>Qty</th>
                            <th>Disc%</th>
                            <th>Total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="cartBody">
                        <tr id="emptyCartRow">
                            <td colspan="7">
                                <div class="empty-state" style="padding:24px">
                                    <i class="fas fa-shopping-cart"></i>
                                    <p>Search and add medicines above</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- RIGHT: Billing Panel -->
    <div style="display:flex; flex-direction:column; gap:14px; overflow-y:auto;">
        
        <!-- Customer -->
        <div class="card">
            <div class="card-header" style="padding:12px 16px">
                <h3 style="font-size:14px"><i class="fas fa-user"></i> Customer</h3>
            </div>
            <div class="card-body" style="padding:14px">
                <div class="form-group" style="margin-bottom:10px">
                    <input type="text" id="customerSearch" class="form-control" placeholder="Search customer or leave blank (Walk-in)" oninput="searchCustomers(this.value)" autocomplete="off">
                    <div id="customerResults" style="position:relative"></div>
                </div>
                <div id="selectedCustomer" style="display:none; background:var(--green-bg); border-radius:8px; padding:10px; font-size:13px">
                    <strong id="custName"></strong><br>
                    <span id="custPhone" style="color:var(--text-muted)"></span>
                    <button onclick="clearCustomer()" class="btn btn-danger btn-sm" style="margin-left:8px; padding:2px 8px; font-size:11px">Remove</button>
                </div>
            </div>
        </div>
        
        <!-- Billing Summary -->
        <div class="card" style="flex:1">
            <div class="card-header" style="padding:12px 16px">
                <h3 style="font-size:14px"><i class="fas fa-calculator"></i> Billing</h3>
            </div>
            <div class="card-body" style="padding:14px">
                <div style="display:flex; flex-direction:column; gap:10px;">
                    <div class="d-flex justify-between" style="font-size:14px">
                        <span>Subtotal:</span>
                        <strong id="subtotalDisplay">Rs. 0.00</strong>
                    </div>
                    <div class="d-flex justify-between align-center" style="font-size:14px">
                        <span>Discount:</span>
                        <div class="d-flex align-center gap-2">
                            <input type="number" id="discountPercent" class="form-control" style="width:70px; padding:5px 8px; text-align:center" value="0" min="0" max="100" oninput="recalculate()">
                            <span style="font-size:12px; color:var(--text-muted)">%</span>
                            <strong id="discountDisplay" style="color:var(--danger)">Rs. 0.00</strong>
                        </div>
                    </div>
                    <?php if ($tax_percent > 0): ?>
                    <div class="d-flex justify-between" style="font-size:14px">
                        <span>Tax (<?= $tax_percent ?>%):</span>
                        <strong id="taxDisplay">Rs. 0.00</strong>
                    </div>
                    <?php endif; ?>
                    <div class="d-flex justify-between" style="font-size:18px; border-top:2px solid var(--green); padding-top:10px; margin-top:4px">
                        <strong style="color:var(--green-dark)">TOTAL:</strong>
                        <strong id="totalDisplay" style="color:var(--green)">Rs. 0.00</strong>
                    </div>
                    
                    <div class="form-group" style="margin:8px 0 0">
                        <label style="font-size:12px; font-weight:700">Payment Method</label>
                        <select id="paymentMethod" class="form-select" onchange="handlePaymentChange()">
                            <option value="cash">Cash</option>
                            <option value="credit">Credit (Udhar)</option>
                        </select>
                    </div>
                    
                    <div id="cashSection">
                        <div class="form-group" style="margin-bottom:8px">
                            <label style="font-size:12px; font-weight:700">Amount Received (Rs.)</label>
                            <input type="number" id="paidAmount" class="form-control" value="0" step="1" oninput="calcChange()" style="font-size:16px; font-weight:700; text-align:left">
                        </div>
                        <div class="d-flex justify-between" style="font-size:15px; background:var(--green-bg); padding:10px; border-radius:8px">
                            <span>Change:</span>
                            <strong id="changeDisplay" style="color:var(--green)">Rs. 0.00</strong>
                        </div>
                    </div>
                    
                    <div id="creditSection" style="display:none">
                        <div class="alert alert-warning" style="font-size:13px; padding:10px">
                            <i class="fas fa-info-circle"></i> This sale will be recorded as credit (Udhar). A customer must be selected.
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin:4px 0 0">
                        <label style="font-size:12px; font-weight:700">Notes (optional)</label>
                        <textarea id="saleNotes" class="form-control" rows="2" placeholder="Any notes..."></textarea>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
            <button class="btn btn-light" onclick="clearCart()" style="padding:14px">
                <i class="fas fa-times"></i> Cancel
            </button>
            <button class="btn btn-primary" onclick="processSale()" id="saleBtn" style="padding:14px; font-size:15px">
                <i class="fas fa-check-circle"></i> Save Sale
            </button>
        </div>
        <button class="btn btn-info" onclick="processSale(true)" style="width:100%; padding:12px">
            <i class="fas fa-print"></i> Save & Print Invoice
        </button>
    </div>
</div>
</div>

<!-- Customer search dropdown -->
<style>
.cust-dropdown {
    position:absolute; width:100%; background:white;
    border:1px solid var(--border); border-radius:8px;
    box-shadow: var(--shadow-lg); z-index:1000;
    max-height:200px; overflow-y:auto;
}
.cust-dropdown div {
    padding:10px 14px; cursor:pointer; font-size:13px;
    border-bottom:1px solid var(--border);
}
.cust-dropdown div:hover { background: var(--green-bg); }
.med-result {
    padding:10px 14px; cursor:pointer; font-size:13px;
    border-bottom:1px solid #f0f0f0;
    display:flex; justify-content:space-between; align-items:center;
}
.med-result:hover { background: var(--green-bg); }
.med-result strong { font-size:14px; }
.med-result small { color: var(--text-muted); }
</style>

<script>
let cart = [];
let selectedCustomer = null;
const TAX_PERCENT = <?= floatval($tax_percent) ?>;
let searchTimeout;

function searchMeds(q) {
    clearTimeout(searchTimeout);
    if (q.length < 2) { $('#searchResults').hide(); return; }
    searchTimeout = setTimeout(() => {
        $.get('../ajax/medicines.php', { action: 'search_pos', q }, function(data) {
            if (!data.medicines.length) {
                $('#searchResults').html('<div class="med-result text-muted">No medicines found</div>').show();
                return;
            }
            let html = data.medicines.map(m => `
                <div class="med-result" onclick="addToCart(${m.id},'${escJs(m.name)}',${m.sale_price},${m.stock_quantity},'${escJs(m.unit)}',${m.is_prescription_required})">
                    <div>
                        <strong>${escHtml(m.name)}</strong>${m.is_prescription_required?'<span class="badge badge-warning" style="margin-left:6px;font-size:10px">Rx</span>':''}
                        <br><small>${escHtml(m.generic_name||'')} &bull; ${escHtml(m.unit)} &bull; Stock: <strong style="color:${m.stock_quantity<=5?'red':'var(--green)'}">${m.stock_quantity}</strong></small>
                    </div>
                    <strong style="color:var(--green)">Rs. ${parseFloat(m.sale_price).toFixed(2)}</strong>
                </div>`).join('');
            $('#searchResults').html(html).show();
        }, 'json');
    }, 300);
}

function addToCart(id, name, price, stock, unit, rx) {
    $('#searchResults').hide();
    $('#medSearch').val('');
    
    const existing = cart.find(i => i.id === id);
    if (existing) {
        if (existing.qty >= stock) { toastr.warning('Not enough stock!'); return; }
        existing.qty++;
        existing.total = existing.qty * existing.price * (1 - existing.disc/100);
    } else {
        cart.push({ id, name, price, stock, unit, rx, qty: 1, disc: 0, total: price });
    }
    renderCart();
    recalculate();
}

function renderCart() {
    if (!cart.length) {
        $('#cartBody').html('<tr id="emptyCartRow"><td colspan="7"><div class="empty-state" style="padding:24px"><i class="fas fa-shopping-cart"></i><p>Search and add medicines above</p></div></td></tr>');
        return;
    }
    let html = cart.map((item, i) => `
        <tr>
            <td>${i+1}</td>
            <td><strong>${escHtml(item.name)}</strong>${item.rx?'<span class="badge badge-warning" style="margin-left:4px;font-size:10px">Rx</span>':''}<br><small class="text-muted">${item.unit}</small></td>
            <td>Rs. ${item.price.toFixed(2)}</td>
            <td>
                <div class="d-flex align-center gap-2">
                    <button onclick="changeQty(${i},-1)" class="btn btn-light btn-sm" style="padding:2px 8px">-</button>
                    <input type="number" value="${item.qty}" min="1" max="${item.stock}" style="width:50px; text-align:center; padding:4px; border:1px solid var(--border); border-radius:6px" onchange="setQty(${i}, this.value)">
                    <button onclick="changeQty(${i},1)" class="btn btn-light btn-sm" style="padding:2px 8px">+</button>
                </div>
            </td>
            <td><input type="number" value="${item.disc}" min="0" max="100" style="width:55px; padding:4px; border:1px solid var(--border); border-radius:6px; text-align:center" onchange="setDisc(${i}, this.value)"></td>
            <td><strong style="color:var(--green)">Rs. ${item.total.toFixed(2)}</strong></td>
            <td><button onclick="removeItem(${i})" class="btn btn-danger btn-sm" style="padding:3px 8px"><i class="fas fa-times"></i></button></td>
        </tr>`).join('');
    $('#cartBody').html(html);
}

function changeQty(i, delta) {
    const item = cart[i];
    const newQty = item.qty + delta;
    if (newQty < 1) { removeItem(i); return; }
    if (newQty > item.stock) { toastr.warning('Only ' + item.stock + ' in stock!'); return; }
    item.qty = newQty;
    item.total = item.qty * item.price * (1 - item.disc/100);
    renderCart(); recalculate();
}

function setQty(i, val) {
    const item = cart[i];
    val = parseInt(val) || 1;
    if (val > item.stock) { toastr.warning('Only ' + item.stock + ' in stock!'); val = item.stock; }
    item.qty = val;
    item.total = item.qty * item.price * (1 - item.disc/100);
    renderCart(); recalculate();
}

function setDisc(i, val) {
    val = parseFloat(val) || 0;
    cart[i].disc = val;
    cart[i].total = cart[i].qty * cart[i].price * (1 - val/100);
    renderCart(); recalculate();
}

function removeItem(i) {
    cart.splice(i, 1);
    renderCart(); recalculate();
}

function clearCart() {
    cart = [];
    selectedCustomer = null;
    clearCustomer();
    $('#discountPercent').val(0);
    $('#paidAmount').val(0);
    $('#saleNotes').val('');
    $('#doctorName').val('');
    renderCart(); recalculate();
}

function recalculate() {
    const subtotal = cart.reduce((s, i) => s + i.total, 0);
    const discP = parseFloat($('#discountPercent').val()) || 0;
    const discAmt = subtotal * discP / 100;
    const afterDisc = subtotal - discAmt;
    const taxAmt = afterDisc * TAX_PERCENT / 100;
    const total = afterDisc + taxAmt;
    
    $('#subtotalDisplay').text('Rs. ' + subtotal.toFixed(2));
    $('#discountDisplay').text('Rs. ' + discAmt.toFixed(2));
    if (TAX_PERCENT > 0) $('#taxDisplay').text('Rs. ' + taxAmt.toFixed(2));
    $('#totalDisplay').text('Rs. ' + total.toFixed(2));
    $('#paidAmount').val(Math.ceil(total));
    calcChange();
}

function calcChange() {
    const total = parseFloat($('#totalDisplay').text().replace('Rs. ', '')) || 0;
    const paid = parseFloat($('#paidAmount').val()) || 0;
    const change = paid - total;
    $('#changeDisplay').text('Rs. ' + Math.max(0, change).toFixed(2));
    $('#changeDisplay').css('color', change < 0 ? 'var(--danger)' : 'var(--green)');
}

function handlePaymentChange() {
    const method = $('#paymentMethod').val();
    if (method === 'credit') {
        $('#cashSection').hide(); $('#creditSection').show();
    } else {
        $('#cashSection').show(); $('#creditSection').hide();
    }
}

function searchCustomers(q) {
    if (q.length < 2) { $('#customerResults').html(''); return; }
    $.get('../ajax/customers.php', { action: 'search', q }, function(data) {
        if (!data.customers.length) { $('#customerResults').html(''); return; }
        let html = '<div class="cust-dropdown">';
        data.customers.forEach(c => {
            html += `<div onclick="selectCustomer(${c.id},'${escJs(c.name)}','${escJs(c.phone||'')}')"><strong>${escHtml(c.name)}</strong> &mdash; ${escHtml(c.phone||'No phone')}</div>`;
        });
        html += '</div>';
        $('#customerResults').html(html);
    }, 'json');
}

function selectCustomer(id, name, phone) {
    selectedCustomer = { id, name, phone };
    $('#custName').text(name);
    $('#custPhone').text(phone);
    $('#selectedCustomer').show();
    $('#customerSearch').val('');
    $('#customerResults').html('');
}

function clearCustomer() {
    selectedCustomer = null;
    $('#selectedCustomer').hide();
    $('#customerSearch').val('');
}

function processSale(printAfter = false) {
    if (!cart.length) { toastr.error('Please add medicines to cart!'); return; }
    
    const payMethod = $('#paymentMethod').val();
    if (payMethod === 'credit' && !selectedCustomer) {
        toastr.error('Please select a customer for credit sale!'); return;
    }
    
    const total = parseFloat($('#totalDisplay').text().replace('Rs. ', '')) || 0;
    const paid = payMethod === 'cash' ? parseFloat($('#paidAmount').val()) || 0 : 0;
    
    if (payMethod === 'cash' && paid < total) {
        Swal.fire({
            title: 'Partial Payment?',
            text: `Paid Rs. ${paid} is less than total Rs. ${total}. Continue as partial payment?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, continue!'
        }).then(r => { if (r.isConfirmed) submitSale(printAfter); });
        return;
    }
    submitSale(printAfter);
}

function submitSale(printAfter) {
    const payMethod = $('#paymentMethod').val();
    const total = parseFloat($('#totalDisplay').text().replace('Rs. ', '')) || 0;
    const paid = payMethod === 'cash' ? parseFloat($('#paidAmount').val()) || 0 : 0;
    
    const btn = $('#saleBtn');
    btn.prop('disabled', true).html('<i class="fas fa-spinner spinner"></i> Processing...');
    
    const data = {
        action: 'save',
        customer_id: selectedCustomer?.id || '',
        customer_name: selectedCustomer?.name || 'Walk-in Customer',
        items: JSON.stringify(cart),
        discount_percent: $('#discountPercent').val(),
        payment_method: payMethod,
        paid_amount: paid,
        doctor_name: $('#doctorName').val(),
        notes: $('#saleNotes').val(),
        tax_percent: TAX_PERCENT
    };
    
    $.post('../ajax/sales.php', data, function(res) {
        if (res.success) {
            toastr.success('Sale saved successfully! Invoice: ' + res.invoice_no);
            if (printAfter) {
                window.open('../admin/print_invoice.php?id=' + res.sale_id, '_blank', 'width=900,height=700,menubar=yes,toolbar=yes,scrollbars=yes');
            }
            clearCart();
        } else {
            toastr.error(res.message);
        }
        btn.prop('disabled', false).html('<i class="fas fa-check-circle"></i> Save Sale');
    }, 'json');
}

function escHtml(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
function escJs(s) { return String(s||'').replace(/'/g,"\\'").replace(/"/g,'\\"'); }

// Close search on outside click
$(document).on('click', function(e) {
    if (!$(e.target).closest('#medSearch, #searchResults').length) $('#searchResults').hide();
    if (!$(e.target).closest('#customerSearch, #customerResults').length) $('#customerResults').html('');
});
</script>
<?php renderFooter(); ?>