<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user(); // Populate the $user variable for the sidebar
$conn = db_connect();

$sid = intval($_GET['id'] ?? 0);
// Fetch student details along with class and section titles
$st = mysqli_fetch_assoc(mysqli_query($conn, "SELECT s.*, c.title as class_title, sec.title as section_title 
    FROM students s LEFT JOIN classes c ON s.class_id = c.id LEFT JOIN sections sec ON s.section_id = sec.id 
    WHERE s.id = $sid"));

if (!$st) die("Student not found.");

// Fetch unique months where this student has comments, ordered by most recent
$months_res = mysqli_query($conn, "SELECT DISTINCT me.id, me.title, me.year, me.month 
    FROM comments cm JOIN month_entries me ON cm.month_entry_id = me.id 
    WHERE cm.student_id = $sid ORDER BY me.year DESC, me.month DESC");
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4 d-flex justify-content-between align-items-center">
    <div>
      <h1><i class="bi bi-clock-history"></i> History</h1>
      <p><?= htmlspecialchars($st['name']) ?> | G.R: <?= htmlspecialchars($st['gr_no']) ?></p>
    </div>
    <a href="generate_report.php" class="btn btn-outline-secondary shadow-sm">
        <i class="bi bi-arrow-left"></i> Back to Search
    </a>
  </div>

  <div class="container-fluid">
    <div class="card mb-4 border-0 shadow-sm bg-primary text-white">
        <div class="card-body row text-center">
            <div class="col-6 col-md-3 border-end"><strong>Father:</strong><br><?= htmlspecialchars($st['father_name']) ?></div>
            <div class="col-6 col-md-3 border-end"><strong>Class:</strong><br><?= htmlspecialchars($st['class_title']) ?></div>
            <div class="col-6 col-md-3 border-end"><strong>Section:</strong><br><?= htmlspecialchars($st['section_title'] ?? 'N/A') ?></div>
            <div class="col-6 col-md-3"><strong>Admission:</strong><br><?= date('d-M-y', strtotime($st['doa'])) ?></div>
        </div>
    </div>

    <?php while($m = mysqli_fetch_assoc($months_res)): ?>
        <div class="card mb-4 shadow-sm border-0 overflow-hidden">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><?= htmlspecialchars($m['title'] ?: $m['year'].'-'.$m['month']) ?> Report</h6>
                <a href="export_pdf.php?month=<?= $m['id'] ?>&class=<?= $st['class_id'] ?>&student=<?= $st['id'] ?>" 
                   target="_blank" class="btn btn-sm btn-light">
                   <i class="bi bi-printer"></i> Print PDF
                </a>
            </div>
            <div class="card-body p-0">
                <table class="table table-striped table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 25%;">Subject</th>
                            <th style="width: 20%;">Teacher</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Fetch comments specifically for this student and this month
                        $comm_res = mysqli_query($conn, "SELECT sub.title as subject, cm.comment, u.name as teacher 
                            FROM comments cm 
                            JOIN subjects sub ON cm.subject_id = sub.id 
                            LEFT JOIN users u ON cm.teacher_id = u.id 
                            WHERE cm.student_id = $sid AND cm.month_entry_id = {$m['id']}
                            ORDER BY sub.title ASC");
                        
                        if(mysqli_num_rows($comm_res) > 0):
                            while($row = mysqli_fetch_assoc($comm_res)): ?>
                                <tr>
                                    <td class="fw-bold"><?= htmlspecialchars($row['subject']) ?></td>
                                    <td class="small text-muted"><?= htmlspecialchars($row['teacher'] ?? '---') ?></td>
                                    <td><?= nl2br(htmlspecialchars($row['comment'])) ?></td>
                                </tr>
                            <?php endwhile; 
                        else: ?>
                            <tr><td colspan="3" class="text-center py-3 text-muted">No remarks found for this month.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endwhile; ?>

    <?php if(mysqli_num_rows($months_res) == 0): ?>
        <div class="alert alert-light border shadow-sm text-center py-5">
            <i class="bi bi-folder-x display-1 text-muted"></i>
            <p class="mt-3 fs-5 text-secondary">No historical records found for this student.</p>
        </div>
    <?php endif; ?>
  </div>
</main>
<?php include '../includes/footer.php'; ?>