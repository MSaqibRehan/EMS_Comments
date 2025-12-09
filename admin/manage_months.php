<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
// if($user['role']!=='admin') die('Access denied');
$conn = db_connect();

$msg = '';
// --- ORIGINAL LOGIC PRESERVED ---
if($_SERVER['REQUEST_METHOD']==='POST'){
    $year = intval($_POST['year']);
    $month = intval($_POST['month']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    // deactivate others when creating new active
    mysqli_query($conn, "UPDATE month_entries SET is_active='N'");
    mysqli_query($conn, "INSERT INTO month_entries (year,month,title,created_by,is_active) VALUES ($year,$month,'$title',".$user['id'].",'Y') ON DUPLICATE KEY UPDATE is_active='Y', title=VALUES(title), created_by=VALUES(created_by), created_at=CURRENT_TIMESTAMP");
    $msg = '✅ Month created and activated';
}
$months = mysqli_query($conn, "SELECT * FROM month_entries ORDER BY year DESC, month DESC");
// --------------------------------
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-calendar-check"></i> Manage Months</h1>
      <p>Create and activate academic months</p>
    </div>
  </div>

  <div class="container-fluid">
    <?php if ($msg): ?><div class="alert alert-success shadow-sm"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-body">
        <h5 class="mb-3">Create New Month</h5>
        <form method="post" class="row g-3 align-items-end">
          <div class="col-md-2">
            <label class="form-label fw-bold">Year</label>
            <input name="year" class="form-control" type="number" value="<?=date('Y')?>" required>
          </div>
          <div class="col-md-2">
            <label class="form-label fw-bold">Month (1-12)</label>
            <input name="month" class="form-control" type="number" min="1" max="12" value="<?=date('n')?>" required>
          </div>
          <div class="col-md-5">
            <label class="form-label fw-bold">Title</label>
            <input name="title" class="form-control" placeholder="e.g. September 2025" required>
          </div>
          <div class="col-md-3">
             <button class="btn btn-primary w-100"><i class="bi bi-check-circle"></i> Create & Activate</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5 class="mb-3">Existing Month Entries</h5>
        <table id="monthsTable" class="table table-striped table-bordered align-middle">
          <thead class="table-light">
            <tr>
              <th>Year</th>
              <th>Month</th>
              <th>Title</th>
              <th>Active</th>
            </tr>
          </thead>
          <tbody>
            <?php while($m=mysqli_fetch_assoc($months)): ?>
            <tr>
              <td><?=$m['year']?></td>
              <td><?=$m['month']?></td>
              <td><?=htmlspecialchars($m['title'])?></td>
              <td>
                <?php if($m['is_active'] === 'Y'): ?>
                    <span class="badge bg-success">Yes</span>
                <?php else: ?>
                    <span class="badge bg-secondary">No</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endwhile;?>
          </tbody>
        </table>
      </div>
    </div>

    <a href="dashboard.php" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
  </div>
</main>

<?php include '../includes/footer.php'; ?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
  $(document).ready(() => $('#monthsTable').DataTable({
      "order": [[ 0, "desc" ], [ 1, "desc" ]] // Default sort by Year then Month descending
  }));
</script>