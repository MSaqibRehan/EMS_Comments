<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();

// Only admin and superadmin can access this page
if (!in_array($user['role'], ['admin', 'superadmin'])) {
    header('Location: ../auth/login.php');
    exit;
}

$conn = db_connect();
$classes = mysqli_query($conn, "SELECT id, title FROM classes ORDER BY id ASC");
$classes_arr = [];
while ($r = mysqli_fetch_assoc($classes)) {
    $classes_arr[] = $r;
}

?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<main class="app-content">
  <div class="app-title">
    <ul class="app-breadcrumb breadcrumb side">
      <li class="breadcrumb-item"><i class="bi bi-house-door fs-6"></i></li>
      <li class="breadcrumb-item">Student Management</li>
      <li class="breadcrumb-item active">Promote Students</li>
    </ul>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="tile">
        <h3 class="tile-title"><i class="bi bi-arrow-up-circle me-2"></i>Student Promotion</h3>
        <div class="tile-body">

          <!-- STEP 1: Select Class & Section -->
          <div class="card mb-4 border-0 shadow-sm">
            <div class="card-header bg-primary text-white">
              <strong>Step 1 – Select Class &amp; Section</strong>
            </div>
            <div class="card-body">
              <div class="row g-3 align-items-end">
                <div class="col-md-4">
                  <label class="form-label fw-semibold">Class</label>
                  <select id="sel_class" class="form-select">
                    <option value="">-- Select Class --</option>
                    <?php foreach ($classes_arr as $c): ?>
                      <option value="<?= $c['id'] ?>" data-title="<?= htmlspecialchars($c['title']) ?>">
                        <?= htmlspecialchars($c['title']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-4">
                  <label class="form-label fw-semibold">Section <small class="text-muted">(optional)</small></label>
                  <select id="sel_section" class="form-select" disabled>
                    <option value="">-- All Sections --</option>
                  </select>
                </div>
                <div class="col-md-4">
                  <button id="btn_fetch" class="btn btn-primary w-100" disabled>
                    <i class="bi bi-search me-1"></i> Fetch Students
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- STEP 2: Student Table -->
          <div id="student_section" class="d-none">
            <div class="card mb-4 border-0 shadow-sm">
              <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                <strong>Step 2 – Select Students to Promote</strong>
                <div>
                  <button class="btn btn-sm btn-light me-1" id="btn_select_all">Select All</button>
                  <button class="btn btn-sm btn-outline-light" id="btn_deselect_all">Deselect All</button>
                </div>
              </div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-hover mb-0" id="students_table">
                    <thead class="table-dark">
                      <tr>
                        <th width="40"><input type="checkbox" id="chk_all" title="Select All"></th>
                        <th>Roll No</th>
                        <th>GR No</th>
                        <th>Student Name</th>
                        <th>Father Name</th>
                        <th>Gender</th>
                        <th>Current Class</th>
                        <th>Section</th>
                      </tr>
                    </thead>
                    <tbody id="students_tbody">
                    </tbody>
                  </table>
                </div>
                <div id="no_students" class="text-center text-muted py-4 d-none">
                  <i class="bi bi-person-x fs-2 d-block mb-2"></i> No active students found for this selection.
                </div>
              </div>
            </div>

            <!-- STEP 3: Promotion Options -->
            <div class="card mb-4 border-0 shadow-sm" id="promotion_options">
              <div class="card-header bg-success text-white">
                <strong>Step 3 – Promotion Options</strong>
              </div>
              <div class="card-body">
                <!-- Passout toggle for Class 10 -->
                <div id="passout_toggle_row" class="mb-3 d-none">
                  <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="chk_passout" role="switch">
                    <label class="form-check-label fw-semibold text-danger" for="chk_passout">
                      <i class="bi bi-mortarboard me-1"></i> Mark selected students as Passed Out (Class 10 graduates)
                    </label>
                  </div>
                </div>

                <!-- Normal promotion -->
                <div id="normal_promotion_fields">
                  <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                      <label class="form-label fw-semibold">Promote To — Class</label>
                      <select id="sel_to_class" class="form-select">
                        <option value="">-- Select Destination Class --</option>
                        <?php foreach ($classes_arr as $c): ?>
                          <option value="<?= $c['id'] ?>">
                            <?= htmlspecialchars($c['title']) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label fw-semibold">Section <small class="text-muted">(optional)</small></label>
                      <select id="sel_to_section" class="form-select" disabled>
                        <option value="">-- No specific section --</option>
                      </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                      <button id="btn_promote" class="btn btn-success w-100" disabled>
                        <i class="bi bi-arrow-up-circle me-1"></i> Promote Selected Students
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Passout fields -->
                <div id="passout_fields" class="d-none">
                  <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <strong>Passout Action:</strong> Selected students will be marked as passed out and removed from active class lists. This action is recorded in promotion history.
                  </div>
                  <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                      <label class="form-label fw-semibold">Academic Year <span class="text-danger">*</span></label>
                      <input type="text" id="txt_passout_year" class="form-control" placeholder="e.g. 2024-2025" maxlength="20">
                      <div class="form-text">Enter the academic year for this passout batch.</div>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                      <button id="btn_passout" class="btn btn-danger w-100">
                        <i class="bi bi-mortarboard me-1"></i> Mark as Passed Out
                      </button>
                    </div>
                  </div>
                </div>

              </div>
            </div>
          </div><!-- /student_section -->

        </div><!-- /tile-body -->
      </div><!-- /tile -->
    </div>
  </div>
</main>

<!-- Result Toast -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index:9999">
  <div id="result_toast" class="toast align-items-center text-white border-0" role="alert">
    <div class="d-flex">
      <div class="toast-body fw-semibold" id="toast_msg"></div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>

<script>
const selClass     = document.getElementById('sel_class');

// Detect Class 10 by the selected option's visible text (works regardless of DB id)
function isClass10Selected() {
  const opt = selClass.options[selClass.selectedIndex];
  if (!opt) return false;
  const title = opt.text.trim().toLowerCase();
  return /^class\s*10$/i.test(title) || title === '10' || /\b10\b/.test(title);
}
const selSection   = document.getElementById('sel_section');
const btnFetch     = document.getElementById('btn_fetch');
const studentSec   = document.getElementById('student_section');
const tbody        = document.getElementById('students_tbody');
const noStudents   = document.getElementById('no_students');
const studTable    = document.getElementById('students_table');
const chkAll       = document.getElementById('chk_all');
const btnSelAll    = document.getElementById('btn_select_all');
const btnDeselAll  = document.getElementById('btn_deselect_all');

const passoutRow   = document.getElementById('passout_toggle_row');
const chkPassout   = document.getElementById('chk_passout');
const normalFields = document.getElementById('normal_promotion_fields');
const passoutFields= document.getElementById('passout_fields');

const selToClass   = document.getElementById('sel_to_class');
const selToSection = document.getElementById('sel_to_section');
const btnPromote   = document.getElementById('btn_promote');
const btnPassout   = document.getElementById('btn_passout');
const txtYear      = document.getElementById('txt_passout_year');

// ---- helpers ----
function showToast(msg, success) {
  const toast = document.getElementById('result_toast');
  const msgEl = document.getElementById('toast_msg');
  toast.classList.remove('bg-success','bg-danger');
  toast.classList.add(success ? 'bg-success' : 'bg-danger');
  msgEl.textContent = msg;
  new bootstrap.Toast(toast, {delay:4000}).show();
}

function selectedStudentIds() {
  return Array.from(document.querySelectorAll('.chk_student:checked')).map(c => c.value);
}

function updatePromoteBtn() {
  const count = selectedStudentIds().length;
  btnPromote.disabled = count === 0 || !selToClass.value;
  btnPromote.textContent = count > 0
    ? `Promote ${count} Student(s)`
    : 'Promote Selected Students';
  btnPassout.disabled = count === 0;
  btnPassout.textContent = count > 0 ? `Mark ${count} as Passed Out` : 'Mark as Passed Out';
}

// ---- Step 1: Load sections when class changes ----
selClass.addEventListener('change', function () {
  const cid = this.value;
  btnFetch.disabled = !cid;
  selSection.innerHTML = '<option value="">-- All Sections --</option>';
  selSection.disabled = true;

  if (!cid) return;

  fetch(`../ajax_get_sections.php?class_id=${cid}`)
    .then(r => r.json())
    .then(d => {
      if (d.success && d.data.length) {
        d.data.forEach(s => {
          const o = new Option(s.title, s.id);
          selSection.appendChild(o);
        });
        selSection.disabled = false;
      }
    });
});

// ---- Fetch students ----
btnFetch.addEventListener('click', function () {
  const cid = selClass.value;
  const sid = selSection.value;
  if (!cid) return;

  btnFetch.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Loading...';
  btnFetch.disabled = true;

  fetch(`../ajax_get_students_for_promotion.php?class_id=${cid}&section_id=${sid}`)
    .then(r => r.json())
    .then(d => {
      btnFetch.innerHTML = '<i class="bi bi-search me-1"></i> Fetch Students';
      btnFetch.disabled = false;

      tbody.innerHTML = '';
      studentSec.classList.remove('d-none');

      // Show/hide passout option — detect Class 10 by title text
      if (isClass10Selected()) {
        passoutRow.classList.remove('d-none');
      } else {
        passoutRow.classList.add('d-none');
        chkPassout.checked = false;
        normalFields.classList.remove('d-none');
        passoutFields.classList.add('d-none');
      }

      if (!d.success || !d.data.length) {
        studTable.classList.add('d-none');
        noStudents.classList.remove('d-none');
        updatePromoteBtn();
        return;
      }

      studTable.classList.remove('d-none');
      noStudents.classList.add('d-none');

      d.data.forEach(s => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td><input type="checkbox" class="chk_student" value="${s.id}"></td>
          <td>${s.roll_no || '-'}</td>
          <td>${s.gr_no || '-'}</td>
          <td><strong>${escHtml(s.name)}</strong></td>
          <td>${escHtml(s.father_name || '-')}</td>
          <td>${s.gender === 'M' ? '<span class="badge bg-info">Male</span>' : s.gender === 'F' ? '<span class="badge bg-pink" style="background:#e83e8c">Female</span>' : '-'}</td>
          <td>${escHtml(s.class_title || '-')}</td>
          <td>${escHtml(s.section_title || '-')}</td>`;
        tbody.appendChild(tr);
        tr.querySelector('.chk_student').addEventListener('change', updatePromoteBtn);
      });

      chkAll.checked = false;
      updatePromoteBtn();
    })
    .catch(() => {
      btnFetch.innerHTML = '<i class="bi bi-search me-1"></i> Fetch Students';
      btnFetch.disabled = false;
      showToast('Error fetching students. Please try again.', false);
    });
});

// ---- Select / Deselect All ----
chkAll.addEventListener('change', function () {
  document.querySelectorAll('.chk_student').forEach(c => c.checked = this.checked);
  updatePromoteBtn();
});
btnSelAll.addEventListener('click', () => {
  document.querySelectorAll('.chk_student').forEach(c => c.checked = true);
  chkAll.checked = true;
  updatePromoteBtn();
});
btnDeselAll.addEventListener('click', () => {
  document.querySelectorAll('.chk_student').forEach(c => c.checked = false);
  chkAll.checked = false;
  updatePromoteBtn();
});

// ---- Passout toggle ----
chkPassout.addEventListener('change', function () {
  if (this.checked) {
    normalFields.classList.add('d-none');
    passoutFields.classList.remove('d-none');
  } else {
    normalFields.classList.remove('d-none');
    passoutFields.classList.add('d-none');
  }
  updatePromoteBtn();
});

// ---- Destination class sections ----
selToClass.addEventListener('change', function () {
  selToSection.innerHTML = '<option value="">-- No specific section --</option>';
  selToSection.disabled = true;
  updatePromoteBtn();

  if (!this.value) return;

  fetch(`../ajax_get_sections.php?class_id=${this.value}`)
    .then(r => r.json())
    .then(d => {
      if (d.success && d.data.length) {
        d.data.forEach(s => selToSection.appendChild(new Option(s.title, s.id)));
        selToSection.disabled = false;
      }
    });
});

// ---- Promote action ----
btnPromote.addEventListener('click', function () {
  const ids = selectedStudentIds();
  if (!ids.length || !selToClass.value) return;

  const toClass   = selToClass.options[selToClass.selectedIndex].text;
  const toSection = selToSection.value ? selToSection.options[selToSection.selectedIndex].text : 'No specific section';

  if (!confirm(`Promote ${ids.length} student(s) to ${toClass} — ${toSection}?\n\nThis will update their class/section.`)) return;

  btnPromote.disabled = true;
  btnPromote.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing...';

  fetch('../ajax_promote_students.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({
      student_ids:   ids,
      to_class_id:   selToClass.value,
      to_section_id: selToSection.value || 0,
      is_passout:    false
    })
  })
  .then(r => r.json())
  .then(d => {
    showToast(d.message, d.success);
    if (d.success) {
      // Reload the student list
      setTimeout(() => btnFetch.click(), 800);
    }
    btnPromote.disabled = false;
    btnPromote.innerHTML = '<i class="bi bi-arrow-up-circle me-1"></i> Promote Selected Students';
  })
  .catch(() => {
    showToast('Server error. Please try again.', false);
    btnPromote.disabled = false;
    btnPromote.innerHTML = '<i class="bi bi-arrow-up-circle me-1"></i> Promote Selected Students';
  });
});

// ---- Passout action ----
btnPassout.addEventListener('click', function () {
  const ids = selectedStudentIds();
  if (!ids.length) return;

  const year = txtYear.value.trim();
  if (!year) { showToast('Please enter the academic year before proceeding.', false); txtYear.focus(); return; }

  if (!confirm(`Mark ${ids.length} student(s) as PASSED OUT for academic year ${year}?\n\nThis is a permanent action and will remove them from active class lists.`)) return;

  btnPassout.disabled = true;
  btnPassout.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing...';

  fetch('../ajax_promote_students.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({
      student_ids:  ids,
      is_passout:   true,
      passout_year: year
    })
  })
  .then(r => r.json())
  .then(d => {
    showToast(d.message, d.success);
    if (d.success) {
      setTimeout(() => btnFetch.click(), 800);
    }
    btnPassout.disabled = false;
    btnPassout.innerHTML = `<i class="bi bi-mortarboard me-1"></i> Mark as Passed Out`;
  })
  .catch(() => {
    showToast('Server error. Please try again.', false);
    btnPassout.disabled = false;
    btnPassout.innerHTML = '<i class="bi bi-mortarboard me-1"></i> Mark as Passed Out';
  });
});

function escHtml(str) {
  const d = document.createElement('div');
  d.appendChild(document.createTextNode(str));
  return d.innerHTML;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>