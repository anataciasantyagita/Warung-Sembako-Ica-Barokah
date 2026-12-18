<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Halaman hanya dapat diakses oleh pembeli yang sudah login.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$order_code = trim((string) ($_GET['order_code'] ?? ''));

// =====================================================
// FUNGSI BANTUAN
// =====================================================

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka)
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

function formatWaktu($nilai)
{
    if (empty($nilai)) {
        return '';
    }

    $waktu = strtotime((string) $nilai);

    return $waktu ? date('d/m/Y H:i', $waktu) : '';
}

function labelStatusPesanan($status)
{
    $daftar = [
        'pending' => 'Menunggu Pembayaran',
        'confirmed' => 'Dikonfirmasi',
        'processing' => 'Diproses',
        'shipped' => 'Dikirim',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan'
    ];

    return $daftar[$status] ?? ucfirst((string) $status);
}

function labelStatusPembayaran($status)
{
    $daftar = [
        'pending' => 'Menunggu Verifikasi',
        'paid' => 'Lunas',
        'failed' => 'Ditolak',
        'refunded' => 'Dikembalikan'
    ];

    return $daftar[$status] ?? ucfirst((string) $status);
}

function labelStatusPengiriman($status)
{
    $daftar = [
        'pending' => 'Menunggu Packing',
        'processing' => 'Sedang Packing',
        'shipped' => 'Dikirim',
        'delivered' => 'Diterima',
        'failed' => 'Gagal'
    ];

    return $daftar[$status] ?? ucfirst((string) $status);
}

function labelMetodePembayaran($metode)
{
    $daftar = [
        'COD' => 'COD (Bayar di Tempat)',
        'bank_transfer' => 'Transfer Bank',
        'e_wallet' => 'E-Wallet',
        'qris' => 'QRIS',
        'transfer' => 'Transfer Bank'
    ];

    return $daftar[$metode] ?? ucfirst((string) $metode);
}

function kelasStatus($status)
{
    if (in_array($status, ['completed', 'delivered', 'paid'], true)) {
        return 'success';
    }

    if (in_array($status, ['cancelled', 'failed'], true)) {
        return 'danger';
    }

    if (in_array($status, ['processing', 'shipped'], true)) {
        return 'info';
    }

    return 'warning';
}

function ambilCatatanPesanan($notes, $label)
{
    if (preg_match(
        '/^' . preg_quote($label, '/') . ':\s*(.+)$/mi',
        (string) $notes,
        $cocok
    )) {
        return trim($cocok[1]);
    }

    return '';
}

// =====================================================
// AMBIL PESANAN MILIK PENGGUNA YANG SEDANG LOGIN
// =====================================================

$order = null;
$items = [];
$error_message = '';
$error_items = '';

if ($order_code === '') {
    $error_message = 'Kode pesanan tidak ditemukan. Silakan buka halaman ini melalui riwayat pesanan Anda.';
} else {
    $stmt = $conn->prepare(
        "SELECT
            o.order_id,
            o.order_code,
            o.subtotal,
            o.shipping_cost,
            o.discount,
            o.total_amount,
            o.payment_method,
            o.payment_status,
            o.order_status,
            o.notes,
            o.ordered_at,
            o.updated_at,
            d.delivery_id,
            d.recipient_name,
            d.recipient_phone,
            d.delivery_address,
            d.tracking_number,
            d.status AS delivery_status,
            d.shipped_at,
            d.delivered_at,
            d.shipping_cost AS delivery_shipping_cost,
            sm.name AS shipping_method_name,
            pay.payment_id,
            pay.method AS payment_record_method,
            pay.amount AS payment_amount,
            pay.payment_proof,
            pay.status AS payment_record_status,
            pay.paid_at,
            u.name AS customer_name,
            u.email AS customer_email,
            u.phone AS customer_phone,
            CONCAT_WS(
                ', ',
                NULLIF(u.address, ''),
                NULLIF(u.kecamatan, ''),
                NULLIF(u.kota, ''),
                NULLIF(u.provinsi, ''),
                NULLIF(u.kode_pos, '')
            ) AS customer_address
         FROM orders o
         INNER JOIN users u
            ON u.user_id = o.user_id
         LEFT JOIN deliveries d
            ON d.order_id = o.order_id
         LEFT JOIN shipping_methods sm
            ON sm.shipping_method_id = d.shipping_method_id
         LEFT JOIN payments pay
            ON pay.order_id = o.order_id
         WHERE o.order_code = ?
           AND o.user_id = ?
         LIMIT 1"
    );

    if (!$stmt) {
        $error_message = 'Terjadi kesalahan saat mengambil data pesanan.';
    } else {
        $stmt->bind_param('si', $order_code, $user_id);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$order) {
            http_response_code(404);
            $error_message = 'Pesanan tidak ditemukan atau bukan milik akun Anda.';
        }
    }
}

// =====================================================
// AMBIL RINCIAN PRODUK
// =====================================================

