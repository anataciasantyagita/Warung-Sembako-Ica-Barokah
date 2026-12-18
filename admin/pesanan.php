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

    $halamanReset = $_SERVER['PHP_SELF'] ?? 'pesanan.php';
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

function namaStatus($status) {

    $daftar = [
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

    return $daftar[$status]
        ?? ucwords(str_replace('_', ' ', $status));
}

function kelasStatus($status) {

    $hijau = [
        'completed',
        'delivered',
        'paid',
        'success'
    ];

    $kuning = [
        'pending',
        'unpaid',
        'waiting'
    ];

    $biru = [
        'confirmed',
        'processing',
        'shipped'
    ];

    $merah = [
        'cancelled',
        'canceled',
        'failed'
    ];

    if (in_array($status, $hijau, true)) {
        return 'badge-green';
    }

    if (in_array($status, $kuning, true)) {
        return 'badge-yellow';
    }

    if (in_array($status, $biru, true)) {
        return 'badge-blue';
    }

    if (in_array($status, $merah, true)) {
        return 'badge-red';
    }

    return 'badge-gray';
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

// ==========================================
// MEMBACA ENUM DATABASE
// ==========================================
function pilihanEnum($conn, $tabel, $kolom) {

    $pilihan = [];

    $sql = "SHOW COLUMNS FROM `$tabel` LIKE '$kolom'";

    $hasil = mysqli_query($conn, $sql);

    if ($hasil && $row = mysqli_fetch_assoc($hasil)) {

        $tipe = $row['Type'];

        if (preg_match('/^enum\((.*)\)$/i', $tipe, $cocok)) {

            preg_match_all(
                "/'((?:[^'\\\\]|\\\\.)*)'/",
                $cocok[1],
                $nilai
            );

            foreach ($nilai[1] as $status) {
                $pilihan[] = stripcslashes($status);
            }
        }
    }

    return $pilihan;
}

// ==========================================
// PILIHAN STATUS
// ==========================================
$status_pesanan = pilihanEnum(
    $conn,
    'orders',
    'order_status'
);

$status_pembayaran = pilihanEnum(
    $conn,
    'orders',
    'payment_status'
);

// ==========================================
// NOTIFIKASI
// ==========================================
$pesan = '';
$tipe_pesan = '';

// ==========================================
// UPDATE STATUS PESANAN
// ==========================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['ubah_status'])
) {

    $id = (int)($_POST['order_id'] ?? 0);

    $status_baru = trim(
        $_POST['order_status'] ?? ''
    );

    if (
        $id <= 0 ||
        !in_array($status_baru, $status_pesanan, true)
    ) {

        $pesan = 'Status pesanan tidak valid.';
        $tipe_pesan = 'error';

    } else {

        $stmt_cek = mysqli_prepare(
            $conn,
            "SELECT order_status
             FROM orders
             WHERE order_id = ?
             LIMIT 1"
        );

        if ($stmt_cek) {
            mysqli_stmt_bind_param($stmt_cek, "i", $id);
            mysqli_stmt_execute($stmt_cek);

            $hasil_cek = mysqli_stmt_get_result($stmt_cek);
            $order_cek = mysqli_fetch_assoc($hasil_cek);
            mysqli_stmt_close($stmt_cek);

            if ($order_cek && $order_cek['order_status'] === 'cancelled') {
                $pesan = 'Pesanan sudah dibatalkan dan tidak dapat diproses.';
                $tipe_pesan = 'error';
            }
        }

        if ($tipe_pesan !== 'error') {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE orders
             SET order_status = ?
             WHERE order_id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "si",
                $status_baru,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                // ------------------------------------------
                // Sinkronisasi status & waktu pengiriman.
                // Tujuannya agar timeline pelanggan memiliki
                // waktu untuk tahap "Dikirim" dan "Diterima".
                // ------------------------------------------
                $status_pengiriman = null;

                if (in_array($status_baru, ['confirmed', 'processing'], true)) {
                    $status_pengiriman = 'processing';
                } elseif ($status_baru === 'shipped') {
                    $status_pengiriman = 'shipped';
                } elseif (in_array($status_baru, ['completed', 'delivered'], true)) {
                    $status_pengiriman = 'delivered';
                }

                if ($status_pengiriman !== null) {

                    $stmt_kirim = mysqli_prepare(
                        $conn,
                        "UPDATE deliveries
                         SET status = ?,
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
                         WHERE order_id = ?"
                    );

                    if ($stmt_kirim) {

                        mysqli_stmt_bind_param(
                            $stmt_kirim,
                            "sssi",
                            $status_pengiriman,
                            $status_pengiriman,
                            $status_pengiriman,
                            $id
                        );

                        mysqli_stmt_execute($stmt_kirim);

                        mysqli_stmt_close($stmt_kirim);
                    }
                }

                header(
                    "Location: pesanan.php?pesan=status"
                );
                exit;

            } else {

                $pesan = 'Gagal memperbarui status pesanan.';
                $tipe_pesan = 'error';
            }

            mysqli_stmt_close($stmt);

        } else {

            $pesan = 'Gagal menyiapkan perubahan status.';
            $tipe_pesan = 'error';
        }

        }
    }
}

