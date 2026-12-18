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

    $halamanReset = $_SERVER['PHP_SELF'] ?? 'pesan_kontak.php';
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

function formatTanggal($tanggal) {
    if (empty($tanggal)) {
        return '-';
    }

    $waktu = strtotime($tanggal);

    return $waktu
        ? date('d/m/Y H:i', $waktu)
        : '-';
}

function namaStatusPesan($status) {
    $daftar = [
        'unread'  => 'Belum Dibaca',
        'read'    => 'Sudah Dibaca',
        'replied' => 'Sudah Dibalas'
    ];

    return $daftar[$status] ?? ucwords(str_replace('_', ' ', (string)$status));
}

function kelasStatusPesan($status) {
    if ($status === 'unread') {
        return 'badge-yellow';
    }

    if ($status === 'read') {
        return 'badge-blue';
    }

    if ($status === 'replied') {
        return 'badge-green';
    }

    return 'badge-gray';
}

function ringkasPesan($teks, $panjang = 90) {
    $teks = trim(preg_replace('/\s+/', ' ', (string)$teks));

    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($teks, 0, $panjang, '...', 'UTF-8');
    }

    return strlen($teks) > $panjang
        ? substr($teks, 0, $panjang) . '...'
        : $teks;
}

// ==========================================
// NOTIFIKASI
// ==========================================
$pesan = '';
$tipe_pesan = '';

// ==========================================
// AKSI PESAN
// ==========================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['aksi'])
) {

    $id = (int)($_POST['contact_id'] ?? 0);
    $aksi = trim($_POST['aksi'] ?? '');

    if ($id <= 0) {

        $pesan = 'Data pesan tidak valid.';
        $tipe_pesan = 'error';

    } else {

        if (in_array($aksi, ['baca', 'balas', 'belum'], true)) {

            $status_baru = $aksi === 'baca'
                ? 'read'
                : ($aksi === 'balas' ? 'replied' : 'unread');

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE contact_messages
                 SET status = ?
                 WHERE contact_id = ?"
            );

            if ($stmt) {

                mysqli_stmt_bind_param($stmt, "si", $status_baru, $id);

                if (mysqli_stmt_execute($stmt)) {

                    mysqli_stmt_close($stmt);

                    header("Location: pesan_kontak.php?pesan=status");
                    exit;

                } else {

                    $pesan = 'Gagal memperbarui status pesan.';
                    $tipe_pesan = 'error';
                }

                mysqli_stmt_close($stmt);

            } else {

                $pesan = 'Gagal menyiapkan perubahan status.';
                $tipe_pesan = 'error';
            }

        } elseif ($aksi === 'hapus') {

            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM contact_messages
                 WHERE contact_id = ?"
            );

            if ($stmt) {

                mysqli_stmt_bind_param($stmt, "i", $id);

                if (mysqli_stmt_execute($stmt)) {

                    mysqli_stmt_close($stmt);

                    header("Location: pesan_kontak.php?pesan=hapus");
                    exit;

                } else {

                    $pesan = 'Gagal menghapus pesan.';
                    $tipe_pesan = 'error';
                }

                mysqli_stmt_close($stmt);

            } else {

                $pesan = 'Gagal menyiapkan penghapusan pesan.';
                $tipe_pesan = 'error';
            }

        } else {

            $pesan = 'Aksi pesan tidak dikenal.';
            $tipe_pesan = 'error';
        }
    }
}

// ==========================================
// PESAN BERHASIL
// ==========================================
if (isset($_GET['pesan'])) {

    if ($_GET['pesan'] === 'status') {
        $pesan = 'Status pesan berhasil diperbarui!';
        $tipe_pesan = 'success';
    }

    if ($_GET['pesan'] === 'hapus') {
        $pesan = 'Pesan berhasil dihapus!';
        $tipe_pesan = 'success';
    }
}

// ==========================================
// STATISTIK PESAN
// ==========================================
$statistik = [
    'total'   => 0,
    'unread'  => 0,
    'read'    => 0,
    'replied' => 0
];

$query_statistik = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'unread'), 0) AS unread,
        COALESCE(SUM(status = 'read'), 0) AS read_count,
        COALESCE(SUM(status = 'replied'), 0) AS replied
     FROM contact_messages"
);

