<?php
/*
 * Hitung ulang jarak dan ongkir pengiriman yang sudah ada memakai presisi
 * meter. Jalankan sekali setelah migrasi_jarak_meter.sql.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/jarak_pengiriman.php';

$query = mysqli_query(
    $conn,
    "SELECT delivery_id, delivery_address
     FROM deliveries
     WHERE delivery_address IS NOT NULL AND delivery_address <> ''"
);

if (!$query) {
    exit('Gagal membaca data pengiriman: ' . mysqli_error($conn) . "\n");
}

while ($baris = mysqli_fetch_assoc($query)) {
    $id = (int) $baris['delivery_id'];

    $hitung = jarakHitungDanSimpan(
        $conn,
        $id,
        (string) $baris['delivery_address']
    );

    if ($hitung === null) {
        echo "delivery {$id}: koordinat belum tersedia\n";
        continue;
    }

    printf(
        "delivery %d: %.3f KM / %d meter -> Rp%s\n",
        $id,
        $hitung['jarak'],
        jarakMeter($hitung['jarak']),
        number_format($hitung['ongkir'], 0, ',', '.')
    );
}

echo "Selesai.\n";
