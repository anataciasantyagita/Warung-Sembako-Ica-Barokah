<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

/* ===================================================
   AMBIL CATEGORY
   =================================================== */
$category_id = isset($_GET['category']) ? (int) $_GET['category'] : 0;

/* ===================================================
   AMBIL SEMUA KATEGORI
   =================================================== */
$category_query = "SELECT * FROM categories ORDER BY category_id ASC";
$category_result = mysqli_query($conn, $category_query);

/* ===================================================
   SEARCH
   =================================================== */
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

/* ===================================================
   AMBIL PRODUK
   =================================================== */
$query = "SELECT products.*, categories.name AS category_name 
          FROM products 
          LEFT JOIN categories ON products.category_id = categories.category_id 
          WHERE products.is_active = 1";

// FILTER KATEGORI
if ($category_id > 0) {
    $query .= " AND products.category_id = $category_id";
}

// FILTER SEARCH
if (!empty($search)) {
    $search_clean = mysqli_real_escape_string($conn, $search);
    $query .= " AND (products.name LIKE '%$search_clean%' OR categories.name LIKE '%$search_clean%')";
}

// URUTAN PRODUK
$query .= " ORDER BY products.product_id DESC";
$result = mysqli_query($conn, $query);

/* ===================================================
   JUDUL PRODUK & JUMLAH
   =================================================== */
$page_title = "Semua Produk";
if ($category_id > 0) {
    $title_query = "SELECT name FROM categories WHERE category_id = $category_id LIMIT 1";
    $title_result = mysqli_query($conn, $title_query);
    if ($title_result && mysqli_num_rows($title_result) > 0) {
        $title_data = mysqli_fetch_assoc($title_result);
        $page_title = $title_data['name'];
    }
}

$jumlah_produk = 0;
if ($result) {
    $jumlah_produk = mysqli_num_rows($result);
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

<title>
    Produk - Warung Sembako Ica Barokah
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

img {
    max-width: 100%;
    display: block;
}


/* =====================================================
   TOP BAR
   TIDAK DIUBAH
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
    color: #ffffff;
}


/* =====================================================
   NAVBAR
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


/* =====================================================
   LOGO
===================================================== */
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


/* =====================================================
   MENU
===================================================== */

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

    transition: 0.2s;
}

nav a:hover {
    color: #d29a2e;
}

nav a.active {
    color: #d29a2e;
}

