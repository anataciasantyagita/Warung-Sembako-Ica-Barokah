<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiahPengembalian($angka) {
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

function labelJenisPengembalian($jenis) {
    return $jenis === 'exchange' ? 'Tukar Barang' : 'Pengembalian Barang';
}

function labelStatusPengembalian($status) {
    $daftar = [
        'pending' => 'Menunggu Persetujuan',
        'approved' => 'Disetujui',
        'waiting_refund' => 'Menunggu Refund',
        'rejected' => 'Ditolak',
        'processing' => 'Menunggu Refund',
        'completed' => 'Selesai'
    ];

    return $daftar[$status] ?? ucfirst((string) $status);
}

function kelasStatusPengembalian($status) {
    $daftar = [
        'pending' => 'warning',
        'approved' => 'info',
        'waiting_refund' => 'warning',
        'processing' => 'warning',
        'rejected' => 'danger',
        'completed' => 'success'
    ];

    return $daftar[$status] ?? 'warning';
}

function statusPengembalianAktif($status) {
    // Pengembalian yang sudah selesai tidak menghalangi pengajuan
    // sebagian barang lain yang belum pernah dikembalikan.
    return in_array(
        $status,
        ['pending', 'approved', 'waiting_refund', 'processing'],
        true
    );
}

function urlBerkasPengembalian($path) {
    $path = trim((string) $path);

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

/**
 * Alamat penjemputan diambil dari data pengiriman pesanan (snapshot),
 * bukan dari alamat profil terbaru pembeli.
 */
function alamatPenjemputanPesanan($pesanan) {
    $nama = trim((string) ($pesanan['delivery_name'] ?? ''));
    $telepon = trim((string) ($pesanan['delivery_phone'] ?? ''));
    $alamat = trim((string) ($pesanan['delivery_address'] ?? ''));
    $catatan = (string) ($pesanan['notes'] ?? '');

    if ($nama === '' && preg_match('/^Penerima:\s*(.+)$/mi', $catatan, $cocok)) {
        $nama = trim($cocok[1]);
    }

    if ($telepon === '' && preg_match('/^Telepon:\s*(.+)$/mi', $catatan, $cocok)) {
        $telepon = trim($cocok[1]);
    }

    if ($alamat === '' && preg_match('/^Alamat:\s*(.+)$/mi', $catatan, $cocok)) {
        $alamat = trim($cocok[1]);
    }

    return [
        'nama' => $nama,
        'telepon' => $telepon,
        'alamat' => $alamat
    ];
}

function validasiFileBuktiPengembalian($file) {
    if (!isset($file) || !is_array($file)
        || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new Exception('Unggah foto bukti kondisi barang terlebih dahulu.');
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new Exception('Foto bukti gagal diunggah. Silakan coba lagi.');
    }

    if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new Exception('Ukuran foto bukti maksimal 5 MB.');
    }

    $info = new finfo(FILEINFO_MIME_TYPE);
    $mime = $info->file($file['tmp_name']);

    $ekstensi = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($ekstensi[$mime])) {
        throw new Exception('Foto bukti harus berformat JPG, PNG, atau WEBP.');
    }

    return $ekstensi[$mime];
}

function simpanFileBuktiPengembalian($file, $ekstensi, $return_id) {
    $folder = dirname(__DIR__) . '/uploads/pengembalian/';

    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        throw new Exception('Folder bukti pengembalian tidak dapat dibuat.');
    }

    $nama_file = 'return_' . (int) $return_id . '_'
        . bin2hex(random_bytes(8)) . '.' . $ekstensi;

    if (!move_uploaded_file($file['tmp_name'], $folder . $nama_file)) {
        throw new Exception('Foto bukti pengembalian gagal disimpan.');
    }

    return 'uploads/pengembalian/' . $nama_file;
}

$pesan = '';
$error = '';
$order_id_terpilih = isset($_GET['order_id'])
    ? (int) $_GET['order_id']
    : 0;

