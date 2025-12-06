<?php
session_start();
include '../../db_connect.php';

if (!isset($_SESSION['id'])) {
    echo json_encode(['status' => 'error', 'msg' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['id'];
$review_id = isset($_POST['review_id']) ? (int)$_POST['review_id'] : 0;

if (!$review_id) {
    echo json_encode(['status' => 'error', 'msg' => 'Invalid review ID']);
    exit;
}

// Verify review belongs to logged in user
$stmt = $conn->prepare("SELECT * FROM reviews WHERE id = ? AND user_id = ?");
$stmt->execute([$review_id, $user_id]);
$review = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$review) {
    echo json_encode(['status' => 'error', 'msg' => 'Review not found or access denied']);
    exit;
}

// Delete associated media if needed
$stmt = $conn->prepare("SELECT media_url FROM review_media WHERE review_id = ?");
$stmt->execute([$review_id]);
$media = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($media as $m) {
    $file = __DIR__ . '/uploads/' . $m['media_url'];
    if (file_exists($file)) unlink($file);
}

// Delete media entries
$stmt = $conn->prepare("DELETE FROM review_media WHERE review_id = ?");
$stmt->execute([$review_id]);

// Delete votes for review
$stmt = $conn->prepare("DELETE FROM review_votes WHERE review_id = ?");
$stmt->execute([$review_id]);

// Delete review
$stmt = $conn->prepare("DELETE FROM reviews WHERE id = ?");
$stmt->execute([$review_id]);

echo json_encode(['status' => 'success']);
