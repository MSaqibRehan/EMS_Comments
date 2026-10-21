<?php
// teacher/profile.php  — accessible by teachers AND admins/superadmins
// Place this file inside the /teacher/ folder (same level as dashboard.php)
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
$conn = db_connect();

// ─── Constants ───────────────────────────────────────────────────────────────
$UPLOAD_DIR    = __DIR__ . '/../assets/profile_images/';
$UPLOAD_URL    = '../assets/profile_images/';
$MAX_FILE_SIZE = 2 * 1024 * 1024; // 2 MB
$ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

// ─── Fetch full user row ──────────────────────────────────────────────────────
$uid = (int)$user['id'];
$row = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT id, name, f_name, email, role, profile_image, qualifications, experience_years
     FROM users WHERE id = $uid LIMIT 1"));

// ─── Fetch all departments ────────────────────────────────────────────────────
$depts_res  = mysqli_query($conn, "SELECT id, name FROM departments ORDER BY name");
$all_depts  = [];
while ($d = mysqli_fetch_assoc($depts_res)) $all_depts[] = $d;

// ─── Fetch teacher's current department assignments ───────────────────────────
$td_res = mysqli_query($conn,
    "SELECT department_id, is_hod FROM teacher_departments WHERE user_id = $uid");
$my_depts = []; // [dept_id => is_hod]
while ($td = mysqli_fetch_assoc($td_res)) {
    $my_depts[(int)$td['department_id']] = (int)$td['is_hod'];
}

