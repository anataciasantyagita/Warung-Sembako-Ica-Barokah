<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';

mysqli_set_charset($conn, "utf8mb4");

// =====================================
// FUNGSI BANTUAN
// =====================================

function aman($text) {
    return htmlspecialchars(
        (string)($text ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function ambilJumlah($conn, $sql) {
    $hasil = mysqli_query($conn, $sql);

    if ($hasil && $data = mysqli_fetch_row($hasil)) {
        return (int)($data[0] ?? 0);
    }

    return 0;
}

$pesan = "";
$error = "";

$roleDiizinkan = ['admin', 'customer'];

// =====================================
// PROSES TAMBAH PENGGUNA
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {

    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $telepon = trim($_POST['telepon'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $role = $_POST['role'] ?? 'customer';

    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Nama dan email harus diisi dengan benar.";

    } elseif (strlen($password) < 8) {

        $error = "Password minimal 8 karakter.";

    } elseif (!in_array($role, $roleDiizinkan, true)) {

        $error = "Role pengguna tidak valid.";

    } else {

        $cek = mysqli_prepare(
            $conn,
            "SELECT user_id FROM users WHERE email = ?"
        );

        mysqli_stmt_bind_param($cek, "s", $email);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {

            $error = "Email sudah digunakan.";

        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users
                (name, email, password, phone, address, role)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssssss",
                $nama,
                $email,
                $hash,
                $telepon,
                $alamat,
                $role
            );

            if (mysqli_stmt_execute($stmt)) {

                header("Location: pengguna.php?status=tambah");
                exit;

            } else {

                $error = "Gagal menambahkan pengguna.";

            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($cek);
    }
}

// =====================================
// PROSES EDIT PENGGUNA
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {

    $id = (int)($_POST['user_id'] ?? 0);
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $role = $_POST['role'] ?? 'customer';

    $passwordBaru = $_POST['password_baru'] ?? '';
    $konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

    if (
        $id <= 0 ||
        $nama === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $error = "Data pengguna tidak valid.";

    } elseif (!in_array($role, $roleDiizinkan, true)) {

        $error = "Role pengguna tidak valid.";

    } elseif (
        $passwordBaru !== '' &&
        strlen($passwordBaru) < 8
    ) {

        $error = "Password baru minimal 8 karakter.";

    } elseif (
        $passwordBaru !== '' &&
        $passwordBaru !== $konfirmasiPassword
    ) {

        $error = "Konfirmasi password tidak cocok.";

    } else {

        $cek = mysqli_prepare(
            $conn,
            "SELECT user_id
             FROM users
             WHERE email = ?
             AND user_id != ?"
        );

        mysqli_stmt_bind_param(
            $cek,
            "si",
            $email,
            $id
        );

        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {

            $error = "Email sudah digunakan pengguna lain.";

        } else {

            $stmtRole = mysqli_prepare(
                $conn,
                "SELECT role FROM users WHERE user_id = ?"
            );

            mysqli_stmt_bind_param(
                $stmtRole,
                "i",
                $id
            );

            mysqli_stmt_execute($stmtRole);

            $hasilRole = mysqli_stmt_get_result($stmtRole);
            $dataRole = mysqli_fetch_assoc($hasilRole);

            mysqli_stmt_close($stmtRole);

            if (!$dataRole) {

                $error = "Pengguna tidak ditemukan.";

            } elseif (
                $dataRole['role'] === 'admin' &&
                $role !== 'admin' &&
                ambilJumlah(
                    $conn,
                    "SELECT COUNT(*) FROM users WHERE role = 'admin'"
                ) <= 1
            ) {

                $error = "Admin terakhir tidak boleh diubah menjadi pelanggan.";

            } else {

                if ($passwordBaru !== '') {

                    $hash = password_hash(
                        $passwordBaru,
                        PASSWORD_DEFAULT
                    );

                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE users
                         SET
                            name = ?,
                            email = ?,
                            phone = ?,
                            address = ?,
                            role = ?,
                            password = ?
                         WHERE user_id = ?"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssssssi",
                        $nama,
                        $email,
                        $telepon,
                        $alamat,
                        $role,
                        $hash,
                        $id
                    );

                } else {

                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE users
                         SET
                            name = ?,
                            email = ?,
                            phone = ?,
                            address = ?,
                            role = ?
                         WHERE user_id = ?"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "sssssi",
                        $nama,
                        $email,
                        $telepon,
                        $alamat,
                        $role,
                        $id
                    );
                }

                if (mysqli_stmt_execute($stmt)) {

                    mysqli_stmt_close($stmt);

                    header("Location: pengguna.php?status=edit");
                    exit;

                } else {

                    $error = "Gagal memperbarui pengguna.";

                }

                mysqli_stmt_close($stmt);
            }
        }

        mysqli_stmt_close($cek);
    }
}

// =====================================
// PROSES HAPUS PENGGUNA
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {

    $id = (int)($_POST['user_id'] ?? 0);

    if ($id <= 0) {

        $error = "ID pengguna tidak valid.";

    } else {

        $cek = mysqli_prepare(
            $conn,
            "SELECT role FROM users WHERE user_id = ?"
        );

        mysqli_stmt_bind_param($cek, "i", $id);
        mysqli_stmt_execute($cek);

        $hasil = mysqli_stmt_get_result($cek);
        $target = mysqli_fetch_assoc($hasil);

        mysqli_stmt_close($cek);

        if (!$target) {

            $error = "Pengguna tidak ditemukan.";

        } elseif (
            $target['role'] === 'admin' &&
            ambilJumlah(
                $conn,
                "SELECT COUNT(*) FROM users WHERE role = 'admin'"
            ) <= 1
        ) {

            $error = "Admin terakhir tidak boleh dihapus.";

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM users WHERE user_id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $id
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                header("Location: pengguna.php?status=hapus");
                exit;

            } else {

                $error = "Pengguna tidak dapat dihapus. Mungkin sudah memiliki pesanan atau transaksi.";

            }

            mysqli_stmt_close($stmt);
        }
    }
}

// =====================================
// PESAN BERHASIL
// =====================================

if (isset($_GET['status'])) {

    if ($_GET['status'] === 'tambah') {

        $pesan = "Pengguna berhasil ditambahkan.";

    } elseif ($_GET['status'] === 'edit') {

        $pesan = "Data pengguna dan password berhasil diperbarui jika password baru diisi.";

    } elseif ($_GET['status'] === 'hapus') {

        $pesan = "Pengguna berhasil dihapus.";

    }
}

// =====================================
// STATISTIK
// =====================================

$totalPengguna = ambilJumlah(
    $conn,
    "SELECT COUNT(*) FROM users"
);

$totalAdmin = ambilJumlah(
    $conn,
    "SELECT COUNT(*) FROM users WHERE role = 'admin'"
);

$totalPelanggan = ambilJumlah(
    $conn,
    "SELECT COUNT(*) FROM users WHERE role = 'customer'"
);

$penggunaBaru = ambilJumlah(
    $conn,
    "SELECT COUNT(*)
     FROM users
     WHERE MONTH(created_at) = MONTH(CURDATE())
     AND YEAR(created_at) = YEAR(CURDATE())"
);

// =====================================
// PENCARIAN DAN FILTER
// =====================================

$cari = trim($_GET['cari'] ?? '');
$filterRole = $_GET['role'] ?? '';

$sql = "
    SELECT
        user_id,
        name,
        email,
        phone,
        address,
        kecamatan,
        kota,
        provinsi,
        kode_pos,
        CONCAT_WS(
            ', ',
            NULLIF(address, ''),
            NULLIF(kecamatan, ''),
            NULLIF(kota, ''),
            NULLIF(provinsi, ''),
            NULLIF(kode_pos, '')
        ) AS alamat_lengkap,
        role,
        created_at
    FROM users
    WHERE (
        name LIKE ?
        OR email LIKE ?
        OR phone LIKE ?
    )
";

if (in_array($filterRole, $roleDiizinkan, true)) {
    $sql .= " AND role = ?";
}

$sql .= " ORDER BY user_id DESC";

$stmtList = mysqli_prepare($conn, $sql);

$keyword = "%" . $cari . "%";

if (in_array($filterRole, $roleDiizinkan, true)) {

    mysqli_stmt_bind_param(
        $stmtList,
        "ssss",
        $keyword,
        $keyword,
        $keyword,
        $filterRole
    );

} else {

    mysqli_stmt_bind_param(
        $stmtList,
        "sss",
        $keyword,
        $keyword,
        $keyword
    );
}

mysqli_stmt_execute($stmtList);

$daftarPengguna = mysqli_stmt_get_result($stmtList);

// =====================================
// DATA EDIT
// =====================================

$dataEdit = null;

if (isset($_GET['edit_id'])) {

    $editId = (int)$_GET['edit_id'];

    if ($editId > 0) {

        $stmtEdit = mysqli_prepare(
            $conn,
            "SELECT
                user_id,
                name,
                email,
                phone,
                address,
                kecamatan,
                kota,
                provinsi,
                kode_pos,
                CONCAT_WS(
                    ', ',
                    NULLIF(address, ''),
                    NULLIF(kecamatan, ''),
                    NULLIF(kota, ''),
                    NULLIF(provinsi, ''),
                    NULLIF(kode_pos, '')
                ) AS alamat_lengkap,
                role
             FROM users
             WHERE user_id = ?"
        );

        mysqli_stmt_bind_param(
            $stmtEdit,
            "i",
            $editId
        );

        mysqli_stmt_execute($stmtEdit);

        $hasilEdit = mysqli_stmt_get_result($stmtEdit);
        $dataEdit = mysqli_fetch_assoc($hasilEdit);

        mysqli_stmt_close($stmtEdit);
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manajemen Pengguna | Ica Barokah</title>

<!-- FONT INTER -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<!-- BOOTSTRAP ICONS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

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
}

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
    font-weight: 700;
    font-size: 13px;
    color: var(--navy);
}

.admin-info small {
    display: block;
    color: var(--muted);
    font-size: 11px;
    margin-top: 4px;
}

/* =====================================
   CONTENT
===================================== */

.content {
    padding: 32px 35px;
    max-width: 1700px;
    margin: auto;
}

.welcome {
    margin-bottom: 28px;
}

.welcome h1 {
    color: var(--navy);
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -0.5px;
}

.welcome p {
    color: var(--muted);
    margin-top: 9px;
    font-size: 13px;
    line-height: 1.7;
}

/* =====================================
   ALERT
===================================== */

.alert {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px 18px;
    border-radius: 10px;
    margin-bottom: 22px;
    font-size: 12px;
    line-height: 1.6;
}

.alert i {
    font-size: 19px;
}

.alert-success {
    background: #e8f7ee;
    color: #187344;
    border: 1px solid #ccebd8;
}

.alert-danger {
    background: #fff0f0;
    color: #b52c39;
    border: 1px solid #f7d4d8;
}

/* =====================================
   STATISTIC CARDS
===================================== */

.cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 27px;
}

.card {
    background: white;
    border-radius: 13px;
    padding: 23px;
    border: 1px solid var(--border);
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
    transition: 0.2s;
    min-width: 0;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
}

.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(15,30,50,0.06);
}

