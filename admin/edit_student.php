<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user(); 
$conn = db_connect();

$msg = '';
$student_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 1. FETCH STUDENT DATA
$query = "SELECT * FROM students WHERE id = $student_id";
// Security: admins/superadmin may edit any student; a class teacher only the students of his/her own class
$is_admin    = is_admin_user($user);
$my_sections = $is_admin ? [] : class_teacher_sections($conn, (int)$user['id']);
if (!$is_admin) {
    $section_list = $my_sections ? implode(',', array_map('intval', array_keys($my_sections))) : '0';
    $query .= " AND section_id IN ($section_list)";
}

$res = mysqli_query($conn, $query);
$st = mysqli_fetch_assoc($res);

if (!$st) {
    die("Student not found or access denied.");
}

// 2. HANDLE UPDATE SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_student'])) {
    $gr_no = mysqli_real_escape_string($conn, $_POST['gr_no']);
    $roll_no = mysqli_real_escape_string($conn, $_POST['roll_no']);
    $name = mysqli_real_escape_string($conn, $_POST['student_name']);
    $father = mysqli_real_escape_string($conn, $_POST['father_name']);
    $dob = mysqli_real_escape_string($conn, $_POST['dob']);
    $doa = mysqli_real_escape_string($conn, $_POST['doa']);
    $house = mysqli_real_escape_string($conn, $_POST['house']);
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $class_id = intval($_POST['student_class']);
    $section_id = intval($_POST['student_section']);

    if (empty($gr_no) || empty($roll_no) || empty($name) || empty($class_id)) {
        $msg = '❌ Error: Required fields are missing.';
    } elseif (!user_can_manage_section($conn, $user, $class_id, $section_id)) {
        $msg = '❌ Error: A class teacher can only keep students in his/her own class. Please ask the admin to move a student.';
    } else {
        $update_sql = "UPDATE students SET 
                        gr_no='$gr_no', roll_no='$roll_no', name='$name', 
                        father_name='$father', dob='$dob', doa='$doa', 
                        house='$house', gender='$gender', class_id=$class_id, 
                        section_id=$section_id 
                       WHERE id = $student_id";

        if(mysqli_query($conn, $update_sql)){
            $_SESSION['flash_msg'] = '✅ Student updated successfully.';
            header("Location: manage_students.php"); // Change this to your main list file name
            exit;
        } else {
            $msg = '❌ Database Error: ' . mysqli_error($conn);
        }
    }
}

if ($is_admin) {
    $classes = mysqli_query($conn, "SELECT id,title FROM classes ORDER BY id DESC");
} else {
    $cid_list = $my_sections ? implode(',', array_unique(array_map(fn($r) => (int)$r['class_id'], $my_sections))) : '0';
    $classes  = mysqli_query($conn, "SELECT id,title FROM classes WHERE id IN ($cid_list) ORDER BY id DESC");
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <h1><i class="bi bi-pencil"></i> Edit Student</h1>
  </div>

  <div class="container-fluid">
    <?php if ($msg): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <form method="post" class="row g-3" id="editForm">
          <input type="hidden" name="update_student" value="1">
            
          <div class="col-md-3">
            <label class="form-label">G.R. No</label>
            <input name="gr_no" class="form-control" value="<?= $st['gr_no'] ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Roll No</label>
            <input name="roll_no" class="form-control" value="<?= $st['roll_no'] ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Student Name</label>
            <input name="student_name" class="form-control" value="<?= $st['name'] ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Father's Name</label>
            <input name="father_name" class="form-control" value="<?= $st['father_name'] ?>" required>
          </div>

          <div class="col-md-3">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-select" required>
                <option value="M" <?= $st['gender'] == 'M' ? 'selected' : '' ?>>Male</option>
                <option value="F" <?= $st['gender'] == 'F' ? 'selected' : '' ?>>Female</option>
            </select>
          </div>

          <div class="col-md-3">
            <label class="form-label">DOB</label>
            <input type="date" name="dob" id="dob" class="form-control" value="<?= $st['dob'] ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">DOA</label>
            <input type="date" name="doa" id="doa" class="form-control" value="<?= $st['doa'] ?>" required>
          </div>
          
          <div class="col-md-3">
            <label class="form-label">House</label>
            <select name="house" class="form-select">
                <?php $houses = ['Johar', 'Shah Lateef', 'Tipu', 'Shahbaz']; ?>
                <option value="">Select House</option>
                <?php foreach($houses as $h): ?>
                    <option value="<?= $h ?>" <?= $st['house'] == $h ? 'selected' : '' ?>><?= $h ?></option>
                <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Class</label>
            <select name="student_class" id="class_id" class="form-select" required>
              <?php while ($c = mysqli_fetch_assoc($classes)): ?>
                <option value="<?= $c['id'] ?>" <?= $st['class_id'] == $c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['title']) ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>
            
          <div class="col-md-6">
            <label class="form-label">Section</label>
            <select name="student_section" id="section_id" class="form-select" required>
              <option value="<?= $st['section_id'] ?>">Current Section Selected</option>
            </select>
          </div>

          <div class="col-12 mt-4">
            <button class="btn btn-success px-4">Update Student Record</button>
            <a href="manage_students.php" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    function loadSections(classId, selectedSectionId = null) {
        if(!classId) return;
        $.get('../ajax_get_sections.php', { class_id: classId, managed: <?= $is_admin ? 0 : 1 ?> }, function(resp){
            if(resp.success){
                $('#section_id').html('<option value="">Select Section</option>');
                resp.data.forEach(function(s){
                    var selected = (s.id == selectedSectionId) ? 'selected' : '';
                    $('#section_id').append('<option value="'+s.id+'" '+selected+'>'+s.title+'</option>');
                });
            }
        }, 'json');
    }

    // Load sections on page load based on current class
    loadSections($('#class_id').val(), <?= $st['section_id'] ?>);

    // Load sections on class change
    $('#class_id').on('change', function(){
        loadSections($(this).val());
    });
});
</script>

<?php include '../includes/footer.php'; ?>