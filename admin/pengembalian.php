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

    $halamanReset = $_SERVER['PHP_SELF'] ?? 'pengembalian.php';
    header("Location: " . $halamanReset);
    exit;

}

mysqli_set_charset($conn, "utf8mb4");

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

function namaStatus($status) {
    $daftar = [
        'pending' => 'Menunggu Persetujuan',
        'approved' => 'Disetujui',
        'waiting_refund' => 'Menunggu Refund',
        'rejected' => 'Ditolak',
        'processing' => 'Menunggu Refund',
        'completed' => 'Selesai'
    ];

    return $daftar[$status] ?? ucfirst((string)$status);
}

function namaJenis($jenis) {
    return $jenis === 'exchange'
        ? 'Tukar Barang'
        : 'Pengembalian';
}

function kelasStatus($status) {
    switch ($status) {
        case 'completed':
            return 'success';

        case 'approved':
            return 'info';

        case 'waiting_refund':
        case 'processing':
            return 'warning';

        case 'rejected':
            return 'danger';

        case 'pending':
            return 'warning';

        default:
            return 'neutral';
    }
}

function rupiah($angka) {
    return "Rp " . number_format(
        (float)($angka ?? 0),
        0,
        ',',
        '.'
    );
}

function urlBerkasPengembalian($path) {
    $path = trim((string)($path ?? ''));

    if ($path === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }

    $relatif = ltrim($path, '/');

    if (strpos($relatif, 'uploads/') !== 0) {
        $relatif = 'uploads/pengembalian/' . basename($relatif);
    }

    return '../' . $relatif;
}

function validasiBuktiTransfer($file) {
    if (!isset($file) || !is_array($file)
        || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new Exception('Unggah bukti transfer terlebih dahulu.');
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new Exception('Bukti transfer gagal diunggah. Silakan coba lagi.');
    }

    if ((int)($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new Exception('Ukuran bukti transfer maksimal 5 MB.');
    }

    $info = new finfo(FILEINFO_MIME_TYPE);
    $mime = $info->file($file['tmp_name']);

    $ekstensi = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($ekstensi[$mime])) {
        throw new Exception('Bukti transfer harus berformat JPG, PNG, atau WEBP.');
    }

    return $ekstensi[$mime];
}

function simpanBuktiTransfer($file, $ekstensi, $return_id) {
    $folder = dirname(__DIR__) . '/uploads/pengembalian/';

    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        throw new Exception('Folder bukti transfer tidak dapat dibuat.');
    }

    $nama_file = 'refund_' . (int)$return_id . '_'
        . bin2hex(random_bytes(8)) . '.' . $ekstensi;

    if (!move_uploaded_file($file['tmp_name'], $folder . $nama_file)) {
        throw new Exception('Bukti transfer gagal disimpan.');
    }

    return 'uploads/pengembalian/' . $nama_file;
}

function formatTanggal($tanggal) {
    if (empty($tanggal)) {
        return "-";
    }

    $waktu = strtotime($tanggal);

    return $waktu
        ? date("d/m/Y H:i", $waktu)
        : "-";
}

// ==========================================
// STATUS DARI DATABASE
// ==========================================
$statusDiizinkan = [
    'pending',
    'approved',
    'rejected',
    'processing'
];

/*
 * Pilihan status mengikuti nilai enum
 * pada kolom returns.status.
 */
$cekEnum = mysqli_query(
    $conn,
    "SHOW COLUMNS FROM returns LIKE 'status'"
);

if ($cekEnum) {

    $kolom = mysqli_fetch_assoc($cekEnum);

    if (
        $kolom &&
        preg_match_all(
            "/'([^']+)'/",
            $kolom['Type'],
            $hasil
        )
    ) {
        $statusDiizinkan = $hasil[1];
    }
}

// ==========================================
// NOTIFIKASI
// ==========================================
$pesan = '';
$error = '';

if (
    isset($_GET['pesan']) &&
    $_GET['pesan'] === 'berhasil'
) {
    $pesan = "Status pengembalian berhasil diperbarui.";
}

if (
    isset($_GET['pesan']) &&
    $_GET['pesan'] === 'disetujui'
) {
    $pesan = "Pengajuan pengembalian disetujui. Silakan proses refund ke rekening pembeli.";
}

if (
    isset($_GET['pesan']) &&
    $_GET['pesan'] === 'ditolak'
) {
    $pesan = "Pengajuan pengembalian ditolak dan catatan admin telah disimpan.";
}

if (
    isset($_GET['pesan']) &&
    $_GET['pesan'] === 'diproses'
) {
    $pesan = "Pengajuan dipindahkan ke status Menunggu Refund.";
}

if (
    isset($_GET['pesan']) &&
    $_GET['pesan'] === 'selesai'
) {
    $pesan = "Refund berhasil dikonfirmasi. Status pengembalian menjadi Selesai.";
}

