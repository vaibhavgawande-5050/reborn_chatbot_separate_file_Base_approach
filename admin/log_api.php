<?php

/**
 * Log API Endpoint for General Log Viewer
 * Provides API access to log data for the admin dashboard
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../api/v2/general_logger.php';

class LogAPI
{
    private $logger;
    private $baseLogDir;

    public function __construct()
    {
        $this->logger = new GeneralLogger();
        $this->baseLogDir = '../chatbot_data/logs/';
    }

    public function handleRequest()
    {
        try {
            $action = $_GET['action'] ?? '';

            switch ($action) {
                case 'get_logs':
                    return $this->getLogs();
                case 'get_stats':
                    return $this->getStats();
                case 'export_logs':
                    return $this->exportLogs();
                case 'cleanup_logs':
                    return $this->cleanupLogs();
                default:
                    throw new Exception('Invalid action');
            }
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage());
        }
    }

    private function getLogs()
    {
        $date = $_GET['date'] ?? date('Y-m-d');
        $type = $_GET['type'] ?? null;
        $level = $_GET['level'] ?? null;
        $limit = (int)($_GET['limit'] ?? 100);

        // Validate date format
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new Exception('Invalid date format');
        }

        $logs = $this->logger->getLogs($date, $type, $limit);

        // Filter by level if specified
        if ($level) {
            $logs = array_filter($logs, function ($log) use ($level) {
                return ($log['level'] ?? '') === $level;
            });
            $logs = array_values($logs); // Re-index array
        }

        return $this->successResponse([
            'logs' => $logs,
            'count' => count($logs),
            'date' => $date,
            'type' => $type,
            'level' => $level
        ]);
    }

    private function getStats()
    {
        $date = $_GET['date'] ?? date('Y-m-d');
        $endDate = $_GET['end_date'] ?? $date;

        // Validate date formats
        if (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)
        ) {
            throw new Exception('Invalid date format');
        }

        $stats = $this->logger->getLogStats($date, $endDate);

        return $this->successResponse([
            'stats' => $stats,
            'date_range' => [$date, $endDate]
        ]);
    }

    private function exportLogs()
    {
        $date = $_GET['date'] ?? date('Y-m-d');
        $type = $_GET['type'] ?? null;

        // Validate date format
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new Exception('Invalid date format');
        }

        $logs = $this->logger->getLogs($date, $type, null); // No limit for export

        // Set headers for file download
        $filename = "chatbot_logs_{$date}" . ($type ? "_{$type}" : '') . '.json';
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen(json_encode($logs, JSON_PRETTY_PRINT)));

        echo json_encode([
            'export_info' => [
                'date' => $date,
                'type' => $type,
                'count' => count($logs),
                'exported_at' => date('Y-m-d H:i:s')
            ],
            'logs' => $logs
        ], JSON_PRETTY_PRINT);
        exit();
    }

    private function cleanupLogs()
    {
        $daysToKeep = (int)($_GET['days'] ?? 30);

        if ($daysToKeep < 1 || $daysToKeep > 365) {
            throw new Exception('Days to keep must be between 1 and 365');
        }

        $deletedCount = $this->logger->cleanupLogs($daysToKeep);

        return $this->successResponse([
            'message' => "Cleaned up logs older than {$daysToKeep} days",
            'deleted_directories' => $deletedCount
        ]);
    }

    private function successResponse($data)
    {
        return [
            'success' => true,
            'timestamp' => date('c'),
            'data' => $data
        ];
    }

    private function errorResponse($message)
    {
        http_response_code(400);
        return [
            'success' => false,
            'error' => $message,
            'timestamp' => date('c')
        ];
    }
}

// Handle the request
$api = new LogAPI();
$response = $api->handleRequest();

echo json_encode($response);
