<?php
require_once __DIR__ . '/helpers.php';
header('Content-Type: application/json');
if(!is_logged_in()) { echo json_encode(['success'=>false,'message'=>'Not logged in']); exit; }
$class_id = intval($_GET['class_id'] ?? 0);
$conn = db_connect();
$stmt = mysqli_prepare($conn, "SELECT id, title FROM sections WHERE class_id = ? ORDER BY title");
mysqli_stmt_bind_param($stmt, "i", $class_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$data = [];
while($r = mysqli_fetch_assoc($res)) $data[] = $r;
echo json_encode(['success'=>true, 'data'=>$data]);
