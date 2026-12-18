<?php
session_start();

// =====================================
// CEK LOGIN ADMIN
// =====================================
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// =====================================
// KONEKSI DATABASE
// =====================================
include "koneksi.php";

// =====================================
// AMBIL DATA KATEGORI UNTUK FORM EDIT
// =====================================
$hasil_kategori = mysqli_query(
    $conn,
    "SELECT category_id, name FROM categories ORDER BY name ASC"
);

$daftar_kategori = [];

if ($hasil_kategori) {
    while ($kategori = mysqli_fetch_assoc($hasil_kategori)) {
        $daftar_kategori[] = $kategori;
    }
}

// =====================================
// PROSES EDIT PRODUK
// =====================================

$error_edit = "";
$error_hapus = "";

if (isset($_POST['edit'])) {

    $product_id  = (int) ($_POST['product_id'] ?? 0);
    $name        = trim($_POST['name'] ?? '');
    $category_id = (int) ($_POST['category_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $price       = trim($_POST['price'] ?? '');
    $unit        = trim($_POST['unit'] ?? '');
    $is_active   = (int) ($_POST['is_active'] ?? -1);
    $image       = trim($_POST['image'] ?? '');

    if (
        $product_id <= 0 ||
        $name === '' ||
        $category_id <= 0 ||
        $price === '' ||
        !is_numeric($price) ||
        (float) $price < 0 ||
        $unit === '' ||
        !in_array($is_active, [0, 1], true)
    ) {

        $error_edit = "Data produk tidak valid. Lengkapi semua kolom wajib dengan benar.";

    } else {

        // PASTIKAN PRODUK ADA

        $stmt_cek = mysqli_prepare(
            $conn,
            "SELECT product_id FROM products WHERE product_id = ? LIMIT 1"
        );

        if ($stmt_cek) {

            mysqli_stmt_bind_param($stmt_cek, "i", $product_id);
            mysqli_stmt_execute($stmt_cek);
            mysqli_stmt_store_result($stmt_cek);

            if (mysqli_stmt_num_rows($stmt_cek) === 0) {
                $error_edit = "Produk yang akan diedit tidak ditemukan.";
            }

            mysqli_stmt_close($stmt_cek);

        } else {
            $error_edit = "Gagal memeriksa data produk.";
        }

        // GAMBAR BARU (OPSIONAL)

        if (
            $error_edit === "" &&
            isset($_FILES['gambar_baru']) &&
            $_FILES['gambar_baru']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            $file = $_FILES['gambar_baru'];

            $ekstensi_diizinkan = [
                'jpg', 'jpeg', 'png', 'webp', 'avif'
            ];

            $ekstensi = strtolower(
                pathinfo($file['name'], PATHINFO_EXTENSION)
            );

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error_edit = "Gambar gagal diunggah. Silakan coba lagi.";
            } elseif (
                !in_array($ekstensi, $ekstensi_diizinkan, true) ||
                !@getimagesize($file['tmp_name'])
            ) {
                $error_edit = "Format gambar tidak didukung. Gunakan JPG, PNG, WEBP, atau AVIF.";
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $error_edit = "Ukuran gambar maksimal 2 MB.";
            } else {

                $folder_gambar = __DIR__ . '/../pembeli/images/';
                $nama_gambar = 'produk_' . $product_id . '_'
                    . bin2hex(random_bytes(6)) . '.' . $ekstensi;

                if (
                    !is_dir($folder_gambar) ||
                    !move_uploaded_file(
                        $file['tmp_name'],
                        $folder_gambar . $nama_gambar
                    )
                ) {
                    $error_edit = "Gambar gagal disimpan di server.";
                } else {
                    $image = $nama_gambar;
                }
            }
        }

        // SIMPAN PERUBAHAN

        if ($error_edit === "") {

            if (
                $image !== '' &&
                filter_var($image, FILTER_VALIDATE_URL) === false
            ) {
                $image = basename($image);
            }

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE products
                 SET category_id = ?,
                     name = ?,
                     description = ?,
                     price = ?,
                     unit = ?,
                     image = ?,
                     is_active = ?
                 WHERE product_id = ?"
            );

            if ($stmt) {

                mysqli_stmt_bind_param(
                    $stmt,
                    "issdssii",
                    $category_id,
                    $name,
                    $description,
                    $price,
                    $unit,
                    $image,
                    $is_active,
                    $product_id
                );

                if (mysqli_stmt_execute($stmt)) {

                    mysqli_stmt_close($stmt);

                    header("Location: produk.php?status=edit");
                    exit;

                } else {
                    $error_edit = "Perubahan produk gagal disimpan.";
                }

                mysqli_stmt_close($stmt);

            } else {
                $error_edit = "Gagal memproses perubahan produk.";
            }
        }
    }
}

