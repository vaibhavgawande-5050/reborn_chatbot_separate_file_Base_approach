<?php

/**
 * Lead Capture Endpoint (v2)
 * Enhanced with comprehensive logging
 */

require_once 'general_logger.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, X-Client-ID, X-Session-ID, X-Widget-Version');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

function validateIndianMobile($mobile)
{
    $cleanMobile = preg_replace('/[^0-9]/', '', $mobile);

    if (strlen($cleanMobile) === 10 && preg_match('/^[6-9][0-9]{9}$/', $cleanMobile)) {
        return [
            'valid' => true,
            'formatted' => '+91' . $cleanMobile,
            'message' => 'Valid mobile number'
        ];
    }

    return [
        'valid' => false,
        'message' => 'Invalid mobile number format'
    ];
}

function getDeviceInfo()
{
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $deviceType = 'Desktop';

    if (preg_match('/Mobile|Android|iPhone|iPad/i', $userAgent)) {
        $deviceType = 'Mobile';
    } elseif (preg_match('/Tablet|iPad/i', $userAgent)) {
        $deviceType = 'Tablet';
    }

    return [
        'type' => $deviceType,
        'user_agent' => substr($userAgent, 0, 200),
        'detected_at' => date('Y-m-d H:i:s')
    ];
}

function logLeadActivity($message, $data = [])
{
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'message' => $message,
        'data' => $data,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 100)
    ];

    $logDir = '../../chatbot_data/logs/' . date('Y-m-d');
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $logFile = $logDir . '/lead_activity.log';
    file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
}

try {
    // Get JSON input
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        throw new Exception('Invalid JSON data');
    }

    logLeadActivity('Lead capture request received', $data);
    logApiCall('/api/v2/lead.php', 'POST', null, null, ['action' => 'lead_capture_request']);

    // Validate required fields
    if (!isset($data['name']) || !isset($data['mobile'])) {
        throw new Exception('Name and mobile are required');
    }

    $name = trim($data['name']);
    $mobile = trim($data['mobile']);
    $sessionId = $data['session_id'] ?? '';
    $clientId = $data['client_id'] ?? 'demo';

    if (empty($name) || empty($mobile)) {
        throw new Exception('Name and mobile cannot be empty');
    }

    // Validate name
    if (strlen($name) < 2) {
        throw new Exception('Name must be at least 2 characters');
    }

    if (!preg_match('/^[a-zA-Z\s]+$/', $name)) {
        throw new Exception('Name can only contain letters and spaces');
    }

    // Validate mobile number
    $mobileValidation = validateIndianMobile($mobile);
    if (!$mobileValidation['valid']) {
        throw new Exception('Invalid mobile number: ' . $mobileValidation['message']);
    }

    // Enhanced lead data structure based on lead_capture.php patterns
    $leadData = [
        'id' => uniqid('lead_', true),
        'timestamp' => date('Y-m-d H:i:s'),
        'session_id' => $sessionId,
        'client_id' => $clientId,
        'name' => $name,
        'mobile' => $mobileValidation['formatted'],
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'source' => 'widget_v2',
        'status' => 'new',
        'created_at' => date('Y-m-d H:i:s'),
        'device_info' => getDeviceInfo(),
        'referrer' => $_SERVER['HTTP_REFERER'] ?? 'direct'
    ];

    // Enhanced directory structure based on book_appointment.php patterns
    $baseDir = '../../chatbot_data/leads/';
    $dateDir = $baseDir . date('Y-m-d');

    // Ensure base directory exists first
    if (!is_dir($baseDir)) {
        if (!mkdir($baseDir, 0755, true)) {
            throw new Exception('Failed to create leads base directory');
        }
    }

    // Create daily folder
    if (!is_dir($dateDir)) {
        if (!mkdir($dateDir, 0755, true)) {
            throw new Exception('Failed to create daily leads directory');
        }
    }

    // Save individual lead file
    $leadFile = $dateDir . '/lead_' . $leadData['id'] . '.json';
    if (!file_put_contents($leadFile, json_encode($leadData, JSON_PRETTY_PRINT))) {
        throw new Exception('Failed to save lead data');
    }

    // Maintain master index like book_appointment.php
    $indexFile = $baseDir . 'leads_index.json';
    $leads = [];

    if (file_exists($indexFile)) {
        $leads = json_decode(file_get_contents($indexFile), true) ?? [];
    }

    $leads[] = [
        'id' => $leadData['id'],
        'date' => date('Y-m-d'),
        'name' => $leadData['name'],
        'mobile' => $leadData['mobile'],
        'created_at' => $leadData['created_at'],
        'file_path' => $leadFile,
        'session_id' => $leadData['session_id'],
        'client_id' => $leadData['client_id']
    ];

    // Keep only last 1000 leads in index
    if (count($leads) > 1000) {
        $leads = array_slice($leads, -1000);
    }

    file_put_contents($indexFile, json_encode($leads, JSON_PRETTY_PRINT));

    // Also log to daily leads file for quick access
    $leadsLog = $dateDir . '/leads.log';
    file_put_contents($leadsLog, json_encode($leadData) . "\n", FILE_APPEND | LOCK_EX);

    logLeadActivity('Lead captured successfully', [
        'lead_id' => $leadData['id'],
        'name' => $name,
        'mobile' => $mobileValidation['formatted']
    ]);

    logUserActivity('Lead captured', $leadData['id'], [
        'name' => $name,
        'mobile' => $mobileValidation['formatted'],
        'source' => 'widget_v2'
    ]);

    logApiCall('/api/v2/lead.php', 'POST', null, 200, ['action' => 'lead_capture_success']);

    echo json_encode([
        'success' => true,
        'message' => 'Lead captured successfully',
        'data' => [
            'lead_id' => $leadData['id'],
            'session_id' => $sessionId,
            'name' => $name,
            'mobile' => $mobileValidation['formatted']
        ],
        'timestamp' => date('c')
    ]);
} catch (Exception $e) {
    logLeadActivity('Lead capture error', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);

    logError('api', 'Lead capture failed: ' . $e->getMessage(), [
        'endpoint' => '/api/v2/lead.php',
        'input_data' => $data ?? null
    ]);

    logApiCall('/api/v2/lead.php', 'POST', null, 400, ['action' => 'lead_capture_error']);

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('c')
    ]);
}
