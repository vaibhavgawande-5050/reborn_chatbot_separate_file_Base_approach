<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Enable error logging with daily folder structure
ini_set('log_errors', 1);
$currentDate = date('Y-m-d');
$dailyLogDir = 'chatbot_data/logs/' . $currentDate;
if (!is_dir($dailyLogDir)) {
    mkdir($dailyLogDir, 0755, true);
}
ini_set('error_log', $dailyLogDir . '/php_errors.log');

// Load configuration
require_once 'config.php';
require_once 'chatbot_data/conversation_storage.php';
require_once 'chatbot_data/lead_storage.php';

// Initialize storage systems
$conversationStorage = new ConversationStorage();
$leadStorage = new LeadStorage();


// Enhanced logging function with device detection
function logMessage($message, $level = 'INFO')
{
    global $conversationStorage;

    $sessionInfo = [
        'session_id' => getSessionId(),
        'message_count' => getMessageCount(),
        'verified' => isVerified(),
        'ip' => getUserIP(),
        'device' => getDeviceInfo()
    ];

    // Log to organized storage
    $conversationStorage->logMessage($message, $level, $sessionInfo);

    // Also log to PHP error log as backup
    $timestamp = date('Y-m-d H:i:s T');
    $logEntry = "[$timestamp] [$level] Session: {$sessionInfo['session_id']} | Messages: {$sessionInfo['message_count']} | Verified: " . ($sessionInfo['verified'] ? 'Yes' : 'No') . " | IP: {$sessionInfo['ip']} | Device: {$sessionInfo['device']} | $message";
    error_log($logEntry);
}

// Device detection function for responsive logging
function getDeviceInfo()
{
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $deviceType = 'Desktop';
    $browser = 'Unknown';
    $os = 'Unknown';

    // Detect mobile devices
    if (preg_match('/Mobile|Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i', $userAgent)) {
        if (preg_match('/iPad/i', $userAgent)) {
            $deviceType = 'Tablet';
        } elseif (preg_match('/iPhone|iPod|Android.*Mobile|BlackBerry|IEMobile|Opera Mini/i', $userAgent)) {
            $deviceType = 'Mobile';
        }
    }

    // Detect browser
    if (preg_match('/Chrome/i', $userAgent)) {
        $browser = 'Chrome';
    } elseif (preg_match('/Firefox/i', $userAgent)) {
        $browser = 'Firefox';
    } elseif (preg_match('/Safari/i', $userAgent)) {
        $browser = 'Safari';
    } elseif (preg_match('/Edge/i', $userAgent)) {
        $browser = 'Edge';
    }

    // Detect OS (order matters - check mobile OS first)
    if (preg_match('/iPhone|iPad|iPod/i', $userAgent)) {
        $os = 'iOS';
    } elseif (preg_match('/Android/i', $userAgent)) {
        $os = 'Android';
    } elseif (preg_match('/Windows/i', $userAgent)) {
        $os = 'Windows';
    } elseif (preg_match('/Mac/i', $userAgent)) {
        $os = 'macOS';
    } elseif (preg_match('/Linux/i', $userAgent)) {
        $os = 'Linux';
    }

    return "$deviceType/$browser/$os";
}

// Get screen information from request headers or POST data
function getScreenInfo()
{
    // Try to get screen info from POST data (if sent by frontend)
    $input = json_decode(file_get_contents('php://input'), true);
    if (isset($input['screen_info'])) {
        $screen = $input['screen_info'];
        return $screen['width'] . 'x' . $screen['height'] . '@' . $screen['devicePixelRatio'] . 'x';
    }

    // Fallback to user agent analysis
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (preg_match('/Mobile/i', $userAgent)) {
        return 'Mobile-Screen';
    } elseif (preg_match('/Tablet|iPad/i', $userAgent)) {
        return 'Tablet-Screen';
    }

    return 'Desktop-Screen';
}

// Explain Turnstile error codes for better debugging
function getTurnstileErrorExplanation($errorCode)
{
    $explanations = [
        'missing-input-secret' => 'The secret parameter is missing',
        'invalid-input-secret' => 'The secret parameter is invalid or malformed',
        'missing-input-response' => 'The response parameter is missing',
        'invalid-input-response' => 'The response parameter is invalid or malformed',
        'bad-request' => 'The request is invalid or malformed',
        'timeout-or-duplicate' => 'The response is no longer valid (either too old or used already)',
        'internal-error' => 'An internal error happened while validating the response',
        'invalid-widget-id' => 'The widget ID extracted from the parsed site secret key was invalid',
        'invalid-parsed-secret' => 'The secret extracted from the parsed site secret key was invalid',
        'invalid-request' => 'The request was rejected because it was malformed',
        // Frontend error codes
        '600010' => 'Turnstile widget failed to load - network or script loading issue',
        '600020' => 'Turnstile widget initialization failed - DOM or configuration issue',
        '600030' => 'Turnstile challenge failed - user interaction or validation issue',
        '110100' => 'Turnstile widget timeout - challenge took too long to complete',
        '110110' => 'Turnstile widget error - general widget malfunction',
        '110200' => 'Turnstile network error - connectivity or API issue'
    ];

    return $explanations[$errorCode] ?? 'Unknown error code';
}

// Enhanced Anti-Bot Protection
class BotProtection
{