/* =====================================================
   AJUKAN PENGEMBALIAN
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['ajukan_pengembalian'])) {

    $order_id = (int) ($_POST['order_id'] ?? 0);
    $order_id_terpilih = $order_id;
    $alasan = trim((string) ($_POST['reason'] ?? ''));
    $bank_name = trim((string) ($_POST['bank_name'] ?? ''));
    $account_number = trim((string) ($_POST['account_number'] ?? ''));
    $account_holder = trim((string) ($_POST['account_holder'] ?? ''));
    $item_ids = $_POST['item_ids'] ?? [];
    $quantities = $_POST['quantities'] ?? [];
    $file_bukti = $_FILES['bukti'] ?? null;
    $file_tersimpan = '';

    if ($order_id <= 0) {
        $error = 'Pilih pesanan yang ingin diajukan pengembalian.';
    } elseif (strlen($alasan) < 10) {
        $error = 'Alasan pengembalian minimal 10 karakter.';
    } elseif (strlen($alasan) > 2000) {
        $error = 'Alasan pengembalian maksimal 2000 karakter.';
    } elseif ($bank_name === '' || strlen($bank_name) > 100) {
        $error = 'Nama bank atau e-wallet wajib diisi (maksimal 100 karakter).';
    } elseif ($account_number === '' || strlen($account_number) > 100) {
        $error = 'Nomor rekening atau nomor HP e-wallet wajib diisi.';
    } elseif ($account_holder === '' || strlen($account_holder) > 100) {
        $error = 'Nama pemilik rekening wajib diisi (maksimal 100 karakter).';
    } elseif (!is_array($item_ids) || count($item_ids) === 0) {
        $error = 'Pilih minimal satu barang yang ingin dikembalikan.';
    } else {

        try {
            // Validasi file sebelum transaksi agar kesalahan upload cepat diketahui.
            $ekstensi_bukti = validasiFileBuktiPengembalian($file_bukti);

            $conn->begin_transaction();

            $stmt = $conn->prepare(
                "SELECT order_id, order_code, subtotal, shipping_cost,
                        discount, total_amount, payment_status, order_status,
                        notes
                 FROM orders
                 WHERE order_id = ? AND user_id = ?
                 FOR UPDATE"
            );

            if (!$stmt) {
                throw new Exception('Gagal membaca pesanan.');
            }

            $stmt->bind_param('ii', $order_id, $user_id);
            $stmt->execute();
            $pesanan = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$pesanan) {
                throw new Exception('Pesanan tidak ditemukan atau bukan milik Anda.');
            }

            if ($pesanan['order_status'] !== 'completed') {
                throw new Exception('Pengembalian hanya dapat diajukan untuk pesanan yang sudah selesai.');
            }

            if ($pesanan['payment_status'] !== 'paid') {
                throw new Exception('Pengembalian hanya dapat diajukan untuk pesanan yang sudah dibayar.');
            }

            /*
               Alamat penjemputan memakai snapshot pengiriman pesanan awal.
               Data dari form pembeli tidak dipakai agar tidak dapat diubah.
            */
            $stmt = $conn->prepare(
                "SELECT recipient_name, recipient_phone, delivery_address
                 FROM deliveries
                 WHERE order_id = ?
                 ORDER BY delivery_id DESC
                 LIMIT 1"
            );

            if (!$stmt) {
                throw new Exception('Gagal membaca alamat pengiriman pesanan.');
            }

            $stmt->bind_param('i', $order_id);
            $stmt->execute();
            $data_pengiriman = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $alamat_pengambilan = alamatPenjemputanPesanan([
                'delivery_name' => $data_pengiriman['recipient_name'] ?? '',
                'delivery_phone' => $data_pengiriman['recipient_phone'] ?? '',
                'delivery_address' => $data_pengiriman['delivery_address'] ?? '',
                'notes' => $pesanan['notes'] ?? ''
            ]);

            $pickup_name = $alamat_pengambilan['nama'];
            $pickup_phone = $alamat_pengambilan['telepon'];
            $pickup_address = $alamat_pengambilan['alamat'];

            if ($pickup_name === '' || $pickup_phone === '' || $pickup_address === '') {
                throw new Exception(
                    'Alamat pengiriman pada pesanan ini tidak lengkap. '
                    . 'Hubungi admin untuk melengkapi data penjemputan.'
                );
            }

            $stmt = $conn->prepare(
                "SELECT return_id, status
                 FROM returns
                 WHERE order_id = ? AND user_id = ?
                   AND status IN ('pending', 'approved', 'waiting_refund', 'processing', 'completed')
                 ORDER BY return_id DESC
                 LIMIT 1
                 FOR UPDATE"
            );

            if (!$stmt) {
                throw new Exception('Gagal memeriksa pengajuan pengembalian.');
            }

            $stmt->bind_param('ii', $order_id, $user_id);
            $stmt->execute();
            $sudah_ada = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($sudah_ada) {
                throw new Exception(
                    $sudah_ada['status'] === 'completed'
                        ? 'Pengembalian untuk pesanan ini sudah selesai diproses.'
                        : 'Pesanan ini masih memiliki pengajuan pengembalian yang sedang diproses.'
                );
            }

            $stmt = $conn->prepare(
                "SELECT
                    oi.order_item_id,
                    oi.product_id,
                    oi.product_name,
                    oi.price,
                    oi.quantity,
                    COALESCE((
                        SELECT SUM(ri.quantity)
                        FROM return_items ri
                        INNER JOIN returns rr ON rr.return_id = ri.return_id
                        WHERE ri.order_item_id = oi.order_item_id
                          AND rr.status = 'completed'
                    ), 0) AS refunded_quantity
                 FROM order_items oi
                 WHERE oi.order_id = ?
                 ORDER BY oi.order_item_id ASC"
            );

            if (!$stmt) {
                throw new Exception('Gagal membaca rincian pesanan.');
            }

            $stmt->bind_param('i', $order_id);
            $stmt->execute();
            $hasil_item = $stmt->get_result();
            $item_pesanan = [];

            while ($item = $hasil_item->fetch_assoc()) {
                $item['order_item_id'] = (int) $item['order_item_id'];
                $item['sisa'] = (int) $item['quantity']
                    - (int) $item['refunded_quantity'];
                $item_pesanan[$item['order_item_id']] = $item;
            }

            $stmt->close();

            if (count($item_pesanan) === 0) {
                throw new Exception('Pesanan ini tidak memiliki rincian barang.');
            }

            $item_dipilih = [];
            $id_terpilih = [];

            foreach ($item_ids as $item_id) {
                $item_id = (int) $item_id;

                if ($item_id <= 0 || isset($id_terpilih[$item_id])) {
                    continue;
                }

                if (!isset($item_pesanan[$item_id])) {
                    throw new Exception('Ada barang yang tidak sesuai dengan pesanan.');
                }

                $jumlah = (int) ($quantities[$item_id] ?? 0);
                $sisa = (int) $item_pesanan[$item_id]['sisa'];

                if ($jumlah < 1 || $jumlah > $sisa) {
                    throw new Exception(
                        'Jumlah barang yang dikembalikan tidak valid atau melebihi jumlah yang dibeli.'
                    );
                }

                $id_terpilih[$item_id] = true;
                $item_dipilih[] = [
                    'data' => $item_pesanan[$item_id],
                    'quantity' => $jumlah
                ];
            }

            if (count($item_dipilih) === 0) {
                throw new Exception('Pilih minimal satu barang yang ingin dikembalikan.');
            }

            $nominal_barang = 0.0;
            $semua_barang_dikembalikan = true;

            foreach ($item_pesanan as $item_id => $item) {
                $jumlah_dipilih = 0;

                foreach ($item_dipilih as $dipilih) {
                    if ((int) $dipilih['data']['order_item_id'] === (int) $item_id) {
                        $jumlah_dipilih = (int) $dipilih['quantity'];
                        break;
                    }
                }

                if ($jumlah_dipilih < (int) $item['sisa']) {
                    $semua_barang_dikembalikan = false;
                }
            }

            foreach ($item_dipilih as $dipilih) {
                $nominal_barang += (float) $dipilih['data']['price']
                    * (int) $dipilih['quantity'];
            }

            // Refund hanya dihitung dari harga barang, tidak termasuk ongkir.
            $refund_amount = min(
                (float) $nominal_barang,
                (float) $pesanan['total_amount']
            );

            if ($refund_amount <= 0) {
                throw new Exception('Nominal refund tidak valid.');
            }

            $stmt = $conn->prepare(
                "INSERT INTO returns
                    (order_id, user_id, type, reason, status, refund_amount,
                     bank_name, account_number, account_holder, evidence_file,
                     pickup_name, pickup_phone, pickup_address)
                 VALUES (?, ?, 'return', ?, 'pending', ?, ?, ?, ?, NULL, ?, ?, ?)"
            );

            if (!$stmt) {
                throw new Exception('Gagal menyiapkan pengajuan pengembalian.');
            }

            $stmt->bind_param(
                'iisdssssss',
                $order_id,
                $user_id,
                $alasan,
                $refund_amount,
                $bank_name,
                $account_number,
                $account_holder,
                $pickup_name,
                $pickup_phone,
                $pickup_address
            );

            if (!$stmt->execute()) {
                throw new Exception('Pengajuan pengembalian gagal disimpan.');
            }

            $return_id = (int) $conn->insert_id;
            $stmt->close();

            $file_tersimpan = simpanFileBuktiPengembalian(
                $file_bukti,
                $ekstensi_bukti,
                $return_id
            );

            $stmt = $conn->prepare(
                "UPDATE returns SET evidence_file = ? WHERE return_id = ?"
            );

            if (!$stmt) {
                throw new Exception('Gagal menyimpan bukti pengembalian.');
            }

            $stmt->bind_param('si', $file_tersimpan, $return_id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare(
                "INSERT INTO return_items
                    (return_id, order_item_id, product_id, product_name,
                     price, quantity, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            if (!$stmt) {
                throw new Exception('Gagal menyiapkan rincian pengembalian.');
            }

            foreach ($item_dipilih as $dipilih) {
                $item = $dipilih['data'];
                $order_item_id = (int) $item['order_item_id'];
                $product_id = (int) $item['product_id'];
                $product_name = (string) $item['product_name'];
                $price = (float) $item['price'];
                $quantity = (int) $dipilih['quantity'];
                $subtotal = $price * $quantity;

                $stmt->bind_param(
                    'iiisdid',
                    $return_id,
                    $order_item_id,
                    $product_id,
                    $product_name,
                    $price,
                    $quantity,
                    $subtotal
                );

                if (!$stmt->execute()) {
                    throw new Exception('Rincian pengembalian gagal disimpan.');
                }
            }

            $stmt->close();
            $conn->commit();

            header(
                'Location: pengembalian.php?pesan=terkirim&order_id='
                . $order_id
            );
            exit;

        } catch (Throwable $e) {
            $conn->rollback();

            if ($file_tersimpan !== '') {
                $path_file = dirname(__DIR__) . '/' . ltrim($file_tersimpan, '/');

                if (is_file($path_file)) {
                    @unlink($path_file);
                }
            }

            $error = $e->getMessage();
        }
    }
}

