<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

mysqli_set_charset($conn, "utf8mb4");

/* =====================================================
   AMBIL ID PRODUK
===================================================== */

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    die("ID produk tidak valid.");
}


/* =====================================================
   AMBIL DATA PRODUK
===================================================== */

$query = "SELECT 
            products.*,
            categories.name AS category_name
          FROM products
          LEFT JOIN categories 
            ON products.category_id = categories.category_id
          LEFT JOIN stocks
            ON products.product_id = stocks.product_id
          WHERE products.product_id = ?
          LIMIT 1";

$stmtProduk = mysqli_prepare($conn, $query);

if (!$stmtProduk) {
    die("Gagal membaca data produk.");
}

mysqli_stmt_bind_param($stmtProduk, "i", $product_id);
mysqli_stmt_execute($stmtProduk);
$result = mysqli_stmt_get_result($stmtProduk);

if (!$result || mysqli_num_rows($result) == 0) {
    die("Produk tidak ditemukan.");
}

$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmtProduk);


/* =====================================================
   DATA PRODUK
===================================================== */

$product_name = $product['name'] ?? 'Produk';

$price = isset($product['price'])
    ? (float)$product['price']
    : 0;

$stock = isset($product['stock'])
    ? (int)$product['stock']
    : (isset($product['quantity']) ? (int)$product['quantity'] : 10);

// Jika stok belum diinput melalui POV admin, sementara gunakan stok awal 10 unit.

$description = !empty($product['description'])
    ? $product['description']
    : 'Produk berkualitas untuk memenuhi kebutuhan sehari-hari.';

$category_name = !empty($product['category_name'])
    ? $product['category_name']
    : 'Sembako';


/* =====================================================
   GAMBAR PRODUK
===================================================== */

$image = !empty($product['image'])
    ? $product['image']
    : '';

if ($image != '') {

    /*
       Kalau database sudah menyimpan:
       beras.jpg

       maka menjadi:
       images/beras.jpg
    */

    if (
        strpos($image, 'http://') === 0 ||
        strpos($image, 'https://') === 0
    ) {
        $image_path = $image;
    } else {

        if (strpos($image, 'images/') === 0) {
            $image_path = $image;
        } else {
            $image_path = 'images/' . $image;
        }
    }

} else {

    $image_path = 'images/no-image.png';
}


/* =====================================================
   RATING
===================================================== */

$total_reviews = 0;
$average_rating = 0;
$daftar_ulasan = [];

/* Ringkasan rating dari seluruh ulasan pembeli. */

$queryRating = "
    SELECT
        COUNT(*) AS total,
        COALESCE(AVG(rating), 0) AS rata_rata
    FROM reviews
    WHERE product_id = ?
      AND status <> 'rejected'
";

$stmtRating = mysqli_prepare($conn, $queryRating);

if ($stmtRating) {

    mysqli_stmt_bind_param($stmtRating, "i", $product_id);
    mysqli_stmt_execute($stmtRating);

    $hasilRating = mysqli_stmt_get_result($stmtRating);

    if ($hasilRating && $barisRating = mysqli_fetch_assoc($hasilRating)) {
        $total_reviews = (int)$barisRating['total'];
        $average_rating = (float)$barisRating['rata_rata'];
    }

    mysqli_stmt_close($stmtRating);
}

/* Daftar ulasan terbaru dari pembeli. */

$queryUlasan = "
    SELECT
        r.rating,
        r.comment,
        r.created_at,
        u.name AS nama_pelanggan
    FROM reviews r
    LEFT JOIN users u ON u.user_id = r.user_id
    WHERE r.product_id = ?
      AND r.status <> 'rejected'
    ORDER BY r.created_at DESC, r.review_id DESC
";

$stmtUlasan = mysqli_prepare($conn, $queryUlasan);

if ($stmtUlasan) {

    mysqli_stmt_bind_param($stmtUlasan, "i", $product_id);
    mysqli_stmt_execute($stmtUlasan);

    $hasilUlasan = mysqli_stmt_get_result($stmtUlasan);

    while ($hasilUlasan && $barisUlasan = mysqli_fetch_assoc($hasilUlasan)) {
        $daftar_ulasan[] = $barisUlasan;
    }

    mysqli_stmt_close($stmtUlasan);
}


/* =====================================================
   FORMAT HARGA
===================================================== */

