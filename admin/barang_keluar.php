<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include 'koneksi.php';

mysqli_set_charset($conn, "utf8mb4");

$pesan = "";
$error = "";

function aman($text) {
    return htmlspecialchars((string)($text ?? ''), ENT_QUOTES, 'UTF-8');
}

function ambilJumlah($conn, $sql) {
    $hasil = mysqli_query($conn, $sql);

    if ($hasil && $data = mysqli_fetch_row($hasil)) {
        return (int)($data[0] ?? 0);
    }

    return 0;
}

/* =====================================================
   PROSES BARANG KELUAR
===================================================== */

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

            /*
             * Kurangi stok hanya jika stok mencukupi.
             * Jika gagal, seluruh transaksi dibatalkan.
             */

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE stocks
                 SET quantity = quantity - ?
                 WHERE product_id = ?
                 AND quantity >= ?"
            );

            if (!$stmt) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "iii",
                $quantity,
                $product_id,
                $quantity
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            if (mysqli_stmt_affected_rows($stmt) !== 1) {

                mysqli_stmt_close($stmt);

                throw new Exception(
                    "Stok tidak mencukupi atau produk tidak ditemukan."
                );
            }

            mysqli_stmt_close($stmt);

            /*
             * Simpan riwayat barang keluar.
             */

            $riwayat = mysqli_prepare(
                $conn,
                "INSERT INTO stock_movements
                    (product_id, type, quantity, note)
                 VALUES (?, 'out', ?, ?)"
            );

            if (!$riwayat) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $riwayat,
                "iis",
                $product_id,
                $quantity,
                $note
            );

            if (!mysqli_stmt_execute($riwayat)) {
                throw new Exception(mysqli_stmt_error($riwayat));
            }

            mysqli_stmt_close($riwayat);

            mysqli_commit($conn);

            header("Location: barang_keluar.php?status=berhasil");
            exit;

        } catch (Throwable $e) {

            mysqli_rollback($conn);

            $error = "Gagal mencatat barang keluar: " . $e->getMessage();
        }
    }
}

/* =====================================================
   NOTIFIKASI
===================================================== */

if (isset($_GET['status']) && $_GET['status'] === 'berhasil') {
    $pesan = "Barang keluar berhasil dicatat dan stok telah diperbarui.";
}

/* =====================================================
   STATISTIK
===================================================== */

$totalTransaksi = ambilJumlah(
    $conn,
    "SELECT COUNT(*)
     FROM stock_movements
     WHERE type = 'out'"
);

$totalBarangKeluar = ambilJumlah(
    $conn,
    "SELECT COALESCE(SUM(quantity), 0)
     FROM stock_movements
     WHERE type = 'out'"
);

$barangKeluarHariIni = ambilJumlah(
    $conn,
    "SELECT COALESCE(SUM(quantity), 0)
     FROM stock_movements
     WHERE type = 'out'
     AND DATE(created_at) = CURDATE()"
);

$produkPernahKeluar = ambilJumlah(
    $conn,
    "SELECT COUNT(DISTINCT product_id)
     FROM stock_movements
     WHERE type = 'out'"
);

/* =====================================================
   AMBIL PRODUK DAN STOK
===================================================== */

$produk = mysqli_query(
    $conn,
    "SELECT
        p.product_id,
        p.name,
        COALESCE(s.quantity, 0) AS stok
     FROM products p
     LEFT JOIN stocks s
        ON p.product_id = s.product_id
     WHERE p.is_active = 1
     ORDER BY p.name ASC"
);

if (!$produk) {
    die("Gagal mengambil produk: " . mysqli_error($conn));
}

/* =====================================================
   AMBIL RIWAYAT BARANG KELUAR
===================================================== */

$riwayat_keluar = mysqli_query(
    $conn,
    "SELECT
        sm.movement_id,
        p.name AS product_name,
        sm.quantity,
        sm.note,
        sm.created_at
     FROM stock_movements sm
     JOIN products p
        ON sm.product_id = p.product_id
     WHERE sm.type = 'out'
     ORDER BY sm.created_at DESC, sm.movement_id DESC
     LIMIT 20"
);

if (!$riwayat_keluar) {
    die("Gagal mengambil riwayat: " . mysqli_error($conn));
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Barang Keluar | Ica Barokah</title>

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
    --green: #269564;
    --red: #d44854;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: var(--background);
    color: var(--text);
    font-size: 14px;
}