// =====================================
// HAPUS PRODUK
// =====================================

if (isset($_POST['hapus'])) {

    $product_id = (int) ($_POST['product_id'] ?? 0);

    if ($product_id <= 0) {

        $error_hapus = "Produk tidak valid!";

    } else {

        // PASTIKAN PRODUK ADA

        $stmt_cek = mysqli_prepare(
            $conn,
            "SELECT name FROM products WHERE product_id = ? LIMIT 1"
        );

        if ($stmt_cek) {

            mysqli_stmt_bind_param($stmt_cek, "i", $product_id);
            mysqli_stmt_execute($stmt_cek);
            mysqli_stmt_bind_result($stmt_cek, $nama_produk);
            $ditemukan = mysqli_stmt_fetch($stmt_cek);
            mysqli_stmt_close($stmt_cek);

            if (!$ditemukan) {
                $error_hapus = "Produk tidak ditemukan.";
            }
        } else {
            $error_hapus = "Gagal memeriksa data produk.";
        }

        // CEK TRANSAKSI YANG MELARANG PENGHAPUSAN

        if ($error_hapus === "") {

            $stmt_relasi = mysqli_prepare(
                $conn,
                "SELECT
                    (SELECT COUNT(*) FROM order_items WHERE product_id = ?)
                    +
                    (SELECT COUNT(*) FROM return_items WHERE product_id = ?)
                    AS jumlah_transaksi"
            );

            if ($stmt_relasi) {

                mysqli_stmt_bind_param(
                    $stmt_relasi,
                    "ii",
                    $product_id,
                    $product_id
                );

                mysqli_stmt_execute($stmt_relasi);

                mysqli_stmt_bind_result(
                    $stmt_relasi,
                    $jumlah_transaksi
                );

                mysqli_stmt_fetch($stmt_relasi);
                mysqli_stmt_close($stmt_relasi);

                if ((int) $jumlah_transaksi > 0) {
                    $error_hapus = "Produk tidak bisa dihapus karena sudah digunakan dalam transaksi pesanan atau pengembalian.";
                }

            } else {
                $error_hapus = "Gagal memeriksa data transaksi produk.";
            }
        }

        // HAPUS PRODUK

        if ($error_hapus === "") {

            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM products WHERE product_id = ?"
            );

            if ($stmt) {

                mysqli_stmt_bind_param($stmt, "i", $product_id);

                if (mysqli_stmt_execute($stmt)) {

                    mysqli_stmt_close($stmt);

                    header("Location: produk.php?status=hapus");
                    exit;

                } else {
                    $error_hapus = "Produk gagal dihapus.";
                }

                mysqli_stmt_close($stmt);

            } else {
                $error_hapus = "Gagal memproses penghapusan produk.";
            }
        }
    }
}