$formatted_price = 'Rp' . number_format(
    $price,
    0,
    ',',
    '.'
);

?>
<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
    <?php echo htmlspecialchars($product_name); ?>
    - Warung Sembako Ica Barokah
</title>


<style>

/* =====================================================
   RESET
===================================================== */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #ffffff;
    color: #172f4d;
}


/* =====================================================
   TOP BAR
===================================================== */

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
    color: white;
}


/* =====================================================
   HEADER
===================================================== */

header {
    width: 100%;
    height: 78px;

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
}

.logo span {
    display: block;

    color: #d29a2e;

    font-size: 14px;
    font-weight: 600;

    margin-top: 3px;
}


/* NAVBAR */

nav {
    display: flex;
    align-items: center;
    justify-content: center;

    gap: 34px;
}

nav a {
    position: relative;

    text-decoration: none;

    color: #172f4d;

    font-size: 14px;
    font-weight: 600;

    padding: 30px 0;
}

nav a:hover {
    color: #d29a2e;
}


/* PRODUK AKTIF */

nav a.produk-active {
    color: #d29a2e;
}

nav a.produk-active::after {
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


/* =====================================================
   BAGIAN KANAN HEADER
===================================================== */

.header-right {
    display: flex;
    align-items: center;

    gap: 14px;

    min-width: 320px;

    justify-content: flex-end;
}


/* SEARCH */

.search-box {
    width: 230px;
    height: 42px;

    background: #f5f5f5;

    border-radius: 25px;

    display: flex;
    align-items: center;

    padding: 0 15px;
}

.search-box input {
    border: none;
    outline: none;

    background: transparent;

    width: 100%;

    font-size: 13px;
}


/* CART HEADER */

.cart {
    position: relative;

    font-size: 22px;

    color: #102b48;

    cursor: pointer;

    text-decoration: none;

    display: flex;
    align-items: center;
}

.cart img {
    width: 24px;
    height: 24px;

    object-fit: contain;
}

.cart-number {
            position: absolute;

            top: -7px;
            right: -8px;

            width: 17px;
            height: 17px;

            background: #d29a2e;
            color: white;

            border-radius: 50%;

            font-size: 9px;

            display: flex;
            align-items: center;
            justify-content: center;
        }


/* LOGIN */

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


/* =====================================================
   BREADCRUMB
===================================================== */

.breadcrumb {
    max-width: 1180px;

    margin: 0 auto;

    padding: 25px 25px 10px;

    color: #999;

    font-size: 12px;
}

.breadcrumb a {
    color: #999;

    text-decoration: none;
}

.breadcrumb a:hover {
    color: #d29a2e;
}

.breadcrumb span {
    margin: 0 7px;
}


/* =====================================================
   DETAIL PRODUK
===================================================== */

.product-detail {
    max-width: 1180px;

    margin: 0 auto;

    padding: 20px 25px 60px;

    display: grid;

    grid-template-columns: 43% 57%;

    gap: 55px;
}


/* =====================================================
   GAMBAR PRODUK
===================================================== */

.product-gallery {
    display: flex;

    justify-content: center;

    align-items: flex-start;
}

.main-image {
    width: 410px;
    height: 410px;

    background: #ffffff;

    border-radius: 10px;

    display: flex;

    align-items: center;
    justify-content: center;

    overflow: hidden;

    border: 1px solid #eeeeee;
}

.main-image img {
    width: 78%;
    height: 78%;

    object-fit: contain;
}


/* =====================================================
   INFO PRODUK
===================================================== */

.product-info {
    padding-top: 5px;
}


/* NAMA PRODUK */

.product-info h1 {
    color: #102b48;

    font-size: 38px;

    line-height: 1.2;

    margin-bottom: 10px;
}


/* =====================================================
   RATING
===================================================== */

.rating {
    display: flex;

    align-items: center;

    gap: 8px;

    margin-bottom: 18px;
}

.stars {
    display: flex;

    gap: 2px;

    font-size: 18px;

    letter-spacing: 1px;
}

.star {
    color: #d1d1d1;
}

.star.active {
    color: #d29a2e;
}

.review-count {
    color: #777;

    font-size: 13px;
}


/* =====================================================
   HARGA
===================================================== */

.product-price {
    color: #102b48;

    font-size: 32px;

    font-weight: 700;

    margin-bottom: 10px;
}


/* =====================================================
   STOK
===================================================== */

.stock {
    font-size: 13px;

    margin-bottom: 14px;

    color: #5b9b67;
}

.stock.empty {
    color: #d9534f;
}



/* =====================================================
   JUMLAH
===================================================== */

.quantity-title {
    font-size: 14px;

    font-weight: 600;

    color: #172f4d;

    margin-bottom: 9px;
}

.quantity-box {
    width: 170px;
    height: 48px;

    display: flex;

    border: 1px solid #dcdcdc;

    border-radius: 10px;

    overflow: hidden;

    margin-bottom: 20px;
}

.quantity-box button {
    width: 52px;

    border: none;

    background: white;

    color: #172f4d;

    font-size: 21px;

    cursor: pointer;
}

.quantity-box button:hover {
    background: #f7f7f7;
}

.quantity-box input {
    flex: 1;

    width: 60px;

    border: none;

    border-left: 1px solid #eeeeee;
    border-right: 1px solid #eeeeee;

    outline: none;

    text-align: center;

    font-size: 15px;

    color: #172f4d;
}


/* =====================================================
   BUTTON
===================================================== */

.action-buttons {
    display: flex;

    gap: 12px;

    align-items: center;
}


/* TAMBAH KERANJANG */

.btn-cart-detail {
    height: 50px;

    padding: 0 22px;

    border: none;

    border-radius: 8px;

    background: #102b48;

    color: white;

    font-size: 14px;

    font-weight: 600;

    cursor: pointer;

    display: flex;

    align-items: center;

    justify-content: center;

    gap: 9px;
}

.btn-cart-detail:hover {
    background: #1d456d;
}

.btn-cart-detail img {
    width: 21px;
    height: 21px;

    object-fit: contain;
}


/* BELI SEKARANG */

.btn-buy {
    height: 50px;

    padding: 0 25px;

    border: 2px solid #d29a2e;

    border-radius: 8px;

    background: white;

    color: #9a701d;

    font-size: 14px;

    font-weight: 600;

    cursor: pointer;
}

.btn-buy:hover {
    background: #fff8e8;
}


/* =====================================================
   INFORMASI DETAIL DI BAWAH
===================================================== */

.product-description-section {
    max-width: 1180px;

    margin: 0 auto;

    padding: 0 25px 70px;
}


/* TAB */

.tabs {
    display: flex;

    align-items: center;

    gap: 35px;

    border-bottom: 1px solid #eeeeee;

    margin-bottom: 25px;
}

.tab-button {
    border: none;

    background: transparent;

    padding: 14px 0;

    color: #777;

    font-size: 14px;

    font-weight: 600;

    cursor: pointer;

    position: relative;
}

.tab-button.active {
    color: #b47d1c;
}

.tab-button.active::after {
    content: "";

    position: absolute;

    left: 0;
    bottom: -1px;

    width: 100%;
    height: 2px;

    background: #d29a2e;
}


/* ISI TAB */

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
}

