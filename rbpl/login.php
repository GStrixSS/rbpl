<?php
require_once 'includes/auth.php';

if (isLoggedIn()) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: manager/dashboard.php");
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if (empty($username) || empty($password) || empty($role)) {
        $error = 'Semua field harus diisi!';
    } else {
        $login = loginUser($username, $password, $role);
        if ($login['success']) {
            header("Location: " . ($role == 'admin' ? 'admin/dashboard.php' : 'manager/dashboard.php'));
            exit();
        } else {
            $error = $login['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Login - Mr. Mads</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }

        :root {
            --primary: #C89A2E;
            --primary-dark: #a87e20;
            --bg-dark: #2d3748;
            --danger: #ef4444;
        }

        body {
            background: #1a202c;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .phone-frame {
            width: 390px;
            min-height: 844px;
            background: var(--bg-dark);
            border-radius: 44px;
            border: 6px solid #4a5568;
            box-shadow: 0 32px 80px rgba(0,0,0,0.6);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 1.5rem;
            overflow: hidden;
            position: relative;
        }

        /* Notch */
        .phone-frame::before {
            content: '';
            position: absolute;
            top: 0; left: 50%; transform: translateX(-50%);
            width: 120px; height: 28px;
            background: #4a5568;
            border-radius: 0 0 18px 18px;
        }

        .app-logo {
            width: 70px; height: 70px;
            background: var(--primary);
            border-radius: 20px;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 1rem;
            box-shadow: 0 8px 24px rgba(200,154,46,0.4);
        }

        .app-logo svg { width: 34px; height: 34px; stroke: white; }

        .app-name { font-size: 1.5rem; font-weight: 700; color: #fff; text-align: center; margin-bottom: 0.2rem; }
        .app-sub { font-size: 0.8rem; color: #a0aec0; text-align: center; margin-bottom: 1.75rem; }

        .card {
            background: #fff;
            border-radius: 24px;
            padding: 1.6rem 1.4rem;
            width: 100%;
            box-shadow: 0 20px 48px rgba(0,0,0,0.25);
        }

        .card-title { font-size: 1.05rem; font-weight: 700; color: #111827; text-align: center; margin-bottom: 0.25rem; }
        .card-sub { font-size: 0.78rem; color: #6b7280; text-align: center; margin-bottom: 1.25rem; }

        .alert {
            background: #fef2f2; border: 1px solid #fee2e2; color: var(--danger);
            border-radius: 10px; padding: 0.7rem 0.9rem; font-size: 0.82rem; margin-bottom: 0.9rem;
        }

        .role-label { font-size: 0.8rem; font-weight: 600; color: #374151; margin-bottom: 0.55rem; }
        .role-label span { color: var(--danger); }

        .role-options { display: flex; gap: 0.65rem; margin-bottom: 1.1rem; }
        .role-card { flex: 1; position: relative; }
        .role-card input[type="radio"] { position: absolute; opacity: 0; width: 0; height: 0; }

        .role-content {
            display: flex; flex-direction: column; align-items: center;
            padding: 0.85rem 0.4rem;
            background: #f9fafb; border: 2px solid #e5e7eb;
            border-radius: 14px; cursor: pointer; transition: all 0.2s; text-align: center;
        }

        .role-card input:checked + .role-content { background: #fdf8ec; border-color: var(--primary); }

        .role-icon {
            width: 34px; height: 34px; background: #f3f4f6;
            border-radius: 9px; display: flex; align-items: center; justify-content: center;
            margin-bottom: 0.45rem; transition: background 0.2s;
        }

        .role-card input:checked + .role-content .role-icon { background: #fef3c7; }
        .role-icon svg { width: 17px; height: 17px; stroke: #6b7280; transition: stroke 0.2s; }
        .role-card input:checked + .role-content .role-icon svg { stroke: var(--primary); }

        .role-title { font-size: 0.77rem; font-weight: 600; color: #1f2937; }
        .role-desc { font-size: 0.68rem; color: #6b7280; }

        .form-group { margin-bottom: 0.9rem; }
        .form-group label { font-size: 0.8rem; font-weight: 600; color: #374151; display: block; margin-bottom: 0.35rem; }
        .form-group label span { color: var(--danger); }

        .input-wrap { position: relative; }
        .input-wrap span { position: absolute; left: 0.8rem; top: 50%; transform: translateY(-50%); font-size: 0.9rem; pointer-events: none; }

        .input-wrap input {
            width: 100%; padding: 0.7rem 1rem 0.7rem 2.4rem;
            border: 1.5px solid #e5e7eb; border-radius: 12px;
            font-size: 0.875rem; background: #f9fafb; color: #111827; transition: all 0.2s;
        }

        .input-wrap input:focus {
            outline: none; border-color: var(--primary); background: #fff;
            box-shadow: 0 0 0 3px rgba(200,154,46,0.12);
        }

        .input-wrap input::placeholder { color: #9ca3af; }

        .btn-login {
            width: 100%; padding: 0.82rem; background: var(--primary);
            color: #fff; border: none; border-radius: 14px;
            font-size: 0.95rem; font-weight: 700; cursor: pointer;
            margin-bottom: 1rem; box-shadow: 0 4px 14px rgba(200,154,46,0.35);
            transition: all 0.2s; letter-spacing: 0.3px;
        }

        .btn-login:active { transform: scale(0.98); }

        .info-box { background: #fdf8ec; border: 1px solid #f0dfa0; border-radius: 12px; padding: 0.8rem 0.9rem; }
        .info-box h4 { font-size: 0.78rem; font-weight: 600; color: #374151; margin-bottom: 0.35rem; }
        .info-box ul { list-style: none; }
        .info-box ul li { font-size: 0.75rem; color: #a87e20; margin-bottom: 0.2rem; }
        .info-box ul li:last-child { margin-bottom: 0; }

        /* On small screens, remove the frame */
        @media (max-width: 430px) {
            body { background: var(--bg-dark); align-items: flex-start; }
            .phone-frame { width: 100%; min-height: 100vh; border-radius: 0; border: none; box-shadow: none; padding: 2rem 1.25rem; }
            .phone-frame::before { display: none; }
        }
    </style>
</head>
<body>
<div class="phone-frame">
    <div class="app-logo">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>
        </svg>
    </div>
    <div class="app-name">Mr. Mads</div>
    <div class="app-sub">Sistem Manajemen Gudang</div>

    <div class="card">
        <div class="card-title">Selamat Datang</div>
        <div class="card-sub">Pilih role dan login untuk melanjutkan</div>

        <?php if ($error): ?>
            <div class="alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="role-label">Pilih Role <span>*</span></div>
            <div class="role-options">
                <div class="role-card">
                    <input type="radio" name="role" id="role_admin" value="admin" required>
                    <label for="role_admin" class="role-content">
                        <div class="role-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                        </div>
                        <div class="role-title">Admin Gudang</div>
                        <div class="role-desc">Akses Penuh</div>
                    </label>
                </div>
                <div class="role-card">
                    <input type="radio" name="role" id="role_manager" value="manager" required>
                    <label for="role_manager" class="role-content">
                        <div class="role-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                        </div>
                        <div class="role-title">Manajer Gudang</div>
                        <div class="role-desc">View Laporan</div>
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label>Username <span>*</span></label>
                <div class="input-wrap">
                    <span>👤</span>
                    <input type="text" name="username" placeholder="Masukkan username" required autocomplete="username">
                </div>
            </div>

            <div class="form-group">
                <label>Password <span>*</span></label>
                <div class="input-wrap">
                    <span>🔒</span>
                    <input type="password" name="password" placeholder="Masukkan password" required autocomplete="current-password">
                </div>
            </div>

            <button type="submit" class="btn-login">Login</button>
        </form>

        <div class="info-box">
            <h4>Informasi:</h4>
            <ul>
                <li>• Admin Gudang: Dapat mengelola semua data operasional</li>
                <li>• Manajer Gudang: Hanya dapat melihat laporan</li>
            </ul>
        </div>
    </div>
</div>
</body>
</html>