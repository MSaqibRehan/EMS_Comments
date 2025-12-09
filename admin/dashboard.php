<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
// if($user['role']!=='admin') die('Access denied');
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-speedometer"></i> Dashboard</h1>
      <p>Welcome to EMS Comments System Dashboard</p>
    </div>
  </div>

  <div class="container">
    <h3>Welcome, <?= htmlspecialchars($user['name']) ?></h3>
    <div class="row mt-4">
      <div class="col-md-3 mb-3">
        <a class="card p-3 text-decoration-none text-dark" href="manage_months.php">
          <h5>Manage Months</h5>
        </a>
      </div>
      <div class="col-md-3 mb-3">
        <a class="card p-3 text-decoration-none text-dark" href="manage_classes.php">
          <h5>Manage Classes/Sections</h5>
        </a>
      </div>
      <div class="col-md-3 mb-3">
        <a class="card p-3 text-decoration-none text-dark" href="generate_report.php">
          <h5>Generate Reports</h5>
        </a>
      </div>
      <div class="col-md-3 mb-3">
        <a class="card p-3 text-decoration-none text-dark" href="../teacher/dashboard.php">
          <h5>Preview Teacher View</h5>
        </a>
      </div>
    </div>
  </div>
</main>

<?php include '../includes/footer.php'; ?>
