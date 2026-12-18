<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';

mysqli_set_charset($conn, "utf8mb4");

/* =========================================
   FUNGSI BANTUAN
========================================= */

function aman($text) {
    return htmlspecialchars(
        (string)($text ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function nilaiSetting($data, $key, $default = '') {
    return $data[$key] ?? $default;
}

/* =========================================
   CSRF TOKEN
========================================= */

if (empty($_SESSION['csrf_pengaturan'])) {
    $_SESSION['csrf_pengaturan'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_pengaturan'];

$pesan = '';
$error = '';

/* =========================================
   BUAT TABEL PENGATURAN TOKO
========================================= */

$sqlTabel = "
    CREATE TABLE IF NOT EXISTS store_settings (
        setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
        setting_value TEXT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
";

if (!mysqli_query($conn, $sqlTabel)) {
    $error = "Tabel pengaturan toko tidak dapat disiapkan.";
}

/* =========================================
   IDENTIFIKASI ADMIN LOGIN
========================================= */

$adminData = null;
$adminId = 0;

$identitasAdmin = $_SESSION['admin'];

if (
    isset($_SESSION['admin_id']) &&
    is_numeric($_SESSION['admin_id'])
) {

    $adminId = (int)$_SESSION['admin_id'];

} elseif (
    isset($_SESSION['user_id']) &&
    is_numeric($_SESSION['user_id'])
) {

    $adminId = (int)$_SESSION['user_id'];

} elseif (is_array($identitasAdmin)) {

    if (isset($identitasAdmin['user_id'])) {

        $adminId = (int)$identitasAdmin['user_id'];

    } elseif (isset($identitasAdmin['id'])) {

        $adminId = (int)$identitasAdmin['id'];
    }

} elseif (
    is_numeric($identitasAdmin) &&
    (int)$identitasAdmin > 0
) {

    $adminId = (int)$identitasAdmin;
}

if ($adminId > 0) {

    $stmtAdmin = mysqli_prepare(
        $conn,
        "SELECT
            user_id,
            name,
            email,
            phone,
            role,
            password
         FROM users
         WHERE user_id = ?
         AND role = 'admin'
         LIMIT 1"
    );

    if ($stmtAdmin) {

        mysqli_stmt_bind_param(
            $stmtAdmin,
            "i",
            $adminId
        );

        mysqli_stmt_execute($stmtAdmin);

        $hasilAdmin = mysqli_stmt_get_result($stmtAdmin);

        $adminData = mysqli_fetch_assoc($hasilAdmin);

        mysqli_stmt_close($stmtAdmin);
    }
}

/* =========================================
   IDENTIFIKASI ADMIN BERDASARKAN EMAIL
========================================= */

if (!$adminData) {

    $emailSession = '';

    if (isset($_SESSION['admin_email'])) {

        $emailSession = (string)$_SESSION['admin_email'];

    } elseif (
        is_array($identitasAdmin) &&
        isset($identitasAdmin['email'])
    ) {

        $emailSession = (string)$identitasAdmin['email'];

    } elseif (
        is_string($identitasAdmin) &&
        filter_var($identitasAdmin, FILTER_VALIDATE_EMAIL)
    ) {

        $emailSession = $identitasAdmin;
    }

    if ($emailSession !== '') {

        $stmtAdmin = mysqli_prepare(
            $conn,
            "SELECT
                user_id,
                name,
                email,
                phone,
                role,
                password
             FROM users
             WHERE email = ?
             AND role = 'admin'
             LIMIT 1"
        );

        if ($stmtAdmin) {

            mysqli_stmt_bind_param(
                $stmtAdmin,
                "s",
                $emailSession
            );

            mysqli_stmt_execute($stmtAdmin);

            $hasilAdmin = mysqli_stmt_get_result($stmtAdmin);

            $adminData = mysqli_fetch_assoc($hasilAdmin);

            mysqli_stmt_close($stmtAdmin);
        }
    }
}

/* =========================================
   AMBIL PENGATURAN TOKO
========================================= */

$pengaturan = [
    'nama_toko' => 'Warung Sembako Ica Barokah',
    'telepon_toko' => '',
    'email_toko' => '',
    'alamat_toko' => '',
    'latitude_toko' => '-6.30119459498147',
    'longitude_toko' => '106.83597745752597',
    'deskripsi_toko' => 'Menyediakan kebutuhan sembako sehari-hari.'
];

$queryPengaturan = mysqli_query(
    $conn,
    "SELECT setting_key, setting_value
     FROM store_settings"
);

if ($queryPengaturan) {

    while ($row = mysqli_fetch_assoc($queryPengaturan)) {

        if (array_key_exists($row['setting_key'], $pengaturan)) {

            $pengaturan[$row['setting_key']] = $row['setting_value'];
        }
    }
}

/* =========================================
   PROSES FORM
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $tokenKirim = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrfToken, (string)$tokenKirim)) {

        $error = "Sesi formulir tidak valid. Silakan muat ulang halaman.";

    } elseif (isset($_POST['simpan_toko'])) {

        /* =================================
           SIMPAN INFORMASI TOKO
        ================================= */

        $namaToko = trim($_POST['nama_toko'] ?? '');
        $teleponToko = trim($_POST['telepon_toko'] ?? '');
        $emailToko = trim($_POST['email_toko'] ?? '');
        $alamatToko = trim($_POST['alamat_toko'] ?? '');
        $latitudeToko = trim($_POST['latitude_toko'] ?? '');
        $longitudeToko = trim($_POST['longitude_toko'] ?? '');
        $deskripsiToko = trim($_POST['deskripsi_toko'] ?? '');

        if ($namaToko === '') {

            $error = "Nama toko wajib diisi.";

        } elseif (
            $emailToko !== '' &&
            !filter_var($emailToko, FILTER_VALIDATE_EMAIL)
        ) {

            $error = "Format email toko tidak valid.";

        } elseif (strlen($namaToko) > 150) {

            $error = "Nama toko maksimal 150 karakter.";

        } elseif (strlen($teleponToko) > 30) {

            $error = "Nomor telepon maksimal 30 karakter.";

        } elseif (
            $latitudeToko !== '' &&
            (
                !is_numeric($latitudeToko) ||
                (float) $latitudeToko < -90 ||
                (float) $latitudeToko > 90
            )
        ) {

            $error = "Latitude toko harus berupa angka antara -90 dan 90.";

        } elseif (
            $longitudeToko !== '' &&
            (
                !is_numeric($longitudeToko) ||
                (float) $longitudeToko < -180 ||
                (float) $longitudeToko > 180
            )
        ) {

            $error = "Longitude toko harus berupa angka antara -180 dan 180.";

        } else {

            $dataSimpan = [
                'nama_toko' => $namaToko,
                'telepon_toko' => $teleponToko,
                'email_toko' => $emailToko,
                'alamat_toko' => $alamatToko,
                'latitude_toko' => $latitudeToko,
                'longitude_toko' => $longitudeToko,
                'deskripsi_toko' => $deskripsiToko
            ];

            try {

                mysqli_begin_transaction($conn);

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO store_settings
                        (setting_key, setting_value)
                     VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE
                        setting_value = VALUES(setting_value)"
                );

                if (!$stmt) {

                    throw new Exception(
                        "Gagal menyiapkan penyimpanan pengaturan."
                    );
                }

                foreach ($dataSimpan as $key => $value) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ss",
                        $key,
                        $value
                    );

                    if (!mysqli_stmt_execute($stmt)) {

                        throw new Exception(
                            "Gagal menyimpan informasi toko."
                        );
                    }
                }

                mysqli_stmt_close($stmt);

                mysqli_commit($conn);

                header("Location: pengaturan.php?status=toko");
                exit;

            } catch (Throwable $e) {

                mysqli_rollback($conn);

                $error = "Informasi toko gagal disimpan.";
            }
        }

        $pengaturan = [
            'nama_toko' => $namaToko,
            'telepon_toko' => $teleponToko,
            'email_toko' => $emailToko,
            'alamat_toko' => $alamatToko,
            'latitude_toko' => $latitudeToko,
            'longitude_toko' => $longitudeToko,
            'deskripsi_toko' => $deskripsiToko
        ];

    } elseif (isset($_POST['simpan_profil'])) {

        /* =================================
           SIMPAN PROFIL ADMIN
        ================================= */

        if (!$adminData) {

            $error = "Identitas admin pada session login belum tersedia.";

        } else {

            $nama = trim($_POST['nama_admin'] ?? '');
            $email = trim($_POST['email_admin'] ?? '');
            $telepon = trim($_POST['telepon_admin'] ?? '');

            if (
                $nama === '' ||
                !filter_var($email, FILTER_VALIDATE_EMAIL)
            ) {

                $error = "Nama dan email administrator harus valid.";

            } elseif (
                strlen($nama) > 150 ||
                strlen($email) > 190 ||
                strlen($telepon) > 30
            ) {

                $error = "Data profil melebihi batas karakter.";

            } else {

                $id = (int)$adminData['user_id'];

                $cek = mysqli_prepare(
                    $conn,
                    "SELECT user_id
                     FROM users
                     WHERE email = ?
                     AND user_id != ?"
                );

                if (!$cek) {

                    $error = "Gagal memeriksa email administrator.";

                } else {

                    mysqli_stmt_bind_param(
                        $cek,
                        "si",
                        $email,
                        $id
                    );

                    mysqli_stmt_execute($cek);
                    mysqli_stmt_store_result($cek);

                    $emailTerpakai = mysqli_stmt_num_rows($cek) > 0;

                    mysqli_stmt_close($cek);

                    if ($emailTerpakai) {

                        $error = "Email sudah digunakan pengguna lain.";

                    } else {

                        $stmt = mysqli_prepare(
                            $conn,
                            "UPDATE users
                             SET
                                name = ?,
                                email = ?,
                                phone = ?
                             WHERE user_id = ?
                             AND role = 'admin'"
                        );

                        if ($stmt) {

                            mysqli_stmt_bind_param(
                                $stmt,
                                "sssi",
                                $nama,
                                $email,
                                $telepon,
                                $id
                            );

                            if (mysqli_stmt_execute($stmt)) {

                                $adminData['name'] = $nama;
                                $adminData['email'] = $email;
                                $adminData['phone'] = $telepon;

                                if (isset($_SESSION['admin_email'])) {

                                    $_SESSION['admin_email'] = $email;
                                }

                                if (
                                    is_array($_SESSION['admin']) &&
                                    isset($_SESSION['admin']['email'])
                                ) {

                                    $_SESSION['admin']['email'] = $email;
                                }

                                if (
                                    is_array($_SESSION['admin']) &&
                                    isset($_SESSION['admin']['name'])
                                ) {

                                    $_SESSION['admin']['name'] = $nama;
                                }

                                if (
                                    is_string($_SESSION['admin']) &&
                                    filter_var(
                                        $_SESSION['admin'],
                                        FILTER_VALIDATE_EMAIL
                                    )
                                ) {

                                    $_SESSION['admin'] = $email;
                                }

                                mysqli_stmt_close($stmt);

                                header(
                                    "Location: pengaturan.php?status=profil"
                                );
                                exit;

                            } else {

                                $error = "Gagal memperbarui profil admin.";
                            }

                            mysqli_stmt_close($stmt);

                        } else {

                            $error = "Gagal menyiapkan pembaruan profil.";
                        }
                    }
                }
            }
        }

    } elseif (isset($_POST['ganti_password'])) {

        /* =================================
           GANTI PASSWORD ADMIN
        ================================= */

        if (!$adminData) {

            $error = "Identitas admin pada session login belum tersedia.";

        } else {

            $passwordLama = $_POST['password_lama'] ?? '';
            $passwordBaru = $_POST['password_baru'] ?? '';
            $konfirmasi = $_POST['konfirmasi_password'] ?? '';

            if (
                $passwordLama === '' ||
                $passwordBaru === '' ||
                $konfirmasi === ''
            ) {

                $error = "Seluruh kolom password wajib diisi.";

            } elseif (
                !password_verify(
                    $passwordLama,
                    $adminData['password']
                )
            ) {

                $error = "Password lama tidak sesuai.";

            } elseif (strlen($passwordBaru) < 8) {

                $error = "Password baru minimal 8 karakter.";

            } elseif ($passwordBaru !== $konfirmasi) {

                $error = "Konfirmasi password baru tidak cocok.";

            } elseif ($passwordLama === $passwordBaru) {

                $error = "Password baru harus berbeda dari password lama.";

            } else {

                $hashBaru = password_hash(
                    $passwordBaru,
                    PASSWORD_DEFAULT
                );

                $id = (int)$adminData['user_id'];

                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE users
                     SET password = ?
                     WHERE user_id = ?
                     AND role = 'admin'"
                );

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "si",
                        $hashBaru,
                        $id
                    );

                    if (mysqli_stmt_execute($stmt)) {

                        mysqli_stmt_close($stmt);

                        header(
                            "Location: pengaturan.php?status=password"
                        );
                        exit;

                    } else {

                        $error = "Gagal mengganti password.";
                    }

                    mysqli_stmt_close($stmt);

                } else {

                    $error = "Gagal menyiapkan perubahan password.";
                }
            }
        }
    }
}