// ─── Handle POST ──────────────────────────────────────────────────────────────
$success = '';
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // -- Basic fields --
    $name           = trim($_POST['name'] ?? '');
    $f_name         = trim($_POST['f_name'] ?? '');
    $qualifications = trim($_POST['qualifications'] ?? '');
    $experience     = (int)($_POST['experience_years'] ?? 0);

    if ($name === '') $errors[] = 'Full name is required.';
    if ($experience < 0 || $experience > 60) $errors[] = 'Experience must be between 0 and 60 years.';

    // -- Departments --
    $chosen_depts = array_map('intval', $_POST['departments'] ?? []);
    if (empty($chosen_depts)) {
        $errors[] = 'Please select at least one department.';
    }
    $hod_depts = array_map('intval', $_POST['hod_departments'] ?? []);

    // -- Password change (optional) --
    $new_pass    = $_POST['new_password']     ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';
    $cur_pass    = $_POST['current_password'] ?? '';
    $change_pw   = ($new_pass !== '' || $cur_pass !== '');

    if ($change_pw) {
        // Verify current password
        $pw_row = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT password FROM users WHERE id = $uid LIMIT 1"));
        if (!password_verify($cur_pass, $pw_row['password'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new_pass) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($new_pass !== $confirm_pass) {
            $errors[] = 'New passwords do not match.';
        }
    }

    // -- Profile image upload (optional) --
    $new_image_path = $row['profile_image']; // keep existing by default
    if (!empty($_FILES['profile_image']['name'])) {
        $file     = $_FILES['profile_image'];
        $ftype    = mime_content_type($file['tmp_name']);
        $fsize    = $file['size'];
        $fext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed (error code ' . $file['error'] . ').';
        } elseif (!in_array($ftype, $ALLOWED_TYPES)) {
            $errors[] = 'Only JPEG, PNG, WebP, or GIF images are allowed.';
        } elseif (!in_array($fext, $allowed_ext)) {
            $errors[] = 'Invalid file extension.';
        } elseif ($fsize > $MAX_FILE_SIZE) {
            $errors[] = 'Image must be smaller than 2 MB.';
        } else {
            if (!is_dir($UPLOAD_DIR)) mkdir($UPLOAD_DIR, 0755, true);
            $filename   = 'teacher_' . $uid . '_' . time() . '.' . $fext;
            $dest       = $UPLOAD_DIR . $filename;
            if (move_uploaded_file($file['tmp_name'], $dest)) {
                // Delete old image if it exists
                if ($row['profile_image'] && file_exists($UPLOAD_DIR . basename($row['profile_image']))) {
                    unlink($UPLOAD_DIR . basename($row['profile_image']));
                }
                $new_image_path = $UPLOAD_URL . $filename;
            } else {
                $errors[] = 'Could not save image. Check server write permissions.';
            }
        }
    }

    // ── Commit if no errors ────────────────────────────────────────────────
    if (empty($errors)) {
        $name_e    = mysqli_real_escape_string($conn, $name);
        $fname_e   = mysqli_real_escape_string($conn, $f_name);
        $qual_e    = mysqli_real_escape_string($conn, $qualifications);
        $img_e     = mysqli_real_escape_string($conn, $new_image_path ?? '');
        $exp_val   = $experience;

        // Update basic profile
        $sql = "UPDATE users SET
                  name              = '$name_e',
                  f_name            = '$fname_e',
                  qualifications    = '$qual_e',
                  experience_years  = $exp_val,
                  profile_image     = " . ($img_e !== '' ? "'$img_e'" : 'NULL') . "
                WHERE id = $uid";
        mysqli_query($conn, $sql);

        // Update password if requested
        if ($change_pw && empty($errors)) {
            $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
            $hashed_e = mysqli_real_escape_string($conn, $hashed);
            mysqli_query($conn, "UPDATE users SET password = '$hashed_e' WHERE id = $uid");
        }

        // Sync departments: delete all then re-insert
        mysqli_query($conn, "DELETE FROM teacher_departments WHERE user_id = $uid");
        $stmt = mysqli_prepare($conn,
            "INSERT INTO teacher_departments (user_id, department_id, is_hod) VALUES (?, ?, ?)");
        foreach ($chosen_depts as $did) {
            $is_hod = in_array($did, $hod_depts) ? 1 : 0;
            mysqli_stmt_bind_param($stmt, 'iii', $uid, $did, $is_hod);
            mysqli_stmt_execute($stmt);
        }
        mysqli_stmt_close($stmt);

        // Refresh row & session name
        $row = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id, name, f_name, email, role, profile_image, qualifications, experience_years
             FROM users WHERE id = $uid LIMIT 1"));
        $_SESSION['user_name'] = $row['name'];

        // Refresh department assignments
        $td_res = mysqli_query($conn,
            "SELECT department_id, is_hod FROM teacher_departments WHERE user_id = $uid");
        $my_depts = [];
        while ($td = mysqli_fetch_assoc($td_res)) {
            $my_depts[(int)$td['department_id']] = (int)$td['is_hod'];
        }

        $success = 'Profile updated successfully!';
    }
}

