<?php
/**
 * mont_helpers.php
 * Shared helpers for the Montessori feedback module (Pre-Nursery, Nursery, K.G).
 * Include AFTER helpers.php:   require_once __DIR__ . '/mont_helpers.php';
 */
require_once __DIR__ . '/helpers.php';

/* ---------------------------------------------------------------------------
 * Rating scales. Value stored in DB: 4 (best) .. 1 (needs improvement).
 * Column order on form and PDF is always 4,3,2,1 (left to right), as in the
 * Word templates.
 * ------------------------------------------------------------------------- */
const MONT_SCALES = [
    'academic' => [4 => 'Very Good',      3 => 'Good',   2 => 'Average',       1 => 'Needs Improvement'],
    'habits'   => [4 => 'Does this well', 3 => 'Good',   2 => 'Average',       1 => 'Needs to Improve'],
    'urdu'     => [4 => 'بہترین',          3 => 'شاباش', 2 => 'اچھی کوشش ہے',  1 => 'اشد محنت اور بھرپور توجہ کی ضرورت ہے'],
];
/* English hint shown next to the Urdu headings on the entry form */
const MONT_URDU_SCALE_EN = [4 => 'Very Good', 3 => 'Good', 2 => 'Average', 1 => 'Needs Improvement'];

function mont_is_admin($user): bool {
    return in_array($user['role'] ?? '', ['admin', 'superadmin'], true);
}

/** Prepared SELECT helper -> array of assoc rows. */
function mont_rows(mysqli $conn, string $sql, string $types = '', array $params = []): array {
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return [];
    if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = [];
    if ($res) while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
    mysqli_stmt_close($stmt);
    return $rows;
}

function mont_json(array $payload): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Class ids that belong to the Montessori section (= classes that have mont subjects). */
function mont_class_ids(mysqli $conn): array {
    $ids = [];
    foreach (mont_rows($conn, "SELECT DISTINCT class_id FROM mont_class_subjects") as $r) $ids[] = (int)$r['class_id'];
    return $ids;
}

