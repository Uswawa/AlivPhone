<?php
session_start();
include '../../db_connect.php';

if (!isset($_SESSION['id'])) {
    echo json_encode(['status' => 'error', 'msg' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['id'];
$review_id = isset($_POST['review_id']) ? (int)$_POST['review_id'] : 0;
$vote = $_POST['vote'] ?? '';

if (!$review_id || !in_array($vote, ['helpful', 'not_helpful'])) {
    echo json_encode(['status' => 'error', 'msg' => 'Invalid data']);
    exit;
}

// Check if user already voted for this review
$stmt = $conn->prepare("SELECT * FROM review_votes WHERE user_id = ? AND review_id = ?");
$stmt->execute([$user_id, $review_id]);
$existingVote = $stmt->fetch(PDO::FETCH_ASSOC);

if ($existingVote) {
    // Update vote if different
    if ($existingVote['vote'] !== $vote) {
        $stmt = $conn->prepare("UPDATE review_votes SET vote = ? WHERE id = ?");
        $stmt->execute([$vote, $existingVote['id']]);
    }
} else {
    // Insert new vote
    $stmt = $conn->prepare("INSERT INTO review_votes (user_id, review_id, vote) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $review_id, $vote]);
}

// Recalculate counts
$stmt = $conn->prepare("SELECT
    SUM(vote = 'helpful') AS helpful_count,
    SUM(vote = 'not_helpful') AS not_helpful_count
    FROM review_votes WHERE review_id = ?");
$stmt->execute([$review_id]);
$counts = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'status' => 'success',
    'helpful' => (int)$counts['helpful_count'],
    'not_helpful' => (int)$counts['not_helpful_count']
]);