// ==========================================
// UPDATE STATUS PEMBAYARAN
// ==========================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['ubah_pembayaran'])
) {

    $id = (int)($_POST['order_id'] ?? 0);

    $status_baru = trim(
        $_POST['payment_status'] ?? ''
    );

    if (
        $id <= 0 ||
        !in_array($status_baru, $status_pembayaran, true)
    ) {

        $pesan = 'Status pembayaran tidak valid.';
        $tipe_pesan = 'error';

    } else {

        $stmt_cek = mysqli_prepare(
            $conn,
            "SELECT order_status
             FROM orders
             WHERE order_id = ?
             LIMIT 1"
        );

        if ($stmt_cek) {
            mysqli_stmt_bind_param($stmt_cek, "i", $id);
            mysqli_stmt_execute($stmt_cek);

            $hasil_cek = mysqli_stmt_get_result($stmt_cek);
            $order_cek = mysqli_fetch_assoc($hasil_cek);
            mysqli_stmt_close($stmt_cek);

            if ($order_cek && $order_cek['order_status'] === 'cancelled') {
                $pesan = 'Pesanan sudah dibatalkan dan tidak dapat diproses.';
                $tipe_pesan = 'error';
            }
        }

        if ($tipe_pesan !== 'error') {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE orders
             SET payment_status = ?
             WHERE order_id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "si",
                $status_baru,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                // ------------------------------------------
                // Sinkronisasi status & waktu pembayaran.
                // Tujuannya agar timeline pelanggan memiliki
                // waktu untuk tahap "Pembayaran diverifikasi".
                // ------------------------------------------
                $status_bayar = null;

                if ($status_baru === 'paid') {
                    $status_bayar = 'paid';
                } elseif ($status_baru === 'failed') {
                    $status_bayar = 'failed';
                } elseif ($status_baru === 'refunded') {
                    $status_bayar = 'refunded';
                }

                if ($status_bayar !== null) {

                    $stmt_bayar = mysqli_prepare(
                        $conn,
                        "UPDATE payments
                         SET status = ?,
                             paid_at = CASE
                                 WHEN ? = 'paid'
                                 THEN COALESCE(paid_at, NOW())
                                 ELSE paid_at
                             END
                         WHERE order_id = ?"
                    );

                    if ($stmt_bayar) {

                        mysqli_stmt_bind_param(
                            $stmt_bayar,
                            "ssi",
                            $status_bayar,
                            $status_bayar,
                            $id
                        );

                        mysqli_stmt_execute($stmt_bayar);

                        mysqli_stmt_close($stmt_bayar);
                    }
                }

                header(
                    "Location: pesanan.php?pesan=pembayaran"
                );
                exit;

            } else {

                $pesan = 'Gagal memperbarui status pembayaran.';
                $tipe_pesan = 'error';
            }

            mysqli_stmt_close($stmt);

        } else {

            $pesan = 'Gagal menyiapkan perubahan pembayaran.';
            $tipe_pesan = 'error';
        }

        }
    }
}

// ==========================================
// PESAN BERHASIL
// ==========================================
if (isset($_GET['pesan'])) {

    if ($_GET['pesan'] === 'status') {

        $pesan = 'Status pesanan berhasil diperbarui!';
        $tipe_pesan = 'success';
    }

    if ($_GET['pesan'] === 'pembayaran') {

        $pesan = 'Status pembayaran berhasil diperbarui!';
        $tipe_pesan = 'success';
    }
}

// ==========================================
// STATISTIK PESANAN
// ==========================================
$total_pesanan = 0;
$total_menunggu = 0;
$total_selesai = 0;
$total_nilai_selesai = 0;

