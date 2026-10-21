<?php
session_start();
require_once __DIR__ . '/db.php';

function is_logged_in(){
    return isset($_SESSION['user_id']);
}

function current_user(){
    if(!is_logged_in()) return null;
    return ['id'=>$_SESSION['user_id'],'name'=>$_SESSION['user_name'],'role'=>$_SESSION['user_role']];
}

function require_login(){
    if(!is_logged_in()){
        header('Location: /auth/login.php');
        exit;
    }
}

/* ---------------------------------------------------------------------------
 * Class teachers  (table: class_teachers, one class teacher per class-section)
 * A class teacher can manage the students of his/her own class-section(s) only.
 * Admins (section in-charges) and superadmins keep full access to all students.
 * ------------------------------------------------------------------------- */
function is_admin_user($user): bool {
    return in_array(strtolower(trim($user['role'] ?? '')), ['admin', 'superadmin'], true);
}

/** Sections this user is class teacher of: [ section_id => [section_id, section_title, class_id, class_title] ] */
function class_teacher_sections($conn, int $user_id): array {
    static $cache = [];
    if (isset($cache[$user_id])) return $cache[$user_id];
    $out = [];
    try {
        $stmt = mysqli_prepare($conn,
            "SELECT ct.section_id, sec.title AS section_title, sec.class_id, c.title AS class_title
             FROM class_teachers ct
             JOIN sections sec ON sec.id = ct.section_id
             JOIN classes c    ON c.id   = sec.class_id
             WHERE ct.teacher_id = ? ORDER BY c.id, sec.title");
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($r = mysqli_fetch_assoc($res)) $out[(int)$r['section_id']] = $r;
        mysqli_stmt_close($stmt);
    } catch (Throwable $e) { /* table not created yet -> no class-teacher rights */ }
    return $cache[$user_id] = $out;
}

/** Admins always; teachers only if they are class teacher of at least one section. */
function user_can_manage_students($user): bool {
    if (!$user) return false;
    if (is_admin_user($user)) return true;
    return (bool)class_teacher_sections(db_connect(), (int)$user['id']);
}

/** May this user add / edit students of the given class + section? */
function user_can_manage_section($conn, $user, int $class_id, int $section_id): bool {
    if (is_admin_user($user)) return true;
    $mine = class_teacher_sections($conn, (int)$user['id']);
    return isset($mine[$section_id]) && (int)$mine[$section_id]['class_id'] === $class_id;
}

/** Strictly the superadmin role (not admin). Used to gate destructive actions: delete student, merge duplicates. */
function is_superadmin_user($user): bool {
    return strtolower(trim($user['role'] ?? '')) === 'superadmin';
}
