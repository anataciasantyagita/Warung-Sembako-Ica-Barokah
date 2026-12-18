<?php
session_start();

include 'koneksi.php';

mysqli_set_charset($conn, "utf8mb4");

$error = "";

/* =====================================
   JIKA ADMIN SUDAH LOGIN
===================================== */

if (isset($_SESSION['admin'])) {
    header("Location: dashboard.php");
    exit;
}

/* =====================================
   PROSES LOGIN ADMIN
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {

        $error = "Email dan password wajib diisi.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Format email tidak valid.";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT user_id, name, email, password, role
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "s",
                $email
            );

            mysqli_stmt_execute($stmt);

            $hasil = mysqli_stmt_get_result($stmt);

            $user = mysqli_fetch_assoc($hasil);

            if (
                $user &&
                $user['role'] === 'admin' &&
                password_verify($password, $user['password'])
            ) {

                session_regenerate_id(true);

                $_SESSION['admin'] = true;

                $_SESSION['admin_id'] = (int)$user['user_id'];

                $_SESSION['admin_email'] = $user['email'];

                $_SESSION['admin_name'] = $user['name'];

                mysqli_stmt_close($stmt);

                header("Location: dashboard.php");
                exit;

            } else {

                $error = "Email atau password administrator salah.";
            }

            mysqli_stmt_close($stmt);

        } else {

            $error = "Terjadi kesalahan pada sistem login.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login Admin | Ica Barokah</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    rel="stylesheet"
>

<style>

/* =====================================
   GLOBAL
===================================== */

:root {
    --navy: #14243b;
    --navy-dark: #0d192b;
    --gold: #c8a44d;
    --gold-light: #f5edda;
    --text: #243247;
    --muted: #8490a0;
    --border: #e8edf2;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;

    min-height: 100vh;

    background:
        radial-gradient(
            circle at 10% 15%,
            #f6f5ef 0%,
            transparent 38%
        ),
        radial-gradient(
            circle at 90% 85%,
            #edf0f7 0%,
            transparent 40%
        ),
        #f7f8fc;

    color: var(--text);

    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;

    padding: 35px 20px;
}

/* =====================================
   LOGIN CONTAINER
===================================== */

.login-container {
    width: 100%;
    max-width: 516px;
}

/* =====================================
   BRAND
===================================== */

.brand {
    text-align: center;
    margin-bottom: 30px;
}

.brand-icon {
    width: 84px;
    height: 84px;

    background: var(--navy);

    border-radius: 50%;

    display: flex;
    align-items: center;
    justify-content: center;

    margin: 0 auto 23px;

    color: #e4bd65;

    font-size: 37px;

    box-shadow: 0 10px 25px rgba(20,36,59,.12);
}

.brand h1 {
    font-size: 29px;
    font-weight: 800;

    color: var(--navy);

    letter-spacing: -.8px;
}

.brand h2 {
    font-size: 22px;
    font-weight: 800;

    color: #ae8a3e;

    margin-top: 5px;
}

.brand p {
    font-size: 13px;
    color: #9099a5;

    margin-top: 14px;
}

/* =====================================
   LOGIN CARD
===================================== */

.login-box {
    width: 100%;

    background: #ffffff;

    border: 1px solid #edf0f3;

    border-radius: 30px;

    padding: 42px 40px 43px;

    box-shadow:
        0 15px 45px rgba(20,36,59,.055);
}

/* =====================================
   LOGIN TITLE
===================================== */

.login-title {
    text-align: center;
    margin-bottom: 36px;
}

.login-title h3 {
    font-size: 23px;
    font-weight: 800;

    color: var(--navy);

    letter-spacing: -.5px;
}

.login-title p {
    font-size: 12px;

    color: #9099a5;

    margin-top: 14px;

    line-height: 1.7;
}

/* =====================================
   FORM
===================================== */

.form-group {
    margin-bottom: 24px;
}

