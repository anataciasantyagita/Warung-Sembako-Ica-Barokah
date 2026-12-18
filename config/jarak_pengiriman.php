<?php
/*
 * Helper perhitungan jarak pengiriman.
 *
 * - Lokasi toko dibaca dari store_settings (latitude_toko / longitude_toko).
 *   Nilai bawaan diambil dari lokasi yang ditampilkan di pembeli/kontak.php.
 * - Koordinat alamat pelanggan dicari dari alamat pengiriman memakai geocoding
 *   OpenStreetMap (Nominatim, dengan Photon sebagai cadangan) lalu disimpan
 *   dalam cache agar tidak diulang setiap halaman dibuka.
 * - Jarak dihitung dengan rumus haversine (jarak garis lurus antar koordinat).
 */

define('JARAK_LAT_TOKO_DEFAULT', -6.30119459498147);
define('JARAK_LON_TOKO_DEFAULT', 106.83597745752597);

/* Tarif ongkir: Rp3.000 per kilometer = Rp3 per meter. */
define('ONGKIR_PER_KM', 3000);
define('ONGKIR_PER_METER', 3);

/*
 * Siapkan tabel cache koordinat. Tabel ini hanya menyimpan hasil geocoding,
 * bukan data pesanan, sehingga aman dibuat ulang bila belum ada.
 */
function jarakSiapTabel($conn) {
    $sql = "
        CREATE TABLE IF NOT EXISTS alamat_koordinat (
            alamat_hash VARCHAR(64) NOT NULL,
            alamat TEXT NOT NULL,
            latitude DECIMAL(10,7) NULL DEFAULT NULL,
            longitude DECIMAL(10,7) NULL DEFAULT NULL,
            diambil_at DATETIME NOT NULL,
            PRIMARY KEY (alamat_hash)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ";

    return (bool) mysqli_query($conn, $sql);
}

/*
 * Ambil satu nilai pengaturan toko. Mengembalikan $default bila kunci
 * belum tersimpan atau tabel pengaturan belum tersedia.
 */
function jarakNilaiSetting($conn, $kunci, $default = '') {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT setting_value FROM store_settings
         WHERE setting_key = ? LIMIT 1"
    );

    if (!$stmt) {
        return $default;
    }

    mysqli_stmt_bind_param($stmt, 's', $kunci);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $baris = $hasil ? mysqli_fetch_assoc($hasil) : null;

    mysqli_stmt_close($stmt);

    if (!$baris || $baris['setting_value'] === null) {
        return $default;
    }

    return (string) $baris['setting_value'];
}

/*
 * Koordinat toko. Kosongkan kedua kolom di Pengaturan Toko bila koordinat
 * belum diketahui; dalam keadaan itu sistem mencoba geocoding alamat toko.
 */
function jarakKoordinatToko($conn) {
    $lat = trim(jarakNilaiSetting($conn, 'latitude_toko', (string) JARAK_LAT_TOKO_DEFAULT));
    $lon = trim(jarakNilaiSetting($conn, 'longitude_toko', (string) JARAK_LON_TOKO_DEFAULT));

    if ($lat === '' || $lon === '') {
        $alamatToko = trim(jarakNilaiSetting($conn, 'alamat_toko', ''));
        if ($alamatToko === '') {
            return null;
        }

        return jarakKoordinatAlamat($conn, $alamatToko);
    }

    $koordinat = [
        'latitude' => $lat,
        'longitude' => $lon
    ];

    if (!jarakKoordinatValid($koordinat)) {
        return null;
    }

    return [
        'latitude' => (float) $lat,
        'longitude' => (float) $lon
    ];
}

/*
 * Bersihkan alamat agar lebih mudah cocok dengan data geocoding:
 * membuang nomor rumah/RT/RW dan memisahkan kata kunci wilayah.
 */
function jarakBersihkanAlamat($alamat) {
    $alamat = preg_replace('/\b(?:rt|rw|no|nomor)\.?\s*[\d.\/-]+/i', ' ', (string) $alamat);
    $alamat = preg_replace('/\b(?:kelurahan|kecamatan|kota|provinsi)\s+/i', ', ', (string) $alamat);
    $alamat = preg_replace('/\s*,\s*/', ', ', $alamat);
    $alamat = preg_replace('/\s+/', ' ', $alamat);
    $alamat = trim($alamat, " ,\t\n\r\0\x0B");

    $bagian = array_values(array_filter(
        array_map('trim', explode(',', $alamat)),
        'strlen'
    ));

    return implode(', ', $bagian);
}

