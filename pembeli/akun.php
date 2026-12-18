<?php
session_start();
require_once __DIR__ . '/../config/database.php';


// Pastikan pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$pesan = '';
$error = '';

// Ambil data pengguna
$stmt = $conn->prepare(
    "SELECT * FROM users WHERE user_id = ? LIMIT 1"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Data profil
$nama = $user['name'] ?? '';
$email = $user['email'] ?? '';
$telepon = $user['phone'] ?? '';
$alamat = trim((string) ($user['address'] ?? ''));
$kecamatan = trim((string) ($user['kecamatan'] ?? ''));
$kota = trim((string) ($user['kota'] ?? ''));
$provinsi = trim((string) ($user['provinsi'] ?? ''));
$kode_pos = trim((string) ($user['kode_pos'] ?? ''));
$foto = $user['foto_profil'] ?? '';

// Simpan alamat pengiriman
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['simpan_alamat'])) {

    $alamat_baru = trim($_POST['address'] ?? '');
    $telepon_baru = trim($_POST['phone'] ?? '');
    $kecamatan_baru = trim($_POST['kecamatan'] ?? '');
    $kota_baru = trim($_POST['kota'] ?? '');
    $provinsi_baru = trim($_POST['provinsi'] ?? '');
    $kode_pos_baru = trim($_POST['kode_pos'] ?? '');

    if ($alamat_baru === '') {
        $error = 'Alamat lengkap wajib diisi.';
    } elseif ($telepon_baru === '') {
        $error = 'Nomor telepon penerima wajib diisi.';
    } elseif ($kecamatan_baru === '') {
        $error = 'Kecamatan wajib diisi.';
    } elseif ($kota_baru === '') {
        $error = 'Kota/Kabupaten wajib diisi.';
    } elseif ($provinsi_baru === '') {
        $error = 'Provinsi wajib diisi.';
    } elseif (!preg_match('/^[0-9]{5}$/', $kode_pos_baru)) {
        $error = 'Kode pos harus terdiri dari 5 angka.';
    } else {
        $stmt = $conn->prepare(
            "UPDATE users
             SET address = ?,
                 phone = ?,
                 kecamatan = ?,
                 kota = ?,
                 provinsi = ?,
                 kode_pos = ?
             WHERE user_id = ?"
        );

        $stmt->bind_param(
            "ssssssi",
            $alamat_baru,
            $telepon_baru,
            $kecamatan_baru,
            $kota_baru,
            $provinsi_baru,
            $kode_pos_baru,
            $user_id
        );

        if ($stmt->execute()) {
            $pesan = 'Alamat pengiriman berhasil disimpan.';
            $telepon = $telepon_baru;
            $alamat = $alamat_baru;
            $kecamatan = $kecamatan_baru;
            $kota = $kota_baru;
            $provinsi = $provinsi_baru;
            $kode_pos = $kode_pos_baru;
        } else {
            $error = 'Alamat gagal disimpan.';
        }

        $stmt->close();
    }
}

// Upload foto profil
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['ganti_foto'])) {

    if (!isset($_FILES['foto'])
        || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {

        $error = 'Pilih foto terlebih dahulu.';
    } else {
        $file = $_FILES['foto'];

        if ($file['size'] > 5 * 1024 * 1024) {
            $error = 'Ukuran foto maksimal 5 MB.';
        } else {
            $info = new finfo(FILEINFO_MIME_TYPE);
            $mime = $info->file($file['tmp_name']);

            $ekstensi_valid = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($ekstensi_valid[$mime])) {
                $error = 'Foto harus berformat JPG, PNG, atau WEBP.';
            } else {
                $folder = __DIR__ . '/uploads/profil/';

                if (!is_dir($folder)) {
                    mkdir($folder, 0755, true);
                }

                $nama_file = 'user_' . $user_id . '_'
                    . bin2hex(random_bytes(8)) . '.'
                    . $ekstensi_valid[$mime];

                if (move_uploaded_file(
                    $file['tmp_name'],
                    $folder . $nama_file
                )) {
                    $stmt = $conn->prepare(
                        "UPDATE users SET foto_profil = ?
                         WHERE user_id = ?"
                    );

                    $stmt->bind_param(
                        "si",
                        $nama_file,
                        $user_id
                    );

                    if ($stmt->execute()) {
                        if ($foto !== ''
                            && is_file($folder . basename($foto))) {
                            unlink($folder . basename($foto));
                        }

                        $foto = $nama_file;
                        $pesan = 'Foto profil berhasil diperbarui.';
                    } else {
                        unlink($folder . $nama_file);
                        $error = 'Foto gagal disimpan ke database.';
                    }

                    $stmt->close();
                } else {
                    $error = 'Gagal mengunggah foto.';
                }
            }
        }
    }
}

