<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
require_once '../includes/layout.php';
renderHeader('Customers', 'admin');
?>
<div class="d-flex justify-between align-center mb-3">
    <div class="search-bar" style="width:280px">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" class="form-control" placeholder="Search by name or phone..." onkeyup="loadCustomers()">
    </div>
    <button class="btn btn-primary" onclick="openAdd()"><i class="fas fa-plus"></i> Add Customer</button>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-users" style="color:var(--green)"></i> Customers</h3>
        <span id="custCount" class="badge badge-info"></span>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Name</th><th>Phone</th><th>City</th><th>Credit Limit</th><th>Outstanding</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody id="custsTable"><tr><td colspan="8"><div class="loading"><i class="fas fa-spinner spinner"></i></div></td></tr></tbody>
        </table>
    </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="custModal">
    <div class="modal">
        <div class="modal-header">
            <h4 id="custModalTitle"><i class="fas fa-user-plus"></i> Add Customer</h4>
            <button class="modal-close" onclick="closeModal('custModal')">&times;</button>
        </div>
        <form onsubmit="saveCustomer(event)">
            <div class="modal-body">
                <input type="hidden" id="cust_id" name="id">
                <div class="form-row">
                    <div class="form-group"><label>Full Name *</label><input type="text" class="form-control" name="name" id="cust_name" required></div>
                    <div class="form-group"><label>Phone</label><input type="text" class="form-control" name="phone" id="cust_phone" placeholder="0300-0000000"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>City</label><input type="text" class="form-control" name="city" id="cust_city"></div>
                    <div class="form-group"><label>Credit Limit (Rs.)</label><input type="number" class="form-control" name="credit_limit" id="cust_credit" value="0" min="0"></div>
                </div>
                <div class="form-group"><label>Address</label><textarea class="form-control" name="address" id="cust_address" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick="closeModal('custModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Payment Modal -->
<div class="modal-overlay" id="paymentModal">
    <div class="modal modal-sm">
        <div class="modal-header">
            <h4><i class="fas fa-money-bill"></i> Receive Payment</h4>
            <button class="modal-close" onclick="closeModal('paymentModal')">&times;</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="pay_cust_id">
            <p style="margin-bottom:12px">Customer: <strong id="payCustomerName"></strong></p>
            <p style="margin-bottom:16px">Outstanding: <strong id="payOutstanding" style="color:var(--danger)"></strong></p>
            <div class="form-group"><label>Amount (Rs.)</label><input type="number" class="form-control" id="payAmount" min="0" step="0.01"></div>
            <div class="form-group"><label>Date</label><input type="date" class="form-control" id="payDate" value="<?= date('Y-m-d') ?>"></div>
            <div class="form-group"><label>Notes</label><input type="text" class="form-control" id="payNotes" placeholder="Optional"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-light" onclick="closeModal('paymentModal')">Cancel</button>
            <button class="btn btn-primary" onclick="savePayment()"><i class="fas fa-check"></i> Record Payment</button>
        </div>
    </div>
</div>

<!-- Customer History Modal -->
<div class="modal-overlay" id="histModal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h4><i class="fas fa-history"></i> Customer History</h4>
            <button class="modal-close" onclick="closeModal('histModal')">&times;</button>
        </div>
        <div class="modal-body" id="histBody">Loading...</div>
        <div class="modal-footer"><button class="btn btn-light" onclick="closeModal('histModal')">Close</button></div>
    </div>
</div>

<script>
function loadCustomers() {
    $.get('../ajax/customers.php', { action: 'list', search: $('#searchInput').val() }, function(data) {
        if (!data.customers.length) {
            $('#custsTable').html('<tr><td colspan="8"><div class="empty-state"><i class="fas fa-users"></i><p>No customers</p></div></td></tr>');
            $('#custCount').text('0');
            return;
        }
        $('#custCount').text(data.customers.length + ' customers');
        let html = data.customers.map((c, i) => `<tr>
            <td>${i+1}</td>
            <td><strong>${esc(c.name)}</strong></td>
            <td>${esc(c.phone||'-')}</td>
            <td>${esc(c.city||'-')}</td>
            <td>Rs. ${parseFloat(c.credit_limit).toFixed(0)}</td>
            <td style="color:${c.outstanding_balance>0?'var(--danger)':'var(--green)'};font-weight:700">Rs. ${parseFloat(c.outstanding_balance).toFixed(2)}</td>
            <td><span class="badge badge-success">Active</span></td>
            <td>
                <button class="btn btn-warning btn-sm" onclick="editCust(${c.id})" title="Edit"><i class="fas fa-edit"></i></button>
                <button class="btn btn-info btn-sm" onclick="viewHistory(${c.id})" title="History"><i class="fas fa-history"></i></button>
                ${c.outstanding_balance > 0 ? `<button class="btn btn-primary btn-sm" onclick="receivePayment(${c.id},'${esc(c.name)}',${c.outstanding_balance})" title="Receive Payment"><i class="fas fa-money-bill"></i></button>` : ''}
                <button class="btn btn-danger btn-sm" onclick="Swal.fire({title:'Delete customer?',text:'This action cannot be undone.',icon:'warning',showCancelButton:true,confirmButtonColor:'#e3342f',cancelButtonColor:'#6c757d',confirmButtonText:'Yes, delete!'}).then(r=>{if(r.isConfirmed)deleteCust(${c.id})})" title="Delete"><i class="fas fa-trash"></i></button>
            </td>
        </tr>`).join('');
        $('#custsTable').html(html);
    }, 'json');
}

