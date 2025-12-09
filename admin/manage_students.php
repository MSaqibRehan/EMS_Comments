<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
$conn = db_connect();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_student'])) {
    $roll = mysqli_real_escape_string($conn, $_POST['roll_no']);
    $name = mysqli_real_escape_string($conn, $_POST['student_name']);
    $class_id = intval($_POST['student_class']);
    $section_id = $_POST['student_section'] ? intval($_POST['student_section']) : 'NULL';
    mysqli_query($conn, "INSERT INTO students (roll_no,name,class_id,section_id) VALUES ('$roll','$name',$class_id,".($section_id==='NULL'?'NULL':$section_id).")");
    $msg = '✅ Student added successfully.';
}

$classes = mysqli_query($conn, "SELECT id,title FROM classes ORDER BY id DESC");
$sections = mysqli_query($conn, "SELECT id,title FROM sections ORDER BY id DESC");
$students = mysqli_query($conn, "SELECT st.id, st.roll_no, st.name, c.title as class_title, s.title as section_title FROM students st LEFT JOIN classes c ON st.class_id=c.id LEFT JOIN sections s ON st.section_id=s.id ORDER BY st.id DESC");
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-people"></i> Manage Students</h1>
      <p>Add and manage student records</p>
    </div>
  </div>

  <div class="container-fluid">
    <?php if ($msg): ?><div class="alert alert-info shadow-sm"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-body">
        <h5>Create Student</h5>
        <form method="post" class="row g-2">
          <input type="hidden" name="create_student" value="1">
          <div class="col-md-2"><input name="roll_no" class="form-control" placeholder="Roll No" required></div>
          <div class="col-md-4"><input name="student_name" class="form-control" placeholder="Full Name" required></div>
          <div class="col-md-3">
            <select name="student_class" class="form-select">
              <?php while ($c = mysqli_fetch_assoc($classes)): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-3">
            <select name="student_section" class="form-select">
              <option value="">No section</option>
              <?php while ($s = mysqli_fetch_assoc($sections)): ?>
                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['title']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-12 mt-2">
            <button class="btn btn-primary"><i class="bi bi-plus-circle"></i> Add Student</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5>Existing Students</h5>
        <table id="studentsTable" class="table table-striped table-bordered align-middle">
          <thead class="table-light">
            <tr><th>ID</th><th>Roll</th><th>Name</th><th>Class</th><th>Section</th></tr>
          </thead>
          <tbody>
            <?php while ($st = mysqli_fetch_assoc($students)): ?>
              <tr>
                <td><?= $st['id'] ?></td>
                <td><?= htmlspecialchars($st['roll_no']) ?></td>
                <td><?= htmlspecialchars($st['name']) ?></td>
                <td><?= htmlspecialchars($st['class_title']) ?></td>
                <td><?= htmlspecialchars($st['section_title']) ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <a href="dashboard.php" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left"></i> Back</a>
  </div>
</main>

<?php include '../includes/footer.php'; ?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
  $(document).ready(() => $('#studentsTable').DataTable());
</script>
