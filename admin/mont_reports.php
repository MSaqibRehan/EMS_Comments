<?php
require_once __DIR__ . '/../mont_helpers.php';
require_login();
$user = current_user();
$conn = db_connect();

$months   = mont_all_months($conn);
$sections = mont_sections_for_user($conn, $user);          // admin: all 9, teacher: own only
$classes  = [];
foreach ($sections as $s) $classes[(int)$s['class_id']] = $s['class_title'];

$month_id   = intval($_GET['month'] ?? 0);
$class_id   = intval($_GET['class'] ?? 0);
$section_id = intval($_GET['section'] ?? 0) ?: null;

$view = null;
if ($month_id && $class_id && isset($classes[$class_id])) {
    $allowed = [];
    foreach ($sections as $s) if ((int)$s['class_id'] === $class_id) $allowed[] = (int)$s['section_id'];
    if ($section_id !== null && !in_array($section_id, $allowed, true)) $section_id = null;

    $structure = mont_class_structure($conn, $class_id);
    $students  = mont_report_students($conn, $month_id, $class_id, $section_id, null, $allowed);
    $ratings   = mont_report_ratings($conn, $month_id, array_column($students, 'id'));
    $view = ['structure' => $structure, 'students' => $students, 'ratings' => $ratings];
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-file-earmark-pdf"></i> Montessori Reports</h1>
      <p>Behavior and Academic Progress Reports for Pre-Nursery, Nursery and K.G</p>
    </div>
  </div>

  <div class="container-fluid">
    <?php if (empty($sections)): ?>
      <div class="alert alert-warning shadow-sm">No Montessori sections were found.</div>
    <?php else: ?>

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-body">
        <form method="get" class="row g-3">
          <div class="col-md-3">
            <label class="form-label fw-bold">Month</label>
            <select name="month" class="form-select" required>
              <option value="">Select Month</option>
              <?php foreach ($months as $m): ?>
                <option value="<?= (int)$m['id'] ?>" <?= $month_id === (int)$m['id'] ? 'selected' : '' ?>><?= htmlspecialchars(mont_month_title($m)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-bold">Class</label>
            <select name="class" id="class_select" class="form-select" required>
              <option value="">Select Class</option>
              <?php foreach ($classes as $cid => $ct): ?>
                <option value="<?= $cid ?>" <?= $class_id === $cid ? 'selected' : '' ?>><?= htmlspecialchars($ct) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label fw-bold">Section</label>
            <select name="section" id="section_select" class="form-select">
              <option value="">All Sections</option>
            </select>
          </div>
          <div class="col-md-3 d-flex align-items-end">
            <button class="btn btn-primary w-100"><i class="bi bi-search"></i> Generate View</button>
          </div>
        </form>
      </div>
    </div>

    <?php if ($view): ?>
      <?php
        $qs = 'month=' . $month_id . '&class=' . $class_id . ($section_id ? '&section=' . $section_id : '');
        $className = $classes[$class_id];
        $secLabel = 'All sections';
        foreach ($sections as $s) if ((int)$s['section_id'] === $section_id) $secLabel = $s['section_title'];
      ?>
      <div class="alert alert-info d-flex justify-content-between align-items-center mb-4 shadow-sm">
        <span>
          <strong><?= htmlspecialchars($className) ?></strong> &mdash; <?= htmlspecialchars($secLabel) ?>
          &nbsp;|&nbsp; <?= count($view['students']) ?> students
        </span>
        <?php if ($view['students']): ?>
          <a href="export_mont_pdf.php?<?= $qs ?>" class="btn btn-success" target="_blank">
            <i class="bi bi-file-pdf"></i> Download <?= $section_id ? 'Section' : 'All' ?> Reports (PDF)
          </a>
        <?php endif; ?>
      </div>

      <div class="card shadow-sm border-0">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Roll</th><th>Student</th><th>Section</th>
                  <?php foreach ($view['structure'] as $sub): ?>
                    <th class="text-center small"><?= htmlspecialchars($sub['title']) ?></th>
                  <?php endforeach; ?>
                  <th class="text-end">PDF</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$view['students']): ?>
                  <tr><td colspan="<?= 4 + count($view['structure']) ?>" class="text-center text-muted py-4">No students found.</td></tr>
                <?php endif; ?>
                <?php foreach ($view['students'] as $st): $sid = (int)$st['id']; ?>
                  <tr>
                    <td class="fw-bold"><?= htmlspecialchars($st['roll_no'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($st['name']) ?></td>
                    <td><?= htmlspecialchars($st['section_title'] ?: '-') ?></td>
                    <?php foreach ($view['structure'] as $sub):
                        $total = count($sub['traits']); $done = 0;
                        foreach ($sub['traits'] as $t) if (isset($view['ratings'][$sid][(int)$t['id']])) $done++;
                        $cls = $done === $total && $total > 0 ? 'bg-success' : ($done > 0 ? 'bg-warning text-dark' : 'bg-danger');
                    ?>
                      <td class="text-center"><span class="badge <?= $cls ?>"><?= $done ?>/<?= $total ?></span></td>
                    <?php endforeach; ?>
                    <td class="text-end">
                      <a class="btn btn-sm btn-outline-primary" target="_blank"
                         href="export_mont_pdf.php?month=<?= $month_id ?>&class=<?= $class_id ?>&student=<?= $sid ?>">PDF</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <p class="text-muted small mt-2">Green = all areas rated, orange = partly rated, red = not rated yet. Unrated areas print as empty boxes.</p>
    <?php endif; ?>

    <?php endif; ?>
  </div>
</main>

<?php include '../includes/footer.php'; ?>

<script>
const SECTIONS = <?= json_encode($sections, JSON_UNESCAPED_UNICODE) ?>;
const SELECTED_SECTION = <?= json_encode($section_id) ?>;
function fillSections() {
  const cid = $('#class_select').val();
  const $s = $('#section_select').html('<option value="">All Sections</option>');
  SECTIONS.filter(x => String(x.class_id) === String(cid)).forEach(x =>
    $s.append($('<option>').val(x.section_id).text(x.section_title).prop('selected', String(x.section_id) === String(SELECTED_SECTION))));
}
$('#class_select').on('change', function () { fillSections(); });
fillSections();
</script>
