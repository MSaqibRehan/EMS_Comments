<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
if ($user['role'] !== 'superadmin') die('Access denied');
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-shield-lock"></i> Superadmin Dashboard</h1>
      <p>Manage system-wide settings, users, and classes</p>
    </div>
  </div>

  <div class="container-fluid">
    <div class="alert alert-danger shadow-sm mb-4" role="alert">
      <strong>Welcome, <?= htmlspecialchars($user['name']) ?>!</strong> You have full control over the EMS system.
    </div>

    <div class="row g-4">
      <div class="col-md-4 col-sm-6">
        <a href="manage_admins.php" class="text-decoration-none">
          <div class="card h-100 text-center shadow-sm border-0 hover-shadow">
            <div class="card-body py-4">
              <i class="bi bi-person-gear display-5 text-primary"></i>
              <h5 class="mt-3 text-dark">Manage Admins</h5>
              <p class="text-muted small mb-0">Add or update system admins</p>
            </div>
          </div>
        </a>
      </div>

      <div class="col-md-4 col-sm-6">
        <a href="manage_teachers.php" class="text-decoration-none">
          <div class="card h-100 text-center shadow-sm border-0 hover-shadow">
            <div class="card-body py-4">
              <i class="bi bi-person-badge display-5 text-success"></i>
              <h5 class="mt-3 text-dark">Manage Teachers</h5>
              <p class="text-muted small mb-0">Add, edit, or remove teacher accounts</p>
            </div>
          </div>
        </a>
      </div>

      <div class="col-md-4 col-sm-6">
        <a href="../admin/manage_classes.php" class="text-decoration-none">
          <div class="card h-100 text-center shadow-sm border-0 hover-shadow">
            <div class="card-body py-4">
              <i class="bi bi-collection display-5 text-warning"></i>
              <h5 class="mt-3 text-dark">Manage Classes</h5>
              <p class="text-muted small mb-0">Oversee class structure and sections</p>
            </div>
          </div>
        </a>
      </div>
    </div>
  </div>
</main>

<?php include '../includes/footer.php'; ?>

<style>
  .hover-shadow:hover {
    transform: translateY(-5px);
    transition: 0.3s ease;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
  }
</style>
