<?php

/**
 * Optimization Script for Reborn Clinics Chatbot
 * Performs various optimization tasks to improve performance
 */

function optimizeErrorLog()
{
    // Use daily folder structure for error logs
    $currentDate = date('Y-m-d');
    $logFile = "chatbot_data/logs/$currentDate/php_errors.log";

    if (!file_exists($logFile)) {
        echo "✅ No error log to optimize\n";
        return;
    }

    $logSize = filesize($logFile);
    $logSizeMB = round($logSize / 1024 / 1024, 2);

    echo "📄 Current error log size: {$logSizeMB}MB\n";

    if ($logSizeMB > 10) {
        // Keep only last 5000 lines
        $lines = file($logFile);
        $recentLines = array_slice($lines, -5000);

        // Backup old log
        $backupFile = $logFile . '.backup.' . date('Y-m-d');
        copy($logFile, $backupFile);

        // Write optimized log
        file_put_contents($logFile, implode('', $recentLines));

        $newSize = round(filesize($logFile) / 1024 / 1024, 2);
        echo "✅ Optimized error log: {$logSizeMB}MB → {$newSize}MB\n";
        echo "📦 Backup created: $backupFile\n";
    } else {
        echo "✅ Error log size is optimal\n";
    }
}

function optimizeDataJson()
{
    $dataFile = 'data.json';

    if (!file_exists($dataFile)) {
        echo "❌ data.json not found\n";
        return;
    }

    $originalSize = filesize($dataFile);
    $data = json_decode(file_get_contents($dataFile), true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        echo "❌ Invalid JSON in data.json\n";
        return;
    }

    // Minify JSON (remove unnecessary whitespace)
    $minifiedJson = json_encode($data, JSON_UNESCAPED_UNICODE);

    // Create backup
    $backupFile = $dataFile . '.backup.' . date('Y-m-d');
    copy($dataFile, $backupFile);

    // Write minified version
    file_put_contents($dataFile, $minifiedJson);

    $newSize = filesize($dataFile);
    $savedBytes = $originalSize - $newSize;
    $savedPercent = round(($savedBytes / $originalSize) * 100, 1);

    echo "✅ Optimized data.json: " . formatBytes($originalSize) . " → " . formatBytes($newSize) . " (saved {$savedPercent}%)\n";
    echo "📦 Backup created: $backupFile\n";
}

function cleanupTempFiles()
{
    $tempFiles = [
        'test_button.html',
        'index_fixed_complete.html'
    ];

    $cleaned = 0;
    foreach ($tempFiles as $file) {
        if (file_exists($file)) {
            unlink($file);
            echo "🗑️  Removed temp file: $file\n";
            $cleaned++;
        }
    }

    if ($cleaned === 0) {
        echo "✅ No temp files to clean\n";
    } else {
        echo "✅ Cleaned $cleaned temp files\n";
    }
}

function optimizeComposerAutoload()
{
    if (!file_exists('composer.json')) {
        echo "⚠️  No composer.json found\n";
        return;
    }

    echo "🔧 Optimizing Composer autoloader...\n";

    $output = [];
    $returnCode = 0;

    exec('composer dump-autoload --optimize --no-dev 2>&1', $output, $returnCode);

    if ($returnCode === 0) {
        echo "✅ Composer autoloader optimized\n";
    } else {
        echo "⚠️  Composer optimization failed: " . implode("\n", $output) . "\n";
    }
}

