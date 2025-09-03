<?php

/**
 * Reborn Chatbot API - Main Chat Endpoint (v2)
 * Enhanced with Gemini AI integration and data storage
 */

// Set JSON response header
header('Content-Type: application/json; charset=utf-8');

// Handle CORS for localhost development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Client-ID, X-Session-ID, X-Widget-Version');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Enable error reporting for development but don't display errors to prevent JSON corruption
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Include configuration and logging
require_once 'config.php';
require_once 'logger.php';

// Data directory configuration (absolute path to root chatbot_data)
define('DATA_DIR_V2', dirname(dirname(__DIR__)) . '/chatbot_data/');

// Initialize logger
global $chatbotLogger;
if (!isset($chatbotLogger)) {
    $chatbotLogger = new ChatbotLogger();
}

// Simple logging function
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

// Data storage functions
function saveConversation($sessionId, $userMessage, $botResponse, $leadInfo = null)
{
    $dataDir = DATA_DIR_V2 . 'conversations/';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0755, true);
    }

    $conversationData = [
        'timestamp' => date('Y-m-d H:i:s'),
        'session_id' => $sessionId,
        'user_message' => $userMessage,
        'bot_response' => $botResponse,
        'lead_info' => $leadInfo,
        'ip_address' => getUserIP(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
    ];

    $filename = $dataDir . date('Y-m-d') . '_conversations.json';
    $conversations = [];

    if (file_exists($filename)) {
        $conversations = json_decode(file_get_contents($filename), true) ?? [];
    }

    $conversations[] = $conversationData;
    file_put_contents($filename, json_encode($conversations, JSON_PRETTY_PRINT));
}

function saveLead($leadInfo, $sessionId)
{
    $dataDir = DATA_DIR_V2 . 'leads/';
    logMessage("DEBUG: Attempting to save lead to: " . $dataDir);

    if (!is_dir($dataDir)) {
        $created = mkdir($dataDir, 0755, true);
        logMessage("DEBUG: Directory created: " . ($created ? 'YES' : 'NO'));
    }

    $leadData = [
        'timestamp' => date('Y-m-d H:i:s'),
        'session_id' => $sessionId,
        'name' => $leadInfo['name'] ?? '',
        'mobile' => $leadInfo['mobile'] ?? '',
        'email' => $leadInfo['email'] ?? '',
        'source' => 'chatbot_widget',
        'ip_address' => getUserIP(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
    ];

    $filename = $dataDir . date('Y-m-d') . '_leads.json';
    logMessage("DEBUG: Saving to file: " . $filename);

    $leads = [];

    if (file_exists($filename)) {
        $leads = json_decode(file_get_contents($filename), true) ?? [];
    }

    $leads[] = $leadData;
    $result = file_put_contents($filename, json_encode($leads, JSON_PRETTY_PRINT));
    logMessage("DEBUG: File write result: " . ($result !== false ? 'SUCCESS' : 'FAILED'));

    logMessage("Lead captured: " . $leadInfo['name'] . " (" . $leadInfo['mobile'] . ")");
}

function saveAppointment($appointmentData, $sessionId)
{
    $dataDir = DATA_DIR_V2 . 'appointments/';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0755, true);
    }

    $appointment = [
        'timestamp' => date('Y-m-d H:i:s'),
        'session_id' => $sessionId,
        'appointment_id' => 'APT' . date('Ymd') . rand(1000, 9999),
        'name' => $appointmentData['name'] ?? '',
        'mobile' => $appointmentData['mobile'] ?? '',
        'email' => $appointmentData['email'] ?? '',
        'appointment_date' => $appointmentData['appointment_date'] ?? '',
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

    logMessage("Appointment booked: " . $appointment['appointment_id'] . " for " . $appointmentData['name']);

    return $appointment['appointment_id'];
}