/* =========================================
   PESAN BERHASIL
========================================= */

$statusPesan = $_GET['status'] ?? '';

if ($statusPesan === 'toko') {

    $pesan = "Informasi toko berhasil diperbarui.";

} elseif ($statusPesan === 'profil') {

    $pesan = "Profil administrator berhasil diperbarui.";

} elseif ($statusPesan === 'password') {

    $pesan = "Password administrator berhasil diganti.";
}

/* =========================================
   DATA TAMPILAN
========================================= */

$namaAdmin = $adminData['name'] ?? 'Administrator';

$emailAdmin = $adminData['email'] ?? '-';

$teleponAdmin = $adminData['phone'] ?? '';

$inisialAdmin = strtoupper(
    substr(trim($namaAdmin), 0, 1)
);

if ($inisialAdmin === '') {
    $inisialAdmin = 'A';
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pengaturan | Ica Barokah</title>

<!-- FONT INTER -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>

<!-- BOOTSTRAP ICONS -->
<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    rel="stylesheet"
>

<style>

/* =====================================
   WARNA UTAMA
===================================== */

:root {
    --navy: #14243b;
    --navy-dark: #0d192b;
    --gold: #c8a44d;
    --gold-light: #f5edda;
    --background: #f5f7fa;
    --white: #ffffff;
    --text: #243247;
    --muted: #8490a0;
    --border: #e8edf2;
    --green: #15803d;
    --red: #b91c1c;
}

/* =====================================
   GLOBAL
===================================== */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Inter', sans-serif;
}

