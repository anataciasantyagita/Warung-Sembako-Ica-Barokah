<?php
session_start();

// =====================================
// CEK LOGIN ADMIN
// =====================================
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// =====================================
// KONEKSI DATABASE
// =====================================
include "koneksi.php";

// =====================================
// VARIABEL NOTIFIKASI
// =====================================
$pesan = "";
$error = "";

// =====================================
// PROSES PENYIMPANAN BARANG MASUK
// =====================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $product_id = filter_input(
        INPUT_POST,
        'product_id',
        FILTER_VALIDATE_INT
    );

    $quantity = filter_input(
        INPUT_POST,
        'quantity',
        FILTER_VALIDATE_INT
    );

    $note = trim($_POST['note'] ?? '');

    if (!$product_id || !$quantity || $quantity <= 0) {

        $error = "Pilih produk dan masukkan jumlah barang yang benar.";

    } else {

        try {

            mysqli_begin_transaction($conn);

            // =====================================
            // CEK PRODUK
            // =====================================
            $cek = mysqli_prepare($conn, "
                SELECT product_id
                FROM products
                WHERE product_id = ?
            ");

            if (!$cek) {
                throw new Exception("Gagal memeriksa data produk.");
            }

            mysqli_stmt_bind_param(
                $cek,
                "i",
                $product_id
            );

            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) === 0) {

                mysqli_stmt_close($cek);

                throw new Exception("Produk tidak ditemukan.");
            }

            mysqli_stmt_close($cek);

            // =====================================
            // TAMBAH STOK BARANG
            // =====================================
            $stok = mysqli_prepare($conn, "
                INSERT INTO stocks
                    (product_id, quantity, minimum_stock)
                VALUES (?, ?, 5)
                ON DUPLICATE KEY UPDATE
                    quantity = quantity + VALUES(quantity)
            ");

            if (!$stok) {
                throw new Exception("Gagal menyiapkan perubahan stok.");
            }

            mysqli_stmt_bind_param(
                $stok,
                "ii",
                $product_id,
                $quantity
            );

            if (!mysqli_stmt_execute($stok)) {

                $detail_error = mysqli_stmt_error($stok);

                mysqli_stmt_close($stok);

                throw new Exception($detail_error);
            }

            mysqli_stmt_close($stok);

            // =====================================
            // SIMPAN RIWAYAT BARANG MASUK
            // =====================================
            $riwayat = mysqli_prepare($conn, "
                INSERT INTO stock_movements
                    (product_id, type, quantity, note)
                VALUES (?, 'in', ?, ?)
            ");

            if (!$riwayat) {
                throw new Exception("Gagal menyiapkan riwayat barang masuk.");
            }

            mysqli_stmt_bind_param(
                $riwayat,
                "iis",
                $product_id,
                $quantity,
                $note
            );

            if (!mysqli_stmt_execute($riwayat)) {

                $detail_error = mysqli_stmt_error($riwayat);

                mysqli_stmt_close($riwayat);

                throw new Exception($detail_error);
            }

            mysqli_stmt_close($riwayat);

            // =====================================
            // SIMPAN TRANSAKSI
            // =====================================
            mysqli_commit($conn);

            // Redirect agar tidak tersimpan dua kali saat refresh
            header("Location: barang_masuk.php?status=berhasil");
            exit;

        } catch (Throwable $e) {

            mysqli_rollback($conn);

            $error = "Gagal menyimpan barang masuk: " .
                $e->getMessage();
        }
    }
}

// =====================================
// NOTIFIKASI BERHASIL
// =====================================
if (
    isset($_GET['status']) &&
    $_GET['status'] === 'berhasil'
) {

    $pesan = "Barang berhasil ditambahkan ke stok!";
}

