<?php
session_start();

// ==========================================
// CEK LOGIN ADMIN
// ==========================================
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include "koneksi.php";

mysqli_set_charset($conn, "utf8mb4");

// ==========================================
// FUNGSI BANTUAN
// ==========================================
function aman($text)
{
    return htmlspecialchars(
        (string) ($text ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function rupiah($angka)
{
    return 'Rp ' . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
}

function namaBulan($bulan)
{
    $daftar = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];

    return $daftar[(int) $bulan] ?? '';
}

function formatTanggal($tanggal)
{
    $waktu = strtotime((string) $tanggal);

    return $waktu ? date('d/m/Y', $waktu) : '-';
}

function alihkanKe($menu, $bulan, $tahun, $status)
{
    header(
        "Location: laporan_keuangan.php?menu=" . urlencode($menu)
        . "&bulan=" . (int) $bulan
        . "&tahun=" . (int) $tahun
        . "&status=" . urlencode($status)
    );
    exit;
}

// ==========================================
// DAFTAR SUBMENU
// ==========================================
$daftarMenu = [
    'pemasukan' => [
        'Pemasukan',
        'bi bi-arrow-down-left-circle',
        'Catat dan lihat seluruh pemasukan pada periode yang dipilih.'
    ],
    'pengeluaran' => [
        'Pengeluaran',
        'bi bi-arrow-up-right-circle',
        'Catat dan lihat seluruh pengeluaran pada periode yang dipilih.'
    ],
    'jurnal' => [
        'Jurnal Umum',
        'bi bi-journal-text',
        'Rincian seluruh transaksi dalam satu jurnal periode ini.'
    ],
    'laba_rugi' => [
        'Laporan Laba Rugi',
        'bi bi-graph-up-arrow',
        'Ringkasan pendapatan, beban, dan hasil usaha periode ini.'
    ],
    'arus_kas' => [
        'Laporan Arus Kas',
        'bi bi-cash-stack',
        'Pergerakan kas dan saldo berjalan selama periode ini.'
    ]
];

$menu = $_GET['menu'] ?? 'pemasukan';

if (!isset($daftarMenu[$menu])) {
    $menu = 'pemasukan';
}

// ==========================================
// FILTER BULAN DAN TAHUN
// ==========================================
$bulan = (int) ($_GET['bulan'] ?? date('n'));

if ($bulan < 1 || $bulan > 12) {
    $bulan = (int) date('n');
}

$tahun = (int) ($_GET['tahun'] ?? date('Y'));

if ($tahun < 2000 || $tahun > 2100) {
    $tahun = (int) date('Y');
}

$tanggalAwal = sprintf('%04d-%02d-01', $tahun, $bulan);
$tanggalAkhir = date('Y-m-t', strtotime($tanggalAwal));

$periodeTampil = namaBulan($bulan) . ' ' . $tahun;

// ==========================================
// NOTIFIKASI
// ==========================================
$pesan = '';
$tipePesan = '';

$status = $_GET['status'] ?? '';

if ($status === 'simpan') {
    $pesan = 'Transaksi berhasil disimpan.';
    $tipePesan = 'success';
} elseif ($status === 'update') {
    $pesan = 'Transaksi berhasil diperbarui.';
    $tipePesan = 'success';
} elseif ($status === 'hapus') {
    $pesan = 'Transaksi berhasil dihapus.';
    $tipePesan = 'success';
}

// ==========================================
// SIMPAN / UBAH TRANSAKSI MANUAL
// ==========================================
$modalError = false;
$jenisForm = 'income';

if (isset($_POST['simpan_transaksi'])) {

    $postMenu = $_POST['menu'] ?? $menu;

    if (!isset($daftarMenu[$postMenu])) {
        $postMenu = 'pemasukan';
    }

    $postBulan = (int) ($_POST['bulan'] ?? $bulan);

    if ($postBulan < 1 || $postBulan > 12) {
        $postBulan = $bulan;
    }

    $postTahun = (int) ($_POST['tahun'] ?? $tahun);

    if ($postTahun < 2000 || $postTahun > 2100) {
        $postTahun = $tahun;
    }

    $idTransaksi = (int) ($_POST['id_transaksi'] ?? 0);
    $jenisForm = $_POST['jenis'] ?? 'income';

    if (!in_array($jenisForm, ['income', 'expense'], true)) {
        $jenisForm = 'income';
    }

    $kategori = trim($_POST['kategori'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');
    $tanggal = trim($_POST['tanggal'] ?? $tanggalAwal);
    $jumlah = trim($_POST['jumlah'] ?? '');

    if (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) ||
        $kategori === '' ||
        !is_numeric($jumlah) ||
        (float) $jumlah <= 0
    ) {

        $pesan = 'Data transaksi tidak valid. Periksa kembali tanggal, kategori, dan jumlah.';
        $tipePesan = 'error';
        $modalError = true;

    } else {

        if ($idTransaksi > 0) {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE financial_transactions
                 SET type = ?,
                     category = ?,
                     description = ?,
                     amount = ?,
                     transaction_date = ?
                 WHERE transaction_id = ?
                   AND reference_type IS NULL"
            );

            if ($stmt) {

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssdsi",
                    $jenisForm,
                    $kategori,
                    $keterangan,
                    $jumlah,
                    $tanggal,
                    $idTransaksi
                );

                $berhasil = mysqli_stmt_execute($stmt);

                mysqli_stmt_close($stmt);

                if ($berhasil) {
                    alihkanKe($postMenu, $postBulan, $postTahun, 'update');
                }
            }

            $pesan = 'Transaksi gagal diperbarui.';
            $tipePesan = 'error';
            $modalError = true;

        } else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO financial_transactions
                    (type, category, description, amount, transaction_date)
                 VALUES (?, ?, ?, ?, ?)"
            );

            if ($stmt) {

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssds",
                    $jenisForm,
                    $kategori,
                    $keterangan,
                    $jumlah,
                    $tanggal
                );

                $berhasil = mysqli_stmt_execute($stmt);

                mysqli_stmt_close($stmt);

                if ($berhasil) {
                    alihkanKe($postMenu, $postBulan, $postTahun, 'simpan');
                }
            }

            $pesan = 'Transaksi gagal disimpan.';
            $tipePesan = 'error';
            $modalError = true;
        }
    }
}

