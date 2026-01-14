<?php
header("Content-Type: application/json");
include "dbconnect.php";
include "get_jwt.php";

$user_id = getUserIdFromJWT();
$data = json_decode(file_get_contents("php://input"), true);

$item_id = $data['item_id'];

$stmt = $conn->prepare(
    "DELETE ci FROM cart_items ci
     JOIN carts c ON ci.cart_id = c.id
     WHERE ci.id=? AND c.user_id=?"
);

$stmt->bind_param("ii", $item_id, $user_id);
$stmt->execute();

echo json_encode([
    "success" => true,
    "message" => "Item removed"
]);
