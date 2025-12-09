<?php
require_once __DIR__ . '/helpers.php';
header('Content-Type: application/json');
require_login();
$user = current_user();
if(!in_array($user['role'], ['admin','superadmin'])) { echo json_encode(['success'=>false,'message'=>'Access denied']); exit; }
$conn = db_connect();
$q = "SELECT st.id, st.roll_no, st.name, st.gender, c.title as class_title, s.title as section_title
      FROM students st
      LEFT JOIN classes c ON st.class_id=c.id
      LEFT JOIN sections s ON st.section_id=s.id
      ORDER BY st.id DESC";
$res = mysqli_query($conn, $q);
$data = [];
while($r = mysqli_fetch_assoc($res)) $data[] = $r;
echo json_encode(['success'=>true,'data'=>$data]);
