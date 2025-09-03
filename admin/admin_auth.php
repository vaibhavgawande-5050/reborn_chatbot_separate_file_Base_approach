<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type');

// Load configuration
require_once 'config.php';

// Session management functions
function setAdminSession($username) {
    $_SESSION['admin_authenticated'] = true;
    $_SESSION['admin_username'] = $username;
    $_SESSION['admin_login_time'] = time();
    $_SESSION['admin_last_activity'] = time();
}

function isAdminAuthenticated() {
    if (!isset($_SESSION['admin_authenticated']) || !$_SESSION['admin_authenticated']) {
        return false;
    }
    
    // Check session timeout (24 hours)
    $sessionTimeout = 24 * 60 * 60; // 24 hours in seconds
    if (isset($_SESSION['admin_login_time']) && (time() - $_SESSION['admin_login_time']) > $sessionTimeout) {
        clearAdminSession();
        return false;
    }
    
    // Update last activity
    $_SESSION['admin_last_activity'] = time();
    return true;
}

function clearAdminSession() {
    unset($_SESSION['admin_authenticated']);
    unset($_SESSION['admin_username']);
    unset($_SESSION['admin_login_time']);
    unset($_SESSION['admin_last_activity']);
}

function getSessionInfo() {
    if (!isAdminAuthenticated()) {
        return null;
    }
    
    return [
        'username' => $_SESSION['admin_username'],
        'login_time' => $_SESSION['admin_login_time'],
        'last_activity' => $_SESSION['admin_last_activity'],
        'session_duration' => time() - $_SESSION['admin_login_time']
    ];
}

// Handle requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    
    switch ($action) {
        case 'login':
            $username = $input['username'] ?? '';
            $password = $input['password'] ?? '';
            
            if ($username === ADMIN_USERNAME && $password === ADMIN_PASSWORD) {
                setAdminSession($username);
                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful',
                    'session_info' => getSessionInfo()
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid username or password'
                ]);
            }
            break;
            
        case 'logout':
            clearAdminSession();
            echo json_encode([
                'success' => true,
                'message' => 'Logged out successfully'
            ]);
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Invalid action'
            ]);
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Check session status
    if (isAdminAuthenticated()) {
        echo json_encode([
            'authenticated' => true,
            'session_info' => getSessionInfo()
        ]);
    } else {
        echo json_encode([
            'authenticated' => false
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
}
?>
