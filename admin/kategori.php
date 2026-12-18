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
// NOTIFIKASI
// =====================================
$pesan = "";
$tipe_pesan = "";

// =====================================
// TAMBAH KATEGORI
// =====================================
if (isset($_POST['tambah'])) {

    $nama = trim($_POST['nama_kategori'] ?? '');

    if ($nama === "") {

        $pesan = "Nama kategori tidak boleh kosong!";
        $tipe_pesan = "error";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO categories (name) VALUES (?)"
        );

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, "s", $nama);

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                header("Location: kategori.php?status=tambah");
                exit;

            } else {

                $pesan = "Gagal menambahkan kategori.";
                $tipe_pesan = "error";

            }

            mysqli_stmt_close($stmt);

        } else {

            $pesan = "Gagal memproses penambahan kategori.";
            $tipe_pesan = "error";

        }
    }
}

// =====================================
// EDIT KATEGORI
// =====================================
if (isset($_POST['edit'])) {

    $id = (int) ($_POST['category_id'] ?? 0);
    $nama = trim($_POST['nama_kategori'] ?? '');

    if ($id <= 0 || $nama === "") {

        $pesan = "Data kategori tidak valid!";
        $tipe_pesan = "error";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE categories
             SET name = ?
             WHERE category_id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "si",
                $nama,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                header("Location: kategori.php?status=edit");
                exit;

            } else {

                $pesan = "Gagal mengubah kategori.";
                $tipe_pesan = "error";

            }

            mysqli_stmt_close($stmt);

        } else {

            $pesan = "Gagal memproses perubahan kategori.";
            $tipe_pesan = "error";

        }
    }
}

// =====================================
// HAPUS KATEGORI
// =====================================
if (isset($_POST['hapus'])) {

    $id = (int) ($_POST['category_id'] ?? 0);

    if ($id <= 0) {

        $pesan = "Kategori tidak valid!";
        $tipe_pesan = "error";

    } else {

        // CEK KATEGORI YANG DIGUNAKAN PRODUK

        $stmt_cek = mysqli_prepare(
            $conn,
            "SELECT COUNT(*)
             FROM products
             WHERE category_id = ?"
        );

        if ($stmt_cek) {

            mysqli_stmt_bind_param($stmt_cek, "i", $id);

            mysqli_stmt_execute($stmt_cek);

            mysqli_stmt_bind_result(
                $stmt_cek,
                $jumlah_produk
            );

            mysqli_stmt_fetch($stmt_cek);

            mysqli_stmt_close($stmt_cek);

            if ($jumlah_produk > 0) {

                $pesan = "Kategori tidak bisa dihapus karena masih digunakan oleh produk!";
                $tipe_pesan = "error";

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "DELETE FROM categories
                     WHERE category_id = ?"
                );

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "i",
                        $id
                    );

                    if (mysqli_stmt_execute($stmt)) {

                        mysqli_stmt_close($stmt);

                        header("Location: kategori.php?status=hapus");
                        exit;

                    } else {

                        $pesan = "Gagal menghapus kategori.";
                        $tipe_pesan = "error";

                    }

                    mysqli_stmt_close($stmt);

                } else {

                    $pesan = "Gagal memproses penghapusan kategori.";
                    $tipe_pesan = "error";

                }
            }

        } else {

            $pesan = "Gagal memeriksa kategori.";
            $tipe_pesan = "error";

        }
    }
}

// =====================================
// NOTIFIKASI BERHASIL
// =====================================
if (isset($_GET['status'])) {

    if ($_GET['status'] === 'tambah') {
        $pesan = "Kategori berhasil ditambahkan!";
        $tipe_pesan = "success";
    }

    if ($_GET['status'] === 'edit') {
        $pesan = "Kategori berhasil diperbarui!";
        $tipe_pesan = "success";
    }

    if ($_GET['status'] === 'hapus') {
        $pesan = "Kategori berhasil dihapus!";
        $tipe_pesan = "success";
    }
}