    public static function isLikelyBot($data)
    {
        // Check for rapid-fire requests
        if (self::isRequestTooFast()) {
            logMessage('Bot detected: Requests too fast', 'WARNING');
            return true;
        }

        // Check interaction data if provided
        if (isset($data['interaction_data'])) {
            $interaction = $data['interaction_data'];
            $messageCount = getMessageCount();

            // Red flags for bot behavior (more lenient thresholds)
            if (
                $messageCount > 10 &&
                $interaction['mouse_movements'] == 0 &&
                $interaction['key_presses'] < ($messageCount * 0.5)
            ) {
                logMessage('Bot detected: No human interaction patterns - Mouse: ' . $interaction['mouse_movements'] . ', Keys: ' . $interaction['key_presses'], 'WARNING');
                return true;
            }
        }

        // Check for suspicious patterns
        if (self::hasSuspiciousPatterns()) {
            logMessage('Bot detected: Suspicious timing patterns', 'WARNING');
            return true;
        }

        return false;
    }

    private static function isRequestTooFast()
    {
        $now = time();

        if (!isset($_SESSION['last_request_time'])) {
            $_SESSION['last_request_time'] = $now;
            return false;
        }

        $timeDiff = $now - $_SESSION['last_request_time'];
        $_SESSION['last_request_time'] = $now;

        // Must wait at least 0.5 seconds between requests (more lenient)
        return $timeDiff < 0.5;
    }

    private static function hasSuspiciousPatterns()
    {
        if (!isset($_SESSION['request_times'])) {
            $_SESSION['request_times'] = [];
        }

        $now = time();
        $_SESSION['request_times'][] = $now;

        // Keep only last 10 requests
        $_SESSION['request_times'] = array_slice($_SESSION['request_times'], -10);

        // Check if last 5 requests were too regular
        if (count($_SESSION['request_times']) >= 5) {
            $last5 = array_slice($_SESSION['request_times'], -5);
            $intervals = [];

            for ($i = 1; $i < count($last5); $i++) {
                $intervals[] = $last5[$i] - $last5[$i - 1];
            }

            // If all intervals are exactly the same and too short, likely a bot
            $avgInterval = array_sum($intervals) / count($intervals);
            if ($avgInterval < 1 && count(array_unique($intervals)) <= 1) {
                return true;
            }
        }

        // Too many requests in short time (increased limit)
        $recentRequests = array_filter($_SESSION['request_times'], function ($time) use ($now) {
            return ($now - $time) < 60; // Last minute
        });

        if (count($recentRequests) > 25) { // Increased from 15 to 25
            return true;
        }

        return false;
    }

    public static function applyRateLimit()
    {
        if (!isset($_SESSION['rate_limit_count'])) {
            $_SESSION['rate_limit_count'] = 0;
            $_SESSION['rate_limit_window'] = time();
        }

        // Reset counter every minute
        if (time() - $_SESSION['rate_limit_window'] > 60) {
            $_SESSION['rate_limit_count'] = 0;
            $_SESSION['rate_limit_window'] = time();
        }

        $_SESSION['rate_limit_count']++;

        // Allow max 20 messages per minute (increased from 10)
        if ($_SESSION['rate_limit_count'] > 20) {
            logMessage('Rate limit exceeded - Count: ' . $_SESSION['rate_limit_count'], 'WARNING');
            http_response_code(429);
            echo json_encode([
                'error' => 'Rate limit exceeded. Please slow down.',
                'rate_limited' => true,
                'session_id' => getSessionId(),
                'message_count' => getMessageCount(),
                'verified' => isVerified()
            ]);
            exit;
        }
    }
}

