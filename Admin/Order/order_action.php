<?php
session_start();
include '../../db_connect.php';

// Admin access only
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../../login.php");
    exit;
}

// Validate order ID
$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if(!$orderId){
    header("Location: aOrder.php");
    exit;
}

// Check action
$action = isset($_GET['action']) ? $_GET['action'] : '';

if($action === 'delete'){
    // Delete order items first
    $stmt = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
    $stmt->execute([$orderId]);

    // Delete the order
    $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);

    header("Location: aOrder.php");
    exit;
}

// Optional: update status via POST
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])){
    $newStatus = $_POST['status'];
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$newStatus, $orderId]);
    echo "success"; // for AJAX
    exit;
}

// Fallback redirect
header("Location: aOrder.php");
exit;