// =====================================
// AMBIL DATA KATEGORI
// =====================================
$query_kategori = mysqli_query(
    $conn,
    "SELECT
        c.category_id,
        c.name,
        COUNT(p.product_id) AS jumlah_produk
     FROM categories c
     LEFT JOIN products p
         ON c.category_id = p.category_id
     GROUP BY c.category_id, c.name
     ORDER BY c.category_id ASC"
);

$data_kategori = [];
$total_produk_terkategori = 0;

if ($query_kategori) {

    while ($kategori = mysqli_fetch_assoc($query_kategori)) {

        $data_kategori[] = $kategori;

        $total_produk_terkategori +=
            (int) $kategori['jumlah_produk'];
    }
}

$total_kategori = count($data_kategori);

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Kategori Produk | Ica Barokah</title>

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

/* =====================================
   NOTIFIKASI
===================================== */

.alert {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 17px;
    border-radius: 9px;
    margin-bottom: 22px;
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
    grid-template-columns: repeat(2, 1fr);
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
    background: var(--gold-light);
    color: #a78432;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-icon i {
    font-size: 21px;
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
   GRID
===================================== */

.grid {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 22px;
    align-items: start;
}

/* =====================================
   BOX
===================================== */

.box {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
}

.box-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}

.box-header i {
    color: var(--gold);
    font-size: 19px;
}

.box-header h3 {
    color: var(--navy);
    font-size: 16px;
    font-weight: 700;
}

.box-description {
    font-size: 12px;
    color: var(--muted);
    line-height: 1.6;
    margin-bottom: 23px;
}

/* =====================================
   FORM
===================================== */

.form-group {
    margin-bottom: 19px;
}

.form-group label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #344054;
    margin-bottom: 9px;
}

.form-group input[type="text"] {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid var(--border);
    border-radius: 9px;
    outline: none;
    font-size: 12px;
    color: var(--text);
    background: white;
    transition: 0.2s;
}

.form-group input[type="text"]:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(200,164,77,0.12);
}

.form-group input::placeholder {
    color: #a1aab7;
}

/* =====================================
   BUTTONS
===================================== */

.btn {
    border: none;
    padding: 11px 15px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: 0.2s;
}

.btn i {
    font-size: 14px;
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

.btn-red {
    background: #fceced;
    color: #ba4343;
}

.btn-red:hover {
    background: #f8d6d9;
}

.btn-edit {
    background: #fff4d7;
    color: #946d13;
}

.btn-edit:hover {
    background: #f5e2aa;
}

.btn-save {
    width: 100%;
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
    padding: 15px;
    background: #f7f9fc;
    color: #627087;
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

.category-name {
    color: var(--navy);
    font-weight: 700;
}

.product-count {
    display: inline-block;
    padding: 7px 10px;
    background: #f1f5f9;
    border-radius: 6px;
    font-size: 11px;
    color: #52637a;
    font-weight: 600;
}

.actions {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
}

.empty {
    text-align: center;
    color: var(--muted);
    padding: 30px 15px;
    font-size: 12px;
}

.table-footer {
    color: var(--muted);
    font-size: 12px;
    padding-top: 20px;
}

/* =====================================
   MODAL EDIT
===================================== */

.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(13,25,43,0.60);
    z-index: 999;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal-content {
    background: white;
    padding: 28px;
    border-radius: 14px;
    width: 100%;
    max-width: 430px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.15);
}

.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 25px;
}

.modal-header h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--navy);
    font-size: 17px;
}

.modal-header h3 i {
    color: var(--gold);
}

.modal-close {
    border: none;
    background: #f1f5f9;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    cursor: pointer;
    color: #52637a;
    font-size: 16px;
}

.modal-actions {
    display: flex;
    gap: 10px;
    margin-top: 23px;
}