// Function to verify Turnstile token with comprehensive logging
function verifyTurnstileToken($token, $userIP = null)
{
    $deviceInfo = getDeviceInfo();
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $screenInfo = getScreenInfo();

    logMessage("Starting Turnstile verification - Token: " . (empty($token) ? 'Empty' : 'Present[' . substr($token, 0, 10) . '...]') . ", IP: " . ($userIP ?: 'N/A') . ", Screen: $screenInfo", 'INFO');

    if (empty($token)) {
        logMessage('Turnstile verification FAILED: Empty token provided - User may have disabled JavaScript or blocked Turnstile', 'ERROR');
        return false;
    }

    // Log token characteristics for debugging
    $tokenLength = strlen($token);
    $tokenStart = substr($token, 0, 8);
    logMessage("Turnstile token analysis - Length: $tokenLength chars, Starts with: $tokenStart", 'DEBUG');

    $postData = [
        'secret' => TURNSTILE_SECRET_KEY,
        'response' => $token
    ];

    if ($userIP) {
        $postData['remoteip'] = $userIP;
    }

    logMessage('Turnstile verification request prepared - Sending to Cloudflare API', 'DEBUG');

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($postData),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/x-www-form-urlencoded',
            'User-Agent: ChatbotPHP/1.0'
        ],
        CURLOPT_SSL_VERIFYPEER => SSL_VERIFY_PEER, // Configurable SSL peer verification
        CURLOPT_SSL_VERIFYHOST => SSL_VERIFY_HOST, // Configurable SSL host verification
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_VERBOSE => false
    ]);

    $startTime = microtime(true);
    $response = curl_exec($ch);
    $executionTime = round((microtime(true) - $startTime) * 1000, 2);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if (curl_errno($ch)) {
        $curlError = curl_error($ch);
        logMessage('Turnstile verification cURL error: ' . $curlError . ' (Code: ' . curl_errno($ch) . ')', 'ERROR');
        curl_close($ch);
        return false;
    }

    curl_close($ch);

    logMessage('Turnstile API response received - HTTP Code: ' . $httpCode . ', Response time: ' . $executionTime . 'ms', 'INFO');

    if ($httpCode !== 200) {
        logMessage('Turnstile verification failed with HTTP code: ' . $httpCode . ', Response: ' . substr($response, 0, 500), 'ERROR');
        return false;
    }

    $result = json_decode($response, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        logMessage('Turnstile verification JSON decode error: ' . json_last_error_msg() . ', Raw response: ' . substr($response, 0, 500), 'ERROR');
        return false;
    }

    logMessage('Turnstile verification result: ' . json_encode($result), 'DEBUG');

    $isSuccess = isset($result['success']) && $result['success'] === true;

    if ($isSuccess) {
        logMessage('✅ Turnstile verification SUCCESSFUL - User verified as human', 'SUCCESS');

        // Log detailed verification info
        $details = [];
        if (isset($result['challenge_ts'])) {
            $challengeTime = date('Y-m-d H:i:s', strtotime($result['challenge_ts']));
            $details[] = "Challenge completed at: $challengeTime";
        }
        if (isset($result['hostname'])) {
            $details[] = "Hostname: " . $result['hostname'];
        }
        if (isset($result['action'])) {
            $details[] = "Action: " . $result['action'];
        }
        if (isset($result['cdata'])) {
            $details[] = "Custom data: " . $result['cdata'];
        }

        if (!empty($details)) {
            logMessage('Turnstile verification details - ' . implode(', ', $details), 'DEBUG');
        }

        // Log device-specific success
        logMessage("Turnstile SUCCESS on $deviceInfo - Token verified in {$executionTime}ms", 'INFO');
    } else {
        $errorCodes = isset($result['error-codes']) ? implode(', ', $result['error-codes']) : 'Unknown error';
        logMessage("❌ Turnstile verification FAILED on $deviceInfo - Error codes: $errorCodes", 'ERROR');

        // Log detailed error analysis
        if (isset($result['error-codes'])) {
            foreach ($result['error-codes'] as $errorCode) {
                $errorExplanation = getTurnstileErrorExplanation($errorCode);
                logMessage("Turnstile error detail - Code: $errorCode, Meaning: $errorExplanation", 'ERROR');
            }
        }
    }

    return $isSuccess;
}

function getUserIP()
{
    $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];

    foreach ($ipKeys as $key) {
        if (isset($_SERVER[$key]) && !empty($_SERVER[$key])) {
            $ip = $_SERVER[$key];
            if (strpos($ip, ',') !== false) {
                $ip = trim(explode(',', $ip)[0]);
            }
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }
    }

    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// Enhanced conversation history management with persistent storage
function getConversationHistory()
{
    $sessionId = getSessionId();

    // Try to load from file first
    $historyFile = "chatbot_data/conversation_{$sessionId}.json";
    if (file_exists($historyFile)) {
        $fileHistory = json_decode(file_get_contents($historyFile), true);
        if ($fileHistory && is_array($fileHistory)) {
            $_SESSION['conversation_history'] = $fileHistory;
            return $fileHistory;
        }
    }

    // Fallback to session
    if (!isset($_SESSION['conversation_history'])) {
        $_SESSION['conversation_history'] = [];
    }
    return $_SESSION['conversation_history'];
}

function addToConversationHistory($userMessage, $botResponse, $userName = null)
{
    global $leadStorage;

    $sessionId = getSessionId();
    $timestamp = date('Y-m-d H:i:s');
    $messageId = uniqid('msg_', true);

    // Initialize if not exists
    if (!isset($_SESSION['conversation_history'])) {
        $_SESSION['conversation_history'] = [];
    }

    // Get user name if not provided
    if (!$userName) {
        $userName = $leadStorage->getLeadName($sessionId);
    }

    // Create conversation entry
    $conversationEntry = [
        'id' => $messageId,
        'user' => $userMessage,
        'assistant' => $botResponse,
        'timestamp' => $timestamp,
        'session_id' => $sessionId,
        'user_ip' => getUserIP(),
        'device_info' => getDeviceInfo(),
        'message_count' => getMessageCount(),
        'user_name' => $userName
    ];

    // Add to session
    $_SESSION['conversation_history'][] = $conversationEntry;

    // Keep last 50 messages in session (increased from 10)
    if (count($_SESSION['conversation_history']) > 50) {
        $_SESSION['conversation_history'] = array_slice($_SESSION['conversation_history'], -50);
    }

    // Save to persistent file
    saveConversationToFile($sessionId, $_SESSION['conversation_history']);

    // Also save to daily log file
    saveToDailyLog($conversationEntry);

    logMessage("Conversation saved - Message ID: {$messageId}, Session: {$sessionId}", 'INFO');
}

function saveConversationToFile($sessionId, $history)
{
    global $conversationStorage;

    try {
        // Save to organized storage (daily folders)
        $result = $conversationStorage->updateConversation($sessionId, $history);

        if ($result === false) {
            logMessage("Failed to save conversation to organized storage for session: {$sessionId}", 'ERROR');
            return false;
        }

        logMessage("Conversation saved successfully for session: {$sessionId}", 'DEBUG');
        return true;
    } catch (Exception $e) {
        logMessage("Exception saving conversation: " . $e->getMessage(), 'ERROR');
        return false;
    }
}

