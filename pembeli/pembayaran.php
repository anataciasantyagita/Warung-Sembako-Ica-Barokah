<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Pastikan pembeli sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$order_code = trim($_GET['order_code'] ?? '');

if ($order_code === '') {
    exit('Nomor pesanan tidak ditemukan. Silakan buka halaman ini melalui pesanan Anda.');
}

// Ambil pesanan milik user yang sedang login
$stmt = $conn->prepare("
    SELECT order_id, order_code, total_amount,
           payment_method, payment_status, order_status, ordered_at
    FROM orders
    WHERE order_code = ? AND user_id = ?
    LIMIT 1
");

if (!$stmt) {
    exit('Terjadi kesalahan saat mengambil data pesanan.');
}

$stmt->bind_param("si", $order_code, $user_id);
$stmt->execute();

$result = $stmt->get_result();
$order = $result->fetch_assoc();

$stmt->close();

if (!$order) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan.');
}

function rupiah($angka) {
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function formatTanggalPesanan($nilai) {
    $waktu = strtotime((string) $nilai);

    return $waktu ? date('d/m/Y H:i', $waktu) : '-';
}

// =====================================================
// DATA PEMBAYARAN
// =====================================================

$stmt = $conn->prepare(
    "SELECT payment_id, method, amount, payment_proof, status, paid_at
     FROM payments
     WHERE order_id = ?
     LIMIT 1"
);

if ($stmt) {
    $stmt->bind_param("i", $order['order_id']);
    $stmt->execute();
    $payment = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} else {
    $payment = null;
}

$upload_error = '';
$upload_success = '';

// =====================================================
// UNGGAH BUKTI PEMBAYARAN
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_bukti'])) {

    if ($order['order_status'] === 'cancelled') {
        $upload_error = 'Pesanan ini sudah dibatalkan. Bukti pembayaran tidak dapat diunggah.';
    } elseif (!$payment) {
        $upload_error = 'Data pembayaran tidak ditemukan.';
    } elseif ($payment['status'] === 'paid') {
        $upload_error = 'Pembayaran ini sudah diverifikasi dan tidak dapat diubah.';
    } elseif ($payment['status'] === 'failed') {
        $upload_error = 'Pembayaran pesanan ini ditolak. Bukti pembayaran tidak dapat diunggah.';
    } elseif (!isset($_FILES['bukti']) || $_FILES['bukti']['error'] !== UPLOAD_ERR_OK) {
        $upload_error = 'Pilih file bukti pembayaran terlebih dahulu.';
    } elseif ((int) $_FILES['bukti']['size'] > 5 * 1024 * 1024) {
        $upload_error = 'Ukuran bukti pembayaran maksimal 5 MB.';
    } else {

        $file = $_FILES['bukti'];
        $info = new finfo(FILEINFO_MIME_TYPE);
        $mime = $info->file($file['tmp_name']);

        $ekstensi_valid = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf'
        ];

        if (!isset($ekstensi_valid[$mime])) {
            $upload_error = 'Bukti harus berupa JPG, PNG, WEBP, atau PDF.';
        } else {

            $folder = dirname(__DIR__) . '/uploads/pembayaran/';

            if (!is_dir($folder)) {
                mkdir($folder, 0755, true);
            }

            $nama_file = 'payment_' . (int) $order['order_id'] . '_'
                . bin2hex(random_bytes(8)) . '.'
                . $ekstensi_valid[$mime];

            $tujuan = $folder . $nama_file;

            if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
                $upload_error = 'File bukti pembayaran gagal diunggah.';
            } else {

                $path_simpan = 'uploads/pembayaran/' . $nama_file;

                try {
                    $conn->begin_transaction();

                    $stmt = $conn->prepare(
                        "UPDATE payments
                         SET payment_proof = ?, status = 'pending'
                         WHERE order_id = ? AND status <> 'paid'"
                    );

                    if (!$stmt) {
                        throw new Exception('Gagal menyiapkan data pembayaran.');
                    }

                    $stmt->bind_param("si", $path_simpan, $order['order_id']);
                    $stmt->execute();
                    $stmt->close();

                    $conn->commit();

                    // Hapus file bukti lama dengan aman.
                    $lama = (string) ($payment['payment_proof'] ?? '');

                    if ($lama !== '') {
                        $file_lama = dirname(__DIR__) . '/' . ltrim($lama, '/');

                        if (is_file($file_lama) && realpath($file_lama)
                            && strpos(
                                realpath($file_lama),
                                realpath($folder)
                            ) === 0) {
                            unlink($file_lama);
                        }
                    }

                    $upload_success = 'Bukti pembayaran berhasil diunggah. '
                        . 'Silakan menunggu verifikasi admin.';

                    $stmt = $conn->prepare(
                        "SELECT payment_id, method, amount, payment_proof, status, paid_at
                         FROM payments
                         WHERE order_id = ?
                         LIMIT 1"
                    );

                    if ($stmt) {
                        $stmt->bind_param("i", $order['order_id']);
                        $stmt->execute();
                        $payment = $stmt->get_result()->fetch_assoc();
                        $stmt->close();
                    }

                } catch (Throwable $e) {
                    $conn->rollback();

                    if (is_file($tujuan)) {
                        unlink($tujuan);
                    }

                    $upload_error = 'Bukti pembayaran gagal disimpan. Silakan coba lagi.';
                }
            }
        }
    }
}

