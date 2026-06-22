
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arsip Surat Kecamatan</title>
    <link rel="stylesheet" href="css/login.css">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: radial-gradient(circle at top left, #4f8aff, #2563eb 35%, #0f172a 100%);
        }

        .login-container {
            width: 380px;
            max-width: 92%;
            background: rgba(255, 255, 255, 0.96);
            border-radius: 24px;
            padding: 28px 26px 24px;
            box-shadow:
                0 18px 35px rgba(15, 23, 42, 0.28),
                0 0 0 1px rgba(148, 163, 184, 0.25);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .login-container::before,
        .login-container::after {
            content: "";
            position: absolute;
            border-radius: 999px;
            filter: blur(18px);
            opacity: 0.4;
            z-index: -1;
        }

        .login-container::before {
            width: 140px;
            height: 140px;
            background: linear-gradient(135deg, #60a5fa, #1d4ed8);
            top: -60px;
            right: -40px;
        }

        .login-container::after {
            width: 110px;
            height: 110px;
            background: linear-gradient(135deg, #22c55e, #16a34a);
            bottom: -40px;
            left: -30px;
        }

        .page-title {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            color: #2563eb;
        }

        .page-subtitle {
            margin: 4px 0 12px;
            font-size: 0.95rem;
            font-weight: 500;
            color: #4b5563;
        }

        #form-title {
            margin: 0 0 18px;
            font-size: 1.1rem;
            font-weight: 600;
            color: #111827;
        }

        .login-form,
        #register-form {
            margin: 0;
        }

        .input-group {
            position: relative;
            margin-bottom: 16px;
            text-align: left;
        }

        .input-group input[type="text"],
        .input-group input[type="password"] {
            width: 100%;
            border-radius: 14px;
            border: 1px solid #e5e7eb;
            padding: 12px 42px 10px 42px;
            font-size: 0.95rem;
            outline: none;
            background: #f9fafb;
            transition: border-color 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
        }

        .input-group input::placeholder {
            color: transparent;
        }

        .input-group input:focus {
            background: #ffffff;
            border-color: #2563eb;
            box-shadow: 0 0 0 1px rgba(37, 99, 235, 0.12),
                        0 8px 16px rgba(15, 23, 42, 0.10);
        }

        .input-group label {
            position: absolute;
            left: 42px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 0.9rem;
            color: #9ca3af;
            pointer-events: none;
            transition: all 0.18s ease;
            background: transparent;
        }

        .input-group::before {
            content: attr(data-icon);
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1rem;
            opacity: 0.85;
        }

        /* floating label saat ada isi / fokus */
        .input-group input:focus + label,
        .input-group input:not(:placeholder-shown) + label {
            top: 6px;
            font-size: 0.72rem;
            padding: 0 6px;
            border-radius: 999px;
            background: #ffffff;
            color: #2563eb;
        }

        .password-wrapper {
            position: relative;
        }

        .toggle-eye {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 1rem;
            color: #9ca3af;
            transition: color 0.18s ease, transform 0.18s ease;
        }

        .toggle-eye:hover {
            color: #4b5563;
            transform: translateY(-50%) scale(1.05);
        }

        .login-btn {
            width: 100%;
            border-radius: 999px;
            padding: 11px 16px;
            border: none;
            cursor: pointer;
            font-size: 0.98rem;
            font-weight: 600;
            letter-spacing: 0.03em;
            margin-top: 8px;
            transition: transform 0.12s ease, box-shadow 0.12s ease, filter 0.12s ease;
            color: #ffffff;
        }

        .login-btn.primary {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            box-shadow: 0 12px 22px rgba(37, 99, 235, 0.45);
        }

        .login-btn.success {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            box-shadow: 0 12px 22px rgba(34, 197, 94, 0.45);
        }

        .login-btn:hover {
            filter: brightness(1.03);
            transform: translateY(-1px);
            box-shadow: 0 16px 28px rgba(15, 23, 42, 0.40);
        }

        .login-btn:active {
            transform: translateY(1px);
            box-shadow: 0 8px 16px rgba(15, 23, 42, 0.28);
        }

        .toggle-wrapper {
            margin-top: 14px;
            font-size: 0.85rem;
            color: #6b7280;
        }

        .toggle-link {
            color: #2563eb;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
        }

        .toggle-link:hover {
            text-decoration: underline;
        }

        .alert {
            margin-top: 14px;
            font-size: 0.83rem;
            padding: 8px 10px;
            border-radius: 10px;
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            text-align: left;
        }

        /* Email khusus register */
        .email-wrapper {
            position: relative;
        }

        .email-wrapper .email-domain {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 0.9rem;
            color: #6b7280;
        }

        .email-wrapper input[type="text"] {
            padding-right: 100px;
        }

        @media (max-width: 420px) {
            .login-container {
                padding: 24px 18px 20px;
                border-radius: 20px;
            }

            .page-subtitle {
                font-size: 0.9rem;
            }
        }

        /* sembunyikan form register default */
        #register-form { display: none; }
    </style>
</head>
<body>
    <div class="login-container">
        <h2 class="page-title">Selamat datang di</h2>
        <h3 class="page-subtitle">Arsip Kecamatan Tanjungsari</h3>
        <h2 id="form-title">Login Page</h2>

        <!-- Form Login -->
        <form method="POST" action="backend.php" class="login-form" id="login-form">
            <div class="input-group" data-icon="👤">
                <input type="text" name="username" required placeholder=" ">
                <label>Username</label>
            </div>

            <div class="input-group password-wrapper" data-icon="🔒">
                <input type="password" name="password" id="login-pass" required placeholder=" ">
                <label>Password</label>
                <span class="toggle-eye" onclick="togglePassword('login-pass', this)">👁</span>
            </div>

            <button type="submit" class="login-btn primary">🔑 Masuk</button>
        </form>

        <!-- Form Daftar -->
        <form method="POST" action="register.php" id="register-form">
            <div class="input-group" data-icon="👤">
                <input type="text" name="username" required placeholder=" ">
                <label>Username</label>
            </div>

            <div class="input-group email-wrapper" data-icon="📧">
                <input type="text" id="email-prefix" name="email_prefix" required placeholder=" ">
                <label class="email-text">Email</label>
                <span class="email-domain">@gmail.com</span>
                <input type="hidden" id="email" name="email">
            </div>

            <div class="input-group password-wrapper" data-icon="🔒">
                <input type="password" name="password" id="reg-pass" required placeholder=" ">
                <label>Password</label>
                <span class="toggle-eye" onclick="togglePassword('reg-pass', this)">👁</span>
            </div>

            <button type="submit" class="login-btn success">📝 Daftar</button>
        </form>

       

        <?php
        if (isset($_GET['msg']) && $_GET['msg'] !== '') {
            echo "<p class='alert'>" . htmlspecialchars($_GET['msg']) . "</p>";
        }

        if (!empty($_GET['logout']) && $_GET['logout'] == "true") {
            if (file_exists('token.json')) unlink('token.json');
            echo "<p class='alert' style='background:#ecfdf5;border-color:#bbf7d0;color:#166534;'>✅ Anda sudah logout.</p>";
        }
        ?>
    </div>

    <script>
        function toggleForms() {
            const loginForm   = document.getElementById('login-form');
            const registerForm = document.getElementById('register-form');
            const title       = document.getElementById('form-title');
            const toggleText  = document.getElementById('toggle-text');

            if (registerForm.style.display === 'none' || registerForm.style.display === '') {
                loginForm.style.display = 'none';
                registerForm.style.display = 'block';
                title.textContent = "Daftar Akun Baru";
                toggleText.textContent = "Sudah punya akun? Login di sini";
            } else {
                registerForm.style.display = 'none';
                loginForm.style.display = 'block';
                title.textContent = "Login Page";
                toggleText.textContent = "Belum punya akun? Daftar di sini";
            }
        }

        function togglePassword(id, el) {
            const input = document.getElementById(id);
            if (input.type === "password") {
                input.type = "text";
                el.textContent = "🙈";
            } else {
                input.type = "password";
                el.textContent = "👁";
            }
        }

        // tetap boleh pakai animasi fade-in sederhana
        document.addEventListener("DOMContentLoaded", function () {
            const box = document.querySelector('.login-container');
            box.style.opacity = 0;
            box.style.transform = "translateY(10px)";
            setTimeout(() => {
                box.style.transition = "opacity 0.5s ease, transform 0.5s ease";
                box.style.opacity = 1;
                box.style.transform = "translateY(0)";
            }, 80);
        });

        // gabungkan prefix email + domain saat submit
        document.getElementById('register-form').addEventListener('submit', function () {
            const prefix = document.getElementById('email-prefix').value.trim();
            document.getElementById('email').value = prefix + '@gmail.com';
        });
    </script>
</body>
</html>
