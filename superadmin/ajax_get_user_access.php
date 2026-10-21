<?php
require_once __DIR__ . '/../helpers.php';
$conn = db_connect();

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$sections = [];

if ($user_id > 0) {
    $res = mysqli_query($conn, "SELECT section_id FROM user_section_access WHERE user_id = $user_id");
    while ($row = mysqli_fetch_assoc($res)) {
        $sections[] = $row['section_id'];
    }
}

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'section_ids' => $sections
]);