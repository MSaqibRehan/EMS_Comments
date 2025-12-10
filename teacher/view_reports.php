<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
$conn = db_connect();

$teacher_id = $user['id'];

// Fetch comments saved ONLY by this teacher
$query = "SELECT 
            sc.id,
            sc.comment,
            sc.updated_at,
            sc.created_at,  /* <--- Added this to fetch creation date */
            s.name as student_name,
            s.father_name,
            s.roll_no,
            c.title as class_title,
            sec.title as section_title,
            sub.title as subject_title,
            m.title as month_title,
            m.year,
            m.month
          FROM comments sc  /* <--- Ensured correct table name */
          JOIN students s ON sc.student_id = s.id
          JOIN classes c ON sc.class_id = c.id
          LEFT JOIN sections sec ON sc.section_id = sec.id
          JOIN subjects sub ON sc.subject_id = sub.id
          JOIN month_entries m ON sc.month_entry_id = m.id
          WHERE sc.teacher_id = '$teacher_id'
          ORDER BY sc.updated_at DESC";

$result = mysqli_query($conn, $query);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-list-check"></i> Submitted Reports</h1>
      <p>History of comments you have saved for students</p>
    </div>
  </div>

  <div class="container-fluid p-0">

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="card-title m-0"><i class="bi bi-clock-history"></i> Comment History</h5>
        <button class="btn btn-sm btn-outline-primary" onclick="window.print()">
            <i class="bi bi-printer"></i> Print List
        </button>
      </div>
      <div class="card-body">
        <div class="table-responsive">
            <table id="reportsTable" class="table table-striped table-hover align-middle">
              <thead class="table-light">
                <tr>
                  <th>Date</th>
                  <th>Month</th>
                  <th>Student Details</th>
                  <th>Context</th>
                  <th>Comment Submitted</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                  <?php 
                    // LOGIC: Use updated_at if available, otherwise use created_at
                    $rawDate = !empty($row['updated_at']) ? $row['updated_at'] : $row['created_at'];
                    $ts = strtotime($rawDate);
                  ?>
                  <tr>
                    <td class="small text-muted" style="white-space: nowrap;">
                        <i class="bi bi-calendar3"></i> <?= date('d-M-y', $ts) ?><br>
                        <i class="bi bi-clock"></i> <?= date('h:i A', $ts) ?>
                        
                        <div style="font-size: 0.75rem; opacity: 0.7;">
                            <?= !empty($row['updated_at']) ? '(Updated)' : '(Created)' ?>
                        </div>
                    </td>

                    <td>
                        <span class="badge bg-dark">
                            <?= htmlspecialchars($row['month_title'] ?: $row['month'].'-'.$row['year']) ?>
                        </span>
                    </td>

                    <td>
                        <div class="fw-bold text-primary"><?= htmlspecialchars($row['student_name']) ?></div>
                        <div class="small text-muted">S/O <?= htmlspecialchars($row['father_name']) ?></div>
                        <div class="small">Roll No: <strong><?= htmlspecialchars($row['roll_no']) ?></strong></div>
                    </td>

                    <td>
                        <div class="fw-bold"><?= htmlspecialchars($row['class_title']) ?> 
                            <?php if($row['section_title']): ?>
                                <span class="badge bg-secondary"><?= htmlspecialchars($row['section_title']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-success mt-1 fw-semibold">
                            <i class="bi bi-book"></i> <?= htmlspecialchars($row['subject_title']) ?>
                        </div>
                    </td>

                    <td style="width: 40%; min-width: 300px;">
                        <div class="p-2 bg-light rounded border border-light small text-secondary">
                            <i class="bi bi-quote text-muted opacity-25 display-6 align-top"></i>
                            <?= nl2br(htmlspecialchars($row['comment'])) ?>
                        </div>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
        </div>
      </div>
    </div>

    <a href="dashboard.php" class="btn btn-outline-secondary mt-3">
        <i class="bi bi-arrow-left"></i> Back to Dashboard
    </a>

  </div>
</main>

<?php include '../includes/footer.php'; ?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
  $(document).ready(function() {
      $('#reportsTable').DataTable({
          order: [[0, 'desc']], // Sort by Date (column 0) descending
          pageLength: 10,
          language: {
              search: "_INPUT_",
              searchPlaceholder: "Search student, subject..."
          }
      });
  });
</script>