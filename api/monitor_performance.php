<?php

/**
 * Performance Monitoring Script for Reborn Clinics Chatbot
 * Run this script periodically to monitor chatbot performance
 */

// Configuration
// Use daily folder structure for error logs
$currentDate = date('Y-m-d');
$logFile = "chatbot_data/logs/$currentDate/php_errors.log";
$performanceLogFile = 'performance_metrics.log';
$alertThresholds = [
    'error_rate' => 10, // Alert if error rate > 10%
    'avg_response_time' => 5000, // Alert if avg response time > 5 seconds
    'bot_detection_rate' => 20 // Alert if bot detection > 20%
];

function analyzePerformance()
{
    global $logFile, $performanceLogFile, $alertThresholds;

    if (!file_exists($logFile)) {
        echo "❌ Error log file not found: $logFile\n";
        return;
    }

    $logs = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $totalRequests = 0;
    $errors = 0;
    $botDetections = 0;
    $responseTimes = [];
    $hourlyStats = [];

    // Analyze last 24 hours
    $yesterday = time() - 86400;

    foreach ($logs as $line) {
        // Parse log entry
        if (preg_match('/\[(.*?)\].*?Session: (.*?) \|/', $line, $matches)) {
            $timestamp = strtotime($matches[1]);

            // Only analyze recent logs
            if ($timestamp < $yesterday) continue;

            $hour = date('H', $timestamp);
            if (!isset($hourlyStats[$hour])) {
                $hourlyStats[$hour] = ['requests' => 0, 'errors' => 0];
            }
            $hourlyStats[$hour]['requests']++;
            $totalRequests++;

            // Count errors
            if (strpos($line, '[ERROR]') !== false) {
                $errors++;
                $hourlyStats[$hour]['errors']++;
            }

            // Count bot detections
            if (strpos($line, 'Bot detected') !== false) {
                $botDetections++;
            }

            // Extract response times (if logged)
            if (preg_match('/Execution time: ([\d.]+)ms/', $line, $timeMatch)) {
                $responseTimes[] = floatval($timeMatch[1]);
            }
        }
    }

    // Calculate metrics
    $errorRate = $totalRequests > 0 ? ($errors / $totalRequests) * 100 : 0;
    $botDetectionRate = $totalRequests > 0 ? ($botDetections / $totalRequests) * 100 : 0;
    $avgResponseTime = count($responseTimes) > 0 ? array_sum($responseTimes) / count($responseTimes) : 0;

    // Generate report
    $report = [
        'timestamp' => date('Y-m-d H:i:s'),
        'period' => 'Last 24 hours',
        'total_requests' => $totalRequests,
        'errors' => $errors,
        'error_rate' => round($errorRate, 2),
        'bot_detections' => $botDetections,
        'bot_detection_rate' => round($botDetectionRate, 2),
        'avg_response_time' => round($avgResponseTime, 2),
        'hourly_stats' => $hourlyStats
    ];

    // Display report
    displayReport($report);

    // Log performance metrics
    logPerformanceMetrics($report);

    // Check for alerts
    checkAlerts($report);

    return $report;
}

function displayReport($report)
{
    echo "=== Reborn Clinics Chatbot Performance Report ===\n";
    echo "Generated: {$report['timestamp']}\n";
    echo "Period: {$report['period']}\n\n";

    echo "📊 OVERALL METRICS:\n";
    echo "Total Requests: {$report['total_requests']}\n";
    echo "Errors: {$report['errors']} ({$report['error_rate']}%)\n";
    echo "Bot Detections: {$report['bot_detections']} ({$report['bot_detection_rate']}%)\n";
    echo "Avg Response Time: {$report['avg_response_time']}ms\n\n";

    if (!empty($report['hourly_stats'])) {
        echo "⏰ HOURLY BREAKDOWN:\n";
        ksort($report['hourly_stats']);
        foreach ($report['hourly_stats'] as $hour => $stats) {
            $hourErrorRate = $stats['requests'] > 0 ? ($stats['errors'] / $stats['requests']) * 100 : 0;
            echo sprintf(
                "%02d:00 - Requests: %d, Errors: %d (%.1f%%)\n",
                $hour,
                $stats['requests'],
                $stats['errors'],
                $hourErrorRate
            );
        }
    }
    echo "\n";
}

function logPerformanceMetrics($report)
{
    global $performanceLogFile;

    $logEntry = json_encode([
        'timestamp' => $report['timestamp'],
        'total_requests' => $report['total_requests'],
        'error_rate' => $report['error_rate'],
        'bot_detection_rate' => $report['bot_detection_rate'],
        'avg_response_time' => $report['avg_response_time']
    ]) . "\n";

    file_put_contents($performanceLogFile, $logEntry, FILE_APPEND | LOCK_EX);
}

