<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Rental Property Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #1a5276 0%, #2980b9 50%, #1a5276 100%);
            display: flex; align-items: center; justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        .login-wrapper {
            display: flex; width: 900px; max-width: 98vw;
            border-radius: 18px; overflow: hidden;
            box-shadow: 0 24px 60px rgba(0,0,0,0.35);
        }
        .login-left {
            flex: 1; background: linear-gradient(160deg, #0d3349 0%, #1a5276 60%, #2980b9 100%);
            color: #fff; padding: 50px 40px;
            display: flex; flex-direction: column; justify-content: center;
        }
        .login-left h1 { font-size: 1.9rem; font-weight: 800; margin-bottom: 12px; }
        .login-left p  { opacity: .8; font-size: .95rem; margin-bottom: 32px; }
        .role-pill {
            display: inline-flex; align-items: center; gap: 10px;
            background: rgba(255,255,255,.12); border-radius: 30px;
            padding: 10px 18px; margin-bottom: 12px; font-size: .88rem;
        }
        .role-pill i { font-size: 1.1rem; }
        .login-right {
            flex: 1; background: #fff; padding: 50px 40px;
            display: flex; flex-direction: column; justify-content: center;
        }
        .login-right h2 { color: #1a5276; font-weight: 700; margin-bottom: 6px; }
        .login-right p  { color: #777; font-size: .9rem; margin-bottom: 28px; }
        .form-label { font-weight: 600; font-size: .88rem; color: #444; }
        .form-control {
            border-radius: 8px; padding: 11px 14px; font-size: .95rem;
            border: 1.5px solid #dee2e6;
        }
        .form-control:focus { border-color: #2980b9; box-shadow: 0 0 0 .2rem rgba(41,128,185,.2); }
        .btn-login {
            background: linear-gradient(135deg, #1a5276, #2980b9);
            color: #fff; border: none; border-radius: 8px;
            padding: 12px; font-size: 1rem; font-weight: 600;
            width: 100%; margin-top: 8px; cursor: pointer;
            transition: opacity .2s;
        }
        .btn-login:hover { opacity: .9; }
        .input-group-text { background: #f8f9fa; border: 1.5px solid #dee2e6; }
        #error-msg { display: none; }
        .demo-box {
            background: #eaf4fb; border-radius: 10px; padding: 14px 18px;
            margin-top: 20px; font-size: .83rem; color: #1a5276;
        }
        .demo-box strong { display: block; margin-bottom: 6px; }
        .demo-row { display: flex; justify-content: space-between; padding: 2px 0; }
        @media (max-width: 640px) { .login-left { display: none; } }
    </style>
</head>
<body>

<div class="login-wrapper">
    <!-- LEFT PANEL -->
    <div class="login-left">
        <div style="font-size:2.8rem; margin-bottom:16px;"><i class="fas fa-building"></i></div>
        <h1>RentManager</h1>
        <p>A complete rental property management solution for landlords, managers and tenants.</p>
        <div class="role-pill"><i class="fas fa-shield-alt"></i> Admin — Full system access</div>
        <div class="role-pill"><i class="fas fa-home"></i> Landlord — Manage your properties</div>
        <div class="role-pill"><i class="fas fa-user"></i> Tenant — View your lease & payments</div>
    </div>

    <!-- RIGHT PANEL -->
    <div class="login-right">
        <h2><i class="fas fa-sign-in-alt me-2"></i>Welcome Back</h2>
        <p>Sign in to access your dashboard</p>

        <div class="alert alert-danger" id="error-msg" role="alert">
            <i class="fas fa-times-circle me-2"></i><span id="error-text"></span>
        </div>

        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-envelope text-muted"></i></span>
                <input type="email" class="form-control" id="email" placeholder="Enter your email" autocomplete="email">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-lock text-muted"></i></span>
                <input type="password" class="form-control" id="password" placeholder="Enter your password" autocomplete="current-password">
                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                    <i class="fas fa-eye" id="eye-icon"></i>
                </button>
            </div>
        </div>

        <button class="btn-login" onclick="doLogin()" id="login-btn">
            <i class="fas fa-sign-in-alt me-2"></i> Sign In
        </button>

        <!-- DEMO CREDENTIALS -->
        <div class="demo-box">
            <strong><i class="fas fa-info-circle me-1"></i> Demo Accounts (all use same password: <code>password</code>)</strong>
            <div class="demo-row"><span>🛡️ Admin</span><span>admin@rentmanager.com</span></div>
            <div class="demo-row"><span>🏠 Landlord</span><span>john.kamau@email.com</span></div>
            <div class="demo-row"><span>👤 Tenant</span><span>alice.njeri@email.com</span></div>
        </div>
    </div>
</div>

<script>
    // Allow Enter key to submit
    document.addEventListener('keydown', e => { if (e.key === 'Enter') doLogin(); });

    async function doLogin() {
        const email    = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;
        const btn      = document.getElementById('login-btn');
        const errMsg   = document.getElementById('error-msg');
        const errText  = document.getElementById('error-text');

        if (!email || !password) {
            errText.textContent = 'Please enter your email and password.';
            errMsg.style.display = 'block';
            return;
        }

        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Signing in...';
        btn.disabled  = true;

        try {
            const res = await fetch('/rental_v2/modules/auth/auth.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action: 'login', email, password }),
            });
            const data = await res.json();
            if (data.success) {
                btn.innerHTML = '<i class="fas fa-check me-2"></i> Success! Redirecting...';
                window.location.href = data.data.redirect;
            } else {
                errText.textContent  = data.message;
                errMsg.style.display = 'block';
                btn.innerHTML = '<i class="fas fa-sign-in-alt me-2"></i> Sign In';
                btn.disabled  = false;
            }
        } catch (err) {
            errText.textContent  = 'Network error. Please try again.';
            errMsg.style.display = 'block';
            btn.innerHTML = '<i class="fas fa-sign-in-alt me-2"></i> Sign In';
            btn.disabled  = false;
        }
    }

    function togglePassword() {
        const input = document.getElementById('password');
        const icon  = document.getElementById('eye-icon');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }
</script>
</body>
</html>
