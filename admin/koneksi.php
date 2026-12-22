<?php

$host = "ISI_HOST_DATABASE";
$user = "ISI_USERNAME_DATABASE";
$pass = "ISI_PASSWORD_DATABASE";
$db   = "ISI_NAMA_DATABASE";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
?>
