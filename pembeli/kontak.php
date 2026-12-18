<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

// =====================================================
// FUNGSI BANTUAN
// =====================================================

function kontak_aman($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

function kontak_panjang($teks)
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($teks, 'UTF-8');
    }

    return strlen($teks);
}

// =====================================================
// SIMPAN PESAN KONTAK
// =====================================================

$kontak_error = '';
$kontak_sukses = '';

$kontak_nilai = [
    'nama'    => '',
    'telepon' => '',
    'email'   => '',
    'subjek'  => '',
    'pesan'   => ''
];

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['kirim_kontak'])
) {
    $kontak_nilai = [
        'nama'    => trim((string) ($_POST['nama'] ?? '')),
        'telepon' => trim((string) ($_POST['telepon'] ?? '')),
        'email'   => trim((string) ($_POST['email'] ?? '')),
        'subjek'  => trim((string) ($_POST['subjek'] ?? '')),
        'pesan'   => trim((string) ($_POST['pesan'] ?? ''))
    ];

    if (
        $kontak_nilai['nama'] === '' ||
        $kontak_nilai['email'] === '' ||
        $kontak_nilai['subjek'] === '' ||
        $kontak_nilai['pesan'] === ''
    ) {
        $kontak_error = 'Mohon lengkapi nama, email, subjek, dan pesan Anda.';

    } elseif (!filter_var($kontak_nilai['email'], FILTER_VALIDATE_EMAIL)) {
        $kontak_error = 'Format email yang Anda masukkan tidak valid.';

    } elseif (kontak_panjang($kontak_nilai['nama']) > 100) {
        $kontak_error = 'Nama maksimal 100 karakter.';

    } elseif (kontak_panjang($kontak_nilai['email']) > 100) {
        $kontak_error = 'Email maksimal 100 karakter.';

    } elseif (kontak_panjang($kontak_nilai['telepon']) > 20) {
        $kontak_error = 'Nomor telepon maksimal 20 karakter.';

    } elseif (kontak_panjang($kontak_nilai['subjek']) > 200) {
        $kontak_error = 'Subjek maksimal 200 karakter.';

    } else {
        $stmt_kontak = $conn->prepare(
            "INSERT INTO contact_messages
                (name, email, phone, subject, message, status)
             VALUES (?, ?, ?, ?, ?, 'unread')"
        );

        if ($stmt_kontak) {
            $stmt_kontak->bind_param(
                'sssss',
                $kontak_nilai['nama'],
                $kontak_nilai['email'],
                $kontak_nilai['telepon'],
                $kontak_nilai['subjek'],
                $kontak_nilai['pesan']
            );

            if ($stmt_kontak->execute()) {
                $stmt_kontak->close();

                header('Location: kontak.php?status=terkirim');
                exit;
            }

            $kontak_error = 'Pesan gagal disimpan. Silakan coba lagi.';
            $stmt_kontak->close();

        } else {
            $kontak_error = 'Pesan gagal disimpan. Silakan coba lagi.';
        }
    }
}

