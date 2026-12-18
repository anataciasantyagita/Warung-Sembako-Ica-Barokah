<?php
session_start();
include '../config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email    = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if (!empty($name) && !empty($email) && !empty($password)) {
        // Cek email terdaftar di tabel users
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res && $res->num_rows > 0) {
            $error = "Email sudah terdaftar! Gunakan email lain.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $insert->bind_param("sss", $name, $email, $hashed_password);
            
            if ($insert->execute()) {
                $success = "Akun berhasil dibuat! Silakan masuk.";
            } else {
                $error = "Gagal mendaftar, coba lagi.";
            }
        }
    } else {
        $error = "Semua kolom wajib diisi!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Akun - Warung Sembako Ica Barokah</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { background-color: #fdfbf7; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .card { background: #fff; padding: 30px; border-radius: 16px; width: 100%; max-width: 380px; box-shadow: 0 10px 25px rgba(16, 43, 72, 0.08); border: 1px solid #f0e6d2; }
        h2 { color: #0f2a4a; text-align: center; margin-bottom: 2px; font-size: 20px; }
        .subtitle { text-align: center; color: #c49a45; font-size: 14px; font-weight: 600; margin-bottom: 20px; }
        .input-group { margin-bottom: 15px; }
        .input-group label { display: block; font-size: 13px; margin-bottom: 6px; color: #555; font-weight: 500; }
        .input-group input { width: 100%; padding: 10px 14px; border: 1px solid #e0e0e0; border-radius: 8px; background-color: #f9f9f9; font-size: 13px; outline: none; }
        .btn { width: 100%; padding: 12px; background: #0f2a4a; color: #fff; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; margin-top: 10px; }
        .btn:hover { background-color: #163b66; }
        .alert { padding: 10px; border-radius: 8px; font-size: 12px; margin-bottom: 15px; text-align: center; }
        .alert-error { background: #f8d7da; color: #721c24; }
        .alert-success { background: #d4edda; color: #155724; }
        .link { text-align: center; margin-top: 20px; font-size: 13px; color: #666; }
        .link a { color: #c49a45; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Warung Sembako</h2>
        <div class="subtitle">Daftar Akun Baru</div>

        <?php if(!empty($error)): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if(!empty($success)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
        
        <form action="register.php" method="POST">
            <div class="input-group">
                <label>Nama Lengkap</label>
                <input type="text" name="name" required placeholder="Masukkan nama lengkap">
            </div>
            <div class="input-group">
                <label>Email</label>
                <input type="email" name="email" required placeholder="Masukkan email">
            </div>
            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Buat password">
            </div>
            <button type="submit" class="btn">Daftar</button>
        </form>
        <div class="link">Sudah punya akun? <a href="login.php">Masuk di sini</a></div>
    </div>
</body>
</html>