if (isset($_GET['pesan']) && $_GET['pesan'] === 'terkirim') {
    $pesan = 'Pengajuan pengembalian berhasil dikirim. Mohon tunggu persetujuan admin.';
}

/* =====================================================
   PESANAN SELESAI MILIK PEMBELI
===================================================== */

$daftar_pesanan = [];

$stmt = $conn->prepare(
    "SELECT
        o.order_id,
        o.order_code,
        o.total_amount,
        o.ordered_at,
        o.notes,
        (
            SELECT r.status
            FROM returns r
            WHERE r.order_id = o.order_id AND r.user_id = o.user_id
            ORDER BY r.return_id DESC
            LIMIT 1
        ) AS status_pengembalian,
        (
            SELECT d.recipient_name
            FROM deliveries d
            WHERE d.order_id = o.order_id
            ORDER BY d.delivery_id DESC
            LIMIT 1
        ) AS delivery_name,
        (
            SELECT d.recipient_phone
            FROM deliveries d
            WHERE d.order_id = o.order_id
            ORDER BY d.delivery_id DESC
            LIMIT 1
        ) AS delivery_phone,
        (
            SELECT d.delivery_address
            FROM deliveries d
            WHERE d.order_id = o.order_id
            ORDER BY d.delivery_id DESC
            LIMIT 1
        ) AS delivery_address
     FROM orders o
     WHERE o.user_id = ?
       AND o.order_status = 'completed'
       AND o.payment_status = 'paid'
     ORDER BY o.ordered_at DESC, o.order_id DESC"
);

if ($stmt) {
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $hasil = $stmt->get_result();

    while ($row = $hasil->fetch_assoc()) {
        $daftar_pesanan[] = $row;
    }

    $stmt->close();
}

$pesanan_terpilih = null;

if ($order_id_terpilih <= 0 && count($daftar_pesanan) > 0) {
    foreach ($daftar_pesanan as $pesanan) {
        if (!statusPengembalianAktif($pesanan['status_pengembalian'])) {
            $order_id_terpilih = (int) $pesanan['order_id'];
            break;
        }
    }

    if ($order_id_terpilih <= 0) {
        $order_id_terpilih = (int) $daftar_pesanan[0]['order_id'];
    }
}

foreach ($daftar_pesanan as $pesanan) {
    if ((int) $pesanan['order_id'] === $order_id_terpilih) {
        $pesanan_terpilih = $pesanan;
        break;
    }
}

$boleh_ajukan = $pesanan_terpilih
    && !statusPengembalianAktif($pesanan_terpilih['status_pengembalian']);

$item_pesanan_terpilih = [];

