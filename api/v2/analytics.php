<?php

/**
 * Analytics Endpoint (v2)
 * Simplified version for localhost testing
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, X-Client-ID, X-Session-ID, X-Widget-Version');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        // For beacon requests, data might be in raw format
        $data = ['event' => 'unknown', 'raw_data' => $input];
    }

    $event = $data['event'] ?? 'unknown';
    $clientId = $data['client_id'] ?? 'unknown';
    $sessionId = $data['session_id'] ?? 'unknown';
    $timestamp = $data['timestamp'] ?? date('c');

    // Create analytics entry
    $analyticsEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'event' => $event,
        'client_id' => $clientId,
        'session_id' => $sessionId,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'data' => $data
    ];

    // Create analytics directory
    $logDir = '../../chatbot_data/logs/' . date('Y-m-d');
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    // Log analytics
    $analyticsFile = $logDir . '/analytics.log';
    file_put_contents($analyticsFile, json_encode($analyticsEntry) . "\n", FILE_APPEND | LOCK_EX);

    // Return success response
    echo json_encode([
        'success' => true,
        'status' => 'logged',
        'event' => $event,
        'timestamp' => date('c')
    ]);
} catch (Exception $e) {
    // Log error but still return success to prevent client-side errors
    echo json_encode([
        'success' => true,
        'status' => 'error_logged',
        'timestamp' => date('c')
    ]);
}