/*
 * Beberapa versi alamat yang dicoba satu per satu, dari yang paling lengkap.
 */
function jarakKandidatAlamat($alamat) {
    $alamat = trim((string) $alamat);
    $bersih = jarakBersihkanAlamat($alamat);
    $bagian = array_values(array_filter(
        array_map('trim', explode(',', $bersih)),
        'strlen'
    ));

    $kandidat = [];

    if ($bersih !== '') {
        $kandidat[] = $bersih;
    }
    if ($alamat !== '' && $alamat !== $bersih) {
        $kandidat[] = $alamat;
    }
    if (count($bagian) >= 3) {
        $kandidat[] = implode(', ', array_slice($bagian, -3));
    }

    /*
     * Versi tanpa singkatan. Alamat dekat toko sering ditulis dengan
     * "Kec.", "Ps.", RT/RW, dan kode pos yang tidak dikenal geocoder.
     */
    $normal = jarakNormalkanAlamat($alamat);
    if ($normal !== '') {
        $kandidat[] = $normal;

        $tanpaWilayah = preg_replace(
            '/,\s*(?:kecamatan|kabupaten|kelurahan)[^,]*/i',
            '',
            $normal
        );
        $tanpaWilayah = trim((string) $tanpaWilayah, " ,\t\n\r\0\x0B");

        if ($tanpaWilayah !== '' && $tanpaWilayah !== $normal) {
            $kandidat[] = $tanpaWilayah;
        }

        $bagianNormal = array_values(array_filter(
            array_map('trim', explode(',', $tanpaWilayah !== '' ? $tanpaWilayah : $normal)),
            'strlen'
        ));

        if (count($bagianNormal) >= 2) {
            $kandidat[] = implode(', ', array_slice($bagianNormal, 0, 2));
        }
        if (count($bagianNormal) >= 3) {
            $kandidat[] = implode(', ', array_slice($bagianNormal, 0, 3));
        }
    }

    return array_values(array_unique($kandidat));
}

/*
 * Samakan ejaan singkat alamat (Jl., Kec., Ps., dll.) dan buang bagian
 * yang sering membuat geocoding gagal (RT/RW, kode pos, "DKI Jakarta").
 * Nomor rumah sengaja dipertahankan: untuk alamat yang sangat dekat toko,
 * nomor rumah justru membantu membedakan lokasi.
 */
function jarakNormalkanAlamat($alamat) {
    $alamat = (string) $alamat;

    $alamat = preg_replace('/\b(?:rt|rw)\.?\s*[\d.\/-]+/i', ' ', $alamat);
    $alamat = preg_replace('/\bdaerah\s+khusus\s+ibukota\s+jakarta\b/i', 'Jakarta', $alamat);
    $alamat = preg_replace('/\b\d{5}\b/', ' ', $alamat);
    $alamat = preg_replace('/\bjl\.?\s*/i', 'Jalan ', $alamat);
    $alamat = preg_replace('/\bps\.?\s*/i', 'Pasar ', $alamat);
    $alamat = preg_replace('/\bkec\.?\s*/i', 'Kecamatan ', $alamat);
    $alamat = preg_replace('/\bkel\.?\s*/i', 'Kelurahan ', $alamat);
    $alamat = preg_replace('/\bkota\s+/i', '', $alamat);
    $alamat = preg_replace('/\bno\.?\s*/i', 'No ', $alamat);
    $alamat = preg_replace('/\s*,\s*/', ', ', $alamat);
    $alamat = preg_replace('/\s+/', ' ', $alamat);

    $bagian = array_values(array_filter(
        array_map('trim', explode(',', $alamat)),
        'strlen'
    ));

    return implode(', ', $bagian);
}

/*
 * Apakah suatu nilai jarak bisa dipakai? Nol (0) adalah jarak yang valid
 * ketika alamat pelanggan berada tepat di titik toko, jadi tidak boleh
 * dianggap sebagai "koordinat belum tersedia".
 */
