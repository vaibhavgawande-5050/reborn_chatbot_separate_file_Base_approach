<?php

/**
 * General Logging System for Chatbot
 * Provides comprehensive logging capabilities for all system components
 */

class GeneralLogger
{
    private $baseLogDir;
    private $logTypes = [
        'system' => 'System Events',
        'user' => 'User Activities',
        'error' => 'Error Logs',
        'performance' => 'Performance Metrics',
        'security' => 'Security Events',
        'api' => 'API Calls',
        'turnstile' => 'Turnstile Events',
        'debug' => 'Debug Information'
    ];

    public function __construct($baseDir = '../../chatbot_data/logs/')
    {
        $this->baseLogDir = $baseDir;
        $this->ensureLogDirectory();
    }

    /**
     * Log a message with specified type and level
     */
    public function log($type, $level, $message, $data = [], $context = [])
    {
        try {
            $logEntry = [
                'timestamp' => date('Y-m-d H:i:s'),
                'type' => $type,
                'level' => strtoupper($level),
                'message' => $message,
                'data' => $data,
                'context' => array_merge($this->getDefaultContext(), $context),
                'session_id' => $this->getSessionId(),
                'request_id' => $this->getRequestId()
            ];

            $this->writeLog($type, $logEntry);

            // Also write to daily general log
            $this->writeGeneralLog($logEntry);

            // Handle critical errors
            if (in_array(strtoupper($level), ['ERROR', 'CRITICAL', 'EMERGENCY'])) {
                $this->handleCriticalLog($logEntry);
            }

            return true;
        } catch (Exception $e) {
            error_log("GeneralLogger Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Convenience methods for different log levels
     */
    public function info($type, $message, $data = [], $context = [])
    {
        return $this->log($type, 'INFO', $message, $data, $context);
    }

    public function warning($type, $message, $data = [], $context = [])
    {
        return $this->log($type, 'WARNING', $message, $data, $context);
    }

    public function error($type, $message, $data = [], $context = [])
    {
        return $this->log($type, 'ERROR', $message, $data, $context);
    }

    public function debug($type, $message, $data = [], $context = [])
    {
        return $this->log($type, 'DEBUG', $message, $data, $context);
    }

    /**
     * Log system events
     */
    public function logSystemEvent($event, $data = [])
    {
        return $this->info('system', $event, $data);
    }

    /**
     * Log user activities
     */
    public function logUserActivity($activity, $userId = null, $data = [])
    {
        $context = $userId ? ['user_id' => $userId] : [];
        return $this->info('user', $activity, $data, $context);
    }

    /**
     * Log API calls
     */
    public function logApiCall($endpoint, $method, $responseTime = null, $statusCode = null, $data = [])
    {
        $logData = array_merge($data, [
            'endpoint' => $endpoint,
            'method' => $method,
            'response_time_ms' => $responseTime,
            'status_code' => $statusCode
        ]);

        return $this->info('api', 'API Call', $logData);
    }

    /**
     * Log performance metrics
     */
    public function logPerformance($metric, $value, $unit = 'ms', $data = [])
    {
        $logData = array_merge($data, [
            'metric' => $metric,
            'value' => $value,
            'unit' => $unit
        ]);

        return $this->info('performance', 'Performance Metric', $logData);
    }

    /**
     * Log security events
     */
    public function logSecurityEvent($event, $severity = 'medium', $data = [])
    {
        $logData = array_merge($data, [
            'severity' => $severity,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);

        $level = $severity === 'high' ? 'ERROR' : 'WARNING';
        return $this->log('security', $level, $event, $logData);
    }

    /**
     * Get logs for a specific date and type
     */
    public function getLogs($date, $type = null, $limit = 100)
    {
        $logs = [];

        if ($type) {
            $logFile = $this->getLogFilePath($type, $date);
            if (file_exists($logFile)) {
                $logs = $this->readLogFile($logFile, $limit);
            }
        } else {
            // Get from general log
            $generalLogFile = $this->baseLogDir . $date . '/general.log';
            if (file_exists($generalLogFile)) {
                $logs = $this->readLogFile($generalLogFile, $limit);
            }
        }

        return $logs;
    }

    /**
     * Get log statistics for a date range
     */
    public function getLogStats($startDate, $endDate = null)
    {
        if (!$endDate) {
            $endDate = $startDate;
        }

        $stats = [
            'total_logs' => 0,
            'by_type' => [],
            'by_level' => [],
            'date_range' => [$startDate, $endDate]
        ];

        $currentDate = $startDate;
        while ($currentDate <= $endDate) {
            $dateDir = $this->baseLogDir . $currentDate;

            if (is_dir($dateDir)) {
                foreach ($this->logTypes as $type => $description) {
                    $logFile = $this->getLogFilePath($type, $currentDate);
                    if (file_exists($logFile)) {
                        $logs = $this->readLogFile($logFile);
                        $count = count($logs);

                        $stats['total_logs'] += $count;
                        $stats['by_type'][$type] = ($stats['by_type'][$type] ?? 0) + $count;

                        foreach ($logs as $log) {
                            $level = $log['level'] ?? 'UNKNOWN';
                            $stats['by_level'][$level] = ($stats['by_level'][$level] ?? 0) + 1;
                        }
                    }
                }
            }

            $currentDate = date('Y-m-d', strtotime($currentDate . ' +1 day'));
        }

        return $stats;
    }

    /**
     * Clean up old logs
     */
    public function cleanupLogs($daysToKeep = 30)
    {
        $cutoffDate = date('Y-m-d', strtotime("-$daysToKeep days"));
        $deletedCount = 0;

        if (is_dir($this->baseLogDir)) {
            $directories = scandir($this->baseLogDir);

            foreach ($directories as $dir) {
                if ($dir === '.' || $dir === '..') continue;

                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dir) && $dir < $cutoffDate) {
                    $fullPath = $this->baseLogDir . $dir;
                    if (is_dir($fullPath)) {
                        $this->deleteDirectory($fullPath);
                        $deletedCount++;
                    }
                }
            }
        }

        return $deletedCount;
    }

    /**
     * Private helper methods
     */
    private function ensureLogDirectory()
    {
        $dateDir = $this->baseLogDir . date('Y-m-d');
        if (!is_dir($dateDir)) {
            mkdir($dateDir, 0755, true);
        }
    }

    private function getLogFilePath($type, $date = null)
    {
        if (!$date) {
            $date = date('Y-m-d');
        }
        return $this->baseLogDir . $date . '/' . $type . '.log';
    }

    private function writeLog($type, $logEntry)
    {
        $logFile = $this->getLogFilePath($type);
        $logLine = json_encode($logEntry) . "\n";

        return file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX) !== false;
    }

    private function writeGeneralLog($logEntry)
    {
        $generalLogFile = $this->baseLogDir . date('Y-m-d') . '/general.log';
        $logLine = json_encode($logEntry) . "\n";

        return file_put_contents($generalLogFile, $logLine, FILE_APPEND | LOCK_EX) !== false;
    }

    private function handleCriticalLog($logEntry)
    {
        // Write to critical errors file
        $criticalLogFile = $this->baseLogDir . date('Y-m-d') . '/critical.log';
        $logLine = json_encode($logEntry) . "\n";
        file_put_contents($criticalLogFile, $logLine, FILE_APPEND | LOCK_EX);

        // Send email notification if configured
        $this->sendCriticalAlert($logEntry);
    }

    private function sendCriticalAlert($logEntry)
    {
        // Placeholder for email/SMS alerts
        // Can be implemented based on requirements
        error_log("CRITICAL ALERT: " . $logEntry['message']);
    }

    private function readLogFile($logFile, $limit = null)
    {
        if (!file_exists($logFile)) {
            return [];
        }

        $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($limit) {
            $lines = array_slice($lines, -$limit);
        }

        $logs = [];
        foreach ($lines as $line) {
            $decoded = json_decode($line, true);
            if ($decoded) {
                $logs[] = $decoded;
            }
        }

        return array_reverse($logs); // Most recent first
    }

    private function getDefaultContext()
    {
        return [
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 200),
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
            'request_method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
            'server_name' => $_SERVER['SERVER_NAME'] ?? 'unknown'
        ];
    }

