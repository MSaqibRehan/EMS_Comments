<?php

require_once __DIR__ . '/../helpers.php';
require_login();
require_once __DIR__ . '/../vendor/autoload.php';

ini_set('memory_limit', '512M');
set_time_limit(180);

$conn = db_connect();
mysqli_set_charset($conn, 'utf8mb4');

/* ================= PARAMETERS ================= */
$me_id      = intval($_GET['month'] ?? 0);
$class_id   = intval($_GET['class'] ?? 0);
$section_id = !empty($_GET['section']) ? intval($_GET['section']) : null;
$student_id = !empty($_GET['student']) ? intval($_GET['student']) : null;

if (!$me_id || !$class_id) {
    die('Missing required parameters');
}

/* ================= METADATA ================= */
$m = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT title, year, month FROM month_entries WHERE id=$me_id"
));
$month_name = $m['title'] ?: "{$m['year']}-{$m['month']}";

$c = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT title FROM classes WHERE id=$class_id"
));
$class_title = $c['title'] ?? 'N/A';

/* ================= SUBJECT FILTER ================= */
$class_key = strtolower($class_title);
$allowed = [];

if (str_contains($class_key,'class 9') || str_contains($class_key,'class 10')) {
    $allowed = ['islam','urdu','pakistan','math','english','computer','bio','physics','chemistry'];
} elseif (str_contains($class_key,'kg') || str_contains($class_key,'nursery')) {
    $allowed = ['english','urdu','math','information','islam'];
} elseif (str_contains($class_key,'class 1') || str_contains($class_key,'class 2')) {
    $allowed = ['islam','urdu','social','science','math','english'];
} elseif (str_contains($class_key,'class 3') || str_contains($class_key,'class 4')) {
    $allowed = ['islam','urdu','social','science','math','english','sindhi'];
} elseif (str_contains($class_key,'class 5') || str_contains($class_key,'class 6') || str_contains($class_key,'class 7')) {
    $allowed = ['islam','urdu','social','science','math','english','sindhi','computer'];
} elseif (str_contains($class_key,'class 8')) {
    $allowed = ['islam','urdu','social','math','english','sindhi','computer','bio','physics','chemistry'];
}
$headerHtml = '<div style="position: absolute; top: 5mm; left: 5mm; width: 200mm; height: 287mm; border: 2pt solid #666666;"></div>';

/* ================= mPDF CONFIG ================= */
$mpdf = new \Mpdf\Mpdf([
    'mode' => 'utf-8',
    'format' => 'A4',
    'margin_left'   => 15,
    'margin_right'  => 15,
    'margin_top'    => 15,
    'margin_bottom' => 50, // space for footer
    'default_font'  => 'jameel'
]);
$mpdf->SetHTMLHeader($headerHtml);


$mpdf->autoScriptToLang = true;
$mpdf->autoLangToFont  = true;
$mpdf->useSubstitutions = false;

/* ================= FONT ================= */
$mpdf->fontdata['jameel'] = [
    'R' => 'JameelNooriNastaleeq-Regular.ttf'
];
$mpdf->available_unifonts[] = 'jameel';

/* ================= FOOTER (LOCKED) ================= */
$mpdf->SetHTMLFooter('
<table width="100%" style="font-size:12px;">
    <tr>
        <td align="left">
            <div style="border-top:1px solid #000; width:180px; text-align:center; font-weight:bold;">
                Class Teacher
            </div>
        </td>
        <td align="right">
            <div style="border-top:1px solid #000; width:180px; text-align:center; font-weight:bold;">
                Principal
            </div>
        </td>
    </tr>
</table>
');

/* ================= CSS ================= */
$css = <<<CSS
body {
    font-family: dejavusans;
    font-size: 14px;
}
@page {
    border: 2px solid #000;
    padding: 20px;
}
.report-card {

    height: auto;
    box-sizing: border-box;
}

.header-title {
    text-align: center;
    font-size: 25px;
    font-weight:bold;
    text-decoration: underline;
    margin-bottom: 12px;
}

.meta-table {
    width: 100%;
    border-bottom: 2px solid #000;
    margin-bottom: 10px;
}

.meta-table td {
    padding: 4px;
}

.subject-block {
    border-bottom: 1px solid #ddd;
    margin-bottom: 6px;
    padding-bottom: 4px;
}

.subject-table {
    width: 100%;
    border-collapse: collapse;
}

.subject-table td {
    padding: 0;
}

.subject-name {
    font-weight: bold;
    font-size: 13px;
    text-align: left;
}

.teacher-name {
    font-size: 12px;
    color: #555;
    text-align: right;
}

.comment-text {
    font-size: 13px;
    line-height: 1.4;
    margin-top: 2px;
}

.urdu {
    font-family: jameel;
    direction: rtl;
    text-align: right;
    font-size: 18px;
    line-height: 1.9;
}
CSS;

$mpdf->WriteHTML($css, \Mpdf\HTMLParserMode::HEADER_CSS);

/* ================= STUDENTS ================= */
$where = "WHERE s.class_id=$class_id";
if ($section_id) $where .= " AND s.section_id=$section_id";
if ($student_id) $where .= " AND s.id=$student_id";

$students = mysqli_query($conn,
    "SELECT s.*, sec.title section_title
     FROM students s
     LEFT JOIN sections sec ON sec.id=s.section_id
     $where
     ORDER BY CAST(s.roll_no AS UNSIGNED)"
);

while ($st = mysqli_fetch_assoc($students)) {

    $mpdf->AddPage();

    $html = "
    <div class='report-card'>
        <div class='header-title'>Student Behaviour Report</div>

        <table class='meta-table'>
            <tr>
                <td><strong>Student Name:</strong> {$st['name']}</td>
                <td><strong>Class:</strong> {$class_title} ({$st['section_title']})</td>
            </tr>
            <tr>
                <td><strong>Father's Name:</strong> {$st['father_name']}</td>
                <td><strong>Month/Year:</strong> {$month_name}</td>
            </tr>
        </table>
    ";

    $comments = mysqli_query($conn,
        "SELECT sub.title sub_title,
                MAX(c.comment) comment,
                MAX(u.name) teacher
         FROM subjects sub
         LEFT JOIN comments c
           ON c.subject_id=sub.id
          AND c.student_id={$st['id']}
          AND c.month_entry_id=$me_id
         LEFT JOIN users u ON u.id=c.teacher_id
         GROUP BY sub.id
         ORDER BY sub.title"
    );

    while ($r = mysqli_fetch_assoc($comments)) {

        $title_l = strtolower($r['sub_title']);
        if (!array_filter($allowed, fn($k)=>str_contains($title_l,$k))) continue;

        $cls = str_contains($title_l,'urdu') ? 'urdu' : 'comment-text';

        $comment = htmlspecialchars(
            $r['comment'] ?? '---',
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8',
            false
        );

        $html .= "
        <div class='subject-block'>
            <table class='subject-table'>
                <tr>
                    <td class='subject-name'>{$r['sub_title']}</td>
                    <td class='teacher-name'>Teacher: {$r['teacher']}</td>
                </tr>
            </table>
            <div class='{$cls}'>".nl2br($comment)."</div>
        </div>";
    }

    $html .= "</div>";

    $mpdf->WriteHTML($html);
}

/* ================= OUTPUT ================= */
$mpdf->Output(
    'Report_' . str_replace(' ','_',$class_title) . '.pdf',
    'I'
);
exit;