.form-group label {
    display: block;

    font-size: 13px;
    font-weight: 700;

    color: #4c5665;

    margin-bottom: 11px;
}

/* =====================================
   INPUT
===================================== */

.input-wrapper {
    position: relative;
}

.input-wrapper .input-icon {
    position: absolute;

    left: 18px;
    top: 50%;

    transform: translateY(-50%);

    font-size: 19px;

    color: #a8b0bb;

    pointer-events: none;
}

.input-wrapper input {
    width: 100%;

    height: 58px;

    padding: 0 52px;

    background: white;

    border: 1px solid #dfe4e9;

    border-radius: 17px;

    font-family: inherit;

    font-size: 13px;

    color: var(--text);

    outline: none;

    transition: .2s;
}

.input-wrapper input::placeholder {
    color: #aab1bb;
}

.input-wrapper input:focus {
    border-color: var(--gold);

    box-shadow:
        0 0 0 4px rgba(200,164,77,.10);
}

/* =====================================
   PASSWORD TOGGLE
===================================== */

.toggle-password {
    position: absolute;

    right: 12px;
    top: 50%;

    transform: translateY(-50%);

    width: 39px;
    height: 39px;

    border-radius: 50%;

    background: #f4f6f9;

    border: none;

    color: #8e9baa;

    font-size: 18px;

    cursor: pointer;

    display: flex;
    align-items: center;
    justify-content: center;

    transition: .2s;
}

.toggle-password:hover {
    background: var(--gold-light);
    color: #a17b2c;
}

/* =====================================
   BUTTON LOGIN
===================================== */

.btn-login {
    width: 100%;

    height: 58px;

    border: none;

    border-radius: 30px;

    background: linear-gradient(
        100deg,
        #f2c455 0%,
        #f8d47b 55%,
        #ffe3a2 100%
    );

    color: #1b2431;

    font-family: inherit;

    font-size: 14px;
    font-weight: 800;

    cursor: pointer;

    margin-top: 1px;

    display: flex;
    align-items: center;
    justify-content: center;

    gap: 12px;

    box-shadow:
        0 8px 18px rgba(224,174,64,.18);

    transition: .2s;
}

.btn-login i {
    font-size: 20px;
}

.btn-login:hover {
    transform: translateY(-2px);

    box-shadow:
        0 12px 25px rgba(224,174,64,.25);
}

.btn-login:active {
    transform: translateY(0);
}

/* =====================================
   ERROR MESSAGE
===================================== */

.error {
    display: flex;
    align-items: center;

    gap: 11px;

    padding: 14px 15px;

    background: #fff0f0;

    border: 1px solid #ffd7d7;

    border-radius: 11px;

    color: #b91c1c;

    font-size: 12px;

    line-height: 1.6;

    margin-bottom: 25px;
}

.error i {
    font-size: 18px;
    flex-shrink: 0;
}

/* =====================================
   ADMIN INFORMATION
===================================== */

.admin-section {
    margin-top: 30px;

    padding-top: 26px;

    border-top: 1px solid #edf0f3;

    text-align: center;
}

.admin-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    gap: 9px;

    padding: 12px 18px;

    background: #fff8e9;

    color: #a17b2c;

    border-radius: 25px;

    font-size: 11px;
    font-weight: 800;
}

.admin-badge i {
    font-size: 14px;
}

.admin-section p {
    font-size: 11px;

    color: #929ba6;

    line-height: 1.9;

    margin-top: 16px;
}

/* =====================================
   FOOTER
===================================== */

.footer {
    text-align: center;

    margin-top: 34px;
}

.footer p {
    color: #9099a5;

    font-size: 11px;

    line-height: 1.9;
}

.footer strong {
    color: #7c8795;
    font-weight: 700;
}

/* =====================================
   RESPONSIVE
===================================== */