.tab-content h2 {
    color: #102b48;

    font-size: 20px;

    margin-bottom: 13px;
}

.tab-content p {
    color: #687789;

    font-size: 14px;

    line-height: 1.8;

    max-width: 900px;
}


/* =====================================================
   SPESIFIKASI
===================================================== */

.specification {
    max-width: 650px;
}

.spec-row {
    display: flex;

    border-bottom: 1px solid #eeeeee;

    padding: 13px 0;

    font-size: 14px;
}

.spec-label {
    width: 180px;

    color: #777;
}

.spec-value {
    color: #333;

    font-weight: 500;
}


/* =====================================================
   PESANAN BERHASIL
===================================================== */

.cart-message {
    display: none;

    margin-top: 15px;

    padding: 12px 15px;

    border-radius: 8px;

    background: #edf7ef;

    color: #47834f;

    font-size: 13px;
}

.cart-message.show {
    display: block;
}


/* =====================================================
   ULASAN PELANGGAN
===================================================== */

.review-summary {
    display: flex;
    align-items: center;
    gap: 16px;

    background: #fffbf2;

    border: 1px solid #f1e2bf;

    border-radius: 10px;

    padding: 16px 20px;

    margin-bottom: 22px;

    max-width: 650px;
}

.review-summary-score {
    color: #102b48;

    font-size: 34px;
    font-weight: 700;

    line-height: 1;
}

.review-summary-info {
    color: #777;

    font-size: 13px;

    line-height: 1.6;
}

