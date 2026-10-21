<?php
/**
 * export_mont_pdf.php  --  Montessori "Student's Behavior and Academic Progress Report"
 *
 *   ?month=<mont_months.id>&class=<class id>                      -> all sections of the class (admin)
 *   ?month=..&class=..&section=<section id>                       -> one section
 *   ?month=..&class=..&student=<student id>                       -> one student
 *
 * One layout per class (Pre-Nursery / Nursery / K.G), read from the mont_* tables which
 * were seeded from the Word templates. Every section of a class prints identically.
 */
require_once __DIR__ . '/../mont_helpers.php';
require_login();
require_once __DIR__ . '/../vendor/autoload.php';

ini_set('memory_limit', '768M');
set_time_limit(300);

$user = current_user();
$conn = db_connect();
mysqli_set_charset($conn, 'utf8mb4');

/* ================= PARAMETERS + PERMISSIONS ================= */
$month_id   = intval($_GET['month'] ?? 0);
$class_id    = intval($_GET['class'] ?? 0);
$section_id  = intval($_GET['section'] ?? 0) ?: null;
$student_id  = intval($_GET['student'] ?? 0) ?: null;
if (!$month_id || !$class_id) die('Missing required parameters');

$month = mont_rows($conn, "SELECT id, title, year, month FROM mont_months WHERE id = ?", 'i', [$month_id])[0] ?? null;
$class = mont_rows($conn, "SELECT id, title FROM classes WHERE id = ?", 'i', [$class_id])[0] ?? null;
if (!$month || !$class || !in_array($class_id, mont_class_ids($conn), true)) die('Invalid month or class');
$month_name = mont_month_title($month);
$class_title = trim($class['title']);

$allowed = [];                                     // sections of this class the user may print
foreach (mont_sections_for_user($conn, $user) as $s) if ((int)$s['class_id'] === $class_id) $allowed[] = (int)$s['section_id'];
if (!$allowed) { http_response_code(403); die('Access denied'); }
if ($section_id !== null && !in_array($section_id, $allowed, true)) { http_response_code(403); die('Access denied'); }

$students = mont_report_students($conn, $month_id, $class_id, $section_id, $student_id, $allowed);
if (!$students) die('No students found for this selection.');
$ratings   = mont_report_ratings($conn, $month_id, array_column($students, 'id'));
$structure = mont_class_structure($conn, $class_id);

/* ================= mPDF ================= */
$mpdf = new \Mpdf\Mpdf([
    'mode'          => 'utf-8',
    'format'        => 'A4',
    'margin_left'   => 14,
    'margin_right'  => 14,
    'margin_top'    => 13,
    'margin_bottom' => 14,
    'margin_footer' => 7,
    'default_font'  => 'freesans',
]);
$mpdf->useSubstitutions = false;
$mpdf->SetTitle("Montessori Report - $class_title - $month_name");

/* page border (same box the other reports use) */
$mpdf->SetHTMLHeader('<div style="position:absolute; top:5mm; left:5mm; width:200mm; height:287mm; border:1.5pt solid #444444;"></div>');