@media (max-width: 600px) {

    body {
        padding: 30px 15px;
    }

    .login-container {
        max-width: 100%;
    }

    .brand-icon {
        width: 72px;
        height: 72px;

        font-size: 31px;
    }

    .brand h1 {
        font-size: 24px;
    }

    .brand h2 {
        font-size: 19px;
    }

    .brand p {
        font-size: 11px;
    }

    .login-box {
        padding: 33px 24px;

        border-radius: 23px;
    }

    .login-title h3 {
        font-size: 20px;
    }

    .login-title p {
        font-size: 11px;
    }

    .input-wrapper input {
        height: 54px;
        font-size: 12px;
    }

    .btn-login {
        height: 55px;
        font-size: 12px;
    }

}

@media (max-width: 360px) {

    .login-box {
        padding: 28px 17px;
    }

    .brand h1 {
        font-size: 21px;
    }

    .login-title h3 {
        font-size: 18px;
    }

}

</style>

</head>

<body>

<div class="login-container">

    <!-- =====================================
         BRAND TOKO
    ===================================== -->

    <div class="brand">

        <div class="brand-icon">

            <i class="bi bi-shop-window"></i>

        </div>

        <h1>Warung Sembako</h1>

        <h2>Ica Barokah</h2>

        <p>Sistem ERP Manajemen Toko</p>

    </div>

    <!-- =====================================
         LOGIN CARD
    ===================================== -->

    <div class="login-box">

        <div class="login-title">

            <h3>Selamat Datang Kembali!</h3>

            <p>
                Masuk ke akun administrator untuk
                mengelola operasional toko.
            </p>

        </div>

        <!-- ERROR -->

        <?php if ($error !== ''): ?>

            <div class="error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </span>

            </div>

        <?php endif; ?>

        <!-- =====================================
             FORM LOGIN
        ===================================== -->

        <form method="POST" action="login.php">

            <!-- EMAIL -->

            <div class="form-group">

                <label for="email">
                    Alamat Email
                </label>

                <div class="input-wrapper">

                    <i class="bi bi-envelope input-icon"></i>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Masukkan email administrator"
                        value="<?= htmlspecialchars(
                            $_POST['email'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        autocomplete="username"
                        required
                    >

                </div>

            </div>

            <!-- PASSWORD -->

            <div class="form-group">

                <label for="password">
                    Password
                </label>

                <div class="input-wrapper">

                    <i class="bi bi-lock input-icon"></i>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword()"
                        aria-label="Tampilkan atau sembunyikan password"
                    >

                        <i class="bi bi-eye"></i>

                    </button>

                </div>

            </div>

            <!-- BUTTON LOGIN -->

            <button
                type="submit"
                class="btn-login"
            >

                <span>Masuk ke Dashboard</span>

                <i class="bi bi-arrow-right-circle"></i>

            </button>

        </form>

        <!-- =====================================
             ADMIN INFORMATION
        ===================================== -->

        <div class="admin-section">

            <div class="admin-badge">

                <i class="bi bi-shield-lock-fill"></i>

                <span>Akses Khusus Administrator</span>

            </div>

            <p>
                Halaman ini hanya dapat diakses oleh
                pengelola Warung Sembako Ica Barokah.
            </p>

        </div>

    </div>

    <!-- =====================================
         FOOTER
    ===================================== -->

    <div class="footer">

        <p>

            &copy; <?= date('Y') ?>

            <strong>
                Warung Sembako Ica Barokah
            </strong>

            <br>

            ERP Management System

        </p>

    </div>

</div>

<!-- =====================================
     JAVASCRIPT
===================================== -->

<script>

function togglePassword() {

    const input = document.getElementById('password');

    const icon = document.querySelector(
        '.toggle-password i'
    );

    if (input.type === 'password') {

        input.type = 'text';

        icon.classList.remove('bi-eye');

        icon.classList.add('bi-eye-slash');

    } else {

        input.type = 'password';

        icon.classList.remove('bi-eye-slash');

        icon.classList.add('bi-eye');

    }

}

</script>

</body>
</html>