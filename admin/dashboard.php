<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include "koneksi.php";

// =====================================
// DATA STATISTIK
// =====================================

$total_produk = 0;
$barang_masuk = 0;
$barang_keluar = 0;
$total_stok_menipis = 0;

$query_produk = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM products"
);

if ($query_produk) {
    $total_produk = (int) mysqli_fetch_assoc($query_produk)['total'];
}

$query_masuk = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(quantity), 0) AS total
     FROM stock_movements
     WHERE type = 'in'"
);

if ($query_masuk) {
    $barang_masuk = (int) mysqli_fetch_assoc($query_masuk)['total'];
}

$query_keluar = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(quantity), 0) AS total
     FROM stock_movements
     WHERE type = 'out'"
);

if ($query_keluar) {
    $barang_keluar = (int) mysqli_fetch_assoc($query_keluar)['total'];
}

$query_total_stok = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM products p
     LEFT JOIN stocks s ON p.product_id = s.product_id
     WHERE COALESCE(s.quantity, 0)
     <= COALESCE(s.minimum_stock, 5)"
);

if ($query_total_stok) {
    $total_stok_menipis =
        (int) mysqli_fetch_assoc($query_total_stok)['total'];
}

// =====================================
// RINGKASAN PESANAN & PENDAPATAN
// =====================================

$total_pesanan_selesai = 0;
$total_nilai_pesanan = 0;
$total_refund_diproses = 0;
$total_refund_selesai = 0;
$total_pendapatan_bersih = 0;

$query_pesanan_selesai = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS jumlah,
        COALESCE(SUM(total_amount), 0) AS nilai
     FROM orders
     WHERE order_status = 'completed'"
);

if ($query_pesanan_selesai) {
    $data_pesanan_selesai =
        mysqli_fetch_assoc($query_pesanan_selesai);

    $total_pesanan_selesai =
        (int) ($data_pesanan_selesai['jumlah'] ?? 0);

    $total_nilai_pesanan =
        (float) ($data_pesanan_selesai['nilai'] ?? 0);
}

// Refund yang sudah disetujui tetapi belum dibayarkan.
$query_refund_proses = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(refund_amount), 0) AS total
     FROM returns
     WHERE status IN ('approved', 'waiting_refund', 'processing')"
);

if ($query_refund_proses) {
    $total_refund_diproses =
        (float) mysqli_fetch_assoc($query_refund_proses)['total'];
}

// Refund selesai mengurangi pendapatan bersih satu kali.
$query_refund_selesai = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(refund_amount), 0) AS total
     FROM returns
     WHERE status = 'completed'"
);

if ($query_refund_selesai) {
    $total_refund_selesai =
        (float) mysqli_fetch_assoc($query_refund_selesai)['total'];
}

$query_pendapatan = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total_amount), 0) AS total
     FROM orders
     WHERE payment_status = 'paid'"
);

if ($query_pendapatan) {
    $total_pendapatan_kotor =
        (float) mysqli_fetch_assoc($query_pendapatan)['total'];

    $total_pendapatan_bersih =
        max(0, $total_pendapatan_kotor - $total_refund_selesai);
}

// =====================================
// DAFTAR STOK MENIPIS
// =====================================

$query_stok = mysqli_query(
    $conn,
    "SELECT
        p.name AS product_name,
        COALESCE(s.quantity, 0) AS jumlah_stok,
        COALESCE(s.minimum_stock, 5) AS stok_minimum
     FROM products p
     LEFT JOIN stocks s ON p.product_id = s.product_id
     WHERE COALESCE(s.quantity, 0)
     <= COALESCE(s.minimum_stock, 5)
     ORDER BY jumlah_stok ASC, p.name ASC
     LIMIT 6"
);

// =====================================
// AKTIVITAS TERBARU
// =====================================

$query_aktivitas = mysqli_query(
    $conn,
    "SELECT
        sm.movement_id,
        sm.type,
        sm.quantity,
        sm.created_at,
        p.name AS product_name
     FROM stock_movements sm
     LEFT JOIN products p ON sm.product_id = p.product_id
     WHERE sm.type IN ('in', 'out')
     ORDER BY sm.created_at DESC, sm.movement_id DESC
     LIMIT 5"
);

