<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user(); 
$conn = db_connect();

// Who may manage students: admins/superadmin = every student; teacher = only if class teacher, and only own class
$is_admin    = is_admin_user($user);
$my_sections = $is_admin ? [] : class_teacher_sections($conn, (int)$user['id']);   // section_id => row
$can_manage  = $is_admin || !empty($my_sections);   // may add / edit students, and sees the registration form
$my_class_ids = array_values(array_unique(array_map(fn($r) => (int)$r['class_id'], $my_sections)));
$is_superadmin = is_superadmin_user($user);   // only superadmin may delete a student

$msg = '';

// --- CHECK FOR FLASH MESSAGE ---
if (isset($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    unset($_SESSION['flash_msg']);
}

// --- 1b. HANDLE DELETE (superadmin only) ---
if ($is_superadmin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_student'])) {
    $del_id = intval($_POST['delete_student']);
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id, name FROM students WHERE id = $del_id"));
    if (!$row) {
        $_SESSION['flash_msg'] = '❌ Error: Student not found.';
    } else {
        $n1 = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM comments WHERE student_id = $del_id"))[0];
        $n2 = 0;
        try { $n2 = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM mont_ratings WHERE student_id = $del_id"))[0]; }
        catch (Throwable $e) { /* Montessori module not installed: no mont_ratings table, nothing to count */ }
        if ($n1 > 0 || $n2 > 0) {
            $total = $n1 + $n2;
            $_SESSION['flash_msg'] = "❌ Cannot delete " . htmlspecialchars($row['name']) . ": $total feedback record(s) exist for this student. "
                . 'If this is a duplicate student, use Merge Duplicate Students instead.';
        } else {
            mysqli_query($conn, "DELETE FROM students WHERE id = $del_id");
            $_SESSION['flash_msg'] = '✅ Student deleted.';
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// --- 1. HANDLE FORM SUBMISSION ---
if ($can_manage && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_student'])) {
    // Sanitize Inputs
    $gr_no = mysqli_real_escape_string($conn, $_POST['gr_no']);
    $roll_no = mysqli_real_escape_string($conn, $_POST['roll_no']);
    $name = mysqli_real_escape_string($conn, $_POST['student_name']);
    $father = mysqli_real_escape_string($conn, $_POST['father_name']);
    $dob = mysqli_real_escape_string($conn, $_POST['dob']);
    $doa = mysqli_real_escape_string($conn, $_POST['doa']);
    $house = isset($_POST['house']) ? mysqli_real_escape_string($conn, $_POST['house']) : ''; 
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    
    $class_id = !empty($_POST['student_class']) ? intval($_POST['student_class']) : 0;
    $section_id = !empty($_POST['student_section']) ? intval($_POST['student_section']) : 0;
    $created_by = isset($user['id']) ? intval($user['id']) : 'NULL';

    if (empty($gr_no) || empty($roll_no) || empty($name) || empty($father) || empty($dob) || empty($doa) || empty($gender) || empty($class_id) || empty($section_id)) {
        $msg = '❌ Error: All fields (except House) are mandatory.';
    } elseif (strtotime($dob) > strtotime($doa)) {
        $msg = '❌ Error: Date of Birth cannot be greater than Date of Admission.';
    } elseif (!user_can_manage_section($conn, $user, $class_id, $section_id)) {
        $msg = '❌ Error: You can only add students to your own class.';
    } else {
        $sql = "INSERT INTO students 
                (gr_no, roll_no, name, father_name, dob, doa, house, gender, class_id, section_id, created_by, created_at) 
                VALUES 
                ('$gr_no', '$roll_no', '$name', '$father', '$dob', '$doa', '$house', '$gender', $class_id, $section_id, $created_by, NOW())";

        if(mysqli_query($conn, $sql)){
            $_SESSION['flash_msg'] = '✅ Student added successfully.';
            header("Location: " . $_SERVER['PHP_SELF']); 
            exit;
        } else {
            $msg = '❌ Database Error: ' . mysqli_error($conn);
        }
    }
}

// --- 2. FETCH CLASSES (Required for the Dropdown) ---
if ($is_admin || !$my_class_ids) {
    // admins, and plain teachers who have no class of their own (registration form is hidden for the latter anyway)
    $classes = mysqli_query($conn, "SELECT id, title FROM classes ORDER BY title ASC");
} else {
    $cid_list = implode(',', $my_class_ids);
    $classes  = mysqli_query($conn, "SELECT id, title FROM classes WHERE id IN ($cid_list) ORDER BY title ASC");
}

// --- 3. FETCH STUDENT DATA WITH ACCESS CONTROL ---
$current_user_id = $user['id'];
$user_role = isset($user['role']) ? strtolower(trim($user['role'])) : ''; 

// Status filter (default: active only)
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'active';
if (!in_array($filter_status, ['active','passout','all'])) $filter_status = 'active';
$status_where = $filter_status !== 'all' ? "st.status = '$filter_status'" : '';

$query = "SELECT st.*, c.title as class_title, s.title as section_title 
          FROM students st 
          LEFT JOIN classes c ON st.class_id=c.id 
          LEFT JOIN sections s ON st.section_id=s.id";

$where_parts = $status_where ? [$status_where] : [];

// Admins / superadmin: every student. Class teacher: only the students of his/her own class-section(s).
// A teacher who is not a class teacher of anything sees no students.
if (!$is_admin) {
    $section_list = $my_sections ? implode(',', array_map('intval', array_keys($my_sections))) : '0';
    $where_parts[] = "st.section_id IN ($section_list)";
}

if (!empty($where_parts)) $query .= " WHERE " . implode(' AND ', $where_parts);
$query .= " ORDER BY st.id DESC";
$students = mysqli_query($conn, $query);


// // --- 2. FETCH DATA (MODIFIED) ---
// $classes = mysqli_query($conn, "SELECT id,title FROM classes ORDER BY id DESC");

// // Get current user details
// $current_user_id = $user['id'];
// // NOTE: Make sure your users table has a 'role' column. If it's 'user_type', change 'role' to 'user_type' below.
// $user_role = isset($user['role']) ? strtolower($user['role']) : ''; 

// // Build the Base Query
// $query = "SELECT st.*, c.title as class_title, s.title as section_title 
//           FROM students st 
//           LEFT JOIN classes c ON st.class_id=c.id 
//           LEFT JOIN sections s ON st.section_id=s.id";

// // Apply Logic: If NOT Admin and NOT Superadmin, restrict to own records
// if ($user_role !== 'admin' && $user_role !== 'superadmin') {
//     // This assumes the logged in user is a Teacher or standard user
//     $query .= " WHERE st.created_by = '$current_user_id'";
// }

// // Add Ordering
// $query .= " ORDER BY st.id DESC";

// // Execute Query
// $students = mysqli_query($conn, $query);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-people"></i> Manage Students</h1>
      <p><?php if ($is_admin): ?>Add and manage student records<?php elseif ($can_manage): ?>Class teacher of: <?= htmlspecialchars(implode(', ', array_map(fn($r) => $r['class_title'] . ' (' . $r['section_title'] . ')', $my_sections))) ?><?php else: ?>You are not assigned as class teacher of any class. Please contact the admin.<?php endif; ?></p>
    </div>
  </div>

  <div class="container-fluid">
    <?php if ($msg): ?>
        <div class="alert alert-warning shadow-sm alert-dismissible fade show">
            <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($can_manage): ?>
    <div class="card shadow-sm border-0 mb-4">
      <div class="card-header bg-white py-3">
        <h5 class="mb-0">Registration Form</h5>
      </div>
      <div class="card-body">
        <form method="post" class="row g-3" id="studentForm">
          <input type="hidden" name="create_student" value="1">
            
          <div class="col-md-3">
            <label class="form-label">G.R. No <span class="text-danger">*</span></label>
            <input name="gr_no" class="form-control" placeholder="Unique GR No" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Class Roll No <span class="text-danger">*</span></label>
            <input name="roll_no" class="form-control" placeholder="Class Roll No" required>
          </div>
            
          <div class="col-md-3">
            <label class="form-label">Student Name <span class="text-danger">*</span></label>
            <input name="student_name" class="form-control" placeholder="Full Name" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Father's Name <span class="text-danger">*</span></label>
            <input name="father_name" class="form-control" placeholder="Father Name" required>
          </div>

          <div class="col-md-3">
            <label class="form-label">Gender <span class="text-danger">*</span></label>
            <select name="gender" class="form-select" required>
                <option value="">Select Gender</option>
                <option value="M">Male</option>
                <option value="F">Female</option>
            </select>
          </div>

          <div class="col-md-3">
            <label class="form-label">Date of Birth (DOB) <span class="text-danger">*</span></label>
            <input type="date" name="dob" id="dob" class="form-control" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Date of Admission (DOA) <span class="text-danger">*</span></label>
            <input type="date" name="doa" id="doa" class="form-control" required>
          </div>
           
          <div class="col-md-3">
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
            <label class="form-label">Class <span class="text-danger">*</span></label>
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
            <label class="form-label">Section <span class="text-danger">*</span></label>
            <select name="student_section" id="section_id" class="form-select" required>
              <option value="">Select Class First</option>
            </select>
          </div>

          <div class="col-12 mt-4 text-end">
            <button class="btn btn-primary px-4"><i class="bi bi-save"></i> Save Record</button>
          </div>
        </form>
      </div>
    </div>
    <?php endif; /* can_manage: registration form */ ?>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
          <h5 class="card-title mb-0">Student List</h5>
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <!-- Status filter tabs -->
            <div class="btn-group btn-group-sm" role="group">
              <a href="?status=active"  class="btn <?= $filter_status==='active'  ? 'btn-success'  : 'btn-outline-success'  ?>"><i class="bi bi-person-check me-1"></i>Active</a>
              <a href="?status=passout" class="btn <?= $filter_status==='passout' ? 'btn-secondary' : 'btn-outline-secondary' ?>"><i class="bi bi-mortarboard me-1"></i>Passed Out</a>
              <a href="?status=all"     class="btn <?= $filter_status==='all'     ? 'btn-dark'      : 'btn-outline-dark'      ?>"><i class="bi bi-people me-1"></i>All</a>
            </div>
            <?php if (in_array($user['role'], ['admin','superadmin'])): ?>
            <a href="promote_students.php" class="btn btn-sm btn-warning">
              <i class="bi bi-arrow-up-circle me-1"></i> Promote Students
            </a>
            <?php endif; ?>
          </div>
        </div>
        <div class="table-responsive">
            <table id="studentsTable" class="table table-striped table-hover align-middle">
              <thead class="table-light">
                <tr>
                  <th>Created At</th>
                  <th>GR No</th>
                  <th>Roll No</th>
                  <th>Name / Father</th>
                  <th>DOB/DOA</th>
                  <th>Class</th>
                  <th>Status</th>
                  <th>Details</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($st = mysqli_fetch_assoc($students)): ?>
                  <tr>
                    <td class="small text-muted" data-order="<?= strtotime($st['created_at']) ?>">
                        <?= date('d-M-Y h:i A', strtotime($st['created_at'])) ?>
                    </td>
                    <td class="fw-bold text-primary"><?= htmlspecialchars($st['gr_no']) ?></td>
                    <td><?= htmlspecialchars($st['roll_no']) ?></td>
                    <td>
                        <div class="fw-bold">
                            <?= htmlspecialchars($st['name']) ?>
                            <span class="badge bg-light text-dark border ms-1"><?= substr($st['gender'], 0, 1) ?></span>
                        </div>
                        <div class="small text-muted">
                            <?= ($st['gender'] === 'F' ? 'D/O' : 'S/O') ?> <?= htmlspecialchars($st['father_name']) ?>
                        </div>
                    </td>
                    <td>
                        <div><strong>DOB:</strong> <?= date('d-M-y', strtotime($st['dob'])) ?></div>
                        <div><strong>DOA:</strong> <?= date('d-M-y', strtotime($st['doa'])) ?></div>
                    </td>
                    <td>
                        <?= htmlspecialchars($st['class_title']) ?>
                        <span class="badge bg-secondary"><?= htmlspecialchars($st['section_title']) ?></span>
                    </td>
                    <td>
                        <?php if (($st['status'] ?? 'active') === 'passout'): ?>
                            <span class="badge bg-dark"><i class="bi bi-mortarboard me-1"></i>Passout <?= htmlspecialchars($st['passout_year'] ?? '') ?></span>
                        <?php else: ?>
                            <span class="badge bg-success">Active</span>
                        <?php endif; ?>
                    </td>
                    <td class="small">
                        <?php if(!empty($st['house'])): ?>
                            <div><strong>House:</strong> <?= htmlspecialchars($st['house']) ?></div>
                        <?php endif; ?>
                        
                    </td>
                    <td class="text-nowrap">
                        <?php if ($is_admin || isset($my_sections[(int)$st['section_id']])): ?>
                        <a href="edit_student.php?id=<?= $st['id'] ?>" class="btn btn-sm btn-info shadow-sm">
                            <i class="bi bi-pencil-square"></i> Edit
                        </a>
                        <?php else: ?>
                        <span class="text-muted small">View only</span>
                        <?php endif; ?>
                        <?php if ($is_superadmin): ?>
                        <form method="post" class="d-inline" onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($st['name'])) ?>? This cannot be undone. It only works if the student has no feedback records.');">
                            <input type="hidden" name="delete_student" value="<?= (int)$st['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger shadow-sm"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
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
      if ($('#studentsTable').length) {
        $('#studentsTable').DataTable({
            order: [[0, 'desc']] 
        });
      }
      // class teacher with a single class: pre-select it
      if ($('#class_id option').length === 2) $('#class_id').prop('selectedIndex', 1).trigger('change');

      // 2. Dynamic Section Loading 
      $('#class_id').on('change', function(){
        var class_id = $(this).val();
        
        // Reset section dropdown
        $('#section_id').html('<option value="">Select Section</option>');
        
        if(!class_id) return;
        
        // Fetch sections via AJAX
        $.get('../ajax_get_sections.php', { class_id: class_id, managed: <?= $is_admin ? 0 : 1 ?> }, function(resp){
          if(resp.success){
            resp.data.forEach(function(s){
              $('#section_id').append('<option value="'+s.id+'">'+s.title+'</option>');
            });
            if (resp.data.length === 1) $('#section_id').prop('selectedIndex', 1);   // only one section -> pre-select
          } else {
             console.error("Failed to fetch sections");
          }
        }, 'json');
      });

      // 3. Client Side Validation for Dates
      $('#studentForm').on('submit', function(e) {
          var dob = new Date($('#dob').val());
          var doa = new Date($('#doa').val());

          if (dob && doa) {
              if (dob > doa) {
                  e.preventDefault();
                  alert('❌ Error: Date of Birth cannot be greater than Date of Admission.');
              }
          }
      });
  });
</script>