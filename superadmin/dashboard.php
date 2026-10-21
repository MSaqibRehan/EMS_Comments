<?php
// superadmin/dashboard.php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
if ($user['role'] !== 'superadmin') die('Access denied');
$conn = db_connect();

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
      <h1><i class="bi bi-shield-lock"></i> Superadmin Dashboard</h1>
      <p>Manage system-wide settings, users, and classes</p>
    </div>
  </div>

  <div class="row g-4">

    <!-- ── Profile Card ────────────────────────────────────────────────────── -->
    <div class="col-12">
      <div class="card shadow-sm border-0 overflow-hidden">
        <div class="card-body p-0">
          <div class="d-flex flex-column flex-md-row align-items-center align-items-md-stretch">

            <!-- Avatar strip -->
            <div class="bg-danger text-white d-flex flex-column align-items-center justify-content-center px-4 py-4"
                 style="min-width:190px;">
              <?php $avatar = $profile['profile_image'] ?: null; ?>
              <img src="<?= $avatar ? htmlspecialchars($avatar) : 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&size=120&background=ffffff&color=dc3545' ?>"
                   alt="Avatar"
                   class="rounded-circle border border-3 border-white shadow mb-3"
                   style="width:110px;height:110px;object-fit:cover;">
              <span class="badge bg-white text-danger fw-semibold px-3 py-2 rounded-pill">Super Admin</span>
            </div>

            <!-- Info section -->
            <div class="flex-grow-1 p-4">
              <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                  <h4 class="mb-0 fw-bold"><?= htmlspecialchars($user['name']) ?></h4>
                  <p class="text-muted mb-2 small"><?= htmlspecialchars($user['email'] ?? '') ?></p>
                </div>
                <a href="../teacher/profile.php" class="btn btn-outline-danger btn-sm">
                  <i class="bi bi-pencil-square me-1"></i>Edit Profile
                </a>
              </div>

              <div class="row g-3 mt-1">
                <!-- Experience -->
                <div class="col-sm-6 col-lg-3">
                  <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center" style="width:38px;height:38px;flex-shrink:0;">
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
                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center mt-1" style="width:38px;height:38px;flex-shrink:0;">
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
    <div class="col-md-4 col-sm-6">
      <a href="manage_admins.php" class="text-decoration-none">
        <div class="card h-100 text-center shadow-sm border-0 hover-card">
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
        <div class="card h-100 text-center shadow-sm border-0 hover-card">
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
        <div class="card h-100 text-center shadow-sm border-0 hover-card">
          <div class="card-body py-4">
            <i class="bi bi-collection display-5 text-warning"></i>
            <h5 class="mt-3 text-dark">Manage Classes</h5>
            <p class="text-muted small mb-0">Oversee class structure and sections</p>
          </div>
        </div>
      </a>
    </div>

    <div class="col-md-4 col-sm-6">
      <a href="manage_access.php" class="text-decoration-none">
        <div class="card h-100 text-center shadow-sm border-0 hover-card">
          <div class="card-body py-4">
            <i class="bi bi-key-fill display-5 text-info"></i>
            <h5 class="mt-3 text-dark">Manage Access</h5>
            <p class="text-muted small mb-0">Control user permissions and access</p>
          </div>
        </div>
      </a>
    </div>

    <div class="col-md-4 col-sm-6">
      <a href="../teacher/profile.php" class="text-decoration-none">
        <div class="card h-100 text-center shadow-sm border-0 hover-card">
          <div class="card-body py-4">
            <i class="bi bi-person-circle display-5 text-secondary"></i>
            <h5 class="mt-3 text-dark">My Profile</h5>
            <p class="text-muted small mb-0">Update photo, qualifications &amp; password</p>
          </div>
        </div>
      </a>
    </div>

    <div class="col-md-4 col-sm-6">
      <a href="../auth/logout.php" class="text-decoration-none">
        <div class="card h-100 text-center shadow-sm border-0 hover-card">
          <div class="card-body py-4">
            <i class="bi bi-box-arrow-right display-5 text-danger"></i>
            <h5 class="mt-3 text-dark">Logout</h5>
            <p class="text-muted small mb-0">Securely sign out of the system</p>
          </div>
        </div>
      </a>
    </div>

  </div>
</main>

<?php include '../includes/footer.php'; ?>

<style>
.hover-card { transition: transform .2s, box-shadow .2s; cursor: pointer; }
.hover-card:hover { transform: translateY(-5px); box-shadow: 0 8px 24px rgba(0,0,0,.13) !important; }
</style>