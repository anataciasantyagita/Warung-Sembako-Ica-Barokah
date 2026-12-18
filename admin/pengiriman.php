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
require_once __DIR__ . "/../config/jarak_pengiriman.php";

// ==========================================
// RESET FILTER
// ==========================================
if (isset($_GET['reset_filter'])) {

    // Buang semua parameter filter sebelum memuat ulang halaman.
    $_GET = [];

    $halamanReset = $_SERVER['PHP_SELF'] ?? 'pengiriman.php';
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

function tanggal($nilai) {
    if (empty($nilai)) {
        return "-";
    }

    $waktu = strtotime($nilai);

    return $waktu ? date("d/m/Y H:i", $waktu) : "-";
}

function namaStatus($status) {
    $daftar = [
        'pending' => 'Menunggu',
        'processing' => 'Diproses',
        'shipped' => 'Dikirim',
        'delivered' => 'Diterima',
        'cancelled' => 'Dibatalkan',
        'canceled' => 'Dibatalkan'
    ];

    return $daftar[$status] ?? ucfirst((string)$status);
}

function kelasStatus($status) {
    switch ($status) {
        case 'delivered':
            return 'success';

        case 'shipped':
            return 'info';

        case 'processing':
            return 'warning';

        case 'cancelled':
        case 'canceled':
            return 'danger';

        default:
            return 'neutral';
    }
}

// ==========================================
// PILIHAN STATUS PENGIRIMAN
// ==========================================
$pilihanStatus = [
    'pending' => 'Menunggu',
    'processing' => 'Diproses',
    'shipped' => 'Dikirim',
    'delivered' => 'Diterima'
];

$urutanStatus = [
    'pending' => 0,
    'processing' => 1,
    'shipped' => 2,
    'delivered' => 3
];

$pesan = '';
$error = '';

// ==========================================
// PROSES UPDATE PENGIRIMAN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $delivery_id = (int)($_POST['delivery_id'] ?? 0);
    $status_baru = trim($_POST['status'] ?? '');
    $nomor_resi = trim($_POST['tracking_number'] ?? '');

    if (
        $delivery_id <= 0 ||
        !array_key_exists($status_baru, $pilihanStatus)
    ) {
        $error = "Data pengiriman tidak valid.";

    } elseif (strlen($nomor_resi) > 50) {

        $error = "Nomor resi maksimal 50 karakter.";

    } else {

        mysqli_begin_transaction($conn);

        try {

            // Kunci data pengiriman agar tidak
            // diperbarui bersamaan.
            $stmt = mysqli_prepare(
                $conn,
                "SELECT
                    d.delivery_id,
                    d.order_id,
                    d.status,
                    d.shipped_at,
                    d.delivered_at,
                    o.order_status
                 FROM deliveries d
                 JOIN orders o ON o.order_id = d.order_id
                 WHERE d.delivery_id = ?
                 FOR UPDATE"
            );

            if (!$stmt) {
                throw new Exception(
                    "Gagal membaca data pengiriman."
                );
            }

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $delivery_id
            );

            mysqli_stmt_execute($stmt);

            $hasil = mysqli_stmt_get_result($stmt);
            $data_lama = mysqli_fetch_assoc($hasil);

            mysqli_stmt_close($stmt);

            if (!$data_lama) {
                throw new Exception(
                    "Data pengiriman tidak ditemukan."
                );
            }

            if ($data_lama['order_status'] === 'cancelled') {
                throw new Exception(
                    "Pesanan ini sudah dibatalkan dan tidak dapat diproses."
                );
            }

            $status_lama = $data_lama['status'];

            if (!isset($urutanStatus[$status_lama])) {
                throw new Exception(
                    "Status pengiriman sebelumnya tidak dapat diproses."
                );
            }

            // Status tidak boleh mundur.
            if (
                $urutanStatus[$status_baru] <
                $urutanStatus[$status_lama]
            ) {
                throw new Exception(
                    "Status pengiriman tidak boleh kembali ke tahap sebelumnya."
                );
            }

            // Perbarui pengiriman.
            // Tanggal yang sudah tercatat tidak dihapus.
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE deliveries
                 SET
                    status = ?,
                    tracking_number = NULLIF(?, ''),
                    shipped_at = CASE
                        WHEN ? IN ('shipped', 'delivered')
                        THEN COALESCE(shipped_at, NOW())
                        ELSE shipped_at
                    END,
                    delivered_at = CASE
                        WHEN ? = 'delivered'
                        THEN COALESCE(delivered_at, NOW())
                        ELSE delivered_at
                    END
                 WHERE delivery_id = ?"
            );

            if (!$stmt) {
                throw new Exception(
                    "Gagal menyiapkan pembaruan."
                );
            }

            mysqli_stmt_bind_param(
                $stmt,
                "ssssi",
                $status_baru,
                $nomor_resi,
                $status_baru,
                $status_baru,
                $delivery_id
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(
                    "Gagal memperbarui pengiriman."
                );
            }

            mysqli_stmt_close($stmt);

            // Sinkronkan status pengiriman
            // dengan status pesanan.
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE orders
                 SET order_status = ?
                 WHERE order_id = ?"
            );

            if (!$stmt) {
                throw new Exception(
                    "Gagal memperbarui status pesanan."
                );
            }

            mysqli_stmt_bind_param(
                $stmt,
                "si",
                $status_baru,
                $data_lama['order_id']
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(
                    "Gagal memperbarui pesanan."
                );
            }

            mysqli_stmt_close($stmt);

            mysqli_commit($conn);

            header(
                "Location: pengiriman.php?status=berhasil"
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
if (
    isset($_GET['status']) &&
    $_GET['status'] === 'berhasil'
) {
    $pesan = "Data pengiriman berhasil diperbarui.";
}

// ==========================================
// STATISTIK PENGIRIMAN
// ==========================================
$statistik = [
    'total' => 0,
    'pending' => 0,
    'processing' => 0,
    'shipped' => 0,
    'delivered' => 0
];

$queryStatistik = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'pending'), 0) AS pending,
        COALESCE(SUM(status = 'processing'), 0) AS processing,
        COALESCE(SUM(status = 'shipped'), 0) AS shipped,
        COALESCE(SUM(status = 'delivered'), 0) AS delivered
     FROM deliveries"
);

