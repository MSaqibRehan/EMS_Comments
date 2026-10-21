<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
if (!is_admin_user($user)) die('Access denied');
$conn = db_connect();

$msg = '';
$msg_type = 'success';

/* every class-section of the school, grouped by class */
$rows = [];
$res = mysqli_query($conn, "SELECT c.id AS class_id, c.title AS class_title, s.id AS section_id, s.title AS section_title
                            FROM classes c JOIN sections s ON s.class_id = c.id
                            ORDER BY c.id, s.title");
while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
$validSections = array_map(fn($r) => (int)$r['section_id'], $rows);

/* ---- SAVE ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $picked = $_POST['teacher'] ?? [];
    $uid = (int)$user['id'];
    $ins = mysqli_prepare($conn,
        "INSERT INTO class_teachers (section_id, teacher_id, assigned_by) VALUES (?,?,?)
         ON DUPLICATE KEY UPDATE teacher_id = VALUES(teacher_id), assigned_by = VALUES(assigned_by), assigned_at = CURRENT_TIMESTAMP");
    $del = mysqli_prepare($conn, "DELETE FROM class_teachers WHERE section_id = ?");
    $skipped = [];
    foreach ($validSections as $sid) {
        $tid = intval($picked[$sid] ?? 0);
        if ($tid > 0) {
            // only real teacher accounts can be class teachers (role check is case-insensitive)
            $ok = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM users WHERE id = $tid AND LOWER(role) = 'teacher'"));
            if (!$ok[0]) { $skipped[] = $sid; continue; }
            mysqli_stmt_bind_param($ins, 'iii', $sid, $tid, $uid);
            mysqli_stmt_execute($ins);
        } else {
            mysqli_stmt_bind_param($del, 'i', $sid);
            mysqli_stmt_execute($del);
        }
    }
    if ($skipped) { $msg = 'Saved, but ' . count($skipped) . ' section(s) were skipped because the selected user is not a teacher account.'; $msg_type = 'warning'; }
    else { $msg = 'Class teachers saved.'; }
}

$current = [];
foreach (mysqli_fetch_all(mysqli_query($conn, "SELECT section_id, teacher_id FROM class_teachers"), MYSQLI_ASSOC) as $r) {
    $current[(int)$r['section_id']] = (int)$r['teacher_id'];
}
$teachers = mysqli_fetch_all(mysqli_query($conn,
    "SELECT id, name FROM users
     WHERE LOWER(role) = 'teacher' AND (status = 1 OR id IN (SELECT teacher_id FROM class_teachers))
     ORDER BY name"), MYSQLI_ASSOC);

$byClass = [];
foreach ($rows as $r) {
    $byClass[$r['class_id']]['title'] = $r['class_title'];
    $byClass[$r['class_id']]['sections'][] = $r;
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-person-check"></i> Class Teachers</h1>
      <p>A class teacher manages the students of his/her own class only. Admins and superadmin can manage all students.</p>
    </div>
  </div>

  <div class="container-fluid">
    <?php if ($msg): ?><div class="alert alert-<?= $msg_type ?> shadow-sm"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <form method="post">
      <?php foreach ($byClass as $cid => $cls): ?>
        <div class="card shadow-sm border-0 mb-3 class-block">
          <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <strong class="text-primary"><?= htmlspecialchars($cls['title']) ?></strong>
            <div class="d-flex align-items-center gap-2">
              <span class="small text-muted">Same teacher for all sections:</span>
              <select class="form-select form-select-sm set-all" style="width:220px">
                <option value="">-- choose --</option>
                <option value="0">Not assigned</option>
                <?php foreach ($teachers as $t): ?>
                  <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="card-body p-0">
            <table class="table table-bordered align-middle mb-0">
              <tbody>
              <?php foreach ($cls['sections'] as $s): $sid = (int)$s['section_id']; ?>
                <tr>
                  <td style="width:30%" class="fw-bold"><?= htmlspecialchars($s['section_title']) ?></td>
                  <td>
                    <select name="teacher[<?= $sid ?>]" class="form-select section-teacher">
                      <option value="0">-- Not assigned --</option>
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
          </div>
        </div>
      <?php endforeach; ?>

      <div class="text-end mb-4">
        <button class="btn btn-primary px-5"><i class="bi bi-save"></i> Save</button>
      </div>
    </form>

    <a href="dashboard.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
  </div>
</main>

<?php include '../includes/footer.php'; ?>

<script>
document.querySelectorAll('.set-all').forEach(function (sel) {
  sel.addEventListener('change', function () {
    if (this.value === '') return;
    var v = this.value;
    this.closest('.class-block').querySelectorAll('.section-teacher').forEach(function (t) { t.value = v; });
    this.value = '';
  });
});
</script>