body {
    background: var(--background);
    color: var(--text);
    font-size: 14px;
}

a {
    text-decoration: none;
}

button,
input,
textarea {
    font-family: inherit;
}

/* =====================================
   SIDEBAR
===================================== */

.sidebar {
    width: 255px;
    height: 100vh;
    background: var(--navy-dark);
    position: fixed;
    top: 0;
    left: 0;
    color: white;
    overflow-y: auto;
    z-index: 100;
}

.sidebar::-webkit-scrollbar {
    width: 5px;
}

.sidebar::-webkit-scrollbar-thumb {
    background: #344258;
    border-radius: 10px;
}

.brand {
    padding: 30px 24px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}

.brand h2 {
    color: #e3bf6a;
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -0.5px;
}

.brand p {
    color: #9aa8bc;
    font-size: 12px;
    margin-top: 7px;
}

.menu {
    padding: 20px 12px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 14px;
    color: #aebacc;
    text-decoration: none;
    padding: 13px 15px;
    margin-bottom: 5px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 500;
    transition: 0.2s ease;
}

.menu a i {
    font-size: 17px;
    width: 21px;
    text-align: center;
    flex-shrink: 0;
}

.menu a:hover {
    background: rgba(255,255,255,0.08);
    color: white;
}

.menu a.active {
    background: var(--gold);
    color: var(--navy-dark);
    font-weight: 700;
}

