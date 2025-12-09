<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
// if($user['role']!=='admin') die('Access denied');

$conn = db_connect();
$months = mysqli_query($conn, "SELECT id,year,month,title FROM month_entries ORDER BY year DESC, month DESC");
$classes = mysqli_query($conn, "SELECT * FROM classes ORDER BY id");
$report = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $me = intval($_POST['month_entry']);
    $class_id = intval($_POST['class_id']);
    $section_id = $_POST['section_id'] ?? null;

    // fetch students
    $sec_where = ($section_id === '' || $section_id === null) ? "" : " AND s.section_id = " . intval($section_id);
    $q = "SELECT s.id, s.roll_no, s.name 
          FROM students s 
          WHERE s.class_id = " . intval($class_id) . $sec_where . " 
          ORDER BY s.roll_no ASC";
    $res = mysqli_query($conn, $q);
    $students = [];
    while ($r = mysqli_fetch_assoc($res)) $students[] = $r;

    // subjects
    $subs = mysqli_query($conn, "SELECT id,title FROM subjects ORDER BY title");
    $subjects = [];
    while ($s = mysqli_fetch_assoc($subs)) $subjects[] = $s;

    // gather comments
    foreach ($students as $key => $st) {
        $st['comments'] = [];
        foreach ($subjects as $sub) {
            $seccond = ($section_id === '' || $section_id === null) ?
                "AND c.section_id IS NULL" :
                "AND c.section_id = " . intval($section_id);
            $sql = "SELECT c.comment, u.name as teacher_name
                    FROM comments c 
                    LEFT JOIN users u ON c.teacher_id = u.id 
                    WHERE c.month_entry_id = " . intval($me) . " 
                      AND c.class_id = " . intval($class_id) . " 
                      AND c.subject_id = " . intval($sub['id']) . " 
                      AND c.student_id = " . intval($st['id']) . " 
                      $seccond 
                    LIMIT 1";
            $r = mysqli_query($conn, $sql);
            $c = mysqli_fetch_assoc($r);
            $st['comments'][] = [
                'subject' => $sub['title'],
                'comment' => $c['comment'] ?? '',
                'teacher' => $c['teacher_name'] ?? ''
            ];
        }
        $students[$key] = $st;
    }

    $report = ['students' => $students];
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-file-earmark-text"></i> Generate Report</h1>
      <p>View and export student comment reports</p>
    </div>
  </div>

  <div class="container-fluid">
    <div class="row">
    <form method="post" class="row g-3 mb-4">
      <div class="col-md-3">
        <select name="month_entry" class="form-select" required>
          <option value="">Select Month</option>
          <?php while ($m = mysqli_fetch_assoc($months)): ?>
            <option value="<?= $m['id'] ?>">
              <?= $m['title'] ?: ($m['year'] . '-' . $m['month']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-3">
        <select id="class_select" name="class_id" class="form-select" required>
          <option value="">Select Class</option>
          <?php while ($c = mysqli_fetch_assoc($classes)): ?>
            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-3">
        <select id="section_select" name="section_id" class="form-select">
          <option value="">All Sections</option>
        </select>
      </div>
      <div class="col-md-3">
        <button class="btn btn-primary w-100">Generate</button>
      </div>
    </form>

    <div id="reportArea" class="mt-4">
      <?php if ($report): foreach ($report['students'] as $st): ?>
        <div class="card mb-3 shadow-sm">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
              <strong><?= htmlspecialchars($st['roll_no'] . ' - ' . $st['name']) ?></strong>
              <a class="btn btn-sm btn-outline-primary" 
                 href="export_pdf.php?month=<?= $me ?>&class=<?= $class_id ?>&section=<?= urlencode($section_id) ?>&student=<?= $st['id'] ?>" 
                 target="_blank">Download PDF</a>
            </div>
            <div class="table-responsive mt-3">
              <table class="table table-sm table-striped align-middle">
                <thead class="table-light">
                  <tr>
                    <th>Subject</th>
                    <th>Teacher</th>
                    <th>Comment</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($st['comments'] as $c): ?>
                    <tr>
                      <td><?= htmlspecialchars($c['subject']) ?></td>
                      <td><?= htmlspecialchars($c['teacher']) ?></td>
                      <td><?= nl2br(htmlspecialchars($c['comment'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>
</div>
    
  </div>
</main>

<?php include '../includes/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script>
$('#class_select').on('change', function() {
  var class_id = $(this).val();
  $('#section_select').html('<option value="">All Sections</option>');
  if (!class_id) return;
  $.get('../ajax_get_sections.php', { class_id: class_id }, function(resp) {
    if (resp.success) {
      resp.data.forEach(function(s) {
        $('#section_select').append('<option value="' + s.id + '">' + s.title + '</option>');
      });
    }
  }, 'json');
});
</script>
