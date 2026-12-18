<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include "koneksi.php";

mysqli_set_charset($conn, "utf8mb4");

// ==========================================
// FUNGSI BANTUAN
// ==========================================

function aman($text) {
    return htmlspecialchars(
        (string)($text ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function ambilAngka($conn, $sql) {
    $query = mysqli_query($conn, $sql);

    if ($query && $row = mysqli_fetch_row($query)) {
        return (int)($row[0] ?? 0);
    }

    return 0;
}

function formatAngka($angka) {
    return number_format((int)$angka, 0, ',', '.');
}

function formatTanggal($tanggal) {
    if (empty($tanggal)) {
        return '-';
    }

    $waktu = strtotime($tanggal);

    return $waktu ? date('d/m/Y H:i', $waktu) : '-';
}

function namaAktivitas($tipe) {
    $daftar = [
        'in' => 'Barang Masuk',
        'out' => 'Barang Keluar',
        'adjustment' => 'Penyesuaian'
    ];

    return $daftar[$tipe] ?? ucfirst((string)$tipe);
}

function kelasAktivitas($tipe) {
    if ($tipe === 'in') {
        return 'masuk';
    }

    if ($tipe === 'out') {
        return 'keluar';
    }

    return 'lainnya';
}

// ==========================================
// STATISTIK UTAMA
// ==========================================

$totalProduk = ambilAngka(
    $conn,
    "SELECT COUNT(*) FROM products"
);

$totalMasuk = ambilAngka(
    $conn,
    "SELECT COALESCE(SUM(quantity), 0)
     FROM stock_movements
     WHERE type = 'in'"
);

$totalKeluar = ambilAngka(
    $conn,
    "SELECT COALESCE(SUM(quantity), 0)
     FROM stock_movements
     WHERE type = 'out'"
);

$stokMenipis = ambilAngka(
    $conn,
    "SELECT COUNT(*)
     FROM products p
     LEFT JOIN stocks s
        ON p.product_id = s.product_id
     WHERE p.is_active = 1
     AND COALESCE(s.quantity, 0)
         <= COALESCE(s.minimum_stock, 5)"
);

// ==========================================
// GRAFIK 6 BULAN TERAKHIR
// ==========================================

$bulanLabels = [];
$dataMasuk = [];
$dataKeluar = [];

$namaBulan = [
    '01' => 'Jan',
    '02' => 'Feb',
    '03' => 'Mar',
    '04' => 'Apr',
    '05' => 'Mei',
    '06' => 'Jun',
    '07' => 'Jul',
    '08' => 'Agu',
    '09' => 'Sep',
    '10' => 'Okt',
    '11' => 'Nov',
    '12' => 'Des'
];

for ($i = 5; $i >= 0; $i--) {

    $tanggal = new DateTime('first day of this month');

    $tanggal->modify("-$i months");

    $bulan = $tanggal->format('Y-m');

    $bulanLabels[] =
        $namaBulan[$tanggal->format('m')]
        . ' ' .
        $tanggal->format('Y');

    $bulanAman = mysqli_real_escape_string(
        $conn,
        $bulan
    );

    $dataMasuk[] = ambilAngka(
        $conn,
        "SELECT COALESCE(SUM(quantity), 0)
         FROM stock_movements
         WHERE type = 'in'
         AND DATE_FORMAT(created_at, '%Y-%m') = '$bulanAman'"
    );

    $dataKeluar[] = ambilAngka(
        $conn,
        "SELECT COALESCE(SUM(quantity), 0)
         FROM stock_movements
         WHERE type = 'out'
         AND DATE_FORMAT(created_at, '%Y-%m') = '$bulanAman'"
    );
}

// ==========================================
// PRODUK BERDASARKAN KATEGORI
// ==========================================

$kategoriLabels = [];
$kategoriJumlah = [];

$queryKategori = mysqli_query(
    $conn,
    "SELECT
        c.name AS kategori,
        COUNT(p.product_id) AS jumlah
     FROM categories c
     LEFT JOIN products p
        ON c.category_id = p.category_id
     GROUP BY
        c.category_id,
        c.name
     ORDER BY
        jumlah DESC,
        c.name ASC"
);

if ($queryKategori) {

    while ($row = mysqli_fetch_assoc($queryKategori)) {

        $kategoriLabels[] = $row['kategori'];

        $kategoriJumlah[] = (int)$row['jumlah'];
    }
}

// ==========================================
// LIMA PRODUK DENGAN STOK TERBANYAK
// ==========================================

$produkStok = [];

$queryStok = mysqli_query(
    $conn,
    "SELECT
        p.name,
        COALESCE(s.quantity, 0) AS stok,
        p.unit
     FROM products p
     LEFT JOIN stocks s
        ON p.product_id = s.product_id
     WHERE p.is_active = 1
     ORDER BY
        stok DESC,
        p.name ASC
     LIMIT 5"
);

if ($queryStok) {

    while ($row = mysqli_fetch_assoc($queryStok)) {

        $produkStok[] = $row;
    }
}

// ==========================================
// DELAPAN AKTIVITAS BARANG TERBARU
// ==========================================

$aktivitasTerbaru = [];

$queryAktivitas = mysqli_query(
    $conn,
    "SELECT
        p.name AS nama_produk,
        sm.type,
        sm.quantity,
        sm.created_at
     FROM stock_movements sm
     LEFT JOIN products p
        ON sm.product_id = p.product_id
     ORDER BY
        sm.created_at DESC,
        sm.movement_id DESC
     LIMIT 8"
);

if ($queryAktivitas) {

    while ($row = mysqli_fetch_assoc($queryAktivitas)) {

        $aktivitasTerbaru[] = $row;
    }
}

// ==========================================
// INFORMASI TAMBAHAN
// ==========================================

$totalKategori = count($kategoriLabels);

$totalAktivitas = $totalMasuk + $totalKeluar;

$periodeGrafik =
    $bulanLabels[0]
    . ' - ' .
    $bulanLabels[count($bulanLabels) - 1];

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Analitik Admin | Ica Barokah</title>

<!-- FONT INTER -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<!-- BOOTSTRAP ICONS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<!-- CHART JS -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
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
    margin-top: 9px;
    font-size: 13px;
    line-height: 1.7;
}

.period-badge {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    background: var(--gold-light);
    color: #92742f;
    border-radius: 9px;
    padding: 12px 15px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

/* =====================================
   STATISTIC CARDS
===================================== */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 27px;
}

.stat-card {
    background: white;
    border-radius: 13px;
    padding: 23px;
    border: 1px solid var(--border);
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
    transition: 0.2s;
    min-width: 0;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(15,30,50,0.06);
}

.stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 19px;
}

.stat-icon {
    width: 43px;
    height: 43px;
    background: var(--gold-light);
    color: #a78432;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.stat-icon i {
    font-size: 20px;
}

.stat-icon.gold {
    background: var(--gold-light);
    color: #a78432;
}

.stat-icon.green {
    background: #e8f7ee;
    color: #228657;
}

.stat-icon.red {
    background: #fceced;
    color: #c24a4a;
}

.stat-icon.orange {
    background: #fff1e7;
    color: #c47a3e;
}

.stat-label {
    color: #798597;
    font-size: 12px;
    font-weight: 400;
    line-height: 1.5;
}

.stat-card h2 {
    color: var(--navy);
    font-size: 28px;
    font-weight: 800;
    margin-top: 9px;
}

.stat-footer {
    margin-top: 15px;
    padding-top: 13px;
    border-top: 1px solid var(--border);
    font-size: 11px;
    color: var(--muted);
}

/* =====================================
   CHARTS
===================================== */

.charts-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px;
    margin-bottom: 27px;
}

