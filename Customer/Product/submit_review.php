<?php
session_start();
include '../../db_connect.php';

if (!isset($_SESSION['id'])) {
    header("Location: ../../login.php");
    exit;
}

$user_id   = $_SESSION['id'];
$product_id = (int)($_POST['product_id'] ?? 0);
$rating     = (int)($_POST['rating'] ?? 0);
$comment    = trim($_POST['comment'] ?? '');

if (!$product_id || $rating < 1 || $rating > 5 || empty($comment)) {
    die("Invalid review data.");
}

try {
    $conn->beginTransaction();

    // ✅ Insert review
    $stmt = $conn->prepare("
        INSERT INTO reviews (product_id, user_id, rating, comment)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$product_id, $user_id, $rating, $comment]);

    $review_id = $conn->lastInsertId();

    // ✅ Handle media upload (optional)
    if (!empty($_FILES['media']['name'])) {
        $file = $_FILES['media'];
        $allowed = ['jpg','jpeg','png','webp','mp4'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            throw new Exception("Invalid file type.");
        }

        if ($file['size'] > 10 * 1024 * 1024) { // 10MB limit
            throw new Exception("File too large.");
        }

        $uploadDir = "uploads/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $newName = time() . "_" . basename($file['name']);
        $target = $uploadDir . $newName;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new Exception("Upload failed.");
        }

        $mediaType = ($ext === 'mp4') ? 'video' : 'image';

        $stmtMedia = $conn->prepare("
            INSERT INTO review_media (review_id, media_type, media_url)
            VALUES (?, ?, ?)
        ");
        $stmtMedia->execute([$review_id, $mediaType, $newName]);
    }

    // ✅ Update average product rating
    $stmtAvg = $conn->prepare("
        UPDATE products 
        SET average_rating = (
            SELECT AVG(rating) FROM reviews WHERE product_id = ?
        )
        WHERE id = ?
    ");
    $stmtAvg->execute([$product_id, $product_id]);

    $conn->commit();

    header("Location: cViewProduct.php?id=$product_id&review=success");
    exit;

} catch (Exception $e) {
    $conn->rollBack();
    die("Review failed: " . $e->getMessage());
}