$query_statistik = mysqli_query(
    $conn,
    "SELECT
        order_status,
        total_amount
     FROM orders"
);

if ($query_statistik) {

    while ($row = mysqli_fetch_assoc($query_statistik)) {

        $total_pesanan++;

        if ($row['order_status'] === 'pending') {
            $total_menunggu++;
        }

        if (
            in_array(
                $row['order_status'],
                ['completed', 'delivered'],
                true
            )
        ) {

            $total_selesai++;

            $total_nilai_selesai +=
                (float)$row['total_amount'];
        }
    }
}

// ==========================================
// AMBIL SEMUA PESANAN
// ==========================================
$pesanan = [];

$query_pesanan = mysqli_query(
    $conn,
    "SELECT
        o.order_id,
        o.order_code,
        o.user_id,
        o.shipping_cost,
        o.total_amount,
        o.payment_method,
        o.payment_status,
        o.order_status,
        o.ordered_at,
        u.name AS nama_pelanggan
     FROM orders o
     LEFT JOIN users u
        ON o.user_id = u.user_id
     ORDER BY
        o.ordered_at DESC,
        o.order_id DESC"
);

if ($query_pesanan) {

    while ($row = mysqli_fetch_assoc($query_pesanan)) {
        $pesanan[] = $row;
    }

} else {

    $pesan = 'Gagal membaca pesanan: ' .
        mysqli_error($conn);

    $tipe_pesan = 'error';
}

// ==========================================
// PENCARIAN DAN FILTER
// ==========================================
$cari = trim($_GET['cari'] ?? '');

$filter_status = trim(
    $_GET['status'] ?? ''
);

$pesanan_tampil = [];

foreach ($pesanan as $row) {

    $cocok_cari =
        $cari === '' ||
        stripos(
            (string)$row['order_code'],
            $cari
        ) !== false ||
        stripos(
            (string)$row['nama_pelanggan'],
            $cari
        ) !== false ||
        stripos(
            (string)$row['order_id'],
            $cari
        ) !== false;

    $cocok_status =
        $filter_status === '' ||
        $row['order_status'] === $filter_status;

    if ($cocok_cari && $cocok_status) {
        $pesanan_tampil[] = $row;
    }
}

// ==========================================
// DETAIL PESANAN
// ==========================================
$detail_pesanan = [];

$pesanan_dipilih = null;

