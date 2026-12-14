<?php
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . '/fcm_helper.php';

$koneksi = new mysqli('localhost', 'root', '', 'kelontongku');

if ($koneksi->connect_error) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Koneksi database gagal: " . $koneksi->connect_error
    ]);
    exit;
}

$namaBarang       = mysqli_real_escape_string($koneksi, $_POST['nama_barang'] ?? '');
$satuan           = mysqli_real_escape_string($koneksi, $_POST['satuan'] ?? 'pcs');
$hargaModal       = (int) ($_POST['harga_modal'] ?? 0);
$hargaJual        = (int) ($_POST['harga_jual'] ?? 0);
$jumlahStok       = (int) ($_POST['jumlah_stok'] ?? 0);
$batasStokMenipis = (int) ($_POST['batas_stok_menipis'] ?? 5);
$firebaseUid      = mysqli_real_escape_string($koneksi, $_POST['firebase_uid'] ?? '');

$query = "INSERT INTO barang (nama_barang, satuan, harga_modal, harga_jual, jumlah_stok, batas_stok_menipis) 
          VALUES ('$namaBarang', '$satuan', $hargaModal, $hargaJual, $jumlahStok, $batasStokMenipis)";

$data = mysqli_query($koneksi, $query);

if ($data) {
    $fcmResult = null;

    // Ambil token FCM berdasarkan firebase_uid (atau user terbaru yang punya token)
    if (!empty($firebaseUid)) {
        $qToken = mysqli_query($koneksi, "SELECT fcm_token FROM users WHERE firebase_uid = '$firebaseUid' AND fcm_token IS NOT NULL AND fcm_token != '' LIMIT 1");
    } else {
        $qToken = mysqli_query($koneksi, "SELECT fcm_token FROM users WHERE fcm_token IS NOT NULL AND fcm_token != '' ORDER BY id DESC LIMIT 1");
    }

    if ($qToken && $rowToken = mysqli_fetch_assoc($qToken)) {
        $fcmToken = $rowToken['fcm_token'];

        // Bedakan judul notifikasi jika stok awal langsung di bawah batas minimum
        if ($jumlahStok <= $batasStokMenipis) {
            $title = "Peringatan Stok Menipis: $namaBarang";
            $body  = "Barang baru '$namaBarang' ditambahkan dengan stok awal $jumlahStok $satuan (batas minimum: $batasStokMenipis $satuan).";
        } else {
            $title = "Stok Baru Ditambahkan";
            $body  = "$namaBarang ($jumlahStok $satuan) berhasil ditambahkan ke inventaris warung.";
        }

        $fcmResult = sendFcmNotification($fcmToken, $title, $body, [
            "type"        => "stok_baru",
            "nama_barang" => $namaBarang,
            "jumlah_stok" => $jumlahStok
        ]);
    }

    echo json_encode([
        "success"    => true,
        "message"    => "Barang berhasil ditambahkan",
        "fcm_result" => $fcmResult
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Barang gagal ditambahkan " . mysqli_error($koneksi)
    ]);
}

$koneksi->close();
?>