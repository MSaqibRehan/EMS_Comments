<?php

require_once __DIR__ . '/../helpers.php';
$conn = db_connect();
$msg = '';

if(!isset($_SESSION['reset_email']) || !isset($_SESSION['otp_verified'])){
    header('Location: login.php');
    exit();
}

if(isset($_POST['change_pass'])){
    $pass = $_POST['password'];
    $confirm_pass = $_POST['confirm_password'];

    if($pass === $confirm_pass){
        $email = $_SESSION['reset_email'];
        $hashed_password = password_hash($pass, PASSWORD_DEFAULT);
        
        // Update password and clear OTP
        $update = "UPDATE users SET password='$hashed_password', otp=NULL, otp_expiry=NULL WHERE email='$email'";
        
        if(mysqli_query($conn, $update)){
            session_destroy();
            echo "<script>alert('Password Changed Successfully!'); window.location='login.php';</script>";
        } else {
            $msg = "Error updating password.";
        }
    } else {
        $msg = "Passwords do not match.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Password</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">
    <link rel="icon" type="image/x-icon" href="/assets/images/logo.png">
    <style>
        body, html { margin: 0; padding: 0; height: 100%; background: #60a3bc !important; }
        .user_card { width: 350px; margin: auto; background: #f39c12; padding: 20px; border-radius: 5px; }
        .btn-custom { background: #c0392b !important; color: white !important; width: 100%; }
    </style>
</head>
<body class="d-flex">
    <div class="user_card">
        <h3 class="text-center text-white mb-4">New Password</h3>
        <?php if($msg): ?><div class="alert alert-danger"><?php echo $msg; ?></div><?php endif; ?>
        <form method="post">
            <div class="form-group">
                <input type="password" name="password" class="form-control" placeholder="New Password" required>
            </div>
            <div class="form-group">
                <input type="password" name="confirm_password" class="form-control" placeholder="Confirm Password" required>
            </div>
            <button type="submit" name="change_pass" class="btn btn-custom">Update Password</button>
        </form>
    </div>
</body>
</html>