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

// Fetch user info
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch all orders of the user
$stmtOrders = $conn->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC");
$stmtOrders->execute([$user_id]);
$orders = $stmtOrders->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Order History</title>
<link rel="stylesheet" href="customer.css">
</head>
<body>
<header class="topbar">
    <div class="brand">AlivPhone - History</div>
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
            <a href="#" class="active">History</a>
            <a href="cArchive.php">Archive</a>
        </div>
    </aside>
    <section>
        <h2>Order History</h2>
        <?php if($orders): ?>
            <?php foreach($orders as $order): ?>
                <div style="border:1px solid #e6e6e8; padding:12px; margin-bottom:12px; border-radius:8px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                        <strong>Order #<?= $order['id'] ?></strong>
                        <span>Status: <?= $order['status'] ?></span>
                    </div>
                    <?php
                    // Fetch all items in this order
                    $stmtItems = $conn->prepare("
                        SELECT oi.*, p.name AS product_name, p.image AS product_image, p.price, p.discount_percent
                        FROM order_items oi
                        JOIN products p ON oi.product_id = p.id
                        WHERE oi.order_id = ?
                    ");
                    $stmtItems->execute([$order['id']]);
                    $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
                    ?>
                    <?php foreach($items as $item): 
                        $price = $item['price'];
                        if($item['discount_percent'] > 0){
                            $price = $price * (1 - $item['discount_percent']/100);
                        }
                        ?>
                        <div style="display:flex; gap:12px; margin-bottom:6px;">
                            <img src="Picture/<?= htmlspecialchars($item['product_image']) ?>" width="60" height="60" style="object-fit:cover; border:1px solid #ccc; border-radius:4px;">
                            <div>
                                <div><?= htmlspecialchars($item['product_name']) ?></div>
                                <div>Quantity: <?= $item['quantity'] ?></div>
                                <div>Price per item: ₱<?= number_format($price,2) ?></div>
                                <div>Total: ₱<?= number_format($price * $item['quantity'],2) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <small style="color:#888;">Ordered on: <?= $order['created_at'] ?></small>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:#888;">You have no past orders.</p>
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
