<?php
require_once __DIR__ . '/helpers.php';

// 1. FORCE PHP TO PAKISTAN TIME
date_default_timezone_set('Asia/Karachi');

header('Content-Type: application/json');

if(!is_logged_in()) { 
    echo json_encode(['success'=>false, 'message'=>'Not logged in']); 
    exit; 
}

$user = current_user();
// if($user['role'] !== 'teacher'){ 
//     echo json_encode(['success'=>false, 'message'=>'Only teachers']); 
//     exit; 
// }

// Data Sanitization
$month_entry = intval($_POST['month_entry'] ?? 0);
$class_id    = intval($_POST['class_id'] ?? 0);
$section_id  = $_POST['section_id'] ?? null;
$subject_id  = intval($_POST['subject_id'] ?? 0);
$student_id  = intval($_POST['student_id'] ?? 0);
$comment     = trim($_POST['comment'] ?? '');

if(!$month_entry || !$class_id || !$subject_id || !$student_id){ 
    echo json_encode(['success'=>false, 'message'=>'missing data']); 
    exit; 
}

$conn = db_connect();

// 2. FORCE MYSQL DATABASE TO PAKISTAN TIME (+5 GMT)
// This is critical for TIMESTAMP columns to store the correct value
mysqli_query($conn, "SET time_zone = '+05:00'");

// Prepare variables
$current_user_id = intval($user['id']);
$now = date('Y-m-d H:i:s'); // This will now generate the correct PKT time (e.g., 17:42)
$comment_esc = mysqli_real_escape_string($conn, $comment);

// Logic to handle Section ID (NULL vs Integer)
$sec_cond = ($section_id === '' || $section_id === null) ? "section_id IS NULL" : "section_id = ".intval($section_id);

// Check if record exists
$check_q = "SELECT id FROM comments WHERE month_entry_id=$month_entry AND class_id=$class_id AND $sec_cond AND subject_id=$subject_id AND student_id=$student_id LIMIT 1";
$res = mysqli_query($conn, $check_q);

if(mysqli_num_rows($res) > 0){
    // ---------------------------------------------------------
    // CASE 1: UPDATE (Record Exists)
    // ---------------------------------------------------------
    // Update ONLY updated_by/at. Leave created_by/at alone.
    
    $row = mysqli_fetch_assoc($res);
    $id = intval($row['id']);
    
    $upd = "UPDATE comments SET 
            comment = '$comment_esc', 
            teacher_id = $current_user_id, 
            updated_by = $current_user_id, 
            updated_at = '$now' 
            WHERE id = $id";
            
    $ok = mysqli_query($conn, $upd);
    
    if($ok) echo json_encode(['success'=>true, 'message'=>'updated']);
    else echo json_encode(['success'=>false, 'message'=>'DB update error']);

} else {
    // ---------------------------------------------------------
    // CASE 2: INSERT (New Record)
    // ---------------------------------------------------------
    // Insert created_by/at AND updated_by/at
    
    $sec_val = ($section_id === '' || $section_id === null) ? 'NULL' : intval($section_id);
    
    $ins = "INSERT INTO comments (
                month_entry_id, 
                class_id, 
                section_id, 
                subject_id, 
                teacher_id, 
                student_id, 
                comment, 
                created_by, 
                created_at, 
                updated_by, 
                updated_at
            ) VALUES (
                $month_entry, 
                $class_id, 
                $sec_val, 
                $subject_id, 
                $current_user_id, 
                $student_id, 
                '$comment_esc', 
                $current_user_id, 
                '$now', 
                $current_user_id, 
                '$now'
            )";
            
    $ok = mysqli_query($conn, $ins);
    
    if($ok) echo json_encode(['success'=>true, 'message'=>'inserted']);
    else echo json_encode(['success'=>false, 'message'=>'DB insert error: '.mysqli_error($conn)]);
}
?>