<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/jarak_pengiriman.php';

/*
 * Susun alamat lengkap dari alamat jalan dan kolom wilayah yang tersimpan
 * di tabel users agar checkout menampilkan alamat secara utuh.
 */
function susunAlamatLengkap($jalan, $kecamatan, $kota, $provinsi, $kode_pos) {
    $bagian = [];

    foreach ([$jalan, $kecamatan, $kota, $provinsi, $kode_pos] as $nilai) {
        $nilai = trim((string) $nilai);

        if ($nilai !== '') {
            $bagian[] = $nilai;
        }
    }

    return implode(', ', $bagian);
}

/*
 * Endpoint ongkir: menghitung jarak dan biaya dari alamat yang diketik
 * pembeli agar ringkasan checkout dapat diperbarui otomatis.
 */
if (
    $_SERVER['REQUEST_METHOD'] === 'GET' &&
    isset($_GET['hitung_ongkir'])
) {
    header('Content-Type: application/json; charset=utf-8');

    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Silakan masuk terlebih dahulu.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $alamatHitung = trim((string) ($_GET['alamat'] ?? ''));

    if (strlen($alamatHitung) < 15) {
        echo json_encode([
            'success' => false,
            'message' => 'Alamat terlalu pendek untuk dihitung.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $jarakHitung = jarakHitung($conn, $alamatHitung);
    $ongkirHitung = $jarakHitung === null
        ? null
        : ongkirDariJarak($jarakHitung);

    echo json_encode([
        'success' => true,
        'jarak_km' => $jarakHitung,
        'jarak_teks' => jarakTampilkan($jarakHitung, $alamatHitung),
        'ongkir' => $ongkirHitung
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
 * Checkout API: menerima data keranjang dari browser, tetapi harga dan nama
 * produk selalu dibaca ulang dari database agar tidak mempercayai harga JS.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    header('Content-Type: application/json; charset=utf-8');

    $payload = json_decode(file_get_contents('php://input'), true);
    $reply = static function (int $status, array $data): void {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    };

    if (empty($_SESSION['user_id'])) {
        $reply(401, ['success' => false, 'message' => 'Silakan masuk ke akun terlebih dahulu sebelum checkout.', 'login' => true]);
    }
    if (!is_array($payload)) {
        $reply(400, ['success' => false, 'message' => 'Data checkout tidak valid.']);
    }

    $nama = trim((string)($payload['nama'] ?? ''));
    $telepon = trim((string)($payload['telepon'] ?? ''));
    $alamat = trim((string)($payload['alamat'] ?? ''));
    $catatan = trim((string)($payload['catatan'] ?? ''));
    $metodeInput = (string)($payload['metode'] ?? '');
    $metodeKirim = (string)($payload['metode_kirim'] ?? '');
    $items = $payload['items'] ?? [];

    if ($nama === '' || $telepon === '' || $alamat === '') {
        $reply(422, ['success' => false, 'message' => 'Nama, nomor telepon, dan alamat wajib diisi.']);
    }
    if (!in_array($metodeInput, ['transfer', 'e_wallet', 'qris', 'COD'], true)) {
        $reply(422, ['success' => false, 'message' => 'Pilih metode pembayaran yang tersedia.']);
    }
    $pilihanKirim = [
        'self_pickup' => ['label' => 'Self Pickup'],
        'store_delivery' => ['label' => 'Store Delivery'],
    ];
    if (!isset($pilihanKirim[$metodeKirim])) {
        $reply(422, ['success' => false, 'message' => 'Pilih jasa pengiriman yang tersedia.']);
    }
    if (!is_array($items) || count($items) === 0) {
        $reply(422, ['success' => false, 'message' => 'Keranjang masih kosong.']);
    }

    // Validasi jumlah dan kumpulkan item. Item lama dari halaman beranda
    // mungkin belum memiliki ID numerik, jadi nama produk dipakai sebagai cadangan.
    $rawItems = [];
    foreach ($items as $item) {
        $id = (int)($item['product_id'] ?? $item['id'] ?? $item['id_produk'] ?? 0);
        $qty = (int)($item['quantity'] ?? $item['jumlah'] ?? 0);
        $name = trim((string)($item['name'] ?? ''));
        if ($qty <= 0 || $qty > 99 || ($id <= 0 && $name === '')) {
            $reply(422, ['success' => false, 'message' => 'Ada produk atau jumlah barang yang tidak valid.']);
        }
        $rawItems[] = ['id' => $id, 'quantity' => $qty, 'name' => $name];
    }

    // Ubah item lama tanpa ID menjadi ID produk yang benar berdasarkan nama.
    $quantities = [];
    $nameStmt = $conn->prepare(
        "SELECT product_id FROM products WHERE LOWER(name) = LOWER(?) AND is_active = 1 LIMIT 1"
    );
    if (!$nameStmt) {
        $reply(500, ['success' => false, 'message' => 'Tidak dapat memeriksa produk.']);
    }
    foreach ($rawItems as $item) {
        $productId = $item['id'];
        if ($productId <= 0) {
            $namaItem = $item['name'];
            $nameStmt->bind_param('s', $namaItem);
            $nameStmt->execute();
            $row = $nameStmt->get_result()->fetch_assoc();
            if (!$row) {
                $nameStmt->close();
                $reply(422, ['success' => false, 'message' => 'Ada produk atau jumlah barang yang tidak valid.']);
            }
            $productId = (int)$row['product_id'];
        }
        $quantities[$productId] = ($quantities[$productId] ?? 0) + $item['quantity'];
        if ($quantities[$productId] > 99) {
            $nameStmt->close();
            $reply(422, ['success' => false, 'message' => 'Jumlah satu produk maksimal 99.']);
        }
    }
    $nameStmt->close();

    $userId = (int)$_SESSION['user_id'];
    $shippingLabel = $pilihanKirim[$metodeKirim]['label'];

    // Ongkir dihitung dari jarak toko ke alamat dengan tarif Rp3.000/KM.
    $jarakPengiriman = null;
    $shipping = 0.0;

    if ($metodeKirim === 'store_delivery') {
        $jarakPengiriman = jarakHitung($conn, $alamat);
        $ongkirHitung = $jarakPengiriman === null
            ? null
            : ongkirDariJarak($jarakPengiriman);

        if ($ongkirHitung === null) {
            $reply(422, [
                'success' => false,
                'message' => 'Jarak pengiriman tidak dapat dihitung dari alamat tersebut. Silakan lengkapi alamat Anda.'
            ]);
        }

        $shipping = (float) $ongkirHitung;
    }
    // Simpan metode sesuai pilihan pembeli
    if ($metodeInput === 'transfer') {
        $paymentMethod = 'bank_transfer';
    } elseif ($metodeInput === 'e_wallet') {
        $paymentMethod = 'e_wallet';
    } elseif ($metodeInput === 'qris') {
        $paymentMethod = 'qris';
    } elseif ($metodeInput === 'COD') {
        $paymentMethod = 'COD';
    } else {
        $reply(422, [
            'success' => false,
            'message' => 'Metode pembayaran tidak valid.'
        ]);
    }

    try {
        $conn->begin_transaction();

        $productStmt = $conn->prepare(
            "SELECT product_id, name, price FROM products WHERE product_id = ? LIMIT 1"
        );
        if (!$productStmt) {
            throw new Exception('Tidak dapat menyiapkan query produk: ' . $conn->error);
        }

        $verifiedItems = [];
        $subtotal = 0.0;
        foreach ($quantities as $productId => $qty) {
            $productStmt->bind_param('i', $productId);
            if (!$productStmt->execute()) {
                throw new Exception('Gagal memeriksa produk.');
            }
            $result = $productStmt->get_result();
            $product = $result->fetch_assoc();
            if (!$product) {
                throw new Exception('Salah satu produk sudah tidak tersedia. Muat ulang keranjang Anda.');
            }

            $price = (float)$product['price'];
            if ($price < 0) {
                throw new Exception('Harga produk tidak valid.');
            }
            $lineTotal = $price * $qty;
            $subtotal += $lineTotal;
            $verifiedItems[] = [
                'product_id' => (int)$product['product_id'],
                'name' => (string)$product['name'],
                'price' => $price,
                'quantity' => $qty,
                'subtotal' => $lineTotal
            ];
        }
        $productStmt->close();

        $total = $subtotal + $shipping;
        $orderCode = 'WSI-' . date('YmdHis') . '-' . random_int(100, 999);
        $notes = "Penerima: {$nama}
Telepon: {$telepon}
Alamat: {$alamat}
Metode pengiriman: {$shippingLabel}";
        if ($catatan !== '') {
            $notes .= "
Catatan: " . $catatan;
        }
        if ($metodeInput === 'qris') {
            $notes .= "\nPilihan pembayaran: QRIS";
        }

        $orderStmt = $conn->prepare(
            "INSERT INTO orders
             (order_code, user_id, address_id, subtotal, shipping_cost, discount,
              total_amount, payment_method, payment_status, order_status, notes)
             VALUES (?, ?, NULL, ?, ?, 0, ?, ?, 'pending', 'pending', ?)"
        );
        if (!$orderStmt) {
            throw new Exception('Tidak dapat menyiapkan penyimpanan pesanan: ' . $conn->error);
        }
        $orderStmt->bind_param(
            'sidddss',
            $orderCode, $userId, $subtotal, $shipping, $total, $paymentMethod, $notes
        );
        if (!$orderStmt->execute()) {
            throw new Exception('Pesanan gagal disimpan: ' . $orderStmt->error);
        }
        $orderId = (int)$conn->insert_id;
        $orderStmt->close();

        $itemStmt = $conn->prepare(
            "INSERT INTO order_items (order_id, product_id, product_name, price, quantity, subtotal)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        if (!$itemStmt) {
            throw new Exception('Tidak dapat menyiapkan detail pesanan: ' . $conn->error);
        }
        foreach ($verifiedItems as $item) {
            $pid = $item['product_id'];
            $productName = $item['name'];
            $price = $item['price'];
            $qty = $item['quantity'];
            $lineTotal = $item['subtotal'];
            $itemStmt->bind_param('iisdid', $orderId, $pid, $productName, $price, $qty, $lineTotal);
            if (!$itemStmt->execute()) {
                throw new Exception('Detail pesanan gagal disimpan: ' . $itemStmt->error);
            }
        }
        $itemStmt->close();

        if ($metodeKirim === 'store_delivery') {
            // Cari ID metode "Delivery Toko" yang tersedia di database.
            $shippingMethodId = null;
            $methodStmt = $conn->prepare(
                "SELECT shipping_method_id FROM shipping_methods
                 WHERE name = 'Delivery Toko' LIMIT 1"
            );
            if ($methodStmt) {
                $methodStmt->execute();
                $methodRow = $methodStmt->get_result()->fetch_assoc();
                if ($methodRow) {
                    $shippingMethodId = (int)$methodRow['shipping_method_id'];
                }
                $methodStmt->close();
            }

            $deliveryStmt = $conn->prepare(
                "INSERT INTO deliveries
                 (order_id, shipping_method_id, recipient_name, recipient_phone,
                  delivery_address, distance_km, shipping_cost, tracking_number, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NULL, 'pending')"
            );
            if (!$deliveryStmt) {
                throw new Exception('Tidak dapat menyiapkan data pengiriman: ' . $conn->error);
            }
            $deliveryStmt->bind_param(
                'iisssdd',
                $orderId, $shippingMethodId, $nama, $telepon, $alamat,
                $jarakPengiriman, $shipping
            );
            if (!$deliveryStmt->execute()) {
                throw new Exception('Data pengiriman gagal disimpan: ' . $deliveryStmt->error);
            }
            $deliveryStmt->close();
        }

        $paymentStmt = $conn->prepare(
            "INSERT INTO payments (order_id, method, amount, payment_proof, status)
             VALUES (?, ?, ?, NULL, 'pending')"
        );
        if (!$paymentStmt) {
            throw new Exception('Tidak dapat menyiapkan data pembayaran: ' . $conn->error);
        }
        $paymentStmt->bind_param('isd', $orderId, $paymentMethod, $total);
        if (!$paymentStmt->execute()) {
            throw new Exception('Data pembayaran gagal disimpan: ' . $paymentStmt->error);
        }
        $paymentStmt->close();

        $conn->commit();
        $reply(200, [
            'success' => true,
            'message' => 'Pesanan berhasil disimpan.',
            'order_code' => $orderCode,
            'total' => $total
        ]);
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('Checkout error: ' . $e->getMessage());
        $reply(500, [
            'success' => false,
            'message' => 'Pesanan belum berhasil disimpan. Periksa struktur tabel database dan log PHP.',
            'detail' => $e->getMessage()
        ]);
    }
}

$checkout_nama = '';
$checkout_email = '';
$checkout_telepon = '';
$checkout_alamat = '';

if (isset($_SESSION['user_id'])) {
    $user_id_checkout = (int) $_SESSION['user_id'];
    $stmt_user = $conn->prepare(
        "SELECT name, email, phone, address,
                kecamatan, kota, provinsi, kode_pos
         FROM users
         WHERE user_id = ?"
    );
    if ($stmt_user) {
        $stmt_user->bind_param("i", $user_id_checkout);
        $stmt_user->execute();
        $data_checkout = $stmt_user->get_result()->fetch_assoc();
        if ($data_checkout) {
            $checkout_nama = $data_checkout['name'] ?? ($_SESSION['user_nama'] ?? '');
            $checkout_email = $data_checkout['email'] ?? ($_SESSION['user_email'] ?? '');
            $checkout_telepon = $data_checkout['phone'] ?? '';
            $checkout_alamat = susunAlamatLengkap(
                $data_checkout['address'] ?? '',
                $data_checkout['kecamatan'] ?? '',
                $data_checkout['kota'] ?? '',
                $data_checkout['provinsi'] ?? '',
                $data_checkout['kode_pos'] ?? ''
            );
        }
        $stmt_user->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout & Pembayaran - Warung Sembako Ica Barokah</title>

<style>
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

nav a.active::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    bottom: 22px;
    height: 2px;
    background: var(--gold);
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

/* ================= CHECKOUT ================= */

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

/* Tahapan checkout */

.steps {
    display: flex;
    align-items: center;
    justify-content: center;
    max-width: 700px;
    margin: 0 auto 30px;
}

.step {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 7px;
    min-width: 80px;
    color: #8a949e;
    font-size: 12px;
}

.circle {
    width: 27px;
    height: 27px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: #d9dee3;
    color: #fff;
    font-weight: bold;
    transition: transform .15s ease, background .15s ease;
}

.step.active {
    color: var(--gold);
    font-weight: bold;
}

.step.active .circle {
    background: var(--gold);
}

.step.done .circle {
    background: var(--navy);
}

.step.done {
    color: var(--navy);
    font-weight: bold;
}

.line {
    height: 2px;
    background: #d9dee3;
    flex: 1;
    max-width: 125px;
    margin: 0 5px 22px;
}

.line.done {
    background: var(--navy);
}

/* Tahap dapat diklik */

.step[data-target] {
    cursor: pointer;
    user-select: none;
    transition: color .15s ease;
}

.step[data-target]:hover {
    color: var(--gold);
}

.step[data-target]:hover .circle {
    transform: scale(1.08);
    box-shadow: 0 0 0 4px rgba(210, 154, 46, .14);
}

.step[data-target]:focus-visible {
    outline: 2px solid var(--gold);
    outline-offset: 4px;
    border-radius: 8px;
}

/* Kolom utama */

.layout {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(310px, .8fr);
    gap: 24px;
    align-items: start;
}

.panel {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 13px;
    padding: 24px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(16, 43, 72, .025);
    scroll-margin-top: 96px;
}

.panel h2 {
    font-size: 19px;
    margin-bottom: 20px;
    color: var(--navy);
}

/* Form penerima */

.field-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 16px;
}

.field {
    margin-bottom: 15px;
}

.field.full {
    grid-column: 1 / -1;
}

label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 7px;
}

.field input,
.field textarea {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid #dce1e6;
    border-radius: 8px;
    font-size: 14px;
    color: var(--navy);
    outline: none;
    background: #fff;
}

.field input:focus,
.field textarea:focus {
    border-color: var(--gold);
}

.field textarea {
    min-height: 85px;
    resize: vertical;
}

/* Metode pembayaran */

.payment-list {
    display: grid;
    gap: 11px;
}

.payment-option {
    display: flex;
    align-items: center;
    gap: 13px;
    border: 1px solid #e0e4e8;
    border-radius: 10px;
    padding: 14px;
    cursor: pointer;
    transition: .15s;
}

.payment-option:has(input:checked) {
    border-color: var(--gold);
    background: #fffaf0;
    box-shadow: 0 0 0 1px var(--gold);
}

.payment-option input {
    width: 17px;
    height: 17px;
    accent-color: var(--gold);
    flex: 0 0 auto;
}

.pay-icon {
    width: 40px;
    height: 40px;
    border-radius: 9px;
    background: #f3f5f7;
    display: grid;
    place-items: center;
    font-size: 20px;
    flex-shrink: 0;
}

.pay-copy {
    flex: 1;
}

.pay-copy strong {
    display: block;
    font-size: 14px;
    margin-bottom: 4px;
}

.pay-copy small {
    font-size: 12px;
    color: var(--muted);
}

.pay-tag {
    font-size: 11px;
    color: var(--muted);
}

/* Ringkasan pesanan */

.order-item {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 12px;
    padding: 13px 0;
    border-bottom: 1px solid #edf0f2;
}

.order-item:last-child {
    border-bottom: 0;
}

.item-name {
    font-weight: 700;
    line-height: 1.4;
}

.item-meta {
    color: var(--muted);
    font-size: 12px;
    margin-top: 5px;
}

.price {
    font-weight: 700;
    white-space: nowrap;
}

.sum-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 11px 0;
    color: #394b60;
}

.sum-row.total {
    border-top: 1px solid #e4e7eb;
    margin-top: 6px;
    padding-top: 18px;
    color: var(--navy);
    font-size: 18px;
    font-weight: 700;
}

.btn {
    display: block;
    width: 100%;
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

.btn:hover {
    background: #1b3e62;
}

.btn:disabled {
    cursor: not-allowed;
    opacity: .55;
}

.muted {
    font-size: 12px;
    color: var(--muted);
    line-height: 1.6;
    margin-top: 12px;
}

.empty {
    padding: 20px 0;
    color: var(--muted);
}

.notice {
    background: #fff7e8;
    border: 1px solid #f2dfb8;
    border-radius: 8px;
    padding: 12px;
    color: #72561d;
    font-size: 12px;
    line-height: 1.55;
    margin-top: 14px;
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

    nav a.active::after {
        bottom: 4px;
    }

    .header-right {
        margin-left: auto;
    }

    .layout {
        grid-template-columns: 1fr;
    }

    .page-title {
        font-size: 25px;
    }

    .steps {
        max-width: 100%;
    }

    .line {
        max-width: 70px;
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

    .panel {
        padding: 17px;
    }

    .field-grid {
        grid-template-columns: 1fr;
    }

    .field.full {
        grid-column: auto;
    }

    .steps {
        margin-bottom: 23px;
    }

    .step {
        min-width: 58px;
        font-size: 10px;
    }

    .circle {
        width: 25px;
        height: 25px;
    }

    .line {
        max-width: 36px;
    }

    .page-title {
        font-size: 23px;
    }

    .subtitle {
        font-size: 13px;
    }

    .pay-tag {
        display: none;
    }
}
</style>
</head>

<body>

<!-- ================= HEADER WEBSITE ================= -->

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
        <svg xmlns="http://www.w3.org/2000/svg"
             width="16" height="16" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="2"
             stroke-linecap="round" stroke-linejoin="round"
             style="margin-right: 2px; vertical-align: middle;">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
            <circle cx="12" cy="7" r="4"></circle>
        </svg>
        Masuk
    </a>
<?php endif; ?>
    </div>
</header>

<!-- ================= KONTEN CHECKOUT ================= -->

<main>
    <a class="back-link" id="backLink" href="cart.php">
        ◄ Kembali ke keranjang
    </a>

    <h1 class="page-title">Checkout & Pembayaran</h1>

    <p class="subtitle">
        Lengkapi alamat dan pilih metode pembayaran untuk
        menyelesaikan pesanan Anda.
    </p>

    <div class="steps" id="checkoutSteps" aria-label="Tahapan checkout">
        <div class="step done" data-step="0" data-number="1"
             data-target="cart.php">
            <span class="circle">✓</span>
            <span>Keranjang</span>
        </div>

        <span class="line done" data-line="0"></span>

        <div class="step active" data-step="1" data-number="2"
             data-target="tahap-alamat">
            <span class="circle">2</span>
            <span>Alamat</span>
        </div>

        <span class="line" data-line="1"></span>

        <div class="step" data-step="2" data-number="3"
             data-target="tahap-pengiriman">
            <span class="circle">3</span>
            <span>Pengiriman</span>
        </div>

        <span class="line" data-line="2"></span>

        <div class="step" data-step="3" data-number="4"
             data-target="tahap-pembayaran">
            <span class="circle">4</span>
            <span>Pembayaran</span>
        </div>
    </div>

    <div class="layout">

        <!-- FORM PENERIMA DAN PEMBAYARAN -->

        <section>
            <form id="checkoutForm">

                <div class="panel" id="tahap-alamat">
                    <h2>Informasi Penerima</h2>

                    <div class="field-grid">
                        <div class="field">
                            <label for="nama">Nama penerima</label>
                            <input id="nama" name="nama"
                                   autocomplete="name"
                                   value="<?php echo htmlspecialchars($checkout_nama, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Nama lengkap" required>
                        </div>

                        <div class="field">
                            <label for="telepon">Nomor telepon</label>
                            <input id="telepon" name="telepon"
                                   type="tel" autocomplete="tel"
                                   value="<?php echo htmlspecialchars($checkout_telepon, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="08xxxxxxxxxx" required>
                        </div>

                        <div class="field full">
                            <label for="alamat">Alamat lengkap</label>
                            <textarea id="alamat" name="alamat"
                                      autocomplete="street-address"
                                      placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan"
                                      required><?php echo htmlspecialchars($checkout_alamat, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        </div>

                        <div class="field full">
                            <label for="catatan">
                                Catatan pesanan (opsional)
                            </label>
                            <input id="catatan" name="catatan"
                                   placeholder="Contoh: titip di satpam">
                        </div>
                    </div>
                </div>

                <div class="panel" id="tahap-pengiriman">
                    <h2>Pilih Jasa Pengiriman</h2>

                    <div class="payment-list">

                        <label class="payment-option">
                            <input type="radio" name="metode_kirim"
                                   value="self_pickup" required>

                            <span class="pay-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0f2a4a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l2-5h14l2 5"></path><path d="M4 9v11h16V9"></path><path d="M9 20v-6h6v6"></path></svg>
                            </span>

                            <span class="pay-copy">
                                <strong>Self Pickup</strong>
                                <small>Ambil pesanan langsung di toko</small>
                            </span>

                            <span class="pay-tag">Gratis</span>
                        </label>

                        <label class="payment-option">
                            <input type="radio" name="metode_kirim"
                                   value="store_delivery" required checked>

                            <span class="pay-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0f2a4a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="5" width="14" height="11"></rect><polygon points="15 8 19 8 22 11 22 16 15 16 15 8"></polygon><circle cx="5.5" cy="18.5" r="2"></circle><circle cx="18.5" cy="18.5" r="2"></circle></svg>
                            </span>

                            <span class="pay-copy">
                                <strong>Store Delivery</strong>
                                <small>Pesanan diantar oleh toko</small>
                            </span>

                            <span class="pay-tag">Rp3.000/KM</span>
                        </label>

                    </div>
                </div>

                <div class="panel" id="tahap-pembayaran">
                    <h2>Pilih Metode Pembayaran</h2>

                    <div class="payment-list">

                        <label class="payment-option">
                            <input type="radio" name="metode"
                                   value="transfer" required>

                            <span class="pay-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0f2a4a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
                            </span>

                            <span class="pay-copy">
                                <strong>Transfer Bank</strong>
                                <small>Transfer melalui rekening bank</small>
                            </span>

                            <span class="pay-tag">Bank</span>
                        </label>

                        <label class="payment-option">
                            <input type="radio" name="metode"
                                   value="e_wallet">

                            <span class="pay-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0f2a4a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12V8H6a2 2 0 0 1-2-2c0-1.1.9-2 2-2h12v4"></path><path d="M4 6v12a2 2 0 0 0 2 2h14v-4"></path><path d="M18 12a2 2 0 0 0-2 2c0 1.1.9 2 2 2h4v-4h-4z"></path></svg>
                            </span>

                            <span class="pay-copy">
                                <strong>E-Wallet</strong>
                                <small>Dompet digital yang tersedia</small>
                            </span>

                            <span class="pay-tag">Digital</span>
                        </label>

                        <label class="payment-option">
                            <input type="radio" name="metode"
                                   value="qris">

                            <span class="pay-icon">
                                 <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0f2a4a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><line x1="7" y1="7" x2="7" y2="7"></line><line x1="18" y1="7" x2="18" y2="7"></line><line x1="18" y1="18" x2="18" y2="18"></line><line x1="7" y1="18" x2="7" y2="18"></line></svg>
                            </span>
                            <span class="pay-copy">
                                <strong>QRIS</strong>
                                <small>Bayar dengan scan kode QR</small>
                            </span>

                            <span class="pay-tag">Scan QR</span>
                        </label>

                        <label class="payment-option">
                            <input type="radio" name="metode"
                                   value="COD">

                            <span class="pay-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0f2a4a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                            </span>

                            <span class="pay-copy">
                                <strong>COD (Bayar di Tempat)</strong>
                                <small>Bayar saat pesanan diterima</small>
                            </span>

                            <span class="pay-tag">Tunai</span>
                        </label>

                    </div>
                </div>

            </form>
        </section>

        <!-- RINGKASAN PESANAN -->

        <aside>
            <div class="panel">
                <h2>Ringkasan Pesanan</h2>

                <div id="orderItems">
                    <p class="empty">Memuat isi keranjang...</p>
                </div>

                <div class="sum-row">
                    <span>Subtotal</span>
                    <strong id="subtotal">Rp0</strong>
                </div>

                <div class="sum-row">
                    <span>Jarak Pengiriman</span>
                    <strong id="jarak">-</strong>
                </div>

                <div class="sum-row">
                    <span>Ongkir</span>
                    <strong id="shipping">Rp0</strong>
                </div>

                <div class="sum-row total">
                    <span>Total</span>
                    <strong id="grandTotal">Rp0</strong>
                </div>

                <button class="btn" id="confirmBtn"
                        type="submit" form="checkoutForm">
                    Konfirmasi Pesanan &nbsp; 
                </button>

                <p class="muted">
                    Periksa kembali jumlah dan total belanja
                    sebelum konfirmasi.
                </p>

                <div class="notice">
                    Pesanan akan disimpan ke database setelah Anda
                    menekan tombol konfirmasi. Pembayaran online
                    tetap menunggu verifikasi admin.
                </div>
            </div>
        </aside>

    </div>
</main>

<script>
/* ================= KERANJANG ================= */

const rupiah = angka =>
    'Rp' + Math.round(Number(angka) || 0)
        .toLocaleString('id-ID');

/* Jarak dan ongkir diambil dari server (Rp3.000 per KM) */
let dataOngkir = {
    jarak: null,
    teksJarak: '-',
    ongkir: null
};
let penundaOngkir = null;
let urutanOngkir = 0;

function pilihanPengiriman() {
    const terpilih = document.querySelector(
        'input[name="metode_kirim"]:checked'
    );

    return terpilih ? terpilih.value : 'store_delivery';
}

/* Checkout langsung dari tombol "Beli Sekarang" memakai data terpisah
   agar isi keranjang pembeli tidak ikut berubah. */
const KUNCI_BELI_LANGSUNG = 'warungBeliLangsung';

function checkoutLangsung() {
    return new URLSearchParams(window.location.search).get('langsung') === '1';
}

function readBeliLangsung() {
    try {
        const item = JSON.parse(
            localStorage.getItem(KUNCI_BELI_LANGSUNG) || 'null'
        );

        if (!item || typeof item !== 'object') {
            return [];
        }

        const jumlah = Number(item.quantity);

        if (!Number.isFinite(jumlah) || jumlah < 1) {
            return [];
        }

        item.quantity = jumlah;

        return [item];
    } catch (error) {
        return [];
    }
}

function readCartTersimpan() {
    try {
        return JSON.parse(
            localStorage.getItem('warungCart') || '[]'
        );
    } catch (error) {
        return [];
    }
}

function readCart() {
    if (checkoutLangsung()) {
        return readBeliLangsung();
    }

    return readCartTersimpan();
}

function escapeHTML(value) {
    return String(value ?? '').replace(/[&<>"']/g, karakter => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[karakter]));
}

function updateCartCount() {
    const cart = readCartTersimpan();

    const totalBarang = cart.reduce((jumlah, item) => {
        return jumlah + (Number(item.quantity) || 0);
    }, 0);

    const elemen = document.getElementById('cartCount');

    if (elemen) {
        elemen.textContent = totalBarang;
    }
}

function renderCheckout() {
    const cart = readCart();

    const subtotal = cart.reduce((total, item) => {
        const harga = Number(item.price) || 0;
        const jumlah = Number(item.quantity) || 0;

        return total + (harga * jumlah);
    }, 0);

    const metodeKirim = pilihanPengiriman();
    const ongkir = cart.length > 0
        ? (metodeKirim === 'self_pickup' ? 0 : (dataOngkir.ongkir ?? 0))
        : 0;
    const total = subtotal + ongkir;

    document.getElementById('subtotal').textContent =
        rupiah(subtotal);

    document.getElementById('jarak').textContent =
        cart.length === 0 ? '-' :
        (metodeKirim === 'self_pickup'
            ? 'Tidak diperlukan'
            : dataOngkir.teksJarak);

    document.getElementById('shipping').textContent =
        cart.length === 0 ? rupiah(0) :
        (metodeKirim === 'self_pickup'
            ? rupiah(0)
            : (dataOngkir.ongkir === null
                ? 'Menunggu alamat'
                : rupiah(dataOngkir.ongkir)));

    document.getElementById('grandTotal').textContent =
        rupiah(total);

    const daftarPesanan = document.getElementById('orderItems');

    if (cart.length === 0) {
        daftarPesanan.innerHTML =
            '<p class="empty">Keranjang kosong. ' +
            '<a href="produk.php"><u>Pilih produk</u></a> ' +
            'terlebih dahulu.</p>';
    } else {
        daftarPesanan.innerHTML = cart.map(item => {
            const nama = escapeHTML(item.name || 'Produk');
            const harga = Number(item.price) || 0;
            const jumlah = Number(item.quantity) || 0;
            const subtotalItem = harga * jumlah;

            return `
                <div class="order-item">
                    <div>
                        <div class="item-name">${nama}</div>
                        <div class="item-meta">
                            ${jumlah} × ${rupiah(harga)}
                        </div>
                    </div>

                    <div class="price">
                        ${rupiah(subtotalItem)}
                    </div>
                </div>
            `;
        }).join('');
    }

    const tombol = document.getElementById('confirmBtn');

    tombol.disabled = cart.length === 0;

    updateCartCount();
}

/* Tampilkan isi keranjang saat checkout dibuka */

renderCheckout();

/* Sesuaikan tautan kembali untuk checkout langsung dari detail produk */

function perbaruiTautanKembali() {

    if (!checkoutLangsung()) {
        return;
    }

    const tautan = document.getElementById('backLink');

    if (!tautan) {
        return;
    }

    tautan.textContent = '◄ Kembali ke produk';

    const item = readBeliLangsung()[0];

    if (item) {
        const idProduk = item.product_id ?? item.id ?? item.id_produk ?? 0;

        if (Number(idProduk) > 0) {
            tautan.href = 'detail_produk.php?id=' +
                encodeURIComponent(idProduk);
            return;
        }
    }

    tautan.href = 'produk.php';

}

perbaruiTautanKembali();

/* Ambil jarak dan ongkir dari server berdasarkan alamat pembeli */

async function hitungOngkir() {
    const alamat = document.getElementById('alamat').value.trim();
    const urutan = ++urutanOngkir;

    if (pilihanPengiriman() === 'self_pickup') {
        dataOngkir = {
            jarak: null,
            teksJarak: 'Tidak diperlukan',
            ongkir: 0
        };
        renderCheckout();
        return;
    }

    if (alamat.length < 15) {
        dataOngkir = {
            jarak: null,
            teksJarak: '-',
            ongkir: null
        };
        renderCheckout();
        return;
    }

    try {
        const response = await fetch(
            'checkout.php?hitung_ongkir=1&alamat=' +
                encodeURIComponent(alamat),
            { credentials: 'same-origin' }
        );
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Gagal menghitung ongkir.');
        }
        if (urutan !== urutanOngkir) return;

        dataOngkir = {
            jarak: result.jarak_km,
            teksJarak: result.jarak_teks === null ||
                result.jarak_teks === undefined ||
                result.jarak_teks === ''
                ? 'Koordinat belum tersedia'
                : result.jarak_teks,
            ongkir: result.ongkir
        };
    } catch (error) {
        if (urutan !== urutanOngkir) return;

        dataOngkir = {
            jarak: null,
            teksJarak: 'Koordinat belum tersedia',
            ongkir: null
        };
    }

    renderCheckout();
}

/* Hitung ulang ongkir saat jasa pengiriman atau alamat diganti */

document.querySelectorAll('input[name="metode_kirim"]').forEach(function(input) {
    input.addEventListener('change', function() {
        renderCheckout();
        hitungOngkir();
    });
});

const alamatInput = document.getElementById('alamat');

alamatInput.addEventListener('input', function() {
    clearTimeout(penundaOngkir);
    penundaOngkir = setTimeout(hitungOngkir, 700);
});

alamatInput.addEventListener('change', hitungOngkir);

/* Alamat dari profil pembeli langsung dihitung saat halaman dibuka */

if (
    pilihanPengiriman() === 'store_delivery' &&
    alamatInput.value.trim().length >= 15
) {
    hitungOngkir();
}

/* Perbarui jumlah jika keranjang berubah dari tab lain */

window.addEventListener('storage', function(event) {
    if (event.key === 'warungCart') {
        renderCheckout();
    }
});

/* ================= KONFIRMASI CHECKOUT ================= */

document.getElementById('checkoutForm').addEventListener('submit', async function(event) {
    event.preventDefault();

    const cart = readCart();
    if (!cart.length) {
        alert('Keranjang masih kosong. Silakan pilih produk terlebih dahulu.');
        return;
    }
    if (!this.reportValidity()) return;

    const metode = this.querySelector('input[name="metode"]:checked');
    if (!metode) {
        alert('Pilih metode pembayaran terlebih dahulu.');
        return;
    }

    const metodeKirim = this.querySelector('input[name="metode_kirim"]:checked');
    if (!metodeKirim) {
        alert('Pilih jasa pengiriman terlebih dahulu.');
        return;
    }
    if (metodeKirim.value === 'store_delivery' && dataOngkir.ongkir === null) {
        await hitungOngkir();

        if (dataOngkir.ongkir === null) {
            alert('Jarak pengiriman belum dapat dihitung. Silakan lengkapi alamat terlebih dahulu.');
            return;
        }
    }

    const tombol = document.getElementById('confirmBtn');
    tombol.disabled = true;
    const labelLama = tombol.textContent;
    tombol.textContent = 'Menyimpan pesanan...';

    const payload = {
        nama: document.getElementById('nama').value.trim(),
        telepon: document.getElementById('telepon').value.trim(),
        alamat: document.getElementById('alamat').value.trim(),
        catatan: document.getElementById('catatan').value.trim(),
        metode: metode.value,
        metode_kirim: metodeKirim.value,
        items: cart.map(item => ({
            product_id: item.product_id ?? item.id ?? item.id_produk ?? 0,
            name: item.name || '',
            quantity: Number(item.quantity)
        }))
    };

    try {
        const response = await fetch('checkout.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
            if (result.login) {
                alert(result.message);
                window.location.href = 'login.php';
                return;
            }
            throw new Error(result.message || 'Checkout gagal diproses.');
        }

        if (checkoutLangsung()) {
            localStorage.removeItem(KUNCI_BELI_LANGSUNG);
        } else {
            localStorage.removeItem('warungCart');
            localStorage.removeItem('cart');
        }

        window.location.href = 'pembayaran.php?order_code=' +
           encodeURIComponent(result.order_code);   
    } catch (error) {
        alert('Gagal menyimpan pesanan: ' + error.message);
    } finally {
        tombol.disabled = false;
        tombol.textContent = labelLama;
        renderCheckout();
    }
});

/* ================= PROGRESS CHECKOUT ================= */

(function () {
    const stepper = document.getElementById('checkoutSteps');

    if (!stepper) {
        return;
    }

    const langkah = Array.from(stepper.querySelectorAll('.step'));
    const garis = Array.from(stepper.querySelectorAll('.line'));
    const panel = [
        null,
        document.getElementById('tahap-alamat'),
        document.getElementById('tahap-pengiriman'),
        document.getElementById('tahap-pembayaran')
    ];

    const jumlahTahap = langkah.length;
    let tahapAktif = 1;
    let offsetHeader = 96;
    const headerUtama = document.querySelector('header');

    function aturOffsetPanel() {
        const tinggi = headerUtama
            ? headerUtama.getBoundingClientRect().height
            : 78;

        offsetHeader = Math.ceil(tinggi) + 16;

        panel.forEach(function (item) {
            if (item) {
                item.style.scrollMarginTop = offsetHeader + 'px';
            }
        });
    }

    function terapkanProgress(aktif) {
        tahapAktif = Math.min(Math.max(aktif, 1), jumlahTahap - 1);

        langkah.forEach(function (item, index) {
            const nomor = item.dataset.number || String(index + 1);
            const lingkaran = item.querySelector('.circle');

            item.classList.remove('active', 'done');

            if (index < tahapAktif) {
                item.classList.add('done');

                if (lingkaran) {
                    lingkaran.textContent = '✓';
                }
            } else {
                if (index === tahapAktif) {
                    item.classList.add('active');
                }

                if (lingkaran) {
                    lingkaran.textContent = nomor;
                }
            }
        });

        garis.forEach(function (item, index) {
            item.classList.toggle('done', index < tahapAktif);
        });
    }

    function tahapDariPosisi() {
        if (!panel[1]) {
            return 1;
        }

        if (
            window.scrollY > 0 &&
            window.innerHeight + window.scrollY >=
                document.documentElement.scrollHeight - 4
        ) {
            return jumlahTahap - 1;
        }

        const ambang = offsetHeader + 40;
        let hasil = 1;

        for (let i = 1; i < jumlahTahap; i++) {
            if (!panel[i]) {
                continue;
            }

            if (panel[i].getBoundingClientRect().top <= ambang) {
                hasil = i;
            }
        }

        return hasil;
    }

    function perbaruiDariPosisi() {
        const aktif = tahapDariPosisi();

        if (aktif !== tahapAktif) {
            terapkanProgress(aktif);
        }
    }

    let sedangScroll = false;

    function gulirKe(id, indeks) {
        const tujuan = document.getElementById(id);

        if (!tujuan) {
            return;
        }

        if (Number.isFinite(indeks)) {
            terapkanProgress(indeks);
        }

        sedangScroll = true;
        tujuan.scrollIntoView({ behavior: 'smooth', block: 'start' });

        window.clearTimeout(gulirKe.penunda);
        gulirKe.penunda = window.setTimeout(function () {
            sedangScroll = false;
        }, 800);
    }

    function jalankanTahap(target, indeks) {
        if (!target) {
            return;
        }

        if (target === 'cart.php') {
            window.location.href = target;
            return;
        }

        gulirKe(target, indeks);
    }

    document.querySelectorAll('.step[data-target]').forEach(function (tahap) {
        const target = tahap.dataset.target;
        const indeks = Number(tahap.dataset.step);

        tahap.setAttribute('role', 'link');
        tahap.setAttribute('tabindex', '0');
        tahap.setAttribute('title', 'Buka tahap ini');

        tahap.addEventListener('click', function () {
            jalankanTahap(target, indeks);
        });

        tahap.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                jalankanTahap(target, indeks);
            }
        });
    });

    window.addEventListener('scroll', function () {
        if (!sedangScroll) {
            perbaruiDariPosisi();
        }
    }, { passive: true });

    window.addEventListener('resize', function () {
        aturOffsetPanel();
        perbaruiDariPosisi();
    });

    window.addEventListener('load', function () {
        aturOffsetPanel();
        perbaruiDariPosisi();
    });

    aturOffsetPanel();
    terapkanProgress(1);
    perbaruiDariPosisi();
})();
</script>

</body>
</html>