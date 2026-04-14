<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
require_once '../includes/layout.php';
renderHeader('Reports', 'admin');
?>
<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px,1fr)); gap:14px; margin-bottom:24px">
    <div class="card" style="cursor:pointer;border:2px solid transparent;transition:all 0.2s" onclick="showReport('daily')" id="btn-daily">
        <div class="card-body" style="text-align:center;padding:20px">
            <i class="fas fa-calendar-day" style="font-size:32px;color:var(--green);margin-bottom:10px"></i>
            <h4 style="font-size:15px">Daily Sales Report</h4>
            <p style="font-size:12px;color:var(--text-muted)">Sales by day</p>
        </div>
    </div>
    <div class="card" style="cursor:pointer;border:2px solid transparent;transition:all 0.2s" onclick="showReport('monthly')" id="btn-monthly">
        <div class="card-body" style="text-align:center;padding:20px">
            <i class="fas fa-calendar-alt" style="font-size:32px;color:var(--info);margin-bottom:10px"></i>
            <h4 style="font-size:15px">Monthly Summary</h4>
            <p style="font-size:12px;color:var(--text-muted)">Month-wise analysis</p>
        </div>
    </div>
    <div class="card" style="cursor:pointer;border:2px solid transparent;transition:all 0.2s" onclick="showReport('medicine')" id="btn-medicine">
        <div class="card-body" style="text-align:center;padding:20px">
            <i class="fas fa-pills" style="font-size:32px;color:var(--warning);margin-bottom:10px"></i>
            <h4 style="font-size:15px">Medicine Sales Report</h4>
            <p style="font-size:12px;color:var(--text-muted)">Top selling medicines</p>
        </div>
    </div>
    <div class="card" style="cursor:pointer;border:2px solid transparent;transition:all 0.2s" onclick="showReport('profit')" id="btn-profit">
        <div class="card-body" style="text-align:center;padding:20px">
            <i class="fas fa-chart-line" style="font-size:32px;color:var(--danger);margin-bottom:10px"></i>
            <h4 style="font-size:15px">Profit & Loss</h4>
            <p style="font-size:12px;color:var(--text-muted)">Revenue vs expenses</p>
        </div>
    </div>
    <div class="card" style="cursor:pointer;border:2px solid transparent;transition:all 0.2s" onclick="showReport('salesman')" id="btn-salesman">
        <div class="card-body" style="text-align:center;padding:20px">
            <i class="fas fa-user-tie" style="font-size:32px;color:var(--green);margin-bottom:10px"></i>
            <h4 style="font-size:15px">Salesman Performance</h4>
            <p style="font-size:12px;color:var(--text-muted)">Performance by salesman</p>
        </div>
    </div>
    <div class="card" style="cursor:pointer;border:2px solid transparent;transition:all 0.2s" onclick="showReport('stock')" id="btn-stock">
        <div class="card-body" style="text-align:center;padding:20px">
            <i class="fas fa-boxes" style="font-size:32px;color:var(--info);margin-bottom:10px"></i>
            <h4 style="font-size:15px">Stock Valuation</h4>
            <p style="font-size:12px;color:var(--text-muted)">Current stock value</p>
        </div>
    </div>
</div>

<!-- Date Range Filter -->
<div class="card mb-3" id="filterCard" style="display:none">
    <div class="card-body" style="padding:14px">
        <div class="d-flex gap-2 align-center flex-wrap">
            <label style="font-weight:700;font-size:13px;white-space:nowrap">Date Range:</label>
            <input type="date" id="rptFrom" class="form-control" style="width:145px" value="<?= date('Y-m-01') ?>">
            <input type="date" id="rptTo" class="form-control" style="width:145px" value="<?= date('Y-m-d') ?>">
            <button class="btn btn-primary" onclick="loadReport()"><i class="fas fa-filter"></i> Generate</button>
            <button class="btn btn-secondary no-print" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>
</div>

<div class="card" id="reportCard" style="display:none">
    <div class="card-header">
        <h3 id="reportTitle"><i class="fas fa-chart-bar"></i> Report</h3>
        <span id="reportSummary" class="badge badge-success"></span>
    </div>
    <div id="reportBody" class="card-body">
        <div class="loading"><i class="fas fa-spinner spinner"></i></div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
let activeReport = '';

function showReport(type) {
    document.querySelectorAll('.card[id^=btn-]').forEach(c => c.style.borderColor = 'transparent');
    document.getElementById('btn-'+type).style.borderColor = 'var(--green)';
    activeReport = type;
    $('#filterCard').show(); $('#reportCard').show();
    loadReport();
}

