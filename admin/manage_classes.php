<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
$conn = db_connect();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_class'])) {
        $title = mysqli_real_escape_string($conn, $_POST['title']);
        mysqli_query($conn, "INSERT INTO classes (title) VALUES ('$title')");
        $msg = '✅ Class created successfully.';
    } elseif (isset($_POST['create_section'])) {
        $class_id = intval($_POST['class_id']);
        $title = mysqli_real_escape_string($conn, $_POST['section_title']);
        mysqli_query($conn, "INSERT INTO sections (class_id,title) VALUES ($class_id,'$title')");
        $msg = '✅ Section created successfully.';
    }
}

$classes = mysqli_query($conn, "SELECT * FROM classes ORDER BY id DESC");
$sections = mysqli_query($conn, "SELECT s.id, s.title, c.title as class_title FROM sections s JOIN classes c ON s.class_id=c.id ORDER BY s.id DESC");

// --- FETCH SECTIONS WITH TOTAL STUDENT COUNT ---
// We use LEFT JOIN so sections appear even if they have 0 students.
$section_query = "SELECT 
                    s.id, 
                    s.title, 
                    c.title as class_title, 
                    COUNT(st.id) as total_students
                  FROM sections s
                  JOIN classes c ON s.class_id = c.id
                  LEFT JOIN students st ON s.id = st.section_id
                  GROUP BY s.id, s.title, c.title
                  ORDER BY s.id DESC";

$sections = mysqli_query($conn, $section_query);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-building"></i> Manage Classes & Sections</h1>
      <p>Create and manage school classes and sections</p>
    </div>
  </div>

  <div class="container-fluid">
    <?php if ($msg): ?><div class="alert alert-info shadow-sm"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <div class="row">
      <!-- Create Class -->
      <div class="col-md-6 mb-4">
        <div class="card shadow-sm border-0">
          <div class="card-body">
            <h5>Create Class</h5>
            <form method="post">
              <input type="hidden" name="create_class" value="1">
              <input name="title" class="form-control mb-2" placeholder="Class title" required>
              <button class="btn btn-primary"><i class="bi bi-plus-circle"></i> Create</button>
            </form>
          </div>
        </div>
      </div>

      <!-- Create Section -->
      <div class="col-md-6 mb-4">
        <div class="card shadow-sm border-0">
          <div class="card-body">
            <h5>Create Section</h5>
            <form method="post">
              <input type="hidden" name="create_section" value="1">
              <select name="class_id" class="form-select mb-2">
                <?php
                  $cs = mysqli_query($conn, "SELECT id,title FROM classes");
                  while ($c = mysqli_fetch_assoc($cs)) {
                    echo '<option value="'.$c['id'].'">'.$c['title'].'</option>';
                  }
                ?>
              </select>
              <input name="section_title" class="form-control mb-2" placeholder="Section title" required>
              <button class="btn btn-primary"><i class="bi bi-plus-circle"></i> Create</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Display DataTables -->
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5>Existing Sections</h5>
        <table id="sectionTable" class="table table-striped table-bordered align-middle">
      <thead class="table-light">
        <tr>
          <th>ID</th>
          <th>Section Name</th>
          <th>Class Name</th>
          <th class="text-center">Total Students</th> </tr>
      </thead>
      <tbody>
        <?php while ($s = mysqli_fetch_assoc($sections)): ?>
          <tr>
            <td><?= $s['id'] ?></td>
            <td><strong><?= htmlspecialchars($s['title']) ?></strong></td>
            <td><?= htmlspecialchars($s['class_title']) ?></td>
            <td class="text-center">
              <?php if ($s['total_students'] > 0): ?>
                <span class="badge rounded-pill bg-primary"><?= $s['total_students'] ?></span>
              <?php else: ?>
                <span class="badge rounded-pill bg-light text-muted border">0</span>
              <?php endif; ?>
            </td>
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
  $(document).ready(() => $('#sectionTable').DataTable());
</script>
