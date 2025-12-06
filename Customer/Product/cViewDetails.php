<?php
session_start();
include '../../db_connect.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$productId) {
    header('Location: ../../index.php');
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

// Fetch colors and stock
$stmtColors = $conn->prepare("SELECT color_name, color_hex, image, quantity FROM product_colors WHERE product_id = ?");
$stmtColors->execute([$productId]);
$colors = $stmtColors->fetchAll(PDO::FETCH_ASSOC);

// Compute total stock
$totalStock = array_sum(array_column($colors, 'quantity'));
$isOutOfStock = $totalStock <= 0;

// Fetch reviews
$stmtReviews = $conn->prepare("
    SELECT 
        r.*, 
        u.full_name,
        u.id AS user_id,
        m.media_type,
        m.media_url,
        SUM(v.vote='helpful') AS helpful,
        SUM(v.vote='not_helpful') AS not_helpful
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN review_media m ON r.id = m.review_id
    LEFT JOIN review_votes v ON r.id = v.review_id
    WHERE r.product_id = ?
    GROUP BY r.id
    ORDER BY r.created_at DESC
");
$stmtReviews->execute([$productId]);
$reviews = $stmtReviews->fetchAll(PDO::FETCH_ASSOC);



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
<title><?= htmlspecialchars($p['name']) ?> - AlivPhone</title>
<link rel="stylesheet" href="../../CSS/customer.css">
</head>
<body>

<header class="topbar">
    <div class="brand">AlivPhone</div>
<nav class="nav">
    <a href="../../index.php">Home</a>
    <a href="cProduct.php">Products</a>
    <a href="#">Contact</a>
    <?php if(isset($_SESSION['id'])): ?>
        <a href="../Profile/cProfile.php">Profile</a>
        <a href="../Profile/cAddtoCart.php">Cart <span id="cart-count" style="color:red;">0</span></a>
    <?php else: ?>
        <a href="../../login.php">Sign In</a>
    <?php endif; ?>
</nav>
</header>

<main class="container">
    <div class="product-left">
        <?php if (!empty($colors)): ?>
        <div class="left-thumbnails">
            <?php foreach ($colors as $c):
                $img = htmlspecialchars($c['image'] ?: $p['image']);
            ?>
            <img src="../../Picture/<?= $img ?>" data-img="<?= $img ?>">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="left-main-img">
            <img id="main-img" src="../../Picture/<?= htmlspecialchars($p['image']) ?>" alt="">
        </div>
    </div>

    <div class="product-right">
        <h1><?= htmlspecialchars($p['name']) ?></h1>
        <div style="color:#888;font-size:14px"><?= htmlspecialchars($p['brand_name']) ?></div>
        <div style="font-size:20px;font-weight:bold; position:relative;">
    <?php if(isset($p['discount_percent']) && $p['discount_percent'] > 0): 
        $discount_price = $p['price'] * (1 - $p['discount_percent']/100);
    ?>
        <div style="position:relative;">
            <div class="ribbon"><?= $p['discount_percent'] ?>% OFF</div>
            <span style="text-decoration:line-through; color:#888; font-size:18px;">₱<?= number_format($p['price'],2) ?></span>
            <span style="color:#111; font-size:22px; font-weight:bold; margin-left:8px;">₱<?= number_format($discount_price,2) ?></span>
        </div>
    <?php else: ?>
        ₱<?= number_format($p['price'],2) ?>
    <?php endif; ?>
</div>

        <!-- Colors -->
        <?php if (!empty($colors)): ?>
        <div>
            <strong>Color:</strong>
            <div class="color-choices" id="colors-<?= $p['id'] ?>">
                <?php foreach ($colors as $i => $c): 
                    $hex = htmlspecialchars($c['color_hex'] ?? '#000');
                    $img = htmlspecialchars($c['image'] ?: $p['image']);
                    $name = htmlspecialchars($c['color_name']);
                    $textColor = getTextColor($hex);
                    $active = $i === 0 ? 'active' : '';
                    $disabled = $c['quantity'] <= 0 ? 'disabled' : '';
                ?>
                <div class="color-choice <?= $active ?> <?= $disabled ?>" 
                        style="background:<?= $hex ?>; color:<?= $textColor ?>;"
                        data-img="<?= $img ?>"
                        data-stock="<?= $c['quantity'] ?>"
                        data-color="<?= $name ?>">
                        <?= $name ?><?= $c['quantity']<=0 ? ' (Out of Stock)' : '' ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Quantity & Add to Cart -->
        <div style="margin:12px 0;">
        <input type="number" id="qty" value="1" min="1" class="qty" style="width:60px;padding:6px" <?= $isOutOfStock ? 'disabled' : '' ?>>
        <?php if(isset($_SESSION['id'])): ?>
        <button id="addCartBtn" data-product="<?= $p['id'] ?>" <?= $isOutOfStock ? 'disabled' : '' ?>>
            <?= $isOutOfStock ? 'Out of Stock' : 'Add to Cart' ?>
        </button>
        <div class="success-msg" id="success-msg" style="color:green; display:none;">Added to cart!</div>
        <div class="error-msg" id="error-msg" style="color:red; display:none;"></div>
        <?php else: ?>
            <p><a href="../../login.php">Log in</a> to add to cart.</p>
        <?php endif; ?>
    </div>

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
                <div class="review-box">
                    <?php if (isset($_SESSION['id']) && $_SESSION['id'] == $rev['user_id']): ?>
    <button class="delete-review-btn" data-id="<?= $rev['id'] ?>" style="color:red; margin-left:12px;">Delete</button>
<?php endif; ?>

                    <strong><?= htmlspecialchars($rev['full_name']) ?></strong>
                    <span style="color:gold"><?= str_repeat('★', $rev['rating']) ?></span>
                    <p><?= nl2br(htmlspecialchars($rev['comment'])) ?></p>
                    <?php if (!empty($rev['media_url'])): ?>
                        <?php if ($rev['media_type'] === 'video'): ?>
                            <video controls>
                                <source src="uploads/<?= htmlspecialchars($rev['media_url']) ?>" type="video/mp4">
                            </video>
                        <?php else: ?>
                            <img src="uploads/<?= htmlspecialchars($rev['media_url']) ?>">
                        <?php endif; ?>
                    <?php endif; ?>

                    <small style="color:#888"><?= $rev['created_at'] ?></small>
                </div>
                <div style="margin-top:6px;">
<button class="vote-btn"
        data-id="<?= $rev['id'] ?>"
        data-vote="helpful">
👍 Helpful (<span class="helpful-count"><?= (int)($rev['helpful'] ?? 0) ?></span>)
</button>

<button class="vote-btn"
        data-id="<?= $rev['id'] ?>"
        data-vote="not_helpful">
👎 Not Helpful (<span class="not-helpful-count"><?= (int)($rev['not_helpful'] ?? 0) ?></span>)
</button>
</div>

                <?php endforeach; ?>
            <?php else: ?>
                <p style="color:#888">No reviews yet.</p>
            <?php endif; ?>
        </div>

        <!-- Submit Review -->
        <?php if (isset($_SESSION['id'])): ?>
        <form action="submit_review.php" method="post" enctype="multipart/form-data" style="margin-top:12px;">
            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
            <label>Rating:
                <select name="rating">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <option value="<?= $i ?>"><?= $i ?> star<?= $i > 1 ? 's' : '' ?></option>
                    <?php endfor; ?>
                </select>
            </label>
            <textarea name="comment" placeholder="Write a review..." required></textarea>
            <input type="file" name="media" accept="image/*,video/mp4">
            <button type="submit" style="margin-top:6px;padding:6px 12px;background:#111;color:#fff;border:none;border-radius:6px;">Submit</button>
        </form>
        <?php else: ?>
            <p><a href="../../login.php">Log in</a> to leave a review.</p>
        <?php endif; ?>
    </div>
</main>

<footer class="footer">
    <div class="footer-grid">
        <div><div class="logo-mini"></div></div>
        <div class="links"><strong>Social Media</strong><a href="#">Facebook</a><a href="#">Instagram</a><a href="#">Tiktok</a></div>
        <div class="links"><strong>Explore</strong><a href="../../index.php">Home</a><a href="cProduct.php">Product</a><a href="#">Contact</a></div>
        <div class="links"><strong>Resources</strong><a href="#">Blog</a><a href="#">Support</a></div>
    </div>
</footer>

<script>
// Thumbnail hover changes main image
document.querySelectorAll('.left-thumbnails img').forEach(thumb => {
    thumb.addEventListener('mouseenter', function() {
        document.getElementById('main-img').src = 'Picture/' + this.dataset.img;
    });
});

// Color selection
let selectedColorChoice = document.querySelector('.color-choice.active');
let selectedStock = selectedColorChoice ? parseInt(selectedColorChoice.dataset.stock) : 0;
let selectedColor = selectedColorChoice ? selectedColorChoice.dataset.color : null;

function updateQtyAndButton() {
    const qtyInput = document.getElementById('qty');
    const addBtn = document.getElementById('addCartBtn');
    qtyInput.value = 1;
    qtyInput.max = selectedStock;
    qtyInput.disabled = selectedStock <= 0;
    addBtn.disabled = selectedStock <= 0;
    addBtn.textContent = selectedStock <= 0 ? 'Out of Stock' : 'Add to Cart';
}

updateQtyAndButton();

document.querySelectorAll('.color-choice').forEach(choice => {
    if(choice.classList.contains('disabled')) choice.style.pointerEvents = 'none';
    choice.addEventListener('click', function() {
        document.getElementById('main-img').src = 'Picture/' + this.dataset.img;
        this.parentElement.querySelectorAll('.color-choice').forEach(c => c.classList.remove('active'));
        this.classList.add('active');
        selectedColorChoice = this;
        selectedStock = parseInt(this.dataset.stock);
        selectedColor = this.dataset.color;
        updateQtyAndButton();
    });
});

// Cart count fetch
function updateCartCount(){
    fetch('../Profile/get_cart_count.php')
    .then(res => res.json())
    .then(res => {
        document.getElementById('cart-count').textContent = res.count || 0;
    });
}
updateCartCount();

// Add to cart click
document.getElementById('addCartBtn')?.addEventListener('click', function() {
    const qtyInput = document.getElementById('qty');
    const qty = parseInt(qtyInput.value);

    if(!selectedColor || qty <= 0 || qty > selectedStock){
        alert(`Quantity must be between 1 and ${selectedStock}`);
        return;
    }

    const data = new FormData();
    data.append('product_id', this.dataset.product);
    data.append('quantity', qty);
    data.append('color', selectedColor);

    fetch('../Profile/add_to_cart.php', {
        method: 'POST',
        body: data
    })
    .then(res => res.json())
    .then(res => {
        if(res.status === 'success'){
            document.getElementById('success-msg').style.display = 'block';
            document.getElementById('error-msg').style.display = 'none';
            updateCartCount();
        } else {
            document.getElementById('success-msg').style.display = 'none';
            document.getElementById('error-msg').style.display = 'block';
            document.getElementById('error-msg').textContent = res.msg || 'Error adding to cart.';
        }
    })
    .catch(err => {
        document.getElementById('success-msg').style.display = 'none';
        document.getElementById('error-msg').style.display = 'block';
        document.getElementById('error-msg').textContent = 'Error adding to cart.';
    });
});

// Voting
document.querySelectorAll('.vote-btn').forEach(button => {
    button.addEventListener('click', function() {
        const reviewId = this.dataset.id;
        const vote = this.dataset.vote;

        fetch('vote_review.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `review_id=${encodeURIComponent(reviewId)}&vote=${encodeURIComponent(vote)}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                // Update counts in buttons
                const reviewDiv = document.querySelector(`.vote-btn[data-id="${reviewId}"]`).parentElement;
                reviewDiv.querySelector('.helpful-count').textContent = data.helpful;
                reviewDiv.querySelector('.not-helpful-count').textContent = data.not_helpful;
            } else {
                alert(data.msg || 'Failed to vote.');
            }
        })
        .catch(() => alert('Failed to vote.'));
    });
});

// Deleting reviews
document.querySelectorAll('.delete-review-btn').forEach(button => {
    button.addEventListener('click', function() {
        if (!confirm('Are you sure you want to delete this review?')) return;

        const reviewId = this.dataset.id;
        fetch('delete_review.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `review_id=${encodeURIComponent(reviewId)}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                // Remove review from DOM
                this.closest('.review-box').nextElementSibling.remove(); // remove vote buttons div
                this.closest('.review-box').remove();
            } else {
                alert(data.msg || 'Failed to delete review.');
            }
        })
        .catch(() => alert('Failed to delete review.'));
    });
});

</script>

</body>
</html>
