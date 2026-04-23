<?php
// Script to remove all cmcs_icon() calls from PHP files

$files = glob(__DIR__ . '/*.php');

foreach ($files as $file) {
    if (basename($file) === 'cleanup.php') continue;
    
    $content = file_get_contents($file);
    
    // Remove: <?php echo cmcs_icon('...'); ?>
    $content = preg_replace('/\<\?php\s+echo\s+cmcs_icon\([\'"][^\'"]*[\'"]\);\s*\?\>/', '', $content);
    
    // Remove: <?php echo cmcs_icon('...'); ?> (with spaces)
    $content = preg_replace('/\s*\<\?php\s+echo\s+cmcs_icon\([\'"][^\'"]*[\'"]\);\s*\?\>\s*/', ' ', $content);
    
    // Remove cmcs_icon function calls with concatenation
    $content = preg_replace('/cmcs_icon\([\'"][^\'"]*[\'"]\)\s*\.\s*/', '', $content);
    
    // Remove remaining cmcs_icon calls
    $content = preg_replace('/cmcs_icon\([\'"][^\'"]*[\'"]\)/', '', $content);
    
    file_put_contents($file, $content);
    echo "Cleaned: " . basename($file) . "\n";
}

echo "Cleanup complete!\n";
?>