// ─── Profile image src ────────────────────────────────────────────────────────
$avatar_src = $row['profile_image'] ?: null;
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">

  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-person-circle"></i> My Profile</h1>
      <p class="mb-0">Update your personal information, departments, and password.</p>
    </div>
  </div>

  <?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <strong><i class="bi bi-exclamation-triangle me-2"></i>Please fix the following:</strong>
      <ul class="mb-0 mt-1">
        <?php foreach ($errors as $e): ?>
          <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
      </ul>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" novalidate>

    <div class="row g-4">

      <!-- ── Left: Avatar ─────────────────────────────────────────────────── -->
      <div class="col-md-4 col-lg-3">
        <div class="card shadow-sm h-100">
          <div class="card-body text-center py-4">
            <div class="mb-3 position-relative d-inline-block">
              <img id="avatar-preview"
                   src="<?= $avatar_src ? htmlspecialchars($avatar_src) : 'https://ui-avatars.com/api/?name=' . urlencode($row['name']) . '&size=160&background=4a90d9&color=fff' ?>"
                   alt="Profile Photo"
                   class="rounded-circle border shadow"
                   style="width:140px;height:140px;object-fit:cover;">
              <label for="profile_image"
                     class="position-absolute bottom-0 end-0 bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
                     style="width:36px;height:36px;cursor:pointer;border:2px solid #fff;">
                <i class="bi bi-camera-fill" style="font-size:.9rem;"></i>
              </label>
            </div>

            <input type="file" id="profile_image" name="profile_image"
                   accept="image/*" class="d-none">
            <p class="text-muted small mb-0">JPG, PNG, WebP · max 2 MB</p>

            <hr>
            <p class="mb-1 fw-semibold"><?= htmlspecialchars($row['name']) ?></p>
            <span class="badge bg-<?= $row['role'] === 'superadmin' ? 'danger' : ($row['role'] === 'admin' ? 'warning text-dark' : 'primary') ?>">
              <?= ucfirst($row['role']) ?>
            </span>
          </div>
        </div>
      </div>

      <!-- ── Right: Fields ─────────────────────────────────────────────────── -->
      <div class="col-md-8 col-lg-9">

        <!-- Personal Information -->
        <div class="card shadow-sm mb-4">
          <div class="card-header bg-primary text-white">
            <i class="bi bi-person-lines-fill me-2"></i>Personal Information
          </div>
          <div class="card-body">
            <div class="row g-3">

              <div class="col-md-6">
                <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control"
                       value="<?= htmlspecialchars($row['name']) ?>" required>
              </div>

              <div class="col-md-6">
                <label class="form-label fw-semibold">Father's / Husband's Name</label>
                <input type="text" name="f_name" class="form-control"
                       value="<?= htmlspecialchars($row['f_name']) ?>">
              </div>

              <div class="col-md-6">
                <label class="form-label fw-semibold">Email</label>
                <input type="email" class="form-control bg-light"
                       value="<?= htmlspecialchars($row['email']) ?>" readonly>
                <div class="form-text">Email cannot be changed here.</div>
              </div>

              <div class="col-md-6">
                <label class="form-label fw-semibold">Teaching Experience</label>
                <div class="input-group">
                  <input type="number" name="experience_years" class="form-control"
                         min="0" max="60"
                         value="<?= (int)($row['experience_years'] ?? 0) ?>">
                  <span class="input-group-text">years</span>
                </div>
              </div>

              <div class="col-12">
                <label class="form-label fw-semibold">Qualifications</label>
                <textarea name="qualifications" class="form-control" rows="3"
                          placeholder="e.g. B.Ed, M.A. Education, M.Sc. Mathematics…"><?= htmlspecialchars($row['qualifications'] ?? '') ?></textarea>
              </div>

            </div>
          </div>
        </div>

        <!-- Departments -->
        <div class="card shadow-sm mb-4">
          <div class="card-header bg-success text-white">
            <i class="bi bi-diagram-3-fill me-2"></i>Departments
            <small class="opacity-75 ms-2">(select 1–3 departments)</small>
          </div>
          <div class="card-body">
            <p class="text-muted small mb-3">
              Tick the departments you teach. For each selected department,
              check <strong>"HOD"</strong> if you are the Head of Department.
            </p>

            <div class="row g-2">
              <?php foreach ($all_depts as $dept):
                $did      = (int)$dept['id'];
                $selected = array_key_exists($did, $my_depts);
                $is_hod   = $selected && $my_depts[$did] === 1;
              ?>
              <div class="col-sm-6 col-lg-4">
                <div class="border rounded p-2 dept-card <?= $selected ? 'border-success bg-success bg-opacity-10' : '' ?>"
                     id="dept-card-<?= $did ?>">
                  <!-- Department checkbox -->
                  <div class="form-check">
                    <input class="form-check-input dept-checkbox"
                           type="checkbox"
                           name="departments[]"
                           value="<?= $did ?>"
                           id="dept_<?= $did ?>"
                           <?= $selected ? 'checked' : '' ?>>
                    <label class="form-check-label fw-semibold" for="dept_<?= $did ?>">
                      <?= htmlspecialchars($dept['name']) ?>
                    </label>
                  </div>
                  <!-- HOD sub-checkbox (visible only when department is selected) -->
                  <div class="form-check ms-3 mt-1 hod-check" id="hod-wrap-<?= $did ?>"
                       style="<?= $selected ? '' : 'display:none;' ?>">
                    <input class="form-check-input"
                           type="checkbox"
                           name="hod_departments[]"
                           value="<?= $did ?>"
                           id="hod_<?= $did ?>"
                           <?= $is_hod ? 'checked' : '' ?>>
                    <label class="form-check-label text-success small fw-semibold" for="hod_<?= $did ?>">
                      <i class="bi bi-star-fill me-1"></i>I am HOD of this department
                    </label>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>

          </div>
        </div>

        <!-- Change Password -->
        <div class="card shadow-sm mb-4">
          <div class="card-header bg-warning text-dark">
            <i class="bi bi-shield-lock-fill me-2"></i>Change Password
            <small class="ms-2 opacity-75">(leave blank to keep current password)</small>
          </div>
          <div class="card-body">
            <div class="row g-3">

              <div class="col-md-4">
                <label class="form-label fw-semibold">Current Password</label>
                <div class="input-group">
                  <input type="password" name="current_password" id="cur_pass"
                         class="form-control" placeholder="Enter current password">
                  <button class="btn btn-outline-secondary toggle-pw" type="button"
                          data-target="cur_pass">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
              </div>

              <div class="col-md-4">
                <label class="form-label fw-semibold">New Password</label>
                <div class="input-group">
                  <input type="password" name="new_password" id="new_pass"
                         class="form-control" placeholder="Min. 6 characters">
                  <button class="btn btn-outline-secondary toggle-pw" type="button"
                          data-target="new_pass">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
              </div>

              <div class="col-md-4">
                <label class="form-label fw-semibold">Confirm New Password</label>
                <div class="input-group">
                  <input type="password" name="confirm_password" id="conf_pass"
                         class="form-control" placeholder="Repeat new password">
                  <button class="btn btn-outline-secondary toggle-pw" type="button"
                          data-target="conf_pass">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
              </div>

            </div>
          </div>
        </div>

        <!-- Save button -->
        <div class="d-flex justify-content-end gap-2">
          <a href="dashboard.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-1"></i>Cancel
          </a>
          <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-save me-1"></i>Save Changes
          </button>
        </div>

      </div><!-- /col right -->
    </div><!-- /row -->
  </form>