if (isset($_GET['status']) && $_GET['status'] === 'terkirim') {
    $kontak_sukses = 'Pesan Anda berhasil dikirim. Terima kasih telah menghubungi Warung Sembako Ica Barokah.';
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kontak - Warung Sembako Ica Barokah</title>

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
           JUDUL HALAMAN
        ===================================================== */

        .page-header {
            background: #fffdf8;

            padding: 55px 7% 45px;

            text-align: center;

            border-bottom: 1px solid #f1eee8;
        }

        .page-header h1 {
            color: #102b48;

            font-size: 38px;

            margin-bottom: 10px;
        }

        .page-header h1 span {
            color: #d29a2e;
        }


        /* =====================================================
           KONTAK SECTION
        ===================================================== */

        .kontak-section {
            width: 100%;
            max-width: 1250px;

            margin: 0 auto;

            padding: 65px 35px 75px;

            background: #ffffff;
        }


        /* =====================================================
           GRID KONTAK
        ===================================================== */

        .kontak-grid {
            display: grid;

            grid-template-columns: 0.9fr 1.1fr;

            gap: 45px;

            align-items: start;
        }


        /* =====================================================
           INFORMASI KONTAK
        ===================================================== */

        .kontak-info h2 {
            color: #102b48;

            font-size: 30px;

            margin-bottom: 10px;
        }

        .kontak-info > p {
            color: #777;

            font-size: 14px;

            line-height: 1.7;

            margin-bottom: 28px;

            max-width: 470px;
        }


        /* =====================================================
           WHATSAPP
        ===================================================== */

        .contact-item {
            margin-bottom: 20px;
        }

        .contact-item h3 {
            color: #172f4d;

            font-size: 14px;

            margin-bottom: 5px;
        }

        .contact-item p,
        .contact-item a {
            color: #777;

            font-size: 13px;

            line-height: 1.6;

            text-decoration: none;
        }

        .contact-item a:hover {
            color: #d29a2e;
        }


        /* =====================================================
           JAM OPERASIONAL
        ===================================================== */

        .jam-buka {
            margin-top: 24px;

            padding: 0;

            background: transparent;

            border: none;

            border-radius: 0;
        }

        .jam-buka h3 {
            color: #172f4d;

            font-size: 14px;

            margin-bottom: 8px;
        }

        .jam-row {
            display: flex;

            justify-content: space-between;

            color: #777;

            font-size: 13px;

            padding: 4px 0;

            max-width: 250px;
        }

        .jam-row strong {
            color: #d29a2e;
        }


        /* =====================================================
           FORM KONTAK
        ===================================================== */

        .kontak-form-box {
            background: #ffffff;

            border: 1px solid #eeeeee;

            border-radius: 16px;

            padding: 30px;

            box-shadow: 0 8px 25px rgba(16,43,72,0.06);
        }

        .kontak-form-box h2 {
            color: #102b48;

            font-size: 25px;

            margin-bottom: 8px;
        }

        .kontak-form-box > p {
            color: #888;

            font-size: 13px;

            line-height: 1.6;

            margin-bottom: 23px;
        }


        /* NOTIFIKASI FORM */

        .form-alert {
            display: flex;

            align-items: flex-start;

            gap: 10px;

            padding: 13px 15px;

            border-radius: 10px;

            font-size: 13px;

            line-height: 1.6;

            margin-bottom: 20px;
        }

        .form-alert i {
            font-size: 16px;

            line-height: 1.4;
        }

        .form-alert-success {
            background: #e8f7ee;

            color: #157347;

            border: 1px solid #ccebd8;
        }

        .form-alert-error {
            background: #fceced;

            color: #ba4343;

            border: 1px solid #f4d2d5;
        }


        /* FORM GROUP */

        .form-group {
            margin-bottom: 17px;
        }

        .form-group label {
            display: block;

            color: #333;

            font-size: 13px;
            font-weight: 600;

            margin-bottom: 7px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;

            border: 1px solid #dddddd;

            border-radius: 8px;

            padding: 12px 13px;

            outline: none;

            font-size: 13px;

            color: #333;

            background: white;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #d29a2e;

            box-shadow: 0 0 0 2px rgba(210,154,46,0.10);
        }

        .form-group textarea {
            height: 125px;

            resize: vertical;
        }


        /* DUA KOLOM */

        .form-row {
            display: grid;

            grid-template-columns: 1fr 1fr;

            gap: 15px;
        }


        /* TOMBOL KIRIM */

        .btn-kirim {
            width: 100%;

            border: none;

            background: #102b48;

            color: white;

            padding: 13px 20px;

            border-radius: 8px;

            font-size: 14px;

            font-weight: 600;

            cursor: pointer;

            transition: 0.2s;
        }

        .btn-kirim:hover {
            background: #1d456d;

            transform: translateY(-1px);
        }


        /* =====================================================
           MAPS
        ===================================================== */

        .maps-section {
            width: 100%;
            max-width: 1250px;

            margin: 0 auto;

            padding: 0 35px 75px;

            background: #ffffff;
        }

        .maps-heading {
            margin-bottom: 22px;
        }

        .maps-heading h2 {
            color: #102b48;

            font-size: 30px;

            margin-bottom: 7px;
        }

        .maps-heading p {
            color: #777;

            font-size: 14px;
        }

        .maps-box {
            width: 100%;

            height: 330px;

            border-radius: 16px;

            overflow: hidden;

            border: 1px solid #eeeeee;

            background: #e9eef2;
        }

        .maps-box iframe {
            width: 100%;

            height: 100%;

            border: 0;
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

            .kontak-grid {
                grid-template-columns: 1fr 1fr;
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

            .kontak-grid {
                grid-template-columns: 1fr;

                gap: 35px;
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
                padding: 45px 6% 35px;
            }

            .page-header h1 {
                font-size: 31px;
            }

            .kontak-section,
            .maps-section {
                padding-left: 18px;
                padding-right: 18px;
            }

            .kontak-info h2,
            .maps-heading h2 {
                font-size: 27px;
            }

            .form-row {
                grid-template-columns: 1fr;

                gap: 0;
            }

            .kontak-form-box {
                padding: 22px;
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

            .page-header h1 {
                font-size: 27px;
            }

            .maps-box {
                height: 260px;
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

        <a href="kontak.php" class="active">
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
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 2px; vertical-align: middle;">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
        </svg>
        Masuk
    </a>
    <?php endif; ?>
    
    </div>

</header>



<!-- =====================================================
     PAGE HEADER
===================================================== -->



<!-- =====================================================
     KONTAK
===================================================== -->

<section class="kontak-section">

    <div class="kontak-grid">


        <!-- =================================================
             INFORMASI KONTAK
        ================================================== -->

        <div class="kontak-info">

            <h2>
                Hubungi Kami
            </h2>


            <p>
                Jangan ragu untuk menghubungi kami apabila Anda
                memiliki pertanyaan mengenai produk, pemesanan,
                pembayaran, maupun pengiriman.
            </p>



            <!-- WHATSAPP CS -->

            <div class="contact-item">

                <h3>
                    WhatsApp CS
                </h3>

                <a href="https://wa.me/6281234567890" target="_blank">
                    0812 3456 7890
                </a>

            </div>



            <!-- WHATSAPP ORDERING -->

            <div class="contact-item">

                <h3>
                    WhatsApp Ordering
                </h3>

                <a href="https://wa.me/6281234567890" target="_blank">
                    0812 3456 7890
                </a>

            </div>



            <!-- JAM OPERASIONAL -->

            <div class="jam-buka">

                <h3>
                    Jam Operasional
                </h3>


                <div class="jam-row">

                    <span>
                        Senin - Minggu
                    </span>

                    <strong>
                        24 Jam
                    </strong>

                </div>


                <div class="jam-row">

                    <span>
                        Pelayanan Online
                    </span>

                    <strong>
                        24 Jam
                    </strong>

                </div>

            </div>


        </div>



        <!-- =================================================
             FORM KONTAK
        ================================================== -->

        <div class="kontak-form-box">

            <h2>
                Kirim Pesan
            </h2>


            <p>
                Isi formulir di bawah ini dan sampaikan
                pertanyaan atau kebutuhan Anda kepada kami.
            </p>


            <?php if ($kontak_sukses !== ''): ?>

                <div class="form-alert form-alert-success">
                    <?= kontak_aman($kontak_sukses); ?>
                </div>

            <?php endif; ?>


            <?php if ($kontak_error !== ''): ?>

                <div class="form-alert form-alert-error">
                    <?= kontak_aman($kontak_error); ?>
                </div>

            <?php endif; ?>


            <form
                action="kontak.php"
                method="POST"
            >

                <input type="hidden" name="kirim_kontak" value="1">


                <!-- NAMA + TELEPON -->

                <div class="form-row">

                    <div class="form-group">

                        <label>
                            Nama Lengkap
                        </label>

                        <input
                            type="text"
                            name="nama"
                            placeholder="Masukkan nama Anda"
                            maxlength="100"
                            value="<?= kontak_aman($kontak_nilai['nama']); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Nomor Telepon
                        </label>

                        <input
                            type="tel"
                            name="telepon"
                            placeholder="08xxxxxxxxxx"
                            maxlength="20"
                            value="<?= kontak_aman($kontak_nilai['telepon']); ?>"
                            required
                        >

                    </div>

                </div>



                <!-- EMAIL -->

                <div class="form-group">

                    <label>
                        Email
                    </label>

                    <input
                        type="email"
                        name="email"
                        placeholder="Masukkan email Anda"
                        maxlength="100"
                        value="<?= kontak_aman($kontak_nilai['email']); ?>"
                        required
                    >

                </div>



                <!-- SUBJEK -->

                <div class="form-group">

                    <label>
                        Subjek
                    </label>

                    <select name="subjek" required>

                        <option value="">
                            Pilih keperluan
                        </option>

                        <?php
                        $pilihan_subjek = [
                            'Informasi Produk',
                            'Pemesanan',
                            'Pembayaran',
                            'Pengiriman',
                            'Lainnya'
                        ];
                        ?>

                        <?php foreach ($pilihan_subjek as $subjek): ?>

                            <option
                                value="<?= kontak_aman($subjek); ?>"
                                <?= $kontak_nilai['subjek'] === $subjek ? 'selected' : ''; ?>
                            >
                                <?= kontak_aman($subjek); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>



                <!-- PESAN -->

                <div class="form-group">

                    <label>
                        Pesan
                    </label>

                    <textarea
                        name="pesan"
                        placeholder="Tulis pesan Anda..."
                        required
                    ><?= kontak_aman($kontak_nilai['pesan']); ?></textarea>

                </div>



                <!-- BUTTON -->

                <button
                    type="submit"
                    class="btn-kirim"
                >
                    Kirim Pesan
                </button>

            </form>

        </div>

    </div>

</section>



<!-- =====================================================
     LOKASI
===================================================== -->

<section class="maps-section">


    <div class="maps-heading">

        <h2>
            Lokasi Kami
        </h2>

        <p>
            Temukan lokasi Warung Sembako Ica Barokah.
        </p>

    </div>


   <div class="maps-box">
    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d31725.716004327227!2d106.83597745752597!3d-6.30119459498147!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69f27ee9ed7b7f%3A0x357bd70b2150f3bc!2sToko%20Sembako%20Madura!5e0!3m2!1sid!2sid!4v1791616238777!5m2!1sid!2sid" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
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
       CART
    ===================================================== */

    function updateCartNumber() {

        const cart = JSON.parse(
            localStorage.getItem("warungCart") || localStorage.getItem("cart")
        ) || [];

        let total = 0;

        cart.forEach(function(item) {

            total += Number(item.quantity) || 0;

        });

        document.getElementById("cartNumber").textContent = total;

    }


    updateCartNumber();


</script>


</body>

</html>