if ($query_statistik) {

    $row_statistik = mysqli_fetch_assoc($query_statistik);

    if ($row_statistik) {
        $statistik = [
            'total'   => (int)$row_statistik['total'],
            'unread'  => (int)$row_statistik['unread'],
            'read'    => (int)$row_statistik['read_count'],
            'replied' => (int)$row_statistik['replied']
        ];
    }
}

// ==========================================
// AMBIL SEMUA PESAN
// ==========================================
$semua_pesan = [];

$query_pesan = mysqli_query(
    $conn,
    "SELECT
        contact_id,
        name,
        email,
        phone,
        subject,
        message,
        status,
        created_at
     FROM contact_messages
     ORDER BY
        created_at DESC,
        contact_id DESC"
);

if ($query_pesan) {

    while ($row = mysqli_fetch_assoc($query_pesan)) {
        $semua_pesan[] = $row;
    }

} else {

    $pesan = 'Gagal membaca pesan: ' . mysqli_error($conn);
    $tipe_pesan = 'error';
}

// ==========================================
// PENCARIAN DAN FILTER
// ==========================================
$cari = trim($_GET['cari'] ?? '');
$filter_status = trim($_GET['status'] ?? '');

$pesan_tampil = [];

foreach ($semua_pesan as $row) {

    $cocok_cari =
        $cari === '' ||
        stripos((string)$row['name'], $cari) !== false ||
        stripos((string)$row['email'], $cari) !== false ||
        stripos((string)$row['phone'], $cari) !== false ||
        stripos((string)$row['subject'], $cari) !== false ||
        stripos((string)$row['message'], $cari) !== false;

    $cocok_status =
        $filter_status === '' ||
        $row['status'] === $filter_status;

    if ($cocok_cari && $cocok_status) {
        $pesan_tampil[] = $row;
    }
}

// ==========================================
// DETAIL PESAN
// ==========================================
$detail_pesan = null;

