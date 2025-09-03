<?php

/**
 * Comprehensive Logging System for Chatbot
 * Handles Turnstile, PHP errors, Gemini errors, device info, and session logs
 */

class ChatbotLogger
{
    private $baseDir;
    private $logTypes = [
        'turnstile' => 'turnstile_logs',
        'php_errors' => 'php_errors',
        'gemini_errors' => 'gemini_errors',
        'device_info' => 'device_logs',
        'session' => 'session_logs',
        'api_errors' => 'api_errors',
        'security' => 'security_logs',
        'performance' => 'performance_logs'
    ];

    public function __construct($baseDir = null)
    {
        $this->baseDir = $baseDir ?: dirname(dirname(__DIR__)) . '/chatbot_data/logs';
        $this->ensureDirectories();
    }

    private function ensureDirectories()
    {
        if (!is_dir($this->baseDir)) {
            mkdir($this->baseDir, 0755, true);
        }

        foreach ($this->logTypes as $type => $folder) {
            $dir = $this->baseDir . '/' . $folder;
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }
    }

    /**
     * Log Turnstile events
     */
    public function logTurnstile($event, $data = [])
    {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s T'),
            'event' => $event,
            'session_id' => $this->getSessionId(),
            'ip_address' => $this->getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'data' => $data
        ];

        $this->writeLog('turnstile', $logData);
    }

    /**
     * Log PHP errors
     */
    public function logPHPError($error, $file = '', $line = 0, $context = [])
    {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s T'),
            'error' => $error,
            'file' => $file,
            'line' => $line,
            'session_id' => $this->getSessionId(),
            'ip_address' => $this->getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
            'request_method' => $_SERVER['REQUEST_METHOD'] ?? '',
            'context' => $context,
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true)
        ];

        $this->writeLog('php_errors', $logData);
    }

    /**
     * Log Gemini API errors
     */
    public function logGeminiError($error, $httpCode = 0, $curlError = 0, $requestData = [])
    {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s T'),
            'error' => $error,
            'http_code' => $httpCode,
            'curl_error' => $curlError,
            'session_id' => $this->getSessionId(),
            'ip_address' => $this->getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'request_data' => $requestData,
            'api_key_length' => defined('GEMINI_API_KEY') ? strlen(GEMINI_API_KEY) : 0,
            'model' => defined('GEMINI_MODEL') ? GEMINI_MODEL : 'unknown'
        ];

        $this->writeLog('gemini_errors', $logData);
    }

    /**
     * Log device information
     */
    public function logDeviceInfo($deviceData, $event = 'device_detected')
    {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s T'),
            'event' => $event,
            'session_id' => $this->getSessionId(),
            'ip_address' => $this->getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'device_info' => $deviceData,
            'server_info' => [
                'php_version' => PHP_VERSION,
                'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
                'request_time' => $_SERVER['REQUEST_TIME'] ?? time()
            ]
        ];

        $this->writeLog('device_info', $logData);
    }

    /**
     * Log session events
     */
    public function logSession($event, $data = [])
    {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s T'),
            'event' => $event,
            'session_id' => $this->getSessionId(),
            'ip_address' => $this->getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'session_data' => $data,
            'cookies' => $_COOKIE ?? [],
            'headers' => $this->getRequestHeaders()
        ];

        $this->writeLog('session', $logData);
    }

    /**
     * Log API errors
     */
    public function logAPIError($endpoint, $error, $requestData = [], $responseData = [])
    {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s T'),
            'endpoint' => $endpoint,
            'error' => $error,
            'session_id' => $this->getSessionId(),
            'ip_address' => $this->getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'request_data' => $requestData,
            'response_data' => $responseData,
            'request_method' => $_SERVER['REQUEST_METHOD'] ?? '',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? ''
        ];

        $this->writeLog('api_errors', $logData);
    }

    /**
     * Log security events
     */
    public function logSecurity($event, $data = [])
    {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s T'),
            'event' => $event,
            'session_id' => $this->getSessionId(),
            'ip_address' => $this->getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'security_data' => $data,
            'request_headers' => $this->getRequestHeaders(),
            'server_vars' => [
                'REMOTE_ADDR' => $_SERVER['REMOTE_ADDR'] ?? '',
                'HTTP_X_FORWARDED_FOR' => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
                'HTTP_X_REAL_IP' => $_SERVER['HTTP_X_REAL_IP'] ?? ''
            ]
        ];

        $this->writeLog('security', $logData);
    }

    /**
     * Log performance metrics
     */
    public function logPerformance($event, $metrics = [])
    {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s T'),
            'event' => $event,
            'session_id' => $this->getSessionId(),
            'ip_address' => $this->getClientIP(),
            'metrics' => $metrics,
            'system_metrics' => [
                'memory_usage' => memory_get_usage(true),
                'peak_memory' => memory_get_peak_usage(true),
                'execution_time' => microtime(true) - ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true)),
                'load_average' => function_exists('sys_getloadavg') ? sys_getloadavg() : null
            ]
        ];

        $this->writeLog('performance', $logData);
    }

    /**
     * Write log to file
     */
    private function writeLog($type, $data)
    {
        if (!isset($this->logTypes[$type])) {
            return false;
        }

        $folder = $this->logTypes[$type];
        $filename = $this->baseDir . '/' . $folder . '/' . date('Y-m-d') . '.json';

        // Read existing logs
        $logs = [];
        if (file_exists($filename)) {
            $content = file_get_contents($filename);
            $logs = json_decode($content, true) ?? [];
        }

        // Add new log entry
        $logs[] = $data;

        // Keep only last 1000 entries per file to prevent huge files
        if (count($logs) > 1000) {
            $logs = array_slice($logs, -1000);
        }

        // Write back to file
        $result = file_put_contents($filename, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        if ($result === false) {
            error_log("Failed to write log to: $filename");
        }

        return $result !== false;
    }

    /**
     * Get session ID
     */
    private function getSessionId()
    {
        session_start();
        if (!isset($_SESSION['chatbot_session_id'])) {
            $_SESSION['chatbot_session_id'] = 'sess_' . date('Ymd_His') . '_' . uniqid();
        }
        return $_SESSION['chatbot_session_id'];
    }

    /**
     * Get client IP address
     */
    private function getClientIP()
    {
        $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];

        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                $ip = trim($ips[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }

    /**
     * Get request headers
     */
    private function getRequestHeaders()
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $header = str_replace('HTTP_', '', $key);
                $header = str_replace('_', '-', $header);
                $headers[$header] = $value;
            }
        }
        return $headers;
    }

    /**
     * Get log statistics
     */
    public function getLogStats($type = null, $date = null)
    {
        $date = $date ?: date('Y-m-d');
        $stats = [];

        $typesToCheck = $type ? [$type] : array_keys($this->logTypes);

        foreach ($typesToCheck as $logType) {
            if (!isset($this->logTypes[$logType])) continue;

            $folder = $this->logTypes[$logType];
            $filename = $this->baseDir . '/' . $folder . '/' . $date . '.json';

            if (file_exists($filename)) {
                $content = file_get_contents($filename);
                $logs = json_decode($content, true) ?? [];

                $stats[$logType] = [
                    'count' => count($logs),
                    'file_size' => filesize($filename),
                    'last_entry' => !empty($logs) ? end($logs)['timestamp'] : null
                ];
            } else {
                $stats[$logType] = [
                    'count' => 0,
                    'file_size' => 0,
                    'last_entry' => null
                ];
            }
        }

        return $stats;
    }

    /**
     * Clean old logs (older than specified days)
     */
    public function cleanOldLogs($daysToKeep = 30)
    {
        $cutoffDate = date('Y-m-d', strtotime("-{$daysToKeep} days"));
        $deletedFiles = [];

        foreach ($this->logTypes as $type => $folder) {
            $dir = $this->baseDir . '/' . $folder;
            if (!is_dir($dir)) continue;

            $files = glob($dir . '/*.json');
            foreach ($files as $file) {
                $filename = basename($file, '.json');
                if ($filename < $cutoffDate) {
                    if (unlink($file)) {
                        $deletedFiles[] = $file;
                    }
                }
            }
        }

        return $deletedFiles;
    }
}

