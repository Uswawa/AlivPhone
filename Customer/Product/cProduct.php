<?php
session_start();
include '../../db_connect.php';
$cartCount = 0;
if(isset($_SESSION['id'])){
    $stmt = $conn->prepare("SELECT SUM(quantity) FROM cart WHERE user_id=? AND status='active'");
    $stmt->execute([$_SESSION['id']]);
    $cartCount = (int)$stmt->fetchColumn();
}
// Fetch all brands
$brandStmt = $conn->query("SELECT id, name FROM brands ORDER BY name ASC");
$brands = $brandStmt->fetchAll(PDO::FETCH_ASSOC);

// Params from query
$sort = $_GET['sort'] ?? "date_desc";
$brandFilter = isset($_GET['brand']) && is_numeric($_GET['brand']) ? (int)$_GET['brand'] : null;
$searchQ = trim($_GET['q'] ?? '');

// Sort SQL
$sortSQL = match($sort) {
    "price_asc"  => "ORDER BY products.price ASC",
    "price_desc" => "ORDER BY products.price DESC",
    "date_asc"   => "ORDER BY products.created_at ASC",
    default      => "ORDER BY products.created_at DESC"
};

// Build query
$sql = "
    SELECT products.*, brands.name AS brand_name
    FROM products
    JOIN brands ON products.brand_id = brands.id
    WHERE 1=1
";

$params = [];

// brand filter
if ($brandFilter) {
    $sql .= " AND products.brand_id = ?";
    $params[] = $brandFilter;
}

// search filter
if ($searchQ !== '') {
    $sql .= " AND (products.name LIKE ? OR products.description LIKE ?)";
    $like = '%' . $searchQ . '%';
    $params[] = $like;
    $params[] = $like;
}

// append sort
$sql .= " " . $sortSQL . " LIMIT 500";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// helper for query strings
function qs(array $overrides = []) {
    $base = $_GET;
    foreach ($overrides as $k => $v) {
        if ($v === null) unset($base[$k]);
        else $base[$k] = $v;
    }
    return htmlspecialchars(http_build_query($base));
}

// fetch stock for all products
$stockStmt = $conn->query("SELECT product_id, SUM(quantity) AS total_stock FROM product_colors GROUP BY product_id");
$stockData = $stockStmt->fetchAll(PDO::FETCH_KEY_PAIR); // product_id => total_stock
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Dynamic Product Grid</title>
<link rel="stylesheet" href="../../CSS/customer.css">
<style>
.card.out-of-stock {
    opacity: 0.5;
    pointer-events: none;
}
.card.out-of-stock .view-btn {
    background:#888;
    cursor: not-allowed;
    text-decoration: none;
}
</style>
</head>
<body>

<header class="topbar">
    <div class="brand">AlivPhone</div>
    <nav class="nav">
        <a href="../../index.php">Home</a>
        <a href="cProduct.php">Products</a>
        <a href="#">Contact</a>
        <a href="../Profile/cProfile.php">Profile</a>
        <a href="../Profile/cAddtoCart.php">Cart <span id="cart-count" style="color:red;"><?= $cartCount ?></span></a>
    </nav>
</header>

<main class="container1">
    <aside class="sidebar">
        <h4>Brands</h4>
        <div class="brand-list">
            <a href="?<?= qs(['brand'=>null]) ?>" class="<?= $brandFilter ? '' : 'active' ?>">All brands</a>
            <?php foreach($brands as $b):
                $active = ($brandFilter && $brandFilter == $b['id']) ? 'active' : '';
            ?>
            <a href="?<?= qs(['brand'=>$b['id']]) ?>" class="<?= $active ?>"><?= htmlspecialchars($b['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <h4 style="margin-top:20px;">Sort by</h4>
        <div class="sorts">
            <a href="?<?= qs(['sort'=>'date_desc']) ?>" class="pill <?= $sort=='date_desc' ? 'active':'' ?>">Newest</a>
            <a href="?<?= qs(['sort'=>'price_asc']) ?>" class="pill <?= $sort=='price_asc' ? 'active':'' ?>">Price ↑</a>
            <a href="?<?= qs(['sort'=>'price_desc']) ?>" class="pill <?= $sort=='price_desc' ? 'active':'' ?>">Price ↓</a>
        </div>
    </aside>

    <section>
        <div class="toolbar">
            <div class="search-wrap">
                <form method="get" style="width:100%;display:flex">
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
                    <?php if($brandFilter): ?><input type="hidden" name="brand" value="<?= $brandFilter ?>"><?php endif; ?>
                    <div class="search">
                        <input name="q" placeholder="Search products" value="<?= htmlspecialchars($searchQ) ?>">
                        <button type="submit">Search</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="grid">
            <?php if(empty($products)): ?>
                <div style="grid-column:1/-1;text-align:center;color:var(--muted);padding:40px 0">No products found.</div>
            <?php endif; ?>

            <?php foreach($products as $p):
                $stock = $stockData[$p['id']] ?? 0;
                $outOfStock = $stock <= 0;
            ?>
            <article class="card <?= $outOfStock ? 'out-of-stock' : '' ?>">
                <?php if(isset($p['discount_percent']) && $p['discount_percent'] > 0): ?>
                    <div class="ribbon"><?= $p['discount_percent']; ?>% OFF</div>
                <?php endif; ?>

                <div class="thumb">
                    <img id="thumb-<?= $p['id'] ?>" src="../../Picture/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                </div>
                <h5><?= htmlspecialchars($p['name']) ?></h5>
                <div style="font-size:13px;color:var(--muted);margin-bottom:8px"><?= htmlspecialchars($p['brand_name']) ?></div>
                <div class="price">
                    <?php if(isset($p['discount_percent']) && $p['discount_percent']>0): 
                        $discount_price = $p['price'] * (1 - $p['discount_percent']/100);
                    ?>
                        <span style="text-decoration:line-through; color:#888;">₱<?= number_format($p['price'],2) ?></span>
                        <span>₱<?= number_format($discount_price,2) ?></span>
                    <?php else: ?>
                        ₱<?= number_format($p['price'],2) ?>
                    <?php endif; ?>
                </div>
                <a href="cViewDetails.php?id=<?= $p['id'] ?>" class="view-btn">
                    <?= $outOfStock ? 'Out of Stock' : 'View Details' ?>
                </a>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<footer class="footer">
    <div class="footer-grid">
        <div><div class="logo-mini"></div></div>
        <div class="links"><strong>Social Media</strong><a href="#">Facebook</a><a href="#">Instagram</a><a href="#">Tiktok</a></div>
        <div class="links"><strong>Explore</strong><a href="../../index.php">Home</a><a href="cProduct.php">Product</a><a href="#">Contact</a></div>
        <div class="links"><strong>Resources</strong><a href="#">Blog</a><a href="#">Support</a></div>
    </div>
</footer>

</body>
</html>