if (
    isset($_GET['detail']) &&
    ctype_digit((string)$_GET['detail'])
) {

    $detail_id = (int)$_GET['detail'];

    foreach ($pesanan as $row) {

        if (
            (int)$row['order_id'] === $detail_id
        ) {

            $pesanan_dipilih = $row;
            break;
        }
    }

    if ($pesanan_dipilih) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT
                product_name,
                price,
                quantity,
                subtotal
             FROM order_items
             WHERE order_id = ?"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $detail_id
            );

            mysqli_stmt_execute($stmt);

            $hasil = mysqli_stmt_get_result($stmt);

            if ($hasil) {

                while (
                    $item = mysqli_fetch_assoc($hasil)
                ) {

                    $detail_pesanan[] = $item;
                }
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

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Pesanan | Ica Barokah</title>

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

.stat-info h2.money {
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

.order-code {
    color: var(--navy);
    font-weight: 700;
    white-space: nowrap;
}

.customer-name {
    color: #344054;
    font-weight: 600;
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

.payment-method {
    display: inline-block;
    background: #f2f5f9;
    color: #52637a;
    padding: 7px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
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
   FORM STATUS
========================================== */

.status-cell {
    min-width: 210px;
}

.status-current {
    margin-bottom: 9px;
}

.status-form {
    display: flex;
    align-items: center;
    gap: 7px;
}

.status-form select {
    width: 140px;
    max-width: 140px;
    padding: 9px 8px;
    border: 1px solid #e1e7ee;
    border-radius: 7px;
    background: white;
    color: var(--text);
    font-size: 11px;
    outline: none;
}

.status-form select:focus {
    border-color: var(--gold);
}

.status-form .btn {
    padding: 10px;
    font-size: 11px;
}

.status-form .btn i {
    font-size: 13px;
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

/* ==========================================
   DETAIL PESANAN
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
    margin-bottom: 25px;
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

.detail-total {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-top: 20px;
    padding: 18px;
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 9px;
}

.detail-ongkir {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-top: 20px;
    padding: 12px 18px;
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 9px;
}

.detail-ongkir span {
    color: #667085;
    font-size: 12px;
    font-weight: 600;
}

.detail-ongkir strong {
    color: var(--navy);
    font-size: 14px;
    font-weight: 700;
}

.detail-total span {
    color: #667085;
    font-size: 12px;
    font-weight: 600;
}

.detail-total strong {
    color: var(--navy);
    font-size: 18px;
    font-weight: 800;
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

        <a href="pesanan.php" class="active">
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

<!-- ==========================================
     MAIN
========================================== -->

<div class="main">

    <!-- TOPBAR -->

    <header class="topbar">

        <div class="topbar-left">

            <h3>Manajemen Pesanan</h3>

            <p>Pengelolaan Pesanan Pelanggan</p>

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

        <!-- PAGE HEADER -->

        <section class="page-header">

            <h1>Pesanan Pelanggan</h1>

            <p>
                Pantau transaksi, perbarui status pesanan,
                dan kelola pembayaran pelanggan
                Warung Sembako Ica Barokah.
            </p>

        </section>

        <!-- ==========================================
             NOTIFIKASI
        ========================================== -->

        <?php if ($pesan !== ''): ?>

            <div class="alert alert-<?= aman($tipe_pesan); ?>">

                <i class="bi <?= $tipe_pesan === 'success'
                    ? 'bi-check-circle-fill'
                    : 'bi-exclamation-circle-fill'; ?>">
                </i>

                <span>
                    <?= aman($pesan); ?>
                </span>

            </div>

        <?php endif; ?>

        <!-- ==========================================
             KARTU STATISTIK
        ========================================== -->

        <section class="stats-grid">

            <!-- TOTAL PESANAN -->

            <div class="stat-card">

                <div class="stat-icon gold">

                    <i class="bi bi-bag-check"></i>

                </div>

                <div class="stat-info">

                    <p>Total Pesanan</p>

                    <h2>
                        <?= number_format(
                            $total_pesanan,
                            0,
                            ',',
                            '.'
                        ); ?>
                    </h2>

                </div>

            </div>

            <!-- PESANAN MENUNGGU -->

            <div class="stat-card">

                <div class="stat-icon orange">

                    <i class="bi bi-hourglass-split"></i>

                </div>

                <div class="stat-info">

                    <p>Pesanan Menunggu</p>

                    <h2>
                        <?= number_format(
                            $total_menunggu,
                            0,
                            ',',
                            '.'
                        ); ?>
                    </h2>

                </div>

            </div>

            <!-- PESANAN SELESAI -->

            <div class="stat-card">

                <div class="stat-icon green">

                    <i class="bi bi-check-circle"></i>

                </div>

                <div class="stat-info">

                    <p>Pesanan Selesai / Diterima</p>

                    <h2>
                        <?= number_format(
                            $total_selesai,
                            0,
                            ',',
                            '.'
                        ); ?>
                    </h2>

                </div>

            </div>

            <!-- NILAI PESANAN SELESAI -->

            <div class="stat-card">

                <div class="stat-icon blue">

                    <i class="bi bi-cash-stack"></i>

                </div>

                <div class="stat-info">

                    <p>Nilai Pesanan Selesai</p>

                    <h2 class="money">
                        <?= rupiah($total_nilai_selesai); ?>
                    </h2>

                </div>

            </div>

        </section>

        <!-- ==========================================
             DAFTAR PESANAN
        ========================================== -->

        <section class="box">

            <div class="box-heading">

                <div class="box-heading-left">

                    <i class="bi bi-list-check"></i>

                    <h3>Daftar Pesanan</h3>

                </div>

                <span class="result-count">

                    <?= count($pesanan_tampil); ?>

                    dari

                    <?= count($pesanan); ?>

                    pesanan

                </span>

            </div>

            <!-- FILTER -->

            <form method="GET" class="filters">

                <div class="search-wrap">

                    <i class="bi bi-search"></i>

                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari kode pesanan, ID, atau pelanggan..."
                        value="<?= aman($cari); ?>"
                        autocomplete="off"
                    >

                </div>

                <select name="status">

                    <option value="">
                        Semua Status
                    </option>

                    <?php foreach ($status_pesanan as $status): ?>

                        <option
                            value="<?= aman($status); ?>"
                            <?= $filter_status === $status
                                ? 'selected'
                                : ''; ?>
                        >

                            <?= aman(namaStatus($status)); ?>

                        </option>

                    <?php endforeach; ?>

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

            <!-- TABEL PESANAN -->

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>Kode Pesanan</th>

                            <th>Pelanggan</th>

                            <th>Tanggal</th>

                            <th>Total</th>

                            <th>Metode Bayar</th>

                            <th>Status Pembayaran</th>

                            <th>Status Pesanan</th>

                            <th>Detail</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (count($pesanan_tampil) > 0): ?>

                        <?php foreach ($pesanan_tampil as $row): ?>

                            <tr>

                                <!-- KODE PESANAN -->

                                <td>

                                    <span class="order-code">

                                        <?= aman($row['order_code']); ?>

                                    </span>

                                </td>

                                <!-- PELANGGAN -->

                                <td>

                                    <span class="customer-name">

                                        <?= aman(
                                            $row['nama_pelanggan']
                                            ?? 'Pelanggan'
                                        ); ?>

                                    </span>

                                </td>

                                <!-- TANGGAL -->

                                <td class="date-text">

                                    <?= formatTanggal(
                                        $row['ordered_at']
                                    ); ?>

                                </td>

                                <!-- TOTAL -->

                                <td>

                                    <span class="price-text">

                                        <?= rupiah(
                                            $row['total_amount']
                                        ); ?>

                                    </span>

                                </td>

                                <!-- METODE BAYAR -->

                                <td>

                                    <span class="payment-method">

                                        <?= aman(
                                            strtoupper(
                                                (string)$row['payment_method']
                                            )
                                        ); ?>

                                    </span>

                                </td>

                                <!-- STATUS PEMBAYARAN -->

                                <td class="status-cell">

                                    <div class="status-current">

                                        <span class="badge <?= kelasStatus(
                                            $row['payment_status']
                                        ); ?>">

                                            <?= aman(
                                                namaStatus(
                                                    $row['payment_status']
                                                )
                                            ); ?>

                                        </span>

                                    </div>

                                    <?php if ($row['order_status'] !== 'cancelled'): ?>
                                    <form
                                        method="POST"
                                        class="status-form"
                                    >

                                        <input
                                            type="hidden"
                                            name="order_id"
                                            value="<?= (int)$row['order_id']; ?>"
                                        >

                                        <select
                                            name="payment_status"
                                            aria-label="Status pembayaran"
                                        >

                                            <?php foreach (
                                                $status_pembayaran as $status
                                            ): ?>

                                                <option
                                                    value="<?= aman($status); ?>"
                                                    <?= $row['payment_status'] === $status
                                                        ? 'selected'
                                                        : ''; ?>
                                                >

                                                    <?= aman(
                                                        namaStatus($status)
                                                    ); ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <button
                                            type="submit"
                                            name="ubah_pembayaran"
                                            class="btn btn-gold"
                                            title="Simpan status pembayaran"
                                        >

                                            <i class="bi bi-check-lg"></i>

                                            Simpan

                                        </button>

                                    </form>
                                    <?php endif; ?>

                                </td>

                                <!-- STATUS PESANAN -->

                                <td class="status-cell">

                                    <div class="status-current">

                                        <span class="badge <?= kelasStatus(
                                            $row['order_status']
                                        ); ?>">

                                            <?= aman(
                                                namaStatus(
                                                    $row['order_status']
                                                )
                                            ); ?>

                                        </span>

                                    </div>

                                    <?php if ($row['order_status'] !== 'cancelled'): ?>
                                    <form
                                        method="POST"
                                        class="status-form"
                                    >

                                        <input
                                            type="hidden"
                                            name="order_id"
                                            value="<?= (int)$row['order_id']; ?>"
                                        >

                                        <select
                                            name="order_status"
                                            aria-label="Status pesanan"
                                        >

                                            <?php foreach (
                                                $status_pesanan as $status
                                            ): ?>

                                                <option
                                                    value="<?= aman($status); ?>"
                                                    <?= $row['order_status'] === $status
                                                        ? 'selected'
                                                        : ''; ?>
                                                >

                                                    <?= aman(
                                                        namaStatus($status)
                                                    ); ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <button
                                            type="submit"
                                            name="ubah_status"
                                            class="btn btn-gold"
                                            title="Simpan status pesanan"
                                        >

                                            <i class="bi bi-check-lg"></i>

                                            Simpan

                                        </button>

                                    </form>
                                    <?php endif; ?>

                                </td>

                                <!-- DETAIL -->

                                <td>

                                    <a
                                        href="pesanan.php?<?= http_build_query([
                                            'cari' => $cari,
                                            'status' => $filter_status,
                                            'detail' => (int)$row['order_id']
                                        ]); ?>#detail-pesanan"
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

                                <i class="bi bi-inbox"></i>

                                Tidak ada pesanan yang sesuai.

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="table-footer">

                Menampilkan

                <?= count($pesanan_tampil); ?>

                pesanan.

            </div>

        </section>

        <!-- ==========================================
             DETAIL PESANAN
        ========================================== -->

        <?php if (isset($_GET['detail'])): ?>

            <section
                class="box"
                id="detail-pesanan"
            >

                <div class="detail-header">

                    <h3>

                        <i class="bi bi-receipt"></i>

                        Detail Pesanan

                        <?= $pesanan_dipilih
                            ? aman(
                                $pesanan_dipilih['order_code']
                            )
                            : ''; ?>

                    </h3>

                    <a
                        href="pesanan.php?<?= http_build_query([
                            'cari' => $cari,
                            'status' => $filter_status
                        ]); ?>"
                        class="btn btn-light"
                    >

                        <i class="bi bi-x-lg"></i>

                        Tutup Detail

                    </a>

                </div>

                <?php if ($pesanan_dipilih): ?>

                    <!-- INFORMASI PESANAN -->

                    <div class="detail-info">

                        <div class="detail-info-item">

                            <p>Kode Pesanan</p>

                            <strong>

                                <?= aman(
                                    $pesanan_dipilih['order_code']
                                ); ?>

                            </strong>

                        </div>

                        <div class="detail-info-item">

                            <p>Nama Pelanggan</p>

                            <strong>

                                <?= aman(
                                    $pesanan_dipilih['nama_pelanggan']
                                    ?? 'Pelanggan'
                                ); ?>

                            </strong>

                        </div>

                        <div class="detail-info-item">

                            <p>Tanggal Pesanan</p>

                            <strong>

                                <?= formatTanggal(
                                    $pesanan_dipilih['ordered_at']
                                ); ?>

                            </strong>

                        </div>

                        <div class="detail-info-item">

                            <p>Status Pesanan</p>

                            <span class="badge <?= kelasStatus(
                                $pesanan_dipilih['order_status']
                            ); ?>">

                                <?= aman(
                                    namaStatus(
                                        $pesanan_dipilih['order_status']
                                    )
                                ); ?>

                            </span>

                        </div>

                    </div>

                    <!-- PRODUK DALAM PESANAN -->

                    <div class="table-wrapper">

                        <table>

                            <thead>

                                <tr>

                                    <th>Nama Produk</th>

                                    <th>Harga</th>

                                    <th>Jumlah</th>

                                    <th>Subtotal</th>

                                </tr>

                            </thead>

                            <tbody>

                            <?php if (
                                count($detail_pesanan) > 0
                            ): ?>

                                <?php foreach (
                                    $detail_pesanan as $item
                                ): ?>

                                    <tr>

                                        <td>

                                            <span class="product-name">

                                                <?= aman(
                                                    $item['product_name']
                                                ); ?>

                                            </span>

                                        </td>

                                        <td>

                                            <?= rupiah(
                                                $item['price']
                                            ); ?>

                                        </td>

                                        <td>

                                            <?= (int)$item['quantity']; ?>

                                        </td>

                                        <td>

                                            <strong>

                                                <?= rupiah(
                                                    $item['subtotal']
                                                ); ?>

                                            </strong>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td
                                        colspan="4"
                                        class="empty"
                                    >

                                        <i class="bi bi-inbox"></i>

                                        Belum ada detail produk.

                                    </td>

                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- ONGKIR -->

                    <div class="detail-ongkir">

                        <span>Ongkir (jarak × Rp3.000/KM)</span>

                        <strong>
                            <?= rupiah(
                                $pesanan_dipilih['shipping_cost']
                            ); ?>
                        </strong>

                    </div>

                    <!-- TOTAL PESANAN -->

                    <div class="detail-total">

                        <span>Total Pesanan</span>

                        <strong>

                            <?= rupiah(
                                $pesanan_dipilih['total_amount']
                            ); ?>

                        </strong>

                    </div>

                <?php else: ?>

                    <div class="empty">

                        <i class="bi bi-exclamation-circle"></i>

                        Pesanan tidak ditemukan.

                    </div>

                <?php endif; ?>

            </section>

        <?php endif; ?>

    </main>

</div>

<script src="sidebar_state.js"></script>

</body>
</html>