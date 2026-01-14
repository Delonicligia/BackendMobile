<?php
header("Content-Type: application/json");

require_once 'vendor/autoload.php'; 
include "dbconnect.php";

use Firebase\JWT\JWT;

$secret_key = "DELONIC_SECRET_KEY_123_YANG_AMAN_ANTI_HACK_HACK_NIH_BOS";

$data = json_decode(file_get_contents("php://input"), true);

$email = $data['email'] ?? null;
$password = $data['password'] ?? null;

if (!$email || !$password) {
    http_response_code(400); 
    echo json_encode([
        "success" => false,
        "message" => "Email & Password required"
    ]);
    exit;
}

$stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    http_response_code(401); 
    echo json_encode([
        "success" => false,
        "message" => "Email not found"
    ]);
    exit;
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user['password'])) {
    http_response_code(401); 
    echo json_encode([
        "success" => false,
        "message" => "Wrong password"
    ]);
    exit;
}

$payload = [
    "id"    => $user['id'],       
    "name"  => $user['name'],
    "email" => $user['email'],
    "iat"   => time(),            
    "exp"   => time() + (60 * 60 * 24) 
];

try {
    $jwt = JWT::encode($payload, $secret_key, 'HS256');

    echo json_encode([
        "success" => true,
        "message" => "Login success",
        "token"   => $jwt,
        "user" => [
            "id"    => $user['id'],
            "name"  => $user['name'],
            "email" => $user['email']
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal membuat token: " . $e->getMessage()
    ]);
}
?>