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
// AMBIL DATA STOK DAN PRODUK
// =====================================
$query = mysqli_query($conn, "
    SELECT
        p.product_id,
        p.name,
        p.unit,
        p.price,
        c.name AS kategori,
        COALESCE(s.quantity, 0) AS stok,
        COALESCE(s.minimum_stock, 5) AS stok_minimum
    FROM products p
    LEFT JOIN categories c
        ON p.category_id = c.category_id
    LEFT JOIN stocks s
        ON p.product_id = s.product_id
    ORDER BY p.name ASC
");

if (!$query) {
    die("Query gagal: " . mysqli_error($conn));
}

// =====================================
// HITUNG STATISTIK STOK
// =====================================
$data_stok = [];

$total_produk = 0;
$stok_aman = 0;
$stok_menipis = 0;
$stok_habis = 0;

while ($data = mysqli_fetch_assoc($query)) {

    $stok = (int) $data['stok'];
    $minimum = (int) $data['stok_minimum'];

    if ($stok <= 0) {

        $data['status'] = 'Habis';
        $data['kelas'] = 'habis';

        $stok_habis++;

    } elseif ($stok <= $minimum) {

        $data['status'] = 'Menipis';
        $data['kelas'] = 'menipis';

        $stok_menipis++;

    } else {

        $data['status'] = 'Aman';
        $data['kelas'] = 'aman';

        $stok_aman++;
    }

    $data_stok[] = $data;
    $total_produk++;
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Stok Barang | Ica Barokah</title>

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

.btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    background: var(--navy);
    color: white;
    padding: 13px 18px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    transition: 0.2s;
    white-space: nowrap;
}

.btn-primary:hover {
    background: var(--gold);
    color: var(--navy-dark);
}

.btn-reset {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    background: white;
    border: 1px solid #e1e7ee;
    color: #52637a;
    padding: 12px 18px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: 0.2s;
    white-space: nowrap;
}

.btn-reset:hover {
    background: #f0f3f7;
}

/* =====================================
   STATISTIK
===================================== */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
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
    gap: 15px;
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

.stat-icon.orange {
    background: #fff4dd;
    color: #b7791f;
}

.stat-icon.red {
    background: #fceced;
    color: #ba4343;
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
   TABLE BOX
===================================== */

.table-box {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
}

/* =====================================
   TABLE HEADER
===================================== */

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 23px;
}

.table-title h3 {
    font-size: 16px;
    color: var(--navy);
    font-weight: 700;
}

.table-title p {
    font-size: 12px;
    color: var(--muted);
    margin-top: 7px;
}

/* =====================================
   FILTER DAN PENCARIAN
===================================== */

.table-tools {
    display: flex;
    align-items: center;
    gap: 10px;
}

.search-box {
    position: relative;
    width: 245px;
}

.search-box i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #98a2b3;
    font-size: 15px;
}

.search-box input {
    width: 100%;
    padding: 12px 13px 12px 40px;
    border: 1px solid var(--border);
    border-radius: 9px;
    outline: none;
    font-size: 12px;
    color: var(--text);
    background: #fff;
}

.search-box input:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(200,164,77,0.12);
}

.filter-select {
    padding: 12px 13px;
    border: 1px solid var(--border);
    border-radius: 9px;
    outline: none;
    background: white;
    color: var(--text);
    font-size: 12px;
    cursor: pointer;
}