// Ambil ulang data setelah perubahan
$stmt = $conn->prepare(
    "SELECT * FROM users WHERE user_id = ? LIMIT 1"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$nama = $user['name'] ?? $nama;
$email = $user['email'] ?? $email;
$telepon = $user['phone'] ?? $telepon;
$alamat = trim((string) ($user['address'] ?? $alamat));
$kecamatan = trim((string) ($user['kecamatan'] ?? $kecamatan));
$kota = trim((string) ($user['kota'] ?? $kota));
$provinsi = trim((string) ($user['provinsi'] ?? $provinsi));
$kode_pos = trim((string) ($user['kode_pos'] ?? $kode_pos));
$foto = $user['foto_profil'] ?? $foto;

$foto_url = ($foto !== ''
    && is_file(__DIR__ . '/uploads/profil/' . basename($foto)))
    ? 'uploads/profil/' . basename($foto)
    : '';

$tab = $_GET['tab'] ?? 'pesanan';

if (!in_array($tab, ['pesanan', 'alamat'], true)) {
    $tab = 'pesanan';
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function labelStatusPesanan($status) {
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

function labelStatusPembayaran($status) {
    $daftar = [
        'pending' => 'Menunggu Verifikasi',
        'paid' => 'Lunas',
        'failed' => 'Ditolak',
        'refunded' => 'Dikembalikan'
    ];

    return $daftar[$status] ?? ucfirst((string) $status);
}

function labelStatusPengiriman($status) {
    $daftar = [
        'pending' => 'Menunggu Packing',
        'processing' => 'Sedang Packing',
        'shipped' => 'Dikirim',
        'delivered' => 'Diterima',
        'failed' => 'Gagal'
    ];

    return $daftar[$status] ?? ucfirst((string) $status);
}

function labelStatusPengembalian($status) {
    $daftar = [
        'pending' => 'Pengembalian Menunggu Persetujuan',
        'approved' => 'Pengembalian Disetujui',
        'waiting_refund' => 'Menunggu Refund',
        'rejected' => 'Pengembalian Ditolak',
        'processing' => 'Menunggu Refund',
        'completed' => 'Pengembalian Selesai'
    ];

    return $daftar[$status] ?? ucfirst((string) $status);
}

function kelasStatus($status) {
    if (in_array($status, ['completed', 'delivered', 'paid', 'approved'], true)) {
        return 'success';
    }

    if (in_array($status, ['cancelled', 'failed', 'rejected'], true)) {
        return 'danger';
    }

    if (in_array($status, ['processing', 'shipped'], true)) {
        return 'info';
    }

    return 'warning';
}

// =====================================================
// KONFIRMASI PESANAN DITERIMA
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['konfirmasi_diterima'])) {

    $order_id_konfirmasi = (int) ($_POST['order_id'] ?? 0);

    if ($order_id_konfirmasi <= 0) {
        $error = 'Pesanan tidak valid.';
    } else {

        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare(
                "SELECT order_id, order_status, payment_status,
                        payment_method, total_amount
                 FROM orders
                 WHERE order_id = ? AND user_id = ?
                 FOR UPDATE"
            );

            if (!$stmt) {
                throw new Exception('Gagal membaca pesanan.');
            }

            $stmt->bind_param("ii", $order_id_konfirmasi, $user_id);
            $stmt->execute();
            $order_konfirmasi = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$order_konfirmasi) {
                throw new Exception('Pesanan tidak ditemukan.');
            }

            if ($order_konfirmasi['order_status'] === 'completed') {
                throw new Exception('Pesanan ini sudah dikonfirmasi selesai.');
            }

            if ($order_konfirmasi['order_status'] !== 'shipped') {
                throw new Exception(
                    'Pesanan hanya dapat dikonfirmasi setelah status Dikirim.'
                );
            }

            $stmt = $conn->prepare(
                "UPDATE orders
                 SET order_status = 'completed'
                 WHERE order_id = ? AND user_id = ?"
            );

            if (!$stmt) {
                throw new Exception('Gagal memperbarui pesanan.');
            }

            $stmt->bind_param("ii", $order_id_konfirmasi, $user_id);

            if (!$stmt->execute()) {
                throw new Exception('Status pesanan gagal diperbarui.');
            }

            $stmt->close();

            $stmt = $conn->prepare(
                "UPDATE deliveries
                 SET status = 'delivered',
                     delivered_at = COALESCE(delivered_at, NOW())
                 WHERE order_id = ?"
            );

            if ($stmt) {
                $stmt->bind_param("i", $order_id_konfirmasi);
                $stmt->execute();
                $stmt->close();
            }

            // COD dibayarkan saat barang diterima.
            if ($order_konfirmasi['payment_method'] === 'COD'
                && $order_konfirmasi['payment_status'] !== 'paid') {

                $stmt = $conn->prepare(
                    "UPDATE payments
                     SET status = 'paid',
                         paid_at = COALESCE(paid_at, NOW())
                     WHERE order_id = ?"
                );

                if ($stmt) {
                    $stmt->bind_param("i", $order_id_konfirmasi);
                    $stmt->execute();
                    $stmt->close();
                }

                $stmt = $conn->prepare(
                    "UPDATE orders
                     SET payment_status = 'paid'
                     WHERE order_id = ?"
                );

                if ($stmt) {
                    $stmt->bind_param("i", $order_id_konfirmasi);
                    $stmt->execute();
                    $stmt->close();
                }
            }

            $conn->commit();

            $pesan = 'Pesanan berhasil dikonfirmasi diterima. Terima kasih!';

        } catch (Throwable $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

// =====================================================
// BATALKAN PESANAN
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['batalkan_pesanan'])) {

    $order_id_batal = (int) ($_POST['order_id'] ?? 0);

    if ($order_id_batal <= 0) {
        $error = 'Pesanan tidak valid.';
    } else {

        try {
            $conn->begin_transaction();

            $stmt = $conn->prepare(
                "SELECT order_id, order_status
                 FROM orders
                 WHERE order_id = ? AND user_id = ?
                 FOR UPDATE"
            );

            if (!$stmt) {
                throw new Exception('Gagal membaca pesanan.');
            }

            $stmt->bind_param("ii", $order_id_batal, $user_id);
            $stmt->execute();

            $order_batal = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$order_batal) {
                throw new Exception('Pesanan tidak ditemukan.');
            }

            if ($order_batal['order_status'] === 'cancelled') {
                throw new Exception('Pesanan ini sudah dibatalkan.');
            }

            if ($order_batal['order_status'] === 'completed') {
                throw new Exception('Pesanan yang sudah selesai tidak dapat dibatalkan.');
            }

            // Pembatalan hanya diperbolehkan sebelum bukti pembayaran diunggah.
            $stmt = $conn->prepare(
                "SELECT payment_proof
                 FROM payments
                 WHERE order_id = ?
                 ORDER BY payment_id DESC
                 LIMIT 1"
            );

            if (!$stmt) {
                throw new Exception('Gagal membaca data pembayaran.');
            }

            $stmt->bind_param("i", $order_id_batal);
            $stmt->execute();

            $pembayaran_batal = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($pembayaran_batal
                && trim((string) ($pembayaran_batal['payment_proof'] ?? '')) !== ''
            ) {
                throw new Exception(
                    'Pesanan tidak dapat dibatalkan karena bukti pembayaran sudah diunggah.'
                );
            }

            $stmt = $conn->prepare(
                "UPDATE orders
                 SET order_status = 'cancelled'
                 WHERE order_id = ? AND user_id = ?
                 AND order_status <> 'cancelled'"
            );

            if (!$stmt) {
                throw new Exception('Gagal menyiapkan pembatalan pesanan.');
            }

            $stmt->bind_param("ii", $order_id_batal, $user_id);

            if (!$stmt->execute()) {
                throw new Exception('Status pesanan gagal diperbarui.');
            }

            $stmt->close();
            $conn->commit();

            $pesan = 'Pesanan berhasil dibatalkan.';

        } catch (Throwable $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

if (isset($_GET['pesan']) && $_GET['pesan'] === 'diterima') {
    $pesan = 'Pesanan berhasil dikonfirmasi diterima. Terima kasih!';
}

// =====================================================
// RIWAYAT PESANAN CUSTOMER
// =====================================================

$daftar_pesanan = [];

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
        d.delivery_id,
        d.status AS delivery_status,
        d.tracking_number,
        d.recipient_name,
        d.recipient_phone,
        d.delivery_address,
        d.shipped_at,
        d.delivered_at,
        p.payment_proof,
        p.status AS payment_record_status,
        p.paid_at
     FROM orders o
     LEFT JOIN deliveries d ON d.order_id = o.order_id
     LEFT JOIN (
         SELECT order_id, MAX(payment_id) AS payment_id
         FROM payments
         GROUP BY order_id
     ) pm ON pm.order_id = o.order_id
     LEFT JOIN payments p ON p.payment_id = pm.payment_id
     WHERE o.user_id = ?
     ORDER BY o.ordered_at DESC, o.order_id DESC"
);

if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $hasil_pesanan = $stmt->get_result();

    while ($row = $hasil_pesanan->fetch_assoc()) {
        $daftar_pesanan[$row['order_id']] = $row;
        $daftar_pesanan[$row['order_id']]['items'] = [];
    }

    $stmt->close();
}

