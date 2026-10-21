<?php
require_once __DIR__ . '/../mont_helpers.php';
require_login();
$user = current_user();
if (!mont_is_admin($user)) die('Access denied');
$conn = db_connect();

$msg = '';
$allSections = mont_sections_for_user($conn, $user);      // admin => all Montessori sections
$validSectionIds = array_map(fn($s) => (int)$s['section_id'], $allSections);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $picked = $_POST['teacher'] ?? [];
    $uid = (int)$user['id'];
    foreach ($validSectionIds as $sid) {
        $tid = intval($picked[$sid] ?? 0);
        if ($tid > 0) {
            $stmt = mysqli_prepare($conn,
                "INSERT INTO mont_class_teachers (section_id, teacher_id, assigned_by) VALUES (?,?,?)
                 ON DUPLICATE KEY UPDATE teacher_id = VALUES(teacher_id), assigned_by = VALUES(assigned_by), assigned_at = CURRENT_TIMESTAMP");
            mysqli_stmt_bind_param($stmt, 'iii', $sid, $tid, $uid);
            mysqli_stmt_execute($stmt);
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM mont_class_teachers WHERE section_id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $sid);
            mysqli_stmt_execute($stmt);
        }
    }
    $msg = 'Class teachers saved.';
}

$allSections = mont_sections_for_user($conn, $user);      // reload with fresh teacher names
$current = [];
foreach (mont_rows($conn, "SELECT section_id, teacher_id FROM mont_class_teachers") as $r) $current[(int)$r['section_id']] = (int)$r['teacher_id'];
$teachers = mont_rows($conn, "SELECT id, name, role FROM users WHERE role IN ('teacher','admin') AND (status = 1 OR id IN (SELECT teacher_id FROM mont_class_teachers)) ORDER BY name");
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-person-check"></i> Montessori Class Teachers</h1>
      <p>Only the class teacher of a section can enter its Montessori feedback</p>
    </div>
  </div>

  <div class="container-fluid">
    <?php if ($msg): ?><div class="alert alert-success shadow-sm"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <form method="post">
          <table class="table table-bordered align-middle">
            <thead class="table-light"><tr><th style="width:25%">Class</th><th style="width:25%">Section</th><th>Class Teacher</th></tr></thead>
            <tbody>
              <?php foreach ($allSections as $s): $sid = (int)$s['section_id']; ?>
                <tr>
                  <td class="fw-bold"><?= htmlspecialchars($s['class_title']) ?></td>
                  <td><?= htmlspecialchars($s['section_title']) ?></td>
                  <td>
                    <select name="teacher[<?= $sid ?>]" class="form-select">
                      <option value="">-- Not assigned --</option>
                      <?php foreach ($teachers as $t): ?>
                        <option value="<?= (int)$t['id'] ?>" <?= (($current[$sid] ?? 0) === (int)$t['id']) ? 'selected' : '' ?>>
                          <?= htmlspecialchars($t['name']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <div class="text-end">
            <button class="btn btn-primary px-5"><i class="bi bi-save"></i> Save</button>
          </div>
        </form>
      </div>
    </div>

    <a href="dashboard.php" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
  </div>
</main>

<?php include '../includes/footer.php'; ?>
