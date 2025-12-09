<?php
require_once __DIR__ . '/helpers.php';
header('Content-Type: application/json');
if(!is_logged_in()) { echo json_encode(['success'=>false,'message'=>'Not logged in']); exit; }
$user = current_user();
if($user['role']!=='teacher'){ echo json_encode(['success'=>false,'message'=>'Only teachers']); exit; }
$month_entry = intval($_POST['month_entry'] ?? 0);
$class_id = intval($_POST['class_id'] ?? 0);
$section_id = $_POST['section_id'] ?? null;
$subject_id = intval($_POST['subject_id'] ?? 0);
$student_id = intval($_POST['student_id'] ?? 0);
$comment = trim($_POST['comment'] ?? '');
if(!$month_entry || !$class_id || !$subject_id || !$student_id){ echo json_encode(['success'=>false,'message'=>'missing data']); exit; }
$conn = db_connect();
$sec_cond = ($section_id === '' || $section_id === null) ? "section_id IS NULL" : "section_id = ".intval($section_id);
$check_q = "SELECT id FROM comments WHERE month_entry_id=$month_entry AND class_id=$class_id AND $sec_cond AND subject_id=$subject_id AND student_id=$student_id LIMIT 1";
$res = mysqli_query($conn, $check_q);
$now = date('Y-m-d H:i:s');
$comment_esc = mysqli_real_escape_string($conn, $comment);
if(mysqli_num_rows($res)>0){
    $row = mysqli_fetch_assoc($res);
    $id = intval($row['id']);
    $upd = "UPDATE comments SET comment='$comment_esc', teacher_id=".$user['id'].", updated_at='$now' WHERE id=$id";
    $ok = mysqli_query($conn, $upd);
    if($ok) echo json_encode(['success'=>true,'message'=>'updated']);
    else echo json_encode(['success'=>false,'message'=>'DB update error']);
} else {
    $sec_val = ($section_id === '' || $section_id === null) ? 'NULL' : intval($section_id);
    $ins = "INSERT INTO comments (month_entry_id,class_id,section_id,subject_id,teacher_id,student_id,comment,created_at) VALUES ($month_entry,$class_id,".($sec_val==='NULL'?'NULL':$sec_val).",$subject_id,".$user['id'].",$student_id,'$comment_esc','$now')";
    $ok = mysqli_query($conn, $ins);
    if($ok) echo json_encode(['success'=>true,'message'=>'inserted']);
    else echo json_encode(['success'=>false,'message'=>'DB insert error: '.mysqli_error($conn)]);
}