/** All Montessori sections (with class info). Every logged-in user (teacher or admin) may use all of them. */
function mont_sections_for_user(mysqli $conn, array $user): array {
    return mont_rows($conn,
        "SELECT sec.id AS section_id, sec.title AS section_title, c.id AS class_id, c.title AS class_title
         FROM sections sec
         JOIN classes c ON c.id = sec.class_id
         WHERE sec.class_id IN (SELECT DISTINCT class_id FROM mont_class_subjects)
         ORDER BY c.id, sec.title");
}

/** Is this a valid Montessori section (of the given class)? Any logged-in user may enter / view it. */
function mont_can_access_section(mysqli $conn, array $user, int $section_id, ?int $class_id = null): bool {
    foreach (mont_sections_for_user($conn, $user) as $s) {
        if ((int)$s['section_id'] === $section_id && ($class_id === null || (int)$s['class_id'] === $class_id)) return true;
    }
    return false;
}

/** Subjects of a class in display order. */
function mont_subjects_for_class(mysqli $conn, int $class_id): array {
    return mont_rows($conn,
        "SELECT s.id, s.code, s.title, s.scale
         FROM mont_class_subjects cs JOIN mont_subjects s ON s.id = cs.subject_id
         WHERE cs.class_id = ? ORDER BY cs.sort_order, s.id", 'i', [$class_id]);
}

/** Traits ("Areas") of one subject in one class. */
function mont_traits_for(mysqli $conn, int $class_id, int $subject_id): array {
    return mont_rows($conn,
        "SELECT id, label, sort_order FROM mont_traits
         WHERE class_id = ? AND subject_id = ? AND is_active = 1 ORDER BY sort_order, id",
        'ii', [$class_id, $subject_id]);
}

function mont_active_months(mysqli $conn): array {
    return mont_rows($conn, "SELECT id, year, month, title FROM mont_months WHERE is_active = 'Y' ORDER BY year DESC, month DESC, id DESC");
}
function mont_all_months(mysqli $conn): array {
    return mont_rows($conn, "SELECT id, year, month, title, is_active FROM mont_months ORDER BY year DESC, month DESC, id DESC");
}

/** Current, active students of one section. */
function mont_students(mysqli $conn, int $class_id, int $section_id): array {
    return mont_rows($conn,
        "SELECT id, roll_no, name, father_name FROM students
         WHERE class_id = ? AND section_id = ? AND status = 'active'
         ORDER BY CAST(roll_no AS UNSIGNED), name", 'ii', [$class_id, $section_id]);
}

function mont_month_title(array $m): string {
    return $m['title'] !== '' && $m['title'] !== null ? $m['title'] : ($m['year'] . '-' . $m['month']);
}

/* ---------------------------------------------------------------------------
 * Reports
 * ------------------------------------------------------------------------- */

/**
 * Students that belong on a report: the current active students of the class/section
 * PLUS anyone who was rated there in that month (so old months still print correctly
 * after students have been promoted). section_id = null -> every section of the class.
 * $allowed_sections limits the result to sections the user may see (null = no limit).
 */
function mont_report_students(mysqli $conn, int $month_id, int $class_id, ?int $section_id = null,
                              ?int $student_id = null, ?array $allowed_sections = null): array {
    $map = [];                                            // student_id => section_id

    $sql = "SELECT id, section_id FROM students WHERE class_id = ? AND status = 'active'";
    $types = 'i'; $par = [$class_id];
    if ($section_id) { $sql .= " AND section_id = ?"; $types .= 'i'; $par[] = $section_id; }
    foreach (mont_rows($conn, $sql, $types, $par) as $r) $map[(int)$r['id']] = $r['section_id'] === null ? null : (int)$r['section_id'];

    $sql = "SELECT DISTINCT student_id, section_id FROM mont_ratings WHERE month_id = ? AND class_id = ?";
    $types = 'ii'; $par = [$month_id, $class_id];
    if ($section_id) { $sql .= " AND section_id = ?"; $types .= 'i'; $par[] = $section_id; }
    foreach (mont_rows($conn, $sql, $types, $par) as $r) $map[(int)$r['student_id']] = (int)$r['section_id'];   // where they were rated wins

    if ($student_id !== null) $map = isset($map[$student_id]) ? [$student_id => $map[$student_id]] : [];
    if ($allowed_sections !== null) $map = array_filter($map, fn($sec) => $sec !== null && in_array($sec, $allowed_sections, true));
    if (!$map) return [];

    $ids = implode(',', array_map('intval', array_keys($map)));
    $secTitle = [];
    foreach (mont_rows($conn, "SELECT id, title FROM sections WHERE class_id = ?", 'i', [$class_id]) as $s) $secTitle[(int)$s['id']] = $s['title'];

    $students = mont_rows($conn, "SELECT id, roll_no, name, father_name FROM students WHERE id IN ($ids)");
    foreach ($students as &$st) {
        $st['section_id']    = $map[(int)$st['id']];
        $st['section_title'] = $st['section_id'] !== null ? ($secTitle[$st['section_id']] ?? '') : '';
    }
    unset($st);
    usort($students, function ($a, $b) {
        return [$a['section_title'], (int)$a['roll_no'], $a['name']] <=> [$b['section_title'], (int)$b['roll_no'], $b['name']];
    });
    return $students;
}

/** [student_id][trait_id] => rating (1..4) for one month. */
function mont_report_ratings(mysqli $conn, int $month_id, array $student_ids): array {
    if (!$student_ids) return [];
    $ids = implode(',', array_map('intval', $student_ids));
    $out = [];
    foreach (mont_rows($conn, "SELECT student_id, trait_id, rating FROM mont_ratings WHERE month_id = ? AND student_id IN ($ids)", 'i', [$month_id]) as $r) {
        $out[(int)$r['student_id']][(int)$r['trait_id']] = (int)$r['rating'];
    }
    return $out;
}

/** Full subject -> traits structure of a class, in display order. */
function mont_class_structure(mysqli $conn, int $class_id): array {
    $subjects = mont_subjects_for_class($conn, $class_id);
    foreach ($subjects as &$s) $s['traits'] = mont_traits_for($conn, $class_id, (int)$s['id']);
    unset($s);
    return $subjects;
}
