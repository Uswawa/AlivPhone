<?php
session_start();
include '../../db_connect.php';
header('Content-Type: application/json');

// Must be logged in
if(!isset($_SESSION['id'])){
    echo json_encode(['status'=>'error','msg'=>'Please log in first.']);
    exit;
}

$user_id = $_SESSION['id'];
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$quantity = isset($_POST['quantity']) ? max(1,(int)$_POST['quantity']) : 1;
$color = $_POST['color'] ?? null;

// Validate product
if(!$product_id){
    echo json_encode(['status'=>'error','msg'=>'Invalid product.']);
    exit;
}

// Validate color
if(!$color){
    echo json_encode(['status'=>'error','msg'=>'Please select a color.']);
    exit;
}

// Check stock for this color
$stmt = $conn->prepare("SELECT quantity FROM product_colors WHERE product_id=? AND color_name=?");
$stmt->execute([$product_id, $color]);
$stock = $stmt->fetchColumn();

if($stock === false){
    echo json_encode(['status'=>'error','msg'=>'Selected color not found.']);
    exit;
}

// Check quantity vs stock
if($quantity > $stock){
    echo json_encode(['status'=>'error','msg'=>"Only $stock item(s) available for this color."]);
    exit;
}

// Check if already in cart
$stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id=? AND product_id=? AND color=? AND status='active'");
$stmt->execute([$user_id, $product_id, $color]);
$cartItem = $stmt->fetch(PDO::FETCH_ASSOC);

try {
    if($cartItem){
        // Update quantity without exceeding stock
        $newQty = min($cartItem['quantity'] + $quantity, $stock);
        $stmt = $conn->prepare("UPDATE cart SET quantity=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$newQty, $cartItem['id']]);
    } else {
        // Insert new cart item
        $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity, color, status, created_at, updated_at) VALUES (?,?,?,?, 'active', NOW(), NOW())");
        $stmt->execute([$user_id, $product_id, $quantity, $color]);
    }

    echo json_encode(['status'=>'success','msg'=>'Added to cart successfully.']);
} catch (PDOException $e) {
    echo json_encode(['status'=>'error','msg'=>'Database error: '.$e->getMessage()]);
}