</main>

<?php include '../includes/footer.php'; ?>

<style>
.dept-card { transition: background .2s, border-color .2s; }
.dept-card.active-dept { border-color: #198754 !important; background: rgba(25,135,84,.08) !important; }
</style>

<script>
// ── Avatar preview ──────────────────────────────────────────────────────────
document.getElementById('profile_image').addEventListener('change', function () {
  if (!this.files[0]) return;
  const reader = new FileReader();
  reader.onload = e => document.getElementById('avatar-preview').src = e.target.result;
  reader.readAsDataURL(this.files[0]);
});

// ── Department checkbox → show/hide HOD sub-checkbox ───────────────────────
document.querySelectorAll('.dept-checkbox').forEach(function (cb) {
  cb.addEventListener('change', function () {
    const did    = this.value;
    const wrap   = document.getElementById('hod-wrap-' + did);
    const card   = document.getElementById('dept-card-' + did);
    const hodCb  = document.getElementById('hod_' + did);
    if (this.checked) {
      wrap.style.display = '';
      card.classList.add('active-dept');
    } else {
      wrap.style.display = 'none';
      if (hodCb) hodCb.checked = false;
      card.classList.remove('active-dept');
    }
  });

  // Set initial visual state on page load
  if (cb.checked) {
    document.getElementById('dept-card-' + cb.value).classList.add('active-dept');
  }
});

// ── Password show/hide toggle ───────────────────────────────────────────────
document.querySelectorAll('.toggle-pw').forEach(function (btn) {
  btn.addEventListener('click', function () {
    const input = document.getElementById(this.dataset.target);
    const icon  = this.querySelector('i');
    if (input.type === 'password') {
      input.type = 'text';
      icon.className = 'bi bi-eye-slash';
    } else {
      input.type = 'password';
      icon.className = 'bi bi-eye';
    }
  });
});
</script>
