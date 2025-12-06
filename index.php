<?php
session_start();
include 'db_connect.php';
$cartCount = 0;
if(isset($_SESSION['id'])){
    $stmt = $conn->prepare("SELECT SUM(quantity) FROM cart WHERE user_id=? AND status='active'");
    $stmt->execute([$_SESSION['id']]);
    $cartCount = (int)$stmt->fetchColumn();
}
/* ============================
   TOP 1 MOST POPULAR PRODUCT
   ============================ */
$topPopular = $conn->query("
    SELECT p.*, b.name AS brand_name, COALESCE(SUM(oi.quantity),0) AS total_sold
    FROM products p
    JOIN brands b ON p.brand_id = b.id
    LEFT JOIN order_items oi ON oi.product_id = p.id
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

if($topPopular && $topPopular['discount_percent'] > 0){
    $topPopular['discount_price'] = $topPopular['price'] * (1 - $topPopular['discount_percent']/100);
}

/* ============================
   TOP 1 HIGHEST DISCOUNT
   ============================ */
$topDiscount = $conn->query("
    SELECT p.*, b.name AS brand_name
    FROM products p
    JOIN brands b ON p.brand_id = b.id
    ORDER BY discount_percent DESC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

if($topDiscount && $topDiscount['discount_percent'] > 0){
    $topDiscount['discount_price'] = $topDiscount['price'] * (1 - $topDiscount['discount_percent']/100);
}

/* ============================
   TOP 1 HIGHEST RATING
   ============================ */
$topRating = $conn->query("
    SELECT p.*, b.name AS brand_name, 
           COALESCE(AVG(r.rating),0) AS average_rating
    FROM products p
    JOIN brands b ON p.brand_id = b.id
    LEFT JOIN reviews r ON r.product_id = p.id
    GROUP BY p.id
    ORDER BY average_rating DESC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

if($topRating && $topRating['discount_percent'] > 0){
    $topRating['discount_price'] = $topRating['price'] * (1 - $topRating['discount_percent']/100);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>AlivPhone</title>
<link rel="stylesheet" href="CSS/customer.css">
<style>
.ribbon {
    width: 80px;
    background: red;
    color: white;
    position: absolute;
    top: 10px;
    left: -20px;
    padding: 5px;
    transform: rotate(-45deg);
    text-align: center;
    font-size: 12px;
    font-weight: bold;
}
.wrapper {
    display: flex;
    gap: 20px;
    margin: 40px auto;
    max-width: 900px;
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0px 2px 8px rgba(0,0,0,0.1);
    position: relative;
}
.product-img img { border-radius: 12px; }
.product-info h1 { margin: 0; }
.product-price-btn button {
    padding: 12px 18px;
    background: #121212;
    color: #fff;
    border-radius: 6px;
    cursor: pointer;
}
</style>
</head>
<body>

<header class="topbar">
    <div class="brand">AlivPhone</div>
<nav class="nav">
    <a href="index.php">Home</a>
    <a href="Customer/Product/cProduct.php">Products</a>
    <a href="#">Contact</a>
    <?php if(isset($_SESSION['id'])): ?>
        <a href="cProfile.php">Profile</a>
        <a href="cAddtoCart.php">Cart <span id="cart-count" style="color:red;"><?= $cartCount ?></span></a>
    <?php else: ?>
        <a href="login.php">Sign In</a>
    <?php endif; ?>
</nav>

</header>

<!-- HERO -->
<section id="hero">
    <video autoplay muted loop id="bg-video">
        <source src="Video/phoneShowcase.mp4" type="video/mp4">
    </video>
    <div class="hero-content">
        <h1 class="neonText">AlivPhone</h1>
        <a href="cProduct.php" class="btn">Explore</a>
    </div>
</section>

<!-- MOST POPULAR -->
<section id="top-popular">
<h2 style="text-align:center;margin:30px 0;font-size:32px;">🔥 Most Popular</h2>
<?php if($topPopular): ?>
<div class="wrapper">
    <?php if($topPopular['discount_percent']>0): ?>
        <div class="ribbon"><?= $topPopular['discount_percent']; ?>% OFF</div>
    <?php endif; ?>
    <div class="product-img">
        <img src="Picture/<?= htmlspecialchars($topPopular['image']); ?>" height="300" width="230">
    </div>
    <div class="product-info">
        <h1><?= htmlspecialchars($topPopular['name']); ?></h1>
        <h2><?= htmlspecialchars($topPopular['brand_name']); ?></h2>
        <p><?= htmlspecialchars($topPopular['description']); ?></p>
        <div class="product-price-btn">
            <?php if(isset($topPopular['discount_price'])): ?>
                <p><span style="text-decoration:line-through;"><?= number_format($topPopular['price'],2); ?></span> PHP</p>
                <p style="font-size:22px;font-weight:bold;"><?= number_format($topPopular['discount_price'],2); ?> PHP</p>
            <?php else: ?>
                <p><?= number_format($topPopular['price'],2); ?> PHP</p>
            <?php endif; ?>
            <a href="cViewDetails.php?id=<?= $topPopular['id']; ?>"><button>Buy Now</button></a>
        </div>
    </div>
</div>
<?php endif; ?>
</section>

<!-- HIGHEST DISCOUNT -->
<section id="top-discount">
<h2 style="text-align:center;margin:30px 0;font-size:32px;">💸 Biggest Discount</h2>
<?php if($topDiscount): ?>
<div class="wrapper">
    <?php if($topDiscount['discount_percent']>0): ?>
        <div class="ribbon"><?= $topDiscount['discount_percent']; ?>% OFF</div>
    <?php endif; ?>
    <div class="product-img">
        <img src="Picture/<?= htmlspecialchars($topDiscount['image']); ?>" height="300" width="230">
    </div>
    <div class="product-info">
        <h1><?= htmlspecialchars($topDiscount['name']); ?></h1>
        <p><?= htmlspecialchars($topDiscount['description']); ?></p>
        <div class="product-price-btn">
            <?php if(isset($topDiscount['discount_price'])): ?>
                <p><span style="text-decoration:line-through;"><?= number_format($topDiscount['price'],2); ?></span> PHP</p>
                <p style="font-size:22px;font-weight:bold;"><?= number_format($topDiscount['discount_price'],2); ?> PHP</p>
            <?php else: ?>
                <p><?= number_format($topDiscount['price'],2); ?> PHP</p>
            <?php endif; ?>
            <a href="cViewDetails.php?id=<?= $topDiscount['id']; ?>"><button>Buy Now</button></a>
        </div>
    </div>
</div>
<?php endif; ?>
</section>

<!-- HIGHEST RATING -->
<section id="top-rating">
<h2 style="text-align:center;margin:30px 0;font-size:32px;">⭐ Highest Rated</h2>
<?php if($topRating): ?>
<div class="wrapper">
    <?php if($topRating['discount_percent']>0): ?>
        <div class="ribbon"><?= $topRating['discount_percent']; ?>% OFF</div>
    <?php endif; ?>
    <div class="product-img">
        <img src="Picture/<?= htmlspecialchars($topRating['image']); ?>" height="300" width="230">
    </div>
    <div class="product-info">
        <h1><?= htmlspecialchars($topRating['name']); ?></h1>
        <p><?= htmlspecialchars($topRating['description']); ?></p>
        <div class="product-price-btn">
            <?php if(isset($topRating['discount_price'])): ?>
                <p><span style="text-decoration:line-through;"><?= number_format($topRating['price'],2); ?></span> PHP</p>
                <p style="font-size:22px;font-weight:bold;"><?= number_format($topRating['discount_price'],2); ?> PHP</p>
            <?php else: ?>
                <p><?= number_format($topRating['price'],2); ?> PHP</p>
            <?php endif; ?>
            <a href="cViewDetails.php?id=<?= $topRating['id']; ?>"><button>Buy Now</button></a>
        </div>
    </div>
</div>
<?php endif; ?>
</section>

<footer class="footer">
    <div class="footer-grid">
        <div><div class="logo-mini"></div></div>
        <div class="links"><strong>Social Media</strong><a href="#">Facebook</a><a href="#">Instagram</a><a href="#">Tiktok</a></div>
        <div class="links"><strong>Explore</strong><a href="index.php">Home</a><a href="cProduct.php">Product</a><a href="#">Contact</a></div>
        <div class="links"><strong>Resources</strong><a href="#">Blog</a><a href="#">Support</a></div>
    </div>
</footer>

</body>
</html>