function saveToDailyLog($conversationEntry)
{
    global $conversationStorage;

    try {
        // Log the conversation entry
        $message = "Daily conversation entry: " . json_encode($conversationEntry, JSON_UNESCAPED_UNICODE);
        $conversationStorage->logMessage($message, 'CONVERSATION', [
            'session_id' => $conversationEntry['session_id'] ?? 'unknown',
            'message_count' => $conversationEntry['message_count'] ?? 0,
            'verified' => $conversationEntry['verified'] ?? false,
            'ip' => $conversationEntry['ip'] ?? 'unknown',
            'device' => $conversationEntry['device'] ?? 'unknown'
        ]);
    } catch (Exception $e) {
        logMessage("Exception saving to daily log: " . $e->getMessage(), 'ERROR');
    }
}

function loadConversationFromFile($sessionId)
{
    global $conversationStorage;

    try {
        // Try to load from organized storage (today first)
        $conversationData = $conversationStorage->getConversation($sessionId);

        if ($conversationData && isset($conversationData['conversation'])) {
            return is_array($conversationData['conversation']) ? $conversationData['conversation'] : [];
        }

        // Try previous days (last 7 days)
        for ($i = 1; $i <= 7; $i++) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $conversationData = $conversationStorage->getConversation($sessionId, $date);

            if ($conversationData && isset($conversationData['conversation'])) {
                return is_array($conversationData['conversation']) ? $conversationData['conversation'] : [];
            }
        }

        return [];
    } catch (Exception $e) {
        logMessage("Exception loading conversation: " . $e->getMessage(), 'ERROR');
        return [];
    }
}

function clearConversationHistory()
{
    $sessionId = getSessionId();

    // Clear session
    $_SESSION['conversation_history'] = [];

    // Archive the file instead of deleting
    $historyFile = "chatbot_data/conversation_{$sessionId}.json";
    if (file_exists($historyFile)) {
        $archiveFile = "chatbot_data/archived_conversation_{$sessionId}_" . date('Y-m-d_H-i-s') . ".json";
        rename($historyFile, $archiveFile);
        logMessage("Conversation history archived to: {$archiveFile}", 'INFO');
    }

    logMessage('Conversation history cleared for session: ' . $sessionId, 'INFO');
}

function getConversationStats($sessionId = null)
{
    if ($sessionId === null) {
        $sessionId = getSessionId();
    }

    $history = getConversationHistory();
    $totalMessages = count($history);
    $userMessages = 0;
    $botMessages = 0;

    foreach ($history as $entry) {
        if (!empty($entry['user'])) $userMessages++;
        if (!empty($entry['assistant'])) $botMessages++;
    }

    return [
        'session_id' => $sessionId,
        'total_exchanges' => $totalMessages,
        'user_messages' => $userMessages,
        'bot_messages' => $botMessages,
        'first_message' => $totalMessages > 0 ? $history[0]['timestamp'] : null,
        'last_message' => $totalMessages > 0 ? $history[$totalMessages - 1]['timestamp'] : null
    ];
}

function getSessionId()
{
    if (!isset($_SESSION['chatbot_session_id'])) {
        $_SESSION['chatbot_session_id'] = uniqid('chatbot_', true);
        logMessage('New session created: ' . $_SESSION['chatbot_session_id'], 'INFO');
    }
    return $_SESSION['chatbot_session_id'];
}

function getMessageCount()
{
    if (!isset($_SESSION['message_count'])) {
        $_SESSION['message_count'] = 0;
    }
    return $_SESSION['message_count'];
}

function incrementMessageCount()
{
    if (!isset($_SESSION['message_count'])) {
        $_SESSION['message_count'] = 0;
    }
    $_SESSION['message_count']++;
    return $_SESSION['message_count'];
}

function isVerified()
{
    $verified = isset($_SESSION['turnstile_verified']) && $_SESSION['turnstile_verified'] === true;

    // Check if verification has expired (24 hours)
    if ($verified && isset($_SESSION['verification_timestamp'])) {
        $verificationAge = time() - $_SESSION['verification_timestamp'];
        if ($verificationAge > 86400) { // 24 hours
            logMessage('Verification expired after ' . round($verificationAge / 3600, 2) . ' hours', 'INFO');
            setVerified(false);
            return false;
        }
    }

    return $verified;
}

function setVerified($status = true)
{
    $_SESSION['turnstile_verified'] = $status;
    if ($status) {
        $_SESSION['verification_timestamp'] = time();
        logMessage('User verification status set to: VERIFIED', 'INFO');
    } else {
        unset($_SESSION['verification_timestamp']);
        logMessage('User verification status set to: NOT VERIFIED', 'INFO');
    }
}

// Utility function to search treatments by keyword
function searchTreatments($clinicData, $keyword)
{
    $results = [];
    $keyword = strtolower($keyword);

    if (!isset($clinicData['treatments'])) {
        return $results;
    }

    foreach ($clinicData['treatments'] as $treatmentKey => $treatment) {
        $treatmentName = str_replace('_', ' ', $treatmentKey);

        // Check if keyword matches treatment name or overview
        if (
            strpos(strtolower($treatmentName), $keyword) !== false ||
            (isset($treatment['overview']) && strpos(strtolower($treatment['overview']), $keyword) !== false)
        ) {
            $results[$treatmentKey] = $treatment;
        }
    }

    return $results;
}

// Utility function to get doctor information
function getDoctorInfo($clinicData, $specialty = null)
{
    if (!isset($clinicData['doctors'])) {
        return [];
    }

    if ($specialty === null) {
        return $clinicData['doctors'];
    }

    $filteredDoctors = [];
    $specialty = strtolower($specialty);

    foreach ($clinicData['doctors'] as $doctor) {
        if (strpos(strtolower($doctor['specialty']), $specialty) !== false) {
            $filteredDoctors[] = $doctor;
        }
    }

    return $filteredDoctors;
}