// ==========================================
// HAPUS TRANSAKSI MANUAL
// ==========================================
if (isset($_POST['hapus_transaksi'])) {

    $postMenu = $_POST['menu'] ?? $menu;

    if (!isset($daftarMenu[$postMenu])) {
        $postMenu = 'pemasukan';
    }

    $postBulan = (int) ($_POST['bulan'] ?? $bulan);

    if ($postBulan < 1 || $postBulan > 12) {
        $postBulan = $bulan;
    }

    $postTahun = (int) ($_POST['tahun'] ?? $tahun);

    if ($postTahun < 2000 || $postTahun > 2100) {
        $postTahun = $tahun;
    }

    $idTransaksi = (int) ($_POST['id_transaksi'] ?? 0);

    if ($idTransaksi > 0) {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM financial_transactions
             WHERE transaction_id = ?
               AND reference_type IS NULL"
        );

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, "i", $idTransaksi);
            $berhasil = mysqli_stmt_execute($stmt);

            mysqli_stmt_close($stmt);

            if ($berhasil) {
                alihkanKe($postMenu, $postBulan, $postTahun, 'hapus');
            }
        }
    }

    $pesan = 'Transaksi gagal dihapus.';
    $tipePesan = 'error';
}

// ==========================================
// SUMBER DATA TUNGGAL (ANTI DOBEL PENCATATAN)
// ==========================================
// Pemasukan otomatis diambil dari pesanan lunas (satu baris per order).
// Pengeluaran otomatis diambil dari refund yang sudah selesai.
// Transaksi manual diambil dari financial_transactions.
// Ketiganya digabung sekali di sini agar semua submenu memakai data yang sama.

function ambilSemuaTransaksi($conn)
{
    $sql = "
        SELECT
            CONCAT('M', ft.transaction_id) AS id,
            'manual' AS sumber,
            ft.type AS jenis,
            DATE(ft.transaction_date) AS tanggal,
            ft.category AS kategori,
            COALESCE(NULLIF(ft.description, ''), 'Transaksi manual') AS keterangan,
            ft.amount AS jumlah,
            COALESCE(ft.reference_type, 'Manual') AS referensi
        FROM financial_transactions ft

        UNION ALL

        SELECT
            CONCAT('O', o.order_id) AS id,
            'otomatis' AS sumber,
            'income' AS jenis,
            DATE(COALESCE(pm.paid_at, o.updated_at, o.ordered_at)) AS tanggal,
            'Penjualan Produk' AS kategori,
            CONCAT(
                'Pesanan ', o.order_code, ' - ',
                COALESCE(u.name, 'Pelanggan')
            ) AS keterangan,
            COALESCE(pm.amount, o.total_amount) AS jumlah,
            o.order_code AS referensi
        FROM orders o
        LEFT JOIN payments pm
            ON pm.order_id = o.order_id
        LEFT JOIN users u
            ON u.user_id = o.user_id
        WHERE o.payment_status = 'paid'
          AND (pm.payment_id IS NULL OR pm.status = 'paid')

        UNION ALL

        SELECT
            CONCAT('R', r.return_id) AS id,
            'otomatis' AS sumber,
            'expense' AS jenis,
            DATE(COALESCE(r.refunded_at, r.completed_at, r.updated_at)) AS tanggal,
            'Refund Pesanan' AS kategori,
            CONCAT(
                'Refund ', o.order_code, ' - ',
                COALESCE(u.name, 'Pelanggan')
            ) AS keterangan,
            r.refund_amount AS jumlah,
            o.order_code AS referensi
        FROM returns r
        INNER JOIN orders o
            ON o.order_id = r.order_id
        LEFT JOIN users u
            ON u.user_id = r.user_id
        WHERE r.status = 'completed'
          AND r.refund_amount > 0

        ORDER BY tanggal ASC, id ASC
    ";

    $hasil = mysqli_query($conn, $sql);
    $daftar = [];

    if (!$hasil) {
        return $daftar;
    }

    while ($baris = mysqli_fetch_assoc($hasil)) {
        $baris['jumlah'] = (float) $baris['jumlah'];
        $baris['tanggal'] = date('Y-m-d', strtotime($baris['tanggal']));
        $daftar[] = $baris;
    }

    return $daftar;
}

function ringkasanKategori($transaksi, $jenis)
{
    $ringkasan = [];

    foreach ($transaksi as $item) {

        if ($item['jenis'] !== $jenis) {
            continue;
        }

        $kategori = $item['kategori'];

        if (!isset($ringkasan[$kategori])) {
            $ringkasan[$kategori] = [
                'kategori' => $kategori,
                'jumlah_transaksi' => 0,
                'total' => 0.0
            ];
        }

        $ringkasan[$kategori]['jumlah_transaksi']++;
        $ringkasan[$kategori]['total'] += $item['jumlah'];
    }

    usort($ringkasan, function ($a, $b) {
        return $b['total'] <=> $a['total'];
    });

    return $ringkasan;
}

$semuaTransaksi = ambilSemuaTransaksi($conn);

$transaksiPeriode = [];
$saldoAwal = 0.0;

foreach ($semuaTransaksi as $item) {

    $nilai = $item['jenis'] === 'income'
        ? $item['jumlah']
        : -$item['jumlah'];

    if ($item['tanggal'] < $tanggalAwal) {
        $saldoAwal += $nilai;
    }

    if (
        $item['tanggal'] >= $tanggalAwal &&
        $item['tanggal'] <= $tanggalAkhir
    ) {
        $transaksiPeriode[] = $item;
    }
}

$totalPemasukan = 0.0;
$totalPengeluaran = 0.0;