function logActivity($activity, $sessionId, $data = [])
{
    $dataDir = DATA_DIR_V2 . 'logs/';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0755, true);
    }

    $logData = [
        'timestamp' => date('Y-m-d H:i:s'),
        'session_id' => $sessionId,
        'activity' => $activity,
        'data' => $data,
        'ip_address' => getUserIP(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
    ];

    $filename = $dataDir . date('Y-m-d') . '_activity.json';
    $logs = [];

    if (file_exists($filename)) {
        $logs = json_decode(file_get_contents($filename), true) ?? [];
    }

    $logs[] = $logData;
    file_put_contents($filename, json_encode($logs, JSON_PRETTY_PRINT));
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

// Load clinic data
function loadClinicData()
{
    $dataFile = __DIR__ . '/data.json';
    logMessage("DEBUG: Loading data from: " . $dataFile);

    if (file_exists($dataFile)) {
        $content = file_get_contents($dataFile);
        $data = json_decode($content, true);
        logMessage("DEBUG: Data loaded successfully: " . (empty($data) ? 'EMPTY' : 'OK'));
        return $data ?? [];
    }

    logMessage("DEBUG: Data file not found");
    return [];
}

// Enhanced Gemini API integration
function callGeminiAPI($prompt, $conversationHistory = [])
{
    // Check if Gemini API is configured
    if (!defined('GEMINI_API_KEY') || GEMINI_API_KEY === 'YOUR_GEMINI_API_KEY_HERE') {
        return getFallbackResponse($prompt);
    }

    $ch = curl_init();

    // Load clinic data for dynamic system prompt
    $clinicData = loadClinicData();

    // Build conversation context
    $historyContext = "";
    if (!empty($conversationHistory)) {
        $lastExchange = end($conversationHistory);
        $historyContext = "\nLast topic: " . substr($lastExchange['user_message'], 0, 50) . "\n";
    }

    // Get current date and time for context
    date_default_timezone_set('Asia/Kolkata');
    $currentDateTime = date('l, F j, Y \a\t g:i A T');

    // Build dynamic system prompt from data.json
    $systemPrompt = "You are a medical assistant for Reborn Skin & Hair Clinics. Today's date is {$currentDateTime}. Provide balanced, helpful responses (50-150 words).\n\n";

    // Add doctors information
    if (!empty($clinicData['doctors'])) {
        $systemPrompt .= "DOCTORS:\n";
        foreach ($clinicData['doctors'] as $doctor) {
            $name = $doctor['name'] ?? 'Unknown Doctor';
            $qualification = $doctor['qualification'] ?? '';
            $specialization = $doctor['specialization'] ?? 'General';
            $systemPrompt .= "• {$name} ({$qualification}) - {$specialization}\n";
        }
        $systemPrompt .= "\n";
    }

    // Add treatments and pricing
    if (!empty($clinicData['treatments'])) {
        $systemPrompt .= "TREATMENTS & PRICING:\n";
        foreach ($clinicData['treatments'] as $key => $treatment) {
            $treatmentName = $treatment['name'] ?? ucfirst($key);
            $systemPrompt .= "• {$treatmentName}: ";
            $methods = [];
            if (!empty($treatment['methods']) && is_array($treatment['methods'])) {
                foreach ($treatment['methods'] as $method) {
                    $type = $method['type'] ?? 'Treatment';
                    $price = $method['price_range'] ?? 'Contact for pricing';
                    $methods[] = "{$type} {$price}";
                }
            }
            $systemPrompt .= implode(', ', $methods) . "\n";
        }
        $systemPrompt .= "\n";
    }

    // Add clinic info
    if (!empty($clinicData['clinic_info'])) {
        $locations = $clinicData['clinic_info']['locations'] ?? ['Pune'];
        $phone = $clinicData['clinic_info']['phone'] ?? '9970702000';
        $systemPrompt .= "LOCATIONS: " . implode(', ', $locations) . "\n";
        $systemPrompt .= "CONTACT: {$phone}\n\n";
    }

    $systemPrompt .= "RESPONSE RULES:\n- Keep responses 50-150 words\n- Include relevant pricing & sessions\n- End with contact info";

    $fullPrompt = $systemPrompt . $historyContext . "\nUser: " . $prompt . "\nAssistant:";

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

    $model = defined('GEMINI_MODEL') ? GEMINI_MODEL : 'gemini-pro';
    $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . GEMINI_API_KEY;

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_errno($ch);

    if ($curlError !== 0 || $httpCode !== 200) {
        curl_close($ch);

        // Log Gemini error with comprehensive details
        global $chatbotLogger;
        $chatbotLogger->logGeminiError(
            "Gemini API request failed",
            $httpCode,
            $curlError,
            [
                'prompt_length' => strlen($prompt),
                'model' => $model,
                'conversation_history_count' => count($conversationHistory)
            ]
        );

        logMessage("Gemini API Error: HTTP $httpCode, cURL Error: $curlError", 'ERROR');
        return getFallbackResponse($prompt);
    }

    curl_close($ch);
    $result = json_decode($response, true);

    if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
        return $result['candidates'][0]['content']['parts'][0]['text'];
    } else {
        logMessage('Gemini API: Invalid response structure', 'ERROR');
        return getFallbackResponse($prompt);
    }
}

