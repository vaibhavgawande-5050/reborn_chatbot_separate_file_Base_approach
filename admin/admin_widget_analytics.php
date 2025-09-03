<?php

/**
 * Widget Analytics Dashboard
 * Provides analytics and monitoring for the embeddable chatbot widget
 */

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Set timezone for India
date_default_timezone_set('Asia/Kolkata');

// Authentication check
function isValidAdmin()
{
    return isset($_SESSION['admin_authenticated']) && $_SESSION['admin_authenticated'] === true;
}

// Get widget analytics data
function getWidgetAnalytics($dateFilter = 'week', $clientId = null)
{
    $analytics = [
        'widget_loads' => 0,
        'widget_opens' => 0,
        'conversations_started' => 0,
        'leads_captured' => 0,
        'appointments_booked' => 0,
        'error_rate' => 0,
        'average_session_duration' => 0,
        'conversion_rate' => 0,
        'daily_breakdown' => [],
        'client_breakdown' => [],
        'device_breakdown' => [],
        'performance_metrics' => []
    ];

    try {
        // Get date range
        $dateRange = getDateRange($dateFilter);

        // Scan analytics log files
        $logFiles = scanDirectoryRecursive('chatbot_data/analytics', 'log');

        foreach ($logFiles as $logFile) {
            if (file_exists($logFile)) {
                $content = file_get_contents($logFile);
                $lines = explode("\n", $content);

                foreach ($lines as $line) {
                    if (empty(trim($line))) continue;

                    // Parse analytics log entry
                    $entry = parseAnalyticsLogEntry($line);
                    if (!$entry) continue;

                    // Filter by date range
                    $entryDate = date('Y-m-d', strtotime($entry['timestamp']));
                    if ($entryDate < $dateRange['start'] || $entryDate > $dateRange['end']) {
                        continue;
                    }

                    // Filter by client ID if specified
                    if ($clientId && $entry['client_id'] !== $clientId) {
                        continue;
                    }

                    // Process analytics data
                    processAnalyticsEntry($analytics, $entry);
                }
            }
        }

        // Calculate derived metrics
        calculateDerivedMetrics($analytics);
    } catch (Exception $e) {
        error_log("Error getting widget analytics: " . $e->getMessage());
    }

    return $analytics;
}

function parseAnalyticsLogEntry($line)
{
    // Parse log format: [timestamp] [level] [client_id] [event] [data]
    if (preg_match('/^\[([^\]]+)\]\s*\[([^\]]+)\]\s*\[([^\]]+)\]\s*\[([^\]]+)\]\s*(.+)$/', $line, $matches)) {
        $data = json_decode($matches[5], true);

        return [
            'timestamp' => $matches[1],
            'level' => $matches[2],
            'client_id' => $matches[3],
            'event' => $matches[4],
            'data' => $data ?: []
        ];
    }

    return null;
}

function processAnalyticsEntry(&$analytics, $entry)
{
    $event = $entry['event'];
    $data = $entry['data'];
    $date = date('Y-m-d', strtotime($entry['timestamp']));

    // Initialize daily breakdown if not exists
    if (!isset($analytics['daily_breakdown'][$date])) {
        $analytics['daily_breakdown'][$date] = [
            'widget_loads' => 0,
            'widget_opens' => 0,
            'conversations_started' => 0,
            'leads_captured' => 0,
            'appointments_booked' => 0,
            'errors' => 0
        ];
    }

    // Process different event types
    switch ($event) {
        case 'widget_loaded':
            $analytics['widget_loads']++;
            $analytics['daily_breakdown'][$date]['widget_loads']++;
            break;

        case 'widget_opened':
            $analytics['widget_opens']++;
            $analytics['daily_breakdown'][$date]['widget_opens']++;
            break;

        case 'conversation_started':
            $analytics['conversations_started']++;
            $analytics['daily_breakdown'][$date]['conversations_started']++;
            break;

        case 'lead_captured':
            $analytics['leads_captured']++;
            $analytics['daily_breakdown'][$date]['leads_captured']++;
            break;

        case 'appointment_booked':
            $analytics['appointments_booked']++;
            $analytics['daily_breakdown'][$date]['appointments_booked']++;
            break;

        case 'error_occurred':
            $analytics['daily_breakdown'][$date]['errors']++;
            break;
    }

    // Track client breakdown
    $clientId = $entry['client_id'];
    if (!isset($analytics['client_breakdown'][$clientId])) {
        $analytics['client_breakdown'][$clientId] = 0;
    }
    $analytics['client_breakdown'][$clientId]++;

    // Track device breakdown
    if (isset($data['device_info'])) {
        $device = $data['device_info'];
        if (!isset($analytics['device_breakdown'][$device])) {
            $analytics['device_breakdown'][$device] = 0;
        }
        $analytics['device_breakdown'][$device]++;
    }

    // Track performance metrics
    if (isset($data['load_time'])) {
        $analytics['performance_metrics'][] = [
            'timestamp' => $entry['timestamp'],
            'load_time' => $data['load_time'],
            'client_id' => $clientId
        ];
    }
}

