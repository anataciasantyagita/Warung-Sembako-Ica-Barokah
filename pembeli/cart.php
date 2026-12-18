<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/jarak_pengiriman.php';

/*
 * Ongkir keranjang memakai alamat tersimpan pembeli dan helper yang sama
 * dengan checkout, sehingga jarak dan tarif Rp3.000/KM tidak berbeda.
 */
$alamat_keranjang = '';

if (isset($_SESSION['user_id'])) {

    $id_pembeli_keranjang = (int) $_SESSION['user_id'];

    $stmt_alamat = $conn->prepare(
        "SELECT CONCAT_WS(
                    ', ',
                    NULLIF(address, ''),
                    NULLIF(kecamatan, ''),
                    NULLIF(kota, ''),
                    NULLIF(provinsi, ''),
                    NULLIF(kode_pos, '')
                ) AS alamat_lengkap
         FROM users
         WHERE user_id = ?"
    );

    if ($stmt_alamat) {

        $stmt_alamat->bind_param("i", $id_pembeli_keranjang);
        $stmt_alamat->execute();

        $data_alamat = $stmt_alamat->get_result()->fetch_assoc();

        if ($data_alamat) {
            $alamat_keranjang = (string) ($data_alamat['alamat_lengkap'] ?? '');
        }

        $stmt_alamat->close();

    }

}

$jarak_keranjang = $alamat_keranjang === ''
    ? null
    : jarakHitung($conn, $alamat_keranjang);

$ongkir_keranjang = $jarak_keranjang === null
    ? null
    : ongkirDariJarak($jarak_keranjang);