if (count($daftar_pesanan) > 0) {

    $stmt_item = $conn->prepare(
    "SELECT 
        oi.product_id,
        oi.product_name,
        oi.price,
        oi.quantity,
        oi.subtotal,
        p.image AS product_image
     FROM order_items oi
     LEFT JOIN products p ON oi.product_id = p.product_id
     WHERE oi.order_id = ?
     ORDER BY oi.order_item_id ASC"
);

    $stmt_ulasan = $conn->prepare(
        "SELECT review_id, rating, status
         FROM reviews
         WHERE order_id = ? AND product_id = ? AND user_id = ?
         LIMIT 1"
    );

    foreach ($daftar_pesanan as $id_pesanan => $data_pesanan) {

        if (!$stmt_item) {
            break;
        }

        $stmt_item->bind_param("i", $id_pesanan);
        $stmt_item->execute();
        $hasil_item = $stmt_item->get_result();

        while ($item = $hasil_item->fetch_assoc()) {

            $item['review_id'] = null;
            $item['review_status'] = null;
            $item['review_rating'] = null;

            if ($stmt_ulasan) {
                $stmt_ulasan->bind_param(
                    "iii",
                    $id_pesanan,
                    $item['product_id'],
                    $user_id
                );
                $stmt_ulasan->execute();
                $ulasan = $stmt_ulasan->get_result()->fetch_assoc();

                if ($ulasan) {
                    $item['review_id'] = (int) $ulasan['review_id'];
                    $item['review_status'] = $ulasan['status'];
                    $item['review_rating'] = (int) $ulasan['rating'];
                }
            }

            $daftar_pesanan[$id_pesanan]['items'][] = $item;
        }
    }

    if ($stmt_item) {
        $stmt_item->close();
    }

    if ($stmt_ulasan) {
        $stmt_ulasan->close();
    }
}

/* =====================================================
   STATUS PENGAJUAN PENGEMBALIAN PER PESANAN
===================================================== */

$pengembalian_per_pesanan = [];

$stmt_retur = $conn->prepare(
    "SELECT
        return_id,
        order_id,
        type,
        reason,
        status,
        refund_amount,
        bank_name,
        account_number,
        account_holder,
        admin_note,
        created_at
     FROM returns
     WHERE user_id = ?
     ORDER BY created_at DESC, return_id DESC"
);

if ($stmt_retur) {
    $stmt_retur->bind_param("i", $user_id);
    $stmt_retur->execute();
    $hasil_retur = $stmt_retur->get_result();

    while ($retur = $hasil_retur->fetch_assoc()) {
        $id_pesanan_retur = (int) $retur['order_id'];

        if (!isset($pengembalian_per_pesanan[$id_pesanan_retur])) {
            $pengembalian_per_pesanan[$id_pesanan_retur] = $retur;
        }
    }

    $stmt_retur->close();
}

