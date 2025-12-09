<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
if($user['role']!=='superadmin') die('Access denied');
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4 d-flex justify-content-between">
    <div>
      <h1><i class="bi bi-person-badge"></i> Manage Teachers</h1>
      <p>Create, update, and remove teacher accounts.</p>
    </div>
    <div>
      <button id="btnNewTeacher" class="btn btn-primary">+ New Teacher</button>
    </div>
  </div>

  <div class="card p-3">
    <div id="teachersAlert"></div>
    <table class="table table-sm table-hover" id="teachersTable">
      <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Created</th><th>Actions</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
</main>

<!-- Teacher Modal -->
<div class="modal fade" id="teacherModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="teacherForm" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Teacher</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="teacher_id">
        <div class="mb-2"><label>Name</label><input name="name" id="t_name" class="form-control" required></div>
        <div class="mb-2"><label>Email</label><input name="email" id="t_email" class="form-control" type="email" required></div>
        <div class="mb-2"><label>Password</label><input name="password" id="t_password" class="form-control" type="password" placeholder="Leave blank to keep current"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
        <button class="btn btn-primary" id="saveTeacherBtn" type="submit">Save</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