.menu-divider {
    height: 1px;
    background: rgba(255,255,255,0.08);
    margin: 15px 8px;
}

/* =====================================
   MAIN
===================================== */

.main {
    margin-left: 255px;
    min-height: 100vh;
}

/* =====================================
   TOPBAR
===================================== */

.topbar {
    min-height: 78px;
    background: white;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 35px;
    border-bottom: 1px solid var(--border);
}

.topbar-title h3 {
    font-size: 19px;
    color: var(--navy);
    font-weight: 700;
}

.topbar-title p {
    color: var(--muted);
    font-size: 12px;
    margin-top: 5px;
}

.admin-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.avatar {
    width: 40px;
    height: 40px;
    background: var(--navy);
    color: #e3bf6a;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 16px;
}

.admin-info strong {
    display: block;
    color: var(--navy);
    font-size: 13px;
    font-weight: 700;
}

.admin-info small {
    display: block;
    margin-top: 4px;
    color: var(--muted);
    font-size: 11px;
}

/* =====================================
   CONTENT
===================================== */

.content {
    padding: 32px 35px;
    max-width: 1700px;
    margin: auto;
}

.page-heading {
    margin-bottom: 28px;
}

.page-heading .eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: #a17b2c;
    background: var(--gold-light);
    border-radius: 7px;
    padding: 7px 11px;
    font-size: 11px;
    font-weight: 600;
    margin-bottom: 13px;
}

.page-heading h1 {
    color: var(--navy);
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -0.5px;
}

.page-heading p {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.7;
    margin-top: 9px;
}

/* =====================================
   ALERT
===================================== */

.alert {
    display: flex;
    gap: 11px;
    align-items: flex-start;
    padding: 15px 17px;
    border-radius: 10px;
    margin-bottom: 22px;
    font-size: 12px;
    line-height: 1.7;
}

.alert i {
    font-size: 18px;
}

.alert-success {
    background: #e7f7ee;
    color: #166534;
    border: 1px solid #c8ebd5;
}

.alert-danger {
    background: #fff0f0;
    color: #b91c1c;
    border: 1px solid #ffd6d6;
}

.alert-warning {
    background: #fff8e5;
    color: #926b19;
    border: 1px solid #f3e2ae;
}

/* =====================================
   GRID PENGATURAN
===================================== */

.settings-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(320px, 1fr);
    gap: 23px;
    align-items: start;
}

.settings-column {
    display: flex;
    flex-direction: column;
    gap: 23px;
    min-width: 0;
}

/* =====================================
   PANEL
===================================== */

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
}

.panel-header {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 23px 25px;
    border-bottom: 1px solid var(--border);
}

.panel-icon {
    width: 43px;
    height: 43px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.panel-icon.gold {
    color: #a78432;
    background: var(--gold-light);
}

.panel-icon.blue {
    color: #3b70c7;
    background: #e8f0ff;
}

.panel-icon.green {
    color: #228657;
    background: #e8f7ee;
}

.panel-header h2 {
    color: var(--navy);
    font-size: 16px;
    font-weight: 700;
}

.panel-header p {
    color: var(--muted);
    font-size: 12px;
    margin-top: 6px;
    line-height: 1.6;
}

.panel-body {
    padding: 25px;
}

/* =====================================
   FORM
===================================== */

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.field {
    margin-bottom: 19px;
}

.field.full {
    grid-column: 1 / -1;
}

.field label {
    display: block;
    color: var(--navy);
    font-weight: 600;
    font-size: 12px;
    margin-bottom: 9px;
}

.field label .required {
    color: #dc2626;
}

.field input,
.field textarea {
    width: 100%;
    background: white;
    border: 1px solid #dce3ec;
    border-radius: 9px;
    padding: 12px 13px;
    color: var(--text);
    font-size: 12px;
    outline: none;
    transition: 0.2s;
}

.field input::placeholder,
.field textarea::placeholder {
    color: #a0aaba;
    font-size: 12px;
}

.field input:focus,
.field textarea:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(200,164,77,0.12);
}

.field input:disabled {
    background: #f6f8fa;
    color: #9aa5b3;
    cursor: not-allowed;
}

.field textarea {
    min-height: 105px;
    resize: vertical;
    line-height: 1.7;
}

.field small {
    display: block;
    color: var(--muted);
    margin-top: 7px;
    font-size: 11px;
    line-height: 1.6;
}

/* =====================================
   FORM ACTIONS
===================================== */

.form-actions {
    border-top: 1px solid var(--border);
    padding-top: 20px;
    margin-top: 5px;
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

/* =====================================
   BUTTONS
===================================== */

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 15px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    transition: 0.2s;
}

.btn i {
    font-size: 14px;
}

.btn:hover {
    opacity: 0.9;
}

.btn-gold {
    background: var(--gold);
    color: var(--navy-dark);
}

.btn-gold:hover {
    background: #b9953c;
}