if ($queryStatistik) {

    $dataStatistik = mysqli_fetch_assoc($queryStatistik);

    if ($dataStatistik) {
        $statistik = $dataStatistik;
    }
}

// ==========================================
// PENCARIAN DAN FILTER
// ==========================================
$cari = trim($_GET['cari'] ?? '');
$filter = trim($_GET['filter'] ?? '');

$statusFilter = [
    'pending',
    'processing',
    'shipped',
    'delivered'
];

if (!in_array($filter, $statusFilter, true)) {
    $filter = '';
}

$sql = "
    SELECT
        d.delivery_id,
        d.order_id,
        d.shipping_method_id,
        d.recipient_name,
        d.recipient_phone,
        d.delivery_address,
        d.distance_km,
        d.shipping_cost,
        d.tracking_number,
        d.status,
        d.shipped_at,
        d.delivered_at,
        o.order_code,
        o.ordered_at,
        u.name AS nama_pelanggan
    FROM deliveries d
    LEFT JOIN orders o
        ON d.order_id = o.order_id
    LEFT JOIN users u
        ON o.user_id = u.user_id
    WHERE 1 = 1
";

if ($cari !== '') {

    $cariAman = mysqli_real_escape_string(
        $conn,
        $cari
    );

    $sql .= "
        AND (
            o.order_code LIKE '%$cariAman%'
            OR d.recipient_name LIKE '%$cariAman%'
            OR d.tracking_number LIKE '%$cariAman%'
            OR d.recipient_phone LIKE '%$cariAman%'
        )
    ";
}

if ($filter !== '') {

    $filterAman = mysqli_real_escape_string(
        $conn,
        $filter
    );

    $sql .= " AND d.status = '$filterAman'";
}

$sql .= " ORDER BY d.delivery_id DESC";

$hasilPengiriman = mysqli_query($conn, $sql);

$daftarPengiriman = [];
$errorDatabase = '';

if ($hasilPengiriman) {

    while (
        $row = mysqli_fetch_assoc($hasilPengiriman)
    ) {
        $daftarPengiriman[] = $row;
    }

} else {

    $errorDatabase =
        "Gagal mengambil daftar pengiriman.";

}