// =====================================
// GRAFIK 6 BULAN
// =====================================

$label_bulan = [];
$data_masuk_bulanan = [];
$data_keluar_bulanan = [];
$bulan_keys = [];

$awal_bulan = new DateTime('first day of this month');
$awal_bulan->modify('-5 months');

$nama_bulan = [
    1 => 'Jan',
    2 => 'Feb',
    3 => 'Mar',
    4 => 'Apr',
    5 => 'Mei',
    6 => 'Jun',
    7 => 'Jul',
    8 => 'Agu',
    9 => 'Sep',
    10 => 'Okt',
    11 => 'Nov',
    12 => 'Des'
];

for ($i = 0; $i < 6; $i++) {

    $tanggal = clone $awal_bulan;
    $tanggal->modify("+$i months");

    $key = $tanggal->format('Y-m');
    $bulan_keys[$key] = $i;

    $nomor_bulan = (int) $tanggal->format('n');

    $label_bulan[] =
        $nama_bulan[$nomor_bulan] . ' ' .
        $tanggal->format('Y');

    $data_masuk_bulanan[] = 0;
    $data_keluar_bulanan[] = 0;
}

$tanggal_awal_grafik = $awal_bulan->format('Y-m-01');

$stmt_grafik = mysqli_prepare(
    $conn,
    "SELECT
        DATE_FORMAT(created_at, '%Y-%m') AS bulan,
        type,
        SUM(quantity) AS total
     FROM stock_movements
     WHERE type IN ('in', 'out')
       AND created_at >= ?
     GROUP BY DATE_FORMAT(created_at, '%Y-%m'), type
     ORDER BY bulan ASC"
);

if ($stmt_grafik) {

    mysqli_stmt_bind_param(
        $stmt_grafik,
        "s",
        $tanggal_awal_grafik
    );

    mysqli_stmt_execute($stmt_grafik);

    mysqli_stmt_bind_result(
        $stmt_grafik,
        $bulan,
        $tipe,
        $total
    );

    while (mysqli_stmt_fetch($stmt_grafik)) {

        if (isset($bulan_keys[$bulan])) {

            $index = $bulan_keys[$bulan];

            if ($tipe === 'in') {
                $data_masuk_bulanan[$index] = (int) $total;
            }

            if ($tipe === 'out') {
                $data_keluar_bulanan[$index] = (int) $total;
            }
        }
    }

    mysqli_stmt_close($stmt_grafik);
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard | Ica Barokah</title>

<!-- FONT INTER -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<!-- BOOTSTRAP ICONS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<!-- CHART JS -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
}

.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(15,30,50,0.06);
}

.card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 19px;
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
}

.card-icon i {
    font-size: 20px;
}

.card-label {
    color: #798597;
    font-size: 12px;
    line-height: 1.5;
}

.card h2 {
    color: var(--navy);
    font-size: 28px;
    font-weight: 800;
    margin-top: 9px;
}

/* =====================================
   SECTION HEADER
===================================== */

.section-heading {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}

.section-heading i {
    color: var(--gold);
    font-size: 19px;
}

.section-heading h3 {
    font-size: 16px;
    color: var(--navy);
    font-weight: 700;
}

.section-description {
    font-size: 12px;
    color: var(--muted);
    margin-bottom: 23px;
    line-height: 1.6;
}

/* =====================================
   CHARTS
===================================== */

.chart-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
    margin-bottom: 27px;
}

.chart-box,
.box {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
}

.chart-container {
    height: 280px;
    position: relative;
    width: 100%;
}

/* =====================================
   LOWER GRID
===================================== */

.grid {
    display: grid;
    grid-template-columns: 1.8fr 1fr;
    gap: 22px;
}

/* =====================================
   TABLE
===================================== */

.table-wrapper {
    overflow-x: auto;
    margin-top: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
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
}

tbody tr:hover {
    background: #fafbfc;
}

/* =====================================
   BADGES
===================================== */

