<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

function logAppointmentActivity($message, $data = [])
{
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'message' => $message,
        'data' => $data,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
    ];

    $logFile = 'chatbot_data/appointments/appointment_log.json';
    $logs = [];

    if (file_exists($logFile)) {
        $logs = json_decode(file_get_contents($logFile), true) ?? [];
    }

    $logs[] = $logEntry;

    // Keep only last 1000 entries
    if (count($logs) > 1000) {
        $logs = array_slice($logs, -1000);
    }

    file_put_contents($logFile, json_encode($logs, JSON_PRETTY_PRINT));
}

function validateAppointmentData($data)
{
    $errors = [];

    // Validate full name
    if (empty($data['full_name']) || strlen(trim($data['full_name'])) < 2) {
        $errors[] = 'Full name is required and must be at least 2 characters';
    }

    // Validate mobile number - Enhanced Indian mobile validation
    if (empty($data['mobile'])) {
        $errors[] = 'Mobile number is required';
    } else {
        $mobile = preg_replace('/[^0-9]/', '', $data['mobile']);
        if (strlen($mobile) !== 10) {
            $errors[] = 'Mobile number must be exactly 10 digits';
        } else if (!preg_match('/^[6-9][0-9]{9}$/', $mobile)) {
            $errors[] = 'Mobile number must start with 6, 7, 8, or 9 and be exactly 10 digits';
        }
    }

    // Validate email
    if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address';
    }

    // Validate date - Enhanced validation
    if (empty($data['appointment_date'])) {
        $errors[] = 'Appointment date is required';
    } else {
        $appointmentDate = DateTime::createFromFormat('Y-m-d', $data['appointment_date']);
        $today = new DateTime();
        $today->setTime(0, 0, 0);

        if (!$appointmentDate) {
            $errors[] = 'Invalid date format. Please use YYYY-MM-DD format';
        } else if ($appointmentDate < $today) {
            $errors[] = 'Cannot select past dates. Please choose today or a future date';
        } else {
            // Check if date is more than 30 days in future
            $maxDate = clone $today;
            $maxDate->add(new DateInterval('P30D'));
            if ($appointmentDate > $maxDate) {
                $errors[] = 'Appointments can only be booked up to 30 days in advance';
            }

            // Sunday appointments are now available - removed restriction
            // All days of the week are available for appointments
        }
    }

    return $errors;
}

function saveAppointment($data)
{
    try {
        // Create appointment data
        $appointmentData = [
            'id' => uniqid('apt_', true),
            'full_name' => trim($data['full_name']),
            'mobile' => preg_replace('/[^0-9]/', '', $data['mobile']),
            'email' => strtolower(trim($data['email'])),
            'appointment_date' => $data['appointment_date'],
            'created_at' => date('Y-m-d H:i:s'),
            'status' => 'pending',
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];

        // Create daily folder structure
        $appointmentDate = $data['appointment_date'];
        $dailyFolder = "chatbot_data/appointments/" . $appointmentDate;

        if (!is_dir($dailyFolder)) {
            if (!mkdir($dailyFolder, 0755, true)) {
                throw new Exception('Failed to create appointment directory');
            }
        }

        // Save appointment to daily folder
        $filename = $dailyFolder . '/appointment_' . $appointmentData['id'] . '.json';
        if (!file_put_contents($filename, json_encode($appointmentData, JSON_PRETTY_PRINT))) {
            throw new Exception('Failed to save appointment data');
        }

        // Also maintain a master index
        $indexFile = 'chatbot_data/appointments/appointments_index.json';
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
            'file_path' => $filename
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

        return $appointmentData;
    } catch (Exception $e) {
        logAppointmentActivity('Failed to save appointment', [
            'error' => $e->getMessage(),
            'data' => $data
        ]);
        throw $e;
    }
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);

        if (!$data) {
            throw new Exception('Invalid JSON data received');
        }

        logAppointmentActivity('Appointment booking request received', $data);

        // Validate appointment data
        $errors = validateAppointmentData($data);

        if (!empty($errors)) {
            echo json_encode([
                'success' => false,
                'errors' => $errors
            ]);
            exit;
        }

        // Save appointment
        $appointment = saveAppointment($data);

        echo json_encode([
            'success' => true,
            'message' => 'Appointment booked successfully! We will contact you soon to confirm.',
            'appointment_id' => $appointment['id'],
            'appointment_date' => $appointment['appointment_date']
        ]);
    } catch (Exception $e) {
        logAppointmentActivity('Appointment booking error', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);

        echo json_encode([
            'success' => false,
            'error' => 'Failed to book appointment. Please try again or call 9970702000.'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Only POST method allowed'
    ]);
}