$css = <<<CSS
body        { font-family: freesans; font-size: 10pt; }
.school     { text-align:center; font-size:16pt; font-weight:bold; text-decoration:underline; }
.title      { text-align:center; font-size:12.5pt; font-weight:bold; text-decoration:underline; }
table.meta  { width:100%; border-collapse:collapse; margin-top:4mm; margin-bottom:3mm; }
table.meta td { font-size:11pt; font-weight:bold; padding:1.6mm 0; }
td.fill     { border-bottom:0.6pt solid #000; font-weight:bold; }
table.area  { width:100%; border-collapse:collapse; margin-top:3.2mm; }
table.area th, table.area td { border:0.7pt solid #000; padding:1.3mm 1.6mm; }
table.area th { font-size:9.5pt; font-weight:bold; text-align:center; background-color:#f2f2f2; }
table.area th.first { text-align:left; }
table.area td.trait { font-size:10pt; font-weight:bold; }
table.area td.mark  { text-align:center; }
table.area td, table.area th { vertical-align:middle; }
.tick       { font-family: dejavusans; font-size:12pt; font-weight:bold; }
.ur         { font-family: xbriyaz; font-weight:bold; }
table.area td.trait .ur { font-size:12pt; }
table.urdu th { font-family: xbriyaz; font-weight:bold; font-size:11pt; }
table.urdu th.first { font-family: freesans; font-weight:bold; font-size:9.5pt; }
table.urdu td.trait { font-family: xbriyaz; font-weight:bold; font-size:12.5pt; }
.utitle     { font-family: xbriyaz; font-weight:bold; font-size:14pt; text-align:right; margin-top:2mm; margin-bottom:0.5mm; }
table.sign  { width:100%; border-collapse:collapse; margin-top:9mm; }
table.sign td { font-size:10.5pt; font-weight:bold; padding-top:5mm; }
CSS;
$mpdf->WriteHTML($css, \Mpdf\HTMLParserMode::HEADER_CSS);

/* ================= helpers ================= */
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function has_urdu($s) { return (bool)preg_match('/[\x{0600}-\x{06FF}]/u', $s); }

/**
 * Urdu text drawn in Jameel Noori Nastaleeq. mPDF cannot shape Nastaleeq, so the strings are
 * pre-rendered to PNG by tools/make_urdu_images.py (assets/urdu/). Name = md5(text)_pt*10_maxmm.
 * Falls back to plain Naskh text if the PNG (or PHP GD) is missing.
 */
function urdu_img(string $text, float $pt, int $maxmm): string {
    static $dir = null;
    if ($dir === null) $dir = realpath(__DIR__ . '/../assets/urdu') ?: '';
    $file = $dir . '/u_' . md5($text) . '_' . (int)round($pt * 10) . '_' . $maxmm . '.png';
    if ($dir !== '' && extension_loaded('gd') && is_file($file) && ($sz = @getimagesize($file))) {
        return '<img src="' . $file . '" style="width:' . round($sz[0] * 25.4 / 600, 2) . 'mm; height:' . round($sz[1] * 25.4 / 600, 2) . 'mm;" />';
    }
    return '<span class="ur">' . e($text) . '</span>';
}

/** One subject table (English/ Islamiat / GI / Work habits ... ) */
function subject_table(array $sub, array $studentRatings): string {
    $scale = MONT_SCALES[$sub['scale']];
    $isUrdu = $sub['scale'] === 'urdu';

    if ($isUrdu) {
        $h  = '<div class="utitle" dir="rtl">' . urdu_img('اردو', 20, 60) . '</div>';
        $h .= '<table class="area urdu" dir="rtl" autosize="1" style="page-break-inside:avoid">';
        $h .= '<tr><th class="first" style="width:33%; text-align:right;">Areas</th>';
        $w = [4 => '13%', 3 => '13%', 2 => '17%', 1 => '24%'];
        $hw = [4 => 19, 3 => 19, 2 => 26, 1 => 39];
        foreach ([4, 3, 2, 1] as $v) $h .= '<th style="width:' . $w[$v] . '">' . urdu_img($scale[$v], 14, $hw[$v]) . '</th>';
        $h .= '</tr>';
    } else {
        $h  = '<table class="area" autosize="1" style="page-break-inside:avoid">';
        $h .= '<tr><th class="first" style="width:44%">Areas: ' . e($sub['title']) . '</th>';
        foreach ([4, 3, 2, 1] as $v) $h .= '<th style="width:14%">' . e($scale[$v]) . '</th>';
        $h .= '</tr>';
    }

    foreach ($sub['traits'] as $t) {
        if ($isUrdu)                         $label = urdu_img($t['label'], 17, 56);
        elseif (has_urdu($t['label']))       $label = urdu_img($t['label'], 17, 76);
        else                                 $label = e($t['label']);
        $h .= '<tr><td class="trait"' . ($isUrdu ? ' style="text-align:right"' : '') . '>' . $label . '</td>';
        $r = $studentRatings[(int)$t['id']] ?? 0;
        foreach ([4, 3, 2, 1] as $v) {
            $h .= '<td class="mark">' . ($r === $v ? '<span class="tick">&#10004;</span>' : '&nbsp;') . '</td>';
        }
        $h .= '</tr>';
    }
    return $h . '</table>';
}

$logoPath = realpath(__DIR__ . '/../assets/images/logo.png');
$logoHtml = ($logoPath && extension_loaded('gd')) ? '<img src="' . $logoPath . '" width="24mm" />' : '';

/* ================= one report per student ================= */
foreach ($students as $st) {
    $sid = (int)$st['id'];
    $classLine = $class_title . ($st['section_title'] !== '' ? ' (' . $st['section_title'] . ')' : '');

    $mpdf->SetHTMLFooter('<div style="text-align:center; font-size:7.5pt; color:#777;">'
        . e($st['name']) . ' &nbsp;|&nbsp; ' . e($classLine) . ' &nbsp;|&nbsp; ' . e($month_name) . ' &nbsp;|&nbsp; Page {PAGENO}</div>');
    $mpdf->AddPage();

    $html  = '<table width="100%" style="border-collapse:collapse"><tr>'
           . '<td style="width:26mm">' . $logoHtml . '</td>'
           . '<td><div class="school">ENGRO MODEL SCHOOL</div>'
           . '<div class="title">Student\'s Behavior and Academic Progress Report</div></td>'
           . '<td style="width:26mm"></td></tr></table>';

    $html .= '<table class="meta"><tr>'
           . '<td style="width:15mm">Name:</td><td class="fill" style="width:80mm">' . e($st['name']) . '</td>'
           . '<td style="width:5mm"></td>'
           . '<td style="width:30mm">Father\'s Name:</td><td class="fill">' . e($st['father_name']) . '</td></tr>'
           . '<tr><td>Class:</td><td class="fill">' . e($classLine) . '</td><td></td>'
           . '<td>Month:</td><td class="fill">' . e($month_name) . '</td></tr></table>';

    foreach ($structure as $sub) {
        $html .= subject_table($sub, $ratings[$sid] ?? []);
    }

    $html .= '<table class="sign"><tr>'
           . '<td>Class teacher: ____________</td><td>Coordinator: ______________</td><td>Principal: ______________</td></tr>'
           . '<tr><td colspan="3">Parents: ____________</td></tr></table>';

    $mpdf->WriteHTML($html);
}

$fname = 'Montessori_' . preg_replace('/[^A-Za-z0-9]+/', '_', $class_title) . '_' . preg_replace('/[^A-Za-z0-9]+/', '_', $month_name) . '.pdf';
$mpdf->Output($fname, 'I');
exit;