.badge {
    display: inline-block;
    border-radius: 6px;
    padding: 6px 10px;
    font-size: 11px;
    font-weight: 600;
}

.badge-in {
    color: #157347;
    background: #e8f7ee;
}

.badge-out {
    color: #ba4343;
    background: #fceced;
}

.badge-warning {
    color: #946d13;
    background: #fff4d7;
}

.badge-danger {
    color: #b42318;
    background: #feeceb;
}

/* =====================================
   STOCK LIST
===================================== */

.stock-list {
    margin-top: 16px;
}

.stock-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 0;
    border-bottom: 1px solid var(--border);
    gap: 15px;
}

.stock-item:last-child {
    border-bottom: none;
}

.stock-item strong {
    font-size: 12px;
    color: var(--navy);
}

.stock-item small {
    display: block;
    color: var(--muted);
    margin-top: 6px;
    font-size: 11px;
}

.stock-right {
    text-align: right;
}

.stock-number {
    font-size: 15px;
    font-weight: 700;
    margin-bottom: 6px;
    color: var(--navy);
}

.empty {
    color: var(--muted);
    font-size: 12px;
    padding: 22px 10px;
    text-align: center;
}

.empty i {
    color: #27996a;
    margin-right: 6px;
}

/* =====================================
   BUTTONS
===================================== */

.quick-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 22px;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 15px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    transition: 0.2s;
}

.btn i {
    font-size: 14px;
}

.btn-primary {
    background: var(--navy);
    color: white;
}

.btn-primary:hover {
    background: #263e5c;
}

.btn-gold {
    background: var(--gold);
    color: var(--navy-dark);
}

.btn-gold:hover {
    background: #b9953c;
}

.stock-button {
    margin-top: 22px;
}

/* =====================================
   RESPONSIVE
===================================== */