if ($boleh_ajukan) {
    $stmt = $conn->prepare(
        "SELECT
            oi.order_item_id,
            oi.product_id,
            oi.product_name,
            oi.price,
            oi.quantity,
            COALESCE((
                SELECT SUM(ri.quantity)
                FROM return_items ri
                INNER JOIN returns rr ON rr.return_id = ri.return_id
                WHERE ri.order_item_id = oi.order_item_id
                  AND rr.status = 'completed'
            ), 0) AS refunded_quantity
         FROM order_items oi
         WHERE oi.order_id = ?
         ORDER BY oi.order_item_id ASC"
    );

    if ($stmt) {
        $stmt->bind_param('i', $order_id_terpilih);
        $stmt->execute();
        $hasil_item = $stmt->get_result();

        while ($item = $hasil_item->fetch_assoc()) {
            $item['sisa'] = (int) $item['quantity']
                - (int) $item['refunded_quantity'];

            if ($item['sisa'] > 0) {
                $item_pesanan_terpilih[] = $item;
            }
        }

        $stmt->close();
    }

    if (count($item_pesanan_terpilih) === 0) {
        $boleh_ajukan = false;
    }
}

/* =====================================================
   RIWAYAT PENGEMBALIAN
===================================================== */

$riwayat_pengembalian = [];
$item_riwayat = [];

$stmt = $conn->prepare(
    "SELECT
        r.*,
        o.order_code,
        o.total_amount AS total_pesanan
     FROM returns r
     LEFT JOIN orders o ON o.order_id = r.order_id
     WHERE r.user_id = ?
     ORDER BY r.created_at DESC, r.return_id DESC"
);

if ($stmt) {
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $hasil = $stmt->get_result();

    while ($row = $hasil->fetch_assoc()) {
        $riwayat_pengembalian[] = $row;
    }

    $stmt->close();
}

if (count($riwayat_pengembalian) > 0) {
    $stmt = $conn->prepare(
        "SELECT
            ri.return_id,
            ri.product_name,
            ri.price,
            ri.quantity,
            ri.subtotal
         FROM return_items ri
         INNER JOIN returns r ON r.return_id = ri.return_id
         WHERE r.user_id = ?
         ORDER BY ri.return_item_id ASC"
    );

    if ($stmt) {
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $hasil_item = $stmt->get_result();

        while ($item = $hasil_item->fetch_assoc()) {
            $item_riwayat[(int) $item['return_id']][] = $item;
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian Barang & Refund - Warung Sembako Ica Barokah</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"
    >

    <style>
/* =====================================================
   DASAR
===================================================== */

:root {
    --navy: #102b48;
    --navy2: #17324d;
    --gold: #d29a2e;
    --cream: #f8f6f0;
    --line: #e8e8e8;
    --muted: #697789;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
}

body {
    background: #fff;
    color: var(--navy);
    font-size: 14px;
}

a {
    color: inherit;
    text-decoration: none;
}

/* ================= HEADER ================= */

header {
    width: 100%;
    min-height: 78px;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 6%;
    border-bottom: 1px solid #eee;
    position: sticky;
    top: 0;
    z-index: 1000;
    gap: 22px;
}

.logo {
    display: flex;
    align-items: center;
    gap: 7px;
    text-decoration: none;
    font-size: 20px;
    font-weight: 700;
    color: var(--navy);
    white-space: nowrap;
}

.logo img {
    width: 46px;
    height: 46px;
    object-fit: contain;
}

.logo div {
    display: flex;
    flex-direction: column;
}

.logo span {
    display: block;
    color: var(--gold);
    font-size: 14px;
    font-weight: 600;
    margin-top: 2px;
}

nav {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 34px;
}

nav a {
    position: relative;
    font-size: 14px;
    font-weight: 600;
    color: #172f4d;
    padding: 30px 0;
    white-space: nowrap;
    transition: color .2s;
}

nav a:hover {
    color: var(--gold);
}

.header-right {
    display: flex;
    align-items: center;
    gap: 14px;
    justify-content: flex-end;
    min-width: 0;
}

.search-box {
    width: 230px;
    height: 42px;
    background: #f5f5f5;
    border-radius: 25px;
    display: flex;
    align-items: center;
    padding: 0 15px;
    color: #888;
    flex-shrink: 1;
}

.search-box input {
    border: 0;
    outline: 0;
    background: transparent;
    width: 100%;
    min-width: 0;
    font-size: 13px;
}

.cart {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--navy);
    flex-shrink: 0;
}

.cart img {
    display: block;
    width: 25px;
    height: 25px;
    object-fit: contain;
}

.cart-number {
    position: absolute;
    top: -7px;
    right: -8px;
    min-width: 17px;
    height: 17px;
    padding: 0 4px;
    background: var(--gold);
    color: #fff;
    border-radius: 50px;
    font-size: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.login-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: var(--navy);
    color: white;
    text-decoration: none;
    padding: 10px 18px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    line-height: 1;
}

.login-btn svg {
    display: block;
    flex-shrink: 0;
}

.login-btn span {
    line-height: 1;
}

.login-btn:hover {
    background: #1d456d;
}

/* ================= HALAMAN ================= */

main {
    max-width: 1200px;
    margin: 30px auto 60px;
    padding: 0 24px;
}

.back-link {
    display: inline-block;
    color: var(--navy);
    margin-bottom: 18px;
    font-weight: 700;
}

.back-link:hover {
    color: var(--gold);
}

.page-title {
    font-size: 29px;
    margin-bottom: 7px;
    color: var(--navy);
}

.subtitle {
    color: #5c6b7d;
    margin-bottom: 25px;
    font-size: 15px;
    line-height: 1.6;
}

/* ================= NOTIFIKASI ================= */

.notice {
    padding: 12px 15px;
    margin-bottom: 20px;
    border-radius: 8px;
    font-size: 13px;
    line-height: 1.6;
}

.notice.success {
    background: #edf7ef;
    color: #47834f;
}

.notice.error {
    background: #fdecec;
    color: #a32626;
}

.notice.info {
    background: #e8f1fb;
    color: #1e4f83;
}

/* ================= PANEL / KARTU ================= */

.card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 13px;
    padding: 24px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(16, 43, 72, .025);
}

.card h2 {
    font-size: 19px;
    margin-bottom: 20px;
    color: var(--navy);
    display: flex;
    align-items: center;
    gap: 8px;
}

.card h2 i {
    color: var(--gold);
}

/* ================= FORM ================= */

.form-row {
    margin-bottom: 15px;
}

.form-row label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 7px;
}