foreach ($daftar_pesanan as $id_pesanan => $data_pesanan) {
    $daftar_pesanan[$id_pesanan]['return_request'] =
        $pengembalian_per_pesanan[$id_pesanan] ?? null;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun Saya - Warung Sembako Ica Barokah</title>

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
/* TOP BAR BIRU SAMA DENGAN INDEX */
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

/* =====================================================
HEADER SAMA DENGAN INDEX.PHP
===================================================== */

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
        }

        .logo img {
            width: 46px;
            height: 46px;
            object-fit: contain;
        }

/* LOGO */
.logo {
text-decoration: none;
color: #102b48;
font-size: 20px;
font-weight: 700;
line-height: 1.1;
min-width: 210px;
flex-shrink: 0;
}

.logo span {
display: block;
color: #d29a2e;
font-size: 14px;
font-weight: 600;
margin-top: 3px;
}

/* MENU NAVIGASI */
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

/* GARIS MENU AKTIF */
header nav a.active::after {
content: “”;
position: absolute;
bottom: 0;
left: 50%;
width: 32px;
height: 3px;
transform: translateX(-50%);
background: #d29a2e;
border-radius: 5px;
}

/* BAGIAN KANAN HEADER */
.header-right {
display: flex;
align-items: center;
gap: 14px;
min-width: 320px;
justify-content: flex-end;
flex-shrink: 0;
}

/* TOMBOL AKUN */
.login-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: #102b48;
    color: white;
    text-decoration: none;
    padding: 10px 18px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    line-height: 1; /* Menghilangkan jarak garis bawaan teks */
}

.login-btn svg {
    display: block;
    flex-shrink: 0;
}

.login-btn span {
    line-height: 1; /* Supaya teks benar-benar lurus di tengah */
}

.login-btn:hover {
background: #1d456d;
}

/* RESPONSIVE HEADER */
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

}
        /* KONTEN AKUN */
        .page-container {
            max-width: 1200px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .page-title {
            margin: 0 0 8px;
            font-size: 28px;
        }

        .page-description {
            margin: 0 0 25px;
            color: #718096;
        }

        .account-layout {
            display: grid;
            grid-template-columns: 280px minmax(0, 1fr);
            gap: 25px;
            align-items: start;
        }

        .profile-card,
        .content-card {
            background: white;
            border: 1px solid #edf0f4;
            border-radius: 14px;
            padding: 25px;
            box-shadow: 0 4px 16px rgba(16, 45, 74, 0.04);
        }

        .profile-card {
            text-align: center;
        }

        .avatar {
            width: 100px;
            height: 100px;
            margin: 0 auto 15px;
            border-radius: 50%;
            overflow: hidden;
            background: #102d4a;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 38px;
            font-weight: bold;
        }

        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-name {
            font-size: 19px;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .profile-email {
            margin-top: 8px;
            color: #718096;
            overflow-wrap: anywhere;
        }

        .upload-form {
            margin-top: 20px;
            text-align: left;
        }

        .upload-form input[type="file"] {
            width: 100%;
            max-width: 100%;
            font-size: 13px;
        }

        .button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            padding: 12px 18px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
        }

        .button-primary {
            color: white;
            background: #102d4a;
        }

        .button-gold {
            color: white;
            background: #d99b27;
        }

        .upload-form .button {
            width: 100%;
            margin-top: 12px;
        }

        .account-menu {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #edf0f4;
            display: grid;
            gap: 8px;
            text-align: left;
        }

        .menu-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 15px;
            border-radius: 9px;
            color: #334155;
        }

        .menu-link.active {
            background: #edf2f7;
            color: #102d4a;
            font-weight: bold;
        }

        .menu-link.logout {
            color: #dc3545;
        }

        /* PANEL KANAN */
        .content-card h2 {
            margin: 0 0 22px;
            font-size: 23px;
        }

        .notice {
            padding: 13px 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            background: #e7f6ec;
            color: #236b3a;
        }

        .notice.error {
            background: #fdeaea;
            color: #a32020;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea {
            display: block;
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #d9e0e8;
            border-radius: 8px;
            background: white;
            color: #102d4a;
            font: inherit;
        }

        .form-group textarea {
            min-height: 130px;
            resize: vertical;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0 18px;
        }

        .form-grid .form-group.full {
            grid-column: 1 / -1;
        }

        @media (max-width: 600px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-grid .form-group.full {
                grid-column: auto;
            }
        }

        .help-text {
            color: #718096;
            font-size: 13px;
            margin-top: 8px;
        }

        .empty-state {
            padding: 35px 15px;
            text-align: center;
            border: 1px dashed #d9e0e8;
            border-radius: 10px;
            color: #718096;
        }

        .empty-state i {
            display: block;
            margin-bottom: 12px;
            font-size: 32px;
        }

        /* RIWAYAT PESANAN */
        .order-list {
            display: grid;
            gap: 16px;
        }

        .order-card {
            border: 1px solid #e4e9ef;
            border-radius: 12px;
            overflow: hidden;
            background: #fff;
        }

        .order-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            flex-wrap: wrap;
            padding: 16px 18px;
            background: #f8fafc;
            border-bottom: 1px solid #e4e9ef;
        }

        .order-code {
            font-size: 16px;
            font-weight: bold;
        }

        .order-date {
            color: #718096;
            font-size: 12px;
            margin-top: 5px;
        }

        .order-badges {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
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

        .order-body {
            padding: 6px 18px 0;
        }

        .order-item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 13px 0;
            border-bottom: 1px solid #f0f2f5;
        }

        .order-item-row:last-child {
            border-bottom: none;
        }

        .order-item-product {
    display: flex;
    align-items: center;
    gap: 12px;
}

