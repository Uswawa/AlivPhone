<?php
session_start();
include '../../db_connect.php';
header('Content-Type: application/json');

if(!isset($_SESSION['id'])){
    echo json_encode(['count'=>0]);
    exit;
}

$user_id = $_SESSION['id'];
$stmt = $conn->prepare("SELECT SUM(quantity) AS total FROM cart WHERE user_id=? AND status='active'");
$stmt->execute([$user_id]);
$total = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

echo json_encode(['count'=>$total]);
exit;
?>