// Nomor rekening toko
$banks = [
    'SeaBank'  => 'XXXX XXXX XXXX XXXX',
    'BCA'  => 'XXXX XXXX XX',
    'BNI' => 'XXXX XXXX XX'
];

// Nomor tujuan e-wallet toko
$ewallets = [
    'ShopeePay' => '08xxxxxxxxxx',
    'DANA'      => '08xxxxxxxxxx',
    'GoPay'     => '08xxxxxxxxxx',
    'OVO'       => '08xxxxxxxxxx'
];

// Normalisasi metode pembayaran
$method = strtolower(trim($order['payment_method'] ?? ''));

// Mendukung data lama yang menggunakan "transfer"
if ($method === 'transfer') {
    $method = 'bank_transfer';
}

$label_pembayaran = [
    'pending' => 'Menunggu Verifikasi',
    'paid' => 'Berhasil / Lunas',
    'failed' => 'Gagal / Ditolak',
    'refunded' => 'Dikembalikan'
];

$label_metode = [
    'cod' => 'COD (Bayar di Tempat)',
    'bank_transfer' => 'Transfer Bank',
    'e_wallet' => 'E-Wallet',
    'qris' => 'QRIS'
];

$payment_status = (string) ($order['payment_status'] ?? 'pending');
$order_status = (string) ($order['order_status'] ?? 'pending');

$payment_status_label = $label_pembayaran[$payment_status]
    ?? ucfirst($payment_status);
$metode_pembayaran_label = $label_metode[$method]
    ?? ucfirst($method);