.order-product-image {
    width: 65px;
    height: 65px;
    object-fit: contain;
    border: 1px solid #eee;
    border-radius: 8px;
    background: #fff;
    padding: 4px;
    flex-shrink: 0;
}

        .order-item-name {
            font-weight: bold;
        }

        .order-item-meta {
            color: #718096;
            font-size: 12px;
            margin-top: 4px;
        }

        .order-item-price {
            font-weight: bold;
            white-space: nowrap;
        }

        .order-review-link {
            display: inline-block;
            margin-top: 5px;
            font-size: 12px;
            color: #b7791f;
            text-decoration: underline;
        }

        .review-info {
            display: inline-block;
            margin-top: 5px;
            font-size: 12px;
            color: #236b3a;
        }

        .order-footer {
            padding: 14px 18px 18px;
        }

        .return-summary {
            margin: 0 18px 14px;
            padding: 13px 15px;
            border: 1px solid #eee2c4;
            border-radius: 9px;
            background: #fffdf7;
            font-size: 13px;
        }

        .return-summary-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 8px;
            color: #102d4a;
        }

        .return-summary-body {
            display: grid;
            gap: 5px;
            color: #52637a;
            line-height: 1.6;
        }

        .return-summary-body strong {
            color: #102d4a;
        }

        .return-summary-info {
            display: block;
            margin-top: 3px;
            padding: 8px 10px;
            border-radius: 7px;
            background: #fff8e6;
            color: #78530a;
            font-size: 12px;
        }

        .return-summary-info.success {
            background: #e7f6ec;
            color: #236b3a;
        }

        .delivery-info {
            background: #f8fafc;
            border: 1px dashed #d7dee7;
            border-radius: 9px;
            padding: 12px 14px;
            margin-bottom: 13px;
            font-size: 13px;
            line-height: 1.65;
        }

        .delivery-info strong {
            color: #102d4a;
        }

        /* PREVIEW BUKTI PEMBAYARAN */

        .payment-proof-info {
            background: #fffdf7;
            border: 1px solid #eee2c4;
            border-radius: 9px;
            padding: 13px 15px;
            margin-bottom: 13px;
            font-size: 13px;
        }

        .payment-proof-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }

        .payment-proof-head strong {
            color: #102d4a;
        }

        .payment-proof-thumb {
            display: block;
            width: 150px;
            max-width: 100%;
            max-height: 140px;
            object-fit: contain;
            border: 1px solid #e4e9ef;
            border-radius: 8px;
            background: #fff;
            padding: 4px;
            margin-bottom: 9px;
            cursor: zoom-in;
        }

        .payment-proof-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #9a6a12;
            font-weight: bold;
            font-size: 12px;
            text-decoration: underline;
        }

        .payment-proof-date {
            color: #718096;
            font-size: 12px;
            margin-top: 7px;
        }

        .payment-proof-empty {
            color: #718096;
            font-size: 13px;
            line-height: 1.6;
        }

        .order-total {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 7px 0;
            font-size: 13px;
        }

        .order-total.grand {
            border-top: 1px solid #e4e9ef;
            margin-top: 4px;
            padding-top: 12px;
            font-size: 16px;
            font-weight: bold;
            color: #102d4a;
        }

        .order-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 14px;
        }

        .order-actions form {
            display: flex;
            margin: 0;
        }

        .order-actions .button {
            font-size: 13px;
            padding: 11px 15px;
            font-family: inherit;
            line-height: 1;
            height: 38px;
        }

        .button-green {
            background: #166534;
            color: #fff;
        }

        .button-outline {
            background: #fff;
            border: 1px solid #d7dee7;
            color: #102d4a;
        }

        @media (max-width: 768px) {
            .top-bar-container {
                align-items: flex-start;
                flex-direction: column;
                gap: 8px;
                padding: 12px 16px;
            }

            .header-container {
                min-height: auto;
                padding: 18px 16px;
                gap: 15px;
                flex-wrap: wrap;
            }

            .brand h1 {
                font-size: 22px;
            }

            .account-layout {
                grid-template-columns: 1fr;
            }

            .page-container {
                margin-top: 25px;
                padding: 0 14px;
            }

            .profile-card,
            .content-card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<!-- =====================================================
     TOP BAR
     TETAP SAMA
===================================================== -->

<div class="top-bar">

    <div class="top-left">

        𖡡

        <span>
            Jl. Raya Tengah No. 1, Gedong, Pasar Rebo, Jakarta Timur
        </span>

    </div>


    <div class="top-center">

        ⧗

        <span>
            Buka 24 Jam
        </span>

    </div>


    <div class="top-right">

        ☎

        <span>
            0812 3456 7890
        </span>

    </div>

</div>


 <!-- HEADER SAMA DENGAN INDEX.PHP -->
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
    <h1 class="page-title">Akun Saya</h1>
    <p class="page-description">
        Kelola profil, pesanan, dan alamat pengiriman Anda.
    </p>

    <div class="account-layout">

        <!-- SIDEBAR PROFIL -->
        <aside class="profile-card">

            <div class="avatar">
                <?php if ($foto_url !== ''): ?>
                    <img src="<?= e($foto_url) ?>" alt="Foto profil">
                <?php else: ?>
                    <?= e(strtoupper(substr($nama, 0, 1))) ?>
                <?php endif; ?>
            </div>

            <div class="profile-name"><?= e($nama) ?></div>
            <div class="profile-email"><?= e($email) ?></div>

            <form class="upload-form"
                  method="POST"
                  enctype="multipart/form-data">

                <div class="form-group">
                    <label for="foto">Foto profil</label>
                    <input
                        type="file"
                        id="foto"
                        name="foto"
                        accept="image/jpeg,image/png,image/webp"
                        required
                    >
                    <div class="help-text">
                        JPG, PNG, atau WEBP. Maksimal 5 MB.
                    </div>
                </div>

                <button
                    type="submit"
                    name="ganti_foto"
                    class="button button-gold"
                >
                    <i class="fas fa-camera"></i>
                    Ganti Foto
                </button>
            </form>

            <nav class="account-menu">
                <a
                    href="akun.php?tab=pesanan"
                    class="menu-link <?= $tab === 'pesanan' ? 'active' : '' ?>"
                >
                    <i class="fas fa-box"></i>
                    Pesanan Saya
                </a>

                <a
                    href="akun.php?tab=alamat"
                    class="menu-link <?= $tab === 'alamat' ? 'active' : '' ?>"
                >
                    <i class="fas fa-location-dot"></i>
                    Alamat Pengiriman
                </a>

                <a href="ulasan.php" class="menu-link">
                    <i class="fas fa-star"></i>
                    Ulasan &amp; Rating Saya
                </a>

                <a href="logout.php" class="menu-link logout">
                    <i class="fas fa-right-from-bracket"></i>
                    Keluar
                </a>
            </nav>
        </aside>

        <!-- KONTEN BERUBAH SESUAI MENU -->
        <section class="content-card">

            <?php if ($pesan !== ''): ?>
                <div class="notice"><?= e($pesan) ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="notice error"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($tab === 'alamat'): ?>

                <h2>Alamat Pengiriman</h2>

                <p class="page-description">
                    Simpan alamat dan nomor telepon agar dapat digunakan
                    sebagai informasi penerima saat checkout.
                </p>

                <form method="POST" action="akun.php?tab=alamat">

                    <div class="form-grid">

                        <div class="form-group full">
                            <label for="phone">Nomor telepon penerima</label>
                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                value="<?= e($telepon) ?>"
                                placeholder="Masukkan nomor telepon penerima"
                                required
                            >
                        </div>

                        <div class="form-group full">
                            <label for="address">
                                Alamat lengkap (jalan, nomor rumah, RT/RW)
                            </label>
                            <textarea
                                id="address"
                                name="address"
                                placeholder="Contoh: Jl. Melati No. 10, RT 01/RW 02"
                                required
                            ><?= e($alamat) ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="kecamatan">Kecamatan</label>
                            <input
                                type="text"
                                id="kecamatan"
                                name="kecamatan"
                                value="<?= e($kecamatan) ?>"
                                placeholder="Masukkan kecamatan"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="kota">Kota/Kabupaten</label>
                            <input
                                type="text"
                                id="kota"
                                name="kota"
                                value="<?= e($kota) ?>"
                                placeholder="Masukkan kota/kabupaten"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="provinsi">Provinsi</label>
                            <input
                                type="text"
                                id="provinsi"
                                name="provinsi"
                                value="<?= e($provinsi) ?>"
                                placeholder="Masukkan provinsi"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="kode_pos">Kode pos</label>
                            <input
                                type="text"
                                id="kode_pos"
                                name="kode_pos"
                                value="<?= e($kode_pos) ?>"
                                placeholder="Contoh: 13740"
                                inputmode="numeric"
                                maxlength="5"
                                pattern="[0-9]{5}"
                                title="Kode pos terdiri dari 5 angka"
                                required
                            >
                        </div>

                    </div>

                    <button
                        type="submit"
                        name="simpan_alamat"
                        class="button button-primary"
                    >
                        <i class="fas fa-save"></i>
                        Simpan Alamat
                    </button>
                </form>

            <?php else: ?>

                <h2>Pesanan Saya</h2>

                <?php if (count($daftar_pesanan) === 0): ?>

                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <p>Belum ada pesanan. Silakan mulai belanja terlebih dahulu.</p>
                    </div>

                <?php else: ?>

                    <div class="order-list">

                        <?php foreach ($daftar_pesanan as $pesanan): ?>

                            <?php
                            $pembayaran_ditolak =
                                $pesanan['payment_status'] === 'failed';
                            ?>

                            <div class="order-card">

                                <div class="order-head">

                                    <div>
                                        <div class="order-code">
                                            <?= e($pesanan['order_code']) ?>
                                        </div>
                                        <div class="order-date">
                                            <?= date(
                                                'd/m/Y H:i',
                                                strtotime($pesanan['ordered_at'])
                                            ) ?>
                                        </div>
                                    </div>

                                    <div class="order-badges">

                                        <span class="status-badge <?= e(kelasStatus($pesanan['payment_status'])) ?>">
                                            <?= e(labelStatusPembayaran($pesanan['payment_status'])) ?>
                                        </span>

                                        <?php if (!$pembayaran_ditolak): ?>

                                            <span class="status-badge <?= e(kelasStatus($pesanan['order_status'])) ?>">
                                                <?= e(labelStatusPesanan($pesanan['order_status'])) ?>
                                            </span>

                                            <?php if (!empty($pesanan['delivery_status'])): ?>
                                                <span class="status-badge <?= e(kelasStatus($pesanan['delivery_status'])) ?>">
                                                    <i class="fas fa-truck-fast"></i>
                                                    <?= e(labelStatusPengiriman($pesanan['delivery_status'])) ?>
                                                </span>
                                            <?php endif; ?>

                                        <?php endif; ?>

                                        <?php if (!empty($pesanan['return_request'])): ?>
                                            <span class="status-badge <?= e(kelasStatus($pesanan['return_request']['status'])) ?>">
                                                <i class="fas fa-rotate-left"></i>
                                                <?= e(labelStatusPengembalian($pesanan['return_request']['status'])) ?>
                                            </span>
                                        <?php endif; ?>

                                    </div>

                                </div>

                                <div class="order-body">

                                    <?php foreach ($pesanan['items'] as $item): ?>

                                        <div class="order-item-row">

                                            <div>
                                                <div class="order-item-row">

    <div class="order-item-product">
       <img
    src="images/<?= rawurlencode($item['product_image']) ?>"
    alt="<?= e($item['product_name']) ?>"
    class="order-product-image"
>

        <div>
            <div class="order-item-name">
                <?= e($item['product_name']) ?>
            </div>

            <div class="order-item-meta">
                <?= (int) $item['quantity'] ?> ×
                Rp<?= number_format((float) $item['price'], 0, ',', '.') ?>
            </div>
        </div>
    </div>


</div>

                                                <?php if ($pesanan['order_status'] === 'completed'): ?>

                                                    <?php if ($item['review_id'] === null): ?>
                                                        <a
                                                            class="order-review-link"
                                                            href="ulasan.php?order_id=<?= (int) $pesanan['order_id'] ?>#produk-<?= (int) $item['product_id'] ?>"
                                                        >
                                                            ⭐ Beri ulasan produk ini
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="review-info">
                                                            ⭐ Rating <?= (int) $item['review_rating'] ?>/5 ·
                                                            <?php
                                                            $label_review = [
                                                                'pending' => 'Menunggu persetujuan admin',
                                                                'approved' => 'Ulasan disetujui',
                                                                'rejected' => 'Ulasan ditolak'
                                                            ];
                                                            echo e(
                                                                $label_review[$item['review_status']]
                                                                ?? $item['review_status']
                                                            );
                                                            ?>
                                                        </span>
                                                    <?php endif; ?>

                                                <?php endif; ?>
                                            </div>

                                            <div class="order-item-price">
                                                Rp<?= number_format((float) $item['subtotal'], 0, ',', '.') ?>
                                            </div>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                                <?php if (!empty($pesanan['return_request'])): ?>

                                    <?php $retur_pesanan = $pesanan['return_request']; ?>

                                    <div class="return-summary">

                                        <div class="return-summary-head">

                                            <strong>
                                                <i class="fas fa-rotate-left"></i>
                                                Status Pengembalian
                                            </strong>

                                            <span class="status-badge <?= e(kelasStatus($retur_pesanan['status'])) ?>">
                                                <?= e(labelStatusPengembalian($retur_pesanan['status'])) ?>
                                            </span>

                                        </div>

                                        <div class="return-summary-body">

                                            <span>
                                                Nominal refund:
                                                <strong>Rp<?= number_format((float) ($retur_pesanan['refund_amount'] ?? 0), 0, ',', '.') ?></strong>
                                            </span>

                                            <?php if (!empty($retur_pesanan['admin_note'])): ?>
                                                <span>
                                                    Catatan admin:
                                                    <?= e($retur_pesanan['admin_note']) ?>
                                                </span>
                                            <?php endif; ?>

                                            <?php if ($retur_pesanan['status'] === 'waiting_refund' || $retur_pesanan['status'] === 'processing'): ?>
                                                <span class="return-summary-info">
                                                    Pengajuan disetujui. Refund sedang diproses oleh admin.
                                                </span>
                                            <?php elseif ($retur_pesanan['status'] === 'completed'): ?>
                                                <span class="return-summary-info success">
                                                    Refund sudah ditransfer dan pengembalian selesai.
                                                </span>
                                            <?php endif; ?>

                                        </div>

                                    </div>

                                <?php endif; ?>

                                <div class="order-footer">

                                    <?php
                                    $bukti_pembayaran = (string) ($pesanan['payment_proof'] ?? '');
                                    $bukti_url_pesanan = '';

                                    if ($bukti_pembayaran !== '') {
                                        if (preg_match('#^https?://#i', $bukti_pembayaran)) {
                                            $bukti_url_pesanan = $bukti_pembayaran;
                                        } else {
                                            $relatif_bukti = ltrim($bukti_pembayaran, '/');

                                            if (strpos($relatif_bukti, 'uploads/') !== 0) {
                                                $relatif_bukti = 'uploads/pembayaran/'
                                                    . basename($relatif_bukti);
                                            }

                                            $bukti_url_pesanan = '../' . $relatif_bukti;
                                        }
                                    }

                                    $ekstensi_bukti_pesanan = $bukti_url_pesanan !== ''
                                        ? strtolower(
                                            pathinfo($bukti_url_pesanan, PATHINFO_EXTENSION)
                                        )
                                        : '';
                                    ?>

                                    <?php if ($bukti_url_pesanan !== ''): ?>

                                        <div class="payment-proof-info">

                                            <div class="payment-proof-head">
                                                <strong>Bukti Pembayaran</strong>

                                                <span class="status-badge <?= e(kelasStatus($pesanan['payment_status'])) ?>">
                                                    <?= e(labelStatusPembayaran($pesanan['payment_status'])) ?>
                                                </span>
                                            </div>

                                            <?php if (in_array($ekstensi_bukti_pesanan, ['jpg', 'jpeg', 'png', 'webp'], true)): ?>

                                                <a
                                                    href="<?= e($bukti_url_pesanan) ?>"
                                                    target="_blank"
                                                    rel="noopener"
                                                    title="Buka bukti pembayaran"
                                                >
                                                    <img
                                                        class="payment-proof-thumb"
                                                        src="<?= e($bukti_url_pesanan) ?>"
                                                        alt="Bukti pembayaran <?= e($pesanan['order_code']) ?>"
                                                    >
                                                </a>

                                            <?php endif; ?>

                                            <a
                                                class="payment-proof-link"
                                                href="<?= e($bukti_url_pesanan) ?>"
                                                target="_blank"
                                                rel="noopener"
                                            >
                                                📎 Lihat bukti pembayaran
                                            </a>

                                            <?php if (!empty($pesanan['paid_at'])): ?>
                                                <div class="payment-proof-date">
                                                    Diverifikasi:
                                                    <?= date(
                                                        'd/m/Y H:i',
                                                        strtotime($pesanan['paid_at'])
                                                    ) ?>
                                                </div>
                                            <?php endif; ?>

                                        </div>

                                    <?php elseif (
                                        $pesanan['payment_method'] !== 'COD'
                                        && !$pembayaran_ditolak
                                    ): ?>

                                        <div class="payment-proof-info">
                                            <div class="payment-proof-head">
                                                <strong>Bukti Pembayaran</strong>
                                            </div>

                                            <div class="payment-proof-empty">
                                                Belum ada bukti pembayaran yang diunggah.
                                                Silakan unggah bukti transfer melalui tombol
                                                di bawah ini.
                                            </div>
                                        </div>

                                    <?php endif; ?>

                                
                                    <div class="order-total">
                                        <span>Subtotal</span>
                                        <span>Rp<?= number_format((float) $pesanan['subtotal'], 0, ',', '.') ?></span>
                                    </div>

                                    <div class="order-total">
                                        <span>Ongkir</span>
                                        <span>Rp<?= number_format((float) $pesanan['shipping_cost'], 0, ',', '.') ?></span>
                                    </div>

                                    <?php
                                    $metode_kirim_pesanan = '';
                                    if (preg_match(
                                        '/^Metode pengiriman:\s*(.+)$/mi',
                                        (string) ($pesanan['notes'] ?? ''),
                                        $cocok_kirim
                                    )) {
                                        $metode_kirim_pesanan = trim($cocok_kirim[1]);
                                    }
                                    ?>

                                    <?php if ($metode_kirim_pesanan !== ''): ?>
                                        <div class="order-total">
                                            <span>Metode pengiriman</span>
                                            <span><?= e($metode_kirim_pesanan) ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ((float) $pesanan['discount'] > 0): ?>
                                        <div class="order-total">
                                            <span>Diskon</span>
                                            <span>-Rp<?= number_format((float) $pesanan['discount'], 0, ',', '.') ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <div class="order-total grand">
                                        <span>Total</span>
                                        <span>Rp<?= number_format((float) $pesanan['total_amount'], 0, ',', '.') ?></span>
                                    </div>

                                    <div class="order-actions">

                                        <a
                                            class="button button-primary"
                                            href="lacak_pesanan.php?order_code=<?= urlencode($pesanan['order_code']) ?>"
                                        >
                                            <i class="fas fa-truck-fast"></i>
                                            Lacak Pesanan
                                        </a>

                                        <?php if (
                                            $pesanan['payment_status'] === 'pending'
                                            && $pesanan['payment_method'] !== 'COD'
                                        ): ?>

                                            <a
                                                class="button button-gold"
                                                href="pembayaran.php?order_code=<?= urlencode($pesanan['order_code']) ?>"
                                            >
                                                <i class="fas fa-upload"></i>
                                                Unggah Bukti Pembayaran
                                            </a>

                                        <?php endif; ?>

                                        <?php if (
                                            $bukti_url_pesanan === ''
                                            && !in_array(
                                                $pesanan['order_status'],
                                                ['completed', 'cancelled'],
                                                true
                                            )
                                        ): ?>

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('Batalkan pesanan ini? Tindakan ini tidak dapat dibatalkan.');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="order_id"
                                                    value="<?= (int) $pesanan['order_id'] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="batalkan_pesanan"
                                                    class="button button-outline"
                                                >
                                                    <i class="fas fa-xmark"></i>
                                                    Batalkan Pesanan
                                                </button>
                                            </form>

                                        <?php endif; ?>

                                        <?php if ($pesanan['order_status'] === 'completed'): ?>

                                            <a
                                                class="button button-outline"
                                                href="ulasan.php?order_id=<?= (int) $pesanan['order_id'] ?>"
                                            >
                                                <i class="fas fa-star"></i>
                                                Ulasan Pesanan
                                            </a>

                                            <a
                                                class="button button-outline"
                                                href="pengembalian.php?order_id=<?= (int) $pesanan['order_id'] ?>"
                                            >
                                                <i class="fas fa-rotate-left"></i>
                                                <?= empty($pesanan['return_request'])
                                                    ? 'Ajukan Pengembalian'
                                                    : ($pesanan['return_request']['status'] === 'rejected'
                                                        ? 'Ajukan Ulang Pengembalian'
                                                        : 'Lihat Pengembalian') ?>
                                            </a>

                                        <?php endif; ?>

                                        <?php if ($pesanan['order_status'] === 'shipped'): ?>

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('Konfirmasi bahwa barang sudah Anda terima? Status pesanan akan berubah menjadi Selesai.');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="order_id"
                                                    value="<?= (int) $pesanan['order_id'] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="konfirmasi_diterima"
                                                    class="button button-green"
                                                >
                                                    <i class="fas fa-circle-check"></i>
                                                    Pesanan Diterima
                                                </button>
                                            </form>

                                        <?php endif; ?>

                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            <?php endif; ?>

        </section>
    </div>
</main>

</body>
</html>