function jarakNilaiTersedia($nilai) {
    if ($nilai === null || $nilai === '' || !is_numeric($nilai)) {
        return false;
    }

    $angka = (float) $nilai;

    return is_finite($angka) && $angka >= 0;
}

/*
 * Validasi pasangan koordinat. Latitude/longitude 0 diperbolehkan.
 */
function jarakKoordinatValid($koordinat) {
    if (
        !is_array($koordinat) ||
        !isset($koordinat['latitude'], $koordinat['longitude']) ||
        !is_numeric($koordinat['latitude']) ||
        !is_numeric($koordinat['longitude'])
    ) {
        return false;
    }

    $lat = (float) $koordinat['latitude'];
    $lon = (float) $koordinat['longitude'];

    return is_finite($lat) && is_finite($lon) &&
        $lat >= -90 && $lat <= 90 &&
        $lon >= -180 && $lon <= 180;
}

/*
 * Jeda antar permintaan geocoding agar tidak melebihi batas layanan.
 */
function jarakJedaPermintaan() {
    static $terakhir = 0.0;

    $sekarang = microtime(true);

    if ($terakhir > 0 && ($sekarang - $terakhir) < 1.1) {
        usleep((int) (($terakhir + 1.1 - $sekarang) * 1000000));
        $sekarang = microtime(true);
    }

    $terakhir = $sekarang;
}

/*
 * Ambil isi URL dengan curl (atau file_get_contents bila curl tidak aktif).
 */
function jarakAmbilUrl($url) {
    $userAgent = 'TokoSembako/1.0 (perhitungan jarak pengiriman; lokal)';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => $userAgent
        ]);

        $isi = curl_exec($ch);
        $kode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($isi === false || $kode < 200 || $kode >= 300) {
            return null;
        }

        return $isi;
    }

    $konteks = stream_context_create([
        'http' => [
            'header' => "User-Agent: {$userAgent}\r\n",
            'timeout' => 10
        ]
    ]);

    $isi = @file_get_contents($url, false, $konteks);

    return $isi === false ? null : $isi;
}

/*
 * Cari koordinat satu versi alamat. Nominatim dipakai lebih dulu,
 * Photon dipakai bila Nominatim tidak memberikan hasil.
 */
function jarakCariKoordinat($query, $toko = null) {
    if (trim((string) $query) === '') {
        return null;
    }

    /*
     * Beri preferensi pada hasil di sekitar toko. Bukan pembatas keras
     * (bounded), jadi alamat yang jauh tetap bisa ditemukan.
     */
    $parameter = [
        'q' => $query,
        'format' => 'json',
        'limit' => 1
    ];

    if (jarakKoordinatValid($toko)) {
        $parameter['viewbox'] = implode(',', [
            (float) $toko['longitude'] - 0.02,
            (float) $toko['latitude'] + 0.02,
            (float) $toko['longitude'] + 0.02,
            (float) $toko['latitude'] - 0.02
        ]);
    }

    jarakJedaPermintaan();

    $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query($parameter);

    $isi = jarakAmbilUrl($url);

    if ($isi !== null) {
        $data = json_decode($isi, true);

        if (is_array($data) && isset($data[0]['lat'], $data[0]['lon'])) {
            $koordinat = [
                'latitude' => $data[0]['lat'],
                'longitude' => $data[0]['lon']
            ];

            if (jarakKoordinatValid($koordinat)) {
                return [
                    'latitude' => (float) $koordinat['latitude'],
                    'longitude' => (float) $koordinat['longitude']
                ];
            }
        }
    }

    jarakJedaPermintaan();

    $parameterPhoton = ['q' => $query, 'limit' => 1];

    if (jarakKoordinatValid($toko)) {
        $parameterPhoton['lat'] = (float) $toko['latitude'];
        $parameterPhoton['lon'] = (float) $toko['longitude'];
    }

    $url = 'https://photon.komoot.io/api/?' . http_build_query($parameterPhoton);

    $isi = jarakAmbilUrl($url);

    if ($isi !== null) {
        $data = json_decode($isi, true);

        if (
            is_array($data) &&
            isset($data['features'][0]['geometry']['coordinates']) &&
            is_array($data['features'][0]['geometry']['coordinates']) &&
            count($data['features'][0]['geometry']['coordinates']) >= 2
        ) {
            $koordinat = $data['features'][0]['geometry']['coordinates'];

            $kandidat = [
                'latitude' => $koordinat[1],
                'longitude' => $koordinat[0]
            ];

            if (jarakKoordinatValid($kandidat)) {
                return [
                    'latitude' => (float) $kandidat['latitude'],
                    'longitude' => (float) $kandidat['longitude']
                ];
            }
        }
    }

    return null;
}