function openAdd() {
    $('#custModalTitle').html('<i class="fas fa-user-plus"></i> Add Customer');
    $('[name=id],[name=name],[name=phone],[name=city],[name=address]').val('');
    $('#cust_credit').val(0);
    openModal('custModal');
}

function editCust(id) {
    $.get('../ajax/customers.php', { action: 'get', id }, function(data) {
        const c = data.customer;
        $('#custModalTitle').html('<i class="fas fa-edit"></i> Edit Customer');
        $('#cust_id').val(c.id); $('#cust_name').val(c.name); $('#cust_phone').val(c.phone||'');
        $('#cust_city').val(c.city||''); $('#cust_credit').val(c.credit_limit); $('#cust_address').val(c.address||'');
        openModal('custModal');
    }, 'json');
}

function saveCustomer(e) {
    e.preventDefault();
    const form = e.target;
    $.post('../ajax/customers.php', $(form).serialize() + '&action=save', function(data) {
        if (data.success) { toastr.success(data.message); closeModal('custModal'); loadCustomers(); }
        else toastr.error(data.message);
    }, 'json');
}

function deleteCust(id) {
    $.post('../ajax/customers.php', { action: 'delete', id }, function(data) {
        if (data.success) { toastr.success(data.message); loadCustomers(); }
        else toastr.error(data.message);
    }, 'json');
}

function receivePayment(id, name, outstanding) {
    $('#pay_cust_id').val(id);
    $('#payCustomerName').text(name);
    $('#payOutstanding').text('Rs. ' + parseFloat(outstanding).toFixed(2));
    $('#payAmount').val(parseFloat(outstanding).toFixed(2));
    openModal('paymentModal');
}

function savePayment() {
    $.post('../ajax/customers.php', {
        action: 'receive_payment',
        customer_id: $('#pay_cust_id').val(),
        amount: $('#payAmount').val(),
        payment_date: $('#payDate').val(),
        notes: $('#payNotes').val()
    }, function(data) {
        if (data.success) { toastr.success(data.message); closeModal('paymentModal'); loadCustomers(); }
        else toastr.error(data.message);
    }, 'json');
}

function viewHistory(id) {
    $('#histBody').html('<div class="loading"><i class="fas fa-spinner spinner"></i></div>');
    openModal('histModal');
    $.get('../ajax/customers.php', { action: 'get', id }, function(data) {
        const { customer: c, sales, payments } = data;
        let html = `<h4 style="margin-bottom:12px">${esc(c.name)} &mdash; Outstanding: <span style="color:var(--danger)">Rs. ${parseFloat(c.outstanding_balance).toFixed(2)}</span></h4>`;
        html += `<h5 style="margin-bottom:8px">Recent Sales</h5>`;
        if (sales.length) {
            html += '<table><thead><tr><th>Invoice</th><th>Total</th><th>Paid</th><th>Status</th><th>Date</th><th></th></tr></thead><tbody>';
            html += sales.map(s => `<tr>
                <td>${esc(s.invoice_no)}</td>
                <td>Rs. ${parseFloat(s.total_amount).toFixed(2)}</td>
                <td>Rs. ${parseFloat(s.paid_amount).toFixed(2)}</td>
                <td><span class="badge badge-${s.payment_status==='paid'?'success':s.payment_status==='partial'?'warning':'danger'}">${s.payment_status}</span></td>
                <td style="font-size:12px">${new Date(s.created_at).toLocaleDateString('en-PK')}</td>
                <td><a href="print_invoice.php?id=${s.id}" target="_blank" class="btn btn-info btn-sm"><i class="fas fa-print"></i></a></td>
            </tr>`).join('');
            html += '</tbody></table>';
        } else html += '<p style="color:var(--text-muted);font-size:13px">No sales found.</p>';
        
        html += `<h5 style="margin-top:16px;margin-bottom:8px">Payment History</h5>`;
        if (payments.length) {
            html += '<table><thead><tr><th>Date</th><th>Amount</th><th>Notes</th></tr></thead><tbody>';
            html += payments.map(p => `<tr><td>${new Date(p.payment_date).toLocaleDateString('en-PK')}</td><td><strong style="color:var(--green)">Rs. ${parseFloat(p.amount).toFixed(2)}</strong></td><td>${esc(p.notes||'-')}</td></tr>`).join('');
            html += '</tbody></table>';
        } else html += '<p style="color:var(--text-muted);font-size:13px">No payments found.</p>';
        
        $('#histBody').html(html);
    }, 'json');
}

function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

loadCustomers();
</script>
<?php renderFooter(); ?>