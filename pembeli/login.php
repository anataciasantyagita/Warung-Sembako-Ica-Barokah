<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if (!empty($email) && !empty($password)) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id']    = $user['user_id'];
                    $_SESSION['user_nama']  = $user['name'];
                    $_SESSION['user_email'] = $user['email'];

                    header("Location: akun.php");
                    exit();
                } else {
                    $error = "Password yang Anda masukkan salah!";
                }
            } else {
                $error = "Email tidak terdaftar di database!";
            }
        } else {
            $error = "Query database gagal: " . $conn->error;
        }
    } else {
        $error = "Silakan isi email dan password!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Warung Sembako Ica Barokah</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background-color: #fdfbf7;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .login-card {
            background: #ffffff;
            width: 100%;
            max-width: 380px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(16, 43, 72, 0.08);
            border: 1px solid #f0e6d2;
            overflow: hidden;
            padding: 30px;
        }

        .brand-title {
            text-align: center;
            color: #0f2a4a;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 2px;
        }

        .brand-subtitle {
            text-align: center;
            color: #c49a45;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .form-title {
            text-align: center;
            font-size: 15px;
            color: #0f2a4a;
            margin-bottom: 18px;
            font-weight: 600;
        }

        .input-group {
            margin-bottom: 15px;
        }

        .input-group label {
            display: block;
            font-size: 13px;
            color: #555;
            margin-bottom: 6px;
            font-weight: 500;
        }

        .input-group input {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background-color: #f9f9f9;
            font-size: 13px;
            outline: none;
        }

        .input-group input:focus {
            border-color: #0f2a4a;
            background-color: #fff;
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background-color: #0f2a4a;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
        }

        .btn-submit:hover {
            background-color: #163b66;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 8px;
            font-size: 12px;
            margin-bottom: 15px;
            text-align: center;
        }

        .bottom-links {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
            color: #666;
        }

        .bottom-links a {
            color: #c49a45;
            text-decoration: none;
            font-weight: 600;
        }

        .bottom-links a.back-home {
            display: inline-block;
            margin-top: 12px;
            color: #0f2a4a;
            font-size: 12px;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <h2 class="brand-title">Warung Sembako</h2>
        <p class="brand-subtitle">Ica Barokah</p>

        <h3 class="form-title">Masuk ke Akun Anda</h3>

        <?php if (!empty($error)): ?>
            <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="input-group">
                <label>Email</label>
                <input type="email" name="email" required placeholder="Masukkan email anda">
            </div>

            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Masukkan password">
            </div>

            <button type="submit" class="btn-submit">Masuk</button>
        </form>

        <div class="bottom-links">
            Belum punya akun? <a href="register.php">Daftar di sini</a>
            <br>
            <a href="index.php" class="back-home">◄ Kembali ke Beranda</a>
        </div>
    </div>

</body>
</html>