/*
 * Simpan hasil (atau kegagalan) geocoding ke cache.
 */
function jarakSimpanCache($conn, $hash, $alamat, $koordinat) {
    $alamatAman = mysqli_real_escape_string($conn, $alamat);

    if (!jarakKoordinatValid($koordinat)) {
        $latitudeSql = 'NULL';
        $longitudeSql = 'NULL';
    } else {
        $latitudeSql = sprintf('%.7f', $koordinat['latitude']);
        $longitudeSql = sprintf('%.7f', $koordinat['longitude']);
    }

    $sql = "
        INSERT INTO alamat_koordinat
            (alamat_hash, alamat, latitude, longitude, diambil_at)
        VALUES
            ('{$hash}', '{$alamatAman}', {$latitudeSql}, {$longitudeSql}, NOW())
        ON DUPLICATE KEY UPDATE
            alamat = VALUES(alamat),
            latitude = VALUES(latitude),
            longitude = VALUES(longitude),
            diambil_at = VALUES(diambil_at)
    ";

    return (bool) mysqli_query($conn, $sql);
}

/*
 * Koordinat alamat pelanggan. Mengembalikan null bila alamat kosong atau
 * belum bisa diubah menjadi koordinat.
 */
function jarakKoordinatAlamat($conn, $alamat, $toko = null) {
    $alamat = trim((string) $alamat);

    if ($alamat === '') {
        return null;
    }

    if (!jarakSiapTabel($conn)) {
        return null;
    }

    $hash = hash('sha256', mb_strtolower($alamat, 'UTF-8'));

    $stmt = mysqli_prepare(
        $conn,
        "SELECT latitude, longitude, diambil_at
         FROM alamat_koordinat
         WHERE alamat_hash = ? LIMIT 1"
    );

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $hash);
        mysqli_stmt_execute($stmt);

        $hasil = mysqli_stmt_get_result($stmt);
        $baris = $hasil ? mysqli_fetch_assoc($hasil) : null;

        mysqli_stmt_close($stmt);

        if ($baris) {
            $tersimpan = [
                'latitude' => $baris['latitude'],
                'longitude' => $baris['longitude']
            ];

            if (jarakKoordinatValid($tersimpan)) {
                return [
                    'latitude' => (float) $tersimpan['latitude'],
                    'longitude' => (float) $tersimpan['longitude']
                ];
            }

            /*
             * Baris cache tanpa koordinat bukan hasil akhir. Kegagalan
             * geocoding sebelumnya (misalnya karena versi alamat yang
             * terlalu panjang) tidak boleh menghalangi alamat pelanggan
             * diproses ulang pada halaman berikutnya.
             */
        }
    }

    $koordinat = null;

    foreach (jarakKandidatAlamat($alamat) as $kandidat) {
        $koordinat = jarakCariKoordinat($kandidat, $toko);
        if (jarakKoordinatValid($koordinat)) {
            break;
        }
    }

    jarakSimpanCache($conn, $hash, $alamat, $koordinat);

    return $koordinat;
}

/*
 * Jarak haversine dalam kilometer antara duatitik koordinat.
 */
function jarakHaversine($lat1, $lon1, $lat2, $lon2) {
    $radius = 6371.0088;

    $selisihLat = deg2rad((float) $lat2 - (float) $lat1);
    $selisihLon = deg2rad((float) $lon2 - (float) $lon1);

    $a = pow(sin($selisihLat / 2), 2) +
        cos(deg2rad((float) $lat1)) *
        cos(deg2rad((float) $lat2)) *
        pow(sin($selisihLon / 2), 2);

    return 2 * $radius * asin(min(1, sqrt($a)));
}

/*
 * Jarak dihitung sampai satuan meter. Nilai tetap dikembalikan dalam KM,
 * tetapi dibulatkan ke tiga angka desimal (0.001 KM = 1 meter) agar hasil
 * identik di keranjang, checkout, pembayaran, dan admin.
 */
