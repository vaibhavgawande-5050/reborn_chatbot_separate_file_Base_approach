<?php

/**
 * Appointment Booking Endpoint (v2)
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

// Configuration
define('DATA_DIR', '../../chatbot_data/');

// Logging function
function logMessage($message, $level = 'INFO')
{
    $timestamp = date('Y-m-d H:i:s T');
    $logEntry = "[$timestamp] [$level] $message";
    error_log($logEntry);
}

function getUserIP()
{
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function getSessionId()
{
    session_start();
    if (!isset($_SESSION['chatbot_session_id'])) {
        $_SESSION['chatbot_session_id'] = uniqid('chatbot_', true);
    }
    return $_SESSION['chatbot_session_id'];
}

function logAppointmentActivity($message, $data = [])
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

    $logFile = $logDir . '/appointment_activity.log';
    file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
}

function saveAppointment($appointmentData)
{
    $dataDir = DATA_DIR . 'appointments/';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0755, true);
    }

    $appointmentId = 'APT' . date('Ymd') . rand(1000, 9999);

    $appointment = [
        'appointment_id' => $appointmentId,
        'timestamp' => date('Y-m-d H:i:s'),
        'session_id' => getSessionId(),
        'name' => $appointmentData['full_name'] ?? $appointmentData['name'] ?? '',
        'mobile' => $appointmentData['mobile'] ?? '',
        'email' => $appointmentData['email'] ?? '',
        'appointment_date' => $appointmentData['appointment_date'] ?? '',
        'preferred_time' => $appointmentData['preferred_time'] ?? 'Not specified',
        'treatment_interest' => $appointmentData['treatment_interest'] ?? 'General consultation',
        'message' => $appointmentData['message'] ?? '',
        'status' => 'pending',
        'source' => 'chatbot_widget',
        'ip_address' => getUserIP(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
    ];

    $filename = $dataDir . date('Y-m-d') . '_appointments.json';
    $appointments = [];

    if (file_exists($filename)) {
        $appointments = json_decode(file_get_contents($filename), true) ?? [];
    }

    $appointments[] = $appointment;
    file_put_contents($filename, json_encode($appointments, JSON_PRETTY_PRINT));

    logMessage("Appointment booked: $appointmentId for " . $appointment['name'] . " (" . $appointment['mobile'] . ")");

    return $appointmentId;
}

function validateAppointmentData($data)
{
    $errors = [];

    // Validate full name
    if (empty($data['full_name']) || strlen(trim($data['full_name'])) < 2) {
        $errors[] = 'Full name is required and must be at least 2 characters';
    } elseif (!preg_match('/^[a-zA-Z\s]+$/', trim($data['full_name']))) {
        $errors[] = 'Name can only contain letters and spaces';
    }

    // Validate mobile number
    if (empty($data['mobile'])) {
        $errors[] = 'Mobile number is required';
    } else {
        $mobile = preg_replace('/[^0-9]/', '', $data['mobile']);
        if (strlen($mobile) !== 10) {
            $errors[] = 'Mobile number must be exactly 10 digits';
        } else if (!preg_match('/^[6-9][0-9]{9}$/', $mobile)) {
            $errors[] = 'Mobile number must start with 6, 7, 8, or 9';
        }
    }

    // Validate email
    if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address';
    }

    // Validate date
    if (empty($data['appointment_date'])) {
        $errors[] = 'Appointment date is required';
    } else {
        $appointmentDate = DateTime::createFromFormat('Y-m-d', $data['appointment_date']);
        $today = new DateTime();
        $today->setTime(0, 0, 0);

        if (!$appointmentDate) {
            $errors[] = 'Invalid date format';
        } else if ($appointmentDate < $today) {
            $errors[] = 'Cannot select past dates';
        } else {
            $maxDate = clone $today;
            $maxDate->add(new DateInterval('P30D'));
            if ($appointmentDate > $maxDate) {
                $errors[] = 'Appointments can only be booked up to 30 days in advance';
            }
        }
    }

    return $errors;
}

try {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        throw new Exception('Invalid JSON data received');
    }

    logAppointmentActivity('Appointment booking request received', $data);
    logApiCall('/api/v2/appointment.php', 'POST', null, null, ['action' => 'appointment_request']);

    // Validate appointment data
    $errors = validateAppointmentData($data);

    if (!empty($errors)) {
        echo json_encode([
            'success' => false,
            'errors' => $errors,
            'timestamp' => date('c')
        ]);
        exit;
    }

    // Create appointment data
    $appointmentData = [
        'id' => uniqid('apt_', true),
        'full_name' => trim($data['full_name']),
        'mobile' => preg_replace('/[^0-9]/', '', $data['mobile']),
        'email' => strtolower(trim($data['email'])),
        'appointment_date' => $data['appointment_date'],
        'session_id' => $data['session_id'] ?? '',
        'client_id' => $data['client_id'] ?? 'demo',
        'created_at' => date('Y-m-d H:i:s'),
        'status' => 'pending',
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'source' => 'widget_v2'
    ];

    // Enhanced directory structure with error handling
    $baseDir = '../../chatbot_data/appointments/';
    $appointmentDate = $data['appointment_date'];
    $dailyFolder = $baseDir . $appointmentDate;

    // Ensure base directory exists first
    if (!is_dir($baseDir)) {
        if (!mkdir($baseDir, 0755, true)) {
            throw new Exception('Failed to create appointments base directory');
        }
    }

    // Create daily folder
    if (!is_dir($dailyFolder)) {
        if (!mkdir($dailyFolder, 0755, true)) {
            throw new Exception('Failed to create daily appointments directory');
        }
    }

    // Save appointment to daily folder
    $filename = $dailyFolder . '/appointment_' . $appointmentData['id'] . '.json';
    file_put_contents($filename, json_encode($appointmentData, JSON_PRETTY_PRINT));

    // Also maintain a master index
    $indexFile = '../../chatbot_data/appointments/appointments_index.json';
    $appointments = [];

    if (file_exists($indexFile)) {
        $appointments = json_decode(file_get_contents($indexFile), true) ?? [];
    }

    $appointments[] = [
        'id' => $appointmentData['id'],
        'date' => $appointmentDate,
        'name' => $appointmentData['full_name'],
        'mobile' => $appointmentData['mobile'],
        'email' => $appointmentData['email'],
        'created_at' => $appointmentData['created_at'],
        'file_path' => $filename,
        'session_id' => $appointmentData['session_id'],
        'client_id' => $appointmentData['client_id']
    ];

    // Keep only last 1000 appointments in index
    if (count($appointments) > 1000) {
        $appointments = array_slice($appointments, -1000);
    }

    file_put_contents($indexFile, json_encode($appointments, JSON_PRETTY_PRINT));

    logAppointmentActivity('Appointment booked successfully', [
        'appointment_id' => $appointmentData['id'],
        'date' => $appointmentDate,
        'name' => $appointmentData['full_name'],
        'mobile' => $appointmentData['mobile']
    ]);

    logUserActivity('Appointment booked', $appointmentData['id'], [
        'name' => $appointmentData['full_name'],
        'mobile' => $appointmentData['mobile'],
        'date' => $appointmentDate,
        'source' => 'widget_v2'
    ]);

    logApiCall('/api/v2/appointment.php', 'POST', null, 200, ['action' => 'appointment_success']);

    echo json_encode([
        'success' => true,
        'message' => 'Appointment booked successfully! We will contact you soon to confirm.',
        'appointment_id' => $appointmentData['id'],
        'appointment_date' => $appointmentData['appointment_date'],
        'data' => [
            'id' => $appointmentData['id'],
            'name' => $appointmentData['full_name'],
            'mobile' => $appointmentData['mobile'],
            'email' => $appointmentData['email'],
            'date' => $appointmentData['appointment_date'],
            'status' => $appointmentData['status']
        ],
        'timestamp' => date('c')
    ]);
} catch (Exception $e) {
    logAppointmentActivity('Appointment booking error', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);

    logError('api', 'Appointment booking failed: ' . $e->getMessage(), [
        'endpoint' => '/api/v2/appointment.php',
        'input_data' => $data ?? null
    ]);

    logApiCall('/api/v2/appointment.php', 'POST', null, 400, ['action' => 'appointment_error']);

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to book appointment. Please try again or call 9970702000.',
        'timestamp' => date('c')
    ]);
}
