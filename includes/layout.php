<?php
// includes/layout.php - Shared layout functions

function renderHeader($title, $role = 'admin') {
    $user = getCurrentUser();
    $pharmacy_name = getSetting('pharmacy_name') ?: 'Pharmacy CMS';
    $is_admin = $role === 'admin';
    $base = $is_admin ? '../' : '../';
    $dashboard = $is_admin ? 'dashboard.php' : '../salesman/dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> - <?= htmlspecialchars($pharmacy_name) ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --sidebar-w: 260px;
            --header-h: 64px;
            --green: #1a7a4a;
            --green-light: #2ecc71;
            --green-dark: #0f4d2e;
            --green-bg: #f0f8f3;
            --gold: #c8a951;
            --danger: #e74c3c;
            --warning: #f39c12;
            --info: #3498db;
            --text: #2c3e50;
            --text-muted: #7f8c8d;
            --border: #e8ecef;
            --white: #ffffff;
            --shadow: 0 2px 12px rgba(0,0,0,0.08);
            --shadow-lg: 0 8px 30px rgba(0,0,0,0.12);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Nunito', sans-serif; background: #f4f6f8; color: var(--text); min-height: 100vh; }
        
        /* SIDEBAR */
        .sidebar {
            position: fixed; left: 0; top: 0; bottom: 0;
            width: var(--sidebar-w);
            background: linear-gradient(180deg, var(--green-dark) 0%, var(--green) 100%);
            z-index: 1000;
            display: flex; flex-direction: column;
            transition: transform 0.3s;
            box-shadow: 4px 0 20px rgba(0,0,0,0.15);
        }
        .sidebar-brand {
            padding: 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-brand h2 {
            color: var(--white); font-size: 15px; font-weight: 800;
            text-transform: uppercase; letter-spacing: 1px;
        }
        .sidebar-brand p { color: rgba(255,255,255,0.6); font-size: 11.5px; margin-top: 2px; }
        .sidebar-brand .brand-icon {
            width: 40px; height: 40px;
            background: rgba(255,255,255,0.15);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 10px;
        }
        .sidebar-brand .brand-icon i { color: var(--white); font-size: 20px; }
        
        .sidebar-nav { flex: 1; overflow-y: auto; padding: 12px 0; }
        .sidebar-nav::-webkit-scrollbar { width: 4px; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 4px; }
        
        .nav-section { padding: 8px 16px 4px; font-size: 10px; font-weight: 700; color: rgba(255,255,255,0.4); text-transform: uppercase; letter-spacing: 1.5px; }
        
        .nav-item a {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 20px;
            color: rgba(255,255,255,0.75);
            text-decoration: none;
            font-size: 14px; font-weight: 600;
            border-left: 3px solid transparent;
            transition: all 0.2s;
        }
        .nav-item a:hover, .nav-item a.active {
            color: var(--white);
            background: rgba(255,255,255,0.1);
            border-left-color: var(--gold);
        }
        .nav-item a i { width: 18px; text-align: center; font-size: 15px; }
        .nav-badge {
            margin-left: auto;
            background: var(--danger);
            color: white; font-size: 10px;
            padding: 2px 7px; border-radius: 20px;
            font-weight: 700;
        }
        
        .sidebar-footer {
            padding: 16px 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        .user-info { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
        .user-avatar {
            width: 36px; height: 36px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .user-avatar i { color: white; font-size: 15px; }
        .user-name { color: white; font-size: 13px; font-weight: 700; }
        .user-role { color: rgba(255,255,255,0.5); font-size: 11px; text-transform: capitalize; }
        .btn-logout {
            display: flex; align-items: center; gap: 8px;
            width: 100%; padding: 8px 12px;
            background: rgba(231,76,60,0.15);
            border: 1px solid rgba(231,76,60,0.3);
            color: #ff8a80; border-radius: 8px;
            cursor: pointer; font-size: 13px; font-weight: 600;
            font-family: 'Nunito', sans-serif;
            transition: all 0.2s; text-decoration: none;
        }
        .btn-logout:hover { background: rgba(231,76,60,0.3); color: white; }
        
        /* MAIN CONTENT */
        .main-wrapper {
            margin-left: var(--sidebar-w);
            min-height: 100vh;
            display: flex; flex-direction: column;
        }
        .top-header {
            height: var(--header-h);
            background: var(--white);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center;
            padding: 0 24px;
            justify-content: space-between;
            position: sticky; top: 0; z-index: 100;
            box-shadow: var(--shadow);
        }
        .page-title h1 { font-size: 20px; font-weight: 800; color: var(--green-dark); }
        .page-title p { font-size: 12px; color: var(--text-muted); }
        .header-right { display: flex; align-items: center; gap: 16px; }
        .header-clock { font-size: 13px; font-weight: 700; color: var(--green); }
        .header-date { font-size: 11px; color: var(--text-muted); }
        
        .low-stock-bell {
            position: relative; cursor: pointer;
            color: var(--text-muted); font-size: 18px;
            text-decoration: none;
        }
        .low-stock-bell .badge {
            position: absolute; top: -6px; right: -6px;
            background: var(--danger); color: white;
            font-size: 9px; width: 16px; height: 16px;
            border-radius: 50%; display: flex;
            align-items: center; justify-content: center;
            font-weight: 700;
        }
        
        .content-area { flex: 1; padding: 24px; }
        
        /* CARDS */
        .card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        .card-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        }
        .card-header h3 { font-size: 15px; font-weight: 700; color: var(--green-dark); }
        .card-body { padding: 20px; }
        
        /* STATS CARDS */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card {
            background: var(--white);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow);
            border-left: 4px solid transparent;
            display: flex; align-items: center; gap: 16px;
        }
        .stat-icon {
            width: 52px; height: 52px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; flex-shrink: 0;
        }
        .stat-card.green { border-left-color: var(--green); }
        .stat-card.green .stat-icon { background: var(--green-bg); color: var(--green); }
        .stat-card.gold { border-left-color: var(--gold); }
        .stat-card.gold .stat-icon { background: #fffbf0; color: var(--gold); }
        .stat-card.red { border-left-color: var(--danger); }
        .stat-card.red .stat-icon { background: #fff5f5; color: var(--danger); }
        .stat-card.blue { border-left-color: var(--info); }
        .stat-card.blue .stat-icon { background: #f0f8ff; color: var(--info); }
        .stat-info h3 { font-size: 24px; font-weight: 800; color: var(--text); }
        .stat-info p { font-size: 12.5px; color: var(--text-muted); font-weight: 600; margin-top: 2px; }
        .stat-sub { font-size: 11px; color: var(--green); font-weight: 600; }
        
        /* TABLES */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead th {
            background: #f8fafb;
            padding: 11px 16px;
            text-align: left; font-size: 12px;
            font-weight: 700; color: var(--text-muted);
            text-transform: uppercase; letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border);
        }
        tbody tr { border-bottom: 1px solid var(--border); transition: background 0.15s; }
        tbody tr:hover { background: var(--green-bg); }
        tbody td { padding: 11px 16px; font-size: 14px; color: var(--text); }
        
        /* BADGES */
        .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 700; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .badge-secondary { background: #e2e3e5; color: #383d41; }
        
        /* FORMS */
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 13px; font-weight: 700; color: var(--text); margin-bottom: 6px; }
        .form-control, .form-select {
            width: 100%; padding: 10px 14px;
            border: 1.5px solid var(--border); border-radius: 8px;
            font-size: 14px; font-family: 'Nunito', sans-serif;
            color: var(--text); background: var(--white);
            transition: all 0.2s;
        }
        .form-control:focus, .form-select:focus {
            outline: none; border-color: var(--green);
            box-shadow: 0 0 0 3px rgba(26,122,74,0.1);
        }
        textarea.form-control { resize: vertical; min-height: 80px; }
        
        .form-row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
        .form-row.cols-3 { grid-template-columns: repeat(3, 1fr); }
        .form-row.cols-4 { grid-template-columns: repeat(4, 1fr); }
        
        /* BUTTONS */
        .btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 9px 18px; border-radius: 8px;
            font-size: 13.5px; font-weight: 700;
            font-family: 'Nunito', sans-serif;
            cursor: pointer; border: none; transition: all 0.2s;
            text-decoration: none;
        }
        .btn-sm { padding: 6px 13px; font-size: 12.5px; }
        .btn-primary { background: var(--green); color: white; }
        .btn-primary:hover { background: var(--green-dark); transform: translateY(-1px); }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #545b62; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-danger:hover { background: #c0392b; }
        .btn-warning { background: var(--warning); color: white; }
        .btn-warning:hover { background: #d68910; }
        .btn-info { background: var(--info); color: white; }
        .btn-info:hover { background: #2980b9; }
        .btn-outline { background: transparent; border: 1.5px solid var(--green); color: var(--green); }
        .btn-outline:hover { background: var(--green); color: white; }
        .btn-light { background: #f4f6f8; color: var(--text); border: 1px solid var(--border); }
        .btn-light:hover { background: #e2e6ea; }
        
        /* MODAL */
        .modal-overlay {
            position: fixed; inset: 0; background: rgba(0,0,0,0.5);
            z-index: 2000; display: none;
            align-items: center; justify-content: center;
            padding: 20px;
        }
        .modal-overlay.active { display: flex; }
        .modal {
            background: var(--white); border-radius: 16px;
            width: 100%; max-width: 600px;
            max-height: 90vh; overflow-y: auto;
            box-shadow: var(--shadow-lg);
            animation: slideUp 0.3s;
        }
        .modal-lg { max-width: 900px; }
        .modal-xl { max-width: 1100px; }
        .modal-sm { max-width: 420px; }
        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .modal-header {
            padding: 18px 24px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
            background: linear-gradient(135deg, var(--green-dark), var(--green));
            color: white; border-radius: 16px 16px 0 0;
        }
        .modal-header h4 { font-size: 16px; font-weight: 700; }
        .modal-close {
            background: rgba(255,255,255,0.2); border: none;
            color: white; width: 30px; height: 30px;
            border-radius: 50%; cursor: pointer; font-size: 16px;
            display: flex; align-items: center; justify-content: center;
        }
        .modal-body { padding: 24px; }
        .modal-footer {
            padding: 16px 24px; border-top: 1px solid var(--border);
            display: flex; justify-content: flex-end; gap: 10px;
        }
        
        /* ALERTS */
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-warning { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        .alert-info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        
        /* SEARCH BAR */
        .search-bar { position: relative; }
        .search-bar input { padding-left: 40px !important; }
        .search-bar i { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: #aaa; }
        
        /* PAGINATION */
        .pagination { display: flex; gap: 6px; align-items: center; justify-content: flex-end; margin-top: 16px; flex-wrap: wrap; }
        .page-btn {
            padding: 7px 13px; border-radius: 6px; font-size: 13px;
            font-weight: 600; cursor: pointer; border: 1.5px solid var(--border);
            background: var(--white); color: var(--text); font-family: 'Nunito', sans-serif;
            transition: all 0.2s;
        }
        .page-btn:hover, .page-btn.active { background: var(--green); color: white; border-color: var(--green); }
        
        /* MISC */
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-muted { color: var(--text-muted); }
        .fw-bold { font-weight: 700; }
        .mt-1 { margin-top: 8px; } .mt-2 { margin-top: 16px; } .mt-3 { margin-top: 24px; }
        .mb-1 { margin-bottom: 8px; } .mb-2 { margin-bottom: 16px; } .mb-3 { margin-bottom: 24px; }
        .d-flex { display: flex; } .align-center { align-items: center; } .justify-between { justify-content: space-between; }
        .gap-2 { gap: 8px; } .gap-3 { gap: 16px; }
        .flex-wrap { flex-wrap: wrap; }
        
        .empty-state { text-align: center; padding: 48px 20px; color: var(--text-muted); }
        .empty-state i { font-size: 48px; margin-bottom: 12px; opacity: 0.4; }
        .empty-state p { font-size: 15px; }
        
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-wrapper { margin-left: 0; }
            .form-row { grid-template-columns: 1fr; }
            .form-row.cols-3, .form-row.cols-4 { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        
        /* LOADING */
        .loading { text-align: center; padding: 40px; color: var(--text-muted); }
        .spinner { animation: spin 1s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        
        /* Print */
        @media print {
            .sidebar, .top-header, .no-print { display: none !important; }
            .main-wrapper { margin-left: 0; }
        }
    </style>
</head>
<body>
<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-pills"></i></div>
        <h2><?= htmlspecialchars($pharmacy_name) ?></h2>
        <p><?= $is_admin ? 'Admin Panel' : 'Salesman Panel' ?> &bull; Pakistan</p>
    </div>
    <nav class="sidebar-nav">
<?php
    if ($is_admin): ?>
        <div class="nav-section">Dashboard</div>
        <div class="nav-item"><a href="dashboard.php" <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : '' ?>><i class="fas fa-tachometer-alt"></i> Dashboard</a></div>
        <div class="nav-section">Inventory</div>
        <div class="nav-item"><a href="medicines.php" <?= basename($_SERVER['PHP_SELF']) == 'medicines.php' ? 'class="active"' : '' ?>><i class="fas fa-pills"></i> Medicines</a></div>
        <div class="nav-item"><a href="categories.php" <?= basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'class="active"' : '' ?>><i class="fas fa-tags"></i> Categories</a></div>
        <div class="nav-item"><a href="suppliers.php" <?= basename($_SERVER['PHP_SELF']) == 'suppliers.php' ? 'class="active"' : '' ?>><i class="fas fa-truck"></i> Suppliers</a></div>
        <div class="nav-item"><a href="purchases.php" <?= basename($_SERVER['PHP_SELF']) == 'purchases.php' ? 'class="active"' : '' ?>><i class="fas fa-shopping-cart"></i> Purchases</a></div>
        <div class="nav-section">Sales</div>
        <div class="nav-item"><a href="pos.php" <?= basename($_SERVER['PHP_SELF']) == 'pos.php' ? 'class="active"' : '' ?>><i class="fas fa-cash-register"></i> Point of Sale</a></div>
        <div class="nav-item"><a href="sales.php" <?= basename($_SERVER['PHP_SELF']) == 'sales.php' ? 'class="active"' : '' ?>><i class="fas fa-receipt"></i> Sales History</a></div>
        <div class="nav-item"><a href="customers.php" <?= basename($_SERVER['PHP_SELF']) == 'customers.php' ? 'class="active"' : '' ?>><i class="fas fa-users"></i> Customers</a></div>
        <div class="nav-section">Finance</div>
        <div class="nav-item"><a href="expenses.php" <?= basename($_SERVER['PHP_SELF']) == 'expenses.php' ? 'class="active"' : '' ?>><i class="fas fa-money-bill-wave"></i> Expenses</a></div>
        <div class="nav-section">Reports</div>
        <div class="nav-item"><a href="reports.php" <?= basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'class="active"' : '' ?>><i class="fas fa-chart-bar"></i> Reports</a></div>
        <div class="nav-item"><a href="low_stock.php" <?= basename($_SERVER['PHP_SELF']) == 'low_stock.php' ? 'class="active"' : '' ?>><i class="fas fa-exclamation-triangle"></i> Low Stock</a></div>
        <div class="nav-section">Management</div>
        <div class="nav-item"><a href="users.php" <?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'class="active"' : '' ?>><i class="fas fa-user-cog"></i> Users</a></div>
        <div class="nav-item"><a href="settings.php" <?= basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'class="active"' : '' ?>><i class="fas fa-cog"></i> Settings</a></div>
        <div class="nav-item"><a href="activity_log.php" <?= basename($_SERVER['PHP_SELF']) == 'activity_log.php' ? 'class="active"' : '' ?>><i class="fas fa-history"></i> Activity Log</a></div>
<?php else: ?>
        <div class="nav-section">Dashboard</div>
        <div class="nav-item"><a href="dashboard.php" <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : '' ?>><i class="fas fa-tachometer-alt"></i> Dashboard</a></div>
        <div class="nav-section">Sales</div>
        <div class="nav-item"><a href="pos.php" <?= basename($_SERVER['PHP_SELF']) == 'pos.php' ? 'class="active"' : '' ?>><i class="fas fa-cash-register"></i> Point of Sale</a></div>
        <div class="nav-item"><a href="sales.php" <?= basename($_SERVER['PHP_SELF']) == 'sales.php' ? 'class="active"' : '' ?>><i class="fas fa-receipt"></i> My Sales</a></div>
        <div class="nav-section">Inventory View</div>
        <div class="nav-item"><a href="medicines.php" <?= basename($_SERVER['PHP_SELF']) == 'medicines.php' ? 'class="active"' : '' ?>><i class="fas fa-pills"></i> Medicines</a></div>
        <div class="nav-item"><a href="customers.php" <?= basename($_SERVER['PHP_SELF']) == 'customers.php' ? 'class="active"' : '' ?>><i class="fas fa-users"></i> Customers</a></div>
<?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><i class="fas fa-user"></i></div>
            <div>
                <div class="user-name"><?= htmlspecialchars($user['full_name']) ?></div>
                <div class="user-role"><?= $user['role'] ?></div>
            </div>
        </div>
        <a href="#" class="btn-logout" onclick="logout(); return false;">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>
<div class="main-wrapper">
    <div class="top-header">
        <div class="d-flex align-center gap-2">
            <button class="btn btn-light btn-sm" id="sidebarToggle" onclick="toggleSidebar()" style="display:none">
                <i class="fas fa-bars"></i>
            </button>
            <div class="page-title">
                <h1><?= htmlspecialchars($title) ?></h1>
                <p><?= date('l, d F Y') ?> <!-- &bull; Pakistan Standard Time  --> </p>
            </div>
        </div>
        <div class="header-right">
            <div style="text-align:right">
                <div class="header-clock" id="headerClock"></div>
                <div class="header-date"><?= $is_admin ? 'Admin' : 'Salesman' ?> Panel</div>
            </div>
        </div>
    </div>
    <div class="content-area">
<?php
}

function renderFooter() {
?>
    </div><!-- end content-area -->
</div><!-- end main-wrapper -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script>
// Clock
function updateClock() {
    const el = document.getElementById('headerClock');
    if (el) {
        const now = new Date();
        el.textContent = now.toLocaleTimeString('en-PK', { timeZone: 'Asia/Karachi', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
    }
}
updateClock(); setInterval(updateClock, 1000);

// Sidebar toggle mobile
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}
if (window.innerWidth <= 768) {
    document.getElementById('sidebarToggle').style.display = 'inline-flex';
}
window.addEventListener('resize', () => {
    const btn = document.getElementById('sidebarToggle');
    if (btn) btn.style.display = window.innerWidth <= 768 ? 'inline-flex' : 'none';
});

// Logout
function logout() {
    $.post('../ajax/auth.php', { action: 'logout' }, function(data) {
        window.location.href = data.redirect;
    }, 'json');
}

// Toastr config
toastr.options = {
    positionClass: 'toast-top-right',
    timeOut: 3000,
    closeButton: true,
    progressBar: true
};

// Modal helpers
function openModal(id) {
    document.getElementById(id).classList.add('active');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}
function closeAllModals() {
    document.querySelectorAll('.modal-overlay').forEach(m => m.classList.remove('active'));
}

// Click outside modal to close
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) closeAllModals();
});

// Confirm dialog
function confirmDelete(msg, callback) {
    if (confirm(msg || 'Are you sure you want to delete this?')) callback();
}
</script>
</body>
</html>
<?php
}
?>
