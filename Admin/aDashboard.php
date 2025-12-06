<?php
session_start();
include '../db_connect.php';

if(!isset($_SESSION['role']) || $_SESSION['role']!=='admin'){
    header("Location: login.php");
    exit;
}

$totalUsers = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalProducts = $conn->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalSales = $conn->query("SELECT SUM(total) FROM orders")->fetchColumn();

$salesReport = $conn->query("
    SELECT 
        o.id AS order_id,
        p.id AS product_id,
        p.name AS product_name,
        oi.quantity,
        oi.price,
        (oi.quantity * oi.price) AS total_amount,
        o.created_at
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    ORDER BY o.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Sales per day (last 7 days)
$salesPerDay = $conn->query("
    SELECT DATE(created_at) AS day, SUM(total) AS total_sales
    FROM orders
    WHERE status = 'Completed'
    GROUP BY DATE(created_at)
    ORDER BY day ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Sales per month (last 12 months)
$salesPerMonth = $conn->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, SUM(total) AS total_sales
    FROM orders
    WHERE status = 'Completed'
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>AlivPhone (ADMIN)</title>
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
.container{max-width:1200px;margin:28px auto;padding:0 20px;display:grid;grid-template-columns:var(--sidebar) 1fr;gap:var(--gutter)}
.sidebar{background:var(--card);padding:18px;border-radius:10px;border:1px solid var(--border);height:fit-content}
.sidebar a{display:block;color:var(--muted);padding:8px 0;text-decoration:none;margin-bottom:6px}
.sidebar a.active, .sidebar a:hover{color:#111;font-weight:600}
.main-content{display:flex;flex-direction:column;gap:20px}
.cards-container{display:flex;gap:20px}
.card{flex:1;background:var(--card);padding:20px;border-radius:10px;box-shadow:0 2px 5px rgba(0,0,0,0.1);text-align:center}
.card h3{margin:0;font-size:18px;color:#222}
.card p{margin-top:10px;font-size:24px;font-weight:700;color:#444}
.sales-table-container{background:var(--card);padding:20px;border-radius:10px;box-shadow:0 2px 5px rgba(0,0,0,0.1)}
.sales-table-container h2{margin-bottom:10px;color:#222;font-size:20px}
.sales-table{width:100%;border-collapse:collapse}
.sales-table th,.sales-table td{padding:12px 15px;border-bottom:1px solid #eee;text-align:left}
.sales-table th{background:#333;color:#fff;font-weight:600}
.sales-table tr:hover{background:#f5f5f5}
.tabs{display:flex;gap:12px;margin-bottom:12px}
.tab{padding:6px 12px;background:#eee;border-radius:6px;cursor:pointer}
.tab.active{background:#111;color:#fff}
.chart-container{background:var(--card);padding:20px;border-radius:10px;box-shadow:0 2px 5px rgba(0,0,0,0.1)}
@media(max-width:980px){.container{grid-template-columns:1fr}.cards-container{flex-direction:column}}
</style>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<header class="topbar">
    <div class="brand"><div class="logo"></div>AlivPhone (ADMIN)</div>
    <nav class="nav"><a href="logout.php">Log Out</a></nav>
</header>
<main class="container">
    <aside class="sidebar">
        <a href="aDashboard.php" class="active">Home</a>
        <a href="aProduct.php">Products</a>
        <a href="aOrder.php">Orders</a>
        <a href="aUser.php">Users</a>
    </aside>

    <div class="main-content">
        <div class="cards-container">
            <div class="card"><h3>Total Users</h3><p><?= $totalUsers ?></p></div>
            <div class="card"><h3>Total Products</h3><p><?= $totalProducts ?></p></div>
            <div class="card"><h3>Total Sales</h3><p>₱<?= number_format($totalSales, 2) ?></p></div>
        </div>

        <!-- Sales Charts with Tabs -->
        <div class="chart-container">
            <div class="tabs">
                <div class="tab active" onclick="showChart('week')">Last 7 Days</div>
                <div class="tab" onclick="showChart('month')">Last 12 Months</div>
            </div>
            <canvas id="weekChart" style="max-height:300px;"></canvas>
            <canvas id="monthChart" style="max-height:300px;display:none;"></canvas>
        </div>

        <!-- Sales Report Table -->
        <div class="sales-table-container">
            <h2>Sales Report</h2>
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Product ID</th>
                        <th>Product Name</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total Amount</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($salesReport as $sale): ?>
                    <tr>
                        <td><?= $sale['order_id'] ?></td>
                        <td><?= $sale['product_id'] ?></td>
                        <td><?= htmlspecialchars($sale['product_name']) ?></td>
                        <td>₱<?= number_format($sale['price'],2) ?></td>
                        <td><?= $sale['quantity'] ?></td>
                        <td>₱<?= number_format($sale['total_amount'], 2) ?></td>
                        <td><?= $sale['created_at'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>
</main>

<script>
function showChart(chart){
    document.getElementById('weekChart').style.display = chart==='week'?'block':'none';
    document.getElementById('monthChart').style.display = chart==='month'?'block':'none';
    document.querySelectorAll('.tabs')[0].querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
    event.target.classList.add('active');
}

// Sales Charts
new Chart(document.getElementById('weekChart'), {
    type:'line',
    data:{
        labels: <?= json_encode(array_column($salesPerDay,'day')) ?>,
        datasets:[{
            label:'Sales (₱)',
            data: <?= json_encode(array_column($salesPerDay,'total_sales')) ?>,
            borderColor:'#111',
            backgroundColor:'rgba(17,17,17,0.1)',
            tension:0.3
        }]
    },
    options:{responsive:true}
});
new Chart(document.getElementById('monthChart'), {
    type:'line',
    data:{
        labels: <?= json_encode(array_column($salesPerMonth,'month')) ?>,
        datasets:[{
            label:'Sales (₱)',
            data: <?= json_encode(array_column($salesPerMonth,'total_sales')) ?>,
            borderColor:'#111',
            backgroundColor:'rgba(17,17,17,0.1)',
            tension:0.3
        }]
    },
    options:{responsive:true}
});
</script>
</body>
</html>
