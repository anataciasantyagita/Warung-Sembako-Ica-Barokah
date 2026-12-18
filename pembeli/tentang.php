<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Tentang Kami - Warung Sembako Ica Barokah</title>

<style>

/* RESET */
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

/* NAVBAR */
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

/* LOGO */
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

/* MENU AKTIF TENTANG KAMI */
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

/* TENTANG KAMI */
.tentang-section {
    width: 100%;
    min-height: 570px;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 75px 7%;
}

.tentang-content {
    width: 100%;
    max-width: 950px;
    text-align: center;
}

/* LABEL */
.tentang-label {
    color: #d29a2e;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 4px;
    margin-bottom: 18px;
}

/* JUDUL */
.tentang-content h1 {
    color: #102b48;
    font-size: 42px;
    line-height: 1.25;
    margin-bottom: 24px;
}

.tentang-content h1 span {
    color: #d29a2e;
}

/* DESKRIPSI */
.tentang-content p {
    max-width: 760px;
    margin: 0 auto;
    color: #687789;
    font-size: 15px;
    line-height: 1.9;
}

/* TAGLINE */
.tagline {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
    margin-top: 32px;
}

.tagline span {
    display: inline-block;
    padding: 13px 23px;
    border: 1px solid #d29a2e;
    border-radius: 25px;
    background: #ffffff;
    color: #102b48;
    font-size: 14px;
    font-weight: 600;
}

/* GARIS DEKORASI */
.tentang-line {
    width: 65px;
    height: 3px;
    background: #d29a2e;
    border-radius: 5px;
    margin: 30px auto 0;
}

/* FOOTER */
footer {
    background: #102b48;
    color: white;
    padding: 30px 7%;
    text-align: center;
}

footer h3 {
    font-size: 18px;
    margin-bottom: 9px;
}

footer p {
    color: #cbd5df;
    font-size: 12px;
}

/* RESPONSIVE */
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

    nav a.active::after {
        display: none;
    }

    .header-right {
        min-width: auto;
    }

    .search-box {
        display: none;
    }

    .tentang-content h1 {
        font-size: 36px;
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

    .tentang-section {
        min-height: 500px;
        padding: 60px 6%;
    }

    .tentang-content h1 {
        font-size: 30px;
    }

    .tentang-content p {
        font-size: 14px;
    }

    .tagline {
        gap: 10px;
    }

    .tagline span {
        font-size: 12px;
        padding: 11px 17px;
    }
}

/* =====================================================
           MENGAPA MEMILIH KAMI
        ===================================================== */

        .mengapa-kami {
            background: #ffffff;

            padding: 70px 7%;
        }

        .mengapa-header {
            max-width: 700px;

            margin: 0 auto 38px;

            text-align: center;
        }

        .mengapa-header h2 {
            color: #102b48;

            font-size: 34px;

            margin-bottom: 10px;
        }

        .mengapa-header p {
            color: #687789;

            font-size: 14px;

            line-height: 1.7;
        }


        /* KEUNGGULAN */

        .keunggulan-container {
            max-width: 1050px;

            margin: auto;

            display: grid;

            grid-template-columns: repeat(2, 1fr);

            gap: 17px;
        }

        .keunggulan-item {
            background: white;

            padding: 23px;

            border-radius: 15px;

            display: flex;

            align-items: flex-start;

            gap: 15px;

            box-shadow: 0 5px 18px rgba(16,43,72,0.05);
        }

        .keunggulan-icon {
            flex-shrink: 0;

            width: 45px;
            height: 45px;

            border-radius: 11px;

            background: #102b48;

            color: white;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 16px;

            font-weight: bold;
        }

        .keunggulan-item h3 {
            color: #102b48;

            font-size: 16px;

            margin-bottom: 6px;
        }

        .keunggulan-item p {
            color: #687789;

            font-size: 12px;

            line-height: 1.6;
        }

        .keunggulan-item:last-child {
            grid-column: 1 / 3;

            width: calc(50% - 8px);

            margin: auto;
        }


</style>
</head>

<body>