.card p {
    color: #798597;
    font-size: 12px;
    line-height: 1.5;
    margin-bottom: 12px;
}

.card h2 {
    color: var(--navy);
    font-size: 28px;
    font-weight: 800;
}

.card-icon {
    width: 43px;
    height: 43px;
    background: var(--gold-light);
    color: #a78432;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.card-icon.blue {
    background: #e8f0ff;
    color: #3b70c7;
}

.card-icon.green {
    background: #e5f7ec;
    color: #2b9962;
}

.card-icon.purple {
    background: #f0e9ff;
    color: #8155c8;
}

/* =====================================
   PANEL
===================================== */

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    margin-bottom: 27px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
}

.panel-header {
    padding: 23px 25px;
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.panel-title {
    display: flex;
    align-items: center;
    gap: 10px;
}

.panel-title > i {
    color: var(--gold);
    font-size: 19px;
}

.panel-title h2 {
    font-size: 16px;
    font-weight: 700;
    color: var(--navy);
}

.panel-title p {
    font-size: 12px;
    color: var(--muted);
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
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.field {
    margin-bottom: 20px;
}

.field label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: var(--navy);
    margin-bottom: 9px;
}

.field input,
.field select,
.field textarea {
    width: 100%;
    border: 1px solid #dce3ec;
    background: white;
    border-radius: 9px;
    padding: 12px 13px;
    font-size: 12px;
    color: var(--text);
    outline: none;
    transition: 0.2s;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(200,164,77,0.12);
}

.field input::placeholder,
.field textarea::placeholder {
    color: #a0aaba;
    font-size: 12px;
}

.field textarea {
    min-height: 90px;
    resize: vertical;
}

.field small {
    display: block;
    font-size: 11px;
    color: var(--muted);
    margin-top: 8px;
    line-height: 1.6;
}

/* =====================================
   PASSWORD
===================================== */

.password-box {
    position: relative;
}

.password-box input {
    padding-right: 45px;
}

.toggle-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: none;
    color: var(--muted);
    cursor: pointer;
    font-size: 17px;
}

