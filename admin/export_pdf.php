<?php
require_once __DIR__ . '/../helpers.php';
require_login();
$user = current_user();
// if($user['role']!=='admin') die('Access denied');
require_once __DIR__ . '/../../vendor/autoload.php';
use Dompdf\Dompdf;

$conn = db_connect();
$month = intval($_GET['month'] ?? 0);
$class_id = intval($_GET['class'] ?? 0);
$section_id = $_GET['section'] ?? null;
$student_id = intval($_GET['student'] ?? 0);
if(!$month || !$class_id || !$student_id) { die('Missing parameters'); }

$stmt = mysqli_prepare($conn, "SELECT roll_no,name FROM students WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $student_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($res);

$me = mysqli_query($conn, "SELECT year,month,title FROM month_entries WHERE id = ".intval($month));
$me = mysqli_fetch_assoc($me);

$subs = mysqli_query($conn, "SELECT id,title FROM subjects ORDER BY title");
$rows = [];
while($s = mysqli_fetch_assoc($subs)){
    $seccond = ($section_id===''||$section_id===null) ? "AND c.section_id IS NULL" : "AND c.section_id = ".intval($section_id);
    $sql = "SELECT c.comment, u.name as teacher_name FROM comments c LEFT JOIN users u ON c.teacher_id=u.id WHERE c.month_entry_id=".intval($month)." AND c.class_id=".intval($class_id)." AND c.subject_id=".intval($s['id'])." AND c.student_id=".intval($student_id)." $seccond LIMIT 1";
    $r = mysqli_query($conn, $sql);
    $c = mysqli_fetch_assoc($r);
    $rows[] = ['sub'=>$s['title'],'teacher'=>$c['teacher_name'] ?? '','comment'=>$c['comment'] ?? ''];
}

$html = '<h2 style=\"font-family: sans-serif;\">Student Report</h2>';
$html .= '<p><strong>Student:</strong> '.htmlspecialchars($student['roll_no'].' - '.$student['name']).'</p>';
$html .= '<p><strong>Month:</strong> '.htmlspecialchars($me['title']?:($me['year'].'-'.$me['month'])).'</p>';
$html .= '<table border=\"1\" cellpadding=\"8\" cellspacing=\"0\" width=\"100%\"><thead><tr><th>Subject</th><th>Teacher</th><th>Comment</th></tr></thead><tbody>';
foreach($rows as $r){ $html .= '<tr><td>'.htmlspecialchars($r['sub']).'</td><td>'.htmlspecialchars($r['teacher']).'</td><td>'.nl2br(htmlspecialchars($r['comment'])).'</td></tr>'; }
$html .= '</tbody></table>';

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4','portrait');
$dompdf->render();
$filename = 'report_'.$student_id.'_'.$month.'.pdf';
$dompdf->stream($filename, ['Attachment'=>true]);
exit;
