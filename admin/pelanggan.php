<?php
session_start();

// ==========================================
// CEK LOGIN ADMIN
// ==========================================
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include "koneksi.php";

// ==========================================
// RESET FILTER
// ==========================================
if (isset($_GET['reset_filter'])) {

    // Buang semua parameter filter sebelum memuat ulang halaman.
    $_GET = [];

    $halamanReset = $_SERVER['PHP_SELF'] ?? 'pelanggan.php';
    header("Location: " . $halamanReset);
    exit;

}

// ==========================================
// FUNGSI BANTUAN
// ==========================================
function aman($teks) {
    return htmlspecialchars(
        (string)($teks ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function rupiah($angka) {
    return "Rp " . number_format(
        (float)$angka,
        0,
        ',',
        '.'
    );
}

function tanggalIndonesia($tanggal) {
    if (empty($tanggal)) {
        return "-";
    }

    $waktu = strtotime($tanggal);

    return $waktu
        ? date("d/m/Y H:i", $waktu)
        : "-";
}

function labelStatus($status) {
    $status = strtolower((string)$status);

    $label = [
        'pending'    => 'Menunggu',
        'confirmed'  => 'Dikonfirmasi',
        'processing' => 'Diproses',
        'shipped'    => 'Dikirim',
        'delivered'  => 'Diterima',
        'completed'  => 'Selesai',
        'cancelled'  => 'Dibatalkan',
        'canceled'   => 'Dibatalkan',
        'returned'   => 'Dikembalikan',
        'paid'       => 'Sudah Dibayar',
        'unpaid'     => 'Belum Dibayar',
        'failed'     => 'Gagal',
        'refunded'   => 'Dikembalikan'
    ];

    return $label[$status]
        ?? ucwords(str_replace('_', ' ', $status));
}

function kelasStatus($status) {
    $status = strtolower((string)$status);

    if (in_array($status, [
        'completed',
        'delivered',
        'paid',
        'success'
    ], true)) {
        return 'badge-green';
    }

    if (in_array($status, [
        'pending',
        'unpaid',
        'waiting'
    ], true)) {
        return 'badge-yellow';
    }

    if (in_array($status, [
        'confirmed',
        'processing',
        'shipped'
    ], true)) {
        return 'badge-blue';
    }

    if (in_array($status, [
        'cancelled',
        'canceled',
        'failed'
    ], true)) {
        return 'badge-red';
    }

    return 'badge-gray';
}

// ==========================================
// STATISTIK PELANGGAN
// ==========================================
$total_pelanggan = 0;
$pelanggan_baru = 0;
$pelanggan_bertransaksi = 0;
$total_transaksi = 0;

// TOTAL PELANGGAN
$query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'customer'"
);

if ($query) {
    $data = mysqli_fetch_assoc($query);
    $total_pelanggan = (int)$data['total'];
}

// PELANGGAN BARU BULAN INI
$query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'customer'
     AND YEAR(created_at) = YEAR(CURDATE())
     AND MONTH(created_at) = MONTH(CURDATE())"
);

if ($query) {
    $data = mysqli_fetch_assoc($query);
    $pelanggan_baru = (int)$data['total'];
}

// PELANGGAN PERNAH MEMESAN
$query = mysqli_query(
    $conn,
    "SELECT COUNT(DISTINCT o.user_id) AS total
     FROM orders o
     INNER JOIN users u
        ON o.user_id = u.user_id
     WHERE u.role = 'customer'"
);

if ($query) {
    $data = mysqli_fetch_assoc($query);
    $pelanggan_bertransaksi = (int)$data['total'];
}

// TOTAL PESANAN PELANGGAN
$query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM orders o
     INNER JOIN users u
        ON o.user_id = u.user_id
     WHERE u.role = 'customer'"
);

if ($query) {
    $data = mysqli_fetch_assoc($query);
    $total_transaksi = (int)$data['total'];
}

// ==========================================
// PENCARIAN PELANGGAN
// ==========================================
$cari = trim($_GET['cari'] ?? '');

