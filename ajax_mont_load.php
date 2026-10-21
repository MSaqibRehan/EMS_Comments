<?php
/**
 * ajax_mont_load.php
 * Returns everything the Montessori entry form needs for one
 * month + class + section + subject: the traits, the students and any
 * ratings that are already saved (so the form can be UPDATED).
 */
require_once __DIR__ . '/mont_helpers.php';

if (!is_logged_in()) mont_json(['success' => false, 'message' => 'Not logged in']);
$user = current_user();
$conn = db_connect();

$month_id   = intval($_POST['month_id']   ?? 0);
$class_id   = intval($_POST['class_id']   ?? 0);
$section_id = intval($_POST['section_id'] ?? 0);
$subject_id = intval($_POST['subject_id'] ?? 0);

if (!$month_id || !$class_id || !$section_id || !$subject_id) {
    mont_json(['success' => false, 'message' => 'Please select month, class, section and subject.']);
}
if (!mont_can_access_section($conn, $user, $section_id, $class_id)) {
    mont_json(['success' => false, 'message' => 'This is not a valid Montessori class and section.']);
}
$month = mont_rows($conn, "SELECT id, title, year, month FROM mont_months WHERE id = ? AND is_active = 'Y'", 'i', [$month_id]);
if (!$month) mont_json(['success' => false, 'message' => 'This month is not active.']);

$subject = null;
foreach (mont_subjects_for_class($conn, $class_id) as $s) {
    if ((int)$s['id'] === $subject_id) { $subject = $s; break; }
}
if (!$subject) mont_json(['success' => false, 'message' => 'This subject does not belong to the selected class.']);

$traits   = mont_traits_for($conn, $class_id, $subject_id);
$students = mont_students($conn, $class_id, $section_id);

/* existing ratings for these traits in this month */
$saved = [];   // [student_id][trait_id] = rating
if ($traits && $students) {
    $rows = mont_rows($conn,
        "SELECT r.student_id, r.trait_id, r.rating
         FROM mont_ratings r
         WHERE r.month_id = ? AND r.subject_id = ?
           AND r.student_id IN (SELECT id FROM students WHERE class_id = ? AND section_id = ? AND status = 'active')",
        'iiii', [$month_id, $subject_id, $class_id, $section_id]);
    foreach ($rows as $r) $saved[(int)$r['student_id']][(int)$r['trait_id']] = (int)$r['rating'];
}

$out = [];
foreach ($students as $st) {
    $sid = (int)$st['id'];
    $out[] = [
        'id'          => $sid,
        'roll_no'     => $st['roll_no'],
        'name'        => $st['name'],
        'father_name' => $st['father_name'],
        'ratings'     => isset($saved[$sid]) ? (object)$saved[$sid] : (object)[],
    ];
}

$scale = MONT_SCALES[$subject['scale']];
mont_json([
    'success'  => true,
    'subject'  => ['id' => (int)$subject['id'], 'title' => $subject['title'], 'scale' => $subject['scale']],
    'scale'    => $scale,
    'scale_en' => $subject['scale'] === 'urdu' ? MONT_URDU_SCALE_EN : null,
    'traits'   => array_map(fn($t) => ['id' => (int)$t['id'], 'label' => $t['label']], $traits),
    'students' => $out,
]);