.btn-navy {
    background: var(--navy);
    color: white;
}

.btn-navy:hover {
    background: #263e5c;
}

.btn-outline {
    background: white;
    color: var(--navy);
    border: 1px solid var(--border);
}

.btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* =====================================
   PROFILE SUMMARY
===================================== */

.profile-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 17px;
    background: #f7f9fc;
    border: 1px solid var(--border);
    border-radius: 10px;
    margin-bottom: 22px;
}

.profile-avatar {
    width: 49px;
    height: 49px;
    border-radius: 11px;
    background: var(--navy);
    color: #e3bf6a;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    font-weight: 700;
    flex-shrink: 0;
}

.profile-card h3 {
    font-size: 13px;
    font-weight: 700;
    color: var(--navy);
}

.profile-card p {
    margin-top: 6px;
    color: var(--muted);
    font-size: 12px;
    overflow-wrap: anywhere;
}

.profile-role {
    display: inline-block;
    margin-top: 8px;
    color: #926b19;
    background: var(--gold-light);
    padding: 6px 9px;
    border-radius: 6px;
    font-size: 10px;
    font-weight: 600;
}

/* =====================================
   PASSWORD
===================================== */

.password-wrapper {
    position: relative;
}

.password-wrapper input {
    padding-right: 46px;
}

.toggle-password {
    position: absolute;
    top: 50%;
    right: 11px;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--muted);
    font-size: 17px;
    cursor: pointer;
    padding: 5px;
}

/* =====================================
   INFORMATION
===================================== */

.info-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.info-row {
    display: flex;
    align-items: flex-start;
    gap: 11px;
}

.info-row i {
    color: var(--gold);
    font-size: 18px;
    margin-top: 1px;
}

.info-row strong {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: var(--navy);
}

.info-row p {
    margin-top: 5px;
    font-size: 12px;
    color: var(--muted);
    line-height: 1.7;
}

/* =====================================
   FOOTER
===================================== */

.footer {
    padding: 28px 0 5px;
    text-align: center;
    font-size: 11px;
    color: var(--muted);
}

/* =====================================
   RESPONSIVE
===================================== */

@media (max-width: 1150px) {

    .settings-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 700px) {

    .sidebar {
        width: 65px;
    }

    .brand {
        padding: 22px 10px;
        text-align: center;
    }

    .brand h2,
    .brand p,
    .menu span {
        display: none;
    }

    .menu {
        padding: 15px 7px;
    }

    .menu a {
        justify-content: center;
        padding: 13px 5px;
    }

    .menu a i {
        width: auto;
        font-size: 20px;
    }

    .main {
        margin-left: 65px;
    }

    .topbar {
        padding: 15px;
    }

    .topbar-title p,
    .admin-info strong,
    .admin-info small {
        display: none;
    }

    .content {
        padding: 20px 15px;
    }

    .page-heading h1 {
        font-size: 21px;
    }

    .panel-header,
    .panel-body {
        padding: 19px;
    }
}

