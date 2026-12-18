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

    $halamanReset = $_SERVER['PHP_SELF'] ?? 'pembayaran.php';
    header("Location: " . $halamanReset);
    exit;

}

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
    return "Rp " . number_format(
        (float)$angka,
        0,
        ',',
        '.'
    );
}

function formatTanggal($tanggal) {
    if (empty($tanggal)) {
        return "-";
    }

    $waktu = strtotime($tanggal);

    return $waktu ? date("d/m/Y H:i", $waktu) : "-";
}

function namaMetode($metode) {
    $daftar = [
        'COD' => 'COD',
        'bank_transfer' => 'Transfer Bank',
        'e_wallet' => 'E-Wallet'
    ];

    return $daftar[$metode] ?? $metode;
}

function namaStatus($status) {
    $daftar = [
        'pending' => 'Menunggu',
        'paid' => 'Berhasil',
        'failed' => 'Gagal',
        'refunded' => 'Dikembalikan'
    ];

    return $daftar[$status] ?? ucfirst((string)$status);
}

function warnaStatus($status) {
    switch ($status) {
        case 'paid':
            return 'success';

        case 'failed':
            return 'danger';

        case 'refunded':
            return 'info';

        default:
            return 'warning';
    }
}

// ==========================================
// PROSES KONFIRMASI PEMBAYARAN
// ==========================================
$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $payment_id = (int)($_POST['payment_id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if (
        $payment_id <= 0 ||
        !in_array($aksi, ['paid', 'failed'], true)
    ) {
        $error = "Permintaan tidak valid.";
    } else {

        mysqli_begin_transaction($conn);

        try {

            // Kunci data pembayaran agar tidak diproses bersamaan
            $stmt = mysqli_prepare(
                $conn,
                "SELECT p.payment_id, p.order_id, p.status, p.method,
                        o.order_status
                 FROM payments p
                 JOIN orders o ON o.order_id = p.order_id
                 WHERE p.payment_id = ?
                 FOR UPDATE"
            );

            if (!$stmt) {
                throw new Exception("Gagal membaca pembayaran.");
            }

            mysqli_stmt_bind_param($stmt, "i", $payment_id);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $payment = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if (!$payment) {
                throw new Exception("Pembayaran tidak ditemukan.");
            }

            if ($payment['status'] !== 'pending') {
                throw new Exception("Pembayaran ini sudah diproses.");
            }

            if ($payment['order_status'] === 'cancelled') {
                throw new Exception(
                    "Pesanan ini sudah dibatalkan dan tidak dapat diproses."
                );
            }

            // COD hanya boleh dinyatakan lunas setelah uang diterima.
            // Verifikasi penerimaan uang tetap dilakukan oleh admin.
            if (
                $payment['method'] === 'COD' &&
                $aksi === 'paid' &&
                ($_POST['cod_diterima'] ?? '') !== '1'
            ) {
                throw new Exception(
                    "Konfirmasi bahwa uang COD sudah diterima."
                );
            }

            // Ubah status pembayaran
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE payments
                 SET status = ?,
                     paid_at = CASE
                         WHEN ? = 'paid' THEN NOW()
                         ELSE NULL
                     END
                 WHERE payment_id = ?
                 AND status = 'pending'"
            );

            if (!$stmt) {
                throw new Exception(
                    "Gagal menyiapkan perubahan status."
                );
            }

            mysqli_stmt_bind_param(
                $stmt,
                "ssi",
                $aksi,
                $aksi,
                $payment_id
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            if (mysqli_stmt_affected_rows($stmt) !== 1) {
                mysqli_stmt_close($stmt);

                throw new Exception(
                    "Status pembayaran gagal diperbarui."
                );
            }

            mysqli_stmt_close($stmt);

            // Sinkronisasi status ke tabel orders
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE orders
                 SET payment_status = ?
                 WHERE order_id = ?"
            );

            if (!$stmt) {
                throw new Exception(
                    "Gagal menyiapkan pembaruan pesanan."
                );
            }

            mysqli_stmt_bind_param(
                $stmt,
                "si",
                $aksi,
                $payment['order_id']
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }

            mysqli_stmt_close($stmt);

            mysqli_commit($conn);

            header(
                "Location: pembayaran.php?status=" .
                ($aksi === 'paid' ? 'berhasil' : 'ditolak')
            );
            exit;

        } catch (Throwable $e) {

            mysqli_rollback($conn);
            $error = $e->getMessage();

        }
    }
}

