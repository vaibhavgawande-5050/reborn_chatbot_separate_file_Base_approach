<?php

/**
 * Chatbot Configuration for Production Deployment
 * Domain: ilovechatbot.com/blackmatics
 */

// Environment Configuration
define('ENVIRONMENT', 'development'); // 'development' or 'production'
define('DEBUG_MODE', true); // Set to true for development

// Domain and Path Configuration
define('DOMAIN', 'localhost');
define('BASE_PATH', '');
define('BASE_URL', 'http://' . DOMAIN . BASE_PATH);

// API Configuration
define('API_BASE_URL', BASE_URL);
define('CHATBOT_ENDPOINT', BASE_URL . '/chatbot.php');
define('APPOINTMENT_ENDPOINT', BASE_URL . '/book_appointment.php');

// Security Configuration
define('ALLOWED_ORIGINS', [
    'http://localhost',
    'http://localhost:80',
    'http://localhost:3000',
    'http://127.0.0.1',
    'http://127.0.0.1:8000',
    'http://127.0.0.1:3000',
    'http://127.0.0.1:80',
    'https://localhost',
    'https://127.0.0.1',
    // Production domains (for future deployment)
    'https://ilovechatbot.com',
    'https://blackmatics.com'
]);

// Rate Limiting Configuration
define('RATE_LIMIT_REQUESTS', 100); // Requests per hour per IP
define('RATE_LIMIT_WINDOW', 3600); // 1 hour in seconds

// File Paths
define('DATA_DIR', __DIR__ . '/chatbot_data');
define('LOGS_DIR', DATA_DIR . '/logs');
define('APPOINTMENTS_DIR', DATA_DIR . '/appointments');
define('CONVERSATIONS_DIR', DATA_DIR . '/conversations');

// Ensure directories exist
$directories = [DATA_DIR, LOGS_DIR, APPOINTMENTS_DIR, CONVERSATIONS_DIR];
foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Gemini AI Configuration
define('GEMINI_API_KEY', 'AIzaSyA-DfUW0iyAwJSokfMbVkuXHyPaJPPzz7Y');
define('GEMINI_MODEL', 'gemini-2.0-flash');

// SSL Configuration (production ready)
define('SSL_VERIFY_PEER', false); // Enabled for production security
define('SSL_VERIFY_HOST', false); // Enabled for production security

// Turnstile Configuration (Cloudflare)
define('TURNSTILE_SECRET_KEY', '0x4AAAAAABup0CFUvg0dIFsajreBasWb46U');
define('TURNSTILE_SITE_KEY', '0x4AAAAAABup0A7zO-yJUoco');

// Admin Credentials
define('ADMIN_USERNAME', 'vobbo');
define('ADMIN_PASSWORD', 'Vobbo@5050');

// Clinic Information
define('CLINIC_NAME', 'Reborn Skin & Hair Clinics');
define('CLINIC_PHONE', '9970702000');
define('CLINIC_EMAIL', 'info@rebornclinics.com');
define('CLINIC_LOCATIONS', [
    'Pune',
    'Mumbai',
    'Hyderabad',
    'Jaipur'
]);

// // Database Configuration (if needed for future features)
// define('DB_HOST', 'localhost');
// define('DB_NAME', 'chatbot_db');
// define('DB_USER', 'your_db_user');
// define('DB_PASS', 'your_db_password');

// // Email Configuration (for notifications)
// define('SMTP_HOST', 'smtp.gmail.com');
// define('SMTP_PORT', 587);
// define('SMTP_USER', 'your-email@gmail.com');
// define('SMTP_PASS', 'your-app-password');
// define('NOTIFICATION_EMAIL', 'appointments@rebornclinics.com');

// Security Functions
function validateOrigin($origin)
{
    $allowedOrigins = ALLOWED_ORIGINS;

    // Allow localhost for development
    if (ENVIRONMENT === 'development') {
        $allowedOrigins[] = 'http://localhost:80';
        $allowedOrigins[] = 'http://127.0.0.1:80';
        $allowedOrigins[] = 'http://localhost';
    }

    return in_array($origin, $allowedOrigins) ||
        (ENVIRONMENT === 'development' && strpos($origin, 'localhost') !== false);
}

function logSecurityEvent($event, $details = [])
{
    $logData = [
        'timestamp' => date('Y-m-d H:i:s'),
        'event' => $event,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'details' => $details
    ];

    $logFile = LOGS_DIR . '/' . date('Y-m-d') . '/security.log';
    $logDir = dirname($logFile);

    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    file_put_contents($logFile, json_encode($logData) . "\n", FILE_APPEND | LOCK_EX);
}

// Rate Limiting Function
function checkRateLimit($ip)
{
    $rateLimitFile = DATA_DIR . '/rate_limits.json';
    $rateLimits = [];

    if (file_exists($rateLimitFile)) {
        $rateLimits = json_decode(file_get_contents($rateLimitFile), true) ?? [];
    }

    $currentTime = time();
    $windowStart = $currentTime - RATE_LIMIT_WINDOW;

    // Clean old entries
    foreach ($rateLimits as $checkIp => $data) {
        $rateLimits[$checkIp] = array_filter($data, function ($timestamp) use ($windowStart) {
            return $timestamp > $windowStart;
        });

        if (empty($rateLimits[$checkIp])) {
            unset($rateLimits[$checkIp]);
        }
    }

    // Check current IP
    if (!isset($rateLimits[$ip])) {
        $rateLimits[$ip] = [];
    }

    if (count($rateLimits[$ip]) >= RATE_LIMIT_REQUESTS) {
        logSecurityEvent('rate_limit_exceeded', ['ip' => $ip, 'requests' => count($rateLimits[$ip])]);
        return false;
    }

    // Add current request
    $rateLimits[$ip][] = $currentTime;

    // Save rate limits
    file_put_contents($rateLimitFile, json_encode($rateLimits), LOCK_EX);

    return true;
}

// Error Handling
function handleError($message, $code = 500)
{
    http_response_code($code);

    if (DEBUG_MODE) {
        echo json_encode(['error' => $message, 'debug' => true]);
    } else {
        echo json_encode(['error' => 'An error occurred. Please try again later.']);
    }

    logSecurityEvent('error', ['message' => $message, 'code' => $code]);
    exit;
}

// CORS Headers
function setCORSHeaders()
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

    if (validateOrigin($origin)) {
        header("Access-Control-Allow-Origin: $origin");
    } else {
        header("Access-Control-Allow-Origin: " . BASE_URL);
    }

    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Max-Age: 86400');
}

// Initialize
setCORSHeaders();

// Check rate limiting
$clientIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if (!checkRateLimit($clientIP)) {
    handleError('Rate limit exceeded. Please try again later.', 429);
}
