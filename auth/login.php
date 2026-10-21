<?php
date_default_timezone_set('Asia/Karachi'); 

require_once __DIR__ . '/../helpers.php';
$conn = db_connect();

function log_action($conn, $user_id, $email, $action) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $agent = mysqli_real_escape_string($conn, $_SERVER['HTTP_USER_AGENT']);
    $user_id = $user_id ? $user_id : 'NULL';
    
    // 2. Capture the current time in Pakistan format
    $current_time = date('Y-m-d H:i:s');
    
    $log_q = "INSERT INTO user_logs (user_id, email, action, ip_address, user_agent, created_at) 
              VALUES ($user_id, '$email', '$action', '$ip', '$agent', '$current_time')";
    mysqli_query($conn, $log_q);
}
$error = '';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    
    $email_e = mysqli_real_escape_string($conn, $email);
    $q = "SELECT id, name, password, role, status FROM users WHERE email='$email_e' LIMIT 1";
    $r = mysqli_query($conn, $q);
    
    if($r && mysqli_num_rows($r) == 1){
        $row = mysqli_fetch_assoc($r);
        
        if(password_verify($pass, $row['password'])){
            
            if($row['status'] == 0){
                $error = 'Your account is pending Admin approval.';
                // LOG: Pending Access
                log_action($conn, $row['id'], $email_e, 'login_pending');
            } else {
                // LOG: Success
                log_action($conn, $row['id'], $email_e, 'login_success');

                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_name'] = $row['name'];
                $_SESSION['user_role'] = $row['role'];
                
                if($row['role'] === 'superadmin') header('Location: ../superadmin/dashboard.php');
                elseif($row['role'] === 'admin') header('Location: ../admin/dashboard.php');
                else header('Location: ../teacher/dashboard.php');
                exit;
            }
        } else {
            $error = 'Invalid credentials';
            // LOG: Failed Password
            log_action($conn, $row['id'], $email_e, 'login_failed_password');
        }
    } else {
        $error = 'Invalid credentials';
        // LOG: Unknown User
        log_action($conn, null, $email_e, 'login_failed_unknown_email');
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EMS Login</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.6.1/css/all.css">
    <script src="//maxcdn.bootstrapcdn.com/bootstrap/4.1.1/js/bootstrap.min.js"></script>
     <link rel="icon" type="image/x-icon" href="/assets/images/logo.png">

    <style>
        body, html { margin: 0; padding: 0; height: 100%; background: #60a3bc !important; }
        .user_card {
            height: 400px;
            width: 350px;
            margin-top: auto; margin-bottom: auto;
            background: #f39c12;
            position: relative;
            display: flex; justify-content: center; flex-direction: column;
            padding: 10px;
            box-shadow: 0 4px 8px 0 rgba(0,0,0,0.2), 0 6px 20px 0 rgba(0,0,0,0.19);
            border-radius: 5px;
        }
        .brand_logo_container {
            position: absolute; height: 170px; width: 170px; top: -75px;
            border-radius: 50%; background: #60a3bc; padding: 10px; text-align: center;
        }
        .brand_logo { height: 150px; width: 150px; border-radius: 50%; border: 2px solid white; }
        .form_container { margin-top: 100px; }
        .login_btn { width: 100%; background: #c0392b !important; color: white !important; }
        .login_btn:focus { box-shadow: none !important; outline: 0px !important; }
        .login_container { padding: 0 2rem; }
        .input-group-text { background: #c0392b !important; color: white !important; border: 0 !important; border-radius: 0.25rem 0 0 0.25rem !important; }
        .input_user, .input_pass:focus { box-shadow: none !important; outline: 0px !important; }
        .custom-checkbox .custom-control-input:checked~.custom-control-label::before { background-color: #c0392b !important; }
        .alert-custom { font-size: 0.9rem; padding: 5px; margin-bottom: 15px; border-radius: 4px; text-align: center; background-color: #c0392b; color: white; border: 1px solid white; }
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
                        <?php if($error): ?>
                            <div class="alert-custom"><i class="fas fa-exclamation-circle"></i> <?=$error?></div>
                        <?php endif; ?>
                        <div class="input-group mb-3">
                            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-user"></i></span></div>
                            <input type="text" name="email" class="form-control input_user" placeholder="Email" required>
                        </div>
                        <div class="input-group mb-2">
                            <div class="input-group-append"><span class="input-group-text"><i class="fas fa-key"></i></span></div>
                            <input type="password" name="password" class="form-control input_pass" placeholder="Password" required>
                        </div>
                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="customControlInline">
                                <label class="custom-control-label" for="customControlInline">Remember me</label>
                            </div>
                        </div>
                        <div class="d-flex justify-content-center mt-3 login_container">
                            <button type="submit" class="btn login_btn">Login</button>
                        </div>
                    </form>
                </div>
                <div class="mt-4">
                    <!--<div class="d-flex justify-content-center links">-->
                    <!--    Don't have an account? <a href="signup.php" class="ml-2">Sign Up</a>-->
                    <!--</div>-->
                    <div class="d-flex justify-content-center links">
                        <a href="/auth/forgot_password.php">Forgot your password?</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>