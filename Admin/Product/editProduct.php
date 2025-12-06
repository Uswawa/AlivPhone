<?php
session_start();
include '../../db_connect.php';

// Only admins
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php");
    exit;
}

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$productId) {
    header("Location: aProduct.php");
    exit;
}

// Fetch main product
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$productId]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$p) exit("Product not found");

// Fetch brands
$brands = $conn->query("SELECT * FROM brands ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch colors
$stmtC = $conn->prepare("SELECT * FROM product_colors WHERE product_id = ?");
$stmtC->execute([$productId]);
$colors = $stmtC->fetchAll(PDO::FETCH_ASSOC);


//--------------------------------------
// UPDATE PRODUCT + COLORS
//--------------------------------------
if (isset($_POST['update'])) {

    // Product fields
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];
    $discount = $_POST['discount_percent'];
    $brand_id = $_POST['brand_id'];

    // Main product image
    $imageName = $p['image'];
    if (!empty($_FILES['image']['name'])) {
        $newName = time() . "_" . basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], "../Picture/" . $newName);
        $imageName = $newName;
    }

    // Update product
    $up = $conn->prepare("
        UPDATE products SET
            name=?, description=?, price=?, quantity=?,
            discount_percent=?, brand_id=?, image=?
        WHERE id=?
    ");
    $up->execute([$name, $description, $price, $quantity, $discount, $brand_id, $imageName, $productId]);


    //--------------------------------------
    // UPDATE COLOR VARIANTS
    //--------------------------------------
    if (!empty($_POST['color_id'])) {
        foreach ($_POST['color_id'] as $index => $cid) {

            $colorName = $_POST['color_name'][$index];
            $colorHex = $_POST['color_hex'][$index];
            $currentImage = $_POST['color_image_old'][$index];

            // If new image uploaded for this color
            if (!empty($_FILES['color_image']['name'][$index])) {
                $file = $_FILES['color_image'];
                $newColorImg = time() . "_" . basename($file["name"][$index]);
                move_uploaded_file($file["tmp_name"][$index], "../Picture/" . $newColorImg);
                $currentImage = $newColorImg;
            }

            // Update color record
            $upd = $conn->prepare("
                UPDATE product_colors
                SET color_name=?, color_hex=?, image=?
                WHERE id=? AND product_id=?
            ");
            $upd->execute([$colorName, $colorHex, $currentImage, $cid, $productId]);
        }
    }


    //--------------------------------------
    // ADD NEW COLOR
    //--------------------------------------
    if (!empty($_POST['new_color_name'])) {

        foreach ($_POST['new_color_name'] as $i => $newNameColor) {
            if (trim($newNameColor) == "") continue;

            $newHex = $_POST['new_color_hex'][$i];
            $img = "default.jpg";

            if (!empty($_FILES['new_color_image']['name'][$i])) {
                $fname = time() . "_" . basename($_FILES["new_color_image"]["name"][$i]);
                move_uploaded_file($_FILES["new_color_image"]["tmp_name"][$i], "../Picture/" . $fname);
                $img = $fname;
            }

            $ins = $conn->prepare("
                INSERT INTO product_colors (product_id, color_name, color_hex, image)
                VALUES (?,?,?,?)
            ");
            $ins->execute([$productId, $newNameColor, $newHex, $img]);
        }
    }


    header("Location: aProduct.php");
    exit;
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit <?= htmlspecialchars($p['name']) ?></title>
    <link rel="stylesheet" href="../customer.css">
    <style>
        .form-box { max-width:750px; margin:40px auto; background:#fff; padding:20px; border-radius:10px; }
        input, textarea, select { width:100%; padding:10px; margin:6px 0; border-radius:6px; border:1px solid #ccc; }
        button { padding:10px 16px; background:#121212; color:white; border:none; border-radius:6px; margin-top:15px; cursor:pointer; }
        .color-box { display:flex; align-items:center; gap:10px; background:#f7f7f7; padding:12px; border-radius:8px; margin-bottom:10px; }
        .color-preview { width:40px; height:40px; border-radius:6px; border:1px solid #ccc; }
        .color-img-preview { width:80px; border-radius:8px; margin-left:10px; }
        .add-color { margin-top:20px; padding:10px; background:#43cbff; color:#fff; border-radius:6px; cursor:pointer; }
    </style>
</head>

<body>

<header class="topbar">
    <div class="brand">AlivPhone (ADMIN)</div>
    <nav class="nav"><a href="aProduct.php">Products</a></nav>
</header>

<div class="form-box">
    <h2>Edit Product</h2>

    <form method="POST" enctype="multipart/form-data">

        <label>Name</label>
        <input type="text" name="name" value="<?= htmlspecialchars($p['name']) ?>">

        <label>Description</label>
        <textarea name="description" rows="4"><?= htmlspecialchars($p['description']) ?></textarea>

        <label>Price</label>
        <input type="number" step="0.01" name="price" value="<?= $p['price'] ?>">

        <label>Quantity</label>
        <input type="number" name="quantity" value="<?= $p['quantity'] ?>">

        <label>Discount (%)</label>
        <input type="number" name="discount_percent" value="<?= $p['discount_percent'] ?>">

        <label>Brand</label>
        <select name="brand_id">
            <?php foreach($brands as $b): ?>
                <option value="<?= $b['id'] ?>" <?= $b['id']==$p['brand_id']?'selected':'' ?>>
                    <?= htmlspecialchars($b['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Main Image:</label><br>
        <img src="../Picture/<?= $p['image'] ?>" class="color-img-preview">
        <input type="file" name="image">

        <hr><h3>Product Colors</h3>

        <?php foreach ($colors as $c): ?>
            <div class="color-box">

                <div class="color-preview" style="background:<?= $c['color_hex'] ?>"></div>

                <input type="hidden" name="color_id[]" value="<?= $c['id'] ?>">

                <input type="text" name="color_name[]" value="<?= $c['color_name'] ?>" placeholder="Color name">

                <input type="color" name="color_hex[]" value="<?= $c['color_hex'] ?>">

                <img src="../Picture/<?= $c['image'] ?>" class="color-img-preview">

                <input type="hidden" name="color_image_old[]" value="<?= $c['image'] ?>">

                <input type="file" name="color_image[]">

            </div>
        <?php endforeach; ?>

        <h3>Add New Color</h3>

        <div id="newColors"></div>

        <div class="add-color" onclick="addColor()">+ Add Color Variant</div>

        <button type="submit" name="update">Save Changes</button>
    </form>
</div>


<script>
function addColor() {
    let box = `
        <div class="color-box">
            <div class="color-preview" style="background:#000"></div>
            <input type="text" name="new_color_name[]" placeholder="Color name">
            <input type="color" name="new_color_hex[]" value="#000000">
            <input type="file" name="new_color_image[]">
        </div>
    `;
    document.getElementById("newColors").insertAdjacentHTML("beforeend", box);
}
</script>

</body>
</html>