/* =====================================================
   SIDEBAR
===================================================== */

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
    border-bottom: 1px solid rgba(255,255,255,.08);
}

.brand h2 {
    color: #e3bf6a;
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -.6px;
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
    padding: 13px 15px;
    border-radius: 9px;
    text-decoration: none;
    color: #aebacc;
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 5px;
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

/* =====================================================
   MAIN
===================================================== */

.main {
    margin-left: 255px;
    min-height: 100vh;
}

.topbar {
    min-height: 78px;
    background: white;
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 35px;
}

.topbar-left h3 {
    font-size: 19px;
    font-weight: 700;
    color: var(--navy);
}

.topbar-left p {
    font-size: 12px;
    color: var(--muted);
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
    border-radius: 11px;
    background: var(--navy);
    color: #e3bf6a;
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

/* =====================================================
   CONTENT
===================================================== */

.content {
    padding: 32px 35px;
}

.welcome {
    margin-bottom: 27px;
}

.welcome h1 {
    font-size: 26px;
    font-weight: 800;
    color: var(--navy);
    letter-spacing: -.6px;
}

.welcome p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 10px;
    line-height: 1.7;
}

/* =====================================================
   ALERT
===================================================== */

.alert {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px 18px;
    border-radius: 10px;
    margin-bottom: 22px;
    font-size: 13px;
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

/* =====================================================
   STATISTIC CARDS
===================================================== */

.cards {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 27px;
}

.card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 23px;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    box-shadow: 0 5px 20px rgba(20,36,59,.025);
}

.card p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.5;
    margin-bottom: 12px;
}

.card h2 {
    color: var(--navy);
    font-size: 29px;
    font-weight: 800;
}

.card-icon {
    width: 45px;
    height: 45px;
    border-radius: 11px;
    background: var(--gold-light);
    color: #b18a31;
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

/* =====================================================
   PANEL
===================================================== */

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    margin-bottom: 25px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(20,36,59,.025);
}

