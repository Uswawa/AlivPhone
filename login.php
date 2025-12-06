<?php
session_start();
include 'db_connect.php'; // Your database connection file

// Handle Sign Up
if(isset($_POST['signup'])){
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $contact = $_POST['contact'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // hash password
    $role = 'customer'; // default role

    // Optional: check if email already exists
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if($stmt->rowCount() > 0){
        $signup_error = "Email already registered!";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, contact, password, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$full_name, $email, $contact, $password, $role]);
        $signup_success = "Account created successfully! Please log in.";
    }
}

// Handle Sign In
if(isset($_POST['signin'])){
    $email = $_POST['signin_email'];
    $password = $_POST['signin_password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if($user && password_verify($password, $user['password'])){
        $_SESSION['id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];

        if($user['role'] == 'admin'){
            header("Location: admin/aDashboard.php");
        } else {
            header("Location: index.php");
        }
        exit;
    } else {
        $signin_error = "Invalid email or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Log In / Sign Up</title>
<link rel="stylesheet" href="loggg.css">
<script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</head>
<body>

<div class="container" id="container">

    <!-- Sign Up -->
    <div class="form-container sign-up-container">
        <form method="POST" action="">
            <h1>Create Account</h1>
            <?php if(isset($signup_error)) echo "<p style='color:red;'>$signup_error</p>"; ?>
            <?php if(isset($signup_success)) echo "<p style='color:green;'>$signup_success</p>"; ?>
            <input type="text" name="full_name" placeholder="Full Name" required />
            <input type="email" name="email" placeholder="Email" required />
            <input type="text" name="contact" placeholder="Phone Number" />
            <input type="password" name="password" placeholder="Password" required />
            <input type="password" name="confirm_password" placeholder="Confirm Password" required />
            <button type="submit" name="signup">Sign Up</button>
        </form>
    </div>

    <!-- Sign In -->
    <div class="form-container sign-in-container">
        <form method="POST" action="">
            <h1>Sign in</h1>
            <?php if(isset($signin_error)) echo "<p style='color:red;'>$signin_error</p>"; ?>
            <input type="email" name="signin_email" placeholder="Email" required />
            <input type="password" name="signin_password" placeholder="Password" required />
            <a href="#">Forgot your password?</a>
            <button type="submit" name="signin">Sign In</button>
        </form>
    </div>

    <!-- Overlay Panels -->
    <div class="overlay-container">
        <div class="overlay">
            <div class="overlay-panel overlay-left">
                <h1>Welcome Back!</h1>
                <p>To keep connected with us please login with your personal info</p>
                <button class="ghost" id="signIn">Sign In</button>
            </div>
            <div class="overlay-panel overlay-right">
                <h1>Hello, Friend!</h1>
                <p>Enter your personal details and start your journey with us</p>
                <button class="ghost" id="signUp">Sign Up</button>
            </div>
        </div>
    </div>

</div>

<script>
const signUpButton = document.getElementById('signUp');
const signInButton = document.getElementById('signIn');
const container = document.getElementById('container');

signUpButton.addEventListener('click', () => {
    container.classList.add("right-panel-active");
});

signInButton.addEventListener('click', () => {
    container.classList.remove("right-panel-active");
});
</script>

</body>
</html>
