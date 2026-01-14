<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, token, X-Auth-Token");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'vendor/autoload.php';
include "dbconnect.php";

use \Firebase\JWT\JWT;
use \Firebase\JWT\Key;

function getTokenFromRequest() {
    $data = json_decode(file_get_contents("php://input"), true);
    if (isset($data['token']) && !empty($data['token'])) {
        return $data['token'];
    }
    
    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (isset($headers['Authorization'])) {
            return str_replace('Bearer ', '', $headers['Authorization']);
        }
        if (isset($headers['token'])) {
            return $headers['token'];
        }
        if (isset($headers['X-Auth-Token'])) {
            return $headers['X-Auth-Token'];
        }
    }
    
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        return str_replace('Bearer ', '', $_SERVER['HTTP_AUTHORIZATION']);
    }
    if (isset($_SERVER['HTTP_TOKEN'])) {
        return $_SERVER['HTTP_TOKEN'];
    }
    if (isset($_SERVER['HTTP_X_AUTH_TOKEN'])) {
        return $_SERVER['HTTP_X_AUTH_TOKEN'];
    }
    
    return null;
}

function getUserIdFromToken($token) {
    $secret_key = "DELONIC_SECRET_KEY_123_YANG_AMAN_ANTI_HACK_HACK_NIH_BOS"; 
    
    try {
        $decoded = JWT::decode($token, new Key($secret_key, 'HS256'));
        return $decoded->id;
    } catch (Exception $e) {
        throw new Exception("Invalid token: " . $e->getMessage());
    }
}

try {
    $token = getTokenFromRequest();
    
    if (!$token) {
        http_response_code(401);
        echo json_encode([
            "success" => false, 
            "message" => "Token not provided"
        ]);
        exit;
    }
    
    $user_id = getUserIdFromToken($token);

    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['product_id'])) {
        throw new Exception("product_id wajib diisi");
    }

    $product_id = $data['product_id'];
    $qty = $data['qty'] ?? 1;

    $cart = $conn->prepare("SELECT id FROM carts WHERE user_id=? AND status='active'");
    $cart->bind_param("i", $user_id);
    $cart->execute();
    $cart->store_result();

    if ($cart->num_rows == 0) {
        $cart->close(); 
        
        $conn->query("INSERT INTO carts (user_id, status) VALUES ($user_id, 'active')");
        $cart_id = $conn->insert_id;
    } else {
        $cart->bind_result($cart_id);
        $cart->fetch();
        $cart->close();
    }

    $p = $conn->prepare("SELECT promo FROM product_items WHERE id=?");
    $p->bind_param("i", $product_id);
    $p->execute();
    $res_p = $p->get_result();
    
    if ($res_p->num_rows == 0) {
        $p->close();
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "Produk tidak ditemukan"]);
        exit;
    }

    $prod_data = $res_p->fetch_assoc();
    $promo = $prod_data['promo'];
    
    $p->close();

    $item = $conn->prepare("SELECT id, qty FROM cart_items WHERE cart_id=? AND product_id=?");
    $item->bind_param("ii", $cart_id, $product_id);
    $item->execute();
    $item->store_result();

    if ($item->num_rows > 0) {
        $item->bind_result($item_id, $old_qty);
        $item->fetch();
        $item->close();

        $new_qty = $old_qty + $qty;
        $conn->query("UPDATE cart_items SET qty=$new_qty WHERE id=$item_id");
    } else {
        $item->close();

        $stmt = $conn->prepare("INSERT INTO cart_items (cart_id, product_id, qty, promo) VALUES (?,?,?,?)");
        $stmt->bind_param("iiid", $cart_id, $product_id, $qty, $promo);
        $stmt->execute();
        $stmt->close();
    }

    echo json_encode([
        "success" => true,
        "message" => "Item berhasil ditambahkan ke keranjang"
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error: " . $e->getMessage()
    ]);
}