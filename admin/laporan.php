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

function rupiah($angka) {
    return 'Rp ' . number_format(
        (float)$angka,
        0,
        ',',
        '.'
    );
}

function ambilAngka($conn, $sql) {
    $hasil = mysqli_query($conn, $sql);

    if ($hasil && $row = mysqli_fetch_row($hasil)) {
        return $row[0] ?? 0;
    }

    return 0;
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

function namaStatusPesanan($status) {
    $daftar = [
        'pending' => 'Menunggu',
        'processing' => 'Diproses',
        'shipped' => 'Dikirim',
        'delivered' => 'Diterima',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'canceled' => 'Dibatalkan'
    ];

    return $daftar[$status] ?? ucfirst((string)$status);
}

function namaStatusPembayaran($status) {
    $daftar = [
        'pending' => 'Menunggu',
        'paid' => 'Lunas',
        'unpaid' => 'Belum Dibayar',
        'failed' => 'Gagal',
        'refunded' => 'Dikembalikan',
        'cancelled' => 'Dibatalkan'
    ];

    return $daftar[$status] ?? ucfirst((string)$status);
}

function kelasStatus($status) {
    switch ($status) {
        case 'paid':
        case 'delivered':
        case 'completed':
            return 'success';

        case 'processing':
        case 'shipped':
            return 'info';

        case 'pending':
        case 'unpaid':
            return 'warning';

        case 'failed':
        case 'cancelled':
        case 'canceled':
            return 'danger';

        default:
            return 'neutral';
    }
}

// ==========================================
// FILTER PERIODE
// ==========================================
$tanggalAwal = $_GET['tanggal_awal']
    ?? date('Y-m-01');

$tanggalAkhir = $_GET['tanggal_akhir']
    ?? date('Y-m-d');

function tanggalValid($tanggal) {
    if (!is_string($tanggal)) {
        return false;
    }

    $date = DateTime::createFromFormat(
        '!Y-m-d',
        $tanggal
    );

    return $date
        && $date->format('Y-m-d') === $tanggal;
}

if (!tanggalValid($tanggalAwal)) {
    $tanggalAwal = date('Y-m-01');
}

if (!tanggalValid($tanggalAkhir)) {
    $tanggalAkhir = date('Y-m-d');
}

$errorFilter = '';

if ($tanggalAwal > $tanggalAkhir) {
    $errorFilter =
        'Tanggal awal tidak boleh melebihi tanggal akhir.';

    $tanggalAwal = date('Y-m-01');
    $tanggalAkhir = date('Y-m-d');
}

$awal = mysqli_real_escape_string(
    $conn,
    $tanggalAwal
);

$akhir = mysqli_real_escape_string(
    $conn,
    $tanggalAkhir
);

// ==========================================
// STATISTIK
// ==========================================
$totalProduk = ambilAngka(
    $conn,
    "SELECT COUNT(*)
     FROM products"
);

$totalBarangMasuk = ambilAngka(
    $conn,
    "SELECT COALESCE(SUM(quantity), 0)
     FROM stock_movements
     WHERE type = 'in'
     AND DATE(created_at)
     BETWEEN '$awal' AND '$akhir'"
);

$totalBarangKeluar = ambilAngka(
    $conn,
    "SELECT COALESCE(SUM(quantity), 0)
     FROM stock_movements
     WHERE type = 'out'
     AND DATE(created_at)
     BETWEEN '$awal' AND '$akhir'"
);

$totalPesanan = ambilAngka(
    $conn,
    "SELECT COUNT(*)
     FROM orders
     WHERE DATE(ordered_at)
     BETWEEN '$awal' AND '$akhir'"
);

$totalPesananSelesai = ambilAngka(
    $conn,
    "SELECT COUNT(*)
     FROM orders
     WHERE order_status = 'completed'
     AND DATE(ordered_at)
     BETWEEN '$awal' AND '$akhir'"
);

$totalNilaiPesanan = ambilAngka(
    $conn,
    "SELECT COALESCE(SUM(total_amount), 0)
     FROM orders
     WHERE payment_status = 'paid'
     AND DATE(ordered_at)
     BETWEEN '$awal' AND '$akhir'"
);

$totalRefundDiproses = ambilAngka(
    $conn,
    "SELECT COALESCE(SUM(refund_amount), 0)
     FROM returns
     WHERE status IN ('approved', 'waiting_refund', 'processing')
     AND DATE(created_at)
     BETWEEN '$awal' AND '$akhir'"
);

$totalRefundSelesai = ambilAngka(
    $conn,
    "SELECT COALESCE(SUM(refund_amount), 0)
     FROM returns
     WHERE status = 'completed'
     AND DATE(COALESCE(completed_at, updated_at))
     BETWEEN '$awal' AND '$akhir'"
);

// Pendapatan bersih hanya dikurangi setelah refund berstatus Selesai.
$totalPendapatan = max(
    0,
    (float)$totalNilaiPesanan - (float)$totalRefundSelesai
);

$totalPengembalian = ambilAngka(
    $conn,
    "SELECT COUNT(*)
     FROM returns
     WHERE DATE(created_at)
     BETWEEN '$awal' AND '$akhir'"
);

// ==========================================
// RIWAYAT BARANG MASUK DAN KELUAR
// ==========================================
$queryRiwayat = mysqli_query(
    $conn,
    "SELECT
        sm.movement_id,
        p.name AS nama_produk,
        sm.type,
        sm.quantity,
        sm.note,
        sm.created_at
     FROM stock_movements sm
     LEFT JOIN products p
        ON sm.product_id = p.product_id
     WHERE DATE(sm.created_at)
        BETWEEN '$awal' AND '$akhir'
     ORDER BY
        sm.created_at DESC,
        sm.movement_id DESC"
);

$riwayatBarang = [];

if ($queryRiwayat) {
    while (
        $row = mysqli_fetch_assoc($queryRiwayat)
    ) {
        $riwayatBarang[] = $row;
    }
}

// ==========================================
// GRAFIK AKTIVITAS BARANG
// ==========================================
$grafikTanggal = [];
$grafikMasuk = [];
$grafikKeluar = [];

$queryGrafik = mysqli_query(
    $conn,
    "SELECT
        DATE(created_at) AS tanggal,
        COALESCE(
            SUM(
                CASE
                    WHEN type = 'in'
                    THEN quantity
                    ELSE 0
                END
            ),
            0
        ) AS masuk,
        COALESCE(
            SUM(
                CASE
                    WHEN type = 'out'
                    THEN quantity
                    ELSE 0
                END
            ),
            0
        ) AS keluar
     FROM stock_movements
     WHERE DATE(created_at)
        BETWEEN '$awal' AND '$akhir'
     GROUP BY DATE(created_at)
     ORDER BY tanggal ASC"
);

if ($queryGrafik) {
    while (
        $row = mysqli_fetch_assoc($queryGrafik)
    ) {
        $grafikTanggal[] = date(
            'd/m/Y',
            strtotime($row['tanggal'])
        );

        $grafikMasuk[] = (int)$row['masuk'];
        $grafikKeluar[] = (int)$row['keluar'];
    }
}

// ==========================================
// LAPORAN PESANAN
// ==========================================
$queryPesanan = mysqli_query(
    $conn,
    "SELECT
        o.order_code,
        u.name AS pelanggan,
        o.total_amount,
        o.payment_status,
        o.order_status,
        o.ordered_at
     FROM orders o
     LEFT JOIN users u
        ON o.user_id = u.user_id
     WHERE DATE(o.ordered_at)
        BETWEEN '$awal' AND '$akhir'
     ORDER BY o.ordered_at DESC"
);

$daftarPesanan = [];

if ($queryPesanan) {
    while (
        $row = mysqli_fetch_assoc($queryPesanan)
    ) {
        $daftarPesanan[] = $row;
    }
}

// ==========================================
// RINGKASAN PERIODE
// ==========================================
$periodeTampil =
    date('d M Y', strtotime($tanggalAwal))
    . ' - ' .
    date('d M Y', strtotime($tanggalAkhir));

$tanggalCetak = date('d/m/Y H:i');
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Laporan ERP | Ica Barokah</title>

<!-- GOOGLE FONT -->
<link
    rel="preconnect"
    href="https://fonts.googleapis.com"
>

<link
    rel="preconnect"
    href="https://fonts.gstatic.com"
    crossorigin
>

<link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>

<!-- BOOTSTRAP ICONS -->
<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    rel="stylesheet"
>

<!-- CHART.JS -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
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

.period-badge i {
    font-size: 15px;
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

.box-subtitle {
    color: var(--muted);
    font-size: 12px;
    margin-top: 7px;
    line-height: 1.7;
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
   FILTER
========================================== */

.filter-form {
    display: flex;
    align-items: flex-end;
    gap: 15px;
    flex-wrap: wrap;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 9px;
}

.form-group label {
    color: #344054;
    font-size: 12px;
    font-weight: 700;
}

.form-group input {
    min-width: 190px;
    min-height: 44px;
    border: 1px solid #dfe6ed;
    border-radius: 8px;
    padding: 11px 13px;
    font-size: 12px;
    color: var(--text);
    background: white;
    outline: none;
}

.form-group input:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(200,164,77,0.1);
}

.filter-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

/* ==========================================
   BUTTON
========================================== */

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: none;
    border-radius: 8px;
    padding: 13px 16px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: 0.2s;
    white-space: nowrap;
    min-height: 44px;
}

.btn i {
    font-size: 15px;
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
    border: 1px solid #dfe6ed;
    color: #52637a;
}

.btn-light:hover {
    background: #f0f3f7;
}

/* ==========================================
   STATISTIK
========================================== */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 23px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    min-width: 0;
}