.review-summary-stars {
    color: #d29a2e;

    font-size: 17px;

    letter-spacing: 2px;
}

.review-list {
    display: flex;
    flex-direction: column;

    gap: 14px;

    max-width: 850px;
}

.review-item {
    border: 1px solid #eeeeee;

    border-radius: 10px;

    padding: 18px 20px;

    background: #ffffff;
}

.review-head {
    display: flex;
    align-items: center;
    justify-content: space-between;

    gap: 15px;

    margin-bottom: 8px;
}

.review-head strong {
    color: #102b48;

    font-size: 14px;
}

.review-date {
    color: #999;

    font-size: 12px;
}

.review-item .review-stars {
    color: #d29a2e;

    font-size: 15px;

    letter-spacing: 2px;

    margin-bottom: 8px;
}

.review-item p {
    color: #5d6b7a;

    font-size: 14px;

    line-height: 1.7;

    max-width: none;
}

.review-empty {
    color: #999 !important;

    background: #fafafa;

    border: 1px dashed #dddddd;

    border-radius: 10px;

    padding: 24px;

    text-align: center;

    max-width: 650px;
}


/* =====================================================
   FOOTER
===================================================== */

footer {
    background: #102b48;

    color: white;

    padding: 35px 7%;

    text-align: center;
}

footer h3 {
    margin-bottom: 8px;

    font-size: 18px;
}

footer p {
    color: #cbd5df;

    font-size: 12px;
}


/* =====================================================
   RESPONSIVE
===================================================== */

@media (max-width: 1000px) {

    .search-box {
        width: 170px;
    }

    nav {
        gap: 20px;
    }

    .product-detail {
        grid-template-columns: 1fr;

        gap: 35px;
    }

    .product-gallery {
        justify-content: center;
    }

    .product-info {
        max-width: 650px;

        margin: auto;
    }

}


@media (max-width: 750px) {

    .top-bar {
        display: none;
    }

    header {
        height: auto;

        padding: 18px 5%;

        flex-wrap: wrap;

        gap: 15px;
    }

    .logo {
        min-width: auto;
    }

    nav {
        order: 3;

        width: 100%;

        justify-content: center;

        gap: 18px;
    }

    nav a {
        padding: 10px 0;

        font-size: 12px;
    }

    nav a.produk-active::after {
        display: none;
    }

    .header-right {
        min-width: auto;
    }

    .search-box {
        display: none;
    }

    .main-image {
        width: 330px;
        height: 330px;
    }

}


@media (max-width: 500px) {

    .product-detail {
        padding-left: 18px;
        padding-right: 18px;
    }

    .product-description-section {
        padding-left: 18px;
        padding-right: 18px;
    }

    .main-image {
        width: 280px;
        height: 280px;
    }

    .product-info h1 {
        font-size: 30px;
    }

    .product-price {
        font-size: 27px;
    }

    .action-buttons {
        flex-direction: column;

        align-items: stretch;
    }

    .btn-cart-detail,
    .btn-buy {
        width: 100%;
    }

    .tabs {
        gap: 22px;
    }

}

</style>

</head>


<body>


<!-- =====================================================
     TOP BAR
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


<!-- =====================================================
     HEADER
===================================================== -->

<header>

    <a href="index.php" class="logo">
        <img src="images/logo.jpeg" alt="Logo Warung">
        <div>
            Warung Sembako
            <span>Ica Barokah</span>
        </div>
    </a>


    <nav>

        <a href="index.php">
            Beranda
        </a>

        <a href="produk.php" class="produk-active">
            Produk
        </a>

        <a href="tentang.php">
            Tentang Kami
        </a>

        <a href="kontak.php">
            Kontak
        </a>

    </nav>


    <div class="header-right">

        <form action="produk.php" method="GET" class="search-box">

            <svg xmlns="http://www.w3.org/2000/svg"
                 width="18" height="18" viewBox="0 0 24 24"
                 fill="none" stroke="#666" stroke-width="2.5"
                 stroke-linecap="round" stroke-linejoin="round"
                 style="flex-shrink: 0; margin-right: 8px;">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>

            <input
                type="text"
                name="search"
                placeholder="Cari Produk..."
                value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>"
            >

        </form>


        <a href="cart.php" class="cart">

            <img
                src="images/cart.png"
                alt="Keranjang"
                width="24"
                height="24"
            >

            <span
                class="cart-number"
                id="cartNumber"
            >
                0
            </span>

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


