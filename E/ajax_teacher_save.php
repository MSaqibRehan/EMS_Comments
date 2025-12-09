<?php
require_once __DIR__ . '/helpers.php';
header('Content-Type: application/json');
require_login();
$user = current_user();
if($user['role']!=='superadmin') { echo json_encode(['success'=>false,'message'=>'Access denied']); exit; }
$conn = db_connect();
$id = intval($_POST['id'] ?? 0);
$name = mysqli_real_escape_string($conn, $_POST['name'] ?? '');
$email = mysqli_real_escape_string($conn, $_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if(!$name || !$email){ echo json_encode(['success'=>false,'message'=>'Missing fields']); exit; }

if($id>0){
    $q = "UPDATE users SET name='$name', email='$email' WHERE id=$id AND role='teacher'";
    $ok = mysqli_query($conn, $q);
    if($ok && !empty($password)){
        $ph = password_hash($password, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE users SET password='".mysqli_real_escape_string($conn,$ph)."' WHERE id=$id");
    }
    echo json_encode(['success'=>$ok, 'message'=> $ok ? 'Updated' : mysqli_error($conn)]);
} else {
    // create
    $ph = password_hash($password ?: 'teacher123', PASSWORD_DEFAULT);
    $q = "INSERT INTO users (name,email,password,role) VALUES ('$name','$email','".mysqli_real_escape_string($conn,$ph)."','teacher')";
    $ok = mysqli_query($conn, $q);
    echo json_encode(['success'=>$ok, 'message'=> $ok ? 'Created' : mysqli_error($conn)]);
}