function calculateDerivedMetrics(&$analytics)
{
    // Calculate conversion rate
    if ($analytics['widget_opens'] > 0) {
        $analytics['conversion_rate'] = round(
            ($analytics['leads_captured'] / $analytics['widget_opens']) * 100,
            2
        );
    }

    // Calculate error rate
    $totalErrors = 0;
    $totalEvents = 0;

    foreach ($analytics['daily_breakdown'] as $day) {
        $totalErrors += $day['errors'];
        $totalEvents += array_sum($day);
    }

    if ($totalEvents > 0) {
        $analytics['error_rate'] = round(($totalErrors / $totalEvents) * 100, 2);
    }

    // Calculate average load time
    if (!empty($analytics['performance_metrics'])) {
        $totalLoadTime = array_sum(array_column($analytics['performance_metrics'], 'load_time'));
        $analytics['average_load_time'] = round($totalLoadTime / count($analytics['performance_metrics']), 2);
    }
}

function getDateRange($filter)
{
    $today = date('Y-m-d');

    switch ($filter) {
        case 'today':
            return ['start' => $today, 'end' => $today];
        case 'yesterday':
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            return ['start' => $yesterday, 'end' => $yesterday];
        case 'week':
            return ['start' => date('Y-m-d', strtotime('-7 days')), 'end' => $today];
        case 'month':
            return ['start' => date('Y-m-01'), 'end' => $today];
        case 'year':
            return ['start' => date('Y-01-01'), 'end' => $today];
        default:
            return ['start' => date('Y-m-d', strtotime('-7 days')), 'end' => $today];
    }
}

function scanDirectoryRecursive($dir, $extension = null)
{
    $files = [];

    if (!is_dir($dir)) {
        return $files;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    foreach ($iterator as $file) {
        if ($file->isFile()) {
            if ($extension === null || pathinfo($file->getFilename(), PATHINFO_EXTENSION) === $extension) {
                $files[] = $file->getPathname();
            }
        }
    }

    return $files;
}

// Handle requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isValidAdmin()) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    $action = $_GET['action'] ?? 'analytics';
    $dateFilter = $_GET['date_filter'] ?? 'week';
    $clientId = $_GET['client_id'] ?? null;

    switch ($action) {
        case 'analytics':
            $analytics = getWidgetAnalytics($dateFilter, $clientId);
            echo json_encode($analytics);
            break;

        case 'performance':
            $performance = getPerformanceMetrics($dateFilter, $clientId);
            echo json_encode($performance);
            break;

        case 'clients':
            $clients = getClientList();
            echo json_encode($clients);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle analytics data submission from widgets
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON data']);
        exit;
    }

    // Log analytics event
    logAnalyticsEvent($input);

    echo json_encode(['success' => true]);
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}

function logAnalyticsEvent($eventData)
{
    $currentDate = date('Y-m-d');
    $analyticsDir = 'chatbot_data/analytics/' . $currentDate;

    if (!is_dir($analyticsDir)) {
        mkdir($analyticsDir, 0755, true);
    }

    $logFile = $analyticsDir . '/widget_analytics.log';
    $timestamp = date('Y-m-d H:i:s');

    $logEntry = sprintf(
        "[%s] [%s] [%s] [%s] %s\n",
        $timestamp,
        $eventData['level'] ?? 'INFO',
        $eventData['clientId'] ?? 'unknown',
        $eventData['event'] ?? 'unknown',
        json_encode($eventData)
    );

    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

function getPerformanceMetrics($dateFilter, $clientId)
{
    // Implementation for performance metrics
    return [
        'average_load_time' => 1.2,
        'average_api_response_time' => 0.8,
        'error_rate' => 0.5,
        'uptime_percentage' => 99.9
    ];
}

function getClientList()
{
    // Return list of configured clients
    return [
        ['id' => 'client1', 'name' => 'Reborn Skin & Hair Clinics'],
        ['id' => 'demo', 'name' => 'Demo Medical Clinic'],
        ['id' => 'premium', 'name' => 'Premium Aesthetics Center']
    ];
}