$sql = "
    SELECT
        u.user_id,
        u.name,
        u.email,
        u.phone,
        u.address,
        u.kecamatan,
        u.kota,
        u.provinsi,
        u.kode_pos,
        CONCAT_WS(
            ', ',
            NULLIF(u.address, ''),
            NULLIF(u.kecamatan, ''),
            NULLIF(u.kota, ''),
            NULLIF(u.provinsi, ''),
            NULLIF(u.kode_pos, '')
        ) AS alamat_lengkap,
        u.created_at,
        COUNT(o.order_id) AS jumlah_pesanan,
        COALESCE(
            SUM(
                CASE
                    WHEN o.order_status IN (
                        'completed',
                        'delivered'
                    )
                    THEN o.total_amount
                    ELSE 0
                END
            ),
            0
        ) AS total_belanja
    FROM users u
    LEFT JOIN orders o
        ON u.user_id = o.user_id
    WHERE u.role = 'customer'
";

if ($cari !== '') {
    $cari_aman = mysqli_real_escape_string($conn, $cari);

    $sql .= "
        AND (
            u.name LIKE '%$cari_aman%'
            OR u.email LIKE '%$cari_aman%'
            OR u.phone LIKE '%$cari_aman%'
        )
    ";
}

$sql .= "
    GROUP BY
        u.user_id,
        u.name,
        u.email,
        u.phone,
        u.address,
        u.kecamatan,
        u.kota,
        u.provinsi,
        u.kode_pos,
        u.created_at
    ORDER BY u.created_at DESC
";

$hasil_pelanggan = mysqli_query($conn, $sql);

$daftar_pelanggan = [];
$error_database = '';

if ($hasil_pelanggan) {
    while ($row = mysqli_fetch_assoc($hasil_pelanggan)) {
        $daftar_pelanggan[] = $row;
    }
} else {
    $error_database = 'Gagal membaca data pelanggan.';
}

// ==========================================
// DETAIL PELANGGAN
// ==========================================
$detail_pelanggan = null;
$riwayat_pesanan = [];