function jarakMeter($jarak) {
    if ($jarak === null || $jarak === '' || !is_numeric($jarak)) {
        return null;
    }

    if (!is_finite((float) $jarak) || (float) $jarak < 0) {
        return null;
    }

    return (int) round((float) $jarak * 1000);
}

function jarakBulat($jarak) {
    $meter = jarakMeter($jarak);

    return $meter === null ? null : $meter / 1000;
}

/*
 * Ongkir = jarak dalam meter x Rp3 (sama dengan Rp3.000 per KM).
 * Jarak 0 menghasilkan Rp0 dan tetap dianggap valid. Null hanya dikembalikan
 * bila jarak benar-benar belum tersedia.
 */
function ongkirDariJarak($jarak) {
    $meter = jarakMeter($jarak);

    return $meter === null ? null : $meter * ONGKIR_PER_METER;
}

/*
 * Hitung jarak antara toko dan alamat pelanggan tanpa menyimpan hasil.
 */
function jarakHitung($conn, $alamatPelanggan) {
    $toko = jarakKoordinatToko($conn);

    if (!jarakKoordinatValid($toko)) {
        return null;
    }

    $pelanggan = jarakKoordinatAlamat($conn, $alamatPelanggan, $toko);

    if (!jarakKoordinatValid($pelanggan)) {
        return null;
    }

    $jarak = jarakHaversine(
        $toko['latitude'],
        $toko['longitude'],
        $pelanggan['latitude'],
        $pelanggan['longitude']
    );

    if (!is_finite($jarak) || $jarak < 0) {
        return null;
    }

    return jarakBulat($jarak);
}

/*
 * Samakan ongkir pada orders dan payments dengan nilai yang dihitung.
 */
function ongkirSinkronisasiTransaksi($conn, $orderId, $ongkir) {
    $id = (int) $orderId;
    $biaya = sprintf('%.2f', (float) $ongkir);

    mysqli_query(
        $conn,
        "UPDATE orders
         SET shipping_cost = {$biaya},
             total_amount = subtotal + {$biaya} - discount
         WHERE order_id = {$id}
           AND order_status <> 'cancelled'"
    );

    mysqli_query(
        $conn,
        "UPDATE payments p
         JOIN orders o ON p.order_id = o.order_id
         SET p.amount = o.total_amount
         WHERE p.order_id = {$id}
           AND o.order_status <> 'cancelled'"
    );
}

/*
 * Hitung jarak dan ongkir, lalu simpan ke deliveries, orders, dan payments.
 * Mengembalikan array ['jarak' => KM, 'ongkir' => Rp] atau null bila
 * koordinat tidak tersedia.
 */
function jarakHitungDanSimpan($conn, $deliveryId, $alamatPelanggan) {
    $jarak = jarakHitung($conn, $alamatPelanggan);

    if ($jarak === null) {
        return null;
    }

    $ongkir = ongkirDariJarak($jarak);
    $id = (int) $deliveryId;
    $nilaiJarak = sprintf('%.3f', $jarak);
    $nilaiOngkir = sprintf('%.2f', $ongkir);

    mysqli_query(
        $conn,
        "UPDATE deliveries
         SET distance_km = {$nilaiJarak},
             shipping_cost = {$nilaiOngkir}
         WHERE delivery_id = {$id}"
    );

    $baris = mysqli_fetch_assoc(mysqli_query(
        $conn,
        "SELECT order_id FROM deliveries WHERE delivery_id = {$id}"
    ));

    if ($baris) {
        ongkirSinkronisasiTransaksi($conn, (int) $baris['order_id'], $ongkir);
    }

    return ['jarak' => $jarak, 'ongkir' => $ongkir];
}

/*
 * Teks jarak yang ditampilkan di halaman admin. NULL/kosong berarti
 * koordinat belum tersedia, sehingga ditampilkan sebagai keterangan.
 * Jarak 0 tetap ditampilkan sebagai "0.000 KM" (bukan keterangan error).
 */
function jarakTampilkan($nilai, $alamat = '') {
    if (!jarakNilaiTersedia($nilai)) {
        return trim((string) $alamat) === ''
            ? 'Alamat pelanggan belum tersedia'
            : 'Koordinat belum tersedia';
    }

    return number_format((float) $nilai, 3, '.', '') . ' KM';
}
