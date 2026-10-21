<?php
/**
 * merge_students.php  -- superadmin only
 *
 * Finds duplicate student records (same child added twice) and merges them:
 * every comment / Montessori rating that belongs to the record(s) being removed is
 * moved onto the record that is kept. If both records have an entry for the exact
 * same subject + month, the superadmin is asked which one to keep. The removed
 * record(s) are deleted only after every one of their records has been moved.
 *
 * Flow (no session state; each step re-submits the ids it needs):
 *   select  -> pick class (+ section)
 *   list    -> alphabetical list of that class, likely duplicates pre-checked -> pick 2+ to merge
 *   choose  -> pick which of the selected records to KEEP
 *   preview -> shows what will move automatically + asks to resolve any same-subject/month conflicts
 *   execute -> performs the merge in one transaction
 */
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
if (!is_superadmin_user($user)) die('Access denied. Only the superadmin can merge students.');
$conn = db_connect();
mysqli_set_charset($conn, 'utf8mb4');

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function norm_name($s) { return strtolower(trim(preg_replace('/\s+/', ' ', (string)$s))); }
function ids_csv(array $ids) { return implode(',', array_map('intval', $ids)); }

$step = $_REQUEST['step'] ?? 'select';
$classes = mysqli_fetch_all(mysqli_query($conn, "SELECT id, title FROM classes ORDER BY title"), MYSQLI_ASSOC);
$error = '';

/* ===================================================================== STEP: select ===== */
if ($step === 'select') {
    // just renders the class/section picker below
}

/* ===================================================================== STEP: list ===== */
$students = [];
$dupGroups = [];
if ($step === 'list') {
    $class_id   = intval($_GET['class_id'] ?? 0);
    $section_id = intval($_GET['section_id'] ?? 0) ?: null;
    if (!$class_id) { $step = 'select'; $error = 'Please choose a class.'; }
    else {
        $sql = "SELECT id, gr_no, roll_no, name, father_name, section_id, status
                FROM students WHERE class_id = ?";
        $types = 'i'; $par = [$class_id];
        if ($section_id) { $sql .= " AND section_id = ?"; $types .= 'i'; $par[] = $section_id; }
        $sql .= " ORDER BY name ASC, roll_no ASC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, $types, ...$par);
        mysqli_stmt_execute($stmt);
        $students = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

        $secTitles = [];
        foreach (mysqli_fetch_all(mysqli_query($conn, "SELECT id,title FROM sections WHERE class_id = $class_id"), MYSQLI_ASSOC) as $s) $secTitles[$s['id']] = $s['title'];
        foreach ($students as &$s) $s['section_title'] = $secTitles[$s['section_id']] ?? '-';
        unset($s);

        // group by normalized name to flag likely duplicates
        $byName = [];
        foreach ($students as $s) $byName[norm_name($s['name'])][] = $s['id'];
        foreach ($byName as $k => $idsInGroup) if (count($idsInGroup) > 1) $dupGroups[] = $idsInGroup;
    }
}

