<?php
// Koneksi Database untuk Railway
$host = getenv('MYSQLHOST') ?: 'metro.proxy.rlwy.net';
$user = getenv('MYSQLUSER') ?: 'root';
$pass = getenv('MYSQLPASSWORD') ?: 'wsFISkopmtIRLCioGicJOgZlyYKSWRpF';
$db = getenv('MYSQLDATABASE') ?: 'railway';
$port = getenv('MYSQLPORT') ?: 22011;

$conn = mysqli_connect($host, $user, $pass, $db, $port);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>