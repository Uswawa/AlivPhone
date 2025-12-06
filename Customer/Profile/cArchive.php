<?php
session_start();
include '../../db_connect.php';
$cartCount = 0;
if(isset($_SESSION['id'])){
    $stmt = $conn->prepare("SELECT SUM(quantity) FROM cart WHERE user_id=? AND status='active'");
    $stmt->execute([$_SESSION['id']]);
    $cartCount = (int)$stmt->fetchColumn();
}
if(!isset($_SESSION['id'])){
    header("Location: ../../login.php");
    exit;
}

$user_id = $_SESSION['id'];

// Handle restore action
if(isset($_GET['restore']) && is_numeric($_GET['restore'])){
    $stmt = $conn->prepare("UPDATE cart SET status='active', updated_at=NOW() WHERE id=? AND user_id=?");
    $stmt->execute([$_GET['restore'], $user_id]);
    header("Location: cArchive.php");
    exit;
}

// Handle permanent delete action
if(isset($_GET['delete']) && is_numeric($_GET['delete'])){
    $stmt = $conn->prepare("DELETE FROM cart WHERE id=? AND user_id=?");
    $stmt->execute([$_GET['delete'], $user_id]);
    header("Location: cArchive.php");
    exit;
}

// Fetch archived/deleted cart items
$stmt = $conn->prepare("
    SELECT c.*, p.name, p.price, p.discount_percent, p.image 
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ? AND c.status = 'deleted'
    ORDER BY c.updated_at DESC
");
$stmt->execute([$user_id]);
$archivedItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Deleted Cart Items</title>
<link rel="stylesheet" href="customer.css">
</head>
<body>
<header class="topbar">
    <div class="brand">AlivPhone - Archive</div>
    <nav class="nav">
        <a href="../../index.php">Home</a>
        <a href="../Product/cProduct.php">Products</a>
        <a href="#">Contact</a>
        <a href="cProfile.php">Profile</a>
        <a href="cAddtoCart.php">Cart <span id="cart-count" style="color:red;"><?= $cartCount ?></span></a>
    </nav>
</header>

<main class="container">
    <aside class="sidebar">
        <div class="brand-list">
            <a href="cProfile.php">Personal Information</a>
            <a href="cAddtoCart.php">My Cart</a>
            <a href="cHistory.php">History</a>
            <a href="cArchive.php" class="active">Archive</a>
        </div>
    </aside>
    <section>
        <h2>Archived Cart Items</h2>
        <?php if($archivedItems): ?>
            <?php foreach($archivedItems as $item): 
                $price = $item['price'];
                if($item['discount_percent'] > 0){
                    $price = $price * (1 - $item['discount_percent']/100);
                }
            ?>
            <div style="display:flex; gap:12px; border:1px solid #e6e6e8; padding:12px; margin-bottom:12px; border-radius:8px; align-items:center;">
                <img src="Picture/<?= htmlspecialchars($item['image']) ?>" width="80" height="80" style="object-fit:cover; border:1px solid #ccc; border-radius:4px;">
                <div style="flex:1;">
                    <div><strong><?= htmlspecialchars($item['name']) ?></strong></div>
                    <div>Quantity: <?= $item['quantity'] ?></div>
                    <div>Price per item: ₱<?= number_format($price,2) ?></div>
                    <div>Total: ₱<?= number_format($price * $item['quantity'],2) ?></div>
                    <small style="color:#888;">Removed on: <?= $item['updated_at'] ?></small>
                </div>
                <div style="display:flex; flex-direction:column; gap:6px;">
                    <a href="?restore=<?= $item['id'] ?>" style="display:inline-block;padding:6px 12px;background:#111;color:#fff;border-radius:6px;text-decoration:none;text-align:center;">Restore</a>
                    <a href="?delete=<?= $item['id'] ?>" style="display:inline-block;padding:6px 12px;background:#c00;color:#fff;border-radius:6px;text-decoration:none;text-align:center;" onclick="return confirm('Are you sure you want to permanently delete this item?');">Delete Permanently</a>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:#888;">No archived items.</p>
        <?php endif; ?>
    </section>
</main>

<footer class="footer">
    <div class="footer-grid">
        <div><div class="logo-mini"></div></div>
        <div class="links"><strong>Social Media</strong><a href="#">Facebook</a><a href="#">Instagram</a><a href="#">Tiktok</a></div>
        <div class="links"><strong>Explore</strong><a href="../../index.php">Home</a><a href="../Product/cProduct.php">Product</a><a href="#">Contact</a></div>
        <div class="links"><strong>Resources</strong><a href="#">Blog</a><a href="#">Support</a></div>
    </div>
</footer>
</body>
</html>
