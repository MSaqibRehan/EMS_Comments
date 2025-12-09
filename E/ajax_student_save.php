<?php
require_once __DIR__ . '/helpers.php';
header('Content-Type: application/json');
require_login();
$user = current_user();
if(!in_array($user['role'], ['admin','superadmin'])) { echo json_encode(['success'=>false,'message'=>'Access denied']); exit; }
$conn = db_connect();
$id = intval($_POST['id'] ?? 0);
$roll = mysqli_real_escape_string($conn, $_POST['roll_no'] ?? '');
$name = mysqli_real_escape_string($conn, $_POST['name'] ?? '');
$class_id = intval($_POST['class_id'] ?? 0);
$section_id = $_POST['section_id'] ? intval($_POST['section_id']) : 'NULL';
$gender = $_POST['gender'] ? mysqli_real_escape_string($conn, $_POST['gender']) : '';

if(!$name || !$class_id){ echo json_encode(['success'=>false,'message'=>'Missing required fields']); exit; }

if($id>0){
    $q = "UPDATE students SET roll_no='$roll', name='$name', class_id=$class_id, section_id=" . ($section_id==='NULL'?'NULL':$section_id) . ", gender='".mysqli_real_escape_string($conn,$gender)."' WHERE id=$id";
    $ok = mysqli_query($conn, $q);
    echo json_encode(['success'=>$ok, 'message'=> $ok ? 'Updated' : mysqli_error($conn)]);
} else {
    $q = "INSERT INTO students (roll_no,name,class_id,section_id,gender) VALUES ('$roll','$name',$class_id," . ($section_id==='NULL'?'NULL':$section_id) . ",'".mysqli_real_escape_string($conn,$gender)."')";
    $ok = mysqli_query($conn, $q);
    echo json_encode(['success'=>$ok, 'message'=> $ok ? 'Created' : mysqli_error($conn)]);
}