foreach ($transaksiPeriode as $item) {
    if ($item['jenis'] === 'income') {
        $totalPemasukan += $item['jumlah'];
    } else {
        $totalPengeluaran += $item['jumlah'];
    }
}

$saldoPeriode = $totalPemasukan - $totalPengeluaran;
$saldoAkhir = $saldoAwal + $saldoPeriode;

$jumlahTransaksi = count($transaksiPeriode);
$jumlahManual = 0;

foreach ($transaksiPeriode as $item) {
    if ($item['sumber'] === 'manual') {
        $jumlahManual++;
    }
}

$tahunPertama = min($tahun, (int) date('Y')) - 5;
$tahunTerakhir = max($tahun, (int) date('Y')) + 2;

$tanggalCetak = date('d/m/Y H:i');
?>
<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Laporan Keuangan | Ica Barokah</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    rel="stylesheet"
>

<style>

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
    --green: #16804b;
    --red: #ba4343;
}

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

/* SIDEBAR */

.sidebar {
    width: 255px;
    height: 100vh;
    background: var(--navy-dark);
    color: white;
    position: fixed;
    top: 0;
    left: 0;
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
    transition: 0.2s;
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

.sidebar-submenu {
    margin: -2px 0 12px 18px;
    padding-left: 14px;
    border-left: 1px solid rgba(255,255,255,0.13);
}

.sidebar-submenu a {
    padding: 8px 12px;
    margin-bottom: 2px;
    font-size: 12px;
    color: #8f9db1;
}

.sidebar-submenu a.active {
    background: rgba(200,164,77,0.16);
    color: #e3bf6a;
    font-weight: 700;
}

/* MAIN */

.main {
    margin-left: 255px;
    min-height: 100vh;
}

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

.content {
    padding: 32px 35px;
    max-width: 1800px;
    margin: auto;
}

/* HEADER */

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 24px;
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

.period-badge {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    background: var(--gold-light);
    color: #92742f;
    border-radius: 9px;
    padding: 12px 15px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.period-badge i {
    font-size: 15px;
}

/* ALERT */

.alert {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 17px;
    border-radius: 9px;
    margin-bottom: 22px;
    font-size: 13px;
}

.alert i {
    font-size: 18px;
}

.alert-success {
    background: #e8f7ee;
    border: 1px solid #ccebd8;
    color: #157347;
}

.alert-error {
    background: #fceced;
    border: 1px solid #f6cdd1;
    color: #ba4343;
}

/* TAB SUBMENU */

.tabs {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 8px;
    margin-bottom: 24px;
}

.tabs a {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 11px 15px;
    border-radius: 9px;
    color: #627087;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    transition: 0.2s;
}

.tabs a i {
    font-size: 16px;
}

.tabs a:hover {
    background: #f5f7fa;
    color: var(--navy);
}

.tabs a.active {
    background: var(--navy);
    color: white;
}

/* BOX */

.box {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
    margin-bottom: 25px;
}

.box-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 22px;
}

.box-heading-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.box-heading-left i {
    color: var(--gold);
    font-size: 19px;
}

.box-heading h3 {
    font-size: 16px;
    font-weight: 700;
    color: var(--navy);
}

.box-heading p {
    font-size: 12px;
    color: var(--muted);
    margin-top: 5px;
}

/* FILTER */

.filter-form {
    display: flex;
    align-items: flex-end;
    gap: 15px;
    flex-wrap: wrap;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 9px;
}

.form-group label {
    color: #344054;
    font-size: 12px;
    font-weight: 700;
}

.form-group select,
.form-group input,
.form-group textarea {
    min-height: 44px;
    border: 1px solid #dfe6ed;
    border-radius: 8px;
    padding: 10px 13px;
    font-size: 12px;
    color: var(--text);
    background: white;
    outline: none;
}

.form-group select:focus,
.form-group input:focus,
.form-group textarea:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(200,164,77,0.1);
}

.form-group select {
    min-width: 170px;
}

.filter-actions,
.actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

/* BUTTON */

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: none;
    border-radius: 8px;
    padding: 12px 16px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: 0.2s;
    white-space: nowrap;
    min-height: 44px;
}

.btn i {
    font-size: 15px;
}

.btn-gold {
    background: var(--gold);
    color: var(--navy-dark);
}

.btn-gold:hover {
    background: #b99540;
}

.btn-navy {
    background: var(--navy);
    color: white;
}

.btn-navy:hover {
    background: #233e60;
}

.btn-light {
    background: white;
    border: 1px solid #dfe6ed;
    color: #52637a;
}

.btn-light:hover {
    background: #f0f3f7;
}

.btn-danger {
    background: #fceced;
    color: #ba4343;
}

.btn-danger:hover {
    background: #f8d6d9;
}

.btn-small {
    min-height: 0;
    padding: 8px 10px;
    font-size: 11px;
}

/* STATISTIK */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 23px;
    box-shadow: 0 4px 15px rgba(15,30,50,0.025);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    min-width: 0;
}

.stat-card p {
    color: var(--muted);
    font-size: 12px;
    font-weight: 500;
    margin-bottom: 9px;
}

.stat-card h2 {
    color: var(--navy);
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -0.5px;
}

.stat-card h2.income {
    color: var(--green);
}

.stat-card h2.expense {
    color: var(--red);
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    background: #e8f7ee;
    color: var(--green);
    font-size: 21px;
}

.stat-icon.expense {
    background: #fceced;
    color: var(--red);
}

.stat-icon.saldo {
    background: var(--gold-light);
    color: #a78432;
}

/* TABEL */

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
    padding: 14px 13px;
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

td {
    padding: 14px 13px;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
    color: #344054;
    vertical-align: middle;
}

tbody tr:hover {
    background: #fafbfc;
}

.text-right {
    text-align: right;
}

.text-center {
    text-align: center;
}

.amount {
    font-weight: 700;
    white-space: nowrap;
}

.amount.income {
    color: var(--green);
}

.amount.expense {
    color: var(--red);
}

