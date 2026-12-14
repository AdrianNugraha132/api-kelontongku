<?php
header("Content-Type: application/json; charset=UTF-8");

$host = "localhost";
$user = "root";
$pass = "";
$db   = "kelontongku";
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode([
        "status"  => "error",
        "success" => false,
        "message" => "Koneksi database gagal: " . $conn->connect_error
    ]);
    exit;
}

// 1. Terima data $_POST yang dikirim oleh AuthProvider Flutter
$firebase_uid = trim($_POST['firebase_uid'] ?? '');
$nama         = trim($_POST['nama'] ?? '');
$email        = trim($_POST['email'] ?? '');
$nama_warung  = trim($_POST['nama_warung'] ?? 'Warung Saya');
$fcm_token    = trim($_POST['fcm_token'] ?? '');

if (empty($nama_warung)) {
    $nama_warung = 'Warung Saya';
}

// 2. Validasi input wajib
if (empty($firebase_uid) || empty($email)) {
    http_response_code(400);
    echo json_encode([
        "status"  => "error",
        "success" => false,
        "message" => "Data firebase_uid dan email wajib diisi"
    ]);
    exit;
}

// 3. Upsert user & simpan fcm_token (pertahankan token lama jika parameter kosong)
$tokenToSave = !empty($fcm_token) ? $fcm_token : null;

$stmt = $conn->prepare("
    INSERT INTO users (firebase_uid, nama, email, nama_warung, fcm_token)
    VALUES (?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        nama = VALUES(nama),
        email = VALUES(email),
        nama_warung = VALUES(nama_warung),
        fcm_token = COALESCE(VALUES(fcm_token), fcm_token)
");

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "status"  => "error",
        "success" => false,
        "message" => "Gagal menyiapkan query: " . $conn->error
    ]);
    exit;
}

$stmt->bind_param("sssss", $firebase_uid, $nama, $email, $nama_warung, $tokenToSave);

if ($stmt->execute()) {
    $user_id = $conn->insert_id;
    if ($user_id == 0) {
        $q = $conn->prepare("SELECT id FROM users WHERE firebase_uid = ? LIMIT 1");
        $q->bind_param("s", $firebase_uid);
        $q->execute();
        $res = $q->get_result()->fetch_assoc();
        $user_id = $res['id'] ?? null;
        $q->close();
    }

    echo json_encode([
        "status"  => "success",
        "success" => true,
        "message" => "Data pengguna dan profil warung berhasil disinkronkan",
        "data"    => [
            "id"           => $user_id,
            "firebase_uid" => $firebase_uid,
            "nama"         => $nama,
            "email"        => $email,
            "nama_warung"  => $nama_warung,
            "fcm_token"    => $tokenToSave
        ]
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "status"  => "error",
        "success" => false,
        "message" => "Gagal menyimpan data user: " . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>