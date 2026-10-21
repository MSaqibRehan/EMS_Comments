<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$conn = db_connect();

$q = mysqli_real_escape_string($conn, $_GET['query'] ?? '');
$cid = intval($_GET['class_id'] ?? 0);
$sid = intval($_GET['section_id'] ?? 0);

$sql = "SELECT s.*, c.title as class_title, sec.title as section_title 
        FROM students s 
        LEFT JOIN classes c ON s.class_id = c.id 
        LEFT JOIN sections sec ON s.section_id = sec.id 
        WHERE 1=1";

if (!empty($q)) {
    $sql .= " AND (s.name LIKE '%$q%' OR s.gr_no LIKE '%$q%')";
}
if ($cid > 0) $sql .= " AND s.class_id = $cid";
if ($sid > 0) $sql .= " AND s.section_id = $sid";

$sql .= " ORDER BY s.name ASC LIMIT 50";
$res = mysqli_query($conn, $sql);

$data = [];
while ($row = mysqli_fetch_assoc($res)) { $data[] = $row; }

header('Content-Type: application/json');
echo json_encode(['success' => true, 'data' => $data]);