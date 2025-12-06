<?php
session_start();
include '../../db_connect.php';

// Admin access only
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../../login.php");
    exit;
}

// Validate user ID
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';

if($action === 'delete' && $userId > 0){
    // Optional: prevent admin from deleting themselves
    if($userId == $_SESSION['id']){
        echo "You cannot delete your own account.";
        exit;
    }

    // Delete related data if necessary (e.g., orders, reviews)
    $stmt = $conn->prepare("DELETE FROM orders WHERE user_id = ?");
    $stmt->execute([$userId]);

    $stmt = $conn->prepare("DELETE FROM reviews WHERE user_id = ?");
    $stmt->execute([$userId]);

    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$userId]);

    header("Location: aUser.php");
    exit;
}

// Fallback redirect
header("Location: aUser.php");
exit;
