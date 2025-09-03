<?php

/**
 * Lead Capture Endpoint for Embeddable Chatbot
 * Handles lead information submission from the embeddable widget
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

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

require_once 'config.php';
require_once 'chatbot_data/lead_storage.php';

try {
    // Get JSON input
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        throw new Exception('Invalid JSON data');
    }

    // Validate required fields
    if (!isset($data['name']) || !isset($data['mobile'])) {
        throw new Exception('Name and mobile are required');
    }

    $name = trim($data['name']);
    $mobile = trim($data['mobile']);

    if (empty($name) || empty($mobile)) {
        throw new Exception('Name and mobile cannot be empty');
    }

    // Initialize lead storage
    $leadStorage = new LeadStorage();

    // Validate mobile number
    $mobileValidation = $leadStorage->validateIndianMobile($mobile);

    if (!$mobileValidation['valid']) {
        throw new Exception('Invalid mobile number format');
    }

    // Generate or get session ID
    session_start();
    $sessionId = session_id();
    if (empty($sessionId)) {
        $sessionId = 'chatbot_' . uniqid() . '.' . microtime(true);
    }

    // Get client info
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';

    // Store the lead
    $leadStored = $leadStorage->storeLead(
        $sessionId,
        $name,
        $mobileValidation['formatted'],
        $ipAddress,
        $userAgent
    );

    if ($leadStored) {
        echo json_encode([
            'success' => true,
            'message' => 'Lead captured successfully',
            'data' => [
                'name' => $name,
                'mobile' => $mobileValidation['formatted'],
                'session_id' => $sessionId
            ]
        ]);
    } else {
        throw new Exception('Failed to store lead information');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
