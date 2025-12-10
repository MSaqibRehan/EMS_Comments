<?php
// Core PHP logic remains at the top
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
// if($user['role']!=='teacher') die('Access denied');
$conn = db_connect();
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-person-badge"></i> Teacher Dashboard</h1>
      <p>Welcome back, <?=htmlspecialchars($user['name'])?>. Manage your student comments below.</p>
    </div>
  </div>

  <div class="row">
    
    <div class="col-12 mb-4">
        <div class="p-4 bg-light text-dark rounded-3 shadow-sm">
            <h3 class="h4">System Status</h3>
            <p class="lead mb-0">You are currently logged in as a **Teacher** (User ID: <?=htmlspecialchars($user['id'] ?? 'N/A')?>).</p>
        </div>
    </div>

    <div class="col-md-6 col-lg-4 mb-4">
        <a class="card p-4 text-decoration-none bg-primary text-white shadow-lg h-100 transition-shadow hover:shadow-xl" href="add_comments.php">
            <div class="d-flex align-items-center">
                <i class="bi bi-pencil-square me-3" style="font-size: 2rem;"></i>
                <div>
                    <h5 class="card-title mb-1">Add / Update Comments</h5>
                    <p class="card-text small opacity-75 mb-0">Enter or modify comments for your students.</p>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-6 col-lg-4 mb-4">
        <a class="card p-4 text-decoration-none bg-info text-white shadow-lg h-100 transition-shadow hover:shadow-xl" href="../admin/manage_students.php">
            <div class="d-flex align-items-center">
                <i class="bi bi-people-fill me-3" style="font-size: 2rem;"></i>
                <div>
                    <h5 class="card-title mb-1">Manage Students</h5>
                    <p class="card-text small opacity-75 mb-0">View student lists and class details.</p>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-6 col-lg-4 mb-4">
        
            <a class="card p-4 text-decoration-none bg-success text-white shadow-lg h-100 transition-shadow hover:shadow-xl" href="view_reports.php">
            <div class="d-flex align-items-center">
                <i class="bi bi-list-check me-3" style="font-size: 2rem;"></i>
                <div>
                    <h5 class="card-title mb-1">View Submitted Reports</h5>
                    <p class="card-text small opacity-75 mb-0">Check the status of all your completed comment sets.</p>
                </div>
            </div>
            </a>
        
    </div>

    <div class="col-md-6 col-lg-4 mb-4">
        <a class="card p-4 text-decoration-none bg-danger text-white shadow-lg h-100 transition-shadow hover:shadow-xl" href="../auth/logout.php">
            <div class="d-flex align-items-center">
                <i class="bi bi-box-arrow-right me-3" style="font-size: 2rem;"></i>
                <div>
                    <h5 class="card-title mb-1">Logout</h5>
                    <p class="card-text small opacity-75 mb-0">Securely sign out of your account.</p>
                </div>
            </div>
        </a>
    </div>

  </div>
</main>

<?php include '../includes/footer.php'; ?>