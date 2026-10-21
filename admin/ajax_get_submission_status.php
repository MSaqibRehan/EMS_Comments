<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$conn = db_connect();

$mid = intval($_GET['month_id'] ?? 0);
$sid = intval($_GET['section_id'] ?? 0);

if (!$mid || !$sid) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

// 1. Get total students and class info
$total_students_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM students WHERE section_id = $sid");
$total_students = mysqli_fetch_assoc($total_students_res)['total'];

$info_res = mysqli_query($conn, "SELECT c.title as class_name, s.title as sec_name FROM sections s JOIN classes c ON s.class_id = c.id WHERE s.id = $sid");
$info = mysqli_fetch_assoc($info_res);
$class_title = $info['class_name'] ?? '';

// 2. Define Allowed Subjects (Matching your Bulk Report logic)
$class_key = strtolower($class_title);
$allowed = [];
if (str_contains($class_key, 'class 9') || str_contains($class_key, 'class 10')) $allowed = ['islam', 'urdu', 'pakistan', 'math', 'english', 'computer', 'bio', 'physics', 'chemistry'];
elseif (str_contains($class_key, 'kg') || str_contains($class_key, 'nursery')) $allowed = ['english', 'urdu', 'math', 'information', 'islam'];
elseif (str_contains($class_key, 'class 1') || str_contains($class_key, 'class 2')) $allowed = ['islam', 'urdu', 'social', 'science', 'math', 'english'];
elseif (str_contains($class_key, 'class 3') || str_contains($class_key, 'class 4')) $allowed = ['islam', 'urdu', 'social', 'science', 'math', 'english', 'sindhi'];
elseif (str_contains($class_key, 'class 5') || str_contains($class_key, 'class 6') || str_contains($class_key, 'class 7')) $allowed = ['islam', 'urdu', 'social', 'science', 'math', 'english', 'sindhi', 'computer'];
elseif (str_contains($class_key, 'class 8')) $allowed = ['islam', 'urdu', 'social', 'math', 'english', 'sindhi', 'computer', 'bio', 'physics', 'chemistry'];

// 3. Fetch entries and filter subjects
$query = "SELECT 
            sub.id as subject_id,
            sub.title as subject_name,
            u.name as teacher_name,
            COUNT(DISTINCT c.student_id) as entry_count
          FROM subjects sub
          LEFT JOIN comments c ON c.subject_id = sub.id 
            AND c.month_entry_id = $mid 
            AND c.student_id IN (SELECT id FROM students WHERE section_id = $sid)
          LEFT JOIN users u ON c.teacher_id = u.id
          GROUP BY sub.id ORDER BY sub.title ASC";

$res = mysqli_query($conn, $query);
$data = [];
while ($row = mysqli_fetch_assoc($res)) {
    $stitle = strtolower($row['subject_name']);
    // Only add to data if the subject is allowed for this class level
    if (empty($allowed) || array_filter($allowed, fn($kw) => str_contains($stitle, $kw))) {
        $data[] = $row;
    }
}

echo json_encode([
    'success' => true, 
    'data' => $data, 
    'total' => $total_students, 
    'header' => $class_title . " (" . $info['sec_name'] . ")"
]);