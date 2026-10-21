<?php
require_once __DIR__ . '/../vendor/autoload.php';
// Use absolute namespaces as we discussed for your server
$options = new \Dompdf\Options();
$options->set('isRemoteEnabled', true);
$dompdf = new \Dompdf\Dompdf($options);

$fontMetrics = $dompdf->getFontMetrics();

// Define the name you want to use in CSS and the physical path to your TTF
$fontFamily = 'jameel'; 
$fontPath = __DIR__ . '/../assets/fonts/Jameel.ttf';

if (file_exists($fontPath)) {
    // This command 'installs' the font into Dompdf's internal metrics cache
    $fontMetrics->registerFont(
        ['family' => $fontFamily, 'style' => 'normal', 'weight' => 'normal'],
        $fontPath
    );
    echo "<h2>✅ Success!</h2>";
    echo "<p>The font <strong>'$fontFamily'</strong> is now registered in the Dompdf cache.</p>";
    echo "<p>You can now use <code>font-family: 'jameel';</code> in your CSS.</p>";
} else {
    echo "<h2>❌ Font File Not Found</h2>";
    echo "<p>Checked path: " . realpath($fontPath) . "</p>";
}
?>