function getFallbackResponse($message)
{
    $clinicData = loadClinicData();
    $message = strtolower($message);

    // Hair-related queries
    if (strpos($message, 'hair') !== false || strpos($message, 'transplant') !== false) {
        $hairTreatment = $clinicData['treatments']['hair_transplant'] ?? [];
        $response = "🌟 **Hair Transplant at Reborn Clinics**\n\n";

        if (!empty($hairTreatment['methods'])) {
            $response .= "We offer advanced hair transplant procedures:\n";
            foreach ($hairTreatment['methods'] as $method) {
                $response .= "• **{$method['type']}**: {$method['price_range']}\n";
            }
        }

        $response .= "\n**👨‍⚕️ Expert Surgeon**: Dr. Rahul Sharma\n";
        $locations = $clinicData['clinic_info']['locations'] ?? ['Pune'];
        $phone = $clinicData['clinic_info']['phone'] ?? '9970702000';
        $response .= "**📍 Locations**: " . implode(', ', $locations) . "\n\n";
        $response .= "**📞 Book Consultation**: Call +91 " . $phone . "\n";
        $response .= "Free consultation available!";

        return $response;
    }

    // Acne-related queries
    if (strpos($message, 'acne') !== false || strpos($message, 'pimple') !== false) {
        $acneTreatment = $clinicData['treatments']['acne'] ?? [];
        $response = "✨ **Acne Treatment at Reborn Clinics**\n\n";

        if (!empty($acneTreatment['methods'])) {
            $response .= "Comprehensive acne solutions:\n";
            foreach ($acneTreatment['methods'] as $method) {
                $response .= "• **{$method['type']}**: {$method['price_range']}\n";
            }
        }

        $response .= "\n**👩‍⚕️ Expert Dermatologist**: Dr. Shrikant Kogekar\n\n";
        $phone = $clinicData['clinic_info']['phone'] ?? '9970702000';
        $response .= "**📞 Book Appointment**: +91 " . $phone . "\n";
        $response .= "Get clear, healthy skin!";

        return $response;
    }

    // General greeting
    if (strpos($message, 'hi') !== false || strpos($message, 'hello') !== false) {
        return $clinicData['common_responses']['greeting'] ??
            "👋 **Welcome to Reborn Skin & Hair Clinics!**\n\n" .
            "I'm your AI medical assistant. How can I assist you today?\n\n" .
            ($clinicData['common_responses']['contact_info'] ??
                "📞 **Call us**: +91 9970702000\n📍 **Visit us**: Pune, Mumbai, Hyderabad, Jaipur");
    }

    // Default response
    return "🏥 **Thank you for contacting Reborn Clinics!**\n\n" .
        "I'd be happy to help you with information about our treatments and services.\n\n" .
        "**Our Specialties:**\n" .
        "• Hair Transplant & Hair Loss Treatment\n" .
        "• Acne Treatment & Scar Removal\n" .
        "• Laser Hair Removal\n" .
        "• Anti-Aging & Cosmetic Treatments\n" .
        "• Skin Whitening & Pigmentation\n\n" .
        ($clinicData['common_responses']['contact_info'] ??
            "**📞 Book Consultation**: +91 9970702000\n" .
            "**📧 Email**: info@rebornclinics.com\n" .
            "**📍 Locations**: Pune, Mumbai, Hyderabad, Jaipur") . "\n\n" .
        "Would you like to know more about any specific treatment?";
}