.modal-actions .btn {
    flex: 1;
}

.form-actions {
    display: flex;
    gap: 10px;
    margin-top: 23px;
}

.form-actions .btn {
    flex: 1;
}

/* =====================================
   RESPONSIVE
===================================== */

@media (max-width: 1100px) {

    .grid {
        grid-template-columns: 1fr;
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

    .page-header h1 {
        font-size: 21px;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .box {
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

        <a href="kategori.php" class="active">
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
            <h3>Manajemen Kategori</h3>
            <p>Pengelolaan kategori produk</p>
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

            <h1>Kategori Produk</h1>

            <p>
                Kelola kategori produk Warung Sembako Ica Barokah.
            </p>

        </section>

        <!-- NOTIFIKASI -->

        <?php if ($pesan !== ""): ?>

            <div class="alert alert-<?= $tipe_pesan; ?>">

                <?php if ($tipe_pesan === 'success'): ?>

                    <i class="bi bi-check-circle-fill"></i>

                <?php else: ?>

                    <i class="bi bi-exclamation-circle-fill"></i>

                <?php endif; ?>

                <span>
                    <?= htmlspecialchars($pesan); ?>
                </span>

            </div>

        <?php endif; ?>

        <!-- STATISTIK -->

        <section class="stats-grid">

            <div class="stat-card">

                <div class="stat-icon">
                    <i class="bi bi-tags"></i>
                </div>

                <div class="stat-info">

                    <p>Total Kategori</p>

                    <h2>
                        <?= number_format($total_kategori, 0, ',', '.'); ?>
                    </h2>

                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon blue">
                    <i class="bi bi-box-seam"></i>
                </div>

                <div class="stat-info">

                    <p>Produk dalam Kategori</p>

                    <h2>
                        <?= number_format($total_produk_terkategori, 0, ',', '.'); ?>
                    </h2>

                </div>

            </div>

        </section>

        <!-- FORM DAN TABEL -->

        <section class="grid">

            <!-- TAMBAH KATEGORI -->

            <div class="box">

                <div class="box-header">

                    <i class="bi bi-plus-circle"></i>

                    <h3>Tambah Kategori</h3>

                </div>

                <p class="box-description">
                    Masukkan nama kategori baru untuk mengelompokkan produk.
                </p>

                <form method="POST">

                    <div class="form-group">

                        <label for="nama_kategori">
                            Nama Kategori
                        </label>

                        <input
                            type="text"
                            name="nama_kategori"
                            id="nama_kategori"
                            placeholder="Contoh: Bahan Pokok"
                            maxlength="100"
                            required
                        >

                    </div>

                    <div class="form-actions">

                        <button
                            type="submit"
                            name="tambah"
                            class="btn btn-gold btn-save"
                        >

                            <i class="bi bi-plus-lg"></i>

                            Simpan Kategori

                        </button>

                        <button
                            type="reset"
                            class="btn btn-navy"
                        >

                            <i class="bi bi-arrow-clockwise"></i>

                            Reset

                        </button>

                    </div>

                </form>

            </div>

            <!-- DAFTAR KATEGORI -->

            <div class="box">

                <div class="box-header">

                    <i class="bi bi-list-ul"></i>

                    <h3>Daftar Kategori</h3>

                </div>

                <p class="box-description">
                    Daftar kategori yang terdaftar dalam sistem.
                </p>

                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>
                                <th>No</th>
                                <th>Nama Kategori</th>
                                <th>Jumlah Produk</th>
                                <th>Aksi</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if ($total_kategori > 0): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($data_kategori as $kategori): ?>

                                <tr>

                                    <td>
                                        <?= $no++; ?>
                                    </td>

                                    <td>
                                        <span class="category-name">
                                            <?= htmlspecialchars($kategori['name']); ?>
                                        </span>
                                    </td>

                                    <td>

                                        <span class="product-count">

                                            <?= (int)$kategori['jumlah_produk']; ?>
                                            Produk

                                        </span>

                                    </td>

                                    <td>

                                        <div class="actions">

                                            <button
                                                type="button"
                                                class="btn btn-edit"
                                                onclick='editKategori(
                                                    <?= (int)$kategori["category_id"]; ?>,
                                                    <?= json_encode(
                                                        $kategori["name"],
                                                        JSON_HEX_TAG |
                                                        JSON_HEX_APOS |
                                                        JSON_HEX_AMP |
                                                        JSON_HEX_QUOT
                                                    ); ?>
                                                )'
                                            >

                                                <i class="bi bi-pencil-square"></i>

                                                Edit

                                            </button>

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('Yakin ingin menghapus kategori ini?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="category_id"
                                                    value="<?= (int)$kategori['category_id']; ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="hapus"
                                                    class="btn btn-red"
                                                >

                                                    <i class="bi bi-trash3"></i>

                                                    Hapus

                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="4" class="empty">

                                    Belum ada kategori produk.

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <div class="table-footer">

                    Total <?= $total_kategori; ?> kategori terdaftar.

                </div>

            </div>

        </section>

    </main>

</div>

<!-- =====================================
     MODAL EDIT
===================================== -->

<div
    id="modalEdit"
    class="modal-overlay"
    role="dialog"
    aria-modal="true"
    aria-labelledby="judulModal"
>

    <div class="modal-content">

        <div class="modal-header">

            <h3 id="judulModal">

                <i class="bi bi-pencil-square"></i>

                Edit Kategori

            </h3>

            <button
                type="button"
                class="modal-close"
                onclick="tutupModal()"
                aria-label="Tutup"
            >

                <i class="bi bi-x-lg"></i>

            </button>

        </div>

        <form method="POST">

            <input
                type="hidden"
                name="category_id"
                id="edit_id"
            >

            <div class="form-group">

                <label for="edit_nama">
                    Nama Kategori
                </label>

                <input
                    type="text"
                    name="nama_kategori"
                    id="edit_nama"
                    maxlength="100"
                    required
                >

            </div>

            <div class="modal-actions">

                <button
                    type="submit"
                    name="edit"
                    class="btn btn-gold"
                >

                    <i class="bi bi-check-lg"></i>

                    Simpan Perubahan

                </button>

                <button
                    type="button"
                    class="btn btn-navy"
                    onclick="resetFormEditKategori()"
                >

                    <i class="bi bi-arrow-clockwise"></i>

                    Reset

                </button>

                <button
                    type="button"
                    class="btn btn-red"
                    onclick="tutupModal()"
                >

                    Batal

                </button>

            </div>

        </form>

    </div>

</div>

<!-- =====================================
     JAVASCRIPT MODAL
===================================== -->

<script>

let dataEditKategoriAsli = null;

function editKategori(id, nama) {

    document.getElementById('edit_id').value = id;

    document.getElementById('edit_nama').value = nama;

    dataEditKategoriAsli = { id: id, nama: nama };

    document.getElementById('modalEdit').style.display = 'flex';

    document.getElementById('edit_nama').focus();

}

function resetFormEditKategori() {

    const data = dataEditKategoriAsli || {};

    document.getElementById('edit_id').value = data.id || '';

    document.getElementById('edit_nama').value = data.nama || '';

    document.getElementById('edit_nama').focus();

}

function tutupModal() {

    document.getElementById('modalEdit').style.display = 'none';

}

// TUTUP MODAL SAAT KLIK AREA LUAR
document.getElementById('modalEdit').addEventListener(
    'click',
    function(event) {

        if (event.target === this) {
            tutupModal();
        }

    }
);

// TUTUP MODAL DENGAN ESC
document.addEventListener('keydown', function(event) {

    if (event.key === 'Escape') {
        tutupModal();
    }

});

</script>

<script src="sidebar_state.js"></script>

</body>
</html>