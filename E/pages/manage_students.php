<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
if(!in_array($user['role'], ['admin','superadmin'])) die('Access denied');
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-people"></i> Manage Students</h1>
      <p>Create, update, and remove students.</p>
    </div>
    <div>
      <button id="btnNewStudent" class="btn btn-primary">+ New Student</button>
    </div>
  </div>

  <div class="card p-3">
    <div id="studentsAlert"></div>
    <table class="table table-sm table-hover" id="studentsTable">
      <thead><tr><th>ID</th><th>Roll</th><th>Name</th><th>Class</th><th>Section</th><th>Gender</th><th>Actions</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
</main>

<!-- Student Modal -->
<div class="modal fade" id="studentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="studentForm" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Student</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="student_id">
        <div class="mb-2"><label>Roll</label><input name="roll_no" id="roll_no" class="form-control"></div>
        <div class="mb-2"><label>Name</label><input name="name" id="name" class="form-control" required></div>
        <div class="mb-2"><label>Class</label>
          <select name="class_id" id="class_id" class="form-select" required>
            <option value="">Select class</option>
            <?php
            $conn = db_connect();
            $res = mysqli_query($conn, "SELECT id,title FROM classes ORDER BY id");
            while($r = mysqli_fetch_assoc($res)) echo '<option value="'.$r['id'].'">'.htmlspecialchars($r['title']).'</option>';
            ?>
          </select>
        </div>
        <div class="mb-2"><label>Section</label>
          <select name="section_id" id="section_id_modal" class="form-select">
            <option value="">No section</option>
            <?php
            $res2 = mysqli_query($conn, "SELECT id,title FROM sections ORDER BY id");
            while($s = mysqli_fetch_assoc($res2)) echo '<option value="'.$s['id'].'">'.htmlspecialchars($s['title']).'</option>';
            ?>
          </select>
        </div>
        <div class="mb-2"><label>Gender</label>
          <select name="gender" id="gender" class="form-select">
            <option value="">Prefer not to say</option>
            <option value="M">Male</option>
            <option value="F">Female</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
        <button class="btn btn-primary" id="saveStudentBtn" type="submit">Save</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