// =====================================
// AMBIL DATA PRODUK
// =====================================
$query = mysqli_query($conn, "
    SELECT
        products.product_id,
        products.category_id,
        products.name,
        products.description,
        products.price,
        products.image,
        products.unit,
        products.is_active,
        categories.name AS category_name
    FROM products
    LEFT JOIN categories
        ON products.category_id = categories.category_id
    ORDER BY products.product_id DESC
");

if (!$query) {
    die("Query gagal: " . mysqli_error($conn));
}

// =====================================
// HITUNG JUMLAH PRODUK
// =====================================
$total_produk = mysqli_num_rows($query);
$total_aktif = 0;
$total_nonaktif = 0;

$data_produk = [];

while ($data = mysqli_fetch_assoc($query)) {

    $data_produk[] = $data;

    if ((int)$data['is_active'] === 1) {
        $total_aktif++;
    } else {
        $total_nonaktif++;
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Data Produk | Ica Barokah</title>

<!-- FONT INTER -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<!-- BOOTSTRAP ICONS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<style>

/* =====================================
   WARNA UTAMA
===================================== */

:root {
    --navy: #14243b;
    --navy-dark: #0d192b;
    --gold: #c8a44d;
    --gold-light: #f5edda;
    --background: #f5f7fa;
    --white: #ffffff;
    --text: #243247;
    --muted: #8490a0;
    --border: #e8edf2;
}

/* =====================================
   RESET
===================================== */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Inter', Arial, sans-serif;
}

body {
    background: var(--background);
    color: var(--text);
    font-size: 14px;
}

/* =====================================
   SIDEBAR
===================================== */

.sidebar {
    width: 255px;
    height: 100vh;
    background: var(--navy-dark);
    position: fixed;
    top: 0;
    left: 0;
    color: white;
    overflow-y: auto;
    z-index: 100;
}

.sidebar::-webkit-scrollbar {
    width: 5px;
}

.sidebar::-webkit-scrollbar-thumb {
    background: #344258;
    border-radius: 10px;
}

.brand {
    padding: 30px 24px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}

.brand h2 {
    color: #e3bf6a;
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -0.5px;
}

.brand p {
    color: #9aa8bc;
    font-size: 12px;
    margin-top: 7px;
}

.menu {
    padding: 20px 12px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 14px;
    color: #aebacc;
    text-decoration: none;
    padding: 13px 15px;
    margin-bottom: 5px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 500;
    transition: 0.2s ease;
}

.menu a i {
    font-size: 17px;
    width: 21px;
    text-align: center;
    flex-shrink: 0;
}

.menu a:hover {
    background: rgba(255,255,255,0.08);
    color: white;
}

.menu a.active {
    background: var(--gold);
    color: var(--navy-dark);
    font-weight: 700;
}

.menu-divider {
    height: 1px;
    background: rgba(255,255,255,0.08);
    margin: 15px 8px;
}

/* =====================================
   MAIN
===================================== */

.main {
    margin-left: 255px;
    min-height: 100vh;
}

/* =====================================
   TOPBAR
===================================== */

.topbar {
    min-height: 78px;
    background: white;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 35px;
    border-bottom: 1px solid var(--border);
}

.topbar-left h3 {
    font-size: 19px;
    color: var(--navy);
    font-weight: 700;
}

.topbar-left p {
    color: var(--muted);
    font-size: 12px;
    margin-top: 5px;
}

.admin-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.avatar {
    width: 40px;
    height: 40px;
    background: var(--navy);
    color: #e3bf6a;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 16px;
}

.admin-name {
    font-weight: 700;
    font-size: 13px;
}

.admin-role {
    color: var(--muted);
    font-size: 11px;
    margin-top: 4px;
}

/* =====================================
   CONTENT
===================================== */

.content {
    padding: 32px 35px;
    max-width: 1700px;
    margin: auto;
}

/* =====================================
   PAGE HEADER
===================================== */

.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 28px;
}

.page-header h1 {
    color: var(--navy);
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -0.5px;
}

.page-header p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 9px;
    line-height: 1.7;
}

/* =====================================
   BUTTON TAMBAH
===================================== */

.btn-add {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    background: var(--navy);
    color: white;
    padding: 13px 19px;
    text-decoration: none;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 600;
    transition: 0.2s;
    white-space: nowrap;
}

.btn-add:hover {
    background: var(--gold);
    color: var(--navy-dark);
}

.btn-add i {
    font-size: 16px;
}

/* =====================================
   STATISTIK PRODUK
===================================== */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 27px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 23px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
    display: flex;
    align-items: center;
    gap: 17px;
}

.stat-icon {
    width: 48px;
    height: 48px;
    background: var(--gold-light);
    color: #a78432;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-icon i {
    font-size: 21px;
}

.stat-icon.green {
    background: #e8f7ee;
    color: #16804b;
}

.stat-icon.red {
    background: #fceced;
    color: #ba4343;
}

.stat-info p {
    color: var(--muted);
    font-size: 12px;
    margin-bottom: 7px;
}

.stat-info h2 {
    color: var(--navy);
    font-size: 25px;
    font-weight: 800;
}

/* =====================================
   NOTIFIKASI
===================================== */

.alert-success {
    background: #e8f7ee;
    border: 1px solid #ccebd8;
    color: #157347;
    padding: 14px 17px;
    border-radius: 9px;
    margin-bottom: 22px;
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-success i {
    font-size: 18px;
}

.alert-error {
    background: #fceced;
    border: 1px solid #f6cdd1;
    color: #ba4343;
    padding: 14px 17px;
    border-radius: 9px;
    margin-bottom: 22px;
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-error i {
    font-size: 18px;
}

/* =====================================
   MODAL EDIT PRODUK
===================================== */

.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(13, 25, 43, 0.6);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    z-index: 1000;
}

.modal-dialog {
    background: white;
    width: 100%;
    max-width: 720px;
    max-height: 90vh;
    border-radius: 14px;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
}

.modal-dialog form {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-height: 0;
}

.modal-header {
    padding: 20px 25px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
}

.modal-header h3 {
    font-size: 17px;
    color: var(--navy);
    font-weight: 700;
}

.modal-header p {
    font-size: 12px;
    color: var(--muted);
    margin-top: 5px;
}

.modal-close {
    background: none;
    border: none;
    color: var(--muted);
    font-size: 20px;
    cursor: pointer;
    line-height: 1;
}

.modal-close:hover {
    color: var(--navy);
}

.modal-body {
    padding: 22px 25px;
    overflow-y: auto;
    flex: 1;
    min-height: 0;
}

.modal-footer {
    padding: 16px 25px;
    border-top: 1px solid var(--border);
    background: #fafbfc;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    flex-shrink: 0;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.form-group {
    margin-bottom: 16px;
}

.form-group label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: var(--navy);
    margin-bottom: 8px;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-size: 12px;
    color: var(--text);
    background: white;
    outline: none;
}

