<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_warung_air_gas";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

function rupiah($angka) {
    return "Rp " . number_format((int)$angka, 0, ',', '.');
}

function getTarifUpah($conn) {
    $q = mysqli_query($conn, "SELECT upah_per_galon, upah_per_gas FROM pengaturan WHERE id=1");
    $row = mysqli_fetch_assoc($q);
    return [
        'galon' => $row ? (int)$row['upah_per_galon'] : 1500,
        'gas'   => $row ? (int)$row['upah_per_gas'] : 2000
    ];
}

function cekLogin($role = null) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../auth/login.php");
        exit;
    }
    if ($role && $_SESSION['role'] !== $role) {
        header("Location: ../index.php");
        exit;
    }
}
?>