@media (max-width: 520px) {

    .form-grid {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .settings-grid {
        gap: 17px;
    }

    .settings-column {
        gap: 17px;
    }

    .form-actions .btn {
        width: 100%;
    }
}

</style>

</head>

<body>

<!-- =====================================
     SIDEBAR
===================================== -->

<aside class="sidebar">

    <div class="brand">
        <h2>Ica Barokah</h2>
        <p>ERP Warung Sembako</p>
    </div>

    <nav class="menu">

        <a href="dashboard.php">
            <i class="bi bi-grid-1x2"></i>
            <span>Dashboard</span>
        </a>

        <a href="produk.php">
            <i class="bi bi-box-seam"></i>
            <span>Data Produk</span>
        </a>

        <a href="kategori.php">
            <i class="bi bi-tags"></i>
            <span>Kategori</span>
        </a>

        <a href="stok.php">
            <i class="bi bi-boxes"></i>
            <span>Stok Barang</span>
        </a>

        <a href="barang_masuk.php">
            <i class="bi bi-box-arrow-in-down"></i>
            <span>Barang Masuk</span>
        </a>

        <a href="barang_keluar.php">
            <i class="bi bi-box-arrow-up"></i>
            <span>Barang Keluar</span>
        </a>

        <div class="menu-divider"></div>

        <a href="pesanan.php">
            <i class="bi bi-cart3"></i>
            <span>Pesanan</span>
        </a>

        <a href="pelanggan.php">
            <i class="bi bi-people"></i>
            <span>Pelanggan</span>
        </a>

        <a href="pesan_kontak.php">
            <i class="bi bi-envelope-paper"></i>
            <span>Pesan Kontak</span>
        </a>

        <a href="pembayaran.php">
            <i class="bi bi-credit-card"></i>
            <span>Pembayaran</span>
        </a>

        <a href="pengiriman.php">
            <i class="bi bi-truck"></i>
            <span>Pengiriman</span>
        </a>

        <a href="pengembalian.php">
            <i class="bi bi-arrow-return-left"></i>
            <span>Pengembalian</span>
        </a>

        <div class="menu-divider"></div>

        <a href="laporan.php">
            <i class="bi bi-file-earmark-bar-graph"></i>
            <span>Laporan</span>
        </a>

        <a href="laporan_keuangan.php">
            <i class="bi bi-cash-coin"></i>
            <span>Laporan Keuangan</span>
        </a>

        <a href="analitik.php">
            <i class="bi bi-graph-up-arrow"></i>
            <span>Analitik</span>
        </a>

        <a href="pengguna.php">
            <i class="bi bi-person-gear"></i>
            <span>Pengguna / Admin</span>
        </a>

        <a href="pengaturan.php" class="active">
            <i class="bi bi-gear"></i>
            <span>Pengaturan</span>
        </a>

        <div class="menu-divider"></div>

        <a href="logout.php">
            <i class="bi bi-box-arrow-right"></i>
            <span>Keluar</span>
        </a>

    </nav>

</aside>

<!-- =====================================
     MAIN
===================================== -->

<div class="main">

    <!-- TOPBAR -->

    <header class="topbar">

        <div class="topbar-title">

            <h3>Pengaturan Sistem</h3>

            <p>Kelola informasi toko dan akun administrator</p>

        </div>

        <div class="admin-info">

            <div class="avatar">
                <?= aman($inisialAdmin); ?>
            </div>

            <div>
                <strong><?= aman($namaAdmin); ?></strong>
                <small>Administrator</small>
            </div>

        </div>

    </header>

    <!-- CONTENT -->

    <main class="content">

        <!-- PAGE HEADING -->

        <section class="page-heading">

            <div class="eyebrow">

                <i class="bi bi-sliders"></i>

                KONFIGURASI SISTEM

            </div>

            <h1>Pengaturan Toko & Akun</h1>

            <p>
                Perbarui informasi Warung Sembako Ica Barokah,
                kelola profil administrator, dan tingkatkan keamanan akun.
            </p>

        </section>

        <!-- NOTIFIKASI -->

        <?php if ($pesan !== ''): ?>

            <div class="alert alert-success">

                <i class="bi bi-check-circle-fill"></i>

                <div>
                    <?= aman($pesan); ?>
                </div>

            </div>

        <?php endif; ?>

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger">

                <i class="bi bi-exclamation-circle-fill"></i>

                <div>
                    <?= aman($error); ?>
                </div>

            </div>

        <?php endif; ?>

        <?php if (!$adminData): ?>

            <div class="alert alert-warning">

                <i class="bi bi-info-circle-fill"></i>

                <div>

                    <strong>
                        Identitas akun administrator belum terdeteksi.
                    </strong>

                    <br>

                    Informasi toko tetap dapat diperbarui.
                    Untuk mengubah profil dan password,
                    session login perlu menyimpan ID atau
                    email administrator.

                </div>

            </div>

        <?php endif; ?>

        <!-- =====================================
             GRID PENGATURAN
        ===================================== -->

        <div class="settings-grid">

            <!-- =====================================
                 KOLOM KIRI
            ===================================== -->

            <div class="settings-column">

                <!-- INFORMASI TOKO -->

                <section class="panel">

                    <div class="panel-header">

                        <div class="panel-icon gold">
                            <i class="bi bi-shop-window"></i>
                        </div>

                        <div>

                            <h2>Informasi Toko</h2>

                            <p>
                                Data identitas dan kontak
                                Warung Sembako Ica Barokah
                            </p>

                        </div>

                    </div>

                    <div class="panel-body">

                        <form method="POST" action="pengaturan.php">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= aman($csrfToken); ?>"
                            >

                            <!-- NAMA TOKO -->

                            <div class="field">

                                <label>

                                    Nama Toko

                                    <span class="required">*</span>

                                </label>

                                <input
                                    type="text"
                                    name="nama_toko"
                                    maxlength="150"
                                    required
                                    value="<?= aman(
                                        nilaiSetting(
                                            $pengaturan,
                                            'nama_toko'
                                        )
                                    ); ?>"
                                    placeholder="Nama toko"
                                >

                            </div>

                            <!-- TELEPON DAN EMAIL -->

                            <div class="form-grid">

                                <div class="field">

                                    <label>Nomor Telepon Toko</label>

                                    <input
                                        type="tel"
                                        name="telepon_toko"
                                        maxlength="30"
                                        value="<?= aman(
                                            nilaiSetting(
                                                $pengaturan,
                                                'telepon_toko'
                                            )
                                        ); ?>"
                                        placeholder="08xxxxxxxxxx"
                                    >

                                </div>

                                <div class="field">

                                    <label>Email Toko</label>

                                    <input
                                        type="email"
                                        name="email_toko"
                                        value="<?= aman(
                                            nilaiSetting(
                                                $pengaturan,
                                                'email_toko'
                                            )
                                        ); ?>"
                                        placeholder="email@tokosembako.com"
                                    >

                                </div>

                            </div>

                            <!-- ALAMAT TOKO -->

                            <div class="field">

                                <label>Alamat Toko</label>

                                <textarea
                                    name="alamat_toko"
                                    placeholder="Masukkan alamat lengkap toko"
                                ><?= aman(
                                    nilaiSetting(
                                        $pengaturan,
                                        'alamat_toko'
                                    )
                                ); ?></textarea>

                            </div>

                            <!-- KOORDINAT LOKASI TOKO -->

                            <div class="form-grid">

                                <div class="field">

                                    <label>Latitude Toko</label>

                                    <input
                                        type="text"
                                        name="latitude_toko"
                                        value="<?= aman(
                                            nilaiSetting(
                                                $pengaturan,
                                                'latitude_toko'
                                            )
                                        ); ?>"
                                        placeholder="-6.3011946"
                                    >

                                </div>

                                <div class="field">

                                    <label>Longitude Toko</label>

                                    <input
                                        type="text"
                                        name="longitude_toko"
                                        value="<?= aman(
                                            nilaiSetting(
                                                $pengaturan,
                                                'longitude_toko'
                                            )
                                        ); ?>"
                                        placeholder="106.8359775"
                                    >

                                </div>

                            </div>

                            <div class="field">

                                <small>
                                    Koordinat lokasi toko dipakai untuk
                                    menghitung jarak pengiriman. Kosongkan
                                    bila belum diketahui.
                                </small>

                            </div>

                            <!-- DESKRIPSI TOKO -->

                            <div class="field">

                                <label>Deskripsi Toko</label>

                                <textarea
                                    name="deskripsi_toko"
                                    placeholder="Tuliskan deskripsi singkat toko"
                                ><?= aman(
                                    nilaiSetting(
                                        $pengaturan,
                                        'deskripsi_toko'
                                    )
                                ); ?></textarea>

                                <small>
                                    Informasi ini tersimpan dalam database
                                    pengaturan toko.
                                </small>

                            </div>

                            <!-- TOMBOL SIMPAN -->

                            <div class="form-actions">

                                <button
                                    type="submit"
                                    name="simpan_toko"
                                    class="btn btn-gold"
                                >

                                    <i class="bi bi-floppy"></i>

                                    Simpan Informasi Toko

                                </button>

                                <button
                                    type="reset"
                                    class="btn btn-outline"
                                >

                                    <i class="bi bi-arrow-clockwise"></i>

                                    Reset

                                </button>

                            </div>

                        </form>

                    </div>

                </section>

                <!-- =====================================
                     INFORMASI SISTEM
                ===================================== -->

                <section class="panel">

                    <div class="panel-header">

                        <div class="panel-icon green">
                            <i class="bi bi-info-circle"></i>
                        </div>

                        <div>

                            <h2>Informasi Sistem</h2>

                            <p>
                                Ringkasan aplikasi ERP yang digunakan
                            </p>

                        </div>

                    </div>

                    <div class="panel-body">

                        <div class="info-list">

                            <!-- NAMA APLIKASI -->

                            <div class="info-row">

                                <i class="bi bi-shop"></i>

                                <div>

                                    <strong>Nama Aplikasi</strong>

                                    <p>
                                        ERP Warung Sembako Ica Barokah
                                    </p>

                                </div>

                            </div>

                            <!-- DATABASE -->

                            <div class="info-row">

                                <i class="bi bi-database"></i>

                                <div>

                                    <strong>Database</strong>

                                    <p>MySQL / MariaDB</p>

                                </div>

                            </div>

                            <!-- TEKNOLOGI -->

                            <div class="info-row">

                                <i class="bi bi-code-slash"></i>

                                <div>

                                    <strong>Teknologi</strong>

                                    <p>
                                        PHP, HTML, CSS, JavaScript
                                    </p>

                                </div>

                            </div>

                            <!-- KEAMANAN -->

                            <div class="info-row">

                                <i class="bi bi-shield-check"></i>

                                <div>

                                    <strong>Keamanan Password</strong>

                                    <p>
                                        Password baru disimpan menggunakan
                                        hashing bawaan PHP.
                                    </p>

                                </div>

                            </div>

                        </div>

                    </div>

                </section>

            </div>

            <!-- =====================================
                 KOLOM KANAN
            ===================================== -->

            <div class="settings-column">

                <!-- =====================================
                     PROFIL ADMINISTRATOR
                ===================================== -->

                <section class="panel">

                    <div class="panel-header">

                        <div class="panel-icon blue">
                            <i class="bi bi-person-vcard"></i>
                        </div>

                        <div>

                            <h2>Profil Administrator</h2>

                            <p>
                                Perbarui informasi akun yang sedang digunakan
                            </p>

                        </div>

                    </div>

                    <div class="panel-body">

                        <!-- PROFILE CARD -->

                        <div class="profile-card">

                            <div class="profile-avatar">
                                <?= aman($inisialAdmin); ?>
                            </div>

                            <div>

                                <h3>
                                    <?= aman($namaAdmin); ?>
                                </h3>

                                <p>
                                    <?= aman($emailAdmin); ?>
                                </p>

                                <span class="profile-role">
                                    ADMINISTRATOR
                                </span>

                            </div>

                        </div>

                        <!-- FORM PROFIL -->

                        <form method="POST" action="pengaturan.php">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= aman($csrfToken); ?>"
                            >

                            <!-- NAMA ADMIN -->

                            <div class="field">

                                <label>Nama Lengkap</label>

                                <input
                                    type="text"
                                    name="nama_admin"
                                    maxlength="150"
                                    required
                                    value="<?= aman($namaAdmin); ?>"
                                    <?= !$adminData ? 'disabled' : ''; ?>
                                >

                            </div>

                            <!-- EMAIL ADMIN -->

                            <div class="field">

                                <label>Email Administrator</label>

                                <input
                                    type="email"
                                    name="email_admin"
                                    maxlength="190"
                                    required
                                    value="<?= aman(
                                        $adminData['email'] ?? ''
                                    ); ?>"
                                    <?= !$adminData ? 'disabled' : ''; ?>
                                >

                            </div>

                            <!-- TELEPON ADMIN -->

                            <div class="field">

                                <label>Nomor Telepon</label>

                                <input
                                    type="tel"
                                    name="telepon_admin"
                                    maxlength="30"
                                    value="<?= aman($teleponAdmin); ?>"
                                    placeholder="08xxxxxxxxxx"
                                    <?= !$adminData ? 'disabled' : ''; ?>
                                >

                            </div>

                            <!-- SIMPAN PROFIL -->

                            <div class="form-actions">

                                <button
                                    type="submit"
                                    name="simpan_profil"
                                    class="btn btn-gold"
                                    <?= !$adminData ? 'disabled' : ''; ?>
                                >

                                    <i class="bi bi-floppy"></i>

                                    Simpan Profil

                                </button>

                                <button
                                    type="reset"
                                    class="btn btn-outline"
                                    <?= !$adminData ? 'disabled' : ''; ?>
                                >

                                    <i class="bi bi-arrow-clockwise"></i>

                                    Reset

                                </button>

                            </div>

                        </form>

                    </div>

                </section>

                <!-- =====================================
                     GANTI PASSWORD
                ===================================== -->

                <section class="panel">

                    <div class="panel-header">

                        <div class="panel-icon gold">
                            <i class="bi bi-shield-lock"></i>
                        </div>

                        <div>

                            <h2>Ganti Password</h2>

                            <p>
                                Perbarui kata sandi akun administrator
                            </p>

                        </div>

                    </div>

                    <div class="panel-body">

                        <form
                            method="POST"
                            action="pengaturan.php"
                            autocomplete="off"
                        >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= aman($csrfToken); ?>"
                            >

                            <!-- PASSWORD LAMA -->

                            <div class="field">

                                <label>Password Lama</label>

                                <div class="password-wrapper">

                                    <input
                                        type="password"
                                        name="password_lama"
                                        id="passwordLama"
                                        placeholder="Masukkan password saat ini"
                                        required
                                        <?= !$adminData ? 'disabled' : ''; ?>
                                    >

                                    <button
                                        type="button"
                                        class="toggle-password"
                                        onclick="togglePassword('passwordLama', this)"
                                        aria-label="Tampilkan password lama"
                                    >

                                        <i class="bi bi-eye"></i>

                                    </button>

                                </div>

                            </div>

                            <!-- PASSWORD BARU -->

                            <div class="field">

                                <label>Password Baru</label>

                                <div class="password-wrapper">

                                    <input
                                        type="password"
                                        name="password_baru"
                                        id="passwordBaru"
                                        minlength="8"
                                        placeholder="Minimal 8 karakter"
                                        required
                                        <?= !$adminData ? 'disabled' : ''; ?>
                                    >

                                    <button
                                        type="button"
                                        class="toggle-password"
                                        onclick="togglePassword('passwordBaru', this)"
                                        aria-label="Tampilkan password baru"
                                    >

                                        <i class="bi bi-eye"></i>

                                    </button>

                                </div>

                                <small>
                                    Gunakan minimal 8 karakter dan
                                    kombinasikan huruf, angka, atau simbol.
                                </small>

                            </div>

                            <!-- KONFIRMASI PASSWORD -->

                            <div class="field">

                                <label>Konfirmasi Password Baru</label>

                                <div class="password-wrapper">

                                    <input
                                        type="password"
                                        name="konfirmasi_password"
                                        id="konfirmasiPassword"
                                        minlength="8"
                                        placeholder="Ulangi password baru"
                                        required
                                        <?= !$adminData ? 'disabled' : ''; ?>
                                    >

                                    <button
                                        type="button"
                                        class="toggle-password"
                                        onclick="togglePassword('konfirmasiPassword', this)"
                                        aria-label="Tampilkan konfirmasi password"
                                    >

                                        <i class="bi bi-eye"></i>

                                    </button>

                                </div>

                            </div>

                            <!-- SIMPAN PASSWORD -->

                            <div class="form-actions">

                                <button
                                    type="submit"
                                    name="ganti_password"
                                    class="btn btn-navy"
                                    onclick="return confirm('Yakin ingin mengganti password administrator?')"
                                    <?= !$adminData ? 'disabled' : ''; ?>
                                >

                                    <i class="bi bi-key"></i>

                                    Perbarui Password

                                </button>

                                <button
                                    type="reset"
                                    class="btn btn-outline"
                                    <?= !$adminData ? 'disabled' : ''; ?>
                                >

                                    <i class="bi bi-arrow-clockwise"></i>

                                    Reset

                                </button>

                            </div>

                        </form>

                    </div>

                </section>

            </div>

        </div>

        <!-- FOOTER -->

        <footer class="footer">

            ERP Warung Sembako Ica Barokah
            &copy; <?= date('Y'); ?>

        </footer>

    </main>

</div>

<!-- =====================================
     TOGGLE PASSWORD
===================================== -->

<script>

function togglePassword(inputId, tombol) {

    const input = document.getElementById(inputId);

    if (!input) {
        return;
    }

    const icon = tombol.querySelector('i');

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

<script src="sidebar_state.js"></script>

</body>
</html>