.form-group textarea {
    min-height: 85px;
    resize: vertical;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(200, 164, 77, 0.12);
}

.form-hint {
    font-size: 11px;
    color: var(--muted);
    margin-top: 6px;
}

.image-preview-box {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-top: 12px;
}

.image-preview {
    width: 70px;
    height: 70px;
    object-fit: cover;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: #f7f9fc;
}

.image-preview-box input[type="file"] {
    padding: 8px;
    font-size: 11px;
}

.btn-primary,
.btn-secondary,
.btn-reset {
    border: 1px solid transparent;
    border-radius: 8px;
    padding: 11px 18px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
}

.btn-primary {
    background: var(--navy);
    color: white;
}

.btn-primary:hover {
    background: var(--gold);
    color: var(--navy-dark);
}

.btn-secondary {
    background: #e9edf3;
    color: var(--text);
}

.btn-secondary:hover {
    background: #dbe1e9;
}

.btn-reset {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: white;
    border-color: #e1e7ee;
    color: #52637a;
}

.btn-reset:hover {
    background: #f0f3f7;
}

/* =====================================
   TABLE BOX
===================================== */

.table-box {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
}

/* =====================================
   TABLE HEADER
===================================== */

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 23px;
}

.table-title h3 {
    font-size: 16px;
    color: var(--navy);
    font-weight: 700;
}

.table-title p {
    font-size: 12px;
    color: var(--muted);
    margin-top: 7px;
}

/* =====================================
   SEARCH
===================================== */

.search-box {
    position: relative;
    width: 270px;
    max-width: 100%;
}

.search-box i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #98a2b3;
    font-size: 15px;
}

.search-box input {
    width: 100%;
    padding: 12px 13px 12px 40px;
    border: 1px solid var(--border);
    border-radius: 9px;
    outline: none;
    font-size: 12px;
    color: var(--text);
    background: #fff;
}

.search-box input:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(200,164,77,0.12);
}

.table-tools {
    display: flex;
    align-items: center;
    gap: 10px;
}

/* =====================================
   TABLE
===================================== */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #f7f9fc;
    color: #627087;
    padding: 15px;
    text-align: left;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

td {
    padding: 16px 15px;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
    color: #344054;
    vertical-align: middle;
}

tbody tr:hover {
    background: #fafbfc;
}

.product-name {
    font-weight: 700;
    color: var(--navy);
}

.product-id {
    color: #98a2b3;
    font-weight: 500;
}

.price {
    font-weight: 700;
    color: var(--navy);
}

/* =====================================
   STATUS
===================================== */

.status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 11px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
}

.status i {
    font-size: 12px;
}

.status-active {
    background: #e8f7ee;
    color: #157347;
}

.status-inactive {
    background: #fceced;
    color: #ba4343;
}

/* =====================================
   BUTTON AKSI
===================================== */

.action-buttons {
    display: flex;
    align-items: center;
    gap: 7px;
}

.btn-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 9px 11px;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 600;
    text-decoration: none;
    transition: 0.2s;
    border: none;
    cursor: pointer;
}

.btn-edit {
    background: #fff4d7;
    color: #946d13;
}

.btn-edit:hover {
    background: #f5e2aa;
}

.btn-delete {
    background: #fceced;
    color: #ba4343;
}

.btn-delete:hover {
    background: #f8d6d9;
}

/* =====================================
   EMPTY DATA
===================================== */

.empty {
    text-align: center;
    color: var(--muted);
    padding: 35px 15px;
    font-size: 12px;
}

.empty i {
    display: block;
    font-size: 27px;
    color: #b8c0cb;
    margin-bottom: 10px;
}

.table-footer {
    padding-top: 20px;
    color: var(--muted);
    font-size: 12px;
}

/* =====================================
   RESPONSIVE
===================================== */

