<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user(); // Populate for sidebar
$conn = db_connect();

// Fetch months and classes for the filters
$months = mysqli_query($conn, "SELECT id,year,month,title FROM month_entries ORDER BY year DESC, month DESC");
$classes_list = mysqli_query($conn, "SELECT * FROM classes ORDER BY id");

$report = null;
$me = null;
$class_id = null;
$section_id = null;

// --- RETAINED BULK LOGIC (Unchanged) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['month_entry'])) {
    $me = intval($_POST['month_entry']);
    $class_id = intval($_POST['class_id']);
    $section_id = !empty($_POST['section_id']) ? intval($_POST['section_id']) : null;

    $class_q = mysqli_query($conn, "SELECT title FROM classes WHERE id = $class_id");
    $class_row = mysqli_fetch_assoc($class_q);
    $class_title_raw = $class_row['title'] ?? 'Class';

    $sec_where = $section_id ? " AND s.section_id = $section_id " : "";
    $q_students = "SELECT s.id, s.roll_no, s.name, s.father_name FROM students s 
                   WHERE s.class_id = $class_id $sec_where ORDER BY CAST(s.roll_no AS UNSIGNED) ASC";
    $res_students = mysqli_query($conn, $q_students);
    
    $students = [];
    $student_ids = [];
    while ($r = mysqli_fetch_assoc($res_students)) {
        $students[$r['id']] = $r;
        $student_ids[] = $r['id'];
    }

    if (!empty($student_ids)) {
        $id_list = implode(',', $student_ids);
        $q_comments = "SELECT c.*, u.name as teacher_name, sub.title as subject_title 
                       FROM comments c 
                       LEFT JOIN users u ON c.teacher_id = u.id 
                       LEFT JOIN subjects sub ON c.subject_id = sub.id
                       WHERE c.month_entry_id = $me AND c.student_id IN ($id_list)";
        $res_comments = mysqli_query($conn, $q_comments);
        
        $comments_map = [];
        while($c = mysqli_fetch_assoc($res_comments)) {
            $comments_map[$c['student_id']][$c['subject_id']] = $c;
        }

        $class_key = strtolower($class_title_raw);
        $allowed = [];
        if (str_contains($class_key, 'class 9') || str_contains($class_key, 'class 10')) $allowed = ['islam', 'urdu', 'pakistan', 'math', 'english', 'computer', 'bio', 'physics', 'chemistry'];
        elseif (str_contains($class_key, 'kg') || str_contains($class_key, 'nursery')) $allowed = ['english', 'urdu', 'math', 'information', 'islam'];
        elseif (str_contains($class_key, 'class 1') || str_contains($class_key, 'class 2')) $allowed = ['islam', 'urdu', 'social', 'science', 'math', 'english'];
        elseif (str_contains($class_key, 'class 3') || str_contains($class_key, 'class 4')) $allowed = ['islam', 'urdu', 'social', 'science', 'math', 'english', 'sindhi'];
        elseif (str_contains($class_key, 'class 5') || str_contains($class_key, 'class 7')) $allowed = ['islam', 'urdu', 'social', 'science', 'math', 'english', 'sindhi', 'computer'];
        elseif (str_contains($class_key, 'class 8')) $allowed = ['islam', 'urdu', 'social', 'math', 'english', 'sindhi', 'computer', 'bio', 'physics', 'chemistry'];

        $sub_res = mysqli_query($conn, "SELECT id, title FROM subjects ORDER BY title ASC");
        $filtered_subjects = [];
        while($s = mysqli_fetch_assoc($sub_res)) {
            $stitle = strtolower($s['title']);
            if (empty($allowed) || array_filter($allowed, fn($kw) => str_contains($stitle, $kw))) {
                $filtered_subjects[] = $s;
            }
        }

        $report = [
            'students' => $students,
            'subjects' => $filtered_subjects,
            'comments' => $comments_map,
            'class_title' => $class_title_raw
        ];
    }
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-file-earmark-text"></i> Reports Dashboard</h1>
      <p>Analyze submission status, search records, or generate reports</p>
    </div>
  </div>

  <div class="container-fluid">
    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm border" id="reportTabs" role="tablist">
      <li class="nav-item">
        <button class="nav-link <?= !$report ? 'active' : '' ?>" id="search-tab" data-bs-toggle="tab" data-bs-target="#search-panel" type="button"><i class="bi bi-search"></i> Student Search</button>
      </li>
      <li class="nav-item">
        <button class="nav-link" id="status-tab" data-bs-toggle="tab" data-bs-target="#status-panel" type="button"><i class="bi bi-list-check"></i> Submission Status</button>
      </li>
      <li class="nav-item">
        <button class="nav-link <?= $report ? 'active' : '' ?>" id="bulk-tab" data-bs-toggle="tab" data-bs-target="#bulk-panel" type="button"><i class="bi bi-collection"></i> Bulk Reports</button>
      </li>
    </ul>

    <div class="tab-content">
      
      <div class="tab-pane fade <?= !$report ? 'show active' : '' ?>" id="search-panel" role="tabpanel">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Name or G.R. Number</label>
                        <input type="text" id="search_query" class="form-control" placeholder="Search...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Class</label>
                        <select id="search_class_id" class="form-select">
                            <option value="">-- All Classes --</option>
                            <?php mysqli_data_seek($classes_list, 0); while($c = mysqli_fetch_assoc($classes_list)): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Section</label>
                        <select id="search_section_id" class="form-select"><option value="">-- All Sections --</option></select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="button" id="btnDoSearch" class="btn btn-primary w-100">Search</button>
                    </div>
                </form>
            </div>
        </div>
        <div id="searchResultWrapper" class="d-none card border-0 shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>G.R. No</th><th>Student</th><th>Father</th><th>Section</th><th class="text-end">Action</th></tr></thead>
                    <tbody id="searchResultBody"></tbody>
                </table>
            </div>
        </div>
      </div>

      <div class="tab-pane fade" id="status-panel" role="tabpanel">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label fw-bold">Month</label>
                        <select id="status_month_id" class="form-select">
                            <?php mysqli_data_seek($months, 0); while($m = mysqli_fetch_assoc($months)): ?>
                                <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['title'] ?: $m['year'].'-'.$m['month']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-bold">Section</label>
                        <select id="status_section_id" class="form-select">
                            <option value="">-- Choose Section --</option>
                            <?php 
                            $secs = mysqli_query($conn, "SELECT s.id, s.title as sec_title, c.title as class_title FROM sections s JOIN classes c ON s.class_id = c.id ORDER BY c.id, s.title");
                            while($sec = mysqli_fetch_assoc($secs)): ?>
                                <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['class_title'] . " - " . $sec['sec_title']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="button" id="btnCheckStatus" class="btn btn-dark w-100">Check Progress</button>
                    </div>
                </form>
            </div>
        </div>
        <div id="statusResultWrapper" class="d-none card border-0 shadow-sm">
            <div class="card-body">
                <h5 id="statusHeader" class="mb-3"></h5>
                <table class="table table-bordered align-middle">
                    <thead class="table-light"><tr><th>Subject</th><th>Teacher</th><th class="text-center">Entries</th><th class="text-center">Target</th><th>Progress</th></tr></thead>
                    <tbody id="statusResultBody"></tbody>
                </table>
            </div>
        </div>
      </div>

      <div class="tab-pane fade <?= $report ? 'show active' : '' ?>" id="bulk-panel" role="tabpanel">
         <div class="card shadow-sm border-0 mb-4">
          <div class="card-body">
            <form method="post" class="row g-3">
              <div class="col-md-3">
                <label class="form-label fw-bold">Month</label>
                <select name="month_entry" class="form-select" required>
                  <option value="">Select Month</option>
                  <?php mysqli_data_seek($months, 0); while ($m = mysqli_fetch_assoc($months)): ?>
                    <option value="<?= $m['id'] ?>" <?= ($me == $m['id']) ? 'selected' : '' ?>>
                      <?= htmlspecialchars($m['title'] ?: ($m['year'] . '-' . $m['month'])) ?>
                    </option>
                  <?php endwhile; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-bold">Class</label>
                <select id="class_select" name="class_id" class="form-select" required>
                  <option value="">Select Class</option>
                  <?php mysqli_data_seek($classes_list, 0); while ($c = mysqli_fetch_assoc($classes_list)): ?>
                    <option value="<?= $c['id'] ?>" <?= ($class_id == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['title']) ?></option>
                  <?php endwhile; ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-bold">Section</label>
                <select id="section_select" name="section_id" class="form-select"><option value="">All Sections</option></select>
              </div>
              <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-primary w-100"><i class="bi bi-search"></i> Generate View</button>
              </div>
            </form>
          </div>
        </div>

        <?php if ($report): ?>
            <div class="alert alert-info d-flex justify-content-between align-items-center mb-4 shadow-sm">
                <span>Downloading for <strong><?= htmlspecialchars($report['class_title']) ?></strong></span>
                <a href="export_pdf.php?month=<?= $me ?>&class=<?= $class_id ?>&section=<?= $section_id ?>" class="btn btn-success" target="_blank"><i class="bi bi-file-pdf"></i> Download All Reports</a>
            </div>
            <?php foreach ($report['students'] as $st): ?>
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Roll No: <?= $st['roll_no'] ?> - <?= htmlspecialchars($st['name']) ?></h6>
                        <a class="btn btn-sm btn-outline-primary" href="export_pdf.php?month=<?= $me ?>&class=<?= $class_id ?>&student=<?= $st['id'] ?>" target="_blank">PDF</a>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <thead><tr><th>Subject</th><th>Teacher</th><th>Comment</th></tr></thead>
                            <tbody>
                                <?php foreach($report['subjects'] as $sub): 
                                    $c = $report['comments'][$st['id']][$sub['id']] ?? null; ?>
                                    <tr>
                                        <td class="fw-bold"><?= $sub['title'] ?></td>
                                        <td class="small text-muted"><?= $c['teacher_name'] ?? '---' ?></td>
                                        <td><?= nl2br(htmlspecialchars($c['comment'] ?? '---')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
      </div>

    </div>
  </div>
</main>

<?php include '../includes/footer.php'; ?>

<script>
$(document).ready(function() {
    function loadSections(classId, targetSelect) {
        $(targetSelect).html('<option value="">-- Loading --</option>');
        $.get('../ajax_get_sections.php', { class_id: classId }, function(resp) {
            $(targetSelect).html('<option value="">-- All Sections --</option>');
            if (resp.success) { resp.data.forEach(s => $(targetSelect).append(`<option value="${s.id}">${s.title}</option>`)); }
        }, 'json');
    }

    $('#class_select').on('change', function() { loadSections($(this).val(), '#section_select'); });
    $('#search_class_id').on('change', function() { loadSections($(this).val(), '#search_section_id'); });

    // Search Execution
    $('#btnDoSearch').on('click', function() {
        const query = $('#search_query').val();
        const cid = $('#search_class_id').val();
        const sid = $('#search_section_id').val();
        $('#searchResultWrapper').removeClass('d-none');
        $('#searchResultBody').html('<tr><td colspan="5" class="text-center py-4"><div class="spinner-border text-primary"></div></td></tr>');
        $.get('ajax_search_students.php', { query: query, class_id: cid, section_id: sid }, function(resp) {
            let html = '';
            if(resp.success && resp.data.length > 0) {
                resp.data.forEach(st => {
                    html += `<tr><td>${st.gr_no}</td><td><a href="student_history.php?id=${st.id}" class="fw-bold text-decoration-none">${st.name}</a></td><td>${st.father_name}</td><td>${st.class_title} (${st.section_title || 'N/A'})</td><td class="text-end"><a href="student_history.php?id=${st.id}" class="btn btn-sm btn-info text-white">History</a></td></tr>`;
                });
            } else { html = '<tr><td colspan="5" class="text-center text-muted">No students found.</td></tr>'; }
            $('#searchResultBody').html(html);
        }, 'json');
    });

    // Submission Status (NEW)
    $('#btnCheckStatus').on('click', function() {
        const mid = $('#status_month_id').val();
        const sid = $('#status_section_id').val();
        if(!sid) return alert("Select a section");
        $('#statusResultWrapper').removeClass('d-none');
        $('#statusResultBody').html('<tr><td colspan="5" class="text-center py-4"><div class="spinner-border text-info"></div></td></tr>');
        $.get('ajax_get_submission_status.php', { month_id: mid, section_id: sid }, function(resp) {
            if(resp.success) {
                $('#statusHeader').html(`Status for <strong>${resp.header}</strong> (Total Students: ${resp.total})`);
                let html = '';
                resp.data.forEach(item => {
                    let perc = (resp.total > 0) ? Math.round((item.entry_count / resp.total) * 100) : 0;
                    let cls = (item.entry_count >= resp.total) ? 'bg-success' : (item.entry_count > 0 ? 'bg-warning text-dark' : 'bg-danger');
                    html += `<tr><td class="fw-bold">${item.subject_name}</td><td>${item.teacher_name || '---'}</td><td class="text-center">${item.entry_count}</td><td class="text-center">${resp.total}</td><td><div class="progress mb-1" style="height:5px;"><div class="progress-bar ${cls}" style="width:${perc}%"></div></div><span class="badge ${cls}">${perc}% Done</span></td></tr>`;
                });
                $('#statusResultBody').html(html);
            }
        }, 'json');
    });
});
</script>