nav a.active::after {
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
   BAGIAN KANAN NAVBAR
===================================================== */

.header-right {
    display: flex;
    align-items: center;

    gap: 14px;

    min-width: 320px;

    justify-content: flex-end;
}


/* =====================================================
   SEARCH
===================================================== */

.search-box {
    width: 230px;
    height: 42px;

    background: #f5f5f5;

    border-radius: 25px;

    display: flex;
    align-items: center;

    padding: 0 15px;

    color: #888;
}

.search-box input {
    border: none;
    outline: none;

    background: transparent;

    width: 100%;

    font-size: 13px;
}


/* =====================================================
   CART
===================================================== */

.cart {
    position: relative;

    font-size: 22px;

    color: #102b48;

    cursor: pointer;

    text-decoration: none;

    display: flex;
    align-items: center;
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


/* =====================================================
   BUTTON MASUK
===================================================== */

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
   JUDUL HALAMAN
===================================================== */

.page-header {
    background: #fffdf8;

    padding: 55px 7% 48px;

    text-align: center;
}

.page-header h1 {
    color: #102b48;

    font-size: 36px;

    margin-bottom: 10px;
}

.page-header p {
    color: #687789;

    font-size: 14px;

    line-height: 1.6;
}


/* =====================================================
   KATEGORI
===================================================== */

.category-section {
    width: 100%;
    max-width: 1250px;

    margin: 0 auto;

    padding: 32px 35px 10px;

    position: relative;

    z-index: 50;
}

.category-dropdown {
    position: relative;

    width: 260px;
}


/* =====================================================
   BUTTON KATEGORI
===================================================== */

.category-button {
    width: 100%;
    height: 46px;

    background: white;

    border: 1px solid #dddddd;

    border-radius: 9px;

    padding: 0 14px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    color: #333;

    font-size: 13px;
    font-weight: 600;

    cursor: pointer;

    transition: 0.2s;
}

.category-button:hover {
    border-color: #d29a2e;

    color: #102b48;
}

.category-button-left {
    display: flex;
    align-items: center;

    gap: 9px;
}

.category-menu-icon {
    color: #102b48;

    font-size: 16px;
}

.category-arrow {
    color: #777;

    font-size: 10px;

    transition: 0.2s;
}

.category-dropdown.open .category-arrow {
    transform: rotate(180deg);
}


/* =====================================================
   DROPDOWN MENU
===================================================== */

.category-menu {
    position: absolute;

    top: calc(100% + 6px);

    left: 0;

    width: 100%;

    background: white;

    border: 1px solid #eeeeee;

    border-radius: 9px;

    box-shadow: 0 8px 25px rgba(0,0,0,0.10);

    padding: 6px;

    display: none;

    z-index: 9999;
}

.category-dropdown.open .category-menu {
    display: block;
}


/* =====================================================
   LIST KATEGORI
===================================================== */

.category-list {
    max-height: 300px;

    overflow-y: auto;
}

.category-list a {
    display: block;

    padding: 10px 11px;

    border-radius: 6px;

    text-decoration: none;

    color: #444;

    font-size: 12px;

    transition: 0.2s;
}

.category-list a:hover {
    background: #fff8e9;

    color: #d29a2e;
}

.category-list a.active {
    background: #fff8e9;

    color: #d29a2e;

    font-weight: 600;
}


/* =====================================================
   SCROLLBAR
===================================================== */

.category-list::-webkit-scrollbar {
    width: 5px;
}

.category-list::-webkit-scrollbar-thumb {
    background: #d4d4d4;

    border-radius: 10px;
}


/* =====================================================
   PRODUK SECTION
===================================================== */

.product-section {
    width: 100%;
    max-width: 1250px;

    margin: 0 auto;

    /*
       JARAK DARI KATEGORI KE PRODUK
       DAN JARAK BAWAH DIBUAT LEBIH LEGA
    */

    padding: 35px 35px 110px;
}


/* =====================================================
   HEADER PRODUK
===================================================== */

.product-header {
    display: flex;

    align-items: flex-end;

    justify-content: space-between;

    margin-bottom: 30px;
}

.product-header-left h2 {
    color: #102b48;

    font-size: 34px;

    margin-bottom: 7px;
}

.product-header-left p {
    color: #777;

    font-size: 14px;

    line-height: 1.5;
}

.product-count {
    color: #888;

    font-size: 12px;

    padding-bottom: 6px;
}


/* =====================================================
   GRID PRODUK
===================================================== */

.product-grid {
    display: grid;

    grid-template-columns:
        repeat(5, 1fr);

    gap: 18px;

    width: 100%;
}


/* =====================================================
   CARD PRODUK
===================================================== */

.product-card {
    position: relative;

    display: block;

    background: white;

    border: 1px solid #eeeeee;

    border-radius: 15px;

    overflow: hidden;

    min-width: 0;

    box-shadow:
        0 4px 15px
        rgba(16,43,72,0.04);

    transition: 0.25s ease;

    text-decoration: none;

    color: inherit;
}

.product-card:hover {
    transform: translateY(-4px);

    box-shadow:
        0 8px 22px
        rgba(16,43,72,0.10);
}


/* =====================================================
   GAMBAR PRODUK
===================================================== */

.product-image {
    position: relative;

    width: 100%;

    height: 165px;

    background: #ffffff;

    display: flex;

    align-items: center;
    justify-content: center;

    overflow: hidden;
}

.product-image img {
    width: 82%;
    height: 82%;

    object-fit: contain;
}


/* =====================================================
   PLACEHOLDER
===================================================== */

.product-placeholder {
    text-align: center;

    color: #aaa;

    font-size: 11px;

    line-height: 1.5;
}


/* =====================================================
   INFORMASI PRODUK
===================================================== */

.product-info {
    padding: 13px 13px 16px;

    min-height: 120px;

    position: relative;
}

.product-category {
    color: #999;

    font-size: 10px;

    margin-bottom: 5px;
}

.product-info h3 {
    color: #333;

    font-size: 14px;

    line-height: 1.35;

    margin-bottom: 11px;

    padding-right: 35px;

    min-height: 38px;
}

.product-price {
    color: #102b48;

    font-size: 14px;

    font-weight: bold;
}


/* =====================================================
   BUTTON CART
===================================================== */

.add-cart {
    position: absolute;

    right: 11px;
    bottom: 12px;

    width: 29px;
    height: 29px;

    border: none;

    border-radius: 50%;

    background: #102b48;

    color: white;

    font-size: 18px;

    cursor: pointer;

    display: flex;

    align-items: center;
    justify-content: center;
}

.add-cart:hover {
    background: #1c466e;
}


/* =====================================================
   PRODUK KOSONG
===================================================== */

.empty {
    width: 100%;

    padding: 70px 20px;

    text-align: center;

    border: 1px dashed #ddd;

    border-radius: 13px;

    color: #888;
}

.empty-icon {
    font-size: 42px;

    margin-bottom: 15px;
}

.empty h3 {
    color: #102b48;

    margin-bottom: 8px;

    font-size: 20px;
}

.empty p {
    font-size: 13px;

    color: #777;

    line-height: 1.6;
}

.empty-button {
    display: inline-block;

    margin-top: 20px;

    padding: 10px 24px;

    background: #102b48;

    color: white;

    border-radius: 25px;

    text-decoration: none;

    font-size: 13px;

    font-weight: 600;
}

.empty-button:hover {
    background: #1d456d;
}


/* =====================================================
   FOOTER
===================================================== */

footer {
    background: #102b48;

    color: white;

    padding: 45px 7%;

    text-align: center;

    margin-top: 20px;
}

footer h3 {
    margin-bottom: 8px;

    font-size: 18px;
}

footer p {
    color: #cbd5df;

    font-size: 12px;

    line-height: 1.6;
}


/* =====================================================
   RESPONSIVE
===================================================== */

@media (max-width: 1150px) {

    .header-right {
        min-width: auto;
    }

    .search-box {
        width: 170px;
    }

    nav {
        gap: 20px;
    }

    .product-grid {
        grid-template-columns:
            repeat(4, 1fr);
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

    nav {
        order: 3;

        width: 100%;

        justify-content: center;
    }

    nav a {
        padding: 10px 0;
    }

    nav a.active::after {
        display: none;
    }

    .header-right {
        min-width: auto;
    }

    .search-box {
        display: none;
    }

    .product-grid {
        grid-template-columns:
            repeat(3, 1fr);
    }
}


@media (max-width: 650px) {

    .top-bar {
        display: none;
    }

    header {
        position: relative;
    }

    nav {
        gap: 14px;
    }

    nav a {
        font-size: 12px;
    }

    .login-btn {
        padding: 10px 15px;
    }

    .page-header {
        padding: 45px 6% 40px;
    }

    .page-header h1 {
        font-size: 30px;
    }

    .category-section,
    .product-section {
        padding-left: 18px;
        padding-right: 18px;
    }

    .category-dropdown {
        width: 100%;
    }

    .product-header {
        align-items: flex-start;

        flex-direction: column;

        gap: 7px;
    }

    .product-header-left h2 {
        font-size: 28px;
    }

    .product-grid {
        grid-template-columns:
            repeat(2, 1fr);
    }
}


@media (max-width: 430px) {

    .product-grid {
        grid-template-columns: 1fr;
    }

    .product-image {
        height: 190px;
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



<!-- =====================================================
     HEADER
===================================================== -->

<header>


    <!-- LOGO -->

    <a href="index.php" class="logo">
        <img src="images/logo.jpeg" alt="Logo Warung">
        <div>
            Warung Sembako
            <span>Ica Barokah</span>
        </div>
    </a>



    <!-- NAVBAR -->

    <nav>

        <a href="index.php">
            Beranda
        </a>

        <a href="produk.php" class="active">
            Produk
        </a>

        <a href="tentang.php">
            Tentang Kami
        </a>

        <a href="kontak.php">
            Kontak
        </a>

    </nav>



    <!-- BAGIAN KANAN -->

    <div class="header-right">


        <!-- SEARCH -->

        <form
            action="produk.php"
            method="GET"
            class="search-box"
        >

            <svg
                xmlns="http://www.w3.org/2000/svg"
                width="18"
                height="18"
                viewBox="0 0 24 24"
                fill="none"
                stroke="#666"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
                style="
                    flex-shrink:0;
                    margin-right:8px;
                "
            >

                <circle
                    cx="11"
                    cy="11"
                    r="8"
                ></circle>

                <line
                    x1="21"
                    y1="21"
                    x2="16.65"
                    y2="16.65"
                ></line>

            </svg>


            <input
                type="text"
                name="search"
                placeholder="Cari Produk..."
                value="<?php
                    echo isset($_GET['search'])
                        ? htmlspecialchars($_GET['search'])
                        : '';
                ?>"
            >

        </form>



        <!-- CART -->

        <a
            href="cart.php"
            class="cart"
        >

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



        <!-- LOGIN -->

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
     KATEGORI
===================================================== -->

<section class="category-section">

    <div
        class="category-dropdown"
        id="categoryDropdown"
    >


        <!-- BUTTON -->

        <button
            type="button"
            class="category-button"
            onclick="toggleCategory()"
        >

            <span class="category-button-left">

                <span class="category-menu-icon">
                    ☰
                </span>

                <span>
                    Pilih Kategori
                </span>

            </span>


            <span class="category-arrow">
                ▼
            </span>

        </button>



        <!-- DROPDOWN -->

        <div class="category-menu">

            <div class="category-list">


                <!-- SEMUA PRODUK -->

                <a
                    href="produk.php"
                    class="<?php
                        echo $category_id == 0
                            ? 'active'
                            : '';
                    ?>"
                >

                    Semua Produk

                </a>



                <?php

                if ($category_result):

                    while (
                        $category =
                        mysqli_fetch_assoc(
                            $category_result
                        )
                    ):

                ?>

                    <a
                        href="produk.php?category=<?php
                            echo (int)
                                $category['category_id'];
                        ?>"
                        class="<?php
                            echo
                                $category_id ==
                                $category['category_id']
                                ? 'active'
                                : '';
                        ?>"
                    >

                        <?php

                        echo htmlspecialchars(
                            $category['name']
                        );

                        ?>

                    </a>

                <?php

                    endwhile;

                endif;

                ?>


            </div>

        </div>

    </div>

</section>



<!-- =====================================================
     PRODUK
===================================================== -->

<section class="product-section">


    <!-- HEADER -->

    <div class="product-header">


        <div class="product-header-left">

            <h2>

                <?php

                echo htmlspecialchars(
                    $page_title
                );

                ?>

            </h2>


            <p>
                Produk kebutuhan sehari-hari yang tersedia
                di Warung Sembako Ica Barokah.
            </p>

        </div>


        <span class="product-count">

            <?php

            echo $jumlah_produk;

            ?>

            produk

        </span>


    </div>



    <!-- =================================================
         ADA PRODUK
    ================================================= -->

    <?php if ($jumlah_produk > 0): ?>


        <div class="product-grid">


            <?php

            while (
                $product =
                mysqli_fetch_assoc($result)
            ):

            ?>


                <!-- =================================================
                     PRODUCT CARD
                ================================================= -->

                <a
                    href="detail_produk.php?id=<?php
                        echo (int)
                            $product['product_id'];
                    ?>"
                    class="product-card"
                >


                    <!-- GAMBAR -->

                    <div class="product-image">


                        <?php

                        $gambar = "";

                        if (
                            isset($product['image']) &&
                            !empty($product['image'])
                        ) {

                            $gambar =
                                trim(
                                    $product['image']
                                );
                        }

                        ?>


                        <?php if (!empty($gambar)): ?>


                            <img
                                src="images/<?php
                                    echo htmlspecialchars(
                                        $gambar
                                    );
                                ?>"
                                alt="<?php
                                    echo htmlspecialchars(
                                        $product['name']
                                    );
                                ?>"
                                onerror="
                                    this.style.display='none';
                                    this.nextElementSibling.style.display='block';
                                "
                            >


                            <div
                                class="product-placeholder"
                                style="display:none;"
                            >

                                Gambar produk
                                tidak ditemukan.

                            </div>


                        <?php else: ?>


                            <div
                                class="product-placeholder"
                            >

                                Gambar Produk

                                <br>

                                Belum Ditambahkan

                            </div>


                        <?php endif; ?>


                    </div>



                    <!-- INFORMASI -->

                    <div class="product-info">


                        <p class="product-category">

                            <?php

                            echo htmlspecialchars(
                                $product['category_name']
                                ?? 'Produk'
                            );

                            ?>

                        </p>


                        <h3>

                            <?php

                            echo htmlspecialchars(
                                $product['name']
                            );

                            ?>

                        </h3>


                        <div class="product-price">

                            Rp<?php

                            echo number_format(
                                $product['price'],
                                0,
                                ',',
                                '.'
                            );

                            ?>

                        </div>



                        <!-- BUTTON TAMBAH -->

                        <button
                            type="button"
                            class="add-cart"
                            aria-label="Tambah ke keranjang"
                            data-id="<?php echo (int) $product['product_id']; ?>"
                            data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"
                            data-price="<?php echo (float) $product['price']; ?>"
                            data-image="<?php echo htmlspecialchars($gambar, ENT_QUOTES, 'UTF-8'); ?>"
                            data-unit="pcs"
                        >
                            +
                        </button>


                    </div>


                </a>


            <?php

            endwhile;

            ?>


        </div>


    <?php else: ?>


        <!-- =================================================
             PRODUK TIDAK ADA
        ================================================= -->

        <div class="empty">


            <div class="empty-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#cbd5e0" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 15px;">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            <line x1="8" y1="11" x2="14" y2="11"></line>
            </svg>
            </div>


            <h3>
                Produk Tidak Ditemukan
            </h3>


            <?php if (!empty($search)): ?>

                <p>

                    Maaf, tidak ada produk yang cocok
                    dengan kata kunci
                    "<strong><?php
                        echo htmlspecialchars(
                            $search
                        );
                    ?></strong>".

                </p>

            <?php else: ?>

                <p>

                    Belum ada produk yang tersedia
                    pada kategori ini.

                </p>

            <?php endif; ?>


            <a
                href="produk.php"
                class="empty-button"
            >

                Lihat Semua Produk

            </a>


        </div>


    <?php endif; ?>


</section>



<!-- =====================================================
     FOOTER
===================================================== -->

<footer>

    <h3>
        Warung Sembako Ica Barokah
    </h3>

    <p>
        Belanja kebutuhan sehari-hari
        dengan mudah dan praktis.
    </p>

    <br>

    <p>
        ©️ 2026 Warung Sembako Ica Barokah
    </p>

</footer>



<!-- =====================================================
     JAVASCRIPT
===================================================== -->

<script>


/* =====================================================
   KERANJANG: TAMBAH PRODUK DARI KARTU
===================================================== */
function bacaKeranjang() {
    try {
        const data = JSON.parse(localStorage.getItem('warungCart') || '[]');
        return Array.isArray(data) ? data : [];
    } catch (error) {
        return [];
    }
}

function perbaruiAngkaKeranjang() {
    const cart = bacaKeranjang();
    const total = cart.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0);
    const badge = document.getElementById('cartNumber');
    if (badge) badge.textContent = total;
}

document.querySelectorAll('.add-cart').forEach(function(button) {
    button.addEventListener('click', function(event) {
        // Tombol ada di dalam tautan kartu produk; cegah membuka detail produk.
        event.preventDefault();
        event.stopPropagation();

        const id = String(button.dataset.id || '');
        const name = button.dataset.name || 'Produk';
        const price = Number(button.dataset.price) || 0;
        const image = button.dataset.image || '';
        if (!id || price < 0) {
            alert('Data produk belum lengkap.');
            return;
        }

        const cart = bacaKeranjang();
        const existing = cart.find(item => String(item.id ?? item.product_id) === id);
        if (existing) {
            existing.quantity = (Number(existing.quantity) || 0) + 1;
            existing.price = price;
            existing.name = name;
            existing.image = image || existing.image || '';
        } else {
            cart.push({
                id: id,
                product_id: id,
                name: name,
                price: price,
                quantity: 1,
                stock: 10,
                image: image,
                unit: button.dataset.unit || 'pcs'
            });
        }

        localStorage.setItem('warungCart', JSON.stringify(cart));
        perbaruiAngkaKeranjang();

        const original = button.textContent;
        button.textContent = '✓';
        button.disabled = true;
        setTimeout(function() {
            button.textContent = original;
            button.disabled = false;
        }, 600);
    });
});

perbaruiAngkaKeranjang();
window.addEventListener('storage', function(event) {
    if (event.key === 'warungCart') perbaruiAngkaKeranjang();
});

/* =====================================================
   DROPDOWN KATEGORI
===================================================== */

function toggleCategory() {

    const dropdown =
        document.getElementById(
            "categoryDropdown"
        );

    dropdown.classList.toggle(
        "open"
    );

}


/* =====================================================
   TUTUP DROPDOWN KALAU KLIK DI LUAR
===================================================== */

document.addEventListener(
    "click",
    function(event) {

        const dropdown =
            document.getElementById(
                "categoryDropdown"
            );


        if (
            !dropdown.contains(
                event.target
            )
        ) {

            dropdown.classList.remove(
                "open"
            );

        }

    }
);


</script>


</body>

</html>