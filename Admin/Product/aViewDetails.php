<?php
session_start();
include '../../db_connect.php';

// Admin access only
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../../login.php");
    exit;
}

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$productId) {
    header('Location: aProduct.php');
    exit;
}

// Fetch product
$stmt = $conn->prepare("
    SELECT products.*, brands.name AS brand_name
    FROM products
    JOIN brands ON products.brand_id = brands.id
    WHERE products.id = ?
");
$stmt->execute([$productId]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$p) {
    echo "Product not found.";
    exit;
}

// Calculate discounted price
$discountPercent = (int)$p['discount_percent'];
$discountedPrice = $p['price'];
if($discountPercent > 0){
    $discountedPrice = $p['price'] * (1 - $discountPercent/100);
}

// Fetch colors
$stmtColors = $conn->prepare("SELECT color_name, color_hex, image FROM product_colors WHERE product_id = ?");
$stmtColors->execute([$productId]);
$colors = $stmtColors->fetchAll(PDO::FETCH_ASSOC);

// Fetch reviews with helpful/not_helpful counts
$stmtReviews = $conn->prepare("
    SELECT r.*, u.full_name,
    SUM(CASE WHEN v.vote='helpful' THEN 1 ELSE 0 END) AS helpful,
    SUM(CASE WHEN v.vote='not_helpful' THEN 1 ELSE 0 END) AS not_helpful
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN review_votes v ON r.id = v.review_id
    WHERE r.product_id = ?
    GROUP BY r.id
    ORDER BY r.created_at DESC
");
$stmtReviews->execute([$productId]);
$reviews = $stmtReviews->fetchAll(PDO::FETCH_ASSOC);

// Fetch review media for each review
foreach ($reviews as &$rev) {
    $stmtMedia = $conn->prepare("SELECT media_type, media_url FROM review_media WHERE review_id = ?");
    $stmtMedia->execute([$rev['id']]);
    $rev['media'] = $stmtMedia->fetchAll(PDO::FETCH_ASSOC);
}
unset($rev);

// Helper for text color
function getTextColor($hex) {
    $hex = str_replace('#', '', $hex);
    if (strlen($hex) == 3) $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    $r = hexdec(substr($hex,0,2));
    $g = hexdec(substr($hex,2,2));
    $b = hexdec(substr($hex,4,2));
    return ($r*0.299 + $g*0.587 + $b*0.114) > 186 ? '#000' : '#fff';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= htmlspecialchars($p['name']) ?> - Admin</title>
<link rel="stylesheet" href="../customer.css">
<style>
.discount-price { color: red; font-weight: bold; margin-left:6px; }
.strike { text-decoration: line-through; color:#888; }
.review-box { border-bottom: 1px solid #eee; padding:8px 0; margin-bottom:6px; }
</style>
</head>
<body>

<header class="topbar">
    <div class="brand">AlivPhone (ADMIN)</div>
    <nav class="nav"><a href="aProduct.php">Products</a></nav>
</header>

<main class="container">
    <div class="product-left">
        <?php if(!empty($colors)): ?>
        <div class="left-thumbnails">
            <?php foreach($colors as $c):
                $img = htmlspecialchars($c['image'] ?: $p['image']);
            ?>
            <img src="../Picture/<?= $img ?>" data-img="<?= $img ?>">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="left-main-img">
            <img id="main-img" src="../Picture/<?= htmlspecialchars($p['image']) ?>" alt="">
        </div>
    </div>

    <div class="product-right">
        <h1><?= htmlspecialchars($p['name']) ?></h1>
        <div style="color:#888;font-size:14px"><?= htmlspecialchars($p['brand_name']) ?></div>

        <!-- Discounted price -->
        <div style="font-size:20px;font-weight:bold;">
            <?php if($discountPercent > 0): ?>
                <span class="strike">₱<?= number_format($p['price'],2) ?></span>
                <span class="discount-price">₱<?= number_format($discountedPrice,2) ?> (<?= $discountPercent ?>% off)</span>
            <?php else: ?>
                ₱<?= number_format($p['price'],2) ?>
            <?php endif; ?>
        </div>

        <!-- Edit/Delete for admin -->
        <div style="margin:12px 0;">
            <a href="editProduct.php?id=<?= $p['id'] ?>" 
                style="padding:6px 12px;background:#43cbff;color:#fff;border-radius:6px;text-decoration:none;">Edit</a>
            <a href="deleteProduct.php?id=<?= $p['id'] ?>" 
                onclick="return confirm('Are you sure you want to delete this product?');"
                style="padding:6px 12px;background:#ff4d4f;color:#fff;border-radius:6px;text-decoration:none;margin-left:6px;">Delete</a>
        </div>

        <!-- Colors -->
        <?php if(!empty($colors)): ?>
        <div>
            <strong>Color:</strong>
            <div class="color-choices" id="colors-<?= $p['id'] ?>">
                <?php foreach($colors as $i=>$c):
                    $hex = htmlspecialchars($c['color_hex'] ?? '#000');
                    $img = htmlspecialchars($c['image'] ?: $p['image']);
                    $name = htmlspecialchars($c['color_name']);
                    $textColor = getTextColor($hex);
                    $active = $i===0?'active':'';
                ?>
                <div class="color-choice <?= $active ?>" 
                        style="background:<?= $hex ?>; color:<?= $textColor ?>;"
                        data-img="<?= $img ?>"><?= $name ?></div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Description -->
        <div>
            <h3>Description</h3>
            <p><?= nl2br(htmlspecialchars($p['description'])) ?></p>
        </div>

        <!-- Reviews -->
        <div>
            <h3>Customer Reviews</h3>
            <?php if ($reviews): ?>
                <?php foreach ($reviews as $rev): ?>
                <div class="review-box" id="review-<?= $rev['id'] ?>">
                    <strong><?= htmlspecialchars($rev['full_name']) ?></strong>
                    <span style="color:gold"><?= str_repeat('★', $rev['rating']) ?></span>
                    <p><?= nl2br(htmlspecialchars($rev['comment'])) ?></p>

                    <?php if (!empty($rev['media'])): ?>
                        <?php foreach($rev['media'] as $m): ?>
                            <?php if ($m['media_type'] === 'video'): ?>
                                <video controls style="max-width:200px; display:block; margin-top:6px;">
                                    <source src="../uploads/<?= htmlspecialchars($m['media_url']) ?>" type="video/mp4">
                                </video>
                            <?php else: ?>
                                <img src="../uploads/<?= htmlspecialchars($m['media_url']) ?>" style="max-width:150px; display:block; margin-top:6px;">
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <small style="color:#888"><?= $rev['created_at'] ?></small>

                    <!-- Delete button -->
                    <div style="margin-top:6px;">
                        <button class="delete-review-btn" data-id="<?= $rev['id'] ?>" style="color:red;">Delete Review</button>
                        <button class="vote-btn" data-id="<?= $rev['id'] ?>" data-vote="helpful">
                            👍 Helpful (<span class="helpful-count"><?= (int)$rev['helpful'] ?></span>)
                        </button>
                        <button class="vote-btn" data-id="<?= $rev['id'] ?>" data-vote="not_helpful">
                            👎 Not Helpful (<span class="not-helpful-count"><?= (int)$rev['not_helpful'] ?></span>)
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color:#888">No reviews yet.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
// Thumbnail hover changes main image
document.querySelectorAll('.left-thumbnails img').forEach(thumb=>{
    thumb.addEventListener('mouseenter',()=>document.getElementById('main-img').src='../Picture/'+thumb.dataset.img);
});

// Color choice click
document.querySelectorAll('.color-choice').forEach(choice=>{
    choice.addEventListener('click',function(){
        document.getElementById('main-img').src='../Picture/'+this.dataset.img;
        this.parentElement.querySelectorAll('.color-choice').forEach(c=>c.classList.remove('active'));
        this.classList.add('active');
    });
});

// Delete review
document.querySelectorAll('.delete-review-btn').forEach(btn=>{
    btn.addEventListener('click', function(){
        if(confirm('Are you sure you want to delete this review?')){
            const reviewId = this.dataset.id;
            fetch('deleteReview.php?id='+reviewId, { method:'GET' })
                .then(res=>res.text())
                .then(res=>{
                    document.getElementById('review-'+reviewId).remove();
                    alert('Review deleted.');
                });
        }
    });
});
</script>

</body>
</html>
