<?php

$koneksi = new mysqli('localhost', 'root', '', 'kelontongku');
$id = (int) $_POST['id'];

$data = mysqli_query($koneksi, "DELETE FROM barang WHERE id=$id");

if ($data) {
    echo json_encode([
        "success" => true,
        "message" => "Barang berhasil dihapus"
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Barang gagal dihapus " . mysqli_error($koneksi)
    ]);
}