@media (max-width: 1100px) {

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 800px) {

    .sidebar {
        width: 65px;
    }

    .brand {
        padding: 22px 10px;
        text-align: center;
    }

    .brand h2,
    .brand p,
    .menu span {
        display: none;
    }

    .menu {
        padding: 15px 7px;
    }

    .menu a {
        justify-content: center;
        padding: 13px 5px;
    }

    .menu a i {
        width: auto;
        font-size: 20px;
    }

    .main {
        margin-left: 65px;
    }

    .topbar {
        padding: 15px;
    }

    .topbar-left p,
    .admin-name,
    .admin-role {
        display: none;
    }

    .content {
        padding: 20px 15px;
    }

    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .table-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .search-box {
        width: 100%;
    }

    .table-box {
        padding: 18px;
    }

    .page-header h1 {
        font-size: 21px;
    }

    .form-row {
        grid-template-columns: 1fr;
    }

    .modal-header,
    .modal-body,
    .modal-footer {
        padding-left: 18px;
        padding-right: 18px;
    }
}

</style>

</head>

<body>

<!-- =====================================
     SIDEBAR
===================================== -->

<aside class="sidebar">

    <div class="brand">
        <h2>Ica Barokah</h2>
        <p>ERP Warung Sembako</p>
    </div>

    <nav class="menu">

        <a href="dashboard.php">
            <i class="bi bi-grid-1x2"></i>
            <span>Dashboard</span>
        </a>

        <a href="produk.php" class="active">
            <i class="bi bi-box-seam"></i>
            <span>Data Produk</span>
        </a>

        <a href="kategori.php">
            <i class="bi bi-tags"></i>
            <span>Kategori</span>
        </a>

        <a href="stok.php">
            <i class="bi bi-boxes"></i>
            <span>Stok Barang</span>
        </a>

        <a href="barang_masuk.php">
            <i class="bi bi-box-arrow-in-down"></i>
            <span>Barang Masuk</span>
        </a>

        <a href="barang_keluar.php">
            <i class="bi bi-box-arrow-up"></i>
            <span>Barang Keluar</span>
        </a>

        <div class="menu-divider"></div>

        <a href="pesanan.php">
            <i class="bi bi-cart3"></i>
            <span>Pesanan</span>
        </a>

        <a href="pelanggan.php">
            <i class="bi bi-people"></i>
            <span>Pelanggan</span>
        </a>

        <a href="pesan_kontak.php">
            <i class="bi bi-envelope-paper"></i>
            <span>Pesan Kontak</span>
        </a>

        <a href="pembayaran.php">
            <i class="bi bi-credit-card"></i>
            <span>Pembayaran</span>
        </a>

        <a href="pengiriman.php">
            <i class="bi bi-truck"></i>
            <span>Pengiriman</span>
        </a>

        <a href="pengembalian.php">
            <i class="bi bi-arrow-return-left"></i>
            <span>Pengembalian</span>
        </a>

        <div class="menu-divider"></div>

        <a href="laporan.php">
            <i class="bi bi-file-earmark-bar-graph"></i>
            <span>Laporan</span>
        </a>

        <a href="laporan_keuangan.php">
            <i class="bi bi-cash-coin"></i>
            <span>Laporan Keuangan</span>
        </a>

        <a href="analitik.php">
            <i class="bi bi-graph-up-arrow"></i>
            <span>Analitik</span>
        </a>

        <a href="pengguna.php">
            <i class="bi bi-person-gear"></i>
            <span>Pengguna / Admin</span>
        </a>

        <a href="pengaturan.php">
            <i class="bi bi-gear"></i>
            <span>Pengaturan</span>
        </a>

        <div class="menu-divider"></div>

        <a href="logout.php">
            <i class="bi bi-box-arrow-right"></i>
            <span>Keluar</span>
        </a>

    </nav>

</aside>

<!-- =====================================
     MAIN
===================================== -->

