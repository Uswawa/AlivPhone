<?php
session_start();
include '../../db_connect.php';
$cartCount = 0;
if(isset($_SESSION['id'])){
    $stmt = $conn->prepare("SELECT SUM(quantity) FROM cart WHERE user_id=? AND status='active'");
    $stmt->execute([$_SESSION['id']]);
    $cartCount = (int)$stmt->fetchColumn();
}
// Redirect if not logged in
if(!isset($_SESSION['id'])){
    header("Location: ../../login.php");
    exit;
}

// Fetch current user info
$user_id = $_SESSION['id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$errors = [];
$success = "";

// Handle profile update
if(isset($_POST['update_profile'])){
    $full_name = $_POST['full_name'];
    $age = $_POST['age'];
    $email = $_POST['email'];
    $gender = $_POST['gender'];
    $city = $_POST['city'];
    $province = $_POST['province'];
    $address = $_POST['address'];
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Password handling
    if($new_password){
        if(!password_verify($current_password, $user['password'])){
            $errors[] = "Current password is incorrect.";
        } elseif($new_password !== $confirm_password){
            $errors[] = "New passwords do not match.";
        } else {
            $password_hashed = password_hash($new_password, PASSWORD_DEFAULT);
        }
    } else {
        $password_hashed = $user['password'];
    }

    // Profile picture upload
    if(isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK){
        $fileTmpPath = $_FILES['profile_pic']['tmp_name'];
        $fileName = $_FILES['profile_pic']['name'];
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));
        $allowedExts = ['jpg','jpeg','png','gif'];
        if(in_array($fileExtension, $allowedExts)){
            $newFileName = 'profile_'.$user_id.'_'.time().'.'.$fileExtension;
            $uploadDir = './Picture/';
            $dest_path = $uploadDir . $newFileName;
            if(move_uploaded_file($fileTmpPath, $dest_path)){
                $profile_pic = $newFileName;
            } else {
                $errors[] = "Error uploading profile picture.";
            }
        } else {
            $errors[] = "Invalid file type. Only JPG, PNG, GIF allowed.";
        }
    } else {
        $profile_pic = $user['profile_pic'] ?? 'default.png';
    }

    // Update DB if no errors
    if(empty($errors)){
        $stmt = $conn->prepare("UPDATE users SET full_name=?, age=?, email=?, gender=?, city=?, province=?, address=?, password=?, profile_pic=? WHERE id=?");
        $stmt->execute([$full_name, $age, $email, $gender, $city, $province, $address, $password_hashed, $profile_pic, $user_id]);
        $success = "Profile updated successfully!";
        
        // Refresh user info
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $_SESSION['full_name'] = $user['full_name'];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Profile</title>
<link rel="stylesheet" href="customer.css">
<style>
.profile-card { display:flex; gap:20px; background:#fff; padding:20px; border-radius:10px; border:1px solid #e6e6e8; }
.profile-card .photo { text-align:center; }
.profile-card .photo img { width:120px; height:120px; border-radius:50%; object-fit:cover; border:2px solid #111; margin-bottom:8px; }
.profile-card .info { flex:1; display:flex; flex-direction:column; gap:12px; }
.profile-card .row { display:flex; gap:12px; }
.profile-card input, .profile-card textarea, .profile-card select { padding:8px; border:1px solid #e6e6e8; border-radius:6px; flex:1; font-size:14px; }
.profile-card textarea { resize:none; height:60px; }
.profile-card .address { display:flex; flex-direction:column; gap:8px; }
.profile-card button { width:150px; padding:10px; border-radius:8px; border:none; background:#111; color:#fff; cursor:pointer; }
.error { color:red; margin-bottom:12px; }
.success { color:green; margin-bottom:12px; }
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
            <a href="cProfile.php" class="active">Personal Information</a>
            <a href="cAddtoCart.php">My Cart</a>
            <a href="cHistory.php">History</a>
            <a href="cArchive.php">Archive</a>
        </div>
    </aside>

    <section>
        <div class="profile-card">
            <form method="post" enctype="multipart/form-data" style="display:flex; gap:20px; width:100%">
                <div class="photo">
                    <img src="Picture/<?= htmlspecialchars($user['profile_pic'] ?? 'default.png') ?>" alt="Profile Photo">
                    <input type="file" name="profile_pic" accept="image/*">
                </div>
                <div class="info">
                    <?php if(!empty($errors)) foreach($errors as $e) echo "<div class='error'>".$e."</div>"; ?>
                    <?php if($success) echo "<div class='success'>".$success."</div>"; ?>
                    
                    <div class="row">
                        <input type="text" name="full_name" placeholder="Full Name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        <input type="number" name="age" placeholder="Age" value="<?= htmlspecialchars($user['age']) ?>">
                    </div>
                    <div class="row">
                        <input type="email" name="email" placeholder="Email" value="<?= htmlspecialchars($user['email']) ?>" required>
                        <select name="gender">
                            <option value="">Gender</option>
                            <option value="Male" <?= $user['gender']=='Male'?'selected':'' ?>>Male</option>
                            <option value="Female" <?= $user['gender']=='Female'?'selected':'' ?>>Female</option>
                        </select>
                    </div>
                    <div class="row">
                        <input type="text" name="city" placeholder="City" value="<?= htmlspecialchars($user['city']) ?>">
                        <input type="text" name="province" placeholder="Province" value="<?= htmlspecialchars($user['province']) ?>">
                    </div>
                    <div class="address">
                        <textarea name="address" placeholder="Address"><?= htmlspecialchars($user['address']) ?></textarea>
                    </div>

                    <h4>Change Password</h4>
                    <div class="row">
                        <input type="password" name="current_password" placeholder="Current Password">
                    </div>
                    <div class="row">
                        <input type="password" name="new_password" placeholder="New Password">
                        <input type="password" name="confirm_password" placeholder="Confirm New Password">
                    </div>

                    <button type="submit" name="update_profile">Update Profile</button>
                </div>
            </form>
        </div>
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
