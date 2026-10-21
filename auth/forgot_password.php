<?php

require_once __DIR__ . '/../helpers.php';
// Load PHPMailer classes (Adjust paths if you installed via Composer)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require '../vendor/autoload.php';

$conn = db_connect();
$msg = '';

if(isset($_POST['send_otp'])){
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $check_email = "SELECT * FROM users WHERE email='$email'";
    $res = mysqli_query($conn, $check_email);

    if(mysqli_num_rows($res) > 0){
        $otp = rand(100000, 999999);
        // OTP Valid for 15 Minutes
        $update = "UPDATE users SET otp='$otp', otp_expiry=DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE email='$email'";
        if(mysqli_query($conn, $update)){
            
            // SEND EMAIL
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
$mail->Host       = 'emsdhk.edu.pk';
$mail->SMTPAuth   = true;
$mail->Username   = 'fb@emsdhk.edu.pk';
 $mail->Password   = 'fb@emsdhk.edu.pk'; // Using the password you provided
$mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Use constant instead of 'ssl'
$mail->Port       = 465;

// Add this block to bypass SSL cert check
$mail->SMTPOptions = [
    'ssl' => [
        'verify_peer'       => false,
        'verify_peer_name'  => false,
        'allow_self_signed' => true,
    ]
];



                $mail->setFrom('fb@emsdhk.edu.pk', 'EMS Admin');
                $mail->addAddress($email);

                $mail->isHTML(true);
                $mail->Subject = 'Password Reset OTP';
                $mail->Body    = "Your OTP code is: <b>$otp</b>. It expires in 15 minutes.";

                $mail->send();
                
                $_SESSION['reset_email'] = $email;
                header('Location: verify_otp.php');
                exit();
            } catch (Exception $e) {
                $msg = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
            }
        }
    } else {
        $msg = "Email not found in our system.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.6.1/css/all.css">
    <link rel="icon" type="image/x-icon" href="/assets/images/logo.png">
    <style>
        body, html { margin: 0; padding: 0; height: 100%; background: #60a3bc !important; }
        .user_card { width: 350px; margin: auto; background: #f39c12; padding: 20px; border-radius: 5px; box-shadow: 0 4px 8px 0 rgba(0,0,0,0.2); }
        .btn-custom { background: #c0392b !important; color: white !important; width: 100%; }
    </style>
</head>
<body class="d-flex">
    <div class="user_card">
        <h3 class="text-center text-white mb-4">Reset Password</h3>
        <?php if($msg): ?><div class="alert alert-danger"><?php echo $msg; ?></div><?php endif; ?>
        <form method="post">
            <div class="input-group mb-3">
                <input type="email" name="email" class="form-control" placeholder="Enter your registered email" required>
            </div>
            <button type="submit" name="send_otp" class="btn btn-custom">Send OTP</button>
            <div class="mt-3 text-center">
                <a href="login.php" class="text-white">Back to Login</a>
            </div>
        </form>
    </div>
</body>
</html>