<!-- =====================================================
     BREADCRUMB
===================================================== -->

<div class="breadcrumb">

    <a href="index.php">
        Beranda
    </a>

    <span>›</span>

    <a href="produk.php">
        Produk
    </a>

    <span>›</span>

    <span>
        <?php echo htmlspecialchars($product_name); ?>
    </span>

</div>


<!-- =====================================================
     DETAIL PRODUK
===================================================== -->

<section class="product-detail">


    <!-- GAMBAR -->

    <div class="product-gallery">

        <div class="main-image">

            <img
                src="<?php echo htmlspecialchars($image_path); ?>"
                alt="<?php echo htmlspecialchars($product_name); ?>"
                onerror="this.src='images/no-image.png';"
            >

        </div>

    </div>


    <!-- INFORMASI -->

    <div class="product-info">


        <!-- NAMA PRODUK -->

        <h1>
            <?php echo htmlspecialchars($product_name); ?>
        </h1>


        <!-- RATING -->

        <div class="rating">

            <div class="stars">

                <?php for ($i = 1; $i <= 5; $i++): ?>

                    <?php if ($i <= round($average_rating)): ?>

                        <span class="star active">
                            ★
                        </span>

                    <?php else: ?>

                        <span class="star">
                            ★
                        </span>

                    <?php endif; ?>

                <?php endfor; ?>

            </div>


            <span class="review-count">

                <?php if ($total_reviews > 0): ?>

                    <?php echo number_format($average_rating, 1, ',', '.'); ?> / 5

                    &nbsp;•&nbsp;

                <?php endif; ?>

                <?php echo $total_reviews; ?>
                Ulasan

            </span>

        </div>


        <!-- HARGA -->

        <div class="product-price">

            <?php echo $formatted_price; ?>

        </div>


        <!-- STOK -->

        <?php if ($stock > 0): ?>

            <div class="stock">

                Stok tersedia:
                <strong>
                    <?php echo $stock; ?>
                </strong>

            </div>

        <?php else: ?>

            <div class="stock empty">

                Stok habis

            </div>

        <?php endif; ?>


        <!-- JUMLAH -->

        <div class="quantity-title">
            Jumlah
        </div>


        <div class="quantity-box">

            <button
                type="button"
                onclick="kurangiJumlah()"
            >
                −
            </button>


            <input
                type="number"
                id="quantity"
                value="1"
                min="1"
                max="<?php echo max($stock, 1); ?>"
                readonly
            >


            <button
                type="button"
                onclick="tambahJumlah()"
            >
                +
            </button>

        </div>


        <!-- BUTTON -->

        <div class="action-buttons">


            <button
                type="button"
                class="btn-cart-detail"
                onclick="tambahKeKeranjang()"
                <?php echo ($stock <= 0) ? 'disabled' : ''; ?>
            >

                <img
                    src="images/cart.webp"
                    alt="Cart"
                >

                Tambah ke Keranjang

            </button>


            <button
                type="button"
                class="btn-buy"
                onclick="beliSekarang()"
                <?php echo ($stock <= 0) ? 'disabled' : ''; ?>
            >

                Beli Sekarang

            </button>


        </div>


        <div
            class="cart-message"
            id="cartMessage"
        >
            Produk berhasil ditambahkan ke keranjang.
        </div>


    </div>

</section>


<!-- =====================================================
     DESKRIPSI & SPESIFIKASI
===================================================== -->