// Utility function to get location information
function getLocationInfo($clinicData, $city = null)
{
    if (!isset($clinicData['locations_detailed'])) {
        return [];
    }

    if ($city === null) {
        return $clinicData['locations_detailed'];
    }

    $city = strtolower($city);
    return isset($clinicData['locations_detailed'][$city]) ?
        [$city => $clinicData['locations_detailed'][$city]] : [];
}

// Enhanced error handling with user-friendly messages
function handleApiError($error, $context = '', $userMessage = '')
{
    // Try to provide intelligent fallback responses based on user query
    $fallbackResponse = generateFallbackResponse($userMessage);

    if ($fallbackResponse) {
        logMessage('API Error in ' . $context . ': ' . $error . ' - Providing fallback response', 'WARNING');
        return $fallbackResponse;
    }

    // Default error messages based on error type
    $defaultMessage = "I'm experiencing some technical difficulties right now. Please try again in a moment.";

    if (strpos($error, 'timeout') !== false || strpos($error, 'TIMEOUT') !== false || strpos($error, 'resolve') !== false) {
        $defaultMessage = "⚠️ Connection timeout occurred. Please refresh the page and try again. 

For immediate assistance, contact us directly at 9970702000. Our expert team is available to help with all your queries about treatments, appointments, and pricing.";
    } elseif (strpos($error, 'network') !== false || strpos($error, 'connection') !== false) {
        $defaultMessage = "There seems to be a connectivity issue. Please check your connection and try again, or call us at +91-9876543210.";
    } elseif (strpos($error, 'rate limit') !== false || strpos($error, '429') !== false) {
        $defaultMessage = "Too many requests. Please wait a moment before trying again.";
    }

    logMessage('API Error in ' . $context . ': ' . $error, 'ERROR');
    return $defaultMessage;
}

function generateFallbackResponse($userMessage)
{
    if (empty($userMessage)) {
        return null;
    }

    $message = strtolower($userMessage);

    // Common queries with fallback responses
    if (strpos($message, 'tummy tuck') !== false || strpos($message, 'abdominoplasty') !== false) {
        return "I'm currently having technical difficulties, but I can tell you that Reborn Clinics offers various body contouring procedures. Please try refreshing the page and asking again.

For specific information about tummy tuck procedures, pricing, and consultation, please call us directly at 9970702000 or visit our website. Our expert doctors can provide detailed information about this procedure.";
    }

    if (strpos($message, 'appointment') !== false || strpos($message, 'book') !== false) {
        return "I'm experiencing technical issues right now, but you can easily book an appointment by calling us at +91-9876543210. Our team is available to schedule your consultation with our expert dermatologists. You can also visit our clinics in Mumbai, Pune, Delhi, or Bangalore.";
    }

    if (strpos($message, 'price') !== false || strpos($message, 'cost') !== false || strpos($message, 'fee') !== false) {
        return "I'm having connectivity issues at the moment, but for accurate pricing information on our treatments, please call +91-9876543210. Our team can provide detailed cost breakdowns and available packages for all our skin and hair treatments.";
    }

    if (strpos($message, 'location') !== false || strpos($message, 'address') !== false || strpos($message, 'clinic') !== false) {
        return "I'm experiencing technical difficulties, but I can tell you that Reborn Skin & Hair Clinics has locations in Mumbai, Pune, Delhi, and Bangalore. For exact addresses and directions, please call +91-9876543210 or visit our website.";
    }

    if (strpos($message, 'doctor') !== false || strpos($message, 'dermatologist') !== false) {
        return "I'm having system issues right now, but Reborn Clinics has experienced dermatologists and aesthetic specialists. For information about our doctors and their specialties, please call +91-9876543210 to speak with our team.";
    }

    if (strpos($message, 'acne') !== false || strpos($message, 'pimple') !== false) {
        return "I'm experiencing technical problems, but Reborn Clinics offers comprehensive acne treatments including advanced therapies. For detailed information about acne treatment options and pricing, please call +91-9876543210 to consult with our dermatologists.";
    }

    if (strpos($message, 'hair') !== false && (strpos($message, 'transplant') !== false || strpos($message, 'loss') !== false)) {
        return "I'm having connectivity issues, but Reborn Clinics specializes in hair transplant and hair loss treatments. For detailed information about our hair restoration procedures, pricing, and consultation, please call +91-9876543210.";
    }

    if (strpos($message, 'laser') !== false) {
        return "I'm experiencing technical difficulties, but Reborn Clinics offers various laser treatments for skin and hair. For specific information about laser procedures, please call +91-9876543210 to speak with our specialists.";
    }

    // Generic helpful fallback with refresh suggestion
    return "I'm currently experiencing technical difficulties and can't provide detailed information right now. Please try refreshing the page and asking again. 

For immediate assistance, you can reach Reborn Skin & Hair Clinics directly at 9970702000 for all your queries about treatments, appointments, and pricing. Our expert team is ready to help you with personalized consultation.";
}

function needsVerification($messageCount)
{
    // Require verification ONLY for the very first message if not already verified
    // Once verified, don't ask again unless expired (handled by isVerified())
    $needs = ($messageCount === 1) && !isVerified();
    if ($needs) {
        logMessage('Verification needed - First message requires Turnstile. Message count: ' . $messageCount . ', Currently verified: ' . (isVerified() ? 'Yes' : 'No'), 'DEBUG');
    }
    return $needs;
}

