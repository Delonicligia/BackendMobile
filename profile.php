<?php
header("Content-Type: application/json");
include "dbconnect.php";

$secret_key = "DELONIC_SECRET_KEY_123_YANG_AMAN_ANTI_HACK_HACK_NIH_BOS";

$headers = getallheaders();
$auth = $headers['Authorization'] ?? '';

if (!$auth) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Authorization header required"
    ]);
    exit;
}

$token = str_replace("Bearer ", "", $auth);
$parts = explode(".", $token);

if (count($parts) !== 3) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Invalid token format"
    ]);
    exit;
}

list($header, $payload, $signature) = $parts;

$valid_signature = base64_encode(
    hash_hmac("sha256", "$header.$payload", $secret_key, true)
);

if (!hash_equals($signature, $valid_signature)) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Invalid token signature"
    ]);
    exit;
}

$data = json_decode(base64_decode($payload), true);

if ($data['exp'] < time()) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Token expired"
    ]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT id, name, email FROM users WHERE id=?"
);
$stmt->bind_param("i", $data['id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "User not found"
    ]);
    exit;
}

$user = $result->fetch_assoc();

echo json_encode([
    "success" => true,
    "user" => $user
]);
