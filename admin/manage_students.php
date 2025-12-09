<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
$conn = db_connect();

$msg = '';

// --- CHECK FOR FLASH MESSAGE (From previous redirect) ---
if (isset($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    unset($_SESSION['flash_msg']);
}

// --- 1. HANDLE FORM SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_student'])) {
    // Sanitize Inputs
    $gr_no = mysqli_real_escape_string($conn, $_POST['gr_no']);
    $roll_no = mysqli_real_escape_string($conn, $_POST['roll_no']);
    $name = mysqli_real_escape_string($conn, $_POST['student_name']);
    $father = mysqli_real_escape_string($conn, $_POST['father_name']);
    $dob = mysqli_real_escape_string($conn, $_POST['dob']);
    $doa = mysqli_real_escape_string($conn, $_POST['doa']);
    $house = mysqli_real_escape_string($conn, $_POST['house']);
    
    $class_id = intval($_POST['student_class']);
    $section_id = !empty($_POST['student_section']) ? intval($_POST['student_section']) : 'NULL';

    // Insert Query
    $sql = "INSERT INTO students 
            (gr_no, roll_no, name, father_name, dob, doa, house, class_id, section_id, created_at) 
            VALUES 
            ('$gr_no', '$roll_no', '$name', '$father', '$dob', '$doa', '$house', $class_id, $section_id, NOW())";

    if(mysqli_query($conn, $sql)){
        $_SESSION['flash_msg'] = '✅ Student added successfully.';
        header("Location: " . $_SERVER['PHP_SELF']); 
        exit;
    } else {
        $msg = '❌ Error: ' . mysqli_error($conn);
    }
}

// --- 2. FETCH DATA ---
$classes = mysqli_query($conn, "SELECT id,title FROM classes ORDER BY id DESC");
// Note: Sections are now fetched via AJAX based on the selected class

// Fetch students list
$students = mysqli_query($conn, "SELECT st.*, c.title as class_title, s.title as section_title 
                                 FROM students st 
                                 LEFT JOIN classes c ON st.class_id=c.id 
                                 LEFT JOIN sections s ON st.section_id=s.id 
                                 ORDER BY st.id DESC");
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
    <?php if ($msg): ?>
        <div class="alert alert-info shadow-sm alert-dismissible fade show">
            <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-header bg-white py-3">
        <h5 class="mb-0">Registration Form</h5>
      </div>
      <div class="card-body">
        <form method="post" class="row g-3">
          <input type="hidden" name="create_student" value="1">
          
          <div class="col-md-3">
            <label class="form-label">G.R. No</label>
            <input name="gr_no" class="form-control" placeholder="Unique GR No" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Class Roll No</label>
            <input name="roll_no" class="form-control" placeholder="Class Roll No" required>
          </div>
          
          <div class="col-md-3">
            <label class="form-label">Student Name</label>
            <input name="student_name" class="form-control" placeholder="Full Name" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Father's Name</label>
            <input name="father_name" class="form-control" placeholder="Father Name" required>
          </div>

          <div class="col-md-4">
            <label class="form-label">Date of Birth (DOB)</label>
            <input type="date" name="dob" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Date of Admission (DOA)</label>
            <input type="date" name="doa" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">House</label>
            <select name="house" class="form-select">
                <option value="">Select House</option>
                <option value="Johar">Johar</option>
                <option value="Shah Lateef">Shah Lateef</option>
                <option value="Tipu">Tipu</option>
                <option value="Shahbaz">Shahbaz</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Class</label>
            <select name="student_class" id="class_id" class="form-select" required>
              <option value="">Select Class</option>
              <?php 
                mysqli_data_seek($classes, 0); 
                while ($c = mysqli_fetch_assoc($classes)): 
              ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          
          <div class="col-md-6">
            <label class="form-label">Section</label>
            <select name="student_section" id="section_id" class="form-select">
              <option value="">Select Class First</option>
            </select>
          </div>

          <div class="col-12 mt-4 text-end">
            <button class="btn btn-primary px-4"><i class="bi bi-save"></i> Save Record</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5 class="card-title mb-3">Student List</h5>
        <div class="table-responsive">
            <table id="studentsTable" class="table table-striped table-hover align-middle">
              <thead class="table-light">
                <tr>
                  <th>Created At</th>
                  <th>GR No</th>
                  <th>Roll No</th>
                  <th>Name / Father</th>
                  <th>Class</th>
                  <th>Details</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($st = mysqli_fetch_assoc($students)): ?>
                  <tr>
                    <td class="small text-muted">
                        <?= date('d-M-Y h:i A', strtotime($st['created_at'])) ?>
                    </td>
                    <td class="fw-bold text-primary"><?= htmlspecialchars($st['gr_no']) ?></td>
                    <td><?= htmlspecialchars($st['roll_no']) ?></td>
                    <td>
                        <div class="fw-bold"><?= htmlspecialchars($st['name']) ?></div>
                        <div class="small text-muted">S/O <?= htmlspecialchars($st['father_name']) ?></div>
                    </td>
                    <td>
                        <?= htmlspecialchars($st['class_title']) ?> 
                        <span class="badge bg-secondary"><?= htmlspecialchars($st['section_title']) ?></span>
                    </td>
                    <td class="small">
                        <div><strong>House:</strong> <?= htmlspecialchars($st['house']) ?></div>
                        <div><strong>DOB:</strong> <?= date('d-M-y', strtotime($st['dob'])) ?></div>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
        </div>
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
  $(document).ready(function() {
      // 1. Initialize DataTable
      $('#studentsTable').DataTable({
          order: [[0, 'desc']] // Sort by Created At descending
      });

      // 2. Dynamic Section Loading 
      $('#class_id').on('change', function(){
        var class_id = $(this).val();
        
        // Reset section dropdown
        $('#section_id').html('<option value="">Select Section</option>');
        
        if(!class_id) return;
        
        // Fetch sections via AJAX
        $.get('../ajax_get_sections.php', { class_id: class_id }, function(resp){
          if(resp.success){
            resp.data.forEach(function(s){
              $('#section_id').append('<option value="'+s.id+'">'+s.title+'</option>');
            });
          } else {
             console.error("Failed to fetch sections");
          }
        }, 'json');
      });
  });
</script>