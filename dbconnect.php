<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Get database credentials from environment variables (Railway)
$host = getenv('MYSQLHOST') ?: 'metro.proxy.rlwy.net';
$user = getenv('MYSQLUSER') ?: 'root';
$pass = getenv('MYSQLPASSWORD') ?: 'wsFISkopmtIRLCioGicJOgZlyYKSWRpF';
$db = getenv('MYSQLDATABASE') ?: 'railway';
$port = getenv('MYSQLPORT') ?: 22011;

// Create MySQLi connection
$conn = mysqli_connect($host, $user, $pass, $db, $port);

// Check connection
if (!$conn) {
    http_response_code(500);
    die(json_encode([
        "error" => "Database connection failed",
        "message" => mysqli_connect_error()
    ]));
}

// Set charset to utf8mb4
mysqli_set_charset($conn, "utf8mb4");
?>