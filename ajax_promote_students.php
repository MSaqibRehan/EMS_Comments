<?php
require_once __DIR__ . '/helpers.php';
header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user = current_user();

// Only admin and superadmin can perform promotions
if (!in_array($user['role'], ['admin', 'superadmin'])) {
    echo json_encode(['success' => false, 'message' => 'Access denied. Only admins can promote students.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$student_ids  = $input['student_ids']  ?? [];
$to_class_id  = intval($input['to_class_id']  ?? 0);
$to_section_id = intval($input['to_section_id'] ?? 0);
$is_passout   = !empty($input['is_passout']) ? 1 : 0;
$passout_year = trim($input['passout_year'] ?? '');

if (empty($student_ids) || !is_array($student_ids)) {
    echo json_encode(['success' => false, 'message' => 'No students selected.']);
    exit;
}

if (!$is_passout && !$to_class_id) {
    echo json_encode(['success' => false, 'message' => 'Please select a destination class.']);
    exit;
}

if ($is_passout && empty($passout_year)) {
    echo json_encode(['success' => false, 'message' => 'Passout academic year is required.']);
    exit;
}

$conn       = db_connect();
$promoted_by = intval($user['id']);
$promoted   = 0;
$errors     = [];

foreach ($student_ids as $raw_id) {
    $student_id = intval($raw_id);
    if ($student_id <= 0) continue;

    // Fetch current class/section
    $stu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT class_id, section_id FROM students WHERE id = $student_id AND status = 'active' LIMIT 1"));
    if (!$stu) {
        $errors[] = "Student #$student_id not found or already promoted.";
        continue;
    }

    $from_class_id   = intval($stu['class_id']);
    $from_section_id = $stu['section_id'] ? intval($stu['section_id']) : 'NULL';

    if ($is_passout) {
        // Mark as passout
        $year_esc = mysqli_real_escape_string($conn, $passout_year);
        mysqli_query($conn, "UPDATE students SET status='passout', passout_year='$year_esc', class_id=$from_class_id WHERE id=$student_id");

        $ins_to_class   = 'NULL';
        $ins_to_section = 'NULL';
        $ins_year       = "'$year_esc'";
    } else {
        // Regular promotion — update class/section
        $sec_val = $to_section_id ? $to_section_id : 'NULL';
        mysqli_query($conn, "UPDATE students SET class_id=$to_class_id, section_id=$sec_val WHERE id=$student_id");

        $ins_to_class   = $to_class_id;
        $ins_to_section = $to_section_id ?: 'NULL';
        $ins_year       = 'NULL';
    }

    // Log the promotion
    mysqli_query($conn, "INSERT INTO student_promotions
        (student_id, from_class_id, from_section_id, to_class_id, to_section_id, is_passout, passout_year, promoted_by)
        VALUES ($student_id, $from_class_id, $from_section_id, $ins_to_class, $ins_to_section, $is_passout, $ins_year, $promoted_by)");

    if (mysqli_affected_rows($conn) >= 0) {
        $promoted++;
    }
}

if ($promoted > 0) {
    echo json_encode([
        'success'  => true,
        'message'  => "$promoted student(s) processed successfully." . (count($errors) ? ' Errors: ' . implode(', ', $errors) : ''),
        'promoted' => $promoted,
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'No students were promoted. ' . implode(', ', $errors)]);
}