// Global error handler for PHP errors
function chatbotErrorHandler($errno, $errstr, $errfile, $errline)
{
    global $chatbotLogger;

    if (!isset($chatbotLogger)) {
        $chatbotLogger = new ChatbotLogger();
    }

    $errorTypes = [
        E_ERROR => 'E_ERROR',
        E_WARNING => 'E_WARNING',
        E_PARSE => 'E_PARSE',
        E_NOTICE => 'E_NOTICE',
        E_CORE_ERROR => 'E_CORE_ERROR',
        E_CORE_WARNING => 'E_CORE_WARNING',
        E_COMPILE_ERROR => 'E_COMPILE_ERROR',
        E_COMPILE_WARNING => 'E_COMPILE_WARNING',
        E_USER_ERROR => 'E_USER_ERROR',
        E_USER_WARNING => 'E_USER_WARNING',
        E_USER_NOTICE => 'E_USER_NOTICE',
        E_STRICT => 'E_STRICT',
        E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
        E_DEPRECATED => 'E_DEPRECATED',
        E_USER_DEPRECATED => 'E_USER_DEPRECATED'
    ];

    $errorType = $errorTypes[$errno] ?? 'UNKNOWN';

    $chatbotLogger->logPHPError(
        "$errorType: $errstr",
        $errfile,
        $errline,
        [
            'error_number' => $errno,
            'error_type' => $errorType,
            'backtrace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5)
        ]
    );

    // Don't execute PHP internal error handler
    return true;
}

// Set error handler
set_error_handler('chatbotErrorHandler');

// Initialize global logger
$chatbotLogger = new ChatbotLogger();
