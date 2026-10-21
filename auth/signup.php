<?php

header("location:login.php");
exit();
die();
require_once __DIR__ . '/../helpers.php';
$conn = db_connect();

$msg = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $name = trim($_POST['name'] ?? '');
    $f_name = trim($_POST['f_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    
    // Basic Validation
    if(empty($name) || empty($f_name) || empty($email) || empty($pass)){
        $error = "All fields are required.";
    } else {
        // Check if email exists
        $email_e = mysqli_real_escape_string($conn, $email);
        $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email_e'");
        
        if(mysqli_num_rows($check) > 0){
            $error = "Email already registered.";
        } else {
            // Hash Password
            $hashed_pass = password_hash($pass, PASSWORD_DEFAULT);
            $name_e = mysqli_real_escape_string($conn, $name);
            $fname_e = mysqli_real_escape_string($conn, $f_name);
            date_default_timezone_set('Asia/Karachi');
            // Status 0 (Pending), Role 'teacher'
            $q = "INSERT INTO users (name, f_name, email, password, role, status, created_at) 
                  VALUES ('$name_e', '$fname_e', '$email_e', '$hashed_pass', 'teacher', 0, NOW())";
                  
            if(mysqli_query($conn, $q)){
                $msg = "Account created! Please wait for Admin approval to login.";
            } else {
                $error = "Database error: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EMS Registration</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.6.1/css/all.css">
    <script src="//maxcdn.bootstrapcdn.com/bootstrap/4.1.1/js/bootstrap.min.js"></script>
<link rel="icon" type="image/x-icon" href="/assets/images/logo.png">
    <style>
        body, html { margin: 0; padding: 0; height: 100%; background: #60a3bc !important; }
        .user_card {
            /* Changed height to auto to fit extra fields */
            height: auto;
            min-height: 400px;
            width: 350px;
            margin-top: auto; margin-bottom: auto;
            background: #f39c12;
            position: relative;
            display: flex; justify-content: center; flex-direction: column;
            padding: 40px 10px 10px 10px; /* Added top padding for logo space */
            box-shadow: 0 4px 8px 0 rgba(0,0,0,0.2), 0 6px 20px 0 rgba(0,0,0,0.19);
            border-radius: 5px;
        }
        .brand_logo_container {
            position: absolute; height: 170px; width: 170px; top: -75px;
            border-radius: 50%; background: #60a3bc; padding: 10px; text-align: center;
        }
        .brand_logo { height: 150px; width: 150px; border-radius: 50%; border: 2px solid white; }
        .form_container { margin-top: 80px; } /* Adjusted margin */
        .login_btn { width: 100%; background: #c0392b !important; color: white !important; }
        .login_container { padding: 0 2rem; }
        .input-group-text { background: #c0392b !important; color: white !important; border: 0 !important; width: 45px; justify-content: center;}
        .form-control:focus { box-shadow: none !important; }
        
        .alert-error { background-color: #c0392b; color: white; padding: 5px; text-align: center; border-radius: 4px; margin-bottom: 10px; font-size: 0.9rem;}
        .alert-success { background-color: #27ae60; color: white; padding: 5px; text-align: center; border-radius: 4px; margin-bottom: 10px; font-size: 0.9rem;}
    </style>
</head>
<body>
    <div class="container h-100">
        <div class="d-flex justify-content-center h-100">
            <div class="user_card">
                <div class="d-flex justify-content-center">
                    <div class="brand_logo_container">
                        <img src="../assets/images/logo.png" class="brand_logo" alt="Logo">
                    </div>
                </div>
                <div class="d-flex justify-content-center form_container">
                    <form method="post">
                        <h4 class="text-white text-center mb-3">Sign Up</h4>
                        
                        <?php if($error): ?><div class="alert-error"><?=$error?></div><?php endif; ?>
                        <?php if($msg): ?><div class="alert-success"><?=$msg?></div><?php endif; ?>

                        <div class="input-group mb-3">
                            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-user"></i></span></div>
                            <input type="text" name="name" class="form-control" placeholder="Full Name" required>
                        </div>

                        <div class="input-group mb-3">
                            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-male"></i></span></div>
                            <input type="text" name="f_name" class="form-control" placeholder="Father Name" required>
                        </div>

                        <div class="input-group mb-3">
                            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-envelope"></i></span></div>
                            <input type="email" name="email" class="form-control" placeholder="Email" required>
                        </div>

                        <div class="input-group mb-3">
                            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-key"></i></span></div>
                            <input type="password" name="password" class="form-control" placeholder="Password" required>
                        </div>

                        <div class="d-flex justify-content-center mt-3 login_container">
                            <button type="submit" class="btn login_btn">Register</button>
                        </div>
                    </form>
                </div>
        
                <div class="mt-4">
                    <div class="d-flex justify-content-center links">
                        Already have an account? <a href="login.php" class="ml-2">Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>