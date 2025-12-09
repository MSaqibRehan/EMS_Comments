<?php
// Core PHP logic remains at the top to ensure variables are defined before includes run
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
      <!-- Dynamic dashboard title for the Teacher role -->
      <h1><i class="bi bi-person-badge"></i> Teacher Dashboard</h1>
      <p>Welcome back, <?=htmlspecialchars($user['name'])?>. Manage your student comments below.</p>
    </div>
  </div>

  <div class="row">
    
    <!-- Welcome Card (Adapting the original welcome message into a dedicated info panel) -->
    <div class="col-12 mb-4">
        <div class="p-4 bg-light text-dark rounded-3 shadow-sm">
            <h3 class="h4">System Status</h3>
            <p class="lead mb-0">You are currently logged in as a **Teacher** (User ID: <?=htmlspecialchars($user['id'] ?? 'N/A')?>).</p>
        </div>
    </div>

    <!-- Original Content: Add / Update Comments Link -->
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

    <!-- Example Card: View Submitted Reports (for a fuller dashboard look) -->
    <div class="col-md-6 col-lg-4 mb-4">
        <div class="card p-4 text-decoration-none bg-success text-white shadow-lg h-100 transition-shadow">
            <div class="d-flex align-items-center">
                <i class="bi bi-list-check me-3" style="font-size: 2rem;"></i>
                <div>
                    <h5 class="card-title mb-1">View Submitted Reports</h5>
                    <p class="card-text small opacity-75 mb-0">Check the status of all your completed comment sets.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Logout Card (since the original page had a visible logout link) -->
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
