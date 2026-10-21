<?php
require_once __DIR__ . '/../mont_helpers.php';
require_login();
$user = current_user();
if (!mont_is_admin($user)) die('Access denied');
$conn = db_connect();

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';

    if ($action === 'create') {
        $year  = intval($_POST['year'] ?? 0);
        $month = intval($_POST['month'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $activate = !empty($_POST['activate']);

        if ($year < 2000 || $month < 1 || $month > 12 || $title === '') {
            $err = 'Please enter a valid year, month (1-12) and title.';
        } elseif (mont_rows($conn, "SELECT id FROM mont_months WHERE title = ?", 's', [$title])) {
            $err = 'A Montessori month with this title already exists.';
        } else {
            $uid = (int)$user['id'];
            if ($activate) mysqli_query($conn, "UPDATE mont_months SET is_active='N'");
            $flag = $activate ? 'Y' : 'N';
            $stmt = mysqli_prepare($conn, "INSERT INTO mont_months (year, month, title, is_active, created_by) VALUES (?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'iissi', $year, $month, $title, $flag, $uid);
            mysqli_stmt_execute($stmt);
            $msg = $activate ? 'Month created and activated.' : 'Month created (not active).';
        }
    } elseif ($action === 'activate' || $action === 'deactivate') {
        $id = intval($_POST['id'] ?? 0);
        if ($id && mont_rows($conn, "SELECT id FROM mont_months WHERE id = ?", 'i', [$id])) {
            if ($action === 'activate') {
                mysqli_query($conn, "UPDATE mont_months SET is_active='N'");   // one active month at a time
                mysqli_query($conn, "UPDATE mont_months SET is_active='Y' WHERE id = $id");
                $msg = 'Month activated. Teachers can now enter / edit feedback for it.';
            } else {
                mysqli_query($conn, "UPDATE mont_months SET is_active='N' WHERE id = $id");
                $msg = 'Month deactivated.';
            }
        }
    }
}
$months = mont_all_months($conn);
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-calendar-check"></i> Manage Montessori Months</h1>
      <p>Pre-Nursery, Nursery and K.G follow their own months (separate from Manage Months of the other classes)</p>
    </div>
  </div>

  <div class="container-fluid">
    <?php if ($msg): ?><div class="alert alert-success shadow-sm"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger shadow-sm"><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-body">
        <h5 class="mb-3">Create New Month</h5>
        <form method="post" class="row g-3 align-items-end">
          <input type="hidden" name="action" value="create">
          <div class="col-md-2">
            <label class="form-label fw-bold">Year</label>
            <input name="year" class="form-control" type="number" value="<?= date('Y') ?>" required>
          </div>
          <div class="col-md-2">
            <label class="form-label fw-bold">Month (1-12)</label>
            <input name="month" class="form-control" type="number" min="1" max="12" value="<?= date('n') ?>" required>
            <div class="form-text">Used for sorting. For &ldquo;Aug &amp; Sep&rdquo; use 9.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-bold">Title (printed on the report)</label>
            <input name="title" class="form-control" placeholder="e.g. August &amp; September 2026" required>
          </div>
          <div class="col-md-2">
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" name="activate" id="activate" value="1" checked>
              <label class="form-check-label" for="activate">Activate now</label>
            </div>
          </div>
          <div class="col-md-2">
            <button class="btn btn-primary w-100"><i class="bi bi-check-circle"></i> Create</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5 class="mb-3">Existing Montessori Months</h5>
        <div class="table-responsive">
          <table class="table table-striped table-bordered align-middle">
            <thead class="table-light">
              <tr><th>Year</th><th>Month</th><th>Title</th><th>Active</th><th style="width:160px">Action</th></tr>
            </thead>
            <tbody>
              <?php if (!$months): ?>
                <tr><td colspan="5" class="text-center text-muted">No months yet.</td></tr>
              <?php endif; ?>
              <?php foreach ($months as $m): ?>
                <tr>
                  <td><?= (int)$m['year'] ?></td>
                  <td><?= (int)$m['month'] ?></td>
                  <td><?= htmlspecialchars($m['title']) ?></td>
                  <td><?= $m['is_active'] === 'Y' ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                  <td>
                    <form method="post" class="d-inline">
                      <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                      <?php if ($m['is_active'] === 'Y'): ?>
                        <input type="hidden" name="action" value="deactivate">
                        <button class="btn btn-sm btn-outline-secondary">Deactivate</button>
                      <?php else: ?>
                        <input type="hidden" name="action" value="activate">
                        <button class="btn btn-sm btn-outline-success">Activate</button>
                      <?php endif; ?>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <p class="text-muted small mb-0">Only the active month can be filled or edited by teachers. Reports can be printed for any month.</p>
      </div>
    </div>

    <a href="dashboard.php" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
  </div>
</main>

<?php include '../includes/footer.php'; ?>
