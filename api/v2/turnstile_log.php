<?php

/**
 * Turnstile Logging Endpoint
 * Handles client-side Turnstile events and logs them server-side
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Include logger
require_once 'logger.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        throw new Exception('Invalid JSON data');
    }

    global $chatbotLogger;
    if (!isset($chatbotLogger)) {
        $chatbotLogger = new ChatbotLogger();
    }

    // Extract Turnstile event data
    $event = $data['event'] ?? 'unknown';
    $eventData = $data['data'] ?? [];

    // Add additional context
    $eventData['client_timestamp'] = $data['timestamp'] ?? date('c');
    $eventData['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $eventData['referer'] = $_SERVER['HTTP_REFERER'] ?? '';

    // Log the Turnstile event
    $chatbotLogger->logTurnstile($event, $eventData);

    // Also log security event for important Turnstile events
    if (in_array($event, ['SUCCESS', 'ERROR', 'TIMEOUT', 'FALLBACK'])) {
        $chatbotLogger->logSecurity('turnstile_' . strtolower($event), $eventData);
    }

    // Log performance metrics for Turnstile loading
    if ($event === 'LOAD_TIME' && isset($eventData['load_time'])) {
        $chatbotLogger->logPerformance('turnstile_load', [
            'load_time_ms' => $eventData['load_time'],
            'device_type' => $eventData['device_type'] ?? 'unknown',
            'browser' => $eventData['browser'] ?? 'unknown'
        ]);
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Turnstile event logged successfully',
        'event' => $event,
        'timestamp' => date('c')
    ]);
} catch (Exception $e) {
    global $chatbotLogger;
    if (isset($chatbotLogger)) {
        $chatbotLogger->logAPIError(
            '/api/v2/turnstile_log',
            $e->getMessage(),
            $data ?? [],
            ['error' => $e->getMessage()]
        );
    }

    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to log Turnstile event',
        'error' => $e->getMessage()
    ]);
}
