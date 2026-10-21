<?php
require_once __DIR__ . '/helpers.php';
header('Content-Type: application/json');
if(!is_logged_in()) { echo json_encode(['success'=>false,'message'=>'Not logged in']); exit; }
$user = current_user();

$month_entry = intval($_POST['month_entry'] ?? 0);
$class_id = intval($_POST['class_id'] ?? 0);
$section_id = $_POST['section_id'] ?? null;
$subject_id = intval($_POST['subject_id'] ?? 0);
if(!$month_entry || !$class_id || !$subject_id){ echo json_encode(['success'=>false,'message'=>'missing data']); exit; }
$conn = db_connect();
$sec_where = '';
if($section_id !== '' && $section_id !== null){
    $sec = intval($section_id);
    $sec_where = " AND s.section_id = $sec ";
}
// $q = "SELECT s.id, s.roll_no, s.name, s.father_name, s.class_id, s.section_id,
//     (SELECT comment FROM comments c WHERE c.month_entry_id=$month_entry AND c.student_id=s.id AND c.subject_id=$subject_id LIMIT 1) as comment
//     FROM students s
//     WHERE s.class_id = $class_id $sec_where
//     ORDER BY CAST(s.roll_no AS UNSIGNED) ASC";
$q = "SELECT s.id, s.roll_no, s.name, s.father_name, s.class_id, s.section_id,
    (SELECT comment FROM comments c WHERE c.month_entry_id=$month_entry AND c.student_id=s.id AND c.subject_id=$subject_id LIMIT 1) as comment
    FROM students s
    WHERE s.class_id = $class_id AND s.passout_year IS NULL $sec_where
    ORDER BY CAST(s.roll_no AS UNSIGNED) ASC";
$res = mysqli_query($conn, $q);
$data = [];
while($r = mysqli_fetch_assoc($res)) $data[] = $r;
echo json_encode(['success'=>true,'data'=>$data]);
