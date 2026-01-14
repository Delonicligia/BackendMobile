<?php
include "dbconnect.php";

$data = json_decode(file_get_contents("php://input"), true);

$name  = $data['name'] ?? null;
$email = $data['email'] ?? null;
$password = password_hash($data['password'], PASSWORD_DEFAULT);

$cek = $conn->prepare("SELECT id FROM users WHERE email=?");
$cek->bind_param("s", $email);
$cek->execute();
$cek->store_result();

if ($cek->num_rows > 0) {
    echo json_encode([
        "success" => false,
        "message" => "Email already registered"
    ]);
    exit;
}

$stmt = $conn->prepare(
    "INSERT INTO users (name, email, password) VALUES (?,?,?)"
);
$stmt->bind_param("sss", $name, $email, $password);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Register success"
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Register failed"
    ]);
}
