<?php

/**
 * Simple PHP Development Server for Reborn Chatbot Widget
 * Usage: php -S localhost:80 server.php
 */

// Enable CORS for development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Client-ID, X-Session-ID, X-Widget-Version');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Get the requested URI
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Route API requests
if (strpos($uri, '/api/') === 0) {
    // Remove /api prefix and route to appropriate file
    $apiPath = substr($uri, 4);

    // Debug logging
    error_log("API Request: $uri -> $apiPath");

    switch ($apiPath) {
        case '/v2/config':
        case '/v2/config/demo':
            // Return demo configuration
            header('Content-Type: application/json');
            // Include v2 config to get Turnstile keys
            if (file_exists(__DIR__ . '/api/v2/config.php')) {
                include_once __DIR__ . '/api/v2/config.php';
            }

            echo json_encode([
                'status' => 'success',
                'client_id' => 'demo',
                'widget_config' => [
                    'theme' => 'dark',
                    'position' => 'bottom-right',
                    'autoOpen' => false,
                    'debugMode' => true
                ],
                'clinic_info' => [
                    'name' => 'Reborn Skin & Hair Clinics',
                    'phone' => '9970702000',
                    'email' => 'info@rebornclinics.com'
                ],
                'turnstile' => [
                    'site_key' => defined('TURNSTILE_SITE_KEY') ? TURNSTILE_SITE_KEY : '0x4AAAAAABup0A7zO-yJUoco',
                    'enabled' => true
                ],
                'environment' => 'development'
            ]);
            exit;

        case '/v2/chat':
            // Route to v2 chat API
            error_log("Routing to chat API");
            if (file_exists(__DIR__ . '/api/v2/chat.php')) {
                include __DIR__ . '/api/v2/chat.php';
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Chat API file not found']);
            }
            exit;

        case '/v2/appointment':
            // Route to v2 appointment API
            error_log("Routing to appointment API");
            if (file_exists(__DIR__ . '/api/v2/appointment.php')) {
                include __DIR__ . '/api/v2/appointment.php';
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Appointment API file not found']);
            }
            exit;

        case '/v2/lead':
            // Route to v2 lead API
            error_log("Routing to lead API");
            if (file_exists(__DIR__ . '/api/v2/lead.php')) {
                include __DIR__ . '/api/v2/lead.php';
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Lead API file not found']);
            }
            exit;

        case '/v2/analytics':
            // Route to v2 analytics API
            error_log("Routing to analytics API");
            if (file_exists(__DIR__ . '/api/v2/analytics.php')) {
                include __DIR__ . '/api/v2/analytics.php';
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Analytics API file not found']);
            }
            exit;

        case '/v2/reset':
            // Reset user session and verification
            session_start();
            session_destroy();

            // Clear any cookies
            if (isset($_COOKIE['turnstile_verified'])) {
                setcookie('turnstile_verified', '', time() - 3600, '/');
            }
            if (isset($_COOKIE['chatbot_session'])) {
                setcookie('chatbot_session', '', time() - 3600, '/');
            }

            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'success',
                'message' => 'User session and verification reset successfully',
                'cleared' => [
                    'session' => 'destroyed',
                    'turnstile_cookie' => 'cleared',
                    'chatbot_cookie' => 'cleared'
                ],
                'timestamp' => date('c')
            ]);
            exit;

        case '/v2/turnstile_log':
            // Turnstile logging endpoint
            if (file_exists(__DIR__ . '/api/v2/turnstile_log.php')) {
                include __DIR__ . '/api/v2/turnstile_log.php';
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Turnstile log endpoint not found']);
            }
            exit;

        case '/v2/debug':
            // Debug endpoint
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'success',
                'message' => 'API routing is working!',
                'uri' => $uri,
                'apiPath' => $apiPath,
                'timestamp' => date('c'),
                'files_exist' => [
                    'chat' => file_exists(__DIR__ . '/api/v2/chat.php'),
                    'lead' => file_exists(__DIR__ . '/api/v2/lead.php'),
                    'appointment' => file_exists(__DIR__ . '/api/v2/appointment.php'),
                    'analytics' => file_exists(__DIR__ . '/api/v2/analytics.php')
                ]
            ]);
            exit;

        default:
            error_log("Unknown API endpoint: $apiPath");
            http_response_code(404);
            echo json_encode([
                'error' => 'API endpoint not found',
                'requested_path' => $apiPath,
                'available_endpoints' => [
                    '/v2/config/demo',
                    '/v2/chat',
                    '/v2/lead',
                    '/v2/appointment',
                    '/v2/analytics',
                    '/v2/debug'
                ]
            ]);
            exit;
    }
}

// Serve static files
$filePath = __DIR__ . $uri;

// Security check - prevent directory traversal
if (strpos(realpath($filePath), __DIR__) !== 0) {
    http_response_code(403);
    echo 'Access denied';
    exit;
}

// Serve the file if it exists
if (file_exists($filePath) && is_file($filePath)) {
    // Set appropriate content type
    $extension = pathinfo($filePath, PATHINFO_EXTENSION);
    $mimeTypes = [
        'html' => 'text/html',
        'css' => 'text/css',
        'js' => 'application/javascript',
        'json' => 'application/json',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'ico' => 'image/x-icon'
    ];

    if (isset($mimeTypes[$extension])) {
        header('Content-Type: ' . $mimeTypes[$extension]);
    }

    readfile($filePath);
    exit;
}

// Default to index.html for SPA routing
if (file_exists(__DIR__ . '/index.html')) {
    header('Content-Type: text/html');
    readfile(__DIR__ . '/index.html');
} else {
    http_response_code(404);
    echo '404 - File not found';
}
