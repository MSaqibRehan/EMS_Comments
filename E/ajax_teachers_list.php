<?php
require_once __DIR__ . '/helpers.php';
header('Content-Type: application/json');
require_login();
$user = current_user();
if($user['role']!=='superadmin') { echo json_encode(['success'=>false,'message'=>'Access denied']); exit; }
$conn = db_connect();
$res = mysqli_query($conn, "SELECT id,name,email,created_at FROM users WHERE role='teacher' ORDER BY id DESC");
$data = [];
while($r = mysqli_fetch_assoc($res)) $data[] = $r;
echo json_encode(['success'=>true,'data'=>$data]);
