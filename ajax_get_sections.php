<?php
require_once __DIR__ . '/helpers.php';
header('Content-Type: application/json');
if(!is_logged_in()) { echo json_encode(['success'=>false,'message'=>'Not logged in']); exit; }
$class_id = intval($_GET['class_id'] ?? 0);
$conn = db_connect();
$user = current_user();
if (!empty($_GET['managed']) && !is_admin_user($user)) {
    // student-management screens: a class teacher only gets the sections he/she is class teacher of
    $uid = (int)$user['id'];
    $stmt = mysqli_prepare($conn, "SELECT s.id, s.title FROM sections s JOIN class_teachers ct ON ct.section_id = s.id
                                   WHERE s.class_id = ? AND ct.teacher_id = ? ORDER BY s.title");
    mysqli_stmt_bind_param($stmt, "ii", $class_id, $uid);
} else {
    $stmt = mysqli_prepare($conn, "SELECT id, title FROM sections WHERE class_id = ? ORDER BY title");
    mysqli_stmt_bind_param($stmt, "i", $class_id);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$data = [];
while($r = mysqli_fetch_assoc($res)) $data[] = $r;
echo json_encode(['success'=>true, 'data'=>$data]);