// ==========================================
// PROSES AKSI ADMIN
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $return_id = (int)($_POST['return_id'] ?? 0);
    $aksi = trim($_POST['aksi'] ?? '');
    $admin_note = trim($_POST['admin_note'] ?? '');
    $file_tersimpan = '';
    $redirect = '';

    $aksiDiizinkan = [
        'approve',
        'reject',
        'process',
        'complete'
    ];

    if ($return_id <= 0) {

        $error = "ID pengembalian tidak valid.";

    } elseif (!in_array($aksi, $aksiDiizinkan, true)) {

        $error = "Aksi pengembalian tidak valid.";

    } elseif ($aksi === 'reject' && $admin_note === '') {

        $error = "Catatan admin wajib diisi saat menolak pengajuan.";

    } else {

        $stmtCek = mysqli_prepare(
            $conn,
            "SELECT return_id, status, refund_proof
             FROM returns
             WHERE return_id = ?"
        );

        $dataCek = null;

        if ($stmtCek) {
            mysqli_stmt_bind_param($stmtCek, "i", $return_id);
            mysqli_stmt_execute($stmtCek);
            $hasilCek = mysqli_stmt_get_result($stmtCek);

            if ($hasilCek) {
                $dataCek = mysqli_fetch_assoc($hasilCek);
            }

            mysqli_stmt_close($stmtCek);
        }

        if (!$dataCek) {

            $error = "Pengembalian tidak ditemukan.";

        } elseif (
            $aksi === 'approve' &&
            $dataCek['status'] !== 'pending'
        ) {

            $error = "Hanya pengajuan berstatus Menunggu Persetujuan yang dapat disetujui.";

        } elseif (
            $aksi === 'process' &&
            $dataCek['status'] !== 'approved'
        ) {

            $error = "Hanya pengajuan berstatus Disetujui yang dapat diproses refund.";

        } elseif (
            $aksi === 'complete' &&
            !in_array(
                $dataCek['status'],
                ['approved', 'waiting_refund', 'processing'],
                true
            )
        ) {

            $error = "Pengajuan ini tidak berada pada tahap yang dapat diselesaikan.";

        } elseif (
            $aksi === 'reject' &&
            $dataCek['status'] === 'completed'
        ) {

            $error = "Pengajuan yang sudah selesai tidak dapat ditolak.";

        } else {

            try {

                if ($aksi === 'complete') {

                    $ekstensi = validasiBuktiTransfer(
                        $_FILES['refund_proof'] ?? null
                    );

                    $file_tersimpan = simpanBuktiTransfer(
                        $_FILES['refund_proof'],
                        $ekstensi,
                        $return_id
                    );

                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE returns
                         SET
                            status = 'completed',
                            refund_proof = ?,
                            admin_note = ?,
                            refunded_at = NOW(),
                            completed_at = NOW()
                         WHERE return_id = ?"
                    );

                    if ($stmt) {
                        mysqli_stmt_bind_param(
                            $stmt,
                            "ssi",
                            $file_tersimpan,
                            $admin_note,
                            $return_id
                        );

                        if (!mysqli_stmt_execute($stmt)) {
                            throw new Exception(
                                "Gagal menyimpan konfirmasi refund."
                            );
                        }

                        mysqli_stmt_close($stmt);
                    } else {
                        throw new Exception(
                            "Terjadi kesalahan pada database."
                        );
                    }

                    $redirect = 'selesai';

                } else {

                    if ($aksi === 'approve') {
                        $statusBaru = 'approved';
                        $waktuApprove = ", approved_at = NOW()";
                        $redirect = 'disetujui';
                    } elseif ($aksi === 'reject') {
                        $statusBaru = 'rejected';
                        $waktuApprove = "";
                        $redirect = 'ditolak';
                    } else {
                        $statusBaru = 'waiting_refund';
                        $waktuApprove = "";
                        $redirect = 'diproses';
                    }

                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE returns
                         SET
                            status = ?,
                            admin_note = ?
                            $waktuApprove
                         WHERE return_id = ?"
                    );

                    if ($stmt) {
                        mysqli_stmt_bind_param(
                            $stmt,
                            "ssi",
                            $statusBaru,
                            $admin_note,
                            $return_id
                        );

                        if (!mysqli_stmt_execute($stmt)) {
                            throw new Exception(
                                "Gagal memperbarui pengembalian."
                            );
                        }

                        mysqli_stmt_close($stmt);
                    } else {
                        throw new Exception(
                            "Terjadi kesalahan pada database."
                        );
                    }
                }

                header(
                    "Location: pengembalian.php?pesan="
                    . $redirect
                );
                exit;

            } catch (Throwable $e) {

                if ($file_tersimpan !== '') {
                    $path_file = dirname(__DIR__) . '/'
                        . ltrim($file_tersimpan, '/');

                    if (is_file($path_file)) {
                        @unlink($path_file);
                    }
                }

                $error = $e->getMessage();
            }
        }
    }
}

// ==========================================
// STATISTIK PENGEMBALIAN
// ==========================================
$statistik = [
    'total' => 0,
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0,
    'waiting_refund' => 0,
    'processing' => 0,
    'completed' => 0
];

$queryStatistik = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'pending'), 0) AS pending,
        COALESCE(SUM(status = 'approved'), 0) AS approved,
        COALESCE(SUM(status = 'rejected'), 0) AS rejected,
        COALESCE(SUM(status IN ('waiting_refund', 'processing')), 0) AS waiting_refund,
        COALESCE(SUM(status = 'processing'), 0) AS processing,
        COALESCE(SUM(status = 'completed'), 0) AS completed
     FROM returns"
);