<!-- TOP BAR -->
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

        <a href="index.php">
            Beranda
        </a>

        <a href="produk.php">
            Produk
        </a>

        <a href="tentang.php" class="active">
            Tentang Kami
        </a>

        <a href="kontak.php">
            Kontak
        </a>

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

<!-- TENTANG KAMI -->
<section class="tentang-section">

    <div class="tentang-content">

        <div class="tentang-label">
            TENTANG KAMI
        </div>

        <h1>
            Mengenal Lebih Dekat
            <br>
            <span>Warung Sembako Ica Barokah</span>
        </h1>

        <p>
            Warung Sembako Ica Barokah hadir untuk memenuhi
            kebutuhan sehari-hari Anda dengan menyediakan
            berbagai pilihan sembako dan kebutuhan rumah tangga.
            Kami berkomitmen memberikan pelayanan yang ramah,
            belanja yang praktis, serta menyediakan kebutuhan
            Anda kapan saja.
        </p>

        <div class="tagline">

            <span>Lengkap</span>

            <span>24 Jam</span>

            <span>Terpercaya</span>

        </div>

        <div class="tentang-line"></div>

    </div>

</section>

<!-- =====================================================
     MENGAPA MEMILIH KAMI
===================================================== -->

<section class="mengapa-kami">


    <div class="mengapa-header">

        <h2>
            Mengapa Memilih Kami?
        </h2>

        <p>
            Kami hadir untuk memberikan pengalaman berbelanja
            kebutuhan sehari-hari yang mudah, aman, dan nyaman.
        </p>

    </div>


    <div class="keunggulan-container">


        <!-- 1 -->

        <div class="keunggulan-item">

            <div class="keunggulan-icon">
                ✓
            </div>

            <div>

                <h3>
                    Kualitas Terjamin
                </h3>

                <p>
                    Kami menyediakan produk sembako berkualitas
                    yang dipilih dengan memperhatikan kebersihan
                    dan keamanan produk.
                </p>

            </div>

        </div>



        <!-- 2 -->

        <div class="keunggulan-item">

            <div class="keunggulan-icon">
                Rp
            </div>

            <div>

                <h3>
                    Harga Terjangkau
                </h3>

                <p>
                    Berbagai kebutuhan sehari-hari tersedia
                    dengan harga yang bersahabat untuk memenuhi
                    kebutuhan keluarga.
                </p>

            </div>

        </div>



        <!-- 3 -->

        <div class="keunggulan-item">

            <div class="keunggulan-icon">
                +
            </div>

            <div>

                <h3>
                    Produk Lengkap
                </h3>

                <p>
                    Mulai dari beras, minyak goreng, gula,
                    mie instan, minuman, hingga kebutuhan
                    rumah tangga tersedia di sini.
                </p>

            </div>

        </div>



        <!-- 4 -->

        <div class="keunggulan-item">

            <div class="keunggulan-icon">
                ⚡︎
            </div>

            <div>

                <h3>
                    Pengiriman Cepat
                </h3>

                <p>
                    Pesanan diproses dengan cepat agar kebutuhan
                    Anda dapat segera sampai ke alamat tujuan.
                </p>

            </div>

        </div>



        <!-- 5 -->

        <div class="keunggulan-item">

            <div class="keunggulan-icon">
            ∞︎︎
            </div>

            <div>

                <h3>
                    Pembayaran Aman
                </h3>

                <p>
                    Proses pembayaran yang praktis dan aman
                    untuk memberikan kenyamanan saat berbelanja.
                </p>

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
(function () {
  function updateCartBadge() {
    var badge = document.getElementById('cartNumber');
    if (!badge) return;
    var cart = [];
    try {
      var raw = localStorage.getItem('warungCart') || localStorage.getItem('cart');
      cart = raw ? JSON.parse(raw) : [];
      if (!Array.isArray(cart)) cart = [];
    } catch (e) { cart = []; }
    badge.textContent = String(cart.reduce(function (sum, item) {
      return sum + (Number(item.quantity) || 0);
    }, 0));
  }
  document.addEventListener('DOMContentLoaded', updateCartBadge);
  window.addEventListener('storage', updateCartBadge);
  updateCartBadge();
})();
</script>

</body>
</html>