function callGeminiAPI($prompt, $clinicData, $conversationHistory = [])
{
    $ch = curl_init();

    // Build minimal context
    $context = "";
    if (isset($clinicData['clinic_info'])) {
        $info = $clinicData['clinic_info'];
        $context = "Contact: " . $info['contact_phone'] . " | Locations: " . implode(', ', $info['locations']);
    }

    $historyContext = "";
    if (!empty($conversationHistory)) {
        // Only include the last exchange for minimal context
        $lastExchange = end($conversationHistory);
        $historyContext = "\nLast topic: " . substr($lastExchange['user'], 0, 50) . "\n";
    }

    $userPrompt = is_array($prompt) ? json_encode($prompt) : $prompt;

    // Replace the $systemPrompt variable in your callGeminiAPI function with this optimized version:

    // Get current date and time for context
    date_default_timezone_set('Asia/Kolkata');
    $currentDateTime = date('l, F j, Y \a\t g:i A T');

    $systemPrompt = "You are a medical assistant for Reborn Skin & Hair Clinics. Today's date is {$currentDateTime}. If you have any skincare or hair-related concerns, we offer a range of treatments. Provide balanced, helpful responses (50-150 words).

DOCTORS:
• Dr. Shrikant Kogekar (MBBS, DVD) - Dermatologist & Venerologist
• Dr. Anviti Gupta (MBBS, MD, DNB) - Dermatology, Venereology & Leprology
• Dr. Sonu Radadiya (MBBS, DDV) - Dermatologist & Aesthetic Medicine
• Dr. Archana Rede (MBBS, MD) - Dermatologist
• Dr. Ashmeet Kaur (MDS) - Aesthetic Physician & Maxillofacial Surgeon
• Dr. Rahul Sharma (MDS) - Hair Transplant & Maxillofacial Surgeon
• Dr. Srujana Vanamala (MBBS) - Aesthetic Physician
• Dr. Kakollu Sravani (MBBS, MD) - Dermatology, Venereology & Leprology

TREATMENTS & PRICING:
• Acne: Laser ₹3,500-₹10,000, Chemical Peels ₹2,000-₹6,500, Microneedling ₹5,000-₹15,000
• Acne Scars: Laser ₹7,000-₹15,000, Microneedling ₹4,000-₹6,000, Fillers ₹12,000-₹20,000
• Hair Transplant: ₹50,000-₹2,00,000, PRP ₹4,000-₹7,000
• Mole Removal: Laser ₹2,000-₹5,000, Surgical ₹3,000-₹7,000
• Cyst Removal: ₹4,000-₹15,000

LOCATIONS: Pune (Baner, Karve Road, Koregaon Park), Mumbai, Hyderabad, Jaipur
CONTACT: 9970702000

RESPONSE RULES:
- Keep responses 50-150 words
- Include relevant pricing & sessions
- End with contact info";

    $fullPrompt = $systemPrompt . "\n" . $context . $historyContext . "\nUser: " . $userPrompt . "\nAssistant:";

    $data = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $fullPrompt]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'topK' => 40,
            'topP' => 0.95,
            'maxOutputTokens' => 300,
        ]
    ];

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . GEMINI_MODEL . ':generateContent?key=' . GEMINI_API_KEY;

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'User-Agent: RebornClinics-Chatbot/1.0'
        ],
        CURLOPT_SSL_VERIFYPEER => SSL_VERIFY_PEER,
        CURLOPT_SSL_VERIFYHOST => SSL_VERIFY_HOST,
        CURLOPT_TIMEOUT => 45,           // Increased total timeout
        CURLOPT_CONNECTTIMEOUT => 20,    // Increased connection timeout
        CURLOPT_DNS_CACHE_TIMEOUT => 300, // Cache DNS for 5 minutes
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        // Try IPv4 first to avoid IPv6 DNS issues
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        // TCP options for better connection reliability
        CURLOPT_TCP_KEEPALIVE => 1,
        CURLOPT_TCP_KEEPIDLE => 120,
        CURLOPT_TCP_KEEPINTVL => 60
    ]);

    // Retry mechanism with exponential backoff
    $maxRetries = 3;
    $baseDelay = 1; // seconds

    for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
        logMessage("API attempt $attempt/$maxRetries", 'DEBUG');

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_errno($ch);
        $curlErrorMsg = curl_error($ch);

        if ($curlError === 0 && $httpCode === 200) {
            // Success - parse response
            curl_close($ch);
            $result = json_decode($response, true);
            if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
                logMessage("API call successful on attempt $attempt", 'DEBUG');
                return $result['candidates'][0]['content']['parts'][0]['text'];
            } else {
                logMessage('Unexpected API response structure: ' . json_encode($result), 'WARNING');
                if ($attempt === $maxRetries) {
                    throw new Exception('Unexpected API response structure');
                }
            }
        } else {
            // Log the error
            $errorMsg = $curlError ? "cURL Error: $curlErrorMsg" : "HTTP Error: $httpCode";
            logMessage("API attempt $attempt failed: $errorMsg", 'WARNING');

            if ($attempt === $maxRetries) {
                curl_close($ch);
                throw new Exception($errorMsg);
            }

            // Wait before retry with exponential backoff
            $delay = $baseDelay * pow(2, $attempt - 1);
            logMessage("Retrying in {$delay} seconds...", 'DEBUG');
            sleep($delay);
        }
    }

    curl_close($ch);
    throw new Exception('All retry attempts failed');
}