// =====================================
// AMBIL DAFTAR PRODUK AKTIF
// =====================================
$produk = mysqli_query($conn, "
    SELECT product_id, name
    FROM products
    WHERE is_active = 1
    ORDER BY name ASC
");

if (!$produk) {

    die(
        "Gagal mengambil data produk: " .
        mysqli_error($conn)
    );
}

$data_produk = [];

while ($p = mysqli_fetch_assoc($produk)) {
    $data_produk[] = $p;
}

// =====================================
// AMBIL RIWAYAT BARANG MASUK
// =====================================
$riwayat_masuk = mysqli_query($conn, "
    SELECT
        sm.movement_id,
        p.name AS product_name,
        sm.quantity,
        sm.note,
        sm.created_at
    FROM stock_movements sm
    JOIN products p
        ON sm.product_id = p.product_id
    WHERE sm.type = 'in'
    ORDER BY
        sm.created_at DESC,
        sm.movement_id DESC
    LIMIT 20
");

if (!$riwayat_masuk) {

    die(
        "Gagal mengambil riwayat: " .
        mysqli_error($conn)
    );
}

$data_riwayat = [];

while ($r = mysqli_fetch_assoc($riwayat_masuk)) {
    $data_riwayat[] = $r;
}

// =====================================
// STATISTIK BARANG MASUK
// =====================================
$query_statistik = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(quantity), 0) AS total_barang,
        COALESCE(
            SUM(
                CASE
                    WHEN DATE(created_at) = CURDATE()
                    THEN quantity
                    ELSE 0
                END
            ),
            0
        ) AS masuk_hari_ini
    FROM stock_movements
    WHERE type = 'in'
");

$total_transaksi = 0;
$total_barang = 0;
$masuk_hari_ini = 0;

if ($query_statistik) {

    $statistik = mysqli_fetch_assoc($query_statistik);

    $total_transaksi = (int) $statistik['total_transaksi'];
    $total_barang = (int) $statistik['total_barang'];
    $masuk_hari_ini = (int) $statistik['masuk_hari_ini'];
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Barang Masuk | Ica Barokah</title>

<!-- =====================================
     FONT INTER
===================================== -->

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>

<!-- =====================================
     BOOTSTRAP ICONS
===================================== -->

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
}

/* =====================================
   RESET
===================================== */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Inter', Arial, sans-serif;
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

.topbar-left h3 {
    font-size: 19px;
    color: var(--navy);
    font-weight: 700;
}

.topbar-left p {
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

.admin-name {
    font-weight: 700;
    font-size: 13px;
}

.admin-role {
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

/* =====================================
   PAGE HEADER
===================================== */

.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 28px;
}

.page-header h1 {
    color: var(--navy);
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -0.5px;
}

.page-header p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 9px;
    line-height: 1.7;
}

.btn-secondary {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    background: white;
    border: 1px solid var(--border);
    color: var(--navy);
    padding: 12px 17px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    transition: 0.2s;
    white-space: nowrap;
}

.btn-secondary:hover {
    border-color: var(--gold);
    background: var(--gold-light);
}

/* =====================================
   NOTIFIKASI
===================================== */

.alert {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 14px 17px;
    border-radius: 9px;
    margin-bottom: 23px;
    font-size: 13px;
    line-height: 1.6;
}

.alert i {
    font-size: 18px;
    flex-shrink: 0;
}

.alert-success {
    background: #e8f7ee;
    border: 1px solid #ccebd8;
    color: #157347;
}

.alert-error {
    background: #fceced;
    border: 1px solid #f4d2d5;
    color: #ba4343;
}

/* =====================================
   STATISTIK
===================================== */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 27px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 23px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
    display: flex;
    align-items: center;
    gap: 17px;
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-icon i {
    font-size: 21px;
}

.stat-icon.gold {
    background: var(--gold-light);
    color: #a78432;
}

.stat-icon.green {
    background: #e8f7ee;
    color: #16804b;
}

.stat-icon.blue {
    background: #e9f0f9;
    color: #375b8b;
}

.stat-info p {
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 7px;
}

.stat-info h2 {
    color: var(--navy);
    font-size: 25px;
    font-weight: 800;
}

/* =====================================
   GRID CONTENT
===================================== */

.content-grid {
    display: grid;
    grid-template-columns: 1fr 1.5fr;
    gap: 22px;
    align-items: start;
}

/* =====================================
   CARD
===================================== */

.card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
}