if ($order) {
    $stmt = $conn->prepare(
        "SELECT
            oi.product_id,
            oi.product_name,
            oi.price,
            oi.quantity,
            oi.subtotal,
            pr.image
         FROM order_items oi
         LEFT JOIN products pr
            ON pr.product_id = oi.product_id
         WHERE oi.order_id = ?
         ORDER BY oi.order_item_id ASC"
    );

    if ($stmt) {
        $order_id = (int) $order['order_id'];
        $stmt->bind_param('i', $order_id);
        $stmt->execute();
        $hasil_items = $stmt->get_result();

        while ($item = $hasil_items->fetch_assoc()) {
            $items[] = $item;
        }

        $stmt->close();
    } else {
        $error_items = 'Rincian produk gagal dimuat.';
    }
}

// =====================================================
// DATA TAMPILAN
// =====================================================

$notes = (string) ($order['notes'] ?? '');

$payment_status = (string) ($order['payment_status'] ?? 'pending');
$order_status = (string) ($order['order_status'] ?? 'pending');
$delivery_status = (string) ($order['delivery_status'] ?? '');

$metode_pembayaran = (string) ($order['payment_method'] ?? '');

if ($metode_pembayaran === '' && !empty($order['payment_record_method'])) {
    $metode_pembayaran = (string) $order['payment_record_method'];
}

$metode_pengiriman = ambilCatatanPesanan($notes, 'Metode pengiriman');

if ($metode_pengiriman === '') {
    $metode_pengiriman = trim((string) ($order['shipping_method_name'] ?? ''));
}

if ($metode_pengiriman === '' && !empty($order['delivery_id'])) {
    $metode_pengiriman = 'Pengiriman Toko';
}

if ($metode_pengiriman === '') {
    $metode_pengiriman = 'Belum ditentukan';
}

$nama_penerima = trim((string) ($order['recipient_name'] ?? ''));

if ($nama_penerima === '') {
    $nama_penerima = ambilCatatanPesanan($notes, 'Penerima');
}

if ($nama_penerima === '') {
    $nama_penerima = (string) ($order['customer_name'] ?? '');
}

$telepon_penerima = trim((string) ($order['recipient_phone'] ?? ''));

if ($telepon_penerima === '') {
    $telepon_penerima = ambilCatatanPesanan($notes, 'Telepon');
}

if ($telepon_penerima === '') {
    $telepon_penerima = (string) ($order['customer_phone'] ?? '');
}

$alamat_pengiriman = trim((string) ($order['delivery_address'] ?? ''));

if ($alamat_pengiriman === '') {
    $alamat_pengiriman = ambilCatatanPesanan($notes, 'Alamat');
}

if ($alamat_pengiriman === '') {
    $alamat_pengiriman = (string) ($order['customer_address'] ?? '');
}

if ($alamat_pengiriman === '') {
    $alamat_pengiriman = 'Alamat belum tersedia.';
}

$nomor_resi = trim((string) ($order['tracking_number'] ?? ''));

// =====================================================
// TIMELINE PESANAN
// =====================================================
//
// Status diambil langsung dari orders, deliveries, dan payments.
// Perubahan yang dilakukan admin pada pengiriman otomatis mengikuti
// status terbaru dari database.

$is_cancelled = ($order_status === 'cancelled');
$payment_paid = ($payment_status === 'paid');

$order_rank = [
    'pending' => 0,
    'confirmed' => 1,
    'processing' => 1,
    'shipped' => 2,
    'completed' => 3,
    'cancelled' => 0
];

$delivery_rank = [
    'pending' => 0,
    'processing' => 1,
    'shipped' => 2,
    'delivered' => 3,
    'failed' => 0
];

$progress_rank = max(
    $order_rank[$order_status] ?? 0,
    $delivery_rank[$delivery_status] ?? 0
);

// Pembayaran yang sudah lunas menandakan tahap pertama selesai.
if ($payment_paid) {
    $progress_rank = max($progress_rank, 1);
}

if ($progress_rank >= 3) {
    $current_stage = 4;
} elseif ($progress_rank >= 2) {
    $current_stage = 3;
} elseif ($progress_rank >= 1) {
    $current_stage = 2;
} else {
    $current_stage = 1;
}

if ($is_cancelled) {
    $current_stage = 0;
}

$tahapan = [
    1 => [
        'title' => 'Menunggu Pembayaran',
        'icon' => 'fa-wallet',
        'time_label' => 'Pesanan dibuat',
        'time' => (string) ($order['ordered_at'] ?? '')
    ],
    2 => [
        'title' => 'Diproses',
        'icon' => 'fa-box-open',
        'time_label' => 'Pembayaran diverifikasi',
        'time' => (string) ($order['paid_at'] ?? '')
    ],
    3 => [
        'title' => 'Dikirim',
        'icon' => 'fa-truck-fast',
        'time_label' => 'Dikirim',
        'time' => (string) ($order['shipped_at'] ?? '')
    ],
    4 => [
        'title' => 'Selesai / Diterima',
        'icon' => 'fa-circle-check',
        'time_label' => 'Diterima',
        'time' => (string) ($order['delivered_at'] ?? '')
    ]
];