// ==========================================
// DETAIL PENGIRIMAN
// ==========================================
$detail = null;

if (isset($_GET['detail'])) {

    $id_detail = (int)$_GET['detail'];

    if ($id_detail > 0) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT
                d.*,
                o.order_code,
                o.order_status,
                o.ordered_at,
                u.name AS nama_pelanggan,
                u.email AS email_pelanggan
             FROM deliveries d
             LEFT JOIN orders o
                ON d.order_id = o.order_id
             LEFT JOIN users u
                ON o.user_id = u.user_id
             WHERE d.delivery_id = ?"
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
                $detail = mysqli_fetch_assoc($hasil);
            }

            mysqli_stmt_close($stmt);
        }

        /*
         * Hitung ulang hanya bila jarak memang belum tersedia.
         * Jarak 0 adalah hasil sah ketika alamat pelanggan berada tepat
         * di lokasi toko, jadi jangan dianggap sebagai koordinat gagal.
         */
        if (
            $detail &&
            $detail['order_status'] !== 'cancelled' &&
            !jarakNilaiTersedia($detail['distance_km'])
        ) {
            $jarakBaru = jarakHitungDanSimpan(
                $conn,
                (int) $detail['delivery_id'],
                (string) $detail['delivery_address']
            );

            if ($jarakBaru !== null) {
                $detail['distance_km'] = $jarakBaru['jarak'];
                $detail['shipping_cost'] = $jarakBaru['ongkir'];
            } else {
                $detail['distance_km'] = null;
            }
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

<title>Manajemen Pengiriman | Ica Barokah</title>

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

.stat-icon.blue {
    background: #e9f0f9;
    color: #375b8b;
}

.stat-icon.purple {
    background: #f0eafa;
    color: #8056ae;
}

.stat-icon.green {
    background: #e8f7ee;
    color: #228657;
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
   SEARCH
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

.recipient-cell {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 140px;
}

.recipient-avatar {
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

.recipient-name {
    color: var(--navy);
    font-weight: 600;
}

.price-text {
    color: var(--navy);
    font-weight: 700;
    white-space: nowrap;
}

.tracking-text {
    color: #52637a;
    font-size: 11px;
    white-space: nowrap;
}

.tracking-empty {
    color: #a0aab7;
    font-size: 11px;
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

.badge.info {
    background: #e9f0f9;
    color: #416caa;
}

.badge.neutral {
    background: #edf0f4;
    color: #667085;
}

.badge.danger {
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
   DETAIL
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

/* ==========================================
   FORM UPDATE
========================================== */

.update-panel {
    background: #fbfcfe;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 22px;
    margin-top: 12px;
}

.update-panel h4 {
    color: var(--navy);
    font-size: 15px;
    font-weight: 700;
    margin-bottom: 8px;
}

.update-panel > p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.8;
    margin-bottom: 22px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    color: #344054;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 9px;
}

.form-group input,
.form-group select {
    width: 100%;
    min-height: 44px;
    padding: 11px 13px;
    border: 1px solid #dfe6ed;
    border-radius: 8px;
    font-size: 12px;
    color: var(--text);
    background: white;
    outline: none;
}

.form-group input:focus,
.form-group select:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(200,164,77,0.1);
}

.form-group small {
    display: block;
    margin-top: 8px;
    color: var(--muted);
    font-size: 11px;
    line-height: 1.7;
}

.form-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 5px;
}

.completed-notice {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    padding: 16px;
    background: #e8f7ee;
    border: 1px solid #ccebd8;
    border-radius: 9px;
    color: #187a47;
    font-size: 12px;
    line-height: 1.8;
}

.completed-notice i {
    font-size: 18px;
    flex-shrink: 0;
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

    .detail-grid,
    .form-grid {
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

    .form-actions {
        flex-direction: column;
    }

    .form-actions .btn {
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

        <a href="pembayaran.php">
            <i class="bi bi-credit-card"></i>
            <span>Pembayaran</span>
        </a>

        <a href="pengiriman.php" class="active">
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
            <h3>Manajemen Pengiriman</h3>
            <p>Monitoring dan Status Pengiriman Pesanan</p>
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

            <h1>Pengiriman Pesanan</h1>

            <p>
                Pantau proses pengiriman, perbarui status pesanan,
                dan kelola nomor resi pelanggan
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
             STATISTIK
        ========================================== -->

        <section class="stats-grid">

            <!-- TOTAL -->

            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-icon gold">
                        <i class="bi bi-box-seam"></i>
                    </div>

                </div>

                <p>Total Pengiriman</p>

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

                <p>Menunggu Pengiriman</p>

                <h2>
                    <?= number_format(
                        (int)$statistik['pending'],
                        0,
                        ',',
                        '.'
                    ); ?>
                </h2>

            </div>

            <!-- DIPROSES -->

            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-icon blue">
                        <i class="bi bi-clipboard-check"></i>
                    </div>

                </div>

                <p>Sedang Diproses</p>

                <h2>
                    <?= number_format(
                        (int)$statistik['processing'],
                        0,
                        ',',
                        '.'
                    ); ?>
                </h2>

            </div>

            <!-- DIKIRIM -->

            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-icon purple">
                        <i class="bi bi-truck"></i>
                    </div>

                </div>

                <p>Sedang Dikirim</p>

                <h2>
                    <?= number_format(
                        (int)$statistik['shipped'],
                        0,
                        ',',
                        '.'
                    ); ?>
                </h2>

            </div>

            <!-- DITERIMA -->

            <div class="stat-card">

                <div class="stat-top">

                    <div class="stat-icon green">
                        <i class="bi bi-check-circle"></i>
                    </div>

                </div>

                <p>Sudah Diterima</p>

                <h2>
                    <?= number_format(
                        (int)$statistik['delivered'],
                        0,
                        ',',
                        '.'
                    ); ?>
                </h2>

            </div>

        </section>

        <!-- ==========================================
             DAFTAR PENGIRIMAN
        ========================================== -->

        <section class="box">

            <div class="box-heading">

                <div class="box-heading-left">

                    <i class="bi bi-truck"></i>

                    <h3>Daftar Pengiriman</h3>

                </div>

                <span class="result-count">

                    <?= count($daftarPengiriman); ?>
                    pengiriman ditampilkan

                </span>

            </div>

            <!-- PENCARIAN -->

            <form method="GET" class="search-form">

                <div class="search-wrap">

                    <i class="bi bi-search"></i>

                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari kode pesanan, penerima, telepon, atau nomor resi..."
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
                        value="processing"
                        <?= $filter === 'processing' ? 'selected' : ''; ?>
                    >
                        Diproses
                    </option>

                    <option
                        value="shipped"
                        <?= $filter === 'shipped' ? 'selected' : ''; ?>
                    >
                        Dikirim
                    </option>

                    <option
                        value="delivered"
                        <?= $filter === 'delivered' ? 'selected' : ''; ?>
                    >
                        Diterima
                    </option>

                </select>

                <button
                    type="submit"
                    class="btn btn-gold"
                >

                    <i class="bi bi-search"></i>
                    Cari

                </button>

                <button
                    type="submit"
                    name="reset_filter"
                    value="1"
                    formnovalidate
                    class="btn btn-light"
                >

                    <i class="bi bi-arrow-clockwise"></i>
                    Reset

                </button>

            </form>

            <!-- TABEL -->

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>No</th>
                            <th>Kode Pesanan</th>
                            <th>Penerima</th>
                            <th>Telepon</th>
                            <th>Ongkir</th>
                            <th>No. Resi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (count($daftarPengiriman) > 0): ?>

                        <?php
                        $no = 1;

                        foreach ($daftarPengiriman as $kirim):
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
                                            $kirim['order_code'] ?: '-'
                                        ); ?>

                                    </span>

                                </td>

                                <!-- PENERIMA -->

                                <td>

                                    <div class="recipient-cell">

                                        <div class="recipient-avatar">

                                            <?= aman(
                                                strtoupper(
                                                    substr(
                                                        trim(
                                                            $kirim['recipient_name']
                                                            ?: 'P'
                                                        ),
                                                        0,
                                                        1
                                                    )
                                                )
                                            ); ?>

                                        </div>

                                        <span class="recipient-name">

                                            <?= aman(
                                                $kirim['recipient_name']
                                                ?: '-'
                                            ); ?>

                                        </span>

                                    </div>

                                </td>

                                <!-- TELEPON -->

                                <td>

                                    <?= aman(
                                        $kirim['recipient_phone']
                                        ?: '-'
                                    ); ?>

                                </td>

                                <!-- ONGKIR -->

                                <td>

                                    <span class="price-text">

                                        <?= rupiah(
                                            $kirim['shipping_cost']
                                        ); ?>

                                    </span>

                                </td>

                                <!-- NOMOR RESI -->

                                <td>

                                    <?php if (
                                        !empty($kirim['tracking_number'])
                                    ): ?>

                                        <span class="tracking-text">

                                            <?= aman(
                                                $kirim['tracking_number']
                                            ); ?>

                                        </span>

                                    <?php else: ?>

                                        <span class="tracking-empty">
                                            Belum tersedia
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <!-- STATUS -->

                                <td>

                                    <span class="badge <?= kelasStatus(
                                        $kirim['status']
                                    ); ?>">

                                        <?= aman(
                                            namaStatus($kirim['status'])
                                        ); ?>

                                    </span>

                                </td>

                                <!-- AKSI -->

                                <td>

                                    <a
                                        href="pengiriman.php?<?= http_build_query([
                                            'cari' => $cari,
                                            'filter' => $filter,
                                            'detail' => (int)$kirim['delivery_id']
                                        ]); ?>#detail-pengiriman"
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

                            <td
                                colspan="8"
                                class="empty"
                            >

                                <i class="bi bi-truck"></i>

                                <?php if (
                                    $cari !== '' ||
                                    $filter !== ''
                                ): ?>

                                    Tidak ada pengiriman yang
                                    sesuai pencarian atau filter.

                                <?php else: ?>

                                    Belum ada data pengiriman.

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="table-footer">

                Menampilkan
                <?= count($daftarPengiriman); ?>
                data pengiriman.

            </div>

        </section>

        <!-- ==========================================
             DETAIL PENGIRIMAN
        ========================================== -->

        <?php if (isset($_GET['detail'])): ?>

            <section
                class="box"
                id="detail-pengiriman"
            >

                <div class="detail-header">

                    <h3>

                        <i class="bi bi-box-seam"></i>

                        Detail Pengiriman

                    </h3>

                    <a
                        href="pengiriman.php?<?= http_build_query([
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

                            <small>Kode Pesanan</small>

                            <strong>
                                <?= aman(
                                    $detail['order_code'] ?: '-'
                                ); ?>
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

                            <small>Nama Penerima</small>

                            <strong>
                                <?= aman(
                                    $detail['recipient_name'] ?: '-'
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Nomor Telepon</small>

                            <strong>
                                <?= aman(
                                    $detail['recipient_phone'] ?: '-'
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item full">

                            <small>Alamat Pengiriman</small>

                            <strong>
                                <?= aman(
                                    $detail['delivery_address'] ?: '-'
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Jarak Pengiriman</small>

                            <strong>
                                <?= aman(
                                    jarakTampilkan(
                                        $detail['distance_km'],
                                        $detail['delivery_address']
                                    )
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Biaya Pengiriman</small>

                            <strong>
                                <?= rupiah(
                                    $detail['shipping_cost']
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Nomor Resi</small>

                            <strong>
                                <?= aman(
                                    $detail['tracking_number'] ?: '-'
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Status Pengiriman</small>

                            <span class="badge <?= kelasStatus(
                                $detail['status']
                            ); ?>">

                                <?= aman(
                                    namaStatus($detail['status'])
                                ); ?>

                            </span>

                        </div>

                        <div class="detail-item">

                            <small>Tanggal Dikirim</small>

                            <strong>
                                <?= tanggal(
                                    $detail['shipped_at']
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Tanggal Diterima</small>

                            <strong>
                                <?= tanggal(
                                    $detail['delivered_at']
                                ); ?>
                            </strong>

                        </div>

                    </div>

                    <!-- ==================================
                         FORM UPDATE
                    ================================== -->

                    <?php if (
                        $detail['order_status'] !== 'cancelled' &&
                        isset($urutanStatus[$detail['status']]) &&
                        $detail['status'] !== 'delivered'
                    ): ?>

                        <div class="update-panel">

                            <h4>
                                Perbarui Pengiriman
                            </h4>

                            <p>
                                Pilih tahap pengiriman berikutnya
                                dan isi nomor resi jika tersedia.
                                Status pengiriman tidak dapat
                                dikembalikan ke tahap sebelumnya.
                            </p>

                            <form
                                method="POST"
                                onsubmit="return confirm('Simpan perubahan pengiriman ini?');"
                            >

                                <input
                                    type="hidden"
                                    name="delivery_id"
                                    value="<?= (int)$detail['delivery_id']; ?>"
                                >

                                <div class="form-grid">

                                    <!-- STATUS -->

                                    <div class="form-group">

                                        <label for="status">
                                            Status Pengiriman
                                        </label>

                                        <select
                                            id="status"
                                            name="status"
                                            required
                                        >

                                            <?php
                                            foreach (
                                                $pilihanStatus as $value => $label
                                            ):

                                                if (
                                                    $urutanStatus[$value] <
                                                    $urutanStatus[$detail['status']]
                                                ) {
                                                    continue;
                                                }
                                            ?>

                                                <option
                                                    value="<?= aman($value); ?>"
                                                    <?= $detail['status'] === $value
                                                        ? 'selected'
                                                        : ''; ?>
                                                >

                                                    <?= aman($label); ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <small>
                                            Pilih status saat ini
                                            atau tahap selanjutnya.
                                        </small>

                                    </div>

                                    <!-- NOMOR RESI -->

                                    <div class="form-group">

                                        <label for="tracking_number">
                                            Nomor Resi
                                        </label>

                                        <input
                                            type="text"
                                            id="tracking_number"
                                            name="tracking_number"
                                            maxlength="50"
                                            placeholder="Masukkan nomor resi"
                                            value="<?= aman(
                                                $detail['tracking_number'] ?? ''
                                            ); ?>"
                                        >

                                        <small>
                                            Maksimal 50 karakter.
                                            Kosongkan jika belum tersedia.
                                        </small>

                                    </div>

                                </div>

                                <div class="form-actions">

                                    <button
                                        type="submit"
                                        class="btn btn-gold"
                                    >

                                        <i class="bi bi-floppy"></i>

                                        Simpan Perubahan

                                    </button>

                                    <button
                                        type="reset"
                                        class="btn btn-light"
                                    >

                                        <i class="bi bi-arrow-clockwise"></i>

                                        Reset

                                    </button>

                                    <a
                                        href="pengiriman.php?<?= http_build_query([
                                            'cari' => $cari,
                                            'filter' => $filter
                                        ]); ?>"
                                        class="btn btn-light"
                                    >

                                        <i class="bi bi-arrow-left"></i>

                                        Kembali

                                    </a>

                                </div>

                            </form>

                        </div>

                    <?php elseif (
                        $detail['status'] === 'delivered'
                    ): ?>

                        <div class="completed-notice">

                            <i class="bi bi-check-circle-fill"></i>

                            <span>
                                Pengiriman ini sudah berstatus
                                <strong>Diterima</strong>.
                                Proses pengiriman telah selesai
                                sehingga status tidak dapat
                                diubah ke tahap sebelumnya.
                            </span>

                        </div>

                    <?php else: ?>

                        <div class="alert alert-danger">

                            <i class="bi bi-exclamation-circle-fill"></i>

                            <span>
                                Status pengiriman ini tidak
                                dapat diperbarui melalui formulir.
                            </span>

                        </div>

                    <?php endif; ?>

                <?php else: ?>

                    <div class="empty">

                        <i class="bi bi-exclamation-circle"></i>

                        Data pengiriman tidak ditemukan.

                    </div>

                <?php endif; ?>

                <div class="detail-footer">

                    <a
                        href="pengiriman.php?<?= http_build_query([
                            'cari' => $cari,
                            'filter' => $filter
                        ]); ?>"
                        class="btn btn-gold"
                    >

                        <i class="bi bi-arrow-left"></i>

                        Kembali ke Daftar Pengiriman

                    </a>

                </div>

            </section>

        <?php endif; ?>

    </main>

</div>

<script src="sidebar_state.js"></script>

</body>
</html>