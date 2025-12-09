<?php
require_once __DIR__ . '/../helpers.php';
$conn = db_connect();
$error = '';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $email_e = mysqli_real_escape_string($conn, $email);
    $q = "SELECT id,name,password,role FROM users WHERE email='$email_e' LIMIT 1";
    $r = mysqli_query($conn, $q);
    if($r && mysqli_num_rows($r)==1){
        $row = mysqli_fetch_assoc($r);
        if(password_verify($pass, $row['password'])){
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_name'] = $row['name'];
            $_SESSION['user_role'] = $row['role'];
            if($row['role']==='superadmin') header('Location: ../superadmin/dashboard.php');
            elseif($row['role']==='admin') header('Location: ../admin/dashboard.php');
            else header('Location: ../teacher/dashboard.php');
            exit;
        }
    }
    $error = 'Invalid credentials';
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>EMS Behaviour and Academic - Login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-dark text-light">
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card bg-secondary text-light shadow">
        <div class="card-body">
          <h3 class="card-title mb-3 text-center">EMS Behaviour and Academic<br>Sign in</h3>
          <?php if($error): ?>
            <div class="alert alert-danger"><?=$error?></div>
          <?php endif; ?>
          <form method="post">
            <div class="mb-3"><input name="email" class="form-control" placeholder="Email" required></div>
            <div class="mb-3"><input name="password" type="password" class="form-control" placeholder="Password" required></div>
            <div><button class="btn btn-primary w-100">Login</button></div>
          </form>
        </div>
      </div>
      <p class="text-muted small mt-2">Make sure to set real password .</p>
    </div>
  </div>
</div>
</body>
</html>
