<?php
session_start();
include '../db_connect.php';

// Ensure admin access
if(!isset($_SESSION['role']) || $_SESSION['role']!=='admin'){
    header("Location: login.php");
    exit;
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

// Build query with optional filters
$sql = "
    SELECT products.*, brands.name AS brand_name
    FROM products
    JOIN brands ON products.brand_id = brands.id
    WHERE 1=1
";

$params = [];

// Brand filter
if ($brandFilter) {
    $sql .= " AND products.brand_id = ?";
    $params[] = $brandFilter;
}

// Search filter
if ($searchQ !== '') {
    $sql .= " AND (products.name LIKE ? OR products.description LIKE ?)";
    $like = '%' . $searchQ . '%';
    $params[] = $like;
    $params[] = $like;
}

// Append sort
$sql .= " " . $sortSQL . " LIMIT 500";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Helper for query strings
function qs(array $overrides = []) {
    $base = $_GET;
    foreach ($overrides as $k => $v) {
        if ($v === null) unset($base[$k]);
        else $base[$k] = $v;
    }
    return htmlspecialchars(http_build_query($base));
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Admin Product Grid</title>
<style>
:root{
    --bg:#f7f7f8; --card:#fff; --muted:#8a8a8f; --accent:#121212; --border:#e6e6e8;
    --sidebar:260px; --gutter:24px; --radius:8px;
    font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
}
*{box-sizing:border-box;margin:0;padding:0;}
body{background:var(--bg);color:#111;}

.topbar{display:flex;align-items:center;justify-content:space-between;padding:18px 40px;background:#fff;border-bottom:1px solid var(--border)}
.brand{display:flex;align-items:center;gap:12px;font-weight:600}
.brand .logo{width:36px;height:36px;background:linear-gradient(135deg,#222,#777);border-radius:6px}
.nav{display:flex;gap:14px;align-items:center;color:var(--muted)}
.nav a{color:var(--muted);text-decoration:none;font-size:14px}

/* Layout */
.container{max-width:1200px;margin:28px auto;padding:0 20px;display:grid;grid-template-columns:var(--sidebar) 1fr;gap:var(--gutter)}

/* Sidebar */
.sidebar{background:var(--card);padding:18px;border-radius:10px;border:1px solid var(--border);height:fit-content}
.sidebar a{display:block;color:var(--muted);padding:8px 0;text-decoration:none;margin-bottom:6px}
.sidebar a.active, .sidebar a:hover{color:#111;font-weight:600}

/* Search/Sort */
.sorts{display:flex;gap:6px;margin-top:6px}
.sorts .pill{padding:6px 10px;border-radius:6px;border:1px solid var(--border);text-decoration:none;color:var(--muted)}
.sorts .pill.active{background:#43cbff;color:#fff;border:none}
.toolbar{margin-bottom:12px}
.search-wrap form{display:flex;gap:6px;width:100%}
.search-wrap input[type=text]{flex:1;padding:6px;border:1px solid #ccc;border-radius:4px}
.search-wrap button{padding:6px 12px;background:#43cbff;color:#fff;border:none;border-radius:4px;cursor:pointer}
.search-wrap button:hover{background:#9708cc}

/* Product Grid */
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:20px}
.card{background:var(--card);padding:10px;border-radius:10px;text-align:center;box-shadow:0 2px 5px rgba(0,0,0,0.05)}
.card img{width:100%;height:150px;object-fit:cover;border-radius:6px}
.card h5{margin:8px 0 4px;font-size:16px;color:#222}
.card .price{font-weight:600;color:#111;margin-bottom:6px}
.view-btn{display:inline-block;padding:6px 10px;background:#43cbff;color:#fff;border-radius:6px;text-decoration:none;font-size:13px}
.view-btn:hover{background:#9708cc}

/* Responsive */
@media(max-width:980px){.container{grid-template-columns:1fr}}
</style>
</head>
<body>

<header class="topbar">
    <div class="brand"><div class="logo"></div>AlivPhone (ADMIN)</div>
    <nav class="nav"><a href="logout.php">Log Out</a></nav>
</header>

<main class="container">
    <aside class="sidebar">
        <!-- Admin menu -->
        <a href="aDashboard.php">Home</a>
        <a href="aProduct.php" class="active">Products</a>
        <a href="aOrder.php">Orders</a>
        <a href="aUser.php">Users</a>
        <a href="addProduct.php">Add Product</a>

        <!-- Brand filter -->
        <h4 style="margin-top:20px;">Brands</h4>
        <div class="brand-list">
            <a href="?<?= qs(['brand'=>null]) ?>" class="<?= $brandFilter ? '' : 'active' ?>">All brands</a>
            <?php foreach($brands as $b):
                $active = ($brandFilter && $brandFilter == $b['id']) ? 'active' : '';
            ?>
            <a href="?<?= qs(['brand'=>$b['id']]) ?>" class="<?= $active ?>"><?= htmlspecialchars($b['name']) ?></a>
            <?php endforeach; ?>
        </div>

        <!-- Sort options -->
        <h4 style="margin-top:20px;">Sort by</h4>
        <div class="sorts">
            <a href="?<?= qs(['sort'=>'date_desc']) ?>" class="pill <?= $sort=='date_desc' ? 'active':'' ?>">Newest</a>
            <a href="?<?= qs(['sort'=>'price_asc']) ?>" class="pill <?= $sort=='price_asc' ? 'active':'' ?>">Price ↑</a>
            <a href="?<?= qs(['sort'=>'price_desc']) ?>" class="pill <?= $sort=='price_desc' ? 'active':'' ?>">Price ↓</a>
        </div>
    </aside>

    <section>
        <!-- Search bar -->
        <div class="toolbar">
            <div class="search-wrap">
                <form method="get">
                    <?php if($brandFilter): ?><input type="hidden" name="brand" value="<?= $brandFilter ?>"><?php endif; ?>
                    <?php if($sort): ?><input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>"><?php endif; ?>
                    <input type="text" name="q" placeholder="Search products" value="<?= htmlspecialchars($searchQ) ?>">
                    <button type="submit">Search</button>
                </form>
            </div>
        </div>

        <!-- Product grid -->
        <div class="grid">
            <?php if(empty($products)): ?>
                <div style="grid-column:1/-1;text-align:center;color:var(--muted);padding:40px 0">No products found.</div>
            <?php endif; ?>

            <?php foreach($products as $p): ?>
            <article class="card">
                <img src="../Picture/<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                <h5><?= htmlspecialchars($p['name']) ?></h5>
                <div style="font-size:13px;color:var(--muted);margin-bottom:8px"><?= htmlspecialchars($p['brand_name']) ?></div>
                
                <!-- Price with discount -->
                <div class="price">
                    <?php if($p['discount_percent'] > 0): ?>
                        <span style="text-decoration:line-through;color:#888;">₱<?= number_format($p['price'],2) ?></span>
                        <span style="color:#e53935;font-weight:600;">
                            ₱<?= number_format($p['price'] * (1 - $p['discount_percent']/100),2) ?>
                            (<?= $p['discount_percent'] ?>% off)
                        </span>
                    <?php else: ?>
                        ₱<?= number_format($p['price'],2) ?>
                    <?php endif; ?>
                </div>

                <a href="aViewDetails.php?id=<?= $p['id'] ?>" class="view-btn">View Details</a>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>

</body>
</html>