.form-row input,
.form-row select,
.form-row textarea {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid #dce1e6;
    border-radius: 8px;
    font-size: 14px;
    color: var(--navy);
    outline: none;
    background: #fff;
}

.form-row input:focus,
.form-row select:focus,
.form-row textarea:focus {
    border-color: var(--gold);
}

.form-row textarea {
    min-height: 85px;
    resize: vertical;
}

.form-row small {
    display: block;
    margin-top: 6px;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.55;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 16px;
}

.section-title {
    margin: 24px 0 14px;
    padding-top: 20px;
    border-top: 1px solid #edf0f3;
    font-size: 14px;
    font-weight: 700;
    color: var(--navy);
}

.section-title:first-of-type {
    margin-top: 0;
    padding-top: 0;
    border-top: none;
}

/* ================= PILIH BARANG ================= */

.item-return-list {
    display: grid;
    gap: 11px;
}

.item-return-row {
    display: grid;
    grid-template-columns: 28px minmax(0, 1fr) 130px;
    gap: 13px;
    align-items: center;
    border: 1px solid #e0e4e8;
    border-radius: 10px;
    padding: 14px;
    background: #fff;
    cursor: pointer;
    transition: .15s;
}

.item-return-row:has(input:checked) {
    border-color: var(--gold);
    background: #fffaf0;
    box-shadow: 0 0 0 1px var(--gold);
}

.item-return-row input[type="checkbox"] {
    width: 17px;
    height: 17px;
    accent-color: var(--gold);
    cursor: pointer;
}

.item-return-name {
    display: block;
    font-weight: 700;
    line-height: 1.45;
}

.item-return-meta {
    display: block;
    margin-top: 4px;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.5;
}

.item-return-row input[type="number"] {
    width: 100%;
    padding: 10px;
    border: 1px solid #dce1e6;
    border-radius: 8px;
    font-size: 14px;
    color: var(--navy);
    text-align: center;
    outline: none;
    background: #fff;
}

.item-return-row input[type="number"]:focus {
    border-color: var(--gold);
}

.item-return-row input:disabled {
    background: #f5f6f8;
    color: #9aa5b1;
}

/* ================= REFUND ================= */

.refund-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    flex-wrap: wrap;
    padding: 15px 17px;
    border: 1px solid #f0dfb6;
    border-radius: 10px;
    background: #fffaf0;
    margin: 20px 0;
}

.refund-box span {
    color: #78530a;
    font-size: 13px;
}

.refund-box strong {
    color: #8a5a00;
    font-size: 20px;
}

/* ================= TOMBOL ================= */

.button {
    display: flex;
    width: 100%;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: 0;
    border-radius: 9px;
    background: var(--navy);
    color: #fff;
    padding: 15px 18px;
    font-weight: 700;
    font-size: 15px;
    cursor: pointer;
    margin-top: 14px;
}

.button:hover {
    background: #1b3e62;
}

.button:disabled {
    opacity: .55;
    cursor: not-allowed;
}

/* ================= STATUS ================= */

.badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.badge.success {
    background: #dcfce7;
    color: #166534;
}

.badge.warning {
    background: #fef3c7;
    color: #92400e;
}

.badge.danger {
    background: #fee2e2;
    color: #991b1b;
}

.badge.info {
    background: #dbeafe;
    color: #1e40af;
}

/* ================= KOSONG ================= */

.empty-state {
    padding: 35px 15px;
    text-align: center;
    border: 1px dashed #d9e0e8;
    border-radius: 10px;
    color: var(--muted);
    line-height: 1.6;
}

.empty-state i {
    display: block;
    margin-bottom: 12px;
    font-size: 32px;
}

/* ================= RIWAYAT ================= */

.history-item {
    border: 1px solid #edf0f2;
    border-radius: 10px;
    padding: 18px;
    margin-bottom: 12px;
    background: #fff;
}

.history-item:last-child {
    margin-bottom: 0;
}

.history-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
}

.history-code {
    font-weight: 700;
    font-size: 14px;
}

.history-meta {
    color: var(--muted);
    font-size: 12px;
    margin-top: 3px;
    line-height: 1.5;
}

.history-body {
    color: #334155;
    font-size: 13px;
    line-height: 1.6;
}

.history-note {
    margin-top: 10px;
    padding: 10px 12px;
    border-radius: 8px;
    background: #f8fafc;
    color: #475569;
    font-size: 13px;
    line-height: 1.55;
}

.history-note.danger {
    background: #fdf1f1;
    color: #9b2c2c;
}

.existing-return {
    padding: 14px 16px;
    border-radius: 9px;
    background: #fff8e6;
    color: #78530a;
    margin-bottom: 18px;
    line-height: 1.6;
    font-size: 13px;
}

/* ================= RINCIAN ================= */

.detail-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 11px;
    margin-top: 12px;
}

.detail-item {
    background: #f8fafc;
    border: 1px solid #edf0f3;
    border-radius: 8px;
    padding: 10px 12px;
    font-size: 12px;
    line-height: 1.6;
}

.detail-item.full {
    grid-column: 1 / -1;
}

.detail-item small {
    display: block;
    color: var(--muted);
    font-size: 11px;
    margin-bottom: 4px;
}

.detail-item strong {
    color: var(--navy);
    overflow-wrap: anywhere;
}

.return-items {
    margin-top: 12px;
    border-top: 1px solid #edf0f3;
}

.return-item-line {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 9px 0;
    border-bottom: 1px solid #f1f4f7;
    font-size: 13px;
}

.return-item-line:last-child {
    border-bottom: none;
}

.return-item-line span:last-child {
    font-weight: 700;
    white-space: nowrap;
}