function generatePerformanceReport()
{
    echo "\n📊 PERFORMANCE ANALYSIS:\n";
    echo "========================\n";

    // File sizes
    $files = [
        'index.html' => 'Main interface',
        'chatbot.php' => 'Backend API',
        'data.json' => 'Clinic data',
        'config.php' => 'Configuration'
    ];

    foreach ($files as $file => $description) {
        if (file_exists($file)) {
            $size = formatBytes(filesize($file));
            echo "📄 $file ($description): $size\n";
        }
    }

    // Check PHP configuration
    echo "\n🔧 PHP CONFIGURATION:\n";
    echo "PHP Version: " . PHP_VERSION . "\n";
    echo "Memory Limit: " . ini_get('memory_limit') . "\n";
    echo "Max Execution Time: " . ini_get('max_execution_time') . "s\n";
    echo "Upload Max Size: " . ini_get('upload_max_filesize') . "\n";

    // Check extensions
    $requiredExtensions = ['curl', 'json', 'session'];
    echo "\n🔌 PHP EXTENSIONS:\n";
    foreach ($requiredExtensions as $ext) {
        $status = extension_loaded($ext) ? '✅' : '❌';
        echo "$status $ext\n";
    }
}

function optimizeImages()
{
    // Check for any image files that could be optimized
    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $images = [];

    foreach ($imageExtensions as $ext) {
        $files = glob("*.$ext");
        $images = array_merge($images, $files);
    }

    if (empty($images)) {
        echo "✅ No images found to optimize\n";
        return;
    }

    echo "📸 Found " . count($images) . " image(s):\n";
    foreach ($images as $image) {
        $size = formatBytes(filesize($image));
        echo "  - $image ($size)\n";
    }

    echo "💡 Consider optimizing images for web delivery\n";
}

function checkSecurityHeaders()
{
    echo "\n🔒 SECURITY RECOMMENDATIONS:\n";
    echo "============================\n";

    $htaccessFile = '.htaccess';
    $hasHtaccess = file_exists($htaccessFile);

    echo ($hasHtaccess ? '✅' : '⚠️ ') . " .htaccess file " . ($hasHtaccess ? 'exists' : 'missing') . "\n";

    if ($hasHtaccess) {
        $htaccessContent = file_get_contents($htaccessFile);
        $securityHeaders = [
            'X-Content-Type-Options' => 'Content type protection',
            'X-Frame-Options' => 'Clickjacking protection',
            'X-XSS-Protection' => 'XSS protection',
            'Strict-Transport-Security' => 'HTTPS enforcement'
        ];

        foreach ($securityHeaders as $header => $description) {
            $hasHeader = strpos($htaccessContent, $header) !== false;
            echo ($hasHeader ? '✅' : '⚠️ ') . " $header ($description)\n";
        }
    }

    echo "\n💡 Recommended .htaccess additions:\n";
    echo "Header always set X-Content-Type-Options nosniff\n";
    echo "Header always set X-Frame-Options DENY\n";
    echo "Header always set X-XSS-Protection \"1; mode=block\"\n";
    echo "Header always set Strict-Transport-Security \"max-age=31536000; includeSubDomains\"\n";
}

function formatBytes($size, $precision = 2)
{
    $units = ['B', 'KB', 'MB', 'GB'];

    for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
        $size /= 1024;
    }

    return round($size, $precision) . ' ' . $units[$i];
}

// Main execution
echo "🚀 Reborn Clinics Chatbot Optimization\n";
echo "======================================\n\n";

$tasks = [
    'optimizeErrorLog' => 'Optimizing error logs',
    'optimizeDataJson' => 'Optimizing data.json',
    'cleanupTempFiles' => 'Cleaning temporary files',
    'optimizeComposerAutoload' => 'Optimizing Composer autoloader',
    'optimizeImages' => 'Checking images',
];

foreach ($tasks as $function => $description) {
    echo "🔧 $description...\n";
    $function();
    echo "\n";
}

generatePerformanceReport();
checkSecurityHeaders();

echo "\n✅ Optimization complete!\n";
echo "\n💡 NEXT STEPS:\n";
echo "- Run 'php test_chatbot.php' to verify everything works\n";
echo "- Consider implementing caching for better performance\n";
echo "- Set up regular monitoring with 'php monitor_performance.php'\n";
echo "- Create regular backups with 'php backup_chatbot.php'\n";
