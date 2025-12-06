<?php
session_start();
include '../../db_connect.php';

// Only admin can access
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../../login.php");
    exit;
}

// Validate inputs
$id = intval($_POST['id']);
$name = trim($_POST['name']);
$desc = trim($_POST['description']);
$price = floatval($_POST['price']);
$brand_id = intval($_POST['brand_id']); // NEW: brand

if($id > 0 && $name && $price >= 0 && $brand_id > 0){
    $params = [$name, $desc, $price, $brand_id];
    $sql = "UPDATE products SET name=?, description=?, price=?, brand_id=?";

    // Handle image upload
    if(isset($_FILES['image']) && $_FILES['image']['tmp_name']){
        $image = $_FILES['image']['name'];
        move_uploaded_file($_FILES['image']['tmp_name'], "../picture/$image");
        $sql .= ", image=?";
        $params[] = $image;
    }

    $sql .= " WHERE id=?";
    $params[] = $id;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
}

header("Location: aProduct.php");
exit;