.box {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
    min-width: 0;
}

.box.full-width {
    grid-column: 1 / -1;
}

.box-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 23px;
}

.box-title {
    display: flex;
    align-items: center;
    gap: 10px;
}

.box-title > i {
    color: var(--gold);
    font-size: 19px;
    flex-shrink: 0;
}

.box-title h3 {
    font-size: 16px;
    color: var(--navy);
    font-weight: 700;
    line-height: 1.5;
}

.box-description {
    font-size: 12px;
    color: var(--muted);
    margin-top: 9px;
    line-height: 1.6;
}

.box-label {
    background: #f2f5f9;
    color: #667085;
    border-radius: 7px;
    padding: 8px 10px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.chart-area {
    height: 310px;
    position: relative;
    width: 100%;
}

.chart-empty {
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 12px;
    color: var(--muted);
    font-size: 12px;
    text-align: center;
}

.chart-empty i {
    font-size: 30px;
    color: #b8c0cb;
}

/* =====================================
   TABLE
===================================== */

.table-responsive {
    width: 100%;
    overflow-x: auto;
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
    vertical-align: middle;
}

tbody tr:hover {
    background: #fafbfc;
}

.number-cell {
    color: #98a2b3;
    font-weight: 600;
}

.product-name {
    color: var(--navy);
    font-weight: 700;
}

.stock-number {
    color: var(--navy);
    font-weight: 700;
    white-space: nowrap;
}

.date-text {
    color: #667085;
    font-size: 12px;
    white-space: nowrap;
}

.quantity {
    font-weight: 700;
}

.quantity.in {
    color: #198754;
}

.quantity.out {
    color: #c24a4a;
}

/* =====================================
   BADGES
===================================== */

.badge {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    border-radius: 6px;
    padding: 6px 10px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.badge.masuk {
    color: #157347;
    background: #e8f7ee;
}

.badge.keluar {
    color: #ba4343;
    background: #fceced;
}

.badge.lainnya {
    color: #667085;
    background: #edf0f4;
}

.empty {
    text-align: center;
    color: var(--muted);
    padding: 38px 15px;
    font-size: 12px;
}

.empty i {
    display: block;
    font-size: 28px;
    color: #b8c0cb;
    margin-bottom: 12px;
}

/* =====================================
   BUTTONS
===================================== */

.actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 25px;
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
    white-space: nowrap;
}

.btn i {
    font-size: 14px;
}

.btn-navy {
    background: var(--navy);
    color: white;
}

.btn-navy:hover {
    background: #263e5c;
}

.btn-gold {
    background: var(--gold);
    color: var(--navy-dark);
}

.btn-gold:hover {
    background: #b9953c;
}

.btn-light {
    background: #f2f5f9;
    color: #52637a;
    border: 1px solid var(--border);
}

.btn-light:hover {
    background: #e9edf2;
}

/* =====================================
   FOOTER
===================================== */

.page-footer {
    text-align: center;
    padding: 10px 0 25px;
    color: var(--muted);
    font-size: 11px;
}

/* =====================================
   RESPONSIVE
===================================== */

@media (max-width: 1200px) {

    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .charts-grid {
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

    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .page-header h1 {
        font-size: 21px;
    }

    .box {
        padding: 18px;
    }

    .chart-area {
        height: 240px;
    }
}

@media (max-width: 520px) {

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .box-header {
        flex-direction: column;
    }

    .actions {
        flex-direction: column;
        align-items: stretch;
    }

    .actions .btn {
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

        <a href="analitik.php" class="active">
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
            <h3>Manajemen Analitik</h3>
            <p>Analisis Produk dan Persediaan Barang</p>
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

                <h1>Analitik Warung Sembako</h1>

                <p>
                    Pantau perkembangan produk, persediaan,
                    dan aktivitas barang Warung Sembako
                    Ica Barokah berdasarkan data sistem.
                </p>

            </div>

            <div class="period-badge">

                <i class="bi bi-calendar3"></i>

                <?= aman($periodeGrafik); ?>

            </div>

        </section>

        <!-- STATISTIC CARDS -->

        <section class="stats-grid">

            <!-- TOTAL PRODUK -->

            <div class="stat-card">

                <div class="stat-top">
                    <div class="stat-icon gold">
                        <i class="bi bi-box-seam"></i>
                    </div>
                </div>

                <p class="stat-label">
                    Total Produk Terdaftar
                </p>

                <h2>
                    <?= formatAngka($totalProduk); ?>
                </h2>

                <div class="stat-footer">
                    Seluruh produk dalam database
                </div>

            </div>

            <!-- BARANG MASUK -->

            <div class="stat-card">

                <div class="stat-top">
                    <div class="stat-icon green">
                        <i class="bi bi-box-arrow-in-down"></i>
                    </div>
                </div>

                <p class="stat-label">
                    Total Unit Barang Masuk
                </p>

                <h2>
                    <?= formatAngka($totalMasuk); ?>
                </h2>

                <div class="stat-footer">
                    Akumulasi seluruh periode
                </div>

            </div>

            <!-- BARANG KELUAR -->

            <div class="stat-card">

                <div class="stat-top">
                    <div class="stat-icon red">
                        <i class="bi bi-box-arrow-up"></i>
                    </div>
                </div>

                <p class="stat-label">
                    Total Unit Barang Keluar
                </p>

                <h2>
                    <?= formatAngka($totalKeluar); ?>
                </h2>

                <div class="stat-footer">
                    Akumulasi seluruh periode
                </div>

            </div>

            <!-- STOK MENIPIS -->

            <div class="stat-card">

                <div class="stat-top">
                    <div class="stat-icon orange">
                        <i class="bi bi-exclamation-triangle"></i>
                    </div>
                </div>

                <p class="stat-label">
                    Produk Stok Menipis / Habis
                </p>

                <h2>
                    <?= formatAngka($stokMenipis); ?>
                </h2>

                <div class="stat-footer">
                    Produk aktif yang perlu diperhatikan
                </div>

            </div>

        </section>

        <!-- GRAFIK DAN DATA ANALITIK -->

        <section class="charts-grid">

            <!-- GRAFIK PERBANDINGAN -->

            <div class="box">

                <div class="box-header">

                    <div>

                        <div class="box-title">
                            <i class="bi bi-bar-chart-line"></i>
                            <h3>Perbandingan Barang Masuk & Keluar</h3>
                        </div>

                        <p class="box-description">
                            Akumulasi jumlah unit barang masuk
                            dan keluar dari seluruh transaksi persediaan.
                        </p>

                    </div>

                </div>

                <div class="chart-area">

                    <?php if ($totalAktivitas > 0): ?>

                        <canvas id="grafikPerbandingan"></canvas>

                    <?php else: ?>

                        <div class="chart-empty">

                            <i class="bi bi-bar-chart"></i>

                            Belum ada aktivitas barang
                            yang dapat ditampilkan.

                        </div>

                    <?php endif; ?>

                </div>

            </div>

            <!-- GRAFIK BULANAN -->

            <div class="box">

                <div class="box-header">

                    <div>

                        <div class="box-title">
                            <i class="bi bi-graph-up"></i>
                            <h3>Aktivitas Barang 6 Bulan Terakhir</h3>
                        </div>

                        <p class="box-description">
                            Perkembangan jumlah barang masuk
                            dan keluar setiap bulan.
                        </p>

                    </div>

                    <span class="box-label">
                        6 Bulan
                    </span>

                </div>

                <div class="chart-area">
                    <canvas id="grafikBulanan"></canvas>
                </div>

            </div>

            <!-- GRAFIK KATEGORI -->

            <div class="box">

                <div class="box-header">

                    <div>

                        <div class="box-title">
                            <i class="bi bi-pie-chart"></i>
                            <h3>Produk Berdasarkan Kategori</h3>
                        </div>

                        <p class="box-description">
                            Perbandingan jumlah produk
                            yang terdaftar dalam setiap kategori.
                        </p>

                    </div>

                    <span class="box-label">
                        <?= formatAngka($totalKategori); ?>
                        Kategori
                    </span>

                </div>

                <div class="chart-area">

                    <?php if (array_sum($kategoriJumlah) > 0): ?>

                        <canvas id="grafikKategori"></canvas>

                    <?php else: ?>

                        <div class="chart-empty">

                            <i class="bi bi-pie-chart"></i>

                            Belum ada data kategori
                            dan produk untuk ditampilkan.

                        </div>

                    <?php endif; ?>

                </div>

            </div>

            <!-- PRODUK STOK TERBANYAK -->

            <div class="box">

                <div class="box-header">

                    <div>

                        <div class="box-title">
                            <i class="bi bi-boxes"></i>
                            <h3>Produk dengan Stok Terbanyak</h3>
                        </div>

                        <p class="box-description">
                            Lima produk aktif dengan jumlah
                            persediaan tertinggi saat ini.
                        </p>

                    </div>

                    <span class="box-label">
                        Top 5
                    </span>

                </div>

                <div class="table-responsive">

                    <table>

                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Produk</th>
                                <th>Jumlah Stok</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (count($produkStok) > 0): ?>

                            <?php
                            $nomor = 1;

                            foreach ($produkStok as $produk):
                            ?>

                                <tr>

                                    <td class="number-cell">
                                        <?= $nomor++; ?>
                                    </td>

                                    <td>

                                        <span class="product-name">
                                            <?= aman($produk['name']); ?>
                                        </span>

                                    </td>

                                    <td>

                                        <span class="stock-number">

                                            <?= formatAngka($produk['stok']); ?>

                                            <?= aman($produk['unit'] ?? ''); ?>

                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="3" class="empty">

                                    <i class="bi bi-inbox"></i>

                                    Belum ada data produk.

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

            <!-- AKTIVITAS TERBARU -->

            <div class="box full-width">

                <div class="box-header">

                    <div>

                        <div class="box-title">
                            <i class="bi bi-clock-history"></i>
                            <h3>Aktivitas Barang Terbaru</h3>
                        </div>

                        <p class="box-description">
                            Delapan transaksi persediaan terakhir
                            yang tercatat dalam sistem.
                        </p>

                    </div>

                    <span class="box-label">
                        <?= count($aktivitasTerbaru); ?>
                        Aktivitas
                    </span>

                </div>

                <div class="table-responsive">

                    <table>

                        <thead>

                            <tr>
                                <th>No</th>
                                <th>Nama Produk</th>
                                <th>Aktivitas</th>
                                <th>Jumlah</th>
                                <th>Tanggal</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if (count($aktivitasTerbaru) > 0): ?>

                            <?php
                            $nomor = 1;

                            foreach ($aktivitasTerbaru as $aktivitas):

                                $tipe = $aktivitas['type'];
                            ?>

                                <tr>

                                    <td class="number-cell">
                                        <?= $nomor++; ?>
                                    </td>

                                    <td>

                                        <span class="product-name">

                                            <?= aman(
                                                $aktivitas['nama_produk']
                                                ?: 'Produk tidak ditemukan'
                                            ); ?>

                                        </span>

                                    </td>

                                    <td>

                                        <span class="badge <?= kelasAktivitas($tipe); ?>">

                                            <?php if ($tipe === 'in'): ?>

                                                <i class="bi bi-arrow-down-circle"></i>

                                            <?php elseif ($tipe === 'out'): ?>

                                                <i class="bi bi-arrow-up-circle"></i>

                                            <?php else: ?>

                                                <i class="bi bi-arrow-repeat"></i>

                                            <?php endif; ?>

                                            <?= aman(namaAktivitas($tipe)); ?>

                                        </span>

                                    </td>

                                    <td>

                                        <span class="quantity <?= $tipe === 'in'
                                            ? 'in'
                                            : ($tipe === 'out' ? 'out' : ''); ?>">

                                            <?php if ($tipe === 'in'): ?>

                                                +

                                            <?php elseif ($tipe === 'out'): ?>

                                                -

                                            <?php endif; ?>

                                            <?= formatAngka($aktivitas['quantity']); ?>

                                        </span>

                                    </td>

                                    <td>

                                        <span class="date-text">

                                            <?= formatTanggal(
                                                $aktivitas['created_at']
                                            ); ?>

                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="5" class="empty">

                                    <i class="bi bi-inbox"></i>

                                    Belum ada aktivitas barang.

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <!-- QUICK ACTIONS -->

                <div class="actions">

                    <a href="dashboard.php" class="btn btn-navy">
                        <i class="bi bi-grid-1x2"></i>
                        Dashboard
                    </a>

                    <a href="stok.php" class="btn btn-light">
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

                    <a href="laporan.php" class="btn btn-navy">
                        <i class="bi bi-file-earmark-bar-graph"></i>
                        Lihat Laporan
                    </a>

                </div>

            </div>

        </section>

        <!-- FOOTER -->

        <footer class="page-footer">
            Analitik ERP Warung Sembako Ica Barokah
        </footer>

    </main>

</div>

<!-- =====================================
     JAVASCRIPT GRAFIK
===================================== -->

<script>

// DATA DARI PHP

const warnaEmas = '#c8a44d';
const warnaNavy = '#14243b';

const bulanLabels = <?= json_encode(
    $bulanLabels,
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT
); ?>;

const dataMasuk = <?= json_encode($dataMasuk); ?>;

const dataKeluar = <?= json_encode($dataKeluar); ?>;

const kategoriLabels = <?= json_encode(
    $kategoriLabels,
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT
); ?>;

const kategoriJumlah = <?= json_encode($kategoriJumlah); ?>;

// PENGATURAN UMUM CHART

if (typeof Chart !== 'undefined') {

    Chart.defaults.font.family = 'Inter';
    Chart.defaults.color = '#8490a0';

    // =====================================
    // GRAFIK PERBANDINGAN
    // =====================================

    const grafikPerbandingan =
        document.getElementById('grafikPerbandingan');

    if (grafikPerbandingan) {

        new Chart(grafikPerbandingan, {

            type: 'bar',

            data: {

                labels: [
                    'Barang Masuk',
                    'Barang Keluar'
                ],

                datasets: [{

                    label: 'Jumlah Unit',

                    data: [
                        <?= (int)$totalMasuk; ?>,
                        <?= (int)$totalKeluar; ?>
                    ],

                    backgroundColor: [
                        warnaEmas,
                        warnaNavy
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
                    },

                    tooltip: {
                        backgroundColor: warnaNavy,
                        padding: 12
                    }

                },

                scales: {

                    x: {
                        grid: {
                            display: false
                        }
                    },

                    y: {

                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        },

                        grid: {
                            color: '#edf0f4'
                        }

                    }

                }

            }

        });

    }

    // =====================================
    // GRAFIK AKTIVITAS 6 BULAN
    // =====================================

    const grafikBulanan =
        document.getElementById('grafikBulanan');

    if (grafikBulanan) {

        new Chart(grafikBulanan, {

            type: 'line',

            data: {

                labels: bulanLabels,

                datasets: [

                    {

                        label: 'Barang Masuk',

                        data: dataMasuk,

                        borderColor: warnaEmas,

                        backgroundColor: 'rgba(200,164,77,0.12)',

                        borderWidth: 3,

                        tension: 0.35,

                        fill: true,

                        pointRadius: 4,

                        pointHoverRadius: 6

                    },

                    {

                        label: 'Barang Keluar',

                        data: dataKeluar,

                        borderColor: warnaNavy,

                        backgroundColor: 'rgba(20,36,59,0.06)',

                        borderWidth: 3,

                        tension: 0.35,

                        fill: true,

                        pointRadius: 4,

                        pointHoverRadius: 6

                    }

                ]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                interaction: {
                    mode: 'index',
                    intersect: false
                },

                plugins: {

                    legend: {

                        position: 'bottom',

                        labels: {

                            usePointStyle: true,

                            pointStyle: 'circle',

                            padding: 20

                        }

                    },

                    tooltip: {

                        backgroundColor: warnaNavy,

                        padding: 12

                    }

                },

                scales: {

                    x: {

                        grid: {
                            display: false
                        }

                    },

                    y: {

                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        },

                        grid: {
                            color: '#edf0f4'
                        }

                    }

                }

            }

        });

    }

    // =====================================
    // GRAFIK PRODUK PER KATEGORI
    // =====================================

    const grafikKategori =
        document.getElementById('grafikKategori');

    if (grafikKategori) {

        const warnaKategori = [

            '#c8a44d',
            '#14243b',
            '#5b8fc4',
            '#54b69a',
            '#d78c55',
            '#9674c2',
            '#cc7585',
            '#8490a0',
            '#7ca7a2',
            '#b5a077',
            '#7c8cb5',
            '#a8b46b'

        ];

        new Chart(grafikKategori, {

            type: 'doughnut',

            data: {

                labels: kategoriLabels,

                datasets: [{

                    data: kategoriJumlah,

                    backgroundColor: kategoriLabels.map(
                        (_, index) =>
                            warnaKategori[
                                index % warnaKategori.length
                            ]
                    ),

                    borderColor: '#ffffff',

                    borderWidth: 3,

                    hoverOffset: 7

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                cutout: '66%',

                plugins: {

                    legend: {

                        position: 'bottom',

                        labels: {

                            usePointStyle: true,

                            pointStyle: 'circle',

                            padding: 15,

                            boxWidth: 9,

                            font: {
                                size: 11
                            }

                        }

                    },

                    tooltip: {

                        backgroundColor: warnaNavy,

                        padding: 12

                    }

                }

            }

        });

    }

}

</script>

<script src="sidebar_state.js"></script>

</body>
</html>