<section class="product-description-section">


    <!-- TAB -->

    <div class="tabs">

        <button
            class="tab-button active"
            onclick="bukaTab(event, 'deskripsi')"
        >
            Deskripsi Produk
        </button>


        <button
            class="tab-button"
            onclick="bukaTab(event, 'spesifikasi')"
        >
            Spesifikasi
        </button>


        <button
            class="tab-button"
            onclick="bukaTab(event, 'ulasan')"
        >
            Ulasan (<?php echo $total_reviews; ?>)
        </button>

    </div>


    <!-- DESKRIPSI -->

    <div
        id="deskripsi"
        class="tab-content active"
    >

        <h2>
            Deskripsi Produk
        </h2>

        <p>

            <?php echo nl2br(htmlspecialchars($description)); ?>

            Produk ini dipilih untuk memenuhi kebutuhan
            sehari-hari dengan kualitas yang baik.
            Cocok digunakan untuk kebutuhan rumah tangga
            maupun kebutuhan sehari-hari.

            Produk dikemas dengan baik agar tetap aman
            selama proses penyimpanan dan pembelian.

        </p>

    </div>


    <!-- SPESIFIKASI -->

    <div
        id="spesifikasi"
        class="tab-content"
    >

        <h2>
            Spesifikasi Produk
        </h2>


        <div class="specification">


            <div class="spec-row">

                <div class="spec-label">
                    Nama Produk
                </div>

                <div class="spec-value">

                    <?php echo htmlspecialchars($product_name); ?>

                </div>

            </div>


            <div class="spec-row">

                <div class="spec-label">
                    Kategori
                </div>

                <div class="spec-value">

                    <?php echo htmlspecialchars($category_name); ?>

                </div>

            </div>


            <div class="spec-row">

                <div class="spec-label">
                    Harga
                </div>

                <div class="spec-value">

                    <?php echo $formatted_price; ?>

                </div>

            </div>


            <div class="spec-row">

                <div class="spec-label">
                    Stok
                </div>

                <div class="spec-value">

                    <?php echo $stock; ?> produk

                </div>

            </div>


        </div>

    </div>


    <!-- ULASAN -->

    <div
        id="ulasan"
        class="tab-content"
    >

        <h2>
            Ulasan Pelanggan
        </h2>

        <?php if ($total_reviews > 0): ?>

            <div class="review-summary">

                <div class="review-summary-score">
                    <?php echo number_format($average_rating, 1, ',', '.'); ?>
                </div>

                <div class="review-summary-info">

                    <div class="review-summary-stars">
                        <?php
                        $bintang_penuh = (int)round($average_rating);

                        for ($i = 1; $i <= 5; $i++) {
                            echo $i <= $bintang_penuh ? '★' : '☆';
                        }
                        ?>
                    </div>

                    Berdasarkan <?php echo $total_reviews; ?> ulasan
                    pelanggan yang sudah disetujui.

                </div>

            </div>

            <div class="review-list">

                <?php foreach ($daftar_ulasan as $ulasan): ?>

                    <div class="review-item">

                        <div class="review-head">

                            <strong>
                                <?php
                                echo htmlspecialchars(
                                    $ulasan['nama_pelanggan'] ?: 'Pelanggan'
                                );
                                ?>
                            </strong>

                            <span class="review-date">
                                <?php
                                echo date(
                                    'd/m/Y',
                                    strtotime($ulasan['created_at'])
                                );
                                ?>
                            </span>

                        </div>

                        <div class="review-stars">
                            <?php
                            $rating_ulasan = max(
                                0,
                                min(5, (int)$ulasan['rating'])
                            );

                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= $rating_ulasan ? '★' : '☆';
                            }
                            ?>
                        </div>

                        <?php if (trim((string)$ulasan['comment']) !== ''): ?>

                            <p>
                                <?php
                                echo nl2br(
                                    htmlspecialchars($ulasan['comment'])
                                );
                                ?>
                            </p>

                        <?php else: ?>

                            <p style="color:#aaaaaa;font-style:italic;">
                                Pelanggan tidak menuliskan komentar.
                            </p>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p class="review-empty">
                Belum ada ulasan untuk produk ini.
                Ulasan akan tampil setelah pembelian selesai dan
                disetujui oleh admin.
            </p>

        <?php endif; ?>

    </div>

</section>


<!-- =====================================================
     FOOTER
===================================================== -->

<footer>

    <h3>
        Warung Sembako Ica Barokah
    </h3>

    <p>
        Belanja kebutuhan sehari-hari dengan mudah dan praktis.
    </p>

    <br>

    <p>
        © 2026 Warung Sembako Ica Barokah
    </p>

</footer>


<!-- =====================================================
     JAVASCRIPT
===================================================== -->

<script>

/* =====================================================
   DATA PRODUK
===================================================== */

const productId =
    <?php echo $product_id; ?>;

const productName =
    <?php echo json_encode($product_name); ?>;

const productPrice =
    <?php echo $price; ?>;

const productStock =
    <?php echo $stock; ?>;


/* =====================================================
   JUMLAH
===================================================== */

function tambahJumlah() {

    const input =
        document.getElementById("quantity");

    let jumlah =
        parseInt(input.value);

    if (jumlah < productStock) {

        jumlah++;

        input.value = jumlah;

    }

}


