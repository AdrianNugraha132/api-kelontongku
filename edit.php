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

$id               = (int) ($_POST['id'] ?? 0);
$namaBarang       = mysqli_real_escape_string($koneksi, $_POST['nama_barang'] ?? '');
$satuan           = mysqli_real_escape_string($koneksi, $_POST['satuan'] ?? 'pcs');
$hargaModal       = (int) ($_POST['harga_modal'] ?? 0);
$hargaJual        = (int) ($_POST['harga_jual'] ?? 0);
$jumlahStok       = (int) ($_POST['jumlah_stok'] ?? 0);
$batasStokMenipis = (int) ($_POST['batas_stok_menipis'] ?? 5);
$firebaseUid      = mysqli_real_escape_string($koneksi, $_POST['firebase_uid'] ?? '');

$query = "UPDATE barang 
          SET nama_barang='$namaBarang', 
              satuan='$satuan', 
              harga_modal=$hargaModal, 
              harga_jual=$hargaJual, 
              jumlah_stok=$jumlahStok, 
              batas_stok_menipis=$batasStokMenipis 
          WHERE id=$id";

$data = mysqli_query($koneksi, $query);

if ($data) {
    $fcmResult = null;

    // Kirim notifikasi hanya jika stok habis (<= 0) atau menipis (<= batas_stok_menipis)
    if ($jumlahStok <= $batasStokMenipis) {
        if (!empty($firebaseUid)) {
            $qToken = mysqli_query($koneksi, "SELECT fcm_token FROM users WHERE firebase_uid = '$firebaseUid' AND fcm_token IS NOT NULL AND fcm_token != '' LIMIT 1");
        } else {
            $qToken = mysqli_query($koneksi, "SELECT fcm_token FROM users WHERE fcm_token IS NOT NULL AND fcm_token != '' ORDER BY id DESC LIMIT 1");
        }

        if ($qToken && $rowToken = mysqli_fetch_assoc($qToken)) {
            $fcmToken = $rowToken['fcm_token'];

            if ($jumlahStok <= 0) {
                $title = "Stok Habis: $namaBarang";
                $body  = "Stok '$namaBarang' telah habis (0 $satuan). Segera lakukan restock!";
                $type  = "stok_habis";
            } else {
                $title = "Stok Menipis: $namaBarang";
                $body  = "Sisa stok '$namaBarang' tinggal $jumlahStok $satuan (batas minimum: $batasStokMenipis $satuan).";
                $type  = "stok_menipis";
            }

            $fcmResult = sendFcmNotification($fcmToken, $title, $body, [
                "type"        => $type,
                "barang_id"   => $id,
                "nama_barang" => $namaBarang,
                "jumlah_stok" => $jumlahStok
            ]);
        }
    }

    echo json_encode([
        "success"    => true,
        "message"    => "Barang berhasil diubah",
        "fcm_result" => $fcmResult
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Barang gagal diubah " . mysqli_error($koneksi)
    ]);
}

$koneksi->close();
?>