.total-row th,
.total-row td {
    background: #f7f9fc;
    font-weight: 800;
    color: var(--navy);
    border-top: 2px solid var(--border);
}

.badge {
    display: inline-flex;
    align-items: center;
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.badge-manual {
    background: #eef2ff;
    color: #4338ca;
}

.badge-auto {
    background: var(--gold-light);
    color: #92742f;
}

.category-badge {
    display: inline-block;
    background: #f2f5f9;
    color: #475467;
    border-radius: 6px;
    padding: 6px 10px;
    font-size: 11px;
    font-weight: 600;
}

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

.muted {
    color: var(--muted);
}

.note {
    margin-top: 16px;
    color: var(--muted);
    font-size: 11px;
    line-height: 1.7;
}

/* LABA RUGI */

.laba-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
}

.laba-item {
    padding: 15px;
    border: 1px solid var(--border);
    border-radius: 10px;
    margin-bottom: 25px;
}

.laba-item h4 {
    font-size: 13px;
    color: var(--navy);
    margin-bottom: 14px;
}

.laba-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 2px solid var(--border);
    padding-top: 14px;
    font-weight: 800;
    color: var(--navy);
    font-size: 13px;
}

.laba-akhir {
    margin-top: 22px;
    background: var(--gold-light);
    border-radius: 10px;
    padding: 20px 22px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.laba-akhir span {
    font-size: 13px;
    font-weight: 700;
    color: #7d6428;
}

.laba-akhir strong {
    font-size: 22px;
    color: var(--navy);
}

.laba-akhir strong.rugi {
    color: var(--red);
}

/* MODAL */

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
    max-width: 620px;
    max-height: 90vh;
    border-radius: 14px;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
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
}

.modal-close {
    background: none;
    border: none;
    color: var(--muted);
    font-size: 20px;
    cursor: pointer;
}

.modal-body {
    padding: 22px 25px;
    overflow-y: auto;
}

.modal-body .form-group {
    margin-bottom: 16px;
}

.modal-body label {
    display: block;
    margin-bottom: 8px;
    font-size: 12px;
    font-weight: 700;
    color: #344054;
}

.modal-body input,
.modal-body select,
.modal-body textarea {
    width: 100%;
}

.modal-body textarea {
    min-height: 85px;
    resize: vertical;
}