if ($ongkir_keranjang === null) {

    $teks_ongkir_keranjang = $alamat_keranjang === ''
        ? 'Menunggu alamat'
        : 'Koordinat belum tersedia';

} else {

    $teks_ongkir_keranjang =
        'Rp' . number_format($ongkir_keranjang, 0, ',', '.');

}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Keranjang Belanja - Warung Sembako Ica Barokah</title>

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


        /* =====================================================
           HEADER RIGHT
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
           CART PAGE
        ===================================================== */

        .cart-page {
            width: 100%;
            max-width: 1150px;

            margin: 0 auto;

            padding: 55px 35px 80px;
        }


        /* JUDUL */

        .cart-title {
            margin-bottom: 30px;
        }

        .cart-title h1 {
            color: #102b48;

            font-size: 32px;

            margin-bottom: 7px;
        }

        .cart-title p {
            color: #777;

            font-size: 14px;
        }


        /* =====================================================
           LAYOUT CART
        ===================================================== */

        .cart-layout {
            display: grid;

            grid-template-columns: 1.65fr 0.85fr;

            gap: 35px;

            align-items: start;
        }


        /* =====================================================
           DAFTAR PRODUK
        ===================================================== */

        .cart-list {
            border-top: 1px solid #eeeeee;
        }

        .cart-item {
            display: grid;

            grid-template-columns: 90px 1fr auto;

            gap: 20px;

            align-items: center;

            padding: 22px 5px;

            border-bottom: 1px solid #eeeeee;
        }


        /* GAMBAR PRODUK */

        .cart-image {
            width: 90px;
            height: 90px;

            border-radius: 10px;

            background: #f8f8f8;

            display: flex;
            align-items: center;
            justify-content: center;

            overflow: hidden;
        }

        .cart-image img {
            width: 100%;
            height: 100%;

            object-fit: contain;
        }


        /* INFO PRODUK */

        .cart-info h3 {
            color: #172f4d;

            font-size: 15px;

            margin-bottom: 7px;
        }

        .cart-price {
            color: #777;

            font-size: 13px;

            margin-bottom: 13px;
        }


        /* QUANTITY */

        .quantity-box {
            display: flex;

            align-items: center;

            width: fit-content;

            border: 1px solid #dddddd;

            border-radius: 7px;

            overflow: hidden;
        }

        .quantity-box button {
            width: 30px;
            height: 30px;

            border: none;

            background: white;

            color: #172f4d;

            font-size: 16px;

            cursor: pointer;
        }

        .quantity-box button:hover {
            background: #f5f5f5;
        }

        .quantity-number {
            width: 32px;

            text-align: center;

            color: #333;

            font-size: 13px;
        }


        /* BAGIAN KANAN PRODUK */

        .cart-item-right {
            height: 100%;

            display: flex;

            flex-direction: column;

            align-items: flex-end;

            justify-content: space-between;

            gap: 20px;
        }

        .item-total {
            color: #102b48;

            font-size: 14px;

            font-weight: 600;

            white-space: nowrap;
        }

        .delete-btn {
            border: none;

            background: transparent;

            color: #888;

            font-size: 18px;

            cursor: pointer;
        }

        .delete-btn:hover {
            color: #c44;
        }


        /* =====================================================
           RINGKASAN
        ===================================================== */

        .summary-box {
            border: 1px solid #eeeeee;

            border-radius: 14px;

            padding: 25px;

            background: #ffffff;

            box-shadow: 0 6px 20px rgba(16,43,72,0.05);
        }

        .summary-box h2 {
            color: #102b48;

            font-size: 21px;

            margin-bottom: 22px;
        }

        .summary-row {
            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 15px;

            color: #777;

            font-size: 13px;

            margin-bottom: 15px;
        }

        .summary-row strong {
            color: #333;

            font-weight: 600;

            white-space: nowrap;
        }


        /* TOTAL */

        .summary-total {
            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 15px;

            border-top: 1px solid #eeeeee;

            padding-top: 18px;

            margin-top: 18px;

            color: #102b48;

            font-size: 16px;

            font-weight: 700;
        }

        .summary-total strong {
            color: #102b48;

            white-space: nowrap;
        }


        /* BUTTON CHECKOUT */

        .checkout-btn {
            display: block;

            width: 100%;

            border: none;

            background: #d29a2e;

            color: white;

            text-decoration: none;

            text-align: center;

            padding: 13px 18px;

            border-radius: 8px;

            margin-top: 23px;

            font-size: 13px;

            font-weight: 600;

            cursor: pointer;

            transition: 0.2s;
        }

        .checkout-btn:hover {
            background: #bd8620;

            transform: translateY(-1px);
        }


        /* =====================================================
           KERANJANG KOSONG
        ===================================================== */

        .empty-cart {
            text-align: center;

            padding: 65px 20px;

            border-top: 1px solid #eeeeee;

            border-bottom: 1px solid #eeeeee;
        }

        .empty-cart-icon {
            font-size: 42px;

            margin-bottom: 15px;
        }

        .empty-cart h2 {
            color: #102b48;

            font-size: 21px;

            margin-bottom: 8px;
        }

        .empty-cart p {
            color: #888;

            font-size: 13px;

            margin-bottom: 22px;
        }

        .shop-btn {
            display: inline-block;

            background: #102b48;

            color: white;

            text-decoration: none;

            padding: 11px 20px;

            border-radius: 8px;

            font-size: 13px;

            font-weight: 600;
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

            .header-right {
                min-width: auto;
            }

            .search-box {
                display: none;
            }

            .cart-layout {
                grid-template-columns: 1fr;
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

            .cart-page {
                padding: 40px 18px 60px;
            }

            .cart-title h1 {
                font-size: 27px;
            }

            .cart-item {
                grid-template-columns: 70px 1fr auto;

                gap: 12px;
            }

            .cart-image {
                width: 70px;
                height: 70px;
            }

            .cart-info h3 {
                font-size: 13px;
            }

            .cart-price {
                font-size: 12px;
            }

            .item-total {
                font-size: 12px;
            }

        }


        @media (max-width: 430px) {

            nav {
                flex-wrap: wrap;

                justify-content: center;
            }

            .header-right {
                width: 100%;

                justify-content: flex-end;
            }

            .cart-item {
                grid-template-columns: 65px 1fr;

                position: relative;

                padding-right: 0;
            }

            .cart-item-right {
                grid-column: 2;

                flex-direction: row;

                align-items: center;

                justify-content: space-between;

                margin-top: -5px;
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

        <a href="produk.php">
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

        <!-- SEARCH -->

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



        <!-- CART -->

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
     CART PAGE
===================================================== -->

<main class="cart-page">


    <!-- JUDUL -->

    <div class="cart-title">

        <h1>
            Keranjang Belanja (<span id="itemCount">0</span>)
        </h1>

        <p>
            Periksa kembali produk yang ingin Anda pesan.
        </p>

    </div>



    <!-- =================================================
         CART LAYOUT
    ================================================== -->

    <div class="cart-layout">


        <!-- =================================================
             DAFTAR PRODUK
        ================================================== -->

        <div>


            <div
                class="cart-list"
                id="cartList"
            ></div>


            <!-- KERANJANG KOSONG -->

            <div
                class="empty-cart"
                id="emptyCart"
                style="display:none;"
            >

                <div class="empty-cart-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#a0aec0" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 15px;">
                <circle cx="9" cy="21" r="1"></circle>
                <circle cx="20" cy="21" r="1"></circle>
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
                </div>

                <h2>
                    Wah, keranjang belanjamu kosong
                </h2>

                <p>
                    Yuk mulai belanja kebutuhan sehari-hari yang kamu perlukan.
                </p>

                <a
                    href="produk.php"
                    class="shop-btn"
                >
                    Belanja Sekarang
                </a>

            </div>


        </div>



        <!-- =================================================
             RINGKASAN BELANJA
        ================================================== -->

        <div class="summary-box">


            <h2>
                Ringkasan Belanja
            </h2>


            <div class="summary-row">

                <span>
                    Subtotal
                </span>

                <strong id="subtotal">
                    Rp0
                </strong>

            </div>


            <div class="summary-row">

                <span>
                    Ongkir
                </span>

                <strong id="ongkir">
                    <?= htmlspecialchars(
                        $teks_ongkir_keranjang,
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </strong>

            </div>


            <div class="summary-total">

                <span>
                    Total
                </span>

                <strong id="total">
                    Rp0
                </strong>

            </div>


            <a
                href="checkout.php"
                class="checkout-btn"
                id="checkoutBtn"
            >
                Checkout 
            </a>


        </div>


    </div>


</main>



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


    /* Ongkir dari server, dihitung seperti checkout (Rp3.000/KM). */

    const ONGKIR_KERANJANG = <?= json_encode($ongkir_keranjang) ?>;

    const TEKS_ONGKIR_KERANJANG = <?= json_encode(
        $teks_ongkir_keranjang,
        JSON_UNESCAPED_UNICODE
    ) ?>;


    /* =====================================================
       SEARCH
    ===================================================== */

    function searchProduct(event) {

        if (event.key === "Enter") {

            const keyword = event.target.value.trim();

            if (keyword !== "") {

                window.location.href =
                    "produk.php?search=" +
                    encodeURIComponent(keyword);

            }

        }

    }



    /* =====================================================
       FORMAT RUPIAH
    ===================================================== */

    function formatRupiah(number) {

        return "Rp" + Number(number).toLocaleString("id-ID");

    }



    /* =====================================================
       AMBIL CART
    ===================================================== */

    function getCart() {

        return JSON.parse(
            localStorage.getItem("warungCart") || localStorage.getItem("cart")
        ) || [];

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
       TAMPILKAN CART
    ===================================================== */

    function renderCart() {

        const cart = getCart();

        const cartList =
            document.getElementById("cartList");

        const emptyCart =
            document.getElementById("emptyCart");

        const itemCount =
            document.getElementById("itemCount");

        const cartNumber =
            document.getElementById("cartNumber");

        const subtotalElement =
            document.getElementById("subtotal");

        const ongkirElement =
            document.getElementById("ongkir");

        const totalElement =
            document.getElementById("total");


        cartList.innerHTML = "";


        let totalQuantity = 0;

        let subtotal = 0;


        /* =================================================
           JIKA KOSONG
        ================================================== */

        if (cart.length === 0) {

            emptyCart.style.display = "block";

            itemCount.textContent = "0";

            cartNumber.textContent = "0";

            subtotalElement.textContent = "Rp0";

            ongkirElement.textContent = "Rp0";

            totalElement.textContent = "Rp0";

            return;

        }


        emptyCart.style.display = "none";


        /* =================================================
           PRODUK
        ================================================== */

        cart.forEach(function(item, index) {


            const quantity =
                Number(item.quantity) || 1;


            const price =
                Number(item.price) || 0;


            const itemTotal =
                price * quantity;


            totalQuantity += quantity;

            subtotal += itemTotal;


            let image = item.image || "";

if (image && !image.startsWith("http") && !image.startsWith("/")) {
    image = image.startsWith("images/")
        ? image
        : "images/" + image;
}

if (!image) {
    image = "images/produk/default.jpg";
}


            const itemElement =
                document.createElement("div");


            itemElement.className =
                "cart-item";


            itemElement.innerHTML = `

                <div class="cart-image">

                    <img
    src="${image}"
    alt="${item.name || "Produk"}"
    onerror="this.onerror=null; this.src='images/produk/default.jpg'"
>
                </div>


                <div class="cart-info">

                    <h3>
                        ${item.name || "Produk"}
                    </h3>

                    <div class="cart-price">
                        ${formatRupiah(price)}
                    </div>


                    <div class="quantity-box">

                        <button
                            type="button"
                            onclick="changeQuantity(${index}, -1)"
                        >
                            −
                        </button>


                        <span
                            class="quantity-number"
                        >
                            ${quantity}
                        </span>


                        <button
                            type="button"
                            onclick="changeQuantity(${index}, 1)"
                        >
                            +
                        </button>

                    </div>

                </div>


                <div class="cart-item-right">

                    <div class="item-total">
                        ${formatRupiah(itemTotal)}
                    </div>


                    <button
                        type="button"
                        class="delete-btn"
                        onclick="removeItem(${index})"
                        title="Hapus produk"
                    >
                        🗑
                    </button>

                </div>

            `;


            cartList.appendChild(itemElement);

        });


        /* =================================================
           RINGKASAN
        ================================================== */

        itemCount.textContent =
            totalQuantity;


        cartNumber.textContent =
            totalQuantity;


        subtotalElement.textContent =
            formatRupiah(subtotal);


        /* Ongkir mengikuti perhitungan checkout: jarak x Rp3.000/KM */

        const ongkir =
            ONGKIR_KERANJANG === null ? 0 : ONGKIR_KERANJANG;


        ongkirElement.textContent =
            ONGKIR_KERANJANG === null
                ? TEKS_ONGKIR_KERANJANG
                : formatRupiah(ongkir);


        const total =
            subtotal + ongkir;


        totalElement.textContent =
            formatRupiah(total);

    }



    /* =====================================================
       TAMBAH / KURANG JUMLAH
    ===================================================== */

    function changeQuantity(index, change) {

        const cart = getCart();


        if (!cart[index]) {
            return;
        }


        cart[index].quantity =
            (Number(cart[index].quantity) || 1)
            + change;


        if (cart[index].quantity <= 0) {

            cart.splice(index, 1);

        }


        saveCart(cart);

        renderCart();

    }



    /* =====================================================
       HAPUS PRODUK
    ===================================================== */

    function removeItem(index) {

        const cart = getCart();


        cart.splice(index, 1);


        saveCart(cart);

        renderCart();

    }



    /* =====================================================
       JALANKAN
    ===================================================== */

    renderCart();


</script>


</body>

</html>