.filter-select:focus {
    border-color: var(--gold);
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

.product-name {
    font-weight: 700;
    color: var(--navy);
}

.product-id {
    color: #98a2b3;
    font-weight: 500;
}

.price {
    font-weight: 700;
    color: var(--navy);
}

.stock-number {
    font-weight: 700;
    font-size: 13px;
    color: var(--navy);
}

/* =====================================
   STATUS STOK
===================================== */

.status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 11px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.status i {
    font-size: 12px;
}

.aman {
    background: #e8f7ee;
    color: #157347;
}

.menipis {
    background: #fff4dd;
    color: #a86c12;
}

.habis {
    background: #fceced;
    color: #ba4343;
}

/* =====================================
   EMPTY DATA
===================================== */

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

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .table-header {
        flex-direction: column;
        align-items: flex-start;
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

    .table-box {
        padding: 18px;
    }

    .table-tools {
        width: 100%;
        flex-direction: column;
        align-items: stretch;
    }

    .search-box {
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

        <a href="stok.php" class="active">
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
            <h3>Stok Barang</h3>
            <p>Monitoring Persediaan</p>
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

                <h1>Stok Barang</h1>

                <p>
                    Monitoring persediaan barang Warung Sembako Ica Barokah.
                </p>

            </div>

            <a href="barang_masuk.php" class="btn-primary">

                <i class="bi bi-box-arrow-in-down"></i>

                Barang Masuk

            </a>

        </section>

        <!-- STATISTIK STOK -->

        <section class="stats-grid">

            <!-- TOTAL PRODUK -->

            <div class="stat-card">

                <div class="stat-icon gold">
                    <i class="bi bi-box-seam"></i>
                </div>

                <div class="stat-info">

                    <p>Total Produk</p>

                    <h2>
                        <?= number_format($total_produk, 0, ',', '.'); ?>
                    </h2>

                </div>

            </div>

            <!-- STOK AMAN -->

            <div class="stat-card">

                <div class="stat-icon green">
                    <i class="bi bi-check-circle"></i>
                </div>

                <div class="stat-info">

                    <p>Stok Aman</p>

                    <h2>
                        <?= number_format($stok_aman, 0, ',', '.'); ?>
                    </h2>

                </div>

            </div>

            <!-- STOK MENIPIS -->

            <div class="stat-card">

                <div class="stat-icon orange">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>

                <div class="stat-info">

                    <p>Stok Menipis</p>

                    <h2>
                        <?= number_format($stok_menipis, 0, ',', '.'); ?>
                    </h2>

                </div>

            </div>

            <!-- STOK HABIS -->

            <div class="stat-card">

                <div class="stat-icon red">
                    <i class="bi bi-x-circle"></i>
                </div>

                <div class="stat-info">

                    <p>Stok Habis</p>

                    <h2>
                        <?= number_format($stok_habis, 0, ',', '.'); ?>
                    </h2>

                </div>

            </div>

        </section>

        <!-- TABEL STOK -->

        <section class="table-box">

            <div class="table-header">

                <div class="table-title">

                    <h3>Daftar Persediaan Barang</h3>

                    <p>
                        Informasi jumlah dan status stok setiap produk.
                    </p>

                </div>

                <div class="table-tools">

                    <!-- PENCARIAN -->

                    <div class="search-box">

                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            id="searchStok"
                            placeholder="Cari nama atau kategori..."
                            oninput="filterStok()"
                        >

                    </div>

                    <!-- FILTER STATUS -->

                    <select
                        id="filterStatus"
                        class="filter-select"
                        onchange="filterStok()"
                        aria-label="Filter status stok"
                    >

                        <option value="semua">Semua Status</option>
                        <option value="aman">Stok Aman</option>
                        <option value="menipis">Stok Menipis</option>
                        <option value="habis">Stok Habis</option>

                    </select>

                    <button
                        type="button"
                        class="btn-reset"
                        onclick="resetFilterStok()"
                        title="Kosongkan pencarian dan filter"
                    >
                        <i class="bi bi-arrow-clockwise"></i>
                        Reset
                    </button>

                </div>

            </div>

            <div class="table-wrapper">

                <table id="tabelStok">

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Satuan</th>
                            <th>Jumlah Stok</th>
                            <th>Stok Minimum</th>
                            <th>Status Stok</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($total_produk > 0): ?>

                        <?php foreach ($data_stok as $data): ?>

                            <?php
                                $stok = (int) $data['stok'];
                                $minimum = (int) $data['stok_minimum'];
                            ?>

                            <tr
                                class="stok-row"
                                data-status="<?= htmlspecialchars($data['kelas']); ?>"
                            >

                                <td class="product-id">

                                    #<?= (int) $data['product_id']; ?>

                                </td>

                                <td>

                                    <span class="product-name">

                                        <?= htmlspecialchars($data['name']); ?>

                                    </span>

                                </td>

                                <td>

                                    <?= htmlspecialchars($data['kategori'] ?? '-'); ?>

                                </td>

                                <td class="price">

                                    Rp <?= number_format(
                                        (float) $data['price'],
                                        0,
                                        ',',
                                        '.'
                                    ); ?>

                                </td>

                                <td>

                                    <?= htmlspecialchars($data['unit'] ?? 'pcs'); ?>

                                </td>

                                <td>

                                    <span class="stock-number">

                                        <?= number_format($stok, 0, ',', '.'); ?>

                                    </span>

                                </td>

                                <td>

                                    <?= number_format($minimum, 0, ',', '.'); ?>

                                </td>

                                <td>

                                    <span class="status <?= htmlspecialchars($data['kelas']); ?>">

                                        <?php if ($data['kelas'] === 'aman'): ?>

                                            <i class="bi bi-check-circle-fill"></i>

                                        <?php elseif ($data['kelas'] === 'menipis'): ?>

                                            <i class="bi bi-exclamation-circle-fill"></i>

                                        <?php else: ?>

                                            <i class="bi bi-x-circle-fill"></i>

                                        <?php endif; ?>

                                        <?= htmlspecialchars($data['status']); ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="8" class="empty">

                                <i class="bi bi-inbox"></i>

                                Belum ada data produk.

                            </td>

                        </tr>

                    <?php endif; ?>

                        <!-- PESAN JIKA FILTER TIDAK MENEMUKAN DATA -->

                        <tr id="hasilKosong" style="display:none;">

                            <td colspan="8" class="empty">

                                <i class="bi bi-search"></i>

                                Tidak ada produk yang sesuai dengan pencarian.

                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

            <div class="table-footer">

                Menampilkan

                <span id="jumlahTampil">
                    <?= $total_produk; ?>
                </span>

                dari <?= $total_produk; ?> produk.

            </div>

        </section>

    </main>

</div>

<!-- =====================================
     JAVASCRIPT PENCARIAN DAN FILTER
===================================== -->

<script>

function filterStok() {

    const pencarian = document
        .getElementById('searchStok')
        .value
        .toLowerCase()
        .trim();

    const filterStatus = document
        .getElementById('filterStatus')
        .value;

    const rows = document.querySelectorAll(
        '#tabelStok .stok-row'
    );

    let jumlahTampil = 0;

    rows.forEach(function(row) {

        const nama = row.cells[1].textContent.toLowerCase();

        const kategori = row.cells[2].textContent.toLowerCase();

        const status = row.dataset.status;

        const cocokPencarian =
            nama.includes(pencarian) ||
            kategori.includes(pencarian);

        const cocokStatus =
            filterStatus === 'semua' ||
            status === filterStatus;

        const tampil =
            cocokPencarian && cocokStatus;

        row.style.display = tampil ? '' : 'none';

        if (tampil) {
            jumlahTampil++;
        }

    });

    document.getElementById('jumlahTampil').textContent =
        jumlahTampil;

    document.getElementById('hasilKosong').style.display =
        rows.length > 0 && jumlahTampil === 0 ? '' : 'none';

}

function resetFilterStok() {

    document.getElementById('searchStok').value = '';

    document.getElementById('filterStatus').value = 'semua';

    filterStok();

}

</script>

<script src="sidebar_state.js"></script>

</body>
</html>