@media (max-width: 1200px) {

    .cards {
        grid-template-columns: repeat(2, 1fr);
    }

    .chart-grid,
    .grid {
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

    .topbar-left p,
    .admin-name,
    .admin-role {
        display: none;
    }

    .content {
        padding: 20px 15px;
    }

    .cards {
        grid-template-columns: 1fr;
    }

    .welcome h1 {
        font-size: 21px;
    }

    .chart-box,
    .box {
        padding: 18px;
    }

    .chart-container {
        height: 240px;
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

        <a href="dashboard.php" class="active">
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
            <h3>Dashboard</h3>
            <p>Ringkasan aktivitas toko</p>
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

        <!-- WELCOME -->

        <section class="welcome">

            <h1>Selamat Datang, Admin</h1>

            <p>
                Berikut ringkasan aktivitas dan persediaan
                Warung Sembako Ica Barokah.
            </p>

        </section>

        <!-- STATISTIC CARDS -->

        <section class="cards">

            <div class="card">

                <div class="card-top">
                    <div class="card-icon">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>

                <p class="card-label">Total Produk</p>

                <h2>
                    <?php echo number_format($total_produk, 0, ',', '.'); ?>
                </h2>

            </div>

            <div class="card">

                <div class="card-top">
                    <div class="card-icon">
                        <i class="bi bi-box-arrow-in-down"></i>
                    </div>
                </div>

                <p class="card-label">Total Barang Masuk</p>

                <h2>
                    <?php echo number_format($barang_masuk, 0, ',', '.'); ?>
                </h2>

            </div>

            <div class="card">

                <div class="card-top">
                    <div class="card-icon">
                        <i class="bi bi-box-arrow-up"></i>
                    </div>
                </div>

                <p class="card-label">Total Barang Keluar</p>

                <h2>
                    <?php echo number_format($barang_keluar, 0, ',', '.'); ?>
                </h2>

            </div>

            <div class="card">

                <div class="card-top">
                    <div class="card-icon">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                </div>

                <p class="card-label">Produk Stok Menipis / Habis</p>

                <h2>
                    <?php echo number_format($total_stok_menipis, 0, ',', '.'); ?>
                </h2>

            </div>

            <div class="card">

                <div class="card-top">
                    <div class="card-icon">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                </div>

                <p class="card-label">Pesanan Selesai</p>

                <h2>
                    <?php echo number_format($total_pesanan_selesai, 0, ',', '.'); ?>
                </h2>

            </div>

            <div class="card">

                <div class="card-top">
                    <div class="card-icon">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>

                <p class="card-label">Total Nilai Pesanan Selesai</p>

                <h2 style="font-size: 19px;">
                    <?php
                    echo 'Rp' . number_format(
                        $total_nilai_pesanan,
                        0,
                        ',',
                        '.'
                    );
                    ?>
                </h2>

            </div>

            <div class="card">

                <div class="card-top">
                    <div class="card-icon">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>

                <p class="card-label">Refund Sedang Diproses</p>

                <h2 style="font-size: 19px;">
                    <?php
                    echo 'Rp' . number_format(
                        $total_refund_diproses,
                        0,
                        ',',
                        '.'
                    );
                    ?>
                </h2>

            </div>

            <div class="card">

                <div class="card-top">
                    <div class="card-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>

                <p class="card-label">Pendapatan Bersih Setelah Refund</p>

                <h2 style="font-size: 19px;">
                    <?php
                    echo 'Rp' . number_format(
                        $total_pendapatan_bersih,
                        0,
                        ',',
                        '.'
                    );
                    ?>
                </h2>

            </div>

        </section>

        <!-- CHARTS -->

        <section class="chart-grid">

            <div class="chart-box">

                <div class="section-heading">
                    <i class="bi bi-bar-chart"></i>
                    <h3>Perbandingan Barang Masuk & Keluar</h3>
                </div>

                <p class="section-description">
                    Total unit barang berdasarkan aktivitas persediaan.
                </p>

                <div class="chart-container">
                    <canvas id="grafikBatang"></canvas>
                </div>

            </div>

            <div class="chart-box">

                <div class="section-heading">
                    <i class="bi bi-graph-up"></i>
                    <h3>Aktivitas Barang 6 Bulan Terakhir</h3>
                </div>

                <p class="section-description">
                    Perkembangan barang masuk dan keluar setiap bulan.
                </p>

                <div class="chart-container">
                    <canvas id="grafikGaris"></canvas>
                </div>

            </div>

        </section>

        <!-- LOWER CONTENT -->

        <section class="grid">

            <!-- RECENT ACTIVITIES -->

            <div class="box">

                <div class="section-heading">
                    <i class="bi bi-clock-history"></i>
                    <h3>Aktivitas Barang Terbaru</h3>
                </div>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Aktivitas</th>
                                <th>Jumlah</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (
                            $query_aktivitas &&
                            mysqli_num_rows($query_aktivitas) > 0
                        ): ?>

                            <?php while (
                                $aktivitas = mysqli_fetch_assoc($query_aktivitas)
                            ): ?>

                                <tr>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $aktivitas['product_name']
                                            ?? 'Produk tidak ditemukan'
                                        );
                                        ?>
                                    </td>

                                    <td>

                                        <?php if ($aktivitas['type'] === 'in'): ?>

                                            <span class="badge badge-in">
                                                Masuk
                                            </span>

                                        <?php else: ?>

                                            <span class="badge badge-out">
                                                Keluar
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?php echo (int) $aktivitas['quantity']; ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo date(
                                            'd/m/Y H:i',
                                            strtotime($aktivitas['created_at'])
                                        );
                                        ?>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" class="empty">
                                    Belum ada aktivitas barang.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <!-- QUICK ACTIONS -->

                <div class="quick-actions">

                    <a href="produk.php" class="btn btn-primary">
                        <i class="bi bi-box-seam"></i>
                        Data Produk
                    </a>

                    <a href="kategori.php" class="btn btn-primary">
                        <i class="bi bi-tags"></i>
                        Kategori
                    </a>

                    <a href="stok.php" class="btn btn-primary">
                        <i class="bi bi-boxes"></i>
                        Cek Stok
                    </a>

                    <a href="barang_masuk.php" class="btn btn-gold">
                        <i class="bi bi-box-arrow-in-down"></i>
                        Barang Masuk
                    </a>

                    <a href="barang_keluar.php" class="btn btn-gold">
                        <i class="bi bi-box-arrow-up"></i>
                        Barang Keluar
                    </a>

                </div>

            </div>

            <!-- LOW STOCK -->

            <div class="box">

                <div class="section-heading">
                    <i class="bi bi-exclamation-circle"></i>
                    <h3>Stok Menipis / Habis</h3>
                </div>

                <div class="stock-list">

                <?php if (
                    $query_stok &&
                    mysqli_num_rows($query_stok) > 0
                ): ?>

                    <?php while (
                        $stok = mysqli_fetch_assoc($query_stok)
                    ): ?>

                        <div class="stock-item">

                            <div>

                                <strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $stok['product_name']
                                    );
                                    ?>
                                </strong>

                                <small>
                                    Minimum:
                                    <?php echo (int) $stok['stok_minimum']; ?>
                                </small>

                            </div>

                            <div class="stock-right">

                                <div class="stock-number">
                                    <?php echo (int) $stok['jumlah_stok']; ?>
                                </div>

                                <?php if (
                                    (int) $stok['jumlah_stok'] <= 0
                                ): ?>

                                    <span class="badge badge-danger">
                                        Habis
                                    </span>

                                <?php else: ?>

                                    <span class="badge badge-warning">
                                        Menipis
                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="empty">
                        <i class="bi bi-check-circle"></i>
                        Tidak ada produk dengan stok menipis.
                    </div>

                <?php endif; ?>

                </div>

                <div class="stock-button">

                    <a href="stok.php" class="btn btn-primary">
                        Lihat Semua Stok
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>

            </div>

        </section>

    </main>

</div>

<!-- =====================================
     CHART SCRIPT
===================================== -->

<script>

const totalMasuk =
    <?php echo json_encode($barang_masuk); ?>;

const totalKeluar =
    <?php echo json_encode($barang_keluar); ?>;

const labelBulan =
    <?php echo json_encode($label_bulan); ?>;

const dataMasukBulanan =
    <?php echo json_encode($data_masuk_bulanan); ?>;

const dataKeluarBulanan =
    <?php echo json_encode($data_keluar_bulanan); ?>;

Chart.defaults.font.family = 'Inter';

Chart.defaults.color = '#8490a0';

// GRAFIK BATANG

new Chart(
    document.getElementById('grafikBatang'),
    {
        type: 'bar',

        data: {
            labels: [
                'Barang Masuk',
                'Barang Keluar'
            ],

            datasets: [{
                label: 'Jumlah Unit',

                data: [
                    totalMasuk,
                    totalKeluar
                ],

                backgroundColor: [
                    '#c8a44d',
                    '#14243b'
                ],

                borderRadius: 7,
                maxBarThickness: 85
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    display: false
                }
            },

            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    },
                    grid: {
                        color: '#edf0f4'
                    }
                },

                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    }
);

// GRAFIK GARIS

new Chart(
    document.getElementById('grafikGaris'),
    {
        type: 'line',

        data: {
            labels: labelBulan,

            datasets: [
                {
                    label: 'Barang Masuk',
                    data: dataMasukBulanan,
                    borderColor: '#c8a44d',
                    backgroundColor: 'rgba(200,164,77,0.10)',
                    pointBackgroundColor: '#c8a44d',
                    pointRadius: 4,
                    borderWidth: 2.5,
                    tension: 0.35,
                    fill: false
                },

                {
                    label: 'Barang Keluar',
                    data: dataKeluarBulanan,
                    borderColor: '#14243b',
                    backgroundColor: 'rgba(20,36,59,0.10)',
                    pointBackgroundColor: '#14243b',
                    pointRadius: 4,
                    borderWidth: 2.5,
                    tension: 0.35,
                    fill: false
                }
            ]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    position: 'bottom'
                }
            },

            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    },
                    grid: {
                        color: '#edf0f4'
                    }
                },

                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    }
);

</script>

<script src="sidebar_state.js"></script>

</body>
</html>