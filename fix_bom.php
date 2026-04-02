<?php
function fixFile($filename) {
    // Read the file
    $content = file_get_contents($filename);
    
    // Check for BOM and remove it
    if (substr($content, 0, 3) === "\xEF\xBB\xBF") {
        $content = substr($content, 3);
    }
    
    // Remove any whitespace or characters before <?php
    $content = preg_replace('/^[\s\S]*?<\?php/', '<?php', $content);
    
    // Ensure there's only one newline after closing PHP tag
    $content = preg_replace('/\?>\s+$/', "?>\n", $content);
    
    // Write back to file
    file_put_contents($filename, $content);
    
    echo "Processed: $filename\n";
}

// Files to fix
$files = [
    __DIR__ . '/includes/config.php',
    __DIR__ . '/includes/session.php',
    __DIR__ . '/washing-plans.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        fixFile($file);
        echo "Fixed: $file\n";
    } else {
        echo "File not found: $file\n";
    }
}
?> 
 