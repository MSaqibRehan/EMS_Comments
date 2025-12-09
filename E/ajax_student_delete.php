<?php
require_once __DIR__ . '/helpers.php';
header('Content-Type: application/json');
require_login();
$user = current_user();
if(!in_array($user['role'], ['admin','superadmin'])) { echo json_encode(['success'=>false,'message'=>'Access denied']); exit; }
$conn = db_connect();
$id = intval($_POST['id'] ?? 0);
if(!$id){ echo json_encode(['success'=>false,'message'=>'Missing id']); exit; }
$ok = mysqli_query($conn, "DELETE FROM students WHERE id=$id");
echo json_encode(['success'=>$ok, 'message'=> $ok ? 'Deleted' : mysqli_error($conn)]);