/* ===================================================================== STEP: choose ===== */
$chosen = [];
if ($step === 'choose') {
    $selected = array_map('intval', $_POST['selected'] ?? []);
    $selected = array_values(array_unique(array_filter($selected)));
    if (count($selected) < 2) { $step = 'select'; $error = 'Pick at least 2 students to merge.'; }
    else {
        $rows = mysqli_fetch_all(mysqli_query($conn, "SELECT st.*, c.title AS class_title, sec.title AS section_title
                                                        FROM students st
                                                        JOIN classes c ON c.id = st.class_id
                                                        LEFT JOIN sections sec ON sec.id = st.section_id
                                                        WHERE st.id IN (" . ids_csv($selected) . ")"), MYSQLI_ASSOC);
        foreach ($rows as &$r) {
            $r['comments_count'] = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM comments WHERE student_id = {$r['id']}"))[0];
            $r['ratings_count']  = 0;
            try { $r['ratings_count'] = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM mont_ratings WHERE student_id = {$r['id']}"))[0]; } catch (Throwable $e) {}
        }
        unset($r);
        $chosen = $rows;
        if (count($chosen) !== count($selected)) { $step = 'select'; $error = 'One of the selected students could not be found.'; }
    }
}

/* ========================================================== shared: build the merge plan ===== */
/**
 * Returns [ 'comments' => ['moves'=>[...], 'conflicts'=>[key=>rows[]]], 'mont_ratings' => [...] ]
 * A "move" is a row that unambiguously belongs to exactly one student in $allIds and just needs
 * its student_id updated to $keepId. A "conflict" is a key where 2+ of the selected students each
 * have their own row -- the superadmin must pick which one survives.
 */
function build_plan(mysqli $conn, int $keepId, array $mergeIds): array {
    $allIds = array_merge([$keepId], $mergeIds);
    $csv = ids_csv($allIds);
    $plan = [];

    // ---- comments ----
    $rows = mysqli_fetch_all(mysqli_query($conn, "
        SELECT cm.id, cm.student_id, cm.month_entry_id, cm.class_id, cm.section_id, cm.subject_id, cm.comment,
               cm.teacher_id, cm.updated_at, cm.created_at,
               me.title AS month_title, sub.title AS subject_title, u.name AS teacher_name
        FROM comments cm
        JOIN month_entries me ON me.id = cm.month_entry_id
        JOIN subjects sub ON sub.id = cm.subject_id
        LEFT JOIN users u ON u.id = cm.teacher_id
        WHERE cm.student_id IN ($csv)"), MYSQLI_ASSOC);
    $groups = [];
    foreach ($rows as $r) $groups[$r['month_entry_id'] . '-' . $r['class_id'] . '-' . $r['section_id'] . '-' . $r['subject_id']][] = $r;
    $moves = []; $conflicts = [];
    foreach ($groups as $key => $grp) {
        if (count($grp) === 1) { if ($grp[0]['student_id'] != $keepId) $moves[] = ['id' => $grp[0]['id'], 'label' => $grp[0]['month_title'] . ' - ' . $grp[0]['subject_title']]; }
        else $conflicts[$key] = ['label' => $grp[0]['month_title'] . ' - ' . $grp[0]['subject_title'], 'rows' => $grp];
    }
    $plan['comments'] = ['moves' => $moves, 'conflicts' => $conflicts, 'move_count' => count($moves)];

    // ---- mont_ratings (Montessori) ----
    $mr = [];
    try {
        $mr = mysqli_fetch_all(mysqli_query($conn, "
            SELECT mr.id, mr.student_id, mr.month_id, mr.trait_id, mr.rating, mr.teacher_id, mr.updated_at, mr.created_at,
                   mm.title AS month_title, mt.label AS trait_label, ms.title AS subject_title
            FROM mont_ratings mr
            JOIN mont_months mm ON mm.id = mr.month_id
            JOIN mont_traits mt ON mt.id = mr.trait_id
            JOIN mont_subjects ms ON ms.id = mt.subject_id
            WHERE mr.student_id IN ($csv)"), MYSQLI_ASSOC);
    } catch (Throwable $e) { /* Montessori module not installed */ }
    $groups2 = [];
    foreach ($mr as $r) $groups2[$r['month_id'] . '-' . $r['trait_id']][] = $r;
    $moves2 = []; $conflicts2 = [];
    $ratingLabel = [4 => 'Very Good', 3 => 'Good', 2 => 'Average', 1 => 'Needs Improvement'];
    foreach ($groups2 as $key => $grp) {
        if (count($grp) === 1) { if ($grp[0]['student_id'] != $keepId) $moves2[] = ['id' => $grp[0]['id'], 'label' => $grp[0]['month_title'] . ' - ' . $grp[0]['subject_title'] . ': ' . $grp[0]['trait_label']]; }
        else $conflicts2[$key] = ['label' => $grp[0]['month_title'] . ' - ' . $grp[0]['subject_title'] . ': ' . $grp[0]['trait_label'], 'rows' => $grp];
    }
    foreach ($groups2 as $key => &$grp) foreach ($grp as &$r) $r['comment'] = $ratingLabel[$r['rating']] ?? $r['rating'];
    unset($grp, $r);
    foreach ($conflicts2 as &$c) foreach ($c['rows'] as &$r) $r['comment'] = $ratingLabel[$r['rating']] ?? $r['rating'];
    unset($c, $r);
    $plan['mont_ratings'] = ['moves' => $moves2, 'conflicts' => $conflicts2, 'move_count' => count($moves2)];

    return $plan;
}

/* ===================================================================== STEP: preview ===== */
$keep = null; $mergeRows = []; $plan = null;
if ($step === 'preview') {
    $keepId = intval($_POST['keep_id'] ?? 0);
    $mergeIds = array_map('intval', $_POST['merge_ids'] ?? []);
    $mergeIds = array_values(array_diff(array_unique(array_filter($mergeIds)), [$keepId]));
    if (!$keepId || count($mergeIds) < 1) { $step = 'select'; $error = 'Please choose which record to keep.'; }
    else {
        $all = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM students WHERE id IN (" . ids_csv(array_merge([$keepId], $mergeIds)) . ")"), MYSQLI_ASSOC);
        $byId = [];
        foreach ($all as $r) $byId[$r['id']] = $r;
        if (!isset($byId[$keepId]) || count($all) !== count($mergeIds) + 1) { $step = 'select'; $error = 'One of the students could not be found.'; }
        else {
            $keep = $byId[$keepId];
            foreach ($mergeIds as $mid) $mergeRows[] = $byId[$mid];
            $plan = build_plan($conn, $keepId, $mergeIds);
        }
    }
}

/* ===================================================================== STEP: execute ===== */
$result = null;
if ($step === 'execute' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $keepId = intval($_POST['keep_id'] ?? 0);
    $mergeIds = array_map('intval', $_POST['merge_ids'] ?? []);
    $mergeIds = array_values(array_diff(array_unique(array_filter($mergeIds)), [$keepId]));
    $resolve = $_POST['resolve'] ?? [];   // resolve[table][key] = winning row id

    if (!$keepId || !$mergeIds) {
        $error = 'Missing data. Please start again.';
        $step = 'select';
    } else {
        $plan = build_plan($conn, $keepId, $mergeIds);
        mysqli_begin_transaction($conn);
        try {
            $movedComments = 0; $movedRatings = 0; $resolvedConflicts = 0;

            // --- comments: plain moves ---
            foreach ($plan['comments']['moves'] as $m) {
                mysqli_query($conn, "UPDATE comments SET student_id = $keepId WHERE id = " . (int)$m['id']);
                $movedComments++;
            }
            // --- comments: conflicts ---
            foreach ($plan['comments']['conflicts'] as $key => $c) {
                $winnerId = intval($resolve['comments'][$key] ?? 0);
                $rowIds = array_map('intval', array_column($c['rows'], 'id'));
                if (!in_array($winnerId, $rowIds, true)) throw new Exception("No choice made for a conflicting comment ({$c['label']}).");
                foreach ($c['rows'] as $r) {
                    if ($r['id'] == $winnerId) { if ($r['student_id'] != $keepId) mysqli_query($conn, "UPDATE comments SET student_id = $keepId WHERE id = " . (int)$r['id']); }
                    else mysqli_query($conn, "DELETE FROM comments WHERE id = " . (int)$r['id']);
                }
                $resolvedConflicts++;
            }

            // --- mont_ratings: plain moves ---
            foreach ($plan['mont_ratings']['moves'] as $m) {
                mysqli_query($conn, "UPDATE mont_ratings SET student_id = $keepId WHERE id = " . (int)$m['id']);
                $movedRatings++;
            }
            // --- mont_ratings: conflicts ---
            foreach ($plan['mont_ratings']['conflicts'] as $key => $c) {
                $winnerId = intval($resolve['mont_ratings'][$key] ?? 0);
                $rowIds = array_map('intval', array_column($c['rows'], 'id'));
                if (!in_array($winnerId, $rowIds, true)) throw new Exception("No choice made for a conflicting rating ({$c['label']}).");
                foreach ($c['rows'] as $r) {
                    if ($r['id'] == $winnerId) { if ($r['student_id'] != $keepId) mysqli_query($conn, "UPDATE mont_ratings SET student_id = $keepId WHERE id = " . (int)$r['id']); }
                    else mysqli_query($conn, "DELETE FROM mont_ratings WHERE id = " . (int)$r['id']);
                }
                $resolvedConflicts++;
            }

            // --- delete the merged-away student records (everything has been moved off them by now) ---
            mysqli_query($conn, "DELETE FROM students WHERE id IN (" . ids_csv($mergeIds) . ")");

            mysqli_commit($conn);
            $result = ['ok' => true, 'moved_comments' => $movedComments, 'moved_ratings' => $movedRatings,
                       'resolved' => $resolvedConflicts, 'deleted' => count($mergeIds)];
        } catch (Throwable $ex) {
            mysqli_rollback($conn);
            $result = ['ok' => false, 'message' => $ex->getMessage()];
        }
    }
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<main class="app-content p-4">
  <div class="app-title mb-4">
    <div>
      <h1><i class="bi bi-people"></i> Merge Duplicate Students</h1>
      <p>Superadmin only. Moves every comment / rating from the duplicate record onto the one you keep, then removes the duplicate.</p>
    </div>
  </div>

  <div class="container-fluid">
    <?php if ($error): ?><div class="alert alert-danger shadow-sm"><?= e($error) ?></div><?php endif; ?>

    <?php if ($step === 'execute' && $result): ?>
      <?php if ($result['ok']): ?>
        <div class="alert alert-success shadow-sm">
          <i class="bi bi-check-circle"></i> Merge complete.
          Moved <?= $result['moved_comments'] ?> comment(s) and <?= $result['moved_ratings'] ?> Montessori rating(s),
          resolved <?= $result['resolved'] ?> conflict(s), and removed <?= $result['deleted'] ?> duplicate student record(s).
        </div>
      <?php else: ?>
        <div class="alert alert-danger shadow-sm">
          <i class="bi bi-x-circle"></i> Merge was not completed, nothing was changed: <?= e($result['message']) ?>
          Please start the merge again.
        </div>
      <?php endif; ?>
      <a href="merge_students.php" class="btn btn-primary"><i class="bi bi-arrow-left"></i> Start another merge</a>

    <?php elseif ($step === 'preview' && $keep): ?>
      <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
          <h5>Keeping: <span class="text-success"><?= e($keep['name']) ?></span>
              <span class="text-muted small">(GR# <?= e($keep['gr_no']) ?>, Roll <?= e($keep['roll_no']) ?>)</span></h5>
          <p class="text-muted mb-0">The following will be merged into the record above, then deleted:</p>
          <ul class="mb-0">
            <?php foreach ($mergeRows as $mr): ?>
              <li><?= e($mr['name']) ?> <span class="text-muted small">(GR# <?= e($mr['gr_no']) ?>, Roll <?= e($mr['roll_no']) ?>, id <?= (int)$mr['id'] ?>)</span></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>

      <form method="post" action="?step=execute">
        <input type="hidden" name="keep_id" value="<?= (int)$keep['id'] ?>">
        <?php foreach ($mergeRows as $mr): ?><input type="hidden" name="merge_ids[]" value="<?= (int)$mr['id'] ?>"><?php endforeach; ?>

        <?php $anyMoves = $plan['comments']['move_count'] + $plan['mont_ratings']['move_count']; ?>
        <?php if ($anyMoves): ?>
          <div class="alert alert-info shadow-sm">
            <i class="bi bi-info-circle"></i>
            <?= $plan['comments']['move_count'] ?> comment(s) and <?= $plan['mont_ratings']['move_count'] ?> rating(s)
            will move over automatically &mdash; no conflict, they don't overlap with anything the kept record already has.
          </div>
        <?php endif; ?>

        <?php $totalConflicts = count($plan['comments']['conflicts']) + count($plan['mont_ratings']['conflicts']); ?>
        <?php if ($totalConflicts): ?>
          <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-warning-subtle"><strong><i class="bi bi-exclamation-triangle"></i> <?= $totalConflicts ?> conflict(s) &mdash; choose which entry to keep for each</strong></div>
            <div class="card-body">
              <?php foreach (['comments' => $plan['comments']['conflicts'], 'mont_ratings' => $plan['mont_ratings']['conflicts']] as $table => $conflicts): ?>
                <?php foreach ($conflicts as $key => $c): ?>
                  <div class="mb-3 pb-3 border-bottom">
                    <div class="fw-bold mb-2"><?= e($c['label']) ?></div>
                    <?php foreach ($c['rows'] as $r): ?>
                      <div class="form-check">
                        <input class="form-check-input" type="radio" name="resolve[<?= $table ?>][<?= e($key) ?>]"
                               id="r_<?= $table ?>_<?= e($key) ?>_<?= $r['id'] ?>" value="<?= (int)$r['id'] ?>"
                               <?= $r['student_id'] == $keep['id'] ? 'checked' : '' ?> required>
                        <label class="form-check-label" for="r_<?= $table ?>_<?= e($key) ?>_<?= $r['id'] ?>">
                          <?= $r['student_id'] == $keep['id'] ? '<span class="badge bg-success">kept record</span>' : '<span class="badge bg-secondary">' . e($mergeRows[array_search($r['student_id'], array_column($mergeRows,'id'))]['name'] ?? 'other') . '</span>' ?>
                          &mdash; "<?= e($r['comment']) ?>"
                          <span class="text-muted small"><?= e($r['teacher_id'] ? ($r['teacher_name'] ?? '') : '') ?></span>
                        </label>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endforeach; ?>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!$anyMoves && !$totalConflicts): ?>
          <div class="alert alert-secondary shadow-sm">No comments or ratings exist for any of these records &mdash; they will simply be deleted, nothing to move.</div>
        <?php endif; ?>

        <button type="submit" class="btn btn-danger btn-lg px-5" onclick="return confirm('This cannot be undone. Proceed with the merge?');">
          <i class="bi bi-arrow-repeat"></i> Merge and Delete Duplicate(s)
        </button>
        <a href="merge_students.php" class="btn btn-outline-secondary btn-lg ms-2">Cancel</a>
      </form>

    <?php elseif ($step === 'choose' && $chosen): ?>
      <form method="post" action="?step=preview">
        <?php foreach ($chosen as $c): ?><input type="hidden" name="merge_ids[]" value="<?= (int)$c['id'] ?>"><?php endforeach; ?>
        <div class="row g-3">
          <?php foreach ($chosen as $c): ?>
            <div class="col-md-6 col-lg-4">
              <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                  <div class="form-check mb-2">
                    <input class="form-check-input" type="radio" name="keep_id" id="k_<?= $c['id'] ?>" value="<?= (int)$c['id'] ?>" required>
                    <label class="form-check-label fw-bold" for="k_<?= $c['id'] ?>">Keep this one</label>
                  </div>
                  <h6 class="text-primary"><?= e($c['name']) ?></h6>
                  <div class="small text-muted">
                    GR#: <?= e($c['gr_no']) ?> &middot; Roll: <?= e($c['roll_no']) ?><br>
                    Father: <?= e($c['father_name']) ?><br>
                    Class: <?= e($c['class_title']) ?> (<?= e($c['section_title'] ?? '-') ?>)<br>
                    Status: <?= e($c['status']) ?><br>
                    <span class="badge bg-light text-dark border mt-1"><?= (int)$c['comments_count'] ?> comment(s)</span>
                    <span class="badge bg-light text-dark border mt-1"><?= (int)$c['ratings_count'] ?> Montessori rating(s)</span>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-primary btn-lg mt-4"><i class="bi bi-arrow-right"></i> Continue</button>
        <a href="merge_students.php" class="btn btn-outline-secondary btn-lg mt-4 ms-2">Cancel</a>
      </form>

    <?php elseif ($step === 'list'): ?>
      <?php if ($dupGroups): ?>
        <div class="alert alert-warning shadow-sm"><i class="bi bi-exclamation-triangle"></i> <?= count($dupGroups) ?> possible duplicate name group(s) found and pre-checked below.</div>
      <?php else: ?>
        <div class="alert alert-secondary shadow-sm">No same-name duplicates detected automatically. You can still tick any students below to merge them manually.</div>
      <?php endif; ?>

      <form method="post" action="?step=choose">
        <div class="card shadow-sm border-0">
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover table-bordered align-middle mb-0">
                <thead class="table-light"><tr><th style="width:40px"></th><th>GR#</th><th>Roll</th><th>Name</th><th>Father</th><th>Section</th><th>Status</th></tr></thead>
                <tbody>
                <?php
                  $dupIdSet = [];
                  foreach ($dupGroups as $g) foreach ($g as $id) $dupIdSet[$id] = true;
                ?>
                <?php foreach ($students as $s): $isDup = isset($dupIdSet[$s['id']]); ?>
                  <tr class="<?= $isDup ? 'table-warning' : '' ?>">
                    <td><input type="checkbox" name="selected[]" value="<?= (int)$s['id'] ?>" <?= $isDup ? 'checked' : '' ?>></td>
                    <td><?= e($s['gr_no']) ?></td>
                    <td><?= e($s['roll_no']) ?></td>
                    <td><?= e($s['name']) ?><?php if ($isDup): ?> <span class="badge bg-warning text-dark">possible duplicate</span><?php endif; ?></td>
                    <td><?= e($s['father_name']) ?></td>
                    <td><?= e($s['section_title']) ?></td>
                    <td><?= e($s['status']) ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$students): ?><tr><td colspan="7" class="text-center text-muted py-4">No students found.</td></tr><?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg mt-3"><i class="bi bi-arrow-right"></i> Merge Selected (2 or more)</button>
        <a href="merge_students.php" class="btn btn-outline-secondary btn-lg mt-3 ms-2">Change class / section</a>
      </form>

    <?php else: ?>
      <div class="card shadow-sm border-0">
        <div class="card-body">
          <form method="get" class="row g-3" id="selForm">
            <input type="hidden" name="step" value="list">
            <div class="col-md-5">
              <label class="form-label fw-bold">Class</label>
              <select name="class_id" id="class_id" class="form-select" required>
                <option value="">-- Select Class --</option>
                <?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-5">
              <label class="form-label fw-bold">Section <span class="text-muted small">(optional &mdash; leave blank for the whole class)</span></label>
              <select name="section_id" id="section_id" class="form-select"><option value="">-- All Sections --</option></select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
              <button class="btn btn-primary w-100"><i class="bi bi-search"></i> List Students</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>
  </div>
</main>

<?php include '../includes/footer.php'; ?>
<script>
$('#class_id').on('change', function () {
  var cid = $(this).val();
  var $sec = $('#section_id').html('<option value="">-- All Sections --</option>');
  if (!cid) return;
  $.get('../ajax_get_sections.php', { class_id: cid }, function (resp) {
    (resp.data || []).forEach(function (s) { $sec.append('<option value="' + s.id + '">' + s.title + '</option>'); });
  }, 'json');
});
</script>