<div class="main">

    <!-- TOPBAR -->

    <header class="topbar">

        <div class="topbar-left">
            <h3>Data Produk</h3>
            <p>Manajemen Produk</p>
        </div>

        <div class="admin-info">

            <div class="avatar">A</div>

            <div>
                <div class="admin-name">Administrator</div>
                <div class="admin-role">Pengelola Toko</div>
            </div>

        </div>

    </header>

    <!-- CONTENT -->

    <main class="content">

        <!-- PAGE HEADER -->

        <section class="page-header">

            <div>
                <h1>Data Produk</h1>

                <p>
                    Kelola seluruh produk Warung Sembako Ica Barokah.
                </p>
            </div>

            <a href="tambah_produk.php" class="btn-add">
                <i class="bi bi-plus-lg"></i>
                Tambah Produk
            </a>

        </section>

        <!-- NOTIFIKASI -->

        <?php if (
            isset($_GET['status']) &&
            in_array($_GET['status'], ['tambah', 'edit', 'hapus'], true)
        ): ?>

            <div class="alert-success">
                <i class="bi bi-check-circle-fill"></i>
                Produk berhasil
                <?php if ($_GET['status'] === 'edit'): ?>
                    diperbarui
                <?php elseif ($_GET['status'] === 'hapus'): ?>
                    dihapus
                <?php else: ?>
                    ditambahkan
                <?php endif; ?>.
            </div>

        <?php endif; ?>

        <?php if ($error_edit !== ''): ?>

            <div class="alert-error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <?= htmlspecialchars($error_edit); ?>
            </div>

        <?php endif; ?>

        <?php if ($error_hapus !== ''): ?>

            <div class="alert-error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <?= htmlspecialchars($error_hapus); ?>
            </div>

        <?php endif; ?>

        <!-- STATISTIK PRODUK -->

        <section class="stats-grid">

            <div class="stat-card">

                <div class="stat-icon">
                    <i class="bi bi-box-seam"></i>
                </div>

                <div class="stat-info">
                    <p>Total Produk</p>
                    <h2>
                        <?= number_format($total_produk, 0, ',', '.'); ?>
                    </h2>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon green">
                    <i class="bi bi-check-circle"></i>
                </div>

                <div class="stat-info">
                    <p>Produk Aktif</p>
                    <h2>
                        <?= number_format($total_aktif, 0, ',', '.'); ?>
                    </h2>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon red">
                    <i class="bi bi-x-circle"></i>
                </div>

                <div class="stat-info">
                    <p>Produk Nonaktif</p>
                    <h2>
                        <?= number_format($total_nonaktif, 0, ',', '.'); ?>
                    </h2>
                </div>

            </div>

        </section>

        <!-- TABEL PRODUK -->

        <section class="table-box">

            <div class="table-header">

                <div class="table-title">
                    <h3>Daftar Produk</h3>
                    <p>Informasi seluruh produk yang terdaftar.</p>
                </div>

                <div class="table-tools">

                    <div class="search-box">

                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            id="searchProduk"
                            placeholder="Cari nama atau kategori..."
                            oninput="cariProduk()"
                        >

                    </div>

                    <button
                        type="button"
                        class="btn-reset"
                        onclick="resetCariProduk()"
                        title="Kosongkan pencarian"
                    >
                        <i class="bi bi-arrow-clockwise"></i>
                        Reset
                    </button>

                </div>

            </div>

            <div class="table-wrapper">

                <table id="tabelProduk">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Satuan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($total_produk > 0): ?>

                        <?php foreach ($data_produk as $data): ?>

                            <tr class="product-row">

                                <td class="product-id">
                                    #<?= (int)$data['product_id']; ?>
                                </td>

                                <td>
                                    <span class="product-name">
                                        <?= htmlspecialchars($data['name']); ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $data['category_name'] ?? '-'
                                    ); ?>
                                </td>

                                <td class="price">
                                    Rp <?= number_format(
                                        (float)$data['price'],
                                        0,
                                        ',',
                                        '.'
                                    ); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['unit']); ?>
                                </td>

                                <td>

                                    <?php if ((int)$data['is_active'] === 1): ?>

                                        <span class="status status-active">
                                            <i class="bi bi-check-circle-fill"></i>
                                            Aktif
                                        </span>

                                    <?php else: ?>

                                        <span class="status status-inactive">
                                            <i class="bi bi-x-circle-fill"></i>
                                            Nonaktif
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <div class="action-buttons">

                                        <button
                                            type="button"
                                            class="btn-action btn-edit"
                                            title="Edit produk"
                                            onclick="editProduk(this)"
                                            data-id="<?= (int)$data['product_id']; ?>"
                                            data-name="<?= htmlspecialchars($data['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                            data-category="<?= (int)$data['category_id']; ?>"
                                            data-description="<?= htmlspecialchars($data['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-price="<?= htmlspecialchars((string)$data['price'], ENT_QUOTES, 'UTF-8'); ?>"
                                            data-unit="<?= htmlspecialchars($data['unit'], ENT_QUOTES, 'UTF-8'); ?>"
                                            data-image="<?= htmlspecialchars($data['image'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-active="<?= (int)$data['is_active']; ?>"
                                        >
                                            <i class="bi bi-pencil-square"></i>
                                            Edit
                                        </button>

                                        <form
                                            method="POST"
                                            onsubmit="return konfirmasiHapus(this);"
                                        >
                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value="<?= (int)$data['product_id']; ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="hapus"
                                                class="btn-action btn-delete"
                                                title="Hapus produk"
                                            >
                                                <i class="bi bi-trash3"></i>
                                                Hapus
                                            </button>
                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty">
                                <i class="bi bi-inbox"></i>
                                Belum ada data produk.
                            </td>
                        </tr>

                    <?php endif; ?>

                    <tr id="hasilKosong" style="display:none;">
                        <td colspan="7" class="empty">
                            <i class="bi bi-search"></i>
                            Produk yang dicari tidak ditemukan.
                        </td>
                    </tr>

                    </tbody>

                </table>

            </div>

            <div class="table-footer">
                Menampilkan
                <span id="jumlahTampil"><?= $total_produk; ?></span>
                dari <?= $total_produk; ?> produk.
            </div>

        </section>

    </main>

