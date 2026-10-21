<?php

require_once __DIR__ . '/../helpers.php';
$conn = db_connect();
$msg = '';

if(!isset($_SESSION['reset_email'])){
    header('Location: login.php');
    exit();
}

if(isset($_POST['verify'])){
    $otp = mysqli_real_escape_string($conn, $_POST['otp']);
    $email = $_SESSION['reset_email'];
    
    // Check if OTP matches and is not expired
    $query = "SELECT * FROM users WHERE email='$email' AND otp='$otp' AND otp_expiry > NOW()";
    $res = mysqli_query($conn, $query);

    if(mysqli_num_rows($res) > 0){
        $_SESSION['otp_verified'] = true;
        header('Location: new_password.php');
        exit();
    } else {
        $msg = "Invalid or Expired OTP.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP</title>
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
        <h3 class="text-center text-white mb-4">Verify OTP</h3>
        <?php if($msg): ?><div class="alert alert-danger"><?php echo $msg; ?></div><?php endif; ?>
        <p class="text-center text-white">Code sent to: <?php echo $_SESSION['reset_email']; ?></p>
        <form method="post">
            <div class="input-group mb-3">
                <input type="text" name="otp" class="form-control" placeholder="Enter 6-digit Code" required>
            </div>
            <button type="submit" name="verify" class="btn btn-custom">Verify</button>
        </form>
    </div>
</body>
</html>