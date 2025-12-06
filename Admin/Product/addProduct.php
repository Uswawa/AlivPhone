<?php
session_start();
include '../../db_connect.php';

if(!isset($_SESSION['role']) || $_SESSION['role']!=='admin'){ 
    header("Location: ../../login.php"); 
    exit; 
}

// --- HANDLE BRAND ADDITION ---
if(isset($_POST['add_brand'])){
    $brand_name = trim($_POST['brand_name']);
    if($brand_name !== ''){
        $stmt = $conn->prepare("INSERT INTO brands (name) VALUES (?)");
        $stmt->execute([$brand_name]);
        echo "<script>alert('Brand added successfully!');window.location='addProduct.php';</script>";
        exit;
    } else {
        $error = "Brand name cannot be empty.";
    }
}

// --- FETCH BRANDS ---
$brands = $conn->query("SELECT * FROM brands ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// --- HANDLE PRODUCT ADDITION ---
if(isset($_POST['add_product'])){
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $discount = $_POST['discount_percent'] ?? 0;
    $brand_id = $_POST['brand_id'];

    // --- MAIN IMAGE ---
    $main_image = 'default.jpg';
    if(!empty($_FILES['main_image']['name'])){
        $file = $_FILES['main_image'];
        $main_image = time().'_'.basename($file['name']);
        move_uploaded_file($file['tmp_name'], '../Picture/'.$main_image);
    }

    // --- INSERT PRODUCT ---
    $stmt=$conn->prepare("INSERT INTO products (name,description,price,quantity,image,brand_id,discount_percent) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$name,$description,$price,0,$main_image,$brand_id,$discount]);
    $product_id=$conn->lastInsertId();

    $total_quantity=0;

    foreach($_POST['color_name'] as $i=>$color_name){
        $color_hex=$_POST['color_hex'][$i];
        $color_qty=intval($_POST['color_quantity'][$i]) ?? 0;
        $total_quantity+=$color_qty;

        // --- COLOR IMAGE ---
        $color_img = null;
        if(isset($_FILES['color_image']['name'][$i]) && $_FILES['color_image']['name'][$i] != ''){
            $file = $_FILES['color_image'];
            $color_img = time().'_'.$file['name'][$i];
            move_uploaded_file($file['tmp_name'][$i], '../Picture/'.$color_img);
        }

        $stmt2=$conn->prepare("INSERT INTO product_colors (product_id,color_name,color_hex,quantity,image) VALUES (?,?,?,?,?)");
        $stmt2->execute([$product_id,$color_name,$color_hex,$color_qty,$color_img]);
    }

    // --- UPDATE TOTAL QUANTITY ---
    $stmt=$conn->prepare("UPDATE products SET quantity=? WHERE id=?");
    $stmt->execute([$total_quantity,$product_id]);

    echo "<script>alert('Product added successfully!');window.location='aProduct.php';</script>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Product & Brand</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif;}
body{min-height:100vh;display:flex;flex-direction:column;align-items:center;gap:30px;padding:30px;background:linear-gradient(135deg,#43cbff,#9708cc);}
form{background:#fff;padding:30px 40px;border-radius:20px;box-shadow:0 8px 25px rgba(0,0,0,0.2);width:100%;max-width:600px;}
h2{text-align:center;margin-bottom:20px;color:#161616;}
label{display:block;font-weight:500;margin-bottom:5px;color:#333;}
input,textarea,select{width:100%;padding:10px;border-radius:10px;border:1px solid #ccc;margin-bottom:15px;transition:0.3s;}
input:focus,textarea:focus,select:focus{outline:none;border-color:#43cbff;box-shadow:0 0 8px rgba(67,203,255,0.4);}
button{cursor:pointer;padding:12px 20px;border:none;border-radius:15px;font-weight:600;transition:0.3s;}
button[type=submit]{width:100%;background:linear-gradient(135deg,#9708cc,#43cbff);color:#fff;margin-top:10px;}
button[type=submit]:hover{transform:scale(1.05);}
.color-group{background:#f7f7f7;padding:15px 20px;margin-bottom:15px;border-radius:15px;box-shadow:0 4px 10px rgba(0,0,0,0.1);}
#addColorBtn{background:#fff;border:2px dashed #43cbff;color:#43cbff;font-weight:600;border-radius:15px;width:100%;margin-bottom:20px;}
#addColorBtn:hover{background:#43cbff;color:#fff;transform:scale(1.05);}
.current-img{width:150px;margin-top:10px;border-radius:10px;}
#error{color:red;margin-bottom:10px;font-weight:600;}
@media(max-width:650px){form{padding:20px;}}
</style>
</head>
<body>
<a href="aProduct.php"><button>Back</button></a>

<!-- BRAND FORM -->
<form method="post">
    <h2>Add Brand</h2>
    <?php if(isset($error)) echo "<div id='error'>$error</div>"; ?>
    <label>Brand Name</label>
    <input type="text" name="brand_name" placeholder="Enter brand name" required>
    <input type="submit" name="add_brand" value="Add Brand">
</form>

<!-- PRODUCT FORM -->
<form method="post" enctype="multipart/form-data">
    <h2>Add Product</h2>
    <label>Model</label><input type="text" name="name" required>
    <label>Description</label><textarea name="description" required></textarea>
    <label>Price</label><input type="number" step="0.01" name="price" required>
    <label>Discount (%)</label><input type="number" name="discount_percent" min="0" max="90" value="0" required>

    <label>Brand</label>
    <select name="brand_id" required>
        <option value="">--Select Brand--</option>
        <?php foreach($brands as $b) echo "<option value='{$b['id']}'>".htmlspecialchars($b['name'])."</option>"; ?>
    </select>

    <label>Main Product Image</label>
    <input type="file" name="main_image" accept="image/*">

    <h3>Colors</h3>
    <div id="colors-container">
        <div class="color-group">
            <label>Color Name</label><input type="text" name="color_name[]" required>
            <label>Color Hex</label><input type="text" name="color_hex[]" placeholder="#ff0000" required>
            <label>Quantity</label><input type="number" name="color_quantity[]" value="1" min="0" required>
            <label>Color Image</label><input type="file" name="color_image[]" accept="image/*">
        </div>
    </div>

    <button type="button" id="addColorBtn">+ Add Another Color</button>
    <input type="submit" name="add_product" value="Add Product">
</form>

<script>
document.getElementById('addColorBtn').addEventListener('click', ()=>{
    const div=document.createElement('div');
    div.className='color-group';
    div.innerHTML=`
        <label>Color Name</label><input type="text" name="color_name[]" required>
        <label>Color Hex</label><input type="text" name="color_hex[]" placeholder="#ff0000" required>
        <label>Quantity</label><input type="number" name="color_quantity[]" value="1" min="0" required>
        <label>Color Image</label><input type="file" name="color_image[]" accept="image/*">
    `;
    document.getElementById('colors-container').appendChild(div);
});
</script>

</body>
</html>