// Waktu cadangan.
//
// Jika status sudah berubah tetapi kolom waktu khusus (paid_at,
// shipped_at, delivered_at) belum terisi, gunakan updated_at pesanan
// sebagai perkiraan waktu perubahan status terakhir. Dengan begitu
// setiap tahap yang sudah tercapai tetap menampilkan waktu, bukan
// "Waktu belum tersedia".
$waktu_perubahan_terakhir = (string) ($order['updated_at'] ?? '');

if ($tahapan[2]['time'] === ''
    && $payment_status === 'paid'
    && $waktu_perubahan_terakhir !== '') {
    $tahapan[2]['time'] = $waktu_perubahan_terakhir;
}

if ($tahapan[3]['time'] === ''
    && (in_array($order_status, ['shipped', 'completed'], true)
        || in_array($delivery_status, ['shipped', 'delivered'], true))
    && $waktu_perubahan_terakhir !== '') {
    $tahapan[3]['time'] = $waktu_perubahan_terakhir;
}

if ($tahapan[4]['time'] === ''
    && ($order_status === 'completed' || $delivery_status === 'delivered')
    && $waktu_perubahan_terakhir !== '') {
    $tahapan[4]['time'] = $waktu_perubahan_terakhir;
}

$current_label = 'Menunggu Pembayaran';

if ($is_cancelled) {
    $current_label = 'Pesanan Dibatalkan';
} elseif ($current_stage > 0) {
    $current_label = $tahapan[$current_stage]['title'];
}

if ($is_cancelled) {
    $current_description = 'Pesanan ini telah dibatalkan. Silakan hubungi admin jika membutuhkan bantuan.';
} elseif ($current_stage === 1) {
    if (!empty($order['payment_proof'])) {
        $current_description = 'Bukti pembayaran sudah diunggah dan sedang menunggu verifikasi admin.';
    } elseif ($payment_status === 'failed') {
        $current_description = 'Pembayaran sebelumnya ditolak. Silakan unggah ulang bukti pembayaran dari riwayat pesanan.';
    } else {
        $current_description = 'Pesanan sudah dibuat dan menunggu pembayaran dikonfirmasi oleh admin.';
    }
} elseif ($current_stage === 2) {
    $current_description = 'Pesanan sedang disiapkan dan dikemas oleh admin.';
} elseif ($current_stage === 3) {
    $current_description = 'Pesanan sedang dalam perjalanan menuju alamat tujuan.';
} else {
    $current_description = 'Pesanan telah diterima. Terima kasih telah berbelanja di Warung Sembako Ica Barokah.';
}