.stat-card p {
    color: var(--muted);
    font-size: 12px;
    font-weight: 500;
    line-height: 1.6;
}

.stat-card h2 {
    color: var(--navy);
    font-size: 27px;
    font-weight: 800;
    margin-top: 11px;
    overflow-wrap: anywhere;
}

.stat-card h2.money {
    font-size: 23px;
}

.stat-icon {
    width: 52px;
    height: 52px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-icon i {
    font-size: 23px;
}

.stat-icon.gold {
    background: var(--gold-light);
    color: #a78432;
}

.stat-icon.green {
    background: #e8f7ee;
    color: #228657;
}

.stat-icon.yellow {
    background: #fff5df;
    color: #c18a2d;
}

.stat-icon.red {
    background: #fceced;
    color: #c24a4a;
}

.stat-icon.blue {
    background: #e9f0f9;
    color: #375b8b;
}

.stat-icon.purple {
    background: #f0eafa;
    color: #8056ae;
}

.stat-icon.orange {
    background: #fff1e7;
    color: #c47a3e;
}

/* ==========================================
   GRAFIK
========================================== */

.chart-container {
    position: relative;
    width: 100%;
    height: 345px;
}

.chart-note {
    margin-top: 18px;
    color: var(--muted);
    font-size: 11px;
    line-height: 1.8;
}

.chart-empty {
    display: none;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 12px;
    min-height: 240px;
    color: var(--muted);
    font-size: 12px;
}

.chart-empty i {
    font-size: 30px;
    color: #b8c0cb;
}

/* ==========================================
   TABLE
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

.product-name,
.order-code {
    color: var(--navy);
    font-weight: 700;
}

.order-code {
    white-space: nowrap;
}

.amount {
    color: var(--navy);
    font-weight: 700;
    white-space: nowrap;
}

.quantity {
    font-weight: 700;
    white-space: nowrap;
}

.quantity.in {
    color: #198754;
}

.quantity.out {
    color: #c24a4a;
}

.date-text {
    color: #667085;
    font-size: 11px;
    white-space: nowrap;
}

.note-text {
    display: block;
    max-width: 260px;
    min-width: 120px;
    color: #667085;
    line-height: 1.7;
    overflow-wrap: anywhere;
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

/* ==========================================
   BADGE
========================================== */

.badge {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.badge.success {
    background: #e8f7ee;
    color: #198754;
}

.badge.warning {
    background: #fff4dc;
    color: #b7791f;
}

.badge.info {
    background: #e9f0f9;
    color: #416caa;
}

.badge.danger {
    background: #fceced;
    color: #c24a4a;
}

.badge.neutral {
    background: #edf0f4;
    color: #667085;
}

.badge.masuk {
    background: #e8f7ee;
    color: #198754;
}

.badge.keluar {
    background: #fceced;
    color: #c24a4a;
}

/* ==========================================
   ALERT
========================================== */

.alert {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 15px 17px;
    border-radius: 9px;
    margin-bottom: 22px;
    font-size: 12px;
    font-weight: 500;
}

.alert i {
    font-size: 18px;
}

.alert-danger {
    background: #fceced;
    border: 1px solid #f4d2d5;
    color: #ba4343;
}

/* ==========================================
   FOOTER
========================================== */

.report-footer {
    text-align: center;
    padding: 14px 0 28px;
    color: var(--muted);
    font-size: 11px;
    line-height: 2;
}

.report-footer strong {
    color: var(--navy);
}

/* ==========================================
   RESPONSIVE
========================================== */

@media (max-width: 1150px) {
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

    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .page-header h1 {
        font-size: 21px;
    }

    .period-badge {
        white-space: normal;
    }

    .box {
        padding: 18px;
    }

    .chart-container {
        height: 290px;
    }
}

@media (max-width: 520px) {

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .filter-form,
    .filter-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .form-group,
    .form-group input,
    .filter-actions .btn {
        width: 100%;
    }
}

/* ==========================================
   CETAK LAPORAN
========================================== */

@media print {

    @page {
        size: A4;
        margin: 12mm;
    }

    body {
        background: white;
        color: #111827;
        font-size: 10px;
    }

    .sidebar,
    .topbar,
    .filter-box,
    .no-print {
        display: none !important;
    }

    .main {
        margin-left: 0;
        min-height: auto;
    }

    .content {
        max-width: none;
        padding: 0;
        margin: 0;
    }

    .page-header {
        margin-bottom: 18px;
    }

    .page-header h1 {
        font-size: 19px;
    }

    .page-header p {
        font-size: 10px;
    }

    .period-badge {
        border: 1px solid #ddd;
        background: white;
        color: #111827;
    }

    .stats-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 9px;
        margin-bottom: 16px;
    }

    .stat-card {
        box-shadow: none;
        border: 1px solid #ddd;
        padding: 12px;
        break-inside: avoid;
    }

    .stat-card h2 {
        font-size: 18px;
    }

    .stat-card h2.money {
        font-size: 15px;
    }

    .stat-icon {
        width: 35px;
        height: 35px;
    }

    .stat-icon i {
        font-size: 17px;
    }

    .box {
        box-shadow: none;
        border: 1px solid #ddd;
        padding: 13px;
        margin-bottom: 15px;
    }

    .box-heading {
        margin-bottom: 13px;
    }

    .box-heading h3 {
        font-size: 13px;
    }

    .chart-container {
        height: 240px;
    }

    .table-wrapper {
        overflow: visible;
    }

    table {
        width: 100%;
        font-size: 9px;
    }

    th,
    td {
        padding: 7px 5px;
        font-size: 9px;
    }

    th {
        background: #f3f4f6 !important;
    }

    tr {
        break-inside: avoid;
    }

    .badge {
        padding: 4px 6px;
        font-size: 9px;
    }

    .report-footer {
        padding: 10px 0;
        font-size: 9px;
    }

    .result-count {
        display: none;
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

        <a href="laporan.php" class="active">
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

            <h3>Laporan ERP</h3>

            <p>
                Rekap Operasional Warung Sembako
            </p>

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

        <!-- ==========================================
             PAGE HEADER
        ========================================== -->

        <section class="page-header">

            <div>

                <h1>Laporan Warung Sembako</h1>

                <p>
                    Rekap aktivitas barang, pesanan,
                    pendapatan, dan pengembalian
                    Warung Sembako Ica Barokah.
                </p>

            </div>

            <div class="period-badge">

                <i class="bi bi-calendar3"></i>

                <span>
                    <?= aman($periodeTampil); ?>
                </span>

            </div>

        </section>

        <!-- ERROR FILTER -->

        <?php if ($errorFilter !== ''): ?>

            <div class="alert alert-danger">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?= aman($errorFilter); ?>
                </span>

            </div>

        <?php endif; ?>

        <!-- ==========================================
             FILTER TANGGAL
        ========================================== -->

        <section class="box filter-box">

            <div class="box-heading">

                <div class="box-heading-left">

                    <i class="bi bi-calendar-range"></i>

                    <h3>Filter Periode Laporan</h3>

                </div>

            </div>

            <form
                method="GET"
                class="filter-form"
            >

                <div class="form-group">

                    <label for="tanggal_awal">
                        Tanggal Awal
                    </label>

                    <input
                        type="date"
                        id="tanggal_awal"
                        name="tanggal_awal"
                        value="<?= aman($tanggalAwal); ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="tanggal_akhir">
                        Tanggal Akhir
                    </label>

                    <input
                        type="date"
                        id="tanggal_akhir"
                        name="tanggal_akhir"
                        value="<?= aman($tanggalAkhir); ?>"
                        required
                    >

                </div>

                <div class="filter-actions">

                    <button
                        type="submit"
                        class="btn btn-gold"
                    >

                        <i class="bi bi-funnel"></i>

                        Tampilkan

                    </button>

                    <a
                        href="laporan.php"
                        class="btn btn-light"
                    >

                        <i class="bi bi-arrow-clockwise"></i>

                        Reset

                    </a>

                    <button
                        type="button"
                        onclick="window.print()"
                        class="btn btn-navy"
                    >

                        <i class="bi bi-printer"></i>

                        Cetak Laporan

                    </button>

                </div>

            </form>

        </section>

        <!-- ==========================================
             STATISTIK
        ========================================== -->

        <section class="stats-grid">

            <!-- TOTAL PRODUK -->

            <div class="stat-card">

                <div>

                    <p>Total Produk Terdaftar</p>

                    <h2>
                        <?= number_format(
                            (int)$totalProduk,
                            0,
                            ',',
                            '.'
                        ); ?>
                    </h2>

                </div>

                <div class="stat-icon gold">

                    <i class="bi bi-box-seam"></i>

                </div>

            </div>

            <!-- BARANG MASUK -->

            <div class="stat-card">

                <div>

                    <p>Total Barang Masuk</p>

                    <h2>
                        <?= number_format(
                            (int)$totalBarangMasuk,
                            0,
                            ',',
                            '.'
                        ); ?>
                    </h2>

                </div>

                <div class="stat-icon green">

                    <i class="bi bi-box-arrow-in-down"></i>

                </div>

            </div>

            <!-- BARANG KELUAR -->

            <div class="stat-card">

                <div>

                    <p>Total Barang Keluar</p>

                    <h2>
                        <?= number_format(
                            (int)$totalBarangKeluar,
                            0,
                            ',',
                            '.'
                        ); ?>
                    </h2>

                </div>

                <div class="stat-icon red">

                    <i class="bi bi-box-arrow-up"></i>

                </div>

            </div>

            <!-- PESANAN -->

            <div class="stat-card">

                <div>

                    <p>Total Pesanan</p>

                    <h2>
                        <?= number_format(
                            (int)$totalPesanan,
                            0,
                            ',',
                            '.'
                        ); ?>
                    </h2>

                </div>

                <div class="stat-icon blue">

                    <i class="bi bi-cart3"></i>

                </div>

            </div>

            <!-- PESANAN SELESAI -->

            <div class="stat-card">

                <div>

                    <p>Pesanan Selesai</p>

                    <h2>
                        <?= number_format(
                            (int)$totalPesananSelesai,
                            0,
                            ',',
                            '.'
                        ); ?>
                    </h2>

                </div>

                <div class="stat-icon green">

                    <i class="bi bi-check2-circle"></i>

                </div>

            </div>

            <!-- NILAI PESANAN -->

            <div class="stat-card">

                <div>

                    <p>Total Nilai Pesanan</p>

                    <h2 class="money">
                        <?= rupiah($totalNilaiPesanan); ?>
                    </h2>

                </div>

                <div class="stat-icon blue">

                    <i class="bi bi-receipt"></i>

                </div>

            </div>

            <!-- REFUND SELESAI -->

            <div class="stat-card">

                <div>

                    <p>Refund Selesai</p>

                    <h2 class="money">
                        <?= rupiah($totalRefundSelesai); ?>
                    </h2>

                </div>

                <div class="stat-icon red">

                    <i class="bi bi-cash-coin"></i>

                </div>

            </div>

            <!-- REFUND DIPROSES -->

            <div class="stat-card">

                <div>

                    <p>Refund Sedang Diproses</p>

                    <h2 class="money">
                        <?= rupiah($totalRefundDiproses); ?>
                    </h2>

                </div>

                <div class="stat-icon yellow">

                    <i class="bi bi-hourglass-split"></i>

                </div>

            </div>

            <!-- PENDAPATAN BERSIH -->

            <div class="stat-card">

                <div>

                    <p>Pendapatan Bersih Setelah Refund</p>

                    <h2 class="money">
                        <?= rupiah($totalPendapatan); ?>
                    </h2>

                </div>

                <div class="stat-icon gold">

                    <i class="bi bi-cash-stack"></i>

                </div>

            </div>

            <!-- PENGEMBALIAN -->

            <div class="stat-card">

                <div>

                    <p>Total Pengembalian</p>

                    <h2>
                        <?= number_format(
                            (int)$totalPengembalian,
                            0,
                            ',',
                            '.'
                        ); ?>
                    </h2>

                </div>

                <div class="stat-icon purple">

                    <i class="bi bi-arrow-return-left"></i>

                </div>

            </div>

        </section>

        <!-- ==========================================
             GRAFIK AKTIVITAS BARANG
        ========================================== -->

        <section class="box">

            <div class="box-heading">

                <div>

                    <div class="box-heading-left">

                        <i class="bi bi-bar-chart-line"></i>

                        <h3>Grafik Aktivitas Barang</h3>

                    </div>

                    <p class="box-subtitle">
                        Perbandingan jumlah barang masuk
                        dan keluar berdasarkan tanggal.
                    </p>

                </div>

                <span class="result-count">
                    <?= count($grafikTanggal); ?>
                    hari aktivitas
                </span>

            </div>

            <?php if (count($grafikTanggal) > 0): ?>

                <div class="chart-container">

                    <canvas id="grafikBarang"></canvas>

                </div>

                <p class="chart-note">

                    <i class="bi bi-info-circle"></i>

                    Grafik menampilkan tanggal yang
                    memiliki catatan aktivitas barang
                    dalam periode terpilih.

                </p>

            <?php else: ?>

                <div
                    class="chart-empty"
                    style="display:flex;"
                >

                    <i class="bi bi-bar-chart"></i>

                    Belum ada aktivitas barang
                    pada periode ini.

                </div>

            <?php endif; ?>

        </section>

        <!-- ==========================================
             LAPORAN BARANG MASUK & KELUAR
        ========================================== -->

        <section class="box">

            <div class="box-heading">

                <div>

                    <div class="box-heading-left">

                        <i class="bi bi-arrow-left-right"></i>

                        <h3>
                            Laporan Barang Masuk & Keluar
                        </h3>

                    </div>

                    <p class="box-subtitle">
                        Riwayat pergerakan stok barang
                        pada periode yang dipilih.
                    </p>

                </div>

                <span class="result-count">

                    <?= count($riwayatBarang); ?>
                    transaksi

                </span>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>No</th>
                            <th>Produk</th>
                            <th>Jenis Aktivitas</th>
                            <th>Jumlah</th>
                            <th>Keterangan</th>
                            <th>Tanggal</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (
                        count($riwayatBarang) > 0
                    ): ?>

                        <?php
                        $no = 1;

                        foreach (
                            $riwayatBarang as $row
                        ):

                            $jenis = $row['type'];
                        ?>

                            <tr>

                                <!-- NO -->

                                <td class="number-cell">

                                    <?= $no++; ?>

                                </td>

                                <!-- PRODUK -->

                                <td>

                                    <span class="product-name">

                                        <?= aman(
                                            $row['nama_produk'] ?: '-'
                                        ); ?>

                                    </span>

                                </td>

                                <!-- JENIS -->

                                <td>

                                    <?php if ($jenis === 'in'): ?>

                                        <span class="badge masuk">

                                            <i class="bi bi-arrow-down-circle"></i>

                                            Barang Masuk

                                        </span>

                                    <?php elseif ($jenis === 'out'): ?>

                                        <span class="badge keluar">

                                            <i class="bi bi-arrow-up-circle"></i>

                                            Barang Keluar

                                        </span>

                                    <?php else: ?>

                                        <span class="badge neutral">

                                            <i class="bi bi-arrow-repeat"></i>

                                            <?= aman(
                                                ucfirst($jenis)
                                            ); ?>

                                        </span>

                                    <?php endif; ?>

                                </td>

                                <!-- JUMLAH -->

                                <td>

                                    <span class="quantity <?= $jenis === 'in'
                                        ? 'in'
                                        : ($jenis === 'out'
                                            ? 'out'
                                            : ''); ?>">

                                        <?php if ($jenis === 'in'): ?>

                                            +

                                        <?php elseif ($jenis === 'out'): ?>

                                            -

                                        <?php endif; ?>

                                        <?= number_format(
                                            (int)$row['quantity'],
                                            0,
                                            ',',
                                            '.'
                                        ); ?>

                                    </span>

                                </td>

                                <!-- KETERANGAN -->

                                <td>

                                    <span class="note-text">

                                        <?= aman(
                                            $row['note'] ?: '-'
                                        ); ?>

                                    </span>

                                </td>

                                <!-- TANGGAL -->

                                <td>

                                    <span class="date-text">

                                        <?= formatTanggal(
                                            $row['created_at']
                                        ); ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td
                                colspan="6"
                                class="empty"
                            >

                                <i class="bi bi-inbox"></i>

                                Belum ada aktivitas barang
                                pada periode ini.

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- ==========================================
             LAPORAN PESANAN
        ========================================== -->

        <section class="box">

            <div class="box-heading">

                <div>

                    <div class="box-heading-left">

                        <i class="bi bi-receipt"></i>

                        <h3>
                            Laporan Pesanan Pelanggan
                        </h3>

                    </div>

                    <p class="box-subtitle">
                        Rekap pesanan, pembayaran,
                        dan status pemrosesan pesanan.
                    </p>

                </div>

                <span class="result-count">

                    <?= count($daftarPesanan); ?>
                    pesanan

                </span>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>No</th>
                            <th>Kode Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Total</th>
                            <th>Status Pembayaran</th>
                            <th>Status Pesanan</th>
                            <th>Tanggal</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (
                        count($daftarPesanan) > 0
                    ): ?>

                        <?php
                        $no = 1;

                        foreach (
                            $daftarPesanan as $row
                        ):
                        ?>

                            <tr>

                                <!-- NO -->

                                <td class="number-cell">

                                    <?= $no++; ?>

                                </td>

                                <!-- KODE PESANAN -->

                                <td>

                                    <span class="order-code">

                                        <?= aman(
                                            $row['order_code'] ?: '-'
                                        ); ?>

                                    </span>

                                </td>

                                <!-- PELANGGAN -->

                                <td>

                                    <?= aman(
                                        $row['pelanggan'] ?: '-'
                                    ); ?>

                                </td>

                                <!-- TOTAL -->

                                <td>

                                    <span class="amount">

                                        <?= rupiah(
                                            $row['total_amount']
                                        ); ?>

                                    </span>

                                </td>

                                <!-- STATUS PEMBAYARAN -->

                                <td>

                                    <span class="badge <?= kelasStatus(
                                        $row['payment_status']
                                    ); ?>">

                                        <?= aman(
                                            namaStatusPembayaran(
                                                $row['payment_status']
                                            )
                                        ); ?>

                                    </span>

                                </td>

                                <!-- STATUS PESANAN -->

                                <td>

                                    <span class="badge <?= kelasStatus(
                                        $row['order_status']
                                    ); ?>">

                                        <?= aman(
                                            namaStatusPesanan(
                                                $row['order_status']
                                            )
                                        ); ?>

                                    </span>

                                </td>

                                <!-- TANGGAL -->

                                <td>

                                    <span class="date-text">

                                        <?= formatTanggal(
                                            $row['ordered_at']
                                        ); ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td
                                colspan="7"
                                class="empty"
                            >

                                <i class="bi bi-inbox"></i>

                                Belum ada pesanan pelanggan
                                pada periode ini.

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- ==========================================
             FOOTER LAPORAN
        ========================================== -->

        <footer class="report-footer">

            <strong>
                Laporan ERP Warung Sembako Ica Barokah
            </strong>

            <br>

            Periode:
            <?= aman($tanggalAwal); ?>
            sampai
            <?= aman($tanggalAkhir); ?>

            <br>

            Dicetak pada:
            <?= aman($tanggalCetak); ?>

        </footer>

    </main>

</div>

<!-- ==========================================
     JAVASCRIPT GRAFIK
========================================== -->

<script>

const tanggal = <?= json_encode(
    $grafikTanggal,
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT
); ?>;

const barangMasuk = <?= json_encode(
    $grafikMasuk
); ?>;

const barangKeluar = <?= json_encode(
    $grafikKeluar
); ?>;

const grafikElement = document.getElementById(
    'grafikBarang'
);

if (
    grafikElement &&
    typeof Chart !== 'undefined'
) {

    new Chart(grafikElement, {

        type: 'bar',

        data: {

            labels: tanggal,

            datasets: [

                {
                    label: 'Barang Masuk',
                    data: barangMasuk,
                    backgroundColor: '#c8a44d',
                    borderRadius: 5,
                    maxBarThickness: 34
                },

                {
                    label: 'Barang Keluar',
                    data: barangKeluar,
                    backgroundColor: '#14243b',
                    borderRadius: 5,
                    maxBarThickness: 34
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

            scales: {

                x: {

                    grid: {
                        display: false
                    },

                    ticks: {
                        color: '#8490a0',
                        font: {
                            family: 'Inter',
                            size: 11
                        }
                    }

                },

                y: {

                    beginAtZero: true,

                    ticks: {
                        precision: 0,
                        color: '#8490a0',
                        font: {
                            family: 'Inter',
                            size: 11
                        }
                    },

                    grid: {
                        color: '#eef1f5'
                    }

                }

            },

            plugins: {

                legend: {

                    position: 'bottom',

                    labels: {

                        usePointStyle: true,

                        pointStyle: 'circle',

                        padding: 20,

                        color: '#52637a',

                        font: {
                            family: 'Inter',
                            size: 11
                        }

                    }

                },

                tooltip: {

                    backgroundColor: '#14243b',

                    padding: 12,

                    titleFont: {
                        family: 'Inter'
                    },

                    bodyFont: {
                        family: 'Inter'
                    }

                }

            }

        }

    });

}

</script>

<script src="sidebar_state.js"></script>

</body>
</html>