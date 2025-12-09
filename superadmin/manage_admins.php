<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
if ($user['role'] !== 'superadmin') die('Access denied');

$conn = db_connect();

// handle create admin
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_admin'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = 'admin';
    $q = "INSERT INTO users (name,email,password,role) VALUES ('$name','$email','$pass','$role')";
    if (mysqli_query($conn, $q)) $msg = '✅ Admin account created successfully.';
    else $msg = '❌ Error: ' . mysqli_error($conn);
}

$admins = mysqli_query($conn, "SELECT id,name,email,created_at FROM users WHERE role='admin' ORDER BY id DESC");
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-person-gear"></i> Manage Admins</h1>
      <p>Create and manage administrator accounts</p>
    </div>
  </div>

  <div class="container-fluid">
    <?php if ($msg): ?>
      <div class="alert alert-info shadow-sm"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-body">
        <h5 class="card-title mb-3">Add New Admin</h5>
        <form method="post" class="row g-3">
          <input type="hidden" name="create_admin" value="1">
          <div class="col-md-4">
            <input name="name" class="form-control" placeholder="Full Name" required>
          </div>
          <div class="col-md-4">
            <input name="email" type="email" class="form-control" placeholder="Email" required>
          </div>
          <div class="col-md-4">
            <input name="password" type="password" class="form-control" placeholder="Password" required>
          </div>
          <div class="col-12">
            <button class="btn btn-primary mt-2">
              <i class="bi bi-plus-circle"></i> Create Admin
            </button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5 class="card-title mb-3">Existing Admin Accounts</h5>
        <div class="table-responsive">
          <table class="table table-striped table-bordered align-middle">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Created</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($a = mysqli_fetch_assoc($admins)): ?>
                <tr>
                  <td><?= $a['id'] ?></td>
                  <td><?= htmlspecialchars($a['name']) ?></td>
                  <td><?= htmlspecialchars($a['email']) ?></td>
                  <td><?= htmlspecialchars($a['created_at']) ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <a href="dashboard.php" class="btn btn-outline-secondary mt-3">
      <i class="bi bi-arrow-left"></i> Back to Dashboard
    </a>
  </div>
</main>

<?php include '../includes/footer.php'; ?>

<style>
  .card {
    border-radius: 10px;
  }
  .btn:hover {
    transform: translateY(-2px);
    transition: 0.2s ease;
  }
</style>