if ($queryStatistik) {

    $dataStatistik = mysqli_fetch_assoc(
        $queryStatistik
    );

    if ($dataStatistik) {
        $statistik = $dataStatistik;
    }
}

// ==========================================
// PENCARIAN DAN FILTER
// ==========================================
$cari = trim($_GET['cari'] ?? '');
$filter = trim($_GET['status'] ?? '');

if (
    $filter !== '' &&
    !in_array($filter, $statusDiizinkan, true)
) {
    $filter = '';
}

$sql = "
    SELECT
        r.return_id,
        r.order_id,
        r.user_id,
        r.type,
        r.reason,
        r.status,
        r.admin_note,
        r.refund_amount,
        r.bank_name,
        r.account_number,
        r.account_holder,
        r.evidence_file,
        r.refund_proof,
        r.created_at,
        o.order_code,
        o.total_amount AS total_pesanan,
        u.name AS nama_pelanggan
    FROM returns r
    LEFT JOIN orders o
        ON r.order_id = o.order_id
    LEFT JOIN users u
        ON r.user_id = u.user_id
    WHERE 1 = 1
";

$parameter = [];
$tipe = '';

if ($cari !== '') {

    $sql .= "
        AND (
            o.order_code LIKE ?
            OR u.name LIKE ?
            OR CAST(r.return_id AS CHAR) LIKE ?
        )
    ";

    $keyword = "%" . $cari . "%";

    $parameter[] = $keyword;
    $parameter[] = $keyword;
    $parameter[] = $keyword;

    $tipe .= 'sss';
}

if ($filter !== '') {

    $sql .= " AND r.status = ?";

    $parameter[] = $filter;

    $tipe .= 's';
}

$sql .= "
    ORDER BY
        r.created_at DESC,
        r.return_id DESC
";

$daftarPengembalian = [];
$errorDatabase = '';

$stmtDaftar = mysqli_prepare($conn, $sql);

if ($stmtDaftar) {

    if (count($parameter) > 0) {

        mysqli_stmt_bind_param(
            $stmtDaftar,
            $tipe,
            ...$parameter
        );
    }

    if (mysqli_stmt_execute($stmtDaftar)) {

        $hasilDaftar = mysqli_stmt_get_result(
            $stmtDaftar
        );

        if ($hasilDaftar) {

            while (
                $row = mysqli_fetch_assoc($hasilDaftar)
            ) {
                $daftarPengembalian[] = $row;
            }
        }

    } else {

        $errorDatabase =
            "Gagal mengambil daftar pengembalian.";

    }

    mysqli_stmt_close($stmtDaftar);

} else {

    $errorDatabase =
        "Gagal menyiapkan data pengembalian.";

}

// ==========================================
// DETAIL PENGEMBALIAN UNTUK EDIT
// ==========================================
$detail = null;

if (isset($_GET['detail'])) {

    $idDetail = (int)$_GET['detail'];

    if ($idDetail > 0) {

        $stmtDetail = mysqli_prepare(
            $conn,
            "SELECT
                r.return_id,
                r.order_id,
                r.user_id,
                r.type,
                r.reason,
                r.status,
                r.admin_note,
                r.pickup_name,
                r.pickup_phone,
                r.pickup_address,
                r.refund_amount,
                r.bank_name,
                r.account_number,
                r.account_holder,
                r.evidence_file,
                r.refund_proof,
                r.approved_at,
                r.refunded_at,
                r.completed_at,
                r.created_at,
                o.order_code,
                o.total_amount AS total_pesanan,
                u.name AS nama_pelanggan,
                u.email AS email_pelanggan,
                u.phone AS telepon_pelanggan
             FROM returns r
             LEFT JOIN orders o
                ON r.order_id = o.order_id
             LEFT JOIN users u
                ON r.user_id = u.user_id
             WHERE r.return_id = ?"
        );

        if ($stmtDetail) {

            mysqli_stmt_bind_param(
                $stmtDetail,
                "i",
                $idDetail
            );

            mysqli_stmt_execute($stmtDetail);

            $hasilDetail = mysqli_stmt_get_result(
                $stmtDetail
            );

            if ($hasilDetail) {
                $detail = mysqli_fetch_assoc(
                    $hasilDetail
                );
            }

            mysqli_stmt_close($stmtDetail);
        }
    }
}

// ==========================================
// RINCIAN BARANG PENGEMBALIAN
// ==========================================
$detailItems = [];