if ($is_cancelled) {
    $current_tone = 'danger';
} elseif ($current_stage === 1) {
    $current_tone = 'warning';
} elseif ($current_stage === 2) {
    $current_tone = 'info';
} elseif ($current_stage === 3) {
    $current_tone = 'shipping';
} else {
    $current_tone = 'success';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lacak Pesanan - Warung Sembako Ica Barokah</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            color: #102d4a;
            background: #f8f9fb;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        /* TOP BAR */
        .top-bar {
            width: 100%;
            height: 45px;
            background: #102b48;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 6%;
            font-size: 12px;
        }

        .top-left,
        .top-center,
        .top-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .top-bar span {
            color: #ffffff;
        }

        /* HEADER */
        header {
            width: 100%;
            min-height: 78px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 6%;
            border-bottom: 1px solid #eeeeee;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 7px;
            text-decoration: none;
            color: #102b48;
            font-size: 20px;
            font-weight: 700;
            line-height: 1.1;
            min-width: 210px;
            flex-shrink: 0;
        }

        .logo img {
            width: 46px;
            height: 46px;
            object-fit: contain;
        }

        .logo span {
            display: block;
            color: #d29a2e;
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
            text-decoration: none;
            color: #172f4d;
            font-size: 14px;
            font-weight: 600;
            padding: 30px 0;
            white-space: nowrap;
        }

        header nav a:hover {
            color: #d29a2e;
        }

        header nav a.active::after {
            content: "";
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 32px;
            height: 3px;
            transform: translateX(-50%);
            background: #d29a2e;
            border-radius: 5px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 320px;
            justify-content: flex-end;
            flex-shrink: 0;
        }

        .login-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #102b48;
            color: white;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            line-height: 1;
        }

        .login-btn:hover {
            background: #1d456d;
        }

        /* KONTEN */
        .page-container {
            max-width: 1120px;
            margin: 32px auto 55px;
            padding: 0 20px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
            color: #102b48;
            font-size: 13px;
            font-weight: 700;
            transition: 0.2s;
        }

        .back-link:hover {
            color: #d29a2e;
        }

        .page-title {
            margin: 0 0 8px;
            font-size: 28px;
            line-height: 1.25;
        }

        .page-description {
            margin: 0 0 24px;
            color: #64748b;
            font-size: 14px;
            line-height: 1.7;
        }

        .detail-card {
            background: #ffffff;
            border: 1px solid #e8edf2;
            border-radius: 16px;
            box-shadow: 0 6px 24px rgba(16, 45, 74, 0.05);
            margin-bottom: 22px;
            overflow: hidden;
        }

        /* HEADER PESANAN */
        .track-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
            padding: 24px 26px;
            background: linear-gradient(135deg, #ffffff 55%, #fdf8ec 100%);
            border-bottom: 1px solid #edf1f5;
        }

        .track-label {
            display: block;
            margin-bottom: 7px;
            color: #718096;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        .track-code {
            color: #102b48;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: 0.2px;
            overflow-wrap: anywhere;
        }

        .track-date {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 9px;
            color: #64748b;
            font-size: 13px;
        }

        .track-date i {
            color: #d29a2e;
        }

        .badge-row {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.35;
            white-space: nowrap;
        }

        .status-badge.success {
            background: #dcfce7;
            color: #166534;
        }

        .status-badge.warning {
            background: #fef3c7;
            color: #92400e;
        }

        .status-badge.info {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .status-badge.danger {
            background: #fee2e2;
            color: #991b1b;
        }

        /* STATUS SAAT INI */
        .current-banner {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin: 22px 26px 0;
            padding: 18px 20px;
            border: 1px solid transparent;
            border-radius: 13px;
        }

        .current-banner.warning {
            background: #fffaf0;
            border-color: #f3e0b5;
            color: #7c5a0f;
        }

        .current-banner.info {
            background: #eff6ff;
            border-color: #d5e5fb;
            color: #1d4e8a;
        }

        .current-banner.shipping {
            background: #eef3fa;
            border-color: #d9e3f1;
            color: #173f6b;
        }

        .current-banner.success {
            background: #effaf3;
            border-color: #cfeeda;
            color: #166534;
        }

        .current-banner.danger {
            background: #fff1f1;
            border-color: #f5d4d4;
            color: #a32020;
        }

        .current-icon {
            width: 50px;
            height: 50px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 21px;
            background: rgba(255, 255, 255, 0.78);
            box-shadow: 0 2px 8px rgba(16, 45, 74, 0.06);
        }

        .current-label {
            display: block;
            margin: 1px 0 5px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.7px;
            text-transform: uppercase;
            opacity: 0.72;
        }

        .current-title {
            margin: 0;
            font-size: 19px;
            font-weight: 800;
            line-height: 1.35;
        }

        .current-desc {
            margin: 6px 0 0;
            font-size: 13px;
            line-height: 1.65;
            opacity: 0.86;
        }

        /* RINGKASAN */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 13px;
            padding: 22px 26px 26px;
        }

        .summary-item {
            min-width: 0;
            padding: 14px 15px;
            background: #f8fafc;
            border: 1px solid #edf1f5;
            border-radius: 11px;
        }

        .summary-item span {
            display: block;
            margin-bottom: 7px;
            color: #718096;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .summary-item strong {
            display: block;
            color: #102d4a;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .summary-item.amount strong {
            font-size: 18px;
        }

        /* CARD UMUM */
        .card-pad {
            padding: 24px 26px;
        }

        .card-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
            color: #102d4a;
            font-size: 19px;
            line-height: 1.35;
        }

        .card-title i {
            color: #d29a2e;
            font-size: 18px;
        }

        .card-subtitle {
            margin: 7px 0 0;
            color: #718096;
            font-size: 13px;
            line-height: 1.65;
        }

        /* TIMELINE */
        .timeline {
            margin-top: 25px;
        }

        .timeline-item {
            position: relative;
            display: grid;
            grid-template-columns: 42px minmax(0, 1fr);
            gap: 16px;
            padding-bottom: 28px;
        }

        .timeline-item:last-child {
            padding-bottom: 0;
        }

        .timeline-item:not(:last-child)::before {
            content: "";
            position: absolute;
            top: 42px;
            bottom: 0;
            left: 20px;
            width: 2px;
            background: #e6ebf1;
        }

        .timeline-item.completed:not(:last-child)::before {
            background: #d7b25b;
        }

        .timeline-marker {
            position: relative;
            z-index: 1;
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border: 2px solid #e2e8f0;
            border-radius: 50%;
            background: #f8fafc;
            color: #94a3b8;
            font-size: 16px;
        }

        .timeline-item.completed .timeline-marker {
            background: #102b48;
            border-color: #102b48;
            color: #ffffff;
        }

        .timeline-item.current .timeline-marker {
            background: #d29a2e;
            border-color: #d29a2e;
            color: #ffffff;
            box-shadow: 0 0 0 6px rgba(210, 154, 46, 0.15);
        }

        .timeline-content {
            min-width: 0;
            padding-top: 1px;
        }

        .timeline-kicker {
            display: block;
            color: #94a3b8;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        .timeline-item.completed .timeline-kicker {
            color: #166534;
        }

        .timeline-item.current .timeline-kicker {
            color: #b7791f;
        }

        .timeline-title {
            margin: 3px 0 6px;
            color: #102d4a;
            font-size: 16px;
            font-weight: 700;
            line-height: 1.45;
        }

        .timeline-time {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 7px;
            padding: 4px 9px;
            background: #f5f7fa;
            border-radius: 20px;
            color: #64748b;
            font-size: 11px;
            line-height: 1.5;
        }

        .timeline-item.current .timeline-time {
            background: #fdf6e6;
            color: #9a6a12;
        }

        .timeline-desc {
            margin: 0;
            color: #718096;
            font-size: 13px;
            line-height: 1.65;
        }

        .timeline-item.upcoming .timeline-kicker,
        .timeline-item.upcoming .timeline-title,
        .timeline-item.upcoming .timeline-desc {
            color: #9aa6b5;
        }

        /* INFORMASI */
        .info-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
            gap: 22px;
            margin-bottom: 22px;
        }

        .info-layout .detail-card {
            margin-bottom: 0;
        }

        .info-list {
            display: grid;
            gap: 13px;
            margin-top: 19px;
        }

        .info-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            padding-bottom: 13px;
            border-bottom: 1px dashed #edf1f5;
        }

        .info-row:last-child {
            padding-bottom: 0;
            border-bottom: none;
        }

        .info-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            flex-shrink: 0;
            color: #718096;
            font-size: 12px;
            line-height: 1.65;
        }

        .info-label i {
            width: 14px;
            color: #b0bac7;
            text-align: center;
        }

        .info-value {
            color: #102d4a;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.65;
            text-align: right;
            overflow-wrap: anywhere;
        }

        .info-value.muted {
            color: #94a3b8;
            font-weight: 600;
        }

        .address-box {
            margin-top: 19px;
            padding: 15px 16px;
            background: #f8fafc;
            border: 1px solid #edf1f5;
            border-radius: 11px;
            color: #475569;
            font-size: 13px;
            line-height: 1.75;
            overflow-wrap: anywhere;
        }

        .address-box strong {
            display: block;
            margin-bottom: 5px;
            color: #102d4a;
            font-size: 12px;
        }

        /* RINCIAN PRODUK */
        .product-list {
            margin-top: 20px;
            border: 1px solid #edf1f5;
            border-radius: 12px;
            overflow: hidden;
        }

        .product-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 16px;
            align-items: center;
            padding: 15px 16px;
            border-bottom: 1px solid #f0f3f7;
        }

        .product-row:last-child {
            border-bottom: none;
        }

        .product-main {
            display: flex;
            align-items: center;
            gap: 13px;
            min-width: 0;
        }

        .product-thumb {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            overflow: hidden;
            background: #f8fafc;
            border: 1px solid #e8edf2;
            border-radius: 10px;
            color: #b6c0cd;
            font-size: 20px;
        }

        .product-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .product-info {
            min-width: 0;
        }

        .product-name {
            color: #102d4a;
            font-size: 14px;
            font-weight: 700;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .product-meta {
            margin-top: 5px;
            color: #718096;
            font-size: 12px;
            line-height: 1.6;
        }

        .product-subtotal {
            color: #102d4a;
            font-size: 14px;
            font-weight: 800;
            line-height: 1.5;
            text-align: right;
            white-space: nowrap;
        }

        .subtotal-label {
            display: block;
            margin-bottom: 2px;
            color: #94a3b8;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }

        .totals {
            display: grid;
            gap: 7px;
            max-width: 390px;
            margin: 19px 0 0 auto;
        }

        .total-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
        }

        .total-row span:last-child {
            color: #334155;
            font-weight: 700;
            white-space: nowrap;
        }

        .total-row.grand {
            margin-top: 5px;
            padding-top: 12px;
            border-top: 1px solid #e4e9ef;
            color: #102d4a;
            font-size: 17px;
            font-weight: 800;
        }

        .total-row.grand span:last-child {
            color: #102d4a;
            font-size: 18px;
        }

        .empty-note {
            margin-top: 18px;
            padding: 16px;
            border: 1px dashed #d9e0e8;
            border-radius: 10px;
            color: #718096;
            font-size: 13px;
            line-height: 1.7;
            text-align: center;
        }

        /* ERROR */
        .empty-card {
            max-width: 620px;
            margin: 35px auto;
            padding: 42px 28px;
            background: #ffffff;
            border: 1px solid #e8edf2;
            border-radius: 16px;
            box-shadow: 0 6px 24px rgba(16, 45, 74, 0.05);
            text-align: center;
        }

        .empty-icon {
            width: 70px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
            background: #fff7e8;
            border-radius: 50%;
            color: #d29a2e;
            font-size: 28px;
        }

        .empty-card h2 {
            margin: 0 0 10px;
            font-size: 21px;
        }

        .empty-card p {
            margin: 0 auto 22px;
            max-width: 460px;
            color: #718096;
            font-size: 13px;
            line-height: 1.75;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 18px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            color: #ffffff;
            background: #102d4a;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
        }

        .button:hover {
            background: #1d456d;
        }

        /* RESPONSIVE */
        @media (max-width: 1150px) {
            header nav {
                gap: 20px;
            }

            .header-right {
                min-width: auto;
            }

            .logo {
                min-width: 180px;
            }
        }

        @media (max-width: 900px) {
            header {
                height: auto;
                padding: 18px 5%;
                flex-wrap: wrap;
                gap: 15px;
            }

            .logo {
                min-width: auto;
            }

            header nav {
                order: 3;
                width: 100%;
                justify-content: center;
                gap: 24px;
            }

            header nav a {
                padding: 10px 0;
            }

            header nav a.active::after {
                display: none;
            }

            .header-right {
                min-width: auto;
            }

            .summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .info-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 650px) {
            .top-bar {
                display: none;
            }

            header {
                position: relative;
                padding: 18px 16px;
            }

            header nav {
                gap: 14px;
                flex-wrap: wrap;
            }

            header nav a {
                font-size: 12px;
            }

            .login-btn {
                padding: 10px 15px;
                font-size: 12px;
            }

            .page-container {
                margin-top: 24px;
                padding: 0 14px;
            }

            .page-title {
                font-size: 24px;
            }

            .track-head {
                padding: 20px;
            }

            .track-code {
                font-size: 20px;
            }

            .badge-row {
                justify-content: flex-start;
            }

            .current-banner {
                margin: 18px 20px 0;
                padding: 15px;
            }

            .current-icon {
                width: 42px;
                height: 42px;
                border-radius: 11px;
                font-size: 18px;
            }

            .current-title {
                font-size: 17px;
            }

            .summary-grid {
                grid-template-columns: 1fr;
                padding: 18px 20px 21px;
            }

            .card-pad {
                padding: 20px;
            }

            .card-title {
                font-size: 17px;
            }

            .info-row {
                flex-direction: column;
                gap: 5px;
            }

            .info-value {
                text-align: left;
            }

            .product-row {
                grid-template-columns: minmax(0, 1fr);
                gap: 10px;
            }

            .product-subtotal {
                padding-left: 73px;
                text-align: left;
            }

            .totals {
                max-width: 100%;
            }
        }
    </style>
</head>

<body>

<!-- TOP BAR -->
<div class="top-bar">
    <div class="top-left">
        𖡡
        <span>Jl. Raya Tengah No. 1, Gedong, Pasar Rebo, Jakarta Timur</span>
    </div>

    <div class="top-center">
        ⧗
        <span>Buka 24 Jam</span>
    </div>

    <div class="top-right">
        ☎
        <span>0812 3456 7890</span>
    </div>
</div>

<!-- HEADER -->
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

<main class="page-container">

    <a class="back-link" href="akun.php?tab=pesanan">
        ◄ Kembali ke Pesanan Saya
    </a>

    <h1 class="page-title">Lacak Pesanan</h1>
    <p class="page-description">
        Pantau perjalanan pesanan Anda, mulai dari pembayaran hingga pesanan diterima.
    </p>

    <?php if (!$order): ?>

        <section class="empty-card">
            <div class="empty-icon">
                <i class="fas fa-box-open"></i>
            </div>
            <h2>Pesanan Tidak Dapat Ditampilkan</h2>
            <p><?= e($error_message) ?></p>
            <a href="akun.php?tab=pesanan" class="button">
                <i class="fas fa-arrow-left"></i>
                Kembali ke Riwayat Pesanan
            </a>
        </section>

    <?php else: ?>

        <!-- RINGKASAN PESANAN -->
        <section class="detail-card">
            <div class="track-head">
                <div>
                    <span class="track-label">Kode Pesanan</span>
                    <div class="track-code"><?= e($order['order_code']) ?></div>
                    <div class="track-date">
                        <i class="fas fa-calendar-days"></i>
                        <?= e(formatWaktu($order['ordered_at'])) ?>
                    </div>
                </div>

                <div class="badge-row">
                    <span class="status-badge <?= e(kelasStatus($payment_status)) ?>">
                        <i class="fas fa-credit-card"></i>
                        <?= e(labelStatusPembayaran($payment_status)) ?>
                    </span>

                    <span class="status-badge <?= e(kelasStatus($order_status)) ?>">
                        <i class="fas fa-box"></i>
                        <?= e(labelStatusPesanan($order_status)) ?>
                    </span>

                    <?php if ($delivery_status !== ''): ?>
                        <span class="status-badge <?= e(kelasStatus($delivery_status)) ?>">
                            <i class="fas fa-truck-fast"></i>
                            <?= e(labelStatusPengiriman($delivery_status)) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="current-banner <?= e($current_tone) ?>">
                <div class="current-icon">
                    <i class="fas <?= $is_cancelled ? 'fa-circle-xmark' : $tahapan[$current_stage]['icon'] ?>"></i>
                </div>
                <div>
                    <span class="current-label">Status Saat Ini</span>
                    <h2 class="current-title"><?= e($current_label) ?></h2>
                    <p class="current-desc"><?= e($current_description) ?></p>
                </div>
            </div>

            <div class="summary-grid">
                <div class="summary-item amount">
                    <span>Total Pembayaran</span>
                    <strong><?= e(rupiah($order['total_amount'])) ?></strong>
                </div>

                <div class="summary-item">
                    <span>Metode Pembayaran</span>
                    <strong><?= e(labelMetodePembayaran($metode_pembayaran)) ?></strong>
                </div>

                <div class="summary-item">
                    <span>Metode Pengiriman</span>
                    <strong><?= e($metode_pengiriman) ?></strong>
                </div>

            </div>
        </section>

        <!-- TIMELINE -->
        <section class="detail-card card-pad">
            <h2 class="card-title">
                <i class="fas fa-route"></i>
                Perjalanan Pesanan
            </h2>
            <p class="card-subtitle">
                Status diperbarui otomatis berdasarkan data pesanan dan pengiriman terbaru.
            </p>

            <div class="timeline">
                <?php foreach ($tahapan as $nomor_tahap => $tahap): ?>
                    <?php
                    if ($is_cancelled) {
                        $state = 'upcoming';
                    } elseif ($nomor_tahap < $current_stage) {
                        $state = 'completed';
                    } elseif ($nomor_tahap === $current_stage) {
                        $state = $nomor_tahap === 4 ? 'current completed' : 'current';
                    } else {
                        $state = 'upcoming';
                    }

                    $marker_icon = strpos($state, 'completed') !== false
                        ? 'fa-check'
                        : $tahap['icon'];

                    if ($nomor_tahap === 1) {
                        if ($state === 'completed' || strpos($state, 'completed') !== false) {
                            $deskripsi = 'Pembayaran telah diverifikasi oleh admin.';
                        } elseif (!empty($order['payment_proof'])) {
                            $deskripsi = 'Bukti pembayaran sudah diunggah dan menunggu verifikasi admin.';
                        } else {
                            $deskripsi = 'Pesanan dibuat dan menunggu pembayaran.';
                        }
                    } elseif ($nomor_tahap === 2) {
                        if ($state === 'completed' || strpos($state, 'completed') !== false) {
                            $deskripsi = 'Pesanan telah selesai diproses dan dikemas.';
                        } elseif ($state === 'current') {
                            $deskripsi = 'Pesanan sedang disiapkan dan dikemas oleh admin.';
                        } else {
                            $deskripsi = 'Pesanan akan diproses setelah pembayaran diverifikasi.';
                        }
                    } elseif ($nomor_tahap === 3) {
                        if ($state === 'completed' || strpos($state, 'completed') !== false) {
                            $deskripsi = 'Pesanan telah sampai di alamat tujuan.';
                        } elseif ($state === 'current') {
                            $deskripsi = 'Pesanan sedang dalam perjalanan menuju alamat tujuan.';
                        } else {
                            $deskripsi = 'Pesanan akan dikirim setelah selesai diproses.';
                        }
                    } else {
                        if ($state === 'current completed' || $state === 'completed') {
                            $deskripsi = 'Pesanan telah diterima. Terima kasih telah berbelanja.';
                        } elseif ($state === 'current') {
                            $deskripsi = 'Pesanan sedang menuju proses akhir penerimaan.';
                        } else {
                            $deskripsi = 'Pesanan akan selesai setelah diterima.';
                        }
                    }

                    $waktu_tahap = formatWaktu($tahap['time']);
                    ?>

                    <div class="timeline-item <?= e($state) ?>">
                        <div class="timeline-marker">
                            <i class="fas <?= e($marker_icon) ?>"></i>
                        </div>

                        <div class="timeline-content">
                            <span class="timeline-kicker">
                                Tahap <?= (int) $nomor_tahap ?>
                            </span>
                            <h3 class="timeline-title"><?= e($tahap['title']) ?></h3>

                            <div class="timeline-time">
                                <i class="far fa-clock"></i>
                                <?php if ($waktu_tahap !== ''): ?>
                                    <?= e($tahap['time_label']) ?> &middot; <?= e($waktu_tahap) ?>
                                <?php else: ?>
                                    Waktu belum tersedia
                                <?php endif; ?>
                            </div>

                            <p class="timeline-desc"><?= e($deskripsi) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- INFORMASI PENERIMA & PENGIRIMAN -->
        <div class="info-layout">
            <section class="detail-card card-pad">
                <h2 class="card-title">
                    <i class="fas fa-location-dot"></i>
                    Informasi Penerima
                </h2>

                <div class="info-list">
                    <div class="info-row">
                        <span class="info-label">
                            <i class="fas fa-user"></i>
                            Nama Penerima
                        </span>
                        <span class="info-value"><?= e($nama_penerima) ?></span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">
                            <i class="fas fa-phone"></i>
                            Nomor Telepon
                        </span>
                        <span class="info-value"><?= e($telepon_penerima !== '' ? $telepon_penerima : '-') ?></span>
                    </div>
                </div>

                <div class="address-box">
                    <strong>Alamat Pengiriman</strong>
                    <?= nl2br(e($alamat_pengiriman)) ?>
                </div>
            </section>

            <section class="detail-card card-pad">
                <h2 class="card-title">
                    <i class="fas fa-receipt"></i>
                    Pembayaran &amp; Pengiriman
                </h2>

                <div class="info-list">
                    <div class="info-row">
                        <span class="info-label">
                            <i class="fas fa-calendar-days"></i>
                            Tanggal Pesanan
                        </span>
                        <span class="info-value"><?= e(formatWaktu($order['ordered_at'])) ?></span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">
                            <i class="fas fa-credit-card"></i>
                            Metode Pembayaran
                        </span>
                        <span class="info-value"><?= e(labelMetodePembayaran($metode_pembayaran)) ?></span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">
                            <i class="fas fa-circle-check"></i>
                            Status Pembayaran
                        </span>
                        <span class="status-badge <?= e(kelasStatus($payment_status)) ?>">
                            <?= e(labelStatusPembayaran($payment_status)) ?>
                        </span>
                    </div>

                    <div class="info-row">
                        <span class="info-label">
                            <i class="fas fa-truck-fast"></i>
                            Metode Pengiriman
                        </span>
                        <span class="info-value"><?= e($metode_pengiriman) ?></span>
                    </div>

                    <?php if ($delivery_status !== ''): ?>
                        <div class="info-row">
                            <span class="info-label">
                                <i class="fas fa-box"></i>
                                Status Pengiriman
                            </span>
                            <span class="status-badge <?= e(kelasStatus($delivery_status)) ?>">
                                <?= e(labelStatusPengiriman($delivery_status)) ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <!-- RINCIAN PRODUK -->
        <section class="detail-card card-pad">
            <h2 class="card-title">
                <i class="fas fa-basket-shopping"></i>
                Rincian Produk
            </h2>
            <p class="card-subtitle">
                Produk yang Anda pesan pada transaksi ini.
            </p>

            <?php if ($error_items !== ''): ?>
                <div class="empty-note"><?= e($error_items) ?></div>
            <?php elseif (count($items) === 0): ?>
                <div class="empty-note">Rincian produk tidak tersedia.</div>
            <?php else: ?>
                <div class="product-list">
                    <?php foreach ($items as $item): ?>
                        <?php
                        $nama_file_gambar = trim((string) ($item['image'] ?? ''));
                        $nama_file_gambar = $nama_file_gambar !== ''
                            ? basename($nama_file_gambar)
                            : '';
                        $url_gambar = '';

                        if ($nama_file_gambar !== ''
                            && is_file(__DIR__ . '/images/' . $nama_file_gambar)) {
                            $url_gambar = 'images/' . rawurlencode($nama_file_gambar);
                        }
                        ?>

                        <div class="product-row">
                            <div class="product-main">
                                <div class="product-thumb">
                                    <?php if ($url_gambar !== ''): ?>
                                        <img
                                            src="<?= e($url_gambar) ?>"
                                            alt="<?= e($item['product_name']) ?>"
                                        >
                                    <?php else: ?>
                                        <i class="fas fa-box"></i>
                                    <?php endif; ?>
                                </div>

                                <div class="product-info">
                                    <div class="product-name"><?= e($item['product_name']) ?></div>
                                    <div class="product-meta">
                                        <?= (int) $item['quantity'] ?> &times;
                                        <?= e(rupiah($item['price'])) ?>
                                    </div>
                                </div>
                            </div>

                            <div class="product-subtotal">
                                <span class="subtotal-label">Subtotal</span>
                                <?= e(rupiah($item['subtotal'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="totals">
                    <div class="total-row">
                        <span>Subtotal</span>
                        <span><?= e(rupiah($order['subtotal'])) ?></span>
                    </div>

                    <div class="total-row">
                        <span>Ongkos Kirim</span>
                        <span><?= e(rupiah($order['shipping_cost'])) ?></span>
                    </div>

                    <?php if ((float) $order['discount'] > 0): ?>
                        <div class="total-row">
                            <span>Diskon</span>
                            <span>-<?= e(rupiah($order['discount'])) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="total-row grand">
                        <span>Total Pembayaran</span>
                        <span><?= e(rupiah($order['total_amount'])) ?></span>
                    </div>
                </div>
            <?php endif; ?>
        </section>

    <?php endif; ?>

</main>

</body>
</html>