if (isset($_GET['detail'])) {
    $id_detail = filter_var(
        $_GET['detail'],
        FILTER_VALIDATE_INT
    );

    if ($id_detail && $id_detail > 0) {

        $stmt = mysqli_prepare(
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
                created_at
             FROM users
             WHERE user_id = ?
             AND role = 'customer'"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $id_detail
            );

            mysqli_stmt_execute($stmt);

            $hasil = mysqli_stmt_get_result($stmt);

            if ($hasil) {
                $detail_pelanggan = mysqli_fetch_assoc($hasil);
            }

            mysqli_stmt_close($stmt);
        }

        if ($detail_pelanggan) {
            $stmt = mysqli_prepare(
                $conn,
                "SELECT
                    order_id,
                    order_code,
                    total_amount,
                    payment_status,
                    order_status,
                    ordered_at
                 FROM orders
                 WHERE user_id = ?
                 ORDER BY ordered_at DESC"
            );

            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt,
                    "i",
                    $id_detail
                );

                mysqli_stmt_execute($stmt);

                $hasil = mysqli_stmt_get_result($stmt);

                if ($hasil) {
                    while ($row = mysqli_fetch_assoc($hasil)) {
                        $riwayat_pesanan[] = $row;
                    }
                }

                mysqli_stmt_close($stmt);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Data Pelanggan | Ica Barokah</title>

<!-- GOOGLE FONT -->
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

/* ==========================================
   WARNA UTAMA
========================================== */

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

/* ==========================================
   RESET
========================================== */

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

/* ==========================================
   SIDEBAR
========================================== */

.sidebar {
    width: 255px;
    height: 100vh;
    background: var(--navy-dark);
    color: white;
    position: fixed;
    top: 0;
    left: 0;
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
    transition: 0.2s;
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

/* ==========================================
   MAIN
========================================== */

.main {
    margin-left: 255px;
    min-height: 100vh;
}

/* ==========================================
   TOPBAR
========================================== */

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
    color: var(--navy);
    font-size: 19px;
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
    font-size: 13px;
    font-weight: 700;
}

.admin-role {
    font-size: 11px;
    color: var(--muted);
    margin-top: 4px;
}

/* ==========================================
   CONTENT
========================================== */

.content {
    padding: 32px 35px;
    max-width: 1800px;
    margin: auto;
}

.page-header {
    margin-bottom: 27px;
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

/* ==========================================
   STATISTIK
========================================== */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 27px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 22px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
    display: flex;
    align-items: center;
    gap: 15px;
    min-width: 0;
}

.stat-icon {
    width: 47px;
    height: 47px;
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

.stat-icon.blue {
    background: #e9f0f9;
    color: #375b8b;
}

.stat-icon.green {
    background: #e8f7ee;
    color: #228657;
}

.stat-icon.orange {
    background: #fff1e6;
    color: #d17a35;
}

.stat-info {
    min-width: 0;
}

.stat-info p {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.6;
    margin-bottom: 7px;
}

.stat-info h2 {
    color: var(--navy);
    font-size: 23px;
    font-weight: 800;
}

/* ==========================================
   BOX
========================================== */

.box {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
    margin-bottom: 25px;
}

.box-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 23px;
}

.box-heading-left {
    display: flex;
    align-items: center;
    gap: 11px;
}

.box-heading-left > i {
    color: var(--gold);
    font-size: 20px;
}

.box-heading h3 {
    color: var(--navy);
    font-size: 16px;
    font-weight: 700;
}

.result-count {
    background: #f2f5f9;
    color: #667085;
    border-radius: 7px;
    padding: 8px 11px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

/* ==========================================
   PENCARIAN
========================================== */

.search-form {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 11px;
    margin-bottom: 23px;
    padding: 17px;
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 10px;
}

.search-wrap {
    position: relative;
    flex: 1;
    min-width: 220px;
}

.search-wrap i {
    position: absolute;
    top: 50%;
    left: 14px;
    transform: translateY(-50%);
    color: #98a2b3;
    font-size: 15px;
}

.search-wrap input {
    width: 100%;
    min-height: 42px;
    padding: 11px 13px 11px 40px;
    border: 1px solid #e1e7ee;
    border-radius: 8px;
    font-size: 12px;
    color: var(--text);
    background: white;
    outline: none;
    transition: 0.2s;
}

.search-wrap input:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(200,164,77,0.1);
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    border: none;
    border-radius: 8px;
    padding: 12px 15px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: 0.2s;
    white-space: nowrap;
}

.btn i {
    font-size: 14px;
}

.btn-gold {
    background: var(--gold);
    color: var(--navy-dark);
}

.btn-gold:hover {
    background: #b99540;
}

.btn-navy {
    background: var(--navy);
    color: white;
}

.btn-navy:hover {
    background: #233e60;
}

.btn-light {
    background: white;
    border: 1px solid #e1e7ee;
    color: #52637a;
}

.btn-light:hover {
    background: #f0f3f7;
}

/* ==========================================
   TABEL
========================================== */

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #f7f9fc;
    color: #627087;
    padding: 15px 13px;
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

td {
    padding: 17px 13px;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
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

.customer-cell {
    display: flex;
    align-items: center;
    gap: 11px;
    min-width: 155px;
}

.customer-avatar {
    width: 35px;
    height: 35px;
    background: #edf1f7;
    color: #415a77;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 700;
    flex-shrink: 0;
}

.customer-name {
    color: var(--navy);
    font-weight: 700;
}

.email-text {
    color: #52637a;
}

.address-text {
    display: block;
    max-width: 190px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: #667085;
}

.date-text {
    color: #667085;
    white-space: nowrap;
}

.price-text {
    color: var(--navy);
    font-weight: 700;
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
    font-size: 28px;
    margin-bottom: 12px;
    color: #b8c0cb;
}

/* ==========================================
   BADGE
========================================== */

.badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.badge::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

.badge-green {
    background: #e8f7ee;
    color: #198754;
}

.badge-yellow {
    background: #fff4dc;
    color: #b7791f;
}

.badge-blue {
    background: #e9f0f9;
    color: #416caa;
}

.badge-red {
    background: #fceced;
    color: #c24a4a;
}

.badge-gray {
    background: #f0f2f5;
    color: #667085;
}

/* ==========================================
   DETAIL PELANGGAN
========================================== */

.detail-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 23px;
}

.detail-header h3 {
    color: var(--navy);
    font-size: 16px;
    font-weight: 700;
}

.detail-header h3 i {
    color: var(--gold);
    margin-right: 8px;
}

.detail-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 28px;
}