.password-section {
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 11px;
    padding: 20px;
    margin-bottom: 22px;
}

.password-section h3 {
    font-size: 14px;
    font-weight: 700;
    color: var(--navy);
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 9px;
}

.password-section > p {
    font-size: 12px;
    color: var(--muted);
    margin-bottom: 18px;
    line-height: 1.6;
}

.form-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

/* =====================================
   BUTTONS
===================================== */

.btn {
    border: none;
    border-radius: 8px;
    padding: 11px 15px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: 0.2s;
    white-space: nowrap;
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

.btn-dark {
    background: var(--navy);
    color: white;
}

.btn-dark:hover {
    background: #263e5c;
}

.btn-light {
    background: #f0f3f7;
    color: var(--navy);
}

.btn-red {
    background: #fff0f0;
    color: #c43d48;
}

.btn-sm {
    padding: 8px 11px;
    font-size: 11px;
}

/* =====================================
   FILTER
===================================== */

.filter {
    display: flex;
    gap: 11px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.filter input,
.filter select {
    border: 1px solid #dce3ec;
    border-radius: 9px;
    padding: 11px 13px;
    font-size: 12px;
    color: var(--text);
    outline: none;
    background: white;
}

.filter input {
    flex: 1;
    min-width: 200px;
}

.filter select {
    width: 180px;
}

.filter input:focus,
.filter select:focus {
    border-color: var(--gold);
}

/* =====================================
   TABLE
===================================== */

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 980px;
}

th {
    text-align: left;
    background: #f7f9fc;
    color: #627087;
    font-size: 12px;
    font-weight: 600;
    padding: 15px;
    white-space: nowrap;
}

td {
    padding: 16px 15px;
    font-size: 12px;
    border-bottom: 1px solid var(--border);
    color: #344054;
    vertical-align: middle;
}

tbody tr:hover {
    background: #fafbfc;
}

tbody tr:last-child td {
    border-bottom: none;
}

/* =====================================
   USER CELL
===================================== */

.user-cell {
    display: flex;
    align-items: center;
    gap: 11px;
}

.user-avatar {
    width: 37px;
    height: 37px;
    border-radius: 10px;
    background: var(--gold-light);
    color: #a78432;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 14px;
    flex-shrink: 0;
}

.user-cell strong {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: var(--navy);
    margin-bottom: 4px;
}

.user-cell small {
    font-size: 11px;
    color: var(--muted);
}

/* =====================================
   BADGES
===================================== */

.badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
}