.file-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #9a6a12;
    font-weight: 700;
    font-size: 12px;
    text-decoration: underline;
}

.refund-proof-link {
    display: inline-flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
    margin-top: 8px;
    cursor: zoom-in;
}

.refund-proof-link .refund-proof-thumb {
    margin-top: 0;
}

.refund-proof-thumb {
    display: block;
    width: 170px;
    max-width: 100%;
    max-height: 150px;
    object-fit: contain;
    margin-top: 8px;
    padding: 4px;
    border: 1px solid #e4e9ef;
    border-radius: 8px;
    background: #fff;
}

/* ================= RESPONSIVE ================= */

@media (max-width: 1200px) {
    header {
        padding: 0 2%;
        gap: 14px;
    }

    .logo {
        min-width: 150px;
        font-size: 18px;
    }

    nav {
        gap: 15px;
    }

    nav a {
        font-size: 13px;
    }

    .search-box {
        width: 155px;
    }

    .header-right {
        gap: 10px;
    }
}

@media (max-width: 900px) {
    header {
        flex-wrap: wrap;
        padding: 14px 4%;
        gap: 12px;
    }

    nav {
        order: 3;
        width: 100%;
        justify-content: flex-start;
        overflow-x: auto;
        gap: 22px;
    }

    nav a {
        padding: 10px 0;
    }

    .header-right {
        margin-left: auto;
    }

    .page-title {
        font-size: 25px;
    }
}

