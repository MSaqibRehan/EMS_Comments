<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
$conn = db_connect();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_subject'])) {
    $title = mysqli_real_escape_string($conn, $_POST['subject_title']);
    mysqli_query($conn, "INSERT INTO subjects (title) VALUES ('$title')");
    $msg = '✅ Subject created successfully.';
}

$subjects = mysqli_query($conn, "SELECT * FROM subjects ORDER BY id DESC");
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-book"></i> Manage Subjects</h1>
      <p>Create and manage all subjects</p>
    </div>
  </div>

  <div class="container-fluid">
    <?php if ($msg): ?><div class="alert alert-info shadow-sm"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-body">
        <h5>Create Subject</h5>
        <form method="post" class="row g-2">
          <input type="hidden" name="create_subject" value="1">
          <div class="col-md-6">
            <input name="subject_title" class="form-control" placeholder="Subject Title" required>
          </div>
          <div class="col-md-3">
            <button class="btn btn-primary"><i class="bi bi-plus-circle"></i> Create</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5>Existing Subjects</h5>
        <table id="subjectTable" class="table table-striped table-bordered align-middle">
          <thead class="table-light">
            <tr><th>ID</th><th>Subject</th></tr>
          </thead>
          <tbody>
            <?php while ($sub = mysqli_fetch_assoc($subjects)): ?>
              <tr>
                <td><?= $sub['id'] ?></td>
                <td><?= htmlspecialchars($sub['title']) ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <a href="dashboard.php" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left"></i> Back</a>
  </div>
</main>

<?php include '../includes/footer.php'; ?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
  $(document).ready(() => $('#subjectTable').DataTable());
</script>
