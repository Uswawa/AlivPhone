<?php
session_start();
include '../../db_connect.php';

// Only admin can update roles
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../../login.php");
    exit;
}

// Check form submission
if(isset($_POST['update_role'])){
    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $role = isset($_POST['role']) ? $_POST['role'] : '';

    // Validate role
    if($userId > 0 && in_array($role, ['admin','customer'])){
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->execute([$role, $userId]);
        header("Location: aUser.php");
        exit;
    } else {
        echo "Invalid input.";
        exit;
    }
}

// Fallback redirect
header("Location: aUser.php");
exit;