    private function getSessionId()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['logger_session_id'])) {
            $_SESSION['logger_session_id'] = uniqid('log_', true);
        }

        return $_SESSION['logger_session_id'];
    }

    private function getRequestId()
    {
        static $requestId = null;

        if ($requestId === null) {
            $requestId = uniqid('req_', true);
        }

        return $requestId;
    }

    private function deleteDirectory($dir)
    {
        if (!is_dir($dir)) {
            return false;
        }

        $files = array_diff(scandir($dir), ['.', '..']);

        foreach ($files as $file) {
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }

        return rmdir($dir);
    }
}

// Global logger instance
$GLOBALS['chatbot_logger'] = new GeneralLogger();

/**
 * Convenience functions for global access
 */
function logInfo($type, $message, $data = [], $context = [])
{
    return $GLOBALS['chatbot_logger']->info($type, $message, $data, $context);
}

function logWarning($type, $message, $data = [], $context = [])
{
    return $GLOBALS['chatbot_logger']->warning($type, $message, $data, $context);
}

function logError($type, $message, $data = [], $context = [])
{
    return $GLOBALS['chatbot_logger']->error($type, $message, $data, $context);
}

function logDebug($type, $message, $data = [], $context = [])
{
    return $GLOBALS['chatbot_logger']->debug($type, $message, $data, $context);
}

function logSystemEvent($event, $data = [])
{
    return $GLOBALS['chatbot_logger']->logSystemEvent($event, $data);
}

function logUserActivity($activity, $userId = null, $data = [])
{
    return $GLOBALS['chatbot_logger']->logUserActivity($activity, $userId, $data);
}

function logApiCall($endpoint, $method, $responseTime = null, $statusCode = null, $data = [])
{
    return $GLOBALS['chatbot_logger']->logApiCall($endpoint, $method, $responseTime, $statusCode, $data);
}

function logPerformance($metric, $value, $unit = 'ms', $data = [])
{
    return $GLOBALS['chatbot_logger']->logPerformance($metric, $value, $unit, $data);
}

function logSecurityEvent($event, $severity = 'medium', $data = [])
{
    return $GLOBALS['chatbot_logger']->logSecurityEvent($event, $severity, $data);
}
