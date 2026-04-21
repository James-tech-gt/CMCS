<?php
$files = glob("*.php");
$risky = [];

foreach($files as $file) {
    $content = file_get_contents($file);
    if(
        strpos($content, '$_GET') !== false ||
        strpos($content, '$_POST') !== false ||
        strpos($content, '$_REQUEST') !== false
    ) {
        $risky[] = $file;
    }
}

echo "<h3>Files that take user input:</h3>";
foreach($risky as $f) {
    echo "📄 " . $f . "<br>";
}
echo "<br><strong>Total: " . count($risky) . " files</strong>";
?>