@media (max-width: 520px) {
    header {
        padding: 12px 16px;
    }

    .logo {
        font-size: 17px;
        min-width: auto;
    }

    .logo span {
        font-size: 12px;
    }

    .search-box {
        width: 125px;
        height: 36px;
    }

    .login-btn {
        padding: 10px 12px;
    }

    nav {
        gap: 18px;
    }

    nav a {
        font-size: 12px;
    }

    main {
        padding: 0 14px;
        margin-top: 22px;
    }

    .card {
        padding: 17px;
    }

    .form-grid,
    .detail-grid {
        grid-template-columns: 1fr;
    }

    .page-title {
        font-size: 23px;
    }

    .subtitle {
        font-size: 13px;
    }

    .item-return-row {
        grid-template-columns: 26px minmax(0, 1fr);
    }

    .item-return-row input[type="number"] {
        grid-column: 2;
    }

    .history-head {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
</head>
<body>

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

    <div class="header-right">
        <form action="produk.php" method="GET"
              class="search-box" role="search">
            <svg xmlns="http://www.w3.org/2000/svg"
                 width="18" height="18" viewBox="0 0 24 24"
                 fill="none" stroke="#666" stroke-width="2.5"
                 stroke-linecap="round" stroke-linejoin="round"
                 style="flex-shrink:0;margin-right:8px">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>

            <input type="text" name="search"
                   placeholder="Cari Produk..."
                   aria-label="Cari produk">
        </form>

        <a href="cart.php" class="cart" aria-label="Keranjang">
            <img src="images/cart.png" alt="Keranjang">
            <span class="cart-number" id="cartCount">0</span>
        </a>

        <?php if (isset($_SESSION['user_id'])): ?>
        <a href="akun.php" class="login-btn">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
            </svg>
            <span><?php echo htmlspecialchars($_SESSION['user_nama']); ?></span>
        </a>

        <?php else: ?>
        <a href="login.php" class="login-btn">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
            </svg>
            Masuk
        </a>
        <?php endif; ?>
    </div>
</header>


<main>

    <a class="back-link" href="akun.php?tab=pesanan">
        ◄ Kembali ke Pesanan Saya
    </a>

    <h1 class="page-title">Pengembalian Barang & Refund</h1>

    <p class="subtitle">
        Ajukan pengembalian barang untuk pesanan yang sudah selesai.
        Pilih barang dan jumlah yang dikembalikan, lampirkan foto kondisi
        barang, lalu isi rekening tujuan refund. Pengajuan akan ditinjau
        oleh admin.
    </p>

    <?php if ($pesan !== ''): ?>
        <div class="notice success">
            <i class="fas fa-circle-check"></i>
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="notice error">
            <i class="fas fa-circle-exclamation"></i>
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <h2>
            <i class="fas fa-rotate-left"></i>
            Form Pengajuan Pengembalian
        </h2>

        <?php if (count($daftar_pesanan) === 0): ?>

            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                Belum ada pesanan selesai dan sudah dibayar yang dapat
                diajukan pengembalian.
            </div>

        <?php else: ?>

            <form method="GET" action="pengembalian.php" class="form-row">
                <label for="order_id">Pilih Pesanan</label>
                <select
                    id="order_id"
                    name="order_id"
                    onchange="this.form.submit()"
                >
                    <?php foreach ($daftar_pesanan as $pesanan): ?>
                        <option
                            value="<?= (int) $pesanan['order_id'] ?>"
                            <?= (int) $pesanan['order_id'] === $order_id_terpilih
                                ? 'selected'
                                : '' ?>
                        >
                            <?= e($pesanan['order_code']) ?>
                            -
                            <?= date('d/m/Y', strtotime($pesanan['ordered_at'])) ?>
                            (<?= rupiahPengembalian($pesanan['total_amount']) ?>)
                            <?php if (statusPengembalianAktif($pesanan['status_pengembalian'])): ?>
                                - <?= e(labelStatusPengembalian($pesanan['status_pengembalian'])) ?>
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small>Pilih pesanan untuk menampilkan barang yang dapat dikembalikan.</small>
            </form>

            <?php if ($pesanan_terpilih && !$boleh_ajukan): ?>

                <div class="existing-return">
                    Pesanan <strong><?= e($pesanan_terpilih['order_code']) ?></strong>
                    sudah memiliki pengajuan pengembalian dengan status
                    <strong><?= e(labelStatusPengembalian($pesanan_terpilih['status_pengembalian'])) ?></strong>.
                    Lihat rincian pada Riwayat Pengembalian di bawah.
                </div>

            <?php elseif ($boleh_ajukan && count($item_pesanan_terpilih) > 0): ?>

                <form method="POST" enctype="multipart/form-data" id="formPengembalian">
                    <input
                        type="hidden"
                        name="order_id"
                        value="<?= (int) $order_id_terpilih ?>"
                    >

                    <div class="section-title">Pilih Barang yang Dikembalikan</div>

                    <div class="item-return-list">
                        <?php foreach ($item_pesanan_terpilih as $item): ?>
                            <label class="item-return-row">
                                <input
                                    type="checkbox"
                                    name="item_ids[]"
                                    value="<?= (int) $item['order_item_id'] ?>"
                                    data-price="<?= (float) $item['price'] ?>"
                                    data-max="<?= (int) $item['sisa'] ?>"
                                    class="item-check"
                                >

                                <span>
                                    <span class="item-return-name">
                                        <?= e($item['product_name']) ?>
                                    </span>
                                    <span class="item-return-meta">
                                        Harga <?= rupiahPengembalian($item['price']) ?>
                                        · Dibeli <?= (int) $item['quantity'] ?>
                                        · Maksimal dikembalikan <?= (int) $item['sisa'] ?>
                                    </span>
                                </span>

                                <input
                                    type="number"
                                    name="quantities[<?= (int) $item['order_item_id'] ?>]"
                                    value="1"
                                    min="1"
                                    max="<?= (int) $item['sisa'] ?>"
                                    class="item-quantity"
                                    aria-label="Jumlah <?= e($item['product_name']) ?>"
                                >
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="refund-box">
                        <span>
                            Estimasi refund barang yang dipilih
                        </span>
                        <strong id="estimasiRefund">Rp0</strong>
                    </div>

                    <?php
                    $alamat_pengambilan_terpilih = alamatPenjemputanPesanan(
                        $pesanan_terpilih ?: []
                    );
                    ?>

                    <div class="section-title">Alamat Penjemputan</div>

                    <div class="form-row">
                        <small>
                            Alamat pengambilan barang otomatis mengikuti alamat
                            pengiriman pada pesanan ini dan tidak dapat diubah.
                        </small>
                    </div>

                    <div class="detail-grid">
                        <div class="detail-item">
                            <small>Nama Penerima</small>
                            <strong>
                                <?= e($alamat_pengambilan_terpilih['nama'] ?: '-') ?>
                            </strong>
                        </div>

                        <div class="detail-item">
                            <small>Nomor HP</small>
                            <strong>
                                <?= e($alamat_pengambilan_terpilih['telepon'] ?: '-') ?>
                            </strong>
                        </div>

                        <div class="detail-item full">
                            <small>Alamat Lengkap</small>
                            <strong>
                                <?= nl2br(e($alamat_pengambilan_terpilih['alamat'] ?: '-')) ?>
                            </strong>
                        </div>
                    </div>

                    <div class="section-title">Alasan Pengembalian</div>

                    <div class="form-row">
                        <textarea
                            id="reason"
                            name="reason"
                            maxlength="2000"
                            required
                            aria-label="Alasan Pengembalian"
                            placeholder="Jelaskan kondisi barang dan alasan pengembalian..."
                        ></textarea>
                        <small>Minimal 10 karakter dan maksimal 2000 karakter.</small>
                    </div>

                    <div class="section-title">Foto Bukti Kondisi Barang</div>

                    <div class="form-row">
                        <label for="bukti">Upload Foto Bukti</label>
                        <input
                            type="file"
                            id="bukti"
                            name="bukti"
                            accept="image/jpeg,image/png,image/webp"
                            required
                        >
                        <small>Format JPG, PNG, atau WEBP. Maksimal 5 MB.</small>
                    </div>

                    <div class="section-title">Rekening / E-Wallet Penerima Refund</div>

                    <div class="form-grid">
                        <div class="form-row">
                            <label for="bank_name">Nama Bank / E-Wallet</label>
                            <input
                                type="text"
                                id="bank_name"
                                name="bank_name"
                                maxlength="100"
                                placeholder="Contoh: BCA / GoPay"
                                required
                            >
                        </div>

                        <div class="form-row">
                            <label for="account_number">Nomor Rekening / HP</label>
                            <input
                                type="text"
                                id="account_number"
                                name="account_number"
                                maxlength="100"
                                placeholder="Contoh: 1234567890 / 0812..."
                                required
                            >
                        </div>

                        <div class="form-row">
                            <label for="account_holder">Nama Pemilik Rekening</label>
                            <input
                                type="text"
                                id="account_holder"
                                name="account_holder"
                                maxlength="100"
                                placeholder="Nama sesuai rekening"
                                required
                            >
                        </div>
                    </div>

                    <button
                        type="submit"
                        name="ajukan_pengembalian"
                        class="button button-primary"
                        onclick="return confirm('Kirim pengajuan pengembalian ini?');"
                    >
                        <i class="fas fa-paper-plane"></i>
                        Kirim Pengajuan
                    </button>
                </form>

            <?php else: ?>

                <div class="empty-state">
                    <i class="fas fa-circle-info"></i>
                    Tidak ada barang yang masih dapat dikembalikan pada pesanan ini.
                </div>

            <?php endif; ?>

        <?php endif; ?>
    </section>

    <section class="card">
        <h2>
            <i class="fas fa-clock-rotate-left"></i>
            Riwayat Pengembalian
        </h2>

        <?php if (count($riwayat_pengembalian) === 0): ?>

            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                Belum ada pengajuan pengembalian.
            </div>

        <?php else: ?>

            <?php foreach ($riwayat_pengembalian as $pengembalian): ?>
                <?php
                $id_retur = (int) $pengembalian['return_id'];
                $status_retur = (string) $pengembalian['status'];
                $items_retur = $item_riwayat[$id_retur] ?? [];
                $bukti_kondisi = urlBerkasPengembalian($pengembalian['evidence_file'] ?? '');
                $bukti_transfer = urlBerkasPengembalian($pengembalian['refund_proof'] ?? '');
                ?>

                <div class="history-item">
                    <div class="history-head">
                        <div>
                            <div class="history-code">
                                <?= e($pengembalian['order_code'] ?: 'Pesanan') ?>
                            </div>
                            <div class="history-meta">
                                <?= e(labelJenisPengembalian($pengembalian['type'])) ?>
                                ·
                                <?= date('d/m/Y H:i', strtotime($pengembalian['created_at'])) ?>
                                · Pengajuan #<?= $id_retur ?>
                            </div>
                        </div>

                        <span class="badge <?= e(kelasStatusPengembalian($status_retur)) ?>">
                            <?= e(labelStatusPengembalian($status_retur)) ?>
                        </span>
                    </div>

                    <div class="history-body">
                        <strong>Alasan:</strong><br>
                        <?= nl2br(e($pengembalian['reason'])) ?>
                    </div>

                    <?php if (count($items_retur) > 0): ?>
                        <div class="return-items">
                            <?php foreach ($items_retur as $item_retur): ?>
                                <div class="return-item-line">
                                    <span>
                                        <?= e($item_retur['product_name'] ?: 'Produk') ?>
                                        × <?= (int) $item_retur['quantity'] ?>
                                    </span>
                                    <span>
                                        <?= rupiahPengembalian($item_retur['subtotal']) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="detail-grid">
                        <div class="detail-item">
                            <small>Nominal Refund</small>
                            <strong><?= rupiahPengembalian($pengembalian['refund_amount'] ?? 0) ?></strong>
                        </div>

                        <div class="detail-item">
                            <small>Rekening / E-Wallet</small>
                            <strong>
                                <?= e($pengembalian['bank_name'] ?: '-') ?>
                                <?= $pengembalian['account_number']
                                    ? ' · ' . e($pengembalian['account_number'])
                                    : '' ?>
                                <?= $pengembalian['account_holder']
                                    ? ' · a.n. ' . e($pengembalian['account_holder'])
                                    : '' ?>
                            </strong>
                        </div>

                        <?php if ($bukti_kondisi !== ''): ?>
                            <div class="detail-item">
                                <small>Foto Bukti Kondisi Barang</small>
                                <a
                                    class="refund-proof-link"
                                    href="<?= e($bukti_kondisi) ?>"
                                    target="_blank"
                                    rel="noopener"
                                    title="Klik untuk memperbesar"
                                >
                                    <img
                                        src="<?= e($bukti_kondisi) ?>"
                                        alt="Foto Bukti Kondisi Barang"
                                        class="refund-proof-thumb"
                                    >
                                    <span class="file-link">
                                        <i class="fas fa-image"></i>
                                        Lihat Gambar
                                    </span>
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if ($bukti_transfer !== ''): ?>
                            <div class="detail-item">
                                <small>Bukti Transfer Refund</small>
                                <a
                                    class="refund-proof-link"
                                    href="<?= e($bukti_transfer) ?>"
                                    target="_blank"
                                    rel="noopener"
                                    title="Klik untuk memperbesar"
                                >
                                    <img
                                        class="refund-proof-thumb"
                                        src="<?= e($bukti_transfer) ?>"
                                        alt="Bukti Transfer Refund"
                                    >
                                    <span class="file-link">
                                        <i class="fas fa-image"></i>
                                        Lihat Gambar
                                    </span>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (trim((string) ($pengembalian['admin_note'] ?? '')) !== ''): ?>
                        <div class="history-note <?= $status_retur === 'rejected' ? 'danger' : '' ?>">
                            <strong>Catatan admin:</strong><br>
                            <?= nl2br(e($pengembalian['admin_note'])) ?>
                        </div>
                    <?php endif; ?>
                </div>

            <?php endforeach; ?>

        <?php endif; ?>
    </section>

</main>

<script>
(function () {
    const checks = document.querySelectorAll('.item-check');
    const estimasi = document.getElementById('estimasiRefund');

    if (!checks.length || !estimasi) {
        return;
    }

    function formatRupiah(angka) {
        return 'Rp' + Math.round(Number(angka) || 0)
            .toLocaleString('id-ID');
    }

    function hitungEstimasi() {
        let total = 0;

        checks.forEach(function (check) {
            const baris = check.closest('.item-return-row');
            const input = baris
                ? baris.querySelector('.item-quantity')
                : null;

            if (!input) {
                return;
            }

            const maksimal = parseInt(check.dataset.max || '1', 10);
            let jumlah = parseInt(input.value || '1', 10);

            if (!Number.isFinite(jumlah) || jumlah < 1) {
                jumlah = 1;
            }

            if (jumlah > maksimal) {
                jumlah = maksimal;
                input.value = maksimal;
            }

            if (check.checked) {
                total += (Number(check.dataset.price) || 0) * jumlah;
            }
        });

        estimasi.textContent = formatRupiah(total);
    }

    checks.forEach(function (check) {
        const baris = check.closest('.item-return-row');
        const input = baris
            ? baris.querySelector('.item-quantity')
            : null;

        check.addEventListener('change', function () {
            if (input) {
                input.disabled = !check.checked;
            }

            hitungEstimasi();
        });

        if (input) {
            input.disabled = !check.checked;
            input.addEventListener('input', hitungEstimasi);
            input.addEventListener('change', hitungEstimasi);
        }
    });

    hitungEstimasi();
})();
</script>

<script>
(function () {
    function bacaKeranjang() {
        try {
            return JSON.parse(localStorage.getItem('warungCart') || '[]');
        } catch (error) {
            return [];
        }
    }

    function perbaruiAngkaKeranjang() {
        const total = bacaKeranjang().reduce(function (jumlah, item) {
            return jumlah + (Number(item.quantity) || 0);
        }, 0);

        const elemen = document.getElementById('cartCount');

        if (elemen) {
            elemen.textContent = total;
        }
    }

    perbaruiAngkaKeranjang();

    window.addEventListener('storage', function (event) {
        if (event.key === 'warungCart') {
            perbaruiAngkaKeranjang();
        }
    });
})();
</script>
</body>
</html>