// Main request handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);

        if (!$data) {
            throw new Exception('Invalid JSON data');
        }

        if (empty($data['message'])) {
            throw new Exception('Message is required');
        }

        $message = trim($data['message']);
        $sessionId = $data['session_id'] ?? getSessionId();
        $leadInfo = $data['lead_info'] ?? null;

        $currentMessageCount = incrementMessageCount();

        logMessage("Chat request: $message (Session: $sessionId, Count: $currentMessageCount)");

        // Handle lead capture
        if ($leadInfo && isset($leadInfo['name']) && isset($leadInfo['mobile'])) {
            saveLead($leadInfo, $sessionId);
            logActivity('lead_captured', $sessionId, $leadInfo);

            // Log device info and session data
            global $chatbotLogger;
            if (isset($data['device_info'])) {
                $chatbotLogger->logDeviceInfo($data['device_info'], 'lead_capture');
            }
            $chatbotLogger->logSession('lead_captured', [
                'lead_name' => $leadInfo['name'],
                'lead_mobile' => substr($leadInfo['mobile'], 0, 3) . 'XXXXX' . substr($leadInfo['mobile'], -2),
                'session_id' => $sessionId
            ]);
        }

        // Get conversation history for context
        $conversationHistory = [];
        $historyFile = DATA_DIR_V2 . 'conversations/' . date('Y-m-d') . '_conversations.json';
        if (file_exists($historyFile)) {
            $allConversations = json_decode(file_get_contents($historyFile), true) ?? [];
            // Filter conversations for this session
            $conversationHistory = array_filter($allConversations, function ($conv) use ($sessionId) {
                return isset($conv['session_id']) && $conv['session_id'] === $sessionId;
            });
            // Get last 5 conversations for context
            $conversationHistory = array_slice($conversationHistory, -5);
        }

        // Generate AI response using Gemini API
        try {
            $response = callGeminiAPI($message, $conversationHistory);
            logMessage("Gemini API response generated successfully", 'INFO');
        } catch (Exception $e) {
            logMessage("Gemini API failed, using fallback: " . $e->getMessage(), 'WARNING');
            $response = getFallbackResponse($message);
        }

        // Personalize response if we have lead info
        if ($leadInfo && isset($leadInfo['name'])) {
            $userName = $leadInfo['name'];
            // Add personalization to response if it doesn't already include the name
            if (strpos($response, $userName) === false) {
                $response = "Hi {$userName}! " . $response;
            }
        }

        // Save conversation
        saveConversation($sessionId, $message, $response, $leadInfo);
        logActivity('message_processed', $sessionId, [
            'message_length' => strlen($message),
            'response_length' => strlen($response),
            'has_lead_info' => !empty($leadInfo)
        ]);

        echo json_encode([
            'status' => 'success',
            'response' => $response,
            'session_id' => $sessionId,
            'timestamp' => date('c'),
            'verified' => true,
            'personalized' => !empty($leadInfo),
            'user_name' => $leadInfo['name'] ?? null,
            'environment' => ENVIRONMENT,
            'message_count' => $currentMessageCount
        ]);
    } catch (Exception $error) {
        logMessage('Error processing request: ' . $error->getMessage(), 'ERROR');

        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Sorry, I encountered an error. Please try again.',
            'session_id' => getSessionId(),
            'environment' => ENVIRONMENT
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode([
        'error' => 'Method not allowed'
    ]);
}
