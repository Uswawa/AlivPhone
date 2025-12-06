<?php
session_start();
include '../../db_connect.php';

if(!isset($_SESSION['role']) || $_SESSION['role']!=='admin'){
    header("Location: ../../login.php");
    exit;
}

// Fetch users
$users = $conn->query("SELECT id, full_name, email, contact, city, province, status, role FROM users ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

// Total Users
$totalUsers = count($users);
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
button.edit-role-btn{padding:5px 10px;border:none;border-radius:5px;background:#43cbff;color:#fff;cursor:pointer}
button.edit-role-btn:hover{background:#9708cc}
a.delete-btn{color:#fff;background:crimson;padding:5px 10px;border-radius:5px;text-decoration:none}
a.delete-btn:hover{background:#b30000}
/* Modal */
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);justify-content:center;align-items:center}
.modal-content{background:#fff;padding:20px;border-radius:10px;width:90%;max-width:400px;position:relative}
.modal-content h3{margin-bottom:15px}
.close{position:absolute;right:15px;top:10px;font-size:24px;cursor:pointer}
.modal-content select, .modal-content button{width:100%;padding:8px;margin-top:10px;border-radius:5px;border:1px solid #ccc}
@media(max-width:980px){.container{grid-template-columns:1fr}.cards-container{flex-direction:column}}
</style>
</head>
<body>
<header class="topbar">
    <div class="brand"><div class="logo"></div>AlivPhone (ADMIN)</div>
    <nav class="nav"><a href="../../logout.php">Log Out</a></nav>
</header>

<main class="container">
    <aside class="sidebar">
        <a href="../aDashboard.php">Home</a>
        <a href="../Product/aProduct.php">Products</a>
        <a href="../Order/aOrder.php">Orders</a>
        <a href="../User/aUser.php" class="active">Users</a>
    </aside>

    <div class="main-content">
        <div class="cards-container">
            <div class="card"><h3>Total Users</h3><p><?= $totalUsers ?></p></div>
        </div>

        <!-- Users Table -->
        <div class="sales-table-container">
            <h2>User List</h2>
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Contact</th>
                        <th>City</th>
                        <th>Province</th>
                        <th>Status</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><?= htmlspecialchars($u['full_name']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><?= htmlspecialchars($u['contact']) ?></td>
                        <td><?= htmlspecialchars($u['city']) ?></td>
                        <td><?= htmlspecialchars($u['province']) ?></td>
                        <td><?= ucfirst($u['status']) ?></td>
                        <td><?= ucfirst($u['role']) ?></td>
                        <td>
                            <button class="edit-role-btn" data-id="<?= $u['id'] ?>" data-role="<?= $u['role'] ?>">Edit Role</button>
                            <a href="user_action.php?id=<?= $u['id'] ?>&action=delete" class="delete-btn" onclick="return confirm('Delete this user?')">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>
</main>

<!-- Role Modal -->
<div id="roleModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h3>Edit User Role</h3>
        <form method="POST" action="update_role.php">
            <input type="hidden" name="user_id" id="modal_user_id">
            <label for="role">Role:</label>
            <select name="role" id="modal_role">
                <option value="customer">Customer</option>
                <option value="admin">Admin</option>
            </select>
            <button type="submit" name="update_role">Save Changes</button>
        </form>
    </div>
</div>

<script>
const modal=document.getElementById("roleModal");
const closeBtn=document.querySelector(".close");
document.querySelectorAll(".edit-role-btn").forEach(btn=>{
    btn.addEventListener('click',()=>{
        document.getElementById("modal_user_id").value=btn.dataset.id;
        document.getElementById("modal_role").value=btn.dataset.role;
        modal.style.display="flex";
    });
});
closeBtn.onclick=()=>modal.style.display="none";
window.onclick=e=>{if(e.target===modal) modal.style.display="none";}
</script>

</body>
</html>