function checkAlerts($report)
{
    global $alertThresholds;

    $alerts = [];

    if ($report['error_rate'] > $alertThresholds['error_rate']) {
        $alerts[] = "🚨 HIGH ERROR RATE: {$report['error_rate']}% (threshold: {$alertThresholds['error_rate']}%)";
    }

    if ($report['avg_response_time'] > $alertThresholds['avg_response_time']) {
        $alerts[] = "🚨 SLOW RESPONSE TIME: {$report['avg_response_time']}ms (threshold: {$alertThresholds['avg_response_time']}ms)";
    }

    if ($report['bot_detection_rate'] > $alertThresholds['bot_detection_rate']) {
        $alerts[] = "🚨 HIGH BOT ACTIVITY: {$report['bot_detection_rate']}% (threshold: {$alertThresholds['bot_detection_rate']}%)";
    }

    if (!empty($alerts)) {
        echo "🚨 ALERTS:\n";
        foreach ($alerts as $alert) {
            echo "$alert\n";
        }
        echo "\n";

        // Log alerts
        $alertLog = date('Y-m-d H:i:s') . " - ALERTS: " . implode('; ', $alerts) . "\n";
        file_put_contents('alerts.log', $alertLog, FILE_APPEND | LOCK_EX);
    } else {
        echo "✅ All metrics within normal ranges\n\n";
    }
}

function getSystemHealth()
{
    // Use daily folder structure for error logs
    $currentDate = date('Y-m-d');
    $logFile = "chatbot_data/logs/$currentDate/php_errors.log";

    echo "🔧 SYSTEM HEALTH CHECK:\n";

    // Check file permissions
    $files = ['chatbot.php', 'data.json', 'config.php'];

    // Add today's error log if it exists
    if (file_exists($logFile)) {
        $files[] = $logFile;
    }
    foreach ($files as $file) {
        if (file_exists($file)) {
            $perms = substr(sprintf('%o', fileperms($file)), -4);
            echo "✅ $file (permissions: $perms)\n";
        } else {
            echo "❌ $file - FILE MISSING\n";
        }
    }

    // Check disk space
    $freeBytes = disk_free_space('.');
    $totalBytes = disk_total_space('.');
    $usedPercent = (($totalBytes - $freeBytes) / $totalBytes) * 100;

    echo "💾 Disk Usage: " . round($usedPercent, 1) . "%\n";

    if ($usedPercent > 90) {
        echo "⚠️  WARNING: Low disk space\n";
    }

    // Check log file size for today
    if (file_exists($logFile)) {
        $logSize = filesize($logFile);
        $logSizeMB = round($logSize / 1024 / 1024, 2);
        echo "📄 Today's error log size: {$logSizeMB}MB\n";

        if ($logSizeMB > 100) {
            echo "⚠️  WARNING: Large log file - consider rotation\n";
        }
    } else {
        echo "📄 No error log found for today\n";
    }

    echo "\n";
}

function generateRecommendations($report)
{
    echo "💡 RECOMMENDATIONS:\n";

    if ($report['total_requests'] == 0) {
        echo "- No recent activity detected. Check if chatbot is accessible.\n";
    } elseif ($report['total_requests'] < 10) {
        echo "- Low traffic detected. Consider marketing the chatbot service.\n";
    }

    if ($report['error_rate'] > 5) {
        echo "- High error rate detected. Review recent error logs for patterns.\n";
    }

    if ($report['bot_detection_rate'] > 10) {
        echo "- High bot activity. Consider adjusting detection sensitivity.\n";
    }

    if ($report['avg_response_time'] > 2000) {
        echo "- Slow response times. Consider optimizing API calls or caching.\n";
    }

    if (empty($report['hourly_stats'])) {
        echo "- No hourly data available. Ensure logging is working properly.\n";
    }

    echo "\n";
}

// Main execution
if (php_sapi_name() === 'cli') {
    echo "Starting performance analysis...\n\n";

    $report = analyzePerformance();
    getSystemHealth();
    generateRecommendations($report);

    echo "Performance analysis complete.\n";
    echo "Run this script regularly to monitor chatbot health.\n";
} else {
    // Web interface
    header('Content-Type: text/plain');
    echo "Reborn Clinics Chatbot - Performance Monitor\n";
    echo "==========================================\n\n";

    $report = analyzePerformance();
    getSystemHealth();
    generateRecommendations($report);
}
