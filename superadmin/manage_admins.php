<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
if ($user['role'] !== 'superadmin') die('Access denied');

$conn = db_connect();
$msg = '';

// --- HANDLE ACTIONS ---

// 1. Approve Admin (If status was 0)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_id'])) {
    $id = (int)$_POST['approve_id'];
    $q = "UPDATE users SET status = '1' WHERE id = $id";
    $result = mysqli_query($conn, $q);

    if ($result) {
        if (mysqli_affected_rows($conn) > 0) {
            $msg = '✅ Admin approved successfully.';
        } else {
            $msg = '⚠️ No changes made (ID might not exist or is already active).';
        }
    } else {
        $msg = '❌ Database Error: ' . mysqli_error($conn);
    }
}

// 2. Delete Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];
    
    // Prevent deleting yourself
    if($id == $user['id']) {
        $msg = '⚠️ You cannot delete your own account!';
    } else {
        $q = "DELETE FROM users WHERE id = $id";
        if (mysqli_query($conn, $q)) {
            $msg = '🗑️ Admin deleted successfully.';
        } else {
            $msg = '❌ Error deleting: ' . mysqli_error($conn);
        }
    }
}

// 3. Create New Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_admin'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $f_name = mysqli_real_escape_string($conn, $_POST['f_name']); // Added Father Name
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = 'admin';
    
    // Check if email exists
    $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");
    if(mysqli_num_rows($check) > 0){
        $msg = '❌ Email already registered.';
    } else {
        // Auto-active (status = 1)
        $q = "INSERT INTO users (name, f_name, email, password, role, status, created_at) 
              VALUES ('$name', '$f_name', '$email', '$pass', '$role', '1', NOW())";
              
        if (mysqli_query($conn, $q)) {
            $msg = '✅ Admin account created and activated.';
        } else {
            $msg = '❌ Error: ' . mysqli_error($conn);
        }
    }
}

// Fetch Admins
$admins = mysqli_query($conn, "SELECT id, name, f_name, email, created_at, status 
                               FROM users 
                               WHERE role='admin' 
                               ORDER BY status ASC, id DESC");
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
      <div class="alert alert-info shadow-sm alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-header bg-white py-3">
        <h5 class="card-title m-0"><i class="bi bi-plus-circle"></i> Add New Admin</h5>
      </div>
      <div class="card-body">
        <form method="post">
          <input type="hidden" name="create_admin" value="1">
          
          <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Full Name</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input name="name" class="form-control" placeholder="Full Name" required>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Father Name</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person-standing"></i></span>
                    <input name="f_name" class="form-control" placeholder="Father Name" required>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input name="email" type="email" class="form-control" placeholder="Email" required>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-key"></i></span>
                    <input name="password" type="password" class="form-control" placeholder="Password" required>
                </div>
            </div>
          </div>

          <div class="mt-4 text-end">
            <button class="btn btn-primary px-4">
              <i class="bi bi-save"></i> Create Admin
            </button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5 class="card-title mb-3">Existing Admin Accounts</h5>
        <div class="table-responsive">
          <table id="adminsTable" class="table table-striped table-bordered align-middle">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Father Name</th>
                <th>Email</th>
                <th>Status</th>
                <th>Joined</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($a = mysqli_fetch_assoc($admins)): ?>
                <tr>
                  <td><?= $a['id'] ?></td>
                  <td><?= htmlspecialchars($a['name']) ?></td>
                  <td><?= htmlspecialchars($a['f_name']) ?></td>
                  <td><?= htmlspecialchars($a['email']) ?></td>
                  
                  <td>
                    <?php if($a['status'] == 1): ?>
                        <span class="badge bg-success">Active</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark">Pending</span>
                    <?php endif; ?>
                  </td>
                  
                  <td><?= date('M d, Y', strtotime($a['created_at'])) ?></td>
                  
                  <td>
                    <div class="d-flex gap-2">
                        <?php if($a['status'] == 0): ?>
                        <form method="post" onsubmit="return confirm('Approve this admin?');">
                            <input type="hidden" name="approve_id" value="<?= $a['id'] ?>">
                            <button class="btn btn-sm btn-success" title="Approve">
                                <i class="bi bi-check-lg"></i>
                            </button>
                        </form>
                        <?php endif; ?>

                        <form method="post" onsubmit="return confirm('Delete this admin account permanently?');">
                            <input type="hidden" name="delete_id" value="<?= $a['id'] ?>">
                            <button class="btn btn-sm btn-danger" title="Delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                  </td>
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

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
  $(document).ready(function () {
    $('#adminsTable').DataTable({
      pageLength: 10,
      lengthChange: true,
      searching: true,
      ordering: true,
      info: true,
      responsive: true,
      order: [[ 0, "desc" ]],
      language: {
        search: "_INPUT_",
        searchPlaceholder: "Search admin..."
      }
    });
  });
</script>

<style>
  .card { border-radius: 10px; }
  .btn:hover { transform: translateY(-2px); transition: 0.2s ease; }
  .dataTables_filter input { border-radius: 8px; padding: 6px 10px; }
  .input-group-text { background-color: #f8f9fa; }
</style>