.detail-item {
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 9px;
    padding: 17px;
    min-width: 0;
}

.detail-item small {
    display: block;
    color: var(--muted);
    font-size: 11px;
    margin-bottom: 9px;
}

.detail-item strong {
    display: block;
    color: var(--navy);
    font-size: 13px;
    font-weight: 700;
    overflow-wrap: anywhere;
    line-height: 1.7;
}

.detail-item.full {
    grid-column: 1 / -1;
}

.section-subtitle {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 18px;
    color: var(--navy);
    font-size: 15px;
    font-weight: 700;
}

.section-subtitle i {
    color: var(--gold);
    font-size: 18px;
}

.detail-footer {
    margin-top: 22px;
}

.table-footer {
    margin-top: 18px;
    color: var(--muted);
    font-size: 11px;
}

.alert-error {
    background: #fceced;
    border: 1px solid #f4d2d5;
    color: #ba4343;
    padding: 15px;
    border-radius: 9px;
    margin-bottom: 20px;
    font-size: 12px;
}

/* ==========================================
   RESPONSIVE
========================================== */

@media (max-width: 1450px) {
    .stats-grid {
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

    .box {
        padding: 18px;
    }

    .search-form {
        padding: 12px;
    }

    .search-wrap {
        min-width: 100%;
    }
}

@media (max-width: 520px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }

    .detail-grid {
        grid-template-columns: 1fr;
    }

    .detail-item.full {
        grid-column: auto;
    }

    .box-heading,
    .detail-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .search-form .btn {
        flex: 1;
    }
}

</style>

</head>

<body>

<!-- ==========================================
     SIDEBAR
========================================== -->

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

        <a href="pelanggan.php" class="active">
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

<!-- ==========================================
     MAIN
========================================== -->