.card-header {
    display: flex;
    align-items: center;
    gap: 11px;
    margin-bottom: 10px;
}

.card-header i {
    color: var(--gold);
    font-size: 20px;
}

.card-header h2 {
    color: var(--navy);
    font-size: 16px;
    font-weight: 700;
}

.card-description {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
    margin-bottom: 25px;
}

/* =====================================
   FORM
===================================== */

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    color: #344054;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 9px;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid var(--border);
    border-radius: 9px;
    font-size: 12px;
    color: var(--text);
    background: white;
    outline: none;
    transition: 0.2s;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(200,164,77,0.12);
}

.form-group input::placeholder,
.form-group textarea::placeholder {
    color: #a1aab7;
}

.form-group textarea {
    resize: vertical;
    min-height: 100px;
    line-height: 1.7;
}

.form-hint {
    color: var(--muted);
    font-size: 11px;
    margin-top: 8px;
    line-height: 1.6;
}

/* =====================================
   BUTTON SIMPAN
===================================== */

.btn-save {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    width: 100%;
    background: var(--navy);
    color: white;
    border: none;
    padding: 14px 20px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
}

.btn-save i {
    font-size: 16px;
}

.btn-save:hover {
    background: var(--gold);
    color: var(--navy-dark);
}

.btn-save:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.form-actions {
    display: flex;
    align-items: stretch;
    gap: 10px;
}

.form-actions .btn-save {
    width: auto;
    flex: 1;
}

/* =====================================
   TABLE
===================================== */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #f7f9fc;
    color: #627087;
    padding: 15px;
    text-align: left;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

td {
    padding: 16px 15px;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
    color: #344054;
    vertical-align: middle;
}

tbody tr:hover {
    background: #fafbfc;
}

.movement-id {
    color: #98a2b3;
    font-weight: 500;
}

.product-name {
    color: var(--navy);
    font-weight: 700;
}

.quantity-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 10px;
    border-radius: 6px;
    background: #e8f7ee;
    color: #157347;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.note-text {
    color: #667085;
    line-height: 1.6;
    min-width: 150px;
    max-width: 270px;
    overflow-wrap: anywhere;
}

.date-text {
    color: #667085;
    white-space: nowrap;
}

.empty {
    text-align: center;
    color: var(--muted);
    padding: 35px 15px;
    font-size: 12px;
}

.empty i {
    display: block;
    font-size: 27px;
    color: #b8c0cb;
    margin-bottom: 10px;
}

.table-footer {
    padding-top: 20px;
    color: var(--muted);
    font-size: 12px;
}

/* =====================================
   RESPONSIVE
===================================== */