.panel-header {
    padding: 22px 25px;
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.panel-title {
    display: flex;
    align-items: center;
    gap: 11px;
}

.panel-title > i {
    color: #b18a31;
    font-size: 20px;
}

.panel-title h2 {
    font-size: 16px;
    font-weight: 800;
    color: var(--navy);
}

.panel-title p {
    font-size: 12px;
    color: var(--muted);
    margin-top: 5px;
}

.panel-body {
    padding: 25px;
}

/* =====================================================
   FORM
===================================================== */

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
    font-weight: 700;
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
    font-family: inherit;
    font-size: 13px;
    color: var(--text);
    outline: none;
    transition: .2s;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(200,164,77,.12);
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

.stock-info {
    margin-top: 10px;
    padding: 11px 13px;
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 8px;
    color: #607087;
    font-size: 12px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.stock-info i {
    color: #b18a31;
}

.form-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

/* =====================================================
   BUTTON
===================================================== */

.btn {
    border: none;
    border-radius: 9px;
    padding: 12px 17px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: .2s;
}

.btn:hover {
    opacity: .9;
    transform: translateY(-1px);
}

.btn-gold {
    background: var(--gold);
    color: var(--navy-dark);
}

.btn-dark {
    background: var(--navy);
    color: white;
}

.btn-light {
    background: #f0f3f7;
    color: var(--navy);
}

/* =====================================================
   TABLE
===================================================== */

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 720px;
}

thead {
    background: #f7f9fc;
}

th {
    padding: 15px 13px;
    text-align: left;
    font-size: 11px;
    color: #64748b;
    font-weight: 700;
    white-space: nowrap;
}

td {
    padding: 16px 13px;
    border-bottom: 1px solid #edf0f4;
    font-size: 12px;
    color: #526174;
    vertical-align: middle;
}

tbody tr:hover {
    background: #fafbfd;
}

tbody tr:last-child td {
    border-bottom: none;
}

.product-cell {
    display: flex;
    align-items: center;
    gap: 11px;
}

.product-icon {
    width: 37px;
    height: 37px;
    border-radius: 10px;
    background: var(--gold-light);
    color: #b18a31;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}

.product-cell strong {
    font-size: 12px;
    color: var(--navy);
}

.badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
}

.badge-out {
    background: #fff0f0;
    color: #c43d48;
}

.empty {
    text-align: center;
    padding: 40px 20px;
    color: var(--muted);
    font-size: 13px;
}

.empty i {
    display: block;
    font-size: 32px;
    margin-bottom: 12px;
}

/* =====================================================
   FOOTER
===================================================== */

.footer {
    text-align: center;
    font-size: 11px;
    color: var(--muted);
    margin-top: 15px;
    padding-bottom: 10px;
}

/* =====================================================
   RESPONSIVE
===================================================== */

@media (max-width: 1200px) {

    .cards {
        grid-template-columns: repeat(2, minmax(0, 1fr));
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

}

@media (max-width: 550px) {

    .cards {
        grid-template-columns: 1fr;
    }

    .welcome h1 {
        font-size: 22px;
    }

    .admin-name,
    .admin-role {
        display: none;
    }

}

</style>

</head>

<body>

<!-- =====================================================
     SIDEBAR
===================================================== -->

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

        <a href="barang_keluar.php" class="active">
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

<!-- =====================================================
     MAIN
===================================================== -->

<div class="main">

    <!-- TOPBAR -->

    <header class="topbar">

        <div class="topbar-left">

            <h3>Manajemen Barang Keluar</h3>

            <p>ERP Inventory & Stok Barang</p>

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

        <div class="welcome">

            <h1>Barang Keluar</h1>

            <p>
                Catat dan pantau pengurangan persediaan barang
                Warung Sembako Ica Barokah.
            </p>

        </div>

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

        <!-- STATISTIK -->

        <div class="cards">

            <div class="card">

                <div>
                    <p>Total Transaksi Keluar</p>
                    <h2><?= number_format($totalTransaksi, 0, ',', '.'); ?></h2>
                </div>

                <div class="card-icon">
                    <i class="bi bi-receipt"></i>
                </div>

            </div>

            <div class="card">

                <div>
                    <p>Total Barang Keluar</p>
                    <h2><?= number_format($totalBarangKeluar, 0, ',', '.'); ?></h2>
                </div>

                <div class="card-icon blue">
                    <i class="bi bi-box-arrow-up"></i>
                </div>

            </div>

            <div class="card">

                <div>
                    <p>Barang Keluar Hari Ini</p>
                    <h2><?= number_format($barangKeluarHariIni, 0, ',', '.'); ?></h2>
                </div>

                <div class="card-icon green">
                    <i class="bi bi-calendar-check"></i>
                </div>

            </div>

            <div class="card">

                <div>
                    <p>Produk Pernah Keluar</p>
                    <h2><?= number_format($produkPernahKeluar, 0, ',', '.'); ?></h2>
                </div>

                <div class="card-icon purple">
                    <i class="bi bi-box-seam"></i>
                </div>

            </div>

        </div>

        <!-- FORM BARANG KELUAR -->

        <section class="panel">

            <div class="panel-header">

                <div class="panel-title">

                    <i class="bi bi-box-arrow-up"></i>

                    <div>

                        <h2>Catat Barang Keluar</h2>

                        <p>Masukkan data barang yang keluar dari persediaan toko</p>

                    </div>

                </div>

            </div>

            <div class="panel-body">

                <form method="POST" action="barang_keluar.php">

                    <div class="form-grid">

                        <div class="field">

                            <label for="product_id">Pilih Produk</label>

                            <select
                                name="product_id"
                                id="product_id"
                                required
                                onchange="updateStok()"
                            >

                                <option value="">-- Pilih Produk --</option>

                                <?php while ($p = mysqli_fetch_assoc($produk)): ?>

                                    <option
                                        value="<?= (int)$p['product_id']; ?>"
                                        data-stok="<?= (int)$p['stok']; ?>"
                                        <?= $p['stok'] <= 0 ? 'disabled' : ''; ?>
                                    >

                                        <?= aman($p['name']); ?>

                                        (Stok: <?= (int)$p['stok']; ?>)

                                    </option>

                                <?php endwhile; ?>

                            </select>

                            <div class="stock-info" id="stockInfo">

                                <i class="bi bi-info-circle"></i>

                                <span>Pilih produk untuk melihat stok tersedia.</span>

                            </div>

                        </div>

                        <div class="field">

                            <label for="quantity">Jumlah Barang Keluar</label>

                            <input
                                type="number"
                                name="quantity"
                                id="quantity"
                                min="1"
                                step="1"
                                required
                                placeholder="Contoh: 2"
                            >

                            <small>
                                Jumlah barang keluar tidak boleh melebihi stok tersedia.
                            </small>

                        </div>

                    </div>

                    <div class="field">

                        <label for="note">Keterangan</label>

                        <textarea
                            name="note"
                            id="note"
                            placeholder="Contoh: Penjualan langsung di toko"
                        ></textarea>

                        <small>
                            Tambahkan alasan atau keterangan barang keluar jika diperlukan.
                        </small>

                    </div>

                    <div class="form-actions">

                        <button type="submit" class="btn btn-gold">

                            <i class="bi bi-check-circle"></i>
                            Simpan Barang Keluar

                        </button>

                        <button
                            type="reset"
                            class="btn btn-light"
                            onclick="setTimeout(updateStok, 0)"
                        >

                            <i class="bi bi-arrow-counterclockwise"></i>
                            Reset

                        </button>

                    </div>

                </form>

            </div>

        </section>

        <!-- RIWAYAT BARANG KELUAR -->

        <section class="panel">

            <div class="panel-header">

                <div class="panel-title">

                    <i class="bi bi-clock-history"></i>

                    <div>

                        <h2>Riwayat Barang Keluar</h2>

                        <p>20 transaksi barang keluar terbaru</p>

                    </div>

                </div>

                <span class="badge badge-out">

                    <i class="bi bi-box-arrow-up"></i>
                    <?= number_format($totalTransaksi, 0, ',', '.'); ?>
                    Transaksi

                </span>

            </div>

            <div class="panel-body">

                <div class="table-wrap">

                    <table>

                        <thead>

                            <tr>
                                <th>No</th>
                                <th>ID Transaksi</th>
                                <th>Nama Produk</th>
                                <th>Jumlah Keluar</th>
                                <th>Keterangan</th>
                                <th>Tanggal</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if (mysqli_num_rows($riwayat_keluar) > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($r = mysqli_fetch_assoc($riwayat_keluar)): ?>

                                <tr>

                                    <td>
                                        <?= $no++; ?>
                                    </td>

                                    <td>
                                        #<?= (int)$r['movement_id']; ?>
                                    </td>

                                    <td>

                                        <div class="product-cell">

                                            <div class="product-icon">
                                                <i class="bi bi-box-seam"></i>
                                            </div>

                                            <strong>
                                                <?= aman($r['product_name']); ?>
                                            </strong>

                                        </div>

                                    </td>

                                    <td>

                                        <span class="badge badge-out">

                                            <i class="bi bi-arrow-up-right"></i>

                                            -<?= number_format(
                                                (int)$r['quantity'],
                                                0,
                                                ',',
                                                '.'
                                            ); ?>

                                        </span>

                                    </td>

                                    <td>
                                        <?= aman($r['note'] ?: '-'); ?>
                                    </td>

                                    <td>
                                        <?= !empty($r['created_at'])
                                            ? date(
                                                'd/m/Y H:i',
                                                strtotime($r['created_at'])
                                            )
                                            : '-'; ?>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="6" class="empty">

                                    <i class="bi bi-inbox"></i>

                                    Belum ada riwayat barang keluar.

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </section>

        <div class="footer">

            &copy; <?= date('Y'); ?>
            Warung Sembako Ica Barokah.
            Sistem ERP & Manajemen Stok.

        </div>

    </main>

</div>

<script>

function updateStok() {

    const select = document.getElementById('product_id');
    const quantity = document.getElementById('quantity');
    const stockInfo = document.getElementById('stockInfo');

    const selected = select.options[select.selectedIndex];

    if (!selected || !selected.value) {

        stockInfo.innerHTML =
            '<i class="bi bi-info-circle"></i>' +
            '<span>Pilih produk untuk melihat stok tersedia.</span>';

        quantity.removeAttribute('max');

        return;
    }

    const stok = parseInt(
        selected.getAttribute('data-stok') || '0',
        10
    );

    quantity.max = stok;

    stockInfo.innerHTML =
        '<i class="bi bi-boxes"></i>' +
        '<span>Stok tersedia: <strong>' +
        stok.toLocaleString('id-ID') +
        ' unit</strong></span>';

    if (parseInt(quantity.value || '0', 10) > stok) {
        quantity.value = '';
    }
}

document.addEventListener('DOMContentLoaded', updateStok);

</script>

<script src="sidebar_state.js"></script>

</body>
</html>