<div class="main">

    <!-- TOPBAR -->

    <header class="topbar">

        <div class="topbar-left">
            <h3>Manajemen Pelanggan</h3>
            <p>Informasi dan Aktivitas Pelanggan</p>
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

        <!-- HEADER -->

        <section class="page-header">

            <h1>Data Pelanggan</h1>

            <p>
                Pantau informasi, aktivitas transaksi,
                dan riwayat pembelian pelanggan
                Warung Sembako Ica Barokah.
            </p>

        </section>

        <?php if ($error_database !== ''): ?>

            <div class="alert-error">
                <i class="bi bi-exclamation-circle"></i>
                <?= aman($error_database); ?>
            </div>

        <?php endif; ?>

        <!-- ==========================================
             STATISTIK PELANGGAN
        ========================================== -->

        <section class="stats-grid">

            <!-- TOTAL PELANGGAN -->

            <div class="stat-card">

                <div class="stat-icon gold">
                    <i class="bi bi-people"></i>
                </div>

                <div class="stat-info">
                    <p>Total Pelanggan</p>
                    <h2><?= number_format($total_pelanggan, 0, ',', '.'); ?></h2>
                </div>

            </div>

            <!-- PELANGGAN BARU -->

            <div class="stat-card">

                <div class="stat-icon blue">
                    <i class="bi bi-person-plus"></i>
                </div>

                <div class="stat-info">
                    <p>Pelanggan Baru Bulan Ini</p>
                    <h2><?= number_format($pelanggan_baru, 0, ',', '.'); ?></h2>
                </div>

            </div>

            <!-- PELANGGAN PERNAH MEMESAN -->

            <div class="stat-card">

                <div class="stat-icon green">
                    <i class="bi bi-person-check"></i>
                </div>

                <div class="stat-info">
                    <p>Pelanggan Pernah Memesan</p>
                    <h2><?= number_format($pelanggan_bertransaksi, 0, ',', '.'); ?></h2>
                </div>

            </div>

            <!-- TOTAL PESANAN -->

            <div class="stat-card">

                <div class="stat-icon orange">
                    <i class="bi bi-bag-check"></i>
                </div>

                <div class="stat-info">
                    <p>Total Pesanan Pelanggan</p>
                    <h2><?= number_format($total_transaksi, 0, ',', '.'); ?></h2>
                </div>

            </div>

        </section>

        <!-- ==========================================
             DAFTAR PELANGGAN
        ========================================== -->

        <section class="box">

            <div class="box-heading">

                <div class="box-heading-left">
                    <i class="bi bi-person-lines-fill"></i>
                    <h3>Daftar Pelanggan</h3>
                </div>

                <span class="result-count">
                    <?= count($daftar_pelanggan); ?> pelanggan ditampilkan
                </span>

            </div>

            <!-- PENCARIAN -->

            <form method="GET" class="search-form">

                <div class="search-wrap">

                    <i class="bi bi-search"></i>

                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari nama, email, atau nomor HP..."
                        value="<?= aman($cari); ?>"
                        autocomplete="off"
                    >

                </div>

                <button type="submit" class="btn btn-gold">
                    <i class="bi bi-search"></i>
                    Cari
                </button>

                <button type="submit" name="reset_filter" value="1" formnovalidate class="btn btn-light">
                    <i class="bi bi-arrow-clockwise"></i>
                    Reset
                </button>

            </form>

            <!-- TABEL PELANGGAN -->

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Pelanggan</th>
                            <th>Email</th>
                            <th>No. HP</th>
                            <th>Alamat</th>
                            <th>Tanggal Daftar</th>
                            <th>Jumlah Pesanan</th>
                            <th>Total Belanja</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($daftar_pelanggan) > 0): ?>

                        <?php
                        $no = 1;
                        foreach ($daftar_pelanggan as $pelanggan):
                        ?>

                            <tr>

                                <td class="number-cell">
                                    <?= $no++; ?>
                                </td>

                                <!-- NAMA -->

                                <td>

                                    <div class="customer-cell">

                                        <div class="customer-avatar">

                                            <?= aman(
                                                strtoupper(
                                                    substr(
                                                        trim($pelanggan['name'] ?: 'P'),
                                                        0,
                                                        1
                                                    )
                                                )
                                            ); ?>

                                        </div>

                                        <span class="customer-name">
                                            <?= aman($pelanggan['name']); ?>
                                        </span>

                                    </div>

                                </td>

                                <!-- EMAIL -->

                                <td class="email-text">
                                    <?= aman($pelanggan['email']); ?>
                                </td>

                                <!-- NOMOR HP -->

                                <td>
                                    <?= aman($pelanggan['phone'] ?: '-'); ?>
                                </td>

                                <!-- ALAMAT -->

                                <td>

                                    <span
                                        class="address-text"
                                        title="<?= aman($pelanggan['alamat_lengkap'] ?: '-'); ?>"
                                    >
                                        <?= aman($pelanggan['alamat_lengkap'] ?: '-'); ?>
                                    </span>

                                </td>

                                <!-- TANGGAL -->

                                <td class="date-text">
                                    <?= tanggalIndonesia($pelanggan['created_at']); ?>
                                </td>

                                <!-- JUMLAH PESANAN -->

                                <td>

                                    <span class="badge badge-blue">
                                        <?= (int)$pelanggan['jumlah_pesanan']; ?>
                                        Pesanan
                                    </span>

                                </td>

                                <!-- TOTAL BELANJA -->

                                <td>

                                    <span class="price-text">
                                        <?= rupiah($pelanggan['total_belanja']); ?>
                                    </span>

                                </td>

                                <!-- AKSI -->

                                <td>

                                    <a
                                        href="pelanggan.php?<?= http_build_query([
                                            'cari' => $cari,
                                            'detail' => (int)$pelanggan['user_id']
                                        ]); ?>#detail-pelanggan"
                                        class="btn btn-navy"
                                    >
                                        <i class="bi bi-eye"></i>
                                        Detail
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="9" class="empty">

                                <i class="bi bi-people"></i>

                                <?= $cari !== ''
                                    ? 'Tidak ada pelanggan yang sesuai dengan pencarian.'
                                    : 'Belum ada data pelanggan.'; ?>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="table-footer">
                Menampilkan <?= count($daftar_pelanggan); ?> pelanggan.
            </div>

        </section>

        <!-- ==========================================
             DETAIL PELANGGAN
        ========================================== -->

        <?php if (isset($_GET['detail'])): ?>

            <section class="box" id="detail-pelanggan">

                <div class="detail-header">

                    <h3>
                        <i class="bi bi-person-vcard"></i>
                        Detail Pelanggan
                    </h3>

                    <a
                        href="pelanggan.php?<?= http_build_query([
                            'cari' => $cari
                        ]); ?>"
                        class="btn btn-light"
                    >
                        <i class="bi bi-x-lg"></i>
                        Tutup Detail
                    </a>

                </div>

                <?php if ($detail_pelanggan): ?>

                    <!-- INFORMASI PELANGGAN -->

                    <div class="detail-grid">

                        <div class="detail-item">

                            <small>Nama Lengkap</small>

                            <strong>
                                <?= aman($detail_pelanggan['name']); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Alamat Email</small>

                            <strong>
                                <?= aman($detail_pelanggan['email']); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Nomor HP</small>

                            <strong>
                                <?= aman($detail_pelanggan['phone'] ?: '-'); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Tanggal Bergabung</small>

                            <strong>
                                <?= tanggalIndonesia(
                                    $detail_pelanggan['created_at']
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item full">

                            <small>Alamat Lengkap</small>

                            <strong>
                                <?= aman($detail_pelanggan['alamat_lengkap'] ?: '-'); ?>
                            </strong>

                        </div>

                    </div>

                    <!-- RIWAYAT PESANAN -->

                    <h3 class="section-subtitle">

                        <i class="bi bi-clock-history"></i>

                        Riwayat Pesanan Pelanggan

                    </h3>

                    <div class="table-wrapper">

                        <table>

                            <thead>
                                <tr>
                                    <th>Kode Pesanan</th>
                                    <th>Tanggal</th>
                                    <th>Total</th>
                                    <th>Status Pesanan</th>
                                    <th>Status Pembayaran</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php if (count($riwayat_pesanan) > 0): ?>

                                <?php foreach ($riwayat_pesanan as $pesanan): ?>

                                    <tr>

                                        <td>

                                            <span class="customer-name">
                                                <?= aman($pesanan['order_code']); ?>
                                            </span>

                                        </td>

                                        <td class="date-text">
                                            <?= tanggalIndonesia(
                                                $pesanan['ordered_at']
                                            ); ?>
                                        </td>

                                        <td>

                                            <span class="price-text">
                                                <?= rupiah(
                                                    $pesanan['total_amount']
                                                ); ?>
                                            </span>

                                        </td>

                                        <td>

                                            <span class="badge <?= kelasStatus(
                                                $pesanan['order_status']
                                            ); ?>">

                                                <?= aman(
                                                    labelStatus(
                                                        $pesanan['order_status']
                                                    )
                                                ); ?>

                                            </span>

                                        </td>

                                        <td>

                                            <span class="badge <?= kelasStatus(
                                                $pesanan['payment_status']
                                            ); ?>">

                                                <?= aman(
                                                    labelStatus(
                                                        $pesanan['payment_status']
                                                    )
                                                ); ?>

                                            </span>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="5" class="empty">

                                        <i class="bi bi-inbox"></i>

                                        Pelanggan ini belum memiliki pesanan.

                                    </td>

                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                    <div class="detail-footer">

                        <a
                            href="pelanggan.php?<?= http_build_query([
                                'cari' => $cari
                            ]); ?>"
                            class="btn btn-gold"
                        >
                            <i class="bi bi-arrow-left"></i>
                            Kembali ke Daftar Pelanggan
                        </a>

                    </div>

                <?php else: ?>

                    <div class="empty">

                        <i class="bi bi-exclamation-circle"></i>

                        Data pelanggan tidak ditemukan.

                    </div>

                <?php endif; ?>

            </section>

        <?php endif; ?>

    </main>

</div>

<script src="sidebar_state.js"></script>

</body>
</html>