if (
    isset($_GET['detail']) &&
    ctype_digit((string)$_GET['detail'])
) {

    $detail_id = (int)$_GET['detail'];

    foreach ($semua_pesan as $row) {

        if ((int)$row['contact_id'] === $detail_id) {

            $detail_pesan = $row;
            break;
        }
    }

    // Tandai otomatis sudah dibaca saat detail dibuka.
    if (
        $detail_pesan &&
        $detail_pesan['status'] === 'unread'
    ) {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE contact_messages
             SET status = 'read'
             WHERE contact_id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, "i", $detail_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $detail_pesan['status'] = 'read';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Pesan Kontak | Ica Barokah</title>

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
   ALERT
========================================== */

.alert {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px 18px;
    border-radius: 10px;
    margin-bottom: 23px;
    font-size: 12px;
    line-height: 1.7;
}

.alert i {
    font-size: 18px;
}

.alert-success {
    background: #e8f7ee;
    color: #157347;
    border: 1px solid #ccebd8;
}

.alert-error {
    background: #fceced;
    color: #ba4343;
    border: 1px solid #f4d2d5;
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

.stat-icon.orange {
    background: #fff1e6;
    color: #d17a35;
}

.stat-icon.green {
    background: #e8f7ee;
    color: #228657;
}

.stat-icon.blue {
    background: #e9f0f9;
    color: #375b8b;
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
    overflow-wrap: anywhere;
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
   FILTER / PENCARIAN
========================================== */

.filters {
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

.filters input,
.filters select {
    min-height: 42px;
    padding: 11px 13px;
    border: 1px solid #e1e7ee;
    border-radius: 8px;
    font-size: 12px;
    color: var(--text);
    background: white;
    outline: none;
}

.filters select {
    padding: 10px 13px;
    cursor: pointer;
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
}

.filters input:focus,
.filters select:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(200,164,77,0.1);
}

/* ==========================================
   BUTTON
========================================== */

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

.btn-danger {
    background: #fceced;
    color: #ba4343;
    border: 1px solid #f4d2d5;
}

.btn-danger:hover {
    background: #f8dcdd;
}

.btn-sm {
    padding: 8px 10px;
    font-size: 11px;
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
    vertical-align: top;
}

tbody tr:hover {
    background: #fafbfc;
}

.sender-name {
    color: var(--navy);
    font-weight: 700;
}

.sender-meta {
    color: #8490a0;
    font-size: 11px;
    margin-top: 4px;
    line-height: 1.6;
}

.subject-text {
    color: #344054;
    font-weight: 600;
}

.message-preview {
    color: #667085;
    line-height: 1.7;
    max-width: 330px;
}

.date-text {
    color: #667085;
    white-space: nowrap;
}

.action-group {
    display: flex;
    align-items: center;
    gap: 7px;
    flex-wrap: wrap;
}

.action-group form {
    display: inline-flex;
}

/* ==========================================
   BADGE STATUS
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
   DETAIL PESAN
========================================== */

.detail-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 22px;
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

.detail-info {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.detail-info-item {
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 9px;
    padding: 16px;
    min-width: 0;
}

.detail-info-item p {
    color: var(--muted);
    font-size: 11px;
    margin-bottom: 9px;
}

.detail-info-item strong {
    color: var(--navy);
    font-size: 12px;
    overflow-wrap: anywhere;
}

.detail-message {
    padding: 20px;
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 10px;
    color: #344054;
    font-size: 13px;
    line-height: 1.8;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.detail-actions {
    display: flex;
    align-items: center;
    gap: 9px;
    flex-wrap: wrap;
    margin-top: 20px;
}

/* ==========================================
   EMPTY STATE
========================================== */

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

.table-footer {
    color: var(--muted);
    font-size: 11px;
    margin-top: 18px;
}

/* ==========================================
   RESPONSIVE
========================================== */

@media (max-width: 1450px) {

    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 1100px) {

    .detail-info {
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

    .filters {
        padding: 12px;
    }

    .search-wrap {
        min-width: 100%;
    }

    .filters select {
        flex: 1;
    }

    .detail-info {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 520px) {

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .box-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .filters select,
    .filters .btn {
        width: 100%;
    }

    .detail-header {
        align-items: flex-start;
        flex-direction: column;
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

        <a href="pelanggan.php">
            <i class="bi bi-people"></i>
            <span>Pelanggan</span>
        </a>

        <a href="pesan_kontak.php" class="active">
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

            <h3>Pesan Kontak</h3>

            <p>Pesan yang dikirim melalui formulir kontak</p>

        </div>

        <div class="admin-info">

            <div class="avatar">A</div>

            <div>

                <div class="admin-name">
                    Administrator
                </div>

                <div class="admin-role">
                    Pengelola Toko
                </div>

            </div>

        </div>

    </header>

    <!-- CONTENT -->

    <main class="content">

        <section class="page-header">

            <h1>Pesan dari Pelanggan</h1>

            <p>
                Kelola pertanyaan dan masukan yang dikirim
                melalui halaman Kontak Warung Sembako Ica Barokah.
            </p>

        </section>

        <?php if ($pesan !== ''): ?>

            <div class="alert alert-<?= aman($tipe_pesan); ?>">

                <i class="bi <?= $tipe_pesan === 'success'
                    ? 'bi-check-circle-fill'
                    : 'bi-exclamation-circle-fill'; ?>">
                </i>

                <span><?= aman($pesan); ?></span>

            </div>

        <?php endif; ?>

        <!-- STATISTIK -->

        <section class="stats-grid">

            <div class="stat-card">

                <div class="stat-icon gold">
                    <i class="bi bi-envelope-paper"></i>
                </div>

                <div class="stat-info">
                    <p>Total Pesan</p>
                    <h2><?= number_format($statistik['total'], 0, ',', '.'); ?></h2>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon orange">
                    <i class="bi bi-envelope-exclamation"></i>
                </div>

                <div class="stat-info">
                    <p>Belum Dibaca</p>
                    <h2><?= number_format($statistik['unread'], 0, ',', '.'); ?></h2>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon blue">
                    <i class="bi bi-envelope-open"></i>
                </div>

                <div class="stat-info">
                    <p>Sudah Dibaca</p>
                    <h2><?= number_format($statistik['read'], 0, ',', '.'); ?></h2>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon green">
                    <i class="bi bi-reply-all"></i>
                </div>

                <div class="stat-info">
                    <p>Sudah Dibalas</p>
                    <h2><?= number_format($statistik['replied'], 0, ',', '.'); ?></h2>
                </div>

            </div>

        </section>

        <!-- DAFTAR PESAN -->

        <section class="box">

            <div class="box-heading">

                <div class="box-heading-left">
                    <i class="bi bi-inbox"></i>
                    <h3>Daftar Pesan</h3>
                </div>

                <span class="result-count">
                    <?= count($pesan_tampil); ?>
                    dari
                    <?= count($semua_pesan); ?>
                    pesan
                </span>

            </div>

            <form method="GET" class="filters">

                <div class="search-wrap">

                    <i class="bi bi-search"></i>

                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari nama, email, subjek, atau isi pesan..."
                        value="<?= aman($cari); ?>"
                        autocomplete="off"
                    >

                </div>

                <select name="status">

                    <option value="">Semua Status</option>

                    <option value="unread" <?= $filter_status === 'unread' ? 'selected' : ''; ?>>
                        Belum Dibaca
                    </option>

                    <option value="read" <?= $filter_status === 'read' ? 'selected' : ''; ?>>
                        Sudah Dibaca
                    </option>

                    <option value="replied" <?= $filter_status === 'replied' ? 'selected' : ''; ?>>
                        Sudah Dibalas
                    </option>

                </select>

                <button type="submit" class="btn btn-gold">
                    <i class="bi bi-search"></i>
                    Cari
                </button>

                <button type="submit" name="reset_filter" value="1" formnovalidate class="btn btn-light">
                    <i class="bi bi-arrow-clockwise"></i>
                    Reset
                </button>

            </form>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Pengirim</th>
                            <th>Subjek</th>
                            <th>Pesan</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (count($pesan_tampil) > 0): ?>

                        <?php foreach ($pesan_tampil as $row): ?>

                            <tr>

                                <td>
                                    <div class="sender-name">
                                        <?= aman($row['name']); ?>
                                    </div>
                                    <div class="sender-meta">
                                        <?= aman($row['email']); ?>
                                        <?php if (!empty($row['phone'])): ?>
                                            <br><?= aman($row['phone']); ?>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td>
                                    <span class="subject-text">
                                        <?= aman($row['subject'] !== '' ? $row['subject'] : '-'); ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="message-preview">
                                        <?= aman(ringkasPesan($row['message'])); ?>
                                    </div>
                                </td>

                                <td class="date-text">
                                    <?= formatTanggal($row['created_at']); ?>
                                </td>

                                <td>
                                    <span class="badge <?= kelasStatusPesan($row['status']); ?>">
                                        <?= aman(namaStatusPesan($row['status'])); ?>
                                    </span>
                                </td>

                                <td>

                                    <div class="action-group">

                                        <a
                                            href="pesan_kontak.php?<?= http_build_query([
                                                'cari' => $cari,
                                                'status' => $filter_status,
                                                'detail' => (int)$row['contact_id']
                                            ]); ?>#detail-pesan"
                                            class="btn btn-navy btn-sm"
                                        >
                                            <i class="bi bi-eye"></i>
                                            Detail
                                        </a>

                                        <?php if ($row['status'] === 'unread'): ?>

                                            <form method="POST">
                                                <input type="hidden" name="contact_id" value="<?= (int)$row['contact_id']; ?>">
                                                <input type="hidden" name="aksi" value="baca">
                                                <button type="submit" class="btn btn-light btn-sm" title="Tandai sudah dibaca">
                                                    <i class="bi bi-check2"></i>
                                                </button>
                                            </form>

                                        <?php endif; ?>

                                        <?php if ($row['status'] !== 'replied'): ?>

                                            <form method="POST">
                                                <input type="hidden" name="contact_id" value="<?= (int)$row['contact_id']; ?>">
                                                <input type="hidden" name="aksi" value="balas">
                                                <button type="submit" class="btn btn-gold btn-sm" title="Tandai sudah dibalas">
                                                    <i class="bi bi-reply"></i>
                                                </button>
                                            </form>

                                        <?php endif; ?>

                                        <form method="POST" onsubmit="return confirm('Hapus pesan ini?');">
                                            <input type="hidden" name="contact_id" value="<?= (int)$row['contact_id']; ?>">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <button type="submit" class="btn btn-danger btn-sm" title="Hapus pesan">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty">
                                <i class="bi bi-inbox"></i>
                                Belum ada pesan yang sesuai.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="table-footer">
                Menampilkan <?= count($pesan_tampil); ?> pesan.
            </div>

        </section>

        <!-- DETAIL PESAN -->

        <?php if (isset($_GET['detail'])): ?>

            <section class="box" id="detail-pesan">

                <div class="detail-header">

                    <h3>
                        <i class="bi bi-envelope-open"></i>
                        Detail Pesan
                        <?= $detail_pesan ? '#' . (int)$detail_pesan['contact_id'] : ''; ?>
                    </h3>

                    <a
                        href="pesan_kontak.php?<?= http_build_query([
                            'cari' => $cari,
                            'status' => $filter_status
                        ]); ?>"
                        class="btn btn-light"
                    >
                        <i class="bi bi-x-lg"></i>
                        Tutup Detail
                    </a>

                </div>

                <?php if ($detail_pesan): ?>

                    <div class="detail-info">

                        <div class="detail-info-item">
                            <p>Nama Pengirim</p>
                            <strong><?= aman($detail_pesan['name']); ?></strong>
                        </div>

                        <div class="detail-info-item">
                            <p>Email</p>
                            <strong><?= aman($detail_pesan['email']); ?></strong>
                        </div>

                        <div class="detail-info-item">
                            <p>Nomor Telepon</p>
                            <strong><?= aman($detail_pesan['phone'] !== '' ? $detail_pesan['phone'] : '-'); ?></strong>
                        </div>

                        <div class="detail-info-item">
                            <p>Tanggal Masuk</p>
                            <strong><?= formatTanggal($detail_pesan['created_at']); ?></strong>
                        </div>

                        <div class="detail-info-item">
                            <p>Subjek</p>
                            <strong><?= aman($detail_pesan['subject'] !== '' ? $detail_pesan['subject'] : '-'); ?></strong>
                        </div>

                        <div class="detail-info-item">
                            <p>Status</p>
                            <span class="badge <?= kelasStatusPesan($detail_pesan['status']); ?>">
                                <?= aman(namaStatusPesan($detail_pesan['status'])); ?>
                            </span>
                        </div>

                    </div>

                    <div class="detail-message"><?= aman($detail_pesan['message']); ?></div>

                    <div class="detail-actions">

                        <a
                            href="mailto:<?= aman($detail_pesan['email']); ?>?subject=<?= rawurlencode('Re: ' . $detail_pesan['subject']); ?>"
                            class="btn btn-navy"
                        >
                            <i class="bi bi-envelope-at"></i>
                            Balas via Email
                        </a>

                        <?php if (!empty($detail_pesan['phone'])): ?>

                            <a
                                href="https://wa.me/<?= aman(preg_replace('/[^0-9]/', '', (string)$detail_pesan['phone'])); ?>"
                                target="_blank"
                                rel="noopener"
                                class="btn btn-gold"
                            >
                                <i class="bi bi-whatsapp"></i>
                                Balas via WhatsApp
                            </a>

                        <?php endif; ?>

                        <?php if ($detail_pesan['status'] !== 'replied'): ?>

                            <form method="POST">
                                <input type="hidden" name="contact_id" value="<?= (int)$detail_pesan['contact_id']; ?>">
                                <input type="hidden" name="aksi" value="balas">
                                <button type="submit" class="btn btn-light">
                                    <i class="bi bi-reply"></i>
                                    Tandai Sudah Dibalas
                                </button>
                            </form>

                        <?php endif; ?>

                        <?php if ($detail_pesan['status'] !== 'unread'): ?>

                            <form method="POST">
                                <input type="hidden" name="contact_id" value="<?= (int)$detail_pesan['contact_id']; ?>">
                                <input type="hidden" name="aksi" value="belum">
                                <button type="submit" class="btn btn-light">
                                    <i class="bi bi-envelope"></i>
                                    Tandai Belum Dibaca
                                </button>
                            </form>

                        <?php endif; ?>

                        <form method="POST" onsubmit="return confirm('Hapus pesan ini?');">
                            <input type="hidden" name="contact_id" value="<?= (int)$detail_pesan['contact_id']; ?>">
                            <input type="hidden" name="aksi" value="hapus">
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-trash"></i>
                                Hapus Pesan
                            </button>
                        </form>

                    </div>

                <?php else: ?>

                    <div class="empty">
                        <i class="bi bi-exclamation-circle"></i>
                        Pesan tidak ditemukan.
                    </div>

                <?php endif; ?>

            </section>

        <?php endif; ?>

    </main>

</div>

<script src="sidebar_state.js"></script>

</body>

</html>
