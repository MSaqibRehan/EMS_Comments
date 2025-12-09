<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
if ($user['role'] !== 'superadmin') die('Access denied');

$conn = db_connect();
$msg = '';

// Handle new teacher creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_teacher'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = 'teacher';
    $q = "INSERT INTO users (name,email,password,role) VALUES ('$name','$email','$pass','$role')";
    if (mysqli_query($conn, $q)) {
        $msg = '✅ Teacher account created successfully.';
    } else {
        $msg = '❌ Error: ' . mysqli_error($conn);
    }
}

$teachers = mysqli_query($conn, "SELECT id,name,email,created_at FROM users WHERE role='teacher' ORDER BY id DESC");
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-person-badge"></i> Manage Teachers</h1>
      <p>Create and manage teacher accounts</p>
    </div>
  </div>

  <div class="container-fluid">
    <?php if ($msg): ?>
      <div class="alert alert-info shadow-sm"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- Create Teacher Card -->
    <div class="card shadow-sm border-0 mb-4">
      <div class="card-body">
        <h5 class="card-title mb-3">Add New Teacher</h5>
        <form method="post" class="row g-3">
          <input type="hidden" name="create_teacher" value="1">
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
              <i class="bi bi-plus-circle"></i> Create Teacher
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Teachers Table -->
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5 class="card-title mb-3">Existing Teachers</h5>
        <div class="table-responsive">
          <table id="teachersTable" class="table table-striped table-bordered align-middle">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Created</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($t = mysqli_fetch_assoc($teachers)): ?>
                <tr>
                  <td><?= $t['id'] ?></td>
                  <td><?= htmlspecialchars($t['name']) ?></td>
                  <td><?= htmlspecialchars($t['email']) ?></td>
                  <td><?= htmlspecialchars($t['created_at']) ?></td>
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

<!-- DataTables Integration -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
  $(document).ready(function () {
    $('#teachersTable').DataTable({
      pageLength: 10,
      lengthChange: true,
      searching: true,
      ordering: true,
      info: true,
      responsive: true,
      language: {
        search: "_INPUT_",
        searchPlaceholder: "Search teacher..."
      }
    });
  });
</script>

<style>
  .card {
    border-radius: 10px;
  }
  .btn:hover {
    transform: translateY(-2px);
    transition: 0.2s ease;
  }
  .dataTables_filter input {
    border-radius: 8px;
    padding: 6px 10px;
  }
</style>