.modal-footer {
    padding: 16px 25px;
    border-top: 1px solid var(--border);
    background: #fafbfc;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.modal-form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

/* RESPONSIVE */

@media (max-width: 1100px) {
    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .laba-grid {
        grid-template-columns: 1fr;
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
    .menu span,
    .sidebar-submenu {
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

    .topbar,
    .content {
        padding-left: 18px;
        padding-right: 18px;
    }

    .page-header {
        flex-direction: column;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .modal-form-row {
        grid-template-columns: 1fr;
    }
}

/* PRINT */

@media print {
    .sidebar,
    .main .topbar,
    .tabs,
    .filter-box,
    .no-print,
    .modal-overlay {
        display: none !important;
    }

    .main {
        margin-left: 0;
    }

    .content {
        padding: 0;
        max-width: none;
    }

    .box {
        border: none;
        box-shadow: none;
        padding: 0;
    }

    body {
        background: white;
    }
}

</style>

</head>

<body>

<!-- SIDEBAR -->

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

        <a href="produk.php">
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

        <a href="laporan_keuangan.php" class="active">
            <i class="bi bi-cash-coin"></i>
            <span>Laporan Keuangan</span>
        </a>

        <div class="sidebar-submenu">

            <?php foreach ($daftarMenu as $kunci => $info): ?>

                <a
                    href="laporan_keuangan.php?menu=<?= urlencode($kunci); ?>&bulan=<?= $bulan; ?>&tahun=<?= $tahun; ?>"
                    class="<?= $menu === $kunci ? 'active' : ''; ?>"
                >
                    <?= aman($info[0]); ?>
                </a>

            <?php endforeach; ?>

        </div>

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

<!-- MAIN -->

<div class="main">

    <header class="topbar">

        <div class="topbar-left">
            <h3>Laporan Keuangan</h3>
            <p>Pencatatan &amp; Pelaporan Keuangan</p>
        </div>

        <div class="admin-info">

            <div class="avatar">A</div>

            <div>
                <div class="admin-name">Administrator</div>
                <div class="admin-role">Pengelola Toko</div>
            </div>

        </div>

    </header>

    <main class="content">

        <section class="page-header">

            <div>
                <h1><?= aman($daftarMenu[$menu][0]); ?></h1>
                <p><?= aman($daftarMenu[$menu][2]); ?></p>
            </div>

            <div class="period-badge no-print">
                <i class="bi bi-calendar3"></i>
                <?= aman($periodeTampil); ?>
            </div>

        </section>

        <?php if ($pesan !== ''): ?>

            <div class="alert <?= $tipePesan === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <i class="bi bi-<?= $tipePesan === 'success' ? 'check-circle-fill' : 'exclamation-circle-fill'; ?>"></i>
                <span><?= aman($pesan); ?></span>
            </div>

        <?php endif; ?>

        <!-- SUBMENU -->

        <nav class="tabs no-print">

            <?php foreach ($daftarMenu as $kunci => $info): ?>

                <a
                    href="laporan_keuangan.php?menu=<?= urlencode($kunci); ?>&bulan=<?= $bulan; ?>&tahun=<?= $tahun; ?>"
                    class="<?= $menu === $kunci ? 'active' : ''; ?>"
                >
                    <i class="<?= aman($info[1]); ?>"></i>
                    <?= aman($info[0]); ?>
                </a>

            <?php endforeach; ?>

        </nav>

        <!-- FILTER -->

        <section class="box filter-box no-print">

            <div class="box-heading">

                <div class="box-heading-left">
                    <i class="bi bi-funnel"></i>
                    <h3>Filter Periode</h3>
                </div>

            </div>

            <form method="GET" class="filter-form">

                <input type="hidden" name="menu" value="<?= aman($menu); ?>">

                <div class="form-group">

                    <label for="bulan">Bulan</label>

                    <select id="bulan" name="bulan" required>

                        <?php for ($b = 1; $b <= 12; $b++): ?>

                            <option
                                value="<?= $b; ?>"
                                <?= $bulan === $b ? 'selected' : ''; ?>
                            >
                                <?= aman(namaBulan($b)); ?>
                            </option>

                        <?php endfor; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="tahun">Tahun</label>

                    <select id="tahun" name="tahun" required>

                        <?php for ($y = $tahunPertama; $y <= $tahunTerakhir; $y++): ?>

                            <option
                                value="<?= $y; ?>"
                                <?= $tahun === $y ? 'selected' : ''; ?>
                            >
                                <?= $y; ?>
                            </option>

                        <?php endfor; ?>

                    </select>

                </div>

                <div class="filter-actions">

                    <button type="submit" class="btn btn-gold">
                        <i class="bi bi-funnel"></i>
                        Tampilkan
                    </button>

                    <a
                        href="laporan_keuangan.php?menu=<?= urlencode($menu); ?>"
                        class="btn btn-light"
                    >
                        <i class="bi bi-arrow-clockwise"></i>
                        Reset
                    </a>

                    <button
                        type="button"
                        onclick="window.print()"
                        class="btn btn-navy"
                    >

                        <i class="bi bi-printer"></i>

                        Cetak Laporan

                    </button>

                </div>

            </form>

        </section>

        <!-- RINGKASAN -->

        <section class="stats-grid">

            <div class="stat-card">

                <div>
                    <p>Total Pemasukan <?= aman($periodeTampil); ?></p>
                    <h2 class="income"><?= rupiah($totalPemasukan); ?></h2>
                </div>

                <div class="stat-icon">
                    <i class="bi bi-arrow-down-left-circle"></i>
                </div>

            </div>

            <div class="stat-card">

                <div>
                    <p>Total Pengeluaran <?= aman($periodeTampil); ?></p>
                    <h2 class="expense"><?= rupiah($totalPengeluaran); ?></h2>
                </div>

                <div class="stat-icon expense">
                    <i class="bi bi-arrow-up-right-circle"></i>
                </div>

            </div>

            <div class="stat-card">

                <div>
                    <p><?= $saldoPeriode >= 0 ? 'Laba / Saldo' : 'Rugi' ?> Periode Ini</p>
                    <h2 class="<?= $saldoPeriode >= 0 ? 'income' : 'expense'; ?>">
                        <?= rupiah(abs($saldoPeriode)); ?>
                    </h2>
                </div>

                <div class="stat-icon saldo">
                    <i class="bi bi-wallet2"></i>
                </div>

            </div>

        </section>

        <?php if ($menu === 'pemasukan' || $menu === 'pengeluaran'): ?>

            <?php
            $jenisTampil = $menu === 'pemasukan' ? 'income' : 'expense';
            $barisTampil = [];

            foreach ($transaksiPeriode as $item) {
                if ($item['jenis'] === $jenisTampil) {
                    $barisTampil[] = $item;
                }
            }

            $barisTampil = array_reverse($barisTampil);
            $totalTampil = $jenisTampil === 'income'
                ? $totalPemasukan
                : $totalPengeluaran;
            ?>

            <section class="box">

                <div class="box-heading">

                    <div class="box-heading-left">
                        <i class="bi bi-<?= $jenisTampil === 'income' ? 'arrow-down-left-circle' : 'arrow-up-right-circle'; ?>"></i>
                        <div>
                            <h3>
                                Daftar
                                <?= $jenisTampil === 'income' ? 'Pemasukan' : 'Pengeluaran'; ?>
                            </h3>
                            <p>
                                <?= count($barisTampil); ?> transaksi pada
                                <?= aman($periodeTampil); ?>
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="btn btn-gold no-print"
                        onclick="bukaModal('<?= $jenisTampil; ?>')"
                    >
                        <i class="bi bi-plus-lg"></i>
                        Tambah
                        <?= $jenisTampil === 'income' ? 'Pemasukan' : 'Pengeluaran'; ?>
                    </button>

                </div>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Kategori</th>
                                <th>Keterangan</th>
                                <th>Sumber</th>
                                <th>Referensi</th>
                                <th class="text-right">Jumlah</th>
                                <th class="text-center no-print">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($barisTampil) === 0): ?>

                                <tr>
                                    <td colspan="7" class="empty">
                                        <i class="bi bi-inbox"></i>
                                        Belum ada transaksi pada periode ini.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($barisTampil as $item): ?>

                                    <tr>

                                        <td><?= formatTanggal($item['tanggal']); ?></td>

                                        <td>
                                            <span class="category-badge">
                                                <?= aman($item['kategori']); ?>
                                            </span>
                                        </td>

                                        <td><?= aman($item['keterangan']); ?></td>

                                        <td>
                                            <span class="badge <?= $item['sumber'] === 'manual' ? 'badge-manual' : 'badge-auto'; ?>">
                                                <?= $item['sumber'] === 'manual' ? 'Manual' : 'Otomatis'; ?>
                                            </span>
                                        </td>

                                        <td><?= aman($item['referensi']); ?></td>

                                        <td class="text-right amount <?= $jenisTampil === 'income' ? 'income' : 'expense'; ?>">
                                            <?= $jenisTampil === 'income' ? '+' : '-'; ?>
                                            <?= rupiah($item['jumlah']); ?>
                                        </td>

                                        <td class="text-center no-print">

                                            <?php if ($item['sumber'] === 'manual'): ?>

                                                <div class="actions" style="justify-content:center;">

                                                    <button
                                                        type="button"
                                                        class="btn btn-light btn-small"
                                                        onclick="editTransaksi(this)"
                                                        data-id="<?= (int) substr($item['id'], 1); ?>"
                                                        data-jenis="<?= aman($item['jenis']); ?>"
                                                        data-kategori="<?= aman($item['kategori']); ?>"
                                                        data-keterangan="<?= aman($item['keterangan']); ?>"
                                                        data-tanggal="<?= aman($item['tanggal']); ?>"
                                                        data-jumlah="<?= aman($item['jumlah']); ?>"
                                                    >
                                                        <i class="bi bi-pencil-square"></i>
                                                        Ubah
                                                    </button>

                                                    <form
                                                        method="POST"
                                                        onsubmit="return confirm('Hapus transaksi ini?');"
                                                    >
                                                        <input type="hidden" name="menu" value="<?= aman($menu); ?>">
                                                        <input type="hidden" name="bulan" value="<?= $bulan; ?>">
                                                        <input type="hidden" name="tahun" value="<?= $tahun; ?>">
                                                        <input type="hidden" name="id_transaksi" value="<?= (int) substr($item['id'], 1); ?>">
                                                        <input type="hidden" name="hapus_transaksi" value="1">
                                                        <button type="submit" class="btn btn-danger btn-small">
                                                            <i class="bi bi-trash3"></i>
                                                            Hapus
                                                        </button>
                                                    </form>

                                                </div>

                                            <?php else: ?>

                                                <span class="muted">-</span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                        <tfoot>
                            <tr class="total-row">
                                <th colspan="5">
                                    Total
                                    <?= $jenisTampil === 'income' ? 'Pemasukan' : 'Pengeluaran'; ?>
                                </th>
                                <th class="text-right">
                                    <?= rupiah($totalTampil); ?>
                                </th>
                                <th class="no-print"></th>
                            </tr>
                        </tfoot>

                    </table>

                </div>

                <p class="note">
                    Transaksi berlabel <strong>Otomatis</strong> berasal dari pesanan lunas
                    atau refund yang selesai dan tidak bisa diubah di sini agar tidak
                    terjadi pencatatan ganda.
                </p>

            </section>

        <?php elseif ($menu === 'jurnal'): ?>

            <?php $totalJurnal = $totalPemasukan + $totalPengeluaran; ?>

            <section class="box">

                <div class="box-heading">

                    <div class="box-heading-left">
                        <i class="bi bi-journal-text"></i>
                        <div>
                            <h3>Jurnal Umum</h3>
                            <p><?= $jumlahTransaksi; ?> transaksi pada <?= aman($periodeTampil); ?></p>
                        </div>
                    </div>

                </div>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>No. Bukti</th>
                                <th>Keterangan</th>
                                <th>Akun</th>
                                <th class="text-right">Debit</th>
                                <th class="text-right">Kredit</th>
                                <th>Sumber</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if ($jumlahTransaksi === 0): ?>

                                <tr>
                                    <td colspan="7" class="empty">
                                        <i class="bi bi-journal-x"></i>
                                        Belum ada jurnal pada periode ini.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach (array_reverse($transaksiPeriode) as $item): ?>

                                    <tr>

                                        <td><?= formatTanggal($item['tanggal']); ?></td>

                                        <td><?= aman($item['id']); ?></td>

                                        <td><?= aman($item['keterangan']); ?></td>

                                        <td>
                                            <?php if ($item['jenis'] === 'income'): ?>
                                                Kas / Pendapatan - <?= aman($item['kategori']); ?>
                                            <?php else: ?>
                                                Beban - <?= aman($item['kategori']); ?> / Kas
                                            <?php endif; ?>
                                        </td>

                                        <td class="text-right <?= $item['jenis'] === 'income' ? 'amount income' : 'muted'; ?>">
                                            <?= $item['jenis'] === 'income' ? rupiah($item['jumlah']) : '-'; ?>
                                        </td>

                                        <td class="text-right <?= $item['jenis'] === 'expense' ? 'amount expense' : 'muted'; ?>">
                                            <?= $item['jenis'] === 'expense' ? rupiah($item['jumlah']) : '-'; ?>
                                        </td>

                                        <td>
                                            <span class="badge <?= $item['sumber'] === 'manual' ? 'badge-manual' : 'badge-auto'; ?>">
                                                <?= $item['sumber'] === 'manual' ? 'Manual' : 'Otomatis'; ?>
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                        <tfoot>
                            <tr class="total-row">
                                <th colspan="4">Total Jurnal</th>
                                <th class="text-right"><?= rupiah($totalJurnal); ?></th>
                                <th class="text-right"><?= rupiah($totalJurnal); ?></th>
                                <th></th>
                            </tr>
                        </tfoot>

                    </table>

                </div>

                <p class="note">
                    Jurnal disajikan ringkas per transaksi: debit mencatat pemasukan,
                    kredit mencatat pengeluaran. Total debit dan kredit selalu seimbang
                    karena berasal dari sumber transaksi yang sama dengan submenu lain.
                </p>

            </section>

        <?php elseif ($menu === 'laba_rugi'): ?>

            <?php
            $pendapatan = ringkasanKategori($transaksiPeriode, 'income');
            $beban = ringkasanKategori($transaksiPeriode, 'expense');
            ?>

            <section class="box">

                <div class="box-heading">

                    <div class="box-heading-left">
                        <i class="bi bi-graph-up-arrow"></i>
                        <div>
                            <h3>Laporan Laba Rugi</h3>
                            <p>Periode <?= aman($periodeTampil); ?></p>
                        </div>
                    </div>

                </div>

                <div class="laba-grid">

                    <div class="laba-item">

                        <h4>Pendapatan</h4>

                        <?php if (count($pendapatan) === 0): ?>

                            <p class="muted">Tidak ada pendapatan pada periode ini.</p>

                        <?php else: ?>

                            <?php foreach ($pendapatan as $item): ?>

                                <div
                                    style="display:flex;justify-content:space-between;gap:15px;padding:9px 0;font-size:12px;"
                                >
                                    <span>
                                        <?= aman($item['kategori']); ?>
                                        <span class="muted">(<?= $item['jumlah_transaksi']; ?> transaksi)</span>
                                    </span>
                                    <strong class="amount income">
                                        <?= rupiah($item['total']); ?>
                                    </strong>
                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        <div class="laba-total">
                            <span>Total Pendapatan</span>
                            <span class="amount income"><?= rupiah($totalPemasukan); ?></span>
                        </div>

                    </div>

                    <div class="laba-item">

                        <h4>Beban</h4>

                        <?php if (count($beban) === 0): ?>

                            <p class="muted">Tidak ada beban pada periode ini.</p>

                        <?php else: ?>

                            <?php foreach ($beban as $item): ?>

                                <div
                                    style="display:flex;justify-content:space-between;gap:15px;padding:9px 0;font-size:12px;"
                                >
                                    <span>
                                        <?= aman($item['kategori']); ?>
                                        <span class="muted">(<?= $item['jumlah_transaksi']; ?> transaksi)</span>
                                    </span>
                                    <strong class="amount expense">
                                        <?= rupiah($item['total']); ?>
                                    </strong>
                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        <div class="laba-total">
                            <span>Total Beban</span>
                            <span class="amount expense"><?= rupiah($totalPengeluaran); ?></span>
                        </div>

                    </div>

                </div>

                <div class="laba-akhir">

                    <span>
                        <?= $saldoPeriode >= 0 ? 'Laba Bersih' : 'Rugi Bersih' ?>
                        <?= aman($periodeTampil); ?>
                    </span>

                    <strong class="<?= $saldoPeriode < 0 ? 'rugi' : ''; ?>">
                        <?= rupiah(abs($saldoPeriode)); ?>
                    </strong>

                </div>

                <p class="note">
                    Laba bersih = total pendapatan - total beban. Angka ini identik
                    dengan saldo yang ditampilkan pada submenu Pemasukan, Pengeluaran,
                    Jurnal Umum, dan Laporan Arus Kas.
                </p>

            </section>

        <?php else: ?>

            <?php $saldoBerjalan = $saldoAwal; ?>

            <section class="box">

                <div class="box-heading">

                    <div class="box-heading-left">
                        <i class="bi bi-cash-stack"></i>
                        <div>
                            <h3>Laporan Arus Kas</h3>
                            <p>Periode <?= aman($periodeTampil); ?></p>
                        </div>
                    </div>

                </div>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th class="text-right">Pemasukan</th>
                                <th class="text-right">Pengeluaran</th>
                                <th class="text-right">Saldo</th>
                            </tr>
                        </thead>

                        <tbody>

                            <tr>
                                <td><?= formatTanggal($tanggalAwal); ?></td>
                                <td><strong>Saldo Awal Periode</strong></td>
                                <td class="text-right muted">-</td>
                                <td class="text-right muted">-</td>
                                <td class="text-right amount"><?= rupiah($saldoAwal); ?></td>
                            </tr>

                            <?php if ($jumlahTransaksi === 0): ?>

                                <tr>
                                    <td colspan="5" class="empty">
                                        <i class="bi bi-cash-coin"></i>
                                        Tidak ada arus kas pada periode ini.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($transaksiPeriode as $item): ?>

                                    <?php
                                    $saldoBerjalan += $item['jenis'] === 'income'
                                        ? $item['jumlah']
                                        : -$item['jumlah'];
                                    ?>

                                    <tr>

                                        <td><?= formatTanggal($item['tanggal']); ?></td>

                                        <td>
                                            <?= aman($item['keterangan']); ?>
                                            <br>
                                            <span class="muted" style="font-size:11px;">
                                                <?= aman($item['kategori']); ?>
                                                &middot;
                                                <?= $item['sumber'] === 'manual' ? 'Manual' : 'Otomatis'; ?>
                                            </span>
                                        </td>

                                        <td class="text-right <?= $item['jenis'] === 'income' ? 'amount income' : 'muted'; ?>">
                                            <?= $item['jenis'] === 'income' ? rupiah($item['jumlah']) : '-'; ?>
                                        </td>

                                        <td class="text-right <?= $item['jenis'] === 'expense' ? 'amount expense' : 'muted'; ?>">
                                            <?= $item['jenis'] === 'expense' ? rupiah($item['jumlah']) : '-'; ?>
                                        </td>

                                        <td class="text-right amount">
                                            <?= rupiah($saldoBerjalan); ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                        <tfoot>

                            <tr class="total-row">
                                <th colspan="2">Total Arus Kas Periode Ini</th>
                                <th class="text-right"><?= rupiah($totalPemasukan); ?></th>
                                <th class="text-right"><?= rupiah($totalPengeluaran); ?></th>
                                <th class="text-right"><?= rupiah($saldoPeriode); ?></th>
                            </tr>

                            <tr class="total-row">
                                <th colspan="4">Saldo Akhir Periode</th>
                                <th class="text-right"><?= rupiah($saldoAkhir); ?></th>
                            </tr>

                        </tfoot>

                    </table>

                </div>

                <p class="note">
                    Saldo awal dihitung dari seluruh transaksi sebelum
                    <?= aman($periodeTampil); ?>. Saldo berjalan diperbarui untuk setiap
                    transaksi sehingga saldo akhir = saldo awal + pemasukan - pengeluaran.
                </p>

            </section>

        <?php endif; ?>

        <p class="note no-print">
            Dicetak pada <?= aman($tanggalCetak); ?>
            &middot; <?= $jumlahTransaksi; ?> transaksi dalam periode ini
            &middot; <?= $jumlahManual; ?> di antaranya pencatatan manual.
        </p>

    </main>

</div>

<!-- MODAL TRANSAKSI MANUAL -->

<div
    class="modal-overlay"
    id="modalTransaksi"
    style="display: none;"
    onclick="if (event.target === this) tutupModal();"
>

    <div class="modal-dialog">

        <div class="modal-header">

            <div>
                <h3 id="modalJudul">Tambah Transaksi</h3>
            </div>

            <button
                type="button"
                class="modal-close"
                onclick="tutupModal()"
                title="Tutup"
            >
                <i class="bi bi-x-lg"></i>
            </button>

        </div>

        <form method="POST">

            <input type="hidden" name="menu" value="<?= aman($menu); ?>">
            <input type="hidden" name="bulan" value="<?= $bulan; ?>">
            <input type="hidden" name="tahun" value="<?= $tahun; ?>">
            <input type="hidden" name="id_transaksi" id="fieldId" value="0">
            <input type="hidden" name="simpan_transaksi" value="1">

            <div class="modal-body">

                <div class="modal-form-row">

                    <div class="form-group">

                        <label for="fieldJenis">Jenis Transaksi</label>

                        <select id="fieldJenis" name="jenis" required>
                            <option value="income">Pemasukan</option>
                            <option value="expense">Pengeluaran</option>
                        </select>

                    </div>

                    <div class="form-group">

                        <label for="fieldTanggal">Tanggal</label>

                        <input
                            type="date"
                            id="fieldTanggal"
                            name="tanggal"
                            min="<?= aman($tanggalAwal); ?>"
                            max="<?= aman($tanggalAkhir); ?>"
                            value="<?= aman($tanggalAwal); ?>"
                            required
                        >

                    </div>

                </div>

                <div class="form-group">

                    <label for="fieldKategori">Kategori *</label>

                    <input
                        type="text"
                        id="fieldKategori"
                        name="kategori"
                        list="daftarKategoriKeuangan"
                        maxlength="100"
                        placeholder="Contoh: Pembelian Bahan Bakar"
                        required
                    >

                    <datalist id="daftarKategoriKeuangan">
                        <option value="Penjualan Produk"></option>
                        <option value="Pembelian Stok"></option>
                        <option value="Biaya Operasional"></option>
                        <option value="Biaya Pengiriman"></option>
                        <option value="Biaya Listrik"></option>
                        <option value="Biaya Internet"></option>
                        <option value="Gaji Karyawan"></option>
                        <option value="Pendapatan Lainnya"></option>
                        <option value="Pengeluaran Lainnya"></option>
                    </datalist>

                </div>

                <div class="form-group">

                    <label for="fieldKeterangan">Keterangan</label>

                    <textarea
                        id="fieldKeterangan"
                        name="keterangan"
                        placeholder="Masukkan keterangan transaksi..."
                    ></textarea>

                </div>

                <div class="form-group">

                    <label for="fieldJumlah">Jumlah (Rp) *</label>

                    <input
                        type="number"
                        id="fieldJumlah"
                        name="jumlah"
                        min="1"
                        step="0.01"
                        placeholder="Contoh: 150000"
                        required
                    >

                </div>

            </div>

            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-navy"
                    onclick="resetFormTransaksi()"
                >
                    <i class="bi bi-arrow-clockwise"></i>
                    Reset
                </button>

                <button
                    type="button"
                    class="btn btn-light"
                    onclick="tutupModal()"
                >
                    Batal
                </button>

                <button type="submit" class="btn btn-gold">
                    <i class="bi bi-check2-circle"></i>
                    Simpan Transaksi
                </button>

            </div>

        </form>

    </div>

</div>

<script>

let stateTransaksiAsli = null;

function simpanStateTransaksi() {

    stateTransaksiAsli = {
        id: document.getElementById('fieldId').value,
        jenis: document.getElementById('fieldJenis').value,
        tanggal: document.getElementById('fieldTanggal').value,
        kategori: document.getElementById('fieldKategori').value,
        keterangan: document.getElementById('fieldKeterangan').value,
        jumlah: document.getElementById('fieldJumlah').value,
        judul: document.getElementById('modalJudul').textContent
    };

}

function resetFormTransaksi() {

    const data = stateTransaksiAsli || {};

    document.getElementById('fieldId').value = data.id || '0';
    document.getElementById('fieldJenis').value = data.jenis || 'income';
    document.getElementById('fieldTanggal').value = data.tanggal || '';
    document.getElementById('fieldKategori').value = data.kategori || '';
    document.getElementById('fieldKeterangan').value = data.keterangan || '';
    document.getElementById('fieldJumlah').value = data.jumlah || '';
    document.getElementById('modalJudul').textContent =
        data.judul || 'Tambah Transaksi';

    document.getElementById('fieldKategori').focus();
}

function bukaModal(jenis) {

    document.getElementById('fieldId').value = '0';
    document.getElementById('fieldJenis').value = jenis;
    document.getElementById('fieldTanggal').value = '<?= $tanggalAwal; ?>';
    document.getElementById('fieldKategori').value = '';
    document.getElementById('fieldKeterangan').value = '';
    document.getElementById('fieldJumlah').value = '';

    document.getElementById('modalJudul').textContent =
        jenis === 'income' ? 'Tambah Pemasukan' : 'Tambah Pengeluaran';

    document.getElementById('modalTransaksi').style.display = 'flex';
    document.body.style.overflow = 'hidden';

    simpanStateTransaksi();

    document.getElementById('fieldKategori').focus();
}

function editTransaksi(button) {

    const data = button.dataset;

    document.getElementById('fieldId').value = data.id;
    document.getElementById('fieldJenis').value = data.jenis;
    document.getElementById('fieldTanggal').value = data.tanggal;
    document.getElementById('fieldKategori').value = data.kategori;
    document.getElementById('fieldKeterangan').value = data.keterangan;
    document.getElementById('fieldJumlah').value = data.jumlah;

    document.getElementById('modalJudul').textContent = 'Ubah Transaksi';

    document.getElementById('modalTransaksi').style.display = 'flex';
    document.body.style.overflow = 'hidden';

    simpanStateTransaksi();

    document.getElementById('fieldKategori').focus();
}

function tutupModal() {
    document.getElementById('modalTransaksi').style.display = 'none';
    document.body.style.overflow = '';
}

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        tutupModal();
    }
});

<?php if ($modalError): ?>

    bukaModal('<?= aman($jenisForm); ?>');

<?php endif; ?>

</script>

<script src="sidebar_state.js"></script>

</body>

</html>
