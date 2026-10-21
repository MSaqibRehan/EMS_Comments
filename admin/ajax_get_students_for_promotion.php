<?php
require_once __DIR__ . '/helpers.php';
header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user = current_user();

// Only admin and superadmin can access this
if (!in_array($user['role'], ['admin', 'superadmin'])) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$class_id   = intval($_GET['class_id']   ?? 0);
$section_id = intval($_GET['section_id'] ?? 0);

if (!$class_id) {
    echo json_encode(['success' => false, 'message' => 'class_id required']);
    exit;
}

$conn = db_connect();

$sec_where = $section_id ? "AND s.section_id = $section_id" : '';

$sql = "SELECT s.id, s.gr_no, s.roll_no, s.name, s.father_name, s.gender,
               c.title  AS class_title,
               sec.title AS section_title
        FROM students s
        LEFT JOIN classes c   ON c.id   = s.class_id
        LEFT JOIN sections sec ON sec.id = s.section_id
        WHERE s.class_id = $class_id
          AND s.status = 'active'
          $sec_where
        ORDER BY CAST(s.roll_no AS UNSIGNED) ASC, s.name ASC";

$res  = mysqli_query($conn, $sql);
$data = [];
while ($r = mysqli_fetch_assoc($res)) {
    $data[] = $r;
}

echo json_encode(['success' => true, 'data' => $data]);
