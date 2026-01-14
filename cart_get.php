<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, token, X-Auth-Token");

require_once 'vendor/autoload.php';
require_once 'dbconnect.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$secret_key = "DELONIC_SECRET_KEY_123_YANG_AMAN_ANTI_HACK_HACK_NIH_BOS";

function getTokenFromRequest() {
    if (isset($_GET['token']) && !empty($_GET['token'])) {
        error_log("Token found in GET parameter");
        return $_GET['token'];
    }
    
    if (isset($_POST['token']) && !empty($_POST['token'])) {
        error_log("✅ Token found in POST parameter");
        return $_POST['token'];
    }
    
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (isset($headers['Authorization'])) {
            if (preg_match('/Bearer\s+(.*)$/i', $headers['Authorization'], $matches)) {
                error_log("Token found in Authorization header");
                return $matches[1];
            }
        }
        
        if (isset($headers['token'])) {
            error_log("Token found in custom token header");
            return $headers['token'];
        }
    }
    
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $auth = $_SERVER['HTTP_AUTHORIZATION'];
        if (preg_match('/Bearer\s+(.*)$/i', $auth, $matches)) {
            error_log("Token found in HTTP_AUTHORIZATION");
            return $matches[1];
        }
    }
    
    error_log("Token not found anywhere");
    return null;
}

$token = getTokenFromRequest();

if (!$token) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Token not provided"]);
    exit;
}

try {
    $decoded = JWT::decode($token, new Key($secret_key, 'HS256'));
    $user_id = $decoded->id;
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Token Invalid: " . $e->getMessage()
    ]);
    exit;
}

$sql = "SELECT 
            ci.id,
            p.name,
            p.images,
            ci.qty,
            p.promo,
            (ci.qty * p.promo) as total
        FROM cart_items ci
        JOIN carts c ON ci.cart_id = c.id
        JOIN product_items p ON ci.product_id = p.id
        WHERE c.user_id = ? AND c.status = 'active'
        ORDER BY ci.id DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Query Error: " . $conn->error]);
    exit;
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
$grand_total = 0;

while ($row = $result->fetch_assoc()) {
    $items[] = $row;
    $grand_total += floatval($row['total']);
}

echo json_encode([
    "success" => true,
    "items" => $items,
    "grand_total" => $grand_total,
    "item_count" => count($items)
]);
?>