if (in_array($payment_status, ['paid'], true)) {
    $payment_badge_class = 'success';
} elseif (in_array($payment_status, ['failed'], true)) {
    $payment_badge_class = 'danger';
} elseif (in_array($payment_status, ['refunded'], true)) {
    $payment_badge_class = 'info';
} else {
    $payment_badge_class = 'warning';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Konfirmasi Pesanan - Warung Sembako Ica Barokah</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"
    >

    <style>
        :root {
            --navy: #102b48;
            --navy-soft: #1d4a75;
            --gold: #d29a2e;
            --gold-soft: #fdf6e7;
            --text: #102d4a;
            --muted: #6b7a90;
            --line: #e4e9ef;
            --bg: #f8f9fb;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            color: var(--text);
            background: var(--bg);
            line-height: 1.55;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        /* TOP BAR */
        .top-bar {
            width: 100%;
            min-height: 45px;
            background: var(--navy);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 8px 6%;
            font-size: 12px;
            flex-wrap: wrap;
        }

        .top-left,
        .top-center,
        .top-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* HEADER */
        header {
            width: 100%;
            min-height: 78px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            padding: 0 6%;
            border-bottom: 1px solid #eeeeee;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 9px;
            min-width: 210px;
            flex-shrink: 0;
            color: var(--navy);
            font-size: 20px;
            font-weight: 700;
            line-height: 1.1;
        }

        .logo img {
            width: 46px;
            height: 46px;
            object-fit: contain;
        }

        .logo span {
            display: block;
            color: var(--gold);
            font-size: 14px;
            font-weight: 600;
            margin-top: 3px;
        }

        header nav {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 34px;
        }

        header nav a {
            position: relative;
            color: #172f4d;
            font-size: 14px;
            font-weight: 600;
            padding: 30px 0;
            white-space: nowrap;
        }

        header nav a:hover {
            color: var(--gold);
        }

        /* PAGE */
        .page-wrap {
            width: 100%;
            max-width: 780px;
            margin: 0 auto;
            padding: 28px 20px 64px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
            color: var(--navy);
            font-size: 13px;
            font-weight: 700;
            transition: .2s;
        }

        .back-link:hover {
            color: var(--gold);
        }

        .page-head {
            margin-bottom: 20px;
        }

        .page-head h1 {
            margin: 0;
            color: var(--navy);
            font-size: 27px;
            line-height: 1.25;
        }

        .page-head p {
            margin: 7px 0 0;
            color: var(--muted);
            font-size: 14px;
        }

        /* PROGRESS CHECKOUT */
        .steps {
            display: flex;
            align-items: center;
            justify-content: center;
            max-width: 640px;
            margin: 0 auto 26px;
        }

        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 7px;
            min-width: 78px;
            color: #8a949e;
            font-size: 12px;
            text-align: center;
        }

        .circle {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: #d9dee3;
            color: #ffffff;
            font-size: 12px;
            font-weight: bold;
        }

        .step.active {
            color: var(--gold);
            font-weight: 700;
        }

        .step.active .circle {
            background: var(--gold);
        }

        .step.done {
            color: var(--navy);
            font-weight: 700;
        }

        .step.done .circle {
            background: var(--navy);
        }

        .line {
            height: 2px;
            flex: 1;
            max-width: 110px;
            margin: 0 5px 24px;
            background: #d9dee3;
        }

        .line.done {
            background: var(--navy);
        }

        /* CARD */
        .card {
            background: #ffffff;
            border: 1px solid #e8edf2;
            border-radius: 16px;
            padding: 24px 26px;
            margin-bottom: 20px;
            box-shadow: 0 6px 24px rgba(16, 45, 74, .05);
        }

        .card-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0 0 6px;
            color: var(--navy);
            font-size: 18px;
            line-height: 1.35;
        }

        .card-title i {
            color: var(--gold);
            font-size: 17px;
        }

        .card-subtitle {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.65;
        }

        /* ORDER SUMMARY */
        .order-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 22px;
            flex-wrap: wrap;
        }

        .meta-label {
            display: block;
            margin-bottom: 5px;
            color: var(--muted);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .6px;
            text-transform: uppercase;
        }

        .meta-code {
            color: var(--navy);
            font-size: 22px;
            font-weight: 800;
            letter-spacing: .2px;
            overflow-wrap: anywhere;
        }

        .meta-date {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 8px;
            color: #64748b;
            font-size: 13px;
        }

        .meta-date i {
            color: var(--gold);
        }

        .order-total {
            text-align: right;
            flex-shrink: 0;
        }

        .order-total .meta-total {
            color: var(--navy);
            font-size: 26px;
            font-weight: 800;
            line-height: 1.2;
        }

        /* INFO */
        .info-grid {
            display: grid;
            gap: 0;
            margin-top: 16px;
        }

        .info-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 10px 0;
            border-bottom: 1px solid #f0f2f5;
            font-size: 14px;
            line-height: 1.5;
        }

        .info-row:first-child {
            padding-top: 0;
        }

        .info-row:last-child {
            padding-bottom: 0;
            border-bottom: none;
        }

        .info-label {
            flex-shrink: 0;
            color: var(--muted);
        }

        .info-value {
            min-width: 0;
            margin-left: auto;
            color: var(--text);
            font-weight: 600;
            text-align: right;
            overflow-wrap: anywhere;
        }

        /* BADGE */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .badge.warning {
            background: #fef3c7;
            color: #92400e;
        }

        .badge.success {
            background: #dcfce7;
            color: #166534;
        }

        .badge.danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge.info {
            background: #dbeafe;
            color: #1d4ed8;
        }

        /* PAYMENT */
        .pay-desc {
            margin: 16px 0 12px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.65;
        }

        .pay-list {
            display: grid;
            gap: 10px;
        }

        .pay-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 12px 14px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: #ffffff;
        }

        .pay-row strong {
            display: block;
            color: var(--navy);
            font-size: 14px;
        }

        .pay-number {
            color: var(--navy);
            font-size: 16px;
            font-weight: 700;
            letter-spacing: .5px;
            margin-top: 2px;
            overflow-wrap: anywhere;
        }

        .copy-btn {
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 1px solid #d7e1ec;
            border-radius: 8px;
            padding: 8px 12px;
            background: #f1f6fc;
            color: var(--navy);
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .copy-btn:hover {
            background: #e3eefb;
        }

        .pay-footnote {
            margin: 13px 0 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .qris {
            display: block;
            width: 100%;
            max-width: 340px;
            height: auto;
            margin: 8px auto 14px;
            object-fit: contain;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #ffffff;
            padding: 8px;
        }

        .notice {
            padding: 13px 15px;
            border-radius: 10px;
            background: #fff5d8;
            color: #6b5312;
            font-size: 13px;
            line-height: 1.65;
        }

        .notice-danger {
            background: #fdeaea;
            color: #a32020;
        }

        .notice-info {
            background: #eef4fb;
            color: #294e73;
        }

        .alert {
            padding: 13px 15px;
            border-radius: 9px;
            margin-bottom: 16px;
            font-size: 13px;
            line-height: 1.6;
        }

        .alert-success {
            background: #e7f6ec;
            color: #236b3a;
        }

        .alert-error {
            background: #fdeaea;
            color: #a32020;
        }

        /* UPLOAD */
        .upload-block {
            margin-top: 18px;
            padding-top: 18px;
            border-top: 1px solid var(--line);
        }

        .upload-block h3 {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0 0 4px;
            color: var(--navy);
            font-size: 15px;
        }

        .upload-block h3 i {
            color: var(--gold);
        }

        .upload-form {
            margin-top: 12px;
        }

        .upload-form input[type="file"] {
            display: block;
            width: 100%;
            padding: 11px;
            border: 1px solid #d9e0e8;
            border-radius: 8px;
            margin-bottom: 10px;
            background: #ffffff;
            font-family: inherit;
            font-size: 13px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            border-radius: 9px;
            padding: 12px 18px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.2;
            cursor: pointer;
            transition: background .15s ease, transform .15s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .btn-primary {
            background: var(--navy);
            color: #ffffff;
        }

        .btn-primary:hover {
            background: var(--navy-soft);
        }

        .proof-preview {
            display: block;
            width: 100%;
            max-width: 420px;
            max-height: 520px;
            object-fit: contain;
            border: 1px solid var(--line);
            border-radius: 10px;
            margin: 12px 0;
            background: #f8fafc;
        }

        .proof-link {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin: 6px 0 12px;
            color: var(--navy);
            font-size: 13px;
            font-weight: 700;
            text-decoration: underline;
        }

        .proof-empty {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.6;
        }

        @media (max-width: 720px) {
            header {
                flex-direction: column;
                gap: 0;
                padding: 10px 5%;
            }

            header nav {
                gap: 20px;
                flex-wrap: wrap;
                padding-bottom: 6px;
            }

            header nav a {
                padding: 8px 0;
                font-size: 13px;
            }

            .logo {
                min-width: 0;
            }

            .page-wrap {
                padding: 20px 14px 52px;
            }

            .page-head h1 {
                font-size: 23px;
            }

            .card {
                padding: 20px;
            }

            .order-total {
                text-align: left;
            }

            .order-total .meta-total {
                font-size: 23px;
            }

            .info-row {
                gap: 12px;
            }

            .steps {
                margin-bottom: 22px;
            }

            .step {
                min-width: 56px;
                font-size: 10px;
            }

            .circle {
                width: 25px;
                height: 25px;
                font-size: 11px;
            }

            .line {
                max-width: 38px;
                margin-bottom: 21px;
            }
        }

        @media (max-width: 480px) {
            .top-center,
            .top-right {
                display: none;
            }

            .pay-row {
                align-items: flex-start;
            }

            .meta-code {
                font-size: 19px;
            }

            .step {
                min-width: 50px;
            }

            .line {
                max-width: 20px;
            }
        }
    </style>
</head>

<body>

<div class="top-bar">
    <div class="top-left">
        <i class="fas fa-location-dot"></i>
        <span>Jl. Raya Tengah No. 1, Gedong, Pasar Rebo, Jakarta Timur</span>
    </div>

    <div class="top-center">
        <i class="fas fa-clock"></i>
        <span>Buka 24 Jam</span>
    </div>

    <div class="top-right">
        <i class="fas fa-phone"></i>
        <span>0812 3456 7890</span>
    </div>
</div>

<header>
    <a href="index.php" class="logo">
        <img src="images/logo.jpeg" alt="Logo Warung">
        <div>
            Warung Sembako
            <span>Ica Barokah</span>
        </div>
    </a>

    <nav>
        <a href="index.php">Beranda</a>
        <a href="produk.php">Produk</a>
        <a href="tentang.php">Tentang Kami</a>
        <a href="kontak.php">Kontak</a>
    </nav>
</header>

<main class="page-wrap">

    <a class="back-link" href="akun.php?tab=pesanan">
        ◄ Kembali ke Pesanan Saya
    </a>

    <div class="page-head">
        <h1>Konfirmasi Pesanan</h1>
        <p>
            Pesanan berhasil dibuat. Silakan selesaikan pembayaran sesuai
            metode yang dipilih.
        </p>
    </div>

    <div class="steps" aria-label="Tahapan checkout">
        <div class="step done">
            <span class="circle">✓</span>
            <span>Keranjang</span>
        </div>

        <span class="line done"></span>

        <div class="step done">
            <span class="circle">✓</span>
            <span>Alamat</span>
        </div>

        <span class="line done"></span>

        <div class="step done">
            <span class="circle">✓</span>
            <span>Pengiriman</span>
        </div>

        <span class="line done"></span>

        <div class="step active">
            <span class="circle">4</span>
            <span>Pembayaran</span>
        </div>
    </div>

    <!-- NOMOR PESANAN & TOTAL -->
    <section class="card">
        <div class="order-top">
            <div>
                <span class="meta-label">Nomor Pesanan</span>
                <div class="meta-code"><?= aman($order['order_code']) ?></div>
                <div class="meta-date">
                    <i class="far fa-calendar-days"></i>
                    <?= aman(formatTanggalPesanan($order['ordered_at'] ?? '')) ?>
                </div>
            </div>

            <div class="order-total">
                <span class="meta-label">Total Pembayaran</span>
                <div class="meta-total"><?= rupiah($order['total_amount']) ?></div>
            </div>
        </div>
    </section>

    <!-- INFORMASI PEMBAYARAN -->
    <section class="card">
        <h2 class="card-title">
            <i class="fas fa-wallet"></i>
            Informasi Pembayaran
        </h2>

        <p class="card-subtitle">
            Selesaikan pembayaran sesuai metode yang Anda pilih saat checkout.
        </p>

        <?php if ($upload_success !== ''): ?>
            <div class="alert alert-success" style="margin-top:16px;margin-bottom:0;">
                <?= aman($upload_success) ?>
            </div>
        <?php endif; ?>

        <?php if ($upload_error !== ''): ?>
            <div class="alert alert-error" style="margin-top:16px;margin-bottom:0;">
                <?= aman($upload_error) ?>
            </div>
        <?php endif; ?>

        <div class="info-grid">
            <div class="info-row">
                <span class="info-label">Metode Pembayaran</span>
                <span class="info-value"><?= aman($metode_pembayaran_label) ?></span>
            </div>

            <div class="info-row">
                <span class="info-label">Status Pembayaran</span>
                <span class="info-value">
                    <span class="badge <?= aman($payment_badge_class) ?>">
                        <?= aman($payment_status_label) ?>
                    </span>
                </span>
            </div>
        </div>

        <?php if ($method === 'bank_transfer'): ?>

            <p class="pay-desc">
                Silakan transfer ke salah satu rekening toko berikut
                sesuai total pembayaran di atas.
            </p>

            <div class="pay-list">
                <?php foreach ($banks as $nama => $nomor): ?>
                    <div class="pay-row">
                        <div>
                            <strong><?= aman($nama) ?></strong>
                            <div class="pay-number"><?= aman($nomor) ?></div>
                        </div>

                        <button
                            type="button"
                            class="copy-btn"
                            onclick="salinNomor('<?= aman($nomor) ?>')"
                        >
                            <i class="fas fa-copy"></i>
                            Salin
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>

            <p class="pay-footnote">
                Pastikan nominal transfer sama dengan total pembayaran.
                Simpan bukti transfer untuk diunggah pada kolom di bawah.
            </p>

        <?php elseif ($method === 'e_wallet'): ?>

            <p class="pay-desc">
                Pilih layanan e-wallet berikut, lalu kirim ke nomor tujuan toko
                sesuai total pembayaran di atas.
            </p>

            <div class="pay-list">
                <?php foreach ($ewallets as $nama => $nomor): ?>
                    <div class="pay-row">
                        <div>
                            <strong><?= aman($nama) ?></strong>
                            <div class="pay-number"><?= aman($nomor) ?></div>
                        </div>

                        <button
                            type="button"
                            class="copy-btn"
                            onclick="salinNomor('<?= aman($nomor) ?>')"
                        >
                            <i class="fas fa-copy"></i>
                            Salin
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>

            <p class="pay-footnote">
                Simpan bukti transfer untuk diunggah pada kolom di bawah.
            </p>

        <?php elseif ($method === 'qris'): ?>

            <p class="pay-desc">
                Buka aplikasi pembayaran yang mendukung QRIS,
                lalu pindai kode berikut.
            </p>

            <img
                class="qris"
                src="assets/qris.jpeg"
                alt="Kode QRIS pembayaran toko"
                onerror="this.style.display='none'; document.getElementById('qrisError').style.display='block';"
            >

            <div id="qrisError" class="notice" style="display:none">
                Gambar QRIS tidak ditemukan. Pastikan file QRIS berada di
                folder <strong>assets</strong> dengan nama
                <strong>qris.jpeg</strong>.
            </div>

            <p class="pay-footnote" style="text-align:center">
                Nominal pembayaran:
                <strong><?= rupiah($order['total_amount']) ?></strong>
            </p>

        <?php elseif ($method === 'cod'): ?>

            <div class="notice notice-info" style="margin-top:16px;">
                Pembayaran dilakukan saat pesanan diterima (COD).
                Siapkan uang tunai sebesar
                <strong><?= rupiah($order['total_amount']) ?></strong>.
            </div>

        <?php else: ?>

            <div class="notice" style="margin-top:16px;">
                Metode pembayaran <strong><?= aman($order['payment_method']) ?></strong>
                belum dikenali oleh halaman ini. Silakan hubungi toko
                atau periksa pilihan metode di halaman checkout.
            </div>

        <?php endif; ?>

        <!-- BUKTI PEMBAYARAN -->
        <?php if ($payment): ?>
            <div class="upload-block">
                <h3>
                    <i class="fas fa-cloud-arrow-up"></i>
                    Bukti Pembayaran
                </h3>

                <?php
                $bukti = (string) ($payment['payment_proof'] ?? '');
                $bukti_url = '';

                if ($bukti !== '') {
                    if (strpos($bukti, 'uploads/') === 0) {
                        $bukti_url = '../' . $bukti;
                    } else {
                        $bukti_url = '../uploads/pembayaran/' . basename($bukti);
                    }
                }
                ?>

                <?php if ($bukti_url !== ''): ?>

                    <?php
                    $ekstensi_bukti = strtolower(
                        pathinfo($bukti_url, PATHINFO_EXTENSION)
                    );
                    ?>

                    <?php if (in_array($ekstensi_bukti, ['jpg', 'jpeg', 'png', 'webp'], true)): ?>
                        <img
                            class="proof-preview"
                            src="<?= aman($bukti_url) ?>"
                            alt="Bukti pembayaran"
                        >
                    <?php endif; ?>

                    <a
                        class="proof-link"
                        href="<?= aman($bukti_url) ?>"
                        target="_blank"
                        rel="noopener"
                    >
                        <i class="fas fa-paperclip"></i>
                        Lihat bukti pembayaran
                    </a>

                <?php elseif ($payment['status'] !== 'failed'): ?>

                    <p class="proof-empty">
                        Belum ada bukti pembayaran yang diunggah.
                    </p>

                <?php endif; ?>

                <?php if ($method !== 'cod' && in_array($payment['status'], ['paid', 'failed'], true)): ?>

                    <?php if ($payment['status'] === 'failed'): ?>
                        <div class="notice notice-danger">
                            Pembayaran pesanan ini ditolak. Bukti pembayaran
                            tidak dapat diunggah ulang. Silakan hubungi toko
                            jika Anda memerlukan bantuan.
                        </div>
                    <?php endif; ?>

                <?php elseif ($order_status === 'cancelled'): ?>

                    <div class="notice notice-danger">
                        Pesanan ini sudah dibatalkan. Bukti pembayaran
                        tidak dapat diunggah.
                    </div>

                <?php elseif ($method !== 'cod'): ?>

                    <form
                        method="POST"
                        enctype="multipart/form-data"
                        class="upload-form"
                    >
                        <p class="proof-empty" style="margin-top:0;">
                            Unggah foto/screenshot bukti transfer
                            (JPG, PNG, WEBP, atau PDF, maksimal 5 MB).
                        </p>

                        <input
                            type="file"
                            name="bukti"
                            accept="image/jpeg,image/png,image/webp,application/pdf"
                            required
                        >

                        <button
                            type="submit"
                            name="upload_bukti"
                            class="btn btn-primary"
                            onclick="return confirm('Unggah bukti pembayaran ini?')"
                        >
                            <i class="fas fa-cloud-arrow-up"></i>
                            Unggah Bukti Pembayaran
                        </button>
                    </form>

                <?php elseif ($method === 'cod'): ?>

                    <div class="notice">
                        Pembayaran COD dilakukan saat pesanan diterima,
                        sehingga tidak memerlukan bukti transfer.
                    </div>

                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

</main>

<script>
function salinNomor(nomor) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(nomor)
            .then(function () {
                alert('Nomor berhasil disalin.');
            })
            .catch(function () {
                salinAlternatif(nomor);
            });
    } else {
        salinAlternatif(nomor);
    }
}

function salinAlternatif(nomor) {
    const input = document.createElement('textarea');

    input.value = nomor;
    input.style.position = 'fixed';
    input.style.opacity = '0';

    document.body.appendChild(input);
    input.select();

    try {
        const berhasil = document.execCommand('copy');

        if (berhasil) {
            alert('Nomor berhasil disalin.');
        } else {
            alert('Silakan salin nomor ini: ' + nomor);
        }
    } catch (error) {
        alert('Silakan salin nomor ini: ' + nomor);
    }

    input.remove();
}
</script>

</body>
</html>