</div>

<!-- =====================================
     MODAL EDIT PRODUK
===================================== -->

<div
    class="modal-overlay"
    id="modalEdit"
    style="display: none;"
    onclick="if (event.target === this) tutupModalEdit();"
>

    <div class="modal-dialog">

        <div class="modal-header">

            <div>
                <h3>Edit Produk</h3>
                <p>Ubah informasi produk lalu simpan perubahan.</p>
            </div>

            <button
                type="button"
                class="modal-close"
                title="Tutup"
                onclick="tutupModalEdit()"
            >
                <i class="bi bi-x-lg"></i>
            </button>

        </div>

        <form method="POST" enctype="multipart/form-data">

            <div class="modal-body">

                <input
                    type="hidden"
                    name="product_id"
                    id="edit_id"
                    value="<?= htmlspecialchars($_POST['product_id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                >

                <div class="form-row">

                    <div class="form-group">
                        <label for="edit_nama">Nama Produk *</label>
                        <input
                            type="text"
                            id="edit_nama"
                            name="name"
                            maxlength="150"
                            required
                            value="<?= htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="edit_kategori">Kategori *</label>
                        <select id="edit_kategori" name="category_id" required>

                            <option value="">-- Pilih Kategori --</option>

                            <?php foreach ($daftar_kategori as $kategori): ?>

                                <option
                                    value="<?= (int)$kategori['category_id']; ?>"
                                    <?= ((int)($_POST['category_id'] ?? 0) === (int)$kategori['category_id']) ? 'selected' : ''; ?>
                                >
                                    <?= htmlspecialchars($kategori['name']); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

                <div class="form-row">

                    <div class="form-group">
                        <label for="edit_harga">Harga *</label>
                        <input
                            type="number"
                            id="edit_harga"
                            name="price"
                            min="0"
                            step="0.01"
                            required
                            value="<?= htmlspecialchars($_POST['price'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="edit_satuan">Satuan *</label>
                        <input
                            type="text"
                            id="edit_satuan"
                            name="unit"
                            maxlength="30"
                            required
                            value="<?= htmlspecialchars($_POST['unit'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        >
                    </div>

                </div>

                <div class="form-group">
                    <label for="edit_deskripsi">Deskripsi</label>
                    <textarea
                        id="edit_deskripsi"
                        name="description"
                        placeholder="Masukkan deskripsi produk..."
                    ><?= htmlspecialchars($_POST['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="edit_gambar">Gambar Produk</label>
                    <input
                        type="text"
                        id="edit_gambar"
                        name="image"
                        placeholder="Contoh: beras.jpg atau URL gambar"
                        value="<?= htmlspecialchars($_POST['image'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                    >
                    <div class="form-hint">
                        Isi dengan nama file di folder pembeli/images atau alamat URL gambar.
                    </div>

                    <div class="image-preview-box">

                        <img
                            id="edit_preview"
                            class="image-preview"
                            alt="Pratinjau gambar produk"
                            style="display: none;"
                        >

                        <div>
                            <label for="edit_file" style="margin-bottom: 5px;">
                                Atau unggah gambar baru
                            </label>
                            <input
                                type="file"
                                id="edit_file"
                                name="gambar_baru"
                                accept="image/jpeg,image/png,image/webp,image/avif"
                                onchange="previewGambar(this)"
                            >
                            <div class="form-hint">Maksimal 2 MB (JPG, PNG, WEBP, AVIF).</div>
                        </div>

                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_status">Status Produk</label>
                    <select id="edit_status" name="is_active">

                        <option
                            value="1"
                            <?= ((int)($_POST['is_active'] ?? 1) === 1) ? 'selected' : ''; ?>
                        >
                            Aktif
                        </option>

                        <option
                            value="0"
                            <?= ((int)($_POST['is_active'] ?? 1) === 0) ? 'selected' : ''; ?>
                        >
                            Nonaktif
                        </option>

                    </select>
                </div>

            </div>

            <div class="modal-footer">

                <button
                    type="button"
                    class="btn-reset"
                    onclick="resetFormEdit()"
                >
                    <i class="bi bi-arrow-clockwise"></i>
                    Reset
                </button>

                <button
                    type="button"
                    class="btn-secondary"
                    onclick="tutupModalEdit()"
                >
                    Batal
                </button>

                <button
                    type="submit"
                    name="edit"
                    class="btn-primary"
                >
                    <i class="bi bi-check2-circle"></i>
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

</div>

<!-- =====================================
     JAVASCRIPT PENCARIAN
===================================== -->

<script>

function cariProduk() {

    const input = document
        .getElementById('searchProduk')
        .value
        .toLowerCase()
        .trim();

    const rows = document.querySelectorAll(
        '#tabelProduk .product-row'
    );

    let jumlahTampil = 0;

    rows.forEach(function(row) {

        const nama = row.cells[1].textContent.toLowerCase();
        const kategori = row.cells[2].textContent.toLowerCase();

        const cocok =
            nama.includes(input) ||
            kategori.includes(input);

        row.style.display = cocok ? '' : 'none';

        if (cocok) {
            jumlahTampil++;
        }

    });

    document.getElementById('jumlahTampil').textContent =
        jumlahTampil;

    document.getElementById('hasilKosong').style.display =
        rows.length > 0 && jumlahTampil === 0 ? '' : 'none';
}

function resetCariProduk() {

    document.getElementById('searchProduk').value = '';

    cariProduk();

}

function konfirmasiHapus(form) {

    const baris = form.closest('tr');

    const nama = baris
        ? baris.cells[1].textContent.trim()
        : 'produk ini';

    return confirm(
        'Yakin ingin menghapus "' + nama + '"?\n\n'
        + 'Data stok, ulasan, dan data terkait lainnya akan ikut terhapus. '
        + 'Tindakan ini tidak dapat dibatalkan.'
    );
}

// =====================================
// MODAL EDIT PRODUK
// =====================================

let dataEditProdukAsli = null;

function bukaModalEdit() {
    document.getElementById('modalEdit').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    aturPreviewDariInput();
}

function tutupModalEdit() {
    document.getElementById('modalEdit').style.display = 'none';
    document.body.style.overflow = '';
}

function aturPreviewDariInput() {

    const namaGambar = document
        .getElementById('edit_gambar')
        .value
        .trim();

    const preview = document.getElementById('edit_preview');

    if (namaGambar === '') {
        preview.removeAttribute('src');
        preview.style.display = 'none';
        return;
    }

    preview.src = /^https?:\/\//i.test(namaGambar)
        ? namaGambar
        : '../pembeli/images/' + namaGambar.replace(/^images\//, '');

    preview.style.display = 'block';
}

function editProduk(button) {

    const data = button.dataset;

    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_nama').value = data.name;
    document.getElementById('edit_kategori').value = data.category;
    document.getElementById('edit_harga').value = data.price;
    document.getElementById('edit_satuan').value = data.unit;
    document.getElementById('edit_deskripsi').value = data.description;
    document.getElementById('edit_gambar').value = data.image;
    document.getElementById('edit_status').value = data.active;
    document.getElementById('edit_file').value = '';

    dataEditProdukAsli = Object.assign({}, data);

    bukaModalEdit();

    document.getElementById('edit_nama').focus();
}

function resetFormEdit() {

    const data = dataEditProdukAsli || {};

    document.getElementById('edit_id').value = data.id || '';
    document.getElementById('edit_nama').value = data.name || '';
    document.getElementById('edit_kategori').value = data.category || '';
    document.getElementById('edit_harga').value = data.price || '';
    document.getElementById('edit_satuan').value = data.unit || '';
    document.getElementById('edit_deskripsi').value = data.description || '';
    document.getElementById('edit_gambar').value = data.image || '';
    document.getElementById('edit_status').value = data.active || '1';
    document.getElementById('edit_file').value = '';

    aturPreviewDariInput();

    document.getElementById('edit_nama').focus();
}

function previewGambar(input) {

    if (!input.files || !input.files[0]) {
        return;
    }

    const reader = new FileReader();

    reader.onload = function(event) {

        const preview = document.getElementById('edit_preview');

        preview.src = event.target.result;
        preview.style.display = 'block';
    };

    reader.readAsDataURL(input.files[0]);
}

document.addEventListener('keydown', function(event) {

    if (event.key === 'Escape') {
        tutupModalEdit();
    }
});

<?php if ($error_edit !== ''): ?>

    bukaModalEdit();

<?php endif; ?>

</script>

<script src="sidebar_state.js"></script>

</body>
</html>