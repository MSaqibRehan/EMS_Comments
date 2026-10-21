<?php
/**
 * ajax_mont_save.php
 * ONE save for the whole form: every student x trait of the selected
 * month / class / section / subject. Inserts new ratings, updates changed ones.
 *
 * Expects a JSON body:
 * { month_id, class_id, section_id, subject_id,
 *   ratings: { "<student_id>": { "<trait_id>": 1..4, ... }, ... } }
 */
require_once __DIR__ . '/mont_helpers.php';
date_default_timezone_set('Asia/Karachi');

if (!is_logged_in()) mont_json(['success' => false, 'message' => 'Not logged in']);
$user = current_user();

/* JSON only: a cross-site <form> post cannot send this content type */
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === false) {
    mont_json(['success' => false, 'message' => 'Bad request']);
}
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) mont_json(['success' => false, 'message' => 'Bad request']);

$month_id   = intval($in['month_id']   ?? 0);
$class_id   = intval($in['class_id']   ?? 0);
$section_id = intval($in['section_id'] ?? 0);
$subject_id = intval($in['subject_id'] ?? 0);
$ratings    = $in['ratings'] ?? null;

if (!$month_id || !$class_id || !$section_id || !$subject_id || !is_array($ratings)) {
    mont_json(['success' => false, 'message' => 'Missing data.']);
}

$conn = db_connect();
mysqli_query($conn, "SET time_zone = '+05:00'");

/* ---- permission + context checks (never trust the browser) ---- */
if (!mont_can_access_section($conn, $user, $section_id, $class_id)) {
    mont_json(['success' => false, 'message' => 'This is not a valid Montessori class and section.']);
}
if (!mont_rows($conn, "SELECT id FROM mont_months WHERE id = ? AND is_active = 'Y'", 'i', [$month_id])) {
    mont_json(['success' => false, 'message' => 'This month is not active, so it cannot be edited.']);
}
$subject_ok = false;
foreach (mont_subjects_for_class($conn, $class_id) as $s) if ((int)$s['id'] === $subject_id) $subject_ok = true;
if (!$subject_ok) mont_json(['success' => false, 'message' => 'Subject does not belong to this class.']);

$valid_traits = [];
foreach (mont_traits_for($conn, $class_id, $subject_id) as $t) $valid_traits[(int)$t['id']] = true;

$valid_students = [];
foreach (mont_students($conn, $class_id, $section_id) as $st) $valid_students[(int)$st['id']] = true;

/* ---- write ---- */
$uid = (int)$user['id'];
$now = date('Y-m-d H:i:s');

$sql = "INSERT INTO mont_ratings
            (month_id, class_id, section_id, student_id, subject_id, trait_id, rating,
             teacher_id, created_by, created_at, updated_by, updated_at)
        VALUES (?,?,?,?,?,?,?, ?,?,?, ?,?)
        ON DUPLICATE KEY UPDATE
            updated_by = IF(rating <> VALUES(rating), VALUES(updated_by), updated_by),
            updated_at = IF(rating <> VALUES(rating), VALUES(updated_at), updated_at),
            teacher_id = IF(rating <> VALUES(rating), VALUES(teacher_id), teacher_id),
            class_id   = VALUES(class_id),
            section_id = VALUES(section_id),
            rating     = VALUES(rating)";
$stmt = mysqli_prepare($conn, $sql);

$students_saved = 0;
$rows_written   = 0;

mysqli_begin_transaction($conn);
try {
    foreach ($ratings as $student_id => $traitMap) {
        $student_id = intval($student_id);
        if (!isset($valid_students[$student_id]) || !is_array($traitMap)) continue;
        $any = false;
        foreach ($traitMap as $trait_id => $rating) {
            $trait_id = intval($trait_id);
            $rating   = intval($rating);
            if (!isset($valid_traits[$trait_id]) || $rating < 1 || $rating > 4) continue;

            mysqli_stmt_bind_param($stmt, 'iiiiiiiiisis',
                $month_id, $class_id, $section_id, $student_id, $subject_id, $trait_id, $rating,
                $uid, $uid, $now, $uid, $now);
            if (!mysqli_stmt_execute($stmt)) throw new Exception(mysqli_stmt_error($stmt));
            $rows_written++;
            $any = true;
        }
        if ($any) $students_saved++;
    }
    mysqli_commit($conn);
} catch (Throwable $e) {
    mysqli_rollback($conn);
    mont_json(['success' => false, 'message' => 'Database error, nothing was saved. Please try again.']);
}

mont_json([
    'success'        => true,
    'message'        => 'Saved',
    'students_saved' => $students_saved,
    'ratings_saved'  => $rows_written,
]);
