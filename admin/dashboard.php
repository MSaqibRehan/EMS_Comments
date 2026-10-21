<?php
// teacher/dashboard.php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
$conn = db_connect();

// Fetch extended profile (photo + departments)
$uid     = (int)$user['id'];
$profile = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT profile_image, qualifications, experience_years FROM users WHERE id = $uid LIMIT 1"));

$dept_res = mysqli_query($conn,
    "SELECT d.name, td.is_hod
     FROM teacher_departments td
     JOIN departments d ON d.id = td.department_id
     WHERE td.user_id = $uid ORDER BY d.name");
$my_depts = [];
while ($d = mysqli_fetch_assoc($dept_res)) $my_depts[] = $d;
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-person-badge"></i> Teacher Dashboard</h1>
      <p>Welcome back, <?= htmlspecialchars($user['name']) ?>. Manage your student comments below.</p>
    </div>
  </div>

  <div class="row g-4">

    <!-- ── Profile Card ────────────────────────────────────────────────────── -->
    <div class="col-12">
      <div class="card shadow-sm border-0 overflow-hidden">
        <div class="card-body p-0">
          <div class="d-flex flex-column flex-md-row align-items-center align-items-md-stretch">

            <!-- Avatar strip -->
            <div class="bg-primary text-white d-flex flex-column align-items-center justify-content-center px-4 py-4"
                 style="min-width:190px;">
              <?php $avatar = $profile['profile_image'] ?: null; ?>
              <img src="<?= $avatar ? htmlspecialchars($avatar) : 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&size=120&background=ffffff&color=4a90d9' ?>"
                   alt="Avatar"
                   class="rounded-circle border border-3 border-white shadow mb-3"
                   style="width:110px;height:110px;object-fit:cover;">
              <span class="badge bg-white text-primary fw-semibold px-3 py-2 rounded-pill">Teacher</span>
            </div>

            <!-- Info section -->
            <div class="flex-grow-1 p-4">
              <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                  <h4 class="mb-0 fw-bold"><?= htmlspecialchars($user['name']) ?></h4>
                  <p class="text-muted mb-2 small"><?= htmlspecialchars($user['email'] ?? '') ?></p>
                </div>
                <a href="profile.php" class="btn btn-outline-primary btn-sm">
                  <i class="bi bi-pencil-square me-1"></i>Edit Profile
                </a>
              </div>

              <div class="row g-3 mt-1">
                <!-- Experience -->
                <div class="col-sm-6 col-lg-3">
                  <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width:38px;height:38px;flex-shrink:0;">
                      <i class="bi bi-clock-history"></i>
                    </div>
                    <div>
                      <div class="small text-muted">Experience</div>
                      <div class="fw-semibold">
                        <?= (int)($profile['experience_years'] ?? 0) ?> yr<?= (int)($profile['experience_years'] ?? 0) !== 1 ? 's' : '' ?>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Qualifications -->
                <div class="col-sm-6 col-lg-4">
                  <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width:38px;height:38px;flex-shrink:0;">
                      <i class="bi bi-mortarboard-fill"></i>
                    </div>
                    <div>
                      <div class="small text-muted">Qualifications</div>
                      <div class="fw-semibold" style="font-size:.9rem;">
                        <?= $profile['qualifications'] ? htmlspecialchars($profile['qualifications']) : '<span class="text-muted fst-italic">Not set</span>' ?>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Departments -->
                <div class="col-lg-5">
                  <div class="d-flex align-items-start gap-2">
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center mt-1" style="width:38px;height:38px;flex-shrink:0;">
                      <i class="bi bi-diagram-3-fill"></i>
                    </div>
                    <div>
                      <div class="small text-muted mb-1">Departments</div>
                      <?php if ($my_depts): ?>
                        <div class="d-flex flex-wrap gap-1">
                          <?php foreach ($my_depts as $d): ?>
                            <span class="badge rounded-pill <?= $d['is_hod'] ? 'bg-warning text-dark' : 'bg-secondary' ?>">
                              <?php if ($d['is_hod']): ?><i class="bi bi-star-fill me-1" style="font-size:.65rem;"></i><?php endif; ?>
                              <?= htmlspecialchars($d['name']) ?>
                            </span>
                          <?php endforeach; ?>
                        </div>
                      <?php else: ?>
                        <span class="text-muted fst-italic small">No departments assigned</span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>
    <!-- ── /Profile Card ───────────────────────────────────────────────────── -->

    <!-- Quick-action cards -->
    <div class="col-md-6 col-lg-4">
      <a class="card p-4 text-decoration-none bg-primary text-white shadow-lg h-100" href="add_comments.php">
        <div class="d-flex align-items-center">
          <i class="bi bi-pencil-square me-3" style="font-size:2rem;"></i>
          <div>
            <h5 class="card-title mb-1">Add / Update Comments</h5>
            <p class="card-text small opacity-75 mb-0">Enter or modify comments for your students.</p>
          </div>
        </div>
      </a>
    </div>

    <div class="col-md-6 col-lg-4">
      <a class="card p-4 text-decoration-none bg-info text-white shadow-lg h-100" href="../admin/manage_students.php">
        <div class="d-flex align-items-center">
          <i class="bi bi-people-fill me-3" style="font-size:2rem;"></i>
          <div>
            <h5 class="card-title mb-1">Manage Students</h5>
            <p class="card-text small opacity-75 mb-0">View student lists and class details.</p>
          </div>
        </div>
      </a>
    </div>

    <div class="col-md-6 col-lg-4">
      <a class="card p-4 text-decoration-none bg-success text-white shadow-lg h-100" href="view_reports.php">
        <div class="d-flex align-items-center">
          <i class="bi bi-list-check me-3" style="font-size:2rem;"></i>
          <div>
            <h5 class="card-title mb-1">View Submitted Reports</h5>
            <p class="card-text small opacity-75 mb-0">Check the status of all your completed comment sets.</p>
          </div>
        </div>
      </a>
    </div>

    <div class="col-md-6 col-lg-4">
      <a class="card p-4 text-decoration-none bg-secondary text-white shadow-lg h-100" href="profile.php">
        <div class="d-flex align-items-center">
          <i class="bi bi-person-circle me-3" style="font-size:2rem;"></i>
          <div>
            <h5 class="card-title mb-1">My Profile</h5>
            <p class="card-text small opacity-75 mb-0">Update photo, qualifications, departments &amp; password.</p>
          </div>
        </div>
      </a>
    </div>

    <div class="col-md-6 col-lg-4">
      <a class="card p-4 text-decoration-none bg-danger text-white shadow-lg h-100" href="../auth/logout.php">
        <div class="d-flex align-items-center">
          <i class="bi bi-box-arrow-right me-3" style="font-size:2rem;"></i>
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