if ($detail) {

    $stmtItem = mysqli_prepare(
        $conn,
        "SELECT
            return_item_id,
            product_id,
            product_name,
            price,
            quantity,
            subtotal
         FROM return_items
         WHERE return_id = ?
         ORDER BY return_item_id ASC"
    );

    if ($stmtItem) {

        mysqli_stmt_bind_param(
            $stmtItem,
            "i",
            $detail['return_id']
        );

        mysqli_stmt_execute($stmtItem);

        $hasilItem = mysqli_stmt_get_result($stmtItem);

        if ($hasilItem) {
            while ($barisItem = mysqli_fetch_assoc($hasilItem)) {
                $detailItems[] = $barisItem;
            }
        }

        mysqli_stmt_close($stmtItem);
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

<title>Manajemen Pengembalian | Ica Barokah</title>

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
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 27px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 19px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
    min-width: 0;
}

.stat-icon {
    width: 42px;
    height: 42px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 17px;
}

.stat-icon i {
    font-size: 19px;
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

.stat-icon.purple {
    background: #f0eafa;
    color: #8056ae;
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
   FILTER
========================================== */

.filter-form {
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

.filter-form select {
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
.filter-form select:focus {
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

.return-id {
    color: var(--navy);
    font-weight: 700;
}

.order-code {
    color: #415a77;
    font-weight: 600;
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
    color: var(--navy);
    font-weight: 600;
}

.type-label {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.type-label.exchange {
    color: #8056ae;
}

.type-label.return {
    color: #416caa;
}

.reason-text {
    display: block;
    max-width: 240px;
    min-width: 140px;
    line-height: 1.7;
    overflow-wrap: anywhere;
    color: #52637a;
}

.date-text {
    color: #667085;
    white-space: nowrap;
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
   DETAIL & FORM UPDATE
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
    margin-bottom: 24px;
}

.detail-item {
    padding: 17px;
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 9px;
    min-width: 0;
}

.detail-item.full {
    grid-column: 1 / -1;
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

.update-panel {
    background: #fbfcfe;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 22px;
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

.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid #dfe6ed;
    border-radius: 8px;
    font-size: 12px;
    color: var(--text);
    background: white;
    outline: none;
}

.form-group select {
    min-height: 44px;
}

.form-group textarea {
    min-height: 110px;
    resize: vertical;
    line-height: 1.7;
}

.form-group select:focus,
.form-group textarea:focus {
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

@media (max-width: 1600px) {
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

    .filter-form {
        padding: 12px;
    }

    .search-wrap {
        min-width: 100%;
    }

    .filter-form select {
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

        <a href="pengiriman.php">
            <i class="bi bi-truck"></i>
            <span>Pengiriman</span>
        </a>

        <a
            href="pengembalian.php"
            class="active"
        >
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

            <h3>Manajemen Pengembalian</h3>

            <p>
                Monitoring Pengembalian dan Penukaran Barang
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

        <!-- PAGE HEADER -->

        <section class="page-header">

            <h1>Pengembalian Barang</h1>

            <p>
                Pantau permintaan pengembalian atau penukaran
                barang pelanggan dan kelola status penanganannya
                di Warung Sembako Ica Barokah.
            </p>

        </section>

        <!-- NOTIFIKASI -->

        <?php if ($pesan !== ''): ?>

            <div class="alert alert-success">

                <i class="bi bi-check-circle-fill"></i>

                <span>
                    <?= aman($pesan); ?>
                </span>

            </div>

        <?php endif; ?>

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?= aman($error); ?>
                </span>

            </div>

        <?php endif; ?>

        <?php if ($errorDatabase !== ''): ?>

            <div class="alert alert-danger">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?= aman($errorDatabase); ?>
                </span>

            </div>

        <?php endif; ?>

        <!-- ==========================================
             STATISTIK
        ========================================== -->

        <section class="stats-grid">

            <!-- TOTAL -->

            <div class="stat-card">

                <div class="stat-icon gold">
                    <i class="bi bi-arrow-return-left"></i>
                </div>

                <p>Total Pengembalian</p>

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

                <div class="stat-icon yellow">
                    <i class="bi bi-hourglass-split"></i>
                </div>

                <p>Menunggu Persetujuan</p>

                <h2>
                    <?= number_format(
                        (int)$statistik['pending'],
                        0,
                        ',',
                        '.'
                    ); ?>
                </h2>

            </div>

            <!-- DISETUJUI -->

            <div class="stat-card">

                <div class="stat-icon green">
                    <i class="bi bi-check-circle"></i>
                </div>

                <p>Disetujui</p>

                <h2>
                    <?= number_format(
                        (int)$statistik['approved'],
                        0,
                        ',',
                        '.'
                    ); ?>
                </h2>

            </div>

            <!-- DITOLAK -->

            <div class="stat-card">

                <div class="stat-icon red">
                    <i class="bi bi-x-circle"></i>
                </div>

                <p>Ditolak</p>

                <h2>
                    <?= number_format(
                        (int)$statistik['rejected'],
                        0,
                        ',',
                        '.'
                    ); ?>
                </h2>

            </div>

            <!-- MENUNGGU REFUND -->

            <div class="stat-card">

                <div class="stat-icon blue">
                    <i class="bi bi-cash-stack"></i>
                </div>

                <p>Menunggu Refund</p>

                <h2>
                    <?= number_format(
                        (int)$statistik['waiting_refund'],
                        0,
                        ',',
                        '.'
                    ); ?>
                </h2>

            </div>

            <!-- SELESAI -->

            <div class="stat-card">

                <div class="stat-icon purple">
                    <i class="bi bi-check2-all"></i>
                </div>

                <p>Selesai</p>

                <h2>
                    <?= number_format(
                        (int)$statistik['completed'],
                        0,
                        ',',
                        '.'
                    ); ?>
                </h2>

            </div>

        </section>

        <!-- ==========================================
             DAFTAR PENGEMBALIAN
        ========================================== -->

        <section class="box">

            <div class="box-heading">

                <div class="box-heading-left">

                    <i class="bi bi-list-check"></i>

                    <h3>Daftar Pengembalian</h3>

                </div>

                <span class="result-count">

                    <?= count($daftarPengembalian); ?>
                    data ditampilkan

                </span>

            </div>

            <!-- FILTER -->

            <form
                method="GET"
                class="filter-form"
            >

                <div class="search-wrap">

                    <i class="bi bi-search"></i>

                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari kode pesanan, pelanggan, atau ID pengembalian..."
                        value="<?= aman($cari); ?>"
                        autocomplete="off"
                    >

                </div>

                <select name="status">

                    <option value="">
                        Semua Status
                    </option>

                    <?php foreach (
                        $statusDiizinkan as $pilihan
                    ): ?>

                        <option
                            value="<?= aman($pilihan); ?>"
                            <?= $filter === $pilihan
                                ? 'selected'
                                : ''; ?>
                        >

                            <?= aman(
                                namaStatus($pilihan)
                            ); ?>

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

            <!-- TABEL -->

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>No</th>
                            <th>ID Pengembalian</th>
                            <th>Kode Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Jenis</th>
                            <th>Alasan</th>
                            <th>Refund</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (
                        count($daftarPengembalian) > 0
                    ): ?>

                        <?php
                        $no = 1;

                        foreach (
                            $daftarPengembalian as $row
                        ):

                            $statusRow =
                                $row['status'] ?? 'pending';

                            $jenisTukar =
                                $row['type'] === 'exchange';
                        ?>

                            <tr>

                                <!-- NO -->

                                <td class="number-cell">
                                    <?= $no++; ?>
                                </td>

                                <!-- ID -->

                                <td>

                                    <span class="return-id">

                                        #<?= (int)$row['return_id']; ?>

                                    </span>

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

                                    <div class="customer-cell">

                                        <div class="customer-avatar">

                                            <?= aman(
                                                strtoupper(
                                                    substr(
                                                        trim(
                                                            $row['nama_pelanggan']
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
                                                $row['nama_pelanggan']
                                                ?: '-'
                                            ); ?>

                                        </span>

                                    </div>

                                </td>

                                <!-- JENIS -->

                                <td>

                                    <span class="type-label <?= $jenisTukar
                                        ? 'exchange'
                                        : 'return'; ?>">

                                        <?php if ($jenisTukar): ?>

                                            <i class="bi bi-arrow-left-right"></i>

                                        <?php else: ?>

                                            <i class="bi bi-arrow-return-left"></i>

                                        <?php endif; ?>

                                        <?= aman(
                                            namaJenis($row['type'])
                                        ); ?>

                                    </span>

                                </td>

                                <!-- ALASAN -->

                                <td>

                                    <span class="reason-text">

                                        <?= nl2br(
                                            aman(
                                                $row['reason'] ?: '-'
                                            )
                                        ); ?>

                                    </span>

                                </td>

                                <!-- REFUND -->

                                <td>

                                    <strong style="color: var(--navy); white-space: nowrap;">

                                        <?= rupiah(
                                            $row['refund_amount'] ?? 0
                                        ); ?>

                                    </strong>

                                </td>

                                <!-- TANGGAL -->

                                <td>

                                    <span class="date-text">

                                        <?= formatTanggal(
                                            $row['created_at']
                                        ); ?>

                                    </span>

                                </td>

                                <!-- STATUS -->

                                <td>

                                    <span class="badge <?= kelasStatus(
                                        $statusRow
                                    ); ?>">

                                        <?= aman(
                                            namaStatus($statusRow)
                                        ); ?>

                                    </span>

                                </td>

                                <!-- AKSI -->

                                <td>

                                    <a
                                        href="pengembalian.php?<?= http_build_query([
                                            'cari' => $cari,
                                            'status' => $filter,
                                            'detail' => (int)$row['return_id']
                                        ]); ?>#detail-pengembalian"
                                        class="btn btn-navy"
                                    >

                                        <i class="bi bi-pencil-square"></i>

                                        Kelola

                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td
                                colspan="10"
                                class="empty"
                            >

                                <i class="bi bi-inbox"></i>

                                <?php if (
                                    $cari !== '' ||
                                    $filter !== ''
                                ): ?>

                                    Tidak ada pengembalian
                                    yang sesuai pencarian
                                    atau filter.

                                <?php else: ?>

                                    Belum ada data
                                    pengembalian barang.

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="table-footer">

                Menampilkan
                <?= count($daftarPengembalian); ?>
                data pengembalian.

            </div>

        </section>

        <!-- ==========================================
             DETAIL & UPDATE
        ========================================== -->

        <?php if (isset($_GET['detail'])): ?>

            <section
                class="box"
                id="detail-pengembalian"
            >

                <div class="detail-header">

                    <h3>

                        <i class="bi bi-arrow-return-left"></i>

                        Detail Pengembalian

                    </h3>

                    <a
                        href="pengembalian.php?<?= http_build_query([
                            'cari' => $cari,
                            'status' => $filter
                        ]); ?>"
                        class="btn btn-light"
                    >

                        <i class="bi bi-x-lg"></i>

                        Tutup Detail

                    </a>

                </div>

                <?php if ($detail): ?>

                    <!-- INFORMASI DETAIL -->

                    <div class="detail-grid">

                        <div class="detail-item">

                            <small>ID Pengembalian</small>

                            <strong>

                                #<?= (int)$detail['return_id']; ?>

                            </strong>

                        </div>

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

                            <small>Jenis Pengembalian</small>

                            <strong>

                                <?= aman(
                                    namaJenis($detail['type'])
                                ); ?>

                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Tanggal Pengajuan</small>

                            <strong>

                                <?= formatTanggal(
                                    $detail['created_at']
                                ); ?>

                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Status Saat Ini</small>

                            <span class="badge <?= kelasStatus(
                                $detail['status']
                            ); ?>">

                                <?= aman(
                                    namaStatus($detail['status'])
                                ); ?>

                            </span>

                        </div>

                        <div class="detail-item full">

                            <small>Alasan Pengembalian</small>

                            <strong>

                                <?= nl2br(
                                    aman(
                                        $detail['reason'] ?: '-'
                                    )
                                ); ?>

                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Nominal Refund</small>

                            <strong style="color: #9a6a12; font-size: 16px;">

                                <?= rupiah(
                                    $detail['refund_amount'] ?? 0
                                ); ?>

                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Nilai Pesanan</small>

                            <strong>

                                <?= rupiah(
                                    $detail['total_pesanan'] ?? 0
                                ); ?>

                            </strong>

                        </div>

                        <div class="detail-item full">

                            <small>Rekening / E-Wallet Penerima Refund</small>

                            <strong>

                                <?= aman(
                                    $detail['bank_name'] ?: '-'
                                ); ?>

                                <?php if (!empty($detail['account_number'])): ?>
                                    · <?= aman($detail['account_number']); ?>
                                <?php endif; ?>

                                <?php if (!empty($detail['account_holder'])): ?>
                                    · a.n. <?= aman($detail['account_holder']); ?>
                                <?php endif; ?>

                            </strong>

                            <?php if (!empty($detail['telepon_pelanggan'])): ?>
                                <small style="margin-top: 6px; margin-bottom: 0;">
                                    Kontak pembeli: <?= aman($detail['telepon_pelanggan']); ?>
                                </small>
                            <?php endif; ?>

                        </div>

                        <div class="detail-item full">

                            <small>Alamat Pengambilan Barang oleh Kurir Toko</small>

                            <strong>
                                Nama Penerima:
                                <?= aman($detail['pickup_name'] ?: '-'); ?>
                            </strong>

                            <strong>
                                Nomor HP:
                                <?= aman($detail['pickup_phone'] ?: '-'); ?>
                            </strong>

                            <strong>
                                Alamat Lengkap:<br>
                                <?= nl2br(
                                    aman($detail['pickup_address'] ?: '-')
                                ); ?>
                            </strong>

                        </div>

                        <div class="detail-item">

                            <small>Foto Bukti Kondisi Barang</small>

                            <?php $buktiKondisi = urlBerkasPengembalian(
                                $detail['evidence_file'] ?? ''
                            ); ?>

                            <?php if ($buktiKondisi !== ''): ?>

                                <a
                                    href="<?= aman($buktiKondisi); ?>"
                                    target="_blank"
                                    rel="noopener"
                                    class="btn btn-light"
                                >

                                    <i class="bi bi-image"></i>
                                    Lihat Foto Bukti

                                </a>

                            <?php else: ?>

                                <strong>-</strong>

                            <?php endif; ?>

                        </div>

                        <div class="detail-item">

                            <small>Bukti Transfer Refund</small>

                            <?php $buktiTransfer = urlBerkasPengembalian(
                                $detail['refund_proof'] ?? ''
                            ); ?>

                            <?php if ($buktiTransfer !== ''): ?>

                                <a
                                    href="<?= aman($buktiTransfer); ?>"
                                    target="_blank"
                                    rel="noopener"
                                    class="btn btn-light"
                                >

                                    <i class="bi bi-receipt"></i>
                                    Lihat Bukti Transfer

                                </a>

                            <?php else: ?>

                                <strong>Belum diunggah</strong>

                            <?php endif; ?>

                        </div>

                        <div class="detail-item full">

                            <small>Barang yang Dikembalikan</small>

                            <?php if (count($detailItems) > 0): ?>

                                <div class="table-wrapper" style="margin-top: 5px;">

                                    <table>

                                        <thead>

                                            <tr>
                                                <th>Barang</th>
                                                <th>Harga</th>
                                                <th>Jumlah</th>
                                                <th>Subtotal</th>
                                            </tr>

                                        </thead>

                                        <tbody>

                                            <?php foreach ($detailItems as $itemRetur): ?>

                                                <tr>

                                                    <td>

                                                        <?= aman(
                                                            $itemRetur['product_name']
                                                            ?: 'Produk #' . (int)$itemRetur['product_id']
                                                        ); ?>

                                                    </td>

                                                    <td>

                                                        <?= rupiah(
                                                            $itemRetur['price']
                                                        ); ?>

                                                    </td>

                                                    <td>

                                                        <?= (int)$itemRetur['quantity']; ?>

                                                    </td>

                                                    <td>

                                                        <strong>

                                                            <?= rupiah(
                                                                $itemRetur['subtotal']
                                                            ); ?>

                                                        </strong>

                                                    </td>

                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>

                                </div>

                            <?php else: ?>

                                <strong>-</strong>

                            <?php endif; ?>

                        </div>

                    </div>

                    <!-- PANEL AKSI ADMIN -->

                    <div class="update-panel">

                        <?php
                        $statusDetail = $detail['status'];
                        $catatanLama = trim((string)($detail['admin_note'] ?? ''));
                        ?>

                        <?php if ($statusDetail === 'pending'): ?>

                            <h4>Tinjau Pengajuan Pengembalian</h4>

                            <p>
                                Periksa barang, alasan, foto bukti, dan rekening
                                pembeli. Setujui pengajuan untuk melanjutkan
                                proses refund, atau tolak dengan catatan.
                            </p>

                            <form
                                method="POST"
                                class="form-group"
                                onsubmit="return confirm('Setujui pengajuan pengembalian ini?');"
                            >

                                <input
                                    type="hidden"
                                    name="return_id"
                                    value="<?= (int)$detail['return_id']; ?>"
                                >

                                <input
                                    type="hidden"
                                    name="aksi"
                                    value="approve"
                                >

                                <label for="catatan_approve">
                                    Catatan Admin (opsional)
                                </label>

                                <textarea
                                    id="catatan_approve"
                                    name="admin_note"
                                    placeholder="Catatan persetujuan pengembalian..."
                                ><?= aman($catatanLama); ?></textarea>

                                <div class="form-actions" style="margin-top: 15px;">

                                    <button
                                        type="submit"
                                        class="btn btn-gold"
                                    >

                                        <i class="bi bi-check-circle"></i>
                                        Setujui Pengajuan

                                    </button>

                                </div>

                            </form>

                            <hr style="border: none; border-top: 1px solid var(--border); margin: 20px 0;">

                            <form
                                method="POST"
                                onsubmit="return confirm('Tolak pengajuan pengembalian ini?');"
                            >

                                <input
                                    type="hidden"
                                    name="return_id"
                                    value="<?= (int)$detail['return_id']; ?>"
                                >

                                <input
                                    type="hidden"
                                    name="aksi"
                                    value="reject"
                                >

                                <div class="form-group">

                                    <label for="catatan_reject">
                                        Catatan Penolakan (wajib)
                                    </label>

                                    <textarea
                                        id="catatan_reject"
                                        name="admin_note"
                                        required
                                        placeholder="Jelaskan alasan pengajuan ditolak..."
                                    ></textarea>

                                </div>

                                <div class="form-actions">

                                    <button
                                        type="submit"
                                        class="btn btn-navy"
                                        style="background: #c24a4a;"
                                    >

                                        <i class="bi bi-x-circle"></i>
                                        Tolak Pengajuan

                                    </button>

                                </div>

                            </form>

                        <?php elseif ($statusDetail === 'approved'): ?>

                            <h4>Pengajuan Disetujui</h4>

                            <p>
                                Lakukan transfer manual ke rekening atau
                                e-wallet pembeli sebesar
                                <strong><?= rupiah($detail['refund_amount'] ?? 0); ?></strong>.
                                Setelah transfer, unggah bukti dan konfirmasi
                                agar status berubah menjadi Selesai.
                            </p>

                            <form
                                method="POST"
                                enctype="multipart/form-data"
                                onsubmit="return confirm('Konfirmasi refund sudah ditransfer dan selesaikan pengajuan ini?');"
                            >

                                <input
                                    type="hidden"
                                    name="return_id"
                                    value="<?= (int)$detail['return_id']; ?>"
                                >

                                <input
                                    type="hidden"
                                    name="aksi"
                                    value="complete"
                                >

                                <div class="form-grid">

                                    <div class="form-group">

                                        <label for="refund_proof_approved">
                                            Bukti Transfer (wajib)
                                        </label>

                                        <input
                                            type="file"
                                            id="refund_proof_approved"
                                            name="refund_proof"
                                            accept="image/jpeg,image/png,image/webp"
                                            required
                                            style="width: 100%; padding: 10px; border: 1px solid #dfe6ed; border-radius: 8px; background: #fff;"
                                        >

                                        <small>JPG, PNG, atau WEBP. Maksimal 5 MB.</small>

                                    </div>

                                    <div class="form-group">

                                        <label for="catatan_selesai">
                                            Catatan Admin (opsional)
                                        </label>

                                        <textarea
                                            id="catatan_selesai"
                                            name="admin_note"
                                            placeholder="Catatan konfirmasi refund..."
                                        ><?= aman($catatanLama); ?></textarea>

                                    </div>

                                </div>

                                <div class="form-actions">

                                    <button
                                        type="submit"
                                        class="btn btn-gold"
                                    >

                                        <i class="bi bi-check2-all"></i>
                                        Konfirmasi Refund Selesai

                                    </button>

                                </div>

                            </form>

                            <hr style="border: none; border-top: 1px solid var(--border); margin: 20px 0;">

                            <form
                                method="POST"
                                onsubmit="return confirm('Tandai pengajuan sebagai Menunggu Refund?');"
                            >

                                <input
                                    type="hidden"
                                    name="return_id"
                                    value="<?= (int)$detail['return_id']; ?>"
                                >

                                <input
                                    type="hidden"
                                    name="aksi"
                                    value="process"
                                >

                                <p style="color: var(--muted); font-size: 12px; line-height: 1.7; margin-bottom: 12px;">
                                    Gunakan tombol ini jika refund belum
                                    ditransfer, agar pembeli melihat status
                                    Menunggu Refund.
                                </p>

                                <div class="form-actions">

                                    <button
                                        type="submit"
                                        class="btn btn-light"
                                    >

                                        <i class="bi bi-hourglass-split"></i>
                                        Tandai Menunggu Refund

                                    </button>

                                </div>

                            </form>

                        <?php elseif (in_array($statusDetail, ['waiting_refund', 'processing'], true)): ?>

                            <h4>Menunggu Refund</h4>

                            <p>
                                Transfer manual sebesar
                                <strong><?= rupiah($detail['refund_amount'] ?? 0); ?></strong>
                                ke rekening pembeli, lalu unggah bukti transfer
                                untuk menyelesaikan pengembalian.
                            </p>

                            <form
                                method="POST"
                                enctype="multipart/form-data"
                                onsubmit="return confirm('Konfirmasi refund sudah ditransfer dan selesaikan pengajuan ini?');"
                            >

                                <input
                                    type="hidden"
                                    name="return_id"
                                    value="<?= (int)$detail['return_id']; ?>"
                                >

                                <input
                                    type="hidden"
                                    name="aksi"
                                    value="complete"
                                >

                                <div class="form-grid">

                                    <div class="form-group">

                                        <label for="refund_proof_waiting">
                                            Bukti Transfer (wajib)
                                        </label>

                                        <input
                                            type="file"
                                            id="refund_proof_waiting"
                                            name="refund_proof"
                                            accept="image/jpeg,image/png,image/webp"
                                            required
                                            style="width: 100%; padding: 10px; border: 1px solid #dfe6ed; border-radius: 8px; background: #fff;"
                                        >

                                        <small>JPG, PNG, atau WEBP. Maksimal 5 MB.</small>

                                    </div>

                                    <div class="form-group">

                                        <label for="catatan_waiting">
                                            Catatan Admin (opsional)
                                        </label>

                                        <textarea
                                            id="catatan_waiting"
                                            name="admin_note"
                                            placeholder="Catatan transfer refund..."
                                        ><?= aman($catatanLama); ?></textarea>

                                    </div>

                                </div>

                                <div class="form-actions">

                                    <button
                                        type="submit"
                                        class="btn btn-gold"
                                    >

                                        <i class="bi bi-check2-all"></i>
                                        Konfirmasi Refund Selesai

                                    </button>

                                </div>

                            </form>

                        <?php elseif ($statusDetail === 'rejected'): ?>

                            <h4>Pengajuan Ditolak</h4>

                            <p>
                                Pengajuan ini telah ditolak. Nilai pesanan dan
                                pendapatan tidak berubah.
                            </p>

                            <?php if ($catatanLama !== ''): ?>

                                <div class="detail-item full">

                                    <small>Catatan Admin</small>

                                    <strong>

                                        <?= nl2br(aman($catatanLama)); ?>

                                    </strong>

                                </div>

                            <?php endif; ?>

                        <?php elseif ($statusDetail === 'completed'): ?>

                            <h4>Pengembalian Selesai</h4>

                            <p>
                                Refund sebesar
                                <strong><?= rupiah($detail['refund_amount'] ?? 0); ?></strong>
                                telah dikonfirmasi. Pendapatan bersih toko
                                sudah dikurangi sesuai nominal barang yang
                                dikembalikan.
                            </p>

                            <?php if ($catatanLama !== ''): ?>

                                <div class="detail-item full">

                                    <small>Catatan Admin</small>

                                    <strong>

                                        <?= nl2br(aman($catatanLama)); ?>

                                    </strong>

                                </div>

                            <?php endif; ?>

                        <?php endif; ?>

                    </div>

                <?php else: ?>

                    <div class="empty">

                        <i class="bi bi-exclamation-circle"></i>

                        Data pengembalian tidak ditemukan.

                    </div>

                <?php endif; ?>

                <div class="detail-footer">

                    <a
                        href="pengembalian.php?<?= http_build_query([
                            'cari' => $cari,
                            'status' => $filter
                        ]); ?>"
                        class="btn btn-gold"
                    >

                        <i class="bi bi-arrow-left"></i>

                        Kembali ke Daftar Pengembalian

                    </a>

                </div>

            </section>

        <?php endif; ?>

    </main>

</div>

<script src="sidebar_state.js"></script>

</body>
</html>