// Handle frontend error logging
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['log_error'])) {
    try {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);

        if (isset($data['error']) && isset($data['type']) && $data['type'] === 'turnstile_error') {
            $errorCode = $data['error'];
            $deviceInfo = isset($data['device']) ? $data['device'] : 'Unknown';
            $screenInfo = isset($data['screen']) ? $data['screen'] : 'Unknown';

            logMessage("Frontend Turnstile Error: $errorCode - Device: $deviceInfo - Screen: $screenInfo", 'ERROR');

            echo json_encode(['status' => 'logged']);
            exit;
        }
    } catch (Exception $e) {
        logMessage('Failed to log frontend error: ' . $e->getMessage(), 'ERROR');
    }

    echo json_encode(['status' => 'error']);
    exit;
}

// Handle POST request
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        logMessage('New request received', 'DEBUG');

        // Apply rate limiting first
        BotProtection::applyRateLimit();

        $input = file_get_contents('php://input');
        if ($input === false) {
            throw new Exception('Failed to read input data');
        }

        $data = json_decode($input, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON data: ' . json_last_error_msg());
        }

        if (!isset($data['message'])) {
            throw new Exception('No message provided in request');
        }

        logMessage('Message received: ' . (is_array($data['message']) ? json_encode($data['message']) : substr($data['message'], 0, 100)), 'DEBUG');

        // Bot detection (more lenient)
        if (BotProtection::isLikelyBot($data)) {
            http_response_code(429);
            echo json_encode([
                'error' => 'Suspicious activity detected. Please interact naturally with the page.',
                'bot_detected' => true,
                'session_id' => getSessionId(),
                'message_count' => getMessageCount(),
                'verified' => isVerified()
            ]);
            exit;
        }

        // Handle special commands
        if (isset($data['action'])) {
            switch ($data['action']) {
                case 'clear_history':
                    clearConversationHistory();
                    echo json_encode([
                        'response' => 'Conversation history cleared. How can I help you?',
                        'session_id' => getSessionId(),
                        'message_count' => getMessageCount(),
                        'verified' => isVerified(),
                        'needs_verification' => false
                    ]);
                    exit;
                case 'get_history':
                    echo json_encode([
                        'history' => getConversationHistory(),
                        'session_id' => getSessionId(),
                        'message_count' => getMessageCount(),
                        'verified' => isVerified(),
                        'needs_verification' => false
                    ]);
                    exit;
            }
        }

        $currentMessageCount = incrementMessageCount();
        logMessage('Message count incremented to: ' . $currentMessageCount, 'DEBUG');

        // Strict verification enforcement
        if (needsVerification($currentMessageCount)) {
            if (!isset($data['turnstile_token']) || empty($data['turnstile_token'])) {
                logMessage('Verification required but no token provided - BLOCKING MESSAGE', 'WARNING');
                http_response_code(403);
                echo json_encode([
                    'verification_required' => true,
                    'message' => '🔒 Security verification required. Please complete the verification to continue.',
                    'session_id' => getSessionId(),
                    'message_count' => $currentMessageCount,
                    'verified' => false,
                    'needs_verification' => true,
                    'blocked' => true
                ]);
                exit;
            }

            // Verify the token
            logMessage('Processing Turnstile verification for token: ' . substr($data['turnstile_token'], 0, 20) . '...', 'DEBUG');

            $userIP = getUserIP();
            $verificationResult = verifyTurnstileToken($data['turnstile_token'], $userIP);

            if (!$verificationResult) {
                setVerified(false);
                logMessage('Turnstile verification failed for IP: ' . $userIP . ' - BLOCKING MESSAGE', 'ERROR');
                http_response_code(403); // Changed from 200 to 403 for security
                echo json_encode([
                    'verification_failed' => true,
                    'message' => '❌ Security verification failed. Please try again.',
                    'session_id' => getSessionId(),
                    'message_count' => $currentMessageCount,
                    'verified' => false,
                    'needs_verification' => true,
                    'blocked' => true
                ]);
                exit;
            }

            // Only set verified if verification actually succeeded
            setVerified(true);
            logMessage('Turnstile verification successful for IP: ' . $userIP . ' - ALLOWING MESSAGE', 'INFO');
        }

        // Additional security check: If verification is still needed after the above checks, block
        if (!isVerified() && needsVerification($currentMessageCount)) {
            logMessage('Final verification check failed - BLOCKING MESSAGE', 'ERROR');
            http_response_code(403);
            echo json_encode([
                'verification_required' => true,
                'message' => '🚫 Verification required. Access denied.',
                'session_id' => getSessionId(),
                'message_count' => $currentMessageCount,
                'verified' => false,
                'needs_verification' => true,
                'blocked' => true
            ]);
            exit;
        }

        // If we reach here, the user is either verified or doesn't need verification yet
        logMessage('Processing message - User verified: ' . (isVerified() ? 'Yes' : 'No') . ', Needs verification: ' . (needsVerification($currentMessageCount) ? 'Yes' : 'No'), 'INFO');

        $clinicDataFile = 'data.json';
        if (!file_exists($clinicDataFile)) {
            throw new Exception('Clinic data file not found');
        }

        $clinicData = json_decode(file_get_contents($clinicDataFile), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid clinic data format: ' . json_last_error_msg());
        }

        // Validate essential data structure
        if (!isset($clinicData['clinic_info']) && !isset($clinicData['treatments'])) {
            throw new Exception('Invalid clinic data structure - missing essential information');
        }

        date_default_timezone_set('Asia/Kolkata');

        $currentDateTime = date('Y-m-d H:i:s');
        $currentDate = date('l, F j, Y');
        $currentTime = date('g:i A');

        $conversationHistory = getConversationHistory();

        $userMessage = $data['message'];
        if (is_array($userMessage)) {
            $userMessage = json_encode($userMessage);
        }

        // Only add time context for scheduling-related queries
        $timeRelatedKeywords = ['appointment', 'booking', 'schedule', 'time', 'when', 'hours', 'timing'];
        $needsTimeContext = false;
        foreach ($timeRelatedKeywords as $keyword) {
            if (stripos($userMessage, $keyword) !== false) {
                $needsTimeContext = true;
                break;
            }
        }

        if ($needsTimeContext) {
            $userMessageWithTime = "Current Date: " . $currentDate . "\n" .
                "Current Time: " . $currentTime . " IST (Indian Standard Time)\n" .
                "Timezone: Asia/Kolkata\n" .
                "User Question: " . $userMessage;
        } else {
            $userMessageWithTime = "User Question: " . $userMessage;
        }

        // Check for lead capture (name and mobile number)
        $leadCaptured = false;
        $userName = null;

        // Check if user provided lead information
        if (isset($data['lead_info']) && !empty($data['lead_info'])) {
            $leadInfo = $data['lead_info'];

            if (isset($leadInfo['name']) && isset($leadInfo['mobile'])) {
                $name = trim($leadInfo['name']);
                $mobile = trim($leadInfo['mobile']);

                // Validate the lead information
                if (!empty($name) && !empty($mobile)) {
                    $mobileValidation = $leadStorage->validateIndianMobile($mobile);

                    if ($mobileValidation['valid']) {
                        // Store the lead
                        $leadStored = $leadStorage->storeLead(
                            getSessionId(),
                            $name,
                            $mobile,
                            [
                                'first_message' => $userMessage,
                                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                                'referrer' => $_SERVER['HTTP_REFERER'] ?? ''
                            ]
                        );

                        if ($leadStored) {
                            $leadCaptured = true;
                            $userName = $name;
                            logMessage("Lead captured successfully - Name: $name, Mobile: {$mobileValidation['formatted']}", 'INFO');
                        } else {
                            logMessage("Failed to store lead - Name: $name, Mobile: $mobile", 'ERROR');
                        }
                    } else {
                        logMessage("Invalid mobile number provided - Mobile: $mobile, Error: {$mobileValidation['message']}", 'WARNING');
                    }
                }
            }
        }

        // Check if we already have lead info for this session
        if (!$leadCaptured) {
            $existingLead = $leadStorage->getLead(getSessionId());
            if ($existingLead) {
                $userName = $existingLead['name'];
                $leadCaptured = true;
            }
        }

        try {
            logMessage('Calling Gemini API for message processing', 'DEBUG');

            // Enhance the user message with personalization if we have the user's name
            $personalizedMessage = $userMessageWithTime;
            if ($userName) {
                $personalizedMessage = "User Name: $userName\n" . $userMessageWithTime;
                logMessage("Personalizing response for user: $userName", 'DEBUG');
            }

            $response = callGeminiAPI($personalizedMessage, $clinicData, $conversationHistory);

            addToConversationHistory($userMessage, $response, $userName);

            logMessage('Successfully processed message: ' . substr($userMessage, 0, 100), 'INFO');

            echo json_encode([
                'response' => $response,
                'session_id' => getSessionId(),
                'conversation_count' => count(getConversationHistory()),
                'message_count' => $currentMessageCount,
                'verified' => isVerified(),
                'needs_verification' => needsVerification($currentMessageCount),
                'success' => true,
                'lead_captured' => $leadCaptured,
                'user_name' => $userName,
                'personalized' => $userName !== null
            ]);
        } catch (Exception $apiException) {
            // Handle API-specific errors with user-friendly messages
            $userFriendlyMessage = handleApiError($apiException->getMessage(), 'Gemini API', $userMessage);

            // Add to conversation history for context
            addToConversationHistory($userMessage, $userFriendlyMessage, $userName);

            echo json_encode([
                'response' => $userFriendlyMessage,
                'session_id' => getSessionId(),
                'conversation_count' => count(getConversationHistory()),
                'message_count' => $currentMessageCount,
                'verified' => isVerified(),
                'needs_verification' => needsVerification($currentMessageCount),
                'success' => false,
                'api_error' => true
            ]);
        }
    } catch (Exception $e) {
        logMessage('Error processing request: ' . $e->getMessage(), 'ERROR');

        // Provide user-friendly error messages
        $userMessage = "I'm sorry, I'm having trouble processing your request right now. Please try again.";

        if (strpos($e->getMessage(), 'data file') !== false) {
            $userMessage = "I'm currently unable to access clinic information. Please try again later.";
        } elseif (strpos($e->getMessage(), 'JSON') !== false) {
            $userMessage = "There's an issue with the data format. Please contact support if this persists.";
        }

        http_response_code(500);
        echo json_encode([
            'response' => $userMessage,
            'error' => $e->getMessage(),
            'session_id' => getSessionId(),
            'message_count' => getMessageCount(),
            'verified' => isVerified(),
            'needs_verification' => needsVerification(getMessageCount()),
            'success' => false
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode([
        'error' => 'Method not allowed'
    ]);
}
