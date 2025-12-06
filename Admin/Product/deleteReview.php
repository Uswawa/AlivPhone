<?php
session_start();
include '../../db_connect.php';

// Admin access only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo "Access denied.";
    exit;
}

// Validate review ID
$reviewId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$reviewId) {
    http_response_code(400);
    echo "Invalid review ID.";
    exit;
}

// Delete review media first (optional: delete files from server)
$stmtMedia = $conn->prepare("SELECT media_url FROM review_media WHERE review_id = ?");
$stmtMedia->execute([$reviewId]);
$mediaFiles = $stmtMedia->fetchAll(PDO::FETCH_ASSOC);
foreach ($mediaFiles as $file) {
    $filePath = "../uploads/" . $file['media_url'];
    if (file_exists($filePath)) {
        @unlink($filePath); // delete file safely
    }
}

// Delete review media from DB
$stmt = $conn->prepare("DELETE FROM review_media WHERE review_id = ?");
$stmt->execute([$reviewId]);

// Delete review votes
$stmt = $conn->prepare("DELETE FROM review_votes WHERE review_id = ?");
$stmt->execute([$reviewId]);

// Delete review itself
$stmt = $conn->prepare("DELETE FROM reviews WHERE id = ?");
$success = $stmt->execute([$reviewId]);

if ($success) {
    echo "Review deleted successfully.";
} else {
    http_response_code(500);
    echo "Failed to delete review.";
}
?>