.badge-admin {
    background: #fff4d8;
    color: #a57b20;
}

.badge-customer {
    background: #e5f7ec;
    color: #23814e;
}

/* =====================================
   ACTIONS
===================================== */

.aksi {
    display: flex;
    align-items: center;
    gap: 7px;
}

.aksi form {
    margin: 0;
}

.empty {
    text-align: center;
    padding: 40px 20px;
    color: var(--muted);
    font-size: 12px;
}

.empty i {
    display: block;
    font-size: 28px;
    margin-bottom: 12px;
}

/* =====================================
   FOOTER
===================================== */

.footer {
    text-align: center;
    font-size: 11px;
    color: var(--muted);
    margin-top: 15px;
    padding-bottom: 10px;
}

/* =====================================
   RESPONSIVE
===================================== */

@media (max-width: 1200px) {

    .cards {
        grid-template-columns: repeat(2, 1fr);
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

    .form-grid {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .panel-header,
    .panel-body {
        padding: 18px;
    }

    .welcome h1 {
        font-size: 21px;
    }
}

@media (max-width: 550px) {

    .cards {
        grid-template-columns: 1fr;
    }

    .filter input,
    .filter select {
        width: 100%;
        flex: auto;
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

        <a href="pengguna.php" class="active">
            <i class="bi bi-person-gear"></i>
            <span>Pengguna / Admin</span>
        </a>

        <a href="pengaturan.php">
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
            <h3>Manajemen Pengguna</h3>
            <p>Kelola akun dan hak akses pengguna</p>
        </div>

        <div class="admin-info">

            <div class="avatar">A</div>

            <div>
                <strong>Administrator</strong>
                <small>Pengelola Toko</small>
            </div>

        </div>

    </header>

    <!-- CONTENT -->

    <main class="content">

        <!-- WELCOME -->

        <section class="welcome">

            <h1>Pengguna & Administrator</h1>

            <p>
                Kelola akun pelanggan dan administrator
                Warung Sembako Ica Barokah.
            </p>

        </section>

        <!-- NOTIFIKASI -->

        <?php if ($pesan !== ''): ?>

            <div class="alert alert-success">

                <i class="bi bi-check-circle-fill"></i>

                <span><?= aman($pesan); ?></span>

            </div>

        <?php endif; ?>

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span><?= aman($error); ?></span>

            </div>

        <?php endif; ?>

        <!-- =====================================
             STATISTIC CARDS
        ===================================== -->

        <section class="cards">

            <div class="card">

                <div>
                    <p>Total Pengguna</p>

                    <h2>
                        <?= number_format($totalPengguna, 0, ',', '.'); ?>
                    </h2>
                </div>

                <div class="card-icon">
                    <i class="bi bi-people"></i>
                </div>

            </div>

            <div class="card">

                <div>
                    <p>Total Administrator</p>

                    <h2>
                        <?= number_format($totalAdmin, 0, ',', '.'); ?>
                    </h2>
                </div>

                <div class="card-icon blue">
                    <i class="bi bi-shield-check"></i>
                </div>

            </div>

            <div class="card">

                <div>
                    <p>Total Pelanggan</p>

                    <h2>
                        <?= number_format($totalPelanggan, 0, ',', '.'); ?>
                    </h2>
                </div>

                <div class="card-icon green">
                    <i class="bi bi-person-heart"></i>
                </div>

            </div>

            <div class="card">

                <div>
                    <p>Pengguna Baru Bulan Ini</p>

                    <h2>
                        <?= number_format($penggunaBaru, 0, ',', '.'); ?>
                    </h2>
                </div>

                <div class="card-icon purple">
                    <i class="bi bi-person-plus"></i>
                </div>

            </div>

        </section>

        <!-- =====================================
             FORM TAMBAH / EDIT
        ===================================== -->

        <section class="panel" id="form-pengguna">

            <div class="panel-header">

                <div class="panel-title">

                    <i class="bi <?= $dataEdit ? 'bi-pencil-square' : 'bi-person-plus'; ?>"></i>

                    <div>

                        <h2>
                            <?= $dataEdit ? 'Edit Pengguna' : 'Tambah Pengguna Baru'; ?>
                        </h2>

                        <p>
                            <?= $dataEdit
                                ? 'Perbarui informasi akun dan ubah password jika diperlukan.'
                                : 'Tambahkan akun pelanggan atau administrator baru.'; ?>
                        </p>

                    </div>

                </div>

            </div>

            <div class="panel-body">

                <form method="POST" action="pengguna.php">

                    <?php if ($dataEdit): ?>

                        <input
                            type="hidden"
                            name="user_id"
                            value="<?= (int)$dataEdit['user_id']; ?>"
                        >

                    <?php endif; ?>

                    <div class="form-grid">

                        <div class="field">

                            <label>Nama Lengkap</label>

                            <input
                                type="text"
                                name="nama"
                                required
                                value="<?= aman($dataEdit['name'] ?? ''); ?>"
                                placeholder="Masukkan nama pengguna"
                            >

                        </div>

                        <div class="field">

                            <label>Alamat Email</label>

                            <input
                                type="email"
                                name="email"
                                required
                                value="<?= aman($dataEdit['email'] ?? ''); ?>"
                                placeholder="contoh@email.com"
                            >

                        </div>

                        <div class="field">

                            <label>Nomor Telepon</label>

                            <input
                                type="tel"
                                name="telepon"
                                value="<?= aman($dataEdit['phone'] ?? ''); ?>"
                                placeholder="08xxxxxxxxxx"
                            >

                        </div>

                        <div class="field">

                            <label>Role Pengguna</label>

                            <select name="role" required>

                                <option
                                    value="customer"
                                    <?= ($dataEdit['role'] ?? '') === 'customer' ? 'selected' : ''; ?>
                                >
                                    Pelanggan
                                </option>

                                <option
                                    value="admin"
                                    <?= ($dataEdit['role'] ?? '') === 'admin' ? 'selected' : ''; ?>
                                >
                                    Administrator
                                </option>

                            </select>

                        </div>

                    </div>

                    <!-- PASSWORD -->

                    <?php if ($dataEdit): ?>

                        <div class="password-section">

                            <h3>
                                <i class="bi bi-shield-lock"></i>
                                Ganti Password Pengguna
                            </h3>

                            <p>
                                Isi password baru jika ingin mengganti password akun ini.
                                Jika tidak ingin mengganti password, kosongkan kedua kolom.
                            </p>

                            <div class="form-grid">

                                <div class="field">

                                    <label>Password Baru</label>

                                    <div class="password-box">

                                        <input
                                            type="password"
                                            name="password_baru"
                                            id="passwordBaru"
                                            minlength="8"
                                            placeholder="Minimal 8 karakter"
                                            autocomplete="new-password"
                                        >

                                        <button
                                            type="button"
                                            class="toggle-password"
                                            onclick="togglePassword('passwordBaru', this)"
                                            aria-label="Tampilkan password"
                                        >
                                            <i class="bi bi-eye"></i>
                                        </button>

                                    </div>

                                </div>

                                <div class="field">

                                    <label>Konfirmasi Password Baru</label>

                                    <div class="password-box">

                                        <input
                                            type="password"
                                            name="konfirmasi_password"
                                            id="konfirmasiPassword"
                                            minlength="8"
                                            placeholder="Ulangi password baru"
                                            autocomplete="new-password"
                                        >

                                        <button
                                            type="button"
                                            class="toggle-password"
                                            onclick="togglePassword('konfirmasiPassword', this)"
                                            aria-label="Tampilkan password"
                                        >
                                            <i class="bi bi-eye"></i>
                                        </button>

                                    </div>

                                </div>

                            </div>

                        </div>

                    <?php else: ?>

                        <div class="password-section">

                            <h3>
                                <i class="bi bi-key"></i>
                                Password Akun Baru
                            </h3>

                            <p>
                                Buat password minimal 8 karakter untuk akun baru.
                            </p>

                            <div class="field" style="margin-bottom:0;">

                                <label>Password</label>

                                <div class="password-box">

                                    <input
                                        type="password"
                                        name="password"
                                        id="passwordTambah"
                                        minlength="8"
                                        required
                                        placeholder="Minimal 8 karakter"
                                        autocomplete="new-password"
                                    >

                                    <button
                                        type="button"
                                        class="toggle-password"
                                        onclick="togglePassword('passwordTambah', this)"
                                        aria-label="Tampilkan password"
                                    >
                                        <i class="bi bi-eye"></i>
                                    </button>

                                </div>

                            </div>

                        </div>

                    <?php endif; ?>

                    <div class="field">

                        <label>Alamat Lengkap</label>

                        <textarea
                            name="alamat"
                            placeholder="Masukkan alamat pengguna"
                        ><?= aman($dataEdit['address'] ?? ''); ?></textarea>

                    </div>

                    <div class="form-actions">

                        <?php if ($dataEdit): ?>

                            <button
                                type="submit"
                                name="edit"
                                class="btn btn-gold"
                            >

                                <i class="bi bi-check-circle"></i>
                                Simpan Perubahan

                            </button>

                            <a href="pengguna.php" class="btn btn-light">

                                <i class="bi bi-x-circle"></i>
                                Batal Edit

                            </a>

                        <?php else: ?>

                            <button
                                type="submit"
                                name="tambah"
                                class="btn btn-gold"
                            >

                                <i class="bi bi-person-plus"></i>
                                Tambah Pengguna

                            </button>

                        <?php endif; ?>

                        <button
                            type="reset"
                            class="btn btn-light"
                        >

                            <i class="bi bi-arrow-clockwise"></i>
                            Reset

                        </button>

                    </div>

                </form>

            </div>

        </section>

        <!-- =====================================
             DAFTAR PENGGUNA
        ===================================== -->

        <section class="panel">

            <div class="panel-header">

                <div class="panel-title">

                    <i class="bi bi-people"></i>

                    <div>

                        <h2>Daftar Pengguna</h2>

                        <p>Semua akun yang terdaftar dalam sistem</p>

                    </div>

                </div>

                <span class="badge badge-admin">

                    <?= number_format($totalPengguna, 0, ',', '.'); ?>
                    Akun

                </span>

            </div>

            <div class="panel-body">

                <!-- FILTER -->

                <form method="GET" class="filter">

                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari nama, email, atau nomor telepon..."
                        value="<?= aman($cari); ?>"
                    >

                    <select name="role">

                        <option value="">Semua Role</option>

                        <option
                            value="admin"
                            <?= $filterRole === 'admin' ? 'selected' : ''; ?>
                        >
                            Administrator
                        </option>

                        <option
                            value="customer"
                            <?= $filterRole === 'customer' ? 'selected' : ''; ?>
                        >
                            Pelanggan
                        </option>

                    </select>

                    <button type="submit" class="btn btn-gold">

                        <i class="bi bi-search"></i>
                        Cari

                    </button>

                    <a href="pengguna.php" class="btn btn-dark">

                        <i class="bi bi-arrow-clockwise"></i>
                        Reset

                    </a>

                </form>

                <!-- TABLE -->

                <div class="table-wrap">

                    <table>

                        <thead>

                            <tr>
                                <th>No</th>
                                <th>Nama Pengguna</th>
                                <th>Email</th>
                                <th>Nomor HP</th>
                                <th>Alamat</th>
                                <th>Role</th>
                                <th>Tanggal Daftar</th>
                                <th>Aksi</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if ($daftarPengguna && mysqli_num_rows($daftarPengguna) > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($user = mysqli_fetch_assoc($daftarPengguna)): ?>

                                <?php
                                $inisial = strtoupper(
                                    substr($user['name'] ?? 'U', 0, 1)
                                );
                                ?>

                                <tr>

                                    <td><?= $no++; ?></td>

                                    <td>

                                        <div class="user-cell">

                                            <div class="user-avatar">
                                                <?= aman($inisial); ?>
                                            </div>

                                            <div>

                                                <strong>
                                                    <?= aman($user['name']); ?>
                                                </strong>

                                                <small>
                                                    ID #<?= (int)$user['user_id']; ?>
                                                </small>

                                            </div>

                                        </div>

                                    </td>

                                    <td>
                                        <?= aman($user['email']); ?>
                                    </td>

                                    <td>
                                        <?= aman($user['phone'] ?: '-'); ?>
                                    </td>

                                    <td style="max-width:180px;">
                                        <?= aman($user['alamat_lengkap'] ?: '-'); ?>
                                    </td>

                                    <td>

                                        <?php if ($user['role'] === 'admin'): ?>

                                            <span class="badge badge-admin">

                                                <i class="bi bi-shield-check"></i>
                                                Administrator

                                            </span>

                                        <?php else: ?>

                                            <span class="badge badge-customer">

                                                <i class="bi bi-person"></i>
                                                Pelanggan

                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?= !empty($user['created_at'])
                                            ? date('d/m/Y', strtotime($user['created_at']))
                                            : '-'; ?>
                                    </td>

                                    <td>

                                        <div class="aksi">

                                            <a
                                                href="pengguna.php?edit_id=<?= (int)$user['user_id']; ?>#form-pengguna"
                                                class="btn btn-dark btn-sm"
                                            >

                                                <i class="bi bi-pencil-square"></i>
                                                Edit

                                            </a>

                                            <form
                                                method="POST"
                                                action="pengguna.php"
                                                onsubmit="return confirm('Yakin ingin menghapus pengguna ini?')"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="user_id"
                                                    value="<?= (int)$user['user_id']; ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="hapus"
                                                    class="btn btn-red btn-sm"
                                                >

                                                    <i class="bi bi-trash"></i>
                                                    Hapus

                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="8" class="empty">

                                    <i class="bi bi-people"></i>

                                    Belum ada pengguna yang ditampilkan.

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </section>

        <!-- FOOTER -->

        <div class="footer">
            &copy; <?= date('Y'); ?> Warung Sembako Ica Barokah.
            Sistem ERP & Manajemen Pengguna.
        </div>

    </main>

</div>

<!-- =====================================
     TOGGLE PASSWORD
===================================== -->

<script>

function togglePassword(id, tombol) {

    const input = document.getElementById(id);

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