function kurangiJumlah() {

    const input =
        document.getElementById("quantity");

    let jumlah =
        parseInt(input.value);

    if (jumlah > 1) {

        jumlah--;

        input.value = jumlah;

    }

}


/* =====================================================
   AMBIL CART DARI LOCAL STORAGE
===================================================== */

function getCart() {

    let cart =
        localStorage.getItem("warungCart");

    if (!cart) {

        return [];

    }

    try {

        return JSON.parse(cart);

    } catch (error) {

        return [];

    }

}


/* =====================================================
   SIMPAN CART
===================================================== */

function saveCart(cart) {

    localStorage.setItem(
        "warungCart",
        JSON.stringify(cart)
    );

}


/* =====================================================
   UPDATE ANGKA CART
===================================================== */

function updateCartNumber() {

    const cart =
        getCart();

    let total = 0;

    cart.forEach(function(item) {

        total += parseInt(item.quantity);

    });


    const cartNumber =
        document.getElementById("cartNumber");

    if (cartNumber) {

        cartNumber.innerText =
            total;

    }

}


/* =====================================================
   TAMBAH KE KERANJANG
===================================================== */

function tambahKeKeranjang() {

    if (productStock <= 0) {

        alert("Stok produk sedang habis.");
        return false;
    }

    const quantity =
        parseInt(document.getElementById("quantity").value, 10);

    if (!Number.isInteger(quantity) || quantity < 1 || quantity > productStock) {
        alert("Jumlah pembelian tidak valid atau melebihi stok.");
        return false;
    }

    let cart =
        getCart();


    const existing =
        cart.find(
            item => item.id == productId
        );


    if (existing) {
        existing.quantity = parseInt(existing.quantity, 10) || 0;
        if (existing.quantity + quantity > productStock) {
            alert("Jumlah di keranjang melebihi stok yang tersedia.");
            return false;
        }
        existing.quantity += quantity;
    } else {

        cart.push({

            id: productId,

            name: productName,

            price: productPrice,

            quantity: quantity,
            stock: productStock,
            image: <?php echo json_encode($image); ?>,
            unit: <?php echo json_encode($product['unit'] ?? 'pcs'); ?>

        });

    }


    saveCart(cart);
    updateCartNumber();


    const message =
        document.getElementById("cartMessage");

    if (message) message.classList.add("show");


    setTimeout(function() {
        if (message) message.classList.remove("show");
    }, 2500);

    return true;
}


/* =====================================================
   BELI SEKARANG
===================================================== */

function beliSekarang() {

    if (productStock <= 0) {

        alert("Stok produk sedang habis.");

        return;

    }


    const quantity =
        parseInt(document.getElementById("quantity").value, 10);

    if (!Number.isInteger(quantity) || quantity < 1 || quantity > productStock) {

        alert("Jumlah pembelian tidak valid atau melebihi stok.");

        return;

    }


    /*
       Beli Sekarang tidak menambah barang ke keranjang.
       Data disimpan terpisah dan hanya dibaca oleh halaman checkout,
       sehingga isi keranjang pembeli tetap seperti semula.
    */

    const itemBeliLangsung = {

        id: productId,

        name: productName,

        price: productPrice,

        quantity: quantity,

        stock: productStock,

        image: <?php echo json_encode($image); ?>,

        unit: <?php echo json_encode($product['unit'] ?? 'pcs'); ?>

    };


    try {

        localStorage.setItem(
            "warungBeliLangsung",
            JSON.stringify(itemBeliLangsung)
        );

    } catch (error) {

        alert("Data pembelian tidak dapat disimpan. Coba lagi.");

        return;

    }


    window.location.href = "checkout.php?langsung=1";

}


/* =====================================================
   TAB DESKRIPSI / SPESIFIKASI
===================================================== */

function bukaTab(event, tabId) {

    const contents =
        document.querySelectorAll(
            ".tab-content"
        );

    contents.forEach(function(content) {

        content.classList.remove("active");

    });


    const buttons =
        document.querySelectorAll(
            ".tab-button"
        );

    buttons.forEach(function(button) {

        button.classList.remove("active");

    });


    document
        .getElementById(tabId)
        .classList.add("active");


    event.currentTarget
        .classList.add("active");

}


/* =====================================================
   SAAT HALAMAN DIBUKA
===================================================== */

updateCartNumber();

</script>


</body>
</html>