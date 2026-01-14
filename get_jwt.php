<?php
require_once 'vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$secret_key = "DELONIC_SECRET_KEY_123_YANG_AMAN_ANTI_HACK_HACK_NIH_BOS";

function getTokenFromRequest() {
    if (isset($_GET['token']) && !empty($_GET['token'])) {
        error_log("Token found in GET parameter");
        return $_GET['token'];
    }
    
    if (isset($_POST['token']) && !empty($_POST['token'])) {
        error_log("Token found in POST parameter");
        return $_POST['token'];
    }
    
    $input = file_get_contents('php://input');
    if (!empty($input)) {
        $data = json_decode($input, true);
        if (isset($data['token']) && !empty($data['token'])) {
            error_log("Token found in JSON body");
            return $data['token'];
        }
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
        
        if (isset($headers['X-Auth-Token'])) {
            error_log("Token found in X-Auth-Token header");
            return $headers['X-Auth-Token'];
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

function getUserIdFromJWT() {
    global $secret_key;
    
    $token = getTokenFromRequest();
    
    if (!$token) {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Token not provided"]);
        exit;
    }
    
    try {
        $decoded = JWT::decode($token, new Key($secret_key, 'HS256'));
        
        if (isset($decoded->id)) {
            return $decoded->id;
        } else if (isset($decoded->user_id)) {
            return $decoded->user_id;
        } else {
            throw new Exception("User ID not found in token");
        }
        
    } catch (Exception $e) {
        http_response_code(401);
        echo json_encode([
            "success" => false,
            "message" => "Invalid token: " . $e->getMessage()
        ]);
        exit;
    }
}

function generateJWT($user_data) {
    global $secret_key;
    
    $issued_at = time();
    $expiration_time = $issued_at + (86400 * 7); 
    
    $payload = [
        'id' => $user_data['id'],
        'name' => $user_data['name'],
        'email' => $user_data['email'],
        'iat' => $issued_at,
        'exp' => $expiration_time
    ];
    
    return JWT::encode($payload, $secret_key, 'HS256');
}
?>