function loadReport() {
    const from = $('#rptFrom').val(), to = $('#rptTo').val();
    $('#reportBody').html('<div class="loading"><i class="fas fa-spinner spinner"></i> Generating report...</div>');
    $.get('../ajax/reports.php', { type: activeReport, from, to }, function(data) {
        renderReport(activeReport, data);
    }, 'json');
}

function renderReport(type, data) {
    let html = '', title = '', summary = '';
    
    if (type === 'daily') {
        title = 'Daily Sales Report';
        const total = data.records.reduce((s,r) => s+parseFloat(r.total),0);
        summary = 'Total: Rs. ' + total.toFixed(0);
        html = `<div id="dailyChart"><canvas id="chartCanvas" height="120"></canvas></div>
        <div class="table-wrap mt-2"><table>
        <thead><tr><th>Date</th><th>Invoices</th><th>Revenue</th><th>Collected</th><th>Discount</th></tr></thead>
        <tbody>`;
        data.records.forEach(r => {
            html += `<tr><td>${r.date}</td><td>${r.cnt}</td>
            <td><strong>Rs. ${parseFloat(r.total).toFixed(2)}</strong></td>
            <td>Rs. ${parseFloat(r.collected).toFixed(2)}</td>
            <td style="color:var(--danger)">Rs. ${parseFloat(r.discount).toFixed(2)}</td></tr>`;
        });
        html += '</tbody></table></div>';
    }
    else if (type === 'monthly') {
        title = 'Monthly Sales Summary';
        const total = data.records.reduce((s,r) => s+parseFloat(r.total),0);
        summary = 'Total: Rs. ' + total.toFixed(0);
        html = `<canvas id="chartCanvas" height="120"></canvas>
        <div class="table-wrap mt-2"><table>
        <thead><tr><th>Month</th><th>Invoices</th><th>Revenue</th><th>Collected</th><th>Credit</th></tr></thead>
        <tbody>`;
        data.records.forEach(r => {
            html += `<tr><td>${r.month}</td><td>${r.cnt}</td>
            <td><strong>Rs. ${parseFloat(r.total).toFixed(2)}</strong></td>
            <td>Rs. ${parseFloat(r.collected).toFixed(2)}</td>
            <td style="color:var(--danger)">Rs. ${parseFloat(r.credit).toFixed(2)}</td></tr>`;
        });
        html += '</tbody></table></div>';
    }
    else if (type === 'medicine') {
        title = 'Medicine Sales Report';
        const totalRevenue = data.records.reduce((s,r) => s+parseFloat(r.revenue),0);
        summary = 'Revenue: Rs. ' + totalRevenue.toFixed(0);
        html = '<div class="table-wrap"><table><thead><tr><th>#</th><th>Medicine</th><th>Category</th><th>Qty Sold</th><th>Revenue</th><th>Avg Price</th></tr></thead><tbody>';
        data.records.forEach((r,i) => {
            html += `<tr><td>${i+1}</td><td><strong>${esc(r.name)}</strong></td><td>${esc(r.category||'-')}</td>
            <td><strong>${r.qty}</strong></td>
            <td><strong style="color:var(--green)">Rs. ${parseFloat(r.revenue).toFixed(2)}</strong></td>
            <td>Rs. ${(parseFloat(r.revenue)/r.qty).toFixed(2)}</td></tr>`;
        });
        html += '</tbody></table></div>';
    }
    else if (type === 'profit') {
        title = 'Profit & Loss Report';
        const profit = parseFloat(data.revenue) - parseFloat(data.purchase_cost) - parseFloat(data.expenses);
        summary = 'Net Profit: Rs. ' + profit.toFixed(0);
        html = `<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px">
            <div style="background:var(--green-bg);border-radius:12px;padding:20px;text-align:center">
                <div style="font-size:24px;font-weight:800;color:var(--green)">Rs. ${parseFloat(data.revenue).toFixed(0)}</div>
                <div style="color:var(--text-muted);font-size:13px;margin-top:4px">Total Revenue</div>
            </div>
            <div style="background:#fff5f5;border-radius:12px;padding:20px;text-align:center">
                <div style="font-size:24px;font-weight:800;color:var(--danger)">Rs. ${(parseFloat(data.purchase_cost)+parseFloat(data.expenses)).toFixed(0)}</div>
                <div style="color:var(--text-muted);font-size:13px;margin-top:4px">Total Costs</div>
            </div>
            <div style="background:${profit>=0?'var(--green-bg)':'#fff5f5'};border-radius:12px;padding:20px;text-align:center">
                <div style="font-size:28px;font-weight:800;color:${profit>=0?'var(--green)':'var(--danger)'}">Rs. ${Math.abs(profit).toFixed(0)}</div>
                <div style="color:var(--text-muted);font-size:13px;margin-top:4px">${profit>=0?'Net Profit':'Net Loss'}</div>
            </div>
        </div>
        <table style="width:100%;border-collapse:collapse">
            <tbody>
                <tr style="border-bottom:1px solid var(--border)"><td style="padding:10px;font-weight:700">Sales Revenue</td><td style="padding:10px;text-align:right;color:var(--green)">+ Rs. ${parseFloat(data.revenue).toFixed(2)}</td></tr>
                <tr style="border-bottom:1px solid var(--border)"><td style="padding:10px;font-weight:700">Purchase Cost (COGS)</td><td style="padding:10px;text-align:right;color:var(--danger)">- Rs. ${parseFloat(data.purchase_cost).toFixed(2)}</td></tr>
                <tr style="border-bottom:1px solid var(--border)"><td style="padding:10px;font-weight:700">Operating Expenses</td><td style="padding:10px;text-align:right;color:var(--danger)">- Rs. ${parseFloat(data.expenses).toFixed(2)}</td></tr>
                <tr style="border-bottom:2px solid var(--green);font-size:18px;font-weight:800"><td style="padding:12px">Net ${profit>=0?'Profit':'Loss'}</td><td style="padding:12px;text-align:right;color:${profit>=0?'var(--green)':'var(--danger)'}">Rs. ${Math.abs(profit).toFixed(2)}</td></tr>
            </tbody>
        </table>`;
    }
    else if (type === 'salesman') {
        title = 'Salesman Performance';
        html = '<div class="table-wrap"><table><thead><tr><th>Salesman</th><th>Invoices</th><th>Revenue</th><th>Discounts Given</th><th>Credit Sales</th><th>Cash Sales</th></tr></thead><tbody>';
        data.records.forEach(r => {
            html += `<tr><td><strong>${esc(r.name)}</strong></td><td>${r.cnt}</td>
            <td><strong style="color:var(--green)">Rs. ${parseFloat(r.total).toFixed(2)}</strong></td>
            <td style="color:var(--danger)">Rs. ${parseFloat(r.discounts).toFixed(2)}</td>
            <td>Rs. ${parseFloat(r.credit).toFixed(2)}</td>
            <td>Rs. ${parseFloat(r.cash).toFixed(2)}</td></tr>`;
        });
        html += '</tbody></table></div>';
    }
    else if (type === 'stock') {
        title = 'Stock Valuation';
        summary = 'Total Value: Rs. ' + parseFloat(data.total_value).toFixed(0);
        html = '<div class="table-wrap"><table><thead><tr><th>#</th><th>Medicine</th><th>Category</th><th>Stock</th><th>Purchase Price</th><th>Sale Price</th><th>Stock Value</th></tr></thead><tbody>';
        data.records.forEach((r,i) => {
            const value = r.stock_quantity * r.purchase_price;
            html += `<tr><td>${i+1}</td>
            <td><strong>${esc(r.name)}</strong>${r.generic_name?`<br><small class="text-muted">${esc(r.generic_name)}</small>`:''}</td>
            <td>${esc(r.category||'-')}</td>
            <td><span class="badge ${r.stock_quantity==0?'badge-danger':r.stock_quantity<=r.min_stock_alert?'badge-warning':'badge-success'}">${r.stock_quantity}</span></td>
            <td>Rs. ${parseFloat(r.purchase_price).toFixed(2)}</td>
            <td>Rs. ${parseFloat(r.sale_price).toFixed(2)}</td>
            <td><strong style="color:var(--green)">Rs. ${value.toFixed(2)}</strong></td></tr>`;
        });
        html += '</tbody></table></div>';
    }
    
    $('#reportTitle').html('<i class="fas fa-chart-bar"></i> ' + title);
    $('#reportSummary').text(summary);
    $('#reportBody').html(html);
    
    // Charts for daily/monthly
    if (type === 'daily' && data.records.length) {
        const ctx = document.getElementById('chartCanvas').getContext('2d');
        new Chart(ctx, { type:'bar', data: { labels: data.records.map(r=>r.date), datasets:[{label:'Revenue (Rs.)', data:data.records.map(r=>parseFloat(r.total)), backgroundColor:'rgba(26,122,74,0.7)', borderColor:'#1a7a4a', borderWidth:1}] }, options:{responsive:true,plugins:{legend:{display:false}}} });
    }
    if (type === 'monthly' && data.records.length) {
        const ctx = document.getElementById('chartCanvas').getContext('2d');
        new Chart(ctx, { type:'bar', data: { labels: data.records.map(r=>r.month), datasets:[{label:'Revenue (Rs.)', data:data.records.map(r=>parseFloat(r.total)), backgroundColor:'rgba(52,152,219,0.7)', borderColor:'#3498db', borderWidth:1}] }, options:{responsive:true,plugins:{legend:{display:false}}} });
    }
}

function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
</script>
<?php renderFooter(); ?>