// ==========================================
// NOTIFIKASI
// ==========================================
if (isset($_GET['status'])) {

    if ($_GET['status'] === 'berhasil') {
        $pesan = "Pembayaran berhasil dikonfirmasi.";
    } elseif ($_GET['status'] === 'ditolak') {
        $pesan = "Pembayaran berhasil ditandai gagal.";
    }
}

// ==========================================
// STATISTIK PEMBAYARAN
// ==========================================
$statistik = [
    'total' => 0,
    'pending' => 0,
    'paid' => 0,
    'failed' => 0,
    'refunded' => 0,
    'nominal' => 0
];

$sqlStatistik = "
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'pending'), 0) AS pending,
        COALESCE(SUM(status = 'paid'), 0) AS paid,
        COALESCE(SUM(status = 'failed'), 0) AS failed,
        COALESCE(SUM(status = 'refunded'), 0) AS refunded,
        COALESCE(
            SUM(
                CASE
                    WHEN status = 'paid' THEN amount
                    ELSE 0
                END
            ),
            0
        ) AS nominal
    FROM payments
";

$hasilStatistik = mysqli_query($conn, $sqlStatistik);

if ($hasilStatistik) {
    $dataStatistik = mysqli_fetch_assoc($hasilStatistik);

    if ($dataStatistik) {
        $statistik = $dataStatistik;
    }
}

// ==========================================
// PENCARIAN DAN FILTER
// ==========================================
$cari = trim($_GET['cari'] ?? '');
$filter = $_GET['filter'] ?? '';

$statusValid = [
    'pending',
    'paid',
    'failed',
    'refunded'
];

if (!in_array($filter, $statusValid, true)) {
    $filter = '';
}

$sql = "
    SELECT
        p.payment_id,
        p.order_id,
        p.method,
        p.amount,
        p.payment_proof,
        p.status,
        p.paid_at,
        p.created_at,
        o.order_code,
        o.payment_status AS status_pesanan_bayar,
        o.order_status,
        u.name AS nama_pelanggan,
        u.email AS email_pelanggan
    FROM payments p
    LEFT JOIN orders o
        ON p.order_id = o.order_id
    LEFT JOIN users u
        ON o.user_id = u.user_id
    WHERE 1 = 1
";

if ($cari !== '') {

    $cariAman = mysqli_real_escape_string($conn, $cari);

    $sql .= "
        AND (
            o.order_code LIKE '%$cariAman%'
            OR u.name LIKE '%$cariAman%'
            OR u.email LIKE '%$cariAman%'
            OR CAST(p.payment_id AS CHAR) LIKE '%$cariAman%'
        )
    ";
}

if ($filter !== '') {

    $filterAman = mysqli_real_escape_string($conn, $filter);

    $sql .= " AND p.status = '$filterAman'";
}

$sql .= "
    ORDER BY p.created_at DESC, p.payment_id DESC
";

$hasilPembayaran = mysqli_query($conn, $sql);

$daftarPembayaran = [];
$errorDatabase = '';

if ($hasilPembayaran) {

    while ($row = mysqli_fetch_assoc($hasilPembayaran)) {
        $daftarPembayaran[] = $row;
    }

} else {

    $errorDatabase = "Gagal membaca data pembayaran.";

}

// ==========================================
// DETAIL PEMBAYARAN
// ==========================================
$detail = null;

if (isset($_GET['detail'])) {

    $idDetail = (int)$_GET['detail'];

    if ($idDetail > 0) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT
                p.*,
                o.order_code,
                o.order_status,
                o.payment_status AS status_pesanan_bayar,
                u.name AS nama_pelanggan,
                u.email AS email_pelanggan,
                u.phone AS telepon_pelanggan
             FROM payments p
             LEFT JOIN orders o
                ON p.order_id = o.order_id
             LEFT JOIN users u
                ON o.user_id = u.user_id
             WHERE p.payment_id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $idDetail
            );

            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);

            if ($result) {
                $detail = mysqli_fetch_assoc($result);
            }

            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manajemen Pembayaran | Ica Barokah</title>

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
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 27px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 20px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
    min-width: 0;
}

.stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 18px;
}

.stat-icon {
    width: 43px;
    height: 43px;
    border-radius: 11px;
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

.stat-icon.yellow {
    background: #fff5df;
    color: #c18a2d;
}

.stat-icon.green {
    background: #e8f7ee;
    color: #228657;
}

.stat-icon.red {
    background: #fceced;
    color: #c24a4a;
}

.stat-icon.blue {
    background: #e9f0f9;
    color: #375b8b;
}

.stat-card p {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.6;
    min-height: 34px;
}

.stat-card h2 {
    color: var(--navy);
    font-size: 23px;
    font-weight: 800;
    margin-top: 8px;
    overflow-wrap: anywhere;
}

.stat-card h2.nominal {
    font-size: 18px;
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
   SEARCH & FILTER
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
}

.search-form select {
    min-height: 42px;
    padding: 10px 13px;
    border: 1px solid #e1e7ee;
    border-radius: 8px;
    font-size: 12px;
    color: var(--text);
    background: white;
    outline: none;
    cursor: pointer;
}

.search-wrap input:focus,
.search-form select:focus {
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

.btn-green {
    background: #e2f5e9;
    color: #187a47;
}

.btn-green:hover {
    background: #c8ead5;
}

.btn-red {
    background: #fce8e8;
    color: #b83d3d;
}

.btn-red:hover {
    background: #f8d4d4;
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

.order-code {
    color: var(--navy);
    font-weight: 700;
    white-space: nowrap;
}

.customer-cell {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 140px;
}

.customer-avatar {
    width: 34px;
    height: 34px;
    background: #edf1f7;
    color: #415a77;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 700;
    flex-shrink: 0;
}

.customer-name {
    font-weight: 600;
    color: var(--navy);
}

.method-label {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    white-space: nowrap;
    color: #52637a;
}

.method-label i {
    color: #8190a3;
    font-size: 15px;
}

.price-text {
    color: var(--navy);
    font-weight: 700;
    white-space: nowrap;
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
    font-size: 28px;
    margin-bottom: 12px;
    color: #b8c0cb;
}

/* ==========================================
   STATUS BADGE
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

.badge::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

.badge.success {
    background: #e8f7ee;
    color: #198754;
}

.badge.warning {
    background: #fff4dc;
    color: #b7791f;
}

.badge.danger {
    background: #fceced;
    color: #c24a4a;
}

.badge.info {
    background: #e9f0f9;
    color: #416caa;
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

.alert-success {
    background: #e8f7ee;
    border: 1px solid #ccebd8;
    color: #187a47;
}

.alert-danger {
    background: #fceced;
    border: 1px solid #f4d2d5;
    color: #ba4343;
}

/* ==========================================
   DETAIL PEMBAYARAN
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
    margin-bottom: 25px;
}

.detail-item {
    padding: 17px;
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 9px;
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

.detail-item .badge {
    margin-top: 3px;
}

.action-panel {
    background: #fbfcfe;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 20px;
    margin-top: 15px;
}

.action-panel h4 {
    color: var(--navy);
    font-size: 14px;
    margin-bottom: 10px;
}

.action-panel p {
    color: #667085;
    font-size: 12px;
    line-height: 1.8;
    margin-bottom: 17px;
}

.action-group {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.action-group form {
    display: inline-block;
}

.cod-check {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    margin-bottom: 15px;
    color: #52637a;
    font-size: 12px;
    line-height: 1.7;
    cursor: pointer;
}

.cod-check input {
    margin-top: 3px;
    accent-color: var(--gold);
}

.detail-footer {
    margin-top: 22px;
}

.table-footer {
    margin-top: 18px;
    color: var(--muted);
    font-size: 11px;
}

/* ==========================================
   RESPONSIVE
========================================== */

@media (max-width: 1500px) {
    .stats-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 1100px) {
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

    .search-form select {
        flex: 1;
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

    .action-group {
        align-items: stretch;
        flex-direction: column;
    }

    .action-group form,
    .action-group button {
        width: 100%;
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

        <a href="pembayaran.php" class="active">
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
            <h3>Manajemen Pembayaran</h3>
            <p>Monitoring dan Verifikasi Transaksi</p>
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

            <h1>Pembayaran Pelanggan</h1>

            <p>
                Pantau transaksi, verifikasi pembayaran,
                dan kelola status pembayaran pelanggan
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

        <?php if ($errorDatabase !== ''): ?>

            <div class="alert alert-danger">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span><?= aman($errorDatabase); ?></span>

            </div>

        <?php endif; ?>

        <!-- ==========================================
             STATISTIK PEMBAYARAN
        ========================================== -->

        <section class="stats-grid">

            <!-- TOTAL PEMBAYARAN -->

            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-icon gold">
                        <i class="bi bi-credit-card-2-front"></i>
                    </div>

                </div>

                <p>Total Pembayaran</p>

                <h2>
                    <?= number_format(
                        (int)$statistik['total'],
                        0,
                        ',',
                        '.'
                    ); ?>
                </h2>

            </div>

            <!-- MENUNGGU -->

            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-icon yellow">
                        <i class="bi bi-hourglass-split"></i>
                    </div>

                </div>

                <p>Menunggu Pembayaran</p>

                <h2>
                    <?= number_format(
                        (int)$statistik['pending'],
                        0,
                        ',',
                        '.'
                    ); ?>
                </h2>

            </div>

            <!-- BERHASIL -->

            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-icon green">
                        <i class="bi bi-check-circle"></i>
                    </div>

                </div>

                <p>Pembayaran Berhasil</p>

                <h2>
                    <?= number_format(
                        (int)$statistik['paid'],
                        0,
                        ',',
                        '.'
                    ); ?>
                </h2>

            </div>

            <!-- GAGAL -->

            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-icon red">
                        <i class="bi bi-x-circle"></i>
                    </div>

                </div>

                <p>Pembayaran Gagal</p>

                <h2>
                    <?= number_format(
                        (int)$statistik['failed'],
                        0,
                        ',',
                        '.'
                    ); ?>
                </h2>

            </div>

            <!-- TOTAL NOMINAL -->

            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-icon blue">
                        <i class="bi bi-cash-stack"></i>
                    </div>

                </div>

                <p>Total Pembayaran Berhasil</p>

                <h2 class="nominal">
                    <?= rupiah($statistik['nominal']); ?>
                </h2>

            </div>

        </section>

        <!-- ==========================================
             DAFTAR PEMBAYARAN
        ========================================== -->

        <section class="box">

            <div class="box-heading">

                <div class="box-heading-left">

                    <i class="bi bi-receipt"></i>

                    <h3>Daftar Pembayaran</h3>

                </div>

                <span class="result-count">
                    <?= count($daftarPembayaran); ?> transaksi ditampilkan
                </span>

            </div>

            <!-- SEARCH -->

            <form method="GET" class="search-form">

                <div class="search-wrap">

                    <i class="bi bi-search"></i>

                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari kode pesanan, pelanggan, atau ID pembayaran..."
                        value="<?= aman($cari); ?>"
                        autocomplete="off"
                    >

                </div>

                <select name="filter">

                    <option value="">Semua Status</option>

                    <option
                        value="pending"
                        <?= $filter === 'pending' ? 'selected' : ''; ?>
                    >
                        Menunggu
                    </option>

                    <option
                        value="paid"
                        <?= $filter === 'paid' ? 'selected' : ''; ?>
                    >
                        Berhasil
                    </option>

                    <option
                        value="failed"
                        <?= $filter === 'failed' ? 'selected' : ''; ?>
                    >
                        Gagal
                    </option>

                    <option
                        value="refunded"
                        <?= $filter === 'refunded' ? 'selected' : ''; ?>
                    >
                        Dikembalikan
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

            <!-- TABLE -->

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>No</th>
                            <th>Kode Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Metode</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (count($daftarPembayaran) > 0): ?>

                        <?php
                        $no = 1;

                        foreach ($daftarPembayaran as $bayar):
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
                                            $bayar['order_code'] ?: '-'
                                        ); ?>
                                    </span>

                                </td>

                                <!-- PELANGGAN -->

                                <td>

                                    <div class="customer-cell">

                                        <div class="customer-avatar">

                                            <?= aman(
                                                strtoupper(
                                                    substr(
                                                        trim(
                                                            $bayar['nama_pelanggan']
                                                            ?: 'P'
                                                        ),
                                                        0,
                                                        1
                                                    )
                                                )
                                            ); ?>

                                        </div>

                                        <span class="customer-name">

                                            <?= aman(
                                                $bayar['nama_pelanggan']
                                                ?: '-'
                                            ); ?>

                                        </span>

                                    </div>

                                </td>

                                <!-- METODE -->

                                <td>

                                    <span class="method-label">

                                        <?php
                                        $ikonMetode = 'bi-credit-card';

                                        if ($bayar['method'] === 'COD') {
                                            $ikonMetode = 'bi-cash-coin';
                                        } elseif (
                                            $bayar['method'] === 'bank_transfer'
                                        ) {
                                            $ikonMetode = 'bi-bank';
                                        } elseif (
                                            $bayar['method'] === 'e_wallet'
                                        ) {
                                            $ikonMetode = 'bi-wallet2';
                                        }
                                        ?>

                                        <i class="bi <?= $ikonMetode; ?>"></i>

                                        <?= aman(
                                            namaMetode($bayar['method'])
                                        ); ?>

                                    </span>

                                </td>

                                <!-- NOMINAL -->

                                <td>

                                    <span class="price-text">

                                        <?= rupiah($bayar['amount']); ?>

                                    </span>

                                </td>

                                <!-- STATUS -->

                                <td>

                                    <span class="badge <?= warnaStatus(
                                        $bayar['status']
                                    ); ?>">

                                        <?= aman(
                                            namaStatus($bayar['status'])
                                        ); ?>

                                    </span>

                                </td>

                                <!-- TANGGAL -->

                                <td class="date-text">

                                    <?= formatTanggal(
                                        $bayar['created_at']
                                    ); ?>

                                </td>

                                <!-- AKSI -->

                                <td>

                                    <a
                                        href="pembayaran.php?<?= http_build_query([
                                            'cari' => $cari,
                                            'filter' => $filter,
                                            'detail' => (int)$bayar['payment_id']
                                        ]); ?>#detail-pembayaran"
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

                            <td colspan="8" class="empty">

                                <i class="bi bi-receipt"></i>

                                <?php if ($cari !== '' || $filter !== ''): ?>

                                    Tidak ada pembayaran yang sesuai
                                    dengan pencarian atau filter.

                                <?php else: ?>

                                    Belum ada data pembayaran.

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="table-footer">
                Menampilkan <?= count($daftarPembayaran); ?> transaksi pembayaran.
            </div>

        </section>

        <!-- ==========================================
             DETAIL PEMBAYARAN
        ========================================== -->

        <?php if (isset($_GET['detail'])): ?>

            <section class="box" id="detail-pembayaran">

                <div class="detail-header">

                    <h3>

                        <i class="bi bi-receipt-cutoff"></i>

                        Detail Pembayaran

                    </h3>

                    <a
                        href="pembayaran.php?<?= http_build_query([
                            'cari' => $cari,
                            'filter' => $filter
                        ]); ?>"
                        class="btn btn-light"
                    >

                        <i class="bi bi-x-lg"></i>
                        Tutup Detail

                    </a>

                </div>

                <?php if ($detail): ?>

                    <!-- DETAIL GRID -->

                    <div class="detail-grid">

                        <div class="detail-item">

                            <small>ID Pembayaran</small>

                            <strong>
                                #<?= (int)$detail['payment_id']; ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Kode Pesanan</small>

                            <strong>
                                <?= aman($detail['order_code'] ?: '-'); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Nama Pelanggan</small>

                            <strong>
                                <?= aman(
                                    $detail['nama_pelanggan'] ?: '-'
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Email Pelanggan</small>

                            <strong>
                                <?= aman(
                                    $detail['email_pelanggan'] ?: '-'
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Nomor HP</small>

                            <strong>
                                <?= aman(
                                    $detail['telepon_pelanggan'] ?: '-'
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Metode Pembayaran</small>

                            <strong>
                                <?= aman(
                                    namaMetode($detail['method'])
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Nominal Pembayaran</small>

                            <strong>
                                <?= rupiah($detail['amount']); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Status Pembayaran</small>

                            <span class="badge <?= warnaStatus(
                                $detail['status']
                            ); ?>">

                                <?= aman(
                                    namaStatus($detail['status'])
                                ); ?>

                            </span>

                        </div>

                        <div class="detail-item">

                            <small>Tanggal Pembayaran</small>

                            <strong>
                                <?= formatTanggal(
                                    $detail['paid_at']
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Tanggal Dibuat</small>

                            <strong>
                                <?= formatTanggal(
                                    $detail['created_at']
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item full">

                            <small>Bukti Pembayaran</small>

                            <strong>

                                <?php if (!empty($detail['payment_proof'])): ?>

                                    <?= aman(
                                        $detail['payment_proof']
                                    ); ?>

                                <?php else: ?>

                                    Belum ada bukti pembayaran.

                                <?php endif; ?>

                            </strong>

                        </div>

                    </div>

                    <!-- ==================================
                         KONFIRMASI PEMBAYARAN
                    ================================== -->

                    <?php if (
                        $detail['status'] === 'pending' &&
                        $detail['order_status'] !== 'cancelled'
                    ): ?>

                        <div class="action-panel">

                            <h4>
                                Verifikasi Pembayaran
                            </h4>

                            <p>
                                Pastikan pembayaran sudah diverifikasi
                                sebelum mengubah status transaksi.
                                Untuk pembayaran COD, konfirmasi hanya
                                setelah uang benar-benar diterima.
                            </p>

                            <div class="action-group">

                                <!-- KONFIRMASI BERHASIL -->

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Pastikan pembayaran benar-benar sudah diterima. Konfirmasi pembayaran ini?');"
                                >

                                    <input
                                        type="hidden"
                                        name="payment_id"
                                        value="<?= (int)$detail['payment_id']; ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="aksi"
                                        value="paid"
                                    >

                                    <?php if ($detail['method'] === 'COD'): ?>

                                        <label class="cod-check">

                                            <input
                                                type="checkbox"
                                                name="cod_diterima"
                                                value="1"
                                                required
                                            >

                                            <span>
                                                Saya memastikan uang pembayaran
                                                COD sudah diterima.
                                            </span>

                                        </label>

                                    <?php endif; ?>

                                    <button
                                        type="submit"
                                        class="btn btn-green"
                                    >

                                        <i class="bi bi-check-circle"></i>

                                        Konfirmasi Pembayaran

                                    </button>

                                </form>

                                <!-- TANDAI GAGAL -->

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Tandai pembayaran ini sebagai gagal?');"
                                >

                                    <input
                                        type="hidden"
                                        name="payment_id"
                                        value="<?= (int)$detail['payment_id']; ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="aksi"
                                        value="failed"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-red"
                                    >

                                        <i class="bi bi-x-circle"></i>

                                        Tandai Gagal

                                    </button>

                                </form>

                            </div>

                        </div>

                    <?php endif; ?>

                <?php else: ?>

                    <div class="empty">

                        <i class="bi bi-exclamation-circle"></i>

                        Data pembayaran tidak ditemukan.

                    </div>

                <?php endif; ?>

                <div class="detail-footer">

                    <a
                        href="pembayaran.php?<?= http_build_query([
                            'cari' => $cari,
                            'filter' => $filter
                        ]); ?>"
                        class="btn btn-gold"
                    >

                        <i class="bi bi-arrow-left"></i>

                        Kembali ke Daftar Pembayaran

                    </a>

                </div>

            </section>

        <?php endif; ?>

    </main>

</div>

<script src="sidebar_state.js"></script>

</body>
</html>