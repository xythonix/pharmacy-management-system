<?php require_once 'includes/config.php'; 

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy - Login</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --green: #1a7a4a;
            --green-light: #2ecc71;
            --green-dark: #0f4d2e;
            --gold: #c8a951;
            --bg: #f0f5f0;
            --white: #fff;
        }
        body {
            font-family: 'Nunito', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #0f4d2e 0%, #1a7a4a 40%, #2ecc71 100%);
            display: flex; align-items: center; justify-content: center;
            padding: 20px;
            position: relative; overflow: hidden;
        }
        body::before {
            content: '';
            position: absolute; inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .login-container {
            background: var(--white);
            border-radius: 20px;
            width: 100%; max-width: 440px;
            box-shadow: 0 30px 80px rgba(0,0,0,0.3);
            overflow: hidden;
            position: relative; z-index: 1;
        }
        .login-header {
            background: linear-gradient(135deg, var(--green-dark), var(--green));
            padding: 40px 40px 30px;
            text-align: center;
        }
        .pharmacy-icon {
            width: 80px; height: 80px;
            background: var(--white);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 16px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
        }
        .pharmacy-icon i { font-size: 38px; color: var(--green); }
        .login-header h1 {
            color: var(--white);
            font-size: 22px; font-weight: 800;
            letter-spacing: 0.5px;
        }
        .login-header p {
            color: rgba(255,255,255,0.7);
            font-size: 13px; margin-top: 4px;
        }
        .pk-name {
            font-family: 'Amiri', serif;
            color: var(--gold);
            font-size: 18px;
            margin-top: 6px;
        }
        .login-body { padding: 35px 40px 40px; }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-size: 13px; font-weight: 700;
            color: #333; margin-bottom: 8px;
            text-transform: uppercase; letter-spacing: 0.5px;
        }
        .input-wrap { position: relative; }
        .input-wrap i {
            position: absolute; left: 14px; top: 50%;
            transform: translateY(-50%);
            color: #aaa; font-size: 15px;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 13px 14px 13px 44px;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            font-size: 15px; font-family: 'Nunito', sans-serif;
            transition: all 0.2s;
            background: #fafafa;
            color: #333;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: var(--green);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(26,122,74,0.1);
        }
        .eye-toggle {
            position: absolute; right: 14px; top: 50%;
            transform: translateY(-50%);
            cursor: pointer; color: #aaa; font-size: 15px;
            background: none; border: none;
        }
        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--green), var(--green-light));
            color: white; border: none;
            border-radius: 10px;
            font-size: 16px; font-weight: 700;
            font-family: 'Nunito', sans-serif;
            cursor: pointer;
            transition: all 0.3s;
            letter-spacing: 0.5px;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(26,122,74,0.4);
        }
        .btn-login:active { transform: translateY(0); }
        .btn-login i { margin-right: 8px; }
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px; font-weight: 600;
            display: none;
        }
        .alert-error { background: #fff5f5; color: #c0392b; border: 1px solid #f5c6cb; }
        .alert-success { background: #f0fff4; color: #1a7a4a; border: 1px solid #c3e6cb; }
        .login-footer {
            text-align: center;
            padding: 16px;
            background: #f8f8f8;
            border-top: 1px solid #eee;
            font-size: 12px; color: #999;
        }
        .demo-creds {
            background: #fffbf0;
            border: 1px dashed var(--gold);
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 20px;
            font-size: 12.5px;
            color: #666;
        }
        .demo-creds strong { color: var(--green-dark); }
        .loading-spinner { display: none; }
        .spinner { animation: spin 1s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
<?php
require_once 'includes/config.php';
if (isLoggedIn()) {
    if (isAdmin()) header('Location: admin/dashboard.php');
    else header('Location: salesman/dashboard.php');
    exit;
}
$csrf = generateCSRF();
?>
<div class="login-container">
    <div class="login-header">
        <div class="pharmacy-icon">
            <i class="fas fa-pills"></i>
        </div>
        <h1>PHARMACY LOGIN</h1>
        <!-- <p class="pk-name">دوا خانہ مینجمنٹ سسٹم</p> -->
        <p>Pharmacy Management System</p>
    </div>
    <div class="login-body">
        <div class="alert alert-error" id="alertBox"></div>
        <form id="loginForm">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="form-group">
                <label>Username</label>
                <div class="input-wrap">
                    <i class="fas fa-user"></i>
                    <input type="text" name="username" id="username" placeholder="Enter username" required autocomplete="username">
                </div>
            </div>
            <div class="form-group">
                <label>Password</label>
                <div class="input-wrap">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" id="password" placeholder="Enter password" required autocomplete="current-password">
                    <button type="button" class="eye-toggle" onclick="togglePass()">
                        <i class="fas fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn-login" id="loginBtn">
                <i class="fas fa-sign-in-alt"></i>
                <span class="btn-text">Login</span>
                <i class="fas fa-spinner spinner loading-spinner" id="spinner"></i>
            </button>
        </form>
    </div>
    <div class="login-footer">
        &copy; <?= date('Y') ?> Pharmacy Name &nbsp;|&nbsp; <strong id="pkTime"></strong>
    </div>
</div>

<script>
function togglePass() {
    const p = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');
    if (p.type === 'password') { p.type = 'text'; icon.className = 'fas fa-eye-slash'; }
    else { p.type = 'password'; icon.className = 'fas fa-eye'; }
}

document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('loginBtn');
    const spinner = document.getElementById('spinner');
    const btnText = document.querySelector('.btn-text');
    btn.disabled = true;
    spinner.style.display = 'inline-block';
    btnText.textContent = 'Logging in...';

    const formData = new FormData(this);
    fetch('ajax/auth.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            btnText.textContent = 'Success!';
            setTimeout(() => { window.location.href = data.redirect; }, 500);
        } else {
            showAlert(data.message);
            btn.disabled = false;
            spinner.style.display = 'none';
            btnText.textContent = 'Login';
        }
    }).catch(() => {
        showAlert('Connection error. Please try again.');
        btn.disabled = false;
        spinner.style.display = 'none';
        btnText.textContent = 'Login';
    });
});

function showAlert(msg) {
    const el = document.getElementById('alertBox');
    el.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + msg;
    el.style.display = 'block';
    setTimeout(() => el.style.display = 'none', 4000);
}

// Pakistan time clock
function updateClock() {
    const now = new Date();
    const options = { timeZone: 'Asia/Karachi', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true };
    document.getElementById('pkTime').textContent = now.toLocaleTimeString('en-PK', options);
}
updateClock(); setInterval(updateClock, 1000);
</script>
</body>
</html>
