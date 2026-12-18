<?php
$host = "sql302.infinityfree.com";
$user = "if0_43668569";
$password = "BNQaJbHg7IRYij";
$database = "if0_43668569_icabarokah";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
?>