@media (max-width: 1250px) {

    .content-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 1100px) {

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 800px) {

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

    .topbar-left p,
    .admin-name,
    .admin-role {
        display: none;
    }

    .content {
        padding: 20px 15px;
    }

    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .page-header h1 {
        font-size: 21px;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .card {
        padding: 18px;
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

        <a href="barang_masuk.php" class="active">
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

        <div class="topbar-left">
            <h3>Barang Masuk</h3>
            <p>Manajemen Persediaan</p>
        </div>

        <div class="admin-info">

            <div class="avatar">A</div>

            <div>
                <div class="admin-name">Administrator</div>
                <div class="admin-role">Pengelola Toko</div>
            </div>

        </div>

    </header>

    <!-- CONTENT -->

    <main class="content">

        <!-- PAGE HEADER -->

        <section class="page-header">

            <div>

                <h1>Barang Masuk</h1>

                <p>
                    Catat penambahan persediaan barang
                    Warung Sembako Ica Barokah.
                </p>

            </div>

            <a href="stok.php" class="btn-secondary">

                <i class="bi bi-boxes"></i>

                Lihat Stok Barang

            </a>

        </section>

        <!-- =====================================
             NOTIFIKASI
        ===================================== -->

        <?php if ($pesan !== ""): ?>

            <div class="alert alert-success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    <?= htmlspecialchars($pesan); ?>
                </span>

            </div>

        <?php endif; ?>

        <?php if ($error !== ""): ?>

            <div class="alert alert-error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?= htmlspecialchars($error); ?>
                </span>

            </div>

        <?php endif; ?>

        <!-- =====================================
             STATISTIK BARANG MASUK
        ===================================== -->

        <section class="stats-grid">

            <!-- TOTAL TRANSAKSI -->

            <div class="stat-card">

                <div class="stat-icon gold">

                    <i class="bi bi-receipt"></i>

                </div>

                <div class="stat-info">

                    <p>Total Transaksi Masuk</p>

                    <h2>
                        <?= number_format(
                            $total_transaksi,
                            0,
                            ',',
                            '.'
                        ); ?>
                    </h2>

                </div>

            </div>

            <!-- TOTAL BARANG MASUK -->

            <div class="stat-card">

                <div class="stat-icon green">

                    <i class="bi bi-box-arrow-in-down"></i>

                </div>

                <div class="stat-info">

                    <p>Total Unit Barang Masuk</p>

                    <h2>
                        <?= number_format(
                            $total_barang,
                            0,
                            ',',
                            '.'
                        ); ?>
                    </h2>

                </div>

            </div>

            <!-- BARANG MASUK HARI INI -->

            <div class="stat-card">

                <div class="stat-icon blue">

                    <i class="bi bi-calendar-check"></i>

                </div>

                <div class="stat-info">

                    <p>Unit Masuk Hari Ini</p>

                    <h2>
                        <?= number_format(
                            $masuk_hari_ini,
                            0,
                            ',',
                            '.'
                        ); ?>
                    </h2>

                </div>

            </div>

        </section>

        <!-- =====================================
             FORM DAN RIWAYAT
        ===================================== -->

        <section class="content-grid">

            <!-- FORM BARANG MASUK -->

            <div class="card">

                <div class="card-header">

                    <i class="bi bi-plus-circle"></i>

                    <h2>Tambah Barang Masuk</h2>

                </div>

                <p class="card-description">
                    Pilih produk dan masukkan jumlah barang
                    yang akan ditambahkan ke persediaan.
                </p>

                <form
                    method="POST"
                    id="formBarangMasuk"
                >

                    <!-- PILIH PRODUK -->

                    <div class="form-group">

                        <label for="product_id">
                            Pilih Produk
                        </label>

                        <select
                            name="product_id"
                            id="product_id"
                            required
                        >

                            <option value="">
                                -- Pilih Produk --
                            </option>

                            <?php foreach ($data_produk as $p): ?>

                                <option
                                    value="<?= (int)$p['product_id']; ?>"
                                    <?= (
                                        isset($_POST['product_id']) &&
                                        (int)$_POST['product_id'] ===
                                        (int)$p['product_id']
                                    ) ? 'selected' : ''; ?>
                                >

                                    <?= htmlspecialchars($p['name']); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- JUMLAH BARANG -->

                    <div class="form-group">

                        <label for="quantity">
                            Jumlah Barang Masuk
                        </label>

                        <input
                            type="number"
                            name="quantity"
                            id="quantity"
                            min="1"
                            step="1"
                            required
                            placeholder="Contoh: 10"
                            value="<?= htmlspecialchars(
                                $_POST['quantity'] ?? ''
                            ); ?>"
                        >

                        <p class="form-hint">
                            Masukkan jumlah barang yang diterima.
                            Minimal 1 unit.
                        </p>

                    </div>

                    <!-- KETERANGAN -->

                    <div class="form-group">

                        <label for="note">
                            Keterangan
                        </label>

                        <textarea
                            name="note"
                            id="note"
                            placeholder="Contoh: Restok barang dari supplier"
                        ><?= htmlspecialchars(
                            $_POST['note'] ?? ''
                        ); ?></textarea>

                        <p class="form-hint">
                            Opsional. Isi sumber barang atau
                            informasi tambahan.
                        </p>

                    </div>

                    <!-- TOMBOL SIMPAN DAN RESET -->

                    <div class="form-actions">

                        <button
                            type="submit"
                            class="btn-save"
                            id="btnSimpan"
                            <?= count($data_produk) === 0 ? 'disabled' : ''; ?>
                        >

                            <i class="bi bi-check-circle"></i>

                            Simpan Barang Masuk

                        </button>

                        <button
                            type="reset"
                            class="btn-secondary"
                        >

                            <i class="bi bi-arrow-clockwise"></i>

                            Reset

                        </button>

                    </div>

                </form>

            </div>

            <!-- =====================================
                 RIWAYAT BARANG MASUK
            ===================================== -->

            <div class="card">

                <div class="card-header">

                    <i class="bi bi-clock-history"></i>

                    <h2>Riwayat Barang Masuk</h2>

                </div>

                <p class="card-description">
                    Menampilkan 20 transaksi barang masuk terbaru.
                </p>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th>ID</th>

                                <th>Nama Produk</th>

                                <th>Jumlah Masuk</th>

                                <th>Keterangan</th>

                                <th>Tanggal</th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php if (count($data_riwayat) > 0): ?>

                            <?php foreach ($data_riwayat as $r): ?>

                                <tr>

                                    <td class="movement-id">

                                        #<?= (int)$r['movement_id']; ?>

                                    </td>

                                    <td>

                                        <span class="product-name">

                                            <?= htmlspecialchars(
                                                $r['product_name']
                                            ); ?>

                                        </span>

                                    </td>

                                    <td>

                                        <span class="quantity-badge">

                                            <i class="bi bi-arrow-down-left"></i>

                                            +<?= number_format(
                                                (int)$r['quantity'],
                                                0,
                                                ',',
                                                '.'
                                            ); ?>

                                        </span>

                                    </td>

                                    <td>

                                        <span class="note-text">

                                            <?= htmlspecialchars(
                                                $r['note'] !== null &&
                                                $r['note'] !== ''
                                                    ? $r['note']
                                                    : '-'
                                            ); ?>

                                        </span>

                                    </td>

                                    <td class="date-text">

                                        <?php

                                        $tanggal = strtotime(
                                            $r['created_at']
                                        );

                                        echo $tanggal
                                            ? date('d/m/Y H:i', $tanggal)
                                            : '-';

                                        ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="5" class="empty">

                                    <i class="bi bi-inbox"></i>

                                    Belum ada riwayat barang masuk.

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <div class="table-footer">

                    Menampilkan
                    <?= count($data_riwayat); ?>
                    transaksi terbaru.

                </div>

            </div>

        </section>

    </main>

</div>

<!-- =====================================
     JAVASCRIPT
===================================== -->

<script>

// MENCEGAH KLIK SIMPAN BERULANG KALI
document.getElementById('formBarangMasuk').addEventListener(
    'submit',
    function(event) {

        if (!this.checkValidity()) {
            return;
        }

        const tombol = document.getElementById('btnSimpan');

        if (tombol.dataset.submitted === 'true') {
            event.preventDefault();
            return;
        }

        tombol.dataset.submitted = 'true';

        tombol.innerHTML =
            '<i class="bi bi-hourglass-split"></i> Menyimpan...';

        // Jangan disable tombol submit secara langsung,
        // agar proses pengiriman form tetap berjalan.
    }
);

</script>

<script src="sidebar_state.js"></script>

</body>
</html>