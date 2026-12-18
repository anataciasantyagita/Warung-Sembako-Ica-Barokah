<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int) $_SESSION['user_id'];

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function labelReview($status) {
    $daftar = [
        'pending' => 'Menunggu Persetujuan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak'
    ];

    return $daftar[$status] ?? ucfirst((string) $status);
}

function kelasReview($status) {
    if ($status === 'approved') {
        return 'success';
    }

    if ($status === 'rejected') {
        return 'danger';
    }

    return 'warning';
}

$pesan = '';
$error = '';

// =====================================================
// SIMPAN ULASAN
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_ulasan'])) {

    $order_id = (int) ($_POST['order_id'] ?? 0);
    $product_id = (int) ($_POST['product_id'] ?? 0);
    $rating = (int) ($_POST['rating'] ?? 0);
    $komentar = trim((string) ($_POST['comment'] ?? ''));

    if ($order_id <= 0 || $product_id <= 0) {
        $error = 'Data pesanan atau produk tidak valid.';
    } elseif ($rating < 1 || $rating > 5) {
        $error = 'Rating harus berada di antara 1 sampai 5 bintang.';
    } elseif (strlen($komentar) > 1000) {
        $error = 'Komentar maksimal 1000 karakter.';
    } else {

        try {
            $conn->begin_transaction();

            // Pastikan pesanan milik customer dan sudah selesai.
            $stmt = $conn->prepare(
                "SELECT order_id, order_status
                 FROM orders
                 WHERE order_id = ? AND user_id = ?
                 FOR UPDATE"
            );

            if (!$stmt) {
                throw new Exception('Gagal memeriksa pesanan.');
            }

            $stmt->bind_param("ii", $order_id, $user_id);
            $stmt->execute();
            $pesanan = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$pesanan) {
                throw new Exception('Pesanan tidak ditemukan.');
            }

            if ($pesanan['order_status'] !== 'completed') {
                throw new Exception(
                    'Ulasan hanya dapat diberikan untuk pesanan yang sudah selesai.'
                );
            }

            // Pastikan produk benar-benar ada dalam pesanan tersebut.
            $stmt = $conn->prepare(
                "SELECT order_item_id
                 FROM order_items
                 WHERE order_id = ? AND product_id = ?
                 LIMIT 1"
            );

            if (!$stmt) {
                throw new Exception('Gagal memeriksa produk pesanan.');
            }

            $stmt->bind_param("ii", $order_id, $product_id);
            $stmt->execute();
            $produk_dibeli = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$produk_dibeli) {
                throw new Exception(
                    'Produk ini tidak ditemukan dalam pesanan Anda.'
                );
            }

            // Cegah ulasan ganda untuk produk yang sama pada pesanan yang sama.
            $stmt = $conn->prepare(
                "SELECT review_id
                 FROM reviews
                 WHERE user_id = ? AND product_id = ? AND order_id = ?
                 LIMIT 1
                 FOR UPDATE"
            );

            if (!$stmt) {
                throw new Exception('Gagal memeriksa ulasan.');
            }

            $stmt->bind_param("iii", $user_id, $product_id, $order_id);
            $stmt->execute();
            $sudah_ada = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($sudah_ada) {
                throw new Exception(
                    'Anda sudah memberikan ulasan untuk produk ini pada pesanan tersebut.'
                );
            }

            $stmt = $conn->prepare(
                "INSERT INTO reviews
                    (user_id, product_id, order_id, rating, comment, status)
                 VALUES (?, ?, ?, ?, ?, 'approved')"
            );

            if (!$stmt) {
                throw new Exception('Gagal menyiapkan ulasan.');
            }

            $stmt->bind_param(
                "iiiss",
                $user_id,
                $product_id,
                $order_id,
                $rating,
                $komentar
            );

            if (!$stmt->execute()) {
                throw new Exception('Ulasan gagal disimpan.');
            }

            $stmt->close();

            $conn->commit();

            header(
                "Location: ulasan.php?pesan=terkirim&order_id=" . $order_id
                . "#produk-" . $product_id
            );
            exit;

        } catch (Throwable $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

if (isset($_GET['pesan']) && $_GET['pesan'] === 'terkirim') {
    $pesan = 'Ulasan berhasil dikirim dan langsung tampil di halaman produk.';
}

// =====================================================
// PESANAN SELESAI UNTUK DIULAS
// =====================================================

$filter_order = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;

$sql_pesanan = "
    SELECT
        o.order_id,
        o.order_code,
        o.ordered_at
    FROM orders o
    WHERE o.user_id = ?
      AND o.order_status = 'completed'
";

if ($filter_order > 0) {
    $sql_pesanan .= " AND o.order_id = ?";
}

$sql_pesanan .= " ORDER BY o.ordered_at DESC, o.order_id DESC";

$stmt = $conn->prepare($sql_pesanan);

if ($stmt) {
    if ($filter_order > 0) {
        $stmt->bind_param("ii", $user_id, $filter_order);
    } else {
        $stmt->bind_param("i", $user_id);
    }

    $stmt->execute();
    $hasil_pesanan = $stmt->get_result();
    $stmt->close();
} else {
    $hasil_pesanan = false;
}

$daftar_pesanan = [];

if ($hasil_pesanan) {
    while ($row = $hasil_pesanan->fetch_assoc()) {
        $daftar_pesanan[$row['order_id']] = $row;
        $daftar_pesanan[$row['order_id']]['items'] = [];
    }
}

if (count($daftar_pesanan) > 0) {

    $stmt_item = $conn->prepare(
        "SELECT product_id, product_name, price, quantity
         FROM order_items
         WHERE order_id = ?
         ORDER BY order_item_id ASC"
    );

    $stmt_review = $conn->prepare(
        "SELECT review_id, rating, comment, status, created_at
         FROM reviews
         WHERE order_id = ? AND product_id = ? AND user_id = ?
         LIMIT 1"
    );

    foreach ($daftar_pesanan as $id_pesanan => $data) {

        if (!$stmt_item) {
            break;
        }

        $stmt_item->bind_param("i", $id_pesanan);
        $stmt_item->execute();
        $hasil_item = $stmt_item->get_result();

        while ($item = $hasil_item->fetch_assoc()) {

            $item['review'] = null;

            if ($stmt_review) {
                $stmt_review->bind_param(
                    "iii",
                    $id_pesanan,
                    $item['product_id'],
                    $user_id
                );
                $stmt_review->execute();
                $item['review'] = $stmt_review->get_result()->fetch_assoc();
            }

            $daftar_pesanan[$id_pesanan]['items'][] = $item;
        }
    }

    if ($stmt_item) {
        $stmt_item->close();
    }

    if ($stmt_review) {
        $stmt_review->close();
    }
}

// =====================================================
// SEMUA ULASAN MILIK CUSTOMER
// =====================================================

$ulasan_saya = [];

$stmt = $conn->prepare(
    "SELECT
        r.review_id,
        r.rating,
        r.comment,
        r.status,
        r.created_at,
        p.product_id,
        p.name AS product_name,
        o.order_code
     FROM reviews r
     LEFT JOIN products p ON p.product_id = r.product_id
     LEFT JOIN orders o ON o.order_id = r.order_id
     WHERE r.user_id = ?
     ORDER BY r.created_at DESC, r.review_id DESC"
);

if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $hasil_ulasan = $stmt->get_result();

    while ($row = $hasil_ulasan->fetch_assoc()) {
        $ulasan_saya[] = $row;
    }

    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ulasan & Rating - Warung Sembako Ica Barokah</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"
    >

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

        .top-bar {
            width: 100%;
            height: 45px;
            background: #102b48;
            color: #fff;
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
            font-size: 20px;
            font-weight: 700;
            color: #102b48;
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

        main {
            max-width: 1000px;
            margin: 35px auto 60px;
            padding: 0 20px;
        }

        .page-title {
            margin: 0 0 8px;
            font-size: 28px;
        }

        .page-description {
            margin: 0 0 24px;
            color: #718096;
            font-size: 14px;
            line-height: 1.6;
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

        .notice {
            padding: 14px 16px;
            margin-bottom: 20px;
            border-radius: 9px;
            background: #e7f6ec;
            color: #236b3a;
            line-height: 1.55;
        }

        .notice.error {
            background: #fdeaea;
            color: #a32020;
        }

        .card {
            background: #fff;
            border: 1px solid #edf0f4;
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 20px;
            box-shadow: 0 4px 16px rgba(16, 45, 74, .04);
        }

        .card h2 {
            margin: 0 0 8px;
            font-size: 21px;
        }

        .order-code {
            color: #718096;
            font-size: 13px;
            margin-bottom: 16px;
        }

        .product-row {
            border-top: 1px solid #eef1f5;
            padding: 18px 0;
        }

        .product-row:first-of-type {
            border-top: none;
        }

        .product-name {
            font-size: 17px;
            font-weight: bold;
        }

        .product-meta {
            color: #718096;
            font-size: 12px;
            margin-top: 4px;
        }

        .review-form {
            margin-top: 14px;
            background: #f8fafc;
            border: 1px solid #e5eaf0;
            border-radius: 10px;
            padding: 15px;
        }

        .form-row {
            margin-bottom: 12px;
        }

        .form-row label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 7px;
        }

        .form-row select,
        .form-row textarea {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #d9e0e8;
            border-radius: 8px;
            font: inherit;
            color: #102d4a;
            background: #fff;
        }

        .form-row textarea {
            min-height: 90px;
            resize: vertical;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            font-size: 13px;
        }

        .button-primary {
            background: #102d4a;
            color: #fff;
        }

        .button-gold {
            background: #d99b27;
            color: #fff;
        }

        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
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

        .stars {
            color: #d29a2e;
            letter-spacing: 2px;
            font-size: 17px;
        }

        .existing-review {
            margin-top: 12px;
            padding: 13px 14px;
            background: #f0fdf4;
            border: 1px solid #dcfce7;
            border-radius: 9px;
            line-height: 1.6;
            font-size: 14px;
        }

        .existing-review .comment {
            margin-top: 7px;
            color: #334155;
        }

        .review-history .history-item {
            border-top: 1px solid #eef1f5;
            padding: 15px 0;
        }

        .review-history .history-item:first-child {
            border-top: none;
            padding-top: 0;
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

        @media (max-width: 1150px) {
            header nav {
                gap: 20px;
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
                overflow-x: auto;
                gap: 24px;
            }

            header nav a {
                padding: 10px 0;
            }

            header nav a.active::after {
                display: none;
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

            main {
                padding: 0 14px;
                margin-top: 25px;
            }

            .page-title {
                font-size: 24px;
            }

            .card {
                padding: 18px;
            }
        }
    </style>
</head>
<body>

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

<main>

    <a class="back-link" href="akun.php?tab=pesanan">
        ◄ Kembali ke Pesanan Saya
    </a>

    <h1 class="page-title">Ulasan &amp; Rating</h1>

    <p class="page-description">
        Berikan rating bintang 1–5 dan komentar untuk produk yang sudah Anda beli.
        Ulasan hanya dapat dikirim untuk pesanan yang sudah selesai dan tidak dapat
        dikirim dua kali untuk produk yang sama pada satu pesanan.
    </p>

    <?php if ($pesan !== ''): ?>
        <div class="notice"><?= e($pesan) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="notice error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (count($daftar_pesanan) === 0): ?>

        <div class="card">
            <div class="empty-state">
                <i class="fas fa-star"></i>
                <p>
                    Belum ada pesanan selesai yang dapat diulas.
                    Ulasan dapat diberikan setelah pesanan dikonfirmasi diterima.
                </p>
            </div>
        </div>

    <?php else: ?>

        <?php foreach ($daftar_pesanan as $pesanan): ?>

            <div class="card">

                <h2>Pesanan <?= e($pesanan['order_code']) ?></h2>

                <div class="order-code">
                    <?= date(
                        'd/m/Y H:i',
                        strtotime($pesanan['ordered_at'])
                    ) ?>
                </div>

                <?php foreach ($pesanan['items'] as $item): ?>

                    <div
                        class="product-row"
                        id="produk-<?= (int) $item['product_id'] ?>"
                    >

                        <div class="product-name">
                            <?= e($item['product_name']) ?>
                        </div>

                        <div class="product-meta">
                            <?= (int) $item['quantity'] ?> ×
                            Rp<?= number_format((float) $item['price'], 0, ',', '.') ?>
                        </div>

                        <?php if ($item['review']): ?>

                            <?php $review = $item['review']; ?>

                            <div class="existing-review">
                                <div class="stars">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?= $i <= (int) $review['rating'] ? '★' : '☆' ?>
                                    <?php endfor; ?>
                                    <span style="font-size:12px;color:#718096;letter-spacing:0;">
                                        (<?= (int) $review['rating'] ?>/5)
                                    </span>
                                </div>

                                <div style="margin-top:8px;">
                                    Status:
                                    <span class="badge <?= e(kelasReview($review['status'])) ?>">
                                        <?= e(labelReview($review['status'])) ?>
                                    </span>
                                </div>

                                <?php if (trim((string) $review['comment']) !== ''): ?>
                                    <div class="comment">
                                        <?= nl2br(e($review['comment'])) ?>
                                    </div>
                                <?php endif; ?>

                                <div class="product-meta" style="margin-top:8px;">
                                    Dikirim <?= date(
                                        'd/m/Y H:i',
                                        strtotime($review['created_at'])
                                    ) ?>
                                </div>
                            </div>

                        <?php else: ?>

                            <form method="POST" class="review-form">

                                <input
                                    type="hidden"
                                    name="order_id"
                                    value="<?= (int) $pesanan['order_id'] ?>"
                                >
                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= (int) $item['product_id'] ?>"
                                >

                                <div class="form-row">
                                    <label>Rating Bintang</label>
                                    <select name="rating" required>
                                        <option value="">-- Pilih Rating --</option>
                                        <option value="5">★★★★★ (5 - Sangat Baik)</option>
                                        <option value="4">★★★★☆ (4 - Baik)</option>
                                        <option value="3">★★★☆☆ (3 - Cukup)</option>
                                        <option value="2">★★☆☆☆ (2 - Kurang)</option>
                                        <option value="1">★☆☆☆☆ (1 - Buruk)</option>
                                    </select>
                                </div>

                                <div class="form-row">
                                    <label>Komentar (opsional)</label>
                                    <textarea
                                        name="comment"
                                        maxlength="1000"
                                        placeholder="Ceritakan pengalaman Anda dengan produk ini..."
                                    ></textarea>
                                </div>

                                <button
                                    type="submit"
                                    name="simpan_ulasan"
                                    class="button button-primary"
                                    onclick="return confirm('Kirim ulasan ini? Ulasan tidak dapat dikirim ulang untuk produk dan pesanan yang sama.');"
                                >
                                    <i class="fas fa-paper-plane"></i>
                                    Kirim Ulasan
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

    <div class="card review-history">

        <h2>Riwayat Ulasan Saya</h2>

        <?php if (count($ulasan_saya) === 0): ?>

            <div class="empty-state" style="margin-top:15px;">
                <i class="fas fa-comment-dots"></i>
                <p>Belum ada ulasan yang Anda kirim.</p>
            </div>

        <?php else: ?>

            <?php foreach ($ulasan_saya as $ulasan): ?>

                <div class="history-item">

                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                        <strong>
                            <?= e($ulasan['product_name'] ?: 'Produk') ?>
                        </strong>

                        <span class="badge <?= e(kelasReview($ulasan['status'])) ?>">
                            <?= e(labelReview($ulasan['status'])) ?>
                        </span>
                    </div>

                    <div class="product-meta">
                        Pesanan <?= e($ulasan['order_code'] ?: '-') ?> ·
                        <?= date(
                            'd/m/Y H:i',
                            strtotime($ulasan['created_at'])
                        ) ?>
                    </div>

                    <div class="stars" style="margin-top:6px;">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <?= $i <= (int) $ulasan['rating'] ? '★' : '☆' ?>
                        <?php endfor; ?>
                        <span style="font-size:12px;color:#718096;letter-spacing:0;">
                            (<?= (int) $ulasan['rating'] ?>/5)
                        </span>
                    </div>

                    <?php if (trim((string) $ulasan['comment']) !== ''): ?>
                        <div style="margin-top:7px;color:#334155;line-height:1.6;">
                            <?= nl2br(e($ulasan['comment'])) ?>
                        </div>
                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
