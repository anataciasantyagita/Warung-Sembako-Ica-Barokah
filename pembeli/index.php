<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

// Peta nama produk ke ID database agar produk dari beranda bisa masuk
// ke keranjang dengan ID yang valid saat checkout.
$query = "SELECT product_id, name FROM products WHERE is_active = 1";

$result = mysqli_query($conn, $query);

$produkIdsBeranda = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $kunciProduk = strtolower(trim($row['name']));
        if ($kunciProduk !== '' && !isset($produkIdsBeranda[$kunciProduk])) {
            $produkIdsBeranda[$kunciProduk] = (int)$row['product_id'];
        }
    }
    mysqli_free_result($result);
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Warung Sembako Ica Barokah</title>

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


        /* MENU */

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

        nav a:first-child::after {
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


        /* BAGIAN KANAN NAVBAR */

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

            color: #888;
        }

        .search-box input {
            border: none;
            outline: none;

            background: transparent;

            width: 100%;

            font-size: 13px;
        }

        .search-icon {
            width: 38px;
            height: 38px;

            border-radius: 50%;

            background: #102b48;
            color: white;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 16px;
        }


        /* CART */

        .cart {
            position: relative;

            font-size: 22px;

            color: #102b48;

            cursor: pointer;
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


        /* BUTTON MASUK */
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
           HERO
        ===================================================== */

        .hero {
            min-height: 475px;

            padding: 55px 7%;

            display: flex;
            align-items: center;
            justify-content: space-between;

            gap: 45px;

            background: #fffdf8;
        }


        /* TEKS HERO */

        .hero-text {
            width: 48%;
            max-width: 590px;
        }

        .hero-small {
            display: flex;
            align-items: center;
            gap: 12px;

            color: #d29a2e;

            font-size: 13px;
            font-weight: 700;

            letter-spacing: 4px;

            margin-bottom: 14px;
        }

        .hero-small::after {
            content: "";

            width: 110px;
            height: 1px;

            background: #d29a2e;
        }

        .hero-text h1 {
            font-size: 48px;

            line-height: 1.1;

            color: #102b48;

            margin-bottom: 18px;
        }

        .hero-text h1 span {
            color: #d29a2e;
        }

        .hero-text p {
            color: #687789;

            font-size: 15px;

            line-height: 1.7;

            max-width: 520px;

            margin-bottom: 27px;
        }


        /* BUTTON HERO */

        .hero-buttons {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .hero-btn {
            display: inline-block;

            text-decoration: none;

            background: #102b48;
            color: white;

            padding: 14px 25px;

            border-radius: 8px;

            font-size: 14px;
            font-weight: 600;
        }

        .hero-btn:hover {
            background: #1c466e;
        }


        /* HERO GAMBAR */

        .hero-visual {
            width: 50%;
            max-width: 650px;
            height: 355px;

            position: relative;

            overflow: hidden;

            border-radius: 35px 0 0 35px;

            background: #fffdf8;
            
        }

        .hero-visual img {
            width: 93%;
            height: 93%;

            object-fit: cover;
        }

        .hero-placeholder {
            width: 100%;
            height: 100%;

            display: flex;
            align-items: center;
            justify-content: center;

            text-align: center;

            color: #6e7b88;

            font-size: 14px;

            background: #e9eef2;
        }


        /* KOTAK KEUNGGULAN DI HERO */

        .hero-info {
            position: absolute;

            left: -55px;
            bottom: 25px;

            width: 230px;

            padding: 20px;

            background: white;

            border-radius: 18px;

            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
        }

        .hero-info-item {
            display: flex;

            align-items: center;

            gap: 12px;

            margin-bottom: 13px;
        }

        .hero-info-item:last-child {
            margin-bottom: 0;
        }

        .hero-info-icon {
            width: 32px;
            height: 32px;

            border-radius: 8px;

            background: #102b48;
            color: white;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 14px;
        }

        .hero-info strong {
            display: block;

            font-size: 12px;

            color: #172f4d;
        }

        .hero-info small {
            color: #888;

            font-size: 10px;
        }


        /* =====================================================
           KATEGORI PRODUK
        ===================================================== */

        .kategori-section {
            width: 100%;
            max-width: 1250px;

            margin: 0 auto;

            padding: 65px 35px 55px;

            background: white;
        }


        /* JUDUL KATEGORI - TENGAH */

        .kategori-heading {
            text-align: center;

            margin-bottom: 32px;
        }

        .kategori-heading h2 {
            color: #102b48;

            font-size: 34px;

            margin-bottom: 8px;
        }

        .kategori-heading p {
            color: #777;

            font-size: 14px;
        }


        /* GRID */

        .kategori-grid {
            display: grid;

            grid-template-columns: repeat(8, 1fr);

            gap: 13px;

            width: 100%;
        }


        /* CARD */

        .kategori-card {
            position: relative;
            cursor: pointer;

            height: 190px;

            background: #ffffff;

            border: 1px solid #eeeeee;

            border-radius: 15px;

            padding: 10px;

            overflow: hidden;

            transition: 0.25s ease;

            box-shadow: 0 4px 15px rgba(16,43,72,0.04);
        }

        .kategori-card:hover {
            transform: translateY(-4px);

            box-shadow: 0 8px 20px rgba(16,43,72,0.10);
        }

        .kategori-card:focus-visible, .produk-card:focus-visible {
            outline: 2px solid #d29a2e;
            outline-offset: 3px;
        }


        /* GAMBAR */

        .kategori-img {
            width: 100%;
            height: 105px;

            background: #ffffff;

            border-radius: 10px;

            display: flex;
            align-items: center;
            justify-content: center;

            overflow: hidden;
        }

        .kategori-img img {
            width: 100%;
            height: 100%;

            object-fit: contain;
        }


/* NAMA & JUMLAH PRODUK */

        .kategori-card h3 {
            color: #333;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.25;
            text-align: left;
            margin-top: 8px;     
            margin-bottom: 3px;  
            padding: 0 3px;
        }

        .kategori-card p {
            color: #999;
            font-size: 10px;
            text-align: left;
            margin: 0;        
            padding: 0 3px;
        }


        /* Panah dan bulatan kuning kategori dihapus sesuai permintaan */
        .kategori-arrow { display: none !important; }

/* KATEGORI LAINNYA */

        .kategori-lainnya {
            
            display: block; 
        }

        .kategori-icon {
            width: 100%;
            height: 105px;          
            background: #ffffff;    
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;        
            color: #102b48;
            margin-bottom: 8px;     
        }

        /* =====================================================
           PRODUK TERLARIS
        ===================================================== */

        .produk-section {
            width: 100%;
            max-width: 1250px;

            margin: 0 auto;

            padding: 20px 35px 70px;

            background: white;
        }


        /* HEADER PRODUK - KIRI */

        .produk-heading {
            text-align: left;

            margin-bottom: 28px;
        }

        .produk-heading .label {
            color: #b47d1c;

            font-size: 12px;

            font-weight: 700;

            letter-spacing: 2px;

            margin-bottom: 7px;
        }

        .produk-heading h2 {
            color: #102b48;

            font-size: 34px;

            margin-bottom: 7px;
        }

        .produk-heading p {
            color: #777;

            font-size: 14px;
        }


        /* GRID PRODUK */

        .produk-grid {
            display: grid;

            grid-template-columns: repeat(5, 1fr);

            gap: 16px;

            width: 100%;
        }


        /* CARD PRODUK */

        .produk-card {
            position: relative;
            cursor: pointer;

            background: white;

            border: 1px solid #eeeeee;

            border-radius: 15px;

            overflow: hidden;

            min-width: 0;

            box-shadow: 0 4px 15px rgba(16,43,72,0.04);

            transition: 0.25s ease;
        }

        .produk-card:hover {
            transform: translateY(-4px);

            box-shadow: 0 8px 22px rgba(16,43,72,0.10);
        }


        /* GAMBAR PRODUK */

        .produk-image {
            position: relative;

            width: 100%;

            height: 165px;

            background: #ffffff;

            display: flex;

            align-items: center;
            justify-content: center;

            overflow: hidden;
        }

        .produk-image img {
            width: 82%;
            height: 82%;

            object-fit: contain;
        }


        /* BADGE */

        .badge {
            position: absolute;

            top: 9px;
            left: 9px;

            z-index: 5;

            padding: 5px 9px;

            border-radius: 20px;

            font-size: 10px;

            font-weight: 600;

            line-height: 1;

            white-space: nowrap;
        }

        .badge.terlaris {
            background: #c99335;

            color: white;
        }

        .badge.promo {
            background: #df5757;

            color: white;
        }


        /* LOVE */

        .wishlist {
            position: absolute;

            top: 8px;
            right: 10px;

            z-index: 5;

            border: none;

            background: white;

            width: 28px;
            height: 28px;

            border-radius: 50%;

            font-size: 17px;

            color: #555;

            cursor: pointer;
        }


        /* INFORMASI */

        .produk-info {
            padding: 13px 13px 16px;

            min-height: 118px;

            position: relative;
        }

        .produk-kategori {
            color: #999;

            font-size: 10px;

            margin-bottom: 5px;
        }

        .produk-info h3 {
            color: #333;

            font-size: 14px;

            line-height: 1.35;

            margin-bottom: 11px;

            padding-right: 35px;

            min-height: 38px;
        }

        .produk-info strong {
            color: #102b48;

            font-size: 14px;
        }


        /* PLUS */

        .btn-cart {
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


/* LIHAT SEMUA */

.produk-button-wrapper {
    text-align: right;
    margin-top: -15px;    /* Menggunakan nilai minus (-) untuk menaikkan tombol lebih ke atas */
    margin-bottom: 20px;  /* Memberikan jarak bawah agar tidak nempel dengan kartu/badge produk */
}

.lihat-produk {
    display: inline-block;
    padding: 10px 18px;
    border: 1px solid #d6b56b;
    border-radius: 22px;
    color: #8f691f;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    background: white;
}

.lihat-produk:hover {
    background: #fff8e9;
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

            .kategori-grid {
                grid-template-columns: repeat(4, 1fr);
            }

            .produk-grid {
                grid-template-columns: repeat(4, 1fr);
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

            nav a:first-child::after {
                display: none;
            }

            .header-right {
                min-width: auto;
            }

            .search-box {
                display: none;
            }


            .hero {
                flex-direction: column;

                text-align: center;

                padding: 50px 6%;
            }

            .hero-text {
                width: 100%;
            }

            .hero-small {
                justify-content: center;
            }

            .hero-text h1 {
                font-size: 40px;
            }

            .hero-text p {
                margin-left: auto;
                margin-right: auto;
            }

            .hero-buttons {
                justify-content: center;
            }

            .hero-visual {
                width: 100%;

                max-width: 650px;
            }

            .hero-info {
                left: 20px;
            }


            .kategori-grid {
                grid-template-columns: repeat(4, 1fr);
            }

            .produk-grid {
                grid-template-columns: repeat(3, 1fr);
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


            .hero-text h1 {
                font-size: 34px;
            }

            .hero-visual {
                height: 280px;
            }

            .hero-info {
                display: none;
            }


            .kategori-section,
            .produk-section {
                padding-left: 18px;
                padding-right: 18px;
            }

            .kategori-heading h2,
            .produk-heading h2 {
                font-size: 28px;
            }

            .kategori-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .produk-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .keunggulan-container {
                grid-template-columns: 1fr;
            }

            .keunggulan-item:last-child {
                grid-column: auto;

                width: auto;
            }

        }


        @media (max-width: 430px) {

            .hero-buttons {
                flex-direction: column;
            }

            .hero-btn,
            .promo-btn {
                width: 100%;
                text-align: center;
            }

            .produk-grid {
                grid-template-columns: 1fr;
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

        <a href="index.php">Beranda</a>

        <a href="produk.php">Produk</a>

        <a href="tentang.php">Tentang Kami</a>

        <a href="kontak.php">Kontak</a>

    </nav>


    <div class="header-right">

      <form action="produk.php" method="GET" class="search-box">
    <!-- Ikon pencarian SVG di sebelah kiri -->
    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#666" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0; margin-right: 8px;">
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

            <span class="cart-number" id="cartNumber">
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
     HERO
===================================================== -->

<section class="hero">


    <div class="hero-text">

        <div class="hero-small">
            SELAMAT DATANG DI
        </div>


        <h1>
            Warung Sembako
            <br>
            <span>Ica Barokah</span>
        </h1>


        <p>
            Belanja kebutuhan sehari-hari dengan mudah,
            praktis, dan harga bersahabat.
            Temukan berbagai produk sembako untuk
            kebutuhan keluarga Anda.
        </p>


        <div class="hero-buttons">

            <a href="produk.php" class="hero-btn">
              Belanja Sekarang  
            </a>

        </div>

    </div>



    <div class="hero-visual">

      <img src="images/thumbnail.png"
                 alt="Produk Sembako">

    </div>

</section>


<!-- =====================================================
     KATEGORI PRODUK
===================================================== -->

<section class="kategori-section">


    <div class="kategori-heading">

        <h2>
            Kategori Produk
        </h2>

        <p>
            Temukan berbagai kebutuhan sehari-hari sesuai kategori
        </p>

    </div>


    <div class="kategori-grid">


        <!-- 1 -->

        <div class="kategori-card">

            <div class="kategori-img">

            <img src="images/beras.png" alt="Beras">

            </div>

            <h3>
                Beras
            </h3>

            <p>
                3 Produk
            </p>
</div>



        <!-- 2 -->

        <div class="kategori-card">

            <div class="kategori-img">

                <img
                    src="images/minyak.jpeg"
                    alt="Minyak Goreng"
                >

            </div>

            <h3>
                Minyak Goreng
            </h3>

            <p>
                4 Produk
            </p>
</div>



        <!-- 3 -->

        <div class="kategori-card">

            <div class="kategori-img">

                <img
                    src="images/gulagaram.png"
                    alt="Gula dan Garam"
                >

            </div>

            <h3>
                Gula dan Garam
            </h3>

            <p>
                6 Produk
            </p>
</div>



        <!-- 4 -->

        <div class="kategori-card">

            <div class="kategori-img">

                <img
                    src="images/fullmie.jpg"
                    alt="Mie Instan"
                >

            </div>

            <h3>
                Mie Instan
            </h3>

            <p>
                14 Produk
            </p>
</div>



        <!-- 5 -->

        <div class="kategori-card">

            <div class="kategori-img">

                <img
                    src="images/minuman.jpg"
                    alt="Minuman"
                >

            </div>

            <h3>
                Minuman
            </h3>

            <p>
                19 Produk
            </p>
</div>



        <!-- 6 -->

        <div class="kategori-card">

            <div class="kategori-img">

                <img
                    src="images/sabundeterjen.jpg"
                    alt="Sabun dan Shampoo"
                >

            </div>

            <h3>
                Sabun dan Shampoo
            </h3>

            <p>
                19 Produk
            </p>
</div>



        <!-- 7 -->

        <div class="kategori-card">

            <div class="kategori-img">

                <img
                    src="images/barang.png"
                    alt="Kebutuhan Rumah Tangga"
                >

            </div>

            <h3>
                Kebutuhan Rumah Tangga
            </h3>

            <p>
                11 Produk
            </p>
</div>



        <!-- 8 -->

        <div class="kategori-card kategori-lainnya">

            <div class="kategori-icon">
                ▦
            </div>

            <h3>
                Kategori Lainnya
            </h3>

            <p>
                180 Produk
            </p>
</div>


    </div>

</section>



<!-- =====================================================
     PRODUK TERLARIS
===================================================== -->

<section class="produk-section">


    <!-- JUDUL CUMA SATU DAN DI KIRI -->

    <div class="produk-heading">

        <h2>
            Produk Terlaris
        </h2>

        <p>
            Produk pilihan yang paling banyak dibeli pelanggan
        </p>

    </div>
    

    <!-- TOMBOL LIHAT SEMUA -->

    <div class="produk-button-wrapper">

        <a
            href="produk.php"
            class="lihat-produk"
        >
            Lihat Semua Produk →
        </a>

    </div>


    <div class="produk-grid">


        <!-- PRODUK 1 -->

        <div class="produk-card" data-category="2">

            <div class="produk-image">

                <span class="badge terlaris">
                    ★ Terlaris
                </span>

                <button class="wishlist">
                    ♡
                </button>

                <img
                    src="images/beraspremium.jpg"
                >

            </div>


            <div class="produk-info">

                <p class="produk-kategori">
                    Beras
                </p>

                <h3>
                    Beras Premium 5 Kg
                </h3>

                <strong>
                    Rp75.000
                </strong>

                <button class="btn-cart">
                    +
                </button>

            </div>

        </div>



        <!-- PRODUK 2 -->

        <div class="produk-card" data-category="12">

            <div class="produk-image">

                <span class="badge terlaris">
                   ★ Terlaris
                </span>

                <button class="wishlist">
                    ♡
                </button>

                <img
                    src="images/minyakgorengbimoli.jpg"
                >

            </div>


            <div class="produk-info">

                <p class="produk-kategori">
                    Minyak Goreng 
                </p>

                <h3>
                    Minyak Goreng Bimoli 1 Liter
                </h3>

                <strong>
                    Rp18.000
                </strong>

                <button class="btn-cart">
                    +
                </button>

            </div>

        </div>



        <!-- PRODUK 3 -->

        <div class="produk-card" data-category="3">

            <div class="produk-image">

                <span class="badge terlaris">
                    ★ Terlaris
                </span>

                <button class="wishlist">
                    ♡
                </button>

                <img
                    src="images/indomiegorengspesial.avif"
                >

            </div>


            <div class="produk-info">

                <p class="produk-kategori">
                    Mie Instan
                </p>

                <h3>
                    Indomie Goreng Spesial
                </h3>

                <strong>
                    Rp3.500
                </strong>

                <button class="btn-cart">
                    +
                </button>

            </div>

        </div>



        <!-- PRODUK 4 -->

        <div class="produk-card" data-category="9">

            <div class="produk-image">

                <span class="badge terlaris">
                    ★ Terlaris
                </span>

                <button class="wishlist">
                    ♡
                </button>

                <img
                    src="images/gula1kg.jpg"
                >

            </div>


            <div class="produk-info">

                <p class="produk-kategori">
                    Gula dan Garam
                </p>

                <h3>
                    Gula Pasir 1 Kg
                </h3>

                <strong>
                    Rp18.000
                </strong>

                <button class="btn-cart">
                    +
                </button>

            </div>

        </div>



        <!-- PRODUK 5 -->

        <div class="produk-card" data-category="6">

            <div class="produk-image">

                <span class="badge terlaris">
                    ★ Terlaris
                </span>

                <button class="wishlist">
                    ♡
                </button>

                <img
                    src="images/Aqua600.jpg"
                >

            </div>


            <div class="produk-info">

                <p class="produk-kategori">
                    Minuman
                </p>

                <h3>
                    Aqua Botol 600 ml
                </h3>

                <strong>
                    Rp4.000
                </strong>

                <button class="btn-cart">
                    +
                </button>

            </div>

        </div>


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




<script>
// Gunakan satu sumber keranjang yang sama dengan detail_produk.php dan cart.php.
function bacaKeranjangBeranda() {
    try {
        return JSON.parse(localStorage.getItem('warungCart') || '[]');
    } catch (error) {
        return [];
    }
}

function perbaruiAngkaKeranjangBeranda() {
    const cart = bacaKeranjangBeranda();
    const jumlah = cart.reduce(function(total, item) {
        return total + (Number(item.quantity) || 0);
    }, 0);
    const badge = document.getElementById('cartNumber');
    if (badge) badge.textContent = jumlah;
}

function hargaDariTeks(teks) {
    return Number(String(teks || '').replace(/[^0-9]/g, '')) || 0;
}

// ID produk asli dari database, dipetakan berdasarkan nama produk.
const PRODUK_IDS_BERANDA = <?php echo json_encode(
    $produkIdsBeranda,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
); ?>;

// Kategori diarahkan ke kategori database yang sesuai.
document.querySelectorAll('.kategori-card').forEach(function(card) {
    card.style.cursor = 'pointer';
    card.setAttribute('role', 'link');
    card.setAttribute('tabindex', '0');

    const heading = card.querySelector('h3');
    const nama = heading ? heading.textContent.trim() : '';
    let url = 'produk.php';

    if (/minyak/i.test(nama)) {
        // Kategori Minyak Goreng di database memiliki category_id 12.
        url = 'produk.php?category=12';
    } else if (/beras/i.test(nama)) {
        url = 'produk.php?search=' + encodeURIComponent('Beras');
    } else if (/mie|mi instan/i.test(nama)) {
        url = 'produk.php?search=' + encodeURIComponent('Mie');
    } else if (/gula|garam/i.test(nama)) {
        url = 'produk.php?search=' + encodeURIComponent(nama);
    } else if (/^minuman$/i.test(nama)) {
    url = 'produk.php?category=6';
    } else if (/kategori lainnya/i.test(nama)) {
    url = 'produk.php';
    } else if (nama) {
    url = 'produk.php?search=' + encodeURIComponent(nama);
    }

    card.addEventListener('click', function() {
        window.location.href = url;
    });
    card.addEventListener('keydown', function(event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            window.location.href = url;
        }
    });
});

// Kartu produk terlaris diarahkan langsung ke halaman detail produk
// sesuai produk yang diklik, bukan ke halaman kategori.
document.querySelectorAll('.produk-card').forEach(function(card, index) {
    card.style.cursor = 'pointer';
    card.setAttribute('role', 'link');
    card.setAttribute('tabindex', '0');

    const heading = card.querySelector('.produk-info h3');
    const nama = heading ? heading.textContent.trim() : '';
    const productId = String(
        PRODUK_IDS_BERANDA[nama.toLowerCase().trim()] || ''
    );
    const categoryId = (card.getAttribute('data-category') || '').trim();
    let url = productId
        ? 'detail_produk.php?id=' + encodeURIComponent(productId)
        : (categoryId
            ? 'produk.php?category=' + encodeURIComponent(categoryId)
            : 'produk.php?search=' + encodeURIComponent(nama));

    card.addEventListener('click', function(event) {
        if (event.target.closest('button, a, input')) return;
        window.location.href = url;
    });
    card.addEventListener('keydown', function(event) {
        if ((event.key === 'Enter' || event.key === ' ') &&
            !event.target.closest('button, a, input')) {
            event.preventDefault();
            window.location.href = url;
        }
    });

    // Tombol plus menambahkan produk yang terlihat pada kartu ke localStorage.
    const tombolTambah = card.querySelector('.btn-cart');
    if (tombolTambah) {
        tombolTambah.addEventListener('click', function(event) {
            event.preventDefault();
            event.stopPropagation();

            const namaProduk = nama || 'Produk';
            const hargaEl = card.querySelector('.produk-info strong');
            const harga = hargaDariTeks(hargaEl ? hargaEl.textContent : '');
            const gambarEl = card.querySelector('.produk-image img');
            const gambar = gambarEl ? gambarEl.getAttribute('src') : '';
            const idProduk = String(
                PRODUK_IDS_BERANDA[namaProduk.toLowerCase().trim()] || ''
            );

            if (!idProduk) {
                alert('Produk ini belum terhubung ke data toko. Silakan pilih produk dari halaman Produk.');
                return;
            }

            const cart = bacaKeranjangBeranda();
            const itemAda = cart.find(function(item) {
                return String(item.id) === idProduk ||
                    String(item.product_id) === idProduk ||
                    String(item.name || '').toLowerCase() === namaProduk.toLowerCase();
            });

            if (itemAda) {
                itemAda.quantity = (Number(itemAda.quantity) || 0) + 1;
                // Perbaiki juga item lama yang masih memakai ID dari beranda.
                itemAda.id = idProduk;
                itemAda.product_id = idProduk;
                itemAda.name = namaProduk;
                itemAda.price = harga;
                itemAda.image = gambar || itemAda.image || '';
            } else {
                cart.push({
                    id: idProduk,
                    product_id: idProduk,
                    name: namaProduk,
                    price: harga,
                    quantity: 1,
                    stock: 99,
                    image: gambar,
                    unit: 'pcs'
                });
            }

            localStorage.setItem('warungCart', JSON.stringify(cart));
            perbaruiAngkaKeranjangBeranda();
            tombolTambah.textContent = '✓';
            setTimeout(function() { tombolTambah.textContent = '+'; }, 700);
        });
    }
});

// Update saat halaman dibuka, termasuk jika keranjang sudah berisi barang.
perbaruiAngkaKeranjangBeranda();
window.addEventListener('storage', function(event) {
    if (event.key === 'warungCart') perbaruiAngkaKeranjangBeranda();
});
</script>
</body>
</html>