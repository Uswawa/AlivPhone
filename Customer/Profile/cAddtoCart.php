<?php
session_start();
include '../../db_connect.php';

// Must be logged in
if(!isset($_SESSION['id'])){
    header("Location: ../../login.php");
    exit;
}

$user_id = $_SESSION['id'];

// Cart count for header
$cartCount = 0;
$stmtCount = $conn->prepare("SELECT SUM(quantity) FROM cart WHERE user_id=? AND status='active'");
$stmtCount->execute([$user_id]);
$cartCount = (int)$stmtCount->fetchColumn();

// =====================
// Handle cart updates
// =====================
if(isset($_POST['update_cart'])){
    foreach($_POST['quantities'] as $cart_id => $qty){
        $qty = max(1, (int)$qty); // minimum 1
        $stmt = $conn->prepare("UPDATE cart SET quantity=?, updated_at=NOW() WHERE id=? AND user_id=?");
        $stmt->execute([$qty, $cart_id, $user_id]);
    }
    header("Location: cAddtoCart.php");
    exit;
}

// =====================
// Remove item (soft delete)
// =====================
if(isset($_GET['remove']) && is_numeric($_GET['remove'])){
    $stmt = $conn->prepare("UPDATE cart SET status='deleted', updated_at=NOW() WHERE id=? AND user_id=?");
    $stmt->execute([$_GET['remove'], $user_id]);
    header("Location: cAddtoCart.php");
    exit;
}

// =====================
// Fetch active cart items
// =====================
$stmtCart = $conn->prepare("
    SELECT c.*, p.name, p.price, p.discount_percent, p.image AS main_image, 
           pc.image AS color_image, pc.color_name
    FROM cart c
    JOIN products p ON c.product_id = p.id
    LEFT JOIN product_colors pc ON pc.product_id = p.id AND pc.color_name = c.color
    WHERE c.user_id = ? AND c.status='active'
");
$stmtCart->execute([$user_id]);
$cartItems = $stmtCart->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Cart</title>
<link rel="stylesheet" href="customer.css">
<style>
section { flex:1; background:#fff; padding:20px; border-radius:10px; border:1px solid #e6e6e8; }
table { width:100%; border-collapse:collapse; margin-top:12px; }
th, td { border:1px solid #e6e6e8; padding:8px; text-align:center; }
th { background:#f0f0f0; }
img { width:50px; height:50px; object-fit:cover; border-radius:6px; }
input.qty { width:50px; text-align:center; }
button.remove { padding:4px 8px; background:red; color:#fff; border:none; border-radius:4px; cursor:pointer; }
button.update { padding:8px 16px; background:#111; color:#fff; border:none; border-radius:6px; cursor:pointer; margin-top:10px; }
</style>
</head>
<body>

<header class="topbar">
    <div class="brand">AlivPhone - Profile</div>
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
            <a href="cAddtoCart.php" class="active">My Cart</a>
            <a href="cHistory.php">History</a>
            <a href="cArchive.php">Archive</a>
        </div>
    </aside>
    <section>
        <h2>My Cart</h2>
        <?php if($cartItems): ?>
        <form method="post">
        <table>
            <tr>
                <th>Product</th>
                <th>Color</th>
                <th>Image</th>
                <th>Price</th>
                <th>Discount %</th>
                <th>Discounted Price</th>
                <th>Quantity</th>
                <th>Total</th>
                <th>Action</th>
            </tr>
            <?php $grandTotal = 0; ?>
            <?php foreach($cartItems as $item):
                $discounted = $item['price'] * (1 - $item['discount_percent']/100);
                $total = $discounted * $item['quantity'];
                $grandTotal += $total;
                $displayImage = $item['color_image'] ?: $item['main_image'];
            ?>
            <tr>
                <td><?= htmlspecialchars($item['name']) ?></td>
                <td><?= htmlspecialchars($item['color_name']) ?></td>
                <td><img src="Picture/<?= htmlspecialchars($displayImage) ?>" alt=""></td>
                <td>₱<?= number_format($item['price'],2) ?></td>
                <td><?= $item['discount_percent'] ?>%</td>
                <td>₱<?= number_format($discounted,2) ?></td>
                <td><input type="number" name="quantities[<?= $item['id'] ?>]" value="<?= $item['quantity'] ?>" min="1" class="qty"></td>
                <td>₱<?= number_format($total,2) ?></td>
                <td><a href="?remove=<?= $item['id'] ?>"><button type="button" class="remove">Remove</button></a></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <th colspan="7" style="text-align:right">Grand Total:</th>
                <th colspan="2">₱<?= number_format($grandTotal,2) ?></th>
            </tr>
        </table>
        <button type="submit" name="update_cart" class="update">Update Quantities</button>
        </form>
        <?php else: ?>
            <p>No items in cart.</p>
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
